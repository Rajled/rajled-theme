/*
 * Rajled – zamówienie (bez jQuery). Faktura na firmę (pokazywanie NIP i nazwy firmy, „Pobierz z GUS”),
 * pasek „Do zapłaty” na telefonie. Odświeżanie podsumowania, metody dostawy i płatności – WooCommerce.
 */
( function () {
	'use strict';

	var cfg = window.rlCheckout || {};
	var form = document.querySelector( 'form.rl-co' );
	if ( ! form ) {
		return;
	}

	function fire( el ) {
		el.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		el.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	}

	/* Faktura na firmę: pola NIP i nazwy firmy widoczne i wymagane tylko po zaznaczeniu. */
	var invoice = document.getElementById( 'billing_rajled_invoice' );
	var nipRow = document.getElementById( 'billing_nip_field' );
	var companyRow = document.getElementById( 'billing_company_field' );

	function setRequired( row, on ) {
		if ( ! row ) {
			return;
		}
		row.classList.toggle( 'rl-is-hidden', ! on );
		row.classList.toggle( 'validate-required', on );
		var input = row.querySelector( 'input' );
		if ( input ) {
			input.required = on;
			input.setAttribute( 'aria-required', on ? 'true' : 'false' );
		}
		var label = row.querySelector( 'label' );
		if ( label ) {
			var opt = label.querySelector( '.optional' );
			if ( opt ) {
				opt.hidden = on;
			}
			var req = label.querySelector( '.required' );
			if ( on && ! req ) {
				req = document.createElement( 'abbr' );
				req.className = 'required';
				req.title = 'wymagane';
				req.textContent = '*';
				label.appendChild( document.createTextNode( ' ' ) );
				label.appendChild( req );
			} else if ( ! on && req ) {
				req.remove();
			}
		}
	}

	function syncInvoice() {
		var on = !! ( invoice && invoice.checked );
		setRequired( nipRow, on );
		setRequired( companyRow, on );
	}

	if ( invoice ) {
		invoice.addEventListener( 'change', syncInvoice );
		syncInvoice();
	}

	/* „Pobierz z GUS”: endpoint MU-pluginu (GUS REGON, a gdy brak – biała lista MF). */
	var nip = document.getElementById( 'billing_nip' );
	if ( nip && cfg.nipReady && window.fetch ) {
		var wrap = document.createElement( 'div' );
		wrap.className = 'rl-nip';
		nip.parentNode.insertBefore( wrap, nip );
		wrap.appendChild( nip );
		var btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'rl-nip__btn';
		btn.textContent = 'Pobierz z GUS';
		wrap.appendChild( btn );
		var msg = document.createElement( 'p' );
		msg.className = 'rl-nip__msg';
		msg.setAttribute( 'aria-live', 'polite' );
		wrap.parentNode.appendChild( msg );

		var say = function ( text, isError ) {
			msg.textContent = text || '';
			msg.classList.toggle( 'is-error', !! isError );
		};

		btn.addEventListener( 'click', function () {
			var value = String( nip.value || '' ).replace( /\D+/g, '' );
			if ( value.length !== 10 ) {
				say( 'Podaj 10-cyfrowy NIP.', true );
				nip.focus();
				return;
			}
			say( '' );
			btn.classList.add( 'is-loading' );
			btn.textContent = 'Pobieram…';
			var body = new URLSearchParams();
			body.append( 'action', 'rajled_fetch_company_by_nip' );
			body.append( 'nonce', cfg.nipNonce );
			body.append( 'nip', value );
			fetch( cfg.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } )
				.then( function ( r ) { return r.json(); } )
				.then( function ( res ) {
					if ( ! res || ! res.success || ! res.data || ! res.data.name ) {
						say( ( res && res.data && res.data.message ) || 'Nie znaleziono firmy dla tego NIP. Wpisz dane ręcznie.', true );
						return;
					}
					var d = res.data;
					var map = { billing_company: d.name, billing_address_1: d.street, billing_postcode: d.postcode, billing_city: d.city };
					Object.keys( map ).forEach( function ( id ) {
						var el = document.getElementById( id );
						if ( el && map[ id ] ) {
							el.value = map[ id ];
							fire( el );
						}
					} );
					say( 'Uzupełniono dane firmy. Sprawdź, czy się zgadzają.' );
				} )
				.catch( function () {
					say( 'Nie udało się pobrać danych. Wpisz je ręcznie.', true );
				} )
				.then( function () {
					btn.classList.remove( 'is-loading' );
					btn.textContent = 'Pobierz z GUS';
				} );
		} );
	}

	/* Pasek „Do zapłaty” na telefonie: suma z podsumowania (odświeżanego przez WooCommerce), przycisk = „Kupuję i płacę”. */
	var bar = document.querySelector( '[data-rl-cobar]' );
	var aside = document.querySelector( '.rl-co__aside' );
	if ( bar && aside ) {
		var totalEl = bar.querySelector( '[data-rl-cobar-total]' );
		var syncTotal = function () {
			var amount = aside.querySelector( '.order-total .woocommerce-Price-amount' );
			totalEl.textContent = amount ? amount.textContent.trim() : '';
		};
		syncTotal();
		new MutationObserver( syncTotal ).observe( aside, { childList: true, subtree: true } );

		bar.querySelector( '[data-rl-cobar-btn]' ).addEventListener( 'click', function () {
			var place = document.getElementById( 'place_order' );
			if ( place ) {
				place.scrollIntoView( { behavior: 'smooth', block: 'center' } );
				place.click();
			}
		} );

		var placeWrap = aside.querySelector( '.rl-co-place' );
		if ( placeWrap && 'IntersectionObserver' in window ) {
			new IntersectionObserver( function ( entries ) {
				bar.hidden = entries[ 0 ].isIntersecting;
			} ).observe( placeWrap );
		}
	}
} )();

/*
 * Zabezpieczenie przeliczania zamówienia (skrypt WooCommerce, jQuery): jeśli podsumowanie zostanie zablokowane
 * dłużej niż 8 s (np. przerwane zapytanie przy szybkim klikaniu), odblokuj je i przelicz jeszcze raz – raz.
 */
( function ( $ ) {
	'use strict';
	if ( ! $ ) {
		return;
	}
	var timer = 0;
	var retried = false;
	var areas = '.woocommerce-checkout-payment, .woocommerce-checkout-review-order-table';
	$( document.body ).on( 'update_checkout', function () {
		clearTimeout( timer );
		timer = setTimeout( function () {
			if ( ! document.querySelector( '.woocommerce-checkout-review-order-table .blockUI, .woocommerce-checkout-payment .blockUI' ) ) {
				return;
			}
			$( areas ).unblock();
			if ( ! retried ) {
				retried = true;
				$( document.body ).trigger( 'update_checkout' );
			}
		}, 8000 );
	} );
	$( document.body ).on( 'updated_checkout', function () {
		clearTimeout( timer );
		retried = false;
	} );
} )( window.jQuery );
