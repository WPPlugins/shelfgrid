<?php
/**
 * Helpers for card blocks whose Style tab is organised by card part (Product Glass, Product
 * Frame): every look is a control default, written per block into the post CSS. The using class
 * may define PART_FONT, the font family every part's Typography defaults to.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Part_Style_Controls {

	/** @return array Slider value in px. */
	protected static function px( $size ) {
		return [ 'size' => $size, 'unit' => 'px' ];
	}

	/** @return array Four-side DIMENSIONS value in px. */
	protected static function dims( $t, $r, $b, $l ) {
		return [ 'top' => (string) $t, 'right' => (string) $r, 'bottom' => (string) $b, 'left' => (string) $l, 'unit' => 'px', 'isLinked' => $t === $r && $r === $b && $b === $l ];
	}

	/** Overrides keys (default, tablet_default …) of controls registered by the shared traits. */
	protected function set_control_defaults( array $map ) {
		foreach ( $map as $id => $keys ) {
			if ( isset( $this->controls[ $id ] ) ) {
				$this->controls[ $id ] = array_merge( $this->controls[ $id ], $keys );
				foreach ( [ 'tablet', 'mobile' ] as $device ) {
					// Responsive variants are their own controls ({id}_tablet), so their default goes there.
					if ( isset( $keys[ $device . '_default' ], $this->controls[ $id . '_' . $device ] ) ) {
						$this->controls[ $id . '_' . $device ]['default'] = $keys[ $device . '_default' ];
					}
				}
			}
		}
	}

	/** BORDER group with a solid 1px default line. */
	protected function add_line_border( $name, $selector, $color, array $extra = [] ) {
		$this->add_group_control( Group_Controls::BORDER, $extra + [
			'name'           => $name,
			'label'          => 'Border',
			'selector'       => $selector,
			'fields_options' => [
				'border' => [ 'default' => 'solid' ],
				'width'  => [ 'default' => [ 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1', 'unit' => 'px', 'isLinked' => true ] ],
				'color'  => [ 'default' => $color ],
			],
		] );
	}

	/** Typography group for a part: family PART_FONT by default, plus any other field defaults. */
	protected function add_part_typography( $name, $selector, array $fields = [] ) {
		$font = defined( static::class . '::PART_FONT' ) ? constant( static::class . '::PART_FONT' ) : '';
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => $name,
			'label'          => 'Typography',
			'selector'       => $selector,
			'fields_options' => $fields + ( $font ? [ 'font_family' => [ 'default' => $font ] ] : [] ),
		] );
	}

	/** Normal / Hover text colour tabs for a part. */
	protected function add_hover_colors( $prefix, $normal, $hover, $default = '', $hover_default = '' ) {
		$this->start_controls_tabs( $prefix . '_color_tabs' );
		$this->start_controls_tab( $prefix . '_tab_normal', [ 'label' => 'Normal' ] );
		$this->add_control( $prefix . '_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => $default,
			'selectors' => [ $normal => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( $prefix . '_tab_hover', [ 'label' => 'Hover' ] );
		$this->add_control( $prefix . '_color_hover', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => $hover_default,
			'selectors' => [ $hover => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
	}

	/** Arrows' distance from the top of the cards (inside Arrows & Dots). */
	protected function add_arrow_top_control( $percent ) {
		$this->add_responsive_control( 'arrow_top', [
			'label'       => 'Vertical Position',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%', 'px' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 100 ], 'px' => [ 'min' => 0, 'max' => 600 ] ],
			'default'     => [ 'size' => $percent, 'unit' => '%' ],
			'description' => 'From the top of the cards.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-carousel .splide__arrow' => 'top: {{SIZE}}{{UNIT}};' ],
		] );
	}
}
