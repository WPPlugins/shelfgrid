/**
 * News Element Magazine — Grid block frontend. Plain DOM, no jQuery (2026-11-09).
 *
 * AJAX filter tabs + pagination (prev/next, load more, infinite scroll,
 * AJAX numbers, page-reload numbers) and the responsive "More" overflow for
 * the tab bar. Ported from sgb-blog-magazine's assets/js/engine.js; talks to
 * the `shelfgrid_blog_grid` action (includes/class-grid-loop.php).
 *
 * DOM contract (blocks/grid/view.php):
 *   .sgb-grid-wrap[data-opts]
 *     .sgb-grid-filter .rightpart
 *       ul.sgb-grid-tabs > li > a.sgb-grid-tab[data-term]
 *       .sgb-grid-more > a.sgb-grid-more-toggle + ul.sgb-grid-more-list
 *     .sgb-grid-items
 *     .sgb-grid-pagination[data-term][data-page][data-max]
 */
( function () {
	'use strict';

	if ( typeof window.neBmGrid === 'undefined' ) {
		return;
	}

	function isAppend( type ) {
		return type === 'load_more' || type === 'infinite';
	}

	function throttle( fn, wait ) {
		var last = 0;
		var timer = null;
		return function () {
			var remaining = wait - ( Date.now() - last );
			if ( remaining <= 0 ) {
				last = Date.now();
				fn();
			} else if ( ! timer ) {
				timer = window.setTimeout( function () {
					last = Date.now();
					timer = null;
					fn();
				}, remaining );
			}
		};
	}

	function px( v ) {
		return parseFloat( v ) || 0;
	}

	// jQuery outerWidth( true ): border box plus margins.
	function outerWidth( node ) {
		var cs = window.getComputedStyle( node );
		return node.getBoundingClientRect().width + px( cs.marginLeft ) + px( cs.marginRight );
	}

	// jQuery width(): content box.
	function innerWidth( node ) {
		var cs = window.getComputedStyle( node );
		return node.getBoundingClientRect().width - px( cs.paddingLeft ) - px( cs.paddingRight ) - px( cs.borderLeftWidth ) - px( cs.borderRightWidth );
	}

	function directLink( li ) {
		for ( var i = 0; i < li.children.length; i++ ) {
			if ( li.children[ i ].tagName === 'A' ) {
				return li.children[ i ];
			}
		}
		return null;
	}

	function moveToMore( li, moreList ) {
		li.classList.add( 'notneeded' );
		var item = document.createElement( 'li' );
		var a = directLink( li );
		if ( a ) {
			item.appendChild( a.cloneNode( true ) );
		}
		moreList.appendChild( item );
	}

	// Form encoding of nested data the way jQuery.param() does it, so PHP
	// reads $_POST['opts'] as an array: opts[key]=v, opts[list][]=v, opts[rows][0][key]=v.
	function encode( obj ) {
		var out = [];
		function add( key, v ) {
			v = v === null || v === undefined ? '' : v;
			out.push( encodeURIComponent( key ) + '=' + encodeURIComponent( v ) );
		}
		function build( prefix, v ) {
			if ( Array.isArray( v ) ) {
				v.forEach( function ( item, i ) {
					build( prefix + '[' + ( typeof item === 'object' && item !== null ? i : '' ) + ']', item );
				} );
			} else if ( v !== null && typeof v === 'object' ) {
				Object.keys( v ).forEach( function ( k ) {
					build( prefix + '[' + k + ']', v[ k ] );
				} );
			} else {
				add( prefix, v );
			}
		}
		Object.keys( obj ).forEach( function ( k ) {
			build( k, obj[ k ] );
		} );
		return out.join( '&' ).replace( /%20/g, '+' );
	}

	/* --------------------------------------------------------------------- *
	 * Tab overflow: tabs that don't fit move into the "More" dropdown.
	 * --------------------------------------------------------------------- */
	function fitTabs( bar ) {
		if ( ! bar ) {
			return;
		}
		var right = bar.querySelector( '.rightpart' );
		var list = right && right.querySelector( '.sgb-grid-tabs' );
		var more = right && right.querySelector( '.sgb-grid-more' );
		var moreList = more && more.querySelector( '.sgb-grid-more-list' );
		if ( ! list || ! more || ! moreList ) {
			return;
		}
		var items = Array.prototype.filter.call( list.children, function ( c ) {
			return c.tagName === 'LI';
		} );

		// Reset to the full state so widths measure correctly on every pass.
		items.forEach( function ( li ) {
			li.classList.remove( 'notneeded' );
		} );
		moreList.innerHTML = '';
		more.classList.remove( 'open' );
		more.classList.add( 'notneeded' );

		// Tabs as a dropdown: every tab goes into the list, the toggle names the active term.
		if ( bar.classList.contains( 'tabs-dd' ) ) {
			items.forEach( function ( li ) {
				moveToMore( li, moreList );
			} );
			var label = more.querySelector( '.sgb-grid-more-label' );
			var active = list.querySelector( 'a.sgb-grid-tab.active' );
			if ( label ) {
				label.textContent = active ? active.textContent : '';
			}
			more.classList.remove( 'notneeded' );
			return;
		}

		// Measured while "More" is hidden, as before: a hidden toggle reads 0 and the 70 px fallback applies.
		var toggle = more.querySelector( '.sgb-grid-more-toggle' );
		var toggleW = toggle ? outerWidth( toggle ) : 0;
		var reserve = ( toggleW || 70 ) + 12 + px( window.getComputedStyle( right ).columnGap );
		// A middle line (title in the tab row) grows into the free space but can shrink, so its width
		// is room the tabs may use too; without this the tabs always spill into "More". Not when the
		// tabs sit under the title (Style → Tabs position: Under the title): the line is not beside them.
		var line = 'column' === window.getComputedStyle( bar ).flexDirection ? null : bar.querySelector( '.sgb-grid-line' );
		var available = innerWidth( right ) + ( line ? Math.max( 0, outerWidth( line ) - 40 ) : 0 ) - reserve;
		var used = 0;
		var overflow = [];
		// Filter tabs → Gap between tabs is a flex gap, which outerWidth does not include.
		var gap = px( window.getComputedStyle( list ).columnGap );

		items.forEach( function ( li, i ) {
			used += outerWidth( li ) + ( i ? gap : 0 );
			if ( used > available ) {
				overflow.push( li );
			}
		} );

		if ( ! overflow.length ) {
			return;
		}

		// Never hide the active tab: swap it with the last tab that still fits.
		var activeA = list.querySelector( 'a.sgb-grid-tab.active' );
		var activeLi = activeA ? activeA.closest( 'li' ) : null;
		var idx = activeLi ? overflow.indexOf( activeLi ) : -1;
		if ( idx !== -1 ) {
			var kept = items.filter( function ( li ) {
				return overflow.indexOf( li ) === -1;
			} );
			if ( kept.length ) {
				overflow[ idx ] = kept[ kept.length - 1 ];
			}
		}

		// Keep the tabs' own order in the dropdown.
		items.forEach( function ( li ) {
			if ( overflow.indexOf( li ) !== -1 ) {
				moveToMore( li, moreList );
			}
		} );
		more.classList.remove( 'notneeded' );
	}

	/* --------------------------------------------------------------------- *
	 * One block instance.
	 * --------------------------------------------------------------------- */
	function Grid( el ) {
		if ( el.neGrid ) {
			return;
		}
		el.neGrid = true;
		var opts = {};
		try {
			opts = JSON.parse( el.getAttribute( 'data-opts' ) || '{}' ) || {};
		} catch ( err ) {
			opts = {};
		}
		var type = opts.pagi_type || 'prev_next';
		var bar = el.querySelector( '.sgb-grid-filter' );
		var grid = el.querySelector( '.sgb-grid-items' );
		var pag = el.querySelector( '.sgb-grid-pagination' );
		var busy = false;

		function activeTerm() {
			var a = bar ? bar.querySelector( 'a.sgb-grid-tab.active' ) : null;
			return a ? a.getAttribute( 'data-term' ) : null;
		}

		function state() {
			return {
				term: ( pag && pag.getAttribute( 'data-term' ) ) || activeTerm() || 'all',
				page: parseInt( pag && pag.getAttribute( 'data-page' ), 10 ) || 1,
				max: parseInt( pag && pag.getAttribute( 'data-max' ), 10 ) || 1,
			};
		}

		function nextLinks() {
			return pag ? pag.querySelectorAll( '.sgb-grid-next' ) : [];
		}

		function request( term, page, mode ) {
			if ( busy ) {
				return;
			}
			busy = true;

			if ( mode === 'append' ) {
				if ( pag ) {
					pag.classList.add( 'is-loading' );
				}
				Array.prototype.forEach.call( nextLinks(), function ( n ) {
					n.classList.add( 'xlspin' );
				} );
			} else if ( grid ) {
				grid.classList.add( 'loading' );
			}

			window.fetch( window.neBmGrid.ajaxurl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: encode( {
					action: 'shelfgrid_blog_grid',
					nonce: window.neBmGrid.nonce,
					term: term,
					page: page,
					opts: opts,
				} ),
			} )
				.then( function ( r ) {
					return r.ok ? r.json() : null;
				} )
				.then( function ( res ) {
					render( res, term, mode );
				} )
				.catch( function () {} )
				.then( function () {
					busy = false;
					if ( grid ) {
						grid.classList.remove( 'loading' );
					}
					if ( pag ) {
						pag.classList.remove( 'is-loading' );
					}
					Array.prototype.forEach.call( nextLinks(), function ( n ) {
						n.classList.remove( 'xlspin' );
					} );
					if ( type === 'infinite' ) {
						window.setTimeout( maybeLoadMore, 60 );
					}
				} );
		}

		function render( res, term, mode ) {
			if ( ! res || typeof res.items === 'undefined' || ! grid ) {
				return;
			}

			if ( mode === 'append' ) {
				grid.insertAdjacentHTML( 'beforeend', res.items );
			} else {
				grid.innerHTML = res.items;
			}

			if ( pag ) {
				pag.setAttribute( 'data-term', term );
				pag.setAttribute( 'data-page', res.page );
				pag.setAttribute( 'data-max', res.max_pages );
				pag.hidden = res.max_pages <= 1;

				if ( res.pagination ) {
					// prev/next + AJAX numbers: swap in the freshly rendered controls.
					pag.innerHTML = res.pagination;
				} else if ( isAppend( type ) ) {
					Array.prototype.forEach.call( pag.querySelectorAll( '.sgb-grid-loadmore' ), function ( b ) {
						b.classList.toggle( 'inactive', res.page >= res.max_pages );
					} );
				}
			}

			// Replacing (tab switch, prev/next, numbers) jumps back to the block top
			// when it has scrolled out of view.
			if ( mode !== 'append' ) {
				var top = el.getBoundingClientRect().top + window.scrollY - 40;
				if ( window.scrollY > top ) {
					window.scrollTo( { top: top, behavior: 'smooth' } );
				}
			}
			// Let other scripts (lazy images, sliders) pick up the new items.
			el.dispatchEvent( new CustomEvent( 'ne:grid-updated', { bubbles: true, detail: { mode: mode } } ) );
		}

		// Infinite scroll: load the next page when the pagination bar is near the viewport.
		function maybeLoadMore() {
			if ( type !== 'infinite' || busy || ! pag || pag.hidden ) {
				return;
			}
			var s = state();
			if ( s.page >= s.max || pag.getBoundingClientRect().top > window.innerHeight + 300 ) {
				return;
			}
			request( s.term, s.page + 1, 'append' );
		}

		/* Tabs (delegated so the clones inside "More" work too). */
		if ( bar ) {
			bar.addEventListener( 'click', function ( e ) {
				var tab = e.target.closest( 'a.sgb-grid-tab' );
				if ( tab && bar.contains( tab ) ) {
					e.preventDefault();
					var term = String( tab.getAttribute( 'data-term' ) );
					if ( busy || activeTerm() === term ) {
						return;
					}
					Array.prototype.forEach.call( bar.querySelectorAll( 'a.sgb-grid-tab' ), function ( a ) {
						a.classList.toggle( 'active', a.getAttribute( 'data-term' ) === term );
					} );
					Array.prototype.forEach.call( bar.querySelectorAll( '.sgb-grid-more' ), function ( m ) {
						m.classList.remove( 'open' );
					} );
					fitTabs( bar );
					request( term, 1, 'replace' );
					return;
				}
				var toggle = e.target.closest( '.sgb-grid-more-toggle' );
				if ( toggle && bar.contains( toggle ) ) {
					e.preventDefault();
					var box = toggle.closest( '.sgb-grid-more' );
					if ( box ) {
						box.classList.toggle( 'open' );
					}
				}
			} );
		}

		/* Pagination: next / load more, prev, numbers. */
		el.addEventListener( 'click', function ( e ) {
			var link = e.target.closest( '.sgb-grid-pagination a' );
			if ( ! link || ! el.contains( link ) || link.closest( '.sgb-grid-wrap' ) !== el ) {
				return;
			}
			var s;
			if ( link.classList.contains( 'sgb-grid-next' ) ) {
				e.preventDefault();
				if ( link.classList.contains( 'inactive' ) ) {
					return;
				}
				s = state();
				request( s.term, s.page + 1, isAppend( type ) ? 'append' : 'replace' );
			} else if ( link.classList.contains( 'sgb-grid-prev' ) ) {
				e.preventDefault();
				if ( link.classList.contains( 'inactive' ) ) {
					return;
				}
				s = state();
				request( s.term, Math.max( 1, s.page - 1 ), 'replace' );
			} else if ( link.classList.contains( 'page-numbers' ) && type === 'numbers' ) {
				// AJAX type reads N off the link; the page-reload type follows it.
				e.preventDefault();
				var match = new RegExp( '[?&]' + opts.param + '=(\\d+)' ).exec( link.getAttribute( 'href' ) || '' );
				request( state().term, match ? parseInt( match[ 1 ], 10 ) : 1, 'replace' );
			}
		} );

		if ( type === 'infinite' ) {
			var onScroll = throttle( maybeLoadMore, 200 );
			window.addEventListener( 'scroll', onScroll, { passive: true } );
			window.addEventListener( 'resize', onScroll );
			maybeLoadMore();
		}

		fitTabs( bar );
		var t;
		window.addEventListener( 'resize', function () {
			window.clearTimeout( t );
			t = window.setTimeout( function () {
				fitTabs( bar );
			}, 150 );
		} );
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '.sgb-grid-wrap' ), Grid );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
	// Content added after load, e.g. the next post (news-element-controls modules/next-post).
	document.addEventListener( 'ne:content', init );

	// Close an open "More" dropdown on outside click.
	document.addEventListener( 'click', function ( e ) {
		if ( ! e.target.closest || ! e.target.closest( '.sgb-grid-more' ) ) {
			Array.prototype.forEach.call( document.querySelectorAll( '.sgb-grid-more.open' ), function ( m ) {
				m.classList.remove( 'open' );
			} );
		}
	} );
} )();
