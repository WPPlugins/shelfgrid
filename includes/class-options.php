<?php
/**
 * REMOTE_SELECT lists for the Woo blocks, served through ShelfGrid Block Controls'
 * /shelfgrid-bc/v1/options/{kind} endpoint (filter shelfgrid_bc/query_options/{kind}).
 *
 *   shelfgrid-product-cats  product_cat terms
 *   shelfgrid-products      published products
 *   shelfgrid-qv-templates  published Quick View templates
 *   shelfgrid-cart-designs  published Cart Designs
 *   shelfgrid-checkout-designs  published Checkout Designs
 *
 * Both honour ?search= and ?include= (saved ids resolved back to labels).
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Options {

	public static function init() {
		add_filter( 'shelfgrid_bc/query_options/shelfgrid-product-cats', [ __CLASS__, 'product_cats' ], 10, 2 );
		add_filter( 'shelfgrid_bc/query_options/shelfgrid-products', [ __CLASS__, 'products' ], 10, 2 );
		add_filter( 'shelfgrid_bc/query_options/shelfgrid-qv-templates', [ __CLASS__, 'qv_templates' ], 10, 2 );
		add_filter( 'shelfgrid_bc/query_options/shelfgrid-cart-designs', [ __CLASS__, 'cart_designs' ], 10, 2 );
		add_filter( 'shelfgrid_bc/query_options/shelfgrid-checkout-designs', [ __CLASS__, 'checkout_designs' ], 10, 2 );
	}

	/** Published Checkout Designs (the active one is marked). */
	public static function checkout_designs( $options, \WP_REST_Request $request ) {
		if ( ! class_exists( Checkout_Designs::class ) ) {
			return $options; // Checkout Designs extension off.
		}
		$include = self::include_ids( $request );
		$args    = [
			'post_type'      => Checkout_Designs::CPT,
			'post_status'    => 'publish',
			'posts_per_page' => min( 100, max( 1, (int) $request['per_page'] ) ),
			's'              => sanitize_text_field( (string) $request['search'] ),
			'orderby'        => $include ? 'post__in' : 'title',
			'order'          => 'ASC',
		];
		if ( $include ) {
			$args['post__in'] = $include;
		}
		$active = (int) get_option( Checkout_Designs::OPTION );
		foreach ( get_posts( $args ) as $post ) {
			$options[] = [
				'value' => (string) $post->ID,
				'label' => get_the_title( $post ) ?: '(no title)',
				'sub'   => $active === $post->ID ? 'Active' : '',
			];
		}
		return $options;
	}

	/** Published Cart Designs (the active one is marked). */
	public static function cart_designs( $options, \WP_REST_Request $request ) {
		$include = self::include_ids( $request );
		$args    = [
			'post_type'      => Cart_Designs::CPT,
			'post_status'    => 'publish',
			'posts_per_page' => min( 100, max( 1, (int) $request['per_page'] ) ),
			's'              => sanitize_text_field( (string) $request['search'] ),
			'orderby'        => $include ? 'post__in' : 'title',
			'order'          => 'ASC',
		];
		if ( $include ) {
			$args['post__in'] = $include;
		}
		$active = (int) get_option( Cart_Designs::OPTION );
		foreach ( get_posts( $args ) as $post ) {
			$options[] = [
				'value' => (string) $post->ID,
				'label' => get_the_title( $post ) ?: '(no title)',
				'sub'   => $active === $post->ID ? 'Active' : '',
			];
		}
		return $options;
	}

	/** Published Quick View templates (the default one is marked). */
	public static function qv_templates( $options, \WP_REST_Request $request ) {
		if ( ! class_exists( Quick_View::class ) ) {
			return $options; // Quick View extension off.
		}
		$include = self::include_ids( $request );
		$args    = [
			'post_type'      => Quick_View::CPT,
			'post_status'    => 'publish',
			'posts_per_page' => min( 100, max( 1, (int) $request['per_page'] ) ),
			's'              => sanitize_text_field( (string) $request['search'] ),
			'orderby'        => $include ? 'post__in' : 'title',
			'order'          => 'ASC',
		];
		if ( $include ) {
			$args['post__in'] = $include;
		}
		$default = (int) get_option( Quick_View::OPTION );
		foreach ( get_posts( $args ) as $post ) {
			$options[] = [
				'value' => (string) $post->ID,
				'label' => get_the_title( $post ) ?: '(no title)',
				'sub'   => $default === $post->ID ? 'Default' : '',
			];
		}
		return $options;
	}

	/** @return int[] Ids from ?include=. */
	private static function include_ids( \WP_REST_Request $request ) {
		return array_filter( array_map( 'intval', explode( ',', (string) $request['include'] ) ) );
	}

	public static function product_cats( $options, \WP_REST_Request $request ) {
		$include = self::include_ids( $request );
		$terms   = get_terms(
			[
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'number'     => min( 100, max( 1, (int) $request['per_page'] ) ),
				'search'     => sanitize_text_field( (string) $request['search'] ),
				'include'    => $include,
			]
		);
		foreach ( is_wp_error( $terms ) ? [] : $terms as $term ) {
			$options[] = [ 'value' => (string) $term->term_id, 'label' => $term->name . ' (' . $term->count . ')' ];
		}
		return $options;
	}

	public static function products( $options, \WP_REST_Request $request ) {
		$include = self::include_ids( $request );
		$search  = sanitize_text_field( (string) $request['search'] );
		$args    = [
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => min( 100, max( 1, (int) $request['per_page'] ) ),
			's'              => $search,
			'orderby'        => $include ? 'post__in' : ( $search ? 'relevance' : 'date' ),
		];
		if ( $include ) {
			$args['post__in'] = $include;
		}
		foreach ( get_posts( $args ) as $post ) {
			$product   = wc_get_product( $post );
			$options[] = [
				'value' => (string) $post->ID,
				'label' => get_the_title( $post ) ?: '(no title)',
				'sub'   => $product ? wp_strip_all_tags( wc_price( $product->get_price() ) ) : '',
			];
		}
		return $options;
	}
}
