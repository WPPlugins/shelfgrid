/**
 * Elementor-style hover overlay for the block editor.
 *
 * One fixed layer is added to the editor canvas document (the iframe's, or the
 * admin page's when the editor is not iframed). Hovering a block draws:
 *   - its outline + a pencil button (any block that is not a container);
 *     Duplicate / Delete slide out of the pencil handle on hover,
 *   - the outline + handle of every container around it (top level: pink tab
 *     with Add / Edit / Delete; nested: grey dashed with Edit, Duplicate, Delete).
 * The selected block keeps a 2px outline (containers keep their handle too).
 * Boxes follow their block's rect every animation frame while any is shown.
 *
 * Every Edit handle is also a drag handle (a container's six dots, a block's
 * pencil): press and move to drag, a bar shows the drop position, releasing
 * calls moveBlockToPosition (undoable). A plain click still means "edit".
 */
( function ( wp, config ) {
	if ( ! wp || ! wp.data || ! wp.blocks || ! config ) {
		return;
	}

	var __ = ( wp.i18n && wp.i18n.__ ) || function ( s ) { return s; };
	var CONTAINER = config.container;

	var ICONS = {
		add: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 4h2v16h-2z"/><path d="M4 11h16v2H4z"/></svg>',
		handle: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg>',
		remove: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5.6 4.2 12 10.6l6.4-6.4 1.4 1.4-6.4 6.4 6.4 6.4-1.4 1.4-6.4-6.4-6.4 6.4-1.4-1.4 6.4-6.4-6.4-6.4z"/></svg>',
		duplicate: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3h11a2 2 0 0 1 2 2v11h-2V5H8z"/><path d="M5 7h10a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2zm0 2v10h10V9z"/></svg>',
		pencil: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15.7 3.3a1 1 0 0 1 1.4 0l3.6 3.6a1 1 0 0 1 0 1.4L9 20H4v-5zM6 15.8V18h2.2l8.4-8.4-2.2-2.2z"/></svg>'
	};

	// Handle buttons per box kind: [ action, icon, label ].
	var HANDLES = {
		con: [
			[ 'add', 'add', __( 'Add container below' ) ],
			[ 'edit', 'handle', __( 'Edit container' ) ],
			[ 'duplicate', 'duplicate', __( 'Duplicate container' ) ],
			[ 'remove', 'remove', __( 'Delete container' ) ]
		],
		'con-in': [
			[ 'edit', 'handle', __( 'Edit container' ) ],
			[ 'add', 'add', __( 'Add container after' ) ],
			[ 'duplicate', 'duplicate', __( 'Duplicate container' ) ],
			[ 'remove', 'remove', __( 'Delete container' ) ]
		],
		widget: [
			[ 'edit', 'pencil', __( 'Edit block' ) ],
			[ 'insert', 'add', __( 'Add block after' ) ],
			[ 'duplicate', 'duplicate', __( 'Duplicate block' ) ],
			[ 'remove', 'remove', __( 'Delete block' ) ]
		]
	};

	var doc = null;
	var layer = null;
	var hovered = []; // client ids: innermost block first, then its containers.
	var boxes = {};   // client id -> { el, box, kind }
	var frame = 0;
	var watchedFrames = new WeakSet();
	var clipOrigin = { left: 0, top: 0 };
	var attachCallbacks = []; // shelfgridBCOverlayApi.onAttach(): run for each new canvas document
	var drag = null;           // active drag state, see startDrag()
	var KEEP = {};             // findTarget(): leave the current drop target as is
	var suppressClick = false; // the click that follows a drag is not "edit"

	function blockEditor() {
		return wp.data.select( 'core/block-editor' );
	}

	/* ---------------------------------------------------------- canvas doc */

	function canvasDoc() {
		var iframe = document.querySelector( 'iframe[name="editor-canvas"]' );
		if ( iframe ) {
			if ( ! watchedFrames.has( iframe ) ) {
				watchedFrames.add( iframe );
				iframe.addEventListener( 'load', schedule );
			}
			var d = iframe.contentDocument;
			return d && d.body && d.querySelector( '.is-root-container' ) ? d : null;
		}
		return document.querySelector( '.editor-styles-wrapper .is-root-container' ) ? document : null;
	}

	function attach( d ) {
		if ( doc === d ) {
			return;
		}
		doc = d;
		boxes = {};
		hovered = [];
		if ( ! doc ) {
			layer = null;
			return;
		}
		layer = doc.documentElement.querySelector( ':scope > .shelfgrid-ov' );
		if ( ! layer ) {
			layer = doc.createElement( 'div' );
			layer.className = 'shelfgrid-ov';
			doc.documentElement.appendChild( layer );
		}
		layer.innerHTML = '';
		doc.addEventListener( 'mouseover', onOver, true );
		doc.addEventListener( 'mouseout', onOut, true );
		doc.addEventListener( 'scroll', schedule, true );
		doc.addEventListener( 'click', onLinkClick, true );
		doc.addEventListener( 'auxclick', onLinkClick, true );
		doc.defaultView.addEventListener( 'resize', schedule );
		attachCallbacks.forEach( function ( fn ) {
			fn( doc );
		} );
	}

	/* ---------------------------------------------------------------- links */

	/**
	 * ShelfGrid blocks are previewed from server-rendered markup, so their links are
	 * live <a href> elements and a click would leave the editor. Cancel only the
	 * navigation (also middle-click / Ctrl+click new tabs): the event still
	 * propagates, so the click selects the block as usual. Links inside text
	 * being edited (core rich text) are left to Gutenberg.
	 */
	function onLinkClick( event ) {
		var target = event.target;
		if ( target && target.nodeType !== 1 ) {
			target = target.parentElement;
		}
		var link = target && target.closest ? target.closest( 'a[href]' ) : null;
		if ( ! link || link.closest( '[contenteditable="true"]' ) ) {
			return;
		}
		var block = link.closest( '[data-type]' );
		if ( block && 0 === String( block.getAttribute( 'data-type' ) ).indexOf( 'shelfgrid/' ) ) {
			event.preventDefault();
		}
	}

	/* ------------------------------------------------------------- hovering */

	function onOver( event ) {
		var target = event.target;
		if ( target.nodeType !== 1 ) {
			target = target.parentElement;
		}
		if ( drag || ! target || ! target.closest || target.closest( '.shelfgrid-ov' ) ) {
			return; // Dragging, or on our own handles: keep the current hover.
		}
		var next = chainFor( target );
		if ( next.join() !== hovered.join() ) {
			hovered = next;
			schedule();
		}
	}

	function onOut( event ) {
		if ( ! event.relatedTarget && hovered.length ) {
			hovered = [];
			schedule();
		}
	}

	/** Innermost block (unless it is a container) + every container around it. */
	function chainFor( el ) {
		var ids = [];
		var block = el.closest( '.is-root-container [data-block]' );
		if ( block && block.getAttribute( 'data-type' ) !== CONTAINER ) {
			ids.push( block.getAttribute( 'data-block' ) );
		}
		var con = block ? block.closest( '[data-type="' + CONTAINER + '"]' ) : null;
		while ( con ) {
			ids.push( con.getAttribute( 'data-block' ) );
			con = con.parentElement ? con.parentElement.closest( '[data-type="' + CONTAINER + '"]' ) : null;
		}
		return ids;
	}

	/* ------------------------------------------------------------ rendering */

	function kindOf( el ) {
		if ( el.getAttribute( 'data-type' ) !== CONTAINER ) {
			return 'widget';
		}
		return el.parentElement && el.parentElement.closest( '[data-type="' + CONTAINER + '"]' ) ? 'con-in' : 'con';
	}

	function makeBox( id, kind ) {
		var box = doc.createElement( 'div' );
		box.className = 'shelfgrid-ov__box shelfgrid-ov__box--' + kind;
		box.setAttribute( 'data-id', id );
		var handle = doc.createElement( 'div' );
		handle.className = 'shelfgrid-ov__handle shelfgrid-ov__handle--' + kind;
		HANDLES[ kind ].forEach( function ( spec ) {
			var btn = doc.createElement( 'button' );
			btn.type = 'button';
			btn.tabIndex = -1;
			btn.className = 'shelfgrid-ov__btn shelfgrid-ov__btn--' + spec[ 0 ];
			btn.title = spec[ 2 ];
			btn.setAttribute( 'aria-label', spec[ 2 ] );
			btn.innerHTML = ICONS[ spec[ 1 ] ];
			// Keep focus / selection where they are; act on click.
			btn.addEventListener( 'mousedown', function ( e ) {
				e.preventDefault();
				e.stopPropagation();
			} );
			btn.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				e.stopPropagation();
				if ( suppressClick ) {
					suppressClick = false;
					return;
				}
				act( spec[ 0 ], id );
			} );
			if ( 'edit' === spec[ 0 ] ) {
				btn.classList.add( 'is-drag-handle' );
				btn.title = spec[ 2 ] + ' / ' + __( 'drag to move' );
				btn.addEventListener( 'pointerdown', function ( e ) {
					startDrag( e, id, btn );
				} );
			}
			handle.appendChild( btn );
		} );
		box.appendChild( handle );
		layer.appendChild( box );
		return box;
	}

	function render() {
		frame = 0;
		attach( canvasDoc() );
		if ( ! doc || ! layer || drag ) {
			return; // While dragging the boxes stay frozen (hidden) under the drag UI.
		}

		var be = blockEditor();
		var busy = be.isTyping() || ( be.isDraggingBlocks && be.isDraggingBlocks() );
		var selected = be.getSelectedBlockClientId();
		var want = {};
		if ( ! busy ) {
			hovered.forEach( function ( id ) {
				want[ id ] = { hovered: true, selected: id === selected };
			} );
		}
		if ( selected ) {
			want[ selected ] = want[ selected ] || { hovered: false, selected: true };
			want[ selected ].selected = true;
		}

		// Clip boxes to the visible canvas (matters when the editor is not iframed).
		var view = doc.defaultView;
		var wrapper = doc.querySelector( '.editor-styles-wrapper' );
		var clip = wrapper ? wrapper.getBoundingClientRect() : { left: 0, top: 0, right: view.innerWidth, bottom: view.innerHeight };
		var cl = Math.max( 0, clip.left );
		var ct = Math.max( 0, clip.top );
		var cw = Math.max( 0, Math.min( view.innerWidth, clip.right ) - cl );
		var ch = Math.max( 0, Math.min( view.innerHeight, clip.bottom ) - ct );
		clipOrigin = { left: cl, top: ct };
		setStyle( layer, 'shelfgrid-clip', cl + ',' + ct + ',' + cw + ',' + ch, { left: cl + 'px', top: ct + 'px', width: cw + 'px', height: ch + 'px', right: 'auto', bottom: 'auto' } );

		Object.keys( boxes ).forEach( function ( id ) {
			if ( ! want[ id ] || ! boxes[ id ].el.isConnected ) {
				boxes[ id ].box.remove();
				delete boxes[ id ];
			}
		} );

		var active = false;
		Object.keys( want ).forEach( function ( id ) {
			var el = doc.querySelector( '[data-block="' + id + '"]' );
			if ( ! el ) {
				return;
			}
			var kind = kindOf( el );
			var entry = boxes[ id ];
			if ( ! entry || entry.kind !== kind || entry.el !== el ) {
				if ( entry ) {
					entry.box.remove();
				}
				entry = boxes[ id ] = { el: el, kind: kind, box: makeBox( id, kind ) };
			}
			var r = el.getBoundingClientRect();
			var box = entry.box;
			box.classList.toggle( 'is-selected', !! want[ id ].selected );
			box.classList.toggle( 'is-hovered', !! want[ id ].hovered );
			box.classList.toggle( 'is-flush-top', r.top - ct < 26 );
			setStyle( box, 'shelfgrid-rect', [ r.left, r.top, r.width, r.height ].join(), {
				left: ( r.left - cl ) + 'px',
				top: ( r.top - ct ) + 'px',
				width: r.width + 'px',
				height: r.height + 'px'
			} );
			active = true;
		} );

		// Follow layout changes (typing, style edits, scrolling) while shown.
		if ( active ) {
			schedule();
		}
	}

	function setStyle( node, key, sig, styles ) {
		if ( node[ key ] === sig ) {
			return;
		}
		node[ key ] = sig;
		Object.keys( styles ).forEach( function ( p ) {
			node.style[ p ] = styles[ p ];
		} );
	}

	function schedule() {
		if ( ! frame ) {
			frame = window.requestAnimationFrame( render );
		}
	}

	/* ----------------------------------------------------------------- drag */

	function startDrag( e, id, btn ) {
		if ( e.button !== 0 || drag ) {
			return;
		}
		var be = blockEditor();
		if ( be.canMoveBlock && ! be.canMoveBlock( id ) ) {
			return;
		}
		drag = { id: id, name: be.getBlockName( id ), btn: btn, x0: e.clientX, y0: e.clientY, x: e.clientX, y: e.clientY, active: false, target: null, speed: 0, scrolling: 0 };
		try {
			btn.setPointerCapture( e.pointerId );
		} catch ( err ) {} // eslint-disable-line no-empty
		btn.addEventListener( 'pointermove', onDragMove );
		btn.addEventListener( 'pointerup', onDragEnd );
		btn.addEventListener( 'pointercancel', endDrag );
		keyTargets().forEach( function ( t ) {
			t.addEventListener( 'keydown', onDragKey, true );
		} );
	}

	function keyTargets() {
		return doc === document ? [ document ] : [ doc, document ];
	}

	function onDragMove( e ) {
		if ( ! drag || drag.cancelled ) {
			return;
		}
		drag.x = e.clientX;
		drag.y = e.clientY;
		if ( ! drag.active ) {
			if ( Math.abs( drag.x - drag.x0 ) + Math.abs( drag.y - drag.y0 ) < 5 ) {
				return;
			}
			beginDrag();
		}
		updateDrop();
		autoScroll();
	}

	function beginDrag() {
		drag.active = true;
		drag.source = doc.querySelector( '[data-block="' + drag.id + '"]' );
		if ( drag.source ) {
			drag.source.classList.add( 'shelfgrid-ov-drag-source' );
		}
		layer.classList.add( 'is-dragging' );
		doc.documentElement.classList.add( 'shelfgrid-ov-dragging' );

		drag.bar = doc.createElement( 'div' );
		drag.bar.className = 'shelfgrid-ov__drop';
		drag.ghost = doc.createElement( 'div' );
		drag.ghost.className = 'shelfgrid-ov__ghost';
		var type = wp.blocks.getBlockType( drag.name );
		var label = doc.createElement( 'span' );
		label.textContent = type && type.title ? type.title : __( 'Block' );
		drag.ghost.innerHTML = ICONS.handle;
		drag.ghost.appendChild( label );
		layer.appendChild( drag.bar );
		layer.appendChild( drag.ghost );
	}

	function updateDrop() {
		var t = findTarget( drag.x, drag.y );
		if ( KEEP !== t ) {
			drag.target = t && ! isNoop( t ) ? t : null;
		}
		drawBar( drag.target );
		drag.ghost.style.left = ( drag.x - clipOrigin.left + 14 ) + 'px';
		drag.ghost.style.top = ( drag.y - clipOrigin.top + 14 ) + 'px';
	}

	/** Does this list lay its children out side by side (flex row or grid)? */
	function horizontal( host ) {
		if ( ! host ) {
			return false;
		}
		var cs = doc.defaultView.getComputedStyle( host );
		return cs.display.indexOf( 'grid' ) > -1 || ( cs.display.indexOf( 'flex' ) > -1 && cs.flexDirection.indexOf( 'row' ) === 0 );
	}

	function allowedIn( rootId ) {
		var be = blockEditor();
		if ( rootId && ( rootId === drag.id || be.getBlockParents( rootId ).indexOf( drag.id ) > -1 ) ) {
			return false; // Never inside itself.
		}
		return be.canInsertBlockType( drag.name, rootId || undefined );
	}

	/** Drop before / after a block, in that block's own list. */
	function siblingTarget( block, side ) {
		var be = blockEditor();
		var bid = block.getAttribute( 'data-block' );
		var root = be.getBlockRootClientId( bid ) || '';
		if ( ! allowedIn( root ) ) {
			return null;
		}
		var index = be.getBlockIndex( bid ) + ( 'after' === side ? 1 : 0 );
		return { root: root, index: index, el: block, side: side, horiz: horizontal( block.parentElement ) };
	}

	/** Drop inside a list (a container, or the root), next to the nearest child. */
	function insideTarget( rootId, ownerEl, x, y ) {
		if ( ! allowedIn( rootId ) ) {
			return null;
		}
		var host = rootId ? ( ownerEl.querySelector( ':scope > .shelfgrid-econ-inner' ) || ownerEl ) : ownerEl;
		var horiz = horizontal( host );
		var order = blockEditor().getBlockOrder( rootId );
		var best = null;
		order.forEach( function ( cid, i ) {
			var el = doc.querySelector( '[data-block="' + cid + '"]' );
			if ( ! el ) {
				return;
			}
			var r = el.getBoundingClientRect();
			var dx = Math.max( r.left - x, 0, x - r.right );
			var dy = Math.max( r.top - y, 0, y - r.bottom );
			var dist = dx * dx + dy * dy;
			if ( ! best || dist < best.dist ) {
				best = { dist: dist, el: el, i: i, r: r };
			}
		} );
		if ( ! best ) {
			return { root: rootId, index: 0, empty: ownerEl };
		}
		var before = horiz ? x < best.r.left + best.r.width / 2 : y < best.r.top + best.r.height / 2;
		return { root: rootId, index: best.i + ( before ? 0 : 1 ), el: best.el, side: before ? 'before' : 'after', horiz: horiz };
	}

	function findTarget( x, y ) {
		var rootEl = doc.querySelector( '.is-root-container' );
		var hit = doc.elementFromPoint( x, y );
		if ( ! hit ) {
			return KEEP; // Pointer left the canvas: keep the last drop position.
		}
		if ( ! rootEl || ( ! hit.closest( '.editor-styles-wrapper' ) && hit !== doc.documentElement ) ) {
			return null;
		}
		var block = hit.closest( '.is-root-container [data-block]' );
		if ( block && drag.source && drag.source.contains( block ) ) {
			block = drag.source; // Over the dragged container itself.
		}

		while ( block ) {
			var bid = block.getAttribute( 'data-block' );
			var t = null;
			if ( block.getAttribute( 'data-type' ) === CONTAINER && bid !== drag.id ) {
				// Near the leading / trailing edge: next to it; otherwise into it.
				var r = block.getBoundingClientRect();
				var horiz = horizontal( block.parentElement );
				var edge = Math.min( 14, ( horiz ? r.width : r.height ) / 4 );
				var pos = horiz ? x : y;
				var start = horiz ? r.left : r.top;
				var end = horiz ? r.right : r.bottom;
				if ( pos - start < edge ) {
					t = siblingTarget( block, 'before' );
				} else if ( end - pos < edge ) {
					t = siblingTarget( block, 'after' );
				} else {
					t = insideTarget( bid, block, x, y );
				}
			} else {
				var br = block.getBoundingClientRect();
				var before = horizontal( block.parentElement ) ? x < br.left + br.width / 2 : y < br.top + br.height / 2;
				t = siblingTarget( block, before ? 'before' : 'after' );
			}
			if ( t ) {
				return t;
			}
			// Not allowed at this level: try the parent's list.
			block = block.parentElement ? block.parentElement.closest( '.is-root-container [data-block]' ) : null;
		}
		return insideTarget( '', rootEl, x, y );
	}

	/** Dropping right before / after itself changes nothing. */
	function isNoop( t ) {
		var be = blockEditor();
		var from = be.getBlockRootClientId( drag.id ) || '';
		var idx = be.getBlockIndex( drag.id );
		return t.root === from && ( t.index === idx || t.index === idx + 1 );
	}

	function drawBar( t ) {
		var bar = drag.bar;
		if ( ! t ) {
			bar.style.display = 'none';
			return;
		}
		var ox = clipOrigin.left;
		var oy = clipOrigin.top;
		var r;
		bar.style.display = 'block';
		if ( t.empty ) {
			r = t.empty.getBoundingClientRect();
			bar.className = 'shelfgrid-ov__drop is-into';
			Object.assign( bar.style, { left: ( r.left - ox ) + 'px', top: ( r.top - oy ) + 'px', width: r.width + 'px', height: r.height + 'px' } );
			return;
		}
		r = t.el.getBoundingClientRect();
		bar.className = 'shelfgrid-ov__drop';
		if ( t.horiz ) {
			var x = 'before' === t.side ? r.left : r.right;
			Object.assign( bar.style, { left: ( x - ox - 3 ) + 'px', top: ( r.top - oy ) + 'px', width: '6px', height: r.height + 'px' } );
		} else {
			var y = 'before' === t.side ? r.top : r.bottom;
			Object.assign( bar.style, { left: ( r.left - ox ) + 'px', top: ( y - oy - 3 ) + 'px', width: r.width + 'px', height: '6px' } );
		}
	}

	function scroller() {
		return doc === document ? document.querySelector( '.interface-interface-skeleton__content' ) : doc.defaultView;
	}

	/** Scroll the canvas while the pointer is near its top / bottom edge. */
	function autoScroll() {
		var sc = scroller();
		if ( ! sc ) {
			return;
		}
		var h = doc === document ? sc.getBoundingClientRect() : { top: 0, bottom: doc.defaultView.innerHeight };
		var zone = 60;
		var speed = 0;
		if ( drag.y < h.top + zone ) {
			speed = -Math.ceil( ( h.top + zone - drag.y ) / 4 );
		} else if ( drag.y > h.bottom - zone ) {
			speed = Math.ceil( ( drag.y - ( h.bottom - zone ) ) / 4 );
		}
		drag.speed = speed;
		if ( speed && ! drag.scrolling ) {
			var step = function () {
				if ( ! drag || ! drag.active || ! drag.speed ) {
					if ( drag ) {
						drag.scrolling = 0;
					}
					return;
				}
				sc.scrollBy( 0, drag.speed );
				updateDrop();
				drag.scrolling = window.requestAnimationFrame( step );
			};
			drag.scrolling = window.requestAnimationFrame( step );
		}
	}

	function swallowNextClick() {
		suppressClick = true;
		window.setTimeout( function () {
			suppressClick = false;
		}, 0 );
	}

	function onDragEnd() {
		if ( ! drag ) {
			return;
		}
		var d = drag;
		if ( d.active ) {
			swallowNextClick();
			if ( d.target && ! d.cancelled ) {
				var be = blockEditor();
				var from = be.getBlockRootClientId( d.id ) || '';
				var index = d.target.index;
				if ( d.target.root === from && be.getBlockIndex( d.id ) < index ) {
					index -= 1; // The reducer removes the block before inserting it.
				}
				wp.data.dispatch( 'core/block-editor' ).moveBlockToPosition( d.id, from, d.target.root, index );
			}
		}
		endDrag();
	}

	/**
	 * Esc: drop nothing and remove the drag UI now, but keep listening until
	 * the button is released so that release is not taken as a click (edit).
	 */
	function onDragKey( e ) {
		if ( 'Escape' !== e.key || ! drag ) {
			return;
		}
		e.preventDefault();
		e.stopPropagation();
		if ( ! drag.active ) {
			endDrag();
			return;
		}
		drag.cancelled = true;
		drag.target = null;
		clearDragUi( drag );
	}

	function clearDragUi( d ) {
		if ( doc ) {
			doc.documentElement.classList.remove( 'shelfgrid-ov-dragging' );
		}
		if ( d.scrolling ) {
			window.cancelAnimationFrame( d.scrolling );
			d.scrolling = 0;
		}
		d.speed = 0;
		if ( d.source ) {
			d.source.classList.remove( 'shelfgrid-ov-drag-source' );
		}
		if ( d.bar ) {
			d.bar.remove();
		}
		if ( d.ghost ) {
			d.ghost.remove();
		}
	}

	function endDrag() {
		var d = drag;
		drag = null;
		if ( ! d ) {
			return;
		}
		d.btn.removeEventListener( 'pointermove', onDragMove );
		d.btn.removeEventListener( 'pointerup', onDragEnd );
		d.btn.removeEventListener( 'pointercancel', endDrag );
		keyTargets().forEach( function ( t ) {
			t.removeEventListener( 'keydown', onDragKey, true );
		} );
		clearDragUi( d );
		if ( layer ) {
			layer.classList.remove( 'is-dragging' );
		}
		hovered = [];
		schedule();
	}

	/* -------------------------------------------------------------- actions */

	function act( action, id ) {
		var dispatch = wp.data.dispatch( 'core/block-editor' );
		var be = blockEditor();

		if ( 'edit' === action ) {
			dispatch.selectBlock( id );
			var iface = wp.data.dispatch( 'core/interface' );
			if ( iface && iface.enableComplementaryArea ) {
				iface.enableComplementaryArea( 'core', 'edit-post/block' );
			}
		} else if ( 'remove' === action ) {
			dispatch.removeBlock( id );
		} else if ( 'duplicate' === action ) {
			dispatch.duplicateBlocks( [ id ] );
		} else if ( 'add' === action ) {
			var root = be.getBlockRootClientId( id ) || undefined;
			var block = wp.blocks.createBlock( CONTAINER );
			// "+" adds the new container BEFORE this one (Elementor behaviour).
			dispatch.insertBlock( block, be.getBlockIndex( id ), root );
		} else if ( 'insert' === action ) {
			// Any block type: open the inserter aimed right after this block.
			var editor = wp.data.dispatch( 'core/editor' );
			if ( editor && editor.setIsInserterOpened ) {
				editor.setIsInserterOpened( {
					rootClientId: be.getBlockRootClientId( id ) || undefined,
					insertionIndex: be.getBlockIndex( id ) + 1
				} );
			}
		}
		hovered = [];
		schedule();
	}

	/* ------------------------------------------------------ API for add-ons */

	/**
	 * Used by context-menu.js: the canvas document, the block (client id) an
	 * element belongs to, and the handle actions.
	 */
	window.shelfgridBCOverlayApi = {
		container: CONTAINER,
		getDoc: function () {
			return doc;
		},
		onAttach: function ( fn ) {
			attachCallbacks.push( fn );
			if ( doc ) {
				fn( doc );
			}
		},
		blockIdFor: function ( el ) {
			var box = el.closest( '.shelfgrid-ov__box' );
			if ( box ) {
				return box.getAttribute( 'data-id' );
			}
			return chainFor( el )[ 0 ] || null;
		},
		act: act
	};

	wp.domReady( function () {
		schedule();
		wp.data.subscribe( schedule );
	} );
} )( window.wp, window.shelfgridBCOverlay );
