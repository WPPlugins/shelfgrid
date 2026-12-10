<?php
/**
 * Checkout Designs: checkout pages designed in the block editor, on WooCommerce's classic
 * checkout engine.
 *
 *   Designs    CPT shelfgrid_co_design, under ShelfGrid → Checkout Designs (with the template
 *              library, Design_Library). One is active (option shelfgrid_checkout_active_design).
 *              Built from the Checkout blocks (blocks/checkout/block.php), the Cart Steps / Trust /
 *              Free Shipping Bar blocks, ShelfGrid Container and core blocks.
 *   Fields     On save, each Checkout Fields block's rows are compiled to meta (_shelfgrid_co_config);
 *              Checkout_Fields applies the design in use through woocommerce_checkout_fields, so
 *              validation and saving stay WooCommerce's.
 *   Checkout   The Checkout Design block (shelfgrid/woo-checkout-design) renders the design inside
 *              form.checkout with a hidden shelfgrid_checkout_design field. WooCommerce's checkout.js
 *              does the rest: update_order_review (our blocks add fragments keyed .shelfgrid-{_id}),
 *              payment boxes, terms, validation, ?wc-ajax=checkout and the redirect. Order received
 *              and order pay fall back to WooCommerce's own output.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Checkout_Designs {

	const CPT         = 'shelfgrid_co_design'; // post type names max out at 20 characters
	const OPTION      = 'shelfgrid_checkout_active_design';
	const META_CONFIG = '_shelfgrid_co_config';
	const STYLE       = 'shelfgrid-checkout-blocks';
	const SCRIPT      = 'shelfgrid-checkout';

	/** Blocks re-rendered after WooCommerce updates the order review. */
	const DYNAMIC = [ 'shelfgrid/woo-checkout-summary', 'shelfgrid/woo-checkout-shipping', 'shelfgrid/woo-cart-shipping-bar' ];

	public static function init() {
		add_action( 'init', [ __CLASS__, 'register' ] );
		add_action( 'init', [ __CLASS__, 'register_assets' ], 6 );
		add_action( 'admin_menu', [ __CLASS__, 'admin_menu' ], 22 );
		add_filter( 'parent_file', [ __CLASS__, 'parent_file' ] );
		add_filter( 'submenu_file', [ __CLASS__, 'submenu_file' ] );
		add_filter( 'manage_' . self::CPT . '_posts_columns', [ __CLASS__, 'columns' ] );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', [ __CLASS__, 'column' ], 10, 2 );
		add_filter( 'post_row_actions', [ __CLASS__, 'row_actions' ], 10, 2 );
		add_action( 'admin_post_shelfgrid_checkout_activate', [ __CLASS__, 'activate' ] );
		add_action( 'save_post_' . self::CPT, [ __CLASS__, 'compile' ], 20 );
		add_filter( 'allowed_block_types_all', [ __CLASS__, 'limit_blocks' ], 12, 2 );
		add_filter( 'block_categories_all', [ __CLASS__, 'block_category' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_for_checkout_page' ], 20 );
		add_filter( 'woocommerce_update_order_review_fragments', [ __CLASS__, 'fragments' ] );
		add_filter( 'woocommerce_order_button_text', [ __CLASS__, 'button_text' ], 20 );
	}

	/* ---------------------------------------------------------------------
	 * Post type + admin.
	 * ------------------------------------------------------------------ */

	public static function register() {
		register_post_type(
			self::CPT,
			[
				'labels'          => [
					'name'          => 'Checkout Designs',
					'singular_name' => 'Checkout Design',
					'menu_name'     => 'Checkout Designs',
					'all_items'     => 'Checkout Designs',
					'add_new'       => 'Add New Design',
					'add_new_item'  => 'Add New Checkout Design',
					'edit_item'     => 'Edit Checkout Design',
					'new_item'      => 'New Checkout Design',
					'not_found'     => 'No checkout designs yet. Start from a template above.',
				],
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => false, // added under ShelfGrid by admin_menu()
				'show_in_rest'    => true,
				'capability_type' => 'page',
				'map_meta_cap'    => true,
				'supports'        => [ 'title', 'editor', 'custom-fields', 'revisions' ],
				'template'        => Design_Library::template_blocks( self::CPT, 'classic' ),
			]
		);
	}

	public static function admin_menu() {
		add_submenu_page( 'shelfgrid', 'Checkout Designs', 'Checkout Designs', 'edit_pages', 'edit.php?post_type=' . self::CPT );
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
				$out['shelfgrid_co_active'] = 'Checkout Page';
				$out['shelfgrid_co_fields'] = 'Fields';
			}
		}
		return $out;
	}

	public static function column( $column, $post_id ) {
		if ( 'shelfgrid_co_active' === $column ) {
			echo (int) get_option( self::OPTION ) === (int) $post_id ? '<span class="dashicons dashicons-yes-alt" style="color:#00a32a"></span> Active' : '—';
		} elseif ( 'shelfgrid_co_fields' === $column ) {
			$parts = [];
			foreach ( self::fields_config( $post_id ) as $section => $conf ) {
				$parts[] = ucfirst( $section ) . ' ' . count( array_filter( (array) $conf['rows'], static fn( $r ) => 'yes' === ( $r['enabled'] ?? 'yes' ) ) );
			}
			echo esc_html( $parts ? implode( ' · ', $parts ) : 'WooCommerce defaults' );
		}
	}

	public static function row_actions( $actions, $post ) {
		if ( self::CPT === $post->post_type && 'publish' === $post->post_status && current_user_can( 'edit_pages' ) ) {
			if ( (int) get_option( self::OPTION ) !== (int) $post->ID ) {
				$url                                = wp_nonce_url( admin_url( 'admin-post.php?action=shelfgrid_checkout_activate&post=' . $post->ID ), 'shelfgrid_checkout_activate_' . $post->ID );
				$actions['shelfgrid_checkout_activate'] = '<a href="' . esc_url( $url ) . '">Set as active</a>';
			}
			$actions['shelfgrid_checkout_view'] = '<a href="' . esc_url( add_query_arg( 'shelfgrid_checkout_design', $post->ID, wc_get_checkout_url() ) ) . '" target="_blank">Try on checkout page</a>';
		}
		return $actions;
	}

	public static function activate() {
		$id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
		check_admin_referer( 'shelfgrid_checkout_activate_' . $id );
		if ( ! current_user_can( 'edit_pages' ) || self::CPT !== get_post_type( $id ) ) {
			wp_die( 'Not allowed.' );
		}
		update_option( self::OPTION, $id );
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . self::CPT ) );
		exit;
	}

	/** Checkout parts only inside checkout designs, plus Cart Steps / Trust / Free Shipping Bar there. */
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
		$allowed = array_values(
			array_filter(
				$allowed,
				static function ( $name ) use ( $in_design ) {
					if ( 'shelfgrid/woo-checkout-design' === $name ) {
						return ! $in_design;
					}
					return 0 !== strpos( $name, 'shelfgrid/woo-checkout-' ) || $in_design;
				}
			)
		);
		if ( $in_design ) {
			$allowed = array_values( array_unique( array_merge( $allowed, [ 'shelfgrid/woo-cart-steps', 'shelfgrid/woo-cart-trust', 'shelfgrid/woo-cart-shipping-bar' ] ) ) );
		}
		return $allowed;
	}

	public static function block_category( $categories ) {
		foreach ( $categories as $c ) {
			if ( 'shelfgrid-woo-checkout' === $c['slug'] ) {
				return $categories;
			}
		}
		array_unshift( $categories, [ 'slug' => 'shelfgrid-woo-checkout', 'title' => 'ShelfGrid Checkout', 'icon' => null ] );
		return $categories;
	}

	/* ---------------------------------------------------------------------
	 * Config compiled from the design's blocks.
	 * ------------------------------------------------------------------ */

	/** Walk parsed blocks, calling $fn for each one named $name. */
	public static function walk( array $blocks, callable $fn ) {
		foreach ( $blocks as $b ) {
			$fn( $b );
			if ( ! empty( $b['innerBlocks'] ) ) {
				self::walk( $b['innerBlocks'], $fn );
			}
		}
	}

	public static function compile( $post_id ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		$post   = get_post( $post_id );
		$plugin = \SHELFGRID_BC\Plugin::instance();
		$config = [ 'fields' => [], 'button_text' => '' ];
		self::walk(
			parse_blocks( (string) $post->post_content ),
			static function ( $b ) use ( $plugin, &$config ) {
				if ( 'shelfgrid/woo-checkout-fields' === $b['blockName'] ) {
					$block    = $plugin->get_block( 'shelfgrid/woo-checkout-fields' );
					$s        = $block->prepare_settings( (array) $b['attrs'] );
					$section  = in_array( $s['section'], [ 'billing', 'shipping', 'order' ], true ) ? $s['section'] : 'billing';
					$config['fields'][ $section ] = [ 'rows' => array_values( (array) $s['fields'] ), 'style' => $s['field_style'] ];
				} elseif ( 'shelfgrid/woo-checkout-payment' === $b['blockName'] ) {
					$block                 = $plugin->get_block( 'shelfgrid/woo-checkout-payment' );
					$s                     = $block->prepare_settings( (array) $b['attrs'] );
					$config['button_text'] = (string) $s['button_text'];
				}
			}
		);
		update_post_meta( $post_id, self::META_CONFIG, $config );
	}

	/** @return array section => [ rows, style ] for a design (empty = WooCommerce defaults). */
	public static function fields_config( $id ) {
		$config = $id ? get_post_meta( $id, self::META_CONFIG, true ) : [];
		return is_array( $config ) && ! empty( $config['fields'] ) ? $config['fields'] : [];
	}

	/** Published design to use: the requested one, else the active one, else the newest. */
	public static function design_id( $requested = 0 ) {
		foreach ( [ (int) $requested, (int) get_option( self::OPTION ) ] as $id ) {
			if ( $id && self::CPT === get_post_type( $id ) && ( 'publish' === get_post_status( $id ) || current_user_can( 'edit_post', $id ) ) ) {
				return $id;
			}
		}
		$newest = get_posts( [ 'post_type' => self::CPT, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ] );
		return $newest ? (int) $newest[0] : 0;
	}

	/**
	 * Design for this request: ?shelfgrid_checkout_design= (editors trying a design), the hidden field
	 * posted with the checkout form, or the one inside update_order_review's post_data.
	 */
	public static function processing_design_id() {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}
		// phpcs:disable WordPress.Security.NonceVerification -- read-only choice of layout; only the active design or one the user can edit.
		$try = 0;
		if ( isset( $_POST['shelfgrid_checkout_design'] ) ) {
			$try = (int) $_POST['shelfgrid_checkout_design'];
		} elseif ( isset( $_POST['post_data'] ) ) {
			parse_str( wp_unslash( (string) $_POST['post_data'] ), $posted ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only one value is used, cast to int below.
			$try = (int) ( $posted['shelfgrid_checkout_design'] ?? 0 );
		} elseif ( isset( $_GET['shelfgrid_checkout_design'] ) ) {
			$try = (int) $_GET['shelfgrid_checkout_design'];
		}
		// phpcs:enable
		$page = self::page_setting();
		if ( $try && ! in_array( $try, [ (int) get_option( self::OPTION ), $page ], true ) && ! current_user_can( 'edit_post', $try ) ) {
			$try = 0;
		}
		$cache = self::design_id( $try ?: $page );
		return $cache;
	}

	/** Design chosen in the checkout page's Checkout Design block (0 = active). */
	public static function page_setting() {
		$page = get_post( wc_get_page_id( 'checkout' ) );
		$id   = 0;
		if ( $page && false !== strpos( $page->post_content, 'wp:shelfgrid/woo-checkout-design' ) ) {
			self::walk(
				parse_blocks( $page->post_content ),
				static function ( $b ) use ( &$id ) {
					if ( 'shelfgrid/woo-checkout-design' === $b['blockName'] && ! empty( $b['attrs']['design'] ) ) {
						$id = (int) $b['attrs']['design'];
					}
				}
			);
		}
		return $id;
	}

	/** Place order button text from the design's Payment block ("%s" = order total). */
	public static function button_text( $text ) {
		$config = get_post_meta( self::processing_design_id(), self::META_CONFIG, true );
		$custom = is_array( $config ) ? (string) ( $config['button_text'] ?? '' ) : '';
		if ( '' === $custom ) {
			return $text;
		}
		$total = WC()->cart ? html_entity_decode( wp_strip_all_tags( wc_price( WC()->cart->get_total( 'edit' ) ) ), ENT_QUOTES ) : '';
		return str_replace( '%s', $total, $custom );
	}

	/* ---------------------------------------------------------------------
	 * Rendering.
	 * ------------------------------------------------------------------ */

	public static function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_CO_URL . 'blocks/checkout/checkout-blocks.css', [ 'shelfgrid', Cart_Designs::STYLE ], (string) filemtime( SHELFGRID_CO_PATH . 'blocks/checkout/checkout-blocks.css' ) );
		wp_register_script( self::SCRIPT, SHELFGRID_CO_URL . 'assets/js/checkout.js', [ 'jquery' ], SHELFGRID_VERSION, [ 'in_footer' => true ] );
	}

	private static function on_checkout_form() {
		return is_checkout() && ! is_wc_endpoint_url( 'order-received' ) && ! is_wc_endpoint_url( 'order-pay' );
	}

	public static function enqueue_for_checkout_page() {
		$post = get_post();
		if ( ! self::on_checkout_form() || ! $post || ! has_block( 'shelfgrid/woo-checkout-design', $post ) ) {
			return;
		}
		wp_enqueue_style( self::STYLE );
		wp_enqueue_style( 'shelfgrid-bc-container' );
		wp_enqueue_script( self::SCRIPT );
		wp_localize_script(
			self::SCRIPT,
			'shelfgridCheckout',
			[
				'applyCoupon' => \WC_AJAX::get_endpoint( 'apply_coupon' ),
				'nonce'       => wp_create_nonce( 'apply-coupon' ),
				'i18n'        => [
					'enterCode' => __( 'Please enter a coupon code.', 'shelfgrid' ),
					'show'      => __( 'Show order summary', 'shelfgrid' ),
					'hide'      => __( 'Hide order summary', 'shelfgrid' ),
				],
			]
		);
		$id = self::processing_design_id();
		if ( $id ) {
			\SHELFGRID_BC\Plugin::instance()->enqueue_post_css( $id );
		}
	}

	/** The checkout: notices + form.checkout around the design. */
	public static function render_checkout( $design_id ) {
		if ( \SHELFGRID_BC\Plugin::is_editor_preview() || ! WC()->cart ) {
			Cart_Data::set_mode( null );
			$html = Cart_Designs::render_design( $design_id );
			return '<div class="shelfgrid-checkout is-preview"><div class="shelfgrid-checkout__form">' . $html . '</div></div>';
		}
		if ( is_wc_endpoint_url( 'order-received' ) ) {
			$thankyou = class_exists( Thankyou_Designs::class ) ? Thankyou_Designs::render_order_received() : ''; // '' = WooCommerce's own screen
			return '' !== $thankyou ? $thankyou : do_shortcode( '[woocommerce_checkout]' );
		}
		if ( is_wc_endpoint_url( 'order-pay' ) ) {
			return do_shortcode( '[woocommerce_checkout]' );
		}
		$checkout = WC()->checkout();
		if ( WC()->cart->is_empty() ) {
			return '<div class="woocommerce shelfgrid-checkout">' . wc_print_notices( true ) . '<p class="cart-empty woocommerce-info">' . esc_html__( 'Your cart is currently empty.', 'shelfgrid' ) . ' <a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Return to shop', 'shelfgrid' ) . '</a></p></div>';
		}
		if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
			return '<div class="woocommerce shelfgrid-checkout"><p class="woocommerce-info">' . esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'shelfgrid' ) ) ) . '</p></div>'; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
		}
		wc_maybe_define_constant( 'WOOCOMMERCE_CHECKOUT', true );
		do_action( 'woocommerce_check_cart_items' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
		WC()->cart->calculate_totals();
		Cart_Data::set_mode( 'live' );
		$notices = wc_print_notices( true );
		$body    = Cart_Designs::render_design( $design_id );
		Cart_Data::set_mode( null );

		return '<div class="woocommerce shelfgrid-checkout">' . $notices
			. '<form name="checkout" method="post" class="checkout woocommerce-checkout shelfgrid-checkout__form" action="' . esc_url( wc_get_checkout_url() ) . '" enctype="multipart/form-data" aria-label="' . esc_attr__( 'Checkout', 'shelfgrid' ) . '">'
			. '<input type="hidden" name="shelfgrid_checkout_design" value="' . (int) $design_id . '">'
			. $body
			. '</form></div>';
	}

	/** Re-rendered summary / delivery / free-shipping blocks after WooCommerce updates totals. */
	public static function fragments( $fragments ) {
		$id     = self::processing_design_id();
		$design = $id ? get_post( $id ) : null;
		if ( ! $design ) {
			return $fragments;
		}
		$saved = $GLOBALS['post'] ?? null;
		$GLOBALS['post'] = $design;
		setup_postdata( $design );
		Cart_Data::set_mode( 'live' );
		self::walk(
			parse_blocks( $design->post_content ),
			static function ( $b ) use ( &$fragments ) {
				if ( in_array( $b['blockName'], self::DYNAMIC, true ) && ! empty( $b['attrs']['_id'] ) ) {
					$fragments[ '.shelfgrid-' . sanitize_html_class( $b['attrs']['_id'] ) ] = render_block( $b );
				}
			}
		);
		Cart_Data::set_mode( null );
		$GLOBALS['post'] = $saved;
		return $fragments;
	}
}
