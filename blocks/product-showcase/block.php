<?php
/**
 * Product Showcase block, modelled on WoodMart Mega Electronics' "The Best Offers" row
 * (https://woodmart.xtemos.com/mega-electronics/, the row holding
 * .wd-rs-63e123a3abd83.wd-button-wrapper "More Products"): white rounded cards on a grey page
 * (the section title and pill button are a Heading and a Button block above it). Each card has an image that switches between gallery
 * images on hover (arrows + bars), Sale / Hot / New labels, a hover button box, title, category,
 * stars, stock, price with colour swatches and a full-width add-to-cart button whose label slides
 * away for a cart icon on hover. WoodMart's SKU line and hover attribute table, which sit below
 * the button, are left out.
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

class Product_Showcase_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Product_Gallery;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-product-showcase';

	/** Font family every part's Typography defaults to (the titles use HEAD_FONT). */
	const PART_FONT = 'Open Sans';

	/** Font of the product titles. */
	const HEAD_FONT = 'Lexend Deca';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-sc__inner';

	/** Accent (price, sale label, stock tick, button, hovers), title ink and the red of Hot / out of stock. */
	const ACCENT = '#1c61e7';
	const INK    = 'rgba(16, 16, 16, .9)';
	const RED    = '#e22d2d';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-showcase/product-showcase.css', [ 'shelfgrid' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-showcase';
	}

	public function get_title() {
		return 'Product Showcase (ShelfGrid)';
	}

	public function get_icon() {
		return 'cart';
	}

	public function get_keywords() {
		return [ 'product', 'products', 'shop', 'woocommerce', 'offers', 'showcase', 'cards', 'shelfgrid' ];
	}

	/* ---------------------------------------------------------------------
	 * Controls. No Heading row: put a Heading (and Button) block above it. Every size, colour
	 * and font of the cards is a Style tab control default; product-showcase.css keeps behaviour
	 * and structure only.
	 * ------------------------------------------------------------------ */

	protected function register_controls() {
		$this->register_query_controls(
			5,
			'latest',
			null,
			function () {
				$this->add_control( 'image_size', [
					'label'     => 'Image Size',
					'type'      => Controls::SELECT,
					'inline'    => true,
					'default'   => 'woocommerce_single',
					'options'   => [
						'woocommerce_thumbnail' => 'Shop thumbnail',
						'woocommerce_single'    => 'Shop single',
						'medium'                => 'Medium',
						'medium_large'          => 'Medium large',
						'large'                 => 'Large',
					],
					'separator' => 'before',
				] );
			}
		);
		$this->register_card_content_controls();

		$this->register_general_style_controls();
		$this->register_card_style_controls();
		$this->register_image_style_controls();
		$this->register_label_style_controls();
		$this->register_actions_style_controls();
		$this->register_title_style_controls();
		$this->register_category_style_controls();
		$this->register_rating_style_controls();
		$this->register_stock_style_controls();
		$this->register_price_style_controls();
		$this->register_swatch_style_controls();
		$this->register_button_style_controls();
	}

	private function register_card_content_controls() {
		$this->start_controls_section( 'section_card', [ 'label' => 'Card' ] );

		$this->add_control( 'gallery', [
			'label'       => 'Image Gallery on Hover',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Moving across the image (or the arrows) shows the product gallery images.',
		] );
		$this->add_control( 'gallery_max', [
			'label'     => 'Max Images',
			'type'      => Controls::NUMBER,
			'inline'    => true,
			'default'   => 4,
			'min'       => 2,
			'max'       => 8,
			'condition' => [ 'gallery' => 'yes' ],
		] );

		$this->add_control( 'labels_heading', [ 'label' => 'Labels', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'label_sale', [
			'label'   => 'Sale',
			'type'    => Controls::SELECT,
			'inline'  => true,
			'default' => 'percent',
			'options' => [ 'percent' => '-10%', 'text' => 'Text', '' => 'Hide' ],
		] );
		$this->add_control( 'label_sale_text', [
			'label'     => 'Sale Text',
			'type'      => Controls::TEXT,
			'default'   => 'Sale',
			'condition' => [ 'label_sale' => 'text' ],
		] );
		$this->add_control( 'label_hot', [
			'label'       => 'Hot (featured products)',
			'type'        => Controls::TEXT,
			'default'     => 'Hot',
			'description' => 'Empty hides it.',
		] );
		$this->add_control( 'label_new', [
			'label'       => 'New',
			'type'        => Controls::TEXT,
			'default'     => 'New',
			'description' => 'Empty hides it.',
		] );
		$this->add_control( 'label_new_tag', [
			'label'       => 'New: Product Tag',
			'type'        => Controls::TEXT,
			'default'     => 'new',
			'description' => 'Products with this tag (slug) get the New label.',
			'condition'   => [ 'label_new!' => '' ],
		] );
		$this->add_control( 'label_new_days', [
			'label'       => 'New: Published Within (days)',
			'type'        => Controls::NUMBER,
			'inline'      => true,
			'default'     => 0,
			'min'         => 0,
			'max'         => 365,
			'description' => '0 = use the tag only.',
			'condition'   => [ 'label_new!' => '' ],
		] );

		$this->add_control( 'parts_heading', [ 'label' => 'Show', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		foreach ( [
			'show_actions'  => 'Hover Buttons (view, wishlist)',
			'show_category' => 'Category',
			'show_rating'   => 'Rating',
			'show_stock'    => 'Stock',
			'show_price'    => 'Price',
			'show_swatches' => 'Colour Swatches',
			'show_cart'     => 'Add to Cart Button',
		] as $id => $label ) {
			$this->add_control( $id, [ 'label' => $label, 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		}
		$this->add_control( 'rating_empty', [
			'label'       => 'Stars Without Reviews',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Grey stars keep card heights even.',
			'condition'   => [ 'show_rating' => 'yes' ],
		] );
		$this->add_control( 'swatch_attribute', [
			'label'       => 'Swatch Attribute',
			'type'        => Controls::TEXT,
			'default'     => 'color',
			'description' => 'Variable products: the attribute whose name contains this word (color matches pa_color, "Colour", …).',
			'condition'   => [ 'show_swatches' => 'yes' ],
		] );
		$this->add_control( 'btn_icon_swap', [
			'label'       => 'Cart Icon on Hover',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'The button label slides up and a cart icon takes its place.',
			'condition'   => [ 'show_cart' => 'yes' ],
		] );
		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Selectors start with {{WRAPPER}}, so they outrank the resets in
	 * product-showcase.css and themes' global link / button styles.
	 * ------------------------------------------------------------------ */

	/** General: columns, gap. */
	private function register_general_style_controls() {
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'columns', [
			'label'          => 'Columns',
			'type'           => Controls::SELECT,
			'inline'         => true,
			'default'        => '5',
			'tablet_default' => '3',
			'mobile_default' => '2',
			'options'        => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6' ],
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-showcase__grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
		] );
		$this->add_responsive_control( 'gap', [
			'label'          => 'Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px', 'rem' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'        => self::px( 20 ),
			'mobile_default' => self::px( 10 ),
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-showcase__grid' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	private function register_card_style_controls() {
		$c = self::C;

		$this->start_controls_section( 'section_card_style', [ 'label' => 'Card', 'tab' => Controls::TAB_STYLE ] );
		$this->start_controls_tabs( 'card_tabs' );
		$this->start_controls_tab( 'card_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'card_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $c => 'background-color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::BORDER, [
			'name'     => 'card_border',
			'selector' => $c,
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'card_hover', [ 'label' => 'Hover' ] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'           => 'card_hover_shadow',
			'selector'       => $c . ':hover',
			'fields_options' => [
				'box_shadow' => [ 'default' => [ 'horizontal' => 0, 'vertical' => 0, 'blur' => 10, 'spread' => 0, 'color' => 'rgba(0, 0, 0, .15)' ] ],
			],
		] );
		$this->add_control( 'card_hover_border', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'selectors' => [ $c . ':hover' => 'border-color: {{VALUE}};' ],
		] );
		$this->add_control( 'card_lift', [
			'label'      => 'Lift',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'selectors'  => [ $c . ':hover' => 'transform: translateY(-{{SIZE}}{{UNIT}});' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_responsive_control( 'card_padding', [
			'label'          => 'Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px', 'em' ],
			'default'        => self::dims( 15, 15, 15, 15 ),
			'mobile_default' => self::dims( 10, 10, 10, 10 ),
			'separator'      => 'before',
			'selectors'      => [ $c => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'card_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_gap', [
			'label'      => 'Space Between Parts',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ $c . ', {{WRAPPER}} .shelfgrid-sc__body' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	private function register_image_style_controls() {
		$thumb = '{{WRAPPER}} .shelfgrid-sc__thumb';

		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'image_ratio', [
			'label'     => 'Image Ratio',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => '7/8',
			'options'   => [ '7/8' => '7:8', '1/1' => '1:1', '4/3' => '4:3', '3/4' => '3:4', 'auto' => 'Original' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-sc__media' => 'aspect-ratio: {{VALUE}};' ],
		] );
		$this->add_control( 'image_fit', [
			'label'     => 'Image Fit',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'contain',
			'options'   => [ 'contain' => 'Contain', 'cover' => 'Cover' ],
			'condition' => [ 'image_ratio!' => 'auto' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-sc__media img' => 'object-fit: {{VALUE}};' ],
		] );
		$this->add_control( 'image_bg', [
			'label'     => 'Image Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $thumb => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'image_radius', [
			'label'      => 'Image Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $thumb => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		// Gallery arrows and bars (shown while the gallery is on).
		$arrow = '{{WRAPPER}} .shelfgrid-sc__arrow';
		$this->add_control( 'gallery_style_heading', [ 'label' => 'Gallery Arrows & Bars', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'gallery' => 'yes' ] ] );
		$this->add_control( 'gallery_arrow_size', [
			'label'      => 'Arrow Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 16, 'max' => 60 ] ],
			'default'    => self::px( 30 ),
			'condition'  => [ 'gallery' => 'yes' ],
			'selectors'  => [ $arrow => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'gallery_arrow_icon', [
			'label'      => 'Arrow Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 40 ] ],
			'default'    => self::px( 16 ),
			'condition'  => [ 'gallery' => 'yes' ],
			'selectors'  => [ $arrow . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'gallery_arrow_tabs', [ 'condition' => [ 'gallery' => 'yes' ] ] );
		$this->start_controls_tab( 'gallery_arrow_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'gallery_arrow_color', [
			'label'     => 'Arrow',
			'type'      => Controls::COLOR,
			'default'   => '#333333',
			'condition' => [ 'gallery' => 'yes' ],
			'selectors' => [ $arrow => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'gallery_arrow_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'gallery_arrow_hover_color', [
			'label'     => 'Arrow',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'condition' => [ 'gallery' => 'yes' ],
			'selectors' => [ $arrow . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'bars_color', [
			'label'     => 'Gallery Bars',
			'type'      => Controls::COLOR,
			'default'   => '#242424',
			'condition' => [ 'gallery' => 'yes' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-sc__bars span' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'bars_height', [
			'label'      => 'Bar Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 10 ] ],
			'default'    => self::px( 4 ),
			'condition'  => [ 'gallery' => 'yes' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-sc__bars span' => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	private function register_label_style_controls() {
		$label = '{{WRAPPER}} .shelfgrid-sc__label';

		$this->start_controls_section( 'section_label_style', [ 'label' => 'Labels', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'labels_offset', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 7 ),
			'description' => 'From the top left corner of the image.',
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-sc__labels' => 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'labels_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-sc__labels' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'label_typography', $label, [
			'font_size'      => [ 'default' => self::px( 12 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'line_height'    => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		foreach ( [ 'sale' => [ 'Sale', self::ACCENT ], 'hot' => [ 'Hot', self::RED ], 'new' => [ 'New', '#438e44' ] ] as $key => list( $name, $bg ) ) {
			$this->add_control( 'label_' . $key . '_bg', [
				'label'     => $name . ' Background',
				'type'      => Controls::COLOR,
				'default'   => $bg,
				'separator' => 'sale' === $key ? 'before' : '',
				'selectors' => [ '{{WRAPPER}} .shelfgrid-sc__label--' . $key => 'background-color: {{VALUE}};' ],
			] );
			$this->add_control( 'label_' . $key . '_color', [
				'label'     => $name . ' Text',
				'type'      => Controls::COLOR,
				'default'   => '#ffffff',
				'selectors' => [ '{{WRAPPER}} .shelfgrid-sc__label--' . $key => 'color: {{VALUE}};' ],
			] );
		}
		$this->add_control( 'label_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 12 ),
			'separator'  => 'before',
			'selectors'  => [ $label => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'label_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 5, 10, 5, 10 ),
			'selectors'  => [ $label => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	private function register_actions_style_controls() {
		$box    = '{{WRAPPER}} .shelfgrid-sc__actions';
		$action = '{{WRAPPER}} .shelfgrid-sc__action';

		$this->start_controls_section( 'section_actions_style', [ 'label' => 'Hover Buttons', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_actions' => 'yes' ] ] );
		$this->add_control( 'actions_offset', [
			'label'       => 'Offset',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'     => self::px( 10 ),
			'description' => 'From the top right corner of the image.',
			'selectors'   => [ $box => 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'actions_width', [
			'label'      => 'Box Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 80 ] ],
			'default'    => self::px( 50 ),
			'selectors'  => [ $box => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'action_height', [
			'label'      => 'Button Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 80 ] ],
			'default'    => self::px( 45 ),
			'selectors'  => [ $action => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'action_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 40 ] ],
			'default'    => self::px( 20 ),
			'selectors'  => [ $action . ' svg, ' . $action . '--wishlist i' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', $action . '--wishlist i' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'actions_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'separator' => 'before',
			'selectors' => [ $box => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'actions_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $box => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'actions_shadow', [
			'label'       => 'Shadow',
			'type'        => Controls::COLOR,
			'default'     => 'rgba(0, 0, 0, .1)',
			'description' => 'A 1px drop shadow in this colour. Empty removes it.',
			'selectors'   => [ $box => 'box-shadow: 1px 1px 1px {{VALUE}};' ],
		] );
		$this->start_controls_tabs( 'actions_tabs' );
		$this->start_controls_tab( 'actions_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'actions_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#333333',
			'selectors' => [ $action => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'actions_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'actions_hover_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $action . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	private function register_title_style_controls() {
		$title = '{{WRAPPER}} .shelfgrid-sc__title';

		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'title_typography', $title, [
			'font_family' => [ 'default' => self::HEAD_FONT ],
			'font_size'   => [ 'default' => self::px( 15 ) ],
			'font_weight' => [ 'default' => '500' ],
			'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'title_lines', [
			'label'       => 'Line Clamp',
			'type'        => Controls::NUMBER,
			'inline'      => true,
			'default'     => 1,
			'min'         => 1,
			'max'         => 4,
			'description' => 'Longer titles are cut after this many lines with "…".',
			'selectors'   => [ $title . ' a' => '-webkit-line-clamp: {{VALUE}}; line-clamp: {{VALUE}};' ],
		] );
		$this->start_controls_tabs( 'title_tabs' );
		$this->start_controls_tab( 'title_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'title_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $title . ' a' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'title_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'title_hover_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $title . ' a:hover' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	private function register_category_style_controls() {
		$cats = '{{WRAPPER}} .shelfgrid-sc__cats';

		$this->start_controls_section( 'section_category_style', [ 'label' => 'Category', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_category' => 'yes' ] ] );
		$this->add_part_typography( 'cat_typography', $cats, [
			'font_size'   => [ 'default' => self::px( 14 ) ],
			'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
		] );
		$this->start_controls_tabs( 'cat_tabs' );
		$this->start_controls_tab( 'cat_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'cat_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#a5a5a5',
			'selectors' => [ $cats . ', ' . $cats . ' a' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cat_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'cat_hover_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#333333',
			'selectors' => [ $cats . ' a:hover' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	private function register_rating_style_controls() {
		$this->start_controls_section( 'section_rating_style', [ 'label' => 'Rating', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_rating' => 'yes' ] ] );
		$this->add_control( 'star_size', [
			'label'      => 'Star Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 30 ] ],
			'default'    => self::px( 15 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-sc__rating svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'star_gap', [
			'label'      => 'Space Between Stars',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 10 ] ],
			'default'    => self::px( 2 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-sc__stars-off, {{WRAPPER}} .shelfgrid-sc__stars-on' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'star_color', [
			'label'     => 'Star Color',
			'type'      => Controls::COLOR,
			'default'   => '#eabe12',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-sc__stars-on svg' => 'fill: {{VALUE}};' ],
		] );
		$this->add_control( 'star_empty_color', [
			'label'     => 'Empty Star Color',
			'type'      => Controls::COLOR,
			'default'   => '#bbbbbb',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-sc__stars-off svg' => 'fill: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	private function register_stock_style_controls() {
		$stock = '{{WRAPPER}} .shelfgrid-sc__stock';

		$this->start_controls_section( 'section_stock_style', [ 'label' => 'Stock', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_stock' => 'yes' ] ] );
		$this->add_part_typography( 'stock_typography', $stock, [
			'font_size'   => [ 'default' => self::px( 15 ) ],
			'font_weight' => [ 'default' => '600' ],
			'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'stock_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 30 ] ],
			'default'    => self::px( 15 ),
			'selectors'  => [ $stock . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'stock_gap', [
			'label'      => 'Icon Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 5 ),
			'selectors'  => [ $stock => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'stock_color', [
			'label'     => 'In Stock Text',
			'type'      => Controls::COLOR,
			'default'   => '#333333',
			'separator' => 'before',
			'selectors' => [ $stock => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'stock_icon_color', [
			'label'     => 'In Stock Icon',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $stock . ' svg' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'stock_out_color', [
			'label'     => 'Out of Stock',
			'type'      => Controls::COLOR,
			'default'   => self::RED,
			'selectors' => [ $stock . '.is-out-of-stock, ' . $stock . '.is-out-of-stock svg' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	private function register_price_style_controls() {
		$price = '{{WRAPPER}} .shelfgrid-sc__price';

		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_price' => 'yes' ] ] );
		$this->add_part_typography( 'price_typography', $price . ' .price', [
			'font_size'   => [ 'default' => self::px( 15 ) ],
			'font_weight' => [ 'default' => '600' ],
			'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'price_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $price . ' .price, ' . $price . ' ins' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_color', [
			'label'     => 'Old Price',
			'type'      => Controls::COLOR,
			'default'   => '#bbbbbb',
			'selectors' => [ $price . ' del' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_size', [
			'label'       => 'Old Price Size',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'em', 'px' ],
			'range'       => [ 'em' => [ 'min' => 0.5, 'max' => 1.5, 'step' => 0.05 ], 'px' => [ 'min' => 8, 'max' => 30 ] ],
			'default'     => [ 'size' => 0.9, 'unit' => 'em' ],
			'description' => 'Set in normal weight.',
			'selectors'   => [ $price . ' del' => 'font-size: {{SIZE}}{{UNIT}}; font-weight: 400;' ],
		] );
		$this->add_control( 'price_row_gap', [
			'label'       => 'Gap to Swatches',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'     => self::px( 12 ),
			'separator'   => 'before',
			'selectors'   => [ $price => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	private function register_swatch_style_controls() {
		$swatch = '{{WRAPPER}} .shelfgrid-sc__swatch';

		$this->start_controls_section( 'section_swatch_style', [ 'label' => 'Colour Swatches', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_swatches' => 'yes' ] ] );
		$this->add_control( 'swatch_size', [
			'label'      => 'Swatch Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 40 ] ],
			'default'    => self::px( 20 ),
			'selectors'  => [ $swatch => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'swatch_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 50 ], 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ $swatch => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'swatch_border_color', [
			'label'     => 'Ring',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0, 0, 0, .075)',
			'selectors' => [ $swatch => 'border: 1px solid {{VALUE}};' ],
		] );
		$this->add_control( 'swatch_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-sc__swatches' => 'gap: 5px {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'swatch_more_heading', [ 'label' => '"+3" More', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_part_typography( 'swatch_more_typography', '{{WRAPPER}} .shelfgrid-sc__swatch-more', [
			'font_size'   => [ 'default' => self::px( 12 ) ],
			'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'swatch_more_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#999999',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-sc__swatch-more' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	private function register_button_style_controls() {
		$b = '{{WRAPPER}} .shelfgrid-sc__btn';

		$this->start_controls_section( 'section_button_style', [ 'label' => 'Add to Cart', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes' ] ] );
		$this->add_part_typography( 'btn_typography', $b, [
			'font_size'      => [ 'default' => self::px( 13 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'line_height'    => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'capitalize' ],
		] );
		$this->start_controls_tabs( 'btn_tabs' );
		$this->start_controls_tab( 'btn_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'btn_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $b => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $b => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'btn_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'btn_hover_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'selectors' => [ $b . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_hover_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $b . ':hover' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_hover_shade', [
			'label'       => 'Shade',
			'type'        => Controls::COLOR,
			'default'     => 'rgba(0, 0, 0, .1)',
			'description' => 'Darkens the button on hover. Empty turns it off.',
			'selectors'   => [ $b . ':hover' => 'box-shadow: inset 0 0 200px {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'btn_added', [ 'label' => 'Added' ] );
		$this->add_part_typography( 'added_typography', '{{WRAPPER}} .shelfgrid-sc__cart .added_to_cart', [
			'font_size' => [ 'default' => self::px( 13 ) ],
		] );
		$this->add_control( 'added_color', [
			'label'       => '"View cart" Link',
			'type'        => Controls::COLOR,
			'default'     => self::ACCENT,
			'description' => 'The link WooCommerce adds under the button.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-sc__cart .added_to_cart' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'added_spacing', [
			'label'      => 'Spacing Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-sc__cart .added_to_cart' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'btn_height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 28, 'max' => 70 ] ],
			'default'    => self::px( 42 ),
			'separator'  => 'before',
			'selectors'  => [ $b => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'btn_padding', [
			'label'      => 'Side Padding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 15 ),
			'selectors'  => [ $b => 'padding: 0 {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'btn_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 5 ),
			'selectors'  => [ $b => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'btn_icon_size', [
			'label'      => 'Cart Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 40 ] ],
			'default'    => self::px( 20 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-sc__btn-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Card parts (view.php).
	 * ------------------------------------------------------------------ */

	/** @return int Rounded discount percentage. */
	/** @return string The card kit's AJAX box opening tags (Product_Query::kit_box_open()). */
	public function showcase_box_open() {
		return $this->kit_box_open();
	}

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

	/** @return string Labels (escaped). */
	public function labels_html( \WC_Product $product, array $s ) {
		$out = '';
		if ( $s['label_sale'] && $product->is_on_sale() ) {
			$pct  = 'percent' === $s['label_sale'] ? $this->sale_percent( $product ) : 0;
			$text = $pct ? '-' . $pct . '%' : ( 'text' === $s['label_sale'] ? $s['label_sale_text'] : __( 'Sale!', 'shelfgrid' ) );
			$out .= '<span class="shelfgrid-sc__label shelfgrid-sc__label--sale">' . esc_html( $text ) . '</span>';
		}
		if ( '' !== $s['label_hot'] && $product->is_featured() ) {
			$out .= '<span class="shelfgrid-sc__label shelfgrid-sc__label--hot">' . esc_html( $s['label_hot'] ) . '</span>';
		}
		if ( '' !== $s['label_new'] && $this->is_new( $product, $s ) ) {
			$out .= '<span class="shelfgrid-sc__label shelfgrid-sc__label--new">' . esc_html( $s['label_new'] ) . '</span>';
		}
		return $out ? '<div class="shelfgrid-sc__labels shelfgrid-d-flex">' . $out . '</div>' : '';
	}

	/** @return bool Tagged with the New tag, or published within the New days. */
	private function is_new( \WC_Product $product, array $s ) {
		$tag = sanitize_title( (string) $s['label_new_tag'] );
		if ( $tag && has_term( $tag, 'product_tag', $product->get_id() ) ) {
			return true;
		}
		$days    = (int) $s['label_new_days'];
		$created = $product->get_date_created();
		return $days > 0 && $created && $created->getTimestamp() > time() - $days * DAY_IN_SECONDS;
	}

	/** @return string Hover button box (escaped). */
	public function actions_html( \WC_Product $product, array $s ) {
		if ( 'yes' !== $s['show_actions'] ) {
			return '';
		}
		$out = sprintf(
			'<a class="shelfgrid-sc__action shelfgrid-d-flex shelfgrid-sc__action--view" href="%s" aria-label="%s"%s>%s</a>',
			esc_url( $product->get_permalink() ),
			/* translators: %s: product name. */
			esc_attr( sprintf( __( 'Quick view: %s', 'shelfgrid' ), $product->get_name() ) ),
			\shelfgrid_qv_attrs( $product->get_id() ),
			self::ICON_EYE
		);
		if ( function_exists( 'YITH_WCWL' ) ) {
			$out .= '<div class="shelfgrid-sc__action shelfgrid-d-flex shelfgrid-sc__action--wishlist">' . do_shortcode( '[yith_wcwl_add_to_wishlist product_id="' . (int) $product->get_id() . '" label="" browse_wishlist_text="" already_in_wishslist_text="" product_added_text=""]' ) . '</div>';
		}
		$out = apply_filters( 'shelfgrid/product_showcase/actions_html', $out, $product, $s );
		return $out ? '<div class="shelfgrid-sc__actions shelfgrid-d-flex">' . $out . '</div>' : '';
	}

	/** @return string "✓ In stock" line (escaped). */
	public function stock_html( \WC_Product $product ) {
		$in    = $product->is_in_stock();
		$avail = $product->get_availability();
		$text  = $avail['availability'] ?: ( $in ? __( 'In stock', 'shelfgrid' ) : __( 'Out of stock', 'shelfgrid' ) );
		return '<p class="shelfgrid-sc__stock shelfgrid-d-flex ' . ( $in ? 'is-in-stock' : 'is-out-of-stock' ) . '">' . ( $in ? self::ICON_CHECK : self::ICON_X ) . esc_html( wp_strip_all_tags( $text ) ) . '</p>';
	}

	/** @return string Five stars (escaped), '' when hidden. */
	public function rating_html( \WC_Product $product, array $s ) {
		$average = (float) $product->get_average_rating();
		if ( ! $product->get_rating_count() && 'yes' !== $s['rating_empty'] ) {
			return '';
		}
		$row = str_repeat( self::ICON_STAR, 5 );
		/* translators: %s: average rating. */
		$label = sprintf( __( 'Rated %s out of 5', 'shelfgrid' ), number_format( $average, 2 ) );
		return '<div class="shelfgrid-sc__rating shelfgrid-d-inline-flex" role="img" aria-label="' . esc_attr( $label ) . '"><span class="shelfgrid-sc__stars-off shelfgrid-d-inline-flex">' . $row . '</span><span class="shelfgrid-sc__stars-on shelfgrid-d-inline-flex" style="width:' . esc_attr( round( $average / 5 * 100, 1 ) ) . '%">' . $row . '</span></div>';
	}

	/**
	 * Colour swatches of a variable product: values of the first attribute whose name contains
	 * the Swatch Attribute word. A term's `color` / `swatch_color` meta wins; otherwise the value
	 * itself is used as a CSS colour name.
	 *
	 * @return string Escaped markup.
	 */
	public function swatches_html( \WC_Product $product, array $s ) {
		if ( 'yes' !== $s['show_swatches'] || ! $product->is_type( 'variable' ) ) {
			return '';
		}
		$word = strtolower( trim( (string) $s['swatch_attribute'] ) );
		if ( '' === $word ) {
			return '';
		}
		foreach ( $product->get_attributes() as $attr ) {
			if ( ! $attr instanceof \WC_Product_Attribute || ! $attr->get_variation() ) {
				continue;
			}
			$name = strtolower( wc_attribute_label( $attr->get_name(), $product ) . ' ' . $attr->get_name() );
			if ( false === strpos( $name, $word ) && false === strpos( str_replace( 'colour', 'color', $name ), $word ) ) {
				continue;
			}
			$values = [];
			if ( $attr->is_taxonomy() ) {
				foreach ( $attr->get_terms() ?: [] as $term ) {
					$color    = get_term_meta( $term->term_id, 'color', true ) ?: get_term_meta( $term->term_id, 'swatch_color', true );
					$values[] = [ $term->name, $color ?: $term->slug ];
				}
			} else {
				foreach ( $attr->get_options() as $option ) {
					$values[] = [ $option, $option ];
				}
			}
			$out = '';
			foreach ( array_slice( $values, 0, 4 ) as list( $label, $color ) ) {
				$color = strtolower( preg_replace( '/[^#a-zA-Z0-9]/', '', (string) $color ) );
				$out  .= '<span class="shelfgrid-sc__swatch" title="' . esc_attr( $label ) . '" style="background-color:' . esc_attr( $color ) . '"><span class="screen-reader-text">' . esc_html( $label ) . '</span></span>';
			}
			if ( count( $values ) > 4 ) {
				$out .= '<span class="shelfgrid-sc__swatch-more">+' . ( count( $values ) - 4 ) . '</span>';
			}
			return $out ? '<div class="shelfgrid-sc__swatches shelfgrid-d-flex">' . $out . '</div>' : '';
		}
		return '';
	}

	/**
	 * WooCommerce's loop add-to-cart link (same classes and data, so wc-add-to-cart.js runs the
	 * AJAX add), full width, with the cart icon that replaces the label on hover.
	 *
	 * @return string Escaped markup.
	 */
	public function cart_html( \WC_Product $product, array $s ) {
		if ( 'yes' !== $s['show_cart'] ) {
			return '';
		}
		$ajax    = $product->is_purchasable() && $product->is_in_stock();
		$classes = [
			'button',
			'shelfgrid-sc__btn',
			'yes' === $s['btn_icon_swap'] ? 'has-icon-swap' : '',
			'product_type_' . $product->get_type(),
			$ajax ? 'add_to_cart_button' : '',
			$ajax && $product->supports( 'ajax_add_to_cart' ) ? 'ajax_add_to_cart' : '',
		];
		return sprintf(
			'<div class="shelfgrid-sc__cart"><a href="%1$s" data-quantity="1" data-product_id="%2$d" data-product_sku="%3$s" class="%4$s" aria-label="%5$s" rel="nofollow" data-success_message="%6$s"><span class="shelfgrid-sc__btn-text">%7$s</span><span class="shelfgrid-sc__btn-icon shelfgrid-d-flex" aria-hidden="true">%8$s</span></a></div>',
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

	/* ---------------------------------------------------------------------
	 * Icons.
	 * ------------------------------------------------------------------ */

	const ICON_STAR    = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 .587l3.668 7.568L24 9.75l-6 6.1 1.415 8.333L12 18.9l-7.415 5.283L6 15.85l-6-6.1 8.332-1.595L12 .587z"/></svg>';
	const ICON_EYE     = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>';
	const ICON_CHECK   = '<svg class="shelfgrid-sc__icon-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg>';
	const ICON_X       = '<svg class="shelfgrid-sc__icon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M18 6 6 18M6 6l12 12"/></svg>';
	const ICON_CART    = '<svg class="shelfgrid-sc__icon-cart" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2.5 3h2.6l2.4 11.6a1.6 1.6 0 0 0 1.6 1.3h8.9a1.6 1.6 0 0 0 1.6-1.2L21.5 7H6"/></svg>';
	const ICON_CHEVRON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 6 6 6-6 6"/></svg>';
	const ICON_PREV    = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m15 6-6 6 6 6"/></svg>';
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Showcase_Block() );
	}
);
