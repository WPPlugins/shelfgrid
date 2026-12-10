/* Before / After: mirrors the range value into --shelfgrid-ba-pos. With data-follow, a mouse moving
 * over the frame moves the handle too (touch keeps the drag). Delegated, so blocks added later
 * (editor preview, AJAX) work without a re-init. */
( () => {
	const set = ( box, value ) => box.style.setProperty( '--shelfgrid-ba-pos', value + '%' );

	document.addEventListener( 'input', ( e ) => {
		const range = e.target;
		if ( ! range.classList || ! range.classList.contains( 'shelfgrid-ba__range' ) ) return;
		set( range.parentElement, range.value );
	} );

	document.addEventListener( 'pointermove', ( e ) => {
		if ( 'mouse' !== e.pointerType ) return;
		const box = e.target.closest && e.target.closest( '.shelfgrid-ba__box[data-follow]' );
		if ( ! box ) return;
		const r = box.getBoundingClientRect();
		const vertical = box.closest( '.shelfgrid-ba--vertical' );
		const pct = vertical ? ( e.clientY - r.top ) / r.height : ( e.clientX - r.left ) / r.width;
		const value = Math.round( Math.max( 0, Math.min( 1, pct ) ) * 1000 ) / 10;
		const range = box.querySelector( '.shelfgrid-ba__range' );
		if ( range ) range.value = value;
		set( box, value );
	} );
} )();
