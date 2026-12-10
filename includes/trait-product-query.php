<?php
/**
 * Product query shared by the product blocks: the Query section (source, categories, manual
 * picks, count, order, out-of-stock) and the WP_Query built from it. Control IDs are the
 * Product Grid's originals, so saved blocks keep their settings.
 *
 * Theme Builder switch: in a Theme Builder template (ShelfGrid → Theme Builder) the block
 * shows the page's own products instead of its query:
 *   archive      the shop / category / tag / product search results (the main query, in its
 *                order and paging), with WooCommerce's result count + sorting and pagination
 *   related      the viewed product's related products (Single Product templates)
 *   upsells      its upsells
 *   cross_sells  its cross-sells
 * In the editor (and anywhere else these do not apply) the archive source previews the block's
 * own query, and the product sources use the template's preview product. A product source with
 * nothing to show (no upsells …) renders nothing on the front end, not the empty message.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

use SHELFGRID_BC\Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Product_Query {

	/**
	 * @param int    $per_page Default number of products.
	 * @param string        $source   Default source (latest, featured, on_sale, …).
	 * @param callable|null $extra    Adds more controls to the Products popover, before Nothing Found
	 *                                (e.g. add_query_filter_controls()).
	 * @param callable|null $after    Adds controls below the Products row, outside the popover
	 *                                (e.g. Image Size).
	 */
	protected function register_query_controls( $per_page = 8, $source = 'latest', $extra = null, $after = null ) {
		$this->start_controls_section( 'section_query', [ 'label' => 'Query' ] );

		$this->add_control( 'theme_builder', [
			'label'       => 'Theme Builder',
			'type'        => Controls::SWITCHER,
			'default'     => '',
			'description' => 'For Theme Builder templates: show the page\'s own products (the shop / category results, or the viewed product\'s related products) instead of the query below.',
		] );
		$this->add_control( 'tb_source', [
			'label'     => 'Show',
			'type'      => Controls::SELECT,
			'default'   => 'archive',
			'options'   => [
				'archive'     => 'Archive products (shop, category, search)',
				'related'     => 'Related products',
				'upsells'     => 'Upsells',
				'cross_sells' => 'Cross-sells',
				'recent'      => 'Recently viewed products',
			],
			'condition' => [ 'theme_builder' => 'yes' ],
		] );
		$this->add_control( 'tb_toolbar', [
			'label'     => 'Result Count + Sorting',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'theme_builder' => 'yes', 'tb_source' => 'archive' ],
		] );
		$this->add_control( 'tb_pagination', [
			'label'       => 'Pagination',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Products per page: Appearance → Customize → WooCommerce → Product Catalog.',
			'condition'   => [ 'theme_builder' => 'yes', 'tb_source' => 'archive' ],
		] );
		$this->add_control( 'tb_ajax', [
			'label'       => 'Load Pages Without Reload',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Page links swap the products in place (AJAX) and update the address bar.',
			'condition'   => [ 'theme_builder' => 'yes', 'tb_source' => 'archive', 'tb_pagination' => 'yes' ],
			'separator'   => 'after',
		] );

		$this->add_control( 'source', [
			'label'     => 'Source',
			'type'      => Controls::SELECT,
			'condition' => [ 'theme_builder!' => 'yes' ],
			'default'   => $source,
			'options' => [
				'latest'       => 'All Products',
				'featured'     => 'Featured',
				'on_sale'      => 'On Sale',
				'best_selling' => 'Best Selling',
				'top_rated'    => 'Top Rated',
				'categories'   => 'By Category',
				'manual'       => 'Manual Selection',
			],
		] );
		$this->add_control( 'categories', [
			'label'      => 'Categories',
			'type'       => Controls::REMOTE_SELECT,
			'endpoint'   => 'shelfgrid-product-cats',
			'multiple'   => true,
			'searchable' => true,
			'condition'  => [ 'source' => 'categories', 'theme_builder!' => 'yes' ],
		] );
		$this->add_control( 'products', [
			'label'      => 'Products',
			'type'       => Controls::REMOTE_SELECT,
			'endpoint'   => 'shelfgrid-products',
			'multiple'   => true,
			'searchable' => true,
			'condition'  => [ 'source' => 'manual', 'theme_builder!' => 'yes' ],
		] );
		$this->add_control( 'per_page', [
			'label'   => 'Products Per Page',
			'type'    => Controls::NUMBER,
			'inline'  => true,
			'default' => $per_page,
			'min'     => 1,
			'max'     => 100,
		] );
		$this->add_control( 'orderby', [
			'label'     => 'Order By',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'date',
			'options'   => [
				'date'       => 'Latest',
				'menu_order' => 'Default (menu order)',
				'title'      => 'Title',
				'price'      => 'Price: low to high',
				'price-desc' => 'Price: high to low',
				'popularity' => 'Popularity (sales)',
				'rating'     => 'Average rating',
				'rand'       => 'Random',
			],
			'condition' => [ 'source!' => [ 'best_selling', 'top_rated', 'manual' ], 'theme_builder!' => 'yes' ],
		] );
		$this->add_control( 'hide_out_of_stock', [
			'label'   => 'Hide Out of Stock',
			'type'    => Controls::SWITCHER,
			'default' => '',
		] );
		if ( self::filters_extension_on() ) {
			$this->add_control( 'pf_follow', [
				'label'       => 'Follow Product Filters',
				'type'        => Controls::SWITCHER,
				'default'     => '',
				'description' => 'Narrow these products to the filter panel on the page (category, price, colour …). Filter changes reload this page.',
				'condition'   => [ 'theme_builder!' => 'yes' ],
			] );
		}
		$this->query_extra_ids = [];
		if ( is_callable( $extra ) ) {
			$before = array_keys( $this->controls );
			$extra( $this );
			$this->query_extra_ids = array_values( array_diff( array_keys( $this->controls ), $before ) );
		}
		$this->add_control( 'nothing_found', [
			'label'     => 'Nothing Found Message',
			'type'      => Controls::TEXT,
			'default'   => 'No products were found matching your selection.',
			'separator' => 'before',
		] );

		$this->make_query_modal();
		if ( is_callable( $after ) ) {
			$after( $this );
		}
		$this->end_controls_section();
	}

	/**
	 * Draws the Query section as one group row ("Products" + pencil) that opens the fields in a
	 * popover to the left of the inspector, as News Element's post query does. Only editor
	 * metadata is added; the control IDs stay the same, so saved blocks keep their settings.
	 */
	protected function make_query_modal() {
		$ids   = array_merge( [ 'theme_builder', 'tb_source', 'tb_toolbar', 'tb_pagination', 'tb_ajax', 'source', 'categories', 'products', 'per_page', 'orderby', 'hide_out_of_stock' ], self::filters_extension_on() ? [ 'pf_follow' ] : [], $this->query_extra_ids, [ 'nothing_found' ] );
		$group = [
			'name'        => 'query',
			'type'        => 'query',
			'label'       => 'Products',
			'display'     => 'popover',
			'popover'     => true,
			'description' => '',
		];
		foreach ( $ids as $id ) {
			if ( ! isset( $this->controls[ $id ] ) ) {
				continue;
			}
			unset( $this->controls[ $id ]['separator'], $this->controls[ $id ]['inline'] );
			$this->controls[ $id ]['group'] = $group;
		}
	}

	/** @var string[] Controls the $extra callback added to the Products popover. */
	protected $query_extra_ids = [];

	/**
	 * Category filter switch, for the $extra callback of register_query_controls(): tabs over the
	 * products ("All" + the chosen categories) that reload the cards in place. Only with the
	 * By Category source; with no categories chosen the tabs list the top-level categories.
	 */
	public function add_query_filter_controls() {
		$this->add_control( 'category_filter', [
			'label'       => 'Category Filter',
			'type'        => Controls::SWITCHER,
			'default'     => '',
			'description' => 'Tabs above the products: All + the chosen categories.',
			'condition'   => [ 'source' => 'categories', 'theme_builder!' => 'yes' ],
		] );
		$this->add_control( 'filter_all_text', [
			'label'     => 'All Tab Text',
			'type'      => Controls::TEXT,
			'default'   => 'All',
			'condition' => [ 'source' => 'categories', 'theme_builder!' => 'yes', 'category_filter' => 'yes' ],
		] );
	}

	/** @var int Page and filter category of the block being rendered (see kit_read_request()). */
	protected $kit_page = 1;
	protected $kit_term = 0;

	/**
	 * Opening tags of the card kit's AJAX box (.shelfgrid-kc-paged with the signed block data,
	 * then .shelfgrid-kc-results) for blocks with their own markup (Product Fashion, Showcase).
	 * Kit_Ajax can then render the block again, so the Product Filters extension refreshes it
	 * without a page load. Close with '</div></div>'.
	 *
	 * @return string
	 */
	protected function kit_box_open() {
		$block = $this->block_instance;
		$saved = $block instanceof \WP_Block && isset( $block->parsed_block['attrs'] ) && is_array( $block->parsed_block['attrs'] ) ? $block->parsed_block['attrs'] : (array) $this->attributes;
		$data  = Kit_Ajax::box_data( $this->get_block_name(), $saved );
		return '<div class="shelfgrid-kc-paged" data-shelfgrid-kc="' . esc_attr( wp_json_encode( $data ) ) . '" data-term="0"><div class="shelfgrid-kc-results">';
	}

	/**
	 * Query arguments of the visitor's page: $_GET, or, when Kit_Ajax renders the block again,
	 * the query string of the page it was asked from.
	 *
	 * @return array
	 */
	protected static function page_query_args() {
		if ( ! empty( Kit_Ajax::$request['url'] ) ) {
			$args = [];
			wp_parse_str( (string) wp_parse_url( Kit_Ajax::$request['url'], PHP_URL_QUERY ), $args );
			return $args;
		}
		return wp_unslash( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only.
	}

	/** @return bool Pagination is on (grid layout, the block's own query). */
	protected function kit_paging_on( array $s ) {
		return '' !== (string) ( $s['pagination'] ?? '' ) && 'slider' !== ( $s['layout'] ?? 'grid' ) && 'yes' !== ( $s['theme_builder'] ?? '' );
	}

	/** @return bool The category filter tabs are on. */
	protected function kit_filter_on( array $s ) {
		return 'yes' === ( $s['category_filter'] ?? '' ) && 'categories' === ( $s['source'] ?? '' ) && 'yes' !== ( $s['theme_builder'] ?? '' );
	}

	/** Page and category asked for: the AJAX endpoint's request, else ?sgp_{id}= / ?sgc_{id}=. */
	protected function kit_read_request( array $s ) {
		$id = (string) ( $s['_id'] ?? '' );
		if ( Kit_Ajax::$request ) {
			$page = Kit_Ajax::$request['page'];
			$term = Kit_Ajax::$request['term'];
		} else {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public paging links.
			$page = isset( $_GET[ 'sgp_' . $id ] ) ? absint( $_GET[ 'sgp_' . $id ] ) : 1;
			$term = isset( $_GET[ 'sgc_' . $id ] ) ? absint( $_GET[ 'sgc_' . $id ] ) : 0;
			// phpcs:enable
		}
		$this->kit_page = $this->kit_paging_on( $s ) ? max( 1, (int) $page ) : 1;
		$this->kit_term = $this->kit_filter_on( $s ) && in_array( (int) $term, $this->kit_filter_terms( $s ), true ) ? (int) $term : 0;
	}

	/** @return int[] Category IDs offered as filter tabs. */
	protected function kit_filter_terms( array $s ) {
		$ids = array_values( array_filter( array_map( 'intval', (array) ( $s['categories'] ?? [] ) ) ) );
		if ( ! $ids ) {
			$ids = get_terms( [ 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true, 'fields' => 'ids' ] );
			$ids = is_array( $ids ) ? array_values( array_diff( array_map( 'intval', $ids ), [ (int) get_option( 'default_product_cat' ) ] ) ) : [];
		}
		return $ids;
	}

	/** @var string Theme Builder state of the block being rendered: '' | archive | empty. */
	protected $tb_state = '';

	/**
	 * @param array $s Settings.
	 * @return \WP_Query
	 */
	public function build_query( array $s ) {
		if ( 'yes' === ( $s['theme_builder'] ?? '' ) ) {
			$query = $this->theme_builder_query( $s );
			if ( $query ) {
				return $query;
			}
		}
		$args = [
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, min( 100, (int) $s['per_page'] ) ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		];

		$visibility = wc_get_product_visibility_term_ids();
		$not_in     = [ $visibility['exclude-from-catalog'] ];
		if ( 'yes' === $s['hide_out_of_stock'] || 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$not_in[] = $visibility['outofstock'];
		}
		$tax_query = [
			[ 'taxonomy' => 'product_visibility', 'field' => 'term_taxonomy_id', 'terms' => array_filter( $not_in ), 'operator' => 'NOT IN' ],
		];

		switch ( $s['source'] ) {
			case 'featured':
				$tax_query[] = [ 'taxonomy' => 'product_visibility', 'field' => 'term_taxonomy_id', 'terms' => [ $visibility['featured'] ] ];
				break;
			case 'on_sale':
				$args['post__in'] = array_merge( [ 0 ], wc_get_product_ids_on_sale() );
				break;
			case 'categories':
				$terms = $this->kit_term ? [ $this->kit_term ] : array_filter( array_map( 'intval', (array) $s['categories'] ) );
				if ( $terms ) {
					$tax_query[] = [ 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $terms ];
				}
				break;
			case 'manual':
				$args['post__in'] = array_merge( [ 0 ], array_filter( array_map( 'intval', (array) $s['products'] ) ) );
				break;
		}
		$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery

		if ( $this->kit_paging_on( $s ) ) {
			$args['no_found_rows'] = false;
			$args['paged']         = $this->kit_page;
		}

		$orderby = (string) $s['orderby'];
		if ( 'best_selling' === $s['source'] ) {
			$orderby = 'popularity';
		} elseif ( 'top_rated' === $s['source'] ) {
			$orderby = 'rating';
		} elseif ( 'manual' === $s['source'] ) {
			$orderby = 'post__in';
		}

		switch ( $orderby ) {
			case 'price':
			case 'price-desc':
				$args['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery
				$args['orderby']  = [ 'meta_value_num' => 'price' === $orderby ? 'ASC' : 'DESC', 'ID' => 'DESC' ];
				break;
			case 'popularity':
				$args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery
				$args['orderby']  = [ 'meta_value_num' => 'DESC', 'ID' => 'DESC' ];
				break;
			case 'rating':
				$args['meta_key'] = '_wc_average_rating'; // phpcs:ignore WordPress.DB.SlowDBQuery
				$args['orderby']  = [ 'meta_value_num' => 'DESC', 'ID' => 'DESC' ];
				break;
			case 'menu_order':
				$args['orderby'] = [ 'menu_order' => 'ASC', 'title' => 'ASC' ];
				break;
			case 'title':
				$args['orderby'] = [ 'title' => 'ASC' ];
				break;
			case 'rand':
				$args['orderby'] = 'rand';
				break;
			case 'post__in':
				$args['orderby'] = 'post__in';
				break;
			default:
				$args['orderby'] = [ 'date' => 'DESC', 'ID' => 'DESC' ];
		}

		// Every product block (the Product Filters extension narrows blocks with "Follow Product Filters" on).
		$args = apply_filters( 'shelfgrid/product_query_args', $args, $s, $this );
		// shelfgrid/product_grid/query_args, shelfgrid/product_showcase/query_args, …
		return new \WP_Query( apply_filters( 'shelfgrid/' . str_replace( '-', '_', $this->get_name() ) . '/query_args', $args, $s, $this ) );
	}

	/** @return bool The Product Filters extension is switched on (its "Follow Product Filters" switch shows). */
	protected static function filters_extension_on() {
		return function_exists( 'shelfgrid_extension_enabled' ) && shelfgrid_extension_enabled( 'product-filters' ) && class_exists( 'WooCommerce' );
	}

	/* ---------------------------------------------------------------------
	 * Theme Builder.
	 * ------------------------------------------------------------------ */

	/** @return bool Editor, or a Theme Builder template viewed on its own. */
	private static function tb_preview() {
		return \SHELFGRID_BC\Plugin::is_editor_preview() || is_singular( 'shelfgrid_template' );
	}

	/** @return \WP_Query Exactly these products, in this order ([] = none). */
	private static function tb_ids_query( array $ids ) {
		return new \WP_Query(
			[
				'post_type'           => 'product',
				'post_status'         => 'publish',
				'post__in'            => $ids ? $ids : [ 0 ],
				'orderby'             => 'post__in',
				'posts_per_page'      => max( 1, count( $ids ) ),
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			]
		);
	}

	/**
	 * The page's own products (see the file comment); null = use the block's query (a preview).
	 *
	 * @param array $s Settings.
	 * @return \WP_Query|null
	 */
	protected function theme_builder_query( array $s ) {
		$source = $s['tb_source'] ?? 'archive';

		if ( 'archive' === $source ) {
			if ( self::tb_preview() || ! class_exists( Theme_Builder\Conditions::class ) || ! Theme_Builder\Conditions::is_product_archive() ) {
				return null;
			}
			$this->tb_state = 'archive';
			$ids            = [];
			foreach ( $GLOBALS['wp_query']->posts as $post ) {
				if ( 'product' === get_post_type( $post ) ) {
					$ids[] = (int) ( is_object( $post ) ? $post->ID : $post );
				}
			}
			return self::tb_ids_query( $ids );
		}

		$product = null;
		if ( is_singular( 'product' ) ) {
			$product = wc_get_product( get_queried_object_id() );
		} elseif ( self::tb_preview() && class_exists( Quick_View::class ) ) {
			$product = Quick_View::product();
		}
		$ids = [];
		if ( $product ) {
			$limit = max( 1, min( 100, (int) $s['per_page'] ) );
			if ( 'recent' === $source ) {
				$recent = class_exists( Theme_Builder\Theme_Builder::class ) ? Theme_Builder\Theme_Builder::recently_viewed() : [];
				$ids    = array_slice( array_values( array_diff( $recent, [ $product->get_id() ] ) ), 0, $limit );
			} elseif ( 'related' === $source ) {
				$ids = wc_get_related_products( $product->get_id(), $limit );
			} else {
				$ids = 'upsells' === $source ? $product->get_upsell_ids() : $product->get_cross_sell_ids();
				$ids = array_slice( array_filter( array_map( 'intval', $ids ) ), 0, $limit );
			}
		}
		if ( ! $ids && ! self::tb_preview() ) {
			$this->tb_state = 'empty';
		}
		return self::tb_ids_query( array_map( 'intval', $ids ) );
	}

	/**
	 * Theme Builder output around the block: nothing for an empty product source; on archives,
	 * WooCommerce's result count + sorting before the products and pagination after them.
	 */
	public function render_block( $attributes, $content, $block ) {
		$this->tb_state = '';
		$html           = parent::render_block( $attributes, $content, $block );
		$state          = $this->tb_state;
		$this->tb_state = '';
		if ( 'empty' === $state ) {
			return '';
		}
		if ( 'archive' !== $state ) {
			return $html;
		}
		$s = $this->settings;
		wc_setup_loop();
		$before = '';
		if ( 'yes' === ( $s['tb_toolbar'] ?? '' ) ) {
			ob_start();
			woocommerce_result_count();
			woocommerce_catalog_ordering();
			$before = '<div class="shelfgrid-tb-toolbar shelfgrid-d-flex">' . ob_get_clean() . '</div>';
		}
		$after = '';
		if ( 'yes' === ( $s['tb_pagination'] ?? '' ) ) {
			ob_start();
			woocommerce_pagination();
			$links = ob_get_clean();
			$ajax  = 'yes' === ( $s['tb_ajax'] ?? 'yes' ) && ! \SHELFGRID_BC\Plugin::is_editor_preview();
			if ( $ajax ) {
				wp_enqueue_script( Kit_Ajax::TB_SCRIPT );
			}
			$after = '<div class="shelfgrid-tb-pagination"' . ( $ajax ? ' data-tb-ajax="' . esc_attr( (string) ( $s['_id'] ?? '' ) ) . '"' : '' ) . '>' . $links . '</div>';
		}
		wc_reset_loop();
		// Inside the block's wrapper: after its opening tag, before its closing one.
		$open = strpos( $html, '>' );
		$end  = strrpos( $html, '</' );
		if ( false === $open || false === $end || $end <= $open ) {
			return $before . $html . $after;
		}
		return substr( $html, 0, $open + 1 ) . $before . substr( $html, $open + 1, $end - $open - 1 ) . $after . substr( $html, $end );
	}
}
