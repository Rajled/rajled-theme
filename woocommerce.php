<?php
/**
 * Opakowanie stron WooCommerce (sklep, kategorie, produkt) w nagłówek i stopkę motywu.
 * Dedykowane szablony karty i listy (katalog woocommerce/) dochodzą w kolejnych etapach.
 */
defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="rl-wrap rl-content rl-woo">
	<?php woocommerce_content(); ?>
</div>
<?php
get_footer();
