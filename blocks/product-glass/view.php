<?php
/**
 * Product Glass template: the cards in a grid or carousel (Product_Card_Kit::render_kit_collection()).
 * No background of its own; the Glass Blob block / parent container provides it. Card markup:
 * Product_Glass_Block::card_html().
 *
 * @var array                                       $settings
 * @var SHELFGRIDBlocksProduct_Glass_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo $block->render_kit_collection( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the card kit.
