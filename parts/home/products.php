<?php
/**
 * „Polecamy” – zakładki Bestsellery / Nowości / Promocje (bez JS: wszystkie listy jedna pod drugą).
 */
defined( 'ABSPATH' ) || exit;

$rl_tabs = rl_home_product_tabs();
if ( ! $rl_tabs ) {
	return;
}
$rl_first = array_key_first( $rl_tabs );
?>
<section class="rl-home__sec rl-picks" aria-labelledby="rl-picks-title" data-rl-tabs>
	<div class="rl-home__head">
		<h2 class="rl-home__h2" id="rl-picks-title"><?php esc_html_e( 'Polecamy', 'rajled' ); ?></h2>
		<div class="rl-tabs" role="tablist" aria-labelledby="rl-picks-title" hidden>
			<?php foreach ( $rl_tabs as $rl_key => $rl_tab ) : ?>
				<button type="button" class="rl-tab" role="tab" id="rl-tab-<?php echo esc_attr( $rl_key ); ?>" aria-controls="rl-panel-<?php echo esc_attr( $rl_key ); ?>" aria-selected="<?php echo $rl_key === $rl_first ? 'true' : 'false'; ?>"<?php echo $rl_key === $rl_first ? '' : ' tabindex="-1"'; ?>><?php echo esc_html( $rl_tab['label'] ); ?></button>
			<?php endforeach; ?>
		</div>
	</div>
	<?php foreach ( $rl_tabs as $rl_key => $rl_tab ) : ?>
		<div class="rl-tabpanel" role="tabpanel" id="rl-panel-<?php echo esc_attr( $rl_key ); ?>" aria-labelledby="rl-tab-<?php echo esc_attr( $rl_key ); ?>">
			<h3 class="rl-tabpanel__title"><?php echo esc_html( $rl_tab['label'] ); ?></h3>
			<ul class="rl-cards rl-cards--scroll rl-picks__list">
				<?php foreach ( $rl_tab['ids'] as $rl_id ) : ?>
					<?php $rl_p = wc_get_product( $rl_id ); ?>
					<?php if ( $rl_p && $rl_p->is_visible() ) : ?>
						<li><?php rl_part( 'product-card', array( 'product' => $rl_p, 'heading' => 'h3', 'list' => 'Strona główna' ) ); ?></li>
					<?php endif; ?>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endforeach; ?>
</section>
