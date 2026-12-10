/**
 * Cart Designs on the cart page (includes/class-cart-designs.php). Every change is posted to
 * ?wc-ajax=shelfgrid_cart, which applies it with the WooCommerce cart API and returns the whole
 * design rendered again, so every block (items, totals, free-shipping bar, cross-sells, empty
 * state) stays in step. Without JS the same controls fall back to WooCommerce's cart forms.
 *
 *   −/+ and typed quantities   debounced, op=qty (0 removes)
 *   remove / Undo               op=remove, op=undo
 *   promo code / remove code    op=coupon, op=uncoupon
 *   shipping method / address   op=ship, op=calc
 *   added elsewhere             added_to_cart / removed_from_cart → op=refresh
 *
 * Phones: the summary's checkout bar shows while its checkout button is off screen.
 */
( function ( $ ) {
	'use strict';

	var cfg = window.shelfgridCart || {};
	var i18n = cfg.i18n || {};

	function settings( root ) {
		try {
			return JSON.parse( root.getAttribute( 'data-shelfgrid-cart' ) || '{}' );
		} catch ( e ) {
			return {};
		}
	}

	function notice( root, html ) {
		root.querySelector( '.shelfgrid-cart__notices' ).innerHTML = html;
	}

	function send( root, data, after ) {
		var s = settings( root );
		var fd = new FormData();
		fd.append( 'nonce', s.nonce || '' );
		fd.append( 'design', s.design || 0 );
		Object.keys( data ).forEach( function ( k ) {
			fd.append( k, data[ k ] );
		} );
		if ( root.shelfgridCtrl ) {
			root.shelfgridCtrl.abort();
		}
		var ctrl = 'function' === typeof AbortController ? new AbortController() : null;
		root.shelfgridCtrl = ctrl;
		root.classList.add( 'is-updating' );
		root.setAttribute( 'aria-busy', 'true' );

		return fetch( cfg.endpoint, { method: 'POST', body: fd, credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( json ) {
				if ( ! json || ! json.success ) {
					notice( root, '<div class="woocommerce-error" role="alert">' + ( ( json && json.data && json.data.message ) || i18n.error ) + '</div>' );
					return;
				}
				var d = json.data;
				root.querySelector( '.shelfgrid-cart__body' ).innerHTML = d.html;
				notice( root, d.notices || '' );
				root.classList.toggle( 'is-empty', !! d.empty );
				root.classList.toggle( 'has-items', ! d.empty );
				if ( $ ) {
					$.each( d.fragments || {}, function ( key, value ) {
						$( key ).replaceWith( value );
					} );
					$( document.body ).trigger( 'wc_fragments_refreshed' ).trigger( 'updated_cart_totals' );
				}
				setupBar( root );
				if ( after ) {
					after( d );
				}
			} )
			[ 'catch' ]( function ( err ) {
				if ( err && 'AbortError' === err.name ) {
					return;
				}
				notice( root, '<div class="woocommerce-error" role="alert">' + i18n.error + '</div>' );
			} )
			.then( function () {
				if ( root.shelfgridCtrl === ctrl ) {
					root.classList.remove( 'is-updating' );
					root.removeAttribute( 'aria-busy' );
				}
			} );
	}

	/* Put focus back where it was after the body is replaced. */
	function refocus( root, key, selector ) {
		return function () {
			var item = key ? root.querySelector( '.shelfgrid-ci__item[data-key="' + key + '"]' ) : null;
			var el = item ? item.querySelector( selector || '.shelfgrid-ci__input' ) : root.querySelector( selector );
			if ( el ) {
				el.focus( { preventScroll: true } );
			}
		};
	}

	/* ---- Quantities -------------------------------------------------------- */

	function scheduleQty( root, input, delay ) {
		var item = input.closest( '.shelfgrid-ci__item' );
		var key = item && item.getAttribute( 'data-key' );
		if ( ! key ) {
			return;
		}
		var max = parseInt( input.getAttribute( 'max' ), 10 );
		var v = Math.max( 0, parseInt( input.value, 10 ) || 0 );
		if ( max > 0 && v > max ) {
			v = max;
		}
		input.value = v;
		clearTimeout( input.shelfgridTimer );
		input.shelfgridTimer = setTimeout( function () {
			send( root, { op: 'qty', key: key, qty: v }, refocus( root, key, document.activeElement && document.activeElement.classList.contains( 'shelfgrid-ci__step' ) ? '.shelfgrid-ci__step[data-step="' + document.activeElement.getAttribute( 'data-step' ) + '"]' : '.shelfgrid-ci__input' ) );
		}, delay );
	}

	/* ---- Phone checkout bar ---------------------------------------------- */

	function setupBar( root ) {
		var bar = root.querySelector( '[data-shelfgrid-cart-bar]' );
		if ( root.shelfgridObserver ) {
			root.shelfgridObserver.disconnect();
			root.shelfgridObserver = null;
		}
		if ( ! bar || ! window.IntersectionObserver ) {
			return;
		}
		var target = bar.parentNode.querySelector( '.shelfgrid-cs .shelfgrid-cs__checkout' );
		if ( ! target ) {
			return;
		}
		root.shelfgridObserver = new IntersectionObserver( function ( entries ) {
			bar.classList.toggle( 'is-visible', ! entries[ 0 ].isIntersecting && entries[ 0 ].boundingClientRect.top > 0 );
		} );
		root.shelfgridObserver.observe( target );
	}

	/* ---- Wiring ------------------------------------------------------------ */

	function init( root ) {
		if ( root.shelfgridCartInit ) {
			return;
		}
		root.shelfgridCartInit = true;
		root.classList.add( 'is-js' );
		setupBar( root );

		root.addEventListener( 'click', function ( e ) {
			var step = e.target.closest( '.shelfgrid-ci__step' );
			if ( step ) {
				e.preventDefault();
				var input = step.parentNode.querySelector( '.shelfgrid-ci__input' );
				input.value = Math.max( 0, ( parseInt( input.value, 10 ) || 0 ) + parseInt( step.getAttribute( 'data-step' ), 10 ) );
				scheduleQty( root, input, 450 );
				return;
			}
			var op = e.target.closest( '[data-shelfgrid-cart-op]' );
			if ( ! op || 'ship' === op.getAttribute( 'data-shelfgrid-cart-op' ) || e.metaKey || e.ctrlKey ) {
				return;
			}
			e.preventDefault();
			var name = op.getAttribute( 'data-shelfgrid-cart-op' );
			var data = { op: name };
			if ( op.hasAttribute( 'data-key' ) ) {
				data.key = op.getAttribute( 'data-key' );
			}
			if ( op.hasAttribute( 'data-code' ) ) {
				data.code = op.getAttribute( 'data-code' );
			}
			send( root, data, 'remove' === name ? refocus( root, null, '.shelfgrid-cart-undo__btn' ) : 'undo' === name ? refocus( root, data.key ) : null );
		} );

		root.addEventListener( 'change', function ( e ) {
			if ( e.target.classList.contains( 'shelfgrid-ci__input' ) ) {
				scheduleQty( root, e.target, 150 );
			} else if ( 'ship' === e.target.getAttribute( 'data-shelfgrid-cart-op' ) ) {
				send( root, { op: 'ship', package: e.target.getAttribute( 'data-package' ), method: e.target.value }, refocus( root, null, 'input[value="' + e.target.value + '"]' ) );
			}
		} );

		root.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key && e.target.classList.contains( 'shelfgrid-ci__input' ) ) {
				e.preventDefault();
				scheduleQty( root, e.target, 0 );
			}
		} );

		root.addEventListener( 'submit', function ( e ) {
			var form = e.target;
			var kind = form.getAttribute( 'data-shelfgrid-cart-form' );
			if ( 'coupon' === kind ) {
				e.preventDefault();
				send( root, { op: 'coupon', code: form.querySelector( '[name="coupon_code"]' ).value } );
			} else if ( 'calc' === kind ) {
				e.preventDefault();
				send( root, { op: 'calc', country: form.querySelector( '[name="country"]' ).value, postcode: form.querySelector( '[name="postcode"]' ).value } );
			} else if ( form.classList.contains( 'shelfgrid-ci__form' ) ) {
				e.preventDefault();
			}
		} );
	}

	function initAll() {
		Array.prototype.forEach.call( document.querySelectorAll( '.shelfgrid-cart[data-shelfgrid-cart]' ), init );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', initAll );
	} else {
		initAll();
	}

	// Cart changed elsewhere (a cross-sell's Add, a mini cart, the quick view popup).
	if ( $ ) {
		$( document.body ).on( 'added_to_cart removed_from_cart', function () {
			Array.prototype.forEach.call( document.querySelectorAll( '.shelfgrid-cart[data-shelfgrid-cart]' ), function ( root ) {
				send( root, { op: 'refresh' } );
			} );
		} );
	}
}( window.jQuery ) );
