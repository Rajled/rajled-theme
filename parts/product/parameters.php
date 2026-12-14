<?php
/**
 * Sekcja „Parametry”: 8 najważniejszych + szuflada ze wszystkimi (dialog).
 *
 * @var array $args { groups: array, product: WC_Product }
 */
defined( 'ABSPATH' ) || exit;

$rl_groups = $args['groups'];
$rl_short  = array_slice( $rl_groups[0]['rows'] ?? array(), 0, 8 );
$rl_all    = array_sum( array_map( fn( $g ) => count( $g['rows'] ), $rl_groups ) );

rl_section_open( 'parametry', __( 'Najważniejsze parametry', 'rajled' ), true );
?>
<dl class="rl-params">
	<?php foreach ( $rl_short as $rl_r ) : ?>
		<div class="rl-params__row"><dt><?php echo esc_html( $rl_r['label'] ); ?></dt><dd><?php echo esc_html( $rl_r['value'] ); ?></dd></div>
	<?php endforeach; ?>
</dl>
<?php if ( $rl_all > count( $rl_short ) ) : ?>
	<button type="button" class="rl-btn rl-btn--dark" data-rl-open="rl-params-all">
		<?php
		/* translators: %d: liczba parametrów */
		echo esc_html( sprintf( __( 'Wszystkie parametry (%d)', 'rajled' ), $rl_all ) );
		?>
		<span aria-hidden="true">→</span>
	</button>

	<dialog class="rl-drawer" id="rl-params-all" aria-labelledby="rl-params-all-title">
		<div class="rl-drawer__head">
			<div>
				<p class="rl-drawer__title" id="rl-params-all-title"><?php esc_html_e( 'Wszystkie parametry', 'rajled' ); ?></p>
				<p class="rl-drawer__sub"><?php echo esc_html( $args['product']->get_name() ); ?></p>
			</div>
			<form method="dialog"><button class="rl-drawer__close" aria-label="<?php esc_attr_e( 'Zamknij', 'rajled' ); ?>">✕</button></form>
		</div>
		<div class="rl-drawer__body">
			<?php foreach ( $rl_groups as $rl_g ) : ?>
				<p class="rl-drawer__group"><?php echo esc_html( $rl_g['title'] ); ?></p>
				<dl class="rl-params rl-params--list">
					<?php foreach ( $rl_g['rows'] as $rl_r ) : ?>
						<div class="rl-params__row"><dt><?php echo esc_html( $rl_r['label'] ); ?></dt><dd><?php echo esc_html( $rl_r['value'] ); ?></dd></div>
					<?php endforeach; ?>
				</dl>
			<?php endforeach; ?>
		</div>
	</dialog>
<?php endif; ?>
<?php
rl_section_close();
