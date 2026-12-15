<?php
/**
 * Metody płatności (sekcja „3. Płatność”). Regulamin i przycisk zamówienia są w podsumowaniu
 * (woocommerce/checkout/form-checkout.php). Klasa woocommerce-checkout-payment zostaje – WooCommerce
 * odświeża ten fragment po zmianie adresu / dostawy.
 *
 * @see woocommerce/templates/checkout/payment.php 11.4.0
 */
defined( 'ABSPATH' ) || exit;

if ( ! wp_doing_ajax() ) {
	do_action( 'woocommerce_review_order_before_payment' );
}
?>
<div id="payment" class="woocommerce-checkout-payment">
	<?php if ( WC()->cart && WC()->cart->needs_payment() ) : ?>
		<ul class="wc_payment_methods payment_methods methods rl-pay" aria-label="<?php esc_attr_e( 'Metody płatności', 'rajled' ); ?>" data-preselected="<?php echo esc_attr( ( $has_chosen_gateway ?? true ) ? 'yes' : 'no' ); ?>">
			<?php
			if ( ! empty( $available_gateways ) ) {
				foreach ( $available_gateways as $gateway ) {
					wc_get_template( 'checkout/payment-method.php', array( 'gateway' => $gateway ) );
				}
			} else {
				echo '<li>';
				wc_print_notice( apply_filters( 'woocommerce_no_available_payment_methods_message', esc_html__( 'Brak dostępnych metod płatności. Skontaktuj się z nami, a pomożemy złożyć zamówienie.', 'rajled' ) ), 'notice' );
				echo '</li>';
			}
			?>
		</ul>
	<?php endif; ?>
</div>
<?php
if ( ! wp_doing_ajax() ) {
	do_action( 'woocommerce_review_order_after_payment' );
}
