<?php
/**
 * Account Set Password block: the form a new customer reaches from WooCommerce's new account
 * email ("set your password", lost-password?action=newaccount) when WooCommerce makes the
 * password itself (Settings → Accounts & Privacy). Field names, nonce and hooks follow
 * WooCommerce's myaccount/form-reset-password.php, so WooCommerce checks the key and saves the
 * password, then sends the customer to My Account.
 *
 * Used by the "Set Password (new account)" Account Design. The form needs the key from the email
 * link, so elsewhere on the front end the block prints nothing; the editor always shows it.
 *
 * Shares the Account Lost Password block's markup, Style tab and CSS (.shelfgrid-acc-lost__*).
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once SHELFGRID_ACCOUNT_PATH . 'blocks/account-lost-password/block.php';

class Account_Set_Password_Block extends Account_Lost_Password_Block {

	/** Lock-and-key style icon above the title. */
	const ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><circle cx="12" cy="15.5" r="1.3"/></svg>';

	public function register_assets() {
		// The Account Lost Password block registers the shared stylesheet (self::STYLE).
	}

	public function get_name() {
		return 'account-set-password';
	}

	public function get_title() {
		return 'Account Set Password (ShelfGrid)';
	}

	public function get_icon() {
		return 'admin-network';
	}

	public function get_keywords() {
		return [ 'account', 'set password', 'create password', 'new account', 'welcome', 'my account', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_content_controls() {
		$this->start_controls_section( 'section_set', [ 'label' => 'Set Password Form' ] );
		$this->add_control( 'note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'yes' === get_option( 'woocommerce_registration_generate_password' )
				? 'New customers get a "set your password" link in their new account email; it opens this form.'
				: '<strong>WooCommerce lets customers pick a password at sign up</strong> (Settings → Accounts & Privacy), so the new account email has no set-password link and this form is not used.',
		] );
		$this->add_control( 'show_icon', [ 'label' => 'Show Icon', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'set_title', [ 'label' => 'Title', 'type' => Controls::TEXT, 'default' => 'Welcome! Create your password' ] );
		$this->add_control( 'set_intro', [
			'label'       => 'Intro Text',
			'type'        => Controls::TEXTAREA,
			'default'     => 'Choose a password to finish setting up your account. You will use it to log in next time.',
			'description' => 'Empty: no intro.',
		] );
		$this->add_control( 'show_username', [
			'label'       => 'Show Username',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'A read-only line with the account\'s username, so customers know what to log in with.',
		] );
		$this->add_control( 'username_label', [ 'label' => 'Username Label', 'type' => Controls::TEXT, 'default' => 'Username', 'condition' => [ 'show_username' => 'yes' ] ] );
		$this->add_control( 'password_label', [ 'label' => 'Password Label', 'type' => Controls::TEXT, 'default' => 'Password' ] );
		$this->add_control( 'password2_label', [ 'label' => 'Repeat Label', 'type' => Controls::TEXT, 'default' => 'Confirm password' ] );
		$this->add_control( 'set_button', [ 'label' => 'Button Text', 'type' => Controls::TEXT, 'default' => 'Create password' ] );
		$this->end_controls_section();
	}

	protected function register_style_controls() {
		parent::register_style_controls();

		$w = '{{WRAPPER}}';
		$this->start_controls_section( 'section_username_style', [
			'label'     => 'Username',
			'tab'       => Controls::TAB_STYLE,
			'condition' => [ 'show_username' => 'yes' ],
		] );
		$this->add_control( 'username_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $w . ' .shelfgrid-acc-lost__username' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'username_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 5%, transparent)',
			'selectors' => [ $w . ' .shelfgrid-acc-lost__username' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'username_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 10, 14, 10, 14 ),
			'selectors'  => [ $w . ' .shelfgrid-acc-lost__username' => 'display: block; padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'username_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $w . ' .shelfgrid-acc-lost__username' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Account_Set_Password_Block() );
	}
);
