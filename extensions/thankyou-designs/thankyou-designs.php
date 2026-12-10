<?php
/**
 * Thank You Designs extension for ShelfGrid: order received pages designed with the Thank You
 * blocks (ShelfGrid → Thank You Designs: timeline, survey, one-click account, reward). Uses core's
 * Cart_Designs and Design_Library. Loaded by shelfgrid.php unless switched off (Global Kit →
 * Extensions).
 *
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SHELFGRID_TY_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHELFGRID_TY_URL', plugin_dir_url( __FILE__ ) );

add_action(
	'after_setup_theme',
	static function () {
		if ( ! class_exists( '\SHELFGRID\General_Block_Base' ) || ! class_exists( '\SHELFGRID\Cart_Designs' ) ) {
			return;
		}
		require_once SHELFGRID_TY_PATH . 'includes/class-thankyou-designs.php';
		\SHELFGRID\Thankyou_Designs::init();
		shelfgrid_load_extension_blocks( SHELFGRID_TY_PATH );
	},
	21
);
