<?php
/**
 * Stands in for WooCommerce's lost password screens when a design is assigned to "Lost & Reset
 * Password" (Account_Designs::swap_account_content()): myaccount/form-lost-password.php,
 * lost-password-confirmation.php and form-reset-password.php. WooCommerce still decides which
 * screen shows; the design's Account Lost Password block prints it, reading the screen as the
 * endpoint value and the reset key / login from Account_Designs::template_args().
 *
 * Inside wc_get_template(): $template_name and $args are WooCommerce's.
 *
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_design = \SHELFGRID\Account_Designs::design_for( \SHELFGRID\Account_Designs::LOST );
if ( $shelfgrid_design ) {
	$shelfgrid_screen = \SHELFGRID\Account_Designs::LOST_TEMPLATES[ $template_name ] ?? 'request';
	echo \SHELFGRID\Account_Designs::render( $shelfgrid_design, \SHELFGRID\Account_Designs::LOST, $shelfgrid_screen, isset( $args ) ? (array) $args : [] ); // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks.
}
