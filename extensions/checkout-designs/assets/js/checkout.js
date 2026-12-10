/**
 * Checkout Designs on the checkout page. WooCommerce's checkout.js does the heavy lifting
 * (totals, payment boxes, validation, placing the order); this adds what the design blocks need:
 *
 *   Order summary   "Show order summary" fold (state kept when WooCommerce re-renders the block
 *                   after updating totals) and the discount code field (?wc-ajax=apply_coupon,
 *                   then update_checkout). Removing a code is WooCommerce's own
 *                   .woocommerce-remove-coupon handler.
 */
( function ( $ ) {
	'use strict';
	if ( ! $ ) {
		return;
	}

	var cfg = window.shelfgridCheckout || {};
	var open = {};
	var lastMessage = null;

	function sync() {
		$( '[data-shelfgrid-cos]' ).each( function () {
			var toggle = this.querySelector( '.shelfgrid-cos__toggle' );
			var panel = this.querySelector( '.shelfgrid-cos__panel' );
			if ( ! toggle || ! panel ) {
				return;
			}
			var isOpen = !! open[ panel.id ];
			this.classList.toggle( 'is-open', isOpen );
			toggle.setAttribute( 'aria-expanded', isOpen ? 'true' : 'false' );
			var label = toggle.querySelector( '.shelfgrid-cos__toggle-label span' );
			if ( label ) {
				label.textContent = isOpen ? ( cfg.i18n && cfg.i18n.hide ) || 'Hide order summary' : ( cfg.i18n && cfg.i18n.show ) || 'Show order summary';
			}
		} );
		if ( lastMessage ) {
			$( '[data-shelfgrid-co-coupon] .shelfgrid-cos__msg' ).text( lastMessage.text ).toggleClass( 'is-error', lastMessage.error );
			lastMessage = null;
		}
	}

	$( document ).on( 'click', '.shelfgrid-cos__toggle', function () {
		var id = this.getAttribute( 'aria-controls' );
		open[ id ] = ! open[ id ];
		sync();
	} );

	function applyCoupon( box ) {
		var input = box.find( '.shelfgrid-cos__code' );
		var code = $.trim( input.val() || '' );
		var msg = box.find( '.shelfgrid-cos__msg' );
		if ( ! code ) {
			msg.text( ( cfg.i18n && cfg.i18n.enterCode ) || 'Please enter a coupon code.' ).addClass( 'is-error' );
			input.trigger( 'focus' );
			return;
		}
		var params = window.wc_checkout_params || {};
		var url = cfg.applyCoupon || ( params.wc_ajax_url ? params.wc_ajax_url.toString().replace( '%%endpoint%%', 'apply_coupon' ) : '' );
		box.addClass( 'is-busy' );
		$.ajax( {
			type: 'POST',
			url: url,
			dataType: 'html',
			data: {
				security: params.apply_coupon_nonce || cfg.nonce,
				coupon_code: code,
				billing_email: $( '#billing_email' ).val() || ''
			}
		} )
			.done( function ( html ) {
				var holder = $( '<div>' ).html( html );
				var isError = holder.find( '.woocommerce-error, .is-error' ).length > 0;
				lastMessage = { text: $.trim( holder.text() ), error: isError };
				msg.text( lastMessage.text ).toggleClass( 'is-error', isError );
				if ( ! isError ) {
					$( document.body ).trigger( 'applied_coupon_in_checkout', [ code ] );
				}
				$( document.body ).trigger( 'update_checkout', { update_shipping_method: false } );
			} )
			.always( function () {
				box.removeClass( 'is-busy' );
			} );
	}

	$( document ).on( 'click', '.shelfgrid-cos__apply', function () {
		applyCoupon( $( this ).closest( '[data-shelfgrid-co-coupon]' ) );
	} );
	$( document ).on( 'keydown', '.shelfgrid-cos__code', function ( e ) {
		if ( 'Enter' === e.key ) {
			e.preventDefault(); // inside form.checkout: don't place the order
			applyCoupon( $( this ).closest( '[data-shelfgrid-co-coupon]' ) );
		}
	} );

	// Delivery cards: show the choice straight away (WooCommerce re-renders them with the totals).
	$( document ).on( 'change', '.shelfgrid-cosh input.shipping_method', function () {
		$( this ).closest( '.shelfgrid-cosh__list' ).find( '.shelfgrid-cosh__item' ).removeClass( 'is-checked' );
		$( this ).closest( '.shelfgrid-cosh__item' ).addClass( 'is-checked' );
	} );

	$( document.body ).on( 'updated_checkout', sync );
	$( sync );
}( window.jQuery ) );
