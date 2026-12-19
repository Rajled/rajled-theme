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

	/* Menu na telefonie: panel z lewej, Esc i klik w tło zamykają, fokus wraca na przycisk. */
	var menuBtn = document.querySelector( '[data-rl-menu-toggle]' );
	var menu = document.querySelector( '[data-rl-menu]' );
	var backdrop = document.querySelector( '.rl-menu__backdrop' );
	function setMenu( open ) {
		document.documentElement.classList.toggle( 'rl-menu-open', open );
		menuBtn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		if ( backdrop ) {
			backdrop.hidden = ! open;
		}
		if ( open ) {
			var first = menu.querySelector( '.rl-menu__close' );
			if ( first ) {
				first.focus();
			}
		} else {
			menuBtn.focus();
		}
	}
	if ( menuBtn && menu ) {
		menuBtn.addEventListener( 'click', function () {
			setMenu( menuBtn.getAttribute( 'aria-expanded' ) !== 'true' );
		} );
		Array.prototype.forEach.call( document.querySelectorAll( '[data-rl-menu-close]' ), function ( el ) {
			el.addEventListener( 'click', function () { setMenu( false ); } );
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && document.documentElement.classList.contains( 'rl-menu-open' ) ) {
				setMenu( false );
			}
		} );
	}

	/*
	 * Przycisk ustawień zgód WPConsent (w shadow DOM wtyczki) w prawym dolnym rogu, w wysokości pasków zakupu.
	 * Paski zakupu na telefonie zostawiają po prawej miejsce na ten przycisk (cart.css, product.css).
	 */
	var consentTries = 0;
	( function placeConsent() {
		var host = document.getElementById( 'wpconsent-container' );
		if ( host && host.shadowRoot ) {
			if ( ! host.shadowRoot.getElementById( 'rl-consent-pos' ) ) {
				var css = document.createElement( 'style' );
				css.id = 'rl-consent-pos';
				css.textContent = '#wpconsent-consent-floating{left:auto!important;right:16px!important;bottom:calc(12px + env(safe-area-inset-bottom))!important}';
				host.shadowRoot.appendChild( css );
			}
			return;
		}
		if ( consentTries++ < 20 ) {
			setTimeout( placeConsent, 500 );
		}
	} )();

	/* Zwijana treść (długi opis produktu, treść SEO listy): data-rl-collapse + przycisk data-rl-collapse-toggle. */
	Array.prototype.forEach.call( document.querySelectorAll( '[data-rl-collapse]' ), function ( box ) {
		var btn = box.parentNode.querySelector( '[data-rl-collapse-toggle]' );
		if ( ! btn || box.scrollHeight < 360 ) {
			return;
		}
		var more = btn.textContent;
		box.classList.add( 'is-collapsed' );
		btn.hidden = false;
		btn.addEventListener( 'click', function () {
			var open = ! box.classList.toggle( 'is-collapsed' );
			btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			btn.textContent = open ? 'Zwiń' : more;
			if ( ! open ) {
				box.scrollIntoView( { block: 'start' } );
			}
		} );
	} );

	/* Komunikaty dla czytników ekranu. */
	var live = document.createElement( 'p' );
	live.className = 'rl-visually-hidden';
	live.setAttribute( 'aria-live', 'polite' );
	document.body.appendChild( live );

	/* Zdarzenie add_to_cart dla GTM (format GTM Kit) – kafelek ma dane pozycji w data-rl-item. */
	function trackAdd( btn ) {
		var raw = btn.getAttribute( 'data-rl-item' );
		if ( ! raw ) {
			return;
		}
		try {
			var item = JSON.parse( raw );
			item.quantity = 1;
			var q = ( window.gtmkit && window.gtmkit.events && window.gtmkit.events.push ) ? window.gtmkit.events : ( window.dataLayer = window.dataLayer || [] );
			var cur = ( window.gtmkit_data && window.gtmkit_data.wc && window.gtmkit_data.wc.currency ) || item.currency || 'PLN';
			q.push( { ecommerce: null } );
			q.push( { event: 'add_to_cart', ecommerce: { currency: cur, value: parseFloat( item.price ) || 0, items: [ item ] } } );
		} catch ( err ) {}
	}

	/* Przycisk „+” na kafelku: dodanie do koszyka przez wc-ajax (bez przeładowania). Bez JS działa link ?add-to-cart. */
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '[data-rl-add]' );
		if ( ! btn || ! window.rlTheme || ! window.fetch ) {
			return;
		}
		e.preventDefault();
		btn.classList.add( 'is-loading' );
		var body = new URLSearchParams();
		body.append( 'product_id', btn.getAttribute( 'data-rl-add' ) );
		body.append( 'quantity', '1' );
		fetch( window.rlTheme.wcAjax.replace( '%%endpoint%%', 'add_to_cart' ), { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( data ) {
				btn.classList.remove( 'is-loading' );
				if ( ! data || data.error ) {
					window.location.href = ( data && data.product_url ) || btn.href;
					return;
				}
				Object.keys( data.fragments || {} ).forEach( function ( sel ) {
					Array.prototype.forEach.call( document.querySelectorAll( sel ), function ( el ) {
						el.outerHTML = data.fragments[ sel ];
					} );
				} );
				btn.classList.add( 'is-added' );
				btn.textContent = '✓';
				live.textContent = 'Dodano do koszyka.';
				setTimeout( function () {
					btn.classList.remove( 'is-added' );
					btn.textContent = '+';
				}, 2000 );
				trackAdd( btn );
				document.dispatchEvent( new CustomEvent( 'rl:added-to-cart', { detail: data } ) );
			} )
			.catch( function () {
				window.location.href = btn.href;
			} );
	} );
} )();
