<?php
/**
 * Starter Sites module (modelled on News Element's Demo Library module): ShelfGrid → Starter Sites. A dashboard
 * library of the ShelfGrid demo network's home page designs (a WordPress network running the ShelfGrid Demo Helper
 * plugin): browse them with their screenshots, preview them live, and import a whole store around the home you
 * pick — the home, the site's other pages, its Theme Builder templates, menus with their Mega Menu panels, product
 * filter sets, sliders, the cart / checkout / thank-you / account / quick view designs, products with their
 * categories, attributes, variations, galleries and reviews, posts, the full Global Kit and the images. The source
 * site's other home pages are not imported.
 *
 * Source: SOURCE in includes/starter-sites.php, the remote demo network (no key, no settings, not filterable).
 * REST routes shelfgrid-starter-sites/v1/{library,import/start,import/step}, admin only. Imported items carry meta
 * _shelfgrid_starter_from; registries shelfgrid_starter_imported, shelfgrid_starter_sites,
 * shelfgrid_starter_kit_owner. Pages, products and archives drawn by an imported Theme Builder header drop the
 * active theme's stylesheets (filter shelfgrid/starter_sites/isolate_theme_styles).
 *
 * The screen loads everywhere, the demo network itself included (ShelfGrid Demo Helper active or not).
 * Turn it off with: add_filter( 'shelfgrid/starter_sites', '__return_false' );
 *
 * @package SHELFGRID
 */

defined( 'ABSPATH' ) || exit;

define( 'SHELFGRID_SS_VERSION', '1.1.0' );
define( 'SHELFGRID_SS_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHELFGRID_SS_URL', plugin_dir_url( __FILE__ ) );

add_action(
	'plugins_loaded',
	function () {
		$on = true;
		/**
		 * Whether the Starter Sites screen and its import routes load.
		 *
		 * @param bool $on Default: true.
		 */
		if ( apply_filters( 'shelfgrid/starter_sites', $on ) ) {
			require_once SHELFGRID_SS_PATH . 'includes/starter-sites.php';
		}
	},
	20
);
