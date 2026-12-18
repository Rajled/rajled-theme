<?php
/**
 * Motyw Rajled – ładowanie modułów motywu.
 *
 * Zasady:
 *  - szablony NIE czytają meta pól ani wtyczek bezpośrednio – tylko przez rajled_data() (DataProvider),
 *  - fragmenty stron wymienne przez moduły to sloty: rajled_slot( 'product.availability', $args ),
 *  - nazwy pól ACF mają prefiks rl_.
 */
defined( 'ABSPATH' ) || exit;

define( 'RAJLED_VERSION', '0.1.0' );
define( 'RAJLED_DIR', get_template_directory() );
define( 'RAJLED_URI', get_template_directory_uri() );

$rajled_includes = array(
	'inc/helpers.php',
	'inc/logo.php',
	'inc/setup.php',
	'inc/editor.php',
	'inc/acf.php',
	'inc/assets.php',
	'inc/theme-mode.php',
	'inc/data/interface-provider.php',
	'inc/data/class-provider-legacy.php',
	'inc/data/registry.php',
	'inc/slots/slots.php',
	'inc/slots/defaults.php',
	'inc/woocommerce.php',
	'inc/product.php',
	'inc/archive.php',
	'inc/cart.php',
	'inc/checkout.php',
	'inc/home.php',
	'inc/account.php',
	'inc/blog.php',
	'inc/pages.php',
	'inc/config.php',
	'inc/cli.php',
);

foreach ( $rajled_includes as $rajled_file ) {
	require_once RAJLED_DIR . '/' . $rajled_file;
}
unset( $rajled_includes, $rajled_file );
