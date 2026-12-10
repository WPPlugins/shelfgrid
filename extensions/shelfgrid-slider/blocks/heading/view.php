<?php
/**
 * Slider Heading template.
 *
 * @var array                          $settings
 * @var \SHELFGRID_PS\Blocks\Heading_Block  $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgridps_tag   = in_array( $settings['tag'], [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span' ], true ) ? $settings['tag'] : 'h2';
$shelfgridps_title = wp_kses( (string) $settings['title'], [ 'em' => [], 'mark' => [], 'strong' => [], 'b' => [], 'br' => [], 'span' => [ 'class' => true ], 'i' => [] ] );

if ( ! empty( $settings['link']['url'] ) ) {
	$block->add_link_attributes( 'link', $settings['link'] );
	$shelfgridps_title = '<a ' . $block->get_render_attribute_string( 'link' ) . '>' . $shelfgridps_title . '</a>';
}

printf( '<%1$s class="shelfgrid-ps-heading__title">%2$s</%1$s>', esc_html( $shelfgridps_tag ), $shelfgridps_title ); // phpcs:ignore WordPress.Security.EscapeOutput -- kses'd above.
