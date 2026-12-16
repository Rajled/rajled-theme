<?php
/**
 * Znaczek Trusted Shops (slot header.trust / footer.trust): widżet wtyczki TS z ustawień motywu albo logo + link.
 * Element pływający (trustbadge) dodaje sama wtyczka – niezależnie od tego slotu.
 *
 * @var array $args { place: header|footer }
 */
defined( 'ABSPATH' ) || exit;

$rl_place  = 'footer' === ( $args['place'] ?? '' ) ? 'footer' : 'header';
$rl_widget = trim( (string) rl_option( 'header' === $rl_place ? 'rl_ts_widget_header' : 'rl_ts_widget_footer', '' ) );
$rl_link   = (string) rl_option( 'rl_ts_link', '' );
$rl_logo   = (int) rl_option( 'rl_ts_logo', 0 );

if ( $rl_widget ) : ?>
	<div class="rl-trust rl-trust--<?php echo esc_attr( $rl_place ); ?> rl-trust--widget"><?php echo do_shortcode( wp_kses_post( $rl_widget ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- shortcode wtyczki z ustawień (administrator) ?></div>
	<?php
	return;
endif;

if ( ! $rl_link && ! $rl_logo ) {
	return;
}
$rl_tag = $rl_link ? 'a' : 'span';
?>
<<?php echo esc_html( $rl_tag ); ?> class="rl-trust rl-trust--<?php echo esc_attr( $rl_place ); ?>"<?php if ( $rl_link ) : ?> href="<?php echo esc_url( $rl_link ); ?>" target="_blank" rel="noopener"<?php endif; ?>>
	<?php if ( $rl_logo ) : ?>
		<?php echo wp_get_attachment_image( $rl_logo, 'thumbnail', false, array( 'class' => 'rl-trust__logo', 'alt' => 'Trusted Shops', 'loading' => 'header' === $rl_place ? 'eager' : 'lazy' ) ); ?>
	<?php else : ?>
		<span class="rl-trust__icon" aria-hidden="true"><?php echo rl_icon( 'ochrona', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
	<?php endif; ?>
	<span class="rl-trust__text">
		<strong><?php echo $rl_logo ? esc_html__( 'Ochrona kupujących', 'rajled' ) : 'Trusted Shops'; ?></strong>
		<span><?php echo $rl_logo ? esc_html__( 'towar albo zwrot pieniędzy', 'rajled' ) : esc_html__( 'Ochrona kupujących', 'rajled' ); ?></span>
	</span>
	<?php if ( $rl_link ) : ?>
		<span class="screen-reader-text"><?php esc_html_e( '(otwiera się w nowej karcie)', 'rajled' ); ?></span>
	<?php endif; ?>
</<?php echo esc_html( $rl_tag ); ?>>
