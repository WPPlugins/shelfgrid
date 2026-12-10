<?php
/**
 * ShelfGrid Slider: a Splide slider whose slides are its inner blocks
 * (shelfgrid/prime-slide, a container for any blocks = layers).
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

class Slider_Block extends Nested_Block_Base {

	const SLIDE = 'shelfgrid/prime-slide';

	public function get_name() {
		return 'prime-slider';
	}

	public function get_title() {
		return 'ShelfGrid Slider';
	}

	public function get_icon() {
		return '<svg viewBox="0 0 24 24"><path d="M3 6.5A1.5 1.5 0 0 1 4.5 5h15A1.5 1.5 0 0 1 21 6.5v9a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 15.5v-9Zm1.5 0v9h15v-9h-15ZM8 19.25a.75.75 0 1 1 0 1.5.75.75 0 0 1 0-1.5Zm4 0a.75.75 0 1 1 0 1.5.75.75 0 0 1 0-1.5Zm4 0a.75.75 0 1 1 0 1.5.75.75 0 0 1 0-1.5ZM6.4 11 8 9.4l.9.9-.7.7.7.7-.9.9L6.4 11Zm11.2 0L16 12.6l-.9-.9.7-.7-.7-.7.9-.9 1.6 1.6Z"/></svg>';
	}

	public function get_description() {
		return 'Full-width hero slider on Splide. Each slide holds any blocks; every block is a layer with its own entrance animation.';
	}

	public function get_keywords() {
		return [ 'slider', 'carousel', 'hero', 'splide', 'prime', 'slideshow' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-ps-';
	}

	public function get_child_block() {
		return self::SLIDE;
	}

	public function get_nested_kind() {
		return 'prime-slider';
	}

	public function get_default_items() {
		return [
			[ 'title' => 'Slide #1' ],
			[ 'title' => 'Slide #2' ],
			[ 'title' => 'Slide #3' ],
		];
	}

	public function get_block_supports() {
		return array_merge( parent::get_block_supports(), [ 'align' => [ 'wide', 'full' ] ] );
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	/* ------------------------------------------------------------------ */

	protected function register_controls() {
		$px_vh = [
			'px' => [ 'min' => 100, 'max' => 1400 ],
			'vh' => [ 'min' => 10, 'max' => 100 ],
			'em' => [ 'min' => 5, 'max' => 80 ],
		];

		/* Slides ------------------------------------------------------- */
		$this->start_controls_section( 'section_slides', [ 'label' => 'Slides' ] );
		$this->add_control( 'slides', [
			'type'          => Controls::NESTED_REPEATER,
			'label'         => 'Slides',
			'child'         => self::SLIDE,
			'default_title' => 'Slide #%d',
			'item_label'    => 'Slide',
			'add_label'     => 'Add Slide',
			'title_field'   => '{{title}}',
			'fields'        => [ 'title' ],
			'min_items'     => 1,
		] );
		$this->add_control( 'slides_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Click a slide to edit it. Everything you drop into a slide is a layer: select it and open <b>Layer Animation</b> in its settings. The slide\'s <b>Layer Sequence</b> panel times all of them at once.',
		] );
		$this->add_control( 'label', [
			'label'       => 'Accessible Name',
			'type'        => Controls::TEXT,
			'default'     => '',
			'placeholder' => 'Slider',
			'description' => 'Read out by screen readers for this carousel.',
		] );
		$this->end_controls_section();

		/* Layout ------------------------------------------------------- */
		$this->start_controls_section( 'section_layout', [ 'label' => 'Layout' ] );
		$this->add_responsive_control( 'height', [
			'label'          => 'Height',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px', 'vh', 'em' ],
			'range'          => $px_vh,
			'default'        => [ 'size' => 640, 'unit' => 'px' ],
			'tablet_default' => [ 'size' => 560, 'unit' => 'px' ],
			'mobile_default' => [ 'size' => 520, 'unit' => 'px' ],
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-prime-slide' => 'min-height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'transition', [
			'label'   => 'Transition',
			'type'    => Controls::SELECT,
			'default' => 'fade',
			'options' => [ 'fade' => 'Fade', 'slide' => 'Slide', 'loop' => 'Slide (infinite loop)', 'cards' => 'Cards (stacked deck)' ],
		] );
		$this->add_control( 'fade_boxes', [
			'label'       => 'Fade in Boxes',
			'type'        => Controls::SWITCHER,
			'description' => 'Slider Revolution "random boxes": the new background appears tile by tile in random order, each tile fading in from a slight zoom inside its own box, over the old slide.',
			'condition'   => [ 'transition' => 'fade' ],
		] );
		$this->add_control( 'boxes_rows', [
			'label'     => 'Box Rows',
			'type'      => Controls::NUMBER,
			'min'       => 1,
			'max'       => 12,
			'default'   => 5,
			'condition' => [ 'transition' => 'fade', 'fade_boxes' => 'yes' ],
		] );
		$this->add_control( 'boxes_cols', [
			'label'     => 'Box Columns',
			'type'      => Controls::NUMBER,
			'min'       => 1,
			'max'       => 12,
			'default'   => 5,
			'condition' => [ 'transition' => 'fade', 'fade_boxes' => 'yes' ],
		] );
		$this->add_control( 'boxes_scale', [
			'label'       => 'Box Start Zoom',
			'type'        => Controls::NUMBER,
			'min'         => 0.5,
			'max'         => 2,
			'step'        => 0.05,
			'default'     => 1.1,
			'description' => '1 = no zoom.',
			'condition'   => [ 'transition' => 'fade', 'fade_boxes' => 'yes' ],
		] );
		$this->add_control( 'boxes_time', [
			'label'       => 'Box Fade (ms)',
			'type'        => Controls::NUMBER,
			'min'         => 100,
			'step'        => 50,
			'default'     => 600,
			'description' => 'Each box. The boxes start spread over the slider Speed, so the whole change takes Speed + this.',
			'condition'   => [ 'transition' => 'fade', 'fade_boxes' => 'yes' ],
		] );
		$this->add_control( 'cards_style', [
			'label'       => 'Card Layout',
			'type'        => Controls::SELECT,
			'default'     => 'stack',
			'options'     => [
				'stack' => 'Stack (deck, cards peek out behind)',
				'fan'   => 'Fan (cards spread in an arc, loops)',
			],
			'description' => 'Fan = Swiper "creative" arc: each card n steps away moves Spread·n % sideways, Lift·n % down, Depth·n px back, tilts Tilt·n° and turns Turn·n° from its bottom centre.',
			'condition'   => [ 'transition' => 'cards' ],
		] );
		$this->add_control( 'fan_spread', [
			'label'     => 'Fan Spread (% per card)',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'max'       => 200,
			'default'   => 90,
			'condition' => [ 'transition' => 'cards', 'cards_style' => 'fan' ],
		] );
		$this->add_control( 'fan_lift', [
			'label'     => 'Fan Drop (% per card)',
			'type'      => Controls::NUMBER,
			'min'       => -50,
			'max'       => 50,
			'step'      => 0.5,
			'default'   => 5,
			'condition' => [ 'transition' => 'cards', 'cards_style' => 'fan' ],
		] );
		$this->add_control( 'fan_tilt', [
			'label'     => 'Fan Tilt back (deg per card)',
			'type'      => Controls::NUMBER,
			'min'       => -45,
			'max'       => 45,
			'step'      => 0.5,
			'default'   => 2,
			'condition' => [ 'transition' => 'cards', 'cards_style' => 'fan' ],
		] );
		$this->add_control( 'fan_turn', [
			'label'     => 'Fan Turn (deg per card)',
			'type'      => Controls::NUMBER,
			'min'       => -45,
			'max'       => 45,
			'step'      => 0.5,
			'default'   => 10,
			'condition' => [ 'transition' => 'cards', 'cards_style' => 'fan' ],
		] );
		$this->add_control( 'fan_visible', [
			'label'       => 'Fan Cards Each Side',
			'type'        => Controls::NUMBER,
			'min'         => 1,
			'max'         => 8,
			'default'     => 4,
			'description' => 'Copies fill the ends when there are fewer slides than the fan shows.',
			'condition'   => [ 'transition' => 'cards', 'cards_style' => 'fan' ],
		] );
		$this->add_responsive_control( 'cards_width', [
			'label'      => 'Card Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 160, 'max' => 1200 ] ],
			'default'    => [ 'size' => 400, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}}' => '--shelfgrid-ps-card-w: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'transition' => 'cards' ],
		] );
		$this->add_control( 'cards_offset', [
			'label'       => 'Card Offset (% per card)',
			'type'        => Controls::NUMBER,
			'min'         => 0,
			'max'         => 40,
			'step'        => 0.5,
			'default'     => 8,
			'description' => 'How far each card behind peeks out (Swiper cards: 8).',
			'condition'   => [ 'transition' => 'cards' ],
		] );
		$this->add_control( 'cards_rotate', [
			'label'     => 'Card Turn (deg per card)',
			'type'      => Controls::NUMBER,
			'min'       => -20,
			'max'       => 20,
			'step'      => 0.5,
			'default'   => 2,
			'condition' => [ 'transition' => 'cards' ],
		] );
		$this->add_control( 'cards_depth', [
			'label'     => 'Card Depth (px per card)',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'max'       => 400,
			'step'      => 10,
			'default'   => 100,
			'condition' => [ 'transition' => 'cards' ],
		] );
		$this->add_control( 'cards_shadow', [
			'label'     => 'Card Shadow (0–1)',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'max'       => 1,
			'step'      => 0.05,
			'default'   => 0.15,
			'condition' => [ 'transition' => 'cards' ],
		] );
		$this->add_control( 'direction', [
			'label'     => 'Direction',
			'type'      => Controls::SELECT,
			'default'   => 'ltr',
			'options'   => [ 'ltr' => 'Left to right', 'rtl' => 'Right to left', 'ttb' => 'Vertical (top to bottom)' ],
			'condition' => [ 'transition!' => 'fade' ],
		] );
		$this->add_responsive_control( 'per_page', [
			'label'          => 'Slides Per View',
			'type'           => Controls::NUMBER,
			'min'            => 1,
			'max'            => 6,
			'default'        => 1,
			'tablet_default' => '',
			'mobile_default' => '',
			'inline'         => true,
			'condition'      => [ 'transition!' => 'fade', 'direction!' => 'ttb' ],
		] );
		$this->add_control( 'auto_width', [
			'label'       => 'Auto Width',
			'type'        => Controls::SWITCHER,
			'description' => 'Each slide keeps its own width (Slide › Slide Width), so slides of different widths sit side by side and the next one peeks in (Kimono partial view).',
			'condition'   => [ 'transition!' => 'fade', 'direction!' => 'ttb' ],
		] );
		$this->add_responsive_control( 'gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'condition'  => [ 'transition!' => 'fade' ],
		] );
		$this->add_responsive_control( 'peek', [
			'label'       => 'Side Peek',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', '%' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 300 ], '%' => [ 'min' => 0, 'max' => 30 ] ],
			'description' => 'Shows part of the previous and next slides.',
			'condition'   => [ 'transition!' => 'fade', 'direction!' => 'ttb' ],
		] );
		$this->add_control( 'carousel_3d', [
			'label'       => '3D Style',
			'type'        => Controls::SELECT,
			'default'     => '',
			'separator'   => 'before',
			'options'     => [
				''         => 'Flat',
				'panorama'  => 'Panorama (curved, like the inside of a cylinder)',
				'coverflow' => 'Coverflow (background tilts as it slides; text stays flat)',
			],
			'description' => 'Panorama needs several slides per view (3–5 works best); it loops and keeps the active slide centred.',
			'condition'   => [ 'transition!' => 'fade', 'direction!' => 'ttb' ],
		] );
		$this->add_control( 'coverflow_rotate', [
			'label'     => 'Coverflow Tilt (deg)',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'max'       => 90,
			'default'   => 50,
			'condition' => [ 'transition!' => 'fade', 'carousel_3d' => 'coverflow' ],
		] );
		$this->add_control( 'mouse_drift', [
			'label'       => 'Background Pointer Drift (px)',
			'type'        => Controls::NUMBER,
			'min'         => -200,
			'max'         => 200,
			'step'        => 1,
			'default'     => 0,
			'description' => 'Slide backgrounds ease after the pointer (negative = against it), up to half this distance each way; they are enlarged 5% so no edge shows. 0 = off.',
		] );
		$this->add_control( 'coverflow_target', [
			'label'     => 'Coverflow Tilts',
			'type'      => Controls::SELECT,
			'default'   => 'bg',
			'options'   => [
				'bg'    => 'Background only (text stays flat)',
				'slide' => 'Whole slide (Swiper coverflow)',
			],
			'condition' => [ 'transition!' => 'fade', 'carousel_3d' => 'coverflow' ],
		] );
		$this->add_control( 'coverflow_shadows', [
			'label'       => 'Coverflow Shadows',
			'type'        => Controls::SWITCHER,
			'description' => 'Darkens the side of a tilted slide that faces away, more the further it is from the centre.',
			'condition'   => [ 'transition!' => 'fade', 'carousel_3d' => 'coverflow' ],
		] );
		$this->add_control( 'coverflow_depth', [
			'label'     => 'Coverflow Depth (px)',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'max'       => 1000,
			'step'      => 10,
			'default'   => 100,
			'condition' => [ 'transition!' => 'fade', 'carousel_3d' => 'coverflow' ],
		] );
		$this->add_responsive_control( 'panorama_rotate', [
			'label'          => 'Curve (degrees per slide)',
			'type'           => Controls::NUMBER,
			'min'            => 5,
			'max'            => 80,
			'step'           => 1,
			'default'        => 25,
			'tablet_default' => 30,
			'mobile_default' => 40,
			'condition'      => [ 'transition!' => 'fade', 'carousel_3d' => 'panorama' ],
		] );
		$this->add_responsive_control( 'panorama_ratio', [
			'label'       => 'Card Shape (height ÷ width)',
			'type'        => Controls::NUMBER,
			'min'         => 0.4,
			'max'         => 2.5,
			'step'        => 0.01,
			'default'     => '',
			'placeholder' => '1',
			'description' => 'Optional. Empty: cards use Height (the Panorama demo uses 378 / 308 px). A value locks the shape instead, e.g. 1 = square, 1.42 = portrait.',
			'selectors'   => [ '{{WRAPPER}}.shelfgrid-ps--panorama .shelfgrid-prime-slide' => 'aspect-ratio: 1 / {{VALUE}}; min-height: 0 !important; height: auto;' ],
			'condition'   => [ 'transition!' => 'fade', 'carousel_3d' => 'panorama' ],
		] );
		$this->add_control( 'panorama_depth', [
			'label'       => 'Depth',
			'type'        => Controls::NUMBER,
			'min'         => 0,
			'max'         => 800,
			'step'        => 10,
			'default'     => 150,
			'description' => 'How far the centre card sits back (px). With Perspective 1200 this matches the ShelfGrid Slider Panorama demo; wider cards curve more strongly, as there.',
			'condition'   => [ 'transition!' => 'fade', 'carousel_3d' => 'panorama' ],
		] );
		$this->add_control( 'panorama_perspective', [
			'label'     => 'Perspective',
			'type'      => Controls::NUMBER,
			'min'       => 300,
			'max'       => 4000,
			'step'      => 50,
			'default'   => 1200,
			'selectors' => [ '{{WRAPPER}}:where(.shelfgrid-ps--panorama) .splide__track' => 'perspective: {{VALUE}}px;' ],
			'condition' => [ 'transition!' => 'fade', 'carousel_3d' => 'panorama' ],
		] );
		$this->add_responsive_control( 'active_scale', [
			'label'          => 'Active Slide Scale',
			'type'           => Controls::NUMBER,
			'min'            => 1,
			'max'            => 2,
			'step'           => 0.05,
			'default'        => '',
			'placeholder'    => '1',
			'description'    => 'Grows the active slide over its neighbours (Fiestar uses 1.3 from tablet up, 1 on mobile). Give the slider top/bottom padding (Advanced › Layout) for the extra height.',
			'separator'      => 'before',
			'selectors'      => [
				'{{WRAPPER}} .splide__slide.is-active > .shelfgrid-prime-slide' => 'transform: scale({{VALUE}});',
			],
			'condition'      => [ 'transition!' => 'fade' ],
		] );
		$this->add_control( 'inactive_style', [
			'label'        => 'Inactive Slides',
			'type'         => Controls::SELECT,
			'default'      => '',
			'options'      => [
				''          => 'Show everything',
				'hide'      => 'Hide layers + overlay (active slide only)',
				'layers'    => 'Hide layers only (keep the overlay)',
				'grayscale' => 'Hide layers + overlay, grayscale',
				'dim'       => 'Hide layers + overlay, dimmed',
			],
			'description'  => 'Fiestar style: only the active card shows its text and overlay; they slide up as it becomes active.',
			'prefix_class' => 'shelfgrid-ps--inactive-',
			'condition'    => [ 'transition!' => 'fade' ],
		] );
		$this->add_control( 'focus_center', [
			'label'     => 'Center Active Slide',
			'type'      => Controls::SWITCHER,
			'condition' => [ 'transition!' => 'fade', 'direction!' => 'ttb' ],
		] );
		$this->end_controls_section();

		/* Autoplay ----------------------------------------------------- */
		$this->start_controls_section( 'section_autoplay', [ 'label' => 'Autoplay' ] );
		$this->add_control( 'autoplay', [
			'label'   => 'Autoplay',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'interval', [
			'label'     => 'Slide Duration (ms)',
			'type'      => Controls::NUMBER,
			'min'       => 1000,
			'step'      => 500,
			'default'   => 6000,
			'condition' => [ 'autoplay' => 'yes' ],
		] );
		$this->add_control( 'pause_hover', [
			'label'     => 'Pause On Hover',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'autoplay' => 'yes' ],
		] );
		$this->add_control( 'progress', [
			'label'     => 'Progress Bar',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'autoplay' => 'yes' ],
		] );
		$this->add_control( 'progress_position', [
			'label'     => 'Progress Position',
			'type'      => Controls::SELECT,
			'default'   => 'bottom',
			'options'   => [ 'bottom' => 'Bottom', 'top' => 'Top' ],
			'condition' => [ 'autoplay' => 'yes', 'progress' => 'yes' ],
		] );
		$this->end_controls_section();

		/* Motion ------------------------------------------------------- */
		$this->start_controls_section( 'section_motion', [ 'label' => 'Motion' ] );
		$this->add_control( 'speed', [
			'label'   => 'Transition Speed (ms)',
			'type'    => Controls::NUMBER,
			'min'     => 100,
			'step'    => 50,
			'default' => 900,
		] );
		$this->add_control( 'easing', [
			'label'   => 'Easing',
			'type'    => Controls::SELECT,
			'default' => 'cubic-bezier(0.65, 0, 0.35, 1)',
			'options' => Layers::easing_options(),
		] );
		$this->add_control( 'effect', [
			'label'       => 'Zoom Effect',
			'type'        => Controls::SELECT,
			'default'     => '',
			'separator'   => 'before',
			'options'     => [
				''      => 'None',
				'frame' => 'Frame: zoom out, slide, zoom in',
				'scale' => 'Scale: zoom out, slide, zoom in',
			],
			'description' => 'Before each change the slide zooms out (a frame closes in, or the whole slide shrinks), then it moves, then zooms back in. With Fade it plays as a pulse.',
		] );
		$this->add_control( 'effect_duration', [
			'label'     => 'Zoom Duration (ms)',
			'type'      => Controls::NUMBER,
			'min'       => 100,
			'step'      => 50,
			'default'   => 350,
			'condition' => [ 'effect!' => '' ],
		] );
		$this->add_control( 'effect_size', [
			'label'       => 'Frame Thickness',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%' ],
			'range'       => [ '%' => [ 'min' => 2, 'max' => 20, 'step' => 0.5 ] ],
			'default'     => [ 'size' => 8.5, 'unit' => '%' ],
			'description' => 'Share of the slider width.',
			'condition'   => [ 'effect' => 'frame' ],
		] );
		$this->add_control( 'effect_scale', [
			'label'     => 'Zoom Out To',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.6, 'max' => 0.98, 'step' => 0.01 ] ],
			'default'   => [ 'size' => 0.86, 'unit' => 'px' ],
			'condition' => [ 'effect' => 'scale' ],
		] );
		$this->add_control( 'effect_color', [
			'label'       => 'Frame / Backdrop Color',
			'type'        => Controls::COLOR,
			'default'     => '#0f1115',
			'description' => 'Shows around the zoomed-out slide.',
			'selectors'   => [
				'{{WRAPPER}} .shelfgrid-ps-frame' => 'border-color: {{VALUE}};',
				'{{WRAPPER}}:where(.shelfgrid-ps--effect-scale) .shelfgrid-ps-splide' => 'background-color: {{VALUE}};',
			],
			'condition'   => [ 'effect!' => '' ],
		] );
		$this->add_control( 'bg_parallax', [
			'label'       => 'Background Parallax',
			'type'        => Controls::SWITCHER,
			'separator'   => 'before',
			'description' => 'Backgrounds move slower than the slides (Drift / Inner) or than the page as it scrolls (Scroll).',
		] );
		$this->add_control( 'bg_parallax_mode', [
			'label'       => 'Parallax Style',
			'type'        => Controls::SELECT,
			'default'     => 'drift',
			'options'     => [
				'drift' => 'Drift in (the new background glides into place)',
				'inner'  => 'Inner (the background moves slower than the slide)',
				'scroll' => 'Scroll (the background moves slower than the page; works with Fade)',
			],
			'description' => 'Drift and Inner need a sliding transition. Inner follows the slide as it moves, also while dragging; layers can move at their own speed with Advanced › Position › Parallax Shift.',
			'condition'   => [ 'bg_parallax' => 'yes' ],
		] );
		$this->add_control( 'bg_parallax_strength', [
			'label'       => 'Parallax Strength (%)',
			'type'        => Controls::NUMBER,
			'min'         => 0,
			'max'         => 100,
			'step'        => 5,
			'default'     => 75,
			'description' => '75 = the background travels only a quarter of the distance (of the slide, or of the page scroll).',
			'condition'   => [ 'bg_parallax' => 'yes', 'bg_parallax_mode' => [ 'inner', 'scroll' ] ],
		] );
		$this->add_control( 'bg_parallax_distance', [
			'label'     => 'Parallax Distance (px)',
			'type'      => Controls::NUMBER,
			'min'       => 20,
			'step'      => 10,
			'default'   => 200,
			'condition' => [ 'transition!' => 'fade', 'bg_parallax' => 'yes', 'bg_parallax_mode' => 'drift' ],
		] );
		$this->add_control( 'rewind', [
			'label'     => 'Rewind At End',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'type!' => 'loop' ],
		] );
		$this->add_control( 'drag', [
			'label'   => 'Swipe / Drag',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'keyboard', [
			'label'   => 'Keyboard Arrows',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'wheel', [
			'label' => 'Mouse Wheel',
			'type'  => Controls::SWITCHER,
		] );
		$this->end_controls_section();

		/* Navigation --------------------------------------------------- */
		$this->start_controls_section( 'section_nav', [ 'label' => 'Navigation' ] );
		$this->add_control( 'arrows', [
			'label'   => 'Arrows',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'arrows_position', [
			'label'     => 'Arrows Position',
			'type'      => Controls::SELECT,
			'default'   => 'sides',
			'options'   => [
				'sides'         => 'Sides',
				'bottom-left'   => 'Bottom left',
				'bottom-center' => 'Bottom center',
				'bottom-right'  => 'Bottom right',
				'right-stack'   => 'Right, stacked',
			],
			'prefix_class' => 'shelfgrid-ps--arrows-',
			'condition' => [ 'arrows' => 'yes' ],
		] );
		$this->add_control( 'arrows_reveal', [
			'label'        => 'Show Arrows On Hover',
			'type'         => Controls::SWITCHER,
			'description'  => 'Arrows fade in while the pointer is over the slider (always shown on touch screens); a disabled arrow at either end is hidden.',
			'prefix_class' => 'shelfgrid-ps--arrows-reveal-',
			'condition'    => [ 'arrows' => 'yes' ],
		] );
		$this->add_control( 'arrow_prev', [
			'label'     => 'Previous Icon',
			'type'      => Controls::ICONS,
			'condition' => [ 'arrows' => 'yes' ],
		] );
		$this->add_control( 'arrow_next', [
			'label'     => 'Next Icon',
			'type'      => Controls::ICONS,
			'condition' => [ 'arrows' => 'yes' ],
		] );
		$this->add_control( 'pagination', [
			'label'     => 'Pagination',
			'type'      => Controls::SELECT,
			'default'   => 'dots',
			'separator' => 'before',
			'options'   => [
				''         => 'None',
				'dots'     => 'Dots',
				'lines'    => 'Lines',
				'numbers'  => 'Numbers',
				'fraction' => 'Fraction (01 / 05)',
			],
			'prefix_class' => 'shelfgrid-ps--pag-',
		] );
		$this->add_control( 'pagination_position', [
			'label'        => 'Pagination Position',
			'type'         => Controls::SELECT,
			'default'      => 'bottom-center',
			'options'      => [
				'bottom-center' => 'Bottom center',
				'bottom-left'   => 'Bottom left',
				'bottom-right'  => 'Bottom right',
				'right'         => 'Right, vertical',
				'left'          => 'Left, vertical',
			],
			'prefix_class' => 'shelfgrid-ps--pagpos-',
			'condition'    => [ 'pagination!' => '' ],
		] );
		$this->end_controls_section();

		/* Layer sequence ---------------------------------------------- */
		$this->start_controls_section( 'section_layers', [ 'label' => 'Layer Animation' ] );
		$this->add_control( 'layers_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Layers that have no animation of their own can be animated here, one after another in the order they sit in the slide.',
		] );
		$this->add_control( 'auto_anim', [
			'label'   => 'Auto-animate Layers',
			'type'    => Controls::SELECT,
			'default' => 'fade-up',
			'options' => array_merge( [ '' => 'Off' ], array_diff_key( Layers::animation_options(), [ '' => '', 'typewriter' => '' ] ) ),
		] );
		$this->add_control( 'auto_start', [
			'label'     => 'Start Delay (ms)',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'step'      => 50,
			'default'   => 200,
			'condition' => [ 'auto_anim!' => '' ],
		] );
		$this->add_control( 'auto_step', [
			'label'     => 'Delay Between Layers (ms)',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'step'      => 50,
			'default'   => 150,
			'condition' => [ 'auto_anim!' => '' ],
		] );
		$this->add_control( 'auto_duration', [
			'label'     => 'Duration (ms)',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'step'      => 50,
			'default'   => 900,
			'condition' => [ 'auto_anim!' => '' ],
		] );
		$this->add_control( 'replay_layers', [
			'label'       => 'Replay On Every Visit',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'separator'   => 'before',
			'description' => 'Off: each slide animates its layers the first time only.',
		] );
		$this->end_controls_section();

		/* STYLE: General ----------------------------------------------- */
		$this->start_controls_section( 'style_box', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'radius', [
			'label'      => 'Slide Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-prime-slide' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; overflow: hidden;' ],
		] );
		$this->add_responsive_control( 'window_start', [
			'label'       => 'Image Window Start (left)',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%', 'px', 'vw' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 70 ], 'px' => [ 'min' => 0, 'max' => 900 ] ],
			'description' => 'Slides play in a window that starts this far from the left; the space before it shows the Frame Background (Sniper).',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-ps-splide > .splide__track' => 'margin-left: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'box_width', [
			'label'       => 'Boxed Content Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 600, 'max' => 1920 ] ],
			'description' => 'Keeps every slide\'s content and positioned layers inside a centred box this wide (e.g. the site wrapper width); slide backgrounds stay full width. A slide can set its own.',
			'selectors'   => [ '{{WRAPPER}}' => '--shelfgrid-ps-box: {{SIZE}}{{UNIT}}; --shelfgrid-ps-boxed: 1;' ],
		] );
		$this->add_control( 'frame_bg', [
			'label'     => 'Frame Background',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps-splide' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'grid_lines', [
			'label'       => 'Grid Lines',
			'type'        => Controls::NUMBER,
			'min'         => 0,
			'max'         => 12,
			'description' => 'Vertical lines over the slides, splitting the window into this many columns. 0 = none.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-ps-splide > .splide__track::after' => 'content: ""; background-image: repeating-linear-gradient(90deg, {{grid_color.VALUE}} 0 1px, transparent 1px calc(100% / {{VALUE}}));' ],
		] );
		$this->add_control( 'grid_color', [
			'label'   => 'Grid Line Color',
			'type'    => Controls::COLOR,
			'default' => 'rgba(255,255,255,0.2)',
		] );
		$this->add_control( 'text_color', [
			'label'       => 'Default Text Color',
			'type'        => Controls::COLOR,
			'default'     => '#ffffff',
			'description' => 'Each slide can override it.',
			'selectors'   => [ '{{WRAPPER}}' => '--shelfgrid-ps-text: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* STYLE: Arrows ------------------------------------------------ */
		$on_arrows = [ 'arrows' => 'yes' ];
		$arrow     = '{{WRAPPER}} .shelfgrid-ps-arrows .splide__arrow';
		// The swipe hover keeps the normal look and paints the hover background in a sliding ::before.
		$arrow_hover = '{{WRAPPER}}:where(:not(.shelfgrid-ps--arrow-fx-swipe)) .shelfgrid-ps-arrows .splide__arrow:hover:not(:disabled), {{WRAPPER}} .shelfgrid-ps-arrows .splide__arrow:focus-visible';
		$this->start_controls_section( 'style_arrows', [
			'label'     => 'Arrows',
			'tab'       => Controls::TAB_STYLE,
			'condition' => $on_arrows,
		] );
		$this->add_control( 'arrow_shape', [
			'label'                => 'Shape',
			'type'                 => Controls::SELECT,
			'default'              => 'circle',
			'options'              => [ 'circle' => 'Circle', 'square' => 'Square', 'rounded' => 'Rounded', 'plain' => 'Icon only' ],
			'prefix_class'         => 'shelfgrid-ps--arrow-',
			'selectors_dictionary' => [ 'circle' => '50%', 'square' => '0', 'rounded' => '12px', 'plain' => '50%' ],
			'selectors'            => [ $arrow => 'border-radius: {{VALUE}};' ],
		] );
		$this->add_control( 'arrow_hover_fx', [
			'label'        => 'Hover Effect',
			'type'         => Controls::SELECT,
			'default'      => '',
			'options'      => [ '' => 'Colour change', 'swipe' => 'Skewed swipe + icon spin (Fiestar)' ],
			'prefix_class' => 'shelfgrid-ps--arrow-fx-',
		] );
		$this->add_responsive_control( 'arrow_size', [
			'label'      => 'Button Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 120 ] ],
			'selectors'  => [ '{{WRAPPER}}' => '--shelfgrid-ps-arrow-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'arrow_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 60 ] ],
			'default'    => [ 'size' => 20, 'unit' => 'px' ],
			'selectors'  => [ $arrow . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
			'condition'  => $on_arrows,
		] );
		$this->add_responsive_control( 'arrow_offset', [
			'label'      => 'Edge Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 160 ] ],
			'selectors'  => [ '{{WRAPPER}}' => '--shelfgrid-ps-arrow-offset: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'arrows_gap', [
			'label'      => 'Space Between',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => [ 'size' => 10, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}}:where(.shelfgrid-ps--arrows-bottom-left, .shelfgrid-ps--arrows-bottom-center, .shelfgrid-ps--arrows-bottom-right, .shelfgrid-ps--arrows-right-stack) .shelfgrid-ps-arrows' => 'gap: {{SIZE}}{{UNIT}};' ],
			'condition'  => $on_arrows + [ 'arrows_position!' => 'sides' ],
		] );
		$this->add_control( 'arrow_border_width', [
			'label'      => 'Border Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 10 ] ],
			'default'    => [ 'size' => 1, 'unit' => 'px' ],
			'selectors'  => [ $arrow => 'border-width: {{SIZE}}{{UNIT}};' ],
			'condition'  => $on_arrows,
		] );
		$this->add_control( 'arrow_blur', [
			'label'      => 'Backdrop Blur',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => [ 'size' => 6, 'unit' => 'px' ],
			'selectors'  => [ $arrow => '-webkit-backdrop-filter: blur({{SIZE}}{{UNIT}}); backdrop-filter: blur({{SIZE}}{{UNIT}});' ],
			'condition'  => $on_arrows + [ 'arrow_shape!' => 'plain' ],
		] );
		$this->start_controls_tabs( 'tabs_arrows' );
		$this->start_controls_tab( 'tab_arrows_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'arrow_color', [
			'label'     => 'Icon Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $arrow => 'color: {{VALUE}};' ],
			'condition' => $on_arrows,
		] );
		$this->add_control( 'arrow_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255,255,255,0.08)',
			'selectors' => [ $arrow => 'background-color: {{VALUE}};' ],
			'condition' => $on_arrows + [ 'arrow_shape!' => 'plain' ],
		] );
		$this->add_control( 'arrow_border', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255,255,255,0.45)',
			'selectors' => [ $arrow => 'border-color: {{VALUE}};' ],
			'condition' => $on_arrows + [ 'arrow_shape!' => 'plain' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_arrows_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'arrow_color_hover', [
			'label'       => 'Icon Color',
			'type'        => Controls::COLOR,
			'default'     => '#111111',
			'description' => 'Until you set one, Icon only uses the accent colour and Skewed swipe keeps the normal icon colour.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-ps-arrows .splide__arrow:hover:not(:disabled), {{WRAPPER}} .shelfgrid-ps-arrows .splide__arrow:focus-visible' => 'color: {{VALUE}};' ],
			'condition'   => $on_arrows,
		] );
		$this->add_control( 'arrow_bg_hover', [
			'label'      => 'Background',
			'type'       => Controls::COLOR,
			'default'    => '#ffffff',
			'selectors'  => [
				$arrow_hover => 'background-color: {{VALUE}};',
				'{{WRAPPER}}:where(.shelfgrid-ps--arrow-fx-swipe) .shelfgrid-ps-arrows .splide__arrow::before' => 'background-color: {{VALUE}};',
			],
			'conditions' => [
				'relation' => 'and',
				'terms'    => [
					[ 'name' => 'arrows', 'operator' => '==', 'value' => 'yes' ],
					[
						'relation' => 'or',
						'terms'    => [
							[ 'name' => 'arrow_shape', 'operator' => '!=', 'value' => 'plain' ],
							[ 'name' => 'arrow_hover_fx', 'operator' => '==', 'value' => 'swipe' ],
						],
					],
				],
			],
		] );
		$this->add_control( 'arrow_border_hover', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $arrow_hover => 'border-color: {{VALUE}};' ],
			'condition' => $on_arrows + [ 'arrow_shape!' => 'plain', 'arrow_hover_fx!' => 'swipe' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* STYLE: Pagination -------------------------------------------- */
		$page      = ' .splide__pagination__page';
		$dots      = '{{WRAPPER}}:where(.shelfgrid-ps--pag-dots)' . $page;
		$lines_h   = '{{WRAPPER}}:where(.shelfgrid-ps--pag-lines:not(.shelfgrid-ps--pagpos-right):not(.shelfgrid-ps--pagpos-left))' . $page;
		$lines_v   = '{{WRAPPER}}:where(.shelfgrid-ps--pag-lines.shelfgrid-ps--pagpos-right, .shelfgrid-ps--pag-lines.shelfgrid-ps--pagpos-left)' . $page;
		$bars      = '{{WRAPPER}}:where(.shelfgrid-ps--pag-dots, .shelfgrid-ps--pag-lines)' . $page;
		$numbers   = '{{WRAPPER}}:where(.shelfgrid-ps--pag-numbers)' . $page;
		$this->start_controls_section( 'style_pagination', [
			'label'     => 'Pagination',
			'tab'       => Controls::TAB_STYLE,
			'condition' => [ 'pagination!' => '' ],
		] );
		$this->add_responsive_control( 'dot_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 4, 'max' => 60 ] ],
			'default'    => [ 'size' => 10, 'unit' => 'px' ],
			'description' => 'Dot diameter; a line is 2.6× this long (5.2× when active).',
			'selectors'  => [
				$dots                  => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				$lines_h               => 'width: calc({{SIZE}}{{UNIT}} * 2.6);',
				$lines_h . '.is-active' => 'width: calc({{SIZE}}{{UNIT}} * 5.2);',
				$lines_v               => 'height: calc({{SIZE}}{{UNIT}} * 2.6);',
				$lines_v . '.is-active' => 'height: calc({{SIZE}}{{UNIT}} * 5.2);',
			],
			'condition'  => [ 'pagination' => [ 'dots', 'lines' ] ],
		] );
		$this->add_control( 'line_weight', [
			'label'      => 'Line Thickness',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 12 ] ],
			'default'    => [ 'size' => 3, 'unit' => 'px' ],
			'selectors'  => [
				$lines_h => 'height: {{SIZE}}{{UNIT}};',
				$lines_v => 'width: {{SIZE}}{{UNIT}};',
			],
			'condition'  => [ 'pagination' => 'lines' ],
		] );
		$this->add_control( 'dot_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 999 ] ],
			'default'    => [ 'size' => 999, 'unit' => 'px' ],
			'selectors'  => [ $bars => 'border-radius: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'pagination' => [ 'dots', 'lines' ] ],
		] );
		$this->add_responsive_control( 'dot_gap', [
			'label'      => 'Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => [ 'size' => 10, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .splide__pagination' => 'gap: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'pagination' => [ 'dots', 'lines', 'numbers' ] ],
		] );
		$this->add_responsive_control( 'pag_offset', [
			'label'      => 'Edge Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 160 ] ],
			'selectors'  => [ '{{WRAPPER}}' => '--shelfgrid-ps-pag-offset: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'pag_side_padding', [
			'label'       => 'Side Padding',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 160 ] ],
			'default'     => [ 'size' => 24, 'unit' => 'px' ],
			'description' => 'Keeps a bottom row of dots off the slider edges (the side it is aligned to uses the arrows\' Edge Offset).',
			'selectors'   => [
				'{{WRAPPER}}:where(.shelfgrid-ps--pagpos-bottom-center) .splide__pagination' => 'padding-left: {{SIZE}}{{UNIT}}; padding-right: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}}:where(.shelfgrid-ps--pagpos-bottom-left) .splide__pagination'   => 'padding-right: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}}:where(.shelfgrid-ps--pagpos-bottom-right) .splide__pagination'  => 'padding-left: {{SIZE}}{{UNIT}};',
			],
			'condition'   => [ 'pagination' => [ 'dots', 'lines', 'numbers' ], 'pagination_position' => [ 'bottom-center', 'bottom-left', 'bottom-right' ] ],
		] );
		$this->add_control( 'dot_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255,255,255,0.45)',
			'selectors' => [
				$bars    => 'background-color: {{VALUE}};',
				$numbers => 'color: {{VALUE}};',
				'{{WRAPPER}} .shelfgrid-ps-fraction__sep, {{WRAPPER}} .shelfgrid-ps-fraction__total' => 'color: {{VALUE}};',
			],
			'condition' => [ 'pagination!' => '' ],
		] );
		$this->add_control( 'dot_active', [
			'label'     => 'Active Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [
				$bars . '.is-active'    => 'background-color: {{VALUE}};',
				$numbers . '.is-active' => 'color: {{VALUE}};',
				'{{WRAPPER}} .shelfgrid-ps-fraction' => 'color: {{VALUE}};',
			],
			'condition' => [ 'pagination!' => '' ],
		] );
		$this->add_responsive_control( 'num_padding', [
			'label'      => 'Number Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '6', 'right' => '4', 'bottom' => '6', 'left' => '4', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ $numbers => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			'condition'  => [ 'pagination' => 'numbers' ],
		] );
		$this->add_control( 'num_line', [
			'label'       => 'Active Underline',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 8 ] ],
			'default'     => [ 'size' => 2, 'unit' => 'px' ],
			'description' => 'Thickness of the line under the active number (in its colour).',
			'selectors'   => [ $numbers => 'border-bottom-width: {{SIZE}}{{UNIT}};' ],
			'condition'   => [ 'pagination' => 'numbers' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'pag_typography',
			'label'          => 'Typography',
			'selector'       => $numbers,
			'fields_options' => [
				'font_size'      => [ 'default' => [ 'size' => 14, 'unit' => 'px' ] ],
				'font_weight'    => [ 'default' => '600' ],
				'letter_spacing' => [ 'default' => [ 'size' => 0.06, 'unit' => 'em' ] ],
			],
			'condition'      => [ 'pagination' => 'numbers' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'fraction_typography',
			'label'          => 'Typography',
			'selector'       => '{{WRAPPER}} .shelfgrid-ps-fraction',
			'fields_options' => [
				'font_size'      => [ 'default' => [ 'size' => 14, 'unit' => 'px' ] ],
				'font_weight'    => [ 'default' => '600' ],
				'letter_spacing' => [ 'default' => [ 'size' => 0.08, 'unit' => 'em' ] ],
			],
			'condition'      => [ 'pagination' => 'fraction' ],
		] );
		$this->add_control( 'fraction_current_size', [
			'label'      => 'Current Number Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'em', 'px' ],
			'range'      => [ 'em' => [ 'min' => 0.5, 'max' => 5, 'step' => 0.1 ], 'px' => [ 'min' => 8, 'max' => 120 ] ],
			'default'    => [ 'size' => 2.1, 'unit' => 'em' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-fraction__current' => 'font-size: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'pagination' => 'fraction' ],
		] );
		$this->add_control( 'fraction_gap', [
			'label'      => 'Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => [ 'size' => 8, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-fraction' => 'gap: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'pagination' => 'fraction' ],
		] );
		$this->end_controls_section();

		/* STYLE: Progress ---------------------------------------------- */
		$on_progress = [ 'autoplay' => 'yes', 'progress' => 'yes' ];
		$this->start_controls_section( 'style_progress', [
			'label'     => 'Progress Bar',
			'tab'       => Controls::TAB_STYLE,
			'condition' => $on_progress,
		] );
		$this->add_control( 'progress_height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 12 ] ],
			'default'    => [ 'size' => 3, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-progress' => 'height: {{SIZE}}{{UNIT}};' ],
			'condition'  => $on_progress,
		] );
		$this->add_control( 'progress_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps-progress__bar' => 'background-color: {{VALUE}};' ],
			'condition' => $on_progress,
		] );
		$this->add_control( 'progress_track', [
			'label'     => 'Track Color',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255,255,255,0.18)',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps-progress' => 'background-color: {{VALUE}};' ],
			'condition' => $on_progress,
		] );
		$this->end_controls_section();
	}

	/**
	 * Arrow hover defaults that depend on the look: "Icon only" turns the icon the accent
	 * colour and "Skewed swipe" keeps the normal icon colour over a #98001a swipe, unless
	 * the slider sets its own hover colours. The editor sends every attribute with its
	 * default filled in, so a value equal to the default counts as unset.
	 *
	 * @param array $attributes Saved block attributes.
	 * @return array
	 */
	public function prepare_settings( array $attributes ) {
		$s     = parent::prepare_settings( $attributes );
		$swipe = 'swipe' === ( $s['arrow_hover_fx'] ?? '' );
		$unset = function ( $id ) use ( $attributes ) {
			return ! array_key_exists( $id, $attributes ) || $attributes[ $id ] === ( $this->get_controls()[ $id ]['default'] ?? null );
		};
		if ( $unset( 'arrow_color_hover' ) ) {
			if ( $swipe ) {
				$s['arrow_color_hover'] = $s['arrow_color'] ?? '#ffffff';
			} elseif ( 'plain' === ( $s['arrow_shape'] ?? '' ) ) {
				$s['arrow_color_hover'] = 'var(--shelfgrid-ps-accent)';
			}
		}
		if ( $swipe && $unset( 'arrow_bg_hover' ) ) {
			$s['arrow_bg_hover'] = '#98001a';
		}
		return $s;
	}

	/* ------------------------------------------------------------------ */
	/* Splide config                                                       */
	/* ------------------------------------------------------------------ */

	/**
	 * Splide options for the instance being rendered.
	 *
	 * @return array
	 */
	public function get_splide_options() {
		$s       = $this->settings;
		// Cards = Splide fade (slides stacked in place); slider.js cards() lays out the deck.
		$type    = in_array( $s['transition'], [ 'fade', 'slide', 'loop' ], true ) ? $s['transition'] : 'fade';
		$is_fade = 'fade' === $type;
		$dir     = $is_fade ? 'ltr' : ( in_array( $s['direction'], [ 'ltr', 'rtl', 'ttb' ], true ) ? $s['direction'] : 'ltr' );
		$size    = function ( $v ) {
			return is_array( $v ) && '' !== ( $v['size'] ?? '' ) ? $v['size'] . ( $v['unit'] ?? 'px' ) : null;
		};

		$opts = [
			'type'         => $type,
			'direction'    => $dir,
			'speed'        => max( 100, (int) $s['speed'] ),
			'easing'       => (string) $s['easing'],
			'rewind'       => 'loop' !== $type && 'yes' === $s['rewind'],
			'rewindSpeed'  => max( 100, (int) $s['speed'] ),
			'drag'         => 'yes' === $s['drag'],
			'keyboard'     => 'yes' === $s['keyboard'] ? 'focused' : false,
			'wheel'        => 'yes' === $s['wheel'],
			'arrows'       => 'yes' === $s['arrows'],
			'pagination'   => in_array( $s['pagination'], [ 'dots', 'lines', 'numbers' ], true ),
			'autoplay'     => 'yes' === $s['autoplay'],
			'interval'     => max( 1000, (int) $s['interval'] ),
			'pauseOnHover' => 'yes' === $s['pause_hover'],
			'pauseOnFocus' => true,
			'resetProgress' => true,
			'perPage'      => 1,
			'perMove'      => 1,
			'gap'          => 0,
			'lazyLoad'     => false,
			'i18n'         => [ 'prev' => 'Previous slide', 'next' => 'Next slide' ],
			'breakpoints'  => [],
		];
		if ( 'loop' === $type ) {
			$opts['rewind'] = false;
		}

		if ( ! $is_fade ) {
			$opts['perPage'] = max( 1, (int) ( $s['per_page'] ?: 1 ) );
			$opts['gap']     = $size( $s['gap'] ) ?? 0;
			$peek            = $size( $s['peek'] );
			if ( $peek && 'ttb' !== $dir ) {
				$opts['padding'] = $peek;
			}
			if ( 'yes' === ( $s['auto_width'] ?? '' ) && 'ttb' !== $dir ) {
				$opts['autoWidth'] = true;
			}
			if ( 'yes' === $s['focus_center'] && 'ttb' !== $dir ) {
				$opts['focus'] = 'center';
			}
			if ( 'ttb' === $dir ) {
				$opts['perPage'] = 1;
				$opts['height']  = $size( $s['height'] ) ?? '640px';
			}
		}

		// Panorama: centred infinite loop.
		if ( $this->is_panorama() ) {
			$opts['type']   = 'loop';
			$opts['focus']  = 'center';
			$opts['rewind'] = false;
			unset( $opts['padding'] );
		}

		$breakpoints = \SHELFGRID_BC\CSS_Generator::breakpoints( $this );
		foreach ( $breakpoints as $device => $max ) {
			$bp = [];
			if ( ! $is_fade && 'ttb' !== $dir && '' !== (string) ( $s[ 'per_page_' . $device ] ?? '' ) ) {
				$bp['perPage'] = max( 1, (int) $s[ 'per_page_' . $device ] );
			}
			if ( ! $is_fade && null !== $size( $s[ 'gap_' . $device ] ?? null ) ) {
				$bp['gap'] = $size( $s[ 'gap_' . $device ] );
			}
			if ( ! $is_fade && 'ttb' !== $dir && null !== $size( $s[ 'peek_' . $device ] ?? null ) ) {
				$bp['padding'] = $size( $s[ 'peek_' . $device ] );
			}
			if ( 'ttb' === $dir && null !== $size( $s[ 'height_' . $device ] ?? null ) ) {
				$bp['height'] = $size( $s[ 'height_' . $device ] );
			}
			if ( $bp ) {
				$opts['breakpoints'][ (int) $max ] = $bp;
			}
		}
		if ( ! $opts['breakpoints'] ) {
			unset( $opts['breakpoints'] );
		}
		return $opts;
	}

	/** @return bool Panorama 3D carousel on. */
	public function is_panorama() {
		$s = $this->settings;
		return 'panorama' === ( $s['carousel_3d'] ?? '' ) && 'fade' !== $s['transition'] && 'ttb' !== $s['direction'];
	}

	/**
	 * Our own runtime options (layers, pagination flavour, progress).
	 *
	 * @return array
	 */
	public function get_runtime_options() {
		$s = $this->settings;
		return [
			'pagination' => (string) $s['pagination'],
			'progress'   => 'yes' === $s['autoplay'] && 'yes' === $s['progress'],
			'replay'     => 'yes' === $s['replay_layers'],
			'cards'      => 'cards' === $s['transition'] ? [
				'offset' => (float) ( $s['cards_offset'] ?? 8 ),
				'rotate' => (float) ( $s['cards_rotate'] ?? 2 ),
				'depth'  => (float) ( $s['cards_depth'] ?? 100 ),
				'shadow' => (float) ( $s['cards_shadow'] ?? 0.15 ),
				'style'  => 'fan' === ( $s['cards_style'] ?? '' ) ? 'fan' : 'stack',
				'spread' => (float) ( $s['fan_spread'] ?? 90 ),
				'lift'   => (float) ( $s['fan_lift'] ?? 5 ),
				'tilt'   => (float) ( $s['fan_tilt'] ?? 2 ),
				'turn'   => (float) ( $s['fan_turn'] ?? 10 ),
				'side'   => max( 1, (int) ( $s['fan_visible'] ?? 4 ) ),
			] : null,
			'boxes'      => 'fade' === $s['transition'] && 'yes' === ( $s['fade_boxes'] ?? '' ) ? [
				'rows'  => max( 1, min( 12, (int) ( $s['boxes_rows'] ?? 5 ) ) ),
				'cols'  => max( 1, min( 12, (int) ( $s['boxes_cols'] ?? 5 ) ) ),
				'scale' => (float) ( $s['boxes_scale'] ?? 1.1 ),
				'time'  => max( 100, (int) ( $s['boxes_time'] ?? 600 ) ),
			] : null,
			'drift'      => (float) ( $s['mouse_drift'] ?? 0 ),
			// Several slides per view, but layers follow the active slide only.
			'activeOnly' => 'fade' !== $s['transition'] && '' !== (string) ( $s['inactive_style'] ?? '' ),
			'effect'     => in_array( $s['effect'], [ 'frame', 'scale' ], true ) ? [
				'type'     => $s['effect'],
				'duration' => max( 100, (int) $s['effect_duration'] ),
				'size'     => (float) ( $s['effect_size']['size'] ?? 8.5 ),
				'scale'    => (float) ( $s['effect_scale']['size'] ?? 0.86 ),
			] : null,
			'parallax'   => 'fade' !== $s['transition'] && 'yes' === $s['bg_parallax'] && 'inner' !== ( $s['bg_parallax_mode'] ?? '' ) ? max( 20, (int) $s['bg_parallax_distance'] ) : 0,
			'inner'      => 'fade' !== $s['transition'] && 'yes' === $s['bg_parallax'] && 'inner' === ( $s['bg_parallax_mode'] ?? '' ) ? max( 0, min( 100, (float) $s['bg_parallax_strength'] ) ) / 100 : 0,
			'scrollPlx'  => 'yes' === $s['bg_parallax'] && 'scroll' === ( $s['bg_parallax_mode'] ?? '' ) ? max( 0, min( 100, (float) $s['bg_parallax_strength'] ) ) / 100 : 0,
			'coverflow'  => 'coverflow' === ( $s['carousel_3d'] ?? '' ) && 'fade' !== $s['transition'] && 'ttb' !== $s['direction'] ? [
				'rotate'  => (float) $s['coverflow_rotate'],
				'depth'   => (float) $s['coverflow_depth'],
				'whole'   => 'slide' === ( $s['coverflow_target'] ?? 'bg' ),
				'shadows' => 'yes' === ( $s['coverflow_shadows'] ?? '' ),
			] : null,
			'panorama'   => $this->is_panorama() ? [
				'rotate' => [
					'desktop' => (float) ( $s['panorama_rotate'] ?: 25 ),
					'tablet'  => (float) ( $s['panorama_rotate_tablet'] ?: ( $s['panorama_rotate'] ?: 30 ) ),
					'mobile'  => (float) ( $s['panorama_rotate_mobile'] ?: ( $s['panorama_rotate_tablet'] ?: ( $s['panorama_rotate'] ?: 40 ) ) ),
				],
				'depth'       => (float) $s['panorama_depth'],
				'perspective' => (float) ( $s['panorama_perspective'] ?: 1200 ),
				'bp'     => \SHELFGRID_BC\CSS_Generator::breakpoints( $this ),
			] : null,
			'auto'       => '' === (string) $s['auto_anim'] ? null : [
				'anim'     => (string) $s['auto_anim'],
				'start'    => max( 0, (int) $s['auto_start'] ),
				'step'     => max( 0, (int) $s['auto_step'] ),
				'duration' => max( 0, (int) $s['auto_duration'] ),
			],
		];
	}

	protected function add_render_attributes() {
		parent::add_render_attributes();
		$s = $this->settings;
		$this->add_render_attribute( '_wrapper', 'class', 'shelfgrid-ps--' . ( $s['transition'] ?: 'fade' ) );
		if ( 'ttb' === $s['direction'] && 'fade' !== $s['transition'] ) {
			$this->add_render_attribute( '_wrapper', 'class', 'shelfgrid-ps--vertical' );
		}
		if ( 'yes' === $s['autoplay'] && 'yes' === $s['progress'] ) {
			$this->add_render_attribute( '_wrapper', 'class', 'shelfgrid-ps--progress-' . ( 'top' === $s['progress_position'] ? 'top' : 'bottom' ) );
		}
		if ( '' !== (string) $s['auto_anim'] ) {
			$this->add_render_attribute( '_wrapper', 'class', 'shelfgrid-ps--auto-layers' );
		}
		if ( $this->is_panorama() ) {
			$this->add_render_attribute( '_wrapper', 'class', 'shelfgrid-ps--panorama' );
		}
		if ( 'coverflow' === ( $s['carousel_3d'] ?? '' ) && 'fade' !== $s['transition'] && 'ttb' !== $s['direction'] ) {
			$this->add_render_attribute( '_wrapper', 'class', 'shelfgrid-ps--coverflow' );
		}
		foreach ( [ '', '_tablet', '_mobile' ] as $shelfgridps_dev ) {
			if ( 'fade' !== $s['transition'] && (float) ( $s[ 'active_scale' . $shelfgridps_dev ] ?? 0 ) > 1 ) {
				$this->add_render_attribute( '_wrapper', 'class', 'shelfgrid-ps--active-scale' );
				break;
			}
		}
		if ( in_array( $s['effect'], [ 'frame', 'scale' ], true ) ) {
			$this->add_render_attribute( '_wrapper', 'class', 'shelfgrid-ps--effect-' . $s['effect'] );
		}
		if ( 'fade' !== $s['transition'] && 'yes' === $s['bg_parallax'] && 'scroll' !== ( $s['bg_parallax_mode'] ?? '' ) ) {
			$this->add_render_attribute( '_wrapper', 'class', 'shelfgrid-ps--bg-parallax' );
			// Inner pulls the background back by at most the slide's own travel, so the
			// visible part always stays covered: no bleed (no extra zoom on the photo).
			$this->add_render_attribute( '_wrapper', 'style', '--shelfgrid-ps-plx: ' . ( 'inner' === ( $s['bg_parallax_mode'] ?? '' ) ? 0 : max( 20, (int) $s['bg_parallax_distance'] ) ) . 'px' );
		}
	}

	/**
	 * Arrow <svg>: picked icon or the default chevron.
	 *
	 * @param string $side prev|next.
	 * @return string
	 */
	public function get_arrow_icon( $side ) {
		$icon = $this->settings[ 'arrow_' . $side ] ?? [];
		$html = is_array( $icon ) ? $this->get_icon_html( $icon ) : '';
		if ( '' !== $html ) {
			return $html;
		}
		$d = 'prev' === $side ? 'M15 5l-7 7 7 7' : 'M9 5l7 7-7 7';
		return '<svg class="shelfgrid-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . $d . '"/></svg>';
	}

	public function register_assets() {}
}
