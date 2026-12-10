<?php
/**
 * Product Spec block: a card for spec-driven products (electronics, tools, gear). Following
 * Baymard's product-list research, the key attributes are in the card itself so shoppers can
 * judge and compare without opening every product: a short spec list (the product's visible
 * attributes, then weight and dimensions), a stock line with a coloured dot ("Only 3 left"),
 * the price, Add to cart and a Compare toggle. Quick view is off by default because it adds
 * friction for spec-driven products. Grid or carousel. Built on the Product_Card_Kit trait.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Spec_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;
	use \SHELFGRID\Kit_Part_Helpers;

	const STYLE = 'shelfgrid-product-spec';

	/** Font family every part's Typography defaults to (spec values and the price use MONO). */
	const PART_FONT = 'IBM Plex Sans';

	/** Even figures for spec values and the price. */
	const MONO = 'IBM Plex Mono';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-spec';

	/** Text, accent (button, hovers) and muted text (category, labels, old price) of the default look. */
	const INK    = '#161616';
	const ACCENT = '#0f62fe';
	const MUTED  = '#6f6f6f';

	/** Hairlines: card border, spec rules. */
	const LINE      = '#e0e0e0';
	const SPEC_LINE = '#ececec';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-spec/product-spec.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-spec';
	}

	public function get_title() {
		return 'Product Spec (ShelfGrid)';
	}

	public function get_icon() {
		return 'editor-table';
	}

	public function get_keywords() {
		return [ 'product', 'specs', 'attributes', 'compare', 'electronics', 'tech', 'stock', 'woocommerce', 'shelfgrid' ];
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
				$this->add_kit_image_controls( '4/3', 'contain', [ 'size' ] );
			}
		);

		$this->register_kit_card_controls(
			[ 'show_specs', 'show_stock', 'show_compare', 'show_badges', 'show_category', 'show_rating', 'show_wishlist', 'show_cart' ],
			[
				'show_specs'   => 'Key Specs',
				'show_stock'   => 'Stock Status',
				'show_compare' => 'Compare Toggle (stand-in)',
			]
		);

		$this->start_controls_section( 'section_specs', [ 'label' => 'Specs', 'condition' => [ 'show_specs' => 'yes' ] ] );
		$this->add_control( 'spec_rows', [
			'label'       => 'Rows',
			'type'        => Controls::NUMBER,
			'inline'      => true,
			'default'     => 4,
			'min'         => 1,
			'max'         => 10,
			'description' => 'Visible product attributes first, then weight and dimensions.',
		] );
		$this->end_controls_section();

		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, card box, text column).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 4, 2, 1 ], [ 16, 12 ] );
		$this->add_general_style_controls();
		$this->add_kit_image_controls( '4/3', 'contain', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per card part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		$this->register_kit_paging_style_controls();
		$this->register_slider_style_controls(
			function () {
				$this->add_arrow_top_control( 25 );
			}
		);

		$this->set_control_defaults(
			[
				'arrow_offset' => [ 'default' => self::px( -52 ), 'tablet_default' => self::px( 6 ) ],
			]
		);

		// Not offered: the 4:3 ratio (Image > Height overrides it), the default quick view
		// template and Title Lines (Title > Line Clamp). Hidden, so their defaults still write.
		$this->hide_controls( [ 'image_ratio', 'quickview_template', 'title_lines' ] );
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, colour and spacing of the spec look is a control
	 * default here; product-spec.css keeps behaviour and structure only. Selectors start with
	 * {{WRAPPER}} .shelfgrid-spec, so they outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** Card box and text column, inside General after Gap. */
	protected function add_general_style_controls() {
		$c    = self::C;
		$body = $c . ' .shelfgrid-spec__body';
		$this->add_control( 'card_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->start_controls_tabs( 'card_style_tabs' );
		$this->start_controls_tab( 'card_style_normal', [ 'label' => 'Normal' ] );
		$this->part_color( 'card_bg', 'Background', '#ffffff', $c, 'background-color' );
		$this->add_line_border( 'card_border', $c, self::LINE );
		$this->end_controls_tab();
		$this->start_controls_tab( 'card_style_hover', [ 'label' => 'Hover' ] );
		$this->part_color( 'card_border_color_hover', 'Border Color', self::INK, $c . ':hover', 'border-color' );
		$this->part_color( 'card_underline_hover', 'Underline', self::INK, $c . ':hover', 'box-shadow', [
			'description' => 'A 1px line under the card on hover.',
			'selectors'   => [ $c . ':hover' => 'box-shadow: 0 1px 0 {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->part_dims( 'card_padding', 'Padding', self::dims( 12, 12, 12, 12 ), $c, 'padding', [ 'separator' => 'before' ] );
		$this->part_slider( 'card_radius', 'Radius', 12, 48, $c, 'border-radius: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'card_gap', 'Space Under Image', 12, 40, $c, 'gap: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->add_control( 'body_heading', [ 'label' => 'Text', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->part_dims( 'body_padding', 'Padding', self::dims( 0, 2, 0, 2 ), $body );
		$this->part_slider( 'body_gap', 'Space Between Lines', 8, 30, $body, 'gap: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'meta_gap', 'Category Row Gap', 8, 30, $c . ' .shelfgrid-spec__meta', 'gap: 4px {{SIZE}}{{UNIT}};', [ 'description' => 'Between the category and the stars.' ] );
		$this->add_control( 'buy_heading', [ 'label' => 'Buy Box', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->part_slider( 'buy_space', 'Space Above', 6, 30, $c . ' .shelfgrid-spec__buy', 'padding-top: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'buy_gap', 'Gap', 8, 30, $c . ' .shelfgrid-spec__buy', 'gap: {{SIZE}}{{UNIT}};', [ 'description' => 'Between the price row, the button and Compare.' ] );
		$this->part_slider( 'price_row_gap', 'Price Row Gap', 10, 30, $c . ' .shelfgrid-spec__price-row', 'gap: 4px {{SIZE}}{{UNIT}};', [ 'description' => 'Between the price and the stock status.' ] );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Image ----------------------------------------------------------- */
		$media = $c . ' .shelfgrid-kc__media';
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->part_image_size_controls( $media, 'contain', '4:3' );
		$this->part_color( 'image_bg', 'Background', '#f4f4f4', $media, 'background-color' );
		$this->part_slider( 'image_radius', 'Radius', 8, 48, $media, 'border-radius: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'image_padding', 'Padding', [ 'size' => 8, 'unit' => '%' ], 30, $media . ' img', 'padding: {{SIZE}}{{UNIT}};', [
			'responsive' => true,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 80 ] ],
		] );
		$this->end_controls_section();

		/* Badges ---------------------------------------------------------- */
		$this->start_controls_section( 'section_badges_style', self::part_section( 'Badges', [ 'show_badges' ] ) );
		$badges = $c . ' .shelfgrid-kc__badges';
		$badge  = $c . ' .shelfgrid-kc__badge';
		$this->part_slider( 'badges_offset', 'Offset', 8, 40, $badges, 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'badges_gap', 'Gap', 6, 20, $badges, 'gap: {{SIZE}}{{UNIT}};' );
		$this->add_part_typography( 'badge_typo', $badge, [
			'font_size'      => [ 'default' => self::px( 11 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.02, 'unit' => 'em' ] ],
		] );
		$this->part_dims( 'badge_padding', 'Padding', self::dims( 4, 10, 4, 10 ), $badge );
		$this->part_slider( 'badge_radius', 'Radius', 4, 30, $badge, 'border-radius: {{SIZE}}{{UNIT}};' );
		$this->add_control( 'badge_colors_heading', [ 'label' => 'Colours', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->part_color( 'badge_sale_color', 'Sale Text', '#ffffff', $c . ' .shelfgrid-kc__badge--sale' );
		$this->part_color( 'badge_sale_bg', 'Sale Background', self::ACCENT, $c . ' .shelfgrid-kc__badge--sale', 'background' );
		$this->part_color( 'badge_hot_color', 'Featured Text', '#ffffff', $c . ' .shelfgrid-kc__badge--hot' );
		$this->part_color( 'badge_hot_bg', 'Featured Background', '#ff5a36', $c . ' .shelfgrid-kc__badge--hot', 'background' );
		$this->part_color( 'badge_new_color', 'New Text', '#ffffff', $c . ' .shelfgrid-kc__badge--new' );
		$this->part_color( 'badge_new_bg', 'New Background', '#111111', $c . ' .shelfgrid-kc__badge--new', 'background' );
		$this->end_controls_section();

		/* Icons (heart / quick view, a row on the photo) ------------------ */
		$this->start_controls_section( 'section_icons_style', self::part_section( 'Icons', [ 'show_wishlist', 'show_quickview' ] ) );
		$icons = $c . ' .shelfgrid-spec__icons';
		$icon  = $icons . ' .shelfgrid-kc__icon';
		$this->part_slider( 'icons_offset', 'Offset', 8, 40, $icons, 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'icons_gap', 'Gap', 6, 30, $icons, 'gap: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'icon_size', 'Size', 34, 64, $icon, 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'icon_glyph_size', 'Icon Size', 18, 32, $icon . ' svg', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->add_line_border( 'icon_border', $icon, self::LINE );
		$this->part_button_colors( 'icon', $icon, [ self::INK, '#ffffff' ], [ self::ACCENT, '#ffffff' ] );
		$this->part_color( 'icon_wish_active', 'Wishlisted Heart', '#e5484d', $icons . ' .shelfgrid-kc__wish.is-active, ' . $icons . ' .shelfgrid-kc__wish.is-active:hover', 'color', [ 'separator' => 'before', 'condition' => [ 'show_wishlist' => 'yes' ] ] );
		$this->end_controls_section();

		/* Category -------------------------------------------------------- */
		$this->start_controls_section( 'section_category_style', self::part_section( 'Category', [ 'show_category' ] ) );
		$cat = $c . ' .shelfgrid-kc__cat';
		$this->add_part_typography( 'cat_typo', $cat, [
			'font_size'      => [ 'default' => self::px( 11 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'line_height'    => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.06, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->add_hover_colors( 'cat', $cat, $cat . ':hover', self::MUTED, self::ACCENT );
		$this->end_controls_section();

		/* Rating (five stars) --------------------------------------------- */
		$this->start_controls_section( 'section_rating_style', self::part_section( 'Rating', [ 'show_rating' ] ) );
		$stars = $c . ' .shelfgrid-kc__rating--stars';
		$this->part_slider( 'rating_star_size', 'Star Size', 13, 30, $stars . ' svg', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' );
		$this->part_color( 'rating_star_color', 'Stars', '#f5b301', $stars . ' .shelfgrid-kc__stars-on svg', 'fill' );
		$this->part_color( 'rating_star_off', 'Empty Stars', 'color-mix(in srgb, ' . self::MUTED . ' 40%, transparent)', $stars . ' .shelfgrid-kc__stars-off svg', 'fill' );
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

		/* Key specs (ruled two-column list) ------------------------------- */
		$this->start_controls_section( 'section_specs_style', self::part_section( 'Key Specs', [ 'show_specs' ] ) );
		$specs = $c . ' .shelfgrid-kc__specs';
		$row   = $specs . ' > div';
		$this->part_slider( 'specs_space', 'Space Above', 2, 20, $specs, 'margin-top: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'specs_row_padding', 'Row Padding', 6, 20, $row, 'padding: {{SIZE}}{{UNIT}} 0;' );
		$this->part_color( 'specs_line', 'Rules', self::SPEC_LINE, $specs, 'border-top', [
			'selectors' => [
				$specs => 'border-top: 1px solid {{VALUE}};',
				$row   => 'border-bottom: 1px solid {{VALUE}};',
			],
		] );
		$this->add_control( 'specs_dt_heading', [ 'label' => 'Labels', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_part_typography( 'specs_dt_typo', $specs . ' dt', [
			'font_size'   => [ 'default' => self::px( 12 ) ],
			'font_weight' => [ 'default' => '500' ],
			'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
		] );
		$this->part_color( 'specs_dt_color', 'Color', self::MUTED, $specs . ' dt' );
		$this->add_control( 'specs_dd_heading', [ 'label' => 'Values', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_part_typography( 'specs_dd_typo', $specs . ' dd', [
			'font_family' => [ 'default' => self::MONO ],
			'font_size'   => [ 'default' => self::px( 12 ) ],
			'font_weight' => [ 'default' => '500' ],
			'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
		] );
		$this->part_color( 'specs_dd_color', 'Color', self::INK, $specs . ' dd' );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$price = $c . ' .shelfgrid-kc__price';
		$this->add_part_typography( 'price_typo', $price, [
			'font_family'    => [ 'default' => self::MONO ],
			'font_size'      => [ 'default' => self::px( 18 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'line_height'    => [ 'default' => [ 'size' => 1.3, 'unit' => 'custom' ], 'size_units' => [ 'px', 'em', 'custom' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.02, 'unit' => 'em' ] ],
		] );
		$this->part_color( 'price_color', 'Price', self::INK, $price );
		$this->part_color( 'price_sale_color', 'Sale Price', self::INK, $price . ' ins' );
		$this->part_color( 'price_old_color', 'Old Price', self::MUTED, $price . ' del' );
		$this->end_controls_section();

		/* Stock status ---------------------------------------------------- */
		$this->start_controls_section( 'section_stock_style', self::part_section( 'Stock Status', [ 'show_stock' ] ) );
		$stock = $c . ' .shelfgrid-kc__stock';
		$this->add_part_typography( 'stock_typo', $stock, [ 'font_size' => [ 'default' => self::px( 12 ) ], 'font_weight' => [ 'default' => '600' ] ] );
		$this->part_color( 'stock_in', 'In Stock', '#1f9d55', $stock . '.is-in' );
		$this->part_color( 'stock_low', 'Low Stock', '#d97706', $stock . '.is-low' );
		$this->part_color( 'stock_out', 'Out of Stock', '#dc2626', $stock . '.is-out' );
		$this->end_controls_section();

		/* Add to Cart (full-width button) --------------------------------- */
		$this->start_controls_section( 'section_cart_style', self::part_section( 'Add to Cart', [ 'show_cart' ] ) );
		$btn = $c . ' .shelfgrid-kc__cart--pill';
		$this->add_part_typography( 'cart_typo', $btn, [
			'font_size'   => [ 'default' => self::px( 14 ) ],
			'font_weight' => [ 'default' => '600' ],
			'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
		] );
		$this->part_slider( 'cart_height', 'Height', 42, 72, $btn, 'height: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_dims( 'cart_padding', 'Padding', self::dims( 0, 14, 0, 14 ), $btn );
		$this->part_slider( 'cart_radius', 'Radius', 6, 40, $btn, 'border-radius: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'cart_gap', 'Icon Gap', 8, 20, $btn, 'gap: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'cart_icon_size', 'Icon Size', 16, 30, $btn . ' svg', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' );
		$this->part_button_colors( 'cart', $btn, [ '#ffffff', self::ACCENT ], [ '#ffffff', 'color-mix(in srgb, ' . self::ACCENT . ' 80%, #000)' ] );
		$this->end_controls_section();

		/* Compare toggle -------------------------------------------------- */
		$this->start_controls_section( 'section_compare_style', self::part_section( 'Compare', [ 'show_compare' ] ) );
		$cmp = $c . ' .shelfgrid-kc__compare';
		$this->add_part_typography( 'compare_typo', $cmp, [
			'font_size'   => [ 'default' => self::px( 12 ) ],
			'font_weight' => [ 'default' => '600' ],
			'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
		] );
		$this->part_color( 'compare_color', 'Text', self::MUTED, $cmp . ', ' . $cmp . ':focus' );
		$this->part_color( 'compare_color_active', 'Hover / Chosen Text', self::INK, $cmp . ':hover, ' . $cmp . '.is-active' );
		$this->part_color( 'compare_box_active', 'Chosen Box', self::ACCENT, $cmp . '.is-active .shelfgrid-kc__compare-box', 'background', [
			'selectors' => [ $cmp . '.is-active .shelfgrid-kc__compare-box' => 'border-color: {{VALUE}}; background: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$cat     = $this->kit_category_html( $product, $s );
		$rat     = $this->kit_rating_html( $product, $s, 'stars' );
		$compare = 'yes' === $s['show_compare'] ? $this->kit_compare_html( $product ) : '';
		$icons   = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s );

		return $this->kit_card_open( $product, 'shelfgrid-spec' )
			. '<div class="shelfgrid-spec__top">'
				. $this->kit_media_html( $product, $s )
				. $this->kit_badges_html( $product, $s )
				. ( $icons ? '<div class="shelfgrid-spec__icons shelfgrid-d-flex">' . $icons . '</div>' : '' )
			. '</div>'
			. '<div class="shelfgrid-spec__body shelfgrid-d-flex">'
				. ( $cat || $rat ? '<div class="shelfgrid-spec__meta shelfgrid-d-flex">' . $cat . $rat . '</div>' : '' )
				. $this->kit_title_html( $product )
				. ( 'yes' === $s['show_specs'] ? $this->kit_specs_html( $product, (int) $s['spec_rows'] ) : '' )
				. '<div class="shelfgrid-spec__buy shelfgrid-d-flex">'
					. '<div class="shelfgrid-spec__price-row shelfgrid-d-flex">' . $this->kit_price_html( $product ) . ( 'yes' === $s['show_stock'] ? $this->kit_stock_status_html( $product ) : '' ) . '</div>'
					. $this->kit_cart_html( $product, $s, 'pill' )
					. $compare
				. '</div>'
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
		$plugin->register_block( new Product_Spec_Block() );
	}
);
