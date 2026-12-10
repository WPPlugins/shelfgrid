/**
 * Generic inspector renderer. Knows nothing about any particular block: it
 * reads the PHP-declared schema from window.shelfgridBC and draws the panel with
 * wp.components. Leaf blocks preview with ServerSideRender, so view.php is the single
 * source of markup and CSS_Generator the single source of CSS.
 *
 * No build step — plain ES5 with wp.element.createElement. All icons are
 * inline SVG (no Dashicons).
 */
/* global wp, window */
( function ( wp ) {
	'use strict';

	if ( ! window.shelfgridBC || ! wp.blocks ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useRef = wp.element.useRef;
	var RawHTML = wp.element.RawHTML;
	var registerBlockType = wp.blocks.registerBlockType;
	var be = wp.blockEditor;
	var InspectorControls = be.InspectorControls;
	var useBlockProps = be.useBlockProps;
	var MediaUpload = be.MediaUpload;
	var MediaUploadCheck = be.MediaUploadCheck;
	var C = wp.components;
	var useSelect = wp.data.useSelect;
	var useDispatch = wp.data.useDispatch;
	var ServerSideRender = wp.serverSideRender;
	var useMemo = wp.element.useMemo;
	var createBlock = wp.blocks.createBlock;
	var BlockControls = be.BlockControls;
	var InnerBlocks = be.InnerBlocks;
	var useInnerBlocksProps = be.useInnerBlocksProps;
	var apiFetch = wp.apiFetch;
	var __ = wp.i18n.__;
	var data = window.shelfgridBC;

	var NumberControl = C.__experimentalNumberControl || C.NumberControl;
	var sizeProps = { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true };

	/* ------------------------------------------------------------------ */
	/* SVG icon set (24x24 stroke icons, currentColor)                     */
	/* ------------------------------------------------------------------ */

	var ICONS = {
		desktop: 'M3 5h18v11H3z M8 20h8 M12 16v4',
		tablet: 'M5 3h14a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z M11 18h2',
		mobile: 'M7 2h10a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V3a1 1 0 0 1 1-1z M11 18h2',
		link: 'M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7 M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7',
		unlink: 'M18.8 13.4 21 11a5 5 0 0 0-7-7l-2.2 2.2 M5.2 10.6 3 13a5 5 0 0 0 7 7l2.2-2.2 M8 2v3 M2 8h3 M16 22v-3 M22 16h-3',
		pencil: 'M12 20h9 M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z',
		plus: 'M12 5v14 M5 12h14',
		star: 'M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8-4.3-4.1 5.9-.9z',
		copy: 'M9 9h11v11H9z M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1',
		trash: 'M3 6h18 M8 6V4h8v2 M19 6l-1 14H6L5 6 M10 11v6 M14 11v6',
		'chevron-up': 'M18 15l-6-6-6 6',
		'chevron-down': 'M6 9l6 6 6-6',
		close: 'M18 6 6 18 M6 6l12 12',
		gear: 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z',
		'align-left': 'M3 6h18 M3 12h12 M3 18h15',
		'align-center': 'M3 6h18 M6 12h12 M4.5 18h15',
		'align-right': 'M3 6h18 M9 12h12 M6 18h15',
		'align-justify': 'M3 6h18 M3 12h18 M3 18h18',
		'align-top': 'M4 4h16 M8 8h8v12H8z',
		'align-middle': 'M4 12h16 M8 6h8v12H8z',
		'align-bottom': 'M4 20h16 M8 4h8v12H8z',
		paint: 'M19 11V4a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1v7a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1z M12 12v3a2 2 0 0 0 2 2h1a2 2 0 0 1 2 2v2',
		gradient: 'M4 4h16v16H4z M4 20 20 4 M4 12l8-8 M12 20l8-8',
		image: 'M4 5h16v14H4z M4 15l4-4 4 4 3-3 5 5 M16 9h.01',
		video: 'M3 7h12v10H3z M15 11l6-4v10l-6-4',
		slides: 'M6 6h12v12H6z M2 8v8 M22 8v8',
		text: 'M4 6V4h16v2 M12 4v16 M8 20h8',
		brush: 'M9.1 14.9 4 20 M14 4l6 6-8.5 8.5a2.1 2.1 0 0 1-3-3z M11 7l6 6',
		sliders: 'M4 6h10 M18 6h2 M4 12h2 M10 12h10 M4 18h14 M14 4v4 M6 10v4 M18 16v4',
		layout: 'M4 4h16v16H4z M4 10h16 M10 10v10',
		reset: 'M3 12a9 9 0 1 0 3-6.7 M3 4v5h5',
		eye: 'M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
		grip: 'M9 6h.01 M15 6h.01 M9 12h.01 M15 12h.01 M9 18h.01 M15 18h.01',
		globe: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M3 12h18 M12 3a13.5 13.5 0 0 1 0 18 M12 3a13.5 13.5 0 0 0 0 18',
		check: 'M20 6 9 17l-5-5',
		search: 'M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16z M21 21l-4.3-4.3',
		database: 'M12 8c5 0 8-1.3 8-3s-3-3-8-3-8 1.3-8 3 3 3 8 3z M4 5v14c0 1.7 3 3 8 3s8-1.3 8-3V5 M4 12c0 1.7 3 3 8 3s8-1.3 8-3',
		block: 'M4 7l8-4 8 4-8 4-8-4z M4 7v10l8 4 8-4V7 M12 11v10',
		marker: 'M12 12h.01',
		flexbox: 'M3 5h18v14H3z M9 5v14 M15 5v14',
		grid: 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
		'overflow-visible': 'M5 5h14v14H5z M2 12h3 M19 12h3',
		'overflow-hidden': 'M5 5h14v14H5z M9 12h6',
		'overflow-auto': 'M4 4h14v16H4z M21 6v12 M8 9h6 M8 13h6',
		'position-default': 'M4 4h16v16H4z M8 8h8v8H8z',
		'position-absolute': 'M4 4h16v16H4z M12 5h7v6h-7z',
		'position-fixed': 'M4 4h16v16H4z M13 13h6v6h-6z M16 10v3',
		invert: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M12 3v18',
		// Direction
		'arrow-right': 'M4 12h16 M13 5l7 7-7 7',
		'arrow-left': 'M20 12H4 M11 5l-7 7 7 7',
		'arrow-down': 'M12 4v16 M5 13l7 7 7-7',
		'arrow-up': 'M12 20V4 M5 11l7-7 7 7',
		// Justify (horizontal)
		'justify-start-h': 'M3 4v16 M6 8h4v8H6z M12 8h4v8h-4z',
		'justify-center-h': 'M12 4v16 M4 8h5v8H4z M15 8h5v8h-5z',
		'justify-end-h': 'M21 4v16 M8 8h4v8H8z M14 8h4v8h-4z',
		'justify-space-between-h': 'M3 4v16 M21 4v16 M5 8h4v8H5z M15 8h4v8h-4z',
		'justify-space-around-h': 'M3 4v16 M21 4v16 M7 8h3v8H7z M14 8h3v8h-3z',
		'justify-space-evenly-h': 'M3 4v16 M21 4v16 M8 8h3v8H8z M13 8h3v8h-3z',
		// Justify (vertical, align-content)
		'justify-start-v': 'M4 3h16 M8 6h8v4H8z M8 12h8v4H8z',
		'justify-center-v': 'M4 12h16 M8 4h8v5H8z M8 15h8v5H8z',
		'justify-end-v': 'M4 21h16 M8 8h8v4H8z M8 14h8v4H8z',
		'justify-space-between-v': 'M4 3h16 M4 21h16 M8 5h8v4H8z M8 15h8v4H8z',
		'justify-space-around-v': 'M4 3h16 M4 21h16 M8 7h8v3H8z M8 14h8v3H8z',
		'justify-space-evenly-v': 'M4 3h16 M4 21h16 M8 8h8v3H8z M8 13h8v3H8z',
		// Align items (vertical axis)
		'align-start-v': 'M4 4h16 M7 7h4v10H7z M13 7h4v6h-4z',
		'align-center-v': 'M4 12h16 M7 7h4v10H7z M13 9h4v6h-4z',
		'align-end-v': 'M4 20h16 M7 7h4v10H7z M13 11h4v6h-4z',
		'align-stretch-v': 'M4 4h16 M4 20h16 M7 7h4v10H7z M13 7h4v10h-4z',
		// Align items (horizontal axis)
		'align-start-h': 'M4 4v16 M7 7h10v4H7z M7 13h6v4H7z',
		'align-center-h': 'M12 4v16 M7 7h10v4H7z M9 13h6v4H9z',
		'align-end-h': 'M20 4v16 M7 7h10v4H7z M11 13h6v4h-6z',
		'align-stretch-h': 'M4 4v16 M20 4v16 M7 7h10v4H7z M7 13h10v4H7z',
		// Wrap
		nowrap: 'M3 9h4v6H3z M8 9h4v6H8z M13 9h4v6h-4z M18 9h4v6h-4z',
		wrap: 'M4 4h5v6H4z M10 4h5v6h-5z M16 4h5v6h-5z M4 13h5v6H4z M10 13h5v6h-5z',
		// Order / size
		'order-start': 'M4 4v16 M8 12h12 M12 8l-4 4 4 4',
		'order-end': 'M20 4v16 M4 12h12 M12 8l4 4-4 4',
		ellipsis: 'M12 5h.01 M12 12h.01 M12 19h.01',
		ban: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M5.6 5.6l12.8 12.8',
		grow: 'M4 4v16 M20 4v16 M8 12h8 M11 9l-3 3 3 3 M13 9l3 3-3 3',
		shrink: 'M4 4v16 M20 4v16 M7 12h10 M10 9l-3 3 3 3 M14 9l3 3-3 3 M7 12h0',
		// Position / anchor
		'h-align-left': 'M4 4v16 M7 8h13v3H7z M7 13h8v3H7z',
		'h-align-center': 'M12 4v16 M5 8h14v3H5z M8 13h8v3H8z',
		'h-align-right': 'M20 4v16 M4 8h13v3H4z M9 13h8v3H9z',
		'v-align-top': 'M4 4h16 M8 7h3v13H8z M13 7h3v8h-3z',
		'v-align-middle': 'M4 12h16 M8 6h3v12H8z M13 8h3v8h-3z',
		'v-align-bottom': 'M4 20h16 M8 4h3v13H8z M13 9h3v8h-3z',
		'flip-h': 'M12 3v18 M4 7l5 5-5 5V7z M20 7l-5 5 5 5V7z',
		'flip-v': 'M3 12h18 M7 4l5 5 5-5H7z M7 20l5-5 5 5H7z',
		// Toolbar
		boxed: 'M3 5h18v14H3z M7 9h10v6H7z',
		full: 'M3 5h18v14H3z M3 9h18v6H3z',
		columns: 'M3 4h18v16H3z M9 4v16 M15 4v16',
		warning: 'M12 9v4 M12 17h.01 M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z',
		info: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M12 16v-4 M12 8h.01'
	};

	function Icon( name, size ) {
		var d = ICONS[ name ];
		if ( ! d ) {
			return null;
		}
		return el(
			'svg',
			{
				className: 'shelfgrid-bc-icon shelfgrid-bc-icon--' + name,
				width: size || 20,
				height: size || 20,
				viewBox: '0 0 24 24',
				fill: 'none',
				stroke: 'currentColor',
				strokeWidth: 1.75,
				strokeLinecap: 'round',
				strokeLinejoin: 'round',
				'aria-hidden': 'true',
				focusable: 'false'
			},
			el( 'path', { d: d } )
		);
	}

	// Accepts a name from ICONS or a raw "<svg …>" string (from PHP).
	function iconFrom( spec, size ) {
		if ( ! spec ) {
			return null;
		}
		if ( typeof spec === 'string' && spec.trim().indexOf( '<svg' ) === 0 ) {
			return el( 'span', { className: 'shelfgrid-bc-icon shelfgrid-bc-icon--raw', style: { width: size || 20, height: size || 20 }, dangerouslySetInnerHTML: { __html: spec } } );
		}
		return Icon( spec, size ) || Icon( 'block', size );
	}

	var DEVICES = [
		{ type: 'Desktop', icon: 'desktop', label: __( 'Desktop' ) },
		{ type: 'Tablet', icon: 'tablet', label: __( 'Tablet' ) },
		{ type: 'Mobile', icon: 'mobile', label: __( 'Mobile' ) }
	].filter( function ( d ) {
		// Only the breakpoints the host lists (filter shelfgrid_bc/breakpoints) get a tab.
		return d.type === 'Desktop' || ( data.breakpoints && undefined !== data.breakpoints[ d.type.toLowerCase() ] );
	} );
	var TAB_ICONS = { content: 'layout', layout: 'columns', style: 'brush', advanced: 'sliders' };
	var SIDES = [ 'top', 'right', 'bottom', 'left' ];
	var usedIds = {};
	var FONT_OPTIONS = [ { value: '', label: __( 'Default (inherit)' ) } ].concat(
		( data.fonts || [] ).map( function ( f ) {
			return { value: f.value, label: f.label };
		} )
	);

	/* ------------------------------------------------------------------ */
	/* Helpers                                                             */
	/* ------------------------------------------------------------------ */

	function genId() {
		return ( Math.random().toString( 16 ).slice( 2, 9 ) + '0000000' ).slice( 0, 7 );
	}

	function deviceSuffix( type ) {
		return type === 'Tablet' ? '_tablet' : type === 'Mobile' ? '_mobile' : '';
	}

	// True when a (possibly object) control value holds something other than units/flags.
	function hasResponsiveValue( v ) {
		if ( isNil( v ) || v === '' ) {
			return false;
		}
		if ( typeof v !== 'object' ) {
			return true;
		}
		return Object.keys( v ).some( function ( k ) {
			return k !== 'unit' && k !== 'isLinked' && ! isNil( v[ k ] ) && v[ k ] !== '';
		} );
	}

	function assign( target, patch ) {
		return Object.assign( {}, target, patch );
	}

	function withKey( key, value ) {
		var o = {};
		o[ key ] = value;
		return o;
	}

	function isNil( v ) {
		return v === null || v === undefined;
	}

	// Key-order-independent, nil-tolerant form of a value for "is it still the default" checks.
	function stable( v ) {
		if ( Array.isArray( v ) ) {
			return v.map( stable );
		}
		if ( v && typeof v === 'object' ) {
			var o = {};
			Object.keys( v ).sort().forEach( function ( k ) {
				if ( ! isNil( v[ k ] ) ) {
					o[ k ] = stable( v[ k ] );
				}
			} );
			return o;
		}
		if ( isNil( v ) ) {
			return '';
		}
		return typeof v === 'number' ? String( v ) : v;
	}

	function sameValue( a, b ) {
		try {
			return JSON.stringify( stable( a ) ) === JSON.stringify( stable( b ) );
		} catch ( e ) {
			return a === b;
		}
	}

	// Default of attribute `key` (a responsive variant has its own entry in the controls map).
	function defaultFor( controlsMap, control, key ) {
		var c = controlsMap && controlsMap[ key ];
		return c ? c.default : control.default;
	}

	var UI_ONLY_TYPES = [ 'heading', 'divider', 'raw_html', 'alert', 'hidden', 'nested_repeater' ];

	// Attribute keys inside `items` (tabs / popovers / groups included) whose value differs
	// from its default. Responsive variants are checked one by one.
	function modifiedKeys( items, controls, values ) {
		var out = [];
		var seen = {};
		function visit( c ) {
			// Repeaters are left out: a section reset must never wipe their rows.
			if ( ! c || seen[ c.name ] || UI_ONLY_TYPES.indexOf( c.type ) !== -1 || c.type === 'repeater' ) {
				return;
			}
			seen[ c.name ] = true;
			var keys = c.responsive
				? DEVICES.map( function ( d ) { return c.name + deviceSuffix( d.type ); } )
				: [ c.name ];
			keys.forEach( function ( k ) {
				if ( ! sameValue( values[ k ], defaultFor( controls, c, k ) ) ) {
					out.push( k );
				}
			} );
		}
		function walk( list ) {
			( list || [] ).forEach( function ( it ) {
				if ( it.type === 'tabs' ) {
					( it.tabs || [] ).forEach( function ( t ) { walk( t.items ); } );
				} else if ( it.type === 'popover' ) {
					visit( controls[ it.toggle ] );
					walk( it.items );
				} else {
					visit( controls[ it.id ] );
				}
			} );
		}
		walk( items );
		return out;
	}

	// Per block type: last inspector tab and which sections are open (localStorage).
	var UI_STATE_KEY = 'shelfgridbc:ui';
	var uiState = ( function () {
		try {
			return JSON.parse( window.localStorage.getItem( UI_STATE_KEY ) || '{}' ) || {};
		} catch ( e ) {
			return {};
		}
	} )();
	function uiFor( name ) {
		if ( ! uiState[ name ] ) {
			uiState[ name ] = { tab: '', open: {} };
		}
		return uiState[ name ];
	}
	function saveUi() {
		try {
			window.localStorage.setItem( UI_STATE_KEY, JSON.stringify( uiState ) );
		} catch ( e ) {}
	}

	// Settings search: case-insensitive match on a control's label / description.
	function textMatch( c, q ) {
		if ( ! c ) {
			return false;
		}
		return ( String( c.label || '' ) + ' ' + String( c.description || '' ) ).toLowerCase().indexOf( q ) !== -1;
	}

	// Items whose control (or group, tab or popover member) matches `q`. Group runs are kept
	// whole so the group UI (pencil / modal) stays intact.
	function filterItems( items, controls, q ) {
		var out = [];
		var i = 0;
		while ( i < items.length ) {
			var it = items[ i ];
			if ( it.type === 'tabs' ) {
				var tabs = ( it.tabs || [] )
					.map( function ( t ) { return assign( t, { items: filterItems( t.items || [], controls, q ) } ); } )
					.filter( function ( t ) { return t.items.length; } );
				if ( tabs.length ) {
					out.push( assign( it, { tabs: tabs } ) );
				}
				i++;
				continue;
			}
			if ( it.type === 'popover' ) {
				if ( textMatch( controls[ it.toggle ], q ) ) {
					out.push( it );
				} else {
					var inner = filterItems( it.items || [], controls, q );
					if ( inner.length ) {
						out.push( assign( it, { items: inner } ) );
					}
				}
				i++;
				continue;
			}
			var c = controls[ it.id ];
			if ( ! c ) {
				i++;
				continue;
			}
			if ( c.group ) {
				var run = [];
				var name = c.group.name;
				while ( i < items.length && items[ i ].type === 'control' && controls[ items[ i ].id ] && controls[ items[ i ].id ].group && controls[ items[ i ].id ].group.name === name ) {
					run.push( items[ i ] );
					i++;
				}
				var hit = textMatch( { label: c.group.label }, q ) || run.some( function ( r ) { return textMatch( controls[ r.id ], q ); } );
				if ( hit ) {
					out = out.concat( run );
				}
				continue;
			}
			if ( textMatch( c, q ) ) {
				out.push( it );
			}
			i++;
		}
		return out;
	}

	// Icon-only button without the dashicon machinery.
	function IconButton( props ) {
		return el(
			C.Button,
			{
				className: 'shelfgrid-bc-iconbtn' + ( props.className ? ' ' + props.className : '' ) + ( props.isPressed ? ' is-pressed' : '' ),
				label: props.label,
				showTooltip: true,
				disabled: props.disabled,
				isDestructive: props.isDestructive,
				'aria-pressed': props.isPressed ? 'true' : undefined,
				onClick: props.onClick
			},
			Icon( props.icon, props.size || 16 )
		);
	}

	// Same semantics as CSS_Generator::check_condition() in PHP.
	function checkCondition( condition, values ) {
		if ( ! condition ) {
			return true;
		}
		var keys = Object.keys( condition );
		for ( var i = 0; i < keys.length; i++ ) {
			var key = keys[ i ];
			var m = /^([\w-]+)(?:\[([\w-]+)\])?(!?)$/.exec( key );
			if ( ! m ) {
				continue;
			}
			var actual = values[ m[ 1 ] ];
			if ( m[ 2 ] ) {
				actual = actual && typeof actual === 'object' ? actual[ m[ 2 ] ] : undefined;
			}
			var negate = m[ 3 ] === '!';
			var expected = ( Array.isArray( condition[ key ] ) ? condition[ key ] : [ condition[ key ] ] ).map( String );
			var match;
			if ( Array.isArray( actual ) ) {
				match = actual.some( function ( a ) {
					return expected.indexOf( String( a ) ) !== -1;
				} );
			} else {
				var s = isNil( actual ) || actual === false ? '' : actual === true ? '1' : String( actual );
				match = expected.indexOf( s ) !== -1;
			}
			if ( negate ? match : ! match ) {
				return false;
			}
		}
		return true;
	}

	function toStr( v ) {
		return isNil( v ) || v === false ? '' : v === true ? '1' : typeof v === 'object' ? '' : String( v );
	}

	function compare( actual, op, expected ) {
		var a = Array.isArray( actual ) ? actual.map( toStr ) : toStr( actual );
		var list;
		switch ( op ) {
			case '==':
			case '===':
				return Array.isArray( a ) ? a.indexOf( toStr( expected ) ) !== -1 : a === toStr( expected );
			case '!=':
			case '!==':
				return ! compare( actual, '==', expected );
			case 'in':
				list = ( Array.isArray( expected ) ? expected : [ expected ] ).map( toStr );
				return Array.isArray( a ) ? a.some( function ( x ) { return list.indexOf( x ) !== -1; } ) : list.indexOf( a ) !== -1;
			case '!in':
				return ! compare( actual, 'in', expected );
			case 'contains':
				return a.indexOf( toStr( expected ) ) !== -1;
			case '!contains':
				return ! compare( actual, 'contains', expected );
			case '<':
				return Number( a ) < Number( expected );
			case '<=':
				return Number( a ) <= Number( expected );
			case '>':
				return Number( a ) > Number( expected );
			case '>=':
				return Number( a ) >= Number( expected );
		}
		return true;
	}

	// Same semantics as CSS_Generator::check_conditions() in PHP.
	function checkConditions( conditions, values ) {
		if ( ! conditions || ! conditions.terms ) {
			return true;
		}
		var results = conditions.terms.map( function ( term ) {
			if ( term.terms ) {
				return checkConditions( term, values );
			}
			var m = /^([\w-]+)(?:\[([\w-]+)\])?$/.exec( String( term.name || '' ) );
			if ( ! m ) {
				return true;
			}
			var actual = values[ m[ 1 ] ];
			if ( m[ 2 ] ) {
				actual = actual && typeof actual === 'object' ? actual[ m[ 2 ] ] : undefined;
			}
			return compare( actual, term.operator || '==', isNil( term.value ) ? '' : term.value );
		} );
		if ( ! results.length ) {
			return true;
		}
		return String( conditions.relation || 'and' ).toLowerCase() === 'or' ? results.indexOf( true ) !== -1 : results.indexOf( false ) === -1;
	}

	// `condition` map + `conditions` terms of a control or section.
	function isVisible( item, values ) {
		return checkCondition( item.condition, values ) && checkConditions( item.conditions, values );
	}

	// Follows the editor's own Desktop/Tablet/Mobile preview so the canvas
	// resizes when a responsive control's device is switched.
	function useDevice() {
		var local = useState( 'Desktop' );
		var store = useSelect( function ( select ) {
			var s = select( 'core/editor' );
			return s && s.getDeviceType ? s.getDeviceType() : null;
		}, [] );
		var dispatch = useDispatch( 'core/editor' );
		return [
			store || local[ 0 ],
			function ( type ) {
				local[ 1 ]( type );
				if ( dispatch && dispatch.setDeviceType ) {
					dispatch.setDeviceType( type );
				}
			}
		];
	}

	function usePalette() {
		if ( be.useSettings ) {
			return be.useSettings( 'color.palette' )[ 0 ] || [];
		}
		if ( be.useSetting ) {
			return be.useSetting( 'color.palette' ) || [];
		}
		return [];
	}

	/* ------------------------------------------------------------------ */
	/* Small building blocks                                               */
	/* ------------------------------------------------------------------ */

	// Compact picker: shows only the current option; clicking it slides the
	// full list down from the top. Closes on pick, outside click or Escape.
	function Picker( props ) {
		var open = useState( false );
		var ref = useRef( null );
		var isOpen = open[ 0 ];
		var setOpen = open[ 1 ];

		useEffect(
			function () {
				if ( ! isOpen ) {
					return;
				}
				function onDown( e ) {
					if ( ref.current && ! ref.current.contains( e.target ) ) {
						setOpen( false );
					}
				}
				function onKey( e ) {
					if ( e.key === 'Escape' ) {
						setOpen( false );
					}
				}
				var doc = ref.current ? ref.current.ownerDocument : document;
				doc.addEventListener( 'mousedown', onDown );
				doc.addEventListener( 'keydown', onKey );
				return function () {
					doc.removeEventListener( 'mousedown', onDown );
					doc.removeEventListener( 'keydown', onKey );
				};
			},
			[ isOpen ]
		);

		var current = props.options.filter( function ( o ) {
			return o.value === props.value;
		} )[ 0 ] || props.options[ 0 ];
		// props.marks: option values to flag with a dot (e.g. devices that hold their own value).
		var marks = props.marks || [];
		var otherMarked = marks.some( function ( m ) { return m !== current.value; } );

		return el(
			'span',
			{ ref: ref, className: 'shelfgrid-bc-picker ' + props.className + ( isOpen ? ' is-open' : '' ) },
			el(
				'button',
				{
					type: 'button',
					className: 'shelfgrid-bc-picker-toggle' + ( otherMarked ? ' has-mark' : '' ),
					title: current.label + ( otherMarked ? ' · ' + __( 'other devices have their own value' ) : '' ),
					'aria-label': props.label + ': ' + current.label,
					'aria-haspopup': 'listbox',
					'aria-expanded': isOpen ? 'true' : 'false',
					onClick: function () {
						setOpen( ! isOpen );
					}
				},
				current.content
			),
			el(
				'span',
				{ className: 'shelfgrid-bc-picker-menu', role: 'listbox', 'aria-label': props.label },
				props.options.map( function ( o ) {
					return el(
						'button',
						{
							type: 'button',
							key: o.value,
							role: 'option',
							tabIndex: isOpen ? 0 : -1,
							title: o.label,
							'aria-selected': o.value === current.value ? 'true' : 'false',
							className: 'shelfgrid-bc-picker-item' + ( o.value === current.value ? ' is-active' : '' ) + ( marks.indexOf( o.value ) !== -1 ? ' has-mark' : '' ),
							onClick: function () {
								setOpen( false );
								props.onChange( o.value );
							}
						},
						o.content
					);
				} )
			)
		);
	}

	// Element a host adds next to the label of a control declared with
	// 'merge_tags' => true (filter shelfgridbc.controlAddon). props.insert( text ) puts
	// the text at the caret of the control's text input (getNode() returns it).
	function controlAddon( control, value, onChange, getNode ) {
		if ( ! control.merge_tags || ! wp.hooks ) {
			return null;
		}
		return wp.hooks.applyFilters( 'shelfgridbc.controlAddon', null, control, {
			value: value,
			insert: function ( text ) {
				var current = isNil( value ) ? '' : String( value );
				var node = getNode();
				if ( ! node || typeof node.selectionStart !== 'number' ) {
					onChange( current + text );
					return;
				}
				var start = node.selectionStart;
				var end = node.selectionEnd;
				onChange( current.slice( 0, start ) + text + current.slice( end ) );
				var caret = start + text.length;
				window.setTimeout( function () {
					node.focus();
					node.setSelectionRange( caret, caret );
				}, 0 );
			}
		} );
	}

	// Extra urlQueryArgs of every ServerSideRender (filter shelfgridbc.ssrQueryArgs), e.g. the
	// order a host preview uses. The filter receives the data store's select().
	function ssrQueryArgs( blockName ) {
		var args = {};
		return wp.hooks && wp.data ? wp.hooks.applyFilters( 'shelfgridbc.ssrQueryArgs', args, blockName, wp.data.select ) : args;
	}

	// Label row: text on the left (a dot when the value is not the default, a reset button on
	// hover), device switch (responsive) on the right.
	function Label( props ) {
		var control = props.control;
		var text = el( 'span', { className: 'shelfgrid-bc-label-text' + ( props.modified ? ' is-modified' : '' ) }, control.label );
		var reset = props.onReset
			? el(
					'button',
					{
						type: 'button',
						className: 'shelfgrid-bc-reset',
						title: __( 'Reset to default' ),
						'aria-label': __( 'Reset to default' ) + ': ' + ( control.label || '' ),
						onClick: props.onReset
					},
					Icon( 'reset', 12 )
			  )
			: null;
		if ( ! control.responsive ) {
			if ( ! props.addon && ! props.modified ) {
				return control.label || null;
			}
			return el( 'span', { className: 'shelfgrid-bc-label' }, text, reset, props.addon || null );
		}
		return el(
			'span',
			{ className: 'shelfgrid-bc-label' },
			text,
			reset,
			props.addon || null,
			el( Picker, {
				className: 'shelfgrid-bc-devices',
				label: __( 'Device' ),
				value: props.device,
				onChange: props.setDevice,
				marks: props.marks || [],
				options: DEVICES.map( function ( d ) {
					return { value: d.type, label: d.label, content: Icon( d.icon, 14 ) };
				} )
			} )
		);
	}

	function Units( props ) {
		if ( ! props.units || props.units.length < 2 ) {
			return null;
		}
		return el( Picker, {
			className: 'shelfgrid-bc-units',
			label: __( 'Unit' ),
			value: props.value,
			onChange: props.onChange,
			options: props.units.map( function ( u ) {
				return { value: u, label: u, content: u };
			} )
		} );
	}

	// Wrapper that renders our own label row so every control looks alike.
	function Field( props ) {
		return el(
			'div',
			{ className: 'shelfgrid-bc-control ' + ( props.className || '' ) },
			props.label ? el( 'div', { className: 'shelfgrid-bc-control-head' }, el( 'span', { className: 'shelfgrid-bc-control-label' }, props.label ), props.aside || null ) : null,
			props.children,
			props.help ? el( 'p', { className: 'shelfgrid-bc-help' }, props.help ) : null
		);
	}

	/* ------------------------------------------------------------------ */
	/* Control components                                                  */
	/* ------------------------------------------------------------------ */

	/* --- Global kit lookups ------------------------------------------- */

	var KIT = data.kit || { colors: [], typography: [] };

	function kitColor( id ) {
		return ( KIT.colors || [] ).filter( function ( c ) { return c.id === id; } )[ 0 ] || null;
	}

	function kitTypo( id ) {
		return ( KIT.typography || [] ).filter( function ( t ) { return t.id === id; } )[ 0 ] || null;
	}

	function isGlobalColor( v ) {
		return typeof v === 'string' && v.indexOf( 'global:' ) === 0;
	}

	// "global:{id}" -> the kit's literal colour (for swatches); literals pass through.
	function displayColor( v ) {
		if ( isGlobalColor( v ) ) {
			var c = kitColor( v.slice( 7 ) );
			return c ? c.color : '';
		}
		return v || '';
	}

	// Popover listing the kit colours; the active one is ticked.
	function GlobalColorList( props ) {
		var colors = KIT.colors || [];
		if ( ! colors.length ) {
			return el( 'p', { className: 'shelfgrid-bc-empty' }, __( 'No global colours yet — add some under ShelfGrid → Global Kit.' ) );
		}
		return el(
			'div',
			{ className: 'shelfgrid-bc-globals' },
			colors.map( function ( c ) {
				var active = props.value === 'global:' + c.id;
				return el(
					'button',
					{
						type: 'button',
						key: c.id,
						className: 'shelfgrid-bc-global-item' + ( active ? ' is-active' : '' ),
						onClick: function () {
							props.onChange( 'global:' + c.id );
							props.close && props.close();
						}
					},
					el( 'span', { className: 'shelfgrid-bc-swatch' }, el( 'span', { className: 'shelfgrid-bc-swatch-fill', style: { background: c.color } } ) ),
					el( 'span', { className: 'shelfgrid-bc-global-title' }, c.title ),
					el( 'span', { className: 'shelfgrid-bc-global-sub' }, c.color ),
					active ? Icon( 'check', 14 ) : null
				);
			} )
		);
	}

	function ColorControl( props ) {
		var palette = usePalette();
		var value = props.value || '';
		var global = isGlobalColor( value ) ? kitColor( value.slice( 7 ) ) : null;
		var shown = displayColor( value );
		var text = global ? global.title : isGlobalColor( value ) ? __( 'Missing global' ) : value || __( 'Default' );

		// One row: label … [selected circle] [globe]. The globe only shows
		// when the kit has global colours to pick from.
		var swatchBtn = el( C.Dropdown, {
			className: 'shelfgrid-bc-color-dropdown',
			contentClassName: 'shelfgrid-bc-color-popover',
			popoverProps: { placement: 'left-start', offset: 12 },
			renderToggle: function ( t ) {
				return el(
					'button',
					{
						type: 'button',
						className: 'shelfgrid-bc-color-circle' + ( t.isOpen ? ' is-open' : '' ) + ( global ? ' is-global' : '' ),
						title: text,
						'aria-label': props.label + ': ' + text,
						'aria-expanded': t.isOpen,
						onClick: t.onToggle
					},
					el( 'span', { className: 'shelfgrid-bc-swatch' + ( shown ? '' : ' is-empty' ) }, shown ? el( 'span', { className: 'shelfgrid-bc-swatch-fill', style: { background: shown } } ) : null )
				);
			},
			renderContent: function () {
				return el(
					'div',
					{ className: 'shelfgrid-bc-color-custom' },
					global ? el( 'p', { className: 'shelfgrid-bc-color-hint' }, __( 'Picking a colour here switches this control from Global to Custom.' ) ) : null,
					el( C.ColorPalette, {
						colors: palette,
						value: shown,
						enableAlpha: true,
						clearable: true,
						onChange: function ( v ) {
							props.onChange( v || '' );
						}
					} )
				);
			}
		} );

		var globeBtn = ( KIT.colors || [] ).length
			? el( C.Dropdown, {
					contentClassName: 'shelfgrid-bc-globals-popover',
					popoverProps: { placement: 'left-start', offset: 12 },
					renderToggle: function ( t ) {
						return el( IconButton, { icon: 'globe', size: 15, className: 'shelfgrid-bc-globe', label: __( 'Global colors' ), isPressed: !! global || t.isOpen, onClick: t.onToggle } );
					},
					renderContent: function ( t ) {
						return el( GlobalColorList, { value: value, onChange: props.onChange, close: t.onClose } );
					}
			  } )
			: null;

		return el( Field, {
			className: 'shelfgrid-bc-color',
			label: props.label,
			help: props.help,
			aside: el( 'span', { className: 'shelfgrid-bc-color-aside' }, swatchBtn, globeBtn )
		} );
	}

	// "Manrope · 500 · 18px": family, weight and desktop size of a kit preset (picker subtitle).
	function typoPresetSummary( p ) {
		var bits = [ p.font_family || 'inherit' ];
		if ( p.font_weight ) {
			bits.push( p.font_weight );
		}
		if ( p.size_desktop !== '' && p.size_desktop !== undefined && p.size_desktop !== null ) {
			bits.push( Number( p.size_desktop ) + 'px' );
		}
		return bits.join( ' · ' );
	}

	// Popover listing the kit typography presets; the active one is ticked.
	function GlobalTypoList( props ) {
		var presets = KIT.typography || [];
		return el(
			'div',
			{ className: 'shelfgrid-bc-globals' },
			presets.map( function ( p ) {
				var active = props.value === p.id;
				return el(
					'button',
					{
						type: 'button',
						key: p.id,
						className: 'shelfgrid-bc-global-item' + ( active ? ' is-active' : '' ),
						onClick: function () {
							props.onChange( p.id );
							props.close && props.close();
						}
					},
					el( 'span', { className: 'shelfgrid-bc-typo-sample', style: { fontFamily: p.font_family ? '"' + p.font_family + '", sans-serif' : undefined, fontWeight: p.font_weight || undefined } }, 'Ag' ),
					el( 'span', { className: 'shelfgrid-bc-global-title' }, p.title ),
					el( 'span', { className: 'shelfgrid-bc-global-sub' }, typoPresetSummary( p ) ),
					active ? Icon( 'check', 14 ) : null
				);
			} )
		);
	}

	// Font control, laid out like the Typography row: label … [pencil = custom font] [globe = kit preset].
	// Global saves "global:{id}" (the preset's family); opening the pencil switches back to that family.
	function FontControl( props ) {
		var value = props.value || '';
		var isGlobal = value.indexOf( 'global:' ) === 0;
		var presetId = isGlobal ? value.slice( 7 ) : '';
		var preset = isGlobal ? kitTypo( presetId ) : null;
		var presets = KIT.typography || [];

		var pencil = el( C.Dropdown, {
			contentClassName: 'shelfgrid-bc-group-popover shelfgrid-bc-font',
			popoverProps: { placement: 'left-start', offset: 12 },
			renderToggle: function ( t ) {
				return el( IconButton, {
					icon: 'pencil',
					size: 14,
					className: 'shelfgrid-bc-typo-edit',
					label: value && ! isGlobal ? value : __( 'Custom font' ),
					isPressed: t.isOpen || ( !! value && ! isGlobal ),
					onClick: function () {
						if ( ! t.isOpen && isGlobal ) {
							props.onChange( preset && preset.font_family ? preset.font_family : '' );
						}
						t.onToggle();
					}
				} );
			},
			renderContent: function () {
				return el(
					'div',
					{ className: 'shelfgrid-bc-group-body' },
					el( 'div', { className: 'shelfgrid-bc-group-popover-title' }, props.label ),
					el(
						C.ComboboxControl,
						assign( assign( {}, props.sizeProps ), {
							label: __( 'Family' ),
							value: isGlobal ? '' : value,
							options: FONT_OPTIONS,
							allowReset: true,
							onChange: function ( v ) {
								props.onChange( v || '' );
							}
						} )
					)
				);
			}
		} );

		var globe = presets.length
			? el( C.Dropdown, {
					contentClassName: 'shelfgrid-bc-globals-popover',
					popoverProps: { placement: 'left-start', offset: 12 },
					renderToggle: function ( t ) {
						return el( IconButton, { icon: 'globe', size: 15, className: 'shelfgrid-bc-globe', label: preset ? preset.title : __( 'Global font' ), isPressed: isGlobal || t.isOpen, onClick: t.onToggle } );
					},
					renderContent: function ( t ) {
						return el( GlobalTypoList, {
							value: presetId,
							onChange: function ( id ) { props.onChange( 'global:' + id ); },
							close: t.onClose
						} );
					}
			  } )
			: null;

		return el(
			'div',
			{ className: 'shelfgrid-bc-field shelfgrid-bc-typo-row shelfgrid-bc-font' + ( isGlobal ? ' is-global' : '' ) },
			el( Field, {
				className: 'shelfgrid-bc-color',
				label: props.label,
				help: props.help,
				aside: el( 'span', { className: 'shelfgrid-bc-color-aside' }, pencil, globe )
			} )
		);
	}

	// Typography group as one row: label … [pencil = custom fields] [globe = presets].
	// Opening the pencil switches a preset back to custom so the fields show.
	function TypographyRow( props ) {
		var ctx = props.ctx;
		var gName = props.globalControl.name;
		var value = ctx.attributes[ gName ] || '';
		var preset = value ? kitTypo( value ) : null;
		var others = props.members.filter( function ( c ) { return c.name !== gName; } );
		var setPreset = function ( v ) { ctx.setAttributes( withKey( gName, v ) ); };

		var pencil = el( C.Dropdown, {
			contentClassName: 'shelfgrid-bc-group-popover',
			popoverProps: { placement: 'left-start', offset: 12 },
			renderToggle: function ( t ) {
				return el( IconButton, {
					icon: 'pencil',
					size: 14,
					className: 'shelfgrid-bc-typo-edit',
					label: __( 'Custom typography' ),
					isPressed: t.isOpen || ( ! value && others.some( function ( c ) { return JSON.stringify( ctx.attributes[ c.name ] ) !== JSON.stringify( c.default ); } ) ),
					onClick: function () {
						if ( ! t.isOpen && value ) { setPreset( '' ); }
						t.onToggle();
					}
				} );
			},
			renderContent: function () {
				return el(
					'div',
					{ className: 'shelfgrid-bc-group-body' },
					el( 'div', { className: 'shelfgrid-bc-group-popover-title' }, props.group.label ),
					others.map( function ( c ) {
						return el( ControlField, { key: c.name, control: c, controls: ctx.schema.controls, values: ctx.attributes, setValues: ctx.setAttributes, device: ctx.device, setDevice: ctx.setDevice } );
					} )
				);
			}
		} );

		var globe = ( KIT.typography || [] ).length
			? el( C.Dropdown, {
					contentClassName: 'shelfgrid-bc-globals-popover',
					popoverProps: { placement: 'left-start', offset: 12 },
					renderToggle: function ( t ) {
						return el( IconButton, { icon: 'globe', size: 15, className: 'shelfgrid-bc-globe', label: preset ? preset.title : __( 'Global typography' ), isPressed: !! preset || t.isOpen, onClick: t.onToggle } );
					},
					renderContent: function ( t ) {
						return el( GlobalTypoList, { value: value, onChange: setPreset, close: t.onClose } );
					}
			  } )
			: null;

		return el(
			'div',
			{ className: 'shelfgrid-bc-field shelfgrid-bc-typo-row' },
			el( Field, {
				className: 'shelfgrid-bc-color',
				label: props.group.label,
				aside: el( 'span', { className: 'shelfgrid-bc-color-aside' }, pencil, globe )
			} )
		);
	}

	// Typography group header field: pick a kit preset or "Custom".
	function GlobalTypographyControl( props ) {
		var value = props.value || '';
		var preset = value ? kitTypo( value ) : null;
		var presets = KIT.typography || [];
		var text = preset ? preset.title : value ? __( 'Missing preset' ) : __( 'Custom' );

		return el(
			Field,
			{ className: 'shelfgrid-bc-global-typo', label: props.label, help: props.control.description },
			el( C.Dropdown, {
				contentClassName: 'shelfgrid-bc-globals-popover',
				popoverProps: { placement: 'left-start', offset: 12 },
				renderToggle: function ( t ) {
					return el(
						'button',
						{ type: 'button', className: 'shelfgrid-bc-color-toggle shelfgrid-bc-typo-toggle' + ( t.isOpen ? ' is-open' : '' ) + ( preset ? ' is-global' : '' ), onClick: t.onToggle, 'aria-expanded': t.isOpen },
						Icon( preset ? 'globe' : 'pencil', 15 ),
						el( 'span', { className: 'shelfgrid-bc-color-value', style: preset ? { fontFamily: preset.font_family ? '"' + preset.font_family + '", sans-serif' : undefined, fontWeight: preset.font_weight || undefined } : null }, text ),
						preset ? el( 'span', { className: 'shelfgrid-bc-global-badge' }, __( 'Global' ) ) : null,
						Icon( 'chevron-down', 13 )
					);
				},
				renderContent: function ( t ) {
					return el(
						'div',
						{ className: 'shelfgrid-bc-globals' },
						el(
							'button',
							{
								type: 'button',
								className: 'shelfgrid-bc-global-item' + ( ! value ? ' is-active' : '' ),
								onClick: function () {
									props.onChange( '' );
									t.onClose();
								}
							},
							Icon( 'pencil', 16 ),
							el( 'span', { className: 'shelfgrid-bc-global-title' }, __( 'Custom' ) ),
							el( 'span', { className: 'shelfgrid-bc-global-sub' }, __( 'set every property below' ) ),
							! value ? Icon( 'check', 14 ) : null
						),
						presets.map( function ( p ) {
							var active = value === p.id;
							return el(
								'button',
								{
									type: 'button',
									key: p.id,
									className: 'shelfgrid-bc-global-item' + ( active ? ' is-active' : '' ),
									onClick: function () {
										props.onChange( p.id );
										t.onClose();
									}
								},
								el( 'span', { className: 'shelfgrid-bc-typo-sample', style: { fontFamily: p.font_family ? '"' + p.font_family + '", sans-serif' : undefined, fontWeight: p.font_weight || undefined } }, 'Ag'),
								el( 'span', { className: 'shelfgrid-bc-global-title' }, p.title ),
								el( 'span', { className: 'shelfgrid-bc-global-sub' }, typoPresetSummary( p ) ),
								active ? Icon( 'check', 14 ) : null
							);
						} ),
						! presets.length ? el( 'p', { className: 'shelfgrid-bc-empty' }, __( 'No presets yet — add some under ShelfGrid → Global Kit.' ) ) : null
					);
				}
			} )
		);
	}

	function SliderControl( props ) {
		var control = props.control;
		var units = control.size_units || [ 'px' ];
		var inherited = props.inherited || null;
		var fallbackUnit = ( inherited && inherited.unit ) || ( control.placeholder && typeof control.placeholder === 'object' && control.placeholder.unit ) || units[ 0 ];
		var value = assign( { size: '', unit: fallbackUnit }, props.value || {} );
		// No size of its own: the stored unit is just a default, so mirror the inherited unit
		// unless the user picked one here.
		var pickedUnit = useState( null );
		if ( isNil( value.size ) || value.size === '' ) {
			value.unit = pickedUnit[ 0 ] || fallbackUnit;
		}
		var range = ( control.range && control.range[ value.unit ] ) || { min: 0, max: 100, step: 1 };
		// Empty slider shows the inherited (larger device) size, else the control placeholder.
		var hint = inherited && inherited.size !== '' && ! isNil( inherited.size ) ? inherited.size
			: ( control.placeholder && typeof control.placeholder === 'object' ? control.placeholder.size : undefined );
		hint = isNil( hint ) || hint === '' || isNaN( Number( hint ) ) || value.unit !== fallbackUnit ? undefined : Number( hint );
		return el(
			Field,
			{
				className: 'shelfgrid-bc-slider',
				label: props.label,
				help: control.description,
				aside: el( Units, {
					units: units,
					value: value.unit,
					onChange: function ( u ) {
						pickedUnit[ 1 ]( u );
						props.onChange( assign( value, { unit: u } ) );
					}
				} )
			},
			// The "custom" unit takes any CSS text (calc(), repeat(…)).
			value.unit === 'custom'
				? el( 'input', {
						type: 'text',
						className: 'shelfgrid-bc-input',
						value: isNil( value.size ) ? '' : value.size,
						placeholder: 'calc(100% - 2rem)',
						onChange: function ( e ) {
							props.onChange( assign( value, { size: e.target.value } ) );
						}
				  } )
				: el(
						C.RangeControl,
						assign( sizeProps, {
							value: isNil( value.size ) || value.size === '' || isNaN( Number( value.size ) ) ? undefined : Number( value.size ),
							min: range.min,
							max: range.max,
							step: range.step || 1,
							initialPosition: hint,
							placeholder: isNil( hint ) ? undefined : String( hint ),
							allowReset: true,
							onChange: function ( v ) {
								props.onChange( assign( value, { size: v === undefined ? '' : v } ) );
							}
						} )
				  )
		);
	}

	// Grid of image previews (shape dividers).
	function VisualChoiceControl( props ) {
		var control = props.control;
		var cols = control.columns || 2;
		return el(
			Field,
			{ className: 'shelfgrid-bc-visual', label: props.label, help: control.description },
			el(
				'div',
				{ className: 'shelfgrid-bc-visual-grid', style: { gridTemplateColumns: 'repeat(' + cols + ', minmax(0, 1fr))' } },
				( control.options || [] ).map( function ( o ) {
					var active = props.value === o.value;
					return el(
						'button',
						{
							type: 'button',
							key: o.value || '_none',
							className: 'shelfgrid-bc-visual-item' + ( active ? ' is-active' : '' ),
							title: o.title,
							'aria-pressed': active ? 'true' : 'false',
							onClick: function () {
								props.onChange( o.value );
							}
						},
						o.image ? el( 'img', { src: o.image, alt: '' } ) : el( 'span', { className: 'shelfgrid-bc-visual-none' }, o.title ),
						el( 'span', { className: 'shelfgrid-bc-visual-title' }, o.title )
					);
				} )
			)
		);
	}

	function AlertControl( props ) {
		var c = props.control;
		return el(
			'div',
			{ className: 'shelfgrid-bc-field shelfgrid-bc-alert is-' + ( c.alert_type || 'info' ) },
			Icon( c.alert_type === 'warning' ? 'warning' : 'info', 16 ),
			el( 'div', null, c.heading ? el( 'strong', null, c.heading ) : null, el( 'span', null, c.content || '' ) )
		);
	}

	// A native <select> with optgroups when options carry group labels, otherwise SelectControl.
	function SelectField( props ) {
		var options = props.control.options || [];
		var grouped = options.some( function ( o ) {
			return !! o.group;
		} );
		if ( ! grouped ) {
			return el(
				C.SelectControl,
				assign( sizeProps, {
					value: isNil( props.value ) ? '' : props.value,
					options: options,
					onChange: props.onChange
				} )
			);
		}
		var groups = [];
		options.forEach( function ( o ) {
			var name = o.group || '';
			var g = groups.filter( function ( x ) {
				return x.name === name;
			} )[ 0 ];
			if ( ! g ) {
				g = { name: name, items: [] };
				groups.push( g );
			}
			g.items.push( o );
		} );
		return el(
			'select',
			{
				className: 'shelfgrid-bc-input shelfgrid-bc-select-native',
				value: isNil( props.value ) ? '' : props.value,
				onChange: function ( e ) {
					props.onChange( e.target.value );
				}
			},
			groups.map( function ( g, i ) {
				var items = g.items.map( function ( o ) {
					return el( 'option', { key: o.value, value: o.value }, o.label );
				} );
				return g.name ? el( 'optgroup', { key: g.name, label: g.name }, items ) : el( Fragment, { key: 'g' + i }, items );
			} )
		);
	}

	// Also draws GAPS (props.sides = [ 'column', 'row' ]).
	function DimensionsControl( props ) {
		var control = props.control;
		var units = control.size_units || [ 'px' ];
		var sides = props.sides || SIDES;
		var inherited = props.inherited || null;
		var empty = { unit: ( inherited && inherited.unit ) || units[ 0 ], isLinked: inherited && ! isNil( inherited.isLinked ) ? inherited.isLinked : true };
		sides.forEach( function ( s ) {
			empty[ s ] = '';
		} );
		var value = assign( empty, props.value || {} );
		// No side of its own: the stored unit is just a default, so mirror the inherited unit
		// unless the user picked one here (same rule as SliderControl).
		var pickedUnit = useState( null );
		var hasOwn = sides.some( function ( s ) { return ! isNil( value[ s ] ) && value[ s ] !== ''; } );
		if ( ! hasOwn ) {
			value.unit = pickedUnit[ 0 ] || empty.unit;
		}
		var placeholder = isNil( control.placeholder ) || control.placeholder === '' || typeof control.placeholder === 'object' ? '–' : String( control.placeholder );
		// Empty sides show the larger device's value they inherit.
		function sidePlaceholder( side ) {
			if ( inherited && ! isNil( inherited[ side ] ) && inherited[ side ] !== '' ) {
				return String( inherited[ side ] );
			}
			return placeholder;
		}

		function setSide( side, v ) {
			var next = assign( value, {} );
			if ( value.isLinked ) {
				sides.forEach( function ( s ) {
					next[ s ] = v;
				} );
			} else {
				next[ side ] = v;
			}
			props.onChange( next );
		}

		return el(
			Field,
			{
				className: 'shelfgrid-bc-dimensions',
				label: props.label,
				help: control.description,
				aside: el( Units, {
					units: units,
					value: value.unit,
					onChange: function ( u ) {
						pickedUnit[ 1 ]( u );
						props.onChange( assign( value, { unit: u } ) );
					}
				} )
			},
			el(
				'div',
				{ className: 'shelfgrid-bc-dim-group' + ( value.isLinked ? ' is-linked' : '' ) },
				sides.map( function ( side ) {
					return el(
						'label',
						{ className: 'shelfgrid-bc-dim', key: side },
						el( 'input', {
							type: 'number',
							className: 'shelfgrid-bc-dim-input',
							value: isNil( value[ side ] ) ? '' : value[ side ],
							placeholder: sidePlaceholder( side ),
							'aria-label': side,
							onChange: function ( e ) {
								setSide( side, e.target.value );
							}
						} ),
						el( 'span', { className: 'shelfgrid-bc-dim-label' }, side )
					);
				} ),
				el( IconButton, {
					className: 'shelfgrid-bc-dim-link',
					icon: value.isLinked ? 'link' : 'unlink',
					size: 15,
					isPressed: value.isLinked,
					label: value.isLinked ? __( 'Unlink values' ) : __( 'Link values together' ),
					onClick: function () {
						props.onChange( assign( value, { isLinked: ! value.isLinked } ) );
					}
				} )
			)
		);
	}

	// Buttons sit under the label; 'inline' => true puts them on the label
	// row (right-aligned).
	function ChooseControl( props ) {
		var control = props.control;
		var inline = control.inline === true;
		var buttons = el(
			'div',
			{ className: 'shelfgrid-bc-segmented', role: 'group', 'aria-label': control.label },
			( control.options || [] ).map( function ( o ) {
				var active = props.value === o.value;
				return el(
					C.Button,
					{
						key: o.value,
						className: 'shelfgrid-bc-segment' + ( active ? ' is-active' : '' ),
						label: o.title,
						showTooltip: true,
						'aria-pressed': active ? 'true' : 'false',
						onClick: function () {
							props.onChange( active && control.toggle !== false ? '' : o.value );
						}
					},
					iconFrom( o.icon, inline ? 16 : 18 )
				);
			} )
		);
		if ( inline ) {
			return el( Field, { className: 'shelfgrid-bc-choose is-inline', label: props.label, help: control.description, aside: buttons } );
		}
		return el( Field, { className: 'shelfgrid-bc-choose', label: props.label, help: control.description }, buttons );
	}

	function UrlControl( props ) {
		var value = assign( { url: '', is_external: false, nofollow: false }, props.value || {} );
		var inputNode = null;
		var addon = controlAddon( props.control, value.url, function ( v ) {
			props.onChange( assign( value, { url: v } ) );
		}, function () { return inputNode; } );
		var flags = [];
		if ( value.is_external ) {
			flags.push( __( 'new tab' ) );
		}
		if ( value.nofollow ) {
			flags.push( 'nofollow' );
		}
		return el(
			Field,
			{
				className: 'shelfgrid-bc-url',
				label: addon ? el( 'span', { className: 'shelfgrid-bc-label' }, props.label, addon ) : props.label,
				help: props.control.description,
				aside: el( C.Dropdown, {
					popoverProps: { placement: 'left-start', offset: 12 },
					renderToggle: function ( t ) {
						return el( IconButton, { icon: 'gear', size: 15, label: __( 'Link options' ), isPressed: t.isOpen || flags.length > 0, onClick: t.onToggle } );
					},
					renderContent: function () {
						return el(
							'div',
							{ className: 'shelfgrid-bc-url-options' },
							el( C.ToggleControl, {
								__nextHasNoMarginBottom: true,
								label: __( 'Open in new window' ),
								checked: !! value.is_external,
								onChange: function ( v ) {
									props.onChange( assign( value, { is_external: v } ) );
								}
							} ),
							el( C.ToggleControl, {
								__nextHasNoMarginBottom: true,
								label: __( 'Add nofollow' ),
								checked: !! value.nofollow,
								onChange: function ( v ) {
									props.onChange( assign( value, { nofollow: v } ) );
								}
							} )
						);
					}
				} )
			},
			el(
				'input',
				{
					type: 'url',
					ref: function ( n ) { inputNode = n; },
					className: 'shelfgrid-bc-input',
					value: value.url,
					placeholder: props.control.placeholder || 'https://',
					onChange: function ( e ) {
						props.onChange( assign( value, { url: e.target.value } ) );
					}
				}
			),
			flags.length ? el( 'span', { className: 'shelfgrid-bc-url-flags' }, flags.join( ' · ' ) ) : null
		);
	}

	function MediaControl( props ) {
		var value = assign( { id: 0, url: '', alt: '' }, props.value || {} );
		return el(
			Field,
			{ className: 'shelfgrid-bc-media', label: props.label, help: props.control.description },
			el(
				MediaUploadCheck,
				null,
				el( MediaUpload, {
					allowedTypes: props.control.media_types || [ 'image' ],
					value: value.id,
					onSelect: function ( media ) {
						props.onChange( { id: media.id, url: media.url, alt: media.alt || '' } );
					},
					render: function ( r ) {
						return el(
							'div',
							{ className: 'shelfgrid-bc-media-box' + ( value.url ? ' has-image' : '' ) },
							value.url
								? el(
										'div',
										{ className: 'shelfgrid-bc-media-preview', onClick: r.open, role: 'button', tabIndex: 0 },
										el( 'img', { src: value.url, alt: value.alt } ),
										el( 'span', { className: 'shelfgrid-bc-media-overlay' }, Icon( 'pencil', 18 ) )
								  )
								: el(
										'button',
										{ type: 'button', className: 'shelfgrid-bc-media-empty', onClick: r.open },
										Icon( 'image', 26 ),
										el( 'span', null, __( 'Choose Image' ) )
								  ),
							value.url
								? el(
										'div',
										{ className: 'shelfgrid-bc-media-actions' },
										el( C.Button, { size: 'small', variant: 'tertiary', onClick: r.open }, __( 'Replace' ) ),
										el(
											C.Button,
											{
												size: 'small',
												variant: 'tertiary',
												isDestructive: true,
												onClick: function () {
													props.onChange( { id: 0, url: '', alt: '' } );
												}
											},
											__( 'Remove' )
										)
								  )
								: null
						);
					}
				} )
			)
		);
	}

	/* --- Gallery (several images, Elementor's GALLERY) ----------------- */

	// Value: [ { id, url }, … ] in the order picked. The media modal opens as a
	// gallery, so images can be added, removed and dragged into order there.
	function GalleryControl( props ) {
		var value = Array.isArray( props.value ) ? props.value : [];
		var ids = value.map( function ( v ) { return v.id; } ).filter( Boolean );
		return el(
			Field,
			{ className: 'shelfgrid-bc-media shelfgrid-bc-gallery', label: props.label, help: props.control.description },
			el(
				MediaUploadCheck,
				null,
				el( MediaUpload, {
					allowedTypes: [ 'image' ],
					multiple: true,
					gallery: true,
					addToGallery: ids.length > 0,
					value: ids,
					onSelect: function ( items ) {
						props.onChange( ( items || [] ).map( function ( m ) {
							return { id: m.id, url: m.url };
						} ) );
					},
					render: function ( r ) {
						if ( ! value.length ) {
							return el(
								'button',
								{ type: 'button', className: 'shelfgrid-bc-media-empty', onClick: r.open },
								Icon( 'slides', 26 ),
								el( 'span', null, __( 'Add Images' ) )
							);
						}
						return el(
							'div',
							{ className: 'shelfgrid-bc-media-box has-image' },
							el(
								'div',
								{ className: 'shelfgrid-bc-gallery-thumbs', onClick: r.open, role: 'button', tabIndex: 0, title: __( 'Edit gallery' ) },
								value.map( function ( v, i ) {
									return el( 'img', { key: ( v.id || 'u' ) + '-' + i, src: v.url, alt: '' } );
								} )
							),
							el(
								'div',
								{ className: 'shelfgrid-bc-media-actions' },
								el( 'span', { className: 'shelfgrid-bc-gallery-count' }, value.length + ' ' + ( value.length === 1 ? __( 'image' ) : __( 'images' ) ) ),
								el( C.Button, { size: 'small', variant: 'tertiary', onClick: r.open }, __( 'Edit' ) ),
								el(
									C.Button,
									{
										size: 'small',
										variant: 'tertiary',
										isDestructive: true,
										onClick: function () {
											props.onChange( [] );
										}
									},
									__( 'Clear' )
								)
							)
						);
					}
				} )
			)
		);
	}

	/* --- Icons (icon libraries + SVG upload) -------------------------- */

	// Libraries come from PHP (Plugin::get_icon_libraries(), filter shelfgrid_bc/icon_libraries)
	// and can also be extended in JS: wp.hooks.addFilter( 'shelfgrid_bc.iconLibraries', ns, fn ).
	// Each library's JSON (name => inner SVG, or { svg, viewBox }) is fetched once, editor
	// only: the chosen icon's markup is saved in the block, so the frontend loads nothing.
	var iconLibrariesCache = null;
	function getIconLibraries() {
		if ( ! iconLibrariesCache ) {
			var libs = assign( data.iconLibraries || {}, {} );
			iconLibrariesCache = wp.hooks ? wp.hooks.applyFilters( 'shelfgrid_bc.iconLibraries', libs ) : libs;
		}
		return iconLibrariesCache;
	}

	var iconSets = {};
	function loadIconSet( id ) {
		var lib = getIconLibraries()[ id ];
		if ( ! lib ) {
			return Promise.resolve( {} );
		}
		if ( ! iconSets[ id ] ) {
			iconSets[ id ] = window
				.fetch( lib.url )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( json ) {
					// Normalise to name => { svg, viewBox }.
					var out = {};
					Object.keys( json ).forEach( function ( n ) {
						var v = json[ n ];
						out[ n ] = typeof v === 'string' ? { svg: v, viewBox: lib.view_box } : { svg: v.svg || '', viewBox: v.viewBox || lib.view_box };
					} );
					return out;
				} )
				.catch( function () {
					delete iconSets[ id ];
					return {};
				} );
		}
		return iconSets[ id ];
	}

	function IconSvg( props ) {
		var stroke = !! props.stroke;
		return el( 'svg', {
			viewBox: props.viewBox || '0 0 16 16',
			width: props.size,
			height: props.size,
			fill: stroke ? 'none' : 'currentColor',
			stroke: stroke ? 'currentColor' : undefined,
			strokeWidth: stroke ? 2 : undefined,
			strokeLinecap: stroke ? 'round' : undefined,
			strokeLinejoin: stroke ? 'round' : undefined,
			'aria-hidden': true,
			dangerouslySetInnerHTML: { __html: props.svg }
		} );
	}

	var ICON_PAGE = 240;

	function IconLibraryModal( props ) {
		var libs = getIconLibraries();
		var ids = Object.keys( libs );
		var tab = useState( props.value.library && libs[ props.value.library ] ? props.value.library : 'all' );
		var sets = useState( {} );
		var search = useState( '' );
		var limit = useState( ICON_PAGE );
		var picked = useState( props.value.library && libs[ props.value.library ] ? props.value.library + ':' + props.value.value : '' );
		var searchRef = useRef();

		var wanted = tab[ 0 ] === 'all' ? ids : [ tab[ 0 ] ];

		useEffect(
			function () {
				var alive = true;
				wanted.forEach( function ( id ) {
					if ( sets[ 0 ][ id ] ) {
						return;
					}
					loadIconSet( id ).then( function ( set ) {
						if ( alive ) {
							sets[ 1 ]( function ( prev ) {
								return assign( prev, withKey( id, set ) );
							} );
						}
					} );
				} );
				return function () {
					alive = false;
				};
			},
			[ tab[ 0 ] ]
		);

		useEffect( function () {
			if ( searchRef.current ) {
				searchRef.current.focus();
			}
		}, [] );

		var loading = wanted.some( function ( id ) {
			return ! sets[ 0 ][ id ];
		} );

		// [ { lib, name } ] for the active tab, filtered by every search word.
		var items = useMemo(
			function () {
				var terms = search[ 0 ].toLowerCase().split( /\s+/ ).filter( Boolean );
				var out = [];
				wanted.forEach( function ( id ) {
					var set = sets[ 0 ][ id ];
					if ( ! set ) {
						return;
					}
					Object.keys( set ).forEach( function ( n ) {
						if (
							terms.every( function ( t ) {
								return n.indexOf( t ) !== -1;
							} )
						) {
							out.push( { lib: id, name: n } );
						}
					} );
				} );
				return out;
			},
			[ tab[ 0 ], sets[ 0 ], search[ 0 ] ]
		);

		function valueFor( lib, name ) {
			var icon = sets[ 0 ][ lib ][ name ];
			return { library: lib, value: name, svg: icon.svg, viewbox: icon.viewBox, stroke: !! libs[ lib ].stroke, id: 0, url: '' };
		}

		function insert() {
			if ( ! picked[ 0 ] ) {
				return;
			}
			var at = picked[ 0 ].indexOf( ':' );
			var lib = picked[ 0 ].slice( 0, at );
			var name = picked[ 0 ].slice( at + 1 );
			if ( sets[ 0 ][ lib ] && sets[ 0 ][ lib ][ name ] ) {
				props.onSelect( valueFor( lib, name ) );
			}
		}

		function count( id ) {
			return sets[ 0 ][ id ] ? Object.keys( sets[ 0 ][ id ] ).length : null;
		}
		var total = ids.reduce( function ( sum, id ) {
			return sum + ( count( id ) || 0 );
		}, 0 );

		function tabButton( id, label, iconNode, n ) {
			return el(
				'button',
				{
					key: id,
					type: 'button',
					className: 'shelfgrid-bc-iconlib-tab' + ( tab[ 0 ] === id ? ' is-active' : '' ),
					onClick: function () {
						tab[ 1 ]( id );
						limit[ 1 ]( ICON_PAGE );
					}
				},
				el( 'span', { className: 'shelfgrid-bc-iconlib-tab-icon' }, iconNode ),
				el( 'span', { className: 'shelfgrid-bc-iconlib-tab-label' }, label ),
				null === n ? null : el( 'span', { className: 'shelfgrid-bc-iconlib-tab-count' }, n )
			);
		}

		return el(
			C.Modal,
			{
				className: 'shelfgrid-bc-iconlib',
				overlayClassName: 'shelfgrid-bc-iconlib-overlay',
				title: __( 'Icon Library' ),
				icon: el( 'span', { className: 'shelfgrid-bc-iconlib-logo' }, Icon( 'star', 18 ) ),
				onRequestClose: props.onClose,
				shouldCloseOnClickOutside: true
			},
			el(
				'div',
				{ className: 'shelfgrid-bc-iconlib-body' },
				el(
					'nav',
					{ className: 'shelfgrid-bc-iconlib-sidebar', 'aria-label': __( 'Icon libraries' ) },
					// Total only once every library has loaded, so it is never a partial sum.
					tabButton( 'all', __( 'All Icons' ), Icon( 'grid', 18 ), ids.every( function ( id ) { return !! sets[ 0 ][ id ]; } ) ? total : null ),
					ids.map( function ( id ) {
						var lib = libs[ id ];
						return tabButton( id, lib.label, lib.icon ? iconFrom( lib.icon, 18 ) : Icon( 'star', 18 ), count( id ) );
					} )
				),
				el(
					'div',
					{ className: 'shelfgrid-bc-iconlib-main' },
					el(
						'div',
						{ className: 'shelfgrid-bc-iconlib-search' },
						Icon( 'search', 18 ),
						el( 'input', {
							ref: searchRef,
							type: 'search',
							value: search[ 0 ],
							placeholder: __( 'Filter by name…' ),
							onChange: function ( e ) {
								search[ 1 ]( e.target.value );
								limit[ 1 ]( ICON_PAGE );
							}
						} ),
						el( 'span', { className: 'shelfgrid-bc-iconlib-found' }, loading ? '' : items.length + ' ' + __( 'icons' ) )
					),
					el(
						'div',
						{ className: 'shelfgrid-bc-iconlib-scroll' },
						loading && ! items.length
							? el( 'div', { className: 'shelfgrid-bc-iconlib-empty' }, el( C.Spinner ) )
							: ! items.length
							? el( 'div', { className: 'shelfgrid-bc-iconlib-empty' }, Icon( 'search', 32 ), el( 'p', null, __( 'No icons match your search.' ) ) )
							: el(
									'div',
									{ className: 'shelfgrid-bc-iconlib-grid' },
									items.slice( 0, limit[ 0 ] ).map( function ( it ) {
										var key = it.lib + ':' + it.name;
										var icon = sets[ 0 ][ it.lib ][ it.name ];
										return el(
											'button',
											{
												key: key,
												type: 'button',
												title: it.name,
												className: 'shelfgrid-bc-iconlib-tile' + ( picked[ 0 ] === key ? ' is-selected' : '' ),
												onClick: function () {
													picked[ 1 ]( key );
												},
												onDoubleClick: function () {
													props.onSelect( valueFor( it.lib, it.name ) );
												}
											},
											el( 'span', { className: 'shelfgrid-bc-iconlib-tile-icon' }, el( IconSvg, { svg: icon.svg, viewBox: icon.viewBox, stroke: libs[ it.lib ].stroke, size: 28 } ) ),
											el( 'span', { className: 'shelfgrid-bc-iconlib-tile-name' }, it.name )
										);
									} ),
									items.length > limit[ 0 ]
										? el(
												'button',
												{
													type: 'button',
													className: 'shelfgrid-bc-iconlib-more',
													onClick: function () {
														limit[ 1 ]( limit[ 0 ] + ICON_PAGE );
													}
												},
												__( 'Load more' ) + ' (' + ( items.length - limit[ 0 ] ) + ')'
										  )
										: null
							  )
					)
				)
			),
			el(
				'div',
				{ className: 'shelfgrid-bc-iconlib-footer' },
				el( 'span', { className: 'shelfgrid-bc-iconlib-hint' }, __( 'Tip: double-click an icon to insert it.' ) ),
				el( C.Button, { variant: 'tertiary', onClick: props.onClose }, __( 'Cancel' ) ),
				el( C.Button, { variant: 'primary', className: 'shelfgrid-bc-iconlib-insert', disabled: ! picked[ 0 ], onClick: insert }, __( 'Insert' ) )
			)
		);
	}

	function IconsControl( props ) {
		var empty = { library: '', value: '', svg: '', viewbox: '', stroke: false, id: 0, url: '' };
		var value = assign( empty, props.value || {} );
		var open = useState( false );

		var preview = null;
		if ( value.library === 'svg' && value.url ) {
			preview = el( 'img', { src: value.url, alt: '' } );
		} else if ( value.library && value.svg ) {
			preview = el( IconSvg, { svg: value.svg, viewBox: value.viewbox || '0 0 16 16', stroke: value.stroke, size: 32 } );
		}

		return el(
			Field,
			{ className: 'shelfgrid-bc-icons', label: props.label, help: props.control.description },
			el(
				'div',
				{ className: 'shelfgrid-bc-icons-box' },
				el(
					'button',
					{
						type: 'button',
						className: 'shelfgrid-bc-icons-preview',
						title: value.value || __( 'Choose icon' ),
						onClick: function () {
							open[ 1 ]( true );
						}
					},
					preview || Icon( 'plus', 20 )
				),
				el(
					'div',
					{ className: 'shelfgrid-bc-icons-actions' },
					el( C.Button, { size: 'small', variant: 'secondary', onClick: function () { open[ 1 ]( true ); } }, __( 'Icon Library' ) ),
					el(
						MediaUploadCheck,
						null,
						el( MediaUpload, {
							allowedTypes: [ 'image/svg+xml' ],
							value: value.id,
							onSelect: function ( media ) {
								props.onChange( { library: 'svg', value: '', svg: '', id: media.id, url: media.url } );
							},
							render: function ( r ) {
								return el( C.Button, { size: 'small', variant: 'secondary', onClick: r.open }, __( 'Upload SVG' ) );
							}
						} )
					),
					value.library
						? el( C.Button, { size: 'small', variant: 'tertiary', isDestructive: true, onClick: function () { props.onChange( empty ); } }, __( 'Remove' ) )
						: null
				)
			),
			open[ 0 ]
				? el( IconLibraryModal, {
						value: value,
						onClose: function () {
							open[ 1 ]( false );
						},
						onSelect: function ( v ) {
							props.onChange( v );
							open[ 1 ]( false );
						}
				  } )
				: null
		);
	}

	function ShadowControl( props ) {
		var isBox = props.control.type === 'box_shadow';
		var def = isBox
			? { horizontal: 0, vertical: 0, blur: 10, spread: 0, color: '', position: '' }
			: { horizontal: 0, vertical: 0, blur: 10, color: '' };
		var value = assign( def, props.value || {} );
		var fields = [
			[ 'horizontal', __( 'Horizontal' ), -100, 100 ],
			[ 'vertical', __( 'Vertical' ), -100, 100 ],
			[ 'blur', __( 'Blur' ), 0, 100 ]
		];
		if ( isBox ) {
			fields.push( [ 'spread', __( 'Spread' ), -100, 100 ] );
		}
		function set( k, v ) {
			props.onChange( assign( value, withKey( k, v ) ) );
		}
		return el(
			'div',
			{ className: 'shelfgrid-bc-shadow' },
			el( ColorControl, {
				label: props.label,
				help: props.control.description,
				value: value.color,
				onChange: function ( v ) {
					set( 'color', v );
				}
			} ),
			value.color
				? el(
						'div',
						{ className: 'shelfgrid-bc-shadow-fields' },
						fields.map( function ( f ) {
							return el(
								C.RangeControl,
								assign( sizeProps, {
									key: f[ 0 ],
									label: f[ 1 ],
									value: Number( value[ f[ 0 ] ] ) || 0,
									min: f[ 2 ],
									max: f[ 3 ],
									onChange: function ( v ) {
										set( f[ 0 ], v );
									}
								} )
							);
						} ),
						isBox
							? el(
									C.SelectControl,
									assign( sizeProps, {
										label: __( 'Position' ),
										value: value.position || '',
										options: [
											{ value: '', label: __( 'Outline' ) },
											{ value: 'inset', label: __( 'Inset' ) }
										],
										onChange: function ( v ) {
											set( 'position', v );
										}
									} )
							  )
							: null
				  )
				: null
		);
	}

	function RepeaterControl( props ) {
		var control = props.control;
		var items = Array.isArray( props.value ) ? props.value : [];
		var fieldMap = {};
		( control.fields || [] ).forEach( function ( f ) { fieldMap[ f.name ] = f; } );
		var openState = useState( null );
		var open = openState[ 0 ];
		var setOpen = openState[ 1 ];
		// Drag and drop by the grip: { from, over, after } while a row is being dragged.
		var dragState = useState( null );
		var drag = dragState[ 0 ];
		var setDrag = dragState[ 1 ];

		function update( list ) {
			props.onChange( list );
		}

		function dropDragged() {
			if ( ! drag || null === drag.over ) {
				setDrag( null );
				return;
			}
			var to = drag.over + ( drag.after ? 1 : 0 );
			if ( to > drag.from ) {
				to--;
			}
			if ( to !== drag.from ) {
				var l = items.slice();
				var moved = l.splice( drag.from, 1 )[ 0 ];
				l.splice( to, 0, moved );
				update( l );
			}
			setDrag( null );
		}

		function newItem() {
			var it = { _id: genId() };
			( control.fields || [] ).forEach( function ( f ) {
				it[ f.name ] = f.default;
			} );
			return it;
		}

		function titleOf( it, i ) {
			var fallback = ( control.item_label || __( 'Item' ) ) + ' #' + ( i + 1 );
			var t = control.title_field || '';
			if ( ! t ) {
				return fallback;
			}
			// {{{ key }}}, a dotted path into an object value ({{{ icon.value }}}), or fallbacks
			// ({{{ label || field }}}: the first that isn't empty). A select's value shows as its
			// option text; an unset field as its default.
			function valueOf( k ) {
				var v = k.split( '.' ).reduce( function ( o, p ) {
					return isNil( o ) ? o : o[ p ];
				}, it );
				var f = fieldMap[ k ];
				if ( ( isNil( v ) || '' === v ) && f && ! isNil( f.default ) && 'object' !== typeof f.default ) {
					v = f.default;
				}
				if ( isNil( v ) || 'object' === typeof v ) {
					return '';
				}
				var opts = f && f.options;
				if ( opts && 'object' === typeof opts ) {
					if ( Array.isArray( opts ) ) {
						opts.forEach( function ( o ) {
							if ( o && String( o.value ) === String( v ) && ! isNil( o.label ) ) {
								v = o.label;
							}
						} );
					} else if ( 'string' === typeof opts[ v ] ) {
						v = opts[ v ];
					}
				}
				return String( v );
			}
			var out = t.replace( /\{\{\{?\s*([\w.-]+(?:\s*\|\|\s*[\w.-]+)*)\s*\}?\}\}/g, function ( _, expr ) {
				var keys = expr.split( '||' );
				for ( var n = 0; n < keys.length; n++ ) {
					var v = valueOf( keys[ n ].trim() );
					if ( '' !== v.trim() ) {
						return v;
					}
				}
				return '';
			} );
			return out.trim() || fallback;
		}

		function move( i, dir ) {
			var j = i + dir;
			if ( j < 0 || j >= items.length ) {
				return;
			}
			var l = items.slice();
			var tmp = l[ i ];
			l[ i ] = l[ j ];
			l[ j ] = tmp;
			update( l );
		}

		return el(
			Field,
			{
				className: 'shelfgrid-bc-repeater',
				label: props.label,
				help: control.description,
				aside: el( 'span', { className: 'shelfgrid-bc-count' }, items.length )
			},
			items.map( function ( it, i ) {
				var isOpen = open === it._id;
				var dragClass = '';
				if ( drag ) {
					dragClass = drag.from === i ? ' is-dragging' : '';
					if ( drag.over === i && drag.from !== i ) {
						dragClass += drag.after ? ' is-drop-after' : ' is-drop-before';
					}
				}
				return el(
					'div',
					{
						key: it._id || i,
						className: 'shelfgrid-bc-repeater-item' + ( isOpen ? ' is-open' : '' ) + dragClass,
						onDragOver: function ( e ) {
							if ( ! drag ) {
								return;
							}
							e.preventDefault();
							e.dataTransfer.dropEffect = 'move';
							var r = e.currentTarget.getBoundingClientRect();
							var after = e.clientY > r.top + r.height / 2;
							if ( drag.over !== i || drag.after !== after ) {
								setDrag( assign( drag, { over: i, after: after } ) );
							}
						},
						onDrop: function ( e ) {
							if ( drag ) {
								e.preventDefault();
								dropDragged();
							}
						}
					},
					el(
						'div',
						{ className: 'shelfgrid-bc-repeater-head' },
						el(
							'span',
							{
								className: 'shelfgrid-bc-repeater-grip',
								draggable: true,
								title: __( 'Drag to reorder' ),
								onDragStart: function ( e ) {
									e.dataTransfer.effectAllowed = 'move';
									try {
										e.dataTransfer.setData( 'text/plain', String( i ) );
										e.dataTransfer.setDragImage( e.currentTarget.closest( '.shelfgrid-bc-repeater-item' ), 16, 18 );
									} catch ( err ) {} // eslint-disable-line no-empty
									setDrag( { from: i, over: null, after: false } );
								},
								onDragEnd: function () {
									setDrag( null );
								}
							},
							Icon( 'grip', 14 )
						),
						el(
							'button',
							{
								type: 'button',
								className: 'shelfgrid-bc-repeater-title',
								'aria-expanded': isOpen,
								onClick: function () {
									setOpen( isOpen ? null : it._id );
								}
							},
							el( 'span', { className: 'shelfgrid-bc-repeater-index' }, i + 1 ),
							el( 'span', { className: 'shelfgrid-bc-repeater-name' }, titleOf( it, i ) ),
							Icon( isOpen ? 'chevron-up' : 'chevron-down', 14 )
						),
						el(
							'span',
							{ className: 'shelfgrid-bc-repeater-actions' },
							el( IconButton, { icon: 'chevron-up', size: 13, label: __( 'Move up' ), disabled: i === 0, onClick: function () { move( i, -1 ); } } ),
							el( IconButton, { icon: 'chevron-down', size: 13, label: __( 'Move down' ), disabled: i === items.length - 1, onClick: function () { move( i, 1 ); } } ),
							el( IconButton, {
								icon: 'copy',
								size: 13,
								label: __( 'Duplicate' ),
								onClick: function () {
									var l = items.slice();
									l.splice( i + 1, 0, assign( it, { _id: genId() } ) );
									update( l );
								}
							} ),
							el( IconButton, {
								icon: 'trash',
								size: 13,
								isDestructive: true,
								label: __( 'Remove' ),
								onClick: function () {
									update( items.filter( function ( _, j ) { return j !== i; } ) );
								}
							} )
						)
					),
					isOpen
						? el(
								'div',
								{ className: 'shelfgrid-bc-repeater-body' },
								( control.fields || [] ).map( function ( f ) {
									return el( ControlField, {
										key: f.name,
										control: f,
										controls: fieldMap,
										values: it,
										device: 'Desktop',
										setDevice: function () {},
										setValues: function ( patch ) {
											var l = items.slice();
											l[ i ] = assign( it, patch );
											update( l );
										}
									} );
								} )
						  )
						: null
				);
			} ),
			el(
				'button',
				{
					type: 'button',
					className: 'shelfgrid-bc-repeater-add',
					onClick: function () {
						var it = newItem();
						update( items.concat( [ it ] ) );
						setOpen( it._id );
					}
				},
				Icon( 'plus', 14 ),
				el( 'span', null, __( 'Add Item' ) )
			)
		);
	}

	/* --- REMOTE_SELECT: options from /shelfgrid-bc/v1/options/{endpoint} ------- */

	var optionCache = {};

	function fetchOptions( endpoint, params ) {
		var qs = Object.keys( params )
			.filter( function ( k ) { return params[ k ] !== undefined && params[ k ] !== null && params[ k ] !== ''; } )
			.map( function ( k ) { return k + '=' + encodeURIComponent( params[ k ] ); } )
			.join( '&' );
		var path = '/shelfgrid-bc/v1/options/' + endpoint + ( qs ? '?' + qs : '' );
		if ( ! optionCache[ path ] ) {
			optionCache[ path ] = wp.apiFetch( { path: path } )
				.then( function ( r ) { return ( r && r.options ) || []; } )
				.catch( function () { return []; } );
		}
		return optionCache[ path ];
	}

	// Conditional population: `depends` maps a query param to another
	// control; when that control changes the list is refetched and the
	// selection cleared (stale term ids from another taxonomy would be wrong).
	function RemoteSelect( props ) {
		var control = props.control;
		var multiple = !! control.multiple;
		var searchable = !! control.searchable;
		var selected = multiple
			? ( Array.isArray( props.value ) ? props.value.map( String ) : [] )
			: ( props.value ? [ String( props.value ) ] : [] );

		var params = {};
		Object.keys( control.depends || {} ).forEach( function ( param ) {
			var v = props.values[ control.depends[ param ] ];
			params[ param ] = Array.isArray( v ) ? v.join( ',' ) : isNil( v ) ? '' : String( v );
		} );
		var paramsKey = JSON.stringify( params );

		var optionsState = useState( [] );
		var loadingState = useState( false );
		var inputState = useState( '' );
		var searchState = useState( '' );
		var openState = useState( false );
		var labelsState = useState( {} );
		var prevKey = useRef( null );
		var options = optionsState[ 0 ];
		var labels = labelsState[ 0 ];

		useEffect( function () {
			if ( prevKey.current !== null && prevKey.current !== paramsKey ) {
				props.onChange( multiple ? [] : '' );
			}
			prevKey.current = paramsKey;
		}, [ paramsKey ] );

		// Debounce typing into the search request.
		useEffect( function () {
			var t = setTimeout( function () { searchState[ 1 ]( inputState[ 0 ] ); }, 250 );
			return function () { clearTimeout( t ); };
		}, [ inputState[ 0 ] ] );

		useEffect( function () {
			var alive = true;
			loadingState[ 1 ]( true );
			fetchOptions( control.endpoint, assign( params, searchable ? { search: searchState[ 0 ] } : {} ) ).then( function ( list ) {
				if ( ! alive ) { return; }
				optionsState[ 1 ]( list );
				loadingState[ 1 ]( false );
			} );
			return function () { alive = false; };
		}, [ paramsKey, searchable ? searchState[ 0 ] : '' ] );

		// Labels for saved values that are not in the current page of options.
		useEffect( function () {
			var missing = selected.filter( function ( v ) {
				return ! labels[ v ] && ! options.some( function ( o ) { return String( o.value ) === v; } );
			} );
			if ( ! missing.length ) { return; }
			fetchOptions( control.endpoint, assign( params, { include: missing.join( ',' ) } ) ).then( function ( list ) {
				var next = assign( labels, {} );
				list.forEach( function ( o ) { next[ String( o.value ) ] = o.label; } );
				missing.forEach( function ( v ) { if ( ! next[ v ] ) { next[ v ] = '#' + v; } } );
				labelsState[ 1 ]( next );
			} );
		}, [ selected.join( ',' ), options ] );

		function labelOf( v ) {
			var o = options.filter( function ( x ) { return String( x.value ) === v; } )[ 0 ];
			return o ? o.label : labels[ v ] || '…';
		}

		function toggle( v ) {
			v = String( v );
			if ( multiple ) {
				props.onChange( selected.indexOf( v ) === -1 ? selected.concat( [ v ] ) : selected.filter( function ( x ) { return x !== v; } ) );
			} else {
				props.onChange( v );
				openState[ 1 ]( false );
				inputState[ 1 ]( '' );
			}
		}

		// Small fixed lists (post types, taxonomies) are a plain select.
		if ( ! multiple && ! searchable ) {
			return el(
				Field,
				{ label: props.label, help: control.description, className: 'shelfgrid-bc-remote-simple' },
				el(
					C.SelectControl,
					assign( sizeProps, {
						value: selected[ 0 ] || '',
						options: [ { value: '', label: loadingState[ 0 ] ? __( 'Loading…' ) : __( '— Select —' ) } ].concat( options ),
						onChange: function ( v ) { props.onChange( v ); }
					} )
				)
			);
		}

		var visible = options.filter( function ( o ) {
			return searchable || ! inputState[ 0 ] || o.label.toLowerCase().indexOf( inputState[ 0 ].toLowerCase() ) !== -1;
		} );

		return el(
			Field,
			{ label: props.label, help: control.description, className: 'shelfgrid-bc-remote', aside: loadingState[ 0 ] ? el( C.Spinner, { style: { margin: 0, width: 14, height: 14 } } ) : el( 'span', { className: 'shelfgrid-bc-count' }, selected.length ) },
			el(
				'div',
				{ className: 'shelfgrid-bc-remote-box' + ( openState[ 0 ] ? ' is-open' : '' ) },
				selected.map( function ( v ) {
					return el(
						'span',
						{ className: 'shelfgrid-bc-chip', key: v },
						el( 'span', { className: 'shelfgrid-bc-chip-label' }, labelOf( v ) ),
						el( 'button', { type: 'button', className: 'shelfgrid-bc-chip-x', 'aria-label': __( 'Remove' ), onClick: function () { toggle( v ); } }, Icon( 'close', 11 ) )
					);
				} ),
				el(
					'span',
					{ className: 'shelfgrid-bc-remote-input-wrap' },
					el( 'input', {
						type: 'text',
						className: 'shelfgrid-bc-remote-input',
						value: inputState[ 0 ],
						placeholder: control.placeholder || __( 'Search…' ),
						onChange: function ( e ) { inputState[ 1 ]( e.target.value ); openState[ 1 ]( true ); },
						onFocus: function () { openState[ 1 ]( true ); },
						onBlur: function () { setTimeout( function () { openState[ 1 ]( false ); }, 150 ); }
					} )
				),
				openState[ 0 ]
					? el(
							'div',
							{ className: 'shelfgrid-bc-remote-list', onMouseDown: function ( e ) { e.preventDefault(); } },
							visible.length
								? visible.map( function ( o ) {
										var v = String( o.value );
										var active = selected.indexOf( v ) !== -1;
										return el(
											'button',
											{ type: 'button', key: v, className: 'shelfgrid-bc-global-item' + ( active ? ' is-active' : '' ), onClick: function () { toggle( v ); } },
											el( 'span', { className: 'shelfgrid-bc-global-title' }, o.label ),
											o.sub ? el( 'span', { className: 'shelfgrid-bc-global-sub' }, o.sub ) : null,
											active ? Icon( 'check', 14 ) : null
										);
								  } )
								: el( 'p', { className: 'shelfgrid-bc-empty' }, loadingState[ 0 ] ? __( 'Loading…' ) : __( 'Nothing found.' ) )
					  )
					: null
			)
		);
	}

	function SwitcherControl( props ) {
		var on = props.control.return_value || 'yes';
		var checked = props.value === on;
		return el(
			'div',
			{ className: 'shelfgrid-bc-control shelfgrid-bc-switcher' },
			// Only the switch is a <label>: the device picker inside props.label
			// must not toggle the checkbox when it is clicked.
			el(
				'div',
				{ className: 'shelfgrid-bc-switch-row' },
				el( 'span', { className: 'shelfgrid-bc-control-label' }, props.label ),
				el(
					'label',
					{ className: 'shelfgrid-bc-switch' + ( checked ? ' is-on' : '' ) },
					el( 'input', {
						type: 'checkbox',
						checked: checked,
						onChange: function ( e ) {
							props.onChange( e.target.checked ? on : '' );
						}
					} ),
					el( 'span', { className: 'shelfgrid-bc-switch-knob' } )
				)
			),
			props.help ? el( 'p', { className: 'shelfgrid-bc-help' }, props.help ) : null
		);
	}

	/* ------------------------------------------------------------------ */
	/* One control -> one component, by type                               */
	/* ------------------------------------------------------------------ */

	function ControlField( props ) {
		var control = props.control;
		var values = props.values;
		var type = control.type;

		if ( ! isVisible( control, values ) ) {
			return null;
		}
		if ( type === 'hidden' ) {
			return null;
		}
		if ( type === 'heading' ) {
			return el( 'div', { className: 'shelfgrid-bc-field shelfgrid-bc-heading' }, control.label );
		}
		if ( type === 'divider' ) {
			return el( 'hr', { className: 'shelfgrid-bc-field shelfgrid-bc-divider' } );
		}
		if ( type === 'raw_html' ) {
			return el( RawHTML, { className: 'shelfgrid-bc-field shelfgrid-bc-raw' }, control.raw || '' );
		}
		if ( type === 'alert' ) {
			return el( AlertControl, { control: control } );
		}

		var suffix = control.responsive ? deviceSuffix( props.device ) : '';
		var key = control.name + suffix;
		var value = values[ key ];
		// Tablet/Mobile fall back to the next larger device until set (Elementor-style).
		var inherited = null;
		if ( suffix ) {
			( suffix === '_mobile' ? [ '_tablet', '' ] : [ '' ] ).some( function ( s ) {
				var v = values[ control.name + s ];
				if ( hasResponsiveValue( v ) ) {
					inherited = v;
					return true;
				}
				return false;
			} );
		}
		var onChange = function ( v ) {
			props.setValues( withKey( key, v ) );
		};
		// Changed from the default: dot on the label + hover reset (not for repeaters, where a
		// stray click would wipe every row).
		var controlsMap = props.controls || null;
		var def = defaultFor( controlsMap, control, key );
		var modified = ! sameValue( value, def );
		var onReset = modified && type !== 'repeater'
			? function () { onChange( isNil( def ) ? '' : def ); }
			: null;
		// Devices holding a value of their own (dot in the device switch).
		var marks = control.responsive
			? DEVICES.filter( function ( d ) {
					var k = control.name + deviceSuffix( d.type );
					return ! sameValue( values[ k ], defaultFor( controlsMap, control, k ) );
			  } ).map( function ( d ) { return d.type; } )
			: [];
		var inputNode = null;
		var addon = 'url' === type ? null : controlAddon( control, value, onChange, function () { return inputNode; } );
		var label = el( Label, { control: control, device: props.device, setDevice: props.setDevice, addon: addon, modified: modified, onReset: onReset, marks: marks } );
		var help = control.description;
		var node;

		switch ( type ) {
			case 'text':
				node = el(
					Field,
					{ label: label, help: help },
					el( 'input', { type: 'text', className: 'shelfgrid-bc-input', ref: function ( n ) { inputNode = n; }, value: isNil( value ) ? '' : value, placeholder: control.placeholder, onChange: function ( e ) { onChange( e.target.value ); } } )
				);
				break;
			case 'textarea':
			case 'code':
				node = el(
					Field,
					{ label: label, help: help },
					el( 'textarea', {
						className: 'shelfgrid-bc-input shelfgrid-bc-textarea' + ( type === 'code' ? ' shelfgrid-bc-code' : '' ),
						ref: function ( n ) { inputNode = n; },
						rows: control.rows || ( type === 'code' ? 8 : 4 ),
						value: isNil( value ) ? '' : value,
						placeholder: control.placeholder,
						spellCheck: type !== 'code',
						onChange: function ( e ) { onChange( e.target.value ); }
					} )
				);
				break;
			case 'number':
				// 'inline' => true puts a compact input on the label row (right-aligned).
				var numberInput = el(
					NumberControl,
					assign( sizeProps, {
						className: control.inline === true ? 'shelfgrid-bc-number-inline' : undefined,
						value: isNil( value ) ? '' : value,
						min: isNil( control.min ) ? undefined : control.min,
						max: isNil( control.max ) ? undefined : control.max,
						step: control.step || 1,
						onChange: function ( v ) {
							onChange( v === undefined || v === '' ? '' : Number( v ) );
						}
					} )
				);
				node = control.inline === true
					? el( Field, { className: 'shelfgrid-bc-number is-inline', label: label, help: help, aside: numberInput } )
					: el( Field, { label: label, help: help }, numberInput );
				break;
			case 'select':
				// 'inline' => true puts a compact select on the label row (right-aligned).
				node = control.inline === true
					? el( Field, { className: 'shelfgrid-bc-select is-inline', label: label, help: help, aside: el( SelectField, { control: control, value: value, onChange: onChange } ) } )
					: el( Field, { label: label, help: help }, el( SelectField, { control: control, value: value, onChange: onChange } ) );
				break;
			case 'gaps':
				node = el( DimensionsControl, { control: control, label: label, value: value, inherited: inherited, onChange: onChange, sides: [ 'column', 'row' ] } );
				break;
			case 'visual_choice':
				node = el( VisualChoiceControl, { control: control, label: label, value: isNil( value ) ? '' : value, onChange: onChange } );
				break;
			case 'font':
				// Global (a kit typography preset's family, saved as "global:{id}") or Custom (searchable
				// picker over the whole Google Fonts catalogue).
				node = control.group && control.group.type === 'typography'
					? el( Field, { label: label, help: help, className: 'shelfgrid-bc-font' }, el( C.ComboboxControl, assign( assign( {}, sizeProps ), { value: isNil( value ) ? '' : value, options: FONT_OPTIONS, allowReset: true, onChange: function ( v ) { onChange( v || '' ); } } ) ) )
					: el( FontControl, { label: label, help: help, value: isNil( value ) ? '' : value, onChange: onChange, sizeProps: sizeProps } );
				break;
			case 'global_typography':
				node = el( GlobalTypographyControl, { control: control, label: label, value: value, onChange: onChange } );
				break;
			case 'remote_select':
				node = el( RemoteSelect, { control: control, label: label, value: value, values: values, onChange: onChange } );
				break;
			case 'select2':
				node = el(
					Field,
					{ label: label, help: help },
					el(
						C.SelectControl,
						assign( sizeProps, {
							multiple: true,
							value: Array.isArray( value ) ? value : [],
							options: control.options || [],
							onChange: function ( v ) {
								onChange( Array.isArray( v ) ? v : [ v ] );
							}
						} )
					)
				);
				break;
			case 'switcher':
			case 'popover_toggle':
				node = el( SwitcherControl, { control: control, label: label, help: help, value: value, onChange: onChange } );
				break;
			case 'color':
				node = el( ColorControl, { label: label, help: help, value: value, onChange: onChange } );
				break;
			case 'slider':
				node = el( SliderControl, { control: control, label: label, value: value, inherited: inherited, onChange: onChange } );
				break;
			case 'dimensions':
				node = el( DimensionsControl, { control: control, label: label, value: value, inherited: inherited, onChange: onChange } );
				break;
			case 'choose':
				node = el( ChooseControl, { control: control, label: label, value: isNil( value ) ? '' : value, onChange: onChange } );
				break;
			case 'url':
				node = el( UrlControl, { control: control, label: label, value: value, onChange: onChange } );
				break;
			case 'media':
				node = el( MediaControl, { control: control, label: label, value: value, onChange: onChange } );
				break;
			case 'gallery':
				node = el( GalleryControl, { control: control, label: label, value: value, onChange: onChange } );
				break;
			case 'icons':
				node = el( IconsControl, { control: control, label: label, value: value, onChange: onChange } );
				break;
			case 'box_shadow':
			case 'text_shadow':
				node = el( ShadowControl, { control: control, label: label, value: value, onChange: onChange } );
				break;
			case 'repeater':
				node = el( RepeaterControl, { control: control, label: label, value: value, onChange: onChange } );
				break;
			default:
				node = el( C.Notice, { status: 'warning', isDismissible: false }, 'Unknown control type: ' + type );
		}

		var cls = 'shelfgrid-bc-field shelfgrid-bc-field--' + type + ( control.separator ? ' has-separator-' + control.separator : '' ) + ( modified ? ' is-modified' : '' );
		return el( 'div', { className: cls }, node );
	}

	/* ------------------------------------------------------------------ */
	/* Sections, tabs, groups                                              */
	/* ------------------------------------------------------------------ */

	var GROUP_ICONS = { typography: 'text', border: 'layout', box_shadow: 'eye', text_shadow: 'eye', background: 'paint', query: 'database', filter_query: 'database', image: 'image' };

	function GroupControl( props ) {
		var openState = useState( false );
		var open = openState[ 0 ];
		var ctx = props.ctx;
		var visible = props.members.some( function ( c ) {
			return isVisible( c, ctx.attributes );
		} );
		if ( ! visible ) {
			return null;
		}
		var fields = function () {
			return props.members.map( function ( c ) {
				return el( ControlField, {
					key: c.name,
					control: c,
					controls: ctx.schema.controls,
					values: ctx.attributes,
					setValues: ctx.setAttributes,
					device: ctx.device,
					setDevice: ctx.setDevice
				} );
			} );
		};
		// 'plain' (flex/grid groups) and 'toggle' (its popover body is a separate item): fields only.
		if ( props.group.display === 'plain' || props.group.display === 'toggle' ) {
			return el( Fragment, null, fields() );
		}
		var globalTypo = props.members.filter( function ( c ) { return c.type === 'global_typography'; } )[ 0 ];
		if ( props.group.type === 'typography' && globalTypo && props.group.display === 'popover' ) {
			return el( TypographyRow, { group: props.group, members: props.members, globalControl: globalTypo, ctx: ctx } );
		}
		if ( props.group.display === 'modal' || props.group.display === 'flyout' ) {
			return el( ModalGroup, { group: props.group, members: props.members, ctx: ctx, fields: fields } );
		}
		// display: 'inline' — fields directly in the panel, no pencil.
		if ( props.group.popover === false ) {
			return el(
				'div',
				{ className: 'shelfgrid-bc-field shelfgrid-bc-group shelfgrid-bc-group--inline' },
				el( 'div', { className: 'shelfgrid-bc-group-inline-head' }, el( 'span', { className: 'shelfgrid-bc-group-icon' }, Icon( GROUP_ICONS[ props.group.type ] || 'sliders', 15 ) ), el( 'span', { className: 'shelfgrid-bc-group-label' }, props.group.label ) ),
				el( 'div', { className: 'shelfgrid-bc-group-inline-body' }, fields() )
			);
		}
		// Floating panel beside the sidebar, like the global colour/typography pickers.
		return el( C.Dropdown, {
			className: 'shelfgrid-bc-field shelfgrid-bc-group' + ( open ? ' is-open' : '' ),
			contentClassName: 'shelfgrid-bc-group-popover',
			popoverProps: { placement: 'left-start', offset: 12 },
			onToggle: openState[ 1 ],
			renderToggle: function ( t ) {
				return el(
					'button',
					{
						type: 'button',
						className: 'shelfgrid-bc-group-head',
						'aria-expanded': t.isOpen,
						onClick: t.onToggle
					},
					el( 'span', { className: 'shelfgrid-bc-group-icon' }, Icon( GROUP_ICONS[ props.group.type ] || 'sliders', 15 ) ),
					el( 'span', { className: 'shelfgrid-bc-group-label' }, props.group.label ),
					el( 'span', { className: 'shelfgrid-bc-group-pencil' }, Icon( t.isOpen ? 'close' : 'pencil', 14 ) )
				);
			},
			renderContent: function () {
				return el(
					'div',
					{ className: 'shelfgrid-bc-group-body' },
					el( 'div', { className: 'shelfgrid-bc-group-popover-title' }, props.group.label ),
					fields()
				);
			}
		} );
	}

	/* --- Modal groups (Query) ----------------------------------------- */

	function optionLabel( control, value ) {
		var o = ( control.options || [] ).filter( function ( x ) { return String( x.value ) === String( value ); } )[ 0 ];
		return o ? o.label : value;
	}

	// Chips shown on the trigger card: only values that differ from the
	// field defaults, plus the always-useful source / type / count.
	function groupSummary( members, values ) {
		var byId = {};
		members.forEach( function ( c ) { byId[ c.name.replace( c.group.name + '_', '' ) ] = c; } );
		var chips = [];
		function val( key ) { var c = byId[ key ]; return c ? values[ c.name ] : undefined; }
		function isDefault( key ) { var c = byId[ key ]; return ! c || JSON.stringify( values[ c.name ] ) === JSON.stringify( c.default ); }
		function count( key ) { var v = val( key ); return Array.isArray( v ) ? v.length : 0; }

		// Product query (ShelfGrid): Theme Builder switch on → the page's own products.
		if ( byId.theme_builder && val( 'theme_builder' ) === 'yes' ) {
			chips.push( { text: __( 'Theme Builder' ), strong: true } );
			if ( byId.tb_source ) { chips.push( { text: optionLabel( byId.tb_source, val( 'tb_source' ) ).replace( / (.*)$/, '' ) } ); }
			return chips;
		}
		if ( byId.source ) {
			chips.push( { text: optionLabel( byId.source, val( 'source' ) ), strong: true } );
			if ( byId.categories && val( 'source' ) === 'categories' ) { chips.push( { text: count( 'categories' ) + ' ' + ( count( 'categories' ) === 1 ? __( 'category' ) : __( 'categories' ) ) } ); }
			if ( byId.products && val( 'source' ) === 'manual' ) { chips.push( { text: count( 'products' ) + ' ' + __( 'picked' ) } ); }
			if ( byId.hide_out_of_stock && val( 'hide_out_of_stock' ) === 'yes' ) { chips.push( { text: __( 'in stock' ) } ); }
			if ( val( 'post_type' ) ) { chips.push( { text: val( 'post_type' ) } ); }
			if ( val( 'source' ) === 'taxonomy' ) { chips.push( { text: count( 'terms' ) + ' ' + ( count( 'terms' ) === 1 ? __( 'term' ) : __( 'terms' ) ) + ( val( 'taxonomy' ) ? ' · ' + val( 'taxonomy' ) : '' ) } ); }
			if ( val( 'source' ) === 'manual' ) { chips.push( { text: count( 'posts' ) + ' ' + __( 'picked' ) } ); }
			if ( count( 'authors' ) ) { chips.push( { text: count( 'authors' ) + ' ' + __( 'authors' ) } ); }
			if ( count( 'exclude' ) ) { chips.push( { text: '−' + count( 'exclude' ) } ); }
			if ( val( 'date_range' ) ) { chips.push( { text: optionLabel( byId.date_range, val( 'date_range' ) ) } ); }
			if ( byId.per_page ) { chips.push( { text: val( 'per_page' ) + ' ' + __( 'per page' ) } ); }
			if ( ! isDefault( 'orderby' ) || ! isDefault( 'order' ) ) { chips.push( { text: optionLabel( byId.orderby, val( 'orderby' ) ) + ' ' + ( val( 'order' ) === 'ASC' ? '↑' : '↓' ) } ); }
			if ( Number( val( 'offset' ) ) > 0 ) { chips.push( { text: __( 'offset' ) + ' ' + val( 'offset' ) } ); }
			return chips;
		}
		// Generic groups: number of non-default fields.
		var changed = members.filter( function ( c ) { return JSON.stringify( values[ c.name ] ) !== JSON.stringify( c.default ); } ).length;
		return [ { text: changed ? changed + ' ' + __( 'set' ) : __( 'defaults' ) } ];
	}

	function ModalGroup( props ) {
		var openState = useState( false );
		var ctx = props.ctx;
		var group = props.group;
		var chips = groupSummary( props.members, ctx.attributes );

		// Members grouped by their 'modal_section' hint, order preserved.
		var sections = [];
		props.members.forEach( function ( c ) {
			var name = c.modal_section || '';
			var s = sections.filter( function ( x ) { return x.name === name; } )[ 0 ];
			if ( ! s ) { s = { name: name, members: [] }; sections.push( s ); }
			s.members.push( c );
		} );

		function reset() {
			var patch = {};
			props.members.forEach( function ( c ) { patch[ c.name ] = c.default; } );
			ctx.setAttributes( patch );
		}

		function renderMember( c ) {
			return el(
				'div',
				{ key: c.name, className: 'shelfgrid-bc-modal-cell' + ( c.width === 'full' ? ' is-full' : '' ) },
				el( ControlField, { control: c, controls: ctx.schema.controls, values: ctx.attributes, setValues: ctx.setAttributes, device: ctx.device, setDevice: ctx.setDevice } )
			);
		}

		var isFlyout = group.display === 'flyout';
		function trigger( onClick, isOpen ) {
			return el(
				'button',
				{ type: 'button', className: 'shelfgrid-bc-modal-trigger' + ( isOpen ? ' is-open' : '' ), 'aria-expanded': !! isOpen, onClick: onClick },
				el( 'span', { className: 'shelfgrid-bc-modal-trigger-icon' }, Icon( GROUP_ICONS[ group.type ] || 'sliders', 18 ) ),
				el(
					'span',
					{ className: 'shelfgrid-bc-modal-trigger-body' },
					el( 'span', { className: 'shelfgrid-bc-modal-trigger-title' }, group.label, el( 'span', { className: 'shelfgrid-bc-modal-trigger-edit' }, Icon( isOpen ? 'close' : 'pencil', 12 ), isOpen ? __( 'Close' ) : __( 'Edit' ) ) ),
					el( 'span', { className: 'shelfgrid-bc-modal-trigger-chips' }, chips.map( function ( chip, i ) {
						return el( 'span', { key: i, className: 'shelfgrid-bc-summary-chip' + ( chip.strong ? ' is-strong' : '' ) }, chip.text );
					} ) )
				)
			);
		}
		function body( close ) {
			return [
				group.description ? el( 'p', { key: 'desc', className: 'shelfgrid-bc-modal-desc' }, group.description ) : null,
				el(
					'div',
					{ key: 'sections', className: 'shelfgrid-bc-modal-sections' },
					sections.map( function ( s, i ) {
						var visible = s.members.filter( function ( c ) { return isVisible( c, ctx.attributes ); } );
						if ( ! visible.length ) { return null; }
						return el(
							'section',
							{ key: s.name || i, className: 'shelfgrid-bc-modal-section' },
							s.name ? el( 'h3', { className: 'shelfgrid-bc-modal-section-title' }, el( 'span', { className: 'shelfgrid-bc-modal-section-num' }, i + 1 ), s.name ) : null,
							el( 'div', { className: 'shelfgrid-bc-modal-grid' }, visible.map( renderMember ) )
						);
					} )
				),
				el(
					'div',
					{ key: 'footer', className: 'shelfgrid-bc-modal-footer' },
					el( 'span', { className: 'shelfgrid-bc-modal-hint' }, Icon( 'eye', 14 ), __( 'Changes apply to the preview immediately.' ) ),
					el( 'span', { className: 'shelfgrid-bc-modal-actions' },
						el( C.Button, { variant: 'tertiary', isDestructive: true, onClick: reset }, __( 'Reset' ) ),
						el( C.Button, { variant: 'primary', onClick: close }, __( 'Done' ) )
					)
				)
			];
		}

		// Flyout: a panel docked to the left of the inspector (like the group popovers), not a dialog.
		if ( isFlyout ) {
			return el( C.Dropdown, {
				className: 'shelfgrid-bc-field shelfgrid-bc-group shelfgrid-bc-group--modal shelfgrid-bc-group--flyout',
				contentClassName: 'shelfgrid-bc-flyout',
				popoverProps: { placement: 'left-start', offset: 20, shift: true },
				renderToggle: function ( t ) {
					return trigger( t.onToggle, t.isOpen );
				},
				renderContent: function ( t ) {
					return el(
						'div',
						{ className: 'shelfgrid-bc-flyout-body' },
						el(
							'div',
							{ className: 'shelfgrid-bc-flyout-head' },
							el( 'span', { className: 'shelfgrid-bc-modal-icon' }, Icon( GROUP_ICONS[ group.type ] || 'sliders', 16 ) ),
							el( 'span', { className: 'shelfgrid-bc-flyout-title' }, group.label ),
							el( C.Button, { className: 'shelfgrid-bc-flyout-close', icon: Icon( 'close', 16 ), label: __( 'Close' ), size: 'small', onClick: t.onClose } )
						),
						body( t.onClose )
					);
				}
			} );
		}

		return el(
			'div',
			{ className: 'shelfgrid-bc-field shelfgrid-bc-group shelfgrid-bc-group--modal' },
			el(
				'button',
				{ type: 'button', className: 'shelfgrid-bc-modal-trigger', onClick: function () { openState[ 1 ]( true ); } },
				el( 'span', { className: 'shelfgrid-bc-modal-trigger-icon' }, Icon( GROUP_ICONS[ group.type ] || 'sliders', 18 ) ),
				el(
					'span',
					{ className: 'shelfgrid-bc-modal-trigger-body' },
					el( 'span', { className: 'shelfgrid-bc-modal-trigger-title' }, group.label, el( 'span', { className: 'shelfgrid-bc-modal-trigger-edit' }, Icon( 'pencil', 12 ), __( 'Edit' ) ) ),
					el( 'span', { className: 'shelfgrid-bc-modal-trigger-chips' }, chips.map( function ( chip, i ) {
						return el( 'span', { key: i, className: 'shelfgrid-bc-summary-chip' + ( chip.strong ? ' is-strong' : '' ) }, chip.text );
					} ) )
				)
			),
			openState[ 0 ]
				? el(
						C.Modal,
						{
							className: 'shelfgrid-bc-modal',
							overlayClassName: 'shelfgrid-bc-modal-overlay',
							title: group.label,
							icon: el( 'span', { className: 'shelfgrid-bc-modal-icon' }, Icon( GROUP_ICONS[ group.type ] || 'sliders', 18 ) ),
							size: 'large',
							shouldCloseOnClickOutside: true,
							onRequestClose: function () { openState[ 1 ]( false ); }
						},
						group.description ? el( 'p', { className: 'shelfgrid-bc-modal-desc' }, group.description ) : null,
						el(
							'div',
							{ className: 'shelfgrid-bc-modal-sections' },
							sections.map( function ( s, i ) {
								var visible = s.members.filter( function ( c ) { return isVisible( c, ctx.attributes ); } );
								if ( ! visible.length ) { return null; }
								return el(
									'section',
									{ key: s.name || i, className: 'shelfgrid-bc-modal-section' },
									s.name ? el( 'h3', { className: 'shelfgrid-bc-modal-section-title' }, el( 'span', { className: 'shelfgrid-bc-modal-section-num' }, i + 1 ), s.name ) : null,
									el( 'div', { className: 'shelfgrid-bc-modal-grid' }, visible.map( renderMember ) )
								);
							} )
						),
						el(
							'div',
							{ className: 'shelfgrid-bc-modal-footer' },
							el( 'span', { className: 'shelfgrid-bc-modal-hint' }, Icon( 'eye', 14 ), __( 'Changes apply to the preview immediately.' ) ),
							el( 'span', { className: 'shelfgrid-bc-modal-actions' },
								el( C.Button, { variant: 'tertiary', isDestructive: true, onClick: reset }, __( 'Reset' ) ),
								el( C.Button, { variant: 'primary', onClick: function () { openState[ 1 ]( false ); } }, __( 'Done' ) )
							)
						)
				  )
				: null
		);
	}

	// A POPOVER_TOGGLE control followed by the controls it reveals.
	function PopoverItem( props ) {
		var ctx = props.ctx;
		var toggle = ctx.schema.controls[ props.item.toggle ];
		if ( ! toggle || ! isVisible( toggle, ctx.attributes ) ) {
			return null;
		}
		var on = ctx.attributes[ toggle.name ] === ( isNil( toggle.return_value ) ? 'yes' : toggle.return_value );
		return el(
			'div',
			{ className: 'shelfgrid-bc-popover' + ( on ? ' is-on' : '' ) },
			el( ControlField, { control: toggle, controls: ctx.schema.controls, values: ctx.attributes, setValues: ctx.setAttributes, device: ctx.device, setDevice: ctx.setDevice } ),
			on ? el( 'div', { className: 'shelfgrid-bc-popover-body' }, renderItems( props.item.items, ctx ) ) : null
		);
	}

	function ControlTabs( props ) {
		var ctx = props.ctx;
		return el(
			C.TabPanel,
			{
				className: 'shelfgrid-bc-tabs',
				tabs: props.tabs.map( function ( t ) {
					return { name: t.id, title: t.label };
				} )
			},
			function ( tab ) {
				var t = props.tabs.filter( function ( x ) {
					return x.id === tab.name;
				} )[ 0 ];
				return el( 'div', { className: 'shelfgrid-bc-tab-body' }, renderItems( t ? t.items : [], ctx ) );
			}
		);
	}

	// Consecutive controls from one add_group_control() call collapse into a
	// single row with a pencil, like Elementor's typography/border/shadow groups.
	function renderItems( items, ctx ) {
		var out = [];
		var i = 0;
		var controls = ctx.schema.controls;

		while ( i < items.length ) {
			var item = items[ i ];

			if ( item.type === 'tabs' ) {
				out.push( el( ControlTabs, { key: item.id, tabs: item.tabs, ctx: ctx } ) );
				i++;
				continue;
			}
			if ( item.type === 'popover' ) {
				out.push( el( PopoverItem, { key: 'pop-' + item.toggle, item: item, ctx: ctx } ) );
				i++;
				continue;
			}
			// A POPOVER_TOGGLE is drawn by the popover item that follows it.
			if ( item.type === 'control' && items[ i + 1 ] && items[ i + 1 ].type === 'popover' && items[ i + 1 ].toggle === item.id ) {
				i++;
				continue;
			}

			var control = controls[ item.id ];
			if ( ! control ) {
				i++;
				continue;
			}

			if ( control.group ) {
				var name = control.group.name;
				var members = [];
				while ( i < items.length && items[ i ].type === 'control' && controls[ items[ i ].id ] && controls[ items[ i ].id ].group && controls[ items[ i ].id ].group.name === name ) {
					members.push( controls[ items[ i ].id ] );
					i++;
				}
				out.push( el( GroupControl, { key: name, group: control.group, members: members, ctx: ctx } ) );
				continue;
			}

			// Control types added by modules (e.g. nested_repeater) draw themselves.
			var Custom = customControl( control.type );
			if ( Custom ) {
				out.push( el( Custom, { key: item.id, control: control, ctx: ctx } ) );
				i++;
				continue;
			}

			out.push(
				el( ControlField, {
					key: item.id,
					control: control,
					controls: controls,
					values: ctx.attributes,
					setValues: ctx.setAttributes,
					device: ctx.device,
					setDevice: ctx.setDevice
				} )
			);
			i++;
		}
		return out;
	}

	/**
	 * Component for a control type a module registers:
	 *   wp.hooks.addFilter( 'shelfgridbc.controlComponent', 'my/ns', function ( C, type ) { return type === 'my_type' ? MyControl : C; } );
	 * It receives { control, ctx } (ctx = schema, attributes, setAttributes, device, setDevice, clientId).
	 */
	function customControl( type ) {
		return wp.hooks ? wp.hooks.applyFilters( 'shelfgridbc.controlComponent', null, type ) : null;
	}

	// One section's body: its controls, then a "Reset N changes" row when anything differs
	// from the defaults.
	function SectionBody( props ) {
		var ctx = props.ctx;
		var changed = props.changed || [];
		function reset() {
			var patch = {};
			changed.forEach( function ( k ) {
				var c = ctx.schema.controls[ k ];
				patch[ k ] = c && ! isNil( c.default ) ? c.default : '';
			} );
			ctx.setAttributes( patch );
		}
		return el(
			Fragment,
			null,
			renderItems( props.items, ctx ),
			changed.length
				? el(
						'button',
						{ type: 'button', className: 'shelfgrid-bc-section-reset', onClick: reset },
						Icon( 'reset', 12 ),
						wp.i18n.sprintf( wp.i18n._n( 'Reset %d change', 'Reset %d changes', changed.length ), changed.length )
				  )
				: null
		);
	}

	function SectionTitle( props ) {
		return el(
			'span',
			{ className: 'shelfgrid-bc-section-title' },
			props.label,
			props.count
				? el( 'span', { className: 'shelfgrid-bc-section-badge', title: wp.i18n.sprintf( wp.i18n._n( '%d setting changed', '%d settings changed', props.count ), props.count ) }, props.count )
				: null
		);
	}

	// Search results: every matching section of every tab, open, with a "Tab › Section" crumb.
	function SearchResults( props ) {
		var ctx = props.ctx;
		var schema = ctx.schema;
		var q = props.query;
		var hits = [];
		schema.sections.forEach( function ( s ) {
			if ( ! isVisible( s, ctx.attributes ) ) {
				return;
			}
			var items = textMatch( s, q ) ? s.items : filterItems( s.items, schema.controls, q );
			if ( items.length ) {
				hits.push( { section: s, items: items } );
			}
		} );
		if ( ! hits.length ) {
			return el(
				'div',
				{ className: 'shelfgrid-bc-search-empty' },
				Icon( 'search', 20 ),
				el( 'p', null, wp.i18n.sprintf( __( 'No settings match “%s”.' ), props.raw ) )
			);
		}
		return el(
			'div',
			{ className: 'shelfgrid-bc-search-results' },
			hits.map( function ( h ) {
				var s = h.section;
				return el(
					'div',
					{ key: s.id, className: 'shelfgrid-bc-search-section' },
					el(
						'div',
						{ className: 'shelfgrid-bc-search-crumb' },
						el( 'span', { className: 'shelfgrid-bc-search-crumb-tab' }, Icon( TAB_ICONS[ s.tab ] || 'sliders', 12 ), schema.tabs[ s.tab ] || s.tab ),
						el( 'span', { className: 'shelfgrid-bc-search-crumb-sep' }, '›' ),
						el( 'span', { className: 'shelfgrid-bc-search-crumb-section' }, s.label )
					),
					el( 'div', { className: 'shelfgrid-bc-search-body' }, renderItems( h.items, ctx ) )
				);
			} )
		);
	}

	function Inspector( props ) {
		var ctx = props.ctx;
		var schema = ctx.schema;
		var ui = uiFor( schema.name );
		var searchState = useState( '' );
		var rerender = useState( 0 );
		var raw = searchState[ 0 ];
		var q = raw.trim().toLowerCase();

		// Modified keys per section → badges on sections and a dot on tabs.
		var changedBySection = {};
		schema.sections.forEach( function ( s ) {
			changedBySection[ s.id ] = modifiedKeys( s.items, schema.controls, ctx.attributes );
		} );
		function tabChanged( t ) {
			return schema.sections.some( function ( s ) {
				return s.tab === t && changedBySection[ s.id ].length && isVisible( s, ctx.attributes );
			} );
		}

		var tabs = Object.keys( schema.tabs )
			.filter( function ( t ) {
				return schema.sections.some( function ( s ) {
					return s.tab === t;
				} );
			} )
			.map( function ( t ) {
				// Icon inside the title (TabPanel's own `icon` prop hides the text).
				return {
					name: t,
					title: el(
						'span',
						{ className: 'shelfgrid-bc-tab-title' + ( tabChanged( t ) ? ' is-modified' : '' ) },
						Icon( TAB_ICONS[ t ] || 'sliders', 16 ),
						el( 'span', null, schema.tabs[ t ] )
					)
				};
			} );
		var initialTab = tabs.some( function ( t ) { return t.name === ui.tab; } ) ? ui.tab : undefined;

		var search = el(
			'div',
			{ className: 'shelfgrid-bc-search' + ( q ? ' is-active' : '' ) },
			Icon( 'search', 14 ),
			el( 'input', {
				type: 'search',
				className: 'shelfgrid-bc-search-input',
				placeholder: __( 'Search settings…' ),
				'aria-label': __( 'Search settings' ),
				value: raw,
				onChange: function ( e ) { searchState[ 1 ]( e.target.value ); },
				onKeyDown: function ( e ) {
					if ( e.key === 'Escape' && raw ) {
						e.stopPropagation();
						searchState[ 1 ]( '' );
					}
				}
			} ),
			raw
				? el( 'button', { type: 'button', className: 'shelfgrid-bc-search-clear', 'aria-label': __( 'Clear search' ), onClick: function () { searchState[ 1 ]( '' ); } }, Icon( 'close', 12 ) )
				: null
		);

		if ( q ) {
			return el( 'div', { className: 'shelfgrid-bc-inspector is-searching' }, search, el( SearchResults, { ctx: ctx, query: q, raw: raw.trim() } ) );
		}

		return el(
			'div',
			{ className: 'shelfgrid-bc-inspector' },
			search,
			el(
				C.TabPanel,
				{
					className: 'shelfgrid-bc-panel-tabs',
					tabs: tabs,
					initialTabName: initialTab,
					onSelect: function ( name ) {
						ui.tab = name;
						saveUi();
					}
				},
				function ( tab ) {
					var sections = schema.sections.filter( function ( s ) {
						return s.tab === tab.name && isVisible( s, ctx.attributes );
					} );
					// Accordion: exactly one section open per tab. Opening one closes the others and the
					// open one doesn't collapse. Falls back to the first visible section when the remembered
					// one is hidden by a condition.
					ui.active = ui.active || {};
					var active = ui.active[ tab.name ];
					if ( ! sections.some( function ( s ) { return s.id === active; } ) ) {
						active = sections.length ? sections[ 0 ].id : '';
					}
					return el(
						Fragment,
						null,
						sections.map( function ( s ) {
							var changed = changedBySection[ s.id ];
							return el(
								C.PanelBody,
								{
									key: s.id,
									title: el( SectionTitle, { label: s.label, count: changed.length } ),
									opened: s.id === active,
									onToggle: function () {
										if ( s.id === active ) {
											return;
										}
										ui.active[ tab.name ] = s.id;
										saveUi();
										rerender[ 1 ]( function ( n ) { return n + 1; } );
									},
									className: 'shelfgrid-bc-section' + ( changed.length ? ' is-modified' : '' )
								},
								el( SectionBody, { items: s.items, changed: changed, ctx: ctx } )
							);
						} )
					);
				}
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Block registration                                                  */
	/* ------------------------------------------------------------------ */

	/* ------------------------------------------------------------------ */
	/* Inner-block blocks (container canvas)                               */
	/* ------------------------------------------------------------------ */

	// CSS, wrapper classes and decorative markup come from the server
	// (/shelfgrid-bc/v1/preview), so CSS_Generator stays the single source of CSS.
	var previewCache = {};

	function usePreview( schema, attributes, isChild ) {
		var key = JSON.stringify( [ schema.name, attributes, isChild ] );
		var state = useState( previewCache[ key ] || null );
		var last = useRef( state[ 0 ] );
		useEffect( function () {
			if ( ! attributes._id ) {
				return undefined;
			}
			if ( previewCache[ key ] ) {
				last.current = previewCache[ key ];
				state[ 1 ]( previewCache[ key ] );
				return undefined;
			}
			var alive = true;
			var timer = setTimeout( function () {
				apiFetch( { path: '/shelfgrid-bc/v1/preview', method: 'POST', data: { block: schema.name, attributes: attributes, is_child: isChild } } )
					.then( function ( res ) {
						previewCache[ key ] = res;
						if ( alive ) {
							last.current = res;
							state[ 1 ]( res );
						}
					} )
					.catch( function () {} );
			}, 150 );
			return function () {
				alive = false;
				clearTimeout( timer );
			};
		}, [ key ] );
		// Keep showing the previous result while the next one loads.
		return state[ 0 ] || last.current;
	}

	var shapeCache = {};

	function ShapeDivider( props ) {
		var cfg = props.editor || {};
		var info = ( cfg.shapes || {} )[ props.shape ];
		var negative = !! props.negative && !! ( info && info.has_negative );
		var file = props.shape + ( negative ? '-negative' : '' ) + '.svg';
		var svgState = useState( shapeCache[ file ] || '' );

		useEffect( function () {
			var alive = true;
			if ( shapeCache[ file ] ) {
				svgState[ 1 ]( shapeCache[ file ] );
				return undefined;
			}
			window.fetch( cfg.shapes_url + file )
				.then( function ( r ) { return r.ok ? r.text() : ''; } )
				.then( function ( text ) {
					shapeCache[ file ] = text;
					if ( alive ) {
						svgState[ 1 ]( text );
					}
				} )
				.catch( function () {} );
			return function () { alive = false; };
		}, [ file ] );

		if ( ! info ) {
			return null;
		}
		return el( 'div', {
			className: 'shelfgrid-shape shelfgrid-shape-' + props.side,
			'aria-hidden': 'true',
			'data-negative': negative ? 'true' : 'false',
			dangerouslySetInnerHTML: { __html: svgState[ 0 ] }
		} );
	}

	// Draws a preset (tree of widths) as nested boxes.
	function PresetIcon( node ) {
		var isRow = node.direction !== 'column';
		return el(
			'span',
			{ className: 'shelfgrid-bc-preset-box' + ( isRow ? ' is-row' : ' is-column' ) },
			( node.children || [] ).map( function ( child, i ) {
				var width = typeof child === 'number' ? child : child.width || 100;
				var style = isRow ? { flexBasis: width + '%' } : { flexBasis: 'auto', flexGrow: 1 };
				if ( typeof child === 'number' ) {
					return el( 'span', { key: i, className: 'shelfgrid-bc-preset-cell', style: style } );
				}
				return el( 'span', { key: i, className: 'shelfgrid-bc-preset-cell is-nested', style: style }, PresetIcon( child ) );
			} )
		);
	}

	function StructurePicker( props ) {
		var presets = ( props.schema.editor && props.schema.editor.presets ) || [];
		return el(
			'div',
			{ className: 'shelfgrid-bc-structure' },
			el( 'p', { className: 'shelfgrid-bc-structure-title' }, __( 'Select your structure' ) ),
			el(
				'div',
				{ className: 'shelfgrid-bc-presets' },
				presets.map( function ( p ) {
					return el(
						'button',
						{ type: 'button', key: p.key, className: 'shelfgrid-bc-preset', title: p.title, onClick: function () { props.onPick( p ); } },
						PresetIcon( p )
					);
				} )
			)
		);
	}

	function childFromNode( name, node, childDefaults ) {
		if ( typeof node === 'number' ) {
			return createBlock( name, assign( childDefaults, { width: { size: node, unit: '%' } } ) );
		}
		return createBlock(
			name,
			assign( childDefaults, { width: { size: node.width || 100, unit: '%' }, flex_direction: node.direction || 'column' } ),
			( node.children || [] ).map( function ( c ) { return childFromNode( name, c, childDefaults ); } )
		);
	}

	function ContainerEdit( props ) {
		var schema = props.schema;
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var clientId = props.clientId;
		var controls = schema.controls;
		var editorCfg = schema.editor || {};
		var childDefaults = editorCfg.child_defaults || {};

		var sel = useSelect( function ( select ) {
			var s = select( 'core/block-editor' );
			return {
				isChild: s.getBlockParentsByBlockName( clientId, schema.name ).length > 0,
				count: s.getBlockCount( clientId )
			};
		}, [ clientId, schema.name ] );
		var isChild = sel.isChild;
		var hasChildren = sel.count > 0;
		var beDispatch = useDispatch( 'core/block-editor' );
		var insertBlocks = beDispatch.insertBlocks;
		var markNotPersistent = beDispatch.__unstableMarkNextChangeAsNotPersistent;

		// Unique 7-char id per instance -> {{WRAPPER}} = .shelfgrid-econ.shelfgrid-econ-{id}.
		// Duplicated blocks arrive with the same id and get a fresh one. A brand
		// new container inside another one starts full width (Elementor does the same).
		useEffect( function () {
			var id = attributes._id;
			var patch = null;
			if ( ! id || ( usedIds[ id ] && usedIds[ id ] !== clientId ) ) {
				patch = { _id: genId() };
				if ( ! id && isChild ) {
					Object.keys( childDefaults ).forEach( function ( k ) {
						if ( attributes[ k ] === ( controls[ k ] ? controls[ k ].default : undefined ) ) {
							patch[ k ] = childDefaults[ k ];
						}
					} );
				}
				if ( markNotPersistent ) {
					markNotPersistent();
				}
				setAttributes( patch );
				id = patch._id;
			}
			usedIds[ id ] = clientId;
			return function () {
				if ( usedIds[ id ] === clientId ) {
					delete usedIds[ id ];
				}
			};
		}, [ attributes._id, clientId ] );

		var dev = useDevice();
		var preview = usePreview( schema, attributes, isChild );
		var id = attributes._id || '';

		var isBoxed = attributes.content_width === 'boxed';
		var isGrid = attributes.container_type === 'grid';
		var direction = attributes.flex_direction || 'column';

		var classes = preview && preview.classes ? preview.classes.slice() : [ 'shelfgrid-econ', isChild ? 'shelfgrid-econ--child' : 'shelfgrid-econ--parent', schema.wrapper_prefix + id ];
		if ( ! hasChildren ) {
			classes.push( 'is-empty' );
		}
		if ( isGrid && attributes.grid_outline === 'yes' ) {
			classes.push( 'has-grid-outline' );
		}

		var blockProps = useBlockProps( { className: classes.join( ' ' ) } );
		var hostProps = isBoxed ? { className: 'shelfgrid-econ-inner' } : blockProps;
		var innerBlocksProps = useInnerBlocksProps( hostProps, {
			orientation: schema.inner_orientation || ( isGrid ? undefined : ( direction.indexOf( 'row' ) === 0 ? 'horizontal' : 'vertical' ) ),
			allowedBlocks: schema.allowed_blocks || undefined,
			template: schema.inner_template || undefined,
			templateLock: schema.inner_template_lock || false,
			renderAppender: false
		} );

		function applyPreset( preset ) {
			setAttributes( { container_type: 'flex', flex_direction: preset.direction === 'column' ? 'column' : 'row' } );
			insertBlocks( ( preset.children || [] ).map( function ( c ) { return childFromNode( schema.name, c, childDefaults ); } ), undefined, clientId );
		}

		// __is_child is read-only: control conditions use it to keep top-level-only
		// settings (Horizontal Scroll) off nested containers. Never saved.
		var ctx = { schema: schema, attributes: Object.assign( {}, attributes, { __is_child: isChild ? 'yes' : '' } ), setAttributes: setAttributes, device: dev[ 0 ], setDevice: dev[ 1 ] };

		var styleEl = preview && preview.css ? el( 'style', { key: 'css' }, preview.css ) : null;
		var before = preview && preview.decorations && preview.decorations.before;
		// display: contents keeps the video positioned against the container.
		var videoEl = before ? el( 'div', { key: 'video', className: 'shelfgrid-bc-deco', dangerouslySetInnerHTML: { __html: before } } ) : null;
		var shapes = [ 'top', 'bottom' ].map( function ( side ) {
			var shape = attributes[ 'shape_divider_' + side ];
			return shape ? el( ShapeDivider, { key: side, side: side, shape: shape, editor: editorCfg, negative: attributes[ 'shape_divider_' + side + '_negative' ] === 'yes' } ) : null;
		} );
		// Nested and full-width containers get a plain block appender: blocks go straight in.
		// Only an empty boxed top-level container offers the structure picker (it creates
		// nested child containers); the toolbar's "Add a structure" still works everywhere.
		var placeholder = hasChildren
			? null
			: isChild || ! isBoxed
				? el( InnerBlocks.ButtonBlockAppender, { key: 'appender', rootClientId: clientId } )
				: el( StructurePicker, { key: 'picker', schema: schema, onPick: applyPreset } );

		var toolbar = el(
			BlockControls,
			{ group: 'block' },
			el(
				C.ToolbarGroup,
				null,
				el( C.ToolbarButton, {
					icon: Icon( isBoxed ? 'boxed' : 'full', 20 ),
					label: isBoxed ? __( 'Boxed — click for full width' ) : __( 'Full width — click for boxed' ),
					onClick: function () { setAttributes( { content_width: isBoxed ? 'full' : 'boxed' } ); }
				} ),
				! isGrid
					? el( C.ToolbarButton, {
							icon: Icon( direction.indexOf( 'row' ) === 0 ? 'arrow-right' : 'arrow-down', 20 ),
							label: direction.indexOf( 'row' ) === 0 ? __( 'Row — click for column' ) : __( 'Column — click for row' ),
							onClick: function () { setAttributes( { flex_direction: direction.indexOf( 'row' ) === 0 ? 'column' : 'row' } ); }
					  } )
					: null,
				el( C.Dropdown, {
					popoverProps: { placement: 'bottom-start' },
					renderToggle: function ( t ) {
						return el( C.ToolbarButton, { icon: Icon( 'columns', 20 ), label: __( 'Add a structure' ), onClick: t.onToggle, isPressed: t.isOpen } );
					},
					renderContent: function ( t ) {
						return el( StructurePicker, { schema: schema, onPick: function ( p ) { applyPreset( p ); t.onClose(); } } );
					}
				} )
			)
		);

		var inspector = el( InspectorControls, null, el( Inspector, { ctx: ctx } ) );

		if ( isBoxed ) {
			return el(
				Fragment,
				null,
				toolbar,
				inspector,
				el( 'div', blockProps, styleEl, videoEl, el( 'div', innerBlocksProps, shapes, innerBlocksProps.children, placeholder ) )
			);
		}
		return el(
			Fragment,
			null,
			toolbar,
			inspector,
			el( 'div', innerBlocksProps, styleEl, videoEl, shapes, innerBlocksProps.children, placeholder )
		);
	}

	function containerTransforms( name ) {
		return {
			from: [
				{
					type: 'block',
					blocks: [ 'core/group' ],
					transform: function ( attrs, innerBlocks ) {
						return createBlock( name, {}, innerBlocks );
					}
				},
				{
					type: 'block',
					blocks: [ 'core/columns' ],
					transform: function ( attrs, innerBlocks ) {
						var children = ( innerBlocks || [] ).map( function ( col ) {
							var w = parseFloat( col.attributes && col.attributes.width );
							return createBlock( name, { content_width: 'full', width: { size: isNaN( w ) ? '' : w, unit: '%' } }, col.innerBlocks || [] );
						} );
						return createBlock( name, { flex_direction: 'row' }, children );
					}
				}
			],
			to: [
				{
					type: 'block',
					blocks: [ 'core/group' ],
					transform: function ( attrs, innerBlocks ) {
						return createBlock( 'core/group', {}, innerBlocks );
					}
				}
			]
		};
	}

	// Unique 7-char id per instance -> {{WRAPPER}} = .shelfgrid-block-{id}.
	// Duplicated blocks arrive with the same id and get a fresh one.
	function useInstanceId( attributes, setAttributes, clientId ) {
		useEffect( function () {
			var id = attributes._id;
			if ( ! id || ( usedIds[ id ] && usedIds[ id ] !== clientId ) ) {
				id = genId();
				setAttributes( { _id: id } );
			}
			usedIds[ id ] = clientId;
			return function () {
				if ( usedIds[ id ] === clientId ) {
					delete usedIds[ id ];
				}
			};
		}, [ attributes._id, clientId ] );
	}

	function createEdit( schema ) {
		return function Edit( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var clientId = props.clientId;

			useInstanceId( attributes, setAttributes, clientId );

			var dev = useDevice();
			var ctx = { schema: schema, attributes: attributes, setAttributes: setAttributes, device: dev[ 0 ], setDevice: dev[ 1 ] };
			var blockProps = useBlockProps( { className: 'shelfgrid-bc-editor-wrap' } );

			return el(
				Fragment,
				null,
				el( InspectorControls, null, el( Inspector, { ctx: ctx } ) ),
				el(
					'div',
					blockProps,
					attributes._id
						? el( ServerSideRender, { block: schema.name, attributes: attributes, httpMethod: 'POST', urlQueryArgs: ssrQueryArgs( schema.name ) } )
						: el( C.Spinner )
				)
			);
		};
	}

	/**
	 * Building blocks for modules (modules/<name>/assets/editor.js). Read them at
	 * render time: module scripts load before this file so their wp.hooks
	 * filters are in place when the blocks below are registered.
	 */
	window.shelfgridBCEditor = {
		data: data,
		el: el,
		assign: assign,
		Icon: Icon,
		IconButton: IconButton,
		Field: Field,
		ControlField: ControlField,
		Inspector: Inspector,
		usePreview: usePreview,
		useDevice: useDevice,
		useInstanceId: useInstanceId,
		isNil: isNil,
		sameValue: sameValue,
		modifiedKeys: modifiedKeys,
		filterItems: filterItems
	};

	// Controls host editors draw outside the block inspector (e.g. the email template's
	// settings): window.shelfgridBC.controls.Slider / .Dimensions take { label, control, value,
	// onChange } and look exactly like the inspector's SLIDER and DIMENSIONS controls.
	data.controls = { Slider: SliderControl, Dimensions: DimensionsControl };

	Object.keys( data.blocks ).forEach( function ( name ) {
		var schema = data.blocks[ name ];
		var settings = {
			edit: schema.inner_blocks
				? function ( props ) {
						return el( ContainerEdit, assign( props, { schema: schema } ) );
				  }
				: createEdit( schema ),
			save: function () {
				return schema.inner_blocks ? el( InnerBlocks.Content ) : null;
			}
		};
		// An SVG string from get_icon() becomes the inserter icon; a dashicon
		// slug is left to the server registration.
		if ( typeof schema.icon === 'string' && schema.icon.trim().indexOf( '<svg' ) === 0 ) {
			settings.icon = { src: iconFrom( schema.icon, 24 ) };
		}
		if ( schema.inner_blocks ) {
			settings.transforms = containerTransforms( name );
			settings.__experimentalLabel = function ( attrs, opts ) {
				var ctxName = opts && opts.context;
				if ( ( ctxName === 'list-view' || ctxName === 'breadcrumb' ) && attrs.metadata && attrs.metadata.name ) {
					return attrs.metadata.name;
				}
				if ( ctxName === 'list-view' ) {
					var bits = [ schema.title.replace( / \(ShelfGrid\)$/, '' ) ];
					if ( attrs.container_type === 'grid' ) {
						bits.push( __( 'grid' ) );
					} else if ( attrs.flex_direction ) {
						bits.push( attrs.flex_direction );
					}
					bits.push( attrs.content_width === 'full' ? __( 'full' ) : __( 'boxed' ) );
					return bits.join( ' · ' );
				}
				return schema.title;
			};
		}
		/**
		 * Lets a module replace a block's editor settings (edit, save, labels …):
		 *   wp.hooks.addFilter( 'shelfgridbc.blockSettings', 'my/ns', function ( settings, schema, name ) { … } );
		 */
		if ( wp.hooks ) {
			settings = wp.hooks.applyFilters( 'shelfgridbc.blockSettings', settings, schema, name );
		}
		registerBlockType( name, settings );

		// Same block, preset attributes (e.g. Container -> "Inner Container" = full width).
		( ( schema.editor && schema.editor.variations ) || [] ).forEach( function ( v ) {
			wp.blocks.registerBlockVariation( name, {
				name: v.name,
				title: v.title,
				description: v.description || '',
				icon: v.icon ? Icon( v.icon, 24 ) : undefined,
				keywords: v.keywords || [],
				attributes: v.attributes || {},
				scope: [ 'inserter' ]
			} );
		} );
	} );

	/* ------------------------------------------------------------------ */
	/* Page-bottom "Select your structure" (Elementor's add-section area)  */
	/* ------------------------------------------------------------------ */

	var rootName = Object.keys( data.blocks ).filter( function ( n ) {
		return data.blocks[ n ].inner_blocks && data.blocks[ n ].editor && data.blocks[ n ].editor.presets;
	} )[ 0 ];

	function findCanvasRoot() {
		var frame = document.querySelector( 'iframe[name="editor-canvas"]' );
		var doc = frame ? frame.contentDocument : document;
		return doc && doc.querySelector( '.is-root-container' );
	}

	function RootStructurePicker() {
		var state = useState( null );
		var host = state[ 0 ];
		var setHost = state[ 1 ];
		var insertBlocks = useDispatch( 'core/block-editor' ).insertBlocks;

		// The canvas iframe is re-created on device/template switches, so keep
		// re-attaching a host node right after the root block list.
		useEffect( function () {
			var node = null;
			function sync() {
				var root = findCanvasRoot();
				if ( ! root ) {
					return;
				}
				if ( ! node || node.ownerDocument !== root.ownerDocument ) {
					node = root.ownerDocument.createElement( 'div' );
					node.className = 'shelfgrid-bc-root-picker';
					setHost( node );
				}
				if ( root.nextSibling !== node ) {
					root.parentNode.insertBefore( node, root.nextSibling );
				}
			}
			sync();
			var timer = window.setInterval( sync, 800 );
			return function () {
				window.clearInterval( timer );
				if ( node && node.parentNode ) {
					node.parentNode.removeChild( node );
				}
			};
		}, [] );

		if ( ! host ) {
			return null;
		}
		var schema = data.blocks[ rootName ];
		var childDefaults = ( schema.editor && schema.editor.child_defaults ) || {};
		function onPick( preset ) {
			var children = ( preset.children || [] ).map( function ( c ) { return childFromNode( rootName, c, childDefaults ); } );
			insertBlocks( createBlock( rootName, { container_type: 'flex', flex_direction: preset.direction === 'column' ? 'column' : 'row' }, children ) );
		}
		return wp.element.createPortal( el( StructurePicker, { schema: schema, onPick: onPick } ), host );
	}

	if ( rootName && wp.plugins && wp.element.createPortal ) {
		// Don't register the root structure picker for email blocks (shelfgridemc namespace).
		var isEmailBlock = 0 === rootName.indexOf( 'shelfgridemc/' );
		if ( ! isEmailBlock ) {
			wp.plugins.registerPlugin( 'shelfgrid-bc-root-structure', { render: RootStructurePicker } );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Copy style / Paste style (Elementor-like)                           */
	/* ------------------------------------------------------------------ */
	// Core's "Copy styles / Paste styles" only moves attributes of core style
	// supports (style, textColor, fontSize…). Every ShelfGrid setting is its own
	// attribute, so core pastes nothing. These menu items copy the values of all
	// Layout / Style / Advanced controls (content and the instance _id excluded)
	// to other blocks of the same type. They share the right-click menu's
	// clipboard (modules/editor-overlay: the serialized block in localStorage),
	// so Copy in either menu feeds Paste style in either.

	var STYLE_KEY = 'shelfgridbc:clipboard';
	var STYLE_TABS = [ 'layout', 'style', 'advanced' ];
	var STYLE_SKIP = [ '_id', '_css_id', '_container' ];

	function styleKeys( name ) {
		var controls = ( data.blocks[ name ] && data.blocks[ name ].controls ) || {};
		return Object.keys( controls ).filter( function ( k ) {
			var c = controls[ k ];
			return STYLE_TABS.indexOf( c.tab ) !== -1 && STYLE_SKIP.indexOf( k ) === -1 && c.type !== 'hidden';
		} );
	}

	/** The copied block as { name, attrs }, or null (nothing copied, or several blocks). */
	function readStyleClipboard() {
		try {
			var raw = JSON.parse( window.localStorage.getItem( STYLE_KEY ) || 'null' );
			var html = raw && raw.html ? String( raw.html ) : '';
			var start = html.indexOf( '<!-- wp:' );
			var parsed = -1 === start ? [] : wp.blocks.parse( html.slice( start ) ).filter( function ( b ) { return b && b.name && 'core/freeform' !== b.name; } );
			return 1 === parsed.length ? { name: parsed[ 0 ].name, attrs: parsed[ 0 ].attributes } : null;
		} catch ( e ) {
			return null;
		}
	}

	function StyleClipboardMenu() {
		var BlockSettingsMenuControls = be.BlockSettingsMenuControls;
		var notices = useDispatch( 'core/notices' );
		var updateBlockAttributes = useDispatch( 'core/block-editor' ).updateBlockAttributes;
		var getBlock = useSelect( function ( select ) { return select( 'core/block-editor' ).getBlock; }, [] );

		return el( BlockSettingsMenuControls, null, function ( menu ) {
			var ids = menu.selectedClientIds || [];
			var blocks = ids.map( getBlock ).filter( Boolean );
			if ( ! blocks.length || ! blocks.every( function ( b ) { return data.blocks[ b.name ]; } ) ) {
				return null;
			}
			var clip = readStyleClipboard();
			var canPaste = !! clip && blocks.every( function ( b ) { return b.name === clip.name; } );

			function notify( msg ) {
				if ( notices && notices.createNotice ) {
					notices.createNotice( 'snackbar', msg, { type: 'snackbar', isDismissible: true } );
				}
			}

			function copy() {
				try {
					// Same format as the right-click menu's Copy (the whole block, serialized).
					window.localStorage.setItem( STYLE_KEY, JSON.stringify( { html: wp.blocks.serialize( [ blocks[ 0 ] ] ), time: Date.now() } ) );
					notify( __( 'Style copied.' ) );
				} catch ( e ) {
					notify( __( 'Could not copy the style (browser storage is blocked).' ) );
				}
				menu.onClose();
			}

			function paste() {
				var controls = data.blocks[ clip.name ].controls;
				var patch = {};
				// Every style key gets the copied value, or the control default when the
				// source never set it, so the target ends up styled exactly like the source.
				styleKeys( clip.name ).forEach( function ( k ) {
					patch[ k ] = undefined !== clip.attrs[ k ] ? clip.attrs[ k ] : controls[ k ].default;
				} );
				updateBlockAttributes( blocks.map( function ( b ) { return b.clientId; } ), patch );
				notify( blocks.length > 1 ? __( 'Style pasted to the selected blocks.' ) : __( 'Style pasted.' ) );
				menu.onClose();
			}

			return el(
				wp.element.Fragment,
				null,
				blocks.length === 1 ? el( C.MenuItem, { onClick: copy }, __( 'Copy style' ) ) : null,
				el( C.MenuItem, {
					onClick: paste,
					disabled: ! canPaste,
					info: clip && ! canPaste ? __( 'Copied style is from another block type' ) : undefined
				}, __( 'Paste style' ) )
			);
		} );
	}

	if ( wp.plugins && be.BlockSettingsMenuControls ) {
		wp.plugins.registerPlugin( 'shelfgrid-bc-style-clipboard', { render: StyleClipboardMenu } );
	}
} )( window.wp );
