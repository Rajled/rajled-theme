<?php
/**
 * Logo: wbudowane warianty SVG (A – żarówka, B – neon, C – znak R) albo logo wgrane w ustawieniach.
 * Wariant wybiera się w „Rajled – ustawienia” (pole rl_logo_wariant). SVG w parts/logo/, pliki samodzielne
 * i ikony strony w assets/img/logo/ (generator: tools/logo/build.py).
 */
defined( 'ABSPATH' ) || exit;

/** Wybrany wariant logo: 'a', 'b', 'c' albo '' (logo wgrane jako obraz). */
function rl_logo_variant(): string {
	$v = strtolower( (string) rl_option( 'rl_logo_wariant', '' ) );
	return in_array( $v, array( 'a', 'b', 'c' ), true ) ? $v : '';
}

/** Adres pliku logo wariantu (do schema.org, e-maili): $bg = 'jasne-tlo' | 'ciemne-tlo'. */
function rl_logo_file_url( string $bg = 'jasne-tlo' ): string {
	$v = rl_logo_variant();
	return $v ? RAJLED_URI . '/assets/img/logo/rajled-' . $v . '-' . $bg . '.svg' : '';
}

/* Ikona strony (favicon) wariantu – SVG zamiast ikon PNG z ustawień WordPressa (ikona Apple zostaje). */
add_filter( 'site_icon_meta_tags', function ( array $tags ): array {
	$v = rl_logo_variant();
	if ( ! $v ) {
		return $tags;
	}
	$tags = array_values( array_filter( $tags, fn( $t ) => false !== strpos( $t, 'apple-touch-icon' ) || false !== strpos( $t, 'msapplication' ) ) );
	array_unshift( $tags, sprintf( '<link rel="icon" href="%s" type="image/svg+xml" />', esc_url( RAJLED_URI . '/assets/img/logo/ikona-' . $v . '.svg' ) ) );
	return $tags;
} );

/* Brak ikony w ustawieniach WordPressa – wtedy filtr wyżej się nie wykona; dodajemy ikonę sami. */
add_action( 'wp_head', function () {
	$v = rl_logo_variant();
	if ( $v && ! has_site_icon() ) {
		printf( '<link rel="icon" href="%s" type="image/svg+xml" />' . "\n", esc_url( RAJLED_URI . '/assets/img/logo/ikona-' . $v . '.svg' ) );
	}
}, 99 );
