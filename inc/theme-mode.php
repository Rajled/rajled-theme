<?php
/**
 * Jasny / ciemny wygląd nagłówka i hero (decyzja 51).
 *  - bez wyboru klienta: jasny od godziny rl_jasny_od do rl_ciemny_od (domyślnie 8–20), poza tym ciemny – wg zegara przeglądarki,
 *  - wybór klienta (przycisk w nagłówku) zapisany w ciasteczku rl_theme na 30 dni i ma pierwszeństwo,
 *  - atrybut data-theme na <html> ustawiany skryptem w <head> przed narysowaniem strony (bez błysku, zgodne z cache stron).
 */
defined( 'ABSPATH' ) || exit;

function rl_theme_hours(): array {
	$light = (int) rl_option( 'rl_jasny_od', 8 );
	$dark  = (int) rl_option( 'rl_ciemny_od', 20 );
	return array( max( 0, min( 23, $light ) ), max( 0, min( 23, $dark ) ) );
}

function rl_theme_toggle_enabled(): bool {
	return (bool) rl_option( 'rl_przelacznik', true );
}

add_action( 'wp_head', function () {
	[ $light, $dark ] = rl_theme_hours();
	?>
<script>(function(d){d.documentElement.classList.add('rl-js');try{var m=d.cookie.match(/(?:^|; )rl_theme=(light|dark)/),t=m?m[1]:null;if(!t){var h=new Date().getHours();t=(h>=<?php echo (int) $light; ?>&&h<<?php echo (int) $dark; ?>)?'light':'dark';}d.documentElement.setAttribute('data-theme',t);}catch(e){d.documentElement.setAttribute('data-theme','light');}})(document);</script>
	<?php
}, 1 );
