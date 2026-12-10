/**
 * QV Sticky Add to Cart (blocks/quick-view/sticky-bar.php).
 *   show / hide  an IntersectionObserver on the page's add-to-cart form: the bar is in while the
 *                form is above the screen, out while it is on screen or below it
 *   button       presses the form's own add-to-cart button when it is ready (simple product, or a
 *                chosen purchasable variation); otherwise scrolls the form into view
 *   price        follows the chosen variation (variation.price_html), back to the default on reset
 */
( function () {
	'use strict';

	function formFor() {
		return document.querySelector( '.shelfgrid-qv-add-to-cart form.cart' ) || document.querySelector( '.product form.cart, form.cart' );
	}

	function start( bar ) {
		if ( bar.classList.contains( 'is-preview' ) || bar.shelfgridBar ) {
			return;
		}
		bar.shelfgridBar = true;
		var form = formFor();
		var set = function ( on ) {
			bar.classList.toggle( 'is-visible', on );
			bar.setAttribute( 'aria-hidden', on ? 'false' : 'true' );
			var btn = bar.querySelector( '[data-shelfgrid-sbar-btn]' );
			if ( btn ) {
				btn.tabIndex = on ? 0 : -1;
			}
		};
		if ( ! form || ! ( 'IntersectionObserver' in window ) ) {
			return;
		}
		// The root reaches far below the screen, so the form "intersects" while it is on screen or
		// below it and stops only once it is above: one state change however the page got there
		// (a jump to an anchor or a restored scroll position crosses no screen edge).
		new IntersectionObserver( function ( entries ) {
			set( ! entries[ 0 ].isIntersecting );
		}, { rootMargin: '0px 0px 100000px 0px' } ).observe( form );

		bar.addEventListener( 'click', function ( ev ) {
			if ( ! ev.target.closest( '[data-shelfgrid-sbar-btn]' ) ) {
				return;
			}
			ev.preventDefault();
			var main = form.querySelector( '.single_add_to_cart_button' );
			var ready = main && ! main.disabled && ! main.classList.contains( 'disabled' ) && ! main.classList.contains( 'wc-variation-selection-needed' );
			if ( ready ) {
				main.click();
			} else {
				form.scrollIntoView( { behavior: 'smooth', block: 'center' } );
			}
		} );
	}

	function setPrice( html ) {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-shelfgrid-sbar-price]' ), function ( slot ) {
			if ( html ) {
				slot.innerHTML = html;
			} else if ( slot.shelfgridDefault ) {
				slot.innerHTML = slot.shelfgridDefault;
			}
		} );
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-shelfgrid-sticky-bar]' ), function ( bar ) {
			var slot = bar.querySelector( '[data-shelfgrid-sbar-price]' );
			if ( slot ) {
				slot.shelfgridDefault = slot.innerHTML;
			}
			start( bar );
		} );
	}

	if ( window.jQuery ) {
		window.jQuery( document )
			.on( 'found_variation', '.variations_form', function ( e, variation ) {
				var d = document.createElement( 'div' );
				d.innerHTML = ( variation && variation.price_html ) || '';
				var price = d.querySelector( '.price' );
				setPrice( price ? price.innerHTML : '' );
			} )
			.on( 'reset_data', '.variations_form', function () {
				setPrice( '' );
			} );
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
