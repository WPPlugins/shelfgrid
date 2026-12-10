<?php
/**
 *   <div class="shelfgrid-gb shelfgrid-account-dashboard">                (wrapper, flex column)
 *     <div class="shelfgrid-account-dash__card shelfgrid-account-dash__profile shelfgrid-d-flex">  avatar | name, email | edit link
 *     <div class="shelfgrid-account-dash__stats shelfgrid-d-grid">  .shelfgrid-account-dash__card.shelfgrid-account-dash__stat × n
 *     <div class="shelfgrid-account-dash__card shelfgrid-account-dash__orders">
 *       head (title, all link) + .shelfgrid-orders rows (includes/trait-account-order-controls.php)
 *
 * @var array                                     $settings
 * @var \SHELFGRID\Blocks\Account_Dashboard_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_user_logged_in() || ! function_exists( 'wc_get_orders' ) ) {
	return;
}

$shelfgrid_user = wp_get_current_user();
$shelfgrid_cust = new WC_Customer( $shelfgrid_user->ID );

/* Profile -------------------------------------------------------------------- */
if ( 'yes' === $settings['show_profile'] ) {
	$shelfgrid_name     = $shelfgrid_user->first_name ? $shelfgrid_user->first_name : $shelfgrid_user->display_name;
	$shelfgrid_greeting = str_replace( '{name}', $shelfgrid_name, (string) $settings['greeting'] );
	echo '<div class="shelfgrid-account-dash__card shelfgrid-account-dash__profile shelfgrid-d-flex">';
	if ( 'yes' === $settings['show_avatar'] ) {
		echo get_avatar( $shelfgrid_user->ID, 160, '', '', [ 'class' => 'shelfgrid-account-dash__avatar' ] );
	}
	echo '<div class="shelfgrid-account-dash__who">';
	if ( '' !== $shelfgrid_greeting ) {
		echo '<h3 class="shelfgrid-account-dash__greeting">' . esc_html( $shelfgrid_greeting ) . '</h3>';
	}
	if ( 'yes' === $settings['show_email'] ) {
		echo '<div class="shelfgrid-account-dash__email">' . esc_html( $shelfgrid_user->user_email ) . '</div>';
	}
	echo '</div>';
	if ( 'yes' === $settings['show_edit'] && '' !== $settings['edit_text'] ) {
		echo '<a class="shelfgrid-account-dash__edit" href="' . esc_url( wc_get_account_endpoint_url( 'edit-account' ) ) . '">' . esc_html( $settings['edit_text'] ) . '</a>';
	}
	echo '</div>';
}

/* Figures -------------------------------------------------------------------- */
if ( 'yes' === $settings['show_stats'] ) {
	$shelfgrid_stats = [];
	if ( 'yes' === $settings['stat_orders'] ) {
		$shelfgrid_stats[] = [ number_format_i18n( $shelfgrid_cust->get_order_count() ), __( 'Orders', 'shelfgrid' ) ];
	}
	if ( 'yes' === $settings['stat_spent'] ) {
		$shelfgrid_stats[] = [ wc_price( $shelfgrid_cust->get_total_spent() ), __( 'Total spent', 'shelfgrid' ) ];
	}
	if ( 'yes' === $settings['stat_since'] ) {
		$shelfgrid_stats[] = [ esc_html( date_i18n( 'M Y', strtotime( $shelfgrid_user->user_registered ) ) ), __( 'Member since', 'shelfgrid' ) ];
	}
	if ( $shelfgrid_stats ) {
		echo '<div class="shelfgrid-account-dash__stats shelfgrid-d-grid">';
		foreach ( $shelfgrid_stats as $shelfgrid_stat ) {
			// Values are escaped above (wc_price returns safe markup).
			echo '<div class="shelfgrid-account-dash__card shelfgrid-account-dash__stat shelfgrid-d-flex"><div class="shelfgrid-account-dash__stat-value">' . wp_kses_post( $shelfgrid_stat[0] ) . '</div><div class="shelfgrid-account-dash__stat-label">' . esc_html( $shelfgrid_stat[1] ) . '</div></div>';
		}
		echo '</div>';
	}
}

/* Recent orders -------------------------------------------------------------- */
if ( 'yes' === $settings['show_orders'] ) {
	$shelfgrid_orders = wc_get_orders( [
		'customer' => $shelfgrid_user->ID,
		'limit'    => max( 1, min( 20, (int) $settings['orders_count'] ) ),
		'type'     => 'shop_order',
		'orderby'  => 'date',
		'order'    => 'DESC',
	] );
	echo '<div class="shelfgrid-account-dash__card shelfgrid-account-dash__orders"><div class="shelfgrid-account-dash__orders-head shelfgrid-d-flex">';
	if ( '' !== $settings['orders_title'] ) {
		echo '<h3 class="shelfgrid-account-dash__orders-title">' . esc_html( $settings['orders_title'] ) . '</h3>';
	}
	if ( $shelfgrid_orders && '' !== $settings['view_all_text'] ) {
		echo '<a class="shelfgrid-account-dash__all" href="' . esc_url( wc_get_account_endpoint_url( 'orders' ) ) . '">' . esc_html( $settings['view_all_text'] ) . '</a>';
	}
	echo '</div>';
	if ( ! $shelfgrid_orders ) {
		echo '<p class="shelfgrid-account-dash__empty">' . esc_html( $settings['empty_text'] );
		if ( '' !== $settings['shop_text'] ) {
			echo ' <a class="shelfgrid-account-dash__shop" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html( $settings['shop_text'] ) . '</a>';
		}
		echo '</p>';
	} else {
		echo $block::order_rows_html( $shelfgrid_orders, false ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in order_rows_html().
	}
	echo '</div>';
}
