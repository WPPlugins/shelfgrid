<?php
/**
 * Product Swiss block: a Swiss / brutalist grid. Cards share hairline rules (no gaps, no
 * rounding) on a cream ground; each opens with a monospace index ("N° 01") and category; photos
 * are greyscale until hovered; titles are tight uppercase grotesque; price and stock are
 * monospace and the highest-contrast text; one hot accent is kept for hover and the full-width
 * "Add to cart +" bar. Square heart and quick view buttons appear on the photo. Grid or
 * carousel. Built on the Product_Card_Kit trait.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Swiss_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;
	use \SHELFGRID\Kit_Part_Helpers;

	const STYLE = 'shelfgrid-product-swiss';

	/** Font family every part's Typography defaults to (index, price, stock, badges and the bar use MONO). */
	const PART_FONT = 'Familjen Grotesk';

	/** Monospace of the index line, badges, price, stock and the Add to cart bar. */
	const MONO = 'JetBrains Mono';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-swiss';

	/** Ink (text, rules, buttons), accent (sale, hovers), muted text and the cream card of the default look. */
	const INK    = '#0e0e0e';
	const ACCENT = '#ff4d00';
	const MUTED  = '#6d6a64';
	const CREAM  = '#f2efe8';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-swiss/product-swiss.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-swiss';
	}

	public function get_title() {
		return 'Product Swiss (ShelfGrid)';
	}

	public function get_icon() {
		return 'grid-view';
	}

	public function get_keywords() {
		return [ 'product', 'swiss', 'brutalist', 'minimal', 'grid', 'typography', 'woocommerce', 'shelfgrid' ];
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
			[ 'show_stock', 'show_second_image', 'show_badges', 'show_category', 'show_wishlist', 'show_quickview', 'show_cart' ],
			[ 'show_stock' => 'Stock Status' ],
			function () {
				$this->add_control( 'index_prefix', [
					'label'     => 'Index Prefix',
					'type'      => Controls::TEXT,
					'default'   => 'N°',
					'separator' => 'before',
				] );
			}
		);
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, card box, rules).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		// 1px gaps: the cards' hairline rules fill them.
		$this->add_carousel_layout_controls( 'grid', [ 4, 2, 2 ], [ 1, 1 ] );
		$this->add_general_style_controls();
		$this->add_kit_image_controls( '4/5', 'contain', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per card part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		$this->register_kit_paging_style_controls();
		$this->register_slider_style_controls(
			function () {
				$this->add_arrow_top_control( 45 );
			}
		);

		$this->set_control_defaults(
			[
				'arrow_offset' => [ 'default' => self::px( -48 ), 'tablet_default' => self::px( 6 ) ],
			]
		);

		// Not offered: the 4:5 ratio (Image > Height overrides it), the default quick view
		// template and Title Lines (Title > Line Clamp). Hidden, so their defaults still write.
		$this->hide_controls( [ 'image_ratio', 'quickview_template', 'title_lines' ] );
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, colour, rule and font of the Swiss look is a control
	 * default here; product-swiss.css keeps behaviour and structure only. Selectors start with
	 * {{WRAPPER}} .shelfgrid-swiss, so they outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** Card box and the hairline rules, inside General after Gap. */
	protected function add_general_style_controls() {
		$c = self::C;
		$this->add_control( 'card_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->part_color( 'card_bg', 'Background', self::CREAM, $c, 'background-color' );
		$this->part_color( 'card_bg_hover', 'Hover Background', '#ffffff', $c . ':hover', 'background-color' );
		$this->part_color( 'rule_color', 'Rules', self::INK, $c, 'box-shadow', [
			'description' => 'The hairlines round each card (meeting in the 1px gaps) and between its parts.',
			'selectors'   => [
				$c                                  => 'box-shadow: 0 0 0 1px {{VALUE}};',
				$c . ' .shelfgrid-swiss__head'      => 'border-bottom: 1px solid {{VALUE}};',
				$c . ' .shelfgrid-swiss__body'      => 'border-top: 1px solid {{VALUE}};',
				$c . ' .shelfgrid-kc__cart--text'   => 'border-top: 1px solid {{VALUE}};',
			],
		] );
		$this->part_slider( 'card_gap', 'Space Between Parts', 0, 30, $c, 'gap: {{SIZE}}{{UNIT}};' );
		$this->add_control( 'track_padding', [
			'label'       => 'Carousel Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'default'     => self::dims( 1, 1, 1, 1 ),
			'description' => 'Keeps the outer rules inside the carousel.',
			'condition'   => [ 'layout' => 'slider' ],
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-carousel .splide__track' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'body_heading', [ 'label' => 'Text', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->part_dims( 'body_padding', 'Padding', self::dims( 12, 12, 12, 12 ), $c . ' .shelfgrid-swiss__body', 'padding', [ 'mobile_default' => self::dims( 10, 10, 10, 10 ) ] );
		$this->part_slider( 'body_gap', 'Space Between Lines', 10, 30, $c . ' .shelfgrid-swiss__body', 'gap: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'line_gap', 'Price Row Gap', 10, 30, $c . ' .shelfgrid-swiss__line', 'gap: 4px {{SIZE}}{{UNIT}};', [ 'description' => 'Between the price and the stock status.' ] );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Index line ("N° 01 · Category") --------------------------------- */
		$head = $c . ' .shelfgrid-swiss__head';
		$this->start_controls_section( 'section_index_style', [ 'label' => 'Index Line', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'head_typo', $head, [
			'font_family'    => [ 'default' => self::MONO ],
			'font_size'      => [ 'default' => self::px( 11 ) ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.04, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->part_dims( 'head_padding', 'Padding', self::dims( 10, 12, 10, 12 ), $head );
		$this->part_slider( 'head_gap', 'Gap', 10, 30, $head, 'gap: {{SIZE}}{{UNIT}};' );
		$this->part_color( 'head_color', 'Index', self::INK, $head );
		$this->add_control( 'head_index_weight', [
			'label'     => 'Index Weight',
			'type'      => Controls::SELECT,
			'default'   => '700',
			'options'   => [ '400' => 'Normal', '500' => 'Medium', '600' => 'Semi bold', '700' => 'Bold' ],
			'selectors' => [ $head . ' .shelfgrid-swiss__idx' => 'font-weight: {{VALUE}};' ],
		] );
		$this->part_color( 'head_cat_color', 'Category', self::MUTED, $head . ' .shelfgrid-swiss__cat', 'color', [ 'condition' => [ 'show_category' => 'yes' ] ] );
		$this->end_controls_section();

		/* Image ----------------------------------------------------------- */
		$media = $c . ' .shelfgrid-kc__media';
		$img   = $media . ' img';
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->part_image_size_controls( $media, 'contain', '4:5' );
		$this->add_control( 'greyscale', [
			'label'     => 'Greyscale Until Hover',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'selectors' => [
				$img                               => 'filter: grayscale(1) contrast(1.05);',
				$c . ':hover .shelfgrid-kc__media img' => 'filter: none;',
			],
		] );
		$this->part_color( 'image_bg', 'Background', 'transparent', $media, 'background-color' );
		$this->part_slider( 'image_radius', 'Radius', 0, 48, $media, 'border-radius: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'image_padding', 'Padding', [ 'size' => 10, 'unit' => '%' ], 30, $img, 'padding: {{SIZE}}{{UNIT}};', [
			'responsive' => true,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 80 ] ],
		] );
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
		$this->part_slider( 'badges_gap', 'Gap', 0, 20, $badges, 'gap: {{SIZE}}{{UNIT}};' );
		$this->add_part_typography( 'badge_typo', $badge, [
			'font_family'    => [ 'default' => self::MONO ],
			'font_size'      => [ 'default' => self::px( 10 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.04, 'unit' => 'em' ] ],
		] );
		$this->part_dims( 'badge_padding', 'Padding', self::dims( 4, 7, 4, 7 ), $badge );
		$this->part_slider( 'badge_radius', 'Radius', 0, 30, $badge, 'border-radius: {{SIZE}}{{UNIT}};' );
		$this->add_control( 'badge_colors_heading', [ 'label' => 'Colours', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->part_color( 'badge_sale_color', 'Sale Text', '#ffffff', $c . ' .shelfgrid-kc__badge--sale' );
		$this->part_color( 'badge_sale_bg', 'Sale Background', self::ACCENT, $c . ' .shelfgrid-kc__badge--sale', 'background' );
		$this->part_color( 'badge_color', 'Featured / New Text', self::CREAM, $c . ' .shelfgrid-kc__badge--hot, ' . $c . ' .shelfgrid-kc__badge--new' );
		$this->part_color( 'badge_bg', 'Featured / New Background', self::INK, $c . ' .shelfgrid-kc__badge--hot, ' . $c . ' .shelfgrid-kc__badge--new', 'background' );
		$this->end_controls_section();

		/* Icons (square heart / quick view on the photo) ------------------ */
		$this->start_controls_section( 'section_icons_style', self::part_section( 'Icons', [ 'show_wishlist', 'show_quickview' ] ) );
		$icons = $c . ' .shelfgrid-swiss__icons';
		$icon  = $icons . ' .shelfgrid-kc__icon';
		$this->part_slider( 'icons_offset', 'Offset', 10, 40, $icons, 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'icons_gap', 'Gap', 1, 20, $icon . ' + .shelfgrid-kc__icon', 'margin-top: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'icon_size', 'Size', 36, 64, $icon, 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'icon_glyph_size', 'Icon Size', 18, 32, $icon . ' svg', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'icon_radius', 'Radius', 0, 30, $icon, 'border-radius: {{SIZE}}{{UNIT}};' );
		$this->part_button_colors( 'icon', $icon, [ self::CREAM, self::INK ], [ '#ffffff', self::ACCENT ] );
		$this->part_color( 'icon_wish_active', 'Wishlisted Heart', '#ffffff', $icons . ' .shelfgrid-kc__wish.is-active, ' . $icons . ' .shelfgrid-kc__wish.is-active:hover', 'color', [ 'separator' => 'before', 'condition' => [ 'show_wishlist' => 'yes' ] ] );
		$this->part_color( 'icon_wish_active_bg', 'Wishlisted Background', self::ACCENT, $icons . ' .shelfgrid-kc__wish.is-active, ' . $icons . ' .shelfgrid-kc__wish.is-active:hover', 'background', [ 'condition' => [ 'show_wishlist' => 'yes' ] ] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$title = $c . ' .shelfgrid-kc__title';
		$this->add_part_typography( 'title_typo', $title, [
			'font_size'      => [ 'default' => self::px( 17 ), 'mobile_default' => self::px( 14 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'line_height'    => [ 'default' => [ 'size' => 1.05, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.02, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->part_line_clamp( $title . ' a', 2 );
		$this->add_hover_colors( 'title', $title . ' a', $title . ' a:hover', self::INK, self::ACCENT );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$price = $c . ' .shelfgrid-kc__price';
		$this->add_part_typography( 'price_typo', $price, [
			'font_family' => [ 'default' => self::MONO ],
			'font_size'   => [ 'default' => self::px( 15 ) ],
			'font_weight' => [ 'default' => '700' ],
			'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => 'custom' ], 'size_units' => [ 'px', 'em', 'custom' ] ],
		] );
		$this->part_color( 'price_color', 'Price', self::INK, $price );
		$this->part_color( 'price_sale_color', 'Sale Price', self::ACCENT, $price . ' ins' );
		$this->part_color( 'price_old_color', 'Old Price', self::MUTED, $price . ' del' );
		$this->end_controls_section();

		/* Stock status ---------------------------------------------------- */
		$this->start_controls_section( 'section_stock_style', self::part_section( 'Stock Status', [ 'show_stock' ] ) );
		$stock = $c . ' .shelfgrid-kc__stock';
		$this->add_part_typography( 'stock_typo', $stock, [
			'font_family'    => [ 'default' => self::MONO ],
			'font_size'      => [ 'default' => self::px( 11 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.02, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->add_control( 'stock_dot', [
			'label'                => 'Dot',
			'type'                 => Controls::SELECT,
			'default'              => 'square',
			'options'              => [ 'square' => 'Square', 'round' => 'Round with halo' ],
			'selectors_dictionary' => [
				'square' => 'border-radius: 0; box-shadow: none',
				'round'  => 'border-radius: 50%; box-shadow: 0 0 0 3px color-mix(in srgb, currentColor 20%, transparent)',
			],
			'selectors'            => [ $stock . '::before' => '{{VALUE}};' ],
		] );
		$this->part_color( 'stock_in', 'In Stock', '#1f9d55', $stock . '.is-in' );
		$this->part_color( 'stock_low', 'Low Stock', '#d97706', $stock . '.is-low' );
		$this->part_color( 'stock_out', 'Out of Stock', '#dc2626', $stock . '.is-out' );
		$this->end_controls_section();

		/* Add to Cart (full-width bar) ------------------------------------ */
		$this->start_controls_section( 'section_cart_style', self::part_section( 'Add to Cart', [ 'show_cart' ] ) );
		$btn = $c . ' .shelfgrid-kc__cart--text';
		$this->add_part_typography( 'cart_typo', $btn, [
			'font_family'    => [ 'default' => self::MONO ],
			'font_size'      => [ 'default' => self::px( 12 ), 'mobile_default' => self::px( 11 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'line_height'    => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.06, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->part_slider( 'cart_height', 'Height', 44, 72, $btn, 'height: {{SIZE}}{{UNIT}};', [ 'responsive' => true, 'mobile_default' => self::px( 40 ) ] );
		$this->part_dims( 'cart_padding', 'Padding', self::dims( 0, 12, 0, 12 ), $btn, 'padding', [ 'mobile_default' => self::dims( 0, 10, 0, 10 ) ] );
		$this->part_slider( 'cart_radius', 'Radius', 0, 30, $btn, 'border-radius: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'cart_gap', 'Icon Gap', 10, 30, $btn, 'gap: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'cart_icon_size', 'Icon Size', 16, 30, $btn . ' svg', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' );
		$this->part_button_colors( 'cart', $btn, [ self::CREAM, self::INK ], [ '#ffffff', self::ACCENT ] );
		$this->end_controls_section();
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$icons = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s );
		$terms = 'yes' === $s['show_category'] ? get_the_terms( $product->get_id(), 'product_cat' ) : [];
		$cat   = $terms && ! is_wp_error( $terms ) ? $terms[0]->name : '';

		return $this->kit_card_open( $product, 'shelfgrid-swiss' )
			. '<div class="shelfgrid-swiss__head shelfgrid-d-flex"><span class="shelfgrid-swiss__idx">' . esc_html( trim( $s['index_prefix'] . ' ' . sprintf( '%02d', $index + 1 ) ) ) . '</span>'
				. ( $cat ? '<span class="shelfgrid-swiss__cat">' . esc_html( $cat ) . '</span>' : '' ) . '</div>'
			. '<div class="shelfgrid-swiss__top">'
				. $this->kit_media_html( $product, $s )
				. $this->kit_badges_html( $product, $s )
				. ( $icons ? '<div class="shelfgrid-swiss__icons shelfgrid-d-flex">' . $icons . '</div>' : '' )
			. '</div>'
			. '<div class="shelfgrid-swiss__body shelfgrid-d-flex">'
				. $this->kit_title_html( $product )
				. '<div class="shelfgrid-swiss__line shelfgrid-d-flex">' . $this->kit_price_html( $product ) . ( 'yes' === $s['show_stock'] ? $this->kit_stock_status_html( $product ) : '' ) . '</div>'
			. '</div>'
			. $this->kit_cart_html( $product, $s, 'text' )
			. '</div>';
	}

	/* ---------------------------------------------------------------------
	 * Control helpers (block-local; candidates for Part_Style_Controls).
	 * ------------------------------------------------------------------ */

}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Swiss_Block() );
	}
);
