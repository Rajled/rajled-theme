# Instrukcje dla pracy nad motywem Rajled

- Język: komentarze w kodzie i teksty interfejsu po polsku; teksty przez `__()` / `esc_html__()` z domeną `rajled`.
- Dane sklepu wyłącznie przez `rajled_data()` (interfejs `Rajled\Data\Provider`). Nowe potrzeby danych = nowa metoda w interfejsie + implementacja w `Legacy_Provider`, nie bezpośrednie `get_post_meta` w szablonach.
- Miejsca, które w przyszłości wypełnią moduły (ZARZĄDZANIE, SPRZEDAŻ, MARKETING), robimy jako sloty z domyślnym rendererem (`inc/slots/defaults.php`, HTML w `parts/slots/`).
- Pola ACF: prefiks `rl_`, definicje w `acf-json/` (zapis z panelu ACF trafia tam automatycznie).
- Bez Elementora, bez Gutenberga, bez jQuery na froncie. CSS na zmiennych z `assets/css/tokens.css` (jasny/ciemny przez `data-theme`).
- Każda strona w dwóch wersjach: komputer i telefon (makiety: artefakt Design „Rajled – makieta karty produktu”).
- Dostępność: prawdziwe `<button>`/`<a>`, `aria-label` przy ikonach, kontrast min. 4.5:1, cele dotyku ≥ 44 px.
- Escapowanie wyjścia (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`) zawsze.
- Przed commitem: `php -l` na zmienionych plikach PHP.
- Gałęzie: praca na `develop`, do `main` przez pull request.
