<?php
/**
 *   <div class="shelfgrid-pf shelfgrid-pf--active" data-sgpf="active" data-clear="Clear all" data-labels='{"search":"Search: %s",…}' [hidden]>
 *     …box…
 *       <div class="shelfgrid-pf__chips shelfgrid-d-flex">
 *         <button type="button" class="shelfgrid-pf__chip shelfgrid-d-inline-flex" data-remove='{"color":""}'>Colour: Black<svg/></button>
 *         <button type="button" class="shelfgrid-pf__clear shelfgrid-d-inline-block" data-clear>Clear all</button>
 *
 * @var array                                $settings
 * @var \SHELFGRID\Blocks\Filter_Active_Block $block
 * @package SHELFGRID_PF
 */

use SHELFGRID_PF\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_preview = \SHELFGRID_BC\Plugin::is_editor_preview();
$shelfgrid_labels  = $block::labels( $settings );
$shelfgrid_chips   = Frontend::chips( $shelfgrid_labels );
if ( ! $shelfgrid_chips && $shelfgrid_preview ) {
	$shelfgrid_chips = [
		[ 'Colour: Black', [] ],
		[ $shelfgrid_labels['price'] . ': ' . Frontend::money( 10 ) . ' – ' . Frontend::money( 50 ), [] ],
		[ $shelfgrid_labels['stock'], [] ],
	];
}
$shelfgrid_clear = trim( (string) $settings['clear_text'] );
$shelfgrid_x     = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg>';

$shelfgrid_html = '';
foreach ( $shelfgrid_chips as [ $shelfgrid_label, $shelfgrid_patch ] ) {
	$shelfgrid_html .= '<button type="button" class="shelfgrid-pf__chip shelfgrid-d-inline-flex" data-remove="' . esc_attr( wp_json_encode( (object) $shelfgrid_patch ) ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: filter */ __( 'Remove %s', 'shelfgrid' ), $shelfgrid_label ) ) . '">' . esc_html( $shelfgrid_label ) . $shelfgrid_x . '</button>';
}
if ( '' !== $shelfgrid_clear && $shelfgrid_chips ) {
	$shelfgrid_html .= '<button type="button" class="shelfgrid-pf__clear shelfgrid-d-inline-block" data-clear>' . esc_html( $shelfgrid_clear ) . '</button>';
}

$shelfgrid_open = $block->open_box( $settings, 'active', [ 'clear' => $shelfgrid_clear, 'labels' => wp_json_encode( $shelfgrid_labels ) ], __( 'Active Filters', 'shelfgrid' ) );
if ( ! $shelfgrid_chips ) {
	$shelfgrid_open = preg_replace( '/^<div /', '<div hidden ', $shelfgrid_open );
}
echo $shelfgrid_open; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
echo '<div class="shelfgrid-pf__chips shelfgrid-d-flex">' . $shelfgrid_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
echo $block->close_box(); // phpcs:ignore WordPress.Security.EscapeOutput
