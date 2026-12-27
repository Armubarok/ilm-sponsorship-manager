<?php
/**
 * WP-CLI Commands for ILM Sponsorship Manager
 * 
 * Used for development and testing.
 */

if ( ! class_exists( 'WP_CLI' ) ) {
	return;
}

class ILM_Sponsorship_Manager_CLI {

	/**
	 * Show sponsorship status.
	 *
	 * ## EXAMPLES
	 *
	 *     wp ilm sponsorship status
	 */
	public function status( $args, $assoc_args ) {
		WP_CLI::success( 'ILM Sponsorship Manager is active.' );
		$total = ILM_Sponsorship_Manager_Contribution::get_total_count();
		WP_CLI::log( "Total Contributions in DB: $total" );
	}

	/**
	 * Create a test contribution directly (bypassing WooCommerce).
	 *
	 * ## OPTIONS
	 *
	 * [--target_type=<type>]
	 * : The target type (e.g. event, course).
	 * ---
	 * default: event
	 * ---
	 *
	 * [--target_id=<id>]
	 * : The target ID.
	 * ---
	 * default: 1
	 * ---
	 *
	 * [--quantity=<qty>]
	 * : Number of sponsorship units.
	 * ---
	 * default: 1
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp ilm sponsorship create-test-contribution --target_id=123 --quantity=2
	 */
	public function create_test_contribution( $args, $assoc_args ) {
		$target_type = 'product';
		$target_id   = absint( $assoc_args['target_id'] );
		$quantity    = absint( $assoc_args['quantity'] );

		$contribution_args = array(
			'sponsor_user_id' => 1, // Admin user or 0 for guest
			'order_id'        => rand( 1000, 9999 ), // Dummy order ID
			'order_item_id'   => rand( 10000, 99999 ), // Dummy item ID
			'target_type'     => $target_type,
			'target_id'       => $target_id,
			'amount'          => 50.00 * $quantity,
			'currency'        => 'SGD',
			'quantity'        => $quantity,
			'status'          => 'available',
		);

		$result = ILM_Sponsorship_Manager_Contribution::create( $contribution_args );

		if ( is_wp_error( $result ) ) {
			WP_CLI::error( $result->get_error_message() );
		} else {
			WP_CLI::success( "Created Test Contribution ID: $result" );
		}
	}
}

WP_CLI::add_command( 'ilm sponsorship', 'ILM_Sponsorship_Manager_CLI' );
