<?php
/**
 *   <div class="shelfgrid-gb shelfgrid-mini-compare">                               (wrapper)
 *     <a class="shelfgrid-mini-compare__link shelfgrid-d-inline-flex" href="#compare" [data-shelfgrid-quick-compare]>
 *       <span class="shelfgrid-mini-compare__icon shelfgrid-d-inline-flex"><svg/>
 *         <span class="shelfgrid-mini-compare__count"><span class="shelfgrid-compare-count" data-count="2">2</span></span>
 *       </span>
 *       <span class="shelfgrid-mini-compare__text shelfgrid-d-flex"><span class="shelfgrid-mini-compare__label">Compare</span></span>
 *     </a>
 *   </div>
 *
 * The inner .shelfgrid-compare-count is set by assets/js/quick-lists.js from the shopper's list.
 *
 * @var array                                     $settings
 * @var \SHELFGRID\Blocks\Mini_Compare_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_quick = 'quick' === $settings['action'];
$shelfgrid_link  = (array) ( $settings['link'] ?? [] );
$shelfgrid_url   = $shelfgrid_quick ? '#compare' : ( ! empty( $shelfgrid_link['url'] ) ? $shelfgrid_link['url'] : '#compare' );
$shelfgrid_icon  = $block->get_icon_html( (array) $settings['icon'] );
$shelfgrid_lbl   = 'yes' === $settings['show_label'] ? trim( (string) $settings['label'] ) : '';

$block->add_render_attribute( 'link', 'class', 'shelfgrid-mini-compare__link shelfgrid-d-inline-flex' );
$block->add_render_attribute( 'link', 'href', esc_url( $shelfgrid_url ) );
$block->add_render_attribute( 'link', 'aria-label', __( 'Compare', 'shelfgrid' ) );
$block->panel_link_attributes( 'compare' );
if ( $shelfgrid_quick ) {
	$block->add_render_attribute( 'link', 'data-shelfgrid-quick-compare', '' );
	// Compare Table → Fields: quick-lists.js posts them with the product IDs.
	$block->add_render_attribute( 'link', 'data-shelfgrid-list-fields', $block->table_fields_json( $settings ) );
} else {
	if ( ! empty( $shelfgrid_link['is_external'] ) ) {
		$block->add_render_attribute( 'link', 'target', '_blank' );
	}
	if ( ! empty( $shelfgrid_link['nofollow'] ) ) {
		$block->add_render_attribute( 'link', 'rel', 'nofollow' );
	}
}

echo '<a ' . $block->get_render_attribute_string( 'link' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
echo '<span class="shelfgrid-mini-compare__icon shelfgrid-d-inline-flex">' . $shelfgrid_icon; // phpcs:ignore WordPress.Security.EscapeOutput -- kses'd SVG.
if ( 'yes' === $settings['show_count'] && class_exists( '\SHELFGRID\Quick_Compare' ) ) {
	echo '<span class="shelfgrid-mini-compare__count">' . \SHELFGRID\Quick_Compare::count_html() . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- static markup.
}
echo '</span>';
if ( '' !== $shelfgrid_lbl ) {
	echo '<span class="shelfgrid-mini-compare__text shelfgrid-d-flex"><span class="shelfgrid-mini-compare__label">' . esc_html( $shelfgrid_lbl ) . '</span></span>';
}
echo '</a>';
