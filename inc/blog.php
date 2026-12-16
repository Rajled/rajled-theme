<?php
/**
 * Blog („Poradnik”): pola wpisu z zapasem na stare pola (Elementor: tekst, wprowadzenie, galeria, faq_schema,
 * produkty_wskazane), sekcje i spis treści z H2, czas czytania, okruszki, FAQPage, wpisy ↔ produkty.
 * Docelowo dane przeniesie skrypt migracji; do tego czasu motyw czyta oba miejsca (nowe pola mają pierwszeństwo).
 */
defined( 'ABSPATH' ) || exit;

/** Czy bieżący widok to blog (lista, kategoria, tag albo wpis). */
function rl_is_blog_view(): bool {
	return is_home() || is_category() || is_tag() || is_singular( 'post' ) || is_page( 'poradnik' );
}

/** Adres listy poradników (strona wpisów WordPressa albo strona „Poradnik”). */
function rl_blog_url(): string {
	$page = (int) get_option( 'page_for_posts' );
	if ( $page ) {
		return (string) get_permalink( $page );
	}
	$p = get_page_by_path( 'poradnik' );
	return $p ? (string) get_permalink( $p ) : home_url( '/poradnik/' );
}

/** Wstęp (lead): rl_lead albo stare „wprowadzenie”. */
function rl_post_lead( int $id ): string {
	$lead = (string) rl_field( 'rl_lead', $id );
	if ( '' === trim( wp_strip_all_tags( $lead ) ) ) {
		$lead = wpautop( (string) get_post_meta( $id, 'wprowadzenie', true ) );
	}
	return trim( $lead );
}

/** Surowa treść wpisu: edytor albo stare pole „tekst”. */
function rl_post_body_raw( WP_Post $post ): string {
	$body = (string) $post->post_content;
	if ( '' === trim( wp_strip_all_tags( $body ) ) ) {
		$body = (string) get_post_meta( $post->ID, 'tekst', true );
	}
	return $body;
}

/**
 * Treść podzielona na sekcje po H2 (id z atrybutu albo z tekstu, unikalne) + spis treści.
 *
 * @return array{html:string, toc:array<int,array{id:string,title:string}>}
 */
function rl_post_sections( WP_Post $post ): array {
	$html  = (string) apply_filters( 'the_content', rl_post_body_raw( $post ) );
	$parts = preg_split( '#(<h2\b[^>]*>.*?</h2>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY );
	$out   = '';
	$toc   = array();
	$used  = array();
	$open  = false;
	foreach ( (array) $parts as $chunk ) {
		if ( preg_match( '#^<h2\b([^>]*)>(.*?)</h2>$#is', $chunk, $m ) ) {
			$title = trim( wp_strip_all_tags( $m[2] ) );
			$id    = preg_match( '#\bid=["\']([^"\']+)#', $m[1], $idm ) ? sanitize_title( $idm[1] ) : sanitize_title( $title );
			$id    = $id ?: 'sekcja';
			$base  = $id;
			for ( $i = 2; isset( $used[ $id ] ); $i++ ) {
				$id = $base . '-' . $i;
			}
			$used[ $id ] = true;
			$toc[]       = array( 'id' => $id, 'title' => $title );
			$out        .= ( $open ? '</section>' : '' ) . '<section class="rl-post__sec" id="' . esc_attr( $id ) . '" aria-labelledby="' . esc_attr( $id ) . '-h"><h2 id="' . esc_attr( $id ) . '-h">' . $m[2] . '</h2>';
			$open        = true;
		} else {
			$out .= $chunk;
		}
	}
	if ( $open ) {
		$out .= '</section>';
	}
	return array( 'html' => rl_no_orphans( $out ), 'toc' => $toc );
}

/** Twarde spacje po jednoliterowych słowach (polska typografia), poza znacznikami i script/style/code. */
function rl_no_orphans( string $html ): string {
	$parts = preg_split( '#(<(?:script|style|code|pre)\b.*?</(?:script|style|code|pre)>|<[^>]+>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	foreach ( (array) $parts as $i => $p ) {
		if ( '' !== $p && '<' !== $p[0] ) {
			$parts[ $i ] = preg_replace( '/(^|[\s(„;])([aiouwzAIOUWZ])\s+/u', '$1$2&nbsp;', $p );
		}
	}
	return implode( '', (array) $parts );
}

/** Czas czytania w minutach: pole albo liczony (lead + treść + FAQ, ok. 200 słów/min). */
function rl_post_reading_time( WP_Post $post ): int {
	$set = (int) rl_field( 'rl_czas_czytania', $post->ID );
	if ( $set > 0 ) {
		return $set;
	}
	$text = rl_post_lead( $post->ID ) . ' ' . rl_post_body_raw( $post );
	foreach ( rl_post_faq( $post->ID ) as $q ) {
		$text .= ' ' . $q['q'] . ' ' . $q['a'];
	}
	$words = count( preg_split( '/\s+/u', trim( wp_strip_all_tags( $text ) ) ) ?: array() );
	return max( 1, (int) ceil( $words / 200 ) );
}

/**
 * FAQ: repeater rl_faq albo stare faq_schema (gotowy JSON-LD FAQPage).
 *
 * @return array<int,array{q:string,a:string}>
 */
function rl_post_faq( int $id ): array {
	$out = array();
	foreach ( (array) rl_field( 'rl_faq', $id ) as $row ) {
		if ( is_array( $row ) && ! empty( $row['pytanie'] ) && ! empty( $row['odpowiedz'] ) ) {
			$out[] = array( 'q' => (string) $row['pytanie'], 'a' => (string) $row['odpowiedz'] );
		}
	}
	if ( $out ) {
		return $out;
	}
	$json = json_decode( (string) get_post_meta( $id, 'faq_schema', true ), true );
	foreach ( (array) ( $json['mainEntity'] ?? array() ) as $q ) {
		$a = $q['acceptedAnswer']['text'] ?? '';
		if ( ! empty( $q['name'] ) && $a ) {
			$out[] = array( 'q' => wp_strip_all_tags( (string) $q['name'] ), 'a' => wp_strip_all_tags( (string) $a ) );
		}
	}
	return $out;
}

/** Produkty z poradnika: rl_produkty albo stare produkty_wskazane; tylko opublikowane i widoczne. */
function rl_post_products( int $id, int $limit = 8 ): array {
	$ids = array_map( 'intval', (array) rl_field( 'rl_produkty', $id ) );
	if ( ! $ids ) {
		$ids = array_map( 'intval', (array) maybe_unserialize( get_post_meta( $id, 'produkty_wskazane', true ) ) );
	}
	$out = array();
	foreach ( array_filter( $ids ) as $pid ) {
		$p = wc_get_product( $pid );
		if ( $p && 'publish' === $p->get_status() && $p->is_visible() ) {
			$out[] = $p;
		}
		if ( count( $out ) >= $limit ) {
			break;
		}
	}
	return $out;
}

/** Zdjęcia ze starej galerii wpisu (ID załączników). */
function rl_post_gallery( int $id ): array {
	$ids = array_map( 'intval', (array) maybe_unserialize( get_post_meta( $id, 'galeria', true ) ) );
	return array_values( array_filter( $ids, fn( $a ) => $a && wp_attachment_is_image( $a ) ) );
}

/** Główna kategoria: z Rank Math, inaczej pierwsza. */
function rl_post_primary_category( int $id ): ?WP_Term {
	$pc = (int) get_post_meta( $id, 'rank_math_primary_category', true );
	if ( $pc ) {
		$t = get_term( $pc, 'category' );
		if ( $t instanceof WP_Term ) {
			return $t;
		}
	}
	$cats = get_the_category( $id );
	return $cats ? $cats[0] : null;
}

/** Powiązane wpisy: rl_powiazane albo najnowsze z głównej kategorii. */
function rl_post_related( WP_Post $post, int $limit = 3 ): array {
	$ids = array_map( 'intval', (array) rl_field( 'rl_powiazane', $post->ID ) );
	if ( $ids ) {
		return get_posts( array( 'post__in' => $ids, 'orderby' => 'post__in', 'numberposts' => $limit, 'ignore_sticky_posts' => true ) );
	}
	$cat  = rl_post_primary_category( $post->ID );
	$args = array( 'numberposts' => $limit, 'post__not_in' => array( $post->ID ), 'ignore_sticky_posts' => true );
	if ( $cat ) {
		$args['cat'] = $cat->term_id;
	}
	$posts = get_posts( $args );
	if ( count( $posts ) < $limit && $cat ) {
		unset( $args['cat'] );
		$args['post__not_in'] = array_merge( array( $post->ID ), wp_list_pluck( $posts, 'ID' ) );
		$args['numberposts']  = $limit - count( $posts );
		$posts                = array_merge( $posts, get_posts( $args ) );
	}
	return $posts;
}

/** Krótki opis wpisu do kafelka: wypis albo początek leadu. */
function rl_post_excerpt( WP_Post $post, int $chars = 150 ): string {
	$text = has_excerpt( $post ) ? $post->post_excerpt : wp_strip_all_tags( rl_post_lead( $post->ID ) );
	$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
	if ( mb_strlen( $text ) <= $chars ) {
		return $text;
	}
	$cut = mb_substr( $text, 0, $chars );
	$sp  = mb_strrpos( $cut, ' ' );
	return rtrim( $sp ? mb_substr( $cut, 0, $sp ) : $cut, " ,.;:–-" ) . '…'; // cięcie na granicy słowa
}

/** Data aktualizacji do pokazania („Zaktualizowano”): pole albo modyfikacja > 7 dni po publikacji. */
function rl_post_updated( WP_Post $post ): ?int {
	$field = (string) rl_field( 'rl_data_aktualizacji', $post->ID );
	if ( $field ) {
		$ts = strtotime( $field );
		return $ts ?: null;
	}
	$pub = (int) get_post_time( 'U', true, $post );
	$mod = (int) get_post_modified_time( 'U', true, $post );
	return $mod > $pub + 7 * DAY_IN_SECONDS ? $mod : null;
}

/**
 * Poradniki wskazujące produkt (rl_produkty albo stare produkty_wskazane), najnowsze najpierw.
 *
 * @return WP_Post[]
 */
function rl_product_guides( int $product_id, int $limit = 3 ): array {
	$key  = 'rl_guides_' . $product_id;
	$ids  = get_transient( $key );
	if ( ! is_array( $ids ) ) {
		$like = '"' . $product_id . '"';
		$q    = new WP_Query(
			array(
				'post_type'           => 'post',
				'posts_per_page'      => $limit,
				'fields'              => 'ids',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
				'meta_query'          => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- wynik w pamięci podręcznej (12 h)
					'relation' => 'OR',
					array( 'key' => 'rl_produkty', 'value' => $like, 'compare' => 'LIKE' ),
					array( 'key' => 'produkty_wskazane', 'value' => $like, 'compare' => 'LIKE' ),
				),
			)
		);
		$ids = array_map( 'intval', $q->posts );
		set_transient( $key, $ids, 12 * HOUR_IN_SECONDS );
	}
	return $ids ? get_posts( array( 'post__in' => $ids, 'orderby' => 'post__in', 'numberposts' => $limit ) ) : array();
}

/* Zmiana wpisu – świeże powiązania poradników z produktami. */
add_action( 'save_post_post', function ( $post_id ) {
	$ids = array_merge(
		array_map( 'intval', (array) get_post_meta( $post_id, 'rl_produkty', true ) ),
		array_map( 'intval', (array) maybe_unserialize( get_post_meta( $post_id, 'produkty_wskazane', true ) ) )
	);
	foreach ( array_filter( $ids ) as $pid ) {
		delete_transient( 'rl_guides_' . $pid );
	}
} );

/* Style bloga. */
add_action( 'wp_enqueue_scripts', function () {
	if ( rl_is_blog_view() || ( function_exists( 'is_product' ) && is_product() ) ) { // karta produktu: „Poradniki do tego produktu”
		wp_enqueue_style( 'rajled-blog', RAJLED_URI . '/assets/css/blog.css', array( 'rajled-components' ), rl_asset_ver( 'assets/css/blog.css' ) );
	}
}, 20 );

/* Lista poradników: 12 na stronę (także kategorie i tagi). */
add_action( 'pre_get_posts', function ( WP_Query $q ) {
	if ( ! is_admin() && $q->is_main_query() && ( $q->is_home() || $q->is_category() || $q->is_tag() ) ) {
		$q->set( 'posts_per_page', 12 );
	}
} );

/* FAQPage z pól wpisu (Rank Math wypisuje BlogPosting; stare faq_schema drukował szablon Elementora). */
add_action( 'wp_head', function () {
	if ( ! is_singular( 'post' ) ) {
		return;
	}
	$faq = rl_post_faq( (int) get_queried_object_id() );
	if ( ! $faq ) {
		return;
	}
	$data = array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => array_map(
			fn( $q ) => array(
				'@type'          => 'Question',
				'name'           => $q['q'],
				'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $q['a'] ),
			),
			$faq
		),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}, 30 );

/** Wstęp listy poradników (filtr dla redakcji; docelowo pole w ustawieniach motywu). */
function rl_blog_intro(): string {
	return (string) apply_filters( 'rajled/blog/intro', __( 'Jak dobrać światło do pomieszczenia, zasilacz do taśmy LED czy oprawę do ogrodu – praktyczne porady z parametrami i gotowymi zestawami produktów.', 'rajled' ) );
}
