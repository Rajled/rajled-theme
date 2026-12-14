/* Rajled – karta produktu (bez jQuery). Wszystko działa też bez JS; skrypt tylko ulepsza. */
( function () {
	'use strict';

	var desktop = window.matchMedia( '(min-width: 900px)' );
	var money = new Intl.NumberFormat( 'pl-PL', { style: 'currency', currency: 'PLN' } );
	var $ = function ( sel, root ) { return ( root || document ).querySelector( sel ); };
	var $$ = function ( sel, root ) { return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) ); };

	/* 1. Sekcje: na komputerze zawsze otwarte, na telefonie rozwijane. */
	var sections = $$( '.rl-sec' );
	function syncSections() {
		sections.forEach( function ( d ) {
			if ( desktop.matches ) {
				d.open = true;
			}
		} );
	}
	sections.forEach( function ( d ) {
		d.addEventListener( 'toggle', function () {
			if ( desktop.matches && ! d.open ) {
				d.open = true;
			}
		} );
	} );
	desktop.addEventListener( 'change', syncSections );
	syncSections();

	/* Link do sekcji (np. „★ 4,8 (12 opinii)”) otwiera ją także na telefonie. */
	document.addEventListener( 'click', function ( e ) {
		var a = e.target.closest( 'a[href^="#"]' );
		var target = a && a.getAttribute( 'href' ).length > 1 ? document.getElementById( a.getAttribute( 'href' ).slice( 1 ) ) : null;
		if ( target && target.tagName === 'DETAILS' ) {
			target.open = true;
		}
	} );

	/* 2. Długi opis zwinięty do ok. 230 px z przyciskiem „Pokaż pełny opis”. */
	$$( '[data-rl-collapse]' ).forEach( function ( box ) {
		var btn = box.parentNode.querySelector( '[data-rl-collapse-toggle]' );
		if ( ! btn || box.scrollHeight < 360 ) {
			return;
		}
		box.classList.add( 'is-collapsed' );
		btn.hidden = false;
		btn.addEventListener( 'click', function () {
			var open = box.classList.toggle( 'is-collapsed' ) === false;
			btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			btn.textContent = open ? 'Zwiń opis' : 'Pokaż pełny opis';
			if ( ! open ) {
				box.closest( '.rl-sec' ).scrollIntoView( { block: 'start' } );
			}
		} );
	} );

	/* 3. Galeria: miniatury przewijają zdjęcia; licznik na telefonie. */
	$$( '[data-rl-gallery]' ).forEach( function ( g ) {
		var track = $( '[data-rl-track]', g );
		var thumbs = $$( '[data-rl-goto]', g );
		var counter = $( '[data-rl-current]', g );
		var current = 0;
		function mark( i ) {
			current = i;
			thumbs.forEach( function ( t, n ) {
				if ( n === i ) {
					t.setAttribute( 'aria-current', 'true' );
				} else {
					t.removeAttribute( 'aria-current' );
				}
			} );
			if ( counter ) {
				counter.textContent = String( i + 1 );
			}
		}
		thumbs.forEach( function ( t ) {
			t.addEventListener( 'click', function () {
				var i = parseInt( t.getAttribute( 'data-rl-goto' ), 10 );
				track.scrollTo( { left: i * track.clientWidth, behavior: 'smooth' } );
				mark( i );
			} );
		} );
		var raf = 0;
		track.addEventListener( 'scroll', function () {
			cancelAnimationFrame( raf );
			raf = requestAnimationFrame( function () {
				var i = Math.round( track.scrollLeft / Math.max( 1, track.clientWidth ) );
				if ( i !== current ) {
					mark( i );
				}
			} );
		} );
		track.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowRight' || e.key === 'ArrowLeft' ) {
				e.preventDefault();
				var i = Math.max( 0, Math.min( track.children.length - 1, current + ( e.key === 'ArrowRight' ? 1 : -1 ) ) );
				track.scrollTo( { left: i * track.clientWidth, behavior: 'smooth' } );
				mark( i );
			}
		} );
	} );

	var buy = $( '[data-rl-buy]' );
	if ( buy ) {
		var price = parseFloat( buy.getAttribute( 'data-price' ) || '0' );
		var submit = $( '.single_add_to_cart_button', buy );
		var baseLabel = submit ? submit.textContent.trim() : '';
		var avail = $( '[data-rl-avail]', buy );
		var availData = avail ? JSON.parse( avail.getAttribute( 'data-rl-avail' ) || '{}' ) : null;

		/* 4. Przyciski − / + przy polu ilości (pole WooCommerce zostaje). */
		$$( '.quantity', buy ).forEach( function ( q ) {
			var input = $( 'input.qty', q );
			if ( ! input || input.type === 'hidden' ) {
				return;
			}
			q.classList.add( 'rl-qty' );
			function step( dir ) {
				var s = parseFloat( input.step ) || 1;
				var min = input.min !== '' ? parseFloat( input.min ) : 1;
				var max = input.max !== '' ? parseFloat( input.max ) : Infinity;
				var v = ( parseFloat( input.value ) || min ) + dir * s;
				input.value = String( Math.max( min, Math.min( max, v ) ) );
				input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
				input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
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
			input.addEventListener( 'input', update );
		} );

		/* 5–6. Suma na przycisku i dostępność dla wybranej ilości (podział na przesyłki). */
		function update() {
			var input = $( 'input.qty', buy );
			var qty = Math.max( 1, parseInt( input ? input.value : '1', 10 ) || 1 );
			if ( submit && price > 0 ) {
				submit.textContent = baseLabel + ' · ' + money.format( price * qty );
			}
			if ( availData && availData.status === 'instock' && availData.sources ) {
				renderAvail( qty );
			}
		}

		function renderAvail( qty ) {
			var left = qty;
			var parts = [];
			availData.sources.forEach( function ( s ) {
				if ( left <= 0 || s.qty <= 0 ) {
					return;
				}
				var take = Math.min( left, s.qty );
				var last = parts[ parts.length - 1 ];
				if ( last && last.key === s.key ) {
					last.qty += take;
				} else {
					parts.push( { qty: take, lead: s.lead, key: s.key } );
				}
				left -= take;
			} );
			avail.textContent = '';
			var title = document.createElement( 'p' );
			title.className = 'rl-avail__title';
			avail.appendChild( title );
			if ( left > 0 ) {
				avail.className = 'rl-avail rl-avail--split';
				title.textContent = 'Dostępnych: ' + ( qty - left ) + ' szt.';
				var note = document.createElement( 'p' );
				note.className = 'rl-avail__note';
				note.textContent = 'Zmniejsz ilość lub zapytaj o termin dostawy większej partii.';
				avail.appendChild( note );
				return;
			}
			if ( parts.length < 2 ) {
				avail.className = 'rl-avail rl-avail--instock';
				title.textContent = parts.length ? parts[ 0 ].lead : '';
				return;
			}
			avail.className = 'rl-avail rl-avail--split';
			title.textContent = 'Dostawa w częściach';
			var ul = document.createElement( 'ul' );
			ul.className = 'rl-avail__parts';
			parts.forEach( function ( p ) {
				var li = document.createElement( 'li' );
				li.textContent = p.qty + ' szt. – ' + p.lead.charAt( 0 ).toLowerCase() + p.lead.slice( 1 );
				ul.appendChild( li );
			} );
			avail.appendChild( ul );
			var fix = document.createElement( 'button' );
			fix.type = 'button';
			fix.className = 'rl-avail__fix';
			fix.textContent = 'Zmniejsz do ' + parts[ 0 ].qty + ' szt. – ' + parts[ 0 ].lead.charAt( 0 ).toLowerCase() + parts[ 0 ].lead.slice( 1 );
			fix.addEventListener( 'click', function () {
				var input = $( 'input.qty', buy );
				input.value = String( parts[ 0 ].qty );
				input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
				input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			} );
			avail.appendChild( fix );
		}
		update();

		/* 7. Warianty jako przyciski (lista WooCommerce zostaje ukryta i jest źródłem prawdy). */
		$$( 'table.variations select', buy ).forEach( function ( select ) {
			var wrap = document.createElement( 'div' );
			wrap.className = 'rl-pills';
			wrap.setAttribute( 'role', 'group' );
			var label = select.closest( 'tr' ) && $( 'th label', select.closest( 'tr' ) );
			if ( label ) {
				wrap.setAttribute( 'aria-label', label.textContent.trim() );
			}
			select.classList.add( 'rl-visually-hidden' );
			select.setAttribute( 'tabindex', '-1' );
			select.parentNode.insertBefore( wrap, select );
			function build() {
				wrap.textContent = '';
				Array.prototype.forEach.call( select.options, function ( o ) {
					if ( ! o.value ) {
						return;
					}
					var b = document.createElement( 'button' );
					b.type = 'button';
					b.className = 'rl-pill';
					b.textContent = o.textContent;
					b.disabled = o.disabled;
					b.setAttribute( 'aria-pressed', select.value === o.value ? 'true' : 'false' );
					b.addEventListener( 'click', function () {
						select.value = select.value === o.value ? '' : o.value;
						select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
					} );
					wrap.appendChild( b );
				} );
			}
			build();
			select.addEventListener( 'change', build );
			new MutationObserver( build ).observe( select, { childList: true, subtree: true, attributes: true, attributeFilter: [ 'disabled', 'class' ] } );
		} );
	}

	/* 8. Szuflada „Wszystkie parametry” (<dialog>); klik w tło zamyka. */
	document.addEventListener( 'click', function ( e ) {
		var opener = e.target.closest( '[data-rl-open]' );
		if ( opener ) {
			var dlg = document.getElementById( opener.getAttribute( 'data-rl-open' ) );
			if ( dlg && dlg.showModal ) {
				dlg.showModal();
			}
			return;
		}
		if ( e.target.tagName === 'DIALOG' && e.target.open ) {
			e.target.close();
		}
	} );

	/* 9. Zestaw: suma zaznaczonych. */
	$$( '[data-rl-kit]' ).forEach( function ( form ) {
		var boxes = $$( 'input[type="checkbox"][data-price]', form );
		var total = $( '[data-rl-kit-total]', form );
		var count = $( '[data-rl-kit-count]', form );
		var submitKit = $( 'button[type="submit"]', form );
		function sum() {
			var s = 0;
			var n = 0;
			boxes.forEach( function ( b ) {
				if ( b.checked ) {
					s += parseFloat( b.getAttribute( 'data-price' ) ) || 0;
					n++;
				}
			} );
			total.textContent = money.format( s );
			count.textContent = '(' + n + ' ' + ( n === 1 ? 'produkt' : ( n % 10 >= 2 && n % 10 <= 4 && ( n % 100 < 12 || n % 100 > 14 ) ? 'produkty' : 'produktów' ) ) + ')';
			submitKit.disabled = boxes.filter( function ( b ) { return b.checked && ! b.disabled; } ).length === 0;
		}
		boxes.forEach( function ( b ) { b.addEventListener( 'change', sum ); } );
		sum();
	} );

	/* 10. Pasek zakupu na telefonie: widoczny, gdy główny przycisk jest poza ekranem. */
	var sticky = $( '[data-rl-sticky]' );
	var mainBtn = buy && $( '.single_add_to_cart_button', buy );
	if ( sticky && mainBtn && 'IntersectionObserver' in window ) {
		new IntersectionObserver( function ( entries ) {
			sticky.hidden = desktop.matches || entries[ 0 ].isIntersecting || entries[ 0 ].boundingClientRect.top > 0;
		} ).observe( mainBtn );
		$( '[data-rl-sticky-buy]', sticky ).addEventListener( 'click', function () {
			if ( mainBtn.classList.contains( 'disabled' ) ) {
				buy.scrollIntoView( { behavior: 'smooth', block: 'center' } );
			} else {
				mainBtn.click();
			}
		} );
	}
} )();
