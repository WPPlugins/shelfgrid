<?php
/**
 *   <div class="shelfgrid-pf shelfgrid-pf--price" data-sgpf="price" data-min="0" data-max="500">
 *     …box…
 *       <div class="shelfgrid-pf__range shelfgrid-d-flex">
 *         <div class="shelfgrid-pf__track"><div class="shelfgrid-pf__fill" style="left:0%;right:0%"></div></div>
 *         <input type="range" class="shelfgrid-pf__handle" data-end="min"><input type="range" class="shelfgrid-pf__handle" data-end="max">
 *       </div>
 *       <div class="shelfgrid-pf__price-inputs shelfgrid-d-flex"><input type="number" class="shelfgrid-pf__num" data-end="min"><span>–</span><input … data-end="max"></div>
 *       <div class="shelfgrid-pf__price-label">$0 – $500</div>
 *
 * The fill's left / right are the handle positions (data), set again by product-filters.js.
 *
 * @var array                               $settings
 * @var \SHELFGRID\Blocks\Filter_Price_Block $block
 * @package SHELFGRID_PF
 */

use SHELFGRID_PF\Frontend;
use SHELFGRID_PF\Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_range = (array) ( Query::meta()['price'] ?? [] );
$shelfgrid_lo    = (float) floor( (float) ( $shelfgrid_range['min'] ?? 0 ) );
$shelfgrid_hi    = (float) ceil( (float) ( $shelfgrid_range['max'] ?? 0 ) );
if ( $shelfgrid_hi <= $shelfgrid_lo ) {
	$shelfgrid_hi = $shelfgrid_lo + 100;
}
$shelfgrid_state = Frontend::state();
$shelfgrid_min   = isset( $shelfgrid_state['min'] ) && is_numeric( $shelfgrid_state['min'] ) ? max( $shelfgrid_lo, (float) $shelfgrid_state['min'] ) : $shelfgrid_lo;
$shelfgrid_max   = isset( $shelfgrid_state['max'] ) && is_numeric( $shelfgrid_state['max'] ) ? min( $shelfgrid_hi, (float) $shelfgrid_state['max'] ) : $shelfgrid_hi;
$shelfgrid_step  = max( 1, (int) $settings['step'] );
$shelfgrid_pct   = static function ( $v ) use ( $shelfgrid_lo, $shelfgrid_hi ) {
	return round( ( $v - $shelfgrid_lo ) / ( $shelfgrid_hi - $shelfgrid_lo ) * 100, 2 );
};

echo $block->open_box( $settings, 'price', [ 'min' => $shelfgrid_lo, 'max' => $shelfgrid_hi ], __( 'Price', 'shelfgrid' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
?>
<div class="shelfgrid-pf__range shelfgrid-d-flex">
	<div class="shelfgrid-pf__track"><div class="shelfgrid-pf__fill" style="left:<?php echo esc_attr( $shelfgrid_pct( $shelfgrid_min ) ); ?>%;right:<?php echo esc_attr( 100 - $shelfgrid_pct( $shelfgrid_max ) ); ?>%"></div></div>
	<input type="range" class="shelfgrid-pf__handle" data-end="min" min="<?php echo esc_attr( $shelfgrid_lo ); ?>" max="<?php echo esc_attr( $shelfgrid_hi ); ?>" step="<?php echo esc_attr( $shelfgrid_step ); ?>" value="<?php echo esc_attr( $shelfgrid_min ); ?>" aria-label="<?php esc_attr_e( 'Minimum price', 'shelfgrid' ); ?>">
	<input type="range" class="shelfgrid-pf__handle" data-end="max" min="<?php echo esc_attr( $shelfgrid_lo ); ?>" max="<?php echo esc_attr( $shelfgrid_hi ); ?>" step="<?php echo esc_attr( $shelfgrid_step ); ?>" value="<?php echo esc_attr( $shelfgrid_max ); ?>" aria-label="<?php esc_attr_e( 'Maximum price', 'shelfgrid' ); ?>">
</div>
<?php if ( 'yes' === $settings['show_inputs'] ) : ?>
	<div class="shelfgrid-pf__price-inputs shelfgrid-d-flex">
		<input type="number" class="shelfgrid-pf__num" data-end="min" min="<?php echo esc_attr( $shelfgrid_lo ); ?>" max="<?php echo esc_attr( $shelfgrid_hi ); ?>" step="<?php echo esc_attr( $shelfgrid_step ); ?>" value="<?php echo esc_attr( $shelfgrid_min ); ?>" inputmode="numeric" aria-label="<?php esc_attr_e( 'Minimum price', 'shelfgrid' ); ?>">
		<span class="shelfgrid-pf__dash" aria-hidden="true">–</span>
		<input type="number" class="shelfgrid-pf__num" data-end="max" min="<?php echo esc_attr( $shelfgrid_lo ); ?>" max="<?php echo esc_attr( $shelfgrid_hi ); ?>" step="<?php echo esc_attr( $shelfgrid_step ); ?>" value="<?php echo esc_attr( $shelfgrid_max ); ?>" inputmode="numeric" aria-label="<?php esc_attr_e( 'Maximum price', 'shelfgrid' ); ?>">
	</div>
<?php endif; ?>
<?php if ( 'yes' === $settings['show_label'] ) : ?>
	<div class="shelfgrid-pf__price-label"><?php echo esc_html( Frontend::money( $shelfgrid_min ) . ' – ' . Frontend::money( $shelfgrid_max ) ); ?></div>
<?php endif; ?>
<?php
echo $block->close_box(); // phpcs:ignore WordPress.Security.EscapeOutput
