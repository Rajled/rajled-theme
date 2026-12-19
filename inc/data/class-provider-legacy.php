<?php
/**
 * Provider „obecny stan”: czyta dane z WooCommerce, wtyczki Stock Locations i pól ACF.
 * Używany do czasu, aż moduł ZARZĄDZANIE zarejestruje własny provider.
 */
namespace Rajled\Data;

defined( 'ABSPATH' ) || exit;

class Legacy_Provider implements Provider {

	/**
	 * Lokalizacje Stock Locations (term_id => opis). Kolejność = priorytet (najszybsze najpierw).
	 * Nadpisywalne filtrem 'rajled/legacy/locations'.
	 */
	protected function locations(): array {
		return (array) apply_filters( 'rajled/legacy/locations', array(
			// Lokalizacje Stock Locations na produkcji (term_id z taksonomii „location”), najszybsze najpierw.
			26921 => array( 'key' => 'pl', 'label' => __( 'Magazyn w Polsce', 'rajled' ), 'lead' => array( 'max' => 48, 'unit' => 'h' ) ),                    // LED Europe PL
			59291 => array( 'key' => 'pl3', 'label' => __( 'Magazyn w Polsce', 'rajled' ), 'lead' => array( 'max' => 3, 'unit' => 'business_days' ) ),       // Prescot – wysyłka do 3 dni
			58492 => array( 'key' => 'pl3b', 'label' => __( 'Magazyn w Polsce', 'rajled' ), 'lead' => array( 'max' => 3, 'unit' => 'business_days' ) ),      // „wysyłka do 3 dni roboczych”
			26922 => array( 'key' => 'central', 'label' => __( 'Magazyn centralny', 'rajled' ), 'lead' => array( 'max' => 10, 'unit' => 'business_days' ) ), // LED Europe Central
			59311 => array( 'key' => 'order14', 'label' => __( 'Na zamówienie', 'rajled' ), 'lead' => array( 'max' => 14, 'unit' => 'business_days' ) ),    // Prescot – na zamówienie
		) );
	}

	/** Termin dla produktu bez przypisanych lokalizacji (stan natywny WooCommerce). */
	protected function default_lead(): array {
		return (array) apply_filters( 'rajled/legacy/default_lead', array( 'max' => 48, 'unit' => 'h' ) );
	}

	public function availability( \WC_Product $product, int $qty = 1 ): array {
		$qty     = max( 1, $qty );
		$id      = $product->get_id();
		$sources = array();

		foreach ( $this->locations() as $loc_id => $loc ) {
			$raw = get_post_meta( $id, '_stock_at_' . (int) $loc_id, true );
			if ( '' === $raw || null === $raw ) {
				continue;
			}
			$stock = (int) $raw;
			if ( $stock > 0 ) {
				$sources[] = array( 'key' => $loc['key'], 'label' => $loc['label'], 'qty' => $stock, 'lead' => $loc['lead'] );
			}
		}

		// Brak lokalizacji: stan natywny WooCommerce jako jedno źródło.
		if ( ! $sources && $product->is_in_stock() ) {
			$native    = $product->managing_stock() ? (int) $product->get_stock_quantity() : 9999; // bez zarządzania stanem = „dostępny”
			$sources[] = array( 'key' => 'default', 'label' => __( 'Magazyn', 'rajled' ), 'qty' => max( 0, $native ), 'lead' => $this->default_lead() );
		}

		$total = array_sum( array_column( $sources, 'qty' ) );

		// Podział zamawianej ilości po źródłach (najszybsze najpierw).
		$split = array();
		$left  = $qty;
		foreach ( $sources as $s ) {
			if ( $left <= 0 ) {
				break;
			}
			$take = min( $left, $s['qty'] );
			if ( $take > 0 ) {
				$split[] = array( 'qty' => $take, 'source' => $s['key'], 'lead' => $s['lead'] );
				$left   -= $take;
			}
		}

		$status = 'outofstock';
		if ( $total > 0 ) {
			$status = 'instock';
		} elseif ( $product->backorders_allowed() ) {
			$status = 'backorder';
		}

		$leads    = array_unique( array_map( fn( $p ) => $p['lead']['unit'] . $p['lead']['max'], $split ) );
		$is_split = count( $leads ) > 1;

		return array(
			'status'       => $status,
			'total'        => (int) $total,
			'sources'      => $sources,
			'split'        => $split,
			'is_split'     => $is_split,
			'fastest'      => $sources ? $sources[0]['lead'] : null,
			'restock_date' => null, // dostępne dopiero z feedów (moduł ZARZĄDZANIE)
		);
	}

	public function key_features( \WC_Product $product, int $limit = 7 ): array {
		$out  = array();
		$rows = rl_field( 'rl_cechy', $product->get_id() );

		if ( is_array( $rows ) && $rows ) {
			foreach ( $rows as $row ) {
				if ( empty( $row['wartosc'] ) ) {
					continue;
				}
				$out[] = array( 'key' => sanitize_key( $row['ikona'] ?? '' ), 'label' => (string) ( $row['etykieta'] ?? '' ), 'value' => (string) $row['wartosc'] );
			}
			return array_slice( $out, 0, $limit );
		}

		// Z atrybutów globalnych (pa_*): lista z filtra 'rajled/key_feature_attributes' (inc/config.php); pusta lista = wszystkie widoczne atrybuty.
		$preferred = (array) apply_filters( 'rajled/key_feature_attributes', array() );
		$attrs     = array_filter( $product->get_attributes(), fn( $a ) => $a instanceof \WC_Product_Attribute && $a->is_taxonomy() && $a->get_visible() );

		if ( $preferred ) {
			// Tylko atrybuty z listy, w jej kolejności.
			$ordered = array();
			foreach ( $preferred as $taxonomy ) {
				if ( isset( $attrs[ $taxonomy ] ) ) {
					$ordered[ $taxonomy ] = $attrs[ $taxonomy ];
				}
			}
			$attrs = $ordered;
		}

		foreach ( $attrs as $taxonomy => $attr ) {
			$names = wc_get_product_terms( $product->get_id(), $taxonomy, array( 'fields' => 'names' ) );
			if ( ! $names ) {
				continue;
			}
			$out[] = array( 'key' => sanitize_key( str_replace( 'pa_', '', $taxonomy ) ), 'label' => wc_attribute_label( $taxonomy ), 'value' => implode( ', ', $names ) );
			if ( count( $out ) >= $limit ) {
				break;
			}
		}
		return $out;
	}

	public function free_shipping_threshold(): float {
		return (float) rl_option( 'rl_prog_dostawy', 500 );
	}

	public function recommendations( \WC_Product $product, string $type, int $limit = 4 ): array {
		$id = $product->get_id();
		switch ( $type ) {
			case 'better':
				$ids = (array) ( rl_field( 'rl_lepsza', $id ) ?: $product->get_upsell_ids() );
				return array_map( fn( $i ) => array( 'id' => (int) $i ), array_slice( $ids, 0, $limit ) );

			case 'bundle':
				$rows = rl_field( 'rl_zestaw', $id );
				if ( is_array( $rows ) && $rows ) {
					$out = array();
					foreach ( $rows as $r ) {
						if ( ! empty( $r['produkt'] ) ) {
							$out[] = array( 'id' => (int) $r['produkt'], 'qty' => max( 1, (int) ( $r['ilosc'] ?? 1 ) ), 'note' => (string) ( $r['opis'] ?? '' ) );
						}
					}
					return array_slice( $out, 0, $limit );
				}
				return array_map( fn( $i ) => array( 'id' => (int) $i, 'qty' => 1 ), array_slice( $product->get_cross_sell_ids(), 0, $limit ) );

			case 'similar':
				$ids = (array) ( rl_field( 'rl_podobne', $id ) ?: wc_get_related_products( $id, $limit ) );
				return array_map( fn( $i ) => array( 'id' => (int) $i ), array_slice( $ids, 0, $limit ) );
		}
		return array();
	}

	public function parameters( \WC_Product $product ): array {
		$preferred = (array) apply_filters( 'rajled/key_feature_attributes', array() );
		$attrs     = array_filter( $product->get_attributes(), fn( $a ) => $a instanceof \WC_Product_Attribute && $a->get_visible() );

		// Najpierw atrybuty z listy kluczowych (w jej kolejności), potem pozostałe w kolejności z produktu.
		uksort( $attrs, function ( $a, $b ) use ( $preferred, $attrs ) {
			$ia = array_search( $a, $preferred, true );
			$ib = array_search( $b, $preferred, true );
			$ia = false === $ia ? 1000 + (int) $attrs[ $a ]->get_position() : $ia;
			$ib = false === $ib ? 1000 + (int) $attrs[ $b ]->get_position() : $ib;
			return $ia <=> $ib;
		} );

		$rows = array();
		foreach ( $attrs as $key => $attr ) {
			if ( $attr->is_taxonomy() ) {
				$values = wc_get_product_terms( $product->get_id(), $attr->get_name(), array( 'fields' => 'names' ) );
				$label  = wc_attribute_label( $attr->get_name() );
			} else {
				$values = $attr->get_options();
				$label  = $attr->get_name();
			}
			$values = array_filter( array_map( 'trim', (array) $values ) );
			if ( ! $values ) {
				continue;
			}
			$rows[] = array( 'key' => sanitize_key( str_replace( 'pa_', '', (string) $key ) ), 'label' => (string) $label, 'value' => implode( ', ', $values ) );
		}

		$info  = array();
		$brand = $this->brand( $product );
		if ( $brand ) {
			$info[] = array( 'key' => 'marka', 'label' => __( 'Marka', 'rajled' ), 'value' => $brand );
		}
		if ( $product->get_sku() ) {
			$info[] = array( 'key' => 'sku', 'label' => __( 'Kod produktu', 'rajled' ), 'value' => $product->get_sku() );
		}
		if ( method_exists( $product, 'get_global_unique_id' ) && $product->get_global_unique_id() ) {
			$info[] = array( 'key' => 'ean', 'label' => __( 'EAN', 'rajled' ), 'value' => $product->get_global_unique_id() );
		}
		if ( $product->has_weight() ) {
			$info[] = array( 'key' => 'waga', 'label' => __( 'Waga', 'rajled' ), 'value' => wc_format_weight( $product->get_weight() ) );
		}
		if ( $product->has_dimensions() ) {
			$info[] = array( 'key' => 'wymiary', 'label' => __( 'Wymiary', 'rajled' ), 'value' => wc_format_dimensions( $product->get_dimensions( false ) ) );
		}

		$groups = array();
		if ( $rows ) {
			$groups[] = array( 'title' => __( 'Parametry', 'rajled' ), 'rows' => $rows );
		}
		if ( $info ) {
			$groups[] = array( 'title' => __( 'Produkt', 'rajled' ), 'rows' => $info );
		}
		return $groups;
	}

	public function description( \WC_Product $product ): array {
		$id       = $product->get_id();
		$sections = array();
		$labels   = array(
			'rl_gdzie'  => __( 'Gdzie się sprawdzi?', 'rajled' ),
			'rl_uwagi'  => __( 'Na co zwrócić uwagę?', 'rajled' ),
			'rl_montaz' => __( 'Montaż i podłączenie', 'rajled' ),
		);
		foreach ( $labels as $field => $title ) {
			$html = (string) rl_field( $field, $id );
			if ( '' !== trim( wp_strip_all_tags( $html ) ) ) {
				$sections[] = array( 'title' => $title, 'html' => $html );
			}
		}
		$raw = $product->get_description();
		return array(
			'lead'     => trim( (string) rl_field( 'rl_lead', $id ) ),
			'sections' => $sections,
			'html'     => '' !== trim( $raw ) ? (string) apply_filters( 'the_content', $raw ) : '',
		);
	}

	public function documents( \WC_Product $product ): array {
		$id    = $product->get_id();
		$files = array();
		$types = array(
			'karta'        => __( 'Karta katalogowa', 'rajled' ),
			'instrukcja'   => __( 'Instrukcja', 'rajled' ),
			'deklaracja'   => __( 'Deklaracja zgodności', 'rajled' ),
			'etykieta'     => __( 'Etykieta energetyczna', 'rajled' ),
			'informacyjna' => __( 'Karta informacyjna produktu', 'rajled' ),
			'inne'         => __( 'Dokument', 'rajled' ),
		);
		foreach ( (array) rl_field( 'rl_dokumenty', $id ) as $row ) {
			$url = is_array( $row['plik'] ?? null ) ? (string) ( $row['plik']['url'] ?? '' ) : '';
			$url = $url ?: (string) ( $row['url'] ?? '' );
			if ( ! $url ) {
				continue;
			}
			$ext     = strtoupper( (string) pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
			$files[] = array(
				'name' => (string) ( ( $row['nazwa'] ?? '' ) ?: ( $types[ $row['typ'] ?? 'inne' ] ?? $types['inne'] ) ),
				'type' => $ext ?: __( 'Link', 'rajled' ),
				'url'  => $url,
			);
		}
		return array(
			'files' => $files,
			'eprel' => preg_replace( '/\D+/', '', (string) rl_field( 'rl_eprel', $id ) ),
			'brand' => $this->brand( $product ),
		);
	}

	public function faq( \WC_Product $product ): array {
		$out = array();
		foreach ( (array) rl_field( 'rl_faq', $product->get_id() ) as $row ) {
			$q = trim( (string) ( $row['pytanie'] ?? '' ) );
			$a = trim( (string) ( $row['odpowiedz'] ?? '' ) );
			if ( $q && $a ) {
				$out[] = array( 'q' => $q, 'a' => $a );
			}
		}
		return $out;
	}

	/** Marka: taksonomia marek WooCommerce, a gdy jej brak – atrybut pa_marka. */
	protected function brand( \WC_Product $product ): string {
		$id = $product->get_parent_id() ?: $product->get_id();
		foreach ( array( 'product_brand', 'pa_marka' ) as $tax ) {
			if ( taxonomy_exists( $tax ) ) {
				$names = wp_get_post_terms( $id, $tax, array( 'fields' => 'names' ) );
				if ( ! is_wp_error( $names ) && $names ) {
					return (string) $names[0];
				}
			}
		}
		return '';
	}

	public function fast_shipping_meta_query(): array {
		$query = array( 'relation' => 'OR' );
		foreach ( $this->locations() as $loc_id => $loc ) {
			if ( 'h' === ( $loc['lead']['unit'] ?? '' ) ) {
				$query[] = array( 'key' => '_stock_at_' . (int) $loc_id, 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC' );
			}
		}
		return count( $query ) > 1 ? $query : array();
	}

	public function cart_parcels( array $lines ): array {
		$parcels = array();
		foreach ( $lines as $key => $line ) {
			$qty   = max( 1, (int) $line['qty'] );
			$av    = $this->availability( $line['product'], $qty );
			$parts = $av['split'];
			$taken = array_sum( array_column( $parts, 'qty' ) );
			if ( $taken < $qty ) {
				// Brak zapasu na całą ilość: reszta „na zamówienie” w osobnej przesyłce.
				$parts[] = array( 'qty' => $qty - $taken, 'source' => 'backorder', 'lead' => null );
			}
			foreach ( $parts as $part ) {
				$src = (string) $part['source'];
				if ( ! isset( $parcels[ $src ] ) ) {
					$parcels[ $src ] = array( 'source' => $src, 'lead' => $part['lead'], 'items' => array() );
				}
				$parcels[ $src ]['items'][] = array( 'key' => (string) $key, 'qty' => (int) $part['qty'], 'partial' => count( $parts ) > 1 );
			}
		}
		// Od najszybszej: godziny przed dniami roboczymi, „na zamówienie” na końcu.
		$rank = function ( $lead ) {
			if ( ! $lead ) {
				return PHP_INT_MAX;
			}
			return 'h' === $lead['unit'] ? (int) $lead['max'] : 1000 + (int) $lead['max'];
		};
		$parcels = array_values( $parcels );
		usort( $parcels, fn( $a, $b ) => $rank( $a['lead'] ) <=> $rank( $b['lead'] ) );
		return $parcels;
	}

	public function promotions( int $limit = 4 ): array {
		$data = get_transient( 'rl_promo_top_v2' );
		if ( ! is_array( $data ) ) {
			$data = $this->promotions_ranked();
			set_transient( 'rl_promo_top_v2', $data, HOUR_IN_SECONDS );
		}
		return array(
			'count' => (int) $data['count'],
			'ids'   => array_slice( array_map( 'intval', (array) $data['ids'] ), 0, max( 0, $limit ) ),
		);
	}

	/** Ranking obniżek z cen WooCommerce (warianty liczone do produktu nadrzędnego). */
	protected function promotions_ranked(): array {
		global $wpdb;
		$sale = array_values( array_filter( array_map( 'intval', wc_get_product_ids_on_sale() ) ) );
		$min  = (float) apply_filters( 'rajled/promotions/min_price', 20.0 ); // drobiazgi (np. złączki) nie trafiają do wyróżnienia
		$rank = array();
		$all  = array();
		foreach ( array_chunk( $sale, 1000 ) as $chunk ) {
			$in   = implode( ',', $chunk ); // same liczby całkowite
			$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB
				"SELECT p.ID, p.post_parent, p.post_type, p.post_status, r.meta_value AS reg, s.meta_value AS price
				FROM {$wpdb->posts} p
				JOIN {$wpdb->postmeta} r ON r.post_id = p.ID AND r.meta_key = '_regular_price'
				JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = '_price'
				WHERE p.ID IN ( {$in} )"
			);
			foreach ( (array) $rows as $row ) {
				$reg   = (float) $row->reg;
				$price = (float) $row->price;
				if ( $reg <= 0 || $price <= 0 || $price >= $reg ) {
					continue;
				}
				if ( 'product' === $row->post_type && 'publish' !== $row->post_status ) {
					continue;
				}
				$id         = 'product_variation' === $row->post_type ? (int) $row->post_parent : (int) $row->ID;
				$all[ $id ] = true;
				if ( $price >= $min ) {
					$rank[ $id ] = max( $rank[ $id ] ?? 0, ( $reg - $price ) / $reg );
				}
			}
		}
		arsort( $rank );
		$ids   = array();
		$tries = 0;
		foreach ( array_keys( $rank ) as $id ) {
			if ( count( $ids ) >= 12 || ++$tries > 300 ) {
				break;
			}
			$p = wc_get_product( $id );
			if ( $p && 'publish' === $p->get_status() && $p->is_visible() && $p->is_in_stock() && $p->get_image_id() ) {
				$ids[] = (int) $id;
			}
		}
		return array( 'count' => count( $all ), 'ids' => $ids );
	}

	public function order_tracking( \WC_Order $order ): array {
		$out = array();
		$add = function ( string $number, string $carrier ) use ( &$out ) {
			$number = trim( $number );
			if ( '' === $number || isset( $out[ $number ] ) ) {
				return;
			}
			$carrier        = strtolower( trim( $carrier ) );
			$out[ $number ] = array(
				'number'  => $number,
				'carrier' => $carrier,
				'url'     => $this->tracking_url( $carrier, $number ),
			);
		};
		// base.com / Eight Gate: { "<numer>": { "courierService": "dpd" }, … }
		$info = $order->get_meta( 'tracking_info' );
		$info = is_string( $info ) ? json_decode( $info, true ) : $info;
		if ( is_array( $info ) ) {
			foreach ( $info as $number => $row ) {
				$add( (string) $number, is_array( $row ) ? (string) ( $row['courierService'] ?? '' ) : '' );
			}
		}
		// Wtyczka InPost (ShipX / easypack).
		foreach ( (array) $order->get_meta( '_easypack_parcel_tracking' ) as $number ) {
			if ( is_scalar( $number ) ) {
				$add( (string) $number, 'inpost' );
			}
		}
		return array_values( (array) apply_filters( 'rajled/order/tracking', $out, $order ) );
	}

	/** Link do śledzenia u przewoźnika (pusty, gdy nie znamy przewoźnika). */
	protected function tracking_url( string $carrier, string $number ): string {
		$urls = (array) apply_filters( 'rajled/order/tracking_urls', array(
			'dpd'     => 'https://tracktrace.dpd.com.pl/parcelDetails?typ=1&p1=%s',
			'inpost'  => 'https://inpost.pl/sledzenie-przesylek?number=%s',
			'paczkomaty' => 'https://inpost.pl/sledzenie-przesylek?number=%s',
			'dhl'     => 'https://www.dhl.com/pl-pl/home/sledzenie.html?tracking-id=%s',
			'gls'     => 'https://gls-group.com/PL/pl/sledzenie-paczek?match=%s',
			'ups'     => 'https://www.ups.com/track?loc=pl_PL&tracknum=%s',
			'fedex'   => 'https://www.fedex.com/fedextrack/?trknbr=%s',
			'pocztex' => 'https://emonitoring.poczta-polska.pl/?numer=%s',
			'poczta'  => 'https://emonitoring.poczta-polska.pl/?numer=%s',
			'orlen'   => 'https://www.orlenpaczka.pl/sledz-paczke/?numer=%s',
		) );
		foreach ( $urls as $key => $pattern ) {
			if ( '' !== $carrier && false !== strpos( $carrier, (string) $key ) ) {
				return sprintf( (string) $pattern, rawurlencode( $number ) );
			}
		}
		return '';
	}

	public function supports( string $feature ): bool {
		// Monit o kilku paczkach, silnik wysyłek, data dostawy do hurtowni – dopiero z modułem ZARZĄDZANIE.
		return in_array( $feature, (array) apply_filters( 'rajled/legacy/features', array() ), true );
	}
}
