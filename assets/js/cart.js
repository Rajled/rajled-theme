/* Rajled – koszyk (bez jQuery): −/+ i automatyczna aktualizacja, „Zmniejsz do N szt.”, potwierdzenie podziału. */
( function () {
	'use strict';

	document.documentElement.classList.add( 'rl-js' );
	var form = document.querySelector( '[data-rl-cart-form]' );
	if ( ! form ) {
		return;
	}
	var update = form.querySelector( '[data-rl-update]' );
	var timer = 0;

	/* Wysłanie formularza przyciskiem „Zaktualizuj koszyk” (WooCommerce rozpoznaje name="update_cart"). */
	function submitUpdate( delay ) {
		clearTimeout( timer );
		timer = setTimeout( function () {
			form.classList.add( 'is-loading' );
			if ( form.requestSubmit ) {
				form.requestSubmit( update );
			} else {
				update.click();
			}
		}, delay );
	}

	Array.prototype.forEach.call( form.querySelectorAll( '.quantity' ), function ( q ) {
		var input = q.querySelector( 'input.qty' );
		if ( ! input || input.type === 'hidden' ) {
			return;
		}
		function step( dir ) {
			var s = parseFloat( input.step ) || 1;
			var min = input.min !== '' ? parseFloat( input.min ) : 0;
			var max = input.max !== '' ? parseFloat( input.max ) : Infinity;
			var v = ( parseFloat( input.value ) || 0 ) + dir * s;
			input.value = String( Math.max( min, Math.min( max, v ) ) );
			submitUpdate( 700 );
		}
		[ [ -1, 'Zmniejsz ilość', '−' ], [ 1, 'Zwiększ ilość', '+' ] ].forEach( function ( cfg ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'rl-qty__btn';
			b.setAttribute( 'aria-label', cfg[ 1 ] );
			b.textContent = cfg[ 2 ];
			b.addEventListener( 'click', function () { step( cfg[ 0 ] ); } );
			if ( cfg[ 0 ] < 0 ) {
				q.insertBefore( b, input );
			} else {
				q.appendChild( b );
			}
		} );
		input.addEventListener( 'change', function () { submitUpdate( 400 ); } );
		input.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Enter' ) {
				e.preventDefault();
				submitUpdate( 0 );
			}
		} );
	} );

	/* „Nie chcesz czekać? Zmniejsz do N szt.” */
	Array.prototype.forEach.call( form.querySelectorAll( '[data-rl-setqty]' ), function ( btn ) {
		btn.addEventListener( 'click', function () {
			var input = form.querySelector( 'input[name="cart[' + btn.getAttribute( 'data-rl-setqty' ) + '][qty]"]' );
			if ( input ) {
				input.value = btn.getAttribute( 'data-qty' );
				submitUpdate( 0 );
			}
		} );
	} );

	/* Potwierdzenie podziału na paczki: podpowiedź znika po zaznaczeniu. */
	var proceed = document.getElementById( 'rl-proceed' );
	var consent = proceed && proceed.querySelector( '[data-rl-consent]' );
	if ( consent ) {
		var sync = function () { proceed.classList.toggle( 'is-ok', consent.checked ); };
		consent.addEventListener( 'change', sync );
		sync();
	}

	/* Po dodaniu produktu z propozycji – przeładowanie, żeby przeliczyć przesyłki. */
	document.addEventListener( 'rl:added-to-cart', function () {
		window.location.reload();
	} );
} )();
