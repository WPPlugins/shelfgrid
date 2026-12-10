<?php
/**
 * Product Clay block: a claymorphic card. Big rounded corners, a soft outer shadow and two inner
 * shadows (a light top-left, a tinted bottom-right) make the card look puffed up; the photo
 * sits pressed into it; the heart, quick view and add to cart are round "clay" buttons that
 * squash when pressed. Shadows are tinted from one Shade colour, so the look follows any
 * pastel. Grid or carousel. Built on the Product_Card_Kit trait.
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

class Product_Clay_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-product-clay';

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'Nunito';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-clay';

	/** Text, accent, muted text and card colour of the default look. */
	const INK    = '#2b2350';
	const ACCENT = '#7b5cff';
	const MUTED  = '#7a7299';
	const CARD   = '#f7f4ff';

	/** Soft clay bump of the round buttons, tinted by the Shade colour. */
	const BUMP = '4px 4px 10px -2px color-mix(in srgb, {{clay_shade.VALUE}} 45%, transparent), inset -3px -3px 6px color-mix(in srgb, {{clay_shade.VALUE}} 22%, transparent), inset 3px 3px 6px rgba(255, 255, 255, .9)';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-clay/product-clay.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-clay';
	}

	public function get_title() {
		return 'Product Clay (ShelfGrid)';
	}

	public function get_icon() {
		return 'marker';
	}

	public function get_keywords() {
		return [ 'product', 'card', 'claymorphism', 'soft', '3d', 'pastel', 'woocommerce', 'shelfgrid' ];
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

		// Style tab, first: General (layout, columns, gap, the clay shade and depth, the card box).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'slider', [ 4, 2, 1 ], [ 28, 16 ] );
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
				'arrow_offset' => [ 'default' => self::px( -62 ), 'tablet_default' => self::px( 6 ) ],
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
	 * Style tab, by card part. Every size, colour, spacing and shadow of the clay look is a
	 * control default here; product-clay.css keeps behaviour and structure only. Selectors start
	 * with {{WRAPPER}} .shelfgrid-clay, so they outrank the shared card kit (assets/card-kit.css).
	 * The shadows read the Shade colour with {{clay_shade.VALUE}}.
	 * ------------------------------------------------------------------ */

	/** Clay shade and depth, then the card box, inside General after Gap. */
	protected function add_general_style_controls() {
		$c = self::C;
		$this->add_control( 'clay_heading', [ 'label' => 'Clay', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'clay_shade', [
			'label'       => 'Shade',
			'type'        => Controls::COLOR,
			'default'     => '#8f7fe0',
			'description' => 'Tints every shadow. Pick a deeper tone of the card colour.',
		] );
		// The depth drives the card's raised shadow, the pressed photo bowl and the carousel's room for them.
		$this->add_responsive_control( 'clay_depth', [
			'label'          => 'Depth',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 4, 'max' => 24 ] ],
			'default'        => self::px( 12 ),
			'mobile_default' => self::px( 9 ),
			'selectors'      => [
				$c => 'box-shadow: {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}} calc({{SIZE}}{{UNIT}} * 2.4) calc({{SIZE}}{{UNIT}} * -.6) color-mix(in srgb, {{clay_shade.VALUE}} 45%, transparent), inset calc({{SIZE}}{{UNIT}} * -.7) calc({{SIZE}}{{UNIT}} * -.7) calc({{SIZE}}{{UNIT}} * 1.4) color-mix(in srgb, {{clay_shade.VALUE}} 24%, transparent), inset calc({{SIZE}}{{UNIT}} * .7) calc({{SIZE}}{{UNIT}} * .7) calc({{SIZE}}{{UNIT}} * 1.4) rgba(255, 255, 255, .85);',
				$c . ' .shelfgrid-kc__media, ' . $c . ' .shelfgrid-clay__icons .shelfgrid-kc__icon:active' => 'box-shadow: inset calc({{SIZE}}{{UNIT}} * .5) calc({{SIZE}}{{UNIT}} * .5) {{SIZE}}{{UNIT}} color-mix(in srgb, {{clay_shade.VALUE}} 26%, transparent), inset calc({{SIZE}}{{UNIT}} * -.5) calc({{SIZE}}{{UNIT}} * -.5) {{SIZE}}{{UNIT}} rgba(255, 255, 255, .8);',
				'{{WRAPPER}} .shelfgrid-carousel .splide__track' => 'padding: 10px calc({{SIZE}}{{UNIT}} * 2) calc({{SIZE}}{{UNIT}} * 3) 10px;',
			],
		] );

		$this->add_control( 'card_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'card_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::CARD,
			'selectors' => [ $c => 'background: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'card_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 14, 14, 18, 14 ),
			'selectors'  => [ $c => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_radius', [
			'label'          => 'Radius',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'        => self::px( 34 ),
			'mobile_default' => self::px( 28 ),
			'selectors'      => [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_gap', [
			'label'       => 'Space Below Photo',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'     => self::px( 14 ),
			'selectors'   => [ $c => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'card_lift', [
			'label'       => 'Hover Lift',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 16 ] ],
			'default'     => self::px( 6 ),
			'description' => 'The card rises (and grows 1%) on hover.',
			'selectors'   => [ $c . ':hover' => 'transform: translateY(calc({{SIZE}}{{UNIT}} * -1)) scale(1.01);' ],
		] );
		$this->add_responsive_control( 'body_padding', [
			'label'       => 'Text Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px', 'em' ],
			'default'     => self::dims( 0, 6, 0, 6 ),
			'separator'   => 'before',
			'description' => 'Space round the text under the photo.',
			'selectors'   => [ $c . ' .shelfgrid-clay__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'body_gap', [
			'label'      => 'Space Between Lines',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $c . ' .shelfgrid-clay__body' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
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
			'description' => 'Empty keeps the square bowl.',
			'selectors'   => [ $media => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( 'contain' );
		$this->add_control( 'image_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, ' . self::CARD . ' 92%, #8f7fe0)',
			'selectors' => [ $media => 'background-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'image_radius', [
			'label'          => 'Radius',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'        => self::px( 26 ),
			'mobile_default' => self::px( 22 ),
			'selectors'      => [ $media => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'image_inset', [
			'label'       => 'Image Padding',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%', 'px' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'     => [ 'size' => 11, 'unit' => '%' ],
			'description' => 'Space around the product inside its bowl.',
			'selectors'   => [ $media . ' img' => 'padding: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_drop_shadow', [
			'label'       => 'Product Shadow',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'A soft shadow under the product, in the Shade colour.',
			'selectors'   => [ $media . ' img' => 'filter: drop-shadow(0 12px 14px color-mix(in srgb, {{clay_shade.VALUE}} 35%, transparent));' ],
		] );
		$this->add_control( 'image_hover', [
			'label'                => 'Hover Motion',
			'type'                 => Controls::SELECT,
			'default'              => 'float',
			'options'              => [ 'float' => 'Float up', 'zoom' => 'Zoom', 'none' => 'None' ],
			'selectors_dictionary' => [ 'float' => 'translateY(-6px) scale(1.05)', 'zoom' => 'scale(1.05)', 'none' => 'none' ],
			'selectors'            => [ $c . ':hover .shelfgrid-kc__media img' => 'transform: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Badges ---------------------------------------------------------- */
		$this->start_controls_section( 'section_badges_style', [ 'label' => 'Badges', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_badges' => 'yes' ] ] );
		$badge = $c . ' .shelfgrid-kc__badge';
		$this->add_control( 'badges_offset', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__badges' => 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'badge_typo', $badge, [ 'font_size' => [ 'default' => self::px( 11 ) ], 'font_weight' => [ 'default' => '800' ] ] );
		$this->add_control( 'badge_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $badge => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_sale_bg', [
			'label'     => 'Sale Background',
			'type'      => Controls::COLOR,
			'default'   => '#ff7aa8',
			'selectors' => [ $c . ' .shelfgrid-kc__badge--sale' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_hot_bg', [
			'label'     => 'Featured Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffb547',
			'selectors' => [ $c . ' .shelfgrid-kc__badge--hot' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_hot_color', [
			'label'     => 'Featured Text',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $c . ' .shelfgrid-kc__badge--hot' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_new_bg', [
			'label'     => 'New Background',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $c . ' .shelfgrid-kc__badge--new' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 6, 12, 6, 12 ),
			'separator'  => 'before',
			'selectors'  => [ $badge => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'badge_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'selectors'  => [ $badge => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'badge_shadow', [
			'label'       => 'Clay Shadow',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Puffy badges, tinted by the Shade colour.',
			'selectors'   => [ $badge => 'box-shadow: 3px 3px 8px -2px color-mix(in srgb, {{clay_shade.VALUE}} 50%, transparent), inset -2px -2px 4px rgba(0, 0, 0, .12), inset 2px 2px 4px rgba(255, 255, 255, .45);' ],
		] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'title_typo', $c . ' .shelfgrid-kc__title', [
			'font_size'   => [ 'default' => self::px( 17 ) ],
			'font_weight' => [ 'default' => '800' ],
			'line_height' => [ 'default' => [ 'size' => 1.25, 'unit' => 'em' ] ],
		] );
		$this->add_responsive_control( 'title_clamp', [
			'label'       => 'Line Clamp',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 6, 'step' => 1 ] ],
			'default'     => [ 'size' => 2, 'unit' => 'px' ],
			'description' => 'Longer titles are cut after this many lines with "…".',
			'selectors'   => [ $c . ' .shelfgrid-kc__title a' => '-webkit-line-clamp: {{SIZE}}; line-clamp: {{SIZE}};' ],
		] );
		$this->add_hover_colors( 'title', $c . ' .shelfgrid-kc__title a', $c . ' .shelfgrid-kc__title a:hover', self::INK, self::ACCENT );
		$this->end_controls_section();

		/* Rating ---------------------------------------------------------- */
		$this->start_controls_section( 'section_rating_style', [ 'label' => 'Rating', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_rating' => 'yes' ] ] );
		$this->add_part_typography( 'rating_typo', $c . ' .shelfgrid-kc__rating', [ 'font_size' => [ 'default' => self::px( 13 ) ] ] );
		$this->add_control( 'rating_star', [
			'label'     => 'Star',
			'type'      => Controls::COLOR,
			'default'   => '#f5b301',
			'selectors' => [ $c . ' .shelfgrid-kc__rating > svg' => 'fill: {{VALUE}};' ],
		] );
		$this->add_control( 'rating_value_color', [
			'label'     => 'Score',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $c . ' .shelfgrid-kc__rating b' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'rating_color', [
			'label'     => 'Count',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $c . ' .shelfgrid-kc__rating' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Colour swatches ------------------------------------------------- */
		$this->start_controls_section( 'section_swatches_style', [ 'label' => 'Colour Swatches', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_swatches' => 'yes' ] ] );
		$this->add_control( 'swatch_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 24 ] ],
			'default'    => self::px( 14 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__swatch' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'swatch_ring', [
			'label'       => 'Ring',
			'type'        => Controls::COLOR,
			'default'     => self::CARD,
			'description' => 'Gap colour round each dot (the card colour). The dots are clay beads tinted by the Shade colour.',
			'selectors'   => [ $c . ' .shelfgrid-kc__swatch' => 'box-shadow: inset -1px -1px 2px rgba(0, 0, 0, .2), inset 1px 1px 2px rgba(255, 255, 255, .5), 0 0 0 2px {{VALUE}}, 2px 2px 4px color-mix(in srgb, {{clay_shade.VALUE}} 40%, transparent);' ],
		] );
		$this->add_part_typography( 'swatch_more_typo', $c . ' .shelfgrid-kc__swatch-more', [ 'font_size' => [ 'default' => self::px( 12 ) ] ] );
		$this->add_control( 'swatch_more_color', [
			'label'     => '"+N" Text',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $c . ' .shelfgrid-kc__swatch-more' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'price_typo', $c . ' .shelfgrid-kc__price', [ 'font_size' => [ 'default' => self::px( 20 ) ], 'font_weight' => [ 'default' => '900' ] ] );
		$this->add_control( 'price_color', [
			'label'     => 'Price',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $c . ' .shelfgrid-kc__price' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_sale_color', [
			'label'     => 'Sale Price',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $c . ' .shelfgrid-kc__price ins' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_color', [
			'label'     => 'Old Price',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $c . ' .shelfgrid-kc__price del' => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'price_space', [
			'label'       => 'Space Above',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'     => self::px( 4 ),
			'separator'   => 'before',
			'description' => 'Above the price and add to cart row.',
			'selectors'   => [ $c . ' .shelfgrid-clay__foot' => 'padding-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Icons (wishlist / quick view) ----------------------------------- */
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
		$stack = $c . ' .shelfgrid-clay__icons';
		$icon  = $stack . ' .shelfgrid-kc__icon';
		$this->add_control( 'icons_offset', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ $stack => 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icons_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $stack => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'icon_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 60 ] ],
			'default'    => self::px( 40 ),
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
			'default'   => self::CARD,
			'selectors' => [ $icon => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'icon_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'icon_color_hover', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $icon . ':hover, ' . $icon . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::CARD,
			'selectors' => [ $icon . ':hover, ' . $icon . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'icon_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 50 ], 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'separator'  => 'before',
			'selectors'  => [ $icon => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_shadow', [
			'label'       => 'Clay Shadow',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Raised clay buttons; they press in while held (General > Depth).',
			'selectors'   => [ $icon => 'box-shadow: ' . self::BUMP . ';' ],
		] );
		$this->add_control( 'icon_wish_active', [
			'label'     => 'Wishlisted Heart',
			'type'      => Controls::COLOR,
			'default'   => '#e5484d',
			'condition' => [ 'show_wishlist' => 'yes' ],
			'selectors' => [ $stack . ' .shelfgrid-kc__wish.is-active' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_wish_active_bg', [
			'label'     => 'Wishlisted Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffe1ec',
			'condition' => [ 'show_wishlist' => 'yes' ],
			'selectors' => [ $stack . ' .shelfgrid-kc__wish.is-active' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'tooltip_heading', [ 'label' => 'Tooltip', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'tooltip_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $icon . '[data-tip]::after' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'tooltip_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $icon . '[data-tip]::after' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'tooltip_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 999 ] ],
			'default'    => self::px( 999 ),
			'selectors'  => [ $icon . '[data-tip]::after' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Add to Cart (clay pebble) --------------------------------------- */
		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Add to Cart', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes' ] ] );
		$btn = $c . ' .shelfgrid-kc__cart--icon';
		// The pebble's shadow is tinted by its own background colour.
		$pebble = 'background: {{VALUE}}; box-shadow: 6px 6px 14px -4px color-mix(in srgb, {{VALUE}} 65%, transparent), inset -4px -4px 8px rgba(0, 0, 0, .18), inset 4px 4px 8px rgba(255, 255, 255, .35);';
		$this->add_responsive_control( 'cart_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 30, 'max' => 80 ] ],
			'default'    => self::px( 52 ),
			'selectors'  => [ $btn => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ], '%' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => self::px( 20 ),
			'selectors'  => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 36 ] ],
			'default'    => self::px( 22 ),
			'selectors'  => [ $btn . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'cart_style_tabs' );
		$this->start_controls_tab( 'cart_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'cart_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $btn . ', ' . $btn . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $btn . ', ' . $btn . ':focus' => $pebble ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'cart_color_hover', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $btn . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $btn . ':hover' => $pebble ],
		] );
		$this->add_control( 'cart_hover_motion', [
			'label'                => 'Motion',
			'type'                 => Controls::SELECT,
			'default'              => 'wobble',
			'options'              => [ 'wobble' => 'Lift & tilt', 'lift' => 'Lift', 'none' => 'None' ],
			'selectors_dictionary' => [ 'wobble' => 'translateY(-2px) rotate(-6deg)', 'lift' => 'translateY(-2px)', 'none' => 'none' ],
			'selectors'            => [ $btn . ':hover' => 'transform: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_added', [ 'label' => 'Added' ] );
		$this->add_control( 'cart_added_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#33c48d',
			'selectors' => [ $btn . '.added' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		return $this->kit_card_open( $product, 'shelfgrid-clay' )
			. '<div class="shelfgrid-clay__top">'
				. $this->kit_media_html( $product, $s )
				. $this->kit_badges_html( $product, $s )
				. '<div class="shelfgrid-clay__icons shelfgrid-d-flex">' . $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s ) . '</div>'
			. '</div>'
			. '<div class="shelfgrid-clay__body shelfgrid-d-flex">'
				. $this->kit_title_html( $product )
				. '<div class="shelfgrid-clay__meta shelfgrid-d-flex">' . $this->kit_rating_html( $product, $s ) . $this->kit_swatches_html( $product, $s ) . '</div>'
				. '<div class="shelfgrid-clay__foot shelfgrid-d-flex">' . $this->kit_price_html( $product ) . $this->kit_cart_html( $product, $s, 'icon' ) . '</div>'
			. '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Clay_Block() );
	}
);
