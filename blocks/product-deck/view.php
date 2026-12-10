<?php
/**
 * Product Deck template: heading row, then the decks in a grid or carousel
 * (Product_Card_Kit::render_kit_collection()). Card markup: Product_Deck_Block::card_html().
 *
 * @var array                                  $settings
 * @var \SHELFGRID\Blocks\Product_Deck_Block    $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo $block->render_kit_collection( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the card kit.
