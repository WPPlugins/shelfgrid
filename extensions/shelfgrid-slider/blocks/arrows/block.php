<?php
/**
 * Slider Arrows: previous / next buttons as their own block, synced with a
 * ShelfGrid Slider. The slider is found automatically: the one the block sits in,
 * else the nearest slider on the page, else the one named in "Slider CSS Class".
 * assets/slider.js binds them once the slider has mounted.
 *
 * Every look is a control default written per block; slider-src/065-arrows-block.css
 * keeps structure, the shape presets and the hover motion only.
 *
 * @package SHELFGRID_Prime_Slider
 */

namespace SHELFGRID_PS\Blocks;

use SHELFGRID_BC\Block_Base;
use SHELFGRID_BC\Controls;
use SHELFGRID_PS\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Arrows_Block extends Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	/** Buttons that draw a box (every shape but "Icon only"); :where() keeps Custom CSS able to override. */
	const BOX = '{{WRAPPER}}:where(:not(.shelfgrid-ps-nav-arrows--shape-plain)) .shelfgrid-ps-nav-arrow';

	public function get_name() {
		return 'ps-nav-arrows'; // class shelfgrid-ps-nav-arrows (shelfgrid-ps-arrows belongs to the slider's own arrows)
	}

	public function get_title() {
		return 'Slider Arrows';
	}

	public function get_icon() {
		return 'leftright';
	}

	public function get_description() {
		return 'Previous / next buttons that drive the ShelfGrid Slider they sit in (or the nearest one).';
	}

	public function get_keywords() {
		return [ 'arrows', 'navigation', 'prev', 'next', 'slider', 'prime' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-psa-';
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	private static function bi( $name, $path ) {
		return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => $path, 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_arrows', [ 'label' => 'Arrows' ] );
		$this->add_control( 'prev_icon', [
			'label'   => 'Previous Icon',
			'type'    => Controls::ICONS,
			'default' => self::bi( 'arrow-left', '<path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8"/>' ),
		] );
		$this->add_control( 'next_icon', [
			'label'   => 'Next Icon',
			'type'    => Controls::ICONS,
			'default' => self::bi( 'arrow-right', '<path fill-rule="evenodd" d="M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8"/>' ),
		] );
		$this->add_control( 'direction', [
			'label'        => 'Layout',
			'type'         => Controls::CHOOSE,
			'inline'       => true,
			'toggle'       => false,
			'default'      => 'row',
			'options'      => [
				'row'    => [ 'title' => 'Side by side', 'icon' => 'arrow-right' ],
				'column' => [ 'title' => 'Stacked', 'icon' => 'arrow-down' ],
				'spread' => [ 'title' => 'Two sides (prev at the left edge, next at the right)', 'icon' => 'leftright' ],
			],
			'description'  => 'Two sides: set Advanced › Position to Absolute with Left and Right offsets (e.g. 25px each) and Top 50% + Vertical centre.',
			'prefix_class' => 'shelfgrid-ps-nav-arrows--',
		] );
		$this->add_control( 'next_first', [
			'label'        => 'Next Button First',
			'type'         => Controls::SWITCHER,
			'description'  => 'Next before Prev (on top when stacked).',
			'prefix_class' => 'shelfgrid-ps-nav-arrows--next-first-',
		] );
		$this->add_control( 'play_pause', [
			'label'       => 'Play / Pause Button',
			'type'        => Controls::SELECT,
			'default'     => '',
			'options'     => [ '' => 'None', 'before' => 'Before the arrows', 'after' => 'After the arrows' ],
			'description' => 'Pauses / resumes the slider\'s autoplay; a ring around it fills up until the next slide. Hidden when autoplay is off.',
		] );
		$this->add_control( 'divider', [
			'label'       => 'Divider Between',
			'type'        => Controls::SWITCHER,
			'description' => 'A thin line between the two buttons.',
		] );
		$this->add_control( 'target', [
			'label'       => 'Slider CSS Class',
			'type'        => Controls::TEXT,
			'placeholder' => 'auto',
			'separator'   => 'before',
			'description' => 'Leave empty to drive the slider this block sits in (or the nearest one on the page). To drive another slider, add a class to it under Advanced › CSS Classes and type it here.',
		] );
		$this->end_controls_section();

		/* General ------------------------------------------------------ */
		$this->start_controls_section( 'section_style', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'shape', [
			'label'        => 'Shape',
			'type'         => Controls::SELECT,
			'default'      => 'circle',
			'options'      => [ 'circle' => 'Circle', 'rounded' => 'Rounded', 'square' => 'Square', 'plain' => 'Icon only' ],
			'prefix_class' => 'shelfgrid-ps-nav-arrows--shape-',
		] );
		$this->add_control( 'hover_fx', [
			'label'        => 'Hover Effect',
			'type'         => Controls::SELECT,
			'default'      => 'nudge',
			'options'      => [ 'nudge' => 'Nudge', 'spin' => 'Spin 360°', '' => 'None' ],
			'prefix_class' => 'shelfgrid-ps-nav-arrows--fx-',
		] );
		$this->add_responsive_control( 'gap', [
			'label'      => 'Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-nav-arrows__inner' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Buttons ------------------------------------------------------ */
		$this->start_controls_section( 'section_buttons_style', [ 'label' => 'Buttons', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'size', [
			'label'       => 'Button Size',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 20, 'max' => 120 ] ],
			'default'     => self::px( 48 ),
			'description' => 'Not used by the "Icon only" shape.',
			// A sized button never shrinks, and neither does the block holding the pair: in a row
			// beside a 100%-wide container the flex row squeezed both (52px buttons drew 46.5px).
			'selectors'   => [
				self::BOX     => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; flex-shrink: 0;',
				'{{WRAPPER}}' => 'flex-shrink: 0;',
			],
		] );
		$this->add_responsive_control( 'icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 60 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-nav-arrow svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'border_width', [
			'label'      => 'Border Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-nav-arrow' => 'border-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'tabs_arrows' );
		$this->start_controls_tab( 'tab_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'color', [
			'label'       => 'Icon',
			'type'        => Controls::COLOR,
			'description' => 'Empty: the slide text colour.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-ps-nav-arrow' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ self::BOX => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'border', [
			'label'     => 'Border',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 45%, transparent)',
			'selectors' => [ self::BOX => 'border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'color_hover', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#111111',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps-nav-arrow:hover:not(:disabled), {{WRAPPER}} .shelfgrid-ps-nav-arrow:focus-visible' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'bg_hover', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'default'     => 'var(--shelfgrid-ps-text)',
			'description' => 'Default: the slider text colour.',
			'selectors'   => [ self::BOX . ':hover:not(:disabled), ' . self::BOX . ':focus-visible' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'border_hover', [
			'label'     => 'Border',
			'type'      => Controls::COLOR,
			'default'   => 'var(--shelfgrid-ps-text)',
			'selectors' => [ self::BOX . ':hover:not(:disabled), ' . self::BOX . ':focus-visible' => 'border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_disabled', [ 'label' => 'Disabled' ] );
		$this->add_control( 'disabled_opacity', [
			'label'       => 'Opacity',
			'type'        => Controls::NUMBER,
			'min'         => 0,
			'max'         => 1,
			'step'        => 0.05,
			'default'     => 0.35,
			'description' => 'At the first / last slide of a slider that does not loop.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-ps-nav-arrow:disabled' => 'opacity: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Play / Pause ------------------------------------------------- */
		$this->start_controls_section( 'section_play_style', [ 'label' => 'Play / Pause', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'play_pause!' => '' ] ] );
		$this->add_control( 'play_color', [
			'label'     => 'Play / Pause Icon',
			'type'      => Controls::COLOR,
			'default'   => 'currentColor',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps-nav-arrow--play .shelfgrid-ps-nav-play__pause, {{WRAPPER}} .shelfgrid-ps-nav-arrow--play .shelfgrid-ps-nav-play__play' => 'fill: {{VALUE}};' ],
			'condition' => [ 'play_pause!' => '' ],
		] );
		$this->add_control( 'ring_color', [
			'label'     => 'Progress Ring',
			'type'      => Controls::COLOR,
			'default'   => '#e0e0e0',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps-nav-ring__fill' => 'stroke: {{VALUE}};' ],
			'condition' => [ 'play_pause!' => '' ],
		] );
		$this->add_control( 'ring_track', [
			'label'     => 'Ring Track',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255, 255, 255, 0.25)',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps-nav-ring__track' => 'stroke: {{VALUE}};' ],
			'condition' => [ 'play_pause!' => '' ],
		] );
		$this->add_control( 'ring_width', [
			'label'     => 'Ring Width',
			'type'      => Controls::NUMBER,
			'min'       => 0.5,
			'max'       => 6,
			'step'      => 0.5,
			'default'   => 2,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps-nav-ring circle' => 'stroke-width: {{VALUE}};' ],
			'condition' => [ 'play_pause!' => '' ],
		] );
		$this->end_controls_section();

		/* Divider ------------------------------------------------------ */
		$this->start_controls_section( 'section_divider_style', [ 'label' => 'Divider', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'divider' => 'yes' ] ] );
		$this->add_responsive_control( 'divider_length', [
			'label'      => 'Length',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 120 ] ],
			'default'    => self::px( 24 ),
			'selectors'  => [
				'{{WRAPPER}} .shelfgrid-ps-nav-arrows__divider'                                       => 'height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}}.shelfgrid-ps-nav-arrows--column .shelfgrid-ps-nav-arrows__divider' => 'width: {{SIZE}}{{UNIT}};',
			],
			'condition'  => [ 'divider' => 'yes' ],
		] );
		$this->add_control( 'divider_width', [
			'label'      => 'Thickness',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 10 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [
				'{{WRAPPER}} .shelfgrid-ps-nav-arrows__divider'                                       => 'width: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}}.shelfgrid-ps-nav-arrows--column .shelfgrid-ps-nav-arrows__divider' => 'height: {{SIZE}}{{UNIT}};',
			],
			'condition'  => [ 'divider' => 'yes' ],
		] );
		$this->add_control( 'divider_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'currentColor',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps-nav-arrows__divider' => 'background-color: {{VALUE}};' ],
			'condition' => [ 'divider' => 'yes' ],
		] );
		$this->add_control( 'divider_opacity', [
			'label'     => 'Opacity',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'max'       => 1,
			'step'      => 0.05,
			'default'   => 0.4,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps-nav-arrows__divider' => 'opacity: {{VALUE}};' ],
			'condition' => [ 'divider' => 'yes' ],
		] );
		$this->end_controls_section();
	}
}
