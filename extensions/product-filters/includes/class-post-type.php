<?php
/**
 * "Product Filters" post type: one post = one filter panel, built from the filter blocks
 * (search, checkbox list, dropdown, swatches, price slider, rating, toggles, active filters …).
 * Place a panel anywhere with the Product Filter (saved) block or [shelfgrid_filter id=""].
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID_PF;

defined( 'ABSPATH' ) || exit;

final class Post_Type {

	const NAME = 'shelfgrid_filter';

	/** Option holding the id of the seeded starter panel. */
	const SEEDED = 'shelfgrid_pf_seeded';

	/** @var int[] Panels being rendered (guards a panel that embeds itself). */
	private static $stack = [];

	public static function init() {
		add_action( 'init', [ __CLASS__, 'register' ], 5 );
		add_action( 'init', [ __CLASS__, 'maybe_seed' ], 30 );
		// Under ShelfGrid, after Sliders (26), only while this extension is on.
		add_action( 'admin_menu', [ __CLASS__, 'admin_menu' ], 27 );
		add_filter( 'parent_file', [ __CLASS__, 'parent_file' ] );
		add_filter( 'submenu_file', [ __CLASS__, 'submenu_file' ] );
		add_filter( 'manage_' . self::NAME . '_posts_columns', [ __CLASS__, 'columns' ] );
		add_action( 'manage_' . self::NAME . '_posts_custom_column', [ __CLASS__, 'column' ], 10, 2 );
		add_filter( 'wp_robots', [ __CLASS__, 'robots' ] );
		add_filter( 'shelfgrid_bc/query_options/shelfgrid-filters', [ __CLASS__, 'options' ], 10, 2 );
		add_shortcode( 'shelfgrid_filter', [ __CLASS__, 'shortcode' ] );
	}

	public static function register() {
		register_post_type(
			self::NAME,
			[
				'labels'              => [
					'name'               => 'Product Filters',
					'singular_name'      => 'Product Filter',
					'menu_name'          => 'Product Filters',
					'add_new'            => 'Add Filter',
					'add_new_item'       => 'Add New Product Filter',
					'edit_item'          => 'Edit Product Filter',
					'new_item'           => 'New Product Filter',
					'view_item'          => 'Preview Product Filter',
					'search_items'       => 'Search Product Filters',
					'not_found'          => 'No product filters yet.',
					'not_found_in_trash' => 'No product filters in Trash.',
					'all_items'          => 'All Product Filters',
				],
				'public'              => false,
				'publicly_queryable'  => true, // The editor's Preview button needs a URL.
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => false, // Added under ShelfGrid by admin_menu().
				'show_in_nav_menus'   => false,
				'show_in_rest'        => true,
				'has_archive'         => false,
				'rewrite'             => [ 'slug' => 'shelfgrid-filter', 'with_front' => false ],
				'supports'            => [ 'title', 'editor', 'revisions' ],
				'template'            => [
					[ 'shelfgrid/filter-search' ],
					[ 'shelfgrid/filter-checkbox', [ 'taxonomy' => 'product_cat' ] ],
					[ 'shelfgrid/filter-price' ],
				],
			]
		);
	}

	public static function admin_menu() {
		add_submenu_page( 'shelfgrid', 'Product Filters', 'Product Filters', 'edit_posts', 'edit.php?post_type=' . self::NAME );
	}

	private static function is_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && self::NAME === $screen->post_type;
	}

	public static function parent_file( $file ) {
		return self::is_screen() ? 'shelfgrid' : $file;
	}

	public static function submenu_file( $file ) {
		return self::is_screen() ? 'edit.php?post_type=' . self::NAME : $file;
	}

	public static function columns( $columns ) {
		$out = [];
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['shelfgrid_pf_shortcode'] = 'Shortcode';
			}
		}
		return $out;
	}

	public static function column( $column, $post_id ) {
		if ( 'shelfgrid_pf_shortcode' === $column ) {
			printf(
				'<input type="text" readonly style="width:100%%;max-width:230px;font-family:monospace;font-size:12px" value="%s" onclick="this.select()" />',
				esc_attr( '[shelfgrid_filter id="' . (int) $post_id . '"]' )
			);
		}
	}

	public static function robots( $robots ) {
		if ( is_singular( self::NAME ) ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}

	/** Options of the Product Filter (saved) block's picker. */
	public static function options( $options, $request ) {
		$args    = [
			'post_type'      => self::NAME,
			'post_status'    => [ 'publish', 'draft', 'private', 'future' ],
			'posts_per_page' => 50,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		];
		$search  = (string) $request->get_param( 'search' );
		$include = $request->get_param( 'include' );
		if ( '' !== $search ) {
			$args['s'] = $search;
		}
		if ( $include ) {
			$args['post__in'] = array_map( 'intval', (array) ( is_string( $include ) ? explode( ',', $include ) : $include ) );
		}
		$out = [];
		foreach ( get_posts( $args ) as $post ) {
			$out[] = [
				'value' => (string) $post->ID,
				'label' => ( '' !== $post->post_title ? $post->post_title : '(no title)' ) . ' #' . $post->ID,
				'sub'   => 'publish' === $post->post_status ? '' : $post->post_status,
			];
		}
		return $out;
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( [ 'id' => 0 ], $atts, 'shelfgrid_filter' );
		return self::render( (int) $atts['id'] );
	}

	/**
	 * Render a saved filter panel.
	 *
	 * @param int $id Post id.
	 * @return string
	 */
	public static function render( $id ) {
		$post = get_post( $id );
		if ( ! $post || self::NAME !== $post->post_type || in_array( $post->ID, self::$stack, true ) ) {
			return '';
		}
		if ( 'publish' !== $post->post_status && ! current_user_can( 'edit_post', $post->ID ) ) {
			return '';
		}
		self::$stack[] = $post->ID;
		$html          = '';
		foreach ( parse_blocks( $post->post_content ) as $parsed ) {
			if ( empty( $parsed['blockName'] ) ) {
				continue;
			}
			// postId context = the panel post, so its CSS file is the one loaded.
			$html .= ( new \WP_Block( $parsed, [ 'postId' => $post->ID, 'postType' => $post->post_type ] ) )->render();
		}
		array_pop( self::$stack );
		return $html;
	}

	/** A starter panel, so the picker is never empty: search, categories, price, swatches, brand, rating, stock, sale. */
	public static function maybe_seed() {
		if ( ! is_admin() || get_option( self::SEEDED ) || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$blocks = [
			'<!-- wp:shelfgrid/filter-active {"_id":"pfa0001"} /-->',
			'<!-- wp:shelfgrid/filter-search {"_id":"pfs0001"} /-->',
			'<!-- wp:shelfgrid/filter-checkbox {"_id":"pfc0001","taxonomy":"product_cat","title":"Categories"} /-->',
			'<!-- wp:shelfgrid/filter-price {"_id":"pfp0001"} /-->',
		];
		if ( taxonomy_exists( 'pa_color' ) ) {
			$blocks[] = '<!-- wp:shelfgrid/filter-swatches {"_id":"pfw0001","taxonomy":"pa_color","title":"Colour"} /-->';
		}
		if ( taxonomy_exists( 'pa_size' ) ) {
			$blocks[] = '<!-- wp:shelfgrid/filter-swatches {"_id":"pfw0002","taxonomy":"pa_size","title":"Size","display":"button"} /-->';
		}
		if ( taxonomy_exists( 'product_brand' ) ) {
			$blocks[] = '<!-- wp:shelfgrid/filter-dropdown {"_id":"pfd0001","taxonomy":"product_brand","title":"Brand"} /-->';
		}
		$blocks[] = '<!-- wp:shelfgrid/filter-rating {"_id":"pfr0001"} /-->';
		$blocks[] = '<!-- wp:shelfgrid/filter-toggle {"_id":"pft0001","filter":"stock"} /-->';
		$blocks[] = '<!-- wp:shelfgrid/filter-toggle {"_id":"pft0002","filter":"sale"} /-->';
		$id       = wp_insert_post(
			[
				'post_type'    => self::NAME,
				'post_status'  => 'publish',
				'post_title'   => 'Shop Sidebar Filters',
				'post_content' => implode( "\n\n", $blocks ),
			]
		);
		update_option( self::SEEDED, (int) $id, false );
	}
}
