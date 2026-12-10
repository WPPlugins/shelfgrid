/**
 * Global Kit admin page (ShelfGrid → Global Kit). Plain ES5 on wp.element,
 * no build step. Talks to /shelfgrid-bc/v1/kit.
 */
/* global wp, window, document */
( function ( wp ) {
	'use strict';

	var data = window.shelfgridBCKit;
	if ( ! data || ! wp || ! wp.element ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useMemo = wp.element.useMemo;
	var C = wp.components;
	var apiFetch = wp.apiFetch;
	var __ = wp.i18n.__;
	var NumberControl = C.__experimentalNumberControl || C.NumberControl;
	var sizeProps = { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true };

	var FONTS = data.fonts || [];
	var FONT_INDEX = {};
	FONTS.forEach( function ( f ) {
		FONT_INDEX[ f.value ] = f;
	} );
	var loadedFonts = {};

	/* ------------------------------------------------------------------ */
	/* Helpers                                                             */
	/* ------------------------------------------------------------------ */

	function deepCopy( o ) {
		return JSON.parse( JSON.stringify( o ) );
	}

	function genId( prefix ) {
		return prefix + Math.random().toString( 16 ).slice( 2, 8 );
	}

	function slug( s ) {
		return String( s || '' ).toLowerCase().replace( /[^a-z0-9]+/g, '-' ).replace( /^-+|-+$/g, '' );
	}

	function num( n ) {
		return String( Math.round( n * 10000 ) / 10000 );
	}

	function rem( px ) {
		return num( px / 16 ) + 'rem';
	}

	// Mirrors Kit::clamp() in PHP.
	function clampCss( min, max, settings ) {
		var vwMin = Number( settings.vw_min ) || 375;
		var vwMax = Number( settings.vw_max ) || 1440;
		if ( min === '' && max === '' ) {
			return '';
		}
		min = min === '' ? Number( max ) : Number( min );
		max = max === '' ? Number( min ) : Number( max );
		if ( max <= min || vwMax <= vwMin ) {
			return rem( min );
		}
		var slope = ( max - min ) / ( vwMax - vwMin );
		var intercept = min - slope * vwMin;
		return 'clamp(' + rem( min ) + ', calc(' + rem( intercept ) + ' + ' + num( slope * 100 ) + 'vw), ' + rem( max ) + ')';
	}

	function cssFamily( family ) {
		if ( ! family ) {
			return '';
		}
		return ( /[^a-zA-Z0-9-]/.test( family ) ? '"' + family + '"' : family ) + ', sans-serif';
	}

	function fontUrl( family ) {
		var f = FONT_INDEX[ family ];
		if ( ! f || ! f.g ) {
			return '';
		}
		var spec = 'family=' + family.replace( / /g, '+' );
		if ( f.r ) {
			spec += ':wght@' + f.r;
		} else if ( f.w && f.w.length ) {
			spec += ':wght@' + f.w.join( ';' );
		}
		return 'https://fonts.googleapis.com/css2?' + spec + '&display=swap';
	}

	// Load a Google font into the admin page for live previews.
	function ensureFont( family ) {
		var url = fontUrl( family );
		if ( ! url || loadedFonts[ family ] ) {
			return;
		}
		loadedFonts[ family ] = true;
		var link = document.createElement( 'link' );
		link.rel = 'stylesheet';
		link.href = url;
		document.head.appendChild( link );
	}

	function weightsFor( family ) {
		var f = FONT_INDEX[ family ];
		var list = [];
		if ( f && f.r ) {
			var range = f.r.split( '..' ).map( Number );
			for ( var w = Math.ceil( range[ 0 ] / 100 ) * 100; w <= range[ 1 ]; w += 100 ) {
				list.push( w );
			}
		} else if ( f && f.w && f.w.length ) {
			list = f.w.slice();
		} else {
			list = [ 100, 200, 300, 400, 500, 600, 700, 800, 900 ];
		}
		var names = { 100: 'Thin', 200: 'Extra Light', 300: 'Light', 400: 'Normal', 500: 'Medium', 600: 'Semi Bold', 700: 'Bold', 800: 'Extra Bold', 900: 'Black' };
		return list.map( function ( w ) {
			return { value: String( w ), label: w + ( names[ w ] ? ' (' + names[ w ] + ')' : '' ) };
		} );
	}

	// Mirrors Kit::line_height(): px with a small-viewport value is fluid, like font size.
	function lineHeightCss( t, settings ) {
		var lh = t.line_height || {};
		if ( lh.size === '' || lh.size === undefined ) {
			return 'normal';
		}
		if ( lh.unit === 'px' && t.line_height_min !== '' && t.line_height_min !== undefined ) {
			return clampCss( t.line_height_min, lh.size, settings );
		}
		return lh.size + ( lh.unit || '' );
	}

	function typoStyle( t, settings, big ) {
		var style = {
			fontFamily: cssFamily( t.font_family ) || 'inherit',
			fontWeight: t.font_weight || 'normal',
			textTransform: t.text_transform || 'none',
			fontStyle: t.font_style || 'normal',
			textDecoration: t.text_decoration || 'none',
			lineHeight: lineHeightCss( t, settings ),
			letterSpacing: t.letter_spacing && t.letter_spacing.size !== '' ? t.letter_spacing.size + ( t.letter_spacing.unit || 'px' ) : 'normal'
		};
		if ( big ) {
			style.fontSize = clampCss( t.size_min, t.size_max, settings ) || 'inherit';
		}
		return style;
	}

	var Icon = function ( name, size ) {
		var paths = {
			trash: 'M3 6h18 M8 6V4h8v2 M19 6l-1 14H6L5 6 M10 11v6 M14 11v6',
			plus: 'M12 5v14 M5 12h14',
			'chevron-down': 'M6 9l6 6 6-6',
			'chevron-up': 'M18 15l-6-6-6 6',
			palette: 'M12 3a9 9 0 0 0 0 18c1 0 1.5-.6 1.5-1.4 0-.5-.2-.8-.5-1.1-.3-.3-.5-.7-.5-1.1 0-.8.6-1.4 1.5-1.4H16a5 5 0 0 0 5-5c0-4.4-4-8-9-8z M7.5 12a1 1 0 1 0 0-2 1 1 0 0 0 0 2z M10.5 8a1 1 0 1 0 0-2 1 1 0 0 0 0 2z M14.5 8a1 1 0 1 0 0-2 1 1 0 0 0 0 2z',
			text: 'M4 6V4h16v2 M12 4v16 M8 20h8',
			sliders: 'M4 6h10 M18 6h2 M4 12h2 M10 12h10 M4 18h14 M14 4v4 M6 10v4 M18 16v4',
			block: 'M4 7l8-4 8 4-8 4-8-4z M4 7v10l8 4 8-4V7 M12 11v10'
		};
		return el( 'svg', { width: size || 18, height: size || 18, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 1.75, strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': 'true' }, el( 'path', { d: paths[ name ] || '' } ) );
	};

	/* ------------------------------------------------------------------ */
	/* Colours                                                             */
	/* ------------------------------------------------------------------ */

	function ColorRow( props ) {
		var c = props.color;
		return el(
			'div',
			{ className: 'shelfgrid-kit-color' },
			el( C.Dropdown, {
				contentClassName: 'shelfgrid-kit-color-popover',
				popoverProps: { placement: 'bottom-start' },
				renderToggle: function ( t ) {
					return el( 'button', { type: 'button', className: 'shelfgrid-kit-swatch', onClick: t.onToggle, 'aria-label': __( 'Pick colour' ) }, el( 'span', { style: { background: c.color } } ) );
				},
				renderContent: function () {
					return el( C.ColorPicker, {
						color: c.color,
						enableAlpha: true,
						onChange: function ( v ) {
							props.onChange( { color: v } );
						}
					} );
				}
			} ),
			el(
				'div',
				{ className: 'shelfgrid-kit-color-fields' },
				el( 'input', {
					type: 'text',
					className: 'shelfgrid-kit-title',
					value: c.title,
					placeholder: __( 'Colour name' ),
					onChange: function ( e ) {
						props.onChange( { title: e.target.value } );
					}
				} ),
				el( 'span', { className: 'shelfgrid-kit-hex' }, c.color || '—' ),
				el( 'span', { className: 'shelfgrid-kit-var' }, 'var(--' + ( props.prefix || 'shelfgrid-color' ) + '-' + c.id + ')' )
			),
			el( C.Button, { className: 'shelfgrid-kit-del', label: __( 'Remove' ), showTooltip: true, isDestructive: true, onClick: props.onRemove }, Icon( 'trash', 16 ) )
		);
	}

	function ColorsTab( props ) {
		var colors = props.kit.colors;
		return el(
			'div',
			{ className: 'shelfgrid-kit-panel' },
			el( 'h2', null, __( 'Global Colors' ) ),
			el( 'p', { className: 'desc' }, __( 'Available in every Color control under the globe icon. Each one is a CSS variable you can also use in your theme.' ) ),
			el(
				'div',
				{ className: 'shelfgrid-kit-colors' },
				colors.map( function ( c, i ) {
					return el( ColorRow, {
						key: c.id,
						color: c,
						prefix: props.kit.settings.color_prefix,
						onChange: function ( patch ) {
							var list = colors.slice();
							list[ i ] = Object.assign( {}, c, patch );
							props.update( { colors: list } );
						},
						onRemove: function () {
							props.update( { colors: colors.filter( function ( _, j ) { return j !== i; } ) } );
						}
					} );
				} )
			),
			el(
				C.Button,
				{
					className: 'shelfgrid-kit-add',
					variant: 'secondary',
					onClick: function () {
						var n = colors.length + 1;
						props.update( { colors: colors.concat( [ { id: genId( 'c' ), title: __( 'Color' ) + ' #' + n, color: '#000000' } ] ) } );
					}
				},
				Icon( 'plus', 14 ),
				' ',
				__( 'Add Color' )
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Typography                                                          */
	/* ------------------------------------------------------------------ */

	function Select( props ) {
		return el( 'div', { className: 'shelfgrid-kit-field' }, el( C.SelectControl, Object.assign( {}, sizeProps, { label: props.label, value: props.value || '', options: props.options, onChange: props.onChange } ) ) );
	}

	function SizeWithUnit( props ) {
		var v = props.value || { size: '', unit: props.units[ 0 ] };
		return el(
			'div',
			{ className: 'shelfgrid-kit-field' },
			el( 'label', null, props.label ),
			el(
				'div',
				{ className: 'shelfgrid-kit-size-row' },
				el( NumberControl, Object.assign( {}, sizeProps, {
					value: v.size,
					step: props.step || 0.1,
					onChange: function ( n ) {
						props.onChange( Object.assign( {}, v, { size: n === undefined || n === '' ? '' : Number( n ) } ) );
					}
				} ) ),
				el( C.SelectControl, Object.assign( {}, sizeProps, {
					className: 'shelfgrid-kit-unit',
					value: v.unit,
					options: props.units.map( function ( u ) { return { value: u, label: u || '—' }; } ),
					onChange: function ( u ) {
						props.onChange( Object.assign( {}, v, { unit: u } ) );
					}
				} ) )
			)
		);
	}

	function TypoCard( props ) {
		var t = props.typo;
		var settings = props.settings;
		var open = props.open;
		var fontOptions = useMemo( function () {
			return [ { value: '', label: __( 'Default (inherit)' ) } ].concat( FONTS );
		}, [] );

		useEffect( function () {
			ensureFont( t.font_family );
		}, [ t.font_family ] );

		var clamp = clampCss( t.size_min, t.size_max, settings );

		return el(
			'div',
			{ className: 'shelfgrid-kit-typo' + ( open ? ' is-open' : '' ) },
			el(
				'div',
				{ className: 'shelfgrid-kit-typo-head', onClick: props.onToggle },
				el(
					'div',
					{ className: 'shelfgrid-kit-typo-meta', onClick: function ( e ) { e.stopPropagation(); } },
					el( 'input', {
						type: 'text',
						className: 'shelfgrid-kit-title',
						value: t.title,
						placeholder: __( 'Preset name' ),
						onChange: function ( e ) {
							props.onChange( { title: e.target.value } );
						}
					} ),
					el( 'span', { className: 'shelfgrid-kit-var' }, '--' + ( settings.typo_prefix || 'shelfgrid-typo' ) + '-' + t.id + '-*' )
				),
				el( 'div', { className: 'shelfgrid-kit-typo-preview', style: Object.assign( typoStyle( t, settings, false ), { fontSize: '20px' } ) }, __( 'The quick brown fox jumps over the lazy dog' ) ),
				el( 'span', { className: 'shelfgrid-kit-typo-sub' }, ( t.font_family || 'inherit' ) + ' · ' + ( t.font_weight || 'normal' ) + ( clamp ? ' · ' + ( t.size_min || t.size_max ) + '–' + ( t.size_max || t.size_min ) + 'px' : '' ) ),
				el(
					'span',
					{ className: 'shelfgrid-kit-typo-actions', onClick: function ( e ) { e.stopPropagation(); } },
					el( C.Button, { label: __( 'Remove' ), showTooltip: true, isDestructive: true, onClick: props.onRemove }, Icon( 'trash', 16 ) ),
					el( C.Button, { label: open ? __( 'Collapse' ) : __( 'Edit' ), showTooltip: true, onClick: props.onToggle }, Icon( open ? 'chevron-up' : 'chevron-down', 16 ) )
				)
			),
			open
				? el(
						'div',
						{ className: 'shelfgrid-kit-typo-body' },
						el(
							'div',
							{ className: 'shelfgrid-kit-field' },
							el( C.ComboboxControl, Object.assign( {}, sizeProps, {
								label: __( 'Font Family' ),
								value: t.font_family,
								options: fontOptions,
								allowReset: false,
								onChange: function ( v ) {
									var patch = { font_family: v || '' };
									var weights = weightsFor( v ).map( function ( w ) { return w.value; } );
									if ( t.font_weight && weights.indexOf( t.font_weight ) === -1 ) {
										patch.font_weight = weights.indexOf( '400' ) !== -1 ? '400' : weights[ 0 ];
									}
									props.onChange( patch );
								}
							} ) )
						),
						el( Select, { label: __( 'Weight' ), value: t.font_weight, options: [ { value: '', label: __( 'Default' ) } ].concat( weightsFor( t.font_family ) ), onChange: function ( v ) { props.onChange( { font_weight: v } ); } } ),
						el( Select, { label: __( 'Transform' ), value: t.text_transform, options: [ { value: '', label: 'Default' }, { value: 'uppercase', label: 'Uppercase' }, { value: 'lowercase', label: 'Lowercase' }, { value: 'capitalize', label: 'Capitalize' }, { value: 'none', label: 'Normal' } ], onChange: function ( v ) { props.onChange( { text_transform: v } ); } } ),
						el( Select, { label: __( 'Style' ), value: t.font_style, options: [ { value: '', label: 'Default' }, { value: 'normal', label: 'Normal' }, { value: 'italic', label: 'Italic' }, { value: 'oblique', label: 'Oblique' } ], onChange: function ( v ) { props.onChange( { font_style: v } ); } } ),
						el( Select, { label: __( 'Decoration' ), value: t.text_decoration, options: [ { value: '', label: 'Default' }, { value: 'none', label: 'None' }, { value: 'underline', label: 'Underline' }, { value: 'overline', label: 'Overline' }, { value: 'line-through', label: 'Line Through' } ], onChange: function ( v ) { props.onChange( { text_decoration: v } ); } } ),
						el( SizeWithUnit, { label: t.line_height && t.line_height.unit === 'px' ? __( 'Line Height (large viewport)' ) : __( 'Line Height' ), value: t.line_height, units: [ 'em', 'px', '' ], step: 0.05, onChange: function ( v ) { props.onChange( { line_height: v } ); } } ),
						// px line heights don't follow the font size, so they get their own fluid range.
						t.line_height && t.line_height.unit === 'px'
							? el( 'div', { className: 'shelfgrid-kit-field' }, el( NumberControl, Object.assign( {}, sizeProps, {
									label: __( 'Line Height (small viewport)' ),
									help: __( 'Scales to the large-viewport value like Font Size. Empty = fixed.' ),
									value: t.line_height_min, min: 0, step: 0.5,
									suffix: el( 'span', { style: { padding: '0 6px', color: '#757575', fontSize: 11 } }, 'px @' + settings.vw_min ),
									onChange: function ( n ) { props.onChange( { line_height_min: n === undefined || n === '' ? '' : Number( n ) } ); }
							  } ) ) )
							: null,
						el( SizeWithUnit, { label: __( 'Letter Spacing' ), value: t.letter_spacing, units: [ 'px', 'em' ], step: 0.1, onChange: function ( v ) { props.onChange( { letter_spacing: v } ); } } ),
						el(
							'div',
							{ className: 'shelfgrid-kit-field' },
							el( 'label', null, __( 'Font Size (fluid)' ) ),
							el(
								'div',
								{ className: 'shelfgrid-kit-size-row' },
								el( NumberControl, Object.assign( {}, sizeProps, {
									value: t.size_min, min: 0, step: 0.5, suffix: el( 'span', { style: { padding: '0 6px', color: '#757575', fontSize: 11 } }, 'px @' + settings.vw_min ),
									onChange: function ( n ) { props.onChange( { size_min: n === undefined || n === '' ? '' : Number( n ) } ); }
								} ) ),
								el( 'span', { className: 'sep' }, '→' ),
								el( NumberControl, Object.assign( {}, sizeProps, {
									value: t.size_max, min: 0, step: 0.5, suffix: el( 'span', { style: { padding: '0 6px', color: '#757575', fontSize: 11 } }, 'px @' + settings.vw_max ),
									onChange: function ( n ) { props.onChange( { size_max: n === undefined || n === '' ? '' : Number( n ) } ); }
								} ) )
							)
						),
						el( 'div', { className: 'shelfgrid-kit-clamp' }, el( 'b', null, 'font-size:' ), clamp || 'inherit' ),
						el( 'div', { className: 'shelfgrid-kit-big-preview', style: typoStyle( t, settings, true ) }, __( 'Sphinx of black quartz, judge my vow — 0123456789' ) )
				  )
				: null
		);
	}

	function TypographyTab( props ) {
		var list = props.kit.typography;
		var openState = useState( null );
		return el(
			'div',
			{ className: 'shelfgrid-kit-panel' },
			el( 'h2', null, __( 'Global Typography' ) ),
			el( 'p', { className: 'desc' }, __( 'Presets you can assign from any Typography control. Font size is fluid: it scales linearly between the two viewport widths set under Settings, using CSS clamp().' ) ),
			el(
				'div',
				{ className: 'shelfgrid-kit-typos' },
				list.map( function ( t, i ) {
					return el( TypoCard, {
						key: t.id,
						typo: t,
						settings: props.kit.settings,
						open: openState[ 0 ] === t.id,
						onToggle: function () {
							openState[ 1 ]( openState[ 0 ] === t.id ? null : t.id );
						},
						onChange: function ( patch ) {
							var l = list.slice();
							l[ i ] = Object.assign( {}, t, patch );
							props.update( { typography: l } );
						},
						onRemove: function () {
							props.update( { typography: list.filter( function ( _, j ) { return j !== i; } ) } );
						}
					} );
				} )
			),
			el(
				C.Button,
				{
					className: 'shelfgrid-kit-add',
					variant: 'secondary',
					onClick: function () {
						var n = list.length + 1;
						var t = deepCopy( data.defaults.typography[ 2 ] );
						t.id = genId( 't' );
						t.title = __( 'Typography' ) + ' #' + n;
						props.update( { typography: list.concat( [ t ] ) } );
						openState[ 1 ]( t.id );
					}
				},
				Icon( 'plus', 14 ),
				' ',
				__( 'Add Typography' )
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Settings                                                            */
	/* ------------------------------------------------------------------ */

	// Mirrors Kit::sanitize_prefix(): lowercase letters, digits, single hyphens, starts with a letter.
	function cleanPrefix( value, fallback ) {
		var v = String( value || '' ).toLowerCase().replace( /^-+/, '' ).replace( /[^a-z0-9-]+/g, '-' ).replace( /-+/g, '-' ).replace( /^-|-$/g, '' ).replace( /^[^a-z]+/, '' );
		return v ? v.slice( 0, 40 ) : fallback;
	}

	function SettingsTab( props ) {
		var s = props.kit.settings;
		var colorPrefix = s.color_prefix || 'shelfgrid-color';
		var typoPrefix = s.typo_prefix || 'shelfgrid-typo';
		var prefixField = function ( key, label, fallback, example ) {
			return el( 'div', { className: 'shelfgrid-kit-field' }, el( C.TextControl, Object.assign( {}, sizeProps, {
				label: label,
				value: s[ key ] === undefined ? fallback : s[ key ],
				help: el( 'code', null, example ),
				onChange: function ( v ) {
					var next = {};
					next[ key ] = String( v ).toLowerCase().replace( /[^a-z0-9-]/g, '' );
					props.update( { settings: Object.assign( {}, s, next ) } );
				},
				onBlur: function () {
					var next = {};
					next[ key ] = cleanPrefix( s[ key ], fallback );
					props.update( { settings: Object.assign( {}, s, next ) } );
				}
			} ) ) );
		};
		var layoutField = function ( key, label, placeholder ) {
			return el( 'div', { className: 'shelfgrid-kit-field' }, el( NumberControl, Object.assign( {}, sizeProps, {
				label: label,
				value: s[ key ],
				min: 0,
				step: 1,
				placeholder: placeholder,
				suffix: el( 'span', { style: { padding: '0 6px', color: '#757575', fontSize: 11 } }, 'px' ),
				onChange: function ( n ) {
					var next = {};
					next[ key ] = '' === n || undefined === n ? '' : Number( n );
					props.update( { settings: Object.assign( {}, s, next ) } );
				}
			} ) ) );
		};
		return el(
			'div',
			{ className: 'shelfgrid-kit-panel' },
			el( 'h2', null, __( 'CSS Variable Names' ) ),
			el( 'p', { className: 'desc' }, __( 'Prefixes of the CSS variables the kit outputs. Shorter names mean smaller CSS files. Saving a change rebuilds the CSS of every page; var(--shelfgrid-…) written in a block Custom CSS field is renamed too. Update any theme or external CSS that uses the old names.' ) ),
			el(
				'div',
				{ className: 'shelfgrid-kit-settings' },
				prefixField( 'color_prefix', __( 'Color prefix' ), 'shelfgrid-color', 'var(--' + colorPrefix + '-primary)' ),
				prefixField( 'typo_prefix', __( 'Typography prefix' ), 'shelfgrid-typo', 'var(--' + typoPrefix + '-primary-font-size)' )
			),
			colorPrefix === typoPrefix ? el( C.Notice, { status: 'warning', isDismissible: false }, __( 'Both prefixes are the same; typography will be saved as ' ) + typoPrefix + '-t.' ) : null,
			el( 'h2', null, __( 'Layout' ) ),
			el( 'p', { className: 'desc' }, __( 'Site-wide defaults for the Container block (--shelfgrid-container-max-width, --shelfgrid-container-padding, --shelfgrid-widgets-spacing). Leave empty to use the Elementor kit or the built-in defaults.' ) ),
			el(
				'div',
				{ className: 'shelfgrid-kit-settings' },
				layoutField( 'container_width', __( 'Content width' ), '1140' ),
				layoutField( 'container_padding', __( 'Container padding' ), '10' ),
				layoutField( 'widgets_spacing', __( 'Gaps (widgets spacing)' ), '20' )
			),
			el( 'h2', null, __( 'Fluid Type Range' ) ),
			el( 'p', { className: 'desc' }, __( 'Every preset\'s font size equals its minimum at the small viewport and its maximum at the large one; between them it scales with the viewport width.' ) ),
			el(
				'div',
				{ className: 'shelfgrid-kit-settings' },
				el( 'div', { className: 'shelfgrid-kit-field' }, el( NumberControl, Object.assign( {}, sizeProps, { label: __( 'Small viewport (px)' ), value: s.vw_min, min: 200, step: 1, onChange: function ( n ) { props.update( { settings: Object.assign( {}, s, { vw_min: Number( n ) || 375 } ) } ); } } ) ) ),
				el( 'div', { className: 'shelfgrid-kit-field' }, el( NumberControl, Object.assign( {}, sizeProps, { label: __( 'Large viewport (px)' ), value: s.vw_max, min: 320, step: 1, onChange: function ( n ) { props.update( { settings: Object.assign( {}, s, { vw_max: Number( n ) || 1440 } ) } ); } } ) ) )
			),
			el(
				'div',
				{ className: 'shelfgrid-kit-note' },
				el( 'strong', null, __( 'Output' ) ),
				el( 'br' ),
				'font-size: clamp(min, calc(intercept + slope × 100vw), max) — in rem, so it respects the visitor\'s browser font size.',
				el( 'br' ),
				el( 'br' ),
				__( 'The kit is written to ' ),
				el( 'code', null, data.cssUrl ),
				__( ' and loaded on the frontend and in the block editor. Variables: ' ),
				el( 'code', null, '--' + colorPrefix + '-{id}' ),
				', ',
				el( 'code', null, '--' + typoPrefix + '-{id}-font-family' ),
				', ',
				el( 'code', null, '--' + typoPrefix + '-{id}-font-size' ),
				' … ',
				__( 'plus utility classes ' ),
				el( 'code', null, '.shelfgrid-typo-{id}' ),
				'.'
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* App                                                                 */
	/* ------------------------------------------------------------------ */

	function App() {
		var kitState = useState( deepCopy( data.kit ) );
		var kit = kitState[ 0 ];
		var dirtyState = useState( false );
		var savingState = useState( false );
		var noticeState = useState( null );

		function update( patch ) {
			kitState[ 1 ]( Object.assign( {}, kit, patch ) );
			dirtyState[ 1 ]( true );
		}

		useEffect( function () {
			function warn( e ) {
				if ( dirtyState[ 0 ] ) {
					e.preventDefault();
					e.returnValue = '';
				}
			}
			window.addEventListener( 'beforeunload', warn );
			return function () {
				window.removeEventListener( 'beforeunload', warn );
			};
		}, [ dirtyState[ 0 ] ] );

		function save() {
			savingState[ 1 ]( true );
			noticeState[ 1 ]( null );
			apiFetch( { path: '/shelfgrid-bc/v1/kit', method: 'POST', data: kit } )
				.then( function ( res ) {
					kitState[ 1 ]( res.kit );
					dirtyState[ 1 ]( false );
					noticeState[ 1 ]( { status: 'success', text: __( 'Kit saved and global.css rebuilt.' ) } );
				} )
				.catch( function ( err ) {
					noticeState[ 1 ]( { status: 'error', text: ( err && err.message ) || __( 'Save failed.' ) } );
				} )
				.finally( function () {
					savingState[ 1 ]( false );
				} );
		}

		function reset() {
			if ( ! window.confirm( __( 'Replace the whole kit with the default colours and typography?' ) ) ) {
				return;
			}
			savingState[ 1 ]( true );
			apiFetch( { path: '/shelfgrid-bc/v1/kit/reset', method: 'POST' } )
				.then( function ( res ) {
					kitState[ 1 ]( res.kit );
					dirtyState[ 1 ]( false );
					noticeState[ 1 ]( { status: 'success', text: __( 'Kit reset to defaults.' ) } );
				} )
				.finally( function () {
					savingState[ 1 ]( false );
				} );
		}

		var tabs = [
			{ name: 'colors', title: el( 'span', { style: { display: 'inline-flex', alignItems: 'center', gap: 6 } }, Icon( 'palette', 16 ), __( 'Colors' ) ) },
			{ name: 'typography', title: el( 'span', { style: { display: 'inline-flex', alignItems: 'center', gap: 6 } }, Icon( 'text', 16 ), __( 'Typography' ) ) },
			{ name: 'settings', title: el( 'span', { style: { display: 'inline-flex', alignItems: 'center', gap: 6 } }, Icon( 'sliders', 16 ), __( 'Settings' ) ) }
		];
		// Extra tabs from the host plugin: window.shelfgridKitTabs = [ { name, title, icon, render() } ],
		// set by a script this one depends on. Each saves its own data.
		var extra = Array.isArray( window.shelfgridKitTabs ) ? window.shelfgridKitTabs : [];
		extra.forEach( function ( t ) {
			tabs.push( { name: t.name, title: el( 'span', { style: { display: 'inline-flex', alignItems: 'center', gap: 6 } }, t.icon ? el( C.Dashicon, { icon: t.icon, size: 16 } ) : null, t.title ) } );
		} );
		var hashTab = String( window.location.hash || '' ).replace( '#', '' );
		var initialTab = tabs.some( function ( t ) {
			return t.name === hashTab;
		} ) ? hashTab : 'colors';

		return el(
			Fragment,
			null,
			el(
				'div',
				{ className: 'shelfgrid-kit-header' },
				el( 'div', null, el( 'h1', null, Icon( 'block', 22 ), __( 'Global Kit' ) ), el( 'p', null, __( 'Site-wide colours and typography for ShelfGrid blocks — pick them in any block as "Global", change them once here.' ) ) ),
				el(
					'div',
					{ className: 'shelfgrid-kit-actions' },
					noticeState[ 0 ] ? el( 'span', { className: 'shelfgrid-kit-saved', style: { color: noticeState[ 0 ].status === 'error' ? '#cc1818' : '#007017' } }, noticeState[ 0 ].text ) : null,
					el( C.Button, { variant: 'tertiary', isDestructive: true, disabled: savingState[ 0 ], onClick: reset }, __( 'Reset to defaults' ) ),
					el( C.Button, { variant: 'primary', isBusy: savingState[ 0 ], disabled: ! dirtyState[ 0 ] || savingState[ 0 ], onClick: save }, __( 'Save Kit' ) )
				)
			),
			el( C.TabPanel, { className: 'shelfgrid-kit-tabs', tabs: tabs, initialTabName: initialTab }, function ( tab ) {
				for ( var i = 0; i < extra.length; i++ ) {
					if ( extra[ i ].name === tab.name ) {
						return extra[ i ].render();
					}
				}
				if ( tab.name === 'colors' ) {
					return el( ColorsTab, { kit: kit, update: update } );
				}
				if ( tab.name === 'typography' ) {
					return el( TypographyTab, { kit: kit, update: update } );
				}
				return el( SettingsTab, { kit: kit, update: update } );
			} )
		);
	}

	var root = document.getElementById( 'shelfgrid-bc-kit-app' );
	if ( root ) {
		if ( wp.element.createRoot ) {
			wp.element.createRoot( root ).render( el( App ) );
		} else {
			wp.element.render( el( App ), root );
		}
	}
} )( window.wp );
