/**
 * Product Shop (blocks/product-shop):
 *   colour dots      hovering or picking one shows that colour's variation photo; leaving the card
 *                    goes back to the picked one (or the product photo when none is picked)
 */
( function () {
	'use strict';

	function img( card ) {
		return card.querySelector( '.shelfgrid-kc__img' );
	}

	function show( card, src, srcset ) {
		var el = img( card );
		if ( ! el ) {
			return;
		}
		if ( ! el.shelfgridOrig ) {
			el.shelfgridOrig = { src: el.getAttribute( 'src' ), srcset: el.getAttribute( 'srcset' ) || '' };
		}
		src = src || el.shelfgridOrig.src;
		srcset = src === el.shelfgridOrig.src ? el.shelfgridOrig.srcset : ( srcset || '' );
		if ( el.getAttribute( 'src' ) === src ) {
			return;
		}
		var pre = new Image();
		pre.onload = function () {
			el.setAttribute( 'srcset', srcset );
			el.setAttribute( 'src', src );
		};
		if ( srcset ) {
			pre.srcset = srcset;
			pre.sizes = el.getAttribute( 'sizes' ) || '';
		}
		pre.src = src;
	}

	function settle( card ) {
		var picked = card.querySelector( '.shelfgrid-pshop__dot.is-active' );
		show( card, picked && picked.getAttribute( 'data-src' ), picked && picked.getAttribute( 'data-srcset' ) );
	}

	document.addEventListener( 'click', function ( e ) {
		if ( ! e.target.closest ) {
			return;
		}
		var dot = e.target.closest( '.shelfgrid-pshop__dot' );
		if ( dot ) {
			var card = dot.closest( '.shelfgrid-kc' );
			var on = ! dot.classList.contains( 'is-active' );
			Array.prototype.forEach.call( card.querySelectorAll( '.shelfgrid-pshop__dot' ), function ( d ) {
				d.classList.toggle( 'is-active', on && d === dot );
				d.setAttribute( 'aria-pressed', on && d === dot ? 'true' : 'false' );
			} );
			settle( card );
		}
	} );

	document.addEventListener( 'mouseover', function ( e ) {
		var dot = e.target.closest && e.target.closest( '.shelfgrid-pshop__dot[data-src]' );
		if ( dot ) {
			show( dot.closest( '.shelfgrid-kc' ), dot.getAttribute( 'data-src' ), dot.getAttribute( 'data-srcset' ) );
		}
	} );

	document.addEventListener( 'mouseout', function ( e ) {
		var dot = e.target.closest && e.target.closest( '.shelfgrid-pshop__dot' );
		if ( dot && ! dot.contains( e.relatedTarget ) ) {
			settle( dot.closest( '.shelfgrid-kc' ) );
		}
	} );
}() );
