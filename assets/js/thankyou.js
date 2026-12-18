/* Rajled – strona „Dziękujemy”: czekanie na potwierdzenie płatności z bramki (bez jQuery). */
( function () {
	'use strict';

	var box = document.querySelector( '[data-rl-await]' );
	if ( ! box || ! window.fetch ) {
		return;
	}

	var url = box.getAttribute( 'data-rl-await' );
	var tries = 0;
	var max = 40; // ok. 2 minuty (co 3 s)

	function giveUp() {
		box.classList.add( 'is-timeout' );
		box.textContent = box.getAttribute( 'data-rl-timeout' ) || '';
	}

	function check() {
		tries++;
		fetch( url, { credentials: 'same-origin', cache: 'no-store' } )
			.then( function ( r ) {
				return r.ok ? r.json() : null;
			} )
			.then( function ( d ) {
				if ( d && ( 'done' === d.status || 'failed' === d.status ) ) {
					window.location.reload();
					return;
				}
				if ( tries < max ) {
					window.setTimeout( check, 3000 );
				} else {
					giveUp();
				}
			} )
			.catch( function () {
				if ( tries < max ) {
					window.setTimeout( check, 5000 );
				} else {
					giveUp();
				}
			} );
	}

	window.setTimeout( check, 2000 );
}() );
