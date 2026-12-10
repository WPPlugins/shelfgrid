/**
 * Elementor-style right-click menu for blocks in the editor canvas.
 *
 *   Edit {Block} · Duplicate
 *   Cut · Copy · Paste · Paste style · Reset style
 *   Structure
 *   Delete
 *
 * Copy keeps the serialized block in localStorage (so it survives reloads and
 * works across posts and tabs, like Elementor's clipboard) and also puts it on
 * the system clipboard so Ctrl+V in Gutenberg pastes it too. Paste drops a
 * copied block into a container (end) or right after the clicked block,
 * wherever that block type is allowed. Paste / Reset style touch only styling:
 * every container setting except its id and HTML anchor, or a core block's
 * colour / typography / border / spacing attributes, never its content.
 *
 * Right-clicking text you are editing keeps the browser menu (spell check,
 * paste); Shift + right-click always does.
 *
 * Like Elementor's, the menu never takes focus (focus leaving the canvas
 * iframe would stop the next click from placing the caret): items ignore
 * mousedown focus, and while it is open the arrow keys / Home / End move a
 * highlight, Enter runs it, Esc and Tab close.
 *
 * Keyboard, with a block selected and no caret in text (Elementor's keys):
 *   Ctrl/⌘+C        Gutenberg copies to the system clipboard as usual; the
 *                   block is also stored here for Paste / Paste style.
 *   Ctrl/⌘+X        the selected block(s) go on both clipboards and are
 *                   removed (one undo step); locked blocks are left alone.
 *   Ctrl/⌘+V        block markup on the clipboard (or, if it is empty, the
 *                   stored copy) is pasted like the menu's Paste: into a
 *                   selected container, else right after the selection.
 *                   Gutenberg would replace the selected block instead.
 *                   Anything that is not block markup stays with Gutenberg.
 *   Ctrl/⌘+Shift+V  Paste style onto every selected block it applies to.
 * With the caret in text these keep their normal text behaviour.
 *   Ctrl/⌘+D        Duplicate the selected block(s), caret in text or not
 *                   (it replaces the browser's bookmark key, as in Elementor);
 *                   ignored in form fields outside the canvas.
 *   Delete          Remove the selected block(s) (caret not in text, focus
 *                   not in a form field); fn+⌫ on a Mac.
 */
( function ( wp ) {
	var api = window.shelfgridBCOverlayApi;
	if ( ! api || ! wp || ! wp.data || ! wp.blocks ) {
		return;
	}

	var __ = ( wp.i18n && wp.i18n.__ ) || function ( s ) { return s; };
	var sprintf = ( wp.i18n && wp.i18n.sprintf ) || function ( s, a ) { return s.replace( '%s', a ); };
	var CONTAINER = api.container;
	var STORE_KEY = 'shelfgridbc:clipboard';
	// Styling attributes of core blocks (block supports), never content.
	var STYLE_KEYS = [ 'style', 'backgroundColor', 'textColor', 'gradient', 'fontSize', 'fontFamily', 'borderColor' ];
	// Container settings that identify an instance rather than style it.
	var CONTAINER_KEEP = [ '_id', 'css_id' ];

	var isMac = /Mac|iPhone|iPad|iPod/.test( window.navigator.platform || '' );
	// Gutenberg's own shortcuts (primaryShift+D, access+O, access+Z).
	var SHORTCUTS = {
		cut: isMac ? '⌘X' : 'Ctrl+X',
		copy: isMac ? '⌘C' : 'Ctrl+C',
		paste: isMac ? '⌘V' : 'Ctrl+V',
		pasteStyle: isMac ? '⇧⌘V' : 'Ctrl+Shift+V',
		duplicate: isMac ? '⌘D' : 'Ctrl+D', // Elementor's; Gutenberg's Ctrl+Shift+D still works too
		structure: isMac ? '⌃⌥O' : 'Shift+Alt+O',
		remove: isMac ? '⌦' : 'Del' // Elementor's; Gutenberg's Shift+Alt+Z still works too
	};

	var menu = null;
	var menuDoc = null;       // canvas document the menu was opened from
	var editingAtDown = false; // was the right-clicked text already being edited?
	var bound = new WeakSet();

	function be() {
		return wp.data.select( 'core/block-editor' );
	}

	function dispatch() {
		return wp.data.dispatch( 'core/block-editor' );
	}

	/* ------------------------------------------------------------ clipboard */

	/**
	 * Blocks from serialized block markup (fresh client ids every time, so one
	 * copy can be pasted many times). Anything around the first / last block
	 * comment (e.g. the <meta charset> Windows adds to text/html) is dropped.
	 */
	function parseMarkup( markup ) {
		markup = String( markup || '' );
		var start = markup.indexOf( '<!-- wp:' );
		var end = markup.lastIndexOf( '-->' );
		if ( -1 === start || end < start ) {
			return [];
		}
		try {
			return wp.blocks.parse( markup.slice( start, end + 3 ) ).filter( function ( b ) {
				return b && b.name && ! ( 'core/freeform' === b.name && ! String( b.attributes.content || '' ).trim() );
			} );
		} catch ( e ) {
			return [];
		}
	}

	function readClipboard() {
		var raw = null;
		try {
			raw = window.localStorage.getItem( STORE_KEY );
		} catch ( e ) {} // eslint-disable-line no-empty
		if ( ! raw ) {
			return [];
		}
		try {
			return parseMarkup( JSON.parse( raw ).html );
		} catch ( e ) {
			return [];
		}
	}

	function store( html ) {
		try {
			window.localStorage.setItem( STORE_KEY, JSON.stringify( { html: html, time: Date.now() } ) );
		} catch ( e ) {} // eslint-disable-line no-empty
	}

	var copyingToSystem = false; // our own execCommand copy: onCopy must not re-store

	/**
	 * System clipboard, as text/plain + text/html (what Gutenberg writes), so
	 * Ctrl+V anywhere in the editor pastes the blocks. navigator.clipboard only
	 * exists on https / localhost, so plain-http dev sites (*.local) use a
	 * one-off copy command during the menu click instead.
	 */
	function copyToSystem( html ) {
		var fallback = function () {
			var handler = function ( e ) {
				e.clipboardData.setData( 'text/plain', html );
				e.clipboardData.setData( 'text/html', html );
				e.preventDefault();
			};
			copyingToSystem = true;
			document.addEventListener( 'copy', handler, true );
			try {
				document.execCommand( 'copy' );
			} catch ( err ) {} // eslint-disable-line no-empty
			document.removeEventListener( 'copy', handler, true );
			copyingToSystem = false;
		};
		if ( window.isSecureContext && window.navigator.clipboard && window.navigator.clipboard.writeText ) {
			window.navigator.clipboard.writeText( html ).catch( fallback );
		} else {
			fallback();
		}
	}

	function copy( id ) {
		var html = wp.blocks.serialize( [ be().getBlock( id ) ] );
		store( html );
		copyToSystem( html );
	}

	function allAllowed( blocks, root ) {
		return blocks.length > 0 && blocks.every( function ( b ) {
			return be().canInsertBlockType( b.name, root || undefined );
		} );
	}

	/** Where a paste lands: inside a clicked container, else after the block (climbing until allowed). */
	function pasteTarget( id, blocks ) {
		var s = be();
		if ( s.getBlockName( id ) === CONTAINER && blocks.every( function ( b ) { return b.name !== CONTAINER; } ) && allAllowed( blocks, id ) ) {
			return { root: id, index: s.getBlockOrder( id ).length };
		}
		var cur = id;
		while ( cur ) {
			var root = s.getBlockRootClientId( cur ) || '';
			if ( allAllowed( blocks, root ) ) {
				return { root: root, index: s.getBlockIndex( cur ) + 1 };
			}
			cur = root || null;
		}
		return null;
	}

	function paste( id, blocks ) {
		blocks = blocks || readClipboard();
		var t = pasteTarget( id, blocks );
		if ( t ) {
			dispatch().insertBlocks( blocks, t.index, t.root || undefined );
		}
		return !! t;
	}

	/* ---------------------------------------------------------------- style */

	// ShelfGrid blocks keep every setting in its own attribute; their styling is the
	// controls on the Layout / Style / Advanced tabs (schema from window.shelfgridBC).
	var ShelfGrid_STYLE_TABS = [ 'layout', 'style', 'advanced' ];
	var ShelfGrid_STYLE_SKIP = [ '_id', '_css_id', '_container' ];

	function shelfgridSchema( name ) {
		var data = window.shelfgridBC;
		return data && data.blocks && data.blocks[ name ] ? data.blocks[ name ] : null;
	}

	function styleKeysFor( name ) {
		var type = wp.blocks.getBlockType( name );
		var attrs = ( type && type.attributes ) || {};
		var schema = CONTAINER === name ? null : shelfgridSchema( name );
		if ( schema ) {
			return Object.keys( schema.controls || {} ).filter( function ( k ) {
				var c = schema.controls[ k ];
				return ShelfGrid_STYLE_TABS.indexOf( c.tab ) !== -1 && ShelfGrid_STYLE_SKIP.indexOf( k ) === -1 && 'hidden' !== c.type && Object.prototype.hasOwnProperty.call( attrs, k );
			} );
		}
		if ( CONTAINER === name ) {
			return Object.keys( attrs ).filter( function ( k ) {
				return CONTAINER_KEEP.indexOf( k ) === -1;
			} );
		}
		return STYLE_KEYS.filter( function ( k ) {
			return Object.prototype.hasOwnProperty.call( attrs, k );
		} );
	}

	/** Attributes Paste style would set on this block, or null when it does not apply. */
	function pasteStyleAttrs( id ) {
		var src = readClipboard();
		if ( 1 !== src.length ) {
			return null;
		}
		src = src[ 0 ];
		var name = be().getBlockName( id );
		if ( ( CONTAINER === name ) !== ( CONTAINER === src.name ) ) {
			return null; // Container <-> container only; core blocks share block-support styles.
		}
		if ( ( shelfgridSchema( name ) || shelfgridSchema( src.name ) ) && name !== src.name ) {
			return null; // Other ShelfGrid blocks: same block type only (their settings are block-specific).
		}
		var keys = styleKeysFor( name );
		if ( ! keys.length ) {
			return null;
		}
		var type = wp.blocks.getBlockType( name );
		var out = {};
		keys.forEach( function ( k ) {
			// A setting the source left unset goes back to its default, so the target matches exactly.
			out[ k ] = undefined !== src.attributes[ k ] ? src.attributes[ k ] : ( type.attributes[ k ] ? type.attributes[ k ].default : undefined );
		} );
		return out;
	}

	/** Attributes Reset style would set, or null when nothing would change. */
	function resetStyleAttrs( id ) {
		var s = be();
		var name = s.getBlockName( id );
		var type = wp.blocks.getBlockType( name );
		var current = s.getBlockAttributes( id ) || {};
		var out = {};
		var changes = false;
		styleKeysFor( name ).forEach( function ( k ) {
			var def = type.attributes[ k ] ? type.attributes[ k ].default : undefined;
			out[ k ] = def;
			if ( JSON.stringify( current[ k ] ) !== JSON.stringify( def ) ) {
				changes = true;
			}
		} );
		return changes ? out : null;
	}

	/* ----------------------------------------------------------------- menu */

	function groupsFor( id ) {
		var s = be();
		var name = s.getBlockName( id );
		var type = wp.blocks.getBlockType( name );
		var title = type && type.title ? type.title : __( 'Block' );
		var root = s.getBlockRootClientId( id ) || undefined;
		var clip = readClipboard();
		var pasteAt = clip.length ? pasteTarget( id, clip ) : null;
		var styleAttrs = pasteStyleAttrs( id );
		var resetAttrs = resetStyleAttrs( id );
		var canRemove = ! s.canRemoveBlock || s.canRemoveBlock( id );

		return [
			[
				{ key: 'edit', label: sprintf( __( 'Edit %s' ), title ), run: function () { api.act( 'edit', id ); } },
				{ key: 'duplicate', label: __( 'Duplicate' ), shortcut: SHORTCUTS.duplicate, enabled: s.canInsertBlockType( name, root ), run: function () { api.act( 'duplicate', id ); } }
			],
			[
				{ key: 'cut', label: __( 'Cut' ), shortcut: SHORTCUTS.cut, enabled: canRemove, run: function () { copy( id ); api.act( 'remove', id ); } },
				{ key: 'copy', label: __( 'Copy' ), shortcut: SHORTCUTS.copy, run: function () { copy( id ); } },
				{ key: 'paste', label: __( 'Paste' ), shortcut: SHORTCUTS.paste, enabled: !! pasteAt, run: function () { paste( id ); } },
				{ key: 'paste-style', label: __( 'Paste style' ), shortcut: SHORTCUTS.pasteStyle, enabled: !! styleAttrs, run: function () { dispatch().updateBlockAttributes( id, styleAttrs ); } },
				{ key: 'reset-style', label: __( 'Reset style' ), enabled: !! resetAttrs, run: function () { dispatch().updateBlockAttributes( id, resetAttrs ); } }
			],
			[
				{
					key: 'structure',
					label: __( 'Structure' ),
					shortcut: SHORTCUTS.structure,
					run: function () {
						dispatch().selectBlock( id );
						var editor = wp.data.dispatch( 'core/editor' );
						if ( editor && editor.setIsListViewOpened ) {
							editor.setIsListViewOpened( true );
						}
					}
				}
			],
			[
				{ key: 'delete', label: __( 'Delete' ), shortcut: SHORTCUTS.remove, enabled: canRemove, run: function () { api.act( 'remove', id ); } }
			]
		];
	}

	function open( id, x, y, fromDoc ) {
		close();
		menuDoc = fromDoc;
		menu = document.createElement( 'div' );
		menu.className = 'shelfgrid-cm';
		menu.setAttribute( 'role', 'menu' );
		menu.setAttribute( 'data-block', id );

		groupsFor( id ).forEach( function ( items ) {
			var group = document.createElement( 'div' );
			group.className = 'shelfgrid-cm__group';
			items.forEach( function ( item ) {
				var enabled = false !== item.enabled;
				var btn = document.createElement( 'button' );
				btn.type = 'button';
				btn.tabIndex = -1;
				btn.className = 'shelfgrid-cm__item shelfgrid-cm__item--' + item.key + ( enabled ? '' : ' is-disabled' );
				btn.setAttribute( 'role', 'menuitem' );
				btn.setAttribute( 'data-action', item.key );
				if ( ! enabled ) {
					btn.setAttribute( 'aria-disabled', 'true' );
				}
				var label = document.createElement( 'span' );
				label.className = 'shelfgrid-cm__title';
				label.textContent = item.label;
				btn.appendChild( label );
				if ( item.shortcut ) {
					var sc = document.createElement( 'span' );
					sc.className = 'shelfgrid-cm__shortcut';
					sc.textContent = item.shortcut;
					btn.appendChild( sc );
				}
				btn.addEventListener( 'click', function ( e ) {
					e.preventDefault();
					activate( btn );
				} );
				btn.addEventListener( 'mouseenter', function () {
					highlight( btn );
				} );
				btn.__shelfgridRun = enabled ? item.run : null;
				group.appendChild( btn );
			} );
			menu.appendChild( group );
		} );

		// Keep focus where it is (the canvas): clicking an item must not blur it.
		menu.addEventListener( 'mousedown', function ( e ) {
			e.preventDefault();
		} );
		menu.addEventListener( 'contextmenu', function ( e ) {
			e.preventDefault();
		} );
		document.body.appendChild( menu );

		// Keep it on screen: flip left / up when it would overflow.
		var w = menu.offsetWidth;
		var h = menu.offsetHeight;
		var vw = document.documentElement.clientWidth;
		var vh = document.documentElement.clientHeight;
		menu.style.left = Math.max( 4, x + w > vw - 4 ? x - w : x ) + 'px';
		menu.style.top = Math.max( 4, y + h > vh - 4 ? y - h : y ) + 'px';

		document.addEventListener( 'mousedown', onOutside, true );
		document.addEventListener( 'keydown', onKey, true );
		window.addEventListener( 'resize', close );
		window.addEventListener( 'blur', close );
		if ( menuDoc && menuDoc !== document ) {
			menuDoc.addEventListener( 'mousedown', close, true );
			menuDoc.addEventListener( 'keydown', onKey, true );
			menuDoc.addEventListener( 'scroll', close, true );
		} else {
			document.addEventListener( 'scroll', close, true );
		}
	}

	function close() {
		if ( ! menu ) {
			return;
		}
		menu.remove();
		menu = null;
		document.removeEventListener( 'mousedown', onOutside, true );
		document.removeEventListener( 'keydown', onKey, true );
		document.removeEventListener( 'scroll', close, true );
		window.removeEventListener( 'resize', close );
		window.removeEventListener( 'blur', close );
		if ( menuDoc && menuDoc !== document ) {
			menuDoc.removeEventListener( 'mousedown', close, true );
			menuDoc.removeEventListener( 'keydown', onKey, true );
			menuDoc.removeEventListener( 'scroll', close, true );
		}
		menuDoc = null;
	}

	function onOutside( e ) {
		if ( menu && ! menu.contains( e.target ) ) {
			close();
		}
	}

	function highlight( btn ) {
		Array.prototype.forEach.call( menu.querySelectorAll( '.shelfgrid-cm__item.is-active' ), function ( el ) {
			el.classList.remove( 'is-active' );
		} );
		if ( btn ) {
			btn.classList.add( 'is-active' );
		}
	}

	function activate( btn ) {
		var run = btn && btn.__shelfgridRun;
		if ( ! run ) {
			return; // Disabled item.
		}
		close();
		run();
	}

	/** Keys while open (focus stays in the canvas, so listen there and here). */
	function onKey( e ) {
		if ( ! menu ) {
			return;
		}
		var items = Array.prototype.slice.call( menu.querySelectorAll( '.shelfgrid-cm__item:not(.is-disabled)' ) );
		var i = items.indexOf( menu.querySelector( '.shelfgrid-cm__item.is-active' ) );
		var handled = true;
		if ( [ 'Shift', 'Control', 'Alt', 'Meta' ].indexOf( e.key ) > -1 ) {
			return; // A lone modifier neither acts nor closes.
		}
		if ( 'Escape' === e.key || 'Tab' === e.key ) {
			close();
		} else if ( 'ArrowDown' === e.key ) {
			highlight( items[ ( i + 1 ) % items.length ] );
		} else if ( 'ArrowUp' === e.key ) {
			highlight( items[ i < 1 ? items.length - 1 : i - 1 ] );
		} else if ( 'Home' === e.key || 'End' === e.key ) {
			highlight( items[ 'Home' === e.key ? 0 : items.length - 1 ] );
		} else if ( 'Enter' === e.key || ' ' === e.key ) {
			if ( i > -1 ) {
				activate( items[ i ] );
			} else {
				handled = false;
			}
		} else {
			handled = false;
		}
		if ( handled ) {
			e.preventDefault();
			e.stopPropagation();
		} else {
			close(); // Typing anything else goes back to the canvas.
		}
	}

	/* -------------------------------------------------------------- canvas */

	function editableFor( d, el ) {
		var editable = el.closest( '[contenteditable="true"]' );
		var active = d.activeElement;
		return !! ( editable && active && ( editable === active || editable.contains( active ) ) );
	}

	function bind( d ) {
		if ( bound.has( d ) ) {
			return;
		}
		bound.add( d );

		// Before the browser moves focus: remember whether this text was being edited.
		d.addEventListener( 'mousedown', function ( e ) {
			if ( 2 === e.button ) {
				var t = e.target.nodeType === 1 ? e.target : e.target.parentElement;
				editingAtDown = !! t && editableFor( d, t );
			}
		}, true );

		d.addEventListener( 'contextmenu', function ( e ) {
			var t = e.target.nodeType === 1 ? e.target : e.target.parentElement;
			if ( ! t || e.shiftKey || editingAtDown ) {
				editingAtDown = false;
				return; // Browser menu: Shift held, or right-click inside text being edited.
			}
			var id = api.blockIdFor( t );
			if ( ! id ) {
				return;
			}
			e.preventDefault();
			e.stopPropagation();
			var frame = d.defaultView.frameElement;
			var off = frame && d !== document ? frame.getBoundingClientRect() : { left: 0, top: 0 };
			open( id, e.clientX + off.left, e.clientY + off.top, d );
		} );
	}

	/* ------------------------------------------------------------ keyboard */

	/**
	 * Gutenberg re-dispatches canvas key events on the editor page, targeted at
	 * the iframe. The canvas listener already had its turn (and left the key
	 * alone on purpose, e.g. Delete with the caret in text), so the copy must
	 * be ignored or it would act without seeing the canvas focus.
	 */
	function forwardedFromCanvas( e ) {
		var d = api.getDoc();
		return !! ( d && d !== document && d.defaultView && e.target === d.defaultView.frameElement );
	}

	/** Caret (or a text selection) inside editable text, as opposed to a whole block being selected. */
	function editingText( d ) {
		var a = d.activeElement;
		return !! ( a && a.isContentEditable && ! be().hasMultiSelection() );
	}

	function onCopy( e ) {
		if ( copyingToSystem || forwardedFromCanvas( e ) ) {
			return;
		}
		var d = e.target.ownerDocument || document;
		var ids = be().getSelectedBlockClientIds();
		if ( ! ids.length ) {
			return;
		}
		if ( editingText( d ) ) {
			var sel = d.getSelection();
			if ( sel && ! sel.isCollapsed ) {
				return; // Copying text, not the block.
			}
		}
		// Gutenberg writes the system clipboard; keep our copy in step.
		store( wp.blocks.serialize( ids.map( function ( id ) {
			return be().getBlock( id );
		} ) ) );
	}

	/** Ctrl/⌘+X on selected block(s): both clipboards, then remove them (one undo step). */
	function onCut( e ) {
		if ( copyingToSystem || forwardedFromCanvas( e ) ) {
			return;
		}
		var d = e.target.ownerDocument || document;
		var s = be();
		var ids = s.getSelectedBlockClientIds();
		if ( ! ids.length || editingText( d ) ) {
			return; // Caret in text: cut text as usual.
		}
		if ( s.canRemoveBlocks && ! s.canRemoveBlocks( ids ) ) {
			return; // Locked blocks.
		}
		var html = wp.blocks.serialize( ids.map( function ( id ) {
			return s.getBlock( id );
		} ) );
		store( html );
		if ( e.clipboardData ) {
			e.clipboardData.setData( 'text/plain', html );
			e.clipboardData.setData( 'text/html', html );
		}
		e.preventDefault();
		e.stopPropagation();
		dispatch().removeBlocks( ids );
	}

	function onPaste( e ) {
		if ( forwardedFromCanvas( e ) ) {
			return;
		}
		var d = e.target.ownerDocument || document;
		var ids = be().getSelectedBlockClientIds();
		if ( ! ids.length || editingText( d ) ) {
			return;
		}
		var data = e.clipboardData;
		var text = data ? data.getData( 'text/plain' ) : '';
		var html = data ? data.getData( 'text/html' ) : '';
		var blocks = parseMarkup( text );
		if ( ! blocks.length ) {
			blocks = parseMarkup( html );
		}
		if ( ! blocks.length && ! text && ! html ) {
			blocks = readClipboard(); // Nothing on the system clipboard: use the stored copy.
		}
		if ( ! blocks.length ) {
			return; // Not blocks (plain text, images…): Gutenberg handles it.
		}
		e.preventDefault();
		e.stopPropagation();
		paste( ids[ ids.length - 1 ], blocks );
	}

	/**
	 * Ctrl/⌘+D (Elementor's Duplicate, the browser's bookmark key) with block(s)
	 * selected. Works with the caret in block text (no text meaning to keep);
	 * left alone in form fields / editable UI outside the canvas, e.g. the
	 * settings sidebar.
	 */
	/** A form field anywhere, or editable UI outside the canvas (settings sidebar, title bar…). */
	function inFormField( t ) {
		if ( ! t || ! t.closest ) {
			return false;
		}
		if ( t.closest( 'input, textarea, select' ) ) {
			return true;
		}
		return t.ownerDocument === document && t.isContentEditable && ! ( api.getDoc() === document && t.closest( '.editor-styles-wrapper' ) );
	}

	function onDuplicateKey( e ) {
		if ( inFormField( e.target ) ) {
			return;
		}
		var ids = be().getSelectedBlockClientIds();
		if ( ! ids.length ) {
			return;
		}
		e.preventDefault(); // No bookmark dialog.
		e.stopPropagation();
		dispatch().duplicateBlocks( ids );
	}

	/**
	 * Delete (Elementor's ⌦; fn+⌫ on a Mac) removes the selected block(s) when
	 * the caret is not in text (there it deletes the next character) and focus
	 * is not in a form field.
	 */
	function onDeleteKey( e ) {
		var t = e.target;
		if ( inFormField( t ) || editingText( t.ownerDocument || document ) ) {
			return;
		}
		var s = be();
		var ids = s.getSelectedBlockClientIds();
		if ( ! ids.length || ( s.canRemoveBlocks && ! s.canRemoveBlocks( ids ) ) ) {
			return;
		}
		e.preventDefault();
		e.stopPropagation();
		dispatch().removeBlocks( ids );
	}

	function onKeyDown( e ) {
		if ( forwardedFromCanvas( e ) ) {
			return;
		}
		var mod = isMac ? e.metaKey : e.ctrlKey;
		if ( mod && ! e.shiftKey && ! e.altKey && 'd' === String( e.key ).toLowerCase() ) {
			onDuplicateKey( e );
			return;
		}
		if ( 'Delete' === e.key && ! e.ctrlKey && ! e.metaKey && ! e.altKey && ! e.shiftKey ) {
			onDeleteKey( e );
			return;
		}
		if ( ! mod || ! e.shiftKey || e.altKey || 'v' !== String( e.key ).toLowerCase() ) {
			return;
		}
		var d = e.target.ownerDocument || document;
		if ( editingText( d ) ) {
			return; // Ctrl+Shift+V in text: paste as plain text.
		}
		var applied = false;
		be().getSelectedBlockClientIds().forEach( function ( id ) {
			var attrs = pasteStyleAttrs( id );
			if ( attrs ) {
				dispatch().updateBlockAttributes( id, attrs );
				applied = true;
			}
		} );
		if ( applied ) {
			e.preventDefault(); // No paste event after it.
			e.stopPropagation();
		}
	}

	var keysBound = new WeakSet();

	/** Clipboard keys: the canvas (blocks selected there) and the editor page (e.g. List View). */
	function bindKeys( d ) {
		if ( keysBound.has( d ) ) {
			return;
		}
		keysBound.add( d );
		d.addEventListener( 'copy', onCopy, true );
		d.addEventListener( 'cut', onCut, true );
		d.addEventListener( 'paste', onPaste, true );
		d.addEventListener( 'keydown', onKeyDown, true );
	}

	api.onAttach( function ( d ) {
		bind( d );
		bindKeys( d );
	} );
	bindKeys( document );
} )( window.wp );
