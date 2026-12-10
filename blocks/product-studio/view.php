<?php
/**
 * Product Studio template: heading row, then the cards (Product_Card_Kit::render_kit_collection()).
 * Card markup: Product_Studio_Block::card_html().
 *
 * @var array                                        $settings
 * @var \SHELFGRID\Blocks\Product_Studio_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo $block->render_kit_collection( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the card kit.
