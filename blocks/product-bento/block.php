<?php
/**
 * Product Bento block: a featured grid. The first product is a 2 × 2 hero tile with its short
 * description and a full Add to cart button; the others are compact bordered tiles with the
 * image on a soft panel, title and price, and a row of round buttons (wishlist, quick view, add
 * to cart). Below 1025px the hero spans the full row. Grid only. Built on the Product_Card_Kit
 * trait.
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

class Product_Bento_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-product-bento';

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'DM Sans';

	/** Tile (card) root, for selectors; the hero tile adds .is-featured. */
	const C = '{{WRAPPER}} .shelfgrid-bento';
	const H = '{{WRAPPER}} .shelfgrid-bento.is-featured';

	/** Text, accent (sale badge, hovers), muted text, tile and button colours of the default look. */
	const INK    = '#16161d';
	const ACCENT = '#4f46e5';
	const MUTED  = '#6b6b7b';
	const TILE   = '#ffffff';
	const BTN    = '#f1f1f6';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-bento/product-bento.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-bento';
	}

	public function get_title() {
		return 'Product Bento (ShelfGrid)';
	}

	public function get_icon() {
		return 'screenoptions';
	}

	public function get_keywords() {
		return [ 'product', 'bento', 'featured', 'grid', 'hero', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		// No Heading section: put a Heading / Button block next to it.
		// Products popover (the query + the category filter switch), then Image Size below it.
		$this->register_query_controls(
			9,
			'latest',
			function () {
				$this->add_query_filter_controls();
			},
			function () {
				$this->add_kit_image_controls( '1/1', 'contain', [ 'size' ] );
			}
		);

		$this->register_kit_card_controls(
			[ 'show_second_image', 'show_badges', 'show_category', 'show_rating', 'show_excerpt', 'show_wishlist', 'show_quickview', 'show_cart' ],
			[],
			function () {
				$this->add_control( 'featured', [
					'label'       => 'Feature the First Product',
					'type'        => Controls::SWITCHER,
					'default'     => 'yes',
					'separator'   => 'before',
					'description' => '2 × 2 hero tile with its short description. With 4 columns, 9 products fill three rows.',
				] );
			}
		);
		$this->register_kit_pagination_controls();

		// Style tab, first: General (columns, gap, the tile box).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_general_style_controls();
		$this->add_kit_image_controls( '1/1', 'contain', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per card part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		$this->register_kit_paging_style_controls();

		// Not offered on this block: the square ratio (Image > Height overrides it), the default
		// quick view template and two-line titles (Title > Line Clamp). Hidden rather than removed,
		// so their defaults still write the CSS.
		foreach ( [ 'image_ratio', 'quickview_template', 'title_lines' ] as $id ) {
			$this->controls[ $id ]['type'] = Controls::HIDDEN;
			unset( $this->controls[ $id ]['condition'] );
		}
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, colour and spacing of the bento look is a control
	 * default here; product-bento.css keeps behaviour and structure only (the grid, the hero
	 * tile's spans). Selectors start with {{WRAPPER}} .shelfgrid-bento, so they outrank the shared
	 * card kit (assets/card-kit.css); the hero tile's start with .shelfgrid-bento.is-featured.
	 * ------------------------------------------------------------------ */

	/** Columns, gap and the tile box. */
	protected function add_general_style_controls() {
		$c    = self::C;
		$grid = '{{WRAPPER}} .shelfgrid-bento__grid';
		$this->add_responsive_control( 'columns', [
			'label'          => 'Columns',
			'type'           => Controls::NUMBER,
			'inline'         => true,
			'default'        => 4,
			'tablet_default' => 2,
			'mobile_default' => 1,
			'min'            => 1,
			'max'            => 6,
			'selectors'      => [ $grid => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
		] );
		$this->add_responsive_control( 'gap', [
			'label'          => 'Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'        => self::px( 16 ),
			'mobile_default' => self::px( 12 ),
			'selectors'      => [ $grid => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'card_heading', [ 'label' => 'Tile', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->start_controls_tabs( 'card_style_tabs' );
		$this->start_controls_tab( 'card_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'card_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::TILE,
			'selectors' => [ $c => 'background: {{VALUE}};' ],
		] );
		$this->add_line_border( 'card_border', $c, '#ececf2' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'card_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'card_border_color_hover', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ $c . ':hover' => 'border-color: {{VALUE}};' ],
		] );
		$this->add_control( 'card_shadow_hover', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'lifted',
			'options'              => [ 'lifted' => 'Lifted', 'soft' => 'Soft', 'none' => 'None' ],
			'selectors_dictionary' => [
				'lifted' => '0 18px 40px -18px rgba(22, 22, 40, .25)',
				'soft'   => '0 8px 20px -10px rgba(22, 22, 40, .18)',
				'none'   => 'none',
			],
			'selectors'            => [ $c . ':hover' => 'box-shadow: {{VALUE}};' ],
		] );
		$this->add_control( 'card_lift', [
			'label'      => 'Lift',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 16 ] ],
			'default'    => self::px( 2 ),
			'selectors'  => [ $c . ':hover' => 'transform: translateY(calc({{SIZE}}{{UNIT}} * -1));' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_responsive_control( 'card_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'    => self::px( 22 ),
			'separator'  => 'before',
			'selectors'  => [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 12, 12, 12, 12 ),
			'selectors'  => [ $c => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_gap', [
			'label'      => 'Space Below Image',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ $c => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'body_padding', [
			'label'       => 'Text Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px', 'em' ],
			'default'     => self::dims( 2, 4, 2, 4 ),
			'description' => 'Round the text under the image.',
			'selectors'   => [ $c . ' .shelfgrid-bento__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'body_gap', [
			'label'      => 'Space Between Lines',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $c . ' .shelfgrid-bento__body' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'meta_gap', [
			'label'       => 'Category / Rating Gap',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'     => self::px( 8 ),
			'selectors'   => [ $c . ' .shelfgrid-bento__meta' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'foot_space', [
			'label'       => 'Space Above Price',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'     => self::px( 6 ),
			'description' => 'The price and buttons row sits at the bottom of the tile.',
			'selectors'   => [ $c . ' .shelfgrid-bento__foot' => 'padding-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'foot_gap', [
			'label'      => 'Price to Buttons Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $c . ' .shelfgrid-bento__foot' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
	}

	protected function register_part_style_controls() {
		$c = self::C;
		$h = self::H;

		/* Hero tile (the featured first product) --------------------------- */
		$this->start_controls_section( 'section_hero_style', [ 'label' => 'Hero Tile', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'featured' => 'yes' ] ] );
		$this->add_control( 'hero_bg', [
			'label'       => 'Background Tint',
			'type'        => Controls::COLOR,
			'default'     => '#f6f5ff',
			'description' => 'Fades into the tile background (General) from the top left.',
			'selectors'   => [ $h => 'background: linear-gradient(160deg, {{VALUE}} 0%, {{card_bg.VALUE}} 60%);' ],
		] );
		$this->add_responsive_control( 'hero_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 16, 16, 16, 16 ),
			'selectors'  => [ $h => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'hero_image_height', [
			'label'       => 'Image Min Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 120, 'max' => 600 ] ],
			'default'     => self::px( 260 ),
			'description' => 'The image fills the tile; this is its least height.',
			'selectors'   => [ $h . ' .shelfgrid-kc__media' => 'min-height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'hero_image_bg', [
			'label'     => 'Image Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $h . ' .shelfgrid-kc__media' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'hero_image_inset', [
			'label'      => 'Image Padding',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => [ 'size' => 8, 'unit' => '%' ],
			'selectors'  => [ $h . ' .shelfgrid-kc__media img' => 'padding: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'hero_body_padding', [
			'label'      => 'Text Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 6, 6, 2, 6 ),
			'separator'  => 'before',
			'selectors'  => [ $h . ' .shelfgrid-bento__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'hero_body_gap', [
			'label'      => 'Space Between Lines',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $h . ' .shelfgrid-bento__body' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'hero_title_heading', [ 'label' => 'Title', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_part_typography( 'hero_title_typo', $h . ' .shelfgrid-kc__title', [
			// Fluid by default: 20px … 28px with the window (type "custom" in the unit list to edit it).
			'font_size'      => [ 'size_units' => [ 'px', 'em', 'rem', 'custom' ], 'default' => [ 'size' => 'clamp(20px, 2vw, 28px)', 'unit' => 'custom' ] ],
			'font_weight'    => [ 'default' => '700' ],
			'line_height'    => [ 'default' => [ 'size' => 1.15, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.02, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'hero_price_size', [
			'label'      => 'Price Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 40 ] ],
			'default'    => self::px( 22 ),
			'selectors'  => [ $h . ' .shelfgrid-kc__price' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'hero_icon_size', [
			'label'      => 'Button Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 64 ] ],
			'default'    => self::px( 44 ),
			'selectors'  => [ $h . ' .shelfgrid-bento__actions .shelfgrid-kc__icon' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Image ----------------------------------------------------------- */
		$media = $c . ' .shelfgrid-kc__media';
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'vh' ],
			'range'       => [ 'px' => [ 'min' => 80, 'max' => 600 ], 'vh' => [ 'min' => 10, 'max' => 80 ] ],
			'description' => 'Empty keeps the square panel (the hero tile fills its height).',
			'selectors'   => [ $media => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( 'contain' );
		$this->add_control( 'image_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#f4f4f8',
			'selectors' => [ $media => 'background-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'image_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $media => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'image_inset', [
			'label'       => 'Image Padding',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%', 'px' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'     => [ 'size' => 10, 'unit' => '%' ],
			'description' => 'Space round the product on its panel.',
			'selectors'   => [ $media . ' img' => 'padding: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_zoom', [
			'label'     => 'Hover Zoom',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 1, 'max' => 1.3, 'step' => 0.01 ] ],
			'default'   => [ 'size' => 1.04, 'unit' => 'px' ],
			'selectors' => [ $c . ':hover .shelfgrid-kc__media img' => 'transform: scale({{SIZE}});' ],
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
		$this->add_part_typography( 'badge_typo', $badge, [ 'font_size' => [ 'default' => self::px( 11 ) ], 'font_weight' => [ 'default' => '700' ] ] );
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
			'default'   => '#111111',
			'selectors' => [ $c . ' .shelfgrid-kc__badge--new' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 4, 10, 4, 10 ),
			'separator'  => 'before',
			'selectors'  => [ $badge => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'badge_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'    => self::px( 999 ),
			'selectors'  => [ $badge => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Category -------------------------------------------------------- */
		$this->start_controls_section( 'section_category_style', [ 'label' => 'Category', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_category' => 'yes' ] ] );
		$this->add_part_typography( 'cat_typo', $c . ' .shelfgrid-kc__cat', [ 'font_size' => [ 'default' => self::px( 12 ) ] ] );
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
		$this->add_part_typography( 'title_typo', $c . ' .shelfgrid-kc__title', [ 'font_size' => [ 'default' => self::px( 15 ) ], 'font_weight' => [ 'default' => '600' ], 'line_height' => [ 'default' => [ 'size' => 1.35, 'unit' => 'em' ] ] ] );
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

		/* Short description (hero tile) ------------------------------------ */
		$this->start_controls_section( 'section_excerpt_style', [ 'label' => 'Short Description', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_excerpt' => 'yes', 'featured' => 'yes' ] ] );
		$this->add_part_typography( 'excerpt_typo', $c . ' .shelfgrid-kc__excerpt', [ 'font_size' => [ 'default' => self::px( 14 ) ], 'line_height' => [ 'default' => [ 'size' => 1.6, 'unit' => 'em' ] ] ] );
		$this->add_control( 'excerpt_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $c . ' .shelfgrid-kc__excerpt' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$price = $c . ' .shelfgrid-kc__price';
		$this->add_part_typography( 'price_typo', $price, [ 'font_size' => [ 'default' => self::px( 16 ) ], 'font_weight' => [ 'default' => '700' ] ] );
		$this->add_control( 'price_color', [
			'label'     => 'Price',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $price => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_sale_color', [
			'label'     => 'Sale Price',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $price . ' ins' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_color', [
			'label'     => 'Old Price',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $price . ' del' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Round buttons (wishlist / quick view / add to cart icon) ---------- */
		$row = $c . ' .shelfgrid-bento__actions';
		$this->start_controls_section( 'section_icons_style', [
			'label'      => 'Round Buttons',
			'tab'        => Controls::TAB_STYLE,
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'show_wishlist', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_quickview', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_cart', 'operator' => '===', 'value' => 'yes' ],
				],
			],
		] );
		$icon = $row . ' .shelfgrid-kc__icon';
		$cart = $row . ' .shelfgrid-kc__cart--icon';
		$this->add_control( 'actions_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $row => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'icon_size', [
			'label'       => 'Size',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 24, 'max' => 56 ] ],
			'default'     => self::px( 36 ),
			'description' => 'The hero tile has its own size (Hero Tile).',
			'selectors'   => [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_glyph_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 28 ] ],
			'default'    => self::px( 16 ),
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
			'default'   => self::BTN,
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
			'default'   => self::BTN,
			'selectors' => [ $icon . ':hover, ' . $icon . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'icon_wish_active', [
			'label'     => 'Wishlisted Heart',
			'type'      => Controls::COLOR,
			'default'   => '#e5484d',
			'separator' => 'before',
			'condition' => [ 'show_wishlist' => 'yes' ],
			'selectors' => [ $row . ' .shelfgrid-kc__wish.is-active, ' . $row . ' .shelfgrid-kc__wish.is-active:hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_icon_heading', [ 'label' => 'Add to Cart (solid)', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_cart' => 'yes' ] ] );
		$this->start_controls_tabs( 'cart_icon_tabs', [ 'condition' => [ 'show_cart' => 'yes' ] ] );
		$this->start_controls_tab( 'cart_icon_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'cart_icon_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $cart . ', ' . $cart . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_icon_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $cart . ', ' . $cart . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_icon_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'cart_icon_color_hover', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $cart . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_icon_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $cart . ':hover' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Add to Cart pill (hero tile) ------------------------------------- */
		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Add to Cart Button', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes', 'featured' => 'yes' ] ] );
		$btn = $row . ' .shelfgrid-kc__cart--pill';
		$this->add_part_typography( 'cart_typo', $btn, [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '600' ], 'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ] ] );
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
			'default'   => self::INK,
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
			'default'   => self::ACCENT,
			'selectors' => [ $btn . ':hover' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_group_control( Group_Controls::BORDER, [ 'name' => 'cart_border', 'label' => 'Border', 'selector' => $btn, 'separator' => 'before' ] );
		$this->add_control( 'cart_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'    => self::px( 999 ),
			'selectors'  => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 64 ] ],
			'default'    => self::px( 44 ),
			'selectors'  => [ $btn => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 0, 20, 0, 20 ),
			'selectors'  => [ $btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_gap', [
			'label'      => 'Icon Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $btn => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 24 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $btn . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** Grid only: the bento grid instead of the shared grid / carousel. */
	protected function kit_layout_html( array $cards, array $s ) {
		return '<div class="shelfgrid-bento__grid shelfgrid-d-grid' . ( 'yes' === $s['featured'] ? ' has-featured' : '' ) . '">' . implode( '', $cards ) . '</div>';
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$hero = 0 === $index && 'yes' === $s['featured'];
		$cat  = $this->kit_category_html( $product, $s );
		$rat  = $this->kit_rating_html( $product, $s );

		$actions = $hero
			? $this->kit_cart_html( $product, $s, 'pill' ) . $this->kit_quickview_html( $product, $s ) . $this->kit_wishlist_html( $product, $s )
			: $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s ) . $this->kit_cart_html( $product, $s, 'icon' );

		return $this->kit_card_open( $product, 'shelfgrid-bento' . ( $hero ? ' is-featured' : '' ) )
			. '<div class="shelfgrid-bento__media">' . $this->kit_media_html( $product, $s ) . $this->kit_badges_html( $product, $s ) . '</div>'
			. '<div class="shelfgrid-bento__body shelfgrid-d-flex">'
				. ( $cat || $rat ? '<div class="shelfgrid-bento__meta shelfgrid-d-flex">' . $cat . $rat . '</div>' : '' )
				. $this->kit_title_html( $product, $hero ? 'h3' : 'h4' )
				. ( $hero ? $this->kit_excerpt_html( $product, $s ) : '' )
				. '<div class="shelfgrid-bento__foot shelfgrid-d-flex">' . $this->kit_price_html( $product ) . ( $actions ? '<div class="shelfgrid-bento__actions shelfgrid-d-flex">' . $actions . '</div>' : '' ) . '</div>'
			. '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Bento_Block() );
	}
);
