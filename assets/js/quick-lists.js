/**
 * Quick lists: the Wishlist (class-quick-wishlist.php) and Compare (class-quick-compare.php)
 * side panels. One script, one config per list in window.shelfgridQuickLists:
 *   { root, key, event, toggles, counts, openers, ajax, addToCart, loading, error }
 *
 * - The list is localStorage[key], the same list the cards' toggles keep (card-kit.js). Every
 *   counts element follows it, also across tabs.
 * - Opens when a toggle adds a product (not over a quick view popup), and from the openers;
 *   closes on the overlay, Close and Escape. Each open loads fresh content from ajax.
 * - In the panel: [data-qlist-remove="id"] drops a product, [data-qlist-add="id"] adds it to the
 *   cart with WooCommerce's ?wc-ajax=add_to_cart (then the panel closes and added_to_cart opens
 *   the Quick Cart), [data-qlist-add-all] adds every product that can go straight in,
 *   [data-qlist-clear] empties the list.
 * - The page's Mini block ([data-shelfgrid-panel]) names a class for the panel root, so its
 *   Panel style controls (written as "{{WRAPPER}}-panel …") reach the panel.
 */
( function ( $ ) {
	var lists = window.shelfgridQuickLists || {};
	var stack = [];

	function setup( cfg ) {
		var root = document.querySelector( cfg.root );
		if ( ! root ) {
			return;
		}
		var panel = root.querySelector( '.shelfgrid-qcart__panel' );
		var body = root.querySelector( '[data-qlist-content]' );
		var opener = null;
		var closeTimer = 0;
		var request = 0;

		/* ---- The list ---------------------------------------------------- */

		function load() {
			try {
				var ids = JSON.parse( window.localStorage.getItem( cfg.key ) || '[]' );
				return Array.isArray( ids ) ? ids.map( String ) : [];
			} catch ( e ) {
				return [];
			}
		}

		function save( ids ) {
			try {
				window.localStorage.setItem( cfg.key, JSON.stringify( ids ) );
			} catch ( e ) {}
		}

		function paintCounts( ids ) {
			Array.prototype.forEach.call( document.querySelectorAll( cfg.counts ), function ( el ) {
				el.textContent = ids.length;
				el.setAttribute( 'data-count', ids.length );
			} );
		}

		// Toggles for the same product (card-kit.js paints them on its own clicks).
		function paintToggles( ids ) {
			Array.prototype.forEach.call( document.querySelectorAll( cfg.toggles ), function ( btn ) {
				var on = ids.indexOf( btn.getAttribute( 'data-product-id' ) ) > -1;
				btn.classList.toggle( 'is-active', on );
				btn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			} );
		}

		function setList( ids, changed ) {
			save( ids );
			paintCounts( ids );
			paintToggles( ids );
			document.dispatchEvent( new CustomEvent( cfg.event, { detail: { id: changed || '', active: false, ids: ids, source: 'quick-list' } } ) );
		}

		paintCounts( load() );

		document.addEventListener( cfg.event, function ( e ) {
			var d = e.detail || {};
			paintCounts( d.ids || load() );
			if ( 'quick-list' === d.source ) {
				return;
			}
			if ( ! root.hidden ) {
				refresh();
			} else if ( d.active && ! document.querySelector( 'dialog[open]' ) ) {
				open();
			}
		} );

		window.addEventListener( 'storage', function ( e ) {
			if ( cfg.key === e.key ) {
				var ids = load();
				paintCounts( ids );
				paintToggles( ids );
				if ( ! root.hidden ) {
					refresh();
				}
			}
		} );

		// Panel style controls of the page's Mini block (first one, normally the header's).
		var skin = document.querySelector( '[data-shelfgrid-panel="' + cfg.type + '"][data-shelfgrid-panel-class]' );
		if ( skin ) {
			root.classList.add( skin.getAttribute( 'data-shelfgrid-panel-class' ) );
		}

		/* ---- Panel ------------------------------------------------------- */

		function post( data ) {
			var form = new FormData();
			Object.keys( data ).forEach( function ( k ) {
				form.append( k, data[ k ] );
			} );
			// The Mini block's table layout (Mini Compare → Compare Table → Fields).
			var fields = skin && skin.getAttribute( 'data-shelfgrid-list-fields' );
			if ( fields ) {
				form.append( 'fields', fields );
			}
			return fetch( cfg.ajax, { method: 'POST', body: form, credentials: 'same-origin' } ).then( function ( r ) {
				return r.json();
			} );
		}

		function show( data ) {
			body.innerHTML = data.html;
			// Products that no longer exist leave the list.
			var ids = load();
			var kept = ids.filter( function ( id ) {
				return data.ids.indexOf( id ) > -1;
			} );
			if ( kept.length !== ids.length ) {
				setList( kept );
			}
		}

		function refresh() {
			var mine = ++request;
			if ( ! body.firstElementChild ) {
				body.innerHTML = '<p class="shelfgrid-qlist__loading">' + cfg.loading + '</p>';
			}
			body.classList.add( 'is-busy' );
			post( { ids: load().join( ',' ), do: 'list' } )
				.then( function ( json ) {
					if ( mine === request && json && json.success ) {
						show( json.data );
					}
				} )
				.catch( function () {} )
				.then( function () {
					if ( mine === request ) {
						body.classList.remove( 'is-busy' );
					}
				} );
		}

		function open() {
			// One panel at a time.
			stack.forEach( function ( other ) {
				if ( other !== api ) {
					other.close( true );
				}
			} );
			clearTimeout( closeTimer );
			opener = document.activeElement;
			refresh();
			root.hidden = false;
			document.documentElement.classList.add( 'shelfgrid-qcart-lock' );
			requestAnimationFrame( function () {
				requestAnimationFrame( function () {
					root.classList.add( 'is-open' );
					panel.focus( { preventScroll: true } );
				} );
			} );
		}

		function close( keepFocus ) {
			if ( root.hidden ) {
				return;
			}
			root.classList.remove( 'is-open' );
			document.documentElement.classList.remove( 'shelfgrid-qcart-lock' );
			closeTimer = setTimeout( function () {
				root.hidden = true;
			}, 500 );
			if ( ! keepFocus && opener && opener.focus ) {
				opener.focus( { preventScroll: true } );
			}
		}

		var api = { close: close };
		stack.push( api );

		document.addEventListener( 'click', function ( e ) {
			if ( e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
				return;
			}
			if ( e.target.closest( cfg.openers ) ) {
				e.preventDefault();
				open();
			}
		} );

		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! root.hidden ) {
				close();
			}
		} );

		/* ---- Remove, add to cart, add all, clear -------------------------- */

		function applyFragments( fragments ) {
			$.each( fragments || {}, function ( selector, html ) {
				$( selector ).replaceWith( html );
			} );
			$( document.body ).trigger( 'wc_fragments_refreshed' );
		}

		// Into the cart: this panel steps aside and the Quick Cart takes over.
		function added( fragments, hash, button ) {
			applyFragments( fragments );
			close( true );
			$( document.body ).trigger( 'added_to_cart', [ fragments, hash, button ? $( button ) : $() ] );
		}

		function busyPart( btn ) {
			return btn.closest( '[data-qlist-item]' ) || btn;
		}

		function addOne( btn ) {
			var part = busyPart( btn );
			part.classList.add( 'is-busy' );
			var form = new FormData();
			form.append( 'product_id', btn.getAttribute( 'data-qlist-add' ) );
			form.append( 'quantity', 1 );
			fetch( cfg.addToCart, { method: 'POST', body: form, credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( json ) {
					part.classList.remove( 'is-busy' );
					if ( ! json || json.error ) {
						if ( json && json.product_url ) {
							window.location = json.product_url;
						}
						return;
					}
					added( json.fragments, json.cart_hash, btn );
				} )
				.catch( function () {
					part.classList.remove( 'is-busy' );
					window.alert( cfg.error );
				} );
		}

		function addAll( btn ) {
			body.classList.add( 'is-busy' );
			post( { ids: load().join( ',' ), do: 'add_all' } )
				.then( function ( json ) {
					body.classList.remove( 'is-busy' );
					if ( json && json.success ) {
						show( json.data );
						if ( json.data.added ) {
							added( json.data.fragments, json.data.cart_hash, btn );
						}
					}
				} )
				.catch( function () {
					body.classList.remove( 'is-busy' );
					window.alert( cfg.error );
				} );
		}

		root.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-qlist-close]' ) ) {
				close();
				return;
			}
			var remove = e.target.closest( '[data-qlist-remove]' );
			if ( remove ) {
				var id = remove.getAttribute( 'data-qlist-remove' );
				setList( load().filter( function ( x ) {
					return x !== id;
				} ), id );
				busyPart( remove ).classList.add( 'is-busy' );
				refresh();
				return;
			}
			var add = e.target.closest( 'button[data-qlist-add]' );
			if ( add ) {
				addOne( add );
				return;
			}
			var all = e.target.closest( '[data-qlist-add-all]' );
			if ( all ) {
				addAll( all );
				return;
			}
			if ( e.target.closest( '[data-qlist-clear]' ) ) {
				setList( [] );
				refresh();
			}
		} );
	}

	Object.keys( lists ).forEach( function ( type ) {
		lists[ type ].type = type;
		setup( lists[ type ] );
	} );
}( jQuery ) );
