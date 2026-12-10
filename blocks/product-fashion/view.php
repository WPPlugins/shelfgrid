<?php
/**
 * Product Fashion template: heading row, then the cards in the chosen layout
 * (Product_Fashion_Block::render_kit_collection()). Card markup: Product_Fashion_Block::card_html().
 *
 * @var array                                           $settings
 * @var \SHELFGRID\Blocks\Product_Fashion_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo $block->render_kit_collection( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the block.
