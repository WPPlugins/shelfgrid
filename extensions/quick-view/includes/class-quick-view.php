<?php
/**
 * Quick View: templates built in the block editor and a popup that shows one for a product.
 *
 *   Templates   CPT shelfgrid_qvtemplate, listed under ShelfGrid → Quick View Templates. One is
 *               the default (option shelfgrid_qv_default_template, "Set as default" row action);
 *               card blocks may pick another. Built from the Quick View blocks
 *               (blocks/quick-view/block.php: gallery, title, price, add to cart …) plus any
 *               core or ShelfGrid block. Meta: popup width, preview product (editor only).
 *   Popup       Quick view buttons carry data-shelfgrid-qv="{product id}" (+ data-shelfgrid-qv-template).
 *               assets/js/quick-view.js opens a <dialog> and loads
 *               ?wc-ajax=shelfgrid_quick_view&product=…&template=…, which renders the template for
 *               that product and returns the HTML plus the styles / scripts it needs that the
 *               page may not have (block styles, the template's ShelfGrid post CSS, layout CSS).
 *   Add to cart The popup's cart forms post to ?wc-ajax=shelfgrid_qv_add_to_cart. WooCommerce's own
 *               form handler adds the item on wp_loaded (it reads add-to-cart from any request);
 *               the endpoint only reports notices and returns cart fragments.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Quick_View {

	const CPT          = 'shelfgrid_qvtemplate';
	const OPTION       = 'shelfgrid_qv_default_template';
	const META_WIDTH   = '_shelfgrid_qv_width';
	const META_POS     = '_shelfgrid_qv_position';
	const META_PREVIEW = '_shelfgrid_qv_preview';
	const ACTION       = 'shelfgrid_quick_view';
	const ACTION_CART  = 'shelfgrid_qv_add_to_cart';
	const SCRIPT       = 'shelfgrid-quick-view';
	const STYLE        = 'shelfgrid-quick-view';

	/** @var \WC_Product|null Product being rendered in the popup. */
	private static $product = null;

	public static function init() {
		add_action( 'init', [ __CLASS__, 'register' ] );
		add_action( 'init', [ __CLASS__, 'register_assets' ], 6 );
		add_action( 'admin_init', [ __CLASS__, 'ensure_default_template' ] );
		add_action( 'admin_menu', [ __CLASS__, 'admin_menu' ], 20 );
		add_filter( 'parent_file', [ __CLASS__, 'parent_file' ] );
		add_filter( 'submenu_file', [ __CLASS__, 'submenu_file' ] );
		add_filter( 'manage_' . self::CPT . '_posts_columns', [ __CLASS__, 'columns' ] );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', [ __CLASS__, 'column' ], 10, 2 );
		add_filter( 'post_row_actions', [ __CLASS__, 'row_actions' ], 10, 2 );
		add_action( 'admin_post_shelfgrid_qv_default', [ __CLASS__, 'set_default' ] );
		add_action( 'add_meta_boxes_' . self::CPT, [ __CLASS__, 'meta_box' ] );
		add_action( 'save_post_' . self::CPT, [ __CLASS__, 'save_meta' ] );
		add_action( 'enqueue_block_editor_assets', [ __CLASS__, 'editor_assets' ] );
		add_filter( 'allowed_block_types_all', [ __CLASS__, 'limit_blocks' ], 10, 2 );
		add_filter( 'block_categories_all', [ __CLASS__, 'block_category' ] );
		add_action( 'wc_ajax_' . self::ACTION, [ __CLASS__, 'ajax_render' ] );
		add_action( 'wc_ajax_' . self::ACTION_CART, [ __CLASS__, 'ajax_cart' ] );
		// Keep WooCommerce's form handler from redirecting the popup's add-to-cart request.
		add_filter( 'pre_option_woocommerce_cart_redirect_after_add', [ __CLASS__, 'no_cart_redirect' ] );
		add_filter( 'woocommerce_add_to_cart_redirect', [ __CLASS__, 'no_add_redirect' ], 999 );
		// QV Add to Cart's Buy Now button: straight to checkout once the item is in the cart.
		add_filter( 'woocommerce_add_to_cart_redirect', [ __CLASS__, 'buy_now_redirect' ], 1000 );
	}

	/* ---------------------------------------------------------------------
	 * Templates.
	 * ------------------------------------------------------------------ */

	public static function register() {
		register_post_type(
			self::CPT,
			[
				'labels'          => [
					'name'          => 'Quick View Templates',
					'singular_name' => 'Quick View Template',
					'menu_name'     => 'Quick View Templates',
					'all_items'     => 'Quick View Templates',
					'add_new'       => 'Add New Template',
					'add_new_item'  => 'Add New Quick View Template',
					'edit_item'     => 'Edit Quick View Template',
					'new_item'      => 'New Quick View Template',
					'not_found'     => 'No quick view templates yet.',
				],
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => false, // added under ShelfGrid by admin_menu(), after Global Kit
				'show_in_rest'    => true,
				'capability_type' => 'page',
				'map_meta_cap'    => true,
				'supports'        => [ 'title', 'editor', 'custom-fields', 'revisions' ],
				'template'        => self::starter_template(),
			]
		);
		foreach ( [ self::META_WIDTH, self::META_PREVIEW ] as $key ) {
			register_post_meta(
				self::CPT,
				$key,
				[
					'type'          => 'integer',
					'single'        => true,
					'show_in_rest'  => true,
					'auth_callback' => static fn() => current_user_can( 'edit_pages' ),
				]
			);
		}
	}

	/**
	 * Blocks a new template starts with: a ShelfGrid Container (flex row, stacks on phones) holding two
	 * Inner Containers, the photo (52%) and the details (48%). The details column has no gap, so the
	 * Quick View blocks' own "Spacing Below" sets the rhythm.
	 */
	public static function starter_template() {
		$zero  = [ 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'unit' => 'px', 'isLinked' => true ];
		$inner = static fn( $width, array $extra = [] ) => $extra + [
			'content_width'  => 'full',
			'container_type' => 'flex',
			'flex_direction' => 'column',
			'width'          => [ 'size' => $width, 'unit' => '%' ],
			'width_mobile'   => [ 'size' => 100, 'unit' => '%' ],
			'padding'        => $zero,
		];
		return [
			[ 'shelfgrid/container', [
				'content_width'         => 'full',
				'container_type'        => 'flex',
				'flex_direction'        => 'row',
				'flex_direction_mobile' => 'column',
				'flex_align_items'      => 'flex-start',
				'flex_wrap'             => 'nowrap',
				'flex_gap'              => [ 'row' => '24', 'column' => '40', 'unit' => 'px', 'isLinked' => false ],
				'padding'               => $zero,
			], [
				[ 'shelfgrid/container', $inner( 52 ), [
					[ 'shelfgrid/woo-qv-gallery', [] ],
				] ],
				[ 'shelfgrid/container', $inner( 48, [ 'flex_gap' => [ 'row' => '0', 'column' => '0', 'unit' => 'px', 'isLinked' => true ] ] ), [
					[ 'shelfgrid/woo-qv-title', [] ],
					[ 'shelfgrid/woo-qv-rating', [] ],
					[ 'shelfgrid/woo-qv-price', [] ],
					[ 'shelfgrid/woo-qv-excerpt', [] ],
					[ 'shelfgrid/woo-qv-stock', [] ],
					[ 'shelfgrid/woo-qv-add-to-cart', [] ],
					[ 'shelfgrid/woo-qv-meta', [] ],
					[ 'shelfgrid/woo-qv-link', [] ],
				] ],
			] ],
		];
	}

	/**
	 * The starter layout as saved markup (default template, and the fallback when none exists).
	 * Every ShelfGrid block gets its own 7-character _id, as the editor would give it. The container
	 * saves only its inner blocks, so no wrapper HTML is written.
	 *
	 * @param bool $fixed_ids Stable ids (the fallback render, whose CSS is generated on the fly).
	 */
	public static function starter_content( $fixed_ids = false ) {
		$n         = 0;
		$serialize = static function ( array $blocks ) use ( &$serialize, &$n, $fixed_ids ) {
			$out = '';
			foreach ( $blocks as $b ) {
				[ $name, $attrs ] = $b;
				$inner            = $b[2] ?? [];
				$attrs            = [ '_id' => $fixed_ids ? sprintf( 'qv%05d', ++$n ) : substr( md5( uniqid( '', true ) . ++$n ), 0, 7 ) ] + $attrs;
				$json             = ' ' . wp_json_encode( $attrs );
				$out             .= $inner
					? '<!-- wp:' . $name . $json . ' -->' . $serialize( $inner ) . '<!-- /wp:' . $name . ' -->'
					: '<!-- wp:' . $name . $json . ' /-->';
			}
			return $out;
		};
		return $serialize( self::starter_template() );
	}

	/** First admin visit: create "Default Quick View" so the popup has a template to edit. */
	public static function ensure_default_template() {
		if ( get_option( self::OPTION ) || ! current_user_can( 'edit_pages' ) || get_option( 'shelfgrid_qv_seeded' ) ) {
			return;
		}
		update_option( 'shelfgrid_qv_seeded', 1, false );
		$existing = get_posts( [ 'post_type' => self::CPT, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ] );
		$id       = $existing ? (int) $existing[0] : wp_insert_post(
			wp_slash(
				[
					'post_type'    => self::CPT,
					'post_status'  => 'publish',
					'post_title'   => 'Default Quick View',
					'post_content' => self::starter_content(),
				]
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			update_option( self::OPTION, (int) $id );
		}
	}

	/** @return int Published template id to use: the requested one, else the default, else the newest. */
	public static function template_id( $requested = 0 ) {
		foreach ( [ (int) $requested, (int) get_option( self::OPTION ) ] as $id ) {
			if ( $id && self::CPT === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
				return $id;
			}
		}
		$newest = get_posts( [ 'post_type' => self::CPT, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ] );
		return $newest ? (int) $newest[0] : 0;
	}

	/* ---- Menu: ShelfGrid → Quick View Templates ---- */

	public static function admin_menu() {
		add_submenu_page( 'shelfgrid', 'Quick View Templates', 'Quick View Templates', 'edit_pages', 'edit.php?post_type=' . self::CPT );
	}

	private static function is_template_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && self::CPT === $screen->post_type;
	}

	/** Keeps ShelfGrid open and highlighted on the list and edit screens. */
	public static function parent_file( $file ) {
		return self::is_template_screen() ? 'shelfgrid' : $file;
	}

	public static function submenu_file( $file ) {
		return self::is_template_screen() ? 'edit.php?post_type=' . self::CPT : $file;
	}

	/* ---- List screen ---- */

	public static function columns( $columns ) {
		$out = [];
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['shelfgrid_qv_default'] = 'Default';
				$out['shelfgrid_qv_width']   = 'Popup Width';
			}
		}
		return $out;
	}

	public static function column( $column, $post_id ) {
		if ( 'shelfgrid_qv_default' === $column ) {
			echo (int) get_option( self::OPTION ) === (int) $post_id ? '<span class="dashicons dashicons-star-filled" style="color:#dba617"></span> Default' : '—';
		} elseif ( 'shelfgrid_qv_width' === $column ) {
			echo esc_html( self::width( $post_id ) . 'px' );
		}
	}

	public static function row_actions( $actions, $post ) {
		if ( self::CPT === $post->post_type && 'publish' === $post->post_status && (int) get_option( self::OPTION ) !== (int) $post->ID && current_user_can( 'edit_pages' ) ) {
			$url                        = wp_nonce_url( admin_url( 'admin-post.php?action=shelfgrid_qv_default&post=' . $post->ID ), 'shelfgrid_qv_default_' . $post->ID );
			$actions['shelfgrid_qv_default'] = '<a href="' . esc_url( $url ) . '">Set as default</a>';
		}
		return $actions;
	}

	public static function set_default() {
		$id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
		check_admin_referer( 'shelfgrid_qv_default_' . $id );
		if ( ! current_user_can( 'edit_pages' ) || self::CPT !== get_post_type( $id ) ) {
			wp_die( 'Not allowed.' );
		}
		update_option( self::OPTION, $id );
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . self::CPT ) );
		exit;
	}

	/* ---- Edit screen: popup settings ---- */

	public static function width( $post_id ) {
		$w = (int) get_post_meta( $post_id, self::META_WIDTH, true );
		return $w >= 320 ? $w : 960;
	}

	/** @return string Where the popup opens: center (modal) | right | left (a full-height side panel). */
	public static function position( $post_id ) {
		$pos = (string) get_post_meta( $post_id, self::META_POS, true );
		return in_array( $pos, [ 'right', 'left' ], true ) ? $pos : 'center';
	}

	public static function meta_box() {
		add_meta_box( 'shelfgrid-qv-settings', 'Popup Settings', [ __CLASS__, 'render_meta_box' ], self::CPT, 'side' );
	}

	public static function render_meta_box( \WP_Post $post ) {
		wp_nonce_field( 'shelfgrid_qv_meta', 'shelfgrid_qv_meta_nonce' );
		$preview  = (int) get_post_meta( $post->ID, self::META_PREVIEW, true );
		$products = get_posts( [ 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 100, 'orderby' => 'title', 'order' => 'ASC' ] );
		echo '<p><label for="shelfgrid-qv-width"><strong>Popup width (px)</strong></label><br>';
		echo '<input type="number" id="shelfgrid-qv-width" name="shelfgrid_qv_width" min="320" max="1600" step="10" value="' . esc_attr( self::width( $post->ID ) ) . '" style="width:100%"></p>';
		$pos = self::position( $post->ID );
		echo '<p><label for="shelfgrid-qv-position"><strong>Opens as</strong></label><br>';
		echo '<select id="shelfgrid-qv-position" name="shelfgrid_qv_position" style="width:100%">';
		foreach ( [ 'center' => 'Popup in the middle', 'right' => 'Side panel from the right', 'left' => 'Side panel from the left' ] as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $pos, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p><p class="description">A side panel is full height and uses the width above (400 suits one column).</p>';
		echo '<p><label for="shelfgrid-qv-preview"><strong>Preview product</strong></label><br>';
		echo '<select id="shelfgrid-qv-preview" name="shelfgrid_qv_preview" style="width:100%"><option value="0">Newest product</option>';
		foreach ( $products as $p ) {
			echo '<option value="' . (int) $p->ID . '"' . selected( $preview, $p->ID, false ) . '>' . esc_html( get_the_title( $p ) ) . '</option>';
		}
		echo '</select></p><p class="description">Only the editor uses it. Save and reload to preview another product.</p>';
	}

	public static function save_meta( $post_id ) {
		if ( ! isset( $_POST['shelfgrid_qv_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['shelfgrid_qv_meta_nonce'] ), 'shelfgrid_qv_meta' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( isset( $_POST['shelfgrid_qv_width'] ) ) {
			update_post_meta( $post_id, self::META_WIDTH, min( 1600, max( 320, (int) $_POST['shelfgrid_qv_width'] ) ) );
		}
		if ( isset( $_POST['shelfgrid_qv_position'] ) ) {
			update_post_meta( $post_id, self::META_POS, sanitize_key( $_POST['shelfgrid_qv_position'] ) );
		}
		if ( isset( $_POST['shelfgrid_qv_preview'] ) ) {
			update_post_meta( $post_id, self::META_PREVIEW, (int) $_POST['shelfgrid_qv_preview'] );
		}
	}

	/* ---- Block editor ---- */

	/** Tells the Quick View blocks' previews which template (and so which preview product) they are in. */
	public static function editor_assets() {
		wp_enqueue_script( 'shelfgrid-qv-editor', SHELFGRID_QV_URL . 'assets/js/quick-view-editor.js', [ 'wp-hooks', 'wp-data' ], SHELFGRID_VERSION, true );
	}

	/** Quick View blocks only inside Quick View and Theme Builder templates (Single Product pages use them). */
	public static function limit_blocks( $allowed, $context ) {
		$type = $context->post->post_type ?? '';
		if ( self::CPT === $type || 'shelfgrid_template' === $type || ! $context->post ) {
			return $allowed;
		}
		if ( true === $allowed ) {
			$allowed = array_keys( \WP_Block_Type_Registry::get_instance()->get_all_registered() );
		}
		return is_array( $allowed ) ? array_values( array_filter( $allowed, static fn( $n ) => 0 !== strpos( $n, 'shelfgrid/woo-qv-' ) ) ) : $allowed;
	}

	public static function block_category( $categories ) {
		foreach ( $categories as $c ) {
			if ( 'shelfgrid-woo-qv' === $c['slug'] ) {
				return $categories;
			}
		}
		array_unshift( $categories, [ 'slug' => 'shelfgrid-woo-qv', 'title' => 'ShelfGrid Quick View', 'icon' => null ] );
		return $categories;
	}

	/* ---------------------------------------------------------------------
	 * Product context for the Quick View blocks.
	 * ------------------------------------------------------------------ */

	/** @return \WC_Product|null The popup's product; in the editor, the template's preview product. */
	public static function product() {
		// A product page (Theme Builder Single Product template): the viewed product.
		if ( ! empty( $GLOBALS['product'] ) && $GLOBALS['product'] instanceof \WC_Product && is_singular( 'product' ) ) {
			return $GLOBALS['product'];
		}
		if ( self::$product ) {
			return self::$product;
		}
		$id = 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- editor preview hint, read-only.
		$template = isset( $_GET['shelfgrid_qv_post'] ) ? (int) $_GET['shelfgrid_qv_post'] : 0;
		// A Theme Builder template viewed on its own: its preview product.
		if ( ! $template && is_singular( 'shelfgrid_template' ) ) {
			$template = get_queried_object_id();
		}
		if ( $template && current_user_can( 'edit_post', $template ) ) {
			$id = (int) get_post_meta( $template, self::META_PREVIEW, true );
		}
		if ( ! $id ) {
			$ids = get_posts(
				[
					'post_type'   => 'product',
					'post_status' => 'publish',
					'numberposts' => 1,
					'fields'      => 'ids',
					'meta_query'  => [ [ 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ] ], // phpcs:ignore WordPress.DB.SlowDBQuery
				]
			);
			$id  = $ids ? (int) $ids[0] : 0;
		}
		self::$product = $id ? wc_get_product( $id ) : null;
		return self::$product ?: null;
	}

	/* ---------------------------------------------------------------------
	 * Buttons.
	 * ------------------------------------------------------------------ */

	public static function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_QV_URL . 'assets/css/quick-view.css', [ 'shelfgrid-bc-frontend' ], SHELFGRID_VERSION );
		wp_register_script(
			self::SCRIPT,
			SHELFGRID_QV_URL . 'assets/js/quick-view.js',
			[ 'jquery', 'wc-add-to-cart-variation' ],
			SHELFGRID_VERSION,
			[ 'in_footer' => true ]
		);
		wp_localize_script(
			self::SCRIPT,
			'shelfgridQuickView',
			[
				'endpoint' => \WC_AJAX::get_endpoint( self::ACTION ),
				'cart'     => \WC_AJAX::get_endpoint( self::ACTION_CART ),
				'i18n'     => [
					'close'   => __( 'Close', 'shelfgrid' ),
					'loading' => __( 'Loading…', 'shelfgrid' ),
					'error'   => __( 'Sorry, this product could not be loaded.', 'shelfgrid' ),
					'added'   => __( 'Added to your cart.', 'shelfgrid' ),
					'viewCart' => __( 'View cart', 'shelfgrid' ),
				],
				'cartUrl'  => wc_get_cart_url(),
			]
		);
	}

	/**
	 * Attributes that turn a link into a quick view button (and load the popup's assets).
	 *
	 * @param int $product_id  Product.
	 * @param int $template_id Template, 0 = default.
	 * @return string Escaped attribute string with a leading space.
	 */
	public static function trigger_attrs( $product_id, $template_id = 0 ) {
		if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			wp_enqueue_script( self::SCRIPT );
			wp_enqueue_style( self::STYLE );
		}
		// Side panels say so up front, so the loading state already slides in from that side.
		static $sides = [];
		$key = (int) $template_id;
		if ( ! isset( $sides[ $key ] ) ) {
			$tpl           = self::template_id( $key );
			$pos           = $tpl ? self::position( $tpl ) : 'center';
			$sides[ $key ] = 'center' === $pos ? '' : ' data-shelfgrid-qv-pos="' . $pos . '" data-shelfgrid-qv-w="' . self::width( $tpl ) . '"';
		}
		return ' data-shelfgrid-qv="' . (int) $product_id . '"' . ( $template_id ? ' data-shelfgrid-qv-template="' . (int) $template_id . '"' : '' ) . $sides[ $key ];
	}

	/* ---------------------------------------------------------------------
	 * AJAX.
	 * ------------------------------------------------------------------ */

	/** GET ?wc-ajax=shelfgrid_quick_view&product=ID[&template=ID] → { html, width, styles[], inline, scripts[] }. */
	public static function ajax_render() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public read-only view of a published product.
		$product = wc_get_product( isset( $_GET['product'] ) ? (int) $_GET['product'] : 0 );
		$tpl_id  = self::template_id( isset( $_GET['template'] ) ? (int) $_GET['template'] : 0 );
		// phpcs:enable
		if ( ! $product || 'publish' !== $product->get_status() || post_password_required( $product->get_id() ) || ( ! $product->is_visible() && ! $product->is_type( 'variation' ) ) ) {
			wp_send_json_error( [ 'message' => 'Product not found.' ], 404 );
		}

		$styles_before  = wp_styles()->queue;
		$scripts_before = wp_scripts()->queue;

		self::$product         = $product;
		$GLOBALS['product']    = $product; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce's global product.
		$template              = $tpl_id ? get_post( $tpl_id ) : null;
		$content               = $template ? $template->post_content : self::starter_content( true );
		$inline_bc_css         = '';
		if ( $template ) {
			$GLOBALS['post'] = $template; // ShelfGrid blocks load post-{id}.css for get_the_ID().
			setup_postdata( $template );
		} else {
			$inline_bc_css = self::bc_css_for( parse_blocks( $content ) );
		}

		$html = do_shortcode( do_blocks( $content ) );
		wp_reset_postdata();

		// Layout / element classes are numbered per request; prefix them so they can't clash with the page's.
		$supports = function_exists( 'wp_style_engine_get_stylesheet_from_context' ) ? wp_style_engine_get_stylesheet_from_context( 'block-supports', [ 'prettify' => false ] ) : '';
		$html     = str_replace( [ 'wp-container-', 'wp-elements-' ], [ 'shelfgrid-qv-wpc-', 'shelfgrid-qv-wpe-' ], $html );
		$supports = str_replace( [ 'wp-container-', 'wp-elements-' ], [ 'shelfgrid-qv-wpc-', 'shelfgrid-qv-wpe-' ], (string) $supports );

		wp_send_json_success(
			[
				'html'     => '<div class="shelfgrid-qv-content" data-product="' . (int) $product->get_id() . '">' . $html . '</div>',
				'width'    => $template ? self::width( $template->ID ) : 960,
				'position' => $template ? self::position( $template->ID ) : 'center',
				'title'    => wp_strip_all_tags( $product->get_name() ),
				'styles'   => self::asset_list( wp_styles(), array_diff( wp_styles()->queue, $styles_before ), 'css' ),
				'scripts'  => self::asset_list( wp_scripts(), array_diff( wp_scripts()->queue, $scripts_before ), 'js' ),
				'inline'   => $supports . $inline_bc_css,
			]
		);
	}

	/** Generated ShelfGrid control CSS for blocks rendered outside a post (fallback template). */
	private static function bc_css_for( array $blocks ) {
		$css    = '';
		$plugin = \SHELFGRID_BC\Plugin::instance();
		foreach ( $blocks as $parsed ) {
			$block = $plugin->get_block( $parsed['blockName'] ?? '' );
			if ( $block ) {
				$css .= \SHELFGRID_BC\CSS_Generator::generate_block( $block, $block->prepare_settings( (array) ( $parsed['attrs'] ?? [] ) ) );
			}
			if ( ! empty( $parsed['innerBlocks'] ) ) {
				$css .= self::bc_css_for( $parsed['innerBlocks'] );
			}
		}
		return $css;
	}

	/**
	 * Queued handles with their dependencies, in load order, as { handle, src, data, before, after }.
	 * The script loads only those the page lacks (matched by the <link>/<script> id WordPress prints).
	 *
	 * @param \WP_Dependencies $deps    Styles or scripts.
	 * @param string[]         $handles Newly queued handles.
	 * @param string           $suffix  css | js (WordPress id suffix).
	 */
	private static function asset_list( \WP_Dependencies $deps, array $handles, $suffix ) {
		if ( ! $handles ) {
			return [];
		}
		$deps->to_do = [];
		$deps->all_deps( array_values( $handles ) );
		$out = [];
		foreach ( $deps->to_do as $handle ) {
			$obj = $deps->registered[ $handle ] ?? null;
			if ( ! $obj ) {
				continue;
			}
			$src = $obj->src;
			if ( $src && ! preg_match( '|^(https?:)?//|', $src ) ) {
				$src = $deps->base_url . $src;
			}
			if ( $src ) {
				$ver = false === $obj->ver ? get_bloginfo( 'version' ) : $obj->ver;
				$src = $ver ? add_query_arg( 'ver', $ver, $src ) : $src;
			}
			$after = $deps->get_data( $handle, 'after' );
			$out[] = [
				'id'     => $handle . '-' . $suffix,
				'src'    => $src ? esc_url_raw( $src ) : '',
				'data'   => 'js' === $suffix ? (string) $deps->get_data( $handle, 'data' ) : '',
				'before' => 'js' === $suffix ? implode( "\n", (array) $deps->get_data( $handle, 'before' ) ) : '',
				'after'  => implode( "\n", array_filter( (array) $after, 'is_string' ) ),
			];
		}
		$deps->to_do = [];
		return $out;
	}

	public static function is_cart_request() {
		return isset( $_GET['wc-ajax'] ) && self::ACTION_CART === $_GET['wc-ajax']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	public static function no_cart_redirect( $value ) {
		return self::is_cart_request() ? 'no' : $value;
	}

	public static function no_add_redirect( $url ) {
		return self::is_cart_request() ? false : $url;
	}

	public static function buy_now_redirect( $url ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WooCommerce's add-to-cart form; this only picks where to go next.
		return ! empty( $_REQUEST['shelfgrid_buy_now'] ) && ! self::is_cart_request() ? wc_get_checkout_url() : $url;
	}

	/**
	 * POST ?wc-ajax=shelfgrid_qv_add_to_cart with the product form's fields. WooCommerce already
	 * handled add-to-cart on wp_loaded; report its notices and return refreshed fragments.
	 */
	public static function ajax_cart() {
		$notices = wc_get_notices();
		wc_clear_notices();
		$errors = array_map( static fn( $n ) => wp_strip_all_tags( is_array( $n ) ? $n['notice'] : $n ), $notices['error'] ?? [] );
		if ( $errors ) {
			wp_send_json_error( [ 'messages' => $errors ] );
		}
		ob_start();
		woocommerce_mini_cart();
		$mini = ob_get_clean();
		wp_send_json_success(
			[
				'fragments' => apply_filters( 'woocommerce_add_to_cart_fragments', [ 'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini . '</div>' ] ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
				'cart_hash' => WC()->cart->get_cart_hash(),
				'messages'  => array_map( static fn( $n ) => wp_strip_all_tags( is_array( $n ) ? $n['notice'] : $n ), $notices['success'] ?? [] ),
			]
		);
	}
}
