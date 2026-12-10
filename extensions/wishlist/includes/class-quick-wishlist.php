<?php
/**
 * Quick Wishlist: the wishlist in a side panel (Quick_List), one row per product with its price
 * and an add to cart button, and "Add all to cart".
 *
 * List: localStorage "shelfgrid:wishlist" (the cards' hearts and the QV Wishlist link). Opens
 * when a heart adds a product, from the Mini Wishlist block ([data-shelfgrid-quick-wishlist]),
 * .shelfgrid-quick-wishlist-open and links to "#wishlist". Live counts: .shelfgrid-wishlist-count.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once SHELFGRID_PATH . 'includes/class-quick-list.php';

class Quick_Wishlist extends Quick_List {

	protected static function type() {
		return 'wishlist';
	}

	protected static function action() {
		return 'shelfgrid_qwish';
	}

	protected static function title() {
		return __( 'Wishlist', 'shelfgrid' );
	}

	protected static function root_class() {
		return '';
	}

	protected static function config() {
		return [
			'key'     => 'shelfgrid:wishlist',
			'event'   => 'shelfgrid:wishlist',
			'toggles' => '.shelfgrid-kc__wish[data-product-id]',
			'counts'  => '.shelfgrid-wishlist-count',
			'openers' => '[data-shelfgrid-quick-wishlist], .shelfgrid-quick-wishlist-open, a[href$="#wishlist"]',
		];
	}

	public static function content( array $products ) {
		if ( ! $products ) {
			return self::empty_html( 'M19.5 12.57 12 20l-7.5-7.43A5 5 0 1 1 12 6.01a5 5 0 1 1 7.5 6.56z', __( 'Your wishlist is empty.', 'shelfgrid' ) );
		}
		$addable = 0;
		$out     = '<ul class="shelfgrid-qcart__items">';
		foreach ( $products as $id => $product ) {
			$link     = $product->get_permalink();
			$addable += self::addable( $product ) ? 1 : 0;
			$out     .= '<li class="shelfgrid-qcart__item shelfgrid-d-flex shelfgrid-qlist__item" data-qlist-item>'
				. '<a class="shelfgrid-qcart__thumb" href="' . esc_url( $link ) . '" tabindex="-1">' . $product->get_image( 'woocommerce_thumbnail' ) . '</a>'
				. '<div class="shelfgrid-qcart__info shelfgrid-d-flex">'
				. '<a class="shelfgrid-qcart__name" href="' . esc_url( $link ) . '">' . esc_html( $product->get_name() ) . '</a>'
				. '<span class="shelfgrid-qlist__price">' . wp_kses_post( $product->get_price_html() ) . '</span>'
				. self::cart_button( $product )
				. '</div>'
				/* translators: %s: product name */
				. self::remove_button( $product, __( 'Remove %s from wishlist', 'shelfgrid' ) )
				. '</li>';
		}
		$out .= '</ul><div class="shelfgrid-qcart__foot shelfgrid-qlist__foot"><div class="shelfgrid-qcart__buttons shelfgrid-d-flex">';
		if ( $addable > 1 ) {
			$out .= '<button type="button" class="shelfgrid-qcart__btn shelfgrid-qcart__btn--accent" data-qlist-add-all>' . esc_html__( 'Add all to cart', 'shelfgrid' ) . '</button>';
		}
		$out .= '<a class="shelfgrid-qcart__btn" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Continue shopping', 'shelfgrid' ) . '</a>';
		return $out . '</div></div>';
	}
}
