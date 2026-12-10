<?php
/**
 *   <div class="shelfgrid-gb shelfgrid-account-details">
 *     <p class="shelfgrid-account-details__intro">
 *     <div class="woocommerce shelfgrid-account-details__form">
 *       <form class="woocommerce-EditAccountForm edit-account">           (the card: flex, wraps)
 *         p.form-row-first | p.form-row-last | p.form-row-wide …
 *         <fieldset> legend + p.form-row × 3 </fieldset>                  (password change box)
 *         <p> button[name=save_account_details] </p>
 *
 * @var array                                   $settings
 * @var \SHELFGRID\Blocks\Account_Details_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_user_logged_in() || ! function_exists( 'woocommerce_account_edit_account' ) ) {
	return;
}

if ( '' !== trim( (string) $settings['intro'] ) ) {
	echo '<p class="shelfgrid-account-details__intro">' . esc_html( $settings['intro'] ) . '</p>';
}

ob_start();
woocommerce_account_edit_account();
echo '<div class="woocommerce shelfgrid-account-details__form">' . ob_get_clean() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce template output.
