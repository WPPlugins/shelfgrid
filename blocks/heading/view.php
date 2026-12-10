<?php
/**
 * Heading template.
 *
 * @var array                                        $settings
 * @var \SHELFGRID\Blocks\Heading_Block   $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_tag   = in_array( $settings['header_size'], [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ], true ) ? $settings['header_size'] : 'h2';
$shelfgrid_title = wp_kses_post( $settings['title'] );

if ( ! empty( $settings['link']['url'] ) ) {
	$block->add_link_attributes( 'link', $settings['link'] );
	$shelfgrid_title = '<a ' . $block->get_render_attribute_string( 'link' ) . '>' . $shelfgrid_title . '</a>';
}

printf( '<%1$s class="shelfgrid-heading__title">%2$s</%1$s>', esc_html( $shelfgrid_tag ), $shelfgrid_title ); // phpcs:ignore WordPress.Security.EscapeOutput -- kses'd above.
