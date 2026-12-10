<?php
/**
 * Slider Text template.
 *
 * @var array                       $settings
 * @var \SHELFGRID_PS\Blocks\Text_Block  $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgridps_allowed = [
	'em'     => [],
	'strong' => [],
	'b'      => [],
	'i'      => [],
	'mark'   => [],
	'br'     => [],
	'span'   => [ 'class' => true ],
	'a'      => [ 'href' => true, 'target' => true, 'rel' => true ],
];

echo '<p class="shelfgrid-ps-text__body">' . wp_kses( (string) $settings['text'], $shelfgridps_allowed ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- kses'd.
