<?php
/**
 * Source website: none recorded (modelled on Elementor's Icon List widget, no reference site)
 *
 * Icon List template (Elementor Icon List structure):
 *
 *   <div class="shelfgrid-icon-list shelfgrid-il--layout-… shelfgrid-il--link-…">   (wrapper, printed by render_block)
 *     <ul class="shelfgrid-icon-list__items shelfgrid-d-flex">
 *       <li class="shelfgrid-icon-list__item shelfgrid-d-flex shelfgrid-repeater-item-{_id}">
 *         [<a>]<span class="shelfgrid-icon-list__icon shelfgrid-d-inline-flex"><svg/></span><span class="shelfgrid-icon-list__text">…</span>[</a>]
 *       </li>
 *     </ul>
 *   </div>
 *
 * "Apply Link On: Inline" only changes the link's box (CSS), not the markup.
 *
 * @var array                                         $settings
 * @var \SHELFGRID\Blocks\Icon_List_Block  $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_items = array_filter( (array) $settings['icon_list'], 'is_array' );
if ( ! $shelfgrid_items ) {
	return;
}

echo '<ul class="shelfgrid-icon-list__items shelfgrid-d-flex">';
foreach ( $shelfgrid_items as $shelfgrid_n => $shelfgrid_item ) {
	$shelfgrid_icon = $block->get_icon_html( (array) ( $shelfgrid_item['selected_icon'] ?? [] ) );
	$shelfgrid_body = ( $shelfgrid_icon ? '<span class="shelfgrid-icon-list__icon shelfgrid-d-inline-flex">' . $shelfgrid_icon . '</span>' : '' )
		. '<span class="shelfgrid-icon-list__text">' . wp_kses_post( (string) ( $shelfgrid_item['text'] ?? '' ) ) . '</span>';

	$shelfgrid_link = (array) ( $shelfgrid_item['link'] ?? [] );
	if ( ! empty( $shelfgrid_link['url'] ) ) {
		$shelfgrid_attr = 'link_' . $shelfgrid_n;
		$block->add_link_attributes( $shelfgrid_attr, $shelfgrid_link );
		$block->add_render_attribute( $shelfgrid_attr, 'class', 'shelfgrid-icon-list__link shelfgrid-d-flex' );
		$shelfgrid_body = '<a ' . $block->get_render_attribute_string( $shelfgrid_attr ) . '>' . $shelfgrid_body . '</a>';
	}

	printf(
		'<li class="shelfgrid-icon-list__item shelfgrid-d-flex %s">%s</li>',
		esc_attr( $block->get_repeater_item_class( $shelfgrid_item ) ),
		$shelfgrid_body // phpcs:ignore WordPress.Security.EscapeOutput -- kses'd SVG / wp_kses_post / escaped attributes.
	);
}
echo '</ul>';
