<?php
/**
 * ShelfGrid Slide markup (inside the wrapper printed by render_block()):
 *   <div class="shelfgrid-ps-bg">video / slideshow</div>
 *   <div class="shelfgrid-ps-overlay"></div>
 *   <a class="shelfgrid-ps-link"></a>        (whole-slide link)
 *   …layers (inner blocks)…
 *
 * @var array                         $settings
 * @var string                        $content
 * @var \SHELFGRID_PS\Blocks\Slide_Block   $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo '<div class="shelfgrid-ps-bg" aria-hidden="true">' . $block->get_bg_media_html() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by the framework.
echo '<div class="shelfgrid-ps-overlay" aria-hidden="true"></div>';
echo '<span class="shelfgrid-ps-slide-title" hidden>' . esc_html( (string) ( $settings['title'] ?? '' ) ) . '</span>';

if ( ! empty( $settings['link']['url'] ) ) {
	$block->add_render_attribute( 'link', 'class', 'shelfgrid-ps-link' );
	$block->add_render_attribute( 'link', 'aria-label', (string) ( $settings['title'] ?? '' ) );
	$block->add_link_attributes( 'link', $settings['link'] );
	echo '<a ' . $block->get_render_attribute_string( 'link' ) . '></a>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped attributes.
}

echo $content; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered inner blocks.
