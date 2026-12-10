/**
 * ShelfGrid ShelfGrid Slider — Arch Slider (ShelfGrid Slider "Paranoia" style).
 *
 * Image stacks (arch + prev / next pills): the current layer slides out
 * sideways while its picture counter-slides, uncovering the next layer under
 * it (optional brightness flare). Content: the current item exits upwards in
 * half the time, the new one rises in for the other half, then its layers play.
 */
( function ( win, doc ) {
	'use strict';

	var EASE_OUT = 'cubic-bezier(0.215, 0.61, 0.355, 1)'; // power3.out
	var EASE_IN = 'cubic-bezier(0.55, 0.055, 0.675, 0.19)'; // power3.in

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

	/** One stack of image layers (.shelfgrid-pas__img) that wipes from one index to another. */
	function Stack( el ) {
		var layers = Array.prototype.slice.call( el.querySelectorAll( '.shelfgrid-pas__img' ) );
		var current = layers.findIndex( function ( l ) {
			return l.classList.contains( 'is-current' );
		} );
		if ( current < 0 ) {
			current = 0;
		}
		return {
			wipe: function ( to, dir, dur, flash ) {
				if ( ! layers.length || to === current ) {
					return;
				}
				var out = layers[ current ];
				var inn = layers[ to ];
				var outInner = out.firstElementChild;
				var inInner = inn.firstElementChild;
				var sign = dir === 'next' ? -1 : 1;
				layers.forEach( function ( l ) {
					l.classList.remove( 'is-under' );
				} );
				inn.classList.add( 'is-under' );
				current = to;
				if ( ! dur || ! out.animate ) {
					out.classList.remove( 'is-current' );
					inn.classList.remove( 'is-under' );
					inn.classList.add( 'is-current' );
					return;
				}
				var opts = { duration: dur, easing: EASE_OUT, fill: 'forwards' };
				var a = out.animate( [ { transform: 'translateX(0)' }, { transform: 'translateX(' + sign * 101 + '%)' } ], opts );
				outInner.animate( [ { transform: 'translateX(0)' }, { transform: 'translateX(' + -sign * 101 + '%)' } ], opts );
				if ( flash ) {
					outInner.animate( [ { filter: 'brightness(1)' }, { filter: 'brightness(8)' } ], opts );
					inInner.animate( [ { filter: 'brightness(8)' }, { filter: 'brightness(1)' } ], { duration: dur, easing: EASE_OUT } );
				}
				a.onfinish = function () {
					out.classList.remove( 'is-current' );
					( out.getAnimations ? out.getAnimations() : [] ).forEach( function ( x ) { x.cancel(); } );
					( outInner.getAnimations ? outInner.getAnimations() : [] ).forEach( function ( x ) { x.cancel(); } );
					inn.classList.remove( 'is-under' );
					inn.classList.add( 'is-current' );
				};
			}
		};
	}

	function mount( root ) {
		if ( root.__shelfgridpas ) {
			return;
		}
		root.__shelfgridpas = true;

		var run = parse( root.getAttribute( 'data-shelfgrid-pas' ) );
		var Layers = win.ShelfGridPSLayers;
		var metas = Array.prototype.slice.call( root.querySelectorAll( '.shelfgrid-pas__meta' ) );
		var n = metas.length;
		if ( n < 2 ) {
			return;
		}
		var arch = Stack( root.querySelector( '.shelfgrid-pas__arch' ) );
		var prevEl = root.querySelector( '.shelfgrid-pas__pill--prev' );
		var nextEl = root.querySelector( '.shelfgrid-pas__pill--next' );
		var prevStack = prevEl ? Stack( prevEl ) : null;
		var nextStack = nextEl ? Stack( nextEl ) : null;
		var current = 0;
		var busy = false;
		var timer = 0;
		var hovering = false;

		function content( i ) {
			return metas[ i ].firstElementChild;
		}

		function go( dir ) {
			if ( busy ) {
				return;
			}
			busy = true;
			var to = ( current + ( dir === 'next' ? 1 : -1 ) + n ) % n;
			var dur = reducedMotion() ? 0 : run.duration || 1000;
			var oldMeta = metas[ current ];
			var newMeta = metas[ to ];
			var ySign = dir === 'next' ? 1 : -1;

			arch.wipe( to, dir, dur, run.flash );
			if ( prevStack ) {
				prevStack.wipe( ( to - 1 + n ) % n, dir, dur, false );
			}
			if ( nextStack ) {
				nextStack.wipe( ( to + 1 ) % n, dir, dur, false );
			}

			// Content: old out upwards (power3.in), new in from below (power3.out).
			if ( Layers ) {
				Layers.reset( content( to ) );
			}
			var half = dur / 2;
			var finish = function () {
				oldMeta.classList.remove( 'is-current', 'is-leaving' );
				oldMeta.setAttribute( 'aria-hidden', 'true' );
				newMeta.classList.add( 'is-current' );
				newMeta.removeAttribute( 'aria-hidden' );
				if ( Layers ) {
					Layers.play( content( to ) );
				}
				if ( dur && newMeta.animate ) {
					newMeta.animate( [ { transform: 'translateY(' + ySign * 100 + '%)', opacity: 0 }, { transform: 'none', opacity: 1 } ], { duration: half, easing: EASE_OUT } );
				}
				current = to;
				setTimeout( function () {
					busy = false;
					schedule();
				}, half );
			};
			if ( dur && oldMeta.animate ) {
				oldMeta.classList.add( 'is-leaving' );
				var a = oldMeta.animate( [ { transform: 'none', opacity: 1 }, { transform: 'translateY(' + -ySign * 100 + '%)', opacity: 0 } ], { duration: half, easing: EASE_IN, fill: 'forwards' } );
				a.onfinish = function () {
					finish();
					a.cancel();
				};
			} else {
				finish();
			}
		}

		function schedule() {
			clearTimeout( timer );
			if ( run.autoplay && ! hovering ) {
				timer = setTimeout( function () {
					go( 'next' );
				}, run.interval || 6000 );
			}
		}

		if ( prevEl ) {
			prevEl.addEventListener( 'click', function () { go( 'prev' ); } );
		}
		if ( nextEl ) {
			nextEl.addEventListener( 'click', function () { go( 'next' ); } );
		}
		root.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowRight' ) {
				go( 'next' );
			} else if ( e.key === 'ArrowLeft' ) {
				go( 'prev' );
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
		var x0 = null;
		root.addEventListener( 'pointerdown', function ( e ) {
			x0 = e.clientX;
		} );
		root.addEventListener( 'pointerup', function ( e ) {
			if ( x0 !== null && Math.abs( e.clientX - x0 ) > 60 ) {
				go( e.clientX < x0 ? 'next' : 'prev' );
			}
			x0 = null;
		} );

		root.classList.add( 'is-ready' );
		if ( Layers ) {
			Layers.play( content( 0 ) );
		}
		schedule();
		root.__shelfgridpasGo = go;
	}

	function init( scope ) {
		Array.prototype.forEach.call( ( scope || doc ).querySelectorAll( '.shelfgrid-pas' ), mount );
	}

	win.ShelfGridArchSlider = { init: init };

	if ( doc.readyState === 'loading' ) {
		doc.addEventListener( 'DOMContentLoaded', function () {
			init();
		} );
	} else {
		init();
	}
} )( window, document );
