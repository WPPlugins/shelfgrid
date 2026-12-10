/**
 * Nested Elements module — editor side (loaded before assets/editor.js).
 *
 * - `nested_repeater` control: the rows are the parent's inner blocks
 *   (add / duplicate / reorder by drag or arrows / rename inline / remove).
 * - Parent canvas (blocks extending Nested_Block_Base) and item canvas
 *   (shelfgrid/nested-item), drawn natively with useInnerBlocksProps.
 * - Store `shelfgrid-bc/nested`: which item of each parent is active. Selecting an
 *   item or anything inside it makes it active; so does clicking its row.
 *
 * Widget scripts (Tabs, Accordion …) build on top with these wp.hooks filters:
 *
 *   shelfgridbc.nested.parentClasses ( classes[], info )   classes of the parent wrapper in the canvas
 *   shelfgridbc.nested.canvasBefore  ( element|null, info ) element printed before the items (e.g. tab titles)
 *   shelfgridbc.nested.canvasAfter   ( element|null, info ) element printed after the items
 *   shelfgridbc.nested.itemClasses   ( classes[], info )   classes of an item wrapper in the canvas
 *
 *   info = { schema, kind, attributes, setAttributes, clientId, children[clientIds], activeId, setActive( clientId ) }
 *   (for itemClasses: + parentId, index, isActive)
 *
 * The parent gets `shelfgrid-nested shelfgrid-nested--{kind}`, items get `is-nested-active`
 * or `is-nested-inactive`, so a Tabs stylesheet can simply hide inactive items.
 *
 * Core building blocks come from window.shelfgridBCEditor (set by assets/editor.js),
 * read at render time.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.hooks || ! wp.element || ! wp.data || ! wp.blockEditor ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useSelect = wp.data.useSelect;
	var useDispatch = wp.data.useDispatch;
	var be = wp.blockEditor;
	var C = wp.components;
	var __ = wp.i18n.__;
	var createBlock = wp.blocks.createBlock;
	var hooks = wp.hooks;
	var NS = 'shelfgrid-bc/nested-elements';

	function api() {
		return window.shelfgridBCEditor;
	}

	function nestedCfg( schema ) {
		return ( schema && schema.editor && schema.editor.nested ) || null;
	}

	function withKey( key, value ) {
		var o = {};
		o[ key ] = value;
		return o;
	}

	/* ------------------------------------------------------------------ */
	/* Store: active item per parent                                       */
	/* ------------------------------------------------------------------ */

	var STORE = 'shelfgrid-bc/nested';

	if ( ! wp.data.select( STORE ) ) {
		var storeConfig = {
			reducer: function ( state, action ) {
				state = state || { active: {} };
				if ( action.type === 'SET_ACTIVE' ) {
					return { active: Object.assign( {}, state.active, withKey( action.parent, action.child ) ) };
				}
				return state;
			},
			actions: {
				setActive: function ( parent, child ) {
					return { type: 'SET_ACTIVE', parent: parent, child: child };
				}
			},
			selectors: {
				getActive: function ( state, parent ) {
					return state.active[ parent ] || null;
				}
			}
		};
		if ( wp.data.createReduxStore && wp.data.register ) {
			wp.data.register( wp.data.createReduxStore( STORE, storeConfig ) );
		} else {
			wp.data.registerStore( STORE, storeConfig );
		}
	}

	/** Active child of a parent: the stored one while it still exists, else the first. */
	function resolveActive( stored, order ) {
		return stored && order.indexOf( stored ) !== -1 ? stored : order[ 0 ] || null;
	}

	/* ------------------------------------------------------------------ */
	/* nested_repeater control                                             */
	/* ------------------------------------------------------------------ */

	function plainText( html ) {
		return String( html || '' ).replace( /<[^>]*>/g, '' ).trim();
	}

	function childTitle( control, child, i ) {
		var A = api();
		var fallback = ( control.item_label || __( 'Item' ) ) + ' #' + ( i + 1 );
		var t = control.title_field || '';
		if ( ! t ) {
			return fallback;
		}
		var out = t.replace( /\{\{\{?\s*([\w-]+)\s*\}?\}\}/g, function ( _, k ) {
			var v = child.attributes[ k ];
			return A.isNil( v ) ? '' : String( v );
		} );
		return plainText( out ) || fallback;
	}

	function NestedRepeaterControl( props ) {
		var A = api();
		var control = props.control;
		var ctx = props.ctx;
		var parentId = ctx.clientId;
		var childName = control.child || ( nestedCfg( ctx.schema ) || {} ).child;
		var childSchema = A.data.blocks[ childName ];
		var minItems = A.isNil( control.min_items ) ? 1 : Number( control.min_items );

		var sel = useSelect( function ( select ) {
			return { children: select( 'core/block-editor' ).getBlocks( parentId ), active: select( STORE ).getActive( parentId ) };
		}, [ parentId ] );
		var children = sel.children || [];
		var order = children.map( function ( c ) { return c.clientId; } );
		var activeId = resolveActive( sel.active, order );
		var d = useDispatch( 'core/block-editor' );
		var store = useDispatch( STORE );
		var openState = useState( null );
		var open = openState[ 0 ];
		var dragState = useState( null );
		var dragging = dragState[ 0 ];

		// The item active in the canvas is the open row.
		useEffect( function () {
			if ( sel.active ) {
				openState[ 1 ]( sel.active );
			}
		}, [ sel.active ] );

		if ( ! parentId ) {
			return null;
		}
		if ( ! childSchema ) {
			return el( C.Notice, { status: 'warning', isDismissible: false }, __( 'Unknown item block: ' ) + childName );
		}

		function activate( child ) {
			store.setActive( parentId, child.clientId );
		}

		function add() {
			var title = ( control.default_title || 'Item #%d' ).replace( '%d', String( children.length + 1 ) );
			var block = createBlock( childName, { title: title } );
			d.insertBlock( block, children.length, parentId, false );
			openState[ 1 ]( block.clientId );
			activate( block );
		}

		return el(
			A.Field,
			{
				className: 'shelfgrid-bc-repeater shelfgrid-bc-nested-repeater',
				label: control.label || __( 'Items' ),
				help: control.description,
				aside: el( 'span', { className: 'shelfgrid-bc-count' }, children.length )
			},
			children.map( function ( child, i ) {
				var isOpen = open === child.clientId;
				var isActive = activeId === child.clientId;
				return el(
					'div',
					{
						key: child.clientId,
						className: 'shelfgrid-bc-repeater-item' + ( isOpen ? ' is-open' : '' ) + ( isActive ? ' is-active' : '' ) + ( dragging === i ? ' is-dragging' : '' ),
						onDragOver: function ( e ) {
							if ( dragging === null ) {
								return;
							}
							e.preventDefault();
							e.dataTransfer.dropEffect = 'move';
						},
						onDrop: function ( e ) {
							if ( dragging === null ) {
								return;
							}
							e.preventDefault();
							var from = dragging;
							dragState[ 1 ]( null );
							if ( from !== i && children[ from ] ) {
								d.moveBlockToPosition( children[ from ].clientId, parentId, parentId, i );
							}
						}
					},
					el(
						'div',
						{
							className: 'shelfgrid-bc-repeater-head',
							draggable: true,
							onDragStart: function ( e ) {
								dragState[ 1 ]( i );
								e.dataTransfer.effectAllowed = 'move';
								try {
									e.dataTransfer.setData( 'text/plain', String( i ) );
								} catch ( err ) {} // eslint-disable-line no-empty
							},
							onDragEnd: function () {
								dragState[ 1 ]( null );
							}
						},
						el( 'span', { className: 'shelfgrid-bc-repeater-grip', title: __( 'Drag to reorder' ) }, A.Icon( 'grip', 14 ) ),
						el(
							'button',
							{
								type: 'button',
								className: 'shelfgrid-bc-repeater-title',
								'aria-expanded': isOpen,
								onClick: function () {
									openState[ 1 ]( isOpen ? null : child.clientId );
									activate( child );
								}
							},
							el( 'span', { className: 'shelfgrid-bc-repeater-index' }, i + 1 ),
							el( 'span', { className: 'shelfgrid-bc-repeater-name' }, childTitle( control, child, i ) ),
							A.Icon( isOpen ? 'chevron-up' : 'chevron-down', 14 )
						),
						el(
							'span',
							{ className: 'shelfgrid-bc-repeater-actions' },
							el( A.IconButton, { icon: 'chevron-up', size: 13, label: __( 'Move up' ), disabled: i === 0, onClick: function () { d.moveBlocksUp( [ child.clientId ], parentId ); } } ),
							el( A.IconButton, { icon: 'chevron-down', size: 13, label: __( 'Move down' ), disabled: i === children.length - 1, onClick: function () { d.moveBlocksDown( [ child.clientId ], parentId ); } } ),
							el( A.IconButton, { icon: 'copy', size: 13, label: __( 'Duplicate' ), onClick: function () { d.duplicateBlocks( [ child.clientId ], false ); } } ),
							el( A.IconButton, {
								icon: 'trash',
								size: 13,
								isDestructive: true,
								label: __( 'Remove' ),
								disabled: children.length <= minItems,
								onClick: function () {
									d.removeBlock( child.clientId, false );
									if ( activeId === child.clientId ) {
										var next = children[ i + 1 ] || children[ i - 1 ];
										if ( next ) {
											activate( next );
										}
									}
								}
							} )
						)
					),
					isOpen
						? el(
								'div',
								{ className: 'shelfgrid-bc-repeater-body' },
								( control.fields || [] ).map( function ( fid ) {
									var c = childSchema.controls[ fid ];
									if ( ! c ) {
										return null;
									}
									return el( A.ControlField, {
										key: fid,
										control: c,
										values: child.attributes,
										device: ctx.device,
										setDevice: ctx.setDevice,
										setValues: function ( patch ) {
											d.updateBlockAttributes( child.clientId, patch );
										}
									} );
								} )
						  )
						: null
				);
			} ),
			el(
				'button',
				{ type: 'button', className: 'shelfgrid-bc-repeater-add', onClick: add },
				A.Icon( 'plus', 14 ),
				el( 'span', null, control.add_label || __( 'Add Item' ) )
			)
		);
	}

	hooks.addFilter( 'shelfgridbc.controlComponent', NS, function ( Component, type ) {
		return type === 'nested_repeater' ? NestedRepeaterControl : Component;
	} );

	/* ------------------------------------------------------------------ */
	/* Canvas: parent and item                                             */
	/* ------------------------------------------------------------------ */

	function baseClasses( schema, attributes, preview ) {
		if ( preview && preview.classes ) {
			return preview.classes.slice();
		}
		return [ 'shelfgrid-block', 'shelfgrid-' + schema.name.split( '/' )[ 1 ], schema.wrapper_prefix + ( attributes._id || '' ) ];
	}

	/** Drop `children` from a props object (the canvas prints its own children). */
	function withoutChildren( props ) {
		var out = Object.assign( {}, props );
		delete out.children;
		return out;
	}

	function ParentEdit( props ) {
		var A = api();
		var schema = props.schema;
		var cfg = nestedCfg( schema );
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var clientId = props.clientId;

		A.useInstanceId( attributes, setAttributes, clientId );
		var dev = A.useDevice();
		var ctx = { schema: schema, attributes: attributes, setAttributes: setAttributes, device: dev[ 0 ], setDevice: dev[ 1 ], clientId: clientId };
		var preview = A.usePreview( schema, attributes, false );

		var sel = useSelect( function ( select ) {
			return { order: select( 'core/block-editor' ).getBlockOrder( clientId ), active: select( STORE ).getActive( clientId ) };
		}, [ clientId ] );
		var store = useDispatch( STORE );
		var info = {
			schema: schema,
			kind: cfg.kind,
			attributes: attributes,
			setAttributes: setAttributes,
			clientId: clientId,
			children: sel.order,
			activeId: resolveActive( sel.active, sel.order ),
			setActive: function ( id ) {
				store.setActive( clientId, id );
			}
		};

		var classes = baseClasses( schema, attributes, preview ).concat( [ 'shelfgrid-nested', 'shelfgrid-nested--' + cfg.kind ] );
		classes = hooks.applyFilters( 'shelfgridbc.nested.parentClasses', classes, info );

		var blockProps = be.useBlockProps( { className: classes.join( ' ' ), 'data-shelfgrid-nested': cfg.kind } );
		var innerProps = be.useInnerBlocksProps( blockProps, {
			allowedBlocks: [ cfg.child ],
			template: cfg.template && cfg.template.length ? cfg.template : undefined,
			templateLock: false,
			renderAppender: false
		} );

		return el(
			Fragment,
			null,
			el( be.InspectorControls, null, el( A.Inspector, { ctx: ctx } ) ),
			preview && preview.css ? el( 'style', null, preview.css ) : null,
			el(
				'div',
				withoutChildren( innerProps ),
				hooks.applyFilters( 'shelfgridbc.nested.canvasBefore', null, info ),
				innerProps.children,
				hooks.applyFilters( 'shelfgridbc.nested.canvasAfter', null, info )
			)
		);
	}

	function ItemEdit( props ) {
		var A = api();
		var schema = props.schema;
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var clientId = props.clientId;

		A.useInstanceId( attributes, setAttributes, clientId );
		var dev = A.useDevice();
		var ctx = { schema: schema, attributes: attributes, setAttributes: setAttributes, device: dev[ 0 ], setDevice: dev[ 1 ], clientId: clientId };
		var preview = A.usePreview( schema, attributes, true );

		var sel = useSelect( function ( select ) {
			var s = select( 'core/block-editor' );
			var parentId = s.getBlockRootClientId( clientId );
			return {
				parentId: parentId,
				order: parentId ? s.getBlockOrder( parentId ) : [],
				active: parentId ? select( STORE ).getActive( parentId ) : null,
				hasChildren: s.getBlockCount( clientId ) > 0,
				innerSelected: s.hasSelectedInnerBlock( clientId, true )
			};
		}, [ clientId ] );
		var store = useDispatch( STORE );
		var activeId = resolveActive( sel.active, sel.order );
		var isActive = activeId === clientId;

		// Selecting the item, or anything inside it, brings it forward.
		useEffect( function () {
			if ( sel.parentId && ( props.isSelected || sel.innerSelected ) && ! isActive ) {
				store.setActive( sel.parentId, clientId );
			}
		}, [ props.isSelected, sel.innerSelected ] );

		var info = {
			schema: schema,
			attributes: attributes,
			setAttributes: setAttributes,
			clientId: clientId,
			parentId: sel.parentId,
			index: sel.order.indexOf( clientId ),
			isActive: isActive
		};
		var classes = baseClasses( schema, attributes, preview ).concat( [ isActive ? 'is-nested-active' : 'is-nested-inactive' ] );
		classes = hooks.applyFilters( 'shelfgridbc.nested.itemClasses', classes, info );

		var blockProps = be.useBlockProps( { className: classes.join( ' ' ), 'data-shelfgrid-nested-index': info.index } );
		var innerProps = be.useInnerBlocksProps( blockProps, {
			templateLock: false,
			renderAppender: sel.hasChildren ? undefined : be.InnerBlocks.ButtonBlockAppender
		} );

		return el(
			Fragment,
			null,
			el( be.InspectorControls, null, el( A.Inspector, { ctx: ctx } ) ),
			preview && preview.css ? el( 'style', null, preview.css ) : null,
			el( 'div', innerProps )
		);
	}

	hooks.addFilter( 'shelfgridbc.blockSettings', NS, function ( settings, schema ) {
		var cfg = nestedCfg( schema );
		if ( ! cfg ) {
			return settings;
		}
		var next = Object.assign( {}, settings );
		delete next.transforms; // the container transforms do not apply to nested blocks.
		next.save = function () {
			return el( be.InnerBlocks.Content );
		};
		if ( cfg.role === 'parent' ) {
			next.edit = function ( p ) {
				return el( ParentEdit, Object.assign( {}, p, { schema: schema } ) );
			};
			next.__experimentalLabel = function () {
				return schema.title;
			};
		} else if ( cfg.role === 'item' ) {
			next.edit = function ( p ) {
				return el( ItemEdit, Object.assign( {}, p, { schema: schema } ) );
			};
			// List view / breadcrumb show the item title.
			next.__experimentalLabel = function ( attrs ) {
				return plainText( attrs && attrs.title ) || schema.title;
			};
		}
		return next;
	} );
} )( window.wp );
