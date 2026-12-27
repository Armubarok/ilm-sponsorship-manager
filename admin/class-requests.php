<?php
/**
 * Admin List Table for Requests
 */
if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class ILM_Sponsorship_Manager_Requests_List extends WP_List_Table {

	public function __construct() {
		parent::__construct( array(
			'singular' => 'request',
			'plural'   => 'requests',
			'ajax'     => false,
		) );
	}

	public function get_columns() {
		return array(
			'cb'                 => '<input type="checkbox" />',
			'id'                 => 'ID',
			'requester_user_id'  => 'Requester',
			'target'             => 'Target',
			'requested_quantity' => 'Quantity',
			'status'             => 'Status',
			'created_at'         => 'Submitted',
			'reviewed_by'        => 'Reviewed By',
			'actions'            => 'Actions',
		);
	}

	public function prepare_items() {
		$columns  = $this->get_columns();
		$hidden   = array();
		$sortable = $this->get_sortable_columns();

		$this->_column_headers = array( $columns, $hidden, $sortable );

		$per_page     = 20;
		$current_page = $this->get_pagenum();
		$offset       = ( $current_page - 1 ) * $per_page;

		$orderby = isset( $_REQUEST['orderby'] ) ? sanitize_text_field( $_REQUEST['orderby'] ) : 'id';
		$order   = isset( $_REQUEST['order'] ) ? sanitize_text_field( $_REQUEST['order'] ) : 'DESC';

		$args = array(
			'per_page'        => $per_page,
			'offset'          => $offset,
			'orderby'         => $orderby,
			'order'           => $order,
			'filter_status'   => isset( $_REQUEST['filter_status'] ) ? sanitize_text_field( $_REQUEST['filter_status'] ) : '',
			'filter_target_id'=> isset( $_REQUEST['filter_target_id'] ) ? absint( $_REQUEST['filter_target_id'] ) : 0,
		);

		$this->items = ILM_Sponsorship_Manager_Request::get_requests( $args );

		$total_items = ILM_Sponsorship_Manager_Request::get_total_count( $args );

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

	public function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="request_ids[]" value="%s" />',
			$item->id
		);
	}

	public function get_bulk_actions() {
		return array(
			'bulk_approve'      => __( 'Approve', 'ilm-sponsorship-manager' ),
			'bulk_under_review' => __( 'Mark as Under Review', 'ilm-sponsorship-manager' ),
			'bulk_reject'       => __( 'Reject', 'ilm-sponsorship-manager' ),
			'bulk_cancel'       => __( 'Cancel', 'ilm-sponsorship-manager' ),
			'bulk_delete'       => __( 'Delete', 'ilm-sponsorship-manager' ),
		);
	}

	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}

		$status_filter    = isset( $_REQUEST['filter_status'] ) ? sanitize_text_field( $_REQUEST['filter_status'] ) : '';
		$target_id_filter = isset( $_REQUEST['filter_target_id'] ) ? absint( $_REQUEST['filter_target_id'] ) : 0;
		?>
		<div class="alignleft actions">
			<select name="filter_status">
				<option value=""><?php esc_html_e( 'All Statuses', 'ilm-sponsorship-manager' ); ?></option>
				<option value="pending" <?php selected( $status_filter, 'pending' ); ?>>Pending</option>
				<option value="under_review" <?php selected( $status_filter, 'under_review' ); ?>>Under Review</option>
				<option value="waiting_for_allocation" <?php selected( $status_filter, 'waiting_for_allocation' ); ?>>Waiting for Allocation</option>
				<option value="allocated" <?php selected( $status_filter, 'allocated' ); ?>>Allocated</option>
				<option value="rejected" <?php selected( $status_filter, 'rejected' ); ?>>Rejected</option>
				<option value="cancelled" <?php selected( $status_filter, 'cancelled' ); ?>>Cancelled</option>
			</select>

			<select name="filter_target_id">
				<option value="0"><?php esc_html_e( 'All Products', 'ilm-sponsorship-manager' ); ?></option>
				<?php
				if ( function_exists( 'wc_get_products' ) ) {
					$products = wc_get_products( array( 'status' => 'publish', 'limit' => -1 ) );
					foreach ( $products as $product ) {
						printf(
							'<option value="%d" %s>%s</option>',
							$product->get_id(),
							selected( $target_id_filter, $product->get_id(), false ),
							esc_html( $product->get_name() )
						);
					}
				}
				?>
			</select>
			<?php submit_button( __( 'Filter', 'ilm-sponsorship-manager' ), 'button', 'filter_action', false ); ?>
		</div>
		<?php
	}

	public function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'id':
				return '<strong>#' . esc_html( $item->id ) . '</strong>';
			case 'requested_quantity':
				return esc_html( $item->$column_name );
			case 'created_at':
				return esc_html( date_i18n( get_option( 'date_format' ), strtotime( $item->created_at ) ) );
			case 'status':
				return ILM_Sponsorship_Manager_Admin::get_status_badge( $item->status );
			case 'requester_user_id':
			case 'reviewed_by':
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
				$view_url = admin_url( 'admin.php?page=ilm-sponsorship-request-detail&request_id=' . $item->id );
				return '<a href="' . esc_url( $view_url ) . '" class="button button-small">' . __( 'View Details', 'ilm-sponsorship-manager' ) . '</a>';
			default:
				return '';
		}
	}
}
