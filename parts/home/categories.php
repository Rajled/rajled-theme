<?php
/**
 * Kategorie – kafelki z obrazkiem (pole ACF kategorii rl_obraz, miniatura WooCommerce albo zdjęcie najpopularniejszego produktu).
 * Kategoria promocji – grafika motywu (neon „%”).
 */
defined( 'ABSPATH' ) || exit;

$rl_ids = array_map( 'intval', (array) rl_home_field( 'rl_kategorie' ) );
if ( ! $rl_ids ) {
	$rl_ids = array( 27005, 26695, 26706, 26757, 26693, 26714, 27041, 26932 ); // jak menu kategorii (eksport 14.12)
}
$rl_terms = get_terms( array( 'taxonomy' => 'product_cat', 'include' => $rl_ids, 'orderby' => 'include', 'hide_empty' => true ) );
if ( is_wp_error( $rl_terms ) || ! $rl_terms ) {
	return;
}
$rl_promo = (int) apply_filters( 'rajled/home/promo_category', 26932 ); // kafelek promocji: znak „%” jak neon zamiast zdjęcia produktu
?>
<section class="rl-home__sec" aria-labelledby="rl-cats-title">
	<h2 class="rl-home__h2" id="rl-cats-title"><?php esc_html_e( 'Kategorie', 'rajled' ); ?></h2>
	<ul class="rl-cats">
		<?php foreach ( $rl_terms as $rl_t ) : ?>
			<?php
			$rl_img  = (int) rl_field( 'rl_obraz', 'product_cat_' . $rl_t->term_id ) ?: (int) get_term_meta( $rl_t->term_id, 'thumbnail_id', true ) ?: rl_category_fallback_image( $rl_t );
			$rl_link = get_term_link( $rl_t );
			if ( is_wp_error( $rl_link ) ) {
				continue;
			}
			?>
			<li>
				<a class="rl-cat" href="<?php echo esc_url( $rl_link ); ?>">
					<?php if ( (int) $rl_t->term_id === $rl_promo ) : ?>
						<span class="rl-cat__img is-promo" aria-hidden="true"><span class="rl-neon rl-neon--plate">%</span></span>
					<?php else : ?>
						<span class="rl-cat__img"><?php echo $rl_img ? wp_get_attachment_image( $rl_img, 'rl-card', false, array( 'alt' => '', 'loading' => 'lazy' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<?php endif; ?>
					<span class="rl-cat__name"><?php echo esc_html( $rl_t->name ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
