<?php
/**
 * Stand-in for News Element's Pro_Badge (paywall "Pro" badges via Metered Content for
 * WooCommerce). ShelfGrid has no paywall, so the grid engine's calls are no-ops.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID_BLOG;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Pro_Badge {
	public static function enabled() {
		return false;
	}
	public static function config( array $settings ) {
		return null;
	}
	public static function sanitize_config( $raw ) {
		return null;
	}
	public static function push( $config ) {}
	public static function pop() {}
	public static function html( $post_id, $where ) {
		return '';
	}
}
