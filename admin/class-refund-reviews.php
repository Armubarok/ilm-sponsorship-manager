<?php
if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class ILM_Sponsorship_Manager_Refund_Reviews_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct( array(
			'singular' => 'refund_review',
			'plural'   => 'refund_reviews',
			'ajax'     => false,
		) );
	}

	public function get_columns() {
		return array(
			'cb'                 => '<input type="checkbox" />',
			'id'                 => 'Contribution ID',
			'order_id'           => 'Order',
			'sponsor_user_id'    => 'Sponsor',
			'target'             => 'Target',
			'refunded_quantity'  => 'Refunded Units',
			'allocated_quantity' => 'Allocated Units',
			'status'             => 'Status',
			'updated_at'         => 'Date',
			'actions'            => 'Actions',
		);
	}

	public function get_sortable_columns() {
		return array(
			'id'         => array( 'id', true ),
			'updated_at' => array( 'updated_at', false ),
		);
	}

	public function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="refund_review_ids[]" value="%s" />',
			$item['id']
		);
	}

	public function get_bulk_actions() {
		return array(
			'bulk_dismiss' => __( 'Dismiss (Mark Resolved)', 'ilm-sponsorship-manager' ),
			'bulk_delete'  => __( 'Delete', 'ilm-sponsorship-manager' ),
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
				<option value="refunded_review" <?php selected( $status_filter, 'refunded_review' ); ?>>Needs Review</option>
				<option value="refunded" <?php selected( $status_filter, 'refunded' ); ?>>Resolved (Refunded)</option>
				<option value=""><?php esc_html_e( 'All', 'ilm-sponsorship-manager' ); ?></option>
			</select>
			<?php submit_button( __( 'Filter', 'ilm-sponsorship-manager' ), 'button', 'filter_action', false ); ?>
		</div>
		<?php
	}

	public function prepare_items() {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';

		$per_page     = 20;
		$current_page = $this->get_pagenum();

		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );

		$status_filter = isset( $_REQUEST['filter_status'] ) ? sanitize_text_field( $_REQUEST['filter_status'] ) : 'refunded_review';

		$where = 'WHERE refunded_quantity > 0';
		$args  = array();

		if ( 'refunded_review' === $status_filter ) {
			$where .= " AND status = 'refunded_review'";
		} elseif ( 'refunded' === $status_filter ) {
			$where .= " AND status = 'refunded'";
		} elseif ( '' !== $status_filter ) {
			$where .= ' AND status = %s';
			$args[] = $status_filter;
		}

		$orderby = ( ! empty( $_REQUEST['orderby'] ) ) ? sanitize_text_field( $_REQUEST['orderby'] ) : 'updated_at';
		$order   = ( ! empty( $_REQUEST['order'] ) ) ? sanitize_text_field( $_REQUEST['order'] ) : 'DESC';

		$valid_order_columns = array( 'id', 'updated_at' );
		if ( ! in_array( $orderby, $valid_order_columns, true ) ) {
			$orderby = 'updated_at';
		}
		$order = ( 'ASC' === strtoupper( $order ) ) ? 'ASC' : 'DESC';

		$query = "SELECT * FROM {$table} {$where} ORDER BY {$orderby} {$order}";

		if ( ! empty( $args ) ) {
			$query = $wpdb->prepare( $query, $args );
		}

		$total_items = $wpdb->query( $query );

		$query .= $wpdb->prepare( " LIMIT %d OFFSET %d", $per_page, ( $current_page - 1 ) * $per_page );

		$this->items = $wpdb->get_results( $query, ARRAY_A );

		$this->set_pagination_args( array(
			'total_items' => $total_items,
			'per_page'    => $per_page,
			'total_pages' => ceil( $total_items / $per_page ),
		) );
	}

	public function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'id':
			case 'order_id':
			case 'refunded_quantity':
			case 'allocated_quantity':
				return esc_html( $item[ $column_name ] );
			case 'updated_at':
				return esc_html( date_i18n( get_option( 'date_format' ), strtotime( $item['updated_at'] ) ) );
			case 'status':
				return ILM_Sponsorship_Manager_Admin::get_status_badge( $item['status'] );
			case 'sponsor_user_id':
				if ( ! $item['sponsor_user_id'] ) return 'Guest';
				$user = get_userdata( $item['sponsor_user_id'] );
				return $user ? esc_html( $user->display_name ) : '#' . esc_html( $item['sponsor_user_id'] );
			case 'target':
				$item = (object) $item;
				$title = get_the_title( $item->target_id );
				if ( $title ) {
					return esc_html( $title ) . ' <span style="color:#888;font-size:11px;">(ID: ' . esc_html( $item->target_id ) . ')</span>';
				}
				return esc_html( $item->target_type . ' (ID: ' . $item->target_id . ')' );
			case 'actions':
				$url = admin_url( 'admin.php?page=ilm-sponsorship-refund-review-detail&id=' . absint( $item['id'] ) );
				return sprintf( '<a href="%s" class="button button-small">%s</a>', esc_url( $url ), __( 'Review', 'ilm-sponsorship-manager' ) );
			default:
				return '';
		}
	}
}
