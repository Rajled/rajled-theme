<?php
/**
 * Kroki zamówienia: 1. Koszyk, 2. Dostawa i płatność, 3. Podsumowanie.
 *
 * @var array $args { current: int }
 */
defined( 'ABSPATH' ) || exit;

$rl_cur   = (int) ( $args['current'] ?? 1 );
$rl_steps = array( 1 => __( 'Koszyk', 'rajled' ), 2 => __( 'Dostawa i płatność', 'rajled' ), 3 => (string) ( $args['last'] ?? __( 'Podsumowanie', 'rajled' ) ) );
?>
<ol class="rl-steps" aria-label="<?php esc_attr_e( 'Kroki zamówienia', 'rajled' ); ?>">
	<?php foreach ( $rl_steps as $rl_n => $rl_label ) : ?>
		<li class="rl-steps__item<?php echo $rl_n === $rl_cur ? ' is-current' : ( $rl_n < $rl_cur ? ' is-done' : '' ); ?>"<?php echo $rl_n === $rl_cur ? ' aria-current="step"' : ''; ?>>
			<span class="rl-steps__no" aria-hidden="true"><?php echo (int) $rl_n; ?></span>
			<span class="rl-steps__label"><?php echo esc_html( $rl_label ); ?></span>
		</li>
	<?php endforeach; ?>
</ol>
