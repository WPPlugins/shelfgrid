/**
 * QV Add to Cart extras (blocks/quick-view/block.php, QV_Add_To_Cart_Block::extras()):
 *   − / +  step WooCommerce's quantity field within its min / max / step and fire change
 *   Buy Now  marks the form (shelfgrid_buy_now=1) so the add-to-cart lands on checkout; follows the
 *            add-to-cart button's state on variable products (needs a purchasable variation)
 *   Price in button  fills "- $25.00" from the chosen variation (variation.price_html)
 * Delegated from document, so Quick View popup content works too.
 */
( function () {
	'use strict';

	document.addEventListener( 'click', function ( e ) {
		var t = e.target.closest ? e.target : null;
		if ( ! t ) {
			return;
		}
		var step = t.closest( '[data-shelfgrid-qty]' );
		if ( step ) {
			e.preventDefault();
			var input = step.parentNode.querySelector( 'input.qty' );
			if ( ! input || input.readOnly || input.disabled ) {
				return;
			}
			var by = parseFloat( input.step ) || 1;
			var min = '' === input.min ? 0 : parseFloat( input.min );
			var max = '' === input.max ? Infinity : parseFloat( input.max );
			var value = ( parseFloat( input.value ) || 0 ) + by * parseInt( step.getAttribute( 'data-shelfgrid-qty' ), 10 );
			input.value = Math.min( max, Math.max( min, value ) );
			input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			return;
		}
		var buy = t.closest( '[data-shelfgrid-buy-now]' );
		var form = t.closest( 'form.cart' );
		if ( form ) {
			var flag = form.querySelector( '[data-shelfgrid-buy-flag]' );
			if ( flag ) {
				flag.value = buy ? '1' : '';
			}
			if ( buy && buy.classList.contains( 'disabled' ) ) {
				e.preventDefault();
				var main = form.querySelector( '.single_add_to_cart_button' );
				if ( main ) {
					main.click(); // WooCommerce's own "choose options" message
				}
			}
		}
	} );

	// "Price in button": the chosen variation's price (its sale price when there is one).
	function priceText( html ) {
		var d = document.createElement( 'div' );
		d.innerHTML = html || '';
		var amounts = d.querySelectorAll( 'ins .amount, .amount' );
		return amounts.length ? ( d.querySelector( 'ins .amount' ) || amounts[ amounts.length - 1 ] ).textContent.trim() : '';
	}
	function setPrice( form, text ) {
		var slot = form && form.querySelector( '[data-shelfgrid-btn-price]' );
		if ( slot ) {
			text = text || slot.getAttribute( 'data-default' ) || '';
			slot.textContent = '';
			if ( text ) {
				var sep = document.createElement( 'span' );
				sep.className = 'shelfgrid-btn-sep';
				sep.setAttribute( 'aria-hidden', 'true' );
				sep.textContent = '-';
				slot.appendChild( sep );
				slot.appendChild( document.createTextNode( text ) );
			}
		}
	}
	if ( window.jQuery ) {
		window.jQuery( document )
			.on( 'found_variation', '.variations_form', function ( e, variation ) {
				setPrice( this, variation && priceText( variation.price_html || '' ) );
			} )
			.on( 'reset_data hide_variation', '.variations_form', function () {
				setPrice( this, '' );
			} );
	}

	// Variable products: Buy Now is enabled exactly when WooCommerce enables add to cart.
	function sync( form ) {
		var buy = form && form.querySelector( '[data-shelfgrid-buy-now]' );
		var main = form && form.querySelector( '.single_add_to_cart_button' );
		if ( buy && main ) {
			buy.classList.toggle( 'disabled', main.classList.contains( 'disabled' ) );
		}
	}
	if ( window.jQuery ) {
		window.jQuery( document ).on( 'show_variation hide_variation reset_data wc_variation_form', '.variations_form', function () {
			var form = this;
			setTimeout( function () {
				sync( form );
			}, 0 );
		} );
	}
	document.addEventListener( 'DOMContentLoaded', function () {
		Array.prototype.forEach.call( document.querySelectorAll( '.variations_form' ), sync );
	} );

	// AJAX add to cart (QV Add to Cart "AJAX Add to Cart"): the form posts to the URL in
	// data-shelfgrid-ajax-cart; WooCommerce's form handler does the adding. The popup has its own handler.
	function esc( s ) {
		// Woo's notices arrive tag-stripped but still entity-encoded (&ldquo;): decode, then escape.
		var t = document.createElement( 'textarea' );
		t.innerHTML = s;
		var d = document.createElement( 'div' );
		d.textContent = t.value;
		return d.innerHTML;
	}
	function notice( form, ok, html ) {
		var wrap = form.parentNode;
		var old = wrap.querySelector( '.shelfgrid-qv-notice' );
		if ( old ) {
			old.parentNode.removeChild( old );
		}
		var p = document.createElement( 'p' );
		p.className = 'shelfgrid-qv-notice shelfgrid-qv-notice--' + ( ok ? 'ok' : 'error' );
		p.setAttribute( 'role', ok ? 'status' : 'alert' );
		p.innerHTML = html;
		wrap.appendChild( p );
	}
	document.addEventListener( 'submit', function ( e ) {
		var form = e.target;
		var url = form && form.getAttribute && form.getAttribute( 'data-shelfgrid-ajax-cart' );
		if ( ! url || e.defaultPrevented || form.closest( 'dialog' ) || ! window.fetch || ! window.FormData ) {
			return;
		}
		var submitter = e.submitter;
		if ( ! form.querySelector( '[name="add-to-cart"]' ) || ( submitter && submitter.hasAttribute( 'data-shelfgrid-buy-now' ) ) ) {
			return; // Buy Now: a normal submit, which lands on checkout
		}
		var flag = form.querySelector( '[data-shelfgrid-buy-flag]' );
		if ( flag && flag.value ) {
			return;
		}
		e.preventDefault();
		var button = ( submitter && submitter.classList.contains( 'single_add_to_cart_button' ) ) ? submitter : form.querySelector( '.single_add_to_cart_button' );
		if ( button && button.classList.contains( 'shelfgrid-is-loading' ) ) {
			return;
		}
		var data = new FormData( form );
		if ( button && button.name && ! data.has( button.name ) ) {
			data.append( button.name, button.value );
		}
		// Our own class: WooCommerce's .loading spinner sits off-centre and widens the button.
		if ( button ) {
			button.classList.add( 'shelfgrid-is-loading' );
		}
		var done = function () {
			if ( button ) {
				button.classList.remove( 'shelfgrid-is-loading' );
			}
		};
		fetch( url, { method: 'POST', body: data, credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( json ) {
				done();
				if ( ! json || ! json.success ) {
					var msgs = ( json && json.data && json.data.messages ) || [ 'Error' ];
					notice( form, false, msgs.map( esc ).join( '<br>' ) );
					return;
				}
				// No success line: the mini cart opens and shows the item. Clear an earlier error.
				var old = form.parentNode.querySelector( '.shelfgrid-qv-notice' );
				if ( old ) {
					old.parentNode.removeChild( old );
				}
				var fragments = json.data.fragments || {};
				if ( window.jQuery ) {
					var $ = window.jQuery;
					if ( 'undefined' === typeof window.wc_add_to_cart_params ) {
						$.each( fragments, function ( key, value ) {
							$( key ).replaceWith( value );
						} );
					}
					// WooCommerce's listeners refresh fragments and mini carts; an empty $button keeps it off our button.
					$( document.body ).trigger( 'added_to_cart', [ fragments, json.data.cart_hash, $() ] );
				}
			} )
			[ 'catch' ]( function () {
				done();
				notice( form, false, 'Error' );
			} );
	} );
}() );
