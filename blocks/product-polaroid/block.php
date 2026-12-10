<?php
/**
 * Product Polaroid block: each product as an instant photo pinned to a board. A white print with
 * the deep bottom border, a strip of washi tape across the top and a slight tilt that changes from
 * card to card; the photo is a touch faded, like a fresh print. On hover (mouse or pen) the print
 * straightens, lifts off the board with a deeper shadow and its colours come up; the wishlist and
 * quick view buttons slide in over the photo (always shown on touch screens). The name is written
 * on the border in a handwritten face, with the price and a round "+" add to cart beside it.
 * Grid or carousel. Built on the Product_Card_Kit trait.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Polaroid_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;
	use \SHELFGRID\Kit_Fx_Controls;

	const STYLE = 'shelfgrid-product-polaroid';

	/** Tilt of each print (degrees), repeating; a fixed list so the page never reshuffles. */
	const TILTS = [ -2.4, 1.8, -1.2, 2.6, -1.9, 1.1, -2.8, 0.9 ];

	/** Angle of each tape strip (degrees). */
	const TAPES = [ -4, 3, -2, 5, -3, 2 ];

	/** Font family every part's Typography defaults to (the title uses HAND). */
	const PART_FONT = 'Karla';

	/** Handwritten face of the names. */
	const HAND = 'Caveat';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-polaroid';

	/** Colours of the default look: ink, accent (price, hovers, sale), muted text, print paper. */
	const INK    = '#2b2622';
	const ACCENT = '#e4533b';
	const MUTED  = '#8a8178';
	const PAPER  = '#fffdf8';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-polaroid/product-polaroid.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-polaroid';
	}

	public function get_title() {
		return 'Product Polaroid (ShelfGrid)';
	}

	public function get_icon() {
		return 'camera';
	}

	public function get_keywords() {
		return [ 'product', 'card', 'polaroid', 'photo', 'print', 'scrapbook', 'handwritten', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		// No Heading section: put a Heading / Button block next to it.
		// Products popover (the query + the category filter switch), then Image Size below it.
		$this->register_query_controls(
			8,
			'latest',
			function () {
				$this->add_query_filter_controls();
			},
			function () {
				$this->add_kit_image_controls( '1/1', 'contain', [ 'size' ] );
			}
		);

		$this->register_kit_card_controls(
			[ 'tilt', 'tape', 'show_second_image', 'show_badges', 'show_category', 'show_wishlist', 'show_quickview', 'show_cart' ],
			[ 'tilt' => 'Tilt', 'tape' => 'Tape' ]
		);
		$this->controls['tilt']['description'] = 'Each print sits at a slight angle, straightening on hover. Visitors who ask for reduced motion get straight prints.';
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, board, room for the tape, hidden ratio).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 4, 2, 1 ], [ 36, 24 ] );
		$this->add_general_style_controls();
		$this->add_kit_image_controls( '1/1', 'contain', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per card part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		$this->register_kit_paging_style_controls();
		$this->register_slider_style_controls(
			function () {
				$this->add_arrow_top_control( 40 );
			}
		);
		$this->set_control_defaults(
			[
				'arrow_offset' => [ 'default' => self::px( -54 ), 'tablet_default' => self::px( 6 ) ],
			]
		);

		$this->fx_hide_kit_controls();
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, colour and spacing of the print look is a control
	 * default here; product-polaroid.css keeps behaviour and structure only (the per-card tilt
	 * from the markup, the tape's shape, the hover straighten, the icon slide-in). Selectors start
	 * with {{WRAPPER}} .shelfgrid-polaroid, so they outrank the shared card kit.
	 * ------------------------------------------------------------------ */

	/** Board and room round the prints, inside General after Gap. */
	protected function add_general_style_controls() {
		$this->add_control( 'board', [
			'label'       => 'Board Colour',
			'type'        => Controls::COLOR,
			'separator'   => 'before',
			'description' => 'Paints a pin-board behind the prints. Empty leaves the page background.',
			'selectors'   => [ '{{WRAPPER}}' => 'background: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'board_padding', [
			'label'      => 'Board Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 32, 28, 32, 28 ),
			'condition'  => [ 'board!' => '' ],
			'selectors'  => [ '{{WRAPPER}}' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'grid_padding', [
			'label'       => 'Grid Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'default'     => self::dims( 18, 6, 12, 6 ),
			'description' => 'Room for the tape and the tilted corners.',
			'condition'   => [ 'layout!' => 'slider' ],
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-grid' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'track_padding', [
			'label'       => 'Carousel Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'default'     => self::dims( 22, 8, 26, 8 ),
			'description' => 'Room for the tape and the tilted corners inside the carousel.',
			'condition'   => [ 'layout' => 'slider' ],
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-carousel .splide__track' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Print (card) ------------------------------------------------------ */
		$shadows = [
			'pinned' => [ 'Pinned', '0 1px 1px rgba(43, 38, 34, .08), 0 8px 18px -10px rgba(43, 38, 34, .45)' ],
			'lifted' => [ 'Lifted', '0 2px 3px rgba(43, 38, 34, .08), 0 34px 46px -22px rgba(43, 38, 34, .55)' ],
			'none'   => [ 'None', 'none' ],
		];
		$this->fx_section( 'section_print_style', 'Print' );
		$this->fx_color( 'print_bg', 'Paper', [ $c => 'background: {{VALUE}};' ], self::PAPER );
		$this->fx_dims( 'print_padding', 'Padding', $c, 'padding', [ 12, 12, 14, 12 ], [ 'description' => 'The white border round the photo.' ] );
		$this->fx_slider( 'print_radius', 'Radius', [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ], 3, 20 );
		$this->fx_tabs(
			'print',
			function () use ( $c, $shadows ) {
				$this->fx_shadow( 'print_shadow', 'Shadow', $c, $shadows, 'pinned' );
			},
			function () use ( $c, $shadows ) {
				$hover = self::HOVER . $c . ':hover';
				$this->fx_shadow( 'print_shadow_hover', 'Shadow', $hover, $shadows, 'lifted' );
				$this->fx_slider( 'print_lift', 'Lift', [ $hover => 'transform: rotate(0deg) translateY(calc({{SIZE}}{{UNIT}} * -1)) scale({{print_scale.SIZE}});' ], 12, 30, [ 'description' => 'The print also straightens.' ] );
				$this->add_control( 'print_scale', [
					'label'   => 'Scale',
					'type'    => Controls::SLIDER,
					'range'   => [ 'px' => [ 'min' => 1, 'max' => 1.1, 'step' => 0.005 ] ],
					'default' => [ 'size' => 1.025, 'unit' => 'px' ],
				] );
			}
		);
		$this->end_controls_section();

		/* Tape ---------------------------------------------------------------- */
		$tape = $c . '.has-tape::before';
		$this->fx_section( 'section_tape_style', 'Tape', [ 'tape' ] );
		$this->fx_color( 'tape_color', 'Colour', [ $tape => 'background: {{VALUE}};' ], 'rgba(246, 222, 160, .78)' );
		$this->fx_slider( 'tape_width', 'Width', [ $tape => 'width: {{SIZE}}{{UNIT}};' ], 92, 200, [ 'range' => [ 'px' => [ 'min' => 30, 'max' => 200 ] ] ] );
		$this->fx_slider( 'tape_height', 'Height', [ $tape => 'height: {{SIZE}}{{UNIT}}; top: calc({{SIZE}}{{UNIT}} / -2);' ], 26, 60, [ 'range' => [ 'px' => [ 'min' => 10, 'max' => 60 ] ], 'description' => 'Half of it sits over the print\'s top edge.' ] );
		$this->fx_shadow( 'tape_shadow', 'Shadow', $tape, [ 'soft' => [ 'Soft', '0 1px 2px rgba(43, 38, 34, .12)' ], 'none' => [ 'None', 'none' ] ], 'soft' );
		$this->end_controls_section();

		/* Image ------------------------------------------------------------- */
		$media = $c . ' .shelfgrid-kc__media';
		$this->fx_section( 'section_image_style', 'Image' );
		$this->fx_image_size_controls( $media, 'square', 'contain' );
		$this->fx_color( 'image_bg', 'Background', [ $media => 'background-color: {{VALUE}};' ], '#efe9df' );
		$this->fx_color( 'image_ring', 'Frame Line', [ $media => 'box-shadow: inset 0 0 0 1px {{VALUE}};' ], 'rgba(43, 38, 34, .06)' );
		$this->fx_slider( 'image_radius', 'Radius', [ $media => 'border-radius: {{SIZE}}{{UNIT}};' ], 1, 20 );
		$this->fx_slider( 'image_inset', 'Image Padding', [ $media . ' img' => 'padding: {{SIZE}}{{UNIT}};' ], [ 'size' => 9, 'unit' => '%' ], 30, [ 'size_units' => [ '%', 'px' ], 'range' => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 60 ] ] ] );
		$this->add_control( 'image_faded', [
			'label'                => 'Faded Print',
			'type'                 => Controls::SELECT,
			'default'              => 'faded',
			'options'              => [ 'faded' => 'Faded (colours come up on hover)', 'none' => 'Full colour' ],
			'selectors_dictionary' => [ 'faded' => 'saturate(.78) sepia(.12) contrast(.96)', 'none' => 'none' ],
			'selectors'            => [ $media . ' img' => 'filter: {{VALUE}};' ],
		] );
		$this->add_control( 'image_zoom', [
			'label'     => 'Hover Zoom',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 1, 'max' => 1.3, 'step' => 0.01 ] ],
			'default'   => [ 'size' => 1.04, 'unit' => 'px' ],
			'selectors' => [ self::HOVER . $c . ':hover .shelfgrid-kc__media img' => 'filter: none; transform: scale({{SIZE}});' ],
		] );
		$this->end_controls_section();

		/* Badges --------------------------------------------------------------- */
		$this->fx_badge_controls(
			$c,
			[
				'top'     => 10,
				'left'    => 10,
				'typo'    => [ 'font_size' => [ 'default' => self::px( 11 ) ], 'font_weight' => [ 'default' => '700' ], 'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ], 'letter_spacing' => [ 'default' => [ 'size' => 0.08, 'unit' => 'em' ] ], 'text_transform' => [ 'default' => 'uppercase' ] ],
				'color'   => '#ffffff',
				'sale_bg' => self::ACCENT,
				'hot_bg'  => '#ff5a36',
				'new_bg'  => '#111111',
				'radius'  => 2,
				'extra'   => function ( $badge ) {
					$this->add_control( 'badge_tilt', [
						'label'      => 'Tilt',
						'type'       => Controls::SLIDER,
						'size_units' => [ 'deg' ],
						'range'      => [ 'deg' => [ 'min' => -15, 'max' => 15 ] ],
						'default'    => [ 'size' => -3, 'unit' => 'deg' ],
						'selectors'  => [ $badge => 'transform: rotate({{SIZE}}{{UNIT}});' ],
					] );
				},
			]
		);

		/* Icons ---------------------------------------------------------------- */
		$this->fx_icon_controls(
			$c,
			[
				'wrap'        => 'shelfgrid-polaroid__icons shelfgrid-d-flex',
				'top'         => 10,
				'right'       => 10,
				'gap'         => 8,
				'size'        => 36,
				'color'       => self::INK,
				'bg'          => 'rgba(255, 253, 248, .94)',
				'color_hover' => self::ACCENT,
				'bg_hover'    => 'rgba(255, 253, 248, .94)',
				'shadow'      => '0 4px 12px -6px rgba(43, 38, 34, .5)',
				'wish'        => '#e5484d',
			]
		);

		/* Caption --------------------------------------------------------------- */
		$cap = $c . ' .shelfgrid-polaroid__caption';
		$this->fx_section( 'section_caption_style', 'Caption' );
		$this->fx_dims( 'caption_padding', 'Padding', $cap, 'padding', [ 14, 4, 2, 4 ] );
		$this->fx_slider( 'caption_gap', 'Gap to Cart', [ $cap => 'gap: {{SIZE}}{{UNIT}};' ], 10, 30 );
		$this->fx_slider( 'words_gap', 'Title to Price', [ $c . ' .shelfgrid-polaroid__words' => 'gap: {{SIZE}}{{UNIT}};' ], 2, 20 );
		$this->add_control( 'meta_gap', [
			'label'       => 'Price to Category',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'     => self::px( 10 ),
			'description' => '2px between the lines when they wrap.',
			'selectors'   => [ $c . ' .shelfgrid-polaroid__meta' => 'gap: 2px {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Title (handwritten) --------------------------------------------------- */
		$this->fx_title_controls(
			$c,
			[
				'typo'  => [ 'font_family' => [ 'default' => self::HAND ], 'font_size' => [ 'default' => self::px( 27 ) ], 'font_weight' => [ 'default' => '600' ], 'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ], 'letter_spacing' => [ 'default' => [ 'size' => 0, 'unit' => 'em' ] ] ],
				'color' => self::INK,
				'hover' => self::ACCENT,
			]
		);

		/* Price ------------------------------------------------------------------ */
		$this->fx_price_controls(
			$c,
			[
				'typo'  => [ 'font_size' => [ 'default' => self::px( 15 ) ], 'font_weight' => [ 'default' => '700' ], 'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ] ],
				'color' => self::ACCENT,
				'sale'  => self::ACCENT,
				'old'   => self::MUTED,
			]
		);

		/* Category ---------------------------------------------------------------- */
		$this->fx_category_controls(
			$c,
			[
				'typo'  => [ 'font_size' => [ 'default' => self::px( 11 ) ], 'font_weight' => [ 'default' => '600' ], 'letter_spacing' => [ 'default' => [ 'size' => 0.14, 'unit' => 'em' ] ], 'text_transform' => [ 'default' => 'uppercase' ] ],
				'color' => self::MUTED,
				'hover' => self::INK,
			]
		);

		/* Add to Cart (round "+") ------------------------------------------------ */
		$this->fx_cart_controls(
			$c,
			[
				'selector'    => '.shelfgrid-kc__cart--round',
				'color'       => self::PAPER,
				'bg'          => self::INK,
				'color_hover' => '#ffffff',
				'bg_hover'    => self::ACCENT,
				'size'        => 40,
				'radius'      => [ 'size' => 50, 'unit' => '%' ],
				'icon'        => 18,
				'extra'       => function ( $btn ) {
					$this->add_part_typography( 'cart_tip_typo', $btn . '[data-tip]::after' );
				},
			]
		);
	}

	/* ---------------------------------------------------------------------
	 * Control builders. The same in the effect cards (Blueprint, Deck, Flip, Marquee, Polaroid,
	 * Reveal); candidates for the shared Part_Style_Controls trait.
	 * ------------------------------------------------------------------ */

	/** Prefix for hover-only rules (mouse and pen), so touch screens never get a stuck hover look. */
	const HOVER = '@media (hover: hover) ';

	/* Part builders: one call per common card part, defaults passed in. ------------------- */

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$icons = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s );
		$style = sprintf(
			'--pl-rot:%sdeg;--pl-tape-rot:%sdeg;',
			'yes' === $s['tilt'] ? self::TILTS[ $index % count( self::TILTS ) ] : 0,
			self::TAPES[ $index % count( self::TAPES ) ]
		);
		$class = 'shelfgrid-polaroid' . ( 'yes' === $s['tape'] ? ' has-tape' : '' );

		return $this->kit_card_open( $product, $class, $style )
			. '<div class="shelfgrid-polaroid__photo">'
				. $this->kit_media_html( $product, $s )
				. $this->kit_badges_html( $product, $s )
				. ( $icons ? '<div class="shelfgrid-polaroid__icons shelfgrid-d-flex">' . $icons . '</div>' : '' )
			. '</div>'
			. '<div class="shelfgrid-polaroid__caption shelfgrid-d-flex">'
				. '<div class="shelfgrid-polaroid__words shelfgrid-d-flex">'
					. $this->kit_title_html( $product )
					. '<div class="shelfgrid-polaroid__meta shelfgrid-d-flex">' . $this->kit_price_html( $product ) . $this->kit_category_html( $product, $s ) . '</div>'
				. '</div>'
				. $this->kit_cart_html( $product, $s, 'round' )
			. '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Polaroid_Block() );
	}
);
