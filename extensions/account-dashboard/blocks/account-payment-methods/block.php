<?php
/**
 * Account Payment Methods block: the customer's saved cards / accounts (WooCommerce payment
 * tokens) as rows — brand icon, "Visa ending in 4242", a Default badge, expiry and WooCommerce's
 * own actions (Make default, Delete) — plus an "Add payment method" button. Data and action
 * links come from wc_get_customer_saved_methods_list(), so gateways that add columns or actions
 * still work. Saved methods exist only with a gateway that saves them (Stripe, WooPayments…).
 *
 * Used by the "Payment methods" Account Design, or on any page for a logged-in customer. The
 * editor shows two sample cards when the customer has none, so the rows can be styled.
 *
 * Every look is a Style tab control default; account-payment-methods.css holds structure only.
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

class Account_Payment_Methods_Block extends General_Block_Base {

	use Part_Style_Controls;

	const STYLE = 'shelfgrid-account-payment-methods';

	/** Card outline icon for the brand badge. */
	const ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19M6.5 15h4"/></svg>';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_ACCOUNT_URL . 'blocks/account-payment-methods/account-payment-methods.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION . '.' . filemtime( __DIR__ . '/account-payment-methods.css' ) );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'account-payment-methods';
	}

	public function get_title() {
		return 'Account Payment Methods (ShelfGrid)';
	}

	public function get_icon() {
		return 'money-alt';
	}

	public function get_keywords() {
		return [ 'account', 'payment methods', 'saved cards', 'cards', 'tokens', 'my account', 'woocommerce', 'shelfgrid' ];
	}

	/** Can customers add a method outside checkout (a gateway supports it)? */
	public static function can_add() {
		if ( ! function_exists( 'WC' ) ) {
			return false;
		}
		foreach ( WC()->payment_gateways()->get_available_payment_gateways() as $gateway ) {
			if ( $gateway->supports( 'add_payment_method' ) || $gateway->supports( 'tokenization' ) ) {
				return true;
			}
		}
		return false;
	}

	/** Two made-up cards for the editor when the customer has none. */
	public static function sample_methods() {
		$row = static fn( $brand, $last4, $exp, $default ) => [
			'method'     => [ 'brand' => $brand, 'last4' => $last4, 'gateway' => '' ],
			'expires'    => $exp,
			'is_default' => $default,
			'actions'    => $default
				? [ 'delete' => [ 'url' => '#', 'name' => __( 'Delete', 'shelfgrid' ) ] ]
				: [ 'delete' => [ 'url' => '#', 'name' => __( 'Delete', 'shelfgrid' ) ], 'default' => [ 'url' => '#', 'name' => _x( 'Make default', 'payment methods', 'shelfgrid' ) ] ],
		];
		return [ 'cc' => [ $row( 'visa', '4242', '12/28', true ), $row( 'mastercard', '4444', '03/27', false ) ] ];
	}

	protected function register_controls() {
		/* Content ------------------------------------------------------------ */
		$this->start_controls_section( 'section_methods', [ 'label' => 'Payment Methods' ] );
		$this->add_control( 'note', [
			'type' => Controls::RAW_HTML,
			'raw'  => self::can_add()
				? 'A payment gateway here saves cards, so customers can add and manage them.'
				: '<strong>No active gateway saves payment methods</strong> (Stripe, WooPayments… do), so customers have none and WooCommerce hides "Payment methods" from the account menu. The editor shows sample cards.',
		] );
		$this->add_control( 'show_icon', [ 'label' => 'Card Icon', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_expires', [ 'label' => 'Expiry', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'expires_text', [ 'label' => 'Expiry Label', 'type' => Controls::TEXT, 'default' => 'Expires', 'condition' => [ 'show_expires' => 'yes' ] ] );
		$this->add_control( 'default_text', [ 'label' => 'Default Badge Text', 'type' => Controls::TEXT, 'default' => 'Default', 'description' => 'Empty: no badge.' ] );
		$this->add_control( 'empty_text', [
			'label'     => 'No Saved Methods Text',
			'type'      => Controls::TEXTAREA,
			'default'   => 'You have no saved payment methods yet. Cards you save at checkout show here.',
			'separator' => 'before',
		] );
		$this->add_control( 'add_text', [
			'label'       => 'Add Button Text',
			'type'        => Controls::TEXT,
			'default'     => 'Add payment method',
			'description' => 'Shown when a gateway lets customers add methods here. Empty: no button.',
		] );
		$this->end_controls_section();

		$w     = '{{WRAPPER}}';
		$card  = $w . ' .shelfgrid-acc-pm__card';
		$row   = $w . ' .shelfgrid-acc-pm__row';
		$icon  = $w . ' .shelfgrid-acc-pm__icon';
		$name  = $w . ' .shelfgrid-acc-pm__name';
		$badge = $w . ' .shelfgrid-acc-pm__badge';
		$exp   = $w . ' .shelfgrid-acc-pm__expires';
		$act   = $w . ' .shelfgrid-acc-pm__action';
		$add   = $w . ' .shelfgrid-acc-pm__add';
		$emp   = $w . ' .shelfgrid-acc-pm__empty';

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
			'default'    => self::dims( 8, 24, 8, 24 ),
			'selectors'  => [ $card => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [ 'name' => 'card_shadow', 'selector' => $card ] );
		$this->end_controls_section();

		/* Rows --------------------------------------------------------------- */
		$this->start_controls_section( 'section_rows_style', [ 'label' => 'Rows', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'pm_layout', [
			'label'                => 'Layout',
			'type'                 => Controls::SELECT,
			'default'              => 'line',
			'mobile_default'       => 'stacked',
			'options'              => [ 'line' => 'One line', 'stacked' => 'Stacked' ],
			'selectors_dictionary' => [
				'line'    => 'grid-template-columns: auto minmax(0, 2fr) minmax(0, 1fr) minmax(0, 1.4fr); grid-template-areas: "icon method expires actions"',
				'stacked' => 'grid-template-columns: auto minmax(0, 1fr); grid-template-areas: "icon method" "icon expires" "icon actions"',
			],
			'selectors'            => [ $row => '{{VALUE}};' ],
		] );
		$this->add_responsive_control( 'col_gap', [
			'label'      => 'Space Between Columns',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $row => 'column-gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'row_gap', [
			'label'      => 'Space Between Lines (Stacked)',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $row => 'row-gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'row_padding', [
			'label'      => 'Row Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 16, 0, 16, 0 ),
			'selectors'  => [ $row => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'row_divider', [
			'label'     => 'Row Divider',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 10%, transparent)',
			'selectors' => [ $row . ' + .shelfgrid-acc-pm__row' => 'border-top: 1px solid {{VALUE}};' ],
		] );
		$this->add_control( 'default_row_bg', [
			'label'       => 'Default Method Row Background',
			'type'        => Controls::COLOR,
			'default'     => '',
			'description' => 'Empty: like the other rows.',
			'selectors'   => [ $row . '--default' => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Icon --------------------------------------------------------------- */
		$this->start_controls_section( 'section_icon_style', [ 'label' => 'Card Icon', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_icon' => 'yes' ] ] );
		$this->add_control( 'icon_box', [
			'label'      => 'Box Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 90 ] ],
			'default'    => self::px( 48 ),
			'selectors'  => [ $icon => 'width: {{SIZE}}{{UNIT}}; height: calc({{SIZE}}{{UNIT}} * .68);' ],
		] );
		$this->add_control( 'icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 48 ] ],
			'default'    => self::px( 22 ),
			'selectors'  => [ $icon . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_color', [
			'label'     => 'Icon Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:primary',
			'selectors' => [ $icon => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_bg', [
			'label'     => 'Box Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 6%, transparent)',
			'selectors' => [ $icon => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $icon => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Text --------------------------------------------------------------- */
		$this->start_controls_section( 'section_text_style', [ 'label' => 'Method & Expiry', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'name_typography',
			'label'          => 'Method Typography',
			'selector'       => $name,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 15 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'name_color', [
			'label'     => 'Method Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $name => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'expires_typography',
			'label'          => 'Expiry Typography',
			'selector'       => $exp,
			'separator'      => 'before',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ] ],
		] );
		$this->add_control( 'expires_color', [
			'label'     => 'Expiry Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 65%, transparent)',
			'selectors' => [ $exp => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_heading', [ 'label' => 'Default Badge', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'badge_typography',
			'selector'       => $badge,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 11 ) ], 'font_weight' => [ 'default' => '600' ], 'text_transform' => [ 'default' => 'uppercase' ], 'letter_spacing' => [ 'default' => [ 'size' => 0.04, 'unit' => 'em' ] ] ],
		] );
		$this->add_control( 'badge_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => 'global:primary', 'selectors' => [ $badge => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'badge_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'color-mix(in srgb, currentColor 10%, transparent)', 'selectors' => [ $badge => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'badge_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 3, 8, 3, 8 ),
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
		$this->end_controls_section();

		/* Actions ------------------------------------------------------------ */
		$this->start_controls_section( 'section_action_style', [ 'label' => 'Action Buttons', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'action_align', [
			'label'          => 'Alignment',
			'type'           => Controls::CHOOSE,
			'default'        => 'flex-end',
			'mobile_default' => 'flex-start',
			'toggle'         => false,
			'options'        => [
				'flex-start' => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'flex-end'   => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors'      => [ $w . ' .shelfgrid-acc-pm__actions' => 'justify-content: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'action_gap', [
			'label'      => 'Space Between Buttons',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $w . ' .shelfgrid-acc-pm__actions' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'action_typography',
			'selector'       => $act,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 13 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'action_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 7, 12, 7, 12 ),
			'selectors'  => [ $act => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_line_border( 'action_border', $act, 'color-mix(in srgb, currentColor 18%, transparent)' );
		$this->add_control( 'action_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $act => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'action_states' );
		$this->start_controls_tab( 'action_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'action_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => 'global:text', 'selectors' => [ $act => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'action_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'transparent', 'selectors' => [ $act => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'delete_color', [
			'label'       => 'Delete Text Color',
			'type'        => Controls::COLOR,
			'default'     => '#c0392b',
			'description' => 'Empty: like the other buttons.',
			'selectors'   => [ $act . '--delete' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'action_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'action_hover_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $act . ':hover' => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'action_hover_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'global:primary', 'selectors' => [ $act . ':hover' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ] ] );
		$this->add_control( 'delete_hover_bg', [ 'label' => 'Delete Background', 'type' => Controls::COLOR, 'default' => '#c0392b', 'selectors' => [ $act . '--delete:hover' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Add button & empty text --------------------------------------------- */
		$this->start_controls_section( 'section_add_style', [ 'label' => 'Add Button & No Methods', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'add_space', [
			'label'      => 'Space Above Button',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ $w . ' .shelfgrid-acc-pm__footer' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'add_typography',
			'selector'       => $add,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'add_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 11, 20, 11, 20 ),
			'selectors'  => [ $add => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'add_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $add => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'add_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $add => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'add_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'global:primary', 'selectors' => [ $add => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'add_hover_bg', [ 'label' => 'Hover Background', 'type' => Controls::COLOR, 'default' => 'global:secondary', 'selectors' => [ $add . ':hover' => 'background-color: {{VALUE}};' ] ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'empty_typography',
			'label'          => 'No Methods Typography',
			'selector'       => $emp,
			'separator'      => 'before',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 15 ) ] ],
		] );
		$this->add_control( 'empty_color', [
			'label'     => 'No Methods Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 70%, transparent)',
			'selectors' => [ $emp => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'empty_padding', [
			'label'      => 'No Methods Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 16, 0, 16, 0 ),
			'selectors'  => [ $emp => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Account_Payment_Methods_Block() );
	}
);
