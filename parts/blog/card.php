<?php
/**
 * Kafelek wpisu (lista poradników, powiązane, „Poradniki do tego produktu”).
 *
 * @var array $args { post: WP_Post, heading?: h2|h3, eager?: bool, large?: bool }
 */
defined( 'ABSPATH' ) || exit;

$rl_post = $args['post'];
$rl_tag  = in_array( $args['heading'] ?? 'h3', array( 'h2', 'h3' ), true ) ? $args['heading'] : 'h3';
$rl_cat  = rl_post_primary_category( $rl_post->ID );
$rl_min  = rl_post_reading_time( $rl_post );
?>
<article class="rl-pcard<?php echo empty( $args['large'] ) ? '' : ' rl-pcard--large'; ?>">
	<div class="rl-pcard__img">
		<?php
		if ( has_post_thumbnail( $rl_post ) ) {
			echo get_the_post_thumbnail( $rl_post, empty( $args['large'] ) ? 'rl-card' : 'rl-cover', array( 'alt' => '', 'loading' => empty( $args['eager'] ) ? 'lazy' : 'eager', 'sizes' => empty( $args['large'] ) ? '(min-width: 1000px) 400px, 100vw' : '(min-width: 1000px) 800px, 100vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		?>
	</div>
	<div class="rl-pcard__body">
		<p class="rl-pcard__meta">
			<?php if ( $rl_cat ) : ?>
				<span class="rl-pcard__cat"><?php echo esc_html( $rl_cat->name ); ?></span>
			<?php endif; ?>
			<span>
				<?php
				/* translators: %d: minuty */
				echo esc_html( sprintf( __( '%d min czytania', 'rajled' ), $rl_min ) );
				?>
			</span>
		</p>
		<<?php echo esc_html( $rl_tag ); ?> class="rl-pcard__title"><a href="<?php echo esc_url( get_permalink( $rl_post ) ); ?>"><?php echo esc_html( get_the_title( $rl_post ) ); ?></a></<?php echo esc_html( $rl_tag ); ?>>
		<?php $rl_ex = rl_post_excerpt( $rl_post, empty( $args['large'] ) ? 120 : 220 ); ?>
		<?php if ( $rl_ex ) : ?>
			<p class="rl-pcard__ex"><?php echo esc_html( $rl_ex ); ?></p>
		<?php endif; ?>
	</div>
</article>
