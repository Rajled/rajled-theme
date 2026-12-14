<?php
/**
 * Style i skrypty motywu. Wersja pliku = czas modyfikacji (odświeżanie cache po wdrożeniu).
 */
defined( 'ABSPATH' ) || exit;

function rl_asset_ver( string $rel ): string {
	$path = RAJLED_DIR . '/' . $rel;
	return is_readable( $path ) ? (string) filemtime( $path ) : RAJLED_VERSION;
}

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'rajled-tokens', RAJLED_URI . '/assets/css/tokens.css', array(), rl_asset_ver( 'assets/css/tokens.css' ) );
	wp_enqueue_style( 'rajled-base', RAJLED_URI . '/assets/css/base.css', array( 'rajled-tokens' ), rl_asset_ver( 'assets/css/base.css' ) );
	wp_enqueue_style( 'rajled-header', RAJLED_URI . '/assets/css/header.css', array( 'rajled-base' ), rl_asset_ver( 'assets/css/header.css' ) );

	wp_enqueue_script( 'rajled-theme', RAJLED_URI . '/assets/js/theme.js', array(), rl_asset_ver( 'assets/js/theme.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
} );
