<?php
/**
 * Split Scroll Slider (Norebro "Portfolio Split Screen" / multiScroll): a
 * container repeater of items; each item's content (any blocks) fills one
 * half and its image the other half. Two vertical Splide tracks move
 * together, optionally in opposite directions (content up, image down).
 * Wheel, drag, keys and optional autoplay; Slider Pagination / Arrows /
 * Prev · Dots · Next blocks drive it through the content Splide on
 * root.__shelfgridSplide. Runtime: assets/split.js.
 *
 * @package SHELFGRID_Prime_Slider
 */

namespace SHELFGRID_PS\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Modules\Nested_Elements\Nested_Block_Base;
use SHELFGRID_PS\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Split_Block extends Nested_Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	const ITEM   = 'shelfgrid/ps-split-item';
	const SCRIPT = 'shelfgrid-ps-split';

	public function get_name() {
		return 'ps-split';
	}

	public function get_title() {
		return 'Split Scroll Slider';
	}

	public function get_icon() {
		return 'columns';
	}

	public function get_description() {
		return 'Split screen: content on one half, image on the other; the halves scroll in opposite directions.';
	}

	public function get_keywords() {
		return [ 'slider', 'split', 'splitscreen', 'multiscroll', 'portfolio', 'norebro', 'prime' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-psp-';
	}

	public function get_child_block() {
		return self::ITEM;
	}

	public function get_nested_kind() {
		return 'ps-split';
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
		wp_register_script( self::SCRIPT, SHELFGRID_PS_URL . 'assets/split.js', [ 'shelfgrid-bc-splide', Plugin::LAYERS_SCRIPT, Plugin::FRONT_SCRIPT ], SHELFGRID_PS_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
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
			'raw'  => 'Each item: an Image for the image half. Build its content half in the canvas with any blocks (Slider Heading, Text, Buttons…).',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_layout', [ 'label' => 'Layout' ] );
		$this->add_control( 'media_side', [
			'label'        => 'Image Side',
			'type'         => Controls::CHOOSE,
			'inline'       => true,
			'toggle'       => false,
			'default'      => 'right',
			'options'      => [
				'left'  => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'right' => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'prefix_class' => 'shelfgrid-psp--media-',
		] );
		$this->add_control( 'stack_mobile', [
			'label'        => 'Stack On Mobile',
			'type'         => Controls::SWITCHER,
			'default'      => 'yes',
			'description'  => 'Phones: the image half sits on top of the content half.',
			'prefix_class' => 'shelfgrid-psp--stack-',
		] );
		$this->add_control( 'dots', [
			'label'        => 'Dot Grid Pattern',
			'type'         => Controls::SWITCHER,
			'default'      => 'yes',
			'description'  => 'A grid of small dots on the content half.',
			'prefix_class' => 'shelfgrid-psp--dots-',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_motion', [ 'label' => 'Motion' ] );
		$this->add_control( 'opposite', [
			'label'       => 'Opposite Directions',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'On: the content half moves up while the image half moves down (multiScroll). Off: both move up together.',
		] );
		$this->add_control( 'speed', [
			'label'   => 'Speed (ms)',
			'type'    => Controls::NUMBER,
			'min'     => 100,
			'step'    => 50,
			'default' => 700,
		] );
		$this->add_control( 'easing', [
			'label'   => 'Easing',
			'type'    => Controls::SELECT,
			'default' => 'cubic-bezier(0.645, 0.045, 0.355, 1)',
			'options' => [
				'cubic-bezier(0.645, 0.045, 0.355, 1)' => 'Ease in-out (multiScroll)',
				'cubic-bezier(0.77, 0, 0.175, 1)'      => 'Strong in-out',
				'cubic-bezier(0.25, 1, 0.5, 1)'        => 'Ease out',
				'ease'                                 => 'Ease',
				'linear'                               => 'Linear',
			],
		] );
		$this->add_control( 'rewind', [
			'label'       => 'Rewind',
			'type'        => Controls::SWITCHER,
			'description' => 'After the last item, the next step goes back to the first.',
		] );
		$this->add_control( 'wheel', [
			'label'       => 'Mouse Wheel',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'At the first / last item the page scrolls on.',
		] );
		$this->add_control( 'drag', [
			'label'   => 'Drag / Swipe',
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
			'min'       => 1500,
			'step'      => 500,
			'default'   => 6000,
			'condition' => [ 'autoplay' => 'yes' ],
		] );
		$this->end_controls_section();

		/* STYLE, by part. Every look is a control default (the section CSS holds structure only). */
		$root    = '{{WRAPPER}} .shelfgrid-psp';
		$content = '{{WRAPPER}} .shelfgrid-psp__col--content';
		$media   = '{{WRAPPER}} .shelfgrid-psp__col--media';
		// Editor canvas: the nested parent is the wrapper; it shows one item at a time.
		$ed      = '.editor-styles-wrapper {{WRAPPER}}';
		$ed_item = '.editor-styles-wrapper {{WRAPPER}} > .shelfgrid-ps-split-item';

		$this->start_controls_section( 'style_general', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'vh', 'px' ],
			'range'      => [ 'px' => [ 'min' => 300, 'max' => 1400 ], 'vh' => [ 'min' => 30, 'max' => 100 ] ],
			'default'    => [ 'size' => 100, 'unit' => 'vh' ],
			'selectors'  => [
				$root    => 'height: {{SIZE}}{{UNIT}};',
				$ed_item => 'min-height: min({{SIZE}}{{UNIT}}, 760px);',
			],
		] );
		$this->add_responsive_control( 'min_height', [
			'label'      => 'Min Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 1000 ] ],
			'default'    => self::px( 360 ),
			'selectors'  => [ $root => 'min-height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'split', [
			'label'      => 'Content Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%' ],
			'range'      => [ '%' => [ 'min' => 20, 'max' => 80 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [
				$content => 'flex-basis: {{SIZE}}%; width: {{SIZE}}%;',
				$ed_item => 'width: {{SIZE}}%;',
			],
		] );
		$this->add_responsive_control( 'media_h_mobile', [
			'label'       => 'Image Height (stacked)',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%' ],
			'range'       => [ '%' => [ 'min' => 20, 'max' => 80 ] ],
			'default'     => [ 'size' => 45, 'unit' => '%' ],
			'description' => 'Phones, while the halves are stacked.',
			// Only the stacked (phone) layout uses it.
			'selectors'   => [ '@media (max-width:767px) {{WRAPPER}}.shelfgrid-psp--stack-yes .shelfgrid-psp .shelfgrid-psp__col--media' => 'flex-basis: {{SIZE}}%;' ],
			'condition'   => [ 'stack_mobile' => 'yes' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'style_content', [ 'label' => 'Content Half', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'content_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [
				$content => 'background-color: {{VALUE}};',
				$ed      => 'background-color: {{VALUE}};',
			],
		] );
		$this->add_control( 'dot_color', [
			'label'     => 'Dot Color',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(40,40,40,0.18)',
			'separator' => 'before',
			'selectors' => [ $content => 'background-image: radial-gradient(circle, {{VALUE}} 1px, transparent 1.5px);' ],
			'condition' => [ 'dots' => 'yes' ],
		] );
		$this->add_control( 'dot_gap', [
			'label'      => 'Dot Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 80 ] ],
			'default'    => self::px( 30 ),
			'selectors'  => [ $content => 'background-size: {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}}; background-position: calc({{SIZE}}{{UNIT}} / 2) calc({{SIZE}}{{UNIT}} / 2);' ],
			'condition'  => [ 'dots' => 'yes' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'style_media', [ 'label' => 'Image Half', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'media_bg', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'default'     => '#111111',
			'description' => 'Behind the images while they load.',
			'selectors'   => [ $media . ', {{WRAPPER}} .shelfgrid-psp__img' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'shade', [
			'label'     => 'Image Shade',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 0.9, 'step' => 0.01 ] ],
			'default'   => [ 'size' => 0, 'unit' => 'px' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-psp__img::after' => 'background-color: #000; opacity: {{SIZE}};' ],
		] );
		$this->end_controls_section();
	}

	/** @return array Runtime options for split.js. */
	public function get_runtime_options() {
		$s      = $this->settings;
		$easing = (string) $s['easing'];
		return [
			'opposite' => 'yes' === $s['opposite'],
			'speed'    => max( 100, (int) $s['speed'] ),
			'easing'   => preg_match( '/^(cubic-bezier\([\d.,\s-]+\)|ease|linear|ease-in|ease-out|ease-in-out)$/', $easing ) ? $easing : 'ease',
			'rewind'   => 'yes' === $s['rewind'],
			'wheel'    => 'yes' === $s['wheel'],
			'drag'     => 'yes' === $s['drag'],
			'autoplay' => 'yes' === $s['autoplay'] ? max( 1500, (int) $s['interval'] ) : 0,
		];
	}
}
