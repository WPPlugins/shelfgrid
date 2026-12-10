/**
 * Appearance → Menus: a "Mega menu" button on each top-level item opens a settings modal, and
 * from there the block editor opens in a full-screen frame for the item's panel content.
 */
( function () {
	'use strict';

	var config = window.shelfgridMegaMenuAdmin || {};
	var i18n = config.i18n || {};
	var modal, editor, frame, current = null;

	function $( selector, root ) {
		return ( root || document ).querySelector( selector );
	}

	function request( path, method, body ) {
		return fetch( config.restUrl + path, {
			method: method || 'GET',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': config.nonce
			},
			body: body ? JSON.stringify( body ) : undefined
		} ).then( function ( response ) {
			if ( ! response.ok ) {
				throw new Error( 'HTTP ' + response.status );
			}

			return response.json();
		} );
	}

	/* ---------- The button on each menu item row ---------- */

	function decorate() {
		var rows = document.querySelectorAll( '#menu-to-edit li.menu-item' );

		Array.prototype.forEach.call( rows, function ( row ) {
			if ( row.querySelector( '.shelfgrid-mm-trigger' ) ) {
				return;
			}

			var title = row.querySelector( '.item-title' );

			if ( ! title ) {
				return;
			}

			var button = document.createElement( 'button' );

			button.type = 'button';
			button.className = 'shelfgrid-mm-trigger';
			button.textContent = i18n.trigger || 'Mega menu';
			title.appendChild( button );

			if ( config.panels && -1 !== config.panels.indexOf( parseInt( ( row.id.match( /\d+/ ) || [ 0 ] )[ 0 ], 10 ) ) ) {
				row.classList.add( 'shelfgrid-mm-has-panel' );
			}
		} );
	}

	function watchRows() {
		var list = document.getElementById( 'menu-to-edit' );

		if ( ! list ) {
			return;
		}

		decorate();
		new MutationObserver( decorate ).observe( list, { childList: true, subtree: true } );

		list.addEventListener( 'click', function ( event ) {
			var trigger = event.target.closest( '.shelfgrid-mm-trigger' );

			if ( ! trigger ) {
				return;
			}

			event.preventDefault();
			event.stopPropagation();

			var row = trigger.closest( 'li.menu-item' );
			var id = parseInt( ( row.id.match( /\d+/ ) || [ 0 ] )[ 0 ], 10 );
			var label = row.querySelector( '.menu-item-title' );

			open( id, label ? label.textContent.trim() : '' );
		} );
	}

	/* ---------- Settings modal ---------- */

	function setStatus( text, isError ) {
		var status = $( '#shelfgrid-mm-status' );

		status.textContent = text || '';
		status.classList.toggle( 'is-error', !! isError );
	}

	function syncForm() {
		$( '#shelfgrid-mm-source' ).disabled = ! $( '#shelfgrid-mm-enabled' ).checked;
		$( '#shelfgrid-mm-layout' ).disabled = ! $( '#shelfgrid-mm-enabled' ).checked;
	}

	function fill( settings ) {
		current = settings;

		$( '#shelfgrid-mm-modal-title' ).textContent = ( i18n.title || 'Mega menu: %s' ).replace( '%s', settings.title || '#' + settings.id );
		$( '#shelfgrid-mm-enabled' ).checked = !! settings.enabled;
		$( '#shelfgrid-mm-width' ).value = String( settings.width || 0 );
		$( '#shelfgrid-mm-align' ).value = 'item' === settings.align ? 'item' : 'center';
		$( '.shelfgrid-mm-edit__label' ).textContent = settings.content_built ? ( i18n.edit || 'Edit panel content' ) : ( i18n.create || 'Build panel content' );

		syncForm();
	}

	function open( id, label ) {
		setStatus( '' );
		modal.hidden = false;
		modal.classList.add( 'is-loading' );
		document.body.classList.add( 'shelfgrid-mm-modal-open' );
		$( '#shelfgrid-mm-modal-title' ).textContent = label;

		request( id )
			.then( fill )
			.catch( function () {
				setStatus( i18n.error, true );
			} )
			.then( function () {
				modal.classList.remove( 'is-loading' );
				$( '#shelfgrid-mm-enabled' ).focus();
			} );
	}

	function close() {
		modal.hidden = true;
		document.body.classList.remove( 'shelfgrid-mm-modal-open' );
		current = null;
	}

	function save() {
		if ( ! current ) {
			return Promise.resolve( null );
		}

		var button = $( '#shelfgrid-mm-save' );

		button.disabled = true;
		setStatus( '' );

		return request( current.id, 'POST', {
			enabled: $( '#shelfgrid-mm-enabled' ).checked,
			width: Math.max( 0, parseInt( $( '#shelfgrid-mm-width' ).value, 10 ) || 0 ),
			align: $( '#shelfgrid-mm-align' ).value
		} )
			.then( function ( settings ) {
				fill( settings );
				setStatus( i18n.saved );
				markRow( settings );
				return settings;
			} )
			.catch( function () {
				setStatus( i18n.error, true );
				return null;
			} )
			.then( function ( settings ) {
				button.disabled = false;
				return settings;
			} );
	}

	/** Shows on the row whether the item has a panel, so it can be seen without opening the modal. */
	function markRow( settings ) {
		var row = document.getElementById( 'menu-item-' + settings.id );

		if ( row ) {
			row.classList.toggle( 'shelfgrid-mm-has-panel', !! settings.enabled );
		}
	}

	/* ---------- Block editor frame ---------- */

	/**
	 * Enabling is saved first, so the content is live as soon as it is published in the frame,
	 * then the editor opens on the item's content post.
	 */
	function openEditor() {
		if ( ! current ) {
			return;
		}

		$( '#shelfgrid-mm-enabled' ).checked = true;
		syncForm();

		save().then( function ( settings ) {
			if ( ! settings ) {
				return;
			}

			return request( settings.id + '/editor', 'POST' ).then( function ( data ) {
				frame.src = data.url;
				editor.hidden = false;
				document.body.classList.add( 'shelfgrid-mm-editor-open' );
			} );
		} ).catch( function () {
			setStatus( i18n.error, true );
		} );
	}

	function editorIsDirty() {
		try {
			var wp = frame.contentWindow.wp;

			return !! ( wp && wp.data && wp.data.select( 'core/editor' ).isEditedPostDirty() );
		} catch ( error ) {
			return false;
		}
	}

	function closeEditor() {
		if ( editorIsDirty() && ! window.confirm( i18n.unsaved ) ) {
			return;
		}

		frame.src = 'about:blank';
		editor.hidden = true;
		document.body.classList.remove( 'shelfgrid-mm-editor-open' );

		// The content exists now, so the button reads "Edit" from here on.
		if ( current ) {
			request( current.id ).then( fill );
		}
	}

	/* ---------- Startup ---------- */

	function init() {
		modal = $( '#shelfgrid-mm-modal' );
		editor = $( '#shelfgrid-mm-editor' );
		frame = $( '#shelfgrid-mm-editor-frame' );

		if ( ! modal || ! editor ) {
			return;
		}

		watchRows();

		Array.prototype.forEach.call( modal.querySelectorAll( '[data-shelfgrid-mm-close]' ), function ( el ) {
			el.addEventListener( 'click', close );
		} );

		modal.addEventListener( 'click', function ( event ) {
			if ( event.target === modal ) {
				close();
			}
		} );

		modal.addEventListener( 'change', syncForm );
		$( '#shelfgrid-mm-save' ).addEventListener( 'click', save );
		$( '#shelfgrid-mm-edit' ).addEventListener( 'click', openEditor );
		$( '#shelfgrid-mm-editor-close' ).addEventListener( 'click', closeEditor );

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' !== event.key ) {
				return;
			}

			if ( ! editor.hidden ) {
				closeEditor();
			} else if ( ! modal.hidden ) {
				close();
			}
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
