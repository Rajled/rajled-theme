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
			$rl_nav = rl_info_nav( (int) get_the_ID() );
			$rl_app = (bool) preg_match( '/' . get_shortcode_regex() . '/s', (string) get_post_field( 'post_content', get_the_ID() ) ); // moduł (np. konfigurator) – pełna szerokość
			?>
			<nav class="rl-crumbs" aria-label="<?php esc_attr_e( 'Okruszki', 'rajled' ); ?>">
				<ol>
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Strona główna', 'rajled' ); ?></a></li>
					<?php foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $rl_anc ) : ?>
						<li><a href="<?php echo esc_url( (string) get_permalink( $rl_anc ) ); ?>"><?php echo esc_html( get_the_title( $rl_anc ) ); ?></a></li>
					<?php endforeach; ?>
					<li aria-current="page"><?php the_title(); ?></li>
				</ol>
			</nav>
			<div class="rl-info<?php echo $rl_nav ? ' has-nav' : ''; ?>">
				<article <?php post_class( 'rl-entry rl-page' ); ?>>
					<h1 class="rl-page__title"><?php the_title(); ?></h1>
					<?php if ( $rl_nav ) : ?>
						<details class="rl-info__nav rl-info__nav--inline">
							<summary><?php esc_html_e( 'Inne strony w tym dziale', 'rajled' ); ?></summary>
							<?php rl_part( 'info-nav', array( 'groups' => $rl_nav ) ); ?>
						</details>
					<?php endif; ?>
					<div class="rl-prose rl-page__body<?php echo $rl_app ? ' is-app' : ''; ?>"><?php the_content(); ?></div>
					<?php
					$rl_mod = get_the_modified_date( 'j F Y' );
					if ( $rl_mod ) :
						?>
						<p class="rl-page__updated">
							<?php
							/* translators: %s: data */
							echo esc_html( sprintf( __( 'Ostatnia aktualizacja: %s', 'rajled' ), $rl_mod ) );
							?>
						</p>
					<?php endif; ?>
				</article>
				<?php if ( $rl_nav ) : ?>
					<aside class="rl-info__nav rl-info__nav--side" aria-label="<?php esc_attr_e( 'Informacje dla klientów', 'rajled' ); ?>">
						<?php rl_part( 'info-nav', array( 'groups' => $rl_nav ) ); ?>
					</aside>
				<?php endif; ?>
			</div>
			<?php
		endwhile;
	}
	?>
</div>
<?php
get_footer();
