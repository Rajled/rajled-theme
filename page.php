<?php
/**
 * Strona. Koszyk, zamówienie i konto zawsze dostają formularze WooCommerce (bez względu na zapisaną treść:
 * blok koszyka, HTML z Elementora, stary shortcode). Pozostałe strony – tytuł i treść z edytora.
 */
defined( 'ABSPATH' ) || exit;

get_header();

$rl_wc_page = '';
if ( function_exists( 'is_cart' ) ) {
	if ( is_cart() ) {
		$rl_wc_page = '[woocommerce_cart]';
	} elseif ( is_checkout() ) {
		$rl_wc_page = '[woocommerce_checkout]';
	} elseif ( is_account_page() ) {
		$rl_wc_page = '[woocommerce_my_account]';
	}
}
?>
<div class="rl-wrap rl-content<?php echo $rl_wc_page ? ' rl-woo' : ''; ?>">
	<?php
	if ( $rl_wc_page ) {
		echo do_shortcode( $rl_wc_page ); // phpcs:ignore WordPress.Security.EscapeOutput -- formularze WooCommerce
	} else {
		while ( have_posts() ) :
			the_post();
			?>
			<article <?php post_class( 'rl-entry rl-page' ); ?>>
				<h1 class="rl-page__title"><?php the_title(); ?></h1>
				<div class="rl-prose"><?php the_content(); ?></div>
			</article>
			<?php
		endwhile;
	}
	?>
</div>
<?php
get_footer();
