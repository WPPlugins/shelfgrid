<?php
/**
 * Product Frame block: each product hung like a print in a gallery. The photo sits in a white mat
 * inside a thin frame; underneath, a museum-style label: a small "No. 03 · Category" line, the
 * name in a book serif, the price and colour dots. A hairline separates the label from a quiet
 * action row (heart, quick view, "Add to bag"). Centred, lots of air. Grid or carousel. Built on
 * the Product_Card_Kit trait.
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

class Product_Frame_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-product-frame';

	/** Font family every part's Typography defaults to (the title uses SERIF). */
	const PART_FONT = 'Work Sans';

	/** Book serif of the product names. */
	const SERIF = 'Newsreader';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-frame';

	/** Text, accent (sale price, hovers) and muted text (number line, badges, old price) of the default look. */
	const INK    = '#2a2622';
	const ACCENT = '#8a5a3c';
	const MUTED  = '#6e665d';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-frame/product-frame.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-frame';
	}

	public function get_title() {
		return 'Product Frame (ShelfGrid)';
	}

	public function get_icon() {
		return 'format-image';
	}

	public function get_keywords() {
		return [ 'product', 'card', 'minimal', 'gallery', 'frame', 'serif', 'woocommerce', 'shelfgrid' ];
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
				$this->add_kit_image_controls( '4/5', 'contain', [ 'size' ] );
			}
		);

		$this->register_kit_card_controls(
			[ 'show_number', 'show_badges', 'show_category', 'show_swatches', 'show_wishlist', 'show_quickview', 'show_cart' ],
			[ 'show_number' => 'Number Line' ],
			function () {
				$this->add_control( 'label_prefix', [
					'label'     => 'Number Prefix',
					'type'      => Controls::TEXT,
					'default'   => 'No.',
					'separator' => 'before',
					'condition' => [ 'show_number' => 'yes' ],
				] );
			}
		);
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, alignment, label box).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 4, 2, 2 ], [ 40, 16 ] );
		$this->add_general_style_controls();
		$this->add_kit_image_controls( '4/5', 'contain', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per card part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		$this->register_kit_paging_style_controls();
		$this->register_slider_style_controls(
			function () {
				$this->add_arrow_top_control( 36 );
			}
		);

		$this->set_control_defaults(
			[
				'arrow_offset' => [ 'default' => self::px( -56 ), 'tablet_default' => self::px( 6 ) ],
			]
		);

		// Not offered on this block: the 4:5 ratio (Image > Height overrides it), the default quick
		// view template and two-line titles (Title > Line Clamp). Hidden rather than removed, so
		// their defaults still write the CSS.
		foreach ( [ 'image_ratio', 'quickview_template', 'title_lines' ] as $id ) {
			$this->controls[ $id ]['type'] = Controls::HIDDEN;
			unset( $this->controls[ $id ]['condition'] );
		}
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, colour and spacing of the gallery look is a control
	 * default here; product-frame.css keeps behaviour and structure only. Selectors start with
	 * {{WRAPPER}} .shelfgrid-frame, so they outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** Alignment, label box and carousel room, inside General after Gap. */
	protected function add_general_style_controls() {
		$c = self::C;
		$this->add_responsive_control( 'card_align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'toggle'    => false,
			'default'   => 'center',
			'separator' => 'before',
			'options'   => [
				'start'  => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'end'    => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors' => [
				$c                              => 'align-items: {{VALUE}}; text-align: {{VALUE}};',
				$c . ' .shelfgrid-frame__label' => 'align-items: {{VALUE}};',
				$c . ' .shelfgrid-frame__price, ' . $c . ' .shelfgrid-kc__price, ' . $c . ' .shelfgrid-frame__actions' => 'justify-content: {{VALUE}};',
			],
		] );
		$this->add_responsive_control( 'label_padding', [
			'label'          => 'Label Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px', 'em' ],
			'default'        => self::dims( 22, 6, 14, 6 ),
			'mobile_default' => self::dims( 16, 2, 10, 2 ),
			'description'    => 'Space round the text under the print.',
			'selectors'      => [ $c . ' .shelfgrid-frame__label' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'label_gap', [
			'label'      => 'Space Between Lines',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $c . ' .shelfgrid-frame__label' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'track_padding', [
			'label'       => 'Carousel Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'default'     => self::dims( 4, 4, 18, 4 ),
			'description' => 'Room for the print shadows inside the carousel.',
			'condition'   => [ 'layout' => 'slider' ],
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-carousel .splide__track' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Frame (the print: frame line, mat, shadow) ----------------------- */
		$print          = $c . ' .shelfgrid-frame__print';
		$shadows        = [
			'print'  => '0 1px 1px rgba(42, 38, 34, .06), 0 12px 24px -16px rgba(42, 38, 34, .35)',
			'lifted' => '0 1px 1px rgba(42, 38, 34, .06), 0 22px 36px -20px rgba(42, 38, 34, .45)',
			'none'   => 'none',
		];
		$shadow_options = [ 'print' => 'Print', 'lifted' => 'Lifted', 'none' => 'None' ];
		$this->start_controls_section( 'section_frame_style', [ 'label' => 'Frame', 'tab' => Controls::TAB_STYLE ] );
		$this->add_line_border( 'frame_border', $print, self::INK );
		$this->add_control( 'mat_color', [
			'label'     => 'Mat Colour',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $print => 'background: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'mat_size', [
			'label'          => 'Mat Width',
			'type'           => Controls::SLIDER,
			'size_units'     => [ '%', 'px' ],
			'range'          => [ '%' => [ 'min' => 0, 'max' => 16 ], 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'        => [ 'size' => 9, 'unit' => '%' ],
			'mobile_default' => [ 'size' => 7, 'unit' => '%' ],
			'selectors'      => [ $print => 'padding: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'print_style_tabs' );
		$this->start_controls_tab( 'print_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'print_shadow', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'print',
			'options'              => $shadow_options,
			'selectors_dictionary' => $shadows,
			'selectors'            => [ $print => 'box-shadow: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'print_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'print_shadow_hover', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'lifted',
			'options'              => $shadow_options,
			'selectors_dictionary' => $shadows,
			'selectors'            => [ $c . ':hover .shelfgrid-frame__print' => 'box-shadow: {{VALUE}};' ],
		] );
		$this->add_control( 'print_lift', [
			'label'      => 'Lift',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 16 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $c . ':hover .shelfgrid-frame__print' => 'transform: translateY(calc({{SIZE}}{{UNIT}} * -1));' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Image ----------------------------------------------------------- */
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'vh' ],
			'range'       => [ 'px' => [ 'min' => 80, 'max' => 600 ], 'vh' => [ 'min' => 10, 'max' => 80 ] ],
			'description' => 'Empty keeps the 4:5 print.',
			'selectors'   => [ $c . ' .shelfgrid-kc__media' => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( 'contain' );
		$this->add_control( 'image_bevel', [
			'label'       => 'Bevel Line',
			'type'        => Controls::COLOR,
			'default'     => 'rgba(42, 38, 34, .1)',
			'description' => 'Faint line round the photo, like a mat\'s cut edge.',
			'selectors'   => [ $c . ' .shelfgrid-kc__media' => 'outline: 1px solid {{VALUE}};' ],
		] );
		$this->add_control( 'image_blend', [
			'label'       => 'Blend',
			'type'        => Controls::SELECT,
			'inline'      => true,
			'default'     => 'multiply',
			'options'     => [ 'multiply' => 'Multiply', 'normal' => 'Normal' ],
			'description' => 'Multiply lets white photo backgrounds take the mat colour.',
			'selectors'   => [ $c . ' .shelfgrid-kc__media img' => 'mix-blend-mode: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Badges ---------------------------------------------------------- */
		$this->start_controls_section( 'section_badges_style', [ 'label' => 'Badges', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_badges' => 'yes' ] ] );
		$badge = $c . ' .shelfgrid-kc__badge';
		$this->add_control( 'badges_position', [
			'label'                => 'Position',
			'type'                 => Controls::CHOOSE,
			'toggle'               => false,
			'default'              => 'center',
			'options'              => [
				'left'   => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'  => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors_dictionary' => [
				'left'   => 'left: 8px; right: auto; transform: none',
				'center' => 'left: 50%; right: auto; transform: translateX(-50%)',
				'right'  => 'left: auto; right: 8px; transform: none',
			],
			// A row of notes across the top of the mat.
			'selectors'            => [ $c . ' .shelfgrid-kc__badges' => 'flex-direction: row; {{VALUE}};' ],
		] );
		$this->add_control( 'badges_offset', [
			'label'      => 'Top Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__badges' => 'top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'badges_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__badges' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'badge_typo', $badge, [ 'font_size' => [ 'default' => self::px( 10 ) ], 'font_weight' => [ 'default' => '500' ], 'letter_spacing' => [ 'default' => [ 'size' => 0.14, 'unit' => 'em' ] ] ] );
		$this->add_control( 'badge_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $badge => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_sale_color', [
			'label'     => 'Sale Text',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $c . ' .shelfgrid-kc__badge--sale' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ $badge => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 0, 0, 0, 0 ),
			'separator'  => 'before',
			'selectors'  => [ $badge => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'badge_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 0 ),
			'selectors'  => [ $badge => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Number line ("No. 03 · Category") ------------------------------- */
		$this->start_controls_section( 'section_number_style', [ 'label' => 'Number Line', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_number' => 'yes' ] ] );
		$no = $c . ' .shelfgrid-frame__no';
		$this->add_part_typography( 'number_typo', $no, [ 'font_size' => [ 'default' => self::px( 11 ) ], 'letter_spacing' => [ 'default' => [ 'size' => 0.14, 'unit' => 'em' ] ], 'text_transform' => [ 'default' => 'uppercase' ] ] );
		$this->add_control( 'number_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $no => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'title_typo', $c . ' .shelfgrid-kc__title', [
			'font_family' => [ 'default' => self::SERIF ],
			'font_size'   => [ 'default' => self::px( 21 ), 'mobile_default' => self::px( 17 ) ],
			'font_weight' => [ 'default' => '400' ],
			'line_height' => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ],
		] );
		$this->add_responsive_control( 'title_clamp', [
			'label'       => 'Line Clamp',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 6, 'step' => 1 ] ],
			'default'     => [ 'size' => 2, 'unit' => 'px' ],
			'description' => 'Longer titles are cut after this many lines with "…".',
			'selectors'   => [ $c . ' .shelfgrid-kc__title a' => '-webkit-line-clamp: {{SIZE}}; line-clamp: {{SIZE}};' ],
		] );
		$this->add_hover_colors( 'title', $c . ' .shelfgrid-kc__title a', $c . ' .shelfgrid-kc__title a:hover', self::INK, self::ACCENT );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'price_typo', $c . ' .shelfgrid-kc__price', [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '400' ], 'letter_spacing' => [ 'default' => [ 'size' => 0.02, 'unit' => 'em' ] ] ] );
		$this->add_control( 'price_color', [
			'label'     => 'Price',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $c . ' .shelfgrid-kc__price' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_sale_color', [
			'label'     => 'Sale Price',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $c . ' .shelfgrid-kc__price ins' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_color', [
			'label'     => 'Old Price',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $c . ' .shelfgrid-kc__price del' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_row_gap', [
			'label'       => 'Gap to Swatches',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'     => self::px( 12 ),
			'separator'   => 'before',
			'description' => 'Space between the price and the colour dots (6px when they wrap).',
			'selectors'   => [ $c . ' .shelfgrid-frame__price' => 'gap: 6px {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Colour swatches ------------------------------------------------- */
		$this->start_controls_section( 'section_swatches_style', [ 'label' => 'Colour Swatches', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_swatches' => 'yes' ] ] );
		$this->add_control( 'swatch_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 24 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__swatch' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'swatch_ring', [
			'label'     => 'Ring',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0, 0, 0, .15)',
			'selectors' => [ $c . ' .shelfgrid-kc__swatch' => 'box-shadow: inset 0 0 0 1px {{VALUE}};' ],
		] );
		$this->add_part_typography( 'swatch_more_typo', $c . ' .shelfgrid-kc__swatch-more', [ 'font_size' => [ 'default' => self::px( 12 ) ] ] );
		$this->add_control( 'swatch_more_color', [
			'label'     => '"+N" Text',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $c . ' .shelfgrid-kc__swatch-more' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Action row (hairline + heart, quick view, add to cart) ---------- */
		$row = $c . ' .shelfgrid-frame__actions';
		$this->start_controls_section( 'section_actions_style', [
			'label'      => 'Action Row',
			'tab'        => Controls::TAB_STYLE,
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'show_wishlist', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_quickview', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_cart', 'operator' => '===', 'value' => 'yes' ],
				],
			],
		] );
		$this->add_control( 'actions_line_width', [
			'label'      => 'Line Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 4 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [ $row => 'border-top-style: solid; border-top-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'actions_line_color', [
			'label'     => 'Line Colour',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, ' . self::INK . ' 15%, transparent)',
			'selectors' => [ $row => 'border-top-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'actions_space', [
			'label'      => 'Space Above Buttons',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $row => 'padding-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'actions_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $row => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Icons (wishlist / quick view) ----------------------------------- */
		$this->start_controls_section( 'section_icons_style', [
			'label'      => 'Icons',
			'tab'        => Controls::TAB_STYLE,
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'show_wishlist', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_quickview', 'operator' => '===', 'value' => 'yes' ],
				],
			],
		] );
		$icon = $row . ' .shelfgrid-kc__icon';
		$this->add_responsive_control( 'icon_size', [
			'label'          => 'Size',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 24, 'max' => 56 ] ],
			'default'        => self::px( 34 ),
			'mobile_default' => self::px( 30 ),
			'selectors'      => [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_glyph_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 28 ] ],
			'default'    => self::px( 17 ),
			'selectors'  => [ $icon . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_stroke', [
			'label'     => 'Line Weight',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.5, 'max' => 3, 'step' => 0.1 ] ],
			'default'   => [ 'size' => 1.5, 'unit' => 'px' ],
			'selectors' => [ $icon . ' svg' => 'stroke-width: {{SIZE}};' ],
		] );
		$this->start_controls_tabs( 'icon_style_tabs' );
		$this->start_controls_tab( 'icon_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'icon_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $icon => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ $icon => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'icon_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'icon_color_hover', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $icon . ':hover, ' . $icon . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ $icon . ':hover, ' . $icon . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'icon_wish_active', [
			'label'     => 'Wishlisted Heart',
			'type'      => Controls::COLOR,
			'default'   => '#e5484d',
			'separator' => 'before',
			'condition' => [ 'show_wishlist' => 'yes' ],
			'selectors' => [ $row . ' .shelfgrid-kc__wish.is-active' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Add to Cart (text link) ----------------------------------------- */
		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Add to Cart', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes' ] ] );
		$btn = $c . ' .shelfgrid-kc__cart--text';
		$this->add_part_typography( 'cart_typo', $btn, [
			'font_size'      => [ 'default' => self::px( 11 ), 'mobile_default' => self::px( 10 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'line_height'    => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.14, 'unit' => 'em' ], 'mobile_default' => [ 'size' => 0.1, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->start_controls_tabs( 'cart_style_tabs' );
		$this->start_controls_tab( 'cart_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'cart_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $btn . ', ' . $btn . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ $btn . ', ' . $btn . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'cart_color_hover', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $btn . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ $btn . ':hover' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_added', [ 'label' => 'Added' ] );
		$this->add_control( 'cart_added_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#3d7a4f',
			'selectors' => [ $btn . '.added' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_group_control( Group_Controls::BORDER, [ 'name' => 'cart_border', 'label' => 'Border', 'selector' => $btn, 'separator' => 'before' ] );
		$this->add_control( 'cart_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 0 ),
			'selectors'  => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 6, 2, 6, 2 ),
			'selectors'  => [ $btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_space', [
			'label'      => 'Space Before',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $btn => 'margin: 0 0 0 {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_own_row', [
			'label'          => 'Own Row',
			'type'           => Controls::SWITCHER,
			'default'        => '',
			'mobile_default' => 'yes',
			'description'    => 'Puts "Add to cart" on a line of its own above the icons (on by default on phones).',
			'selectors'      => [
				$row => 'flex-wrap: wrap; row-gap: 0;',
				$btn => 'order: -1; flex-basis: 100%; justify-content: center; margin: 0;',
			],
		] );
		$this->add_control( 'cart_gap', [
			'label'      => 'Icon Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 6 ),
			'separator'  => 'before',
			'selectors'  => [ $btn => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 24 ] ],
			'default'    => self::px( 14 ),
			'selectors'  => [ $btn . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$label = '';
		if ( 'yes' === ( $s['show_number'] ?? 'yes' ) ) {
			$terms = 'yes' === $s['show_category'] ? get_the_terms( $product->get_id(), 'product_cat' ) : [];
			$cat   = $terms && ! is_wp_error( $terms ) ? $terms[0]->name : '';
			$label = trim( $s['label_prefix'] . ' ' . sprintf( '%02d', $index + 1 ) ) . ( $cat ? ' · ' . $cat : '' );
		}
		$actions = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s ) . $this->kit_cart_html( $product, $s, 'text' );

		return $this->kit_card_open( $product, 'shelfgrid-frame' )
			. '<div class="shelfgrid-frame__print">' . $this->kit_media_html( $product, $s ) . $this->kit_badges_html( $product, $s ) . '</div>'
			. '<div class="shelfgrid-frame__label shelfgrid-d-flex">'
				. ( '' !== $label ? '<span class="shelfgrid-frame__no">' . esc_html( $label ) . '</span>' : '' )
				. $this->kit_title_html( $product )
				. '<div class="shelfgrid-frame__price shelfgrid-d-flex">' . $this->kit_price_html( $product ) . $this->kit_swatches_html( $product, $s ) . '</div>'
			. '</div>'
			. ( $actions ? '<div class="shelfgrid-frame__actions shelfgrid-d-flex">' . $actions . '</div>' : '' )
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Frame_Block() );
	}
);
