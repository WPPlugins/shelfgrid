<?php
/**
 * Hero Grow Slider (ShelfGrid Slider "Avatar" style): a container repeater of
 * items (shelfgrid/ps-hero-item), each an image plus any content. The active item
 * fills the frame; the next ones wait as thumbnails, and changing grows the
 * chosen thumbnail into the frame (assets/hero.js).
 *
 * @package SHELFGRID_Prime_Slider
 */

namespace SHELFGRID_PS\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID_BC\Modules\Nested_Elements\Nested_Block_Base;
use SHELFGRID_PS\Layers;
use SHELFGRID_PS\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Hero_Block extends Nested_Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	const ITEM   = 'shelfgrid/ps-hero-item';
	const SCRIPT = 'shelfgrid-ps-hero';

	public function get_name() {
		return 'ps-hero';
	}

	public function get_title() {
		return 'Hero Grow Slider';
	}

	public function get_icon() {
		return 'slides';
	}

	public function get_description() {
		return 'Full-frame hero with thumbnails of the next items; the chosen thumbnail grows into the frame. Each item is an image plus any blocks.';
	}

	public function get_keywords() {
		return [ 'slider', 'hero', 'thumbnails', 'avatar', 'grow', 'prime' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-phs-';
	}

	public function get_child_block() {
		return self::ITEM;
	}

	public function get_nested_kind() {
		return 'ps-hero';
	}

	public function get_default_items() {
		return [ [ 'title' => 'Item #1' ], [ 'title' => 'Item #2' ], [ 'title' => 'Item #3' ], [ 'title' => 'Item #4' ] ];
	}

	public function get_block_supports() {
		return array_merge( parent::get_block_supports(), [ 'align' => [ 'wide', 'full' ] ] );
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	public function register_assets() {
		wp_register_script( self::SCRIPT, SHELFGRID_PS_URL . 'assets/hero.js', [ Plugin::LAYERS_SCRIPT ], SHELFGRID_PS_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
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
			'raw'  => 'Each item is a container: set its image here, then click it in the canvas and add any blocks as its content (Slider Heading, Text, Buttons …).',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_motion', [ 'label' => 'Motion' ] );
		$this->add_control( 'duration', [
			'label'     => 'Grow Duration (ms)',
			'type'      => Controls::NUMBER,
			'min'       => 200,
			'step'      => 50,
			'default'   => 1000,
			// hero.js reads this variable for its timing; the transitions use it too.
			'selectors' => [ '{{WRAPPER}}' => '--shelfgrid-phs-dur: {{VALUE}}ms;' ],
		] );
		$this->add_control( 'easing', [
			'label'     => 'Easing',
			'type'      => Controls::SELECT,
			'default'   => 'cubic-bezier(0.65, 0, 0.35, 1)',
			'options'   => Layers::easing_options(),
			'selectors' => [ '{{WRAPPER}}' => '--shelfgrid-phs-ease: {{VALUE}};' ],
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
		$this->add_control( 'auto_anim', [
			'label'       => 'Auto-animate Layers',
			'type'        => Controls::SELECT,
			'default'     => 'mask-up',
			'separator'   => 'before',
			'description' => 'For blocks in an item that have no Layer Animation of their own; one after another.',
			'options'     => array_merge( [ '' => 'Off' ], array_diff_key( Layers::animation_options(), [ '' => '', 'typewriter' => '' ] ) ),
		] );
		$this->add_control( 'auto_step', [
			'label'     => 'Delay Between Layers (ms)',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'step'      => 50,
			'default'   => 120,
			'condition' => [ 'auto_anim!' => '' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_thumbs', [ 'label' => 'Thumbnails' ] );
		$this->add_control( 'thumbs', [
			'label'   => 'Show Thumbnails',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_next', [ 'label' => 'Next Button' ] );
		$this->add_control( 'next', [
			'label'   => 'Show Next Button',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'next_icon', [
			'label'     => 'Icon',
			'type'      => Controls::ICONS,
			'condition' => [ 'next' => 'yes' ],
		] );
		$this->end_controls_section();

		/* STYLE */
		$frame = '{{WRAPPER}} .shelfgrid-phs';
		$rail  = '{{WRAPPER}} .shelfgrid-phs__rail';
		$thumb = '{{WRAPPER}} .shelfgrid-phs__thumb';
		$next  = '{{WRAPPER}} .shelfgrid-phs__next';

		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'height', [
			'label'          => 'Height',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px', 'vh' ],
			'range'          => [ 'px' => [ 'min' => 280, 'max' => 1200 ] ],
			'default'        => self::px( 700 ),
			'tablet_default' => self::px( 580 ),
			'mobile_default' => self::px( 480 ),
			'selectors'      => [
				$frame => 'height: {{SIZE}}{{UNIT}};',
				'.editor-styles-wrapper {{WRAPPER}} > .shelfgrid-ps-hero-item' => 'min-height: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_control( 'radius', [
			'label'       => 'Corner Radius',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'     => self::px( 12 ),
			'description' => 'Frame and thumbnail corners; a growing thumbnail eases from this to square.',
			// The variable is for hero.js (the growing item) and the editor canvas.
			'selectors'   => [
				'{{WRAPPER}}'           => '--shelfgrid-phs-radius: {{SIZE}}{{UNIT}};',
				$frame . ', ' . $thumb => 'border-radius: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_responsive_control( 'thumb_left', [
			'label'          => 'Strip Starts At',
			'type'           => Controls::SLIDER,
			'size_units'     => [ '%' ],
			'range'          => [ '%' => [ 'min' => 0, 'max' => 90 ] ],
			'default'        => [ 'size' => 58, 'unit' => '%' ],
			'mobile_default' => [ 'size' => 40, 'unit' => '%' ],
			'separator'      => 'before',
			'description'    => 'Left edge of the next button and thumbnail strip.',
			'selectors'      => [ $rail => 'left: {{SIZE}}%;' ],
		] );
		$this->add_responsive_control( 'thumb_top', [
			'label'          => 'Strip Middle At',
			'type'           => Controls::SLIDER,
			'size_units'     => [ '%' ],
			'range'          => [ '%' => [ 'min' => 10, 'max' => 95 ] ],
			'default'        => [ 'size' => 52, 'unit' => '%' ],
			'mobile_default' => [ 'size' => 78, 'unit' => '%' ],
			'selectors'      => [ $rail => 'top: {{SIZE}}%;' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'style_thumbs', [ 'label' => 'Thumbnails', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'thumbs' => 'yes' ] ] );
		$this->add_responsive_control( 'thumb_w', [
			'label'          => 'Width',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 40, 'max' => 400 ] ],
			'default'        => self::px( 118 ),
			'tablet_default' => self::px( 91 ),
			'mobile_default' => self::px( 80 ),
			'selectors'      => [ $thumb => 'width: {{SIZE}}{{UNIT}};' ],
			'condition'      => [ 'thumbs' => 'yes' ],
		] );
		$this->add_responsive_control( 'thumb_h', [
			'label'          => 'Height',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 40, 'max' => 500 ] ],
			'default'        => self::px( 220 ),
			'tablet_default' => self::px( 170 ),
			'mobile_default' => self::px( 150 ),
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-phs__thumbs, ' . $thumb => 'height: {{SIZE}}{{UNIT}};' ],
			'condition'      => [ 'thumbs' => 'yes' ],
		] );
		$this->add_responsive_control( 'thumb_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 24 ),
			// hero.js reads the strip's column-gap to space the thumbnails.
			'selectors'  => [
				$rail                             => 'gap: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .shelfgrid-phs__thumbs' => 'column-gap: {{SIZE}}{{UNIT}};',
			],
			'condition'  => [ 'thumbs' => 'yes' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'           => 'thumb_shadow',
			'selector'       => $thumb,
			'fields_options' => [ 'box_shadow' => [ 'default' => [ 'horizontal' => 0, 'vertical' => 10, 'blur' => 30, 'spread' => 0, 'color' => 'rgba(0, 0, 0, 0.25)' ] ] ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'style_next', [ 'label' => 'Next Button', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'next' => 'yes' ] ] );
		$this->add_responsive_control( 'next_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 28, 'max' => 120 ] ],
			'default'    => self::px( 50 ),
			'selectors'  => [ $next => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'next_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%' ],
			'range'      => [ '%' => [ 'min' => 10, 'max' => 100 ] ],
			'default'    => [ 'size' => 45, 'unit' => '%' ],
			'selectors'  => [ $next . ' svg' => 'width: {{SIZE}}%; height: {{SIZE}}%;' ],
		] );
		$this->add_control( 'next_radius', [
			'label'      => 'Corner Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'    => self::px( 100 ),
			'selectors'  => [ $next => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'tabs_next' );
		$this->start_controls_tab( 'tab_next_n', [ 'label' => 'Normal' ] );
		$this->add_control( 'next_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#000000',
			'selectors' => [ $next => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'next_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $next => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_next_h', [ 'label' => 'Hover' ] );
		$this->add_control( 'next_color_hover', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $next . ':hover, ' . $next . ':focus-visible' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'next_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#00e7ff',
			'selectors' => [ $next . ':hover, ' . $next . ':focus-visible' => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	/** @return array Runtime options for hero.js. */
	public function get_runtime_options() {
		$s = $this->settings;
		return [
			'autoplay' => 'yes' === $s['autoplay'],
			'interval' => max( 1500, (int) $s['interval'] ),
			'auto'     => '' === (string) $s['auto_anim'] ? null : [
				'anim'     => (string) $s['auto_anim'],
				'start'    => 100,
				'step'     => max( 0, (int) $s['auto_step'] ),
				'duration' => 700,
			],
		];
	}

	/** @return string Next button icon. */
	public function get_next_icon() {
		$icon = $this->settings['next_icon'] ?? [];
		$html = is_array( $icon ) ? $this->get_icon_html( $icon ) : '';
		return '' !== $html ? $html : '<svg class="shelfgrid-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
	}
}
