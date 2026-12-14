/* Rajled – skrypty motywu (bez jQuery). */
( function () {
	'use strict';

	/* Przełącznik jasny / ciemny: wybór klienta w ciasteczku rl_theme na 30 dni (ma pierwszeństwo przed godziną). */
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '[data-rl-theme-toggle]' );
		if ( ! btn ) {
			return;
		}
		var root = document.documentElement;
		var next = root.getAttribute( 'data-theme' ) === 'dark' ? 'light' : 'dark';
		root.setAttribute( 'data-theme', next );
		document.cookie = 'rl_theme=' + next + '; path=/; max-age=' + 60 * 60 * 24 * 30 + '; SameSite=Lax';
		btn.setAttribute( 'aria-pressed', next === 'dark' ? 'true' : 'false' );
	} );
} )();
