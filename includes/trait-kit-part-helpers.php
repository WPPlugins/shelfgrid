<?php
/**
 * Style-tab helpers shared by Product Deal, Pop, Quick Add, Spec, Spotlight and Swiss.
 * Moved out of the blocks, where each kept an identical copy.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Kit_Part_Helpers {

	/** Hides controls the shared traits register but this block doesn't offer; their defaults still write. */
	protected function hide_controls( array $ids ) {
		foreach ( $ids as $id ) {
			if ( isset( $this->controls[ $id ] ) ) {
				$this->controls[ $id ]['type'] = Controls::HIDDEN;
				unset( $this->controls[ $id ]['condition'] );
			}
		}
	}

	/**
	 * Normal / Hover (and optional Added) tabs with text and background colours.
	 *
	 * @param array $n     [ color, background ] normal.
	 * @param array $h     [ color, background ] hover.
	 * @param array $added [ color, background ] after add to cart (wc .added), or [].
	 */
	protected function part_button_colors( $prefix, $sel, array $n, array $h, array $added = [] ) {
		$this->start_controls_tabs( $prefix . '_style_tabs' );
		$this->start_controls_tab( $prefix . '_style_normal', [ 'label' => 'Normal' ] );
		$this->part_color( $prefix . '_color', 'Text', $n[0], $sel . ', ' . $sel . ':focus' );
		$this->part_color( $prefix . '_bg', 'Background', $n[1], $sel . ', ' . $sel . ':focus', 'background' );
		$this->end_controls_tab();
		$this->start_controls_tab( $prefix . '_style_hover', [ 'label' => 'Hover' ] );
		$this->part_color( $prefix . '_color_hover', 'Text', $h[0], $sel . ':hover' );
		$this->part_color( $prefix . '_bg_hover', 'Background', $h[1], $sel . ':hover', 'background' );
		$this->end_controls_tab();
		if ( $added ) {
			$this->start_controls_tab( $prefix . '_style_added', [ 'label' => 'Added' ] );
			$this->part_color( $prefix . '_added_color', 'Text', $added[0], $sel . '.added' );
			$this->part_color( $prefix . '_added_bg', 'Background', $added[1], $sel . '.added', 'background' );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
	}

	/** COLOR control writing $prop on $selector. */
	protected function part_color( $id, $label, $default, $selector, $prop = 'color', array $extra = [] ) {
		$responsive = ! empty( $extra['responsive'] );
		unset( $extra['responsive'] );
		$args = $extra + [
			'label'     => $label,
			'type'      => Controls::COLOR,
			'default'   => $default,
			'selectors' => [ $selector => $prop . ': {{VALUE}};' ],
		];
		if ( $responsive ) {
			$this->add_responsive_control( $id, $args );
		} else {
			$this->add_control( $id, $args );
		}
	}

	/** Responsive four-side DIMENSIONS ($prop: padding or margin). */
	protected function part_dims( $id, $label, array $default, $selector, $prop = 'padding', array $extra = [] ) {
		$this->add_responsive_control( $id, $extra + [
			'label'      => $label,
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%' ],
			'default'    => $default,
			'selectors'  => [ $selector => $prop . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
	}

	/** Image Height (empty keeps the ratio) and Object Fit, as on Product Frame. */
	protected function part_image_size_controls( $media, $fit, $ratio_label ) {
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'vh' ],
			'range'       => [ 'px' => [ 'min' => 80, 'max' => 600 ], 'vh' => [ 'min' => 10, 'max' => 80 ] ],
			'description' => 'Empty keeps the ' . $ratio_label . ' ratio.',
			'selectors'   => [ $media => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( $fit );
	}

	/** Line Clamp slider for the title link. */
	protected function part_line_clamp( $selector, $default = 2 ) {
		$this->add_responsive_control( 'title_clamp', [
			'label'       => 'Line Clamp',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 6, 'step' => 1 ] ],
			'default'     => [ 'size' => $default, 'unit' => 'px' ],
			'description' => 'Longer titles are cut after this many lines with "…".',
			'selectors'   => [ $selector => '-webkit-line-clamp: {{SIZE}}; line-clamp: {{SIZE}};' ],
		] );
	}

	/**
	 * SELECT of presets written into one property (shadows, filters).
	 *
	 * @param array $presets key => [ label, css value ].
	 */
	protected function part_preset( $id, $label, $selector, $prop, array $presets, $default, array $extra = [] ) {
		$responsive = ! empty( $extra['responsive'] );
		unset( $extra['responsive'] );
		$args = $extra + [
			'label'                => $label,
			'type'                 => Controls::SELECT,
			'default'              => $default,
			'options'              => array_map( static fn( $p ) => $p[0], $presets ),
			'selectors_dictionary' => array_map( static fn( $p ) => $p[1], $presets ),
			'selectors'            => [ $selector => $prop . ': {{VALUE}};' ],
		];
		if ( $responsive ) {
			$this->add_responsive_control( $id, $args );
		} else {
			$this->add_control( $id, $args );
		}
	}

	/** Section args for a part shown by any of the given Card switches. */
	protected static function part_section( $label, array $switches ) {
		$args = [ 'label' => $label, 'tab' => Controls::TAB_STYLE ];
		if ( 1 === count( $switches ) ) {
			$args['condition'] = [ $switches[0] => 'yes' ];
		} elseif ( $switches ) {
			$args['conditions'] = [
				'relation' => 'or',
				'terms'    => array_map( static fn( $s ) => [ 'name' => $s, 'operator' => '===', 'value' => 'yes' ], $switches ),
			];
		}
		return $args;
	}

	/** px SLIDER; $css uses {{SIZE}}{{UNIT}}. $extra: 'responsive' => true, mobile_default, size_units, range … */
	protected function part_slider( $id, $label, $default, $max, $selector, $css, array $extra = [] ) {
		$responsive = ! empty( $extra['responsive'] );
		unset( $extra['responsive'] );
		$args = $extra + [
			'label'      => $label,
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => $max ] ],
			'default'    => is_array( $default ) ? $default : self::px( $default ),
			'selectors'  => [ $selector => $css ],
		];
		if ( $responsive ) {
			$this->add_responsive_control( $id, $args );
		} else {
			$this->add_control( $id, $args );
		}
	}
}
