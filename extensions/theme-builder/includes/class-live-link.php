<?php
/**
 * "View on site" for a Theme Builder template: a real page its display conditions send to it,
 * as opposed to the template's own permalink (the template previewed on its preview product).
 *
 *   candidates  pages each include row points at (its specific items first, else recent ones)
 *   winner      every template of the same type is scored on a candidate with the same rules
 *               and specificity as the front end (Conditions::evaluate_context), ties to the
 *               newest; the first candidate this template wins is the link. So "All products"
 *               links to a product no more specific template has claimed.
 *   drafts      an inactive template competes as if it were published, so the link shows where
 *               it would display once published.
 *
 * Used by the list screen's row actions and the edit screen's Preview box.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Theme_Builder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Live_Link {

	const PER_RULE = 20;

	/** @var array type => template ids (published, newest first). */
	private static $rivals = [];

	/**
	 * A page the template displays on, or null when its conditions reach none.
	 *
	 * @param int $template_id Template.
	 * @return array|null [ url, label ]
	 */
	public static function get( $template_id ) {
		$type = Theme_Builder::type_of( $template_id );
		$rows = Conditions::sanitize( get_post_meta( $template_id, Theme_Builder::META_COND, true ) );
		if ( ! $type || ! $rows ) {
			return null;
		}
		$seen = [];
		foreach ( $rows as $row ) {
			if ( 'include' !== $row['type'] ) {
				continue;
			}
			foreach ( self::candidates( $row['name'], $row['ids'] ) as $ctx ) {
				$key = wp_json_encode( $ctx );
				if ( isset( $seen[ $key ] ) ) {
					continue;
				}
				$seen[ $key ] = true;
				if ( self::applies( $type, $ctx ) && self::winner( $type, $template_id, $ctx ) === (int) $template_id ) {
					$link = self::describe( $ctx );
					if ( $link ) {
						return $link;
					}
				}
			}
		}
		return null;
	}

	/** Is the location in play on this page at all? Mirrors Theme_Builder::location_applies(). */
	private static function applies( $type, array $ctx ) {
		$kind            = $ctx['kind'];
		$product_page    = 'post' === $kind && 'product' === get_post_type( $ctx['id'] );
		$product_archive = in_array( $kind, [ 'shop', 'product_search' ], true ) || ( 'term' === $kind && in_array( $ctx['tax'], get_object_taxonomies( 'product' ), true ) );
		switch ( $type ) {
			case 'single':
				return ( 'post' === $kind || 'not_found' === $kind ) && ! $product_page;
			case 'archive':
				return in_array( $kind, [ 'term', 'search', 'author', 'date', 'cptarchive', 'blog' ], true ) && ! $product_archive;
			case 'single_product':
				return $product_page;
			case 'product_archive':
				return $product_archive;
		}
		return true;
	}

	/** Template of $type that would display on the page; $self competes even as a draft. */
	private static function winner( $type, $self, array $ctx ) {
		if ( ! isset( self::$rivals[ $type ] ) ) {
			self::$rivals[ $type ] = array_map(
				'intval',
				get_posts(
					[
						'post_type'   => Theme_Builder::CPT,
						'post_status' => 'publish',
						'numberposts' => -1,
						'fields'      => 'ids',
						'orderby'     => 'date',
						'order'       => 'DESC',
						'meta_key'    => Theme_Builder::META_TYPE, // phpcs:ignore WordPress.DB.SlowDBQuery
						'meta_value'  => $type, // phpcs:ignore WordPress.DB.SlowDBQuery
					]
				)
			);
		}
		$ids = self::$rivals[ $type ];
		if ( ! in_array( (int) $self, $ids, true ) ) {
			$ids[] = (int) $self;
			usort(
				$ids,
				function ( $a, $b ) {
					return strcmp( get_post_field( 'post_date', $b ), get_post_field( 'post_date', $a ) );
				}
			);
		}
		$best  = -1;
		$found = 0;
		foreach ( $ids as $id ) {
			$score = Conditions::evaluate_context( Conditions::sanitize( get_post_meta( $id, Theme_Builder::META_COND, true ) ), $ctx );
			if ( $score > $best ) {
				$best  = $score;
				$found = $id;
			}
		}
		return $found;
	}

	/* ---- Candidates ---- */

	private static function posts( array $args ) {
		return array_map(
			function ( $id ) {
				return [ 'kind' => 'post', 'id' => (int) $id ];
			},
			get_posts( $args + [ 'post_status' => 'publish', 'numberposts' => self::PER_RULE, 'fields' => 'ids', 'orderby' => 'date', 'order' => 'DESC' ] )
		);
	}

	private static function terms( $tax, array $ids ) {
		$terms = get_terms( [ 'taxonomy' => $tax, 'include' => $ids, 'hide_empty' => ! $ids, 'number' => $ids ? 0 : self::PER_RULE, 'fields' => 'ids' ] );
		return is_wp_error( $terms ) ? [] : array_map(
			function ( $id ) use ( $tax ) {
				return [ 'kind' => 'term', 'tax' => $tax, 'id' => (int) $id ];
			},
			$terms
		);
	}

	private static function front() {
		$page = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
		return $page ? [ 'kind' => 'post', 'id' => $page, 'front' => true ] : [ 'kind' => 'blog', 'front' => true ];
	}

	private static function page( $which ) {
		$id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( $which ) : 0;
		return $id > 0 ? [ [ 'kind' => 'post', 'id' => $id ] ] : [];
	}

	/** Products for a wc_get_products() query. */
	private static function products( array $args ) {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return [];
		}
		$ids = wc_get_products( $args + [ 'status' => 'publish', 'limit' => self::PER_RULE, 'return' => 'ids' ] );
		return self::posts( [ 'post_type' => 'product', 'post__in' => $ids ? $ids : [ 0 ] ] );
	}

	/**
	 * Pages one include rule points at.
	 *
	 * @param string $name Rule.
	 * @param int[]  $ids  Specific items.
	 * @return array[] Contexts.
	 */
	private static function candidates( $name, array $ids ) {
		list( $rule, $sub ) = array_pad( explode( ':', $name, 2 ), 2, '' );
		$woo                = function_exists( 'wc_get_page_id' );
		switch ( $rule ) {
			case 'general':
				return array_merge( [ self::front() ], self::posts( [ 'post_type' => [ 'post', 'page' ] ] ), self::posts( [ 'post_type' => 'product' ] ), $woo ? [ [ 'kind' => 'shop' ] ] : [] );
			case 'singular':
				if ( '' !== $sub ) {
					return self::posts( [ 'post_type' => $sub ] + ( $ids ? [ 'post__in' => $ids, 'orderby' => 'post__in' ] : [] ) );
				}
				return self::posts( [ 'post_type' => [ 'post', 'page' ] ] );
			case 'front_page':
				return [ self::front() ];
			case 'not_found':
				return [ [ 'kind' => 'not_found' ] ];
			case 'in_tax':
				$tax = get_taxonomy( $sub );
				if ( ! $tax ) {
					return [];
				}
				$query = [ 'taxonomy' => $sub ] + ( $ids ? [ 'terms' => $ids ] : [ 'operator' => 'EXISTS' ] );
				return self::posts( [ 'post_type' => $tax->object_type, 'tax_query' => [ $query ] ] ); // phpcs:ignore WordPress.DB.SlowDBQuery
			case 'child_of':
				return self::posts( [ 'post_type' => 'page' ] + ( $ids ? [ 'post_parent__in' => $ids ] : [ 'post_parent__not_in' => [ 0 ] ] ) );
			case 'by_author':
				return self::posts( [ 'post_type' => [ 'post', 'page' ] ] + ( $ids ? [ 'author__in' => $ids ] : [] ) );
			case 'archive':
				return array_merge( self::terms( 'category', [] ), [ [ 'kind' => 'blog' ], [ 'kind' => 'search' ] ] );
			case 'blog':
				return [ 'page' === get_option( 'show_on_front' ) ? [ 'kind' => 'blog' ] : self::front() ];
			case 'author_archive':
				$users = $ids ? $ids : get_users( [ 'has_published_posts' => [ 'post' ], 'number' => self::PER_RULE, 'fields' => 'ID' ] );
				return array_map(
					function ( $id ) {
						return [ 'kind' => 'author', 'id' => (int) $id ];
					},
					$users
				);
			case 'date':
				return [ [ 'kind' => 'date' ] ];
			case 'search':
				return [ [ 'kind' => 'search' ] ];
			case 'cptarchive':
				return [ [ 'kind' => 'cptarchive', 'pt' => $sub ] ];
			case 'tax':
				return self::terms( $sub, $ids );
			case 'woo_all':
				return $woo ? array_merge( [ [ 'kind' => 'shop' ] ], self::posts( [ 'post_type' => 'product' ] ), self::page( 'cart' ) ) : [];
			case 'woo_cart':
				return self::page( 'cart' );
			case 'woo_checkout':
				return self::page( 'checkout' );
			case 'woo_account':
				return self::page( 'myaccount' );
			case 'woo_shop':
				return $woo ? [ [ 'kind' => 'shop' ] ] : [];
			case 'woo_search':
				return $woo ? [ [ 'kind' => 'product_search' ] ] : [];
			case 'product_archive':
				return $woo ? array_merge( [ [ 'kind' => 'shop' ] ], self::terms( 'product_cat', [] ), [ [ 'kind' => 'product_search' ] ] ) : [];
			case 'product_type':
				return self::products( [ 'type' => $sub ] );
			case 'product_on_sale':
				return $woo ? self::posts( [ 'post_type' => 'product', 'post__in' => wc_get_product_ids_on_sale() ? wc_get_product_ids_on_sale() : [ 0 ] ] ) : [];
			case 'product_featured':
				return self::products( [ 'featured' => true ] );
			case 'product_out_of_stock':
				return self::products( [ 'stock_status' => 'outofstock' ] );
		}
		return [];
	}

	/* ---- URL + label ---- */

	/** First word of the newest published post of a type, so a search link has results. */
	private static function search_word( $post_type ) {
		$ids  = get_posts( [ 'post_type' => $post_type, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ] );
		$word = $ids ? strtok( wp_strip_all_tags( get_the_title( $ids[0] ) ), ' ' ) : '';
		return $word ? $word : 'a';
	}

	/** @return array|null [ url, label ] */
	private static function describe( array $ctx ) {
		switch ( $ctx['kind'] ) {
			case 'post':
				$title = get_the_title( $ctx['id'] );
				return [ get_permalink( $ctx['id'] ), ! empty( $ctx['front'] ) ? 'Front page' : ( $title ? $title : '#' . $ctx['id'] ) ];
			case 'blog':
				$page = (int) get_option( 'page_for_posts' );
				return ! empty( $ctx['front'] ) || ! $page ? [ home_url( '/' ), 'Front page' ] : [ get_permalink( $page ), 'Posts page' ];
			case 'term':
				$term = get_term( $ctx['id'], $ctx['tax'] );
				$link = $term && ! is_wp_error( $term ) ? get_term_link( $term ) : '';
				return $link && ! is_wp_error( $link ) ? [ $link, $term->name ] : null;
			case 'shop':
				return [ wc_get_page_permalink( 'shop' ), 'Shop' ];
			case 'product_search':
				$word = self::search_word( 'product' );
				return [ add_query_arg( [ 's' => $word, 'post_type' => 'product' ], home_url( '/' ) ), 'Product search “' . $word . '”' ];
			case 'search':
				$word = self::search_word( 'post' );
				return [ add_query_arg( 's', $word, home_url( '/' ) ), 'Search “' . $word . '”' ];
			case 'author':
				return [ get_author_posts_url( $ctx['id'] ), get_the_author_meta( 'display_name', $ctx['id'] ) ];
			case 'date':
				$ids = get_posts( [ 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ] );
				$y   = $ids ? (int) get_the_date( 'Y', $ids[0] ) : (int) gmdate( 'Y' );
				return [ get_year_link( $y ), (string) $y ];
			case 'cptarchive':
				$link = get_post_type_archive_link( $ctx['pt'] );
				$obj  = get_post_type_object( $ctx['pt'] );
				return $link ? [ $link, $obj ? $obj->labels->name : $ctx['pt'] ] : null;
			case 'not_found':
				return [ add_query_arg( 'p', 999999999, home_url( '/' ) ), '404 page' ];
		}
		return null;
	}
}
