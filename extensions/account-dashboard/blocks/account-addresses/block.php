<?php
/**
 * Account Addresses block: the signed-in customer's billing and shipping addresses as cards, each
 * with an Edit / Add button, for the Addresses Account Design (includes/class-account-designs.php).
 * On My Account → Addresses → Edit (edit-address/billing, edit-address/shipping) it shows
 * WooCommerce's address form instead, with a link back to the cards.
 *
 * Shipping shows only when the store ships to an address other than the billing one.
 * Every look is a Style tab control default; account-addresses.css holds structure only.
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

class Account_Addresses_Block extends General_Block_Base {

	use Part_Style_Controls;
	use Account_Form_Controls;

	const STYLE = 'shelfgrid-account-addresses';

	/** Bootstrap icon paths (16×16) per address type. */
	const ICONS = [
		'billing'  => '<path d="M0 4a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2zm2-1a1 1 0 0 0-1 1v1h14V4a1 1 0 0 0-1-1zm13 4H1v5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1z"/><path d="M2 10a1 1 0 0 1 1-1h1a1 1 0 0 1 1 1v1a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1z"/>',
		'shipping' => '<path d="M0 3.5A1.5 1.5 0 0 1 1.5 2h9A1.5 1.5 0 0 1 12 3.5V5h1.02a1.5 1.5 0 0 1 1.17.563l1.481 1.85a1.5 1.5 0 0 1 .329.938V10.5a1.5 1.5 0 0 1-1.5 1.5H14a2 2 0 1 1-4 0H5a2 2 0 1 1-3.998-.085A1.5 1.5 0 0 1 0 10.5zm1.294 7.456A2 2 0 0 1 4.732 11h5.536a2 2 0 0 1 .732-.732V3.5a.5.5 0 0 0-.5-.5h-9a.5.5 0 0 0-.5.5v7a.5.5 0 0 0 .294.456M12 10a2 2 0 0 1 1.732 1h.768a.5.5 0 0 0 .5-.5V8.35a.5.5 0 0 0-.11-.312l-1.48-1.85A.5.5 0 0 0 13.02 6H12zm-9 1a1 1 0 1 0 0 2 1 1 0 0 0 0-2m9 0a1 1 0 1 0 0 2 1 1 0 0 0 0-2"/>',
	];

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_ACCOUNT_URL . 'blocks/account-addresses/account-addresses.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION . '.' . filemtime( __DIR__ . '/account-addresses.css' ) );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'account-addresses';
	}

	public function get_title() {
		return 'Account Addresses (ShelfGrid)';
	}

	public function get_icon() {
		return 'location';
	}

	public function get_keywords() {
		return [ 'account', 'my account', 'address', 'addresses', 'billing', 'shipping', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		/* Content ------------------------------------------------------------ */
		$this->start_controls_section( 'section_cards', [ 'label' => 'Address Cards' ] );
		$this->add_control( 'intro', [
			'label'       => 'Intro Text',
			'type'        => Controls::TEXTAREA,
			'default'     => 'The following addresses will be used on the checkout page by default.',
			'description' => 'Empty: no intro.',
		] );
		$this->add_control( 'billing_title', [ 'label' => 'Billing Title', 'type' => Controls::TEXT, 'default' => 'Billing address' ] );
		$this->add_control( 'shipping_title', [ 'label' => 'Shipping Title', 'type' => Controls::TEXT, 'default' => 'Shipping address' ] );
		$this->add_control( 'empty_text', [ 'label' => 'No Address Text', 'type' => Controls::TEXT, 'default' => 'You have not set up this type of address yet.' ] );
		$this->add_control( 'edit_text', [ 'label' => 'Edit Button Text', 'type' => Controls::TEXT, 'default' => 'Edit' ] );
		$this->add_control( 'add_text', [ 'label' => 'Add Button Text', 'type' => Controls::TEXT, 'default' => 'Add address', 'description' => 'When the address is not set up yet.' ] );
		$this->add_control( 'show_icons', [ 'label' => 'Icons', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_contact', [
			'label'       => 'Phone & Email',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Under the billing address.',
		] );
		$this->add_responsive_control( 'columns', [
			'label'          => 'Columns',
			'type'           => Controls::NUMBER,
			'min'            => 1,
			'max'            => 2,
			'default'        => 2,
			'mobile_default' => 1,
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-account-addr__cards' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_form', [ 'label' => 'Edit Form' ] );
		$this->add_control( 'form_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Shown instead of the cards on Addresses → Edit. The fields are WooCommerce\'s.',
		] );
		$this->add_control( 'back_text', [
			'label'       => 'Back Link Text',
			'type'        => Controls::TEXT,
			'default'     => '← Back to addresses',
			'description' => 'Empty: no link.',
		] );
		$this->end_controls_section();

		$w     = '{{WRAPPER}}';
		$card  = $w . ' .shelfgrid-account-addr__card';
		$title = $w . ' .shelfgrid-account-addr__title';
		$icon  = $w . ' .shelfgrid-account-addr__icon';
		$addr  = $w . ' .shelfgrid-account-addr__address';
		$btn   = $w . ' .shelfgrid-account-addr__edit';
		$form  = $w . ' .shelfgrid-account-addr__form';
		// Through .woocommerce-address-fields .form-row: WooCommerce's own form CSS
		// (.woocommerce form .form-row input.input-text) would win over a shorter selector.
		$row   = $form . ' .woocommerce-address-fields .form-row';
		$save  = $form . ' button[name="save_address"]';

		/* Intro -------------------------------------------------------------- */
		$this->start_controls_section( 'section_intro_style', [ 'label' => 'Intro', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'intro_typography',
			'selector'       => $w . ' .shelfgrid-account-addr__intro',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 15 ) ] ],
		] );
		$this->add_control( 'intro_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 70%, transparent)',
			'selectors' => [ $w . ' .shelfgrid-account-addr__intro' => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'intro_space', [
			'label'      => 'Space After',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 20 ),
			'selectors'  => [ $w . ' .shelfgrid-account-addr__intro' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Cards -------------------------------------------------------------- */
		$this->start_controls_section( 'section_card_style', [ 'label' => 'Cards', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'card_gap', [
			'label'      => 'Space Between',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 20 ),
			'selectors'  => [ $w . ' .shelfgrid-account-addr__cards' => 'gap: {{SIZE}}{{UNIT}};' ],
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
			'default'    => self::dims( 24, 24, 24, 24 ),
			'selectors'  => [ $card => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [ 'name' => 'card_shadow', 'selector' => $card ] );

		$this->add_control( 'title_heading', [ 'label' => 'Title & Icon', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'title_typography',
			'selector'       => $title,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 17 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'title_color', [
			'label'     => 'Title Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $title => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_color', [
			'label'     => 'Icon Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:primary',
			'condition' => [ 'show_icons' => 'yes' ],
			'selectors' => [ $icon => 'color: {{VALUE}}; background-color: color-mix(in srgb, {{VALUE}} 12%, transparent);' ],
		] );
		$this->add_control( 'icon_box', [
			'label'      => 'Icon Box Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 16, 'max' => 80 ] ],
			'default'    => self::px( 38 ),
			'condition'  => [ 'show_icons' => 'yes' ],
			'selectors'  => [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; font-size: calc({{SIZE}}{{UNIT}} * .45);' ],
		] );
		$this->add_control( 'icon_radius', [
			'label'      => 'Icon Box Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 50 ], 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => [ 'size' => 8, 'unit' => 'px' ],
			'condition'  => [ 'show_icons' => 'yes' ],
			'selectors'  => [ $icon => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'head_space', [
			'label'      => 'Space Below Title',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $w . ' .shelfgrid-account-addr__head' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'address_heading', [ 'label' => 'Address', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'address_typography',
			'selector'       => $addr,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 15 ) ], 'line_height' => [ 'default' => [ 'size' => 1.6, 'unit' => 'em' ] ] ],
		] );
		$this->add_control( 'address_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $addr => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'empty_color', [
			'label'     => 'No Address Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 60%, transparent)',
			'selectors' => [ $w . ' .shelfgrid-account-addr__none' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Buttons ------------------------------------------------------------ */
		$this->start_controls_section( 'section_button_style', [ 'label' => 'Buttons', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'button_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'The cards\' Edit / Add buttons and the form\'s Save button.',
		] );
		$both = $btn . ', ' . $save;
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'button_typography',
			'selector'       => $both,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'button_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 9, 18, 9, 18 ),
			'selectors'  => [ $both => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'button_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $both => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'button_states' );
		$this->start_controls_tab( 'button_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'button_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $both => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'button_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'global:primary', 'selectors' => [ $both => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'button_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'button_hover_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $btn . ':hover, ' . $save . ':hover' => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'button_hover_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'global:secondary', 'selectors' => [ $btn . ':hover, ' . $save . ':hover' => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Form --------------------------------------------------------------- */
		$this->start_controls_section( 'section_form_style', [ 'label' => 'Edit Form', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'form_title_typography',
			'label'          => 'Title Typography',
			'selector'       => $form . ' h2, ' . $form . ' h3',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 20 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_responsive_control( 'field_gap', [
			'label'      => 'Space Between Fields',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $form . ' .woocommerce-address-fields__field-wrapper' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->register_form_field_controls( $row );
		$this->add_control( 'back_heading', [ 'label' => 'Back Link', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'back_typography',
			'selector'       => $w . ' .shelfgrid-account-addr__back',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '500' ] ],
		] );
		$this->add_control( 'back_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:primary',
			'selectors' => [ $w . ' .shelfgrid-account-addr__back' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'back_space', [
			'label'      => 'Space After',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 14 ),
			'selectors'  => [ $w . ' .shelfgrid-account-addr__back' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Account_Addresses_Block() );
	}
);
