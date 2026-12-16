<?php
/**
 * Hero: nagłówek, opis, dwa przyciski, zdjęcie (osobne na telefon). Kolory z wariantu jasny/ciemny.
 */
defined( 'ABSPATH' ) || exit;

$rl_kicker = (string) ( rl_home_field( 'rl_hero_kicker' ) ?: __( 'Światło dobrane do Twojej przestrzeni', 'rajled' ) );
$rl_h1a    = (string) ( rl_home_field( 'rl_hero_h1_1' ) ?: __( 'Więcej', 'rajled' ) );
$rl_h1b    = (string) ( rl_home_field( 'rl_hero_h1_2' ) ?: __( 'niż światło.', 'rajled' ) );
$rl_text   = (string) ( rl_home_field( 'rl_hero_tekst' ) ?: __( 'Nowoczesne oświetlenie do domu, ogrodu i inwestycji. Konkretne parametry, uczciwe terminy dostawy i realne wsparcie.', 'rajled' ) );
$rl_b1     = (array) rl_home_field( 'rl_hero_btn1' );
$rl_b2     = (array) rl_home_field( 'rl_hero_btn2' );
$rl_b1_l   = (string) ( ( $rl_b1['etykieta'] ?? '' ) ?: __( 'Zobacz produkty', 'rajled' ) );
$rl_b1_u   = (string) ( ( $rl_b1['link'] ?? '' ) ?: wc_get_page_permalink( 'shop' ) );
$rl_b2_l   = (string) ( ( $rl_b2['etykieta'] ?? '' ) ?: __( 'Pomóż mi dobrać oświetlenie', 'rajled' ) );
$rl_b2_u   = (string) ( ( $rl_b2['link'] ?? '' ) ?: rl_option( 'rl_link_dobor', '' ) );
$rl_img    = (int) rl_home_field( 'rl_hero_obraz' );
$rl_img_m  = (int) rl_home_field( 'rl_hero_obraz_mobile' );
?>
<section class="rl-hero<?php echo $rl_img ? ' has-image' : ''; ?>" aria-labelledby="rl-hero-title">
	<?php if ( $rl_img ) : ?>
		<picture class="rl-hero__media">
			<?php if ( $rl_img_m ) : ?>
				<source media="(max-width: 699px)" srcset="<?php echo esc_attr( (string) wp_get_attachment_image_srcset( $rl_img_m, 'large' ) ?: (string) wp_get_attachment_image_url( $rl_img_m, 'large' ) ); ?>">
			<?php endif; ?>
			<?php echo wp_get_attachment_image( $rl_img, 'rl-hero', false, array( 'alt' => '', 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'sizes' => '100vw' ) ); ?>
		</picture>
	<?php endif; ?>
	<div class="rl-hero__inner rl-wrap">
		<p class="rl-hero__kicker"><?php echo esc_html( $rl_kicker ); ?></p>
		<h1 class="rl-hero__title" id="rl-hero-title"><?php echo esc_html( $rl_h1a ); ?> <span class="rl-neon"><?php echo esc_html( $rl_h1b ); ?></span></h1>
		<p class="rl-hero__text"><?php echo esc_html( $rl_text ); ?></p>
		<p class="rl-hero__actions">
			<a class="rl-btn rl-hero__btn" href="<?php echo esc_url( $rl_b1_u ); ?>"><?php echo esc_html( $rl_b1_l ); ?> <span aria-hidden="true">→</span></a>
			<?php if ( $rl_b2_u ) : ?>
				<a class="rl-btn rl-hero__btn rl-hero__btn--ghost" href="<?php echo esc_url( $rl_b2_u ); ?>"><?php echo esc_html( $rl_b2_l ); ?></a>
			<?php endif; ?>
		</p>
	</div>
</section>
