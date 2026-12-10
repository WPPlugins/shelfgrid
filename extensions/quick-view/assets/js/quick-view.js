/**
 * Quick View popup. Any element with data-shelfgrid-qv="{product id}" (optional
 * data-shelfgrid-qv-template="{template id}") opens a <dialog> and loads
 * ?wc-ajax=shelfgrid_quick_view, which returns the template rendered for that product plus the
 * styles / scripts it needs. Those the page lacks are added (matched by the id WordPress gives
 * <link> / <script> tags), then the HTML is shown.
 *
 * The template decides where it opens (Popup Settings → Opens as): a centred popup, or a
 * full-height side panel sliding in from the right or left (.shelfgrid-qv--side). Triggers carry
 * data-shelfgrid-qv-pos / -w for side panels, so the loading state already opens there.
 *
 * Inside the popup: WooCommerce's variation form (wc_variation_form), and add to cart posted to
 * ?wc-ajax=shelfgrid_qv_add_to_cart (cart fragments refreshed through the usual added_to_cart event).
 * The gallery (includes/product-gallery) and swatches (includes/swatches) have their own scripts,
 * which start popup content on shelfgrid_quick_view_loaded.
 */
( function ( $ ) {
	'use strict';

	var cfg = window.shelfgridQuickView || {};
	var i18n = cfg.i18n || {};
	var dialog, body, lastTrigger;
	var cache = {};
	var loading = {};

	/* ---- Dialog ---------------------------------------------------------- */

	function ensureDialog() {
		if ( dialog ) {
			return;
		}
		dialog = document.createElement( 'dialog' );
		dialog.className = 'shelfgrid-qv';
		dialog.innerHTML =
			'<button type="button" class="shelfgrid-qv__close" aria-label="' + ( i18n.close || 'Close' ) + '">' +
			'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg></button>' +
			'<div class="shelfgrid-qv__box"><div class="shelfgrid-qv__body"></div></div>';
		document.body.appendChild( dialog );
		body = dialog.querySelector( '.shelfgrid-qv__body' );

		dialog.querySelector( '.shelfgrid-qv__close' ).addEventListener( 'click', close );
		// Esc: animate out like the close button instead of vanishing.
		dialog.addEventListener( 'cancel', function ( e ) {
			e.preventDefault();
			close();
		} );
		// A click on the backdrop lands on the <dialog> itself.
		dialog.addEventListener( 'click', function ( e ) {
			if ( e.target === dialog ) {
				close();
			}
		} );
		dialog.addEventListener( 'close', function () {
			document.documentElement.classList.remove( 'shelfgrid-qv-lock' );
			body.innerHTML = '';
			if ( lastTrigger && document.contains( lastTrigger ) ) {
				lastTrigger.focus( { preventScroll: true } );
			}
		} );
		bindInside();
	}

	function close() {
		if ( ! dialog || ! dialog.open || dialog.classList.contains( 'is-closing' ) ) {
			return;
		}
		dialog.classList.add( 'is-closing' );
		var done = function () {
			dialog.removeEventListener( 'animationend', onEnd );
			clearTimeout( timer );
			dialog.classList.remove( 'is-closing' );
			if ( dialog.open ) {
				dialog.close();
			}
		};
		var onEnd = function ( e ) {
			if ( e.target === dialog ) {
				done();
			}
		};
		// No animation (reduced motion) never fires animationend.
		var timer = setTimeout( done, 450 );
		dialog.addEventListener( 'animationend', onEnd );
	}

	/** Centred popup, or a side panel ('right' / 'left') of the given width. */
	function place( pos, width ) {
		var side = 'right' === pos || 'left' === pos;
		dialog.classList.toggle( 'shelfgrid-qv--side', side );
		dialog.classList.toggle( 'shelfgrid-qv--right', 'right' === pos );
		dialog.classList.toggle( 'shelfgrid-qv--left', 'left' === pos );
		if ( width ) {
			dialog.style.setProperty( '--shelfgrid-qv-w', ( parseInt( width, 10 ) || 960 ) + 'px' );
		}
	}

	function open( productId, templateId, trigger ) {
		ensureDialog();
		lastTrigger = trigger || null;
		dialog.classList.remove( 'is-closing' );
		if ( ! dialog.open ) {
			place( trigger && trigger.getAttribute( 'data-shelfgrid-qv-pos' ), trigger && trigger.getAttribute( 'data-shelfgrid-qv-w' ) );
		}
		dialog.classList.add( 'is-loading' );
		dialog.removeAttribute( 'aria-label' );
		body.innerHTML = '<div class="shelfgrid-qv__spinner shelfgrid-d-grid" role="status"><span></span><span class="screen-reader-text">' + ( i18n.loading || 'Loading…' ) + '</span></div>';
		if ( ! dialog.open ) {
			dialog.showModal();
		}
		document.documentElement.classList.add( 'shelfgrid-qv-lock' );

		fetchView( productId, templateId )
			.then( function ( data ) {
				return loadAssets( data ).then( function () {
					return data;
				} );
			} )
			.then( function ( data ) {
				if ( ! dialog.open ) {
					return;
				}
				render( data );
			} )
			[ 'catch' ]( function () {
				dialog.classList.remove( 'is-loading' );
				body.innerHTML = '<p class="shelfgrid-qv__error">' + ( i18n.error || 'Error' ) + '</p>';
			} );
	}

	function fetchView( productId, templateId ) {
		var key = productId + ':' + ( templateId || 0 );
		if ( cache[ key ] ) {
			return Promise.resolve( cache[ key ] );
		}
		if ( loading[ key ] ) {
			return loading[ key ];
		}
		var url = cfg.endpoint + ( cfg.endpoint.indexOf( '?' ) > -1 ? '&' : '?' ) + 'product=' + encodeURIComponent( productId ) + ( templateId ? '&template=' + encodeURIComponent( templateId ) : '' );
		loading[ key ] = fetch( url, { credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( json ) {
				delete loading[ key ];
				if ( ! json || ! json.success ) {
					throw new Error( 'quick view failed' );
				}
				cache[ key ] = json.data;
				return json.data;
			}, function ( err ) {
				delete loading[ key ];
				throw err;
			} );
		return loading[ key ];
	}

	function render( data ) {
		dialog.classList.remove( 'is-loading' );
		place( data.position || 'center', data.width || 960 );
		dialog.setAttribute( 'aria-label', data.title || '' );

		var style = document.getElementById( 'shelfgrid-qv-inline-css' );
		if ( ! style ) {
			style = document.createElement( 'style' );
			style.id = 'shelfgrid-qv-inline-css';
			document.head.appendChild( style );
		}
		style.textContent = data.inline || '';

		body.innerHTML = data.html;
		dialog.querySelector( '.shelfgrid-qv__box' ).scrollTop = 0;

		if ( $ && $.fn.wc_variation_form ) {
			$( body ).find( '.variations_form' ).each( function () {
				$( this ).wc_variation_form();
			} );
		}
		$( document.body ).trigger( 'shelfgrid_quick_view_loaded', [ body ] );
	}

	/* ---- Assets the template needs --------------------------------------- */

	function addInline( id, css, tag ) {
		if ( ! css || document.getElementById( id ) ) {
			return;
		}
		var el = document.createElement( tag || 'style' );
		el.id = id;
		el.textContent = css;
		( 'script' === tag ? document.body : document.head ).appendChild( el );
	}

	function loadAssets( data ) {
		var styles = ( data.styles || [] ).map( function ( s ) {
			if ( document.getElementById( s.id ) ) {
				return Promise.resolve();
			}
			return new Promise( function ( resolve ) {
				if ( ! s.src ) {
					addInline( s.id.replace( /-css$/, '-inline-css' ), s.after );
					resolve();
					return;
				}
				var link = document.createElement( 'link' );
				link.rel = 'stylesheet';
				link.id = s.id;
				link.href = s.src;
				link.onload = link.onerror = function () {
					resolve();
				};
				document.head.appendChild( link );
				addInline( s.id.replace( /-css$/, '-inline-css' ), s.after );
			} );
		} );

		// Scripts one after another, keeping dependency order.
		var chain = Promise.resolve();
		( data.scripts || [] ).forEach( function ( s ) {
			chain = chain.then( function () {
				if ( document.getElementById( s.id ) ) {
					return;
				}
				addInline( s.id.replace( /-js$/, '-js-extra' ), s.data, 'script' );
				addInline( s.id.replace( /-js$/, '-js-before' ), s.before, 'script' );
				if ( ! s.src ) {
					return;
				}
				return new Promise( function ( resolve ) {
					var el = document.createElement( 'script' );
					el.id = s.id;
					el.src = s.src;
					el.async = false;
					el.onload = el.onerror = function () {
						addInline( s.id.replace( /-js$/, '-js-after' ), s.after, 'script' );
						resolve();
					};
					document.body.appendChild( el );
				} );
			} );
		} );

		return Promise.all( styles.concat( [ chain ] ) );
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

	function escapeHtml( s ) {
		var d = document.createElement( 'div' );
		d.textContent = s;
		return d.innerHTML;
	}

	/* ---- Inside the popup ------------------------------------------------ */

	function bindInside() {
		if ( ! $ ) {
			return;
		}
		// Add to cart without leaving the page (WooCommerce's form handler does the adding).
		$( dialog ).on( 'submit', 'form.cart', function ( e ) {
			var form = this;
			var submitter = e.originalEvent && e.originalEvent.submitter;
			var hasField = form.querySelector( '[name="add-to-cart"]' );
			if ( ! hasField || ! window.fetch || ! window.FormData ) {
				return; // external products, old browsers: normal submit
			}
			if ( submitter && submitter.hasAttribute( 'data-shelfgrid-buy-now' ) ) {
				return; // Buy Now: a normal submit, which lands on checkout
			}
			e.preventDefault();
			var button = submitter || form.querySelector( '[type="submit"]' );
			var data = new FormData( form );
			if ( button && button.name && ! data.has( button.name ) ) {
				data.append( button.name, button.value );
			}
			if ( button ) {
				button.classList.add( 'loading' );
			}
			fetch( cfg.cart, { method: 'POST', body: data, credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( json ) {
					if ( button ) {
						button.classList.remove( 'loading' );
					}
					if ( ! json || ! json.success ) {
						var msgs = ( json && json.data && json.data.messages ) || [ i18n.error || 'Error' ];
						notice( form, false, msgs.map( escapeHtml ).join( '<br>' ) );
						return;
					}
					notice( form, true, escapeHtml( i18n.added || 'Added to your cart.' ) + ' <a href="' + escapeHtml( cfg.cartUrl || '#' ) + '">' + escapeHtml( i18n.viewCart || 'View cart' ) + '</a>' );
					var fragments = json.data.fragments || {};
					if ( 'undefined' === typeof window.wc_add_to_cart_params ) {
						$.each( fragments, function ( key, value ) {
							$( key ).replaceWith( value );
						} );
					}
					// WooCommerce's listeners refresh fragments and mini carts; an empty $button keeps it off our button.
					$( document.body ).trigger( 'added_to_cart', [ fragments, json.data.cart_hash, $() ] );
				} )
				[ 'catch' ]( function () {
					if ( button ) {
						button.classList.remove( 'loading' );
					}
					notice( form, false, escapeHtml( i18n.error || 'Error' ) );
				} );
		} );
	}

	/* ---- Buttons ---------------------------------------------------------- */

	document.addEventListener( 'click', function ( e ) {
		var trigger = e.target.closest ? e.target.closest( '[data-shelfgrid-qv]' ) : null;
		if ( ! trigger || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
			return;
		}
		if ( 'function' !== typeof HTMLDialogElement ) {
			return; // no <dialog>: follow the link to the product page
		}
		e.preventDefault();
		e.stopPropagation();
		open( trigger.getAttribute( 'data-shelfgrid-qv' ), trigger.getAttribute( 'data-shelfgrid-qv-template' ), trigger );
	}, true );

	// Warm the cache when a pointer rests on a button.
	document.addEventListener( 'pointerover', function ( e ) {
		var trigger = e.target.closest ? e.target.closest( '[data-shelfgrid-qv]' ) : null;
		if ( trigger && 'mouse' === e.pointerType ) {
			fetchView( trigger.getAttribute( 'data-shelfgrid-qv' ), trigger.getAttribute( 'data-shelfgrid-qv-template' ) )[ 'catch' ]( function () {} );
		}
	} );
}( window.jQuery ) );
