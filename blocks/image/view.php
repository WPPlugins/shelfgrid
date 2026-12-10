<?php
/**
 * Image template (Elementor Image structure):
 *
 *   <div class="shelfgrid-image">                                    (wrapper, printed by render_block)
 *     <figure class="shelfgrid-image__figure">                       (only with a caption)
 *       [<a href="…" [data-shelfgrid-lightbox]>]<img>[</a>]
 *       <figcaption class="shelfgrid-image__caption">…</figcaption>
 *     </figure>
 *   </div>
 *
 * @var array                                     $settings
 * @var \SHELFGRID\Blocks\Image_Block  $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use SHELFGRID\Blocks\Image_Block;

$shelfgrid_media = (array) $settings['image'];
$shelfgrid_img   = $block->get_image_html( $shelfgrid_media, $settings['image_size'] ? $settings['image_size'] : 'large' );
if ( ! $shelfgrid_img ) {
	return;
}

/* Lazy Load mode (native / none / delay): see Block_Base::lazy_img(). */
$shelfgrid_img = $block->lazy_img( $shelfgrid_img, (string) $settings['lazy_load'], (int) $settings['delay'] );

/* Link: media file (optionally in the lightbox) or a custom URL. */
$shelfgrid_href = '';
if ( 'file' === $settings['link_to'] ) {
	$shelfgrid_href = ! empty( $shelfgrid_media['id'] ) ? (string) wp_get_attachment_url( (int) $shelfgrid_media['id'] ) : (string) ( $shelfgrid_media['url'] ?? '' );
	if ( $shelfgrid_href ) {
		$block->add_render_attribute( 'link', 'href', esc_url( $shelfgrid_href ) );
		if ( 'yes' === $settings['open_lightbox'] ) {
			wp_enqueue_script( Image_Block::SCRIPT );
			$block->add_render_attribute( 'link', 'data-shelfgrid-lightbox', '' );
		}
	}
} elseif ( 'custom' === $settings['link_to'] && ! empty( $settings['link']['url'] ) ) {
	$shelfgrid_href = $settings['link']['url'];
	$block->add_link_attributes( 'link', (array) $settings['link'] );
}
if ( $shelfgrid_href ) {
	$shelfgrid_img = '<a ' . $block->get_render_attribute_string( 'link' ) . '>' . $shelfgrid_img . '</a>';
}

/* Vertical parallax: a frame span around the image; parallax.js drives the img's `translate`. */
if ( 'yes' === $settings['parallax'] && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
	wp_enqueue_script( Image_Block::PARALLAX );
	$shelfgrid_speed = min( 1.5, max( 0.5, (float) ( $settings['parallax_speed']['size'] ?? 0.9 ) ) );
	$shelfgrid_img   = sprintf(
		'<span class="shelfgrid-image__parallax%s" data-shelfgrid-parallax="%s"%s>%s</span>',
		'yes' === $settings['parallax_clip'] ? ' is-clip' : '',
		esc_attr( $shelfgrid_speed ),
		'yes' === $settings['parallax_mobile'] ? ' data-shelfgrid-parallax-mobile="off"' : '',
		$shelfgrid_img
	);
}

$shelfgrid_caption = $block->get_caption( $settings );

if ( '' !== $shelfgrid_caption ) {
	echo '<figure class="shelfgrid-image__figure">' . $shelfgrid_img . '<figcaption class="shelfgrid-image__caption">' . wp_kses_post( $shelfgrid_caption ) . '</figcaption></figure>'; // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup / escaped attributes.
} else {
	echo $shelfgrid_img; // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup / escaped attributes.
}
