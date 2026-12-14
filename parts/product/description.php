<?php
/**
 * Sekcja „Opis”: lead + sekcje z ACF, a gdy ich brak – opis produktu. Długi opis zwijany (product.js).
 *
 * @var array $args { desc: array{lead:string, sections:array, html:string} }
 */
defined( 'ABSPATH' ) || exit;

$rl_d = $args['desc'];
rl_section_open( 'opis', __( 'Opis', 'rajled' ), true );
?>
<div class="rl-prose" data-rl-collapse>
	<?php if ( $rl_d['lead'] ) : ?>
		<p class="rl-prose__lead"><?php echo esc_html( $rl_d['lead'] ); ?></p>
	<?php endif; ?>
	<?php foreach ( $rl_d['sections'] as $rl_s ) : ?>
		<h3><?php echo esc_html( $rl_s['title'] ); ?></h3>
		<?php echo wp_kses_post( $rl_s['html'] ); ?>
	<?php endforeach; ?>
	<?php
	/* Sekcje z ACF zastępują stary opis; bez nich pokazujemy opis z WooCommerce. */
	if ( ! $rl_d['sections'] && $rl_d['html'] ) {
		echo wp_kses_post( $rl_d['html'] );
	}
	?>
</div>
<button type="button" class="rl-btn rl-btn--ghost rl-prose__toggle" data-rl-collapse-toggle hidden aria-expanded="false"><?php esc_html_e( 'Pokaż pełny opis', 'rajled' ); ?></button>
<?php
rl_section_close();
