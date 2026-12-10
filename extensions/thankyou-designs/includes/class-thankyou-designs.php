<?php
/**
 * Thank You Designs: the order received page designed in the block editor.
 *
 *   Designs   CPT shelfgrid_ty_design, under ShelfGrid → Thank You Designs (with the template
 *             library). One is active (option shelfgrid_ty_active_design). Built from the Thank You
 *             blocks (blocks/thankyou/block.php), ShelfGrid Container and core blocks. Editors try one
 *             with ?shelfgrid_ty_design=ID on an order received URL. Meta: preview order (editor only).
 *   Page      The Checkout Design block calls render_order_received() on the order-received
 *             endpoint. It keeps WooCommerce's rules: the order key must match, a registered
 *             customer must be logged in, guests may have to confirm their email (those cases,
 *             and failed orders, show WooCommerce's own screens), and it empties the cart. It
 *             fires woocommerce_before_thankyou, woocommerce_thankyou_{gateway} (bank details,
 *             cash on delivery note … through the Payment block, or at the end) and
 *             woocommerce_thankyou (analytics) without WooCommerce's own details table.
 *   AJAX      ?wc-ajax=shelfgrid_ty_feedback (one-question survey → order meta + note) and
 *             ?wc-ajax=shelfgrid_ty_account (guest → account; WooCommerce emails a set-password link),
 *             both checked against the order key.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Thankyou_Designs {

	const CPT          = 'shelfgrid_ty_design';
	const OPTION       = 'shelfgrid_ty_active_design';
	const META_PREVIEW = '_shelfgrid_ty_preview_order';
	const STYLE        = 'shelfgrid-thankyou-blocks';
	const SCRIPT       = 'shelfgrid-thankyou';

	/** @var \WC_Order|null Order being shown. */
	private static $order = null;

	/** @var bool Whether a Payment block printed the gateway's thank-you output. */
	public static $payment_done = false;

	public static function init() {
		add_action( 'init', [ __CLASS__, 'register' ] );
		add_action( 'init', [ __CLASS__, 'register_assets' ], 6 );
		add_action( 'admin_menu', [ __CLASS__, 'admin_menu' ], 23 );
		add_filter( 'parent_file', [ __CLASS__, 'parent_file' ] );
		add_filter( 'submenu_file', [ __CLASS__, 'submenu_file' ] );
		add_filter( 'manage_' . self::CPT . '_posts_columns', [ __CLASS__, 'columns' ] );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', [ __CLASS__, 'column' ], 10, 2 );
		add_filter( 'post_row_actions', [ __CLASS__, 'row_actions' ], 10, 2 );
		add_action( 'admin_post_shelfgrid_ty_activate', [ __CLASS__, 'activate' ] );
		add_action( 'add_meta_boxes_' . self::CPT, [ __CLASS__, 'meta_box' ] );
		add_action( 'save_post_' . self::CPT, [ __CLASS__, 'save_meta' ] );
		add_filter( 'allowed_block_types_all', [ __CLASS__, 'limit_blocks' ], 13, 2 );
		add_filter( 'block_categories_all', [ __CLASS__, 'block_category' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue' ], 20 );
		add_action( 'wc_ajax_shelfgrid_ty_feedback', [ __CLASS__, 'ajax_feedback' ] );
		add_action( 'wc_ajax_shelfgrid_ty_account', [ __CLASS__, 'ajax_account' ] );
	}

	/* ---------------------------------------------------------------------
	 * Post type + admin.
	 * ------------------------------------------------------------------ */

	public static function register() {
		register_post_type(
			self::CPT,
			[
				'labels'          => [
					'name'          => 'Thank You Designs',
					'singular_name' => 'Thank You Design',
					'menu_name'     => 'Thank You Designs',
					'all_items'     => 'Thank You Designs',
					'add_new'       => 'Add New Design',
					'add_new_item'  => 'Add New Thank You Design',
					'edit_item'     => 'Edit Thank You Design',
					'new_item'      => 'New Thank You Design',
					'not_found'     => 'No thank you designs yet. Start from a template above.',
				],
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => false,
				'show_in_rest'    => true,
				'capability_type' => 'page',
				'map_meta_cap'    => true,
				'supports'        => [ 'title', 'editor', 'custom-fields', 'revisions' ],
				'template'        => Design_Library::template_blocks( self::CPT, 'celebrate' ),
			]
		);
	}

	public static function admin_menu() {
		add_submenu_page( 'shelfgrid', 'Thank You Designs', 'Thank You Designs', 'edit_pages', 'edit.php?post_type=' . self::CPT );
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
				$out['shelfgrid_ty_active'] = 'Order Received Page';
			}
		}
		return $out;
	}

	public static function column( $column, $post_id ) {
		if ( 'shelfgrid_ty_active' === $column ) {
			echo (int) get_option( self::OPTION ) === (int) $post_id ? '<span class="dashicons dashicons-yes-alt" style="color:#00a32a"></span> Active' : '—';
		}
	}

	/** Order received URL of the newest order (for "Try"). */
	private static function sample_url() {
		$orders = wc_get_orders( [ 'limit' => 1, 'orderby' => 'date', 'order' => 'DESC', 'type' => 'shop_order' ] );
		return $orders ? $orders[0]->get_checkout_order_received_url() : '';
	}

	public static function row_actions( $actions, $post ) {
		if ( self::CPT === $post->post_type && 'publish' === $post->post_status && current_user_can( 'edit_pages' ) ) {
			if ( (int) get_option( self::OPTION ) !== (int) $post->ID ) {
				$url                         = wp_nonce_url( admin_url( 'admin-post.php?action=shelfgrid_ty_activate&post=' . $post->ID ), 'shelfgrid_ty_activate_' . $post->ID );
				$actions['shelfgrid_ty_activate'] = '<a href="' . esc_url( $url ) . '">Set as active</a>';
			}
			$sample = self::sample_url();
			if ( $sample ) {
				$actions['shelfgrid_ty_view'] = '<a href="' . esc_url( add_query_arg( 'shelfgrid_ty_design', $post->ID, $sample ) ) . '" target="_blank">Try on the latest order</a>';
			}
		}
		return $actions;
	}

	public static function activate() {
		$id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
		check_admin_referer( 'shelfgrid_ty_activate_' . $id );
		if ( ! current_user_can( 'edit_pages' ) || self::CPT !== get_post_type( $id ) ) {
			wp_die( 'Not allowed.' );
		}
		update_option( self::OPTION, $id );
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . self::CPT ) );
		exit;
	}

	public static function meta_box() {
		add_meta_box( 'shelfgrid-ty-settings', 'Thank You Design', [ __CLASS__, 'render_meta_box' ], self::CPT, 'side' );
	}

	public static function render_meta_box( \WP_Post $post ) {
		wp_nonce_field( 'shelfgrid_ty_meta', 'shelfgrid_ty_meta_nonce' );
		$current = (int) get_post_meta( $post->ID, self::META_PREVIEW, true );
		$orders  = wc_get_orders( [ 'limit' => 20, 'orderby' => 'date', 'order' => 'DESC', 'type' => 'shop_order' ] );
		echo '<p><label for="shelfgrid-ty-preview"><strong>Preview with order</strong></label><br><select id="shelfgrid-ty-preview" name="shelfgrid_ty_preview" style="width:100%"><option value="0">Newest order</option>';
		foreach ( $orders as $o ) {
			echo '<option value="' . (int) $o->get_id() . '"' . selected( $current, $o->get_id(), false ) . '>#' . esc_html( $o->get_order_number() . ' · ' . $o->get_formatted_billing_full_name() . ' · ' . wc_get_order_status_name( $o->get_status() ) ) . '</option>';
		}
		echo '</select></p><p class="description">Only the editor uses it. Save and reload to switch. Text fields accept {first_name}, {name}, {order_number}, {email}, {total}, {date}, {payment_method}, {items}.</p>';
	}

	public static function save_meta( $post_id ) {
		if ( ! isset( $_POST['shelfgrid_ty_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['shelfgrid_ty_meta_nonce'] ), 'shelfgrid_ty_meta' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, self::META_PREVIEW, isset( $_POST['shelfgrid_ty_preview'] ) ? (int) $_POST['shelfgrid_ty_preview'] : 0 );
	}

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
		$allowed = array_values( array_filter( $allowed, static fn( $name ) => 0 !== strpos( $name, 'shelfgrid/woo-ty-' ) || $in_design ) );
		if ( $in_design ) {
			$allowed = array_values( array_unique( array_merge( $allowed, [ 'shelfgrid/woo-cart-trust' ] ) ) );
		}
		return $allowed;
	}

	public static function block_category( $categories ) {
		foreach ( $categories as $c ) {
			if ( 'shelfgrid-woo-ty' === $c['slug'] ) {
				return $categories;
			}
		}
		array_unshift( $categories, [ 'slug' => 'shelfgrid-woo-ty', 'title' => 'ShelfGrid Thank You', 'icon' => null ] );
		return $categories;
	}

	/* ---------------------------------------------------------------------
	 * Order context.
	 * ------------------------------------------------------------------ */

	/** @return \WC_Order|null The order on the page; in the editor, the design's preview order. */
	public static function order() {
		if ( self::$order ) {
			return self::$order;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- editor preview hint.
		$design = isset( $_GET['shelfgrid_ty_post'] ) ? (int) $_GET['shelfgrid_ty_post'] : 0;
		if ( \SHELFGRID_BC\Plugin::is_editor_preview() && current_user_can( 'edit_shop_orders' ) ) {
			$id    = $design ? (int) get_post_meta( $design, self::META_PREVIEW, true ) : 0;
			$order = $id ? wc_get_order( $id ) : null;
			if ( ! $order ) {
				$orders = wc_get_orders( [ 'limit' => 1, 'orderby' => 'date', 'order' => 'DESC', 'type' => 'shop_order' ] );
				$order  = $orders ? $orders[0] : null;
			}
			self::$order = $order ?: null;
		}
		return self::$order;
	}

	/** Replace {tokens} in a text with the order's values (plain text, escape on output). */
	public static function tokens( $text, \WC_Order $order ) {
		$count = array_sum( array_map( static fn( $i ) => (int) $i->get_quantity(), $order->get_items() ) );
		return strtr(
			(string) $text,
			[
				'{first_name}'     => $order->get_billing_first_name() ?: __( 'friend', 'shelfgrid' ),
				'{name}'           => $order->get_formatted_billing_full_name(),
				'{order_number}'   => $order->get_order_number(),
				'{email}'          => $order->get_billing_email(),
				'{total}'          => html_entity_decode( wp_strip_all_tags( wc_price( $order->get_total(), [ 'currency' => $order->get_currency() ] ) ) ),
				'{date}'           => wc_format_datetime( $order->get_date_created() ),
				'{payment_method}' => $order->get_payment_method_title(),
				'{items}'          => (string) $count,
			]
		);
	}

	/* ---------------------------------------------------------------------
	 * Rendering.
	 * ------------------------------------------------------------------ */

	public static function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_TY_URL . 'blocks/thankyou/thankyou-blocks.css', [ 'shelfgrid', Cart_Designs::STYLE ], SHELFGRID_VERSION );
		wp_register_script( self::SCRIPT, SHELFGRID_TY_URL . 'assets/js/thankyou.js', [], SHELFGRID_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
	}

	/** Design for this request: ?shelfgrid_ty_design= (editors), else the active one. */
	public static function design_id() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only layout switch for editors.
		$try = isset( $_GET['shelfgrid_ty_design'] ) ? (int) $_GET['shelfgrid_ty_design'] : 0;
		if ( $try && self::CPT === get_post_type( $try ) && current_user_can( 'edit_post', $try ) ) {
			return $try;
		}
		$id = (int) get_option( self::OPTION );
		return $id && self::CPT === get_post_type( $id ) && 'publish' === get_post_status( $id ) ? $id : 0;
	}

	public static function enqueue() {
		if ( ! is_wc_endpoint_url( 'order-received' ) || ! self::design_id() ) {
			return;
		}
		wp_enqueue_style( self::STYLE );
		wp_enqueue_style( 'shelfgrid-bc-container' );
		wp_enqueue_script( self::SCRIPT );
		wp_localize_script(
			self::SCRIPT,
			'shelfgridThankyou',
			[
				'feedback' => \WC_AJAX::get_endpoint( 'shelfgrid_ty_feedback' ),
				'account'  => \WC_AJAX::get_endpoint( 'shelfgrid_ty_account' ),
				'nonce'    => wp_create_nonce( 'shelfgrid-ty' ),
				'i18n'     => [
					'copied' => __( 'Copied!', 'shelfgrid' ),
					'error'  => __( 'Something went wrong. Please try again.', 'shelfgrid' ),
				],
			]
		);
		\SHELFGRID_BC\Plugin::instance()->enqueue_post_css( self::design_id() );
	}

	/** The order received page, or '' to let WooCommerce render it. */
	public static function render_order_received() {
		$design = self::design_id();
		if ( ! $design ) {
			return '';
		}
		global $wp;
		$order_id = apply_filters( 'woocommerce_thankyou_order_id', absint( $wp->query_vars['order-received'] ?? 0 ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the order key is the check.
		$key   = apply_filters( 'woocommerce_thankyou_order_key', empty( $_GET['key'] ) ? '' : sanitize_text_field( wp_unslash( $_GET['key'] ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
		$order = $order_id ? wc_get_order( $order_id ) : false;
		if ( ! $order instanceof \WC_Order || ! hash_equals( $order->get_order_key(), (string) $key ) || $order->has_status( 'failed' ) ) {
			return '';
		}
		// Registered customers must be logged in; guests may need to confirm their email: WooCommerce's screens.
		$verify_known = apply_filters( 'woocommerce_order_received_verify_known_shoppers', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
		if ( $verify_known && $order->get_customer_id() && get_current_user_id() !== $order->get_customer_id() ) {
			return '';
		}
		if ( ! $order->get_customer_id() && class_exists( '\Automattic\WooCommerce\Utilities\Users' ) && method_exists( '\Automattic\WooCommerce\Utilities\Users', 'should_user_verify_order_email' ) ) {
			$email = wp_verify_nonce( filter_input( INPUT_POST, 'check_submission' ), 'wc_verify_email' ) ? sanitize_email( wp_unslash( filter_input( INPUT_POST, 'email' ) ) ) : null;
			if ( \Automattic\WooCommerce\Utilities\Users::should_user_verify_order_email( $order->get_id(), $email, 'order-received' ) ) {
				return '';
			}
		}

		// What WooCommerce does on this page.
		if ( WC()->session ) {
			unset( WC()->session->order_awaiting_payment );
		}
		wc_empty_cart();

		self::$order        = $order;
		self::$payment_done = false;

		ob_start();
		do_action( 'woocommerce_before_thankyou', $order->get_id() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
		$before = ob_get_clean();

		$body = Cart_Designs::render_design( $design );

		$payment = '';
		if ( ! self::$payment_done ) {
			ob_start();
			do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			$payment = trim( ob_get_clean() );
			$payment = '' !== $payment ? '<div class="shelfgrid-ty__gateway">' . $payment . '</div>' : '';
		}

		// Analytics / plugins listen here; WooCommerce's own details table is replaced by the design.
		$had = has_action( 'woocommerce_thankyou', 'woocommerce_order_details_table' );
		if ( false !== $had ) {
			remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', $had );
		}
		ob_start();
		do_action( 'woocommerce_thankyou', $order->get_id() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
		$after = ob_get_clean();
		if ( false !== $had ) {
			add_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', $had );
		}

		return '<div class="woocommerce shelfgrid-ty woocommerce-order" data-shelfgrid-ty="' . esc_attr( wp_json_encode( [ 'order' => $order->get_id(), 'key' => $order->get_order_key() ] ) ) . '">'
			. wc_print_notices( true ) . $before . $body . $payment . $after . '</div>';
	}

	/* ---------------------------------------------------------------------
	 * AJAX (order id + key + nonce).
	 * ------------------------------------------------------------------ */

	/** @return \WC_Order The order from the request, or the request ends with an error. */
	private static function request_order() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified here.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce'] ), 'shelfgrid-ty' ) ) {
			wp_send_json_error( [ 'message' => __( 'Please reload the page and try again.', 'shelfgrid' ) ], 403 );
		}
		$order = wc_get_order( isset( $_POST['order'] ) ? (int) $_POST['order'] : 0 );
		$key   = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
		// phpcs:enable
		if ( ! $order instanceof \WC_Order || ! hash_equals( $order->get_order_key(), (string) $key ) ) {
			wp_send_json_error( [ 'message' => __( 'Order not found.', 'shelfgrid' ) ], 404 );
		}
		return $order;
	}

	/** One-question survey: rating 1-5 or a choice, plus an optional comment. */
	public static function ajax_feedback() {
		$order = self::request_order();
		if ( $order->get_meta( '_shelfgrid_ty_feedback' ) ) {
			wp_send_json_success( [ 'message' => __( 'Thanks, we already have your answer.', 'shelfgrid' ) ] );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in request_order().
		$question = sanitize_text_field( wp_unslash( $_POST['question'] ?? '' ) );
		$answer   = sanitize_text_field( wp_unslash( $_POST['answer'] ?? '' ) );
		$comment  = sanitize_textarea_field( wp_unslash( $_POST['comment'] ?? '' ) );
		// phpcs:enable
		if ( '' === $answer ) {
			wp_send_json_error( [ 'message' => __( 'Please pick an answer.', 'shelfgrid' ) ] );
		}
		$order->update_meta_data( '_shelfgrid_ty_feedback', [ 'question' => mb_substr( $question, 0, 200 ), 'answer' => mb_substr( $answer, 0, 100 ), 'comment' => mb_substr( $comment, 0, 1000 ), 'time' => time() ] );
		$order->save();
		/* translators: 1: question, 2: answer, 3: comment. */
		$order->add_order_note( sprintf( __( 'Customer feedback — %1$s %2$s%3$s', 'shelfgrid' ), $question, $answer, $comment ? ' · “' . $comment . '”' : '' ) );
		wp_send_json_success( [ 'message' => __( 'Thank you! Your answer helps us improve.', 'shelfgrid' ) ] );
	}

	/**
	 * Guest → account with the order's email. WooCommerce creates the customer with a generated
	 * password and emails a link to set it, so only the inbox owner can use the account. The
	 * order (and earlier guest orders with that email) are linked to it.
	 */
	public static function ajax_account() {
		$order = self::request_order();
		$email = $order->get_billing_email();
		if ( $order->get_customer_id() || ! $email ) {
			wp_send_json_error( [ 'message' => __( 'This order already belongs to an account.', 'shelfgrid' ) ] );
		}
		if ( email_exists( $email ) ) {
			wp_send_json_error( [ 'message' => __( 'An account with this email already exists. Log in to see your orders.', 'shelfgrid' ), 'login' => wc_get_page_permalink( 'myaccount' ) ] );
		}
		$force    = static fn() => 'yes';
		add_filter( 'pre_option_woocommerce_registration_generate_password', $force );
		$customer = wc_create_new_customer(
			$email,
			'',
			'',
			[
				'first_name' => $order->get_billing_first_name(),
				'last_name'  => $order->get_billing_last_name(),
			]
		);
		remove_filter( 'pre_option_woocommerce_registration_generate_password', $force );
		if ( is_wp_error( $customer ) ) {
			wp_send_json_error( [ 'message' => wp_strip_all_tags( $customer->get_error_message() ) ] );
		}
		$order->set_customer_id( $customer );
		$order->save();
		wc_update_new_customer_past_orders( $customer );
		$wc_customer = new \WC_Customer( $customer );
		foreach ( [ 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country', 'phone' ] as $field ) {
			$wc_customer->{"set_billing_$field"}( $order->{"get_billing_$field"}() );
			if ( 'phone' !== $field ) {
				$wc_customer->{"set_shipping_$field"}( $order->{"get_shipping_$field"}() );
			}
		}
		$wc_customer->save();
		/* translators: %s: email address. */
		wp_send_json_success( [ 'message' => sprintf( __( 'Account created! We sent a link to %s to set your password.', 'shelfgrid' ), $email ) ] );
	}
}
