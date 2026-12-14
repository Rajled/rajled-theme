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

	/** Czy provider obsługuje daną funkcję (np. 'split_delivery_prompt', 'shipping_engine'). */
	public function supports( string $feature ): bool;
}
