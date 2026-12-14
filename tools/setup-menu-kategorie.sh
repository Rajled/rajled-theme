#!/usr/bin/env bash
# Tworzy menu „Kategorie – motyw Rajled” z głównymi kategoriami sklepu i przypisuje je do miejsca „primary”.
# Uruchomienie (SSH, w katalogu strony): bash wp-content/themes/rajled/tools/setup-menu-kategorie.sh
# ID kategorii z eksportu z 14.12.2026 (wp term list product_cat).
set -euo pipefail

# Alias „wp” z ~/.bashrc nie działa w skryptach – WP-CLI uruchamiamy tu z większym limitem pamięci.
PHP_BIN="${PHP_BIN:-/usr/local/php83/bin/php}"
[ -x "$PHP_BIN" ] || PHP_BIN="$(command -v php)"
WP_BIN="${WP_BIN:-$(command -v wp)}"
wp() { "$PHP_BIN" -d memory_limit=1024M "$WP_BIN" "$@"; }

MENU="Kategorie – motyw Rajled"

if wp menu list --fields=name --format=csv | grep -qx "\"\?${MENU}\"\?"; then
	echo "Menu „${MENU}” już istnieje – nic nie zmieniam."
	exit 0
fi

wp menu create "${MENU}"

# Kolejność jak na makietach / rajled.eu
for TERM in \
	27005 `# Lampy LED` \
	26695 `# Żarówki LED` \
	26706 `# Taśmy LED i Akcesoria` \
	26757 `# Zasilacze` \
	26693 `# Oświetlenie zewnętrzne LED` \
	26714 `# Naświetlacze LED` \
	27041 `# Dla domu` \
	26932 `# PROMOCJE`
do
	wp menu item add-term "${MENU}" product_cat "${TERM}"
done

wp menu location assign "${MENU}" primary

# Opcjonalnie – istniejące menu do stopki (sprawdź wcześniej ich zawartość: wp menu item list "Dół strony"):
# wp menu location assign "Dół strony" footer-1
# wp menu location assign "Stopka 2" footer-2

echo "Gotowe. Sprawdź: Wygląd → Menu."
