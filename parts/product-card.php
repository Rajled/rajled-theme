<?php
/**
 * Kafelek produktu (listy, podobne produkty). Odznaka dostępności, 3 kluczowe cechy, cena, przycisk „+”.
 * Cała karta jest klikalna (rozciągnięty link w nazwie); „+” dodaje do koszyka (bez JS – przez ?add-to-cart).
 *
 * @var array $args { product: WC_Product, heading?: string (h2|h3), eager?: bool, list?: string (nazwa listy dla GTM) }
 */
defined( 'ABSPATH' ) || exit;

$rl_x     = $args['product'];
$rl_tag   = in_array( $args['heading'] ?? 'h3', array( 'h2', 'h3' ), true ) ? $args['heading'] : 'h3';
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

$rl_name   = $rl_x->get_name();
$rl_simple = $rl_x->is_type( 'simple' ) && $rl_x->is_purchasable() && $rl_x->is_in_stock();
?>
<article class="rl-card">
	<span class="rl-card__img">
		<?php
		echo $rl_x->get_image( 'woocommerce_thumbnail', array( // phpcs:ignore WordPress.Security.EscapeOutput
			'alt'     => '',
			'loading' => empty( $args['eager'] ) ? 'lazy' : 'eager',
		) );
		?>
	</span>
	<?php if ( $rl_badge || $rl_x->is_on_sale() ) : ?>
		<span class="rl-card__badges">
			<?php if ( $rl_badge ) : ?>
				<span class="rl-badge rl-badge--<?php echo esc_attr( $rl_kind ); ?>"><?php echo esc_html( $rl_badge ); ?></span>
			<?php endif; ?>
			<?php if ( $rl_x->is_on_sale() ) : ?>
				<span class="rl-badge rl-badge--sale"><?php esc_html_e( 'Promocja', 'rajled' ); ?></span>
			<?php endif; ?>
		</span>
	<?php endif; ?>
	<<?php echo esc_html( $rl_tag ); ?> class="rl-card__name"><a class="rl-card__link" href="<?php echo esc_url( $rl_x->get_permalink() ); ?>"><?php echo esc_html( $rl_name ); ?></a></<?php echo esc_html( $rl_tag ); ?>>
	<?php if ( $rl_feats ) : ?>
		<span class="rl-card__spec"><?php echo esc_html( implode( ' · ', $rl_feats ) ); ?></span>
	<?php endif; ?>
	<span class="rl-card__foot">
		<span class="rl-card__price"><?php echo wp_kses_post( $rl_x->get_price_html() ); ?></span>
		<?php if ( $rl_simple ) : ?>
			<a class="rl-card__add" href="<?php echo esc_url( $rl_x->add_to_cart_url() ); ?>" data-rl-add="<?php echo (int) $rl_x->get_id(); ?>"<?php $rl_gi = function_exists( 'rl_gtm_item_json' ) ? rl_gtm_item_json( $rl_x, (string) ( $args['list'] ?? '' ) ) : ''; echo $rl_gi ? ' data-rl-item="' . esc_attr( $rl_gi ) . '"' : ''; ?> rel="nofollow" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: nazwa produktu */ __( 'Dodaj do koszyka: %s', 'rajled' ), $rl_name ) ); ?>">+</a>
		<?php elseif ( $rl_x->is_type( 'variable' ) && $rl_x->is_in_stock() ) : ?>
			<a class="rl-card__add" href="<?php echo esc_url( $rl_x->get_permalink() ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: nazwa produktu */ __( 'Wybierz wariant: %s', 'rajled' ), $rl_name ) ); ?>">+</a>
		<?php endif; ?>
	</span>
</article>
