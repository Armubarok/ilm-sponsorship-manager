<?php
/**
 * Handles audit logging for the sponsorship system.
 */

class ILM_Sponsorship_Manager_Logger {

	/**
	 * Log an action to the database.
	 *
	 * @param string $action The action performed (e.g., 'request_approved').
	 * @param string $object_type The type of object (e.g., 'request', 'contribution', 'allocation').
	 * @param int    $object_id The ID of the object.
	 * @param mixed  $old_value Optional. The old value before the change.
	 * @param mixed  $new_value Optional. The new value after the change.
	 * @return int|false The inserted log ID or false on failure.
	 */
	public static function log( $action, $object_type, $object_id, $old_value = null, $new_value = null, $reference_key = null ) {
		global $wpdb;

		$table = $wpdb->prefix . 'ilm_sponsorship_logs';

		$user_id = get_current_user_id();
		$ip_address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		// Convert arrays/objects to JSON strings.
		if ( ! is_scalar( $old_value ) && ! is_null( $old_value ) ) {
			$old_value = wp_json_encode( $old_value );
		}
		if ( ! is_scalar( $new_value ) && ! is_null( $new_value ) ) {
			$new_value = wp_json_encode( $new_value );
		}

		$data = array(
			'user_id'       => $user_id,
			'action'        => sanitize_text_field( $action ),
			'object_type'   => sanitize_text_field( $object_type ),
			'object_id'     => absint( $object_id ),
			'reference_key' => $reference_key ? sanitize_text_field( $reference_key ) : null,
			'old_value'     => $old_value,
			'new_value'     => $new_value,
			'ip_address'    => $ip_address,
			'created_at'    => current_time( 'mysql', true ), // Use UTC
		);

		$format = array( '%d', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s' );

		$wpdb->insert( $table, $data, $format );

		return $wpdb->insert_id;
	}
}
