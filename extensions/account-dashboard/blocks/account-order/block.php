<?php
/**
 * Order Details block: one of the signed-in customer's orders — header (number, date, status),
 * items, totals, the customer's note, billing / shipping addresses, order updates and actions
 * (Pay, Cancel, Order again, back to orders) — for the Order details Account Design
 * (includes/class-account-designs.php). The order comes from the URL (my-account/view-order/327);
 * in the editor it is the customer's latest order. Only the order's owner (view_order) sees it.
 *
 * Status badge colours are shared with the order lists (Account_Order_Controls::order_status_colors()).
 * Every look is a Style tab control default; account-order.css holds structure only.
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

class Account_Order_Block extends General_Block_Base {

	use Part_Style_Controls;
	use Account_Order_Controls;

	const STYLE = 'shelfgrid-account-order';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_ACCOUNT_URL . 'blocks/account-order/account-order.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION . '.' . filemtime( __DIR__ . '/account-order.css' ) );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'account-order';
	}

	public function get_title() {
		return 'Order Details (ShelfGrid)';
	}

	public function get_icon() {
		return 'media-spreadsheet';
	}

	public function get_keywords() {
		return [ 'account', 'my account', 'order', 'order details', 'view order', 'items', 'totals', 'woocommerce', 'shelfgrid' ];
	}

	/** The order this block shows: the one in the URL, in the editor the customer's latest. */
	public static function current_order() {
		$id = absint( \SHELFGRID\Account_Designs::endpoint_value( 'view-order' ) );
		if ( ! $id ) {
			global $wp;
			$id = absint( $wp->query_vars['view-order'] ?? 0 );
		}
		if ( ! $id && ( wp_is_serving_rest_request() || is_admin() ) ) {
			$ids = wc_get_orders( [ 'customer_id' => get_current_user_id(), 'limit' => 1, 'return' => 'ids' ] );
			$id  = $ids ? (int) $ids[0] : 0;
		}
		$order = $id ? wc_get_order( $id ) : false;
		return $order && current_user_can( 'view_order', $order->get_id() ) ? $order : false;
	}

	protected function register_controls() {
		/* Content ------------------------------------------------------------ */
		$this->start_controls_section( 'section_parts', [ 'label' => 'Order Details' ] );
		$this->add_control( 'parts_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Shows the order in the URL (My Account → Orders → View). In the editor: your latest order.',
		] );
		$this->add_control( 'show_head', [ 'label' => 'Header (number, date, status)', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_items', [ 'label' => 'Items', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_images', [ 'label' => 'Item Images', 'type' => Controls::SWITCHER, 'default' => 'yes', 'condition' => [ 'show_items' => 'yes' ] ] );
		$this->add_control( 'show_totals', [ 'label' => 'Totals', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_note', [ 'label' => 'Customer Note', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_addresses', [ 'label' => 'Addresses', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_updates', [ 'label' => 'Order Updates', 'type' => Controls::SWITCHER, 'default' => 'yes', 'description' => 'Notes the shop sent the customer.' ] );
		$this->add_control( 'show_actions', [ 'label' => 'Buttons', 'type' => Controls::SWITCHER, 'default' => 'yes', 'description' => 'Pay / Cancel when unpaid, Order again when completed, and the back link.' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_texts', [ 'label' => 'Texts' ] );
		$this->add_control( 'items_title', [ 'label' => 'Items Title', 'type' => Controls::TEXT, 'default' => 'Items' ] );
		$this->add_control( 'note_title', [ 'label' => 'Note Title', 'type' => Controls::TEXT, 'default' => 'Your note' ] );
		$this->add_control( 'billing_title', [ 'label' => 'Billing Title', 'type' => Controls::TEXT, 'default' => 'Billing address' ] );
		$this->add_control( 'shipping_title', [ 'label' => 'Shipping Title', 'type' => Controls::TEXT, 'default' => 'Shipping address' ] );
		$this->add_control( 'updates_title', [ 'label' => 'Updates Title', 'type' => Controls::TEXT, 'default' => 'Order updates' ] );
		$this->add_control( 'again_text', [ 'label' => 'Order Again Text', 'type' => Controls::TEXT, 'default' => 'Order again' ] );
		$this->add_control( 'back_text', [ 'label' => 'Back Link Text', 'type' => Controls::TEXT, 'default' => '← Back to orders', 'description' => 'Empty: no link.' ] );
		$this->add_control( 'missing_text', [
			'label'       => 'Not Found Text',
			'type'        => Controls::TEXT,
			'default'     => 'This order could not be found.',
			'description' => 'When the order does not exist or is not the customer\'s.',
		] );
		$this->add_responsive_control( 'address_columns', [
			'label'          => 'Address Columns',
			'type'           => Controls::NUMBER,
			'min'            => 1,
			'max'            => 2,
			'default'        => 2,
			'mobile_default' => 1,
			'separator'      => 'before',
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-acc-ord__addresses' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
		] );
		$this->end_controls_section();

		$w      = '{{WRAPPER}}';
		$card   = $w . ' .shelfgrid-acc-ord__card';
		$stitle = $w . ' .shelfgrid-acc-ord__section-title';
		$head   = $w . ' .shelfgrid-acc-ord__head';
		$badge  = $head . ' .shelfgrid-acc-ord__status';
		$item   = $w . ' .shelfgrid-acc-ord__item';
		$tot    = $w . ' .shelfgrid-acc-ord__totals';
		$btn    = $w . ' .shelfgrid-acc-ord__btn';

		/* Cards -------------------------------------------------------------- */
		$this->start_controls_section( 'section_card_style', [ 'label' => 'Cards', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'part_gap', [
			'label'      => 'Space Between Parts',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 20 ),
			'selectors'  => [ $w => 'gap: {{SIZE}}{{UNIT}};', $w . ' .shelfgrid-acc-ord__addresses' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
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
			'default'    => self::dims( 22, 24, 22, 24 ),
			'selectors'  => [ $card => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [ 'name' => 'card_shadow', 'selector' => $card ] );
		$this->add_control( 'stitle_heading', [ 'label' => 'Card Titles', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'stitle_typography',
			'selector'       => $stitle,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 16 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'stitle_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $stitle => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'stitle_space', [
			'label'      => 'Space Below',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ $stitle => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Header ------------------------------------------------------------- */
		$this->start_controls_section( 'section_head_style', [ 'label' => 'Header', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_head' => 'yes' ] ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'number_typography',
			'label'          => 'Order Number Typography',
			'selector'       => $head . ' .shelfgrid-acc-ord__number',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 22 ) ], 'font_weight' => [ 'default' => '700' ], 'line_height' => [ 'default' => [ 'size' => 1.25, 'unit' => 'em' ] ] ],
		] );
		$this->add_control( 'number_color', [
			'label'     => 'Order Number Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $head . ' .shelfgrid-acc-ord__number' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'meta_typography',
			'label'          => 'Date Line Typography',
			'selector'       => $head . ' .shelfgrid-acc-ord__meta',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ] ],
		] );
		$this->add_control( 'meta_color', [
			'label'     => 'Date Line Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 60%, transparent)',
			'selectors' => [ $head . ' .shelfgrid-acc-ord__meta' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_heading', [ 'label' => 'Status Badge', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'badge_typography',
			'selector'       => $badge,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 13 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'badge_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 6, 14, 6, 14 ),
			'selectors'  => [ $badge => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'badge_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 20 ),
			'selectors'  => [ $badge => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		foreach ( self::order_status_colors() as $status => [ $label, $color ] ) {
			$this->add_control( 'badge_' . str_replace( '-', '_', $status ), [
				'label'     => $label,
				'type'      => Controls::COLOR,
				'default'   => $color,
				'selectors' => [ $badge . '--' . $status => 'color: {{VALUE}}; background-color: color-mix(in srgb, {{VALUE}} 12%, transparent);' ],
			] );
		}
		$this->end_controls_section();

		/* Items -------------------------------------------------------------- */
		$this->start_controls_section( 'section_items_style', [ 'label' => 'Items', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_items' => 'yes' ] ] );
		$this->add_control( 'image_size', [
			'label'      => 'Image Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 32, 'max' => 140 ] ],
			'default'    => self::px( 64 ),
			'condition'  => [ 'show_images' => 'yes' ],
			'selectors'  => [ $item . ' .shelfgrid-acc-ord__thumb' => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_radius', [
			'label'      => 'Image Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 8 ),
			'condition'  => [ 'show_images' => 'yes' ],
			'selectors'  => [ $item . ' .shelfgrid-acc-ord__thumb img' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'item_padding', [
			'label'      => 'Row Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 14, 0, 14, 0 ),
			'selectors'  => [ $item => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'item_divider', [
			'label'     => 'Row Divider',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 10%, transparent)',
			'selectors' => [ $item . ' + .shelfgrid-acc-ord__item' => 'border-top: 1px solid {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'item_name_typography',
			'label'          => 'Name Typography',
			'selector'       => $item . ' .shelfgrid-acc-ord__name',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 15 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'item_name_color', [
			'label'     => 'Name Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $item . ' .shelfgrid-acc-ord__name' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'item_name_hover', [
			'label'     => 'Name Hover Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:primary',
			'selectors' => [ $item . ' a.shelfgrid-acc-ord__name:hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'item_meta_color', [
			'label'       => 'Details Color',
			'type'        => Controls::COLOR,
			'default'     => 'color-mix(in srgb, currentColor 60%, transparent)',
			'description' => 'Quantity and options (size, colour…).',
			'selectors'   => [ $item . ' .shelfgrid-acc-ord__details' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'item_price_typography',
			'label'          => 'Price Typography',
			'selector'       => $item . ' .shelfgrid-acc-ord__line-total',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 15 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'item_price_color', [
			'label'     => 'Price Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $item . ' .shelfgrid-acc-ord__line-total' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Totals ------------------------------------------------------------- */
		$this->start_controls_section( 'section_totals_style', [ 'label' => 'Totals', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_totals' => 'yes' ] ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'totals_typography',
			'selector'       => $tot . ' .shelfgrid-acc-ord__total-row',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ] ],
		] );
		$this->add_control( 'totals_label_color', [
			'label'     => 'Label Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 65%, transparent)',
			'selectors' => [ $tot . ' .shelfgrid-acc-ord__total-label' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'totals_value_color', [
			'label'     => 'Value Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $tot . ' .shelfgrid-acc-ord__total-value' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'totals_row_gap', [
			'label'      => 'Space Between Lines',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $tot => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'totals_divider', [
			'label'     => 'Line Above Totals',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 12%, transparent)',
			'selectors' => [ $tot => 'border-top: 1px solid {{VALUE}}; padding-top: 16px; margin-top: 4px;' ],
		] );
		$this->add_control( 'grand_heading', [ 'label' => 'Order Total Line', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'grand_typography',
			'selector'       => $tot . ' .shelfgrid-acc-ord__total-row--order_total',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 17 ) ], 'font_weight' => [ 'default' => '700' ] ],
		] );
		$this->add_control( 'grand_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $tot . ' .shelfgrid-acc-ord__total-row--order_total, ' . $tot . ' .shelfgrid-acc-ord__total-row--order_total .shelfgrid-acc-ord__total-label' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Text blocks (note, addresses, updates) ----------------------------- */
		$this->start_controls_section( 'section_text_style', [ 'label' => 'Note, Addresses & Updates', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'text_typography',
			'selector'       => $w . ' .shelfgrid-acc-ord__text',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 15 ) ], 'line_height' => [ 'default' => [ 'size' => 1.6, 'unit' => 'em' ] ] ],
		] );
		$this->add_control( 'text_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $w . ' .shelfgrid-acc-ord__text' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'update_date_color', [
			'label'     => 'Update Date Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 55%, transparent)',
			'condition' => [ 'show_updates' => 'yes' ],
			'selectors' => [ $w . ' .shelfgrid-acc-ord__update-date' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'update_line', [
			'label'       => 'Update Marker Color',
			'type'        => Controls::COLOR,
			'default'     => 'global:primary',
			'condition'   => [ 'show_updates' => 'yes' ],
			'description' => 'The line beside each update.',
			'selectors'   => [ $w . ' .shelfgrid-acc-ord__update' => 'border-left: 3px solid {{VALUE}}; padding-left: 14px;' ],
		] );
		$this->end_controls_section();

		/* Buttons ------------------------------------------------------------ */
		$this->start_controls_section( 'section_button_style', [ 'label' => 'Buttons', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_actions' => 'yes' ] ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'button_typography',
			'selector'       => $btn,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'button_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 10, 20, 10, 20 ),
			'selectors'  => [ $btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'button_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'button_states' );
		$this->start_controls_tab( 'button_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'button_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $btn => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'button_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'global:primary', 'selectors' => [ $btn => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'button_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'button_hover_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $btn . ':hover' => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'button_hover_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'global:secondary', 'selectors' => [ $btn . ':hover' => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'cancel_color', [
			'label'     => 'Cancel Button Color',
			'type'      => Controls::COLOR,
			'default'   => '#dc2626',
			'separator' => 'before',
			'selectors' => [ $btn . '--cancel' => 'color: {{VALUE}}; background-color: color-mix(in srgb, {{VALUE}} 10%, transparent);', $btn . '--cancel:hover' => 'color: #fff; background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'back_color', [
			'label'     => 'Back Link Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:primary',
			'selectors' => [ $w . ' .shelfgrid-acc-ord__back' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Account_Order_Block() );
	}
);
