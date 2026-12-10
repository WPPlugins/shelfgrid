<?php
/**
 * Shape divider registry. SVGs in blocks/container/assets/shapes/ are Elementor's (GPL).
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Shapes {

	/** @var array|null */
	private static $shapes = null;

	/**
	 * @return array key => [ 'title', 'has_flip', 'has_negative', 'height_only' ]
	 */
	public static function get_shapes() {
		if ( null === self::$shapes ) {
			$native = [
				'mountains'             => [ 'title' => 'Mountains', 'has_flip' => true ],
				'drops'                 => [ 'title' => 'Drops', 'has_negative' => true, 'has_flip' => true, 'height_only' => true ],
				'clouds'                => [ 'title' => 'Clouds', 'has_negative' => true, 'has_flip' => true, 'height_only' => true ],
				'zigzag'                => [ 'title' => 'Zigzag' ],
				'pyramids'              => [ 'title' => 'Pyramids', 'has_negative' => true, 'has_flip' => true ],
				'triangle'              => [ 'title' => 'Triangle', 'has_negative' => true ],
				'triangle-asymmetrical' => [ 'title' => 'Triangle Asymmetrical', 'has_negative' => true, 'has_flip' => true ],
				'tilt'                  => [ 'title' => 'Tilt', 'has_flip' => true, 'height_only' => true ],
				'opacity-tilt'          => [ 'title' => 'Tilt Opacity', 'has_flip' => true ],
				'opacity-fan'           => [ 'title' => 'Fan Opacity' ],
				'curve'                 => [ 'title' => 'Curve', 'has_negative' => true ],
				'curve-asymmetrical'    => [ 'title' => 'Curve Asymmetrical', 'has_negative' => true, 'has_flip' => true ],
				'waves'                 => [ 'title' => 'Waves', 'has_negative' => true, 'has_flip' => true ],
				'wave-brush'            => [ 'title' => 'Waves Brush', 'has_flip' => true ],
				'waves-pattern'         => [ 'title' => 'Waves Pattern', 'has_flip' => true ],
				'book'                  => [ 'title' => 'Book', 'has_negative' => true ],
				'split'                 => [ 'title' => 'Split', 'has_negative' => true ],
				'arrow'                 => [ 'title' => 'Arrow', 'has_negative' => true ],
			];
			foreach ( $native as $key => &$shape ) {
				$shape += [ 'has_flip' => false, 'has_negative' => false, 'height_only' => false ];
				$shape['image'] = SHELFGRID_BC_URL . 'blocks/container/assets/shapes/' . $key . '.svg';
			}
			unset( $shape );
			/**
			 * Add or change shapes: [ key => [ 'title', 'image', 'path', 'has_flip', 'has_negative', 'height_only' ] ].
			 * 'path' is the absolute SVG path; '-negative' is appended for the inverted variant.
			 */
			self::$shapes = apply_filters( 'shelfgrid_bc/shapes', $native );
		}
		return self::$shapes;
	}

	/**
	 * @param string $key Shape key.
	 * @return array|null
	 */
	public static function get_shape( $key ) {
		return self::get_shapes()[ $key ] ?? null;
	}

	/**
	 * Keys of shapes with (or without) a flag.
	 *
	 * @param string $flag    has_flip | has_negative | height_only.
	 * @param bool   $include true = with the flag, false = without.
	 * @return string[]
	 */
	public static function filter( $flag, $include = true ) {
		$keys = [];
		foreach ( self::get_shapes() as $key => $shape ) {
			if ( (bool) ( $shape[ $flag ] ?? false ) === $include ) {
				$keys[] = $key;
			}
		}
		return $keys;
	}

	/**
	 * @param string $key      Shape key.
	 * @param bool   $negative Inverted variant.
	 * @return string Absolute path.
	 */
	public static function get_path( $key, $negative = false ) {
		$shape = self::get_shape( $key );
		if ( ! $shape ) {
			return '';
		}
		$base = $shape['path'] ?? ( SHELFGRID_BC_PATH . 'blocks/container/assets/shapes/' . $key . '.svg' );
		if ( $negative && ! empty( $shape['has_negative'] ) ) {
			$base = preg_replace( '/\.svg$/', '-negative.svg', $base );
		}
		return $base;
	}

	/**
	 * @param string $key      Shape key.
	 * @param bool   $negative Inverted variant.
	 * @return string SVG markup or ''.
	 */
	public static function get_svg( $key, $negative = false ) {
		$path = self::get_path( $key, $negative );
		if ( ! $path || ! is_file( $path ) || ! is_readable( $path ) ) {
			return '';
		}
		return (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	/**
	 * Options for a Controls::VISUAL_CHOICE control.
	 *
	 * @return array
	 */
	public static function get_options() {
		$options = [ '' => [ 'title' => 'None', 'image' => '' ] ];
		foreach ( self::get_shapes() as $key => $shape ) {
			$options[ $key ] = [ 'title' => $shape['title'], 'image' => $shape['image'] ?? '' ];
		}
		return $options;
	}

	/**
	 * Data for the editor script (flags + preview url per shape).
	 *
	 * @return array
	 */
	public static function get_editor_data() {
		$out = [];
		foreach ( self::get_shapes() as $key => $shape ) {
			$out[ $key ] = [
				'title'        => $shape['title'],
				'image'        => $shape['image'] ?? '',
				'has_flip'     => ! empty( $shape['has_flip'] ),
				'has_negative' => ! empty( $shape['has_negative'] ),
				'height_only'  => ! empty( $shape['height_only'] ),
			];
		}
		return $out;
	}
}
