<?php
/**
 * Account Lost Password block: WooCommerce's three lost password screens in one card —
 * the request form (username or email), the "email sent" message and the new password form
 * the email link opens. Field names, nonces and hooks follow WooCommerce's templates, so
 * WooCommerce still sends the email, checks the key and saves the password.
 *
 * In the "Lost & Reset Password" Account Design WooCommerce picks the screen; on any other page
 * the block shows the request form. The editor shows the screen picked under Editor Preview.
 *
 * Every look is a Style tab control default; account-lost-password.css holds structure only.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\General_Block_Base;
use SHELFGRID\Part_Style_Controls;
use SHELFGRID\Account_Form_Controls;
use SHELFGRID\Account_Designs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once SHELFGRID_PATH . 'includes/trait-part-style-controls.php';
require_once SHELFGRID_ACCOUNT_PATH . 'includes/trait-account-form-controls.php';

class Account_Lost_Password_Block extends General_Block_Base {

	use Part_Style_Controls;
	use Account_Form_Controls;

	const STYLE = 'shelfgrid-account-lost-password';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_ACCOUNT_URL . 'blocks/account-lost-password/account-lost-password.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION . '.' . filemtime( __DIR__ . '/account-lost-password.css' ) );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'account-lost-password';
	}

	public function get_title() {
		return 'Account Lost Password (ShelfGrid)';
	}

	public function get_icon() {
		return 'lock';
	}

	public function get_keywords() {
		return [ 'account', 'lost password', 'forgot password', 'reset password', 'new password', 'my account', 'woocommerce', 'shelfgrid' ];
	}

	/**
	 * The screen to print: request / sent / reset, and the reset key + login for "reset".
	 *
	 * @param array $settings Block settings.
	 * @param bool  $editor   Rendering for the editor.
	 * @return array{0:string,1:array}
	 */
	public static function screen( $settings, $editor ) {
		$screen = class_exists( Account_Designs::class ) ? Account_Designs::endpoint_value( Account_Designs::LOST ) : '';
		if ( $screen ) {
			return [ $screen, Account_Designs::template_args() ];
		}
		if ( $editor ) {
			$pick = (string) ( $settings['preview_screen'] ?? 'request' );
			return [ in_array( $pick, [ 'request', 'sent', 'reset' ], true ) ? $pick : 'request', [ 'key' => '', 'login' => '' ] ];
		}
		return [ 'request', [] ];
	}

	protected function register_controls() {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	/** Content tab: the texts of each screen. The Set Password block has its own. */
	protected function register_content_controls() {
		$this->start_controls_section( 'section_request', [ 'label' => 'Request Form' ] );
		$this->add_control( 'request_title', [ 'label' => 'Title', 'type' => Controls::TEXT, 'default' => 'Forgot your password?' ] );
		$this->add_control( 'request_intro', [
			'label'       => 'Intro Text',
			'type'        => Controls::TEXTAREA,
			'default'     => 'Enter your username or email address and we will send you a link to create a new password.',
			'description' => 'Empty: no intro.',
		] );
		$this->add_control( 'login_label', [ 'label' => 'Field Label', 'type' => Controls::TEXT, 'default' => 'Username or email' ] );
		$this->add_control( 'request_button', [ 'label' => 'Button Text', 'type' => Controls::TEXT, 'default' => 'Send reset link' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_sent', [ 'label' => 'Email Sent' ] );
		$this->add_control( 'show_icon', [ 'label' => 'Show Icon', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'sent_title', [ 'label' => 'Title', 'type' => Controls::TEXT, 'default' => 'Check your email' ] );
		$this->add_control( 'sent_text', [
			'label'   => 'Text',
			'type'    => Controls::TEXTAREA,
			'default' => 'If an account matches, a password reset link is on its way. It may take a few minutes to arrive; please wait at least 10 minutes before trying again.',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_reset', [ 'label' => 'New Password Form' ] );
		$this->add_control( 'reset_title', [ 'label' => 'Title', 'type' => Controls::TEXT, 'default' => 'Set a new password' ] );
		$this->add_control( 'reset_intro', [ 'label' => 'Intro Text', 'type' => Controls::TEXTAREA, 'default' => 'Enter your new password below.', 'description' => 'Empty: no intro.' ] );
		$this->add_control( 'password_label', [ 'label' => 'New Password Label', 'type' => Controls::TEXT, 'default' => 'New password' ] );
		$this->add_control( 'password2_label', [ 'label' => 'Repeat Label', 'type' => Controls::TEXT, 'default' => 'Re-enter new password' ] );
		$this->add_control( 'reset_button', [ 'label' => 'Button Text', 'type' => Controls::TEXT, 'default' => 'Save password' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_general', [ 'label' => 'General' ] );
		$this->add_control( 'back_text', [
			'label'       => 'Back Link Text',
			'type'        => Controls::TEXT,
			'default'     => 'Back to log in',
			'description' => 'Links to My Account. Empty: no link.',
		] );
		$this->add_control( 'preview_screen', [
			'label'       => 'Editor Preview',
			'type'        => Controls::SELECT,
			'default'     => 'request',
			'options'     => [ 'request' => 'Request form', 'sent' => 'Email sent', 'reset' => 'New password form' ],
			'description' => 'Which screen the editor shows. Visitors see the one WooCommerce is on.',
		] );
		$this->end_controls_section();
	}

	/**
	 * Style tab: card, title & text, icon, fields, button, link. Shared with the Set Password
	 * block, which prints the same .shelfgrid-acc-lost__* markup.
	 */
	protected function register_style_controls() {
		$w     = '{{WRAPPER}}';
		$card  = $w . ' .shelfgrid-acc-lost__card';
		$title = $w . ' .shelfgrid-acc-lost__title';
		$intro = $w . ' .shelfgrid-acc-lost__intro';
		$form  = $w . ' .shelfgrid-acc-lost__form';
		// Through .shelfgrid-acc-lost__form .form-row: beats WooCommerce's .woocommerce form .form-row input.input-text.
		$row  = $form . ' .form-row';
		$btn  = $form . ' .shelfgrid-acc-lost__submit';
		$link = $w . ' .shelfgrid-acc-lost__link';
		$icon = $w . ' .shelfgrid-acc-lost__icon';

		/* Card --------------------------------------------------------------- */
		$this->start_controls_section( 'section_card_style', [ 'label' => 'Card', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'card_width', [
			'label'       => 'Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', '%' ],
			'range'       => [ 'px' => [ 'min' => 280, 'max' => 1200 ], '%' => [ 'min' => 20, 'max' => 100 ] ],
			'default'     => self::px( 480 ),
			'description' => 'The card is centred at this width.',
			'selectors'   => [ $card => 'max-width: {{SIZE}}{{UNIT}}; margin-left: auto; margin-right: auto;' ],
		] );
		$this->add_control( 'card_align', [
			'label'     => 'Text Alignment',
			'type'      => Controls::CHOOSE,
			'default'   => 'left',
			'options'   => [
				'left'   => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
			],
			'description' => 'Title, text, icon and the back link.',
			'selectors' => [ $w . ' .shelfgrid-acc-lost__head, ' . $w . ' .shelfgrid-acc-lost__back' => 'text-align: {{VALUE}};' ],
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

		/* Title, intro, icon ------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title & Text', 'tab' => Controls::TAB_STYLE ] );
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
			'label'          => 'Text Typography',
			'selector'       => $intro,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 15 ) ], 'line_height' => [ 'default' => [ 'size' => 1.6, 'unit' => 'em' ] ] ],
		] );
		$this->add_control( 'intro_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 65%, transparent)',
			'selectors' => [ $intro => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'intro_space', [
			'label'      => 'Space Below Text',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 22 ),
			'selectors'  => [ $w . ' .shelfgrid-acc-lost__head' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_heading', [ 'label' => 'Icon', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_icon' => 'yes' ] ] );
		$this->add_control( 'icon_box', [
			'label'      => 'Circle Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 120 ] ],
			'default'    => self::px( 56 ),
			'condition'  => [ 'show_icon' => 'yes' ],
			'selectors'  => [ $icon => 'display: inline-flex; align-items: center; justify-content: center; width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; border-radius: 50%; margin-bottom: 16px;' ],
		] );
		$this->add_control( 'icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 12, 'max' => 64 ] ],
			'default'    => self::px( 26 ),
			'condition'  => [ 'show_icon' => 'yes' ],
			'selectors'  => [ $icon . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_color', [
			'label'     => 'Icon Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:primary',
			'condition' => [ 'show_icon' => 'yes' ],
			'selectors' => [ $icon => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_bg', [
			'label'     => 'Circle Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 8%, transparent)',
			'condition' => [ 'show_icon' => 'yes' ],
			'selectors' => [ $icon => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Labels & fields ---------------------------------------------------- */
		$this->start_controls_section( 'section_fields_style', [ 'label' => 'Labels & Fields', 'tab' => Controls::TAB_STYLE ] );
		$this->register_form_field_controls( $row );
		$this->end_controls_section();

		/* Button & link ------------------------------------------------------ */
		$this->start_controls_section( 'section_button_style', [ 'label' => 'Button & Link', 'tab' => Controls::TAB_STYLE ] );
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
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'link_typography',
			'label'          => 'Back Link Typography',
			'selector'       => $link,
			'separator'      => 'before',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ] ],
		] );
		$this->add_control( 'link_color', [
			'label'     => 'Back Link Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:primary',
			'selectors' => [ $link => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'link_space', [
			'label'      => 'Space Above Back Link',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ $w . ' .shelfgrid-acc-lost__back' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Account_Lost_Password_Block() );
	}
);
