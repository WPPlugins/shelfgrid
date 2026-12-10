/**
 * Pop-out Slider (shelfgrid/ps-popout).
 *
 * The transition itself is CSS (slider.css, "Pop-out Slider"); this script
 * only moves the classes: the old slide loses .is-active and gets
 * .is-leaving for three steps, the new one gets .is-active.
 *
 *   0 → D    old frame grows to full size, its backdrop blur clears, text fades
 *   D → 2D   old backdrop slides out left, new backdrop slides in from the right
 *   2D → 4D  new frame pops out (scales down, shadow), its backdrop blurs
 *   3D → 4D  new content fades in (layer animations play)
 *
 * With "Blurred Background: page body", a fixed layer behind the whole page
 * mirrors the backdrops with the same classes, so the page background goes
 * through the same transition. Wheel, keys, swipe, the "next" link and
 * optional autoplay drive it; Slider Pagination / Arrows / Prev · Dots ·
 * Next blocks can too, through the Splide-like nav host on root.__shelfgridSplide.
 */
( function ( win, doc ) {
	'use strict';

	var VARS = [ '--shelfgrid-ppo-d', '--shelfgrid-ppo-e', '--shelfgrid-ppo-blur', '--shelfgrid-ppo-bg' ];

	function parse( json ) {
		try {
			return JSON.parse( json || '{}' ) || {};
		} catch ( e ) {
			return {};
		}
	}

	function reduced() {
		return win.matchMedia && win.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	}

	/* The page-body backdrop: one per page (the first slider that asks). */
	function bodyLayer( root, slides ) {
		if ( doc.querySelector( '.shelfgrid-ppo-body' ) ) {
			return null;
		}
		var layer = doc.createElement( 'div' );
		layer.className = 'shelfgrid-ppo-body';
		layer.setAttribute( 'aria-hidden', 'true' );
		var cs = win.getComputedStyle( root );
		VARS.forEach( function ( v ) {
			var val = cs.getPropertyValue( v );
			if ( val ) {
				layer.style.setProperty( v, val.trim() );
			}
		} );
		var mirrors = slides.map( function ( s, i ) {
			var m = doc.createElement( 'div' );
			m.className = 'shelfgrid-ppo__slide' + ( i === 0 ? ' is-active' : '' );
			m.innerHTML = '<div class="shelfgrid-ppo__wrap"><div class="shelfgrid-ppo__back"></div></div>';
			m.querySelector( '.shelfgrid-ppo__back' ).setAttribute( 'style', s.getAttribute( 'data-bg' ) || '' );
			layer.appendChild( m );
			return m;
		} );
		doc.body.insertBefore( layer, doc.body.firstChild );
		doc.documentElement.classList.add( 'shelfgrid-ppo-has-body' );
		return mirrors;
	}

	function mount( root ) {
		if ( root.__shelfgridPpo ) {
			return;
		}
		root.__shelfgridPpo = true;

		var opts = parse( root.getAttribute( 'data-shelfgrid-ppo' ) );
		var Layers = win.ShelfGridPSLayers;
		var slides = Array.prototype.slice.call( root.querySelectorAll( ':scope > .shelfgrid-ppo__slide' ) );
		var n = slides.length;
		var D = reduced() ? 0 : ( opts.step || 450 );
		var cur = 0;
		var busy = false;
		var timer = 0;
		var hovering = false;
		var listeners = {};
		var mirrors = opts.body ? bodyLayer( root, slides ) : null;

		function content( i ) {
			return slides[ i ].querySelector( '.shelfgrid-ps-popout-item' ) || slides[ i ];
		}

		function emit( name ) {
			var args = Array.prototype.slice.call( arguments, 1 );
			( listeners[ name ] || [] ).forEach( function ( fn ) {
				fn.apply( null, args );
			} );
		}

		function swap( list, from, to ) {
			if ( ! list ) {
				return;
			}
			list[ from ].classList.remove( 'is-active' );
			list[ from ].classList.add( 'is-leaving' );
			list[ to ].classList.remove( 'is-leaving' );
			list[ to ].classList.add( 'is-active' );
			setTimeout( function () {
				if ( ! list[ from ].classList.contains( 'is-active' ) ) {
					list[ from ].classList.remove( 'is-leaving' );
				}
			}, D * 3 + 60 );
		}

		function go( to ) {
			to = ( ( to % n ) + n ) % n;
			if ( busy || n < 2 || to === cur ) {
				return;
			}
			var from = cur;
			busy = true;
			cur = to;
			host.index = to;
			if ( Layers ) {
				Layers.reset( content( to ) );
			}
			swap( slides, from, to );
			swap( mirrors, from, to );
			slides.forEach( function ( s, k ) {
				var on = k === to;
				s.toggleAttribute( 'aria-hidden', ! on );
				var next = s.querySelector( '.shelfgrid-ppo__next' );
				if ( next ) {
					next.tabIndex = on ? 0 : -1;
				}
			} );
			emit( 'move', to, from, to );
			setTimeout( function () {
				busy = false;
				if ( Layers ) {
					Layers.play( content( to ) );
				}
				emit( 'moved', to, from, to );
				schedule();
			}, D * 3 );
		}

		function schedule() {
			clearTimeout( timer );
			if ( opts.autoplay && ! hovering ) {
				timer = setTimeout( function () {
					go( cur + 1 );
				}, opts.autoplay );
			}
		}

		// Splide-like surface for the Slider Pagination / Arrows / Prev · Dots · Next blocks.
		var host = {
			root: root,
			length: n,
			index: 0,
			options: { speed: D * 3 },
			Components: {
				Controller: {
					toPage: function ( i ) { return i; },
					toIndex: function ( i ) { return i; },
					getEnd: function () { return n - 1; },
					getPrev: function () { return n > 1 ? 0 : -1; },
					getNext: function () { return n > 1 ? 0 : -1; }
				}
			},
			on: function ( names, fn ) {
				String( names ).split( ' ' ).forEach( function ( name ) {
					( listeners[ name ] = listeners[ name ] || [] ).push( fn );
				} );
			},
			go: function ( dest ) {
				if ( dest === '>' ) {
					go( cur + 1 );
				} else if ( dest === '<' ) {
					go( cur - 1 );
				} else {
					var i = parseInt( dest, 10 );
					if ( ! isNaN( i ) ) {
						go( i );
					}
				}
			}
		};
		root.__shelfgridSplide = host;

		root.addEventListener( 'click', function ( e ) {
			if ( e.target.closest && e.target.closest( '.shelfgrid-ppo__next' ) ) {
				e.preventDefault();
				go( cur + 1 );
			}
		} );

		root.addEventListener( 'keydown', function ( e ) {
			if ( /^(ArrowRight|ArrowDown|PageDown)$/.test( e.key ) ) {
				e.preventDefault();
				go( cur + 1 );
			} else if ( /^(ArrowLeft|ArrowUp|PageUp)$/.test( e.key ) ) {
				e.preventDefault();
				go( cur - 1 );
			}
		} );

		if ( opts.wheel ) {
			var last = 0;
			root.addEventListener( 'wheel', function ( e ) {
				var delta = Math.abs( e.deltaY ) >= Math.abs( e.deltaX ) ? e.deltaY : e.deltaX;
				if ( Math.abs( delta ) < 4 ) {
					return;
				}
				e.preventDefault();
				var now = Date.now();
				if ( busy || now - last < D * 3 + 200 ) {
					return;
				}
				last = now;
				go( cur + ( delta > 0 ? 1 : -1 ) );
			}, { passive: false } );
		}

		var p0 = null;
		root.addEventListener( 'touchstart', function ( e ) {
			p0 = { x: e.touches[ 0 ].clientX, y: e.touches[ 0 ].clientY };
		}, { passive: true } );
		root.addEventListener( 'touchend', function ( e ) {
			if ( ! p0 ) {
				return;
			}
			var dx = e.changedTouches[ 0 ].clientX - p0.x;
			var dy = e.changedTouches[ 0 ].clientY - p0.y;
			p0 = null;
			if ( Math.abs( dx ) > 50 && Math.abs( dx ) > Math.abs( dy ) ) {
				go( cur + ( dx < 0 ? 1 : -1 ) );
			}
		}, { passive: true } );

		root.addEventListener( 'mouseenter', function () {
			hovering = true;
			clearTimeout( timer );
		} );
		root.addEventListener( 'mouseleave', function () {
			hovering = false;
			schedule();
		} );

		root.classList.add( 'is-ready' );
		if ( Layers ) {
			Layers.play( content( 0 ) );
		}
		schedule();
		if ( win.ShelfGridPrimeSlider && win.ShelfGridPrimeSlider.bindNav ) {
			win.ShelfGridPrimeSlider.bindNav( doc );
		}
	}

	function init( scope ) {
		Array.prototype.forEach.call( ( scope || doc ).querySelectorAll( '.shelfgrid-ppo' ), mount );
	}

	win.ShelfGridPopout = { init: init };

	if ( doc.readyState === 'loading' ) {
		doc.addEventListener( 'DOMContentLoaded', function () { init(); } );
	} else {
		init();
	}
} )( window, document );
