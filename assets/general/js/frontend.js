/**
 * ShelfGrid Block — shared frontend script.
 *
 * Mounts every block that needs JavaScript. Each block gets one init function
 * keyed by a selector; elements are mounted once (data-shelfgrid-gb-ready), and
 * markup added later (AJAX, popups) is picked up by a MutationObserver.
 *
 * Exposed as window.shelfgrid.init( root ) for manual re-runs.
 */
( function () {
	'use strict';

	var inits = {
		/* Marquee: Splide (loop + autoWidth) driven by the Auto Scroll extension. Options come from data-splide. */
		'.shelfgrid-marquee__splide': function ( el ) {
			if ( ! window.Splide ) {
				return;
			}
			var extensions = window.splide && window.splide.Extensions ? window.splide.Extensions : {};
			var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
			var options = reduceMotion ? { autoScroll: false } : {};
			var track = el.querySelector( '.splide__track' );
			// Current-breakpoint gap: the block prints --shelfgrid-marquee-gap per breakpoint, the same
			// values Splide gets as gap + breakpoints.
			function currentGap() {
				return parseFloat( window.getComputedStyle( el ).getPropertyValue( '--shelfgrid-marquee-gap' ) ) || 0;
			}

			function originals() {
				return el.querySelectorAll( '.splide__slide:not(.splide__slide--clone)' );
			}

			// Splide's default clone count assumes the slides already span the track. With a few
			// short items they don't, and a blank gap scrolls by. Clone whole sets on EACH side
			// until the track (plus one set of headroom) is covered. Sum the slides, not
			// list.scrollWidth: that never reports less than the track.
			//
			// Measure against the VISIBLE width (track capped at the viewport) and cap the sets:
			// where nothing constrains the track (a shrink-to-fit parent, an editor preview) its
			// width follows its content, so every new clone widened the track, which asked for
			// more clones — a runaway that froze the editor.
			var MAX_SETS = 12;
			function neededClones() {
				var slides = originals();
				var gap = currentGap();
				var setWidth = 0;
				Array.prototype.forEach.call( slides, function ( slide ) {
					setWidth += slide.getBoundingClientRect().width + gap;
				} );
				if ( ! track || ! slides.length || setWidth <= gap * slides.length ) {
					return 0; // not laid out yet (hidden, or the editor canvas still sizing).
				}
				var view = el.ownerDocument.documentElement.clientWidth || window.innerWidth || track.clientWidth;
				var width = Math.min( track.clientWidth, view );
				var sets = Math.min( MAX_SETS, Math.ceil( width / setWidth ) + 1 );
				return slides.length * sets;
			}

			options.clones = neededClones() || undefined;

			var splide = new window.Splide( el, options );
			splide.mount( reduceMotion ? {} : { AutoScroll: extensions.AutoScroll } );
			el.shelfgridSplide = splide; // lets the editor preview destroy it when the block re-renders.
			// Nav host for the Prime Slider extension's Slider Arrows / Slider Pagination blocks: they bind
			// to root.__shelfgridSplide, so bind them again now that this carousel has mounted.
			el.__shelfgridSplide = splide;
			if ( window.ShelfGridPrimeSlider ) {
				window.ShelfGridPrimeSlider.bindNav();
			}
			announce( el );

			// The first measurement can be too small: the track widens later (editor canvas,
			// sidebar toggles, viewport resize) or items grow (web fonts, images). Re-check then;
			// only ever add clones — assigning options makes Splide rebuild them.
			function refill() {
				var needed = neededClones();
				if ( needed > ( splide.options.clones || 0 ) ) {
					splide.options = { clones: needed };
				}
			}
			refill();
			if ( window.ResizeObserver ) {
				var ro = new window.ResizeObserver( refill );
				ro.observe( track );
				Array.prototype.forEach.call( originals(), function ( slide ) {
					ro.observe( slide );
				} );
				splide.on( 'destroy', function () {
					ro.disconnect();
				} );
			} else {
				window.addEventListener( 'load', refill );
				splide.on( 'resized', refill );
			}
		},

		/* Carousel: plain Splide; every option (incl. breakpoints) comes from data-splide. */
		'.shelfgrid-nested-carousel__splide': function ( el ) {
			if ( ! window.Splide ) {
				return;
			}
			var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
			var splide = new window.Splide( el, reduceMotion ? { autoplay: false, autoScroll: false, speed: 0 } : {} );
			var timer = el.classList.contains( 'shelfgrid-nested-carousel__splide--timer' ) && ! reduceMotion;
			// Continuous Scroll (block option autoScroll): mount Splide's Auto Scroll extension.
			var autoScroll = ! reduceMotion && splide.options.autoScroll && window.splide && window.splide.Extensions && window.splide.Extensions.AutoScroll;
			var bars = el.classList.contains( 'shelfgrid-nested-carousel__splide--bars' );
			var stretch = el.classList.contains( 'shelfgrid-nested-carousel__splide--bars-stretch' );

			// Splide rebuilds the pagination list on breakpoint changes, so its classes are set
			// every time it is mounted (carousel.css styles the timer and the bars from them).
			splide.on( 'pagination:mounted', function ( data ) {
				data.list.classList.toggle( 'shelfgrid-dot-timer', timer );
				data.list.classList.toggle( 'shelfgrid-pagination--bars', bars );
				data.list.classList.toggle( 'shelfgrid-pagination--stretch', bars && stretch );
			} );

			// Timer (carousel.css): Splide reports the autoplay progress every frame as a 0–1
			// rate, which becomes the ring's angle around the active dot, or the active bar's
			// fill. It stops while autoplay is paused (hover, focus) and starts over on every
			// move. The variables sit on the root, so a rebuilt pagination list inherits them.
			if ( timer ) {
				var progress = function ( rate ) {
					el.style.setProperty( '--shelfgrid-dot-progress', ( rate * 360 ).toFixed( 1 ) + 'deg' );
					el.style.setProperty( '--shelfgrid-dot-rate', rate.toFixed( 4 ) );
				};
				splide.on( 'autoplay:playing', progress );
				splide.on( 'move', function () {
					progress( 0 );
				} );
			}

			splide.mount( autoScroll ? { AutoScroll: window.splide.Extensions.AutoScroll } : {} );
			el.shelfgridSplide = splide; // lets the editor preview destroy it when the block re-renders.
			el.__shelfgridSplide = splide; // nav host for Slider Arrows / Slider Pagination (see above).
			if ( window.ShelfGridPrimeSlider ) {
				window.ShelfGridPrimeSlider.bindNav();
			}

			// A slider can mount before its slides have their final size (styles, fonts or the page's
			// scrollbar still settling): a vertical one sits at 0 showing a loop clone, a horizontal
			// loop ends up one gap off the track. Line it up again once the page, its styles and fonts
			// have settled.
			{
				var realign = function () {
					if ( splide.Components && ! splide.Components.Controller.isBusy() ) {
						splide.Components.Move.jump( splide.index );
					}
				};
				window.requestAnimationFrame( realign );
				if ( 'complete' === document.readyState ) {
					window.setTimeout( realign, 0 );
				} else {
					window.addEventListener( 'load', realign, { once: true } );
				}
				if ( document.fonts && document.fonts.ready ) {
					document.fonts.ready.then( realign );
				}
			}
			announce( el );
		},
	};

	/*
	 * Slider Arrows / Slider Dots: stand-alone controls for a slider elsewhere on the page.
	 * The slider is the first element with the block's Slider CSS Class (Advanced › CSS Classes
	 * on the Carousel) that is, or holds, a mounted Splide. Sliders mount in any order relative to
	 * their controls, and the editor re-creates them on every preview render, so every mount is
	 * announced with an event and the controls (re)bind to whichever instance is current.
	 */
	var SPLIDE_MOUNTED = 'shelfgrid:splide-mounted';

	function announce( el ) {
		var event;
		try {
			event = new window.CustomEvent( SPLIDE_MOUNTED, { bubbles: true } );
		} catch ( e ) {
			event = document.createEvent( 'CustomEvent' );
			event.initCustomEvent( SPLIDE_MOUNTED, true, false, null );
		}
		el.dispatchEvent( event );
	}

	function findSplide( doc, target ) {
		// getElementsByClassName takes the class(es) as typed: no selector escaping, and "a b" means both.
		var hosts = doc.getElementsByClassName( target );
		for ( var i = 0; i < hosts.length; i++ ) {
			var el = hosts[ i ].shelfgridSplide ? hosts[ i ] : hosts[ i ].querySelector( '.splide' );
			if ( el && el.shelfgridSplide ) {
				return el;
			}
		}
		return null;
	}

	/**
	 * Binds a control to its slider now and again whenever a matching slider mounts.
	 * attach( splide, el, isCurrent ) wires it up and returns a function that undoes the UI
	 * state when that instance is destroyed. Handlers check isCurrent() instead of calling
	 * splide.off(), which would also drop the Carousel's own handlers for the same events.
	 */
	function connect( nav, attach ) {
		var target = ( nav.getAttribute( 'data-target' ) || '' ).replace( /\./g, ' ' ).trim();
		var doc = nav.ownerDocument;
		var current = null;

		if ( ! target ) {
			return;
		}

		function bind() {
			if ( ! nav.isConnected ) {
				doc.removeEventListener( SPLIDE_MOUNTED, bind );
				return;
			}
			var el = findSplide( doc, target );
			var splide = el && el.shelfgridSplide;
			if ( ! splide || splide === current ) {
				return;
			}
			current = splide;
			var reset = attach( splide, el, function () {
				return current === splide;
			} );
			splide.on( 'destroy', function () {
				if ( current === splide ) {
					current = null;
					if ( reset ) {
						reset();
					}
				}
			} );
		}

		bind();
		doc.addEventListener( SPLIDE_MOUNTED, bind );
	}

	function format( text, n ) {
		return String( text || '' ).replace( /%s/g, n );
	}

	/**
	 * True when the slider has nothing to scroll ("Hide When All Slides Fit"). For type 'slide'
	 * the two movement limits are compared, which also covers focus:'center' (its untrimmed
	 * offset can leave a slide off-screen even when slides == perPage). Loop registers clones as
	 * slides, so it counts the real slides instead.
	 */
	function fits( splide ) {
		if ( splide.length < 2 ) {
			return true;
		}
		if ( splide.is( 'slide' ) ) {
			var Move = splide.Components.Move;
			return Math.abs( Move.getLimit( false ) - Move.getLimit( true ) ) < 1;
		}
		return splide.Components.Slides.getLength( true ) <= splide.options.perPage;
	}

	/**
	 * Pause On Hover / Focus for controls outside the slider: Splide only listens on its own root,
	 * where its built-in arrows and dots sit. Pausing also lets Splide's Live component announce
	 * the slide changes (aria-live "polite"). Only an autoplay that is running gets paused, and
	 * only that pause is lifted again. Returns a cleanup function.
	 */
	function holdAutoplay( splide, host, isCurrent ) {
		var options = splide.options;
		var Autoplay = splide.Components.Autoplay;
		var doc = host.ownerDocument;
		var held = false;
		var events = [];

		if ( ! options.autoplay || ! Autoplay ) {
			return function () {};
		}

		function hold() {
			if ( isCurrent() && ! held && ! Autoplay.isPaused() ) {
				held = true;
				Autoplay.pause( false );
			}
		}
		function release() {
			// Next tick: focus moving between the block's own buttons fires focusout, then focusin.
			setTimeout( function () {
				if ( ! held ) {
					return;
				}
				var hovered = host.matches && host.matches( ':hover' );
				var focused = host.contains( doc.activeElement );
				if ( isCurrent() && ( ( options.pauseOnHover && hovered ) || ( options.pauseOnFocus && focused ) ) ) {
					return;
				}
				held = false;
				if ( isCurrent() ) {
					Autoplay.play();
				}
			} );
		}

		if ( options.pauseOnHover ) {
			events.push( [ 'mouseenter', hold ], [ 'mouseleave', release ] );
		}
		if ( options.pauseOnFocus ) {
			events.push( [ 'focusin', hold ], [ 'focusout', release ] );
		}
		events.forEach( function ( e ) {
			host.addEventListener( e[ 0 ], e[ 1 ] );
		} );
		return function () {
			events.forEach( function ( e ) {
				host.removeEventListener( e[ 0 ], e[ 1 ] );
			} );
			held = false;
		};
	}

	/* Slider Arrows: disabled state and labels follow Splide's own Arrows component. */
	inits[ '[data-shelfgrid-gb-splide-arrows]' ] = function ( nav ) {
		var prev = nav.querySelector( '.shelfgrid-gb-splide-arrows__arrow--prev' );
		var next = nav.querySelector( '.shelfgrid-gb-splide-arrows__arrow--next' );
		var hide = nav.hasAttribute( 'data-hide-when-fits' );
		// "Hide When All Slides Fit" hides the whole block, so its margins and the parent's gap go too.
		var box = nav.closest( '.shelfgrid-gb-splide-arrows' ) || nav;
		var active = null;

		if ( ! prev || ! next ) {
			return;
		}

		function go( control ) {
			if ( active ) {
				active.Components.Controller.go( control, true );
			}
		}
		prev.addEventListener( 'click', function () {
			go( '<' );
		} );
		next.addEventListener( 'click', function () {
			go( '>' );
		} );

		connect( nav, function ( splide, el, isCurrent ) {
			var Controller = splide.Components.Controller;
			var track = el.querySelector( '.splide__track' );
			active = splide;

			function update() {
				if ( ! isCurrent() ) {
					return;
				}
				var i18n = splide.options.i18n || {};
				var index = splide.index;
				var prevIndex = Controller.getPrev();
				var nextIndex = Controller.getNext();
				prev.disabled = prevIndex < 0;
				next.disabled = nextIndex < 0;
				prev.setAttribute( 'aria-label', prevIndex > -1 && index < prevIndex ? i18n.last : i18n.prev );
				next.setAttribute( 'aria-label', nextIndex > -1 && index > nextIndex ? i18n.first : i18n.next );
				if ( track && track.id ) {
					prev.setAttribute( 'aria-controls', track.id );
					next.setAttribute( 'aria-controls', track.id );
				}
				box.classList.toggle( 'shelfgrid-gb-splide-arrows--hidden', hide && fits( splide ) );
			}

			// The movement limits behind fits() depend on the layout, hence resized / overflow.
			splide.on( 'moved refresh scrolled updated ei resized overflow', update );
			update();
			var release = holdAutoplay( splide, nav, isCurrent );

			return function () {
				active = null;
				release();
				prev.disabled = false;
				next.disabled = false;
				prev.removeAttribute( 'aria-controls' );
				next.removeAttribute( 'aria-controls' );
				box.classList.remove( 'shelfgrid-gb-splide-arrows--hidden' );
			};
		} );
	};

	/* Slider Dots: one button per page, built and updated the way Splide's Pagination component does it. */
	inits[ '[data-shelfgrid-gb-splide-dots]' ] = function ( list ) {
		var wantTimer = list.hasAttribute( 'data-timer' );
		var fraction = list.hasAttribute( 'data-fraction' ); // "01/7" counter instead of dots
		var hide = list.hasAttribute( 'data-hide-when-fits' );
		var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		var doc = list.ownerDocument;
		var box = list.closest( '.shelfgrid-gb-splide-dots' ) || list;

		connect( list, function ( splide, el, isCurrent ) {
			var Controller = splide.Components.Controller;
			var Slides = splide.Components.Slides;
			var buttons = [];
			var current = null;
			var pad = function ( n ) {
				return n < 10 ? '0' + n : String( n );
			};

			// Never bind Controller.go itself as a listener: its third parameter is a completion
			// callback, and the click event would be called as one (TypeError on every click).
			function goTo( page ) {
				return function () {
					Controller.go( '>' + page, true );
				};
			}

			function toggleHidden() {
				if ( isCurrent() ) {
					box.classList.toggle( 'shelfgrid-gb-splide-dots--hidden', hide && fits( splide ) );
				}
			}

			function update() {
				if ( ! isCurrent() ) {
					return;
				}
				var page = Controller.toPage( Controller.getIndex() );
				if ( current ) {
					current.textContent = pad( page + 1 );
				}
				buttons.forEach( function ( button, i ) {
					var on = i === page;
					button.classList.toggle( 'is-active', on );
					button.setAttribute( 'aria-selected', on ? 'true' : 'false' );
					button.tabIndex = on ? 0 : -1;
				} );
			}

			function onKeydown( e ) {
				var i = buttons.indexOf( e.currentTarget );
				var rtl = 'rtl' === splide.options.direction;
				var forward = rtl ? 'ArrowLeft' : 'ArrowRight';
				var back = rtl ? 'ArrowRight' : 'ArrowLeft';
				var to = -1;
				if ( e.key === forward ) {
					to = ( i + 1 ) % buttons.length;
				} else if ( e.key === back ) {
					to = ( i - 1 + buttons.length ) % buttons.length;
				} else if ( 'Home' === e.key ) {
					to = 0;
				} else if ( 'End' === e.key ) {
					to = buttons.length - 1;
				}
				if ( to > -1 ) {
					e.preventDefault();
					buttons[ to ].focus();
					Controller.go( '>' + to, true );
				}
			}

			function build() {
				if ( ! isCurrent() ) {
					return;
				}
				var options = splide.options;
				var i18n = options.i18n || {};
				var focus = Controller.hasFocus();
				var max = focus ? Controller.getEnd() + 1 : Math.ceil( splide.length / options.perPage );
				var text = ! focus && options.perPage > 1 ? i18n.pageX : i18n.slideX;
				// A rebuild (breakpoint change) removes the focused dot; hand focus to the new active one.
				var hadFocus = list.contains( doc.activeElement );

				list.textContent = '';
				buttons = [];
				current = null;
				if ( fraction ) {
					var item = doc.createElement( 'li' );
					var total = doc.createElement( 'span' );
					current = doc.createElement( 'span' );
					item.className = 'shelfgrid-gb-splide-dots__fraction';
					current.className = 'shelfgrid-gb-splide-dots__current';
					total.className = 'shelfgrid-gb-splide-dots__total';
					total.textContent = '/' + max;
					item.appendChild( current );
					item.appendChild( total );
					list.removeAttribute( 'role' );
					list.setAttribute( 'aria-live', 'polite' );
					list.appendChild( item );
					update();
					toggleHidden();
					return;
				}
				list.setAttribute( 'role', 'tablist' );
				for ( var i = 0; i < max; i++ ) {
					var li = doc.createElement( 'li' );
					var button = doc.createElement( 'button' );
					li.className = 'shelfgrid-gb-splide-dots__item';
					li.setAttribute( 'role', 'presentation' );
					button.type = 'button';
					button.className = 'shelfgrid-gb-splide-dots__dot';
					button.setAttribute( 'role', 'tab' );
					button.setAttribute( 'aria-label', format( text, i + 1 ) );
					button.setAttribute( 'aria-controls', Slides.getIn( i ).map( function ( Slide ) {
						return Slide.slide.id;
					} ).join( ' ' ) );
					button.addEventListener( 'click', goTo( i ) );
					button.addEventListener( 'keydown', onKeydown );
					li.appendChild( button );
					list.appendChild( li );
					buttons.push( button );
				}
				update();
				toggleHidden();
				if ( hadFocus ) {
					buttons.some( function ( button ) {
						if ( button.classList.contains( 'is-active' ) ) {
							button.focus();
							return true;
						}
						return false;
					} );
				}
			}

			splide.on( 'updated refresh ei', build );
			splide.on( 'move scroll scrolled', update );
			splide.on( 'resized overflow', toggleHidden );

			// Timer: Splide reports the autoplay progress every frame (0–1); it stops while the
			// autoplay is paused and starts over on every move (splide-dots.css draws it).
			var timer = wantTimer && ! reduceMotion && !! splide.options.autoplay;
			list.classList.toggle( 'is-timer', timer );
			if ( timer ) {
				var progress = function ( rate ) {
					if ( isCurrent() ) {
						list.style.setProperty( '--shelfgrid-sd-progress', ( rate * 360 ).toFixed( 1 ) + 'deg' );
						list.style.setProperty( '--shelfgrid-sd-rate', rate.toFixed( 4 ) );
					}
				};
				splide.on( 'autoplay:playing', progress );
				splide.on( 'move', function () {
					progress( 0 );
				} );
			}

			build();
			var release = holdAutoplay( splide, list, isCurrent );

			return function () {
				release();
				buttons = [];
				list.textContent = '';
				list.removeAttribute( 'role' );
				list.classList.remove( 'is-timer' );
				box.classList.remove( 'shelfgrid-gb-splide-dots--hidden' );
				list.style.removeProperty( '--shelfgrid-sd-progress' );
				list.style.removeProperty( '--shelfgrid-sd-rate' );
			};
		} );
	};

	/* Menu: hamburger drawer below 1024px, and tap-to-open for dropdowns inside it. */
	inits[ '[data-shelfgrid-menu]' ] = function ( nav ) {
		var toggle = nav.querySelector( '.shelfgrid-menu__toggle' );

		// Dropdowns and the drawer are absolutely positioned inside containers that isolate
		// their stacking (isolation: isolate), so their z-index loses to the sections that follow
		// the header. Lifting the host (the <header>, or the outermost container) keeps them on top.
		// A display: contents <header> (theme builder, sticky container inside) has no box, so the
		// outermost container is lifted instead.
		var host = nav.closest( 'header' );
		if ( ! host || 'contents' === getComputedStyle( host ).display ) {
			host = nav.closest( '.shelfgrid-econ--parent' );
		}
		if ( host && ! host.classList.contains( 'shelfgrid-menu-host' ) ) {
			host.classList.add( 'shelfgrid-menu-host' );
			if ( 'static' === getComputedStyle( host ).position ) {
				host.style.position = 'relative';
			}
		}

		// Mega menu panels: the module binds menus that are in the DOM when it loads; markup
		// rendered later (editor canvas re-renders, AJAX) is handed to it here.
		if ( window.shelfgridMegaMenu && 'function' === typeof window.shelfgridMegaMenu.init ) {
			window.shelfgridMegaMenu.init( nav );
		}

		function setOpen( open ) {
			nav.classList.toggle( 'is-open', open );
			if ( toggle ) {
				toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			}
		}

		if ( toggle ) {
			toggle.addEventListener( 'click', function () {
				setOpen( ! nav.classList.contains( 'is-open' ) );
			} );
			document.addEventListener( 'pointerdown', function ( e ) {
				if ( nav.classList.contains( 'is-open' ) && ! nav.contains( e.target ) ) {
					setOpen( false );
				}
			} );
			document.addEventListener( 'keydown', function ( e ) {
				if ( 'Escape' === e.key && nav.classList.contains( 'is-open' ) ) {
					setOpen( false );
					toggle.focus();
				}
			} );
		}

		// In the drawer a parent item's link toggles its sub-menu. A parent that links somewhere
		// real ("#" and empty do not count) follows the link on the second tap, once open.
		nav.addEventListener( 'click', function ( e ) {
			if ( window.matchMedia( '(min-width: 1024px)' ).matches ) {
				return;
			}

			// Mega menu trigger: the whole pill opens or closes the panel (its link is inert there,
			// menu.css), by way of the module's own chevron button.
			var trigger = e.target.closest( '.shelfgrid-mm__trigger' );
			if ( trigger && ! e.target.closest( '.shelfgrid-mm__toggle' ) ) {
				var chevron = trigger.querySelector( '.shelfgrid-mm__toggle' );
				if ( chevron ) {
					e.preventDefault();
					chevron.click();
				}
				return;
			}

			var link = e.target.closest( '.menu-item-has-children > .shelfgrid-menu__item' );
			if ( ! link ) {
				return;
			}
			var li = link.parentNode;
			var href = ( link.getAttribute( 'href' ) || '' ).trim();
			var placeholder = '' === href || '#' === href;
			if ( ! li.classList.contains( 'is-open' ) ) {
				e.preventDefault();
				li.classList.add( 'is-open' );
			} else if ( placeholder ) {
				e.preventDefault();
				li.classList.remove( 'is-open' );
			}
		} );
	};

	function init( root ) {
		root = root || document;
		Object.keys( inits ).forEach( function ( selector ) {
			var list = root.querySelectorAll ? root.querySelectorAll( selector ) : [];
			Array.prototype.forEach.call( list, function ( el ) {
				if ( el.hasAttribute( 'data-shelfgrid-gb-ready' ) ) {
					return;
				}
				el.setAttribute( 'data-shelfgrid-gb-ready', '' );
				try {
					inits[ selector ]( el );
				} catch ( e ) {
					if ( window.console ) {
						window.console.error( 'shelfgrid:', e );
					}
				}
			} );
		} );
	}

	window.shelfgrid = window.shelfgrid || {};
	window.shelfgrid.init = init;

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
} )();
