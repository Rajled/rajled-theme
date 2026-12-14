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
3. **Menu kategorii**: `bash wp-content/themes/rajled/tools/setup-menu-kategorie.sh` (tworzy i przypisuje menu „Kategorie – motyw Rajled”). Pozostałe miejsca („Linki w nagłówku”, „Stopka – Zakupy/Pomoc/Firma”) w Wygląd → Menu.
4. Atrybut „Zastosowanie” (`pa_zastosowanie`) już istnieje w sklepie – grupa pól ACF pojawia się przy edycji jego termów.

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
assets/fonts            Inter (lokalnie, SIL OFL)
inc/config.php          dopasowanie do obecnych danych (kolejność atrybutów w „kluczowych cechach”)
tools/                  skrypty WP-CLI do konfiguracji stagingu
acf-json/               definicje pól ACF (prefiks rl_)
```

## Zasady
- **Dane sklepu tylko przez `rajled_data()`** (DataProvider). Szablony nie czytają meta pól ani wtyczek bezpośrednio. Moduł ZARZĄDZANIE podmieni źródło filtrem `rajled/data_provider` – bez zmian w szablonach.
- **Sloty** (`rajled_slot( 'product.availability', $args )`, shortcode `[rajled_slot name="…"]`) – miejsca wypełniane przez moduły; każdy ma domyślny renderer motywu.
- Pola ACF z prefiksem `rl_`; meta title/description w v1 zostają w Rank Math.
- Teksty interfejsu po polsku, przez funkcje tłumaczeń (`rajled`).
