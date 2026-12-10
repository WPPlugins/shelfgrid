/**
 * Carousel — editor only. Built on shelfgrid' nested-elements hooks.
 *
 * The canvas shows one slide at a time (editor.css hides the inactive ones) and
 * mimics the frontend controls: Splide's arrow and pagination markup (same
 * classes), printed only when Arrows / Pagination are on in the block settings,
 * so Splide's theme, carousel.css and the block's Arrows / Pagination style
 * controls style them exactly like on the frontend. Clicking them switches the
 * active slide.
 *
 * Loaded before shelfgrid-bc-editor (see Nested_Carousel_Block::register_assets()).
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.hooks || ! wp.element ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;

	// Splide's own arrow path (splide.min.js), so the icon matches the frontend.
	var ARROW_PATH = 'm15.5 0.932-4.3 4.38 14.5 14.6-14.5 14.5 4.3 4.4 14.6-14.6 4.4-4.3-4.4-4.4-14.6-14.6z';

	function arrow( dir, onClick ) {
		return el(
			'button',
			{
				type: 'button',
				className: 'splide__arrow splide__arrow--' + dir,
				'aria-label': dir === 'prev' ? __( 'Previous slide' ) : __( 'Next slide' ),
				onClick: onClick
			},
			el( 'svg', { xmlns: 'http://www.w3.org/2000/svg', viewBox: '0 0 40 40', width: 40, height: 40, 'aria-hidden': 'true', focusable: 'false' }, el( 'path', { d: ARROW_PATH } ) )
		);
	}

	function stop( fn ) {
		return function ( e ) {
			e.preventDefault();
			fn();
		};
	}

	function CarouselControls( props ) {
		var info = props.info;
		var attrs = info.attributes || {};
		var count = info.children.length;
		var current = Math.max( 0, info.children.indexOf( info.activeId ) );

		function go( i ) {
			if ( count ) {
				info.setActive( info.children[ ( i + count ) % count ] );
			}
		}

		var showArrows = attrs.arrows === 'yes' && count > 1;
		var showDots = attrs.pagination === 'yes' && count > 1;
		// Timer ring / bar fill (carousel.css): nothing autoplays on the canvas, so it is shown three-quarters full.
		var showTimer = attrs.autoplay === 'yes' && attrs.dots_timer !== 'no' && attrs.dots_timer !== '';
		var bars = attrs.pagination_style === 'bars';
		if ( ! showArrows && ! showDots ) {
			return null;
		}
		var dotsClass = 'splide__pagination shelfgrid-nested-carousel-editor-dots' +
			( showTimer ? ' shelfgrid-dot-timer' : '' ) +
			( bars ? ' shelfgrid-pagination--bars' : '' ) +
			( bars && attrs.bars_stretch === 'yes' ? ' shelfgrid-pagination--stretch' : '' );

		return el(
			Fragment,
			null,
			showArrows
				? el(
						'div',
						{ className: 'splide__arrows shelfgrid-nested-carousel-editor-arrows', contentEditable: false },
						arrow( 'prev', stop( function () { go( current - 1 ); } ) ),
						arrow( 'next', stop( function () { go( current + 1 ); } ) )
				  )
				: null,
			showDots
				? el(
						'ul',
						{
							className: dotsClass,
							style: showTimer ? { '--shelfgrid-dot-progress': '270deg', '--shelfgrid-dot-rate': '0.75' } : undefined,
							role: 'tablist',
							contentEditable: false
						},
						info.children.map( function ( id, i ) {
							var active = i === current;
							return el(
								'li',
								{ key: id, role: 'presentation' },
								el( 'button', {
									type: 'button',
									role: 'tab',
									className: 'splide__pagination__page' + ( active ? ' is-active' : '' ),
									'aria-selected': active,
									'aria-label': __( 'Go to slide' ) + ' ' + ( i + 1 ),
									onClick: stop( function () { info.setActive( id ); } )
								} )
							);
						} )
				  )
				: null
		);
	}

	wp.hooks.addFilter( 'shelfgridbc.nested.canvasAfter', 'shelfgrid/carousel', function ( element, info ) {
		if ( info.kind !== 'carousel' ) {
			return element;
		}
		return el( CarouselControls, { key: 'carousel-controls', info: info } );
	} );
} )( window.wp );
