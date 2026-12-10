<?php
/**
 * Stands in for WooCommerce's myaccount/form-login.php when a design is assigned to
 * "Login & Register (logged out)" (Account_Designs::swap_account_content()). The design's
 * Account Login block prints the forms with WooCommerce's field names, nonces and hooks.
 *
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_design = \SHELFGRID\Account_Designs::design_for( \SHELFGRID\Account_Designs::LOGIN );
if ( $shelfgrid_design ) {
	echo \SHELFGRID\Account_Designs::render( $shelfgrid_design, \SHELFGRID\Account_Designs::LOGIN ); // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks.
}
