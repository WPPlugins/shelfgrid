<?php
/**
 * Plugin Name:       ShelfGrid – WooCommerce Product Blocks, Store Designs & Theme Builder
 * Plugin URI:        https://webangon.com/plugins/shelfgrid/
 * Description:       WooCommerce product grids, carousels and designed product cards, plus quick view, cart, checkout and thank you page designs, a theme builder and a mega menu.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Webangon
 * Author URI:        https://webangon.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       shelfgrid
 *
 * Blocks: WooCommerce blocks built on the bundled Block Controls API. Product Grid: query, badges, actions, add to cart and a sortable product-meta repeater (rating, title, price …) with per-item style controls. Product Showcase: WoodMart-style offer cards with a hover gallery. Product Cards: image cards with an add-to-cart bar on hover (grid or carousel). Product Categories: category cards, Product Taxonomy Grid: Minimog-style hairline grid of round term photos for any product taxonomy, and Product List: compact product cards, each as a grid or a Splide carousel. Product Fashion: XStore-style fashion cards with live colour / size swatches and a Quick shop bar, as a grid, a carousel or an archive with sorting and pagination. Designed cards (Spotlight, Editorial, Bento, Luxe, Pop, Deal, Quick Add, Spec, Swiss, Neo, Clay, Glow, Tilt, Glass, the minimal Mono, Studio, Index, Frame, Tint, Tag, Story, Split, the lists Rows, Ranked, Quick Order, Shortlists, and the photo-first Lookbook) on a shared card kit with wishlist, quick view and add to cart. Product Search: a Blonwe-style header search with live results over wc-ajax. Quick View: popup templates built from Quick View blocks (ShelfGrid → Quick View Templates), opened by every card's quick view button as a centred popup or a side panel sliding in from the right or left. Product descriptions can be edited in the block editor (WooCommerce → Settings → Products). Cart Designs: whole cart pages designed with Cart blocks (ShelfGrid → Cart Designs) and shown by the Cart Design block, with live AJAX updates. Checkout Designs: checkout pages designed with Checkout blocks and a drag-and-drop fields editor (new field types, widths, field styles), on WooCommerce's checkout engine, with a template library. Thank You Designs: order received pages designed with Thank You blocks (timeline, survey, one-click account, reward). Variation swatches (colour, image, button) and variation galleries on WooCommerce's FlexSlider, in the QV Add to Cart and QV Gallery blocks. Theme Builder: Header, Footer, Single, Archive, Single Product and Product Archive templates built in the block editor and shown by Elementor-style display conditions (ShelfGrid → Theme Builder). Vertical Menu: a "Browse Categories" menu whose items open mega panels built in the block editor. Requires WooCommerce.
 *
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SHELFGRID_VERSION', '1.0.0' );
define( 'SHELFGRID_FILE', __FILE__ );
define( 'SHELFGRID_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHELFGRID_URL', plugin_dir_url( __FILE__ ) );

// Block Controls framework (bundled, prefixed SHELFGRID_BC / shelfgrid_bc / shelfgrid-bc).
require_once SHELFGRID_PATH . 'lib/block-controls/block-controls.php';

/**
 * Extensions: self-contained features in extensions/<slug>/<slug>.php, each with its own blocks,
 * includes and assets.
 *
 * @return array<string,string> slug => name.
 */
function shelfgrid_extensions() {
	return [
		'shelfgrid-slider'  => 'ShelfGrid Slider',      // Sliders post type, slider blocks, layers, patterns. Needs no WooCommerce.
		'account-dashboard' => 'Account Dashboard', // Account Designs + the My Account blocks.
		'wishlist'           => 'Wishlist',          // Quick Wishlist side panel + Mini Wishlist block.
		'quick-view'         => 'Quick View',        // Quick View Templates, the popup and the Quick View blocks.
		'variation-swatches' => 'Variation Swatches & Gallery', // Swatches + variation gallery.
		'mega-menu'          => 'Mega Menu',         // Mega panels, menu icons, Menu + Vertical Menu blocks.
		'theme-builder'      => 'Theme Builder',     // Header / footer / single / archive templates.
		'checkout-designs'   => 'Checkout Designs',  // Checkout Designs, the checkout fields editor, Checkout blocks.
		'thankyou-designs'   => 'Thank You Designs', // Order received page designs + Thank You blocks.
		'product-filters'    => 'Product Filters',   // Product Filters post type, filter blocks, fast index + endpoint.
		'blog'               => 'Blog',              // Blog Grid + archive and single post blocks (from News Element).
	];
}

/**
 * Quick View trigger attributes for a product link, or '' when the Quick View extension is off.
 *
 * @param int $product_id  Product.
 * @param int $template_id Quick View template (0 = the default one).
 * @return string
 */
function shelfgrid_qv_attrs( $product_id, $template_id = 0 ) {
	return class_exists( '\SHELFGRID\Quick_View' ) ? \SHELFGRID\Quick_View::trigger_attrs( $product_id, $template_id ) : '';
}

/**
 * Loads an extension's blocks: every <path>blocks/<slug>/block.php.
 *
 * @param string $path Extension folder, with trailing slash.
 */
function shelfgrid_load_extension_blocks( $path ) {
	foreach ( (array) glob( $path . 'blocks/*', GLOB_ONLYDIR ) as $dir ) {
		if ( $dir && file_exists( $dir . '/block.php' ) ) {
			require_once $dir . '/block.php';
		}
	}
}

/**
 * Slugs switched off in ShelfGrid → Global Kit → Extensions. "prime-slider" is the slider
 * extension's old slug (now "shelfgrid-slider"), kept working for settings saved before the rename.
 *
 * @return string[]
 */
function shelfgrid_disabled_extensions() {
	$off = array_map( static fn( $s ) => 'prime-slider' === $s ? 'shelfgrid-slider' : (string) $s, (array) get_option( 'shelfgrid_disabled_extensions', [] ) );
	return array_values( array_unique( $off ) );
}

/**
 * Is an extension switched on? All are by default; the option shelfgrid_disabled_extensions (an
 * array of slugs) switches some off, and the filter has the last word.
 */
function shelfgrid_extension_enabled( $slug ) {
	$off = shelfgrid_disabled_extensions();
	/**
	 * Whether an extension loads.
	 *
	 * @param bool   $enabled On unless listed in shelfgrid_disabled_extensions.
	 * @param string $slug    Extension slug.
	 */
	return (bool) apply_filters( 'shelfgrid/extension_enabled', ! in_array( $slug, $off, true ), $slug );
}

foreach ( array_keys( shelfgrid_extensions() ) as $shelfgrid_extension ) {
	$shelfgrid_file = SHELFGRID_PATH . 'extensions/' . $shelfgrid_extension . '/' . $shelfgrid_extension . '.php';
	if ( file_exists( $shelfgrid_file ) && shelfgrid_extension_enabled( $shelfgrid_extension ) ) {
		require_once $shelfgrid_file;
	}
}
unset( $shelfgrid_extension, $shelfgrid_file );

// Switches for the extensions: ShelfGrid → Global Kit → Extensions.
require_once SHELFGRID_PATH . 'includes/class-extensions-admin.php';
\SHELFGRID\Extensions_Admin::init();

// One combined stylesheet per page: ShelfGrid → Global Kit → Performance.
require_once SHELFGRID_PATH . 'includes/page-css-compiler/module.php';

// One-click demo stores: ShelfGrid → Starter Sites.
require_once SHELFGRID_PATH . 'includes/starter-sites/module.php';

// The Sliders post type has its own permalinks.
register_activation_hook(
	__FILE__,
	function () {
		if ( defined( 'SHELFGRID_PS_PATH' ) ) {
			require_once SHELFGRID_PS_PATH . 'includes/class-post-type.php';
			\SHELFGRID_PS\Post_Type::register();
		}
		flush_rewrite_rules();
	}
);
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

/**
 * Loads every block. Each blocks/<slug>/block.php defines its class and registers it at the end of
 * the file (on the bundled Block Controls' shelfgrid_bc/register_blocks hook). Nothing loads unless
 * WooCommerce is active.
 */
add_action(
	'after_setup_theme',
	function () {
		if ( ! class_exists( '\SHELFGRID_BC\Block_Base' ) || ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		require_once SHELFGRID_PATH . 'includes/class-block-base.php';
		// General blocks (Heading, Button, Text Badge, Icon List, Image, Menu, Live Search, Spacer,
		// Video Button, Nested Carousel, Reveal Slider): shelfgrid/{name}, Advanced → Position.
		require_once SHELFGRID_PATH . 'includes/class-general-block-base.php';
		require_once SHELFGRID_PATH . 'includes/trait-product-query.php';
		require_once SHELFGRID_PATH . 'includes/trait-carousel-layout.php';
		require_once SHELFGRID_PATH . 'includes/trait-product-gallery.php';
		require_once SHELFGRID_PATH . 'includes/trait-product-card-kit.php';
		require_once SHELFGRID_PATH . 'includes/trait-part-style-controls.php';
		// Style-tab helpers shared by groups of card blocks (once copied into each block).
		require_once SHELFGRID_PATH . 'includes/trait-kit-fx-controls.php';
		require_once SHELFGRID_PATH . 'includes/trait-kit-part-helpers.php';
		require_once SHELFGRID_PATH . 'includes/trait-kit-box-helpers.php';
		// AJAX paging + category filter for the card kit blocks.
		require_once SHELFGRID_PATH . 'includes/class-kit-ajax.php';
		require_once SHELFGRID_PATH . 'includes/class-options.php';
		\SHELFGRID\Options::init();

		// Extensions (loaded on after_setup_theme 21): variation-swatches, quick-view, wishlist,
		// theme-builder, mega-menu, account-dashboard, shelfgrid-slider.

		// Quick Cart: the side cart opened by header cart links and after add to cart.
		require_once SHELFGRID_PATH . 'includes/class-quick-cart.php';
		\SHELFGRID\Quick_Cart::init();

		// Quick Compare: side panel (Mini Compare block), with add to cart. Its base class
		// (class-quick-list.php) is shared with the wishlist extension.
		require_once SHELFGRID_PATH . 'includes/class-quick-compare.php';
		\SHELFGRID\Quick_Compare::init();

		// Account Designs and the My Account blocks: extensions/account-dashboard.

		// Block editor for product descriptions (WooCommerce → Settings → Products).
		require_once SHELFGRID_PATH . 'includes/class-product-block-editor.php';
		\SHELFGRID\Product_Block_Editor::init();

		// Cart Designs (ShelfGrid → Cart Designs) and the cart blocks they are built from.
		require_once SHELFGRID_PATH . 'includes/class-cart-data.php';
		require_once SHELFGRID_PATH . 'includes/class-cart-designs.php';
		\SHELFGRID\Cart_Designs::init();

		// Template library for the design post types (cart, checkout, thank you, theme builder).
		// Checkout Designs and Thank You Designs: extensions/checkout-designs, extensions/thankyou-designs.
		require_once SHELFGRID_PATH . 'includes/class-design-library.php';
		\SHELFGRID\Design_Library::init();

		foreach ( glob( SHELFGRID_PATH . 'blocks/*', GLOB_ONLYDIR ) as $shelfgrid_path ) {
			if ( file_exists( $shelfgrid_path . '/block.php' ) ) {
				require_once $shelfgrid_path . '/block.php';
			}
		}
	},
	20
);

add_action(
	'init',
	function () {
		wp_register_style( 'shelfgrid', SHELFGRID_URL . 'assets/frontend.css', [ 'shelfgrid-bc-frontend' ], SHELFGRID_VERSION );
		// Grid / carousel layout (Carousel_Layout trait), on the Splide bundled in lib/block-controls.
		wp_register_style( 'shelfgrid-carousel', SHELFGRID_URL . 'assets/carousel.css', [ 'shelfgrid', 'shelfgrid-bc-splide-core' ], SHELFGRID_VERSION );
		wp_register_script( 'shelfgrid-carousel', SHELFGRID_URL . 'assets/js/carousel.js', [ 'shelfgrid-bc-splide' ], SHELFGRID_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
		// Product hover gallery (Product_Gallery trait).
		wp_register_script( 'shelfgrid-hover-gallery', SHELFGRID_URL . 'assets/js/hover-gallery.js', [], SHELFGRID_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
		// Designed product cards (Product_Card_Kit trait): base styles and the wishlist heart.
		wp_register_style( 'shelfgrid-card-kit', SHELFGRID_URL . 'assets/card-kit.css', [ 'shelfgrid-carousel' ], SHELFGRID_VERSION );
		wp_register_script( 'shelfgrid-card-kit', SHELFGRID_URL . 'assets/js/card-kit.js', [], SHELFGRID_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
		// Pointer-following glow, 3D tilt and the Index preview (Glow, Tilt and Index blocks).
		wp_register_script( 'shelfgrid-pointer-fx', SHELFGRID_URL . 'assets/js/pointer-fx.js', [], SHELFGRID_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );

		// General blocks (General_Block_Base). Splide aliases keep the handle names their files use.
		wp_register_style( 'shelfgrid-general', SHELFGRID_URL . 'assets/general/general.css', [ 'shelfgrid' ], SHELFGRID_VERSION );
		wp_register_style( 'shelfgrid-gb-splide', false, [ 'shelfgrid-bc-splide' ], '4.1.4' );
		wp_register_style( 'shelfgrid-gb-splide-core', false, [ 'shelfgrid-bc-splide-core' ], '4.1.4' );
		wp_register_script( 'shelfgrid-gb-splide', false, [ 'shelfgrid-bc-splide' ], '4.1.4', [ 'in_footer' => true ] );
		wp_register_script( 'shelfgrid-gb-splide-auto-scroll', false, [ 'shelfgrid-bc-splide-auto-scroll' ], '0.5.3', [ 'in_footer' => true ] );
		// Shared front-end script of the general blocks (Nested Carousel, Reveal Slider, Menu …); blocks enqueue it from view.php.
		wp_register_script( 'shelfgrid-general', SHELFGRID_URL . 'assets/general/js/frontend.js', [ 'shelfgrid-gb-splide', 'shelfgrid-gb-splide-auto-scroll' ], SHELFGRID_VERSION, [ 'in_footer' => true ] );
		// "After page load" image loader (Image block Lazy Load = delay).
		wp_register_script( 'shelfgrid-lazy-frame', SHELFGRID_URL . 'assets/general/js/lazy-frame.js', [], SHELFGRID_VERSION, [ 'in_footer' => true ] );
		// Editor-only: destroys sliders that ServerSideRender replaced.
		wp_register_script( 'shelfgrid-editor-preview', SHELFGRID_URL . 'assets/general/js/editor-preview.js', [ 'shelfgrid-general' ], SHELFGRID_VERSION, [ 'in_footer' => true ] );
	},
	5
);

// Editor canvas: Splide + the mount script, so carousels run while editing, the wishlist heart and the pointer effects.
add_action(
	'enqueue_block_assets',
	function () {
		if ( is_admin() && wp_script_is( 'shelfgrid-carousel', 'registered' ) ) {
			wp_enqueue_script( 'shelfgrid-carousel' );
			wp_enqueue_script( 'shelfgrid-card-kit' );
			wp_enqueue_script( 'shelfgrid-pointer-fx' );
			wp_enqueue_script( 'shelfgrid-editor-preview' );
		}
	}
);

/*
 * Stylesheets for panels that are closed when the page loads (Quick Cart / Compare / Wishlist
 * panels carry the hidden attribute, the Quick View popup is built by JS) don't block rendering:
 * they load as media="print" and switch to all once loaded, with a <noscript> copy.
 * More handles: add_filter( 'shelfgrid/async_styles', fn( $h ) => array_merge( $h, [ 'my-handle' ] ) ).
 */
add_filter(
	'style_loader_tag',
	function ( $html, $handle ) {
		static $async = null;
		if ( null === $async ) {
			$async = (array) apply_filters( 'shelfgrid/async_styles', [ 'shelfgrid-quick-cart', 'shelfgrid-quick-view' ] );
		}
		if ( is_admin() || '' === $html || ! in_array( $handle, $async, true ) || false !== strpos( $html, 'onload=' ) ) {
			return $html;
		}
		$link = preg_replace( '/\smedia=([\'"])[^\'"]*\1/', '', $html );
		$link = preg_replace( '/\s*\/?>\s*$/', " media='print' onload=\"this.media='all';this.onload=null\" />\n", trim( $link ) );
		return $link . '<noscript>' . trim( $html ) . "</noscript>\n";
	},
	20,
	2
);

add_filter(
	'block_categories_all',
	function ( $categories ) {
		foreach ( $categories as $category ) {
			if ( 'shelfgrid' === $category['slug'] ) {
				return $categories;
			}
		}
		array_unshift( $categories, [ 'slug' => 'shelfgrid', 'title' => 'ShelfGrid', 'icon' => null ] );
		return $categories;
	}
);

add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		if ( ! class_exists( 'WooCommerce' ) ) {
			echo '<div class="notice notice-error"><p><strong>ShelfGrid</strong> needs <strong>WooCommerce</strong> to be installed and active.</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed markup.
		}
	}
);
