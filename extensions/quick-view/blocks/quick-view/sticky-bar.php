<?php
/**
 * QV Sticky Add to Cart (shelfgrid/woo-qv-sticky-bar): a bar fixed to the bottom (or top) of the
 * screen with the product photo, name, price and a button. It slides in once the page's own
 * add-to-cart form has scrolled out of view above, and out again when the form comes back
 * (assets/js/qv-sticky-bar.js, IntersectionObserver; no scroll listener).
 *
 * The button drives the real form, so every product type behaves as on the page: it presses the
 * form's add-to-cart button when it is ready (a simple product, or a chosen purchasable variation),
 * otherwise it scrolls to the form so the shopper picks options. The price follows the chosen
 * variation. Product pages only: the editor shows a static preview, the Quick View popup none.
 *
 * Place it at the template's top level, not inside an animated container (a transform on an
 * ancestor would pin the "fixed" bar to that container instead of the screen).
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QV_Sticky_Bar_Block extends QV_Block {

	const BAR_STYLE  = 'shelfgrid-qv-sticky-bar';
	const BAR_SCRIPT = 'shelfgrid-qv-sticky-bar';

	public function get_name() {
		return 'qv-sticky-bar';
	}

	public function get_title() {
		return 'QV Sticky Add to Cart';
	}

	public function get_icon() {
		return 'cart';
	}

	public function get_keywords() {
		return [ 'sticky', 'add to cart', 'bar', 'fixed', 'product', 'woocommerce', 'shelfgrid' ];
	}

	public function register_assets() {
		parent::register_assets();
		if ( ! wp_style_is( self::BAR_STYLE, 'registered' ) ) {
			wp_register_style( self::BAR_STYLE, SHELFGRID_QV_URL . 'blocks/quick-view/qv-sticky-bar.css', [ self::STYLE ], SHELFGRID_VERSION );
			wp_register_script( self::BAR_SCRIPT, SHELFGRID_QV_URL . 'assets/js/qv-sticky-bar.js', [], SHELFGRID_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
		}
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::BAR_STYLE ] );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_bar', [ 'label' => 'Sticky Bar' ] );
		$this->add_control( 'bar_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Slides in when the product\'s add-to-cart form scrolls out of view. Keep this block at the top level of the template.',
		] );
		$this->add_control( 'position', [
			'label'        => 'Position',
			'type'         => Controls::CHOOSE,
			'default'      => 'bottom',
			'options'      => [ 'top' => [ 'title' => 'Top', 'icon' => 'v-align-top' ], 'bottom' => [ 'title' => 'Bottom', 'icon' => 'v-align-bottom' ] ],
			'prefix_class' => 'shelfgrid-sbar--',
		] );
		$this->add_control( 'show_thumb', [ 'label' => 'Photo', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_price', [ 'label' => 'Price', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'button_text', [
			'label'       => 'Button Text',
			'type'        => Controls::TEXT,
			'default'     => '',
			'placeholder' => 'Add to cart',
		] );
		$this->add_control( 'mobile', [
			'label'        => 'On Phones',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'compact',
			'options'      => [ 'compact' => 'Price + button', 'full' => 'Everything', 'hide' => 'Hidden' ],
			'prefix_class' => 'shelfgrid-sbar-m--',
		] );
		$this->end_controls_section();

		$bar   = '{{WRAPPER}} .shelfgrid-sbar';
		$top   = '{{WRAPPER}}.shelfgrid-sbar--top .shelfgrid-sbar';
		$inner = '{{WRAPPER}} .shelfgrid-sbar__inner';
		$btn   = '{{WRAPPER}} .shelfgrid-sbar .shelfgrid-sbar__btn';

		// General: the block's own spacing (it holds a fixed bar, so 0) and the bar's inner row.
		$this->add_general_section( 0, true, function () use ( $inner ) {
			$this->add_px( 'bar_width', 'Content Width', [ $inner => 'max-width: {{SIZE}}{{UNIT}};' ], 1140, 1600, [ 'responsive' => true, 'range' => [ 'px' => [ 'min' => 600, 'max' => 1600 ] ] ] );
			$this->add_px( 'bar_gap', 'Gap', [ $inner => 'gap: {{SIZE}}{{UNIT}};' ], 16, 40, [ 'responsive' => true, 'mobile_default' => self::px( 12 ) ] );
			// The bottom padding adds the phone's home-bar inset (0 elsewhere).
			$this->add_px( 'bar_pad_y', 'Padding Top / Bottom', [ $inner => 'padding-top: {{SIZE}}{{UNIT}}; padding-bottom: calc({{SIZE}}{{UNIT}} + env(safe-area-inset-bottom, 0px));' ], 10, 40, [ 'responsive' => true, 'mobile_default' => self::px( 8 ) ] );
			$this->add_px( 'bar_pad_x', 'Padding Left / Right', [ $inner => 'padding-left: {{SIZE}}{{UNIT}}; padding-right: {{SIZE}}{{UNIT}};' ], 20, 60, [ 'responsive' => true, 'mobile_default' => self::px( 14 ) ] );
		} );

		$this->start_controls_section( 'section_bar_style', [ 'label' => 'Bar', 'tab' => Controls::TAB_STYLE ] );
		$this->add_color( 'bar_bg', 'Background', [ $bar => 'background-color: {{VALUE}};' ], '#fff' );
		$this->add_color( 'bar_ink', 'Text', [ $bar => 'color: {{VALUE}};' ], '#111' );
		// The editor preview draws a dashed outline instead (later key, same or higher specificity).
		$this->add_color( 'bar_line', 'Border', [
			$bar                    => 'border-top: 1px solid {{VALUE}};',
			$top                    => 'border-top: 0; border-bottom: 1px solid {{VALUE}};',
			$bar . '.is-preview'    => 'border: 1px dashed {{VALUE}};',
		], 'rgba(0, 0, 0, .08)' );
		$this->add_color( 'bar_shadow', 'Shadow', [
			$bar                 => 'box-shadow: 0 -8px 30px {{VALUE}};',
			$top                 => 'box-shadow: 0 8px 30px {{VALUE}};',
			$bar . '.is-preview, ' . $top . '.is-preview' => 'box-shadow: none;',
		], 'rgba(0, 0, 0, .08)' );
		$this->end_controls_section();

		$this->start_controls_section( 'section_bar_thumb_style', [ 'label' => 'Photo', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_thumb' => 'yes' ] ] );
		$this->add_px( 'thumb_size', 'Size', [ '{{WRAPPER}} .shelfgrid-sbar__thumb' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 48, 100, [ 'condition' => [ 'show_thumb' => 'yes' ] ] );
		$this->add_px( 'thumb_radius', 'Radius', [ '{{WRAPPER}} .shelfgrid-sbar__thumb' => 'border-radius: {{SIZE}}{{UNIT}};' ], 6, 50, [ 'condition' => [ 'show_thumb' => 'yes' ] ] );
		$this->add_color( 'thumb_bg', 'Background', [ '{{WRAPPER}} .shelfgrid-sbar__thumb' => 'background-color: {{VALUE}};' ], 'rgba(0, 0, 0, .04)', [ 'condition' => [ 'show_thumb' => 'yes' ] ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_bar_title_style', [ 'label' => 'Name', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'bar_title_typography', 'selector' => '{{WRAPPER}} .shelfgrid-sbar__title', 'fields_options' => self::typo( null, 600 ) ] );
		$this->add_color( 'bar_title_color', 'Color', [ '{{WRAPPER}} .shelfgrid-sbar__title' => 'color: {{VALUE}};' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_bar_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_price' => 'yes' ] ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'bar_price_typography', 'selector' => '{{WRAPPER}} .shelfgrid-sbar__price', 'fields_options' => self::typo( null, 600 ), 'condition' => [ 'show_price' => 'yes' ] ] );
		$this->add_color( 'bar_price_color', 'Color', [ '{{WRAPPER}} .shelfgrid-sbar__price' => 'color: {{VALUE}};' ], '', [ 'condition' => [ 'show_price' => 'yes' ] ] );
		$this->add_px( 'bar_del_space', 'Old Price Spacing', [ '{{WRAPPER}} .shelfgrid-sbar__price del' => 'margin-right: {{SIZE}}{{UNIT}};' ], 6, 30, [ 'condition' => [ 'show_price' => 'yes' ] ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_bar_button', [ 'label' => 'Button', 'tab' => Controls::TAB_STYLE ] );
		// With :focus too: the stylesheet's button reset (font: inherit) also covers :focus.
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'bar_btn_typography', 'selector' => $btn . ', ' . $btn . ':focus', 'fields_options' => self::typo( null, 600, 1.2 ) ] );
		$this->add_px( 'btn_height', 'Height', [ $btn => 'min-height: {{SIZE}}{{UNIT}};' ], 44, 80 );
		$this->add_px( 'btn_padding', 'Padding Left / Right', [ $btn => 'padding: 0 {{SIZE}}{{UNIT}};' ], 26, 60 );
		$this->add_control( 'btn_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'bar_btn_tabs' );
		$this->start_controls_tab( 'bar_btn_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'btn_bg', 'Background', [ $btn => 'background-color: {{VALUE}};' ], '#111' );
		$this->add_color( 'btn_ink', 'Text', [ $btn . ', ' . $btn . ':hover, ' . $btn . ':focus' => 'color: {{VALUE}};' ], '#fff' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'bar_btn_hover', [ 'label' => 'Hover' ] );
		$this->add_color( 'btn_hover', 'Hover Background', [ $btn . ':hover' => 'background-color: {{VALUE}};' ], '#333' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	protected function render_qv( \WC_Product $product, array $s ) {
		$editor = \SHELFGRID_BC\Plugin::is_editor_preview();
		if ( wp_doing_ajax() || ( ! $editor && ! is_singular( 'product' ) && ! is_singular( 'shelfgrid_template' ) ) ) {
			return '';
		}
		if ( ! $editor ) {
			wp_enqueue_script( self::BAR_SCRIPT );
		}
		$text  = '' !== trim( (string) $s['button_text'] ) ? $s['button_text'] : $product->single_add_to_cart_text();
		$thumb = 'yes' === $s['show_thumb'] ? '<span class="shelfgrid-sbar__thumb">' . $product->get_image( 'woocommerce_gallery_thumbnail', [ 'alt' => '', 'loading' => 'lazy' ] ) . '</span>' : '';
		$price = 'yes' === $s['show_price'] ? '<span class="shelfgrid-sbar__price" data-shelfgrid-sbar-price data-default="' . esc_attr( wp_strip_all_tags( $product->get_price_html() ) ) . '">' . wp_kses_post( $product->get_price_html() ) . '</span>' : '';
		return '<div class="shelfgrid-sbar' . ( $editor ? ' is-preview' : '' ) . '" data-shelfgrid-sticky-bar aria-hidden="true">'
			. '<div class="shelfgrid-sbar__inner shelfgrid-d-flex">' . $thumb
			. '<span class="shelfgrid-sbar__title">' . esc_html( $product->get_name() ) . '</span>'
			. $price
			. '<button type="button" class="shelfgrid-sbar__btn" data-shelfgrid-sbar-btn tabindex="-1">' . esc_html( $text ) . '</button>'
			. '</div></div>';
	}
}
