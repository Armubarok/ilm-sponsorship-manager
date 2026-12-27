<?php
/**
 * Dashboard Metrics Service
 */
class ILM_Sponsorship_Manager_Dashboard_Metrics {

	public static function get_total_contributions() {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';
		return (int) $wpdb->get_var( "SELECT COUNT(id) FROM $table" );
	}

	public static function get_available_contribution_units() {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';
		return (int) $wpdb->get_var( "SELECT SUM(available_quantity) FROM $table WHERE status IN ('active', 'partially_allocated')" );
	}

	public static function get_allocated_units() {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_allocations';
		return (int) $wpdb->get_var( "SELECT SUM(quantity) FROM $table WHERE status = 'active'" );
	}

	public static function get_pending_requests() {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_requests';
		return (int) $wpdb->get_var( "SELECT COUNT(id) FROM $table WHERE status = 'under_review'" );
	}

	public static function get_approved_waiting_requests() {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_requests';
		return (int) $wpdb->get_var( "SELECT COUNT(id) FROM $table WHERE status = 'waiting_for_allocation'" );
	}

	public static function get_active_entitlements() {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_entitlements';
		return (int) $wpdb->get_var( "SELECT COUNT(id) FROM $table WHERE status = 'active'" );
	}

	public static function get_failed_entitlements() {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_entitlements';
		return (int) $wpdb->get_var( "SELECT COUNT(id) FROM $table WHERE status = 'failed'" );
	}

	public static function get_manual_resolution_entitlements() {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_entitlements';
		return (int) $wpdb->get_var( "SELECT COUNT(id) FROM $table WHERE status = 'failed_permanent'" );
	}

	public static function get_refunded_contributions() {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';
		return (int) $wpdb->get_var( "SELECT COUNT(id) FROM $table WHERE status = 'refunded'" );
	}

	public static function get_refunded_review_contributions() {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';
		return (int) $wpdb->get_var( "SELECT COUNT(id) FROM $table WHERE status = 'refunded_review'" );
	}
}
