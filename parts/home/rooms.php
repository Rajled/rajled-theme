<?php
/**
 * „Oświetlenie według pomieszczenia” – termy atrybutu Zastosowanie (decyzja 49).
 */
defined( 'ABSPATH' ) || exit;

if ( ! taxonomy_exists( 'pa_zastosowanie' ) ) {
	return;
}
$rl_ids   = array_map( 'intval', (array) rl_home_field( 'rl_pomieszczenia' ) );
$rl_terms = get_terms( array(
	'taxonomy'   => 'pa_zastosowanie',
	'hide_empty' => true,
	'include'    => $rl_ids,
	'orderby'    => $rl_ids ? 'include' : 'count',
	'order'      => $rl_ids ? 'ASC' : 'DESC',
	'number'     => 8,
) );
if ( is_wp_error( $rl_terms ) || ! $rl_terms ) {
	return;
}
?>
<section class="rl-home__sec" aria-labelledby="rl-rooms-title">
	<h2 class="rl-home__h2" id="rl-rooms-title"><?php esc_html_e( 'Oświetlenie według pomieszczenia', 'rajled' ); ?></h2>
	<ul class="rl-rooms">
		<?php foreach ( $rl_terms as $rl_t ) : ?>
			<?php $rl_link = get_term_link( $rl_t ); ?>
			<li>
				<a class="rl-room" href="<?php echo esc_url( is_wp_error( $rl_link ) ? add_query_arg( 'filter_zastosowanie', $rl_t->slug, wc_get_page_permalink( 'shop' ) ) : $rl_link ); ?>">
					<span class="rl-room__name"><?php echo esc_html( $rl_t->name ); ?></span>
					<span class="rl-room__hint"><?php echo esc_html( number_format( (int) $rl_t->count, 0, ',', ' ' ) . ' ' . rl_plural( (int) $rl_t->count, __( 'produkt', 'rajled' ), __( 'produkty', 'rajled' ), __( 'produktów', 'rajled' ) ) ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
