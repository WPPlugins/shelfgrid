<?php
/**
 * Product Split block: a horizontal card for products people compare before they buy. Photo on
 * the left; on the right the category and rating, the name, a short description, up to three key
 * attributes, stock, then the price with "Add to cart", quick view, the heart and Compare. Two
 * cards a row on wide screens, one on narrow ones; on phones a card stacks photo-over-text
 * (General > Stack Photo on Top). Grid or carousel. Built on the Product_Card_Kit trait.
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

class Product_Split_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-product-split';

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'Albert Sans';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-split';

	/** Text, accent, muted text and soft fill (image, icon buttons) of the default look. */
	const INK    = '#0f172a';
	const ACCENT = '#2563eb';
	const MUTED  = '#64748b';
	const SOFT   = '#f1f5f9';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-split/product-split.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-split';
	}

	public function get_title() {
		return 'Product Split (ShelfGrid)';
	}

	public function get_icon() {
		return 'align-pull-left';
	}

	public function get_keywords() {
		return [ 'product', 'card', 'horizontal', 'list', 'details', 'compare', 'specs', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		// No Heading section: put a Heading / Button block next to it.
		// Products popover (the query + the category filter switch), then Image Size below it.
		$this->register_query_controls(
			6,
			'latest',
			function () {
				$this->add_query_filter_controls();
			},
			function () {
				$this->add_kit_image_controls( '4/5', 'contain', [ 'size' ] );
			}
		);

		$this->register_kit_card_controls(
			[ 'show_specs', 'show_stock', 'show_compare', 'show_second_image', 'show_badges', 'show_category', 'show_rating', 'show_excerpt', 'show_wishlist', 'show_quickview', 'show_cart' ],
			[ 'show_specs' => 'Key Attributes', 'show_stock' => 'Stock Status', 'show_compare' => 'Compare' ],
			function () {
				$this->add_control( 'spec_rows', [
					'label'     => 'Attribute Rows',
					'type'      => Controls::NUMBER,
					'inline'    => true,
					'default'   => 3,
					'min'       => 1,
					'max'       => 6,
					'separator' => 'before',
					'condition' => [ 'show_specs' => 'yes' ],
				] );
			}
		);
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, photo column, the card box).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 2, 1, 1 ], [ 20, 12 ] );
		$this->add_general_style_controls();
		$this->add_kit_image_controls( '4/5', 'contain', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per card part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		$this->register_kit_paging_style_controls();
		$this->register_slider_style_controls(
			function () {
				$this->add_arrow_top_control( 50 );
			}
		);

		$this->set_control_defaults(
			[
				'arrow_offset' => [ 'default' => self::px( -54 ), 'tablet_default' => self::px( 6 ) ],
			]
		);

		// Not offered on this block: the 4:5 ratio (the photo fills its column), the default quick
		// view template and two-line titles (Title > Line Clamp). Hidden rather than removed, so
		// their defaults still write the CSS.
		foreach ( [ 'image_ratio', 'quickview_template', 'title_lines' ] as $id ) {
			$this->controls[ $id ]['type'] = Controls::HIDDEN;
			unset( $this->controls[ $id ]['condition'] );
		}
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, colour and spacing of the detail card is a control
	 * default here; product-split.css keeps behaviour and structure only. Selectors start with
	 * {{WRAPPER}} .shelfgrid-split, so they outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** Photo column, card box and text padding, inside General after Gap. */
	protected function add_general_style_controls() {
		$c   = self::C;
		$row = $c . ' .shelfgrid-split__row';
		$this->add_control( 'columns_heading', [ 'label' => 'Photo & Text', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_responsive_control( 'photo_side', [
			'label'      => 'Photo Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%' ],
			'range'      => [ '%' => [ 'min' => 28, 'max' => 55 ] ],
			'default'    => [ 'size' => 40, 'unit' => '%' ],
			'selectors'  => [
				$row                          => 'grid-template-columns: {{SIZE}}% minmax(0, 1fr);',
				// Width AND height, so the ratio can't turn a tall text column into a wider photo.
				$c . ' .shelfgrid-kc__media' => 'width: 100%; height: 100%;',
			],
		] );
		$this->add_responsive_control( 'split_stack', [
			'label'          => 'Stack Photo on Top',
			'type'           => Controls::SWITCHER,
			'default'        => '',
			'mobile_default' => 'yes',
			'description'    => 'One column: the photo above the text (on by default on phones).',
			'selectors'      => [
				$row                          => 'grid-template-columns: minmax(0, 1fr);',
				$c . ' .shelfgrid-kc__media' => 'height: auto;',
			],
		] );
		$this->add_responsive_control( 'row_gap', [
			'label'          => 'Space Between',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'        => self::px( 20 ),
			'mobile_default' => self::px( 12 ),
			'description'    => 'Between the photo and the text.',
			'selectors'      => [ $row => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'body_padding', [
			'label'          => 'Text Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px', 'em' ],
			'default'        => self::dims( 6, 6, 4, 0 ),
			'mobile_default' => self::dims( 0, 4, 4, 4 ),
			'selectors'      => [ $c . ' .shelfgrid-split__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'body_gap', [
			'label'      => 'Space Between Lines',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $c . ' .shelfgrid-split__body' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'card_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->start_controls_tabs( 'card_style_tabs' );
		$this->start_controls_tab( 'card_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'card_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $c => 'background: {{VALUE}};' ],
		] );
		$this->add_line_border( 'card_border', $c, '#e2e8f0' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'card_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'card_border_color_hover', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'default'   => '#cbd5e1',
			'selectors' => [ $c . ':hover' => 'border-color: {{VALUE}};' ],
		] );
		$this->add_control( 'card_shadow_hover', [
			'label'     => 'Shadow',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(15, 23, 42, .35)',
			'selectors' => [ $c . ':hover' => 'box-shadow: 0 16px 36px -24px {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_responsive_control( 'card_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 12, 12, 12, 12 ),
			'separator'  => 'before',
			'selectors'  => [ $c => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ],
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
			'range'       => [ 'px' => [ 'min' => 80, 'max' => 600 ], 'vh' => [ 'min' => 10, 'max' => 80 ] ],
			'description' => 'Empty: the photo fills the card\'s height (4:5 when stacked).',
			'selectors'   => [ $media => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( 'contain' );
		$this->add_control( 'image_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::SOFT,
			'selectors' => [ $media => 'background-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'image_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ $media => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'image_inset', [
			'label'       => 'Image Padding',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%', 'px' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'     => [ 'size' => 8, 'unit' => '%' ],
			'description' => 'Space around the product inside its frame.',
			'selectors'   => [ $media . ' img' => 'padding: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_blend', [
			'label'       => 'Blend',
			'type'        => Controls::SELECT,
			'inline'      => true,
			'default'     => 'multiply',
			'options'     => [ 'multiply' => 'Multiply', 'normal' => 'Normal' ],
			'description' => 'Multiply lets white photo backgrounds take the image background colour.',
			'selectors'   => [ $media . ' img' => 'mix-blend-mode: {{VALUE}};' ],
		] );
		$this->add_control( 'image_zoom', [
			'label'     => 'Hover Zoom',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 1, 'max' => 1.3, 'step' => 0.01 ] ],
			'default'   => [ 'size' => 1.04, 'unit' => 'px' ],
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
		$this->add_part_typography( 'badge_typo', $badge, [ 'font_size' => [ 'default' => self::px( 10 ) ] ] );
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
		$this->add_control( 'badge_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 4, 9, 4, 9 ),
			'separator'  => 'before',
			'selectors'  => [ $badge => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'badge_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $badge => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Category -------------------------------------------------------- */
		$this->start_controls_section( 'section_category_style', [ 'label' => 'Category', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_category' => 'yes' ] ] );
		$this->add_part_typography( 'cat_typo', $c . ' .shelfgrid-kc__cat', [
			'font_size'      => [ 'default' => self::px( 12 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.04, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->add_hover_colors( 'cat', $c . ' .shelfgrid-kc__cat', $c . ' .shelfgrid-kc__cat:hover', self::MUTED, self::ACCENT );
		$this->end_controls_section();

		/* Rating (stars) -------------------------------------------------- */
		$this->start_controls_section( 'section_rating_style', [ 'label' => 'Rating', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_rating' => 'yes' ] ] );
		$this->add_control( 'rating_star_size', [
			'label'      => 'Star Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 24 ] ],
			'default'    => self::px( 13 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__rating--stars svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'rating_star', [
			'label'     => 'Star',
			'type'      => Controls::COLOR,
			'default'   => '#f5b301',
			'selectors' => [ $c . ' .shelfgrid-kc__stars-on svg' => 'fill: {{VALUE}};' ],
		] );
		$this->add_control( 'rating_star_off', [
			'label'     => 'Empty Star',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, ' . self::MUTED . ' 40%, transparent)',
			'selectors' => [ $c . ' .shelfgrid-kc__stars-off svg' => 'fill: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'title_typo', $c . ' .shelfgrid-kc__title', [
			'font_size'      => [ 'default' => self::px( 20 ), 'mobile_default' => self::px( 18 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'line_height'    => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.015, 'unit' => 'em' ] ],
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

		/* Short description ----------------------------------------------- */
		$this->start_controls_section( 'section_excerpt_style', [ 'label' => 'Short Description', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_excerpt' => 'yes' ] ] );
		$this->add_part_typography( 'excerpt_typo', $c . ' .shelfgrid-kc__excerpt', [ 'font_size' => [ 'default' => self::px( 14 ) ], 'line_height' => [ 'default' => [ 'size' => 1.55, 'unit' => 'em' ] ] ] );
		$this->add_control( 'excerpt_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $c . ' .shelfgrid-kc__excerpt' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Key attributes -------------------------------------------------- */
		$this->start_controls_section( 'section_specs_style', [ 'label' => 'Key Attributes', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_specs' => 'yes' ] ] );
		$specs = $c . ' .shelfgrid-kc__specs';
		$this->add_part_typography( 'specs_typo', $specs, [ 'font_size' => [ 'default' => self::px( 12 ) ], 'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ] ] );
		$this->add_control( 'specs_label_color', [
			'label'     => 'Label',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $specs . ' dt' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'specs_value_color', [
			'label'     => 'Value',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $specs . ' dd' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'specs_line_color', [
			'label'       => 'Rule Colour',
			'type'        => Controls::COLOR,
			'default'     => '#eef2f6',
			'separator'   => 'before',
			'description' => 'The lines above and between the rows.',
			'selectors'   => [
				$specs          => 'gap: 0; border-top: 1px solid {{VALUE}};',
				$specs . ' > div' => 'border-bottom: 1px solid {{VALUE}};',
			],
		] );
		$this->add_control( 'specs_row_padding', [
			'label'      => 'Row Padding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $specs . ' > div' => 'padding: {{SIZE}}{{UNIT}} 0;' ],
		] );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'price_typo', $c . ' .shelfgrid-kc__price', [
			'font_size'      => [ 'default' => self::px( 22 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.02, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'price_color', [
			'label'     => 'Price',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $c . ' .shelfgrid-kc__price' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_sale_color', [
			'label'     => 'Sale Price',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $c . ' .shelfgrid-kc__price ins' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_color', [
			'label'     => 'Old Price',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $c . ' .shelfgrid-kc__price del' => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'price_space', [
			'label'       => 'Space Above',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'     => self::px( 4 ),
			'separator'   => 'before',
			'description' => 'Above the price and stock row.',
			'selectors'   => [ $c . ' .shelfgrid-split__price' => 'padding-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Stock status ---------------------------------------------------- */
		$this->start_controls_section( 'section_stock_style', [ 'label' => 'Stock Status', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_stock' => 'yes' ] ] );
		$stock = $c . ' .shelfgrid-kc__stock';
		$this->add_part_typography( 'stock_typo', $stock, [ 'font_size' => [ 'default' => self::px( 12 ) ], 'font_weight' => [ 'default' => '600' ] ] );
		foreach ( [ 'in' => [ 'In Stock', '#1f9d55' ], 'low' => [ 'Low / Backorder', '#d97706' ], 'out' => [ 'Out of Stock', '#dc2626' ] ] as $state => list( $label, $color ) ) {
			$this->add_control( 'stock_' . $state . '_color', [
				'label'     => $label,
				'type'      => Controls::COLOR,
				'default'   => $color,
				'selectors' => [ $stock . '.is-' . $state => 'color: {{VALUE}};' ],
			] );
		}
		$this->end_controls_section();

		/* Buttons row: add to cart, quick view, heart -------------------- */
		$this->start_controls_section( 'section_cart_style', [
			'label'      => 'Add to Cart',
			'tab'        => Controls::TAB_STYLE,
			'condition'  => [ 'show_cart' => 'yes' ],
		] );
		$btn = $c . ' .shelfgrid-kc__cart--pill';
		$this->add_part_typography( 'cart_typo', $btn, [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '600' ], 'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ] ] );
		$this->start_controls_tabs( 'cart_style_tabs' );
		$this->start_controls_tab( 'cart_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'cart_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $btn . ', ' . $btn . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $btn . ', ' . $btn . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'cart_color_hover', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $btn . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $btn . ':hover' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_added', [ 'label' => 'Added' ] );
		$this->add_control( 'cart_added_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#16a34a',
			'selectors' => [ $btn . '.added' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'cart_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'    => self::px( 10 ),
			'separator'  => 'before',
			'selectors'  => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 30, 'max' => 64 ] ],
			'default'    => self::px( 42 ),
			// The button's flex box rides on its height, which always has a value.
			'selectors'  => [ $btn => 'display: inline-flex; flex: 1 1 auto; align-items: center; justify-content: center; margin: 0; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 0, 16, 0, 16 ),
			'selectors'  => [ $btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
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
		$this->add_control( 'buy_gap', [
			'label'       => 'Buttons Gap',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 24 ] ],
			'default'     => self::px( 8 ),
			'separator'   => 'before',
			'description' => 'Between add to cart, quick view and the heart.',
			'selectors'   => [ $c . ' .shelfgrid-split__buy' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Icons (quick view / wishlist, beside the button) ---------------- */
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
		$icon = $c . ' .shelfgrid-split__buy .shelfgrid-kc__icon';
		$this->add_responsive_control( 'icon_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 60 ] ],
			'default'    => self::px( 42 ),
			'selectors'  => [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_glyph_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 28 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ $icon . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ], '%' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => self::px( 10 ),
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
			'default'   => self::SOFT,
			'selectors' => [ $icon => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'icon_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'icon_color_hover', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $icon . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#e2e8f0',
			'selectors' => [ $icon . ':hover' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'icon_wish_active', [
			'label'     => 'Wishlisted Heart',
			'type'      => Controls::COLOR,
			'default'   => '#e5484d',
			'separator' => 'before',
			'condition' => [ 'show_wishlist' => 'yes' ],
			'selectors' => [ $c . ' .shelfgrid-split__buy .shelfgrid-kc__wish.is-active' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Compare --------------------------------------------------------- */
		$this->start_controls_section( 'section_compare_style', [ 'label' => 'Compare', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_compare' => 'yes' ] ] );
		$cmp = $c . ' .shelfgrid-kc__compare';
		$this->add_part_typography( 'compare_typo', $cmp, [ 'font_size' => [ 'default' => self::px( 12 ) ], 'font_weight' => [ 'default' => '600' ] ] );
		$this->add_hover_colors( 'compare', $cmp . ', ' . $cmp . ':focus', $cmp . ':hover, ' . $cmp . '.is-active', self::MUTED, self::INK );
		$this->add_control( 'compare_check', [
			'label'     => 'Ticked Box',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $cmp . '.is-active .shelfgrid-kc__compare-box' => 'border-color: {{VALUE}}; background: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$s['excerpt_words'] = min( (int) $s['excerpt_words'], 22 );
		$buy                = $this->kit_cart_html( $product, $s, 'pill' ) . $this->kit_quickview_html( $product, $s ) . $this->kit_wishlist_html( $product, $s );

		// The card root is the size container, so the two-column grid lives on an inner row.
		return $this->kit_card_open( $product, 'shelfgrid-split' )
			. '<div class="shelfgrid-split__row shelfgrid-d-grid">'
			. '<div class="shelfgrid-split__photo">' . $this->kit_media_html( $product, $s ) . $this->kit_badges_html( $product, $s ) . '</div>'
			. '<div class="shelfgrid-split__body shelfgrid-d-flex">'
				. '<div class="shelfgrid-split__meta shelfgrid-d-flex">' . $this->kit_category_html( $product, $s ) . $this->kit_rating_html( $product, $s, 'stars' ) . '</div>'
				. $this->kit_title_html( $product )
				. $this->kit_excerpt_html( $product, $s )
				. ( 'yes' === $s['show_specs'] ? $this->kit_specs_html( $product, (int) $s['spec_rows'] ) : '' )
				. '<div class="shelfgrid-split__price shelfgrid-d-flex">' . $this->kit_price_html( $product ) . ( 'yes' === $s['show_stock'] ? $this->kit_stock_status_html( $product ) : '' ) . '</div>'
				. ( $buy ? '<div class="shelfgrid-split__buy shelfgrid-d-flex">' . $buy . '</div>' : '' )
				. ( 'yes' === $s['show_compare'] ? $this->kit_compare_html( $product ) : '' )
			. '</div>'
			. '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Split_Block() );
	}
);
