<?php
/**
 * WooCommerce My Account Integration for Sponsorships
 */

class ILM_Sponsorship_Manager_WC_My_Account {

	public function init() {
		// Register Endpoint
		add_action( 'init', array( $this, 'add_endpoints' ) );
		
		// Add query vars
		add_filter( 'query_vars', array( $this, 'add_query_vars' ), 0 );

		// Add menu item
		add_filter( 'woocommerce_account_menu_items', array( $this, 'add_menu_item' ) );

		// Render endpoint content
		add_action( 'woocommerce_account_my-sponsorship_endpoint', array( $this, 'render_endpoint_content' ) );
	}

	public function add_endpoints() {
		add_rewrite_endpoint( 'my-sponsorship', EP_ROOT | EP_PAGES );
	}

	public function add_query_vars( $vars ) {
		$vars[] = 'my-sponsorship';
		return $vars;
	}

	public function add_menu_item( $items ) {
		// Insert it before 'customer-logout'
		$new_items = array();
		foreach ( $items as $key => $value ) {
			if ( 'customer-logout' === $key ) {
				$new_items['my-sponsorship'] = __( 'My Sponsorship', 'ilm-sponsorship-manager' );
			}
			$new_items[ $key ] = $value;
		}
		
		// Fallback if 'customer-logout' is missing
		if ( ! isset( $new_items['my-sponsorship'] ) ) {
			$new_items['my-sponsorship'] = __( 'My Sponsorship', 'ilm-sponsorship-manager' );
		}
		
		return $new_items;
	}

	public function render_endpoint_content() {
		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			echo '<p>' . esc_html__( 'Please log in to view your sponsorships.', 'ilm-sponsorship-manager' ) . '</p>';
			return;
		}

		$contributions = $this->get_user_contributions( $user_id );
		$requests      = $this->get_user_requests( $user_id );

		if ( empty( $contributions ) && empty( $requests ) ) {
			echo '<div class="woocommerce-message woocommerce-message--info woocommerce-Message woocommerce-Message--info woocommerce-info">';
			echo '<a class="woocommerce-Button button" href="' . esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ) . '">' . esc_html__( 'Go shop', 'woocommerce' ) . '</a>';
			echo esc_html__( 'You do not have any active sponsorships or requests at this time.', 'ilm-sponsorship-manager' );
			echo '</div>';
			return;
		}

		if ( ! empty( $contributions ) ) {
			$this->render_contributions_table( $contributions );
		}

		if ( ! empty( $requests ) ) {
			if ( ! empty( $contributions ) ) {
				echo '<br/><br/>';
			}
			$this->render_requests_table( $requests );
		}
	}

	private function get_user_contributions( $user_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE sponsor_user_id = %d ORDER BY created_at DESC", $user_id ) );
	}

	private function get_user_requests( $user_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_requests';
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE requester_user_id = %d ORDER BY created_at DESC", $user_id ) );
	}

	private function render_contributions_table( $contributions ) {
		echo '<h3>' . esc_html__( 'Your Contributions', 'ilm-sponsorship-manager' ) . '</h3>';
		echo '<table class="woocommerce-orders-table woocommerce-MyAccount-orders shop_table shop_table_responsive my_account_orders account-orders-table">';
		echo '<thead><tr>';
		echo '<th class="woocommerce-orders-table__header"><span class="nobr">' . esc_html__( 'Target', 'ilm-sponsorship-manager' ) . '</span></th>';
		echo '<th class="woocommerce-orders-table__header"><span class="nobr">' . esc_html__( 'Donated', 'ilm-sponsorship-manager' ) . '</span></th>';
		echo '<th class="woocommerce-orders-table__header"><span class="nobr">' . esc_html__( 'Distributed', 'ilm-sponsorship-manager' ) . '</span></th>';
		echo '<th class="woocommerce-orders-table__header"><span class="nobr">' . esc_html__( 'Available', 'ilm-sponsorship-manager' ) . '</span></th>';
		echo '<th class="woocommerce-orders-table__header"><span class="nobr">' . esc_html__( 'Date', 'ilm-sponsorship-manager' ) . '</span></th>';
		echo '</tr></thead><tbody>';

		foreach ( $contributions as $item ) {
			$title = get_the_title( $item->target_id );
			$title = $title ? $title : $item->target_type . ' #' . $item->target_id;
			
			echo '<tr class="woocommerce-orders-table__row">';
			echo '<td class="woocommerce-orders-table__cell" data-title="' . esc_attr__( 'Target', 'ilm-sponsorship-manager' ) . '">' . esc_html( $title ) . '</td>';
			echo '<td class="woocommerce-orders-table__cell" data-title="' . esc_attr__( 'Donated', 'ilm-sponsorship-manager' ) . '">' . esc_html( $item->quantity ) . '</td>';
			echo '<td class="woocommerce-orders-table__cell" data-title="' . esc_attr__( 'Distributed', 'ilm-sponsorship-manager' ) . '">' . esc_html( $item->allocated_quantity ) . '</td>';
			echo '<td class="woocommerce-orders-table__cell" data-title="' . esc_attr__( 'Available', 'ilm-sponsorship-manager' ) . '"><strong>' . esc_html( $item->available_quantity ) . '</strong></td>';
			echo '<td class="woocommerce-orders-table__cell" data-title="' . esc_attr__( 'Date', 'ilm-sponsorship-manager' ) . '">' . esc_html( wc_format_datetime( wc_string_to_datetime( $item->created_at ) ) ) . '</td>';
			echo '</tr>';
		}
		
		echo '</tbody></table>';
	}

	private function render_requests_table( $requests ) {
		echo '<h3>' . esc_html__( 'Your Sponsorship Requests', 'ilm-sponsorship-manager' ) . '</h3>';
		echo '<table class="woocommerce-orders-table woocommerce-MyAccount-orders shop_table shop_table_responsive my_account_orders account-orders-table">';
		echo '<thead><tr>';
		echo '<th class="woocommerce-orders-table__header"><span class="nobr">' . esc_html__( 'Target', 'ilm-sponsorship-manager' ) . '</span></th>';
		echo '<th class="woocommerce-orders-table__header"><span class="nobr">' . esc_html__( 'Quantity', 'ilm-sponsorship-manager' ) . '</span></th>';
		echo '<th class="woocommerce-orders-table__header"><span class="nobr">' . esc_html__( 'Status', 'ilm-sponsorship-manager' ) . '</span></th>';
		echo '<th class="woocommerce-orders-table__header"><span class="nobr">' . esc_html__( 'Date', 'ilm-sponsorship-manager' ) . '</span></th>';
		echo '</tr></thead><tbody>';

		foreach ( $requests as $item ) {
			$title = get_the_title( $item->target_id );
			$title = $title ? $title : $item->target_type . ' #' . $item->target_id;

			$status_label = ucfirst( str_replace( '_', ' ', $item->status ) );
			if ( 'approved' === $item->status ) {
				$status_html = '<mark class="order-status status-completed"><span>' . esc_html( $status_label ) . '</span></mark>';
			} elseif ( 'rejected' === $item->status ) {
				$status_html = '<mark class="order-status status-failed"><span>' . esc_html( $status_label ) . '</span></mark>';
			} else {
				$status_html = '<mark class="order-status status-processing"><span>' . esc_html( $status_label ) . '</span></mark>';
			}
			
			echo '<tr class="woocommerce-orders-table__row">';
			echo '<td class="woocommerce-orders-table__cell" data-title="' . esc_attr__( 'Target', 'ilm-sponsorship-manager' ) . '">' . esc_html( $title ) . '</td>';
			echo '<td class="woocommerce-orders-table__cell" data-title="' . esc_attr__( 'Quantity', 'ilm-sponsorship-manager' ) . '">' . esc_html( $item->requested_quantity ) . '</td>';
			echo '<td class="woocommerce-orders-table__cell" data-title="' . esc_attr__( 'Status', 'ilm-sponsorship-manager' ) . '">' . $status_html . '</td>';
			echo '<td class="woocommerce-orders-table__cell" data-title="' . esc_attr__( 'Date', 'ilm-sponsorship-manager' ) . '">' . esc_html( wc_format_datetime( wc_string_to_datetime( $item->created_at ) ) ) . '</td>';
			echo '</tr>';
		}
		
		echo '</tbody></table>';
	}
}
