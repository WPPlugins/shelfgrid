<?php
/**
 *   <div class="shelfgrid-gb shelfgrid-inline-product">                 (wrapper)
 *     <div class="shelfgrid-ip shelfgrid-d-flex">
 *       <a|span class="shelfgrid-ip__media"><img></a|span>
 *       <div class="shelfgrid-ip__body shelfgrid-d-flex">
 *         <a|tag class="shelfgrid-ip__title">Name</a|tag>
 *         <span class="shelfgrid-ip__price">price html</span>
 *       </div>
 *       <a|span class="shelfgrid-ip__btn"><span class="shelfgrid-ip__icon">svg</span><span class="shelfgrid-ip__btn-text">Shop now</span></a|span>
 *     </div>
 *   </div>
 *
 * @var array                                      $settings
 * @var \SHELFGRID\Blocks\Inline_Product_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_d   = $block->product_data( $settings );
$shelfgrid_url = $shelfgrid_d['url'] ? esc_url( $shelfgrid_d['url'] ) : '';
$shelfgrid_tag = in_array( $settings['title_tag'], [ 'h3', 'h4', 'h5', 'h6', 'p', 'span', 'div' ], true ) ? $settings['title_tag'] : 'span';
$shelfgrid_btn = trim( (string) $settings['button_text'] );

echo '<div class="shelfgrid-ip shelfgrid-d-flex">';

if ( 'yes' === $settings['show_image'] && $shelfgrid_d['image'] ) {
	// Same target as the title: kept out of the tab order and the reading order.
	echo $shelfgrid_url
		? '<a class="shelfgrid-ip__media" href="' . $shelfgrid_url . '" tabindex="-1" aria-hidden="true">' . $shelfgrid_d['image'] . '</a>' // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup, escaped URL.
		: '<span class="shelfgrid-ip__media">' . $shelfgrid_d['image'] . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
}

echo '<div class="shelfgrid-ip__body shelfgrid-d-flex">';
if ( '' !== $shelfgrid_d['title'] ) {
	$shelfgrid_title = esc_html( $shelfgrid_d['title'] );
	if ( $shelfgrid_url ) {
		$shelfgrid_title = '<a class="shelfgrid-ip__title" href="' . $shelfgrid_url . '">' . $shelfgrid_title . '</a>';
		printf( '<%1$s class="shelfgrid-ip__name">%2$s</%1$s>', esc_html( $shelfgrid_tag ), $shelfgrid_title ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	} else {
		printf( '<%1$s class="shelfgrid-ip__name shelfgrid-ip__title">%2$s</%1$s>', esc_html( $shelfgrid_tag ), $shelfgrid_title ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	}
}
if ( 'yes' === $settings['show_price'] && '' !== $shelfgrid_d['price'] ) {
	echo '<span class="shelfgrid-ip__price shelfgrid-d-flex">' . wp_kses_post( $shelfgrid_d['price'] ) . '</span>';
}
echo '</div>';

$shelfgrid_icon = $block->get_icon_html( (array) $settings['button_icon'] );
if ( '' !== $shelfgrid_btn || $shelfgrid_icon ) {
	$shelfgrid_inner = ( $shelfgrid_icon ? '<span class="shelfgrid-ip__icon shelfgrid-d-inline-flex" aria-hidden="true">' . $shelfgrid_icon . '</span>' : '' )
		. ( '' !== $shelfgrid_btn ? '<span class="shelfgrid-ip__btn-text">' . esc_html( $shelfgrid_btn ) . '</span>' : '' );
	// Icon-only: the link still needs a name.
	/* translators: %s: product name. */
	$shelfgrid_label = '' === $shelfgrid_btn ? ' aria-label="' . esc_attr( sprintf( __( 'View %s', 'shelfgrid' ), $shelfgrid_d['title'] ) ) . '"' : '';
	echo $shelfgrid_url
		? '<a class="shelfgrid-ip__btn shelfgrid-d-inline-flex" href="' . $shelfgrid_url . '"' . $shelfgrid_label . '>' . $shelfgrid_inner . '</a>' // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above, kses'd SVG.
		: '<span class="shelfgrid-ip__btn shelfgrid-d-inline-flex">' . $shelfgrid_inner . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above, kses'd SVG.
}

echo '</div>';
