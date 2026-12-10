/**
 * Product card kit behaviour.
 *
 * - Wishlist heart and Compare toggle: stand-ins until a wishlist / compare plugin is wired in.
 *   Chosen product IDs are kept in this browser (localStorage "shelfgrid:wishlist" / "shelfgrid:compare"),
 *   every button for the same product follows, and a "shelfgrid:wishlist" / "shelfgrid:compare" event
 *   fires on document with { id, active, ids } so a real feature can listen.
 * - Deal countdown ([data-shelfgrid-countdown] = the sale's end, Unix seconds): ticks every second
 *   and stops at zero with "Deal ended". It never restarts.
 * - Quick add on touch screens: the "+" toggle opens the card's variant chips.
 * - Quantity stepper (list blocks): keeps the card's add to cart data-quantity in step.
 * - Flip cards: the turn buttons (.shelfgrid-flip__turn) flip the card for touch screens and
 *   keyboards (mouse and pen flip it on hover), then focus the turn button on the visible face.
 */
( function () {
	'use strict';

	/* ---- Flip cards ------------------------------------------------------ */

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest && e.target.closest( '.shelfgrid-flip__turn' );
		if ( ! btn ) {
			return;
		}
		e.preventDefault();
		var card = btn.closest( '.shelfgrid-kc' );
		if ( ! card ) {
			return;
		}
		var on = ! card.classList.contains( 'is-flipped' );
		card.classList.toggle( 'is-flipped', on );
		Array.prototype.forEach.call( card.querySelectorAll( '.shelfgrid-flip__turn' ), function ( b ) {
			b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		} );
		var next = card.querySelector( ( on ? '.shelfgrid-flip__back' : '.shelfgrid-flip__front' ) + ' .shelfgrid-flip__turn' );
		if ( next ) {
			next.focus( { preventScroll: true } );
		}
	} );

	/* ---- Stored toggles (wishlist, compare) ----------------------------- */

	var TOGGLES = [
		{ key: 'shelfgrid:wishlist', event: 'shelfgrid:wishlist', selector: '.shelfgrid-kc__wish[data-product-id]', pop: true },
		{ key: 'shelfgrid:compare', event: 'shelfgrid:compare', selector: '.shelfgrid-kc__compare[data-product-id]', pop: false },
	];

	function load( key ) {
		try {
			var ids = JSON.parse( window.localStorage.getItem( key ) || '[]' );
			return Array.isArray( ids ) ? ids.map( String ) : [];
		} catch ( e ) {
			return [];
		}
	}

	function save( key, ids ) {
		try {
			window.localStorage.setItem( key, JSON.stringify( ids ) );
		} catch ( e ) {}
	}

	function paint( root, toggle, ids ) {
		Array.prototype.forEach.call( ( root || document ).querySelectorAll( toggle.selector ), function ( btn ) {
			var on = ids.indexOf( btn.getAttribute( 'data-product-id' ) ) > -1;
			btn.classList.toggle( 'is-active', on );
			btn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		if ( ! e.target.closest ) {
			return;
		}
		TOGGLES.forEach( function ( toggle ) {
			var btn = e.target.closest( toggle.selector );
			if ( ! btn ) {
				return;
			}
			e.preventDefault();
			var id = btn.getAttribute( 'data-product-id' );
			var ids = load( toggle.key );
			var at = ids.indexOf( id );
			var active = at < 0;
			if ( active ) {
				ids.push( id );
			} else {
				ids.splice( at, 1 );
			}
			save( toggle.key, ids );
			paint( document, toggle, ids );
			if ( active && toggle.pop ) {
				btn.classList.remove( 'is-pop' );
				void btn.offsetWidth; // restart the pop animation
				btn.classList.add( 'is-pop' );
			}
			document.dispatchEvent( new CustomEvent( toggle.event, { detail: { id: id, active: active, ids: ids } } ) );
		} );

		// Quick add on touch screens: "+" opens / closes the card's chips.
		var qa = e.target.closest( '.shelfgrid-kc__qa-toggle' );
		if ( qa ) {
			e.preventDefault();
			var card = qa.closest( '.shelfgrid-kc' );
			var open = ! card.classList.contains( 'is-open' );
			card.classList.toggle( 'is-open', open );
			qa.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}
	} );

	/* ---- Quantity stepper -------------------------------------------------- */

	// Clamps the stepper and copies it to the card's add to cart data-quantity (wc-add-to-cart.js
	// reads data-* attributes on every click, so the next add sends the new amount).
	function setQty( input, value ) {
		var max = parseInt( input.getAttribute( 'max' ), 10 );
		var n = Math.max( 1, parseInt( value, 10 ) || 1 );
		if ( max > 0 ) {
			n = Math.min( n, max );
		}
		input.value = n;
		var card = input.closest( '.shelfgrid-kc' );
		var cart = card && card.querySelector( '.shelfgrid-kc__cart[data-product_id]' );
		if ( cart ) {
			cart.setAttribute( 'data-quantity', n );
		}
	}

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest && e.target.closest( '.shelfgrid-kc__qty-btn' );
		if ( btn ) {
			var input = btn.parentNode.querySelector( '.shelfgrid-kc__qty-input' );
			setQty( input, parseInt( input.value, 10 ) + parseInt( btn.getAttribute( 'data-step' ), 10 ) );
		}
	} );
	document.addEventListener( 'change', function ( e ) {
		if ( e.target.classList && e.target.classList.contains( 'shelfgrid-kc__qty-input' ) ) {
			setQty( e.target, e.target.value );
		}
	} );

	/* ---- Deal countdown ---------------------------------------------------- */

	var timers = [];

	function pad( n ) {
		return ( n < 10 ? '0' : '' ) + n;
	}

	function tick() {
		var now = Math.floor( Date.now() / 1000 );
		timers = timers.filter( function ( el ) {
			if ( ! el.isConnected ) {
				return false;
			}
			var left = parseInt( el.getAttribute( 'data-shelfgrid-countdown' ), 10 ) - now;
			if ( left <= 0 ) {
				el.classList.add( 'is-ended' );
				return false; // stops here for good
			}
			var values = { d: Math.floor( left / 86400 ), h: Math.floor( left % 86400 / 3600 ), m: Math.floor( left % 3600 / 60 ), s: left % 60 };
			Object.keys( values ).forEach( function ( k ) {
				var b = el.querySelector( '[data-cd="' + k + '"]' );
				if ( b ) {
					b.textContent = pad( values[ k ] );
				}
			} );
			return true;
		} );
		if ( timers.length ) {
			window.setTimeout( tick, 1000 - Date.now() % 1000 );
		}
	}

	function addTimers( root ) {
		var start = ! timers.length;
		Array.prototype.forEach.call( root.querySelectorAll( '[data-shelfgrid-countdown]' ), function ( el ) {
			if ( timers.indexOf( el ) < 0 ) {
				timers.push( el );
			}
		} );
		if ( start && timers.length ) {
			tick();
		}
	}

	/* ---- Boot -------------------------------------------------------------- */

	function init( root ) {
		TOGGLES.forEach( function ( toggle ) {
			paint( root, toggle, load( toggle.key ) );
		} );
		addTimers( root );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			init( document );
		} );
	} else {
		init( document );
	}

	// Cards added later (editor previews) pick up the saved state and their timers.
	if ( window.MutationObserver ) {
		new MutationObserver( function ( mutations ) {
			mutations.forEach( function ( m ) {
				Array.prototype.forEach.call( m.addedNodes, function ( node ) {
					if ( 1 === node.nodeType && node.querySelector && node.querySelector( '.shelfgrid-kc' ) ) {
						init( node );
					}
				} );
			} );
		} ).observe( document.documentElement, { childList: true, subtree: true } );
	}
}() );
