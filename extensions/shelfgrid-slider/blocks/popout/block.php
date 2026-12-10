<?php
/**
 * Pop-out Slider (Framed "Wedding" popout slider): a container repeater of
 * items. The active item's image sits in a scaled-down frame with a shadow
 * over a blurred copy of itself. Changing slides: the frame grows back to
 * full size and the blur clears, the backdrop slides out to the left while
 * the next one slides in from the right, then the new frame pops out and
 * its backdrop blurs. The blurred backdrop can also become the page body
 * background (a fixed layer behind the whole page) with the same
 * transition. Runtime: assets/popout.js.
 *
 * @package SHELFGRID_Prime_Slider
 */

namespace SHELFGRID_PS\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID_BC\Modules\Nested_Elements\Nested_Block_Base;
use SHELFGRID_PS\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Popout_Block extends Nested_Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	const ITEM   = 'shelfgrid/ps-popout-item';
	const SCRIPT = 'shelfgrid-ps-popout';
	const EASE   = 'cubic-bezier(0.785, 0.135, 0.15, 0.86)';

	public function get_name() {
		return 'ps-popout';
	}

	public function get_title() {
		return 'Pop-out Slider';
	}

	public function get_icon() {
		return 'format-gallery';
	}

	public function get_description() {
		return 'Framed image over a blurred copy of itself (optionally the page background); slides grow, slide across and pop out again.';
	}

	public function get_keywords() {
		return [ 'slider', 'popout', 'blur', 'background', 'frame', 'wedding', 'framed', 'prime' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-ppo-';
	}

	public function get_child_block() {
		return self::ITEM;
	}

	public function get_nested_kind() {
		return 'ps-popout';
	}

	public function get_default_items() {
		return [ [ 'title' => 'Item #1' ], [ 'title' => 'Item #2' ], [ 'title' => 'Item #3' ] ];
	}

	public function get_block_supports() {
		return array_merge( parent::get_block_supports(), [ 'align' => [ 'wide', 'full' ] ] );
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	public function register_assets() {
		wp_register_script( self::SCRIPT, SHELFGRID_PS_URL . 'assets/popout.js', [ Plugin::LAYERS_SCRIPT, Plugin::FRONT_SCRIPT ], SHELFGRID_PS_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_items', [ 'label' => 'Items' ] );
		$this->add_control( 'items', [
			'type'          => Controls::NESTED_REPEATER,
			'label'         => 'Items',
			'child'         => self::ITEM,
			'default_title' => 'Item #%d',
			'item_label'    => 'Item',
			'add_label'     => 'Add Item',
			'title_field'   => '{{title}}',
			'fields'        => [ 'title', 'image' ],
			'min_items'     => 1,
		] );
		$this->add_control( 'items_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Each item: an Image (framed, and blurred behind the frame). Build its content in the canvas with any blocks.',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_backdrop', [ 'label' => 'Background' ] );
		$this->add_control( 'backdrop', [
			'label'       => 'Blurred Background',
			'type'        => Controls::SELECT,
			'default'     => 'body',
			'options'     => [
				'body'   => 'Slider + page body (fixed, behind the whole page)',
				'slider' => 'Slider only',
			],
			'description' => 'Page body: the blurred image also becomes the page background and changes with the same transition. Sections with their own background still cover it.',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_next', [ 'label' => 'Next Link' ] );
		$this->add_control( 'next', [
			'label'   => 'Show "next" Link',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'next_text', [
			'label'     => 'Text',
			'type'      => Controls::TEXT,
			'default'   => 'next',
			'condition' => [ 'next' => 'yes' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_motion', [ 'label' => 'Motion' ] );
		$this->add_control( 'step', [
			'label'       => 'Step Duration (ms)',
			'type'        => Controls::NUMBER,
			'min'         => 150,
			'step'        => 50,
			'default'     => 450,
			'description' => 'One step: grow, slide across, pop out (two steps), fade in the content.',
			// The transitions read it, and popout.js copies it to the page-body layer.
			'selectors'   => [ '{{WRAPPER}}' => '--shelfgrid-ppo-d: {{VALUE}}ms;' ],
		] );
		$this->add_control( 'easing', [
			'label'     => 'Easing',
			'type'      => Controls::SELECT,
			'default'   => self::EASE,
			'options'   => [
				self::EASE                        => 'Ease in-out (Framed)',
				'cubic-bezier(0.65, 0, 0.35, 1)'  => 'Ease in-out (soft)',
				'cubic-bezier(0.22, 1, 0.36, 1)'  => 'Expo out',
				'ease'                            => 'Ease',
			],
			'selectors' => [ '{{WRAPPER}}' => '--shelfgrid-ppo-e: {{VALUE}};' ],
		] );
		$this->add_control( 'wheel', [
			'label'   => 'Mouse Wheel',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'autoplay', [
			'label' => 'Autoplay',
			'type'  => Controls::SWITCHER,
		] );
		$this->add_control( 'interval', [
			'label'     => 'Interval (ms)',
			'type'      => Controls::NUMBER,
			'min'       => 2500,
			'step'      => 500,
			'default'   => 7000,
			'condition' => [ 'autoplay' => 'yes' ],
		] );
		$this->end_controls_section();

		/* STYLE */
		$frame = '{{WRAPPER}} .shelfgrid-ppo__slide.is-active .shelfgrid-ppo__inner';
		$next  = '{{WRAPPER}} .shelfgrid-ppo__next';

		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'vh', 'px' ],
			'range'      => [ 'px' => [ 'min' => 300, 'max' => 1400 ], 'vh' => [ 'min' => 30, 'max' => 100 ] ],
			'default'    => [ 'size' => 100, 'unit' => 'vh' ],
			'selectors'  => [
				'{{WRAPPER}} .shelfgrid-ppo' => 'height: {{SIZE}}{{UNIT}};',
				'.editor-styles-wrapper {{WRAPPER}} > .shelfgrid-ps-popout-item' => 'min-height: min({{SIZE}}{{UNIT}}, 760px);',
			],
		] );
		$this->add_responsive_control( 'min_height', [
			'label'      => 'Min Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 1000 ] ],
			'default'    => self::px( 360 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ppo' => 'min-height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'frame', [
			'label'       => 'Frame Scale',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 0.5, 'max' => 1, 'step' => 0.01 ] ],
			'default'     => [ 'size' => 0.8, 'unit' => 'px' ],
			'separator'   => 'before',
			'description' => 'Size of the framed image (1 = full size, no frame).',
			'selectors'   => [ $frame => 'transform: scale({{SIZE}});' ],
		] );
		$this->add_control( 'shadow', [
			'label'     => 'Frame Shadow',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0,0,0,0.2)',
			'selectors' => [ $frame => 'box-shadow: 0 1vh 6vh {{VALUE}};' ],
		] );
		$this->add_control( 'blur', [
			'label'      => 'Background Blur',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'vh' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ], 'vh' => [ 'min' => 0, 'max' => 6, 'step' => 0.1 ] ],
			'default'    => [ 'size' => 1.5, 'unit' => 'vh' ],
			'separator'  => 'before',
			// popout.js copies it to the page-body layer, which sits outside the block.
			'selectors'  => [ '{{WRAPPER}}' => '--shelfgrid-ppo-blur: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'bg', [
			'label'     => 'Background Color',
			'type'      => Controls::COLOR,
			'default'   => '#777777',
			// popout.js copies it to the page-body layer, which sits outside the block.
			'selectors' => [ '{{WRAPPER}}' => '--shelfgrid-ppo-bg: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'style_next', [ 'label' => 'Next Link', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'next' => 'yes' ] ] );
		$this->add_responsive_control( 'next_x', [
			'label'      => 'From Right',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 90 ] ],
			'default'    => [ 'size' => 21.8, 'unit' => '%' ],
			'selectors'  => [ $next => 'right: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'next' => 'yes' ],
		] );
		$this->add_responsive_control( 'next_y', [
			'label'      => 'From Top',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 95 ] ],
			'default'    => [ 'size' => 67, 'unit' => '%' ],
			'selectors'  => [ $next => 'top: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'next' => 'yes' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'next_typography',
			'selector'       => $next,
			'separator'      => 'before',
			'fields_options' => [
				'font_size'      => [ 'default' => self::px( 22.7 ) ],
				'font_weight'    => [ 'default' => '100' ],
				'line_height'    => [ 'default' => [ 'size' => 1.8, 'unit' => 'em' ] ],
				'letter_spacing' => [ 'default' => [ 'size' => 0.125, 'unit' => 'em' ] ],
			],
		] );
		$this->add_control( 'next_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $next => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	/** @return array Runtime options for popout.js. */
	public function get_runtime_options() {
		$s = $this->settings;
		return [
			'body'     => 'slider' !== $s['backdrop'],
			'step'     => max( 150, (int) $s['step'] ),
			'wheel'    => 'yes' === $s['wheel'],
			'autoplay' => 'yes' === $s['autoplay'] ? max( 2500, (int) $s['interval'] ) : 0,
		];
	}
}
