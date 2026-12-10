<?php
/**
 * Account Add Payment Method block: WooCommerce's "Add payment method" form (My Account →
 * Payment methods → Add payment method). Lists the gateways that can save a card / account
 * outside checkout, each with its own fields (Stripe, WooPayments…), and the submit button.
 * The form keeps WooCommerce's ids (#add_payment_method, #payment, #place_order) and field names,
 * so WooCommerce's script and the gateways' own scripts work unchanged.
 *
 * Used by the "Add payment method" Account Design. When no gateway can save methods, customers
 * see a short notice; the editor then shows a sample card gateway so the form can be styled.
 *
 * Every look is a Style tab control default; account-add-payment-method.css holds structure only
 * (and clears WooCommerce's own #add_payment_method #payment box).
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\General_Block_Base;
use SHELFGRID\Part_Style_Controls;
use SHELFGRID\Account_Form_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once SHELFGRID_PATH . 'includes/trait-part-style-controls.php';
require_once SHELFGRID_ACCOUNT_PATH . 'includes/trait-account-form-controls.php';

class Account_Add_Payment_Method_Block extends General_Block_Base {

	use Part_Style_Controls;
	use Account_Form_Controls;

	const STYLE = 'shelfgrid-account-add-payment-method';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_ACCOUNT_URL . 'blocks/account-add-payment-method/account-add-payment-method.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION . '.' . filemtime( __DIR__ . '/account-add-payment-method.css' ) );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'account-add-payment-method';
	}

	public function get_title() {
		return 'Account Add Payment Method (ShelfGrid)';
	}

	public function get_icon() {
		return 'plus-alt';
	}

	public function get_keywords() {
		return [ 'account', 'add payment method', 'add card', 'save card', 'payment methods', 'my account', 'woocommerce', 'shelfgrid' ];
	}

	/** Enabled gateways that can save a method outside checkout. */
	public static function saving_gateways() {
		if ( ! function_exists( 'WC' ) ) {
			return [];
		}
		return array_filter(
			WC()->payment_gateways()->payment_gateways(),
			static fn( $g ) => 'yes' === $g->enabled && ( $g->supports( 'add_payment_method' ) || $g->supports( 'tokenization' ) )
		);
	}

	protected function register_controls() {
		/* Content ------------------------------------------------------------ */
		$this->start_controls_section( 'section_form', [ 'label' => 'Add Payment Method' ] );
		$this->add_control( 'note', [
			'type' => Controls::RAW_HTML,
			'raw'  => self::saving_gateways()
				? 'Customers pick one of the gateways that save cards and fill in its fields.'
				: '<strong>No active gateway saves payment methods</strong> (Stripe, WooPayments… do), so customers see the notice below. The editor shows a sample card form.',
		] );
		$this->add_control( 'show_icons', [
			'label'       => 'Gateway Logos',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'The card logos a gateway prints beside its name.',
		] );
		$this->add_control( 'button_text', [ 'label' => 'Button Text', 'type' => Controls::TEXT, 'default' => __( 'Add payment method', 'shelfgrid' ) ] );
		$this->add_control( 'back_text', [
			'label'       => 'Back Link Text',
			'type'        => Controls::TEXT,
			'default'     => 'Back to payment methods',
			'description' => 'Empty: no link.',
		] );
		$this->add_control( 'empty_text', [
			'label'     => 'No Gateway Notice',
			'type'      => Controls::TEXTAREA,
			'default'   => __( 'New payment methods can only be added during checkout. Please contact us if you require assistance.', 'shelfgrid' ),
			'separator' => 'before',
		] );
		$this->end_controls_section();

		$w      = '{{WRAPPER}}';
		// Through WooCommerce's ids, so these beat its #add_payment_method #payment … rules.
		$p      = $w . ' #add_payment_method #payment';
		$list   = $p . ' ul.payment_methods';
		$li     = $list . ' > li';
		$label  = $li . ' > label';
		$box    = $p . ' div.payment_box';
		$btn    = $p . ' #place_order';
		$back   = $w . ' .shelfgrid-acc-addpm__back a';
		$notice = $w . ' .shelfgrid-acc-addpm__empty';

		/* Methods ------------------------------------------------------------ */
		$this->start_controls_section( 'section_methods_style', [ 'label' => 'Methods', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'method_gap', [
			'label'      => 'Space Between',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ $list => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'method_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $li => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'method_border_width', [
			'label'      => 'Border Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 4 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [ $li => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'method_states' );
		$this->start_controls_tab( 'method_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'method_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $li => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'method_border', [ 'label' => 'Border Color', 'type' => Controls::COLOR, 'default' => 'color-mix(in srgb, currentColor 14%, transparent)', 'selectors' => [ $li => 'border-color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'method_selected', [ 'label' => 'Selected' ] );
		$this->add_control( 'method_selected_bg', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'default'     => '',
			'description' => 'Empty: like the others.',
			'selectors'   => [ $li . ':has(> input:checked)' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'method_selected_border', [
			'label'     => 'Border & Radio Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:primary',
			'selectors' => [
				$li . ':has(> input:checked)' => 'border-color: {{VALUE}}; box-shadow: 0 0 0 1px {{VALUE}};',
				$li . ' > input.input-radio'  => 'accent-color: {{VALUE}};',
			],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'method_name_heading', [ 'label' => 'Name', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'method_typography',
			'selector'       => $label,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 15 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'method_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => 'global:text', 'selectors' => [ $label => 'color: {{VALUE}};' ] ] );
		$this->add_responsive_control( 'method_padding', [
			'label'       => 'Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'default'     => self::dims( 16, 16, 16, 12 ),
			'description' => 'Around the name; the radio sits before it.',
			'selectors'   => [ $label => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'radio_offset', [
			'label'      => 'Radio Indent',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $li . ' > input.input-radio' => 'margin: 0 0 0 {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'logo_height', [
			'label'      => 'Logo Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 12, 'max' => 48 ] ],
			'default'    => self::px( 24 ),
			'condition'  => [ 'show_icons' => 'yes' ],
			'selectors'  => [ $label . ' img' => 'max-height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Gateway fields ----------------------------------------------------- */
		$this->start_controls_section( 'section_box_style', [ 'label' => 'Gateway Fields', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'box_bg', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'default'     => 'transparent',
			'description' => 'The area under the selected method, with the gateway\'s fields.',
			'selectors'   => [ $box => 'background-color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'box_typography',
			'label'          => 'Description Typography',
			'selector'       => $box,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ], 'line_height' => [ 'default' => [ 'size' => 1.5, 'unit' => 'em' ] ] ],
		] );
		$this->add_control( 'box_color', [
			'label'     => 'Description Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 75%, transparent)',
			'selectors' => [ $box => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'box_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 0, 16, 16, 44 ),
			'selectors'  => [ $box => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'field_gap', [
			'label'      => 'Space Between Fields',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ $box . ' .form-row' => 'margin: 0 0 {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'fields_heading', [ 'label' => 'Labels', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->register_form_field_controls( $box . ' .form-row' );
		$this->end_controls_section();

		/* Button ------------------------------------------------------------- */
		$this->start_controls_section( 'section_button_style', [ 'label' => 'Button', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'button_space', [
			'label'      => 'Space Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 20 ),
			'selectors'  => [ $p . ' .shelfgrid-acc-addpm__actions' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'button_width', [
			'label'                => 'Width',
			'type'                 => Controls::SELECT,
			'default'              => 'auto',
			'mobile_default'       => 'full',
			'options'              => [ 'auto' => 'Fit text', 'full' => 'Full width' ],
			'selectors_dictionary' => [ 'auto' => 'width: auto', 'full' => 'width: 100%' ],
			'selectors'            => [ $btn => '{{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'button_typography',
			'selector'       => $btn,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 15 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'button_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 13, 26, 13, 26 ),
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
		$this->end_controls_section();

		/* Back link ---------------------------------------------------------- */
		$this->start_controls_section( 'section_back_style', [ 'label' => 'Back Link', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'back_text!' => '' ] ] );
		$this->add_responsive_control( 'back_space', [
			'label'      => 'Space Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ $w . ' .shelfgrid-acc-addpm__back' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'back_typography',
			'selector'       => $back,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '500' ] ],
		] );
		$this->add_hover_colors( 'back', $back, $back . ':hover', 'global:text', 'global:primary' );
		$this->end_controls_section();

		/* Notice ------------------------------------------------------------- */
		$this->start_controls_section( 'section_notice_style', [ 'label' => 'No Gateway Notice', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'notice_typography',
			'selector'       => $notice,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 15 ) ], 'line_height' => [ 'default' => [ 'size' => 1.55, 'unit' => 'em' ] ] ],
		] );
		$this->add_control( 'notice_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => 'global:text', 'selectors' => [ $notice => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'notice_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'color-mix(in srgb, currentColor 5%, transparent)', 'selectors' => [ $notice => 'background-color: {{VALUE}};' ] ] );
		$this->add_line_border( 'notice_border', $notice, 'color-mix(in srgb, currentColor 12%, transparent)' );
		$this->add_control( 'notice_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $notice => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'notice_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 16, 20, 16, 20 ),
			'selectors'  => [ $notice => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Account_Add_Payment_Method_Block() );
	}
);
