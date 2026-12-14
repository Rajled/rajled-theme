<?php
/**
 * Listy produktów (sklep, kategorie, atrybuty np. „Zastosowanie”, tagi, marki, wyszukiwanie):
 * kontekst widoku, liczba produktów na stronę, filtr „Wysyłka w 48 h”, slot filtrów (Adwebs), FAQ w JSON-LD, zasoby.
 */
defined( 'ABSPATH' ) || exit;

/** Czy bieżąca strona to lista produktów obsługiwana przez parts/archive/archive.php. */
function rl_is_product_list(): bool {
	return function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) );
}

/**
 * Dane nagłówka i treści widoku.
 *
 * @return array{type:string, term:?WP_Term, title:string, intro:string, content:string, faq:array, chips:array}
 */
function rl_archive_context(): array {
	$term = is_product_taxonomy() ? get_queried_object() : null;
	$term = $term instanceof WP_Term ? $term : null;
	$ctx  = array(
		'type'    => 'shop',
		'term'    => $term,
		'title'   => (string) woocommerce_page_title( false ),
		'intro'   => '',
		'content' => '',
		'faq'     => array(),
		'chips'   => array(),
	);

	if ( is_search() ) {
		$ctx['type'] = 'search';
		/* translators: %s: szukana fraza */
		$ctx['title'] = sprintf( __( 'Wyniki wyszukiwania: „%s”', 'rajled' ), get_search_query() );
		return $ctx;
	}
	if ( ! $term ) {
		return $ctx;
	}

	$ctx['type']  = 'product_cat' === $term->taxonomy ? 'category' : ( str_starts_with( $term->taxonomy, 'pa_' ) ? 'attribute' : 'term' );
	$acf_id       = $term->taxonomy . '_' . $term->term_id;
	$ctx['title'] = (string) ( rl_field( 'rl_h1', $acf_id ) ?: $term->name );
	$ctx['intro'] = trim( (string) rl_field( 'rl_wstep', $acf_id ) );

	/* Treść SEO i FAQ tylko na pierwszej stronie listy. */
	if ( ! is_paged() ) {
		$ctx['content'] = (string) ( rl_field( 'rl_tresc', $acf_id ) ?: term_description( $term ) );
		foreach ( (array) rl_field( 'rl_faq', $acf_id ) as $row ) {
			if ( ! empty( $row['pytanie'] ) && ! empty( $row['odpowiedz'] ) ) {
				$ctx['faq'][] = array( 'q' => (string) $row['pytanie'], 'a' => (string) $row['odpowiedz'] );
			}
		}
	}

	/* Przyciski u góry: podkategorie, a gdy ich brak – kategorie z tego samego poziomu. */
	if ( 'category' === $ctx['type'] ) {
		$kids = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $term->term_id, 'hide_empty' => true ) );
		if ( ! $kids && $term->parent ) {
			$kids = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $term->parent, 'hide_empty' => true ) );
		}
		foreach ( is_wp_error( $kids ) ? array() : $kids as $kid ) {
			$link = get_term_link( $kid );
			if ( ! is_wp_error( $link ) ) {
				$ctx['chips'][] = array( 'label' => $kid->name, 'url' => $link, 'current' => $kid->term_id === $term->term_id );
			}
		}
	}
	return $ctx;
}

/** Liczba aktywnych filtrów (parametry Adwebs pf / pf_range i „Wysyłka w 48 h”). */
function rl_active_filters_count(): int {
	$n = 0;
	foreach ( (array) ( $_GET['pf'] ?? array() ) as $values ) { // phpcs:ignore WordPress.Security.NonceVerification
		$n += count( array_filter( (array) $values ) );
	}
	foreach ( (array) ( $_GET['pf_range'] ?? array() ) as $range ) { // phpcs:ignore WordPress.Security.NonceVerification
		$n += array_filter( (array) $range, 'strlen' ) ? 1 : 0;
	}
	return $n + ( rl_fast_only() ? 1 : 0 );
}

/** Adres bieżącej listy bez filtrów. */
function rl_clear_filters_url(): string {
	return remove_query_arg( array( 'pf', 'pf_range', 'szybka', 'paged', 'product-page' ) );
}

function rl_fast_only(): bool {
	return isset( $_GET['szybka'] ) && '1' === $_GET['szybka']; // phpcs:ignore WordPress.Security.NonceVerification
}

/* 24 produkty na stronę (siatka 4 × 6 na komputerze, 2 × 12 na telefonie). */
add_filter( 'loop_shop_per_page', fn() => 24, 20 );

/* Filtr „Wysyłka w 48 h”: tylko produkty z zapasem w szybkich magazynach. */
add_action( 'woocommerce_product_query', function ( WP_Query $q ) {
	if ( ! rl_fast_only() ) {
		return;
	}
	$fast = rajled_data()->fast_shipping_meta_query();
	if ( $fast ) {
		$meta   = (array) $q->get( 'meta_query' );
		$meta[] = $fast;
		$q->set( 'meta_query', $meta );
	}
} );

/*
 * Slot filtrów: domyślnie wtyczka Adwebs Product Filter (tryb URL – działa bez JS).
 * Zestaw filtrów wybiera filtr 'rajled/archive/filter_set' (inc/config.php): ID zestawu dla bieżącego widoku.
 */
add_action( 'rajled/slot/archive.filters', function () {
	if ( ! shortcode_exists( 'adwebs_product_filter' ) ) {
		return;
	}
	$set = (int) apply_filters( 'rajled/archive/filter_set', 0, get_queried_object() );
	if ( $set > 0 ) {
		echo do_shortcode( '[adwebs_product_filter set="' . $set . '" mode="url"]' ); // phpcs:ignore WordPress.Security.EscapeOutput
	} elseif ( current_user_can( 'manage_woocommerce' ) ) {
		echo '<p class="rl-filters__note">' . esc_html__( 'Brak przypisanego zestawu filtrów dla tego widoku (inc/config.php).', 'rajled' ) . '</p>';
	}
} );

/* FAQPage z pytań kategorii / zastosowania (tylko te widoczne na stronie). */
add_action( 'wp_head', function () {
	if ( ! rl_is_product_list() || is_paged() ) {
		return;
	}
	$faq = rl_archive_context()['faq'];
	if ( ! $faq ) {
		return;
	}
	$data = array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => array_map( fn( $f ) => array(
			'@type'          => 'Question',
			'name'           => wp_strip_all_tags( $f['q'] ),
			'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $f['a'] ) ),
		), $faq ),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}, 30 );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! rl_is_product_list() ) {
		return;
	}
	wp_enqueue_style( 'rajled-archive', RAJLED_URI . '/assets/css/archive.css', array( 'rajled-components' ), rl_asset_ver( 'assets/css/archive.css' ) );
	wp_enqueue_script( 'rajled-archive', RAJLED_URI . '/assets/js/archive.js', array(), rl_asset_ver( 'assets/js/archive.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_dequeue_style( 'woocommerce-layout' );
	wp_dequeue_style( 'woocommerce-smallscreen' );
}, 20 );
