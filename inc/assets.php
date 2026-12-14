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
	wp_enqueue_style( 'rajled-fonts', RAJLED_URI . '/assets/css/fonts.css', array(), rl_asset_ver( 'assets/css/fonts.css' ) );
	wp_enqueue_style( 'rajled-tokens', RAJLED_URI . '/assets/css/tokens.css', array( 'rajled-fonts' ), rl_asset_ver( 'assets/css/tokens.css' ) );
	wp_enqueue_style( 'rajled-base', RAJLED_URI . '/assets/css/base.css', array( 'rajled-tokens' ), rl_asset_ver( 'assets/css/base.css' ) );
	wp_enqueue_style( 'rajled-components', RAJLED_URI . '/assets/css/components.css', array( 'rajled-base' ), rl_asset_ver( 'assets/css/components.css' ) );
	wp_enqueue_style( 'rajled-header', RAJLED_URI . '/assets/css/header.css', array( 'rajled-base' ), rl_asset_ver( 'assets/css/header.css' ) );

	wp_enqueue_script( 'rajled-theme', RAJLED_URI . '/assets/js/theme.js', array(), rl_asset_ver( 'assets/js/theme.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	// Adres endpointu WooCommerce do dodawania do koszyka (przycisk „+” na kafelkach, bez jQuery).
	if ( class_exists( 'WC_AJAX' ) ) {
		wp_add_inline_script( 'rajled-theme', 'window.rlTheme=' . wp_json_encode( array( 'wcAjax' => WC_AJAX::get_endpoint( '%%endpoint%%' ), 'cartUrl' => wc_get_cart_url() ) ) . ';', 'before' );
	}
} );

/* Wcześniejsze pobranie głównego pliku fontu. */
add_action( 'wp_head', function () {
	printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( RAJLED_URI . '/assets/fonts/inter-latin.woff2' ) );
}, 2 );
