<?php
/**
 * Product Mono block: a quiet, fashion-store card (COS / Muji territory). No card chrome: a tall
 * photo on soft grey, then name and price on one line in small type, colour dots below. The heart
 * is a bare outline on the photo. Quick view and "Add to cart" are plain text links that stay on
 * the card (muted until hovered): minimal, but nothing a shopper needs is hidden. Grid or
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

class Product_Mono_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-product-mono';

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'Instrument Sans';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-mono';

	/** Text, accent (sale price and badge) and muted text (links, old price) of the default look. */
	const INK    = '#111';
	const ACCENT = '#b3261e';
	const MUTED  = '#6b6b6b';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-mono/product-mono.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-mono';
	}

	public function get_title() {
		return 'Product Mono (ShelfGrid)';
	}

	public function get_icon() {
		return 'minus';
	}

	public function get_keywords() {
		return [ 'product', 'card', 'minimal', 'clean', 'fashion', 'simple', 'woocommerce', 'shelfgrid' ];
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
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, spacing inside the card).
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
				$this->add_arrow_top_control( 38 );
			}
		);

		$this->set_control_defaults(
			[
				'arrow_offset' => [ 'default' => self::px( -48 ), 'tablet_default' => self::px( 6 ) ],
			]
		);

		// Not offered on this block: the 3:4 ratio (Image > Height overrides it), the default quick
		// view template and two-line titles (Title > Line Clamp). Hidden rather than removed, so
		// their defaults still write the CSS.
		foreach ( [ 'image_ratio', 'quickview_template', 'title_lines' ] as $id ) {
			$this->controls[ $id ]['type'] = Controls::HIDDEN;
			unset( $this->controls[ $id ]['condition'] );
		}
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, colour and spacing of the quiet look is a control
	 * default here; product-mono.css keeps behaviour and structure only. Selectors start with
	 * {{WRAPPER}} .shelfgrid-mono, so they outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** Spacing inside the card, in General after Gap. */
	protected function add_general_style_controls() {
		$c = self::C;
		$this->add_responsive_control( 'card_gap', [
			'label'      => 'Space Below Image',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 12 ),
			'separator'  => 'before',
			'selectors'  => [ $c => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'body_gap', [
			'label'      => 'Space Between Lines',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $c . ' .shelfgrid-mono__body' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'line_gap', [
			'label'       => 'Title to Price Gap',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'     => self::px( 12 ),
			'description' => 'Name and price share one line.',
			'selectors'   => [ $c . ' .shelfgrid-mono__line' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
	}

	/** Underline switch for a hover state (writes the underline and its offset). */
	protected function add_underline_control( $id, $selector, $offset ) {
		$this->add_control( $id, [
			'label'     => 'Underline',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'selectors' => [ $selector => 'text-decoration: underline; text-underline-offset: ' . $offset . 'px;' ],
		] );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Image ----------------------------------------------------------- */
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'vh' ],
			'range'       => [ 'px' => [ 'min' => 80, 'max' => 800 ], 'vh' => [ 'min' => 10, 'max' => 90 ] ],
			'description' => 'Empty keeps the 3:4 photo.',
			'selectors'   => [ $c . ' .shelfgrid-kc__media' => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( 'cover' );
		$this->add_control( 'image_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#f2f2f0',
			'selectors' => [ $c . ' .shelfgrid-kc__media' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'image_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'    => self::px( 0 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__media' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Badges (plain small caps on the photo) --------------------------- */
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
		$this->add_control( 'badges_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__badges' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'badge_typo', $badge, [ 'font_size' => [ 'default' => self::px( 10 ) ], 'font_weight' => [ 'default' => '500' ], 'letter_spacing' => [ 'default' => [ 'size' => 0.08, 'unit' => 'em' ] ] ] );
		$this->add_control( 'badge_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $badge => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_sale_color', [
			'label'     => 'Sale Text',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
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

		/* Wishlist heart (bare outline on the photo) ----------------------- */
		$this->start_controls_section( 'section_wish_style', [ 'label' => 'Wishlist', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_wishlist' => 'yes' ] ] );
		$wish = $c . ' .shelfgrid-kc__wish';
		$this->add_control( 'wish_offset', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $wish => 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'wish_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 56 ] ],
			'default'    => self::px( 36 ),
			'selectors'  => [ $wish => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'wish_glyph_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 28 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ $wish . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'wish_stroke', [
			'label'     => 'Line Weight',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.5, 'max' => 3, 'step' => 0.1 ] ],
			'default'   => [ 'size' => 1.4, 'unit' => 'px' ],
			'selectors' => [ $wish . ' svg' => 'stroke-width: {{SIZE}};' ],
		] );
		$this->start_controls_tabs( 'wish_style_tabs' );
		$this->start_controls_tab( 'wish_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'wish_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $wish => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'wish_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ $wish => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'wish_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'wish_color_hover', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $wish . ':hover, ' . $wish . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'wish_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ $wish . ':hover, ' . $wish . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'wish_active', [
			'label'     => 'Wishlisted Heart',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'separator' => 'before',
			'selectors' => [ $wish . '.is-active' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'title_typo', $c . ' .shelfgrid-kc__title', [ 'font_size' => [ 'default' => self::px( 13 ) ], 'font_weight' => [ 'default' => '400' ], 'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ] ] );
		$this->add_responsive_control( 'title_clamp', [
			'label'       => 'Line Clamp',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 6, 'step' => 1 ] ],
			'default'     => [ 'size' => 2, 'unit' => 'px' ],
			'description' => 'Longer titles are cut after this many lines with "…".',
			'selectors'   => [ $c . ' .shelfgrid-kc__title a' => '-webkit-line-clamp: {{SIZE}}; line-clamp: {{SIZE}};' ],
		] );
		$this->add_hover_colors( 'title', $c . ' .shelfgrid-kc__title a', $c . ' .shelfgrid-kc__title a:hover', self::INK, self::INK );
		$this->add_underline_control( 'title_hover_underline', $c . ' .shelfgrid-kc__title a:hover', 3 );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$price = $c . ' .shelfgrid-kc__price';
		$this->add_part_typography( 'price_typo', $price, [ 'font_size' => [ 'default' => self::px( 13 ) ], 'font_weight' => [ 'default' => '400' ] ] );
		$this->add_control( 'price_color', [
			'label'     => 'Price',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $price => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_sale_color', [
			'label'     => 'Sale Price',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $price . ' ins' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_color', [
			'label'     => 'Old Price',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $price . ' del' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_size', [
			'label'      => 'Old Price Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 24 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ $price . ' del' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'price_old_gap', [
			'label'      => 'Old Price Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $price . ' del' => 'margin-right: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'price_max_width', [
			'label'       => 'Max Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%' ],
			'range'       => [ '%' => [ 'min' => 20, 'max' => 80 ] ],
			'default'     => [ 'size' => 50, 'unit' => '%' ],
			'separator'   => 'before',
			'description' => 'Share of the line the price may take before it wraps.',
			'selectors'   => [ $price => 'max-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Colour swatches ------------------------------------------------- */
		$this->start_controls_section( 'section_swatches_style', [ 'label' => 'Colour Swatches', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_swatches' => 'yes' ] ] );
		$this->add_control( 'swatch_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 24 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__swatch' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'swatch_ring', [
			'label'     => 'Ring',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0, 0, 0, .15)',
			'selectors' => [ $c . ' .shelfgrid-kc__swatch' => 'box-shadow: inset 0 0 0 1px {{VALUE}};' ],
		] );
		$this->add_part_typography( 'swatch_more_typo', $c . ' .shelfgrid-kc__swatch-more', [ 'font_size' => [ 'default' => self::px( 12 ) ] ] );
		$this->add_control( 'swatch_more_color', [
			'label'     => '"+N" Text',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $c . ' .shelfgrid-kc__swatch-more' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Text links (Quick view, Add to cart) ----------------------------- */
		$this->start_controls_section( 'section_links_style', [
			'label'      => 'Quick View & Add to Cart',
			'tab'        => Controls::TAB_STYLE,
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'show_quickview', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_cart', 'operator' => '===', 'value' => 'yes' ],
				],
			],
		] );
		$links = $c . ' .shelfgrid-kc__qv, ' . $c . ' .shelfgrid-kc__cart--text';
		$focus = $links . ', ' . $c . ' .shelfgrid-kc__qv:focus, ' . $c . ' .shelfgrid-kc__cart--text:focus';
		$hover = $c . ' .shelfgrid-kc__qv:hover, ' . $c . ' .shelfgrid-kc__cart--text:hover';
		$this->add_responsive_control( 'links_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $c . ' .shelfgrid-mono__links' => 'gap: 4px {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'links_space', [
			'label'      => 'Space Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 2 ),
			'selectors'  => [ $c . ' .shelfgrid-mono__links' => 'padding-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'links_typo', $links, [ 'font_size' => [ 'default' => self::px( 12 ) ], 'font_weight' => [ 'default' => '400' ], 'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ] ] );
		$this->start_controls_tabs( 'links_style_tabs' );
		$this->start_controls_tab( 'links_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'links_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $focus => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'links_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ $focus => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'links_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'links_color_hover', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $hover => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'links_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ $hover => 'background: {{VALUE}};' ],
		] );
		$this->add_underline_control( 'links_hover_underline', $hover, 3 );
		$this->add_control( 'cart_color_card_hover', [
			'label'       => 'Add to Cart on Card Hover',
			'type'        => Controls::COLOR,
			'default'     => self::INK,
			'description' => 'While the pointer is over the card.',
			'selectors'   => [ $c . ':hover .shelfgrid-mono__links .shelfgrid-kc__cart--text' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'links_style_added', [ 'label' => 'Added' ] );
		$this->add_control( 'cart_added_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#1f7a45',
			'selectors' => [ $c . ' .shelfgrid-kc__cart--text.added' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'links_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 2, 0, 2, 0 ),
			'separator'  => 'before',
			'selectors'  => [ $links => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'links_icon_gap', [
			'label'      => 'Icon Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 5 ),
			'selectors'  => [ $links => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_icon_size', [
			'label'      => 'Arrow Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 24 ] ],
			'default'    => self::px( 13 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__cart--text svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$links = $this->kit_quickview_html( $product, $s, true ) . $this->kit_cart_html( $product, $s, 'text' );

		return $this->kit_card_open( $product, 'shelfgrid-mono' )
			. '<div class="shelfgrid-mono__top">'
				. $this->kit_media_html( $product, $s )
				. $this->kit_badges_html( $product, $s )
				. $this->kit_wishlist_html( $product, $s )
			. '</div>'
			. '<div class="shelfgrid-mono__body shelfgrid-d-flex">'
				. '<div class="shelfgrid-mono__line shelfgrid-d-flex">' . $this->kit_title_html( $product ) . $this->kit_price_html( $product ) . '</div>'
				. $this->kit_swatches_html( $product, $s )
				. ( $links ? '<div class="shelfgrid-mono__links shelfgrid-d-flex">' . $links . '</div>' : '' )
			. '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Mono_Block() );
	}
);
