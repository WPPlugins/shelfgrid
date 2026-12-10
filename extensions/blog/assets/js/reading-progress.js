/**
 * Reading Progress block: fills .sgb-rp-bar from 0 to 100 % as the reader
 * scrolls from the top of the measured element (data-target) to its end,
 * or through the whole page when that element is not on the page.
 *
 * With auto-loaded next posts (news-element-controls modules/next-post) each post
 * is a [data-sgb-nxp] element: a bar measures the target inside its own post
 * (a bar outside the posts, e.g. in the header, the post in view), and only the
 * bar of the post in view (.is-nxp-current) shows.
 */
( function () {
	var bars = [];
	var listening = false;

	function target( item ) {
		if ( ! item.sel ) {
			return null;
		}
		var scope = item.el.closest( '[data-sgb-nxp]' ) || document.querySelector( '[data-sgb-nxp].is-nxp-current' );
		try {
			return ( scope && scope.querySelector( item.sel ) ) || document.querySelector( item.sel );
		} catch ( e ) {
			return null;
		}
	}

	function measure() {
		var view = window.innerHeight;
		bars.forEach( function ( item ) {
			var post = item.el.closest( '[data-sgb-nxp]' );
			var on   = ! post || post.classList.contains( 'is-nxp-current' );
			item.el.style.display = on ? '' : 'none';
			if ( ! on ) {
				return;
			}
			var pct;
			var el = target( item );
			if ( el ) {
				var r     = el.getBoundingClientRect();
				var total = r.height - view * 0.5;
				pct       = total > 0 ? ( view * 0.5 - r.top ) / total : ( r.top < 0 ? 1 : 0 );
			} else {
				var max = document.documentElement.scrollHeight - view;
				pct     = max > 0 ? window.scrollY / max : 0;
			}
			pct = Math.max( 0, Math.min( 1, pct ) );
			item.bar.style.width = ( pct * 100 ).toFixed( 2 ) + '%';
			item.el.setAttribute( 'aria-valuenow', Math.round( pct * 100 ) );
		} );
	}

	function init() {
		document.querySelectorAll( '.sgb-rp:not(.is-preview)' ).forEach( function ( el ) {
			if ( el.neRp ) {
				return;
			}
			el.neRp = true;
			bars.push( { el: el, bar: el.querySelector( '.sgb-rp-bar' ), sel: el.getAttribute( 'data-target' ) } );
		} );
		if ( ! bars.length ) {
			return;
		}
		if ( ! listening ) {
			listening = true;
			var ticking = false;
			var onScroll = function () {
				if ( ! ticking ) {
					ticking = true;
					window.requestAnimationFrame( function () {
						measure();
						ticking = false;
					} );
				}
			};
			window.addEventListener( 'scroll', onScroll, { passive: true } );
			window.addEventListener( 'resize', onScroll );
			document.addEventListener( 'ne:next-post', onScroll );
		}
		measure();
	}

	document.addEventListener( 'ne:content', init );

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
