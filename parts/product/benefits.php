<?php
/**
 * Trzy kafelki korzyści pod zakupem. Treści w filtrze 'rajled/product/benefits' (inc/config.php).
 */
defined( 'ABSPATH' ) || exit;

$rl_items = (array) apply_filters( 'rajled/product/benefits', array() );
if ( ! $rl_items ) {
	return;
}
?>
<ul class="rl-benefits">
	<?php foreach ( $rl_items as $rl_b ) : ?>
		<li class="rl-benefits__item">
			<p class="rl-benefits__title"><?php echo esc_html( $rl_b['title'] ?? '' ); ?></p>
			<p class="rl-benefits__text">
				<?php if ( ! empty( $rl_b['url'] ) ) : ?>
					<a href="<?php echo esc_url( $rl_b['url'] ); ?>"><?php echo esc_html( $rl_b['text'] ?? '' ); ?></a>
				<?php else : ?>
					<?php echo esc_html( $rl_b['text'] ?? '' ); ?>
				<?php endif; ?>
			</p>
		</li>
	<?php endforeach; ?>
</ul>
