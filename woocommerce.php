<?php
/**
 * Opakowanie stron WooCommerce w nagłówek i stopkę motywu.
 * Produkt: woocommerce/content-single-product.php. Listy (sklep, kategorie, atrybuty, wyszukiwanie): parts/archive/archive.php.
 */
defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="rl-wrap rl-content rl-woo">
	<?php
	if ( is_singular( 'product' ) ) {
		woocommerce_content();
	} else {
		rl_part( 'archive/archive' );
	}
	?>
</div>
<?php
get_footer();
