<?php
/**
 * Admin List Table for Allocations
 */
if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class ILM_Sponsorship_Manager_Allocations_List extends WP_List_Table {

	public function __construct() {
		parent::__construct( array(
			'singular' => 'allocation',
			'plural'   => 'allocations',
			'ajax'     => false,
		) );
	}

	public function get_columns() {
		return array(
			'id'                 => 'ID',
			'contribution_id'    => 'Contrib ID',
			'request_id'         => 'Request ID',
			'recipient_user_id'  => 'Recipient',
			'target'             => 'Target',
			'quantity'           => 'Qty',
			'status'             => 'Status',
			'created_by'         => 'Allocated By',
			'created_at'         => 'Date',
			'actions'            => 'Actions',
		);
	}

	public function prepare_items() {
		$columns  = $this->get_columns();
		$hidden   = array();
		$sortable = $this->get_sortable_columns();
		
		$this->_column_headers = array( $columns, $hidden, $sortable );
		
		$per_page = 20;
		$current_page = $this->get_pagenum();
		$offset = ( $current_page - 1 ) * $per_page;
		
		$orderby = isset( $_GET['orderby'] ) ? sanitize_text_field( $_GET['orderby'] ) : 'id';
		$order   = isset( $_GET['order'] ) ? sanitize_text_field( $_GET['order'] ) : 'DESC';

		$args = array(
			'per_page' => $per_page,
			'offset'   => $offset,
			'orderby'  => $orderby,
			'order'    => $order,
		);

		$this->items = ILM_Sponsorship_Manager_Allocation::get_allocations( $args );
		
		$total_items = ILM_Sponsorship_Manager_Allocation::get_total_count();

		$this->set_pagination_args( array(
			'total_items' => $total_items,
			'per_page'    => $per_page,
			'total_pages' => ceil( $total_items / $per_page ),
		) );
	}

	public function get_sortable_columns() {
		return array(
			'id'         => array( 'id', false ),
			'created_at' => array( 'created_at', false ),
			'status'     => array( 'status', false ),
		);
	}

	public function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'id':
			case 'contribution_id':
			case 'request_id':
			case 'quantity':
			case 'created_at':
				return esc_html( $item->$column_name );
			case 'status':
				return ILM_Sponsorship_Manager_Admin::get_status_badge( $item->status );
			case 'recipient_user_id':
			case 'created_by':
				if ( $item->$column_name > 0 ) {
					$user = get_userdata( $item->$column_name );
					return $user ? esc_html( $user->display_name ) : esc_html( 'User #' . $item->$column_name );
				}
				return '-';
			case 'target':
				$title = get_the_title( $item->target_id );
				if ( $title ) {
					return esc_html( $title ) . ' <span style="color:#888;font-size:11px;">(ID: ' . esc_html( $item->target_id ) . ')</span>';
				}
				return esc_html( $item->target_type . ' (ID: ' . $item->target_id . ')' );
			case 'actions':
				if ( 'active' === $item->status ) {
					$cancel_url = wp_nonce_url( admin_url( 'admin-post.php?action=ilm_cancel_allocation&allocation_id=' . $item->id ), 'ilm_cancel_allocation_nonce' );
					return '<a href="' . esc_url( $cancel_url ) . '" class="button button-small" onclick="return confirm(\'Are you sure you want to cancel this allocation?\');">Cancel</a>';
				}
				return '';
			default:
				return '';
		}
	}
}
