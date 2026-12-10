<?php
/**
 * Slider Thumb Nav (ShelfGrid Slider "Coral" skin): one navigation unit made of a
 * "01 / 05" counter, a thumbnail of the next (or current) slide with a big faint
 * number, and a stacked prev / next arrow pair. Synced with the slider it sits
 * in (or the nearest one / a named one); the thumbnail is read from the
 * slide's own background, so nothing extra has to be set. Bound by slider.js.
 *
 * Every look is a control default written per block; slider-src/105-thumb-nav.css
 * keeps structure and motion only.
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

class Thumbnav_Block extends Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	const ARROW = '{{WRAPPER}} .shelfgrid-ps-tn__arrow';

	public function get_name() {
		return 'ps-nav-thumb';
	}

	public function get_title() {
		return 'Slider Thumb Nav';
	}

	public function get_icon() {
		return 'images-alt';
	}

	public function get_description() {
		return 'Arrows + thumbnail of the next slide + slide numbers, synced with the ShelfGrid Slider it sits in (or the nearest one).';
	}

	public function get_keywords() {
		return [ 'arrows', 'thumbnail', 'counter', 'numbers', 'navigation', 'slider', 'prime' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-pstn-';
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	private static function bi( $name, $path ) {
		return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => $path, 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_parts', [ 'label' => 'Parts' ] );
		$this->add_control( 'show_counter', [
			'label'   => 'Counter (01 / 05)',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'show_thumb', [
			'label'   => 'Thumbnail',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'thumb_of', [
			'label'     => 'Thumbnail Shows',
			'type'      => Controls::SELECT,
			'default'   => 'next',
			'options'   => [ 'next' => 'Next slide (click to go there)', 'current' => 'Current slide' ],
			'condition' => [ 'show_thumb' => 'yes' ],
		] );
		$this->add_control( 'show_big', [
			'label'     => 'Big Number Behind Thumbnail',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'show_thumb' => 'yes' ],
		] );
		$this->add_control( 'show_arrows', [
			'label'   => 'Arrows',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'arrows_layout', [
			'label'        => 'Arrows Layout',
			'type'         => Controls::SELECT,
			'default'      => 'column',
			'options'      => [ 'column' => 'Stacked', 'row' => 'Side by side' ],
			'prefix_class' => 'shelfgrid-ps-tn--arrows-',
			'condition'    => [ 'show_arrows' => 'yes' ],
		] );
		$this->add_control( 'prev_icon', [
			'label'     => 'Previous Icon',
			'type'      => Controls::ICONS,
			'default'   => self::bi( 'chevron-left', '<path fill-rule="evenodd" d="M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0"/>' ),
			'condition' => [ 'show_arrows' => 'yes' ],
		] );
		$this->add_control( 'next_icon', [
			'label'     => 'Next Icon',
			'type'      => Controls::ICONS,
			'default'   => self::bi( 'chevron-right', '<path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708"/>' ),
			'condition' => [ 'show_arrows' => 'yes' ],
		] );
		$this->add_control( 'target', [
			'label'       => 'Slider CSS Class',
			'type'        => Controls::TEXT,
			'placeholder' => 'auto',
			'separator'   => 'before',
			'description' => 'Leave empty to drive the slider this block sits in (or the nearest one on the page).',
		] );
		$this->end_controls_section();

		/* General ------------------------------------------------------ */
		$this->start_controls_section( 'style_general', [
			'label'      => 'General',
			'tab'        => Controls::TAB_STYLE,
			'conditions' => [
				'relation' => 'and',
				'terms'    => [
					[ 'name' => 'show_counter', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_thumb', 'operator' => '===', 'value' => 'yes' ],
				],
			],
		] );
		$this->add_responsive_control( 'media_gap', [
			'label'       => 'Counter / Thumbnail Spacing',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'     => self::px( 14 ),
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-ps-tn__media' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Counter ------------------------------------------------------ */
		$this->start_controls_section( 'style_counter', [ 'label' => 'Counter', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_counter' => 'yes' ] ] );
		$this->add_control( 'counter_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps-tn__counter' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'counter_typography',
			'selector'       => '{{WRAPPER}} .shelfgrid-ps-tn__counter',
			'fields_options' => [
				'font_size'   => [ 'default' => self::px( 20 ) ],
				'font_weight' => [ 'default' => '600' ],
				'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
			],
		] );
		$this->add_control( 'counter_gap', [
			'label'      => 'Number Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 14 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-tn__counter' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Thumbnail ---------------------------------------------------- */
		$this->start_controls_section( 'style_thumb', [ 'label' => 'Thumbnail', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_thumb' => 'yes' ] ] );
		$this->add_responsive_control( 'thumb_w', [
			'label'      => 'Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 40, 'max' => 500 ] ],
			'default'    => self::px( 165 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-tn__thumb' => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'thumb_h', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 30, 'max' => 400 ] ],
			'default'    => self::px( 110 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-tn__thumb' => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'thumb_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 0 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-tn__img' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'           => 'thumb_shadow',
			'selector'       => '{{WRAPPER}} .shelfgrid-ps-tn__img',
			'fields_options' => [
				'box_shadow' => [ 'default' => [ 'horizontal' => 0, 'vertical' => 14, 'blur' => 34, 'spread' => 0, 'color' => 'rgba(0, 0, 0, 0.3)' ] ],
			],
		] );
		$this->add_responsive_control( 'big_size', [
			'label'      => 'Big Number Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 300 ] ],
			'default'    => self::px( 146 ),
			'separator'  => 'before',
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-tn__big' => 'font-size: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'show_big' => 'yes' ],
		] );
		$this->add_control( 'big_weight', [
			'label'     => 'Big Number Weight',
			'type'      => Controls::SELECT,
			'default'   => '900',
			'options'   => [ '100' => '100', '200' => '200', '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800', '900' => '900' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps-tn__big' => 'font-weight: {{VALUE}};' ],
			'condition' => [ 'show_big' => 'yes' ],
		] );
		$this->add_control( 'big_color', [
			'label'     => 'Big Number Color',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255,255,255,0.2)',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps-tn__big' => 'color: {{VALUE}};' ],
			'condition' => [ 'show_big' => 'yes' ],
		] );
		$this->end_controls_section();

		/* Arrows ------------------------------------------------------- */
		$this->start_controls_section( 'style_arrows', [ 'label' => 'Arrows', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_arrows' => 'yes' ] ] );
		$this->add_responsive_control( 'arrow_size', [
			'label'      => 'Button Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 120 ] ],
			'default'    => self::px( 55 ),
			'selectors'  => [ self::ARROW => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'arrow_icon', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 48 ] ],
			'default'    => self::px( 14 ),
			'selectors'  => [ self::ARROW . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'tabs_arrows' );
		$this->start_controls_tab( 'tab_a_n', [ 'label' => 'Normal' ] );
		$this->add_control( 'arrow_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ self::ARROW => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'arrow_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#000000',
			'selectors' => [ self::ARROW => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_a_h', [ 'label' => 'Hover' ] );
		$this->add_control( 'arrow_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#fe506c',
			'selectors' => [ self::ARROW . ':hover, ' . self::ARROW . ':focus-visible' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'arrow_color_hover', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ self::ARROW . ':hover, ' . self::ARROW . ':focus-visible' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}
}
