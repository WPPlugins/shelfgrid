/**
 * Product Tabs (blocks/product-tabs): ARIA state of the tabs. The tab's products load by AJAX
 * in assets/js/kit-paging.js (the block is a .shelfgrid-kc-paged box, each tab a
 * [data-shelfgrid-kc-tab] link); this file marks the picked tab, adds arrow keys / Home / End,
 * and fades the new products in once they arrive.
 */
( function () {
	'use strict';

	function pick( root, tab ) {
		Array.prototype.forEach.call( root.querySelectorAll( '[role="tab"]' ), function ( t ) {
			var on = t === tab;
			t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			t.tabIndex = on ? 0 : -1;
		} );
		var pane = document.getElementById( tab.getAttribute( 'aria-controls' ) );
		if ( pane ) {
			pane.setAttribute( 'aria-labelledby', tab.id );
		}
	}

	document.addEventListener( 'click', function ( e ) {
		var tab = e.target.closest && e.target.closest( '[data-shelfgrid-ptabs] [role="tab"]' );
		if ( tab ) {
			pick( tab.closest( '[data-shelfgrid-ptabs]' ), tab );
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		var tab = e.target.closest && e.target.closest( '[data-shelfgrid-ptabs] [role="tab"]' );
		if ( ! tab ) {
			return;
		}
		var list = Array.prototype.slice.call( tab.parentNode.querySelectorAll( '[role="tab"]' ) );
		var at = list.indexOf( tab );
		var to = { ArrowRight: at + 1, ArrowDown: at + 1, ArrowLeft: at - 1, ArrowUp: at - 1, Home: 0, End: list.length - 1 }[ e.key ];
		if ( undefined === to ) {
			return;
		}
		e.preventDefault();
		var next = list[ ( to + list.length ) % list.length ];
		next.click(); // kit-paging.js loads it; the click handler above marks it.
		next.focus();
	} );

	// New products in: fade them in, as the panels did before.
	document.addEventListener( 'shelfgrid:kit-paged', function ( e ) {
		var box = e.detail && e.detail.box;
		var pane = box && box.matches( '[data-shelfgrid-ptabs]' ) && box.querySelector( '.shelfgrid-ptabs__pane' );
		if ( pane ) {
			pane.classList.remove( 'is-in' );
			void pane.offsetWidth; // restart the animation.
			pane.classList.add( 'is-in' );
		}
	} );
}() );
