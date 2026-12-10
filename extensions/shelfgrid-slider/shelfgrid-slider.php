<?php
/**
 * ShelfGrid Slider extension for ShelfGrid.
 *
 * Gutenberg slider builder on Splide. Sliders live in their own "Sliders" post type;
 * every slide is a container that holds any blocks, and every block inside a slide is
 * a layer with its own entrance animation, delay and duration, played in sequence when
 * the slide comes in. Place a slider anywhere with the ShelfGrid Slider block or the
 * [shelfgrid_slider id=""] shortcode.
 *
 * Every identifier is prefixed SHELFGRID_PS /
 * shelfgrid_ps / shelfgrid-ps, its blocks in the shelfgrid/ namespace. It runs on the
 * Block Controls framework bundled in lib/block-controls (its own framework copy is
 * not included). Loaded by shelfgrid.php.
 *
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SHELFGRID_PS_VERSION', '1.40.2' );
define( 'SHELFGRID_PS_FILE', __FILE__ );
define( 'SHELFGRID_PS_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHELFGRID_PS_URL', plugin_dir_url( __FILE__ ) );

add_action(
	'plugins_loaded',
	function () {
		if ( ! class_exists( '\SHELFGRID_BC\Plugin' ) ) {
			return;
		}
		require_once SHELFGRID_PS_PATH . 'includes/class-plugin.php';
		\SHELFGRID_PS\Plugin::instance();
	},
	5
);
