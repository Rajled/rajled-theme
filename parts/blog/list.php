<?php
/**
 * Lista poradników: nagłówek, kategorie (linki), kafelki, stronicowanie po stronie serwera.
 *
 * @var array $args { query: WP_Query, title: string, intro?: string, current?: int (ID kategorii), paged: int, base?: string }
 */
defined( 'ABSPATH' ) || exit;

$rl_q       = $args['query'];
$rl_current = (int) ( $args['current'] ?? 0 );
$rl_paged   = max( 1, (int) $args['paged'] );
$rl_cats    = get_categories( array( 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_category' ) ), 'orderby' => 'count', 'order' => 'DESC' ) );
?>
<div class="rl-blog">
	<nav class="rl-crumbs" aria-label="<?php esc_attr_e( 'Okruszki', 'rajled' ); ?>">
		<ol>
			<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Strona główna', 'rajled' ); ?></a></li>
			<?php if ( $rl_current ) : ?>
				<li><a href="<?php echo esc_url( rl_blog_url() ); ?>"><?php esc_html_e( 'Poradnik', 'rajled' ); ?></a></li>
			<?php endif; ?>
			<li aria-current="page"><?php echo esc_html( $args['title'] ); ?></li>
		</ol>
	</nav>

	<header class="rl-blog__head">
		<h1 class="rl-blog__title"><?php echo esc_html( $args['title'] ); ?></h1>
		<?php if ( ! empty( $args['intro'] ) ) : ?>
			<div class="rl-blog__intro"><?php echo wp_kses_post( wpautop( $args['intro'] ) ); ?></div>
		<?php endif; ?>
	</header>

	<?php if ( $rl_cats ) : ?>
		<nav class="rl-chips rl-blog__cats" aria-label="<?php esc_attr_e( 'Kategorie poradników', 'rajled' ); ?>">
			<a class="rl-chip" href="<?php echo esc_url( rl_blog_url() ); ?>"<?php echo $rl_current ? '' : ' aria-current="page"'; ?>><?php esc_html_e( 'Wszystkie', 'rajled' ); ?></a>
			<?php foreach ( $rl_cats as $rl_c ) : ?>
				<a class="rl-chip" href="<?php echo esc_url( get_category_link( $rl_c ) ); ?>"<?php echo $rl_current === (int) $rl_c->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $rl_c->name ); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>

	<?php if ( $rl_q->have_posts() ) : ?>
		<ul class="rl-blog__grid">
			<?php
			$rl_i = 0;
			while ( $rl_q->have_posts() ) :
				$rl_q->the_post();
				$rl_large = 0 === $rl_i && 1 === $rl_paged && ! $rl_current;
				?>
				<li<?php echo $rl_large ? ' class="is-large"' : ''; ?>>
					<?php rl_part( 'blog/card', array( 'post' => get_post(), 'heading' => 'h2', 'eager' => $rl_i < 2, 'large' => $rl_large ) ); ?>
				</li>
				<?php
				++$rl_i;
			endwhile;
			wp_reset_postdata();
			?>
		</ul>

		<?php
		$rl_links = paginate_links(
			array(
				'base'      => ( $args['base'] ?? str_replace( '999999999', '%#%', esc_url( get_pagenum_link( 999999999 ) ) ) ),
				'format'    => '',
				'current'   => $rl_paged,
				'total'     => (int) $rl_q->max_num_pages,
				'prev_text' => __( '← Nowsze', 'rajled' ),
				'next_text' => __( 'Starsze →', 'rajled' ),
				'type'      => 'list',
			)
		);
		if ( $rl_links ) :
			?>
			<nav class="rl-pager" aria-label="<?php esc_attr_e( 'Strony poradnika', 'rajled' ); ?>"><?php echo wp_kses_post( $rl_links ); ?></nav>
		<?php endif; ?>
	<?php else : ?>
		<p class="rl-blog__empty"><?php esc_html_e( 'W tej kategorii nie ma jeszcze poradników.', 'rajled' ); ?></p>
	<?php endif; ?>
</div>
