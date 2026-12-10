<?php
/**
 * Mega Menu extension for ShelfGrid: mega panels built in the block editor (Appearance → Menus → Mega menu), menu item icons, and the two blocks built on them: Menu (header navigation) and Vertical Menu (Browse Categories).
 *
 * Self-contained extension: everything it needs lives in this folder. Loaded by shelfgrid.php
 * unless switched off (see shelfgrid_extension_enabled()).
 *
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SHELFGRID_MEGA_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHELFGRID_MEGA_URL', plugin_dir_url( __FILE__ ) );

// After ShelfGrid's core (after_setup_theme, 20), which loads the block base classes and traits.
add_action(
	'after_setup_theme',
	static function () {
		if ( ! class_exists( '\SHELFGRID\General_Block_Base' ) ) {
			return;
		}
		require_once SHELFGRID_MEGA_PATH . 'includes/class-mega-menu.php';
		\SHELFGRID\Mega_Menu\Mega_Menu::instance();
		shelfgrid_load_extension_blocks( SHELFGRID_MEGA_PATH );
	},
	21
);
