<?php
/**
 * Source website: https://minimog.thememove.com/megastore/ ("Popular Categories",
 * .minimog-grid-wrapper.minimog-product-categories.style-12)
 *
 * Product Taxonomy Grid template:
 *
 *   <div class="shelfgrid-product-taxonomy-grid shelfgrid-ptg--lines-shared shelfgrid-ptg--hover-grow">  (wrapper, printed by render_block)
 *     grid or carousel of cells (Carousel_Layout trait: .shelfgrid-grid / .splide.shelfgrid-carousel)
 *   </div>
 *
 * Cell: <a class="shelfgrid-ptg"><span class="shelfgrid-ptg__thumb shelfgrid-d-inline-block"><span class="shelfgrid-ptg__img"><img/></span></span>
 *       <span class="shelfgrid-ptg__name"/><span class="shelfgrid-ptg__count"/></a>
 * Shared hairlines: the grid (or the carousel track) draws the outer border with ::before, and
 * every cell draws its right and bottom lines with ::before.
 *
 * @var array                                                  $settings
 * @var \SHELFGRID\Blocks\Product_Taxonomy_Grid_Block    $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_terms = $block->get_terms_for( $settings );

if ( ! $shelfgrid_terms ) {
	if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) {
		echo '<p class="shelfgrid-ptg-empty">' . esc_html__( 'No terms match these settings.', 'shelfgrid' ) . '</p>';
	}
	return;
}

$shelfgrid_cards = array_map( static fn( $term ) => $block->card_html( $term, $settings ), $shelfgrid_terms );
echo $block->carousel_layout_html( $shelfgrid_cards, $settings, __( 'Product categories', 'shelfgrid' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in card_html() / the trait.
