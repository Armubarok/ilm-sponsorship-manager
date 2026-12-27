<?php
/**
 * Modern Custom Add to Cart Template for Variable Sponsorship Products
 */
defined( 'ABSPATH' ) || exit;

global $product;

$attribute_keys  = array_keys( $attributes );
$variations_json = wp_json_encode( $available_variations );
$variations_attr = function_exists( 'wc_esc_json' ) ? wc_esc_json( $variations_json ) : _wp_specialchars( $variations_json, ENT_QUOTES, 'UTF-8', true );

$supports_sponsor = ( 'yes' === $product->get_meta( '_ilm_support_sponsor' ) );

$is_tutor_course = false;
if ( function_exists( 'tutor_utils' ) && method_exists( tutor_utils(), 'product_belongs_with_course' ) ) {
	$is_tutor_course = tutor_utils()->product_belongs_with_course( $product->get_id() );
} else {
	global $wpdb;
	$course_id = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_tutor_course_product_id' AND meta_value = %d", $product->get_id() ) );
	$is_tutor_course = ! empty( $course_id );
}

do_action( 'woocommerce_before_add_to_cart_form' ); ?>

<style>
.ilm-modern-ui-wrap { margin: 20px 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
.ilm-ticket-box { border: 1px solid #ddd; padding: 20px; margin-bottom: -1px; display: flex; justify-content: space-between; align-items: center; background: #fff; }
.ilm-ticket-box:first-child { border-top-left-radius: 4px; border-top-right-radius: 4px; }
.ilm-ticket-box:last-child { border-bottom-left-radius: 4px; border-bottom-right-radius: 4px; margin-bottom: 20px; }
.ilm-col-left { flex: 2; }
.ilm-col-mid { flex: 1; padding-left: 15px; border-left: 1px solid #eaeaea; }
.ilm-col-right { flex: 1; text-align: right; }
.ilm-label { font-size: 12px; color: #555; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 5px; display: block; }
.ilm-title { font-size: 18px; font-weight: 500; margin: 0 0 10px 0; color: #111; }
.ilm-price-val { font-size: 18px; color: #111; }
.ilm-qty-select { padding: 8px 15px; font-size: 16px; border: 1px solid #ccc; border-radius: 4px; background-color: #fff; min-width: 70px; cursor: pointer; color: #333; }
.ilm-qty-static { padding: 8px 15px; font-size: 16px; border: 1px solid #eee; border-radius: 4px; background-color: #f9f9f9; min-width: 70px; display: inline-block; color: #777; text-align: center; box-sizing: border-box; }
.ilm-more-info { font-size: 13px; color: #333; text-decoration: underline; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; }
.ilm-more-info-content { display: none; font-size: 13px; color: #555; margin-top: 10px; line-height: 1.5; }
.ilm-checkout-area { text-align: right; margin-top: 20px; }
.ilm-total-line { font-size: 20px; margin-bottom: 15px; display: flex; justify-content: flex-end; align-items: center; gap: 20px; }
.ilm-total-label { font-weight: normal; color: #333; }
.ilm-total-val { font-weight: 500; color: #111; }
.ilm-btn-checkout { width: 100%; }
.ilm-btn-checkout.disabled { opacity: 0.5; cursor: not-allowed !important; pointer-events: none; }
.ilm-var-btn { display: inline-block; padding: 8px 15px; border: 1px solid #ccc; background: #fff; margin: 0 8px 8px 0; border-radius: 4px; cursor: pointer; color: inherit; font-size: 14px; transition: all 0.2s; }
.ilm-var-btn:hover { background: #f0f0f0; }
.ilm-var-btn.active { border-color: #111; background: #111; color: #fff; font-weight: bold; }
.ilm-var-btn.disabled { opacity: 0.3; cursor: not-allowed; text-decoration: line-through; pointer-events: none; }
@media (max-width: 600px) {
	.ilm-ticket-box { flex-direction: column; align-items: flex-start; gap: 15px; }
	.ilm-col-mid { padding-left: 0; border-left: none; width: 100%; }
	.ilm-col-right { text-align: left; width: 100%; }
	.ilm-qty-select { width: 100%; max-width: 100px; }
}
/* Hide WooCommerce native single variation info since we rebuild it */
.single_variation_wrap { display: none !important; }
/* Keep variations table visible */
.variations_form { display: block !important; }
</style>

<form class="variations_form cart ilm-modern-ui-wrap" action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() ) ); ?>" method="post" enctype='multipart/form-data' data-product_id="<?php echo absint( $product->get_id() ); ?>" data-product_variations="<?php echo $variations_attr; // WPCS: XSS ok. ?>">
	<?php do_action( 'woocommerce_before_variations_form' ); ?>

	<?php if ( empty( $available_variations ) && false !== $available_variations ) : ?>
		<p class="stock out-of-stock"><?php echo esc_html( apply_filters( 'woocommerce_out_of_stock_message', __( 'This product is currently out of stock and unavailable.', 'woocommerce' ) ) ); ?></p>
	<?php else : ?>
		<table class="variations" cellspacing="0" role="presentation" style="margin-bottom: 20px; width: 100%;">
			<tbody>
				<?php foreach ( $attributes as $attribute_name => $options ) : ?>
					<tr>
						<th class="label" style="text-align: left; padding: 10px 0;"><label for="<?php echo esc_attr( sanitize_title( $attribute_name ) ); ?>"><?php echo wc_attribute_label( $attribute_name ); // WPCS: XSS ok. ?></label></th>
						<td class="value">
							<?php
								wc_dropdown_variation_attribute_options(
									array(
										'options'   => $options,
										'attribute' => $attribute_name,
										'product'   => $product,
									)
								);
								echo end( $attribute_keys ) === $attribute_name ? wp_kses_post( apply_filters( 'woocommerce_reset_variations_link', '<a class="reset_variations" href="#" style="margin-left: 10px;">' . esc_html__( 'Clear', 'woocommerce' ) . '</a>' ) ) : '';
							?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<div class="reset_variations_alert screen-reader-text" role="alert" aria-live="polite" aria-relevant="all"></div>
		
		<?php do_action( 'woocommerce_after_variations_table' ); ?>

		<div id="ilm-variable-sponsorship-ui">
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
                    <div class="ilm-price-val ilm-dynamic-price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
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
                    <div class="ilm-price-val ilm-dynamic-price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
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
                <input type="hidden" name="variation_id" class="variation_id" value="0" />
            </div>
        </div>
	<?php endif; ?>

	<?php do_action( 'woocommerce_after_variations_form' ); ?>
</form>

<?php do_action( 'woocommerce_after_add_to_cart_form' ); ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var $ = window.jQuery;
    if (!$) return;

    var normalQty = document.getElementById('ilm-qty-normal');
    var sponsorQty = document.getElementById('ilm-qty-sponsor');
    var totalDisplay = document.getElementById('ilm-total-display');
    var uiContainer = document.getElementById('ilm-variable-sponsorship-ui');
    var dynamicPrices = document.querySelectorAll('.ilm-dynamic-price');
    
    var unitPrice = 0;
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
        // Total starts at 0 until variation is selected, but WooCommerce handles the disabled button state.
        var total = (q1 + q2) * unitPrice;
        totalDisplay.innerHTML = formatMoney(total);
    }

    if (normalQty) normalQty.addEventListener('change', updateTotal);
    if (sponsorQty) sponsorQty.addEventListener('change', updateTotal);

    $( '.variations_form' ).on( 'found_variation', function( event, variation ) {
        if ( variation.price_html ) {
            dynamicPrices.forEach(function(el) {
                el.innerHTML = variation.price_html;
            });
        }
        unitPrice = variation.display_price;
        updateTotal();
    });

    $( '.variations_form' ).on( 'reset_data', function() {
        dynamicPrices.forEach(function(el) {
            el.innerHTML = '<?php echo wp_kses_post( $product->get_price_html() ); ?>';
        });
        unitPrice = 0;
        updateTotal();
    });

    // Transform selects to buttons
    $('.variations select').each(function() {
        var $select = $(this);
        $select.hide();
        
        var $btnContainer = $('<div class="ilm-var-btn-group"></div>').insertAfter($select);
        
        $select.find('option').each(function() {
            var val = $(this).attr('value');
            var text = $(this).text();
            if (val !== '') { // skip "Choose an option"
                var $btn = $('<button type="button" class="ilm-var-btn" data-value="'+val+'">'+text+'</button>');
                $btn.on('click', function(e) {
                    e.preventDefault();
                    if ($(this).hasClass('disabled')) return;
                    
                    if ($(this).hasClass('active')) {
                        // Toggle off
                        $(this).removeClass('active');
                        $select.val('').trigger('change');
                    } else {
                        // Toggle on
                        $btnContainer.find('.ilm-var-btn').removeClass('active');
                        $(this).addClass('active');
                        $select.val(val).trigger('change');
                    }
                });
                $btnContainer.append($btn);
            }
        });
        
        // Sync when select changes externally (e.g. cleared)
        $select.on('change', function() {
            var val = $(this).val();
            $btnContainer.find('.ilm-var-btn').removeClass('active');
            if (val && val !== '') {
                $btnContainer.find('.ilm-var-btn[data-value="'+val+'"]').addClass('active');
            }
        });
    });

    // Listen to WooCommerce variation options updates to disable/enable buttons
    $( '.variations_form' ).on( 'update_variation_values', function() {
        $('.variations select').each(function() {
            var $select = $(this);
            var $btnContainer = $select.next('.ilm-var-btn-group');
            
            // First mark all as disabled
            $btnContainer.find('.ilm-var-btn').addClass('disabled');
            
            // Then enable only the ones present in the updated select
            $select.find('option').each(function() {
                var val = $(this).attr('value');
                if (val !== '') {
                    $btnContainer.find('.ilm-var-btn[data-value="'+val+'"]').removeClass('disabled');
                }
            });
        });
    });

});
</script>
