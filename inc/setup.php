<?php
/**
 * Podstawowa konfiguracja motywu: wsparcie funkcji, menu, rozmiary obrazków, typ treści „Eksperci”.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'rajled', RAJLED_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'custom-logo', array( 'height' => 64, 'width' => 240, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'responsive-embeds' );

	register_nav_menus( array(
		'primary'  => __( 'Kategorie (pasek pod nagłówkiem)', 'rajled' ),
		'utility'  => __( 'Linki w nagłówku (np. Dla firm, Poradniki)', 'rajled' ),
		'footer-1' => __( 'Stopka – Zakupy', 'rajled' ),
		'footer-2' => __( 'Stopka – Pomoc', 'rajled' ),
		'footer-3' => __( 'Stopka – Firma', 'rajled' ),
	) );

	// Rozmiary obrazków motywu (zastępują „Disable Generate Thumbnails”).
	add_image_size( 'rl-card', 600, 600, false );      // kafelek produktu / wpisu
	add_image_size( 'rl-gallery', 1200, 1200, false ); // galeria karty produktu
	add_image_size( 'rl-hero', 2400, 1200, true );     // hero strony głównej
	add_image_size( 'rl-cover', 1600, 686, true );     // okładka wpisu (21:9)
} );

/* Typ treści „Eksperci” – autorzy poradników (schema Person). */
add_action( 'init', function () {
	register_post_type( 'ekspert', array(
		'labels'       => array(
			'name'          => __( 'Eksperci', 'rajled' ),
			'singular_name' => __( 'Ekspert', 'rajled' ),
			'add_new_item'  => __( 'Dodaj eksperta', 'rajled' ),
			'edit_item'     => __( 'Edytuj eksperta', 'rajled' ),
		),
		'public'       => true,
		'has_archive'  => false,
		'rewrite'      => array( 'slug' => 'eksperci' ),
		'menu_icon'    => 'dashicons-id',
		'supports'     => array( 'title', 'editor', 'thumbnail' ),
		'show_in_rest' => false,
	) );
} );

/* Mniej zbędnych elementów w <head>. */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );
