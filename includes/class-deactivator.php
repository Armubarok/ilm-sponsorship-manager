<?php
/**
 * Fired during plugin deactivation
 */

class ILM_Sponsorship_Manager_Deactivator {

	/**
	 * Short Description. (use period)
	 *
	 * Long Description.
	 */
	public static function deactivate() {
		// Do not delete tables or data here!
		// Just clear scheduled cron jobs or rewrite rules.
		
		flush_rewrite_rules();
	}
}
