<?php
/**
 * Product Filters JSON endpoint: search, filters, facet counts and autocomplete.
 *
 * SHORTINIT boots only $wpdb and the core basics: no plugins, theme, users, REST API or
 * WooCommerce. That saves the 150–600 ms a full WordPress load costs on every click; the query
 * itself is fast because of the FULLTEXT index. On a multisite, b= picks the site's tables.
 *
 * GET api.php?b=1&q=&pcat=&brand=1,2&color=&min=&max=&stock=1&sale=1&rating=4&sort=&pg=1&per=24&mode=suggest
 *
 * @package SHELFGRID_PF
 */

define( 'SHORTINIT', true );

// extensions/product-filters → extensions → shelfgrid → plugins → wp-content → WordPress root.
$shelfgrid_pf_load = dirname( __DIR__, 5 ) . '/wp-load.php';
if ( ! is_file( $shelfgrid_pf_load ) ) {
	http_response_code( 500 );
	exit;
}
require $shelfgrid_pf_load;
defined( 'ABSPATH' ) || exit; // WordPress (SHORTINIT) must have booted.
require __DIR__ . '/includes/class-query.php';

header( 'Content-Type: application/json; charset=utf-8' );
header( 'X-Robots-Tag: noindex' );
header( 'Cache-Control: public, max-age=30' );

if ( 'GET' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) ) {
	http_response_code( 405 );
	echo '{"ok":false}';
	exit;
}

if ( is_multisite() && ! empty( $_GET['b'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
	$GLOBALS['wpdb']->set_blog_id( max( 1, (int) $_GET['b'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
}

$shelfgrid_pf_out = \SHELFGRID_PF\Query::run( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification -- public, read-only.
if ( empty( $shelfgrid_pf_out['ok'] ) ) {
	http_response_code( 503 );
	// Tell the page it may retry through WooCommerce (REST route shelfgrid/v1/pf-search), unless that's switched off.
	$shelfgrid_pf_out['fallback'] = 'index' !== \SHELFGRID_PF\Query::option( 'shelfgrid_pf_source' );
}
echo json_encode( $shelfgrid_pf_out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
