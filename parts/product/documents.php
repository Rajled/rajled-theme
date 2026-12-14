<?php
/**
 * Sekcja „Dokumenty do pobrania” + marka i EPREL.
 *
 * @var array $args { docs: array{files:array, eprel:string, brand:string} }
 */
defined( 'ABSPATH' ) || exit;

$rl_d = $args['docs'];
/* translators: %d: liczba dokumentów */
$rl_title = $rl_d['files'] ? sprintf( __( 'Dokumenty do pobrania (%d)', 'rajled' ), count( $rl_d['files'] ) ) : __( 'Dokumenty i zgodność', 'rajled' );

rl_section_open( 'dokumenty', $rl_title, false );
?>
<?php if ( $rl_d['files'] ) : ?>
	<ul class="rl-docs">
		<?php foreach ( $rl_d['files'] as $rl_f ) : ?>
			<li><a class="rl-docs__item" href="<?php echo esc_url( $rl_f['url'] ); ?>" target="_blank" rel="noopener"><span><?php echo esc_html( $rl_f['name'] ); ?></span><span class="rl-docs__type"><?php echo esc_html( $rl_f['type'] ); ?></span></a></li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>
<?php if ( $rl_d['brand'] || $rl_d['eprel'] ) : ?>
	<p class="rl-docs__meta">
		<?php if ( $rl_d['brand'] ) : ?>
			<strong><?php esc_html_e( 'Producent:', 'rajled' ); ?></strong> <?php echo esc_html( $rl_d['brand'] ); ?>
		<?php endif; ?>
		<?php if ( $rl_d['eprel'] ) : ?>
			<?php echo $rl_d['brand'] ? ' · ' : ''; ?>
			<strong><?php esc_html_e( 'EPREL:', 'rajled' ); ?></strong>
			<a href="<?php echo esc_url( 'https://eprel.ec.europa.eu/qr/' . $rl_d['eprel'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $rl_d['eprel'] ); ?></a>
		<?php endif; ?>
	</p>
<?php endif; ?>
<?php
rl_section_close();
