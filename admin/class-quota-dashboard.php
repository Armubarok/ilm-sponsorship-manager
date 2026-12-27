<?php
/**
 * Admin interface for Sponsorship Quota
 */

class ILM_Sponsorship_Manager_Quota_Dashboard {

	public function render() {
		global $wpdb;
		$table_contrib = $wpdb->prefix . 'ilm_sponsorship_contributions';

		$query = "
			SELECT target_type, target_id, 
			       SUM(quantity) as total_sponsored, 
			       SUM(allocated_quantity) as total_allocated, 
			       SUM(available_quantity) as total_available 
			FROM $table_contrib 
			GROUP BY target_type, target_id 
			ORDER BY total_available DESC
		";

		$results = $wpdb->get_results( $query );

		echo '<div class="wrap">';
		echo '<h1 class="wp-heading-inline">' . esc_html__( 'Sponsorship Quota', 'ilm-sponsorship-manager' ) . '</h1>';
		echo '<hr class="wp-header-end">';

		// Display notices
		if ( isset( $_GET['quota_updated'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Quota has been successfully adjusted.', 'ilm-sponsorship-manager' ) . '</p></div>';
		}
		if ( isset( $_GET['quota_error'] ) ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( urldecode( $_GET['quota_error'] ) ) . '</p></div>';
		}

		// Top Section: Manual Quota Adjustment Form
		echo '<div class="postbox" style="padding: 20px; margin-bottom: 20px;">';
		echo '<h2>' . esc_html__( 'Manual Quota Adjustment', 'ilm-sponsorship-manager' ) . '</h2>';
		echo '<p>' . esc_html__( 'Add or remove quota manually. Enter a positive number to add quota, or a negative number to subtract quota.', 'ilm-sponsorship-manager' ) . '</p>';
		
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="ilm_manual_quota_adjustment" />';
		wp_nonce_field( 'ilm_manual_quota_adjustment_nonce' );

		echo '<table class="form-table"><tbody>';
		
		// Target Selector
		echo '<tr><th scope="row"><label for="ilm_target_id">' . esc_html__( 'Select Product / Target', 'ilm-sponsorship-manager' ) . '</label></th>';
		echo '<td><select name="target_id" id="ilm_target_id" required style="max-width: 400px; width: 100%;">';
		echo '<option value="">' . esc_html__( '-- Select Product --', 'ilm-sponsorship-manager' ) . '</option>';
		if ( function_exists( 'wc_get_products' ) ) {
			$products = wc_get_products( array( 'status' => 'publish', 'limit' => -1 ) );
			foreach ( $products as $product ) {
				echo '<option value="' . esc_attr( $product->get_id() ) . '">' . esc_html( $product->get_name() ) . ' (ID: ' . $product->get_id() . ')</option>';
			}
		}
		echo '</select></td></tr>';

		// Quantity
		echo '<tr><th scope="row"><label for="ilm_quantity">' . esc_html__( 'Quantity Adjustment', 'ilm-sponsorship-manager' ) . '</label></th>';
		echo '<td><input type="number" name="quantity" id="ilm_quantity" required placeholder="e.g. 10 or -5" />';
		echo '<p class="description">' . esc_html__( 'Use a negative number to reduce available quota.', 'ilm-sponsorship-manager' ) . '</p></td></tr>';

		// Notes
		echo '<tr><th scope="row"><label for="ilm_notes">' . esc_html__( 'Admin Notes', 'ilm-sponsorship-manager' ) . '</label></th>';
		echo '<td><input type="text" name="notes" id="ilm_notes" class="regular-text" required placeholder="Reason for adjustment" style="max-width: 400px; width: 100%;" /></td></tr>';

		echo '</tbody></table>';

		echo '<p class="submit"><input type="submit" name="submit" id="submit" class="button button-primary" value="' . esc_attr__( 'Adjust Quota', 'ilm-sponsorship-manager' ) . '"></p>';
		echo '</form>';
		echo '</div>';


		// Bottom Section: Quota Table
		echo '<h2>' . esc_html__( 'Current Quota Status', 'ilm-sponsorship-manager' ) . '</h2>';
		echo '<table class="wp-list-table widefat fixed striped table-view-list">';
		echo '<thead>';
		echo '<tr>';
		echo '<th>' . esc_html__( 'Product / Target', 'ilm-sponsorship-manager' ) . '</th>';
		echo '<th>' . esc_html__( 'Total Sponsored', 'ilm-sponsorship-manager' ) . '</th>';
		echo '<th>' . esc_html__( 'Total Allocated', 'ilm-sponsorship-manager' ) . '</th>';
		echo '<th>' . esc_html__( 'Available Quota', 'ilm-sponsorship-manager' ) . '</th>';
		echo '</tr>';
		echo '</thead>';
		echo '<tbody>';

		if ( empty( $results ) ) {
			echo '<tr><td colspan="4">' . esc_html__( 'No sponsorship quota data available.', 'ilm-sponsorship-manager' ) . '</td></tr>';
		} else {
			foreach ( $results as $row ) {
				$title = '';
				if ( 'product' === $row->target_type || 'course' === $row->target_type || 'event' === $row->target_type ) {
					$title = get_the_title( $row->target_id );
				}
				if ( empty( $title ) ) {
					$title = esc_html( $row->target_type . ' (ID: ' . $row->target_id . ')' );
				} else {
					$title = esc_html( $title ) . ' (ID: ' . $row->target_id . ')';
				}

				echo '<tr>';
				echo '<td><strong>' . $title . '</strong></td>';
				echo '<td>' . absint( $row->total_sponsored ) . '</td>';
				echo '<td>' . absint( $row->total_allocated ) . '</td>';
				echo '<td><span class="ilm-badge ' . ( $row->total_available > 0 ? 'ilm-badge-green' : 'ilm-badge-red' ) . '" style="font-size:14px; padding:6px 12px;">' . absint( $row->total_available ) . '</span></td>';
				echo '</tr>';
			}
		}

		echo '</tbody>';
		echo '</table>';
		echo '</div>';
	}
}
