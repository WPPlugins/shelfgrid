<?php
/**
 * Product Shop template: cards (Product_Card_Kit::render_kit_collection()).
 *
 * @var array                                       $settings
 * @var \SHELFGRID\Blocks\Product_Shop_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo $block->render_kit_collection( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the card kit.
