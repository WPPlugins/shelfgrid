<?php
/**
 * Product Pop block: a playful card. Each card takes the next colour of a six-colour pastel
 * palette; the product floats with a soft shadow and tilts up on hover; a rotated sticker
 * badge, a white heart and a quick view chip sit on the corners; the price is big and bold, and
 * a round "+" button adds to cart (it spins and turns into a tick). Grid or carousel. Built on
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

class Product_Pop_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;
	use \SHELFGRID\Kit_Part_Helpers;

	const STYLE = 'shelfgrid-product-pop';

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'Bricolage Grotesque';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-pop';

	/** Default palette: peach, sky, mint, rose, lilac, butter. */
	const PALETTE = [ '#ffe3d3', '#dcecff', '#daf5e4', '#ffe0ec', '#ece3ff', '#fff3c9' ];

	/** Text, accent (featured badge, hovers) and muted text (rating, old price) of the default look. */
	const INK    = '#121212';
	const ACCENT = '#ff4f8b';
	const MUTED  = 'rgba(18, 18, 18, .6)';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-pop/product-pop.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-pop';
	}

	public function get_title() {
		return 'Product Pop (ShelfGrid)';
	}

	public function get_icon() {
		return 'art';
	}

	public function get_keywords() {
		return [ 'product', 'card', 'colorful', 'playful', 'pastel', 'fun', 'woocommerce', 'shelfgrid' ];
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

		$this->register_kit_card_controls( [ 'show_second_image', 'show_badges', 'show_rating', 'show_swatches', 'show_wishlist', 'show_quickview', 'show_cart' ] );
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, card box and its colours).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 4, 2, 2 ], [ 20, 12 ] );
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
				'arrow_offset' => [ 'default' => self::px( -54 ), 'tablet_default' => self::px( 6 ) ],
			]
		);

		// Not offered: the square ratio (Image > Height overrides it), the default quick view
		// template and Title Lines (Title > Line Clamp). Hidden, so their defaults still write.
		$this->hide_controls( [ 'image_ratio', 'quickview_template', 'title_lines' ] );
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, colour and spacing of the pop look is a control
	 * default here; product-pop.css keeps behaviour and structure only. Selectors start with
	 * {{WRAPPER}} .shelfgrid-pop, so they outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** Card box, palette and text column, inside General after Gap. */
	protected function add_general_style_controls() {
		$c = self::C;
		$this->add_control( 'card_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'palette_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Cards take Colour 1–6 in turn. "One Colour" paints them all the same instead.',
		] );
		foreach ( self::PALETTE as $i => $color ) {
			$tone = $c . '--' . ( $i + 1 );
			$this->add_control( 'pop_color_' . ( $i + 1 ), [
				'label'     => 'Colour ' . ( $i + 1 ),
				'type'      => Controls::COLOR,
				'default'   => $color,
				'selectors' => [
					$tone            => 'background-color: {{VALUE}};',
					// The hover shadow is the card's colour, darkened.
					$tone . ':hover' => 'box-shadow: 0 calc({{card_shadow_hover.SIZE}}px * .55) {{card_shadow_hover.SIZE}}px calc({{card_shadow_hover.SIZE}}px * -.55) color-mix(in srgb, {{VALUE}} 40%, #000);',
				],
			] );
		}
		$this->part_color( 'card_bg', 'One Colour', '', $c . '.shelfgrid-kc', 'background-color', [ 'description' => 'Every card in this colour instead of the palette.' ] );
		// Read by the Colour 1–6 controls (writes nothing itself).
		$this->add_control( 'card_shadow_hover', [
			'label'       => 'Hover Shadow',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'     => self::px( 40 ),
			'separator'   => 'before',
			'description' => 'Blur of the tinted shadow on hover; 0 turns it off.',
		] );
		$this->part_slider( 'card_lift', 'Hover Lift', 6, 20, $c . ':hover', 'transform: translateY(calc({{SIZE}}{{UNIT}} * -1));' );
		$this->part_dims( 'card_padding', 'Padding', self::dims( 14, 14, 16, 14 ), $c, 'padding', [ 'separator' => 'before' ] );
		$this->part_slider( 'card_radius', 'Radius', 28, 48, $c, 'border-radius: {{SIZE}}{{UNIT}};', [ 'responsive' => true, 'mobile_default' => self::px( 22 ) ] );
		$this->part_slider( 'card_gap', 'Space Under Image', 10, 40, $c, 'gap: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_dims( 'body_padding', 'Text Padding', self::dims( 0, 4, 0, 4 ), $c . ' .shelfgrid-pop__body' );
		$this->part_slider( 'body_gap', 'Space Between Lines', 6, 30, $c . ' .shelfgrid-pop__body', 'gap: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'meta_gap', 'Rating Row Gap', 8, 30, $c . ' .shelfgrid-pop__meta', 'gap: {{SIZE}}{{UNIT}}; min-height: 16px;', [ 'description' => 'Between the rating and the colour dots.' ] );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Image ----------------------------------------------------------- */
		$media = $c . ' .shelfgrid-kc__media';
		$img   = $media . ' img';
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->part_image_size_controls( $media, 'contain', 'square' );
		$this->part_color( 'image_bg', 'Background', 'transparent', $media, 'background-color' );
		$this->part_slider( 'image_radius', 'Radius', 22, 48, $media, 'border-radius: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'image_padding', 'Padding', [ 'size' => 10, 'unit' => '%' ], 30, $img, 'padding: {{SIZE}}{{UNIT}};', [
			'responsive' => true,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 80 ] ],
		] );
		$this->part_preset( 'image_shadow', 'Shadow', $img, 'filter', [
			'float' => [ 'Floating', 'drop-shadow(0 14px 16px rgba(0, 0, 0, .14))' ],
			'none'  => [ 'None', 'none' ],
		], 'float' );
		$this->part_preset( 'image_hover', 'Hover Effect', '@media (hover: hover) ' . $c . ':hover .shelfgrid-kc__media img', 'transform', [
			'tilt' => [ 'Zoom and tilt', 'scale(1.07) rotate(-4deg)' ],
			'zoom' => [ 'Zoom', 'scale(1.04)' ],
			'none' => [ 'None', 'none' ],
		], 'tilt' );
		$this->end_controls_section();

		/* Badges ---------------------------------------------------------- */
		$this->start_controls_section( 'section_badges_style', self::part_section( 'Badges', [ 'show_badges' ] ) );
		$badges = $c . ' .shelfgrid-kc__badges';
		$badge  = $c . ' .shelfgrid-kc__badge';
		$this->part_slider( 'badges_top', 'Top Offset', 4, 40, $badges, 'top: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'badges_left', 'Left Offset', 2, 40, $badges, 'left: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'badges_gap', 'Gap', 6, 20, $badges, 'gap: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->add_part_typography( 'badge_typo', $badge, [
			'font_size'      => [ 'default' => self::px( 12 ), 'mobile_default' => self::px( 10 ) ],
			'font_weight'    => [ 'default' => '800' ],
			'letter_spacing' => [ 'default' => self::px( 0 ) ],
		] );
		$this->part_dims( 'badge_padding', 'Padding', self::dims( 6, 12, 6, 12 ), $badge, 'padding', [ 'mobile_default' => self::dims( 4, 8, 4, 8 ) ] );
		$this->part_slider( 'badge_radius', 'Radius', 10, 30, $badge, 'border-radius: {{SIZE}}{{UNIT}};' );
		$this->part_preset( 'badge_shadow', 'Shadow', $badge, 'box-shadow', [
			'sticker' => [ 'Sticker', '0 4px 0 rgba(0, 0, 0, .12)' ],
			'none'    => [ 'None', 'none' ],
		], 'sticker' );
		$this->part_slider( 'badge_tilt', 'Tilt', -7, 20, $badge, 'transform: rotate({{SIZE}}deg);', [ 'range' => [ 'px' => [ 'min' => -20, 'max' => 20 ] ], 'description' => 'Degrees.' ] );
		$this->part_slider( 'badge_tilt_2', 'Second Badge Tilt', 5, 20, $badge . ':nth-child(2)', 'transform: rotate({{SIZE}}deg);', [ 'range' => [ 'px' => [ 'min' => -20, 'max' => 20 ] ] ] );
		$this->add_control( 'badge_colors_heading', [ 'label' => 'Colours', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->part_color( 'badge_sale_color', 'Sale Text', '#ffffff', $c . ' .shelfgrid-kc__badge--sale' );
		$this->part_color( 'badge_sale_bg', 'Sale Background', self::INK, $c . ' .shelfgrid-kc__badge--sale', 'background' );
		$this->part_color( 'badge_hot_color', 'Featured Text', '#ffffff', $c . ' .shelfgrid-kc__badge--hot' );
		$this->part_color( 'badge_hot_bg', 'Featured Background', self::ACCENT, $c . ' .shelfgrid-kc__badge--hot', 'background' );
		$this->part_color( 'badge_new_color', 'New Text', self::INK, $c . ' .shelfgrid-kc__badge--new' );
		$this->part_color( 'badge_new_bg', 'New Background', '#ffffff', $c . ' .shelfgrid-kc__badge--new', 'background' );
		$this->end_controls_section();

		/* Icons (heart / quick view in the corner) ------------------------ */
		$this->start_controls_section( 'section_icons_style', self::part_section( 'Icons', [ 'show_wishlist', 'show_quickview' ] ) );
		$corner = $c . ' .shelfgrid-pop__corner';
		$icon   = $corner . ' .shelfgrid-kc__icon';
		$this->part_slider( 'icons_offset', 'Corner Offset', 0, 40, $corner, 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'icons_gap', 'Gap', 8, 30, $corner, 'gap: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'icon_size', 'Size', 40, 64, $icon, 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_slider( 'icon_glyph_size', 'Icon Size', 18, 32, $icon . ' svg', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', [ 'responsive' => true ] );
		$this->part_preset( 'icon_shadow', 'Shadow', $icon, 'box-shadow', [
			'raised' => [ 'Raised', '0 3px 0 rgba(0, 0, 0, .08)' ],
			'none'   => [ 'None', 'none' ],
		], 'raised' );
		$this->part_button_colors( 'icon', $icon, [ self::INK, '#ffffff' ], [ self::ACCENT, '#ffffff' ] );
		$this->part_color( 'icon_wish_active', 'Wishlisted Heart', '#e5484d', $corner . ' .shelfgrid-kc__wish.is-active, ' . $corner . ' .shelfgrid-kc__wish.is-active:hover', 'color', [ 'separator' => 'before', 'condition' => [ 'show_wishlist' => 'yes' ] ] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$title = $c . ' .shelfgrid-kc__title';
		$this->add_part_typography( 'title_typo', $title, [
			'font_size'      => [ 'default' => self::px( 17 ), 'mobile_default' => self::px( 15 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'line_height'    => [ 'default' => [ 'size' => 1.25, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.01, 'unit' => 'em' ] ],
		] );
		$this->part_line_clamp( $title . ' a', 2 );
		$this->add_hover_colors( 'title', $title . ' a', $title . ' a:hover', self::INK, self::INK );
		$this->add_control( 'title_hover_underline', [
			'label'     => 'Underline on Hover',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'selectors' => [ $title . ' a:hover' => 'text-decoration: underline; text-decoration-thickness: 2px; text-underline-offset: 3px;' ],
		] );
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

		/* Colour swatches ------------------------------------------------- */
		$this->start_controls_section( 'section_swatches_style', self::part_section( 'Colour Swatches', [ 'show_swatches' ] ) );
		$swatch = $c . ' .shelfgrid-kc__swatch';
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

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$price = $c . ' .shelfgrid-kc__price';
		$foot  = $c . ' .shelfgrid-pop__foot';
		$this->add_part_typography( 'price_typo', $price, [
			'font_size'      => [ 'default' => self::px( 22 ), 'mobile_default' => self::px( 17 ) ],
			'font_weight'    => [ 'default' => '800' ],
			'line_height'    => [ 'default' => [ 'size' => 1.1, 'unit' => 'custom' ], 'size_units' => [ 'px', 'em', 'custom' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.02, 'unit' => 'em' ] ],
		] );
		$this->part_color( 'price_color', 'Price', self::INK, $price );
		$this->part_color( 'price_sale_color', 'Sale Price', self::INK, $price . ' ins' );
		$this->part_color( 'price_old_color', 'Old Price', self::MUTED, $price . ' del' );
		$this->add_part_typography( 'price_old_typo', $price . ' del', [ 'font_size' => [ 'default' => self::px( 13 ) ], 'font_weight' => [ 'default' => '600' ] ] );
		$this->part_slider( 'price_gap', 'Old / New Gap', 0, 20, $price, 'gap: {{SIZE}}{{UNIT}};', [ 'separator' => 'before', 'description' => 'The old price sits above the new one.' ] );
		$this->part_slider( 'foot_space', 'Space Above', 6, 30, $foot, 'padding-top: {{SIZE}}{{UNIT}};' );
		$this->part_slider( 'foot_gap', 'Gap to Button', 10, 30, $foot, 'gap: {{SIZE}}{{UNIT}};' );
		$this->end_controls_section();

		/* Add to Cart (round "+") ----------------------------------------- */
		$this->start_controls_section( 'section_cart_style', self::part_section( 'Add to Cart', [ 'show_cart' ] ) );
		$btn = $c . ' .shelfgrid-kc__cart--round';
		$this->part_slider( 'cart_size', 'Size', 48, 72, $btn, 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', [ 'responsive' => true, 'mobile_default' => self::px( 40 ) ] );
		$this->part_slider( 'cart_icon_size', 'Icon Size', 22, 36, $btn . ' svg', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', [ 'responsive' => true, 'mobile_default' => self::px( 18 ) ] );
		$this->add_control( 'cart_raised', [
			'label'       => 'Raised',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'A hard shadow under the button that presses in when clicked.',
			'selectors'   => [
				$btn             => 'box-shadow: 0 4px 0 rgba(0, 0, 0, .18);',
				$btn . ':active' => 'box-shadow: 0 1px 0 rgba(0, 0, 0, .18);',
			],
		] );
		$this->part_button_colors( 'cart', $btn, [ '#ffffff', self::INK ], [ '#ffffff', self::ACCENT ], [ '#ffffff', '#1f9d55' ] );
		$this->end_controls_section();
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$tone = $index % count( self::PALETTE ) + 1;

		return $this->kit_card_open( $product, 'shelfgrid-pop shelfgrid-pop--' . $tone )
			. '<div class="shelfgrid-pop__top">'
				. $this->kit_media_html( $product, $s )
				. $this->kit_badges_html( $product, $s )
				. '<div class="shelfgrid-pop__corner shelfgrid-d-flex">' . $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s ) . '</div>'
			. '</div>'
			. '<div class="shelfgrid-pop__body shelfgrid-d-flex">'
				. $this->kit_title_html( $product )
				. '<div class="shelfgrid-pop__meta shelfgrid-d-flex">' . $this->kit_rating_html( $product, $s ) . $this->kit_swatches_html( $product, $s ) . '</div>'
				. '<div class="shelfgrid-pop__foot shelfgrid-d-flex">' . $this->kit_price_html( $product ) . $this->kit_cart_html( $product, $s, 'round' ) . '</div>'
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
		$plugin->register_block( new Product_Pop_Block() );
	}
);
