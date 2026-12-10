<?php
/**
 *   <div class="shelfgrid-gb shelfgrid-account-endpoint">                     (wrapper)
 *     <div class="woocommerce shelfgrid-account-endpoint__content">…WooCommerce's output…</div>
 *   </div>
 *
 * @var array                                       $settings
 * @var \SHELFGRID\Blocks\Account_Endpoint_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\SHELFGRID\Account_Designs' ) || ! function_exists( 'WC' ) ) {
	return;
}
if ( ! is_user_logged_in() ) {
	return;
}

$shelfgrid_html = \SHELFGRID\Account_Designs::native_content( sanitize_key( (string) ( $settings['endpoint'] ?? '' ) ) );
if ( '' === trim( $shelfgrid_html ) ) {
	return;
}
echo '<div class="woocommerce shelfgrid-account-endpoint__content">' . $shelfgrid_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce templates escape their output.
