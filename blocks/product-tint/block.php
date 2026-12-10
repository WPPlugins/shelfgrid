<?php
/**
 * Product Tint block: every card takes its colours from its own product photo, the way music apps
 * colour the player from the album art. The photo's dominant colour (worked out once on the
 * server and stored on the image) sets the card's hue: Soft gives a pale tinted card with
 * deep-tinted text, Deep a dark tinted card with white text. Lightness is fixed by the design, so
 * text contrast holds whatever the photo; greyscale photos give neutral cards. Grid or carousel.
 * Built on the Product_Card_Kit trait.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Tint_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;
	use \SHELFGRID\Kit_Box_Helpers;

	const STYLE = 'shelfgrid-product-tint';

	/** Attachment meta holding the photo's dominant colour; bump the version to recompute. */
	const TINT_META    = '_shelfgrid_tint';
	const TINT_VERSION = 1;

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'Rubik';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-tint';

	/**
	 * The card's own palette (product-tint.css works it out per card from the photo's hue, for
	 * Soft and Deep cards). The colour controls default to these, so each card keeps its tint;
	 * a fixed colour set on a control applies to every card.
	 */
	const T_BG        = 'var(--t-bg)';
	const T_MEDIA     = 'var(--t-media)';
	const T_INK       = 'var(--t-ink)';
	const T_MUTED     = 'var(--t-muted)';
	const T_STRONG    = 'var(--t-strong)';
	const T_ON_STRONG = 'var(--t-on-strong)';
	const T_DARK      = 'hsl(var(--tint-h) calc(var(--tint-s) * .8) 17%)';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-tint/product-tint.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-tint';
	}

	public function get_title() {
		return 'Product Tint (ShelfGrid)';
	}

	public function get_icon() {
		return 'admin-appearance';
	}

	public function get_keywords() {
		return [ 'product', 'card', 'color', 'adaptive', 'tint', 'dynamic', 'woocommerce', 'shelfgrid' ];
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

		$this->register_kit_card_controls(
			[ 'show_second_image', 'show_badges', 'show_category', 'show_rating', 'show_wishlist', 'show_quickview', 'show_cart' ],
			[],
			function () {
				$this->add_control( 'tint_style', [
					'label'       => 'Tint',
					'type'        => Controls::SELECT,
					'inline'      => true,
					'default'     => 'soft',
					'options'     => [ 'soft' => 'Soft (pale card)', 'deep' => 'Deep (dark card)', 'mixed' => 'Alternate' ],
					'separator'   => 'before',
					'description' => 'Colours come from each product photo.',
				] );
			}
		);
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, the card box).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 4, 2, 2 ], [ 18, 12 ] );
		$this->add_card_style_controls();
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

		// Not offered on this block: the square ratio (Image > Height overrides it), the default quick
		// view template and two-line titles (Title > Line Clamp). Hidden rather than removed, so
		// their defaults still write the CSS.
		foreach ( [ 'image_ratio', 'quickview_template', 'title_lines' ] as $id ) {
			$this->controls[ $id ]['type'] = Controls::HIDDEN;
			unset( $this->controls[ $id ]['condition'] );
		}
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, spacing and colour is a control default here;
	 * product-tint.css keeps behaviour, structure and the per-card palette (the --t-* colours
	 * worked out from the photo's hue), which the colour defaults point at. Selectors start with
	 * {{WRAPPER}} .shelfgrid-tint, so they outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** Card box, inside General after Gap. */
	protected function add_card_style_controls() {
		$c = self::C;
		$this->add_control( 'card_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->start_controls_tabs( 'card_style_tabs' );
		$this->start_controls_tab( 'card_style_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'card_bg', 'Background', $c, 'background', self::T_BG, [ 'description' => 'Default: the tint of each photo.' ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'card_style_hover', [ 'label' => 'Hover' ] );
		$this->add_color( 'card_shadow_hover', 'Shadow', $c . ':hover', 'box-shadow', 'hsl(var(--tint-h) var(--tint-s) 30% / .55)', [
			'selectors' => [ $c . ':hover' => 'box-shadow: 0 22px 40px -24px {{VALUE}};' ],
		] );
		$this->add_px_slider( 'card_lift', 'Lift', [ $c . ':hover' => 'transform: translateY(calc({{SIZE}}{{UNIT}} * -1));' ], 4, 16 );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_box_dims( 'card_padding', 'Padding', $c, 'padding', [ 10, 10, 10, 10 ], [ 'separator' => 'before' ] );
		$this->add_px_slider( 'card_radius', 'Radius', [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ], 26, 48, [ 'mobile_default' => 20 ] );
		$body = $c . ' .shelfgrid-tint__body';
		$this->add_box_dims( 'body_padding', 'Text Padding', $body, 'padding', [ 14, 6, 4, 6 ], [ 'mobile_default' => [ 12, 2, 2, 2 ] ] );
		$this->add_px_slider( 'body_gap', 'Space Between Lines', [ $body => 'gap: {{SIZE}}{{UNIT}};' ], 6, 30, [ 'responsive' => true ] );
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
			'description' => 'Empty keeps the square photo.',
			'selectors'   => [ $media => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( 'contain' );
		$this->add_color( 'image_bg', 'Background', $media, 'background-color', self::T_MEDIA, [ 'description' => 'Default: a lighter tint of the photo.' ] );
		$this->add_px_slider( 'image_radius', 'Radius', [ $media => 'border-radius: {{SIZE}}{{UNIT}};' ], 18, 48 );
		$this->add_responsive_control( 'image_inset', [
			'label'       => 'Image Padding',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%', 'px' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'     => [ 'size' => 9, 'unit' => '%' ],
			'description' => 'Space around the product inside its frame.',
			'selectors'   => [ $media . ' img' => 'padding: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_blend', [
			'label'       => 'Blend',
			'type'        => Controls::SELECT,
			'inline'      => true,
			'default'     => 'multiply',
			'options'     => [ 'multiply' => 'Multiply', 'normal' => 'Normal' ],
			'description' => 'Multiply melts the photo\'s pale backdrop into the tint.',
			'selectors'   => [ $media . ' img' => 'mix-blend-mode: {{VALUE}};' ],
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
		$this->add_px_slider( 'badges_offset', 'Offset', [ $c . ' .shelfgrid-kc__badges' => 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ], 10, 40 );
		$this->add_part_typography( 'badge_typo', $badge, [ 'font_size' => [ 'default' => self::px( 11 ) ] ] );
		$this->add_color( 'badge_sale_bg', 'Sale / Featured Background', $c . ' .shelfgrid-kc__badge--sale, ' . $c . ' .shelfgrid-kc__badge--hot', 'background', self::T_STRONG );
		$this->add_color( 'badge_sale_color', 'Sale / Featured Text', $c . ' .shelfgrid-kc__badge--sale, ' . $c . ' .shelfgrid-kc__badge--hot', 'color', self::T_ON_STRONG );
		$this->add_color( 'badge_new_bg', 'New Background', $c . ' .shelfgrid-kc__badge--new', 'background', '#ffffff' );
		$this->add_color( 'badge_new_color', 'New Text', $c . ' .shelfgrid-kc__badge--new', 'color', self::T_DARK );
		$this->add_box_dims( 'badge_padding', 'Padding', $badge, 'padding', [ 5, 10, 5, 10 ], [ 'separator' => 'before' ] );
		$this->end_controls_section();

		/* Category -------------------------------------------------------- */
		$this->start_controls_section( 'section_category_style', [ 'label' => 'Category', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_category' => 'yes' ] ] );
		$cat = $c . ' .shelfgrid-kc__cat';
		$this->add_part_typography( 'cat_typo', $cat, [ 'font_size' => [ 'default' => self::px( 12 ) ], 'font_weight' => [ 'default' => '500' ] ] );
		$this->add_hover_colors( 'cat', $cat, $cat . ':hover', self::T_MUTED, self::T_INK );
		$this->end_controls_section();

		/* Rating ---------------------------------------------------------- */
		$this->start_controls_section( 'section_rating_style', [ 'label' => 'Rating', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_rating' => 'yes' ] ] );
		$rating = $c . ' .shelfgrid-kc__rating';
		$this->add_part_typography( 'rating_typo', $rating, [ 'font_size' => [ 'default' => self::px( 13 ) ] ] );
		$this->add_color( 'rating_star', 'Star', $rating . ' > svg', 'fill', '#f5b301' );
		$this->add_color( 'rating_value_color', 'Score', $rating . ' b', 'color', self::T_MUTED );
		$this->add_color( 'rating_color', 'Count', $rating, 'color', self::T_MUTED );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$title = $c . ' .shelfgrid-kc__title';
		$this->add_part_typography( 'title_typo', $title, [
			'font_size'      => [ 'default' => self::px( 17 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.01, 'unit' => 'em' ] ],
		] );
		$this->add_responsive_control( 'title_clamp', [
			'label'       => 'Line Clamp',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 6, 'step' => 1 ] ],
			'default'     => [ 'size' => 2, 'unit' => 'px' ],
			'description' => 'Longer titles are cut after this many lines with "…".',
			'selectors'   => [ $title . ' a' => '-webkit-line-clamp: {{SIZE}}; line-clamp: {{SIZE}};' ],
		] );
		$this->add_hover_colors( 'title', $title . ', ' . $title . ' a', $title . ' a:hover', self::T_INK, self::T_INK );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$price = $c . ' .shelfgrid-kc__price';
		$this->add_part_typography( 'price_typo', $price, [ 'font_size' => [ 'default' => self::px( 18 ) ], 'font_weight' => [ 'default' => '600' ] ] );
		$this->add_color( 'price_color', 'Price', $price, 'color', self::T_INK );
		$this->add_color( 'price_sale_color', 'Sale Price', $price . ' ins', 'color', self::T_INK );
		$this->add_color( 'price_old_color', 'Old Price', $price . ' del', 'color', self::T_MUTED );
		$foot = $c . ' .shelfgrid-tint__foot';
		$this->add_px_slider( 'foot_space', 'Space Above', [ $foot => 'padding-top: {{SIZE}}{{UNIT}};' ], 8, 40, [ 'separator' => 'before', 'description' => 'Above the price and "Add to cart" row.' ] );
		$this->add_px_slider( 'foot_gap', 'Gap to Button', [ $foot => 'gap: {{SIZE}}{{UNIT}};' ], 10, 40 );
		$this->end_controls_section();

		/* Icons (wishlist / quick view on the photo) ---------------------- */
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
		$stack = $c . ' .shelfgrid-tint__icons';
		$icon  = $stack . ' .shelfgrid-kc__icon';
		$this->add_px_slider( 'icons_offset', 'Offset', [ $stack => 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};' ], 10, 40 );
		$this->add_px_slider( 'icons_gap', 'Gap', [ $stack => 'gap: {{SIZE}}{{UNIT}};' ], 8, 30 );
		$this->add_px_slider( 'icon_size', 'Size', [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 36, 56, [ 'responsive' => true ] );
		$this->add_px_slider( 'icon_glyph_size', 'Icon Size', [ $icon . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 18, 28 );
		$this->start_controls_tabs( 'icon_style_tabs' );
		$this->start_controls_tab( 'icon_style_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'icon_color', 'Icon', $icon . ', ' . $icon . ':focus', 'color', self::T_DARK );
		$this->add_color( 'icon_bg', 'Background', $icon . ', ' . $icon . ':focus', 'background', 'rgba(255, 255, 255, .9)' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'icon_style_hover', [ 'label' => 'Hover' ] );
		$this->add_color( 'icon_color_hover', 'Icon', $icon . ':hover', 'color', 'hsl(var(--tint-h) var(--tint-s) 35%)' );
		$this->add_color( 'icon_bg_hover', 'Background', $icon . ':hover', 'background', '#ffffff' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_color( 'icon_wish_active', 'Wishlisted Heart', $stack . ' .shelfgrid-kc__wish.is-active, ' . $stack . ' .shelfgrid-kc__wish.is-active:hover', 'color', '#e5484d', [
			'separator' => 'before',
			'condition' => [ 'show_wishlist' => 'yes' ],
		] );
		$this->end_controls_section();

		/* Add to Cart (pill) ---------------------------------------------- */
		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Add to Cart', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes' ] ] );
		$btn = $c . ' .shelfgrid-kc__cart--pill';
		$this->add_part_typography( 'cart_typo', $btn, [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '500' ], 'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ] ] );
		$this->start_controls_tabs( 'cart_style_tabs' );
		$this->start_controls_tab( 'cart_style_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'cart_color', 'Text', $btn . ', ' . $btn . ':hover, ' . $btn . ':focus', 'color', self::T_ON_STRONG );
		$this->add_color( 'cart_bg', 'Background', $btn . ', ' . $btn . ':hover, ' . $btn . ':focus', 'background', self::T_STRONG );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'cart_brightness_hover', [
			'label'     => 'Brightness',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.5, 'max' => 1.5, 'step' => 0.05 ] ],
			'default'   => [ 'size' => 1.15, 'unit' => 'px' ],
			'selectors' => [ $btn . ':hover' => 'filter: brightness({{SIZE}});' ],
		] );
		$this->add_color( 'cart_color_hover', 'Text', $btn . ':hover', 'color' );
		$this->add_color( 'cart_bg_hover', 'Background', $btn . ':hover', 'background' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_px_slider( 'cart_height', 'Height', [ $btn => 'height: {{SIZE}}{{UNIT}};' ], 40, 64, [ 'separator' => 'before', 'responsive' => true ] );
		$this->add_box_dims( 'cart_padding', 'Padding', $btn, 'padding', [ 0, 16, 0, 16 ] );
		$this->add_px_slider( 'cart_radius', 'Radius', [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ], 999, 100 );
		$this->add_responsive_control( 'cart_full', [
			'label'          => 'Full Width',
			'type'           => Controls::SWITCHER,
			'default'        => '',
			'mobile_default' => 'yes',
			'description'    => 'On a line of its own under the price (on by default on phones).',
			'selectors'      => [ $btn => 'justify-content: center; width: 100%;' ],
		] );
		$this->add_px_slider( 'cart_gap', 'Icon Gap', [ $btn => 'gap: {{SIZE}}{{UNIT}};' ], 7, 20 );
		$this->add_px_slider( 'cart_icon_size', 'Icon Size', [ $btn . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 16, 28 );
		$this->end_controls_section();
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		list( $h, $sat ) = $this->tint_of( $product );
		$deep            = 'deep' === $s['tint_style'] || ( 'mixed' === $s['tint_style'] && 1 === $index % 2 );
		$icons           = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s );

		return $this->kit_card_open( $product, 'shelfgrid-tint' . ( $deep ? ' is-deep' : '' ), '--tint-h:' . $h . ';--tint-s:' . $sat . '%' )
			. '<div class="shelfgrid-tint__top">'
				. $this->kit_media_html( $product, $s )
				. $this->kit_badges_html( $product, $s )
				. ( $icons ? '<div class="shelfgrid-tint__icons shelfgrid-d-flex">' . $icons . '</div>' : '' )
			. '</div>'
			. '<div class="shelfgrid-tint__body shelfgrid-d-flex">'
				. '<div class="shelfgrid-tint__meta shelfgrid-d-flex">' . $this->kit_category_html( $product, $s ) . $this->kit_rating_html( $product, $s ) . '</div>'
				. $this->kit_title_html( $product )
				. '<div class="shelfgrid-tint__foot shelfgrid-d-flex">' . $this->kit_price_html( $product ) . $this->kit_cart_html( $product, $s, 'pill' ) . '</div>'
			. '</div>'
			. '</div>';
	}

	/**
	 * Dominant hue and saturation of the product photo: the photo shrunk to 32 × 32, near-white and
	 * near-black pixels (backdrops, outlines) left out, the rest averaged on the colour wheel,
	 * weighted by how colourful each pixel is. Cached on the attachment.
	 *
	 * @return array{0:int,1:int} Hue 0–359, saturation 0–75 (0 for greyscale or no photo).
	 */
	protected function tint_of( \WC_Product $product ) {
		$id = (int) $product->get_image_id();
		if ( ! $id ) {
			return [ 0, 0 ];
		}
		$cached = get_post_meta( $id, self::TINT_META, true );
		if ( is_array( $cached ) && self::TINT_VERSION === ( $cached['v'] ?? 0 ) ) {
			return [ (int) $cached['h'], (int) $cached['s'] ];
		}

		$tint = [ 0, 0 ];
		$file = $this->tint_source_file( $id );
		$img  = $file && function_exists( 'imagecreatefromstring' ) ? @imagecreatefromstring( (string) file_get_contents( $file ) ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions -- unreadable images just get no tint.
		if ( $img ) {
			$small = imagescale( $img, 32, 32 );
			$x = $y = $weight = $sum_s = 0.0;
			for ( $px = 0; $px < 32; $px++ ) {
				for ( $py = 0; $py < 32; $py++ ) {
					$c = imagecolorsforindex( $small, imagecolorat( $small, $px, $py ) );
					if ( $c['alpha'] > 64 ) {
						continue;
					}
					list( $hue, $sat, $light ) = self::rgb_to_hsl( $c['red'], $c['green'], $c['blue'] );
					if ( $light > .9 || $light < .08 || $sat < .12 ) {
						continue;
					}
					$w       = $sat * ( 1 - abs( $light - .5 ) );
					$x      += cos( deg2rad( $hue ) ) * $w;
					$y      += sin( deg2rad( $hue ) ) * $w;
					$sum_s  += $sat * $w;
					$weight += $w;
				}
			}
			if ( $weight > 4 ) { // Enough colourful pixels (out of 1,024) to be worth a tint.
				$tint = [ (int) round( fmod( rad2deg( atan2( $y, $x ) ) + 360, 360 ) ), (int) round( min( .75, $sum_s / $weight ) * 100 ) ];
			}
			imagedestroy( $small );
			imagedestroy( $img );
		}
		update_post_meta( $id, self::TINT_META, [ 'v' => self::TINT_VERSION, 'h' => $tint[0], 's' => $tint[1] ] );
		return $tint;
	}

	/** @return string Smallest local file of the attachment (thumbnail when there is one). */
	protected function tint_source_file( $id ) {
		$file = get_attached_file( $id );
		$meta = wp_get_attachment_metadata( $id );
		if ( $file && ! empty( $meta['sizes']['thumbnail']['file'] ) ) {
			$thumb = path_join( dirname( $file ), $meta['sizes']['thumbnail']['file'] );
			if ( file_exists( $thumb ) ) {
				return $thumb;
			}
		}
		return $file && file_exists( $file ) ? $file : '';
	}

	/** @return float[] Hue (degrees), saturation and lightness (0–1). */
	protected static function rgb_to_hsl( $r, $g, $b ) {
		$r  /= 255;
		$g  /= 255;
		$b  /= 255;
		$max = max( $r, $g, $b );
		$min = min( $r, $g, $b );
		$l   = ( $max + $min ) / 2;
		if ( $max === $min ) {
			return [ 0, 0, $l ];
		}
		$d = $max - $min;
		$s = $l > .5 ? $d / ( 2 - $max - $min ) : $d / ( $max + $min );
		if ( $max === $r ) {
			$h = ( $g - $b ) / $d + ( $g < $b ? 6 : 0 );
		} elseif ( $max === $g ) {
			$h = ( $b - $r ) / $d + 2;
		} else {
			$h = ( $r - $g ) / $d + 4;
		}
		return [ $h * 60, $s, $l ];
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Tint_Block() );
	}
);
