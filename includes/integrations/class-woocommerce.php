<?php
/**
 * WooCommerce Integration
 */
class ILM_Sponsorship_Manager_WooCommerce {

	public function init_hooks() {
		// Add Product configuration fields
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'add_product_fields' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_product_fields' ) );

		// Process order when paid (processing or completed)
		add_action( 'woocommerce_order_status_processing', array( $this, 'process_order' ), 10, 1 );
		add_action( 'woocommerce_order_status_completed', array( $this, 'process_order' ), 10, 1 );

		// Handle Refunds
		add_action( 'woocommerce_order_refunded', array( $this, 'process_refund' ), 10, 2 );
		add_action( 'woocommerce_order_status_refunded', array( $this, 'process_order_status_refunded' ), 10, 1 );

		// Frontend UI - Single Product Page
		add_filter( 'wc_get_template', array( $this, 'override_add_to_cart_template' ), 10, 5 );

		// Cart and Add to Cart Interception
		add_action( 'wp_loaded', array( $this, 'handle_custom_add_to_cart' ), 19 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_add_to_cart' ), 10, 5 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_purchase_type_cart_meta' ), 10, 3 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'display_cart_item_purchase_type' ), 10, 2 );

		// Order Meta for Donor Flow & Admin Display
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'save_order_item_purchase_type' ), 10, 4 );

		// Checkout Flow Interception for Requests (WooCommerce Blocks Compatible)
		add_filter( 'woocommerce_cart_needs_payment', array( $this, 'request_cart_needs_no_payment' ), 10, 2 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'intercept_store_api_request_checkout_action' ), 10, 1 );
		add_action( 'woocommerce_blocks_checkout_order_processed', array( $this, 'intercept_store_api_request_checkout_action' ), 10, 1 );
		add_action( '__experimental_woocommerce_blocks_checkout_order_processed', array( $this, 'intercept_store_api_request_checkout_action' ), 10, 1 );
		add_action( 'wp_enqueue_scripts', array( $this, 'add_blocks_checkout_scripts' ), 99 );
		
		// Checkout Flow Interception for Requests (Traditional Shortcode Checkout)
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'intercept_traditional_request_checkout_action' ), 10, 3 );
		
		// Force registration for sponsorships and requests
		add_filter( 'woocommerce_checkout_registration_required', array( $this, 'force_registration_for_sponsorship' ), 10, 1 );
		
		// Fix Cart Price for Requests & Sponsorships
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'dynamically_set_cart_item_prices' ), 10, 1 );
		
		// Modify Cart Item Name
		add_filter( 'woocommerce_cart_item_name', array( $this, 'modify_sponsorship_cart_item_name' ), 10, 3 );
	}

	/**
	 * Get or create dummy sponsorship product
	 */
	private function get_or_create_dummy_sponsorship_product() {
		$dummy_product_id = get_option( 'ilm_sponsorship_dummy_product_id', 0 );
		if ( $dummy_product_id && get_post_type( $dummy_product_id ) === 'product' ) {
			return $dummy_product_id;
		}

		if ( ! class_exists( 'WC_Product_Simple' ) ) {
			return 0;
		}

		// Create it
		$product = new WC_Product_Simple();
		$product->set_name( 'Sponsorship Contribution' );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'hidden' );
		$product->set_price( 0 ); // Will be set dynamically in cart
		$product->set_regular_price( 0 );
		$product->set_sold_individually( false );
		$product->set_virtual( true );
		$product->save();

		$dummy_product_id = $product->get_id();
		update_option( 'ilm_sponsorship_dummy_product_id', $dummy_product_id );

		return $dummy_product_id;
	}

	/**
	 * Force registration if cart contains sponsorship or request items
	 */
	public function force_registration_for_sponsorship( $required ) {
		if ( function_exists( 'WC' ) && isset( WC()->cart ) ) {
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				if ( isset( $cart_item['_ilm_purchase_type'] ) && in_array( $cart_item['_ilm_purchase_type'], array( 'sponsorship', 'request' ), true ) ) {
					return true;
				}
				// Legacy check
				if ( isset( $cart_item['_ilm_sponsorship_purchase'] ) && 'yes' === $cart_item['_ilm_sponsorship_purchase'] ) {
					return true;
				}
			}
		}
		return $required;
	}

	/**
	 * Render WooCommerce product fields
	 */
	public function add_product_fields() {
		echo '<div class="options_group">';
		
		woocommerce_wp_checkbox( array(
			'id'          => '_ilm_support_sponsor',
			'label'       => __( 'Support Sponsor', 'ilm-sponsorship-manager' ),
			'description' => __( 'Check this if this product natively supports sponsorship (Sponsor Someone Unknown & Buy with Sponsorship flows).', 'ilm-sponsorship-manager' ),
		) );

		echo '</div>';
	}

	/**
	 * Save WooCommerce product fields
	 */
	public function save_product_fields( $post_id ) {
		$fields = array(
			'_ilm_support_sponsor' => 'yesno',
		);

		foreach ( $fields as $field => $type ) {
			if ( isset( $_POST[ $field ] ) ) {
				$val = $_POST[ $field ];
				if ( 'yesno' === $type ) {
					$val = 'yes';
				} else {
					$val = sanitize_text_field( $val );
				}
				update_post_meta( $post_id, $field, $val );
			} else {
				if ( 'yesno' === $type ) {
					update_post_meta( $post_id, $field, 'no' );
				}
			}
		}
	}

	/**
	 * Process WooCommerce Order.
	 * 
	 * Centralized processing method called by processing/completed status hooks.
	 * Order status is 'processing' or 'completed', which indicates payment received.
	 */
	public function process_order( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		// CRITICAL PROTECTION: Prevent recursive quota generation from sponsored $0 orders
		if ( 'yes' === $order->get_meta( '_ilm_sponsorship_order' ) ) {
			return;
		}
		
		foreach ( $order->get_items() as $item_id => $item ) {
			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}

			$purchase_type = $item->get_meta( '_ilm_purchase_type' );
			$is_sponsorship_purchase = $item->get_meta( '_ilm_sponsorship_purchase' ); // Legacy support
			
			// Only generate contribution if explicitly marked as sponsorship purchase
			if ( 'sponsorship' === $purchase_type || 'yes' === $is_sponsorship_purchase ) {
				$this->process_sponsorship_item( $order, $item_id, $item, $product );
			}
		}
	}

	/**
	 * Process individual sponsorship line item
	 */
	private function process_sponsorship_item( $order, $item_id, $item, $product ) {
		$target_id = $item->get_meta( '_ilm_sponsorship_target_product_id' );
		
		if ( ! $target_id ) {
			// Fallback to the product itself if it's a legacy sponsorship
			$target_id = $product->get_id();
		}
		
		$target_product = wc_get_product( $target_id );
		
		if ( ! $target_product || 'yes' !== $target_product->get_meta( '_ilm_support_sponsor' ) ) {
			return; // Target product does not support sponsorship
		}

		$target_type = 'product';

		if ( empty( $target_id ) ) {
			ILM_Sponsorship_Manager_Logger::log( 'sponsorship_product_invalid', 'order_item', $item_id, null, 'Missing target_id on order item' );
			return;
		}

		$sponsorship_units = $item->get_quantity(); // 1:1 mapping with cart line quantity
		
		$line_total = $item->get_total(); // Total amount for this line item (excluding tax if standard, or including depending on wc settings). We use the line total.
		$currency = $order->get_currency();
		$customer_id = $order->get_customer_id(); // 0 if guest

		$args = array(
			'sponsor_user_id' => $customer_id,
			'order_id'        => $order->get_id(),
			'order_item_id'   => $item_id,
			'target_type'     => $target_type,
			'target_id'       => $target_id,
			'amount'          => $line_total,
			'currency'        => $currency,
			'quantity'        => $sponsorship_units,
			'status'          => 'available',
		);

		$result = ILM_Sponsorship_Manager_Contribution::create( $args );

		if ( is_wp_error( $result ) ) {
			if ( 'duplicate_contribution' === $result->get_error_code() ) {
				ILM_Sponsorship_Manager_Logger::log( 'sponsorship_contribution_skipped_duplicate', 'order_item', $item_id );
			} else {
				ILM_Sponsorship_Manager_Logger::log( 'sponsorship_order_processing_failed', 'order_item', $item_id, null, $result->get_error_message() );
			}
		}
	}

	/**
	 * Handle Order Fully Refunded status
	 */
	public function process_order_status_refunded( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		// When an entire order goes to refunded status, WooCommerce usually creates a refund object.
		// However, just in case, we can attempt to process all refunds found on this order.
		$refunds = $order->get_refunds();
		if ( ! empty( $refunds ) ) {
			foreach ( $refunds as $refund ) {
				$this->process_refund( $refund->get_id(), array() );
			}
		}
	}

	/**
	 * Handle Partial/Line-item Refunds
	 */
	public function process_refund( $refund_id, $args ) {
		$refund = wc_get_order( $refund_id );
		if ( ! $refund ) {
			return;
		}

		$parent_order_id = $refund->get_parent_id();
		if ( ! $parent_order_id ) {
			return;
		}

		foreach ( $refund->get_items() as $refund_item ) {
			$refunded_item_id = $refund_item->get_meta( '_refunded_item_id' );
			if ( $refunded_item_id ) {
				$contribution = ILM_Sponsorship_Manager_Contribution::get_by_order_item( $parent_order_id, $refunded_item_id );
				if ( $contribution ) {
					$refunded_qty_purchased = abs( $refund_item->get_quantity() );
					$sponsorship_refund_qty = $refunded_qty_purchased; // 1:1 mapping with cart line quantity

					ILM_Sponsorship_Manager_Refund_Reconciliation::process_woocommerce_refund( $refund_id, $contribution->id, $sponsorship_refund_qty );
				}
			}
		}
	}

	/**
	 * Frontend UI for Sponsoring and Requesting
	 */
	/**
	 * Frontend UI: Override Single Add to Cart Template
	 */
	public function override_add_to_cart_template( $located, $template_name, $args, $template_path, $default_path ) {
		if ( 'single-product/add-to-cart/simple.php' === $template_name ) {
			$custom_template = ILM_SPONSORSHIP_PLUGIN_DIR . 'templates/single-product/add-to-cart/modern.php';
			if ( file_exists( $custom_template ) ) {
				return $custom_template;
			}
		} elseif ( 'single-product/add-to-cart/variable.php' === $template_name ) {
			$custom_template = ILM_SPONSORSHIP_PLUGIN_DIR . 'templates/single-product/add-to-cart/modern-variable.php';
			if ( file_exists( $custom_template ) ) {
				return $custom_template;
			}
		}
		return $located;
	}

	/**
	 * Handle custom Add to Cart flows before WC native handler
	 */
	public function handle_custom_add_to_cart() {
		if ( ! isset( $_REQUEST['add-to-cart'] ) ) return;
		$product_id = absint( $_REQUEST['add-to-cart'] );
		$quantity = isset( $_REQUEST['quantity'] ) ? max( 1, intval( $_REQUEST['quantity'] ) ) : 1;
		$variation_id = isset( $_REQUEST['variation_id'] ) ? absint( $_REQUEST['variation_id'] ) : 0;
		$variations = array();

		// Collect variations if it's a variable product
		if ( $variation_id ) {
			foreach ( $_REQUEST as $key => $value ) {
				if ( strpos( $key, 'attribute_' ) === 0 ) {
					$variations[ $key ] = sanitize_text_field( wp_unslash( $value ) );
				}
			}
		}

		if ( isset( $_REQUEST['ilm_request_quantity'] ) && intval( $_REQUEST['ilm_request_quantity'] ) > 0 ) {
			// This is a Sponsorship Request
			$request_qty = intval( $_REQUEST['ilm_request_quantity'] );
			
			WC()->cart->empty_cart(); // Clear cart for request flow
			
			WC()->cart->add_to_cart( 
				$product_id, 
				$request_qty, 
				$variation_id, 
				$variations, 
				array( '_ilm_purchase_type' => 'request' ) 
			);
			wc_add_notice( __( 'Sponsorship request added. Proceed to checkout to submit your request.', 'ilm-sponsorship-manager' ), 'notice' );
			wp_safe_redirect( wc_get_checkout_url() );
			exit;
		}

		if ( isset( $_REQUEST['ilm_sponsorship_quantity'] ) && intval( $_REQUEST['ilm_sponsorship_quantity'] ) > 0 ) {
			// This is a Sponsor Someone Unknown purchase
			$sponsor_qty = intval( $_REQUEST['ilm_sponsorship_quantity'] );
			$dummy_id = $this->get_or_create_dummy_sponsorship_product();
			
			if ( $dummy_id ) {
				WC()->cart->add_to_cart( 
					$dummy_id, 
					$sponsor_qty, 
					0, 
					array(), 
					array( 
						'_ilm_purchase_type' => 'sponsorship',
						'_ilm_sponsorship_target_product_id' => $product_id
					) 
				);
			}
			
			if ( $quantity > 0 && isset( $_REQUEST['quantity'] ) ) { // If they also specified normal qty
				WC()->cart->add_to_cart( 
					$product_id, 
					$quantity, 
					$variation_id, 
					$variations, 
					array( '_ilm_purchase_type' => 'normal' ) 
				);
			}
			
			wc_add_notice( __( 'Products added to cart.', 'ilm-sponsorship-manager' ), 'success' );
			wp_safe_redirect( wc_get_cart_url() );
			exit;
		}

		// If it's just a normal add to cart (no sponsorship fields)
		if ( $quantity > 0 && ! empty( $_REQUEST['quantity'] ) ) {
			WC()->cart->add_to_cart( 
				$product_id, 
				$quantity, 
				$variation_id, 
				$variations, 
				array( '_ilm_purchase_type' => 'normal' ) 
			);
			wc_add_notice( __( 'Product added to cart.', 'ilm-sponsorship-manager' ), 'success' );
			wp_safe_redirect( wc_get_cart_url() );
			exit;
		}
	}

	/**
	 * Validate Add to Cart
	 */
	public function validate_add_to_cart( $passed, $product_id, $quantity, $variation_id = '', $variations = '' ) {
		// Prevent mixing requests with other items
		$has_request = false;
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			if ( isset( $cart_item['_ilm_purchase_type'] ) && 'request' === $cart_item['_ilm_purchase_type'] ) {
				$has_request = true;
				break;
			}
		}
		
		if ( $has_request && ! isset( $_REQUEST['ilm_buy_with_sponsorship'] ) ) {
			wc_add_notice( __( 'You cannot add other items to the cart while submitting a sponsorship request. Please complete your request first.', 'ilm-sponsorship-manager' ), 'error' );
			return false;
		}
		
		return $passed;
	}

	/**
	 * Add Purchase Type Cart Meta
	 */
	public function add_purchase_type_cart_meta( $cart_item_data, $product_id, $variation_id ) {
		// If not already set by our custom handler, it's a normal purchase
		if ( ! isset( $cart_item_data['_ilm_purchase_type'] ) ) {
			$cart_item_data['_ilm_purchase_type'] = 'normal';
		}
		return $cart_item_data;
	}

	/**
	 * Display Cart Item Purchase Type
	 */
	public function display_cart_item_purchase_type( $item_data, $cart_item ) {
		if ( isset( $cart_item['_ilm_purchase_type'] ) ) {
			$type = $cart_item['_ilm_purchase_type'];
			$display = '';
			if ( 'sponsorship' === $type ) {
				$display = __( 'Sponsor Someone Unknown', 'ilm-sponsorship-manager' );
			} elseif ( 'request' === $type ) {
				$display = __( 'Buy with Sponsorship (Request)', 'ilm-sponsorship-manager' );
			} elseif ( 'normal' === $type ) {
				$display = __( 'Normal Purchase', 'ilm-sponsorship-manager' );
			}
			
			if ( $display ) {
				$item_data[] = array(
					'name'  => __( 'Purchase Type', 'ilm-sponsorship-manager' ),
					'value' => $display,
				);
			}
		}
		return $item_data;
	}

	/**
	 * Save Order Item Purchase Type for Admin & Logic
	 */
	public function save_order_item_purchase_type( $item, $cart_item_key, $values, $order ) {
		if ( isset( $values['_ilm_purchase_type'] ) ) {
			$type = $values['_ilm_purchase_type'];
			$display = '';
			if ( 'sponsorship' === $type ) {
				if ( isset( $values['_ilm_sponsorship_target_product_id'] ) ) {
					$target_product = wc_get_product( $values['_ilm_sponsorship_target_product_id'] );
					if ( $target_product ) {
						$item->set_name( 'Sponsorship: ' . $target_product->get_name() );
					}
					$item->add_meta_data( '_ilm_sponsorship_target_product_id', $values['_ilm_sponsorship_target_product_id'], true );
				}
				$display = 'Sponsor Someone Unknown';
			} elseif ( 'request' === $type ) {
				$display = 'Sponsorship Request';
			} elseif ( 'normal' === $type ) {
				$display = 'Normal Purchase';
			}
			
			if ( $display ) {
				// Displayed in Admin/Emails natively
				$item->add_meta_data( 'Purchase Type', $display, true );
				// Internal logic tracking
				$item->add_meta_data( '_ilm_purchase_type', $type, true );
			}
		}
	}

	/**
	 * Hide Payment Gateway for Requests
	 */
	public function request_cart_needs_no_payment( $needs_payment, $cart ) {
		foreach ( $cart->get_cart() as $cart_item ) {
			if ( isset( $cart_item['_ilm_purchase_type'] ) && 'request' === $cart_item['_ilm_purchase_type'] ) {
				return false;
			}
		}
		return $needs_payment;
	}

	/**
	 * Inject inline JS to modify the WooCommerce Blocks Checkout 'Place Order' button text natively
	 */
	public function add_blocks_checkout_scripts() {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}

		$is_request = false;
		if ( function_exists( 'WC' ) && WC()->cart ) {
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				if ( isset( $cart_item['_ilm_purchase_type'] ) && 'request' === $cart_item['_ilm_purchase_type'] ) {
					$is_request = true;
					break;
				}
			}
		}

		if ( $is_request ) {
			wp_register_script( 'ilm-sponsorship-blocks-checkout', false, array( 'wp-i18n', 'wp-hooks' ), false, true );
			$script = "
			var ilmReplacePlaceOrder = function( translation, text ) {
				if ( text === 'Place Order' || text === 'Place order' ) {
					return 'Submit a Purchase Request with a Sponsor';
				}
				return translation;
			};
			wp.hooks.addFilter( 'i18n.gettext', 'ilm-sponsorship/replace-button', ilmReplacePlaceOrder );
			wp.hooks.addFilter( 'i18n.gettext_with_context', 'ilm-sponsorship/replace-button', function( translation, text ) {
				return ilmReplacePlaceOrder( translation, text );
			});
			";
			wp_add_inline_script( 'ilm-sponsorship-blocks-checkout', $script );
			wp_enqueue_script( 'ilm-sponsorship-blocks-checkout' );
		}
	}

	/**
	 * Intercept WooCommerce Blocks / Store API Checkout submission after draft is updated but before payment validation
	 */
	public function intercept_store_api_request_checkout_action( $order ) {
		$is_request = false;
		$request_item = null;
		// METHOD 1: Check the draft order items directly.
		foreach ( $order->get_items() as $item ) {
			if ( 'request' === $item->get_meta( '_ilm_purchase_type' ) ) {
				$is_request = true;
				$product_id = $item->get_product_id();
				$quantity   = $item->get_quantity();
				break;
			}
		}

		// METHOD 2: Check global WC cart (works in some normal contexts).
		if ( ! $is_request && function_exists( 'WC' ) && isset( WC()->cart ) ) {
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				if ( isset( $cart_item['_ilm_purchase_type'] ) && 'request' === $cart_item['_ilm_purchase_type'] ) {
					$is_request = true;
					$product_id = $cart_item['product_id'];
					$quantity   = $cart_item['quantity'];
					break;
				}
			}
		}

		// METHOD 3: Check Store API CartController explicitly (perfect for Blocks REST context).
		if ( ! $is_request && class_exists( '\Automattic\WooCommerce\StoreApi\Web\Controllers\CartController' ) ) {
			try {
				$cart_controller = new \Automattic\WooCommerce\StoreApi\Web\Controllers\CartController();
				$cart = $cart_controller->get_cart_instance();
				if ( $cart ) {
					foreach ( $cart->get_cart() as $cart_item ) {
						if ( isset( $cart_item['_ilm_purchase_type'] ) && 'request' === $cart_item['_ilm_purchase_type'] ) {
							$is_request = true;
							$product_id = $cart_item['product_id'];
							$quantity   = $cart_item['quantity'];
							break;
						}
					}
				}
			} catch ( \Throwable $e ) {
				// Ignore if StoreApi fails
			}
		}

		if ( ! $is_request ) {
			return;
		}

		// We are inside Store API. The draft order has already been updated with the user's latest billing address.
		$billing_info = array(
			'billing_first_name' => $order->get_billing_first_name(),
			'billing_last_name'  => $order->get_billing_last_name(),
			'billing_company'    => $order->get_billing_company(),
			'billing_email'      => $order->get_billing_email(),
			'billing_phone'      => $order->get_billing_phone(),
			'billing_country'    => $order->get_billing_country(),
			'billing_address_1'  => $order->get_billing_address_1(),
			'billing_address_2'  => $order->get_billing_address_2(),
			'billing_city'       => $order->get_billing_city(),
			'billing_state'      => $order->get_billing_state(),
			'billing_postcode'   => $order->get_billing_postcode(),
		);

		$user_id = get_current_user_id() ? get_current_user_id() : $order->get_customer_id();

		if ( ! $user_id && ! empty( $billing_info['billing_email'] ) ) {
			if ( function_exists( 'wc_create_new_customer' ) ) {
				$email = $billing_info['billing_email'];
				$user = get_user_by( 'email', $email );
				if ( $user ) {
					$user_id = $user->ID;
				} else {
					$user_pass = wp_generate_password();
					$new_user_id = wc_create_new_customer( $email, '', $user_pass );
					if ( ! is_wp_error( $new_user_id ) ) {
						$user_id = $new_user_id;
						if ( ! empty( $billing_info['billing_first_name'] ) ) {
							update_user_meta( $user_id, 'first_name', sanitize_text_field( $billing_info['billing_first_name'] ) );
							update_user_meta( $user_id, 'last_name', sanitize_text_field( $billing_info['billing_last_name'] ) );
						}
					}
				}
				if ( $user_id ) {
					$order->set_customer_id( $user_id );
					$order->save();
				}
			}
		}

		$args = array(
			'requester_user_id'  => $user_id,
			'target_type'        => 'product',
			'target_id'          => $product_id,
			'requested_quantity' => $quantity,
			'billing_info'       => $billing_info,
			'status'             => 'pending',
			'request_source'     => 'checkout_block',
		);
		
		$request_obj = ILM_Sponsorship_Manager_Request::create( $args );
		
		if ( is_wp_error( $request_obj ) ) {
			wp_send_json( array(
				'code'    => 'woocommerce_rest_checkout_error',
				'message' => $request_obj->get_error_message(),
				'data'    => array( 'status' => 400 )
			), 400 );
			exit;
		}
		
		// Delete the draft order so it doesn't linger in the database and trigger 'no payment' warnings
		$order->delete( true );
		
		// Success! Clear cart
		WC()->cart->empty_cart();
		
		wc_add_notice( __( 'Your sponsorship request has been submitted successfully and is pending approval.', 'ilm-sponsorship-manager' ), 'success' );
		
		$redirect_url = wc_get_page_permalink( 'myaccount' );
		
		// Hijack the REST response and send a success JSON matching the Checkout Block's expectations
		wp_send_json( array(
			'payment_result' => array(
				'payment_status' => 'success',
				'redirect_url'   => $redirect_url,
			),
			'payment_details' => array(),
			'redirect_url'    => $redirect_url,
			'id'              => 0,
			'status'          => 'pending',
			'order_key'       => 'wc_order_req',
		), 200 );
		exit;
	}

	/**
	 * Set cart item prices for Sponsorships and Requests
	 */
	public function dynamically_set_cart_item_prices( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}

		if ( did_action( 'woocommerce_before_calculate_totals' ) >= 2 ) {
			return;
		}

		foreach ( $cart->get_cart() as $cart_item ) {
			if ( isset( $cart_item['_ilm_purchase_type'] ) && 'request' === $cart_item['_ilm_purchase_type'] ) {
				if ( isset( $cart_item['data'] ) ) {
					$cart_item['data']->set_price( 0 );
				}
			} elseif ( isset( $cart_item['_ilm_purchase_type'] ) && 'sponsorship' === $cart_item['_ilm_purchase_type'] ) {
				if ( isset( $cart_item['data'], $cart_item['_ilm_sponsorship_target_product_id'] ) ) {
					$target_product = wc_get_product( $cart_item['_ilm_sponsorship_target_product_id'] );
					if ( $target_product ) {
						$cart_item['data']->set_price( $target_product->get_price() );
					}
				}
			}
		}
	}

	/**
	 * Modify Cart Item Name for Sponsorships
	 */
	public function modify_sponsorship_cart_item_name( $name, $cart_item, $cart_item_key ) {
		if ( isset( $cart_item['_ilm_purchase_type'] ) && 'sponsorship' === $cart_item['_ilm_purchase_type'] ) {
			if ( isset( $cart_item['_ilm_sponsorship_target_product_id'] ) ) {
				$target_product = wc_get_product( $cart_item['_ilm_sponsorship_target_product_id'] );
				if ( $target_product ) {
					if ( preg_match( '/<a href="([^"]+)">([^<]+)<\/a>/', $name, $matches ) ) {
						return sprintf( '<a href="%s">Sponsorship: %s</a>', $matches[1], $target_product->get_name() );
					}
					return 'Sponsorship: ' . $target_product->get_name();
				}
			}
		}
		return $name;
	}

	/**
	 * Intercept Traditional Shortcode Checkout submission
	 */
	public function intercept_traditional_request_checkout_action( $order_id, $posted_data, $order ) {
		$is_request = false;
		$product_id = 0;
		$quantity   = 1;

		foreach ( $order->get_items() as $item ) {
			if ( 'request' === $item->get_meta( '_ilm_purchase_type' ) ) {
				$is_request = true;
				$product_id = $item->get_product_id();
				$quantity   = $item->get_quantity();
				break;
			}
		}

		if ( ! $is_request ) {
			return;
		}

		$billing_info = array(
			'billing_first_name' => $order->get_billing_first_name(),
			'billing_last_name'  => $order->get_billing_last_name(),
			'billing_company'    => $order->get_billing_company(),
			'billing_email'      => $order->get_billing_email(),
			'billing_phone'      => $order->get_billing_phone(),
			'billing_country'    => $order->get_billing_country(),
			'billing_address_1'  => $order->get_billing_address_1(),
			'billing_address_2'  => $order->get_billing_address_2(),
			'billing_city'       => $order->get_billing_city(),
			'billing_state'      => $order->get_billing_state(),
			'billing_postcode'   => $order->get_billing_postcode(),
		);

		$user_id = get_current_user_id() ? get_current_user_id() : $order->get_customer_id();

		if ( ! $user_id && ! empty( $billing_info['billing_email'] ) ) {
			if ( function_exists( 'wc_create_new_customer' ) ) {
				$email = $billing_info['billing_email'];
				$user = get_user_by( 'email', $email );
				if ( $user ) {
					$user_id = $user->ID;
				} else {
					$user_pass = wp_generate_password();
					$new_user_id = wc_create_new_customer( $email, '', $user_pass );
					if ( ! is_wp_error( $new_user_id ) ) {
						$user_id = $new_user_id;
						if ( ! empty( $billing_info['billing_first_name'] ) ) {
							update_user_meta( $user_id, 'first_name', sanitize_text_field( $billing_info['billing_first_name'] ) );
							update_user_meta( $user_id, 'last_name', sanitize_text_field( $billing_info['billing_last_name'] ) );
						}
					}
				}
				if ( $user_id ) {
					$order->set_customer_id( $user_id );
					$order->save();
				}
			}
		}

		$args = array(
			'requester_user_id'  => $user_id,
			'target_type'        => 'product',
			'target_id'          => $product_id,
			'requested_quantity' => $quantity,
			'billing_info'       => $billing_info,
			'status'             => 'pending',
			'request_source'     => 'checkout_traditional',
		);
		
		$request_obj = ILM_Sponsorship_Manager_Request::create( $args );
		
		if ( ! is_wp_error( $request_obj ) ) {
			// Cancel the placeholder order created by WC since we have converted it to a request
			$order->update_status( 'cancelled', __( 'Order converted to Sponsorship Request.', 'ilm-sponsorship-manager' ) );
			wc_add_notice( __( 'Your sponsorship request has been submitted successfully and is pending approval.', 'ilm-sponsorship-manager' ), 'success' );
		} else {
			wc_add_notice( $request_obj->get_error_message(), 'error' );
		}
	}
}
