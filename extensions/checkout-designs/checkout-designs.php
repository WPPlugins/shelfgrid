<?php
/**
 * Checkout Designs extension for ShelfGrid: checkout pages designed with the Checkout blocks
 * (ShelfGrid → Checkout Designs), the drag-and-drop checkout fields editor (Checkout_Fields) and the
 * Checkout blocks. Uses core's Cart_Designs, Cart_Data and Design_Library (template library).
 * Loaded by shelfgrid.php unless switched off (Global Kit → Extensions).
 *
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SHELFGRID_CO_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHELFGRID_CO_URL', plugin_dir_url( __FILE__ ) );

add_action(
	'after_setup_theme',
	static function () {
		if ( ! class_exists( '\SHELFGRID\General_Block_Base' ) || ! class_exists( '\SHELFGRID\Cart_Designs' ) ) {
			return;
		}
		require_once SHELFGRID_CO_PATH . 'includes/class-checkout-fields.php';
		require_once SHELFGRID_CO_PATH . 'includes/class-checkout-designs.php';
		\SHELFGRID\Checkout_Fields::init();
		\SHELFGRID\Checkout_Designs::init();
		shelfgrid_load_extension_blocks( SHELFGRID_CO_PATH );
	},
	21
);
