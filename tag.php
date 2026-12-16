<?php
/**
 * Tag poradnika.
 */
defined( 'ABSPATH' ) || exit;

get_header();
global $wp_query;
$rl_term = get_queried_object();
?>
<div class="rl-wrap rl-content">
	<?php
	rl_part(
		'blog/list',
		array(
			'query' => $wp_query,
			/* translators: %s: nazwa tagu */
			'title' => sprintf( __( 'Poradniki: %s', 'rajled' ), single_tag_title( '', false ) ),
			'intro' => $rl_term instanceof WP_Term ? $rl_term->description : '',
			'paged' => (int) get_query_var( 'paged' ),
		)
	);
	?>
</div>
<?php
get_footer();
