<?php
/**
 * Theme Builder extension for ShelfGrid (ShelfGrid → Theme Builder): Header, Footer, Single, Archive, Single Product and Product Archive templates built in the block editor and shown by display conditions. Single product templates use the Quick View blocks, so they need the Quick View extension.
 *
 * Self-contained extension: everything it needs lives in this folder. Loaded by shelfgrid.php
 * unless switched off (see shelfgrid_extension_enabled()).
 *
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SHELFGRID_TB_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHELFGRID_TB_URL', plugin_dir_url( __FILE__ ) );

// After ShelfGrid's core (after_setup_theme, 20), which loads the block base classes and traits.
add_action(
	'after_setup_theme',
	static function () {
		if ( ! class_exists( '\SHELFGRID\General_Block_Base' ) ) {
			return;
		}
		require_once SHELFGRID_TB_PATH . 'includes/class-theme-builder.php';
		\SHELFGRID\Theme_Builder\Theme_Builder::instance();
		shelfgrid_load_extension_blocks( SHELFGRID_TB_PATH );
	},
	21
);
