<?php
/**
 * Notifications System
 */
class ILM_Sponsorship_Manager_Notifications {

	public function init() {
		add_action( 'ilm_sponsorship_request_created', array( $this, 'notify_request_submitted' ), 10, 2 );
		add_action( 'ilm_sponsorship_request_status_updated', array( $this, 'notify_request_status_updated' ), 10, 3 );
		add_action( 'ilm_sponsorship_allocation_created', array( $this, 'notify_allocation_created' ), 10, 1 );
		add_action( 'ilm_sponsorship_fulfillment_started', array( $this, 'notify_fulfillment_started' ), 10, 1 );
		add_action( 'ilm_sponsorship_fulfillment_succeeded', array( $this, 'notify_fulfillment_succeeded' ), 10, 1 );
		add_action( 'ilm_sponsorship_fulfillment_failed', array( $this, 'notify_fulfillment_failed' ), 10, 1 );
		add_action( 'ilm_sponsorship_manual_resolution_required', array( $this, 'notify_manual_resolution_required' ), 10, 1 );
		add_action( 'ilm_sponsorship_fulfillment_retry', array( $this, 'notify_fulfillment_retry' ), 10, 1 );
		add_action( 'ilm_sponsorship_refund_review_required', array( $this, 'notify_refund_review_required' ), 10, 1 );
	}

	private function send_email( $to, $subject, $message_body ) {
		$enabled = apply_filters( 'ilm_sponsorship_notification_enabled', true, $subject, $to );
		if ( ! $enabled ) {
			return;
		}

		$to = apply_filters( 'ilm_sponsorship_notification_recipient', $to, $subject );
		$subject = apply_filters( 'ilm_sponsorship_notification_subject', $subject );

		$site_name = get_bloginfo( 'name' );
		
		// Wrap with HTML
		$html_message = "
		<html>
		<head>
			<style>
				body { font-family: Helvetica, Arial, sans-serif; line-height: 1.6; color: #333; }
				.container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px; }
				.header { background: #f5f5f5; padding: 15px; text-align: center; border-bottom: 1px solid #ddd; font-weight: bold; font-size: 18px; }
				.content { padding: 20px; }
				.footer { font-size: 12px; color: #777; text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd; }
			</style>
		</head>
		<body>
			<div class='container'>
				<div class='header'>{$site_name} Sponsorship</div>
				<div class='content'>" . nl2br( $message_body ) . "</div>
				<div class='footer'>This is an automated message from {$site_name}. Please do not reply directly to this email. For support, please contact the administrators.</div>
			</div>
		</body>
		</html>
		";

		$html_message = apply_filters( 'ilm_sponsorship_notification_body', $html_message, $subject, $to );

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		wp_mail( $to, $subject, $html_message, $headers );
	}

	public function notify_request_submitted( $request_id, $request_data ) {
		$email = '';
		$name = 'Guest';
		$user = get_userdata( $request_data['requester_user_id'] );
		if ( $user ) {
			$email = $user->user_email;
			$name = $user->display_name;
		} else {
			if ( ! empty( $request_data['billing_info'] ) ) {
				$billing = json_decode( $request_data['billing_info'], true );
				if ( ! empty( $billing['billing_email'] ) ) {
					$email = $billing['billing_email'];
					$name = ! empty( $billing['billing_first_name'] ) ? $billing['billing_first_name'] : 'Guest';
				}
			}
		}
		if ( empty( $email ) ) return;

		$subject = __( 'Your Sponsorship Request has been submitted', 'ilm-sponsorship-manager' );
		$message = sprintf(
			__( "Hello %s,\n\nYour sponsorship request (#%d) for %s has been submitted successfully and is currently pending review.\n\nThank you,\nILM Admin Team", 'ilm-sponsorship-manager' ),
			$name,
			$request_id,
			$request_data['target_type']
		);

		$this->send_email( $email, $subject, $message );

		// Admin Notification
		$admin_email = get_option( 'admin_email' );
		$admin_subject = __( 'New Sponsorship Request Submitted', 'ilm-sponsorship-manager' );
		$admin_message = sprintf(
			__( "Admin,\n\nA new sponsorship request (#%d) has been submitted by %s for %s.\nPlease review it in the WordPress admin panel.", 'ilm-sponsorship-manager' ),
			$request_id,
			$name,
			$request_data['target_type']
		);
		$this->send_email( $admin_email, $admin_subject, $admin_message );
	}

	public function notify_request_status_updated( $request_id, $old_status, $new_status ) {
		if ( ! in_array( $new_status, array( 'waiting_for_allocation', 'rejected' ), true ) ) return;

		$request = ILM_Sponsorship_Manager_Request::get( $request_id );
		if ( ! $request ) return;

		$email = '';
		$name = 'Guest';
		$user = get_userdata( $request->requester_user_id );
		if ( $user ) {
			$email = $user->user_email;
			$name = $user->display_name;
		} else {
			if ( ! empty( $request->billing_info ) ) {
				$billing = json_decode( $request->billing_info, true );
				if ( ! empty( $billing['billing_email'] ) ) {
					$email = $billing['billing_email'];
					$name = ! empty( $billing['billing_first_name'] ) ? $billing['billing_first_name'] : 'Guest';
				}
			}
		}
		if ( empty( $email ) ) return;

		if ( 'waiting_for_allocation' === $new_status ) {
			$subject = __( 'Your Sponsorship Request has been approved', 'ilm-sponsorship-manager' );
			$message = sprintf(
				__( "Hello %s,\n\nGood news! Your sponsorship request (#%d) has been approved.\n\nYou are currently awaiting allocation. This means you have been approved, but we are waiting for a sponsorship unit to become available or to be assigned to you by an administrator. You will receive another email when your access is granted.\n\nThank you,\nILM Admin Team", 'ilm-sponsorship-manager' ),
				$name,
				$request_id
			);
		} else {
			$subject = __( 'Update on your Sponsorship Request', 'ilm-sponsorship-manager' );
			$reason  = ! empty( $request->rejection_reason ) ? $request->rejection_reason : __( 'No specific reason provided.', 'ilm-sponsorship-manager' );
			$message = sprintf(
				__( "Hello %s,\n\nWe have reviewed your sponsorship request (#%d).\nUnfortunately, we are unable to approve it at this time.\n\nReason: %s\n\nThank you,\nILM Admin Team", 'ilm-sponsorship-manager' ),
				$name,
				$request_id,
				$reason
			);
		}
		$this->send_email( $email, $subject, $message );
	}

	public function notify_allocation_created( $allocation_id ) {
		// Can notify admins or just log it. Normally, fulfillment immediately follows.
	}

	public function notify_fulfillment_started( $entitlement_id ) {
		// Logged, but usually we don't spam the user just because it started.
	}

	public function notify_fulfillment_succeeded( $entitlement_id ) {
		$entitlement = ILM_Sponsorship_Manager_Entitlement::get( $entitlement_id );
		if ( ! $entitlement ) return;
		
		$email = '';
		$name = 'Guest';
		$user = get_userdata( $entitlement->recipient_user_id );
		if ( $user ) {
			$email = $user->user_email;
			$name = $user->display_name;
		} else {
			// Extract from Request via Allocation
			global $wpdb;
			$request_id = $wpdb->get_var( $wpdb->prepare( "SELECT request_id FROM {$wpdb->prefix}ilm_sponsorship_allocations WHERE id = %d", $entitlement->allocation_id ) );
			if ( $request_id ) {
				$request = ILM_Sponsorship_Manager_Request::get( $request_id );
				if ( $request && ! empty( $request->billing_info ) ) {
					$billing = json_decode( $request->billing_info, true );
					if ( ! empty( $billing['billing_email'] ) ) {
						$email = $billing['billing_email'];
						$name = ! empty( $billing['billing_first_name'] ) ? $billing['billing_first_name'] : 'Guest';
					}
				}
			}
		}
		if ( empty( $email ) ) return;

		$subject = __( 'Your Sponsorship has been Fulfilled!', 'ilm-sponsorship-manager' );
		$message = sprintf(
			__( "Hello %s,\n\nCongratulations! Your sponsorship has been allocated and successfully fulfilled. You should now have access to your requested resource (%s).\n\nEnjoy!\nILM Admin Team", 'ilm-sponsorship-manager' ),
			$name,
			$entitlement->target_type
		);
		$this->send_email( $email, $subject, $message );
	}

	public function notify_fulfillment_failed( $entitlement_id ) {
		$entitlement = ILM_Sponsorship_Manager_Entitlement::get( $entitlement_id );
		if ( ! $entitlement ) return;
		
		// Admin notification
		$admin_email = get_option( 'admin_email' );
		$subject = __( 'Action Required: Sponsorship Fulfillment Failed', 'ilm-sponsorship-manager' );
		$message = sprintf(
			__( "Admin,\n\nA sponsorship fulfillment has failed for Entitlement #%d (Target: %s, Recipient ID: %d).\nPlease review it in the WordPress admin panel.", 'ilm-sponsorship-manager' ),
			$entitlement_id,
			$entitlement->target_type,
			$entitlement->recipient_user_id
		);
		$this->send_email( $admin_email, $subject, $message );
	}

	public function notify_manual_resolution_required( $entitlement_id ) {
		$entitlement = ILM_Sponsorship_Manager_Entitlement::get( $entitlement_id );
		if ( ! $entitlement ) return;
		
		// Admin notification
		$admin_email = get_option( 'admin_email' );
		$subject = __( 'Action Required: Manual Fulfillment Required', 'ilm-sponsorship-manager' );
		$message = sprintf(
			__( "Admin,\n\nA sponsorship requires manual resolution for Entitlement #%d (Target: %s, Recipient ID: %d).\nAutomatic fulfillment is unavailable for this target. Please fulfill this manually and update the record in the WP Admin panel.", 'ilm-sponsorship-manager' ),
			$entitlement_id,
			$entitlement->target_type,
			$entitlement->recipient_user_id
		);
		$this->send_email( $admin_email, $subject, $message );
	}

	public function notify_fulfillment_retry( $entitlement_id ) {
		// Logged action.
	}

	public function notify_refund_review_required( $contribution_id ) {
		$admin_email = get_option( 'admin_email' );
		$subject = __( 'Action Required: Refund Review Required', 'ilm-sponsorship-manager' );
		$message = sprintf(
			__( "Admin,\n\nA refund review is required for Contribution #%d.\nPlease check the WP Admin panel to resolve partial refund implications.", 'ilm-sponsorship-manager' ),
			$contribution_id
		);
		$this->send_email( $admin_email, $subject, $message );
	}
}
