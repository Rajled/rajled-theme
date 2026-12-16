<?php
/**
 * Domyślne renderery slotów (dane z rajled_data()). Szablony HTML w parts/slots/.
 */
defined( 'ABSPATH' ) || exit;

function rl_slot_product_availability( array $args ): void {
	$product = $args['product'] ?? null;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$qty = max( 1, (int) ( $args['qty'] ?? 1 ) );
	rl_part( 'slots/availability', array( 'product' => $product, 'data' => rajled_data()->availability( $product, $qty ) ) );
}
add_action( 'rajled/slot/product.availability', 'rl_slot_product_availability', 10, 1 );

function rl_slot_product_key_features( array $args ): void {
	$product = $args['product'] ?? null;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$features = rajled_data()->key_features( $product, (int) ( $args['limit'] ?? 7 ) );
	if ( $features ) {
		rl_part( 'slots/key-features', array( 'features' => $features ) );
	}
}
add_action( 'rajled/slot/product.key_features', 'rl_slot_product_key_features', 10, 1 );

function rl_slot_cart_shipping_progress( array $args ): void {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}
	$threshold = rajled_data()->free_shipping_threshold();
	$total     = (float) WC()->cart->get_displayed_subtotal();
	rl_part( 'slots/shipping-progress', array( 'threshold' => $threshold, 'total' => $total ) );
}
add_action( 'rajled/slot/cart.shipping_progress', 'rl_slot_cart_shipping_progress', 10, 1 );

/* Górna część strony głównej: kampanie (moduł MARKETING) – do tego czasu ACF + produkty w promocji. */
function rl_slot_home_hero( array $args ): void {
	$hero = rl_home_hero();
	if ( 'brand' === $hero['mode'] ) {
		rl_part( 'home/hero' );
		return;
	}
	rl_part( 'slots/home-hero', array( 'hero' => $hero ) );
}
add_action( 'rajled/slot/home.hero', 'rl_slot_home_hero', 10, 1 );

/* Znaczek Trusted Shops w nagłówku i stopce (wtyczka TS może podpiąć własny widżet tą samą akcją albo shortcodem w ustawieniach). */
add_action( 'rajled/slot/header.trust', function () {
	if ( rl_option( 'rl_ts_header', true ) ) {
		rl_part( 'slots/trust-badge', array( 'place' => 'header' ) );
	}
} );
add_action( 'rajled/slot/footer.trust', function () {
	rl_part( 'slots/trust-badge', array( 'place' => 'footer' ) );
} );
