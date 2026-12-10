/**
 * ShelfGrid Block — editor-only companion to frontend.js.
 *
 * Loaded inside the block editor canvas only (enqueue_block_assets + is_admin()).
 * frontend.js already mounts blocks as ServerSideRender inserts their markup;
 * this file destroys the old instance whenever a preview is replaced, so the
 * Splide Auto Scroll loops and listeners of stale previews don't pile up.
 */
( function () {
	'use strict';

	function destroyIn( node ) {
		if ( 1 !== node.nodeType ) {
			return;
		}
		var list = node.shelfgridSplide ? [ node ] : [];
		if ( node.querySelectorAll ) {
			Array.prototype.push.apply( list, Array.prototype.slice.call( node.querySelectorAll( '.splide' ) ) );
		}
		list.forEach( function ( el ) {
			if ( el.shelfgridSplide && ! el.isConnected ) {
				try {
					el.shelfgridSplide.destroy( true );
				} catch ( e ) {} // eslint-disable-line no-empty
				el.shelfgridSplide = null;
			}
		} );
	}

	if ( window.MutationObserver ) {
		new MutationObserver( function ( mutations ) {
			mutations.forEach( function ( m ) {
				Array.prototype.forEach.call( m.removedNodes, destroyIn );
			} );
		} ).observe( document.documentElement, { childList: true, subtree: true } );
	}
} )();
