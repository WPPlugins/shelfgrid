<?php
/**
 * Carousel block (Elementor's nested Carousel): every slide is a
 * shelfgrid/nested-item that holds any blocks, managed with the nested repeater
 * (shelfgrid' nested-elements module). Splide does the sliding, with
 * the basic Splide options as controls (type, slides per view per device, per
 * move, gap, peek padding, focus, autoplay, speed, arrows, pagination …).
 *
 * view.php wraps each slide in Splide's markup; assets/js/frontend.js mounts it
 * from data-splide. In the editor the slides are shown one at a time, with the
 * same arrows / dots as the frontend (blocks/nested-carousel/editor.js).
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID_BC\Modules\Nested_Elements\Nested_Block_Base;
use SHELFGRID\Block_Identity;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Needs ShelfGrid Block Controls' nested-elements module. Without it this file defines nothing and registers nothing.
if ( ! class_exists( '\SHELFGRID_BC\Modules\Nested_Elements\Nested_Block_Base' ) ) {
	return;
}

require_once SHELFGRID_PATH . 'includes/trait-block-identity.php';

class Nested_Carousel_Block extends Nested_Block_Base {

	use Block_Identity {
		get_style_handles as identity_style_handles;
	}

	const STYLE         = 'shelfgrid-nested-carousel';
	const EDITOR_STYLE  = 'shelfgrid-nested-carousel-editor';
	const EDITOR_SCRIPT = 'shelfgrid-nested-carousel-editor';

	public function register_assets() {
		// Full Splide theme (arrows + pagination), then the block's own rules.
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/nested-carousel/nested-carousel.css', [ 'shelfgrid-gb-splide', 'shelfgrid-general' ], SHELFGRID_VERSION );
		wp_register_style( self::EDITOR_STYLE, SHELFGRID_URL . 'blocks/nested-carousel/editor.css', [], SHELFGRID_VERSION );
		// The editor arrows / dots hook into the nested canvas, so they must load before the core editor script.
		wp_register_script( self::EDITOR_SCRIPT, SHELFGRID_URL . 'blocks/nested-carousel/editor.js', [ 'wp-hooks', 'wp-element', 'wp-data', 'wp-i18n' ], SHELFGRID_VERSION, true );
		$core = wp_scripts()->query( 'shelfgrid-bc-editor', 'registered' );
		if ( $core && ! in_array( self::EDITOR_SCRIPT, $core->deps, true ) ) {
			$core->deps[] = self::EDITOR_SCRIPT;
		}
	}

	public function get_style_handles() {
		return array_merge( $this->identity_style_handles(), [ self::STYLE ] );
	}

	public function get_editor_style_handles() {
		return [ self::EDITOR_STYLE ];
	}

	public function get_name() {
		return 'nested-carousel';
	}

	public function get_title() {
		return 'Carousel (ShelfGrid)';
	}

	public function get_icon() {
		return 'slides';
	}

	public function get_description() {
		return 'Slides that hold any blocks, in a Splide carousel.';
	}

	public function get_keywords() {
		return [ 'carousel', 'slider', 'slides', 'splide', 'nested', 'testimonial', 'shelfgrid' ];
	}

	public function get_default_items() {
		return [ [ 'title' => 'Slide #1' ], [ 'title' => 'Slide #2' ], [ 'title' => 'Slide #3' ] ];
	}

	/* ---------------------------------------------------------------------
	 * Splide options.
	 * ------------------------------------------------------------------ */

	/**
	 * Options printed in data-splide. Tablet / mobile values become Splide
	 * breakpoints (max-width, cascading like the controls' own breakpoints).
	 *
	 * @param array $settings Prepared settings.
	 * @return array
	 */
	public function get_splide_options( array $settings ) {
		$type = in_array( $settings['type'], [ 'slide', 'loop', 'fade' ], true ) ? $settings['type'] : 'slide';
		$yes  = function ( $key ) use ( $settings ) {
			return 'yes' === ( $settings[ $key ] ?? '' );
		};

		$options = [
			'type'         => $type,
			'perPage'      => self::int( $settings['per_page'] ?? 3, 3, 1 ),
			'perMove'      => self::int( $settings['per_move'] ?? 1, 1, 1 ),
			'gap'          => self::px( $settings['gap'] ?? null, 20, null ),
			'speed'        => self::int( $settings['speed'] ?? 400, 400, 0 ),
			'arrows'       => $yes( 'arrows' ),
			'pagination'   => $yes( 'pagination' ),
			'drag'         => $yes( 'drag' ),
			'rewind'       => 'slide' === $type && $yes( 'rewind' ),
			'autoplay'     => $yes( 'autoplay' ),
			'interval'     => self::int( $settings['interval'] ?? 5000, 5000, 500 ),
			'pauseOnHover' => $yes( 'pause_on_hover' ),
			'pauseOnFocus' => $yes( 'pause_on_hover' ),
			'focus'        => $yes( 'focus_center' ) ? 'center' : 0,
			'trimSpace'    => ! $yes( 'focus_center' ),
			'i18n'         => [
				'prev'   => __( 'Previous slide', 'shelfgrid' ),
				'next'   => __( 'Next slide', 'shelfgrid' ),
				'slideX' => /* translators: %s: slide number */ __( 'Go to slide %s', 'shelfgrid' ),
			],
		];
		// Continuous Scroll: Splide's Auto Scroll extension moves the loop at a steady speed (frontend.js mounts it).
		if ( 'loop' === $type && $yes( 'auto_scroll' ) ) {
			$speed                 = is_numeric( $settings['auto_scroll_speed'] ?? null ) ? (float) $settings['auto_scroll_speed'] : 0.5;
			$options['autoplay']   = false;
			$speed                 = max( 0.05, min( 10, $speed ) );
			// Reverse: a negative speed makes Splide's Auto Scroll run backwards (right to left becomes
			// left to right; bottom to top becomes top to bottom).
			$options['autoScroll'] = [ 'speed' => $yes( 'auto_scroll_reverse' ) ? -$speed : $speed, 'pauseOnHover' => true, 'pauseOnFocus' => true ];
		}
		$vertical = 'ttb' === ( $settings['direction'] ?? '' ) && 'fade' !== $type;
		$sides    = $vertical ? [ 'top', 'bottom' ] : [ 'left', 'right' ];
		if ( $vertical ) {
			$options['direction'] = 'ttb';
			$options['height']    = self::px( $settings['height'] ?? null, 480 );
		}
		$peek = self::px( $settings['peek'] ?? null, null );
		if ( null !== $peek ) {
			$options['padding'] = [ $sides[0] => $peek, $sides[1] => $peek ];
		}
		if ( 'fade' === $type ) {
			$options['perPage'] = 1; // Splide fades one slide at a time.
			$options['perMove'] = 1;
		}

		foreach ( \SHELFGRID_BC\CSS_Generator::BREAKPOINTS as $device => $max ) {
			$bp = [];
			if ( is_numeric( $settings[ "per_page_{$device}" ] ?? null ) && 'fade' !== $type ) {
				$bp['perPage'] = self::int( $settings[ "per_page_{$device}" ], 1, 1 );
			}
			$gap = self::px( $settings[ "gap_{$device}" ] ?? null, null, null );
			if ( null !== $gap ) {
				$bp['gap'] = $gap;
			}
			$peek = self::px( $settings[ "peek_{$device}" ] ?? null, null );
			if ( null !== $peek ) {
				$bp['padding'] = [ $sides[0] => $peek, $sides[1] => $peek ];
			}
			$height = $vertical ? self::px( $settings[ "height_{$device}" ] ?? null, null ) : null;
			if ( null !== $height ) {
				$bp['height'] = $height;
			}
			if ( $bp ) {
				$options['breakpoints'][ $max ] = $bp;
			}
		}

		return $options;
	}

	private static function int( $value, $fallback, $min ) {
		return is_numeric( $value ) ? max( $min, (int) $value ) : $fallback;
	}

	/**
	 * "20px" from a SLIDER value, or $fallback (null / number) when empty.
	 *
	 * @param mixed      $value    Slider value.
	 * @param float|null $fallback Fallback px.
	 * @param float|null $min      Lower bound (null: none; a negative gap overlaps the slides, as
	 *                             Swiper's negative spaceBetween does for Elementor carousels).
	 * @return string|null
	 */
	private static function px( $value, $fallback, $min = 0 ) {
		$size = is_array( $value ) ? ( $value['size'] ?? '' ) : $value;
		if ( is_numeric( $size ) ) {
			return ( null === $min ? (float) $size : max( $min, (float) $size ) ) . 'px';
		}
		return null === $fallback ? null : $fallback . 'px';
	}

	/* ---------------------------------------------------------------------
	 * Controls.
	 * ------------------------------------------------------------------ */

	protected function register_controls() {
		$this->start_controls_section( 'section_slides', [ 'label' => 'Slides' ] );
		$this->add_control( 'slides', [
			'label'         => 'Slides',
			'type'          => Controls::NESTED_REPEATER,
			'item_label'    => 'Slide',
			'default_title' => 'Slide #%d',
			'add_label'     => 'Add Slide',
			'description'   => 'Each slide is a container: add any blocks to it in the canvas.',
		] );
		$this->end_controls_section();

		$this->register_carousel_controls();
		$this->register_style_controls();
	}

	protected function register_carousel_controls() {
		$this->start_controls_section( 'section_carousel', [ 'label' => 'Carousel' ] );

		$this->add_control( 'type', [
			'label'   => 'Type',
			'type'    => Controls::SELECT,
			'default' => 'slide',
			'options' => [ 'slide' => 'Slide', 'loop' => 'Loop (infinite)', 'fade' => 'Fade (one at a time)' ],
		] );
		$this->add_control( 'direction', [
			'label'       => 'Direction',
			'type'        => Controls::SELECT,
			'default'     => '',
			'options'     => [ '' => 'Horizontal', 'ttb' => 'Vertical (top to bottom)' ],
			'description' => 'Vertical slides move up and down inside a fixed Height.',
			'condition'   => [ 'type!' => 'fade' ],
		] );
		$this->add_responsive_control( 'height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 100, 'max' => 1200 ] ],
			'default'     => [ 'size' => 480, 'unit' => 'px' ],
			'description' => 'Height of the vertical slider (the visible slides share it).',
			'condition'   => [ 'direction' => 'ttb', 'type!' => 'fade' ],
		] );
		$this->add_responsive_control( 'per_page', [
			'label'          => 'Slides Per View',
			'type'           => Controls::NUMBER,
			'default'        => 3,
			'tablet_default' => 2,
			'mobile_default' => 1,
			'min'            => 1,
			'max'            => 10,
			'condition'      => [ 'type!' => 'fade' ],
			// Also the slide width of the row shown before Splide mounts (no layout shift on mount);
			// Gap of the same device (or desktop) is read from the Gap control.
			'selectors'      => [ '{{WRAPPER}} .splide:not(.is-initialized) .splide__slide' => 'flex: 0 0 calc((100% - ({{VALUE}} - 1) * {{gap.SIZE}}{{gap.UNIT}}) / {{VALUE}});' ],
		] );
		$this->add_control( 'per_move', [
			'label'     => 'Slides To Move',
			'type'      => Controls::NUMBER,
			'default'   => 1,
			'min'       => 1,
			'max'       => 10,
			'condition' => [ 'type!' => 'fade' ],
		] );
		$this->add_responsive_control( 'gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			// Negative overlaps the slides (Elementor carousels with negative spacing, whose slide
			// containers carry their own side margins).
			'range'      => [ 'px' => [ 'min' => -50, 'max' => 100 ] ],
			'default'    => [ 'size' => 20, 'unit' => 'px' ],
			// Splide spaces the mounted slides itself (data-splide); this is the row before it mounts.
			'selectors'  => [ '{{WRAPPER}} .splide:not(.is-initialized) .splide__list' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'peek', [
			'label'       => 'Peek (side padding)',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 300 ] ],
			'description' => 'Shows part of the previous and next slides.',
		] );
		$this->add_control( 'focus_center', [
			'label'     => 'Center Active Slide',
			'type'      => Controls::SWITCHER,
			'condition' => [ 'type!' => 'fade' ],
		] );
		$this->add_control( 'speed', [
			'label'     => 'Transition Speed (ms)',
			'type'      => Controls::NUMBER,
			'default'   => 400,
			'min'       => 0,
			'step'      => 50,
			'separator' => 'before',
		] );
		$this->add_control( 'autoplay', [
			'label' => 'Autoplay',
			'type'  => Controls::SWITCHER,
		] );
		$this->add_control( 'interval', [
			'label'     => 'Autoplay Interval (ms)',
			'type'      => Controls::NUMBER,
			'default'   => 5000,
			'min'       => 500,
			'step'      => 100,
			'condition' => [ 'autoplay' => 'yes' ],
		] );
		$this->add_control( 'pause_on_hover', [
			'label'     => 'Pause On Hover',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'autoplay' => 'yes' ],
		] );
		$this->add_control( 'auto_scroll', [
			'label'       => 'Continuous Scroll',
			'type'        => Controls::SWITCHER,
			'separator'   => 'before',
			'description' => 'The slides glide past without stopping, like a marquee (pauses on hover). Replaces Autoplay.',
			'condition'   => [ 'type' => 'loop' ],
		] );
		$this->add_control( 'auto_scroll_speed', [
			'label'       => 'Scroll Speed',
			'type'        => Controls::NUMBER,
			'default'     => 0.5,
			'min'         => 0.1,
			'max'         => 5,
			'step'        => 0.1,
			'description' => 'Pixels per frame (1 ≈ 60px a second).',
			'condition'   => [ 'type' => 'loop', 'auto_scroll' => 'yes' ],
		] );
		$this->add_control( 'auto_scroll_reverse', [
			'label'       => 'Reverse',
			'type'        => Controls::SWITCHER,
			'description' => 'Scroll the other way: left to right, or top to bottom when Vertical.',
			'condition'   => [ 'type' => 'loop', 'auto_scroll' => 'yes' ],
		] );
		$this->add_control( 'rewind', [
			'label'       => 'Rewind',
			'type'        => Controls::SWITCHER,
			'description' => 'Go back to the first slide after the last one.',
			'condition'   => [ 'type' => 'slide' ],
		] );
		$this->add_control( 'drag', [
			'label'   => 'Drag / Swipe',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'arrows', [
			'label'     => 'Arrows',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );
		$this->add_control( 'pagination', [
			'label'   => 'Pagination',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'pagination_style', [
			'label'       => 'Pagination Style',
			'type'        => Controls::SELECT,
			'default'     => 'dots',
			'options'     => [ 'dots' => 'Dots', 'bars' => 'Bars' ],
			'description' => 'Bars: the active bar fills up over the autoplay interval (filled at once without autoplay).',
			'condition'   => [ 'pagination' => 'yes' ],
		] );

		$this->end_controls_section();
	}

	protected function register_style_controls() {
		// Every slide's box (each slide can still override it from its own Style tab).
		$slide = '{{WRAPPER}} .shelfgrid-nested-carousel__slide > .shelfgrid-nested-item';

		$this->start_controls_section( 'section_slide_style', [ 'label' => 'Slides', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::BACKGROUND, [
			'name'     => 'slide_background',
			'selector' => $slide,
		] );
		$this->add_responsive_control( 'slide_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%' ],
			'selectors'  => [ $slide => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BORDER, [
			'name'     => 'slide_border',
			'selector' => $slide,
		] );
		$this->add_responsive_control( 'slide_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'selectors'  => [ $slide => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'     => 'slide_shadow',
			'selector' => $slide,
		] );
		$this->end_controls_section();

		/* Arrows. */
		$this->start_controls_section( 'section_arrows_style', [ 'label' => 'Arrows', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'arrows' => 'yes' ] ] );
		$this->add_responsive_control( 'arrow_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 90 ] ],
			'selectors'  => [ '{{WRAPPER}} .splide__arrow' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'arrow_offset', [
			'label'       => 'Horizontal Offset',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => -100, 'max' => 100 ] ],
			'description' => 'Distance from the edges; negative moves the arrows outside.',
			'selectors'   => [
				'{{WRAPPER}} .splide__arrow--prev' => 'left: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .splide__arrow--next' => 'right: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->start_controls_tabs( 'tabs_arrows' );
		$this->start_controls_tab( 'tab_arrows_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'arrow_color', [
			'label'     => 'Icon Color',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .splide__arrow svg' => 'fill: {{VALUE}};' ],
		] );
		$this->add_control( 'arrow_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .splide__arrow' => 'background: {{VALUE}}; opacity: 1;' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_arrows_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'arrow_hover_color', [
			'label'     => 'Icon Color',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .splide__arrow:hover:not(:disabled) svg' => 'fill: {{VALUE}};' ],
		] );
		$this->add_control( 'arrow_hover_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .splide__arrow:hover:not(:disabled)' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Pagination. Its markup exists only with Pagination on, so the default-carrying controls share that condition. */
		$on    = [ 'pagination' => 'yes' ];
		$pag   = '{{WRAPPER}} .splide__pagination';
		$page  = '{{WRAPPER}} .splide__pagination__page';
		$bar   = '{{WRAPPER}} .splide__pagination.shelfgrid-pagination--bars .splide__pagination__page';
		$ring  = '{{WRAPPER}} .splide__pagination.shelfgrid-dot-timer .splide__pagination__page.is-active::after';
		$timer = [ 'pagination' => 'yes', 'autoplay' => 'yes', 'dots_timer' => 'yes', 'pagination_style!' => 'bars' ];
		// The ring: a conic gradient of the dot's colour (Active Color / Ring Color), cut to a band by a radial
		// mask, outside the dot by Ring Distance. --shelfgrid-dot-progress (0–360deg) is set by frontend.js.
		$ring_css = 'inset: calc(-1 * (%1$s + %2$s)); background: conic-gradient(currentColor var(--shelfgrid-dot-progress, 0deg), transparent 0); '
			. '-webkit-mask: radial-gradient(farthest-side, transparent calc(100%% - %2$s - 0.5px), #000 calc(100%% - %2$s + 0.5px)); '
			. 'mask: radial-gradient(farthest-side, transparent calc(100%% - %2$s - 0.5px), #000 calc(100%% - %2$s + 0.5px));';

		$this->start_controls_section( 'section_dots_style', [ 'label' => 'Pagination', 'tab' => Controls::TAB_STYLE, 'condition' => $on ] );
		$this->add_responsive_control( 'dots_spacing', [
			'label'      => 'Spacing Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => [ 'size' => 20, 'unit' => 'px' ],
			'condition'  => $on,
			'selectors'  => [ $pag => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'dots_align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center'     => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'flex-end'   => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors' => [ $pag => 'justify-content: {{VALUE}};' ],
		] );
		$this->add_control( 'dots_margin', [
			'label'       => 'Dot Margin',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'     => [ 'size' => 3, 'unit' => 'px' ],
			'description' => 'Space around every dot / bar. A Gap (below) replaces it.',
			'condition'   => $on,
			'selectors'   => [ $page => 'margin: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'dots_gap', [
			'label'       => 'Gap',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'em' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ], 'em' => [ 'min' => 0, 'max' => 3, 'step' => 0.1 ] ],
			'description' => 'Space between the dots / bars.',
			'selectors'   => [
				$pag => 'gap: {{SIZE}}{{UNIT}};',
				// The Dot Margin would add to the gap: the gap is the whole spacing.
				'{{WRAPPER}} .splide__pagination .splide__pagination__page' => 'margin: 0;',
			],
		] );
		$this->add_control( 'dots_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 4, 'max' => 24 ] ],
			'selectors'  => [ $page => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'pagination_style!' => 'bars' ],
		] );

		/* Bars. */
		$bars = [ 'pagination' => 'yes', 'pagination_style' => 'bars' ];
		$this->add_control( 'bars_stretch', [
			'label'       => 'Full Width',
			'type'        => Controls::SWITCHER,
			'description' => 'The bars share the carousel width instead of a fixed bar width.',
			'condition'   => [ 'pagination_style' => 'bars' ],
		] );
		$this->add_responsive_control( 'bars_width', [
			'label'      => 'Bar Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 200 ] ],
			'default'    => [ 'size' => 32, 'unit' => 'px' ],
			'selectors'  => [ $bar => 'width: {{SIZE}}{{UNIT}};' ],
			'condition'  => $bars + [ 'bars_stretch!' => 'yes' ],
		] );
		$this->add_responsive_control( 'bars_height', [
			'label'      => 'Bar Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 16 ] ],
			'default'    => [ 'size' => 4, 'unit' => 'px' ],
			'selectors'  => [ $bar => 'height: {{SIZE}}{{UNIT}};' ],
			'condition'  => $bars,
		] );
		$this->add_control( 'bars_radius', [
			'label'      => 'Bar Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 10 ] ],
			'default'    => [ 'size' => 2, 'unit' => 'px' ],
			'selectors'  => [ $bar => 'border-radius: {{SIZE}}{{UNIT}};' ],
			'condition'  => $bars,
		] );
		// Registered before Color, which (when set) also colours the bars and wins by order.
		$this->add_control( 'bars_color', [
			'label'       => 'Bar Track Color',
			'type'        => Controls::COLOR,
			'default'     => 'rgba(0, 0, 0, .15)',
			'description' => 'Used while Color (below) is empty.',
			'selectors'   => [ $bar => 'background: {{VALUE}};' ],
			'condition'   => $bars,
		] );

		$this->add_control( 'dots_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'selectors' => [
				$page => 'background: {{VALUE}}; opacity: 1;',
				$bar  => 'background: {{VALUE}};',
			],
		] );
		$this->add_control( 'dots_active_color', [
			'label'       => 'Active Color',
			'type'        => Controls::COLOR,
			'description' => 'Also the timer ring (unless Ring Color is set) and the active bar\'s fill.',
			'selectors'   => [
				// The ring and the bar fill are drawn in the active dot's own colour (currentColor).
				$page . '.is-active' => 'background: {{VALUE}}; color: {{VALUE}};',
			],
		] );

		/* Timer: a ring around the active dot, or the active bar's fill, grows over the autoplay interval. */
		$this->add_control( 'dots_timer', [
			'label'       => 'Autoplay Timer',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'A ring around the active dot (or the active bar\'s fill) grows until the next slide. Pauses with the autoplay.',
			'separator'   => 'before',
			'condition'   => [ 'autoplay' => 'yes' ],
		] );
		$this->add_control( 'dots_timer_color', [
			'label'     => 'Ring Color',
			'type'      => Controls::COLOR,
			'selectors' => [ $ring => 'color: {{VALUE}};' ],
			'condition' => $timer,
		] );
		$this->add_control( 'dots_timer_width', [
			'label'      => 'Ring Thickness',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 6 ] ],
			'default'    => [ 'size' => 2, 'unit' => 'px' ],
			'selectors'  => [ $ring => sprintf( $ring_css, '{{dots_timer_offset.SIZE}}{{dots_timer_offset.UNIT}}', '{{SIZE}}{{UNIT}}' ) ],
			'condition'  => $timer,
		] );
		$this->add_control( 'dots_timer_offset', [
			'label'       => 'Ring Distance',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 10 ] ],
			'default'     => [ 'size' => 3, 'unit' => 'px' ],
			'description' => 'Space between the dot and the ring.',
			'selectors'   => [ $ring => sprintf( $ring_css, '{{SIZE}}{{UNIT}}', '{{dots_timer_width.SIZE}}{{dots_timer_width.UNIT}}' ) ],
			'condition'   => $timer,
		] );
		$this->end_controls_section();
	}
}

// Register this block with ShelfGrid Block Controls, as The Pack registers its widgets at the end of each file.
add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Nested_Carousel_Block() );
	}
);
