/**
 * Vertical Menu block (WoodMart "Browse Categories").
 *
 * Desktop: the list opens on hover / click of the title bar (or is always shown), and hovering
 * or focusing an item with a mega panel or children opens it beside the list. Panels load on
 * first open through window.shelfgridMegaMenu.loadPanel (includes/mega-menu/assets/js/panel-loader.js).
 * Below 1024px everything is tap to toggle. Menus added later (editor re-renders) are bound by
 * the MutationObserver at the bottom.
 */
( function () {
	'use strict';

	function bind( nav ) {
		var mode = nav.getAttribute( 'data-mode' ) || 'hover';
		var opener = nav.querySelector( '.shelfgrid-vmenu__opener' );
		var desktop = window.matchMedia( '(min-width: 1024px)' );
		var items = Array.prototype.filter.call( nav.querySelectorAll( '.shelfgrid-vmenu__list > li' ), function () {
			return true;
		} );
		var current = null;
		var timer = 0;
		var inEditor = !! nav.closest( '.editor-styles-wrapper' );

		// Panels and the drop-down list hang over the sections that follow; lift the host
		// container above them (containers isolate their stacking).
		var host = nav.closest( 'header' );
		if ( ! host || 'contents' === getComputedStyle( host ).display ) {
			host = nav.closest( '.shelfgrid-econ--parent' );
		}
		if ( host && ! host.classList.contains( 'shelfgrid-vmenu-host' ) ) {
			host.classList.add( 'shelfgrid-vmenu-host' );
			if ( 'static' === getComputedStyle( host ).position ) {
				host.style.position = 'relative';
			}
		}

		function isAlways() {
			return 'always' === mode && desktop.matches;
		}

		function opens( li ) {
			return !! li && ( li.classList.contains( 'has-panel' ) || li.classList.contains( 'has-children' ) );
		}

		function linkOf( li ) {
			return li.querySelector( ':scope > .shelfgrid-vmenu__link' );
		}

		function panelOf( li ) {
			return li.querySelector( ':scope > .shelfgrid-vmenu__panel' );
		}

		// Keep a wide panel inside the viewport (16px margin).
		function fit( panel ) {
			panel.style.removeProperty( '--shelfgrid-vmenu-panel-max' );
			if ( ! desktop.matches ) {
				return;
			}
			var room = window.innerWidth - nav.getBoundingClientRect().right - 16;
			if ( room > 0 && panel.offsetWidth > room ) {
				panel.style.setProperty( '--shelfgrid-vmenu-panel-max', room + 'px' );
			}
		}

		function setOpen( open ) {
			if ( isAlways() ) {
				open = true;
			}
			nav.classList.toggle( 'is-open', open );
			opener.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			if ( ! open && current ) {
				closeItem( current );
			}
		}

		function closeItem( li ) {
			li.classList.remove( 'is-open' );
			linkOf( li ).setAttribute( 'aria-expanded', 'false' );
			if ( current === li ) {
				current = null;
			}
		}

		function openItem( li ) {
			if ( current === li ) {
				return;
			}
			if ( current ) {
				closeItem( current );
			}
			if ( ! opens( li ) ) {
				return;
			}
			current = li;
			li.classList.add( 'is-open' );
			linkOf( li ).setAttribute( 'aria-expanded', 'true' );

			var panel = panelOf( li );
			if ( panel ) {
				if ( window.shelfgridMegaMenu && 'function' === typeof window.shelfgridMegaMenu.loadPanel ) {
					window.shelfgridMegaMenu.loadPanel( panel );
				}
				fit( panel );
			}
		}

		function later( fn, ms ) {
			clearTimeout( timer );
			timer = setTimeout( fn, ms );
		}

		/* Mouse (desktop). Touch pointers are handled by the click handler below. */
		nav.addEventListener( 'pointerenter', function ( e ) {
			if ( 'mouse' !== e.pointerType || ! desktop.matches ) {
				return;
			}
			clearTimeout( timer );
			if ( 'hover' === mode ) {
				setOpen( true );
			}
		} );
		nav.addEventListener( 'pointerleave', function ( e ) {
			if ( 'mouse' !== e.pointerType || ! desktop.matches ) {
				return;
			}
			later( function () {
				if ( current ) {
					closeItem( current );
				}
				if ( 'hover' === mode ) {
					setOpen( false );
				}
			}, 150 );
		} );
		items.forEach( function ( li ) {
			li.addEventListener( 'pointerenter', function ( e ) {
				if ( 'mouse' !== e.pointerType || ! desktop.matches ) {
					return;
				}
				// Switch at once from a closed state; a short pause when another item is open
				// lets the pointer cross a neighbour on its way into the open panel.
				later( function () {
					openItem( li );
				}, current && current !== li ? 90 : 0 );
			} );
		} );
		nav.addEventListener( 'pointerover', function ( e ) {
			// Pointer back over the open item or its panel: cancel a pending switch.
			if ( current && current.contains( e.target ) && 'mouse' === e.pointerType ) {
				clearTimeout( timer );
			}
		} );

		/* Title bar. */
		opener.addEventListener( 'click', function ( e ) {
			// Always-open lists have nothing to toggle; in hover mode the mouse already opened it
			// (keyboard and touch still toggle).
			if ( isAlways() || ( 'hover' === mode && desktop.matches && 'mouse' === e.pointerType && ! inEditor ) ) {
				return;
			}
			setOpen( ! nav.classList.contains( 'is-open' ) );
		} );

		/* Keyboard: focusing an item opens it; Escape closes. */
		nav.addEventListener( 'focusin', function ( e ) {
			if ( ! desktop.matches ) {
				return;
			}
			var li = e.target.closest( '.shelfgrid-vmenu__list > li' );
			if ( li && items.indexOf( li ) > -1 && e.target === linkOf( li ) ) {
				setOpen( true );
				openItem( li );
			}
		} );
		nav.addEventListener( 'focusout', function ( e ) {
			if ( desktop.matches && ! nav.contains( e.relatedTarget ) ) {
				later( function () {
					if ( current ) {
						closeItem( current );
					}
					if ( 'always' !== mode ) {
						setOpen( false );
					}
				}, 0 );
			}
		} );
		nav.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' !== e.key ) {
				return;
			}
			if ( current ) {
				var li = current;
				closeItem( li );
				linkOf( li ).focus();
			} else if ( ! isAlways() && nav.classList.contains( 'is-open' ) ) {
				setOpen( false );
				opener.focus();
			}
		} );

		/* Taps (touch on desktop, any pointer below 1024px): first tap opens, a second tap on an
		   item that links somewhere real follows the link. */
		nav.addEventListener( 'click', function ( e ) {
			var link = e.target.closest( '.shelfgrid-vmenu__link' );
			if ( ! link || ! nav.contains( link ) ) {
				return;
			}
			var li = link.parentNode;
			var touch = ! desktop.matches || ( e.pointerType && 'mouse' !== e.pointerType ) || ! window.matchMedia( '(hover: hover)' ).matches;
			if ( ! touch || ! opens( li ) ) {
				return;
			}
			var href = link.getAttribute( 'href' ) || '';
			var isOpen = li.classList.contains( 'is-open' );
			if ( ! isOpen ) {
				e.preventDefault();
				if ( items.indexOf( li ) > -1 ) {
					openItem( li );
				} else {
					li.classList.add( 'is-open' ); // nested sub-menu in the accordion
					link.setAttribute( 'aria-expanded', 'true' );
				}
			} else if ( '' === href || '#' === href ) {
				e.preventDefault();
				if ( items.indexOf( li ) > -1 ) {
					closeItem( li );
				} else {
					li.classList.remove( 'is-open' );
					link.setAttribute( 'aria-expanded', 'false' );
				}
			}
		} );

		document.addEventListener( 'pointerdown', function ( e ) {
			if ( nav.contains( e.target ) ) {
				return;
			}
			if ( current ) {
				closeItem( current );
			}
			if ( 'click' === mode || ( 'hover' === mode && 'mouse' !== e.pointerType ) ) {
				setOpen( false );
			}
		} );

		window.addEventListener( 'resize', function () {
			if ( current && panelOf( current ) ) {
				fit( panelOf( current ) );
			}
		} );

		function reset() {
			if ( current ) {
				closeItem( current );
			}
			setOpen( isAlways() );
		}
		if ( desktop.addEventListener ) {
			desktop.addEventListener( 'change', reset );
		}
		reset();
	}

	function init( root ) {
		var list = ( root && root.querySelectorAll ? root : document ).querySelectorAll( '[data-shelfgrid-vmenu]' );
		Array.prototype.forEach.call( list, function ( nav ) {
			if ( ! nav.hasAttribute( 'data-shelfgrid-ready' ) ) {
				nav.setAttribute( 'data-shelfgrid-ready', '' );
				bind( nav );
			}
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			init();
		} );
	} else {
		init();
	}

	if ( window.MutationObserver ) {
		new MutationObserver( function ( mutations ) {
			mutations.forEach( function ( m ) {
				Array.prototype.forEach.call( m.addedNodes, function ( node ) {
					if ( 1 === node.nodeType ) {
						init( node.parentNode || node );
					}
				} );
			} );
		} ).observe( document.documentElement, { childList: true, subtree: true } );
	}
}() );
