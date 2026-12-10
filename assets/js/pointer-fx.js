/**
 * Pointer effects for the designed cards (mouse and pen only; touch screens get the static look).
 *
 * - [data-shelfgrid-fx="glow"] (a wrapper around a block's cards): every .shelfgrid-kc inside gets the
 *   pointer's position relative to itself as --px / --py (px), so a light follows the pointer
 *   across the card edges, neighbours included. The wrapper's :hover shows it.
 * - [data-shelfgrid-fx="tilt"] (a card): the hovered card gets --mx / --my (-1 … 1 from its centre)
 *   and .is-tilting while the pointer is on it; both reset when it leaves. The stylesheet turns
 *   them into a 3D tilt, and turns it off for prefers-reduced-motion.
 * - [data-shelfgrid-fx="reveal"] (a card): the pointer's position over the card's photo as --rx / --ry
 *   (%), so the full-colour circle of the Reveal card grows from where the pointer is. The last
 *   position stays when the pointer leaves, so the circle closes back into that spot.
 *
 * Only CSS variables are written, once per animation frame.
 */
( function () {
	'use strict';

	var last = null;
	var queued = false;
	var tilted = null;

	function reset( card ) {
		card.classList.remove( 'is-tilting' );
		card.style.removeProperty( '--mx' );
		card.style.removeProperty( '--my' );
	}

	function update() {
		queued = false;
		var e = last;
		var el = e.target && e.target.closest ? e.target : null;

		var scope = el && el.closest( '[data-shelfgrid-fx="glow"]' );
		if ( scope ) {
			Array.prototype.forEach.call( scope.querySelectorAll( '.shelfgrid-kc' ), function ( card ) {
				var r = card.getBoundingClientRect();
				card.style.setProperty( '--px', Math.round( e.clientX - r.left ) + 'px' );
				card.style.setProperty( '--py', Math.round( e.clientY - r.top ) + 'px' );
			} );
		}

		var reveal = el && el.closest( '[data-shelfgrid-fx="reveal"]' );
		if ( reveal ) {
			var media = reveal.querySelector( '.shelfgrid-kc__media' ) || reveal;
			var m = media.getBoundingClientRect();
			if ( m.width && m.height ) {
				reveal.style.setProperty( '--rx', ( Math.max( 0, Math.min( 1, ( e.clientX - m.left ) / m.width ) ) * 100 ).toFixed( 1 ) + '%' );
				reveal.style.setProperty( '--ry', ( Math.max( 0, Math.min( 1, ( e.clientY - m.top ) / m.height ) ) * 100 ).toFixed( 1 ) + '%' );
			}
		}

		var card = el && el.closest( '[data-shelfgrid-fx="tilt"]' );
		if ( tilted && tilted !== card ) {
			reset( tilted );
			tilted = null;
		}
		if ( card ) {
			var b = card.getBoundingClientRect();
			var mx = Math.max( -1, Math.min( 1, ( ( e.clientX - b.left ) / b.width ) * 2 - 1 ) );
			var my = Math.max( -1, Math.min( 1, ( ( e.clientY - b.top ) / b.height ) * 2 - 1 ) );
			card.style.setProperty( '--mx', mx.toFixed( 3 ) );
			card.style.setProperty( '--my', my.toFixed( 3 ) );
			card.classList.add( 'is-tilting' );
			tilted = card;
		}
	}

	document.addEventListener(
		'pointermove',
		function ( e ) {
			if ( 'touch' === e.pointerType ) {
				return;
			}
			last = e;
			if ( ! queued ) {
				queued = true;
				window.requestAnimationFrame( update );
			}
		},
		{ passive: true }
	);

	// Pointer left the window: let go of the tilted card.
	document.addEventListener( 'pointerout', function ( e ) {
		if ( ! e.relatedTarget && tilted ) {
			reset( tilted );
			tilted = null;
		}
	} );
} )();
