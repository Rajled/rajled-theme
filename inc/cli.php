<?php
/**
 * Polecenia WP-CLI motywu – przełączenie z Elementora.
 *
 *   wp rajled eksport-ustawien [<plik>]
 *       Zapisuje do pliku JSON wszystko, co ustawiono w panelu dla motywu: ustawienia motywu (rl_*),
 *       pola rl_* wpisów, stron, kategorii i użytkowników (doradcy), lokalizacje menu, stronę główną i stronę wpisów.
 *
 *   wp rajled migracja [--ustawienia=<plik>] [--krok=<kroki>] [--wykonaj]
 *       Bez --wykonaj: PRÓBA – tylko raport, baza bez zmian.
 *       Kroki: ustawienia, czytanie, menu, wpisy, strony (domyślnie wszystkie).
 *       Uzupełnia tylko puste pola (stare pola zostają jako kopia). Każdy zapis trafia do pliku cofania.
 *
 *   wp rajled cofnij <plik>
 *       Przywraca stan sprzed migracji z pliku cofania.
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

final class Rajled_CLI {

	/** Pola wpisu, które wypełnia krok „wpisy” (nie trafiają do eksportu ustawień). */
	private const POLA_Z_MIGRACJI = '/^_?rl_(lead|faq|produkty|galeria)(_|$)/';

	/** Strony wyłączane przy przełączeniu (slug). */
	private const STRONY_DO_SZKICU = array( 'test' );

	/** Pozycja dodawana do menu stopki „Firma”: slug strony. */
	private const MENU_FIRMA_STRONY = array( 'kontakt' );

	private bool $zapis = false;

	/** @var array<int,array<string,string>> */
	private array $raport = array();

	/** @var array<int,array<string,mixed>> */
	private array $cofanie = array();

	/** @var array<string,mixed> */
	private array $ustawienia = array();

	/** @var array<int,int> */
	private array $produkty_poradnikow = array();

	/* ------------------------------------------------------------------ eksport */

	/**
	 * Eksport ustawień motywu ze stagingu.
	 *
	 * ## OPTIONS
	 *
	 * [<plik>]
	 * : Ścieżka pliku JSON. Domyślnie ~/rajled-ustawienia-RRRRMMDD-GGMM.json.
	 *
	 * @subcommand eksport-ustawien
	 */
	public function eksport_ustawien( $args ) {
		global $wpdb;
		$plik = $args[0] ?? $this->katalog_domowy() . '/rajled-ustawienia-' . gmdate( 'Ymd-Hi' ) . '.json';

		$dane = array(
			'wersja'  => 1,
			'zrodlo'  => home_url(),
			'data'    => gmdate( 'c' ),
			'opcje'   => array(),
			'meta'    => array( 'post' => array(), 'term' => array(), 'user' => array() ),
			'menu'    => array(),
			'czytanie' => array(
				'show_on_front'  => (string) get_option( 'show_on_front' ),
				'page_on_front'  => (string) get_post_field( 'post_name', (int) get_option( 'page_on_front' ) ),
				'page_for_posts' => (string) get_post_field( 'post_name', (int) get_option( 'page_for_posts' ) ),
			),
		);

		$like1 = $wpdb->esc_like( 'options_rl_' ) . '%';
		$like2 = $wpdb->esc_like( '_options_rl_' ) . '%';
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s ORDER BY option_name", $like1, $like2 ) ) as $r ) {
			$dane['opcje'][ $r->option_name ] = $r->option_value;
		}

		$k1 = $wpdb->esc_like( 'rl_' ) . '%';
		$k2 = $wpdb->esc_like( '_rl_' ) . '%';

		$wiersze = $wpdb->get_results( $wpdb->prepare(
			"SELECT m.post_id id, m.meta_key k, m.meta_value v, p.post_type t, p.post_name n FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id
			 WHERE ( m.meta_key LIKE %s OR m.meta_key LIKE %s ) AND p.post_type NOT IN ( 'revision', 'nav_menu_item', 'shop_order', 'shop_order_placehold' ) AND p.post_status <> 'auto-draft'
			 ORDER BY m.post_id, m.meta_key",
			$k1, $k2
		) );
		$pominiete = 0;
		foreach ( $wiersze as $r ) {
			// Pola wpisów wyliczane przez migrację ze starych pól – na produkcji liczone z jej własnych (aktualnych) danych.
			if ( 'post' === $r->t && preg_match( self::POLA_Z_MIGRACJI, $r->k ) ) {
				++$pominiete;
				continue;
			}
			$dane['meta']['post'][ $r->id ]['_kto']         = array( 'typ' => $r->t, 'slug' => $r->n );
			$dane['meta']['post'][ $r->id ]['pola'][ $r->k ] = $r->v;
		}

		$wiersze = $wpdb->get_results( $wpdb->prepare(
			"SELECT m.term_id id, m.meta_key k, m.meta_value v, tt.taxonomy t, t.slug n FROM {$wpdb->termmeta} m
			 JOIN {$wpdb->terms} t ON t.term_id = m.term_id JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = m.term_id
			 WHERE m.meta_key LIKE %s OR m.meta_key LIKE %s ORDER BY m.term_id, m.meta_key",
			$k1, $k2
		) );
		foreach ( $wiersze as $r ) {
			$dane['meta']['term'][ $r->id ]['_kto']         = array( 'typ' => $r->t, 'slug' => $r->n );
			$dane['meta']['term'][ $r->id ]['pola'][ $r->k ] = $r->v;
		}

		$wiersze = $wpdb->get_results( $wpdb->prepare(
			"SELECT m.user_id id, m.meta_key k, m.meta_value v, u.user_login n FROM {$wpdb->usermeta} m JOIN {$wpdb->users} u ON u.ID = m.user_id
			 WHERE m.meta_key LIKE %s OR m.meta_key LIKE %s ORDER BY m.user_id, m.meta_key",
			$k1, $k2
		) );
		foreach ( $wiersze as $r ) {
			$dane['meta']['user'][ $r->id ]['_kto']         = array( 'typ' => 'user', 'slug' => $r->n );
			$dane['meta']['user'][ $r->id ]['pola'][ $r->k ] = $r->v;
		}

		foreach ( (array) get_theme_mod( 'nav_menu_locations', array() ) as $miejsce => $menu_id ) {
			$menu = wp_get_nav_menu_object( (int) $menu_id );
			if ( $menu ) {
				$dane['menu'][ $miejsce ] = $menu->name;
			}
		}

		if ( false === file_put_contents( $plik, wp_json_encode( $dane, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) ) {
			WP_CLI::error( "Nie można zapisać pliku: $plik" );
		}
		chmod( $plik, 0600 );
		WP_CLI::success( sprintf(
			'Zapisano %s: opcje %d, wpisy/strony %d, kategorie %d, użytkownicy %d, menu %d (pominięte pola z migracji wpisów: %d).',
			$plik,
			count( $dane['opcje'] ),
			count( $dane['meta']['post'] ),
			count( $dane['meta']['term'] ),
			count( $dane['meta']['user'] ),
			count( $dane['menu'] ),
			$pominiete
		) );
	}

	/* ------------------------------------------------------------------ migracja */

	/**
	 * Migracja danych przy przełączeniu na motyw Rajled.
	 *
	 * ## OPTIONS
	 *
	 * [--ustawienia=<plik>]
	 * : Plik z `wp rajled eksport-ustawien` (ze stagingu).
	 *
	 * [--krok=<kroki>]
	 * : Lista kroków po przecinku: ustawienia, czytanie, menu, wpisy, strony.
	 *
	 * [--wykonaj]
	 * : Zapisz zmiany. Bez tej opcji tylko raport.
	 */
	public function migracja( $args, $assoc ) {
		if ( ! function_exists( 'update_field' ) ) {
			WP_CLI::error( 'ACF PRO nie jest aktywny.' );
		}
		if ( 'rajled' !== get_template() ) {
			WP_CLI::error( 'Aktywny motyw nie jest motywem Rajled – lokalizacje menu zapisałyby się w innym motywie.' );
		}

		$this->zapis = ! empty( $assoc['wykonaj'] );

		if ( ! empty( $assoc['ustawienia'] ) ) {
			$json = file_get_contents( (string) $assoc['ustawienia'] );
			$this->ustawienia = is_string( $json ) ? (array) json_decode( $json, true ) : array();
			if ( 1 !== (int) ( $this->ustawienia['wersja'] ?? 0 ) ) {
				WP_CLI::error( 'Nieprawidłowy plik ustawień.' );
			}
			WP_CLI::log( sprintf( 'Ustawienia z: %s (%s)', $this->ustawienia['zrodlo'] ?? '?', $this->ustawienia['data'] ?? '?' ) );
		}

		$wszystkie = array( 'ustawienia', 'czytanie', 'menu', 'wpisy', 'strony' );
		$kroki     = $wszystkie;
		if ( ! empty( $assoc['krok'] ) ) {
			$kroki = array_values( array_intersect( $wszystkie, array_map( 'trim', explode( ',', (string) $assoc['krok'] ) ) ) );
			if ( ! $kroki ) {
				WP_CLI::error( 'Nieznany krok. Dostępne: ' . implode( ', ', $wszystkie ) );
			}
		}

		WP_CLI::log( $this->zapis ? 'TRYB: ZAPIS' : 'TRYB: PRÓBA – baza bez zmian (zapis: --wykonaj)' );

		foreach ( $kroki as $krok ) {
			$this->raport = array();
			$this->{'krok_' . $krok}();
			WP_CLI::log( "\n== " . $krok );
			if ( $this->raport ) {
				WP_CLI\Utils\format_items( 'table', $this->raport, array( 'obiekt', 'pole', 'akcja', 'szczegoly' ) );
				$licz = array_count_values( array_column( $this->raport, 'akcja' ) );
				WP_CLI::log( implode( ', ', array_map( fn( $a, $n ) => "$a: $n", array_keys( $licz ), $licz ) ) );
			} else {
				WP_CLI::log( '(nic do zrobienia)' );
			}
		}

		if ( $this->zapis ) {
			foreach ( array_unique( $this->produkty_poradnikow ) as $pid ) {
				delete_transient( 'rl_guides_' . $pid );
			}
			if ( $this->cofanie ) {
				$plik = $this->katalog_domowy() . '/rajled-cofanie-' . gmdate( 'Ymd-His' ) . '.json';
				file_put_contents( $plik, wp_json_encode( array( 'zrodlo' => home_url(), 'data' => gmdate( 'c' ), 'operacje' => $this->cofanie ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
				chmod( $plik, 0600 );
				WP_CLI::success( sprintf( 'Zapisano zmiany: %d. Plik cofania: %s', count( $this->cofanie ), $plik ) );
			} else {
				WP_CLI::success( 'Brak zmian do zapisania.' );
			}
		}

		WP_CLI::log( "\nRęcznie przy przełączeniu: wyłączyć Elementor, Elementor Pro, CartSuite i adwebs-fix-myaccount-br; menu kategorii: tools/setup-menu-kategorie.sh (jeśli krok „menu” zgłasza brak); sprawdzić stronę główną, koszyk i zamówienie." );
	}

	/** Ustawienia motywu i pola rl_* z pliku eksportu. */
	private function krok_ustawienia(): void {
		if ( ! $this->ustawienia ) {
			$this->wiersz( '-', '-', 'pominięte', 'brak --ustawienia=<plik>' );
			return;
		}

		foreach ( (array) ( $this->ustawienia['opcje'] ?? array() ) as $nazwa => $wartosc ) {
			$obecna = get_option( $nazwa, null );
			$nowa   = maybe_unserialize( $wartosc );
			if ( null !== $obecna && maybe_serialize( $obecna ) === maybe_serialize( $nowa ) ) {
				continue;
			}
			$this->wiersz( 'ustawienia motywu', $nazwa, 'ustawi', $this->skrot( $nowa ) );
			$this->sprawdz_zalaczniki( 'ustawienia motywu', $nazwa, $nowa, (array) $this->ustawienia['opcje'], '_' . $nazwa );
			if ( $this->zapis ) {
				$this->cofanie[] = array( 't' => 'opcja', 'nazwa' => $nazwa, 'stare' => null === $obecna ? null : maybe_serialize( $obecna ) );
				update_option( $nazwa, $nowa, false );
			}
		}

		foreach ( array( 'post', 'term', 'user' ) as $typ ) {
			foreach ( (array) ( $this->ustawienia['meta'][ $typ ] ?? array() ) as $id => $obiekt ) {
				$id   = (int) $id;
				$opis = $this->opis_obiektu( $typ, $id );
				if ( ! $this->ten_sam_obiekt( $typ, $id, (array) ( $obiekt['_kto'] ?? array() ) ) ) {
					$this->wiersz( $opis, '*', 'błąd', 'brak takiego obiektu albo inny niż na stagingu (' . wp_json_encode( $obiekt['_kto'] ?? array() ) . ')' );
					continue;
				}
				$pola  = (array) ( $obiekt['pola'] ?? array() );
				$zmien = array();
				foreach ( $pola as $klucz => $wartosc ) {
					$obecna = get_metadata( $typ, $id, $klucz, false );
					$nowa   = maybe_unserialize( $wartosc );
					if ( 1 === count( $obecna ) && maybe_serialize( $obecna[0] ) === maybe_serialize( $nowa ) ) {
						continue;
					}
					$zmien[ $klucz ] = $nowa;
				}
				if ( ! $zmien ) {
					continue;
				}
				$widoczne = array_filter( array_keys( $zmien ), fn( $k ) => '_' !== $k[0] );
				$this->wiersz( $opis, implode( ', ', array_slice( $widoczne, 0, 6 ) ) . ( count( $widoczne ) > 6 ? ' …' : '' ), 'ustawi', count( $widoczne ) . ' pól' );
				foreach ( $zmien as $klucz => $nowa ) {
					if ( '_' !== $klucz[0] ) {
						$this->sprawdz_zalaczniki( $opis, $klucz, $nowa, $pola, '_' . $klucz );
					}
				}
				if ( $this->zapis ) {
					$this->cofanie[] = array( 't' => 'meta', 'typ' => $typ, 'id' => $id, 'wiersze' => $this->migawka( $typ, $id, array_keys( $zmien ), false ), 'klucze' => array_keys( $zmien ) );
					foreach ( $zmien as $klucz => $nowa ) {
						update_metadata( $typ, $id, $klucz, wp_slash( $nowa ) );
					}
				}
			}
		}
	}

	/** Strona główna i strona wpisów („Poradnik”). */
	private function krok_czytanie(): void {
		$cel = (array) ( $this->ustawienia['czytanie'] ?? array() );
		$cel += array( 'show_on_front' => 'page', 'page_for_posts' => 'poradnik', 'page_on_front' => '' );

		$chce = array( 'show_on_front' => (string) $cel['show_on_front'] );
		foreach ( array( 'page_on_front', 'page_for_posts' ) as $opcja ) {
			if ( '' === (string) $cel[ $opcja ] ) {
				continue;
			}
			$strona = get_page_by_path( (string) $cel[ $opcja ] );
			if ( ! $strona ) {
				$this->wiersz( 'Ustawienia → Czytanie', $opcja, 'błąd', 'brak strony „' . $cel[ $opcja ] . '”' );
				continue;
			}
			$chce[ $opcja ] = (string) $strona->ID;
		}

		foreach ( $chce as $opcja => $wartosc ) {
			$obecna = (string) get_option( $opcja );
			if ( $obecna === $wartosc ) {
				continue;
			}
			$this->wiersz( 'Ustawienia → Czytanie', $opcja, 'ustawi', $obecna . ' → ' . $wartosc . ( is_numeric( $wartosc ) ? ' (' . get_the_title( (int) $wartosc ) . ')' : '' ) );
			if ( $this->zapis ) {
				$this->cofanie[] = array( 't' => 'opcja', 'nazwa' => $opcja, 'stare' => $obecna );
				update_option( $opcja, $wartosc );
			}
		}
	}

	/** Lokalizacje menu (po nazwie menu) i pozycje stopki „Firma”. */
	private function krok_menu(): void {
		$miejsca = (array) ( $this->ustawienia['menu'] ?? array() );
		if ( ! $miejsca ) {
			$miejsca = array( 'footer-1' => 'Dół strony', 'primary' => 'Kategorie – motyw Rajled', 'footer-3' => 'Stopka 2' );
		}

		$obecne = (array) get_theme_mod( 'nav_menu_locations', array() );
		$nowe   = $obecne;
		foreach ( $miejsca as $miejsce => $nazwa ) {
			$menu = wp_get_nav_menu_object( (string) $nazwa );
			if ( ! $menu ) {
				$this->wiersz( 'menu', $miejsce, 'błąd', 'brak menu „' . $nazwa . '”' . ( 'primary' === $miejsce ? ' – uruchom tools/setup-menu-kategorie.sh' : '' ) );
				continue;
			}
			if ( (int) ( $obecne[ $miejsce ] ?? 0 ) === (int) $menu->term_id ) {
				continue;
			}
			$nowe[ $miejsce ] = (int) $menu->term_id;
			$this->wiersz( 'menu', $miejsce, 'ustawi', $nazwa . ' (#' . $menu->term_id . ')' );
		}
		if ( $nowe !== $obecne && $this->zapis ) {
			$this->cofanie[] = array( 't' => 'theme_mod', 'nazwa' => 'nav_menu_locations', 'stare' => $obecne );
			set_theme_mod( 'nav_menu_locations', $nowe );
		}

		$firma = (int) ( $nowe['footer-3'] ?? 0 );
		if ( ! $firma ) {
			return;
		}
		$pozycje = (array) wp_get_nav_menu_items( $firma, array( 'post_status' => 'any' ) );
		foreach ( self::MENU_FIRMA_STRONY as $slug ) {
			$strona = get_page_by_path( $slug );
			if ( ! $strona ) {
				$this->wiersz( 'menu Firma', $slug, 'błąd', 'brak strony' );
				continue;
			}
			$jest = array_filter( $pozycje, fn( $p ) => 'page' === $p->object && (int) $p->object_id === (int) $strona->ID );
			if ( $jest ) {
				continue;
			}
			$this->wiersz( 'menu Firma', $slug, 'doda', get_the_title( $strona ) );
			if ( $this->zapis ) {
				$nowy = wp_update_nav_menu_item( $firma, 0, array(
					'menu-item-object-id' => $strona->ID,
					'menu-item-object'    => 'page',
					'menu-item-type'      => 'post_type',
					'menu-item-status'    => 'publish',
				) );
				if ( ! is_wp_error( $nowy ) ) {
					$this->cofanie[] = array( 't' => 'usun_post', 'id' => (int) $nowy );
				}
			}
		}
	}

	/** Stare pola wpisów (Elementor) → treść i pola rl_*. Tylko puste pola docelowe. */
	private function krok_wpisy(): void {
		$ids = get_posts( array(
			'post_type'        => 'post',
			'post_status'      => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'numberposts'      => -1,
			'fields'           => 'ids',
			'suppress_filters' => true,
		) );

		foreach ( $ids as $id ) {
			$id   = (int) $id;
			$post = get_post( $id );
			$opis = '#' . $id . ' ' . mb_substr( (string) $post->post_title, 0, 38 ) . ( 'publish' !== $post->post_status ? ' [' . $post->post_status . ']' : '' );

			// Treść: „tekst” → post_content (bez zmiany daty modyfikacji).
			$tekst = (string) get_post_meta( $id, 'tekst', true );
			if ( '' !== trim( wp_strip_all_tags( $tekst ) ) ) {
				if ( rl_post_content_is_placeholder( (string) $post->post_content, $tekst ) ) {
					$zaslepka = trim( wp_strip_all_tags( (string) $post->post_content ) );
					$this->wiersz( $opis, 'treść ← tekst', 'ustawi', mb_strlen( $tekst ) . ' znaków, H2: ' . preg_match_all( '#<h2\b#i', $tekst ) . ( '' !== $zaslepka ? ' (zastępuje „' . mb_substr( $zaslepka, 0, 20 ) . '”)' : '' ) );
					if ( $this->zapis ) {
						global $wpdb;
						$this->cofanie[] = array( 't' => 'post', 'id' => $id, 'pole' => 'post_content', 'stare' => (string) $post->post_content );
						$wpdb->update( $wpdb->posts, array( 'post_content' => $tekst ), array( 'ID' => $id ) );
						clean_post_cache( $id );
					}
				} else {
					$this->wiersz( $opis, 'treść ← tekst', 'pominięte', 'treść już jest (' . mb_strlen( (string) $post->post_content ) . ' znaków)' );
				}
			}

			// Wstęp.
			$wstep = trim( (string) get_post_meta( $id, 'wprowadzenie', true ) );
			if ( '' !== $wstep ) {
				if ( '' === trim( wp_strip_all_tags( (string) get_field( 'rl_lead', $id, false ) ) ) ) {
					$this->pole( $opis, $id, 'rl_lead', 'field_rl_wpis_rllead', wpautop( $wstep ), mb_strlen( wp_strip_all_tags( $wstep ) ) . ' znaków' );
				} else {
					$this->wiersz( $opis, 'rl_lead ← wprowadzenie', 'pominięte', 'pole już wypełnione' );
				}
			}

			// FAQ z gotowego JSON-LD.
			$schema = (string) get_post_meta( $id, 'faq_schema', true );
			if ( '' !== trim( $schema ) ) {
				if ( ! $this->pusty_repeater( $id, 'rl_faq' ) ) {
					$this->wiersz( $opis, 'rl_faq ← faq_schema', 'pominięte', 'pole już wypełnione' );
				} else {
					$pytania = $this->faq_z_jsonld( $schema );
					if ( ! $pytania ) {
						$this->wiersz( $opis, 'rl_faq ← faq_schema', 'błąd', 'nie udało się odczytać JSON-LD' );
					} else {
						$wiersze = array_map( fn( $q ) => array( 'field_rl_wpis_rlfaq_pytanie' => $q['q'], 'field_rl_wpis_rlfaq_odpowiedz' => $q['a'] ), $pytania );
						$this->pole( $opis, $id, 'rl_faq', 'field_rl_wpis_rlfaq', $wiersze, count( $pytania ) . ' pytań' );
					}
				}
			}

			// Produkty z poradnika.
			$stare = array_map( 'intval', (array) maybe_unserialize( get_post_meta( $id, 'produkty_wskazane', true ) ) );
			$stare = array_values( array_unique( array_filter( $stare ) ) );
			if ( $stare ) {
				if ( array_filter( (array) get_field( 'rl_produkty', $id, false ) ) ) {
					$this->wiersz( $opis, 'rl_produkty ← produkty_wskazane', 'pominięte', 'pole już wypełnione' );
				} else {
					$ok    = array_values( array_filter( $stare, fn( $p ) => 'product' === get_post_type( $p ) ) );
					$brak  = count( $stare ) - count( $ok );
					if ( $ok ) {
						$this->pole( $opis, $id, 'rl_produkty', 'field_rl_wpis_rlprodukty', array_map( 'strval', $ok ), count( $ok ) . ' produktów' . ( $brak ? ", pominięte nieistniejące: $brak" : '' ) );
						$this->produkty_poradnikow = array_merge( $this->produkty_poradnikow, $ok );
					} else {
						$this->wiersz( $opis, 'rl_produkty ← produkty_wskazane', 'pominięte', 'żaden produkt już nie istnieje' );
					}
				}
			}

			// Galeria.
			$galeria = array_map( 'intval', (array) maybe_unserialize( get_post_meta( $id, 'galeria', true ) ) );
			$galeria = array_values( array_unique( array_filter( $galeria ) ) );
			if ( $galeria ) {
				if ( array_filter( (array) get_field( 'rl_galeria', $id, false ) ) ) {
					$this->wiersz( $opis, 'rl_galeria ← galeria', 'pominięte', 'pole już wypełnione' );
				} else {
					$ok   = array_values( array_filter( $galeria, fn( $a ) => wp_attachment_is_image( $a ) ) );
					$brak = count( $galeria ) - count( $ok );
					if ( $ok ) {
						$this->pole( $opis, $id, 'rl_galeria', 'field_rl_wpis_rlgaleria', array_map( 'strval', $ok ), count( $ok ) . ' zdjęć' . ( $brak ? ", pominięte brakujące: $brak" : '' ) );
					}
				}
			}
		}
	}

	/** Strony z Elementora niepotrzebne w nowym motywie → szkic. */
	private function krok_strony(): void {
		foreach ( self::STRONY_DO_SZKICU as $slug ) {
			$strona = get_page_by_path( $slug );
			if ( ! $strona || 'publish' !== $strona->post_status ) {
				continue;
			}
			$this->wiersz( 'strona /' . $slug . '/', 'status', 'ustawi', 'publish → draft' );
			if ( $this->zapis ) {
				$this->cofanie[] = array( 't' => 'post', 'id' => $strona->ID, 'pole' => 'post_status', 'stare' => 'publish' );
				wp_update_post( array( 'ID' => $strona->ID, 'post_status' => 'draft' ) );
			}
		}
	}

	/* ------------------------------------------------------------------ cofanie */

	/**
	 * Przywraca stan z pliku cofania.
	 *
	 * ## OPTIONS
	 *
	 * <plik>
	 * : Plik rajled-cofanie-*.json.
	 *
	 * [--yes]
	 * : Bez pytania o potwierdzenie.
	 */
	public function cofnij( $args, $assoc ) {
		$dane = json_decode( (string) file_get_contents( $args[0] ), true );
		if ( empty( $dane['operacje'] ) ) {
			WP_CLI::error( 'Pusty albo nieprawidłowy plik cofania.' );
		}
		if ( ( $dane['zrodlo'] ?? '' ) !== home_url() ) {
			WP_CLI::error( 'Plik dotyczy innej strony: ' . ( $dane['zrodlo'] ?? '?' ) );
		}
		WP_CLI::confirm( sprintf( 'Cofnąć %d zmian z %s?', count( $dane['operacje'] ), $dane['data'] ?? '?' ), $assoc );

		foreach ( array_reverse( $dane['operacje'] ) as $op ) {
			switch ( $op['t'] ) {
				case 'opcja':
					null === $op['stare'] ? delete_option( $op['nazwa'] ) : update_option( $op['nazwa'], maybe_unserialize( $op['stare'] ) );
					break;
				case 'theme_mod':
					set_theme_mod( $op['nazwa'], $op['stare'] );
					break;
				case 'usun_post':
					wp_delete_post( (int) $op['id'], true );
					break;
				case 'post':
					if ( 'post_status' === $op['pole'] ) {
						wp_update_post( array( 'ID' => (int) $op['id'], 'post_status' => $op['stare'] ) );
					} else {
						global $wpdb;
						$wpdb->update( $wpdb->posts, array( $op['pole'] => $op['stare'] ), array( 'ID' => (int) $op['id'] ) );
						clean_post_cache( (int) $op['id'] );
					}
					break;
				case 'meta':
					$this->przywroc_migawke( $op['typ'], (int) $op['id'], (array) $op['klucze'], (array) $op['wiersze'], ! empty( $op['prefiks'] ) );
					break;
			}
		}
		WP_CLI::success( 'Przywrócono stan sprzed migracji.' );
	}

	/* ------------------------------------------------------------------ pomocnicze */

	/** Zapis pola ACF wpisu (z migawką do cofnięcia). */
	private function pole( string $opis, int $id, string $nazwa, string $klucz, $wartosc, string $szczegoly ): void {
		$this->wiersz( $opis, $nazwa, 'ustawi', $szczegoly );
		if ( ! $this->zapis ) {
			return;
		}
		$this->cofanie[] = array( 't' => 'meta', 'typ' => 'post', 'id' => $id, 'klucze' => array( $nazwa ), 'prefiks' => true, 'wiersze' => $this->migawka( 'post', $id, array( $nazwa ), true ) );
		update_field( $klucz, $wartosc, $id );
	}

	/** Czy repeater nie ma wierszy z treścią. */
	private function pusty_repeater( int $id, string $nazwa ): bool {
		foreach ( (array) get_field( $nazwa, $id ) as $wiersz ) {
			if ( is_array( $wiersz ) && array_filter( $wiersz ) ) {
				return false;
			}
		}
		return true;
	}

	/** Pytania i odpowiedzi z JSON-LD FAQPage (także @graph, lista, znacznik <script>). */
	private function faq_z_jsonld( string $schema ): array {
		$schema = trim( preg_replace( '#</?script[^>]*>#i', '', $schema ) );
		$dane   = json_decode( $schema, true );
		if ( ! is_array( $dane ) ) {
			return array();
		}
		$wezly = isset( $dane['@graph'] ) ? (array) $dane['@graph'] : ( array_is_list( $dane ) ? $dane : array( $dane ) );
		$out   = array();
		foreach ( $wezly as $w ) {
			if ( ! is_array( $w ) || empty( $w['mainEntity'] ) ) {
				continue;
			}
			foreach ( (array) $w['mainEntity'] as $q ) {
				$a = (string) ( $q['acceptedAnswer']['text'] ?? '' );
				$a = preg_replace( '#<br\s*/?>|</p>\s*<p[^>]*>#i', "\n", $a );
				$a = trim( html_entity_decode( wp_strip_all_tags( $a ), ENT_QUOTES, 'UTF-8' ) );
				$p = trim( html_entity_decode( wp_strip_all_tags( (string) ( $q['name'] ?? '' ) ), ENT_QUOTES, 'UTF-8' ) );
				if ( '' !== $p && '' !== $a ) {
					$out[] = array( 'q' => $p, 'a' => $a );
				}
			}
		}
		return $out;
	}

	/**
	 * Wiersze meta przed zmianą: dokładne klucze (i ich „_”), a z $prefiks także podpola repeaterów (klucz_*).
	 *
	 * @return array<int,array{0:string,1:string}>
	 */
	private function migawka( string $typ, int $id, array $klucze, bool $prefiks ): array {
		$out = array();
		foreach ( get_metadata( $typ, $id ) as $k => $wartosci ) {
			if ( $this->pasuje( (string) $k, $klucze, $prefiks ) ) {
				foreach ( $wartosci as $v ) {
					$out[] = array( (string) $k, (string) $v );
				}
			}
		}
		return $out;
	}

	private function przywroc_migawke( string $typ, int $id, array $klucze, array $wiersze, bool $prefiks ): void {
		foreach ( array_keys( get_metadata( $typ, $id ) ) as $k ) {
			if ( $this->pasuje( (string) $k, $klucze, $prefiks ) ) {
				delete_metadata( $typ, $id, (string) $k );
			}
		}
		foreach ( $wiersze as $w ) {
			add_metadata( $typ, $id, $w[0], wp_slash( maybe_unserialize( $w[1] ) ) );
		}
	}

	private function pasuje( string $k, array $klucze, bool $prefiks ): bool {
		$k = ltrim( $k, '_' );
		foreach ( $klucze as $nazwa ) {
			$nazwa = ltrim( (string) $nazwa, '_' );
			if ( $k === $nazwa || ( $prefiks && str_starts_with( $k, $nazwa . '_' ) ) ) {
				return true;
			}
		}
		return false;
	}

	/** Czy obiekt o tym ID na tej stronie to ten sam co na stagingu (typ + slug / login). */
	private function ten_sam_obiekt( string $typ, int $id, array $kto ): bool {
		switch ( $typ ) {
			case 'post':
				return get_post_type( $id ) === ( $kto['typ'] ?? '' ) && get_post_field( 'post_name', $id ) === ( $kto['slug'] ?? '' );
			case 'term':
				$t = get_term( $id );
				return $t instanceof WP_Term && $t->taxonomy === ( $kto['typ'] ?? '' ) && $t->slug === ( $kto['slug'] ?? '' );
			case 'user':
				$u = get_userdata( $id );
				return $u && $u->user_login === ( $kto['slug'] ?? '' );
		}
		return false;
	}

	private function opis_obiektu( string $typ, int $id ): string {
		switch ( $typ ) {
			case 'post':
				return '#' . $id . ' ' . mb_substr( (string) get_the_title( $id ), 0, 34 );
			case 'term':
				$t = get_term( $id );
				return 'kategoria ' . ( $t instanceof WP_Term ? $t->name : '#' . $id );
			case 'user':
				$u = get_userdata( $id );
				return 'użytkownik ' . ( $u ? $u->first_name ?: $u->user_login : '#' . $id );
		}
		return $typ . ' #' . $id;
	}

	/** Ostrzeżenie, gdy pole obrazka/pliku/galerii wskazuje załącznik, którego tu nie ma. */
	private function sprawdz_zalaczniki( string $opis, string $klucz, $wartosc, array $pola, string $klucz_ref ): void {
		$ref = $pola[ $klucz_ref ] ?? '';
		if ( ! is_string( $ref ) || ! str_starts_with( $ref, 'field_' ) || ! function_exists( 'acf_get_field' ) ) {
			return;
		}
		$pole = acf_get_field( $ref );
		if ( ! $pole || ! in_array( $pole['type'], array( 'image', 'file', 'gallery' ), true ) ) {
			return;
		}
		$brak = array_filter( array_map( 'intval', (array) $wartosc ), fn( $a ) => $a && 'attachment' !== get_post_type( $a ) );
		if ( $brak ) {
			$this->wiersz( $opis, $klucz, 'uwaga', 'brak pliku w bibliotece mediów: #' . implode( ', #', $brak ) . ' – wgrać i wybrać w panelu' );
		}
	}

	private function wiersz( string $obiekt, string $pole, string $akcja, string $szczegoly ): void {
		$this->raport[] = array( 'obiekt' => $obiekt, 'pole' => $pole, 'akcja' => $akcja, 'szczegoly' => $szczegoly );
	}

	private function skrot( $wartosc ): string {
		$s = is_scalar( $wartosc ) ? (string) $wartosc : wp_json_encode( $wartosc, JSON_UNESCAPED_UNICODE );
		$s = preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $s ) );
		return mb_strlen( $s ) > 50 ? mb_substr( $s, 0, 49 ) . '…' : $s;
	}

	private function katalog_domowy(): string {
		$dom = getenv( 'HOME' );
		return $dom && is_dir( $dom ) ? rtrim( $dom, '/' ) : sys_get_temp_dir();
	}
}

WP_CLI::add_command( 'rajled', 'Rajled_CLI' );
