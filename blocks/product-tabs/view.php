<?php
/**
 * Product Tabs template: heading + tabs, one panel of cards per tab (Product_Tabs_Block::render_tabs()).
 *
 * @var array                                       $settings
 * @var \SHELFGRID\Blocks\Product_Tabs_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo $block->render_tabs( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the block.
