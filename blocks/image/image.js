/* Image block: links marked data-shelfgrid-lightbox open the full image in a shared <dialog>. */
( () => {
	let dialog, img;
	document.addEventListener( 'click', ( e ) => {
		const a = e.target.closest( 'a[data-shelfgrid-lightbox]' );
		if ( ! a ) return;
		e.preventDefault();
		if ( ! dialog ) {
			dialog = document.createElement( 'dialog' );
			dialog.className = 'shelfgrid-image-dialog';
			dialog.innerHTML = '<button type="button" class="shelfgrid-image-dialog__close" aria-label="Close">&times;</button><img alt="">';
			img = dialog.lastChild;
			dialog.addEventListener( 'close', () => img.removeAttribute( 'src' ) );
			dialog.addEventListener( 'click', ( ev ) => ev.target !== img && dialog.close() );
			document.body.append( dialog );
		}
		img.src = a.href;
		img.alt = a.querySelector( 'img' )?.alt || '';
		dialog.showModal();
	} );
} )();
