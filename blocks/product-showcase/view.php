<?php
/**
 * Source website: https://woodmart.xtemos.com/mega-electronics/ ("The Best Offers" row, .wd-rs-63e123a3abd83)
 *
 * Product Showcase template:
 *
 *   <div class="shelfgrid-product-showcase">                     (wrapper, printed by render_block)
 *     <div class="shelfgrid-showcase__grid shelfgrid-d-grid">
 *       <div class="shelfgrid-sc"><div class="shelfgrid-sc__inner shelfgrid-d-flex">
 *         <div class="shelfgrid-sc__thumb" [data-shelfgrid-gallery]> media · arrows · bars · labels · hover buttons </div>
 *         <div class="shelfgrid-sc__body shelfgrid-d-flex"> title · category · stars · stock · price + swatches · add to cart </div>
 *       </div></div>
 *     </div>
 *   </div>
 *
 * @var array                                               $settings
 * @var \SHELFGRID\Blocks\Product_Showcase_Block      $block
 * @package SHELFGRID
 */

use SHELFGRID\Blocks\Product_Showcase_Block;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_query  = $block->build_query( $settings );
$shelfgrid_editor = \SHELFGRID_BC\Plugin::is_editor_preview();

// The card kit's AJAX box, so Product Filters can refresh the products without a page load.
$shelfgrid_box = ! $shelfgrid_editor ? $block->showcase_box_open() : '';

if ( ! $shelfgrid_query->have_posts() ) {
	echo $shelfgrid_box . '<p class="shelfgrid-sc-empty">' . esc_html( $settings['nothing_found'] ) . '</p>' . ( $shelfgrid_box ? '</div></div>' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the block.
	return;
}

if ( ! $shelfgrid_editor ) {
	if ( 'yes' === $settings['gallery'] ) {
		wp_enqueue_script( 'shelfgrid-hover-gallery' );
	}
	if ( 'yes' === $settings['show_cart'] ) {
		wp_enqueue_script( 'wc-add-to-cart' );
	}
}

echo $shelfgrid_box . '<div class="shelfgrid-showcase__grid shelfgrid-d-grid">'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the block.
foreach ( $shelfgrid_query->posts as $shelfgrid_post ) {
	$shelfgrid_product = wc_get_product( $shelfgrid_post );
	if ( ! $shelfgrid_product || ! $shelfgrid_product->is_visible() ) {
		continue;
	}

	$shelfgrid_link   = esc_url( $shelfgrid_product->get_permalink() );
	$shelfgrid_images = 'yes' === $settings['gallery'] ? $block->hover_gallery_images( $shelfgrid_product, $settings['image_size'], $settings['gallery_max'] ) : [];

	/* Image + hover gallery (assets/js/hover-gallery.js) */
	$shelfgrid_thumb = '<a class="shelfgrid-sc__media" href="' . $shelfgrid_link . '" tabindex="-1" aria-hidden="true" data-shelfgrid-gallery-link>' . $shelfgrid_product->get_image( $settings['image_size'], [ 'class' => 'shelfgrid-sc__img', 'data-shelfgrid-gallery-img' => '' ] ) . '</a>';
	if ( $shelfgrid_images ) {
		$shelfgrid_thumb .= '<div class="shelfgrid-sc__nav shelfgrid-d-flex"><button type="button" class="shelfgrid-sc__arrow shelfgrid-d-flex shelfgrid-sc__arrow--prev" tabindex="-1" aria-label="' . esc_attr__( 'Previous image', 'shelfgrid' ) . '" data-shelfgrid-gallery-prev>' . Product_Showcase_Block::ICON_PREV . '</button><button type="button" class="shelfgrid-sc__arrow shelfgrid-d-flex shelfgrid-sc__arrow--next" tabindex="-1" aria-label="' . esc_attr__( 'Next image', 'shelfgrid' ) . '" data-shelfgrid-gallery-next>' . Product_Showcase_Block::ICON_CHEVRON . '</button></div>'
			. '<div class="shelfgrid-sc__bars shelfgrid-d-flex" aria-hidden="true">' . str_repeat( '<span data-shelfgrid-gallery-bar></span>', count( $shelfgrid_images ) ) . '</div>';
	}
	$shelfgrid_thumb .= $block->labels_html( $shelfgrid_product, $settings ) . $block->actions_html( $shelfgrid_product, $settings );

	/* Body */
	$shelfgrid_body = '<h3 class="shelfgrid-sc__title"><a href="' . $shelfgrid_link . '">' . esc_html( $shelfgrid_product->get_name() ) . '</a></h3>';
	if ( 'yes' === $settings['show_category'] ) {
		$shelfgrid_terms = get_the_terms( $shelfgrid_product->get_id(), 'product_cat' );
		if ( $shelfgrid_terms && ! is_wp_error( $shelfgrid_terms ) ) {
			// The deepest category, as WoodMart shows it ("Apple MacBook", not "Laptops").
			usort( $shelfgrid_terms, static fn( $a, $b ) => count( get_ancestors( $b->term_id, 'product_cat' ) ) <=> count( get_ancestors( $a->term_id, 'product_cat' ) ) );
			$shelfgrid_body .= '<div class="shelfgrid-sc__cats"><a href="' . esc_url( get_term_link( $shelfgrid_terms[0] ) ) . '" rel="tag">' . esc_html( $shelfgrid_terms[0]->name ) . '</a></div>';
		}
	}
	if ( 'yes' === $settings['show_rating'] ) {
		$shelfgrid_body .= $block->rating_html( $shelfgrid_product, $settings );
	}
	if ( 'yes' === $settings['show_stock'] ) {
		$shelfgrid_body .= $block->stock_html( $shelfgrid_product );
	}
	$shelfgrid_price    = 'yes' === $settings['show_price'] ? $shelfgrid_product->get_price_html() : '';
	$shelfgrid_swatches = $block->swatches_html( $shelfgrid_product, $settings );
	if ( $shelfgrid_price || $shelfgrid_swatches ) {
		$shelfgrid_body .= '<div class="shelfgrid-sc__price shelfgrid-d-flex">' . ( $shelfgrid_price ? '<span class="price">' . $shelfgrid_price . '</span>' : '' ) . $shelfgrid_swatches . '</div>';
	}
	$shelfgrid_body .= $block->cart_html( $shelfgrid_product, $settings );

	printf(
		'<div class="%1$s"><div class="shelfgrid-sc__inner shelfgrid-d-flex" data-shelfgrid-gallery-scope><div class="shelfgrid-sc__thumb"%2$s>%3$s</div><div class="shelfgrid-sc__body shelfgrid-d-flex">%4$s</div></div></div>',
		esc_attr( implode( ' ', array_filter( [ 'shelfgrid-sc', $shelfgrid_product->is_on_sale() ? 'is-on-sale' : '', $shelfgrid_product->is_in_stock() ? '' : 'is-out-of-stock' ] ) ) ),
		$block::hover_gallery_attr( $shelfgrid_images ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_attr() inside the helper.
		$shelfgrid_thumb, // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above / in the helpers.
		$shelfgrid_body // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above / in the helpers.
	);
}
echo '</div>' . ( $shelfgrid_box ? '</div></div>' : '' );
