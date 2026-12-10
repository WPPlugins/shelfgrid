/**
 * Theme Builder archive pagination in place (.shelfgrid-tb-pagination[data-tb-ajax]).
 *
 * WooCommerce's page links (/shop/page/2/, ?paged=2 with any filter or sort query kept) are
 * fetched as normal pages; the block's result count, products and page links are swapped for
 * the new page's, and the address bar follows (Back / Forward too).
 * Without the script, or when anything fails, the links load the page as usual.
 */
( function () {
	'use strict';

	if ( ! window.fetch || ! window.DOMParser || ! window.history || ! history.pushState ) {
		return;
	}

	var busy = null;

	// The block wrapper (.shelfgrid-{id}) holding the toolbar, products and page links.
	function blockOf( doc, id ) {
		var pag = doc.querySelector( '.shelfgrid-tb-pagination[data-tb-ajax="' + id + '"]' );
		return pag ? pag.parentElement : null;
	}

	function swap( id, url, push ) {
		var box = blockOf( document, id );
		if ( ! box ) {
			window.location.href = url;
			return;
		}
		if ( busy ) {
			busy.abort();
		}
		var ctrl = window.AbortController ? new AbortController() : null;
		busy = ctrl;
		box.classList.add( 'is-loading' );
		box.setAttribute( 'aria-busy', 'true' );

		fetch( url, { credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined } )
			.then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( r.status );
				}
				return r.text();
			} )
			.then( function ( html ) {
				if ( busy !== ctrl ) {
					return;
				}
				var doc = new DOMParser().parseFromString( html, 'text/html' );
				var next = blockOf( doc, id );
				if ( ! next ) {
					throw new Error( 'no block' );
				}
				box.innerHTML = next.innerHTML;
				box.classList.remove( 'is-loading' );
				box.removeAttribute( 'aria-busy' );
				busy = null;
				if ( push ) {
					history.pushState( Object.assign( {}, history.state, { sgTb: id } ), '', url );
				}
				if ( doc.title ) {
					document.title = doc.title;
				}
				// Back to the top of the products when the list starts off screen.
				var top = box.getBoundingClientRect().top;
				if ( top < 0 ) {
					window.scrollTo( { top: window.pageYOffset + top - 80, behavior: 'smooth' } );
				}
				document.dispatchEvent( new CustomEvent( 'shelfgrid:tb-paged', { detail: { box: box, url: url } } ) );
			} )
			.catch( function ( e ) {
				if ( e && 'AbortError' === e.name ) {
					return;
				}
				window.location.href = url;
			} );
	}

	document.addEventListener( 'click', function ( e ) {
		if ( e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
			return;
		}
		var a = e.target.closest && e.target.closest( '.shelfgrid-tb-pagination[data-tb-ajax] a[href]' );
		if ( ! a || a.origin !== window.location.origin ) {
			return;
		}
		e.preventDefault();
		swap( a.closest( '.shelfgrid-tb-pagination' ).getAttribute( 'data-tb-ajax' ), a.href, true );
	} );

	// Back / Forward between pages this script loaded.
	var first = document.querySelector( '.shelfgrid-tb-pagination[data-tb-ajax]' );
	if ( first ) {
		history.replaceState( Object.assign( {}, history.state, { sgTb: first.getAttribute( 'data-tb-ajax' ) } ), '' );
	}
	window.addEventListener( 'popstate', function ( e ) {
		if ( e.state && e.state.sgTb ) {
			swap( e.state.sgTb, window.location.href, false );
		}
	} );
}() );
