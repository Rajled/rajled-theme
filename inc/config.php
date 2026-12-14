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
