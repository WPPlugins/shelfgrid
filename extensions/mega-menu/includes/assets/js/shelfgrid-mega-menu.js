/**
 * ShelfGrid Mega Menu, front end.
 *
 * Desktop (1024px and up): hovering a trigger opens its panel at once, moving to another trigger
 * slides the new panel in from that side while one backdrop changes height to fit it, and the
 * menu closes when the pointer leaves it. Keyboard: focus opens, Escape closes, the left and
 * right arrows move between panels. Below 1024px the chevron opens the panel as an accordion.
 *
 * The panel's page is requested the first time it opens, and the stylesheets and scripts it
 * needs are added then. Nothing loads for panels nobody opens. No dependencies.
 */
( function () {
	'use strict';

	var config = window.shelfgridMegaMenu || {};
	var CLOSE_GRACE = 100;
	var desktop = window.matchMedia( '(min-width: 1024px)' );
	var reducedMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	var requests = {};

	/* ---------- Assets ---------- */

	function bare( url ) {
		var parsed = new URL( url, window.location.href );
		return parsed.origin + parsed.pathname;
	}

	function isLoaded( selector, attr, url ) {
		var wanted = bare( url );

		return Array.prototype.some.call( document.querySelectorAll( selector ), function ( el ) {
			return el[ attr ] && bare( el[ attr ] ) === wanted;
		} );
	}

	function addStyle( style ) {
		if ( isLoaded( 'link[rel="stylesheet"]', 'href', style.src ) ) {
			return Promise.resolve();
		}

		return new Promise( function ( resolve ) {
			var link = document.createElement( 'link' );

			link.rel = 'stylesheet';
			link.href = style.src;
			link.media = style.media || 'all';
			link.onload = resolve;
			link.onerror = resolve;
			document.head.appendChild( link );
		} );
	}

	function addScript( script ) {
		if ( isLoaded( 'script[src]', 'src', script.src ) ) {
			return Promise.resolve();
		}

		return new Promise( function ( resolve ) {
			var el = document.createElement( 'script' );

			el.src = script.src;
			el.async = false;
			el.onload = resolve;
			el.onerror = resolve;
			document.body.appendChild( el );
		} );
	}

	function loadAssets( data ) {
		var styles = Promise.all( ( data.styles || [] ).map( addStyle ) );

		return styles.then( function () {
			return ( data.scripts || [] ).reduce( function ( chain, script ) {
				return chain.then( function () {
					return addScript( script );
				} );
			}, Promise.resolve() );
		} );
	}

	/**
	 * Scripts inside injected HTML do not run by themselves. Re-create them so page-builder
	 * widgets initialise. Scripts the page already loaded are dropped instead of run twice.
	 */
	function activateScripts( container ) {
		Array.prototype.forEach.call( container.querySelectorAll( 'script' ), function ( old ) {
			var fresh = document.createElement( 'script' );

			Array.prototype.forEach.call( old.attributes, function ( attr ) {
				fresh.setAttribute( attr.name, attr.value );
			} );
			fresh.textContent = old.textContent;

			if ( old.src && isLoaded( 'script[src]', 'src', old.src ) ) {
				old.parentNode.removeChild( old );
				return;
			}

			old.parentNode.replaceChild( fresh, old );
		} );
	}

	/* ---------- Panel content ---------- */

	/**
	 * Panel data comes from the REST route. If that request fails for any reason (REST API
	 * disabled by a plugin, blocked by a firewall, a 403/404, or an HTML error page instead of
	 * JSON), the same data is fetched through admin-ajax instead, and once that has happened the
	 * page keeps using admin-ajax for every later panel.
	 */
	var useAjax = ! config.restUrl;

	function getJson( url ) {
		return fetch( url, { credentials: 'same-origin' } ).then( function ( response ) {
			if ( ! response.ok ) {
				throw new Error( 'HTTP ' + response.status );
			}

			return response.json();
		} );
	}

	function viaAjax( id ) {
		return getJson( config.ajaxUrl + '&id=' + encodeURIComponent( id ) ).then( function ( body ) {
			// wp_send_json_success() wraps the data.
			if ( ! body || false === body.success || ! body.data ) {
				throw new Error( 'ajax error' );
			}

			return body.data;
		} );
	}

	function fetchPanel( id ) {
		if ( ! requests[ id ] ) {
			var request;

			if ( useAjax || ! config.ajaxUrl ) {
				request = useAjax ? viaAjax( id ) : getJson( config.restUrl + id );
			} else {
				request = getJson( config.restUrl + id ).catch( function () {
					useAjax = true;
					return viaAjax( id );
				} );
			}

			requests[ id ] = request.catch( function ( error ) {
				// Forget failures so the next open retries.
				delete requests[ id ];
				throw error;
			} );
		}

		return requests[ id ];
	}

	function setStatus( panel, text ) {
		var p = document.createElement( 'p' );

		p.className = 'shelfgrid-mm__status';
		p.textContent = text || '';
		panel.textContent = '';
		panel.appendChild( p );
	}

	function loadPanel( panel ) {
		var state = panel.getAttribute( 'data-state' );

		if ( 'loading' === state || 'ready' === state ) {
			return;
		}

		var i18n = config.i18n || {};

		panel.setAttribute( 'data-state', 'loading' );
		panel.setAttribute( 'aria-busy', 'true' );
		setStatus( panel, i18n.loading );

		fetchPanel( panel.getAttribute( 'data-shelfgrid-mm-page' ) )
			.then( function ( data ) {
				return loadAssets( data ).then( function () {
					panel.innerHTML = data.html;
					activateScripts( panel );
					panel.setAttribute( 'data-state', 'ready' );
					panel.dispatchEvent( new CustomEvent( 'shelfgrid-mm:loaded', { bubbles: true } ) );
				} );
			} )
			.catch( function () {
				panel.setAttribute( 'data-state', 'error' );
				setStatus( panel, i18n.error );
			} )
			.then( function () {
				panel.setAttribute( 'aria-busy', 'false' );
				panel.dispatchEvent( new CustomEvent( 'shelfgrid-mm:resize', { bubbles: true } ) );
			} );
	}

	/* ---------- Placement ---------- */

	/**
	 * Horizontal box of an item's panel, in viewport pixels. A panel with no width set (or one
	 * wider than the page) spans the page edge to edge; otherwise it is that wide and either
	 * centred on the page or starts under the item, kept inside the page.
	 */
	function boxFor( item ) {
		var page = document.documentElement.clientWidth;
		var panel = item && item.querySelector( ':scope > .shelfgrid-mm__panel' );
		var width = panel ? parseInt( panel.getAttribute( 'data-shelfgrid-mm-width' ), 10 ) || 0 : 0;

		if ( ! width || width >= page ) {
			return { x: 0, width: page };
		}

		var x = 'item' === panel.getAttribute( 'data-shelfgrid-mm-align' ) ? item.getBoundingClientRect().left : ( page - width ) / 2;

		return { x: Math.max( 0, Math.min( x, page - width ) ), width: width };
	}

	/**
	 * Places an absolutely positioned element along the bottom of the header at the given
	 * horizontal box (default: the full page), whatever the theme does with positioning. A panel
	 * taller than the room left below the header scrolls. The element must be displayed, so it
	 * has an offset parent.
	 */
	function pin( el, anchor, box ) {
		var parent = el.offsetParent;

		if ( ! parent ) {
			return;
		}

		var from = parent.getBoundingClientRect();
		var bottom = anchor.getBoundingClientRect().bottom;

		box = box || { x: 0, width: document.documentElement.clientWidth };
		el.style.left = box.x - from.left - parent.clientLeft + 'px';
		el.style.top = bottom - from.top - parent.clientTop + 'px';
		el.style.width = box.width + 'px';
		el.style.setProperty( '--shelfgrid-mm-room', Math.max( 200, window.innerHeight - Math.max( 0, bottom ) ) + 'px' );
	}

	function unpin( el ) {
		el.style.left = '';
		el.style.top = '';
		el.style.width = '';
		el.style.removeProperty( '--shelfgrid-mm-room' );
	}

	/* ---------- One menu ---------- */

	/**
	 * The element panels hang from and span: the nearest <header>, unless it is display: contents
	 * (the theme builder makes it so when a sticky container is its direct child, so the container
	 * can stick to the page); then the outermost container around the menu, else the menu's parent.
	 * A display: contents element has no box to measure.
	 */
	function anchorFor( nav ) {
		var header = nav.closest( 'header' );

		if ( header && 'contents' !== getComputedStyle( header ).display ) {
			return header;
		}

		return nav.closest( '.shelfgrid-econ--parent' ) || nav.parentNode;
	}

	function Menu( nav ) {
		var items = Array.prototype.filter.call( nav.children, function ( li ) {
			return li.classList.contains( 'shelfgrid-mm' );
		} );
		var anchor = anchorFor( nav );
		var backdrop = document.createElement( 'li' );

		// Containers between the menu and the header often isolate their stacking (isolation:
		// isolate, transforms), which traps the panel's z-index under the content that follows the
		// header. Lifting the anchor itself above the page keeps the panel on top.
		anchor.classList.add( 'shelfgrid-mm-host' );
		// Panels slide sideways by --shelfgrid-mm-travel while switching; a full-width panel then
		// pokes past the viewport edge and flashes a horizontal scrollbar. overflow-x: clip on
		// <html> (not hidden: hidden would make the page a scroll container and break sticky).
		document.documentElement.classList.add( 'shelfgrid-mm-page' );
		if ( 'static' === getComputedStyle( anchor ).position ) {
			anchor.style.position = 'relative';
		}
		var current = null; // Item whose trigger is expanded.
		var shown = null; // Item whose panel is on screen (desktop).
		var how = null; // What opened it: pointer, focus or click.
		var silent = false; // Moving focus ourselves, so the focus handler stays out of it.
		var stateTimer = 0;
		var closeTimer = 0;
		var leaveTimers = new Map();
		var resizer = 'ResizeObserver' in window ? new ResizeObserver( function () {
			measure();
		} ) : null;

		backdrop.className = 'shelfgrid-mm__backdrop';
		backdrop.setAttribute( 'aria-hidden', 'true' );
		backdrop.setAttribute( 'role', 'presentation' );
		backdrop.hidden = true;
		nav.appendChild( backdrop );

		function panelOf( item ) {
			return item.querySelector( ':scope > .shelfgrid-mm__panel' );
		}

		function toggleOf( item ) {
			return item.querySelector( '.shelfgrid-mm__toggle' );
		}

		function quiet() {
			if ( reducedMotion.matches ) {
				return 0;
			}

			var value = getComputedStyle( nav ).getPropertyValue( '--shelfgrid-mm-quiet' ).trim();
			var number = parseFloat( value );

			if ( isNaN( number ) ) {
				return 150;
			}

			return 'ms' === value.slice( -2 ) ? number : number * 1000;
		}

		function measure() {
			if ( ! shown ) {
				return;
			}

			nav.style.setProperty( '--shelfgrid-mm-height', panelOf( shown ).offsetHeight + 'px' );
		}

		function place( item ) {
			var trigger = item.querySelector( '.shelfgrid-mm__trigger' );
			var gap = anchor.getBoundingClientRect().bottom - trigger.getBoundingClientRect().bottom;

			item.style.setProperty( '--shelfgrid-mm-bridge', Math.max( 0, gap ) + 'px' );
			pin( panelOf( item ), anchor, boxFor( item ) );
		}

		function leave( item ) {
			var panel = panelOf( item );

			clearTimeout( leaveTimers.get( item ) );
			panel.setAttribute( 'data-panel', 'leave' );
			panel.setAttribute( 'inert', '' );

			if ( resizer ) {
				resizer.unobserve( panel );
			}

			leaveTimers.set( item, setTimeout( function () {
				leaveTimers.delete( item );
				panel.hidden = true;
				panel.removeAttribute( 'data-panel' );
				panel.removeAttribute( 'inert' );
			}, quiet() ) );
		}

		function enter( item ) {
			var panel = panelOf( item );

			clearTimeout( leaveTimers.get( item ) );
			leaveTimers.delete( item );
			panel.removeAttribute( 'inert' );

			if ( panel.hidden ) {
				panel.setAttribute( 'data-panel', 'enter' );
				panel.hidden = false;
				place( item );
				void panel.offsetWidth;
			} else {
				// It was still sliding out: turn it round.
				panel.setAttribute( 'data-panel', 'shown' );
				place( item );
			}

			if ( resizer ) {
				resizer.observe( panel );
			}

			return panel;
		}

		/** Desktop: swaps the panel on screen, animating the backdrop between them. */
		function show( next ) {
			var prev = shown;

			if ( prev === next ) {
				return;
			}

			shown = next;
			clearTimeout( stateTimer );

			if ( prev ) {
				leave( prev );
			}

			if ( ! next ) {
				nav.setAttribute( 'data-shelfgrid-mm-state', 'closing' );
				stateTimer = setTimeout( function () {
					if ( ! shown ) {
						backdrop.hidden = true;
						nav.removeAttribute( 'data-shelfgrid-mm-state' );
					}
				}, quiet() );
				return;
			}

			var dir = prev ? ( items.indexOf( next ) > items.indexOf( prev ) ? 1 : -1 ) : 0;

			nav.style.setProperty( '--shelfgrid-mm-dir', String( dir ) );
			nav.style.setProperty( '--shelfgrid-mm-rise', prev ? '0' : '1' );

			if ( prev ) {
				nav.removeAttribute( 'data-shelfgrid-mm-snap' );
			} else {
				nav.setAttribute( 'data-shelfgrid-mm-snap', '' );
			}

			var panel = enter( next );

			// From closed, the backdrop takes the panel's height before it appears; between panels it animates to it.
			if ( ! prev ) {
				measure();
			}

			// The backdrop takes the panel's box too, so it morphs between a narrow and a wide panel.
			if ( backdrop.hidden ) {
				backdrop.hidden = false;
				pin( backdrop, anchor, boxFor( next ) );
				void backdrop.offsetWidth;
			} else {
				pin( backdrop, anchor, boxFor( next ) );
			}

			if ( prev ) {
				measure();
			}

			if ( 'enter' === panel.getAttribute( 'data-panel' ) ) {
				panel.setAttribute( 'data-panel', 'shown' );
			}

			nav.setAttribute( 'data-shelfgrid-mm-state', 'open' );

			// Once open, let later height changes animate, such as the content arriving after "Loading…".
			if ( ! prev ) {
				requestAnimationFrame( function () {
					if ( shown === next ) {
						nav.removeAttribute( 'data-shelfgrid-mm-snap' );
					}
				} );
			}
		}

		/** Small screens: the panel opens in the flow of the menu, no animation. */
		function showInline( next ) {
			items.forEach( function ( item ) {
				var panel = panelOf( item );

				panel.hidden = item !== next;
				panel.removeAttribute( 'data-panel' );
				unpin( panel );
			} );
		}

		function setCurrent( next ) {
			clearTimeout( closeTimer );

			if ( current === next ) {
				return;
			}

			current = next;

			items.forEach( function ( item ) {
				item.classList.toggle( 'is-open', item === next );
				toggleOf( item ).setAttribute( 'aria-expanded', item === next ? 'true' : 'false' );
			} );

			if ( desktop.matches ) {
				show( next );
			} else {
				showInline( next );
			}

			if ( next ) {
				loadPanel( panelOf( next ) );
			}
		}

		function close( restoreFocus ) {
			clearTimeout( closeTimer );

			if ( current && restoreFocus ) {
				silent = true;
				toggleOf( current ).focus();
				silent = false;
			}

			setCurrent( null );
		}

		/** Drops all desktop state at once, used when the breakpoint changes. */
		function reset() {
			clearTimeout( stateTimer );
			clearTimeout( closeTimer );
			leaveTimers.forEach( clearTimeout );
			leaveTimers.clear();
			current = null;
			shown = null;
			backdrop.hidden = true;
			nav.removeAttribute( 'data-shelfgrid-mm-state' );
			nav.removeAttribute( 'data-shelfgrid-mm-snap' );
			items.forEach( function ( item ) {
				var panel = panelOf( item );

				item.classList.remove( 'is-open' );
				toggleOf( item ).setAttribute( 'aria-expanded', 'false' );
				panel.hidden = true;
				panel.removeAttribute( 'data-panel' );
				panel.removeAttribute( 'inert' );
				unpin( panel );
			} );
		}

		items.forEach( function ( item ) {
			var trigger = item.querySelector( '.shelfgrid-mm__trigger' );
			var toggle = toggleOf( item );

			trigger.addEventListener( 'pointerenter', function ( event ) {
				if ( 'mouse' !== event.pointerType || ! desktop.matches ) {
					return;
				}

				how = 'pointer';
				setCurrent( item );
			} );

			trigger.addEventListener( 'focusin', function () {
				if ( silent || ! desktop.matches ) {
					return;
				}

				how = 'focus';
				setCurrent( item );
			} );

			toggle.addEventListener( 'click', function () {
				if ( current === item && ( 'click' === how || ! desktop.matches ) ) {
					close( false );
					return;
				}

				how = 'click';
				setCurrent( item );
			} );

			panelOf( item ).addEventListener( 'shelfgrid-mm:resize', measure );
		} );

		// A top-level item without a panel closes the open one, so it never sits over that item's own dropdown.
		Array.prototype.forEach.call( nav.children, function ( li ) {
			if ( li.classList.contains( 'shelfgrid-mm' ) || li === backdrop ) {
				return;
			}

			li.addEventListener( 'pointerenter', function ( event ) {
				if ( 'mouse' === event.pointerType && desktop.matches && current ) {
					close( false );
				}
			} );
		} );

		nav.addEventListener( 'pointerenter', function () {
			clearTimeout( closeTimer );
		} );

		nav.addEventListener( 'pointerleave', function ( event ) {
			if ( 'mouse' !== event.pointerType || ! desktop.matches || ! current ) {
				return;
			}

			clearTimeout( closeTimer );
			closeTimer = setTimeout( function () {
				close( false );
			}, CLOSE_GRACE );
		} );

		nav.addEventListener( 'focusout', function ( event ) {
			var next = event.relatedTarget;

			if ( ! current || ( next && nav.contains( next ) ) ) {
				return;
			}

			// Clicking a blank part of the panel moves focus to nothing; stay open while the pointer is still over the menu.
			if ( ! next && nav.matches( ':hover' ) ) {
				return;
			}

			close( false );
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( ! current ) {
				return;
			}

			if ( 'Escape' === event.key ) {
				event.preventDefault();
				close( nav.contains( document.activeElement ) );
				return;
			}

			if ( ! desktop.matches || ! nav.contains( document.activeElement ) ) {
				return;
			}

			if ( 'ArrowRight' === event.key || 'ArrowLeft' === event.key ) {
				var step = 'ArrowRight' === event.key ? 1 : items.length - 1;
				var next = items[ ( items.indexOf( current ) + step ) % items.length ];

				event.preventDefault();
				how = 'focus';
				setCurrent( next );
				silent = true;
				toggleOf( next ).focus();
				silent = false;
			}
		} );

		document.addEventListener( 'pointerdown', function ( event ) {
			if ( current && ! nav.contains( event.target ) ) {
				close( false );
			}
		} );

		window.addEventListener( 'resize', function () {
			if ( shown ) {
				place( shown );
				pin( backdrop, anchor, boxFor( shown ) );
				measure();
			}
		} );

		desktop.addEventListener( 'change', reset );
	}

	/**
	 * Binds every menu with panels under root (default: the document) that is not bound yet.
	 * Exposed as window.shelfgridMegaMenu.init so markup added later (the block editor canvas,
	 * AJAX) can be picked up.
	 */
	function init( root ) {
		var navs = [];

		root = root && root.querySelectorAll ? root : document;

		Array.prototype.forEach.call( root.querySelectorAll( '.shelfgrid-mm' ), function ( item ) {
			var nav = item.parentNode;

			if ( nav && ! nav.hasAttribute( 'data-shelfgrid-mm-ready' ) && -1 === navs.indexOf( nav ) ) {
				navs.push( nav );
			}
		} );

		navs.forEach( function ( nav ) {
			nav.setAttribute( 'data-shelfgrid-mm-ready', '' );
			Menu( nav );
		} );
	}

	window.shelfgridMegaMenu = config;
	config.loadPanel = loadPanel; // Vertical Menu block (vertical-menu.js) fills its panels through this.
	config.init = init;

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
