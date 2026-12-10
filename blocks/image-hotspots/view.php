<?php
/**
 *   <div class="shelfgrid-gb shelfgrid-image-hotspots shelfgrid-hs--hover shelfgrid-hs--pulse-yes">   (wrapper)
 *     <div class="shelfgrid-hs__stage">
 *       <img class="shelfgrid-hs__img">
 *       <div class="shelfgrid-hs__spot shelfgrid-repeater-item-{id} is-top">       (left/top from the pin's x/y)
 *         <button class="shelfgrid-hs__dot" aria-expanded="false" aria-controls="…"><svg/></button>
 *         <div class="shelfgrid-hs__card" id="…">
 *           <a class="shelfgrid-hs__photo"><img></a>
 *           <div class="shelfgrid-hs__body"><a class="shelfgrid-hs__title"/><span class="shelfgrid-hs__note"/><span class="shelfgrid-hs__price"/><a class="shelfgrid-hs__more"/></div>
 *         </div>
 *       </div>
 *     </div>
 *   </div>
 *
 * @var array                                      $settings
 * @var \SHELFGRID\Blocks\Image_Hotspots_Block $block
 * @package SHELFGRID
 */

use SHELFGRID\Blocks\Image_Hotspots_Block;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

wp_enqueue_script( Image_Hotspots_Block::SCRIPT );

$shelfgrid_icon = $block->get_icon_html( (array) $settings['icon'] );
$shelfgrid_more = trim( (string) $settings['link_text'] );

echo '<div class="shelfgrid-hs__stage">';
echo $block->get_image_html( (array) $settings['image'], (string) ( $settings['image_size'] ?: 'large' ), [ 'class' => 'shelfgrid-hs__img', 'loading' => 'lazy' ] ); // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.

foreach ( (array) $settings['hotspots'] as $shelfgrid_i => $shelfgrid_item ) {
	$shelfgrid_item = (array) $shelfgrid_item;
	$shelfgrid_pin  = $block->pin_data( $shelfgrid_item );
	$shelfgrid_id   = 'shelfgrid-hs-' . wp_unique_id() . '-' . sanitize_html_class( (string) ( $shelfgrid_item['_id'] ?? $shelfgrid_i ) );
	$shelfgrid_side = (string) ( $shelfgrid_item['placement'] ?? '' );
	$shelfgrid_side = in_array( $shelfgrid_side, [ 'top', 'bottom', 'left', 'right' ], true ) ? $shelfgrid_side : 'top';
	$shelfgrid_url  = $shelfgrid_pin['url'] ? esc_url( $shelfgrid_pin['url'] ) : '';
	$shelfgrid_tag  = static function ( $class, $inner ) use ( $shelfgrid_url ) {
		return $shelfgrid_url ? '<a class="' . $class . '" href="' . $shelfgrid_url . '">' . $inner . '</a>' : '<span class="' . $class . '">' . $inner . '</span>';
	};

	printf(
		'<div class="shelfgrid-hs__spot %s is-%s">',
		esc_attr( $block->get_repeater_item_class( $shelfgrid_item ) ),
		esc_attr( $shelfgrid_side )
	);
	printf(
		'<button type="button" class="shelfgrid-hs__dot shelfgrid-d-inline-flex" aria-expanded="false" aria-controls="%s" aria-label="%s">%s</button>',
		esc_attr( $shelfgrid_id ),
		/* translators: %s: product or pin title. */
		esc_attr( sprintf( __( 'Show %s', 'shelfgrid' ), $shelfgrid_pin['title'] ? $shelfgrid_pin['title'] : __( 'details', 'shelfgrid' ) ) ),
		$shelfgrid_icon // phpcs:ignore WordPress.Security.EscapeOutput -- kses'd SVG.
	);
	echo '<div class="shelfgrid-hs__card" id="' . esc_attr( $shelfgrid_id ) . '">';
	if ( 'yes' === $settings['show_image'] && $shelfgrid_pin['photo'] ) {
		echo $shelfgrid_tag( 'shelfgrid-hs__photo', $shelfgrid_pin['photo'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
	}
	echo '<div class="shelfgrid-hs__body">';
	if ( $shelfgrid_pin['title'] ) {
		echo $shelfgrid_tag( 'shelfgrid-hs__title', esc_html( $shelfgrid_pin['title'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
	}
	if ( $shelfgrid_pin['note'] ) {
		echo '<span class="shelfgrid-hs__note">' . esc_html( $shelfgrid_pin['note'] ) . '</span>';
	}
	if ( 'yes' === $settings['show_price'] && $shelfgrid_pin['price'] ) {
		echo '<span class="shelfgrid-hs__price">' . wp_kses_post( $shelfgrid_pin['price'] ) . '</span>';
	}
	if ( $shelfgrid_more && $shelfgrid_url ) {
		echo '<a class="shelfgrid-hs__more" href="' . $shelfgrid_url . '">' . esc_html( $shelfgrid_more ) . ' <span aria-hidden="true">&rarr;</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	}
	echo '</div></div></div>';
}
echo '</div>';
