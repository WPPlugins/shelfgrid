<?php
/**
 *   <div class="shelfgrid-pf shelfgrid-pf--toggle" data-sgpf="toggle" data-key="stock">
 *     …box…
 *       <label class="shelfgrid-pf__toggle shelfgrid-d-flex"><input type="checkbox" class="shelfgrid-pf__input"><span class="shelfgrid-pf__switch"></span>
 *         <span class="shelfgrid-pf__name">In stock only</span></label>
 *
 * @var array                                $settings
 * @var \SHELFGRID\Blocks\Filter_Toggle_Block $block
 * @package SHELFGRID_PF
 */

use SHELFGRID_PF\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_key   = 'sale' === $settings['filter'] ? 'sale' : 'stock';
$shelfgrid_label = trim( (string) $settings['label'] );
if ( '' === $shelfgrid_label ) {
	$shelfgrid_label = 'sale' === $shelfgrid_key ? __( 'On sale', 'shelfgrid' ) : __( 'In stock only', 'shelfgrid' );
}
$shelfgrid_on   = ! empty( Frontend::state()[ $shelfgrid_key ] );
$shelfgrid_mark = 'checkbox' === $settings['style'] ? 'shelfgrid-pf__mark' : 'shelfgrid-pf__switch';

echo $block->open_box( $settings, 'toggle', [ 'key' => $shelfgrid_key ], 'sale' === $shelfgrid_key ? __( 'Offers', 'shelfgrid' ) : __( 'Availability', 'shelfgrid' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
printf(
	'<label class="shelfgrid-pf__toggle shelfgrid-d-flex"><input type="checkbox" class="shelfgrid-pf__input"%1$s><span class="%2$s" aria-hidden="true"></span><span class="shelfgrid-pf__name">%3$s</span></label>',
	checked( $shelfgrid_on, true, false ),
	esc_attr( $shelfgrid_mark ),
	esc_html( $shelfgrid_label )
);
echo $block->close_box(); // phpcs:ignore WordPress.Security.EscapeOutput
