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
<div class="rl-freeship">
	<p class="rl-freeship__text">
		<?php
		if ( $rl_left > 0 ) {
			/* translators: %s: kwota */
			echo esc_html( sprintf( __( 'Do darmowej dostawy brakuje %s', 'rajled' ), rl_money( $rl_left ) ) );
		} else {
			esc_html_e( 'Masz darmową dostawę', 'rajled' );
		}
		?>
	</p>
	<div class="rl-freeship__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo (int) $rl_pct; ?>"><span style="width: <?php echo (int) $rl_pct; ?>%"></span></div>
</div>
