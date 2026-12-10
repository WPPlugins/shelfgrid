<?php
/**
 * One read-only snapshot of the cart that every Cart block renders from, so a design can be
 * previewed in the editor with a realistic sample cart (or an empty one) and rendered on the
 * cart page from WC()->cart. Values ending in _html are escaped / WooCommerce-formatted markup.
 *
 *   empty, count, items[], subtotal_html, coupons[], fees[], taxes[], shipping{}, total_html,
 *   total, free_shipping{ threshold, remaining, progress }, cross_sells[], checkout_url,
 *   shop_url, cart_url, sample (bool)
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Cart_Data {

	/** @var array|null Snapshot for this request (reset after cart changes). */
	private static $current = null;

	/** @var string|null Forced mode: live | sample | empty. */
	private static $mode = null;

	public static function set_mode( $mode ) {
		self::$mode    = $mode;
		self::$current = null;
	}

	public static function reset() {
		self::$current = null;
	}

	/** @return array The snapshot to render. */
	public static function get() {
		if ( null !== self::$current ) {
			return self::$current;
		}
		$mode = self::$mode;
		if ( null === $mode ) {
			$mode = \SHELFGRID_BC\Plugin::is_editor_preview() || ! WC()->cart ? Cart_Designs::preview_mode() : 'live';
		}
		if ( 'live' === $mode && WC()->cart ) {
			self::$current = self::live();
		} elseif ( 'empty' === $mode ) {
			self::$current = self::base( true );
		} else {
			self::$current = self::sample();
		}
		return self::$current;
	}

	private static function base( $empty ) {
		return [
			'empty'         => $empty,
			'sample'        => false,
			'count'         => 0,
			'items'         => [],
			'subtotal_html' => wc_price( 0 ),
			'subtotal'      => 0.0,
			'coupons'       => [],
			'fees'          => [],
			'taxes'         => [],
			'shipping'      => [ 'needed' => false, 'packages' => [], 'total_html' => '' ],
			'total_html'    => wc_price( 0 ),
			'total'         => 0.0,
			'free_shipping' => null,
			'fs_amount'     => 0.0,
			'cross_sells'   => [],
			'checkout_url'  => wc_get_checkout_url(),
			'shop_url'      => wc_get_page_permalink( 'shop' ),
			'cart_url'      => wc_get_cart_url(),
			'coupons_on'    => wc_coupons_enabled(),
		];
	}

	/** Low stock / backorder line for an item, '' when none. */
	private static function stock_note( \WC_Product $product, $qty ) {
		if ( $product->backorders_require_notification() && $product->is_on_backorder( $qty ) ) {
			return __( 'Available on backorder', 'shelfgrid' );
		}
		if ( $product->managing_stock() && ! $product->backorders_allowed() ) {
			$left = (int) $product->get_stock_quantity();
			$low  = max( 3, (int) wc_get_low_stock_amount( $product ) );
			if ( $left > 0 && $left <= $low ) {
				/* translators: %d: units left. */
				return sprintf( _n( 'Only %d left', 'Only %d left', $left, 'shelfgrid' ), $left );
			}
		}
		return '';
	}

	private static function live() {
		$cart = WC()->cart;
		$data = self::base( $cart->is_empty() );

		$data['count'] = (int) $cart->get_cart_contents_count();
		foreach ( $cart->get_cart() as $key => $ci ) {
			$product = apply_filters( 'woocommerce_cart_item_product', $ci['data'], $ci, $key ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			if ( ! $product || ! $product->exists() || $ci['quantity'] <= 0 || ! apply_filters( 'woocommerce_cart_item_visible', true, $ci, $key ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
				continue;
			}
			$max               = $product->is_sold_individually() ? 1 : $product->get_max_purchase_quantity();
			$data['items'][]   = [
				'key'           => $key,
				'product'       => $product,
				'name_html'     => wp_kses_post( apply_filters( 'woocommerce_cart_item_name', $product->get_name(), $ci, $key ) ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
				'permalink'     => apply_filters( 'woocommerce_cart_item_permalink', $product->is_visible() ? $product->get_permalink( $ci ) : '', $ci, $key ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
				'image_id'      => (int) $product->get_image_id(),
				'meta_html'     => wc_get_formatted_cart_item_data( $ci ),
				'qty'           => (int) $ci['quantity'],
				'max'           => $max > 0 ? (int) $max : 0,
				'fixed_qty'     => $product->is_sold_individually(),
				'price_html'    => apply_filters( 'woocommerce_cart_item_price', $cart->get_product_price( $product ), $ci, $key ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
				'regular_html'  => $product->is_on_sale() ? wc_price( wc_get_price_to_display( $product, [ 'price' => $product->get_regular_price() ] ) ) : '',
				'subtotal_html' => apply_filters( 'woocommerce_cart_item_subtotal', $cart->get_product_subtotal( $product, $ci['quantity'] ), $ci, $key ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
				'stock_note'    => self::stock_note( $product, (int) $ci['quantity'] ),
				'remove_url'    => wc_get_cart_remove_url( $key ),
			];
		}

		$data['subtotal_html'] = $cart->get_cart_subtotal();
		$data['subtotal']      = (float) $cart->get_displayed_subtotal();
		foreach ( $cart->get_coupons() as $code => $coupon ) {
			$amount            = $cart->get_coupon_discount_amount( $code, $cart->display_cart_ex_tax );
			$data['coupons'][] = [
				'code'        => $code,
				'label'       => wc_cart_totals_coupon_label( $coupon, false ),
				'amount_html' => $amount > 0 ? '−' . wc_price( $amount ) : ( $coupon->get_free_shipping() ? esc_html__( 'Free shipping', 'shelfgrid' ) : wc_price( 0 ) ),
			];
		}
		foreach ( $cart->get_fees() as $fee ) {
			$data['fees'][] = [
				'name'        => $fee->name,
				'amount_html' => wc_price( $cart->display_prices_including_tax() ? $fee->total + $fee->tax : $fee->total ),
			];
		}
		if ( wc_tax_enabled() && ! $cart->display_prices_including_tax() ) {
			if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) {
				foreach ( $cart->get_tax_totals() as $tax ) {
					$data['taxes'][] = [ 'name' => $tax->label, 'amount_html' => wp_kses_post( $tax->formatted_amount ) ];
				}
			} else {
				$data['taxes'][] = [ 'name' => WC()->countries->tax_or_vat(), 'amount_html' => wc_price( $cart->get_taxes_total() ) ];
			}
		}

		if ( $cart->needs_shipping() && $cart->show_shipping() ) {
			$data['shipping'] = self::live_shipping();
		}

		ob_start();
		wc_cart_totals_order_total_html();
		$data['total_html'] = ob_get_clean();
		$data['total']      = (float) $cart->get_total( 'edit' );

		$data['fs_amount']     = $data['subtotal'] - (float) $cart->get_discount_total() - ( $cart->display_prices_including_tax() ? (float) $cart->get_discount_tax() : 0 );
		$data['free_shipping'] = self::free_shipping( $data['fs_amount'] );
		$data['cross_sells']   = array_values( array_map( 'intval', $cart->get_cross_sells() ) );
		return $data;
	}

	private static function live_shipping() {
		$out     = [ 'needed' => true, 'packages' => [], 'total_html' => '' ];
		$chosen  = (array) WC()->session->get( 'chosen_shipping_methods', [] );
		$cart    = WC()->cart;
		$country = WC()->customer->get_shipping_country();
		$where   = trim( ( WC()->countries->countries[ $country ] ?? $country ) . ( WC()->customer->get_shipping_postcode() ? ' ' . WC()->customer->get_shipping_postcode() : '' ) );
		$total   = 0.0;
		$known   = true;
		foreach ( WC()->shipping()->get_packages() as $i => $package ) {
			$methods = [];
			foreach ( $package['rates'] as $rate ) {
				$cost      = (float) $rate->get_cost() + ( $cart->display_prices_including_tax() ? array_sum( $rate->get_taxes() ) : 0 );
				$checked   = ( $chosen[ $i ] ?? '' ) === $rate->get_id() || ( ! isset( $chosen[ $i ] ) && ! $methods );
				$methods[] = [
					'id'        => $rate->get_id(),
					'label'     => $rate->get_label(),
					'cost'      => $cost,
					'cost_html' => $cost > 0 ? wc_price( $cost ) : esc_html__( 'Free', 'shelfgrid' ),
					'checked'   => $checked,
				];
				if ( $checked ) {
					$total += $cost;
				}
			}
			if ( ! $methods ) {
				$known = false;
			}
			$out['packages'][] = [ 'index' => $i, 'methods' => $methods, 'destination' => $where ];
		}
		$out['total_html']  = $known ? ( $total > 0 ? wc_price( $total ) : esc_html__( 'Free', 'shelfgrid' ) ) : '';
		$out['calculator']  = 'yes' === get_option( 'woocommerce_enable_shipping_calc' );
		$out['country']     = $country;
		$out['postcode']    = WC()->customer->get_shipping_postcode();
		$out['calculated']  = WC()->customer->has_calculated_shipping();
		return $out;
	}

	/**
	 * Free shipping threshold from the Free shipping method of the zone that matches the cart
	 * (it must require a minimum amount), else the filter shelfgrid/cart/free_shipping_threshold.
	 *
	 * @param float $amount Amount that counts toward the minimum.
	 * @return array|null { threshold, remaining, progress (0-100), threshold_html, remaining_html }
	 */
	private static function free_shipping( $amount ) {
		$threshold = null;
		$packages  = WC()->shipping() ? WC()->shipping()->get_packages() : [];
		if ( $packages ) {
			$zone = \WC_Shipping_Zones::get_zone_matching_package( $packages[0] );
			foreach ( $zone->get_shipping_methods( true ) as $method ) {
				if ( 'free_shipping' === $method->id && in_array( $method->get_option( 'requires' ), [ 'min_amount', 'either' ], true ) && (float) $method->get_option( 'min_amount' ) > 0 ) {
					$threshold = (float) $method->get_option( 'min_amount' );
					break;
				}
			}
		}
		$threshold = apply_filters( 'shelfgrid/cart/free_shipping_threshold', $threshold );
		return self::threshold_data( $threshold, $amount );
	}

	public static function threshold_data( $threshold, $amount ) {
		if ( ! $threshold || $threshold <= 0 ) {
			return null;
		}
		$remaining = max( 0, (float) $threshold - (float) $amount );
		return [
			'threshold'      => (float) $threshold,
			'remaining'      => $remaining,
			'progress'       => min( 100, round( (float) $amount / (float) $threshold * 100, 1 ) ),
			'threshold_html' => wc_price( $threshold ),
			'remaining_html' => wc_price( $remaining ),
		];
	}

	/** Sample cart for the editor: three real products with photos, a coupon, two shipping methods. */
	private static function sample() {
		$data           = self::base( false );
		$data['sample'] = true;
		$ids            = get_posts(
			[
				'post_type'   => 'product',
				'post_status' => 'publish',
				'numberposts' => 7,
				'fields'      => 'ids',
				'meta_query'  => [ [ 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ] ], // phpcs:ignore WordPress.DB.SlowDBQuery
				'tax_query'   => [ [ 'taxonomy' => 'product_type', 'field' => 'slug', 'terms' => [ 'simple' ] ] ], // phpcs:ignore WordPress.DB.SlowDBQuery
			]
		);
		$subtotal = 0.0;
		foreach ( array_slice( $ids, 0, 3 ) as $n => $id ) {
			$product = wc_get_product( $id );
			$qty     = 1 === $n ? 2 : 1;
			$price   = (float) wc_get_price_to_display( $product );
			$subtotal += $price * $qty;
			$data['items'][] = [
				'key'           => 'sample-' . $id,
				'product'       => $product,
				'name_html'     => esc_html( $product->get_name() ),
				'permalink'     => $product->get_permalink(),
				'image_id'      => (int) $product->get_image_id(),
				'meta_html'     => 0 === $n ? '<dl class="variation"><dt class="variation-Size">Size:</dt><dd class="variation-Size"><p>M</p></dd></dl>' : '',
				'qty'           => $qty,
				'max'           => 0,
				'fixed_qty'     => false,
				'price_html'    => wc_price( $price ),
				'regular_html'  => $product->is_on_sale() ? wc_price( wc_get_price_to_display( $product, [ 'price' => $product->get_regular_price() ] ) ) : '',
				'subtotal_html' => wc_price( $price * $qty ),
				'stock_note'    => 2 === $n ? sprintf( /* translators: %d: number of items left in stock */ _n( 'Only %d left', 'Only %d left', 2, 'shelfgrid' ), 2 ) : '',
				'remove_url'    => '#',
			];
			$data['count'] += $qty;
		}
		$discount              = round( $subtotal * 0.1, 2 );
		$data['subtotal']      = $subtotal;
		$data['subtotal_html'] = wc_price( $subtotal );
		$data['coupons'][]     = [ 'code' => 'welcome10', 'label' => __( 'Coupon: welcome10', 'shelfgrid' ), 'amount_html' => '−' . wc_price( $discount ) ];
		$data['shipping']      = [
			'needed'     => true,
			'calculator' => true,
			'calculated' => true,
			'country'    => WC()->countries->get_base_country(),
			'postcode'   => '',
			'total_html' => wc_price( 5 ),
			'packages'   => [
				[
					'index'       => 0,
					'destination' => WC()->countries->countries[ WC()->countries->get_base_country() ] ?? '',
					'methods'     => [
						[ 'id' => 'flat_rate:1', 'label' => __( 'Standard (3–5 days)', 'shelfgrid' ), 'cost' => 5, 'cost_html' => wc_price( 5 ), 'checked' => true ],
						[ 'id' => 'flat_rate:2', 'label' => __( 'Express (1–2 days)', 'shelfgrid' ), 'cost' => 12, 'cost_html' => wc_price( 12 ), 'checked' => false ],
					],
				],
			],
		];
		$data['total']         = $subtotal - $discount + 5;
		$data['total_html']    = '<strong>' . wc_price( $data['total'] ) . '</strong>';
		$data['fs_amount']     = $subtotal - $discount;
		$data['free_shipping'] = self::threshold_data( max( 100, ceil( ( $subtotal + 25 ) / 10 ) * 10 ), $data['fs_amount'] );
		$data['cross_sells']   = array_values( array_slice( $ids, 3, 4 ) );
		return $data;
	}
}
