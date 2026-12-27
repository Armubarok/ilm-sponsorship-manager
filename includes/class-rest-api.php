<?php
/**
 * REST API Controller
 */
class ILM_Sponsorship_Manager_REST_API {

	const NAMESPACE = 'ilm-sponsorship/v1';

	public function init() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		// --- READ ENDPOINTS ---
		register_rest_route( self::NAMESPACE, '/contributions', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_contributions' ),
			'permission_callback' => array( $this, 'check_admin_permission' ),
		) );

		register_rest_route( self::NAMESPACE, '/contributions/(?P<id>\d+)', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_contribution' ),
			'permission_callback' => array( $this, 'check_admin_permission' ),
		) );

		register_rest_route( self::NAMESPACE, '/requests', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_requests' ),
			'permission_callback' => array( $this, 'check_admin_permission' ),
		) );

		register_rest_route( self::NAMESPACE, '/requests/(?P<id>\d+)', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_request' ),
			'permission_callback' => array( $this, 'check_admin_permission' ),
		) );

		register_rest_route( self::NAMESPACE, '/allocations', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_allocations' ),
			'permission_callback' => array( $this, 'check_admin_permission' ),
		) );

		register_rest_route( self::NAMESPACE, '/allocations/(?P<id>\d+)', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_allocation' ),
			'permission_callback' => array( $this, 'check_admin_permission' ),
		) );

		register_rest_route( self::NAMESPACE, '/entitlements', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_entitlements' ),
			'permission_callback' => array( $this, 'check_admin_permission' ),
		) );

		register_rest_route( self::NAMESPACE, '/entitlements/(?P<id>\d+)', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_entitlement' ),
			'permission_callback' => array( $this, 'check_admin_permission' ),
		) );

		register_rest_route( self::NAMESPACE, '/refund-reviews', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_refund_reviews' ),
			'permission_callback' => array( $this, 'check_admin_permission' ),
		) );


		// --- MUTATION ENDPOINTS ---
		register_rest_route( self::NAMESPACE, '/requests', array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => array( $this, 'create_request' ),
			'permission_callback' => array( $this, 'check_user_permission' ), // Users can create requests
		) );

		register_rest_route( self::NAMESPACE, '/requests/(?P<id>\d+)/review', array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => array( $this, 'review_request' ),
			'permission_callback' => array( $this, 'check_admin_permission' ),
		) );

		register_rest_route( self::NAMESPACE, '/allocations', array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => array( $this, 'create_allocation' ),
			'permission_callback' => array( $this, 'check_admin_permission' ),
		) );

		register_rest_route( self::NAMESPACE, '/allocations/(?P<id>\d+)/cancel', array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => array( $this, 'cancel_allocation' ),
			'permission_callback' => array( $this, 'check_admin_permission' ),
		) );

		register_rest_route( self::NAMESPACE, '/entitlements/(?P<id>\d+)/retry', array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => array( $this, 'retry_entitlement' ),
			'permission_callback' => array( $this, 'check_admin_permission' ),
		) );

		register_rest_route( self::NAMESPACE, '/entitlements/(?P<id>\d+)/resolve', array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => array( $this, 'resolve_entitlement' ),
			'permission_callback' => array( $this, 'check_admin_permission' ),
		) );

		register_rest_route( self::NAMESPACE, '/refund-reviews/(?P<id>\d+)/dismiss', array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => array( $this, 'dismiss_refund_review' ),
			'permission_callback' => array( $this, 'check_admin_permission' ),
		) );

		register_rest_route( self::NAMESPACE, '/refund-reviews/(?P<id>\d+)/revocation', array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => array( $this, 'revoke_refund_review' ),
			'permission_callback' => array( $this, 'check_admin_permission' ),
		) );
	}

	public function check_admin_permission() {
		return current_user_can( 'ilm_manage_sponsorship' );
	}

	public function check_user_permission() {
		return is_user_logged_in();
	}

	/**
	 * Formats standard JSON response
	 */
	private function format_response( $data, $status_code = 200 ) {
		if ( is_wp_error( $data ) ) {
			$status = $this->map_error_to_status( $data );
			$message = $data->get_error_message();

			// Do not leak sensitive DB/Exception traces
			if ( 500 === $status || in_array( $data->get_error_code(), array( 'db_error', 'exception' ) ) ) {
				$message = 'An unexpected internal server error occurred.';
			}

			return new WP_REST_Response( array(
				'success' => false,
				'error'   => array(
					'code'    => $data->get_error_code(),
					'message' => $message,
				)
			), $status );
		}

		return new WP_REST_Response( array(
			'success' => true,
			'data'    => $data,
		), $status_code );
	}

	private function map_error_to_status( WP_Error $error ) {
		$code = $error->get_error_code();
		if ( in_array( $code, array( 'unauthorized', 'forbidden' ) ) ) return 403;
		if ( in_array( $code, array( 'not_found', 'invalid_target', 'invalid_contribution' ) ) ) return 404;
		if ( in_array( $code, array( 'duplicate_request', 'idempotency_conflict', 'external_reference_exists', 'duplicate_contribution' ) ) ) return 409;
		if ( in_array( $code, array( 'validation_failed', 'missing_override_reason', 'missing_reason', 'invalid_status' ) ) ) return 422;
		if ( in_array( $code, array( 'db_error', 'exception' ) ) ) return 500;
		return 400; // Bad Request
	}

	// --------------------------------------------------------
	// READ ENDPOINTS (Stubbed implementations routing to DB directly for list endpoints if no service exists, 
	// but ideally we should abstract if needed. We will use simple wpdb queries with limits.)
	// --------------------------------------------------------

	public function get_contributions( WP_REST_Request $request ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';
		$limit = min( 100, max( 1, absint( $request->get_param( 'limit' ) ?: 20 ) ) );
		$offset = absint( $request->get_param( 'offset' ) ?: 0 );
		$status = sanitize_text_field( $request->get_param( 'status' ) );

		$where = 'WHERE 1=1';
		$args = array();
		if ( $status ) {
			$where .= ' AND status = %s';
			$args[] = $status;
		}

		$query = "SELECT * FROM $table $where ORDER BY id DESC LIMIT %d OFFSET %d";
		$args[] = $limit;
		$args[] = $offset;

		$results = $wpdb->get_results( $wpdb->prepare( $query, $args ) );
		return $this->format_response( $results );
	}

	public function get_contribution( WP_REST_Request $request ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';
		$id = absint( $request->get_param( 'id' ) );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $id ) );
		if ( ! $row ) return $this->format_response( new WP_Error( 'not_found', 'Contribution not found' ) );
		return $this->format_response( $row );
	}

	public function get_requests( WP_REST_Request $request ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_requests';
		$limit = min( 100, max( 1, absint( $request->get_param( 'limit' ) ?: 20 ) ) );
		$offset = absint( $request->get_param( 'offset' ) ?: 0 );
		
		$query = "SELECT * FROM $table ORDER BY id DESC LIMIT %d OFFSET %d";
		$results = $wpdb->get_results( $wpdb->prepare( $query, $limit, $offset ) );
		return $this->format_response( $results );
	}

	public function get_request( WP_REST_Request $request ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_requests';
		$id = absint( $request->get_param( 'id' ) );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $id ) );
		if ( ! $row ) return $this->format_response( new WP_Error( 'not_found', 'Request not found' ) );
		return $this->format_response( $row );
	}

	public function get_allocations( WP_REST_Request $request ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_allocations';
		$limit = min( 100, max( 1, absint( $request->get_param( 'limit' ) ?: 20 ) ) );
		$offset = absint( $request->get_param( 'offset' ) ?: 0 );
		
		$query = "SELECT * FROM $table ORDER BY id DESC LIMIT %d OFFSET %d";
		$results = $wpdb->get_results( $wpdb->prepare( $query, $limit, $offset ) );
		return $this->format_response( $results );
	}

	public function get_allocation( WP_REST_Request $request ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_allocations';
		$id = absint( $request->get_param( 'id' ) );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $id ) );
		if ( ! $row ) return $this->format_response( new WP_Error( 'not_found', 'Allocation not found' ) );
		return $this->format_response( $row );
	}

	public function get_entitlements( WP_REST_Request $request ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_entitlements';
		$limit = min( 100, max( 1, absint( $request->get_param( 'limit' ) ?: 20 ) ) );
		$offset = absint( $request->get_param( 'offset' ) ?: 0 );
		
		$query = "SELECT * FROM $table ORDER BY id DESC LIMIT %d OFFSET %d";
		$results = $wpdb->get_results( $wpdb->prepare( $query, $limit, $offset ) );
		return $this->format_response( $results );
	}

	public function get_entitlement( WP_REST_Request $request ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_entitlements';
		$id = absint( $request->get_param( 'id' ) );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $id ) );
		if ( ! $row ) return $this->format_response( new WP_Error( 'not_found', 'Entitlement not found' ) );
		return $this->format_response( $row );
	}

	public function get_refund_reviews( WP_REST_Request $request ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ilm_sponsorship_contributions';
		$limit = min( 100, max( 1, absint( $request->get_param( 'limit' ) ?: 20 ) ) );
		$offset = absint( $request->get_param( 'offset' ) ?: 0 );
		
		$query = "SELECT * FROM $table WHERE status = 'refunded_review' ORDER BY id DESC LIMIT %d OFFSET %d";
		$results = $wpdb->get_results( $wpdb->prepare( $query, $limit, $offset ) );
		return $this->format_response( $results );
	}

	// --------------------------------------------------------
	// MUTATION ENDPOINTS
	// --------------------------------------------------------

	public function create_request( WP_REST_Request $request ) {
		$target_type = sanitize_text_field( $request->get_param( 'target_type' ) );
		$target_id   = absint( $request->get_param( 'target_id' ) );
		$quantity    = absint( $request->get_param( 'quantity' ) ) ?: 1;
		$notes       = sanitize_textarea_field( $request->get_param( 'applicant_notes' ) );

		// Enforce domain eligibility
		$eligibility = ILM_Sponsorship_Eligibility::check( get_current_user_id(), $target_type, $target_id );
		
		if ( is_wp_error( $eligibility ) ) {
			return $this->format_response( $eligibility );
		}

		$result = ILM_Sponsorship_Manager_Request::create( array(
			'requester_user_id' => get_current_user_id(),
			'target_type'       => $target_type,
			'target_id'         => $target_id,
			'requested_quantity'=> $quantity,
			'applicant_notes'   => $notes,
			'request_source'    => 'rest_api'
		) );

		if ( is_wp_error( $result ) ) {
			return $this->format_response( $result );
		}

		return $this->format_response( array( 'request_id' => $result ), 201 );
	}

	public function review_request( WP_REST_Request $request ) {
		$id = absint( $request->get_param( 'id' ) );
		$status = sanitize_text_field( $request->get_param( 'status' ) );
		$rejection_reason = sanitize_textarea_field( $request->get_param( 'rejection_reason' ) );
		$admin_notes      = sanitize_textarea_field( $request->get_param( 'admin_notes' ) );
		$admin_override   = (bool) $request->get_param( 'admin_override' );
		$override_reason  = sanitize_text_field( $request->get_param( 'override_reason' ) );
		
		$result = ILM_Sponsorship_Manager_Request::update_status( $id, $status, $admin_notes, $rejection_reason, $admin_override, $override_reason );
		return $this->format_response( $result );
	}

	public function create_allocation( WP_REST_Request $request ) {
		$args = array(
			'contribution_id' => absint( $request->get_param( 'contribution_id' ) ),
			'request_id'      => absint( $request->get_param( 'request_id' ) ),
			'quantity'        => absint( $request->get_param( 'quantity' ) ) ?: 1,
			'idempotency_key' => sanitize_text_field( $request->get_param( 'idempotency_key' ) ),
		);

		$result = ILM_Sponsorship_Manager_Allocation::create( $args );

		if ( is_wp_error( $result ) ) {
			return $this->format_response( $result );
		}
		
		return $this->format_response( array( 'allocation_id' => $result ), 201 );
	}

	public function cancel_allocation( WP_REST_Request $request ) {
		$id = absint( $request->get_param( 'id' ) );
		$result = ILM_Sponsorship_Manager_Allocation::cancel( $id );
		return $this->format_response( $result );
	}

	public function retry_entitlement( WP_REST_Request $request ) {
		$id = absint( $request->get_param( 'id' ) );
		$result = new WP_Error( 'not_supported', 'Manual retry is no longer supported. Fulfillment is tied to WooCommerce order completion.' );
		return $this->format_response( $result );
	}

	public function resolve_entitlement( WP_REST_Request $request ) {
		$id                 = absint( $request->get_param( 'id' ) );
		$external_reference = sanitize_text_field( $request->get_param( 'external_reference' ) );
		$provider_reference = sanitize_text_field( $request->get_param( 'provider_reference' ) );
		$fulfillment_notes  = sanitize_textarea_field( $request->get_param( 'fulfillment_notes' ) );

		if ( empty( $external_reference ) || empty( $fulfillment_notes ) ) {
			return $this->format_response( new WP_Error( 'validation_failed', 'Missing required fields.' ) );
		}

		$result = ILM_Sponsorship_Manager_Entitlement::resolve_manually( $id, $external_reference, $provider_reference, $fulfillment_notes );
		return $this->format_response( $result );
	}

	public function dismiss_refund_review( WP_REST_Request $request ) {
		$id = absint( $request->get_param( 'id' ) );
		$result = ILM_Sponsorship_Manager_Refund_Reconciliation::dismiss_review( $id );
		return $this->format_response( $result );
	}

	public function revoke_refund_review( WP_REST_Request $request ) {
		$id = absint( $request->get_param( 'id' ) );
		$result = ILM_Sponsorship_Manager_Refund_Reconciliation::request_revocation( $id );
		return $this->format_response( $result );
	}
}
