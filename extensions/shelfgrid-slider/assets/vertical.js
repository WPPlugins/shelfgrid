/**
 * Vertical Parallax Slider (shelfgrid/ps-vertical).
 *
 * Full-screen slides move up / down; while a slide travels its image lags
 * behind by `parallax` of the height (it starts that far back and catches up),
 * so the picture seems to sit deeper than the frame. The title column
 * (solid active title + outlined neighbours) and the subtitle follow.
 * Arrows, mouse wheel, keys, swipe, optional autoplay and mouse tilt.
 * Slider Pagination / Slider Arrows blocks drive it through a Splide-like
 * nav host on root.__shelfgridSplide.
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
		if ( root.__shelfgridPvs ) {
			return;
		}
		root.__shelfgridPvs = true;

		var opts = parse( root.getAttribute( 'data-shelfgrid-pvs' ) );
		var slides = Array.prototype.slice.call( root.querySelectorAll( '.shelfgrid-pvs__slide' ) );
		var subs = Array.prototype.slice.call( root.querySelectorAll( '.shelfgrid-pvs__sub' ) );
		var n = slides.length;
		var cur = 0;
		var busy = false;
		var listeners = {};
		var speed = opts.speed || 1000;
		var plx = typeof opts.parallax === 'number' ? opts.parallax : 0.4;
		var timer = 0;

		root.style.setProperty( '--shelfgrid-pvs-speed', speed + 'ms' );
		root.style.setProperty( '--shelfgrid-pvs-i', 0 );

		function emit( name ) {
			var args = Array.prototype.slice.call( arguments, 1 );
			( listeners[ name ] || [] ).forEach( function ( fn ) {
				fn.apply( null, args );
			} );
		}

		function setActive( i ) {
			root.style.setProperty( '--shelfgrid-pvs-i', i );
			Array.prototype.forEach.call( root.querySelectorAll( '.shelfgrid-pvs__row' ), function ( el ) {
				el.classList.toggle( 'is-active', +el.getAttribute( 'data-i' ) === i );
			} );
			subs.forEach( function ( el, k ) {
				el.classList.toggle( 'is-active', k === i );
			} );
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
			var dur = reduced() ? 1 : speed;
			busy = true;
			cur = to;
			host.index = to;
			setActive( to );
			emit( 'move', to, from, to );

			b.classList.add( 'is-moving' );
			var opt = { duration: dur, easing: EASE, fill: 'both' };
			var anims = [
				b.animate( [ { transform: 'translateY(' + dir * 100 + '%)' }, { transform: 'translateY(0)' } ], opt ),
				b.firstElementChild.animate( [ { transform: 'translateY(' + -dir * plx * 100 + '%)' }, { transform: 'translateY(0)' } ], opt ),
				a.animate( [ { transform: 'translateY(0)' }, { transform: 'translateY(' + -dir * 100 + '%)' } ], opt ),
				a.firstElementChild.animate( [ { transform: 'translateY(0)' }, { transform: 'translateY(' + dir * plx * 100 + '%)' } ], opt )
			];
			anims[ 0 ].onfinish = function () {
				a.classList.remove( 'is-active' );
				b.classList.remove( 'is-moving' );
				b.classList.add( 'is-active' );
				anims.forEach( function ( x ) {
					x.cancel();
				} );
				busy = false;
				emit( 'moved', to, from, to );
			};
		}

		function step( d ) {
			go( cur + d, d );
		}

		// Splide-like surface for the Slider Pagination / Arrows blocks.
		var host = {
			root: root,
			length: n,
			index: 0,
			options: { speed: speed },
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

		var prev = root.querySelector( '.shelfgrid-pvs__arrow--prev' );
		var next = root.querySelector( '.shelfgrid-pvs__arrow--next' );
		if ( prev ) {
			prev.addEventListener( 'click', function () { step( -1 ); } );
		}
		if ( next ) {
			next.addEventListener( 'click', function () { step( 1 ); } );
		}

		// Outlined neighbour titles are clickable shortcuts.
		root.querySelector( '.shelfgrid-pvs__titles' ).addEventListener( 'click', function ( e ) {
			var row = e.target.closest && e.target.closest( '.shelfgrid-pvs__col--stroke .shelfgrid-pvs__row' );
			if ( row ) {
				go( +row.getAttribute( 'data-i' ) );
			}
		} );

		root.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowDown' || e.key === 'PageDown' ) {
				e.preventDefault();
				step( 1 );
			} else if ( e.key === 'ArrowUp' || e.key === 'PageUp' ) {
				e.preventDefault();
				step( -1 );
			}
		} );

		if ( opts.wheel ) {
			var lastWheel = 0;
			root.addEventListener( 'wheel', function ( e ) {
				var d = e.deltaY > 0 ? 1 : -1;
				if ( Math.abs( e.deltaY ) < 4 ) {
					return;
				}
				// At the ends of a non-looping slider, let the page scroll on.
				if ( ! opts.loop && ( ( d > 0 && cur === n - 1 ) || ( d < 0 && cur === 0 ) ) ) {
					return;
				}
				e.preventDefault();
				var now = Date.now();
				if ( busy || now - lastWheel < speed + 250 ) {
					return;
				}
				lastWheel = now;
				step( d );
			}, { passive: false } );
		}

		var y0 = null;
		root.addEventListener( 'touchstart', function ( e ) {
			y0 = e.touches[ 0 ].clientY;
		}, { passive: true } );
		root.addEventListener( 'touchend', function ( e ) {
			if ( y0 === null ) {
				return;
			}
			var dy = e.changedTouches[ 0 ].clientY - y0;
			y0 = null;
			if ( Math.abs( dy ) > 50 ) {
				step( dy < 0 ? 1 : -1 );
			}
		}, { passive: true } );

		// Mouse tilt: the image stage leans towards the pointer.
		var tilt = root.querySelector( '.shelfgrid-pvs__tilt' );
		if ( opts.tilt && tilt && ! reduced() && win.matchMedia( '(hover: hover)' ).matches ) {
			root.classList.add( 'has-tilt' );
			root.addEventListener( 'mousemove', function ( e ) {
				var r = root.getBoundingClientRect();
				var nx = ( ( e.clientX - r.left ) / r.width ) * 2 - 1;
				var ny = ( ( e.clientY - r.top ) / r.height ) * 2 - 1;
				tilt.style.transform = 'perspective(1200px) rotateX(' + ( -ny * opts.tilt ).toFixed( 3 ) + 'deg) rotateY(' + ( nx * opts.tilt ).toFixed( 3 ) + 'deg) scale(1.05)';
			} );
			root.addEventListener( 'mouseleave', function () {
				tilt.style.transform = '';
			} );
		}

		if ( opts.autoplay ) {
			var play = function () {
				clearInterval( timer );
				timer = setInterval( function () { step( 1 ); }, opts.autoplay );
			};
			root.addEventListener( 'mouseenter', function () { clearInterval( timer ); } );
			root.addEventListener( 'mouseleave', play );
			play();
		}

		root.classList.add( 'is-ready' );
		if ( win.ShelfGridPrimeSlider && win.ShelfGridPrimeSlider.bindNav ) {
			win.ShelfGridPrimeSlider.bindNav( doc );
		}
	}

	function init( scope ) {
		Array.prototype.forEach.call( ( scope || doc ).querySelectorAll( '.shelfgrid-pvs' ), mount );
	}

	if ( doc.readyState === 'loading' ) {
		doc.addEventListener( 'DOMContentLoaded', function () { init(); } );
	} else {
		init();
	}
} )( window, document );
