<?php
/**
 * Kategoria poradnika.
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
			'query'   => $wp_query,
			'title'   => single_cat_title( '', false ),
			'intro'   => $rl_term instanceof WP_Term ? $rl_term->description : '',
			'current' => $rl_term instanceof WP_Term ? (int) $rl_term->term_id : 0,
			'paged'   => (int) get_query_var( 'paged' ),
		)
	);
	?>
</div>
<?php
get_footer();
