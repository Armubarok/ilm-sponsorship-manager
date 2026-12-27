<?php
/**
 * Auto-Allocation and Zero-Dollar Order Generation for WooCommerce
 */

class ILM_Sponsorship_Manager_Approval {

	/**
	 * Process request approval, quota reservation, and WooCommerce order generation atomically.
	 * Returns true on success or WP_Error on failure.
	 */
	public static function process_approval( $request_id, $admin_override = false, $override_reason = '' ) {
		$request = ILM_Sponsorship_Manager_Request::get( $request_id );
		if ( ! $request ) {
			return new WP_Error( 'not_found', 'Request not found.' );
		}

		if ( 'pending' !== $request->status && 'under_review' !== $request->status ) {
			return new WP_Error( 'invalid_status', 'Only pending or under_review requests can be approved.' );
		}

		// 1. Eligibility Check
		$access_status = ILM_Sponsorship_Eligibility::user_has_access( $request->requester_user_id, $request->target_type, $request->target_id );
		
		if ( 'has_access' === $access_status || 'unknown' === $access_status ) {
			if ( ! $admin_override ) {
				$msg = ( 'has_access' === $access_status ) ? 'User already has access.' : 'Unable to automatically verify if user has access.';
				return new WP_Error( 'validation_failed', $msg . ' You must check "Admin Override" to approve this request.' );
			} elseif ( empty( $override_reason ) ) {
				return new WP_Error( 'missing_override_reason', 'An override reason is required when bypassing access validation.' );
			}
			
			ILM_Sponsorship_Manager_Logger::log( 'sponsorship_request_admin_override', 'request', $request_id, 
				'Validation Failed: ' . $access_status, 
				array( 'reason' => sanitize_text_field( $override_reason ), 'admin' => get_current_user_id() ) 
			);
		}

		// 2. Check Quota
		global $wpdb;
		$table_contrib = $wpdb->prefix . 'ilm_sponsorship_contributions';

		// We need to lock the rows to prevent race conditions.
		// Start Transaction
		$wpdb->query( 'START TRANSACTION' );

		// Fetch available contributions for this target
		$contributions = $wpdb->get_results( $wpdb->prepare( 
			"SELECT * FROM $table_contrib WHERE target_type = %s AND target_id = %d AND status IN ('available', 'partially_allocated') AND available_quantity > 0 ORDER BY created_at ASC FOR UPDATE",
			$request->target_type, 
			$request->target_id
		) );

		$total_available = 0;
		foreach ( $contributions as $c ) {
			$total_available += (int) $c->available_quantity;
		}

		$requested_qty = (int) $request->requested_quantity;

		if ( $total_available < $requested_qty ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'insufficient_quota', sprintf( 'Insufficient sponsorship quota. Required: %d, Available: %d', $requested_qty, $total_available ) );
		}

		// 3. FIFO Allocation
		$wpdb->query( 'ROLLBACK' ); // Release the read lock because we'll let Allocation::create handle locking

		$remaining_qty_to_allocate = $requested_qty;
		$successful_allocations = array();

		// Refetch without lock to loop
		$contributions = ILM_Sponsorship_Manager_Allocation::get_available_for_request( $request->target_type, $request->target_id );

		foreach ( $contributions as $c ) {
			if ( $remaining_qty_to_allocate <= 0 ) {
				break;
			}

			$available = (int) $c->available_quantity;
			$consume = min( $available, $remaining_qty_to_allocate );

			$idempotency_key = 'req_' . $request_id . '_contrib_' . $c->id;
			
			$alloc_result = ILM_Sponsorship_Manager_Allocation::create( $c->id, $request_id, $consume, $idempotency_key );

			if ( is_wp_error( $alloc_result ) ) {
				// Rollback previously successful allocations
				foreach ( $successful_allocations as $alloc_id ) {
					ILM_Sponsorship_Manager_Allocation::cancel( $alloc_id );
				}
				return new WP_Error( 'allocation_failed', 'Failed to allocate quota: ' . $alloc_result->get_error_message() );
			}

			$successful_allocations[] = $alloc_result;
			$remaining_qty_to_allocate -= $consume;
		}

		if ( $remaining_qty_to_allocate > 0 ) {
			// Race condition occurred, another request consumed quota.
			foreach ( $successful_allocations as $alloc_id ) {
				ILM_Sponsorship_Manager_Allocation::cancel( $alloc_id );
			}
			return new WP_Error( 'insufficient_quota_race', 'Insufficient quota due to concurrent approval. Please try again.' );
		}

		// 4. Update Request Status to Allocated
		ILM_Sponsorship_Manager_Request::update_status( $request_id, 'allocated', '', '', $admin_override, $override_reason );

		// 5. Generate WooCommerce $0 Order
		$order_result = self::generate_woocommerce_order( $request );

		if ( is_wp_error( $order_result ) ) {
			// CRITICAL ROLLBACK
			foreach ( $successful_allocations as $alloc_id ) {
				ILM_Sponsorship_Manager_Allocation::cancel( $alloc_id );
			}
			// Revert request status
			ILM_Sponsorship_Manager_Request::update_status( $request_id, 'under_review', 'Order creation failed, allocation reversed: ' . $order_result->get_error_message() );
			
			return $order_result;
		}

		$order_id = $order_result['order_id'];
		$fulfillment_status = $order_result['fulfillment_status'];
		$fulfillment_error = $order_result['fulfillment_error'];

		// 6. Create Entitlements
		foreach ( $successful_allocations as $alloc_id ) {
			// Fetch the allocation to get its quantity
			global $wpdb;
			$table_alloc = $wpdb->prefix . 'ilm_sponsorship_allocations';
			$allocation = $wpdb->get_row( $wpdb->prepare( "SELECT quantity FROM $table_alloc WHERE id = %d", $alloc_id ) );
			$alloc_qty = $allocation ? (int) $allocation->quantity : 1;
			
			$entitlement_id = ILM_Sponsorship_Manager_Entitlement::create( 
				$alloc_id, 
				$request->requester_user_id, 
				$request->target_type, 
				$request->target_id, 
				$alloc_qty 
			);

			if ( ! is_wp_error( $entitlement_id ) ) {
				$table_ent = $wpdb->prefix . 'ilm_sponsorship_entitlements';
				
				$ent_status = ( 'failed_permanent' === $fulfillment_status ) ? 'failed_permanent' : 'active';
				
				$wpdb->update( 
					$table_ent, 
					array( 
						'status'             => $ent_status,
						'provider'           => 'woocommerce',
						'external_reference' => $order_id,
						'fulfilled_at'       => current_time( 'mysql', true ),
						'updated_at'         => current_time( 'mysql', true ),
					),
					array( 'id' => $entitlement_id )
				);
				
				if ( 'active' === $ent_status ) {
					do_action( 'ilm_sponsorship_fulfillment_succeeded', $entitlement_id );
				} else {
					ILM_Sponsorship_Manager_Logger::log( 'sponsorship_fulfillment_failed', 'entitlement', $entitlement_id, null, $fulfillment_error );
				}
			}
		}

		return true;
	}

	/**
	 * Programmatically generate a WooCommerce Order for the sponsorship request
	 */
	private static function generate_woocommerce_order( $request ) {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return new WP_Error( 'woocommerce_missing', 'WooCommerce is not active.' );
		}

		$product = wc_get_product( $request->target_id );
		if ( ! $product ) {
			return new WP_Error( 'invalid_product', 'Target product does not exist.' );
		}

		$billing_info = ! empty( $request->billing_info ) ? json_decode( $request->billing_info, true ) : array();
		if ( ! is_array( $billing_info ) ) {
			$billing_info = array();
		}

		try {
			$order = wc_create_order( array(
				'customer_id' => $request->requester_user_id,
			) );

			if ( is_wp_error( $order ) ) {
				return $order;
			}

			// Add product with $0 price
			$item = new WC_Order_Item_Product();
			$item->set_product( $product );
			$item->set_quantity( $request->requested_quantity );
			$item->set_subtotal( 0 );
			$item->set_total( 0 );
			$item->add_meta_data( 'Purchase Type', 'Buy with Sponsorship', true );
			$order->add_item( $item );

			// Set Billing Information
			$order->set_billing_first_name( isset( $billing_info['billing_first_name'] ) ? sanitize_text_field( $billing_info['billing_first_name'] ) : '' );
			$order->set_billing_last_name( isset( $billing_info['billing_last_name'] ) ? sanitize_text_field( $billing_info['billing_last_name'] ) : '' );
			$order->set_billing_company( isset( $billing_info['billing_company'] ) ? sanitize_text_field( $billing_info['billing_company'] ) : '' );
			$order->set_billing_country( isset( $billing_info['billing_country'] ) ? sanitize_text_field( $billing_info['billing_country'] ) : '' );
			$order->set_billing_address_1( isset( $billing_info['billing_address_1'] ) ? sanitize_text_field( $billing_info['billing_address_1'] ) : '' );
			$order->set_billing_address_2( isset( $billing_info['billing_address_2'] ) ? sanitize_text_field( $billing_info['billing_address_2'] ) : '' );
			$order->set_billing_city( isset( $billing_info['billing_city'] ) ? sanitize_text_field( $billing_info['billing_city'] ) : '' );
			$order->set_billing_state( isset( $billing_info['billing_state'] ) ? sanitize_text_field( $billing_info['billing_state'] ) : '' );
			$order->set_billing_postcode( isset( $billing_info['billing_postcode'] ) ? sanitize_text_field( $billing_info['billing_postcode'] ) : '' );
			$order->set_billing_phone( isset( $billing_info['billing_phone'] ) ? sanitize_text_field( $billing_info['billing_phone'] ) : '' );
			
			$user_data = get_userdata( $request->requester_user_id );
			$fallback_email = $user_data ? $user_data->user_email : '';
			$order->set_billing_email( !empty( $billing_info['billing_email'] ) ? sanitize_email( $billing_info['billing_email'] ) : $fallback_email );

			// Force total to 0
			$order->set_total( 0 );

			// Mark order as sponsored
			$order->update_meta_data( '_ilm_sponsorship_order', 'yes' );
			$order->update_meta_data( '_ilm_sponsorship_request_id', $request->id );

			$order->save();

			// --- FooEvents Ticket Injection Fix ---
			// FooEvents native hook 'process_order_tickets' relies on 'WooCommerceEventsOrderTickets' meta.
			// Because programmatic orders skip the cart/checkout process, this meta is missing.
			// We build and inject this array using the fallback billing details so FooEvents prints the ticket automatically!
			$target_id = $request->target_id;
			$metadata_product_id = $target_id;
			$target_product = wc_get_product( $target_id );
			if ( $target_product && $target_product->is_type( 'variation' ) ) {
				$metadata_product_id = $target_product->get_parent_id();
			}

			if ( get_post_meta( $metadata_product_id, 'WooCommerceEventsEvent', true ) === 'Event' ) {
				$order_tickets = array();

				for ( $i = 0; $i < $request->requested_quantity; $i++ ) {
					$ticket = array(
						'WooCommerceEventsProductID'           => $metadata_product_id,
						'WooCommerceEventsOrderID'             => $order->get_id(),
						'WooCommerceEventsTicketType'          => '',
						'WooCommerceEventsStatus'              => 'Unpaid',
						'WooCommerceEventsCustomerID'          => $request->requester_user_id,
						'WooCommerceEventsAttendeeName'        => $order->get_billing_first_name(),
						'WooCommerceEventsAttendeeLastName'    => $order->get_billing_last_name(),
						'WooCommerceEventsAttendeeEmail'       => $order->get_billing_email(),
						'WooCommerceEventsAttendeeTelephone'   => $order->get_billing_phone(),
						'WooCommerceEventsAttendeeCompany'     => $order->get_billing_company(),
						'WooCommerceEventsAttendeeDesignation' => '',
						'WooCommerceEventsVariations'          => '',
						'WooCommerceEventsVariationID'         => ( $target_product && $target_product->is_type( 'variation' ) ) ? $target_id : 0,
						'WooCommerceEventsPrice'               => 0,
						'WooCommerceEventsPurchaserFirstName'  => $order->get_billing_first_name(),
						'WooCommerceEventsPurchaserLastName'   => $order->get_billing_last_name(),
						'WooCommerceEventsPurchaserEmail'      => $order->get_billing_email(),
						'WooCommerceEventsPurchaserPhone'      => $order->get_billing_phone(),
					);
					$order_tickets[ $metadata_product_id ][] = $ticket;
				}

				$order->update_meta_data( 'WooCommerceEventsOrderTickets', $order_tickets );
				$order->save();
			}
			// --- End FooEvents Ticket Injection ---

			// Complete the order to trigger downstream integrations natively
			// Using payment_complete() ensures standard WooCommerce hooks (like FooEvents & Tutor LMS) and emails are fired.
			$order->payment_complete();
			
			if ( ! $order->has_status( 'completed' ) ) {
				$order->update_status( 'completed', 'Approved via ILM Sponsorship.' );
			}

			// Ensure emails are sent for programmatic orders
			if ( class_exists( 'WC_Emails' ) ) {
				$mailer = WC()->mailer();
				$emails = $mailer->get_emails();
				if ( isset( $emails['WC_Email_Customer_Completed_Order'] ) ) {
					$emails['WC_Email_Customer_Completed_Order']->trigger( $order->get_id(), $order );
				}
			}

			ILM_Sponsorship_Manager_Logger::log( 'sponsorship_order_generated', 'request', $request->id, null, array( 'order_id' => $order->get_id() ) );

			// Fulfillment Bridge
			$bridge_result = self::execute_fulfillment_bridge( $request->requester_user_id, $product, $order );

			return array(
				'order_id'           => $order->get_id(),
				'fulfillment_status' => $bridge_result['status'],
				'fulfillment_error'  => $bridge_result['error'],
			);
		} catch ( Exception $e ) {
			return new WP_Error( 'order_creation_failed', $e->getMessage() );
		}
	}

	/**
	 * Execute fulfillment logic explicitly for the requester
	 */
	private static function execute_fulfillment_bridge( $requester_user_id, $product, $order ) {
		$product_id = $product->get_id();
		$metadata_product_id = $product_id;
		$product_type = $product->get_type();
		$parent_id = 0;

		if ( $product->is_type( 'variation' ) ) {
			$parent_id = $product->get_parent_id();
			if ( $parent_id ) {
				$metadata_product_id = $parent_id;
			} else {
				ILM_Sponsorship_Manager_Logger::log( 'sponsorship_metadata_resolution_failed', 'request', 0, null, array(
					'order_id'            => $order->get_id(),
					'product_id'          => $product_id,
					'product_type'        => $product_type,
					'parent_product_id'   => 0,
					'metadata_product_id' => 'unresolved',
					'error'               => 'Variation product is missing a valid parent ID.'
				) );
				return array( 'status' => 'failed_permanent', 'error' => 'Product variation missing parent.' );
			}
		}

		$log_context = array(
			'order_id'            => $order->get_id(),
			'product_id'          => $product_id,
			'product_type'        => $product_type,
			'parent_product_id'   => $parent_id,
			'metadata_product_id' => $metadata_product_id,
			'user_id'             => $requester_user_id,
		);

		$fulfillment_status = 'success';
		$error_message = '';

		// 1. Tutor LMS
		$course_id = 0;
		if ( 'course' === $product_type || 'course' === get_post_type( $metadata_product_id ) ) {
			$course_id = $metadata_product_id;
		} else {
			// First try the standard meta query using the resolved metadata product
			global $wpdb;
			$course_id = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_tutor_course_product_id' AND meta_value = %d", $metadata_product_id ) );
			
			// Fallback: Sometimes Tutor stores it differently or we can use tutor_utils directly if it exists
			if ( ! $course_id && function_exists( 'tutor_utils' ) && method_exists( tutor_utils(), 'get_course_id_by_product_id' ) ) {
				$course_id = tutor_utils()->get_course_id_by_product_id( $metadata_product_id );
			}
		}

		if ( $course_id ) {
			$log_context['course_id'] = $course_id;

			if ( function_exists( 'tutor_utils' ) ) {
				$is_enrolled = tutor_utils()->is_enrolled( $course_id, $requester_user_id );
				if ( ! $is_enrolled ) {
					tutor_utils()->do_enroll( $course_id, $order->get_id(), $requester_user_id );
					
					// Force enrollment status to 'completed'.
					// Since this bridge runs AFTER $order->payment_complete(), Tutor's native completion hooks have already fired.
					// do_enroll() defaults to 'pending', which prevents the user from actually accessing the course.
					global $wpdb;
					$wpdb->update( 
						$wpdb->posts, 
						array( 'post_status' => 'completed' ), 
						array( 
							'post_type'   => 'tutor_enrolled', 
							'post_author' => $requester_user_id, 
							'post_parent' => $course_id 
						),
						array( '%s' ),
						array( '%s', '%d', '%d' )
					);

					ILM_Sponsorship_Manager_Logger::log( 'tutor_enrollment_success', 'user', $requester_user_id, null, $log_context );
				} else {
					$log_context['note'] = 'User already enrolled. Skipped duplicate enrollment.';
					ILM_Sponsorship_Manager_Logger::log( 'tutor_enrollment_skipped', 'user', $requester_user_id, null, $log_context );
				}
			} else {
				$fulfillment_status = 'failed_permanent';
				$error_message = 'Tutor LMS is not active.';
				$log_context['error'] = $error_message;
				ILM_Sponsorship_Manager_Logger::log( 'tutor_enrollment_failed', 'user', $requester_user_id, null, $log_context );
			}
			return array( 'status' => $fulfillment_status, 'error' => $error_message );
		}

		// 2. FooEvents
		$is_fooevent = get_post_meta( $metadata_product_id, 'WooCommerceEventsEvent', true );
		if ( 'Event' === $is_fooevent ) {
			$log_context['event_status'] = 'Event configured';

			if ( class_exists( 'FooEvents_Tickets' ) || class_exists( 'FooEvents' ) || defined( 'FOOEVENTS_VERSION' ) ) {
				// FooEvents automatically generates tickets during woocommerce_order_status_completed.
				// Because we injected the 'WooCommerceEventsOrderTickets' meta prior to payment_complete,
				// the ticket should now be generated natively.
				$log_context['note'] = 'Native payment_complete fired. Ticket generation triggered via injected WooCommerceEventsOrderTickets metadata.';
				ILM_Sponsorship_Manager_Logger::log( 'fooevents_fulfillment_triggered', 'order', $order->get_id(), null, $log_context );
			} else {
				$fulfillment_status = 'failed_permanent';
				$error_message = 'FooEvents is not active.';
				$log_context['error'] = $error_message;
				ILM_Sponsorship_Manager_Logger::log( 'fooevents_fulfillment_failed', 'order', $order->get_id(), null, $log_context );
			}
			
			return array( 'status' => $fulfillment_status, 'error' => $error_message );
		}

		// Default WooCommerce product
		ILM_Sponsorship_Manager_Logger::log( 'standard_woocommerce_fulfillment', 'order', $order->get_id(), null, $log_context );
		return array( 'status' => 'success', 'error' => '' );
	}
}
