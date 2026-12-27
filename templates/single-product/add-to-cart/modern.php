<?php
/**
 * Modern Custom Add to Cart Template for Sponsorship Products
 */
defined( 'ABSPATH' ) || exit;

global $product;

if ( ! $product->is_purchasable() ) {
	return;
}

echo wc_get_stock_html( $product ); // WPCS: XSS ok.

$price = wc_get_price_to_display( $product );
$price_html = wc_price( $price );
$supports_sponsor = ( 'yes' === $product->get_meta( '_ilm_support_sponsor' ) );

$is_tutor_course = false;
if ( function_exists( 'tutor_utils' ) && method_exists( tutor_utils(), 'product_belongs_with_course' ) ) {
	$is_tutor_course = tutor_utils()->product_belongs_with_course( $product->get_id() );
} else {
	global $wpdb;
	$course_id = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_tutor_course_product_id' AND meta_value = %d", $product->get_id() ) );
	$is_tutor_course = ! empty( $course_id );
}
?>
<style>
.ilm-modern-ui-wrap {
	margin: 20px 0;
	font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
}
.ilm-ticket-box {
	border: 1px solid #ddd;
	padding: 20px;
	margin-bottom: -1px; /* collapse borders */
	display: flex;
	justify-content: space-between;
	align-items: center;
	background: #fff;
}
.ilm-ticket-box:first-child { border-top-left-radius: 4px; border-top-right-radius: 4px; }
.ilm-ticket-box:last-child { border-bottom-left-radius: 4px; border-bottom-right-radius: 4px; margin-bottom: 20px; }
.ilm-col-left { flex: 2; }
.ilm-col-mid { flex: 1; padding-left: 15px; border-left: 1px solid #eaeaea; }
.ilm-col-right { flex: 1; text-align: right; }

.ilm-label { font-size: 12px; color: #555; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 5px; display: block; }
.ilm-title { font-size: 18px; font-weight: 500; margin: 0 0 10px 0; color: #111; }
.ilm-price-val { font-size: 18px; color: #111; }

.ilm-qty-select {
	padding: 8px 15px;
	font-size: 16px;
	border: 1px solid #ccc;
	border-radius: 4px;
	background-color: #fff;
	min-width: 70px;
	cursor: pointer;
	color: #333;
}

.ilm-qty-static {
	padding: 8px 15px;
	font-size: 16px;
	border: 1px solid #eee;
	border-radius: 4px;
	background-color: #f9f9f9;
	min-width: 70px;
	display: inline-block;
	color: #777;
	text-align: center;
	box-sizing: border-box;
}

.ilm-more-info { font-size: 13px; color: #333; text-decoration: underline; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; }
.ilm-more-info-content { display: none; font-size: 13px; color: #555; margin-top: 10px; line-height: 1.5; }

.ilm-checkout-area { text-align: right; margin-top: 20px; }
.ilm-total-line { font-size: 20px; margin-bottom: 15px; display: flex; justify-content: flex-end; align-items: center; gap: 20px; }
.ilm-total-label { font-weight: normal; color: #333; }
.ilm-total-val { font-weight: 500; color: #111; }

.ilm-btn-checkout {
	width: 100%;
}
@media (max-width: 600px) {
	.ilm-ticket-box { flex-direction: column; align-items: flex-start; gap: 15px; }
	.ilm-col-mid { padding-left: 0; border-left: none; width: 100%; }
	.ilm-col-right { text-align: left; width: 100%; }
	.ilm-qty-select { width: 100%; max-width: 100px; }
}
</style>

<?php do_action( 'woocommerce_before_add_to_cart_form' ); ?>

<form class="cart ilm-modern-ui-wrap" action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() ) ); ?>" method="post" enctype='multipart/form-data'>
	
	<!-- Box 1: Normal Product -->
	<div class="ilm-ticket-box">
		<div class="ilm-col-left">
			<span class="ilm-label"><?php esc_html_e( 'Purchase type', 'ilm-sponsorship-manager' ); ?></span>
			<h3 class="ilm-title"><?php echo esc_html( $product->get_name() ); ?></h3>
			<div class="ilm-more-info" onclick="this.nextElementSibling.style.display = this.nextElementSibling.style.display === 'block' ? 'none' : 'block'">
				More info <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg>
			</div>
			<div class="ilm-more-info-content">
				<?php esc_html_e( 'If you are purchasing more than one ticket, please enter the details at checkout.', 'ilm-sponsorship-manager' ); ?>
			</div>
		</div>
		<div class="ilm-col-mid">
			<span class="ilm-label"><?php esc_html_e( 'Price', 'ilm-sponsorship-manager' ); ?></span>
			<div class="ilm-price-val"><?php echo wp_kses_post( $price_html ); ?></div>
		</div>
		<div class="ilm-col-right">
			<span class="ilm-label"><?php esc_html_e( 'Quantity', 'ilm-sponsorship-manager' ); ?></span>
			<?php if ( $is_tutor_course ) : ?>
				<div class="ilm-qty-static">1</div>
				<input type="hidden" name="quantity" id="ilm-qty-normal" value="1">
			<?php else : ?>
				<select name="quantity" class="ilm-qty-select" id="ilm-qty-normal">
					<?php for ( $i = 0; $i <= 10; $i++ ) { echo '<option value="' . $i . '">' . $i . '</option>'; } ?>
				</select>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( $supports_sponsor ) : ?>
	<!-- Box 2: Sponsorship -->
	<div class="ilm-ticket-box">
		<div class="ilm-col-left">
			<span class="ilm-label"><?php esc_html_e( 'Purchase type', 'ilm-sponsorship-manager' ); ?></span>
			<h3 class="ilm-title"><?php esc_html_e( 'Sponsor Someone Unknown', 'ilm-sponsorship-manager' ); ?></h3>
			<div class="ilm-more-info" onclick="this.nextElementSibling.style.display = this.nextElementSibling.style.display === 'block' ? 'none' : 'block'">
				More info <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg>
			</div>
			<div class="ilm-more-info-content">
				<?php esc_html_e( 'Your sponsored ticket will be allocated to someone in need on our waitlist.', 'ilm-sponsorship-manager' ); ?>
			</div>
		</div>
		<div class="ilm-col-mid">
			<span class="ilm-label"><?php esc_html_e( 'Price', 'ilm-sponsorship-manager' ); ?></span>
			<div class="ilm-price-val"><?php echo wp_kses_post( $price_html ); ?></div>
		</div>
		<div class="ilm-col-right">
			<span class="ilm-label"><?php esc_html_e( 'Quantity', 'ilm-sponsorship-manager' ); ?></span>
			<select name="ilm_sponsorship_quantity" class="ilm-qty-select" id="ilm-qty-sponsor">
				<?php for ( $i = 0; $i <= 10; $i++ ) { echo '<option value="' . $i . '">' . $i . '</option>'; } ?>
			</select>
		</div>
	</div>

	<!-- Box 3: Request Sponsorship -->
	<div class="ilm-ticket-box" style="border-top: none;">
		<div class="ilm-col-left">
			<span class="ilm-label"><?php esc_html_e( 'Purchase type', 'ilm-sponsorship-manager' ); ?></span>
			<h3 class="ilm-title"><?php esc_html_e( 'Buy with Sponsorship', 'ilm-sponsorship-manager' ); ?></h3>
			<div class="ilm-more-info" onclick="this.nextElementSibling.style.display = this.nextElementSibling.style.display === 'block' ? 'none' : 'block'">
				More info <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg>
			</div>
			<div class="ilm-more-info-content">
				<?php esc_html_e( 'Request a sponsored ticket. This will clear your cart and take you directly to checkout.', 'ilm-sponsorship-manager' ); ?>
			</div>
		</div>
		<div class="ilm-col-mid">
			<span class="ilm-label"><?php esc_html_e( 'Price', 'ilm-sponsorship-manager' ); ?></span>
			<div class="ilm-price-val"><?php echo wc_price( 0 ); ?></div>
		</div>
		<div class="ilm-col-right">
			<span class="ilm-label"><?php esc_html_e( 'Quantity', 'ilm-sponsorship-manager' ); ?></span>
			<?php if ( $is_tutor_course ) : ?>
				<div class="ilm-qty-static">1</div>
				<input type="hidden" name="ilm_request_quantity" id="ilm-qty-request" value="1">
			<?php else : ?>
				<select name="ilm_request_quantity" class="ilm-qty-select" id="ilm-qty-request">
					<?php for ( $i = 0; $i <= 5; $i++ ) { echo '<option value="' . $i . '">' . $i . '</option>'; } ?>
				</select>
			<?php endif; ?>
		</div>
	</div>
	<?php endif; ?>

	<div class="ilm-checkout-area">
		<div class="ilm-total-line">
			<span class="ilm-total-label"><?php esc_html_e( 'Total', 'ilm-sponsorship-manager' ); ?></span>
			<span class="ilm-total-val" id="ilm-total-display"><?php echo wc_price( 0 ); ?></span>
		</div>
		<button type="submit" name="add-to-cart" value="<?php echo esc_attr( $product->get_id() ); ?>" class="ilm-btn-checkout single_add_to_cart_button button alt">
			<?php echo esc_html( $product->single_add_to_cart_text() ); ?>
		</button>
	</div>

	<script>
	document.addEventListener('DOMContentLoaded', function() {
		var normalQty = document.getElementById('ilm-qty-normal');
		var sponsorQty = document.getElementById('ilm-qty-sponsor');
		var totalDisplay = document.getElementById('ilm-total-display');
		var unitPrice = <?php echo (float) $price; ?>;
		var currencySymbol = '<?php echo esc_js( get_woocommerce_currency_symbol() ); ?>';
		var currencyPos = '<?php echo esc_js( get_option( 'woocommerce_currency_pos' ) ); ?>';

		function formatMoney(amount) {
			var formatted = amount.toFixed(2);
			if (currencyPos === 'left' || currencyPos === 'left_space') {
				return currencySymbol + (currencyPos === 'left_space' ? ' ' : '') + formatted;
			} else {
				return formatted + (currencyPos === 'right_space' ? ' ' : '') + currencySymbol;
			}
		}

		function updateTotal() {
			var q1 = normalQty ? (parseInt(normalQty.value) || 0) : 0;
			var q2 = sponsorQty ? (parseInt(sponsorQty.value) || 0) : 0;
			var total = (q1 + q2) * unitPrice;
			totalDisplay.innerHTML = formatMoney(total);
		}

		if (normalQty) normalQty.addEventListener('change', updateTotal);
		if (sponsorQty) sponsorQty.addEventListener('change', updateTotal);
	});
	</script>
</form>

<?php do_action( 'woocommerce_after_add_to_cart_form' ); ?>
