<?php
/**
 * Karta produktu: zdjęcie domyślnych elementów WooCommerce, style i skrypt karty,
 * sekcje (details), slot opinii, korzyści, dodawanie zestawu do koszyka.
 */
defined( 'ABSPATH' ) || exit;

/*
 * Domyślne elementy WooCommerce zastępuje szablon woocommerce/content-single-product.php.
 * Akcje zostają wywoływane, więc wtyczki i dane strukturalne (JSON-LD) działają dalej.
 */
add_action( 'wp', function () {
	if ( ! is_product() ) {
		return;
	}
	remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
	remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );
	foreach ( array(
		'woocommerce_template_single_title'       => 5,
		'woocommerce_template_single_rating'      => 10,
		'woocommerce_template_single_price'       => 10,
		'woocommerce_template_single_excerpt'     => 20,
		'woocommerce_template_single_add_to_cart' => 30,
		'woocommerce_template_single_meta'        => 40,
		'woocommerce_template_single_sharing'     => 50,
	) as $rl_cb => $rl_prio ) {
		remove_action( 'woocommerce_single_product_summary', $rl_cb, $rl_prio );
	}
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15 );
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_product() ) {
		return;
	}
	wp_enqueue_style( 'rajled-product', RAJLED_URI . '/assets/css/product.css', array( 'rajled-base' ), rl_asset_ver( 'assets/css/product.css' ) );
	wp_enqueue_script( 'rajled-product', RAJLED_URI . '/assets/js/product.js', array(), rl_asset_ver( 'assets/js/product.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	// Układ kolumn WooCommerce (float .images/.summary) nie jest potrzebny – mamy własny.
	wp_dequeue_style( 'woocommerce-layout' );
	wp_dequeue_style( 'woocommerce-smallscreen' );
}, 20 );

/** Początek sekcji karty: na telefonie rozwijana, na komputerze zawsze otwarta (product.js). */
function rl_section_open( string $id, string $title, bool $open = false, string $class = '' ): void {
	printf(
		'<details class="rl-sec %1$s" id="%2$s"%3$s><summary class="rl-sec__head"><h2 class="rl-sec__title">%4$s</h2><span class="rl-sec__chev" aria-hidden="true"></span></summary><div class="rl-sec__body">',
		esc_attr( $class ),
		esc_attr( $id ),
		$open ? ' open' : '',
		esc_html( $title )
	);
}

function rl_section_close(): void {
	echo '</div></details>';
}

/* Slot opinii – domyślnie opinie WooCommerce. Trusted Shops podepnie się tą samą akcją. */
add_action( 'rajled/slot/product.reviews', function () {
	comments_template();
} );

/*
 * Dodanie zestawu do koszyka (formularz w parts/product/kit.php, działa także bez JS).
 * Pola: rl_kit[ID produktu] = ilość. Tylko produkty proste, dostępne.
 */
add_action( 'wp_loaded', function () {
	if ( empty( $_POST['rl_kit_add'] ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}
	if ( ! isset( $_POST['rl_kit_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rl_kit_nonce'] ) ), 'rl_kit' ) ) {
		wc_add_notice( __( 'Sesja wygasła – spróbuj jeszcze raz.', 'rajled' ), 'error' );
		return;
	}
	$items = array_map( 'absint', (array) wp_unslash( $_POST['rl_kit'] ?? array() ) );
	$added = 0;
	foreach ( array_slice( $items, 0, 10, true ) as $id => $qty ) {
		$product = wc_get_product( absint( $id ) );
		if ( ! $product || ! $product->is_type( 'simple' ) || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			continue;
		}
		if ( WC()->cart->add_to_cart( $product->get_id(), max( 1, min( 99, $qty ) ) ) ) {
			++$added;
		}
	}
	if ( $added ) {
		/* translators: %s: „1 produkt”, „3 produkty” */
		wc_add_notice( sprintf( __( 'Dodano do koszyka: %s.', 'rajled' ), $added . ' ' . rl_plural( $added, __( 'produkt', 'rajled' ), __( 'produkty', 'rajled' ), __( 'produktów', 'rajled' ) ) ) );
		wp_safe_redirect( wc_get_cart_url() );
		exit;
	}
}, 20 );
