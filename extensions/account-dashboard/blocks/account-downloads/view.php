<?php
/**
 *   <div class="shelfgrid-gb shelfgrid-account-downloads">
 *     <div class="shelfgrid-account-dl__card">
 *       <div class="shelfgrid-account-dl__row shelfgrid-d-grid shelfgrid-account-dl__row--head">  (optional) column titles
 *       <div class="shelfgrid-account-dl__row shelfgrid-d-grid">
 *         div.__product (a|span.__name + span.__file) | span.__remaining | span.__expires | div.__action > a.__button
 *   No downloads: <div class="shelfgrid-account-dl__card shelfgrid-account-dl__empty shelfgrid-d-flex"> p + a.__shop
 *
 * @var array                                     $settings
 * @var \SHELFGRID\Blocks\Account_Downloads_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_user_logged_in() || ! function_exists( 'wc_get_customer_available_downloads' ) ) {
	return;
}

$shelfgrid_downloads = wc_get_customer_available_downloads( get_current_user_id() );

if ( ! $shelfgrid_downloads ) {
	echo '<div class="shelfgrid-account-dl__card shelfgrid-account-dl__empty shelfgrid-d-flex"><p class="shelfgrid-account-dl__empty-text">' . esc_html( $settings['empty_text'] ) . '</p>';
	if ( '' !== $settings['shop_text'] ) {
		echo '<a class="shelfgrid-account-dl__shop shelfgrid-d-inline-block" href="' . esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ) . '">' . esc_html( $settings['shop_text'] ) . '</a>'; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
	}
	echo '</div>';
	return;
}

$shelfgrid_remaining = 'yes' === $settings['show_remaining'];
$shelfgrid_expires   = 'yes' === $settings['show_expires'];
$shelfgrid_lbl_left  = __( 'Downloads left', 'shelfgrid' );
$shelfgrid_lbl_exp   = __( 'Expires', 'shelfgrid' );

echo '<div class="shelfgrid-account-dl__card">';
if ( 'yes' === $settings['show_head'] ) {
	echo '<div class="shelfgrid-account-dl__row shelfgrid-d-grid shelfgrid-account-dl__row--head" aria-hidden="true"><span class="shelfgrid-account-dl__product shelfgrid-d-flex">' . esc_html__( 'Product', 'shelfgrid' ) . '</span>'
		. ( $shelfgrid_remaining ? '<span class="shelfgrid-account-dl__remaining">' . esc_html( $shelfgrid_lbl_left ) . '</span>' : '' )
		. ( $shelfgrid_expires ? '<span class="shelfgrid-account-dl__expires">' . esc_html( $shelfgrid_lbl_exp ) . '</span>' : '' )
		. '<span class="shelfgrid-account-dl__action shelfgrid-d-flex"></span></div>';
}

foreach ( $shelfgrid_downloads as $shelfgrid_dl ) {
	$shelfgrid_name = (string) $shelfgrid_dl['product_name'];
	$shelfgrid_file = (string) ( $shelfgrid_dl['download_name'] ?? '' );
	$shelfgrid_url  = (string) ( $shelfgrid_dl['product_url'] ?? '' );

	echo '<div class="shelfgrid-account-dl__row shelfgrid-d-grid"><div class="shelfgrid-account-dl__product shelfgrid-d-flex">';
	echo $shelfgrid_url
		? '<a class="shelfgrid-account-dl__name" href="' . esc_url( $shelfgrid_url ) . '">' . esc_html( $shelfgrid_name ) . '</a>'
		: '<span class="shelfgrid-account-dl__name">' . esc_html( $shelfgrid_name ) . '</span>';
	if ( 'yes' === $settings['show_file'] && '' !== $shelfgrid_file && $shelfgrid_file !== $shelfgrid_name ) {
		echo '<span class="shelfgrid-account-dl__file">' . esc_html( $shelfgrid_file ) . '</span>';
	}
	echo '</div>';

	if ( $shelfgrid_remaining ) {
		$shelfgrid_left = $shelfgrid_dl['downloads_remaining'];
		echo '<span class="shelfgrid-account-dl__remaining"><span class="shelfgrid-account-dl__label">' . esc_html( $shelfgrid_lbl_left ) . ': </span>'
			. esc_html( is_numeric( $shelfgrid_left ) ? number_format_i18n( (int) $shelfgrid_left ) : $settings['unlimited_text'] ) . '</span>';
	}
	if ( $shelfgrid_expires ) {
		$shelfgrid_exp = $shelfgrid_dl['access_expires'];
		$shelfgrid_val = $settings['never_text'];
		$shelfgrid_dt  = '';
		if ( $shelfgrid_exp ) {
			$shelfgrid_exp = $shelfgrid_exp instanceof WC_DateTime ? $shelfgrid_exp : new WC_DateTime( is_numeric( $shelfgrid_exp ) ? '@' . $shelfgrid_exp : $shelfgrid_exp );
			$shelfgrid_val = wc_format_datetime( $shelfgrid_exp );
			$shelfgrid_dt  = $shelfgrid_exp->date( 'c' );
		}
		echo '<span class="shelfgrid-account-dl__expires"><span class="shelfgrid-account-dl__label">' . esc_html( $shelfgrid_lbl_exp ) . ': </span>'
			. ( $shelfgrid_dt ? '<time datetime="' . esc_attr( $shelfgrid_dt ) . '">' . esc_html( $shelfgrid_val ) . '</time>' : esc_html( $shelfgrid_val ) ) . '</span>';
	}

	$shelfgrid_icon = 'yes' === $settings['show_icon'] ? '<svg viewBox="0 0 16 16" width="16" height="16" fill="currentColor" aria-hidden="true">' . $block::ICON . '</svg>' : '';
	printf(
		'<div class="shelfgrid-account-dl__action shelfgrid-d-flex"><a class="shelfgrid-account-dl__button shelfgrid-d-inline-flex" href="%1$s" aria-label="%2$s">%3$s<span>%4$s</span></a></div></div>',
		esc_url( $shelfgrid_dl['download_url'] ),
		/* translators: %s: file or product name */
		esc_attr( sprintf( __( 'Download %s', 'shelfgrid' ), '' !== $shelfgrid_file ? $shelfgrid_file : $shelfgrid_name ) ),
		$shelfgrid_icon, // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG from the block class.
		esc_html( $settings['button_text'] )
	);
}
echo '</div>';
