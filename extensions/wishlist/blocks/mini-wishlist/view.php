<?php
/**
 *   <div class="shelfgrid-gb shelfgrid-mini-wishlist">                               (wrapper)
 *     <a class="shelfgrid-mini-wishlist__link shelfgrid-d-inline-flex" href="#wishlist" [data-shelfgrid-quick-wishlist]>
 *       <span class="shelfgrid-mini-wishlist__icon shelfgrid-d-inline-flex"><svg/>
 *         <span class="shelfgrid-mini-wishlist__count"><span class="shelfgrid-wishlist-count" data-count="2">2</span></span>
 *       </span>
 *       <span class="shelfgrid-mini-wishlist__text shelfgrid-d-flex"><span class="shelfgrid-mini-wishlist__label">Wishlist</span></span>
 *     </a>
 *   </div>
 *
 * The inner .shelfgrid-wishlist-count is set by assets/js/quick-lists.js from the shopper's list.
 *
 * @var array                                     $settings
 * @var \SHELFGRID\Blocks\Mini_Wishlist_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_quick = 'quick' === $settings['action'];
$shelfgrid_link  = (array) ( $settings['link'] ?? [] );
$shelfgrid_url   = $shelfgrid_quick ? '#wishlist' : ( ! empty( $shelfgrid_link['url'] ) ? $shelfgrid_link['url'] : '#wishlist' );
$shelfgrid_icon  = $block->get_icon_html( (array) $settings['icon'] );
$shelfgrid_lbl   = 'yes' === $settings['show_label'] ? trim( (string) $settings['label'] ) : '';

$block->add_render_attribute( 'link', 'class', 'shelfgrid-mini-wishlist__link shelfgrid-d-inline-flex' );
$block->add_render_attribute( 'link', 'href', esc_url( $shelfgrid_url ) );
$block->add_render_attribute( 'link', 'aria-label', __( 'Wishlist', 'shelfgrid' ) );
$block->panel_link_attributes( 'wishlist' );
if ( $shelfgrid_quick ) {
	$block->add_render_attribute( 'link', 'data-shelfgrid-quick-wishlist', '' );
} else {
	if ( ! empty( $shelfgrid_link['is_external'] ) ) {
		$block->add_render_attribute( 'link', 'target', '_blank' );
	}
	if ( ! empty( $shelfgrid_link['nofollow'] ) ) {
		$block->add_render_attribute( 'link', 'rel', 'nofollow' );
	}
}

echo '<a ' . $block->get_render_attribute_string( 'link' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
echo '<span class="shelfgrid-mini-wishlist__icon shelfgrid-d-inline-flex">' . $shelfgrid_icon; // phpcs:ignore WordPress.Security.EscapeOutput -- kses'd SVG.
if ( 'yes' === $settings['show_count'] && class_exists( '\SHELFGRID\Quick_Wishlist' ) ) {
	echo '<span class="shelfgrid-mini-wishlist__count">' . \SHELFGRID\Quick_Wishlist::count_html() . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- static markup.
}
echo '</span>';
if ( '' !== $shelfgrid_lbl ) {
	echo '<span class="shelfgrid-mini-wishlist__text shelfgrid-d-flex"><span class="shelfgrid-mini-wishlist__label">' . esc_html( $shelfgrid_lbl ) . '</span></span>';
}
echo '</a>';
