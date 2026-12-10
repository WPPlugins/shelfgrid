<?php
/**
 * Front end of the Product Filters: the filter state of the page, the first result (so every
 * filter block and the Filtered Products block render real counts and products without a
 * request), the config for assets/js/product-filters.js, and WooCommerce's own product archive
 * following the same URL parameters when the page has no Filtered Products block.
 *
 * URL parameters: q, min, max, stock, sale, rating, sort, pg, and one per filter (pcat, brand,
 * color, size … from the index meta), comma-separated term ids.
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID_PF;

defined( 'ABSPATH' ) || exit;

class Frontend {

	const SCRIPT = 'shelfgrid-pf';
	const STYLE  = 'shelfgrid-pf';

	/** Fixed keys besides the filter params. */
	const KEYS = [ 'q', 'min', 'max', 'stock', 'sale', 'rating', 'sort', 'pg' ];

	/** @var array<string,array> Results by request, for the blocks of one page. */
	private static $runs = [];

	/** @var bool Config printed. */
	private static $config = false;

	public static function init() {
		add_action( 'init', [ __CLASS__, 'register_assets' ] );
		add_action( 'pre_get_posts', [ __CLASS__, 'main_query' ] );
		add_filter( 'shelfgrid/product_query_args', [ __CLASS__, 'follow_query' ], 10, 2 );
		add_filter( 'render_block', [ __CLASS__, 'follow_marker' ], 10, 2 );
	}

	/**
	 * ShelfGrid product blocks (Product Spotlight, Product Grid …) with "Follow Product Filters"
	 * on: their own query narrowed by the filter parameters, like main_query() does for the shop.
	 *
	 * @param array $args WP_Query args of the block.
	 * @param array $s    Block settings.
	 * @return array
	 */
	public static function follow_query( $args, $s ) {
		// A block follows the filters when its switch is on, or when a Product Filter block
		// refreshes it over AJAX (Kit_Ajax request with pf set).
		$ajax = class_exists( \SHELFGRID\Kit_Ajax::class ) && ! empty( \SHELFGRID\Kit_Ajax::$request['pf'] );
		if ( ( 'yes' !== ( $s['pf_follow'] ?? '' ) && ! $ajax ) || 'yes' === ( $s['theme_builder'] ?? '' ) || \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			return $args;
		}
		$state = self::state();
		if ( ! $state ) {
			return $args;
		}
		$p = Query::parse( $state );
		if ( ! isset( $state['sort'] ) ) {
			$p['sort'] = ''; // Keep the block's own order.
		} else {
			unset( $args['meta_key'] ); // The filter's sort replaces the block's ORDER BY.
			$args['orderby'] = [ 'ID' => 'DESC' ];
		}
		$f   = Woo::query_args( $p );
		$tax = (array) ( $args['tax_query'] ?? [] );
		foreach ( $f['tax_query'] as $k => $clause ) {
			if ( 'relation' !== $k && 'product_visibility' !== ( $clause['taxonomy'] ?? '' ) ) {
				$tax[] = $clause;
			}
		}
		$args['tax_query'] = $tax; // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( isset( $f['post__in'] ) ) {
			$args['post__in'] = isset( $args['post__in'] ) ? array_merge( [ 0 ], array_intersect( $args['post__in'], $f['post__in'] ) ) : $f['post__in'];
		}
		if ( '' !== $p['q'] ) {
			$args['s'] = $p['q'];
		}
		$args['shelfgrid_pf']     = $p;
		$args['suppress_filters'] = false;
		add_filter( 'posts_clauses', [ Woo::class, 'clauses' ], 10, 2 );
		return $args;
	}

	/**
	 * A hidden marker before a block that follows the filters: product-filters.js then reloads this
	 * page on a filter change instead of sending shoppers to the shop.
	 */
	public static function follow_marker( $html, $block ) {
		if ( is_admin() || 'yes' !== ( $block['attrs']['pf_follow'] ?? '' ) || 0 !== strpos( (string) $block['blockName'], 'shelfgrid/' ) ) {
			return $html;
		}
		return '<span data-sgpf-follow hidden></span>' . $html;
	}

	public static function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_PF_URL . 'assets/css/product-filters.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION . '.' . filemtime( SHELFGRID_PF_PATH . 'assets/css/product-filters.css' ) );
		wp_register_script( self::SCRIPT, SHELFGRID_PF_URL . 'assets/js/product-filters.js', [], SHELFGRID_VERSION . '.' . filemtime( SHELFGRID_PF_PATH . 'assets/js/product-filters.js' ), [ 'in_footer' => true, 'strategy' => 'defer' ] );
	}

	/** @return array<string,array> Facets of the index meta (or WooCommerce's terms before the first build). */
	public static function facets() {
		$meta = Query::meta();
		return (array) ( $meta['facets'] ?? [] );
	}

	/** @return string[] Every parameter the filters use. */
	public static function keys() {
		$keys = self::KEYS;
		foreach ( self::facets() as $f ) {
			$keys[] = $f['param'];
		}
		return $keys;
	}

	/**
	 * The archive's own term (shop category, brand or attribute page), always applied.
	 *
	 * @return array<string,string> param => term id.
	 */
	public static function base() {
		if ( is_admin() || ! ( is_tax() || is_category() ) ) {
			return [];
		}
		$term   = get_queried_object();
		$facets = self::facets();
		if ( $term instanceof \WP_Term && isset( $facets[ $term->taxonomy ] ) ) {
			return [ $facets[ $term->taxonomy ]['param'] => (string) $term->term_id ];
		}
		return [];
	}

	/** @return array<string,string> Filter state from the query string (without the archive base). */
	public static function state() {
		$state = [];
		$get   = $_GET; // phpcs:ignore WordPress.Security.NonceVerification
		// A card-kit AJAX page (Load more, AJAX numbers …): the filters are in the visitor's page URL.
		if ( class_exists( \SHELFGRID\Kit_Ajax::class ) && ! empty( \SHELFGRID\Kit_Ajax::$request['url'] ) ) {
			$get = [];
			wp_parse_str( (string) wp_parse_url( \SHELFGRID\Kit_Ajax::$request['url'], PHP_URL_QUERY ), $get );
			$get = wp_slash( $get );
		}
		$facets = [];
		foreach ( self::facets() as $tax => $f ) {
			$facets[ $f['param'] ] = $f;
		}
		// Links made before the category parameter was renamed.
		if ( isset( $get['pcat'] ) && ! isset( $get['category'] ) ) {
			$get['category'] = $get['pcat'];
		}
		foreach ( self::keys() as $k ) {
			if ( isset( $get[ $k ] ) && '' !== $get[ $k ] && is_scalar( $get[ $k ] ) ) {
				$state[ $k ] = sanitize_text_field( wp_unslash( $get[ $k ] ) );
				// URLs carry term slugs (?category=bags); the state, the blocks and the script use ids.
				if ( isset( $facets[ $k ] ) ) {
					$ids = [];
					foreach ( explode( ',', $state[ $k ] ) as $v ) {
						$id = Query::term_id( $facets[ $k ], $v, true );
						if ( $id ) {
							$ids[ $id ] = $id;
						}
					}
					if ( $ids ) {
						$state[ $k ] = implode( ',', $ids );
					} else {
						unset( $state[ $k ] );
					}
				}
			}
		}
		if ( ! isset( $state['q'] ) && is_search() && '' !== get_search_query( false ) ) {
			$state['q'] = get_search_query( false );
		}
		return $state;
	}

	/**
	 * Result for the page's state plus $extra (per, sort …), memoised per request.
	 *
	 * @param array $extra Extra API parameters.
	 * @return array
	 */
	public static function run( array $extra = [] ) {
		$params = array_merge( self::state(), self::base(), $extra );
		$key    = md5( wp_json_encode( $params ) );
		if ( ! isset( self::$runs[ $key ] ) ) {
			self::$runs[ $key ] = Woo::run( $params );
		}
		return self::$runs[ $key ];
	}

	/** @return array<string,array<int,int>> Term counts for the page (the first result with counts). */
	public static function counts() {
		$r   = self::run();
		$out = [];
		foreach ( (array) ( $r['facets'] ?? [] ) as $tax => $c ) {
			$out[ $tax ] = array_map( 'intval', (array) $c );
		}
		return $out;
	}

	/** @return int[] Selected term ids of a filter param. */
	public static function selected( $param ) {
		$all = array_merge( self::state(), self::base() );
		return array_values( array_filter( array_map( 'intval', explode( ',', (string) ( $all[ $param ] ?? '' ) ) ) ) );
	}

	/** @return array<string,string> Default chip texts (the Active Filters block's Chip Labels). %s = the value. */
	public static function chip_labels() {
		return [
			/* translators: %s: search words */
			'search' => __( 'Search: %s', 'shelfgrid' ),
			'price'  => __( 'Price', 'shelfgrid' ),
			/* translators: %s: stars */
			'rating' => __( '%s★ & up', 'shelfgrid' ),
			'stock'  => __( 'In stock', 'shelfgrid' ),
			'sale'   => __( 'On sale', 'shelfgrid' ),
		];
	}

	/**
	 * Chips for the Active Filters block: label + the state patch that removes it. Mirrors
	 * chips() in product-filters.js. The archive's own term is not a chip (it can't be removed).
	 *
	 * @param array $labels The block's chip texts (chip_labels() keys).
	 * @return array<int,array{0:string,1:array}>
	 */
	public static function chips( array $labels = [] ) {
		$l     = array_merge( self::chip_labels(), array_filter( $labels, 'strlen' ) );
		$state = self::state();
		$out   = [];
		if ( ! empty( $state['q'] ) ) {
			$out[] = [ sprintf( $l['search'], $state['q'] ), [ 'q' => '' ] ];
		}
		foreach ( self::facets() as $f ) {
			$ids = array_filter( explode( ',', (string) ( $state[ $f['param'] ] ?? '' ) ) );
			foreach ( $ids as $id ) {
				if ( empty( $f['terms'][ (int) $id ] ) ) {
					continue;
				}
				$rest  = implode( ',', array_diff( $ids, [ $id ] ) );
				$out[] = [ $f['label'] . ': ' . $f['terms'][ (int) $id ]['n'], [ $f['param'] => $rest ] ];
			}
		}
		if ( ! empty( $state['min'] ) || ! empty( $state['max'] ) ) {
			$range = (array) ( Query::meta()['price'] ?? [] );
			$out[] = [ $l['price'] . ': ' . self::money( $state['min'] ?? ( $range['min'] ?? 0 ) ) . ' – ' . self::money( $state['max'] ?? ( $range['max'] ?? 0 ) ), [ 'min' => '', 'max' => '' ] ];
		}
		if ( ! empty( $state['rating'] ) ) {
			$out[] = [ sprintf( $l['rating'], (int) $state['rating'] ), [ 'rating' => '' ] ];
		}
		if ( ! empty( $state['stock'] ) ) {
			$out[] = [ $l['stock'], [ 'stock' => '' ] ];
		}
		if ( ! empty( $state['sale'] ) ) {
			$out[] = [ $l['sale'], [ 'sale' => '' ] ];
		}
		return $out;
	}

	/** Price with the store's currency format, as plain text. */
	public static function money( $amount ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( (float) $amount ) ), ENT_QUOTES, 'UTF-8' );
	}

	/** Product URL from an index row (or WooCommerce's own when the row carries it). */
	public static function product_url( array $item ) {
		if ( ! empty( $item['u'] ) ) {
			return $item['u'];
		}
		$perma = function_exists( 'wc_get_permalink_structure' ) ? wc_get_permalink_structure() : [ 'product_rewrite_slug' => 'product' ];
		if ( ! get_option( 'permalink_structure' ) ) {
			return add_query_arg( 'product', $item['s'], home_url( '/' ) );
		}
		return home_url( user_trailingslashit( trim( $perma['product_rewrite_slug'], '/' ) . '/' . $item['s'] ) );
	}

	/** Where filter clicks go when the page has no Filtered Products block. */
	public static function target() {
		if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
			return strtok( (string) get_pagenum_link( 1, false ), '?' );
		}
		$page = (int) Settings::get( 'results_page' );
		if ( $page && 'publish' === get_post_status( $page ) ) {
			return get_permalink( $page );
		}
		return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	}

	/** Enqueue the script, style and (once) the config. Called by every filter block. */
	public static function enqueue() {
		wp_enqueue_style( self::STYLE );
		if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			return;
		}
		wp_enqueue_script( self::SCRIPT );
		if ( self::$config ) {
			return;
		}
		self::$config = true;
		$mode         = Woo::mode();
		$perma        = function_exists( 'wc_get_permalink_structure' ) ? wc_get_permalink_structure() : [ 'product_rewrite_slug' => 'product' ];
		$facets       = [];
		foreach ( self::facets() as $tax => $f ) {
			$terms = [];
			foreach ( (array) $f['terms'] as $id => $t ) {
				$terms[ $id ] = [ 'n' => $t['n'], 's' => rawurldecode( (string) ( $t['s'] ?? $id ) ) ];
				if ( ! empty( $t['p'] ) ) {
					$terms[ $id ]['p'] = (int) $t['p']; // Parent: the Buttons filter's sub-category row.
				}
			}
			$facets[ $tax ] = [
				'label' => $f['label'],
				'param' => $f['param'],
				'multi' => ! empty( $f['multi'] ),
				'terms' => $terms,
			];
		}
		$cfg = [
			// Live data needs WooCommerce, which the SHORTINIT endpoint can't load; so does a store with no index yet.
			'api'         => 'live' === $mode || ( 'fallback' === $mode && ! Query::index_ready() ) ? Woo::endpoint() : SHELFGRID_PF_URL . 'api.php',
			'fallbackApi' => 'index' === $mode ? '' : Woo::endpoint(),
			'blog'        => get_current_blog_id(),
			'keys'        => self::keys(),
			'state'       => (object) self::state(),
			'base'        => (object) self::base(),
			'target'      => self::target(),
			'facets'      => $facets,
			'productUrl'  => get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( trim( $perma['product_rewrite_slug'], '/' ) . '/%s' ) ) : add_query_arg( 'product', '%s', home_url( '/' ) ),
			'currency'    => [
				'symbol' => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
				'pos'    => get_option( 'woocommerce_currency_pos', 'left' ),
				'dec'    => wc_get_price_decimals(),
			],
			'kitApi'      => esc_url_raw( rest_url( 'shelfgrid/v1/kit-page' ) ),
			'scrollTop'   => (bool) Settings::get( 'scroll_top' ),
			'drawerClose' => (bool) Settings::get( 'drawer_close' ),
			'i18n'        => self::chip_labels() + [
				'clear'   => __( 'Clear all', 'shelfgrid' ),
				'oos'     => __( 'Out of stock', 'shelfgrid' ),
				'unavail' => __( 'Filtering is unavailable right now.', 'shelfgrid' ),
			],
		];
		wp_add_inline_script( self::SCRIPT, 'window.shelfgridPF=' . wp_json_encode( $cfg ) . ';', 'before' );
	}

	/**
	 * Shop and product archives follow the filter parameters too, so filter blocks work with any
	 * product grid that lists the main query (WooCommerce's loop, Theme Builder archive grids).
	 *
	 * @param \WP_Query $q Query.
	 */
	public static function main_query( $q ) {
		if ( is_admin() || ! $q->is_main_query() || $q->is_feed() || ! Settings::get( 'shop_follow' ) ) {
			return;
		}
		$is_listing = $q->is_post_type_archive( 'product' ) || $q->is_tax( get_object_taxonomies( 'product' ) ) || ( $q->is_search() && 'product' === $q->get( 'post_type' ) )
			|| ( function_exists( 'wc_get_page_id' ) && $q->is_page() && (int) $q->get( 'page_id' ) === wc_get_page_id( 'shop' ) );
		if ( ! $is_listing ) {
			return;
		}
		$state = self::state();
		if ( ! $state ) {
			return;
		}
		$p = Query::parse( $state );
		if ( ! isset( $state['sort'] ) ) {
			$p['sort'] = ''; // Keep WooCommerce's own order.
		}
		$args = Woo::query_args( $p );
		$tax  = (array) $q->get( 'tax_query' );
		foreach ( $args['tax_query'] as $k => $clause ) {
			if ( 'relation' !== $k && 'product_visibility' !== ( $clause['taxonomy'] ?? '' ) ) {
				$tax[] = $clause;
			}
		}
		$q->set( 'tax_query', $tax );
		if ( isset( $args['post__in'] ) ) {
			$q->set( 'post__in', $args['post__in'] );
		}
		if ( '' !== $p['q'] && ! $q->get( 's' ) ) {
			$q->set( 's', $p['q'] );
		}
		$q->set( 'shelfgrid_pf', $p );
		add_filter( 'posts_clauses', [ Woo::class, 'clauses' ], 10, 2 );
	}
}
