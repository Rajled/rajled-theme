<?php
/**
 * Poradniki – wybrane w ACF albo 4 najnowsze wpisy.
 */
defined( 'ABSPATH' ) || exit;

$rl_ids   = array_map( 'intval', (array) rl_home_field( 'rl_poradniki' ) );
$rl_posts = get_posts( $rl_ids ? array( 'post__in' => $rl_ids, 'orderby' => 'post__in', 'numberposts' => 4 ) : array( 'numberposts' => 4 ) );
if ( ! $rl_posts ) {
	return;
}
$rl_all = get_permalink( (int) get_option( 'page_for_posts' ) ) ?: home_url( '/poradnik/' );
?>
<section class="rl-home__sec" aria-labelledby="rl-guides-title">
	<div class="rl-home__head">
		<h2 class="rl-home__h2" id="rl-guides-title"><?php esc_html_e( 'Poradniki', 'rajled' ); ?></h2>
		<a class="rl-home__more" href="<?php echo esc_url( $rl_all ); ?>"><?php esc_html_e( 'Wszystkie poradniki', 'rajled' ); ?> <span aria-hidden="true">→</span></a>
	</div>
	<ul class="rl-guides">
		<?php foreach ( $rl_posts as $rl_post ) : ?>
			<?php $rl_cat = get_the_category( $rl_post->ID ); ?>
			<li>
				<a class="rl-guide" href="<?php echo esc_url( get_permalink( $rl_post ) ); ?>">
					<span class="rl-guide__img"><?php echo get_the_post_thumbnail( $rl_post, 'rl-card', array( 'alt' => '', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<?php if ( $rl_cat ) : ?>
						<span class="rl-guide__tag"><?php echo esc_html( $rl_cat[0]->name ); ?></span>
					<?php endif; ?>
					<span class="rl-guide__title"><?php echo esc_html( get_the_title( $rl_post ) ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
