<?php
/**
 * Product Spotlight template: heading row, then the cards in a grid or carousel
 * (Product_Card_Kit::render_kit_collection()). Card markup: Product_Spotlight_Block::card_html().
 *
 * @var array                                               $settings
 * @var \SHELFGRID\Blocks\Product_Spotlight_Block     $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo $block->render_kit_collection( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the card kit.
