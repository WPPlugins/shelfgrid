<?php
/**
 * Account Orders block: the signed-in customer's orders, newest first, with every WooCommerce
 * order action (Pay, View, Cancel, and those other plugins add) and Previous / Next pages, for
 * the Orders Account Design (includes/class-account-designs.php). The page comes from the URL
 * (my-account/orders/2). The query passes through woocommerce_my_account_my_orders_query, like
 * WooCommerce's own Orders page.
 *
 * Rows, badges and buttons are shared with Account Dashboard (trait-account-order-controls.php).
 * Every look is a Style tab control default; account-orders.css holds structure only.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\General_Block_Base;
use SHELFGRID\Part_Style_Controls;
use SHELFGRID\Account_Order_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once SHELFGRID_PATH . 'includes/trait-part-style-controls.php';
require_once SHELFGRID_ACCOUNT_PATH . 'includes/trait-account-order-controls.php';

class Account_Orders_Block extends General_Block_Base {

	use Part_Style_Controls;
	use Account_Order_Controls;

	const STYLE = 'shelfgrid-account-orders-block';

	public function register_assets() {
		self::register_order_list_style();
		wp_register_style( self::STYLE, SHELFGRID_ACCOUNT_URL . 'blocks/account-orders/account-orders.css', [ 'shelfgrid-account-orders' ], SHELFGRID_VERSION . '.' . filemtime( __DIR__ . '/account-orders.css' ) );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ 'shelfgrid-account-orders', self::STYLE ] );
	}

	public function get_name() {
		return 'account-orders';
	}

	public function get_title() {
		return 'Account Orders (ShelfGrid)';
	}

	public function get_icon() {
		return 'list-view';
	}

	public function get_keywords() {
		return [ 'account', 'my account', 'orders', 'order history', 'purchases', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		/* Content ------------------------------------------------------------ */
		$this->start_controls_section( 'section_orders', [ 'label' => 'Orders' ] );
		$this->add_control( 'per_page', [
			'label'   => 'Orders per Page',
			'type'    => Controls::NUMBER,
			'min'     => 1,
			'max'     => 50,
			'default' => 10,
		] );
		$this->add_control( 'show_head', [
			'label'   => 'Column Titles',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'empty_text', [
			'label'     => 'No Orders Text',
			'type'      => Controls::TEXT,
			'default'   => 'No order has been made yet.',
			'separator' => 'before',
		] );
		$this->add_control( 'shop_text', [
			'label'       => 'Shop Button Text (no orders)',
			'type'        => Controls::TEXT,
			'default'     => 'Browse products',
			'description' => 'Empty: no button.',
		] );
		$this->add_control( 'prev_text', [
			'label'     => 'Previous Text',
			'type'      => Controls::TEXT,
			'default'   => '← Previous',
			'separator' => 'before',
		] );
		$this->add_control( 'next_text', [ 'label' => 'Next Text', 'type' => Controls::TEXT, 'default' => 'Next →' ] );
		$this->add_control( 'show_count', [
			'label'       => 'Page Count',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => '"Page 2 of 5" between the buttons.',
		] );
		$this->end_controls_section();

		$w    = '{{WRAPPER}}';
		$card = $w . ' .shelfgrid-account-orders__card';
		$nav  = $w . ' .shelfgrid-account-orders__pages';
		$page = $nav . ' .shelfgrid-account-orders__page';
		$emp  = $w . ' .shelfgrid-account-orders__empty';
		$shop = $emp . ' .shelfgrid-account-orders__shop';

		/* Card --------------------------------------------------------------- */
		$this->start_controls_section( 'section_card_style', [ 'label' => 'Card', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'card_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $card => 'background-color: {{VALUE}};' ],
		] );
		$this->add_line_border( 'card_border', $card, 'color-mix(in srgb, currentColor 12%, transparent)' );
		$this->add_control( 'card_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $card => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 20, 24, 20, 24 ),
			'selectors'  => [ $card => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [ 'name' => 'card_shadow', 'selector' => $card ] );
		$this->end_controls_section();

		$this->register_order_list_controls( true );

		/* Pagination --------------------------------------------------------- */
		$this->start_controls_section( 'section_pages_style', [ 'label' => 'Pages', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'pages_space', [
			'label'      => 'Space Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 20 ),
			'selectors'  => [ $nav => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'page_typography',
			'selector'       => $page . ', ' . $nav . ' .shelfgrid-account-orders__count',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'count_color', [
			'label'     => 'Page Count Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 60%, transparent)',
			'condition' => [ 'show_count' => 'yes' ],
			'selectors' => [ $nav . ' .shelfgrid-account-orders__count' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'page_padding', [
			'label'      => 'Button Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 9, 18, 9, 18 ),
			'selectors'  => [ $page => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'page_radius', [
			'label'      => 'Button Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $page => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'page_states' );
		$this->start_controls_tab( 'page_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'page_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => 'global:primary', 'selectors' => [ $page => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'page_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'color-mix(in srgb, currentColor 10%, transparent)', 'selectors' => [ $page => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'page_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'page_hover_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $page . ':hover' => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'page_hover_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'global:primary', 'selectors' => [ $page . ':hover' => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* No orders ---------------------------------------------------------- */
		$this->start_controls_section( 'section_empty_style', [ 'label' => 'No Orders', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'empty_typography',
			'selector'       => $emp . ' .shelfgrid-account-orders__empty-text',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 15 ) ] ],
		] );
		$this->add_control( 'empty_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $emp . ' .shelfgrid-account-orders__empty-text' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'shop_heading', [ 'label' => 'Shop Button', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'shop_typography',
			'selector'       => $shop,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'shop_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 10, 20, 10, 20 ),
			'selectors'  => [ $shop => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'shop_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $shop => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'shop_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $shop => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'shop_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'global:primary', 'selectors' => [ $shop => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'shop_hover_bg', [ 'label' => 'Hover Background', 'type' => Controls::COLOR, 'default' => 'global:secondary', 'selectors' => [ $shop . ':hover' => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Account_Orders_Block() );
	}
);
