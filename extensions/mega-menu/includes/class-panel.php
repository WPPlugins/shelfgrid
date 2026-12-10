<?php
/**
 * Panel content: renders the template page on demand, caches it and serves it over REST.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Mega_Menu;

defined( 'ABSPATH' ) || exit;

class Panel {

	const REST_NAMESPACE = 'shelfgrid-mega-menu/v1';

	/** admin-ajax action: the same panel data for sites where the REST API is blocked or disabled. */
	const AJAX_ACTION = 'shelfgrid_mm_panel';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( __CLASS__, 'ajax_panel' ) );
		add_action( 'wp_ajax_nopriv_' . self::AJAX_ACTION, array( __CLASS__, 'ajax_panel' ) );
	}

	/**
	 * admin-ajax.php?action=shelfgrid_mm_panel&id={page_id}: the fallback the front-end script uses
	 * when the REST request fails (REST disabled by a plugin, blocked by a firewall, 403/404…).
	 * Same data and the same cache as the REST route; no nonce, since the REST route is public too.
	 */
	public static function ajax_panel() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public read, like the REST route.
		$data = self::get_data( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0 );

		if ( is_wp_error( $data ) ) {
			$status = $data->get_error_data();
			wp_send_json_error( array( 'message' => $data->get_error_message() ), is_array( $status ) && isset( $status['status'] ) ? (int) $status['status'] : 404 );
		}

		header( 'Cache-Control: public, max-age=300' );
		wp_send_json_success( $data );
	}

	public static function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/panel/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_panel' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function rest_panel( \WP_REST_Request $request ) {
		$data = self::get_data( (int) $request['id'] );

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$response = rest_ensure_response( $data );
		$response->header( 'Cache-Control', 'public, max-age=300' );

		return $response;
	}

	/**
	 * Panel data for a template page: rendered HTML plus the stylesheets and scripts it needs.
	 *
	 * @param int $page_id Template page ID.
	 * @return array|\WP_Error
	 */
	public static function get_data( $page_id ) {
		$page = $page_id ? get_post( $page_id ) : null;

		if ( ! $page || Editor::POST_TYPE !== $page->post_type || 'publish' !== $page->post_status ) {
			return new \WP_Error( 'shelfgrid_mm_not_found', __( 'Menu panel not found.', 'shelfgrid' ), array( 'status' => 404 ) );
		}

		if ( post_password_required( $page ) ) {
			return new \WP_Error( 'shelfgrid_mm_protected', __( 'This page is password protected.', 'shelfgrid' ), array( 'status' => 403 ) );
		}

		$key    = 'shelfgrid_mm_' . $page->ID . '_' . md5( $page->post_modified_gmt . '|' . get_locale() . '|' . SHELFGRID_VERSION );
		$cached = get_transient( $key );

		if ( is_array( $cached ) ) {
			return $cached;
		}

		$data = self::render( $page );

		/**
		 * Filters how long a rendered panel stays cached.
		 *
		 * @param int      $ttl  Seconds. Default one hour.
		 * @param \WP_Post $page Template page.
		 */
		set_transient( $key, $data, (int) apply_filters( 'shelfgrid_mega_menu_panel_cache_ttl', HOUR_IN_SECONDS, $page ) );

		return $data;
	}

	/**
	 * Markup for a panel that the walker prints. The page content goes straight inside it, added
	 * by the front-end script on first open; the panel itself has no padding, border or background,
	 * so the blocks inside decide the look.
	 *
	 * @param string $panel_id Element ID.
	 * @param int    $page_id  Template page ID.
	 * @param string $label    Accessible name (the menu item title).
	 * @param array  $layout   Optional { width: px (0 = full width), align: 'center'|'item' } from Menu_Item_Fields::get_layout().
	 * @return string
	 */
	public static function placeholder( $panel_id, $page_id, $label, array $layout = array() ) {
		$width = isset( $layout['width'] ) ? (int) $layout['width'] : 0;
		$size  = $width > 0 ? sprintf( ' data-shelfgrid-mm-width="%d" data-shelfgrid-mm-align="%s"', $width, esc_attr( isset( $layout['align'] ) ? $layout['align'] : 'center' ) ) : '';

		return sprintf(
			'<div id="%1$s" class="shelfgrid-mm__panel" role="region" aria-label="%2$s" data-shelfgrid-mm-page="%3$d"%4$s data-state="idle" aria-busy="false" hidden></div>',
			esc_attr( $panel_id ),
			esc_attr( $label ),
			(int) $page_id,
			$size
		);
	}

	/**
	 * Unique element ID for a panel. A menu rendered twice on one page gets a numbered suffix.
	 *
	 * @param int $item_id Menu item ID.
	 * @return string
	 */
	public static function unique_id( $item_id ) {
		static $seen = array();

		$base          = 'shelfgrid-mm-panel-' . (int) $item_id;
		$seen[ $base ] = isset( $seen[ $base ] ) ? $seen[ $base ] + 1 : 1;

		return 1 === $seen[ $base ] ? $base : $base . '-' . $seen[ $base ];
	}

	/**
	 * @param \WP_Post $page Template page.
	 * @return array
	 */
	private static function render( \WP_Post $page ) {
		$styles  = wp_styles();
		$scripts = wp_scripts();

		// Everything already queued or printed on the page is skipped, so only new assets come back.
		$style_skip  = array_merge( $styles->queue, $styles->done );
		$script_skip = array_merge( $scripts->queue, $scripts->done );

		global $post;
		$previous = $post;
		$post     = $page; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the_content hooks read the global.
		setup_postdata( $page );

		$html = apply_filters( 'the_content', $page->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.

		$post = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		/**
		 * Filters the HTML of a panel before it is cached.
		 *
		 * @param string   $html Panel HTML.
		 * @param \WP_Post $page Template page.
		 */
		$html = apply_filters( 'shelfgrid_mega_menu_panel_html', $html, $page );

		return array(
			'html'    => $html,
			'styles'  => self::collect( $styles, array_diff( $styles->queue, $style_skip ), $style_skip ),
			'scripts' => self::collect( $scripts, array_diff( $scripts->queue, $script_skip ), $script_skip ),
		);
	}

	/**
	 * @param \WP_Dependencies $deps   WP_Styles or WP_Scripts.
	 * @param array            $handles Newly queued handles.
	 * @param array            $skip    Handles already on the page.
	 * @return array List of [ 'src' => string, 'media' => string ] in load order.
	 */
	private static function collect( \WP_Dependencies $deps, array $handles, array $skip ) {
		$ordered = array();
		$seen    = array();

		foreach ( $handles as $handle ) {
			self::resolve( $deps, $handle, $skip, $ordered, $seen );
		}

		$assets = array();

		foreach ( $ordered as $handle ) {
			$src = self::asset_src( $deps, $handle );

			if ( '' === $src ) {
				continue;
			}

			$media = isset( $deps->registered[ $handle ]->args ) && is_string( $deps->registered[ $handle ]->args )
				? $deps->registered[ $handle ]->args
				: 'all';

			$assets[] = array(
				'src'   => $src,
				'media' => $media,
			);
		}

		return $assets;
	}

	/**
	 * Depth-first walk so dependencies come before the handles that need them.
	 *
	 * @param \WP_Dependencies $deps    Dependency registry.
	 * @param string           $handle  Handle to resolve.
	 * @param array            $skip    Handles to leave out.
	 * @param array            $ordered Output, passed by reference.
	 * @param array            $seen    Visited handles, passed by reference.
	 */
	private static function resolve( \WP_Dependencies $deps, $handle, array $skip, array &$ordered, array &$seen ) {
		if ( isset( $seen[ $handle ] ) || in_array( $handle, $skip, true ) || ! isset( $deps->registered[ $handle ] ) ) {
			return;
		}

		$seen[ $handle ] = true;

		foreach ( (array) $deps->registered[ $handle ]->deps as $dep ) {
			self::resolve( $deps, $dep, $skip, $ordered, $seen );
		}

		$ordered[] = $handle;
	}

	/**
	 * @param \WP_Dependencies $deps   Dependency registry.
	 * @param string           $handle Handle.
	 * @return string Absolute URL, or '' for handles without a file.
	 */
	private static function asset_src( \WP_Dependencies $deps, $handle ) {
		$dep = $deps->registered[ $handle ];

		if ( ! is_string( $dep->src ) || '' === $dep->src ) {
			return '';
		}

		$src = $dep->src;

		if ( ! preg_match( '#^(https?:)?//#', $src ) ) {
			$src = $deps->base_url . $src;
		}

		if ( is_string( $dep->ver ) && '' !== $dep->ver ) {
			$src = add_query_arg( 'ver', $dep->ver, $src );
		}

		return $src;
	}
}
