<?php
/**
 * Product Grid block, modelled on the Supgor theme's shop loop
 * (https://klbtheme.com/supgor/shop/, #primary): bordered cards with badges,
 * hover actions and an add-to-cart button on the image, then the product meta.
 * Category filter and pagination come from the card kit (render_kit_collection()).
 *
 * The meta under the image is a repeater: each row is one piece of product
 * data (rating, title, price, category, excerpt, SKU, stock), drawn in row
 * order, with its own content options and style controls ({{CURRENT_ITEM}}).
 * Each type's default look is a Style tab section (Rating, Title, Price …);
 * a row's own style fields override it (their selectors are one class stronger).
 * Repeater fields have no responsive variants, so tablet / mobile font sizes
 * are separate fields with their own @media selectors.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID_BC\Repeater;
use SHELFGRID\Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Grid_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-product-grid';

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'TikTok Sans';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-product__inner';

	/** One meta row ({{CURRENT_ITEM}}), a class stronger than the part sections' selectors. */
	const ITEM = '{{WRAPPER}} .shelfgrid-products .shelfgrid-product {{CURRENT_ITEM}}';

	/** Accent (hovers), text, muted text and card line of the default look. */
	const ACCENT = '#064c50';
	const TEXT   = '#212529';
	const MUTED  = '#6b7280';
	const LINE   = '#e5e7eb';

	public function register_assets() {
		// card-kit.css (after carousel.css) styles the category filter and the pagination.
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-grid/product-grid.css', [ 'shelfgrid', 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-grid';
	}

	public function get_title() {
		return 'Product Grid (ShelfGrid)';
	}

	public function get_icon() {
		return 'products';
	}

	public function get_keywords() {
		return [ 'product', 'products', 'shop', 'woocommerce', 'grid', 'loop', 'store', 'shelfgrid' ];
	}

	/* ---------------------------------------------------------------------
	 * Controls.
	 * ------------------------------------------------------------------ */

	protected function register_controls() {
		// Products popover (the query + the category filter switch), then Image Size below it.
		$this->register_query_controls(
			8,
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
					'options' => [
						'woocommerce_thumbnail' => 'Shop thumbnail',
						'woocommerce_single'    => 'Shop single',
						'medium'                => 'Medium',
						'medium_large'          => 'Medium large',
						'large'                 => 'Large',
						'full'                  => 'Full',
					],
				] );
			}
		);
		$this->register_meta_controls();
		$this->register_badge_action_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (view, columns, gaps, card box).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_general_style_controls();
		$this->end_controls_section();

		// One section per card part.
		$this->register_image_style_controls();
		$this->register_badge_style_controls();
		$this->register_button_style_controls();
		$this->register_cart_style_controls();
		$this->register_meta_style_controls();

		$this->register_kit_paging_style_controls();
	}

	/**
	 * The meta repeater: one row per piece of product data, each with its own
	 * content options (by type) and style controls.
	 */
	private function register_meta_controls() {
		$i = self::ITEM;

		$this->start_controls_section( 'section_meta', [ 'label' => 'Product Meta' ] );

		$r = new Repeater();
		$r->add_control( 'type', [
			'label'   => 'Meta',
			'type'    => Controls::SELECT,
			'default' => 'title',
			'options' => self::META_TYPES,
		] );

		/* Title */
		$r->add_control( 'title_tag', [
			'label'     => 'HTML Tag',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'h2',
			'options'   => [ 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'div' => 'div', 'p' => 'p' ],
			'condition' => [ 'type' => 'title' ],
		] );
		$r->add_control( 'title_lines', [
			'label'                => 'Max Lines',
			'type'                 => Controls::NUMBER,
			'inline'               => true,
			'default'              => 2,
			'min'                  => 0,
			'max'                  => 6,
			'description'          => '0 = no limit.',
			'condition'            => [ 'type' => 'title' ],
			'selectors_dictionary' => [ '0' => 'none' ],
			'selectors'            => [ $i . ' .shelfgrid-meta__link' => '-webkit-line-clamp: {{VALUE}}; line-clamp: {{VALUE}};' ],
		] );

		/* Rating */
		$r->add_control( 'rating_style', [
			'label'     => 'Stars',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'single',
			'options'   => [ 'single' => 'One star + score', 'stars' => 'Five stars' ],
			'condition' => [ 'type' => 'rating' ],
		] );
		$r->add_control( 'rating_text', [
			'label'     => 'Score Text',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'average_count',
			'options'   => [ 'average_count' => '(4.33/ 3 )', 'average' => '4.33', 'count' => '(3)', 'none' => 'None' ],
			'condition' => [ 'type' => 'rating' ],
		] );
		$r->add_control( 'rating_show_empty', [
			'label'       => 'Show Without Reviews',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Keeps the row (and card heights) when a product has no reviews.',
			'condition'   => [ 'type' => 'rating' ],
		] );
		$r->add_control( 'star_size', [
			'label'      => 'Star Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 40, 'step' => 1 ] ],
			'condition'  => [ 'type' => 'rating' ],
			'selectors'  => [ $i . ' .shelfgrid-stars svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$r->add_control( 'star_gap', [
			'label'      => 'Star Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20, 'step' => 1 ] ],
			'condition'  => [ 'type' => 'rating' ],
			'selectors'  => [ $i . ' .shelfgrid-stars__empty, ' . $i . ' .shelfgrid-stars__fill' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$r->add_control( 'star_color', [
			'label'     => 'Star Color',
			'type'      => Controls::COLOR,
			'condition' => [ 'type' => 'rating' ],
			'selectors' => [ $i . ' .shelfgrid-stars__fill svg' => 'fill: {{VALUE}};' ],
		] );
		$r->add_control( 'star_empty_color', [
			'label'     => 'Empty Star Color',
			'type'      => Controls::COLOR,
			'condition' => [ 'type' => 'rating' ],
			'selectors' => [ $i . ' .shelfgrid-stars__empty svg' => 'fill: {{VALUE}};' ],
		] );

		/* Price */
		$r->add_control( 'price_sale_color', [
			'label'     => 'Sale Price Color',
			'type'      => Controls::COLOR,
			'condition' => [ 'type' => 'price' ],
			'selectors' => [ $i . ' ins' => 'color: {{VALUE}};' ],
		] );
		$r->add_control( 'price_old_color', [
			'label'     => 'Old Price Color',
			'type'      => Controls::COLOR,
			'condition' => [ 'type' => 'price' ],
			'selectors' => [ $i . ' del' => 'color: {{VALUE}};' ],
		] );
		$r->add_control( 'price_old_size', [
			'label'      => 'Old Price Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 60, 'step' => 1 ], 'em' => [ 'min' => 0.3, 'max' => 2, 'step' => 0.05 ] ],
			'condition'  => [ 'type' => 'price' ],
			'selectors'  => [ $i . ' del' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$r->add_control( 'price_old_position', [
			'label'                => 'Old Price',
			'type'                 => Controls::CHOOSE,
			'inline'               => true,
			'toggle'               => false,
			'default'              => 'after',
			'options'              => [
				'before' => [ 'title' => 'Before', 'icon' => 'align-left' ],
				'after'  => [ 'title' => 'After', 'icon' => 'align-right' ],
			],
			'condition'            => [ 'type' => 'price' ],
			'selectors_dictionary' => [ 'before' => '0', 'after' => '2' ],
			'selectors'            => [ $i . ' del' => 'order: {{VALUE}};' ],
		] );
		$r->add_control( 'price_gap', [
			'label'      => 'Price Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30, 'step' => 1 ] ],
			'condition'  => [ 'type' => 'price' ],
			'selectors'  => [ $i . ' .price' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		/* Category */
		$r->add_control( 'category_limit', [
			'label'       => 'Categories Shown',
			'type'        => Controls::NUMBER,
			'inline'      => true,
			'default'     => 1,
			'min'         => 0,
			'max'         => 10,
			'description' => '0 = all.',
			'condition'   => [ 'type' => 'category' ],
		] );
		$r->add_control( 'category_separator', [
			'label'     => 'Separator',
			'type'      => Controls::TEXT,
			'default'   => ', ',
			'condition' => [ 'type' => 'category' ],
		] );

		/* Excerpt */
		$r->add_control( 'excerpt_words', [
			'label'     => 'Words',
			'type'      => Controls::NUMBER,
			'inline'    => true,
			'default'   => 12,
			'min'       => 1,
			'max'       => 100,
			'condition' => [ 'type' => 'excerpt' ],
		] );

		/* SKU / Stock */
		$r->add_control( 'prefix', [
			'label'       => 'Prefix',
			'type'        => Controls::TEXT,
			'default'     => '',
			'placeholder' => 'SKU: ',
			'condition'   => [ 'type' => [ 'sku', 'stock' ] ],
		] );
		$r->add_control( 'stock_in_color', [
			'label'     => 'In Stock Color',
			'type'      => Controls::COLOR,
			'condition' => [ 'type' => 'stock' ],
			'selectors' => [ $i . '.is-in-stock' => 'color: {{VALUE}};' ],
		] );
		$r->add_control( 'stock_out_color', [
			'label'     => 'Out of Stock Color',
			'type'      => Controls::COLOR,
			'condition' => [ 'type' => 'stock' ],
			'selectors' => [ $i . '.is-out-of-stock' => 'color: {{VALUE}};' ],
		] );

		$r->add_control( 'push_bottom', [
			'label'       => 'Push to Bottom',
			'type'        => Controls::SWITCHER,
			'default'     => '',
			'description' => 'Pins this row to the card bottom so it lines up across a row of cards.',
			'separator'   => 'before',
			'selectors'   => [ $i => 'margin-top: auto;' ],
		] );

		/* Style, shared by every type: overrides the type's section on the Style tab. */
		$r->add_control( 'style_heading', [
			'label'       => 'Style',
			'type'        => Controls::HEADING,
			'separator'   => 'before',
			'description' => 'Empty fields use the Style tab section of this meta type.',
		] );
		$r->add_control( 'align', [
			'label'                => 'Alignment',
			'type'                 => Controls::CHOOSE,
			'inline'               => true,
			'options'              => [
				'left'   => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'  => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			// Text rows align by text-align; the rating and price rows are flex rows.
			'selectors_dictionary' => [ 'left' => 'start', 'center' => 'center', 'right' => 'end' ],
			'selectors'            => [
				$i            => 'text-align: {{VALUE}}; justify-content: {{VALUE}};',
				$i . ' .price' => 'justify-content: {{VALUE}};',
			],
		] );
		$r->add_control( 'color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'selectors' => [ $i . ', ' . $i . ' .shelfgrid-meta__link, ' . $i . ' .shelfgrid-rating__text' => 'color: {{VALUE}};' ],
		] );
		$r->add_control( 'hover_color', [
			'label'     => 'Hover Color',
			'type'      => Controls::COLOR,
			'condition' => [ 'type' => [ 'title', 'category' ] ],
			'selectors' => [ $i . ' .shelfgrid-meta__link:hover, ' . $i . ' .shelfgrid-meta__link:focus-visible' => 'color: {{VALUE}};' ],
		] );
		$r->add_control( 'font_family', [
			'label'     => 'Font Family',
			'type'      => Controls::FONT,
			'selectors' => [ $i => 'font-family: {{VALUE}};' ],
		] );
		$r->add_control( 'font_size', [
			'label'      => 'Font Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'em', 'rem' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 72, 'step' => 1 ], 'em' => [ 'min' => 0.5, 'max' => 4, 'step' => 0.05 ], 'rem' => [ 'min' => 0.5, 'max' => 4, 'step' => 0.05 ] ],
			'selectors'  => [ $i => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$r->add_control( 'font_size_tablet', [
			'label'      => 'Font Size (Tablet)',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'em', 'rem' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 72, 'step' => 1 ], 'em' => [ 'min' => 0.5, 'max' => 4, 'step' => 0.05 ], 'rem' => [ 'min' => 0.5, 'max' => 4, 'step' => 0.05 ] ],
			'selectors'  => [ '@media (max-width: 1024px) ' . $i => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$r->add_control( 'font_size_mobile', [
			'label'      => 'Font Size (Mobile)',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'em', 'rem' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 72, 'step' => 1 ], 'em' => [ 'min' => 0.5, 'max' => 4, 'step' => 0.05 ], 'rem' => [ 'min' => 0.5, 'max' => 4, 'step' => 0.05 ] ],
			'selectors'  => [ '@media (max-width: 767px) ' . $i => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$r->add_control( 'font_weight', [
			'label'     => 'Weight',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => '',
			'options'   => [ '' => 'Default', '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800', '900' => '900' ],
			'selectors' => [ $i => 'font-weight: {{VALUE}};' ],
		] );
		$r->add_control( 'text_transform', [
			'label'     => 'Transform',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => '',
			'options'   => [ '' => 'Default', 'none' => 'None', 'uppercase' => 'Uppercase', 'lowercase' => 'Lowercase', 'capitalize' => 'Capitalize' ],
			'selectors' => [ $i => 'text-transform: {{VALUE}};' ],
		] );
		$r->add_control( 'line_height', [
			'label'      => 'Line Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'em', 'px' ],
			'range'      => [ 'em' => [ 'min' => 0.8, 'max' => 3, 'step' => 0.05 ], 'px' => [ 'min' => 8, 'max' => 80, 'step' => 1 ] ],
			'selectors'  => [ $i => 'line-height: {{SIZE}}{{UNIT}};' ],
		] );
		$r->add_control( 'letter_spacing', [
			'label'      => 'Letter Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => -3, 'max' => 10, 'step' => 0.1 ], 'em' => [ 'min' => -0.2, 'max' => 0.5, 'step' => 0.01 ] ],
			'selectors'  => [ $i => 'letter-spacing: {{SIZE}}{{UNIT}};' ],
		] );
		$r->add_control( 'margin', [
			'label'      => 'Margin',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em', 'rem' ],
			'selectors'  => [ $i => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_control( 'meta_items', [
			'label'       => 'Meta Items',
			'type'        => Controls::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{{ type }}}',
			'item_label'  => 'Meta',
			// Supgor's card: rating, title, then the price pinned to the card bottom.
			'default'     => [
				[ '_id' => 'm1', 'type' => 'rating' ],
				[ '_id' => 'm2', 'type' => 'title' ],
				[ '_id' => 'm3', 'type' => 'price', 'push_bottom' => 'yes', 'font_family' => 'Barlow Condensed' ],
			],
		] );

		$this->end_controls_section();
	}

	private function register_badge_action_controls() {
		$this->start_controls_section( 'section_badges', [ 'label' => 'Badges & Buttons' ] );

		$this->add_control( 'sale_badge', [
			'label'   => 'Sale Badge',
			'type'    => Controls::SELECT,
			'inline'  => true,
			'default' => 'percent',
			'options' => [ 'percent' => 'Percentage', 'text' => 'Text', '' => 'Hide' ],
		] );
		$this->add_control( 'sale_text', [
			'label'     => 'Sale Text',
			'type'      => Controls::TEXT,
			'default'   => 'Sale',
			'condition' => [ 'sale_badge' => 'text' ],
		] );
		$this->add_control( 'featured_badge', [
			'label'   => 'Featured Badge',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'featured_text', [
			'label'     => 'Featured Text',
			'type'      => Controls::TEXT,
			'default'   => 'Featured',
			'condition' => [ 'featured_badge' => 'yes' ],
		] );
		$this->add_control( 'stock_badge', [
			'label'   => 'Out of Stock Badge',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'stock_text', [
			'label'     => 'Out of Stock Text',
			'type'      => Controls::TEXT,
			'default'   => 'Sold out',
			'condition' => [ 'stock_badge' => 'yes' ],
		] );

		$this->add_control( 'action_view', [
			'label'     => 'View Button',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );
		$this->add_control( 'action_wishlist', [
			'label'       => 'Wishlist Button',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Shown when YITH WooCommerce Wishlist is active.',
		] );
		$this->add_control( 'actions_reveal', [
			'label'   => 'Show Buttons',
			'type'    => Controls::SELECT,
			'inline'  => true,
			'default' => 'hover',
			'options' => [ 'hover' => 'On hover', 'always' => 'Always' ],
		] );

		$this->add_control( 'cart', [
			'label'     => 'Add to Cart',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'image',
			'options'   => [ 'image' => 'On image', 'body' => 'Below meta', '' => 'Hide' ],
			'separator' => 'before',
		] );
		$this->add_control( 'cart_content', [
			'label'     => 'Button Shows',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'icon',
			'options'   => [ 'icon' => 'Icon', 'text' => 'Text', 'both' => 'Text + icon' ],
			'condition' => [ 'cart!' => '' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, colour and spacing of the Supgor look is a control
	 * default here; product-grid.css keeps behaviour and structure only.
	 * ------------------------------------------------------------------ */

	/** View, columns, gaps and the card box. */
	protected function add_general_style_controls() {
		$c = self::C;
		$this->add_control( 'view', [
			'label'   => 'Default View',
			'type'    => Controls::CHOOSE,
			'inline'  => true,
			'toggle'  => false,
			'default' => 'grid',
			'options' => [
				'grid' => [ 'title' => 'Grid', 'icon' => self::ICON_GRID ],
				'list' => [ 'title' => 'List', 'icon' => self::ICON_LIST ],
			],
		] );
		$this->add_responsive_control( 'columns', [
			'label'          => 'Columns',
			'type'           => Controls::SELECT,
			'inline'         => true,
			'default'        => '4',
			'tablet_default' => '3',
			'mobile_default' => '2',
			'options'        => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6' ],
			'condition'      => [ 'view' => 'grid' ],
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-products--grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
		] );
		$this->add_responsive_control( 'list_image_width', [
			'label'          => 'Image Width',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 60, 'max' => 400 ] ],
			'default'        => self::px( 220 ),
			'mobile_default' => self::px( 110 ),
			'condition'      => [ 'view' => 'list' ],
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-products--list .shelfgrid-product__inner' => 'grid-template-columns: minmax(0, {{SIZE}}{{UNIT}}) minmax(0, 1fr);' ],
		] );
		$this->add_responsive_control( 'list_gap', [
			'label'          => 'Image Spacing',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'        => self::px( 24 ),
			'mobile_default' => self::px( 14 ),
			'condition'      => [ 'view' => 'list' ],
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-products--list .shelfgrid-product__inner' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'column_gap', [
			'label'          => 'Column Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px', 'rem' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 80, 'step' => 1 ] ],
			'default'        => self::px( 20 ),
			'mobile_default' => self::px( 10 ),
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-products' => 'column-gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'row_gap', [
			'label'          => 'Row Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px', 'rem' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 100, 'step' => 1 ] ],
			'default'        => self::px( 40 ),
			'mobile_default' => self::px( 20 ),
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-products' => 'row-gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'meta_gap', [
			'label'      => 'Space Between Meta',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'rem' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40, 'step' => 1 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-product__body' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'card_box_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->start_controls_tabs( 'card_tabs' );
		$this->start_controls_tab( 'card_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'card_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#fff',
			'selectors' => [ $c => 'background-color: {{VALUE}};' ],
		] );
		$this->add_line_border( 'card_border', $c, self::LINE );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'     => 'card_shadow',
			'selector' => $c,
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'card_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'card_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $c . ':hover' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'card_border_hover', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'selectors' => [ $c . ':hover' => 'border-color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'     => 'card_shadow_hover',
			'selector' => $c . ':hover',
		] );
		$this->add_control( 'card_lift', [
			'label'      => 'Lift',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20, 'step' => 1 ] ],
			'selectors'  => [ $c . ':hover' => 'transform: translateY(-{{SIZE}}{{UNIT}});' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_responsive_control( 'card_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'default'    => self::dims( 12, 12, 12, 12 ),
			'separator'  => 'before',
			'selectors'  => [ $c => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_padding', [
			'label'          => 'Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px', 'em', 'rem' ],
			'default'        => self::dims( 16, 16, 16, 16 ),
			'mobile_default' => self::dims( 10, 10, 10, 10 ),
			'selectors'      => [ $c => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
	}

	private function register_image_style_controls() {
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );

		$this->add_control( 'image_ratio', [
			'label'     => 'Aspect Ratio',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => '1/1',
			'options'   => [ '1/1' => '1:1', '4/3' => '4:3', '3/4' => '3:4', '16/9' => '16:9', '2/3' => '2:3', 'auto' => 'Original' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-product__media' => 'aspect-ratio: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'vh' ],
			'range'       => [ 'px' => [ 'min' => 80, 'max' => 600 ], 'vh' => [ 'min' => 10, 'max' => 80 ] ],
			'description' => 'Empty keeps the aspect ratio.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-product__media' => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_fit', [
			'label'     => 'Object Fit',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'contain',
			'options'   => [ 'contain' => 'Contain', 'cover' => 'Cover' ],
			'condition' => [ 'image_ratio!' => 'auto' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-product__media img' => 'object-fit: {{VALUE}};' ],
		] );
		$this->add_control( 'image_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-product__thumb' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'image_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-product__thumb' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'image_spacing', [
			'label'      => 'Spacing Below',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'rem' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60, 'step' => 1 ] ],
			'default'    => self::px( 20 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-products--grid .shelfgrid-product__thumb' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_zoom', [
			'label'     => 'Zoom on Hover',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-product__inner:hover .shelfgrid-product__media img' => 'transform: scale(1.06);' ],
		] );

		$this->end_controls_section();
	}

	private function register_badge_style_controls() {
		$badge = '{{WRAPPER}} .shelfgrid-badge';
		$this->start_controls_section( 'section_badge_style', [
			'label'      => 'Badges',
			'tab'        => Controls::TAB_STYLE,
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'sale_badge', 'operator' => '!==', 'value' => '' ],
					[ 'name' => 'featured_badge', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'stock_badge', 'operator' => '===', 'value' => 'yes' ],
				],
			],
		] );

		$this->add_control( 'badges_offset', [
			'label'      => 'Corner Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-product__badges' => 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'badges_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-product__badges' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'badge_typography', $badge, [
			'font_size'      => [ 'default' => self::px( 10 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'line_height'    => [ 'default' => [ 'size' => 1.1, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.02, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		foreach ( [ 'sale' => [ 'Sale', '#fff1f2', '#f43f5e' ], 'featured' => [ 'Featured', '#052e16', '#f0fdf4' ], 'stock' => [ 'Out of Stock', '#fff', '#111827' ] ] as $key => list( $label, $ink, $bg ) ) {
			$this->add_control( 'badge_' . $key . '_heading', [ 'label' => $label, 'type' => Controls::HEADING, 'separator' => 'before' ] );
			$this->add_control( 'badge_' . $key . '_color', [
				'label'     => 'Text',
				'type'      => Controls::COLOR,
				'default'   => $ink,
				'selectors' => [ $badge . '--' . $key => 'color: {{VALUE}};' ],
			] );
			$this->add_control( 'badge_' . $key . '_bg', [
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'default'   => $bg,
				'selectors' => [ $badge . '--' . $key => 'background-color: {{VALUE}};' ],
			] );
		}
		$this->add_control( 'badge_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'default'    => self::dims( 8, 20, 20, 8 ),
			'separator'  => 'before',
			'selectors'  => [ $badge => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'badge_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 6, 10, 6, 8 ),
			'selectors'  => [ $badge => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	/** View / wishlist buttons. */
	private function register_button_style_controls() {
		$a = '{{WRAPPER}} .shelfgrid-action';
		$this->start_controls_section( 'section_button_style', [
			'label'      => 'View / Wishlist Buttons',
			'tab'        => Controls::TAB_STYLE,
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'action_view', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'action_wishlist', 'operator' => '===', 'value' => 'yes' ],
				],
			],
		] );

		$this->add_control( 'actions_offset', [
			'label'      => 'Corner Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-product__actions' => 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'actions_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-product__actions' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'action_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 60, 'step' => 1 ] ],
			'default'    => self::px( 30 ),
			'selectors'  => [ $a => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'action_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 20, 'max' => 90 ], 'px' => [ 'min' => 8, 'max' => 40 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ $a . '--view svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'action_tabs' );
		$this->start_controls_tab( 'action_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'action_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#000',
			'selectors' => [ $a => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'action_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#fff',
			'selectors' => [ $a => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'action_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'action_hover_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $a . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'action_hover_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $a . ':hover' => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/** Add to cart button (on the image or below the meta). */
	private function register_cart_style_controls() {
		$b = '{{WRAPPER}} .shelfgrid-cart-btn';
		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Add to Cart', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'cart!' => '' ] ] );

		$this->add_part_typography( 'cart_typography', $b, [
			'font_size'      => [ 'default' => self::px( 13 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'line_height'    => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => self::px( 0 ) ],
		] );
		$this->add_control( 'cart_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 72, 'step' => 1 ] ],
			'default'    => self::px( 32 ),
			'selectors'  => [
				$b                               => 'min-width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				$b . '.shelfgrid-cart-btn--icon' => 'width: {{SIZE}}{{UNIT}}; padding: 0;',
			],
		] );
		$this->add_control( 'cart_padding', [
			'label'       => 'Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px', 'em' ],
			'default'     => self::dims( 0, 12, 0, 12 ),
			'description' => 'Text buttons only; the icon button is a square.',
			'selectors'   => [ $b => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_gap', [
			'label'      => 'Icon Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $b => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 32 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ $b . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'cart_tabs' );
		$this->start_controls_tab( 'cart_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'cart_color', [
			'label'     => 'Text / Icon',
			'type'      => Controls::COLOR,
			'default'   => '#000',
			'selectors' => [ $b => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#fff',
			'selectors' => [ $b => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_shadow', [
			'label'     => 'Shadow',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0, 0, 0, .05)',
			'selectors' => [ $b => 'box-shadow: 0 1px 2px {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'cart_hover_color', [
			'label'     => 'Text / Icon',
			'type'      => Controls::COLOR,
			'default'   => '#fff',
			'selectors' => [ $b . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_hover_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $b . ':hover' => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'cart_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'default'    => self::dims( 6, 6, 6, 6 ),
			'separator'  => 'before',
			'selectors'  => [ $b => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_offset', [
			'label'      => 'Corner Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 8 ),
			'condition'  => [ 'cart' => 'image' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-product__cart--image' => 'right: {{SIZE}}{{UNIT}}; bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_spacing', [
			'label'      => 'Space Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 4 ),
			'condition'  => [ 'cart' => 'body' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-product__cart--body' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_view_color', [
			'label'       => '"View cart" Link',
			'type'        => Controls::COLOR,
			'default'     => self::ACCENT,
			'description' => 'Shown under the button after an add (button below the meta).',
			'condition'   => [ 'cart' => 'body' ],
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-product__cart--body .added_to_cart' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	/**
	 * One section per meta type: its default look. A meta row's own Style fields (repeater,
	 * {{CURRENT_ITEM}}) are one class stronger, so they override these.
	 */
	private function register_meta_style_controls() {
		$m  = '{{WRAPPER}} .shelfgrid-meta--';
		$ls = [ 'size' => -0.025, 'unit' => 'em' ];

		/* Rating */
		$rating = $m . 'rating';
		$this->start_controls_section( 'section_rating_style', [ 'label' => 'Rating', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'rating_typography', $rating, [
			'font_size'      => [ 'default' => self::px( 12 ) ],
			'line_height'    => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => $ls ],
		] );
		$this->add_control( 'rating_color', [
			'label'     => 'Score Text',
			'type'      => Controls::COLOR,
			'default'   => self::TEXT,
			'selectors' => [ $rating => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'rating_gap', [
			'label'      => 'Gap to Score',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $rating => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'rating_star_size', [
			'label'      => 'Star Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 40 ] ],
			'default'    => self::px( 13 ),
			'separator'  => 'before',
			'selectors'  => [ $rating . ' .shelfgrid-stars svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'rating_star_gap', [
			'label'      => 'Star Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [ $rating . ' .shelfgrid-stars__empty, ' . $rating . ' .shelfgrid-stars__fill' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'rating_star_color', [
			'label'     => 'Star Color',
			'type'      => Controls::COLOR,
			'default'   => '#eab308',
			'selectors' => [ $rating . ' .shelfgrid-stars__fill svg' => 'fill: {{VALUE}};' ],
		] );
		$this->add_control( 'rating_star_empty', [
			'label'     => 'Empty Star Color',
			'type'      => Controls::COLOR,
			'default'   => '#d1d5db',
			'selectors' => [ $rating . ' .shelfgrid-stars__empty svg' => 'fill: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Title */
		$title = $m . 'title';
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'title_typography', $title, [
			'font_size'      => [ 'default' => self::px( 14 ) ],
			'font_weight'    => [ 'default' => '500' ],
			'line_height'    => [ 'default' => [ 'size' => 1.55, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.02, 'unit' => 'em' ] ],
		] );
		$this->add_hover_colors( 'title', $title, $title . ' .shelfgrid-meta__link:hover', self::TEXT, self::ACCENT );
		$this->end_controls_section();

		/* Price */
		$price = $m . 'price';
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'price_typography', $price, [
			'font_size'      => [ 'default' => self::px( 24 ), 'mobile_default' => self::px( 20 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'line_height'    => [ 'default' => [ 'size' => 1.55, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.02, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'price_color', [
			'label'     => 'Price',
			'type'      => Controls::COLOR,
			'default'   => '#111827',
			'selectors' => [ $price => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_ins_color', [
			'label'     => 'Sale Price',
			'type'      => Controls::COLOR,
			'default'   => '#15803d',
			'selectors' => [ $price . ' ins' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_del_color', [
			'label'     => 'Old Price',
			'type'      => Controls::COLOR,
			'default'   => '#9ca3af',
			'selectors' => [ $price . ' del' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_del_size', [
			'label'      => 'Old Price Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'em', 'px' ],
			'range'      => [ 'em' => [ 'min' => 0.3, 'max' => 2, 'step' => 0.05 ], 'px' => [ 'min' => 8, 'max' => 60 ] ],
			'default'    => [ 'size' => 0.8, 'unit' => 'em' ],
			'selectors'  => [ $price . ' del' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'price_del_weight', [
			'label'     => 'Old Price Weight',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => '400',
			'options'   => [ '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700' ],
			'selectors' => [ $price . ' del' => 'font-weight: {{VALUE}};' ],
		] );
		$this->add_control( 'price_row_gap', [
			'label'      => 'Price Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $price . ' .price' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Category, short description, SKU, stock */
		$parts = [
			'category' => [ 'Category', 12, '', [ 'size' => 1.6, 'unit' => 'em' ] ],
			'excerpt'  => [ 'Short Description', 13, '', [ 'size' => 1.5, 'unit' => 'em' ] ],
			'sku'      => [ 'SKU', 12, '', [ 'size' => 1.6, 'unit' => 'em' ] ],
			'stock'    => [ 'Stock Status', 12, '500', [ 'size' => 1.6, 'unit' => 'em' ] ],
		];
		foreach ( $parts as $key => list( $label, $size, $weight, $lh ) ) {
			$sel = $m . $key;
			$this->start_controls_section( 'section_' . $key . '_style', [ 'label' => $label, 'tab' => Controls::TAB_STYLE ] );
			$this->add_part_typography( $key . '_typography', $sel, array_filter( [
				'font_size'      => [ 'default' => self::px( $size ) ],
				'font_weight'    => $weight ? [ 'default' => $weight ] : null,
				'line_height'    => [ 'default' => $lh ],
				'letter_spacing' => [ 'default' => $ls ],
			] ) );
			if ( 'category' === $key ) {
				$this->add_hover_colors( 'category', $sel, $sel . ' .shelfgrid-meta__link:hover', self::MUTED, self::ACCENT );
			} elseif ( 'stock' === $key ) {
				$this->add_control( 'stock_color_in', [
					'label'     => 'In Stock',
					'type'      => Controls::COLOR,
					'default'   => '#15803d',
					'selectors' => [ $sel . '.is-in-stock' => 'color: {{VALUE}};' ],
				] );
				$this->add_control( 'stock_color_out', [
					'label'     => 'Out of Stock',
					'type'      => Controls::COLOR,
					'default'   => '#e11d48',
					'selectors' => [ $sel . '.is-out-of-stock' => 'color: {{VALUE}};' ],
				] );
			} else {
				$this->add_control( $key . '_color', [
					'label'     => 'Color',
					'type'      => Controls::COLOR,
					'default'   => self::MUTED,
					'selectors' => [ $sel => 'color: {{VALUE}};' ],
				] );
			}
			$this->end_controls_section();
		}
	}

	/* ---------------------------------------------------------------------
	 * Card parts (view.php, via render_kit_collection()).
	 * ------------------------------------------------------------------ */

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$meta = '';
		foreach ( array_filter( (array) $s['meta_items'], 'is_array' ) as $item ) {
			$meta .= $this->meta_html( $item, $product );
		}
		$cart = $this->cart_html( $product, $s );

		return sprintf(
			'<div class="%1$s"><div class="shelfgrid-product__inner shelfgrid-d-flex"><div class="shelfgrid-product__thumb">%2$s%3$s<a class="shelfgrid-product__media" href="%4$s" tabindex="-1" aria-hidden="true">%5$s</a>%6$s</div><div class="shelfgrid-product__body shelfgrid-d-flex">%7$s%8$s</div></div></div>',
			esc_attr( implode( ' ', array_filter( [ 'shelfgrid-product', $product->is_on_sale() ? 'is-on-sale' : '', $product->is_in_stock() ? '' : 'is-out-of-stock' ] ) ) ),
			$this->badges_html( $product, $s ),
			$this->actions_html( $product, $s ),
			esc_url( $product->get_permalink() ),
			$product->get_image( $s['image_size'], [ 'class' => 'shelfgrid-product__img' ] ),
			'image' === $s['cart'] ? $cart : '',
			$meta,
			'body' === $s['cart'] ? $cart : ''
		);
	}

	/**
	 * Grid / list wrapper around the cards. .shelfgrid-grid lets the kit's Load More append the
	 * next page's cards; the block's own column / gap controls override carousel.css's grid.
	 */
	protected function kit_layout_html( array $cards, array $s ) {
		return sprintf(
			'<div class="shelfgrid-products shelfgrid-grid shelfgrid-d-grid shelfgrid-products--%1$s shelfgrid-actions--%2$s">%3$s</div>',
			'list' === $s['view'] ? 'list' : 'grid',
			esc_attr( $s['actions_reveal'] ),
			implode( '', $cards )
		);
	}

	/** @return int Rounded discount percentage, 0 when it can't be worked out. */
	public function sale_percent( \WC_Product $product ) {
		if ( $product->is_type( 'variable' ) ) {
			$prices = $product->get_variation_prices();
			$max    = 0;
			foreach ( $prices['regular_price'] as $id => $regular ) {
				$sale = $prices['sale_price'][ $id ] ?? $regular;
				if ( (float) $regular > 0 && (float) $sale < (float) $regular ) {
					$max = max( $max, ( (float) $regular - (float) $sale ) / (float) $regular * 100 );
				}
			}
			return (int) round( $max );
		}
		$regular = (float) $product->get_regular_price();
		$sale    = (float) $product->get_sale_price();
		return $regular > 0 && $sale < $regular ? (int) round( ( $regular - $sale ) / $regular * 100 ) : 0;
	}

	/** @return string Badge markup (escaped). */
	public function badges_html( \WC_Product $product, array $s ) {
		$out = '';
		if ( $s['sale_badge'] && $product->is_on_sale() ) {
			$percent = 'percent' === $s['sale_badge'] ? $this->sale_percent( $product ) : 0;
			$text    = $percent ? $percent . '%' : ( 'text' === $s['sale_badge'] ? $s['sale_text'] : __( 'Sale!', 'shelfgrid' ) );
			$out    .= '<span class="shelfgrid-badge shelfgrid-d-inline-flex shelfgrid-badge--sale">' . esc_html( $text ) . '</span>';
		}
		if ( 'yes' === $s['featured_badge'] && $product->is_featured() && '' !== $s['featured_text'] ) {
			$out .= '<span class="shelfgrid-badge shelfgrid-d-inline-flex shelfgrid-badge--featured">' . esc_html( $s['featured_text'] ) . '</span>';
		}
		if ( 'yes' === $s['stock_badge'] && ! $product->is_in_stock() && '' !== $s['stock_text'] ) {
			$out .= '<span class="shelfgrid-badge shelfgrid-d-inline-flex shelfgrid-badge--stock">' . esc_html( $s['stock_text'] ) . '</span>';
		}
		return $out ? '<div class="shelfgrid-product__badges shelfgrid-d-flex">' . $out . '</div>' : '';
	}

	/** @return string View / wishlist buttons (escaped). */
	public function actions_html( \WC_Product $product, array $s ) {
		$out = '';
		if ( 'yes' === $s['action_wishlist'] && function_exists( 'YITH_WCWL' ) ) {
			$out .= '<div class="shelfgrid-action shelfgrid-d-flex shelfgrid-action--wishlist">' . do_shortcode( '[yith_wcwl_add_to_wishlist product_id="' . (int) $product->get_id() . '" label="" browse_wishlist_text="" already_in_wishslist_text="" product_added_text=""]' ) . '</div>';
		}
		if ( 'yes' === $s['action_view'] ) {
			$out .= sprintf(
				'<a class="shelfgrid-action shelfgrid-d-flex shelfgrid-action--view" href="%s" aria-label="%s"%s>%s</a>',
				esc_url( $product->get_permalink() ),
				/* translators: %s: product name. */
				esc_attr( sprintf( __( 'Quick view: %s', 'shelfgrid' ), $product->get_name() ) ),
				\shelfgrid_qv_attrs( $product->get_id() ),
				self::ICON_EYE
			);
		}
		$out = apply_filters( 'shelfgrid/product_grid/actions_html', $out, $product, $s );
		return $out ? '<div class="shelfgrid-product__actions shelfgrid-d-flex">' . $out . '</div>' : '';
	}

	/**
	 * WooCommerce's loop add-to-cart link (same classes and data attributes, so
	 * wc-add-to-cart.js handles the AJAX add), drawn as an icon / text button.
	 *
	 * @return string Escaped markup.
	 */
	public function cart_html( \WC_Product $product, array $s ) {
		if ( '' === $s['cart'] ) {
			return '';
		}
		$ajax    = $product->is_purchasable() && $product->is_in_stock();
		$classes = [
			'button',
			'shelfgrid-cart-btn',
			'shelfgrid-cart-btn--' . $s['cart_content'],
			'product_type_' . $product->get_type(),
			$ajax ? 'add_to_cart_button' : '',
			$ajax && $product->supports( 'ajax_add_to_cart' ) ? 'ajax_add_to_cart' : '',
		];
		$text  = $product->add_to_cart_text();
		$label = '<span class="shelfgrid-cart-btn__text">' . esc_html( $text ) . '</span>';
		$icon  = 'text' === $s['cart_content'] ? '' : ( $ajax && $product->supports( 'ajax_add_to_cart' ) ? self::ICON_PLUS : self::ICON_ARROW ) . self::ICON_CHECK;

		return sprintf(
			'<div class="shelfgrid-product__cart shelfgrid-product__cart--%1$s"><a href="%2$s" data-quantity="1" data-product_id="%3$d" data-product_sku="%4$s" class="%5$s" aria-label="%6$s" rel="nofollow" data-success_message="%7$s">%8$s</a></div>',
			esc_attr( $s['cart'] ),
			esc_url( $product->add_to_cart_url() ),
			(int) $product->get_id(),
			esc_attr( $product->get_sku() ),
			esc_attr( implode( ' ', array_filter( $classes ) ) ),
			esc_attr( wp_strip_all_tags( $product->add_to_cart_description() ) ),
			esc_attr( method_exists( $product, 'add_to_cart_success_message' ) ? $product->add_to_cart_success_message() : '' ), // Simple products only.
			$label . $icon
		);
	}

	/**
	 * One meta row.
	 *
	 * @param array       $item    Repeater row.
	 * @param \WC_Product $product Product.
	 * @return string Escaped markup, '' when the product has nothing to show.
	 */
	public function meta_html( array $item, \WC_Product $product ) {
		$type  = (string) ( $item['type'] ?? '' );
		$class = 'shelfgrid-meta shelfgrid-meta--' . sanitize_html_class( $type ) . ' ' . $this->get_repeater_item_class( $item );
		$link  = esc_url( $product->get_permalink() );
		$inner = '';
		$tag   = 'div';

		switch ( $type ) {
			case 'title':
				$tag   = in_array( $item['title_tag'] ?? '', [ 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' ], true ) ? $item['title_tag'] : 'h2';
				$inner = '<a class="shelfgrid-meta__link" href="' . $link . '">' . esc_html( $product->get_name() ) . '</a>';
				break;

			case 'rating':
				$inner = $this->rating_html( $item, $product );
				break;

			case 'price':
				$inner = $product->get_price_html();
				$inner = $inner ? '<span class="price">' . $inner . '</span>' : '';
				break;

			case 'category':
				$terms = get_the_terms( $product->get_id(), 'product_cat' );
				if ( $terms && ! is_wp_error( $terms ) ) {
					$limit = (int) ( $item['category_limit'] ?? 1 );
					$terms = $limit > 0 ? array_slice( $terms, 0, $limit ) : $terms;
					$links = array_map(
						static function ( $term ) {
							return '<a class="shelfgrid-meta__link" href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . '</a>';
						},
						$terms
					);
					$inner = implode( esc_html( (string) ( $item['category_separator'] ?? ', ' ) ), $links );
				}
				break;

			case 'excerpt':
				$text  = $product->get_short_description() ?: $product->get_description();
				$inner = esc_html( wp_trim_words( wp_strip_all_tags( strip_shortcodes( $text ) ), max( 1, (int) ( $item['excerpt_words'] ?? 12 ) ) ) );
				break;

			case 'sku':
				$inner = $product->get_sku() ? esc_html( ( $item['prefix'] ?? '' ) . $product->get_sku() ) : '';
				break;

			case 'stock':
				$in     = $product->is_in_stock();
				$class .= $in ? ' is-in-stock' : ' is-out-of-stock';
				$avail  = $product->get_availability();
				$inner  = esc_html( ( $item['prefix'] ?? '' ) . ( $avail['availability'] ?: ( $in ? __( 'In stock', 'shelfgrid' ) : __( 'Out of stock', 'shelfgrid' ) ) ) );
				break;
		}

		$inner = apply_filters( 'shelfgrid/product_grid/meta_html', $inner, $type, $item, $product );
		if ( '' === $inner ) {
			return '';
		}
		return '<' . $tag . ' class="' . esc_attr( $class ) . '">' . $inner . '</' . $tag . '>';
	}

	/** @return string Stars + score text (escaped), '' when hidden. */
	public function rating_html( array $item, \WC_Product $product ) {
		$average = (float) $product->get_average_rating();
		$count   = (int) $product->get_rating_count();
		if ( ! $count && 'yes' !== ( $item['rating_show_empty'] ?? 'yes' ) ) {
			return '';
		}
		$single = 'stars' !== ( $item['rating_style'] ?? 'single' );
		$stars  = $single ? 1 : 5;
		$width  = $single ? ( $count ? 100 : 0 ) : round( $average / 5 * 100, 1 );
		$row    = str_repeat( self::ICON_STAR, $stars );

		/* translators: %s: average rating. */
		$label = sprintf( __( 'Rated %s out of 5', 'shelfgrid' ), number_format( $average, 2 ) );
		$out   = '<span class="shelfgrid-stars shelfgrid-d-inline-flex" role="img" aria-label="' . esc_attr( $label ) . '"><span class="shelfgrid-stars__empty shelfgrid-d-inline-flex">' . $row . '</span><span class="shelfgrid-stars__fill shelfgrid-d-inline-flex" style="width:' . esc_attr( $width ) . '%">' . $row . '</span></span>';

		switch ( $item['rating_text'] ?? 'average_count' ) {
			case 'average_count':
				$text = '(' . number_format( $average, 2 ) . '/ <span class="shelfgrid-rating__count">' . $count . '</span> )';
				break;
			case 'average':
				$text = number_format( $average, 2 );
				break;
			case 'count':
				$text = '(' . $count . ')';
				break;
			default:
				$text = '';
		}
		if ( '' !== $text ) {
			$out .= '<span class="shelfgrid-rating__text" aria-hidden="true">' . $text . '</span>';
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * Constants.
	 * ------------------------------------------------------------------ */

	const META_TYPES = [
		'rating'   => 'Rating',
		'title'    => 'Title',
		'price'    => 'Price',
		'category' => 'Category',
		'excerpt'  => 'Short Description',
		'sku'      => 'SKU',
		'stock'    => 'Stock Status',
	];

	const ICON_STAR  = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 .587l3.668 7.568L24 9.75l-6 6.1 1.415 8.333L12 18.9l-7.415 5.283L6 15.85l-6-6.1 8.332-1.595L12 .587z"/></svg>';
	const ICON_EYE   = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>';
	const ICON_PLUS  = '<svg class="shelfgrid-cart-btn__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="M12 5v14"/></svg>';
	const ICON_ARROW = '<svg class="shelfgrid-cart-btn__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>';
	const ICON_CHECK = '<svg class="shelfgrid-cart-btn__done" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg>';
	// Inspector icons for the Layout (grid / list) choice.
	const ICON_GRID  = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>';
	const ICON_LIST  = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><rect x="3" y="4" width="6" height="6" rx="1.5"/><rect x="3" y="14" width="6" height="6" rx="1.5"/><path d="M13 6h8M13 9h5M13 16h8M13 19h5"/></svg>';
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Grid_Block() );
	}
);
