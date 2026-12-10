<?php
/**
 *   <div class="shelfgrid-gb shelfgrid-mini-cart">                                    (wrapper)
 *     <a class="shelfgrid-mini-cart__link shelfgrid-d-inline-flex" href="{cart}" [data-shelfgrid-quick-cart]>
 *       <span class="shelfgrid-mini-cart__icon shelfgrid-d-inline-flex"><svg/>
 *         <span class="shelfgrid-mini-cart__count"><span class="shelfgrid-cart-count" data-count="2">2</span></span>
 *       </span>
 *       <span class="shelfgrid-mini-cart__text shelfgrid-d-flex">
 *         <span class="shelfgrid-mini-cart__label">Cart</span>
 *         <span class="shelfgrid-mini-cart__total"><span class="shelfgrid-cart-total">$20.00</span></span>
 *       </span>
 *     </a>
 *   </div>
 *
 * The inner .shelfgrid-cart-count / .shelfgrid-cart-total spans are Quick Cart fragments.
 *
 * @var array                                  $settings
 * @var \SHELFGRID\Blocks\Mini_Cart_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_wc   = function_exists( 'WC' ) && class_exists( '\SHELFGRID\Quick_Cart' );
$shelfgrid_url  = $shelfgrid_wc ? wc_get_cart_url() : '#';
$shelfgrid_icon = $block->get_icon_html( (array) $settings['icon'] );
$shelfgrid_lbl  = 'yes' === $settings['show_label'] ? trim( (string) $settings['label'] ) : '';

$block->add_render_attribute( 'link', 'class', 'shelfgrid-mini-cart__link shelfgrid-d-inline-flex' );
$block->add_render_attribute( 'link', 'href', esc_url( $shelfgrid_url ) );
$block->add_render_attribute( 'link', 'aria-label', __( 'Cart', 'shelfgrid' ) );
$block->panel_link_attributes( 'cart' );
if ( 'quick' === $settings['action'] ) {
	$block->add_render_attribute( 'link', 'data-shelfgrid-quick-cart', '' );
}

echo '<a ' . $block->get_render_attribute_string( 'link' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
echo '<span class="shelfgrid-mini-cart__icon shelfgrid-d-inline-flex">' . $shelfgrid_icon; // phpcs:ignore WordPress.Security.EscapeOutput -- kses'd SVG.
if ( 'yes' === $settings['show_count'] && $shelfgrid_wc ) {
	echo '<span class="shelfgrid-mini-cart__count">' . \SHELFGRID\Quick_Cart::count_html() . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped.
}
echo '</span>';
if ( '' !== $shelfgrid_lbl || ( 'yes' === $settings['show_total'] && $shelfgrid_wc ) ) {
	echo '<span class="shelfgrid-mini-cart__text shelfgrid-d-flex">';
	if ( '' !== $shelfgrid_lbl ) {
		echo '<span class="shelfgrid-mini-cart__label">' . esc_html( $shelfgrid_lbl ) . '</span>';
	}
	if ( 'yes' === $settings['show_total'] && $shelfgrid_wc ) {
		echo '<span class="shelfgrid-mini-cart__total">' . \SHELFGRID\Quick_Cart::total_html() . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped.
	}
	echo '</span>';
}
echo '</a>';
