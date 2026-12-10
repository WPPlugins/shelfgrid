<?php
/**
 * Source website: https://themexriver.com/wp/axisory/ ("as-plybtn-2" circle, "as-plybtn-1" inline)
 *
 *   <div class="shelfgrid-video-button shelfgrid-video-button--circle">                     (wrapper)
 *     <a class="shelfgrid-video-button__button shelfgrid-d-inline-flex" href="{video page}" data-embed="…" | data-file="…">
 *       <span class="shelfgrid-video-button__ring"></span><span class="shelfgrid-video-button__ring is-2"></span>   (circle only)
 *       <span class="shelfgrid-video-button__icon shelfgrid-d-inline-flex"><svg/></span>
 *       <span class="shelfgrid-video-button__text">Watch Video</span>
 *     </a>
 *   </div>
 *
 * Without JS (or with Open in Popup off) the link simply opens the video page.
 *
 * @var array                                           $settings
 * @var \SHELFGRID\Blocks\Video_Button_Block $block
 * @package SHELFGRID
 */

use SHELFGRID\Blocks\Video_Button_Block;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_url  = trim( (string) $settings['video_url'] );
$shelfgrid_text = trim( (string) $settings['text'] );
$shelfgrid_icon = $block->get_icon_html( (array) $settings['icon'] );

$block->add_render_attribute( 'button', 'class', 'shelfgrid-video-button__button shelfgrid-d-inline-flex' );
$block->add_render_attribute( 'button', 'href', $shelfgrid_url ? esc_url( $shelfgrid_url ) : '#' );
if ( '' === $shelfgrid_text ) {
	$block->add_render_attribute( 'button', 'aria-label', 'Play video' );
}
if ( 'yes' === $settings['popup'] && $shelfgrid_url ) {
	$shelfgrid_embed = Video_Button_Block::embed_url( $shelfgrid_url );
	if ( $shelfgrid_embed ) {
		$block->add_render_attribute( 'button', 'data-embed', $shelfgrid_embed );
	} elseif ( preg_match( '~\.(mp4|webm|ogv)(\?|$)~i', $shelfgrid_url ) ) {
		$block->add_render_attribute( 'button', 'data-file', $shelfgrid_url );
	}
	wp_enqueue_script( Video_Button_Block::SCRIPT );
} elseif ( $shelfgrid_url ) {
	$block->add_render_attribute( 'button', 'target', '_blank' );
	$block->add_render_attribute( 'button', 'rel', 'noopener' );
}

echo '<a ' . $block->get_render_attribute_string( 'button' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
if ( 'circle' === $settings['style'] ) {
	echo '<span class="shelfgrid-video-button__ring" aria-hidden="true"></span><span class="shelfgrid-video-button__ring is-2" aria-hidden="true"></span>';
}
if ( $shelfgrid_icon ) {
	echo '<span class="shelfgrid-video-button__icon shelfgrid-d-inline-flex">' . $shelfgrid_icon . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- kses'd SVG.
}
if ( '' !== $shelfgrid_text ) {
	echo '<span class="shelfgrid-video-button__text">' . esc_html( $shelfgrid_text ) . '</span>';
}
echo '</a>';
