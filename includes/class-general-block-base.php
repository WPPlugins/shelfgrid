<?php
/**
 * Parent for ShelfGrid's general (non-WooCommerce) blocks: Heading, Button, Text Badge, Icon List,
 * Image, Menu, Live Search, Spacer, Video Button, … They register as shelfgrid/{name} (Block_Base
 * adds woo-), get the Advanced tab's Position section (Block_Identity) and the Lazy Load helpers.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/trait-block-identity.php';
require_once __DIR__ . '/class-icons.php';

use SHELFGRID_BC\Controls;

abstract class General_Block_Base extends Block_Base {
	use Block_Identity;

	/**
	 * Block_Identity's Advanced tab + Position section, after Block_Base's own clean-up.
	 */
	protected function register_advanced_controls() {
		parent::register_advanced_controls();
		$this->register_position_controls();
	}

	/**
	 * Shared front-end style for these blocks (assets/general/general.css).
	 *
	 * @return string[]
	 */
	public function get_style_handles() {
		return [ 'shelfgrid-general' ];
	}

	/**
	 * Lazy Load + Delay controls, shared by every block that offers the
	 * "After page load" mode (assets/general/js/lazy-frame.js).
	 *
	 * @param array  $condition Extra condition for both controls.
	 * @param array  $labels    Option label overrides, e.g. [ 'none' => 'Off (priority)' ].
	 * @param string $help      Lazy Load description.
	 * @param string $default   Default mode (native | delay | none).
	 */
	protected function add_lazy_load_controls( array $condition = [], array $labels = [], $help = '', $default = 'native' ) {
		$this->add_control( 'lazy_load', [
			'label'       => 'Lazy Load',
			'type'        => Controls::SELECT,
			'inline'      => true,
			'default'     => $default,
			'separator'   => 'before',
			'options'     => array_merge( [ 'native' => 'Native (scroll)', 'delay' => 'After page load', 'none' => 'Off' ], $labels ),
			'condition'   => $condition,
			'description' => $help,
		] );
		$this->add_control( 'delay', [
			'label'     => 'Delay (ms)',
			'type'      => Controls::NUMBER,
			'inline'    => true,
			'default'   => 1000,
			'min'       => 0,
			'max'       => 10000,
			'step'      => 100,
			'condition' => array_merge( $condition, [ 'lazy_load' => 'delay' ] ),
		] );
	}

	/**
	 * Applies a Lazy Load mode to <img> markup (e.g. from get_image_html()):
	 * native = unchanged (core's loading="lazy"); none = eager + fetchpriority="high";
	 * delay = src / srcset / sizes parked in data-* until lazy-frame.js puts them back
	 * (width + height stay, so the space is reserved).
	 *
	 * @param string $img   <img> markup.
	 * @param string $mode  native | none | delay.
	 * @param int    $delay Milliseconds after window load (delay mode).
	 * @return string
	 */
	public function lazy_img( $img, $mode, $delay = 1000 ) {
		if ( 0 !== strpos( (string) $img, '<img' ) ) {
			return (string) $img;
		}
		if ( 'none' === $mode ) {
			$img = preg_replace( '/\s(loading|fetchpriority|decoding)="[^"]*"/', '', $img );
			return preg_replace( '/^<img\b/', '<img fetchpriority="high" decoding="async"', $img );
		}
		if ( 'delay' !== $mode ) {
			return $img;
		}
		wp_enqueue_script( 'shelfgrid-lazy-frame' );
		$img   = preg_replace( '/\sloading="[^"]*"/', '', $img );
		$img   = preg_replace( '/\s(src|srcset|sizes)="/', ' data-$1="', $img );
		$img   = preg_replace( '/\sclass="/', ' class="shelfgrid-lazy-frame ', $img, 1, $has_class );
		$extra = ( $has_class ? '' : ' class="shelfgrid-lazy-frame"' ) . ' data-tag="img" data-delay="' . max( 0, min( 10000, (int) $delay ) ) . '"';
		return preg_replace( '/^<img\b/', '<img' . $extra, $img );
	}

	/**
	 * URL of the page being viewed, for links that filter it (Live Search): the permalink without
	 * /page/N/, keeping the query string minus paging and $drop.
	 *
	 * @param string[] $drop Query parameters to leave out.
	 * @return string
	 */
	public static function page_url( array $drop = [] ) {
		$object = get_queried_object();
		$url    = $object instanceof \WP_Post ? get_permalink( $object ) : home_url( strtok( (string) wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ), '?' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$url    = preg_replace( '#/page/\d+/?$#', '/', (string) $url );
		$query  = array_diff_key( wp_unslash( $_GET ), array_flip( array_merge( [ 'paged' ], $drop ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$query  = array_map( 'rawurlencode', array_map( 'strval', array_filter( $query, 'is_scalar' ) ) );
		return $query ? add_query_arg( $query, $url ) : $url;
	}
}
