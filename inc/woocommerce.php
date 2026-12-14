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
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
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
