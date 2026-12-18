<?php
/**
 * Blog („Poradnik”): pola wpisu z zapasem na stare pola (Elementor: tekst, wprowadzenie, galeria, faq_schema,
 * produkty_wskazane), sekcje i spis treści z H2, czas czytania, okruszki, FAQPage, wpisy ↔ produkty.
 * Docelowo dane przeniesie skrypt migracji; do tego czasu motyw czyta oba miejsca (nowe pola mają pierwszeństwo).
 */
defined( 'ABSPATH' ) || exit;

/** Czy bieżący widok to blog (lista, kategoria, tag albo wpis). */
function rl_is_blog_view(): bool {
	return is_home() || is_category() || is_tag() || is_author() || is_singular( 'post' ) || is_page( 'poradnik' );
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

/**
 * Czy treść z edytora jest pusta albo jest zaślepką (np. „Test”), a pełny tekst siedzi w starym polu „tekst”.
 * Z tej samej reguły korzysta migracja (wp rajled migracja).
 */
function rl_post_content_is_placeholder( string $content, string $legacy ): bool {
	$plain  = static fn( string $s ): string => trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', html_entity_decode( wp_strip_all_tags( $s ), ENT_QUOTES, 'UTF-8' ) ) );
	$text   = $plain( $content );
	$legacy = $plain( $legacy );
	return '' === $text || ( mb_strlen( $text ) < 40 && mb_strlen( $legacy ) > 200 );
}

/** Surowa treść wpisu: edytor albo stare pole „tekst”. */
function rl_post_body_raw( WP_Post $post ): string {
	$body   = (string) $post->post_content;
	$legacy = (string) get_post_meta( $post->ID, 'tekst', true );
	if ( '' !== $legacy && rl_post_content_is_placeholder( $body, $legacy ) ) {
		$body = $legacy;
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
	$ids = array_filter( array_map( 'intval', (array) rl_field( 'rl_produkty', $id ) ) );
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

/** Galeria wpisu: rl_galeria albo stare „galeria” (ID załączników). */
function rl_post_gallery( int $id ): array {
	$ids = array_map( 'intval', (array) rl_field( 'rl_galeria', $id ) );
	if ( ! array_filter( $ids ) ) {
		$ids = array_map( 'intval', (array) maybe_unserialize( get_post_meta( $id, 'galeria', true ) ) );
	}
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
	$ids = array_filter( array_map( 'intval', (array) rl_field( 'rl_powiazane', $post->ID ) ) );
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
	if ( ! is_admin() && $q->is_main_query() && ( $q->is_home() || $q->is_category() || $q->is_tag() || $q->is_author() ) ) {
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

/* ---------- Doradcy (autorzy poradników) = użytkownicy z profilem eksperta ---------- */

/** Czy użytkownik jest doradcą Rajled (pole „Doradca Rajled” na profilu). */
function rl_is_advisor( int $user_id ): bool {
	return $user_id && (bool) get_user_meta( $user_id, 'rl_doradca', true );
}

/** Autor wpisu: pole rl_autor albo autor wpisu, jeśli jest doradcą; inaczej brak („Zespół Rajled”). */
function rl_post_expert( WP_Post $post ): ?WP_User {
	$uid = (int) rl_field( 'rl_autor', $post->ID );
	if ( ! $uid && rl_is_advisor( (int) $post->post_author ) ) {
		$uid = (int) $post->post_author;
	}
	$user = $uid ? get_userdata( $uid ) : false;
	return $user instanceof WP_User ? $user : null;
}

/** Dane doradcy do wyświetlenia i schema Person. */
function rl_expert_data( WP_User $user ): array {
	$profiles = array();
	foreach ( (array) rl_field( 'rl_profile', 'user_' . $user->ID ) as $row ) {
		$url = is_array( $row ) ? (string) ( $row['url'] ?? reset( $row ) ) : '';
		if ( $url && wp_http_validate_url( $url ) ) {
			$profiles[] = $url;
		}
	}
	return array(
		'name'     => trim( (string) $user->first_name ) ?: $user->display_name, // samo imię (także w schema Person)
		'role'     => (string) rl_field( 'rl_funkcja', 'user_' . $user->ID ),
		'quals'    => (string) rl_field( 'rl_kwalifikacje', 'user_' . $user->ID ),
		'bio'      => (string) get_user_meta( $user->ID, 'description', true ),
		'avatar'   => (int) rl_field( 'rl_avatar', 'user_' . $user->ID ),
		'url'      => get_author_posts_url( $user->ID ),
		'profiles' => $profiles,
	);
}

/** Zdjęcie doradcy: pole rl_avatar albo Gravatar. */
function rl_expert_avatar( WP_User $user, int $size = 64 ): string {
	$img = (int) rl_field( 'rl_avatar', 'user_' . $user->ID );
	if ( $img ) {
		return wp_get_attachment_image( $img, 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy', 'width' => $size, 'height' => $size ) );
	}
	return (string) get_avatar( $user->ID, $size, '', '', array( 'loading' => 'lazy' ) );
}

/* Pole „Autor (doradca)” we wpisie: tylko doradcy. */
add_filter( 'acf/fields/user/query/name=rl_autor', function ( $args ) {
	$args['meta_query'] = array( array( 'key' => 'rl_doradca', 'value' => '1' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- lista w panelu
	return $args;
} );

/* Strona autora: tylko doradcy mają publiczny profil (inne konta – 404, bez ujawniania loginów). */
add_action( 'template_redirect', function () {
	if ( is_author() && ! rl_is_advisor( (int) get_queried_object_id() ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
	}
} );

/* ---------- Dane strukturalne wpisu: BlogPosting + BreadcrumbList (Rank Math: bez dublowania) ---------- */

add_filter( 'rank_math/json_ld', function ( $data ) {
	if ( ! is_singular( 'post' ) || ! is_array( $data ) ) {
		return $data;
	}
	foreach ( $data as $key => $entity ) {
		$type = (array) ( $entity['@type'] ?? array() );
		if ( array_intersect( $type, array( 'Article', 'BlogPosting', 'NewsArticle', 'BreadcrumbList', 'FAQPage' ) ) ) {
			unset( $data[ $key ] ); // generuje motyw (inc/blog.php)
		}
	}
	return $data;
}, 99 );

add_action( 'wp_head', function () {
	if ( ! is_singular( 'post' ) ) {
		return;
	}
	$post = get_post();
	if ( ! $post ) {
		return;
	}
	$url     = (string) get_permalink( $post );
	$cat     = rl_post_primary_category( $post->ID );
	$lead    = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( rl_post_lead( $post->ID ) ) ) );
	$updated = rl_post_updated( $post ) ?: (int) get_post_modified_time( 'U', true, $post );
	$words   = count( preg_split( '/\s+/u', trim( wp_strip_all_tags( rl_post_body_raw( $post ) ) ) ) ?: array() );
	$org     = array(
		'@type' => 'Organization',
		'@id'   => home_url( '/#organization' ),
		'name'  => (string) ( rl_option( 'rl_firma', '' ) ?: get_bloginfo( 'name' ) ),
		'url'   => home_url( '/' ),
	);
	$logo = (int) rl_option( 'rl_logo_jasne', 0 );
	if ( rl_logo_variant() ) {
		$org['logo'] = array( '@type' => 'ImageObject', 'url' => rl_logo_file_url() );
	} elseif ( $logo && ( $src = wp_get_attachment_image_src( $logo, 'full' ) ) ) {
		$org['logo'] = array( '@type' => 'ImageObject', 'url' => $src[0], 'width' => $src[1], 'height' => $src[2] );
	}
	$expert = rl_post_expert( $post );
	if ( $expert ) {
		$e      = rl_expert_data( $expert );
		$author = array_filter(
			array(
				'@type'       => 'Person',
				'@id'         => $e['url'] . '#person',
				'name'        => $e['name'],
				'url'         => $e['url'],
				'jobTitle'    => $e['role'],
				'description' => $e['quals'] ?: wp_strip_all_tags( $e['bio'] ),
				'image'       => $e['avatar'] ? (string) wp_get_attachment_image_url( $e['avatar'], 'thumbnail' ) : '',
				'sameAs'      => $e['profiles'],
				'worksFor'    => array( '@id' => $org['@id'] ),
			)
		);
	} else {
		$author = array( '@id' => $org['@id'] );
	}
	$article = array(
		'@type'            => 'BlogPosting',
		'@id'              => $url . '#article',
		'mainEntityOfPage' => $url,
		'url'              => $url,
		'headline'         => wp_strip_all_tags( get_the_title( $post ) ),
		'description'      => (string) ( get_post_meta( $post->ID, 'rank_math_description', true ) ?: rl_post_excerpt( $post, 160 ) ),
		'abstract'         => $lead,
		'datePublished'    => get_post_time( 'c', true, $post ),
		'dateModified'     => gmdate( 'c', $updated ),
		'author'           => $author,
		'publisher'        => array( '@id' => $org['@id'] ),
		'inLanguage'       => 'pl-PL',
		'wordCount'        => $words,
		'isPartOf'         => array( '@type' => 'Blog', '@id' => rl_blog_url() . '#blog', 'name' => __( 'Poradnik Rajled', 'rajled' ), 'url' => rl_blog_url() ),
	);
	if ( has_post_thumbnail( $post ) && ( $img = wp_get_attachment_image_src( (int) get_post_thumbnail_id( $post ), 'full' ) ) ) {
		$article['image'] = array( '@type' => 'ImageObject', 'url' => $img[0], 'width' => $img[1], 'height' => $img[2] );
	}
	if ( $cat ) {
		$article['articleSection'] = $cat->name;
	}
	$tags = get_the_tags( $post->ID );
	if ( $tags ) {
		$article['keywords'] = implode( ', ', wp_list_pluck( $tags, 'name' ) );
	}
	$cites = array();
	foreach ( (array) rl_field( 'rl_zrodla', $post->ID ) as $row ) {
		if ( is_array( $row ) && ! empty( $row['tytul'] ) ) {
			$cites[] = array_filter( array( '@type' => 'CreativeWork', 'name' => (string) $row['tytul'], 'url' => (string) ( $row['url'] ?? '' ) ) );
		}
	}
	if ( $cites ) {
		$article['citation'] = $cites;
	}
	$about = array();
	foreach ( rl_post_products( $post->ID, 8 ) as $p ) {
		$about[] = array( '@type' => 'Product', 'name' => $p->get_name(), 'url' => $p->get_permalink() );
	}
	if ( $about ) {
		$article['mentions'] = $about;
	}
	$crumbs = array(
		array( home_url( '/' ), __( 'Strona główna', 'rajled' ) ),
		array( rl_blog_url(), __( 'Poradnik', 'rajled' ) ),
	);
	if ( $cat ) {
		$crumbs[] = array( (string) get_category_link( $cat ), $cat->name );
	}
	$crumbs[] = array( $url, wp_strip_all_tags( get_the_title( $post ) ) );
	$list     = array();
	foreach ( $crumbs as $i => $c ) {
		$list[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[1], 'item' => $c[0] );
	}
	$graph = array(
		'@context' => 'https://schema.org',
		'@graph'   => array(
			$article,
			$org,
			array( '@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $list ),
		),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}, 30 );

/* ---------- Adresy profili doradców: /doradca/imię/ (bez nazwiska i loginu) ---------- */

/**
 * Mapa adres → ID doradcy (imię; przy powtórce imienia -2, -3 wg kolejności kont).
 *
 * @return array<string,int>
 */
function rl_advisor_slugs(): array {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}
	$map   = array();
	$users = get_users( array( 'meta_key' => 'rl_doradca', 'meta_value' => '1', 'orderby' => 'ID', 'order' => 'ASC', 'fields' => array( 'ID', 'display_name' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- kilka kont
	foreach ( $users as $u ) {
		$base = sanitize_title( (string) get_user_meta( (int) $u->ID, 'first_name', true ) ?: (string) $u->display_name ) ?: 'doradca';
		$slug = $base;
		for ( $i = 2; isset( $map[ $slug ] ); $i++ ) {
			$slug = $base . '-' . $i;
		}
		$map[ $slug ] = (int) $u->ID;
	}
	return $map;
}

add_action( 'init', function () {
	add_rewrite_rule( '^doradca/([^/]+)/page/([0-9]+)/?$', 'index.php?rl_doradca=$matches[1]&paged=$matches[2]', 'top' );
	add_rewrite_rule( '^doradca/([^/]+)/?$', 'index.php?rl_doradca=$matches[1]', 'top' );
	if ( get_option( 'rl_rewrite_ver' ) !== '1' ) { // jednorazowe odświeżenie reguł po wdrożeniu
		flush_rewrite_rules( false );
		update_option( 'rl_rewrite_ver', '1', false );
	}
} );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'rl_doradca';
	return $vars;
} );

/* /doradca/imię/ → archiwum autora (author.php). Nieznane imię → 404. */
add_action( 'parse_request', function ( WP $wp ) {
	if ( empty( $wp->query_vars['rl_doradca'] ) ) {
		return;
	}
	$map = rl_advisor_slugs();
	$uid = $map[ sanitize_title( (string) $wp->query_vars['rl_doradca'] ) ] ?? 0;
	unset( $wp->query_vars['rl_doradca'] );
	if ( $uid ) {
		$wp->query_vars['author'] = $uid;
	} else {
		$wp->query_vars['error'] = '404';
	}
} );

/* Linki do autora: doradcy → /doradca/imię/. */
add_filter( 'author_link', function ( $link, $author_id ) {
	$slug = array_search( (int) $author_id, rl_advisor_slugs(), true );
	return false === $slug ? $link : home_url( user_trailingslashit( 'doradca/' . $slug ) );
}, 10, 2 );

/* Stare /author/login/ doradcy → 301 na nowy adres. */
add_action( 'template_redirect', function () {
	if ( ! is_author() || false !== strpos( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/doradca/' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return;
	}
	$uid = (int) get_queried_object_id();
	if ( rl_is_advisor( $uid ) ) {
		$paged = (int) get_query_var( 'paged' );
		$url   = get_author_posts_url( $uid );
		wp_safe_redirect( $paged > 1 ? trailingslashit( $url ) . 'page/' . $paged . '/' : $url, 301 );
		exit;
	}
}, 5 );

/* WooCommerce blokuje strony autorów z rolą „Klient” – doradcą może być też klient; ochronę innych kont daje 404 wyżej. */
add_action( 'init', function () {
	remove_action( 'template_redirect', 'wc_disable_author_archives_for_customers', 10 );
}, 20 );

/** ID poradników doradcy: przypisane polem „Autor (doradca)” albo napisane przez niego bez innego doradcy w polu. */
function rl_advisor_post_ids( int $uid ): array {
	$by_field = get_posts( array( 'post_type' => 'post', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => 'rl_autor', 'meta_value' => $uid ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	$own      = get_posts(
		array(
			'post_type'   => 'post',
			'numberposts' => -1,
			'fields'      => 'ids',
			'author'      => $uid,
			'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'relation' => 'OR',
				array( 'key' => 'rl_autor', 'compare' => 'NOT EXISTS' ),
				array( 'key' => 'rl_autor', 'value' => '' ),
			),
		)
	);
	return array_values( array_unique( array_map( 'intval', array_merge( $by_field, $own ) ) ) );
}

/* Tytuł strony doradcy: samo imię (zamiast nazwy konta z nazwiskiem) – WordPress i Rank Math. */
function rl_advisor_title(): string {
	$e = rl_expert_data( get_queried_object() );
	return trim( $e['name'] . ( $e['role'] ? ' – ' . $e['role'] : '' ) ) . ' | ' . get_bloginfo( 'name' );
}
add_filter( 'pre_get_document_title', function ( $title ) {
	return is_author() && get_queried_object() instanceof WP_User ? rl_advisor_title() : $title;
}, 99 );
add_filter( 'rank_math/frontend/title', function ( $title ) {
	return is_author() && get_queried_object() instanceof WP_User ? rl_advisor_title() : $title;
}, 99 );
add_filter( 'rank_math/opengraph/facebook/og_title', function ( $title ) {
	return is_author() && get_queried_object() instanceof WP_User ? rl_advisor_title() : $title;
}, 99 );
/* Rank Math na stronie autora: bez własnego ProfilePage/Person (pełna nazwa konta) – generuje author.php. */
add_filter( 'rank_math/json_ld', function ( $data ) {
	if ( is_author() && is_array( $data ) ) {
		foreach ( $data as $key => $entity ) {
			if ( array_intersect( (array) ( $entity['@type'] ?? array() ), array( 'ProfilePage', 'Person', 'CollectionPage' ) ) ) {
				unset( $data[ $key ] );
			}
		}
	}
	return $data;
}, 99 );
/* Pełna nazwa konta nie trafia do kodu stron: bez kanału RSS autora, bez klasy author-{login} w <body>. */
add_filter( 'feed_links_extra_show_author_feed', '__return_false' );
add_filter( 'body_class', function ( $classes ) {
	return is_author() ? array_values( array_filter( $classes, fn( $c ) => 0 !== strpos( $c, 'author-' ) ) ) : $classes;
}, 99 );

/* Rank Math „Napisane przez” (twitter:data1): we wpisie doradca z imienia albo „Zespół Rajled”, na profilu samo imię. */
add_filter( 'rank_math/opengraph/slack_enhanced_data', function ( $data ) {
	if ( ! is_array( $data ) ) {
		return $data;
	}
	if ( is_singular( 'post' ) ) {
		$post   = get_post();
		$expert = $post ? rl_post_expert( $post ) : null;
		$full   = $post ? (string) get_the_author_meta( 'display_name', (int) $post->post_author ) : '';
		$name   = $expert ? rl_expert_data( $expert )['name'] : __( 'Zespół Rajled', 'rajled' );
	} elseif ( is_author() && get_queried_object() instanceof WP_User ) {
		$full = get_queried_object()->display_name;
		$name = rl_expert_data( get_queried_object() )['name'];
	} else {
		return $data;
	}
	foreach ( $data as $label => $value ) {
		if ( $full && $value === $full ) {
			$data[ $label ] = $name;
		}
	}
	return $data;
}, 99 );
