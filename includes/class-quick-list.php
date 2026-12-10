<?php
/**
 * Quick lists: base for the Wishlist and Compare side panels (class-quick-wishlist.php,
 * class-quick-compare.php). Both wear the Quick Cart's look (assets/css/quick-cart.css) and run
 * on assets/js/quick-lists.js.
 *
 * The lists are the ones the product cards' toggles already keep in the shopper's browser
 * (localStorage, assets/js/card-kit.js). The panel posts the IDs to ?wc-ajax={ACTION} and shows
 * the returned content. A subclass names its list and prints the content.
 *
 * Add to cart: simple products go in with WooCommerce's own ?wc-ajax=add_to_cart; the panel then
 * closes and the Quick Cart opens. "Add all to cart" adds every product that can go straight in.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class Quick_List {

	const SCRIPT = 'shelfgrid-quick-lists';
	const MAX    = 100;

	/** List type: wishlist | compare (also the Mini block's data-shelfgrid-panel). */
	abstract protected static function type();

	/** wc-ajax action. */
	abstract protected static function action();

	/** Script config: key, event, toggles, counts, openers. */
	abstract protected static function config();

	abstract protected static function title();

	/** Extra classes on the panel root. */
	abstract protected static function root_class();

	/** @param \WC_Product[] $products */
	abstract public static function content( array $products );

	public static function init() {
		add_action( 'wp_enqueue_scripts', [ static::class, 'enqueue' ] );
		add_action( 'wp_footer', [ static::class, 'render_panel' ], 5 );
		add_action( 'wc_ajax_' . static::action(), [ static::class, 'ajax' ] );
	}

	protected static function active() {
		return function_exists( 'WC' ) && ! is_admin();
	}

	public static function enqueue() {
		if ( ! static::active() ) {
			return;
		}
		$v = static fn( $f ) => SHELFGRID_VERSION . '.' . filemtime( SHELFGRID_PATH . $f );
		// The panels wear the Quick Cart's look, also on the cart and checkout pages.
		wp_enqueue_style( 'shelfgrid-quick-cart', SHELFGRID_URL . 'assets/css/quick-cart.css', [ 'shelfgrid-bc-frontend' ], $v( 'assets/css/quick-cart.css' ) );
		wp_enqueue_script( self::SCRIPT, SHELFGRID_URL . 'assets/js/quick-lists.js', [ 'jquery' ], $v( 'assets/js/quick-lists.js' ), [ 'in_footer' => true ] );
		$cfg = array_merge(
			static::config(),
			[
				'root'      => '.shelfgrid-q' . static::type(),
				'ajax'      => \WC_AJAX::get_endpoint( static::action() ),
				'addToCart' => \WC_AJAX::get_endpoint( 'add_to_cart' ),
				'loading'   => __( 'Loading…', 'shelfgrid' ),
				'error'     => __( 'Something went wrong. Please try again.', 'shelfgrid' ),
			]
		);
		wp_add_inline_script( self::SCRIPT, 'window.shelfgridQuickLists=window.shelfgridQuickLists||{};window.shelfgridQuickLists[' . wp_json_encode( static::type() ) . ']=' . wp_json_encode( $cfg ) . ';', 'before' );
	}

	public static function render_panel() {
		if ( ! static::active() ) {
			return;
		}
		$type = static::type();
		?>
		<div class="shelfgrid-qcart shelfgrid-qlist shelfgrid-q<?php echo esc_attr( $type . ' ' . static::root_class() ); ?>" hidden>
			<div class="shelfgrid-qcart__overlay" data-qlist-close></div>
			<aside class="shelfgrid-qcart__panel shelfgrid-d-flex" role="dialog" aria-modal="true" aria-labelledby="shelfgrid-q<?php echo esc_attr( $type ); ?>-title" tabindex="-1">
				<div class="shelfgrid-qcart__head shelfgrid-d-flex">
					<h2 class="shelfgrid-qcart__title" id="shelfgrid-q<?php echo esc_attr( $type ); ?>-title"><?php echo esc_html( static::title() ); ?></h2>
					<button type="button" class="shelfgrid-qcart__close shelfgrid-d-inline-flex" data-qlist-close>
						<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round"/></svg>
						<span><?php esc_html_e( 'Close', 'shelfgrid' ); ?></span>
					</button>
				</div>
				<div class="shelfgrid-qlist__content shelfgrid-d-flex shelfgrid-q<?php echo esc_attr( $type ); ?>__content" data-qlist-content></div>
			</aside>
		</div>
		<?php
	}

	/** Can the product go straight into the cart from the list (no options to pick)? */
	protected static function addable( \WC_Product $product ) {
		return $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock();
	}

	/** @param int[] $ids @return \WC_Product[] visible products, in list order */
	protected static function products( array $ids ) {
		$out = [];
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( $product && 'publish' === $product->get_status() && $product->is_visible() ) {
				$out[ $product->get_id() ] = $product;
			}
		}
		return $out;
	}

	/** Add to cart button (simple) or the product's own link ("Select options"), or Out of stock. */
	protected static function cart_button( \WC_Product $product ) {
		if ( ! $product->is_in_stock() ) {
			return '<span class="shelfgrid-qlist__stock">' . esc_html__( 'Out of stock', 'shelfgrid' ) . '</span>';
		}
		if ( static::addable( $product ) ) {
			return sprintf(
				'<button type="button" class="shelfgrid-qlist__add shelfgrid-d-inline-flex" data-qlist-add="%1$d" aria-label="%2$s">%3$s</button>',
				(int) $product->get_id(),
				/* translators: %s: product name */
				esc_attr( sprintf( __( 'Add %s to cart', 'shelfgrid' ), $product->get_name() ) ),
				esc_html__( 'Add to cart', 'shelfgrid' )
			);
		}
		return sprintf( '<a class="shelfgrid-qlist__add shelfgrid-d-inline-flex" href="%1$s">%2$s</a>', esc_url( $product->add_to_cart_url() ), esc_html( $product->add_to_cart_text() ) );
	}

	protected static function remove_button( \WC_Product $product, $label, $class = '' ) {
		return sprintf(
			'<button type="button" class="shelfgrid-qcart__remove shelfgrid-d-inline-flex %1$s" data-qlist-remove="%2$d" aria-label="%3$s"><svg viewBox="0 0 24 24" width="12" height="12" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19" stroke="currentColor" stroke-width="2.4" fill="none" stroke-linecap="round"/></svg></button>',
			esc_attr( $class ),
			(int) $product->get_id(),
			esc_attr( sprintf( $label, $product->get_name() ) )
		);
	}

	/** Empty panel: icon path, message, Return to shop. */
	protected static function empty_html( $path, $message ) {
		return '<div class="shelfgrid-qcart__empty shelfgrid-d-flex">'
			. '<svg viewBox="0 0 24 24" width="64" height="64" aria-hidden="true"><path d="' . esc_attr( $path ) . '" stroke="currentColor" stroke-width="1.2" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>'
			. '<p>' . esc_html( $message ) . '</p>'
			. '<a class="shelfgrid-qcart__btn shelfgrid-qcart__btn--accent" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Return to shop', 'shelfgrid' ) . '</a>'
			. '</div>';
	}

	/** Live count for blocks; quick-lists.js sets the number from the shopper's list. */
	public static function count_html() {
		return '<span class="shelfgrid-' . static::type() . '-count" data-count="0">0</span>';
	}

	/**
	 * POST ids (comma list), do = list | add_all.
	 * list:    { html, ids } — ids are the products that still exist (the script drops the rest).
	 * add_all: adds every addable product, then { html, ids, added, fragments, cart_hash }.
	 */
	public static function ajax() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- read-only list; add_all works like WooCommerce's own nonce-less add_to_cart.
		$raw = isset( $_POST['ids'] ) ? sanitize_text_field( wp_unslash( $_POST['ids'] ) ) : '';
		$do  = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : 'list';
		// phpcs:enable
		$ids      = array_slice( array_unique( array_filter( array_map( 'absint', explode( ',', $raw ) ) ) ), 0, self::MAX );
		$products = static::products( $ids );
		$data     = [];

		if ( 'add_all' === $do && WC()->cart ) {
			$added = 0;
			foreach ( $products as $id => $product ) {
				if ( static::addable( $product ) && WC()->cart->add_to_cart( $id, 1 ) ) {
					++$added;
				}
			}
			wc_clear_notices();
			WC()->cart->calculate_totals();
			$data['added']     = $added;
			$data['fragments'] = apply_filters( 'woocommerce_add_to_cart_fragments', [] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			$data['cart_hash'] = WC()->cart->get_cart_hash();
		}

		$data['html'] = static::content( $products );
		$data['ids']  = array_map( 'strval', array_keys( $products ) );
		wp_send_json_success( $data );
	}
}
