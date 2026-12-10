/**
 * Split Scroll Slider (shelfgrid/ps-split).
 *
 * Two vertical Splide tracks side by side: the content half and the image
 * half. With Opposite Directions on, the image track lists the items in
 * reverse and starts at its end, so moving the content to item i moves the
 * image track to n - 1 - i: the content travels up while the image travels
 * down (multiScroll). Either half can be dragged or wheeled; the other one
 * follows. The content Splide is the nav host (root.__shelfgridSplide) for the
 * Slider Pagination / Arrows / Prev · Dots · Next blocks.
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

	function reduced() {
		return win.matchMedia && win.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	}

	function mount( root ) {
		if ( root.__shelfgridPsp || ! win.Splide ) {
			return;
		}
		root.__shelfgridPsp = true;

		var opts = parse( root.getAttribute( 'data-shelfgrid-psp' ) );
		var Layers = win.ShelfGridPSLayers;
		var contentEl = root.querySelector( '.shelfgrid-psp__col--content' );
		var mediaEl = root.querySelector( '.shelfgrid-psp__col--media' );
		var n = contentEl.querySelectorAll( '.splide__slide' ).length;
		var speed = reduced() ? 0 : opts.speed || 700;

		function map( i ) {
			return opts.opposite ? n - 1 - i : i;
		}

		var base = {
			direction: 'ttb',
			height: '100%',
			type: 'slide',
			rewind: !! opts.rewind,
			speed: speed,
			rewindSpeed: speed,
			easing: opts.easing || 'ease',
			arrows: false,
			pagination: false,
			drag: opts.drag !== false,
			wheel: !! opts.wheel,
			wheelSleep: Math.max( 300, speed ),
			releaseWheel: true,
			waitForTransition: true,
			flickMaxPages: 1,
			updateOnMove: true
		};

		var content = new win.Splide( contentEl, Object.assign( {}, base, {
			keyboard: 'global' === opts.keyboard ? 'global' : 'focused',
			autoplay: !! opts.autoplay,
			interval: opts.autoplay || 6000,
			pauseOnHover: true,
			pauseOnFocus: true
		} ) );
		var media = new win.Splide( mediaEl, Object.assign( {}, base, {
			start: map( 0 ),
			keyboard: false,
			autoplay: false
		} ) );

		function itemOf( i ) {
			var slide = contentEl.querySelectorAll( '.splide__list > .splide__slide' )[ i ];
			return slide ? slide.querySelector( '.shelfgrid-ps-split-item' ) || slide : null;
		}

		// Keep the halves in step; whichever one the visitor moves leads.
		var lock = false;
		content.on( 'move', function ( to, from ) {
			if ( Layers && to !== from ) {
				Layers.reset( itemOf( to ) );
			}
			if ( ! lock && media.index !== map( to ) ) {
				lock = true;
				media.go( map( to ) );
				lock = false;
			}
		} );
		content.on( 'moved', function ( to ) {
			if ( Layers ) {
				Layers.play( itemOf( to ) );
			}
		} );
		media.on( 'move', function ( to ) {
			if ( ! lock && content.index !== map( to ) ) {
				lock = true;
				content.go( map( to ) );
				lock = false;
			}
		} );

		root.__shelfgridSplide = content;
		media.mount();
		content.mount();
		root.classList.add( 'is-ready' );
		// Before mount the pre-init CSS shows one slide only, so Splide
		// measured the start position against hidden slides: place it again.
		var place = function () {
			media.Components.Move.jump( media.index );
			content.Components.Move.jump( content.index );
		};
		place();
		win.requestAnimationFrame( place );

		if ( Layers ) {
			Layers.play( itemOf( 0 ) );
		}
		if ( win.ShelfGridPrimeSlider && win.ShelfGridPrimeSlider.bindNav ) {
			win.ShelfGridPrimeSlider.bindNav( doc );
		}
	}

	function init( scope ) {
		Array.prototype.forEach.call( ( scope || doc ).querySelectorAll( '.shelfgrid-psp' ), mount );
	}

	win.ShelfGridSplitScroll = { init: init };

	if ( doc.readyState === 'loading' ) {
		doc.addEventListener( 'DOMContentLoaded', function () { init(); } );
	} else {
		init();
	}
} )( window, document );
