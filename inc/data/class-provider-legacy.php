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
			26921 => array( 'key' => 'pl', 'label' => __( 'Magazyn w Polsce', 'rajled' ), 'lead' => array( 'max' => 48, 'unit' => 'h' ) ),
			59274 => array( 'key' => 'idealed', 'label' => __( 'Magazyn w Polsce', 'rajled' ), 'lead' => array( 'max' => 48, 'unit' => 'h' ) ),
			59275 => array( 'key' => 'ekolight', 'label' => __( 'Magazyn w Polsce', 'rajled' ), 'lead' => array( 'max' => 48, 'unit' => 'h' ) ),
			26922 => array( 'key' => 'central', 'label' => __( 'Magazyn centralny', 'rajled' ), 'lead' => array( 'max' => 10, 'unit' => 'business_days' ) ),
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
		return (float) rl_option( 'rl_prog_dostawy', 600 );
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

	public function supports( string $feature ): bool {
		// Monit o kilku paczkach, silnik wysyłek, data dostawy do hurtowni – dopiero z modułem ZARZĄDZANIE.
		return in_array( $feature, (array) apply_filters( 'rajled/legacy/features', array() ), true );
	}
}
