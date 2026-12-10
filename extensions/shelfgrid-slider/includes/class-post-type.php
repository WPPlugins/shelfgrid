<?php
/**
 * The "Sliders" post type. One post = one slider: its content is a single
 * ShelfGrid Slider block whose slides are the block's inner blocks.
 *
 * @package SHELFGRID_Prime_Slider
 */

namespace SHELFGRID_PS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Post_Type {

	const NAME = 'shelfgrid_slider';

	public static function init() {
		add_action( 'init', [ __CLASS__, 'register' ], 5 );
		add_filter( 'manage_' . self::NAME . '_posts_columns', [ __CLASS__, 'columns' ] );
		add_action( 'manage_' . self::NAME . '_posts_custom_column', [ __CLASS__, 'column' ], 10, 2 );
		add_filter( 'wp_robots', [ __CLASS__, 'robots' ] );
		add_filter( 'allowed_block_types_all', [ __CLASS__, 'allowed_blocks' ], 10, 2 );
		add_action( 'admin_head', [ __CLASS__, 'admin_css' ] );
		// Under ShelfGrid, after Theme Builder (25), only while this extension is on.
		add_action( 'admin_menu', [ __CLASS__, 'admin_menu' ], 26 );
		add_filter( 'parent_file', [ __CLASS__, 'parent_file' ] );
		add_filter( 'submenu_file', [ __CLASS__, 'submenu_file' ] );
	}

	public static function admin_menu() {
		add_submenu_page( 'shelfgrid', 'Sliders', 'Sliders', 'edit_posts', 'edit.php?post_type=' . self::NAME );
	}

	private static function is_slider_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && self::NAME === $screen->post_type;
	}

	public static function parent_file( $file ) {
		return self::is_slider_screen() ? 'shelfgrid' : $file;
	}

	public static function submenu_file( $file ) {
		return self::is_slider_screen() ? 'edit.php?post_type=' . self::NAME : $file;
	}

	public static function register() {
		register_post_type(
			self::NAME,
			[
				'labels'              => [
					'name'               => 'Sliders',
					'singular_name'      => 'Slider',
					'menu_name'          => 'Sliders',
					'add_new'            => 'Add Slider',
					'add_new_item'       => 'Add New Slider',
					'edit_item'          => 'Edit Slider',
					'new_item'           => 'New Slider',
					'view_item'          => 'Preview Slider',
					'search_items'       => 'Search Sliders',
					'not_found'          => 'No sliders yet.',
					'not_found_in_trash' => 'No sliders in Trash.',
					'all_items'          => 'All Sliders',
				],
				'public'              => false,
				'publicly_queryable'  => true, // the editor's Preview button needs a URL.
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => false, // added under ShelfGrid by admin_menu().
				'show_in_nav_menus'   => false,
				'show_in_rest'        => true,
				'has_archive'         => false,
				'rewrite'             => [ 'slug' => 'shelfgrid-slider', 'with_front' => false ],
				'menu_position'       => 21,
				'menu_icon'           => 'dashicons-images-alt2',
				'supports'            => [ 'title', 'editor', 'revisions', 'custom-fields' ],
			]
		);
	}

	/**
	 * Slider posts hold one slider; the inserter there offers the slider block
	 * (for the Patterns tab) plus everything that may go inside a slide.
	 *
	 * @param bool|string[]            $allowed Allowed block names.
	 * @param \WP_Block_Editor_Context $context Editor context.
	 * @return bool|string[]
	 */
	public static function allowed_blocks( $allowed, $context ) {
		if ( empty( $context->post ) || self::NAME !== $context->post->post_type ) {
			return $allowed;
		}
		if ( true !== $allowed && is_array( $allowed ) ) {
			return $allowed;
		}
		$names = array_keys( \WP_Block_Type_Registry::get_instance()->get_all_registered() );
		return array_values( array_diff( $names, [ 'shelfgrid/prime-slider-embed' ] ) );
	}

	public static function columns( $columns ) {
		$out = [];
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['shelfgrid_ps_slides']    = 'Slides';
				$out['shelfgrid_ps_shortcode'] = 'Shortcode';
			}
		}
		return $out;
	}

	public static function column( $column, $post_id ) {
		if ( 'shelfgrid_ps_shortcode' === $column ) {
			printf(
				'<input type="text" readonly class="shelfgrid-ps-shortcode" value="%s" onclick="this.select()" />',
				esc_attr( '[shelfgrid_slider id="' . (int) $post_id . '"]' )
			);
		} elseif ( 'shelfgrid_ps_slides' === $column ) {
			echo absint( substr_count( (string) get_post_field( 'post_content', $post_id ), '<!-- wp:shelfgrid/prime-slide ' ) + substr_count( (string) get_post_field( 'post_content', $post_id ), '<!-- wp:shelfgrid/prime-slide -->' ) );
		}
	}

	public static function admin_css() {
		$screen = get_current_screen();
		if ( $screen && 'edit-' . self::NAME === $screen->id ) {
			echo '<style>.shelfgrid-ps-shortcode{width:100%;max-width:230px;font-family:monospace;font-size:12px}.column-shelfgrid_ps_slides{width:70px}</style>';
		}
	}

	/**
	 * A slider's own URL only exists for previews: keep it out of search engines.
	 *
	 * @param array $robots Robots directives.
	 * @return array
	 */
	public static function robots( $robots ) {
		if ( is_singular( self::NAME ) ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}
}
