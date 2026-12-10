<?php
/**
 * Slider Progress Tabs: one tab per slide with a circular progress ring and
 * the slide's Title. The active tab fills and its ring draws while the slide
 * shows (Pixify home-04). Bound to a ShelfGrid Slider like Slider Pagination; the
 * list is built by assets/slider.js (pagination style "progress").
 *
 * Every look is a control default written per block; slider-src/155-progress-tabs.css
 * keeps structure and the ring animation only.
 *
 * @package SHELFGRID_Prime_Slider
 */

namespace SHELFGRID_PS\Blocks;

use SHELFGRID_BC\Block_Base;
use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID_PS\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Progress_Block extends Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	const LIST_SEL = '{{WRAPPER}} .shelfgrid-pspt__list';
	const TAB      = '{{WRAPPER}} .shelfgrid-pspt__tab';
	const TAB_ON   = '{{WRAPPER}} .shelfgrid-pspt__tab.is-active';

	public function get_name() {
		return 'ps-nav-progress';
	}

	public function get_title() {
		return 'Slider Progress Tabs';
	}

	public function get_icon() {
		return 'update';
	}

	public function get_description() {
		return 'Tabs with a circular progress ring and the slide title; the active tab fills and its ring draws while the slide shows.';
	}

	public function get_keywords() {
		return [ 'pagination', 'progress', 'ring', 'tabs', 'thumbs', 'titles', 'slider', 'prime' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-pspt-';
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_progress', [ 'label' => 'Progress Tabs' ] );
		$this->add_control( 'labels_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Each tab shows its slide\'s Title (Slide › Title).',
		] );
		$this->add_control( 'direction', [
			'label'        => 'Direction',
			'type'         => Controls::CHOOSE,
			'inline'       => true,
			'toggle'       => false,
			'default'      => 'row',
			'options'      => [
				'row'    => [ 'title' => 'Horizontal', 'icon' => 'arrow-right' ],
				'column' => [ 'title' => 'Vertical', 'icon' => 'arrow-down' ],
			],
			'prefix_class' => 'shelfgrid-pspt--dir-',
		] );
		$this->add_control( 'equal', [
			'label'        => 'Equal Width Tabs',
			'type'         => Controls::SWITCHER,
			'default'      => 'yes',
			'prefix_class' => 'shelfgrid-pspt--equal-',
		] );
		$this->add_control( 'ring_time', [
			'label'       => 'Ring Fill Time (ms)',
			'type'        => Controls::NUMBER,
			'min'         => 0,
			'max'         => 60000,
			'step'        => 100,
			'default'     => 0,
			'description' => '0 = the slider\'s autoplay interval.',
		] );
		$this->add_control( 'ring_delay', [
			'label'     => 'Ring Delay (ms)',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'max'       => 10000,
			'step'      => 100,
			'default'   => 0,
			'selectors' => [ '{{WRAPPER}} .is-active > .shelfgrid-pspt__ring circle + circle' => 'animation-delay: {{VALUE}}ms;' ],
		] );
		$this->add_control( 'target', [
			'label'       => 'Slider CSS Class',
			'type'        => Controls::TEXT,
			'placeholder' => 'auto',
			'separator'   => 'before',
			'description' => 'Leave empty to follow the slider this block sits in (or the nearest one on the page).',
		] );
		$this->end_controls_section();

		/* General (the bar) -------------------------------------------- */
		$this->start_controls_section( 'section_bar', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'bar_width', [
			'label'      => 'Max Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 100, 'max' => 1600 ] ],
			'default'    => self::px( 680 ),
			'selectors'  => [ self::LIST_SEL => 'max-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'bar_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255,255,255,0.08)',
			'selectors' => [ self::LIST_SEL => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'bar_blur', [
			'label'     => 'Backdrop Blur (px)',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'max'       => 60,
			'default'   => 24,
			'selectors' => [ self::LIST_SEL => '-webkit-backdrop-filter: blur({{VALUE}}px); backdrop-filter: blur({{VALUE}}px);' ],
		] );
		$this->add_responsive_control( 'bar_pad', [
			'label'      => 'Padding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ self::LIST_SEL => 'padding: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'bar_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ self::LIST_SEL => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'           => 'bar_shadow',
			'selector'       => self::LIST_SEL,
			'fields_options' => [
				'box_shadow' => [ 'default' => [ 'horizontal' => -8, 'vertical' => 8, 'blur' => 24, 'spread' => 0, 'color' => 'rgba(0, 0, 0, 0.12)' ] ],
			],
		] );
		$this->add_responsive_control( 'gap', [
			'label'      => 'Tab Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 0 ),
			'selectors'  => [ self::LIST_SEL => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Tabs --------------------------------------------------------- */
		$this->start_controls_section( 'section_tab', [ 'label' => 'Tabs', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'typography',
			'selector'       => '{{WRAPPER}} .shelfgrid-pspt__label',
			'fields_options' => [
				'font_family'    => [ 'default' => 'Inter' ],
				'font_size'      => [ 'default' => self::px( 16 ) ],
				'font_weight'    => [ 'default' => '500' ],
				'line_height'    => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ],
				'text_transform' => [ 'default' => 'capitalize' ],
			],
		] );
		$this->add_control( 'tab_pad', [
			'label'      => 'Tab Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => [ 'top' => 10, 'right' => 16, 'bottom' => 10, 'left' => 16, 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ self::TAB => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'tab_radius', [
			'label'      => 'Tab Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ self::TAB => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'tab_gap', [
			'label'      => 'Ring / Title Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ self::TAB => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'tabs_tab' );
		$this->start_controls_tab( 'tab_tab_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255,255,255,0.8)',
			'selectors' => [ self::TAB => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'tab_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ self::TAB => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_tab_active', [ 'label' => 'Active' ] );
		$this->add_control( 'active_color', [
			'label'     => 'Active Text',
			'type'      => Controls::COLOR,
			'default'   => '#ff2727',
			'selectors' => [ self::TAB_ON => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'active_bg', [
			'label'     => 'Active Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ self::TAB_ON => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Ring --------------------------------------------------------- */
		$this->start_controls_section( 'section_ring', [ 'label' => 'Ring', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'ring_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 12, 'max' => 60 ] ],
			'default'    => self::px( 24 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-pspt__ring' => 'flex-basis: {{SIZE}}{{UNIT}}; width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'ring_width', [
			'label'     => 'Stroke Width',
			'type'      => Controls::NUMBER,
			'min'       => 0.5,
			'max'       => 8,
			'step'      => 0.5,
			'default'   => 2.5,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-pspt__ring circle' => 'stroke-width: {{VALUE}};' ],
		] );
		$this->add_control( 'ring_track', [
			'label'     => 'Track',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255,255,255,0.24)',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-pspt__ring circle:first-child' => 'stroke: {{VALUE}};' ],
		] );
		$this->add_control( 'ring_track_active', [
			'label'     => 'Active Track',
			'type'      => Controls::COLOR,
			'default'   => '#ffe6e3',
			'selectors' => [ '{{WRAPPER}} .is-active > .shelfgrid-pspt__ring circle:first-child' => 'stroke: {{VALUE}};' ],
		] );
		$this->add_control( 'ring_fill', [
			'label'     => 'Fill',
			'type'      => Controls::COLOR,
			'default'   => '#ff2727',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-pspt__ring circle + circle' => 'stroke: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}
}
