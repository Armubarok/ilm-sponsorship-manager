<?php
/**
 * Handles database schema creation and updates.
 */

class ILM_Sponsorship_Manager_Migrations {

	public static function run_migrations() {
		global $wpdb;

		$installed_ver = get_option( 'ilm_sponsorship_db_version' );

		if ( $installed_ver !== ILM_SPONSORSHIP_DB_VERSION ) {
			self::create_tables();
			update_option( 'ilm_sponsorship_db_version', ILM_SPONSORSHIP_DB_VERSION );
		}
	}

	private static function create_tables() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// 1. Contributions Table
		$table_contributions = $wpdb->prefix . 'ilm_sponsorship_contributions';
		$sql_contributions = "CREATE TABLE $table_contributions (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			sponsor_user_id bigint(20) unsigned DEFAULT 0 NOT NULL,
			order_id bigint(20) unsigned DEFAULT NULL,
			order_item_id bigint(20) unsigned DEFAULT NULL,
			target_type varchar(50) NOT NULL,
			target_id bigint(20) unsigned DEFAULT 0 NOT NULL,
			amount decimal(19,4) DEFAULT '0.0000' NOT NULL,
			currency varchar(10) NOT NULL,
			quantity int(11) unsigned DEFAULT 1 NOT NULL,
			status varchar(30) NOT NULL DEFAULT 'pending',
			available_quantity int(11) unsigned DEFAULT 1 NOT NULL,
			allocated_quantity int(11) unsigned DEFAULT 0 NOT NULL,
			refunded_quantity int(11) unsigned DEFAULT 0 NOT NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY source_order_item (order_id, order_item_id),
			KEY status (status),
			KEY sponsor_user_id (sponsor_user_id),
			KEY target (target_type, target_id)
		) ENGINE=InnoDB $charset_collate;";
		dbDelta( $sql_contributions );

		// 2. Requests Table
		$table_requests = $wpdb->prefix . 'ilm_sponsorship_requests';
		$sql_requests = "CREATE TABLE $table_requests (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			requester_user_id bigint(20) unsigned NOT NULL,
			target_type varchar(50) NOT NULL,
			target_id bigint(20) unsigned NOT NULL,
			order_id bigint(20) unsigned DEFAULT 0,
			order_item_id bigint(20) unsigned DEFAULT 0,
			request_source varchar(50) DEFAULT '',
			status varchar(30) NOT NULL DEFAULT 'pending',
			requested_quantity int(11) unsigned DEFAULT 1 NOT NULL,
			billing_info text,
			admin_notes text,
			applicant_notes text,
			rejection_reason text,
			reviewed_by bigint(20) unsigned DEFAULT 0,
			reviewed_at datetime,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY requester_user_id (requester_user_id),
			KEY target (target_type, target_id)
		) ENGINE=InnoDB $charset_collate;";
		dbDelta( $sql_requests );

		// 3. Allocations Table
		$table_allocations = $wpdb->prefix . 'ilm_sponsorship_allocations';
		$sql_allocations = "CREATE TABLE $table_allocations (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			contribution_id bigint(20) unsigned NOT NULL,
			request_id bigint(20) unsigned NOT NULL,
			recipient_user_id bigint(20) unsigned NOT NULL,
			target_type varchar(50) NOT NULL,
			target_id bigint(20) unsigned NOT NULL,
			quantity int(11) unsigned DEFAULT 1 NOT NULL,
			status varchar(30) NOT NULL DEFAULT 'active',
			idempotency_key varchar(64) DEFAULT NULL,
			created_by bigint(20) unsigned NOT NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY idempotency_key (idempotency_key),
			KEY contribution_id (contribution_id),
			KEY request_id (request_id),
			KEY recipient_user_id (recipient_user_id),
			KEY status (status)
		) ENGINE=InnoDB $charset_collate;";
		dbDelta( $sql_allocations );

		// 4. Entitlements Table
		$table_entitlements = $wpdb->prefix . 'ilm_sponsorship_entitlements';
		$sql_entitlements = "CREATE TABLE $table_entitlements (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			allocation_id bigint(20) unsigned NOT NULL,
			recipient_user_id bigint(20) unsigned NOT NULL,
			target_type varchar(50) NOT NULL,
			target_id bigint(20) unsigned NOT NULL,
			quantity int(11) unsigned DEFAULT 1 NOT NULL,
			status varchar(30) NOT NULL DEFAULT 'pending',
			external_reference varchar(255) DEFAULT NULL,
			provider varchar(50) DEFAULT NULL,
			provider_reference text DEFAULT NULL,
			failure_code varchar(100) DEFAULT NULL,
			failure_message text DEFAULT NULL,
			attempt_count int(11) unsigned DEFAULT 0 NOT NULL,
			last_attempt_at datetime DEFAULT NULL,
			fulfilled_at datetime DEFAULT NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY allocation_id (allocation_id),
			KEY recipient_user_id (recipient_user_id),
			KEY external_reference (external_reference)
		) ENGINE=InnoDB $charset_collate;";
		dbDelta( $sql_entitlements );

		// 5. Audit Log Table
		$table_logs = $wpdb->prefix . 'ilm_sponsorship_logs';
		$sql_logs = "CREATE TABLE $table_logs (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned DEFAULT 0 NOT NULL,
			action varchar(100) NOT NULL,
			object_type varchar(50) NOT NULL,
			object_id bigint(20) unsigned NOT NULL,
			reference_key varchar(128) DEFAULT NULL,
			old_value text,
			new_value text,
			ip_address varchar(45) DEFAULT '',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY action_ref (action, reference_key),
			KEY action_obj (action, object_id),
			KEY object (object_type, object_id),
			KEY user_id (user_id),
			KEY created_at (created_at)
		) ENGINE=InnoDB $charset_collate;";
		dbDelta( $sql_logs );
	}
}
