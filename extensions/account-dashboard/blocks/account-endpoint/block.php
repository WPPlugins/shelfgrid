<?php
/**
 * Account Endpoint Content block: WooCommerce's own content of a My Account endpoint (the
 * dashboard text, the orders table, order details, downloads, the address and account forms…),
 * for Account Designs (includes/class-account-designs.php).
 *
 * "Current endpoint" prints the endpoint the design is shown on; in the editor, the endpoint the
 * design is assigned to (else the dashboard). The look comes from WooCommerce and the theme; the
 * Style tab adjusts text, links, tables and buttons inside it.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\General_Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Account_Endpoint_Block extends General_Block_Base {

	public function get_name() {
		return 'account-endpoint';
	}

	public function get_title() {
		return 'Account Endpoint Content (ShelfGrid)';
	}

	public function get_icon() {
		return 'admin-users';
	}

	public function get_keywords() {
		return [ 'account', 'my account', 'dashboard', 'orders', 'addresses', 'downloads', 'endpoint', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		$endpoints = class_exists( '\SHELFGRID\Account_Designs' ) && function_exists( 'wc_get_account_menu_items' ) ? \SHELFGRID\Account_Designs::endpoints() : [];

		$this->start_controls_section( 'section_endpoint', [ 'label' => 'Account Endpoint' ] );
		$this->add_control( 'endpoint', [
			'label'       => 'Content Of',
			'type'        => Controls::SELECT,
			'default'     => '',
			'options'     => [ '' => 'Current endpoint' ] + $endpoints,
			'description' => 'Current endpoint: the endpoint this design is shown on. In the editor it previews the endpoint the design is assigned to.',
		] );
		$this->end_controls_section();

		$wrap   = '{{WRAPPER}} .shelfgrid-account-endpoint__content';
		$links  = $wrap . ' a:not(.button)';
		$tables = $wrap . ' table, ' . $wrap . ' th, ' . $wrap . ' td';
		$button = $wrap . ' .button, ' . $wrap . ' button[type="submit"]';

		$this->start_controls_section( 'section_text_style', [ 'label' => 'Text & Links', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'text_typography', 'selector' => $wrap ] );
		$this->add_control( 'text_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $wrap => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'link_color', [
			'label'     => 'Link Color',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $links => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'link_hover_color', [
			'label'     => 'Link Hover Color',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $wrap . ' a:not(.button):hover' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_table_style', [ 'label' => 'Tables', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'table_border_color', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $tables => 'border-color: {{VALUE}};' ],
		] );
		$this->add_control( 'table_head_bg', [
			'label'     => 'Header Background',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $wrap . ' thead th' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'table_padding', [
			'label'      => 'Cell Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [ $wrap . ' th, ' . $wrap . ' td' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_button_style', [ 'label' => 'Buttons', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'button_typography', 'selector' => $button ] );
		$this->start_controls_tabs( 'button_states' );
		$this->start_controls_tab( 'button_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'button_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $button => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'button_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $button => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'button_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'button_hover_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $wrap . ' .button:hover, ' . $wrap . ' button[type="submit"]:hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'button_hover_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $wrap . ' .button:hover, ' . $wrap . ' button[type="submit"]:hover' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'button_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => [ 'size' => '', 'unit' => 'px' ],
			'selectors'  => [ $button => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Account_Endpoint_Block() );
	}
);
