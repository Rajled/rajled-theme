<?php
/**
 * Strony informacyjne (dostawa, płatności, zwroty, regulamin, kontakt…): menu działu z menu stopki,
 * porządki w treści z Elementora przy wyświetlaniu (bez zmian w bazie): jeden H1, bez stylów inline, tabele przewijane.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Menu działu: pozycje menu stopki (Zakupy, Pomoc, Firma), jeśli bieżąca strona jest w którymś z nich.
 *
 * @return array<int,array{title:string,items:array<int,array{url:string,title:string,current:bool}>}>
 */
function rl_info_nav( int $page_id ): array {
	$titles    = array( 'footer-1' => __( 'Zakupy', 'rajled' ), 'footer-2' => __( 'Pomoc', 'rajled' ), 'footer-3' => __( 'Firma', 'rajled' ) );
	$locations = get_nav_menu_locations();
	$groups    = array();
	$found     = false;
	foreach ( $titles as $loc => $title ) {
		if ( empty( $locations[ $loc ] ) ) {
			continue;
		}
		$items = array();
		foreach ( (array) wp_get_nav_menu_items( $locations[ $loc ] ) as $item ) {
			if ( (int) $item->menu_item_parent ) {
				continue;
			}
			$current = 'page' === $item->object && (int) $item->object_id === $page_id;
			$found   = $found || $current;
			$items[] = array( 'url' => (string) $item->url, 'title' => (string) $item->title, 'current' => $current );
		}
		if ( $items ) {
			$groups[] = array( 'title' => $title, 'items' => $items );
		}
	}
	return $found ? $groups : array();
}

/** Czy strona jest zwykłą stroną treści (nie koszyk, zamówienie, konto, strona główna, poradnik). */
function rl_is_content_page(): bool {
	if ( ! is_page() || is_front_page() || is_home() ) {
		return false;
	}
	return ! ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) );
}

/* Treść stron z Elementora: H1 → H2 (H1 to tytuł strony), bez style="", bez pustych akapitów, tabele w przewijanym kontenerze. */
add_filter( 'the_content', function ( $html ) {
	if ( ! rl_is_content_page() || ! in_the_loop() || ! is_main_query() ) {
		return $html;
	}
	$html = preg_replace( '#<h1(\b[^>]*)>(.*?)</h1>#is', '<h2$1>$2</h2>', (string) $html );
	// Pierwszy nagłówek identyczny z tytułem strony (dawny H1 Elementora) – usunięty, żeby się nie powtarzał.
	$title = mb_strtolower( trim( wp_strip_all_tags( get_the_title() ) ) );
	$html  = preg_replace_callback(
		'#^(\s*(?:<(?:section|header|div)\b[^>]*>\s*)*)<h2\b[^>]*>(.*?)</h2>#is',
		fn( $m ) => mb_strtolower( trim( wp_strip_all_tags( $m[2] ) ) ) === $title ? $m[1] : $m[0],
		(string) $html,
		1
	);
	$html = preg_replace( '#\sstyle=("|\')[^"\']*\1#i', '', (string) $html );
	$html = preg_replace( '#<p>(?:\s|&nbsp;|<br\s*/?>)*</p>#i', '', (string) $html );
	$html = preg_replace( '#(<table\b.*?</table>)#is', '<div class="rl-table" tabindex="0" role="region" aria-label="' . esc_attr__( 'Tabela (przewijana w poziomie)', 'rajled' ) . '">$1</div>', (string) $html );
	return function_exists( 'rl_no_orphans' ) ? rl_no_orphans( (string) $html ) : (string) $html;
}, 20 );

add_action( 'wp_enqueue_scripts', function () {
	if ( rl_is_content_page() ) {
		wp_enqueue_style( 'rajled-pages', RAJLED_URI . '/assets/css/pages.css', array( 'rajled-components' ), rl_asset_ver( 'assets/css/pages.css' ) );
	}
}, 20 );

/* Strona „Promocje” (dawna strona Elementora) → kategoria PROMOCJE w sklepie (301). Mapa w filtrze: slug strony → ID kategorii. */
add_action( 'template_redirect', function () {
	if ( ! is_page() ) {
		return;
	}
	$map  = (array) apply_filters( 'rajled/pages/redirect_to_category', array( 'promocje' => 26932 ) );
	$slug = (string) get_post_field( 'post_name', get_queried_object_id() );
	if ( isset( $map[ $slug ] ) ) {
		$link = get_term_link( (int) $map[ $slug ], 'product_cat' );
		if ( ! is_wp_error( $link ) ) {
			wp_safe_redirect( $link, 301 );
			exit;
		}
	}
	// Stare strony zastąpione przez widoki motywu (np. dawny układ zamówienia z Elementora).
	$urls = (array) apply_filters( 'rajled/pages/redirect_to_url', array(
		'twoje-zamowienie' => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '',
	) );
	if ( ! empty( $urls[ $slug ] ) ) {
		wp_safe_redirect( $urls[ $slug ], 301 );
		exit;
	}
} );
