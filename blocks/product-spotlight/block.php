<?php
/**
 * Product Spotlight block: a soft, modern direct-to-consumer card. The product sits on a warm
 * tinted panel with large rounded corners; the wishlist heart is always visible; on hover (or
 * keyboard focus) the image fades to the second photo and a frosted pill bar rises with Quick
 * view and Add to cart. Below: category and rating on one line, the title, then price and colour
 * dots. Grid or carousel. Built on the Product_Card_Kit trait.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Spotlight_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;
	use \SHELFGRID\Kit_Part_Helpers;

	const STYLE = 'shelfgrid-product-spotlight';

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'Plus Jakarta Sans';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-spot';

	/** Text, accent (sale price, hovers) and muted text (category, rating count, old price) of the default look. */
	const INK    = '#1b1b1f';
	const ACCENT = '#e8603c';
	const MUTED  = '#7a7a85';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-spotlight/product-spotlight.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-spotlight';
	}

	public function get_title() {
		return 'Product Spotlight (ShelfGrid)';
	}

	public function get_icon() {
		return 'products';
	}

	public function get_keywords() {
		return [ 'product', 'card', 'spotlight', 'modern', 'quick view', 'wishlist', 'woocommerce', 'shelfgrid' ];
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
				$this->add_kit_image_controls( '1/1', 'contain', [ 'size' ] );
			}
		);

		$this->register_kit_card_controls( [ 'show_second_image', 'show_badges', 'show_category', 'show_rating', 'show_swatches', 'show_wishlist', 'show_quickview', 'show_cart' ] );
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, card box, text column).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 4, 2, 2 ], [ 24, 12 ] );
		$this->add_general_style_controls();
		$this->add_kit_image_controls( '1/1', 'contain', [ 'ratio' ] );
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

		// Not offered: the square ratio (Image > Height overrides it), the default quick view
		// template and Title Lines (Title > Line Clamp). Hidden, so their defaults still write.
		$this->hide_controls( [ 'image_ratio', 'quickview_template', 'title_lines' ] );
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, colour and spacing of the spotlight look is a control
	 * default here; product-spotlight.css keeps behaviour and structure only. Selectors start
	 * with {{WRAPPER}} .shelfgrid-spot, so they outrank the shared card kit (assets/card-kit.css).
	 * Phones get the compact card (round buttons in the corner) through the mobile values.
	 * ------------------------------------------------------------------ */

	/** Card box and text column, inside General after Gap. */
	protected function add_general_style_controls() {
		$c    = self::C;
		$body = $c . ' .shelfgrid-spot__body';
		$this->add_control( 'card_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->part_color( 'card_bg', 'Background', 'transparent', $c, 'background-color' );
		$this->part_dims( 'card_padding', 'Padding', self::dims( 0, 0, 0, 0 ), $c );
		$this->part_slider( 'card_radius', 'Radius', 22, 48, $c, 'border-radius: {{SIZE}}{{UNIT}};', [ 'responsive' => true, 'mobile_default' => self::px( 16 ) ] );
		$this->part_slider( 'card_gap', 'Space Under Image', 14, 40, $c, 'gap: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->add_control( 'body_heading', [ 'label' => 'Text', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->part_dims( 'body_padding', 'Padding', self::dims( 0, 4, 0, 4 ), $body );
		$this->part_slider( 'body_gap', 'Space Between Lines', 6, 30, $body, 'gap: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'meta_gap', 'Category Row Gap', 8, 30, $c . ' .shelfgrid-spot__meta', 'gap: 4px {{SIZE}}{{UNIT}}; min-height: 18px;', [ 'description' => 'Between the category and the rating.' ] );
		$this->part_slider( 'foot_space', 'Space Above Price', 4, 30, $c . ' .shelfgrid-spot__foot', 'padding-top: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'foot_gap', 'Price Row Gap', 8, 30, $c . ' .shelfgrid-spot__foot', 'gap: 6px {{SIZE}}{{UNIT}};', [ 'description' => 'Between the price and the colour dots.' ] );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Image ----------------------------------------------------------- */
		$media = $c . ' .shelfgrid-kc__media';
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->part_image_size_controls( $media, 'contain', 'square' );
		$this->part_color( 'image_bg', 'Background', '#f3efea', $media, 'background-color' );
		$this->part_slider( 'image_radius', 'Radius', 22, 48, $media, 'border-radius: {{SIZE}}{{UNIT}};', [ 'responsive' => true, 'mobile_default' => self::px( 16 ) ] );
		$this->part_slider( 'image_padding', 'Padding', [ 'size' => 8, 'unit' => '%' ], 30, $media . ' img', 'padding: {{SIZE}}{{UNIT}};', [
			'responsive'     => true,
			'mobile_default' => [ 'size' => 6, 'unit' => '%' ],
			'size_units'     => [ '%', 'px' ],
			'range'          => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 80 ] ],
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
		$this->part_slider( 'badges_offset', 'Offset', 14, 40, $badges, 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};', [ 'responsive' => true, 'mobile_default' => self::px( 8 ) ] );
		$this->part_slider( 'badges_gap', 'Gap', 6, 20, $badges, 'gap: {{SIZE}}{{UNIT}};' );
		$this->add_part_typography( 'badge_typo', $badge, [
			'font_size'      => [ 'default' => self::px( 11 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.02, 'unit' => 'em' ] ],
		] );
		$this->part_dims( 'badge_padding', 'Padding', self::dims( 4, 10, 4, 10 ), $badge );
		$this->part_slider( 'badge_radius', 'Radius', 999, 999, $badge, 'border-radius: {{SIZE}}{{UNIT}};' );
		$this->add_control( 'badge_colors_heading', [ 'label' => 'Colours', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->part_color( 'badge_sale_color', 'Sale Text', '#ffffff', $c . ' .shelfgrid-kc__badge--sale' );
		$this->part_color( 'badge_sale_bg', 'Sale Background', self::ACCENT, $c . ' .shelfgrid-kc__badge--sale', 'background' );
		$this->part_color( 'badge_hot_color', 'Featured Text', '#ffffff', $c . ' .shelfgrid-kc__badge--hot' );
		$this->part_color( 'badge_hot_bg', 'Featured Background', '#ff5a36', $c . ' .shelfgrid-kc__badge--hot', 'background' );
		$this->part_color( 'badge_new_color', 'New Text', '#ffffff', $c . ' .shelfgrid-kc__badge--new' );
		$this->part_color( 'badge_new_bg', 'New Background', '#111111', $c . ' .shelfgrid-kc__badge--new', 'background' );
		$this->end_controls_section();

		/* Wishlist heart (top-right of the photo) ------------------------- */
		$this->start_controls_section( 'section_wish_style', self::part_section( 'Wishlist Button', [ 'show_wishlist' ] ) );
		$wish = $c . ' .shelfgrid-spot__top > .shelfgrid-kc__wish';
		$this->part_slider( 'wish_offset', 'Offset', 12, 40, $wish, 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};', [ 'responsive' => true, 'mobile_default' => self::px( 8 ) ] );
		$this->part_slider( 'wish_size', 'Size', 40, 64, $wish, 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'wish_icon_size', 'Icon Size', 18, 32, $wish . ' svg', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_preset( 'wish_shadow', 'Shadow', $wish, 'box-shadow', [
			'soft' => [ 'Soft', '0 2px 10px rgba(20, 20, 30, .08)' ],
			'none' => [ 'None', 'none' ],
		], 'soft' );
		$this->part_button_colors( 'wish', $wish, [ self::INK, '#ffffff' ], [ self::ACCENT, '#ffffff' ] );
		$this->part_color( 'wish_active', 'Wishlisted Heart', '#e5484d', $wish . '.is-active, ' . $wish . '.is-active:hover', 'color', [ 'separator' => 'before' ] );
		$this->end_controls_section();

		/* Action bar (quick view + add to cart, rises on hover) ----------- */
		$this->start_controls_section( 'section_bar_style', self::part_section( 'Action Bar', [ 'show_quickview', 'show_cart' ] ) );
		$bar  = $c . ' .shelfgrid-spot__bar';
		$qv   = $bar . ' .shelfgrid-kc__qv';
		$cart = $bar . ' .shelfgrid-kc__cart';
		$this->part_slider( 'bar_offset', 'Offset', 12, 40, $bar, 'left: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}}; bottom: {{SIZE}}{{UNIT}};', [ 'responsive' => true, 'mobile_default' => self::px( 8 ) ] );
		$this->part_slider( 'bar_gap', 'Gap', 6, 20, $bar, 'gap: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'bar_padding', 'Padding', 6, 20, $bar, 'padding: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'bar_radius', 'Radius', 999, 999, $bar, 'border-radius: {{SIZE}}{{UNIT}};' );
		$this->part_color( 'bar_bg', 'Background', 'rgba(255, 255, 255, .78)', $bar, 'background-color' );
		$this->part_preset( 'bar_glass', 'Glass', $bar, 'backdrop-filter', [
			'frosted' => [ 'Frosted', 'blur(14px) saturate(160%)' ],
			'none'    => [ 'None', 'none' ],
		], 'frosted', [ 'selectors' => [ $bar => '-webkit-backdrop-filter: {{VALUE}}; backdrop-filter: {{VALUE}};' ] ] );
		$this->part_preset( 'bar_shadow', 'Shadow', $bar, 'box-shadow', [
			'soft' => [ 'Soft', '0 8px 24px rgba(20, 20, 30, .12)' ],
			'none' => [ 'None', 'none' ],
		], 'soft' );
		// Registered after the bar's look so its phone value (no bar: two round buttons in the
		// bottom-right corner, the photo stays visible) wins over them.
		$this->add_responsive_control( 'bar_style', [
			'label'                => 'Style',
			'type'                 => Controls::SELECT,
			'default'              => 'bar',
			'mobile_default'       => 'corner',
			'options'              => [ 'bar' => 'Frosted bar', 'corner' => 'Buttons in the corner' ],
			'selectors_dictionary' => [
				'bar'    => 'position: absolute',
				'corner' => 'left: auto; padding: 0; background-color: transparent; -webkit-backdrop-filter: none; backdrop-filter: none; box-shadow: none',
			],
			'selectors'            => [ $bar => '{{VALUE}};' ],
		] );

		$this->add_control( 'bar_buttons_heading', [ 'label' => 'Buttons', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_part_typography( 'bar_btn_typo', $qv . ', ' . $cart, [
			'font_size'      => [ 'default' => self::px( 13 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'line_height'    => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => self::px( 0 ) ],
			'text_transform' => [ 'default' => 'none' ],
		] );
		$this->part_slider( 'bar_btn_height', 'Height', 38, 64, $qv . ', ' . $cart, 'height: {{SIZE}}{{UNIT}};', [ 'responsive' => true, 'mobile_default' => self::px( 34 ) ] );
		$this->part_slider( 'bar_btn_radius', 'Radius', 999, 999, $qv . ', ' . $cart, 'border-radius: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'bar_btn_gap', 'Icon Gap', 6, 20, $qv . ', ' . $cart, 'gap: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'bar_btn_icon', 'Icon Size', 16, 28, $bar . ' svg', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' );
		$this->part_preset( 'bar_btn_shadow', 'Shadow', $qv . ', ' . $cart, 'box-shadow', [
			'none' => [ 'None', 'none' ],
			'soft' => [ 'Soft', '0 2px 8px rgba(20, 20, 30, .12)' ],
		], 'none', [ 'responsive' => true, 'mobile_default' => 'soft' ] );
		// Label shown or icon only; shape: fills the bar, or a circle as wide as the button is high.
		// Quick view goes icon-only on desktop (four narrow cards) and phones, labelled on tablets.
		$buttons = [
			'qv'   => [ 'Quick View', $qv, 'hide', 'show', 'hide', 'square', 'fill', 'square' ],
			'cart' => [ 'Add to Cart', $cart, 'show', '', 'hide', 'fill', '', 'square' ],
		];
		foreach ( $buttons as $key => list( $label, $sel, $lab, $lab_t, $lab_m, $shape, $shape_t, $shape_m ) ) {
			$this->add_responsive_control( $key . '_label', [
				'label'                => $label . ' Label',
				'type'                 => Controls::SELECT,
				'default'              => $lab,
				'tablet_default'       => $lab_t,
				'mobile_default'       => $lab_m,
				'options'              => [ 'show' => 'Show', 'hide' => 'Icon only' ],
				'selectors_dictionary' => [ 'show' => 'inline', 'hide' => 'none' ],
				'selectors'            => [ $sel . ' .shelfgrid-kc__btn-label' => 'display: {{VALUE}};' ],
			] );
			$this->add_responsive_control( $key . '_shape', [
				'label'                => $label . ' Shape',
				'type'                 => Controls::SELECT,
				'default'              => $shape,
				'tablet_default'       => $shape_t,
				'mobile_default'       => $shape_m,
				'options'              => [ 'fill' => 'Fill the bar', 'square' => 'Round' ],
				'selectors_dictionary' => [
					'fill'   => 'flex: 1 1 0; padding: 0 12px',
					'square' => 'flex-grow: 0; flex-shrink: 0; padding: 0',
				],
				// Round: as wide as the button is high.
				'selectors'            => [ $sel => 'flex-basis: {{bar_btn_height.SIZE}}{{bar_btn_height.UNIT}}; {{VALUE}};' ],
			] );
		}

		$this->add_control( 'qv_colors_heading', [ 'label' => 'Quick View Colours', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_quickview' => 'yes' ] ] );
		$this->start_controls_tabs( 'qv_style_tabs' );
		$this->start_controls_tab( 'qv_style_normal', [ 'label' => 'Normal' ] );
		$this->part_color( 'qv_color', 'Text', self::INK, $qv . ', ' . $qv . ':focus' );
		$this->part_color( 'qv_bg', 'Background', 'transparent', $qv . ', ' . $qv . ':focus', 'background', [ 'responsive' => true, 'mobile_default' => '#ffffff' ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'qv_style_hover', [ 'label' => 'Hover' ] );
		$this->part_color( 'qv_color_hover', 'Text', self::INK, $qv . ':hover' );
		$this->part_color( 'qv_bg_hover', 'Background', 'rgba(0, 0, 0, .05)', $qv . ':hover', 'background', [ 'responsive' => true, 'mobile_default' => '#ffffff' ] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'cart_colors_heading', [ 'label' => 'Add to Cart Colours', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_cart' => 'yes' ] ] );
		$this->part_button_colors( 'cart', $cart, [ '#ffffff', self::INK ], [ '#ffffff', self::ACCENT ] );
		$this->end_controls_section();

		/* Category -------------------------------------------------------- */
		$this->start_controls_section( 'section_category_style', self::part_section( 'Category', [ 'show_category' ] ) );
		$cat = $c . ' .shelfgrid-kc__cat';
		$this->add_part_typography( 'cat_typo', $cat, [ 'font_size' => [ 'default' => self::px( 12 ) ], 'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ] ] );
		$this->add_hover_colors( 'cat', $cat, $cat . ':hover', self::MUTED, self::ACCENT );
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
			'font_size'   => [ 'default' => self::px( 17 ) ],
			'font_weight' => [ 'default' => '700' ],
			'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => 'custom' ], 'size_units' => [ 'px', 'em', 'custom' ] ],
		] );
		$this->part_color( 'price_color', 'Price', self::INK, $price );
		$this->part_color( 'price_sale_color', 'Sale Price', self::ACCENT, $c . '.is-on-sale .shelfgrid-kc__price ins' );
		$this->part_color( 'price_old_color', 'Old Price', self::MUTED, $price . ' del' );
		$this->end_controls_section();

		/* Colour swatches ------------------------------------------------- */
		$this->start_controls_section( 'section_swatches_style', self::part_section( 'Colour Swatches', [ 'show_swatches' ] ) );
		$swatch = $c . ' .shelfgrid-kc__swatch';
		$this->part_slider( 'swatch_size', 'Size', 14, 24, $swatch, 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' );
		$this->add_control( 'swatch_outline', [
			'label'   => 'Outline',
			'type'    => Controls::COLOR,
			'default' => 'transparent',
		] );
		$this->part_color( 'swatch_ring', 'Ring', 'rgba(0, 0, 0, .12)', $swatch, 'box-shadow', [ 'selectors' => [ $swatch => 'box-shadow: inset 0 0 0 1px {{VALUE}}, 0 0 0 2px {{swatch_outline.VALUE}};' ] ] );
		$this->add_part_typography( 'swatch_more_typo', $c . ' .shelfgrid-kc__swatch-more', [ 'font_size' => [ 'default' => self::px( 12 ) ] ] );
		$this->part_color( 'swatch_more_color', '"+N" Text', self::MUTED, $c . ' .shelfgrid-kc__swatch-more' );
		$this->end_controls_section();
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$bar = $this->kit_quickview_html( $product, $s, true ) . $this->kit_cart_html( $product, $s, 'pill' );
		$cat = $this->kit_category_html( $product, $s );
		$rat = $this->kit_rating_html( $product, $s );

		return $this->kit_card_open( $product, 'shelfgrid-spot' )
			. '<div class="shelfgrid-spot__top">'
				. $this->kit_media_html( $product, $s )
				. $this->kit_badges_html( $product, $s )
				. $this->kit_wishlist_html( $product, $s )
				. ( $bar ? '<div class="shelfgrid-spot__bar shelfgrid-d-flex">' . $bar . '</div>' : '' )
			. '</div>'
			. '<div class="shelfgrid-spot__body shelfgrid-d-flex">'
				. ( $cat || $rat ? '<div class="shelfgrid-spot__meta shelfgrid-d-flex">' . $cat . $rat . '</div>' : '' )
				. $this->kit_title_html( $product )
				. '<div class="shelfgrid-spot__foot shelfgrid-d-flex">' . $this->kit_price_html( $product ) . $this->kit_swatches_html( $product, $s ) . '</div>'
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
		$plugin->register_block( new Product_Spotlight_Block() );
	}
);
