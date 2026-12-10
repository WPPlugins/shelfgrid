<?php
/**
 * Cart Designs: whole cart pages designed in the block editor and swapped without touching the
 * cart page.
 *
 *   Designs   CPT shelfgrid_cartdesign, under ShelfGrid → Cart Designs. One is active (option
 *             shelfgrid_cart_active_design, "Set as active" row action). Built from the Cart blocks
 *             (blocks/cart/block.php) plus ShelfGrid Container / Inner Container and core blocks.
 *             Give a container the CSS class shelfgrid-show-filled or shelfgrid-show-empty to show it
 *             only while the cart has items / is empty. Meta: editor preview (sample | empty).
 *   Cart page The Cart Design block (shelfgrid/woo-cart-design) renders the active design, or the one it
 *             names, from the live cart (Cart_Data). Without JS every control still works through
 *             WooCommerce's own cart forms and links.
 *   AJAX      assets/js/cart.js posts changes to ?wc-ajax=shelfgrid_cart (op = qty | remove | undo |
 *             coupon | uncoupon | ship | calc | refresh). The endpoint applies the change with the
 *             WooCommerce cart API and returns the design rendered again, plus notices.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Cart_Designs {

	const CPT          = 'shelfgrid_cartdesign';
	const OPTION       = 'shelfgrid_cart_active_design';
	const META_PREVIEW = '_shelfgrid_cart_preview';
	const ACTION       = 'shelfgrid_cart';
	const NONCE        = 'shelfgrid-cart';
	const SCRIPT       = 'shelfgrid-cart';
	const STYLE        = 'shelfgrid-cart-blocks';

	/** @var int Design being rendered (editor previews read its preview mode). */
	private static $rendering = 0;

	public static function init() {
		add_action( 'init', [ __CLASS__, 'register' ] );
		add_action( 'init', [ __CLASS__, 'register_assets' ], 6 );
		add_action( 'admin_menu', [ __CLASS__, 'admin_menu' ], 21 );
		add_filter( 'parent_file', [ __CLASS__, 'parent_file' ] );
		add_filter( 'submenu_file', [ __CLASS__, 'submenu_file' ] );
		add_filter( 'manage_' . self::CPT . '_posts_columns', [ __CLASS__, 'columns' ] );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', [ __CLASS__, 'column' ], 10, 2 );
		add_filter( 'post_row_actions', [ __CLASS__, 'row_actions' ], 10, 2 );
		add_action( 'admin_post_shelfgrid_cart_activate', [ __CLASS__, 'activate' ] );
		add_action( 'add_meta_boxes_' . self::CPT, [ __CLASS__, 'meta_box' ] );
		add_action( 'save_post_' . self::CPT, [ __CLASS__, 'save_meta' ] );
		add_action( 'enqueue_block_editor_assets', [ __CLASS__, 'editor_assets' ] );
		add_filter( 'allowed_block_types_all', [ __CLASS__, 'limit_blocks' ], 11, 2 );
		add_filter( 'block_categories_all', [ __CLASS__, 'block_category' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_for_cart_page' ], 20 );
		add_action( 'wc_ajax_' . self::ACTION, [ __CLASS__, 'ajax' ] );
	}

	/* ---------------------------------------------------------------------
	 * Post type + admin.
	 * ------------------------------------------------------------------ */

	public static function register() {
		register_post_type(
			self::CPT,
			[
				'labels'          => [
					'name'          => 'Cart Designs',
					'singular_name' => 'Cart Design',
					'menu_name'     => 'Cart Designs',
					'all_items'     => 'Cart Designs',
					'add_new'       => 'Add New Design',
					'add_new_item'  => 'Add New Cart Design',
					'edit_item'     => 'Edit Cart Design',
					'new_item'      => 'New Cart Design',
					'not_found'     => 'No cart designs yet.',
				],
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => false, // added under ShelfGrid by admin_menu()
				'show_in_rest'    => true,
				'capability_type' => 'page',
				'map_meta_cap'    => true,
				'supports'        => [ 'title', 'editor', 'custom-fields', 'revisions' ],
				'template'        => [
					[ 'shelfgrid/woo-cart-steps', [] ],
					[ 'shelfgrid/container', [ 'content_width' => 'full', 'container_type' => 'flex', 'flex_direction' => 'row', 'flex_direction_mobile' => 'column', 'flex_align_items' => 'flex-start', 'css_classes' => 'shelfgrid-show-filled' ], [
						[ 'shelfgrid/container', [ 'content_width' => 'full', 'flex_direction' => 'column', 'width' => [ 'size' => 64, 'unit' => '%' ], 'width_mobile' => [ 'size' => 100, 'unit' => '%' ] ], [
							[ 'shelfgrid/woo-cart-shipping-bar', [] ],
							[ 'shelfgrid/woo-cart-items', [] ],
							[ 'shelfgrid/woo-cart-cross-sells', [] ],
						] ],
						[ 'shelfgrid/container', [ 'content_width' => 'full', 'flex_direction' => 'column', 'width' => [ 'size' => 36, 'unit' => '%' ], 'width_mobile' => [ 'size' => 100, 'unit' => '%' ] ], [
							[ 'shelfgrid/woo-cart-summary', [] ],
							[ 'shelfgrid/woo-cart-trust', [] ],
						] ],
					] ],
					[ 'shelfgrid/woo-cart-empty', [] ],
				],
			]
		);
		register_post_meta(
			self::CPT,
			self::META_PREVIEW,
			[
				'type'          => 'string',
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => static fn() => current_user_can( 'edit_pages' ),
			]
		);
	}

	public static function admin_menu() {
		add_submenu_page( 'shelfgrid', 'Cart Designs', 'Cart Designs', 'edit_pages', 'edit.php?post_type=' . self::CPT );
	}

	private static function is_design_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && self::CPT === $screen->post_type;
	}

	public static function parent_file( $file ) {
		return self::is_design_screen() ? 'shelfgrid' : $file;
	}

	public static function submenu_file( $file ) {
		return self::is_design_screen() ? 'edit.php?post_type=' . self::CPT : $file;
	}

	public static function columns( $columns ) {
		$out = [];
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['shelfgrid_cart_active'] = 'Cart Page';
			}
		}
		return $out;
	}

	public static function column( $column, $post_id ) {
		if ( 'shelfgrid_cart_active' === $column ) {
			echo (int) get_option( self::OPTION ) === (int) $post_id
				? '<span class="dashicons dashicons-yes-alt" style="color:#00a32a"></span> Active'
				: '—';
		}
	}

	public static function row_actions( $actions, $post ) {
		if ( self::CPT === $post->post_type && 'publish' === $post->post_status && current_user_can( 'edit_pages' ) ) {
			if ( (int) get_option( self::OPTION ) !== (int) $post->ID ) {
				$url                            = wp_nonce_url( admin_url( 'admin-post.php?action=shelfgrid_cart_activate&post=' . $post->ID ), 'shelfgrid_cart_activate_' . $post->ID );
				$actions['shelfgrid_cart_activate'] = '<a href="' . esc_url( $url ) . '">Set as active</a>';
			}
			$actions['shelfgrid_cart_view'] = '<a href="' . esc_url( add_query_arg( 'shelfgrid_cartdesign', $post->ID, wc_get_cart_url() ) ) . '" target="_blank">Try on cart page</a>';
		}
		return $actions;
	}

	public static function activate() {
		$id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
		check_admin_referer( 'shelfgrid_cart_activate_' . $id );
		if ( ! current_user_can( 'edit_pages' ) || self::CPT !== get_post_type( $id ) ) {
			wp_die( 'Not allowed.' );
		}
		update_option( self::OPTION, $id );
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . self::CPT ) );
		exit;
	}

	public static function meta_box() {
		add_meta_box( 'shelfgrid-cart-settings', 'Cart Design', [ __CLASS__, 'render_meta_box' ], self::CPT, 'side' );
	}

	public static function render_meta_box( \WP_Post $post ) {
		wp_nonce_field( 'shelfgrid_cart_meta', 'shelfgrid_cart_meta_nonce' );
		$mode = get_post_meta( $post->ID, self::META_PREVIEW, true ) ?: 'sample';
		echo '<p><label for="shelfgrid-cart-preview"><strong>Preview the editor with</strong></label><br>';
		echo '<select id="shelfgrid-cart-preview" name="shelfgrid_cart_preview" style="width:100%">';
		foreach ( [ 'sample' => 'A sample cart (3 products)', 'empty' => 'An empty cart' ] as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $mode, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p><p class="description">Save and reload to switch. On the cart page the real cart is used.</p>';
		echo '<p class="description">Show a ShelfGrid Container only for a filled or an empty cart: Advanced → CSS Classes <code>shelfgrid-show-filled</code> or <code>shelfgrid-show-empty</code>.</p>';
	}

	public static function save_meta( $post_id ) {
		if ( ! isset( $_POST['shelfgrid_cart_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['shelfgrid_cart_meta_nonce'] ), 'shelfgrid_cart_meta' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$mode = isset( $_POST['shelfgrid_cart_preview'] ) && 'empty' === $_POST['shelfgrid_cart_preview'] ? 'empty' : 'sample';
		update_post_meta( $post_id, self::META_PREVIEW, $mode );
	}

	/** Editor preview mode: the design's setting (sample | empty). */
	public static function preview_mode() {
		$id = self::$rendering;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- editor preview hint, read-only.
		if ( ! $id && isset( $_GET['shelfgrid_cart_post'] ) ) {
			$id = (int) $_GET['shelfgrid_cart_post']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		$mode = $id && self::CPT === get_post_type( $id ) ? get_post_meta( $id, self::META_PREVIEW, true ) : '';
		return 'empty' === $mode ? 'empty' : 'sample';
	}

	public static function editor_assets() {
		wp_enqueue_script( 'shelfgrid-cart-editor', SHELFGRID_URL . 'assets/js/cart-editor.js', [ 'wp-hooks', 'wp-data' ], SHELFGRID_VERSION, true );
	}

	/** Cart parts only inside designs; the Cart Design block everywhere but inside a design. */
	public static function limit_blocks( $allowed, $context ) {
		if ( empty( $context->post ) ) {
			return $allowed;
		}
		$in_design = self::CPT === $context->post->post_type;
		if ( true === $allowed ) {
			$allowed = array_keys( \WP_Block_Type_Registry::get_instance()->get_all_registered() );
		}
		if ( ! is_array( $allowed ) ) {
			return $allowed;
		}
		return array_values(
			array_filter(
				$allowed,
				static function ( $name ) use ( $in_design ) {
					if ( 'shelfgrid/woo-cart-design' === $name ) {
						return ! $in_design;
					}
					return 0 !== strpos( $name, 'shelfgrid/woo-cart-' ) || $in_design;
				}
			)
		);
	}

	public static function block_category( $categories ) {
		foreach ( $categories as $c ) {
			if ( 'shelfgrid-woo-cart' === $c['slug'] ) {
				return $categories;
			}
		}
		array_unshift( $categories, [ 'slug' => 'shelfgrid-woo-cart', 'title' => 'ShelfGrid Cart', 'icon' => null ] );
		return $categories;
	}

	/* ---------------------------------------------------------------------
	 * Rendering.
	 * ------------------------------------------------------------------ */

	public static function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/cart/cart-blocks.css', [ 'shelfgrid' ], SHELFGRID_VERSION );
		wp_register_script( self::SCRIPT, SHELFGRID_URL . 'assets/js/cart.js', [ 'jquery' ], SHELFGRID_VERSION, [ 'in_footer' => true ] );
		wp_localize_script(
			self::SCRIPT,
			'shelfgridCart',
			[
				'endpoint' => \WC_AJAX::get_endpoint( self::ACTION ),
				'i18n'     => [
					'updating' => __( 'Updating your cart…', 'shelfgrid' ),
					'error'    => __( 'Sorry, the cart could not be updated. Please try again.', 'shelfgrid' ),
				],
			]
		);
	}

	/** @return int Published design to use: the requested one, else the active one, else the newest. */
	public static function design_id( $requested = 0 ) {
		foreach ( [ (int) $requested, (int) get_option( self::OPTION ) ] as $id ) {
			if ( $id && self::CPT === get_post_type( $id ) && ( 'publish' === get_post_status( $id ) || current_user_can( 'edit_post', $id ) ) ) {
				return $id;
			}
		}
		$newest = get_posts( [ 'post_type' => self::CPT, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ] );
		return $newest ? (int) $newest[0] : 0;
	}

	/** Design asked for by ?shelfgrid_cartdesign= (editors trying a design on the cart page). */
	public static function requested_design( $setting = 0 ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only preview switch for editors.
		$try = isset( $_GET['shelfgrid_cartdesign'] ) ? (int) $_GET['shelfgrid_cartdesign'] : 0;
		if ( $try && current_user_can( 'edit_post', $try ) ) {
			return $try;
		}
		return (int) $setting;
	}

	/** Load the design's CSS in the head of the cart page (the block renders later, in the content). */
	public static function enqueue_for_cart_page() {
		if ( ! is_cart() ) {
			return;
		}
		$post    = get_post();
		$setting = 0;
		if ( $post && has_block( 'shelfgrid/woo-cart-design', $post ) ) {
			foreach ( parse_blocks( $post->post_content ) as $b ) {
				if ( 'shelfgrid/woo-cart-design' === $b['blockName'] ) {
					$setting = (int) ( $b['attrs']['design'] ?? 0 );
					break;
				}
			}
		} else {
			return;
		}
		$id = self::design_id( self::requested_design( $setting ) );
		wp_enqueue_style( self::STYLE );
		wp_enqueue_style( 'shelfgrid-bc-container' );
		wp_enqueue_script( self::SCRIPT );
		if ( $id ) {
			\SHELFGRID_BC\Plugin::instance()->enqueue_post_css( $id );
		}
	}

	/**
	 * Inner HTML of a design for the current Cart_Data snapshot.
	 *
	 * @param int $id Design (0 = built-in layout).
	 */
	public static function render_design( $id ) {
		$design  = $id ? get_post( $id ) : null;
		$content = $design ? $design->post_content : self::fallback_content();
		$prev    = self::$rendering;

		self::$rendering = $id;
		$saved_post      = $GLOBALS['post'] ?? null;
		if ( $design ) {
			$GLOBALS['post'] = $design; // ShelfGrid blocks load post-{id}.css for get_the_ID().
			setup_postdata( $design );
		}
		$html = do_blocks( $content );
		if ( $design ) {
			$GLOBALS['post'] = $saved_post;
			if ( $saved_post ) {
				setup_postdata( $saved_post );
			}
		}
		self::$rendering = $prev;
		return $html;
	}

	/** Used when no design exists yet: steps, items + summary, empty state. */
	public static function fallback_content() {
		return '<!-- wp:shelfgrid/woo-cart-steps {"_id":"cartfb1"} /--><!-- wp:shelfgrid/woo-cart-shipping-bar {"_id":"cartfb2"} /--><!-- wp:shelfgrid/woo-cart-items {"_id":"cartfb3"} /--><!-- wp:shelfgrid/woo-cart-summary {"_id":"cartfb4"} /--><!-- wp:shelfgrid/woo-cart-empty {"_id":"cartfb5"} /-->';
	}

	/** The cart wrapper: notices + design, with the state classes the CSS and cart.js use. */
	public static function render_cart( $design_id ) {
		$live = ! \SHELFGRID_BC\Plugin::is_editor_preview() && WC()->cart;
		if ( $live ) {
			wc_maybe_define_constant( 'WOOCOMMERCE_CART', true );
			do_action( 'woocommerce_check_cart_items' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			WC()->cart->calculate_totals();
			Cart_Data::set_mode( 'live' );
		} else {
			Cart_Data::set_mode( null );
		}
		$data    = Cart_Data::get();
		$notices = $live ? wc_print_notices( true ) : '';
		$body    = self::render_design( $design_id );
		Cart_Data::set_mode( null );

		return sprintf(
			'<div class="shelfgrid-cart %1$s" data-shelfgrid-cart="%2$s"><div class="shelfgrid-cart__notices" aria-live="polite">%3$s</div><div class="shelfgrid-cart__body">%4$s</div></div>',
			$data['empty'] ? 'is-empty' : 'has-items',
			esc_attr( wp_json_encode( [ 'design' => (int) $design_id, 'nonce' => wp_create_nonce( self::NONCE ) ] ) ),
			$notices,
			$body
		);
	}

	/* ---------------------------------------------------------------------
	 * AJAX: POST ?wc-ajax=shelfgrid_cart  { nonce, design, op, … }
	 * ------------------------------------------------------------------ */

	public static function ajax() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified just below.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce'] ), self::NONCE ) ) {
			wp_send_json_error( [ 'message' => __( 'Your session expired. Please reload the page.', 'shelfgrid' ) ], 403 );
		}
		$op   = sanitize_key( $_POST['op'] ?? 'refresh' );
		$key  = sanitize_text_field( wp_unslash( $_POST['key'] ?? '' ) );
		$cart = WC()->cart;
		$undo = '';
		wc_maybe_define_constant( 'WOOCOMMERCE_CART', true );

		switch ( $op ) {
			case 'qty':
				$item = $cart->get_cart_item( $key );
				if ( $item ) {
					$qty = max( 0, intval( wp_unslash( $_POST['qty'] ?? 1 ) ) );
					if ( 0 === $qty ) {
						$undo = self::remove( $key );
						break;
					}
					$product = $item['data'];
					$max     = $product->is_sold_individually() ? 1 : $product->get_max_purchase_quantity();
					if ( $max > 0 && $qty > $max ) {
						$qty = $max;
						/* translators: 1: quantity, 2: product. */
						wc_add_notice( sprintf( __( 'You can buy up to %1$d of “%2$s”.', 'shelfgrid' ), $max, $product->get_name() ), 'notice' );
					}
					if ( apply_filters( 'woocommerce_update_cart_validation', true, $key, $item, $qty ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
						$cart->set_quantity( $key, $qty, true );
					}
				}
				break;
			case 'remove':
				$undo = self::remove( $key );
				break;
			case 'undo':
				if ( $cart->restore_cart_item( $key ) ) {
					$item = $cart->get_cart_item( $key );
					/* translators: %s: product name. */
					wc_add_notice( sprintf( __( '“%s” is back in your cart.', 'shelfgrid' ), $item ? $item['data']->get_name() : '' ) );
				}
				break;
			case 'coupon':
				$code = wc_format_coupon_code( sanitize_text_field( wp_unslash( $_POST['code'] ?? '' ) ) );
				if ( '' === $code ) {
					wc_add_notice( \WC_Coupon::get_generic_coupon_error( \WC_Coupon::E_WC_COUPON_PLEASE_ENTER ), 'error' );
				} else {
					$cart->apply_coupon( $code );
				}
				break;
			case 'uncoupon':
				$code = wc_format_coupon_code( sanitize_text_field( wp_unslash( $_POST['code'] ?? '' ) ) );
				if ( $code && $cart->remove_coupon( $code ) ) {
					wc_add_notice( __( 'Coupon removed.', 'shelfgrid' ) );
				}
				break;
			case 'ship':
				$chosen = (array) WC()->session->get( 'chosen_shipping_methods', [] );
				$chosen[ absint( wp_unslash( $_POST['package'] ?? 0 ) ) ] = sanitize_text_field( wp_unslash( $_POST['method'] ?? '' ) );
				WC()->session->set( 'chosen_shipping_methods', $chosen );
				break;
			case 'calc':
				$country  = sanitize_text_field( wp_unslash( $_POST['country'] ?? '' ) );
				$postcode = sanitize_text_field( wp_unslash( $_POST['postcode'] ?? '' ) );
				if ( $postcode && $country && ! \WC_Validation::is_postcode( $postcode, $country ) ) {
					wc_add_notice( __( 'Please enter a valid postcode / ZIP.', 'shelfgrid' ), 'error' );
				} elseif ( $country ) {
					$postcode = $postcode ? wc_format_postcode( $postcode, $country ) : '';
					WC()->customer->set_location( $country, '', $postcode, '' );
					WC()->customer->set_shipping_location( $country, '', $postcode, '' );
					WC()->customer->set_calculated_shipping( true );
					WC()->customer->save();
				}
				break;
		}
		// phpcs:enable

		do_action( 'woocommerce_check_cart_items' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
		$cart->calculate_totals();
		Cart_Data::set_mode( 'live' );
		$data = Cart_Data::get();
		$body = self::render_design( self::design_id( self::requested_design( absint( wp_unslash( $_POST['design'] ?? 0 ) ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$note = wc_print_notices( true );

		ob_start();
		woocommerce_mini_cart();
		$mini = ob_get_clean();

		wp_send_json_success(
			[
				'html'      => $body,
				'notices'   => $undo . $note,
				'empty'     => $data['empty'],
				'count'     => $data['count'],
				'fragments' => apply_filters( 'woocommerce_add_to_cart_fragments', [ 'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini . '</div>' ] ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
				'cart_hash' => $cart->get_cart_hash(),
			]
		);
	}

	/** Remove an item; returns the "removed — Undo" notice markup. */
	private static function remove( $key ) {
		$item = WC()->cart->get_cart_item( $key );
		if ( ! $item || ! WC()->cart->remove_cart_item( $key ) ) {
			return '';
		}
		$name = $item['data'] ? $item['data']->get_name() : '';
		return '<div class="shelfgrid-cart-undo shelfgrid-d-flex" role="status">'
			/* translators: %s: product name. */
			. '<span>' . esc_html( sprintf( __( '“%s” removed.', 'shelfgrid' ), $name ) ) . '</span>'
			. '<button type="button" class="shelfgrid-cart-undo__btn" data-shelfgrid-cart-op="undo" data-key="' . esc_attr( $key ) . '">' . esc_html__( 'Undo', 'shelfgrid' ) . '</button>'
			. '</div>';
	}
}
