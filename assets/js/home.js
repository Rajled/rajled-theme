/* Rajled – strona główna: zakładki „Polecamy” (ARIA tabs, strzałki). Bez JS – wszystkie listy jedna pod drugą. */
( function () {
	'use strict';
	Array.prototype.forEach.call( document.querySelectorAll( '[data-rl-tabs]' ), function ( box ) {
		var list = box.querySelector( '[role="tablist"]' );
		var tabs = Array.prototype.slice.call( box.querySelectorAll( '[role="tab"]' ) );
		if ( ! list || tabs.length < 2 ) {
			return;
		}
		list.hidden = false;
		function select( tab, focus ) {
			tabs.forEach( function ( t ) {
				var on = t === tab;
				t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				t.tabIndex = on ? 0 : -1;
				document.getElementById( t.getAttribute( 'aria-controls' ) ).hidden = ! on;
			} );
			if ( focus ) {
				tab.focus();
			}
		}
		tabs.forEach( function ( t, i ) {
			t.addEventListener( 'click', function () { select( t ); } );
			t.addEventListener( 'keydown', function ( e ) {
				var n = e.key === 'ArrowRight' ? 1 : ( e.key === 'ArrowLeft' ? -1 : 0 );
				if ( n ) {
					e.preventDefault();
					select( tabs[ ( i + n + tabs.length ) % tabs.length ], true );
				}
			} );
		} );
		select( tabs.filter( function ( t ) { return t.getAttribute( 'aria-selected' ) === 'true'; } )[ 0 ] || tabs[ 0 ] );
	} );
} )();
