<?php
/**
 * Dostęp do aktywnego DataProvidera.
 *
 * Moduł ZARZĄDZANIE podmienia źródło danych tak:
 *   add_filter( 'rajled/data_provider', fn() => new \RajledZarzadzanie\Provider() );
 */
defined( 'ABSPATH' ) || exit;

function rajled_data(): \Rajled\Data\Provider {
	static $provider = null;
	if ( null === $provider ) {
		$candidate = apply_filters( 'rajled/data_provider', null );
		$provider  = $candidate instanceof \Rajled\Data\Provider ? $candidate : new \Rajled\Data\Legacy_Provider();
	}
	return $provider;
}

/** Termin w czytelnej formie: „Wysyłka w 48 h”, „Dostawa do 10 dni roboczych”. */
function rl_lead_label( ?array $lead ): string {
	if ( ! $lead ) {
		return '';
	}
	$max = (int) ( $lead['max'] ?? 0 );
	if ( 'h' === ( $lead['unit'] ?? '' ) ) {
		/* translators: %d: liczba godzin */
		return sprintf( __( 'Wysyłka w %d h', 'rajled' ), $max );
	}
	/* translators: %d: liczba dni roboczych */
	return sprintf( __( 'Dostawa do %d dni roboczych', 'rajled' ), $max );
}
