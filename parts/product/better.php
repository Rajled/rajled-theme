<?php
/**
 * „Lepsza wersja” – do 2 produktów z różnicą ceny (rajled_data()->recommendations 'better').
 *
 * @var array $args { product: WC_Product }
 */
defined( 'ABSPATH' ) || exit;

$rl_p     = $args['product'];
$rl_base  = (float) wc_get_price_to_display( $rl_p );
$rl_items = array();
foreach ( rajled_data()->recommendations( $rl_p, 'better', 2 ) as $rl_rec ) {
	$rl_alt = wc_get_product( $rl_rec['id'] );
	if ( $rl_alt && $rl_alt->is_visible() && $rl_alt->get_id() !== $rl_p->get_id() ) {
		$rl_items[] = $rl_alt;
	}
}
if ( ! $rl_items ) {
	return;
}
?>
<div class="rl-better">
	<p class="rl-better__title"><?php esc_html_e( 'Lepsza wersja', 'rajled' ); ?></p>
	<?php foreach ( $rl_items as $rl_alt ) : ?>
		<?php
		$rl_diff  = (float) wc_get_price_to_display( $rl_alt ) - $rl_base;
		$rl_feats = wp_list_pluck( rajled_data()->key_features( $rl_alt, 3 ), 'value' );
		?>
		<a class="rl-better__item" href="<?php echo esc_url( $rl_alt->get_permalink() ); ?>">
			<span class="rl-better__img"><?php echo $rl_alt->get_image( 'thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<span class="rl-better__body">
				<span class="rl-better__name"><?php echo esc_html( $rl_alt->get_name() ); ?></span>
				<?php if ( $rl_feats ) : ?>
					<span class="rl-better__gain"><?php echo esc_html( implode( ' · ', $rl_feats ) ); ?></span>
				<?php endif; ?>
			</span>
			<?php if ( $rl_base > 0 && abs( $rl_diff ) >= 0.01 ) : ?>
				<span class="rl-better__delta"><?php echo esc_html( ( $rl_diff > 0 ? '+ ' : '− ' ) . rl_money( abs( $rl_diff ) ) ); ?></span>
			<?php endif; ?>
		</a>
	<?php endforeach; ?>
</div>
