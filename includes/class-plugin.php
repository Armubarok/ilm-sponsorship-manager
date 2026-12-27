<?php
/**
 * The core plugin class.
 */

class ILM_Sponsorship_Manager {

	/**
	 * Define the core functionality of the plugin.
	 */
	public function __construct() {
		$this->load_dependencies();
		$this->define_admin_hooks();
		$this->define_public_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 */
	private function load_dependencies() {
		require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/class-logger.php';
		require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/class-contribution.php';
		require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/class-eligibility.php';
		require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/class-request.php';
		require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/class-allocation.php';
		require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/class-entitlement.php';
		require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/class-approval.php';
		require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/class-refund-reconciliation.php';
		require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/class-dashboard-metrics.php';
		require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/class-rest-api.php';
		require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/class-webhooks.php';
		require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/class-notifications.php';
		
		if ( class_exists( 'WooCommerce' ) ) {
			require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/integrations/class-woocommerce.php';
			require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/integrations/class-woocommerce-my-account.php';
		}

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/class-cli.php';
		}

		require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'public/class-shortcodes.php';

		if ( is_admin() ) {
			require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'admin/class-contributions.php';
			require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'admin/class-requests.php';
			require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'admin/class-allocations.php';
			require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'admin/class-entitlements.php';
			require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'admin/class-refund-reviews.php';
			require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'admin/class-quota-dashboard.php';
			require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'admin/class-admin.php';
		}
	}

	/**
	 * Register all of the hooks related to the admin area functionality.
	 */
	private function define_admin_hooks() {
		if ( is_admin() ) {
			$admin = new ILM_Sponsorship_Manager_Admin();
			add_action( 'admin_menu', array( $admin, 'add_plugin_admin_menu' ) );
			$admin->init_admin_actions();
		}
	}

	/**
	 * Register all of the hooks related to the public-facing functionality.
	 */
	private function define_public_hooks() {
		if ( class_exists( 'WooCommerce' ) ) {
			$wc_integration = new ILM_Sponsorship_Manager_WooCommerce();
			$wc_integration->init_hooks();

			$wc_my_account = new ILM_Sponsorship_Manager_WC_My_Account();
			$wc_my_account->init();
		}
		
		$shortcodes = new ILM_Sponsorship_Manager_Shortcodes();
		$shortcodes->init();
		
		$notifications = new ILM_Sponsorship_Manager_Notifications();
		$notifications->init();

		$rest_api = new ILM_Sponsorship_Manager_REST_API();
		$rest_api->init();

		$webhooks = new ILM_Sponsorship_Manager_Webhooks();
		$webhooks->init();
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 */
	public function run() {
		// Nothing to do here explicitly as we hook directly in init methods above.
	}
}
