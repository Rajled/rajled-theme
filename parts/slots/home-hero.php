<?php
/**
 * Górna część strony głównej: duży slajd (kampania albo produkt z największą obniżką) + karty kolejnych promocji.
 * Bez automatycznego przewijania. Kolory z wariantu jasny/ciemny hero (tokens.css).
 *
 * @var array $args { hero: array{mode:string, main:array, cards:array} } – zob. rl_home_hero().
 */
defined( 'ABSPATH' ) || exit;

$rl_hero  = $args['hero'];
$rl_main  = $rl_hero['main'];
$rl_cards = $rl_hero['cards'];
$rl_class = 'rl-promo-main';

if ( 'campaign' === $rl_main['type'] ) {
	$rl_kicker = $rl_main['badge'];
	$rl_title  = $rl_main['title'];
	$rl_accent = $rl_main['accent'];
	$rl_plate  = $rl_main['plate'];
	$rl_text   = $rl_main['text'];
	$rl_label  = $rl_main['label'];
	$rl_url    = $rl_main['url'];
	$rl_class .= $rl_main['image'] ? ' has-image' : '';
	$rl_prod   = null;
} else {
	$rl_prod   = wc_get_product( (int) $rl_main['id'] );
	$rl_count  = (int) $rl_main['count'];
	$rl_kicker = __( 'Teraz taniej', 'rajled' );
	/* translators: %s: liczba produktów */
	$rl_title  = sprintf( rl_plural( $rl_count, __( '%s produkt', 'rajled' ), __( '%s produkty', 'rajled' ), __( '%s produktów', 'rajled' ) ), number_format_i18n( $rl_count ) );
	$rl_accent = __( 'w promocji', 'rajled' );
	$rl_plate  = false;
	$rl_text   = __( 'Obniżone ceny w sklepie. Lista aktualizuje się automatycznie – sprawdź, co jest teraz taniej.', 'rajled' );
	$rl_label  = __( 'Zobacz promocje', 'rajled' );
	$rl_url    = $rl_main['url'];
	$rl_class .= ' is-auto';
}
?>
<section class="rl-promo-hero" aria-labelledby="rl-hero-title">
	<div class="rl-wrap rl-promo-hero__grid<?php echo $rl_cards ? '' : ' is-single'; ?>">
		<div class="<?php echo esc_attr( $rl_class ); ?>">
			<?php if ( 'campaign' === $rl_main['type'] && $rl_main['image'] ) : ?>
				<picture class="rl-promo-main__media">
					<?php if ( $rl_main['image_m'] ) : ?>
						<source media="(max-width: 699px)" srcset="<?php echo esc_attr( (string) wp_get_attachment_image_srcset( $rl_main['image_m'], 'large' ) ?: (string) wp_get_attachment_image_url( $rl_main['image_m'], 'large' ) ); ?>">
					<?php endif; ?>
					<?php echo wp_get_attachment_image( $rl_main['image'], 'large', false, array( 'alt' => '', 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'sizes' => '(min-width: 1000px) 66vw, 100vw' ) ); ?>
				</picture>
			<?php endif; ?>
			<div class="rl-promo-main__body">
				<?php if ( $rl_kicker ) : ?>
					<p class="rl-hero__kicker"><?php echo esc_html( $rl_kicker ); ?></p>
				<?php endif; ?>
				<h1 class="rl-promo-main__title" id="rl-hero-title"><?php echo esc_html( $rl_title ); ?><?php if ( $rl_accent ) : ?> <span class="rl-neon<?php echo $rl_plate ? ' rl-neon--plate' : ''; ?>"><?php echo esc_html( $rl_accent ); ?></span><?php endif; ?></h1>
				<?php if ( $rl_text ) : ?>
					<p class="rl-promo-main__text"><?php echo esc_html( $rl_text ); ?></p>
				<?php endif; ?>
				<p class="rl-promo-main__actions">
					<a class="rl-btn rl-hero__btn" href="<?php echo esc_url( $rl_url ); ?>"><?php echo esc_html( $rl_label ); ?> <span aria-hidden="true">→</span></a>
				</p>
			</div>
			<?php if ( $rl_prod ) : ?>
				<a class="rl-promo-main__product" href="<?php echo esc_url( $rl_prod->get_permalink() ); ?>">
					<?php echo $rl_prod->get_image( 'woocommerce_single', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span class="rl-promo-main__pname">
						<span class="rl-badge rl-badge--sale"><?php esc_html_e( 'Promocja', 'rajled' ); ?></span>
						<span class="rl-promo-main__pn"><?php echo esc_html( $rl_prod->get_name() ); ?></span>
						<span class="rl-card__price"><?php echo wp_kses_post( $rl_prod->get_price_html() ); ?></span>
					</span>
				</a>
			<?php endif; ?>
		</div>

		<?php if ( $rl_cards ) : ?>
			<ul class="rl-promo-cards" aria-label="<?php esc_attr_e( 'Inne promocje', 'rajled' ); ?>">
				<?php foreach ( $rl_cards as $rl_card ) : ?>
					<?php
					if ( 'product' === $rl_card['type'] ) {
						$rl_p = wc_get_product( (int) $rl_card['id'] );
						if ( ! $rl_p ) {
							continue;
						}
					}
					?>
					<li>
						<?php if ( 'campaign' === $rl_card['type'] ) : ?>
							<a class="rl-promo-card" href="<?php echo esc_url( $rl_card['url'] ); ?>">
								<span class="rl-promo-card__img">
									<?php $rl_thumb = $rl_card['thumb'] ?: $rl_card['image']; // własna miniatura albo środek zdjęcia kampanii ?>
									<?php if ( $rl_thumb ) : ?>
										<?php echo wp_get_attachment_image( $rl_thumb, 'medium', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '96px' ) ); ?>
									<?php endif; ?>
								</span>
								<span class="rl-promo-card__body">
									<?php if ( $rl_card['badge'] ) : ?>
										<span class="rl-badge"><?php echo esc_html( $rl_card['badge'] ); ?></span>
									<?php endif; ?>
									<strong class="rl-promo-card__title"><?php echo esc_html( $rl_card['title'] ); ?></strong>
									<span class="rl-promo-card__more"><?php echo esc_html( $rl_card['label'] ); ?> <span aria-hidden="true">→</span></span>
								</span>
							</a>
						<?php else : ?>
							<a class="rl-promo-card" href="<?php echo esc_url( $rl_p->get_permalink() ); ?>">
								<span class="rl-promo-card__img is-product">
									<?php echo $rl_p->get_image( 'woocommerce_thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								</span>
								<span class="rl-promo-card__body">
									<span class="rl-badge rl-badge--sale"><?php esc_html_e( 'Promocja', 'rajled' ); ?></span>
									<strong class="rl-promo-card__title"><?php echo esc_html( $rl_p->get_name() ); ?></strong>
									<span class="rl-card__price"><?php echo wp_kses_post( $rl_p->get_price_html() ); ?></span>
								</span>
							</a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
</section>
