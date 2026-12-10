<?php
/**
 * Mega Menu module: a top-level classic menu item opens a panel built in the block editor
 * (Appearance → Menus → Mega menu). Used two ways:
 * - horizontal header menus (Menu block, or any wp_nav_menu() without its own walker) through
 *   Walker + shelfgrid-mega-menu.js / .css, with per-item panel width and position;
 * - the Vertical Menu block, which prints its own markup and fills panels through
 *   window.shelfgridMegaMenu.loadPanel (same script).
 * Every item can also carry an icon (Menu_Item_Icon). See README.md in this folder.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Mega_Menu;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-panel.php';
require_once __DIR__ . '/class-editor.php';
require_once __DIR__ . '/class-menu-item-fields.php';
require_once __DIR__ . '/class-walker.php';
require_once __DIR__ . '/class-menu-item-icon.php';

class Mega_Menu {

	/** Front-end script handle (panel loading + horizontal menu behaviour). */
	const SCRIPT = 'shelfgrid-mega-menu';

	/**
	 * Autoloaded flag: 1 when at least one menu item uses a panel. Front-end assets and the
	 * walker only switch on while it is set, so sites without panels pay nothing.
	 */
	const OPTION_ACTIVE = 'shelfgrid_mm_active';

	/** @var Mega_Menu|null */
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {
		Panel::init();
		Editor::init();
		Menu_Item_Fields::init();
		Menu_Item_Icon::init();

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'enqueue_block_assets', array( $this, 'enqueue_editor_assets' ) );
		// The panel post is removed before_delete_post: by deleted_post the item's meta (which names
		// its panel post) is already gone. The flag is recounted once the item is gone.
		add_action( 'before_delete_post', array( $this, 'on_delete_post' ), 10, 2 );
		add_action( 'deleted_post', array( $this, 'on_deleted_post' ), 10, 2 );
		add_action( 'init', array( __CLASS__, 'register_list_style' ) );
		// Sites that had panels before the flag existed (no activation run since): count once.
		if ( false === get_option( self::OPTION_ACTIVE ) ) {
			add_action( 'init', array( __CLASS__, 'refresh_active_flag' ) );
		}
		add_filter( 'wp_nav_menu_args', array( $this, 'use_walker' ) );
		add_filter( 'wp_nav_menu_objects', array( Walker::class, 'annotate_items' ) );
	}

	/**
	 * @return bool
	 */
	public static function is_active() {
		return (bool) get_option( self::OPTION_ACTIVE );
	}

	/**
	 * Recounts menu items that use a panel. Runs on activation, after menu items are saved and
	 * after a menu item is deleted.
	 */
	public static function refresh_active_flag() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a one-off recount on save; its result is cached in the OPTION_ACTIVE option.
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = %s AND pm.meta_value = %s AND p.post_type = 'nav_menu_item'",
				Menu_Item_Fields::META_TEMPLATE,
				Menu_Item_Fields::TEMPLATE_CONTENT
			)
		);

		update_option( self::OPTION_ACTIVE, $count > 0 ? 1 : 0, true );
		wp_cache_delete( 'items_with_panels', 'shelfgrid_mega_menu' ); // Menu items changed: drop Menu_Item_Fields' cached list.
	}

	/**
	 * @param int           $post_id Deleted post ID.
	 * @param \WP_Post|null $post    Deleted post.
	 */
	public function on_delete_post( $post_id, $post = null ) {
		if ( $post && 'nav_menu_item' === $post->post_type ) {
			Editor::delete_content_for( $post_id );
		}
	}

	/**
	 * @param int           $post_id Deleted post ID.
	 * @param WP_Post|null $post    Deleted post.
	 */
	public function on_deleted_post( $post_id, $post = null ) {
		if ( $post && 'nav_menu_item' === $post->post_type ) {
			self::refresh_active_flag();
		}
	}

	/**
	 * "No bullets" style for the core List block, for the link columns in panels. Core's List
	 * has no list-style control, and a hand-written `list-style:none` in its style attribute fails
	 * block validation. Panel HTML arrives over REST without inline styles, so vertical-menu.css
	 * repeats the rule for panels.
	 */
	public static function register_list_style() {
		register_block_style(
			'core/list',
			array(
				'name'         => 'shelfgrid-plain',
				'label'        => __( 'No bullets', 'shelfgrid' ),
				'inline_style' => '.wp-block-list.is-style-shelfgrid-plain { list-style: none; }',
			)
		);
	}

	public function enqueue_assets() {
		if ( ! self::is_active() ) {
			return;
		}

		// The stylesheet is small (about 4 KB), so it is printed inline rather than fetched: a
		// separate stylesheet is render-blocking and costs a round trip before first paint.
		$css = file_get_contents( SHELFGRID_MEGA_PATH . 'includes/assets/css/shelfgrid-mega-menu.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.

		wp_register_style( 'shelfgrid-mega-menu', false, array(), SHELFGRID_VERSION );
		wp_enqueue_style( 'shelfgrid-mega-menu' );
		wp_add_inline_style( 'shelfgrid-mega-menu', preg_replace( '#/\*.*?\*/#s', '', (string) $css ) );

		self::register_script();
		wp_enqueue_script( 'shelfgrid-mega-menu' );
	}

	/**
	 * The front-end script with its config. Shared by the front end and the editor canvas.
	 */
	public static function register_script() {
		if ( wp_script_is( 'shelfgrid-mega-menu', 'registered' ) ) {
			return;
		}

		wp_register_script(
			self::SCRIPT,
			SHELFGRID_MEGA_URL . 'includes/assets/js/shelfgrid-mega-menu.js',
			array(),
			SHELFGRID_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		wp_localize_script(
			'shelfgrid-mega-menu',
			'shelfgridMegaMenu',
			array(
				'restUrl' => esc_url_raw( rest_url( Panel::REST_NAMESPACE . '/panel/' ) ),
				// Fallback when the REST request fails: admin-ajax with the same data.
				'ajaxUrl' => esc_url_raw( add_query_arg( 'action', Panel::AJAX_ACTION, admin_url( 'admin-ajax.php' ) ) ),
				'i18n'    => array(
					'loading' => __( 'Loading…', 'shelfgrid' ),
					'error'   => __( 'This menu could not be loaded. Open it again to retry.', 'shelfgrid' ),
				),
			)
		);
	}

	/**
	 * Block editor canvas (enqueue_block_assets runs inside the editor iframe too): the same
	 * script and stylesheet as the front end, so the Menu block's panels open while editing.
	 * The stylesheet is a file here, not inline: the front end's inline handle is not copied
	 * into the iframe.
	 */
	public function enqueue_editor_assets() {
		if ( ! is_admin() || ! self::is_active() ) {
			return;
		}

		wp_enqueue_style(
			'shelfgrid-mega-menu-editor',
			SHELFGRID_MEGA_URL . 'includes/assets/css/shelfgrid-mega-menu.css',
			array(),
			SHELFGRID_VERSION
		);

		self::register_script();
		wp_enqueue_script( 'shelfgrid-mega-menu' );
	}

	/**
	 * Swaps in the panel walker for menus that do not bring their own walker.
	 *
	 * @param array $args wp_nav_menu() arguments.
	 * @return array
	 */
	public function use_walker( $args ) {
		if ( ! self::is_active() || ! empty( $args['walker'] ) ) {
			return $args;
		}

		$args['walker']     = new Walker();
		$args['menu_class'] = trim( ( isset( $args['menu_class'] ) ? $args['menu_class'] : 'menu' ) . ' shelfgrid-mm-nav' );

		return $args;
	}
}
