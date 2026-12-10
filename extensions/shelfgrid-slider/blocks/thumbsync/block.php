<?php
/**
 * Thumb Sync Slider (PhotoHub style): a container repeater of items; each
 * item's full-size image fills the slider and its thumbnail sits in a strip
 * that stays in sync. Changing piles the slides (the current one slides off
 * and reveals the next, pagePiling), slides or fades them. Wheel, keys,
 * swipe, thumbnails, optional autoplay. Slider Pagination / Slider Arrows /
 * Prev · Dots · Next blocks can drive it too. Runtime: assets/thumbsync.js.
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

class Thumbsync_Block extends Nested_Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	const ITEM   = 'shelfgrid/ps-thumbsync-item';
	const SCRIPT = 'shelfgrid-ps-thumbsync';

	public function get_name() {
		return 'ps-thumbsync';
	}

	public function get_title() {
		return 'Thumb Sync Slider';
	}

	public function get_icon() {
		return 'images-alt2';
	}

	public function get_description() {
		return 'Full-screen items (image as background, any blocks on top) with a synced thumbnail strip.';
	}

	public function get_keywords() {
		return [ 'slider', 'thumbnails', 'thumbs', 'fullscreen', 'pagepiling', 'photohub', 'prime' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-pts-';
	}

	public function get_child_block() {
		return self::ITEM;
	}

	public function get_nested_kind() {
		return 'ps-thumbsync';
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
		wp_register_script( self::SCRIPT, SHELFGRID_PS_URL . 'assets/thumbsync.js', [ Plugin::LAYERS_SCRIPT, Plugin::FRONT_SCRIPT ], SHELFGRID_PS_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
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
			'fields'        => [ 'title', 'image', 'thumb' ],
			'min_items'     => 1,
		] );
		$this->add_control( 'items_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Each item: a full-size Image (the background) and an optional Thumbnail. Build its content in the canvas with any blocks.',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_layout', [ 'label' => 'Layout' ] );
		$this->add_control( 'thumbs', [
			'label'   => 'Thumbnails',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'thumbs_pos', [
			'label'        => 'Thumbnails Position',
			'type'         => Controls::SELECT,
			'default'      => 'bottom-center',
			'options'      => [
				'bottom-center' => 'Bottom centre',
				'bottom-left'   => 'Bottom left',
				'bottom-right'  => 'Bottom right',
				'right'         => 'Right (column)',
				'left'          => 'Left (column)',
			],
			'prefix_class' => 'shelfgrid-pts--thumbs-',
			'condition'    => [ 'thumbs' => 'yes' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_motion', [ 'label' => 'Motion' ] );
		$this->add_control( 'effect', [
			'label'   => 'Transition',
			'type'    => Controls::SELECT,
			'default' => 'pile',
			'options' => [
				'pile'  => 'Pile (the slide moves off and reveals the next - PhotoHub)',
				'slide' => 'Slide (both move)',
				'fade'  => 'Fade',
			],
		] );
		$this->add_control( 'direction', [
			'label'     => 'Direction',
			'type'      => Controls::SELECT,
			'default'   => 'vertical',
			'options'   => [ 'vertical' => 'Vertical', 'horizontal' => 'Horizontal' ],
			'condition' => [ 'effect!' => 'fade' ],
		] );
		$this->add_control( 'duration', [
			'label'   => 'Duration (ms)',
			'type'    => Controls::NUMBER,
			'min'     => 100,
			'step'    => 50,
			'default' => 700,
		] );
		$this->add_control( 'zoom', [
			'label'       => 'Image Zoom On Arrival',
			'type'        => Controls::NUMBER,
			'min'         => 1,
			'max'         => 1.5,
			'step'        => 0.01,
			'default'     => 1.06,
			'description' => 'The new image starts this much bigger and eases to 1. 1 = off.',
		] );
		$this->add_control( 'loop', [
			'label'       => 'Loop',
			'type'        => Controls::SWITCHER,
			'description' => 'Off: the wheel scrolls the page on past the last item.',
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
			'min'       => 1500,
			'step'      => 500,
			'default'   => 6000,
			'condition' => [ 'autoplay' => 'yes' ],
		] );
		$this->end_controls_section();

		/* STYLE, by part. Every look is a control default (the section CSS holds structure only). */
		$root  = '{{WRAPPER}} .shelfgrid-pts';
		$list  = '{{WRAPPER}} .shelfgrid-pts__thumbs';
		$thumb = '{{WRAPPER}} .shelfgrid-pts__thumb';
		$pos   = function ( $p ) {
			return '{{WRAPPER}}.shelfgrid-pts--thumbs-' . $p . ' .shelfgrid-pts__thumbs';
		};
		// Editor canvas: the nested parent is the wrapper; it shows one item at a time.
		$ed      = '.editor-styles-wrapper {{WRAPPER}}';
		$ed_item = '.editor-styles-wrapper {{WRAPPER}} > .shelfgrid-ps-thumbsync-item';

		$this->start_controls_section( 'style_box', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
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
		$this->add_control( 'bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#000000',
			'selectors' => [
				$root => 'background-color: {{VALUE}};',
				$ed   => 'background-color: {{VALUE}};',
			],
		] );
		$this->add_control( 'color', [
			'label'       => 'Text Color',
			'type'        => Controls::COLOR,
			'default'     => '#ffffff',
			'description' => 'Each item can set its own.',
			'selectors'   => [ $root => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'shade', [
			'label'     => 'Image Shade',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 0.9, 'step' => 0.01 ] ],
			'default'   => [ 'size' => 0, 'unit' => 'px' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-pts__bg::after' => 'background-color: #000; opacity: {{SIZE}};' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'style_thumbs', [ 'label' => 'Thumbnails', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'thumbs' => 'yes' ] ] );
		$this->add_responsive_control( 'thumbs_offset', [
			'label'          => 'Distance From Edge',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 300 ] ],
			'default'        => self::px( 60 ),
			'mobile_default' => self::px( 24 ),
			'selectors'      => [
				$pos( 'bottom-center' ) . ', {{WRAPPER}}:not([class*="shelfgrid-pts--thumbs-"]) .shelfgrid-pts__thumbs' => 'bottom: {{SIZE}}{{UNIT}};',
				$pos( 'bottom-left' )   => 'left: max({{SIZE}}{{UNIT}}, (100% - var(--shelfgrid-pts-box, 100%)) / 2); bottom: {{SIZE}}{{UNIT}};',
				$pos( 'bottom-right' )  => 'right: max({{SIZE}}{{UNIT}}, (100% - var(--shelfgrid-pts-box, 100%)) / 2); bottom: {{SIZE}}{{UNIT}};',
				$pos( 'right' )         => 'right: max({{SIZE}}{{UNIT}}, (100% - var(--shelfgrid-pts-box, 100%)) / 2);',
				$pos( 'left' )          => 'left: max({{SIZE}}{{UNIT}}, (100% - var(--shelfgrid-pts-box, 100%)) / 2);',
			],
			'condition'      => [ 'thumbs' => 'yes' ],
		] );
		$this->add_responsive_control( 'thumbs_box', [
			'label'       => 'Boxed Content Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 600, 'max' => 1920 ] ],
			'description' => 'Keeps side-placed thumbnails inside a centred box of this width (match the site content width). Distance From Edge is the minimum on narrower screens. Empty: measured from the slider edge.',
			'condition'   => [ 'thumbs' => 'yes', 'thumbs_pos!' => 'bottom-center' ],
			'selectors'   => [ $root => '--shelfgrid-pts-box: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'thumb_w', [
			'label'          => 'Thumbnail Width',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 20, 'max' => 300 ] ],
			'default'        => self::px( 60 ),
			'mobile_default' => self::px( 40 ),
			'selectors'      => [ $thumb => 'width: {{SIZE}}{{UNIT}};' ],
			'condition'      => [ 'thumbs' => 'yes' ],
		] );
		$this->add_responsive_control( 'thumb_h', [
			'label'          => 'Thumbnail Height',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 20, 'max' => 300 ] ],
			'default'        => self::px( 50 ),
			'mobile_default' => self::px( 34 ),
			'selectors'      => [ $thumb => 'height: {{SIZE}}{{UNIT}};' ],
			'condition'      => [ 'thumbs' => 'yes' ],
		] );
		$this->add_responsive_control( 'thumb_gap', [
			'label'      => 'Thumbnail Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 0 ),
			'selectors'  => [ $list => 'gap: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'thumbs' => 'yes' ],
		] );
		$this->add_control( 'thumb_border_w', [
			'label'      => 'Border Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [ $thumb => 'border-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'thumb_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 0 ),
			'selectors'  => [ $thumb => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'thumb_bg', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'default'     => '#222222',
			'description' => 'Behind the thumbnail image while it loads.',
			'selectors'   => [ $thumb => 'background-color: {{VALUE}};' ],
		] );

		$this->start_controls_tabs( 'thumb_tabs' );
		$this->start_controls_tab( 'thumb_tab_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'thumb_border_normal', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0,0,0,0)',
			'selectors' => [ $thumb => 'border-color: {{VALUE}};' ],
		] );
		$this->add_control( 'thumb_dim', [
			'label'     => 'Opacity',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ] ],
			'default'   => [ 'size' => 1, 'unit' => 'px' ],
			'selectors' => [ $thumb => 'opacity: {{SIZE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'thumb_tab_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'thumb_opacity_hover', [
			'label'     => 'Opacity',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ] ],
			'default'   => [ 'size' => 1, 'unit' => 'px' ],
			'selectors' => [ $thumb . ':hover, ' . $thumb . ':focus-visible' => 'opacity: {{SIZE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'thumb_tab_active', [ 'label' => 'Active' ] );
		$this->add_control( 'thumb_border', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $thumb . '.is-active' => 'border-color: {{VALUE}};' ],
		] );
		$this->add_control( 'thumb_opacity_active', [
			'label'     => 'Opacity',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ] ],
			'default'   => [ 'size' => 1, 'unit' => 'px' ],
			'selectors' => [ $thumb . '.is-active' => 'opacity: {{SIZE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	/** @return array Runtime options for thumbsync.js. */
	public function get_runtime_options() {
		$s = $this->settings;
		return [
			'effect'   => in_array( $s['effect'], [ 'pile', 'slide', 'fade' ], true ) ? $s['effect'] : 'pile',
			'vertical' => 'horizontal' !== $s['direction'],
			'duration' => max( 100, (int) $s['duration'] ),
			'zoom'     => max( 1, min( 1.5, (float) ( $s['zoom'] ?: 1 ) ) ),
			'loop'     => 'yes' === $s['loop'],
			'wheel'    => 'yes' === $s['wheel'],
			'autoplay' => 'yes' === $s['autoplay'] ? max( 1500, (int) $s['interval'] ) : 0,
		];
	}
}
