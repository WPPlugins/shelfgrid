/**
 * ShelfGrid ShelfGrid Slider — Hero Grow Slider (ShelfGrid Slider "Avatar" style).
 *
 * The active item fills the frame; the following items wait as thumbnails.
 * Going to an item: its frame layer is placed exactly over its thumbnail
 * (position, size, corner radius), then a CSS transition grows it to the full
 * frame on top of the old item, which fades and scales out. The strip shifts so
 * the next item is first. The item's layers then play (layers.js).
 */
( function ( win, doc ) {
	'use strict';

	function parse( json ) {
		try {
			return JSON.parse( json || '{}' ) || {};
		} catch ( e ) {
			return {};
		}
	}

	function reducedMotion() {
		return !! ( win.matchMedia && win.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	}

	function ms( value, fallback ) {
		var v = String( value || '' ).trim();
		var n = parseFloat( v );
		if ( ! isFinite( n ) ) {
			return fallback;
		}
		return /ms$/.test( v ) ? n : /s$/.test( v ) ? n * 1000 : n;
	}

	function mount( root ) {
		if ( root.__shelfgridphs ) {
			return;
		}
		root.__shelfgridphs = true;

		var run = parse( root.getAttribute( 'data-shelfgrid-phs' ) );
		var Layers = win.ShelfGridPSLayers;
		var stage = root.querySelector( '.shelfgrid-phs__stage' );
		var items = Array.prototype.slice.call( root.querySelectorAll( '.shelfgrid-phs__item' ) );
		var thumbs = Array.prototype.slice.call( root.querySelectorAll( '.shelfgrid-phs__thumb' ) );
		var strip = root.querySelector( '.shelfgrid-phs__thumbs' );
		var nextBtn = root.querySelector( '.shelfgrid-phs__next' );
		var n = items.length;
		var current = 0;
		var busy = false;
		var timer = 0;
		var hovering = false;

		if ( n < 2 ) {
			return;
		}

		function content( i ) {
			return items[ i ].firstElementChild;
		}

		function duration() {
			return reducedMotion() ? 0 : ms( getComputedStyle( root ).getPropertyValue( '--shelfgrid-phs-dur' ), 1000 );
		}

		/* Thumbnails: slot 0 = the item after the current one. ------------ */

		function slotOf( i ) {
			return ( i - current - 1 + n ) % n;
		}

		function layoutThumbs( animate ) {
			if ( ! strip ) {
				return;
			}
			var first = thumbs[ 0 ];
			var step = first.offsetWidth + parseFloat( getComputedStyle( strip ).columnGap || getComputedStyle( strip ).gap || 0 );
			if ( ! isFinite( step ) || step <= 0 ) {
				step = first.offsetWidth + 24;
			}
			thumbs.forEach( function ( t ) {
				var i = parseInt( t.getAttribute( 'data-i' ), 10 );
				var slot = slotOf( i );
				var prev = t.__slot;
				// The current item's thumb (last slot) is hidden; a thumb that wraps
				// from the front to the back jumps without being seen.
				var hidden = slot === n - 1;
				var wrap = typeof prev === 'number' && slot > prev;
				t.style.transition = animate && ! wrap ? '' : 'none';
				t.style.transform = 'translateX(' + slot * step + 'px)';
				t.classList.toggle( 'is-hidden', hidden );
				t.tabIndex = hidden ? -1 : 0;
				t.__slot = slot;
			} );
		}

		/* Changing items --------------------------------------------------- */

		function go( target ) {
			target = ( ( target % n ) + n ) % n;
			if ( busy || target === current ) {
				return;
			}
			busy = true;
			var incoming = items[ target ];
			var outgoing = items[ current ];
			var dur = duration();
			var thumb = thumbs.filter( function ( t ) {
				return parseInt( t.getAttribute( 'data-i' ), 10 ) === target;
			} )[ 0 ];

			if ( Layers ) {
				Layers.reset( content( target ), run.auto );
			}

			// Start the incoming layer over its thumbnail (FLIP).
			var sr = stage.getBoundingClientRect();
			incoming.style.transition = 'none';
			if ( thumb && thumb.offsetParent && dur ) {
				var tr = thumb.getBoundingClientRect();
				incoming.style.left = tr.left - sr.left + 'px';
				incoming.style.top = tr.top - sr.top + 'px';
				incoming.style.width = tr.width + 'px';
				incoming.style.height = tr.height + 'px';
				incoming.style.borderRadius = 'var(--shelfgrid-phs-radius, 12px)';
			}
			incoming.classList.add( 'is-entering' );
			incoming.removeAttribute( 'aria-hidden' );
			incoming.getBoundingClientRect(); // commit the start state.
			incoming.style.transition = '';
			incoming.style.left = '';
			incoming.style.top = '';
			incoming.style.width = '';
			incoming.style.height = '';
			incoming.style.borderRadius = '';
			outgoing.classList.add( 'is-leaving' );

			current = target;
			layoutThumbs( true );

			setTimeout( function () {
				outgoing.classList.remove( 'is-current', 'is-leaving' );
				outgoing.setAttribute( 'aria-hidden', 'true' );
				if ( Layers ) {
					Layers.reset( content( items.indexOf( outgoing ) ), run.auto );
				}
				incoming.classList.remove( 'is-entering' );
				incoming.classList.add( 'is-current' );
				if ( Layers ) {
					Layers.play( content( target ), run.auto );
				}
				busy = false;
				schedule();
			}, dur + 30 );
		}

		/* Autoplay --------------------------------------------------------- */

		function schedule() {
			clearTimeout( timer );
			if ( run.autoplay && ! hovering ) {
				timer = setTimeout( function () {
					go( current + 1 );
				}, run.interval || 6000 );
			}
		}

		/* Wiring ----------------------------------------------------------- */

		if ( nextBtn ) {
			nextBtn.addEventListener( 'click', function () {
				go( current + 1 );
			} );
		}
		thumbs.forEach( function ( t ) {
			t.addEventListener( 'click', function () {
				go( parseInt( t.getAttribute( 'data-i' ), 10 ) );
			} );
		} );
		root.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowRight' ) {
				go( current + 1 );
			} else if ( e.key === 'ArrowLeft' ) {
				go( current - 1 );
			}
		} );
		root.addEventListener( 'mouseenter', function () {
			hovering = true;
			clearTimeout( timer );
		} );
		root.addEventListener( 'mouseleave', function () {
			hovering = false;
			schedule();
		} );
		win.addEventListener( 'resize', function () {
			layoutThumbs( false );
		} );

		// Swipe on the frame.
		var x0 = null;
		stage.addEventListener( 'pointerdown', function ( e ) {
			x0 = e.clientX;
		} );
		stage.addEventListener( 'pointerup', function ( e ) {
			if ( x0 !== null && Math.abs( e.clientX - x0 ) > 50 ) {
				go( current + ( e.clientX < x0 ? 1 : -1 ) );
			}
			x0 = null;
		} );

		layoutThumbs( false );
		root.classList.add( 'is-ready' );
		if ( Layers ) {
			Layers.play( content( 0 ), run.auto );
		}
		schedule();
		root.__shelfgridphsGo = go;
	}

	function init( scope ) {
		Array.prototype.forEach.call( ( scope || doc ).querySelectorAll( '.shelfgrid-phs' ), mount );
	}

	win.ShelfGridHeroSlider = { init: init };

	if ( doc.readyState === 'loading' ) {
		doc.addEventListener( 'DOMContentLoaded', function () {
			init();
		} );
	} else {
		init();
	}
} )( window, document );
