<?php
/**
 * Icon Box template (ported from Webangon Block's Info Box):
 *
 *   <div class="shelfgrid-icon-box">                                     (wrapper)
 *     <div|a class="shelfgrid-icon-box__inner shelfgrid-d-flex">
 *       <div class="shelfgrid-icon-box__media"><span|a class="shelfgrid-icon-box__icon shelfgrid-d-inline-flex">svg | img</span|a></div>
 *       <div class="shelfgrid-icon-box__content shelfgrid-d-flex">
 *         <h3 class="shelfgrid-icon-box__title">[<a>]Title[</a>]</h3>
 *         <p class="shelfgrid-icon-box__text">…</p>
 *         <a|span class="shelfgrid-icon-box__link">Learn more</a|span>
 *       </div>
 *     </div|a>
 *   </div>
 *
 * Link Applies To: "text" = only the link text (default), "title" = title + icon
 * (+ link text), "box" = the inner box is the <a>, so nothing inside may be a link.
 *
 * @var array                                 $settings
 * @var \SHELFGRID\Blocks\Icon_Box_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_tag      = in_array( $settings['title_tag'], [ 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' ], true ) ? $settings['title_tag'] : 'h3';
$shelfgrid_has_link = ! empty( $settings['link']['url'] );
$shelfgrid_box_link = $block->links_box();
$shelfgrid_title_ln = $shelfgrid_has_link && ! $shelfgrid_box_link && 'title' === $settings['link_to'];

$block->add_render_attribute( 'inner', 'class', 'shelfgrid-icon-box__inner shelfgrid-d-flex' );
if ( $shelfgrid_box_link ) {
	$block->add_link_attributes( 'inner', (array) $settings['link'] );
}
$shelfgrid_inner_tag = $shelfgrid_box_link ? 'a' : 'div';

if ( $shelfgrid_title_ln ) {
	$block->add_link_attributes( 'title_link', (array) $settings['link'] );
	$block->add_link_attributes( 'icon_link', (array) $settings['link'] );
	$block->add_render_attribute( 'icon_link', 'class', 'shelfgrid-icon-box__icon shelfgrid-d-inline-flex' );
	$block->add_render_attribute( 'icon_link', 'tabindex', '-1' ); // Same target as the title link: one tab stop.
}

/* Icon / image. */
if ( 'image' === $settings['media_type'] ) {
	$shelfgrid_media = $block->lazy_img( $block->get_image_html( (array) $settings['image'], 'large' ), (string) $settings['lazy_load'], (int) $settings['delay'] );
} else {
	$shelfgrid_media = $block->get_icon_html( (array) $settings['icon'] );
}

echo '<' . esc_html( $shelfgrid_inner_tag ) . ' ' . $block->get_render_attribute_string( 'inner' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.

if ( $shelfgrid_media ) {
	$shelfgrid_icon_open  = $shelfgrid_title_ln ? '<a ' . $block->get_render_attribute_string( 'icon_link' ) . '>' : '<span class="shelfgrid-icon-box__icon shelfgrid-d-inline-flex">';
	$shelfgrid_icon_close = $shelfgrid_title_ln ? '</a>' : '</span>';
	echo '<div class="shelfgrid-icon-box__media">' . $shelfgrid_icon_open . $shelfgrid_media . $shelfgrid_icon_close . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup / kses'd SVG / escaped attributes.
}

echo '<div class="shelfgrid-icon-box__content shelfgrid-d-flex">';

if ( '' !== $settings['title'] ) {
	$shelfgrid_title = wp_kses( $settings['title'], [ 'br' => [] ] ); // Line breaks are the only markup kept.
	if ( $shelfgrid_title_ln ) {
		$shelfgrid_title = '<a ' . $block->get_render_attribute_string( 'title_link' ) . '>' . $shelfgrid_title . '</a>';
	}
	printf( '<%1$s class="shelfgrid-icon-box__title">%2$s</%1$s>', esc_html( $shelfgrid_tag ), $shelfgrid_title ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
}

if ( '' !== $settings['description'] ) {
	echo '<p class="shelfgrid-icon-box__text">' . wp_kses_post( $settings['description'] ) . '</p>';
}

if ( '' !== $settings['link_text'] && $shelfgrid_has_link ) {
	$block->add_render_attribute( 'link', 'class', 'shelfgrid-icon-box__link shelfgrid-d-inline-block' );
	if ( $shelfgrid_box_link ) {
		// The whole box is already the link; a nested <a> would be invalid HTML.
		echo '<span ' . $block->get_render_attribute_string( 'link' ) . '>' . esc_html( $settings['link_text'] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
	} else {
		$block->add_link_attributes( 'link', (array) $settings['link'] );
		echo '<a ' . $block->get_render_attribute_string( 'link' ) . '>' . esc_html( $settings['link_text'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
	}
}

echo '</div></' . esc_html( $shelfgrid_inner_tag ) . '>';
