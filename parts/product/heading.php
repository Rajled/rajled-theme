<?php
/**
 * Nad tytułem: kategoria · marka. Tytuł. Pod tytułem: kod, EAN, ocena.
 *
 * @var array $args { product: WC_Product }
 */
defined( 'ABSPATH' ) || exit;

$rl_p = $args['product'];

/* Najgłębsza kategoria produktu (np. „Taśmy LED 12 V”, nie „Taśmy LED i akcesoria”). */
$rl_cat   = null;
$rl_depth = -1;
foreach ( wc_get_product_terms( $rl_p->get_id(), 'product_cat' ) as $rl_term ) {
	$rl_d = count( get_ancestors( $rl_term->term_id, 'product_cat' ) );
	if ( $rl_d > $rl_depth ) {
		$rl_cat   = $rl_term;
		$rl_depth = $rl_d;
	}
}
$rl_brand = rajled_data()->documents( $rl_p )['brand'];
$rl_ean   = method_exists( $rl_p, 'get_global_unique_id' ) ? $rl_p->get_global_unique_id() : '';
$rl_count = (int) $rl_p->get_review_count();
?>
<div class="rl-product__head">
	<?php if ( $rl_cat || $rl_brand ) : ?>
		<p class="rl-eyebrow">
			<?php if ( $rl_cat ) : ?>
				<?php $rl_link = get_term_link( $rl_cat ); ?>
				<a href="<?php echo esc_url( is_wp_error( $rl_link ) ? '' : $rl_link ); ?>"><?php echo esc_html( $rl_cat->name ); ?></a>
			<?php endif; ?>
			<?php echo ( $rl_cat && $rl_brand ) ? ' · ' : ''; ?>
			<?php echo esc_html( $rl_brand ); ?>
		</p>
	<?php endif; ?>

	<h1 class="rl-product__title"><?php echo esc_html( $rl_p->get_name() ); ?></h1>

	<p class="rl-product__meta">
		<?php
		$rl_meta = array();
		if ( $rl_p->get_sku() ) {
			/* translators: %s: kod produktu */
			$rl_meta[] = esc_html( sprintf( __( 'Kod: %s', 'rajled' ), $rl_p->get_sku() ) );
		}
		if ( $rl_ean ) {
			/* translators: %s: EAN */
			$rl_meta[] = esc_html( sprintf( __( 'EAN: %s', 'rajled' ), $rl_ean ) );
		}
		if ( $rl_count > 0 ) {
			$rl_meta[] = sprintf(
				'<a href="#opinie">★ %s (%s)</a>',
				esc_html( number_format_i18n( (float) $rl_p->get_average_rating(), 1 ) ),
				esc_html( $rl_count . ' ' . rl_plural( $rl_count, __( 'opinia', 'rajled' ), __( 'opinie', 'rajled' ), __( 'opinii', 'rajled' ) ) )
			);
		}
		echo implode( ' · ', $rl_meta ); // phpcs:ignore WordPress.Security.EscapeOutput -- elementy escapowane wyżej
		?>
	</p>
</div>
