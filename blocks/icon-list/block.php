<?php
/**
 * Icon List block, modelled on Elementor's Icon List widget: a repeater of
 * text + icon (framework ICONS picker) + link, default / inline layout, link on
 * the whole item or the text only, space between, alignment, dividers, icon
 * colour / size / gap / alignment, and text style controls.
 *
 * Spacing uses flex gap instead of Elementor's margin halves; Space Between also
 * places the dividers in the middle of that gap. Every look is a Style control
 * default; icon-list.css keeps behaviour and structure only.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID_BC\Repeater;
use SHELFGRID\General_Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Icon_List_Block extends General_Block_Base {
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-icon-list';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/icon-list/icon-list.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'icon-list';
	}

	public function get_title() {
		return 'Icon List (ShelfGrid)';
	}

	public function get_icon() {
		return 'editor-ul';
	}

	public function get_keywords() {
		return [ 'icon list', 'icon', 'list', 'bullet', 'check', 'features', 'shelfgrid' ];
	}

	/** @return array ICONS value for the default check icon (inlined so registration never reads the icon set). */
	private static function check_icon() {
		return [
			'library' => 'bootstrap',
			'value'   => 'check-circle-fill',
			'svg'     => '<path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0m-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/>',
			'viewbox' => '0 0 16 16',
			'stroke'  => false,
			'id'      => 0,
			'url'     => '',
		];
	}

	protected function register_controls() {
		$this->register_content_controls();
		$this->register_list_style_controls();
		$this->register_item_style_controls();
		$this->register_icon_style_controls();
		$this->register_text_style_controls();
		$this->register_divider_style_controls();
	}

	/* --- Content --------------------------------------------------------- */

	protected function register_content_controls() {
		$this->start_controls_section( 'section_icon', [ 'label' => 'Icon List' ] );

		// The layout class stays on the wrapper: the divider and alignment rules are scoped to it.
		$this->add_control( 'view', [
			'label'                => 'Layout',
			'type'                 => Controls::CHOOSE,
			'inline'               => true,
			'toggle'               => false,
			'default'              => 'traditional',
			'options'              => [
				'traditional' => [ 'title' => 'Default', 'icon' => 'arrow-down' ],
				'inline'      => [ 'title' => 'Inline', 'icon' => 'arrow-right' ],
			],
			'prefix_class'         => 'shelfgrid-il--layout-',
			'selectors_dictionary' => [
				'traditional' => 'flex-direction: column; align-items: stretch',
				'inline'      => 'flex-direction: row; flex-wrap: wrap; align-items: center',
			],
			'selectors'            => [ '{{WRAPPER}} .shelfgrid-icon-list__items' => '{{VALUE}};' ],
		] );

		$repeater = new Repeater();
		$repeater->add_control( 'text', [
			'label'   => 'Text',
			'type'    => Controls::TEXT,
			'default' => 'List Item',
		] );
		$repeater->add_control( 'selected_icon', [
			'label'   => 'Icon',
			'type'    => Controls::ICONS,
			'default' => self::check_icon(),
		] );
		$repeater->add_control( 'link', [
			'label' => 'Link',
			'type'  => Controls::URL,
		] );

		$this->add_control( 'icon_list', [
			'label'       => 'Items',
			'type'        => Controls::REPEATER,
			'fields'      => $repeater->get_controls(),
			'title_field' => '{{{ text }}}',
			'default'     => [
				[ '_id' => 'l1', 'text' => 'List Item #1', 'selected_icon' => self::check_icon() ],
				[ '_id' => 'l2', 'text' => 'List Item #2', 'selected_icon' => self::check_icon() ],
				[ '_id' => 'l3', 'text' => 'List Item #3', 'selected_icon' => self::check_icon() ],
			],
		] );
		$this->add_control( 'link_click', [
			'label'                => 'Apply Link On',
			'type'                 => Controls::SELECT,
			'inline'               => true,
			'default'              => 'full_width',
			'options'              => [ 'full_width' => 'Full Width', 'inline' => 'Inline' ],
			'selectors_dictionary' => [ 'full_width' => '1 1 auto', 'inline' => '0 1 auto' ],
			'selectors'            => [ '{{WRAPPER}} .shelfgrid-icon-list__link' => 'flex: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by part: General (spacing, alignment, icon side), Item, Icon, Text, Divider.
	 * Every look is a control default here; icon-list.css keeps behaviour and structure only.
	 * ------------------------------------------------------------------ */

	/** Selector of the dividers (::after of every item but the last). */
	const DIVIDER = ' .shelfgrid-icon-list__item:not(:last-child)::after';

	protected function register_list_style_controls() {
		$this->start_controls_section( 'section_icon_list', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );

		// The gap between items; a divider sits in the middle of it.
		$this->add_responsive_control( 'space_between', [
			'label'      => 'Space Between',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'em', 'rem' ],
			'range'      => [ 'px' => [ 'max' => 50 ] ],
			'default'    => self::px( 0 ),
			'selectors'  => [
				'{{WRAPPER}} .shelfgrid-icon-list__items'                       => 'gap: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}}.shelfgrid-il--layout-traditional' . self::DIVIDER => 'bottom: calc({{SIZE}}{{UNIT}} / -2);',
				'{{WRAPPER}}.shelfgrid-il--layout-inline' . self::DIVIDER       => 'inset-inline-end: calc({{SIZE}}{{UNIT}} / -2);',
			],
		] );
		$this->add_control( 'icon_position', [
			'label'                => 'Icon Position',
			'type'                 => Controls::CHOOSE,
			'inline'               => true,
			'default'              => 'before',
			'options'              => [
				'before' => [ 'title' => 'Before the text', 'icon' => 'arrow-left' ],
				'after'  => [ 'title' => 'After the text', 'icon' => 'arrow-right' ],
			],
			// The class scopes the Icon > Gap side; the order puts the icon after the text.
			'prefix_class'         => 'shelfgrid-il--icon-',
			'selectors_dictionary' => [ 'before' => '0', 'after' => '2' ],
			'selectors'            => [ '{{WRAPPER}} .shelfgrid-icon-list__icon' => 'order: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'icon_align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'inline'    => true,
			'options'   => [
				'flex-start' => [ 'title' => 'Start', 'icon' => 'align-left' ],
				'center'     => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'flex-end'   => [ 'title' => 'End', 'icon' => 'align-right' ],
			],
			'selectors' => [
				'{{WRAPPER}} .shelfgrid-icon-list__item'                              => 'justify-content: {{VALUE}};',
				'{{WRAPPER}}.shelfgrid-il--layout-inline .shelfgrid-icon-list__items' => 'justify-content: {{VALUE}};',
			],
		] );

		$this->end_controls_section();
	}

	/* --- Style: item ----------------------------------------------------- */

	protected function register_item_style_controls() {
		$item = '{{WRAPPER}} .shelfgrid-icon-list__item';

		$this->start_controls_section( 'section_item_style', [ 'label' => 'Item', 'tab' => Controls::TAB_STYLE ] );

		$this->add_responsive_control( 'item_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em', 'rem', '%' ],
			'default'    => self::dims( 0, 0, 0, 0 ),
			'selectors'  => [ $item => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BORDER, [
			'name'     => 'item_border',
			'selector' => $item,
		] );
		$this->add_responsive_control( 'item_border_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em' ],
			'selectors'  => [ $item => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	/* --- Style: icon ----------------------------------------------------- */

	protected function register_icon_style_controls() {
		$icon = '{{WRAPPER}} .shelfgrid-icon-list__icon';

		$this->start_controls_section( 'section_icon_style', [ 'label' => 'Icon', 'tab' => Controls::TAB_STYLE ] );

		$this->start_controls_tabs( 'icon_colors' );
		$this->start_controls_tab( 'icon_colors_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'icon_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#69727d',
			'selectors' => [ $icon => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'icon_colors_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'icon_color_hover', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-icon-list__item:hover .shelfgrid-icon-list__icon' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_color_hover_transition', [
			'label'      => 'Transition Duration (s)',
			'type'       => Controls::SLIDER,
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 3, 'step' => 0.1 ] ],
			'selectors'  => [ $icon => 'transition-duration: {{SIZE}}s;' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_responsive_control( 'icon_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'em', 'rem' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 100 ] ],
			'default'    => self::px( 14 ),
			'separator'  => 'before',
			'selectors'  => [ $icon => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'text_indent', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'em', 'rem' ],
			'range'      => [ 'px' => [ 'max' => 50 ] ],
			'default'    => self::px( 5 ),
			'selectors'  => [
				$icon                                                             => 'padding-inline-end: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}}.shelfgrid-il--icon-after .shelfgrid-icon-list__icon' => 'padding-inline-end: 0; padding-inline-start: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_responsive_control( 'icon_self_vertical_align', [
			'label'     => 'Vertical Alignment',
			'type'      => Controls::CHOOSE,
			'inline'    => true,
			'default'   => 'center',
			'options'   => [
				'flex-start' => [ 'title' => 'Start', 'icon' => 'v-align-top' ],
				'center'     => [ 'title' => 'Center', 'icon' => 'v-align-middle' ],
				'flex-end'   => [ 'title' => 'End', 'icon' => 'v-align-bottom' ],
			],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-icon-list__item' => 'align-items: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'icon_vertical_offset', [
			'label'       => 'Adjust Vertical Position',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'em' ],
			'range'       => [ 'px' => [ 'min' => -15, 'max' => 15 ], 'em' => [ 'min' => -1, 'max' => 1, 'step' => 0.05 ] ],
			'selectors'   => [ $icon => 'transform: translateY({{SIZE}}{{UNIT}});' ],
		] );

		$this->end_controls_section();
	}

	/* --- Style: text ----------------------------------------------------- */

	protected function register_text_style_controls() {
		$text = '{{WRAPPER}} .shelfgrid-icon-list__text';

		$this->start_controls_section( 'section_text_style', [ 'label' => 'Text', 'tab' => Controls::TAB_STYLE ] );

		// No font defaults: the text takes the font of the place the list sits in.
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'     => 'icon_typography',
			'selector' => '{{WRAPPER}} .shelfgrid-icon-list__item',
		] );
		$this->add_group_control( Group_Controls::TEXT_SHADOW, [
			'name'     => 'text_shadow',
			'selector' => $text,
		] );

		$this->start_controls_tabs( 'text_colors' );
		$this->start_controls_tab( 'text_colors_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'text_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'selectors' => [ $text => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'text_colors_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'text_color_hover', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-icon-list__item:hover .shelfgrid-icon-list__text' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'text_color_hover_transition', [
			'label'     => 'Transition Duration (s)',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 3, 'step' => 0.1 ] ],
			'selectors' => [ $text => 'transition-duration: {{SIZE}}s;' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/* --- Style: divider -------------------------------------------------- */

	protected function register_divider_style_controls() {
		$divider = '{{WRAPPER}}' . self::DIVIDER;

		$this->start_controls_section( 'section_divider_style', [ 'label' => 'Divider', 'tab' => Controls::TAB_STYLE ] );

		$this->add_control( 'divider', [
			'label'        => 'Divider',
			'type'         => Controls::SWITCHER,
			'prefix_class' => 'shelfgrid-il--divider-',
		] );
		// The line is one border side (top in the default layout, start in the inline one).
		$this->add_control( 'divider_style', [
			'label'     => 'Style',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'solid',
			'options'   => [ 'solid' => 'Solid', 'double' => 'Double', 'dotted' => 'Dotted', 'dashed' => 'Dashed' ],
			'condition' => [ 'divider' => 'yes' ],
			'selectors' => [ $divider => 'border-width: 0; border-style: {{VALUE}};' ],
		] );
		$this->add_control( 'divider_weight', [
			'label'      => 'Weight',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'default'    => [ 'size' => 1, 'unit' => 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 20 ] ],
			'condition'  => [ 'divider' => 'yes' ],
			'selectors'  => [
				'{{WRAPPER}}.shelfgrid-il--layout-traditional' . self::DIVIDER => 'border-block-start-width: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}}.shelfgrid-il--layout-inline' . self::DIVIDER      => 'border-inline-start-width: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_control( 'divider_width', [
			'label'      => 'Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 1, 'max' => 100 ], 'px' => [ 'min' => 1, 'max' => 1000 ] ],
			'default'    => [ 'size' => 100, 'unit' => '%' ],
			'condition'  => [ 'divider' => 'yes', 'view!' => 'inline' ],
			'selectors'  => [ $divider => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'divider_height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 1, 'max' => 100 ], 'px' => [ 'min' => 1, 'max' => 100 ] ],
			'default'    => [ 'size' => 100, 'unit' => '%' ],
			'condition'  => [ 'divider' => 'yes', 'view' => 'inline' ],
			'selectors'  => [ $divider => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'divider_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#dddddd',
			'condition' => [ 'divider' => 'yes' ],
			'selectors' => [ $divider => 'border-color: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}
}

// Register this block with ShelfGrid Block Controls, as The Pack registers its widgets at the end of each file.
add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Icon_List_Block() );
	}
);
