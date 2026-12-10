/**
 * Hover Title Slider (shelfgrid/ps-hover).
 *
 * The titles run in a Splide strip (loop, auto width) that scrolls with drag
 * and the mouse wheel. Hovering (or clicking) a title activates its item: the
 * title fills in and the item's image cross-fades in with a zoom. Scrolling the
 * strip activates the item that lands first.
 *
 * Slider Pagination / Slider Arrows blocks drive it through a small
 * Splide-like "nav host" kept on the root (root.__shelfgridSplide), so the same
 * nav blocks work here as on a ShelfGrid Slider.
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

	function mount( root ) {
		if ( root.__shelfgridPho ) {
			return;
		}
		root.__shelfgridPho = true;

		var opts = parse( root.getAttribute( 'data-shelfgrid-pho' ) );
		var imgs = Array.prototype.slice.call( root.querySelectorAll( '.shelfgrid-pho__img' ) );
		var caps = Array.prototype.slice.call( root.querySelectorAll( '.shelfgrid-pho__caption' ) );
		var stripEl = root.querySelector( '.shelfgrid-pho__strip' );
		var n = imgs.length;
		var active = 0;
		var listeners = {};
		var strip = null;
		var moving = false; // titles gliding under a still cursor are not a hover

		function mod( i ) {
			if ( opts.loop === false ) {
				return Math.max( 0, Math.min( n - 1, i ) );
			}
			return ( ( i % n ) + n ) % n;
		}

		function emit( name ) {
			var args = Array.prototype.slice.call( arguments, 1 );
			( listeners[ name ] || [] ).forEach( function ( fn ) {
				fn.apply( null, args );
			} );
		}

		function activate( i ) {
			i = mod( i );
			if ( i === active ) {
				return;
			}
			var prev = active;
			active = i;
			host.index = i;
			imgs.forEach( function ( el, k ) {
				el.classList.toggle( 'is-active', k === i );
			} );
			caps.forEach( function ( el, k ) {
				el.classList.toggle( 'is-active', k === i );
				if ( k === i ) {
					el.removeAttribute( 'aria-hidden' );
				} else {
					el.setAttribute( 'aria-hidden', 'true' );
				}
			} );
			// Every copy of the title (Splide loop clones included).
			Array.prototype.forEach.call( root.querySelectorAll( '.shelfgrid-pho__item' ), function ( el ) {
				el.classList.toggle( 'is-active', +el.getAttribute( 'data-i' ) === i );
			} );
			emit( 'move', i, prev, i );
			emit( 'moved', i, prev, i );
		}

		// Splide-like surface for the Slider Pagination / Arrows blocks.
		var host = {
			root: root,
			length: n,
			index: 0,
			options: { speed: opts.speed || 800 },
			Components: {
				Controller: {
					toPage: function ( i ) { return i; },
					toIndex: function ( i ) { return i; },
					getEnd: function () { return n - 1; },
					getPrev: function () { return n > 1 && ( opts.loop !== false || active > 0 ) ? mod( active - 1 ) : -1; },
					getNext: function () { return n > 1 && ( opts.loop !== false || active < n - 1 ) ? mod( active + 1 ) : -1; }
				}
			},
			on: function ( names, fn ) {
				String( names ).split( ' ' ).forEach( function ( name ) {
					( listeners[ name ] = listeners[ name ] || [] ).push( fn );
				} );
			},
			go: function ( dest ) {
				var i = dest === '>' ? active + 1 : dest === '<' ? active - 1 : parseInt( dest, 10 );
				if ( isNaN( i ) ) {
					return;
				}
				i = mod( i );
				if ( strip ) {
					strip.go( i ); // the strip's move activates it
				} else {
					activate( i );
				}
			}
		};
		root.__shelfgridSplide = host;

		if ( win.Splide && stripEl && n > 0 ) {
			strip = new win.Splide( stripEl, {
				type: n > 1 && opts.loop !== false ? 'loop' : 'slide',
				autoWidth: true,
				focus: opts.focus === 'center' ? 'center' : 0,
				trimSpace: false,
				arrows: false,
				pagination: false,
				drag: opts.drag !== false,
				wheel: !! opts.wheel,
				wheelSleep: 400,
				speed: opts.speed || 800,
				easing: 'cubic-bezier(0.25, 1, 0.5, 1)',
				keyboard: 'focused',
				clones: n > 1 && opts.loop !== false ? Math.max( 2, n ) : 0
			} );
			strip.on( 'move', function ( index ) {
				moving = true;
				activate( index );
			} );
			strip.on( 'moved', function () {
				moving = false;
			} );
			strip.mount();

			// Titles size to their text, so re-measure once web fonts have loaded
			// (and after the page load) or the strip sits off its first title.
			var resync = function () {
				strip.refresh();
				strip.Components.Move.jump( strip.index );
			};
			if ( doc.fonts && doc.fonts.ready ) {
				doc.fonts.ready.then( resync );
			}
			win.addEventListener( 'load', resync );
		}

		function itemFrom( e ) {
			var el = e.target && e.target.closest ? e.target.closest( '.shelfgrid-pho__item' ) : null;
			return el && root.contains( el ) ? el : null;
		}

		if ( opts.activate === 'hover' ) {
			stripEl.addEventListener( 'mouseover', function ( e ) {
				var el = itemFrom( e );
				if ( el && ! moving ) {
					activate( +el.getAttribute( 'data-i' ) );
				}
			} );
		}
		// While the pointer is on a title, the active image slowly zooms in.
		stripEl.addEventListener( 'mouseover', function ( e ) {
			root.classList.toggle( 'is-hovering', !! itemFrom( e ) );
		} );
		stripEl.addEventListener( 'mouseleave', function () {
			root.classList.remove( 'is-hovering' );
		} );
		stripEl.addEventListener( 'focusin', function ( e ) {
			var el = itemFrom( e );
			if ( el && opts.activate === 'slide' ) {
				host.go( +el.getAttribute( 'data-i' ) );
			} else if ( el ) {
				activate( +el.getAttribute( 'data-i' ) );
			}
		} );
		stripEl.addEventListener( 'click', function ( e ) {
			var el = itemFrom( e );
			if ( ! el ) {
				return;
			}
			var i = +el.getAttribute( 'data-i' );
			// Click mode: the first click activates, the next one follows the link.
			if ( opts.activate === 'click' && i !== active ) {
				e.preventDefault();
				activate( i );
			} else if ( opts.activate === 'slide' && i !== active ) {
				// Strip mode: the first click brings the title to the focus point.
				e.preventDefault();
				host.go( i );
			}
		} );

		root.classList.add( 'is-ready' );

		// Nav blocks may have looked for this slider before it existed.
		if ( win.ShelfGridPrimeSlider && win.ShelfGridPrimeSlider.bindNav ) {
			win.ShelfGridPrimeSlider.bindNav( doc );
		}
	}

	function init( scope ) {
		Array.prototype.forEach.call( ( scope || doc ).querySelectorAll( '.shelfgrid-pho' ), mount );
	}

	if ( doc.readyState === 'loading' ) {
		doc.addEventListener( 'DOMContentLoaded', function () { init(); } );
	} else {
		init();
	}
} )( window, document );
