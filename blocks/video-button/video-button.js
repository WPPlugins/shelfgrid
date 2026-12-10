/* Video Button: a click on a button with data-embed (YouTube / Vimeo) or data-file (MP4 / WebM)
 * opens one shared <dialog> with the player. Closing it (×, Esc, backdrop) removes the player,
 * so the video stops. Without data-* the link just opens the video page. */
( () => {
	let dialog = null;
	let frame = null;
	let opener = null;

	const build = () => {
		dialog = document.createElement( 'dialog' );
		dialog.className = 'shelfgrid-vb-dialog';
		dialog.setAttribute( 'aria-label', 'Video' );
		dialog.innerHTML = '<button type="button" class="shelfgrid-vb-dialog__close" aria-label="Close video">&times;</button><div class="shelfgrid-vb-dialog__frame"></div>';
		frame = dialog.querySelector( '.shelfgrid-vb-dialog__frame' );
		dialog.querySelector( '.shelfgrid-vb-dialog__close' ).addEventListener( 'click', () => dialog.close() );
		// A click on the backdrop lands on the dialog element itself.
		dialog.addEventListener( 'click', ( e ) => {
			if ( e.target === dialog ) dialog.close();
		} );
		dialog.addEventListener( 'close', () => {
			frame.innerHTML = '';
			if ( opener ) opener.focus();
		} );
		document.body.appendChild( dialog );
	};

	document.addEventListener( 'click', ( e ) => {
		const button = e.target.closest( '.shelfgrid-video-button__button' );
		if ( ! button || ( ! button.dataset.embed && ! button.dataset.file ) ) return;
		if ( 'function' !== typeof HTMLDialogElement ) return; // very old browsers: follow the link.
		e.preventDefault();
		if ( ! dialog ) build();
		opener = button;

		if ( button.dataset.embed ) {
			const iframe = document.createElement( 'iframe' );
			iframe.src = button.dataset.embed;
			iframe.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media';
			iframe.allowFullscreen = true;
			// YouTube needs a Referer (Error 153 behind Referrer-Policy: same-origin).
			iframe.referrerPolicy = 'strict-origin-when-cross-origin';
			iframe.title = 'Video player';
			frame.appendChild( iframe );
		} else {
			const video = document.createElement( 'video' );
			video.src = button.dataset.file;
			video.controls = true;
			video.autoplay = true;
			video.playsInline = true;
			frame.appendChild( video );
		}
		dialog.showModal();
	} );
} )();
