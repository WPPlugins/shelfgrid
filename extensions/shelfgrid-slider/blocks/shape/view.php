<?php
/**
 * Slider Shape template.
 *
 * @var array                         $settings
 * @var \SHELFGRID_PS\Blocks\Shape_Block   $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgridps_svg    = \SHELFGRID_PS\Blocks\Shape_Block::clean_svg( $settings['svg'] ?? '' );
$shelfgridps_magnet = (float) ( $settings['magnet'] ?? 0 );
$shelfgridps_orbit  = max( 0, (float) ( $settings['orbit'] ?? 0 ) );

printf(
	'<div class="shelfgrid-ps-shape__inner"%s%s aria-hidden="true">%s</div>',
	$shelfgridps_magnet ? ' data-shelfgrid-magnet="' . esc_attr( $shelfgridps_magnet ) . '"' : '',
	$shelfgridps_orbit ? ' data-shelfgrid-orbit="' . esc_attr( $shelfgridps_orbit ) . '"' : '',
	$shelfgridps_svg // phpcs:ignore WordPress.Security.EscapeOutput -- cleaned in clean_svg().
);
