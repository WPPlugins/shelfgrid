<?php
/**
 * Product Quick Add block: a tall fashion card with add-to-cart straight from the grid. On hover
 * (or keyboard focus) a white panel rises over the bottom of the photo with the product's
 * options as chips; each chip adds that exact variation (WooCommerce's AJAX add to cart takes a
 * variation ID), and options with no stock are crossed out. Simple products get one Quick add
 * button; products with more than one option type link to the product page. On touch screens a
 * "+" button opens the panel. Heart and quick view on the corner. Grid or carousel. Built on
 * the Product_Card_Kit trait.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Quick_Add_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;
	use \SHELFGRID\Kit_Part_Helpers;

	const STYLE = 'shelfgrid-product-quick-add';

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'Urbanist';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-qa';

	/** Text, accent (hovers) and muted text (old price, sold-out options) of the default look. */
	const INK    = '#111111';
	const ACCENT = '#2563eb';
	const MUTED  = '#6b6b6b';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-quick-add/product-quick-add.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-quick-add';
	}

	public function get_title() {
		return 'Product Quick Add (ShelfGrid)';
	}

	public function get_icon() {
		return 'cart';
	}

	public function get_keywords() {
		return [ 'product', 'quick add', 'variations', 'sizes', 'colors', 'fashion', 'woocommerce', 'shelfgrid' ];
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
				$this->add_kit_image_controls( '3/4', 'cover', [ 'size' ] );
			}
		);

		$this->register_kit_card_controls( [ 'show_second_image', 'show_badges', 'show_swatches', 'show_wishlist', 'show_quickview', 'show_cart' ] );

		$this->start_controls_section( 'section_quick_add', [ 'label' => 'Quick Add Panel', 'condition' => [ 'show_cart' => 'yes' ] ] );
		$this->add_control( 'qa_title', [
			'label'   => 'Panel Title',
			'type'    => Controls::TEXT,
			'default' => 'Quick add',
		] );
		$this->add_control( 'qa_max', [
			'label'       => 'Most Options',
			'type'        => Controls::NUMBER,
			'inline'      => true,
			'default'     => 6,
			'min'         => 2,
			'max'         => 12,
			'description' => 'More options show as "+N", linking to the product.',
		] );
		$this->end_controls_section();

		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, card and text column).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 4, 3, 2 ], [ 20, 10 ] );
		$this->add_general_style_controls();
		$this->add_kit_image_controls( '3/4', 'cover', [ 'ratio' ] );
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
				'arrow_offset' => [ 'default' => self::px( -52 ), 'tablet_default' => self::px( 6 ) ],
			]
		);

		// Not offered: the 3:4 ratio (Image > Height overrides it), the default quick view
		// template and Title Lines (Title > Line Clamp). Hidden, so their defaults still write.
		$this->hide_controls( [ 'image_ratio', 'quickview_template', 'title_lines' ] );
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, colour and spacing of the quick add look is a control
	 * default here; product-quick-add.css keeps behaviour and structure only. Selectors start
	 * with {{WRAPPER}} .shelfgrid-qa, so they outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** Card and text column, inside General after Gap. */
	protected function add_general_style_controls() {
		$c    = self::C;
		$body = $c . ' .shelfgrid-qa__body';
		$foot = $c . ' .shelfgrid-qa__foot';
		$this->add_control( 'card_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->part_slider( 'card_gap', 'Space Under Image', 12, 40, $c, 'gap: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_dims( 'body_padding', 'Text Padding', self::dims( 0, 2, 0, 2 ), $body );
		$this->part_slider( 'body_gap', 'Space Between Lines', 6, 30, $body, 'gap: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'foot_gap', 'Price Row Gap', 10, 30, $foot, 'gap: 6px {{SIZE}}{{UNIT}};', [ 'description' => 'Between the price and the colour dots.' ] );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Image ----------------------------------------------------------- */
		$media = $c . ' .shelfgrid-kc__media';
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->part_image_size_controls( $media, 'cover', '3:4' );
		$this->part_color( 'image_bg', 'Background', '#f1f1ef', $media, 'background-color' );
		// The photo's frame clips the panel and icons too.
		$this->part_slider( 'image_radius', 'Radius', 6, 48, $c . ' .shelfgrid-qa__top, ' . $media, 'border-radius: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_preset( 'image_hover', 'Hover Effect', '@media (hover: hover) ' . $c . ':hover .shelfgrid-kc__media img', 'transform', [
			'zoom' => [ 'Zoom', 'scale(1.03)' ],
			'none' => [ 'None', 'none' ],
		], 'zoom' );
		$this->end_controls_section();

		/* Badges ---------------------------------------------------------- */
		$this->start_controls_section( 'section_badges_style', self::part_section( 'Badges', [ 'show_badges' ] ) );
		$badges = $c . ' .shelfgrid-kc__badges';
		$badge  = $c . ' .shelfgrid-kc__badge';
		$this->part_slider( 'badges_offset', 'Offset', 10, 40, $badges, 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'badges_gap', 'Gap', 6, 20, $badges, 'gap: {{SIZE}}{{UNIT}};' );
		$this->add_part_typography( 'badge_typo', $badge, [
			'font_size'      => [ 'default' => self::px( 11 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.02, 'unit' => 'em' ] ],
		] );
		$this->part_dims( 'badge_padding', 'Padding', self::dims( 4, 10, 4, 10 ), $badge );
		$this->part_slider( 'badge_radius', 'Radius', 3, 30, $badge, 'border-radius: {{SIZE}}{{UNIT}};' );
		$this->add_control( 'badge_colors_heading', [ 'label' => 'Colours', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->part_color( 'badge_sale_color', 'Sale Text', '#ffffff', $c . ' .shelfgrid-kc__badge--sale' );
		$this->part_color( 'badge_sale_bg', 'Sale Background', self::ACCENT, $c . ' .shelfgrid-kc__badge--sale', 'background' );
		$this->part_color( 'badge_hot_color', 'Featured Text', '#ffffff', $c . ' .shelfgrid-kc__badge--hot' );
		$this->part_color( 'badge_hot_bg', 'Featured Background', '#ff5a36', $c . ' .shelfgrid-kc__badge--hot', 'background' );
		$this->part_color( 'badge_new_color', 'New Text', '#ffffff', $c . ' .shelfgrid-kc__badge--new' );
		$this->part_color( 'badge_new_bg', 'New Background', self::INK, $c . ' .shelfgrid-kc__badge--new', 'background' );
		$this->end_controls_section();

		/* Icons (heart / quick view on the photo) ------------------------- */
		$this->start_controls_section( 'section_icons_style', self::part_section( 'Icons', [ 'show_wishlist', 'show_quickview' ] ) );
		$icons = $c . ' .shelfgrid-qa__icons';
		$icon  = $icons . ' .shelfgrid-kc__icon';
		$this->part_slider( 'icons_offset', 'Offset', 10, 40, $icons, 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'icons_gap', 'Gap', 6, 30, $icons, 'gap: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'icon_size', 'Size', 36, 64, $icon, 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'icon_glyph_size', 'Icon Size', 18, 32, $icon . ' svg', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_button_colors( 'icon', $icon, [ self::INK, '#ffffff' ], [ self::ACCENT, '#ffffff' ] );
		$this->part_color( 'icon_wish_active', 'Wishlisted Heart', '#e5484d', $icons . ' .shelfgrid-kc__wish.is-active, ' . $icons . ' .shelfgrid-kc__wish.is-active:hover', 'color', [ 'separator' => 'before', 'condition' => [ 'show_wishlist' => 'yes' ] ] );
		$this->end_controls_section();

		/* Quick add panel (rises over the photo) -------------------------- */
		$this->start_controls_section( 'section_panel_style', self::part_section( 'Quick Add Panel', [ 'show_cart' ] ) );
		$panel = $c . ' .shelfgrid-qa__panel';
		$this->part_slider( 'panel_offset', 'Offset', 8, 30, $panel, 'left: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}}; bottom: {{SIZE}}{{UNIT}};', [ 'responsive' => true, 'mobile_default' => self::px( 6 ) ] );
		$this->part_slider( 'panel_padding', 'Padding', 12, 30, $panel, 'padding: {{SIZE}}{{UNIT}};', [ 'responsive' => true, 'mobile_default' => self::px( 8 ) ] );
		$this->part_slider( 'panel_gap', 'Gap', 8, 30, $panel, 'gap: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'panel_radius', 'Radius', 10, 30, $panel, 'border-radius: {{SIZE}}{{UNIT}};' );
		$this->part_color( 'panel_bg', 'Background', 'rgba(255, 255, 255, .96)', $panel, 'background' );
		$this->part_preset( 'panel_shadow', 'Shadow', $panel, 'box-shadow', [
			'soft' => [ 'Soft', '0 10px 30px rgba(0, 0, 0, .12)' ],
			'none' => [ 'None', 'none' ],
		], 'soft' );
		$this->add_control( 'panel_title_heading', [ 'label' => 'Title', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_part_typography( 'panel_title_typo', $c . ' .shelfgrid-qa__panel-title', [
			'font_size'      => [ 'default' => self::px( 12 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.08, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->part_color( 'panel_title_color', 'Color', self::INK, $c . ' .shelfgrid-qa__panel-title' );

		// Option chips (one per variation).
		$chip = $panel . ' .shelfgrid-kc__chip';
		$this->add_control( 'chip_heading', [ 'label' => 'Option Chips', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->part_slider( 'chips_gap', 'Gap', 6, 20, $panel . ' .shelfgrid-kc__chips', 'gap: {{SIZE}}{{UNIT}};' );
		$this->add_part_typography( 'chip_typo', $chip, [
			'font_size'   => [ 'default' => self::px( 13 ), 'mobile_default' => self::px( 12 ) ],
			'font_weight' => [ 'default' => '600' ],
			'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
		] );
		$this->part_slider( 'chip_height', 'Height', 34, 60, $chip, 'height: {{SIZE}}{{UNIT}};', [ 'responsive' => true, 'mobile_default' => self::px( 30 ) ] );
		$this->part_dims( 'chip_padding', 'Padding', self::dims( 0, 12, 0, 12 ), $chip, 'padding', [ 'mobile_default' => self::dims( 0, 8, 0, 8 ) ] );
		$this->part_slider( 'chip_radius', 'Radius', 6, 30, $chip, 'border-radius: {{SIZE}}{{UNIT}};' );
		$this->start_controls_tabs( 'chip_style_tabs' );
		$this->start_controls_tab( 'chip_style_normal', [ 'label' => 'Normal' ] );
		$this->part_color( 'chip_color', 'Text', self::INK, $chip . ', ' . $chip . ':focus' );
		$this->part_color( 'chip_bg', 'Background', '#ffffff', $chip . ', ' . $chip . ':focus', 'background' );
		$this->part_color( 'chip_border', 'Border', 'color-mix(in srgb, ' . self::INK . ' 18%, transparent)', $chip, 'border-color', [ 'selectors' => [ $chip => 'border: 1px solid {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'chip_style_hover', [ 'label' => 'Hover' ] );
		$this->part_color( 'chip_color_hover', 'Text', '#ffffff', $chip . ':hover' );
		$this->part_color( 'chip_bg_hover', 'Background', self::INK, $chip . ':hover', 'background' );
		$this->part_color( 'chip_border_hover', 'Border', self::INK, $chip . ':hover', 'border-color' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'chip_style_added', [ 'label' => 'Added' ] );
		$this->part_color( 'chip_added_color', 'Text', '#ffffff', $chip . '.added' );
		$this->part_color( 'chip_added_bg', 'Background', '#1f9d55', $chip . '.added', 'background' );
		$this->part_color( 'chip_added_border', 'Border', '#1f9d55', $chip . '.added', 'border-color' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->part_color( 'chip_sold_out', 'Sold-out Text', self::MUTED, $chip . '.is-unavailable, ' . $chip . '.is-unavailable:hover', 'color', [
			'separator'   => 'before',
			'description' => 'Options with no stock (crossed out).',
			'selectors'   => [ $chip . '.is-unavailable, ' . $chip . '.is-unavailable:hover' => 'color: {{VALUE}}; background: {{chip_bg.VALUE}}; border-color: {{chip_border.VALUE}};' ],
		] );

		// Simple products: one full-width Quick add button.
		$btn = $panel . ' .shelfgrid-kc__cart--pill';
		$this->add_control( 'panel_btn_heading', [ 'label' => 'Button (simple products)', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_part_typography( 'panel_btn_typo', $btn, [
			'font_size'   => [ 'default' => self::px( 13 ) ],
			'font_weight' => [ 'default' => '700' ],
			'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
		] );
		$this->part_slider( 'panel_btn_height', 'Height', 40, 64, $btn, 'height: {{SIZE}}{{UNIT}};' );
		$this->part_dims( 'panel_btn_padding', 'Padding', self::dims( 0, 14, 0, 14 ), $btn );
		$this->part_slider( 'panel_btn_radius', 'Radius', 6, 30, $btn, 'border-radius: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'panel_btn_gap', 'Icon Gap', 8, 20, $btn, 'gap: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'panel_btn_icon', 'Icon Size', 16, 28, $btn . ' svg', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' );
		$this->part_button_colors( 'panel_btn', $btn, [ '#ffffff', self::INK ], [ '#ffffff', self::ACCENT ] );

		// Touch screens: the "+" that opens the panel.
		$toggle = $c . ' .shelfgrid-kc__qa-toggle';
		$this->add_control( 'toggle_heading', [ 'label' => '"+" Button (touch screens)', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->part_slider( 'toggle_offset', 'Offset', 10, 40, $toggle, 'right: {{SIZE}}{{UNIT}}; bottom: {{SIZE}}{{UNIT}};', [
			'selectors' => [
				$toggle => 'right: {{SIZE}}{{UNIT}}; bottom: {{SIZE}}{{UNIT}};',
				// The open panel sits above the "+" (its size + offset + 8px).
				'@media (hover: none) ' . $c . '.is-open .shelfgrid-qa__panel' => 'bottom: calc({{toggle_size.SIZE}}{{toggle_size.UNIT}} + {{SIZE}}{{UNIT}} + 8px);',
			],
		] );
		$this->part_slider( 'toggle_size', 'Size', 40, 64, $toggle, 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' );
		$this->part_preset( 'toggle_shadow', 'Shadow', $toggle, 'box-shadow', [
			'soft' => [ 'Soft', '0 2px 10px rgba(0, 0, 0, .12)' ],
			'none' => [ 'None', 'none' ],
		], 'soft' );
		$this->part_button_colors( 'toggle', $toggle, [ self::INK, '#ffffff' ], [ self::ACCENT, '#ffffff' ] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$title = $c . ' .shelfgrid-kc__title';
		$this->add_part_typography( 'title_typo', $title, [
			'font_size'   => [ 'default' => self::px( 15 ) ],
			'font_weight' => [ 'default' => '600' ],
			'line_height' => [ 'default' => [ 'size' => 1.35, 'unit' => 'em' ] ],
		] );
		$this->part_line_clamp( $title . ' a', 2 );
		$this->add_hover_colors( 'title', $title . ' a', $title . ' a:hover', self::INK, self::ACCENT );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$price = $c . ' .shelfgrid-kc__price';
		$this->add_part_typography( 'price_typo', $price, [
			'font_size'   => [ 'default' => self::px( 15 ) ],
			'font_weight' => [ 'default' => '700' ],
			'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => 'custom' ], 'size_units' => [ 'px', 'em', 'custom' ] ],
		] );
		$this->part_color( 'price_color', 'Price', self::INK, $price );
		$this->part_color( 'price_sale_color', 'Sale Price', '#dc2626', $c . '.is-on-sale .shelfgrid-kc__price ins' );
		$this->part_color( 'price_old_color', 'Old Price', self::MUTED, $price . ' del' );
		$this->end_controls_section();

		/* Colour swatches ------------------------------------------------- */
		$this->start_controls_section( 'section_swatches_style', self::part_section( 'Colour Swatches', [ 'show_swatches' ] ) );
		$swatch = $c . ' .shelfgrid-qa__foot .shelfgrid-kc__swatch';
		$this->part_slider( 'swatch_size', 'Size', 14, 24, $swatch, 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' );
		$this->add_control( 'swatch_outline', [
			'label'   => 'Outline',
			'type'    => Controls::COLOR,
			'default' => '#ffffff',
		] );
		$this->part_color( 'swatch_ring', 'Ring', 'rgba(0, 0, 0, .12)', $swatch, 'box-shadow', [ 'selectors' => [ $swatch => 'box-shadow: inset 0 0 0 1px {{VALUE}}, 0 0 0 2px {{swatch_outline.VALUE}};' ] ] );
		$this->add_part_typography( 'swatch_more_typo', $c . ' .shelfgrid-kc__swatch-more', [ 'font_size' => [ 'default' => self::px( 12 ) ] ] );
		$this->part_color( 'swatch_more_color', '"+N" Text', self::MUTED, $c . ' .shelfgrid-kc__swatch-more' );
		$this->end_controls_section();
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$icons  = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s );
		$chips  = $this->kit_variant_chips_html( $product, $s, (int) $s['qa_max'] );
		$panel  = '';
		$toggle = '';
		if ( $chips ) {
			$panel  = '<div class="shelfgrid-qa__panel shelfgrid-d-flex">' . ( '' !== $s['qa_title'] ? '<span class="shelfgrid-qa__panel-title">' . esc_html( $s['qa_title'] ) . '</span>' : '' ) . $chips . '</div>';
			$toggle = '<button type="button" class="shelfgrid-kc__icon shelfgrid-kc__qa-toggle" aria-expanded="false" aria-label="' . esc_attr( '' !== $s['qa_title'] ? $s['qa_title'] : __( 'Quick add', 'shelfgrid' ) ) . '">' . self::KC_PLUS . '</button>';
		}

		return $this->kit_card_open( $product, 'shelfgrid-qa' )
			. '<div class="shelfgrid-qa__top">'
				. $this->kit_media_html( $product, $s )
				. $this->kit_badges_html( $product, $s )
				. ( $icons ? '<div class="shelfgrid-qa__icons shelfgrid-d-flex">' . $icons . '</div>' : '' )
				. $panel . $toggle
			. '</div>'
			. '<div class="shelfgrid-qa__body shelfgrid-d-flex">'
				. $this->kit_title_html( $product )
				. '<div class="shelfgrid-qa__foot shelfgrid-d-flex">' . $this->kit_price_html( $product ) . $this->kit_swatches_html( $product, $s ) . '</div>'
			. '</div>'
			. '</div>';
	}

	/* ---------------------------------------------------------------------
	 * Control helpers (block-local; candidates for Part_Style_Controls).
	 * ------------------------------------------------------------------ */

}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Quick_Add_Block() );
	}
);
