/**
 * Thumb Sync Slider (shelfgrid/ps-thumbsync).
 *
 * Full-screen items stacked on top of each other. "Pile" (pagePiling): going
 * forward, the current item slides off and reveals the next one underneath;
 * going back, the previous item slides back over. "Slide" moves both,
 * "Fade" cross-fades. The new image eases in from a slight zoom. The
 * thumbnail strip, wheel, keys, swipe and optional autoplay drive it, and so
 * can the Slider Pagination / Arrows / Prev · Dots · Next blocks through the
 * Splide-like nav host on root.__shelfgridSplide.
 */
( function ( win, doc ) {
	'use strict';

	var EASE = 'cubic-bezier(0.77, 0, 0.175, 1)';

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

	function mount( root ) {
		if ( root.__shelfgridPts ) {
			return;
		}
		root.__shelfgridPts = true;

		var opts = parse( root.getAttribute( 'data-shelfgrid-pts' ) );
		var Layers = win.ShelfGridPSLayers;
		var slides = Array.prototype.slice.call( root.querySelectorAll( ':scope > .shelfgrid-pts__slide' ) );
		var thumbs = Array.prototype.slice.call( root.querySelectorAll( '.shelfgrid-pts__thumb' ) );
		var n = slides.length;
		var cur = 0;
		var busy = false;
		var listeners = {};
		var timer = 0;
		var hovering = false;
		var dur = opts.duration || 700;
		var axis = opts.vertical === false ? 'X' : 'Y';

		function content( i ) {
			return slides[ i ].querySelector( '.shelfgrid-ps-thumbsync-item' ) || slides[ i ];
		}

		function emit( name ) {
			var args = Array.prototype.slice.call( arguments, 1 );
			( listeners[ name ] || [] ).forEach( function ( fn ) {
				fn.apply( null, args );
			} );
		}

		function t( pct ) {
			return 'translate' + axis + '(' + pct + '%)';
		}

		function go( target, dir ) {
			if ( busy || n < 2 ) {
				return;
			}
			var to = target;
			if ( opts.loop ) {
				to = ( ( to % n ) + n ) % n;
			} else if ( to < 0 || to >= n ) {
				return;
			}
			if ( to === cur ) {
				return;
			}
			dir = dir || ( to > cur ? 1 : -1 );
			var from = cur;
			var a = slides[ from ];
			var b = slides[ to ];
			var d = reduced() ? 1 : dur;
			var o = { duration: d, easing: EASE, fill: 'both' };
			var anims = [];
			busy = true;
			cur = to;
			host.index = to;
			thumbs.forEach( function ( th, k ) {
				th.classList.toggle( 'is-active', k === to );
				if ( k === to ) {
					th.setAttribute( 'aria-current', 'true' );
				} else {
					th.removeAttribute( 'aria-current' );
				}
			} );
			emit( 'move', to, from, to );
			if ( Layers ) {
				Layers.reset( content( to ) );
			}

			b.classList.add( 'is-moving' );
			a.classList.add( 'is-leaving' );
			var effect = opts.effect || 'pile';
			if ( effect === 'fade' ) {
				b.style.zIndex = 3;
				anims.push( b.animate( [ { opacity: 0 }, { opacity: 1 } ], o ) );
			} else if ( effect === 'slide' ) {
				anims.push( b.animate( [ { transform: t( dir * 100 ) }, { transform: t( 0 ) } ], o ) );
				anims.push( a.animate( [ { transform: t( 0 ) }, { transform: t( -dir * 100 ) } ], o ) );
			} else if ( dir > 0 ) {
				// Pile, forward: the current item lifts off and reveals the next one.
				a.style.zIndex = 3;
				b.style.zIndex = 2;
				anims.push( a.animate( [ { transform: t( 0 ) }, { transform: t( -100 ) } ], o ) );
			} else {
				// Pile, back: the previous item comes back over the current one.
				b.style.zIndex = 3;
				a.style.zIndex = 2;
				anims.push( b.animate( [ { transform: t( -100 ) }, { transform: t( 0 ) } ], o ) );
			}
			var bg = b.querySelector( '.shelfgrid-pts__bg' );
			if ( bg && opts.zoom > 1 && ! reduced() ) {
				bg.animate( [ { transform: 'scale(' + opts.zoom + ')' }, { transform: 'scale(1)' } ], { duration: d * 2, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' } );
			}

			var done = function () {
				a.classList.remove( 'is-current', 'is-leaving' );
				a.setAttribute( 'aria-hidden', 'true' );
				b.classList.remove( 'is-moving' );
				b.classList.add( 'is-current' );
				b.removeAttribute( 'aria-hidden' );
				a.style.zIndex = '';
				b.style.zIndex = '';
				anims.forEach( function ( x ) {
					x.cancel();
				} );
				busy = false;
				if ( Layers ) {
					Layers.play( content( to ) );
				}
				emit( 'moved', to, from, to );
				schedule();
			};
			if ( anims.length ) {
				anims[ 0 ].onfinish = done;
			} else {
				done();
			}
		}

		function step( d ) {
			go( cur + d, d );
		}

		function schedule() {
			clearTimeout( timer );
			if ( opts.autoplay && ! hovering ) {
				timer = setTimeout( function () {
					if ( ! opts.loop && cur === n - 1 ) {
						go( 0, -1 );
					} else {
						step( 1 );
					}
				}, opts.autoplay );
			}
		}

		// Splide-like surface for the Slider Pagination / Arrows / Prev · Dots · Next blocks.
		var host = {
			root: root,
			length: n,
			index: 0,
			options: { speed: dur },
			Components: {
				Controller: {
					toPage: function ( i ) { return i; },
					toIndex: function ( i ) { return i; },
					getEnd: function () { return n - 1; },
					getPrev: function () { return opts.loop || cur > 0 ? 0 : -1; },
					getNext: function () { return opts.loop || cur < n - 1 ? 0 : -1; }
				}
			},
			on: function ( names, fn ) {
				String( names ).split( ' ' ).forEach( function ( name ) {
					( listeners[ name ] = listeners[ name ] || [] ).push( fn );
				} );
			},
			go: function ( dest ) {
				if ( dest === '>' ) {
					step( 1 );
				} else if ( dest === '<' ) {
					step( -1 );
				} else {
					var i = parseInt( dest, 10 );
					if ( ! isNaN( i ) ) {
						go( i );
					}
				}
			}
		};
		root.__shelfgridSplide = host;

		thumbs.forEach( function ( th ) {
			th.addEventListener( 'click', function () {
				go( +th.getAttribute( 'data-i' ) );
			} );
		} );

		root.addEventListener( 'keydown', function ( e ) {
			if ( /^(ArrowDown|ArrowRight|PageDown)$/.test( e.key ) ) {
				e.preventDefault();
				step( 1 );
			} else if ( /^(ArrowUp|ArrowLeft|PageUp)$/.test( e.key ) ) {
				e.preventDefault();
				step( -1 );
			}
		} );

		if ( opts.wheel ) {
			var last = 0;
			root.addEventListener( 'wheel', function ( e ) {
				var delta = Math.abs( e.deltaY ) >= Math.abs( e.deltaX ) ? e.deltaY : e.deltaX;
				if ( Math.abs( delta ) < 4 ) {
					return;
				}
				var dd = delta > 0 ? 1 : -1;
				// At the ends of a non-looping slider the page scrolls on.
				if ( ! opts.loop && ( ( dd > 0 && cur === n - 1 ) || ( dd < 0 && cur === 0 ) ) ) {
					return;
				}
				e.preventDefault();
				var now = Date.now();
				if ( busy || now - last < dur + 300 ) {
					return;
				}
				last = now;
				step( dd );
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
			var dd = Math.abs( dy ) > Math.abs( dx ) ? dy : dx;
			if ( Math.abs( dd ) > 50 ) {
				step( dd < 0 ? 1 : -1 );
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
		Array.prototype.forEach.call( ( scope || doc ).querySelectorAll( '.shelfgrid-pts' ), mount );
	}

	win.ShelfGridThumbSync = { init: init };

	if ( doc.readyState === 'loading' ) {
		doc.addEventListener( 'DOMContentLoaded', function () { init(); } );
	} else {
		init();
	}
} )( window, document );
