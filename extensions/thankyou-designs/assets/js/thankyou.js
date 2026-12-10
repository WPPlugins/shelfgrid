/**
 * Thank You Designs on the order received page (includes/class-thankyou-designs.php):
 * copy buttons (order number, reward code), print, the one-question survey
 * (?wc-ajax=shelfgrid_ty_feedback) and one-click account creation for guests
 * (?wc-ajax=shelfgrid_ty_account). Both requests carry the order id + key from the wrapper.
 */
( function () {
	'use strict';

	var cfg = window.shelfgridThankyou || {};
	var i18n = cfg.i18n || {};

	function orderData( el ) {
		var root = el.closest( '[data-shelfgrid-ty]' );
		try {
			return root ? JSON.parse( root.getAttribute( 'data-shelfgrid-ty' ) ) : {};
		} catch ( e ) {
			return {};
		}
	}

	function post( url, el, data ) {
		var o = orderData( el );
		var fd = new FormData();
		fd.append( 'nonce', cfg.nonce || '' );
		fd.append( 'order', o.order || 0 );
		fd.append( 'key', o.key || '' );
		Object.keys( data ).forEach( function ( k ) {
			fd.append( k, data[ k ] );
		} );
		return fetch( url, { method: 'POST', body: fd, credentials: 'same-origin' } ).then( function ( r ) {
			return r.json();
		} );
	}

	function copy( btn ) {
		var text = btn.getAttribute( 'data-shelfgrid-copy' );
		var done = function () {
			var old = btn.getAttribute( 'aria-label' ) || btn.textContent;
			btn.classList.add( 'is-copied' );
			if ( btn.children.length === 0 ) {
				btn.textContent = i18n.copied || 'Copied!';
			}
			btn.setAttribute( 'aria-label', i18n.copied || 'Copied!' );
			setTimeout( function () {
				btn.classList.remove( 'is-copied' );
				if ( btn.children.length === 0 ) {
					btn.textContent = old;
				}
				btn.setAttribute( 'aria-label', old );
			}, 1600 );
		};
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( text ).then( done, done );
		} else {
			var ta = document.createElement( 'textarea' );
			ta.value = text;
			ta.setAttribute( 'readonly', '' );
			ta.style.position = 'fixed';
			ta.style.opacity = '0';
			document.body.appendChild( ta );
			ta.select();
			try {
				document.execCommand( 'copy' );
			} catch ( e ) {} // eslint-disable-line no-empty
			document.body.removeChild( ta );
			done();
		}
	}

	document.addEventListener( 'click', function ( e ) {
		var t = e.target.closest ? e.target : null;
		if ( ! t ) {
			return;
		}
		var el;

		if ( ( el = t.closest( '[data-shelfgrid-copy]' ) ) ) {
			copy( el );
			return;
		}
		if ( t.closest( '[data-shelfgrid-print]' ) ) {
			window.print();
			return;
		}

		// Survey: pick an answer, then send (with the optional comment).
		if ( ( el = t.closest( '.shelfgrid-tyf__opt' ) ) ) {
			var box = el.closest( '[data-shelfgrid-ty-feedback]' );
			Array.prototype.forEach.call( box.querySelectorAll( '.shelfgrid-tyf__opt' ), function ( b ) {
				b.setAttribute( 'aria-checked', b === el ? 'true' : 'false' );
			} );
			box.querySelector( '.shelfgrid-tyf__more' ).hidden = false;
			return;
		}
		if ( ( el = t.closest( '.shelfgrid-tyf__send' ) ) ) {
			var fb = el.closest( '[data-shelfgrid-ty-feedback]' );
			var picked = fb.querySelector( '.shelfgrid-tyf__opt[aria-checked="true"]' );
			var comment = fb.querySelector( '.shelfgrid-tyf__comment' );
			var msg = fb.querySelector( '.shelfgrid-tyf__msg' );
			if ( ! picked ) {
				return;
			}
			el.disabled = true;
			post( cfg.feedback, fb, {
				question: fb.getAttribute( 'data-question' ) || '',
				answer: picked.getAttribute( 'data-answer' ),
				comment: comment ? comment.value : ''
			} )
				.then( function ( json ) {
					if ( json && json.success ) {
						fb.classList.add( 'is-sent' );
						msg.textContent = fb.getAttribute( 'data-thanks' ) || json.data.message;
					} else {
						el.disabled = false;
						msg.textContent = ( json && json.data && json.data.message ) || i18n.error;
					}
				} )
				[ 'catch' ]( function () {
					el.disabled = false;
					msg.textContent = i18n.error;
				} );
			return;
		}

		// Guest → account.
		if ( ( el = t.closest( '.shelfgrid-tyac__create' ) ) ) {
			var acc = el.closest( '[data-shelfgrid-ty-account]' );
			var out = acc.querySelector( '.shelfgrid-tyac__msg' );
			el.disabled = true;
			post( cfg.account, acc, {} )
				.then( function ( json ) {
					var ok = json && json.success;
					out.classList.toggle( 'is-error', ! ok );
					out.textContent = ( json && json.data && json.data.message ) || i18n.error;
					if ( ok ) {
						el.remove();
					} else {
						el.disabled = false;
					}
				} )
				[ 'catch' ]( function () {
					el.disabled = false;
					out.classList.add( 'is-error' );
					out.textContent = i18n.error;
				} );
		}
	} );
}() );
