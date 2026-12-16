<?php
/**
 * Pas haseł pod hero (4 kafelki; Trusted Shops z logo i linkiem – decyzja 52).
 */
defined( 'ABSPATH' ) || exit;

$rl_icons = array( 'wysylka', 'ochrona', 'doradztwo', 'dostawa', 'zwrot' );
?>
<section class="rl-slogans" aria-label="<?php esc_attr_e( 'Dlaczego Rajled', 'rajled' ); ?>">
	<ul class="rl-slogans__list rl-wrap">
		<?php foreach ( rl_home_slogans() as $rl_s ) : ?>
			<?php
			$rl_tag  = ! empty( $rl_s['link'] ) ? 'a' : 'div';
			$rl_attr = 'a' === $rl_tag ? ' href="' . esc_url( $rl_s['link'] ) . '"' . ( str_starts_with( (string) $rl_s['link'], home_url() ) ? '' : ' target="_blank" rel="noopener"' ) : '';
			?>
			<li>
				<<?php echo esc_html( $rl_tag ); ?> class="rl-slogan"<?php echo $rl_attr; // phpcs:ignore WordPress.Security.EscapeOutput -- escapowane wyżej ?>>
					<?php if ( ! empty( $rl_s['logo'] ) ) : ?>
						<span class="rl-slogan__logo"><?php echo wp_get_attachment_image( (int) $rl_s['logo'], 'thumbnail', false, array( 'alt' => 'Trusted Shops', 'loading' => 'lazy' ) ); ?></span>
					<?php elseif ( in_array( $rl_s['ikona'] ?? '', $rl_icons, true ) ) : ?>
						<span class="rl-slogan__icon"><?php echo rl_icon( $rl_s['ikona'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<?php endif; ?>
					<span class="rl-slogan__text">
						<strong><?php echo esc_html( $rl_s['tytul'] ); ?></strong>
						<?php if ( ! empty( $rl_s['podpis'] ) ) : ?>
							<span><?php echo esc_html( $rl_s['podpis'] ); ?></span>
						<?php endif; ?>
					</span>
				</<?php echo esc_html( $rl_tag ); ?>>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
