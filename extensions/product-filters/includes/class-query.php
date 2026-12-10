<?php
/**
 * Query engine. Runs both inside full WordPress and under SHORTINIT (api.php),
 * so it uses nothing but $wpdb and plain PHP.
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID_PF;

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- queries the plugin's own index tables, also under SHORTINIT where the object cache is not loaded; responses are cached in the plugin's cache table (cache_get / cache_set).
defined( 'ABSPATH' ) || exit;

class Query {

	/** InnoDB's default FULLTEXT stopwords: a "+word*" on one of these matches nothing. */
	const STOPWORDS = array( 'a', 'about', 'an', 'are', 'as', 'at', 'be', 'by', 'com', 'de', 'en', 'for', 'from', 'how', 'i', 'in', 'is', 'it', 'la', 'of', 'on', 'or', 'that', 'the', 'this', 'to', 'was', 'what', 'when', 'where', 'who', 'will', 'with', 'und', 'www', 'and' );

	const SORTS = array( 'relevance', 'popular', 'price-asc', 'price-desc', 'newest', 'rating' );

	const MIN_TOKEN = 3; // innodb_ft_min_token_size.

	private static $meta = null;

	/** True when the meta came from the index (shelfgrid_pf_meta), false when from $meta_fallback. */
	private static $meta_indexed = false;

	/** Set by Woo in full WordPress: builds the meta from WooCommerce while the index has none. */
	public static $meta_fallback = null;

	/* ------------------------------------------------------------------ helpers */

	private static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'shelfgrid_pf_' . $name;
	}

	public static function option( $name ) {
		global $wpdb;
		return $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $name ) );
	}

	/** Facet labels, term names and unfiltered counts, written by Indexer::build_meta(). */
	public static function meta() {
		if ( null === self::$meta ) {
			$json       = (string) self::option( 'shelfgrid_pf_meta' );
			self::$meta = $json ? json_decode( $json, true ) : array();
			if ( ! is_array( self::$meta ) ) {
				self::$meta = array();
			}
			self::$meta_indexed = ! empty( self::$meta['facets'] );
			if ( ! self::$meta_indexed && is_callable( self::$meta_fallback ) ) {
				$fallback = (array) call_user_func( self::$meta_fallback );
				if ( ! $fallback ) {
					self::$meta = null; // Too early (taxonomies not registered yet): try again on the next call.
					return array();
				}
				self::$meta = $fallback;
			}
		}
		return self::$meta;
	}

	/** The index has been built (its meta exists). */
	public static function index_ready() {
		self::meta();
		return self::$meta_indexed;
	}

	private static function esc( $s ) {
		global $wpdb;
		return $wpdb->_real_escape( $s );
	}

	private static function lower( $s ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $s, 'UTF-8' ) : strtolower( $s );
	}

	private static function len( $s ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $s, 'UTF-8' ) : strlen( $s );
	}

	/* ------------------------------------------------------------------ input */

	/**
	 * Term id of one URL value of a facet: its slug (what the URLs carry, e.g. ?category=bags),
	 * or a term id (the filter script's API calls, the page state, older links). URLs pass
	 * $slug_first so a numeric slug such as size "42" means that size, not term 42.
	 *
	 * @param array  $f          Facet meta.
	 * @param string $v          Value.
	 * @param bool   $slug_first Try the slug before the id.
	 * @return int 0 when unknown.
	 */
	public static function term_id( array $f, $v, $slug_first = false ) {
		static $slugs = array();
		$v = strtolower( trim( rawurldecode( (string) $v ) ) );
		if ( '' === $v ) {
			return 0;
		}
		$key = $f['param'];
		if ( ! isset( $slugs[ $key ] ) ) {
			$slugs[ $key ] = array();
			foreach ( (array) $f['terms'] as $id => $t ) {
				if ( isset( $t['s'] ) ) {
					$slugs[ $key ][ strtolower( rawurldecode( (string) $t['s'] ) ) ] = (int) $id;
				}
			}
		}
		$id    = (int) $v;
		$by_id = ( (string) $id === $v && isset( $f['terms'][ $id ] ) ) ? $id : 0;
		if ( $by_id && ! $slug_first ) {
			return $by_id;
		}
		return $slugs[ $key ][ $v ] ?? $by_id;
	}

	/**
	 * Normalise request parameters. Unknown facets and term ids are dropped.
	 */
	public static function parse( array $g ) {
		$meta = self::meta();
		$q    = isset( $g['q'] ) ? (string) $g['q'] : ( isset( $g['s'] ) ? (string) $g['s'] : '' );
		$q    = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $q ) ) );
		$q    = function_exists( 'mb_substr' ) ? mb_substr( $q, 0, 80, 'UTF-8' ) : substr( $q, 0, 80 );

		$filters = array();
		foreach ( (array) ( $meta['facets'] ?? array() ) as $tax => $f ) {
			$param = $f['param'];
			if ( ! isset( $g[ $param ] ) || '' === $g[ $param ] ) {
				continue;
			}
			$ids = array();
			foreach ( explode( ',', (string) $g[ $param ] ) as $v ) {
				$id = self::term_id( $f, $v );
				if ( $id ) {
					$ids[ $id ] = $id;
				}
			}
			if ( $ids ) {
				$ids = array_values( $ids );
				sort( $ids );
				// Any facet may hold several terms (matched with OR); a block's "Selection" setting
				// decides whether visitors pick one or several. The meta's multi flag is only that default.
				$filters[ $tax ] = array_slice( $ids, 0, 30 );
			}
		}

		$num  = function ( $k ) use ( $g ) {
			return isset( $g[ $k ] ) && '' !== $g[ $k ] && is_numeric( $g[ $k ] ) ? max( 0, (float) $g[ $k ] ) : null;
		};
		if ( isset( $g['sort'] ) && 'price' === $g['sort'] ) {
			$g['sort'] = 'price-asc'; // Old name.
		}
		$sort = isset( $g['sort'] ) && in_array( $g['sort'], self::SORTS, true ) ? $g['sort'] : ( '' !== $q ? 'relevance' : 'popular' );
		if ( 'relevance' === $sort && '' === $q ) {
			$sort = 'popular';
		}
		$per = isset( $g['per'] ) ? (int) $g['per'] : 24;

		return array(
			'mode'    => ( isset( $g['mode'] ) && 'suggest' === $g['mode'] ) ? 'suggest' : 'search',
			'q'       => $q,
			'filters' => $filters,
			'min'     => $num( 'min' ),
			'max'     => $num( 'max' ),
			'stock'   => ! empty( $g['stock'] ) ? 1 : 0,
			'sale'    => ! empty( $g['sale'] ) ? 1 : 0,
			'rating'  => isset( $g['rating'] ) ? max( 0, min( 4, (int) $g['rating'] ) ) : 0,
			'sort'    => $sort,
			'page'    => isset( $g['pg'] ) ? max( 1, min( 400, (int) $g['pg'] ) ) : 1,
			'per'     => max( 1, min( 60, $per ) ),
			'facets'  => ! isset( $g['facets'] ) || '0' !== (string) $g['facets'],
		);
	}

	/* ------------------------------------------------------------------ run */

	public static function run( array $g ) {
		$t0   = microtime( true );
		global $wpdb;
		if ( ! self::index_ready() ) {
			return array( 'ok' => false, 'error' => 'Index not built yet. Rebuild it on ShelfGrid → Product Filters.' );
		}
		$p   = self::parse( $g );
		$key = md5( self::option( 'shelfgrid_pf_ver' ) . '|' . json_encode( $p ) );
		$hit = empty( $g['nc'] ) ? self::cache_get( $key ) : null; // nc=1: skip the cache read (the home page speed test).
		if ( $hit ) {
			$hit['cached'] = true;
			$hit['ms']     = round( ( microtime( true ) - $t0 ) * 1000, 1 );
			return $hit;
		}

		// A missing table or a failed query must not look like "0 products": report it, so a fallback can answer.
		$quiet            = $wpdb->suppress_errors( true );
		$wpdb->last_error = '';
		$out              = 'suggest' === $p['mode'] ? self::suggest( $p ) : self::search( $p );
		$error            = $wpdb->last_error;
		$wpdb->suppress_errors( $quiet );
		if ( '' !== $error ) {
			return array( 'ok' => false, 'error' => 'Index query failed' );
		}

		$out['ok']     = true;
		$out['cached'] = false;
		$out['ms']     = round( ( microtime( true ) - $t0 ) * 1000, 1 );
		self::cache_set( $key, $out, '' === $p['q'] ? 3600 : 300 ); // Browsing states change slowly; searches refresh faster.
		return $out;
	}

	/* ------------------------------------------------------------------ text */

	/**
	 * Keyword condition.
	 * Words of 3+ letters become "+word*" in one FULLTEXT MATCH (the index does the work);
	 * shorter words (xl, 4k, tv) are below innodb_ft_min_token_size, so they narrow with LIKE.
	 * Something that looks like a SKU is tried as an indexed prefix first.
	 *
	 * @return array{0:string[],1:string} [conditions, relevance expression or '']
	 */
	public static function text_conditions( $q ) {
		global $wpdb;
		if ( '' === $q ) {
			return array( array(), '' );
		}
		$s = self::table( 'search' );

		if ( preg_match( '/^[A-Za-z]{2,6}-[A-Za-z0-9-]{1,30}$/', $q ) || ( preg_match( '/\d/', $q ) && preg_match( '/^[A-Za-z0-9-]{4,40}$/', $q ) && preg_match( '/[A-Za-z]/', $q ) && strpos( $q, '-' ) !== false ) ) {
			$like = self::esc( $wpdb->esc_like( strtoupper( $q ) ) ) . '%';
			if ( $wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM %i WHERE sku LIKE %s LIMIT 1', $s, $wpdb->esc_like( strtoupper( $q ) ) . '%' ) ) ) {
				return array( array( "s.sku LIKE '$like'" ), '' );
			}
		}

		$words = preg_split( '/[^\p{L}\p{N}]+/u', self::lower( $q ), -1, PREG_SPLIT_NO_EMPTY );
		$long  = array();
		$short = array();
		foreach ( array_slice( $words, 0, 8 ) as $w ) {
			if ( in_array( $w, self::STOPWORDS, true ) ) {
				continue;
			}
			if ( self::len( $w ) >= self::MIN_TOKEN ) {
				$long[] = '+' . $w . '*';
			} else {
				$short[] = $w;
			}
		}

		$conds = array();
		$score = '';
		if ( $long ) {
			$against = self::esc( implode( ' ', $long ) );
			$conds[] = "MATCH(s.title, s.keywords) AGAINST('$against' IN BOOLEAN MODE)";
			$score   = "MATCH(s.title, s.keywords) AGAINST('$against' IN BOOLEAN MODE)";
		}
		foreach ( $short as $w ) {
			// Word-start match in the title: "xl" finds "XL" but not "XXL"; "sh" (still typing) finds "Shoes".
			$conds[] = "s.title REGEXP '" . self::esc( '\\b' . preg_quote( $w, '' ) ) . "'";
		}
		if ( ! $conds ) {
			$conds[] = '0 = 1';
		}
		return array( $conds, $score );
	}

	/* ------------------------------------------------------------------ search */

	public static function build_where( array $p ) {
		$f = self::table( 'filter' );
		list( $base, $score ) = self::text_conditions( $p['q'] );

		if ( null !== $p['min'] ) {
			$base[] = 's.price >= ' . (float) $p['min'];
		}
		if ( null !== $p['max'] && $p['max'] > 0 ) {
			$base[] = 's.price <= ' . (float) $p['max'];
		}
		if ( $p['stock'] ) {
			$base[] = 's.in_stock = 1';
		}
		if ( ! empty( $p['sale'] ) ) {
			$base[] = 's.on_sale = 1';
		}
		if ( $p['rating'] ) {
			$base[] = 's.rating >= ' . (int) $p['rating'];
		}

		$facet = array();
		foreach ( $p['filters'] as $tax => $ids ) {
			$facet[ $tax ] = "s.product_id IN (SELECT product_id FROM `$f` WHERE facet = '" . self::esc( $tax ) . "' AND term_id IN (" . implode( ',', array_map( 'intval', $ids ) ) . '))';
		}
		return array( $base, $facet, $score );
	}

	private static function order_by( $sort, $score ) {
		switch ( $sort ) {
			case 'price-asc':
				return 's.price ASC, s.product_id DESC';
			case 'price-desc':
				return 's.price DESC, s.product_id DESC';
			case 'newest':
				return 's.created DESC';
			case 'rating':
				return 's.rating DESC, s.review_count DESC';
			case 'relevance':
				return $score ? "$score DESC, s.total_sales DESC" : 's.total_sales DESC';
			default:
				return 's.total_sales DESC';
		}
	}

	public static function search( array $p ) {
		global $wpdb;
		$s    = self::table( 'search' );
		$f    = self::table( 'filter' );
		$meta = self::meta();

		list( $base, $facet, $score ) = self::build_where( $p );
		$all   = array_merge( $base, array_values( $facet ) );
		$where = $all ? 'WHERE ' . implode( ' AND ', $all ) : '';

		// Unselected facets share one matched set; a selected facet is counted without its own
		// filter, so its other terms still show what picking them (too) would give.
		$shared = array();
		$own    = array();
		if ( $p['facets'] ) {
			foreach ( $meta['facets'] as $tax => $fm ) {
				if ( isset( $facet[ $tax ] ) ) {
					$own[] = $tax;
				} else {
					$shared[] = $tax;
				}
			}
		}

		$timing = array();
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $where, ORDER BY and LIMIT are built by parse() / text_conditions() / order_by() from whitelisted columns, (int) casts and esc()-escaped values.
		$t      = microtime( true );
		if ( ! $all ) {
			$total = (int) ( $meta['total'] ?? 0 );
		} elseif ( $shared ) {
			$total = self::materialize( $all ); // The matched ids, kept for the facet counts below.
		} else {
			$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$s` s $where" );
		}
		$timing['count'] = round( ( microtime( true ) - $t ) * 1000, 1 );

		$t      = microtime( true );
		$offset = ( $p['page'] - 1 ) * $p['per'];
		$items  = array();
		if ( $total > $offset ) {
			$rows = $wpdb->get_results(
				"SELECT s.product_id, s.title, s.sku, s.slug, s.thumb, s.cat_id, s.brand_id, s.color_id, s.price, s.regular_price, s.on_sale, s.in_stock, s.rating, s.review_count
				FROM `$s` s $where ORDER BY " . self::order_by( $p['sort'], $score ) . ' LIMIT ' . (int) $offset . ', ' . (int) $p['per'],
				ARRAY_N
			);
			// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
			foreach ( (array) $rows as $r ) {
				$items[] = array(
					'id'  => (int) $r[0],
					't'   => $r[1],
					'sku' => $r[2],
					's'   => $r[3],
					'th'  => $r[4],
					'c'   => (int) $r[5],
					'b'   => (int) $r[6],
					'k'   => (int) $r[7],
					'p'   => (float) $r[8],
					'rp'  => (float) $r[9],
					'os'  => (int) $r[10],
					'st'  => (int) $r[11],
					'r'   => (float) $r[12],
					'rc'  => (int) $r[13],
				);
			}
		}
		$timing['items'] = round( ( microtime( true ) - $t ) * 1000, 1 );

		$facets = array();
		if ( $p['facets'] ) {
			$t = microtime( true );
			if ( $shared ) {
				$facets = $all ? self::count_materialized( $shared ) : self::precomputed( $shared );
			}
			foreach ( $own as $tax ) {
				$conds = $base;
				foreach ( $facet as $ftax => $sql ) {
					if ( $ftax !== $tax ) {
						$conds[] = $sql;
					}
				}
				if ( $conds ) {
					self::materialize( $conds );
					$facets += self::count_materialized( array( $tax ) );
				} else {
					$facets += self::precomputed( array( $tax ) );
				}
			}
			$timing['facets'] = round( ( microtime( true ) - $t ) * 1000, 1 );
		}

		return array(
			'q'      => $p['q'],
			'total'  => $total,
			'page'   => $p['page'],
			'per'    => $p['per'],
			'pages'  => (int) ceil( $total / $p['per'] ),
			'sort'   => $p['sort'],
			'items'  => $items,
			'facets' => (object) $facets,
			'timing' => $timing,
		);
	}

	/**
	 * Put the matching product ids in a per-connection MEMORY table, so the facet
	 * counts read them once instead of re-running the search per facet.
	 *
	 * @return int Rows matched.
	 */
	private static function materialize( array $conds ) {
		global $wpdb;
		static $session = false;
		if ( ! $session ) {
			// 500k ids need ~25 MB in a MEMORY table; the default 16 MB cap would spill to disk.
			$wpdb->query( 'SET SESSION max_heap_table_size = 268435456, SESSION tmp_table_size = 268435456' );
			$session = true;
		}
		$s = self::table( 'search' );
		$wpdb->query( 'DROP TEMPORARY TABLE IF EXISTS shelfgrid_pf_m' );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $conds come from text_conditions() / parse(): whitelisted columns, (int) casts, esc()-escaped values.
		$wpdb->query( "CREATE TEMPORARY TABLE shelfgrid_pf_m (product_id BIGINT UNSIGNED NOT NULL, PRIMARY KEY (product_id)) ENGINE=MEMORY SELECT s.product_id FROM `$s` s WHERE " . implode( ' AND ', $conds ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM shelfgrid_pf_m' );
	}

	/** Counts per facet term over the materialized ids: one pass over the (product_id, facet, term_id) index. */
	private static function count_materialized( array $taxes ) {
		global $wpdb;
		$f   = self::table( 'filter' );
		$out = array();
		foreach ( $taxes as $tax ) {
			$out[ $tax ] = array();
		}
		$rows = $taxes ? $wpdb->get_results(
			$wpdb->prepare(
				'SELECT f.facet, f.term_id, COUNT(*) FROM shelfgrid_pf_m m STRAIGHT_JOIN %i f ON f.product_id = m.product_id WHERE f.facet IN (' . implode( ',', array_fill( 0, count( $taxes ), '%s' ) ) . ') GROUP BY f.facet, f.term_id',
				array_merge( array( $f ), array_values( $taxes ) )
			),
			ARRAY_N
		) : array();
		foreach ( (array) $rows as $r ) {
			$out[ $r[0] ][ (int) $r[1] ] = (int) $r[2];
		}
		return array_map(
			function ( $c ) {
				return (object) $c;
			},
			$out
		);
	}

	/** Unfiltered counts, stored in the meta at build time. */
	private static function precomputed( array $taxes ) {
		$meta = self::meta();
		$out  = array();
		foreach ( $taxes as $tax ) {
			$out[ $tax ] = (object) ( $meta['facets'][ $tax ]['counts'] ?? array() );
		}
		return $out;
	}

	/* ------------------------------------------------------------------ suggest */

	/** Autocomplete: up to 6 products + matching category/brand names. */
	public static function suggest( array $p ) {
		$meta  = self::meta();
		$terms = array();
		$needle = self::lower( $p['q'] );
		if ( self::len( $needle ) >= 2 ) {
			foreach ( array( 'product_cat', 'product_brand' ) as $tax ) {
				foreach ( (array) ( $meta['facets'][ $tax ]['terms'] ?? array() ) as $id => $t ) {
					$name = self::lower( $t['n'] );
					$pos  = strpos( $name, $needle );
					if ( false !== $pos && ( 0 === $pos || ' ' === $name[ $pos - 1 ] ) ) {
						$terms[] = array(
							'tax' => $tax,
							'id'  => (int) $id,
							'n'   => $t['n'],
							'c'   => (int) ( $meta['facets'][ $tax ]['counts'][ $id ] ?? 0 ),
						);
					}
				}
			}
			usort(
				$terms,
				function ( $a, $b ) {
					return $b['c'] <=> $a['c'];
				}
			);
			$terms = array_slice( $terms, 0, 4 );
		}

		$p['per']    = 6;
		$p['page']   = 1;
		$p['facets'] = false;
		if ( 'popular' === $p['sort'] && '' !== $p['q'] ) {
			$p['sort'] = 'relevance';
		}
		$res          = '' === $p['q'] ? array( 'items' => array(), 'total' => 0, 'timing' => array() ) : self::search( $p );
		$res['terms'] = $terms;
		$res['q']     = $p['q'];
		unset( $res['facets'] );
		return $res;
	}

	/* ------------------------------------------------------------------ ids for \WP_Query */

	/** Product ids for a keyword, best match first (used by the admin product search). */
	public static function ids_for( $q, $limit = 2000 ) {
		global $wpdb;
		list( $conds, $score ) = self::text_conditions( trim( (string) $q ) );
		if ( ! $conds ) {
			return array();
		}
		$s = self::table( 'search' );
		return array_map(
			'intval',
			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $conds and $score come from text_conditions(): esc()-escaped values.
			$wpdb->get_col( "SELECT s.product_id FROM `$s` s WHERE " . implode( ' AND ', $conds ) . ' ORDER BY ' . ( $score ? "$score DESC" : 's.total_sales DESC' ) . ' LIMIT ' . (int) $limit )
			// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		);
	}

	/* ------------------------------------------------------------------ cache */

	private static function cache_get( $key ) {
		global $wpdb;
		$c = self::table( 'cache' );
		$v = $wpdb->get_var( $wpdb->prepare( 'SELECT v FROM %i WHERE k = %s AND exp > %d', $c, $key, time() ) );
		return $v ? json_decode( $v, true ) : null;
	}

	private static function cache_set( $key, $value, $ttl ) {
		global $wpdb;
		$c = self::table( 'cache' );
		$wpdb->query( $wpdb->prepare( 'REPLACE INTO %i (k, v, exp) VALUES (%s, %s, %d)', $c, $key, json_encode( $value ), time() + $ttl ) );
		if ( 1 === random_int( 1, 200 ) ) { // wp_rand() is pluggable: not loaded under SHORTINIT.
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE exp < %d', $c, time() ) );
		}
	}
}
