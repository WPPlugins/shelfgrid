<?php
/**
 * Stands in for WooCommerce's myaccount/form-reset-password.php when the visitor came from the
 * new account email's "set your password" link (lost-password?action=newaccount) and a design is
 * assigned to "Set Password (new account)" (Account_Designs::swap_account_content()). The
 * design's Account Set Password block prints the form with WooCommerce's reset key / login.
 *
 * Inside wc_get_template(): $args is WooCommerce's (key, login).
 *
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_design = \SHELFGRID\Account_Designs::design_for( \SHELFGRID\Account_Designs::SET );
if ( $shelfgrid_design ) {
	echo \SHELFGRID\Account_Designs::render( $shelfgrid_design, \SHELFGRID\Account_Designs::SET, 'set', isset( $args ) ? (array) $args : [] ); // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks.
}
