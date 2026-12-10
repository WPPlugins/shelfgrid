<?php
/**
 * Product Studio block: a store tile in the style of big tech product pages. A pale grey rounded
 * tile, everything centred: a coloured "New" / sale line in place of badges, a large name, a short
 * tagline (the short description), then a big product shot, the colour dots and the price. Below:
 * a blue pill (add to cart) and a "Quick view ›" text link side by side. The heart sits quietly
 * in the corner. Grid or carousel. Built on the Product_Card_Kit trait.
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

class Product_Studio_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-product-studio';

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'Inter';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-studio';

	/** Text, accent (pill, link, sale), muted text and tile colour of the default look. */
	const INK    = '#1d1d1f';
	const ACCENT = '#0071e3';
	const MUTED  = '#6e6e73';
	const TILE   = '#f5f5f7';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-studio/product-studio.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-studio';
	}

	public function get_title() {
		return 'Product Studio (ShelfGrid)';
	}

	public function get_icon() {
		return 'desktop';
	}

	public function get_keywords() {
		return [ 'product', 'card', 'minimal', 'tile', 'clean', 'centered', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		// No Heading section: put a Heading / Button block next to it.
		// Products popover (the query + the category filter switch), then Image Size below it.
		$this->register_query_controls(
			6,
			'latest',
			function () {
				$this->add_query_filter_controls();
			},
			function () {
				$this->add_kit_image_controls( '1/1', 'contain', [ 'size' ] );
			}
		);

		$this->register_kit_card_controls( [ 'show_second_image', 'show_badges', 'show_swatches', 'show_excerpt', 'show_wishlist', 'show_quickview', 'show_cart' ] );
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, alignment, the tile).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'slider', [ 3, 2, 1 ], [ 20, 14 ] );
		$this->add_general_style_controls();
		$this->add_kit_image_controls( '1/1', 'contain', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per card part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		$this->register_kit_paging_style_controls();
		$this->register_slider_style_controls(
			function () {
				$this->add_arrow_top_control( 50 );
			}
		);

		$this->set_control_defaults(
			[
				'arrow_offset' => [ 'default' => self::px( -56 ), 'tablet_default' => self::px( 6 ) ],
			]
		);

		// Not offered on this block: the square ratio (Image > Height overrides it), the default
		// quick view template and two-line titles (Title > Line Clamp). Hidden rather than removed,
		// so their defaults still write the CSS.
		foreach ( [ 'image_ratio', 'quickview_template', 'title_lines' ] as $id ) {
			$this->controls[ $id ]['type'] = Controls::HIDDEN;
			unset( $this->controls[ $id ]['condition'] );
		}
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, colour and spacing of the store-tile look is a control
	 * default here; product-studio.css keeps behaviour and structure only. Selectors start with
	 * {{WRAPPER}} .shelfgrid-studio, so they outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** Alignment and the tile, inside General after Gap. */
	protected function add_general_style_controls() {
		$c = self::C;
		$this->add_responsive_control( 'card_align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'toggle'    => false,
			'default'   => 'center',
			'separator' => 'before',
			'options'   => [
				'start'  => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'end'    => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors' => [
				$c => 'align-items: {{VALUE}}; text-align: {{VALUE}};',
				$c . ' .shelfgrid-studio__head, ' . $c . ' .shelfgrid-studio__foot' => 'align-items: {{VALUE}};',
				$c . ' .shelfgrid-kc__badges, ' . $c . ' .shelfgrid-kc__price, ' . $c . ' .shelfgrid-studio__buttons' => 'justify-content: {{VALUE}};',
			],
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
		$this->end_controls_tab();
		$this->start_controls_tab( 'card_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'card_shadow_hover', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'soft',
			'options'              => [ 'soft' => 'Soft', 'medium' => 'Medium', 'none' => 'None' ],
			'selectors_dictionary' => [
				'soft'   => '0 6px 24px -8px rgba(0, 0, 0, .14)',
				'medium' => '0 14px 36px -12px rgba(0, 0, 0, .22)',
				'none'   => 'none',
			],
			'selectors'            => [ $c . ':hover' => 'box-shadow: {{VALUE}};' ],
		] );
		$this->add_control( 'card_scale_hover', [
			'label'     => 'Grow',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 1, 'max' => 1.1, 'step' => 0.002 ] ],
			'default'   => [ 'size' => 1.012, 'unit' => 'px' ],
			'selectors' => [ $c . ':hover' => 'transform: scale({{SIZE}});' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_responsive_control( 'card_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'        => self::dims( 36, 28, 32, 28 ),
			'separator'      => 'before',
			'selectors'  => [ $c => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_radius', [
			'label'          => 'Radius',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'        => self::px( 22 ),
			'mobile_default' => self::px( 18 ),
			'selectors'      => [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'head_gap', [
			'label'       => 'Space Between Lines',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'     => self::px( 6 ),
			'description' => 'Badges, name and tagline.',
			'selectors'   => [ $c . ' .shelfgrid-studio__head' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'foot_gap', [
			'label'       => 'Space Under the Photo',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'     => self::px( 10 ),
			'description' => 'Between the colour dots, price and buttons.',
			'selectors'   => [ $c . ' .shelfgrid-studio__foot' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Image ----------------------------------------------------------- */
		$media = $c . ' .shelfgrid-kc__media';
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'image_width', [
			'label'      => 'Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 30, 'max' => 100 ], 'px' => [ 'min' => 80, 'max' => 600 ] ],
			'default'    => [ 'size' => 82, 'unit' => '%' ],
			'selectors'  => [ $media => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'vh' ],
			'range'       => [ 'px' => [ 'min' => 80, 'max' => 600 ], 'vh' => [ 'min' => 10, 'max' => 80 ] ],
			'description' => 'Empty keeps the square shot.',
			'selectors'   => [ $media => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( 'contain' );
		$this->add_responsive_control( 'image_margin', [
			'label'       => 'Space Above / Below',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'default'     => self::dims( 18, 0, 14, 0 ),
			'description' => 'Left and right stay centred.',
			'selectors'   => [ $media => 'margin: {{TOP}}{{UNIT}} auto {{BOTTOM}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ $media => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'image_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'    => self::px( 0 ),
			'selectors'  => [ $media => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_blend', [
			'label'       => 'Blend',
			'type'        => Controls::SELECT,
			'inline'      => true,
			'default'     => 'multiply',
			'options'     => [ 'multiply' => 'Multiply', 'normal' => 'Normal' ],
			'description' => 'Multiply lets white photo backgrounds take the tile colour.',
			'selectors'   => [ $media . ' img' => 'mix-blend-mode: {{VALUE}};' ],
		] );
		$this->add_control( 'image_zoom', [
			'label'     => 'Hover Zoom',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 1, 'max' => 1.3, 'step' => 0.01 ] ],
			'default'   => [ 'size' => 1.04, 'unit' => 'px' ],
			'selectors' => [ $c . ':hover .shelfgrid-kc__media img' => 'transform: scale({{SIZE}});' ],
		] );
		$this->end_controls_section();

		/* Badges (one line of coloured text: "New · −20%") ----------------- */
		$this->start_controls_section( 'section_badges_style', [ 'label' => 'Badges', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_badges' => 'yes' ] ] );
		$badge = $c . ' .shelfgrid-kc__badge';
		$this->add_control( 'badges_min_height', [
			'label'       => 'Line Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'     => self::px( 18 ),
			'description' => 'Kept even without badges, so the names line up.',
			'selectors'   => [ $c . ' .shelfgrid-kc__badges' => 'min-height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'badge_typo', $badge, [
			'font_size'      => [ 'default' => self::px( 12 ) ],
			'font_weight'    => [ 'default' => '500' ],
			'letter_spacing' => [ 'default' => [ 'size' => 0, 'unit' => 'px' ] ],
			'text_transform' => [ 'default' => 'none' ],
		] );
		$this->add_control( 'badge_new_color', [
			'label'     => 'New / Featured',
			'type'      => Controls::COLOR,
			'default'   => '#bf4800',
			'selectors' => [ $c . ' .shelfgrid-kc__badge--new, ' . $c . ' .shelfgrid-kc__badge--hot' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_sale_color', [
			'label'     => 'Sale',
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
		$this->add_control( 'badge_dot_color', [
			'label'     => 'Separator "·"',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'separator' => 'before',
			'selectors' => [ $badge . ' + .shelfgrid-kc__badge::before' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_dot_space', [
			'label'      => 'Separator Space',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $badge . ' + .shelfgrid-kc__badge::before' => 'margin: 0 {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Wishlist heart (quiet, top right) -------------------------------- */
		$this->start_controls_section( 'section_wish_style', [ 'label' => 'Wishlist', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_wishlist' => 'yes' ] ] );
		$wish = $c . ' .shelfgrid-kc__wish';
		$this->add_control( 'wish_offset', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 14 ),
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
		$this->start_controls_tabs( 'wish_style_tabs' );
		$this->start_controls_tab( 'wish_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'wish_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $wish . ', ' . $wish . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'wish_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ $wish . ', ' . $wish . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'wish_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'wish_color_hover', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $wish . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'wish_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0, 0, 0, .05)',
			'selectors' => [ $wish . ':hover' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'wish_active', [
			'label'     => 'Wishlisted Heart',
			'type'      => Controls::COLOR,
			'default'   => '#e5484d',
			'separator' => 'before',
			'selectors' => [ $wish . '.is-active, ' . $wish . '.is-active:hover' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'title_typo', $c . ' .shelfgrid-kc__title', [
			'font_size'      => [ 'default' => self::px( 24 ), 'mobile_default' => self::px( 19 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'line_height'    => [ 'default' => [ 'size' => 1.15, 'unit' => 'em' ] ],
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
		$this->end_controls_section();

		/* Tagline (short description) ------------------------------------- */
		$this->start_controls_section( 'section_excerpt_style', [ 'label' => 'Tagline', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_excerpt' => 'yes' ] ] );
		$this->add_part_typography( 'excerpt_typo', $c . ' .shelfgrid-kc__excerpt', [ 'font_size' => [ 'default' => self::px( 15 ), 'mobile_default' => self::px( 13 ) ], 'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ] ] );
		$this->add_control( 'excerpt_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $c . ' .shelfgrid-kc__excerpt' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'excerpt_width', [
			'label'      => 'Max Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'ch', '%', 'px' ],
			'range'      => [ 'ch' => [ 'min' => 10, 'max' => 80 ], '%' => [ 'min' => 20, 'max' => 100 ], 'px' => [ 'min' => 80, 'max' => 600 ] ],
			'default'    => [ 'size' => 32, 'unit' => 'ch' ],
			'selectors'  => [ $c . ' .shelfgrid-kc__excerpt' => 'max-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$price = $c . ' .shelfgrid-kc__price';
		$this->add_part_typography( 'price_typo', $price, [ 'font_size' => [ 'default' => self::px( 15 ) ], 'font_weight' => [ 'default' => '400' ] ] );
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

		/* Colour swatches ------------------------------------------------- */
		$this->start_controls_section( 'section_swatches_style', [ 'label' => 'Colour Swatches', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_swatches' => 'yes' ] ] );
		$this->add_control( 'swatch_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 24 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__swatch' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'swatch_ring', [
			'label'       => 'Ring',
			'type'        => Controls::COLOR,
			'default'     => self::TILE,
			'description' => 'The gap round each dot; match the tile.',
			'selectors'   => [ $c . ' .shelfgrid-kc__swatch' => 'box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .15), 0 0 0 2px {{VALUE}};' ],
		] );
		$this->add_part_typography( 'swatch_more_typo', $c . ' .shelfgrid-kc__swatch-more', [ 'font_size' => [ 'default' => self::px( 12 ) ] ] );
		$this->add_control( 'swatch_more_color', [
			'label'     => '"+N" Text',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $c . ' .shelfgrid-kc__swatch-more' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Buttons row: Add to Cart pill ------------------------------------ */
		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Add to Cart', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes' ] ] );
		$btn = $c . ' .shelfgrid-kc__cart--pill';
		$this->add_control( 'buttons_gap', [
			'label'       => 'Gap to Quick View',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'     => self::px( 22 ),
			'description' => '8px between the lines when they wrap.',
			'selectors'   => [ $c . ' .shelfgrid-studio__buttons' => 'gap: 8px {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'buttons_space', [
			'label'      => 'Space Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $c . ' .shelfgrid-studio__buttons' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'cart_typo', $btn, [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '400' ], 'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ] ] );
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
			'default'   => 'color-mix(in srgb, ' . self::ACCENT . ' 85%, #000)',
			'selectors' => [ $btn . ':hover' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_added', [ 'label' => 'Added' ] );
		$this->add_control( 'cart_added_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#1d8a46',
			'selectors' => [ $btn . '.added' => 'background: {{VALUE}};' ],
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
			'default'    => self::px( 36 ),
			'selectors'  => [ $btn => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 0, 18, 0, 18 ),
			'selectors'  => [ $btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_gap', [
			'label'       => 'Icon Gap',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'     => self::px( 6 ),
			'description' => 'The bag icon is hidden; the tick shows once added.',
			'selectors'   => [ $btn => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 24 ] ],
			'default'    => self::px( 15 ),
			'selectors'  => [ $btn . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Quick view ("Quick view ›" text link) ----------------------------- */
		$this->start_controls_section( 'section_qv_style', [ 'label' => 'Quick View', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_quickview' => 'yes' ] ] );
		$qv = $c . ' .shelfgrid-kc__qv';
		$this->add_part_typography( 'qv_typo', $qv, [ 'font_size' => [ 'default' => self::px( 15 ) ] ] );
		$this->start_controls_tabs( 'qv_style_tabs' );
		$this->start_controls_tab( 'qv_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'qv_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $qv . ', ' . $qv . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'qv_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ $qv . ', ' . $qv . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'qv_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'qv_color_hover', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $qv . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'qv_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ $qv . ':hover' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'qv_underline', [
			'label'     => 'Underline',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'selectors' => [ $qv . ':hover' => 'text-decoration: underline; text-underline-offset: 3px;' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'qv_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 4, 0, 4, 0 ),
			'separator'  => 'before',
			'selectors'  => [ $qv => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$s['excerpt_words'] = min( (int) $s['excerpt_words'], 12 ); // A tagline, not a paragraph.
		$buttons            = $this->kit_cart_html( $product, $s, 'pill' ) . $this->kit_quickview_html( $product, $s, true );

		return $this->kit_card_open( $product, 'shelfgrid-studio' )
			. $this->kit_wishlist_html( $product, $s )
			. '<div class="shelfgrid-studio__head shelfgrid-d-flex">'
				. $this->kit_badges_html( $product, $s )
				. $this->kit_title_html( $product )
				. $this->kit_excerpt_html( $product, $s )
			. '</div>'
			. $this->kit_media_html( $product, $s )
			. '<div class="shelfgrid-studio__foot shelfgrid-d-flex">'
				. $this->kit_swatches_html( $product, $s )
				. $this->kit_price_html( $product )
				. ( $buttons ? '<div class="shelfgrid-studio__buttons shelfgrid-d-flex">' . $buttons . '</div>' : '' )
			. '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Studio_Block() );
	}
);
