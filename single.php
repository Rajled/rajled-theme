<?php
/**
 * Wpis poradnika: okruszki, nagłówek, okładka, lead, „Najważniejsze w skrócie”, spis treści (z H2),
 * treść w sekcjach, galeria, produkty z poradnika (+ zestaw), kategorie sklepu, FAQ, CTA, źródła, autor, powiązane.
 * Komputer: spis treści w kolumnie obok (przyklejony); telefon: rozwijany pod leadem.
 */
defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$rl_post     = get_post();
	$rl_id       = $rl_post->ID;
	$rl_cat      = rl_post_primary_category( $rl_id );
	$rl_lead     = rl_post_lead( $rl_id );
	$rl_key      = array_filter( array_map( fn( $r ) => is_array( $r ) ? trim( (string) ( $r['punkt'] ?? '' ) ) : '', (array) rl_field( 'rl_najwazniejsze', $rl_id ) ) );
	$rl_sec      = rl_post_sections( $rl_post );
	$rl_gallery  = rl_post_gallery( $rl_id );
	$rl_products = rl_post_products( $rl_id );
	$rl_kit      = array_filter( (array) rl_field( 'rl_zestaw', $rl_id ), fn( $r ) => is_array( $r ) && ! empty( $r['produkt'] ) );
	$rl_shopcats = array_filter( array_map( fn( $t ) => is_numeric( $t ) ? get_term( (int) $t, 'product_cat' ) : $t, (array) rl_field( 'rl_kategorie_sklepu', $rl_id ) ), fn( $t ) => $t instanceof WP_Term );
	$rl_faq      = rl_post_faq( $rl_id );
	$rl_cta      = (array) rl_field( 'rl_cta', $rl_id );
	$rl_sources  = array_filter( (array) rl_field( 'rl_zrodla', $rl_id ), fn( $r ) => is_array( $r ) && ! empty( $r['tytul'] ) );
	$rl_author   = rl_field( 'rl_autor', $rl_id );
	$rl_author   = is_numeric( $rl_author ) ? get_post( (int) $rl_author ) : $rl_author;
	$rl_updated  = rl_post_updated( $rl_post );
	$rl_toc      = $rl_sec['toc'];
	if ( $rl_products ) {
		$rl_toc[] = array( 'id' => 'produkty', 'title' => __( 'Produkty z poradnika', 'rajled' ) );
	}
	// Stare wpisy mają często sekcję pytań w samej treści – wtedy nie dublujemy jej (FAQPage w danych zostaje).
	$rl_faq_in_body = (bool) array_filter( $rl_sec['toc'], fn( $t ) => (bool) preg_match( '/pytani|faq/iu', $t['title'] ) );
	$rl_faq_block   = $rl_faq && ! $rl_faq_in_body;
	if ( $rl_faq_block ) {
		$rl_toc[] = array( 'id' => 'faq', 'title' => __( 'Najczęstsze pytania', 'rajled' ) );
	}
	?>
	<div class="rl-wrap rl-content">
		<article <?php post_class( 'rl-post' ); ?>>
			<nav class="rl-crumbs" aria-label="<?php esc_attr_e( 'Okruszki', 'rajled' ); ?>">
				<ol>
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Strona główna', 'rajled' ); ?></a></li>
					<li><a href="<?php echo esc_url( rl_blog_url() ); ?>"><?php esc_html_e( 'Poradnik', 'rajled' ); ?></a></li>
					<?php if ( $rl_cat ) : ?>
						<li><a href="<?php echo esc_url( get_category_link( $rl_cat ) ); ?>"><?php echo esc_html( $rl_cat->name ); ?></a></li>
					<?php endif; ?>
				</ol>
			</nav>

			<header class="rl-post__head">
				<h1 class="rl-post__title"><?php echo wp_kses_post( rl_no_orphans( esc_html( get_the_title() ) ) ); ?></h1>
				<p class="rl-post__meta">
					<?php if ( $rl_author instanceof WP_Post ) : ?>
						<span><?php echo esc_html( get_the_title( $rl_author ) ); ?></span>
					<?php endif; ?>
					<span><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'j F Y' ) ); ?></time></span>
					<?php if ( $rl_updated ) : ?>
						<span>
							<?php esc_html_e( 'Zaktualizowano', 'rajled' ); ?>
							<time datetime="<?php echo esc_attr( wp_date( 'c', $rl_updated ) ); ?>"><?php echo esc_html( wp_date( 'j F Y', $rl_updated ) ); ?></time>
						</span>
					<?php endif; ?>
					<span>
						<?php
						/* translators: %d: minuty */
						echo esc_html( sprintf( __( '%d min czytania', 'rajled' ), rl_post_reading_time( $rl_post ) ) );
						?>
					</span>
				</p>
			</header>

			<?php if ( has_post_thumbnail() ) : ?>
				<?php
				$rl_thumb = (int) get_post_thumbnail_id();
				$rl_alt   = (string) rl_field( 'rl_alt_okladki', $rl_id ) ?: (string) get_post_meta( $rl_thumb, '_wp_attachment_image_alt', true );
				$rl_cap   = (string) rl_field( 'rl_podpis_okladki', $rl_id );
				?>
				<figure class="rl-post__cover">
					<?php echo wp_get_attachment_image( $rl_thumb, 'rl-cover', false, array( 'alt' => $rl_alt, 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(min-width: 1280px) 1232px, 100vw' ) ); ?>
					<?php if ( $rl_cap ) : ?>
						<figcaption><?php echo esc_html( $rl_cap ); ?></figcaption>
					<?php endif; ?>
				</figure>
			<?php endif; ?>

			<div class="rl-post__layout">
				<div class="rl-post__main">
					<?php if ( $rl_lead ) : ?>
						<div class="rl-post__lead rl-prose"><?php echo wp_kses_post( rl_no_orphans( $rl_lead ) ); ?></div>
					<?php endif; ?>

					<?php if ( $rl_key ) : ?>
						<section class="rl-post__key" aria-labelledby="rl-key-h">
							<h2 id="rl-key-h"><?php esc_html_e( 'Najważniejsze w skrócie', 'rajled' ); ?></h2>
							<ul>
								<?php foreach ( $rl_key as $rl_k ) : ?>
									<li><?php echo esc_html( $rl_k ); ?></li>
								<?php endforeach; ?>
							</ul>
						</section>
					<?php endif; ?>

					<?php if ( count( $rl_toc ) > 1 ) : ?>
						<details class="rl-post__toc rl-post__toc--inline">
							<summary><?php esc_html_e( 'Spis treści', 'rajled' ); ?></summary>
							<ol>
								<?php foreach ( $rl_toc as $rl_t ) : ?>
									<li><a href="#<?php echo esc_attr( $rl_t['id'] ); ?>"><?php echo esc_html( $rl_t['title'] ); ?></a></li>
								<?php endforeach; ?>
							</ol>
						</details>
					<?php endif; ?>

					<div class="rl-post__body rl-prose">
						<?php echo $rl_sec['html']; // phpcs:ignore WordPress.Security.EscapeOutput -- treść wpisu po filtrze the_content ?>
					</div>

					<?php if ( $rl_gallery ) : ?>
						<section class="rl-post__gallery" aria-labelledby="rl-gal-h">
							<h2 id="rl-gal-h"><?php esc_html_e( 'Zdjęcia', 'rajled' ); ?></h2>
							<ul>
								<?php foreach ( $rl_gallery as $rl_img ) : ?>
									<li>
										<a href="<?php echo esc_url( (string) wp_get_attachment_image_url( $rl_img, 'full' ) ); ?>">
											<?php echo wp_get_attachment_image( $rl_img, 'rl-card', false, array( 'loading' => 'lazy', 'sizes' => '(min-width: 1000px) 260px, 50vw' ) ); ?>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						</section>
					<?php endif; ?>

					<?php if ( $rl_products ) : ?>
						<section class="rl-post__products" id="produkty" aria-labelledby="produkty-h">
							<h2 id="produkty-h"><?php esc_html_e( 'Produkty z poradnika', 'rajled' ); ?></h2>
							<ul class="rl-cards rl-post__grid">
								<?php foreach ( $rl_products as $rl_p ) : ?>
									<li><?php rl_part( 'product-card', array( 'product' => $rl_p, 'heading' => 'h3' ) ); ?></li>
								<?php endforeach; ?>
							</ul>
						</section>
					<?php endif; ?>

					<?php if ( $rl_kit ) : ?>
						<section class="rl-post__kit" aria-labelledby="rl-kit-h">
							<h2 id="rl-kit-h"><?php esc_html_e( 'Kup cały zestaw z poradnika', 'rajled' ); ?></h2>
							<form method="post" action="<?php echo esc_url( (string) get_permalink() ); ?>">
								<?php wp_nonce_field( 'rl_kit', 'rl_kit_nonce' ); ?>
								<ul>
									<?php foreach ( $rl_kit as $rl_row ) : ?>
										<?php
										$rl_kp = wc_get_product( is_object( $rl_row['produkt'] ) ? $rl_row['produkt']->ID : (int) $rl_row['produkt'] );
										if ( ! $rl_kp || ! $rl_kp->is_purchasable() ) {
											continue;
										}
										$rl_qty = max( 1, (int) ( $rl_row['ilosc'] ?? 1 ) );
										?>
										<li>
											<input type="hidden" name="rl_kit[<?php echo (int) $rl_kp->get_id(); ?>]" value="<?php echo (int) $rl_qty; ?>">
											<a href="<?php echo esc_url( $rl_kp->get_permalink() ); ?>"><?php echo esc_html( $rl_kp->get_name() ); ?></a>
											<span>× <?php echo (int) $rl_qty; ?></span>
											<strong><?php echo wp_kses_post( wc_price( (float) wc_get_price_to_display( $rl_kp ) * $rl_qty ) ); ?></strong>
										</li>
									<?php endforeach; ?>
								</ul>
								<button type="submit" name="rl_kit_add" value="1" class="rl-btn"><?php esc_html_e( 'Dodaj zestaw do koszyka', 'rajled' ); ?></button>
							</form>
						</section>
					<?php endif; ?>

					<?php if ( $rl_shopcats ) : ?>
						<nav class="rl-post__shop" aria-label="<?php esc_attr_e( 'Zobacz w sklepie', 'rajled' ); ?>">
							<p><?php esc_html_e( 'Zobacz w sklepie:', 'rajled' ); ?></p>
							<div class="rl-chips">
								<?php foreach ( $rl_shopcats as $rl_sc ) : ?>
									<a class="rl-chip" href="<?php echo esc_url( (string) get_term_link( $rl_sc ) ); ?>"><?php echo esc_html( $rl_sc->name ); ?></a>
								<?php endforeach; ?>
							</div>
						</nav>
					<?php endif; ?>

					<?php if ( $rl_faq_block ) : ?>
						<section class="rl-post__faq" id="faq" aria-labelledby="faq-h">
							<h2 id="faq-h"><?php esc_html_e( 'Najczęstsze pytania', 'rajled' ); ?></h2>
							<?php foreach ( $rl_faq as $rl_q ) : ?>
								<details class="rl-faq__item">
									<summary><?php echo esc_html( $rl_q['q'] ); ?></summary>
									<div class="rl-faq__a"><?php echo wp_kses_post( wpautop( esc_html( $rl_q['a'] ) ) ); ?></div>
								</details>
							<?php endforeach; ?>
						</section>
					<?php endif; ?>

					<?php
					$rl_cta_link = (string) ( ( $rl_cta['link'] ?? '' ) ?: rl_option( 'rl_link_dobor', '' ) );
					if ( $rl_cta_link ) :
						?>
						<aside class="rl-post__cta" aria-labelledby="rl-cta-h">
							<h2 id="rl-cta-h"><?php echo esc_html( ( $rl_cta['tytul'] ?? '' ) ?: __( 'Nie wiesz, co wybrać?', 'rajled' ) ); ?></h2>
							<p><?php echo esc_html( ( $rl_cta['tekst'] ?? '' ) ?: __( 'Odpowiedz na kilka pytań – podpowiemy oświetlenie, zasilacz i akcesoria do Twojego pomieszczenia.', 'rajled' ) ); ?></p>
							<a class="rl-btn" href="<?php echo esc_url( $rl_cta_link ); ?>"><?php echo esc_html( ( $rl_cta['przycisk'] ?? '' ) ?: __( 'Pomóż mi dobrać oświetlenie', 'rajled' ) ); ?> <span aria-hidden="true">→</span></a>
						</aside>
					<?php endif; ?>

					<?php if ( $rl_sources ) : ?>
						<section class="rl-post__sources" aria-labelledby="rl-src-h">
							<h2 id="rl-src-h"><?php esc_html_e( 'Źródła', 'rajled' ); ?></h2>
							<ol>
								<?php foreach ( $rl_sources as $rl_s ) : ?>
									<li>
										<?php if ( ! empty( $rl_s['url'] ) ) : ?>
											<a href="<?php echo esc_url( $rl_s['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $rl_s['tytul'] ); ?><span class="screen-reader-text"> <?php esc_html_e( '(otwiera się w nowej karcie)', 'rajled' ); ?></span></a>
										<?php else : ?>
											<?php echo esc_html( $rl_s['tytul'] ); ?>
										<?php endif; ?>
									</li>
								<?php endforeach; ?>
							</ol>
						</section>
					<?php endif; ?>

					<?php if ( $rl_author instanceof WP_Post ) : ?>
						<aside class="rl-post__author" aria-label="<?php esc_attr_e( 'Autor', 'rajled' ); ?>">
							<?php echo get_the_post_thumbnail( $rl_author, 'thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<div>
								<p class="rl-post__author-name"><a href="<?php echo esc_url( (string) get_permalink( $rl_author ) ); ?>"><?php echo esc_html( get_the_title( $rl_author ) ); ?></a></p>
								<?php $rl_fn = (string) rl_field( 'rl_funkcja', $rl_author->ID ); ?>
								<?php if ( $rl_fn ) : ?>
									<p class="rl-post__author-role"><?php echo esc_html( $rl_fn ); ?></p>
								<?php endif; ?>
								<?php $rl_kw = (string) rl_field( 'rl_kwalifikacje', $rl_author->ID ); ?>
								<?php if ( $rl_kw ) : ?>
									<p><?php echo esc_html( $rl_kw ); ?></p>
								<?php endif; ?>
							</div>
						</aside>
					<?php endif; ?>

					<?php if ( get_the_tags() ) : ?>
						<p class="rl-post__tags">
							<?php foreach ( get_the_tags() as $rl_tg ) : ?>
								<a href="<?php echo esc_url( get_tag_link( $rl_tg ) ); ?>">#<?php echo esc_html( $rl_tg->name ); ?></a>
							<?php endforeach; ?>
						</p>
					<?php endif; ?>
				</div>

				<?php if ( count( $rl_toc ) > 1 ) : ?>
					<aside class="rl-post__aside">
						<nav class="rl-post__toc" aria-label="<?php esc_attr_e( 'Spis treści', 'rajled' ); ?>">
							<p class="rl-post__toc-h"><?php esc_html_e( 'Spis treści', 'rajled' ); ?></p>
							<ol>
								<?php foreach ( $rl_toc as $rl_t ) : ?>
									<li><a href="#<?php echo esc_attr( $rl_t['id'] ); ?>"><?php echo esc_html( $rl_t['title'] ); ?></a></li>
								<?php endforeach; ?>
							</ol>
						</nav>
					</aside>
				<?php endif; ?>
			</div>
		</article>

		<?php $rl_related = rl_post_related( $rl_post ); ?>
		<?php if ( $rl_related ) : ?>
			<section class="rl-post__related" aria-labelledby="rl-rel-h">
				<h2 id="rl-rel-h"><?php esc_html_e( 'Czytaj dalej', 'rajled' ); ?></h2>
				<ul class="rl-blog__grid">
					<?php foreach ( $rl_related as $rl_r ) : ?>
						<li><?php rl_part( 'blog/card', array( 'post' => $rl_r, 'heading' => 'h3' ) ); ?></li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>
	</div>
	<?php
endwhile;

get_footer();
