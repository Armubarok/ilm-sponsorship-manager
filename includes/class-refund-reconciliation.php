<?php
/**
 * Refund Reconciliation Service
 */
class ILM_Sponsorship_Manager_Refund_Reconciliation {

	/**
	 * Process a WooCommerce refund idempotently and calculate quantities safely.
	 *
	 * @param int $wc_refund_id The ID of the WooCommerce refund (shop_order_refund)
	 * @param int $contribution_id The internal contribution ID
	 * @param int $sponsorship_refund_qty The calculated number of sponsorship units being refunded
	 * @return bool|WP_Error
	 */
	public static function process_woocommerce_refund( $wc_refund_id, $contribution_id, $sponsorship_refund_qty ) {
		global $wpdb;

		if ( $sponsorship_refund_qty <= 0 ) {
			return true;
		}

		// Idempotency check: Have we processed this specific WooCommerce refund before?
		$log_table = $wpdb->prefix . 'ilm_sponsorship_logs';
		$already_processed = $wpdb->get_var( $wpdb->prepare(
			"SELECT id FROM $log_table WHERE action = 'sponsorship_refund_processed' AND object_type = 'wc_refund' AND object_id = %d LIMIT 1",
			$wc_refund_id
		) );

		if ( $already_processed ) {
			return true; // Idempotent success
		}

		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';

		// Begin transaction
		$wpdb->query( 'START TRANSACTION' );

		// Lock the contribution row for atomic quantity adjustment
		$contribution = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM $table WHERE id = %d FOR UPDATE",
			$contribution_id
		) );

		if ( ! $contribution ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'not_found', 'Contribution not found.' );
		}

		$current_qty       = (int) $contribution->quantity;
		$current_allocated = (int) $contribution->allocated_quantity;
		$current_refunded  = (int) $contribution->refunded_quantity;

		// Cap refund qty so we don't refund more than total original quantity
		$capped_refund_qty = $sponsorship_refund_qty;
		if ( $current_refunded + $capped_refund_qty > $current_qty ) {
			$capped_refund_qty = $current_qty - $current_refunded;
		}

		if ( $capped_refund_qty <= 0 ) {
			$wpdb->query( 'ROLLBACK' );
			return true;
		}

		$new_refunded = $current_refunded + $capped_refund_qty;
		
		// Invariant: total = available + allocated + refunded
		// available = total - allocated - refunded
		$new_available = $current_qty - $current_allocated - $new_refunded;
		
		$new_status = $contribution->status;
		
		if ( $new_available < 0 ) {
			// Refund cuts into ALREADY ALLOCATED units.
			$new_available = 0; 
			$new_status = 'refunded_review';
		} else {
			if ( $new_refunded === $current_qty ) {
				$new_status = 'refunded';
			} else {
				if ( $new_available > 0 ) {
					$new_status = ( $current_allocated > 0 ) ? 'partially_allocated' : 'available';
				} else {
					$new_status = 'fully_allocated';
				}
			}
		}

		$update_data = array(
			'refunded_quantity'  => $new_refunded,
			'available_quantity' => $new_available,
			'status'             => $new_status,
			'updated_at'         => current_time( 'mysql', true ),
		);

		$wpdb->update(
			$table,
			$update_data,
			array( 'id' => $contribution_id ),
			array( '%d', '%d', '%s', '%s' ),
			array( '%d' )
		);

		// Record idempotency token explicitly
		ILM_Sponsorship_Manager_Logger::log( 'sponsorship_refund_processed', 'wc_refund', $wc_refund_id, get_current_user_id(), array(
			'contribution_id'   => $contribution_id,
			'refunded_quantity' => $capped_refund_qty,
			'status'            => $new_status
		) );

		$wpdb->query( 'COMMIT' );

		// If this entered review status, notify
		if ( 'refunded_review' === $new_status && $contribution->status !== 'refunded_review' ) {
			ILM_Sponsorship_Manager_Logger::log( 'sponsorship_refund_review_required', 'contribution', $contribution_id, get_current_user_id(), array(
				'wc_refund_id'       => $wc_refund_id,
				'refunded_quantity'  => $capped_refund_qty,
				'allocated_quantity' => $current_allocated,
				'target'             => $contribution->target_type . '_' . $contribution->target_id
			) );

			do_action( 'ilm_sponsorship_refund_review_required', $contribution_id );
		}

		return true;
	}

	/**
	 * Analyze the impact of a refund on allocations and entitlements
	 */
	public static function analyze_entitlement_impact( $contribution_id ) {
		$allocations = ILM_Sponsorship_Manager_Allocation::get_by_contribution( $contribution_id );
		
		$impact = array(
			'allocated_units'         => 0,
			'fulfilled_entitlements'  => 0,
			'failed_entitlements'     => 0,
			'unfulfilled_allocations' => 0,
			'entitlements'            => array(),
		);

		foreach ( $allocations as $allocation ) {
			if ( 'active' === $allocation->status ) {
				$impact['allocated_units'] += (int) $allocation->quantity;
				
				global $wpdb;
				$table = $wpdb->prefix . 'ilm_sponsorship_entitlements';
				$entitlements = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE allocation_id = %d", $allocation->id ) );
				
				if ( empty( $entitlements ) ) {
					$impact['unfulfilled_allocations'] += (int) $allocation->quantity;
				} else {
					foreach ( $entitlements as $e ) {
						$impact['entitlements'][] = $e;
						if ( 'active' === $e->status ) {
							$impact['fulfilled_entitlements'] += (int) $e->quantity;
						} elseif ( in_array( $e->status, array( 'failed', 'failed_permanent' ) ) ) {
							$impact['failed_entitlements'] += (int) $e->quantity;
						} else {
							$impact['unfulfilled_allocations'] += (int) $e->quantity;
						}
					}
				}
			}
		}

		return $impact;
	}

	/**
	 * Process an administrative revocation request for a contribution under review
	 */
	public static function request_revocation( $contribution_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';

		$contribution = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $contribution_id ) );
		if ( ! $contribution ) {
			return new WP_Error( 'not_found', 'Contribution not found.' );
		}

		if ( 'refunded_review' !== $contribution->status ) {
			return new WP_Error( 'invalid_status', 'Only contributions under refund review can be revoked.' );
		}

		// Transition contribution to a generic refunded status, acknowledging the review is handled
		$wpdb->update(
			$table,
			array( 'status' => 'refunded', 'updated_at' => current_time( 'mysql', true ) ),
			array( 'id' => $contribution_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		ILM_Sponsorship_Manager_Logger::log( 'sponsorship_refund_reviewed', 'contribution', $contribution_id, get_current_user_id(), 'Revocation requested.' );

		// Enact revocation attempt on all related active entitlements
		$impact = self::analyze_entitlement_impact( $contribution_id );
		
		$revoked = 0;
		$failed  = 0;
		$not_supported = 0;

		foreach ( $impact['entitlements'] as $e ) {
			if ( 'active' === $e->status ) {
				ILM_Sponsorship_Manager_Logger::log( 'sponsorship_revocation_requested', 'entitlement', $e->id, get_current_user_id() );
				ILM_Sponsorship_Manager_Logger::log( 'sponsorship_revocation_not_supported', 'entitlement', $e->id, get_current_user_id(), 'Automatic revocation is no longer supported via providers.' );
				$not_supported++;
			} else {
				// Mark entitlement as revoked
				$table_ent = $wpdb->prefix . 'ilm_sponsorship_entitlements';
				$wpdb->update(
					$table_ent,
					array( 'status' => 'revoked', 'updated_at' => current_time( 'mysql', true ) ),
					array( 'id' => $e->id ),
					array( '%s', '%s' ),
					array( '%d' )
				);
				ILM_Sponsorship_Manager_Logger::log( 'sponsorship_revocation_completed', 'entitlement', $e->id, get_current_user_id() );
				$revoked++;
			}
		}

		return array(
			'revoked'       => $revoked,
			'failed'        => $failed,
			'not_supported' => $not_supported
		);
	}

	/**
	 * Dismiss a refund review without revoking anything.
	 */
	public static function dismiss_review( $contribution_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';

		$contribution = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $contribution_id ) );
		if ( ! $contribution ) {
			return new WP_Error( 'not_found', 'Contribution not found.' );
		}

		if ( 'refunded_review' !== $contribution->status ) {
			return new WP_Error( 'invalid_status', 'Contribution is not under review.' );
		}

		$wpdb->update(
			$table,
			array( 'status' => 'refunded', 'updated_at' => current_time( 'mysql', true ) ),
			array( 'id' => $contribution_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		ILM_Sponsorship_Manager_Logger::log( 'sponsorship_refund_reviewed', 'contribution', $contribution_id, get_current_user_id(), 'Review dismissed without revocation.' );

		return true;
	}
}
