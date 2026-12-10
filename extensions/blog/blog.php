<?php
/**
 * Blog extension for ShelfGrid: post archive + single post blocks.
 *
 * Archive: Blog Grid (card / overlay styles, AJAX category tabs, six pagination modes, "Use the
 * current archive" for archive templates), Archive Title, Archive Count.
 * Single: Post Content, Post Meta (title / meta / excerpt / share), Breadcrumb, Post Navigation,
 * Related Posts, Comments, Table of Contents, Reading Progress, Author Box.
 *
 * Self-contained extension: everything it needs lives in this folder. Loaded by shelfgrid.php
 * unless switched off (see shelfgrid_extension_enabled()).
 *
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SHELFGRID_BLOG_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHELFGRID_BLOG_URL', plugin_dir_url( __FILE__ ) );
define( 'SHELFGRID_BLOG_DEFER', [ 'in_footer' => true, 'strategy' => 'defer' ] );

/**
 * Block folder => class, in inserter order.
 *
 * @return array<string,string>
 */
function shelfgrid_blog_blocks() {
	return [
		'blog-grid'        => 'Blog_Grid_Block',
		'archive-title'    => 'Archive_Title_Block',
		'archive-count'    => 'Archive_Count_Block',
		'post-content'     => 'Post_Content_Block',
		'post-meta'        => 'Post_Meta_Block',
		'post-breadcrumb'  => 'Breadcrumb_Block',
		'post-nav'         => 'Post_Nav_Block',
		'post-related'     => 'Post_Related_Block',
		'post-comments'    => 'Post_Comments_Block',
		'post-toc'         => 'Post_Toc_Block',
		'reading-progress' => 'Reading_Progress_Block',
		'author-box'       => 'Author_Box_Block',
	];
}

/**
 * Styles and scripts. Block stylesheets load only where their block is (style_handles);
 * the editor loads them all.
 */
function shelfgrid_blog_register_assets() {
	$ver = static function ( $rel ) {
		return (string) filemtime( SHELFGRID_BLOG_PATH . $rel );
	};
	wp_register_style( 'shelfgrid-blog-common', SHELFGRID_BLOG_URL . 'assets/css/blog-common.css', [ 'shelfgrid-bc-frontend' ], $ver( 'assets/css/blog-common.css' ) );
	foreach ( array_keys( shelfgrid_blog_blocks() ) as $dir ) {
		wp_register_style( 'shelfgrid-blog-' . $dir, SHELFGRID_BLOG_URL . 'blocks/' . $dir . '/style.css', [ 'shelfgrid-blog-common' ], $ver( 'blocks/' . $dir . '/style.css' ) );
	}
	wp_register_script( 'shelfgrid-blog-post-share', SHELFGRID_BLOG_URL . 'assets/js/post-share.js', [], $ver( 'assets/js/post-share.js' ), SHELFGRID_BLOG_DEFER );
	wp_register_script( 'shelfgrid-blog-post-toc', SHELFGRID_BLOG_URL . 'assets/js/post-toc.js', [], $ver( 'assets/js/post-toc.js' ), SHELFGRID_BLOG_DEFER );
	wp_register_script( 'shelfgrid-blog-reading-progress', SHELFGRID_BLOG_URL . 'assets/js/reading-progress.js', [], $ver( 'assets/js/reading-progress.js' ), SHELFGRID_BLOG_DEFER );
}

// After ShelfGrid's core (after_setup_theme, 20), which loads the block base classes and traits.
add_action(
	'after_setup_theme',
	static function () {
		if ( ! class_exists( '\SHELFGRID\General_Block_Base' ) ) {
			return;
		}
		require_once SHELFGRID_BLOG_PATH . 'includes/class-pro-badge.php';
		require_once SHELFGRID_BLOG_PATH . 'includes/class-khobish-helper.php';
		require_once SHELFGRID_BLOG_PATH . 'includes/class-grid-loop.php';
		require_once SHELFGRID_BLOG_PATH . 'includes/class-blog-block-base.php';
		\SHELFGRID_BLOG\Grid_Loop::init();

		add_action( 'init', 'shelfgrid_blog_register_assets', 1 );
		add_action(
			'shelfgrid_bc/register_blocks',
			static function ( \SHELFGRID_BC\Plugin $plugin ) {
				foreach ( shelfgrid_blog_blocks() as $dir => $class ) {
					require_once SHELFGRID_BLOG_PATH . 'blocks/' . $dir . '/block.php';
					$class = 'SHELFGRID_BLOG\\Blocks\\' . $class;
					$plugin->register_block( new $class() );
				}
			}
		);
	},
	21
);
