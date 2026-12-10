<?php
/**
 * Source website: https://woodmart.xtemos.com/accessories/ ("New Arrivals", .products.wd-products.grid-columns-5, .wd-hover-quick cards)
 *
 * Product Cards template:
 *
 *   <div class="shelfgrid-product-cards">                        (wrapper, printed by render_block)
 *     [category filter + pagination box, card kit]
 *     grid or carousel of cards (Carousel_Layout trait: .shelfgrid-grid / .splide.shelfgrid-carousel)
 *   </div>
 *
 * Card: <div class="shelfgrid-pcard" data-shelfgrid-gallery-scope>
 *         <div class="shelfgrid-pcard__thumb [has-cart]" [data-shelfgrid-gallery]> media · bars · labels · hover buttons · add to cart bar </div>
 *         <div class="shelfgrid-pcard__body shelfgrid-d-flex"> title · category · [stars] · price </div>
 *       </div>
 *
 * @var array                                           $settings
 * @var \SHELFGRID\Blocks\Product_Cards_Block     $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( 'yes' === $settings['gallery'] && ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
	wp_enqueue_script( 'shelfgrid-hover-gallery' );
}

// The card kit's collection: query, category filter, pagination, add to cart script and the
// grid / carousel of card_html() cards.
echo $block->render_kit_collection( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in card_html() / the traits.
