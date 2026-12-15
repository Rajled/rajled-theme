<?php
/**
 * Metody dostawy jako karty (sekcja „2. Sposób dostawy”): nazwa, opis wtyczki, cena / „Gratis”.
 * Akcja woocommerce_after_shipping_rate zostaje – wtyczki (InPost) dopisują tam wybór punktu.
 *
 * @see woocommerce/templates/cart/cart-shipping.php 11.2.0
 */
defined( 'ABSPATH' ) || exit;

$formatted_destination   = isset( $formatted_destination ) ? $formatted_destination : WC()->countries->get_formatted_address( $package['destination'], ', ' );
$has_calculated_shipping = ! empty( $has_calculated_shipping );
$rl_incl                 = WC()->cart->display_prices_including_tax();
?>
<tr class="woocommerce-shipping-totals shipping">
	<td>
		<?php if ( ! empty( $available_methods ) && is_array( $available_methods ) ) : ?>
			<ul id="shipping_method" class="woocommerce-shipping-methods rl-ship">
				<?php foreach ( $available_methods as $method ) : ?>
					<?php
					$rl_id   = 'shipping_method_' . $index . '_' . sanitize_title( $method->id );
					$rl_cost = (float) $method->get_cost() + ( $rl_incl ? array_sum( (array) $method->get_taxes() ) : 0 );
					?>
					<li class="rl-ship__item">
						<?php
						if ( 1 < count( $available_methods ) ) {
							printf( '<input type="radio" name="shipping_method[%1$d]" data-index="%1$d" id="%2$s" value="%3$s" class="shipping_method" %4$s />', (int) $index, esc_attr( $rl_id ), esc_attr( $method->id ), checked( $method->id, $chosen_method, false ) ); // phpcs:ignore WordPress.Security.EscapeOutput
						} else {
							printf( '<input type="hidden" name="shipping_method[%1$d]" data-index="%1$d" id="%2$s" value="%3$s" class="shipping_method" />', (int) $index, esc_attr( $rl_id ), esc_attr( $method->id ) ); // phpcs:ignore WordPress.Security.EscapeOutput
						}
						?>
						<label for="<?php echo esc_attr( $rl_id ); ?>" class="rl-ship__label">
							<span class="rl-ship__name"><?php echo esc_html( $method->get_label() ); ?></span>
							<span class="rl-ship__price"><?php echo $rl_cost > 0 ? wp_kses_post( wc_price( $rl_cost ) ) : esc_html__( 'Gratis', 'rajled' ); ?></span>
						</label>
						<?php do_action( 'woocommerce_after_shipping_rate', $method, $index ); ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php elseif ( ! $has_calculated_shipping || ! $formatted_destination ) : ?>
			<p class="rl-co-note"><?php echo wp_kses_post( apply_filters( 'woocommerce_shipping_may_be_available_html', __( 'Podaj adres, a pokażemy dostępne metody dostawy.', 'rajled' ) ) ); ?></p>
		<?php else : ?>
			<p class="rl-co-note"><?php echo wp_kses_post( apply_filters( 'woocommerce_no_shipping_available_html', __( 'Brak dostępnych metod dostawy dla tego adresu. Sprawdź adres albo skontaktuj się z nami.', 'rajled' ) ) ); ?></p>
		<?php endif; ?>
		<?php if ( ! empty( $show_package_details ) ) : ?>
			<p class="woocommerce-shipping-contents"><small><?php echo esc_html( $package_details ); ?></small></p>
		<?php endif; ?>
	</td>
</tr>
