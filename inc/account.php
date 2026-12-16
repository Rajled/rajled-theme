<?php
/**
 * Moje konto: menu z ikonami, statusy i etapy zamówienia, przesyłki, zakładanie konta po zakupie (strona „Dziękujemy”).
 * Zastępuje wtyczkę „ADWEBS – Fix <br> w Moje konto” (etykiety menu ustawia motyw).
 */
defined( 'ABSPATH' ) || exit;

/* Menu konta: polskie nazwy, kolejność, bez „Pobrań”, gdy klient nie ma plików do pobrania. */
add_filter( 'woocommerce_account_menu_items', function ( $items ) {
	$labels = array(
		'dashboard'       => __( 'Pulpit', 'rajled' ),
		'orders'          => __( 'Zamówienia', 'rajled' ),
		'downloads'       => __( 'Pobrania', 'rajled' ),
		'edit-address'    => __( 'Adresy i faktura', 'rajled' ),
		'edit-account'    => __( 'Dane konta', 'rajled' ),
		'customer-logout' => __( 'Wyloguj się', 'rajled' ),
	);
	$out = array();
	foreach ( (array) $items as $key => $label ) {
		if ( 'downloads' === $key && ! rl_customer_has_downloads() ) {
			continue;
		}
		$out[ $key ] = $labels[ $key ] ?? trim( preg_replace( '#<\s*br\s*/?>#i', ' ', (string) $label ) );
	}
	return $out;
}, 100 );

/** Czy klient ma pliki do pobrania (sklep zwykle ich nie sprzedaje). */
function rl_customer_has_downloads(): bool {
	$uid = get_current_user_id();
	return $uid && function_exists( 'wc_get_customer_available_downloads' ) && (bool) wc_get_customer_available_downloads( $uid );
}

/** Ikona pozycji menu konta. */
function rl_account_icon( string $endpoint ): string {
	$map = array(
		'dashboard'       => 'pulpit',
		'orders'          => 'paczka',
		'downloads'       => 'pobierz',
		'edit-address'    => 'adres',
		'edit-account'    => 'user',
		'customer-logout' => 'wyloguj',
	);
	return rl_icon( $map[ $endpoint ] ?? 'arrow', 20 );
}

/**
 * Status zamówienia dla klienta: etykieta, ton plakietki, etap 0–3 (Przyjęte → W przygotowaniu → Wysłane → Zrealizowane)
 * albo -1 (anulowane, zwrócone, nieudane – bez paska etapów).
 *
 * @return array{label:string, tone:string, step:int}
 */
function rl_order_state( WC_Order $order ): array {
	$status   = $order->get_status();
	$shipped  = (bool) rajled_data()->order_tracking( $order );
	$names    = array(
		'przesyka-w-drodze' => __( 'Przesyłka w drodze', 'rajled' ), // status z base.com (na stagingu niezarejestrowany)
		'on-hold'           => __( 'Czeka na płatność', 'rajled' ),
		'pending'           => __( 'Czeka na płatność', 'rajled' ),
	);
	$label = $names[ $status ] ?? wc_get_order_status_name( $status );
	switch ( $status ) {
		case 'pending':
		case 'on-hold':
			return array( 'label' => $label, 'tone' => 'warn', 'step' => 0 );
		case 'processing':
			return array( 'label' => $shipped ? __( 'Wysłane', 'rajled' ) : $label, 'tone' => 'info', 'step' => $shipped ? 2 : 1 );
		case 'przesyka-w-drodze':
			return array( 'label' => $label, 'tone' => 'info', 'step' => 2 );
		case 'completed':
			return array( 'label' => $label, 'tone' => 'ok', 'step' => 3 );
		case 'cancelled':
		case 'refunded':
		case 'failed':
			return array( 'label' => $label, 'tone' => 'off', 'step' => -1 );
	}
	return array( 'label' => $label, 'tone' => 'info', 'step' => $shipped ? 2 : 1 );
}

/** Pasek etapów zamówienia (ten sam wygląd co na stronie „Dziękujemy”). */
function rl_order_steps_html( int $step ): string {
	if ( $step < 0 ) {
		return '';
	}
	$steps = array( __( 'Przyjęte', 'rajled' ), __( 'W przygotowaniu', 'rajled' ), __( 'Wysłane', 'rajled' ), __( 'Zrealizowane', 'rajled' ) );
	$html  = '<ol class="rl-ty-status" aria-label="' . esc_attr__( 'Etap zamówienia', 'rajled' ) . '">';
	foreach ( $steps as $i => $name ) {
		$cls   = $i < $step ? 'is-done' : ( $i === $step ? 'is-current' : '' );
		$cur   = $i === $step ? ' aria-current="step"' : '';
		$html .= '<li class="' . esc_attr( $cls ) . '"' . $cur . '>' . esc_html( $name ) . '</li>';
	}
	return $html . '</ol>';
}

/** Lista numerów przesyłek z linkami do śledzenia. */
function rl_order_tracking_html( WC_Order $order ): string {
	$rows = rajled_data()->order_tracking( $order );
	if ( ! $rows ) {
		return '';
	}
	$html = '<ul class="rl-acc-track">';
	foreach ( $rows as $row ) {
		$carrier = $row['carrier'] ? strtoupper( $row['carrier'] ) : __( 'Przesyłka', 'rajled' );
		$html   .= '<li><span class="rl-acc-track__carrier">' . esc_html( $carrier ) . '</span> <span class="rl-acc-track__nr">' . esc_html( $row['number'] ) . '</span>';
		if ( $row['url'] ) {
			$html .= ' <a class="rl-acc-track__link" href="' . esc_url( $row['url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Śledź przesyłkę', 'rajled' ) . ' ' . rl_icon( 'zewn', 14 ) . '<span class="screen-reader-text"> ' . esc_html__( '(otwiera się w nowej karcie)', 'rajled' ) . '</span></a>';
		}
		$html .= '</li>';
	}
	return $html . '</ul>';
}

/* Style konta (także logowanie, reset hasła, odstąpienie od umowy). */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
		return;
	}
	wp_enqueue_style( 'rajled-thankyou', RAJLED_URI . '/assets/css/thankyou.css', array( 'rajled-components' ), rl_asset_ver( 'assets/css/thankyou.css' ) );
	wp_enqueue_style( 'rajled-account', RAJLED_URI . '/assets/css/account.css', array( 'rajled-components', 'rajled-thankyou' ), rl_asset_ver( 'assets/css/account.css' ) );
	wp_dequeue_style( 'woocommerce-layout' );
	wp_dequeue_style( 'woocommerce-smallscreen' );
}, 20 );

/* Zamówienia gościa z tym samym e-mailem trafiają na konto przy logowaniu (np. ktoś kupił bez logowania). */
add_action( 'wp_login', function ( $login, $user ) {
	if ( $user instanceof WP_User && in_array( 'customer', (array) $user->roles, true ) && function_exists( 'wc_update_new_customer_past_orders' ) ) {
		wc_update_new_customer_past_orders( $user->ID );
	}
}, 10, 2 );

/*
 * Konto po zakupie: formularz na stronie „Dziękujemy” (gość) → konto z e-maila zamówienia, przypisanie zamówień,
 * WooCommerce wysyła e-mail z linkiem do ustawienia hasła. Bez automatycznego logowania (link z kluczem zamówienia
 * mógł trafić do kogoś innego). Warunki: zgodny klucz zamówienia, zamówienie gościa, najwyżej 7 dni.
 */
add_action( 'template_redirect', function () {
	if ( empty( $_POST['rl_create_account'] ) || empty( $_POST['rl_order'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$order_id = absint( $_POST['rl_order'] ); // phpcs:ignore WordPress.Security.NonceVerification
	$back     = wp_get_referer() ?: home_url( '/' );
	if ( ! isset( $_POST['_rl_acc'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_rl_acc'] ) ), 'rl_create_account_' . $order_id ) ) {
		wc_add_notice( __( 'Sesja wygasła. Odśwież stronę i spróbuj ponownie.', 'rajled' ), 'error' );
		wp_safe_redirect( $back );
		exit;
	}
	$order = wc_get_order( $order_id );
	$key   = isset( $_POST['rl_key'] ) ? sanitize_text_field( wp_unslash( $_POST['rl_key'] ) ) : '';
	if ( ! $order || ! hash_equals( (string) $order->get_order_key(), $key ) || $order->get_user_id() || is_user_logged_in() ) {
		wp_safe_redirect( $back );
		exit;
	}
	$created = $order->get_date_created();
	if ( ! $created || $created->getTimestamp() < time() - 7 * DAY_IN_SECONDS ) {
		wc_add_notice( __( 'Ten link jest już nieaktualny. Załóż konto na stronie „Moje konto”.', 'rajled' ), 'notice' );
		wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
		exit;
	}
	$email = (string) $order->get_billing_email();
	if ( email_exists( $email ) ) {
		wc_add_notice( __( 'Na ten adres jest już konto. Zaloguj się – to zamówienie pojawi się na nim automatycznie.', 'rajled' ), 'notice' );
		wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
		exit;
	}
	$user_id = wc_create_new_customer(
		$email,
		'',
		'',
		array(
			'first_name' => $order->get_billing_first_name(),
			'last_name'  => $order->get_billing_last_name(),
		)
	);
	if ( is_wp_error( $user_id ) ) {
		wc_add_notice( $user_id->get_error_message(), 'error' );
		wp_safe_redirect( $back );
		exit;
	}
	// Dane z zamówienia jako domyślne adresy (z NIP-em i firmą z pól zamówienia).
	$customer = new WC_Customer( $user_id );
	foreach ( array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'postcode', 'country', 'state', 'phone' ) as $f ) {
		$customer->{"set_billing_$f"}( $order->{"get_billing_$f"}() );
		if ( 'phone' !== $f ) {
			$customer->{"set_shipping_$f"}( $order->{"get_shipping_$f"}() );
		}
	}
	$customer->set_billing_email( $email );
	$customer->save();
	if ( $order->get_meta( '_billing_nip' ) ) {
		update_user_meta( $user_id, 'billing_nip', sanitize_text_field( (string) $order->get_meta( '_billing_nip' ) ) );
	}
	wc_update_new_customer_past_orders( $user_id );
	$order->add_order_note( __( 'Klient założył konto ze strony „Dziękujemy” – zamówienie przypisane do konta.', 'rajled' ) );
	wc_add_notice(
		/* translators: %s: adres e-mail */
		sprintf( __( 'Konto założone. Na adres %s wysłaliśmy link do ustawienia hasła.', 'rajled' ), $email ),
		'success'
	);
	wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) ); // strona zamówienia konta wymaga już zalogowania
	exit;
} );

/* Przypomnienie i ustawienie hasła: nagłówek strony (page.php nie wypisuje tytułu stron WooCommerce). */
add_action( 'woocommerce_before_lost_password_form', function () {
	echo '<h1 class="rl-acc__title rl-acc-login__title">' . esc_html__( 'Nie pamiętasz hasła?', 'rajled' ) . '</h1>';
} );
add_action( 'woocommerce_before_reset_password_form', function () {
	echo '<h1 class="rl-acc__title rl-acc-login__title">' . esc_html__( 'Ustaw nowe hasło', 'rajled' ) . '</h1>';
} );
