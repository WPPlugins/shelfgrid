<?php
/**
 * Product Tint template: heading row, then the cards (Product_Card_Kit::render_kit_collection()).
 * Card markup: Product_Tint_Block::card_html().
 *
 * @var array                                        $settings
 * @var \SHELFGRID\Blocks\Product_Tint_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo $block->render_kit_collection( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the card kit.
