<?php
/**
 * Sekcja „Najczęstsze pytania” (pole ACF rl_faq).
 *
 * @var array $args { faq: array<int, array{q:string,a:string}> }
 */
defined( 'ABSPATH' ) || exit;

rl_section_open( 'faq', __( 'Najczęstsze pytania', 'rajled' ), false );
?>
<div class="rl-faq">
	<?php foreach ( $args['faq'] as $rl_q ) : ?>
		<details class="rl-faq__item">
			<summary><?php echo esc_html( $rl_q['q'] ); ?></summary>
			<div class="rl-faq__a"><?php echo wp_kses_post( wpautop( $rl_q['a'] ) ); ?></div>
		</details>
	<?php endforeach; ?>
</div>
<?php
rl_section_close();
