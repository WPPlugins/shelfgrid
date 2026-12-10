<?php
/**
 * ShelfGrid Canvas: a blank page with no theme header, footer, title or sidebar.
 * Only wp_head(), the post content and wp_footer() are printed.
 *
 * Override by copying to <theme>/shelfgrid/page-templates/canvas.php.
 *
 * @package SHELFGRID_Block_Controls
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgridbc_module = \SHELFGRID_BC\Plugin::instance()->get_module( 'page-templates' );

// Block themes render before wp_head() so block styles land in <head>, as
// core's template-canvas.php does.
$shelfgridbc_content = wp_is_block_theme() ? $shelfgridbc_module->get_content() : null;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
	<?php if ( ! current_theme_supports( 'title-tag' ) ) : ?>
		<title><?php echo esc_html( wp_get_document_title() ); ?></title>
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php
wp_body_open();

do_action( 'shelfgrid_bc/page_templates/canvas/before_content' );

echo '<main id="content" class="shelfgrid-page-template__content">';
if ( null === $shelfgridbc_content ) {
	$shelfgridbc_module->print_content();
} else {
	echo $shelfgridbc_content; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered post content.
}
echo '</main>';

do_action( 'shelfgrid_bc/page_templates/canvas/after_content' );

wp_footer();
?>
</body>
</html>
