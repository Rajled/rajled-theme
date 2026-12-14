<?php
/**
 * Konfiguracja dopasowana do obecnych danych sklepu (eksport atrybutów i kategorii, 14.12.2026).
 * Docelowo te listy zastąpi słownik atrybutów modułu ZARZĄDZANIE.
 */
defined( 'ABSPATH' ) || exit;

/*
 * Kluczowe cechy (ikony pod tytułem, kafelek): tylko te atrybuty, w tej kolejności.
 * Pominięte celowo: certyfikaty, gwarancja, materiał, seria, kod produktu, marka, zastosowanie, nowość, kolory obudowy.
 */
add_filter( 'rajled/key_feature_attributes', function () {
	return array(
		'pa_moc',
		'pa_napiecie',
		'pa_strumien-lm',
		'pa_barwa-swiatla',
		'pa_temperatura-barwowa',
		'pa_klasa-szczelnosci',
		'pa_trzonek',
		'pa_cri',
		'pa_kat-swiecenia',
		'pa_sciemnianie',
		'pa_typ-modulu-led',
		'pa_ilosc-led',
		'pa_szerokosc-tasmy',
		'pa_punkt-ciecia',
		'pa_napiecie-wyjsciowe',
		'pa_czujnik-ruchu',
	);
} );

/*
 * Kafelki korzyści na karcie produktu. Teksty do potwierdzenia (zwrot: ustawowo 14 dni – wpisz faktyczny termin sklepu).
 */
add_filter( 'rajled/product/benefits', function () {
	$threshold = rajled_data()->free_shipping_threshold();
	$phone     = (string) rl_option( 'rl_telefon', '' );
	return array(
		array(
			'title' => __( 'Dostawa', 'rajled' ),
			/* translators: %s: kwota */
			'text'  => sprintf( __( 'Paczkomat, kurier · gratis od %s', 'rajled' ), rl_money( $threshold ) ),
		),
		array(
			'title' => __( 'Zwrot 30 dni', 'rajled' ),
			'text'  => __( 'Bez podawania przyczyny', 'rajled' ),
		),
		array(
			'title' => __( 'Doradca', 'rajled' ),
			'text'  => $phone ? $phone : __( 'Pomożemy dobrać produkt', 'rajled' ),
			'url'   => $phone ? 'tel:' . preg_replace( '/[^\d+]/', '', $phone ) : '',
		),
	);
} );

/*
 * Zestawy filtrów Adwebs (WooCommerce → Zestawy filtrów) dla list produktów.
 * Stan ze starej strony (14.12.2026): prawie wszędzie „Basic” (126973), promocje – „Promocje” (127462).
 * Zestawy „Wynik wyszukiwania” i „Przeznaczenie” istniały, ale nie były podpięte – teraz są.
 * Podkategoria bez wpisu w mapie dziedziczy zestaw po najbliższym przodku.
 */
/** Czy zestaw Adwebs ma skonfigurowane filtry (pusty zestaw nic nie wyświetla). */
function rl_filter_set_ready( int $id ): bool {
	$config = json_decode( (string) get_post_meta( $id, '_adwebs_pf_config', true ), true );
	return 'publish' === get_post_status( $id ) && ! empty( $config['filters'] );
}

/* Pusty lub nieopublikowany zestaw → Basic, żeby lista nigdy nie została bez filtrów. */
add_filter( 'rajled/archive/filter_set', function ( $set ) {
	return ( $set && 126973 !== (int) $set && ! rl_filter_set_ready( (int) $set ) ) ? 126973 : $set;
}, 20 );

add_filter( 'rajled/archive/filter_set', function ( $set, $object ) {
	$basic = 126973;
	$map   = array(
		26932 => 127462, // PROMOCJE
		26755 => 127053, // Szynosystemy
		26688 => 127039, // Lampy LED Ścienne i Sufitowe (w tym Kinkiety)
		26727 => 127042, // Lampy LED hermetyczne i belki (podkategoria ściennych – ma własny zestaw)
		26811 => 127037, // Profile Aluminiowe (z kloszami, akcesoriami i meblowymi)
	);

	if ( is_search() ) {
		return 127199; // Wynik wyszukiwania
	}
	if ( $object instanceof WP_Term ) {
		if ( 'pa_zastosowanie' === $object->taxonomy ) {
			return 127326; // Przeznaczenie
		}
		foreach ( array_merge( array( $object->term_id ), get_ancestors( $object->term_id, $object->taxonomy ) ) as $id ) {
			if ( ! empty( $map[ $id ] ) ) {
				return (int) $map[ $id ];
			}
		}
	}
	return $basic;
}, 10, 2 );
