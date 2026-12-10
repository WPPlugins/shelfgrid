<?php
/**
 * Product Filters extension for ShelfGrid.
 *
 * Filter panels for WooCommerce products, built from separate blocks: Search, Checkbox List,
 * Dropdown, Swatches, Price Slider, Rating, Toggle (in stock / on sale), Active Filters, Sort
 * and Filtered Products (the result grid with count and pagination). Panels are saved in the
 * "Product Filters" post type (ShelfGrid → Product Filters) and placed with the Product Filter
 * (saved) block or [shelfgrid_filter id=""]; every filter block also works on its own.
 *
 * Engine: a slim MySQL FULLTEXT index + facet table, a
 * SHORTINIT JSON endpoint (api.php) and a WooCommerce fallback (REST shelfgrid/v1/pf-search).
 * Its shop takeover, demo home page and generator are not included: the blocks replace them.
 *
 * Self-contained extension: everything it needs lives in this folder. Loaded by shelfgrid.php
 * unless switched off (see shelfgrid_extension_enabled()).
 *
 * @package SHELFGRID_PF
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SHELFGRID_PF_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHELFGRID_PF_URL', plugin_dir_url( __FILE__ ) );

require_once SHELFGRID_PF_PATH . 'includes/class-query.php';
require_once SHELFGRID_PF_PATH . 'includes/class-schema.php';
require_once SHELFGRID_PF_PATH . 'includes/class-indexer.php';
require_once SHELFGRID_PF_PATH . 'includes/class-sync.php';
require_once SHELFGRID_PF_PATH . 'includes/class-woo.php';
require_once SHELFGRID_PF_PATH . 'includes/class-frontend.php';
require_once SHELFGRID_PF_PATH . 'includes/class-post-type.php';
require_once SHELFGRID_PF_PATH . 'includes/class-index-admin.php';
require_once SHELFGRID_PF_PATH . 'includes/class-settings.php';
require_once SHELFGRID_PF_PATH . 'includes/class-admin-ui.php';

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		\SHELFGRID_PF\Schema::maybe_upgrade();
		\SHELFGRID_PF\Woo::init();
		\SHELFGRID_PF\Sync::init();
		\SHELFGRID_PF\Frontend::init();
		\SHELFGRID_PF\Post_Type::init();
		\SHELFGRID_PF\Index_Admin::init();
		if ( is_admin() ) {
			\SHELFGRID_PF\Admin_UI::init();
		}
	},
	20
);

// After ShelfGrid's core (after_setup_theme, 20), which loads the block base classes and traits.
add_action(
	'after_setup_theme',
	static function () {
		if ( ! class_exists( '\SHELFGRID\General_Block_Base' ) || ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		require_once SHELFGRID_PF_PATH . 'includes/trait-filter-block.php';
		shelfgrid_load_extension_blocks( SHELFGRID_PF_PATH );
	},
	21
);
