/**
 * QV Estimated Delivery (blocks/quick-view/extras.php): ticks "{countdown}" down to the order
 * cutoff once a minute. At the cutoff the next day's window (worked out on the server, in the
 * site's time zone) takes over and the countdown runs to the next cutoff.
 */
( function () {
	'use strict';

	function plural( pair, n ) {
		return ( 1 === n ? pair[ 0 ] : pair[ 1 ] ).replace( '%s', n );
	}

	function start( el ) {
		var data;
		try {
			data = JSON.parse( el.getAttribute( 'data-shelfgrid-delivery' ) );
		} catch ( e ) {
			return;
		}
		var count = el.querySelector( '[data-shelfgrid-del-count]' );
		var tick = function () {
			var left = data.deadline - Math.floor( Date.now() / 1000 );
			if ( left <= 0 ) {
				var s = el.querySelector( '[data-shelfgrid-del-start]' );
				var e = el.querySelector( '[data-shelfgrid-del-end]' );
				if ( s && data.next ) {
					s.textContent = data.next[ 0 ];
				}
				if ( e && data.next ) {
					e.textContent = data.next[ 1 ];
				}
				data.next = null; // only one day ahead is known; keep it until the page reloads.
				data.deadline += 86400;
				left += 86400;
			}
			if ( ! count ) {
				return;
			}
			var mins = Math.max( 1, Math.ceil( left / 60 ) );
			var h = Math.floor( mins / 60 );
			var m = mins % 60;
			count.textContent = ( h ? plural( data.h, h ) : '' ) + ( h && m ? ' ' : '' ) + ( m || ! h ? plural( data.m, m ) : '' );
		};
		tick();
		setInterval( tick, 30000 );
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-shelfgrid-delivery]' ), start );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
