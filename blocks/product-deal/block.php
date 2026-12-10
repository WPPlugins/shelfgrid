<?php
/**
 * Product Deal block: honest deal cards. Urgency comes only from real product data, because
 * fake countdowns and always-low stock bars count as deceptive patterns (FTC, EU consumer
 * authorities): a live countdown shows only when the sale has an end date (it stops at zero and
 * never restarts), and the sold / available bar only for products that track stock. Plus a
 * "Save $X" chip, the discount badge, heart and quick view, and a full-width Add to cart.
 * Defaults to on-sale products. Grid or carousel. Built on the Product_Card_Kit trait.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Deal_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;
	use \SHELFGRID\Kit_Part_Helpers;

	const STYLE = 'shelfgrid-product-deal';

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'Sora';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-deal';

	/** Text, accent (sale price, deal parts, hovers) and muted text (rating count, old price) of the default look. */
	const INK    = '#18181b';
	const ACCENT = '#e11d48';
	const MUTED  = '#71717a';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-deal/product-deal.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-deal';
	}

	public function get_title() {
		return 'Product Deal (ShelfGrid)';
	}

	public function get_icon() {
		return 'clock';
	}

	public function get_keywords() {
		return [ 'product', 'deal', 'sale', 'countdown', 'offer', 'discount', 'stock', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		// No Heading section: put a Heading / Button block next to it.
		// Products popover (the query + the category filter switch), then Image Size below it.
		$this->register_query_controls(
			4,
			'on_sale',
			function () {
				$this->add_query_filter_controls();
			},
			function () {
				$this->add_kit_image_controls( '1/1', 'contain', [ 'size' ] );
			}
		);

		$this->register_kit_card_controls(
			[ 'show_savings', 'show_countdown', 'show_stockbar', 'show_second_image', 'show_badges', 'show_rating', 'show_wishlist', 'show_quickview', 'show_cart' ],
			[
				'show_savings'   => '"Save $X" Chip',
				'show_countdown' => 'Countdown (only with a real sale end date)',
				'show_stockbar'  => 'Sold / Available Bar (only for stock-tracked products)',
			]
		);
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, card box, text column).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 4, 2, 1 ], [ 20, 12 ] );
		$this->add_general_style_controls();
		$this->add_kit_image_controls( '1/1', 'contain', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per card part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		$this->register_kit_paging_style_controls();
		$this->register_slider_style_controls(
			function () {
				$this->add_arrow_top_control( 30 );
			}
		);

		$this->set_control_defaults(
			[
				'arrow_offset' => [ 'default' => self::px( -52 ), 'tablet_default' => self::px( 6 ) ],
			]
		);

		// Not offered: the square ratio (Image > Height overrides it), the default quick view
		// template and Title Lines (Title > Line Clamp). Hidden, so their defaults still write.
		$this->hide_controls( [ 'image_ratio', 'quickview_template', 'title_lines' ] );
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, colour and spacing of the deal look is a control
	 * default here; product-deal.css keeps behaviour and structure only. Selectors start with
	 * {{WRAPPER}} .shelfgrid-deal, so they outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** Card box and text column, inside General after Gap. */
	protected function add_general_style_controls() {
		$c    = self::C;
		$body = $c . ' .shelfgrid-deal__body';
		$this->add_control( 'card_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->start_controls_tabs( 'card_style_tabs' );
		$this->start_controls_tab( 'card_style_normal', [ 'label' => 'Normal' ] );
		$this->part_color( 'card_bg', 'Background', '#ffffff', $c, 'background-color' );
		$this->add_line_border( 'card_border', $c, '#ececef' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'card_style_hover', [ 'label' => 'Hover' ] );
		$this->part_color( 'card_border_color_hover', 'Border Color', 'color-mix(in srgb, ' . self::ACCENT . ' 35%, #ececef)', $c . ':hover', 'border-color' );
		$this->part_preset( 'card_shadow_hover', 'Shadow', $c . ':hover', 'box-shadow', [
			'glow' => [ 'Accent glow', '0 16px 36px -20px color-mix(in srgb, ' . self::ACCENT . ' 45%, transparent)' ],
			'soft' => [ 'Soft', '0 16px 36px -20px rgba(0, 0, 0, .25)' ],
			'none' => [ 'None', 'none' ],
		], 'glow' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->part_dims( 'card_padding', 'Padding', self::dims( 12, 12, 12, 12 ), $c, 'padding', [ 'separator' => 'before' ] );
		$this->part_slider( 'card_radius', 'Radius', 20, 48, $c, 'border-radius: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'card_gap', 'Space Under Image', 14, 40, $c, 'gap: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->add_control( 'body_heading', [ 'label' => 'Text', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->part_dims( 'body_padding', 'Padding', self::dims( 0, 4, 4, 4 ), $body );
		$this->part_slider( 'body_gap', 'Space Between Lines', 10, 30, $body, 'gap: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'row_gap', 'Rating Row Gap', 6, 30, $c . ' .shelfgrid-deal__row', 'gap: {{SIZE}}{{UNIT}}; min-height: 24px;', [ 'description' => 'Between the rating and the "Save" chip.' ] );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Image ----------------------------------------------------------- */
		$media = $c . ' .shelfgrid-kc__media';
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->part_image_size_controls( $media, 'contain', 'square' );
		$this->part_color( 'image_bg', 'Background', '#f6f6f7', $media, 'background-color' );
		$this->part_slider( 'image_radius', 'Radius', 14, 48, $media, 'border-radius: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'image_padding', 'Padding', [ 'size' => 10, 'unit' => '%' ], 30, $media . ' img', 'padding: {{SIZE}}{{UNIT}};', [
			'responsive' => true,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 80 ] ],
		] );
		$this->part_preset( 'image_hover', 'Hover Effect', '@media (hover: hover) ' . $c . ':hover .shelfgrid-kc__media img', 'transform', [
			'zoom' => [ 'Zoom', 'scale(1.04)' ],
			'none' => [ 'None', 'none' ],
		], 'zoom' );
		$this->end_controls_section();

		/* Badges ---------------------------------------------------------- */
		$this->start_controls_section( 'section_badges_style', self::part_section( 'Badges', [ 'show_badges' ] ) );
		$badges = $c . ' .shelfgrid-kc__badges';
		$badge  = $c . ' .shelfgrid-kc__badge';
		$sale   = $c . ' .shelfgrid-kc__badge--sale';
		$this->part_slider( 'badges_offset', 'Offset', 10, 40, $badges, 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'badges_gap', 'Gap', 6, 20, $badges, 'gap: {{SIZE}}{{UNIT}};' );
		$this->add_part_typography( 'badge_typo', $badge, [
			'font_size'      => [ 'default' => self::px( 11 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.02, 'unit' => 'em' ] ],
		] );
		$this->part_dims( 'badge_padding', 'Padding', self::dims( 4, 10, 4, 10 ), $badge );
		$this->part_slider( 'badge_radius', 'Radius', 999, 999, $badge, 'border-radius: {{SIZE}}{{UNIT}};' );
		$this->add_control( 'badge_sale_heading', [ 'label' => 'Sale Badge (the discount)', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->part_slider( 'badge_sale_size', 'Font Size', 13, 24, $sale, 'font-size: {{SIZE}}{{UNIT}};' );
		$this->part_dims( 'badge_sale_padding', 'Padding', self::dims( 6, 10, 6, 10 ), $sale );
		$this->part_slider( 'badge_sale_radius', 'Radius', 8, 30, $sale, 'border-radius: {{SIZE}}{{UNIT}};' );
		$this->part_color( 'badge_sale_color', 'Text', '#ffffff', $sale );
		$this->part_color( 'badge_sale_bg', 'Background', self::ACCENT, $sale, 'background' );
		$this->add_control( 'badge_other_heading', [ 'label' => 'Featured / New', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->part_color( 'badge_hot_color', 'Featured Text', '#ffffff', $c . ' .shelfgrid-kc__badge--hot' );
		$this->part_color( 'badge_hot_bg', 'Featured Background', '#ff5a36', $c . ' .shelfgrid-kc__badge--hot', 'background' );
		$this->part_color( 'badge_new_color', 'New Text', '#ffffff', $c . ' .shelfgrid-kc__badge--new' );
		$this->part_color( 'badge_new_bg', 'New Background', '#111111', $c . ' .shelfgrid-kc__badge--new', 'background' );
		$this->end_controls_section();

		/* Icons (heart / quick view on the photo) ------------------------- */
		$this->start_controls_section( 'section_icons_style', self::part_section( 'Icons', [ 'show_wishlist', 'show_quickview' ] ) );
		$icons = $c . ' .shelfgrid-deal__icons';
		$icon  = $icons . ' .shelfgrid-kc__icon';
		$this->part_slider( 'icons_offset', 'Offset', 10, 40, $icons, 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'icons_gap', 'Gap', 8, 30, $icons, 'gap: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'icon_size', 'Size', 40, 64, $icon, 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'icon_glyph_size', 'Icon Size', 18, 32, $icon . ' svg', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_preset( 'icon_shadow', 'Shadow', $icon, 'box-shadow', [
			'soft' => [ 'Soft', '0 2px 10px rgba(20, 20, 30, .1)' ],
			'none' => [ 'None', 'none' ],
		], 'soft' );
		$this->part_button_colors( 'icon', $icon, [ self::INK, '#ffffff' ], [ self::ACCENT, '#ffffff' ] );
		$this->part_color( 'icon_wish_active', 'Wishlisted Heart', '#e5484d', $icons . ' .shelfgrid-kc__wish.is-active, ' . $icons . ' .shelfgrid-kc__wish.is-active:hover', 'color', [ 'separator' => 'before', 'condition' => [ 'show_wishlist' => 'yes' ] ] );
		$this->end_controls_section();

		/* Rating ---------------------------------------------------------- */
		$this->start_controls_section( 'section_rating_style', self::part_section( 'Rating', [ 'show_rating' ] ) );
		$rating = $c . ' .shelfgrid-kc__rating';
		$this->add_part_typography( 'rating_typo', $rating, [
			'font_size'   => [ 'default' => self::px( 13 ) ],
			'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
		] );
		$this->part_color( 'rating_color', 'Count', self::MUTED, $rating );
		$this->part_color( 'rating_value_color', 'Average', self::INK, $rating . ' b' );
		$this->part_color( 'rating_star_color', 'Star', '#f5b301', $rating . ' > svg', 'fill' );
		$this->part_slider( 'rating_star_size', 'Star Size', 14, 30, $rating . ' > svg', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' );
		$this->end_controls_section();

		/* "Save $X" chip -------------------------------------------------- */
		$this->start_controls_section( 'section_save_style', self::part_section( 'Save Chip', [ 'show_savings' ] ) );
		$save = $c . ' .shelfgrid-kc__save';
		$this->add_part_typography( 'save_typo', $save, [
			'font_size'   => [ 'default' => self::px( 12 ) ],
			'font_weight' => [ 'default' => '700' ],
			'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
		] );
		$this->part_color( 'save_color', 'Text', self::ACCENT, $save );
		$this->part_color( 'save_bg', 'Background', 'color-mix(in srgb, ' . self::ACCENT . ' 12%, transparent)', $save, 'background' );
		$this->part_dims( 'save_padding', 'Padding', self::dims( 4, 10, 4, 10 ), $save );
		$this->part_slider( 'save_radius', 'Radius', 999, 999, $save, 'border-radius: {{SIZE}}{{UNIT}};' );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$title = $c . ' .shelfgrid-kc__title';
		$this->add_part_typography( 'title_typo', $title, [
			'font_size'      => [ 'default' => self::px( 16 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'line_height'    => [ 'default' => [ 'size' => 1.35, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.01, 'unit' => 'em' ] ],
		] );
		$this->part_line_clamp( $title . ' a', 2 );
		$this->add_hover_colors( 'title', $title . ' a', $title . ' a:hover', self::INK, self::ACCENT );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$price = $c . ' .shelfgrid-kc__price';
		$this->add_part_typography( 'price_typo', $price, [
			'font_size'      => [ 'default' => self::px( 22 ) ],
			'font_weight'    => [ 'default' => '800' ],
			'line_height'    => [ 'default' => [ 'size' => 1.3, 'unit' => 'custom' ], 'size_units' => [ 'px', 'em', 'custom' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.02, 'unit' => 'em' ] ],
		] );
		$this->part_color( 'price_color', 'Price', self::INK, $price );
		$this->part_color( 'price_sale_color', 'Sale Price', self::ACCENT, $c . '.is-on-sale .shelfgrid-kc__price ins' );
		$this->part_color( 'price_old_color', 'Old Price', self::MUTED, $price . ' del' );
		$this->part_slider( 'price_old_size', 'Old Price Size', 14, 30, $price . ' del', 'font-size: {{SIZE}}{{UNIT}};' );
		$this->end_controls_section();

		/* Countdown ------------------------------------------------------- */
		$this->start_controls_section( 'section_countdown_style', self::part_section( 'Countdown', [ 'show_countdown' ] ) );
		$cd   = $c . ' .shelfgrid-kc__countdown';
		$unit = $c . ' .shelfgrid-kc__cd-unit';
		$this->part_color( 'cd_bg', 'Background', 'color-mix(in srgb, ' . self::ACCENT . ' 7%, #fff)', $cd, 'background' );
		$this->part_slider( 'cd_padding', 'Padding', 10, 30, $cd, 'padding: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'cd_radius', 'Radius', 12, 30, $cd, 'border-radius: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'cd_gap', 'Gap', 6, 20, $cd, 'gap: {{SIZE}}{{UNIT}};' );
		$this->add_control( 'cd_label_heading', [ 'label' => '"Ends in" Label', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_part_typography( 'cd_label_typo', $c . ' .shelfgrid-kc__cd-label', [
			'font_size'      => [ 'default' => self::px( 11 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.08, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->part_color( 'cd_label_color', 'Color', self::ACCENT, $c . ' .shelfgrid-kc__cd-label' );
		$this->add_control( 'cd_unit_heading', [ 'label' => 'Tiles', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->part_color( 'cd_unit_bg', 'Background', self::INK, $unit, 'background' );
		$this->part_color( 'cd_unit_color', 'Text', '#ffffff', $unit );
		$this->part_dims( 'cd_unit_padding', 'Padding', self::dims( 7, 2, 7, 2 ), $unit );
		$this->part_slider( 'cd_unit_radius', 'Radius', 9, 30, $unit, 'border-radius: {{SIZE}}{{UNIT}};' );
		$this->add_part_typography( 'cd_num_typo', $unit . ' b', [ 'font_size' => [ 'default' => self::px( 17 ) ], 'font_weight' => [ 'default' => '700' ] ] );
		$this->add_part_typography( 'cd_word_typo', $unit . ' i', [
			'font_size'      => [ 'default' => self::px( 9 ) ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.06, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->part_color( 'cd_ended_color', '"Deal ended" Text', self::MUTED, $c . ' .shelfgrid-kc__cd-ended', 'color', [ 'separator' => 'before' ] );
		$this->end_controls_section();

		/* Sold / available bar -------------------------------------------- */
		$this->start_controls_section( 'section_stockbar_style', self::part_section( 'Stock Bar', [ 'show_stockbar' ] ) );
		$text  = $c . ' .shelfgrid-kc__stockbar-text';
		$track = $c . ' .shelfgrid-kc__stockbar-track';
		$this->add_part_typography( 'stockbar_typo', $text, [ 'font_size' => [ 'default' => self::px( 12 ) ] ] );
		$this->part_color( 'stockbar_color', 'Text', self::MUTED, $text );
		$this->part_color( 'stockbar_num_color', 'Numbers', self::INK, $text . ' b' );
		$this->part_slider( 'stockbar_height', 'Bar Height', 6, 20, $track, 'height: {{SIZE}}{{UNIT}};' );
		$this->part_color( 'stockbar_track', 'Track', 'color-mix(in srgb, ' . self::MUTED . ' 18%, transparent)', $track, 'background' );
		$this->part_color( 'stockbar_fill', 'Fill', self::ACCENT, $track . ' span', 'background', [
			'selectors' => [ $track . ' span' => 'background: linear-gradient(90deg, color-mix(in srgb, {{VALUE}} 70%, #ffb200), {{VALUE}});' ],
		] );
		$this->end_controls_section();

		/* Add to Cart (full-width pill) ----------------------------------- */
		$this->start_controls_section( 'section_cart_style', self::part_section( 'Add to Cart', [ 'show_cart' ] ) );
		$btn = $c . ' .shelfgrid-kc__cart--pill';
		$this->add_part_typography( 'cart_typo', $btn, [
			'font_size'   => [ 'default' => self::px( 14 ) ],
			'font_weight' => [ 'default' => '700' ],
			'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
		] );
		$this->part_slider( 'cart_height', 'Height', 46, 72, $btn, 'height: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_dims( 'cart_padding', 'Padding', self::dims( 0, 16, 0, 16 ), $btn );
		$this->part_slider( 'cart_radius', 'Radius', 12, 40, $btn, 'border-radius: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'cart_gap', 'Icon Gap', 8, 20, $btn, 'gap: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'cart_icon_size', 'Icon Size', 18, 30, $btn . ' svg', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' );
		$this->part_button_colors( 'cart', $btn, [ '#ffffff', self::INK ], [ '#ffffff', self::ACCENT ] );
		$this->end_controls_section();
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$icons = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s );
		$rat   = $this->kit_rating_html( $product, $s );
		$save  = 'yes' === $s['show_savings'] ? $this->kit_savings_html( $product ) : '';

		return $this->kit_card_open( $product, 'shelfgrid-deal' )
			. '<div class="shelfgrid-deal__top">'
				. $this->kit_media_html( $product, $s )
				. $this->kit_badges_html( $product, $s )
				. ( $icons ? '<div class="shelfgrid-deal__icons shelfgrid-d-flex">' . $icons . '</div>' : '' )
			. '</div>'
			. '<div class="shelfgrid-deal__body shelfgrid-d-flex">'
				. ( $rat || $save ? '<div class="shelfgrid-deal__row shelfgrid-d-flex">' . $rat . $save . '</div>' : '' )
				. $this->kit_title_html( $product )
				. $this->kit_price_html( $product )
				. ( 'yes' === $s['show_countdown'] ? $this->kit_countdown_html( $product ) : '' )
				. ( 'yes' === $s['show_stockbar'] ? $this->kit_stock_bar_html( $product ) : '' )
				. $this->kit_cart_html( $product, $s, 'pill' )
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
		$plugin->register_block( new Product_Deal_Block() );
	}
);
