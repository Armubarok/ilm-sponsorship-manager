<?php
/**
 * Admin Menu configuration
 */
class ILM_Sponsorship_Manager_Admin {

	public function add_plugin_admin_menu() {
		add_menu_page(
			__( 'ILM Sponsorship', 'ilm-sponsorship-manager' ),
			__( 'Sponsorship', 'ilm-sponsorship-manager' ),
			'ilm_view_sponsorship',
			'ilm-sponsorship',
			array( $this, 'display_dashboard' ),
			'dashicons-heart',
			56
		);

		add_submenu_page(
			'ilm-sponsorship',
			__( 'Contributions', 'ilm-sponsorship-manager' ),
			__( 'Contributions', 'ilm-sponsorship-manager' ),
			'ilm_view_sponsorship',
			'ilm-sponsorship-contributions',
			array( $this, 'display_contributions' )
		);

		add_submenu_page(
			'ilm-sponsorship',
			__( 'Requests', 'ilm-sponsorship-manager' ),
			__( 'Requests', 'ilm-sponsorship-manager' ),
			'ilm_review_sponsorship_requests',
			'ilm-sponsorship-requests',
			array( $this, 'display_requests' )
		);

		add_submenu_page(
			'ilm-sponsorship',
			__( 'Allocations', 'ilm-sponsorship-manager' ),
			__( 'Allocations', 'ilm-sponsorship-manager' ),
			'ilm_manage_sponsorship',
			'ilm-sponsorship-allocations',
			array( $this, 'display_allocations' )
		);

		add_submenu_page(
			'ilm-sponsorship',
			__( 'Entitlements', 'ilm-sponsorship-manager' ),
			__( 'Entitlements', 'ilm-sponsorship-manager' ),
			'ilm_manage_sponsorship',
			'ilm-sponsorship-entitlements',
			array( $this, 'display_entitlements' )
		);

		add_submenu_page(
			'ilm-sponsorship',
			__( 'Refund Reviews', 'ilm-sponsorship-manager' ),
			__( 'Refund Reviews', 'ilm-sponsorship-manager' ),
			'ilm_manage_sponsorship',
			'ilm-sponsorship-refund-reviews',
			array( $this, 'display_refund_reviews' )
		);

		add_submenu_page(
			'ilm-sponsorship',
			__( 'Sponsorship Quota', 'ilm-sponsorship-manager' ),
			__( 'Sponsorship Quota', 'ilm-sponsorship-manager' ),
			'ilm_manage_sponsorship',
			'ilm-sponsorship-quota',
			array( $this, 'render_quota_page' )
		);

		// Hidden submenu for request detail view
		add_submenu_page(
			null,
			__( 'Request Detail', 'ilm-sponsorship-manager' ),
			__( 'Request Detail', 'ilm-sponsorship-manager' ),
			'ilm_review_sponsorship_requests',
			'ilm-sponsorship-request-detail',
			array( $this, 'display_request_detail' )
		);

		// Hidden submenu for contribution detail view
		add_submenu_page(
			null,
			__( 'Contribution Detail', 'ilm-sponsorship-manager' ),
			__( 'Contribution Detail', 'ilm-sponsorship-manager' ),
			'ilm_manage_sponsorship',
			'ilm-sponsorship-contribution-detail',
			array( $this, 'display_contribution_detail' )
		);

		// Hidden submenu for entitlement detail view
		add_submenu_page(
			null,
			__( 'Entitlement Detail', 'ilm-sponsorship-manager' ),
			__( 'Entitlement Detail', 'ilm-sponsorship-manager' ),
			'ilm_manage_sponsorship',
			'ilm-sponsorship-entitlement-detail',
			array( $this, 'display_entitlement_detail' )
		);

		// Hidden submenu for refund review detail view
		add_submenu_page(
			null,
			__( 'Refund Review Detail', 'ilm-sponsorship-manager' ),
			__( 'Refund Review Detail', 'ilm-sponsorship-manager' ),
			'ilm_manage_sponsorship',
			'ilm-sponsorship-refund-review-detail',
			array( $this, 'display_refund_review_detail' )
		);
	}

	public function init_admin_actions() {
		add_action( 'admin_post_ilm_update_request_status', array( $this, 'handle_update_request_status' ) );
		add_action( 'admin_post_ilm_create_allocation', array( $this, 'handle_create_allocation' ) );
		add_action( 'admin_post_ilm_cancel_allocation', array( $this, 'handle_cancel_allocation' ) );
		add_action( 'admin_post_ilm_retry_fulfillment', array( $this, 'handle_retry_fulfillment' ) );
		add_action( 'admin_post_ilm_resolve_manually', array( $this, 'handle_resolve_manually' ) );
		add_action( 'admin_post_ilm_correct_external_reference', array( $this, 'handle_correct_external_reference' ) );
		add_action( 'admin_post_ilm_request_revocation', array( $this, 'handle_request_revocation' ) );
		add_action( 'admin_post_ilm_dismiss_refund_review', array( $this, 'handle_dismiss_refund_review' ) );
		add_action( 'admin_post_ilm_manual_quota_adjustment', array( $this, 'handle_manual_quota_adjustment' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_styles' ) );
	}

	public function enqueue_admin_styles( $hook ) {
		if ( strpos( $hook, 'ilm-sponsorship' ) === false ) {
			return;
		}
		
		$css = "
		/* Badges */
		.ilm-badge {
			display: inline-flex;
			align-items: center;
			padding: 3px 8px;
			border-radius: 12px;
			font-size: 11px;
			font-weight: 600;
			line-height: 1.2;
			text-transform: uppercase;
			letter-spacing: 0.5px;
			box-shadow: 0 1px 2px rgba(0,0,0,0.05);
		}
		.ilm-badge-green { background-color: #e6f4ea; color: #1e7e34; border: 1px solid #c3e6cb; }
		.ilm-badge-red { background-color: #fceceb; color: #c92a2a; border: 1px solid #f5c6cb; }
		.ilm-badge-yellow { background-color: #fff8e5; color: #856404; border: 1px solid #ffeeba; }
		.ilm-badge-blue { background-color: #e7f1ff; color: #004085; border: 1px solid #b8daff; }
		.ilm-badge-gray { background-color: #f0f0f1; color: #3c434a; border: 1px solid #ccd0d4; }
		
		/* Highlight crucial numbers/data */
		.ilm-highlight { color: #d63638; font-weight: bold; font-size: 1.1em; }
		.ilm-success-text { color: #00a32a; font-weight: bold; }

		/* Compact List Tables */
		.wrap .wp-list-table th, .wrap .wp-list-table td {
			padding: 8px 10px;
			vertical-align: middle;
		}
		.wrap .wp-list-table {
			border-radius: 6px;
			overflow: hidden;
			box-shadow: 0 2px 4px rgba(0,0,0,0.03);
			border: 1px solid #e2e4e7;
		}
		.wrap .wp-list-table thead th {
			background-color: #f8f9fa;
			border-bottom: 2px solid #e2e4e7;
		}

		/* Modern Postboxes */
		.wrap .postbox {
			border-radius: 6px;
			box-shadow: 0 2px 5px rgba(0,0,0,0.04);
			border: 1px solid #e2e4e7;
			margin-bottom: 15px;
		}
		.wrap .postbox-header {
			border-bottom: 1px solid #f0f0f1;
			background-color: #fcfcfc;
			border-radius: 6px 6px 0 0;
		}
		.wrap .postbox-header h2 {
			font-size: 14px;
			font-weight: 600;
			color: #1d2327;
			padding: 10px 15px;
		}
		.wrap .inside {
			padding: 12px 15px;
			margin: 0;
		}

		/* Compact Form Tables inside Postboxes */
		.wrap .postbox .form-table th, .wrap .postbox .form-table td {
			padding: 8px 10px;
		}
		.wrap .postbox .form-table th {
			width: 35%;
			color: #50575e;
			font-weight: 600;
		}

		/* Inputs & Buttons */
		.wrap input[type=number], .wrap input[type=text], .wrap select, .wrap textarea {
			border-radius: 4px;
			border-color: #8c8f94;
			padding: 4px 8px;
		}
		.wrap .button-primary {
			border-radius: 4px;
			background: #2271b1;
			border-color: #2271b1;
			box-shadow: none;
			font-weight: 600;
		}
		.wrap .button-primary:hover {
			background: #135e96;
			border-color: #135e96;
		}

		/* Headings */
		.wrap h1.wp-heading-inline {
			font-weight: 600;
			color: #1d2327;
			margin-bottom: 10px;
		}
		";
		wp_add_inline_style( 'wp-admin', $css );
	}

	public static function get_status_badge( $status ) {
		$label = str_replace( '_', ' ', $status );
		$class = 'ilm-badge-gray';

		if ( in_array( $status, array( 'approved', 'completed', 'active', 'entitled', 'success' ) ) ) {
			$class = 'ilm-badge-green';
		} elseif ( in_array( $status, array( 'rejected', 'failed', 'cancelled', 'revoked', 'error' ) ) ) {
			$class = 'ilm-badge-red';
		} elseif ( in_array( $status, array( 'pending', 'under_review', 'on-hold' ) ) ) {
			$class = 'ilm-badge-yellow';
		} elseif ( in_array( $status, array( 'processing' ) ) ) {
			$class = 'ilm-badge-blue';
		}

		return sprintf( '<span class="ilm-badge %s">%s</span>', esc_attr( $class ), esc_html( $label ) );
	}

	public function display_dashboard() {
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/class-dashboard.php';
		$dashboard = new ILM_Sponsorship_Manager_Dashboard();
		$dashboard->render();
	}

	public function display_contributions() {
		$this->process_contributions_bulk_actions();

		$list_table = new ILM_Sponsorship_Manager_Contributions_List();
		$list_table->prepare_items();

		echo '<div class="wrap"><h1 class="wp-heading-inline">' . esc_html__( 'Sponsorship Contributions', 'ilm-sponsorship-manager' ) . '</h1><hr class="wp-header-end">';

		if ( isset( $_GET['bulk_marked_refunded'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . sprintf( esc_html__( '%d contributions marked as refunded.', 'ilm-sponsorship-manager' ), absint( $_GET['bulk_marked_refunded'] ) ) . '</p></div>';
		}

		echo '<form id="contributions-filter" method="post">';
		$list_table->display();
		echo '</form></div>';
	}

	public function display_requests() {
		// Process bulk actions first
		$this->process_requests_bulk_actions();

		$list_table = new ILM_Sponsorship_Manager_Requests_List();
		$list_table->prepare_items();

		echo '<div class="wrap"><h1 class="wp-heading-inline">' . esc_html__( 'Sponsorship Requests', 'ilm-sponsorship-manager' ) . '</h1><hr class="wp-header-end">';

		// Display notices
		if ( isset( $_GET['bulk_approved'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . sprintf( esc_html__( '%d requests approved successfully.', 'ilm-sponsorship-manager' ), absint( $_GET['bulk_approved'] ) ) . '</p></div>';
		}
		if ( isset( $_GET['bulk_rejected'] ) ) {
			echo '<div class="notice notice-warning is-dismissible"><p>' . sprintf( esc_html__( '%d requests rejected.', 'ilm-sponsorship-manager' ), absint( $_GET['bulk_rejected'] ) ) . '</p></div>';
		}
		if ( isset( $_GET['bulk_cancelled'] ) ) {
			echo '<div class="notice notice-info is-dismissible"><p>' . sprintf( esc_html__( '%d requests cancelled.', 'ilm-sponsorship-manager' ), absint( $_GET['bulk_cancelled'] ) ) . '</p></div>';
		}
		if ( isset( $_GET['bulk_under_review'] ) ) {
			echo '<div class="notice notice-info is-dismissible"><p>' . sprintf( esc_html__( '%d requests marked as Under Review.', 'ilm-sponsorship-manager' ), absint( $_GET['bulk_under_review'] ) ) . '</p></div>';
		}

		echo '<form id="requests-filter" method="post">';
		$list_table->display();
		echo '</form></div>';
	}

	private function process_requests_bulk_actions() {
		$action = '';
		if ( isset( $_POST['action'] ) && '-1' !== $_POST['action'] ) {
			$action = $_POST['action'];
		} elseif ( isset( $_POST['action2'] ) && '-1' !== $_POST['action2'] ) {
			$action = $_POST['action2'];
		}

		if ( ! $action || empty( $_POST['request_ids'] ) ) {
			return;
		}

		check_admin_referer( 'bulk-requests' );

		if ( ! current_user_can( 'ilm_review_sponsorship_requests' ) ) {
			wp_die( esc_html__( 'You do not have permission to review requests.', 'ilm-sponsorship-manager' ) );
		}

		$request_ids      = array_map( 'absint', $_POST['request_ids'] );
		$approved_count   = 0;
		$rejected_count   = 0;
		$cancelled_count  = 0;
		$review_count     = 0;
		$deleted_count    = 0;

		require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/class-approval.php';

		foreach ( $request_ids as $req_id ) {
			$request = ILM_Sponsorship_Manager_Request::get( $req_id );
			if ( ! $request ) {
				continue;
			}

			if ( 'bulk_approve' === $action ) {
				try {
					ILM_Sponsorship_Manager_Approval::approve_request( $request->id, get_current_user_id() );
					$approved_count++;
				} catch ( Exception $e ) {
					ILM_Sponsorship_Manager_Logger::log( 'Bulk approve failed for Request #' . $request->id . ': ' . $e->getMessage(), 'request', $request->id );
				}
			} elseif ( 'bulk_reject' === $action ) {
				try {
					ILM_Sponsorship_Manager_Approval::reject_request( $request->id, get_current_user_id(), 'Bulk rejected by admin.' );
					$rejected_count++;
				} catch ( Exception $e ) {
					ILM_Sponsorship_Manager_Logger::log( 'Bulk reject failed for Request #' . $request->id . ': ' . $e->getMessage(), 'request', $request->id );
				}
			} elseif ( 'bulk_cancel' === $action ) {
				$result = ILM_Sponsorship_Manager_Request::update_status( $request->id, 'cancelled' );
				if ( ! is_wp_error( $result ) ) {
					$cancelled_count++;
				}
			} elseif ( 'bulk_under_review' === $action ) {
				$result = ILM_Sponsorship_Manager_Request::update_status( $request->id, 'under_review' );
				if ( ! is_wp_error( $result ) ) {
					$review_count++;
				}
			} elseif ( 'bulk_delete' === $action ) {
				global $wpdb;
				$table = $wpdb->prefix . 'ilm_sponsorship_requests';
				$deleted = $wpdb->delete( $table, array( 'id' => $request->id ), array( '%d' ) );
				if ( $deleted ) {
					$deleted_count++;
					ILM_Sponsorship_Manager_Logger::log( 'Request deleted.', 'request', $request->id );
				}
			}
		}

		$redirect = admin_url( 'admin.php?page=ilm-sponsorship-requests' );
		if ( $approved_count > 0 )  { $redirect = add_query_arg( 'bulk_approved', $approved_count, $redirect ); }
		if ( $rejected_count > 0 )  { $redirect = add_query_arg( 'bulk_rejected', $rejected_count, $redirect ); }
		if ( $cancelled_count > 0 ) { $redirect = add_query_arg( 'bulk_cancelled', $cancelled_count, $redirect ); }
		if ( $review_count > 0 )    { $redirect = add_query_arg( 'bulk_under_review', $review_count, $redirect ); }
		if ( $deleted_count > 0 )   { $redirect = add_query_arg( 'bulk_deleted', $deleted_count, $redirect ); }

		wp_safe_redirect( $redirect );
		exit;
	}

	private function process_contributions_bulk_actions() {
		$action = '';
		if ( isset( $_POST['action'] ) && '-1' !== $_POST['action'] ) {
			$action = $_POST['action'];
		} elseif ( isset( $_POST['action2'] ) && '-1' !== $_POST['action2'] ) {
			$action = $_POST['action2'];
		}

		if ( ! $action || empty( $_POST['contribution_ids'] ) ) {
			return;
		}

		check_admin_referer( 'bulk-contributions' );

		if ( ! current_user_can( 'ilm_manage_sponsorship' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage contributions.', 'ilm-sponsorship-manager' ) );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';
		$ids   = array_map( 'absint', $_POST['contribution_ids'] );
		$count         = 0;
		$deleted_count = 0;

		if ( 'bulk_mark_refunded' === $action ) {
			foreach ( $ids as $cid ) {
				$updated = $wpdb->update(
					$table,
					array( 'status' => 'refunded', 'updated_at' => current_time( 'mysql', true ) ),
					array( 'id' => $cid ),
					array( '%s', '%s' ),
					array( '%d' )
				);
				if ( $updated ) {
					ILM_Sponsorship_Manager_Logger::log( 'sponsorship_contribution_bulk_refunded', 'contribution', $cid );
					$count++;
				}
			}
		} elseif ( 'bulk_delete' === $action ) {
			foreach ( $ids as $cid ) {
				$deleted = $wpdb->delete( $table, array( 'id' => $cid ), array( '%d' ) );
				if ( $deleted ) {
					ILM_Sponsorship_Manager_Logger::log( 'Contribution deleted.', 'contribution', $cid );
					$deleted_count++;
				}
			}
		}

		$redirect = admin_url( 'admin.php?page=ilm-sponsorship-contributions' );
		if ( $count > 0 ) { $redirect = add_query_arg( 'bulk_marked_refunded', $count, $redirect ); }
		if ( $deleted_count > 0 ) { $redirect = add_query_arg( 'bulk_deleted', $deleted_count, $redirect ); }
		wp_safe_redirect( $redirect );
		exit;
	}

	public function handle_manual_quota_adjustment() {
		check_admin_referer( 'ilm_manual_quota_adjustment_nonce' );

		if ( ! current_user_can( 'ilm_manage_sponsorship' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage quota.', 'ilm-sponsorship-manager' ) );
		}

		$target_id = isset( $_POST['target_id'] ) ? absint( $_POST['target_id'] ) : 0;
		$quantity  = isset( $_POST['quantity'] ) ? intval( $_POST['quantity'] ) : 0;
		$notes     = isset( $_POST['notes'] ) ? sanitize_text_field( $_POST['notes'] ) : '';

		if ( ! $target_id || 0 === $quantity ) {
			wp_safe_redirect( add_query_arg( 'quota_error', urlencode( 'Invalid target or quantity.' ), admin_url( 'admin.php?page=ilm-sponsorship-quota' ) ) );
			exit;
		}

		require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/class-contribution.php';

		$redirect = admin_url( 'admin.php?page=ilm-sponsorship-quota' );

		if ( $quantity > 0 ) {
			// Add Quota
			$contribution_data = array(
				'sponsor_user_id' => get_current_user_id(),
				'order_id'        => 0, // Manual admin entry
				'target_type'     => 'product',
				'target_id'       => $target_id,
				'quantity'        => $quantity,
				'amount'          => 0, // Internal quota has no money value attached
			);
			$contribution = ILM_Sponsorship_Manager_Contribution::create( $contribution_data );
			
			if ( ! $contribution ) {
				wp_safe_redirect( add_query_arg( 'quota_error', urlencode( 'Failed to create contribution.' ), $redirect ) );
				exit;
			}
			
			ILM_Sponsorship_Manager_Logger::log( sprintf( 'Manual Quota ADD: Added %d units for target %d by Admin. Note: %s', $quantity, $target_id, $notes ), 'contribution', $contribution );
			wp_safe_redirect( add_query_arg( 'quota_updated', 1, $redirect ) );
			exit;
			
		} else {
			// Subtract Quota
			$quantity_to_reduce = abs( $quantity );
			
			global $wpdb;
			$table_contrib = $wpdb->prefix . 'ilm_sponsorship_contributions';
			
			// Get active contributions with available quota for this target
			$contributions = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table_contrib} WHERE target_type = 'product' AND target_id = %d AND available_quantity > 0 ORDER BY created_at ASC", $target_id ) );
			
			$remaining_to_reduce = $quantity_to_reduce;
			
			foreach ( $contributions as $c ) {
				if ( $remaining_to_reduce <= 0 ) {
					break;
				}
				
				$contribution_obj = ILM_Sponsorship_Manager_Contribution::get( $c->id );
				if ( ! $contribution_obj ) continue;

				$deduct = min( $contribution_obj->available_quantity, $remaining_to_reduce );
				
				$wpdb->update(
					$table_contrib,
					array( 'available_quantity' => $contribution_obj->available_quantity - $deduct ),
					array( 'id' => $contribution_obj->id ),
					array( '%d' ),
					array( '%d' )
				);
				
				ILM_Sponsorship_Manager_Logger::log( sprintf( 'Manual Quota DEDUCT: Removed %d units by Admin. Note: %s', $deduct, $notes ), 'contribution', $contribution_obj->id );
				
				$remaining_to_reduce -= $deduct;
			}
			
			if ( $remaining_to_reduce > 0 ) {
				wp_safe_redirect( add_query_arg( 'quota_error', urlencode( 'Not enough available quota to subtract the requested amount. Reduced by ' . ( $quantity_to_reduce - $remaining_to_reduce ) . ' units instead.' ), $redirect ) );
				exit;
			}
			
			wp_safe_redirect( add_query_arg( 'quota_updated', 1, $redirect ) );
			exit;
		}
	}

	public function display_allocations() {
		$list_table = new ILM_Sponsorship_Manager_Allocations_List();
		$list_table->prepare_items();

		echo '<div class="wrap"><h1>' . esc_html__( 'Sponsorship Allocations', 'ilm-sponsorship-manager' ) . '</h1>';
		
		if ( isset( $_GET['msg'] ) ) {
			if ( 'cancelled' === $_GET['msg'] ) {
				echo '<div class="ilm-notice ilm-success"><p>' . esc_html__( 'Allocation cancelled successfully.', 'ilm-sponsorship-manager' ) . '</p></div>';
			} elseif ( 'error' === $_GET['msg'] && isset( $_GET['reason'] ) ) {
				echo '<div class="ilm-notice ilm-error"><p>' . esc_html( urldecode( $_GET['reason'] ) ) . '</p></div>';
			}
		}

		$list_table->display();
		echo '</div>';
	}

	public function display_entitlements() {
		require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'admin/class-entitlements.php';
		$this->process_entitlements_bulk_actions();

		$list_table = new ILM_Sponsorship_Manager_Entitlements_List();
		$list_table->prepare_items();

		echo '<div class="wrap"><h1 class="wp-heading-inline">' . esc_html__( 'Sponsorship Entitlements', 'ilm-sponsorship-manager' ) . '</h1><hr class="wp-header-end">';

		if ( isset( $_GET['bulk_retried'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . sprintf( esc_html__( '%d entitlements queued for retry.', 'ilm-sponsorship-manager' ), absint( $_GET['bulk_retried'] ) ) . '</p></div>';
		}
		if ( isset( $_GET['bulk_revoked'] ) ) {
			echo '<div class="notice notice-warning is-dismissible"><p>' . sprintf( esc_html__( '%d entitlements revoked.', 'ilm-sponsorship-manager' ), absint( $_GET['bulk_revoked'] ) ) . '</p></div>';
		}

		echo '<form id="entitlements-filter" method="post">';
		$list_table->display();
		echo '</form></div>';
	}

	public function display_request_detail() {
		if ( ! current_user_can( 'ilm_review_sponsorship_requests' ) ) {
			wp_die( 'Unauthorized' );
		}

		$request_id = isset( $_GET['request_id'] ) ? absint( $_GET['request_id'] ) : 0;
		$request = ILM_Sponsorship_Manager_Request::get( $request_id );

		if ( ! $request ) {
			echo '<div class="wrap"><p>' . esc_html__( 'Request not found.', 'ilm-sponsorship-manager' ) . '</p></div>';
			return;
		}

		$requester = get_userdata( $request->requester_user_id );
		$reviewer  = $request->reviewed_by ? get_userdata( $request->reviewed_by ) : null;
		
		// Calculate remaining request quantity
		$allocations = ILM_Sponsorship_Manager_Allocation::get_by_request( $request_id );
		$total_allocated = 0;
		foreach ( $allocations as $a ) {
			if ( 'active' === $a->status ) {
				$total_allocated += (int) $a->quantity;
			}
		}
		$r_remaining = max( 0, (int) $request->requested_quantity - $total_allocated );

		// Get available contributions
		$available_contribs = ILM_Sponsorship_Manager_Allocation::get_available_for_request( $request->target_type, $request->target_id );

		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Request Details', 'ilm-sponsorship-manager' ); ?> #<?php echo esc_html( $request->id ); ?></h1>
			<hr class="wp-header-end">
			
			<?php
			if ( isset( $_GET['msg'] ) ) {
				if ( 'success' === $_GET['msg'] ) {
					echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Action completed successfully.', 'ilm-sponsorship-manager' ) . '</p></div>';
				} elseif ( 'error' === $_GET['msg'] && isset( $_GET['reason'] ) ) {
					echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( urldecode( $_GET['reason'] ) ) . '</p></div>';
				}
			}
			?>

			<div id="poststuff">
				<div id="post-body" class="metabox-holder columns-2">
					
					<!-- Main Content -->
					<div id="post-body-content">
						
						<!-- Request Information Postbox -->
						<div class="postbox">
							<div class="postbox-header"><h2 class="hndle"><span><?php esc_html_e( 'Request Information', 'ilm-sponsorship-manager' ); ?></span></h2></div>
							<div class="inside">
								<table class="form-table">
									<tr>
										<th><?php esc_html_e( 'Requester', 'ilm-sponsorship-manager' ); ?></th>
										<td><?php echo $requester ? esc_html( $requester->display_name . ' (' . $requester->user_email . ')' ) : 'Unknown'; ?></td>
									</tr>
									<tr>
										<th><?php esc_html_e( 'Target', 'ilm-sponsorship-manager' ); ?></th>
										<td>
											<?php 
												$title = get_the_title( $request->target_id );
												if ( $title ) {
													echo esc_html( $title ) . ' <span style="color:#888;font-size:11px;">(' . esc_html( $request->target_type ) . ' ID: ' . esc_html( $request->target_id ) . ')</span>';
												} else {
													echo esc_html( $request->target_type . ' ID: ' . $request->target_id ); 
												}
											?>
										</td>
									</tr>
									<tr>
										<th><?php esc_html_e( 'Requested Quantity', 'ilm-sponsorship-manager' ); ?></th>
										<td><?php echo esc_html( $request->requested_quantity ); ?></td>
									</tr>
									<tr>
										<th><?php esc_html_e( 'Status', 'ilm-sponsorship-manager' ); ?></th>
										<td><?php echo self::get_status_badge( $request->status ); ?></td>
									</tr>
									<tr>
										<th><?php esc_html_e( 'Submitted Date', 'ilm-sponsorship-manager' ); ?></th>
										<td><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $request->created_at ) ) ); ?></td>
									</tr>
									<tr>
										<th><?php esc_html_e( 'Applicant Notes', 'ilm-sponsorship-manager' ); ?></th>
										<td>
											<div style="background: #f0f0f1; padding: 10px; border-radius: 4px; font-style: italic;">
												<?php echo $request->applicant_notes ? nl2br( esc_html( $request->applicant_notes ) ) : '<em>' . esc_html__( 'No notes provided.', 'ilm-sponsorship-manager' ) . '</em>'; ?>
											</div>
										</td>
									</tr>
								</table>
							</div>
						</div>

						<!-- Admin Actions Postbox -->
						<div class="postbox">
							<div class="postbox-header"><h2 class="hndle"><span><?php esc_html_e( 'Admin Actions', 'ilm-sponsorship-manager' ); ?></span></h2></div>
							<div class="inside">
								<form method="POST" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="ilm_update_request_status">
									<input type="hidden" name="request_id" value="<?php echo esc_attr( $request->id ); ?>">
									<?php wp_nonce_field( 'ilm_update_request_nonce', '_wpnonce' ); ?>

									<table class="form-table">
										<tr>
											<th><label for="new_status"><?php esc_html_e( 'Update Status', 'ilm-sponsorship-manager' ); ?></label></th>
											<td>
												<select name="new_status" id="new_status">
													<option value="under_review" <?php selected( $request->status, 'under_review' ); ?>>Take Under Review</option>
													<option value="approved" <?php selected( $request->status, 'approved' ); ?>>Approve (Move to Waiting for Allocation)</option>
													<option value="rejected" <?php selected( $request->status, 'rejected' ); ?>>Reject</option>
													<option value="cancelled" <?php selected( $request->status, 'cancelled' ); ?>>Cancel</option>
												</select>
											</td>
										</tr>
										<tr>
											<th><label for="rejection_reason"><?php esc_html_e( 'Rejection Reason', 'ilm-sponsorship-manager' ); ?></label></th>
											<td>
												<textarea name="rejection_reason" id="rejection_reason" rows="3" class="large-text" placeholder="Required if rejecting..."><?php echo esc_textarea( $request->rejection_reason ); ?></textarea>
											</td>
										</tr>
										<tr>
											<th><label for="admin_notes"><?php esc_html_e( 'Admin Notes (Internal)', 'ilm-sponsorship-manager' ); ?></label></th>
											<td>
												<textarea name="admin_notes" id="admin_notes" rows="3" class="large-text"><?php echo esc_textarea( $request->admin_notes ); ?></textarea>
											</td>
										</tr>
										<tr>
											<th><?php esc_html_e( 'Force Override', 'ilm-sponsorship-manager' ); ?></th>
											<td>
												<label>
													<input type="checkbox" name="admin_override" id="admin_override" value="1">
													<strong><?php esc_html_e( 'Bypass eligibility/access validation', 'ilm-sponsorship-manager' ); ?></strong>
												</label>
												<div id="override_reason_container" style="display:none; margin-top: 10px;">
													<textarea name="override_reason" id="override_reason" rows="2" class="large-text" placeholder="Reason for override..."></textarea>
												</div>
											</td>
										</tr>
									</table>

									<script>
										document.getElementById('admin_override').addEventListener('change', function() {
											document.getElementById('override_reason_container').style.display = this.checked ? 'block' : 'none';
										});
									</script>

									<p class="submit">
										<button type="submit" class="button button-primary"><?php esc_html_e( 'Update Request', 'ilm-sponsorship-manager' ); ?></button>
									</p>
								</form>
							</div>
						</div>

					</div> <!-- /#post-body-content -->

					<!-- Sidebar -->
					<div id="postbox-container-1" class="postbox-container">
						
						<!-- Availability Postbox -->
						<div class="postbox">
							<div class="postbox-header"><h2 class="hndle"><span><?php esc_html_e( 'Sponsorship Availability', 'ilm-sponsorship-manager' ); ?></span></h2></div>
							<div class="inside">
								<ul style="margin: 0 0 15px 0; padding: 0; list-style: none;">
									<li style="padding: 8px 0; border-bottom: 1px solid #f0f0f1; display: flex; justify-content: space-between;">
										<strong><?php esc_html_e( 'Requested', 'ilm-sponsorship-manager' ); ?>:</strong>
										<span><?php echo esc_html( $request->requested_quantity ); ?></span>
									</li>
									<li style="padding: 8px 0; border-bottom: 1px solid #f0f0f1; display: flex; justify-content: space-between;">
										<strong><?php esc_html_e( 'Allocated', 'ilm-sponsorship-manager' ); ?>:</strong>
										<span><?php echo esc_html( $total_allocated ); ?></span>
									</li>
									<li style="padding: 8px 0; display: flex; justify-content: space-between;">
										<strong><?php esc_html_e( 'Remaining', 'ilm-sponsorship-manager' ); ?>:</strong>
										<span style="font-weight: bold; color: #d63638;"><?php echo esc_html( $r_remaining ); ?></span>
									</li>
								</ul>

								<?php if ( 'waiting_for_allocation' === $request->status && $r_remaining > 0 ) : ?>
									<hr style="margin: 15px 0; border: 0; border-top: 1px solid #ccd0d4;">
									<h3 style="margin-top: 0;"><?php esc_html_e( 'Allocate Contribution', 'ilm-sponsorship-manager' ); ?></h3>
									<?php if ( empty( $available_contribs ) ) : ?>
										<div class="notice notice-warning inline"><p><?php esc_html_e( 'No available contributions for this target.', 'ilm-sponsorship-manager' ); ?></p></div>
									<?php else : ?>
										<form method="POST" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
											<input type="hidden" name="action" value="ilm_create_allocation">
											<input type="hidden" name="request_id" value="<?php echo esc_attr( $request->id ); ?>">
											<input type="hidden" name="idempotency_key" value="<?php echo esc_attr( wp_generate_password( 24, false ) ); ?>">
											<?php wp_nonce_field( 'ilm_create_allocation_nonce', '_wpnonce_alloc' ); ?>
											
											<p>
												<label for="contribution_id" style="display:block; margin-bottom: 5px;"><strong><?php esc_html_e( 'Select Contribution:', 'ilm-sponsorship-manager' ); ?></strong></label>
												<select name="contribution_id" id="contribution_id" style="width: 100%;">
													<?php foreach ( $available_contribs as $c ) : ?>
														<option value="<?php echo esc_attr( $c->id ); ?>">
															ID: #<?php echo esc_html( $c->id ); ?> | Avail: <?php echo esc_html( $c->available_quantity ); ?> | <?php echo esc_html( $c->status ); ?>
														</option>
													<?php endforeach; ?>
												</select>
											</p>
											<p>
												<label for="quantity" style="display:block; margin-bottom: 5px;"><strong><?php esc_html_e( 'Quantity to Allocate:', 'ilm-sponsorship-manager' ); ?></strong></label>
												<input type="number" name="quantity" id="quantity" class="small-text" value="<?php echo esc_attr( min( $r_remaining, $available_contribs[0]->available_quantity ) ); ?>" min="1" max="<?php echo esc_attr( $r_remaining ); ?>">
											</p>
											<p>
												<button type="submit" class="button button-primary" style="width: 100%; text-align: center;" onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to allocate these units?', 'ilm-sponsorship-manager' ); ?>');"><?php esc_html_e( 'Allocate Now', 'ilm-sponsorship-manager' ); ?></button>
											</p>
										</form>
									<?php endif; ?>
								<?php endif; ?>
							</div>
						</div>

					</div> <!-- /#postbox-container-1 -->
				</div> <!-- /#post-body -->
			</div> <!-- /#poststuff -->
		</div>
		<?php
	}

	public function display_contribution_detail() {
		if ( ! current_user_can( 'ilm_manage_sponsorship' ) ) {
			wp_die( 'Unauthorized' );
		}

		global $wpdb;
		$contribution_id = isset( $_GET['contribution_id'] ) ? absint( $_GET['contribution_id'] ) : 0;
		
		$table_contrib = $wpdb->prefix . 'ilm_sponsorship_contributions';
		$contribution = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_contrib WHERE id = %d", $contribution_id ) );

		if ( ! $contribution ) {
			echo '<div class="wrap"><p>' . esc_html__( 'Contribution not found.', 'ilm-sponsorship-manager' ) . '</p></div>';
			return;
		}

		$allocations = ILM_Sponsorship_Manager_Allocation::get_by_contribution( $contribution_id );

		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Contribution Details', 'ilm-sponsorship-manager' ); ?> #<?php echo esc_html( $contribution->id ); ?></h1>
			
			<table class="form-table">
				<tr>
					<th>Target</th>
					<td><?php echo esc_html( $contribution->target_type . ' ID: ' . $contribution->target_id ); ?></td>
				</tr>
				<tr>
					<th>Total Quantity</th>
					<td><?php echo esc_html( $contribution->quantity ); ?></td>
				</tr>
				<tr>
					<th>Allocated Quantity</th>
					<td><?php echo esc_html( $contribution->allocated_quantity ); ?></td>
				</tr>
				<tr>
					<th>Refunded Quantity</th>
					<td><?php echo esc_html( $contribution->refunded_quantity ); ?></td>
				</tr>
				<tr>
					<th>Available Quantity</th>
					<td><strong><?php echo esc_html( $contribution->available_quantity ); ?></strong></td>
				</tr>
				<tr>
					<th>Status</th>
					<td><strong><?php echo esc_html( strtoupper( $contribution->status ) ); ?></strong></td>
				</tr>
			</table>

			<hr>

			<h2><?php esc_html_e( 'Allocation History', 'ilm-sponsorship-manager' ); ?></h2>
			<?php if ( empty( $allocations ) ) : ?>
				<p><?php esc_html_e( 'No allocations yet.', 'ilm-sponsorship-manager' ); ?></p>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th>ID</th>
							<th>Request</th>
							<th>Recipient</th>
							<th>Quantity</th>
							<th>Status</th>
							<th>Date</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $allocations as $alloc ) : 
							$user = get_userdata( $alloc->recipient_user_id );
							$req_link = admin_url( 'admin.php?page=ilm-sponsorship-request-detail&request_id=' . $alloc->request_id );
						?>
						<tr>
							<td>#<?php echo esc_html( $alloc->id ); ?></td>
							<td><a href="<?php echo esc_url( $req_link ); ?>">#<?php echo esc_html( $alloc->request_id ); ?></a></td>
							<td><?php echo $user ? esc_html( $user->display_name ) : 'User #' . esc_html( $alloc->recipient_user_id ); ?></td>
							<td><?php echo esc_html( $alloc->quantity ); ?></td>
							<td><?php echo esc_html( $alloc->status ); ?></td>
							<td><?php echo esc_html( $alloc->created_at ); ?></td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	public function display_entitlement_detail() {
		if ( ! current_user_can( 'ilm_manage_sponsorship' ) ) {
			wp_die( 'Unauthorized' );
		}

		$entitlement_id = isset( $_GET['entitlement_id'] ) ? absint( $_GET['entitlement_id'] ) : 0;
		$entitlement = ILM_Sponsorship_Manager_Entitlement::get( $entitlement_id );

		if ( ! $entitlement ) {
			echo '<div class="wrap"><p>' . esc_html__( 'Entitlement not found.', 'ilm-sponsorship-manager' ) . '</p></div>';
			return;
		}

		$user = get_userdata( $entitlement->recipient_user_id );

		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Entitlement Details', 'ilm-sponsorship-manager' ); ?> #<?php echo esc_html( $entitlement->id ); ?></h1>
			
			<?php
			if ( isset( $_GET['msg'] ) ) {
				if ( 'success' === $_GET['msg'] ) {
					echo '<div class="ilm-notice ilm-success"><p>' . esc_html__( 'Action completed successfully.', 'ilm-sponsorship-manager' ) . '</p></div>';
				} elseif ( 'error' === $_GET['msg'] && isset( $_GET['reason'] ) ) {
					echo '<div class="ilm-notice ilm-error"><p>' . esc_html( urldecode( $_GET['reason'] ) ) . '</p></div>';
				}
			}
			?>

			<table class="form-table">
				<tr>
					<th>Allocation ID</th>
					<td>#<?php echo esc_html( $entitlement->allocation_id ); ?></td>
				</tr>
				<tr>
					<th>Recipient</th>
					<td><?php echo $user ? esc_html( $user->display_name ) : 'User #' . esc_html( $entitlement->recipient_user_id ); ?></td>
				</tr>
				<tr>
					<th>Target</th>
					<td><?php echo esc_html( $entitlement->target_type . ' ID: ' . $entitlement->target_id ); ?></td>
				</tr>
				<tr>
					<th>Provider</th>
					<td><?php echo esc_html( $entitlement->provider ? $entitlement->provider : '-' ); ?></td>
				</tr>
				<tr>
					<th>Status</th>
					<td><strong><?php echo esc_html( strtoupper( $entitlement->status ) ); ?></strong></td>
				</tr>
				<tr>
					<th>External Reference</th>
					<td><?php echo esc_html( $entitlement->external_reference ); ?></td>
				</tr>
				<tr>
					<th>Attempt Count</th>
					<td><?php echo esc_html( $entitlement->attempt_count ); ?></td>
				</tr>
				<tr>
					<th>Last Attempt</th>
					<td><?php echo esc_html( $entitlement->last_attempt_at ); ?></td>
				</tr>
				<tr>
					<th>Fulfilled At</th>
					<td><?php echo esc_html( $entitlement->fulfilled_at ); ?></td>
				</tr>
				<tr>
					<th>Failure Code</th>
					<td><?php echo esc_html( $entitlement->failure_code ); ?></td>
				</tr>
				<tr>
					<th>Failure Message</th>
					<td><?php echo esc_html( $entitlement->failure_message ); ?></td>
				</tr>
			</table>

			<?php if ( in_array( $entitlement->status, array( 'failed', 'failed_permanent', 'pending' ) ) ) : ?>
				<hr>
				<div style="display: flex; gap: 20px;">
					<div style="flex:1;">
						<h2>Manual Fulfillment Retry</h2>
						<form method="POST" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="ilm_retry_fulfillment">
							<input type="hidden" name="entitlement_id" value="<?php echo esc_attr( $entitlement->id ); ?>">
							<?php wp_nonce_field( 'ilm_retry_fulfillment_nonce', '_wpnonce_retry' ); ?>
							
							<?php if ( 'failed_permanent' === $entitlement->status ) : ?>
								<p style="color:red; font-size:14px; font-weight:bold; background: #ffebeb; padding: 10px; border-left: 4px solid red;">
									Automatic fulfillment is unavailable for this target. Administrator action is required.<br><br>
									<span style="font-weight:normal; font-size:13px;">Retrying will only be useful if the provider configuration or implementation has changed.</span>
								</p>
							<?php endif; ?>

							<p>
								<button type="submit" class="button button-primary">Retry Fulfillment</button>
							</p>
						</form>
					</div>

					<div style="flex:1; background: #fff; padding: 15px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
						<h2>Resolve Manually</h2>
						<form method="POST" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="ilm_resolve_manually">
							<input type="hidden" name="entitlement_id" value="<?php echo esc_attr( $entitlement->id ); ?>">
							<?php wp_nonce_field( 'ilm_resolve_manually_nonce', '_wpnonce_resolve' ); ?>

							<p>
								<label for="external_reference"><strong>External Reference (Required):</strong></label><br>
								<input type="text" name="external_reference" id="external_reference" class="regular-text" required>
							</p>
							<p>
								<label for="provider_reference"><strong>Provider Reference (Optional):</strong></label><br>
								<input type="text" name="provider_reference" id="provider_reference" class="regular-text">
							</p>
							<p>
								<label for="fulfillment_notes"><strong>Fulfillment Notes (Required):</strong></label><br>
								<textarea name="fulfillment_notes" id="fulfillment_notes" rows="3" class="large-text" required></textarea>
							</p>
							<p>
								<label>
									<input type="checkbox" name="confirm_fulfillment" required>
									<strong>I confirm that this sponsorship has been fulfilled externally.</strong>
								</label>
							</p>
							<p>
								<button type="submit" class="button button-primary">Mark as Fulfilled</button>
							</p>
						</form>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $entitlement->external_reference ) ) : ?>
				<hr>
				<h2>Correct External Reference</h2>
				<form method="POST" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="ilm_correct_external_reference">
					<input type="hidden" name="entitlement_id" value="<?php echo esc_attr( $entitlement->id ); ?>">
					<input type="hidden" name="old_reference" value="<?php echo esc_attr( $entitlement->external_reference ); ?>">
					<?php wp_nonce_field( 'ilm_correct_external_reference_nonce', '_wpnonce_correct' ); ?>

					<p>
						<label for="new_reference"><strong>New External Reference (Required):</strong></label><br>
						<input type="text" name="new_reference" id="new_reference" class="regular-text" required>
					</p>
					<p>
						<label for="correction_reason"><strong>Correction Reason (Required):</strong></label><br>
						<textarea name="correction_reason" id="correction_reason" rows="2" class="large-text" required></textarea>
					</p>
					<p>
						<button type="submit" class="button button-secondary">Correct Reference</button>
					</p>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	public function handle_update_request_status() {
		if ( ! current_user_can( 'ilm_review_sponsorship_requests' ) ) {
			wp_die( 'Unauthorized' );
		}

		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'ilm_update_request_nonce' ) ) {
			wp_die( 'Security check failed.' );
		}

		$request_id       = isset( $_POST['request_id'] ) ? absint( $_POST['request_id'] ) : 0;
		$new_status       = isset( $_POST['new_status'] ) ? sanitize_text_field( $_POST['new_status'] ) : '';
		$rejection_reason = isset( $_POST['rejection_reason'] ) ? sanitize_textarea_field( $_POST['rejection_reason'] ) : '';
		$admin_notes      = isset( $_POST['admin_notes'] ) ? sanitize_textarea_field( $_POST['admin_notes'] ) : '';
		$admin_override   = isset( $_POST['admin_override'] ) && '1' === $_POST['admin_override'];
		$override_reason  = isset( $_POST['override_reason'] ) ? sanitize_textarea_field( $_POST['override_reason'] ) : '';

		if ( 'approved' === $new_status ) {
			$result = ILM_Sponsorship_Manager_Approval::process_approval( $request_id, $admin_override, $override_reason );
			if ( ! is_wp_error( $result ) && ! empty( $admin_notes ) ) {
				// Save admin notes if present
				ILM_Sponsorship_Manager_Request::update_status( $request_id, 'allocated', $admin_notes );
			}
		} else {
			$result = ILM_Sponsorship_Manager_Request::update_status( $request_id, $new_status, $admin_notes, $rejection_reason, $admin_override, $override_reason );
		}

		$redirect_url = admin_url( 'admin.php?page=ilm-sponsorship-request-detail&request_id=' . $request_id );

		if ( is_wp_error( $result ) ) {
			$redirect_url = add_query_arg( array( 'msg' => 'error', 'reason' => urlencode( $result->get_error_message() ) ), $redirect_url );
		} else {
			$redirect_url = add_query_arg( 'msg', 'success', $redirect_url );
		}

		wp_safe_redirect( $redirect_url );
		exit;
	}

	public function handle_create_allocation() {
		if ( ! current_user_can( 'ilm_manage_sponsorship' ) ) {
			wp_die( 'Unauthorized' );
		}

		if ( ! isset( $_POST['_wpnonce_alloc'] ) || ! wp_verify_nonce( $_POST['_wpnonce_alloc'], 'ilm_create_allocation_nonce' ) ) {
			wp_die( 'Security check failed.' );
		}

		$request_id      = isset( $_POST['request_id'] ) ? absint( $_POST['request_id'] ) : 0;
		$contribution_id = isset( $_POST['contribution_id'] ) ? absint( $_POST['contribution_id'] ) : 0;
		$quantity        = isset( $_POST['quantity'] ) ? absint( $_POST['quantity'] ) : 0;
		$idempotency_key = isset( $_POST['idempotency_key'] ) ? sanitize_text_field( $_POST['idempotency_key'] ) : '';

		$result = ILM_Sponsorship_Manager_Allocation::create( $contribution_id, $request_id, $quantity, $idempotency_key );

		$redirect_url = admin_url( 'admin.php?page=ilm-sponsorship-request-detail&request_id=' . $request_id );

		if ( is_wp_error( $result ) ) {
			$redirect_url = add_query_arg( array( 'msg' => 'error', 'reason' => urlencode( $result->get_error_message() ) ), $redirect_url );
		} else {
			$redirect_url = add_query_arg( 'msg', 'success', $redirect_url );
		}

		wp_safe_redirect( $redirect_url );
		exit;
	}

	public function handle_cancel_allocation() {
		if ( ! current_user_can( 'ilm_manage_sponsorship' ) ) {
			wp_die( 'Unauthorized' );
		}

		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'ilm_cancel_allocation_nonce' ) ) {
			wp_die( 'Security check failed.' );
		}

		$allocation_id = isset( $_GET['allocation_id'] ) ? absint( $_GET['allocation_id'] ) : 0;

		$result = ILM_Sponsorship_Manager_Allocation::cancel( $allocation_id );

		$redirect_url = admin_url( 'admin.php?page=ilm-sponsorship-allocations' );

		if ( is_wp_error( $result ) ) {
			$redirect_url = add_query_arg( array( 'msg' => 'error', 'reason' => urlencode( $result->get_error_message() ) ), $redirect_url );
		} else {
			$redirect_url = add_query_arg( 'msg', 'cancelled', $redirect_url );
		}

		wp_safe_redirect( $redirect_url );
		exit;
	}

	public function handle_retry_fulfillment() {
		if ( ! current_user_can( 'ilm_manage_sponsorship' ) ) {
			wp_die( 'Unauthorized' );
		}

		if ( ! isset( $_POST['_wpnonce_retry'] ) || ! wp_verify_nonce( $_POST['_wpnonce_retry'], 'ilm_retry_fulfillment_nonce' ) ) {
			wp_die( 'Security check failed.' );
		}

		$entitlement_id = isset( $_POST['entitlement_id'] ) ? absint( $_POST['entitlement_id'] ) : 0;
		$result = new WP_Error( 'not_supported', 'Manual retry is no longer supported. Fulfillment is tied to WooCommerce order completion.' );

		$redirect_url = admin_url( 'admin.php?page=ilm-sponsorship-entitlement-detail&entitlement_id=' . $entitlement_id );

		if ( is_wp_error( $result ) ) {
			$redirect_url = add_query_arg( array( 'msg' => 'error', 'reason' => urlencode( $result->get_error_message() ) ), $redirect_url );
		} else {
			$redirect_url = add_query_arg( 'msg', 'success', $redirect_url );
		}

		wp_safe_redirect( $redirect_url );
		exit;
	}

	public function handle_resolve_manually() {
		if ( ! current_user_can( 'ilm_manage_sponsorship' ) ) {
			wp_die( 'Unauthorized' );
		}

		if ( ! isset( $_POST['_wpnonce_resolve'] ) || ! wp_verify_nonce( $_POST['_wpnonce_resolve'], 'ilm_resolve_manually_nonce' ) ) {
			wp_die( 'Security check failed.' );
		}

		$entitlement_id     = isset( $_POST['entitlement_id'] ) ? absint( $_POST['entitlement_id'] ) : 0;
		$external_reference = isset( $_POST['external_reference'] ) ? sanitize_text_field( $_POST['external_reference'] ) : '';
		$provider_reference = isset( $_POST['provider_reference'] ) ? sanitize_text_field( $_POST['provider_reference'] ) : '';
		$fulfillment_notes  = isset( $_POST['fulfillment_notes'] ) ? sanitize_textarea_field( $_POST['fulfillment_notes'] ) : '';
		$confirm            = isset( $_POST['confirm_fulfillment'] ) ? true : false;

		$redirect_url = admin_url( 'admin.php?page=ilm-sponsorship-entitlement-detail&entitlement_id=' . $entitlement_id );

		if ( ! $confirm || empty( $external_reference ) || empty( $fulfillment_notes ) ) {
			wp_safe_redirect( add_query_arg( array( 'msg' => 'error', 'reason' => urlencode( 'Missing required fields or confirmation.' ) ), $redirect_url ) );
			exit;
		}

		do_action( 'ilm_sponsorship_manual_fulfillment_started', $entitlement_id );

		$result = ILM_Sponsorship_Manager_Entitlement::resolve_manually( $entitlement_id, $external_reference, $provider_reference, $fulfillment_notes );

		if ( is_wp_error( $result ) ) {
			$redirect_url = add_query_arg( array( 'msg' => 'error', 'reason' => urlencode( $result->get_error_message() ) ), $redirect_url );
		} else {
			do_action( 'ilm_sponsorship_fulfillment_succeeded', $entitlement_id );
			$redirect_url = add_query_arg( 'msg', 'success', $redirect_url );
		}

		wp_safe_redirect( $redirect_url );
		exit;
	}

	public function handle_correct_external_reference() {
		if ( ! current_user_can( 'ilm_manage_sponsorship' ) ) {
			wp_die( 'Unauthorized' );
		}

		if ( ! isset( $_POST['_wpnonce_correct'] ) || ! wp_verify_nonce( $_POST['_wpnonce_correct'], 'ilm_correct_external_reference_nonce' ) ) {
			wp_die( 'Security check failed.' );
		}

		$entitlement_id = isset( $_POST['entitlement_id'] ) ? absint( $_POST['entitlement_id'] ) : 0;
		$old_reference  = isset( $_POST['old_reference'] ) ? sanitize_text_field( $_POST['old_reference'] ) : '';
		$new_reference  = isset( $_POST['new_reference'] ) ? sanitize_text_field( $_POST['new_reference'] ) : '';
		$reason         = isset( $_POST['correction_reason'] ) ? sanitize_textarea_field( $_POST['correction_reason'] ) : '';

		$redirect_url = admin_url( 'admin.php?page=ilm-sponsorship-entitlement-detail&entitlement_id=' . $entitlement_id );

		if ( empty( $new_reference ) || empty( $reason ) ) {
			wp_safe_redirect( add_query_arg( array( 'msg' => 'error', 'reason' => urlencode( 'Missing required fields.' ) ), $redirect_url ) );
			exit;
		}

		$result = ILM_Sponsorship_Manager_Entitlement::correct_external_reference( $entitlement_id, $old_reference, $new_reference, $reason );

		if ( is_wp_error( $result ) ) {
			$redirect_url = add_query_arg( array( 'msg' => 'error', 'reason' => urlencode( $result->get_error_message() ) ), $redirect_url );
		} else {
			$redirect_url = add_query_arg( 'msg', 'success', $redirect_url );
		}

		wp_safe_redirect( $redirect_url );
		exit;
	}

	public function render_quota_page() {
		$dashboard = new ILM_Sponsorship_Manager_Quota_Dashboard();
		$dashboard->render();
	}

	public function display_refund_reviews() {
		require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'admin/class-refund-reviews.php';
		$this->process_refund_reviews_bulk_actions();

		$list_table = new ILM_Sponsorship_Manager_Refund_Reviews_Table();
		$list_table->prepare_items();

		echo '<div class="wrap"><h1 class="wp-heading-inline">' . esc_html__( 'Refund Reviews', 'ilm-sponsorship-manager' ) . '</h1><hr class="wp-header-end">';

		if ( isset( $_GET['msg'] ) ) {
			if ( 'success' === $_GET['msg'] ) {
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Action completed successfully.', 'ilm-sponsorship-manager' ) . '</p></div>';
			} elseif ( 'error' === $_GET['msg'] && isset( $_GET['reason'] ) ) {
				echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( urldecode( $_GET['reason'] ) ) . '</p></div>';
			}
		}
		if ( isset( $_GET['bulk_dismissed'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . sprintf( esc_html__( '%d refund reviews dismissed.', 'ilm-sponsorship-manager' ), absint( $_GET['bulk_dismissed'] ) ) . '</p></div>';
		}

		echo '<form id="refund-reviews-filter" method="post">';
		$list_table->display();
		echo '</form></div>';
	}

	private function process_entitlements_bulk_actions() {
		$action = '';
		if ( isset( $_POST['action'] ) && '-1' !== $_POST['action'] ) {
			$action = $_POST['action'];
		} elseif ( isset( $_POST['action2'] ) && '-1' !== $_POST['action2'] ) {
			$action = $_POST['action2'];
		}

		if ( ! $action || empty( $_POST['entitlement_ids'] ) ) {
			return;
		}

		check_admin_referer( 'bulk-entitlements' );

		if ( ! current_user_can( 'ilm_manage_sponsorship' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage entitlements.', 'ilm-sponsorship-manager' ) );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_entitlements';
		$ids           = array_map( 'absint', $_POST['entitlement_ids'] );
		$count         = 0;
		$deleted_count = 0;

		if ( 'bulk_retry' === $action ) {
			foreach ( $ids as $eid ) {
				$updated = $wpdb->update(
					$table,
					array( 'status' => 'pending', 'updated_at' => current_time( 'mysql', true ) ),
					array( 'id' => $eid, 'status' => 'failed' ),
					array( '%s', '%s' ),
					array( '%d', '%s' )
				);
				if ( $updated ) {
					if ( function_exists( 'as_schedule_single_action' ) ) {
						as_schedule_single_action( time(), 'ilm_sponsorship_process_entitlement', array( 'entitlement_id' => $eid ), 'ilm-sponsorship' );
					}
					ILM_Sponsorship_Manager_Logger::log( 'sponsorship_entitlement_bulk_retry', 'entitlement', $eid );
					$count++;
				}
			}
			$redirect = add_query_arg( 'bulk_retried', $count, admin_url( 'admin.php?page=ilm-sponsorship-entitlements' ) );
		} elseif ( 'bulk_revoke' === $action ) {
			foreach ( $ids as $eid ) {
				$wpdb->update(
					$table,
					array( 'status' => 'revoked', 'updated_at' => current_time( 'mysql', true ) ),
					array( 'id' => $eid ),
					array( '%s', '%s' ),
					array( '%d' )
				);
				ILM_Sponsorship_Manager_Logger::log( 'sponsorship_entitlement_bulk_revoked', 'entitlement', $eid, 'active', 'revoked' );
				$count++;
			}
			$redirect = add_query_arg( 'bulk_revoked', $count, admin_url( 'admin.php?page=ilm-sponsorship-entitlements' ) );
		} elseif ( 'bulk_delete' === $action ) {
			foreach ( $ids as $eid ) {
				$deleted = $wpdb->delete( $table, array( 'id' => $eid ), array( '%d' ) );
				if ( $deleted ) {
					ILM_Sponsorship_Manager_Logger::log( 'Entitlement deleted.', 'entitlement', $eid );
					$deleted_count++;
				}
			}
			$redirect = add_query_arg( 'bulk_deleted', $deleted_count, admin_url( 'admin.php?page=ilm-sponsorship-entitlements' ) );
		} else {
			$redirect = admin_url( 'admin.php?page=ilm-sponsorship-entitlements' );
		}

		wp_safe_redirect( $redirect );
		exit;
	}

	private function process_refund_reviews_bulk_actions() {
		$action = '';
		if ( isset( $_POST['action'] ) && '-1' !== $_POST['action'] ) {
			$action = $_POST['action'];
		} elseif ( isset( $_POST['action2'] ) && '-1' !== $_POST['action2'] ) {
			$action = $_POST['action2'];
		}

		if ( ! $action || empty( $_POST['refund_review_ids'] ) ) {
			return;
		}

		check_admin_referer( 'bulk-refund-reviews' );

		if ( ! current_user_can( 'ilm_manage_sponsorship' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage refund reviews.', 'ilm-sponsorship-manager' ) );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';
		$ids           = array_map( 'absint', $_POST['refund_review_ids'] );
		$count         = 0;
		$deleted_count = 0;

		if ( 'bulk_dismiss' === $action ) {
			foreach ( $ids as $cid ) {
				$updated = $wpdb->update(
					$table,
					array( 'status' => 'refunded', 'updated_at' => current_time( 'mysql', true ) ),
					array( 'id' => $cid, 'status' => 'refunded_review' ),
					array( '%s', '%s' ),
					array( '%d', '%s' )
				);
				if ( $updated ) {
					ILM_Sponsorship_Manager_Logger::log( 'sponsorship_refund_review_bulk_dismissed', 'contribution', $cid );
					$count++;
				}
			}
		} elseif ( 'bulk_delete' === $action ) {
			$table_reviews = $wpdb->prefix . 'ilm_sponsorship_refund_reviews';
			foreach ( $ids as $cid ) {
				$deleted = $wpdb->delete( $table_reviews, array( 'contribution_id' => $cid ), array( '%d' ) );
				if ( $deleted ) {
					ILM_Sponsorship_Manager_Logger::log( 'Refund review deleted.', 'contribution', $cid );
					$deleted_count++;
				}
			}
		}

		$redirect = admin_url( 'admin.php?page=ilm-sponsorship-refund-reviews' );
		if ( $count > 0 ) { $redirect = add_query_arg( 'bulk_dismissed', $count, $redirect ); }
		if ( $deleted_count > 0 ) { $redirect = add_query_arg( 'bulk_deleted', $deleted_count, $redirect ); }
		wp_safe_redirect( $redirect );
		exit;
	}

	public function display_refund_review_detail() {
		if ( ! current_user_can( 'ilm_manage_sponsorship' ) ) {
			wp_die( 'Unauthorized' );
		}

		global $wpdb;
		$contribution_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$table_contrib = $wpdb->prefix . 'ilm_sponsorship_contributions';
		$contribution = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_contrib WHERE id = %d", $contribution_id ) );

		if ( ! $contribution ) {
			echo '<div class="wrap"><p>' . esc_html__( 'Contribution not found.', 'ilm-sponsorship-manager' ) . '</p></div>';
			return;
		}

		$impact = ILM_Sponsorship_Manager_Refund_Reconciliation::analyze_entitlement_impact( $contribution_id );
		$sponsor = get_userdata( $contribution->sponsor_user_id );

		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Refund Review Details', 'ilm-sponsorship-manager' ); ?> - Contribution #<?php echo esc_html( $contribution->id ); ?></h1>
			
			<div class="notice notice-warning inline"><p><strong>Refunding the sponsor does not automatically revoke recipient access.</strong> Please review the affected entitlements below.</p></div>

			<table class="form-table">
				<tr>
					<th>WooCommerce Order</th>
					<td><a href="<?php echo esc_url( admin_url( 'post.php?post=' . $contribution->order_id . '&action=edit' ) ); ?>">#<?php echo esc_html( $contribution->order_id ); ?></a></td>
				</tr>
				<tr>
					<th>Sponsor</th>
					<td><?php echo $sponsor ? esc_html( $sponsor->display_name ) : 'Guest'; ?></td>
				</tr>
				<tr>
					<th>Target</th>
					<td><?php echo esc_html( $contribution->target_type . ' ID: ' . $contribution->target_id ); ?></td>
				</tr>
				<tr>
					<th>Original Quantity</th>
					<td><?php echo esc_html( $contribution->quantity ); ?></td>
				</tr>
				<tr>
					<th>Refunded Quantity</th>
					<td><strong><?php echo esc_html( $contribution->refunded_quantity ); ?></strong></td>
				</tr>
				<tr>
					<th>Allocated Quantity</th>
					<td><?php echo esc_html( $contribution->allocated_quantity ); ?></td>
				</tr>
				<tr>
					<th>Available Quantity</th>
					<td><?php echo esc_html( $contribution->available_quantity ); ?></td>
				</tr>
				<tr>
					<th>Status</th>
					<td><strong><?php echo esc_html( strtoupper( $contribution->status ) ); ?></strong></td>
				</tr>
			</table>

			<hr>

			<h2>Affected Entitlements</h2>
			<p>Allocated Units: <strong><?php echo $impact['allocated_units']; ?></strong></p>
			<p>Fulfilled (Active) Units: <strong><?php echo $impact['fulfilled_entitlements']; ?></strong></p>
			<p>Failed Units: <strong><?php echo $impact['failed_entitlements']; ?></strong></p>

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th>ID</th>
						<th>Recipient</th>
						<th>Target</th>
						<th>Status</th>
						<th>Provider Ref</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $impact['entitlements'] as $e ) : 
						$user = get_userdata( $e->recipient_user_id );
					?>
					<tr>
						<td>#<?php echo esc_html( $e->id ); ?></td>
						<td><?php echo $user ? esc_html( $user->display_name ) : '#' . esc_html( $e->recipient_user_id ); ?></td>
						<td><?php echo esc_html( $e->target_type . ' ' . $e->target_id ); ?></td>
						<td><strong><?php echo esc_html( $e->status ); ?></strong></td>
						<td><?php echo esc_html( $e->external_reference ); ?></td>
						<td>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=ilm-sponsorship-entitlement-detail&entitlement_id=' . $e->id ) ); ?>" class="button button-small">View</a>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php if ( 'refunded_review' === $contribution->status ) : ?>
				<hr>
				<h2>Admin Actions</h2>
				<div style="display:flex; gap:10px;">
					<form method="POST" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="ilm_request_revocation">
						<input type="hidden" name="contribution_id" value="<?php echo esc_attr( $contribution->id ); ?>">
						<?php wp_nonce_field( 'ilm_request_revocation_nonce', '_wpnonce_revoke' ); ?>
						<button type="submit" class="button button-primary" onclick="return confirm('Attempt to revoke access from the active entitlements? Note: Unsupported providers will be marked manual review required.');">Request Revocation</button>
					</form>
					<form method="POST" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="ilm_dismiss_refund_review">
						<input type="hidden" name="contribution_id" value="<?php echo esc_attr( $contribution->id ); ?>">
						<?php wp_nonce_field( 'ilm_dismiss_refund_review_nonce', '_wpnonce_dismiss' ); ?>
						<button type="submit" class="button button-secondary" onclick="return confirm('Dismiss this review without revoking any access?');">Dismiss Review (Keep Access)</button>
					</form>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	public function handle_request_revocation() {
		if ( ! current_user_can( 'ilm_manage_sponsorship' ) ) {
			wp_die( 'Unauthorized' );
		}
		if ( ! isset( $_POST['_wpnonce_revoke'] ) || ! wp_verify_nonce( $_POST['_wpnonce_revoke'], 'ilm_request_revocation_nonce' ) ) {
			wp_die( 'Security check failed.' );
		}
		
		$contribution_id = isset( $_POST['contribution_id'] ) ? absint( $_POST['contribution_id'] ) : 0;
		$result = ILM_Sponsorship_Manager_Refund_Reconciliation::request_revocation( $contribution_id );

		$redirect_url = admin_url( 'admin.php?page=ilm-sponsorship-refund-review-detail&id=' . $contribution_id );
		
		if ( is_wp_error( $result ) ) {
			$redirect_url = add_query_arg( array( 'msg' => 'error', 'reason' => urlencode( $result->get_error_message() ) ), $redirect_url );
		} else {
			$reason = sprintf( 'Revocation complete. Revoked: %d, Failed: %d, Not Supported: %d', $result['revoked'], $result['failed'], $result['not_supported'] );
			$redirect_url = add_query_arg( array( 'msg' => 'success', 'reason' => urlencode( $reason ) ), $redirect_url );
		}

		wp_safe_redirect( $redirect_url );
		exit;
	}

	public function handle_dismiss_refund_review() {
		if ( ! current_user_can( 'ilm_manage_sponsorship' ) ) {
			wp_die( 'Unauthorized' );
		}
		if ( ! isset( $_POST['_wpnonce_dismiss'] ) || ! wp_verify_nonce( $_POST['_wpnonce_dismiss'], 'ilm_dismiss_refund_review_nonce' ) ) {
			wp_die( 'Security check failed.' );
		}

		$contribution_id = isset( $_POST['contribution_id'] ) ? absint( $_POST['contribution_id'] ) : 0;
		$result = ILM_Sponsorship_Manager_Refund_Reconciliation::dismiss_review( $contribution_id );

		$redirect_url = admin_url( 'admin.php?page=ilm-sponsorship-refund-review-detail&id=' . $contribution_id );
		
		if ( is_wp_error( $result ) ) {
			$redirect_url = add_query_arg( array( 'msg' => 'error', 'reason' => urlencode( $result->get_error_message() ) ), $redirect_url );
		} else {
			$redirect_url = add_query_arg( 'msg', 'success', $redirect_url );
		}

		wp_safe_redirect( $redirect_url );
		exit;
	}
}
