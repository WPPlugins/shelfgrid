<?php
/**
 * Style-tab helpers shared by Product Order, Ranked, Rows, Shortlists, Tag and Tint.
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

trait Kit_Box_Helpers {

	/** Four-side px DIMENSIONS control writing $property (padding / margin). */
	protected function add_box_dims( $id, $label, $selector, $property, array $default, array $extra = [] ) {
		$args = $extra + [
			'label'      => $label,
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( ...$default ),
			'selectors'  => [ $selector => $property . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		];
		if ( isset( $extra['mobile_default'] ) ) {
			$args['mobile_default'] = self::dims( ...$extra['mobile_default'] );
		}
		$this->add_responsive_control( $id, $args );
	}

	/** Colour control writing $property on $selector. */
	protected function add_color( $id, $label, $selector, $property, $default = '', array $extra = [] ) {
		$this->add_control( $id, $extra + [
			'label'     => $label,
			'type'      => Controls::COLOR,
			'default'   => $default,
			'selectors' => [ $selector => $property . ': {{VALUE}};' ],
		] );
	}

	/** Px slider (responsive when a tablet / mobile default or 'responsive' is given). */
	protected function add_px_slider( $id, $label, array $selectors, $default, $max = 60, array $extra = [] ) {
		$responsive = ! empty( $extra['responsive'] ) || isset( $extra['tablet_default'] ) || isset( $extra['mobile_default'] );
		foreach ( [ 'tablet_default', 'mobile_default' ] as $key ) {
			if ( isset( $extra[ $key ] ) && is_numeric( $extra[ $key ] ) ) {
				$extra[ $key ] = self::px( $extra[ $key ] );
			}
		}
		unset( $extra['responsive'] );
		$args = $extra + [
			'label'      => $label,
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => $max ] ],
			'selectors'  => $selectors,
		];
		if ( null !== $default ) {
			$args['default'] = is_array( $default ) ? $default : self::px( $default );
		}
		$responsive ? $this->add_responsive_control( $id, $args ) : $this->add_control( $id, $args );
	}
}
