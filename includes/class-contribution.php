<?php
/**
 * Service class for Sponsorship Contributions
 */
class ILM_Sponsorship_Manager_Contribution {

	/**
	 * Create a new contribution
	 *
	 * @param array $args Contribution data
	 * @return int|WP_Error Contribution ID or WP_Error on failure
	 */
	public static function create( $args ) {
		global $wpdb;

		$defaults = array(
			'sponsor_user_id'    => 0,
			'order_id'           => null,
			'order_item_id'      => null,
			'target_type'        => '',
			'target_id'          => 0,
			'amount'             => 0.00,
			'currency'           => '',
			'quantity'           => 1,
			'status'             => 'available',
		);

		$data = wp_parse_args( $args, $defaults );

		// Validate required fields
		if ( empty( $data['target_type'] ) || empty( $data['target_id'] ) ) {
			return new WP_Error( 'invalid_target', 'Target Type and Target ID are required.' );
		}

		// Application-level idempotency check (fast path)
		if ( ! empty( $data['order_id'] ) && ! empty( $data['order_item_id'] ) ) {
			$existing = self::get_by_order_item( $data['order_id'], $data['order_item_id'] );
			if ( $existing ) {
				return new WP_Error( 'duplicate_contribution', 'A contribution for this order item already exists.' );
			}
		}

		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';

		$insert_data = array(
			'sponsor_user_id'    => absint( $data['sponsor_user_id'] ),
			'order_id'           => ! empty( $data['order_id'] ) ? absint( $data['order_id'] ) : null,
			'order_item_id'      => ! empty( $data['order_item_id'] ) ? absint( $data['order_item_id'] ) : null,
			'target_type'        => sanitize_text_field( $data['target_type'] ),
			'target_id'          => absint( $data['target_id'] ),
			'amount'             => number_format( (float) $data['amount'], 4, '.', '' ),
			'currency'           => sanitize_text_field( $data['currency'] ),
			'quantity'           => absint( $data['quantity'] ),
			'status'             => sanitize_text_field( $data['status'] ),
			'available_quantity' => absint( $data['quantity'] ),
			'allocated_quantity' => 0,
			'refunded_quantity'  => 0,
			'created_at'         => current_time( 'mysql', true ),
			'updated_at'         => current_time( 'mysql', true ),
		);

		// Suppress DB errors temporarily to catch unique constraint exceptions gracefully
		$wpdb->suppress_errors = true;
		$result = $wpdb->insert( $table, $insert_data );
		$last_error = $wpdb->last_error;
		$wpdb->suppress_errors = false;

		if ( ! $result ) {
			if ( strpos( strtolower( $last_error ), 'duplicate entry' ) !== false ) {
				return new WP_Error( 'duplicate_contribution', 'A contribution for this order item already exists (Database Constraint).' );
			}
			return new WP_Error( 'db_error', 'Could not insert contribution into the database: ' . $last_error );
		}

		$contribution_id = $wpdb->insert_id;

		ILM_Sponsorship_Manager_Logger::log( 'sponsorship_contribution_created', 'contribution', $contribution_id, null, $insert_data );

		return $contribution_id;
	}

	/**
	 * Get a contribution by order ID and order item ID
	 */
	public static function get_by_order_item( $order_id, $order_item_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';

		$query = $wpdb->prepare(
			"SELECT * FROM $table WHERE order_id = %d AND order_item_id = %d LIMIT 1",
			$order_id,
			$order_item_id
		);

		return $wpdb->get_row( $query );
	}

	/**
	 * Update contribution status directly
	 */
	public static function update_status( $contribution_id, $new_status ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';

		$contribution = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $contribution_id ) );
		if ( ! $contribution ) {
			return new WP_Error( 'not_found', 'Contribution not found.' );
		}

		if ( $contribution->status === $new_status ) {
			return true;
		}

		$update_data = array(
			'status'     => $new_status,
			'updated_at' => current_time( 'mysql', true ),
		);

		ILM_Sponsorship_Manager_Logger::log( 'sponsorship_contribution_status_updated', 'contribution', $contribution_id, $contribution->status, $new_status );

		$wpdb->update(
			$table,
			$update_data,
			array( 'id' => $contribution_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		return true;
	}

	/**
	 * Process a refund (partial or full)
	 * 
	 * Supports partial refunds without silently revoking allocated units.
	 */
	public static function process_refund( $contribution_id, $refunded_qty = 0 ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';

		$contribution = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $contribution_id ) );
		if ( ! $contribution ) {
			return new WP_Error( 'not_found', 'Contribution not found.' );
		}

		$current_qty = (int) $contribution->quantity;
		$current_allocated = (int) $contribution->allocated_quantity;
		$current_refunded = (int) $contribution->refunded_quantity;
		
		// If refund qty not provided, assume full remaining refund
		if ( $refunded_qty <= 0 ) {
			$refunded_qty = $current_qty - $current_refunded;
		}

		// Cap refund qty so we don't refund more than we have
		if ( $current_refunded + $refunded_qty > $current_qty ) {
			$refunded_qty = $current_qty - $current_refunded;
		}

		if ( $refunded_qty <= 0 ) {
			return true; // Nothing left to refund
		}

		$new_refunded = $current_refunded + $refunded_qty;
		
		// Available qty = Total - Allocated - Refunded
		$new_available = $current_qty - $current_allocated - $new_refunded;
		
		$new_status = $contribution->status;
		
		if ( $new_available < 0 ) {
			// Administrator refunded a quantity that was ALREADY allocated!
			// We cannot silently revoke. Floor available to 0 and flag for review.
			$new_available = 0; 
			$new_status = 'refunded_review';
		} else {
			// Is the entire contribution refunded?
			if ( $new_refunded === $current_qty ) {
				$new_status = 'refunded';
			} else {
				// Partial refund. Determine status based on what's left.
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

		ILM_Sponsorship_Manager_Logger::log( 'sponsorship_contribution_refund_processed', 'contribution', $contribution_id, 
			array( 'refunded' => $current_refunded, 'status' => $contribution->status ), 
			array( 'refunded' => $new_refunded, 'status' => $new_status ) 
		);

		$wpdb->update(
			$table,
			$update_data,
			array( 'id' => $contribution_id ),
			array( '%d', '%d', '%s', '%s' ),
			array( '%d' )
		);

		return true;
	}

	/**
	 * Get contributions (for admin list table)
	 */
	public static function get_contributions( $args = array() ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';

		$defaults = array(
			'per_page'      => 20,
			'offset'        => 0,
			'orderby'       => 'id',
			'order'         => 'DESC',
			'filter_status' => '',
		);
		$args = wp_parse_args( $args, $defaults );

		$where = 'WHERE 1=1';
		$query_args = array();

		if ( ! empty( $args['filter_status'] ) ) {
			$where .= ' AND status = %s';
			$query_args[] = sanitize_text_field( $args['filter_status'] );
		}

		$valid_orderby = array( 'id', 'created_at', 'quantity', 'available_quantity' );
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
		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';

		$where = 'WHERE 1=1';
		$query_args = array();

		if ( ! empty( $args['filter_status'] ) ) {
			$where .= ' AND status = %s';
			$query_args[] = sanitize_text_field( $args['filter_status'] );
		}

		$query = "SELECT COUNT(id) FROM $table {$where}";
		if ( ! empty( $query_args ) ) {
			return $wpdb->get_var( $wpdb->prepare( $query, $query_args ) );
		}
		return $wpdb->get_var( $query );
	}
}
