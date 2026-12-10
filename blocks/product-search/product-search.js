/**
 * Product Search (Blonwe-style header search): live results from WooCommerce's AJAX endpoint
 * ?wc-ajax=shelfgrid_product_search, fetched as you type (debounced, earlier requests aborted,
 * answers cached per text + category).
 *
 * States on .shelfgrid-ps: is-open (card + page dim), is-results (products panel), is-loading.
 * The panel only shows once there is an answer (products or "no products"). The field is an ARIA combobox: ↑ / ↓ move through
 * the product rows (aria-activedescendant), Enter opens the active row, Esc closes.
 */
( function () {
	'use strict';

	function init( root ) {
		if ( root.shelfgridPs ) {
			return;
		}
		root.shelfgridPs = true;

		var cfg;
		try {
			cfg = JSON.parse( root.getAttribute( 'data-shelfgrid-ps' ) || '{}' );
		} catch ( e ) {
			cfg = {};
		}

		var input = root.querySelector( '.shelfgrid-ps__input' );
		var panel = root.querySelector( '.shelfgrid-ps__panel' );
		var select = root.querySelector( '.shelfgrid-ps__select' );
		var catLabel = root.querySelector( '.shelfgrid-ps__cat-label' );
		if ( ! input ) {
			return;
		}

		// Category picker: the visible label follows the native select.
		if ( select && catLabel ) {
			select.addEventListener( 'change', function () {
				catLabel.textContent = select.options[ select.selectedIndex ].text.replace( /^(— )+/, '' );
				if ( input.value.trim().length >= cfg.min ) {
					search( true );
				}
			} );
		}

		if ( ! panel ) {
			return;
		}

		var list = root.querySelector( '.shelfgrid-ps__list' );
		var status = root.querySelector( '.shelfgrid-ps__status' );
		var all = root.querySelector( '.shelfgrid-ps__all' );
		var live = root.querySelector( '.shelfgrid-ps__live' );
		var uid = panel.id.replace( /-panel$/, '' );
		var cache = {};
		var timer = 0;
		var controller = null;
		var active = -1;
		var lastKey = '';

		function setOpen( open ) {
			var show = open && root.classList.contains( 'is-results' );
			root.classList.toggle( 'is-open', open );
			panel.hidden = ! show;
			input.setAttribute( 'aria-expanded', show ? 'true' : 'false' );
			if ( ! open ) {
				setActive( -1 );
			}
		}

		function options() {
			return list ? list.querySelectorAll( '.shelfgrid-ps-item' ) : [];
		}

		function setActive( i ) {
			var opts = options();
			active = opts.length ? ( ( i % opts.length ) + opts.length ) % opts.length : -1;
			if ( i < 0 ) {
				active = -1;
			}
			Array.prototype.forEach.call( opts, function ( o, n ) {
				o.classList.toggle( 'is-active', n === active );
				o.setAttribute( 'aria-selected', n === active ? 'true' : 'false' );
			} );
			if ( active > -1 ) {
				input.setAttribute( 'aria-activedescendant', opts[ active ].id );
				opts[ active ].scrollIntoView( { block: 'nearest' } );
			} else {
				input.removeAttribute( 'aria-activedescendant' );
			}
		}

		function idle() {
			if ( controller ) {
				controller.abort();
				controller = null;
			}
			lastKey = '';
			root.classList.remove( 'is-results', 'is-loading' );
			if ( list ) {
				list.innerHTML = '';
			}
			setOpen( root.contains( document.activeElement ) );
		}

		function render( data ) {
			root.classList.remove( 'is-loading' );
			root.classList.add( 'is-results' );
			list.innerHTML = data.products || '';
			Array.prototype.forEach.call( options(), function ( o, n ) {
				o.id = uid + '-opt-' + n;
			} );
			active = -1;
			input.removeAttribute( 'aria-activedescendant' );

			var total = parseInt( data.total, 10 ) || 0;
			status.textContent = total ? '' : ( cfg.noResults || '' ).replace( '%s', data.term );
			status.hidden = !! total;
			if ( all ) {
				all.hidden = ! ( total && cfg.viewAll );
				all.textContent = ( cfg.viewAll || '' ).replace( '%s', total );
				all.href = data.url || '#';
			}
			if ( live ) {
				live.textContent = total ? cfg.count.replace( '%s', total ) : status.textContent;
			}
			setOpen( true );
		}

		function search( now ) {
			clearTimeout( timer );
			var q = input.value.trim();
			if ( ! cfg.live || q.length < cfg.min ) {
				idle();
				return;
			}
			var cat = select ? select.value : '';
			var key = q.toLowerCase() + '|' + cat;
			if ( key === lastKey ) {
				setOpen( true );
				return;
			}
			if ( cache[ key ] ) {
				lastKey = key;
				render( cache[ key ] );
				return;
			}
			timer = setTimeout( function () {
				if ( controller ) {
					controller.abort();
				}
				controller = 'function' === typeof AbortController ? new AbortController() : null;
				root.classList.add( 'is-loading' );
				var params = new URLSearchParams( {
					s: q,
					cat: cat,
					n: cfg.n,
					sku: cfg.sku ? 1 : 0,
					img: cfg.img ? 1 : 0,
					price: cfg.price ? 1 : 0,
					skuline: cfg.skuline ? 1 : 0,
				} );
				var url = cfg.endpoint + ( cfg.endpoint.indexOf( '?' ) > -1 ? '&' : '?' ) + params.toString();
				fetch( url, { credentials: 'same-origin', signal: controller ? controller.signal : undefined } )
					.then( function ( r ) {
						return r.json();
					} )
					.then( function ( json ) {
						if ( ! json || ! json.success ) {
							throw new Error( 'bad response' );
						}
						cache[ key ] = json.data;
						// Ignore answers for text that has since changed.
						if ( input.value.trim().toLowerCase() + '|' + ( select ? select.value : '' ) === key ) {
							lastKey = key;
							render( json.data );
						}
					} )
					[ 'catch' ]( function ( err ) {
						if ( err && 'AbortError' === err.name ) {
							return;
						}
						root.classList.remove( 'is-loading' );
					} );
			}, now ? 0 : cfg.delay );
		}

		input.addEventListener( 'focus', function () {
			if ( input.value.trim().length >= cfg.min && cfg.live ) {
				search( true );
			} else {
				idle();
			}
			setOpen( true );
		} );
		input.addEventListener( 'input', function () {
			search( false );
		} );
		input.addEventListener( 'keydown', function ( e ) {
			var opts = options();
			if ( 'ArrowDown' === e.key || 'ArrowUp' === e.key ) {
				if ( ! opts.length ) {
					return;
				}
				e.preventDefault();
				if ( panel.hidden ) {
					setOpen( true );
				}
				setActive( -1 === active ? ( 'ArrowDown' === e.key ? 0 : opts.length - 1 ) : active + ( 'ArrowDown' === e.key ? 1 : -1 ) );
			} else if ( 'Enter' === e.key && active > -1 && opts[ active ] ) {
				e.preventDefault();
				window.location.href = opts[ active ].querySelector( 'a' ).href;
			} else if ( 'Escape' === e.key ) {
				if ( root.classList.contains( 'is-open' ) ) {
					e.preventDefault();
					setOpen( false );
				} else if ( input.value ) {
					input.value = '';
					idle();
				}
			}
		} );

		panel.addEventListener( 'mousemove', function ( e ) {
			var row = e.target.closest ? e.target.closest( '.shelfgrid-ps-item' ) : null;
			if ( row && ! row.classList.contains( 'is-active' ) ) {
				setActive( parseInt( row.getAttribute( 'data-index' ), 10 ) );
			}
		} );

		// Close when focus or a click lands outside the block.
		document.addEventListener( 'pointerdown', function ( e ) {
			if ( root.classList.contains( 'is-open' ) && ! root.contains( e.target ) ) {
				setOpen( false );
			}
		} );
		root.addEventListener( 'focusout', function ( e ) {
			if ( e.relatedTarget && ! root.contains( e.relatedTarget ) ) {
				setOpen( false );
			}
		} );
	}

	function initAll( scope ) {
		Array.prototype.forEach.call( ( scope || document ).querySelectorAll( '.shelfgrid-ps[data-shelfgrid-ps]' ), init );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			initAll();
		} );
	} else {
		initAll();
	}
}() );
