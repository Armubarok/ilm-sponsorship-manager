<?php
/**
 * Public Shortcodes
 */
class ILM_Sponsorship_Manager_Shortcodes {

	public function init() {
		add_shortcode( 'ilm_sponsorship_request_form', array( $this, 'render_request_form' ) );
		// Use template_redirect instead of admin-post.php to avoid being blocked by LMS/Security plugins that restrict wp-admin access for subscribers
		add_action( 'template_redirect', array( $this, 'catch_frontend_submission' ) );
	}

	public function render_request_form( $atts ) {
		// Deprecated: the request flow now uses native WooCommerce checkout via the 'Buy with Sponsorship' button on single product pages.
		return '<p><em>' . esc_html__( 'Please visit the product page and use the "Buy with Sponsorship" button.', 'ilm-sponsorship-manager' ) . '</em></p>';
	}

	/**
	 * Catch frontend form submission
	 */
	public function catch_frontend_submission() {
		// Deprecated: handled by ILM_Sponsorship_Manager_WooCommerce::intercept_request_checkout()
	}
}
