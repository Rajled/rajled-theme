<?php
/**
 * Strona „Poradnik” (/poradnik/) – lista wpisów, dopóki w Ustawieniach → Czytanie nie jest stroną wpisów.
 * Treść tej strony (Elementor) nie jest wyświetlana; wstęp – rl_blog_intro().
 */
defined( 'ABSPATH' ) || exit;

get_header();
$rl_paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
$rl_q     = new WP_Query(
	array(
		'post_type'      => 'post',
		'posts_per_page' => 12,
		'paged'          => $rl_paged,
	)
);
?>
<div class="rl-wrap rl-content">
	<?php
	rl_part(
		'blog/list',
		array(
			'query' => $rl_q,
			'title' => get_the_title(),
			'intro' => rl_blog_intro(),
			'paged' => $rl_paged,
			'base'  => trailingslashit( get_permalink() ) . 'page/%#%/',
		)
	);
	?>
</div>
<?php
get_footer();
