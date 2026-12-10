<?php
/**
 * Product Neo block: a neubrutalist card. Thick ink outlines and hard offset shadows with no
 * blur; each photo sits on the next flat, saturated colour of a four-colour palette; sticker
 * badges sit at an angle; square heart and quick view buttons stay on the photo; a chunky
 * full-width "Add to cart" button presses down into its shadow when clicked. The card lifts on
 * hover. Grid or carousel. Built on the Product_Card_Kit trait.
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

class Product_Neo_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-product-neo';

	/** Default palette: sun, bubblegum, sky, lime. */
	const PALETTE = [ '#ffd23f', '#ff90b3', '#7cc6fe', '#a6e86b' ];

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'Space Grotesk';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-neo';

	/** Ink (text, outlines, shadows), accent and muted text of the default look. */
	const INK    = '#111111';
	const ACCENT = '#ff5c00';
	const MUTED  = '#3d3d3d';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-neo/product-neo.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-neo';
	}

	public function get_title() {
		return 'Product Neo (ShelfGrid)';
	}

	public function get_icon() {
		return 'screenoptions';
	}

	public function get_keywords() {
		return [ 'product', 'card', 'neubrutalism', 'brutalist', 'bold', 'shadow', 'woocommerce', 'shelfgrid' ];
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

		$this->register_kit_card_controls( [ 'show_second_image', 'show_badges', 'show_category', 'show_rating', 'show_wishlist', 'show_quickview', 'show_cart' ] );
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, ink outline and shadow, the card box).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 4, 2, 2 ], [ 24, 14 ] );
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
				'arrow_offset' => [ 'default' => self::px( -60 ), 'tablet_default' => self::px( 6 ) ],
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
	 * Style tab, by card part. Every size, colour, spacing and shadow of the neubrutalist look is
	 * a control default here; product-neo.css keeps behaviour and structure only. Outlines and
	 * hard shadows read the Ink colour ({{neo_ink.VALUE}}). Selectors start with
	 * {{WRAPPER}} .shelfgrid-neo, so they outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** Ink, outline and shadow, then the card box, inside General after Gap. */
	protected function add_general_style_controls() {
		$c = self::C;
		$this->add_control( 'neo_heading', [ 'label' => 'Outline & Shadow', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'neo_ink', [
			'label'       => 'Ink',
			'type'        => Controls::COLOR,
			'default'     => self::INK,
			'description' => 'Colour of every outline and hard shadow.',
		] );
		$this->add_control( 'neo_border', [
			'label'       => 'Outline Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 6 ] ],
			'default'     => self::px( 3 ),
			'description' => 'Card, photo and add to cart outline.',
			'selectors'   => [ $c . ', ' . $c . ' .shelfgrid-kc__media, ' . $c . ' .shelfgrid-kc__cart--pill' => 'border: {{SIZE}}{{UNIT}} solid {{neo_ink.VALUE}};' ],
		] );
		// The offset drives the card's hard shadow, its hover lift and the carousel's room for it.
		$this->add_responsive_control( 'neo_shadow', [
			'label'          => 'Shadow Offset',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 14 ] ],
			'default'        => self::px( 6 ),
			'mobile_default' => self::px( 4 ),
			'selectors'      => [
				$c                                                => 'box-shadow: {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}} 0 {{neo_ink.VALUE}};',
				$c . ':hover'                                     => 'transform: translate(-3px, -3px); box-shadow: calc({{SIZE}}{{UNIT}} + 3px) calc({{SIZE}}{{UNIT}} + 3px) 0 {{neo_ink.VALUE}};',
				'{{WRAPPER}} .shelfgrid-carousel .splide__track' => 'padding: 4px calc({{SIZE}}{{UNIT}} + 4px) calc({{SIZE}}{{UNIT}} + 6px) 4px;',
			],
		] );

		$this->add_control( 'card_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'card_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#fffdf5',
			'selectors' => [ $c => 'background: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'card_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 14 ),
			'selectors'  => [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'top_margin', [
			'label'          => 'Photo Margin',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px' ],
			'default'        => self::dims( 10, 10, 0, 10 ),
			'mobile_default' => self::dims( 8, 8, 0, 8 ),
			'description'    => 'Space between the card edge and the photo.',
			'selectors'      => [ $c . ' .shelfgrid-neo__top' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'body_padding', [
			'label'          => 'Text Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px', 'em' ],
			'default'        => self::dims( 14, 14, 16, 14 ),
			'mobile_default' => self::dims( 12, 10, 12, 10 ),
			'selectors'      => [ $c . ' .shelfgrid-neo__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'body_gap', [
			'label'      => 'Space Between Lines',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $c . ' .shelfgrid-neo__body' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
	}

	protected function register_part_style_controls() {
		$c   = self::C;
		$ink = '{{neo_ink.VALUE}}';

		/* Image ----------------------------------------------------------- */
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$media = $c . ' .shelfgrid-kc__media';
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'vh' ],
			'range'       => [ 'px' => [ 'min' => 80, 'max' => 600 ], 'vh' => [ 'min' => 10, 'max' => 80 ] ],
			'description' => 'Empty keeps the square frame.',
			'selectors'   => [ $media => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( 'contain' );
		$this->add_control( 'palette_note', [
			'type'      => Controls::RAW_HTML,
			'raw'       => 'Photos take these colours in turn. "Background" below paints them all one colour instead.',
			'separator' => 'before',
		] );
		foreach ( self::PALETTE as $i => $color ) {
			$this->add_control( 'neo_color_' . ( $i + 1 ), [
				'label'     => 'Colour ' . ( $i + 1 ),
				'type'      => Controls::COLOR,
				'default'   => $color,
				'selectors' => [ '{{WRAPPER}} .shelfgrid-neo--' . ( $i + 1 ) . ' .shelfgrid-kc__media' => 'background-color: {{VALUE}};' ],
			] );
		}
		$this->add_control( 'image_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $c . '.shelfgrid-kc .shelfgrid-kc__media' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'image_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 8 ),
			'separator'  => 'before',
			'selectors'  => [ $media => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'image_inset', [
			'label'       => 'Image Padding',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%', 'px' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'     => [ 'size' => 9, 'unit' => '%' ],
			'description' => 'Space around the product inside its frame.',
			'selectors'   => [ $media . ' img' => 'padding: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_shadow', [
			'label'     => 'Product Shadow',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0, 0, 0, .18)',
			'selectors' => [ $media . ' img' => 'filter: drop-shadow(4px 4px 0 {{VALUE}});' ],
		] );
		$this->add_control( 'image_hover', [
			'label'                => 'Hover Motion',
			'type'                 => Controls::SELECT,
			'default'              => 'tilt',
			'options'              => [ 'tilt' => 'Tilt & zoom', 'zoom' => 'Zoom', 'none' => 'None' ],
			'selectors_dictionary' => [ 'tilt' => 'rotate(-3deg) scale(1.04)', 'zoom' => 'scale(1.04)', 'none' => 'none' ],
			'selectors'            => [ $c . ':hover .shelfgrid-kc__media img' => 'transform: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Badges (outlined stickers) -------------------------------------- */
		$this->start_controls_section( 'section_badges_style', [ 'label' => 'Badges', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_badges' => 'yes' ] ] );
		$badge = $c . ' .shelfgrid-kc__badge';
		$this->add_control( 'badges_top', [
			'label'      => 'Top Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => -20, 'max' => 40 ] ],
			'default'    => self::px( -8 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__badges' => 'top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'badges_left', [
			'label'      => 'Left Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => -20, 'max' => 40 ] ],
			'default'    => self::px( -6 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__badges' => 'left: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'badges_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__badges' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'badge_typo', $badge, [ 'font_size' => [ 'default' => self::px( 12 ) ], 'font_weight' => [ 'default' => '700' ] ] );
		$this->add_control( 'badge_sale_bg', [
			'label'     => 'Sale Background',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $c . ' .shelfgrid-kc__badge--sale' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_sale_color', [
			'label'     => 'Sale Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $c . ' .shelfgrid-kc__badge--sale' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_hot_bg', [
			'label'     => 'Featured Background',
			'type'      => Controls::COLOR,
			'default'   => self::PALETTE[0],
			'selectors' => [ $c . ' .shelfgrid-kc__badge--hot' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_new_bg', [
			'label'     => 'New Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $c . ' .shelfgrid-kc__badge--new' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_color', [
			'label'     => 'Featured / New Text',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $c . ' .shelfgrid-kc__badge--hot, ' . $c . ' .shelfgrid-kc__badge--new' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 5, 10, 5, 10 ),
			'separator'  => 'before',
			'selectors'  => [ $badge => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'badge_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $badge => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'badge_outline', [
			'label'       => 'Outline Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'     => self::px( 2 ),
			'description' => 'Outline and hard shadow, in the Ink colour.',
			'selectors'   => [ $badge => 'border: {{SIZE}}{{UNIT}} solid ' . $ink . '; box-shadow: {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}} 0 ' . $ink . ';' ],
		] );
		$this->add_control( 'badge_tilt', [
			'label'       => 'Sticker Tilt',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Badges sit at an angle, the second one the other way.',
			'selectors'   => [
				$badge                  => 'transform: rotate(-6deg);',
				$badge . ':nth-child(2)' => 'transform: rotate(4deg);',
			],
		] );
		$this->end_controls_section();

		/* Category -------------------------------------------------------- */
		$this->start_controls_section( 'section_category_style', [ 'label' => 'Category', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_category' => 'yes' ] ] );
		$this->add_part_typography( 'cat_typo', $c . ' .shelfgrid-kc__cat', [
			'font_size'      => [ 'default' => self::px( 12 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.04, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->add_hover_colors( 'cat', $c . ' .shelfgrid-kc__cat', $c . ' .shelfgrid-kc__cat:hover', self::INK, self::ACCENT );
		$this->end_controls_section();

		/* Rating ---------------------------------------------------------- */
		$this->start_controls_section( 'section_rating_style', [ 'label' => 'Rating', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_rating' => 'yes' ] ] );
		$this->add_part_typography( 'rating_typo', $c . ' .shelfgrid-kc__rating', [ 'font_size' => [ 'default' => self::px( 12 ) ], 'font_weight' => [ 'default' => '600' ] ] );
		$this->add_control( 'rating_star', [
			'label'     => 'Star',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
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
			'default'   => self::INK,
			'selectors' => [ $c . ' .shelfgrid-kc__rating' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'title_typo', $c . ' .shelfgrid-kc__title', [
			'font_size'      => [ 'default' => self::px( 18 ), 'mobile_default' => self::px( 15 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'line_height'    => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.02, 'unit' => 'em' ] ],
		] );
		$this->add_responsive_control( 'title_clamp', [
			'label'       => 'Line Clamp',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 6, 'step' => 1 ] ],
			'default'     => [ 'size' => 2, 'unit' => 'px' ],
			'description' => 'Longer titles are cut after this many lines with "…".',
			'selectors'   => [ $c . ' .shelfgrid-kc__title a' => '-webkit-line-clamp: {{SIZE}}; line-clamp: {{SIZE}};' ],
		] );
		$this->add_hover_colors( 'title', $c . ' .shelfgrid-kc__title a', $c . ' .shelfgrid-kc__title a:hover', self::INK, self::INK );
		$this->add_control( 'title_underline', [
			'label'       => 'Hover Underline',
			'type'        => Controls::COLOR,
			'default'     => self::ACCENT,
			'description' => 'A thick marker line under the name on hover.',
			'selectors'   => [ $c . ' .shelfgrid-kc__title a:hover' => 'text-decoration: underline; text-decoration-thickness: 3px; text-underline-offset: 3px; text-decoration-color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'price_typo', $c . ' .shelfgrid-kc__price', [
			'font_size'      => [ 'default' => self::px( 22 ), 'mobile_default' => self::px( 18 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.02, 'unit' => 'em' ] ],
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
			'default'   => self::INK,
			'selectors' => [ $c . ' .shelfgrid-kc__price ins' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_color', [
			'label'     => 'Old Price',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $c . ' .shelfgrid-kc__price del' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_size', [
			'label'       => 'Old Price Size',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'em' ],
			'range'       => [ 'em' => [ 'min' => 0.4, 'max' => 1, 'step' => 0.05 ] ],
			'default'     => [ 'size' => 0.65, 'unit' => 'em' ],
			'description' => 'Relative to the price.',
			'selectors'   => [ $c . ' .shelfgrid-kc__price del' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'price_space', [
			'label'      => 'Space Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 2 ),
			'separator'  => 'before',
			'selectors'  => [ $c . ' .shelfgrid-neo__foot' => 'padding-top: {{SIZE}}{{UNIT}};' ],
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
		$stack = $c . ' .shelfgrid-neo__icons';
		$icon  = $stack . ' .shelfgrid-kc__icon';
		$this->add_control( 'icons_offset', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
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
			'label'          => 'Size',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 24, 'max' => 56 ] ],
			'default'        => self::px( 38 ),
			'mobile_default' => self::px( 32 ),
			'selectors'      => [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'icon_glyph_size', [
			'label'          => 'Icon Size',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 10, 'max' => 28 ] ],
			'default'        => self::px( 18 ),
			'selectors'      => [ $icon . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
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
			'default'   => '#ffffff',
			'selectors' => [ $icon . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $icon . ':hover' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'icon_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ], '%' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => self::px( 8 ),
			'separator'  => 'before',
			'selectors'  => [ $icon => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_outline', [
			'label'       => 'Outline Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'     => self::px( 2 ),
			'description' => 'Outline and hard shadow, in the Ink colour; the button presses into it.',
			'selectors'   => [ $icon => 'border: {{SIZE}}{{UNIT}} solid ' . $ink . '; box-shadow: {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}} 0 ' . $ink . ';' ],
		] );
		$this->add_control( 'icon_wish_active', [
			'label'     => 'Wishlisted Heart',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'condition' => [ 'show_wishlist' => 'yes' ],
			'selectors' => [ $stack . ' .shelfgrid-kc__wish.is-active' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_wish_active_bg', [
			'label'     => 'Wishlisted Background',
			'type'      => Controls::COLOR,
			'default'   => '#ff90b3',
			'condition' => [ 'show_wishlist' => 'yes' ],
			'selectors' => [ $stack . ' .shelfgrid-kc__wish.is-active' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'tooltip_radius', [
			'label'      => 'Tooltip Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 4 ),
			'separator'  => 'before',
			'selectors'  => [ $icon . '[data-tip]::after' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Add to Cart (chunky button) ------------------------------------- */
		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Add to Cart', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes' ] ] );
		$btn = $c . ' .shelfgrid-kc__cart--pill';
		$this->add_part_typography( 'cart_typo', $btn, [
			'font_size'   => [ 'default' => self::px( 15 ), 'mobile_default' => self::px( 12 ) ],
			'font_weight' => [ 'default' => '700' ],
			'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
		] );
		$this->start_controls_tabs( 'cart_style_tabs' );
		$this->start_controls_tab( 'cart_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'cart_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $btn . ', ' . $btn . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $btn . ', ' . $btn . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'cart_color_hover', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $btn . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $btn . ':hover' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_added', [ 'label' => 'Added' ] );
		$this->add_control( 'cart_added_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $btn . '.added' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_added_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::PALETTE[3],
			'selectors' => [ $btn . '.added' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'cart_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'separator'  => 'before',
			'selectors'  => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_shadow', [
			'label'       => 'Shadow Offset',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 12 ] ],
			'default'     => self::px( 4 ),
			'description' => 'Hard shadow in the Ink colour; the button presses into it. The outline is General > Outline Width.',
			'selectors'   => [ $btn => 'box-shadow: {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}} 0 ' . $ink . ';' ],
		] );
		$this->add_responsive_control( 'cart_height', [
			'label'          => 'Height',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 30, 'max' => 64 ] ],
			'default'        => self::px( 48 ),
			'mobile_default' => self::px( 42 ),
			// The button's flex box rides on its height, which always has a value.
			'selectors'      => [ $btn => 'display: flex; align-items: center; justify-content: center; width: 100%; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_padding', [
			'label'          => 'Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px', 'em' ],
			'default'        => self::dims( 0, 14, 0, 14 ),
			'mobile_default' => self::dims( 0, 8, 0, 8 ),
			'selectors'      => [ $btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_space', [
			'label'      => 'Space Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $btn => 'margin: {{SIZE}}{{UNIT}} 0 0;' ],
		] );
		$this->add_responsive_control( 'cart_gap', [
			'label'          => 'Icon Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'        => self::px( 8 ),
			'mobile_default' => self::px( 6 ),
			'selectors'      => [ $btn => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_icon_size', [
			'label'          => 'Icon Size',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 10, 'max' => 28 ] ],
			'default'        => self::px( 18 ),
			'mobile_default' => self::px( 15 ),
			'selectors'      => [ $btn . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_nowrap', [
			'label'          => 'Keep on One Line',
			'type'           => Controls::SWITCHER,
			'default'        => '',
			'mobile_default' => 'yes',
			'description'    => 'On by default on phones, where two cards share a row.',
			'selectors'      => [ $btn => 'white-space: nowrap;' ],
		] );
		$this->end_controls_section();
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$tone  = $index % count( self::PALETTE ) + 1;
		$icons = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s );

		return $this->kit_card_open( $product, 'shelfgrid-neo shelfgrid-neo--' . $tone )
			. '<div class="shelfgrid-neo__top">'
				. $this->kit_media_html( $product, $s )
				. $this->kit_badges_html( $product, $s )
				. ( $icons ? '<div class="shelfgrid-neo__icons shelfgrid-d-flex">' . $icons . '</div>' : '' )
			. '</div>'
			. '<div class="shelfgrid-neo__body shelfgrid-d-flex">'
				. '<div class="shelfgrid-neo__meta shelfgrid-d-flex">' . $this->kit_category_html( $product, $s ) . $this->kit_rating_html( $product, $s ) . '</div>'
				. $this->kit_title_html( $product )
				. '<div class="shelfgrid-neo__foot">' . $this->kit_price_html( $product ) . '</div>'
				. $this->kit_cart_html( $product, $s, 'pill' )
			. '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Neo_Block() );
	}
);
