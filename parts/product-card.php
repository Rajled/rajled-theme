<?php
/**
 * Kafelek produktu (podobne produkty, później listy). Odznaka dostępności, 3 kluczowe cechy, cena.
 *
 * @var array $args { product: WC_Product }
 */
defined( 'ABSPATH' ) || exit;

$rl_x     = $args['product'];
$rl_feats = wp_list_pluck( rajled_data()->key_features( $rl_x, 3 ), 'value' );
$rl_badge = '';
$rl_kind  = 'ok';

if ( ! $rl_x->is_type( 'variable' ) ) {
	$rl_av = rajled_data()->availability( $rl_x, 1 );
	if ( 'instock' === $rl_av['status'] ) {
		$rl_badge = rl_lead_label( $rl_av['fastest'] );
		$rl_kind  = ( 'h' === ( $rl_av['fastest']['unit'] ?? '' ) ) ? 'ok' : 'warn';
	} elseif ( 'backorder' === $rl_av['status'] ) {
		$rl_badge = __( 'Na zamówienie', 'rajled' );
		$rl_kind  = 'warn';
	} else {
		$rl_badge = __( 'Chwilowo niedostępny', 'rajled' );
		$rl_kind  = 'off';
	}
}
?>
<a class="rl-card" href="<?php echo esc_url( $rl_x->get_permalink() ); ?>">
	<span class="rl-card__img"><?php echo $rl_x->get_image( 'woocommerce_thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
	<?php if ( $rl_badge ) : ?>
		<span class="rl-badge rl-badge--<?php echo esc_attr( $rl_kind ); ?>"><?php echo esc_html( $rl_badge ); ?></span>
	<?php endif; ?>
	<span class="rl-card__name"><?php echo esc_html( $rl_x->get_name() ); ?></span>
	<?php if ( $rl_feats ) : ?>
		<span class="rl-card__spec"><?php echo esc_html( implode( ' · ', $rl_feats ) ); ?></span>
	<?php endif; ?>
	<span class="rl-card__price"><?php echo wp_kses_post( $rl_x->get_price_html() ); ?></span>
</a>
