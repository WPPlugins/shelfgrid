<?php
/**
 * AJAX paging and category filter for the card kit blocks (Product_Card_Kit trait).
 *
 * The block's saved attributes are stored once on the server (an option per distinct block
 * configuration, see box_data()), and .shelfgrid-kc-paged carries only the short key, the block
 * _id, a Theme Builder flag and the paging type. The script (assets/js/kit-paging.js) posts the key
 * back with the page and category it wants, and this endpoint renders the block again with that
 * request in Kit_Ajax::$request. The script then takes the cards and the pagination from the
 * returned markup. Visitors can only name blocks the site itself stored.
 *
 *   POST /wp-json/shelfgrid/v1/kit-page  { k, page, term, url, pf } → { html }
 *
 * Markup printed before the key existed (page caches) posts { block, attrs, sig } instead; that
 * signed form is still accepted.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Kit_Ajax {

	const SCRIPT = 'shelfgrid-kit-paging';

	/** Theme Builder archive pagination (WooCommerce's page links) loaded in place. */
	const TB_SCRIPT = 'shelfgrid-tb-paging';

	/** @var array|null [ id, page, term, url ] while the endpoint renders a block. */
	public static $request = null;

	public static function init() {
		add_action( 'rest_api_init', [ __CLASS__, 'routes' ] );
		add_action( 'init', [ __CLASS__, 'register_script' ], 6 );
	}

	public static function register_script() {
		// filemtime: browsers must not keep an old copy that posts a payload the markup no longer has.
		wp_register_script( self::SCRIPT, SHELFGRID_URL . 'assets/js/kit-paging.js', [], SHELFGRID_VERSION . '.' . filemtime( SHELFGRID_PATH . 'assets/js/kit-paging.js' ), [ 'in_footer' => true, 'strategy' => 'defer' ] );
		wp_localize_script( self::SCRIPT, 'shelfgridKitPaging', [ 'rest' => esc_url_raw( rest_url( 'shelfgrid/v1/kit-page' ) ) ] );
		wp_register_script( self::TB_SCRIPT, SHELFGRID_URL . 'assets/js/tb-paging.js', [], SHELFGRID_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
	}

	/** Option name prefix of a stored block configuration ( prefix . key ). */
	const STORE = 'shelfgrid_kc_';

	/** @return string Signature of a block's attributes (legacy payloads only). */
	public static function sign( $block, $attrs_json ) {
		return wp_hash( 'shelfgrid-kit|' . $block . '|' . $attrs_json );
	}

	/**
	 * Data for a block's .shelfgrid-kc-paged box: stores the block's saved attributes under a key
	 * (once per distinct configuration; add_option() is a no-op when it exists) and returns the
	 * small payload printed in data-shelfgrid-kc.
	 *
	 * @param string $block Block name.
	 * @param array  $attrs Saved block attributes.
	 * @param string $type  Paging type ('' when the block isn't paged).
	 * @return array { k, id, tb?, type }
	 */
	public static function box_data( $block, array $attrs, $type = '' ) {
		$json = (string) wp_json_encode( $attrs );
		$key  = substr( md5( $block . '|' . $json ), 0, 16 );
		add_option( self::STORE . $key, [ 'block' => $block, 'attrs' => $json ], '', false );
		$data = [ 'k' => $key, 'id' => (string) ( $attrs['_id'] ?? '' ) ];
		// Product Filters skips Theme Builder blocks (they show the shop's own query).
		if ( 'yes' === ( $attrs['theme_builder'] ?? '' ) ) {
			$data['tb'] = 1;
		}
		$data['type'] = (string) $type;
		return $data;
	}

	public static function routes() {
		register_rest_route(
			'shelfgrid/v1',
			'/kit-page',
			[
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => [ __CLASS__, 'page' ],
				'args'                => [
					'k'     => [ 'type' => 'string', 'default' => '' ],
					// Legacy signed payload (markup printed before the key existed).
					'block' => [ 'type' => 'string', 'default' => '' ],
					'attrs' => [ 'type' => 'string', 'default' => '' ],
					'sig'   => [ 'type' => 'string', 'default' => '' ],
					'page'  => [ 'type' => 'integer', 'default' => 1 ],
					'term'  => [ 'type' => 'integer', 'default' => 0 ],
					'url'   => [ 'type' => 'string', 'default' => '' ],
					'pf'    => [ 'type' => 'boolean', 'default' => false ],
				],
			]
		);
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function page( \WP_REST_Request $request ) {
		$key = (string) $request['k'];
		if ( '' !== $key ) {
			$stored = preg_match( '/^[a-f0-9]{16}$/', $key ) ? get_option( self::STORE . $key ) : false;
			if ( ! is_array( $stored ) || empty( $stored['block'] ) || ! isset( $stored['attrs'] ) ) {
				return new \WP_Error( 'shelfgrid_kit_key', 'Unknown block.', [ 'status' => 404 ] );
			}
			$block = (string) $stored['block'];
			$json  = (string) $stored['attrs'];
		} else {
			$block = (string) $request['block'];
			$json  = (string) $request['attrs'];
			if ( ! hash_equals( self::sign( $block, $json ), (string) $request['sig'] ) ) {
				return new \WP_Error( 'shelfgrid_kit_sig', 'Invalid block.', [ 'status' => 403 ] );
			}
		}
		if ( 0 !== strpos( $block, 'shelfgrid/' ) ) {
			return new \WP_Error( 'shelfgrid_kit_sig', 'Invalid block.', [ 'status' => 403 ] );
		}
		$attrs = json_decode( $json, true );
		if ( ! is_array( $attrs ) || ! \WP_Block_Type_Registry::get_instance()->is_registered( $block ) ) {
			return new \WP_Error( 'shelfgrid_kit_block', 'Unknown block.', [ 'status' => 400 ] );
		}

		// Links in the new pagination point at the visitor's page, on this site only.
		$url = wp_validate_redirect( esc_url_raw( (string) $request['url'] ), home_url( '/' ) );

		self::$request = [
			'id'   => (string) ( $attrs['_id'] ?? '' ),
			'page' => max( 1, (int) $request['page'] ),
			'term' => max( 0, (int) $request['term'] ),
			'url'  => $url,
			// Set by the Product Filters extension: apply the filters in `url` to this block.
			'pf'   => ! empty( $request['pf'] ),
		];
		$html          = render_block(
			[
				'blockName'    => $block,
				'attrs'        => $attrs,
				'innerBlocks'  => [],
				'innerHTML'    => '',
				'innerContent' => [],
			]
		);
		self::$request = null;

		return rest_ensure_response( [ 'html' => $html ] );
	}
}

Kit_Ajax::init();
