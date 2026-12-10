<?php
/**
 * Source website: https://klbtheme.com/supgor/shop/ (#primary)
 *
 * Product Grid template:
 *
 *   <div class="shelfgrid-product-grid">                       (wrapper, printed by render_block)
 *     [category filter + pagination box, card kit]
 *     <div class="shelfgrid-products shelfgrid-grid shelfgrid-d-grid shelfgrid-products--grid|list">
 *       <div class="shelfgrid-product">
 *         <div class="shelfgrid-product__inner shelfgrid-d-flex">
 *           <div class="shelfgrid-product__thumb"> badges · actions · <a class="shelfgrid-product__media"><img></a> · cart (on image) </div>
 *           <div class="shelfgrid-product__body shelfgrid-d-flex"> one .shelfgrid-meta per repeater row · cart (below meta) </div>
 *         </div>
 *       </div>
 *     </div>
 *   </div>
 *
 * @var array                                            $settings
 * @var \SHELFGRID\Blocks\Product_Grid_Block       $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The card kit's collection: query, category filter, pagination, add to cart script and the
// cards (card_html()) in kit_layout_html()'s grid / list.
echo $block->render_kit_collection( [ 'show_cart' => '' !== (string) $settings['cart'] ? 'yes' : '' ] + $settings ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in card_html() / the traits.
