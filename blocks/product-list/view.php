<?php
/**
 * Source website: https://woodmart.xtemos.com/mega-electronics/ (.wd-carousel-container.wd-products-element, .wd-hover-small cards)
 *
 * Product List template:
 *
 *   <div class="shelfgrid-product-list">                       (wrapper, printed by render_block)
 *     [category filter + pagination box, card kit]
 *     grid or carousel of cards (Carousel_Layout trait: .shelfgrid-grid / .splide.shelfgrid-carousel)
 *   </div>
 *
 * Card: <div class="shelfgrid-pl shelfgrid-d-flex"><a class="shelfgrid-pl__thumb"><img/></a>
 *         <div class="shelfgrid-pl__body shelfgrid-d-flex"><h3 class="shelfgrid-pl__title"><a/></h3> stars · price</div></div>
 *
 * @var array                                          $settings
 * @var \SHELFGRID\Blocks\Product_List_Block     $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The card kit's collection: query, category filter, pagination and the grid / carousel. The
// list has no add to cart button.
echo $block->render_kit_collection( [ 'show_cart' => '' ] + $settings ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in card_html() / the traits.
