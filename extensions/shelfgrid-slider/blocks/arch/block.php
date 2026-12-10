<?php
/**
 * Arch Slider (ShelfGrid Slider "Paranoia" style): a repeater of items whose
 * image sits in an arch in the middle, with prev / next pills showing the
 * neighbouring images. Changing wipes the arch and the pills sideways, and
 * swaps the item content (any blocks) vertically. Runtime: assets/arch.js.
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

class Arch_Block extends Nested_Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	const ITEM   = 'shelfgrid/ps-arch-item';
	const SCRIPT = 'shelfgrid-ps-arch';

	public function get_name() {
		return 'ps-arch';
	}

	public function get_title() {
		return 'Arch Slider';
	}

	public function get_icon() {
		return 'slides';
	}

	public function get_description() {
		return 'Image in a central arch, prev / next pills with the neighbouring images, content built from any blocks.';
	}

	public function get_keywords() {
		return [ 'slider', 'arch', 'paranoia', 'hero', 'prime' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-pas-';
	}

	public function get_child_block() {
		return self::ITEM;
	}

	public function get_nested_kind() {
		return 'ps-arch';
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
		wp_register_script( self::SCRIPT, SHELFGRID_PS_URL . 'assets/arch.js', [ Plugin::LAYERS_SCRIPT ], SHELFGRID_PS_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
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
			'min_items'     => 2,
		] );
		$this->add_control( 'items_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Set each item\'s image here. Build its content in the canvas with any blocks (Slider Heading, Text, Buttons …).',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_pills', [ 'label' => 'Prev / Next Pills' ] );
		$this->add_control( 'pills', [
			'label'   => 'Show Pills',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'prev_label', [
			'label'     => 'Prev Label',
			'type'      => Controls::TEXT,
			'default'   => 'Prev',
			'condition' => [ 'pills' => 'yes' ],
		] );
		$this->add_control( 'next_label', [
			'label'     => 'Next Label',
			'type'      => Controls::TEXT,
			'default'   => 'Next',
			'condition' => [ 'pills' => 'yes' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_motion', [ 'label' => 'Motion' ] );
		$this->add_control( 'duration', [
			'label'   => 'Duration (ms)',
			'type'    => Controls::NUMBER,
			'min'     => 200,
			'step'    => 50,
			'default' => 1000,
		] );
		$this->add_control( 'flash', [
			'label'       => 'Brightness Flash',
			'type'        => Controls::SWITCHER,
			'description' => 'The images flare bright while they wipe.',
		] );
		$this->add_control( 'autoplay', [
			'label' => 'Autoplay',
			'type'  => Controls::SWITCHER,
		] );
		$this->add_control( 'interval', [
			'label'     => 'Item Duration (ms)',
			'type'      => Controls::NUMBER,
			'min'       => 1500,
			'step'      => 500,
			'default'   => 6000,
			'condition' => [ 'autoplay' => 'yes' ],
		] );
		$this->end_controls_section();

		/* STYLE */
		$arch = '{{WRAPPER}} .shelfgrid-pas__arch';
		$pill = '{{WRAPPER}} .shelfgrid-pas__pill';
		$prev = '{{WRAPPER}} .shelfgrid-pas__pill--prev';
		$next = '{{WRAPPER}} .shelfgrid-pas__pill--next';

		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'height', [
			'label'          => 'Height',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px', 'vh' ],
			'range'          => [ 'px' => [ 'min' => 300, 'max' => 1400 ] ],
			'default'        => self::px( 700 ),
			'tablet_default' => self::px( 580 ),
			'mobile_default' => self::px( 480 ),
			'selectors'      => [
				'{{WRAPPER}} .shelfgrid-pas' => 'height: {{SIZE}}{{UNIT}};',
				'.editor-styles-wrapper {{WRAPPER}} > .shelfgrid-ps-arch-item' => 'min-height: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'style_arch', [ 'label' => 'Arch', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'arch_w', [
			'label'          => 'Arch Width',
			'type'           => Controls::SLIDER,
			'size_units'     => [ '%', 'px' ],
			'range'          => [ '%' => [ 'min' => 20, 'max' => 100 ], 'px' => [ 'min' => 200, 'max' => 1400 ] ],
			'default'        => [ 'size' => 52, 'unit' => '%' ],
			'mobile_default' => [ 'size' => 72, 'unit' => '%' ],
			// The pills sit beside the arch: half its width plus Distance From Arch from the centre.
			'selectors'      => [
				$arch => 'width: {{SIZE}}{{UNIT}};',
				$prev => 'right: calc(50% + {{SIZE}}{{UNIT}} / 2 + {{pill_gap.SIZE}}{{pill_gap.UNIT}});',
				$next => 'left: calc(50% + {{SIZE}}{{UNIT}} / 2 + {{pill_gap.SIZE}}{{pill_gap.UNIT}});',
			],
		] );
		$this->add_responsive_control( 'arch_top', [
			'label'          => 'Arch Starts At',
			'type'           => Controls::SLIDER,
			'size_units'     => [ '%' ],
			'range'          => [ '%' => [ 'min' => 0, 'max' => 80 ] ],
			'default'        => [ 'size' => 32, 'unit' => '%' ],
			'mobile_default' => [ 'size' => 30, 'unit' => '%' ],
			'description'    => 'Top of the arch; the arch runs to the bottom edge.',
			'selectors'      => [ $arch => 'top: {{SIZE}}%;' ],
		] );
		$this->add_control( 'arch_shape', [
			'label'                => 'Shape',
			'type'                 => Controls::SELECT,
			'default'              => 'arch',
			'options'              => [ 'arch' => 'Arch (round top)', 'rounded' => 'Rounded rectangle', 'square' => 'Rectangle' ],
			'selectors_dictionary' => [ 'arch' => '100vw 100vw 0 0', 'rounded' => '32px 32px 0 0', 'square' => '0' ],
			'selectors'            => [ $arch => 'border-radius: {{VALUE}};' ],
		] );
		$this->add_control( 'image_dim', [
			'label'      => 'Image Shade',
			'type'       => Controls::SLIDER,
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 0.8, 'step' => 0.01 ] ],
			'default'    => [ 'size' => 0.09, 'unit' => 'px' ],
			'selectors'  => [ $arch . ' .shelfgrid-pas__img-inner::after' => 'background: rgba(6, 6, 6, {{SIZE}});' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'style_pills', [ 'label' => 'Pills', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'pills' => 'yes' ] ] );
		$this->add_responsive_control( 'pill_w', [
			'label'      => 'Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 200 ] ],
			'default'    => self::px( 40 ),
			'selectors'  => [ $pill => 'width: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'pills' => 'yes' ],
		] );
		$this->add_responsive_control( 'pill_h', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 300 ] ],
			'default'    => self::px( 80 ),
			'selectors'  => [ $pill => 'height: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'pills' => 'yes' ],
		] );
		$this->add_responsive_control( 'pill_gap', [
			'label'      => 'Distance From Arch',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 200 ] ],
			'default'    => self::px( 28 ),
			'selectors'  => [
				$prev => 'right: calc(50% + {{arch_w.SIZE}}{{arch_w.UNIT}} / 2 + {{SIZE}}{{UNIT}});',
				$next => 'left: calc(50% + {{arch_w.SIZE}}{{arch_w.UNIT}} / 2 + {{SIZE}}{{UNIT}});',
			],
			'condition'  => [ 'pills' => 'yes' ],
		] );
		$this->add_responsive_control( 'pill_y', [
			'label'      => 'Vertical Position',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%' ],
			'range'      => [ '%' => [ 'min' => 10, 'max' => 95 ] ],
			'default'    => [ 'size' => 72, 'unit' => '%' ],
			'selectors'  => [ $pill => 'top: {{SIZE}}%;' ],
			'condition'  => [ 'pills' => 'yes' ],
		] );
		$this->add_control( 'pill_radius', [
			'label'      => 'Corner Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 999 ] ],
			'default'    => self::px( 999 ),
			'selectors'  => [ $pill . '-imgs' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'pill_label_heading', [ 'label' => 'Label', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'pill_label_typography',
			'selector'       => $pill . '-label',
			'fields_options' => [
				'font_size'      => [ 'default' => self::px( 14 ) ],
				'font_weight'    => [ 'default' => '600' ],
				'letter_spacing' => [ 'default' => [ 'size' => 0.04, 'unit' => 'em' ] ],
				'text_transform' => [ 'default' => 'uppercase' ],
			],
		] );
		$this->add_control( 'pill_label_color', [
			'label'     => 'Label Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $pill . '-label' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'pill_hover_fade', [
			'label'      => 'Image Opacity On Hover',
			'type'       => Controls::SLIDER,
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ] ],
			'default'    => [ 'size' => 0.5, 'unit' => 'px' ],
			'separator'  => 'before',
			'selectors'  => [ $pill . ':hover .shelfgrid-pas__pill-imgs, ' . $pill . ':focus-visible .shelfgrid-pas__pill-imgs' => 'opacity: {{SIZE}};' ],
		] );
		$this->end_controls_section();
	}

	/** @return array Runtime options for arch.js. */
	public function get_runtime_options() {
		$s = $this->settings;
		return [
			'duration' => max( 200, (int) $s['duration'] ),
			'flash'    => 'yes' === $s['flash'],
			'autoplay' => 'yes' === $s['autoplay'],
			'interval' => max( 1500, (int) $s['interval'] ),
		];
	}
}
