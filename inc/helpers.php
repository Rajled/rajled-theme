<?php
/**
 * Drobne funkcje pomocnicze używane w całym motywie.
 */
defined( 'ABSPATH' ) || exit;

/** Pole ACF wpisu/termu – bezpiecznie także bez ACF (zwraca null). */
function rl_field( string $name, $post_id = false ) {
	return function_exists( 'get_field' ) ? get_field( $name, $post_id ) : null;
}

/** Pole ze strony „Rajled – ustawienia”. */
function rl_option( string $name, $default = null ) {
	$value = function_exists( 'get_field' ) ? get_field( $name, 'option' ) : null;
	return ( null === $value || '' === $value || false === $value ) ? $default : $value;
}

/** Kwota w formacie polskim: 1 234,50 zł. */
function rl_money( float $amount ): string {
	return number_format( $amount, 2, ',', ' ' ) . ' zł';
}

/** Część szablonu z przekazaniem zmiennych ($args dostępne w pliku). */
function rl_part( string $slug, array $args = array() ): void {
	get_template_part( 'parts/' . $slug, null, $args );
}

/** Ikona SVG (stroke, kolor z currentColor). Ikony w parts/icons/<nazwa>.svg. */
function rl_icon( string $name, int $size = 20 ): string {
	$file = RAJLED_DIR . '/parts/icons/' . sanitize_file_name( $name ) . '.svg';
	if ( ! is_readable( $file ) ) {
		return '';
	}
	$svg = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	return str_replace( '<svg ', '<svg width="' . $size . '" height="' . $size . '" aria-hidden="true" focusable="false" ', $svg );
}
