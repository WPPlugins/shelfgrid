/**
 * QV Product Details (blocks/quick-view/details.php). One set of items serves every layout:
 *   tabs / vertical  the tab row picks the one open item (ARIA tabs, arrow keys, Home / End);
 *                    on phones the CSS shows the items as an accordion with the same state
 *   accordion        each header toggles its item (one at a time unless "several open")
 *   sections         everything open, headers do nothing
 * Review links ("(2 customer reviews)", a[href="#reviews"]) and #reviews / #comment-N in the URL
 * (WooCommerce returns there after a review is posted) open the Reviews item and scroll to it.
 * Delegated from document, so Quick View popup content works without a re-init.
 */
( function () {
	'use strict';

	function config( root ) {
		try {
			return JSON.parse( root.getAttribute( 'data-shelfgrid-pd' ) ) || {};
		} catch ( e ) {
			return {};
		}
	}

	function items( root ) {
		return Array.prototype.slice.call( root.querySelectorAll( ':scope > .shelfgrid-pd__items > .shelfgrid-pd__item' ) );
	}

	function tabs( root ) {
		return Array.prototype.slice.call( root.querySelectorAll( ':scope > .shelfgrid-pd__nav > .shelfgrid-pd__tab' ) );
	}

	function setItem( item, on ) {
		item.classList.toggle( 'is-open', on );
		var toggle = item.querySelector( '.shelfgrid-pd__toggle' );
		if ( toggle ) {
			toggle.setAttribute( 'aria-expanded', on ? 'true' : 'false' );
		}
	}

	/** Opens the item with this key; in tabs (and single-open accordions) closes the rest. */
	function open( root, key, toggleMode ) {
		var c = config( root );
		var exclusive = 'accordion' !== c.layout || ! c.multiple;
		items( root ).forEach( function ( item ) {
			var mine = item.getAttribute( 'data-key' ) === key;
			if ( mine ) {
				setItem( item, toggleMode && 'accordion' === c.layout ? ! item.classList.contains( 'is-open' ) : true );
			} else if ( exclusive && 'sections' !== c.layout ) {
				setItem( item, false );
			}
		} );
		tabs( root ).forEach( function ( tab ) {
			var on = tab.getAttribute( 'data-key' ) === key;
			tab.classList.toggle( 'is-active', on );
			tab.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			tab.tabIndex = on ? 0 : -1;
		} );
	}

	function prepare( root ) {
		if ( root.shelfgridPd ) {
			return;
		}
		root.shelfgridPd = true;
		var c = config( root );
		if ( 'tabs' === c.layout || 'vertical' === c.layout ) {
			// In a tab layout the panels are labelled by their tab.
			items( root ).forEach( function ( item ) {
				var panel = item.querySelector( '.shelfgrid-pd__panel' );
				if ( panel ) {
					panel.setAttribute( 'role', 'tabpanel' );
					panel.setAttribute( 'aria-labelledby', panel.id + '-tab' );
				}
			} );
		}
	}

	document.addEventListener( 'click', function ( e ) {
		var t = e.target.closest ? e.target : null;
		if ( ! t ) {
			return;
		}
		var tab = t.closest( '.shelfgrid-pd__tab' );
		var toggle = ! tab && t.closest( '.shelfgrid-pd__toggle' );
		var root = ( tab || toggle ) && ( tab || toggle ).closest( '.shelfgrid-pd' );
		if ( root ) {
			prepare( root );
			if ( 'sections' === config( root ).layout ) {
				return;
			}
			open( root, ( tab || toggle.closest( '.shelfgrid-pd__item' ) ).getAttribute( 'data-key' ), !! toggle );
			return;
		}
		var link = t.closest( 'a.woocommerce-review-link, a[href="#reviews"], a[href="#tab-reviews"]' );
		if ( link && openReviews() ) {
			e.preventDefault();
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		var tab = e.target.closest ? e.target.closest( '.shelfgrid-pd__tab' ) : null;
		if ( ! tab ) {
			return;
		}
		var root = tab.closest( '.shelfgrid-pd' );
		var list = tabs( root );
		var vertical = 'vertical' === config( root ).layout;
		var at = list.indexOf( tab );
		var next = { ArrowRight: 1, ArrowLeft: -1, ArrowDown: vertical ? 1 : 0, ArrowUp: vertical ? -1 : 0 }[ e.key ];
		var to = -1;
		if ( next ) {
			to = ( at + next + list.length ) % list.length;
		} else if ( 'Home' === e.key ) {
			to = 0;
		} else if ( 'End' === e.key ) {
			to = list.length - 1;
		}
		if ( to < 0 ) {
			return;
		}
		e.preventDefault();
		prepare( root );
		open( root, list[ to ].getAttribute( 'data-key' ), false );
		list[ to ].focus();
	} );

	/** Opens the Reviews item of the first details block that has one; true when it did. */
	function openReviews() {
		var item = document.querySelector( '.shelfgrid-pd .shelfgrid-pd__item[data-key="reviews"]' );
		if ( ! item ) {
			return false;
		}
		var root = item.closest( '.shelfgrid-pd' );
		prepare( root );
		open( root, 'reviews', false );
		setTimeout( function () {
			item.scrollIntoView( { behavior: 'smooth', block: 'start' } );
		}, 50 );
		return true;
	}

	function fromHash() {
		var h = window.location.hash.toLowerCase();
		if ( '#reviews' === h || '#tab-reviews' === h || 0 === h.indexOf( '#comment-' ) || /comment-page-|cpage=/.test( window.location.href ) ) {
			openReviews();
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', fromHash );
	} else {
		fromHash();
	}
	window.addEventListener( 'hashchange', fromHash );
}() );
