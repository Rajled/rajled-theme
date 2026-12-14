<?php
/**
 * Ramka zakupu: cena, dostępność (slot), ilość + „Dodaj do koszyka” (formularz WooCommerce), pasek darmowej dostawy (slot).
 * Formularz zostaje WooCommerce'owy (warianty, wtyczki); wygląd i przyciski +/− dokłada assets/js/product.js.
 *
 * @var array $args { product: WC_Product }
 */
defined( 'ABSPATH' ) || exit;

$rl_p      = $args['product'];
$rl_simple = $rl_p->is_type( 'simple' );
$rl_price  = (float) wc_get_price_to_display( $rl_p );
?>
<div class="rl-buy" data-rl-buy<?php echo $rl_simple && $rl_price > 0 ? ' data-price="' . esc_attr( (string) $rl_price ) . '"' : ''; ?>>
	<div class="rl-buy__price">
		<span class="rl-price"><?php echo wp_kses_post( $rl_p->get_price_html() ); ?></span>
		<span class="rl-buy__tax"><?php esc_html_e( 'cena brutto', 'rajled' ); ?></span>
	</div>

	<?php
	/* Dostępność z magazynów – dla wariantów pokazuje ją WooCommerce po wyborze wariantu. */
	if ( ! $rl_p->is_type( 'variable' ) ) {
		rajled_slot( 'product.availability', array( 'product' => $rl_p, 'qty' => 1 ) );
	}
	?>

	<div class="rl-buy__form">
		<?php woocommerce_template_single_add_to_cart(); ?>
	</div>

	<?php rajled_slot( 'cart.shipping_progress' ); ?>
</div>
