<?php
/**
 * Slider Image template.
 *
 * @var array                        $settings
 * @var \SHELFGRID_PS\Blocks\Image_Block  $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgridps_media = is_array( $settings['image'] ) ? $settings['image'] : [];
$shelfgridps_attr  = [
	'class'    => 'shelfgrid-ps-image__img',
	'loading'  => 'yes' === $settings['eager'] ? 'eager' : 'lazy',
	'decoding' => 'async',
];
if ( '' !== trim( (string) $settings['alt'] ) ) {
	// Attachment images take alt as an attribute; URL-only images read it from the media value.
	if ( ! empty( $shelfgridps_media['id'] ) ) {
		$shelfgridps_attr['alt'] = (string) $settings['alt'];
	} else {
		$shelfgridps_media['alt'] = (string) $settings['alt'];
	}
}
if ( 'yes' === $settings['eager'] ) {
	$shelfgridps_attr['fetchpriority'] = 'high';
}
$shelfgridps_img = $block->get_image_html( $shelfgridps_media, $settings['image_size'] ?: 'large', $shelfgridps_attr );

if ( '' === $shelfgridps_img ) {
	if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) {
		echo '<div class="shelfgrid-ps-image__empty shelfgrid-d-grid">Choose an image</div>';
	}
	return;
}

if ( ! empty( $settings['link']['url'] ) ) {
	$block->add_link_attributes( 'link', $settings['link'] );
	$shelfgridps_img = '<a ' . $block->get_render_attribute_string( 'link' ) . '>' . $shelfgridps_img . '</a>';
}

echo '<div class="shelfgrid-ps-image__inner">' . $shelfgridps_img . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup / escaped attributes.
