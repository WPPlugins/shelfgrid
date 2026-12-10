<?php
/**
 * Order list rows shared by Account Dashboard (recent orders) and Account Orders: the markup
 * (order_rows_html()), the structural stylesheet (assets/css/account-orders.css, handle
 * shelfgrid-account-orders) and the Style controls for rows, status badges and order buttons.
 * Used with Part_Style_Controls (px(), dims()).
 *
 * Markup:
 *   <div class="shelfgrid-orders">
 *     <div class="shelfgrid-orders__row shelfgrid-d-grid shelfgrid-orders__row--head"> (optional) column titles
 *     <div class="shelfgrid-orders__row shelfgrid-d-grid">
 *       a.__num | span.__date | span.__status.__status--{status} | span.__total | span.__actions > a.__btn.__btn--{action}
 *
 * Every row is a grid whose areas (num, date, status, total, actions) the Layout control sets
 * per device: Table (one line) or Compact (number + status, date + total, buttons).
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Account_Order_Controls {

	/** Order status → badge colour default. */
	protected static function order_status_colors() {
		return [
			'completed'  => [ 'Completed', '#16a34a' ],
			'processing' => [ 'Processing', '#2563eb' ],
			'on-hold'    => [ 'On Hold', '#d97706' ],
			'pending'    => [ 'Pending Payment', '#d97706' ],
			'cancelled'  => [ 'Cancelled', '#dc2626' ],
			'failed'     => [ 'Failed', '#dc2626' ],
			'refunded'   => [ 'Refunded', '#6b7280' ],
		];
	}

	protected static function register_order_list_style() {
		if ( ! wp_style_is( 'shelfgrid-account-orders', 'registered' ) ) {
			wp_register_style( 'shelfgrid-account-orders', SHELFGRID_ACCOUNT_URL . 'assets/css/account-orders.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION . '.' . filemtime( SHELFGRID_ACCOUNT_PATH . 'assets/css/account-orders.css' ) );
		}
	}

	/**
	 * Rows of orders.
	 *
	 * @param \WC_Order[] $orders      Orders.
	 * @param bool        $all_actions Every WooCommerce action (Pay, View, Cancel…); false: View only.
	 * @param bool        $head        A row of column titles first.
	 */
	public static function order_rows_html( array $orders, $all_actions = true, $head = false ) {
		$html = '<div class="shelfgrid-orders">';
		if ( $head ) {
			$html .= '<div class="shelfgrid-orders__row shelfgrid-d-grid shelfgrid-orders__row--head" aria-hidden="true">'
				. '<span class="shelfgrid-orders__num">' . esc_html__( 'Order', 'shelfgrid' ) . '</span>'
				. '<span class="shelfgrid-orders__date">' . esc_html__( 'Date', 'shelfgrid' ) . '</span>'
				. '<span class="shelfgrid-orders__status">' . esc_html__( 'Status', 'shelfgrid' ) . '</span>'
				. '<span class="shelfgrid-orders__total">' . esc_html__( 'Total', 'shelfgrid' ) . '</span>'
				. '<span class="shelfgrid-orders__actions shelfgrid-d-flex"></span></div>';
		}
		foreach ( $orders as $order ) {
			if ( ! $order instanceof \WC_Order ) {
				continue;
			}
			$status  = $order->get_status();
			$date    = $order->get_date_created();
			$count   = $order->get_item_count() - $order->get_item_count_refunded();
			$actions = $all_actions ? wc_get_account_orders_actions( $order ) : [ 'view' => [ 'url' => $order->get_view_order_url(), 'name' => __( 'View', 'shelfgrid' ) ] ];
			$buttons = '';
			foreach ( $actions as $key => $action ) {
				$buttons .= sprintf(
					'<a class="shelfgrid-orders__btn shelfgrid-d-inline-block shelfgrid-orders__btn--%1$s" href="%2$s" aria-label="%3$s">%4$s</a>',
					esc_attr( sanitize_html_class( $key ) ),
					esc_url( $action['url'] ),
					/* translators: 1: action, 2: order number */
					esc_attr( $action['aria-label'] ?? sprintf( __( '%1$s order number %2$s', 'shelfgrid' ), $action['name'], $order->get_order_number() ) ),
					esc_html( $action['name'] )
				);
			}
			$html .= sprintf(
				'<div class="shelfgrid-orders__row shelfgrid-d-grid"><a class="shelfgrid-orders__num" href="%1$s">#%2$s</a><span class="shelfgrid-orders__date">%3$s</span><span class="shelfgrid-orders__status shelfgrid-orders__status--%4$s">%5$s</span><span class="shelfgrid-orders__total">%6$s <small>%7$s</small></span><span class="shelfgrid-orders__actions shelfgrid-d-flex">%8$s</span></div>',
				esc_url( $order->get_view_order_url() ),
				esc_html( $order->get_order_number() ),
				$date ? '<time datetime="' . esc_attr( $date->date( 'c' ) ) . '">' . esc_html( wc_format_datetime( $date ) ) . '</time>' : '',
				esc_attr( sanitize_html_class( $status ) ),
				esc_html( wc_get_order_status_name( $status ) ),
				wp_kses_post( $order->get_formatted_order_total() ),
				/* translators: %s: item count */
				esc_html( sprintf( _n( '%s item', '%s items', $count, 'shelfgrid' ), number_format_i18n( $count ) ) ),
				$buttons
			);
		}
		return $html . '</div>';
	}

	/**
	 * Style sections "Order Rows", "Status Badges" and "Order Buttons".
	 *
	 * @param bool $head Also the column titles row controls.
	 */
	protected function register_order_list_controls( $head = false ) {
		$list = '{{WRAPPER}} .shelfgrid-orders';
		$row  = $list . ' .shelfgrid-orders__row';
		$body = $row . ':not(.shelfgrid-orders__row--head)';
		$hd   = $list . ' .shelfgrid-orders__row--head';
		$num  = $body . ' .shelfgrid-orders__num';

		/* Rows --------------------------------------------------------------- */
		$this->start_controls_section( 'section_order_rows_style', [ 'label' => 'Order Rows', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'order_layout', [
			'label'                => 'Layout',
			'type'                 => Controls::SELECT,
			'default'              => 'table',
			'mobile_default'       => 'compact',
			'options'              => [ 'table' => 'Table (one line)', 'compact' => 'Compact (three lines)' ],
			'selectors_dictionary' => [
				'table'   => 'grid-template-columns: minmax(70px, .7fr) minmax(0, 1.2fr) minmax(0, 1fr) minmax(0, 1.2fr) minmax(0, 1fr); grid-template-areas: "num date status total actions"',
				'compact' => 'grid-template-columns: minmax(0, 1fr) auto; grid-template-areas: "num status" "date total" "actions actions"',
			],
			'selectors'            => [ $row => '{{VALUE}};' ],
		] );
		$this->add_responsive_control( 'order_col_gap', [
			'label'      => 'Space Between Columns',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $row => 'column-gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'row_typography',
			'label'          => 'Row Typography',
			'selector'       => $body,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ] ],
		] );
		$this->add_control( 'row_color', [
			'label'     => 'Row Text Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $body => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'number_color', [
			'label'     => 'Order Number Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:primary',
			'selectors' => [ $num => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'row_padding', [
			'label'      => 'Row Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 14, 0, 14, 0 ),
			'selectors'  => [ $row => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'row_divider', [
			'label'     => 'Row Divider',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 10%, transparent)',
			'selectors' => [ $row . ' + .shelfgrid-orders__row' => 'border-top: 1px solid {{VALUE}};' ],
		] );
		if ( $head ) {
			$this->add_control( 'head_heading', [ 'label' => 'Column Titles', 'type' => Controls::HEADING, 'separator' => 'before' ] );
			$this->add_responsive_control( 'head_display', [
				'label'                => 'Show',
				'type'                 => Controls::SELECT,
				'default'              => 'show',
				'mobile_default'       => 'hide',
				'options'              => [ 'show' => 'Show', 'hide' => 'Hide' ],
				'description'          => 'Hidden on mobile by default, where rows use the Compact layout.',
				'selectors_dictionary' => [ 'show' => 'display: grid', 'hide' => 'display: none' ],
				'selectors'            => [ $hd => '{{VALUE}};' ],
			] );
			$this->add_group_control( Group_Controls::TYPOGRAPHY, [
				'name'           => 'head_typography',
				'selector'       => $hd,
				'fields_options' => [
					'font_size'      => [ 'default' => self::px( 12 ) ],
					'font_weight'    => [ 'default' => '600' ],
					'text_transform' => [ 'default' => 'uppercase' ],
					'letter_spacing' => [ 'default' => self::px( 0.6 ) ],
				],
			] );
			$this->add_control( 'head_color', [
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'default'   => 'color-mix(in srgb, currentColor 60%, transparent)',
				'selectors' => [ $hd => 'color: {{VALUE}};' ],
			] );
			$this->add_responsive_control( 'head_padding', [
				'label'      => 'Padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => [ 'px' ],
				'default'    => self::dims( 0, 0, 10, 0 ),
				'selectors'  => [ $hd => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			] );
		}
		$this->end_controls_section();

		/* Badges ------------------------------------------------------------- */
		$badge = $body . ' .shelfgrid-orders__status';
		$this->start_controls_section( 'section_order_badges_style', [ 'label' => 'Status Badges', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'badge_typography',
			'selector'       => $badge,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 12 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'badge_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 4, 10, 4, 10 ),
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
		$first = true;
		foreach ( self::order_status_colors() as $status => [ $label, $color ] ) {
			$this->add_control( 'badge_' . str_replace( '-', '_', $status ), [
				'label'       => $label,
				'type'        => Controls::COLOR,
				'default'     => $color,
				'separator'   => $first ? 'before' : '',
				'description' => $first ? 'Text colour; the background is a light tint of it.' : '',
				'selectors'   => [ $badge . '--' . $status => 'color: {{VALUE}}; background-color: color-mix(in srgb, {{VALUE}} 12%, transparent);' ],
			] );
			$first = false;
		}
		$this->end_controls_section();

		/* Buttons ------------------------------------------------------------ */
		$btn = $body . ' .shelfgrid-orders__btn';
		$this->start_controls_section( 'section_order_buttons_style', [ 'label' => 'Order Buttons', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'view_typography',
			'selector'       => $btn,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 13 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'view_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 7, 14, 7, 14 ),
			'selectors'  => [ $btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'view_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'view_gap', [
			'label'      => 'Space Between Buttons',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $body . ' .shelfgrid-orders__actions' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'view_states' );
		$this->start_controls_tab( 'view_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'view_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => 'global:primary', 'selectors' => [ $btn => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'view_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'color-mix(in srgb, currentColor 10%, transparent)', 'selectors' => [ $btn => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'view_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'view_hover_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $btn . ':hover' => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'view_hover_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'global:primary', 'selectors' => [ $btn . ':hover' => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'cancel_color', [
			'label'       => 'Cancel Button Color',
			'type'        => Controls::COLOR,
			'default'     => '#dc2626',
			'separator'   => 'before',
			'description' => 'Shown on unpaid orders. Its background is a light tint of it.',
			'selectors'   => [ $btn . '--cancel' => 'color: {{VALUE}}; background-color: color-mix(in srgb, {{VALUE}} 10%, transparent);', $btn . '--cancel:hover' => 'color: #fff; background-color: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}
}
