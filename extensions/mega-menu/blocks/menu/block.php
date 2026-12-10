<?php
/**
 * Menu block: a classic WordPress menu (Appearance → Menus) laid out like the plleki.com Ledger
 * site navigation (`nav[aria-label="Site"][data-megamenu]`): pill-shaped top-level items in a
 * row, a quiet hover tint, a chevron on items that open something, and a hamburger below 1024px.
 *
 * It depends on the Mega Menu module (includes/mega-menu): that module's walker turns top-level
 * items that have a panel into pill triggers with a panel under the header, and this block styles
 * the plain items to match. Without the module the block is not registered at all.
 *
 * Every look (sizes, colours, spacing, the dropdown card, hamburger and drawer) is a Style tab
 * control default, written per block into the post CSS; menu.css holds behaviour and structure.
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

// The Mega Menu module must be loaded; the block builds on its walker and styles.
if ( ! class_exists( '\SHELFGRID\Mega_Menu\Mega_Menu' ) ) {
	return;
}

class Menu_Block extends General_Block_Base {
	use \SHELFGRID\Part_Style_Controls;

	/** Wrapper placeholder; every Style tab selector starts with it. */
	const W = '{{WRAPPER}}';

	const STYLE        = 'shelfgrid-menu';
	const EDITOR_STYLE = 'shelfgrid-menu-editor';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_MEGA_URL . 'blocks/menu/menu.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION );
		// The Mega Menu module puts its own stylesheet and script on the editor canvas
		// (Mega_Menu::enqueue_editor_assets); this only adds the canvas-specific layout rules.
		wp_register_style( self::EDITOR_STYLE, SHELFGRID_MEGA_URL . 'blocks/menu/editor.css', [ self::STYLE ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_editor_style_handles() {
		return array_merge( parent::get_editor_style_handles(), [ self::EDITOR_STYLE ] );
	}

	public function get_name() {
		return 'menu';
	}

	public function get_title() {
		return 'Menu (ShelfGrid)';
	}

	public function get_icon() {
		return 'menu';
	}

	public function get_keywords() {
		return [ 'menu', 'navigation', 'nav', 'mega menu', 'header', 'shelfgrid' ];
	}

	/**
	 * @return array<string,string> Menu term ID => name, for the picker.
	 */
	public static function get_menu_options() {
		$options = [];
		foreach ( wp_get_nav_menus() as $menu ) {
			$options[ (string) $menu->term_id ] = $menu->name;
		}
		return $options ?: [ '' => 'No menus yet (Appearance → Menus)' ];
	}

	protected function register_controls() {
		$options = self::get_menu_options();

		$this->start_controls_section( 'section_menu', [ 'label' => 'Menu' ] );
		$this->add_control( 'menu', [
			'label'       => 'Menu',
			'type'        => Controls::SELECT,
			'default'     => (string) array_key_first( $options ),
			'options'     => $options,
			'description' => 'Items with a mega menu panel (Appearance → Menus → Mega menu) open the panel; items with children open a dropdown.',
		] );
		$this->add_control( 'aria_label', [
			'label'   => 'Accessible Name',
			'type'    => Controls::TEXT,
			'default' => 'Site',
		] );
		$this->add_control( 'mobile_toggle', [
			'label'       => 'Hamburger Below 1024px',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Collapses the menu behind a button on tablet and mobile.',
		] );
		$this->end_controls_section();

		$this->register_style_controls();
	}

	/**
	 * Style tab, by part: General, Items, Chevron, Dropdown, Hamburger, Drawer. Every look the
	 * menu has out of the box is a default here (menu.css holds behaviour and structure only).
	 *
	 * Below 1024px (the Mega Menu module's breakpoint, not the framework's 1024px tablet query)
	 * the list becomes a drawer. Those rules use their own media query in the selector; a
	 * responsive control that writes a plain rule on a part the drawer restyles also writes the
	 * drawer value again, so a tablet / mobile value can't undo the drawer look.
	 * The canvas (editor.css) shows the desktop layout above 800px, so the desktop-only looks also
	 * write an `.editor-styles-wrapper` rule for it.
	 */
	protected function register_style_controls() {
		$w      = self::W;
		$desk   = '@media (min-width: 1024px) ';
		$drawer = '@media (max-width: 1023.98px) ';
		$canvas = '@media (min-width: 800px) .editor-styles-wrapper ';

		$nav       = $w . ' .shelfgrid-menu__nav';
		$list      = $w . ' .shelfgrid-menu__list';
		$item      = $w . ' .shelfgrid-menu__item';
		$top_item  = $w . ' .shelfgrid-menu__list > li > .shelfgrid-menu__item';
		$hover     = $w . ' .shelfgrid-menu__item:hover, ' . $w . ' .shelfgrid-menu__item:focus-visible, ' . $w . ' li:focus-within > .shelfgrid-menu__item';
		$active    = $w . ' .current-menu-item > .shelfgrid-menu__item, ' . $w . ' .current-menu-ancestor > .shelfgrid-menu__item, ' . $w . ' li.shelfgrid-mm.is-open > .shelfgrid-menu__item';
		$mm        = $w . ' .shelfgrid-mm-nav';
		$mm_toggle = $w . ' .shelfgrid-mm-nav .shelfgrid-mm__toggle';
		$mm_chev   = $w . ' .shelfgrid-mm-nav .shelfgrid-mm__chevron';
		$dd_chev   = $w . ' .menu-item-has-children > .shelfgrid-menu__item::after';
		$dd        = $w . ' .shelfgrid-menu__list > li > .sub-menu';
		$sub_a     = $w . ' .shelfgrid-menu__list .sub-menu a';
		// Dropdown link colour: one class stronger than the Hover rule's `li:focus-within > .shelfgrid-menu__item`,
		// which is written after it and would otherwise recolour a focused dropdown link.
		$sub_color = $w . ' .shelfgrid-menu__list .sub-menu a.shelfgrid-menu__item';
		$sub_hover = $w . ' .shelfgrid-menu__list .sub-menu a:hover, ' . $w . ' .shelfgrid-menu__list .sub-menu a:focus-visible';
		// Fallback colours of the current dropdown link (Items, then Dropdown text colour) …
		$sub_cur = $w . ' .shelfgrid-menu__list .sub-menu .current-menu-item > a, ' . $w . ' .shelfgrid-menu__list .sub-menu .current-menu-ancestor > a';
		// … and its own Active colours, on a selector of their own so equal colours never collapse into one declaration.
		$sub_cur_own = $w . ' .shelfgrid-menu__list .sub-menu li.current-menu-item > a, ' . $w . ' .shelfgrid-menu__list .sub-menu li.current-menu-ancestor > a';
		// The hamburger only shows below 1024px, so its looks are written there.
		$toggle      = $drawer . $w . ' .shelfgrid-menu__toggle';
		$bar         = $drawer . $w . ' .shelfgrid-menu__toggle-bar';
		$bars        = $drawer . $w . ' .shelfgrid-menu__toggle-bar, ' . $w . ' .shelfgrid-menu__toggle-bar::before, ' . $w . ' .shelfgrid-menu__toggle-bar::after';
		$open_bar    = $drawer . $w . ' .shelfgrid-menu__toggle[aria-expanded="true"] .shelfgrid-menu__toggle-bar';
		$box         = $w . ' .shelfgrid-menu__nav--collapsible .shelfgrid-menu__drawer';
		$box_open    = $w . ' .shelfgrid-menu__nav--collapsible.is-open .shelfgrid-menu__drawer';
		$drawer_sub  = $w . ' .shelfgrid-menu__list .sub-menu';

		// The dropdown card (desktop + canvas) and the drawer box share one look.
		$card = [ $desk . $dd, $canvas . $dd, $drawer . $box ];
		$on   = static function ( array $selectors, $css ) {
			return array_fill_keys( $selectors, $css );
		};

		/* ---- General ---- */
		$this->start_controls_section( 'section_general_style', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'align', [
			'label'   => 'Alignment',
			'type'    => Controls::CHOOSE,
			'options' => [
				'flex-start' => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center'     => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'flex-end'   => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'default'   => 'flex-start',
			'selectors' => [ $nav => 'justify-content: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'item_gap', [
			'label'       => 'Space Between Items',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'     => self::px( 4 ),
			'description' => 'In a row (1024px and up). The drawer has its own spacing.',
			'selectors'   => [
				$list            => 'gap: {{SIZE}}{{UNIT}};',
				$drawer . $list  => 'gap: {{drawer_item_gap.SIZE}}{{drawer_item_gap.UNIT}};',
				$canvas . $list  => 'gap: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->end_controls_section();

		/* ---- Items (top-level pills: plain links and mega menu triggers alike) ---- */
		$this->start_controls_section( 'section_items_style', [ 'label' => 'Items', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'item_typography',
			'selector'       => $item,
			'fields_options' => [
				'font_size'   => [ 'default' => self::px( 14 ) ],
				'font_weight' => [ 'default' => '500' ],
				'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
			],
		] );
		$this->add_responsive_control( 'item_height', [
			'label'       => 'Item Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 24, 'max' => 64 ] ],
			'default'     => self::px( 36 ),
			'description' => 'In the drawer this is the least height of a row.',
			'selectors'   => [
				$item              => 'height: {{SIZE}}{{UNIT}};',
				$drawer . $item    => 'height: auto; min-height: {{SIZE}}{{UNIT}};',
				$canvas . $top_item => 'height: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_responsive_control( 'item_padding', [
			'label'      => 'Item Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 0, 12, 0, 12 ),
			'selectors'  => [ $item => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'item_radius', [
			'label'       => 'Item Radius',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 999 ] ],
			'default'     => self::px( 999 ),
			'description' => 'Also the hamburger button. Drawer rows follow Dropdown › Radius.',
			'selectors'   => [
				$item               => 'border-radius: {{SIZE}}{{UNIT}};',
				$toggle             => 'border-radius: {{SIZE}}{{UNIT}};',
				$drawer . $item     => 'border-radius: calc({{dropdown_radius.SIZE}}{{dropdown_radius.UNIT}} - 4px);',
				$canvas . $top_item => 'border-radius: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_control( 'item_inner_gap', [
			'label'       => 'Space Before Chevron',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'     => self::px( 6 ),
			'selectors'   => [ $item => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->start_controls_tabs( 'tabs_item_colors' );
		$this->start_controls_tab( 'tab_item_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'item_color', [
			'label'       => 'Text Color',
			'type'        => Controls::COLOR,
			'default'     => '#0c0c0d',
			'description' => 'Also the hamburger and dropdown links, unless those have their own.',
			'selectors'   => $on( [ $item, $sub_color, $sub_cur, $toggle ], 'color: {{VALUE}};' ),
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_item_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'item_hover_color', [
			'label'       => 'Text Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty: the Normal colour.',
			'selectors'   => [ $hover => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'item_hover_background', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#f6f5f1',
			'selectors' => [
				$hover            => 'background-color: {{VALUE}};',
				$toggle . ':hover' => 'background: {{VALUE}};',
				// The Mega Menu module's own trigger tint (its documented restyle variable).
				$mm               => '--shelfgrid-mm-hover: {{VALUE}};',
			],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_item_active', [ 'label' => 'Open / Current' ] );
		$this->add_control( 'item_active_color', [
			'label'       => 'Text Color',
			'type'        => Controls::COLOR,
			'description' => 'While its panel or dropdown is open, and on the current page\'s item. Empty: the Normal colour.',
			'selectors'   => [ $active => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'item_active_background', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#f2edfc',
			'selectors' => [
				$active => 'background-color: {{VALUE}};',
				$mm     => '--shelfgrid-mm-active: {{VALUE}};',
			],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* ---- Chevron (items that open a panel or dropdown) ---- */
		$this->start_controls_section( 'section_chevron_style', [ 'label' => 'Chevron', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'chevron_color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'default'     => '#68655f',
			'description' => 'The small arrow on items that open a panel or dropdown; also the drawer\'s scrollbar.',
			'selectors'   => [
				$mm_toggle            => 'color: {{VALUE}};',
				$dd_chev              => 'color: {{VALUE}};',
				$mm                   => '--shelfgrid-mm-muted: {{VALUE}};',
				$drawer . $box_open   => 'scrollbar-color: {{VALUE}} transparent;',
			],
		] );
		$this->add_control( 'chevron_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 24 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => $on( [ $mm_toggle, $mm_chev, $dd_chev ], 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
		] );
		$this->end_controls_section();

		/* ---- Dropdown (items with children but no panel); its box look is also the drawer's ---- */
		$this->start_controls_section( 'section_dropdown_style', [ 'label' => 'Dropdown', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'dropdown_background', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'default'     => '#ffffff',
			'description' => 'Background, border, radius and shadow are also the drawer\'s below 1024px.',
			'selectors'   => $on( $card, 'background: {{VALUE}};' ),
		] );
		$this->add_control( 'dropdown_border_width', [
			'label'      => 'Border Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => $on( $card, 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ),
		] );
		$this->add_control( 'dropdown_border_color', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'default'   => '#e4e2db',
			'selectors' => $on( $card, 'border-color: {{VALUE}};' ),
		] );
		$this->add_responsive_control( 'dropdown_radius', [
			'label'       => 'Radius',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 32 ] ],
			'default'     => self::px( 12 ),
			'description' => 'Its links (and drawer rows) are rounded 4px less.',
			'selectors'   => $on( $card, 'border-radius: {{SIZE}}{{UNIT}};' ) + [
				$sub_a          => 'border-radius: calc({{SIZE}}{{UNIT}} - 4px);',
				$drawer . $item => 'border-radius: calc({{SIZE}}{{UNIT}} - 4px);',
			],
		] );
		$this->add_control( 'dropdown_shadow', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'soft',
			'options'              => [ 'none' => 'None', 'soft' => 'Soft', 'medium' => 'Medium' ],
			'selectors_dictionary' => [
				'none'   => 'none',
				'soft'   => '0 1px 2px rgba(12, 12, 13, 0.05), 0 8px 20px rgba(12, 12, 13, 0.08)',
				'medium' => '0 2px 4px rgba(12, 12, 13, 0.06), 0 16px 40px rgba(12, 12, 13, 0.14)',
			],
			'selectors'            => $on( $card, 'box-shadow: {{VALUE}};' ),
		] );
		$this->add_responsive_control( 'dropdown_width', [
			'label'      => 'Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 160, 'max' => 480 ] ],
			'default'    => self::px( 240 ),
			'selectors'  => $on( [ $desk . $dd, $canvas . $dd ], 'min-width: {{SIZE}}{{UNIT}};' ),
		] );
		$this->add_control( 'dropdown_offset', [
			'label'       => 'Distance From Item',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'     => self::px( 6 ),
			'selectors'   => $on( [ $desk . $dd, $canvas . $dd ], 'top: calc(100% + {{SIZE}}{{UNIT}});' ),
		] );
		$this->add_control( 'dropdown_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 6, 6, 6, 6 ),
			'selectors'  => $on( [ $desk . $dd, $canvas . $dd ], 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
		] );
		$this->add_responsive_control( 'dropdown_item_padding', [
			'label'       => 'Item Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px', 'em' ],
			'default'     => self::dims( 8, 10, 8, 10 ),
			'description' => 'Padding of each dropdown link (the text stays vertically centred).',
			'selectors'   => [ $sub_a => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'dropdown_typography',
			'label'          => 'Link Typography',
			'selector'       => $sub_a,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ] ],
		] );

		$this->start_controls_tabs( 'tabs_dropdown_colors' );
		$this->start_controls_tab( 'tab_dropdown_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'dropdown_color', [
			'label'       => 'Text Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty: Items › Text Color.',
			'selectors'   => $on( [ $sub_color, $sub_cur ], 'color: {{VALUE}};' ),
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_dropdown_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'dropdown_hover_background', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#f6f5f1',
			'selectors' => [ $sub_hover => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_dropdown_active', [ 'label' => 'Current' ] );
		$this->add_control( 'dropdown_active_color', [
			'label'       => 'Text Color',
			'type'        => Controls::COLOR,
			'description' => 'The current page\'s link inside a dropdown. Empty: the Normal colour.',
			'selectors'   => [ $sub_cur_own => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'dropdown_active_background', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ $sub_cur_own => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* ---- Hamburger (below 1024px) ---- */
		$this->start_controls_section( 'section_toggle_style', [ 'label' => 'Hamburger', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'mobile_toggle' => 'yes' ] ] );
		$this->add_control( 'toggle_color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty: Items › Text Color. Its hover background and radius follow the items.',
			'selectors'   => [ $toggle => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'toggle_background', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ $toggle => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'toggle_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 28, 'max' => 56 ] ],
			'default'    => self::px( 40 ),
			'selectors'  => [ $toggle => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'toggle_bar_width', [
			'label'      => 'Line Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 40 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ $bars => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'toggle_bar_thickness', [
			'label'      => 'Line Thickness',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 6 ] ],
			'default'    => self::px( 2 ),
			'selectors'  => [ $bars => 'height: {{SIZE}}{{UNIT}}; border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'toggle_bar_gap', [
			'label'       => 'Line Spacing',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 3, 'max' => 14 ] ],
			'default'     => self::px( 6 ),
			'description' => 'From the middle line to the top and bottom ones; the open X folds by the same amount.',
			'selectors'   => [
				$bar . '::before'      => 'top: calc(-1 * {{SIZE}}{{UNIT}});',
				$bar . '::after'       => 'top: {{SIZE}}{{UNIT}};',
				$open_bar . '::before' => 'transform: translateY({{SIZE}}{{UNIT}}) rotate(45deg);',
				$open_bar . '::after'  => 'transform: translateY(calc(-1 * {{SIZE}}{{UNIT}})) rotate(-45deg);',
			],
		] );
		$this->end_controls_section();

		/* ---- Drawer (the list below 1024px) ---- */
		$this->start_controls_section( 'section_drawer_style', [ 'label' => 'Drawer', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'drawer_item_gap', [
			'label'       => 'Space Between Items',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 24 ] ],
			'default'     => self::px( 2 ),
			'description' => 'Below 1024px the items stack. Box colours, border, radius and shadow: Dropdown.',
			'selectors'   => [ $drawer . $list => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'drawer_width', [
			'label'       => 'Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 200, 'max' => 600 ] ],
			'default'     => self::px( 360 ),
			'description' => 'At most the screen width less 32px.',
			'condition'   => [ 'mobile_toggle' => 'yes' ],
			'selectors'   => [ $drawer . $box => 'width: min(100vw - 32px, {{SIZE}}{{UNIT}});' ],
		] );
		$this->add_control( 'drawer_offset', [
			'label'     => 'Distance From Button',
			'type'      => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => self::px( 8 ),
			'condition' => [ 'mobile_toggle' => 'yes' ],
			'selectors' => [ $drawer . $box => 'top: calc(100% + {{SIZE}}{{UNIT}});' ],
		] );
		$this->add_control( 'drawer_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 8, 8, 8, 8 ),
			'condition'  => [ 'mobile_toggle' => 'yes' ],
			'selectors'  => [ $drawer . $box => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'drawer_room', [
			'label'       => 'Space Kept Below (px)',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 300 ] ],
			'default'     => self::px( 100 ),
			'description' => 'The open drawer is at most the screen height less this, and scrolls inside.',
			'condition'   => [ 'mobile_toggle' => 'yes' ],
			'selectors'   => [ $drawer . $box_open => 'max-height: calc(100vh - {{SIZE}}{{UNIT}});' ],
		] );
		$this->add_control( 'drawer_sub_padding', [
			'label'       => 'Sub-menu Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'default'     => self::dims( 2, 0, 6, 12 ),
			'description' => 'Around an opened sub-menu; the left side indents it.',
			'selectors'   => [ $drawer . $drawer_sub => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}
}


// Register this block with ShelfGrid Block Controls, as The Pack registers its widgets at the end of each file.
add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Menu_Block() );
	}
);
