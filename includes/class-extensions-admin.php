<?php
/**
 * Extensions tab on ShelfGrid → Global Kit: one switch per extension (shelfgrid_extensions()).
 *
 * Saves the option shelfgrid_disabled_extensions through POST /shelfgrid/v1/extensions. The change
 * applies from the next page load; the shelfgrid/extension_enabled filter still has the last word.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Extensions_Admin {

	const OPTION = 'shelfgrid_disabled_extensions';

	/** What each extension adds, shown under its switch. */
	const INFO = [
		'shelfgrid-slider'   => 'Sliders (ShelfGrid → Sliders), the slider blocks, layers and patterns.',
		'account-dashboard'  => 'Account Designs and the My Account blocks (navigation, orders, addresses, login …).',
		'wishlist'           => 'The wishlist side panel, the cards\' wishlist heart and the Mini Wishlist block.',
		'quick-view'         => 'Quick View Templates, the quick view popup / side panel and the Quick View blocks.',
		'variation-swatches' => 'Colour, image and button swatches for variations, and variation image galleries.',
		'mega-menu'          => 'Mega panels and icons for menu items, and the Menu and Vertical Menu blocks.',
		'theme-builder'      => 'Header, footer, single, archive and product templates shown by display conditions.',
		'checkout-designs'   => 'Checkout pages designed with the Checkout blocks, the checkout fields editor and the template library.',
		'thankyou-designs'   => 'Order received pages designed with the Thank You blocks (timeline, survey, one-click account, reward).',
		'product-filters'    => 'Product Filters (ShelfGrid → Product Filters): search, checkbox, dropdown, swatches, price slider, rating and toggle filter blocks, a fast product index and the Filtered Products grid.',
		'blog'               => 'Blog Grid for post archives and the single post blocks: content, meta, breadcrumb, navigation, related posts, comments, table of contents, reading progress and author box.',
	];

	/**
	 * Admin menu items each extension adds, so a switch adds / removes them at once (like Rank Math's
	 * modules). Submenu items sit under ShelfGrid in SUBMENU_ORDER; 'top' items are their own menu.
	 */
	const MENUS = [
		'shelfgrid-slider'  => [ [ 'label' => 'Sliders', 'href' => 'edit.php?post_type=shelfgrid_slider' ] ],
		'quick-view'        => [ [ 'label' => 'Quick View Templates', 'href' => 'edit.php?post_type=shelfgrid_qvtemplate' ] ],
		'account-dashboard' => [ [ 'label' => 'Account Designs', 'href' => 'edit.php?post_type=shelfgrid_accdesign' ] ],
		'checkout-designs'  => [ [ 'label' => 'Checkout Designs', 'href' => 'edit.php?post_type=shelfgrid_co_design' ] ],
		'thankyou-designs'  => [ [ 'label' => 'Thank You Designs', 'href' => 'edit.php?post_type=shelfgrid_ty_design' ] ],
		'theme-builder'     => [ [ 'label' => 'Theme Builder', 'href' => 'edit.php?post_type=shelfgrid_template' ] ],
		'product-filters'   => [ [ 'label' => 'Product Filters', 'href' => 'edit.php?post_type=shelfgrid_filter' ] ],
	];

	/** Order of the ShelfGrid submenu, for putting an item back in its place. */
	const SUBMENU_ORDER = [
		'admin.php?page=shelfgrid',
		'edit.php?post_type=shelfgrid_qvtemplate',
		'edit.php?post_type=shelfgrid_cartdesign',
		'edit.php?post_type=shelfgrid_accdesign',
		'edit.php?post_type=shelfgrid_co_design',
		'edit.php?post_type=shelfgrid_ty_design',
		'edit.php?post_type=shelfgrid_template',
		'edit.php?post_type=shelfgrid_slider',
		'edit.php?post_type=shelfgrid_filter',
	];

	public static function init() {
		add_action( 'rest_api_init', [ __CLASS__, 'rest_routes' ] );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'assets' ] );
	}

	/** @return array[] One row per extension: slug, name, description, enabled, forced. */
	public static function data() {
		$off  = shelfgrid_disabled_extensions();
		$rows = [];
		foreach ( shelfgrid_extensions() as $slug => $name ) {
			$saved  = ! in_array( $slug, $off, true );
			$actual = shelfgrid_extension_enabled( $slug );
			$rows[] = [
				'slug'        => $slug,
				'name'        => $name,
				'description' => self::INFO[ $slug ] ?? '',
				'enabled'     => $saved,
				// A filter overrides the saved choice.
				'forced'      => $saved !== $actual,
				'menus'       => self::MENUS[ $slug ] ?? [],
			];
		}
		return $rows;
	}

	public static function rest_routes() {
		register_rest_route(
			'shelfgrid/v1',
			'/extensions',
			[
				'methods'             => 'POST',
				'callback'            => [ __CLASS__, 'rest_save' ],
				'permission_callback' => static fn() => current_user_can( 'manage_options' ),
			]
		);
	}

	/** POST { enabled: { slug: bool } } */
	public static function rest_save( \WP_REST_Request $request ) {
		$in     = (array) ( $request->get_json_params()['enabled'] ?? [] );
		$before = shelfgrid_disabled_extensions();
		$off    = [];
		// Slugs not sent keep their saved state.
		foreach ( array_keys( shelfgrid_extensions() ) as $slug ) {
			$disabled = array_key_exists( $slug, $in ) ? ! $in[ $slug ] : in_array( $slug, $before, true );
			if ( $disabled ) {
				$off[] = $slug;
			}
		}
		update_option( self::OPTION, $off );
		if ( $before !== $off ) {
			// Extensions register post types (Sliders, templates …): rebuild permalinks on the next load.
			delete_option( 'rewrite_rules' );
		}
		return rest_ensure_response( self::data() );
	}

	/** Before the Global Kit script (footer), so its window.shelfgridKitTabs sees the tab. */
	public static function assets( $hook ) {
		if ( 'toplevel_page_shelfgrid' !== $hook || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$file = 'assets/js/kit-extensions-tab.js';
		wp_enqueue_script( 'shelfgrid-kit-extensions', SHELFGRID_URL . $file, [ 'wp-element', 'wp-components', 'wp-api-fetch', 'wp-i18n' ], SHELFGRID_VERSION . '.' . filemtime( SHELFGRID_PATH . $file ), false );
		wp_add_inline_script( 'shelfgrid-kit-extensions', 'window.shelfgridExtensions=' . wp_json_encode( self::data() ) . ';window.shelfgridExtensionsMenuOrder=' . wp_json_encode( self::SUBMENU_ORDER ) . ';', 'before' );
	}
}
