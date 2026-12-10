<?php
/**
 * WooCommerce fallback: answers with \WP_Query + wc_get_product() when the index
 * can't (not built yet, tables missing, a query error), and in "live" mode loads
 * every product card through wc_get_product() so price, stock, name and image
 * always match WooCommerce, even between index updates.
 *
 * Runs only inside full WordPress (REST route shelfgrid/v1/pf-search and the first page
 * render); the SHORTINIT endpoint api.php can't load WooCommerce, so when it
 * fails the browser retries this route.
 *
 * ShelfGrid → Product Filters → "Product data":
 *   index    Index only. Fastest; search is unavailable while the index is broken.
 *   fallback Index; WooCommerce when the index can't answer. (default)
 *   live     Index finds and counts, wc_get_product() fills each card. ~10–40 ms more per page.
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID_PF;

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- bulk term and price lookups for the filter fallback; WP_Query has no equivalent for one-pass facet counts. Results feed the cached facet meta.
defined( 'ABSPATH' ) || exit;

class Woo {

	const OPTION = 'shelfgrid_pf_source';

	/** Above this many matches the filter counts come from the term totals instead of the matched set. */
	const COUNT_LIMIT = 20000;

	public static function modes() {
		return array(
			'index'    => __( 'Index only (fastest)', 'shelfgrid' ),
			'fallback' => __( 'Index, fall back to WooCommerce (wc_get_product) when the index is unavailable', 'shelfgrid' ),
			'live'     => __( 'Index for search and filters, live product data from wc_get_product on every card', 'shelfgrid' ),
		);
	}

	public static function mode() {
		$m = (string) get_option( self::OPTION, 'fallback' );
		return isset( self::modes()[ $m ] ) ? $m : 'fallback';
	}

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		if ( 'index' !== self::mode() ) {
			// No index meta yet: describe the filters from WooCommerce's own terms so the page still works.
			Query::$meta_fallback = array( __CLASS__, 'meta' );
		}
	}

	public static function routes() {
		register_rest_route(
			'shelfgrid/v1',
			'/pf-search',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function ( \WP_REST_Request $r ) {
					$out = self::run( $r->get_query_params() );
					$res = new \WP_REST_Response( $out, empty( $out['ok'] ) ? 503 : 200 );
					$res->header( 'Cache-Control', 'public, max-age=30' );
					$res->header( 'X-Robots-Tag', 'noindex' );
					return $res;
				},
			)
		);
	}

	public static function endpoint() {
		return rest_url( 'shelfgrid/v1/pf-search' );
	}

	/* ------------------------------------------------------------ entry point */

	/** Index first; WooCommerce when the mode says so. Same response shape either way. */
	public static function run( array $g ) {
		$t0   = microtime( true );
		$mode = self::mode();
		$out  = Query::run( $g );

		if ( ! empty( $out['ok'] ) ) {
			$out['source'] = 'index';
			if ( 'live' === $mode && ! empty( $out['items'] ) ) {
				$t             = microtime( true );
				$out['items']  = self::hydrate( $out['items'] );
				$out['source'] = 'index+woocommerce';
				$out['timing']['live'] = round( ( microtime( true ) - $t ) * 1000, 1 );
				$out['ms']     = round( ( microtime( true ) - $t0 ) * 1000, 1 );
			}
			return $out;
		}
		if ( 'index' === $mode ) {
			return $out;
		}

		$p   = Query::parse( $g );
		$res = 'suggest' === $p['mode'] ? self::suggest( $p ) : self::search( $p );

		$res['ok']       = true;
		$res['cached']   = false;
		$res['source']   = 'woocommerce';
		$res['fallback'] = (string) ( $out['error'] ?? 'Index unavailable' );
		$res['ms']       = round( ( microtime( true ) - $t0 ) * 1000, 1 );
		return $res;
	}

	/* ------------------------------------------------------------ products */

	/** One card in the index's item shape, from wc_get_product(). */
	public static function item( \WC_Product $p ) {
		$id    = $p->get_id();
		$terms = function ( $tax ) use ( $id ) {
			$t = get_the_terms( $id, $tax );
			return $t && ! is_wp_error( $t ) ? $t : array();
		};
		// Deepest category, the same one the index shows.
		$cat  = 0;
		$deep = -1;
		foreach ( $terms( 'product_cat' ) as $t ) {
			$d = count( get_ancestors( $t->term_id, 'product_cat', 'taxonomy' ) );
			if ( $d > $deep ) {
				$deep = $d;
				$cat  = $t->term_id;
			}
		}
		$brand = $terms( 'product_brand' );
		$color = taxonomy_exists( 'pa_color' ) ? $terms( 'pa_color' ) : array();

		if ( $p->is_type( 'variable' ) ) {
			$price   = (float) $p->get_variation_price( 'min', true );
			$regular = (float) $p->get_variation_regular_price( 'min', true );
		} else {
			$price   = (float) wc_get_price_to_display( $p );
			$reg_raw = $p->get_regular_price();
			$regular = '' === $reg_raw ? $price : (float) wc_get_price_to_display( $p, array( 'price' => $reg_raw ) );
		}
		$img = $p->get_image_id() ? (string) wp_get_attachment_image_url( $p->get_image_id(), 'woocommerce_thumbnail' ) : '';

		return array(
			'id'  => $id,
			't'   => html_entity_decode( $p->get_name(), ENT_QUOTES, 'UTF-8' ),
			'sku' => (string) $p->get_sku(),
			's'   => $p->get_slug(),
			'u'   => $p->get_permalink(),
			'th'  => $img,
			'c'   => (int) $cat,
			'b'   => $brand ? (int) $brand[0]->term_id : 0,
			'k'   => $color ? (int) $color[0]->term_id : 0,
			'p'   => $price,
			'rp'  => max( $regular, $price ),
			'os'  => $p->is_on_sale() ? 1 : 0,
			'st'  => $p->is_in_stock() ? 1 : 0,
			'r'   => round( (float) $p->get_average_rating(), 1 ),
			'rc'  => (int) $p->get_rating_count(),
		);
	}

	/** Replace index rows with live data; products no longer visible are dropped. */
	public static function hydrate( array $items ) {
		$ids = array_map( 'intval', wp_list_pluck( $items, 'id' ) );
		_prime_post_caches( $ids, true, true );
		$out = array();
		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			if ( $p && 'publish' === $p->get_status() && $p->is_visible() ) {
				$out[] = self::item( $p );
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------ search */

	/** \WP_Query args for the parsed state (filters, keyword, catalog visibility). */
	public static function query_args( array $p ) {
		$args = array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'fields'              => 'ids',
			'ignore_sticky_posts' => true,
			'suppress_filters'    => false,
			'shelfgrid_pf'       => $p,
			'tax_query'           => array( 'relation' => 'AND' ), // phpcs:ignore WordPress.DB.SlowDBQuery
		);
		if ( '' !== $p['q'] ) {
			$args['s'] = $p['q'];
		}
		if ( ! empty( $p['sale'] ) ) {
			$args['post__in'] = array_merge( array( 0 ), wc_get_product_ids_on_sale() );
		}
		foreach ( $p['filters'] as $tax => $ids ) {
			$args['tax_query'][] = array(
				'taxonomy'         => $tax,
				'field'            => 'term_id',
				'terms'            => $ids,
				'include_children' => 'product_cat' === $tax,
			);
		}
		$hide = array( '' !== $p['q'] ? 'exclude-from-search' : 'exclude-from-catalog' );
		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$hide[] = 'outofstock';
		}
		$args['tax_query'][] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'slug',
			'terms'    => $hide,
			'operator' => 'NOT IN',
		);
		return $args;
	}

	/** Price / stock / rating / order through WooCommerce's product lookup table (one indexed join). */
	public static function clauses( $c, $q ) {
		$p = $q->get( 'shelfgrid_pf' );
		if ( ! $p ) {
			return $c;
		}
		global $wpdb;
		$l           = $wpdb->wc_product_meta_lookup;
		$c['join']  .= " LEFT JOIN {$l} sgpf_l ON sgpf_l.product_id = {$wpdb->posts}.ID";
		if ( null !== $p['min'] ) {
			$c['where'] .= $wpdb->prepare( ' AND sgpf_l.max_price >= %f', $p['min'] );
		}
		if ( null !== $p['max'] && $p['max'] > 0 ) {
			$c['where'] .= $wpdb->prepare( ' AND sgpf_l.min_price <= %f', $p['max'] );
		}
		if ( $p['stock'] ) {
			$c['where'] .= " AND sgpf_l.stock_status = 'instock'";
		}
		if ( $p['rating'] ) {
			$c['where'] .= $wpdb->prepare( ' AND sgpf_l.average_rating >= %d', $p['rating'] );
		}
		if ( 'ids_only' === $q->get( 'shelfgrid_pf_count' ) ) {
			return $c;
		}
		$id = "{$wpdb->posts}.ID DESC";
		switch ( $p['sort'] ) {
			case 'price-asc':
				$c['orderby'] = "sgpf_l.min_price ASC, $id";
				break;
			case 'price-desc':
				$c['orderby'] = "sgpf_l.max_price DESC, $id";
				break;
			case 'newest':
				$c['orderby'] = "{$wpdb->posts}.post_date DESC, $id";
				break;
			case 'rating':
				$c['orderby'] = "sgpf_l.average_rating DESC, sgpf_l.rating_count DESC, $id";
				break;
			case 'popular':
				$c['orderby'] = "sgpf_l.total_sales DESC, $id";
				break;
			// 'relevance': WordPress's own search order.
		}
		return $c;
	}

	public static function search( array $p ) {
		$timing = array();
		$t      = microtime( true );
		add_filter( 'posts_clauses', array( __CLASS__, 'clauses' ), 10, 2 );

		$q = new \WP_Query(
			self::query_args( $p ) + array(
				'posts_per_page' => $p['per'],
				'paged'          => $p['page'],
			)
		);
		$total           = (int) $q->found_posts;
		$timing['count'] = round( ( microtime( true ) - $t ) * 1000, 1 );

		$t = microtime( true );
		_prime_post_caches( $q->posts, true, true );
		$items = array();
		foreach ( $q->posts as $id ) {
			$product = wc_get_product( $id );
			if ( $product ) {
				$items[] = self::item( $product );
			}
		}
		$timing['items'] = round( ( microtime( true ) - $t ) * 1000, 1 );

		$facets = array();
		if ( $p['facets'] ) {
			$t                = microtime( true );
			$facets           = self::counts( $p, $total );
			$timing['facets'] = round( ( microtime( true ) - $t ) * 1000, 1 );
		}
		remove_filter( 'posts_clauses', array( __CLASS__, 'clauses' ), 10 );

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
	 * Filter counts over the matched products (categories include their parents).
	 * Large result sets use the store-wide term totals instead: still a usable menu, not exact.
	 */
	private static function counts( array $p, $total ) {
		global $wpdb;
		$meta    = Query::meta();
		$facets  = (array) ( $meta['facets'] ?? array() );
		$is_all  = '' === $p['q'] && ! $p['filters'] && null === $p['min'] && null === $p['max'] && ! $p['stock'] && empty( $p['sale'] ) && ! $p['rating'];
		$out     = array();
		if ( $is_all || $total > self::COUNT_LIMIT || ! $total ) {
			foreach ( $facets as $tax => $f ) {
				$out[ $tax ] = $total ? (object) ( $f['counts'] ?? array() ) : (object) array();
			}
			return $out;
		}

		$ids = ( new \WP_Query(
			self::query_args( $p ) + array(
				'posts_per_page' => self::COUNT_LIMIT,
				'no_found_rows'  => true,
				'orderby'        => 'none',
				'shelfgrid_pf_count'     => 'ids_only',
			)
		) )->posts;
		$taxes = array_keys( $facets );
		if ( ! $ids || ! $taxes ) {
			return $out;
		}
		$ids  = array_map( 'intval', $ids );
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT tr.object_id, tt.taxonomy, tt.term_id FROM {$wpdb->term_relationships} tr
				JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
				WHERE tr.object_id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')
				AND tt.taxonomy IN (' . implode( ',', array_fill( 0, count( $taxes ), '%s' ) ) . ')',
				array_merge( $ids, $taxes )
			),
			ARRAY_N
		);
		$seen = array();
		foreach ( (array) $rows as $r ) {
			list( $pid, $tax, $tid ) = array( (int) $r[0], $r[1], (int) $r[2] );
			$chain = array( $tid );
			if ( 'product_cat' === $tax ) {
				$guard = 0;
				$cur   = $tid;
				while ( ! empty( $facets[ $tax ]['terms'][ $cur ]['p'] ) && $guard++ < 10 ) {
					$cur     = (int) $facets[ $tax ]['terms'][ $cur ]['p'];
					$chain[] = $cur;
				}
			}
			foreach ( $chain as $term ) {
				if ( ! isset( $seen[ $tax ][ $term ][ $pid ] ) ) {
					$seen[ $tax ][ $term ][ $pid ] = true;
					$out[ $tax ][ $term ]          = ( $out[ $tax ][ $term ] ?? 0 ) + 1;
				}
			}
		}
		foreach ( $taxes as $tax ) {
			$out[ $tax ] = (object) ( $out[ $tax ] ?? array() );
		}
		return $out;
	}

	/** Autocomplete: 6 products + matching category / brand names. */
	public static function suggest( array $p ) {
		$terms = array();
		if ( strlen( $p['q'] ) >= 2 ) {
			foreach ( array( 'product_cat', 'product_brand' ) as $tax ) {
				if ( ! taxonomy_exists( $tax ) ) {
					continue;
				}
				foreach ( get_terms( array( 'taxonomy' => $tax, 'name__like' => $p['q'], 'number' => 8, 'orderby' => 'count', 'order' => 'DESC', 'hide_empty' => true ) ) as $t ) {
					$terms[] = array( 'tax' => $tax, 'id' => $t->term_id, 'n' => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ), 'c' => (int) $t->count );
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
		$res          = '' === $p['q'] ? array( 'items' => array(), 'total' => 0, 'timing' => array() ) : self::search( $p );
		$res['terms'] = $terms;
		$res['q']     = $p['q'];
		unset( $res['facets'] );
		return $res;
	}

	/* ------------------------------------------------------------ meta */

	/**
	 * Filter labels, terms and store-wide counts from WooCommerce itself, in the
	 * shelfgrid_pf_meta shape; used while the index has never been built. Cached 1 hour.
	 */
	public static function meta() {
		if ( ! taxonomy_exists( 'product_cat' ) ) {
			return array(); // WooCommerce registers its taxonomies on init (priority 5): too early.
		}
		$cached = get_transient( 'shelfgrid_pf_wc_meta' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		global $wpdb;
		$facets = array();
		foreach ( Indexer::facet_taxonomies() as $tax ) {
			if ( 'product_cat' === $tax ) {
				list( $label, $param ) = array( __( 'Category', 'shelfgrid' ), 'category' );
			} elseif ( 'product_brand' === $tax ) {
				list( $label, $param ) = array( __( 'Brand', 'shelfgrid' ), 'brand' );
			} else {
				$label = wc_attribute_label( $tax );
				$param = preg_replace( '/^pa_/', '', $tax );
				if ( in_array( $param, array( 'q', 's', 'pcat', 'category', 'brand', 'min', 'max', 'stock', 'sale', 'rating', 'sort', 'pg', 'per', 'mode', 'facets', 'p', 'page', 'cat', 'm', 'name', 'year', 'order', 'orderby', 'b' ), true ) ) {
					$param = 'a_' . $param;
				}
			}
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT t.term_id, t.name, t.slug, tt.parent, tt.count,
						(SELECT meta_value FROM {$wpdb->termmeta} WHERE term_id = t.term_id AND meta_key = 'order' LIMIT 1) ord,
						(SELECT meta_value FROM {$wpdb->termmeta} WHERE term_id = t.term_id AND meta_key = 'shelfgrid_swatch_color' LIMIT 1) hex,
						(SELECT meta_value FROM {$wpdb->termmeta} WHERE term_id = t.term_id AND meta_key = 'shelfgrid_swatch_image' LIMIT 1) icon
					FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id
					WHERE tt.taxonomy = %s ORDER BY ord + 0, t.name",
					$tax
				)
			);
			$terms  = array();
			$counts = array();
			foreach ( $rows as $r ) {
				$id = (int) $r->term_id;
				$t  = array( 'n' => html_entity_decode( $r->name, ENT_QUOTES, 'UTF-8' ), 's' => $r->slug );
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
				$terms[ $id ]  = $t;
				$counts[ $id ] = (int) $r->count;
			}
			if ( 'product_cat' === $tax ) {
				// Term counts are per assigned term; add each category's count to its parents.
				$own = $counts;
				foreach ( $own as $id => $n ) {
					$cur   = $id;
					$guard = 0;
					while ( ! empty( $terms[ $cur ]['p'] ) && $guard++ < 10 ) {
						$cur = $terms[ $cur ]['p'];
						if ( isset( $counts[ $cur ] ) ) {
							$counts[ $cur ] += $n;
						}
					}
				}
			}
			$counts = array_filter( $counts );
			if ( ! $terms ) {
				continue;
			}
			$facets[ $tax ] = array(
				'label'  => $label,
				'param'  => $param,
				'multi'  => 'product_cat' !== $tax,
				'type'   => 'product_cat' === $tax ? 'tree' : ( array_filter( array_column( $terms, 'hex' ) ) || array_filter( array_column( $terms, 'img' ) ) ? 'swatch' : 'list' ),
				'terms'  => $terms,
				'counts' => (object) $counts,
				'order'  => array_keys( $terms ),
			);
		}
		$range = $wpdb->get_row( "SELECT MIN(min_price) lo, MAX(max_price) hi FROM {$wpdb->wc_product_meta_lookup}" );
		$meta  = array(
			'facets'   => $facets,
			'total'    => (int) ( wp_count_posts( 'product' )->publish ?? 0 ),
			'price'    => array( 'min' => floor( (float) ( $range->lo ?? 0 ) ), 'max' => ceil( (float) ( $range->hi ?? 0 ) ) ),
			'built'    => 0,
			'fallback' => true,
		);
		if ( $facets ) {
			set_transient( 'shelfgrid_pf_wc_meta', $meta, HOUR_IN_SECONDS );
		}
		return $meta;
	}
}
