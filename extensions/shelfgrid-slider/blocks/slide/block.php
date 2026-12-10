<?php
/**
 * ShelfGrid Slide: one slide of a ShelfGrid Slider. A container for any blocks; each
 * block inside is a layer (see includes/class-layers.php). Background (image,
 * gradient, video, slideshow), Ken Burns, overlay and content position.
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

class Slide_Block extends Block_Base {

	public function get_name() {
		return 'prime-slide';
	}

	public function get_title() {
		return 'ShelfGrid Slide';
	}

	public function get_icon() {
		return 'cover-image';
	}

	public function get_description() {
		return 'One slide of a ShelfGrid Slider. Holds any blocks; each one is an animated layer.';
	}

	public function supports_inner_blocks() {
		return true;
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-psl-';
	}

	/** Beats the slider's own `.shelfgrid-ps-x .shelfgrid-prime-slide` rules (height, radius). */
	public function get_wrapper_selector( $id ) {
		return '.shelfgrid-prime-slider .shelfgrid-prime-slide.' . $this->get_wrapper_prefix() . $id;
	}

	public function get_editor_config() {
		return [ 'nested' => [ 'role' => 'item' ], 'prime' => 'slide' ];
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	protected function register_controls() {
		$h_align = [
			'flex-start' => [ 'title' => 'Left', 'icon' => 'align-left' ],
			'center'     => [ 'title' => 'Center', 'icon' => 'align-center' ],
			'flex-end'   => [ 'title' => 'Right', 'icon' => 'align-right' ],
		];
		$v_align = [
			'flex-start' => [ 'title' => 'Top', 'icon' => 'align-top' ],
			'center'     => [ 'title' => 'Middle', 'icon' => 'align-middle' ],
			'flex-end'   => [ 'title' => 'Bottom', 'icon' => 'align-bottom' ],
		];

		/* Slide -------------------------------------------------------- */
		$this->start_controls_section( 'section_slide', [ 'label' => 'Slide' ] );
		$this->add_control( 'title', [
			'label'       => 'Title',
			'type'        => Controls::TEXT,
			'default'     => 'Slide',
			'description' => 'Name in the slide list. Not shown on the slide itself; the Slider Title Track block lists these titles.',
		] );
		$this->add_responsive_control( 'slide_w', [
			'label'       => 'Slide Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'vw' ],
			'range'       => [ 'px' => [ 'min' => 100, 'max' => 2000 ], 'vw' => [ 'min' => 10, 'max' => 100 ] ],
			'description' => 'Used when the slider\'s Auto Width is on.',
			'selectors'   => [ '{{WRAPPER}}' => 'width: {{SIZE}}{{UNIT}}; flex: 0 0 auto;' ],
		] );
		$this->add_control( 'link', [
			'label'       => 'Whole-slide Link',
			'type'        => Controls::URL,
			'description' => 'Optional. Makes the full slide clickable; buttons inside still work.',
		] );
		$this->end_controls_section();

		/* Background --------------------------------------------------- */
		$this->start_controls_section( 'section_bg', [ 'label' => 'Background' ] );
		$this->add_group_control( Group_Controls::BACKGROUND, [
			'name'     => 'bg',
			'types'    => [ 'classic', 'gradient', 'video', 'slideshow' ],
			'selector' => '{{WRAPPER}} > .shelfgrid-ps-bg',
			'fields_options' => [
				'background' => [ 'default' => 'classic' ],
				'color'      => [ 'default' => '#1d2433' ],
				'size'       => [ 'default' => 'cover' ],
				'position'   => [ 'default' => 'center center' ],
				'repeat'     => [ 'default' => 'no-repeat' ],
			],
		] );
		$this->add_responsive_control( 'bg_inset_x', [
			'label'       => 'Background Inset (sides)',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', '%', 'vw' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 400 ], '%' => [ 'min' => 0, 'max' => 40 ] ],
			'description' => 'Pulls the image in from the left and right edges, so text can sit over the edge of the picture (Omatic).',
			'selectors'   => [ '{{WRAPPER}} > .shelfgrid-ps-bg, {{WRAPPER}} > .shelfgrid-ps-overlay' => 'left: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'ken_burns', [
			'label'        => 'Ken Burns',
			'type'         => Controls::SELECT,
			'default'      => '',
			'separator'    => 'before',
			'options'      => [
				''          => 'Off',
				'zoom-in'   => 'Zoom in',
				'zoom-out'  => 'Zoom out',
				'pan-left'  => 'Pan left',
				'pan-right' => 'Pan right',
				'pan-up'    => 'Pan up',
				'settle'    => 'Settle (starts zoomed, eases back once - Wox)',
				'spin-settle' => 'Spin & settle (from Settle scale, turned 15°, once)',
				'unblur'    => 'Unblur & unstretch (blurred, stretched from the left, once)',
				'unblur-up' => 'Unblur & unsquash (blurred, stretched up from the bottom, once)',
				'circle-reveal' => 'Circle reveal (drops in inside a small circle, then the circle opens, once)',
				'soft-focus' => 'Soft focus (slightly zoomed and blurred, settles once)',
			],
			'prefix_class' => 'shelfgrid-ps-kb--',
			'description'  => 'Slow zoom or pan of the background while the slide is showing.',
		] );
		$this->add_control( 'ken_burns_duration', [
			'label'      => 'Ken Burns Duration',
			'type'       => Controls::SLIDER,
			'size_units' => [ 's' ],
			'range'      => [ 's' => [ 'min' => 2, 'max' => 40, 'step' => 1 ] ],
			'default'    => [ 'size' => 12, 'unit' => 's' ],
			'selectors'  => [ '{{WRAPPER}}' => '--shelfgrid-ps-kb-dur: {{SIZE}}s;' ],
			'condition'  => [ 'ken_burns!' => '' ],
		] );
		$this->add_control( 'ken_burns_delay', [
			'label'      => 'Ken Burns Delay',
			'type'       => Controls::SLIDER,
			'size_units' => [ 's' ],
			'range'      => [ 's' => [ 'min' => 0, 'max' => 5, 'step' => 0.1 ] ],
			'selectors'  => [ '{{WRAPPER}}' => '--shelfgrid-ps-kb-delay: {{SIZE}}s;' ],
			'condition'  => [ 'ken_burns!' => '' ],
		] );
		$this->add_control( 'ken_burns_scale', [
			'label'       => 'Settle From Scale',
			'type'        => Controls::NUMBER,
			'min'         => 1,
			'max'         => 2,
			'step'        => 0.01,
			'default'     => 1.15,
			'selectors'   => [ '{{WRAPPER}}' => '--shelfgrid-ps-kb-from: {{VALUE}};' ],
			'condition'   => [ 'ken_burns' => [ 'settle', 'spin-settle', 'soft-focus' ] ],
		] );
		$this->end_controls_section();

		/* Content layout ----------------------------------------------- */
		$this->start_controls_section( 'section_content', [ 'label' => 'Content Position' ] );
		$this->add_responsive_control( 'content_h', [
			'label'     => 'Horizontal',
			'type'      => Controls::CHOOSE,
			'options'   => $h_align,
			'default'   => 'center',
			'inline'    => true,
			'selectors' => [ '{{WRAPPER}}' => 'align-items: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'content_v', [
			'label'     => 'Vertical',
			'type'      => Controls::CHOOSE,
			'options'   => $v_align,
			'default'   => 'center',
			'inline'    => true,
			'selectors' => [ '{{WRAPPER}}' => 'justify-content: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'text_align', [
			'label'     => 'Text Align',
			'type'      => Controls::CHOOSE,
			'options'   => [
				'left'   => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'  => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'default'   => 'center',
			'inline'    => true,
			'selectors' => [ '{{WRAPPER}}' => 'text-align: {{VALUE}}; --shelfgrid-ps-align: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* STYLE: General ---------------------------------------------- */
		$this->start_controls_section( 'style_general', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'content_width', [
			'label'      => 'Content Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%', 'ch' ],
			'range'      => [ 'px' => [ 'min' => 200, 'max' => 1600 ], '%' => [ 'min' => 10, 'max' => 100 ] ],
			'default'    => [ 'size' => 760, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}}' => '--shelfgrid-ps-content-w: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'content_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em', 'vw' ],
			'default'        => [ 'top' => 96, 'right' => 80, 'bottom' => 96, 'left' => 80, 'unit' => 'px', 'isLinked' => false ],
			'tablet_default' => [ 'top' => 80, 'right' => 48, 'bottom' => 88, 'left' => 48, 'unit' => 'px', 'isLinked' => false ],
			'mobile_default' => [ 'top' => 64, 'right' => 24, 'bottom' => 80, 'left' => 24, 'unit' => 'px', 'isLinked' => false ],
			// With a Boxed Content Width the side padding grows to the box gutter; the side values are
			// also handed to positioned layers (010-slide.css) so they share the same content edge.
			'selectors'  => [ '{{WRAPPER}}' => 'padding: {{TOP}}{{UNIT}} max({{RIGHT}}{{UNIT}}, var(--shelfgrid-ps-box-gutter)) {{BOTTOM}}{{UNIT}} max({{LEFT}}{{UNIT}}, var(--shelfgrid-ps-box-gutter)); --shelfgrid-ps-pad-r: {{RIGHT}}{{UNIT}}; --shelfgrid-ps-pad-l: {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'box_width', [
			'label'       => 'Boxed Content Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 600, 'max' => 1920 ] ],
			'description' => 'Keeps the content and positioned layers inside a centred box this wide (e.g. the site wrapper width) while the slide background stays full width. Empty = use the slider\'s value.',
			'selectors'   => [ '{{WRAPPER}}' => '--shelfgrid-ps-box: {{SIZE}}{{UNIT}}; --shelfgrid-ps-boxed: 1;' ],
		] );
		$this->add_responsive_control( 'layer_gap', [
			'label'      => 'Space Between Layers',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 120 ] ],
			'default'    => [ 'size' => 20, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}}' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* STYLE: Text ------------------------------------------------- */
		$this->start_controls_section( 'style_text', [ 'label' => 'Text', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'text_color', [
			'label'       => 'Text Color',
			'type'        => Controls::COLOR,
			'description' => 'Default colour for headings and text in this slide.',
			'selectors'   => [ '{{WRAPPER}}' => '--shelfgrid-ps-text: {{VALUE}};' ],
		] );
		$this->add_control( 'accent_color', [
			'label'       => 'Accent Color',
			'type'        => Controls::COLOR,
			'description' => 'Used by the .shelfgrid-sl-kicker and .shelfgrid-sl-accent helper classes and the default buttons.',
			'selectors'   => [ '{{WRAPPER}}' => '--shelfgrid-ps-accent: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* STYLE: Overlay -------------------------------------------------- */
		$this->start_controls_section( 'section_overlay', [ 'label' => 'Overlay', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::BACKGROUND, [
			'name'     => 'overlay',
			'types'    => [ 'classic', 'gradient' ],
			'selector' => '{{WRAPPER}} > .shelfgrid-ps-overlay',
		] );
		$this->add_control( 'overlay_opacity', [
			'label'      => 'Opacity',
			'type'       => Controls::SLIDER,
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ] ],
			'default'    => [ 'size' => 0.5, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} > .shelfgrid-ps-overlay' => 'opacity: {{SIZE}};' ],
		] );
		$this->add_control( 'overlay_blend', [
			'label'     => 'Blend Mode',
			'type'      => Controls::SELECT,
			'default'   => '',
			'options'   => [ '' => 'Normal', 'multiply' => 'Multiply', 'screen' => 'Screen', 'overlay' => 'Overlay', 'darken' => 'Darken', 'color' => 'Color' ],
			'selectors' => [ '{{WRAPPER}} > .shelfgrid-ps-overlay' => 'mix-blend-mode: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	/**
	 * Background video / slideshow markup (printed inside .shelfgrid-ps-bg).
	 *
	 * @return string
	 */
	public function get_bg_media_html() {
		return $this->get_background_video( 'bg' ) . $this->get_background_slideshow( 'bg' );
	}

	public function get_editor_decorations( array $settings ) {
		return [
			'before'       => '',
			'inner_before' => '',
			'bg'           => $this->get_bg_media_html(),
		];
	}
}
