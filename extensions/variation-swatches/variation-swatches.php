<?php
/**
 * Variation Swatches & Gallery extension for ShelfGrid: colour / image / button swatches for variable products (includes/swatches) and variation galleries on WooCommerce's FlexSlider (includes/product-gallery), used by the QV Add to Cart and QV Gallery blocks. It has no blocks of its own.
 *
 * Self-contained extension: everything it needs lives in this folder. Loaded by shelfgrid.php
 * unless switched off (see shelfgrid_extension_enabled()).
 *
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SHELFGRID_SWATCHES_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHELFGRID_SWATCHES_URL', plugin_dir_url( __FILE__ ) );

// After ShelfGrid's core (after_setup_theme, 20), which loads the block base classes and traits.
add_action(
	'after_setup_theme',
	static function () {
		if ( ! class_exists( '\SHELFGRID\General_Block_Base' ) ) {
			return;
		}
		require_once SHELFGRID_SWATCHES_PATH . 'includes/swatches/class-swatches.php';
		require_once SHELFGRID_SWATCHES_PATH . 'includes/product-gallery/class-product-gallery.php';
		\SHELFGRID\Swatches\Swatches::init();
		\SHELFGRID\Product_Gallery\Product_Gallery::init();
		shelfgrid_load_extension_blocks( SHELFGRID_SWATCHES_PATH );
	},
	21
);
