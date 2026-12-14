<?php
/**
 * Szablon zapasowy (lista wpisów / dowolna treść bez dedykowanego szablonu).
 */
defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="rl-wrap rl-content">
	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : the_post(); ?>
			<article <?php post_class( 'rl-entry' ); ?>>
				<?php if ( is_singular() ) : ?>
					<h1><?php the_title(); ?></h1>
					<?php the_content(); ?>
				<?php else : ?>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<?php the_excerpt(); ?>
				<?php endif; ?>
			</article>
		<?php endwhile; ?>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nic tu nie ma.', 'rajled' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
