<?php
/**
 * Quick Cart: a side cart that slides in from the right (WoodMart's "cart widget side"), with
 * quantity steppers, remove, subtotal, View cart and Checkout. No free shipping bar.
 *
 * Opened by: cart links in a Theme Builder header (.shelfgrid-tb-header a[href=cart URL]),
 * any element with [data-shelfgrid-quick-cart] or .shelfgrid-quick-cart-open, and after a
 * product is added to the cart (WooCommerce's added_to_cart event) unless a popup is open.
 * On the cart and checkout pages cart links work as plain links.
 *
 * The panel's contents and the live cart badges (.shelfgrid-cart-count / .shelfgrid-cart-total,
 * printed by the Text Badge block) ride WooCommerce's cart fragments, so every add to cart
 * refreshes them. Quantity and remove post ?wc-ajax=shelfgrid_qcart.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Quick_Cart {

	const ACTION = 'shelfgrid_qcart';
	const NONCE  = 'shelfgrid-qcart';
	const SCRIPT = 'shelfgrid-quick-cart';
	const STYLE  = 'shelfgrid-quick-cart';

	public static function init() {
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue' ] );
		add_action( 'wp_footer', [ __CLASS__, 'render_panel' ], 5 ); // before the footer scripts (20).
		add_filter( 'woocommerce_add_to_cart_fragments', [ __CLASS__, 'fragments' ] );
		add_action( 'wc_ajax_' . self::ACTION, [ __CLASS__, 'ajax' ] );
	}

	/** Shown on the front end, except on the cart and checkout pages (they are the cart). */
	private static function active() {
		return function_exists( 'WC' ) && WC()->cart && ! is_admin() && ! is_cart() && ! is_checkout();
	}

	public static function enqueue() {
		if ( ! self::active() ) {
			return;
		}
		$v = static fn( $f ) => SHELFGRID_VERSION . '.' . filemtime( SHELFGRID_PATH . $f );
		wp_enqueue_style( self::STYLE, SHELFGRID_URL . 'assets/css/quick-cart.css', [ 'shelfgrid-bc-frontend' ], $v( 'assets/css/quick-cart.css' ) );
		wp_enqueue_script( self::SCRIPT, SHELFGRID_URL . 'assets/js/quick-cart.js', [ 'jquery' ], $v( 'assets/js/quick-cart.js' ), [ 'in_footer' => true ] );
		wp_localize_script(
			self::SCRIPT,
			'shelfgridQuickCart',
			[
				'ajax'    => \WC_AJAX::get_endpoint( self::ACTION ),
				'cartUrl' => wc_get_cart_url(),
			]
		);
	}

	public static function render_panel() {
		if ( ! self::active() ) {
			return;
		}
		?>
		<div class="shelfgrid-qcart" hidden>
			<div class="shelfgrid-qcart__overlay" data-qcart-close></div>
			<aside class="shelfgrid-qcart__panel shelfgrid-d-flex" role="dialog" aria-modal="true" aria-labelledby="shelfgrid-qcart-title" tabindex="-1">
				<div class="shelfgrid-qcart__head shelfgrid-d-flex">
					<h2 class="shelfgrid-qcart__title" id="shelfgrid-qcart-title"><?php esc_html_e( 'Shopping cart', 'shelfgrid' ); ?></h2>
					<button type="button" class="shelfgrid-qcart__close shelfgrid-d-inline-flex" data-qcart-close>
						<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round"/></svg>
						<span><?php esc_html_e( 'Close', 'shelfgrid' ); ?></span>
					</button>
				</div>
				<?php echo self::content(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
			</aside>
		</div>
		<?php
	}

	/** The panel body: items, or the empty message; subtotal and buttons. */
	public static function content() {
		$cart = WC()->cart;
		ob_start();
		echo '<div class="shelfgrid-qcart__content shelfgrid-d-flex" data-nonce="' . esc_attr( wp_create_nonce( self::NONCE ) ) . '">';
		if ( $cart->is_empty() ) {
			echo '<div class="shelfgrid-qcart__empty shelfgrid-d-flex">';
			echo '<svg viewBox="0 0 24 24" width="64" height="64" aria-hidden="true"><path d="M6 7h12l-1 13H7L6 7zm3 0a3 3 0 0 1 6 0" stroke="currentColor" stroke-width="1.2" fill="none" stroke-linejoin="round"/></svg>';
			echo '<p>' . esc_html__( 'No products in the cart.', 'shelfgrid' ) . '</p>';
			echo '<a class="shelfgrid-qcart__btn shelfgrid-qcart__btn--accent" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Return to shop', 'shelfgrid' ) . '</a>';
			echo '</div></div>';
			return ob_get_clean();
		}

		echo '<ul class="shelfgrid-qcart__items">';
		foreach ( $cart->get_cart() as $key => $item ) {
			$product = apply_filters( 'woocommerce_cart_item_product', $item['data'], $item, $key ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			if ( ! $product || ! $product->exists() || $item['quantity'] <= 0 || ! apply_filters( 'woocommerce_widget_cart_item_visible', true, $item, $key ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
				continue;
			}
			$name  = apply_filters( 'woocommerce_cart_item_name', $product->get_name(), $item, $key ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			$link  = apply_filters( 'woocommerce_cart_item_permalink', $product->is_visible() ? $product->get_permalink( $item ) : '', $item, $key ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			$thumb = apply_filters( 'woocommerce_cart_item_thumbnail', $product->get_image( 'woocommerce_thumbnail' ), $item, $key ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			$price = apply_filters( 'woocommerce_cart_item_price', $cart->get_product_price( $product ), $item, $key ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			$max   = $product->get_max_purchase_quantity();
			$solo  = $product->is_sold_individually() || 1 === $max;

			echo '<li class="shelfgrid-qcart__item shelfgrid-d-flex" data-key="' . esc_attr( $key ) . '">';
			echo $link ? '<a class="shelfgrid-qcart__thumb" href="' . esc_url( $link ) . '" tabindex="-1">' . $thumb . '</a>' : '<span class="shelfgrid-qcart__thumb">' . $thumb . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- core image HTML.
			echo '<div class="shelfgrid-qcart__info shelfgrid-d-flex">';
			echo $link ? '<a class="shelfgrid-qcart__name" href="' . esc_url( $link ) . '">' . wp_kses_post( $name ) . '</a>' : '<span class="shelfgrid-qcart__name">' . wp_kses_post( $name ) . '</span>';
			echo wc_get_formatted_cart_item_data( $item ); // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce escapes.
			if ( ! $solo ) {
				printf(
					'<div class="shelfgrid-qcart__qty shelfgrid-d-inline-flex"><button type="button" class="shelfgrid-qcart__step" data-step="-1" aria-label="%1$s">-</button><input type="number" min="0" %2$s step="1" value="%3$d" inputmode="numeric" aria-label="%4$s"><button type="button" class="shelfgrid-qcart__step" data-step="1" aria-label="%5$s">+</button></div>',
					esc_attr__( 'Decrease quantity', 'shelfgrid' ),
					$max > 0 ? 'max="' . (int) $max . '"' : '',
					(int) $item['quantity'],
					/* translators: %s: product name */
					esc_attr( sprintf( __( '%s quantity', 'shelfgrid' ), wp_strip_all_tags( $name ) ) ),
					esc_attr__( 'Increase quantity', 'shelfgrid' )
				);
			}
			echo '<span class="shelfgrid-qcart__line">' . (int) $item['quantity'] . ' &times; ' . wp_kses_post( $price ) . '</span>';
			echo '</div>';
			/* translators: %s: product name */
			echo '<button type="button" class="shelfgrid-qcart__remove shelfgrid-d-inline-flex" aria-label="' . esc_attr( sprintf( __( 'Remove %s from cart', 'shelfgrid' ), wp_strip_all_tags( $name ) ) ) . '"><svg viewBox="0 0 24 24" width="12" height="12" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19" stroke="currentColor" stroke-width="2.4" fill="none" stroke-linecap="round"/></svg></button>';
			echo '</li>';
		}
		echo '</ul>';

		echo '<div class="shelfgrid-qcart__foot">';
		echo '<p class="shelfgrid-qcart__subtotal"><strong>' . esc_html__( 'Subtotal:', 'shelfgrid' ) . '</strong> <span>' . wp_kses_post( $cart->get_cart_subtotal() ) . '</span></p>';
		echo '<div class="shelfgrid-qcart__buttons shelfgrid-d-flex">';
		echo '<a class="shelfgrid-qcart__btn" href="' . esc_url( wc_get_cart_url() ) . '">' . esc_html__( 'View cart', 'shelfgrid' ) . '</a>';
		echo '<a class="shelfgrid-qcart__btn shelfgrid-qcart__btn--accent" href="' . esc_url( wc_get_checkout_url() ) . '">' . esc_html__( 'Checkout', 'shelfgrid' ) . '</a>';
		echo '</div></div></div>';
		return ob_get_clean();
	}

	/**
	 * Live cart values (Mini Cart block, Text Badge "Cart item count" / "Cart subtotal"). Blocks
	 * wrap these in their own part; the fragments replace only these spans. data-count lets a
	 * block hide its count at 0 with CSS.
	 */
	public static function count_html() {
		$n = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
		return '<span class="shelfgrid-cart-count" data-count="' . $n . '">' . $n . '</span>';
	}

	public static function total_html() {
		$total = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_subtotal() : wc_price( 0 );
		return '<span class="shelfgrid-cart-total">' . wp_kses_post( $total ) . '</span>';
	}

	public static function fragments( $fragments ) {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return $fragments;
		}
		$fragments['div.shelfgrid-qcart__content'] = self::content();
		$fragments['span.shelfgrid-cart-count']    = self::count_html();
		$fragments['span.shelfgrid-cart-total']    = self::total_html();
		return $fragments;
	}

	/** POST key + qty (0 removes): change the cart, return fresh fragments. */
	public static function ajax() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified just below.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nonce'] ) ), self::NONCE ) ) {
			wp_send_json_error( [ 'message' => __( 'Your session has expired. Reload the page and try again.', 'shelfgrid' ) ], 403 );
		}
		$key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
		$qty = isset( $_POST['qty'] ) ? max( 0, (int) $_POST['qty'] ) : 0;
		// phpcs:enable
		$cart = WC()->cart;
		$item = $cart->get_cart_item( $key );
		if ( $item ) {
			if ( 0 === $qty ) {
				$cart->remove_cart_item( $key );
			} else {
				$max = $item['data']->get_max_purchase_quantity();
				$cart->set_quantity( $key, $max > 0 ? min( $qty, $max ) : $qty );
			}
			$cart->calculate_totals();
		}
		wc_clear_notices();
		wp_send_json_success(
			[
				'fragments' => apply_filters( 'woocommerce_add_to_cart_fragments', [] ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
				'cart_hash' => $cart->get_cart_hash(),
			]
		);
	}
}
