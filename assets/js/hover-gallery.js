/**
 * Product hover gallery (WoodMart's product grid slider), shared by the product blocks.
 *
 *   [data-shelfgrid-gallery='[{src,srcset,sizes},…]']   the image box; moving the mouse across it
 *                                                    shows image 1…n by horizontal zone
 *     img[data-shelfgrid-gallery-img]                     the image that gets swapped
 *     [data-shelfgrid-gallery-bar] × n                    current-image bars (.is-active); as <button>s
 *                                                    (thumbnails) they also pick their image
 *     [data-shelfgrid-gallery-prev] / [-next]             arrows (the only way on touch screens)
 *   [data-shelfgrid-gallery-scope]                        leaving this (the card) shows image 1 again
 *
 * Gallery images load only once shown. Elements added later (editor previews) are bound by the
 * MutationObserver.
 */
( function () {
	'use strict';

	var SELECTOR = '[data-shelfgrid-gallery]';

	function bind( box ) {
		var images;
		try {
			images = JSON.parse( box.getAttribute( 'data-shelfgrid-gallery' ) || '[]' );
		} catch ( e ) {
			return;
		}
		var img = box.querySelector( '[data-shelfgrid-gallery-img]' );
		var bars = box.querySelectorAll( '[data-shelfgrid-gallery-bar]' );
		if ( ! img || images.length < 2 ) {
			return;
		}
		var current = 0;

		function show( i ) {
			i = ( i + images.length ) % images.length;
			if ( i === current ) {
				return;
			}
			current = i;
			var data = images[ i ];
			img.removeAttribute( 'loading' );
			if ( data.srcset ) {
				img.setAttribute( 'srcset', data.srcset );
				img.setAttribute( 'sizes', data.sizes || '' );
			} else {
				img.removeAttribute( 'srcset' );
			}
			img.setAttribute( 'src', data.src );
			Array.prototype.forEach.call( bars, function ( bar, n ) {
				bar.classList.toggle( 'is-active', n === i );
			} );
		}

		if ( bars[ 0 ] ) {
			bars[ 0 ].classList.add( 'is-active' );
		}

		box.addEventListener( 'mousemove', function ( e ) {
			// Buttons over the image (hover actions, arrows, add to cart) don't switch images.
			if ( e.target.closest( 'a:not([data-shelfgrid-gallery-link]), button, [data-shelfgrid-gallery-ignore]' ) ) {
				return;
			}
			var rect = box.getBoundingClientRect();
			show( Math.min( images.length - 1, Math.floor( ( e.clientX - rect.left ) / rect.width * images.length ) ) );
		} );
		( box.closest( '[data-shelfgrid-gallery-scope]' ) || box ).addEventListener( 'mouseleave', function () {
			show( 0 );
		} );
		box.addEventListener( 'click', function ( e ) {
			var prev = e.target.closest( '[data-shelfgrid-gallery-prev]' );
			var next = e.target.closest( '[data-shelfgrid-gallery-next]' );
			if ( prev || next ) {
				e.preventDefault();
				show( current + ( prev ? -1 : 1 ) );
			}
		} );
		// Bars that are buttons (thumbnails): pointing at, focusing or tapping one shows its image.
		Array.prototype.forEach.call( bars, function ( bar, n ) {
			if ( 'BUTTON' !== bar.tagName ) {
				return;
			}
			bar.addEventListener( 'mouseenter', function () {
				show( n );
			} );
			bar.addEventListener( 'focus', function () {
				show( n );
			} );
			bar.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				show( n );
			} );
		} );
	}

	function init( root ) {
		var list = ( root && root.querySelectorAll ? root : document ).querySelectorAll( SELECTOR );
		Array.prototype.forEach.call( list, function ( box ) {
			if ( ! box.shelfgridGallery ) {
				box.shelfgridGallery = true;
				bind( box );
			}
		} );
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
					if ( 1 === node.nodeType ) {
						init( node.parentNode || node );
					}
				} );
			} );
		} ).observe( document.documentElement, { childList: true, subtree: true } );
	}
}() );
