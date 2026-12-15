<?php
/**
 * Slot cart.shipping_progress – pasek „do darmowej dostawy brakuje X zł”.
 *
 * @var array $args { threshold: float, total: float }
 */
defined( 'ABSPATH' ) || exit;

$rl_t    = (float) ( $args['threshold'] ?? 0 );
$rl_sum  = (float) ( $args['total'] ?? 0 );
if ( $rl_t <= 0 ) {
	return;
}
$rl_left = max( 0, $rl_t - $rl_sum );
$rl_pct  = min( 100, (int) round( $rl_sum / $rl_t * 100 ) );
?>
<div class="rl-freeship<?php echo $rl_left > 0 ? '' : ' is-done'; ?>">
	<p class="rl-freeship__text">
		<?php
		if ( $rl_left > 0 ) {
			printf(
				/* translators: %s: kwota */
				esc_html__( 'Do darmowej dostawy brakuje %s', 'rajled' ),
				'<strong>' . esc_html( rl_money( $rl_left ) ) . '</strong>'
			);
		} else {
			echo '<strong>' . esc_html__( 'Masz darmową dostawę', 'rajled' ) . '</strong>';
		}
		?>
	</p>
	<div class="rl-freeship__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo (int) $rl_pct; ?>"><span style="width: <?php echo (int) $rl_pct; ?>%"></span></div>
</div>
