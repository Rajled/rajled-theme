<?php
/**
 * Sloty: nazwane miejsca w szablonach, które wypełniają moduły (ZARZĄDZANIE, SPRZEDAŻ, MARKETING).
 *
 *   W szablonie:   rajled_slot( 'product.availability', array( 'product' => $product ) );
 *   W treści:      [rajled_slot name="product.availability"]
 *   Moduł:         add_action( 'rajled/slot/product.availability', 'moja_funkcja', 10, 1 );
 *                  remove_action( 'rajled/slot/product.availability', 'rl_slot_product_availability', 10 ); // zastąpienie domyślnego
 *
 * Każdy slot ma domyślny renderer motywu (inc/slots/defaults.php), więc strona działa bez modułów.
 */
defined( 'ABSPATH' ) || exit;

function rajled_slot( string $name, array $args = array() ): void {
	$hook = 'rajled/slot/' . $name;
	if ( ! has_action( $hook ) ) {
		return;
	}
	echo '<div class="rl-slot" data-slot="' . esc_attr( $name ) . '">';
	do_action( $hook, $args );
	echo '</div>';
}

add_shortcode( 'rajled_slot', function ( $atts ) {
	$atts = shortcode_atts( array( 'name' => '' ), (array) $atts, 'rajled_slot' );
	if ( '' === $atts['name'] ) {
		return '';
	}
	$args = array();
	if ( is_singular( 'product' ) && function_exists( 'wc_get_product' ) ) {
		$args['product'] = wc_get_product( get_the_ID() );
	}
	ob_start();
	rajled_slot( sanitize_text_field( $atts['name'] ), $args );
	return (string) ob_get_clean();
} );
