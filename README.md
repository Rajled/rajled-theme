# Motyw Rajled

Własny motyw sklepu **rajled.pl** (WordPress + WooCommerce). Bez Elementora, edytor klasyczny (TinyMCE) + ACF PRO.

## Wymagania
WordPress 6.5+, PHP 8.1+ (serwer: 8.3), WooCommerce, ACF PRO 6.2+.

## Wdrożenie na staging (`staging.rajled.pl`)

Pierwszy raz (SSH, w katalogu strony):

```bash
cd ~/domains/staging.rajled.pl/public_html/wp-content/themes
git clone -b develop https://github.com/Rajled/rajled-theme.git rajled
```

Aktualizacja:

```bash
cd ~/domains/staging.rajled.pl/public_html/wp-content/themes/rajled
git pull
```

Włączenie motywu: `wp theme activate rajled` (lub Wygląd → Motywy). Powrót do starego motywu: `wp theme activate <poprzedni>`.

Po włączeniu:
1. **ACF → Grupy pól**: jeśli widać „Synchronizacja dostępna”, zsynchronizuj grupy z motywu (definicje w `acf-json/`).
2. **Rajled – ustawienia**: uzupełnij pasek górny, link „Dobierz światło”, logo (jasne/ciemne), dane firmy.
3. **Wygląd → Menu**: przypisz menu do miejsc „Kategorie”, „Linki w nagłówku”, „Stopka – Zakupy/Pomoc/Firma”.
4. **Produkty → Atrybuty**: utwórz „Zastosowanie” (`pa_zastosowanie`, archiwa włączone).

## Gałęzie
- `develop` – bieżąca praca, wdrażana na staging,
- `main` – wersja zatwierdzona do produkcji (scalana z `develop` przez pull request).

## Struktura

```
functions.php           ładowanie modułów motywu
inc/
  setup.php             wsparcie motywu, menu, rozmiary obrazków, CPT „Eksperci”
  editor.php            edytor klasyczny, ograniczony pasek TinyMCE
  acf.php               acf-json w motywie, strona „Rajled – ustawienia”
  theme-mode.php        jasny/ciemny wygląd (godziny + wybór klienta w ciasteczku)
  data/                 DataProvider: kontrakt + adapter „obecny stan” (Woo + Stock Locations + ACF)
  slots/                sloty i ich domyślne renderery
  woocommerce.php       wsparcie WooCommerce, licznik koszyka
parts/                  części szablonów (nagłówek, stopka, sloty, ikony SVG)
assets/css, assets/js   style i skrypty (bez jQuery)
acf-json/               definicje pól ACF (prefiks rl_)
```

## Zasady
- **Dane sklepu tylko przez `rajled_data()`** (DataProvider). Szablony nie czytają meta pól ani wtyczek bezpośrednio. Moduł ZARZĄDZANIE podmieni źródło filtrem `rajled/data_provider` – bez zmian w szablonach.
- **Sloty** (`rajled_slot( 'product.availability', $args )`, shortcode `[rajled_slot name="…"]`) – miejsca wypełniane przez moduły; każdy ma domyślny renderer motywu.
- Pola ACF z prefiksem `rl_`; meta title/description w v1 zostają w Rank Math.
- Teksty interfejsu po polsku, przez funkcje tłumaczeń (`rajled`).
