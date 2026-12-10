<?php
/**
 * Account Details block: WooCommerce's account details form (name, display name, email, password
 * change) for the Account Details Account Design (includes/class-account-designs.php), laid out
 * as a card with the password change in its own box. The fields and saving are WooCommerce's.
 *
 * Every look is a Style tab control default; account-details.css holds structure only.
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

class Account_Details_Block extends General_Block_Base {

	use Part_Style_Controls;
	use Account_Form_Controls;

	const STYLE = 'shelfgrid-account-details';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_ACCOUNT_URL . 'blocks/account-details/account-details.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION . '.' . filemtime( __DIR__ . '/account-details.css' ) );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'account-details';
	}

	public function get_title() {
		return 'Account Details (ShelfGrid)';
	}

	public function get_icon() {
		return 'id';
	}

	public function get_keywords() {
		return [ 'account', 'my account', 'account details', 'profile', 'password', 'email', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		$w     = '{{WRAPPER}}';
		$form  = $w . ' .shelfgrid-account-details__form .woocommerce-EditAccountForm';
		// Through .woocommerce-EditAccountForm .form-row: beats WooCommerce's .woocommerce form .form-row input.input-text.
		$row   = $form . ' .form-row';
		$set   = $form . ' fieldset';
		$help  = $form . ' #account_display_name_description';
		$save  = $form . ' button[name="save_account_details"]';
		$intro = $w . ' .shelfgrid-account-details__intro';

		/* Content ------------------------------------------------------------ */
		$this->start_controls_section( 'section_details', [ 'label' => 'Account Details' ] );
		$this->add_control( 'details_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'WooCommerce\'s account details form: its fields, checks and saving.',
		] );
		$this->add_control( 'intro', [
			'label'       => 'Intro Text',
			'type'        => Controls::TEXTAREA,
			'default'     => 'Update your name, email address and password.',
			'description' => 'Empty: no intro.',
		] );
		$this->add_control( 'show_help', [
			'label'       => 'Display Name Hint',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => '"This will be how your name will be displayed…"',
			'selectors'   => [ $help => 'display: block;' ],
		] );
		$this->add_control( 'show_password', [
			'label'       => 'Password Change',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Off: customers change their password through "Lost password" only.',
			'selectors'   => [ $set => 'display: flex;' ],
		] );
		$this->add_control( 'button_width', [
			'label'                => 'Save Button Width',
			'type'                 => Controls::SELECT,
			'default'              => 'auto',
			'options'              => [ 'auto' => 'Fit text', 'full' => 'Full width' ],
			'selectors_dictionary' => [ 'auto' => 'width: auto', 'full' => 'width: 100%' ],
			'selectors'            => [ $save => '{{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Intro -------------------------------------------------------------- */
		$this->start_controls_section( 'section_intro_style', [ 'label' => 'Intro', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'intro_typography',
			'selector'       => $intro,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 15 ) ] ],
		] );
		$this->add_control( 'intro_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 70%, transparent)',
			'selectors' => [ $intro => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'intro_space', [
			'label'      => 'Space After',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 20 ),
			'selectors'  => [ $intro => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Form box ----------------------------------------------------------- */
		$this->start_controls_section( 'section_box_style', [ 'label' => 'Form Box', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'box_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $form => 'background-color: {{VALUE}};' ],
		] );
		$this->add_line_border( 'box_border', $form, 'color-mix(in srgb, currentColor 12%, transparent)' );
		$this->add_control( 'box_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $form => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'box_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 28, 28, 28, 28 ),
			'selectors'  => [ $form => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [ 'name' => 'box_shadow', 'selector' => $form ] );
		$this->add_responsive_control( 'field_gap', [
			'label'      => 'Space Between Fields',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 18 ),
			'separator'  => 'before',
			'selectors'  => [ $form . ', ' . $set => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Labels & fields ---------------------------------------------------- */
		$this->start_controls_section( 'section_fields_style', [ 'label' => 'Labels & Fields', 'tab' => Controls::TAB_STYLE ] );
		$this->register_form_field_controls( $row );
		$this->add_control( 'help_heading', [ 'label' => 'Hint Text', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_help' => 'yes' ] ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'help_typography',
			'selector'       => $help,
			'condition'      => [ 'show_help' => 'yes' ],
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 13 ) ] ],
		] );
		$this->add_control( 'help_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 60%, transparent)',
			'condition' => [ 'show_help' => 'yes' ],
			'selectors' => [ $help => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Password box ------------------------------------------------------- */
		$this->start_controls_section( 'section_password_style', [ 'label' => 'Password Change Box', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'set_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 3%, transparent)',
			'selectors' => [ $set => 'background-color: {{VALUE}};' ],
		] );
		$this->add_line_border( 'set_border', $set, 'color-mix(in srgb, currentColor 12%, transparent)' );
		$this->add_control( 'set_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $set => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'set_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 20, 20, 20, 20 ),
			'selectors'  => [ $set => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'set_space', [
			'label'      => 'Space Before',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $set => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'legend_heading', [ 'label' => 'Title', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'legend_typography',
			'selector'       => $set . ' legend',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 16 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'legend_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $set . ' legend' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Save button -------------------------------------------------------- */
		$this->start_controls_section( 'section_button_style', [ 'label' => 'Save Button', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'button_typography',
			'selector'       => $save,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 15 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'button_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 12, 26, 12, 26 ),
			'selectors'  => [ $save => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'button_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $save => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'button_states' );
		$this->start_controls_tab( 'button_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'button_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $save => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'button_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'global:primary', 'selectors' => [ $save => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'button_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'button_hover_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $save . ':hover' => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'button_hover_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'global:secondary', 'selectors' => [ $save . ':hover' => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Account_Details_Block() );
	}
);
