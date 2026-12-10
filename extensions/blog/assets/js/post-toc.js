/**
 * Table of Contents (shelfgrid/post-toc): links each item to its heading inside the
 * "Post content" element (data-target), smooth-scrolls on click and follows the
 * reader — active / read items, the nested sub-list, the timeline fill and the
 * dropdown's "Section 02 of 06" label and progress ring.
 */
( function () {
	'use strict';

	var RING = 87.96;

	function norm( s ) {
		return String( s ).replace( /\s+/g, ' ' ).trim();
	}

	function pad( i ) {
		return ( i < 9 ? '0' : '' ) + ( i + 1 );
	}

	// The "Post content" element nearest the TOC: with "Auto load next post"
	// every added post has its own TOC and text, so look up from the TOC first.
	function findTarget( toc ) {
		var sel = toc.getAttribute( 'data-target' ) || '.sgb-post-content';
		var tries = [ sel, '.sgb-post-content' ];
		for ( var t = 0; t < tries.length; t++ ) {
			try {
				for ( var el = toc.parentElement; el; el = el.parentElement ) {
					var m = el.querySelector( tries[ t ] );
					if ( m ) {
						return m;
					}
				}
			} catch ( err ) {} // Not a valid selector: try the default.
		}
		return null;
	}

	function init( toc ) {
		if ( toc.neToc ) {
			return;
		}
		toc.neToc = true;
		var target = findTarget( toc );
		if ( ! target ) {
			return;
		}
		var offset = parseInt( toc.getAttribute( 'data-offset' ), 10 ) || 0;
		var exclude = toc.getAttribute( 'data-exclude' ) || '';
		var heads   = Array.prototype.filter.call( target.querySelectorAll( toc.getAttribute( 'data-tags' ) || 'h2,h3' ), function ( h ) {
			if ( norm( h.textContent ) === '' ) {
				return false;
			}
			try {
				return ! ( exclude && h.closest( exclude ) );
			} catch ( err ) {
				return true; // Not a valid selector: ignore it.
			}
		} );
		if ( ! heads.length ) {
			return;
		}

		// Each link finds its heading by text, in order, so a heading the server
		// could not see (or left out) never shifts the others.
		var at = 0;
		function match( a ) {
			var text = norm( ( a.querySelector( '.sgb-toc-text' ) || a ).textContent );
			for ( var k = at; k < heads.length; k++ ) {
				if ( norm( heads[ k ].textContent ) === text ) {
					at = k + 1;
					return heads[ k ];
				}
			}
			return null;
		}

		var sections = [];
		var subLinks = [];
		Array.prototype.forEach.call( toc.querySelectorAll( '.sgb-toc-item' ), function ( item ) {
			var a = item.querySelector( '.sgb-toc-link' );
			var h = a && match( a );
			if ( ! h ) {
				return;
			}
			var sec = { h: h, subs: [], item: item };
			var sl  = [];
			Array.prototype.forEach.call( item.querySelectorAll( '.sgb-toc-sub' ), function ( s ) {
				var sh = match( s );
				if ( sh ) {
					sec.subs.push( sh );
					sl.push( s );
					link( s, sh );
				}
			} );
			link( a, h );
			sections.push( sec );
			subLinks.push( sl );
		} );
		if ( ! sections.length ) {
			return;
		}
		var items = sections.map( function ( s ) { return s.item; } );
		var n     = sections.length;

		function link( a, h ) {
			if ( ! a || ! h ) {
				return;
			}
			if ( ! h.id ) {
				// Unique on the page: an auto-loaded post may share section names.
				var id = a.getAttribute( 'data-id' );
				for ( var k = 2; document.getElementById( id ); k++ ) {
					id = a.getAttribute( 'data-id' ) + '-' + k;
				}
				h.id = id;
			}
			a.setAttribute( 'href', '#' + h.id );
			h.style.scrollMarginTop = offset + 'px';
			a.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				window.scrollTo( { top: h.getBoundingClientRect().top + window.pageYOffset - offset, behavior: 'smooth' } );
				if ( history.replaceState ) {
					history.replaceState( null, '', '#' + h.id );
				}
				if ( btn ) {
					setOpen( false );
				}
			} );
		}

		var btn   = toc.querySelector( '.sgb-toc-dbtn' );
		var panel = toc.querySelector( '.sgb-toc-panel' );
		function setOpen( on ) {
			btn.setAttribute( 'aria-expanded', on ? 'true' : 'false' );
			panel.hidden = ! on;
		}
		if ( btn && panel ) {
			btn.addEventListener( 'click', function () {
				setOpen( panel.hidden );
			} );
			document.addEventListener( 'click', function ( e ) {
				if ( ! toc.contains( e.target ) ) {
					setOpen( false );
				}
			} );
			toc.addEventListener( 'keydown', function ( e ) {
				if ( 'Escape' === e.key && ! panel.hidden ) {
					setOpen( false );
					btn.focus();
				}
			} );
		}

		var track = toc.querySelector( '.sgb-toc-track' );
		var fill  = toc.querySelector( '.sgb-toc-fill' );
		var dots  = items.map( function ( it ) { return it.querySelector( '.sgb-toc-dot' ); } ).filter( Boolean );
		var dnum  = toc.querySelector( '.sgb-toc-dnum' );
		var dcur  = toc.querySelector( '.sgb-toc-dcur' );
		var ring  = toc.querySelector( '.sgb-toc-ringbar' );
		var last  = -2;

		function dotY( k ) {
			var d = dots[ k ];
			// The dot sits in its link (position: relative), the link in .sgb-toc-tl.
			return d.offsetTop + d.offsetHeight / 2 + d.parentNode.offsetTop;
		}

		function update() {
			// A section counts as being read once its heading passes 30 % of the screen.
			var line = Math.max( offset + 12, window.innerHeight * 0.3 );
			var idx  = -1;
			for ( var k = 0; k < n; k++ ) {
				if ( sections[ k ].h.getBoundingClientRect().top <= line ) {
					idx = k;
				}
			}
			var within = 0;
			if ( idx >= 0 ) {
				var a = sections[ idx ].h.getBoundingClientRect().top;
				var b = idx + 1 < n ? sections[ idx + 1 ].h.getBoundingClientRect().top : target.getBoundingClientRect().bottom - window.innerHeight + line;
				within = b > a ? Math.max( 0, Math.min( 1, ( line - a ) / ( b - a ) ) ) : 1;
			}
			var cur = Math.max( 0, idx );

			if ( idx !== last ) {
				last = idx;
				items.forEach( function ( it, k ) {
					it.classList.toggle( 'is-active', k === cur );
					it.classList.toggle( 'is-done', k < idx );
					var a = it.querySelector( '.sgb-toc-link' );
					if ( a ) {
						if ( k === cur ) {
							a.setAttribute( 'aria-current', 'location' );
						} else {
							a.removeAttribute( 'aria-current' );
						}
					}
				} );
				if ( dnum ) {
					dnum.textContent = pad( cur );
				}
				if ( dcur ) {
					dcur.textContent = sections[ cur ].h.textContent.trim();
				}
			}

			// Sub-heading being read inside the active section.
			( subLinks[ cur ] || [] ).forEach( function ( s, j, all ) {
				var h    = sections[ cur ].subs[ j ];
				var next = sections[ cur ].subs[ j + 1 ];
				var on   = idx >= 0 && h && h.getBoundingClientRect().top <= line && ( ! next || next.getBoundingClientRect().top > line );
				s.classList.toggle( 'is-active', !! on );
			} );
			subLinks.forEach( function ( list, k ) {
				if ( k !== cur ) {
					list.forEach( function ( s ) { s.classList.remove( 'is-active' ); } );
				}
			} );

			if ( fill && track && dots.length ) {
				var y0 = dotY( 0 );
				var yN = dotY( dots.length - 1 );
				track.style.top    = y0 + 'px';
				track.style.height = ( yN - y0 ) + 'px';
				fill.style.top     = y0 + 'px';
				var y = idx < 0 ? y0 : ( idx + 1 < dots.length ? dotY( idx ) + within * ( dotY( idx + 1 ) - dotY( idx ) ) : yN );
				fill.style.height = Math.max( 0, y - y0 ) + 'px';
			}

			if ( ring ) {
				var p = idx < 0 ? 0 : ( idx + within ) / n;
				ring.setAttribute( 'stroke-dashoffset', ( RING * ( 1 - p ) ).toFixed( 2 ) );
			}
		}

		var ticking = false;
		function onScroll() {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( function () {
					ticking = false;
					update();
				} );
			}
		}
		window.addEventListener( 'scroll', onScroll, { passive: true } );
		window.addEventListener( 'resize', onScroll );
		window.addEventListener( 'load', update );
		update();
	}

	function boot( root ) {
		Array.prototype.forEach.call( ( root || document ).querySelectorAll( '.sgb-toc:not(.is-preview):not(.is-empty)' ), init );
	}

	// "Auto load next post" added a post below: start its TOCs.
	document.addEventListener( 'ne:content', function ( e ) {
		boot( e.detail && e.detail.root && e.detail.root.querySelectorAll ? e.detail.root : document );
	} );

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			boot();
		} );
	} else {
		boot();
	}
}() );
