<?php
/**
 * Slider Social template.
 *
 *   <div class="shelfgrid-ps-social …">            (wrapper, printed by render_block)
 *     <span class="shelfgrid-ps-social__caption shelfgrid-d-inline-flex">Follow us</span>
 *     <ul class="shelfgrid-ps-social__list shelfgrid-d-flex">
 *       <li><a class="shelfgrid-ps-social__link shelfgrid-d-inline-flex" aria-label="Facebook" data-tip="Facebook"><svg/>[<span label>]</a></li> …
 *     </ul>
 *   </div>
 *
 * @var array                         $settings
 * @var \SHELFGRID_PS\Blocks\Social_Block  $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgridps_items = is_array( $settings['items'] ) ? $settings['items'] : [];
if ( ! $shelfgridps_items ) {
	return;
}

$shelfgridps_labels = 'yes' === $settings['show_labels'];
$shelfgridps_tips   = ! $shelfgridps_labels && 'yes' === $settings['tooltips'];

if ( '' !== trim( (string) $settings['caption'] ) ) {
	echo '<span class="shelfgrid-ps-social__caption shelfgrid-d-inline-flex">' . esc_html( $settings['caption'] ) . '</span>';
}

echo '<ul class="shelfgrid-ps-social__list shelfgrid-d-flex">';
foreach ( $shelfgridps_items as $shelfgridps_i => $shelfgridps_item ) {
	$shelfgridps_icon  = is_array( $shelfgridps_item['icon'] ?? null ) ? $block->get_icon_html( $shelfgridps_item['icon'] ) : '';
	$shelfgridps_label = trim( (string) ( $shelfgridps_item['label'] ?? '' ) );
	if ( '' === $shelfgridps_icon && '' === $shelfgridps_label ) {
		continue;
	}
	$shelfgridps_key = 'soc' . $shelfgridps_i;
	$block->add_render_attribute( $shelfgridps_key, 'class', 'shelfgrid-ps-social__link shelfgrid-d-inline-flex' );
	$shelfgridps_link = is_array( $shelfgridps_item['link'] ?? null ) ? $shelfgridps_item['link'] : [];
	if ( ! empty( $shelfgridps_link['url'] ) ) {
		$block->add_link_attributes( $shelfgridps_key, $shelfgridps_link );
		$shelfgridps_tag = 'a';
	} else {
		$shelfgridps_tag = 'span';
	}
	if ( '' !== $shelfgridps_label && ! $shelfgridps_labels ) {
		$block->add_render_attribute( $shelfgridps_key, 'aria-label', $shelfgridps_label );
	}
	if ( $shelfgridps_tips && '' !== $shelfgridps_label ) {
		$block->add_render_attribute( $shelfgridps_key, 'data-tip', $shelfgridps_label );
	}

	printf(
		'<li class="shelfgrid-ps-social__item %1$s"><%2$s %3$s>%4$s%5$s</%2$s></li>',
		esc_attr( $block->get_repeater_item_class( $shelfgridps_item ) ),
		$shelfgridps_tag, // phpcs:ignore WordPress.Security.EscapeOutput -- fixed value.
		$block->get_render_attribute_string( $shelfgridps_key ), // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		$shelfgridps_icon ? '<span class="shelfgrid-ps-social__icon shelfgrid-d-inline-flex">' . $shelfgridps_icon . '</span>' : '', // phpcs:ignore WordPress.Security.EscapeOutput -- kses'd SVG.
		$shelfgridps_labels && '' !== $shelfgridps_label ? '<span class="shelfgrid-ps-social__label">' . esc_html( $shelfgridps_label ) . '</span>' : ''
	);
}
echo '</ul>';
