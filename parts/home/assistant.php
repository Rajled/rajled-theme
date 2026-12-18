<?php
/**
 * Asystent doboru (Konfigurator oświetlenia) – baner z przyciskiem.
 */
defined( 'ABSPATH' ) || exit;

/*
 * Wtyczka „Rajled Konfigurator Oświetlenia” aktywna → jej baner (jak na starej stronie głównej z Elementora).
 * Treść shortcode'u: filtr `rajled/home/konfigurator_baner` (pusty = baner zastępczy poniżej).
 */
if ( shortcode_exists( 'rajled_konfigurator_baner' ) ) {
	$rl_sc = (string) apply_filters( 'rajled/home/konfigurator_baner', '[rajled_konfigurator_baner pokoje="salon,kuchnia,jadalnia,sypialnia,dzieciecy,lazienka,przedpokoj,biuro,ogrod,garaz,warsztat,tasma"]' );
	if ( '' !== $rl_sc ) {
		echo '<div class="rl-home-konfigurator">' . do_shortcode( $rl_sc ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- HTML wtyczki konfiguratora
		return;
	}
}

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
