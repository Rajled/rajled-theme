<?php
/**
 * Koszyk: przesyłki (DataProvider), potwierdzenie podziału na paczki, propozycje do koszyka, zasoby.
 * Strony koszyka, zamówienia i konta zawsze renderują formularze WooCommerce (page.php), niezależnie od
 * zapisanej treści (blok koszyka, HTML z Elementora, nieobsługiwany shortcode).
 */
defined( 'ABSPATH' ) || exit;

/**
 * Przesyłki w koszyku z danymi do wyświetlenia.
 *
 * @return array<int, array{no:int, source:string, lead:?array, label:string, slow:bool, items:array}>
 */
function rl_cart_parcels(): array {
	if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
		return array();
	}
	$lines = array();
	foreach ( WC()->cart->get_cart() as $key => $item ) {
		if ( ! empty( $item['data'] ) && $item['data'] instanceof WC_Product ) {
			$lines[ $key ] = array( 'product' => $item['data'], 'qty' => (int) $item['quantity'] );
		}
	}
	$out = array();
	foreach ( rajled_data()->cart_parcels( $lines ) as $i => $parcel ) {
		$lead  = $parcel['lead'];
		$out[] = array(
			'no'     => $i + 1,
			'source' => $parcel['source'],
			'lead'   => $lead,
			'label'  => $lead ? rl_lead_label( $lead ) : __( 'Na zamówienie – termin potwierdzimy', 'rajled' ),
			'slow'   => ! $lead || 'h' !== $lead['unit'],
			'items'  => $parcel['items'],
		);
	}
	return $out;
}

/** Podpis bieżącego podziału na paczki (zmiana koszyka = nowe potwierdzenie). */
function rl_cart_parcels_signature( array $parcels ): string {
	$sig = array_map( fn( $p ) => $p['source'] . ':' . implode( ',', array_map( fn( $i ) => $i['key'] . 'x' . $i['qty'], $p['items'] ) ), $parcels );
	return substr( md5( implode( '|', $sig ) ), 0, 12 );
}

/** Suma „Razem” w koszyku – produkty po rabatach + opłaty, bez dostawy (jak wyświetlane ceny: brutto lub netto). */
function rl_cart_total_without_shipping(): float {
	$cart = WC()->cart;
	$incl = 'incl' === get_option( 'woocommerce_tax_display_cart' );
	$sum  = (float) $cart->get_cart_contents_total() + (float) $cart->get_fee_total();
	if ( $incl ) {
		$sum += (float) $cart->get_cart_contents_tax() + (float) $cart->get_fee_tax();
	}
	return $sum;
}

/** Propozycje do koszyka: produkty „Uzupełnij zestaw” z pozycji koszyka, bez tych już dodanych. */
function rl_cart_suggestions( int $limit = 4 ): array {
	$in_cart = array();
	foreach ( WC()->cart->get_cart() as $item ) {
		$in_cart[] = (int) $item['product_id'];
		$in_cart[] = (int) $item['variation_id'];
	}
	$out = array();
	foreach ( WC()->cart->get_cart() as $item ) {
		$parent = wc_get_product( (int) $item['product_id'] );
		if ( ! $parent ) {
			continue;
		}
		foreach ( rajled_data()->recommendations( $parent, 'bundle', $limit ) as $rec ) {
			$id = (int) $rec['id'];
			if ( isset( $out[ $id ] ) || in_array( $id, $in_cart, true ) ) {
				continue;
			}
			$p = wc_get_product( $id );
			if ( $p && $p->is_visible() && $p->is_in_stock() ) {
				$out[ $id ] = $p;
			}
			if ( count( $out ) >= $limit ) {
				break 2;
			}
		}
	}
	return array_values( $out );
}

/* Domyślne „pod koszykiem” WooCommerce (cross-sell + podsumowanie) zastępuje nasz szablon. */
add_action( 'wp', function () {
	if ( function_exists( 'is_cart' ) && is_cart() ) {
		remove_action( 'woocommerce_cart_is_empty', 'wc_empty_cart_message', 10 );
		remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );
		remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cart_totals', 10 );
	}
} );

/*
 * „Przejdź do dostawy i płatności” z potwierdzeniem podziału (?rl_podzial=<podpis>): zapis w sesji.
 * Etap zamówienia sprawdzi, czy podpis zgadza się z aktualnym koszykiem.
 */
add_action( 'template_redirect', function () {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || ! isset( $_GET['rl_podzial'] ) || ! WC()->session ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$sig = sanitize_key( wp_unslash( $_GET['rl_podzial'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( rl_cart_parcels_signature( rl_cart_parcels() ) === $sig ) {
		WC()->session->set( 'rl_split_ok', $sig );
	}
	wp_safe_redirect( remove_query_arg( 'rl_podzial' ) );
	exit;
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
		return;
	}
	wp_enqueue_style( 'rajled-cart', RAJLED_URI . '/assets/css/cart.css', array( 'rajled-components' ), rl_asset_ver( 'assets/css/cart.css' ) );
	wp_enqueue_script( 'rajled-cart', RAJLED_URI . '/assets/js/cart.js', array(), rl_asset_ver( 'assets/js/cart.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_dequeue_style( 'woocommerce-layout' );
	wp_dequeue_style( 'woocommerce-smallscreen' );
	// Skrypt koszyka WooCommerce (jQuery, AJAX) podmienia HTML pod swój układ – aktualizacja przez zwykły formularz.
	wp_dequeue_script( 'wc-cart' );
}, 20 );
