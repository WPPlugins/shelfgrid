<?php
/**
 * ShelfGrid Full Width: the theme's header and footer around the post content,
 * with no title, sidebar or content-width box in between.
 *
 * Classic themes use get_header() / get_footer(); block themes get their
 * `header` and `footer` template parts inside .wp-site-blocks.
 *
 * Override by copying to <theme>/shelfgrid/page-templates/full-width.php.
 *
 * @package SHELFGRID_Block_Controls
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgridbc_module = \SHELFGRID_BC\Plugin::instance()->get_module( 'page-templates' );

if ( ! wp_is_block_theme() ) {
	get_header();

	do_action( 'shelfgrid_bc/page_templates/full_width/before_content' );

	echo '<main id="content" class="shelfgrid-page-template__content">';
	$shelfgridbc_module->print_content();
	echo '</main>';

	do_action( 'shelfgrid_bc/page_templates/full_width/after_content' );

	get_footer();
	return;
}

// Block theme: render everything before wp_head() so block styles land in
// <head>, as core's template-canvas.php does.
$shelfgridbc_header  = $shelfgridbc_module->get_block_template_part( 'header' );
$shelfgridbc_content = $shelfgridbc_module->get_content();
$shelfgridbc_footer  = $shelfgridbc_module->get_block_template_part( 'footer' );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
<?php
echo $shelfgridbc_header; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered template part.

do_action( 'shelfgrid_bc/page_templates/full_width/before_content' );

echo '<main id="content" class="shelfgrid-page-template__content">';
echo $shelfgridbc_content; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered post content.
echo '</main>';

do_action( 'shelfgrid_bc/page_templates/full_width/after_content' );

echo $shelfgridbc_footer; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered template part.
?>
</div>
<?php wp_footer(); ?>
</body>
</html>
