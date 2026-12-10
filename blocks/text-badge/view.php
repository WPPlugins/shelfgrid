<?php
/**
 * Source website: https://themexriver.com/wp/axisory/ (section subtitles, "as-subtitle-1")
 *
 *   <div class="shelfgrid-text-badge">                                   (wrapper)
 *     <div|a class="shelfgrid-text-badge__inner shelfgrid-d-inline-flex">
 *       <span class="shelfgrid-text-badge__icon shelfgrid-d-inline-flex"><svg/></span><span class="shelfgrid-text-badge__text">About Us</span><span class="shelfgrid-text-badge__icon shelfgrid-d-inline-flex"><svg/></span>
 *     </div|a>
 *   </div>
 *
 * @var array                                    $settings
 * @var \SHELFGRID\Blocks\Text_Badge_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Live cart values (Quick_Cart fragments keep them current) and the wishlist / compare counts (quick-lists.js).
$shelfgrid_source = (string) ( $settings['source'] ?? '' );
$shelfgrid_live   = '';
if ( in_array( $shelfgrid_source, [ 'cart_count', 'cart_total' ], true ) ) {
	$shelfgrid_live = '<span class="shelfgrid-text-badge__text">' . ( 'cart_count' === $shelfgrid_source ? \SHELFGRID\Quick_Cart::count_html() : \SHELFGRID\Quick_Cart::total_html() ) . '</span>';
} elseif ( 'wishlist_count' === $shelfgrid_source && class_exists( '\SHELFGRID\Quick_Wishlist' ) ) {
	$shelfgrid_live = '<span class="shelfgrid-text-badge__text">' . \SHELFGRID\Quick_Wishlist::count_html() . '</span>';
} elseif ( 'compare_count' === $shelfgrid_source && class_exists( '\SHELFGRID\Quick_Compare' ) ) {
	$shelfgrid_live = '<span class="shelfgrid-text-badge__text">' . \SHELFGRID\Quick_Compare::count_html() . '</span>';
}

$shelfgrid_text = trim( (string) $settings['text'] );
if ( '' === $shelfgrid_text && '' === $shelfgrid_live ) {
	return;
}

$shelfgrid_before = $block->get_icon_html( (array) $settings['icon_before'] );
$shelfgrid_after  = $block->get_icon_html( (array) $settings['icon_after'] );
$shelfgrid_tag    = in_array( $settings['tag'], [ 'div', 'span', 'p', 'h4', 'h5', 'h6' ], true ) ? $settings['tag'] : 'div';

$block->add_render_attribute( 'inner', 'class', 'shelfgrid-text-badge__inner shelfgrid-d-inline-flex' );
if ( ! empty( $settings['link']['url'] ) ) {
	$block->add_link_attributes( 'inner', $settings['link'] );
	$shelfgrid_tag = 'a';
}

printf(
	'<%1$s %2$s>%3$s%4$s%5$s</%1$s>',
	esc_html( $shelfgrid_tag ),
	$block->get_render_attribute_string( 'inner' ), // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
	$shelfgrid_before ? '<span class="shelfgrid-text-badge__icon shelfgrid-d-inline-flex">' . $shelfgrid_before . '</span>' : '', // phpcs:ignore WordPress.Security.EscapeOutput -- kses'd SVG.
	$shelfgrid_live ? $shelfgrid_live : '<span class="shelfgrid-text-badge__text">' . esc_html( $shelfgrid_text ) . '</span>', // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
	$shelfgrid_after ? '<span class="shelfgrid-text-badge__icon shelfgrid-d-inline-flex">' . $shelfgrid_after . '</span>' : '' // phpcs:ignore WordPress.Security.EscapeOutput -- kses'd SVG.
);
