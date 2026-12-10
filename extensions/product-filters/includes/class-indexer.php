<?php
/**
 * Builds index rows straight from SQL (no \WC_Product objects), so 500k products
 * index in minutes. A full rebuild fills shadow tables and swaps them in with one
 * atomic RENAME, so search keeps working during the rebuild.
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID_PF;

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- the product index lives in its own tables (CREATE, bulk REPLACE, RENAME on rebuild); no core API covers them and the data is cached as the index itself.
defined( 'ABSPATH' ) || exit;

class Indexer {

	const BATCH = 2000;

	private static $cat_anc   = null;
	private static $names     = null;
	private static $hidden_tt = null;

	public static function reset_caches() {
		self::$cat_anc   = null;
		self::$names     = null;
		self::$hidden_tt = null;
	}

	/** product_cat, product_brand and every global attribute (pa_*). */
	public static function facet_taxonomies() {
		$tax = array( 'product_cat', 'product_brand' );
		if ( function_exists( 'wc_get_attribute_taxonomy_names' ) ) {
			$tax = array_merge( $tax, wc_get_attribute_taxonomy_names() );
		}
		return array_values( array_filter( $tax, 'taxonomy_exists' ) );
	}

	private static function cat_ancestors() {
		global $wpdb;
		if ( null === self::$cat_anc ) {
			$parent = array();
			foreach ( $wpdb->get_results( "SELECT term_id, parent FROM {$wpdb->term_taxonomy} WHERE taxonomy = 'product_cat'" ) as $r ) {
				$parent[ (int) $r->term_id ] = (int) $r->parent;
			}
			self::$cat_anc = array();
			foreach ( $parent as $id => $p ) {
				$a     = array();
				$guard = 0;
				while ( $p && isset( $parent[ $p ] ) && $guard++ < 20 ) {
					$a[] = $p;
					$p   = $parent[ $p ];
				}
				self::$cat_anc[ $id ] = $a;
			}
		}
		return self::$cat_anc;
	}

	private static function term_names() {
		global $wpdb;
		if ( null === self::$names ) {
			self::$names = array();
			$taxes       = self::facet_taxonomies();
			$rows        = $taxes ? $wpdb->get_results(
				$wpdb->prepare(
					"SELECT t.term_id, t.name FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id WHERE tt.taxonomy IN (" . implode( ',', array_fill( 0, count( $taxes ), '%s' ) ) . ')',
					$taxes
				)
			) : array();
			foreach ( $rows as $r ) {
				self::$names[ (int) $r->term_id ] = html_entity_decode( $r->name, ENT_QUOTES, 'UTF-8' );
			}
		}
		return self::$names;
	}

	/** term_taxonomy ids of product_visibility "exclude-from-catalog" + "exclude-from-search". */
	private static function hidden_tt() {
		global $wpdb;
		if ( null === self::$hidden_tt ) {
			self::$hidden_tt = array_map(
				'intval',
				$wpdb->get_col( "SELECT tt.term_taxonomy_id FROM {$wpdb->term_taxonomy} tt JOIN {$wpdb->terms} t ON t.term_id = tt.term_id WHERE tt.taxonomy = 'product_visibility' AND t.slug IN ('exclude-from-catalog','exclude-from-search')" )
			);
		}
		return self::$hidden_tt;
	}

	/**
	 * Build rows for a set of product ids.
	 *
	 * @return array{search: array, filter: array, gone: int[]}
	 */
	public static function build_rows( array $ids ) {
		global $wpdb;
		$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
		$out = array( 'search' => array(), 'filter' => array(), 'gone' => array() );
		if ( ! $ids ) {
			return $out;
		}
		$posts = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_title, post_name, post_date FROM {$wpdb->posts} WHERE ID IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ") AND post_type = 'product' AND post_status = 'publish'",
				$ids
			),
			OBJECT_K
		);

		$look = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT product_id, sku, min_price, onsale, stock_status, average_rating, rating_count, total_sales FROM %i WHERE product_id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')',
				array_merge( array( $wpdb->prefix . 'wc_product_meta_lookup' ), $ids )
			),
			OBJECT_K
		);

		$meta  = array();
		$metas = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ") AND meta_key IN ('_thumbnail_id','_regular_price')",
				$ids
			)
		);
		foreach ( $metas as $m ) {
			$meta[ (int) $m->post_id ][ $m->meta_key ] = $m->meta_value;
		}

		$terms  = array();
		$hidden = array();
		$htt    = self::hidden_tt();
		$taxes  = array_merge( self::facet_taxonomies(), array( 'product_visibility' ) );
		$rows   = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT tr.object_id, tt.taxonomy, tt.term_id, tt.term_taxonomy_id FROM {$wpdb->term_relationships} tr
				JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
				WHERE tr.object_id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') AND tt.taxonomy IN (' . implode( ',', array_fill( 0, count( $taxes ), '%s' ) ) . ')',
				array_merge( $ids, $taxes )
			),
			ARRAY_N
		);
		foreach ( $rows as $r ) {
			if ( 'product_visibility' === $r[1] ) {
				if ( in_array( (int) $r[3], $htt, true ) ) {
					$hidden[ (int) $r[0] ] = ( $hidden[ (int) $r[0] ] ?? 0 ) + 1;
				}
				continue;
			}
			$terms[ (int) $r[0] ][ $r[1] ][] = (int) $r[2];
		}

		$anc   = self::cat_ancestors();
		$names = self::term_names();
		$color_tax = taxonomy_exists( 'pa_color' ) ? 'pa_color' : '';

		foreach ( $ids as $id ) {
			// Not published, or catalog visibility "hidden" (both exclude terms).
			if ( ! isset( $posts[ $id ] ) || ( $hidden[ $id ] ?? 0 ) >= 2 ) {
				$out['gone'][] = $id;
				continue;
			}
			$p  = $posts[ $id ];
			$l  = $look[ $id ] ?? null;
			$tx = $terms[ $id ] ?? array();

			$keywords = array();
			$cats     = $tx['product_cat'] ?? array();
			$leaf     = 0;
			$all_cats = array();
			foreach ( $cats as $c ) {
				$all_cats[ $c ] = $c;
				if ( ! $leaf || count( $anc[ $c ] ?? array() ) > count( $anc[ $leaf ] ?? array() ) ) {
					$leaf = $c;
				}
				foreach ( $anc[ $c ] ?? array() as $a ) {
					$all_cats[ $a ] = $a;
				}
			}
			$tx['product_cat'] = array_values( $all_cats );

			foreach ( $tx as $tax => $tids ) {
				foreach ( array_unique( $tids ) as $tid ) {
					$out['filter'][] = array( $tax, $tid, $id );
					if ( isset( $names[ $tid ] ) ) {
						$keywords[ $names[ $tid ] ] = 1;
					}
				}
			}

			$thumb = '';
			if ( ! empty( $meta[ $id ]['_thumbnail_id'] ) ) {
				$thumb = (string) wp_get_attachment_image_url( (int) $meta[ $id ]['_thumbnail_id'], 'woocommerce_thumbnail' );
				$thumb = preg_replace( '#^https?://[^/]+#', '', $thumb ); // Root-relative: smaller and host-independent.
			}

			$price   = $l ? (float) $l->min_price : 0.0;
			$regular = isset( $meta[ $id ]['_regular_price'] ) && '' !== $meta[ $id ]['_regular_price'] ? (float) $meta[ $id ]['_regular_price'] : $price;

			$out['search'][] = array(
				'product_id'    => $id,
				'title'         => mb_substr( html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ), 0, 255 ),
				'keywords'      => mb_substr( implode( ' ', array_keys( $keywords ) ), 0, 600 ),
				'sku'           => $l ? strtoupper( (string) $l->sku ) : '',
				'slug'          => $p->post_name,
				'thumb'         => mb_substr( $thumb, 0, 255 ),
				'cat_id'        => $leaf,
				'brand_id'      => (int) ( $tx['product_brand'][0] ?? 0 ),
				'color_id'      => $color_tax ? (int) ( $tx[ $color_tax ][0] ?? 0 ) : 0,
				'price'         => $price,
				'regular_price' => max( $regular, $price ),
				'on_sale'       => $l ? (int) $l->onsale : 0,
				'in_stock'      => ( ! $l || 'outofstock' !== $l->stock_status ) ? 1 : 0,
				'rating'        => $l ? (float) $l->average_rating : 0,
				'review_count'  => $l ? (int) $l->rating_count : 0,
				'total_sales'   => $l ? (int) $l->total_sales : 0,
				'created'       => $p->post_date,
			);
		}
		return $out;
	}

	/**
	 * Write rows. $replace = false skips the deletes (fresh shadow tables).
	 */
	public static function write( array $rows, $search_table, $filter_table, $replace = true ) {
		global $wpdb;
		if ( $replace ) {
			$drop = array_merge( $rows['gone'], array_column( $rows['search'], 'product_id' ) );
			if ( $drop ) {
				$drop = array_map( 'intval', $drop );
				$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE product_id IN (' . implode( ',', array_fill( 0, count( $drop ), '%d' ) ) . ')', array_merge( array( $filter_table ), $drop ) ) );
				if ( $rows['gone'] ) {
					$gone = array_map( 'intval', $rows['gone'] );
					$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE product_id IN (' . implode( ',', array_fill( 0, count( $gone ), '%d' ) ) . ')', array_merge( array( $search_table ), $gone ) ) );
				}
			}
		}

		foreach ( array_chunk( $rows['search'], 1000 ) as $chunk ) {
			$args = array( $search_table );
			foreach ( $chunk as $r ) {
				array_push(
					$args,
					(int) $r['product_id'],
					$r['title'],
					$r['keywords'],
					$r['sku'],
					$r['slug'],
					$r['thumb'],
					(int) $r['cat_id'],
					(int) $r['brand_id'],
					(int) $r['color_id'],
					number_format( (float) $r['price'], 4, '.', '' ),
					number_format( (float) $r['regular_price'], 4, '.', '' ),
					(int) $r['on_sale'],
					(int) $r['in_stock'],
					number_format( (float) $r['rating'], 2, '.', '' ),
					(int) $r['review_count'],
					(int) $r['total_sales'],
					$r['created']
				);
			}
			$wpdb->query(
				// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- one placeholder group per row, built with array_fill().
				$wpdb->prepare(
					'REPLACE INTO %i (product_id,title,keywords,sku,slug,thumb,cat_id,brand_id,color_id,price,regular_price,on_sale,in_stock,rating,review_count,total_sales,created) VALUES '
					. implode( ',', array_fill( 0, count( $chunk ), '(%d,%s,%s,%s,%s,%s,%d,%d,%d,%s,%s,%d,%d,%s,%d,%d,%s)' ) ),
					$args
				)
			);
		}

		foreach ( array_chunk( $rows['filter'], 5000 ) as $chunk ) {
			$args = array( $filter_table );
			foreach ( $chunk as $r ) {
				array_push( $args, $r[0], (int) $r[1], (int) $r[2] );
			}
			$wpdb->query(
				// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- one placeholder group per row, built with array_fill().
				$wpdb->prepare(
					'INSERT IGNORE INTO %i (facet,term_id,product_id) VALUES ' . implode( ',', array_fill( 0, count( $chunk ), '(%s,%d,%d)' ) ),
					$args
				)
			);
		}
	}

	/** Re-index some products in the live tables (save / delete hooks). */
	public static function index_ids( array $ids ) {
		self::write( self::build_rows( $ids ), Schema::t( 'search' ), Schema::t( 'filter' ) );
	}

	public static function delete_ids( array $ids ) {
		global $wpdb;
		$ids = array_map( 'intval', $ids );
		if ( ! $ids ) {
			return;
		}
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE product_id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( array( Schema::t( 'search' ) ), $ids ) ) );
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE product_id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( array( Schema::t( 'filter' ) ), $ids ) ) );
	}

	/* ------------------------------------------------------------ full rebuild */

	public static function rebuild_start() {
		global $wpdb;
		self::reset_caches();
		$s = Schema::t( 'search_new' );
		$f = Schema::t( 'filter_new' );
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i, %i', $s, $f ) );
		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- CREATE TABLE built by Schema from fixed column definitions and the $wpdb->prefix table name; no input.
		$wpdb->query( Schema::search_sql( $s, false ) ); // FULLTEXT added after the bulk load: much faster.
		$wpdb->query( Schema::filter_sql( $f ) );
		// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish'" );
	}

	/** Index the next batch after $last_id. Returns the new last id, or 0 when done. */
	public static function rebuild_batch( $last_id, $batch = self::BATCH ) {
		global $wpdb;
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish' AND ID > %d ORDER BY ID LIMIT %d", $last_id, $batch ) );
		if ( ! $ids ) {
			return 0;
		}
		self::write( self::build_rows( $ids ), Schema::t( 'search_new' ), Schema::t( 'filter_new' ), false );
		if ( function_exists( 'wp_cache_flush_runtime' ) ) {
			wp_cache_flush_runtime();
		}
		return (int) end( $ids );
	}

	public static function rebuild_finish() {
		global $wpdb;
		$s     = Schema::t( 'search' );
		$f     = Schema::t( 'filter' );
		$s_new = Schema::t( 'search_new' );
		$f_new = Schema::t( 'filter_new' );
		$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD FULLTEXT KEY ft (title, keywords)', $s_new ) );
		$wpdb->query( $wpdb->prepare( 'CREATE TABLE IF NOT EXISTS %i LIKE %i', $s, $s_new ) );
		$wpdb->query( $wpdb->prepare( 'CREATE TABLE IF NOT EXISTS %i LIKE %i', $f, $f_new ) );
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i, %i', $s . '_old', $f . '_old' ) );
		$wpdb->query( $wpdb->prepare( 'RENAME TABLE %i TO %i, %i TO %i, %i TO %i, %i TO %i', $s, $s . '_old', $s_new, $s, $f, $f . '_old', $f_new, $f ) );
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i, %i', $s . '_old', $f . '_old' ) );
		$wpdb->query( $wpdb->prepare( 'ANALYZE TABLE %i, %i', $s, $f ) ); // Fresh statistics so the optimizer picks the right index.
		self::build_meta();
		update_option( 'shelfgrid_pf_last_build', time(), false );
		Schema::bump();
	}

	public static function rebuild_all( $progress = null ) {
		$total = self::rebuild_start();
		$last  = 0;
		$done  = 0;
		while ( ( $next = self::rebuild_batch( $last ) ) ) {
			$done += self::BATCH;
			$last  = $next;
			if ( $progress ) {
				call_user_func( $progress, min( $done, $total ), $total );
			}
		}
		self::rebuild_finish();
		return $total;
	}

	/* ------------------------------------------------------------ facet meta */

	/**
	 * Labels, term names, unfiltered counts, price range and total, stored as JSON in
	 * the shelfgrid_pf_meta option. The endpoint reads it with one SELECT; the page embeds it.
	 */
	public static function build_meta() {
		global $wpdb;
		self::reset_caches();
		$f = Schema::t( 'filter' );
		$s = Schema::t( 'search' );

		$counts = array();
		foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT facet, term_id, COUNT(*) n FROM %i GROUP BY facet, term_id', $f ), ARRAY_N ) as $r ) {
			$counts[ $r[0] ][ (int) $r[1] ] = (int) $r[2];
		}

		$facets = array();
		foreach ( self::facet_taxonomies() as $tax ) {
			$tobj = get_taxonomy( $tax );
			if ( 'product_cat' === $tax ) {
				$label = __( 'Category', 'shelfgrid' );
				$param = 'category';
			} elseif ( 'product_brand' === $tax ) {
				$label = __( 'Brand', 'shelfgrid' );
				$param = 'brand';
			} else {
				$label = wc_attribute_label( $tax );
				$param = preg_replace( '/^pa_/', '', $tax );
				if ( in_array( $param, array( 'q', 's', 'pcat', 'category', 'brand', 'min', 'max', 'stock', 'sale', 'rating', 'sort', 'pg', 'per', 'mode', 'facets', 'p', 'page', 'cat', 'm', 'name', 'year', 'order', 'orderby', 'b' ), true ) ) {
					$param = 'a_' . $param;
				}
			}
			$rows  = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT t.term_id, t.name, t.slug, tt.parent,
						(SELECT meta_value FROM {$wpdb->termmeta} WHERE term_id = t.term_id AND meta_key = 'order' LIMIT 1) ord,
						(SELECT meta_value FROM {$wpdb->termmeta} WHERE term_id = t.term_id AND meta_key = 'shelfgrid_swatch_color' LIMIT 1) hex,
						(SELECT meta_value FROM {$wpdb->termmeta} WHERE term_id = t.term_id AND meta_key = 'shelfgrid_swatch_image' LIMIT 1) icon
					FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id
					WHERE tt.taxonomy = %s ORDER BY ord + 0, t.name",
					$tax
				)
			);
			$terms = array();
			foreach ( $rows as $r ) {
				if ( 'product_cat' === $tax && 'uncategorized' === $r->slug && empty( $counts[ $tax ][ (int) $r->term_id ] ) ) {
					continue;
				}
				$t = array(
					'n' => html_entity_decode( $r->name, ENT_QUOTES, 'UTF-8' ),
					's' => $r->slug,
				);
				if ( (int) $r->parent ) {
					$t['p'] = (int) $r->parent;
				}
				if ( $r->hex ) {
					$t['hex'] = $r->hex;
				}
				if ( $r->icon ) {
					$img = wp_get_attachment_image_url( (int) $r->icon, 'thumbnail' );
					if ( $img ) {
						$t['img'] = $img;
					}
				}
				$terms[ (int) $r->term_id ] = $t;
			}
			if ( ! $terms ) {
				continue;
			}
			$facets[ $tax ] = array(
				'label'  => $label,
				'param'  => $param,
				'multi'  => 'product_cat' !== $tax,
				'type'   => 'product_cat' === $tax ? 'tree' : ( array_filter( array_column( $terms, 'hex' ) ) || array_filter( array_column( $terms, 'img' ) ) ? 'swatch' : 'list' ),
				'terms'  => $terms,
				'counts' => (object) ( $counts[ $tax ] ?? array() ),
				'order'  => array_keys( $terms ),
			);
			unset( $tobj );
		}

		$range = $wpdb->get_row( $wpdb->prepare( 'SELECT COUNT(*) n, MIN(price) lo, MAX(price) hi FROM %i', $s ) );
		$meta  = array(
			'facets' => $facets,
			'total'  => (int) $range->n,
			'price'  => array( 'min' => floor( (float) $range->lo ), 'max' => ceil( (float) $range->hi ) ),
			'built'  => time(),
		);
		update_option( 'shelfgrid_pf_meta', wp_json_encode( $meta ), false );
		return $meta;
	}
}
