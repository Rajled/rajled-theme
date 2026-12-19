<?php
/**
 * Integracja z WooCommerce: wsparcie motywu, licznik koszyka w nagłówku (fragmenty AJAX).
 * Szablony WooCommerce (karta, lista, koszyk) dochodzą w kolejnych etapach w katalogu woocommerce/.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	add_theme_support( 'woocommerce', array(
		'thumbnail_image_width' => 600,
		'single_image_width'    => 1200,
	) );
	/* Bez galerii WooCommerce (zoom, lightbox, slider wymagają jQuery) – własna galeria w parts/product/gallery.php. */
} );

/* Domyślne style WooCommerce na razie zostają (koszyk/checkout standardowe); wyłączymy je etapami. */

function rl_cart_count(): int {
	return ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
}

/* Licznik koszyka odświeżany po dodaniu produktu (mechanizm fragmentów WooCommerce). */
add_filter( 'woocommerce_add_to_cart_fragments', function ( array $fragments ) {
	$fragments['span.rl-cart-count'] = '<span class="rl-cart-count">' . rl_cart_count() . '</span>';
	return $fragments;
} );

/**
 * Dane produktu dla zdarzeń e-commerce GTM Kit (np. add_to_cart z przycisku „+” na kafelku).
 *
 * Format pozycji bierzemy z GTM Kit (te same pola co przy standardowych przyciskach WooCommerce).
 * Bez wtyczki GTM Kit zwraca pusty tekst i kafelek nie wysyła zdarzeń.
 */
function rl_gtm_item_json( WC_Product $product, string $list_name = '' ): string {
	$class = '\\TLA_Media\\GTM_Kit\\Integration\\WooCommerce';
	if ( ! class_exists( $class ) || ! method_exists( $class, 'instance' ) ) {
		return '';
	}
	try {
		$item = $class::instance()->get_item_data( $product, $list_name ? array( 'item_list_name' => $list_name ) : array(), 'product_list' );
	} catch ( Throwable $e ) {
		return '';
	}
	return is_array( $item ) && $item ? (string) wp_json_encode( $item ) : '';
}
