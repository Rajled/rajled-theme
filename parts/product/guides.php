<?php
/**
 * Karta produktu: poradniki, które wskazują ten produkt (rl_produkty / stare produkty_wskazane).
 *
 * @var array $args { product: WC_Product }
 */
defined( 'ABSPATH' ) || exit;

$rl_guides = rl_product_guides( (int) $args['product']->get_id(), 3 );
if ( ! $rl_guides ) {
	return;
}
?>
<section class="rl-pguides" aria-labelledby="rl-pguides-h">
	<h2 class="rl-pguides__h" id="rl-pguides-h"><?php esc_html_e( 'Poradniki do tego produktu', 'rajled' ); ?></h2>
	<ul class="rl-blog__grid">
		<?php foreach ( $rl_guides as $rl_g ) : ?>
			<li><?php rl_part( 'blog/card', array( 'post' => $rl_g, 'heading' => 'h3' ) ); ?></li>
		<?php endforeach; ?>
	</ul>
</section>
