<?php
/**
 * Service class for Entitlements
 */
class ILM_Sponsorship_Manager_Entitlement {

	/**
	 * Create an entitlement record representing an allocated unit ready for fulfillment.
	 */
	public static function create( $allocation_id, $recipient_user_id, $target_type, $target_id, $quantity = 1 ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_entitlements';

		// Verify user exists
		$user = get_userdata( $recipient_user_id );
		if ( ! $user ) {
			return new WP_Error( 'invalid_user', 'Recipient user does not exist.' );
		}

		$data = array(
			'allocation_id'     => absint( $allocation_id ),
			'recipient_user_id' => absint( $recipient_user_id ),
			'target_type'       => sanitize_text_field( $target_type ),
			'target_id'         => absint( $target_id ),
			'quantity'          => absint( $quantity ),
			'status'            => 'pending',
			'created_at'        => current_time( 'mysql', true ),
			'updated_at'        => current_time( 'mysql', true ),
		);

		$format = array( '%d', '%d', '%s', '%d', '%d', '%s', '%s', '%s' );

		$result = $wpdb->insert( $table, $data, $format );

		if ( ! $result ) {
			return new WP_Error( 'db_error', 'Failed to insert entitlement.' );
		}

		$entitlement_id = $wpdb->insert_id;

		ILM_Sponsorship_Manager_Logger::log( 'sponsorship_entitlement_created', 'entitlement', $entitlement_id, null, array(
			'allocation_id' => $allocation_id,
			'recipient_user_id' => $recipient_user_id,
			'target' => $target_type . '_' . $target_id,
		) );

		return $entitlement_id;
	}

	public static function get( $entitlement_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_entitlements';
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $entitlement_id ) );
	}

	public static function get_entitlements( $args = array() ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_entitlements';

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
		$table = $wpdb->prefix . 'ilm_sponsorship_entitlements';
		return $wpdb->get_var( "SELECT COUNT(id) FROM $table" );
	}

	public static function resolve_manually( $entitlement_id, $external_reference, $provider_reference, $fulfillment_notes ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_entitlements';
		$entitlement = self::get( $entitlement_id );

		if ( ! $entitlement ) {
			return new WP_Error( 'not_found', 'Entitlement not found.' );
		}

		if ( ! in_array( $entitlement->status, array( 'failed', 'failed_permanent', 'pending' ), true ) ) {
			return new WP_Error( 'invalid_status', 'Entitlement is not eligible for manual resolution.' );
		}

		if ( ! empty( $entitlement->external_reference ) ) {
			return new WP_Error( 'external_reference_exists', 'Entitlement already has an external reference. Use correction instead.' );
		}

		// Concurrency safe update
		$updated = $wpdb->query( $wpdb->prepare(
			"UPDATE {$table} 
			SET status = 'active', 
				external_reference = %s, 
				provider_reference = %s, 
				fulfilled_at = %s, 
				updated_at = %s 
			WHERE id = %d AND status IN ('failed', 'failed_permanent', 'pending')",
			sanitize_text_field( $external_reference ),
			sanitize_text_field( $provider_reference ),
			current_time( 'mysql', true ),
			current_time( 'mysql', true ),
			absint( $entitlement_id )
		) );

		if ( ! $updated ) {
			return new WP_Error( 'concurrency_error', 'Entitlement could not be updated. It may have been resolved already.' );
		}

		ILM_Sponsorship_Manager_Logger::log( 'sponsorship_entitlement_manually_fulfilled', 'entitlement', $entitlement_id, get_current_user_id(), array(
			'allocation_id'      => $entitlement->allocation_id,
			'recipient_user_id'  => $entitlement->recipient_user_id,
			'target_type'        => $entitlement->target_type,
			'target_id'          => $entitlement->target_id,
			'external_reference' => sanitize_text_field( $external_reference ),
			'provider_reference' => sanitize_text_field( $provider_reference ),
			'fulfillment_notes'  => sanitize_textarea_field( $fulfillment_notes ),
		) );

		return true;
	}

	public static function correct_external_reference( $entitlement_id, $old_reference, $new_reference, $reason ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_entitlements';
		$entitlement = self::get( $entitlement_id );

		if ( ! $entitlement ) {
			return new WP_Error( 'not_found', 'Entitlement not found.' );
		}

		if ( $entitlement->external_reference !== $old_reference ) {
			return new WP_Error( 'mismatch', 'The old reference does not match the current record.' );
		}

		$updated = $wpdb->update(
			$table,
			array(
				'external_reference' => sanitize_text_field( $new_reference ),
				'updated_at'         => current_time( 'mysql', true ),
			),
			array( 'id' => absint( $entitlement_id ) ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		if ( false === $updated ) {
			return new WP_Error( 'db_error', 'Failed to update external reference.' );
		}

		ILM_Sponsorship_Manager_Logger::log( 'sponsorship_entitlement_external_reference_corrected', 'entitlement', $entitlement_id, get_current_user_id(), array(
			'old_reference' => sanitize_text_field( $old_reference ),
			'new_reference' => sanitize_text_field( $new_reference ),
			'reason'        => sanitize_textarea_field( $reason ),
		) );

		return true;
	}
}
