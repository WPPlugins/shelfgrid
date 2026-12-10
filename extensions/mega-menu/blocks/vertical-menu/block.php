<?php
/**
 * Vertical Menu block, modelled on WoodMart's "Browse Categories" header element
 * (https://woodmart.xtemos.com/home/, .wd-header-cats > .wd-dropdown-cats): a coloured title
 * bar, then a bordered vertical list of a classic menu's items with an icon each. An item with a
 * mega panel (Appearance → Menus → Mega menu) opens that panel to the right of the list, at
 * least as tall as the list; an item with children opens a plain flyout.
 *
 * Panels are block-editor posts from includes/mega-menu, loaded on first open
 * (window.shelfgridMegaMenu.loadPanel). Item icons come from the menu icon field (Menu_Item_Icon).
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\Block_Base;
use SHELFGRID\Mega_Menu\Menu_Item_Fields;
use SHELFGRID\Mega_Menu\Menu_Item_Icon;
use SHELFGRID\Mega_Menu\Panel;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Vertical_Menu_Block extends Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	/** Desktop layout (list drops, flyouts / panels open to the side) and the accordion below it. */
	const DESKTOP   = '@media (min-width: 1024px)';
	const ACCORDION = '@media (max-width: 1023px)';

	/** The editor canvas shows the desktop layout from 600px (editor.css). */
	const EDITOR_CANVAS = '@media (min-width: 600px)';

	/** Default hairline (list border, dividers) and flyout / panel shadow. */
	const LINE   = 'rgba(0, 0, 0, 0.075)';
	const SHADOW = [ 'horizontal' => 0, 'vertical' => 0, 'blur' => 3, 'spread' => 0, 'color' => 'rgba(0, 0, 0, 0.15)' ];

	const STYLE        = 'shelfgrid-vertical-menu';
	const EDITOR_STYLE = 'shelfgrid-vertical-menu-editor';
	const SCRIPT       = 'shelfgrid-vertical-menu';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_MEGA_URL . 'blocks/vertical-menu/vertical-menu.css', [ 'shelfgrid' ], SHELFGRID_VERSION );
		wp_register_style( self::EDITOR_STYLE, SHELFGRID_MEGA_URL . 'blocks/vertical-menu/editor.css', [ self::STYLE ], SHELFGRID_VERSION );
		wp_register_script( self::SCRIPT, SHELFGRID_MEGA_URL . 'blocks/vertical-menu/vertical-menu.js', [], SHELFGRID_VERSION, [ 'in_footer' => true ] );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_editor_style_handles() {
		return array_merge( parent::get_editor_style_handles(), [ self::EDITOR_STYLE ] );
	}

	public function get_name() {
		return 'vertical-menu';
	}

	public function get_title() {
		return 'Vertical Menu (ShelfGrid)';
	}

	public function get_icon() {
		return 'list-view';
	}

	public function get_keywords() {
		return [ 'menu', 'vertical', 'categories', 'browse', 'mega menu', 'sidebar', 'navigation', 'shelfgrid' ];
	}

	/**
	 * @return array<string,string> '' + menu term ID => name. No menu is picked by default, so a
	 *                              new menu never takes over an existing block.
	 */
	public static function get_menu_options() {
		$options = [ '' => '— Select a menu —' ];
		foreach ( wp_get_nav_menus() as $menu ) {
			$options[ (string) $menu->term_id ] = $menu->name;
		}
		return $options;
	}

	protected function register_controls() {
		/* ---- Content ---- */
		$this->start_controls_section( 'section_menu', [ 'label' => 'Menu' ] );
		$this->add_control( 'menu', [
			'label'       => 'Menu',
			'type'        => Controls::SELECT,
			'default'     => '',
			'options'     => self::get_menu_options(),
			'description' => 'Items with a mega panel (Appearance → Menus → Mega menu) open it beside the list; items with children open a flyout. Each item\'s icon is set under "Menu icon" in Appearance → Menus.',
		] );
		$this->add_control( 'title', [
			'label'   => 'Title',
			'type'    => Controls::TEXT,
			'default' => 'Browse Categories',
		] );
		$this->add_control( 'opener_icon', [
			'label'       => 'Title Icon',
			'type'        => Controls::ICONS,
			'description' => 'Empty = three-line menu icon.',
		] );
		$this->add_control( 'mode', [
			'label'       => 'List Shows',
			'type'        => Controls::SELECT,
			'default'     => 'hover',
			'options'     => [
				'always' => 'Always open (in the page flow)',
				'hover'  => 'On hover (drops over the page)',
				'click'  => 'On click (drops over the page)',
			],
			'description' => 'Desktop only. Below 1024px the title always toggles the list, and panels open inside it.',
		] );
		$this->add_control( 'show_icons', [
			'label'     => 'Item Icons',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );
		$this->add_control( 'show_arrows', [
			'label'   => 'Item Arrows',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'aria_label', [
			'label'   => 'Accessible Name',
			'type'    => Controls::TEXT,
			'default' => 'Categories',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_panel', [ 'label' => 'Mega Panel' ] );
		// Desktop layout only (1024px and up); below that the panel fills the accordion row.
		$this->add_control( 'panel_width', [
			'label'      => 'Panel Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'vw' ],
			'range'      => [ 'px' => [ 'min' => 200, 'max' => 1400 ], 'vw' => [ 'min' => 20, 'max' => 90 ] ],
			'default'    => self::px( 825 ),
			'description' => 'Desktop (1024px and up). Below that the panel opens inside the list, full width.',
			'selectors'  => [
				self::DESKTOP . ' {{WRAPPER}} .shelfgrid-vmenu__panel' => 'width: {{SIZE}}{{UNIT}};',
				self::EDITOR_CANVAS . ' .editor-styles-wrapper {{WRAPPER}} .shelfgrid-vmenu__panel' => 'width: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_control( 'panel_full_height', [
			'label'       => 'At Least List Height',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'The panel is never shorter than the list beside it.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-vmenu__panel' => 'min-height: 100%;' ],
		] );
		$this->add_control( 'panel_animation', [
			'label'   => 'Animation',
			'type'    => Controls::SELECT,
			'default' => 'up',
			'options' => [ 'up' => 'Fade up', 'side' => 'Fade from side', 'fade' => 'Fade', 'none' => 'None' ],
		] );
		$this->end_controls_section();

		/* ---- Style ---- */
		$this->register_box_style_controls();
		$this->register_opener_style_controls();
		$this->register_list_style_controls();
		$this->register_item_style_controls();
		$this->register_sub_style_controls();
		$this->register_panel_style_controls();
	}

	/** Style > General: the block's width. */
	private function register_box_style_controls() {
		$this->start_controls_section( 'section_box_style', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'box_width', [
			'label'          => 'Width',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px', '%' ],
			'range'          => [ 'px' => [ 'min' => 160, 'max' => 500 ], '%' => [ 'min' => 10, 'max' => 100 ] ],
			'default'        => self::px( 270 ),
			'mobile_default' => [ 'size' => 100, 'unit' => '%' ],
			'selectors'      => [ '{{WRAPPER}}' => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** Style > Title Bar: the opener button. */
	private function register_opener_style_controls() {
		$o = '{{WRAPPER}} .shelfgrid-vmenu__opener';

		$this->start_controls_section( 'section_opener_style', [ 'label' => 'Title Bar', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'opener_typography',
			'selector'       => $o,
			'fields_options' => [
				'font_size'      => [ 'default' => self::px( 13 ) ],
				'font_weight'    => [ 'default' => '700' ],
				'line_height'    => [ 'default' => [ 'size' => 1.1, 'unit' => 'em' ] ],
				'text_transform' => [ 'default' => 'uppercase' ],
			],
		] );
		$this->start_controls_tabs( 'opener_tabs' );
		$this->start_controls_tab( 'opener_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'opener_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $o => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'opener_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#83b735',
			'selectors' => [ $o => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'opener_hover', [ 'label' => 'Hover / Open' ] );
		$this->add_control( 'opener_hover_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'selectors' => [ $o . ':hover, {{WRAPPER}} .shelfgrid-vmenu.is-open .shelfgrid-vmenu__opener' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'opener_hover_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $o . ':hover, {{WRAPPER}} .shelfgrid-vmenu.is-open .shelfgrid-vmenu__opener' => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_responsive_control( 'opener_height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 30, 'max' => 100 ] ],
			'default'    => self::px( 54 ),
			'separator'  => 'before',
			'selectors'  => [ $o => 'min-height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'opener_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 10, 15, 10, 15 ),
			'selectors'  => [ $o => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'opener_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 0, 0, 0, 0 ),
			'selectors'  => [ $o => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'opener_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 40 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-vmenu__opener-icon svg, {{WRAPPER}} .shelfgrid-vmenu__opener-icon img' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'opener_gap', [
			'label'      => 'Icon Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $o => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'opener_arrow', [
			'label'   => 'Down Arrow',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'opener_arrow_size', [
			'label'      => 'Arrow Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 30 ] ],
			'default'    => self::px( 14 ),
			'condition'  => [ 'opener_arrow' => 'yes' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-vmenu__opener-arrow svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** Style > List: the dropdown box around the items. */
	private function register_list_style_controls() {
		$l = '{{WRAPPER}} .shelfgrid-vmenu__dropdown';

		$this->start_controls_section( 'section_list_style', [ 'label' => 'List', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'list_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $l => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'list_border_color', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'default'   => self::LINE,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-vmenu__list' => 'border-color: {{VALUE}};' ],
		] );
		$this->add_control( 'list_border_width', [
			'label'      => 'Border Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 10 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-vmenu__list' => 'border-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'list_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-vmenu__list' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'     => 'list_shadow',
			'selector' => $l,
		] );
		$this->end_controls_section();
	}

	/** Style > Items: the top-level links (sub-menu links inherit what Sub-menu does not set). */
	private function register_item_style_controls() {
		$a = '{{WRAPPER}} .shelfgrid-vmenu__link';

		$this->start_controls_section( 'section_item_style', [ 'label' => 'Items', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'item_typography',
			'selector'       => $a,
			'fields_options' => [
				'font_size'   => [ 'default' => self::px( 14 ) ],
				'font_weight' => [ 'default' => '600' ],
				'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
			],
		] );
		$this->start_controls_tabs( 'item_tabs' );
		$this->start_controls_tab( 'item_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'item_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#333333',
			'selectors' => [ $a => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'item_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $a => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'item_icon_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-vmenu__icon' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'item_hover', [ 'label' => 'Hover / Open' ] );
		$hover = $a . ':hover, {{WRAPPER}} .shelfgrid-vmenu__item.is-open > .shelfgrid-vmenu__link';
		$this->add_control( 'item_hover_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(51, 51, 51, 0.7)',
			'selectors' => [ $hover => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'item_hover_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#f7f7f7',
			'selectors' => [ $hover => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'item_hover_icon_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'selectors' => [ $a . ':hover .shelfgrid-vmenu__icon, {{WRAPPER}} .shelfgrid-vmenu__item.is-open > .shelfgrid-vmenu__link .shelfgrid-vmenu__icon' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'item_current', [ 'label' => 'Current' ] );
		$this->add_control( 'item_current_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .current-menu-item > .shelfgrid-vmenu__link, {{WRAPPER}} .current-menu-ancestor > .shelfgrid-vmenu__link' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_responsive_control( 'item_height', [
			'label'      => 'Min Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 90 ] ],
			'default'    => self::px( 44 ),
			'separator'  => 'before',
			'selectors'  => [ $a => 'min-height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'item_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 5, 18, 5, 18 ),
			'selectors'  => [ $a => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		// Divider: under each top-level item, and (accordion, below 1024px) over an open panel / sub-menu.
		$this->add_control( 'item_divider', [
			'label'     => 'Divider Color',
			'type'      => Controls::COLOR,
			'default'   => self::LINE,
			'selectors' => [
				'{{WRAPPER}} .shelfgrid-vmenu__list > .shelfgrid-vmenu__item' => 'border-bottom-color: {{VALUE}};',
				self::ACCORDION . ' {{WRAPPER}} .shelfgrid-vmenu__panel, {{WRAPPER}} .shelfgrid-vmenu__sub' => 'border-top-color: {{VALUE}};',
			],
		] );
		$this->add_control( 'item_divider_width', [
			'label'      => 'Divider Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [
				'{{WRAPPER}} .shelfgrid-vmenu__list > .shelfgrid-vmenu__item' => 'border-bottom-width: {{SIZE}}{{UNIT}};',
				self::ACCORDION . ' {{WRAPPER}} .shelfgrid-vmenu__panel, {{WRAPPER}} .shelfgrid-vmenu__sub' => 'border-top-width: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_control( 'icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 48 ] ],
			'default'    => self::px( 18 ),
			'separator'  => 'before',
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-vmenu__icon' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_gap', [
			'label'      => 'Icon Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 7 ),
			'selectors'  => [ $a => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'arrow_color', [
			'label'     => 'Arrow Color',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(51, 51, 51, 0.5)',
			'condition' => [ 'show_arrows' => 'yes' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-vmenu__arrow' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'arrow_size', [
			'label'      => 'Arrow Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 30 ] ],
			'default'    => self::px( 12 ),
			'condition'  => [ 'show_arrows' => 'yes' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-vmenu__arrow svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** Style > Sub-menu: flyouts (desktop) and the accordion's nested lists. */
	private function register_sub_style_controls() {
		$s = '{{WRAPPER}} .shelfgrid-vmenu__sub';
		$a = $s . ' .shelfgrid-vmenu__link';

		$this->start_controls_section( 'section_sub_style', [ 'label' => 'Sub-menu', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'sub_width', [
			'label'       => 'Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 150, 'max' => 500 ] ],
			'default'     => self::px( 250 ),
			'description' => 'Flyout, 1024px and up.',
			'selectors'   => [
				self::DESKTOP . ' ' . $s => 'width: {{SIZE}}{{UNIT}};',
				self::EDITOR_CANVAS . ' .editor-styles-wrapper ' . $s => 'width: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_control( 'sub_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $s => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'sub_padding', [
			'label'       => 'Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px', 'em' ],
			'default'     => self::dims( 8, 0, 8, 0 ),
			'description' => 'Flyout, 1024px and up.',
			'selectors'   => [ self::DESKTOP . ' ' . $s => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'sub_indent', [
			'label'       => 'Accordion Indent',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'     => self::px( 14 ),
			'description' => 'Below 1024px, where sub-menus open inside the list.',
			'selectors'   => [ self::ACCORDION . ' ' . $s => 'padding-left: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'           => 'sub_shadow',
			'selector'       => self::DESKTOP . ' ' . $s,
			'fields_options' => [ 'box_shadow' => [ 'default' => self::SHADOW ] ],
		] );
		$this->add_control( 'sub_item_heading', [ 'label' => 'Sub-menu Items', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'sub_item_typography',
			'selector'       => $a,
			'fields_options' => [ 'font_weight' => [ 'default' => '400' ] ],
		] );
		$this->add_control( 'sub_item_height', [
			'label'      => 'Min Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 90 ] ],
			'default'    => self::px( 38 ),
			'selectors'  => [ $a => 'min-height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'sub_item_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 6, 18, 6, 18 ),
			'selectors'  => [ $a => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** Style > Mega Panel: the panel box and its loading text. */
	private function register_panel_style_controls() {
		$p = '{{WRAPPER}} .shelfgrid-vmenu__panel';

		$this->start_controls_section( 'section_panel_style', [ 'label' => 'Mega Panel', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'panel_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $p => 'background-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'panel_padding', [
			'label'       => 'Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px', 'em' ],
			'description' => 'Usually 0: the container block inside the panel brings its own padding.',
			'selectors'   => [ $p => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'panel_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'selectors'  => [ $p => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'           => 'panel_shadow',
			'selector'       => self::DESKTOP . ' ' . $p,
			'fields_options' => [ 'box_shadow' => [ 'default' => self::SHADOW ] ],
		] );
		$this->add_control( 'panel_status_heading', [ 'label' => 'Loading Text', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'panel_status_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#777777',
			'selectors' => [ $p . ' .shelfgrid-mm__status' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'panel_status_typography',
			'selector'       => $p . ' .shelfgrid-mm__status',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ] ],
		] );
		$this->add_control( 'panel_status_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 24, 24, 24, 24 ),
			'selectors'  => [ $p . ' .shelfgrid-mm__status' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** @return string Default three-line title icon. */
	public static function burger_svg() {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M3 6h18M3 12h18M3 18h18"/></svg>';
	}

	/**
	 * @param string $dir down | right.
	 * @return string Chevron SVG.
	 */
	public static function chevron_svg( $dir = 'right' ) {
		$d = 'down' === $dir ? 'M6 9l6 6 6-6' : 'M9 6l6 6-6 6';
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . $d . '"/></svg>';
	}
}

/**
 * Nav walker for the Vertical Menu block. Markup per item:
 *
 *   <li class="shelfgrid-vmenu__item has-panel|has-children menu-item …">
 *     <a class="shelfgrid-vmenu__link shelfgrid-d-flex" href="…"><svg|img class="shelfgrid-vmenu__icon"/><span class="shelfgrid-vmenu__text">Label</span><span class="shelfgrid-vmenu__arrow shelfgrid-d-inline-flex"><svg/></span></a>
 *     <div class="shelfgrid-vmenu__panel" data-shelfgrid-mm-page="123" data-state="idle"></div>   ← top-level item with a panel, filled on first open
 *     <ul class="shelfgrid-vmenu__sub"> … </ul>                                                 ← item with children (and no panel)
 *   </li>
 *
 * A panel replaces the item's children.
 */
class Vertical_Menu_Walker extends \Walker_Nav_Menu {

	/** @var bool */
	public $show_icons = true;

	/** @var bool */
	public $show_arrows = true;

	/** @var bool Set once an item with a panel is printed (the view then loads the panel script). */
	public $has_panels = false;

	/** @var array<int,array> db_id => [ 'page' => panel post ID, 'id' => element ID ]. */
	private $panels = [];

	/**
	 * @param object $item  Menu item.
	 * @param int    $depth Depth.
	 * @return int Panel post ID or 0.
	 */
	private function panel_for( $item, $depth ) {
		return 0 === (int) $depth ? Menu_Item_Fields::get_source_id( (int) $item->db_id ) : 0;
	}

	public function display_element( $element, &$children_elements, $max_depth, $depth, $args, &$output ) {
		if ( $element && $this->panel_for( $element, $depth ) && isset( $children_elements[ $element->db_id ] ) ) {
			unset( $children_elements[ $element->db_id ] );
			$element->classes = array_diff( (array) $element->classes, [ 'menu-item-has-children' ] );
		}
		parent::display_element( $element, $children_elements, $max_depth, $depth, $args, $output );
	}

	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '<ul class="shelfgrid-vmenu__sub">';
	}

	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '</ul>';
	}

	public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
		$item     = $data_object;
		$panel    = $this->panel_for( $item, $depth );
		$classes  = array_filter( (array) $item->classes );
		$children = in_array( 'menu-item-has-children', $classes, true );

		if ( $panel ) {
			// unique_id() numbers a second copy of the same menu on one page.
			$this->panels[ (int) $item->db_id ] = [ 'page' => $panel, 'id' => Panel::unique_id( $item->db_id ) ];
			$this->has_panels                   = true;
		}

		$classes = array_merge( [ 'shelfgrid-vmenu__item', $panel ? 'has-panel' : '', $children ? 'has-children' : '' ], $classes );
		$classes = apply_filters( 'nav_menu_css_class', array_filter( $classes ), $item, $args, $depth ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.

		$title = apply_filters( 'the_title', $item->title, $item->ID ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
		$title = apply_filters( 'nav_menu_item_title', $title, $item, $args, $depth ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.

		$atts = [
			'class'        => 'shelfgrid-vmenu__link shelfgrid-d-flex',
			'href'         => ! empty( $item->url ) ? $item->url : '',
			'target'       => ! empty( $item->target ) ? $item->target : '',
			'rel'          => ! empty( $item->xfn ) ? $item->xfn : ( '_blank' === $item->target ? 'noopener' : '' ),
			'title'        => ! empty( $item->attr_title ) ? $item->attr_title : '',
			'aria-current' => $item->current ? 'page' : '',
		];
		if ( $panel || $children ) {
			$atts['aria-expanded'] = 'false';
		}
		if ( $panel ) {
			$atts['aria-controls'] = $this->panels[ (int) $item->db_id ]['id'];
		}
		$atts = apply_filters( 'nav_menu_link_attributes', $atts, $item, $args, $depth ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.

		$attr = '';
		foreach ( $atts as $name => $value ) {
			if ( is_scalar( $value ) && '' !== (string) $value ) {
				$attr .= ' ' . $name . '="' . ( 'href' === $name ? esc_url( $value ) : esc_attr( $value ) ) . '"';
			}
		}

		$icon  = $this->show_icons ? Menu_Item_Icon::html( (int) $item->db_id, 'shelfgrid-vmenu__icon' ) : '';
		$arrow = $this->show_arrows && ( $panel || $children ) ? '<span class="shelfgrid-vmenu__arrow shelfgrid-d-inline-flex">' . Vertical_Menu_Block::chevron_svg() . '</span>' : '';

		$output .= '<li class="' . esc_attr( implode( ' ', $classes ) ) . '">'
			. '<a' . $attr . '>' . $icon . '<span class="shelfgrid-vmenu__text">' . wp_kses_post( $title ) . '</span>' . $arrow . '</a>';
	}

	public function end_el( &$output, $data_object, $depth = 0, $args = null ) {
		$id = (int) $data_object->db_id;
		if ( 0 === (int) $depth && isset( $this->panels[ $id ] ) ) {
			$output .= sprintf(
				'<div id="%1$s" class="shelfgrid-vmenu__panel" role="region" aria-label="%2$s" data-shelfgrid-mm-page="%3$d" data-state="idle" aria-busy="false"></div>',
				esc_attr( $this->panels[ $id ]['id'] ),
				esc_attr( wp_strip_all_tags( $data_object->title ) ),
				(int) $this->panels[ $id ]['page']
			);
		}
		$output .= '</li>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Vertical_Menu_Block() );
	}
);

// Editor canvas: the behaviour script, so panels open on hover while editing.
add_action(
	'enqueue_block_assets',
	static function () {
		if ( is_admin() ) {
			\SHELFGRID\Mega_Menu\Mega_Menu::register_script();
			wp_enqueue_script( \SHELFGRID\Mega_Menu\Mega_Menu::SCRIPT );
			wp_enqueue_script( Vertical_Menu_Block::SCRIPT );
		}
	}
);
