<?php
/**
 * Treść SEO pod listą (pole rl_tresc albo opis kategorii) i FAQ. Treść zwinięta – „Czytaj więcej”.
 *
 * @var array $args { ctx: array }
 */
defined( 'ABSPATH' ) || exit;

$rl_ctx = $args['ctx'];
if ( ! trim( wp_strip_all_tags( $rl_ctx['content'] ) ) && ! $rl_ctx['faq'] ) {
	return;
}
?>
<section class="rl-seo" aria-label="<?php esc_attr_e( 'Poradnik', 'rajled' ); ?>">
	<?php if ( trim( wp_strip_all_tags( $rl_ctx['content'] ) ) ) : ?>
		<div class="rl-prose rl-seo__text" data-rl-collapse>
			<?php echo wp_kses_post( wpautop( $rl_ctx['content'] ) ); ?>
		</div>
		<button type="button" class="rl-btn rl-btn--ghost" data-rl-collapse-toggle hidden aria-expanded="false"><?php esc_html_e( 'Czytaj więcej', 'rajled' ); ?></button>
	<?php endif; ?>

	<?php if ( $rl_ctx['faq'] ) : ?>
		<h2 class="rl-seo__faq-title"><?php esc_html_e( 'Najczęstsze pytania', 'rajled' ); ?></h2>
		<div class="rl-faq">
			<?php foreach ( $rl_ctx['faq'] as $rl_q ) : ?>
				<details class="rl-faq__item">
					<summary><?php echo esc_html( $rl_q['q'] ); ?></summary>
					<div class="rl-faq__a"><?php echo wp_kses_post( wpautop( $rl_q['a'] ) ); ?></div>
				</details>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</section>
