<?php
/**
 * Product Bento template: heading row, then the bento grid (Product_Card_Kit::render_kit_collection()
 * with Product_Bento_Block::kit_layout_html()). Card markup: Product_Bento_Block::card_html().
 *
 * @var array                                           $settings
 * @var \SHELFGRID\Blocks\Product_Bento_Block     $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo $block->render_kit_collection( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the card kit.
