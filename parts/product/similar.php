<?php
/**
 * „Podobne produkty” – 4 kafelki (rajled_data()->recommendations 'similar').
 *
 * @var array $args { product: WC_Product }
 */
defined( 'ABSPATH' ) || exit;

$rl_items = array();
foreach ( rajled_data()->recommendations( $args['product'], 'similar', 4 ) as $rl_rec ) {
	$rl_x = wc_get_product( $rl_rec['id'] );
	if ( $rl_x && $rl_x->is_visible() ) {
		$rl_items[] = $rl_x;
	}
}
if ( ! $rl_items ) {
	return;
}
?>
<section class="rl-similar" aria-labelledby="rl-similar-title">
	<h2 id="rl-similar-title" class="rl-similar__title"><?php esc_html_e( 'Podobne produkty', 'rajled' ); ?></h2>
	<ul class="rl-cards rl-cards--scroll">
		<?php foreach ( $rl_items as $rl_x ) : ?>
			<li><?php rl_part( 'product-card', array( 'product' => $rl_x, 'heading' => 'h3', 'list' => 'Podobne produkty' ) ); ?></li>
		<?php endforeach; ?>
	</ul>
</section>
