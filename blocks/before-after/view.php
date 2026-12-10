<?php
/**
 *   <div class="shelfgrid-gb shelfgrid-before-after shelfgrid-ba--horizontal">       (wrapper)
 *     <div class="shelfgrid-ba__box" style="--shelfgrid-ba-pos:50%" data-follow>
 *       <div class="shelfgrid-ba__layer shelfgrid-ba__layer--after"><img/><span class="shelfgrid-ba__label--after"/></div>
 *       <div class="shelfgrid-ba__layer shelfgrid-ba__layer--before"><img/><span class="shelfgrid-ba__label--before"/></div>   (clipped)
 *       <div class="shelfgrid-ba__handle"><span class="shelfgrid-ba__line"/><span class="shelfgrid-ba__knob"><svg/></span></div>
 *       <input class="shelfgrid-ba__range" type="range">
 *     </div>
 *   </div>
 *
 * @var array                                     $settings
 * @var \SHELFGRID\Blocks\Before_After_Block $block
 * @package SHELFGRID
 */

use SHELFGRID\Blocks\Before_After_Block;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

wp_enqueue_script( Before_After_Block::SCRIPT );

$shelfgrid_pos  = max( 0, min( 100, (float) ( $settings['start']['size'] ?? 50 ) ) );
$shelfgrid_size = (string) ( $settings['image_size'] ?: 'large' );
$shelfgrid_vert = 'vertical' === $settings['orientation'];

$shelfgrid_layer = static function ( $side ) use ( $block, $settings, $shelfgrid_size ) {
	$img   = $block->get_image_html( (array) $settings[ $side . '_image' ], $shelfgrid_size, [ 'class' => 'shelfgrid-ba__img', 'loading' => 'lazy', 'draggable' => 'false' ] );
	$label = trim( (string) $settings[ $side . '_label' ] );
	$out   = '<div class="shelfgrid-ba__layer shelfgrid-ba__layer--' . $side . '">' . $img;
	if ( '' !== $label ) {
		$out .= '<span class="shelfgrid-ba__label shelfgrid-ba__label--' . $side . '">' . esc_html( $label ) . '</span>';
	}
	return $out . '</div>';
};

printf(
	'<div class="shelfgrid-ba__box" style="--shelfgrid-ba-pos:%s%%"%s>',
	esc_attr( $shelfgrid_pos ),
	'yes' === $settings['follow'] ? ' data-follow' : ''
);
echo $shelfgrid_layer( 'after' ) . $shelfgrid_layer( 'before' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
echo '<div class="shelfgrid-ba__handle" aria-hidden="true"><span class="shelfgrid-ba__line"></span><span class="shelfgrid-ba__knob shelfgrid-d-inline-flex">' . $block->get_icon_html( (array) $settings['icon'] ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- kses'd SVG.
printf(
	'<input class="shelfgrid-ba__range" type="range" min="0" max="100" step="0.5" value="%s" aria-label="%s"%s>',
	esc_attr( $shelfgrid_pos ),
	esc_attr( (string) $settings['range_label'] ),
	$shelfgrid_vert ? ' aria-orientation="vertical"' : ''
);
echo '</div>';
