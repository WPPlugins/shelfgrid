/**
 * Quick Cart (class-quick-cart.php): the side cart. Opens from header cart links, from
 * [data-shelfgrid-quick-cart] / .shelfgrid-quick-cart-open, and after an add to cart; closes on
 * the overlay, the Close button and Escape. Quantity steppers and remove post to
 * ?wc-ajax=shelfgrid_qcart and apply the returned cart fragments (panel + live badges).
 */
( function ( $ ) {
	var cfg = window.shelfgridQuickCart;
	var root = document.querySelector( '.shelfgrid-qcart:not(.shelfgrid-qlist)' );
	if ( ! cfg || ! root ) {
		return;
	}
	var panel = root.querySelector( '.shelfgrid-qcart__panel' );

	// Panel style controls of the page's Mini Cart (first one, normally the header's).
	var skin = document.querySelector( '[data-shelfgrid-panel="cart"][data-shelfgrid-panel-class]' );
	if ( skin ) {
		root.classList.add( skin.getAttribute( 'data-shelfgrid-panel-class' ) );
	}
	var opener = null;
	var closeTimer = 0;

	function cartPath( href ) {
		try {
			return new URL( href, location.href ).pathname.replace( /\/+$/, '' );
		} catch ( e ) {
			return null;
		}
	}
	var cartAt = cartPath( cfg.cartUrl );

	function open() {
		clearTimeout( closeTimer );
		opener = document.activeElement;
		root.hidden = false;
		document.documentElement.classList.add( 'shelfgrid-qcart-lock' );
		// Next frame, so the slide transition runs from the closed state.
		requestAnimationFrame( function () {
			requestAnimationFrame( function () {
				root.classList.add( 'is-open' );
				panel.focus( { preventScroll: true } );
			} );
		} );
	}

	function close() {
		if ( root.hidden ) {
			return;
		}
		root.classList.remove( 'is-open' );
		document.documentElement.classList.remove( 'shelfgrid-qcart-lock' );
		closeTimer = setTimeout( function () {
			root.hidden = true;
		}, 500 );
		if ( opener && opener.focus ) {
			opener.focus( { preventScroll: true } );
		}
	}

	// Openers: header cart links (not modified clicks), and explicit triggers.
	document.addEventListener( 'click', function ( e ) {
		if ( e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
			return;
		}
		var trigger = e.target.closest( '[data-shelfgrid-quick-cart], .shelfgrid-quick-cart-open' );
		if ( ! trigger ) {
			var a = e.target.closest( '.shelfgrid-tb-header a[href]' );
			// The Mini Cart block decides for itself (its "On Click" setting).
			if ( a && ! a.classList.contains( 'shelfgrid-mini-cart__link' ) && cartAt && cartPath( a.href ) === cartAt ) {
				trigger = a;
			}
		}
		if ( trigger ) {
			e.preventDefault();
			open();
		}
	} );

	root.addEventListener( 'click', function ( e ) {
		if ( e.target.closest( '[data-qcart-close]' ) ) {
			close();
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && ! root.hidden ) {
			close();
		}
	} );

	// After an add to cart, unless a popup (quick view) is open over the page.
	$( document.body ).on( 'added_to_cart', function () {
		if ( ! document.querySelector( 'dialog[open]' ) ) {
			open();
		}
	} );

	/* ---- Quantity and remove -------------------------------------------- */

	function applyFragments( fragments ) {
		$.each( fragments || {}, function ( selector, html ) {
			$( selector ).replaceWith( html );
		} );
		$( document.body ).trigger( 'wc_fragments_refreshed' );
	}

	var pending = {};
	function setQty( item, qty ) {
		var key = item.getAttribute( 'data-key' );
		var content = root.querySelector( '.shelfgrid-qcart__content' );
		clearTimeout( pending[ key ] );
		pending[ key ] = setTimeout( function () {
			delete pending[ key ];
			item.classList.add( 'is-busy' );
			var body = new FormData();
			body.append( 'key', key );
			body.append( 'qty', qty );
			body.append( 'nonce', content.getAttribute( 'data-nonce' ) || '' );
			fetch( cfg.ajax, { method: 'POST', body: body, credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( json ) {
					if ( json && json.success ) {
						applyFragments( json.data.fragments );
						// Cart Designs and other listeners refresh themselves.
						$( document.body ).trigger( 'shelfgrid_cart_changed', [ json.data.fragments, json.data.cart_hash ] );
					} else {
						item.classList.remove( 'is-busy' );
						window.alert( ( json && json.data && json.data.message ) || 'Error' );
					}
				} )
				.catch( function () {
					item.classList.remove( 'is-busy' );
				} );
		}, qty === 0 ? 0 : 350 );
	}

	root.addEventListener( 'click', function ( e ) {
		var item = e.target.closest( '.shelfgrid-qcart__item' );
		if ( ! item ) {
			return;
		}
		if ( e.target.closest( '.shelfgrid-qcart__remove' ) ) {
			setQty( item, 0 );
			return;
		}
		var step = e.target.closest( '.shelfgrid-qcart__step' );
		if ( step ) {
			var input = item.querySelector( '.shelfgrid-qcart__qty input' );
			var max = parseInt( input.max, 10 ) || Infinity;
			var next = Math.min( max, Math.max( 0, ( parseInt( input.value, 10 ) || 0 ) + parseInt( step.getAttribute( 'data-step' ), 10 ) ) );
			input.value = next;
			setQty( item, next );
		}
	} );

	root.addEventListener( 'change', function ( e ) {
		if ( e.target.matches( '.shelfgrid-qcart__qty input' ) ) {
			setQty( e.target.closest( '.shelfgrid-qcart__item' ), Math.max( 0, parseInt( e.target.value, 10 ) || 0 ) );
		}
	} );
}( jQuery ) );
