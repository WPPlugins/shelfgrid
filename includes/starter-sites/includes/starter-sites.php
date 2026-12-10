<?php
/**
 * Starter Sites (ShelfGrid module): the dashboard screen, this site's REST routes for it, and the front-end helpers
 * for imported stores. Loaded by ../module.php. Modelled on News Element's Demo Library module (same flow, screen,
 * REST shape and Pro handling); the importer adds what a store needs (WooCommerce products, store designs, filters,
 * sliders, mega menus).
 *
 * The source is the SOURCE constant: the remote demo network (no key, no settings, not filterable).
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Starter_Sites;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const VERSION     = SHELFGRID_SS_VERSION;
const NS          = 'shelfgrid-starter-sites/v1';
const SOURCE      = 'https://webangon.com/sites/shelfgrid/'; // the ShelfGrid Demo Helper network (no key needed)
const PAGE_SLUG   = 'shelfgrid-starter-sites'; // admin.php?page=…
const IMPORTED    = 'shelfgrid_starter_imported'; // "<host>/<site>:<page>" => [ page, title, ... ]
const PREVIEW_ARG = 'shelfgrid_demo_preview'; // the source hides its admin bar in the preview frame

require_once __DIR__ . '/class-source.php';
require_once __DIR__ . '/class-importer.php';

add_action( 'admin_menu', __NAMESPACE__ . '\\admin_menu', 40 );
add_action( 'rest_api_init', __NAMESPACE__ . '\\routes' );
add_filter( 'http_request_host_is_external', __NAMESPACE__ . '\\allow_source_host', 10, 2 );
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\isolate_imported_page', 999 );
add_action( 'wp_print_styles', __NAMESPACE__ . '\\isolate_imported_page', 1 );

/** The demo network's URL. */
function source_url() {
	return SOURCE;
}

/**
 * Imported stores were designed on a blank theme: ShelfGrid draws everything (Theme Builder header, footer, shop
 * and product templates, block styles). A theme's reset colours every link and button at the same specificity as
 * the blocks' own defaults, and loads later, so it wins. On every request whose header is an imported Theme Builder
 * template (or an imported page on a ShelfGrid page template) drop the active theme's stylesheets and web fonts.
 * Turn off with: add_filter( 'shelfgrid/starter_sites/isolate_theme_styles', '__return_false' );
 */
function isolate_imported_page() {
	if ( is_admin() || ! class_exists( '\SHELFGRID\Theme_Builder\Theme_Builder' ) ) {
		return;
	}
	$header = (int) \SHELFGRID\Theme_Builder\Theme_Builder::instance()->get_template_id( 'header' );
	$page   = is_singular( 'page' ) ? get_queried_object_id() : 0;
	$ours   = ( $header && get_post_meta( $header, Importer::FROM, true ) ) || ( $page && get_post_meta( $page, Importer::FROM, true ) && 0 === strpos( (string) get_page_template_slug( $page ), 'shelfgrid_' ) );
	if ( ! $ours || ! apply_filters( 'shelfgrid/starter_sites/isolate_theme_styles', true ) ) {
		return;
	}
	$roots  = array_unique( [ get_template_directory_uri() . '/', get_stylesheet_directory_uri() . '/' ] );
	$slugs  = array_unique( [ get_template(), get_stylesheet() ] );
	$styles = wp_styles();
	foreach ( (array) $styles->queue as $handle ) {
		$src = isset( $styles->registered[ $handle ] ) ? (string) $styles->registered[ $handle ]->src : '';
		foreach ( $roots as $root ) {
			if ( '' !== $src && 0 === strpos( set_url_scheme( $src ), set_url_scheme( $root ) ) ) {
				wp_dequeue_style( $handle );
			}
		}
		// The theme's web fonts: the imported Kit loads its own.
		foreach ( $slugs as $slug ) {
			if ( '' !== $slug && 0 === strpos( $handle, $slug ) && preg_match( '#//fonts\.(googleapis|gstatic|bunny)\.(com|net)/#', $src ) ) {
				wp_dequeue_style( $handle );
			}
		}
	}
}

/**
 * download_url() uses the "safe" HTTP API, which refuses hosts on private / loopback addresses — a source on a local
 * dev domain (shelfgrid.local → 127.0.0.1) included. Allow exactly the configured source host, nothing else.
 */
function allow_source_host( $external, $host ) {
	$src = (string) wp_parse_url( source_url(), PHP_URL_HOST );
	return ( '' !== $src && strtolower( $host ) === strtolower( $src ) ) ? true : $external;
}

/** This module ships inside ShelfGrid, so ShelfGrid is always "installed and active"; WooCommerce is checked. */
function sg_status() {
	return [
		'installed'   => true,
		'active'      => true,
		'version'     => defined( 'SHELFGRID_VERSION' ) ? SHELFGRID_VERSION : '',
		'woocommerce' => class_exists( 'WooCommerce' ),
	];
}

/* ------------------------------------------------------------------ admin screen */

/** Under ShelfGrid's admin menu, or a top-level item when that menu is missing. */
function admin_menu() {
	$parent = class_exists( '\SHELFGRID_BC\Kit' ) ? \SHELFGRID_BC\Kit::MENU_SLUG : '';
	$hook   = $parent
		? add_submenu_page( $parent, 'Starter Sites', 'Starter Sites', 'manage_options', PAGE_SLUG, __NAMESPACE__ . '\\render_page', 1 )
		: add_menu_page( 'Starter Sites', 'Starter Sites', 'manage_options', PAGE_SLUG, __NAMESPACE__ . '\\render_page', 'dashicons-store', 59 );
	if ( $hook ) {
		add_action( 'admin_print_scripts-' . $hook, __NAMESPACE__ . '\\assets' );
		add_action( 'load-' . $hook, __NAMESPACE__ . '\\hide_notices' );
	}
}

/** No admin notices on the Starter Sites screen: core's, other plugins' or its own. */
function hide_notices() {
	add_action(
		'in_admin_header',
		function () {
			foreach ( [ 'admin_notices', 'all_admin_notices', 'network_admin_notices', 'user_admin_notices' ] as $hook ) {
				remove_all_actions( $hook );
			}
		},
		PHP_INT_MAX
	);
}

function assets() {
	$url = SHELFGRID_SS_URL . 'assets/';
	$dir = SHELFGRID_SS_PATH . 'assets/';
	wp_enqueue_style( 'shelfgrid-starter-sites', $url . 'admin.css', [], VERSION . '.' . filemtime( $dir . 'admin.css' ) );
	wp_enqueue_script( 'shelfgrid-starter-sites', $url . 'admin.js', [], VERSION . '.' . filemtime( $dir . 'admin.js' ), true );
	wp_localize_script(
		'shelfgrid-starter-sites',
		'ShelfGridStarterSites',
		[
			'rest'       => esc_url_raw( rest_url( NS . '/' ) ),
			'nonce'      => wp_create_nonce( 'wp_rest' ),
			'home'       => home_url( '/' ),
			'editUrl'    => admin_url( 'post.php?action=edit&post=' ),
			'previewArg' => PREVIEW_ARG,
		]
	);
}

function render_page() {
	?>
	<div class="wrap sgss-app">
		<h1 class="screen-reader-text">Starter Sites</h1>
		<hr class="wp-header-end">

		<header class="sgss-hero">
			<div class="sgss-hero-text">
				<p class="sgss-eyebrow">ShelfGrid</p>
				<h2 class="sgss-hero-title">Starter Sites</h2>
				<p class="sgss-hero-lede">Start from a finished store. Pick a home design, preview it live, and import the whole store around it — products, pages, templates, store designs and its Global Kit.</p>
			</div>
			<div class="sgss-hero-side">
				<div class="sgss-conn" id="sgss-conn" data-state="loading">
					<span class="sgss-conn-dot" aria-hidden="true"></span>
					<span class="sgss-conn-text" id="sgss-conn-text">Connecting…</span>
				</div>
			</div>
			<dl class="sgss-stats" id="sgss-stats" hidden>
				<div><dt>Stores</dt><dd id="sgss-stat-sites">–</dd></div>
				<div><dt>Home designs</dt><dd id="sgss-stat-homes">–</dd></div>
				<div><dt>Free designs</dt><dd id="sgss-stat-free">–</dd></div>
				<div><dt>Pro designs</dt><dd id="sgss-stat-pro">–</dd></div>
				<div><dt>Imported</dt><dd id="sgss-stat-imported">–</dd></div>
			</dl>
		</header>

		<div class="sgss-body">
			<aside class="sgss-side" id="sgss-side" aria-label="Filter designs">
				<div class="sgss-search">
					<span class="dashicons dashicons-search" aria-hidden="true"></span>
					<input type="search" id="sgss-search" placeholder="Search designs" aria-label="Search designs">
				</div>
				<nav class="sgss-nav" id="sgss-nav"></nav>
			</aside>
			<main class="sgss-main" id="sgss-main" aria-live="polite"></main>
		</div>
	</div>

	<div class="sgss-modal sgss-modal--preview" id="sgss-preview" hidden role="dialog" aria-modal="true" aria-labelledby="sgss-preview-title">
		<div class="sgss-pbar">
			<button type="button" class="sgss-icon-btn" data-close aria-label="Close preview"><span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span></button>
			<div class="sgss-pbar-title"><strong id="sgss-preview-title"></strong><span id="sgss-preview-site"></span></div>
			<div class="sgss-devices" role="group" aria-label="Preview width">
				<button type="button" data-w="100%" class="is-on" aria-pressed="true" title="Desktop"><span class="dashicons dashicons-desktop" aria-hidden="true"></span><span class="screen-reader-text">Desktop</span></button>
				<button type="button" data-w="820px" aria-pressed="false" title="Tablet"><span class="dashicons dashicons-tablet" aria-hidden="true"></span><span class="screen-reader-text">Tablet</span></button>
				<button type="button" data-w="390px" aria-pressed="false" title="Phone"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span><span class="screen-reader-text">Phone</span></button>
			</div>
			<div class="sgss-pbar-actions">
				<a class="sgss-btn sgss-btn--dark" id="sgss-preview-open" target="_blank" rel="noopener"><span class="dashicons dashicons-external" aria-hidden="true"></span>New tab</a>
				<button type="button" class="sgss-btn sgss-btn--primary" id="sgss-preview-import"><span class="dashicons dashicons-download" aria-hidden="true"></span>Import this store</button>
			</div>
		</div>
		<div class="sgss-stage">
			<div class="sgss-frame" id="sgss-frame">
				<div class="sgss-frame-loading" id="sgss-frame-loading"><span class="sgss-spinner" aria-hidden="true"></span>Loading preview…</div>
				<iframe id="sgss-preview-frame" title="Home page preview"></iframe>
			</div>
		</div>
	</div>

	<div class="sgss-modal sgss-modal--dialog" id="sgss-import" hidden role="dialog" aria-modal="true" aria-labelledby="sgss-import-title">
		<div class="sgss-dialog">
			<button type="button" class="sgss-icon-btn sgss-dialog-close" data-close aria-label="Close"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
			<div class="sgss-dialog-media">
				<div class="sgss-dialog-shot"><img id="sgss-import-thumb" alt="" width="310" height="350"></div>
				<button type="button" class="sgss-link-btn" id="sgss-import-preview"><span class="dashicons dashicons-visibility" aria-hidden="true"></span>Preview live</button>
			</div>
			<div class="sgss-dialog-body">
				<p class="sgss-eyebrow" id="sgss-import-eyebrow">Import store</p>
				<h2 id="sgss-import-title"></h2>
				<p class="sgss-muted sgss-url" id="sgss-import-sub"></p>

				<form id="sgss-import-form">
					<h3 class="sgss-subhead">What comes with it</h3>
					<ul class="sgss-includes" id="sgss-import-scope"></ul>
					<div class="sgss-lock" id="sgss-import-lock" hidden>
						<span class="sgss-lock-icon" aria-hidden="true"><span class="dashicons dashicons-awards"></span></span>
						<div>
							<strong>This is a Pro design</strong>
							<p>Pro designs come with the Pro version. Preview it live, or pick one of the free designs to import now.</p>
						</div>
					</div>
					<div class="sgss-warn" id="sgss-import-warn" hidden></div>
					<div class="sgss-form-row">
						<label class="sgss-label" for="sgss-import-name">Page title</label>
						<input type="text" id="sgss-import-name" class="sgss-input" required>
					</div>
					<label class="sgss-switch">
						<input type="checkbox" id="sgss-import-front">
						<span class="sgss-switch-track" aria-hidden="true"><span></span></span>
						<span class="sgss-switch-text"><strong>Use as the site's front page</strong><span>Visitors land on this design.</span></span>
					</label>
					<div class="sgss-dialog-actions">
						<button type="button" class="sgss-btn sgss-btn--ghost" data-close>Cancel</button>
						<button type="submit" class="sgss-btn sgss-btn--primary sgss-btn--lg" id="sgss-import-go"><span class="dashicons dashicons-download" aria-hidden="true"></span>Import store</button>
					</div>
				</form>

				<div class="sgss-progress" id="sgss-progress" hidden>
					<ol class="sgss-steps" id="sgss-steps"></ol>
					<div class="sgss-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="sgss-bar-wrap"><span id="sgss-bar"></span></div>
					<p class="sgss-progress-msg" id="sgss-progress-msg" role="status"></p>
				</div>

				<div class="sgss-done" id="sgss-done" hidden>
					<div class="sgss-done-icon" aria-hidden="true"><span class="dashicons dashicons-yes"></span></div>
					<h3 id="sgss-done-title">Your store is ready</h3>
					<ul class="sgss-chips" id="sgss-log"></ul>
					<div class="sgss-dialog-actions">
						<a class="sgss-btn sgss-btn--ghost" id="sgss-edit">Edit page</a>
						<a class="sgss-btn sgss-btn--primary sgss-btn--lg" id="sgss-view" target="_blank" rel="noopener"><span class="dashicons dashicons-external" aria-hidden="true"></span>View store</a>
					</div>
				</div>
			</div>
		</div>
	</div>
	<?php
}

/* ------------------------------------------------------------------ REST (this site) */

function can_manage() {
	return current_user_can( 'manage_options' );
}

function routes() {
	$r = function ( $path, $method, $cb, $args = [] ) {
		register_rest_route( NS, $path, [ 'methods' => $method, 'callback' => __NAMESPACE__ . '\\' . $cb, 'permission_callback' => __NAMESPACE__ . '\\can_manage', 'args' => $args ] );
	};
	$r( '/library', 'GET', 'rest_library' );
	$r( '/import/start', 'POST', 'rest_import_start' );
	$r( '/import/step', 'POST', 'rest_import_step' );
}

function rest_library( \WP_REST_Request $req ) {
	$lib = Source::homes( ! empty( $req['refresh'] ) );
	if ( is_wp_error( $lib ) ) {
		return new \WP_Error( $lib->get_error_code(), $lib->get_error_message(), [ 'status' => 502 ] );
	}
	$imported = [];
	foreach ( (array) get_option( IMPORTED, [] ) as $k => $row ) {
		$p = get_post( (int) ( $row['page'] ?? 0 ) );
		if ( $p && 'trash' !== $p->post_status ) {
			$imported[ $k ] = [ 'page' => $p->ID, 'url' => get_permalink( $p ), 'title' => $p->post_title, 'date' => $row['date'] ?? '' ];
		}
	}
	return [ 'library' => $lib, 'imported' => $imported, 'sites' => (array) get_option( Importer::SITES, [] ), 'kitOwner' => (string) get_option( Importer::KIT_OWNER, '' ), 'sg' => sg_status(), 'plugins' => admin_url( 'plugins.php' ), 'front' => 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0 ];
}

function rest_import_start( \WP_REST_Request $req ) {
	if ( ! sg_status()['woocommerce'] ) {
		return new \WP_Error( 'shelfgrid_starter_woo', 'Install and activate WooCommerce first.', [ 'status' => 400 ] );
	}
	$job = Importer::start(
		(int) $req['site'],
		(int) $req['page'],
		[
			'title'  => sanitize_text_field( (string) $req['title'] ),
			'front'  => ! empty( $req['front'] ),
			'images' => true, // a store needs its product photos
		]
	);
	return is_wp_error( $job ) ? new \WP_Error( $job->get_error_code(), $job->get_error_message(), [ 'status' => 400 ] ) : $job;
}

function rest_import_step( \WP_REST_Request $req ) {
	$out = Importer::step( sanitize_key( (string) $req['job'] ) );
	return is_wp_error( $out ) ? new \WP_Error( $out->get_error_code(), $out->get_error_message(), [ 'status' => 400 ] ) : $out;
}
