<?php
/**
 * Quick View extension for ShelfGrid: Quick View templates (ShelfGrid → Quick View Templates), the popup / side panel the cards' quick view buttons open, and the Quick View blocks (QV Gallery, Title, Price, Add to Cart, Details, Sticky Bar …), which the Theme Builder's single product templates are built from too. Uses the Variation Swatches extension for the add to cart form and gallery when it is on.
 *
 * Self-contained extension: everything it needs lives in this folder. Loaded by shelfgrid.php
 * unless switched off (see shelfgrid_extension_enabled()).
 *
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SHELFGRID_QV_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHELFGRID_QV_URL', plugin_dir_url( __FILE__ ) );

// After ShelfGrid's core (after_setup_theme, 20), which loads the block base classes and traits.
add_action(
	'after_setup_theme',
	static function () {
		if ( ! class_exists( '\SHELFGRID\General_Block_Base' ) ) {
			return;
		}
		require_once SHELFGRID_QV_PATH . 'includes/class-quick-view.php';
		\SHELFGRID\Quick_View::init();
		shelfgrid_load_extension_blocks( SHELFGRID_QV_PATH );
	},
	21
);
