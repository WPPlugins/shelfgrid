<?php
/**
 * Product Glass block: frosted-glass cards that blur whatever is behind them. The block paints
 * no background of its own: put it in a Glass Blob block (drifting colour blobs) inside a coloured
 * or gradient container. Text sits on a darker, more opaque panel so it keeps its contrast
 * whatever is underneath. Visitors who ask for reduced transparency, or whose browser lacks
 * backdrop blur, get solid cards. Glass heart and quick view buttons
 * and a white "Add to cart" bar. Grid or carousel. Built on the Product_Card_Kit trait.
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

class Product_Glass_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-product-glass';

	/** Font family every part's Typography defaults to (Part_Style_Controls). */
	const PART_FONT = 'Figtree';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-glass/product-glass.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-glass';
	}

	public function get_title() {
		return 'Product Glass (ShelfGrid)';
	}

	public function get_icon() {
		return 'cloud';
	}

	public function get_keywords() {
		return [ 'product', 'card', 'glass', 'glassmorphism', 'gradient', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		// No Heading section: put a Heading / Button block next to it (see the Glass Blob block).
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

		$this->register_kit_card_controls( [ 'show_second_image', 'show_badges', 'show_category', 'show_rating', 'show_wishlist', 'show_quickview', 'show_cart' ] );
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, text colour, focus ring), then the card box.
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'slider', [ 4, 2, 1 ], [ 20, 14 ] );
		$this->add_card_style_controls();
		$this->add_kit_image_controls( '1/1', 'contain', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per card part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		$this->register_kit_paging_style_controls();
		$this->register_slider_style_controls(
			function () {
				$this->add_glass_arrow_controls();
			}
		);

		// The glass look for the shared Arrows & Dots and Filter / Pagination controls.
		$this->set_control_defaults(
			[
				'arrow_color'         => [ 'default' => '#ffffff' ],
				'arrow_bg'            => [ 'default' => 'rgba(255, 255, 255, .16)' ],
				'arrow_hover_color'   => [ 'default' => '#ffffff' ],
				'arrow_hover_bg'      => [ 'default' => 'rgba(255, 255, 255, .16)' ],
				'arrow_offset'        => [ 'default' => self::px( -50 ), 'tablet_default' => self::px( 6 ) ],
				'dot_color'           => [ 'default' => 'rgba(255, 255, 255, .4)' ],
				'dot_active_color'    => [ 'default' => '#ffffff' ],
				'filter_color'        => [ 'default' => '#ffffff' ],
				'filter_active_color' => [ 'default' => '#ffffff' ],
				'filter_active_bg'    => [ 'default' => '#ffd36e' ],
				'pagi_color'          => [ 'default' => '#ffffff' ],
				'pagi_active_color'   => [ 'default' => '#ffffff' ],
				'pagi_active_bg'      => [ 'default' => '#ffd36e' ],
			]
		);

		// Not offered on this block: the square ratio (Image > Height overrides it), the default quick
		// view template and two-line titles. Hidden rather than removed, so their defaults still write the CSS.
		foreach ( [ 'image_ratio', 'quickview_template', 'title_lines' ] as $id ) {
			$this->controls[ $id ]['type'] = Controls::HIDDEN;
			unset( $this->controls[ $id ]['condition'] );
		}
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, colour and spacing of the glass look is a control
	 * default here; product-glass.css keeps behaviour and structure only. Selectors start with
	 * {{WRAPPER}} .shelfgrid-glass, so they outrank the shared card kit (assets/card-kit.css).
	 * Text parts default to Figtree.
	 * ------------------------------------------------------------------ */

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-glass';

	/** Accent of the default look (sale price, hovers, rating stars, focus ring). */
	const ACCENT = '#ffd36e';

	/** Muted text of the default look (category, rating count, old price). */
	const MUTED = 'rgba(255, 255, 255, .72)';

	/** Card box controls, inside the General section after Gap. */
	protected function add_card_style_controls() {
		$c = self::C;
		$this->add_control( 'card_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->start_controls_tabs( 'card_style_tabs' );
		$this->start_controls_tab( 'card_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'card_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255, 255, 255, .1)',
			'selectors' => [ $c => 'background-color: {{VALUE}};' ],
		] );
		$this->add_line_border( 'card_border', $c, 'rgba(255, 255, 255, .22)' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'card_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'card_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $c . ':hover' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'card_border_color_hover', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255, 255, 255, .4)',
			'selectors' => [ $c . ':hover' => 'border-color: {{VALUE}};' ],
		] );
		$this->add_control( 'card_lift', [
			'label'      => 'Lift',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 16 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $c . ':hover' => 'transform: translateY(calc({{SIZE}}{{UNIT}} * -1));' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_responsive_control( 'card_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 8, 8, 8, 8 ),
			'separator'  => 'before',
			'selectors'  => [ $c => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_radius', [
			'label'          => 'Radius',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'        => self::px( 24 ),
			'mobile_default' => self::px( 20 ),
			'description'    => 'The text panel follows, 8px smaller.',
			'selectors'      => [
				$c                            => 'border-radius: {{SIZE}}{{UNIT}};',
				$c . ' .shelfgrid-glass__body' => 'border-radius: calc({{SIZE}}{{UNIT}} - 8px);',
			],
		] );
		$this->add_control( 'glass_blur', [
			'label'      => 'Glass Blur',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 24 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $c => '-webkit-backdrop-filter: blur({{SIZE}}{{UNIT}}) saturate(160%); backdrop-filter: blur({{SIZE}}{{UNIT}}) saturate(160%);' ],
		] );
		$this->add_control( 'panel_bg', [
			'label'       => 'Text Panel Background',
			'type'        => Controls::COLOR,
			'default'     => 'rgba(10, 8, 30, .42)',
			'description' => 'The darker panel behind the text.',
			'separator'   => 'before',
			'selectors'   => [ $c . ' .shelfgrid-glass__body' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'panel_padding', [
			'label'      => 'Text Panel Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 14, 12, 12, 12 ),
			'selectors'  => [ $c . ' .shelfgrid-glass__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'panel_space', [
			'label'      => 'Space Above Panel',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $c . ' .shelfgrid-glass__body' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'panel_gap', [
			'label'      => 'Space Between Lines',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $c . ' .shelfgrid-glass__body' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
	}

	/** Glass arrows: vertical position, border, blur (inside Arrows & Dots). */
	protected function add_glass_arrow_controls() {
		$a = '{{WRAPPER}} .shelfgrid-carousel .splide__arrow';
		$this->add_responsive_control( 'arrow_top', [
			'label'       => 'Vertical Position',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%', 'px' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 100 ], 'px' => [ 'min' => 0, 'max' => 600 ] ],
			'default'     => [ 'size' => 36, 'unit' => '%' ],
			'description' => 'From the top of the cards (the middle of the image by default).',
			'selectors'   => [ $a => 'top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_line_border( 'arrow_border', $a, 'rgba(255, 255, 255, .3)' );
		$this->add_control( 'arrow_blur', [
			'label'      => 'Arrow Blur',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 24 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $a => '-webkit-backdrop-filter: blur({{SIZE}}{{UNIT}}); backdrop-filter: blur({{SIZE}}{{UNIT}});' ],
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
			'range'       => [ 'px' => [ 'min' => 80, 'max' => 600 ], 'vh' => [ 'min' => 10, 'max' => 80 ] ],
			'description' => 'Empty keeps the square frame.',
			'selectors'   => [ $c . ' .shelfgrid-kc__media' => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( 'cover' );
		$this->add_control( 'image_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255, 255, 255, .1)',
			'selectors' => [ $c . ' .shelfgrid-kc__media' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'image_ring', [
			'label'     => 'Frame Line',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255, 255, 255, .12)',
			'selectors' => [ $c . ' .shelfgrid-kc__media' => 'box-shadow: inset 0 0 0 1px {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'image_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__media' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'image_inset', [
			'label'       => 'Image Padding',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%', 'px' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'     => [ 'size' => 10, 'unit' => '%' ],
			'description' => 'Space around the product inside its frame.',
			// On the frame, not the photo, so the hover zoom is clipped to this inset (product-glass.css).
			'selectors'   => [
				$c . ' .shelfgrid-kc__media' => 'padding: {{SIZE}}{{UNIT}};',
				$c . ' .shelfgrid-kc__media .shelfgrid-kc__img2' => 'padding: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_control( 'image_zoom', [
			'label'     => 'Hover Zoom',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 1, 'max' => 1.3, 'step' => 0.01 ] ],
			'default'   => [ 'size' => 1.05, 'unit' => 'px' ],
			'selectors' => [ $c . ':hover .shelfgrid-kc__media img' => 'transform: scale({{SIZE}});' ],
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
			'default'    => self::px( 10 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__badges' => 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'badge_typo', $badge, [ 'font_size' => [ 'default' => self::px( 11 ) ] ] );
		$this->add_control( 'badge_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $badge => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_sale_bg', [
			'label'     => 'Sale Background',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, #ff4fa3 75%, transparent)',
			'selectors' => [ $c . ' .shelfgrid-kc__badge--sale' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_hot_bg', [
			'label'     => 'Featured Background',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, #ffd36e 85%, transparent)',
			'selectors' => [ $c . ' .shelfgrid-kc__badge--hot' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_hot_color', [
			'label'     => 'Featured Text',
			'type'      => Controls::COLOR,
			'default'   => '#1a1430',
			'selectors' => [ $c . ' .shelfgrid-kc__badge--hot' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_new_bg', [
			'label'     => 'New Background',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255, 255, 255, .2)',
			'selectors' => [ $c . ' .shelfgrid-kc__badge--new' => 'background: {{VALUE}};' ],
		] );
		$this->add_line_border( 'badge_border', $badge, 'rgba(255, 255, 255, .35)', [ 'separator' => 'before' ] );
		$this->add_control( 'badge_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 5, 11, 5, 11 ),
			'selectors'  => [ $badge => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'badge_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'selectors'  => [ $badge => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'badge_blur', [
			'label'      => 'Blur',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 24 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $badge => '-webkit-backdrop-filter: blur({{SIZE}}{{UNIT}}); backdrop-filter: blur({{SIZE}}{{UNIT}});' ],
		] );
		$this->end_controls_section();

		/* Category -------------------------------------------------------- */
		$this->start_controls_section( 'section_category_style', [ 'label' => 'Category', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_category' => 'yes' ] ] );
		$this->add_part_typography( 'cat_typo', $c . ' .shelfgrid-kc__cat', [ 'font_size' => [ 'default' => self::px( 12 ) ], 'font_weight' => [ 'default' => '500' ] ] );
		$this->add_hover_colors( 'cat', $c . ' .shelfgrid-kc__cat', $c . ' .shelfgrid-kc__cat:hover', self::MUTED, '#ffffff' );
		$this->end_controls_section();

		/* Rating ---------------------------------------------------------- */
		$this->start_controls_section( 'section_rating_style', [ 'label' => 'Rating', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_rating' => 'yes' ] ] );
		$this->add_part_typography( 'rating_typo', $c . ' .shelfgrid-kc__rating', [ 'font_size' => [ 'default' => self::px( 12 ) ] ] );
		$this->add_control( 'rating_star', [
			'label'     => 'Star',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $c . ' .shelfgrid-kc__rating > svg' => 'fill: {{VALUE}};' ],
		] );
		$this->add_control( 'rating_value_color', [
			'label'     => 'Score',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $c . ' .shelfgrid-kc__rating b' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'rating_color', [
			'label'     => 'Count',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $c . ' .shelfgrid-kc__rating' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'title_typo', $c . ' .shelfgrid-kc__title', [ 'font_size' => [ 'default' => self::px( 16 ) ], 'font_weight' => [ 'default' => '600' ] ] );
		$this->add_responsive_control( 'title_clamp', [
			'label'       => 'Line Clamp',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 6, 'step' => 1 ] ],
			'default'     => [ 'size' => 2, 'unit' => 'px' ],
			'description' => 'Longer titles are cut after this many lines with "…".',
			'selectors'   => [ $c . ' .shelfgrid-kc__title a' => '-webkit-line-clamp: {{SIZE}}; line-clamp: {{SIZE}};' ],
		] );
		$this->add_hover_colors( 'title', $c . ' .shelfgrid-kc__title a', $c . ' .shelfgrid-kc__title a:hover', '#ffffff', self::ACCENT );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'price_typo', $c . ' .shelfgrid-kc__price', [ 'font_size' => [ 'default' => self::px( 18 ) ] ] );
		$this->add_control( 'price_color', [
			'label'     => 'Price',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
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
		$this->add_responsive_control( 'price_space', [
			'label'      => 'Space Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 4 ),
			'separator'  => 'before',
			'selectors'  => [ $c . ' .shelfgrid-kc__price' => 'padding-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Short description ----------------------------------------------- */
		$this->start_controls_section( 'section_excerpt_style', [ 'label' => 'Short Description', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_excerpt' => 'yes' ] ] );
		$this->add_part_typography( 'excerpt_typo', $c . ' .shelfgrid-kc__excerpt' );
		$this->add_control( 'excerpt_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $c . ' .shelfgrid-kc__excerpt' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Colour swatches ------------------------------------------------- */
		$this->start_controls_section( 'section_swatches_style', [ 'label' => 'Colour Swatches', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_swatches' => 'yes' ] ] );
		$this->add_control( 'swatch_ring', [
			'label'     => 'Ring',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255, 255, 255, .1)',
			'selectors' => [ $c . ' .shelfgrid-kc__swatch' => 'box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .12), 0 0 0 2px {{VALUE}};' ],
		] );
		$this->add_control( 'swatch_more_color', [
			'label'     => '"+N" Text',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $c . ' .shelfgrid-kc__swatch-more' => 'color: {{VALUE}};' ],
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
		$icon = $c . ' .shelfgrid-glass__icons .shelfgrid-kc__icon';
		$this->add_control( 'icons_offset', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $c . ' .shelfgrid-glass__icons' => 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icons_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $c . ' .shelfgrid-glass__icons' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'icon_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 26, 'max' => 56 ] ],
			'default'    => self::px( 38 ),
			'selectors'  => [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'icon_style_tabs' );
		$this->start_controls_tab( 'icon_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'icon_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $icon => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(18, 13, 46, .38)',
			'selectors' => [ $icon => 'background: {{VALUE}};' ],
		] );
		$this->add_line_border( 'icon_border', $icon, 'rgba(255, 255, 255, .3)' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'icon_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'icon_color_hover', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $icon . ':hover, ' . $icon . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255, 255, 255, .3)',
			'selectors' => [ $icon . ':hover, ' . $icon . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_border_color_hover', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'selectors' => [ $icon . ':hover, ' . $icon . ':focus' => 'border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'icon_blur', [
			'label'      => 'Blur',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 24 ] ],
			'default'    => self::px( 10 ),
			'separator'  => 'before',
			'selectors'  => [ $icon => '-webkit-backdrop-filter: blur({{SIZE}}{{UNIT}}); backdrop-filter: blur({{SIZE}}{{UNIT}});' ],
		] );
		$this->add_control( 'icon_wish_active', [
			'label'     => 'Wishlisted Heart',
			'type'      => Controls::COLOR,
			'default'   => '#ff7ab8',
			'condition' => [ 'show_wishlist' => 'yes' ],
			'selectors' => [ $c . ' .shelfgrid-glass__icons .shelfgrid-kc__wish.is-active' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Add to Cart ----------------------------------------------------- */
		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Add to Cart', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes' ] ] );
		$btn = $c . ' .shelfgrid-kc__cart--pill';
		$this->add_part_typography( 'cart_typo', $btn, [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '600' ], 'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ] ] );
		$this->start_controls_tabs( 'cart_style_tabs' );
		$this->start_controls_tab( 'cart_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'cart_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#1a1430',
			'selectors' => [ $btn . ', ' . $btn . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $btn . ', ' . $btn . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_border_color', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'selectors' => [ $btn => 'border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'cart_color_hover', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#1a1430',
			'selectors' => [ $btn . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $btn . ':hover' => 'background: {{VALUE}}; box-shadow: 0 10px 24px -10px {{VALUE}};' ],
		] );
		$this->add_control( 'cart_border_color_hover', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'selectors' => [ $btn . ':hover' => 'border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_added', [ 'label' => 'Added' ] );
		$this->add_control( 'cart_added_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#0c2a1c',
			'selectors' => [ $btn . '.added' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_added_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#5ee6a8',
			'selectors' => [ $btn . '.added' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_group_control( Group_Controls::BORDER, [ 'name' => 'cart_border', 'label' => 'Border', 'selector' => $btn, 'separator' => 'before' ] );
		$this->add_control( 'cart_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'    => self::px( 999 ),
			'selectors'  => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 30, 'max' => 64 ] ],
			'default'    => self::px( 42 ),
			// The button's flex box rides on its height, which always has a value.
			'selectors'  => [ $btn => 'display: flex; align-items: center; justify-content: center; width: 100%; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 0, 14, 0, 14 ),
			'selectors'  => [ $btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_space', [
			'label'      => 'Space Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $btn => 'margin: {{SIZE}}{{UNIT}} 0 0;' ],
		] );
		$this->add_control( 'cart_gap', [
			'label'      => 'Icon Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $btn => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 28 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $btn . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$icons = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s );

		return $this->kit_card_open( $product, 'shelfgrid-glass' )
			. '<div class="shelfgrid-glass__top">'
				. $this->kit_media_html( $product, $s )
				. $this->kit_badges_html( $product, $s )
				. ( $icons ? '<div class="shelfgrid-glass__icons shelfgrid-d-flex">' . $icons . '</div>' : '' )
			. '</div>'
			. '<div class="shelfgrid-glass__body shelfgrid-d-flex">'
				. '<div class="shelfgrid-glass__meta shelfgrid-d-flex">' . $this->kit_category_html( $product, $s ) . $this->kit_rating_html( $product, $s ) . '</div>'
				. $this->kit_title_html( $product )
				. $this->kit_price_html( $product )
				. $this->kit_cart_html( $product, $s, 'pill' )
			. '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Glass_Block() );
	}
);
