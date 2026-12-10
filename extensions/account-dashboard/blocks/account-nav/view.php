<?php
/**
 *   <div class="shelfgrid-gb shelfgrid-account-nav">                                  (wrapper)
 *     <nav class="shelfgrid-account-nav__nav" aria-label="Account pages">
 *       <ul class="shelfgrid-account-nav__list">
 *         <li class="shelfgrid-account-nav__item shelfgrid-account-nav__item--orders is-active">
 *           <a class="shelfgrid-account-nav__link shelfgrid-d-flex" href="…" aria-current="page">
 *             <span class="shelfgrid-account-nav__icon shelfgrid-d-inline-flex"><svg/></span><span class="shelfgrid-account-nav__label">Orders</span>
 *
 * Items come from the Menu Items repeater; pages WooCommerce hides are left out. Custom links get
 * shelfgrid-account-nav__item--custom.
 *
 * @var array                                  $settings
 * @var \SHELFGRID\Blocks\Account_Nav_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'wc_get_account_menu_items' ) || ! class_exists( '\SHELFGRID\Account_Designs' ) ) {
	return;
}

$shelfgrid_wc     = wc_get_account_menu_items();
$shelfgrid_active = \SHELFGRID\Account_Designs::active_endpoint();
$shelfgrid_icons  = 'yes' === $settings['show_icons'];
$shelfgrid_rows   = array_values( array_filter( (array) ( $settings['items'] ?? [] ), 'is_array' ) );

// Each entry: [ key, label, url, icon value, external ].
$shelfgrid_list = [];
if ( ! $shelfgrid_rows ) {
	foreach ( $shelfgrid_wc as $shelfgrid_ep => $shelfgrid_label ) {
		$shelfgrid_list[] = [ $shelfgrid_ep, $shelfgrid_label, wc_get_account_endpoint_url( $shelfgrid_ep ), $block::icon_value( $shelfgrid_ep ), false ];
	}
} else {
	$shelfgrid_seen = [];
	foreach ( $shelfgrid_rows as $shelfgrid_row ) {
		$shelfgrid_page  = (string) ( $shelfgrid_row['page'] ?? '' );
		$shelfgrid_label = trim( (string) ( $shelfgrid_row['label'] ?? '' ) );
		$shelfgrid_icon  = (array) ( $shelfgrid_row['icon'] ?? [] );
		if ( 'custom' === $shelfgrid_page ) {
			$shelfgrid_url = (string) ( $shelfgrid_row['link']['url'] ?? '' );
			if ( '' !== $shelfgrid_url && '' !== $shelfgrid_label ) {
				$shelfgrid_list[] = [ 'custom', $shelfgrid_label, $shelfgrid_url, $shelfgrid_icon, ! empty( $shelfgrid_row['link']['is_external'] ) ];
			}
			continue;
		}
		if ( ! isset( $shelfgrid_wc[ $shelfgrid_page ] ) || isset( $shelfgrid_seen[ $shelfgrid_page ] ) ) {
			continue; // Hidden by WooCommerce (or listed twice).
		}
		$shelfgrid_seen[ $shelfgrid_page ] = true;
		$shelfgrid_list[] = [ $shelfgrid_page, '' !== $shelfgrid_label ? $shelfgrid_label : $shelfgrid_wc[ $shelfgrid_page ], wc_get_account_endpoint_url( $shelfgrid_page ), $shelfgrid_icon, false ];
	}
	if ( 'yes' === $settings['show_extra'] ) {
		// Pages other plugins add, before Log out (or at the end).
		$shelfgrid_extra = [];
		foreach ( $shelfgrid_wc as $shelfgrid_ep => $shelfgrid_label ) {
			if ( ! isset( $shelfgrid_seen[ $shelfgrid_ep ] ) && ! isset( $block::DEFAULT_ITEMS[ $shelfgrid_ep ] ) ) {
				$shelfgrid_extra[] = [ $shelfgrid_ep, $shelfgrid_label, wc_get_account_endpoint_url( $shelfgrid_ep ), $block::icon_value( $shelfgrid_ep ), false ];
			}
		}
		$shelfgrid_at = array_search( 'customer-logout', array_column( $shelfgrid_list, 0 ), true );
		array_splice( $shelfgrid_list, false === $shelfgrid_at ? count( $shelfgrid_list ) : $shelfgrid_at, 0, $shelfgrid_extra );
	}
}
if ( ! $shelfgrid_list ) {
	return;
}

echo '<nav class="shelfgrid-account-nav__nav" aria-label="' . esc_attr__( 'Account pages', 'shelfgrid' ) . '"><ul class="shelfgrid-account-nav__list">';
foreach ( $shelfgrid_list as [ $shelfgrid_key, $shelfgrid_label, $shelfgrid_url, $shelfgrid_icon, $shelfgrid_external ] ) {
	$shelfgrid_on   = 'custom' !== $shelfgrid_key && $shelfgrid_key === $shelfgrid_active;
	$shelfgrid_html = $shelfgrid_icons ? $block->get_icon_html( $shelfgrid_icon ) : '';
	printf(
		'<li class="shelfgrid-account-nav__item shelfgrid-account-nav__item--%1$s%2$s"><a class="shelfgrid-account-nav__link shelfgrid-d-flex" href="%3$s"%4$s>%5$s<span class="shelfgrid-account-nav__label">%6$s</span></a></li>',
		esc_attr( sanitize_html_class( $shelfgrid_key ) ),
		$shelfgrid_on ? ' is-active' : '',
		esc_url( $shelfgrid_url ),
		( $shelfgrid_on ? ' aria-current="page"' : '' ) . ( $shelfgrid_external ? ' target="_blank" rel="noopener"' : '' ),
		$shelfgrid_html ? '<span class="shelfgrid-account-nav__icon shelfgrid-d-inline-flex" aria-hidden="true">' . $shelfgrid_html . '</span>' : '', // phpcs:ignore WordPress.Security.EscapeOutput -- get_icon_html() is kses-filtered SVG.
		esc_html( wp_strip_all_tags( $shelfgrid_label ) )
	);
}
echo '</ul></nav>';
