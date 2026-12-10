<?php
/**
 * Source website: https://woodmart.xtemos.com/mega-electronics/ ("Popular Categories", .wd-cats-element .wd-carousel-inner)
 *
 * Product Categories template:
 *
 *   <div class="shelfgrid-product-categories">                       (wrapper, printed by render_block)
 *     grid or carousel of cards (Carousel_Layout trait: .shelfgrid-grid / .splide.shelfgrid-carousel)
 *   </div>
 *
 * Card: <a class="shelfgrid-pc"><span class="shelfgrid-pc__thumb"><img/></span><span class="shelfgrid-pc__content"><span class="shelfgrid-pc__name"/><span class="shelfgrid-pc__count"/></span></a>
 * The carousel is mounted by assets/js/carousel.js; before that it is laid out as the grid's first row.
 *
 * @var array                                                $settings
 * @var \SHELFGRID\Blocks\Product_Categories_Block     $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_terms = $block->get_terms_for( $settings );

if ( ! $shelfgrid_terms ) {
	if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) {
		echo '<p class="shelfgrid-pc-empty">' . esc_html__( 'No product categories match these settings.', 'shelfgrid' ) . '</p>';
	}
	return;
}

$shelfgrid_cards = array_map( static fn( $term ) => $block->card_html( $term, $settings ), $shelfgrid_terms );
echo $block->carousel_layout_html( $shelfgrid_cards, $settings, __( 'Product categories', 'shelfgrid' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in card_html() / the trait.
