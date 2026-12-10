<?php
/**
 * Cards (Addresses page):
 *   <div class="shelfgrid-gb shelfgrid-account-addresses">
 *     <p class="shelfgrid-account-addr__intro">
 *     <div class="shelfgrid-account-addr__cards shelfgrid-d-grid">                                   (grid)
 *       <div class="shelfgrid-account-addr__card shelfgrid-d-flex shelfgrid-account-addr__card--billing">
 *         <div class="shelfgrid-account-addr__head shelfgrid-d-flex"> icon + h3.__title
 *         <address class="shelfgrid-account-addr__address"> | <p class="shelfgrid-account-addr__none">
 *         <a class="shelfgrid-account-addr__edit shelfgrid-d-inline-block">
 *
 * Form (Addresses → Edit, edit-address/billing|shipping):
 *   <a class="shelfgrid-account-addr__back shelfgrid-d-inline-block"> + <div class="woocommerce shelfgrid-account-addr__form">…WooCommerce's form…</div>
 *
 * @var array                                     $settings
 * @var \SHELFGRID\Blocks\Account_Addresses_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_user_logged_in() || ! function_exists( 'wc_get_account_formatted_address' ) || ! class_exists( '\SHELFGRID\Account_Designs' ) ) {
	return;
}

$shelfgrid_page = esc_url( wc_get_account_endpoint_url( 'edit-address' ) );

/* Edit form ------------------------------------------------------------------ */
$shelfgrid_value = \SHELFGRID\Account_Designs::endpoint_value( 'edit-address' );
if ( '' !== $shelfgrid_value ) {
	if ( '' !== $settings['back_text'] ) {
		echo '<a class="shelfgrid-account-addr__back shelfgrid-d-inline-block" href="' . $shelfgrid_page . '">' . esc_html( $settings['back_text'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	}
	ob_start();
	woocommerce_account_edit_address( $shelfgrid_value );
	echo '<div class="woocommerce shelfgrid-account-addr__form">' . ob_get_clean() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce template output.
	return;
}

/* Cards ---------------------------------------------------------------------- */
$shelfgrid_types = [ 'billing' => $settings['billing_title'] ];
if ( wc_shipping_enabled() && ! wc_ship_to_billing_address_only() ) {
	$shelfgrid_types['shipping'] = $settings['shipping_title'];
}

if ( '' !== trim( (string) $settings['intro'] ) ) {
	echo '<p class="shelfgrid-account-addr__intro">' . esc_html( $settings['intro'] ) . '</p>';
}

$shelfgrid_customer = new WC_Customer( get_current_user_id() );
echo '<div class="shelfgrid-account-addr__cards shelfgrid-d-grid">';
foreach ( $shelfgrid_types as $shelfgrid_type => $shelfgrid_title ) {
	$shelfgrid_address = wc_get_account_formatted_address( $shelfgrid_type );
	echo '<div class="shelfgrid-account-addr__card shelfgrid-d-flex shelfgrid-account-addr__card--' . esc_attr( $shelfgrid_type ) . '"><div class="shelfgrid-account-addr__head shelfgrid-d-flex">';
	if ( 'yes' === $settings['show_icons'] ) {
		echo '<span class="shelfgrid-account-addr__icon shelfgrid-d-inline-flex" aria-hidden="true"><svg viewBox="0 0 16 16" width="16" height="16" fill="currentColor">' . $block::ICONS[ $shelfgrid_type ] . '</svg></span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG paths from the block class.
	}
	echo '<h3 class="shelfgrid-account-addr__title">' . esc_html( $shelfgrid_title ) . '</h3></div>';

	if ( $shelfgrid_address ) {
		echo '<address class="shelfgrid-account-addr__address">' . wp_kses_post( $shelfgrid_address );
		if ( 'billing' === $shelfgrid_type && 'yes' === $settings['show_contact'] ) {
			$shelfgrid_phone = $shelfgrid_customer->get_billing_phone();
			$shelfgrid_email = $shelfgrid_customer->get_billing_email();
			if ( $shelfgrid_phone ) {
				echo '<span class="shelfgrid-account-addr__contact">' . esc_html( $shelfgrid_phone ) . '</span>';
			}
			if ( $shelfgrid_email ) {
				echo '<span class="shelfgrid-account-addr__contact">' . esc_html( $shelfgrid_email ) . '</span>';
			}
		}
		echo '</address>';
	} else {
		echo '<p class="shelfgrid-account-addr__none">' . esc_html( $settings['empty_text'] ) . '</p>';
	}

	$shelfgrid_label = $shelfgrid_address ? $settings['edit_text'] : $settings['add_text'];
	if ( '' !== $shelfgrid_label ) {
		printf(
			'<a class="shelfgrid-account-addr__edit shelfgrid-d-inline-block" href="%1$s" aria-label="%2$s">%3$s</a>',
			esc_url( wc_get_endpoint_url( 'edit-address', $shelfgrid_type, wc_get_page_permalink( 'myaccount' ) ) ),
			esc_attr( $shelfgrid_label . ': ' . $shelfgrid_title ),
			esc_html( $shelfgrid_label )
		);
	}
	echo '</div>';
}
echo '</div>';
