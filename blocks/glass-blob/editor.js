/**
 * Glass Blob: editor canvas. Loaded before the framework editor script (it is one of its
 * dependencies), so this filter is in place when the blocks are registered. Replaces the generic
 * container canvas (structure picker, row / column toolbar) with the blobs and a host that only
 * takes the Product Glass block, starting with one Product Glass inside.
 * Building blocks (Inspector, usePreview, useInstanceId) come from window.shelfgridBCEditor,
 * read at render time.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.hooks || ! wp.element || ! wp.data || ! wp.blockEditor ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useSelect = wp.data.useSelect;
	var be = wp.blockEditor;

	function GlassBlobEdit( props ) {
		var A = window.shelfgridBCEditor;
		var schema = props.schema;
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var clientId = props.clientId;
		var cfg = schema.editor || {};

		A.useInstanceId( attributes, setAttributes, clientId );
		var dev = A.useDevice();
		var preview = A.usePreview( schema, attributes, false );
		var hasChildren = useSelect( function ( select ) {
			return select( 'core/block-editor' ).getBlockCount( clientId ) > 0;
		}, [ clientId ] );

		var classes = preview && preview.classes
			? preview.classes.slice()
			: [ 'shelfgrid-glass-blob', schema.wrapper_prefix + ( attributes._id || '' ) ];

		var blockProps = be.useBlockProps( { className: classes.join( ' ' ) } );
		var innerProps = be.useInnerBlocksProps( blockProps, {
			allowedBlocks: schema.allowed_blocks || undefined,
			template: cfg.template || undefined,
			templateLock: false,
			renderAppender: hasChildren ? false : be.InnerBlocks.ButtonBlockAppender
		} );

		var ctx = { schema: schema, attributes: attributes, setAttributes: setAttributes, device: dev[ 0 ], setDevice: dev[ 1 ], clientId: clientId };
		var blobs = [ 1, 2, 3 ].map( function ( i ) {
			return el( 'span', { key: 'blob' + i, className: 'shelfgrid-glass-blob__blob shelfgrid-glass-blob__blob--' + i, 'aria-hidden': 'true' } );
		} );

		return el(
			Fragment,
			null,
			el( be.InspectorControls, null, el( A.Inspector, { ctx: ctx } ) ),
			el( 'div', innerProps, preview && preview.css ? el( 'style', { key: 'css' }, preview.css ) : null, blobs, innerProps.children )
		);
	}

	wp.hooks.addFilter( 'shelfgridbc.blockSettings', 'shelfgrid/glass-blob', function ( settings, schema ) {
		if ( ! schema.editor || ! schema.editor.glass_blob ) {
			return settings;
		}
		var next = Object.assign( {}, settings );
		delete next.transforms; // container transforms (group / columns) do not apply.
		delete next.__experimentalLabel;
		next.edit = function ( p ) {
			return el( GlassBlobEdit, Object.assign( {}, p, { schema: schema } ) );
		};
		next.save = function () {
			return el( be.InnerBlocks.Content );
		};
		return next;
	} );
} )( window.wp );
