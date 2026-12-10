<?php
/**
 * Product Index block: products as a typographic list, the way studio and editorial sites list
 * their work. Each row is number · name and category · price · heart, quick view and "Add". On a
 * mouse or pen, the hovered row's photo floats beside the pointer and trails it (the pointer
 * position comes from assets/js/pointer-fx.js, the list being a glow scope) while the other rows
 * fade back. Keyboard focus shows the photo at the row's end; touch screens show a small
 * thumbnail at the start of each row instead. Built on the Product_Card_Kit trait.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Index_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-product-index';

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'Hanken Grotesk';

	/** Row (card) root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-index';

	/** Text (also the hovers) and muted text (number, category, badges, old price) of the default look. */
	const INK   = '#111';
	const MUTED = '#6f6f6f';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-index/product-index.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-index';
	}

	public function get_title() {
		return 'Product Index (ShelfGrid)';
	}

	public function get_icon() {
		return 'editor-ol';
	}

	public function get_keywords() {
		return [ 'product', 'list', 'index', 'minimal', 'hover', 'typography', 'woocommerce', 'shelfgrid' ];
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
				$this->add_kit_image_controls( '4/5', 'cover', [ 'size' ] );
			}
		);

		$this->register_kit_card_controls( [ 'show_badges', 'show_category', 'show_wishlist', 'show_quickview', 'show_cart' ] );
		$this->register_kit_pagination_controls();

		// Style tab, first: General (the list's lines, row spacing, the hover dimming).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_general_style_controls();
		$this->add_kit_image_controls( '4/5', 'cover', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per row part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		$this->register_kit_paging_style_controls();

		// Not offered on this block: the 4:5 ratio (Preview > Height overrides it), the default quick
		// view template and two-line titles (Title > Line Clamp). Hidden rather than removed, so
		// their defaults still write the CSS.
		foreach ( [ 'image_ratio', 'quickview_template', 'title_lines' ] as $id ) {
			$this->controls[ $id ]['type'] = Controls::HIDDEN;
			unset( $this->controls[ $id ]['condition'] );
		}
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by row part. Every size, colour and spacing of the index look is a control
	 * default here; product-index.css keeps behaviour and structure only (the row grid, the
	 * floating preview, the touch and phone layouts). Selectors start with
	 * {{WRAPPER}} .shelfgrid-index, so they outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** The list's lines and the row spacing. */
	protected function add_general_style_controls() {
		$c = self::C;
		$this->add_control( 'list_line_width', [
			'label'      => 'Top Line Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-index__list' => 'border-top-style: solid; border-top-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'list_line_color', [
			'label'     => 'Top Line Colour',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-index__list' => 'border-top-color: {{VALUE}};' ],
		] );
		$this->add_control( 'row_line_width', [
			'label'      => 'Row Line Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'    => self::px( 1 ),
			'separator'  => 'before',
			'selectors'  => [ $c => 'border-bottom-style: solid; border-bottom-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'row_line_color', [
			'label'     => 'Row Line Colour',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, ' . self::INK . ' 14%, transparent)',
			'selectors' => [ $c => 'border-bottom-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'row_padding', [
			'label'          => 'Row Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px', 'em' ],
			'default'        => self::dims( 20, 0, 20, 0 ),
			'mobile_default' => self::dims( 16, 0, 16, 0 ),
			'separator'      => 'before',
			'selectors'      => [ $c => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'row_column_gap', [
			'label'          => 'Column Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'        => self::px( 28 ),
			'mobile_default' => self::px( 14 ),
			'selectors'      => [ $c => 'column-gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'row_row_gap', [
			'label'       => 'Row Gap',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'        => [ 'size' => '', 'unit' => 'px' ],
			'mobile_default' => self::px( 10 ),
			'description'    => 'Between the name line and the buttons when they wrap (phones).',
			'selectors'   => [ $c => 'row-gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'name_gap', [
			'label'       => 'Name Line Gap',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'     => self::px( 16 ),
			'description' => 'Between the name, category and badges (4px when they wrap).',
			'selectors'   => [ $c . ' .shelfgrid-index__name' => 'gap: 4px {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'dim_opacity', [
			'label'       => 'Other Rows on Hover',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ] ],
			'default'     => [ 'size' => 0.35, 'unit' => 'px' ],
			'separator'   => 'before',
			'description' => 'Opacity of the rows the pointer is not on (1 = no fading).',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-index__list:hover .shelfgrid-index:not(:hover):not(:focus-within)' => 'opacity: {{SIZE}};' ],
		] );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Number ---------------------------------------------------------- */
		$this->start_controls_section( 'section_number_style', [ 'label' => 'Number', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'number_width', [
			'label'       => 'Column Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'em' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 120 ] ],
			'default'     => self::px( 45 ),
			'description' => 'Hidden on phones.',
			'selectors'   => [ $c . ' .shelfgrid-index__num' => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'number_typo', $c . ' .shelfgrid-index__num', [ 'font_size' => [ 'default' => self::px( 13 ) ] ] );
		$this->add_control( 'number_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $c . ' .shelfgrid-index__num' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Preview image (floats by the pointer; a thumbnail on touch screens) */
		$media = $c . ' .shelfgrid-kc__media';
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Preview Image', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'thumb_width', [
			'label'       => 'Preview Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 120, 'max' => 360 ] ],
			'default'     => self::px( 220 ),
			'description' => 'The photo that follows the pointer. Touch screens show a 64px thumbnail instead.',
			'selectors'   => [ $c . ' .shelfgrid-index__thumb' => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'vh' ],
			'range'       => [ 'px' => [ 'min' => 40, 'max' => 600 ], 'vh' => [ 'min' => 5, 'max' => 80 ] ],
			'description' => 'Empty keeps the 4:5 photo.',
			'selectors'   => [ $media => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( 'cover' );
		$this->add_control( 'image_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#efefec',
			'selectors' => [ $media => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'image_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $media => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_shadow', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'float',
			'options'              => [ 'float' => 'Floating', 'soft' => 'Soft', 'none' => 'None' ],
			'selectors_dictionary' => [
				'float' => '0 24px 48px -20px rgba(0, 0, 0, .35)',
				'soft'  => '0 10px 24px -12px rgba(0, 0, 0, .25)',
				'none'  => 'none',
			],
			'description'          => 'While the preview floats (hover / keyboard focus).',
			'selectors'            => [ $c . ':hover .shelfgrid-index__thumb .shelfgrid-kc__media, ' . $c . ':focus-within .shelfgrid-index__thumb .shelfgrid-kc__media' => 'box-shadow: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'title_typo', $c . ' .shelfgrid-kc__title', [
			// Fluid by default: 20px … 32px with the window (type "custom" in the unit list to edit it).
			'font_size'      => [
				'size_units'     => [ 'px', 'em', 'rem', 'custom' ],
				'default'        => [ 'size' => 'clamp(20px, 2.4vw, 32px)', 'unit' => 'custom' ],
				'mobile_default' => self::px( 19 ),
			],
			'font_weight'    => [ 'default' => '500' ],
			'line_height'    => [ 'default' => [ 'size' => 1.15, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.025, 'unit' => 'em' ] ],
		] );
		$this->add_responsive_control( 'title_clamp', [
			'label'       => 'Line Clamp',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 6, 'step' => 1 ] ],
			'default'     => [ 'size' => 2, 'unit' => 'px' ],
			'description' => 'Longer titles are cut after this many lines with "…".',
			'selectors'   => [ $c . ' .shelfgrid-kc__title a' => '-webkit-line-clamp: {{SIZE}}; line-clamp: {{SIZE}};' ],
		] );
		$this->add_hover_colors( 'title', $c . ' .shelfgrid-kc__title a', $c . ' .shelfgrid-kc__title a:hover', self::INK, self::INK );
		$this->end_controls_section();

		/* Category -------------------------------------------------------- */
		$this->start_controls_section( 'section_category_style', [ 'label' => 'Category', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_category' => 'yes' ] ] );
		$this->add_part_typography( 'cat_typo', $c . ' .shelfgrid-kc__cat', [ 'font_size' => [ 'default' => self::px( 13 ) ] ] );
		$this->add_hover_colors( 'cat', $c . ' .shelfgrid-kc__cat', $c . ' .shelfgrid-kc__cat:hover', self::MUTED, self::INK );
		$this->end_controls_section();

		/* Badges (small caps after the name) ------------------------------- */
		$this->start_controls_section( 'section_badges_style', [ 'label' => 'Badges', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_badges' => 'yes' ] ] );
		$badge = $c . ' .shelfgrid-kc__badge';
		$this->add_control( 'badges_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__badges' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'badge_typo', $badge, [ 'font_size' => [ 'default' => self::px( 11 ) ], 'font_weight' => [ 'default' => '500' ], 'letter_spacing' => [ 'default' => [ 'size' => 0.08, 'unit' => 'em' ] ] ] );
		$this->add_control( 'badge_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $badge => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_sale_color', [
			'label'     => 'Sale Text',
			'type'      => Controls::COLOR,
			'default'   => '#b3261e',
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

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$price = $c . ' .shelfgrid-kc__price';
		$this->add_part_typography( 'price_typo', $price, [ 'font_size' => [ 'default' => self::px( 16 ) ], 'font_weight' => [ 'default' => '500' ] ] );
		$this->add_control( 'price_color', [
			'label'     => 'Price',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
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
			'selectors' => [ $price . ' del' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_size', [
			'label'       => 'Old Price Size',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'em' ],
			'range'       => [ 'px' => [ 'min' => 8, 'max' => 24 ] ],
			'default'     => self::px( 13 ),
			'description' => 'The old price sits on its own line under the price.',
			'selectors'   => [ $price . ' del' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Icons (wishlist / quick view) ----------------------------------- */
		$row = $c . ' .shelfgrid-index__actions';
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
		$this->add_control( 'actions_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 2 ),
			'selectors'  => [ $row => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'icon_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 56 ] ],
			'default'    => self::px( 36 ),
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
			'default'   => self::INK,
			'selectors' => [ $icon . ':hover, ' . $icon . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0, 0, 0, .05)',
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
			'selectors' => [ $row . ' .shelfgrid-kc__wish.is-active' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Add to Cart (underlined text link) ------------------------------- */
		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Add to Cart', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes' ] ] );
		$btn = $c . ' .shelfgrid-kc__cart--text';
		$this->add_part_typography( 'cart_typo', $btn, [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '500' ], 'line_height' => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ] ] );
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
			'default'   => self::INK,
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
			'default'   => '#1f7a45',
			'selectors' => [ $btn . '.added' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'cart_line', [
			'label'       => 'Underline Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 4 ] ],
			'default'     => self::px( 1 ),
			'separator'   => 'before',
			'description' => 'In the text colour.',
			'selectors'   => [ $btn => 'border-bottom: {{SIZE}}{{UNIT}} solid currentColor;' ],
		] );
		$this->add_control( 'cart_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 0 ),
			'selectors'  => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 6, 0, 6, 0 ),
			'selectors'  => [ $btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_space', [
			'label'      => 'Space Before',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $btn => 'margin: 0 0 0 {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_gap', [
			'label'      => 'Icon Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $btn => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 24 ] ],
			'default'    => self::px( 15 ),
			'selectors'  => [ $btn . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** Rows in a list that is also a pointer scope (pointer-fx.js writes --px / --py per row). */
	protected function kit_layout_html( array $cards, array $s ) {
		if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			wp_enqueue_script( 'shelfgrid-pointer-fx' );
		}
		return '<div class="shelfgrid-index__list" role="list" data-shelfgrid-fx="glow">' . implode( '', $cards ) . '</div>';
	}

	/** @return string One row (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$s['show_second_image'] = ''; // One photo per row.
		$open                   = preg_replace( '/^<div /', '<div role="listitem" ', $this->kit_card_open( $product, 'shelfgrid-index shelfgrid-d-grid' ) );
		$actions                = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s ) . $this->kit_cart_html( $product, $s, 'text' );

		return $open
			. '<span class="shelfgrid-index__num" aria-hidden="true">' . sprintf( '%02d', $index + 1 ) . '</span>'
			. '<div class="shelfgrid-index__thumb">' . $this->kit_media_html( $product, $s ) . '</div>'
			. '<div class="shelfgrid-index__name shelfgrid-d-flex">' . $this->kit_title_html( $product ) . $this->kit_category_html( $product, $s ) . $this->kit_badges_html( $product, $s ) . '</div>'
			. $this->kit_price_html( $product )
			. ( $actions ? '<div class="shelfgrid-index__actions shelfgrid-d-flex">' . $actions . '</div>' : '' )
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Index_Block() );
	}
);
