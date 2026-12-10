<?php
/**
 * Slider Buttons template.
 *
 * @var array                          $settings
 * @var \SHELFGRID_PS\Blocks\Buttons_Block  $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgridps_items = is_array( $settings['buttons'] ) ? $settings['buttons'] : [];
if ( ! $shelfgridps_items ) {
	return;
}

echo '<div class="shelfgrid-ps-buttons__list shelfgrid-d-flex">';
foreach ( $shelfgridps_items as $shelfgridps_i => $shelfgridps_item ) {
	$shelfgridps_key     = 'btn' . $shelfgridps_i;
	$shelfgridps_variant = in_array( $shelfgridps_item['variant'] ?? '', [ 'filled', 'outline', 'text', 'expand' ], true ) ? $shelfgridps_item['variant'] : 'filled';
	$block->add_render_attribute( $shelfgridps_key, 'class', [ 'shelfgrid-ps-btn shelfgrid-d-inline-flex', 'shelfgrid-ps-btn--' . $shelfgridps_variant, $block->get_repeater_item_class( $shelfgridps_item ) ] );

	$shelfgridps_link = is_array( $shelfgridps_item['link'] ?? null ) ? $shelfgridps_item['link'] : [];
	if ( ! empty( $shelfgridps_link['url'] ) ) {
		$block->add_link_attributes( $shelfgridps_key, $shelfgridps_link );
		$shelfgridps_tag = 'a';
	} else {
		$block->add_render_attribute( $shelfgridps_key, 'role', 'button' );
		$shelfgridps_tag = 'span';
	}

	$shelfgridps_icon = is_array( $shelfgridps_item['icon'] ?? null ) ? $block->get_icon_html( $shelfgridps_item['icon'] ) : '';
	$shelfgridps_icon = $shelfgridps_icon ? '<span class="shelfgrid-ps-btn__icon shelfgrid-d-inline-flex">' . $shelfgridps_icon . '</span>' : '';
	$shelfgridps_text = '<span class="shelfgrid-ps-btn__text">' . esc_html( (string) ( $shelfgridps_item['text'] ?? '' ) ) . '</span>';
	$shelfgridps_after = 'yes' === ( $shelfgridps_item['icon_after'] ?? 'yes' );

	printf(
		'<%1$s %2$s>%3$s</%1$s>',
		$shelfgridps_tag, // phpcs:ignore WordPress.Security.EscapeOutput -- fixed value.
		$block->get_render_attribute_string( $shelfgridps_key ), // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		$shelfgridps_after ? $shelfgridps_text . $shelfgridps_icon : $shelfgridps_icon . $shelfgridps_text // phpcs:ignore WordPress.Security.EscapeOutput -- escaped / kses'd SVG.
	);
}
echo '</div>';
