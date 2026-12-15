<?php
/**
 * Opinie klientów – widżet Trusted Shops w slocie home.reviews (włączane polem ACF rl_opinie).
 */
defined( 'ABSPATH' ) || exit;

if ( ! rl_home_field( 'rl_opinie' ) || ! has_action( 'rajled/slot/home.reviews' ) ) {
	return;
}
$rl_ts = (string) rl_option( 'rl_ts_link', '' );
?>
<section class="rl-home__sec" aria-labelledby="rl-reviews-title">
	<div class="rl-home__head">
		<h2 class="rl-home__h2" id="rl-reviews-title"><?php esc_html_e( 'Opinie klientów', 'rajled' ); ?></h2>
		<?php if ( $rl_ts ) : ?>
			<a class="rl-home__more" href="<?php echo esc_url( $rl_ts ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Zobacz opinie', 'rajled' ); ?> <span aria-hidden="true">→</span></a>
		<?php endif; ?>
	</div>
	<?php rajled_slot( 'home.reviews' ); ?>
</section>
