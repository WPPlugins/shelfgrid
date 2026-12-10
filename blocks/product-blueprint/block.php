<?php
/**
 * Product Blueprint block: each product as a technical drawing. A blueprint-blue sheet with a
 * fine grid, a title block ("FIG. 01" and the SKU), the product as white line art inside corner
 * crop marks, and the product's real measurements on a dimension line (WooCommerce dimensions and
 * weight; the line is left out when the product has none). On hover (mouse or pen) the outline
 * draws itself round the sheet in the accent colour, the crop marks reach out and the line art
 * develops into the real photo. Monospace type, outlined buttons. Grid or carousel. Built on the
 * Product_Card_Kit trait.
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

class Product_Blueprint_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;
	use \SHELFGRID\Kit_Fx_Controls;

	const STYLE = 'shelfgrid-product-blueprint';

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'IBM Plex Mono';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-blueprint';

	/** Colours of the default look: line text, accent (hover outline, price, badges), muted text, sheet lines, deep blue. */
	const INK    = '#eaf1ff';
	const ACCENT = '#ffd447';
	const MUTED  = '#9db6e4';
	const LINE   = 'rgba(234, 241, 255, .5)';
	const DEEP   = '#0c2f6e';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-blueprint/product-blueprint.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-blueprint';
	}

	public function get_title() {
		return 'Product Blueprint (ShelfGrid)';
	}

	public function get_icon() {
		return 'editor-table';
	}

	public function get_keywords() {
		return [ 'product', 'card', 'blueprint', 'technical', 'drawing', 'dimensions', 'specs', 'woocommerce', 'shelfgrid' ];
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
				$this->add_kit_image_controls( '4/3', 'contain', [ 'size' ] );
			}
		);

		$this->register_kit_card_controls(
			[ 'show_measures', 'show_badges', 'show_category', 'show_wishlist', 'show_quickview', 'show_cart' ],
			[ 'show_measures' => 'Measurements' ],
			function () {
				$this->add_control( 'fig_label', [
					'label'     => 'Figure Label',
					'type'      => Controls::TEXT,
					'default'   => 'FIG.',
					'separator' => 'before',
				] );
			}
		);
		$this->controls['show_measures']['description'] = 'The product\'s dimensions and weight on a dimension line, when it has them.';
		// The hover develops the line art into the photo: no second-image fade.
		$this->controls['show_second_image']['type']    = Controls::HIDDEN;
		$this->controls['show_second_image']['default'] = '';
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, the sheet).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 3, 2, 1 ], [ 24, 16 ] );
		$this->add_sheet_style_controls();
		$this->add_kit_image_controls( '4/3', 'contain', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per card part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		$this->register_kit_paging_style_controls();
		$this->register_slider_style_controls(
			function () {
				$this->add_arrow_top_control( 42 );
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
	 * Style tab, by card part. Every size, colour and spacing of the blueprint look is a control
	 * default here; product-blueprint.css keeps behaviour and structure only (the line-art filter
	 * and blend, the hover draw of the outline and crop marks, positioning). Selectors start with
	 * {{WRAPPER}} .shelfgrid-blueprint, so they outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** The sheet (card box), inside General after Gap. */
	protected function add_sheet_style_controls() {
		$c = self::C;
		$this->add_control( 'sheet_heading', [ 'label' => 'Sheet', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->fx_color( 'sheet_bg', 'Background', [ $c => 'background-color: {{VALUE}};' ], '#0f3a86' );
		$this->fx_color( 'sheet_grid', 'Grid Colour', [ $c => 'background-image: linear-gradient({{VALUE}} 1px, transparent 1px), linear-gradient(90deg, {{VALUE}} 1px, transparent 1px);' ], 'rgba(234, 241, 255, .075)' );
		$this->fx_slider( 'sheet_grid_size', 'Grid Size', [ $c => 'background-size: {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}};' ], 16, 48, [ 'range' => [ 'px' => [ 'min' => 4, 'max' => 48 ] ] ] );
		$this->fx_border( 'sheet_border', $c, 'solid', 1, self::LINE );
		$this->fx_slider(
			'sheet_radius',
			'Radius',
			[
				$c             => 'border-radius: {{SIZE}}{{UNIT}};',
				$c . '::after' => 'border-radius: {{SIZE}}{{UNIT}};',
			],
			4,
			30
		);
		$this->fx_dims( 'sheet_padding', 'Padding', $c, 'padding', [ 14, 14, 14, 14 ] );
		$this->fx_color(
			'sheet_outline_color',
			'Hover Outline',
			[ $c . '::after' => 'background-image: linear-gradient({{VALUE}}, {{VALUE}}), linear-gradient({{VALUE}}, {{VALUE}}), linear-gradient({{VALUE}}, {{VALUE}}), linear-gradient({{VALUE}}, {{VALUE}});' ],
			self::ACCENT,
			[ 'separator' => 'before', 'description' => 'Draws itself round the sheet on hover.' ]
		);
		$this->fx_slider(
			'sheet_outline_width',
			'Hover Outline Width',
			[
				$c . '::after'                     => 'background-size: 0 {{SIZE}}{{UNIT}}, {{SIZE}}{{UNIT}} 0, 0 {{SIZE}}{{UNIT}}, {{SIZE}}{{UNIT}} 0;',
				self::HOVER . $c . ':hover::after' => 'background-size: 100% {{SIZE}}{{UNIT}}, {{SIZE}}{{UNIT}} 100%, 100% {{SIZE}}{{UNIT}}, {{SIZE}}{{UNIT}} 100%;',
			],
			2,
			8,
			[ 'range' => [ 'px' => [ 'min' => 1, 'max' => 8 ] ] ]
		);
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Figure line ("FIG. 01 / REF …") --------------------------------- */
		$head = $c . ' .shelfgrid-blueprint__head';
		$this->fx_section( 'section_head_style', 'Figure Line' );
		$this->add_part_typography( 'head_typo', $head, [ 'font_size' => [ 'default' => self::px( 11 ) ], 'letter_spacing' => [ 'default' => [ 'size' => 0.14, 'unit' => 'em' ] ], 'text_transform' => [ 'default' => 'uppercase' ] ] );
		$this->fx_color( 'head_color', 'Color', [ $head => 'color: {{VALUE}};' ], self::MUTED );
		$this->fx_slider( 'head_gap', 'Gap', [ $head => 'gap: {{SIZE}}{{UNIT}};' ], 10, 40 );
		$this->add_control( 'head_line_style', [
			'label'     => 'Line Style',
			'type'      => Controls::SELECT,
			'default'   => 'dashed',
			'separator' => 'before',
			'options'   => [ 'dashed' => 'Dashed', 'dotted' => 'Dotted', 'solid' => 'Solid', 'none' => 'None' ],
			'selectors' => [ $head => 'border-bottom-style: {{VALUE}};' ],
		] );
		$this->fx_slider( 'head_line_width', 'Line Width', [ $head => 'border-bottom-width: {{SIZE}}{{UNIT}};' ], 1, 4 );
		$this->fx_color( 'head_line_color', 'Line Colour', [ $head => 'border-bottom-color: {{VALUE}};' ], self::LINE );
		$this->fx_slider( 'head_padding', 'Space Above Line', [ $head => 'padding-bottom: {{SIZE}}{{UNIT}};' ], 8, 30 );
		$this->fx_slider( 'head_space', 'Space Below', [ $head => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 10, 40 );
		$this->end_controls_section();

		/* Image (line art, photo, crop marks) ----------------------------- */
		$media = $c . ' .shelfgrid-kc__media';
		$marks = $c . ' .shelfgrid-blueprint__marks';
		$this->fx_section( 'section_image_style', 'Image' );
		$this->fx_image_size_controls( $media, '4:3', 'contain' );
		$this->fx_slider( 'image_inset', 'Image Padding', [ $media . ' img' => 'padding: {{SIZE}}{{UNIT}};' ], [ 'size' => 9, 'unit' => '%' ], 30, [ 'size_units' => [ '%', 'px' ], 'range' => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 60 ] ], 'description' => 'Space around the product in the drawing.' ] );
		$this->fx_color( 'image_bg', 'Background', [ $media => 'background-color: {{VALUE}};' ], 'transparent', [ 'description' => 'Transparent lets the sheet\'s grid show through the line art.' ] );
		$this->fx_color( 'image_outline', 'Frame Line', [ $media => 'outline: 1px dashed {{VALUE}}; outline-offset: -1px;' ], 'color-mix(in srgb, ' . self::LINE . ' 70%, transparent)' );
		$this->fx_slider( 'image_radius', 'Radius', [ $media => 'border-radius: {{SIZE}}{{UNIT}};' ], 0, 30 );
		$this->add_control( 'art_opacity', [
			'label'       => 'Line Art Strength',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 0.2, 'max' => 1, 'step' => 0.01 ] ],
			'default'     => [ 'size' => 0.92, 'unit' => 'px' ],
			'description' => 'Opacity of the white line drawing.',
			'selectors'   => [ $c . ' .shelfgrid-kc__img' => 'opacity: {{SIZE}};' ],
		] );
		$this->fx_color( 'photo_paper', 'Photo Paper', [ $c . ' .shelfgrid-kc__media .shelfgrid-blueprint__photo' => 'background: {{VALUE}};' ], '#f3f6fc', [ 'description' => 'Behind the real photo when it develops on hover.' ] );
		$this->add_control( 'marks_heading', [ 'label' => 'Crop Marks', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->fx_tabs(
			'marks',
			function () use ( $marks ) {
				$this->fx_color( 'marks_color', 'Colour', [ $marks => 'background-image: ' . implode( ', ', array_fill( 0, 8, 'linear-gradient({{VALUE}}, {{VALUE}})' ) ) . ';' ], self::INK );
				$this->fx_slider( 'marks_length', 'Length', [ $marks => 'background-size: ' . implode( ', ', array_fill( 0, 4, '{{SIZE}}{{UNIT}} 1px, 1px {{SIZE}}{{UNIT}}' ) ) . ';' ], 14, 60 );
				$this->fx_slider( 'marks_inset', 'Inset', [ $marks => 'inset: {{SIZE}}{{UNIT}};' ], 8, 30 );
			},
			function () use ( $c ) {
				$hover = self::HOVER . $c . ':hover .shelfgrid-blueprint__marks';
				$this->fx_color( 'marks_color_hover', 'Colour', [ $hover => 'background-image: ' . implode( ', ', array_fill( 0, 8, 'linear-gradient({{VALUE}}, {{VALUE}})' ) ) . ';' ], self::ACCENT );
				$this->fx_slider( 'marks_length_hover', 'Length', [ $hover => 'background-size: ' . implode( ', ', array_fill( 0, 4, '{{SIZE}}{{UNIT}} 1px, 1px {{SIZE}}{{UNIT}}' ) ) . ';' ], 30, 60 );
				$this->fx_slider( 'marks_inset_hover', 'Inset', [ $hover => 'inset: {{SIZE}}{{UNIT}};' ], 3, 30 );
			}
		);
		$this->end_controls_section();

		/* Badges (stamped, square) ---------------------------------------- */
		$badge = $c . ' .shelfgrid-kc__badge';
		$this->fx_section( 'section_badges_style', 'Badges', [ 'show_badges' ] );
		$this->fx_slider( 'badges_offset', 'Offset', [ $c . ' .shelfgrid-kc__badges' => 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ], 12, 40 );
		$this->fx_slider( 'badges_gap', 'Gap', [ $c . ' .shelfgrid-kc__badges' => 'gap: {{SIZE}}{{UNIT}};' ], 6, 30 );
		$this->add_part_typography( 'badge_typo', $badge, [ 'font_size' => [ 'default' => self::px( 11 ) ], 'font_weight' => [ 'default' => '600' ], 'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ], 'letter_spacing' => [ 'default' => [ 'size' => 0.12, 'unit' => 'em' ] ], 'text_transform' => [ 'default' => 'uppercase' ] ] );
		$this->fx_color( 'badge_color', 'Text', [ $badge => 'color: {{VALUE}};' ], self::ACCENT );
		$this->fx_color( 'badge_bg', 'Background', [ $badge => 'background: {{VALUE}};' ], 'transparent' );
		$this->fx_border( 'badge_border', $badge, 'solid', 1, self::ACCENT, [ 'separator' => 'before' ] );
		$this->add_control( 'badge_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 4, 10, 4, 10 ),
			'selectors'  => [ $badge => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->fx_slider( 'badge_radius', 'Radius', [ $badge => 'border-radius: {{SIZE}}{{UNIT}};' ], 0, 30 );
		$this->end_controls_section();

		/* Icons (outlined squares) ---------------------------------------- */
		$wrap = $c . ' .shelfgrid-blueprint__icons';
		$icon = $wrap . ' .shelfgrid-kc__icon';
		$this->fx_section( 'section_icons_style', 'Icons', [ 'show_wishlist', 'show_quickview' ] );
		$this->fx_slider( 'icons_offset', 'Offset', [ $wrap => 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};' ], 10, 40 );
		$this->fx_slider( 'icons_gap', 'Gap', [ $wrap => 'gap: {{SIZE}}{{UNIT}};' ], 6, 30 );
		$this->fx_slider( 'icon_size', 'Size', [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 36, 56, [ 'responsive' => true, 'range' => [ 'px' => [ 'min' => 24, 'max' => 56 ] ] ] );
		$this->fx_slider( 'icon_glyph_size', 'Icon Size', [ $icon . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 18, 28, [ 'range' => [ 'px' => [ 'min' => 10, 'max' => 28 ] ] ] );
		$this->fx_slider( 'icon_radius', 'Radius', [ $icon => 'border-radius: {{SIZE}}{{UNIT}};' ], 0, 30, [ 'size_units' => [ 'px', '%' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 30 ], '%' => [ 'min' => 0, 'max' => 50 ] ] ] );
		$this->fx_tabs(
			'icon',
			function () use ( $icon ) {
				$this->fx_color( 'icon_color', 'Icon', [ $icon => 'color: {{VALUE}};' ], self::INK );
				$this->fx_color( 'icon_bg', 'Background', [ $icon => 'background: {{VALUE}};' ], 'rgba(12, 52, 121, .85)' );
				$this->fx_border( 'icon_border', $icon, 'solid', 1, self::LINE );
			},
			function () use ( $icon ) {
				$on = $icon . ':hover, ' . $icon . ':focus';
				$this->fx_color( 'icon_color_hover', 'Icon', [ $on => 'color: {{VALUE}};' ], self::ACCENT );
				$this->fx_color( 'icon_bg_hover', 'Background', [ $on => 'background: {{VALUE}};' ], 'rgba(12, 52, 121, .85)' );
				$this->fx_color( 'icon_border_color_hover', 'Border Color', [ $on => 'border-color: {{VALUE}};' ], self::ACCENT );
			}
		);
		$this->fx_color(
			'icon_wish_active',
			'Wishlisted',
			[ $wrap . ' .shelfgrid-kc__wish.is-active' => 'color: {{VALUE}}; border-color: {{VALUE}};' ],
			self::ACCENT,
			[ 'separator' => 'before', 'condition' => [ 'show_wishlist' => 'yes' ] ]
		);
		$this->fx_color( 'tip_bg', 'Tooltip Background', [ $icon . '[data-tip]::after' => 'background: {{VALUE}}; border-radius: 0;' ], self::ACCENT, [ 'separator' => 'before' ] );
		$this->fx_color( 'tip_color', 'Tooltip Text', [ $icon . '[data-tip]::after' => 'color: {{VALUE}};' ], self::DEEP );
		$this->add_part_typography( 'tip_typo', $icon . '[data-tip]::after' );
		$this->end_controls_section();

		/* Measurements (dimension line) ----------------------------------- */
		$dims = $c . ' .shelfgrid-blueprint__dims';
		$this->fx_section( 'section_dims_style', 'Measurements', [ 'show_measures' ] );
		$this->add_part_typography( 'dims_typo', $dims, [ 'font_size' => [ 'default' => self::px( 11 ) ], 'letter_spacing' => [ 'default' => [ 'size' => 0.06, 'unit' => 'em' ] ] ] );
		$this->fx_color( 'dims_color', 'Text', [ $dims => 'color: {{VALUE}};' ], self::INK );
		$this->fx_color(
			'dims_line',
			'Line',
			[
				$c . ' .shelfgrid-blueprint__rule'         => 'background: {{VALUE}};',
				$c . ' .shelfgrid-blueprint__rule::before' => 'background: {{VALUE}};',
			],
			self::LINE
		);
		$this->fx_slider( 'dims_gap', 'Gap', [ $dims => 'gap: {{SIZE}}{{UNIT}};' ], 8, 30 );
		$this->fx_slider( 'dims_space', 'Space Above', [ $dims => 'margin-top: {{SIZE}}{{UNIT}};' ], 10, 40 );
		$this->end_controls_section();

		/* Text area ---------------------------------------------------------- */
		$body = $c . ' .shelfgrid-blueprint__body';
		$this->fx_section( 'section_body_style', 'Text Area' );
		$this->fx_slider( 'body_space', 'Space Above', [ $body => 'padding-top: {{SIZE}}{{UNIT}};' ], 12, 40, [ 'responsive' => true ] );
		$this->fx_slider( 'body_gap', 'Space Between Lines', [ $body => 'gap: {{SIZE}}{{UNIT}};' ], 8, 30, [ 'responsive' => true ] );
		$this->end_controls_section();

		/* Category ---------------------------------------------------------- */
		$cat = $c . ' .shelfgrid-kc__cat';
		$this->fx_section( 'section_category_style', 'Category', [ 'show_category' ] );
		$this->add_part_typography( 'cat_typo', $cat, [ 'font_size' => [ 'default' => self::px( 11 ) ], 'letter_spacing' => [ 'default' => [ 'size' => 0.16, 'unit' => 'em' ] ], 'text_transform' => [ 'default' => 'uppercase' ] ] );
		$this->add_hover_colors( 'cat', $cat, $cat . ':hover', self::MUTED, self::ACCENT );
		$this->end_controls_section();

		/* Title ------------------------------------------------------------- */
		$title = $c . ' .shelfgrid-kc__title';
		$this->fx_section( 'section_title_style', 'Title' );
		$this->add_part_typography( 'title_typo', $title, [ 'font_size' => [ 'default' => self::px( 17 ) ], 'font_weight' => [ 'default' => '600' ], 'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ], 'letter_spacing' => [ 'default' => [ 'size' => 0, 'unit' => 'em' ] ], 'text_transform' => [ 'default' => 'uppercase' ] ] );
		$this->fx_title_clamp( $title . ' a', 2 );
		$this->add_hover_colors( 'title', $title . ', ' . $title . ' a', $title . ' a:hover', self::INK, self::ACCENT );
		$this->end_controls_section();

		/* Footer row (price + add to cart) ---------------------------------- */
		$foot = $c . ' .shelfgrid-blueprint__foot';
		$this->fx_section( 'section_foot_style', 'Footer Row' );
		$this->fx_slider( 'foot_gap', 'Gap', [ $foot => 'gap: {{SIZE}}{{UNIT}};' ], 10, 30 );
		$this->fx_slider( 'foot_space', 'Space Above', [ $foot => 'padding-top: {{SIZE}}{{UNIT}};' ], 10, 40 );
		$this->add_control( 'foot_line_style', [
			'label'     => 'Line Style',
			'type'      => Controls::SELECT,
			'default'   => 'dashed',
			'options'   => [ 'dashed' => 'Dashed', 'dotted' => 'Dotted', 'solid' => 'Solid', 'none' => 'None' ],
			'selectors' => [ $foot => 'border-top-style: {{VALUE}};' ],
		] );
		$this->fx_slider( 'foot_line_width', 'Line Width', [ $foot => 'border-top-width: {{SIZE}}{{UNIT}};' ], 1, 4 );
		$this->fx_color( 'foot_line_color', 'Line Colour', [ $foot => 'border-top-color: {{VALUE}};' ], self::LINE );
		$this->end_controls_section();

		/* Price ------------------------------------------------------------- */
		$price = $c . ' .shelfgrid-kc__price';
		$this->fx_section( 'section_price_style', 'Price' );
		$this->add_part_typography( 'price_typo', $price, [ 'font_size' => [ 'default' => self::px( 17 ) ], 'font_weight' => [ 'default' => '600' ], 'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ], 'letter_spacing' => [ 'default' => [ 'size' => 0.26, 'unit' => 'px' ] ] ] );
		$this->fx_color( 'price_color', 'Price', [ $price => 'color: {{VALUE}};' ], self::ACCENT );
		$this->fx_color( 'price_sale_color', 'Sale Price', [ $price . ' ins' => 'color: {{VALUE}};' ], self::ACCENT );
		$this->fx_color( 'price_old_color', 'Old Price', [ $price . ' del' => 'color: {{VALUE}}; font-weight: 400;' ], self::MUTED );
		$this->end_controls_section();

		/* Add to Cart (outlined) -------------------------------------------- */
		$btn = $c . ' .shelfgrid-kc__cart--pill';
		$this->fx_section( 'section_cart_style', 'Add to Cart', [ 'show_cart' ] );
		$this->add_part_typography( 'cart_typo', $btn, [ 'font_size' => [ 'default' => self::px( 11 ) ], 'font_weight' => [ 'default' => '600' ], 'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ], 'letter_spacing' => [ 'default' => [ 'size' => 0.14, 'unit' => 'em' ] ], 'text_transform' => [ 'default' => 'uppercase' ] ] );
		$this->fx_tabs(
			'cart',
			function () use ( $btn ) {
				$this->fx_color( 'cart_color', 'Text', [ $btn => 'color: {{VALUE}};' ], self::INK );
				$this->fx_color( 'cart_bg', 'Background', [ $btn => 'background: {{VALUE}};' ], 'transparent' );
				$this->fx_color( 'cart_border_color', 'Border Color', [ $btn => 'border-color: {{VALUE}};' ], self::INK );
			},
			function () use ( $btn ) {
				$on = $btn . ':hover, ' . $btn . ':focus';
				$this->fx_color( 'cart_color_hover', 'Text', [ $on => 'color: {{VALUE}};' ], self::DEEP );
				$this->fx_color( 'cart_bg_hover', 'Background', [ $on => 'background: {{VALUE}};' ], self::ACCENT );
				$this->fx_color( 'cart_border_color_hover', 'Border Color', [ $on => 'border-color: {{VALUE}};' ], self::ACCENT );
			}
		);
		$this->fx_slider( 'cart_border_width', 'Border Width', [ $btn => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ], 1, 6, [ 'separator' => 'before' ] );
		$this->fx_slider( 'cart_radius', 'Radius', [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ], 0, 30 );
		$this->fx_dims( 'cart_padding', 'Padding', $btn, 'padding', [ 9, 14, 9, 14 ] );
		$this->fx_slider( 'cart_gap', 'Icon Gap', [ $btn => 'gap: {{SIZE}}{{UNIT}};' ], 7, 20 );
		$this->fx_slider( 'cart_icon_size', 'Icon Size', [ $btn . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 15, 28 );
		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Control builders. The same in the effect cards (Blueprint, Deck, Flip, Marquee, Polaroid,
	 * Reveal); candidates for the shared Part_Style_Controls trait.
	 * ------------------------------------------------------------------ */

	/** Prefix for hover-only rules (mouse and pen), so touch screens never get a stuck hover look. */
	const HOVER = '@media (hover: hover) ';

	/** @return string Dimension line (escaped), '' without measurements. */
	private function measures_html( \WC_Product $product, array $s ) {
		if ( 'yes' !== ( $s['show_measures'] ?? 'yes' ) ) {
			return '';
		}
		$parts = [];
		if ( $product->has_dimensions() ) {
			$parts[] = wc_format_dimensions( $product->get_dimensions( false ) );
		}
		if ( $product->has_weight() ) {
			$parts[] = wc_format_weight( $product->get_weight() );
		}
		if ( ! $parts ) {
			return '';
		}
		return '<div class="shelfgrid-blueprint__dims shelfgrid-d-flex"><span class="shelfgrid-blueprint__rule" aria-hidden="true"></span><span class="shelfgrid-blueprint__dim-text">'
			// wc_format_dimensions() returns "20 &times; 15 cm": decode, then escape once.
			. esc_html( html_entity_decode( wp_strip_all_tags( implode( '  ·  ', $parts ) ), ENT_QUOTES, 'UTF-8' ) ) . '</span><span class="shelfgrid-blueprint__rule" aria-hidden="true"></span></div>';
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$s['show_second_image'] = '';
		$icons = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s );
		$sku   = $product->get_sku() ? $product->get_sku() : '#' . $product->get_id();
		$fig   = trim( ( '' !== $s['fig_label'] ? $s['fig_label'] . ' ' : '' ) . str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ) );

		$photo  = $product->get_image_id() ? wp_get_attachment_image( $product->get_image_id(), $s['image_size'], false, [ 'class' => 'shelfgrid-blueprint__photo', 'alt' => '', 'loading' => 'lazy' ] ) : '';
		$inside = $photo . '<span class="shelfgrid-blueprint__marks" aria-hidden="true"></span>';

		return $this->kit_card_open( $product, 'shelfgrid-blueprint' )
			. '<div class="shelfgrid-blueprint__head"><span>' . esc_html( $fig ) . '</span><span>' . esc_html__( 'REF', 'shelfgrid' ) . ' ' . esc_html( $sku ) . '</span></div>'
			. '<div class="shelfgrid-blueprint__top">'
				. $this->kit_media_html( $product, $s, $inside )
				. $this->kit_badges_html( $product, $s )
				. ( $icons ? '<div class="shelfgrid-blueprint__icons shelfgrid-d-flex">' . $icons . '</div>' : '' )
			. '</div>'
			. $this->measures_html( $product, $s )
			. '<div class="shelfgrid-blueprint__body shelfgrid-d-flex">'
				. $this->kit_category_html( $product, $s )
				. $this->kit_title_html( $product )
				. '<div class="shelfgrid-blueprint__foot shelfgrid-d-flex">' . $this->kit_price_html( $product ) . $this->kit_cart_html( $product, $s, 'pill' ) . '</div>'
			. '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Blueprint_Block() );
	}
);
