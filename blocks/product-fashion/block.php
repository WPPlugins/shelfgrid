<?php
/**
 * Product Fashion block: XStore's minimal fashion product card
 * (https://xstore.8theme.com/elementor/demos/minimal-fashion02/, the etheme_product_carousel
 * `357aa87`). Hairline-bordered white cards, gap 0, centred text: category, title (Jost),
 * price, then live swatches for every variation attribute (colour dots, size boxes, "+N" for
 * the rest). Picking a colour shows that variation's photo. On hover a black "Quick shop" bar
 * rises over the photo bottom and a heart scales in at the top right; both stay visible on
 * touch screens and on keyboard focus.
 *
 * Three layouts:
 *   grid     the products in columns
 *   slider   the bundled Splide carousel (Carousel_Layout's Carousel + Arrows & Dots sections)
 *   archive  a grid with result count, sorting and pagination. On the shop, product categories,
 *            tags and product search it shows the page's own products (WooCommerce's main
 *            query, its sorting and paging), so it works in a Product Archive template; anywhere
 *            else it pages through its own query (?pg-{id}=2, ?sort-{id}=price).
 *
 * Quick shop opens a Quick View template (Card → Quick View Template); a template set to open
 * as a side panel slides in from the right, like XStore's.
 *
 * Every colour, size, spacing and font of the look is a Style tab control default (by card part);
 * product-fashion.css keeps behaviour and structure only.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\Block_Base;
use SHELFGRID\Quick_View;
use SHELFGRID\Swatches\Swatches;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Fashion_Block extends Block_Base {

	use \SHELFGRID\Product_Query {
		render_block as query_render_block;
	}
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE  = 'shelfgrid-product-fashion';
	const SCRIPT = 'shelfgrid-product-fashion';

	/** Font family every part's Typography defaults to (product names use TITLE_FONT). */
	const PART_FONT = 'DM Sans';

	/** Face of the product names. */
	const TITLE_FONT = 'Jost';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-fs';

	/** Text, muted text and hairline colours of the default look. */
	const INK   = '#222222';
	const MUTED = '#777777';
	const LINE  = '#e1e1e1';

	const CHEVRON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 6 6 6-6 6"/></svg>';

	/** @var array Archive state of the block being rendered: mode (own | main), query, keys. */
	private $archive = [];

	/** @var int Photo of the card's pre-selected colour (its default attribute), 0 = product photo. */
	private $start_photo = 0;

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-fashion/product-fashion.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
		wp_register_script( self::SCRIPT, SHELFGRID_URL . 'assets/js/product-fashion.js', [], SHELFGRID_VERSION, [ 'in_footer' => true ] );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-fashion';
	}

	public function get_title() {
		return 'Product Fashion (ShelfGrid)';
	}

	public function get_icon() {
		return 'grid-view';
	}

	public function get_keywords() {
		return [ 'product', 'fashion', 'xstore', 'grid', 'carousel', 'slider', 'archive', 'shop', 'swatches', 'quick shop', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		// No category filter or kit pagination: the archive layout has its own result count,
		// sorting and pagination (render_kit_collection() is overridden below).
		$this->register_query_controls(
			8,
			'latest',
			null,
			function () {
				$this->add_kit_image_controls( '7/8', 'cover', [ 'size' ] );
			}
		);

		$this->start_controls_section( 'section_archive', [ 'label' => 'Archive', 'condition' => [ 'layout' => 'archive' ] ] );
		$this->add_control( 'archive_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'On the shop, product categories, tags and search this shows the page\'s own products with WooCommerce\'s sorting and paging (products per page: Customize → WooCommerce → Product Catalog). Elsewhere it pages through the query above, Products Per Page at a time.',
		] );
		$this->add_control( 'show_count', [
			'label'   => 'Result Count',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'show_sorting', [
			'label'   => 'Sorting',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'show_pagination', [
			'label'   => 'Pagination',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->end_controls_section();

		$this->register_kit_card_controls(
			[ 'show_badges', 'show_category', 'show_swatches', 'show_wishlist', 'show_quickview' ],
			[],
			function () {
				$this->add_control( 'quick_text', [
					'label'       => 'Quick Shop Text',
					'type'        => Controls::TEXT,
					'default'     => 'Quick shop',
					'separator'   => 'before',
					'description' => 'The bar over the photo. Empty shows the eye only.',
					'condition'   => [ 'show_quickview' => 'yes' ],
				] );
				$this->add_control( 'swatch_attrs', [
					'label'     => 'Swatch Rows',
					'type'      => Controls::SELECT,
					'inline'    => true,
					'default'   => 'all',
					'separator' => 'before',
					'options'   => [ 'all' => 'Every variation attribute', 'color' => 'Colour only' ],
					'condition' => [ 'show_swatches' => 'yes' ],
				] );
				$this->add_control( 'swatch_limit', [
					'label'       => 'Values Shown',
					'type'        => Controls::NUMBER,
					'inline'      => true,
					'default'     => 4,
					'min'         => 1,
					'max'         => 20,
					'description' => 'The rest hide behind "+N" (a click shows them).',
					'condition'   => [ 'show_swatches' => 'yes' ],
				] );
				$this->add_control( 'swatch_photo', [
					'label'       => 'Colour Shows Its Photo',
					'type'        => Controls::SWITCHER,
					'default'     => 'yes',
					'description' => 'Picking a colour swaps the card photo for that variation\'s photo.',
					'condition'   => [ 'show_swatches' => 'yes' ],
				] );
			}
		);

		$this->register_slider_controls();

		// Style tab, first: General (layout, columns, gaps, lines, alignment, card box).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_general_style_controls();
		$this->add_kit_image_controls( '7/8', 'cover', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per card part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();
		$this->register_archive_style_controls();
		// No register_kit_paging_style_controls(): the kit's pagination isn't used (see above).
		$this->register_slider_style_controls(
			function () {
				$this->add_arrow_top_control( 40 );
				$a = '{{WRAPPER}} .shelfgrid-carousel .splide__arrow';
				$this->add_control( 'arrow_stroke', [
					'label'     => 'Icon Stroke',
					'type'      => Controls::SLIDER,
					'range'     => [ 'px' => [ 'min' => 1, 'max' => 4, 'step' => 0.1 ] ],
					'default'   => [ 'size' => 2.5, 'unit' => 'px' ],
					'selectors' => [ $a . ' svg' => 'stroke-width: {{SIZE}};' ],
				] );
				// Arrow Size / Icon Size above aren't responsive; phones get their own values here.
				$this->add_control( 'arrow_size_phone', [
					'label'      => 'Arrow Size on Phones',
					'type'       => Controls::SLIDER,
					'size_units' => [ 'px' ],
					'range'      => [ 'px' => [ 'min' => 20, 'max' => 80 ] ],
					'default'    => self::px( 38 ),
					'separator'  => 'before',
					'selectors'  => [ '@media (max-width: 767px) ' . $a => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
				] );
				$this->add_control( 'arrow_icon_size_phone', [
					'label'      => 'Icon Size on Phones',
					'type'       => Controls::SLIDER,
					'size_units' => [ 'px' ],
					'range'      => [ 'px' => [ 'min' => 8, 'max' => 48 ] ],
					'default'    => self::px( 14 ),
					'selectors'  => [ '@media (max-width: 767px) ' . $a . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
				] );
			}
		);

		$this->set_control_defaults(
			[
				'arrow_size'      => [ 'default' => self::px( 50 ) ],
				'arrow_icon_size' => [ 'default' => self::px( 18 ) ],
				'arrow_offset'    => [ 'default' => self::px( 8 ) ],
				'arrow_color'     => [ 'default' => self::INK ],
				'arrow_bg'        => [ 'default' => '#f2f2f2' ],
				'arrow_hover_color' => [ 'default' => '#ffffff' ],
				'arrow_hover_bg'  => [ 'default' => self::INK ],
				'arrow_radius'    => [ 'default' => [ 'size' => 50, 'unit' => '%' ] ],
			]
		);
		// Focus keeps the normal look (themes colour focused buttons).
		$this->controls['arrow_color']['selectors'] = [ '{{WRAPPER}} .shelfgrid-carousel .splide__arrow, {{WRAPPER}} .shelfgrid-carousel .splide__arrow:focus' => 'color: {{VALUE}};' ];
		$this->controls['arrow_bg']['selectors']    = [ '{{WRAPPER}} .shelfgrid-carousel .splide__arrow, {{WRAPPER}} .shelfgrid-carousel .splide__arrow:focus' => 'background-color: {{VALUE}};' ];

		// Not offered on this block: the 7:8 ratio (Image > Height overrides it), the default quick
		// view template and the kit's Title Lines (Title > Line Clamp replaces it). Hidden rather than
		// removed, so their defaults still write the CSS.
		foreach ( [ 'image_ratio', 'quickview_template', 'title_lines' ] as $id ) {
			$this->controls[ $id ]['type'] = Controls::HIDDEN;
			unset( $this->controls[ $id ]['condition'] );
		}
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by part. Every size, colour and spacing of the XStore look is a control default
	 * here; product-fashion.css keeps behaviour and structure only. Card selectors start with
	 * {{WRAPPER}} .shelfgrid-fs, so they outrank the shared card kit (assets/card-kit.css).
	 * Phones (two narrow columns) use the controls' mobile values.
	 * ------------------------------------------------------------------ */

	/** General: layout, columns, gap, card lines, alignment and the card box. */
	protected function add_general_style_controls() {
		$c = self::C;
		$this->add_control( 'layout', [
			'label'   => 'Layout',
			'type'    => Controls::CHOOSE,
			'inline'  => true,
			'toggle'  => false,
			'default' => 'slider',
			'options' => [
				'grid'    => [ 'title' => 'Grid', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>' ],
				'slider'  => [ 'title' => 'Carousel', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><rect x="6" y="5" width="12" height="14" rx="1.5"/><path d="M3 8v8M21 8v8"/></svg>' ],
				'archive' => [ 'title' => 'Archive (sorting + pagination)', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M3 4h18"/><rect x="3" y="7" width="8" height="6" rx="1"/><rect x="13" y="7" width="8" height="6" rx="1"/><path d="M8 18h2M12 18h2M16 18h0"/></svg>' ],
			],
		] );
		$this->add_responsive_control( 'columns', [
			'label'          => 'Columns',
			'type'           => Controls::NUMBER,
			'inline'         => true,
			'default'        => 4,
			'tablet_default' => 2,
			'mobile_default' => 2,
			'min'            => 1,
			'max'            => 8,
			'selectors'      => [ '{{WRAPPER}}' => '--shelfgrid-cols: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'gap', [
			'label'          => 'Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'        => self::px( 0 ),
			'mobile_default' => self::px( 0 ),
			'selectors'      => [ '{{WRAPPER}}' => '--shelfgrid-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'lines', [
			'label'        => 'Card Lines',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'shared',
			'separator'    => 'before',
			'options'      => [ 'shared' => 'Shared hairlines (gap 0)', 'cards' => 'Border on every card', 'none' => 'None' ],
			'description'  => 'Shared lines suit a gap of 0; with a gap, use a border on every card.',
			'prefix_class' => 'shelfgrid-fs--lines-',
		] );
		$shared = '{{WRAPPER}}.shelfgrid-fs--lines-shared';
		$cards  = '{{WRAPPER}}.shelfgrid-fs--lines-cards';
		// Shared: the grid (or carousel track) draws the top and left edge, each card its right
		// and bottom edge, so neighbouring cards share one line. Width first, colour after it.
		$this->add_control( 'line_width', [
			'label'      => 'Line Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 6 ] ],
			'default'    => self::px( 1 ),
			'condition'  => [ 'lines!' => 'none' ],
			'selectors'  => [
				$shared . ' .shelfgrid-grid, ' . $shared . ' .shelfgrid-carousel .splide__track' => 'border-top: {{SIZE}}{{UNIT}} solid; border-left: {{SIZE}}{{UNIT}} solid;',
				$shared . ' .shelfgrid-fs::after'                                              => 'border-right: {{SIZE}}{{UNIT}} solid; border-bottom: {{SIZE}}{{UNIT}} solid;',
				$cards . ' .shelfgrid-fs::after'                                               => 'border: {{SIZE}}{{UNIT}} solid;',
			],
		] );
		$this->add_control( 'fs_line', [
			'label'     => 'Line Color',
			'type'      => Controls::COLOR,
			'default'   => self::LINE,
			'condition' => [ 'lines!' => 'none' ],
			'selectors' => [
				$shared . ' .shelfgrid-grid, ' . $shared . ' .shelfgrid-carousel .splide__track, ' . $shared . ' .shelfgrid-fs::after, ' . $cards . ' .shelfgrid-fs::after' => 'border-color: {{VALUE}};',
			],
		] );

		$this->add_control( 'fs_align', [
			'label'                => 'Alignment',
			'type'                 => Controls::CHOOSE,
			'inline'               => true,
			'toggle'               => false,
			'default'              => 'center',
			'separator'            => 'before',
			'options'              => [
				'left'   => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'  => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors_dictionary' => [ 'left' => 'start', 'center' => 'center', 'right' => 'end' ],
			'selectors'            => [
				$c                                                         => 'text-align: {{VALUE}};',
				$c . ' .shelfgrid-fs__body, ' . $c . ' .shelfgrid-fs__swatches' => 'align-items: {{VALUE}};',
				$c . ' .shelfgrid-kc__price, ' . $c . ' .shelfgrid-fs__sw-row'  => 'justify-content: {{VALUE}};',
			],
		] );

		$this->add_control( 'card_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'card_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $c => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'card_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'    => self::px( 0 ),
			'selectors'  => [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'fs_body_padding', [
			'label'       => 'Text Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px', 'em' ],
			'default'     => self::dims( 8, 10, 12, 10 ),
			'description' => 'Space round the text under the photo.',
			'selectors'   => [ $c . ' .shelfgrid-fs__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
	}

	/** A "space below / above" slider in px. */
	private function add_space_control( $id, $label, $selector, $property, $size, $max = 40 ) {
		$this->add_control( $id, [
			'label'      => $label,
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => $max ] ],
			'default'    => self::px( $size ),
			'selectors'  => [ $selector => $property . ': {{SIZE}}{{UNIT}};' ],
		] );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Image ----------------------------------------------------------- */
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$media = $c . ' .shelfgrid-kc__media';
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'vh' ],
			'range'       => [ 'px' => [ 'min' => 80, 'max' => 800 ], 'vh' => [ 'min' => 10, 'max' => 90 ] ],
			'description' => 'Empty keeps the 7:8 photo.',
			'selectors'   => [ $media => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( 'cover' );
		$this->add_control( 'image_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $media => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'image_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'    => self::px( 0 ),
			'selectors'  => [ $media => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_zoom', [
			'label'       => 'Zoom on Hover',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 1.2, 'step' => 0.005 ] ],
			'default'     => [ 'size' => 1.03, 'unit' => 'px' ],
			'description' => '1 = none. Cards with a second image show that instead.',
			'selectors'   => [ '@media (hover: hover) ' . $c . ':hover .shelfgrid-kc__media .shelfgrid-kc__img' => 'transform: scale({{SIZE}});' ],
		] );
		$this->end_controls_section();

		/* Badges ---------------------------------------------------------- */
		$this->start_controls_section( 'section_badges_style', [ 'label' => 'Badges', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_badges' => 'yes' ] ] );
		$badges = $c . ' .shelfgrid-kc__badges';
		$badge  = $c . ' .shelfgrid-kc__badge';
		$this->add_control( 'badges_offset', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $badges => 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'badges_gap', [
			'label'          => 'Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'        => self::px( 6 ),
			'selectors'      => [ $badges => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'badge_typo', $badge, [
			'font_size'      => [ 'default' => self::px( 11 ) ],
			'font_weight'    => [ 'default' => '500' ],
			'line_height'    => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.04, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->add_control( 'badge_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $badge => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_sale_bg', [
			'label'     => 'Sale Background',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $c . ' .shelfgrid-kc__badge--sale' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_hot_bg', [
			'label'     => 'Featured Background',
			'type'      => Controls::COLOR,
			'default'   => '#ff5a36',
			'selectors' => [ $c . ' .shelfgrid-kc__badge--hot' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_new_bg', [
			'label'     => 'New Background',
			'type'      => Controls::COLOR,
			'default'   => '#111111',
			'selectors' => [ $c . ' .shelfgrid-kc__badge--new' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 3, 8, 3, 8 ),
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

		/* Wishlist heart (top right) ------------------------------------- */
		$this->start_controls_section( 'section_icons_style', [ 'label' => 'Wishlist Button', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_wishlist' => 'yes' ] ] );
		$row  = $c . ' .shelfgrid-fs__icons';
		$icon = $row . ' .shelfgrid-kc__icon';
		$this->add_control( 'icons_top', [
			'label'      => 'Top Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 5 ),
			'selectors'  => [ $row => 'top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icons_right', [
			'label'      => 'Right Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 7 ),
			'selectors'  => [ $row => 'right: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icons_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 2 ),
			'selectors'  => [ $row => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 60 ] ],
			'default'    => self::px( 30 ),
			'selectors'  => [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_glyph_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 30 ] ],
			'default'    => self::px( 17 ),
			'selectors'  => [ $icon . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ], '%' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ $icon => 'border-radius: {{SIZE}}{{UNIT}};' ],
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
			'selectors' => [ $icon . ', ' . $icon . ':hover, ' . $icon . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'icon_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'icon_color_hover', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $icon . ':hover, ' . $icon . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'icon_style_active', [ 'label' => 'Active' ] );
		$this->add_control( 'icon_color_active', [
			'label'       => 'Icon',
			'type'        => Controls::COLOR,
			'default'     => '#e5484d',
			'description' => 'The wishlisted heart.',
			'selectors'   => [ $icon . '.is-active, ' . $icon . '.is-active:hover' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Quick shop bar (over the photo bottom) -------------------------- */
		$this->start_controls_section( 'section_quick_style', [ 'label' => 'Quick Shop Bar', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_quickview' => 'yes' ] ] );
		$bar = $c . ' .shelfgrid-fs__quick';
		$this->add_control( 'quick_side', [
			'label'      => 'Side Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 7 ),
			'selectors'  => [ $bar => 'right: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'quick_bottom', [
			'label'      => 'Bottom Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 5 ),
			'selectors'  => [ $bar => 'bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'fs_quick_typography', $bar, [
			'font_size'   => [ 'default' => self::px( 15 ), 'mobile_default' => self::px( 14 ) ],
			'font_weight' => [ 'default' => '400' ],
			'line_height' => [ 'default' => [ 'size' => 1.43, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'quick_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 7, 10, 7, 10 ),
			'selectors'  => [ $bar => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'quick_gap', [
			'label'      => 'Icon Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $bar => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'quick_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'em', 'px' ],
			'range'      => [ 'em' => [ 'min' => 0.5, 'max' => 2, 'step' => 0.05 ], 'px' => [ 'min' => 8, 'max' => 30 ] ],
			'default'    => [ 'size' => 1, 'unit' => 'em' ],
			'selectors'  => [ $bar . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'quick_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 0 ),
			'selectors'  => [ $bar => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'quick_style_tabs' );
		$this->start_controls_tab( 'quick_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'fs_bar_ink', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $bar . ', ' . $bar . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'fs_bar', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#000000',
			'selectors' => [ $bar . ', ' . $bar . ':hover, ' . $bar . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'quick_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'quick_color_hover', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $bar . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'quick_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $bar . ':hover' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'quick_opacity_hover', [
			'label'     => 'Opacity',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.3, 'max' => 1, 'step' => 0.05 ] ],
			'default'   => [ 'size' => 0.85, 'unit' => 'px' ],
			'selectors' => [ $bar . ':hover' => 'opacity: {{SIZE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		// Touch screens: the bar shrinks to a round eye at the bottom right, so it doesn't cover the photo.
		$touch = '@media (hover: none) ';
		$this->add_control( 'quick_touch_heading', [ 'label' => 'Touch Screens', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'quick_touch_size', [
			'label'      => 'Button Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 60 ] ],
			'default'    => self::px( 34 ),
			'selectors'  => [ $touch . $bar => 'left: auto; width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; padding: 0;' ],
		] );
		$this->add_control( 'quick_touch_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ], '%' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ $touch . $bar => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Category -------------------------------------------------------- */
		$this->start_controls_section( 'section_cat_style', [ 'label' => 'Category', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_category' => 'yes' ] ] );
		$cat = $c . ' .shelfgrid-kc__cat';
		$this->add_part_typography( 'cat_typo', $cat, [
			'font_size'   => [ 'default' => self::px( 15 ), 'mobile_default' => self::px( 14 ) ],
			'font_weight' => [ 'default' => '400' ],
			'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
		] );
		$this->add_hover_colors( 'cat', $cat, $cat . ':hover', self::MUTED, self::INK );
		$this->add_space_control( 'cat_space', 'Space Below', $cat, 'margin-bottom', 3 );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$title = $c . ' .shelfgrid-kc__title';
		$this->add_part_typography( 'title_typo', $title, [
			'font_family'    => [ 'default' => self::TITLE_FONT ],
			'font_size'      => [ 'default' => self::px( 16 ), 'mobile_default' => self::px( 15 ) ],
			'font_weight'    => [ 'default' => '500' ],
			'line_height'    => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => self::px( 0 ) ],
		] );
		$this->add_responsive_control( 'title_clamp', [
			'label'       => 'Line Clamp',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 6, 'step' => 1 ] ],
			'default'     => [ 'size' => 2, 'unit' => 'px' ],
			'description' => 'Longer titles are cut after this many lines with "…".',
			'selectors'   => [ $title . ' a' => '-webkit-line-clamp: {{SIZE}}; line-clamp: {{SIZE}};' ],
		] );
		$this->add_hover_colors( 'title', $title . ' a', $title . ' a:hover', self::INK, self::MUTED );
		$this->add_space_control( 'title_space', 'Space Below', $title, 'margin-bottom', 5 );
		$this->end_controls_section();

		/* Rating ---------------------------------------------------------- */
		$this->start_controls_section( 'section_rating_style', [ 'label' => 'Rating', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_rating' => 'yes' ] ] );
		$rating = $c . ' .shelfgrid-kc__rating';
		$this->add_control( 'star_size', [
			'label'      => 'Star Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 24 ] ],
			'default'    => self::px( 13 ),
			'selectors'  => [ $rating . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'star_on', [
			'label'     => 'Stars',
			'type'      => Controls::COLOR,
			'default'   => '#f5b301',
			'selectors' => [ $rating . ' .shelfgrid-kc__stars-on svg' => 'fill: {{VALUE}};' ],
		] );
		$this->add_control( 'star_off', [
			'label'     => 'Empty Stars',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(119, 119, 119, 0.4)',
			'selectors' => [ $rating . ' .shelfgrid-kc__stars-off svg' => 'fill: {{VALUE}};' ],
		] );
		$this->add_space_control( 'rating_space', 'Space Below', $rating, 'margin-bottom', 5 );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$price = $c . ' .shelfgrid-kc__price';
		$this->add_part_typography( 'price_typo', $price, [
			'font_size'   => [ 'default' => self::px( 15 ), 'mobile_default' => self::px( 14 ) ],
			'font_weight' => [ 'default' => '400' ],
			'line_height' => [ 'default' => [ 'size' => 1.43, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'price_color', [
			'label'     => 'Price',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $price => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_sale_color', [
			'label'     => 'Sale Price',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $price . ' ins' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_color', [
			'label'     => 'Old Price',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $price . ' del' => 'color: {{VALUE}}; font-size: 1em; font-weight: 400;' ],
		] );
		$this->add_control( 'price_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $price => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_space_control( 'price_space', 'Space Below', $price, 'margin-bottom', 7 );
		$this->end_controls_section();

		/* Swatches -------------------------------------------------------- */
		$this->start_controls_section( 'section_swatches_style', [ 'label' => 'Swatches', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_swatches' => 'yes' ] ] );
		$sws  = $c . ' .shelfgrid-fs__swatches';
		$sw   = $c . ' .shelfgrid-fs__sw';
		$dot  = $c . ' .shelfgrid-fs__sw--dot';
		$box  = $c . ' .shelfgrid-fs__sw--box';
		$more = $c . ' .shelfgrid-fs__sw-more';
		$this->add_space_control( 'sw_space', 'Space Above', $sws, 'margin-top', 6 );
		$this->add_space_control( 'sw_rows_gap', 'Space Between Rows', $sws, 'gap', 8 );
		$this->add_control( 'sw_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $c . ' .shelfgrid-fs__sw-row' => 'column-gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'sw_row_gap', [
			'label'      => 'Gap When Wrapping',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $c . ' .shelfgrid-fs__sw-row' => 'row-gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'fs_sw_size', [
			'label'          => 'Size',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 12, 'max' => 40 ] ],
			'default'        => self::px( 20 ),
			'mobile_default' => self::px( 18 ),
			'selectors'      => [
				$sw  => 'min-width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				$dot => 'width: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_control( 'sw_dot_padding', [
			'label'       => 'Colour Dot Ring Gap',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'     => self::px( 1 ),
			'selectors'   => [ $dot . ', ' . $dot . ':hover, ' . $dot . ':focus' => 'padding: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'sw_box_padding', [
			'label'      => 'Text Box Side Padding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 16 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $box . ', ' . $box . ':hover, ' . $box . ':focus' => 'padding: 0 {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'sw_dot_radius', [
			'label'      => 'Colour Dot Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 50 ], 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ $dot . ', ' . $dot . ':hover, ' . $dot . ':focus, ' . $c . ' .shelfgrid-fs__sw-fill' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'sw_box_radius', [
			'label'      => 'Text Box Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 0 ),
			'selectors'  => [ $box . ', ' . $box . ':hover, ' . $box . ':focus' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'sw_typo', $sw, [
			'font_size'      => [ 'default' => self::px( 10 ) ],
			'font_weight'    => [ 'default' => '400' ],
			'line_height'    => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->add_control( 'sw_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $sw . ', ' . $sw . ':hover, ' . $sw . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'sw_fill', [
			'label'       => 'Dot Without Colour',
			'type'        => Controls::COLOR,
			'default'     => '#dddddd',
			'description' => 'Colour values with no colour set.',
			'selectors'   => [ $c . ' .shelfgrid-fs__sw-fill' => 'background-color: {{VALUE}};' ],
		] );
		$this->start_controls_tabs( 'sw_style_tabs' );
		$this->start_controls_tab( 'sw_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'sw_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $sw . ', ' . $sw . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'sw_border', [
			'label'     => 'Border',
			'type'      => Controls::COLOR,
			'default'   => self::LINE,
			'selectors' => [ $sw . ', ' . $sw . ':focus' => 'border: 1px solid {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'sw_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'sw_color_hover', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $sw . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'sw_border_hover', [
			'label'     => 'Border',
			'type'      => Controls::COLOR,
			'default'   => '#888888',
			'selectors' => [ $sw . ':hover' => 'border: 1px solid {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'sw_style_selected', [ 'label' => 'Selected' ] );
		$this->add_control( 'sw_color_selected', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $sw . '.is-selected' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'fs_sw_active', [
			'label'     => 'Colour Dot Ring',
			'type'      => Controls::COLOR,
			'default'   => '#888888',
			'selectors' => [ $sw . '.is-selected' => 'border-color: {{VALUE}};' ],
		] );
		$this->add_control( 'sw_box_border_selected', [
			'label'     => 'Text Box Border',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $box . '.is-selected' => 'border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'sw_oos_heading', [ 'label' => 'Unavailable Values', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'sw_oos_opacity', [
			'label'     => 'Opacity',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ] ],
			'default'   => [ 'size' => 0.55, 'unit' => 'px' ],
			'selectors' => [ $sw . '.is-oos' => 'opacity: {{SIZE}};' ],
		] );
		$this->add_control( 'sw_oos_line', [
			'label'       => 'Strike on Colour Dots',
			'type'        => Controls::COLOR,
			'default'     => self::INK,
			'description' => 'Text boxes strike in their text colour.',
			'selectors'   => [ $dot . '.is-oos::after' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'sw_more_heading', [ 'label' => '"+N" More', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_part_typography( 'sw_more_typo', $more, [
			'font_size'   => [ 'default' => self::px( 12 ) ],
			'font_weight' => [ 'default' => '400' ],
			'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
		] );
		$this->add_hover_colors( 'sw_more', $more . ', ' . $more . ':focus', $more . ':hover', self::MUTED, self::INK );
		$this->end_controls_section();

		/* Short description ----------------------------------------------- */
		$this->start_controls_section( 'section_excerpt_style', [ 'label' => 'Short Description', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_excerpt' => 'yes' ] ] );
		$excerpt = $c . ' .shelfgrid-kc__excerpt';
		$this->add_part_typography( 'excerpt_typo', $excerpt, [
			'font_size'   => [ 'default' => self::px( 14 ), 'mobile_default' => self::px( 13 ) ],
			'font_weight' => [ 'default' => '400' ],
			'line_height' => [ 'default' => [ 'size' => 1.6, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'excerpt_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $excerpt => 'color: {{VALUE}};' ],
		] );
		$this->add_space_control( 'excerpt_space', 'Space Above', $excerpt, 'margin-top', 4 );
		$this->end_controls_section();

		/* Add to cart (text link with an arrow) --------------------------- */
		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Add to Cart', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes' ] ] );
		$cart = $c . ' .shelfgrid-kc__cart';
		$this->add_space_control( 'cart_space', 'Space Above', $cart, 'margin-top', 8 );
		$this->add_part_typography( 'cart_typo', $cart );
		$this->add_hover_colors( 'cart', $cart, $cart . ':hover', '', '' );
		$this->add_control( 'cart_bg', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'description' => 'Empty keeps the theme\'s button look.',
			'selectors'   => [ $cart => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	/** Toolbar (result count + sorting) and pagination of the archive layout. */
	protected function register_archive_style_controls() {
		$this->start_controls_section( 'section_archive_style', [ 'label' => 'Toolbar & Pagination', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'layout' => 'archive' ] ] );
		$bar    = '{{WRAPPER}} .shelfgrid-fs-toolbar';
		$select = '{{WRAPPER}} .shelfgrid-fs-sort select';
		$this->add_space_control( 'toolbar_space', 'Space Below Toolbar', $bar, 'margin-bottom', 20, 80 );

		$this->add_control( 'count_heading', [ 'label' => 'Result Count', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_count' => 'yes' ] ] );
		$this->add_part_typography( 'count_typo', '{{WRAPPER}} .shelfgrid-fs-count', [
			'font_size'   => [ 'default' => self::px( 15 ), 'mobile_default' => self::px( 14 ) ],
			'font_weight' => [ 'default' => '400' ],
			'line_height' => [ 'default' => [ 'size' => 1.43, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'count_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'condition' => [ 'show_count' => 'yes' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-fs-count' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'sort_heading', [ 'label' => 'Sorting', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_sorting' => 'yes' ] ] );
		$this->add_part_typography( 'sort_typo', $select, [
			'font_size'   => [ 'default' => self::px( 15 ), 'mobile_default' => self::px( 14 ) ],
			'font_weight' => [ 'default' => '400' ],
			'line_height' => [ 'default' => [ 'size' => 1.43, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'sort_width', [
			'label'      => 'Min Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 100, 'max' => 400 ] ],
			'default'    => self::px( 220 ),
			'condition'  => [ 'show_sorting' => 'yes' ],
			'selectors'  => [ $select => 'min-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'sort_height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 28, 'max' => 70 ] ],
			'default'    => self::px( 42 ),
			'condition'  => [ 'show_sorting' => 'yes' ],
			'selectors'  => [ $select => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'sort_padding', [
			'label'       => 'Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'default'     => self::dims( 0, 38, 0, 14 ),
			'description' => 'Leave room on the right for the arrow.',
			'condition'   => [ 'show_sorting' => 'yes' ],
			'selectors'   => [ $select => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'sort_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'condition' => [ 'show_sorting' => 'yes' ],
			'selectors' => [ $select . ', {{WRAPPER}} .shelfgrid-fs-sort svg' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'sort_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'condition' => [ 'show_sorting' => 'yes' ],
			'selectors' => [ $select => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'sort_border', [
			'label'     => 'Border',
			'type'      => Controls::COLOR,
			'default'   => self::LINE,
			'condition' => [ 'show_sorting' => 'yes' ],
			'selectors' => [ $select => 'border: 1px solid {{VALUE}};' ],
		] );
		$this->add_control( 'sort_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 0 ),
			'condition'  => [ 'show_sorting' => 'yes' ],
			'selectors'  => [ $select => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'sort_arrow_size', [
			'label'      => 'Arrow Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 30 ] ],
			'default'    => self::px( 16 ),
			'condition'  => [ 'show_sorting' => 'yes' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-fs-sort svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'sort_arrow_right', [
			'label'      => 'Arrow Right Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 12 ),
			'condition'  => [ 'show_sorting' => 'yes' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-fs-sort svg' => 'right: {{SIZE}}{{UNIT}};' ],
		] );

		$page = '{{WRAPPER}} .shelfgrid-fs-pages li > .page-numbers';
		$this->add_control( 'pages_heading', [ 'label' => 'Pagination', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_pagination' => 'yes' ] ] );
		$this->add_control( 'pagination_align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'inline'    => true,
			'default'   => 'center',
			'options'   => [
				'flex-start' => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center'     => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'flex-end'   => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'condition' => [ 'show_pagination' => 'yes' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-fs-pages ul' => 'justify-content: {{VALUE}};' ],
		] );
		$this->add_space_control( 'pages_space', 'Space Above', '{{WRAPPER}} .shelfgrid-fs-pages', 'margin-top', 36, 100 );
		$this->add_space_control( 'pages_gap', 'Gap', '{{WRAPPER}} .shelfgrid-fs-pages ul', 'gap', 6, 30 );
		$this->add_part_typography( 'pages_typo', $page, [
			'font_size'   => [ 'default' => self::px( 15 ), 'mobile_default' => self::px( 14 ) ],
			'font_weight' => [ 'default' => '400' ],
			'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'page_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 70 ] ],
			'default'    => self::px( 40 ),
			'condition'  => [ 'show_pagination' => 'yes' ],
			'selectors'  => [ $page => 'min-width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'page_padding', [
			'label'      => 'Side Padding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'condition'  => [ 'show_pagination' => 'yes' ],
			'selectors'  => [ $page => 'padding: 0 {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'page_arrow_size', [
			'label'      => 'Arrow Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 30 ] ],
			'default'    => self::px( 16 ),
			'condition'  => [ 'show_pagination' => 'yes' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-fs-pages svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'page_style_tabs', [ 'condition' => [ 'show_pagination' => 'yes' ] ] );
		$this->start_controls_tab( 'page_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'page_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $page => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'page_border', [
			'label'     => 'Border',
			'type'      => Controls::COLOR,
			'default'   => self::LINE,
			'selectors' => [ $page => 'border: 1px solid {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'page_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'page_border_hover', [
			'label'     => 'Border',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-fs-pages li > a.page-numbers:hover' => 'border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'page_style_current', [ 'label' => 'Current' ] );
		$this->add_control( 'page_color_current', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $page . '.current' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'fs_page_active', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $page . '.current' => 'border-color: {{VALUE}}; background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Rendering.
	 * ------------------------------------------------------------------ */

	/**
	 * The archive layout brings its own toolbar and pagination, so the Theme Builder switch's
	 * injected ones are skipped for it.
	 */
	public function render_block( $attributes, $content, $block ) {
		if ( 'archive' === ( $attributes['layout'] ?? '' ) ) {
			return parent::render_block( $attributes, $content, $block );
		}
		return $this->query_render_block( $attributes, $content, $block );
	}

	public function render_kit_collection( array $s ) {
		$this->archive = [];
		if ( 'archive' === $s['layout'] ) {
			$query = $this->archive_query( $s );
		} else {
			$query = $this->build_query( $s );
		}
		// The card kit's AJAX box around everything, so Product Filters can refresh the block
		// (not on a shop / category page in Archive mode: that shows WooCommerce's own query).
		$box   = ! \SHELFGRID_BC\Plugin::is_editor_preview() && 'main' !== ( $this->archive['mode'] ?? '' );
		$open  = $box ? $this->kit_box_open() : '';
		$close = $box ? '</div></div>' : '';
		$out   = $open; // No heading row on this block.
		if ( empty( $query->posts ) ) {
			return $out . $this->toolbar_html( $s, $query ) . '<p class="shelfgrid-kc-empty">' . esc_html( $s['nothing_found'] ) . '</p>' . $close;
		}

		if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			wp_enqueue_script( 'shelfgrid-card-kit' );
			wp_enqueue_script( self::SCRIPT );
			if ( 'yes' === $s['show_cart'] ) {
				wp_enqueue_script( 'wc-add-to-cart' );
			}
		}

		$cards = [];
		$index = 0;
		foreach ( $query->posts as $post ) {
			$product = wc_get_product( $post );
			if ( $product && $product->is_visible() ) {
				$cards[] = $this->card_html( $product, $s, $index++ );
			}
		}
		if ( 'archive' !== $s['layout'] ) {
			return $out . $this->carousel_layout_html( $cards, $s, __( 'Products', 'shelfgrid' ) ) . $close;
		}
		return $out . $this->toolbar_html( $s, $query ) . '<div class="shelfgrid-grid shelfgrid-d-grid">' . implode( '', $cards ) . '</div>' . $this->pagination_html( $s, $query ) . $close;
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$this->start_photo = 0;
		$swatches          = $this->swatch_rows_html( $product, $s );
		$wish              = $this->kit_wishlist_html( $product, $s );
		$quick = '';
		if ( 'yes' === $s['show_quickview'] ) {
			$text  = trim( (string) $s['quick_text'] );
			$quick = sprintf(
				'<a class="shelfgrid-fs__quick" href="%1$s" aria-label="%2$s"%3$s>%4$s%5$s</a>',
				esc_url( $product->get_permalink() ),
				/* translators: %s: product name. */
				esc_attr( sprintf( __( 'Quick shop: %s', 'shelfgrid' ), $product->get_name() ) ),
				\shelfgrid_qv_attrs( $product->get_id(), (int) ( $s['quickview_template'] ?? 0 ) ),
				self::KC_EYE,
				'' !== $text ? '<span>' . esc_html( $text ) . '</span>' : ''
			);
		}

		return $this->kit_card_open( $product, 'shelfgrid-fs' )
			. '<div class="shelfgrid-fs__top">'
				. $this->media_html( $product, $s )
				. $this->kit_badges_html( $product, $s )
				. ( $wish ? '<div class="shelfgrid-fs__icons shelfgrid-d-flex">' . $wish . '</div>' : '' )
				. $quick
			. '</div>'
			. '<div class="shelfgrid-fs__body shelfgrid-d-flex">'
				. $this->kit_category_html( $product, $s )
				. $this->kit_title_html( $product, 'h3' )
				. $this->kit_rating_html( $product, $s, 'stars' )
				. $this->kit_price_html( $product )
				. $swatches
				. $this->kit_excerpt_html( $product, $s )
				. $this->kit_cart_html( $product, $s, 'text' )
			. '</div>'
			. '</div>';
	}

	/**
	 * The kit's photo link; when a pre-selected colour has its own photo, the card opens on that
	 * photo, and the product photo is kept in data-shelfgrid-src(set) for when the colour is unpicked.
	 *
	 * @return string Escaped markup.
	 */
	private function media_html( \WC_Product $product, array $s ) {
		$html = $this->kit_media_html( $product, $s );
		if ( ! $this->start_photo ) {
			return $html;
		}
		$main = (int) $product->get_image_id();
		$img  = wp_get_attachment_image(
			$this->start_photo,
			$s['image_size'],
			false,
			[
				'class'              => 'shelfgrid-kc__img',
				'alt'                => $product->get_name(),
				'data-shelfgrid-src'     => $main ? (string) wp_get_attachment_image_url( $main, $s['image_size'] ) : wc_placeholder_img_src( $s['image_size'] ),
				'data-shelfgrid-srcset'  => $main ? (string) wp_get_attachment_image_srcset( $main, $s['image_size'] ) : '',
			]
		);
		return $img ? (string) preg_replace( '/<img[^>]*class="[^"]*shelfgrid-kc__img(?![\w-])[^"]*"[^>]*>/', $img, $html, 1 ) : $html;
	}

	/* ---- Swatches -------------------------------------------------------- */

	/**
	 * One row per variation attribute: colour dots (or the value's image), else text boxes.
	 * Values no in-stock variation offers are struck through. The product's default attributes
	 * start selected, as on the product page.
	 *
	 * @return string Escaped markup.
	 */
	private function swatch_rows_html( \WC_Product $product, array $s ) {
		if ( 'yes' !== $s['show_swatches'] || ! $product->is_type( 'variable' ) || ! class_exists( Swatches::class ) ) {
			return '';
		}
		$attributes = $product->get_variation_attributes();
		$defaults   = $product->get_default_attributes();
		$limit      = max( 1, (int) $s['swatch_limit'] );
		$in_stock   = $this->in_stock_values( $product );
		$rows       = '';

		foreach ( $attributes as $attribute => $options ) {
			$values = $this->attribute_values( $product, $attribute, $options );
			if ( ! $values ) {
				continue;
			}
			$type = Swatches::type_for( $product, $attribute, $values );
			if ( 'color' === $s['swatch_attrs'] && 'color' !== $type && 'image' !== $type ) {
				continue;
			}
			$key     = 'attribute_' . sanitize_title( $attribute );
			$label   = wc_attribute_label( $attribute, $product );
			$visual  = 'color' === $type || 'image' === $type;
			$default = (string) ( $defaults[ sanitize_title( $attribute ) ] ?? '' );
			$items   = '';
			foreach ( $values as $i => $v ) {
				$classes = [ 'shelfgrid-fs__sw', 'shelfgrid-fs__sw--' . ( $visual ? 'dot' : 'box' ) ];
				if ( $i >= $limit ) {
					$classes[] = 'is-hidden';
				}
				if ( isset( $in_stock[ $key ] ) && ! isset( $in_stock[ $key ]['*'] ) && ! isset( $in_stock[ $key ][ $v['value'] ] ) ) {
					$classes[] = 'is-oos';
				}
				$selected = '' !== $default && $default === (string) $v['value'];
				if ( $selected ) {
					$classes[] = 'is-selected';
				}
				$attrs = '';
				$inner = '<span class="shelfgrid-fs__sw-label">' . esc_html( $v['label'] ) . '</span>';
				if ( $visual ) {
					$image = 'image' === $type || 'yes' === $s['swatch_photo'] ? Swatches::value_image( $product, $attribute, $v ) : 0;
					$color = Swatches::value_color( $product, $attribute, $v );
					if ( 'image' === $type && $image ) {
						$thumb = wp_get_attachment_image_url( $image, 'thumbnail' );
						$inner = '<span class="shelfgrid-fs__sw-fill" style="background-image:url(' . esc_url( $thumb ) . ')"></span><span class="screen-reader-text">' . esc_html( $v['label'] ) . '</span>';
					} else {
						$inner = '<span class="shelfgrid-fs__sw-fill"' . ( $color ? ' style="background-color:' . esc_attr( $color ) . '"' : '' ) . '></span><span class="screen-reader-text">' . esc_html( $v['label'] ) . '</span>';
					}
					if ( $image && 'yes' === $s['swatch_photo'] ) {
						$src = wp_get_attachment_image_src( $image, $s['image_size'] );
						if ( $src && $selected && ! $this->start_photo ) {
							$this->start_photo = (int) $image;
						}
						if ( $src ) {
							$attrs .= ' data-img="' . esc_url( $src[0] ) . '" data-srcset="' . esc_attr( (string) wp_get_attachment_image_srcset( $image, $s['image_size'] ) ) . '"';
						}
					}
					$attrs .= ' title="' . esc_attr( $v['label'] ) . '"';
				}
				$items .= sprintf(
					'<button type="button" class="%1$s" data-value="%2$s" aria-pressed="%3$s"%4$s>%5$s</button>',
					esc_attr( implode( ' ', $classes ) ),
					esc_attr( $v['value'] ),
					$selected ? 'true' : 'false',
					$attrs,
					$inner
				);
			}
			if ( count( $values ) > $limit ) {
				/* translators: %d: number of hidden values. */
				$items .= '<button type="button" class="shelfgrid-fs__sw-more" aria-label="' . esc_attr( sprintf( __( 'Show %d more', 'shelfgrid' ), count( $values ) - $limit ) ) . '">+' . ( count( $values ) - $limit ) . '</button>';
			}
			$rows .= '<div class="shelfgrid-fs__sw-row shelfgrid-d-flex shelfgrid-fs__sw-row--' . ( $visual ? 'dot' : 'box' ) . '" role="group" aria-label="' . esc_attr( $label ) . '" data-attribute="' . esc_attr( $key ) . '">' . $items . '</div>';
		}
		return $rows ? '<div class="shelfgrid-fs__swatches shelfgrid-d-flex">' . $rows . '</div>' : '';
	}

	/** @return array [ [ value, label, term ] ] in WooCommerce's order (as the Swatches module lists them). */
	private function attribute_values( \WC_Product $product, $attribute, array $options ) {
		$out = [];
		if ( taxonomy_exists( $attribute ) ) {
			foreach ( wc_get_product_terms( $product->get_id(), $attribute, [ 'fields' => 'all' ] ) as $term ) {
				if ( in_array( $term->slug, $options, true ) ) {
					$out[] = [ 'value' => $term->slug, 'label' => apply_filters( 'woocommerce_variation_option_name', $term->name, $term, $attribute, $product ), 'term' => $term ]; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
				}
			}
		} else {
			foreach ( $options as $option ) {
				$out[] = [ 'value' => $option, 'label' => apply_filters( 'woocommerce_variation_option_name', $option, null, $attribute, $product ), 'term' => null ]; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			}
		}
		return $out;
	}

	/** @return array attribute_key => [ value => true ] offered by in-stock variations ('*' = any value). */
	private function in_stock_values( \WC_Product $product ) {
		$out = [];
		foreach ( $product->get_children() as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation ) {
				continue;
			}
			foreach ( $variation->get_variation_attributes() as $key => $value ) {
				$out[ $key ] = $out[ $key ] ?? [];
				if ( $variation->is_in_stock() ) {
					$out[ $key ][ '' === $value ? '*' : $value ] = true;
				}
			}
		}
		return $out;
	}

	/* ---- Archive layout -------------------------------------------------- */

	/** @return \WP_Query The page's products on product archives, else the block's own query, paged and sorted. */
	private function archive_query( array $s ) {
		$id   = $this->get_id();
		$main = ! \SHELFGRID_BC\Plugin::is_editor_preview()
			&& class_exists( \SHELFGRID\Theme_Builder\Conditions::class )
			&& \SHELFGRID\Theme_Builder\Conditions::is_product_archive();

		if ( $main ) {
			$this->archive = [ 'mode' => 'main', 'sort_key' => 'orderby', 'page_key' => 'paged' ];
			return $GLOBALS['wp_query'];
		}

		$page_key = 'pg-' . $id;
		$sort_key = 'sort-' . $id;
		$get      = self::page_query_args();
		$paged    = isset( $get[ $page_key ] ) && is_scalar( $get[ $page_key ] ) ? max( 1, absint( $get[ $page_key ] ) ) : 1;
		$sort     = isset( $get[ $sort_key ] ) && is_scalar( $get[ $sort_key ] ) ? sanitize_key( $get[ $sort_key ] ) : '';
		if ( ! isset( $this->sort_options()[ $sort ] ) ) {
			$sort = '';
		}
		$this->archive = [ 'mode' => 'own', 'sort_key' => $sort_key, 'page_key' => $page_key, 'paged' => $paged, 'sort' => $sort ];

		$filter = 'shelfgrid/product_fashion/query_args';
		$paging = static function ( $args ) use ( $paged, $sort ) {
			$args['paged']         = $paged;
			$args['no_found_rows'] = false;
			if ( $sort ) {
				unset( $args['meta_key'] );
				$args = array_merge( $args, self::sort_args( $sort ) );
			}
			return $args;
		};
		add_filter( $filter, $paging, 5 );
		$s['theme_builder'] = '';
		$query              = $this->build_query( $s );
		remove_filter( $filter, $paging, 5 );
		return $query;
	}

	/** @return string[] WooCommerce's sorting choices. */
	private function sort_options() {
		return (array) apply_filters(
			'woocommerce_catalog_orderby', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			[
				'menu_order' => __( 'Default sorting', 'shelfgrid' ),
				'popularity' => __( 'Sort by popularity', 'shelfgrid' ),
				'rating'     => __( 'Sort by average rating', 'shelfgrid' ),
				'date'       => __( 'Sort by latest', 'shelfgrid' ),
				'price'      => __( 'Sort by price: low to high', 'shelfgrid' ),
				'price-desc' => __( 'Sort by price: high to low', 'shelfgrid' ),
			]
		);
	}

	/** @return array WP_Query order arguments for a sorting choice. */
	private static function sort_args( $sort ) {
		switch ( $sort ) {
			case 'price':
			case 'price-desc':
				return [ 'meta_key' => '_price', 'orderby' => [ 'meta_value_num' => 'price' === $sort ? 'ASC' : 'DESC', 'ID' => 'DESC' ] ]; // phpcs:ignore WordPress.DB.SlowDBQuery
			case 'popularity':
				return [ 'meta_key' => 'total_sales', 'orderby' => [ 'meta_value_num' => 'DESC', 'ID' => 'DESC' ] ]; // phpcs:ignore WordPress.DB.SlowDBQuery
			case 'rating':
				return [ 'meta_key' => '_wc_average_rating', 'orderby' => [ 'meta_value_num' => 'DESC', 'ID' => 'DESC' ] ]; // phpcs:ignore WordPress.DB.SlowDBQuery
			case 'menu_order':
				return [ 'orderby' => [ 'menu_order' => 'ASC', 'title' => 'ASC' ] ];
			default:
				return [ 'orderby' => [ 'date' => 'DESC', 'ID' => 'DESC' ] ];
		}
	}

	/** @return string Result count + sorting row (escaped), '' outside the archive layout. */
	private function toolbar_html( array $s, \WP_Query $query ) {
		if ( ! $this->archive || ( 'yes' !== $s['show_count'] && 'yes' !== $s['show_sorting'] ) ) {
			return '';
		}
		$main  = 'main' === $this->archive['mode'];
		$count = '';
		if ( 'yes' === $s['show_count'] ) {
			$total    = (int) $query->found_posts;
			$per_page = (int) $query->get( 'posts_per_page' );
			$current  = max( 1, $main ? (int) get_query_var( 'paged' ) : (int) $this->archive['paged'] );
			if ( 1 === $total ) {
				$text = __( 'Showing the single result', 'shelfgrid' );
			} elseif ( $per_page < 1 || $total <= $per_page ) {
				/* translators: %d: total results */
				$text = sprintf( _n( 'Showing all %d result', 'Showing all %d results', $total, 'shelfgrid' ), $total );
			} else {
				$first = ( $per_page * $current ) - $per_page + 1;
				$last  = min( $total, $per_page * $current );
				/* translators: 1: first result 2: last result 3: total results */
				$text = sprintf( _nx( 'Showing %1$d&ndash;%2$d of %3$d result', 'Showing %1$d&ndash;%2$d of %3$d results', $total, 'with first and last result', 'shelfgrid' ), $first, $last, $total );
			}
			$count = '<p class="shelfgrid-fs-count" role="status">' . wp_kses( $text, [] ) . '</p>';
		}

		$sorting = '';
		if ( 'yes' === $s['show_sorting'] ) {
			$key     = $this->archive['sort_key'];
			$current = $main
				? ( isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : apply_filters( 'woocommerce_default_catalog_orderby', get_option( 'woocommerce_default_catalog_orderby', 'menu_order' ) ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- read-only sort choice; WooCommerce's own filter.
				: ( $this->archive['sort'] ? $this->archive['sort'] : '' );
			$options = '';
			if ( ! $main && '' === $current ) {
				$options .= '<option value="" selected>' . esc_html__( 'Default sorting', 'shelfgrid' ) . '</option>';
			}
			foreach ( $this->sort_options() as $value => $label ) {
				if ( ! $main && 'menu_order' === $value ) {
					continue; // "Default" here is the block's own Order By.
				}
				$options .= '<option value="' . esc_attr( $value ) . '"' . selected( $current, $value, false ) . '>' . esc_html( $label ) . '</option>';
			}
			ob_start();
			wc_query_string_form_fields( $main ? null : self::page_query_args(), [ $key, 'submit', 'paged', 'product-page', $this->archive['page_key'] ] );
			$hidden  = ob_get_clean();
			$sorting = '<form class="shelfgrid-fs-sort" method="get"><label><span class="screen-reader-text">' . esc_html__( 'Shop order', 'shelfgrid' ) . '</span>'
				. '<select name="' . esc_attr( $key ) . '" aria-label="' . esc_attr__( 'Shop order', 'shelfgrid' ) . '">' . $options . '</select>' . self::CHEVRON . '</label>'
				. $hidden . '<noscript><button type="submit">' . esc_html__( 'Apply', 'shelfgrid' ) . '</button></noscript></form>';
		}
		return '<div class="shelfgrid-fs-toolbar shelfgrid-d-flex">' . $count . $sorting . '</div>';
	}

	/** @return string Page links (escaped), '' with one page. */
	private function pagination_html( array $s, \WP_Query $query ) {
		if ( ! $this->archive || 'yes' !== $s['show_pagination'] || $query->max_num_pages < 2 ) {
			return '';
		}
		if ( 'main' === $this->archive['mode'] ) {
			$base    = esc_url_raw( str_replace( 999999999, '%#%', remove_query_arg( 'add-to-cart', get_pagenum_link( 999999999, false ) ) ) );
			$current = max( 1, (int) get_query_var( 'paged' ) );
		} else {
			// The visitor's page (Kit_Ajax's `url` when the block is rendered again over AJAX).
			$page    = \SHELFGRID\Kit_Ajax::$request['url'] ?? '';
			$base    = esc_url_raw( add_query_arg( $this->archive['page_key'], '%#%', $page ? remove_query_arg( $this->archive['page_key'], $page ) : remove_query_arg( $this->archive['page_key'] ) ) );
			$current = (int) $this->archive['paged'];
		}
		$links = paginate_links(
			[
				'base'      => $base,
				'format'    => '',
				'current'   => $current,
				'total'     => (int) $query->max_num_pages,
				'type'      => 'list',
				'end_size'  => 1,
				'mid_size'  => 1,
				'prev_text' => '<span class="screen-reader-text">' . esc_html__( 'Previous', 'shelfgrid' ) . '</span>' . str_replace( '<svg ', '<svg class="is-prev" ', self::CHEVRON ),
				'next_text' => '<span class="screen-reader-text">' . esc_html__( 'Next', 'shelfgrid' ) . '</span>' . self::CHEVRON,
			]
		);
		return $links ? '<nav class="shelfgrid-fs-pages" aria-label="' . esc_attr__( 'Product Pagination', 'shelfgrid' ) . '">' . $links . '</nav>' : '';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Fashion_Block() );
	}
);
