<?php
/**
 * Pasek zakupu przyklejony do dołu ekranu (tylko telefon). Przycisk uruchamia główny formularz (product.js).
 *
 * @var array $args { product: WC_Product }
 */
defined( 'ABSPATH' ) || exit;

$rl_p = $args['product'];
if ( ! $rl_p->is_purchasable() || ! $rl_p->is_in_stock() ) {
	return;
}
?>
<div class="rl-stickybuy" data-rl-sticky hidden>
	<span class="rl-stickybuy__price"><?php echo wp_kses_post( $rl_p->get_price_html() ); ?></span>
	<button type="button" class="rl-btn rl-stickybuy__btn" data-rl-sticky-buy><?php esc_html_e( 'Dodaj do koszyka', 'rajled' ); ?></button>
</div>
