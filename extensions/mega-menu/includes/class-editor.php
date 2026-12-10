<?php
/**
 * Panel content built in the block editor: the hidden post type, the admin REST routes behind
 * the Menus screen modal, and the stripped-down editor screen shown inside its iframe.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Mega_Menu;

defined( 'ABSPATH' ) || exit;

class Editor {

	/** Post type holding panel content that was built in the block editor. */
	const POST_TYPE = 'shelfgrid_mm_content';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'frame_assets' ) );
		add_action( 'enqueue_block_assets', array( __CLASS__, 'canvas_assets' ) );
		add_filter( 'shelfgrid_bc/page_templates/post_types', array( __CLASS__, 'offer_shelfgrid_templates' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'frame_body_class' ) );
		add_filter( 'admin_title', array( __CLASS__, 'frame_title' ), 10, 2 );
	}

	/**
	 * Hidden everywhere except post.php, which the Menus screen opens in an iframe. show_ui must
	 * stay true: post.php refuses post types without it. show_in_rest gives it the block editor.
	 */
	public static function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'Mega menu panels', 'shelfgrid' ),
					'singular_name' => __( 'Mega menu panel', 'shelfgrid' ),
					'edit_item'     => __( 'Edit mega menu panel', 'shelfgrid' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => false,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => true,
				'rewrite'             => false,
				'query_var'           => false,
				'can_export'          => true,
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
				'supports'            => array( 'title', 'editor', 'revisions' ),
			)
		);
	}

	/* ---------- Menus screen REST routes ---------- */

	public static function register_routes() {
		$item_arg = array(
			'id' => array(
				'type'              => 'integer',
				'required'          => true,
				'sanitize_callback' => 'absint',
			),
		);

		register_rest_route(
			Panel::REST_NAMESPACE,
			'/item/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'rest_get_item' ),
					'permission_callback' => array( __CLASS__, 'can_edit_menus' ),
					'args'                => $item_arg,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_save_item' ),
					'permission_callback' => array( __CLASS__, 'can_edit_menus' ),
					'args'                => $item_arg + array(
						'enabled' => array(
							'type'    => 'boolean',
							'default' => false,
						),
						'width'   => array(
							'type'    => 'integer',
							'minimum' => 0,
						),
						'align'   => array(
							'type' => 'string',
							'enum' => Menu_Item_Fields::ALIGNS,
						),
					),
				),
			)
		);

		register_rest_route(
			Panel::REST_NAMESPACE,
			'/item/(?P<id>\d+)/editor',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_editor' ),
				'permission_callback' => array( __CLASS__, 'can_edit_menus' ),
				'args'                => $item_arg,
			)
		);
	}

	/**
	 * @return bool
	 */
	public static function can_edit_menus() {
		return current_user_can( 'edit_theme_options' );
	}

	/**
	 * @param int $item_id Menu item ID.
	 * @return \WP_Post|\WP_Error
	 */
	private static function menu_item( $item_id ) {
		$item = get_post( $item_id );

		if ( ! $item || 'nav_menu_item' !== $item->post_type ) {
			return new \WP_Error( 'shelfgrid_mm_bad_item', __( 'Menu item not found.', 'shelfgrid' ), array( 'status' => 404 ) );
		}

		return $item;
	}

	/**
	 * The label shown in the menu, derived the way core does it: the item's own title, else its object's.
	 *
	 * @param \WP_Post $item Menu item.
	 * @return string
	 */
	private static function item_label( \WP_Post $item ) {
		$setup = wp_setup_nav_menu_item( clone $item );

		return wp_strip_all_tags( isset( $setup->title ) ? $setup->title : $item->post_title );
	}

	/**
	 * @param \WP_Post $item Menu item.
	 * @return array
	 */
	private static function item_settings( \WP_Post $item ) {
		$content_id = Menu_Item_Fields::get_content_id( $item->ID );

		return array(
			'id'            => $item->ID,
			'title'         => self::item_label( $item ),
			'enabled'       => Menu_Item_Fields::TEMPLATE_CONTENT === get_post_meta( $item->ID, Menu_Item_Fields::META_TEMPLATE, true ),
			'content_id'    => $content_id,
			'content_built' => $content_id > 0 && '' !== trim( (string) get_post_field( 'post_content', $content_id ) ),
		) + Menu_Item_Fields::get_layout( $item->ID );
	}

	public static function rest_get_item( \WP_REST_Request $request ) {
		$item = self::menu_item( (int) $request['id'] );

		return is_wp_error( $item ) ? $item : rest_ensure_response( self::item_settings( $item ) );
	}

	public static function rest_save_item( \WP_REST_Request $request ) {
		$item = self::menu_item( (int) $request['id'] );

		if ( is_wp_error( $item ) ) {
			return $item;
		}

		Menu_Item_Fields::save_settings( $item->ID, (bool) $request['enabled'], $request->has_param( 'width' ) ? (int) $request['width'] : null, $request->has_param( 'align' ) ? (string) $request['align'] : null );

		return rest_ensure_response( self::item_settings( $item ) );
	}

	/**
	 * Finds or creates the item's content post and returns the block editor URL for it.
	 */
	public static function rest_editor( \WP_REST_Request $request ) {
		$item = self::menu_item( (int) $request['id'] );

		if ( is_wp_error( $item ) ) {
			return $item;
		}

		$content_id = Menu_Item_Fields::get_content_id( $item->ID );

		if ( ! $content_id ) {
			$title      = self::item_label( $item );
			$content_id = wp_insert_post(
				array(
					'post_type'   => self::POST_TYPE,
					'post_status' => 'publish',
					/* translators: %s: menu item label. */
					'post_title'  => sprintf( __( '%s mega menu', 'shelfgrid' ), $title ?: '#' . $item->ID ),
					'meta_input'  => array(
						'_shelfgrid_mm_menu_item' => $item->ID,
						// Panels are edge to edge, so the editor starts on the ShelfGrid Canvas template when that plugin is active.
						'_wp_page_template'    => self::default_template(),
					),
				),
				true
			);

			if ( is_wp_error( $content_id ) ) {
				return $content_id;
			}

			update_post_meta( $item->ID, Menu_Item_Fields::META_CONTENT, $content_id );
		}

		if ( ! current_user_can( 'edit_post', $content_id ) ) {
			return new \WP_Error( 'shelfgrid_mm_forbidden', __( 'You cannot edit this panel.', 'shelfgrid' ), array( 'status' => 403 ) );
		}

		return rest_ensure_response(
			array(
				'content_id' => $content_id,
				'url'        => add_query_arg(
					array(
						'post'   => $content_id,
						'action' => 'edit',
					),
					admin_url( 'post.php' )
				),
			)
		);
	}

	/* ---------- Full-width editing ---------- */

	/**
	 * @return string Template slug for new panel posts: ShelfGrid Canvas when shelfgrid
	 *                provides it, else the default.
	 */
	private static function default_template() {
		$templates = get_page_templates( null, self::POST_TYPE );

		return in_array( 'shelfgrid_canvas', $templates, true ) ? 'shelfgrid_canvas' : 'default';
	}

	/**
	 * shelfgrid_bc/page_templates/post_types: the Canvas and Full Width templates are offered on panel
	 * posts too. They are not public, so they are left out of that plugin's default list.
	 *
	 * @param string[] $post_types Post types that get the templates.
	 * @return string[]
	 */
	public static function offer_shelfgrid_templates( $post_types ) {
		$post_types[] = self::POST_TYPE;

		return array_unique( $post_types );
	}

	/**
	 * Inside the editor (and its iframe): top-level blocks drop the theme's content width, so the
	 * canvas is as wide as the panel will be. Works with or without shelfgrid.
	 */
	public static function canvas_assets() {
		if ( ! is_admin() || ! self::is_frame_screen() ) {
			return;
		}

		wp_enqueue_style(
			'shelfgrid-mega-menu-editor-canvas',
			SHELFGRID_MEGA_URL . 'includes/assets/css/editor-canvas.css',
			array(),
			SHELFGRID_VERSION
		);
	}

	/* ---------- The editor screen inside the iframe ---------- */

	/**
	 * @return bool True on the block editor screen of a panel post.
	 */
	private static function is_frame_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen && 'post' === $screen->base && self::POST_TYPE === $screen->post_type;
	}

	/**
	 * The screen only ever appears inside the Menus screen modal, so the admin menu, toolbar and
	 * footer are dropped and the editor fills the frame.
	 */
	public static function frame_assets() {
		if ( ! self::is_frame_screen() ) {
			return;
		}

		wp_enqueue_style(
			'shelfgrid-mega-menu-frame',
			SHELFGRID_MEGA_URL . 'includes/assets/css/editor-frame.css',
			array(),
			SHELFGRID_VERSION
		);
	}

	/**
	 * @param string $classes Body classes.
	 * @return string
	 */
	public static function frame_body_class( $classes ) {
		return self::is_frame_screen() ? $classes . ' shelfgrid-mm-frame' : $classes;
	}

	/**
	 * @param string $admin_title Full title.
	 * @param string $title       Screen title.
	 * @return string
	 */
	public static function frame_title( $admin_title, $title ) {
		return self::is_frame_screen() ? __( 'Mega menu panel', 'shelfgrid' ) : $admin_title;
	}

	/**
	 * Removes the content post of a deleted menu item.
	 *
	 * @param int $item_id Menu item ID.
	 */
	public static function delete_content_for( $item_id ) {
		$content_id = (int) get_post_meta( $item_id, Menu_Item_Fields::META_CONTENT, true );

		if ( $content_id && self::POST_TYPE === get_post_type( $content_id ) ) {
			wp_delete_post( $content_id, true );
		}
	}
}
