/**
 * Horizontal scroll for containers (Layout › Horizontal Scroll). Markup and
 * styles: the .shelfgrid-hs block in frontend.css. This file only measures and
 * writes three custom properties:
 *
 *   track    --shelfgrid-hs-x    how far the row overflows (its sideways travel)
 *   wrapper  --shelfgrid-hs-len  page scroll the slide takes (travel × Scroll Length)
 *   wrapper  --shelfgrid-hs-pin  sticky top, pulled up when the container is taller
 *                           than the screen so its bottom stays in view
 *
 * Browsers with scroll-driven animations run the motion in CSS, so nothing
 * here listens to scroll. Elsewhere a passive scroll listener, attached only
 * while the wrapper is near the viewport, writes one transform per frame.
 * Loaded (deferred) only on pages that use the setting.
 */
( function () {
	'use strict';

	var wraps = document.querySelectorAll( '.shelfgrid-hs' );
	if ( ! wraps.length ) {
		return;
	}

	var cssDriven = !! ( window.CSS && CSS.supports && CSS.supports( 'animation-timeline: view()' ) );
	var each = Array.prototype.forEach;

	// Containers directly inside the stage (inside .shelfgrid-econ-inner when boxed).
	function getTracks( stage ) {
		var tracks = [];
		each.call( stage.children, function ( child ) {
			if ( child.classList.contains( 'shelfgrid-econ-inner' ) ) {
				each.call( child.children, function ( c ) {
					if ( c.classList.contains( 'shelfgrid-econ' ) ) {
						tracks.push( c );
					}
				} );
			} else if ( child.classList.contains( 'shelfgrid-econ' ) ) {
				tracks.push( child );
			}
		} );
		return tracks;
	}

	function setup( wrap ) {
		var stage = wrap.firstElementChild;
		var tracks = stage ? getTracks( stage ) : [];
		if ( ! tracks.length ) {
			return;
		}

		var on = false;
		var len = 0;
		var pin = 0;
		var xs = [];
		var raf = 0;
		var pending = 0;

		function measure() {
			pending = 0;
			wrap.style.removeProperty( '--shelfgrid-hs-pin' );
			on = getComputedStyle( wrap ).getPropertyValue( '--shelfgrid-hs-on' ).trim() !== '0';

			var travel = 0;
			xs = tracks.map( function ( track ) {
				var x = on ? Math.max( 0, track.scrollWidth - track.clientWidth ) : 0;
				track.style.setProperty( '--shelfgrid-hs-x', x + 'px' );
				travel = Math.max( travel, x );
				return x;
			} );

			var cs = getComputedStyle( stage );
			var speed = parseFloat( cs.getPropertyValue( '--shelfgrid-hs-speed' ) ) || 1;
			len = on ? Math.round( travel * speed ) : 0;
			pin = on ? Math.min( parseFloat( cs.top ) || 0, window.innerHeight - stage.offsetHeight ) : 0;
			wrap.style.setProperty( '--shelfgrid-hs-len', len + 'px' );
			if ( on ) {
				wrap.style.setProperty( '--shelfgrid-hs-pin', pin + 'px' );
			}
			queue();
		}

		function schedule() {
			if ( ! pending ) {
				pending = window.requestAnimationFrame( measure );
			}
		}

		function paint() {
			raf = 0;
			var p = 0;
			if ( on && len ) {
				p = ( pin - wrap.getBoundingClientRect().top ) / len;
				p = p < 0 ? 0 : p > 1 ? 1 : p;
			}
			tracks.forEach( function ( track, i ) {
				track.style.transform = on && len ? 'translate3d(' + ( -p * xs[ i ] ).toFixed( 2 ) + 'px,0,0)' : '';
			} );
		}

		function queue() {
			if ( ! cssDriven && ! raf ) {
				raf = window.requestAnimationFrame( paint );
			}
		}

		// Slides off to the right never meet the viewport, so native lazy
		// loading would pop them in mid-slide: load them once the section is
		// a screen away. The JS fallback listens to scroll only in that range.
		var lazy = stage.querySelectorAll( 'img[loading="lazy"]' );
		var near = false;
		function setNear( isNear ) {
			if ( isNear && lazy.length ) {
				each.call( lazy, function ( img ) {
					img.loading = 'eager';
				} );
				lazy = [];
			}
			if ( ! cssDriven && isNear !== near ) {
				window[ isNear ? 'addEventListener' : 'removeEventListener' ]( 'scroll', queue, { passive: true } );
				queue();
			}
			near = isNear;
		}
		if ( 'IntersectionObserver' in window ) {
			new IntersectionObserver( function ( entries ) {
				setNear( entries[ entries.length - 1 ].isIntersecting );
			}, { rootMargin: '100% 0px' } ).observe( wrap );
		} else {
			setNear( true );
		}

		// Tabbing to a slide that is off to the side scrolls the page to it.
		stage.addEventListener( 'focusin', function ( e ) {
			if ( ! on || ! len ) {
				return;
			}
			tracks.forEach( function ( track, i ) {
				if ( ! xs[ i ] || ! track.contains( e.target ) || track === e.target ) {
					return;
				}
				var slide = e.target;
				while ( slide.parentElement !== track ) {
					slide = slide.parentElement;
				}
				var r = slide.getBoundingClientRect();
				var box = stage.getBoundingClientRect();
				if ( r.left >= box.left - 1 && r.right <= box.right + 1 ) {
					return;
				}
				var p = Math.min( 1, Math.max( 0, ( slide.offsetLeft - track.firstElementChild.offsetLeft ) / xs[ i ] ) );
				window.scrollTo( { top: wrap.getBoundingClientRect().top + window.pageYOffset - pin + p * len } );
			} );
		} );

		window.addEventListener( 'resize', schedule );
		window.addEventListener( 'load', schedule );
		if ( 'ResizeObserver' in window ) {
			// Stage height moves the pin; slide widths (images loading) move the travel.
			var ro = new ResizeObserver( schedule );
			ro.observe( stage );
			tracks.forEach( function ( track ) {
				each.call( track.children, function ( slide ) {
					ro.observe( slide );
				} );
			} );
		}
		measure();
	}

	each.call( wraps, setup );
} )();
