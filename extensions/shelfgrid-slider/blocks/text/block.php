<?php
/**
 * Slider Text: a paragraph layer built on the framework controls.
 *
 * Every look is a control default written into the post CSS. The Size preset
 * writes its declarations at :where() strength, so Typography / Color win.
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

class Text_Block extends Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	/** Paragraph element. */
	const T = '{{WRAPPER}} .shelfgrid-ps-text__body';

	public function get_name() {
		return 'ps-text';
	}

	public function get_title() {
		return 'Slider Text';
	}

	public function get_icon() {
		return 'editor-paragraph';
	}

	public function get_description() {
		return 'Paragraph layer for ShelfGrid Slider slides.';
	}

	public function get_keywords() {
		return [ 'text', 'paragraph', 'description', 'slider', 'prime' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-pst-';
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	protected function register_controls() {
		$t = self::T;

		$this->start_controls_section( 'section_text', [ 'label' => 'Text' ] );
		$this->add_control( 'text', [
			'label'       => 'Text',
			'type'        => Controls::TEXTAREA,
			'rows'        => 5,
			'default'     => 'Describe this slide in a sentence or two.',
			'description' => 'Basic HTML allowed: <em>, <strong>, <a>, <br>.',
		] );
		$this->add_control( 'size', [
			'label'                => 'Size',
			'type'                 => Controls::SELECT,
			'default'              => 'lead',
			'options'              => [ 'lead' => 'Lead (large)', 'body' => 'Body', 'small' => 'Small' ],
			'description'          => 'A starting size. Style › Text › Typography overrides it.',
			'prefix_class'         => 'shelfgrid-ps-text--',
			// :where() keeps the preset at one class, as it was in slider.css; Typography / Color win.
			'selectors_dictionary' => [
				'lead'  => 'font-size: clamp(1rem, 0.92rem + 0.35vw, 1.2rem); line-height: 1.6; opacity: 0.88',
				'body'  => 'font-size: 1rem; line-height: 1.65; opacity: 0.85',
				'small' => 'font-size: 0.875rem; line-height: 1.6; opacity: 0.8',
			],
			'selectors'            => [ '{{WRAPPER}} :where(.shelfgrid-ps-text__body)' => '{{VALUE}};' ],
		] );
		$this->add_control( 'line_above', [
			'label'        => 'Accent Line Above',
			'type'         => Controls::SWITCHER,
			'description'  => 'A short line in the accent colour above the text.',
			'prefix_class' => 'shelfgrid-ps-text--line-',
		] );
		$this->end_controls_section();

		/* STYLE: Text (general) -------------------------------------------- */
		$this->start_controls_section( 'section_style', [ 'label' => 'Text', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'align', [
			'label'       => 'Alignment',
			'type'        => Controls::CHOOSE,
			'options'     => [
				'left'    => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center'  => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'   => [ 'title' => 'Right', 'icon' => 'align-right' ],
				'justify' => [ 'title' => 'Justified', 'icon' => 'align-justify' ],
			],
			'description' => 'Empty: follows the slide.',
			'selectors'   => [ '{{WRAPPER}}' => 'text-align: {{VALUE}};' ],
		] );
		$this->add_control( 'color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty: the slide text colour, slightly faded (Size preset).',
			'selectors'   => [ $t => 'color: {{VALUE}}; opacity: 1;' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'     => 'typography',
			'selector' => $t,
		] );
		$this->add_responsive_control( 'max_width', [
			'label'      => 'Max Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'ch', '%' ],
			'range'      => [ 'px' => [ 'min' => 120, 'max' => 1200 ], 'ch' => [ 'min' => 20, 'max' => 120 ] ],
			// On the block itself, so the slide's alignment (left / centre / right) places it.
			'selectors'  => [ '{{WRAPPER}}' => 'max-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* STYLE: Links inside the text ------------------------------------- */
		$this->start_controls_section( 'section_links', [ 'label' => 'Links', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'link_color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty: the text colour.',
			'selectors'   => [ $t . ' a' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'link_underline_offset', [
			'label'      => 'Underline Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 12 ] ],
			'default'    => self::px( 3 ),
			'selectors'  => [ $t . ' a' => 'text-underline-offset: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* STYLE: Accent line above ----------------------------------------- */
		$on = [ 'line_above' => 'yes' ];
		$px = static function ( $id, $label, $default, $max, array $extra = [] ) use ( $on ) {
			return $extra + [
				'label'      => $label,
				'type'       => Controls::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => $max ] ],
				'default'    => [ 'size' => $default, 'unit' => 'px' ],
				'condition'  => $on,
			];
		};
		$this->start_controls_section( 'section_line', [
			'label'     => 'Accent Line',
			'tab'       => Controls::TAB_STYLE,
			'condition' => $on,
		] );
		$this->add_control( 'line_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'var(--shelfgrid-ps-accent)',
			'condition' => $on,
			// A background stripe, so it follows the text alignment (shared --shelfgrid-ps-align).
			'selectors' => [ $t => 'background-image: linear-gradient({{VALUE}}, {{VALUE}}); background-repeat: no-repeat; background-position: var(--shelfgrid-ps-align, left) top;' ],
		] );
		$this->add_control( 'line_length_min', $px( 'line_length_min', 'Length: Shortest', 60, 400 ) );
		$this->add_control( 'line_length_vw', [
			'label'       => 'Length: Screen Share (vw)',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'vw' ],
			'range'       => [ 'vw' => [ 'min' => 0, 'max' => 30, 'step' => 0.5 ] ],
			'default'     => [ 'size' => 7, 'unit' => 'vw' ],
			'description' => 'The line grows with the screen between the shortest and longest length.',
			'condition'   => $on,
			'selectors'   => [ $t => 'background-size: clamp({{line_length_min.SIZE}}{{line_length_min.UNIT}}, {{SIZE}}{{UNIT}}, {{line_length_max.SIZE}}{{line_length_max.UNIT}}) {{line_thickness.SIZE}}{{line_thickness.UNIT}};' ],
		] );
		$this->add_control( 'line_length_max', $px( 'line_length_max', 'Length: Longest', 90, 400 ) );
		$this->add_control( 'line_thickness', $px( 'line_thickness', 'Thickness', 2, 20, [ 'range' => [ 'px' => [ 'min' => 1, 'max' => 20 ] ] ] ) );
		$this->add_control( 'line_space_min', $px( 'line_space_min', 'Space Below Line: Smallest', 10, 100 ) );
		$this->add_control( 'line_space_vw', [
			'label'       => 'Space Below Line: Screen Share (vw)',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'vw' ],
			'range'       => [ 'vw' => [ 'min' => 0, 'max' => 20, 'step' => 0.5 ] ],
			'default'     => [ 'size' => 3, 'unit' => 'vw' ],
			'description' => 'Measured from the bottom of the line to the text.',
			'condition'   => $on,
			'selectors'   => [ $t => 'padding-top: calc(clamp({{line_space_min.SIZE}}{{line_space_min.UNIT}}, {{SIZE}}{{UNIT}}, {{line_space_max.SIZE}}{{line_space_max.UNIT}}) + {{line_thickness.SIZE}}{{line_thickness.UNIT}});' ],
		] );
		$this->add_control( 'line_space_max', $px( 'line_space_max', 'Space Below Line: Largest', 20, 100 ) );
		$this->end_controls_section();
	}
}
