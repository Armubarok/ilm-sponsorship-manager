<?php
/**
 * Admin List Table for Contributions
 */
if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class ILM_Sponsorship_Manager_Contributions_List extends WP_List_Table {

	public function __construct() {
		parent::__construct( array(
			'singular' => 'contribution',
			'plural'   => 'contributions',
			'ajax'     => false,
		) );
	}

	public function get_columns() {
		return array(
			'cb'                 => '<input type="checkbox" />',
			'id'                 => 'ID',
			'sponsor_user_id'    => 'Sponsor',
			'order_id'           => 'Order',
			'target'             => 'Target',
			'amount_currency'    => 'Amount',
			'quantity'           => 'Quantity',
			'available_quantity' => 'Available',
			'status'             => 'Status',
			'created_at'         => 'Date',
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
			'per_page'      => $per_page,
			'offset'        => $offset,
			'orderby'       => $orderby,
			'order'         => $order,
			'filter_status' => isset( $_REQUEST['filter_status'] ) ? sanitize_text_field( $_REQUEST['filter_status'] ) : '',
		);

		$this->items = ILM_Sponsorship_Manager_Contribution::get_contributions( $args );

		$total_items = ILM_Sponsorship_Manager_Contribution::get_total_count( $args );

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
		);
	}

	public function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="contribution_ids[]" value="%s" />',
			$item->id
		);
	}

	public function get_bulk_actions() {
		return array(
			'bulk_mark_refunded' => __( 'Mark as Refunded', 'ilm-sponsorship-manager' ),
			'bulk_delete'        => __( 'Delete', 'ilm-sponsorship-manager' ),
		);
	}

	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		$status_filter = isset( $_REQUEST['filter_status'] ) ? sanitize_text_field( $_REQUEST['filter_status'] ) : '';
		?>
		<div class="alignleft actions">
			<select name="filter_status">
				<option value=""><?php esc_html_e( 'All Statuses', 'ilm-sponsorship-manager' ); ?></option>
				<option value="available" <?php selected( $status_filter, 'available' ); ?>>Available</option>
				<option value="fully_allocated" <?php selected( $status_filter, 'fully_allocated' ); ?>>Fully Allocated</option>
				<option value="partially_allocated" <?php selected( $status_filter, 'partially_allocated' ); ?>>Partially Allocated</option>
				<option value="refunded_review" <?php selected( $status_filter, 'refunded_review' ); ?>>Refund Review</option>
				<option value="refunded" <?php selected( $status_filter, 'refunded' ); ?>>Refunded</option>
			</select>
			<?php submit_button( __( 'Filter', 'ilm-sponsorship-manager' ), 'button', 'filter_action', false ); ?>
		</div>
		<?php
	}

	public function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'id':
				$view_url = admin_url( 'admin.php?page=ilm-sponsorship-contribution-detail&contribution_id=' . $item->id );
				return '<a href="' . esc_url( $view_url ) . '"><strong>#' . esc_html( $item->id ) . '</strong></a>';
			case 'quantity':
			case 'available_quantity':
				return esc_html( $item->$column_name );
			case 'created_at':
				return esc_html( date_i18n( get_option( 'date_format' ), strtotime( $item->created_at ) ) );
			case 'status':
				return ILM_Sponsorship_Manager_Admin::get_status_badge( $item->status );
			case 'sponsor_user_id':
				if ( $item->sponsor_user_id > 0 ) {
					$user = get_userdata( $item->sponsor_user_id );
					return $user ? esc_html( $user->display_name ) : esc_html( 'User #' . $item->sponsor_user_id );
				}
				return esc_html__( 'Guest', 'ilm-sponsorship-manager' );
			case 'order_id':
				if ( ! $item->order_id ) return '-';
				$order_edit_url = admin_url( 'post.php?post=' . $item->order_id . '&action=edit' );
				return '<a href="' . esc_url( $order_edit_url ) . '">#' . esc_html( $item->order_id ) . '</a>';
			case 'target':
				$title = get_the_title( $item->target_id );
				if ( $title ) {
					return esc_html( $title ) . ' <span style="color:#888;font-size:11px;">(ID: ' . esc_html( $item->target_id ) . ')</span>';
				}
				return esc_html( $item->target_type . ' (ID: ' . $item->target_id . ')' );
			case 'amount_currency':
				return esc_html( number_format_i18n( $item->amount, 2 ) . ' ' . $item->currency );
			default:
				return '';
		}
	}
}
