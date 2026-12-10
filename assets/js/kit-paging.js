/**
 * Card kit paging and category filter (.shelfgrid-kc-paged, see includes/class-kit-ajax.php).
 *
 * - Category tabs (.shelfgrid-kc-filter__tab): load page 1 of that category in place.
 * - Load more / infinite scroll: append the next page's cards; infinite scroll presses the
 *   button when it comes near the viewport.
 * - Numbers (AJAX) and Previous / Next: swap the cards for that page.
 * - Numbers (page reload): plain links, left alone.
 * Without the script every link still works as a normal page load.
 * Does nothing in the block editor.
 */
( function () {
	'use strict';

	var CFG = window.shelfgridKitPaging || {};

	function inEditor( el ) {
		return !! ( el.closest( '.editor-styles-wrapper' ) || document.body.classList.contains( 'block-editor-page' ) );
	}

	function data( box ) {
		if ( ! box._sgKc ) {
			try {
				box._sgKc = JSON.parse( box.getAttribute( 'data-shelfgrid-kc' ) || '{}' );
			} catch ( e ) {
				box._sgKc = {};
			}
		}
		return box._sgKc;
	}

	function load( box, page, append ) {
		var d = data( box );
		if ( ! CFG.rest || ( append && box.classList.contains( 'is-loading' ) ) ) {
			return;
		}
		// A newer click wins: cancel the request still in flight.
		if ( box._sgAbort ) {
			box._sgAbort.abort();
		}
		var ctrl = window.AbortController ? new AbortController() : null;
		box._sgAbort = ctrl;
		box.classList.add( 'is-loading' );
		box.setAttribute( 'aria-busy', 'true' );

		fetch( CFG.rest, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			credentials: 'same-origin',
			signal: ctrl ? ctrl.signal : undefined,
			body: JSON.stringify( {
				// Key of the block's stored settings (see includes/class-kit-ajax.php).
				k: d.k,
				page: page,
				term: parseInt( box.getAttribute( 'data-term' ) || '0', 10 ),
				url: window.location.href,
				// Product Filters refreshed this block over AJAX: keep applying the filters.
				pf: box.getAttribute( 'data-sgpf-on' ) === '1'
			} )
		} )
			.then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( r.status );
				}
				return r.json();
			} )
			.then( function ( res ) {
				if ( box._sgAbort !== ctrl ) {
					return;
				}
				var tmp = document.createElement( 'div' );
				tmp.innerHTML = res.html || '';
				var next = tmp.querySelector( '.shelfgrid-kc-paged' );
				if ( ! next ) {
					return;
				}
				var results = box.querySelector( '.shelfgrid-kc-results' );
				var nextResults = next.querySelector( '.shelfgrid-kc-results' );
				var grid = results && results.querySelector( '.shelfgrid-grid' );
				var nextGrid = nextResults && nextResults.querySelector( '.shelfgrid-grid' );

				if ( append && grid && nextGrid ) {
					while ( nextGrid.firstChild ) {
						grid.appendChild( nextGrid.firstChild );
					}
				} else if ( results && nextResults ) {
					results.innerHTML = nextResults.innerHTML;
				}

				var nav = box.querySelector( '.shelfgrid-kc-pagination' );
				var nextNav = next.querySelector( '.shelfgrid-kc-pagination' );
				if ( nav ) {
					nav.remove();
				}
				if ( nextNav ) {
					box.appendChild( nextNav );
				}

				if ( ! append ) {
					var top = box.getBoundingClientRect().top;
					if ( top < 0 ) {
						box.scrollIntoView( { behavior: 'smooth', block: 'start' } );
					}
				}
				observe( box );
				document.dispatchEvent( new CustomEvent( 'shelfgrid:kit-paged', { detail: { box: box, page: page } } ) );
			} )
			.catch( function () {} )
			.then( function () {
				if ( box._sgAbort !== ctrl ) {
					return; // a newer request owns the loading state.
				}
				box._sgAbort = null;
				box.classList.remove( 'is-loading' );
				box.removeAttribute( 'aria-busy' );
			} );
	}

	document.addEventListener( 'click', function ( e ) {
		if ( ! e.target.closest ) {
			return;
		}
		var box = e.target.closest( '.shelfgrid-kc-paged' );
		if ( ! box || inEditor( box ) ) {
			return;
		}
		// Category tabs, and Product Tabs' source tabs ([data-shelfgrid-kc-tab], the tab's number
		// as the term; product-tabs.js keeps their ARIA state).
		var tab = e.target.closest( '.shelfgrid-kc-filter__tab, [data-shelfgrid-kc-tab]' );
		if ( tab ) {
			e.preventDefault();
			box.setAttribute( 'data-term', tab.getAttribute( 'data-term' ) || '0' );
			Array.prototype.forEach.call( box.querySelectorAll( '.shelfgrid-kc-filter__tab, [data-shelfgrid-kc-tab]' ), function ( t ) {
				var on = t === tab;
				t.classList.toggle( 'is-active', on );
				if ( ! t.hasAttribute( 'data-shelfgrid-kc-tab' ) ) {
					t.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
				}
			} );
			load( box, 1, false );
			return;
		}
		var link = e.target.closest( '[data-shelfgrid-kc-page]' );
		if ( link && 'numbers' !== data( box ).type ) {
			e.preventDefault();
			if ( link.getAttribute( 'aria-disabled' ) === 'true' ) {
				return;
			}
			var type = data( box ).type;
			load( box, parseInt( link.getAttribute( 'data-shelfgrid-kc-page' ), 10 ) || 1, 'load_more' === type || 'infinite' === type );
		}
	} );

	/* Infinite scroll: press "Load more" when it nears the viewport. */
	var io = 'IntersectionObserver' in window
		? new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( en ) {
				if ( en.isIntersecting ) {
					var box = en.target.closest( '.shelfgrid-kc-paged' );
					io.unobserve( en.target );
					if ( box && ! inEditor( box ) ) {
						load( box, parseInt( en.target.getAttribute( 'data-shelfgrid-kc-page' ), 10 ) || 2, true );
					}
				}
			} );
		}, { rootMargin: '0px 0px 300px 0px' } )
		: null;

	function observe( box ) {
		if ( ! io || 'infinite' !== data( box ).type ) {
			return;
		}
		var more = box.querySelector( '.shelfgrid-kc-more' );
		if ( more ) {
			io.observe( more );
		}
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '.shelfgrid-kc-paged' ), observe );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
