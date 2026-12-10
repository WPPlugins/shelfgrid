<?php
/**
 * Layers: every block inside a slide may carry a `shelfgridLayer` attribute
 * { anim, delay, duration, easing, distance, split, stagger }. It is printed as
 * data-shelfgrid-* attributes on the block's outer element and played by
 * assets/layers.js (Web Animations API) when the slide becomes active.
 *
 * @package SHELFGRID_Prime_Slider
 */

namespace SHELFGRID_PS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Layers {

	const ATTR = 'shelfgridLayer';

	public static function init() {
		// Every block type gets the attribute, so ServerSideRender / REST validation accept it.
		add_filter( 'register_block_type_args', [ __CLASS__, 'add_attribute' ], 20, 2 );
		add_filter( 'render_block', [ __CLASS__, 'render_block' ], 20, 2 );
		// Framework blocks get the controls as their own accordion sections.
		add_filter( 'shelfgrid_bc/attribute_type', [ __CLASS__, 'attribute_type' ], 10, 2 );
		add_action( 'shelfgrid_bc/block/controls_registered', [ __CLASS__, 'add_sections' ] );
	}

	/**
	 * Advanced › Position, the same section the other ShelfGrid blocks have:
	 * Position (relative / absolute), Top / Right / Bottom / Left and Absolute
	 * Center. Absolute places the layer anywhere on the slide (slides are
	 * positioned) and takes it out of the layer flow.
	 *
	 * Absolute Center uses the `translate` property, not `transform`, so it
	 * survives the layer's entrance animation (which drives `transform`).
	 *
	 * @param \SHELFGRID_BC\Block_Base $block Layer block.
	 */
	private static function add_position_section( $block ) {
		$block->start_controls_section( '_section_position', [ 'label' => 'Position', 'tab' => \SHELFGRID_BC\Controls::TAB_ADVANCED ] );
		$block->add_responsive_control( '_position', [
			'label'                => 'Position',
			'type'                 => \SHELFGRID_BC\Controls::SELECT,
			'default'              => '',
			'options'              => [
				''         => 'Default (in the layer flow)',
				'relative' => 'Relative',
				'absolute' => 'Absolute (anywhere on the slide)',
			],
			'description'          => 'Absolute places the layer against the slide. Pair it with the offsets below.',
			'prefix_class'         => 'shelfgrid-ps-pos-',
			// The layer's own Width (Advanced → Layout) comes after the dictionary's max-content,
			// so a width set there still wins; with no width the declaration is dropped. calc() keeps
			// it from being an exact repeat of the Width control's own declaration, which is dropped.
			'selectors'            => [ '{{WRAPPER}}' => 'position: {{VALUE}}; width: calc({{_width.SIZE}}{{_width.UNIT}});' ],
			// An absolute layer sizes to its content instead of the slide's content width.
			// No max-width here, so the block's own Max Width (e.g. Slider Text) still applies.
			// The inline margins are 0 unless the slide has a Boxed Content Width (010-slide.css),
			// which makes offsets count from the slide's content edge instead of its outer edge.
			'selectors_dictionary' => [ 'absolute' => 'absolute; width: max-content; margin: 0; margin-inline: var(--shelfgrid-ps-abs-ms, 0px) var(--shelfgrid-ps-abs-me, 0px)' ],
		] );
		$range = [
			'px' => [ 'min' => -1000, 'max' => 1000 ],
			'%'  => [ 'min' => -100, 'max' => 100 ],
		];
		foreach ( [ 'top' => 'Top', 'right' => 'Right', 'bottom' => 'Bottom', 'left' => 'Left' ] as $side => $label ) {
			$block->add_responsive_control( '_pos_' . $side, [
				'label'      => $label,
				'type'       => \SHELFGRID_BC\Controls::SLIDER,
				'size_units' => [ 'px', '%', 'vw', 'vh' ],
				'range'      => $range,
				'selectors'  => [ '{{WRAPPER}}' => $side . ': {{SIZE}}{{UNIT}};' ],
			] );
		}
		$block->add_control( '_pos_center', [
			'label'       => 'Absolute Center',
			'type'        => \SHELFGRID_BC\Controls::SELECT,
			'default'     => '',
			'options'     => [ '' => 'Off', 'both' => 'Both axes', 'x' => 'Horizontally', 'y' => 'Vertically' ],
			'description' => 'Moves the layer back by half its size: with Left 50% (and/or Top 50%) it sits in the centre.',
			'selectors'   => [ '{{WRAPPER}}' => 'translate: {{VALUE}};' ],
			'selectors_dictionary' => [
				'both' => 'calc(-50% + var(--shelfgrid-ps-sx, 0px)) calc(-50% + var(--shelfgrid-ps-sy, 0px))',
				'x'    => 'calc(-50% + var(--shelfgrid-ps-sx, 0px)) var(--shelfgrid-ps-sy, 0px)',
				'y'    => 'var(--shelfgrid-ps-sx, 0px) calc(-50% + var(--shelfgrid-ps-sy, 0px))',
			],
		] );
		$block->add_control( '_ps_shift', [
			'label'       => 'Parallax Shift (px)',
			'type'        => \SHELFGRID_BC\Controls::NUMBER,
			'step'        => 50,
			'description' => 'Moves the layer at its own speed while the slide travels (needs the slider\'s Inner parallax). Negative = faster than the slide (e.g. -2000), positive = slower.',
			'selectors'   => [ '{{WRAPPER}}' => '--shelfgrid-ps-shift: {{VALUE}};' ],
		] );
		$block->add_control( '_ps_magnet', [
			'label'       => 'Pointer Drift (px)',
			'type'        => \SHELFGRID_BC\Controls::NUMBER,
			'min'         => -200,
			'max'         => 200,
			'step'        => 1,
			'description' => 'Moves the layer with the pointer over the slider, up to half this distance each way and easing after it (mouse parallax). Negative moves it against the pointer. Empty / 0 = off.',
		] );
		$block->add_control( '_ps_fixed', [
			'label'        => 'Fixed Over Slider',
			'type'         => \SHELFGRID_BC\Controls::SWITCHER,
			'separator'    => 'before',
			'description'  => 'Shows on every slide and stays put while slides change (arrows, pagination, social bar). Put the block in the first slide only, with Position set to Absolute.',
			'prefix_class' => 'shelfgrid-ps-fixed-',
		] );
		$block->add_control( '_pos_z', [
			'label'     => 'Stack Order',
			'type'      => \SHELFGRID_BC\Controls::NUMBER,
			'min'       => 0,
			'selectors' => [ '{{WRAPPER}}' => 'z-index: {{VALUE}};' ],
		] );
		$block->end_controls_section();
	}

	/**
	 * @param string|string[] $type         Attribute type.
	 * @param string          $control_type Control type.
	 * @return string|string[]
	 */
	public static function attribute_type( $type, $control_type ) {
		if ( 'shelfgrid_layer' === $control_type ) {
			return 'object';
		}
		return $type;
	}

	/**
	 * Content tab, after the block's own sections:
	 *   layers  → "Layer Animation" (the shelfgridLayer attribute, drawn by assets/editor.js),
	 *             slider layer blocks (shelfgrid/ps-*) only
	 *   slides  → "Layer Sequence" (times every layer of the slide)
	 *
	 * @param \SHELFGRID_BC\Block_Base $block Block whose controls were just registered.
	 */
	public static function add_sections( $block ) {
		$name = $block->get_block_name();
		if ( in_array( $name, [ 'shelfgrid/prime-slider', 'shelfgrid/prime-slider-embed', 'shelfgrid/ps-hero', 'shelfgrid/ps-arch', 'shelfgrid/ps-thumbsync', 'shelfgrid/ps-split', 'shelfgrid/ps-popout' ], true ) ) {
			return;
		}
		if ( in_array( $name, [ 'shelfgrid/prime-slide', 'shelfgrid/ps-hero-item', 'shelfgrid/ps-arch-item', 'shelfgrid/ps-thumbsync-item', 'shelfgrid/ps-split-item', 'shelfgrid/ps-popout-item' ], true ) ) {
			$block->start_controls_section( 'section_layer_sequence', [ 'label' => 'Layer Sequence' ] );
			$block->add_control( '_ps_sequence', [
				'type'    => 'shelfgrid_sequence',
				'label'   => 'Layers',
				'default' => '',
			] );
			$block->end_controls_section();
			return;
		}
		$controls = $block->get_controls();
		// Only the slider's own layer blocks (shelfgrid/ps-*) carry the section. Any other block
		// (product cards, container, heading …) gets the Layer Animation panel from assets/editor.js,
		// and only while it sits inside a slide; the attribute itself is on every block type.
		if ( 0 !== strpos( $name, 'shelfgrid/ps-' ) ) {
			return;
		}
		if ( ! isset( $controls['_position'] ) ) {
			self::add_position_section( $block );
		}
		if ( isset( $controls[ self::ATTR ] ) ) {
			return;
		}
		$block->start_controls_section( 'section_layer_animation', [ 'label' => 'Layer Animation' ] );
		$block->add_control( self::ATTR, [
			'type'    => 'shelfgrid_layer',
			'label'   => 'Entrance',
			'default' => [],
		] );
		$block->end_controls_section();
	}

	/** @return array value => label */
	public static function animation_options() {
		return [
			''             => 'None',
			'fade'         => 'Fade',
			'fade-up'      => 'Fade Up',
			'fade-down'    => 'Fade Down',
			'fade-left'    => 'Fade Left',
			'fade-right'   => 'Fade Right',
			'rise'         => 'Rise (slides up into place, no fade)',
			'zoom-in'      => 'Zoom In',
			'zoom-out'     => 'Zoom Out',
			'zoom-in-up'   => 'Zoom In Up',
			'flip-x'       => 'Flip X',
			'flip-y'       => 'Flip Y',
			'rotate-in'    => 'Rotate In',
			'skew-in'      => 'Skew In',
			'blur-in'      => 'Blur In',
			'bounce-in'    => 'Bounce In',
			'reveal-left'  => 'Reveal from Left',
			'reveal-right' => 'Reveal from Right',
			'reveal-up'    => 'Reveal Up',
			'reveal-down'  => 'Reveal Down',
			'mask-up'      => 'Mask Slide Up',
			'blur-fade'      => 'Blur Fade (unblur 5px + fade, no movement)',
			'line-up'        => 'Line Up (rises out of its own line, masked)',
			'push-left'      => 'Push Left (slides in by Distance from its right edge, masked)',
			'settle-in'      => 'Settle In (scale 1.2 to 1, fade)',
			'line-grow'      => 'Line Grow (rises 100% while growing from flat, fade)',
			'drop-in'        => 'Drop In (comes down by Distance, no fade)',
			'tilt-in'        => 'Tilt In (turns back from Distance degrees, fade)',
			'tilt-in-ccw'    => 'Tilt In Counter-clockwise (from minus Distance degrees, fade)',
			'spin-in'        => 'Spin In (grows from 0 with a full turn, no fade)',
			'blur-stretch'   => 'Blur Stretch (unblurs from 120% wide, fade)',
			'flip-stretch'   => 'Flip Stretch (unfolds from a mirrored sliver at the left, fade)',
			'grow-up'        => 'Grow Up (scaleY 0 to 1, fade; origin from Custom CSS, split units grow from their bottom)',
			'swoop-in'       => 'Swoop In (from Distance left and below, turned -100°, no fade)',
			'flip-up'        => 'Flip Up (rises 100% from a mirrored squash, fade)',
			'tilt-up'        => 'Tilt Up (rises 100% turned 7° from its bottom-left corner, fade)',
			'stretch-in'     => 'Stretch In (grows from zero width at its left edge, fade)',
			'drift-right'    => 'Drift Right (slides in from Distance to the left, no fade)',
			'spin-up'        => 'Spin Up (rises by Distance with a full turn, fade)',
			'flip-3d'        => 'Flip 3D (turns in on a 3D diagonal axis, fade)',
			'rise-grow'      => 'Rise & Grow (up by Distance from half size, no fade)',
			'slide-in-right' => 'Slide In from Right Edge (100%, no fade)',
			'line-down'      => 'Line Down (drops out of its own box from above, masked)',
			'line-up-half'   => 'Line Up Half (rises 50% inside its own box, masked)',
			'grow-in'        => 'Grow In (scale 0.9 to 1, fade)',
			'bounce-in-right' => 'Bounce In from Right (Distance away, overshoots 30px, settles; animate.css)',
			'bounce-in-left'  => 'Bounce In from Left (Distance away, overshoots 30px, settles; animate.css)',
			'bounce-in-down'  => 'Bounce In from Above (Distance away, overshoots 30px, settles; animate.css)',
			'bounce-in-up'    => 'Bounce In from Below (Distance away, overshoots 30px, settles; animate.css)',
			'pop-alt'        => 'Pop Alternate (split: words grow / shrink in turn)',
			'typewriter'   => 'Typewriter',
		];
	}

	/** @return array value => label */
	public static function easing_options() {
		return [
			'cubic-bezier(0.22, 1, 0.36, 1)'   => 'Expo Out (default)',
			'cubic-bezier(0.16, 1, 0.3, 1)'    => 'Quint Out',
			'cubic-bezier(0.34, 1.56, 0.64, 1)' => 'Back Out',
			'cubic-bezier(0.65, 0, 0.35, 1)'   => 'Ease In-Out',
			'cubic-bezier(0.77, 0, 0.175, 1)'  => 'Quart In-Out',
			'cubic-bezier(0.645, 0.045, 0.355, 1)' => 'Cubic In-Out (GSAP power2.inOut)',
			'cubic-bezier(0.55, 0.085, 0, 0.99)' => 'Swift Out',
			'cubic-bezier(0.61, -0.63, 0.46, 1.48)' => 'Anticipate + Overshoot',
			'ease-in-out'                      => 'Ease In-Out (CSS)',
			'cubic-bezier(0.4, -0.5, 0.1, 1.48)' => 'Anticipate + Overshoot (soft)',
			'cubic-bezier(0.2, 0.8, 0.2, 1)'   => 'Smooth Out',
			'cubic-bezier(0.19, 1, 0.22, 1)'   => 'Expo Out (sharp)',
			'cubic-bezier(0.216, 0.416, 0.25, 1)' => 'Gentle Out',
			'ease-out'                         => 'Ease Out',
			'ease'                             => 'Ease',
			'linear'                           => 'Linear',
		];
	}

	/** @return array value => label */
	public static function split_options() {
		return [
			''      => 'Whole block',
			'words' => 'Word by word',
			'chars' => 'Letter by letter',
			'lines' => 'Line by line (children)',
			'wordlines' => 'Line by line (words grouped per text line)',
		];
	}

	/**
	 * @param array  $args Block type args.
	 * @param string $name Block name.
	 * @return array
	 */
	public static function add_attribute( $args, $name ) {
		if ( ! isset( $args['attributes'] ) || ! is_array( $args['attributes'] ) ) {
			$args['attributes'] = [];
		}
		if ( ! isset( $args['attributes'][ self::ATTR ] ) ) {
			$args['attributes'][ self::ATTR ] = [ 'type' => 'object' ];
		}
		return $args;
	}

	/**
	 * Clean a shelfgridLayer value.
	 *
	 * @param mixed $layer Raw attribute.
	 * @return array|null
	 */
	public static function sanitize( $layer ) {
		if ( ! is_array( $layer ) ) {
			return null;
		}
		$anim = (string) ( $layer['anim'] ?? '' );
		if ( '' === $anim || ! array_key_exists( $anim, self::animation_options() ) ) {
			return null;
		}
		$easing = (string) ( $layer['easing'] ?? '' );
		if ( ! array_key_exists( $easing, self::easing_options() ) ) {
			$easing = '';
		}
		$split = (string) ( $layer['split'] ?? '' );
		if ( ! array_key_exists( $split, self::split_options() ) ) {
			$split = '';
		}
		return [
			'anim'     => $anim,
			'delay'    => max( 0, min( 20000, (int) ( $layer['delay'] ?? 0 ) ) ),
			'duration' => max( 0, min( 10000, (int) ( $layer['duration'] ?? 900 ) ) ),
			'easing'   => $easing,
			'distance' => max( 0, min( 3000, (int) ( $layer['distance'] ?? 60 ) ) ),
			'split'    => $split,
			'stagger'  => max( 0, min( 2000, (int) ( $layer['stagger'] ?? 40 ) ) ),
		];
	}

	/**
	 * Print the layer settings on the block's first element.
	 *
	 * @param string $html  Rendered block.
	 * @param array  $block Parsed block.
	 * @return string
	 */
	public static function render_block( $html, $block ) {
		$magnet = isset( $block['attrs']['_ps_magnet'] ) ? max( -200, min( 200, (float) $block['attrs']['_ps_magnet'] ) ) : 0;
		if ( ( empty( $block['attrs'][ self::ATTR ] ) && ! $magnet ) || '' === trim( (string) $html ) || ! class_exists( '\WP_HTML_Tag_Processor' ) ) {
			return $html;
		}
		$layer = empty( $block['attrs'][ self::ATTR ] ) ? [] : self::sanitize( $block['attrs'][ self::ATTR ] );
		if ( ! $layer && ! $magnet ) {
			return $html;
		}
		$p = new \WP_HTML_Tag_Processor( $html );
		// The block's own element: skip the <style> / <script> the editor preview prints first.
		do {
			if ( ! $p->next_tag() ) {
				return $html;
			}
		} while ( in_array( $p->get_tag(), [ 'STYLE', 'SCRIPT', 'LINK' ], true ) );
		if ( $magnet ) {
			$p->set_attribute( 'data-shelfgrid-magnet', (string) $magnet );
		}
		if ( ! $layer ) {
			return $p->get_updated_html();
		}
		$p->add_class( 'shelfgrid-layer' );
		$p->set_attribute( 'data-shelfgrid-anim', $layer['anim'] );
		$p->set_attribute( 'data-shelfgrid-delay', (string) $layer['delay'] );
		$p->set_attribute( 'data-shelfgrid-dur', (string) $layer['duration'] );
		if ( '' !== $layer['easing'] ) {
			$p->set_attribute( 'data-shelfgrid-ease', $layer['easing'] );
		}
		$p->set_attribute( 'data-shelfgrid-dist', (string) $layer['distance'] );
		if ( '' !== $layer['split'] || 'typewriter' === $layer['anim'] ) {
			$p->set_attribute( 'data-shelfgrid-split', 'typewriter' === $layer['anim'] ? 'chars' : $layer['split'] );
			$p->set_attribute( 'data-shelfgrid-stagger', (string) $layer['stagger'] );
		}
		return $p->get_updated_html();
	}
}
