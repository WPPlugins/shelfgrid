<?php
/**
 * Theme Builder display conditions, modelled on Elementor Pro's,
 * with WooCommerce rules.
 *
 * A template's conditions are rows of { type: include|exclude, name: <rule>, ids: int[] }.
 * It applies to a request when at least one include row matches and no exclude
 * row does. When several templates of one type apply, the most specific wins
 * (score below), ties going to the newest template, like Elementor.
 *
 * Rules (ids = "specific items"; empty = all):
 *   general                    Entire Site
 *   singular                   All Singular (not products: they have the Single Product type)
 *   front_page                 Front Page
 *   singular:{post_type}       Posts / Pages / CPT / Products   ids = posts
 *   in_tax:{taxonomy}          In Category / Tag / Product Category …  ids = terms
 *   child_of                   Child Of (pages)           ids = parent pages
 *   by_author                  Posts By Author            ids = users
 *   not_found                  404 Page
 *   archive                    All Archives (incl. blog page + search; not product archives)
 *   blog                       Posts Page (blog home)
 *   author_archive             Author Archive             ids = users
 *   date                       Date Archive
 *   search                     Search Results
 *   cptarchive:{post_type}     {CPT} Archive
 *   tax:{taxonomy}             Category / Tag / Product Category … archive  ids = terms
 *
 * WooCommerce:
 *   woo_all                    Any WooCommerce page (shop, products, cart, checkout, account)
 *   woo_cart / woo_checkout / woo_account   Cart / Checkout / My Account pages
 *   product_type:{type}        Products of a type (simple, variable, grouped, external)
 *   product_on_sale / product_featured / product_out_of_stock
 *   woo_shop                   Shop page
 *   product_archive            All product archives (shop, product categories / tags / attributes, product search)
 *   woo_search                 Product search results
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Theme_Builder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Conditions {

	/** @return bool Shop, a product taxonomy archive or product search. */
	public static function is_product_archive() {
		return function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) );
	}

	/** @return bool Cart, checkout or account page. */
	public static function is_woo_page() {
		return function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() );
	}

	/** @return array taxonomy => object for product taxonomies shown as archives. */
	private static function product_taxonomies() {
		$out = [];
		foreach ( get_object_taxonomies( 'product', 'objects' ) as $tax ) {
			if ( $tax->public && $tax->show_ui && ! in_array( $tax->name, [ 'product_type', 'product_visibility', 'product_shipping_class' ], true ) ) {
				$out[ $tax->name ] = $tax;
			}
		}
		return $out;
	}

	/**
	 * Rule catalogue for the admin UI, grouped like Elementor. Each rule: label, object
	 * (posts|terms|users|'') for the "specific items" picker, and its sub-type.
	 *
	 * @return array group label => [ rule => [ label, object, sub ] ]
	 */
	public static function get_catalogue() {
		$woo       = class_exists( 'WooCommerce' );
		$prod_tax  = $woo ? self::product_taxonomies() : [];
		$singular  = [
			'singular'   => [ 'All Singular', '', '' ],
			'front_page' => [ 'Front Page', '', '' ],
		];
		foreach ( get_post_types( [ 'public' => true ], 'objects' ) as $pt ) {
			if ( 'attachment' === $pt->name || 'product' === $pt->name || Theme_Builder::CPT === $pt->name ) {
				continue;
			}
			$singular[ 'singular:' . $pt->name ] = [ $pt->labels->name, 'posts', $pt->name ];
		}
		foreach ( get_taxonomies( [ 'public' => true, 'show_ui' => true ], 'objects' ) as $tax ) {
			if ( 'post_format' === $tax->name || isset( $prod_tax[ $tax->name ] ) ) {
				continue;
			}
			$singular[ 'in_tax:' . $tax->name ] = [ 'In ' . $tax->labels->singular_name, 'terms', $tax->name ];
		}
		$singular['child_of']  = [ 'Child Of', 'posts', 'page' ];
		$singular['by_author'] = [ 'Posts By Author', 'users', '' ];
		$singular['not_found'] = [ '404 Page', '', '' ];

		$archive = [
			'archive'        => [ 'All Archives', '', '' ],
			'blog'           => [ 'Posts Page (Blog)', '', '' ],
			'author_archive' => [ 'Author Archive', 'users', '' ],
			'date'           => [ 'Date Archive', '', '' ],
			'search'         => [ 'Search Results', '', '' ],
		];
		foreach ( get_post_types( [ 'public' => true, 'has_archive' => true ], 'objects' ) as $pt ) {
			if ( 'product' !== $pt->name ) {
				$archive[ 'cptarchive:' . $pt->name ] = [ $pt->labels->name . ' Archive', '', $pt->name ];
			}
		}
		foreach ( get_taxonomies( [ 'public' => true, 'show_ui' => true ], 'objects' ) as $tax ) {
			if ( 'post_format' === $tax->name || isset( $prod_tax[ $tax->name ] ) ) {
				continue;
			}
			$archive[ 'tax:' . $tax->name ] = [ $tax->labels->name, 'terms', $tax->name ];
		}

		$groups = [
			'Entire Site' => [ 'general' => [ 'Entire Site', '', '' ] ],
			'Singular'    => $singular,
			'Archives'    => $archive,
		];
		if ( ! $woo ) {
			return $groups;
		}

		$products = [ 'singular:product' => [ 'Products', 'posts', 'product' ] ];
		foreach ( $prod_tax as $tax ) {
			$products[ 'in_tax:' . $tax->name ] = [ 'In ' . $tax->labels->singular_name, 'terms', $tax->name ];
		}
		foreach ( wc_get_product_types() as $type => $label ) {
			$products[ 'product_type:' . $type ] = [ 'Product Type: ' . $label, '', '' ];
		}
		$products['product_on_sale']      = [ 'On Sale', '', '' ];
		$products['product_featured']     = [ 'Featured', '', '' ];
		$products['product_out_of_stock'] = [ 'Out of Stock', '', '' ];

		$product_archives = [
			'product_archive' => [ 'All Product Archives', '', '' ],
			'woo_shop'        => [ 'Shop Page', '', '' ],
			'woo_search'      => [ 'Product Search Results', '', '' ],
		];
		foreach ( $prod_tax as $tax ) {
			$product_archives[ 'tax:' . $tax->name ] = [ $tax->labels->name, 'terms', $tax->name ];
		}

		$groups['WooCommerce']      = [
			'woo_all'      => [ 'All WooCommerce Pages', '', '' ],
			'woo_cart'     => [ 'Cart Page', '', '' ],
			'woo_checkout' => [ 'Checkout Page', '', '' ],
			'woo_account'  => [ 'My Account Page', '', '' ],
		];
		$groups['Products']         = $products;
		$groups['Product Archives'] = $product_archives;
		return $groups;
	}

	/**
	 * Rule groups a template type may use (Elementor limits Single to singular rules, Archive to
	 * archive rules, and so on; Header / Footer take any).
	 *
	 * @param string $type Template type.
	 * @return string[] Group labels.
	 */
	public static function groups_for_type( $type ) {
		switch ( $type ) {
			case 'single':
				return [ 'Singular', 'WooCommerce' ];
			case 'archive':
				return [ 'Archives' ];
			case 'single_product':
				return [ 'Products' ];
			case 'product_archive':
				return [ 'Product Archives' ];
			default:
				return [ 'Entire Site', 'Singular', 'Archives', 'WooCommerce', 'Products', 'Product Archives' ];
		}
	}

	/**
	 * Clean conditions posted from the admin.
	 *
	 * @param mixed $rows Raw rows.
	 * @return array
	 */
	public static function sanitize( $rows ) {
		$out  = [];
		$seen = [];
		foreach ( (array) $rows as $row ) {
			if ( ! is_array( $row ) || empty( $row['name'] ) ) {
				continue;
			}
			$name = preg_replace( '/[^a-z0-9_:\-]/', '', strtolower( (string) $row['name'] ) );
			$type = 'exclude' === ( $row['type'] ?? '' ) ? 'exclude' : 'include';
			$ids  = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $row['ids'] ?? [] ) ) ) ) );
			$key  = $type . '|' . $name . '|' . implode( ',', $ids );
			if ( '' === $name || isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$out[]        = [ 'type' => $type, 'name' => $name, 'ids' => $ids ];
		}
		return $out;
	}

	/**
	 * Does one rule match the current request?
	 *
	 * @param string $name Rule.
	 * @param int[]  $ids  Specific items (empty = all).
	 * @return bool
	 */
	public static function matches( $name, array $ids ) {
		list( $rule, $sub ) = array_pad( explode( ':', $name, 2 ), 2, '' );
		$obj_id             = get_queried_object_id();
		$woo                = function_exists( 'is_woocommerce' );

		switch ( $rule ) {
			case 'general':
				return true;
			case 'singular':
				if ( '' !== $sub ) { // singular:{post_type}, optionally specific posts.
					return is_singular( $sub ) && ( ! $ids || in_array( (int) $obj_id, $ids, true ) );
				}
				// Products have their own type; cart / checkout / account are left to explicit rules.
				return is_singular() && ! is_singular( [ Theme_Builder::CPT, 'product' ] ) && ! self::is_woo_page();
			case 'front_page':
				return is_front_page();
			case 'not_found':
				return is_404();
			case 'in_tax':
				return is_singular() && has_term( $ids ? $ids : '', $sub, $obj_id );
			case 'child_of':
				if ( ! is_page() ) {
					return false;
				}
				$parent = (int) wp_get_post_parent_id( $obj_id );
				return $ids ? in_array( $parent, $ids, true ) : $parent > 0;
			case 'by_author':
				return is_singular() && ( ! $ids || in_array( (int) get_post_field( 'post_author', $obj_id ), $ids, true ) );
			case 'archive':
				return ( is_archive() || is_search() || ( is_home() && ! is_front_page() ) ) && ! self::is_product_archive();
			case 'blog':
				return is_home();
			case 'author_archive':
				return is_author() && ( ! $ids || in_array( (int) $obj_id, $ids, true ) );
			case 'date':
				return is_date();
			case 'search':
				return is_search() && ! self::is_product_archive();
			case 'cptarchive':
				return is_post_type_archive( $sub );
			case 'tax':
				if ( 'category' === $sub ) {
					$on = is_category();
				} elseif ( 'post_tag' === $sub ) {
					$on = is_tag();
				} else {
					$on = is_tax( $sub );
				}
				return $on && ( ! $ids || in_array( (int) $obj_id, $ids, true ) );

			// WooCommerce.
			case 'woo_all':
				return $woo && ( is_woocommerce() || self::is_woo_page() );
			case 'woo_cart':
				return $woo && is_cart();
			case 'woo_checkout':
				return $woo && is_checkout();
			case 'woo_account':
				return $woo && is_account_page();
			case 'woo_shop':
				return $woo && is_shop();
			case 'woo_search':
				return is_search() && 'product' === get_query_var( 'post_type' );
			case 'product_archive':
				return self::is_product_archive();
			case 'product_type':
			case 'product_on_sale':
			case 'product_featured':
			case 'product_out_of_stock':
				if ( ! $woo || ! is_product() ) {
					return false;
				}
				$product = wc_get_product( $obj_id );
				if ( ! $product ) {
					return false;
				}
				if ( 'product_type' === $rule ) {
					return $product->is_type( $sub );
				}
				if ( 'product_on_sale' === $rule ) {
					return $product->is_on_sale();
				}
				if ( 'product_featured' === $rule ) {
					return $product->is_featured();
				}
				return ! $product->is_in_stock();
		}
		return false;
	}

	/**
	 * Specificity of a matching include rule; the highest-scoring template wins.
	 *
	 * @param string $name Rule.
	 * @param int[]  $ids  Specific items.
	 * @return int
	 */
	public static function score( $name, array $ids ) {
		$rule = strtok( $name, ':' );
		$base = [
			'general'              => 10,
			'woo_all'              => 15,
			'singular'             => 20,
			'archive'              => 20,
			'product_archive'      => 25,
			'singular_pt'          => 30,
			'cptarchive'           => 30,
			'tax'                  => 30,
			'author_archive'       => 30,
			'date'                 => 30,
			'product_type'         => 35,
			'product_on_sale'      => 35,
			'product_featured'     => 35,
			'product_out_of_stock' => 35,
			'search'               => 40,
			'woo_search'           => 40,
			'woo_shop'             => 40,
			'blog'                 => 40,
			'in_tax'               => 40,
			'child_of'             => 40,
			'by_author'            => 40,
			'front_page'           => 50,
			'not_found'            => 50,
			'woo_cart'             => 50,
			'woo_checkout'         => 50,
			'woo_account'          => 50,
		];
		$key   = 'singular' === $rule && false !== strpos( $name, ':' ) ? 'singular_pt' : $rule;
		if ( 'singular_pt' === $key && $ids ) {
			return 65; // chosen posts / products are the most specific rule of all (beat "In Category: X").
		}
		$score = $base[ $key ] ?? 0;
		return $ids ? $score + 15 : $score; // specific items beat "all".
	}

	/**
	 * Score of a template for the current request: -1 when it does not apply.
	 *
	 * @param array $rows Conditions.
	 * @return int
	 */
	public static function evaluate( array $rows ) {
		$best = -1;
		foreach ( $rows as $row ) {
			$ids = array_map( 'intval', (array) ( $row['ids'] ?? [] ) );
			if ( ! self::matches( (string) $row['name'], $ids ) ) {
				continue;
			}
			if ( 'exclude' === $row['type'] ) {
				return -1; // exclusions always win.
			}
			$best = max( $best, self::score( (string) $row['name'], $ids ) );
		}
		return $best;
	}

	/* ---- The same rules against a described page instead of the current request (Live_Link) ---- */

	/**
	 * Does one rule match a page described as a context? Mirrors matches().
	 *
	 * @param string $name Rule.
	 * @param int[]  $ids  Specific items (empty = all).
	 * @param array  $ctx  [ kind => post|blog|term|shop|product_search|search|author|date|cptarchive|not_found,
	 *                       id, tax, pt, front ] (Live_Link builds them).
	 * @return bool
	 */
	public static function matches_context( $name, array $ids, array $ctx ) {
		list( $rule, $sub ) = array_pad( explode( ':', $name, 2 ), 2, '' );
		$kind               = $ctx['kind'];
		$id                 = (int) ( $ctx['id'] ?? 0 );
		$post               = 'post' === $kind ? get_post( $id ) : null;
		$pt                 = $post ? $post->post_type : '';
		$woo                = function_exists( 'wc_get_page_id' );
		$woo_page           = $post && $woo && in_array( $post->ID, [ wc_get_page_id( 'cart' ), wc_get_page_id( 'checkout' ), wc_get_page_id( 'myaccount' ) ], true );
		$product_archive    = in_array( $kind, [ 'shop', 'product_search' ], true ) || ( 'term' === $kind && in_array( $ctx['tax'], get_object_taxonomies( 'product' ), true ) );
		$in_ids             = function ( $v ) use ( $ids ) {
			return ! $ids || in_array( (int) $v, $ids, true );
		};

		switch ( $rule ) {
			case 'general':
				return true;
			case 'singular':
				if ( '' !== $sub ) {
					return $pt === $sub && $in_ids( $id );
				}
				return $post && ! in_array( $pt, [ Theme_Builder::CPT, 'product' ], true ) && ! $woo_page;
			case 'front_page':
				return ! empty( $ctx['front'] );
			case 'not_found':
				return 'not_found' === $kind;
			case 'in_tax':
				return $post && has_term( $ids ? $ids : '', $sub, $post );
			case 'child_of':
				return $post && 'page' === $pt && ( $ids ? in_array( (int) $post->post_parent, $ids, true ) : $post->post_parent > 0 );
			case 'by_author':
				return $post && $in_ids( $post->post_author );
			case 'archive':
				return ( in_array( $kind, [ 'term', 'search', 'author', 'date', 'cptarchive' ], true ) || ( 'blog' === $kind && empty( $ctx['front'] ) ) ) && ! $product_archive;
			case 'blog':
				return 'blog' === $kind;
			case 'author_archive':
				return 'author' === $kind && $in_ids( $id );
			case 'date':
				return 'date' === $kind;
			case 'search':
				return 'search' === $kind;
			case 'cptarchive':
				return 'cptarchive' === $kind && $ctx['pt'] === $sub;
			case 'tax':
				return 'term' === $kind && $ctx['tax'] === $sub && $in_ids( $id );
			case 'woo_all':
				return $woo && ( 'product' === $pt || $product_archive || $woo_page );
			case 'woo_cart':
				return $woo && $post && wc_get_page_id( 'cart' ) === $post->ID;
			case 'woo_checkout':
				return $woo && $post && wc_get_page_id( 'checkout' ) === $post->ID;
			case 'woo_account':
				return $woo && $post && wc_get_page_id( 'myaccount' ) === $post->ID;
			case 'woo_shop':
				return 'shop' === $kind;
			case 'woo_search':
				return 'product_search' === $kind;
			case 'product_archive':
				return $product_archive;
			case 'product_type':
			case 'product_on_sale':
			case 'product_featured':
			case 'product_out_of_stock':
				$product = 'product' === $pt && function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
				if ( ! $product ) {
					return false;
				}
				if ( 'product_type' === $rule ) {
					return $product->is_type( $sub );
				}
				if ( 'product_on_sale' === $rule ) {
					return $product->is_on_sale();
				}
				if ( 'product_featured' === $rule ) {
					return $product->is_featured();
				}
				return ! $product->is_in_stock();
		}
		return false;
	}

	/**
	 * Score of a template for a described page: -1 when it does not apply. Mirrors evaluate().
	 *
	 * @param array $rows Conditions.
	 * @param array $ctx  Page context (matches_context()).
	 * @return int
	 */
	public static function evaluate_context( array $rows, array $ctx ) {
		$best = -1;
		foreach ( $rows as $row ) {
			$ids = array_map( 'intval', (array) ( $row['ids'] ?? [] ) );
			if ( ! self::matches_context( (string) $row['name'], $ids, $ctx ) ) {
				continue;
			}
			if ( 'exclude' === $row['type'] ) {
				return -1;
			}
			$best = max( $best, self::score( (string) $row['name'], $ids ) );
		}
		return $best;
	}
}
