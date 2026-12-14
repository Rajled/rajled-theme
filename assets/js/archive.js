/* Rajled – lista produktów (bez jQuery): panel filtrów na telefonie, sortowanie, „Pokaż kolejne produkty”. */
( function () {
	'use strict';

	var panel = document.querySelector( '[data-rl-filters]' );
	var opener = document.querySelector( '[data-rl-filters-open]' );

	/* Panel filtrów (telefon). Bez JS działa kotwica #rl-filters. */
	function openFilters( e ) {
		if ( e ) {
			e.preventDefault();
		}
		panel.classList.add( 'is-open' );
		document.body.classList.add( 'rl-no-scroll' );
		var close = panel.querySelector( '.rl-filters__close' );
		if ( close ) {
			close.focus();
		}
	}
	function closeFilters( e ) {
		if ( e ) {
			e.preventDefault();
		}
		panel.classList.remove( 'is-open' );
		document.body.classList.remove( 'rl-no-scroll' );
		if ( window.location.hash === '#rl-filters' ) {
			history.replaceState( null, '', window.location.pathname + window.location.search );
		}
		if ( opener ) {
			opener.focus();
		}
	}
	if ( panel ) {
		if ( opener ) {
			opener.addEventListener( 'click', openFilters );
		}
		Array.prototype.forEach.call( panel.querySelectorAll( '[data-rl-filters-close]' ), function ( el ) {
			el.addEventListener( 'click', closeFilters );
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && panel.classList.contains( 'is-open' ) ) {
				closeFilters();
			}
		} );
		if ( window.location.hash === '#rl-filters' ) {
			openFilters();
		}
	}

	/* Sortowanie: wysłanie formularza WooCommerce po zmianie. */
	Array.prototype.forEach.call( document.querySelectorAll( '.woocommerce-ordering select' ), function ( select ) {
		select.setAttribute( 'aria-label', 'Sortuj' );
		select.addEventListener( 'change', function () {
			select.form.submit();
		} );
	} );

	/* „Pokaż kolejne produkty”: dociąga następną stronę i dokleja kafelki. Bez JS – zwykły link / paginacja. */
	var more = document.querySelector( '[data-rl-more]' );
	var grid = document.querySelector( '[data-rl-grid]' );
	var pagination = document.querySelector( '[data-rl-pagination]' );
	if ( more && grid && window.fetch && window.DOMParser ) {
		if ( pagination ) {
			pagination.hidden = true;
		}
		more.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			more.classList.add( 'is-loading' );
			fetch( more.href, { credentials: 'same-origin' } )
				.then( function ( r ) { return r.text(); } )
				.then( function ( html ) {
					var doc = new DOMParser().parseFromString( html, 'text/html' );
					var items = doc.querySelectorAll( '[data-rl-grid] > li' );
					var first = null;
					Array.prototype.forEach.call( items, function ( li ) {
						var node = document.importNode( li, true );
						first = first || node;
						grid.appendChild( node );
					} );
					var next = doc.querySelector( '[data-rl-more]' );
					more.classList.remove( 'is-loading' );
					if ( next ) {
						more.href = next.href;
					} else {
						more.parentNode.remove();
					}
					var link = first && first.querySelector( '.rl-card__link' );
					if ( link ) {
						link.focus( { preventScroll: true } );
					}
				} )
				.catch( function () {
					window.location.href = more.href;
				} );
		} );
	}
} )();
