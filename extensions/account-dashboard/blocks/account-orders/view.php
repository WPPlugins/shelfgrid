<?php
/**
 *   <div class="shelfgrid-gb shelfgrid-account-orders">
 *     <div class="shelfgrid-account-orders__card">
 *       .shelfgrid-orders rows (includes/trait-account-order-controls.php)
 *     </div>
 *     <nav class="shelfgrid-account-orders__pages"> a.__page--prev | span.__count | a.__page--next
 *   No orders: <div class="shelfgrid-account-orders__card shelfgrid-account-orders__empty shelfgrid-d-flex"> p + a.__shop
 *
 * @var array                                  $settings
 * @var \SHELFGRID\Blocks\Account_Orders_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_user_logged_in() || ! function_exists( 'wc_get_orders' ) || ! class_exists( '\SHELFGRID\Account_Designs' ) ) {
	return;
}

$shelfgrid_page   = max( 1, absint( \SHELFGRID\Account_Designs::endpoint_value( 'orders' ) ) );
$shelfgrid_result = wc_get_orders(
	apply_filters(
		'woocommerce_my_account_my_orders_query', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
		[
			'customer' => get_current_user_id(),
			'page'     => $shelfgrid_page,
			'paginate' => true,
			'limit'    => max( 1, min( 50, (int) $settings['per_page'] ) ),
		]
	)
);

if ( ! $shelfgrid_result->total ) {
	echo '<div class="shelfgrid-account-orders__card shelfgrid-account-orders__empty shelfgrid-d-flex"><p class="shelfgrid-account-orders__empty-text">' . esc_html( $settings['empty_text'] ) . '</p>';
	if ( '' !== $settings['shop_text'] ) {
		echo '<a class="shelfgrid-account-orders__shop" href="' . esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ) . '">' . esc_html( $settings['shop_text'] ) . '</a>'; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
	}
	echo '</div>';
	return;
}

echo '<div class="shelfgrid-account-orders__card">';
echo $block::order_rows_html( $shelfgrid_result->orders, true, 'yes' === $settings['show_head'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in order_rows_html().
echo '</div>';

$shelfgrid_pages = (int) $shelfgrid_result->max_num_pages;
if ( $shelfgrid_pages > 1 ) {
	echo '<nav class="shelfgrid-account-orders__pages" aria-label="' . esc_attr__( 'Order pages', 'shelfgrid' ) . '">';
	if ( $shelfgrid_page > 1 && '' !== $settings['prev_text'] ) {
		echo '<a class="shelfgrid-account-orders__page shelfgrid-account-orders__page--prev" href="' . esc_url( wc_get_endpoint_url( 'orders', $shelfgrid_page - 1, wc_get_page_permalink( 'myaccount' ) ) ) . '">' . esc_html( $settings['prev_text'] ) . '</a>';
	}
	if ( 'yes' === $settings['show_count'] ) {
		/* translators: 1: current page, 2: number of pages */
		echo '<span class="shelfgrid-account-orders__count">' . esc_html( sprintf( __( 'Page %1$s of %2$s', 'shelfgrid' ), number_format_i18n( $shelfgrid_page ), number_format_i18n( $shelfgrid_pages ) ) ) . '</span>';
	}
	if ( $shelfgrid_page < $shelfgrid_pages && '' !== $settings['next_text'] ) {
		echo '<a class="shelfgrid-account-orders__page shelfgrid-account-orders__page--next" href="' . esc_url( wc_get_endpoint_url( 'orders', $shelfgrid_page + 1, wc_get_page_permalink( 'myaccount' ) ) ) . '">' . esc_html( $settings['next_text'] ) . '</a>';
	}
	echo '</nav>';
}
