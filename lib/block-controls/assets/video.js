/**
 * Background videos (Group_Controls::BACKGROUND, type "video"), see
 * includes/class-video.php. Starts YouTube/Vimeo iframes and loops hosted
 * files between start and end (the #t fragment only covers the first play).
 */
( function () {
	'use strict';

	var MOBILE = 767;

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '.shelfgrid-bg-video iframe[data-shelfgrid-video-src]' ), function ( f ) {
			// Skip the download on phones when the video is set not to play there.
			if ( window.innerWidth <= MOBILE && f.parentNode.classList.contains( 'shelfgrid-bg-video--no-mobile' ) ) {
				return;
			}
			f.src = f.getAttribute( 'data-shelfgrid-video-src' );
		} );
		Array.prototype.forEach.call( document.querySelectorAll( '.shelfgrid-bg-video video' ), function ( v ) {
			var start = parseFloat( v.getAttribute( 'data-start' ) ) || 0;
			var end = parseFloat( v.getAttribute( 'data-end' ) ) || 0;
			if ( ! end || ! v.loop ) {
				return;
			}
			v.addEventListener( 'timeupdate', function () {
				if ( v.currentTime >= end ) {
					v.currentTime = start;
					v.play();
				}
			} );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
