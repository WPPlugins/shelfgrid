<?php
/**
 * Container template. The wrapper element (tag, classes, id, link, custom
 * attributes) is printed by Block_Base::render_block(); this file prints what
 * goes inside it, mirroring Elementor's Container::before_render():
 *
 *   <div class="shelfgrid-econ …">           (wrapper, printed by render_block)
 *     <div class="shelfgrid-bg-video">…      (video background only)
 *     <div class="shelfgrid-bg-slideshow">…  (slideshow background only)
 *     <div class="shelfgrid-econ-inner">     (boxed only)
 *       <div class="shelfgrid-shape shelfgrid-shape-top">…svg…</div>
 *       <div class="shelfgrid-shape shelfgrid-shape-bottom">…svg…</div>
 *       …inner blocks…
 *     </div>
 *   </div>
 *
 * Available here: $settings (every control value, defaults filled in),
 * $content (rendered inner blocks), $block (the Container_Block instance).
 *
 * @var array                             $settings
 * @var string                            $content
 * @var \SHELFGRID_BC\Blocks\Container_Block   $block
 * @package SHELFGRID_Block_Controls
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgridbc_boxed = 'boxed' === ( $settings['content_width'] ?? 'boxed' );

// Video / slideshow sit on the outer element so they cover the full width, like Elementor.
echo $block->get_background_video( 'background' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
echo $block->get_background_slideshow( 'background' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.

if ( $shelfgridbc_boxed ) {
	echo '<div class="shelfgrid-econ-inner">';
}

echo \SHELFGRID_BC\Blocks\Container_Block::get_shapes_html( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput -- bundled SVG files.
echo $content; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered inner blocks.

if ( $shelfgridbc_boxed ) {
	echo '</div>';
}
