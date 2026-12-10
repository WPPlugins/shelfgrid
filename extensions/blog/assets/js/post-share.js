/**
 * Post Meta share links: the "Copy link" button copies the post URL instead
 * of following it, and shows "Copied!" in its tooltip for a moment.
 */
( function () {
	document.addEventListener( 'click', function ( e ) {
		var link = e.target.closest( 'a[data-sgb-copy]' );
		if ( ! link ) {
			return;
		}
		e.preventDefault();

		var done = function () {
			var tip = link.getAttribute( 'data-tip' );
			link.setAttribute( 'data-tip', link.getAttribute( 'data-sgb-copy' ) );
			link.classList.add( 'is-copied' );
			setTimeout( function () {
				if ( null === tip ) {
					link.removeAttribute( 'data-tip' );
				} else {
					link.setAttribute( 'data-tip', tip );
				}
				link.classList.remove( 'is-copied' );
			}, 1500 );
		};

		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( link.href ).then( done );
			return;
		}
		// http:// sites (no Clipboard API): a hidden field and execCommand.
		var field = document.createElement( 'textarea' );
		field.value = link.href;
		field.setAttribute( 'readonly', '' );
		field.style.position = 'fixed';
		field.style.opacity = '0';
		document.body.appendChild( field );
		field.select();
		try {
			document.execCommand( 'copy' );
			done();
		} catch ( err ) {}
		document.body.removeChild( field );
	} );
}() );
