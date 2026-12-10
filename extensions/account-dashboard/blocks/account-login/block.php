<?php
/**
 * Account Login block: WooCommerce's login form and, when registration is on
 * (WooCommerce → Settings → Accounts & Privacy), its register form — side by side or stacked.
 * The forms use WooCommerce's field names, nonces and hooks, so WooCommerce logs in / registers,
 * shows its notices and plugins that add fields (social login, captcha, privacy text) still do.
 *
 * Used by the "Login & Register (logged out)" Account Design, or on any page. A logged-in
 * visitor sees a short "logged in as" line instead (the editor always shows the forms).
 *
 * Every look is a Style tab control default; account-login.css holds structure only.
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

class Account_Login_Block extends General_Block_Base {

	use Part_Style_Controls;
	use Account_Form_Controls;

	const STYLE = 'shelfgrid-account-login';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_ACCOUNT_URL . 'blocks/account-login/account-login.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION . '.' . filemtime( __DIR__ . '/account-login.css' ) );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'account-login';
	}

	public function get_title() {
		return 'Account Login (ShelfGrid)';
	}

	public function get_icon() {
		return 'admin-network';
	}

	public function get_keywords() {
		return [ 'account', 'login', 'log in', 'sign in', 'register', 'sign up', 'my account', 'woocommerce', 'shelfgrid' ];
	}

	/** Is WooCommerce's My Account registration on? */
	public static function registration_open() {
		return 'yes' === get_option( 'woocommerce_enable_myaccount_registration' );
	}

	protected function register_controls() {
		/* Content ------------------------------------------------------------ */
		$this->start_controls_section( 'section_login', [ 'label' => 'Login Form' ] );
		$this->add_control( 'login_title', [ 'label' => 'Title', 'type' => Controls::TEXT, 'default' => 'Log in' ] );
		$this->add_control( 'login_intro', [ 'label' => 'Intro Text', 'type' => Controls::TEXTAREA, 'default' => 'Welcome back! Log in to see your orders and details.', 'description' => 'Empty: no intro.' ] );
		$this->add_control( 'username_label', [ 'label' => 'Username Label', 'type' => Controls::TEXT, 'default' => 'Username or email address' ] );
		$this->add_control( 'password_label', [ 'label' => 'Password Label', 'type' => Controls::TEXT, 'default' => 'Password' ] );
		$this->add_control( 'remember_label', [ 'label' => 'Remember Me Label', 'type' => Controls::TEXT, 'default' => 'Remember me' ] );
		$this->add_control( 'login_button', [ 'label' => 'Button Text', 'type' => Controls::TEXT, 'default' => 'Log in' ] );
		$this->add_control( 'lost_text', [ 'label' => 'Lost Password Link', 'type' => Controls::TEXT, 'default' => 'Lost your password?', 'description' => 'Empty: no link.' ] );
		$this->add_control( 'redirect', [
			'label'       => 'After Login Go To',
			'type'        => Controls::TEXT,
			'default'     => '',
			'placeholder' => 'https://…',
			'description' => 'Empty: the page the form is on (My Account shows the dashboard).',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_register', [ 'label' => 'Register Form' ] );
		$this->add_control( 'register_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => self::registration_open()
				? 'Registration is on in WooCommerce → Settings → Accounts & Privacy.'
				: '<strong>Registration is off</strong> in WooCommerce → Settings → Accounts & Privacy, so visitors only see the login form. The editor shows the register form anyway.',
		] );
		$this->add_control( 'show_register', [ 'label' => 'Show Register Form', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'register_title', [ 'label' => 'Title', 'type' => Controls::TEXT, 'default' => 'Create an account', 'condition' => [ 'show_register' => 'yes' ] ] );
		$this->add_control( 'register_intro', [ 'label' => 'Intro Text', 'type' => Controls::TEXTAREA, 'default' => 'New here? Track orders and check out faster with an account.', 'condition' => [ 'show_register' => 'yes' ] ] );
		$this->add_control( 'reg_username_label', [ 'label' => 'Username Label', 'type' => Controls::TEXT, 'default' => 'Username', 'condition' => [ 'show_register' => 'yes' ], 'description' => 'Shown only when WooCommerce does not make usernames itself.' ] );
		$this->add_control( 'reg_email_label', [ 'label' => 'Email Label', 'type' => Controls::TEXT, 'default' => 'Email address', 'condition' => [ 'show_register' => 'yes' ] ] );
		$this->add_control( 'reg_password_label', [ 'label' => 'Password Label', 'type' => Controls::TEXT, 'default' => 'Password', 'condition' => [ 'show_register' => 'yes' ], 'description' => 'Shown only when WooCommerce does not send a set-password link.' ] );
		$this->add_control( 'reg_link_note', [ 'label' => 'Password Link Note', 'type' => Controls::TEXT, 'default' => 'A link to set a new password will be sent to your email address.', 'condition' => [ 'show_register' => 'yes' ] ] );
		$this->add_control( 'register_button', [ 'label' => 'Button Text', 'type' => Controls::TEXT, 'default' => 'Register', 'condition' => [ 'show_register' => 'yes' ] ] );
		$this->add_responsive_control( 'columns', [
			'label'          => 'Columns',
			'type'           => Controls::NUMBER,
			'min'            => 1,
			'max'            => 2,
			'default'        => 2,
			'mobile_default' => 1,
			'separator'      => 'before',
			'condition'      => [ 'show_register' => 'yes' ],
			'description'    => '2: login and register side by side.',
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-acc-login__grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_logged_in', [ 'label' => 'Logged In' ] );
		$this->add_control( 'logged_in_text', [
			'label'       => 'Text',
			'type'        => Controls::TEXT,
			'default'     => 'You are logged in as {name}.',
			'description' => 'What a logged-in visitor sees instead of the forms. {name} = display name. Empty: nothing.',
		] );
		$this->add_control( 'account_text', [ 'label' => 'Account Link Text', 'type' => Controls::TEXT, 'default' => 'Go to my account' ] );
		$this->add_control( 'logout_text', [ 'label' => 'Log Out Link Text', 'type' => Controls::TEXT, 'default' => 'Log out' ] );
		$this->end_controls_section();

		$w     = '{{WRAPPER}}';
		$card  = $w . ' .shelfgrid-acc-login__card';
		$title = $w . ' .shelfgrid-acc-login__title';
		$intro = $w . ' .shelfgrid-acc-login__intro';
		$form  = $w . ' .shelfgrid-acc-login__form';
		// Through .shelfgrid-acc-login__form .form-row: beats WooCommerce's .woocommerce form .form-row input.input-text.
		$row   = $form . ' .form-row';
		$btn   = $form . ' .shelfgrid-acc-login__submit';
		$link  = $w . ' .shelfgrid-acc-login__link';

		/* Cards -------------------------------------------------------------- */
		$this->start_controls_section( 'section_card_style', [ 'label' => 'Cards', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'card_gap', [
			'label'      => 'Space Between Cards',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => self::px( 28 ),
			'selectors'  => [ $w . ' .shelfgrid-acc-login__grid' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'single_width', [
			'label'       => 'Width When Only Login Shows',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', '%' ],
			'range'       => [ 'px' => [ 'min' => 280, 'max' => 1200 ], '%' => [ 'min' => 20, 'max' => 100 ] ],
			'default'     => self::px( 480 ),
			'description' => 'Registration off or the register form hidden: the login card is centred at this width.',
			'selectors'   => [ $w . ' .shelfgrid-acc-login__grid--single' => 'max-width: {{SIZE}}{{UNIT}}; margin-left: auto; margin-right: auto;' ],
		] );
		$this->add_control( 'card_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $card => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'register_bg', [
			'label'       => 'Register Card Background',
			'type'        => Controls::COLOR,
			'default'     => 'color-mix(in srgb, currentColor 3%, #ffffff)',
			'description' => 'Sets the register card apart. Empty: like the login card.',
			'condition'   => [ 'show_register' => 'yes' ],
			'selectors'   => [ $card . '--register' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_line_border( 'card_border', $card, 'color-mix(in srgb, currentColor 12%, transparent)' );
		$this->add_control( 'card_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ $card => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 32, 32, 32, 32 ),
			'selectors'  => [ $card => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [ 'name' => 'card_shadow', 'selector' => $card ] );
		$this->add_responsive_control( 'field_gap', [
			'label'      => 'Space Between Fields',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 16 ),
			'separator'  => 'before',
			'selectors'  => [ $form => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Titles ------------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Titles & Intro', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'title_typography',
			'selector'       => $title,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 24 ) ], 'font_weight' => [ 'default' => '700' ], 'line_height' => [ 'default' => [ 'size' => 1.25, 'unit' => 'em' ] ] ],
		] );
		$this->add_control( 'title_color', [
			'label'     => 'Title Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $title => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'intro_typography',
			'label'          => 'Intro Typography',
			'selector'       => $intro,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 15 ) ] ],
		] );
		$this->add_control( 'intro_color', [
			'label'     => 'Intro Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 65%, transparent)',
			'selectors' => [ $intro => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'intro_space', [
			'label'      => 'Space Below Intro',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 22 ),
			'selectors'  => [ $w . ' .shelfgrid-acc-login__head' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Labels & fields ---------------------------------------------------- */
		$this->start_controls_section( 'section_fields_style', [ 'label' => 'Labels & Fields', 'tab' => Controls::TAB_STYLE ] );
		$this->register_form_field_controls( $row );
		$this->add_control( 'check_color', [
			'label'     => 'Checkbox Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:primary',
			'separator' => 'before',
			'selectors' => [ $form . ' input[type="checkbox"]' => 'accent-color: {{VALUE}};' ],
		] );
		$this->add_control( 'small_color', [
			'label'       => 'Small Text Color',
			'type'        => Controls::COLOR,
			'default'     => 'color-mix(in srgb, currentColor 65%, transparent)',
			'description' => 'Remember me, the password link note and the privacy text.',
			'selectors'   => [ $form . ' .shelfgrid-acc-login__small, ' . $form . ' .woocommerce-privacy-policy-text' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Buttons ------------------------------------------------------------ */
		$this->start_controls_section( 'section_button_style', [ 'label' => 'Buttons', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'button_width', [
			'label'                => 'Width',
			'type'                 => Controls::SELECT,
			'default'              => 'full',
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
			'default'    => self::dims( 13, 24, 13, 24 ),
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
		$this->add_control( 'link_color', [
			'label'       => 'Link Color',
			'type'        => Controls::COLOR,
			'default'     => 'global:primary',
			'separator'   => 'before',
			'description' => 'Lost password, and the logged-in links.',
			'selectors'   => [ $link => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Account_Login_Block() );
	}
);
