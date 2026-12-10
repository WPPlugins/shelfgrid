<?php
/**
 * Theme Builder header: replaces the theme's header.php (see Theme_Builder::replace_header()).
 *
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="shelfgrid-tb-location shelfgrid-tb-header">
	<?php echo \SHELFGRID\Theme_Builder\Theme_Builder::instance()->get_location( 'header' ); // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks. ?>
</header>
