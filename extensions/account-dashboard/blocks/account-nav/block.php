<?php
/**
 * Account Navigation block: the My Account menu for Account Designs
 * (includes/class-account-designs.php). Its items are a Menu Items repeater: an account page (or a
 * custom link), an optional label and an icon from the icon picker, in any order. Pages WooCommerce
 * hides (wc_get_account_menu_items()) are left out, and pages other plugins add can follow the list.
 * An empty list prints WooCommerce's own menu with built-in icons. The current page is marked.
 *
 * A design holding this block replaces WooCommerce's own menu column on My Account.
 *
 * Every look is a Style tab control default; account-nav.css holds structure only.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID_BC\Repeater;
use SHELFGRID\General_Block_Base;
use SHELFGRID\Part_Style_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once SHELFGRID_PATH . 'includes/trait-part-style-controls.php';

class Account_Nav_Block extends General_Block_Base {

	use Part_Style_Controls;

	const STYLE = 'shelfgrid-account-nav';

	/** Bootstrap icon paths (16×16) per endpoint. */
	const ICONS = [
		'dashboard'       => '<path d="M8.707 1.5a1 1 0 0 0-1.414 0L.646 8.146a.5.5 0 0 0 .708.708L2 8.207V13.5A1.5 1.5 0 0 0 3.5 15h9a1.5 1.5 0 0 0 1.5-1.5V8.207l.646.647a.5.5 0 0 0 .708-.708L13 5.793V2.5a.5.5 0 0 0-.5-.5h-1a.5.5 0 0 0-.5.5v1.293zM13 7.207V13.5a.5.5 0 0 1-.5.5h-9a.5.5 0 0 1-.5-.5V7.207l5-5z"/>',
		'orders'          => '<path d="M8 1a2.5 2.5 0 0 1 2.5 2.5V4h-5v-.5A2.5 2.5 0 0 1 8 1m3.5 3v-.5a3.5 3.5 0 1 0-7 0V4H1v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V4zM2 5h12v9a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1z"/>',
		'downloads'       => '<path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5"/><path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708z"/>',
		'edit-address'    => '<path d="M12.166 8.94c-.524 1.062-1.234 2.12-1.96 3.07A32 32 0 0 1 8 14.58a32 32 0 0 1-2.206-2.57c-.726-.95-1.436-2.008-1.96-3.07C3.304 7.867 3 6.862 3 6a5 5 0 0 1 10 0c0 .862-.305 1.867-.834 2.94M8 16s6-5.686 6-10A6 6 0 0 0 2 6c0 4.314 6 10 6 10"/><path d="M8 8a2 2 0 1 1 0-4 2 2 0 0 1 0 4m0 1a3 3 0 1 0 0-6 3 3 0 0 0 0 6"/>',
		'payment-methods' => '<path d="M0 4a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2zm2-1a1 1 0 0 0-1 1v1h14V4a1 1 0 0 0-1-1zm13 4H1v5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1z"/>',
		'edit-account'    => '<path d="M8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6m2-3a2 2 0 1 1-4 0 2 2 0 0 1 4 0m4 8c0 1-1 1-1 1H3s-1 0-1-1 1-4 6-4 6 3 6 4m-1-.004c-.001-.246-.154-.986-.832-1.664C11.516 10.68 10.289 10 8 10s-3.516.68-4.168 1.332c-.678.678-.83 1.418-.832 1.664z"/>',
		'customer-logout' => '<path fill-rule="evenodd" d="M10 12.5a.5.5 0 0 1-.5.5h-8a.5.5 0 0 1-.5-.5v-9a.5.5 0 0 1 .5-.5h8a.5.5 0 0 1 .5.5v2a.5.5 0 0 0 1 0v-2A1.5 1.5 0 0 0 9.5 2h-8A1.5 1.5 0 0 0 0 3.5v9A1.5 1.5 0 0 0 1.5 14h8a1.5 1.5 0 0 0 1.5-1.5v-2a.5.5 0 0 0-1 0z"/><path fill-rule="evenodd" d="M15.854 8.354a.5.5 0 0 0 0-.708l-3-3a.5.5 0 0 0-.708.708L14.293 7.5H5.5a.5.5 0 0 0 0 1h8.793l-2.147 2.146a.5.5 0 0 0 .708.708z"/>',
		''                => '<path d="M8 9.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3"/>',
	];

	/** Bootstrap icon names of the paths above (the icon picker's library ids). */
	const ICON_NAMES = [
		'dashboard'       => 'house',
		'orders'          => 'bag',
		'downloads'       => 'download',
		'edit-address'    => 'geo-alt',
		'payment-methods' => 'credit-card',
		'edit-account'    => 'person',
		'customer-logout' => 'box-arrow-right',
		''                => 'dot',
	];

	/** The Menu Items repeater's default list: WooCommerce's own menu, in its order. */
	const DEFAULT_ITEMS = [
		'dashboard'       => 'Dashboard',
		'orders'          => 'Orders',
		'downloads'       => 'Downloads',
		'edit-address'    => 'Addresses',
		'payment-methods' => 'Payment methods',
		'edit-account'    => 'Account details',
		'customer-logout' => 'Log out',
	];

	/** ICONS control value for an endpoint's built-in icon ('' = a dot). */
	public static function icon_value( $endpoint ) {
		$key = isset( self::ICONS[ $endpoint ] ) ? $endpoint : '';
		return [
			'library' => 'bootstrap',
			'value'   => self::ICON_NAMES[ $key ],
			'svg'     => self::ICONS[ $key ],
			'viewbox' => '0 0 16 16',
			'stroke'  => false,
			'id'      => 0,
			'url'     => '',
		];
	}

	/** Page choices: WooCommerce's account pages (and other plugins' when known), then a custom link. */
	public static function page_options() {
		$out = self::DEFAULT_ITEMS;
		if ( function_exists( 'wc_get_account_menu_items' ) && did_action( 'init' ) ) {
			foreach ( wc_get_account_menu_items() as $ep => $label ) {
				$out[ $ep ] = $out[ $ep ] ?? wp_strip_all_tags( $label );
			}
		}
		$out['custom'] = 'Custom link';
		return $out;
	}

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_ACCOUNT_URL . 'blocks/account-nav/account-nav.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION . '.' . filemtime( __DIR__ . '/account-nav.css' ) );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'account-nav';
	}

	public function get_title() {
		return 'Account Navigation (ShelfGrid)';
	}

	public function get_icon() {
		return 'menu';
	}

	public function get_keywords() {
		return [ 'account', 'my account', 'navigation', 'menu', 'dashboard', 'orders', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		/* Content ------------------------------------------------------------ */
		$this->start_controls_section( 'section_nav', [ 'label' => 'Account Navigation' ] );
		$this->add_control( 'nav_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'The My Account menu, the current page marked. In an Account Design this replaces WooCommerce\'s own menu column.',
		] );
		$this->add_responsive_control( 'layout', [
			'label'                => 'Layout',
			'type'                 => Controls::SELECT,
			'default'              => 'vertical',
			'tablet_default'       => 'vertical',
			'mobile_default'       => 'horizontal',
			'options'              => [ 'vertical' => 'Vertical', 'horizontal' => 'Horizontal (scrolls when too wide)' ],
			'selectors_dictionary' => [
				'vertical'   => 'flex-direction: column; flex-wrap: nowrap; overflow-x: visible',
				'horizontal' => 'flex-direction: row; flex-wrap: nowrap; overflow-x: auto',
			],
			'selectors'            => [ '{{WRAPPER}} .shelfgrid-account-nav__list' => '{{VALUE}};' ],
		] );
		$this->add_control( 'show_icons', [
			'label'   => 'Icons',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );

		$repeater = new Repeater();
		$repeater->add_control( 'page', [
			'label'   => 'Page',
			'type'    => Controls::SELECT,
			'default' => 'dashboard',
			'options' => self::page_options(),
		] );
		$repeater->add_control( 'label', [
			'label'       => 'Label',
			'type'        => Controls::TEXT,
			'default'     => '',
			'placeholder' => 'WooCommerce\'s name',
			'description' => 'Empty: WooCommerce\'s name for the page.',
		] );
		$repeater->add_control( 'icon', [
			'label'   => 'Icon',
			'type'    => Controls::ICONS,
			'default' => self::icon_value( '' ),
		] );
		$repeater->add_control( 'link', [
			'label'       => 'Link',
			'type'        => Controls::URL,
			'placeholder' => 'https://',
			'condition'   => [ 'page' => 'custom' ],
		] );
		$defaults = [];
		foreach ( self::DEFAULT_ITEMS as $ep => $label ) {
			$defaults[] = [ '_id' => 'n' . substr( md5( $ep ), 0, 6 ), 'page' => $ep, 'label' => $label, 'icon' => self::icon_value( $ep ) ];
		}
		$this->add_control( 'items', [
			'label'       => 'Menu Items',
			'type'        => Controls::REPEATER,
			'fields'      => $repeater->get_controls(),
			'title_field' => '{{{ label }}}',
			'item_label'  => 'Menu item',
			'default'     => $defaults,
			'separator'   => 'before',
		] );
		$this->add_control( 'items_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Pages WooCommerce hides are left out (Payment methods without a gateway that saves cards, Downloads when switched off). An empty list shows WooCommerce\'s own menu.',
		] );
		$this->add_control( 'show_extra', [
			'label'       => 'Other Plugins\' Pages',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Account pages other plugins add to WooCommerce\'s menu and that are not in the list, placed before Log out.',
		] );
		$this->end_controls_section();

		$list   = '{{WRAPPER}} .shelfgrid-account-nav__list';
		$link   = '{{WRAPPER}} .shelfgrid-account-nav__link';
		$hover  = $link . ':hover';
		$active = '{{WRAPPER}} .shelfgrid-account-nav__item.is-active .shelfgrid-account-nav__link';
		$icon   = '{{WRAPPER}} .shelfgrid-account-nav__icon';

		/* Menu box ----------------------------------------------------------- */
		$this->start_controls_section( 'section_menu_style', [ 'label' => 'Menu', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'item_gap', [
			'label'      => 'Space Between Items',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $list => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'menu_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 0, 0, 0, 0 ),
			'selectors'  => [ $list => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'menu_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $list => 'background-color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::BORDER, [
			'name'     => 'menu_border',
			'label'    => 'Border',
			'selector' => $list,
		] );
		$this->add_control( 'menu_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 0 ),
			'selectors'  => [ $list => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Items -------------------------------------------------------------- */
		$this->start_controls_section( 'section_item_style', [ 'label' => 'Items', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'item_typography',
			'selector'       => $link,
			'fields_options' => [
				'font_size'   => [ 'default' => self::px( 15 ) ],
				'font_weight' => [ 'default' => '500' ],
				'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ],
			],
		] );
		$this->add_responsive_control( 'item_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 11, 16, 11, 16 ),
			'selectors'  => [ $link => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'item_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $link => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'item_align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'default'   => 'flex-start',
			'toggle'    => false,
			'options'   => [
				'flex-start' => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center'     => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'flex-end'   => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors' => [ $link => 'justify-content: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 40 ] ],
			'default'    => self::px( 17 ),
			'condition'  => [ 'show_icons' => 'yes' ],
			'selectors'  => [ $icon => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_gap', [
			'label'      => 'Icon Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 12 ),
			'condition'  => [ 'show_icons' => 'yes' ],
			'selectors'  => [ $link => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'item_states' );
		$this->start_controls_tab( 'item_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'item_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $link => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'item_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $link => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_color', [
			'label'     => 'Icon Color',
			'type'      => Controls::COLOR,
			'default'   => '',
			'condition' => [ 'show_icons' => 'yes' ],
			'selectors' => [ $icon => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'item_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'item_hover_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:primary',
			'selectors' => [ $hover => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'item_hover_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 8%, transparent)',
			'selectors' => [ $hover => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'item_active', [ 'label' => 'Current' ] );
		$this->add_control( 'item_active_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $active => 'color: {{VALUE}};', $active . ' .shelfgrid-account-nav__icon' => 'color: inherit;' ],
		] );
		$this->add_control( 'item_active_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'global:primary',
			'selectors' => [ $active => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'logout_color', [
			'label'       => 'Log Out Color',
			'type'        => Controls::COLOR,
			'default'     => '',
			'separator'   => 'before',
			'description' => 'Empty: like the other items.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-account-nav__item--customer-logout .shelfgrid-account-nav__link' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Account_Nav_Block() );
	}
);
