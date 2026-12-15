<?php
/**
 * Asystent doboru (Konfigurator oświetlenia) – baner z przyciskiem.
 */
defined( 'ABSPATH' ) || exit;

$rl_a    = (array) rl_home_field( 'rl_asystent' );
$rl_link = (string) ( ( $rl_a['link'] ?? '' ) ?: rl_option( 'rl_link_dobor', '' ) );
if ( ! $rl_link ) {
	return;
}
?>
<section class="rl-assist" aria-labelledby="rl-assist-title">
	<p class="rl-assist__kicker"><?php esc_html_e( 'Asystent Rajled', 'rajled' ); ?></p>
	<h2 class="rl-assist__title" id="rl-assist-title"><?php echo esc_html( ( $rl_a['tytul'] ?? '' ) ?: __( 'Taśma, zasilacz i profil w 3 krokach', 'rajled' ) ); ?></h2>
	<p class="rl-assist__text"><?php echo esc_html( ( $rl_a['tekst'] ?? '' ) ?: __( 'Podaj długość i miejsce montażu – dobierzemy moc zasilacza, profil i akcesoria.', 'rajled' ) ); ?></p>
	<a class="rl-btn" href="<?php echo esc_url( $rl_link ); ?>"><?php esc_html_e( 'Rozpocznij dobór', 'rajled' ); ?> <span aria-hidden="true">→</span></a>
</section>
