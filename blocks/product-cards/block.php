<?php
/**
 * Product Cards block, modelled on WoodMart Accessories' "New Arrivals" grid
 * (https://woodmart.xtemos.com/accessories/, .products.wd-products.grid-columns-5, cards
 * .wd-hover-quick): cards in 5 / 3 / 2 columns: a rounded image that switches between gallery
 * images on hover, a hover button box, and an "Add to cart" bar that slides up over the bottom of
 * the image; centred title, category and price below. Grid or Splide carousel (Carousel_Layout
 * trait); category filter and pagination from the card kit (render_kit_collection()). No heading
 * section: put a Heading block above it.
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

class Product_Cards_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Gallery;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-product-cards';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-pcard';

	/** Accent (price, add to cart bar, hovers) of the default look. */
	const ACCENT = '#2e6bc6';

	public function register_assets() {
		// card-kit.css (after carousel.css) styles the category filter and the pagination.
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-cards/product-cards.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-cards';
	}

	public function get_title() {
		return 'Product Cards (ShelfGrid)';
	}

	public function get_icon() {
		return 'grid-view';
	}

	public function get_keywords() {
		return [ 'product', 'products', 'new arrivals', 'cards', 'grid', 'carousel', 'add to cart', 'woocommerce', 'shelfgrid' ];
	}

	/* ---------------------------------------------------------------------
	 * Controls.
	 * ------------------------------------------------------------------ */

	protected function register_controls() {
		// No Heading section: put a Heading block above it.
		// Products popover (the query + the category filter switch), then Image Size below it.
		$this->register_query_controls(
			10,
			'latest',
			function () {
				$this->add_query_filter_controls();
			},
			function () {
				$this->add_control( 'image_size', [
					'label'   => 'Image Size',
					'type'    => Controls::SELECT,
					'inline'  => true,
					'default' => 'woocommerce_thumbnail',
					'options' => [ 'woocommerce_thumbnail' => 'Shop thumbnail', 'woocommerce_single' => 'Shop single', 'medium' => 'Medium', 'large' => 'Large' ],
				] );
			}
		);
		$this->register_card_controls();
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, alignment, accent, fonts, card box).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 5, 3, 2 ], [ 30, 10 ] );
		$this->add_general_style_controls();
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
				'arrow_offset' => [ 'default' => self::px( -45 ), 'tablet_default' => self::px( 4 ) ],
			]
		);
	}

	private function register_card_controls() {
		$this->start_controls_section( 'section_card', [ 'label' => 'Card' ] );
		$this->add_control( 'gallery', [
			'label'       => 'Image Gallery on Hover',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Moving across the image shows the product gallery images.',
		] );
		$this->add_control( 'gallery_max', [
			'label'     => 'Max Images',
			'type'      => Controls::NUMBER,
			'inline'    => true,
			'default'   => 3,
			'min'       => 2,
			'max'       => 8,
			'condition' => [ 'gallery' => 'yes' ],
		] );
		$this->add_control( 'show_actions', [
			'label'     => 'Hover Buttons (view, wishlist)',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );
		$this->add_control( 'show_cart', [
			'label'       => 'Add to Cart Bar',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Slides up over the image on hover; always shown on touch screens.',
		] );
		$this->add_control( 'cart_icon_swap', [
			'label'     => 'Icon on Hover',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'show_cart' => 'yes' ],
		] );
		$this->add_control( 'show_category', [
			'label'     => 'Category',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );
		$this->add_control( 'show_rating', [
			'label'   => 'Rating',
			'type'    => Controls::SWITCHER,
			'default' => '',
		] );
		$this->add_control( 'show_price', [
			'label'   => 'Price',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'show_labels', [
			'label'       => 'Labels on the Image',
			'type'        => Controls::SWITCHER,
			'default'     => '',
			'separator'   => 'before',
			'description' => 'Sale percentage, plus Hot on featured products.',
		] );
		$this->add_control( 'hot_text', [
			'label'     => 'Hot Label Text',
			'type'      => Controls::TEXT,
			'default'   => 'Hot',
			'condition' => [ 'show_labels' => 'yes' ],
		] );
		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, colour and spacing of the WoodMart look is a control
	 * default here; product-cards.css keeps behaviour and structure only. Selectors start with
	 * {{WRAPPER}} .shelfgrid-pcard.
	 * ------------------------------------------------------------------ */

	/** @return string[] Selectors the Accent colour fills, keyed by role (the part controls use the same strings). */
	private static function accent_selectors() {
		$c = self::C;
		return [
			'price'        => $c . ' .shelfgrid-pcard__price.price, ' . $c . ' .shelfgrid-pcard__price.price ins',
			'cart'         => $c . ' .shelfgrid-pcard__btn',
			'title_hover'  => $c . ' .shelfgrid-pcard__title a:hover',
			'action_hover' => $c . ' .shelfgrid-pcard__action:hover',
		];
	}

	/** Alignment, accent, fonts and the card box, inside General after Gap. */
	protected function add_general_style_controls() {
		$c = self::C;
		$a = self::accent_selectors();
		$this->add_responsive_control( 'text_align', [
			'label'                => 'Text Alignment',
			'type'                 => Controls::CHOOSE,
			'inline'               => true,
			'default'              => 'center',
			'separator'            => 'before',
			'options'              => [
				'left'   => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'  => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors_dictionary' => [ 'left' => 'start', 'center' => 'center', 'right' => 'end' ],
			'selectors'            => [
				$c . ' .shelfgrid-pcard__body'   => 'text-align: {{VALUE}};',
				$c . ' .shelfgrid-pcard__rating' => 'align-self: {{VALUE}};',
			],
		] );
		// Part colours below start empty where the accent fills them; setting one overrides it.
		$this->add_control( 'accent', [
			'label'       => 'Accent Color',
			'type'        => Controls::COLOR,
			'default'     => self::ACCENT,
			'description' => 'Price, add to cart bar, title and button hovers (each can be overridden in its section).',
			'selectors'   => [
				$a['price']        => 'color: {{VALUE}};',
				$a['cart']         => 'background-color: {{VALUE}};',
				$a['title_hover']  => 'color: {{VALUE}};',
				$a['action_hover'] => 'color: {{VALUE}};',
			],
		] );
		$this->add_control( 'font_heading', [
			'label'     => 'Title Font',
			'type'      => Controls::FONT,
			'default'   => 'Hanken Grotesk',
			'selectors' => [ $c . ' .shelfgrid-pcard__title' => 'font-family: {{VALUE}};' ],
		] );
		$this->add_control( 'font_body', [
			'label'       => 'Text Font',
			'type'        => Controls::FONT,
			'default'     => 'Jost',
			'description' => 'Category, price, labels and the add to cart bar (each Typography can override it).',
			'selectors'   => [
				$c . ' .shelfgrid-pcard__cats'  => 'font-family: {{VALUE}};',
				$c . ' .shelfgrid-pcard__price' => 'font-family: {{VALUE}};',
				$c . ' .shelfgrid-pcard__label' => 'font-family: {{VALUE}};',
				$a['cart']                      => 'font-family: {{VALUE}};',
			],
		] );

		$this->add_control( 'card_box_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'card_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $c => 'background-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'card_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'selectors'  => [ $c => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'card_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors'  => [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'     => 'card_hover_shadow',
			'label'    => 'Hover Shadow',
			'selector' => $c . ':hover',
		] );
		$this->add_responsive_control( 'card_gap', [
			'label'      => 'Space Between Parts',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ $c . ', ' . $c . ' .shelfgrid-pcard__body' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
	}

	protected function register_part_style_controls() {
		$c = self::C;
		$a = self::accent_selectors();

		/* Image (+ gallery bars) ------------------------------------------ */
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'image_ratio', [
			'label'     => 'Aspect Ratio',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => '7/8',
			'options'   => [ '7/8' => '7:8', '1/1' => '1:1', '3/4' => '3:4', '4/3' => '4:3', 'auto' => 'Original' ],
			'selectors' => [ $c . ' .shelfgrid-pcard__media' => 'aspect-ratio: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'vh' ],
			'range'       => [ 'px' => [ 'min' => 80, 'max' => 600 ], 'vh' => [ 'min' => 10, 'max' => 80 ] ],
			'description' => 'Empty keeps the aspect ratio.',
			'selectors'   => [ $c . ' .shelfgrid-pcard__media' => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_fit', [
			'label'     => 'Object Fit',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'cover',
			'options'   => [ 'cover' => 'Cover', 'contain' => 'Contain' ],
			'selectors' => [ $c . ' .shelfgrid-pcard__media img' => 'object-fit: {{VALUE}};' ],
		] );
		$this->add_control( 'image_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $c . ' .shelfgrid-pcard__thumb' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $c . ' .shelfgrid-pcard__thumb' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'bars_heading', [ 'label' => 'Gallery Bars', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'gallery' => 'yes' ] ] );
		$this->add_control( 'bars_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#242424',
			'condition' => [ 'gallery' => 'yes' ],
			'selectors' => [ $c . ' .shelfgrid-pcard__bars span' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'bars_height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 10 ] ],
			'default'    => self::px( 4 ),
			'condition'  => [ 'gallery' => 'yes' ],
			'selectors'  => [ $c . ' .shelfgrid-pcard__bars span' => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'bars_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 12 ] ],
			'default'    => self::px( 4 ),
			'condition'  => [ 'gallery' => 'yes' ],
			'selectors'  => [ $c . ' .shelfgrid-pcard__bars' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Labels (sale %, Hot) -------------------------------------------- */
		$label = $c . ' .shelfgrid-pcard__label';
		$this->start_controls_section( 'section_label_style', [ 'label' => 'Labels', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_labels' => 'yes' ] ] );
		$this->add_control( 'label_shape', [
			'label'                => 'Shape',
			'type'                 => Controls::SELECT,
			'inline'               => true,
			'default'              => 'round',
			'options'              => [ 'round' => 'Circle', 'pill' => 'Pill' ],
			'condition'            => [ 'show_labels' => 'yes' ],
			'selectors_dictionary' => [
				'round' => 'display: flex; align-items: center; justify-content: center; padding: 0 3px; border-radius: 50%; text-align: center',
				'pill'  => 'padding: 3px 9px; border-radius: 999px',
			],
			'selectors'            => [ $label => '{{VALUE}};' ],
		] );
		$this->add_responsive_control( 'label_size', [
			'label'          => 'Circle Size',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 32, 'max' => 80 ] ],
			'default'        => self::px( 50 ),
			'mobile_default' => self::px( 40 ),
			'condition'      => [ 'show_labels' => 'yes', 'label_shape' => 'round' ],
			'selectors'      => [ $label => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'labels_offset', [
			'label'      => 'Corner Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $c . ' .shelfgrid-pcard__labels' => 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'labels_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $c . ' .shelfgrid-pcard__labels' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'label_typography', $label, [
			'font_size'      => [ 'default' => self::px( 13 ), 'mobile_default' => self::px( 11 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'line_height'    => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->add_control( 'label_sale_bg', [
			'label'     => 'Sale Background',
			'type'      => Controls::COLOR,
			'default'   => '#83b735',
			'selectors' => [ $label => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'label_hot_bg', [
			'label'     => 'Hot Background',
			'type'      => Controls::COLOR,
			'default'   => '#e22d2d',
			'selectors' => [ $label . '.is-hot' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'label_ink', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#fff',
			'selectors' => [ $label => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Hover buttons (view, wishlist) ---------------------------------- */
		$box    = $c . ' .shelfgrid-pcard__actions';
		$action = $c . ' .shelfgrid-pcard__action';
		$this->start_controls_section( 'section_actions_style', [ 'label' => 'Hover Buttons', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_actions' => 'yes' ] ] );
		$this->add_control( 'actions_offset', [
			'label'      => 'Corner Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $box => 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'actions_width', [
			'label'      => 'Box Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 30, 'max' => 80 ] ],
			'default'    => self::px( 50 ),
			'selectors'  => [ $box => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'action_height', [
			'label'      => 'Button Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 70 ] ],
			'default'    => self::px( 45 ),
			'selectors'  => [ $action => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'action_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 36 ] ],
			'default'    => self::px( 20 ),
			'selectors'  => [ $action . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'actions_bg', [
			'label'     => 'Box Background',
			'type'      => Controls::COLOR,
			'default'   => '#fff',
			'selectors' => [ $box => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'actions_radius', [
			'label'      => 'Box Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 7 ),
			'selectors'  => [ $box => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'actions_shadow', [
			'label'     => 'Box Shadow',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0, 0, 0, .1)',
			'selectors' => [ $box => 'box-shadow: 1px 1px 1px {{VALUE}};' ],
		] );
		$this->start_controls_tabs( 'actions_color_tabs' );
		$this->start_controls_tab( 'actions_tab_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'actions_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#333',
			'selectors' => [ $action => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'actions_tab_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'actions_hover_color', [
			'label'       => 'Icon',
			'type'        => Controls::COLOR,
			'description' => 'Empty uses the Accent Color.',
			'selectors'   => [ $a['action_hover'] => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Add to cart bar ------------------------------------------------- */
		$b = $a['cart'];
		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Add to Cart Bar', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes' ] ] );
		$this->add_part_typography( 'cart_typography', $b, [
			'font_size'      => [ 'default' => self::px( 13 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'line_height'    => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->start_controls_tabs( 'cart_tabs' );
		$this->start_controls_tab( 'cart_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'cart_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'     => '#fff',
			'description' => 'Also the hover text and icon colour unless Hover > Text is set (outranks WooCommerce\'s grey a.button:hover on shop pages).',
			'selectors'   => [ $b . ', ' . $b . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_bg', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'description' => 'Empty uses the Accent Color.',
			'selectors'   => [ $b => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'cart_hover_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'selectors' => [ $b . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_hover_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $b . ':hover' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_hover_shade', [
			'label'       => 'Shade',
			'type'        => Controls::COLOR,
			'default'     => 'rgba(0, 0, 0, .1)',
			'description' => 'Darkens the bar on hover.',
			'selectors'   => [ $b . ':hover' => 'box-shadow: inset 0 0 200px {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'cart_height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 28, 'max' => 70 ] ],
			'default'    => self::px( 38 ),
			'separator'  => 'before',
			'selectors'  => [
				$b                                                       => 'height: {{SIZE}}{{UNIT}};',
				// The gallery bars sit just above the bar.
				$c . ' .shelfgrid-pcard__thumb.has-cart .shelfgrid-pcard__bars' => 'bottom: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_control( 'cart_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 0, 12, 0, 12 ),
			'selectors'  => [ $b => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 0 ),
			'selectors'  => [ $b => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 36 ] ],
			'default'    => self::px( 20 ),
			'condition'  => [ 'cart_icon_swap' => 'yes' ],
			'selectors'  => [ $c . ' .shelfgrid-pcard__btn-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$title = $c . ' .shelfgrid-pcard__title';
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'title_typography', $title, [
			'font_size'   => [ 'default' => self::px( 14 ) ],
			'font_weight' => [ 'default' => '600' ],
			'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
		] );
		$this->add_responsive_control( 'title_lines', [
			'label'       => 'Line Clamp',
			'type'        => Controls::NUMBER,
			'inline'      => true,
			'default'     => 1,
			'min'         => 1,
			'max'         => 4,
			'description' => 'Longer titles are cut after this many lines with "…".',
			'selectors'   => [ $title . ' a' => '-webkit-line-clamp: {{VALUE}}; line-clamp: {{VALUE}};' ],
		] );
		$this->start_controls_tabs( 'title_color_tabs' );
		$this->start_controls_tab( 'title_tab_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'title_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#333',
			'selectors' => [ $title . ' a' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'title_tab_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'title_hover_color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty uses the Accent Color.',
			'selectors'   => [ $a['title_hover'] => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'title_margin', [
			'label'       => 'Margin',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'default'     => self::dims( -3, 0, -3, 0 ),
			'separator'   => 'before',
			'description' => 'Negative top / bottom trims the line-height gap.',
			'selectors'   => [ $title => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Category -------------------------------------------------------- */
		$cats = $c . ' .shelfgrid-pcard__cats';
		$this->start_controls_section( 'section_cat_style', [ 'label' => 'Category', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_category' => 'yes' ] ] );
		$this->add_part_typography( 'cat_typography', $cats, [
			'font_size'   => [ 'default' => self::px( 13 ) ],
			'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
		] );
		$this->start_controls_tabs( 'cat_color_tabs' );
		$this->start_controls_tab( 'cat_tab_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'cat_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#a5a5a5',
			'selectors' => [ $cats . ', ' . $cats . ' a' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cat_tab_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'cat_hover_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#333',
			'selectors' => [ $cats . ' a:hover' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'cat_margin', [
			'label'       => 'Margin',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'default'     => self::dims( -3, 0, -3, 0 ),
			'separator'   => 'before',
			'selectors'   => [ $cats => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Rating ---------------------------------------------------------- */
		$this->start_controls_section( 'section_rating_style', [ 'label' => 'Rating', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_rating' => 'yes' ] ] );
		$this->add_control( 'star_size', [
			'label'      => 'Star Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 30 ] ],
			'default'    => self::px( 14 ),
			'selectors'  => [ $c . ' .shelfgrid-pcard__rating svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'star_gap', [
			'label'      => 'Star Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 10 ] ],
			'default'    => self::px( 2 ),
			'selectors'  => [ $c . ' .shelfgrid-pcard__stars-off, ' . $c . ' .shelfgrid-pcard__stars-on' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'star_color', [
			'label'     => 'Star Color',
			'type'      => Controls::COLOR,
			'default'   => '#eabe12',
			'selectors' => [ $c . ' .shelfgrid-pcard__stars-on svg' => 'fill: {{VALUE}};' ],
		] );
		$this->add_control( 'star_empty_color', [
			'label'     => 'Empty Star Color',
			'type'      => Controls::COLOR,
			'default'   => '#ccc',
			'selectors' => [ $c . ' .shelfgrid-pcard__stars-off svg' => 'fill: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$price = $c . ' .shelfgrid-pcard__price.price'; // .price: beats WooCommerce's single-product span.price size
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_price' => 'yes' ] ] );
		$this->add_part_typography( 'price_typography', $price, [
			'font_size'   => [ 'default' => self::px( 14 ) ],
			'font_weight' => [ 'default' => '600' ],
			'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'price_color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty uses the Accent Color.',
			'selectors'   => [ $a['price'] => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_color', [
			'label'     => 'Old Price Color',
			'type'      => Controls::COLOR,
			'default'   => '#bbb',
			'selectors' => [ $price . ' del' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_weight', [
			'label'     => 'Old Price Weight',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => '400',
			'options'   => [ '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700' ],
			'selectors' => [ $price . ' del' => 'font-weight: {{VALUE}};' ],
		] );
		$this->add_control( 'price_margin', [
			'label'       => 'Margin',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'default'     => self::dims( -3, 0, -3, 0 ),
			'separator'   => 'before',
			'selectors'   => [ $price => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Card (view.php).
	 * ------------------------------------------------------------------ */

	const ICON_STAR  = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 .587l3.668 7.568L24 9.75l-6 6.1 1.415 8.333L12 18.9l-7.415 5.283L6 15.85l-6-6.1 8.332-1.595L12 .587z"/></svg>';
	const ICON_EYE   = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>';
	const ICON_CART  = '<svg class="shelfgrid-pcard__icon-cart" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2.5 3h2.6l2.4 11.6a1.6 1.6 0 0 0 1.6 1.3h8.9a1.6 1.6 0 0 0 1.6-1.2L21.5 7H6"/></svg>';
	const ICON_CHECK = '<svg class="shelfgrid-pcard__icon-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg>';

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$link   = esc_url( $product->get_permalink() );
		$images = 'yes' === $s['gallery'] ? $this->hover_gallery_images( $product, $s['image_size'], $s['gallery_max'] ) : [];
		$cart   = $this->cart_html( $product, $s );

		$thumb = '<a class="shelfgrid-pcard__media" href="' . $link . '" tabindex="-1" aria-hidden="true" data-shelfgrid-gallery-link>' . $product->get_image( $s['image_size'], [ 'data-shelfgrid-gallery-img' => '' ] ) . '</a>';
		if ( $images ) {
			$thumb .= '<div class="shelfgrid-pcard__bars shelfgrid-d-flex" aria-hidden="true">' . str_repeat( '<span data-shelfgrid-gallery-bar></span>', count( $images ) ) . '</div>';
		}
		$thumb .= $this->labels_html( $product, $s ) . $this->actions_html( $product, $s ) . $cart;

		$body = '<h3 class="shelfgrid-pcard__title"><a href="' . $link . '">' . esc_html( $product->get_name() ) . '</a></h3>';
		if ( 'yes' === $s['show_category'] ) {
			$terms = get_the_terms( $product->get_id(), 'product_cat' );
			if ( $terms && ! is_wp_error( $terms ) ) {
				// The deepest category, as WoodMart shows it.
				usort( $terms, static fn( $a, $b ) => count( get_ancestors( $b->term_id, 'product_cat' ) ) <=> count( get_ancestors( $a->term_id, 'product_cat' ) ) );
				$body .= '<div class="shelfgrid-pcard__cats"><a href="' . esc_url( get_term_link( $terms[0] ) ) . '" rel="tag">' . esc_html( $terms[0]->name ) . '</a></div>';
			}
		}
		if ( 'yes' === $s['show_rating'] ) {
			$average = (float) $product->get_average_rating();
			$row     = str_repeat( self::ICON_STAR, 5 );
			/* translators: %s: average rating. */
			$label = sprintf( __( 'Rated %s out of 5', 'shelfgrid' ), number_format( $average, 2 ) );
			$body .= '<div class="shelfgrid-pcard__rating shelfgrid-d-inline-flex" role="img" aria-label="' . esc_attr( $label ) . '"><span class="shelfgrid-pcard__stars-off shelfgrid-d-inline-flex">' . $row . '</span><span class="shelfgrid-pcard__stars-on shelfgrid-d-inline-flex" style="width:' . esc_attr( round( $average / 5 * 100, 1 ) ) . '%">' . $row . '</span></div>';
		}
		if ( 'yes' === $s['show_price'] ) {
			$price = $product->get_price_html();
			$body .= $price ? '<span class="shelfgrid-pcard__price price">' . $price . '</span>' : '';
		}

		return sprintf(
			'<div class="%1$s" data-shelfgrid-gallery-scope><div class="shelfgrid-pcard__thumb%2$s"%3$s>%4$s</div><div class="shelfgrid-pcard__body shelfgrid-d-flex">%5$s</div></div>',
			esc_attr( implode( ' ', array_filter( [ 'shelfgrid-pcard', $product->is_on_sale() ? 'is-on-sale' : '', $product->is_in_stock() ? '' : 'is-out-of-stock' ] ) ) ),
			$cart ? ' has-cart' : '',
			self::hover_gallery_attr( $images ),
			$thumb,
			$body
		);
	}

	/** @return string Sale / Hot labels in the image corner (escaped). */
	private function labels_html( \WC_Product $product, array $s ) {
		if ( 'yes' !== ( $s['show_labels'] ?? '' ) ) {
			return '';
		}
		$out  = '';
		$sale = class_exists( \SHELFGRID\Product_Gallery\Product_Gallery::class )
			? \SHELFGRID\Product_Gallery\Product_Gallery::sale_label( $product )
			: ( $product->is_on_sale() ? __( 'Sale', 'shelfgrid' ) : '' );
		if ( '' !== $sale ) {
			$out .= '<span class="shelfgrid-pcard__label is-sale">' . esc_html( $sale ) . '</span>';
		}
		if ( $product->is_featured() && '' !== trim( (string) $s['hot_text'] ) ) {
			$out .= '<span class="shelfgrid-pcard__label is-hot">' . esc_html( $s['hot_text'] ) . '</span>';
		}
		return $out ? '<div class="shelfgrid-pcard__labels shelfgrid-d-flex" aria-hidden="true">' . $out . '</div>' : '';
	}

	/** @return string View / wishlist box (escaped). */
	private function actions_html( \WC_Product $product, array $s ) {
		if ( 'yes' !== $s['show_actions'] ) {
			return '';
		}
		$out = sprintf(
			'<a class="shelfgrid-pcard__action shelfgrid-d-flex" href="%s" aria-label="%s"%s>%s</a>',
			esc_url( $product->get_permalink() ),
			/* translators: %s: product name. */
			esc_attr( sprintf( __( 'Quick view: %s', 'shelfgrid' ), $product->get_name() ) ),
			\shelfgrid_qv_attrs( $product->get_id() ),
			self::ICON_EYE
		);
		if ( function_exists( 'YITH_WCWL' ) ) {
			$out .= '<div class="shelfgrid-pcard__action shelfgrid-d-flex shelfgrid-pcard__action--wishlist">' . do_shortcode( '[yith_wcwl_add_to_wishlist product_id="' . (int) $product->get_id() . '" label="" browse_wishlist_text="" already_in_wishslist_text="" product_added_text=""]' ) . '</div>';
		}
		$out = apply_filters( 'shelfgrid/product_cards/actions_html', $out, $product, $s );
		return $out ? '<div class="shelfgrid-pcard__actions shelfgrid-d-flex">' . $out . '</div>' : '';
	}

	/**
	 * WooCommerce's loop add-to-cart link (same classes and data, so wc-add-to-cart.js runs the
	 * AJAX add), drawn as the bar at the bottom of the image.
	 *
	 * @return string Escaped markup.
	 */
	private function cart_html( \WC_Product $product, array $s ) {
		if ( 'yes' !== $s['show_cart'] ) {
			return '';
		}
		$ajax    = $product->is_purchasable() && $product->is_in_stock();
		$classes = [
			'button',
			'shelfgrid-pcard__btn',
			'yes' === $s['cart_icon_swap'] ? 'has-icon-swap' : '',
			'product_type_' . $product->get_type(),
			$ajax ? 'add_to_cart_button' : '',
			$ajax && $product->supports( 'ajax_add_to_cart' ) ? 'ajax_add_to_cart' : '',
		];
		return sprintf(
			'<div class="shelfgrid-pcard__cart" data-shelfgrid-gallery-ignore><a href="%1$s" data-quantity="1" data-product_id="%2$d" data-product_sku="%3$s" class="%4$s" aria-label="%5$s" rel="nofollow" data-success_message="%6$s"><span class="shelfgrid-pcard__btn-text">%7$s</span><span class="shelfgrid-pcard__btn-icon shelfgrid-d-flex" aria-hidden="true">%8$s</span></a></div>',
			esc_url( $product->add_to_cart_url() ),
			(int) $product->get_id(),
			esc_attr( $product->get_sku() ),
			esc_attr( implode( ' ', array_filter( $classes ) ) ),
			esc_attr( wp_strip_all_tags( $product->add_to_cart_description() ) ),
			esc_attr( method_exists( $product, 'add_to_cart_success_message' ) ? $product->add_to_cart_success_message() : '' ), // Simple products only.
			esc_html( $product->add_to_cart_text() ),
			self::ICON_CART . self::ICON_CHECK
		);
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Cards_Block() );
	}
);
