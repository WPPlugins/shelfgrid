<?php
/**
 * Button template.
 *
 * @var array                                       $settings
 * @var \SHELFGRID\Blocks\Button_Block   $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$block->add_render_attribute( 'button', 'class', 'shelfgrid-button__link shelfgrid-d-inline-flex' );
if ( ! empty( $settings['link']['url'] ) ) {
	$block->add_link_attributes( 'button', $settings['link'] );
	$shelfgrid_tag = 'a';
} else {
	$block->add_render_attribute( 'button', 'role', 'button' );
	$shelfgrid_tag = 'span';
}

// Icon from the picker (inline SVG, 1em, currentColor). Icon Position flips the order with flex-direction.
$shelfgrid_icon = $block->get_icon_html( (array) $settings['selected_icon'] );

printf(
	'<%1$s %2$s>%3$s<span class="shelfgrid-button__text">%4$s</span></%1$s>',
	$shelfgrid_tag, // phpcs:ignore WordPress.Security.EscapeOutput -- fixed value.
	$block->get_render_attribute_string( 'button' ), // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
	$shelfgrid_icon ? '<span class="shelfgrid-button__icon shelfgrid-d-inline-flex">' . $shelfgrid_icon . '</span>' : '', // phpcs:ignore WordPress.Security.EscapeOutput -- kses'd SVG.
	esc_html( $settings['text'] )
);
