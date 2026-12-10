/**
 * Entrance animations for containers, mirroring Elementor's GlobalHandler:
 * the element renders with `shelfgrid-econ--invisible` + data-shelfgrid-animation
 * ({desktop, tablet, mobile, delay}); when it scrolls into view the class is
 * swapped for `shelfgrid-animated shelfgrid-anim-{name}` after the delay. Tablet/mobile
 * values inherit the larger breakpoint when empty (Elementor's cascade).
 */
( function () {
	'use strict';

	var BREAKPOINTS = { tablet: 1024, mobile: 767 };

	function currentDevice() {
		var w = window.innerWidth;
		if ( w <= BREAKPOINTS.mobile ) {
			return 'mobile';
		}
		if ( w <= BREAKPOINTS.tablet ) {
			return 'tablet';
		}
		return 'desktop';
	}

	function pick( settings ) {
		var device = currentDevice();
		var chain = device === 'mobile' ? [ 'mobile', 'tablet', 'desktop' ] : device === 'tablet' ? [ 'tablet', 'desktop' ] : [ 'desktop' ];
		for ( var i = 0; i < chain.length; i++ ) {
			var v = settings[ chain[ i ] ];
			if ( v ) {
				return v;
			}
		}
		return '';
	}

	function reveal( el ) {
		var settings;
		try {
			settings = JSON.parse( el.getAttribute( 'data-shelfgrid-animation' ) || '{}' );
		} catch ( e ) {
			settings = {};
		}
		var name = pick( settings );
		if ( ! name || name === 'none' ) {
			el.classList.remove( 'shelfgrid-econ--invisible' );
			return;
		}
		var delay = parseInt( settings.delay, 10 ) || 0;
		window.setTimeout( function () {
			el.classList.remove( 'shelfgrid-econ--invisible' );
			el.classList.add( 'shelfgrid-animated', 'shelfgrid-anim-' + name );
		}, delay );
	}

	function init() {

		var nodes = document.querySelectorAll( '.shelfgrid-econ[data-shelfgrid-animation]' );
		if ( ! nodes.length ) {
			return;
		}
		if ( ! ( 'IntersectionObserver' in window ) ) {
			Array.prototype.forEach.call( nodes, reveal );
			return;
		}
		var observer = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					reveal( entry.target );
					observer.unobserve( entry.target );
				}
			} );
		}, { threshold: 0.05 } );
		Array.prototype.forEach.call( nodes, function ( node ) {
			observer.observe( node );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
