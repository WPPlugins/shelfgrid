/**
 * Background slideshow (Background Type: Slideshow), mounted with Splide on
 * the markup from includes/class-slideshow.php. Mirrors Elementor's handler:
 * one image per view, autoplay every Duration ms, Transition Duration ms per
 * move, stop on the last image without Infinite Loop, Slide Down plays
 * backwards, Ken Burns zooms the current image (classes as Elementor's).
 *
 * The timer runs only while the slideshow is on screen, and not at all for
 * visitors who prefer reduced motion. Images other than the first load just
 * before they show (Lazyload) or once the slideshow is mounted.
 */
( function () {
	'use strict';

	var nodes = document.querySelectorAll( '.shelfgrid-bg-slideshow[data-shelfgrid-slideshow]' );
	if ( ! nodes.length || ! window.Splide ) {
		return;
	}

	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function setBackground( slide ) {
		var image = slide.querySelector( '[data-shelfgrid-bg]' );
		if ( image ) {
			image.style.backgroundImage = 'url("' + image.getAttribute( 'data-shelfgrid-bg' ).replace( /"/g, '%22' ) + '")';
			image.removeAttribute( 'data-shelfgrid-bg' );
		}
	}

	function mount( el ) {
		var o;
		try {
			o = JSON.parse( el.getAttribute( 'data-shelfgrid-slideshow' ) );
		} catch ( e ) {
			return;
		}

		var splide = new window.Splide( el, {
			type: o.mode === 'fade' ? 'fade' : ( o.loop ? 'loop' : 'slide' ),
			direction: o.mode === 'ttb' ? 'ttb' : ( el.getAttribute( 'dir' ) === 'rtl' ? 'rtl' : 'ltr' ),
			height: o.mode === 'ttb' ? '100%' : undefined,
			rewind: o.mode === 'fade' && o.loop,
			start: o.start || 0,
			speed: o.speed,
			rewindSpeed: o.speed,
			perPage: 1,
			arrows: false,
			pagination: false,
			drag: false,
			keyboard: false,
			slideFocus: false,
			waitForTransition: true
		} );

		var Slides;
		var count = 0;
		var step = o.reverse ? -1 : 1;
		var timer = 0;
		var onScreen = false;

		// Every slide (clones included) showing image i.
		function eachAt( i, fn ) {
			i = ( ( i % count ) + count ) % count;
			Slides.forEach( function ( s ) {
				if ( ( s.isClone ? s.slideIndex : s.index ) === i ) {
					fn( s.slide );
				}
			} );
		}

		function kenBurns( i ) {
			if ( ! o.kenBurns || reduceMotion ) {
				return;
			}
			Array.prototype.forEach.call( el.querySelectorAll( '.shelfgrid-ken-burns--active' ), function ( image ) {
				image.classList.remove( 'shelfgrid-ken-burns--active' );
			} );
			eachAt( i, function ( slide ) {
				slide.firstElementChild.classList.add( 'shelfgrid-ken-burns--active' );
			} );
		}

		function atEnd() {
			return ! o.loop && ( o.reverse ? splide.index <= 0 : splide.index >= count - 1 );
		}

		// extra: Splide reports a fade as moved when it starts, so the fade's own
		// length is added to keep Duration as the time an image stays put.
		function schedule( extra ) {
			window.clearTimeout( timer );
			timer = 0;
			if ( onScreen && ! reduceMotion && ! atEnd() ) {
				timer = window.setTimeout( function () {
					splide.go( o.reverse ? '<' : '>' );
				}, o.interval + ( extra || 0 ) );
			}
		}

		splide.on( 'mounted', function () {
			Slides = splide.Components.Slides;
			count = Slides.getLength( true ); // without loop clones
			if ( o.lazy ) {
				eachAt( splide.index + step, setBackground );
			} else {
				Slides.forEach( function ( s ) {
					setBackground( s.slide );
				} );
			}
			kenBurns( splide.index );
		} );

		// Splide's fade transitions every slide's opacity at once: a cross-fade,
		// like Elementor's fadeEffect.crossFade.
		splide.on( 'move', function ( index ) {
			if ( o.lazy ) {
				eachAt( index, setBackground );
				eachAt( index + step, setBackground );
			}
			kenBurns( index );
		} );

		splide.on( 'moved', function () {
			schedule( o.mode === 'fade' ? o.speed : 0 );
		} );

		splide.mount();

		if ( 'IntersectionObserver' in window ) {
			new IntersectionObserver( function ( entries ) {
				onScreen = entries[ entries.length - 1 ].isIntersecting;
				schedule();
			} ).observe( el );
		} else {
			onScreen = true;
			schedule();
		}
	}

	Array.prototype.forEach.call( nodes, mount );
} )();
