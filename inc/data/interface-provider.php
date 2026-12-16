<?php
/**
 * Kontrakt DataProvider – jedyne źródło danych sklepu dla szablonów.
 *
 * Dziś: Rajled\Data\Legacy_Provider (WooCommerce + Stock Locations + ACF).
 * Docelowo: provider modułu ZARZĄDZANIE (lokalna kopia danych z silnika) – rejestrowany filtrem 'rajled/data_provider'.
 * Zmiana providera nie wymaga zmian w szablonach.
 */
namespace Rajled\Data;

defined( 'ABSPATH' ) || exit;

interface Provider {

	/**
	 * Dostępność produktu dla danej ilości.
	 *
	 * @return array{
	 *   status: 'instock'|'outofstock'|'backorder',
	 *   total: int,
	 *   sources: array<int, array{key:string,label:string,qty:int,lead:array{max:int,unit:'h'|'business_days'}}>,
	 *   split: array<int, array{qty:int,source:string,lead:array{max:int,unit:string}}>,
	 *   is_split: bool,
	 *   fastest: ?array{max:int,unit:string},
	 *   restock_date: ?string
	 * }
	 */
	public function availability( \WC_Product $product, int $qty = 1 ): array;

	/**
	 * Kluczowe cechy produktu (ikony pod tytułem, kafelek).
	 *
	 * @return array<int, array{key:string,label:string,value:string}>
	 */
	public function key_features( \WC_Product $product, int $limit = 7 ): array;

	/** Próg darmowej dostawy w zł (wartość całego koszyka). */
	public function free_shipping_threshold(): float;

	/**
	 * Rekomendacje: 'better' (lepsza wersja), 'bundle' (zestaw), 'similar' (podobne).
	 *
	 * @return array<int, array{id:int,qty?:int,note?:string}>
	 */
	public function recommendations( \WC_Product $product, string $type, int $limit = 4 ): array;

	/**
	 * Wszystkie parametry w grupach (szuflada „Wszystkie parametry”). Pierwsza grupa zaczyna się od najważniejszych.
	 *
	 * @return array<int, array{title:string, rows: array<int, array{key:string,label:string,value:string}>}>
	 */
	public function parameters( \WC_Product $product ): array;

	/**
	 * Opis produktu: lead i sekcje (Gdzie się sprawdzi?, Na co zwrócić uwagę?, Montaż) albo zwykły opis.
	 *
	 * @return array{lead:string, sections: array<int, array{title:string, html:string}>, html:string}
	 */
	public function description( \WC_Product $product ): array;

	/**
	 * Dokumenty do pobrania i dane zgodności.
	 *
	 * @return array{files: array<int, array{name:string,type:string,url:string}>, eprel:string, brand:string}
	 */
	public function documents( \WC_Product $product ): array;

	/**
	 * Najczęstsze pytania.
	 *
	 * @return array<int, array{q:string, a:string}>
	 */
	public function faq( \WC_Product $product ): array;

	/**
	 * Warunek zapytania WP_Query dla filtra „Wysyłka w 48 h” (pusta tablica = filtr niedostępny).
	 *
	 * @return array meta_query
	 */
	public function fast_shipping_meta_query(): array;

	/**
	 * Podział pozycji koszyka na przesyłki (decyzja 46: jedna przesyłka na źródło – hurtownię lub magazyn).
	 * Pozycja może trafić do kilku przesyłek, gdy jej ilość przekracza zapas w najszybszym źródle.
	 *
	 * @param array<string, array{product: \WC_Product, qty: int}> $lines Klucz pozycji koszyka => produkt i ilość.
	 * @return array<int, array{source:string, lead:?array, items: array<int, array{key:string, qty:int, partial:bool}>}>
	 *         Przesyłki od najszybszej; lead = null dla pozycji na zamówienie.
	 */
	public function cart_parcels( array $lines ): array;

	/**
	 * Produkty w promocji do wyróżnienia (hero strony głównej): od największej obniżki,
	 * tylko widoczne, dostępne i ze zdjęciem.
	 *
	 * @return array{count:int, ids:int[]} count – liczba opublikowanych produktów w promocji.
	 */
	public function promotions( int $limit = 4 ): array;

	/**
	 * Numery przesyłek zamówienia (dziś: meta zapisywane przez base.com / Eight Gate i wtyczkę InPost).
	 *
	 * @return array<int, array{number:string, carrier:string, url:string}>
	 */
	public function order_tracking( \WC_Order $order ): array;

	/** Czy provider obsługuje daną funkcję (np. 'split_delivery_prompt', 'shipping_engine'). */
	public function supports( string $feature ): bool;
}
