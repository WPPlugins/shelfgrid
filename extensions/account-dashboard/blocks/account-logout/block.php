<?php
/**
 * Account Logout block: a log out button for logged-in visitors, with an optional line before it
 * ("Not {name}?"). It uses WooCommerce's logout URL (nonce included), so one click logs out and
 * WooCommerce's logout redirect applies; "Ask first" sends to WooCommerce's "Are you sure?" notice.
 * Logged-out visitors see nothing, or a log in link.
 *
 * Every look is a Style tab control default; account-logout.css holds structure only.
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

class Account_Logout_Block extends General_Block_Base {

	use Part_Style_Controls;

	const STYLE = 'shelfgrid-account-logout';

	/** Door-and-arrow icon (same as the Account Navigation log out item). */
	const ICON = '<svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 12.5a.5.5 0 0 1-.5.5h-8a.5.5 0 0 1-.5-.5v-9a.5.5 0 0 1 .5-.5h8a.5.5 0 0 1 .5.5v2a.5.5 0 0 0 1 0v-2A1.5 1.5 0 0 0 9.5 2h-8A1.5 1.5 0 0 0 0 3.5v9A1.5 1.5 0 0 0 1.5 14h8a1.5 1.5 0 0 0 1.5-1.5v-2a.5.5 0 0 0-1 0z"/><path fill-rule="evenodd" d="M15.854 8.354a.5.5 0 0 0 0-.708l-3-3a.5.5 0 0 0-.708.708L14.293 7.5H5.5a.5.5 0 0 0 0 1h8.793l-2.147 2.146a.5.5 0 0 0 .708.708z"/></svg>';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_ACCOUNT_URL . 'blocks/account-logout/account-logout.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION . '.' . filemtime( __DIR__ . '/account-logout.css' ) );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'account-logout';
	}

	public function get_title() {
		return 'Account Logout (ShelfGrid)';
	}

	public function get_icon() {
		return 'migrate';
	}

	public function get_keywords() {
		return [ 'account', 'logout', 'log out', 'sign out', 'my account', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		/* Content ------------------------------------------------------------ */
		$this->start_controls_section( 'section_logout', [ 'label' => 'Log Out' ] );
		$this->add_control( 'before_text', [
			'label'       => 'Text Before',
			'type'        => Controls::TEXT,
			'default'     => '',
			'placeholder' => 'Not {name}?',
			'description' => '{name} = the customer\'s display name. Empty: just the button.',
		] );
		$this->add_control( 'button_text', [ 'label' => 'Button Text', 'type' => Controls::TEXT, 'default' => 'Log out' ] );
		$this->add_control( 'show_icon', [ 'label' => 'Show Icon', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'icon_position', [
			'label'     => 'Icon Position',
			'type'      => Controls::SELECT,
			'default'   => 'before',
			'options'   => [ 'before' => 'Before text', 'after' => 'After text' ],
			'condition' => [ 'show_icon' => 'yes' ],
		] );
		$this->add_control( 'ask_first', [
			'label'       => 'Ask First',
			'type'        => Controls::SWITCHER,
			'default'     => '',
			'description' => 'On: goes to My Account with WooCommerce\'s "Are you sure you want to log out?" notice. Off: logs out at once.',
		] );
		$this->add_control( 'redirect', [
			'label'       => 'After Log Out Go To',
			'type'        => Controls::TEXT,
			'default'     => '',
			'placeholder' => 'https://…',
			'condition'   => [ 'ask_first!' => 'yes' ],
			'description' => 'Empty: WooCommerce\'s default (My Account).',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_logged_out', [ 'label' => 'Logged Out' ] );
		$this->add_control( 'logged_out', [
			'label'       => 'Logged-out Visitors See',
			'type'        => Controls::SELECT,
			'default'     => 'nothing',
			'options'     => [ 'nothing' => 'Nothing', 'login' => 'A log in button' ],
			'description' => 'The editor always shows the log out button.',
		] );
		$this->add_control( 'login_text', [ 'label' => 'Log In Text', 'type' => Controls::TEXT, 'default' => 'Log in', 'condition' => [ 'logged_out' => 'login' ] ] );
		$this->end_controls_section();

		$w    = '{{WRAPPER}}';
		$box  = $w . ' .shelfgrid-acc-logout';
		$text = $w . ' .shelfgrid-acc-logout__text';
		$btn  = $w . ' .shelfgrid-acc-logout__button';
		$icon = $btn . ' svg';

		/* Layout ------------------------------------------------------------- */
		$this->start_controls_section( 'section_layout_style', [ 'label' => 'Layout', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'default'   => 'flex-start',
			'toggle'    => false,
			'options'   => [
				'flex-start' => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center'     => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'flex-end'   => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors' => [ $box => 'justify-content: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'text_gap', [
			'label'      => 'Space Between Text and Button',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ $box => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'text_typography',
			'label'          => 'Text Typography',
			'selector'       => $text,
			'separator'      => 'before',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ] ],
		] );
		$this->add_control( 'text_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 65%, transparent)',
			'selectors' => [ $text => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Button ------------------------------------------------------------- */
		$this->start_controls_section( 'section_button_style', [ 'label' => 'Button', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'button_typography',
			'selector'       => $btn,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '600' ], 'line_height' => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ] ],
		] );
		$this->add_responsive_control( 'button_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 10, 18, 10, 18 ),
			'selectors'  => [ $btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_line_border( 'button_border', $btn, 'color-mix(in srgb, currentColor 18%, transparent)' );
		$this->add_control( 'button_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'button_states' );
		$this->start_controls_tab( 'button_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'button_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => 'global:text', 'selectors' => [ $btn => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'button_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'transparent', 'selectors' => [ $btn => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'button_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'button_hover_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $btn . ':hover, ' . $btn . ':focus-visible' => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'button_hover_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'global:primary', 'selectors' => [ $btn . ':hover, ' . $btn . ':focus-visible' => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'button_hover_border', [ 'label' => 'Border Color', 'type' => Controls::COLOR, 'default' => 'global:primary', 'selectors' => [ $btn . ':hover, ' . $btn . ':focus-visible' => 'border-color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 40 ] ],
			'default'    => self::px( 15 ),
			'separator'  => 'before',
			'condition'  => [ 'show_icon' => 'yes' ],
			'selectors'  => [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_gap', [
			'label'      => 'Icon Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'condition'  => [ 'show_icon' => 'yes' ],
			'selectors'  => [ $btn => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Account_Logout_Block() );
	}
);
