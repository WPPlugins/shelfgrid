<?php
/**
 * Inline Product block: one product on a single line. Image on the left, title and price in
 * the middle, a button on the right. The product picker fills the image, name, price and link;
 * each can be replaced by the block's own fields (or used without a product at all).
 *
 * Every look is a Style tab control default; inline-product.css holds structure only.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\General_Block_Base;
use SHELFGRID\Part_Style_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once SHELFGRID_PATH . 'includes/trait-part-style-controls.php';

class Inline_Product_Block extends General_Block_Base {

	use Part_Style_Controls;

	const STYLE = 'shelfgrid-inline-product';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/inline-product/inline-product.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'inline-product';
	}

	public function get_title() {
		return 'Inline Product (ShelfGrid)';
	}

	public function get_icon() {
		return 'cart';
	}

	public function get_description() {
		return 'One product on a line: image, title and price, button.';
	}

	public function get_keywords() {
		return [ 'product', 'inline', 'row', 'price', 'shop now', 'testimonial', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_product', [ 'label' => 'Product' ] );
		$this->add_control( 'product', [
			'label'       => 'Product',
			'type'        => Controls::REMOTE_SELECT,
			'endpoint'    => 'shelfgrid-products',
			'searchable'  => true,
			'description' => 'Image, name, price and link come from the product. The fields below replace them.',
		] );
		$this->add_control( 'title', [ 'label' => 'Title', 'type' => Controls::TEXT, 'default' => '', 'placeholder' => 'Product name' ] );
		$this->add_control( 'price', [
			'label'       => 'Price',
			'type'        => Controls::TEXT,
			'default'     => '',
			'placeholder' => '$270.00',
			'description' => 'Wrap an old price in <del>…</del> to strike it through.',
		] );
		$this->add_control( 'image', [
			'label'   => 'Image',
			'type'    => Controls::MEDIA,
			'default' => [ 'id' => 0, 'url' => '', 'alt' => '' ],
		] );
		$this->add_control( 'image_size', [
			'label'   => 'Image Resolution',
			'type'    => Controls::SELECT,
			'default' => 'woocommerce_thumbnail',
			'options' => [ 'thumbnail' => 'Thumbnail', 'woocommerce_thumbnail' => 'Shop thumbnail', 'medium' => 'Medium', 'large' => 'Large' ],
		] );
		$this->add_control( 'link', [ 'label' => 'Link', 'type' => Controls::URL, 'description' => 'Used when no product is chosen.' ] );
		$this->add_control( 'show_image', [ 'label' => 'Image', 'type' => Controls::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$this->add_control( 'show_price', [ 'label' => 'Price', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'button_text', [ 'label' => 'Button Text', 'type' => Controls::TEXT, 'default' => 'Shop now', 'description' => 'Empty text with an icon: an icon-only button. Neither: no button.' ] );
		$this->add_control( 'button_icon', [
			'label' => 'Button Icon',
			'type'  => Controls::ICONS,
		] );
		$this->add_control( 'button_icon_pos', [
			'label'                => 'Icon Position',
			'type'                 => Controls::CHOOSE,
			'inline'               => true,
			'toggle'               => false,
			'default'              => 'after',
			'options'              => [
				'before' => [ 'title' => 'Before', 'icon' => 'arrow-left' ],
				'after'  => [ 'title' => 'After', 'icon' => 'arrow-right' ],
			],
			'condition'            => [ 'button_icon[library]!' => '' ],
			'selectors_dictionary' => [ 'before' => 'row', 'after' => 'row-reverse' ],
			'selectors'            => [ '{{WRAPPER}} .shelfgrid-ip__btn' => 'flex-direction: {{VALUE}};' ],
		] );
		$this->add_control( 'title_tag', [
			'label'   => 'Title HTML Tag',
			'type'    => Controls::SELECT,
			'default' => 'span',
			'options' => [ 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'p' => 'p', 'span' => 'span', 'div' => 'div' ],
		] );
		$this->end_controls_section();

		$this->register_style();
	}

	private function register_style() {
		$row   = '{{WRAPPER}} .shelfgrid-ip';
		$img   = '{{WRAPPER}} .shelfgrid-ip__media';
		$title = '{{WRAPPER}} .shelfgrid-ip__title';
		$price = '{{WRAPPER}} .shelfgrid-ip__price';
		$btn   = '{{WRAPPER}} .shelfgrid-ip__btn';

		/* Layout. */
		$this->start_controls_section( 'section_layout_style', [ 'label' => 'Layout', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'gap', [
			'label'      => 'Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ $row => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'align', [
			'label'     => 'Vertical Alignment',
			'type'      => Controls::CHOOSE,
			'default'   => 'center',
			'toggle'    => false,
			'options'   => [
				'flex-start' => [ 'title' => 'Top', 'icon' => 'v-align-top' ],
				'center'     => [ 'title' => 'Middle', 'icon' => 'v-align-middle' ],
				'flex-end'   => [ 'title' => 'Bottom', 'icon' => 'v-align-bottom' ],
			],
			'selectors' => [ $row => 'align-items: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'text_min', [
			'label'       => 'Text Min Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 60, 'max' => 400 ] ],
			'default'     => self::px( 140 ),
			'description' => 'When the title and price would get narrower than this, the button moves to its own line.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-ip__body' => 'flex: 1 1 {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Row box (off by default: no background, no padding). */
		$this->start_controls_section( 'section_box_style', [ 'label' => 'Row Box', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'box_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [ $row => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'box_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors'  => [ $row => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'box_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'selectors' => [ $row => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'box_hover_bg', [ 'label' => 'Hover Background', 'type' => Controls::COLOR, 'selectors' => [ $row . ':hover' => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'box_border_color', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'selectors' => [ $row => 'border: 1px solid {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Image. */
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_image' => 'yes' ] ] );
		$this->add_responsive_control( 'image_width', [
			'label'      => 'Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 200 ] ],
			'default'    => self::px( 56 ),
			'selectors'  => [ $img => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'image_height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 240 ] ],
			'default'    => self::px( 84 ),
			'selectors'  => [ $img => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_fit', [
			'label'     => 'Fit',
			'type'      => Controls::SELECT,
			'default'   => 'cover',
			'options'   => [ 'cover' => 'Cover (crop)', 'contain' => 'Contain' ],
			'selectors' => [ $img . ' img' => 'object-fit: {{VALUE}};' ],
		] );
		$this->add_control( 'image_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $img => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#F2F2F2', 'selectors' => [ $img => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_section();

		/* Text. */
		$this->start_controls_section( 'section_text_style', [ 'label' => 'Title & Price', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'text_gap', [
			'label'      => 'Line Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ip__body' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'title_heading', [ 'label' => 'Title', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'title_typo',
			'selector'       => $title,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 16 ) ], 'font_weight' => [ 'default' => '600' ], 'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ] ],
		] );
		$this->add_control( 'title_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#111111', 'selectors' => [ $title => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'title_hover_color', [ 'label' => 'Hover Color', 'type' => Controls::COLOR, 'default' => '#555555', 'selectors' => [ '{{WRAPPER}} a.shelfgrid-ip__title:hover' => 'color: {{VALUE}};' ] ] );

		$this->add_control( 'price_heading', [ 'label' => 'Price', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_price' => 'yes' ] ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'price_typo',
			'selector'       => $price,
			'condition'      => [ 'show_price' => 'yes' ],
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 15 ) ], 'font_weight' => [ 'default' => '600' ], 'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ] ],
		] );
		$this->add_control( 'price_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#111111', 'condition' => [ 'show_price' => 'yes' ], 'selectors' => [ $price => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'sale_color', [ 'label' => 'Sale Price Color', 'type' => Controls::COLOR, 'default' => '#D0473E', 'condition' => [ 'show_price' => 'yes' ], 'selectors' => [ $price . ' ins' => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'old_color', [ 'label' => 'Old Price Color', 'type' => Controls::COLOR, 'default' => '#888888', 'condition' => [ 'show_price' => 'yes' ], 'selectors' => [ $price . ' del' => 'color: {{VALUE}}; font-weight: 400;' ] ] );
		$this->add_control( 'sale_first', [
			'label'       => 'Sale Price First',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Puts the old, struck-through price after the sale price.',
			'condition'   => [ 'show_price' => 'yes' ],
			'selectors'   => [ $price . ' del' => 'order: 1;' ],
		] );
		$this->end_controls_section();

		/* Button. */
		$this->start_controls_section( 'section_button_style', [ 'label' => 'Button', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'btn_typo',
			'selector'       => $btn,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '600' ], 'line_height' => [ 'default' => [ 'size' => 18, 'unit' => 'px' ] ] ],
		] );
		$this->add_responsive_control( 'btn_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 13, 22, 13, 22 ),
			'selectors'  => [ $btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'btn_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 999 ] ],
			'default'    => self::px( 999 ),
			'selectors'  => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'btn_border_width', [
			'label'      => 'Border Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 4 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [ $btn => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'btn_icon_size', [
			'label'       => 'Icon Size',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'em' ],
			'range'       => [ 'px' => [ 'min' => 8, 'max' => 60 ] ],
			'default'     => self::px( 16 ),
			'condition'   => [ 'button_icon[library]!' => '' ],
			'selectors'   => [ $btn . ' .shelfgrid-ip__icon' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'btn_icon_gap', [
			'label'      => 'Icon Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'condition'  => [ 'button_icon[library]!' => '' ],
			'selectors'  => [ $btn => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'btn_states' );
		$this->start_controls_tab( 'btn_state_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'btn_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => '#111111', 'selectors' => [ $btn => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'btn_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'transparent', 'selectors' => [ $btn => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'btn_border_color', [ 'label' => 'Border Color', 'type' => Controls::COLOR, 'default' => '#111111', 'selectors' => [ $btn => 'border-color: {{VALUE}};' ] ] );
		$this->add_control( 'btn_icon_color', [ 'label' => 'Icon Color', 'type' => Controls::COLOR, 'description' => 'Defaults to the text colour.', 'condition' => [ 'button_icon[library]!' => '' ], 'selectors' => [ $btn . ' .shelfgrid-ip__icon' => 'color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'btn_state_hover', [ 'label' => 'Hover' ] );
		$hover = $btn . ':hover, ' . $btn . ':focus-visible';
		$this->add_control( 'btn_hover_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => '#FFFFFF', 'selectors' => [ $hover => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'btn_hover_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#111111', 'selectors' => [ $hover => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'btn_hover_border', [ 'label' => 'Border Color', 'type' => Controls::COLOR, 'default' => '#111111', 'selectors' => [ $hover => 'border-color: {{VALUE}};' ] ] );
		$this->add_control( 'btn_icon_hover_color', [ 'label' => 'Icon Color', 'type' => Controls::COLOR, 'condition' => [ 'button_icon[library]!' => '' ], 'selectors' => [ $btn . ':hover .shelfgrid-ip__icon, ' . $btn . ':focus-visible .shelfgrid-ip__icon' => 'color: {{VALUE}};' ] ] );
		$this->add_responsive_control( 'btn_icon_shift', [ 'label' => 'Icon Hover Move', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => -10, 'max' => 10 ] ], 'description' => 'Nudges the icon sideways on hover.', 'condition' => [ 'button_icon[library]!' => '' ], 'selectors' => [ $btn . ':hover .shelfgrid-ip__icon' => 'transform: translateX({{SIZE}}{{UNIT}});' ] ] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	/**
	 * Image, name, price and link: the product's first, the block's own fields on top.
	 *
	 * @param array $s Settings.
	 * @return array{title:string,url:string,price:string,image:string}
	 */
	public function product_data( array $s ) {
		$data    = [ 'title' => '', 'url' => '', 'price' => '', 'image' => '' ];
		$size    = (string) ( $s['image_size'] ?: 'woocommerce_thumbnail' );
		$product = ( ! empty( $s['product'] ) && function_exists( 'wc_get_product' ) ) ? wc_get_product( (int) $s['product'] ) : null;
		if ( $product && $product->is_visible() ) {
			$data['title'] = $product->get_name();
			$data['url']   = $product->get_permalink();
			$data['price'] = $product->get_price_html();
			$data['image'] = $product->get_image( $size, [ 'loading' => 'lazy' ] );
		} elseif ( ! empty( $s['link']['url'] ) ) {
			$data['url'] = $s['link']['url'];
		}
		if ( '' !== trim( (string) $s['title'] ) ) {
			$data['title'] = trim( (string) $s['title'] );
		}
		if ( '' !== trim( (string) $s['price'] ) ) {
			$data['price'] = trim( (string) $s['price'] );
		}
		if ( ! empty( $s['image']['id'] ) || ! empty( $s['image']['url'] ) ) {
			$data['image'] = $this->get_image_html( (array) $s['image'], $size, [ 'loading' => 'lazy' ] );
		}
		return $data;
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Inline_Product_Block() );
	}
);
