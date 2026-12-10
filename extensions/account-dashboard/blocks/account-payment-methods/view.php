<?php
/**
 *   <div class="shelfgrid-gb shelfgrid-account-payment-methods">
 *     <div class="shelfgrid-acc-pm__card">
 *       <div class="shelfgrid-acc-pm__row shelfgrid-d-grid[ --default]">
 *         span.__icon | div.__method (span.__name + span.__badge + plugin columns) | span.__expires | div.__actions > a.__action--{key}
 *       (none) <p class="shelfgrid-acc-pm__empty">
 *     <p class="shelfgrid-acc-pm__footer"><a class="shelfgrid-acc-pm__add">
 *
 * Rows, columns and action links follow WooCommerce's myaccount/payment-methods.php.
 *
 * @var array                                           $settings
 * @var \SHELFGRID\Blocks\Account_Payment_Methods_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'wc_get_customer_saved_methods_list' ) ) {
	return;
}

$shelfgrid_editor = ( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) || is_admin();
if ( ! is_user_logged_in() && ! $shelfgrid_editor ) {
	return;
}

$shelfgrid_methods = wc_get_customer_saved_methods_list( get_current_user_id() );
$shelfgrid_has     = (bool) $shelfgrid_methods;
if ( ! $shelfgrid_has && $shelfgrid_editor ) {
	$shelfgrid_methods = $block::sample_methods();
}
$shelfgrid_columns = wc_get_account_payment_methods_columns();
$shelfgrid_extra   = array_diff( array_keys( $shelfgrid_columns ), [ 'method', 'expires', 'actions' ] );

do_action( 'woocommerce_before_account_payment_methods', $shelfgrid_has ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.

echo '<div class="shelfgrid-acc-pm__card">';
if ( ! $shelfgrid_methods ) {
	echo '<p class="shelfgrid-acc-pm__empty">' . esc_html( $settings['empty_text'] ) . '</p>';
}
foreach ( $shelfgrid_methods as $shelfgrid_type => $shelfgrid_list ) {
	foreach ( $shelfgrid_list as $shelfgrid_m ) {
		$shelfgrid_default = ! empty( $shelfgrid_m['is_default'] );
		echo '<div class="shelfgrid-acc-pm__row shelfgrid-d-grid' . ( $shelfgrid_default ? ' shelfgrid-acc-pm__row--default' : '' ) . '">';
		if ( 'yes' === $settings['show_icon'] ) {
			echo '<span class="shelfgrid-acc-pm__icon shelfgrid-d-inline-flex">' . $block::ICON . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG.
		}

		echo '<div class="shelfgrid-acc-pm__method shelfgrid-d-flex"><span class="shelfgrid-acc-pm__name">';
		if ( has_action( 'woocommerce_account_payment_methods_column_method' ) ) {
			do_action( 'woocommerce_account_payment_methods_column_method', $shelfgrid_m ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
		} elseif ( ! empty( $shelfgrid_m['method']['last4'] ) ) {
			/* translators: 1: credit card type 2: last 4 digits */
			echo esc_html( sprintf( __( '%1$s ending in %2$s', 'shelfgrid' ), wc_get_credit_card_type_label( $shelfgrid_m['method']['brand'] ), $shelfgrid_m['method']['last4'] ) );
		} else {
			echo esc_html( wc_get_credit_card_type_label( $shelfgrid_m['method']['brand'] ?? '' ) );
		}
		echo '</span>';
		if ( $shelfgrid_default && '' !== $settings['default_text'] ) {
			echo '<span class="shelfgrid-acc-pm__badge shelfgrid-d-inline-block">' . esc_html( $settings['default_text'] ) . '</span>';
		}
		// Columns a gateway or plugin adds (woocommerce_account_payment_methods_columns).
		foreach ( $shelfgrid_extra as $shelfgrid_col ) {
			if ( has_action( 'woocommerce_account_payment_methods_column_' . $shelfgrid_col ) ) {
				echo '<span class="shelfgrid-acc-pm__extra shelfgrid-acc-pm__extra--' . esc_attr( $shelfgrid_col ) . '">';
				do_action( 'woocommerce_account_payment_methods_column_' . $shelfgrid_col, $shelfgrid_m ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
				echo '</span>';
			}
		}
		echo '</div>';

		if ( 'yes' === $settings['show_expires'] && isset( $shelfgrid_columns['expires'] ) ) {
			echo '<span class="shelfgrid-acc-pm__expires">';
			if ( has_action( 'woocommerce_account_payment_methods_column_expires' ) ) {
				do_action( 'woocommerce_account_payment_methods_column_expires', $shelfgrid_m ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			} elseif ( ! empty( $shelfgrid_m['expires'] ) ) {
				echo esc_html( trim( $settings['expires_text'] . ' ' . $shelfgrid_m['expires'] ) );
			}
			echo '</span>';
		}

		echo '<div class="shelfgrid-acc-pm__actions shelfgrid-d-flex">';
		if ( has_action( 'woocommerce_account_payment_methods_column_actions' ) ) {
			do_action( 'woocommerce_account_payment_methods_column_actions', $shelfgrid_m ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
		} else {
			foreach ( (array) ( $shelfgrid_m['actions'] ?? [] ) as $shelfgrid_key => $shelfgrid_action ) {
				echo '<a class="shelfgrid-acc-pm__action shelfgrid-d-inline-block shelfgrid-acc-pm__action--' . esc_attr( sanitize_html_class( $shelfgrid_key ) ) . ' ' . esc_attr( sanitize_html_class( $shelfgrid_key ) ) . '" href="' . esc_url( $shelfgrid_action['url'] ) . '">' . esc_html( $shelfgrid_action['name'] ) . '</a>';
			}
		}
		echo '</div></div>';
	}
}
echo '</div>';

do_action( 'woocommerce_after_account_payment_methods', $shelfgrid_has ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.

if ( '' !== $settings['add_text'] && ( $block::can_add() || $shelfgrid_editor ) ) {
	echo '<p class="shelfgrid-acc-pm__footer"><a class="shelfgrid-acc-pm__add" href="' . esc_url( wc_get_account_endpoint_url( 'add-payment-method' ) ) . '">' . esc_html( $settings['add_text'] ) . '</a></p>';
}
