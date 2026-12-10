<?php
/**
 * Glass Blob template (inside the wrapper printed by render_block()): the three blobs, then the
 * product block.
 *
 * @var array                                    $settings
 * @var string                                   $content
 * @var \SHELFGRID\Blocks\Glass_Blob_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo \SHELFGRID\Blocks\Glass_Blob_Block::blobs_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- static markup.
echo $content; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered inner blocks.
