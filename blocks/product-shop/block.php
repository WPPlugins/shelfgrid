<?php
/**
 * Product Shop block: Ecomus POD's shop grid (https://wpecomus.com/pod/shop/, the
 * #ecomus-shop-content product list, card layout 1). Tall photos with rounded corners and a
 * second photo fading in on hover; on hover a row of white square buttons (quick shop, wishlist,
 * compare, quick view) rises over the photo above a dark see-through strip listing the sizes.
 * Below: stars with the review count, title, price, and colour dots that show that colour's
 * variation photo when hovered or picked. Out of stock products get a round "Sold out" mark.
 *
 * With the query's Theme Builder switch on a shop or
 * category page it lists the page's own products with WooCommerce's result count, sorting and
 * pagination (Product_Query), so it serves as a Product Archive template's grid.
 *
 * Quick shop: simple products go straight into the cart (WooCommerce AJAX); products with
 * options open the Quick View popup. Behaviour: assets/js/product-shop.js (colour
 * photos) and assets/js/card-kit.js (wishlist / compare). Built on the Product_Card_Kit trait.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\Block_Base;
use SHELFGRID\Quick_View;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Shop_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE  = 'shelfgrid-product-shop';
	const SCRIPT = 'shelfgrid-product-shop';

	/** Font family every part's Typography defaults to (Part_Style_Controls). */
	const PART_FONT = 'Albert Sans';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-pshop__card';

	/** Accent of the default look (sale price and badge, title hover). */
	const ACCENT = '#db1215';

	const COMPARE_ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M16 3h5v5M21 3l-7 7M8 21H3v-5M3 21l7-7"/></svg>';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-shop/product-shop.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
		wp_register_script( self::SCRIPT, SHELFGRID_URL . 'assets/js/product-shop.js', [], SHELFGRID_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-shop';
	}

	public function get_title() {
		return 'Product Shop (ShelfGrid)';
	}

	public function get_icon() {
		return 'grid-view';
	}

	public function get_keywords() {
		return [ 'product', 'shop', 'archive', 'grid', 'columns', 'sizes', 'swatches', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		// No Heading section: put a Heading block next to it.
		// Products popover (the query + the category filter switch), then Image Size below it.
		$this->register_query_controls(
			12,
			'latest',
			function () {
				$this->add_query_filter_controls();
			},
			function () {
				$this->add_kit_image_controls( '3/4', 'cover', [ 'size' ] );
			}
		);

		$this->register_kit_card_controls(
			[ 'show_sizes', 'show_sold', 'show_compare', 'show_second_image', 'show_rating', 'show_swatches', 'show_wishlist', 'show_quickview', 'show_cart' ],
			[ 'show_sizes' => 'Sizes Strip on Hover', 'show_sold' => '"Sold out" Mark', 'show_compare' => 'Compare Button' ],
			function () {
				$this->add_control( 'sold_text', [ 'label' => 'Sold Out Text', 'type' => Controls::TEXT, 'default' => 'Sold out', 'separator' => 'before', 'condition' => [ 'show_sold' => 'yes' ] ] );
				$this->add_control( 'shop_text', [ 'label' => 'Quick Shop Tooltip', 'type' => Controls::TEXT, 'default' => 'Quick Shop', 'condition' => [ 'show_cart' => 'yes' ] ] );
			}
		);

		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gaps, alignment).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 4, 3, 2 ], [ 30, 15 ] );
		$this->add_general_style_controls();
		$this->add_kit_image_controls( '3/4', 'cover', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per card part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		$this->register_kit_paging_style_controls();
		$this->register_slider_style_controls(
			function () {
				$this->add_arrow_top_control( 50 );
			}
		);

		// Not offered on this block: the 3:4 ratio (Image > Height overrides it), the default quick
		// view template and two-line titles (Title > Line Clamp). Hidden rather than removed, so
		// their defaults still write the CSS.
		foreach ( [ 'image_ratio', 'quickview_template', 'title_lines' ] as $id ) {
			$this->controls[ $id ]['type'] = Controls::HIDDEN;
			unset( $this->controls[ $id ]['condition'] );
		}
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by part. Every size, colour and spacing of the Ecomus look is a control default
	 * here; product-shop.css keeps behaviour and structure only. Card selectors start with
	 * {{WRAPPER}} .shelfgrid-pshop__card, so they outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** Row gap and alignment, inside General after Gap. */
	protected function add_general_style_controls() {
		$c = self::C;
		$this->add_responsive_control( 'row_gap', [
			'label'          => 'Row Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'        => self::px( 42 ),
			'mobile_default' => self::px( 30 ),
			'condition'      => [ 'layout' => 'grid' ],
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-grid' => 'row-gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_align', [
			'label'                => 'Alignment',
			'type'                 => Controls::CHOOSE,
			'toggle'               => false,
			'default'              => 'start',
			'separator'            => 'before',
			'options'              => [
				'start'  => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'end'    => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors_dictionary' => [
				'start'  => 'align-items: flex-start; text-align: start',
				'center' => 'align-items: center; text-align: center',
				'end'    => 'align-items: flex-end; text-align: end',
			],
			'selectors'            => [ $c . ' .shelfgrid-pshop__body' => '{{VALUE}};' ],
		] );
		$this->add_responsive_control( 'body_padding', [
			'label'       => 'Text Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px', 'em' ],
			'default'     => self::dims( 22, 0, 0, 0 ),
			'description' => 'Space round the text under the photo.',
			'selectors'   => [ $c . ' .shelfgrid-pshop__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Image ----------------------------------------------------------- */
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'vh' ],
			'range'       => [ 'px' => [ 'min' => 80, 'max' => 800 ], 'vh' => [ 'min' => 10, 'max' => 90 ] ],
			'description' => 'Empty keeps the 3:4 photo.',
			'selectors'   => [ $c . ' .shelfgrid-kc__media' => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( 'cover' );
		$this->add_control( 'image_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#f2f2f2',
			'selectors' => [ $c . ' .shelfgrid-kc__media' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'image_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $c . ' .shelfgrid-pshop__top, ' . $c . ' .shelfgrid-kc__media' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_zoom', [
			'label'       => 'Hover Zoom',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 1.3, 'step' => 0.01 ] ],
			'default'     => [ 'size' => 1.04, 'unit' => 'px' ],
			'description' => 'Mouse and trackpad only.',
			'selectors'   => [ '@media (hover: hover) ' . $c . ':hover .shelfgrid-kc__media img' => 'transform: scale({{SIZE}});' ],
		] );
		$this->end_controls_section();

		/* Badges ---------------------------------------------------------- */
		$this->start_controls_section( 'section_badges_style', [ 'label' => 'Badges', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_badges' => 'yes' ] ] );
		$badge = $c . ' .shelfgrid-kc__badge';
		$this->add_control( 'badges_offset', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__badges' => 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'badges_gap', [
			'label'          => 'Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'        => self::px( 6 ),
			'mobile_default' => self::px( 4 ),
			'selectors'      => [ $c . ' .shelfgrid-kc__badges' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'badge_typo', $badge, [
			'font_size'      => [ 'default' => self::px( 11 ), 'mobile_default' => self::px( 10 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'line_height'    => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.02, 'unit' => 'em' ] ],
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
			'default'   => self::ACCENT,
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
		$this->add_responsive_control( 'badge_padding', [
			'label'          => 'Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px', 'em' ],
			'default'        => self::dims( 4, 10, 4, 10 ),
			'mobile_default' => self::dims( 3, 7, 3, 7 ),
			'separator'      => 'before',
			'selectors'      => [ $badge => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'badge_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 999 ),
			'selectors'  => [ $badge => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* "Sold out" mark ------------------------------------------------- */
		$this->start_controls_section( 'section_sold_style', [ 'label' => '"Sold out" Mark', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_sold' => 'yes' ] ] );
		$sold = $c . ' .shelfgrid-pshop__sold';
		$this->add_responsive_control( 'sold_size', [
			'label'          => 'Size',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 40, 'max' => 160 ] ],
			'default'        => self::px( 80 ),
			'mobile_default' => self::px( 64 ),
			'selectors'      => [ $sold => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'sold_typo', $sold, [
			'font_size'   => [ 'default' => self::px( 14 ), 'mobile_default' => self::px( 12 ) ],
			'font_weight' => [ 'default' => '500' ],
			'line_height' => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'sold_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#000000',
			'selectors' => [ $sold => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'sold_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $sold => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'sold_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 50 ], 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ $sold => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Hover tray (quick shop, wishlist, compare, quick view) ---------- */
		$this->start_controls_section( 'section_shop_style', [
			'label'      => 'Hover Tray',
			'tab'        => Controls::TAB_STYLE,
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'show_cart', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_wishlist', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_compare', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_quickview', 'operator' => '===', 'value' => 'yes' ],
				],
			],
		] );
		$tray  = $c . ' .shelfgrid-pshop__tray';
		$icon  = $tray . ' .shelfgrid-kc__icon';
		$touch = '@media (hover: none) ';
		$this->add_control( 'tray_offset', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 15 ),
			'selectors'  => [ $tray => 'right: {{SIZE}}{{UNIT}}; bottom: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'tray_offset_sizes', [
			'label'          => 'Offset Above Sizes',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'        => self::px( 48 ),
			'mobile_default' => self::px( 42 ),
			'description'    => 'Bottom offset when the sizes strip shows under the buttons.',
			'condition'      => [ 'show_sizes' => 'yes' ],
			'selectors'      => [ $c . '.has-sizes .shelfgrid-pshop__tray' => 'bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'tray_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $tray => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'tray_btn_size', [
			'label'          => 'Button Size',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 24, 'max' => 64 ] ],
			'default'        => self::px( 42 ),
			'mobile_default' => self::px( 34 ),
			'separator'      => 'before',
			'selectors'      => [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'tray_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 28 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $icon . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'tray_radius', [
			'label'      => 'Button Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 24 ], '%' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => self::px( 3 ),
			'selectors'  => [ $icon => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'tray_shadow', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'soft',
			'options'              => [ 'soft' => 'Soft', 'none' => 'None' ],
			'selectors_dictionary' => [ 'soft' => '0 4px 10px rgba(0, 0, 0, .1)', 'none' => 'none' ],
			'selectors'            => [ $icon => 'box-shadow: {{VALUE}};' ],
		] );
		$this->start_controls_tabs( 'tray_style_tabs' );
		$this->start_controls_tab( 'tray_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'tray_btn_ink', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#000000',
			'selectors' => [ $icon . ', ' . $icon . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'tray_btn', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $icon . ', ' . $icon . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tray_style_hover', [ 'label' => 'Hover' ] );
		$hover = $icon . ':hover, ' . $tray . ' .shelfgrid-pshop__cmp.is-active';
		$this->add_control( 'tray_btn_ink_hover', [
			'label'       => 'Icon',
			'type'        => Controls::COLOR,
			'default'     => '#ffffff',
			'description' => 'Also the chosen compare button.',
			'selectors'   => [ $hover => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'tray_btn_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#000000',
			'selectors' => [ $hover => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_control( 'tray_touch_heading', [ 'label' => 'Touch Screens', 'type' => Controls::HEADING, 'separator' => 'before', 'description' => 'The tray stays visible and the sizes strip gives way to it.' ] );
		$this->add_control( 'tray_touch_offset', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $touch . $tray . ', ' . $c . '.has-sizes .shelfgrid-pshop__top .shelfgrid-pshop__tray' => 'right: {{SIZE}}{{UNIT}}; bottom: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'tray_touch_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $touch . $tray => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'tray_touch_btn_size', [
			'label'      => 'Button Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 64 ] ],
			'default'    => self::px( 34 ),
			'selectors'  => [ $touch . $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Sizes strip ----------------------------------------------------- */
		$this->start_controls_section( 'section_sizes_style', [ 'label' => 'Sizes Strip', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_sizes' => 'yes' ] ] );
		$strip = $c . ' .shelfgrid-pshop__sizes';
		$this->add_part_typography( 'strip_typo', $strip, [
			'font_size'   => [ 'default' => self::px( 12 ) ],
			'font_weight' => [ 'default' => '600' ],
			'line_height' => [ 'default' => [ 'size' => 1.6, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'strip_ink', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $strip => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'strip_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0, 0, 0, .3)',
			'selectors' => [ $strip => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'strip_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 7, 10, 6, 10 ),
			'selectors'  => [ $strip => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'strip_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 15 ),
			'selectors'  => [ $strip => 'gap: 4px {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'strip_out_opacity', [
			'label'       => 'Sold-out Size Opacity',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ] ],
			'default'     => [ 'size' => 0.55, 'unit' => 'px' ],
			'description' => 'Sizes no in-stock variation offers (struck through).',
			'selectors'   => [ $c . ' .shelfgrid-pshop__size.is-out' => 'opacity: {{SIZE}}; text-decoration: line-through;' ],
		] );
		$this->end_controls_section();

		/* Rating ---------------------------------------------------------- */
		$this->start_controls_section( 'section_rating_style', [ 'label' => 'Rating', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_rating' => 'yes' ] ] );
		$rating = $c . ' .shelfgrid-pshop__rating';
		$this->add_part_typography( 'rating_typo', $rating, [
			'font_size'   => [ 'default' => self::px( 13 ) ],
			'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'rating_color', [
			'label'     => 'Count',
			'type'      => Controls::COLOR,
			'default'   => '#545454',
			'selectors' => [ $rating => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'star_color', [
			'label'     => 'Stars',
			'type'      => Controls::COLOR,
			'default'   => '#000000',
			'selectors' => [ $c . ' .shelfgrid-kc__stars-on svg' => 'fill: {{VALUE}};' ],
		] );
		$this->add_control( 'star_off_color', [
			'label'     => 'Empty Stars',
			'type'      => Controls::COLOR,
			'default'   => '#d9d9d9',
			'selectors' => [ $c . ' .shelfgrid-kc__stars-off svg' => 'fill: {{VALUE}};' ],
		] );
		$this->add_control( 'star_size', [
			'label'      => 'Star Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 24 ] ],
			'default'    => self::px( 12 ),
			'separator'  => 'before',
			'selectors'  => [ $c . ' .shelfgrid-kc__rating--stars svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'rating_gap', [
			'label'      => 'Gap to Count',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $rating => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'rating_space', [
			'label'      => 'Space Below',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 9 ),
			'selectors'  => [ $rating => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'title_typo', $c . ' .shelfgrid-kc__title', [
			'font_size'   => [ 'default' => self::px( 16 ), 'mobile_default' => self::px( 14 ) ],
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
		$this->add_hover_colors( 'title', $c . ' .shelfgrid-kc__title a', $c . ' .shelfgrid-kc__title a:hover', '#000000', self::ACCENT );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'price_typo', $c . ' .shelfgrid-kc__price', [
			'font_size'   => [ 'default' => self::px( 14 ) ],
			'font_weight' => [ 'default' => '600' ],
			'line_height' => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'price_color', [
			'label'     => 'Price',
			'type'      => Controls::COLOR,
			'default'   => '#000000',
			'selectors' => [ $c . ' .shelfgrid-kc__price' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'sale_ink', [
			'label'     => 'Sale Price',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $c . ' .shelfgrid-kc__price ins' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_color', [
			'label'     => 'Old Price',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0, 0, 0, .5)',
			'selectors' => [ $c . ' .shelfgrid-kc__price del' => 'color: {{VALUE}}; font-size: 1em; font-weight: inherit;' ],
		] );
		$this->add_control( 'price_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 7 ),
			'separator'  => 'before',
			'selectors'  => [ $c . ' .shelfgrid-kc__price' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'price_space', [
			'label'      => 'Space Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 11 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__price' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Colour dots ----------------------------------------------------- */
		$this->start_controls_section( 'section_swatches_style', [ 'label' => 'Colour Swatches', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_swatches' => 'yes' ] ] );
		$dots = $c . ' .shelfgrid-pshop__dots';
		$dot  = $dots . ' .shelfgrid-pshop__dot';
		$this->add_responsive_control( 'dot_size', [
			'label'          => 'Ring Size',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 10, 'max' => 48 ] ],
			'default'        => self::px( 26 ),
			'mobile_default' => self::px( 20 ),
			'selectors'      => [ $dot . ', ' . $dot . ':hover, ' . $dot . ':focus' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'dot_fill_size', [
			'label'          => 'Colour Size',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 6, 'max' => 40 ] ],
			'default'        => self::px( 20 ),
			'mobile_default' => self::px( 14 ),
			'selectors'      => [ $dot . ' span' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; border-radius: 50%;' ],
		] );
		$this->add_control( 'dot_ring', [
			'label'     => 'Colour Edge',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0, 0, 0, .12)',
			'selectors' => [ $dot . ' span' => 'box-shadow: inset 0 0 0 1px {{VALUE}};' ],
		] );
		$this->add_control( 'dot_active', [
			'label'     => 'Chosen Ring',
			'type'      => Controls::COLOR,
			'default'   => '#000000',
			'selectors' => [ $dot . ':hover, ' . $dot . '.is-active' => 'border-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'dots_gap', [
			'label'          => 'Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'        => self::px( 8 ),
			'mobile_default' => self::px( 4 ),
			'separator'      => 'before',
			'selectors'      => [ $dots => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'dots_space', [
			'label'      => 'Space Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 11 ),
			'selectors'  => [ $dots => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/* ---- Variation data ---- */

	private static function is_colour( \WC_Product_Attribute $attr, \WC_Product $product ) {
		return false !== strpos( str_replace( 'colour', 'color', strtolower( wc_attribute_label( $attr->get_name(), $product ) . ' ' . $attr->get_name() ) ), 'color' );
	}

	/**
	 * Colour and size attributes of a variable product: [ colour attr|null, size attr|null,
	 * in-stock variations by attribute key => value list, first variation photo per colour ].
	 */
	private static function variation_data( \WC_Product $product ) {
		static $cache = [];
		$id = $product->get_id();
		if ( isset( $cache[ $id ] ) ) {
			return $cache[ $id ];
		}
		$colour = null;
		$size   = null;
		foreach ( $product->get_attributes() as $attr ) {
			if ( ! $attr instanceof \WC_Product_Attribute || ! $attr->get_variation() ) {
				continue;
			}
			if ( self::is_colour( $attr, $product ) ) {
				$colour = $colour ?: $attr;
			} else {
				$size = $size ?: $attr;
			}
		}
		$in_stock = [];
		$photos   = [];
		foreach ( $product->get_children() as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation || ! $variation->exists() ) {
				continue;
			}
			$atts = $variation->get_attributes();
			if ( $variation->is_in_stock() && $variation->is_purchasable() ) {
				foreach ( $atts as $key => $value ) {
					$in_stock[ $key ][] = (string) $value; // '' = "any".
				}
			}
			if ( $colour ) {
				$value = (string) ( $atts[ sanitize_title( $colour->get_name() ) ] ?? '' );
				if ( '' !== $value && ! isset( $photos[ $value ] ) && $variation->get_image_id() && (int) $variation->get_image_id() !== (int) $product->get_image_id() ) {
					$photos[ $value ] = (int) $variation->get_image_id();
				}
			}
		}
		$cache[ $id ] = [ $colour, $size, $in_stock, $photos ];
		return $cache[ $id ];
	}

	/** @return array[] [ value as stored on variations, display name, term or null ]. */
	private static function values( \WC_Product_Attribute $attr ) {
		$out = [];
		if ( $attr->is_taxonomy() ) {
			foreach ( $attr->get_terms() ?: [] as $term ) {
				$out[] = [ $term->slug, $term->name, $term ];
			}
		} else {
			foreach ( $attr->get_options() as $option ) {
				$out[] = [ $option, $option, null ];
			}
		}
		return $out;
	}

	/** @return string Sizes strip (escaped), crossed-out values have no variation in stock. */
	private function sizes_html( \WC_Product $product, array $s ) {
		if ( 'yes' !== $s['show_sizes'] || ! $product->is_type( 'variable' ) ) {
			return '';
		}
		list( , $size, $in_stock ) = self::variation_data( $product );
		if ( ! $size ) {
			return '';
		}
		$stock = $in_stock[ sanitize_title( $size->get_name() ) ] ?? [];
		$out   = '';
		foreach ( self::values( $size ) as list( $value, $name ) ) {
			$has  = in_array( '', $stock, true ) || in_array( (string) $value, $stock, true ) || in_array( strtolower( (string) $value ), array_map( 'strtolower', $stock ), true );
			$out .= '<span class="shelfgrid-pshop__size' . ( $has ? '' : ' is-out' ) . '">' . esc_html( $name ) . '</span>';
		}
		return $out ? '<div class="shelfgrid-pshop__sizes shelfgrid-d-flex" aria-label="' . esc_attr( wc_attribute_label( $size->get_name(), $product ) ) . '">' . $out . '</div>' : '';
	}

	/** @return string Colour dots that show their variation photo (escaped). */
	private function colours_html( \WC_Product $product, array $s ) {
		if ( 'yes' !== $s['show_swatches'] || ! $product->is_type( 'variable' ) ) {
			return '';
		}
		list( $colour, , , $photos ) = self::variation_data( $product );
		if ( ! $colour ) {
			return '';
		}
		$out = '';
		foreach ( array_slice( self::values( $colour ), 0, 6 ) as list( $value, $name, $term ) ) {
			$hex = $term ? ( get_term_meta( $term->term_id, 'shelfgrid_swatch_color', true ) ?: ( get_term_meta( $term->term_id, 'color', true ) ?: ( get_term_meta( $term->term_id, 'swatch_color', true ) ?: $term->slug ) ) ) : $value;
			$hex = strtolower( preg_replace( '/[^#a-zA-Z0-9]/', '', (string) $hex ) );
			$img = '';
			if ( isset( $photos[ $value ] ) ) {
				$src = wp_get_attachment_image_src( $photos[ $value ], $s['image_size'] );
				if ( $src ) {
					$img = ' data-src="' . esc_url( $src[0] ) . '" data-srcset="' . esc_attr( (string) wp_get_attachment_image_srcset( $photos[ $value ], $s['image_size'] ) ) . '"';
				}
			}
			$out .= '<button type="button" class="shelfgrid-pshop__dot" aria-label="' . esc_attr( $name ) . '" title="' . esc_attr( $name ) . '" aria-pressed="false"' . $img . '><span style="background-color:' . esc_attr( $hex ) . '"></span></button>';
		}
		return $out ? '<div class="shelfgrid-pshop__dots shelfgrid-d-flex" role="group" aria-label="' . esc_attr( wc_attribute_label( $colour->get_name(), $product ) ) . '">' . $out . '</div>' : '';
	}

	/** @return string Stars + "(N)" (escaped), '' when off or not reviewed. */
	private function rating_html( \WC_Product $product, array $s ) {
		$count = (int) $product->get_rating_count();
		if ( 'yes' !== $s['show_rating'] || ! $count ) {
			return '';
		}
		$avg = (float) $product->get_average_rating();
		$row = str_repeat( self::KC_STAR, 5 );
		/* translators: %s: average rating. */
		$label = sprintf( __( 'Rated %s out of 5', 'shelfgrid' ), number_format( $avg, 2 ) );
		return '<div class="shelfgrid-pshop__rating shelfgrid-d-flex"><span class="shelfgrid-kc__rating shelfgrid-d-inline-flex shelfgrid-kc__rating--stars" role="img" aria-label="' . esc_attr( $label ) . '"><span class="shelfgrid-kc__stars-off shelfgrid-d-inline-flex">' . $row . '</span><span class="shelfgrid-kc__stars-on shelfgrid-d-inline-flex" style="width:' . esc_attr( round( $avg / 5 * 100, 1 ) ) . '%">' . $row . '</span></span><span class="shelfgrid-pshop__count">(' . $count . ')</span></div>';
	}

	/** @return string Quick shop: AJAX add for simple products, the Quick View popup otherwise (escaped). */
	private function shop_html( \WC_Product $product, array $s ) {
		if ( 'yes' !== $s['show_cart'] ) {
			return '';
		}
		if ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) {
			return str_replace( 'data-tip="' . esc_attr( $product->add_to_cart_text() ) . '"', 'data-tip="' . esc_attr( $s['shop_text'] ) . '"', $this->kit_cart_html( $product, $s, 'icon' ) );
		}
		return sprintf(
			'<a class="shelfgrid-kc__icon shelfgrid-pshop__shop" href="%1$s" aria-label="%2$s" data-tip="%3$s"%4$s>%5$s</a>',
			esc_url( $product->get_permalink() ),
			/* translators: %s: product name. */
			esc_attr( sprintf( __( 'Choose options for %s', 'shelfgrid' ), $product->get_name() ) ),
			esc_attr( $s['shop_text'] ),
			\shelfgrid_qv_attrs( $product->get_id(), (int) ( $s['quickview_template'] ?? 0 ) ),
			self::KC_BAG
		);
	}

	private function compare_html( \WC_Product $product, array $s ) {
		if ( 'yes' !== $s['show_compare'] ) {
			return '';
		}
		return sprintf(
			'<button type="button" class="shelfgrid-kc__icon shelfgrid-kc__compare shelfgrid-pshop__cmp" data-product-id="%1$d" aria-pressed="false" aria-label="%2$s" data-tip="%3$s">%4$s</button>',
			(int) $product->get_id(),
			/* translators: %s: product name. */
			esc_attr( sprintf( __( 'Compare %s', 'shelfgrid' ), $product->get_name() ) ),
			esc_attr__( 'Compare', 'shelfgrid' ),
			self::COMPARE_ICON
		);
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$tray  = $this->shop_html( $product, $s ) . $this->kit_wishlist_html( $product, $s ) . $this->compare_html( $product, $s ) . $this->kit_quickview_html( $product, $s );
		$sizes = $this->sizes_html( $product, $s );
		$sold  = 'yes' === $s['show_sold'] && ! $product->is_in_stock() ? '<span class="shelfgrid-pshop__sold shelfgrid-d-flex">' . esc_html( $s['sold_text'] ) . '</span>' : '';
		return $this->kit_card_open( $product, 'shelfgrid-pshop__card' . ( $sizes ? ' has-sizes' : '' ) )
			. '<div class="shelfgrid-pshop__top">'
				. $this->kit_media_html( $product, $s )
				. $this->kit_badges_html( $product, $s )
				. $sold
				. ( $tray ? '<div class="shelfgrid-pshop__tray shelfgrid-d-flex">' . $tray . '</div>' : '' )
				. $sizes
			. '</div>'
			. '<div class="shelfgrid-pshop__body shelfgrid-d-flex">'
				. $this->rating_html( $product, $s )
				. $this->kit_title_html( $product )
				. $this->kit_price_html( $product )
				. $this->colours_html( $product, $s )
			. '</div>'
			. '</div>';
	}

	/** @return string Heading and the cards. */
	protected function kit_layout_html( array $cards, array $s ) {
		if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			wp_enqueue_script( self::SCRIPT );
		}
		return $this->carousel_layout_html( $cards, $s, __( 'Products', 'shelfgrid' ) );
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Shop_Block() );
	}
);
