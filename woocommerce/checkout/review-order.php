<?php
/**
 * Podsumowanie w „Twoje zamówienie”: produkty, rabaty, dostawa (wybrana metoda), opłaty, podatki, suma.
 * Metody dostawy są w sekcji „2. Sposób dostawy” (rl_checkout_shipping_html), więc tu tylko wybrana.
 *
 * @see woocommerce/templates/checkout/review-order.php 11.4.0
 */
defined( 'ABSPATH' ) || exit;

$rl_ship = rl_checkout_chosen_shipping();
?>
<table class="shop_table woocommerce-checkout-review-order-table rl-co-review">
	<tbody>
		<?php
		do_action( 'woocommerce_review_order_before_cart_contents' );
		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) :
			$_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
			if ( ! ( $_product instanceof WC_Product ) || ! $_product->exists() || $cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_checkout_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
				continue;
			}
			$rl_name = apply_filters( 'woocommerce_cart_item_name', WC()->cart->get_item_product_name( $cart_item, $_product ), $cart_item, $cart_item_key );
			?>
			<tr class="<?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>">
				<td class="product-name">
					<?php echo wp_kses_post( $rl_name ); ?>
					<?php echo apply_filters( 'woocommerce_checkout_cart_item_quantity', ' <strong class="product-quantity">× ' . esc_html( $cart_item['quantity'] ) . '</strong>', $cart_item, $cart_item_key ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php echo wc_get_formatted_cart_item_data( $cart_item ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php do_action( 'woocommerce_checkout_after_cart_item_meta', $cart_item, $cart_item_key ); ?>
				</td>
				<td class="product-total"><?php echo apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ), $cart_item, $cart_item_key ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
			</tr>
		<?php endforeach; ?>
		<?php do_action( 'woocommerce_review_order_after_cart_contents' ); ?>
	</tbody>
	<tfoot>
		<tr class="cart-subtotal">
			<th><?php esc_html_e( 'Produkty', 'rajled' ); ?></th>
			<td><?php wc_cart_totals_subtotal_html(); ?></td>
		</tr>

		<?php foreach ( WC()->cart->get_coupons() as $code => $coupon ) : ?>
			<tr class="cart-discount coupon-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
				<th><?php wc_cart_totals_coupon_label( $coupon ); ?></th>
				<td><?php wc_cart_totals_coupon_html( $coupon ); ?></td>
			</tr>
		<?php endforeach; ?>

		<?php if ( WC()->cart->needs_shipping() && WC()->cart->show_shipping() ) : ?>
			<tr class="shipping rl-co-review__ship">
				<th>
					<?php
					echo $rl_ship
						/* translators: %s: nazwa metody dostawy */
						? esc_html( sprintf( __( 'Dostawa: %s', 'rajled' ), $rl_ship['label'] ) )
						: esc_html__( 'Dostawa', 'rajled' );
					?>
				</th>
				<td>
					<?php
					if ( ! $rl_ship ) {
						esc_html_e( 'wybierz metodę', 'rajled' );
					} else {
						echo $rl_ship['cost'] > 0 ? wp_kses_post( wc_price( $rl_ship['cost'] ) ) : esc_html__( 'gratis', 'rajled' );
					}
					?>
				</td>
			</tr>
		<?php endif; ?>

		<?php foreach ( WC()->cart->get_fees() as $fee ) : ?>
			<tr class="fee">
				<th><?php echo esc_html( $fee->name ); ?></th>
				<td><?php wc_cart_totals_fee_html( $fee ); ?></td>
			</tr>
		<?php endforeach; ?>

		<?php if ( wc_tax_enabled() && ! WC()->cart->display_prices_including_tax() ) : ?>
			<tr class="tax-total">
				<th><?php echo esc_html( WC()->countries->tax_or_vat() ); ?></th>
				<td><?php wc_cart_totals_taxes_total_html(); ?></td>
			</tr>
		<?php endif; ?>

		<?php do_action( 'woocommerce_review_order_before_order_total' ); ?>
		<tr class="order-total">
			<th><?php esc_html_e( 'Do zapłaty', 'rajled' ); ?></th>
			<td><?php wc_cart_totals_order_total_html(); ?></td>
		</tr>
		<?php do_action( 'woocommerce_review_order_after_order_total' ); ?>
	</tfoot>
</table>
