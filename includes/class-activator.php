<?php
/**
 * Fired during plugin activation
 */

class ILM_Sponsorship_Manager_Activator {

	/**
	 * Short Description. (use period)
	 *
	 * Long Description.
	 */
	public static function activate() {
		require_once ILM_SPONSORSHIP_PLUGIN_DIR . 'includes/class-migrations.php';
		
		ILM_Sponsorship_Manager_Migrations::run_migrations();
		self::add_capabilities();
		
		flush_rewrite_rules();
	}

	/**
	 * Add custom capabilities to the administrator role.
	 */
	private static function add_capabilities() {
		$role = get_role( 'administrator' );
		if ( $role ) {
			$capabilities = array(
				'ilm_manage_sponsorship',
				'ilm_view_sponsorship',
				'ilm_review_sponsorship_requests',
				'ilm_allocate_sponsorship',
				'ilm_manage_sponsorship_settings',
			);

			foreach ( $capabilities as $cap ) {
				$role->add_cap( $cap );
			}
		}
	}
}
