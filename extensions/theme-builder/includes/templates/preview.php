<?php
/**
 * A Theme Builder template viewed on its own (its permalink / Preview): just the
 * template, no theme header or footer.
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
	<meta name="robots" content="noindex, nofollow">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'shelfgrid-tb-preview' ); ?>>
<?php
wp_body_open();
echo \SHELFGRID\Theme_Builder\Theme_Builder::instance()->get_location( 'preview' ); // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks.
wp_footer();
?>
</body>
</html>
