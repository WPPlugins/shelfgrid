<?php
/**
 * Account Dashboard extension for ShelfGrid.
 *
 * My Account pages designed in the block editor: the Account Designs post type (one design per
 * endpoint), the logged-out login /
 * lost password / set password screens, and the account blocks they are built from (Account
 * Navigation, Dashboard, Orders, Order, Downloads, Addresses, Details, Payment Methods, Add
 * Payment Method, Login, Lost Password, Set Password, Logout, Endpoint Content).
 *
 * Self-contained: blocks/, includes/ (Account_Designs, the shared account traits, the template
 * stand-ins) and assets/ live in this folder. It uses only ShelfGrid's core (General_Block_Base,
 * Part_Style_Controls, Cart_Designs::render_design()). Loaded by shelfgrid.php unless switched
 * off (see shelfgrid_extension_enabled()).
 *
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SHELFGRID_ACCOUNT_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHELFGRID_ACCOUNT_URL', plugin_dir_url( __FILE__ ) );

// After ShelfGrid's core (after_setup_theme, 20): it needs the block base classes and traits.
add_action(
	'after_setup_theme',
	static function () {
		if ( ! class_exists( '\SHELFGRID\General_Block_Base' ) || ! class_exists( '\SHELFGRID\Cart_Designs' ) ) {
			return;
		}
		require_once SHELFGRID_ACCOUNT_PATH . 'includes/class-account-designs.php';
		\SHELFGRID\Account_Designs::init();

		foreach ( glob( SHELFGRID_ACCOUNT_PATH . 'blocks/*', GLOB_ONLYDIR ) as $shelfgrid_path ) {
			if ( file_exists( $shelfgrid_path . '/block.php' ) ) {
				require_once $shelfgrid_path . '/block.php';
			}
		}
	},
	21
);
