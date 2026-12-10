<?php
/**
 * Product Tilt block: a 3D parallax card. On a mouse or pen the card tilts toward the pointer
 * (a few degrees, set by Tilt Angle) and its layers sit at different depths, so the product
 * floats above a soft gradient stage while its floor shadow slides the other way and a sheen
 * follows the light (assets/js/pointer-fx.js writes the pointer position, CSS does the rest).
 * Keyboard focus gives a gentle fixed tilt; touch screens and reduced motion keep the card flat,
 * where everything still reads. Grid or carousel. Built on the Product_Card_Kit trait.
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

class Product_Tilt_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-product-tilt';

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'Outfit';

	/** Card root, for selectors (the look sits on .shelfgrid-tilt__inner, the layer that turns). */
	const C = '{{WRAPPER}} .shelfgrid-tilt';

	/** Text, accent and muted text of the default look. */
	const INK    = '#16182b';
	const ACCENT = '#ff4d6d';
	const MUTED  = '#6b6f86';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-tilt/product-tilt.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-tilt';
	}

	public function get_title() {
		return 'Product Tilt (ShelfGrid)';
	}

	public function get_icon() {
		return 'image-rotate';
	}

	public function get_keywords() {
		return [ 'product', 'card', '3d', 'tilt', 'parallax', 'float', 'woocommerce', 'shelfgrid' ];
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
				// --mx / --my (-1 … 1 from the centre) come from assets/js/pointer-fx.js.
				$this->add_control( 'tilt_angle', [
					'label'       => 'Tilt Angle',
					'type'        => Controls::NUMBER,
					'inline'      => true,
					'default'     => 10,
					'min'         => 0,
					'max'         => 15,
					'separator'   => 'before',
					'description' => 'Most degrees the card turns (0 keeps it flat). Visitors who ask for reduced motion always get a flat card.',
					'selectors'   => [ self::C . ' .shelfgrid-tilt__inner' => 'transform: rotateX(calc(var(--my, 0) * {{VALUE}}deg * -1)) rotateY(calc(var(--mx, 0) * {{VALUE}}deg));' ],
				] );
			}
		);
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, the card box and stage).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 4, 2, 1 ], [ 28, 16 ] );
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
				'arrow_offset' => [ 'default' => self::px( -58 ), 'tablet_default' => self::px( 6 ) ],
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
	 * Style tab, by card part. Every size, colour, spacing and shadow of the 3D look is a control
	 * default here; product-tilt.css keeps behaviour and structure only (the 3D layers, the pointer
	 * motion). Selectors start with {{WRAPPER}} .shelfgrid-tilt, so they outrank the shared card
	 * kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** Card box and text padding, inside General after Gap. */
	protected function add_general_style_controls() {
		$c     = self::C;
		$inner = $c . ' .shelfgrid-tilt__inner';
		$this->add_control( 'card_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'card_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $inner => 'background: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'card_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 10, 10, 10, 10 ),
			'selectors'  => [ $inner => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'    => self::px( 26 ),
			'selectors'  => [ $inner => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'card_shadow', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'soft',
			'options'              => [ 'soft' => 'Soft', 'none' => 'None' ],
			'selectors_dictionary' => [
				'soft' => '0 1px 2px rgba(22, 24, 43, .06), 0 18px 40px -22px rgba(22, 24, 43, .35)',
				'none' => 'none',
			],
			'description'          => 'While tilting, the shadow follows the pointer.',
			'selectors'            => [ $inner => 'box-shadow: {{VALUE}};' ],
		] );
		$this->add_control( 'card_sheen', [
			'label'       => 'Sheen',
			'type'        => Controls::COLOR,
			'default'     => 'rgba(255, 255, 255, .55)',
			'description' => 'The light on the card where the pointer is.',
			'selectors'   => [ $c . ' .shelfgrid-tilt__sheen' => 'background: radial-gradient(60% 60% at calc(50% + var(--mx, 0) * 50%) calc(50% + var(--my, 0) * 50%), {{VALUE}}, transparent 70%);' ],
		] );
		$this->add_responsive_control( 'body_padding', [
			'label'       => 'Text Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px', 'em' ],
			'default'     => self::dims( 14, 6, 4, 6 ),
			'separator'   => 'before',
			'description' => 'Space round the text under the stage.',
			'selectors'   => [ $c . ' .shelfgrid-tilt__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'body_gap', [
			'label'      => 'Space Between Lines',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $c . ' .shelfgrid-tilt__body' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'track_padding', [
			'label'       => 'Carousel Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'default'     => self::dims( 14, 8, 30, 8 ),
			'description' => 'Room for the tilted corners and shadows inside the carousel.',
			'condition'   => [ 'layout' => 'slider' ],
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-carousel .splide__track' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Stage & image --------------------------------------------------- */
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Stage & Image', 'tab' => Controls::TAB_STYLE ] );
		$stage = $c . ' .shelfgrid-tilt__stage';
		$media = $c . ' .shelfgrid-kc__media';
		$this->add_control( 'stage_a', [
			'label'     => 'Stage Colour (top)',
			'type'      => Controls::COLOR,
			'default'   => '#eef1ff',
			'selectors' => [ $stage => 'background: linear-gradient(160deg, {{VALUE}}, {{stage_b.VALUE}});' ],
		] );
		$this->add_control( 'stage_b', [
			'label'   => 'Stage Colour (bottom)',
			'type'    => Controls::COLOR,
			'default' => '#ffeef3',
		] );
		$this->add_responsive_control( 'image_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'    => self::px( 20 ),
			'selectors'  => [ $stage . ', ' . $media => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'vh' ],
			'range'       => [ 'px' => [ 'min' => 80, 'max' => 600 ], 'vh' => [ 'min' => 10, 'max' => 80 ] ],
			'separator'   => 'before',
			'description' => 'Empty keeps the square stage.',
			'selectors'   => [ $media => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( 'contain' );
		$this->add_responsive_control( 'image_inset', [
			'label'       => 'Image Padding',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%', 'px' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'     => [ 'size' => 12, 'unit' => '%' ],
			'description' => 'Space around the product on its stage.',
			'selectors'   => [ $media . ' img' => 'padding: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_shadow', [
			'label'     => 'Product Shadow',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(22, 24, 43, .18)',
			'selectors' => [ $media . ' img' => 'filter: drop-shadow(0 10px 10px {{VALUE}});' ],
		] );
		$this->add_control( 'floor_color', [
			'label'       => 'Floor Shadow',
			'type'        => Controls::COLOR,
			'default'     => 'rgba(22, 24, 43, .28)',
			'description' => 'The soft shadow under the product; it slides against the tilt.',
			'selectors'   => [ $c . ' .shelfgrid-tilt__floor' => 'background: radial-gradient(closest-side, {{VALUE}}, transparent);' ],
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
		$this->add_part_typography( 'badge_typo', $badge, [ 'font_size' => [ 'default' => self::px( 11 ) ] ] );
		$this->add_control( 'badge_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $badge => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_sale_bg', [
			'label'     => 'Sale Background',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $c . ' .shelfgrid-kc__badge--sale' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_hot_bg', [
			'label'     => 'Featured Background',
			'type'      => Controls::COLOR,
			'default'   => '#ff5a36',
			'selectors' => [ $c . ' .shelfgrid-kc__badge--hot' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_new_bg', [
			'label'     => 'New Background',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $c . ' .shelfgrid-kc__badge--new' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 5, 11, 5, 11 ),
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
			'label'     => 'Shadow',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(22, 24, 43, .4)',
			'selectors' => [ $badge => 'box-shadow: 0 6px 14px -6px {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Category -------------------------------------------------------- */
		$this->start_controls_section( 'section_category_style', [ 'label' => 'Category', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_category' => 'yes' ] ] );
		$this->add_part_typography( 'cat_typo', $c . ' .shelfgrid-kc__cat', [ 'font_size' => [ 'default' => self::px( 12 ) ], 'font_weight' => [ 'default' => '500' ] ] );
		$this->add_hover_colors( 'cat', $c . ' .shelfgrid-kc__cat', $c . ' .shelfgrid-kc__cat:hover', self::MUTED, self::ACCENT );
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

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'title_typo', $c . ' .shelfgrid-kc__title', [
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
			'selectors'   => [ $c . ' .shelfgrid-kc__title a' => '-webkit-line-clamp: {{SIZE}}; line-clamp: {{SIZE}};' ],
		] );
		$this->add_hover_colors( 'title', $c . ' .shelfgrid-kc__title a', $c . ' .shelfgrid-kc__title a:hover', self::INK, self::ACCENT );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'price_typo', $c . ' .shelfgrid-kc__price', [
			'font_size'      => [ 'default' => self::px( 19 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.01, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'price_color', [
			'label'     => 'Price',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $c . ' .shelfgrid-kc__price' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_sale_color', [
			'label'     => 'Sale Price',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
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
			'default'     => self::px( 8 ),
			'separator'   => 'before',
			'description' => 'Above the price and add to cart row.',
			'selectors'   => [ $c . ' .shelfgrid-tilt__foot' => 'padding-top: {{SIZE}}{{UNIT}};' ],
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
		$stack = $c . ' .shelfgrid-tilt__icons';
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
			'default'    => self::px( 8 ),
			'selectors'  => [ $stack => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'icon_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 56 ] ],
			'default'    => self::px( 38 ),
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
			'default'   => '#ffffff',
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
			'default'   => '#ffffff',
			'selectors' => [ $icon . ':hover, ' . $icon . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'icon_shadow', [
			'label'     => 'Shadow',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(22, 24, 43, .45)',
			'separator' => 'before',
			'selectors' => [ $icon => 'box-shadow: 0 8px 18px -8px {{VALUE}};' ],
		] );
		$this->add_control( 'icon_wish_active', [
			'label'     => 'Wishlisted Heart',
			'type'      => Controls::COLOR,
			'default'   => '#e5484d',
			'condition' => [ 'show_wishlist' => 'yes' ],
			'selectors' => [ $stack . ' .shelfgrid-kc__wish.is-active' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Add to Cart (round "+") ----------------------------------------- */
		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Add to Cart', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes' ] ] );
		$btn = $c . ' .shelfgrid-kc__cart--round';
		$this->add_responsive_control( 'cart_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 30, 'max' => 72 ] ],
			'default'    => self::px( 46 ),
			'selectors'  => [ $btn => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 32 ] ],
			'default'    => self::px( 20 ),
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
			'default'   => self::INK,
			'selectors' => [ $btn . ', ' . $btn . ':focus' => 'background: {{VALUE}};' ],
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
			'selectors' => [ $btn . ':hover' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_hover_spin', [
			'label'                => 'Motion',
			'type'                 => Controls::SELECT,
			'default'              => 'spin',
			'options'              => [ 'spin' => 'Turn a quarter', 'none' => 'None' ],
			// The button keeps its 3D depth (translateZ) in every state.
			'selectors_dictionary' => [ 'spin' => 'translateZ(10px) rotate(90deg)', 'none' => 'translateZ(10px)' ],
			'selectors'            => [ $btn . ':hover' => 'transform: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_added', [ 'label' => 'Added' ] );
		$this->add_control( 'cart_added_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#1f9d55',
			'selectors' => [ $btn . '.added' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'cart_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 50 ], 'px' => [ 'min' => 0, 'max' => 36 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'separator'  => 'before',
			'selectors'  => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_shadow', [
			'label'     => 'Shadow',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(22, 24, 43, .7)',
			'selectors' => [ $btn . ', ' . $btn . ':focus' => 'box-shadow: 0 10px 20px -10px {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			wp_enqueue_script( 'shelfgrid-pointer-fx' );
		}
		$icons = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s );
		$open  = preg_replace( '/^<div /', '<div data-shelfgrid-fx="tilt" ', $this->kit_card_open( $product, 'shelfgrid-tilt' ) );

		return $open
			. '<div class="shelfgrid-tilt__inner shelfgrid-d-flex">'
				. '<div class="shelfgrid-tilt__stage">'
					. '<span class="shelfgrid-tilt__floor" aria-hidden="true"></span>'
					. $this->kit_media_html( $product, $s )
					. $this->kit_badges_html( $product, $s )
					. ( $icons ? '<div class="shelfgrid-tilt__icons shelfgrid-d-flex">' . $icons . '</div>' : '' )
				. '</div>'
				. '<div class="shelfgrid-tilt__body shelfgrid-d-flex">'
					. '<div class="shelfgrid-tilt__meta shelfgrid-d-flex">' . $this->kit_category_html( $product, $s ) . $this->kit_rating_html( $product, $s ) . '</div>'
					. $this->kit_title_html( $product )
					. '<div class="shelfgrid-tilt__foot shelfgrid-d-flex">' . $this->kit_price_html( $product ) . $this->kit_cart_html( $product, $s, 'round' ) . '</div>'
				. '</div>'
				. '<span class="shelfgrid-tilt__sheen" aria-hidden="true"></span>'
			. '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Tilt_Block() );
	}
);
