/* Image Hotspots: a click / tap on a pin opens its card (and closes the others); Esc or a click
 * outside closes it. Every above / below card is nudged sideways to stay 8px inside the screen:
 * on load and resize (a closed card still widens the page if it sticks out) and again when it
 * shows. Delegated, so pins added later (editor preview) work too. */
( () => {
	const SPOT = '.shelfgrid-hs__spot';

	// Worked out from the pin, not the card's box: the card's transform may be mid-transition.
	const fit = ( spot ) => {
		const card = spot.querySelector( '.shelfgrid-hs__card' );
		if ( ! card || ! ( spot.classList.contains( 'is-top' ) || spot.classList.contains( 'is-bottom' ) ) ) return;
		const s = spot.getBoundingClientRect();
		const left = s.left + s.width / 2 - card.offsetWidth / 2;
		const right = left + card.offsetWidth;
		const max = document.documentElement.clientWidth - 8;
		let shift = 0;
		if ( left < 8 ) shift = 8 - left;
		else if ( right > max ) shift = max - right;
		card.style.setProperty( '--shelfgrid-hs-nudge', Math.round( shift ) + 'px' );
	};
	const fitAll = () => document.querySelectorAll( SPOT ).forEach( fit );
	let timer;
	window.addEventListener( 'resize', () => {
		clearTimeout( timer );
		timer = setTimeout( fitAll, 120 );
	} );
	if ( 'loading' === document.readyState ) document.addEventListener( 'DOMContentLoaded', fitAll );
	else fitAll();
	window.addEventListener( 'load', fitAll );

	const close = ( except ) => {
		document.querySelectorAll( SPOT + '.is-open' ).forEach( ( spot ) => {
			if ( spot === except ) return;
			spot.classList.remove( 'is-open' );
			const dot = spot.querySelector( '.shelfgrid-hs__dot' );
			if ( dot ) dot.setAttribute( 'aria-expanded', 'false' );
		} );
	};

	document.addEventListener( 'click', ( e ) => {
		const dot = e.target.closest( '.shelfgrid-hs__dot' );
		if ( ! dot ) {
			if ( ! e.target.closest( '.shelfgrid-hs__card' ) ) close();
			return;
		}
		const spot = dot.closest( SPOT );
		close( spot );
		const open = spot.classList.toggle( 'is-open' );
		dot.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		if ( open ) fit( spot );
	} );

	document.addEventListener( 'keydown', ( e ) => {
		if ( 'Escape' !== e.key ) return;
		const spot = document.querySelector( SPOT + '.is-open' );
		close();
		const dot = spot && spot.querySelector( '.shelfgrid-hs__dot' );
		if ( dot ) dot.focus();
	} );

	const onEnter = ( e ) => {
		const spot = e.target.closest && e.target.closest( SPOT );
		if ( spot ) fit( spot );
	};
	document.addEventListener( 'mouseover', onEnter );
	document.addEventListener( 'focusin', onEnter );
} )();
