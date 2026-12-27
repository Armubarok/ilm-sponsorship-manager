<?php
/**
 * Eligibility Service
 */

interface ILM_Sponsorship_Access_Checker_Interface {
	/**
	 * Determine if the user already has access to the target.
	 *
	 * @param int $user_id
	 * @param int $target_id
	 * @return bool True if they have access, false otherwise.
	 */
	public function has_access( $user_id, $target_id );
}

class ILM_Sponsorship_Eligibility {

	/**
	 * Checks if a user is eligible to request sponsorship for a target.
	 *
	 * @param int    $user_id
	 * @param string $target_type
	 * @param int    $target_id
	 * @return true|WP_Error True if eligible, WP_Error with reason if not.
	 */
	public static function check( $user_id, $target_type, $target_id ) {
		
		// Allowed for guests, we will fallback to billing info in notifications.

		if ( empty( $target_type ) || empty( $target_id ) ) {
			return new WP_Error( 'invalid_target', 'Invalid sponsorship target.' );
		}

		if ( 'product' !== $target_type ) {
			return new WP_Error( 'invalid_target_type', 'Sponsorship target must be a WooCommerce product.' );
		}
		
		$post_status = get_post_status( $target_id );
		if ( ! $post_status || 'publish' !== $post_status ) {
			return new WP_Error( 'target_unavailable', 'The requested content is not currently available.' );
		}

		$is_sponsorable = get_post_meta( $target_id, '_ilm_support_sponsor', true );
		if ( 'yes' !== $is_sponsorable ) {
			return new WP_Error( 'target_not_sponsorable', 'This product is not eligible for sponsorship.' );
		}

		// Check active duplicate request
		if ( $user_id > 0 && self::has_active_request( $user_id, $target_type, $target_id ) ) {
			return new WP_Error( 'duplicate_request', 'You already have an active sponsorship request for this item.' );
		}

		// Check existing access
		if ( $user_id > 0 ) {
			$access_status = self::user_has_access( $user_id, $target_type, $target_id );
			
			if ( 'has_access' === $access_status ) {
				return new WP_Error( 'already_has_access', 'You already have access to this item.' );
			}
		}
		
		return true;
	}

	/**
	 * Checks if the user already has a pending, under_review, or waiting_for_allocation request.
	 */
	private static function has_active_request( $user_id, $target_type, $target_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_requests';

		$active_statuses = array( 'pending', 'under_review', 'approved', 'waiting_for_allocation' );
		$placeholders = implode( ',', array_fill( 0, count( $active_statuses ), '%s' ) );

		$query = $wpdb->prepare(
			"SELECT id FROM $table WHERE requester_user_id = %d AND target_type = %s AND target_id = %d AND status IN ($placeholders) LIMIT 1",
			array_merge( array( $user_id, $target_type, $target_id ), $active_statuses )
		);

		return $wpdb->get_var( $query ) !== null;
	}

	/**
	 * Abstracted access check
	 * 
	 * Returns: 'has_access', 'no_access', or 'unknown'
	 */
	public static function user_has_access( $user_id, $target_type, $target_id ) {
		$access_status = 'unknown';

		if ( 'product' === $target_type && function_exists( 'wc_customer_bought_product' ) ) {
			$customer_email = '';
			$user = get_userdata( $user_id );
			if ( $user ) {
				$customer_email = $user->user_email;
			}
			if ( wc_customer_bought_product( $customer_email, $user_id, $target_id ) ) {
				$access_status = 'has_access';
			} else {
				$access_status = 'no_access';
			}
		}

		return apply_filters( 'ilm_sponsorship_user_has_access', $access_status, $user_id, $target_type, $target_id );
	}
}
