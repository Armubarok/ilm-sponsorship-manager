<?php
/**
 * Service class for Sponsorship Requests
 */
class ILM_Sponsorship_Manager_Request {

	/**
	 * Create a new sponsorship request
	 */
	public static function create( $args ) {
		global $wpdb;

		$defaults = array(
			'requester_user_id'  => get_current_user_id(),
			'target_type'        => '',
			'target_id'          => 0,
			'requested_quantity' => 1,
			'request_source'     => 'web',
			'applicant_notes'    => '',
			'status'             => 'pending',
		);

		$data = wp_parse_args( $args, $defaults );

		$admin_notes = '';
		// Check eligibility
		$eligibility = ILM_Sponsorship_Eligibility::check( $data['requester_user_id'], $data['target_type'], $data['target_id'] );
		
		if ( is_wp_error( $eligibility ) ) {
			return $eligibility;
		}

		if ( 'flag_unknown_access' === $eligibility ) {
			$admin_notes = "[SYSTEM FLAG: Unable to verify if user already has access. Manual verification required before approval.]\n";
		}

		$table = $wpdb->prefix . 'ilm_sponsorship_requests';

		$insert_data = array(
			'requester_user_id'  => absint( $data['requester_user_id'] ),
			'target_type'        => sanitize_text_field( $data['target_type'] ),
			'target_id'          => absint( $data['target_id'] ),
			'requested_quantity' => absint( $data['requested_quantity'] ),
			'request_source'     => sanitize_text_field( $data['request_source'] ),
			'applicant_notes'    => sanitize_textarea_field( $data['applicant_notes'] ),
			'billing_info'       => is_array( $data['billing_info'] ) ? wp_json_encode( $data['billing_info'] ) : $data['billing_info'],
			'admin_notes'        => $admin_notes,
			'status'             => 'pending', // Force pending on creation
			'created_at'         => current_time( 'mysql', true ),
			'updated_at'         => current_time( 'mysql', true ),
		);

		$format = array( '%d', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' );

		$result = $wpdb->insert( $table, $insert_data, $format );

		if ( ! $result ) {
			return new WP_Error( 'db_error', 'Could not insert request into the database.' );
		}

		$request_id = $wpdb->insert_id;

		ILM_Sponsorship_Manager_Logger::log( 'sponsorship_request_created', 'request', $request_id, null, $insert_data );

		// Trigger notifications (via action hook to decouple)
		do_action( 'ilm_sponsorship_request_created', $request_id, $insert_data );

		return $request_id;
	}

	/**
	 * Get request by ID
	 */
	public static function get( $request_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_requests';
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $request_id ) );
	}

	/**
	 * Update request status
	 * 
	 * Valid Statuses: pending, under_review, approved (becomes waiting_for_allocation), rejected, cancelled
	 */
	public static function update_status( $request_id, $new_status, $admin_notes = '', $rejection_reason = '', $admin_override = false, $override_reason = '' ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_requests';

		$request = self::get( $request_id );
		if ( ! $request ) {
			return new WP_Error( 'not_found', 'Request not found.' );
		}

		if ( $request->status === $new_status && empty( $admin_notes ) && empty( $rejection_reason ) ) {
			return true;
		}

		// --- STATE MACHINE AUDIT (Phase 9C) ---
		$valid_transitions = array(
			'pending'                => array( 'under_review', 'approved', 'allocated', 'rejected', 'cancelled' ),
			'under_review'           => array( 'approved', 'waiting_for_allocation', 'allocated', 'rejected', 'cancelled' ),
			'waiting_for_allocation' => array( 'under_review', 'allocated', 'rejected', 'cancelled' ),
			'allocated'              => array( 'under_review' ), // terminal nominally, but rollback can move it back
			'rejected'               => array(), // terminal
			'cancelled'              => array(), // terminal
		);

		// Note: 'approved' is a pseudo-status that becomes 'waiting_for_allocation'.
		if ( ! in_array( $new_status, $valid_transitions[ $request->status ], true ) && $request->status !== $new_status ) {
			return new WP_Error( 'invalid_status_transition', sprintf( 'Cannot transition request from %s to %s.', $request->status, $new_status ) );
		}

		if ( 'approved' === $new_status ) {
			// Check if they already have access before approving
			$access_status = ILM_Sponsorship_Eligibility::user_has_access( $request->requester_user_id, $request->target_type, $request->target_id );
			
			if ( 'has_access' === $access_status || 'unknown' === $access_status ) {
				if ( ! $admin_override ) {
					$msg = ( 'has_access' === $access_status ) ? 'User already has access.' : 'Unable to automatically verify if user has access.';
					return new WP_Error( 'validation_failed', $msg . ' You must check "Admin Override" to approve this request.' );
				} elseif ( empty( $override_reason ) ) {
					return new WP_Error( 'missing_override_reason', 'An override reason is required when bypassing access validation.' );
				}
				// Log the override
				ILM_Sponsorship_Manager_Logger::log( 'sponsorship_request_admin_override', 'request', $request_id, 
					'Validation Failed: ' . $access_status, 
					array( 'reason' => sanitize_text_field( $override_reason ), 'admin' => get_current_user_id() ) 
				);
				// Append to admin notes
				$admin_notes = trim( $request->admin_notes . "\n\n[ADMIN OVERRIDE: " . sanitize_text_field( $override_reason ) . "]" );
			}
			$new_status = 'waiting_for_allocation';
		}

		$update_data = array(
			'status'     => sanitize_text_field( $new_status ),
			'updated_at' => current_time( 'mysql', true ),
		);

		if ( in_array( $new_status, array( 'under_review', 'waiting_for_allocation', 'rejected' ), true ) ) {
			$update_data['reviewed_by'] = get_current_user_id();
			$update_data['reviewed_at'] = current_time( 'mysql', true );
		}

		if ( 'rejected' === $new_status ) {
			if ( empty( $rejection_reason ) ) {
				return new WP_Error( 'missing_reason', 'A rejection reason is required.' );
			}
			$update_data['rejection_reason'] = sanitize_textarea_field( $rejection_reason );
		}

		if ( ! empty( $admin_notes ) ) {
			$update_data['admin_notes'] = sanitize_textarea_field( $admin_notes );
		}

		$wpdb->update(
			$table,
			$update_data,
			array( 'id' => $request_id ),
			null,
			array( '%d' )
		);

		ILM_Sponsorship_Manager_Logger::log( "sponsorship_request_{$new_status}", 'request', $request_id, $request->status, $new_status );

		do_action( "ilm_sponsorship_request_status_updated", $request_id, $request->status, $new_status );

		return true;
	}

	/**
	 * Get requests (for admin list table)
	 */
	public static function get_requests( $args = array() ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_requests';

		$defaults = array(
			'per_page'         => 20,
			'offset'           => 0,
			'orderby'          => 'id',
			'order'            => 'DESC',
			'filter_status'    => '',
			'filter_target_id' => 0,
		);
		$args = wp_parse_args( $args, $defaults );

		$where = 'WHERE 1=1';
		$query_args = array();

		if ( ! empty( $args['filter_status'] ) ) {
			$where .= ' AND status = %s';
			$query_args[] = sanitize_text_field( $args['filter_status'] );
		}
		if ( ! empty( $args['filter_target_id'] ) ) {
			$where .= ' AND target_id = %d';
			$query_args[] = absint( $args['filter_target_id'] );
		}

		$valid_orderby = array( 'id', 'created_at', 'status', 'requested_quantity' );
		$orderby = in_array( $args['orderby'], $valid_orderby, true ) ? esc_sql( $args['orderby'] ) : 'id';
		$order   = ( 'ASC' === strtoupper( $args['order'] ) ) ? 'ASC' : 'DESC';

		$query = "SELECT * FROM $table {$where} ORDER BY $orderby $order";
		$query_args[] = absint( $args['per_page'] );
		$query_args[] = absint( $args['offset'] );
		$query .= ' LIMIT %d OFFSET %d';

		return $wpdb->get_results( $wpdb->prepare( $query, $query_args ) );
	}

	/**
	 * Get total count
	 */
	public static function get_total_count( $args = array() ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_requests';

		$where = 'WHERE 1=1';
		$query_args = array();

		if ( ! empty( $args['filter_status'] ) ) {
			$where .= ' AND status = %s';
			$query_args[] = sanitize_text_field( $args['filter_status'] );
		}
		if ( ! empty( $args['filter_target_id'] ) ) {
			$where .= ' AND target_id = %d';
			$query_args[] = absint( $args['filter_target_id'] );
		}

		$query = "SELECT COUNT(id) FROM $table {$where}";
		if ( ! empty( $query_args ) ) {
			return $wpdb->get_var( $wpdb->prepare( $query, $query_args ) );
		}
		return $wpdb->get_var( $query );
	}
}
