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
