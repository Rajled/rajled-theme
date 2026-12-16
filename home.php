<?php
/**
 * Lista wpisów, gdy w Ustawieniach → Czytanie wybrano stronę wpisów („Poradnik”).
 */
defined( 'ABSPATH' ) || exit;

get_header();
global $wp_query;
$rl_page = (int) get_option( 'page_for_posts' );
?>
<div class="rl-wrap rl-content">
	<?php
	rl_part(
		'blog/list',
		array(
			'query' => $wp_query,
			'title' => $rl_page ? get_the_title( $rl_page ) : __( 'Poradnik', 'rajled' ),
			'intro' => rl_blog_intro(),
			'paged' => (int) get_query_var( 'paged' ),
		)
	);
	?>
</div>
<?php
get_footer();
