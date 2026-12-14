<?php
/**
 * ACF PRO: definicje pól w katalogu motywu (acf-json) + strona „Rajled – ustawienia”.
 * Grupy pól: zob. acf-json/ i dokument projektu „pola-acf-v1”.
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'acf/settings/save_json', fn() => RAJLED_DIR . '/acf-json' );
add_filter( 'acf/settings/load_json', function ( array $paths ) {
	$paths[] = RAJLED_DIR . '/acf-json';
	return $paths;
} );

add_action( 'acf/init', function () {
	if ( ! function_exists( 'acf_add_options_page' ) ) {
		return;
	}
	acf_add_options_page( array(
		'page_title' => __( 'Ustawienia motywu Rajled', 'rajled' ),
		'menu_title' => __( 'Rajled – ustawienia', 'rajled' ),
		'menu_slug'  => 'rajled-ustawienia',
		'capability' => 'manage_options',
		'icon_url'   => 'dashicons-lightbulb',
		'position'   => 59,
		'redirect'   => false,
	) );
} );

add_action( 'admin_notices', function () {
	if ( ! function_exists( 'get_field' ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Motyw Rajled wymaga wtyczki ACF PRO.', 'rajled' ) . '</p></div>';
	}
} );
