<?php
/**
 * Incoming Webhooks Controller
 */
class ILM_Sponsorship_Manager_Webhooks {

	const NAMESPACE = 'ilm-sponsorship/v1/webhooks';
	
	// A filterable secret. In production, this should be defined in wp-config.php
	const DEFAULT_SECRET = 'ilm_sponsorship_webhook_secret_default_change_me';

	public function init() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route( self::NAMESPACE, '/receive', array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => array( $this, 'handle_webhook' ),
			'permission_callback' => array( $this, 'verify_webhook_signature' ),
		) );
	}

	public function verify_webhook_signature( WP_REST_Request $request ) {
		$signature = $request->get_header( 'x_ilm_signature' );
		$timestamp = $request->get_header( 'x_ilm_timestamp' );
		
		if ( empty( $signature ) || empty( $timestamp ) || ! is_numeric( $timestamp ) ) {
			return new WP_Error( 'unauthorized', 'Missing or invalid signature/timestamp headers', array( 'status' => 401 ) );
		}

		$timestamp = (int) $timestamp;
		$now = time();
		
		// Replay protection (5 minutes tolerance)
		if ( abs( $now - $timestamp ) > 300 ) {
			return new WP_Error( 'unauthorized', 'Webhook timestamp expired (replay protection)', array( 'status' => 401 ) );
		}

		// ALWAYS use raw request body for HMAC verification
		$payload = $request->get_body();
		$secret  = apply_filters( 'ilm_sponsorship_webhook_secret', self::DEFAULT_SECRET );
		
		// Expected signature: HMAC SHA256 of timestamp + "." + payload
		$expected_signature = hash_hmac( 'sha256', $timestamp . '.' . $payload, $secret );

		if ( ! hash_equals( $expected_signature, $signature ) ) {
			return new WP_Error( 'unauthorized', 'Invalid webhook signature', array( 'status' => 401 ) );
		}

		return true;
	}

	public function handle_webhook( WP_REST_Request $request ) {
		$idempotency_key = sanitize_text_field( $request->get_header( 'x_ilm_idempotency_key' ) );
		
		// Enforce reasonable max length for idempotency key
		if ( empty( $idempotency_key ) || strlen( $idempotency_key ) > 128 ) {
			return new WP_REST_Response( array( 'success' => false, 'error' => array( 'code' => 'invalid_idempotency_key', 'message' => 'X-ILM-Idempotency-Key header is required and must be under 128 chars.' ) ), 400 );
		}

		global $wpdb;
		$log_table = $wpdb->prefix . 'ilm_sponsorship_logs';
		
		// Pessimistic lock logic or standard select since it's a webhook processor
		$already_processed = $wpdb->get_var( $wpdb->prepare(
			"SELECT id FROM $log_table WHERE action = 'sponsorship_webhook_processed' AND reference_key = %s LIMIT 1",
			$idempotency_key
		) );

		if ( $already_processed ) {
			// Idempotency success
			return new WP_REST_Response( array( 'success' => true, 'data' => array( 'message' => 'Webhook already processed.' ) ), 200 );
		}

		$body  = $request->get_json_params();
		$event = isset( $body['event'] ) ? sanitize_text_field( $body['event'] ) : '';
		$data  = isset( $body['data'] ) && is_array( $body['data'] ) ? $body['data'] : array();

		if ( empty( $event ) ) {
			return new WP_REST_Response( array( 'success' => false, 'error' => array( 'code' => 'invalid_payload', 'message' => 'Event type is required.' ) ), 400 );
		}

		// Ensure the event type is supported before delegating
		$supported_events = array( 'sponsorship.request.created', 'sponsorship.allocation.created' );
		if ( ! in_array( $event, $supported_events, true ) ) {
			return new WP_REST_Response( array( 'success' => false, 'error' => array( 'code' => 'unrecognized_event', 'message' => 'The event type is not supported.' ) ), 400 );
		}

		$result = $this->route_event( $event, $data );

		if ( is_wp_error( $result ) ) {
			return new WP_REST_Response( array(
				'success' => false,
				'error'   => array(
					'code'    => $result->get_error_code(),
					// DO NOT expose internal exception/sql traces. Assume WP_Error messages are safe from domain layer.
					'message' => $result->get_error_message(),
				)
			), 400 ); // Ideally map to status codes like REST API does
		}

		// Log success to prevent replay
		ILM_Sponsorship_Manager_Logger::log( 'sponsorship_webhook_processed', 'webhook', 0, null, null, $idempotency_key );

		return new WP_REST_Response( array( 'success' => true, 'data' => $result ), 200 );
	}

	private function route_event( $event, $data ) {
		switch ( $event ) {
			case 'sponsorship.request.created':
				$target_type = isset( $data['target_type'] ) ? sanitize_text_field( $data['target_type'] ) : '';
				$target_id   = isset( $data['target_id'] ) ? absint( $data['target_id'] ) : 0;
				$user_id     = isset( $data['user_id'] ) ? absint( $data['user_id'] ) : 0;

				if ( ! $user_id ) return new WP_Error( 'validation_failed', 'user_id is required.' );

				$eligibility = ILM_Sponsorship_Eligibility::check( $user_id, $target_type, $target_id );
				if ( is_wp_error( $eligibility ) ) {
					return $eligibility;
				}

				return ILM_Sponsorship_Manager_Request::create( array(
					'requester_user_id'  => $user_id,
					'target_type'        => $target_type,
					'target_id'          => $target_id,
					'requested_quantity' => isset( $data['quantity'] ) ? absint( $data['quantity'] ) : 1,
					'applicant_notes'    => isset( $data['notes'] ) ? sanitize_textarea_field( $data['notes'] ) : '',
					'request_source'     => 'webhook',
				) );

			case 'sponsorship.allocation.created':
				return ILM_Sponsorship_Manager_Allocation::create( array(
					'contribution_id' => isset( $data['contribution_id'] ) ? absint( $data['contribution_id'] ) : 0,
					'request_id'      => isset( $data['request_id'] ) ? absint( $data['request_id'] ) : 0,
					'quantity'        => isset( $data['quantity'] ) ? absint( $data['quantity'] ) : 1,
					'idempotency_key' => isset( $data['idempotency_key'] ) ? sanitize_text_field( $data['idempotency_key'] ) : '',
				) );

			default:
				// Map safely to domain model as instructed, ignore unrecognized events safely
				return new WP_Error( 'unrecognized_event', 'The event type is not supported or recognized.' );
		}
	}
}
