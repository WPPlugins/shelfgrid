<?php
/**
 *   <div class="shelfgrid-gb shelfgrid-account-logout">
 *     <div class="shelfgrid-acc-logout shelfgrid-d-flex">
 *       <span class="shelfgrid-acc-logout__text">Not {name}?</span>
 *       <a class="shelfgrid-acc-logout__button shelfgrid-d-inline-flex[ --login]"> svg + span.__label
 *
 * @var array                                  $settings
 * @var \SHELFGRID\Blocks\Account_Logout_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'WC' ) ) {
	return;
}

$shelfgrid_editor = ( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) || is_admin();
$shelfgrid_in     = is_user_logged_in() || $shelfgrid_editor;

if ( ! $shelfgrid_in && 'login' !== $settings['logged_out'] ) {
	return;
}

if ( $shelfgrid_in ) {
	$shelfgrid_label = (string) $settings['button_text'];
	if ( 'yes' === $settings['ask_first'] ) {
		// No nonce: WooCommerce shows "Are you sure you want to log out?" on My Account.
		$shelfgrid_url = wc_get_endpoint_url( 'customer-logout', '', wc_get_page_permalink( 'myaccount' ) );
	} else {
		$shelfgrid_url = wc_logout_url( trim( (string) $settings['redirect'] ) );
	}
	$shelfgrid_user   = wp_get_current_user();
	$shelfgrid_before = str_replace( '{name}', $shelfgrid_user->exists() ? $shelfgrid_user->display_name : '', (string) $settings['before_text'] );
} else {
	$shelfgrid_label  = (string) $settings['login_text'];
	$shelfgrid_url    = wc_get_page_permalink( 'myaccount' );
	$shelfgrid_before = '';
}

$shelfgrid_icon = 'yes' === $settings['show_icon'] && $shelfgrid_in ? $block::ICON : '';
$shelfgrid_text = '<span class="shelfgrid-acc-logout__label">' . esc_html( $shelfgrid_label ) . '</span>';

echo '<div class="shelfgrid-acc-logout shelfgrid-d-flex">';
if ( '' !== trim( $shelfgrid_before ) ) {
	echo '<span class="shelfgrid-acc-logout__text">' . esc_html( $shelfgrid_before ) . '</span>';
}
echo '<a class="shelfgrid-acc-logout__button shelfgrid-d-inline-flex' . ( $shelfgrid_in ? '' : ' shelfgrid-acc-logout__button--login' ) . '" href="' . esc_url( $shelfgrid_url ) . '">';
// phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG and escaped label.
echo 'after' === $settings['icon_position'] ? $shelfgrid_text . $shelfgrid_icon : $shelfgrid_icon . $shelfgrid_text;
echo '</a></div>';
