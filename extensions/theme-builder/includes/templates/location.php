<?php
/**
 * Theme Builder body: a Single, Archive, Single Product or Product Archive template in place
 * of the theme's content, between the (theme's or Theme Builder's) header and footer.
 *
 * Single / Single Product: the viewed post is set up as the current post (the_post()), so
 * shortcodes and functions that read the global post (and WooCommerce's global $product) see it.
 * Single Product keeps the div.product wrapper WooCommerce's single-product.php prints, which
 * its scripts and styles (tabs, reviews, variation forms) look for.
 * Archive / Product Archive: the main query is left intact for loop blocks.
 *
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use SHELFGRID\Theme_Builder\Theme_Builder;

$shelfgridtb      = Theme_Builder::instance();
$shelfgrid_tb_type = $shelfgridtb->body_location();

get_header();

if ( in_array( $shelfgrid_tb_type, [ 'single', 'single_product' ], true ) && have_posts() ) {
	the_post();
}
echo '<main id="content" class="shelfgrid-tb-location shelfgrid-tb-' . esc_attr( str_replace( '_', '-', $shelfgrid_tb_type ) ) . '">';
if ( 'single_product' === $shelfgrid_tb_type && ! empty( $GLOBALS['product'] ) && $GLOBALS['product'] instanceof WC_Product ) {
	echo '<div id="product-' . (int) $GLOBALS['product']->get_id() . '" ';
	wc_product_class( 'shelfgrid-tb-product', $GLOBALS['product'] );
	echo '>';
	echo $shelfgridtb->get_location( $shelfgrid_tb_type ); // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks.
	echo '</div>';
} else {
	echo $shelfgridtb->get_location( $shelfgrid_tb_type ); // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks.
}
echo '</main>';

get_footer();
