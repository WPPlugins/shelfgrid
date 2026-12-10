<?php
/**
 * Button block.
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

class Button_Block extends General_Block_Base {

	const STYLE = 'shelfgrid-button';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/button/button.css', [ 'shelfgrid' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'button';
	}

	public function get_title() {
		return 'Button (ShelfGrid)';
	}

	public function get_icon() {
		return 'button';
	}

	public function get_keywords() {
		return [ 'button', 'link', 'cta', 'shelfgrid' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_button', [ 'label' => 'Button' ] );

		$this->add_control( 'text', [
			'label'   => 'Text',
			'type'    => Controls::TEXT,
			'default' => 'Click here',
		] );
		$this->add_control( 'link', [
			'label'   => 'Link',
			'type'    => Controls::URL,
			'default' => [ 'url' => '#' ],
		] );
		$this->add_control( 'selected_icon', [
			'label' => 'Icon',
			'type'  => Controls::ICONS,
		] );
		$this->add_control( 'icon_align', [
			'label'        => 'Icon Position',
			'type'         => Controls::CHOOSE,
			'inline'       => true,
			'toggle'       => false,
			'default'      => 'row',
			'options'      => [
				'row'         => [ 'title' => 'Before', 'icon' => 'arrow-left' ],
				'row-reverse' => [ 'title' => 'After', 'icon' => 'arrow-right' ],
			],
			'condition'    => [ 'selected_icon[library]!' => '' ],
			'prefix_class' => 'shelfgrid-button--icon-',
		] );
		$this->add_responsive_control( 'align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'options'   => [
				'left'   => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'  => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors' => [ '{{WRAPPER}}' => 'text-align: {{VALUE}};' ],
		] );
		$this->add_control( 'full_width', [
			'label'     => 'Full Width',
			'type'      => Controls::SWITCHER,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-button__link' => 'display: flex; width: 100%; justify-content: center;' ],
		] );
		// Registered after full_width, so its justify-content wins over full_width's centre.
		$this->add_responsive_control( 'content_justify', [
			'label'       => 'Content Alignment',
			'type'        => Controls::SELECT,
			'options'     => [ '' => 'Center (default)', 'flex-start' => 'Start', 'space-between' => 'Text and icon at the ends' ],
			'description' => 'Where the text and icon sit inside a full-width button (e.g. a sidebar list of links).',
			'condition'   => [ 'full_width' => 'yes' ],
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-button__link' => 'justify-content: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_button_style', [ 'label' => 'Button', 'tab' => Controls::TAB_STYLE ] );

		// Decoration None: no browser link underline out of the box.
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'typography',
			'selector'       => '{{WRAPPER}} .shelfgrid-button__link',
			'fields_options' => [ 'text_decoration' => [ 'default' => 'none' ] ],
		] );

		$this->start_controls_tabs( 'tabs_button_style' );

		$this->start_controls_tab( 'tab_button_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'text_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-button__link' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'background_color', [
			'label'     => 'Background Color',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-button__link' => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_button_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'hover_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-button__link:hover, {{WRAPPER}} .shelfgrid-button__link:focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'hover_background_color', [
			'label'     => 'Background Color',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-button__link:hover, {{WRAPPER}} .shelfgrid-button__link:focus' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'hover_border_color', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-button__link:hover, {{WRAPPER}} .shelfgrid-button__link:focus' => 'border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control( Group_Controls::BORDER, [
			'name'     => 'border',
			'selector' => '{{WRAPPER}} .shelfgrid-button__link',
		] );
		$this->add_responsive_control( 'border_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-button__link' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'     => 'box_shadow',
			'selector' => '{{WRAPPER}} .shelfgrid-button__link',
		] );
		$this->add_responsive_control( 'text_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-button__link' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		$this->register_icon_style_controls();
	}

	/* --- Style: icon (shown once an icon is picked) ---------------------- */

	protected function register_icon_style_controls() {
		$icon = '{{WRAPPER}} .shelfgrid-button__icon';

		$this->start_controls_section( 'section_icon_style', [
			'label'     => 'Icon',
			'tab'       => Controls::TAB_STYLE,
			'condition' => [ 'selected_icon[library]!' => '' ],
		] );
		$this->add_responsive_control( 'icon_indent', [
			'label'      => 'Icon Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'em', 'rem' ],
			'range'      => [ 'px' => [ 'max' => 50 ], 'em' => [ 'max' => 5 ] ],
			'default'    => [ 'size' => 8, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-button__link' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'icon_size', [
			'label'       => 'Size',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'em', 'rem' ],
			'range'       => [ 'px' => [ 'min' => 6, 'max' => 100 ], 'em' => [ 'min' => 0.5, 'max' => 5, 'step' => 0.1 ] ],
			'description' => 'Defaults to the button text size.',
			'selectors'   => [ $icon => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Defaults to the text colour.',
			'selectors'   => [ $icon => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_hover_color', [
			'label'     => 'Hover Color',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-button__link:hover .shelfgrid-button__icon, {{WRAPPER}} .shelfgrid-button__link:focus .shelfgrid-button__icon' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}
}

// Register this block on the bundled Block Controls hook, like every ShelfGrid block.
add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Button_Block() );
	}
);
