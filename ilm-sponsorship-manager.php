<?php
/**
 * Plugin Name:       ILM Sponsorship Manager
 * Plugin URI:        https://ilmtours.sg
 * Description:       Manages ILM's sponsorship system across WooCommerce products.
 * Version:           1.0.0
 * Author:            ILM Tours
 * Text Domain:       ilm-sponsorship-manager
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Currently plugin version.
 */
define( 'ILM_SPONSORSHIP_VERSION', '1.0.0' );
define( 'ILM_SPONSORSHIP_DB_VERSION', '1.0.5' );
define( 'ILM_SPONSORSHIP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ILM_SPONSORSHIP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * The code that runs during plugin activation.
 */
function activate_ilm_sponsorship_manager() {
	require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/class-activator.php';
	ILM_Sponsorship_Manager_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 */
function deactivate_ilm_sponsorship_manager() {
	require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/class-deactivator.php';
	ILM_Sponsorship_Manager_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'activate_ilm_sponsorship_manager' );
register_deactivation_hook( __FILE__, 'deactivate_ilm_sponsorship_manager' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/class-plugin.php';

/**
 * Begins execution of the plugin.
 */
function run_ilm_sponsorship_manager() {
	$plugin = new ILM_Sponsorship_Manager();
	$plugin->run();
}

// Ensure WooCommerce is fully loaded before we initialize the plugin
add_action( 'plugins_loaded', 'run_ilm_sponsorship_manager', 10 );

