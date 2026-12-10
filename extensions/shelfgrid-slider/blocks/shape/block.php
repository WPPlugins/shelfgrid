<?php
/**
 * Slider Shape: an inline SVG decoration layer (glass panels, line art)
 * that can stretch over the slide, replay a two-part intro on the active
 * slide and drift with the pointer.
 *
 * Every value is a control default written into the post CSS. slider.css
 * keeps the structure: Fit, the inactive-slide state and reduced motion.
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

class Shape_Block extends Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	/** "shape-line" parts while their slide is not active (the intro's start). */
	const LINE_OFF = '.splide__slide:not(.is-active) {{WRAPPER}} .shape-line';

	public function get_name() {
		return 'ps-shape';
	}

	public function get_title() {
		return 'Slider Shape (SVG)';
	}

	public function get_icon() {
		return 'art';
	}

	public function get_description() {
		return 'Inline SVG decoration for a slide: stretch it over the slide, animate its parts in on the active slide, let it drift with the pointer.';
	}

	public function get_keywords() {
		return [ 'shape', 'svg', 'decoration', 'glass', 'slider', 'prime' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-pssh-';
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_shape', [ 'label' => 'Shape' ] );
		$this->add_control( 'svg', [
			'label'       => 'SVG Code',
			'type'        => Controls::TEXTAREA,
			'rows'        => 8,
			'default'     => '<svg viewBox="0 0 100 100" preserveAspectRatio="none"><circle cx="50" cy="50" r="40" fill="none" stroke="#ffffff" stroke-opacity="0.3"/></svg>',
			'description' => 'Paste an <svg>. Scripts and event attributes are removed. Give parts class "shape-line" or "shape-color" to animate them (Intro below).',
		] );
		$this->add_control( 'fit', [
			'label'        => 'Fit',
			'type'         => Controls::SELECT,
			'default'      => 'cover',
			'options'      => [
				'cover'  => 'Stretch over the slide (behind the text)',
				'inline' => 'In the flow (use Width)',
			],
			'prefix_class' => 'shelfgrid-ps-shape--fit-',
		] );
		$this->add_control( 'magnet', [
			'label'       => 'Pointer Drift (px)',
			'type'        => Controls::NUMBER,
			'min'         => -200,
			'max'         => 200,
			'step'        => 1,
			'default'     => 0,
			'description' => 'Moves the shape with the pointer over the slider, up to half this distance each way. Negative moves it against the pointer. 0 = off.',
		] );
		$this->add_control( 'orbit', [
			'label'       => 'Orbit Time (seconds)',
			'type'        => Controls::NUMBER,
			'min'         => 0,
			'max'         => 120,
			'step'        => 0.5,
			'default'     => 0,
			'description' => 'Moves the part with class "shape-orbit" round the path with class "shape-path" (a circle or path), turning with it, once per this many seconds. 0 = off.',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_intro', [ 'label' => 'Intro (active slide)' ] );
		$this->add_control( 'intro', [
			'label'        => 'Animate Parts',
			'type'         => Controls::SWITCHER,
			'default'      => 'yes',
			'description'  => 'Each time the slide becomes active: "shape-line" parts turn, shrink and sharpen into place, then "shape-color" parts fade in. Timing: Style › Intro.',
			'prefix_class' => 'shelfgrid-ps-shape--intro-',
		] );
		$this->end_controls_section();

		/* STYLE: Shape ------------------------------------------------- */
		$this->start_controls_section( 'style_shape', [ 'label' => 'Shape', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'width', [
			'label'      => 'Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%', 'vw' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 2000 ] ],
			'selectors'  => [ '{{WRAPPER}}' => 'width: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'fit' => 'inline' ],
		] );
		$this->add_control( 'scale', [
			'label'     => 'Scale',
			'type'      => Controls::NUMBER,
			'min'       => 0.5,
			'max'       => 2,
			'step'      => 0.01,
			'default'   => 1,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps-shape__inner > svg' => 'scale: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* STYLE: Intro ------------------------------------------------- */
		$this->start_controls_section( 'style_intro', [
			'label'     => 'Intro',
			'tab'       => Controls::TAB_STYLE,
			'condition' => [ 'intro' => 'yes' ],
		] );
		$this->add_control( 'line_heading', [ 'type' => Controls::HEADING, 'label' => 'Lines ("shape-line")' ] );
		$this->add_control( 'line_scale', [
			'label'     => 'Start Scale',
			'type'      => Controls::NUMBER,
			'min'       => 0.2,
			'max'       => 3,
			'step'      => 0.05,
			'default'   => 1.3,
			'selectors' => [ self::LINE_OFF => 'transform: scale({{VALUE}}) rotate({{line_rotate.VALUE}}deg);' ],
			'condition' => [ 'intro' => 'yes' ],
		] );
		$this->add_control( 'line_rotate', [
			'label'     => 'Start Rotation (deg)',
			'type'      => Controls::NUMBER,
			'min'       => -180,
			'max'       => 180,
			'default'   => 26,
			'selectors' => [ self::LINE_OFF => 'transform: scale({{line_scale.VALUE}}) rotate({{VALUE}}deg);' ],
			'condition' => [ 'intro' => 'yes' ],
		] );
		$this->add_control( 'line_blur', [
			'label'      => 'Start Blur',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ self::LINE_OFF => 'filter: blur({{SIZE}}{{UNIT}});' ],
			'condition'  => [ 'intro' => 'yes' ],
		] );
		$this->add_control( 'line_duration', [
			'label'     => 'Duration (ms)',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'max'       => 10000,
			'step'      => 50,
			'default'   => 3000,
			'selectors' => [ '{{WRAPPER}} .shape-line' => 'transform-origin: center center; transition: transform {{VALUE}}ms ease, filter {{VALUE}}ms ease;' ],
			'condition' => [ 'intro' => 'yes' ],
		] );
		// After Duration: the transition shorthand resets the delay.
		$this->add_control( 'line_delay', [
			'label'     => 'Delay (ms)',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'max'       => 10000,
			'step'      => 50,
			'default'   => 500,
			'selectors' => [ '{{WRAPPER}} .shape-line' => 'transition-delay: {{VALUE}}ms;' ],
			'condition' => [ 'intro' => 'yes' ],
		] );
		$this->add_control( 'fill_heading', [ 'type' => Controls::HEADING, 'label' => 'Colour parts ("shape-color")', 'separator' => 'before' ] );
		$this->add_control( 'fill_duration', [
			'label'     => 'Fade Duration (ms)',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'max'       => 10000,
			'step'      => 50,
			'default'   => 1000,
			'selectors' => [ '{{WRAPPER}} .shape-color' => 'transition: opacity {{VALUE}}ms ease;' ],
			'condition' => [ 'intro' => 'yes' ],
		] );
		$this->add_control( 'fill_delay', [
			'label'     => 'Fade Delay (ms)',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'max'       => 10000,
			'step'      => 50,
			'default'   => 2700,
			'selectors' => [ '{{WRAPPER}} .shape-color' => 'transition-delay: {{VALUE}}ms;' ],
			'condition' => [ 'intro' => 'yes' ],
		] );
		$this->end_controls_section();
	}

	/**
	 * Inline SVG minus anything executable: script / iframe / object / embed
	 * elements, on* event attributes and javascript: links.
	 */
	public static function clean_svg( $svg ) {
		$svg = (string) $svg;
		$start = stripos( $svg, '<svg' );
		if ( false === $start ) {
			return '';
		}
		$svg = substr( $svg, $start );
		$svg = preg_replace( '#<(script|iframe|object|embed|style)\b[^>]*>.*?</\1\s*>#is', '', $svg );
		$svg = preg_replace( '#<(script|iframe|object|embed)\b[^>]*/?>#i', '', $svg );
		$svg = preg_replace( '#\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $svg );
		$svg = preg_replace( '#\s(xlink:)?href\s*=\s*("|\')\s*(javascript|data):[^"\']*\2#i', '', $svg );
		return $svg;
	}
}
