<?php
/**
 * Page CSS Compiler (ported from LessonKiln's module of the same name).
 *
 * Builds one deduplicated, minified stylesheet per singular page that uses
 * ShelfGrid blocks, plus one file of its generated block CSS:
 *
 *     uploads/shelfgrid-page-css/page-{id}.css         block stylesheets
 *     uploads/shelfgrid-page-css/page-{id}-blocks.css  block settings
 *
 * and serves them in place of the separate block stylesheets and post-{id}.css
 * files on the front end. The editor keeps the original files.
 *
 * Off by default, because it changes which stylesheets every page loads.
 * Switched on in ShelfGrid → Global Kit → Performance (the option below),
 * which also has "Clear & rebuild cache". The filter forces it on:
 *
 *     update_option( 'shelfgrid_page_css_compiler', 1 );
 *     add_filter( 'shelfgrid/page_css_compiler', '__return_true' );
 *
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// A new version rebuilds every merged file (it is part of each file's signature).
define( 'SHELFGRID_PCC_VERSION', '1.0.0' );

/** @return bool The site's switch (Global Kit → Performance). */
function shelfgrid_pcc_option() {
	return (bool) get_option( 'shelfgrid_page_css_compiler', false );
}

/** @return bool Whether the compiler runs: the switch, or the filter. */
function shelfgrid_pcc_enabled() {
	return (bool) apply_filters( 'shelfgrid/page_css_compiler', shelfgrid_pcc_option() );
}

/** Loads the class without starting it (to clear the cache while off). */
function shelfgrid_pcc_load_class() {
	if ( ! class_exists( '\\SHELFGRID\\Page_CSS_Compiler\\Page_CSS_Compiler' ) ) {
		require_once __DIR__ . '/class-page-css-compiler.php';
	}
}

/** @return array What the Performance tab shows. */
function shelfgrid_pcc_status() {
	shelfgrid_pcc_load_class();
	return array_merge(
		[
			'on'     => shelfgrid_pcc_option(),
			'forced' => ! shelfgrid_pcc_option() && shelfgrid_pcc_enabled(),
		],
		\SHELFGRID\Page_CSS_Compiler\Page_CSS_Compiler::stats()
	);
}

add_action(
	'plugins_loaded',
	function () {
		if ( ! shelfgrid_pcc_enabled() || ! class_exists( '\\SHELFGRID_BC\\Plugin' ) || ! class_exists( '\\SHELFGRID_BC\\CSS_Generator' ) ) {
			return;
		}
		shelfgrid_pcc_load_class();
		\SHELFGRID\Page_CSS_Compiler\Page_CSS_Compiler::instance();
	},
	20
);

/*
 * REST: GET/POST /shelfgrid/v1/page-css (status, switch) and
 * POST /shelfgrid/v1/page-css/rebuild (clear, then build again when on).
 */
add_action(
	'rest_api_init',
	function () {
		$can = function () {
			return current_user_can( 'manage_options' );
		};

		register_rest_route(
			'shelfgrid/v1',
			'/page-css',
			[
				[
					'methods'             => 'GET',
					'permission_callback' => $can,
					'callback'            => fn() => rest_ensure_response( shelfgrid_pcc_status() ),
				],
				[
					'methods'             => 'POST',
					'permission_callback' => $can,
					'args'                => [
						'on' => [
							'type'     => 'boolean',
							'required' => true,
						],
					],
					'callback'            => function ( WP_REST_Request $req ) {
						update_option( 'shelfgrid_page_css_compiler', $req['on'] ? 1 : 0 );
						// Either way starts from an empty cache, so no stale file is served.
						shelfgrid_pcc_load_class();
						\SHELFGRID\Page_CSS_Compiler\Page_CSS_Compiler::clear_all();
						return rest_ensure_response( shelfgrid_pcc_status() );
					},
				],
			]
		);

		register_rest_route(
			'shelfgrid/v1',
			'/page-css/rebuild',
			[
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => function () {
					shelfgrid_pcc_load_class();
					$result = [
						'built'  => 0,
						'failed' => 0,
					];
					if ( shelfgrid_pcc_enabled() && class_exists( '\\SHELFGRID_BC\\CSS_Generator' ) ) {
						$result = \SHELFGRID\Page_CSS_Compiler\Page_CSS_Compiler::instance()->rebuild_all();
					} else {
						\SHELFGRID\Page_CSS_Compiler\Page_CSS_Compiler::clear_all();
					}
					return rest_ensure_response( array_merge( shelfgrid_pcc_status(), $result ) );
				},
			]
		);
	}
);

// Global Kit page: the "Performance" tab. In <head>, before the Kit script (footer) reads window.shelfgridKitTabs.
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'toplevel_page_shelfgrid' !== $hook || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$file = __DIR__ . '/kit-tab.js';
		wp_enqueue_script( 'shelfgrid-page-css-kit', SHELFGRID_URL . 'includes/page-css-compiler/kit-tab.js', [ 'wp-element', 'wp-components', 'wp-api-fetch', 'wp-i18n' ], SHELFGRID_VERSION . '.' . filemtime( $file ), false );
		wp_add_inline_script( 'shelfgrid-page-css-kit', 'window.shelfgridPageCss = ' . wp_json_encode( shelfgrid_pcc_status() ) . ';', 'before' );
	}
);
