<?php
/**
 * Edytor klasyczny (TinyMCE) zamiast Gutenberga – bez dodatkowej wtyczki.
 * Pasek ograniczony do elementów, które mają wygląd w szablonach: akapit, H2 (sekcja + spis treści), H3, listy, cytat, link.
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'use_block_editor_for_post', '__return_false' );
add_filter( 'use_block_editor_for_post_type', '__return_false' );
add_filter( 'use_widgets_block_editor', '__return_false' );

add_filter( 'tiny_mce_before_init', function ( array $init ) {
	$init['block_formats'] = 'Akapit=p;Nagłówek sekcji (H2)=h2;Podtytuł (H3)=h3';
	$init['toolbar1']      = 'formatselect,bold,italic,bullist,numlist,blockquote,link,unlink,removeformat,undo,redo,fullscreen';
	$init['toolbar2']      = '';
	// Wklejanie z Worda/stron www bez obcych stylów i klas.
	$init['paste_remove_styles']           = true;
	$init['paste_remove_styles_if_webkit'] = true;
	$init['paste_strip_class_attributes']  = 'all';
	// Identyfikatory nagłówków (kotwice spisu treści) zostają przy zapisie.
	$init['extended_valid_elements'] = ( isset( $init['extended_valid_elements'] ) ? $init['extended_valid_elements'] . ',' : '' ) . 'h2[id],h3[id]';
	return $init;
} );

/* Bez stylów bloków Gutenberga na froncie. */
add_action( 'wp_enqueue_scripts', function () {
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'wp-block-library-theme' );
	wp_dequeue_style( 'global-styles' );
	wp_dequeue_style( 'classic-theme-styles' );
}, 100 );
