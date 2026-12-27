<?php
if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class ILM_Sponsorship_Manager_Entitlements_List extends WP_List_Table {

	public function __construct() {
		parent::__construct( array(
			'singular' => 'entitlement',
			'plural'   => 'entitlements',
			'ajax'     => false,
		) );
	}

	public function get_columns() {
		return array(
			'cb'                 => '<input type="checkbox" />',
			'id'                 => 'ID',
			'allocation_id'      => 'Allocation',
			'recipient_user_id'  => 'Recipient',
			'target'             => 'Target',
			'provider'           => 'Provider',
			'quantity'           => 'Quantity',
			'status'             => 'Status',
			'external_reference' => 'Ext Ref',
			'created_at'         => 'Created',
			'actions'            => 'Actions',
		);
	}

	public function get_sortable_columns() {
		return array(
			'id'                => array( 'id', true ),
			'created_at'        => array( 'created_at', false ),
			'recipient_user_id' => array( 'recipient_user_id', false ),
		);
	}

	public function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="entitlement_ids[]" value="%s" />',
			$item['id']
		);
	}

	public function get_bulk_actions() {
		return array(
			'bulk_retry'  => __( 'Retry Fulfillment', 'ilm-sponsorship-manager' ),
			'bulk_revoke' => __( 'Revoke Access', 'ilm-sponsorship-manager' ),
			'bulk_delete' => __( 'Delete', 'ilm-sponsorship-manager' ),
		);
	}

	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}

		$status_filter   = isset( $_REQUEST['filter_status'] ) ? sanitize_text_field( $_REQUEST['filter_status'] ) : '';
		$provider_filter = isset( $_REQUEST['filter_provider'] ) ? sanitize_text_field( $_REQUEST['filter_provider'] ) : '';
		?>
		<div class="alignleft actions">
			<select name="filter_status">
				<option value=""><?php esc_html_e( 'All Statuses', 'ilm-sponsorship-manager' ); ?></option>
				<option value="pending" <?php selected( $status_filter, 'pending' ); ?>>Pending</option>
				<option value="processing" <?php selected( $status_filter, 'processing' ); ?>>Processing</option>
				<option value="active" <?php selected( $status_filter, 'active' ); ?>>Active</option>
				<option value="failed" <?php selected( $status_filter, 'failed' ); ?>>Failed</option>
				<option value="failed_permanent" <?php selected( $status_filter, 'failed_permanent' ); ?>>Failed (Permanent)</option>
				<option value="revoked" <?php selected( $status_filter, 'revoked' ); ?>>Revoked</option>
			</select>
			<select name="filter_provider">
				<option value=""><?php esc_html_e( 'All Providers', 'ilm-sponsorship-manager' ); ?></option>
				<option value="tutor" <?php selected( $provider_filter, 'tutor' ); ?>>Tutor LMS</option>
				<option value="fooevents" <?php selected( $provider_filter, 'fooevents' ); ?>>FooEvents</option>
				<option value="manual" <?php selected( $provider_filter, 'manual' ); ?>>Manual</option>
			</select>
			<?php submit_button( __( 'Filter', 'ilm-sponsorship-manager' ), 'button', 'filter_action', false ); ?>
		</div>
		<?php
	}

	public function prepare_items() {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_entitlements';

		$per_page     = 20;
		$current_page = $this->get_pagenum();

		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );

		$where = 'WHERE 1=1';
		$args  = array();

		if ( ! empty( $_REQUEST['s'] ) ) {
			$search = sanitize_text_field( $_REQUEST['s'] );
			$where .= " AND ( external_reference LIKE %s OR provider_reference LIKE %s OR recipient_user_id IN (SELECT ID FROM {$wpdb->users} WHERE display_name LIKE %s OR user_email LIKE %s) )";
			$search_like = '%' . $wpdb->esc_like( $search ) . '%';
			$args[] = $search_like;
			$args[] = $search_like;
			$args[] = $search_like;
			$args[] = $search_like;
		}

		if ( ! empty( $_REQUEST['filter_status'] ) ) {
			$where .= ' AND status = %s';
			$args[] = sanitize_text_field( $_REQUEST['filter_status'] );
		}
		if ( ! empty( $_REQUEST['filter_provider'] ) ) {
			$where .= ' AND provider = %s';
			$args[] = sanitize_text_field( $_REQUEST['filter_provider'] );
		}

		$orderby = ( ! empty( $_REQUEST['orderby'] ) ) ? sanitize_text_field( $_REQUEST['orderby'] ) : 'id';
		$order   = ( ! empty( $_REQUEST['order'] ) ) ? sanitize_text_field( $_REQUEST['order'] ) : 'DESC';

		$valid_order_columns = array( 'id', 'created_at', 'recipient_user_id' );
		if ( ! in_array( $orderby, $valid_order_columns, true ) ) {
			$orderby = 'id';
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
			case 'allocation_id':
			case 'quantity':
			case 'provider':
			case 'external_reference':
				return esc_html( $item[ $column_name ] );
			case 'created_at':
				return esc_html( date_i18n( get_option( 'date_format' ), strtotime( $item['created_at'] ) ) );
			case 'status':
				return ILM_Sponsorship_Manager_Admin::get_status_badge( $item['status'] );
			case 'recipient_user_id':
				$user = get_userdata( $item['recipient_user_id'] );
				return $user ? esc_html( $user->display_name ) : '#' . esc_html( $item['recipient_user_id'] );
			case 'target':
				$item = (object) $item;
				$title = get_the_title( $item->target_id );
				if ( $title ) {
					return esc_html( $title ) . ' <span style="color:#888;font-size:11px;">(ID: ' . esc_html( $item->target_id ) . ')</span>';
				}
				return esc_html( $item->target_type . ' (ID: ' . $item->target_id . ')' );
			case 'actions':
				$url = admin_url( 'admin.php?page=ilm-sponsorship-entitlement-detail&id=' . absint( $item['id'] ) );
				return sprintf( '<a href="%s" class="button button-small">%s</a>', esc_url( $url ), __( 'View Details', 'ilm-sponsorship-manager' ) );
			default:
				return '';
		}
	}
}
