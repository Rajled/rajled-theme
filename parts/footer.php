<?php
/**
 * Stopka: dane firmy (z ustawień motywu) + trzy menu.
 */
defined( 'ABSPATH' ) || exit;

$rl_firma = (string) rl_option( 'rl_firma', get_bloginfo( 'name' ) );
$rl_tel   = (string) rl_option( 'rl_telefon', '' );
$rl_mail  = (string) rl_option( 'rl_email', '' );
$rl_hours = (string) rl_option( 'rl_godziny', '' );
$rl_menus = array(
	'footer-1' => __( 'Zakupy', 'rajled' ),
	'footer-2' => __( 'Pomoc', 'rajled' ),
	'footer-3' => __( 'Firma', 'rajled' ),
);
?>
<footer class="rl-footer">
	<div class="rl-footer__grid rl-wrap">
		<div class="rl-footer__brand">
			<p class="rl-footer__name"><?php echo esc_html( $rl_firma ); ?></p>
			<?php if ( $rl_tel ) : ?><p><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $rl_tel ) ); ?>"><?php echo esc_html( $rl_tel ); ?></a></p><?php endif; ?>
			<?php if ( $rl_mail ) : ?><p><a href="mailto:<?php echo esc_attr( antispambot( $rl_mail ) ); ?>"><?php echo esc_html( antispambot( $rl_mail ) ); ?></a></p><?php endif; ?>
			<?php if ( $rl_hours ) : ?><p><?php echo esc_html( $rl_hours ); ?></p><?php endif; ?>
			<?php rajled_slot( 'footer.trust' ); ?>
		</div>
		<?php foreach ( $rl_menus as $rl_loc => $rl_title ) : ?>
			<?php if ( has_nav_menu( $rl_loc ) ) : ?>
				<nav class="rl-footer__col" aria-label="<?php echo esc_attr( $rl_title ); ?>">
					<p class="rl-footer__title"><?php echo esc_html( $rl_title ); ?></p>
					<?php wp_nav_menu( array( 'theme_location' => $rl_loc, 'container' => false, 'depth' => 1 ) ); ?>
				</nav>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
	<div class="rl-footer__bottom rl-wrap">© <?php echo esc_html( gmdate( 'Y' ) . ' ' . $rl_firma ); ?></div>
</footer>
