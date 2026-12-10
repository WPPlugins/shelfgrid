<?php
/**
 * Wishlist extension for ShelfGrid: the Wishlist side panel (Quick_Wishlist, on core's Quick_List base shared with Compare) and the Mini Wishlist block. The product cards' heart toggles stay in core (card-kit.js) and keep the shopper's list in the browser.
 *
 * Self-contained extension: everything it needs lives in this folder. Loaded by shelfgrid.php
 * unless switched off (see shelfgrid_extension_enabled()).
 *
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SHELFGRID_WISHLIST_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHELFGRID_WISHLIST_URL', plugin_dir_url( __FILE__ ) );

// After ShelfGrid's core (after_setup_theme, 20), which loads the block base classes and traits.
add_action(
	'after_setup_theme',
	static function () {
		if ( ! class_exists( '\SHELFGRID\General_Block_Base' ) ) {
			return;
		}
		require_once SHELFGRID_WISHLIST_PATH . 'includes/class-quick-wishlist.php';
		\SHELFGRID\Quick_Wishlist::init();
		shelfgrid_load_extension_blocks( SHELFGRID_WISHLIST_PATH );
	},
	21
);
