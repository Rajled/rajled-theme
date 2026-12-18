<?php
/**
 * Zamówienie („Dostawa i płatność”, makiety „Checkout” i „CheckoutMobile”).
 *
 * Logika pól (faktura, NIP, walidacja, Polska) zostaje w MU-pluginach (docelowo moduł SPRZEDAŻ) – motyw zmienia
 * tylko układ: kolejność i etykiety pól, metody dostawy w sekcji 2 (fragment odświeżany przez WooCommerce),
 * płatność w sekcji 3, podsumowanie z paczkami i przyciskiem w prawej kolumnie.
 * Skrypt zamówienia WooCommerce (jQuery) zostaje: zależą od niego Przelewy24 i mapa InPost.
 */
defined( 'ABSPATH' ) || exit;

/* Domyślne elementy podsumowania WooCommerce wywołuje nasz szablon w swoich miejscach. */
add_action( 'wp', function () {
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		remove_action( 'woocommerce_checkout_order_review', 'woocommerce_order_review', 10 );
		remove_action( 'woocommerce_checkout_order_review', 'woocommerce_checkout_payment', 20 );
	}
} );

/* Kolejność i etykiety pól (po MU-pluginach: faktura 40, Polska 20). */
add_filter( 'woocommerce_checkout_fields', function ( $fields ) {
	$order = array(
		'billing_email'          => array( 10, __( 'E-mail', 'rajled' ), array( 'form-row-wide' ) ),
		'billing_phone'          => array( 20, __( 'Telefon (dla kuriera)', 'rajled' ), array( 'form-row-wide' ) ),
		'billing_first_name'     => array( 30, __( 'Imię', 'rajled' ), array( 'form-row-first' ) ),
		'billing_last_name'      => array( 40, __( 'Nazwisko', 'rajled' ), array( 'form-row-last' ) ),
		'billing_address_1'      => array( 50, __( 'Ulica i numer', 'rajled' ), array( 'form-row-wide' ) ),
		'billing_address_2'      => array( 55, '', array( 'form-row-wide' ) ),
		'billing_postcode'       => array( 60, __( 'Kod pocztowy', 'rajled' ), array( 'form-row-first', 'rl-field--short' ) ),
		'billing_city'           => array( 70, __( 'Miejscowość', 'rajled' ), array( 'form-row-last' ) ),
		'billing_rajled_invoice' => array( 80, __( 'Chcę fakturę na firmę', 'rajled' ), null ),
		'billing_nip'            => array( 90, '', null ),
		'billing_company'        => array( 100, '', null ),
	);
	foreach ( $order as $key => $cfg ) {
		if ( ! isset( $fields['billing'][ $key ] ) ) {
			continue;
		}
		$fields['billing'][ $key ]['priority'] = $cfg[0];
		if ( $cfg[1] ) {
			$fields['billing'][ $key ]['label'] = $cfg[1];
		}
		if ( $cfg[2] ) {
			$keep                               = array_diff( (array) ( $fields['billing'][ $key ]['class'] ?? array() ), array( 'form-row-first', 'form-row-last', 'form-row-wide' ) );
			$fields['billing'][ $key ]['class'] = array_merge( $cfg[2], $keep );
		}
	}
	if ( isset( $fields['billing']['billing_address_2'] ) ) {
		$fields['billing']['billing_address_2']['placeholder'] = __( 'Numer lokalu, piętro (opcjonalnie)', 'rajled' );
	}
	if ( isset( $fields['order']['order_comments'] ) ) {
		$fields['order']['order_comments']['label']       = __( 'Uwagi do zamówienia (opcjonalnie)', 'rajled' );
		$fields['order']['order_comments']['placeholder'] = __( 'Np. godziny dostawy, informacje dla kuriera', 'rajled' );
	}
	return $fields;
}, 60 );

add_filter( 'woocommerce_order_button_text', fn() => __( 'Kupuję i płacę', 'rajled' ) );

/** Sekcja „Sposób dostawy” – w tabeli, bo wtyczki (InPost) dopisują wiersze <tr> przez akcje WooCommerce. */
function rl_checkout_shipping_html(): string {
	ob_start();
	echo '<div class="rl-co-shipping">';
	if ( WC()->cart && WC()->cart->needs_shipping() && WC()->cart->show_shipping() ) {
		echo '<table class="rl-co-shiptable"><tbody>';
		do_action( 'woocommerce_review_order_before_shipping' );
		wc_cart_totals_shipping_html();
		do_action( 'woocommerce_review_order_after_shipping' );
		echo '</tbody></table>';
	} else {
		echo '<p class="rl-co-note">' . esc_html__( 'To zamówienie nie wymaga wysyłki.', 'rajled' ) . '</p>';
	}
	echo '</div>';
	return (string) ob_get_clean();
}

/* Odświeżanie sekcji dostawy razem z podsumowaniem (zmiana adresu, metody, koszyka). */
add_filter( 'woocommerce_update_order_review_fragments', function ( $fragments ) {
	$fragments['.rl-co-shipping'] = rl_checkout_shipping_html();
	return $fragments;
} );

/** Wybrana metoda dostawy: nazwa i koszt do podsumowania. */
function rl_checkout_chosen_shipping(): ?array {
	$chosen   = WC()->session ? (array) WC()->session->get( 'chosen_shipping_methods', array() ) : array();
	$packages = WC()->shipping() ? WC()->shipping()->get_packages() : array();
	foreach ( $packages as $i => $package ) {
		$id = $chosen[ $i ] ?? '';
		if ( $id && isset( $package['rates'][ $id ] ) ) {
			$rate = $package['rates'][ $id ];
			$cost = (float) $rate->get_cost();
			if ( WC()->cart->display_prices_including_tax() ) {
				$cost += array_sum( (array) $rate->get_taxes() );
			}
			return array( 'label' => $rate->get_label(), 'cost' => $cost );
		}
	}
	return null;
}

/*
 * Podział na paczki: jeśli zamówienie ma kilka paczek, a potwierdzenie z koszyka nie pasuje do aktualnego koszyka,
 * klient zaznacza je w podsumowaniu. Zapis w zamówieniu: lista paczek i informacja o potwierdzeniu.
 */
function rl_checkout_split_confirmed( array $parcels ): bool {
	if ( count( $parcels ) < 2 ) {
		return true;
	}
	return WC()->session && WC()->session->get( 'rl_split_ok' ) === rl_cart_parcels_signature( $parcels );
}

add_action( 'woocommerce_after_checkout_validation', function ( $data, $errors ) {
	$parcels = rl_cart_parcels();
	if ( count( $parcels ) > 1 && ! rl_checkout_split_confirmed( $parcels ) && empty( $_POST['rl_split_confirm'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- nonce WooCommerce sprawdzony wcześniej
		$errors->add( 'rl_split', __( 'Potwierdź, że zamówienie zostanie wysłane w kilku paczkach o różnych terminach dostawy.', 'rajled' ) );
	}
}, 10, 2 );

add_action( 'woocommerce_checkout_create_order', function ( $order ) {
	$parcels = rl_cart_parcels();
	if ( ! $parcels ) {
		return;
	}
	$items = WC()->cart->get_cart();
	$out   = array();
	foreach ( $parcels as $p ) {
		$lines = array();
		foreach ( $p['items'] as $it ) {
			$cart_item = $items[ $it['key'] ] ?? null;
			if ( $cart_item ) {
				$lines[] = array( 'product_id' => (int) $cart_item['product_id'], 'variation_id' => (int) $cart_item['variation_id'], 'name' => $cart_item['data']->get_name(), 'qty' => (int) $it['qty'] );
			}
		}
		$out[] = array( 'no' => $p['no'], 'source' => $p['source'], 'lead' => $p['label'], 'items' => $lines );
	}
	$order->update_meta_data( '_rl_parcels', wp_json_encode( $out, JSON_UNESCAPED_UNICODE ) );
	$order->update_meta_data( '_rl_parcels_count', count( $out ) );
	if ( count( $out ) > 1 ) {
		$order->update_meta_data( '_rl_split_confirmed', 'yes' ); // walidacja wyżej nie przepuści zamówienia bez potwierdzenia
	}
} );

add_action( 'woocommerce_checkout_order_processed', function () {
	if ( WC()->session ) {
		WC()->session->__unset( 'rl_split_ok' );
	}
} );

/* Panel zamówienia: paczki pod adresem dostawy. */
add_action( 'woocommerce_admin_order_data_after_shipping_address', function ( $order ) {
	$parcels = json_decode( (string) $order->get_meta( '_rl_parcels' ), true );
	if ( ! $parcels ) {
		return;
	}
	echo '<div class="rl-admin-parcels"><p><strong>' . esc_html__( 'Paczki (wg źródła):', 'rajled' ) . '</strong></p><ol>';
	foreach ( $parcels as $p ) {
		$names = array_map( fn( $i ) => $i['name'] . ' × ' . $i['qty'], $p['items'] );
		echo '<li><strong>' . esc_html( $p['lead'] . ' [' . $p['source'] . ']' ) . '</strong><br>' . esc_html( implode( '; ', $names ) ) . '</li>';
	}
	echo '</ol>';
	if ( count( $parcels ) > 1 ) {
		echo '<p>' . esc_html__( 'Klient potwierdził podział na paczki.', 'rajled' ) . '</p>';
	}
	echo '</div>';
} );

/* Strona „Dziękujemy”: własne podsumowanie zamiast tabeli szczegółów WooCommerce (pozostałe akcje zostają – np. Trusted Shops, analityka). */
add_action( 'wp', function () {
	if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
		remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 );
	}
} );

/** Paczki zapisane w zamówieniu (przy składaniu). Starsze zamówienia: jedna lista bez podziału. */
function rl_order_parcels( WC_Order $order ): array {
	$parcels = json_decode( (string) $order->get_meta( '_rl_parcels' ), true );
	if ( is_array( $parcels ) && $parcels ) {
		return $parcels;
	}
	$items = array();
	foreach ( $order->get_items() as $item ) {
		$items[] = array( 'name' => $item->get_name(), 'qty' => (int) $item->get_quantity() );
	}
	return array( array( 'no' => 1, 'source' => '', 'lead' => '', 'items' => $items ) );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
		wp_enqueue_style( 'rajled-thankyou', RAJLED_URI . '/assets/css/thankyou.css', array( 'rajled-components' ), rl_asset_ver( 'assets/css/thankyou.css' ) );
		wp_dequeue_style( 'woocommerce-layout' );
		wp_dequeue_style( 'woocommerce-smallscreen' );
	}
}, 20 );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_wc_endpoint_url( 'order-received' ) ) {
		return;
	}
	wp_enqueue_style( 'rajled-checkout', RAJLED_URI . '/assets/css/checkout.css', array( 'rajled-components' ), rl_asset_ver( 'assets/css/checkout.css' ) );
	wp_enqueue_script( 'rajled-checkout', RAJLED_URI . '/assets/js/checkout.js', array(), rl_asset_ver( 'assets/js/checkout.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_add_inline_script( 'rajled-checkout', 'window.rlCheckout=' . wp_json_encode( array(
		'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
		'nipNonce' => wp_create_nonce( 'rajled_fetch_company_by_nip' ), // endpoint MU-pluginu „Rajled Custom Checkout UI”
		'nipReady' => has_action( 'wp_ajax_nopriv_rajled_fetch_company_by_nip' ) ? 1 : 0,
	) ) . ';', 'before' );
	wp_dequeue_style( 'woocommerce-layout' );
	wp_dequeue_style( 'woocommerce-smallscreen' );
}, 20 );

/**
 * Czy zamówienie czeka na potwierdzenie płatności od bramki (klient wrócił do sklepu przed powiadomieniem).
 *
 * Dotyczy bramek, które przekierowują klienta od razu po zapłacie (Przelewy24 bez opcji
 * „Wait for Payment Confirmation”). Lista prefiksów identyfikatorów bramek: filtr `rajled/thankyou/await_gateways`.
 */
function rl_order_awaits_payment( WC_Order $order ): bool {
	if ( $order->is_paid() || ! $order->has_status( 'pending' ) ) {
		return false;
	}
	$method = (string) $order->get_payment_method();
	foreach ( (array) apply_filters( 'rajled/thankyou/await_gateways', array( 'p24' ) ) as $prefix ) {
		if ( '' !== $prefix && 0 === strpos( $method, (string) $prefix ) ) {
			return true;
		}
	}
	return false;
}

/* Status płatności dla strony „Dziękujemy” (odpytuje ją assets/js/thankyou.js). Wymaga klucza zamówienia z adresu strony. */
add_action( 'rest_api_init', function () {
	register_rest_route(
		'rajled/v1',
		'/zamowienie-status',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'args'                => array(
				'id'  => array( 'required' => true, 'sanitize_callback' => 'absint' ),
				'key' => array( 'required' => true, 'sanitize_callback' => 'wc_clean' ),
			),
			'callback'            => function ( WP_REST_Request $req ) {
				$order = wc_get_order( (int) $req['id'] );
				if ( ! $order instanceof WC_Order || ! hash_equals( $order->get_order_key(), (string) $req['key'] ) ) {
					return new WP_Error( 'rl_order', __( 'Nie znaleziono zamówienia.', 'rajled' ), array( 'status' => 404 ) );
				}
				if ( $order->has_status( 'failed' ) ) {
					$status = 'failed';
				} elseif ( rl_order_awaits_payment( $order ) ) {
					$status = 'pending';
				} else {
					$status = 'done';
				}
				$res = new WP_REST_Response( array( 'status' => $status ) );
				$res->header( 'Cache-Control', 'no-store' );
				return $res;
			},
		)
	);
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
		wp_enqueue_script( 'rajled-thankyou', RAJLED_URI . '/assets/js/thankyou.js', array(), rl_asset_ver( 'assets/js/thankyou.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
}, 20 );

/*
 * GTM Kit: zdarzenie „purchase” dopiero po potwierdzeniu płatności. Gdy zamówienie czeka na bramkę,
 * strona odświeża się sama po potwierdzeniu i wtedy GTM Kit wysyła zakup (raz – pilnuje tego meta _gtmkit_order_tracked).
 */
add_filter( 'gtmkit_datalayer_exit_order_received', function ( $exit, $order ) {
	return ( $order instanceof WC_Order && rl_order_awaits_payment( $order ) ) ? true : $exit;
}, 10, 2 );
