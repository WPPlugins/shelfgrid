/**
 * Carousel layout (Carousel_Layout trait): mounts Splide (shelfgrid' bundled copy) on
 * every .shelfgrid-carousel with the options in data-shelfgrid-splide (perPage, gap and breakpoints come
 * from the block's responsive Columns / Gap controls). Carousels added later, such as editor
 * previews, are mounted by the MutationObserver.
 */
( function () {
	'use strict';

	var SELECTOR = '.shelfgrid-carousel[data-shelfgrid-splide]';

	function mount( el ) {
		if ( el.shelfgridSplide || 'function' !== typeof window.Splide ) {
			return;
		}
		var options;
		try {
			options = JSON.parse( el.getAttribute( 'data-shelfgrid-splide' ) || '{}' );
		} catch ( e ) {
			options = {};
		}
		el.shelfgridSplide = new window.Splide( el, options ).mount();
	}

	function init( root ) {
		var list = ( root && root.querySelectorAll ? root : document ).querySelectorAll( SELECTOR );
		Array.prototype.forEach.call( list, mount );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			init();
		} );
	} else {
		init();
	}

	if ( window.MutationObserver ) {
		new MutationObserver( function ( mutations ) {
			mutations.forEach( function ( m ) {
				Array.prototype.forEach.call( m.addedNodes, function ( node ) {
					if ( 1 !== node.nodeType ) {
						return;
					}
					if ( node.matches && node.matches( SELECTOR ) ) {
						mount( node );
					} else {
						init( node );
					}
				} );
			} );
		} ).observe( document.documentElement, { childList: true, subtree: true } );
	}
}() );
