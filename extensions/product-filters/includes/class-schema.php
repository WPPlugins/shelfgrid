<?php
/**
 * Index tables of the Product Filters engine.
 *
 * - shelfgrid_pf_search: one slim row per product (title, keywords, sku, price, stock, rating, sales…) with a FULLTEXT index.
 * - shelfgrid_pf_filter: (facet, term_id, product_id) rows for categories (with ancestors), brands and pa_* attributes.
 * - shelfgrid_pf_cache:  JSON responses for repeated queries, keyed by md5(index version + query).
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID_PF;

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- creates and clears the plugin's own index tables.
defined( 'ABSPATH' ) || exit;

class Schema {

	const DB_VERSION = '1';

	public static function t( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'shelfgrid_pf_' . $name;
	}

	public static function search_sql( $table, $with_fulltext = true ) {
		$ft = $with_fulltext ? ",\n\t\t\tFULLTEXT KEY ft (title, keywords)" : '';
		return "CREATE TABLE IF NOT EXISTS `$table` (
			product_id BIGINT UNSIGNED NOT NULL,
			title VARCHAR(255) NOT NULL DEFAULT '',
			keywords VARCHAR(600) NOT NULL DEFAULT '',
			sku VARCHAR(100) NOT NULL DEFAULT '',
			slug VARCHAR(200) NOT NULL DEFAULT '',
			thumb VARCHAR(255) NOT NULL DEFAULT '',
			cat_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			brand_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			color_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			price DECIMAL(19,4) NOT NULL DEFAULT 0,
			regular_price DECIMAL(19,4) NOT NULL DEFAULT 0,
			on_sale TINYINT(1) NOT NULL DEFAULT 0,
			in_stock TINYINT(1) NOT NULL DEFAULT 1,
			rating DECIMAL(3,2) NOT NULL DEFAULT 0,
			review_count INT UNSIGNED NOT NULL DEFAULT 0,
			total_sales BIGINT NOT NULL DEFAULT 0,
			created DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00',
			PRIMARY KEY (product_id),
			KEY sku (sku(32)),
			KEY title_pre (title(24)),
			KEY price (price),
			KEY sales (total_sales),
			KEY rating (rating, review_count),
			KEY created (created){$ft}
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
	}

	public static function filter_sql( $table ) {
		return "CREATE TABLE IF NOT EXISTS `$table` (
			facet VARCHAR(32) NOT NULL,
			term_id BIGINT UNSIGNED NOT NULL,
			product_id BIGINT UNSIGNED NOT NULL,
			PRIMARY KEY (facet, term_id, product_id),
			KEY prod (product_id, facet, term_id)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
	}

	public static function cache_sql( $table ) {
		return "CREATE TABLE IF NOT EXISTS `$table` (
			k CHAR(32) NOT NULL,
			v MEDIUMTEXT NOT NULL,
			exp INT UNSIGNED NOT NULL,
			PRIMARY KEY (k),
			KEY exp (exp)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
	}

	public static function install() {
		global $wpdb;
		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- CREATE TABLE built from fixed column definitions and the $wpdb->prefix table name; no input.
		$wpdb->query( self::search_sql( self::t( 'search' ) ) );
		$wpdb->query( self::filter_sql( self::t( 'filter' ) ) );
		$wpdb->query( self::cache_sql( self::t( 'cache' ) ) );
		// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		add_option( 'shelfgrid_pf_ver', (string) time(), '', false );
		update_option( 'shelfgrid_pf_db_version', self::DB_VERSION, false );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'shelfgrid_pf_db_version' ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	/** Bump the index version: every cached response becomes stale at once. */
	public static function bump() {
		global $wpdb;
		update_option( 'shelfgrid_pf_ver', (string) microtime( true ), false );
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', self::t( 'cache' ) ) );
	}
}
