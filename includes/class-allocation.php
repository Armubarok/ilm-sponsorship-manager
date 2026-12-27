<?php
/**
 * Service class for Sponsorship Allocations
 */
class ILM_Sponsorship_Manager_Allocation {

	/**
	 * Create a new allocation safely using transactions.
	 * 
	 * Lock Order Rule:
	 * 1. Contribution
	 * 2. Request
	 */
	public static function create( $contribution_id, $request_id, $quantity, $idempotency_key = '' ) {
		global $wpdb;

		$contribution_id = absint( $contribution_id );
		$request_id      = absint( $request_id );
		$quantity        = absint( $quantity );

		if ( $quantity <= 0 ) {
			return new WP_Error( 'invalid_quantity', 'Allocation quantity must be greater than zero.' );
		}

		if ( empty( $idempotency_key ) ) {
			$idempotency_key = wp_generate_password( 24, false );
		}

		$table_alloc     = $wpdb->prefix . 'ilm_sponsorship_allocations';
		$table_contrib   = $wpdb->prefix . 'ilm_sponsorship_contributions';
		$table_request   = $wpdb->prefix . 'ilm_sponsorship_requests';

		// Pre-flight idempotency check
		$existing_alloc = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_alloc WHERE idempotency_key = %s LIMIT 1", $idempotency_key ) );
		if ( $existing_alloc ) {
			// Fast check if it's identical
			$request = $wpdb->get_row( $wpdb->prepare( "SELECT requester_user_id, target_type, target_id FROM $table_request WHERE id = %d LIMIT 1", $request_id ) );
			
			if ( $request && 
				(int) $existing_alloc->contribution_id === $contribution_id &&
				(int) $existing_alloc->request_id === $request_id &&
				(int) $existing_alloc->quantity === $quantity &&
				(int) $existing_alloc->recipient_user_id === (int) $request->requester_user_id &&
				$existing_alloc->target_type === $request->target_type &&
				(int) $existing_alloc->target_id === (int) $request->target_id
			) {
				return (int) $existing_alloc->id; // Return silently if identical duplicate operation
			}

			return new WP_Error( 'idempotency_conflict', 'An operation with this idempotency key already exists but the parameters do not match.' );
		}

		try {
			$wpdb->query( 'START TRANSACTION' );

			// 1. Lock Contribution
			$contribution = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_contrib WHERE id = %d FOR UPDATE", $contribution_id ) );
			
			if ( ! $contribution ) {
				throw new Exception( 'Contribution not found.' );
			}

			// 2. Lock Request
			$request = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_request WHERE id = %d FOR UPDATE", $request_id ) );

			if ( ! $request ) {
				throw new Exception( 'Request not found.' );
			}

			// Validate Contribution Status
			if ( ! in_array( $contribution->status, array( 'available', 'partially_allocated' ), true ) ) {
				throw new Exception( 'Contribution is not available for allocation. Current status: ' . $contribution->status );
			}

			// Validate Request Status
			if ( ! in_array( $request->status, array( 'pending', 'under_review', 'waiting_for_allocation' ), true ) ) {
				throw new Exception( 'Request is not ready for allocation. Current status: ' . $request->status );
			}

			// Validate Target Match
			if ( $contribution->target_type !== $request->target_type || $contribution->target_id != $request->target_id ) {
				throw new Exception( 'Target mismatch. Contribution and Request targets must be identical.' );
			}

			// Validate Contribution Quantity
			$c_qty        = (int) $contribution->quantity;
			$c_allocated  = (int) $contribution->allocated_quantity;
			$c_refunded   = (int) $contribution->refunded_quantity;
			$c_available  = (int) $contribution->available_quantity;

			if ( $c_available < $quantity ) {
				throw new Exception( 'Not enough available units in contribution.' );
			}

			// Validate Request Quantity
			$r_qty = (int) $request->requested_quantity;
			
			// Calculate how much has already been allocated to this request
			$r_already_allocated = (int) $wpdb->get_var( $wpdb->prepare( 
				"SELECT COALESCE(SUM(quantity), 0) FROM $table_alloc WHERE request_id = %d AND status = 'active'", 
				$request_id 
			) );

			$r_remaining = $r_qty - $r_already_allocated;

			if ( $r_remaining < $quantity ) {
				throw new Exception( 'Cannot allocate more than the remaining requested quantity.' );
			}

			// Perform Calculations
			$new_c_allocated = $c_allocated + $quantity;
			$new_c_available = $c_qty - $new_c_allocated - $c_refunded;

			// Check Invariant
			if ( $new_c_available < 0 || $new_c_allocated < 0 || $c_refunded < 0 || ( $new_c_allocated + $c_refunded + $new_c_available ) !== $c_qty ) {
				throw new Exception( 'Quantity invariant violation.' );
			}

			$new_c_status = ( $new_c_available > 0 ) ? 'partially_allocated' : 'fully_allocated';
			$new_r_status = ( ( $r_remaining - $quantity ) <= 0 ) ? 'allocated' : 'waiting_for_allocation';

			// 9. Insert Allocation
			$insert_result = $wpdb->insert( $table_alloc, array(
				'contribution_id'   => $contribution_id,
				'request_id'        => $request_id,
				'recipient_user_id' => $request->requester_user_id,
				'target_type'       => $contribution->target_type,
				'target_id'         => $contribution->target_id,
				'quantity'          => $quantity,
				'status'            => 'active',
				'idempotency_key'   => $idempotency_key,
				'created_by'        => get_current_user_id(),
				'created_at'        => current_time( 'mysql', true ),
				'updated_at'        => current_time( 'mysql', true ),
			) );

			if ( ! $insert_result ) {
				throw new Exception( 'Failed to insert allocation record.' );
			}

			$allocation_id = $wpdb->insert_id;

			// 10. Update Contribution
			$wpdb->update(
				$table_contrib,
				array(
					'allocated_quantity' => $new_c_allocated,
					'available_quantity' => $new_c_available,
					'status'             => $new_c_status,
					'updated_at'         => current_time( 'mysql', true ),
				),
				array( 'id' => $contribution_id )
			);

			// 11. Update Request
			$wpdb->update(
				$table_request,
				array(
					'status'     => $new_r_status,
					'updated_at' => current_time( 'mysql', true ),
				),
				array( 'id' => $request_id )
			);

			// Commit
			$wpdb->query( 'COMMIT' );

			// Logging (Post-commit)
			ILM_Sponsorship_Manager_Logger::log( 'sponsorship_allocation_created', 'allocation', $allocation_id, null, array(
				'contribution_id'   => $contribution_id,
				'request_id'        => $request_id,
				'recipient_user_id' => $request->requester_user_id,
				'target_type'       => $contribution->target_type,
				'target_id'         => $contribution->target_id,
				'quantity'          => $quantity,
				'admin_user_id'     => get_current_user_id(),
			) );

			do_action( 'ilm_sponsorship_allocation_created', $allocation_id );

			return $allocation_id;

		} catch ( Exception $e ) {
			$wpdb->query( 'ROLLBACK' );
			
			ILM_Sponsorship_Manager_Logger::log( 'sponsorship_allocation_failed', 'system', 0, null, array(
				'reason'            => $e->getMessage(),
				'contribution_id'   => $contribution_id,
				'request_id'        => $request_id,
				'requested_quantity'=> $quantity,
			) );

			return new WP_Error( 'allocation_failed', $e->getMessage() );
		}
	}

	/**
	 * Cancel an active allocation safely using transactions.
	 * 
	 * Lock Order Rule:
	 * 1. Allocation
	 * 2. Contribution
	 * 3. Request
	 */
	public static function cancel( $allocation_id ) {
		global $wpdb;

		$table_alloc   = $wpdb->prefix . 'ilm_sponsorship_allocations';
		$table_contrib = $wpdb->prefix . 'ilm_sponsorship_contributions';
		$table_request = $wpdb->prefix . 'ilm_sponsorship_requests';

		try {
			$wpdb->query( 'START TRANSACTION' );

			// 1. Lock Allocation
			$allocation = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_alloc WHERE id = %d FOR UPDATE", $allocation_id ) );
			
			if ( ! $allocation ) {
				throw new Exception( 'Allocation not found.' );
			}

			if ( 'active' !== $allocation->status ) {
				throw new Exception( 'Only active allocations can be cancelled.' );
			}

			// 2. Lock Contribution
			$contribution = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_contrib WHERE id = %d FOR UPDATE", $allocation->contribution_id ) );

			if ( ! $contribution ) {
				throw new Exception( 'Associated contribution not found.' );
			}

			// 3. Lock Request
			$request = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_request WHERE id = %d FOR UPDATE", $allocation->request_id ) );

			if ( ! $request ) {
				throw new Exception( 'Associated request not found.' );
			}

			$quantity = (int) $allocation->quantity;

			// Reverse Contribution Quantity
			$c_qty       = (int) $contribution->quantity;
			$c_allocated = (int) $contribution->allocated_quantity;
			$c_refunded  = (int) $contribution->refunded_quantity;
			
			$new_c_allocated = $c_allocated - $quantity;
			if ( $new_c_allocated < 0 ) {
				throw new Exception( 'Cancellation violates quantity invariant.' );
			}

			// Calculate true mathematical availability
			$raw_available = $c_qty - $new_c_allocated - $c_refunded;
			
			$new_c_available = $raw_available;
			$new_c_status = $contribution->status;

			if ( $raw_available < 0 ) {
				// We are still underwater due to a refund eating into allocations.
				$new_c_available = 0;
				$new_c_status = 'refunded_review';
			} else {
				if ( $c_refunded === $c_qty ) {
					$new_c_status = 'refunded';
				} else {
					$new_c_status = ( $new_c_available === $c_qty - $c_refunded ) ? 'available' : 'partially_allocated';
				}
			}

			// Update Contribution
			$wpdb->update(
				$table_contrib,
				array(
					'allocated_quantity' => $new_c_allocated,
					'available_quantity' => $new_c_available,
					'status'             => $new_c_status,
					'updated_at'         => current_time( 'mysql', true ),
				),
				array( 'id' => $contribution->id ),
				array( '%d', '%d', '%s', '%s' ),
				array( '%d' )
			);

			// Update Request
			// If it was 'allocated', it must revert to 'waiting_for_allocation'
			if ( 'allocated' === $request->status ) {
				$wpdb->update(
					$table_request,
					array(
						'status'     => 'waiting_for_allocation',
						'updated_at' => current_time( 'mysql', true ),
					),
					array( 'id' => $request->id )
				);
			}

			// Mark Allocation as Cancelled
			$wpdb->update(
				$table_alloc,
				array(
					'status'     => 'cancelled',
					'updated_at' => current_time( 'mysql', true ),
				),
				array( 'id' => $allocation_id )
			);

			$wpdb->query( 'COMMIT' );

			ILM_Sponsorship_Manager_Logger::log( 'sponsorship_allocation_cancelled', 'allocation', $allocation_id, 'active', array(
				'new_status'    => 'cancelled',
				'quantity'      => $quantity,
				'admin_user_id' => get_current_user_id(),
			) );

			do_action( 'ilm_sponsorship_allocation_cancelled', $allocation_id );

			return true;

		} catch ( Exception $e ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'cancellation_failed', $e->getMessage() );
		}
	}

	public static function get( $allocation_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_allocations';
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $allocation_id ) );
	}

	public static function get_allocations( $args = array() ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_allocations';

		$defaults = array(
			'per_page' => 20,
			'offset'   => 0,
			'orderby'  => 'id',
			'order'    => 'DESC',
		);
		$args = wp_parse_args( $args, $defaults );

		$query = "SELECT * FROM $table";
		
		$orderby = esc_sql( $args['orderby'] );
		$order   = esc_sql( $args['order'] );
		$query .= " ORDER BY $orderby $order";
		
		$query .= $wpdb->prepare( " LIMIT %d OFFSET %d", $args['per_page'], $args['offset'] );

		return $wpdb->get_results( $query );
	}

	public static function get_total_count() {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_allocations';
		return $wpdb->get_var( "SELECT COUNT(id) FROM $table" );
	}
	
	public static function get_by_request( $request_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_allocations';
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE request_id = %d ORDER BY created_at DESC", $request_id ) );
	}

	public static function get_by_contribution( $contribution_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_allocations';
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE contribution_id = %d ORDER BY created_at DESC", $contribution_id ) );
	}

	public static function get_available_for_request( $target_type, $target_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';
		
		// Return contributions that match target and have available units
		return $wpdb->get_results( $wpdb->prepare( 
			"SELECT * FROM $table WHERE target_type = %s AND target_id = %d AND status IN ('available', 'partially_allocated') AND available_quantity > 0 ORDER BY created_at ASC",
			$target_type, 
			$target_id
		) );
	}
}
