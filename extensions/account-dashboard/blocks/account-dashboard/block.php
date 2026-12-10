<?php
/**
 * Account Dashboard block: the signed-in customer's profile card, a few account figures and their
 * most recent orders, for the Dashboard Account Design (includes/class-account-designs.php).
 * Each part has its own switch; nothing shows to visitors who are not signed in.
 *
 * Every look is a Style tab control default; account-dashboard.css holds structure only.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\General_Block_Base;
use SHELFGRID\Part_Style_Controls;
use SHELFGRID\Account_Order_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once SHELFGRID_PATH . 'includes/trait-part-style-controls.php';
require_once SHELFGRID_ACCOUNT_PATH . 'includes/trait-account-order-controls.php';

class Account_Dashboard_Block extends General_Block_Base {

	use Part_Style_Controls;
	use Account_Order_Controls;

	const STYLE = 'shelfgrid-account-dashboard';

	public function register_assets() {
		self::register_order_list_style();
		wp_register_style( self::STYLE, SHELFGRID_ACCOUNT_URL . 'blocks/account-dashboard/account-dashboard.css', [ 'shelfgrid-account-orders' ], SHELFGRID_VERSION . '.' . filemtime( __DIR__ . '/account-dashboard.css' ) );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ 'shelfgrid-account-orders', self::STYLE ] );
	}

	public function get_name() {
		return 'account-dashboard';
	}

	public function get_title() {
		return 'Account Dashboard (ShelfGrid)';
	}

	public function get_icon() {
		return 'admin-users';
	}

	public function get_keywords() {
		return [ 'account', 'my account', 'dashboard', 'profile', 'user', 'recent orders', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		/* Content ------------------------------------------------------------ */
		$this->start_controls_section( 'section_profile', [ 'label' => 'Profile' ] );
		$this->add_control( 'show_profile', [ 'label' => 'Show Profile', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'greeting', [
			'label'       => 'Greeting',
			'type'        => Controls::TEXT,
			'default'     => 'Hello, {name}',
			'description' => '{name} is the customer\'s first name (or display name).',
			'condition'   => [ 'show_profile' => 'yes' ],
		] );
		$this->add_control( 'show_avatar', [ 'label' => 'Avatar', 'type' => Controls::SWITCHER, 'default' => 'yes', 'condition' => [ 'show_profile' => 'yes' ] ] );
		$this->add_control( 'show_email', [ 'label' => 'Email', 'type' => Controls::SWITCHER, 'default' => 'yes', 'condition' => [ 'show_profile' => 'yes' ] ] );
		$this->add_control( 'show_edit', [ 'label' => 'Edit Profile Link', 'type' => Controls::SWITCHER, 'default' => 'yes', 'condition' => [ 'show_profile' => 'yes' ] ] );
		$this->add_control( 'edit_text', [
			'label'     => 'Edit Link Text',
			'type'      => Controls::TEXT,
			'default'   => 'Edit profile',
			'condition' => [ 'show_profile' => 'yes', 'show_edit' => 'yes' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_stats', [ 'label' => 'Account Figures' ] );
		$this->add_control( 'show_stats', [ 'label' => 'Show Figures', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'stat_orders', [ 'label' => 'Orders', 'type' => Controls::SWITCHER, 'default' => 'yes', 'condition' => [ 'show_stats' => 'yes' ] ] );
		$this->add_control( 'stat_spent', [ 'label' => 'Total Spent', 'type' => Controls::SWITCHER, 'default' => 'yes', 'condition' => [ 'show_stats' => 'yes' ] ] );
		$this->add_control( 'stat_since', [ 'label' => 'Member Since', 'type' => Controls::SWITCHER, 'default' => 'yes', 'condition' => [ 'show_stats' => 'yes' ] ] );
		$this->add_responsive_control( 'stat_columns', [
			'label'          => 'Columns',
			'type'           => Controls::NUMBER,
			'min'            => 1,
			'max'            => 4,
			'default'        => 3,
			'mobile_default' => 1,
			'condition'      => [ 'show_stats' => 'yes' ],
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-account-dash__stats' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_orders', [ 'label' => 'Recent Orders' ] );
		$this->add_control( 'show_orders', [ 'label' => 'Show Recent Orders', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'orders_title', [ 'label' => 'Title', 'type' => Controls::TEXT, 'default' => 'Recent orders', 'condition' => [ 'show_orders' => 'yes' ] ] );
		$this->add_control( 'orders_count', [
			'label'     => 'Number of Orders',
			'type'      => Controls::NUMBER,
			'min'       => 1,
			'max'       => 20,
			'default'   => 5,
			'condition' => [ 'show_orders' => 'yes' ],
		] );
		$this->add_control( 'view_all_text', [
			'label'       => '"All Orders" Link Text',
			'type'        => Controls::TEXT,
			'default'     => 'View all',
			'description' => 'Empty: no link.',
			'condition'   => [ 'show_orders' => 'yes' ],
		] );
		$this->add_control( 'empty_text', [
			'label'     => 'No Orders Text',
			'type'      => Controls::TEXT,
			'default'   => 'You have not placed any orders yet.',
			'condition' => [ 'show_orders' => 'yes' ],
		] );
		$this->add_control( 'shop_text', [
			'label'       => 'Shop Link Text (no orders)',
			'type'        => Controls::TEXT,
			'default'     => 'Browse products',
			'description' => 'Empty: no link.',
			'condition'   => [ 'show_orders' => 'yes' ],
		] );
		$this->end_controls_section();

		$w       = '{{WRAPPER}}';
		$card    = $w . ' .shelfgrid-account-dash__card';
		$profile = $w . ' .shelfgrid-account-dash__profile';
		$stat    = $w . ' .shelfgrid-account-dash__stat';
		$orders  = $w . ' .shelfgrid-account-dash__orders';

		/* Layout & cards ----------------------------------------------------- */
		$this->start_controls_section( 'section_box_style', [ 'label' => 'Layout & Cards', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'part_gap', [
			'label'      => 'Space Between Parts',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => self::px( 24 ),
			'selectors'  => [ $w => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'card_heading', [ 'label' => 'Cards (profile, figures, orders)', 'type' => Controls::HEADING, 'separator' => 'before' ] );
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
		$this->end_controls_section();

		/* Profile ------------------------------------------------------------ */
		$this->start_controls_section( 'section_profile_style', [ 'label' => 'Profile', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'avatar_size', [
			'label'      => 'Avatar Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 160 ] ],
			'default'    => self::px( 64 ),
			'selectors'  => [ $profile . ' .shelfgrid-account-dash__avatar' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'avatar_radius', [
			'label'      => 'Avatar Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 50 ], 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ $profile . ' .shelfgrid-account-dash__avatar' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'profile_gap', [
			'label'      => 'Avatar Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ $profile => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'greeting_typography',
			'label'          => 'Greeting Typography',
			'selector'       => $profile . ' .shelfgrid-account-dash__greeting',
			'fields_options' => [
				'font_size'   => [ 'default' => self::px( 22 ) ],
				'font_weight' => [ 'default' => '600' ],
				'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ],
			],
		] );
		$this->add_control( 'greeting_color', [
			'label'     => 'Greeting Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $profile . ' .shelfgrid-account-dash__greeting' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'email_typography',
			'label'          => 'Email Typography',
			'selector'       => $profile . ' .shelfgrid-account-dash__email',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ] ],
		] );
		$this->add_control( 'email_color', [
			'label'     => 'Email Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 65%, transparent)',
			'selectors' => [ $profile . ' .shelfgrid-account-dash__email' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'edit_heading', [ 'label' => 'Edit Profile Link', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'edit_typography',
			'selector'       => $profile . ' .shelfgrid-account-dash__edit',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '500' ] ],
		] );
		$this->add_control( 'edit_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:primary',
			'selectors' => [ $profile . ' .shelfgrid-account-dash__edit' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Figures ------------------------------------------------------------ */
		$this->start_controls_section( 'section_stats_style', [ 'label' => 'Account Figures', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'stat_gap', [
			'label'      => 'Space Between',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $w . ' .shelfgrid-account-dash__stats' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'stat_value_typography',
			'label'          => 'Value Typography',
			'selector'       => $stat . ' .shelfgrid-account-dash__stat-value',
			'fields_options' => [
				'font_size'   => [ 'default' => self::px( 24 ) ],
				'font_weight' => [ 'default' => '700' ],
				'line_height' => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ],
			],
		] );
		$this->add_control( 'stat_value_color', [
			'label'     => 'Value Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $stat . ' .shelfgrid-account-dash__stat-value' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'stat_label_typography',
			'label'          => 'Label Typography',
			'selector'       => $stat . ' .shelfgrid-account-dash__stat-label',
			'fields_options' => [
				'font_size'      => [ 'default' => self::px( 12 ) ],
				'font_weight'    => [ 'default' => '600' ],
				'text_transform' => [ 'default' => 'uppercase' ],
				'letter_spacing' => [ 'default' => self::px( 0.6 ) ],
			],
		] );
		$this->add_control( 'stat_label_color', [
			'label'     => 'Label Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 60%, transparent)',
			'selectors' => [ $stat . ' .shelfgrid-account-dash__stat-label' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'stat_accent', [
			'label'       => 'Accent Line',
			'type'        => Controls::COLOR,
			'default'     => 'global:primary',
			'description' => 'The line at the top of each figure. Empty: none.',
			'selectors'   => [ $stat => 'border-top: 3px solid {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Orders ------------------------------------------------------------- */
		$this->start_controls_section( 'section_orders_style', [ 'label' => 'Recent Orders', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'orders_title_typography',
			'label'          => 'Title Typography',
			'selector'       => $orders . ' .shelfgrid-account-dash__orders-title',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 18 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'orders_title_color', [
			'label'     => 'Title Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $orders . ' .shelfgrid-account-dash__orders-title' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'orders_link_color', [
			'label'     => '"All Orders" Link Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:primary',
			'selectors' => [ $orders . ' .shelfgrid-account-dash__all, ' . $orders . ' .shelfgrid-account-dash__shop' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		$this->register_order_list_controls();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Account_Dashboard_Block() );
	}
);
