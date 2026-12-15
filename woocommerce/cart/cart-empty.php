<?php
/**
 * Pusty koszyk.
 */
defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_cart_is_empty' );
$rl_dobor = (string) rl_option( 'rl_link_dobor', '' );
?>
<div class="rl-cart-empty">
	<h1 class="rl-cart__title"><?php esc_html_e( 'Twój koszyk jest pusty', 'rajled' ); ?></h1>
	<p><?php esc_html_e( 'Zajrzyj do kategorii albo skorzystaj z wyszukiwarki.', 'rajled' ); ?></p>
	<p class="rl-cart-empty__actions">
		<a class="rl-btn" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>"><?php esc_html_e( 'Przejdź do sklepu', 'rajled' ); ?></a>
		<?php if ( $rl_dobor ) : ?>
			<a class="rl-btn rl-btn--outline" href="<?php echo esc_url( $rl_dobor ); ?>"><?php esc_html_e( 'Dobierz światło z doradcą', 'rajled' ); ?></a>
		<?php endif; ?>
	</p>
</div>
