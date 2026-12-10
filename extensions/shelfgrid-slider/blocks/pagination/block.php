<?php
/**
 * Slider Pagination: dots / lines / numbers / fraction / current number as its
 * own block, synced with a ShelfGrid Slider found the same way as Slider Arrows.
 * The list is built by assets/slider.js once the slider has mounted; the
 * editor preview shows sample items.
 *
 * The dot / line / bar sizes and colours stay --shelfgrid-ps-np-* variables:
 * the style presets in several slider-src sections (and saved Custom CSS) read
 * them. Everything else is a control default written per block.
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

class Pagination_Block extends Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	const DOT_STYLES  = [ 'dots', 'squares', 'circles', 'lines', 'track', 'tabs', 'ring', 'pill' ];
	const TEXT_STYLES = [ 'numbers', 'fraction', 'fraction-bar', 'current', 'counter' ];
	const NUMBERS     = '{{WRAPPER}}.shelfgrid-ps-nav-pag--numbers .shelfgrid-ps-nav-pag__item';

	public function get_name() {
		return 'ps-nav-pagination';
	}

	public function get_title() {
		return 'Slider Pagination';
	}

	public function get_icon() {
		return 'ellipsis';
	}

	public function get_description() {
		return 'Dots, lines, numbers or a counter that follow the ShelfGrid Slider they sit in (or the nearest one).';
	}

	public function get_keywords() {
		return [ 'pagination', 'dots', 'numbers', 'counter', 'bullets', 'slider', 'prime' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-psp-';
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_pagination', [ 'label' => 'Pagination' ] );
		$this->add_control( 'style', [
			'label'        => 'Style',
			'type'         => Controls::SELECT,
			'default'      => 'counter',
			'options'      => [
				'counter'  => 'Counter: current — total (01 —— 05)',
				'dots'     => 'Dots',
				'squares'  => 'Squares (active one outlined + pulse)',
				'circles'  => 'Circles (dot in a ring, active one outlined)',
				'lines'    => 'Lines',
				'numbers'  => 'Numbers (01 02 03)',
				'fraction' => 'Fraction (01 / 05)',
				'fraction-bar' => 'Fraction + bar (01 ▬ 05, staggered)',
				'current'  => 'Line + current number (—— 03)',
				'track'    => 'Track (one bar, active segment lit)',
				'tabs'     => 'Tabs (slide titles, active tab filled)',
				'ring'     => 'Ring (dots; the active one draws a progress ring)',
				'pill'     => 'Pill (dots; the active one stretches and fills with the autoplay time)',
			],
			'prefix_class' => 'shelfgrid-ps-nav-pag--',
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
			'prefix_class' => 'shelfgrid-ps-nav-pag--dir-',
			'condition'    => [ 'style' => [ 'dots', 'squares', 'circles', 'lines', 'numbers', 'fraction', 'track', 'tabs', 'ring', 'pill' ] ],
		] );
		$this->add_control( 'pad', [
			'label'       => 'Leading Zero (01)',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Off: 1 / 3 instead of 01 / 03.',
			'condition'   => [ 'style' => [ 'numbers', 'fraction', 'fraction-bar', 'current', 'counter' ] ],
		] );
		$this->add_control( 'target', [
			'label'       => 'Slider CSS Class',
			'type'        => Controls::TEXT,
			'placeholder' => 'auto',
			'separator'   => 'before',
			'description' => 'Leave empty to follow the slider this block sits in (or the nearest one on the page).',
		] );
		$this->end_controls_section();

		/* General ------------------------------------------------------ */
		$this->start_controls_section( 'section_style', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'gap', [
			'label'       => 'Spacing',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'description' => 'Empty: the style\'s own spacing (12px for most).',
			'selectors'   => [ '{{WRAPPER}}' => '--shelfgrid-ps-np-gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'tabs_colors' );
		$this->start_controls_tab( 'tab_color_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Inactive items. Empty: the slide text colour, faded.',
			'selectors'   => [ '{{WRAPPER}}' => '--shelfgrid-ps-np-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_color_active', [ 'label' => 'Active' ] );
		$this->add_control( 'active', [
			'label'       => 'Active Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty: the slide text colour.',
			'selectors'   => [ '{{WRAPPER}}' => '--shelfgrid-ps-np-active: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Dots, lines and bars ----------------------------------------- */
		$this->start_controls_section( 'section_dots_style', [
			'label'     => 'Dots / Lines',
			'tab'       => Controls::TAB_STYLE,
			'condition' => [ 'style' => array_merge( self::DOT_STYLES, [ 'fraction-bar', 'current', 'counter' ] ) ],
		] );
		$this->add_responsive_control( 'size', [
			'label'       => 'Dot / Line Size',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 4, 'max' => 60 ] ],
			'description' => 'Empty: the style\'s own size (10px for most).',
			'selectors'   => [ '{{WRAPPER}}' => '--shelfgrid-ps-np-size: {{SIZE}}{{UNIT}};' ],
			'condition'   => [ 'style' => [ 'dots', 'squares', 'circles', 'lines', 'current', 'counter', 'track', 'pill' ] ],
		] );
		$this->add_control( 'active_scale', [
			'label'     => 'Active Dot Scale',
			'type'      => Controls::NUMBER,
			'min'       => 1,
			'max'       => 4,
			'step'      => 0.1,
			'default'   => 1.3,
			'selectors' => [ '{{WRAPPER}}.shelfgrid-ps-nav-pag--dots .shelfgrid-ps-nav-pag__item.is-active' => 'transform: scale({{VALUE}});' ],
			'condition' => [ 'style' => 'dots' ],
		] );
		$this->add_responsive_control( 'ring_size', [
			'label'      => 'Ring Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 12, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}}' => '--shelfgrid-ps-np-ring: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'style' => 'circles' ],
		] );
		$this->add_control( 'ring_color', [
			'label'       => 'Ring Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty: the active colour.',
			'selectors'   => [ '{{WRAPPER}}' => '--shelfgrid-ps-np-ring-c: {{VALUE}};' ],
			'condition'   => [ 'style' => 'circles' ],
		] );
		$this->add_control( 'bar_width', [
			'label'      => 'Bar Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 800 ] ],
			'selectors'  => [ '{{WRAPPER}}' => '--shelfgrid-ps-np-bar: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'style' => [ 'fraction-bar', 'track' ] ],
		] );
		$this->add_control( 'bar_track', [
			'label'     => 'Bar Track Color',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}}' => '--shelfgrid-ps-np-track: {{VALUE}};' ],
			'condition' => [ 'style' => [ 'fraction-bar', 'track' ] ],
		] );
		$this->end_controls_section();

		/* Numbers ------------------------------------------------------ */
		$this->start_controls_section( 'section_numbers_style', [ 'label' => 'Numbers', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'style' => self::TEXT_STYLES ] ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'typography',
			'selector'       => '{{WRAPPER}} .shelfgrid-ps-nav-pag__num, {{WRAPPER}} .shelfgrid-ps-nav-pag__fraction',
			'condition'      => [ 'style' => [ 'numbers', 'fraction', 'current', 'counter' ] ],
			'fields_options' => [
				'font_size'      => [ 'default' => self::px( 15 ) ],
				'font_weight'    => [ 'default' => '600' ],
				'line_height'    => [ 'default' => [ 'size' => 1, 'unit' => '' ] ],
				'letter_spacing' => [ 'default' => [ 'size' => 0.06, 'unit' => 'em' ] ],
			],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'fbar_typography',
			'label'          => 'Fraction + Bar Typography',
			'selector'       => '{{WRAPPER}} .shelfgrid-ps-nav-pag__fbar',
			'condition'      => [ 'style' => 'fraction-bar' ],
			'fields_options' => [
				'font_size'   => [ 'default' => self::px( 16 ) ],
				'line_height' => [ 'default' => [ 'size' => 1.5, 'unit' => '' ] ],
			],
		] );
		$this->add_control( 'num_pad', [
			'label'      => 'Number Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 4, 2, 4, 2 ),
			'selectors'  => [ self::NUMBERS => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			'condition'  => [ 'style' => 'numbers' ],
		] );
		$this->add_control( 'num_scale', [
			'label'       => 'Inactive Number Scale',
			'type'        => Controls::NUMBER,
			'min'         => 0.3,
			'max'         => 1,
			'step'        => 0.01,
			'default'     => 1,
			'description' => 'Numbers style: inactive numbers shrink to this (Norebro 0.69).',
			'selectors'   => [ self::NUMBERS . ':not(.is-active)' => 'transform: scale({{VALUE}});' ],
			'condition'   => [ 'style' => 'numbers' ],
		] );
		$this->add_control( 'num_line', [
			'label'       => 'Active Underline',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'     => self::px( 2 ),
			'description' => 'Numbers style.',
			'selectors'   => [ self::NUMBERS . '::after' => 'height: {{SIZE}}{{UNIT}};' ],
			'condition'   => [ 'style' => 'numbers' ],
		] );
		$this->add_control( 'frac_gap', [
			'label'       => 'Number Spacing',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'     => self::px( 8 ),
			'description' => 'Between the current number, the separator and the total (horizontal).',
			'selectors'   => [ '{{WRAPPER}}:where(:not(.shelfgrid-ps-nav-pag--dir-column)) .shelfgrid-ps-nav-pag__fraction' => 'gap: {{SIZE}}{{UNIT}};' ],
			'condition'   => [ 'style' => [ 'fraction', 'current' ] ],
		] );
		$this->add_control( 'counter_gap', [
			'label'      => 'Number Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-nav-pag__counter' => 'gap: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'style' => 'counter' ],
		] );
		$this->add_responsive_control( 'cur_size', [
			'label'       => 'Current Number Size',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 10, 'max' => 160 ] ],
			'description' => 'Bigger current number (Avo: 60 over a 40 total).',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-ps-nav-pag__fraction .shelfgrid-ps-nav-pag__cur' => 'font-size: {{SIZE}}{{UNIT}};' ],
			'condition'   => [ 'style' => [ 'fraction', 'current' ] ],
		] );
		$this->add_control( 'cur_outline', [
			'label'        => 'Outlined Current Number',
			'type'         => Controls::SWITCHER,
			'prefix_class' => 'shelfgrid-ps-nav-pag--cur-outline-',
			'condition'    => [ 'style' => [ 'fraction', 'current' ] ],
		] );
		$this->add_control( 'cur_stroke', [
			'label'      => 'Outline Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0.5, 'max' => 4, 'step' => 0.5 ] ],
			'default'    => [ 'size' => 0.5, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}}' => '--shelfgrid-ps-np-stroke: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'style' => [ 'fraction', 'current' ], 'cur_outline' => 'yes' ],
		] );
		$this->add_responsive_control( 'sep_size', [
			'label'      => 'Separator Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-nav-pag__sep' => 'font-size: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'style' => 'fraction' ],
		] );
		$this->end_controls_section();
	}
}
