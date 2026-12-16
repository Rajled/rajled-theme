<?php
/**
 * Profil doradcy (autora poradników): zdjęcie, funkcja, kwalifikacje, opis, profile zawodowe, jego poradniki.
 * Strony autorów, którzy nie są doradcami, zwracają 404 (inc/blog.php).
 */
defined( 'ABSPATH' ) || exit;

get_header();
global $wp_query;
$rl_user = get_queried_object();
$rl_e    = $rl_user instanceof WP_User ? rl_expert_data( $rl_user ) : null;
$rl_page = max( 1, (int) get_query_var( 'paged' ) );
$rl_ids  = $rl_e ? rl_advisor_post_ids( (int) $rl_user->ID ) : array();
$rl_q    = new WP_Query( array( 'post_type' => 'post', 'post__in' => $rl_ids ?: array( 0 ), 'posts_per_page' => 12, 'paged' => $rl_page, 'ignore_sticky_posts' => true ) );
?>
<div class="rl-wrap rl-content">
	<?php if ( $rl_e ) : ?>
		<nav class="rl-crumbs" aria-label="<?php esc_attr_e( 'Okruszki', 'rajled' ); ?>">
			<ol>
				<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Strona główna', 'rajled' ); ?></a></li>
				<li><a href="<?php echo esc_url( rl_blog_url() ); ?>"><?php esc_html_e( 'Poradnik', 'rajled' ); ?></a></li>
				<li aria-current="page"><?php echo esc_html( $rl_e['name'] ); ?></li>
			</ol>
		</nav>
		<header class="rl-expert">
			<?php echo rl_expert_avatar( $rl_user, 120 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<div>
				<h1 class="rl-blog__title"><?php echo esc_html( $rl_e['name'] ); ?></h1>
				<?php if ( $rl_e['role'] ) : ?>
					<p class="rl-expert__role"><?php echo esc_html( $rl_e['role'] ); ?></p>
				<?php endif; ?>
				<?php if ( $rl_e['bio'] ) : ?>
					<div class="rl-expert__bio"><?php echo wp_kses_post( wpautop( $rl_e['bio'] ) ); ?></div>
				<?php endif; ?>
				<?php if ( $rl_e['quals'] ) : ?>
					<p class="rl-expert__quals"><strong><?php esc_html_e( 'Kwalifikacje i doświadczenie:', 'rajled' ); ?></strong> <?php echo esc_html( $rl_e['quals'] ); ?></p>
				<?php endif; ?>
				<?php if ( $rl_e['profiles'] ) : ?>
					<p class="rl-expert__links">
						<?php foreach ( $rl_e['profiles'] as $rl_url ) : ?>
							<a href="<?php echo esc_url( $rl_url ); ?>" target="_blank" rel="noopener me"><?php echo esc_html( (string) wp_parse_url( $rl_url, PHP_URL_HOST ) ); ?><span class="screen-reader-text"> <?php esc_html_e( '(otwiera się w nowej karcie)', 'rajled' ); ?></span></a>
						<?php endforeach; ?>
					</p>
				<?php endif; ?>
			</div>
		</header>

		<h2 class="rl-expert__h2"><?php esc_html_e( 'Poradniki', 'rajled' ); ?></h2>
		<?php if ( $rl_q->have_posts() ) : ?>
			<ul class="rl-blog__grid">
				<?php
				while ( $rl_q->have_posts() ) :
					$rl_q->the_post();
					?>
					<li><?php rl_part( 'blog/card', array( 'post' => get_post(), 'heading' => 'h3' ) ); ?></li>
				<?php endwhile; ?>
				<?php wp_reset_postdata(); ?>
			</ul>
			<?php
			$rl_links = paginate_links( array( 'current' => $rl_page, 'total' => (int) $rl_q->max_num_pages, 'type' => 'list', 'prev_text' => __( '← Nowsze', 'rajled' ), 'next_text' => __( 'Starsze →', 'rajled' ) ) );
			if ( $rl_links ) :
				?>
				<nav class="rl-pager" aria-label="<?php esc_attr_e( 'Strony poradników', 'rajled' ); ?>"><?php echo wp_kses_post( $rl_links ); ?></nav>
			<?php endif; ?>
		<?php else : ?>
			<p class="rl-blog__empty"><?php esc_html_e( 'Ten doradca nie ma jeszcze opublikowanych poradników.', 'rajled' ); ?></p>
		<?php endif; ?>

		<script type="application/ld+json"><?php echo wp_json_encode( array_filter( array( '@context' => 'https://schema.org', '@type' => 'ProfilePage', 'mainEntity' => array_filter( array( '@type' => 'Person', '@id' => $rl_e['url'] . '#person', 'name' => $rl_e['name'], 'jobTitle' => $rl_e['role'], 'description' => $rl_e['quals'] ?: wp_strip_all_tags( $rl_e['bio'] ), 'image' => $rl_e['avatar'] ? (string) wp_get_attachment_image_url( $rl_e['avatar'], 'thumbnail' ) : '', 'sameAs' => $rl_e['profiles'], 'url' => $rl_e['url'] ) ) ) ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
	<?php endif; ?>
</div>
<?php
get_footer();
