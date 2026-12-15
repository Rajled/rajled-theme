<?php
/**
 * Strona główna: dane sekcji (pola ACF „Strona główna” z wartościami domyślnymi z makiety „HomeSwitch”),
 * listy produktów „Polecamy” (z pamięcią podręczną), zasoby.
 */
defined( 'ABSPATH' ) || exit;

/** Pole ACF strony głównej (strona ustawiona jako „Strona główna” w Ustawieniach → Czytanie). */
function rl_home_field( string $name ) {
	$id = (int) get_option( 'page_on_front' );
	return $id ? rl_field( $name, $id ) : null;
}

/** Hasła pod hero: z ACF, a bez wpisów – 4 domyślne (decyzja 52: Trusted Shops w pasie haseł). */
function rl_home_slogans(): array {
	$rows = (array) rl_home_field( 'rl_hasla' );
	$rows = array_values( array_filter( $rows, fn( $r ) => ! empty( $r['tytul'] ) ) );
	if ( $rows ) {
		return $rows;
	}
	$threshold = rajled_data()->free_shipping_threshold();
	return array(
		array( 'ikona' => 'wysylka', 'tytul' => __( 'Wysyłka z Polski w 48 h', 'rajled' ), 'podpis' => __( 'termin przy każdym produkcie', 'rajled' ), 'link' => '', 'logo' => 0 ),
		array( 'ikona' => 'doradztwo', 'tytul' => __( 'Doradztwo projektowe', 'rajled' ), 'podpis' => __( 'dla domu i inwestycji', 'rajled' ), 'link' => (string) rl_option( 'rl_link_dobor', '' ), 'logo' => 0 ),
		/* translators: %s: kwota */
		array( 'ikona' => 'dostawa', 'tytul' => sprintf( __( 'Darmowa dostawa od %s', 'rajled' ), rl_money_short( (float) $threshold ) ), 'podpis' => __( 'wszystkie paczki gratis', 'rajled' ), 'link' => '', 'logo' => 0 ),
		array( 'ikona' => 'ochrona', 'tytul' => __( 'Ochrona kupujących', 'rajled' ), 'podpis' => __( 'towar albo zwrot pieniędzy – Trusted Shops', 'rajled' ), 'link' => (string) rl_option( 'rl_ts_link', '' ), 'logo' => (int) rl_option( 'rl_ts_logo', 0 ) ),
	);
}

/**
 * Produkty „Polecamy” (zakładki). Ręczny wybór z ACF ma pierwszeństwo, inaczej: najczęściej kupowane,
 * najnowsze, w promocji. Wynik (ID) w pamięci podręcznej na godzinę.
 *
 * @return array<string, array{label:string, ids:int[]}>
 */
function rl_home_product_tabs(): array {
	$tabs = array(
		'bestsellery' => __( 'Bestsellery', 'rajled' ),
		'nowosci'     => __( 'Nowości', 'rajled' ),
		'promocje'    => __( 'Promocje', 'rajled' ),
	);
	$out = array();
	foreach ( $tabs as $key => $label ) {
		$ids = array_map( 'intval', (array) rl_home_field( 'rl_' . $key ) );
		if ( ! $ids ) {
			$cache = 'rl_home_' . $key;
			$ids   = get_transient( $cache );
			if ( false === $ids ) {
				$args = array( 'limit' => 8, 'status' => 'publish', 'visibility' => 'visible', 'stock_status' => 'instock', 'return' => 'ids' );
				if ( 'bestsellery' === $key ) {
					$args['orderby'] = 'popularity';
				} elseif ( 'nowosci' === $key ) {
					$args['orderby'] = 'date';
					$args['order']   = 'DESC';
				} else {
					$sale            = wc_get_product_ids_on_sale();
					$args['include'] = $sale ? array_slice( $sale, 0, 200 ) : array( 0 );
					$args['orderby'] = 'date';
					$args['order']   = 'DESC';
				}
				$ids = wc_get_products( $args );
				set_transient( $cache, $ids, HOUR_IN_SECONDS );
			}
		}
		if ( $ids ) {
			$out[ $key ] = array( 'label' => $label, 'ids' => array_slice( array_map( 'intval', $ids ), 0, 8 ) );
		}
	}
	return $out;
}

/** Zdjęcie kategorii bez obrazka: zdjęcie najczęściej kupowanego produktu z tej kategorii (pamięć: 1 dzień). */
function rl_category_fallback_image( WP_Term $term ): int {
	$key = 'rl_cat_img_' . $term->term_id;
	$img = get_transient( $key );
	if ( false === $img ) {
		$ids = wc_get_products( array( 'category' => array( $term->slug ), 'limit' => 1, 'orderby' => 'popularity', 'status' => 'publish', 'visibility' => 'visible', 'return' => 'ids' ) );
		$img = $ids ? (int) get_post_thumbnail_id( (int) $ids[0] ) : 0;
		set_transient( $key, $img, DAY_IN_SECONDS );
	}
	return (int) $img;
}

/** Kwota bez groszy, gdy są zerowe („500 zł”, a nie „500,00 zł”) – do haseł i nagłówków. */
function rl_money_short( float $amount ): string {
	return ( floor( $amount ) === $amount ) ? number_format( $amount, 0, ',', ' ' ) . ' zł' : rl_money( $amount );
}

/* Zmiana produktów / zamówienia – świeże listy na stronie głównej. */
foreach ( array( 'woocommerce_update_product', 'woocommerce_order_status_completed' ) as $rl_hook ) {
	add_action( $rl_hook, function () {
		foreach ( array( 'bestsellery', 'nowosci', 'promocje' ) as $key ) {
			delete_transient( 'rl_home_' . $key );
		}
	} );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_front_page() ) {
		return;
	}
	wp_enqueue_style( 'rajled-home', RAJLED_URI . '/assets/css/home.css', array( 'rajled-components' ), rl_asset_ver( 'assets/css/home.css' ) );
	wp_enqueue_script( 'rajled-home', RAJLED_URI . '/assets/js/home.js', array(), rl_asset_ver( 'assets/js/home.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
}, 20 );

/* Zdjęcie hero – wcześniejsze pobranie (LCP). */
add_action( 'wp_head', function () {
	if ( ! is_front_page() ) {
		return;
	}
	$img = (int) rl_home_field( 'rl_hero_obraz' );
	if ( $img ) {
		$src = wp_get_attachment_image_src( $img, 'rl-hero' );
		if ( $src ) {
			printf( '<link rel="preload" as="image" href="%s" fetchpriority="high">' . "\n", esc_url( $src[0] ) );
		}
	}
}, 3 );
