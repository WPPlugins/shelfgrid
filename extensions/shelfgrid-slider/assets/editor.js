/**
 * ShelfGrid ShelfGrid Slider — editor.
 *
 * 1. `shelfgridLayer` attribute on every block + a "Layer Animation" panel for blocks
 *    that sit inside a ShelfGrid Slide.
 * 2. ShelfGrid Slide canvas: background / overlay elements and a "Layer Sequence"
 *    panel that times every layer of the slide at once.
 * 3. ShelfGrid Slider canvas: one slide at a time, a slide switcher bar, preview
 *    arrows / dots, and "Play layers".
 *
 * Loaded before the framework's editor script (it is one of its dependencies),
 * after the nested-elements module script.
 */
( function ( wp, cfg ) {
	'use strict';

	if ( ! wp || ! wp.hooks || ! wp.element || ! wp.data || ! wp.blockEditor ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useRef = wp.element.useRef;
	var useSelect = wp.data.useSelect;
	var useDispatch = wp.data.useDispatch;
	var be = wp.blockEditor;
	var C = wp.components;
	var hooks = wp.hooks;
	var createHigherOrderComponent = wp.compose.createHigherOrderComponent;
	var NS = 'shelfgrid-ps/editor';
	var SLIDER = 'shelfgrid/prime-slider';
	var SLIDE = 'shelfgrid/prime-slide';
	// Containers whose children are animated layers: slides and Hero Grow items.
	var LAYER_HOSTS = [ 'shelfgrid/prime-slide', 'shelfgrid/ps-hero-item', 'shelfgrid/ps-arch-item', 'shelfgrid/ps-thumbsync-item', 'shelfgrid/ps-split-item', 'shelfgrid/ps-popout-item' ];
	var NESTED_STORE = 'shelfgrid-bc/nested';
	var ATTR = 'shelfgridLayer';

	cfg = cfg || {};
	var DEFAULT_EASE = 'cubic-bezier(0.22, 1, 0.36, 1)';
	var DEFAULTS = { anim: '', delay: 0, duration: 900, easing: '', distance: 60, split: '', stagger: 40 };

	function toOptions( map ) {
		return Object.keys( map || {} ).map( function ( k ) {
			return { value: k, label: map[ k ] };
		} );
	}
	var ANIMS = toOptions( cfg.animations );
	var EASINGS = toOptions( cfg.easings );
	var SPLITS = toOptions( cfg.splits );
	var TEXT_BLOCKS = [ 'core/heading', 'core/paragraph', 'core/list', 'core/quote', 'core/pullquote', 'core/verse', 'core/preformatted' ];

	function layerOf( attrs ) {
		var l = attrs && attrs[ ATTR ];
		return Object.assign( {}, DEFAULTS, l && typeof l === 'object' ? l : {} );
	}

	function api() {
		return window.shelfgridBCEditor;
	}

	/* ------------------------------------------------------------------ */
	/* Canvas helpers                                                      */
	/* ------------------------------------------------------------------ */

	function canvasDoc() {
		var frame = document.querySelector( 'iframe[name="editor-canvas"]' );
		return ( frame && frame.contentDocument ) || document;
	}

	function blockEl( clientId ) {
		return canvasDoc().querySelector( '[data-block="' + clientId + '"]' );
	}

	function toCfg( layer ) {
		return {
			anim: layer.anim,
			delay: Number( layer.delay ) || 0,
			duration: isFinite( Number( layer.duration ) ) ? Number( layer.duration ) : 900,
			easing: layer.easing || DEFAULT_EASE,
			distance: isFinite( Number( layer.distance ) ) ? Number( layer.distance ) : 60,
			split: layer.split || '',
			stagger: Number( layer.stagger ) || 0
		};
	}

	var cleanupTimers = {};

	/** Play animations on canvas elements, then clear them so editing is unaffected. */
	function playItems( key, items ) {
		var L = window.ShelfGridPSLayers;
		if ( ! L ) {
			return;
		}
		clearTimeout( cleanupTimers[ key ] );
		var end = 0;
		items.forEach( function ( it ) {
			if ( ! it.el ) {
				return;
			}
			L.animate( it.el, it.cfg, { noSplit: true } );
			end = Math.max( end, it.cfg.delay + it.cfg.duration + ( it.cfg.split ? 600 : 0 ) );
		} );
		cleanupTimers[ key ] = setTimeout( function () {
			items.forEach( function ( it ) {
				if ( it.el ) {
					L.cancel( it.el );
				}
			} );
		}, end + 900 );
	}

	/** Every layer of a slide (explicit + slider auto-animation), in play order. */
	function slideLayers( slideId ) {
		var s = wp.data.select( 'core/block-editor' );
		var out = [];
		var explicit = [];
		( function walk( ids ) {
			ids.forEach( function ( id ) {
				var b = s.getBlock( id );
				if ( ! b ) {
					return;
				}
				if ( b.name === SLIDER ) {
					return; // a slider nested in a slide animates on its own.
				}
				var l = layerOf( b.attributes );
				if ( l.anim ) {
					out.push( { el: blockEl( id ), cfg: toCfg( l ) } );
					explicit.push( id );
				}
				walk( s.getBlockOrder( id ) );
			} );
		} )( s.getBlockOrder( slideId ) );

		var sliderId = s.getBlockRootClientId( slideId );
		var slider = sliderId ? s.getBlock( sliderId ) : null;
		var a = slider ? slider.attributes : {};
		if ( a && a.auto_anim ) {
			var i = 0;
			s.getBlockOrder( slideId ).forEach( function ( id ) {
				if ( explicit.indexOf( id ) !== -1 || hasExplicitInside( id ) ) {
					return;
				}
				out.push( {
					el: blockEl( id ),
					cfg: toCfg( {
						anim: a.auto_anim,
						delay: ( Number( a.auto_start ) || 0 ) + i * ( Number( a.auto_step ) || 0 ),
						duration: isFinite( Number( a.auto_duration ) ) ? Number( a.auto_duration ) : 900
					} )
				} );
				i++;
			} );
		}
		return out;

		function hasExplicitInside( id ) {
			var found = false;
			( function w( ids ) {
				ids.forEach( function ( x ) {
					var b = s.getBlock( x );
					if ( b && layerOf( b.attributes ).anim ) {
						found = true;
					}
					if ( ! found ) {
						w( s.getBlockOrder( x ) );
					}
				} );
			} )( s.getBlockOrder( id ) );
			return found;
		}
	}

	function playSlide( slideId ) {
		playItems( slideId, slideLayers( slideId ) );
	}

	/* ------------------------------------------------------------------ */
	/* 1. shelfgridLayer attribute + Layer Animation panel                      */
	/* ------------------------------------------------------------------ */

	hooks.addFilter( 'blocks.registerBlockType', NS, function ( settings ) {
		if ( ! settings || ! settings.attributes || settings.attributes[ ATTR ] ) {
			return settings;
		}
		return Object.assign( {}, settings, {
			attributes: Object.assign( {}, settings.attributes, { shelfgridLayer: { type: 'object' } } )
		} );
	} );

	function NumberField( props ) {
		return el( C.TextControl, {
			__nextHasNoMarginBottom: true,
			__next40pxDefaultSize: false,
			className: 'shelfgrid-ps-num',
			label: props.label,
			type: 'number',
			min: props.min,
			step: props.step || 50,
			value: props.value === undefined || props.value === null ? '' : String( props.value ),
			help: props.help,
			onChange: function ( v ) {
				props.onChange( v === '' ? '' : Number( v ) );
			}
		} );
	}

	function LayerPanel( props ) {
		var layer = layerOf( props.attributes );
		var isText = TEXT_BLOCKS.indexOf( props.name ) !== -1;

		function set( patch ) {
			var next = Object.assign( {}, layer, patch );
			if ( ! next.anim ) {
				props.setAttributes( withKey( ATTR, undefined ) );
				return;
			}
			props.setAttributes( withKey( ATTR, next ) );
		}

		function preview( l ) {
			var target = blockEl( props.clientId );
			if ( target && l.anim ) {
				playItems( props.clientId, [ { el: target, cfg: Object.assign( toCfg( l ), { delay: 0 } ) } ] );
			}
		}

		return el(
			props.bare ? 'div' : C.PanelBody,
			props.bare
				? { className: 'shelfgrid-ps-layer-panel shelfgrid-ps-layer-fields' }
				: { title: 'Layer Animation', icon: layer.anim ? 'controls-play' : undefined, initialOpen: !! layer.anim, className: 'shelfgrid-ps-layer-panel' },
			el( C.SelectControl, {
				__nextHasNoMarginBottom: true,
				label: 'Entrance',
				value: layer.anim,
				options: ANIMS,
				onChange: function ( v ) {
					var patch = { anim: v };
					set( patch );
					if ( v ) {
						preview( Object.assign( {}, layer, patch ) );
					}
				}
			} ),
			layer.anim
				? el(
						Fragment,
						null,
						el(
							'div',
							{ className: 'shelfgrid-ps-grid' },
							el( NumberField, { label: 'Delay (ms)', min: 0, value: layer.delay, onChange: function ( v ) { set( { delay: v } ); } } ),
							el( NumberField, { label: 'Duration (ms)', min: 0, value: layer.duration, onChange: function ( v ) { set( { duration: v } ); } } )
						),
						el( C.SelectControl, {
							__nextHasNoMarginBottom: true,
							label: 'Easing',
							value: layer.easing || DEFAULT_EASE,
							options: EASINGS,
							onChange: function ( v ) { set( { easing: v } ); }
						} ),
						/(up|down|left|right|skew|mask)/.test( layer.anim )
							? el( C.RangeControl, {
									__nextHasNoMarginBottom: true,
									label: 'Distance (px)',
									min: 0,
									max: 3000,
									value: Number( layer.distance ),
									onChange: function ( v ) { set( { distance: v } ); }
							  } )
							: null,
						isText && layer.anim !== 'typewriter'
							? el( C.SelectControl, {
									__nextHasNoMarginBottom: true,
									label: 'Split Text',
									value: layer.split,
									options: SPLITS,
									help: layer.split ? 'Words / letters animate one after another on the page. The editor preview plays the block as a whole.' : undefined,
									onChange: function ( v ) { set( { split: v } ); }
							  } )
							: null,
						layer.split || layer.anim === 'typewriter'
							? el( NumberField, { label: 'Stagger (ms per word / letter)', min: 0, step: 5, value: layer.stagger, onChange: function ( v ) { set( { stagger: v } ); } } )
							: null,
						el(
							'div',
							{ className: 'shelfgrid-ps-actions' },
							el( C.Button, { variant: 'secondary', icon: 'controls-play', onClick: function () { preview( layer ); } }, 'Preview' ),
							props.slideId
								? el( C.Button, { variant: 'tertiary', onClick: function () { playSlide( props.slideId ); } }, 'Play whole slide' )
								: null,
							el( C.Button, { variant: 'tertiary', isDestructive: true, onClick: function () { set( { anim: '' } ); } }, 'Remove' )
						)
				  )
				: el( 'p', { className: 'shelfgrid-ps-help' }, 'This block is a layer of the slide. Pick an entrance to animate it when the slide comes in.' )
		);
	}

	function withKey( k, v ) {
		var o = {};
		o[ k ] = v;
		return o;
	}

	/** A framework block whose schema carries the Layer Animation section. */
	function isFrameworkLayer( name ) {
		var d = window.shelfgridBC;
		var s = d && d.blocks && d.blocks[ name ];
		return !! ( s && s.controls && s.controls[ ATTR ] );
	}

	function selectedId( ctx ) {
		return ( ctx && ctx.clientId ) || wp.data.select( 'core/block-editor' ).getSelectedBlockClientId();
	}

	/** Framework control type 'shelfgrid_layer': the Layer Animation section of a framework block. */
	function LayerControl( props ) {
		var ctx = props.ctx;
		var clientId = selectedId( ctx );
		var slideId = useSelect(
			function ( select ) {
				var parents = clientId ? select( 'core/block-editor' ).getBlockParentsByBlockName( clientId, LAYER_HOSTS ) : [];
				return parents && parents.length ? parents[ parents.length - 1 ] : null;
			},
			[ clientId ]
		);
		return el(
			Fragment,
			null,
			slideId ? null : el( 'p', { className: 'shelfgrid-ps-help' }, 'Plays when this block sits inside a ShelfGrid Slider slide.' ),
			el( LayerPanel, {
				bare: true,
				name: ctx.schema.name,
				clientId: clientId,
				slideId: slideId,
				attributes: ctx.attributes,
				setAttributes: ctx.setAttributes
			} )
		);
	}

	/** Framework control type 'shelfgrid_sequence': the Layer Sequence section of a slide. */
	function SequenceControl( props ) {
		var clientId = selectedId( props.ctx );
		return clientId ? el( SequencePanel, { bare: true, clientId: clientId } ) : null;
	}

	hooks.addFilter( 'shelfgridbc.controlComponent', NS, function ( Component, type ) {
		if ( type === 'shelfgrid_layer' ) {
			return LayerControl;
		}
		if ( type === 'shelfgrid_sequence' ) {
			return SequenceControl;
		}
		return Component;
	} );

	var withLayerPanel = createHigherOrderComponent( function ( BlockEdit ) {
		return function ( props ) {
			var slideId = useSelect(
				function ( select ) {
					if ( LAYER_HOSTS.indexOf( props.name ) !== -1 || props.name === SLIDER || props.name === 'shelfgrid/ps-hero' || props.name === 'shelfgrid/ps-arch' || props.name === 'shelfgrid/ps-thumbsync' || props.name === 'shelfgrid/ps-split' || props.name === 'shelfgrid/ps-popout' ) {
						return null;
					}
					var parents = select( 'core/block-editor' ).getBlockParentsByBlockName( props.clientId, LAYER_HOSTS );
					return parents && parents.length ? parents[ parents.length - 1 ] : null;
				},
				[ props.clientId, props.name ]
			);
			// Framework blocks show it as their own 'Layer Animation' section instead.
			if ( ! slideId || ! props.isSelected || isFrameworkLayer( props.name ) ) {
				return el( BlockEdit, props );
			}
			return el(
				Fragment,
				null,
				el( BlockEdit, props ),
				el( be.InspectorControls, null, el( LayerPanel, Object.assign( {}, props, { slideId: slideId } ) ) )
			);
		};
	}, 'withShelfGridLayerPanel' );
	hooks.addFilter( 'editor.BlockEdit', NS, withLayerPanel );

	// Mark animated layers in the canvas (small badge via CSS).
	var withLayerBadge = createHigherOrderComponent( function ( BlockListBlock ) {
		return function ( props ) {
			var l = props.attributes && props.attributes[ ATTR ];
			if ( ! l || ! l.anim ) {
				return el( BlockListBlock, props );
			}
			var wrapperProps = Object.assign( {}, props.wrapperProps, { 'data-shelfgrid-layer': l.anim + ' · ' + ( Number( l.delay ) || 0 ) + 'ms' } );
			return el( BlockListBlock, Object.assign( {}, props, { wrapperProps: wrapperProps } ) );
		};
	}, 'withShelfGridLayerBadge' );
	hooks.addFilter( 'editor.BlockListBlock', NS, withLayerBadge );

	/* ------------------------------------------------------------------ */
	/* 2. Slide: canvas + Layer Sequence panel                             */
	/* ------------------------------------------------------------------ */

	function plain( html ) {
		return String( html || '' ).replace( /<[^>]*>/g, '' ).replace( /\s+/g, ' ' ).trim();
	}

	function blockLabel( b ) {
		var type = wp.blocks.getBlockType( b.name );
		var title = ( b.attributes.metadata && b.attributes.metadata.name ) || ( type ? type.title : b.name );
		var a = b.attributes;
		var text = plain( a.content || a.text || a.value || a.title || a.caption || '' );
		// Repeater layers (Slider Buttons / Social): their rows' text.
		if ( ! text && Array.isArray( a.buttons ) ) {
			text = a.buttons.map( function ( x ) { return plain( x.text ); } ).join( ' · ' );
		}
		if ( ! text && Array.isArray( a.items ) ) {
			text = a.items.map( function ( x ) { return plain( x.label ); } ).join( ' · ' );
		}
		if ( ! text && b.name === 'core/buttons' ) {
			text = ( b.innerBlocks || [] ).map( function ( x ) { return plain( x.attributes.text ); } ).join( ' · ' );
		}
		if ( ! text && b.attributes.alt ) {
			text = b.attributes.alt;
		}
		return { title: title, text: text.length > 38 ? text.slice( 0, 36 ) + '…' : text };
	}

	function SequencePanel( props ) {
		var slideId = props.clientId;
		var rows = useSelect(
			function ( select ) {
				var s = select( 'core/block-editor' );
				var out = [];
				( function walk( ids, depth ) {
					ids.forEach( function ( id ) {
						var b = s.getBlock( id );
						if ( ! b || b.name === SLIDER ) {
							return;
						}
						out.push( { id: id, block: b, depth: depth } );
						if ( depth < 2 ) {
							walk( s.getBlockOrder( id ), depth + 1 );
						}
					} );
				} )( s.getBlockOrder( slideId ), 0 );
				return out;
			},
			[ slideId ]
		);
		var d = useDispatch( 'core/block-editor' );
		var seq = useState( { anim: 'fade-up', start: 200, step: 150, duration: 900 } );
		var opts = seq[ 0 ];

		function setLayer( id, layer, patch ) {
			var next = Object.assign( {}, layer, patch );
			d.updateBlockAttributes( id, withKey( ATTR, next.anim ? next : undefined ) );
		}

		function autoSequence() {
			var i = 0;
			rows.forEach( function ( r ) {
				if ( r.depth > 0 ) {
					return;
				}
				var layer = layerOf( r.block.attributes );
				d.updateBlockAttributes(
					r.id,
					withKey( ATTR, Object.assign( {}, layer, {
						anim: layer.anim || opts.anim,
						delay: opts.start + i * opts.step,
						duration: opts.duration
					} ) )
				);
				i++;
			} );
			setTimeout( function () { playSlide( slideId ); }, 60 );
		}

		function clearAll() {
			rows.forEach( function ( r ) {
				if ( layerOf( r.block.attributes ).anim ) {
					d.updateBlockAttributes( r.id, withKey( ATTR, undefined ) );
				}
			} );
		}

		var animated = rows.filter( function ( r ) { return !! layerOf( r.block.attributes ).anim; } );
		var total = animated.reduce( function ( m, r ) {
			var l = layerOf( r.block.attributes );
			return Math.max( m, ( Number( l.delay ) || 0 ) + ( Number( l.duration ) || 0 ) );
		}, 0 );

		return el(
			props.bare ? 'div' : C.PanelBody,
			props.bare ? { className: 'shelfgrid-ps-seq' } : { title: 'Layer Sequence', initialOpen: true, className: 'shelfgrid-ps-seq' },
			rows.length
				? el(
						'div',
						{ className: 'shelfgrid-ps-seq__list' },
						el( 'div', { className: 'shelfgrid-ps-seq__head' }, el( 'span', null, 'Layer' ), el( 'span', null, 'Entrance' ), el( 'span', null, 'Delay ms' ), el( 'span', null, 'Dur. ms' ) ),
						rows.map( function ( r ) {
							var layer = layerOf( r.block.attributes );
							var lab = blockLabel( r.block );
							return el(
								'div',
								{ key: r.id, className: 'shelfgrid-ps-seq__row' + ( layer.anim ? ' is-animated' : '' ), style: { '--depth': r.depth } },
								el(
									'button',
									{ type: 'button', className: 'shelfgrid-ps-seq__name', title: lab.title + ( lab.text ? ': ' + lab.text : '' ), onClick: function () { d.selectBlock( r.id ); } },
									el( 'b', null, lab.title ),
									lab.text ? el( 'small', null, lab.text ) : null
								),
								el(
									'select',
									{
										value: layer.anim,
										onChange: function ( e ) { setLayer( r.id, layer, { anim: e.target.value } ); }
									},
									ANIMS.map( function ( o ) { return el( 'option', { key: o.value, value: o.value }, o.value ? o.label : '—' ); } )
								),
								el( 'input', {
									type: 'number',
									min: 0,
									step: 50,
									disabled: ! layer.anim,
									value: layer.anim ? layer.delay : '',
									onChange: function ( e ) { setLayer( r.id, layer, { delay: Number( e.target.value ) || 0 } ); }
								} ),
								el( 'input', {
									type: 'number',
									min: 0,
									step: 50,
									disabled: ! layer.anim,
									value: layer.anim ? layer.duration : '',
									onChange: function ( e ) { setLayer( r.id, layer, { duration: Number( e.target.value ) || 0 } ); }
								} )
							);
						} )
				  )
				: el( 'p', { className: 'shelfgrid-ps-help' }, 'Add blocks to this slide; each one becomes a layer you can animate.' ),
			animated.length
				? el( 'p', { className: 'shelfgrid-ps-help' }, animated.length + ' animated layer' + ( animated.length > 1 ? 's' : '' ) + ', finishes at ' + ( total / 1000 ).toFixed( 2 ) + 's.' )
				: null,
			el(
				'div',
				{ className: 'shelfgrid-ps-seq__auto' },
				el( 'p', { className: 'shelfgrid-ps-seq__title' }, 'Auto-sequence top-level layers' ),
				el( C.SelectControl, {
					__nextHasNoMarginBottom: true,
					label: 'Entrance for layers without one',
					value: opts.anim,
					options: ANIMS.filter( function ( o ) { return o.value && o.value !== 'typewriter'; } ),
					onChange: function ( v ) { seq[ 1 ]( Object.assign( {}, opts, { anim: v } ) ); }
				} ),
				el(
					'div',
					{ className: 'shelfgrid-ps-grid shelfgrid-ps-grid--3' },
					el( NumberField, { label: 'Start', min: 0, value: opts.start, onChange: function ( v ) { seq[ 1 ]( Object.assign( {}, opts, { start: Number( v ) || 0 } ) ); } } ),
					el( NumberField, { label: 'Step', min: 0, value: opts.step, onChange: function ( v ) { seq[ 1 ]( Object.assign( {}, opts, { step: Number( v ) || 0 } ) ); } } ),
					el( NumberField, { label: 'Duration', min: 0, value: opts.duration, onChange: function ( v ) { seq[ 1 ]( Object.assign( {}, opts, { duration: Number( v ) || 0 } ) ); } } )
				),
				el(
					'div',
					{ className: 'shelfgrid-ps-actions' },
					el( C.Button, { variant: 'primary', onClick: autoSequence, disabled: ! rows.length }, 'Apply sequence' ),
					el( C.Button, { variant: 'secondary', icon: 'controls-play', onClick: function () { playSlide( slideId ); } }, 'Play' ),
					animated.length ? el( C.Button, { variant: 'tertiary', isDestructive: true, onClick: clearAll }, 'Clear' ) : null
				)
			)
		);
	}

	function SlideEdit( props ) {
		var A = api();
		var schema = props.schema;
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var clientId = props.clientId;

		A.useInstanceId( attributes, setAttributes, clientId );
		var dev = A.useDevice();
		var ctx = { schema: schema, attributes: attributes, setAttributes: setAttributes, device: dev[ 0 ], setDevice: dev[ 1 ], clientId: clientId };
		var preview = A.usePreview( schema, attributes, true );

		var sel = useSelect(
			function ( select ) {
				var s = select( 'core/block-editor' );
				var parentId = s.getBlockRootClientId( clientId );
				return {
					parentId: parentId,
					order: parentId ? s.getBlockOrder( parentId ) : [],
					active: parentId ? select( NESTED_STORE ).getActive( parentId ) : null,
					hasChildren: s.getBlockCount( clientId ) > 0,
					innerSelected: s.hasSelectedInnerBlock( clientId, true )
				};
			},
			[ clientId ]
		);
		var store = useDispatch( NESTED_STORE );
		var activeId = sel.active && sel.order.indexOf( sel.active ) !== -1 ? sel.active : sel.order[ 0 ];
		var isActive = activeId === clientId;

		useEffect(
			function () {
				if ( sel.parentId && ( props.isSelected || sel.innerSelected ) && ! isActive ) {
					store.setActive( sel.parentId, clientId );
				}
			},
			[ props.isSelected, sel.innerSelected ]
		);

		var classes = preview && preview.classes
			? preview.classes.slice()
			: [ 'shelfgrid-block', 'shelfgrid-prime-slide', schema.wrapper_prefix + ( attributes._id || '' ) ];
		classes.push( isActive ? 'is-nested-active' : 'is-nested-inactive' );

		var blockProps = be.useBlockProps( { className: classes.join( ' ' ), 'data-shelfgrid-nested-index': sel.order.indexOf( clientId ) } );
		var innerProps = be.useInnerBlocksProps( blockProps, {
			templateLock: false,
			renderAppender: sel.hasChildren ? undefined : be.InnerBlocks.ButtonBlockAppender
		} );
		var media = preview && preview.decorations && preview.decorations.bg;
		var rest = Object.assign( {}, innerProps );
		delete rest.children;

		return el(
			Fragment,
			null,
			el( be.InspectorControls, null, el( A.Inspector, { ctx: ctx } ) ),
			preview && preview.css ? el( 'style', null, preview.css ) : null,
			el(
				'div',
				rest,
				el( 'div', { className: 'shelfgrid-ps-bg', 'aria-hidden': 'true', dangerouslySetInnerHTML: media ? { __html: media } : undefined } ),
				el( 'div', { className: 'shelfgrid-ps-overlay', 'aria-hidden': 'true' } ),
				innerProps.children
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* 3. Slider canvas                                                    */
	/* ------------------------------------------------------------------ */

	function SliderBar( props ) {
		var info = props.info;
		var d = useDispatch( 'core/block-editor' );
		var titles = useSelect(
			function ( select ) {
				var s = select( 'core/block-editor' );
				return info.children.map( function ( id ) {
					var b = s.getBlock( id );
					return ( b && plain( b.attributes.title ) ) || '';
				} );
			},
			[ info.children.join( ',' ) ]
		);

		function add() {
			var child = ( info.schema && info.schema.editor && info.schema.editor.nested && info.schema.editor.nested.child ) || SLIDE;
			var block = wp.blocks.createBlock( child, { title: ( child === SLIDE ? 'Slide #' : 'Item #' ) + ( info.children.length + 1 ) } );
			d.insertBlock( block, info.children.length, info.clientId, false );
			info.setActive( block.clientId );
		}

		return el(
			'div',
			{ className: 'shelfgrid-ps-ed-bar', contentEditable: false },
			el( 'span', { className: 'shelfgrid-ps-ed-bar__label' }, 'Slides' ),
			info.children.map( function ( id, i ) {
				return el(
					'button',
					{
						key: id,
						type: 'button',
						title: titles[ i ] || 'Slide ' + ( i + 1 ),
						className: 'shelfgrid-ps-ed-bar__pill' + ( id === info.activeId ? ' is-active' : '' ),
						onClick: function () {
							info.setActive( id );
							d.selectBlock( id );
						}
					},
					i + 1
				);
			} ),
			el( 'button', { type: 'button', className: 'shelfgrid-ps-ed-bar__add', title: 'Add slide', onClick: add }, '+' ),
			el( 'span', { className: 'shelfgrid-ps-ed-bar__spacer' } ),
			el(
				'button',
				{
					type: 'button',
					className: 'shelfgrid-ps-ed-bar__play',
					onClick: function () {
						if ( info.activeId ) {
							playSlide( info.activeId );
						}
					}
				},
				'▶ Play layers'
			)
		);
	}

	function SliderChrome( props ) {
		var info = props.info;
		var a = info.attributes;
		var i = Math.max( 0, info.children.indexOf( info.activeId ) );
		var n = info.children.length;

		function go( delta ) {
			if ( ! n ) {
				return;
			}
			info.setActive( info.children[ ( i + delta + n ) % n ] );
		}

		var parts = [];
		if ( a.arrows === 'yes' && n > 1 ) {
			parts.push(
				el(
					'div',
					{ key: 'arrows', className: 'splide__arrows shelfgrid-ps-arrows', contentEditable: false },
					el( 'button', { type: 'button', className: 'splide__arrow splide__arrow--prev shelfgrid-ps-arrow', 'aria-label': 'Previous slide', onClick: function () { go( -1 ); } }, arrowSvg( 'M15 5l-7 7 7 7' ) ),
					el( 'button', { type: 'button', className: 'splide__arrow splide__arrow--next shelfgrid-ps-arrow', 'aria-label': 'Next slide', onClick: function () { go( 1 ); } }, arrowSvg( 'M9 5l7 7-7 7' ) )
				)
			);
		}
		if ( n > 1 && ( a.pagination === 'dots' || a.pagination === 'lines' || a.pagination === 'numbers' ) ) {
			parts.push(
				el(
					'ul',
					{ key: 'pag', className: 'splide__pagination', contentEditable: false },
					info.children.map( function ( id, k ) {
						return el(
							'li',
							{ key: id },
							el( 'button', { type: 'button', className: 'splide__pagination__page' + ( k === i ? ' is-active' : '' ), onClick: function () { info.setActive( id ); } }, a.pagination === 'numbers' ? ( k < 9 ? '0' : '' ) + ( k + 1 ) : null )
						);
					} )
				)
			);
		}
		if ( n > 1 && a.pagination === 'fraction' ) {
			parts.push(
				el(
					'div',
					{ key: 'frac', className: 'shelfgrid-ps-fraction shelfgrid-d-flex' },
					el( 'span', { className: 'shelfgrid-ps-fraction__current' }, ( i < 9 ? '0' : '' ) + ( i + 1 ) ),
					el( 'span', { className: 'shelfgrid-ps-fraction__sep' }, '/' ),
					el( 'span', { className: 'shelfgrid-ps-fraction__total' }, ( n < 10 ? '0' : '' ) + n )
				)
			);
		}
		if ( a.autoplay === 'yes' && a.progress === 'yes' ) {
			parts.push( el( 'div', { key: 'prog', className: 'shelfgrid-ps-progress' }, el( 'div', { className: 'shelfgrid-ps-progress__bar', style: { width: '35%' } } ) ) );
		}
		return el( Fragment, null, parts );
	}

	function arrowSvg( d ) {
		return el( 'svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2, strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': 'true' }, el( 'path', { d: d } ) );
	}

	// Auto-play the layers of a slide when it becomes the active one in the canvas.
	function useAutoPlay( info ) {
		var last = useRef( null );
		useEffect(
			function () {
				if ( info.activeId && last.current && last.current !== info.activeId ) {
					var id = info.activeId;
					setTimeout( function () { playSlide( id ); }, 120 );
				}
				last.current = info.activeId;
			},
			[ info.activeId ]
		);
	}

	function CanvasBefore( props ) {
		useAutoPlay( props.info );
		return el( SliderBar, props );
	}

	hooks.addFilter( 'shelfgridbc.nested.canvasBefore', NS, function ( element, info ) {
		if ( info.kind !== 'prime-slider' && info.kind !== 'ps-hero' && info.kind !== 'ps-arch' ) {
			return element;
		}
		return el( CanvasBefore, { info: info } );
	} );

	hooks.addFilter( 'shelfgridbc.nested.canvasAfter', NS, function ( element, info ) {
		if ( info.kind !== 'prime-slider' ) {
			return element;
		}
		return el( SliderChrome, { info: info } );
	} );

	hooks.addFilter(
		'shelfgridbc.blockSettings',
		NS,
		function ( settings, schema ) {
			if ( schema && schema.editor && schema.editor.prime === 'slide' ) {
				var next = Object.assign( {}, settings );
				next.edit = function ( p ) {
					return el( SlideEdit, Object.assign( {}, p, { schema: schema } ) );
				};
				return next;
			}
			return settings;
		},
		20
	);
} )( window.wp, window.shelfgridPS );
