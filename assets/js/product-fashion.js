/**
 * Product Fashion cards (blocks/product-fashion):
 *   - swatches: a click selects a value in its row (again = off). A colour with data-img shows
 *     that variation's photo on the card; deselecting brings the product photo back.
 *   - "+N" shows the row's hidden values.
 *   - Quick shop: the card's picks are handed to the Quick View popup, which selects them in
 *     its variation form once loaded.
 *   - Archive layout: changing the sorting submits its form.
 */
( function () {
	'use strict';

	var picks = null;

	function card( el ) {
		return el.closest( '.shelfgrid-fs' );
	}

	function photo( root ) {
		return root.querySelector( '.shelfgrid-kc__img' );
	}

	function showPhoto( root, sw ) {
		var img = photo( root );
		if ( ! img ) {
			return;
		}
		if ( ! img.hasAttribute( 'data-shelfgrid-src' ) ) {
			img.setAttribute( 'data-shelfgrid-src', img.getAttribute( 'src' ) || '' );
			img.setAttribute( 'data-shelfgrid-srcset', img.getAttribute( 'srcset' ) || '' );
		}
		var src = sw ? sw.getAttribute( 'data-img' ) : img.getAttribute( 'data-shelfgrid-src' );
		var set = sw ? sw.getAttribute( 'data-srcset' ) : img.getAttribute( 'data-shelfgrid-srcset' );
		if ( set ) {
			img.setAttribute( 'srcset', set );
		} else {
			img.removeAttribute( 'srcset' );
		}
		img.setAttribute( 'src', src );
	}

	document.addEventListener( 'click', function ( e ) {
		if ( ! e.target.closest ) {
			return;
		}
		var more = e.target.closest( '.shelfgrid-fs__sw-more' );
		if ( more ) {
			Array.prototype.forEach.call( more.parentNode.querySelectorAll( '.shelfgrid-fs__sw.is-hidden' ), function ( sw ) {
				sw.classList.remove( 'is-hidden' );
			} );
			var first = more.parentNode.querySelector( '.shelfgrid-fs__sw' );
			more.parentNode.removeChild( more );
			if ( first ) {
				first.focus( { preventScroll: true } );
			}
			return;
		}

		var sw = e.target.closest( '.shelfgrid-fs__sw' );
		if ( sw ) {
			var on = ! sw.classList.contains( 'is-selected' );
			Array.prototype.forEach.call( sw.parentNode.querySelectorAll( '.shelfgrid-fs__sw.is-selected' ), function ( other ) {
				other.classList.remove( 'is-selected' );
				other.setAttribute( 'aria-pressed', 'false' );
			} );
			sw.classList.toggle( 'is-selected', on );
			sw.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			if ( sw.hasAttribute( 'data-img' ) ) {
				showPhoto( card( sw ), on ? sw : null );
			} else if ( ! on && sw.classList.contains( 'shelfgrid-fs__sw--dot' ) ) {
				showPhoto( card( sw ), null );
			}
			return;
		}

		// Quick shop: remember the picks for the popup (quick-view.js opens it).
		var quick = e.target.closest( '.shelfgrid-fs__quick' );
		if ( quick ) {
			picks = {};
			Array.prototype.forEach.call( card( quick ).querySelectorAll( '.shelfgrid-fs__sw-row' ), function ( row ) {
				var sel = row.querySelector( '.shelfgrid-fs__sw.is-selected' );
				if ( sel ) {
					picks[ row.getAttribute( 'data-attribute' ) ] = sel.getAttribute( 'data-value' );
				}
			} );
		}
	}, true );

	if ( window.jQuery ) {
		window.jQuery( document.body ).on( 'shelfgrid_quick_view_loaded', function ( e, body ) {
			if ( ! picks ) {
				return;
			}
			var chosen = picks;
			picks = null;
			window.jQuery( body ).find( '.variations_form' ).each( function () {
				var form = window.jQuery( this );
				Object.keys( chosen ).forEach( function ( name ) {
					var select = form.find( 'select[name="' + name + '"]' );
					if ( select.length && select.find( 'option[value="' + chosen[ name ].replace( /"/g, '\\"' ) + '"]' ).length ) {
						select.val( chosen[ name ] ).trigger( 'change' );
					}
				} );
			} );
		} );
	}

	document.addEventListener( 'change', function ( e ) {
		if ( e.target.matches && e.target.matches( '.shelfgrid-fs-sort select' ) && e.target.form ) {
			e.target.form.submit();
		}
	} );
}() );
