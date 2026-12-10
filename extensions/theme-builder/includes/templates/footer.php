<?php
/**
 * Theme Builder footer: replaces the theme's footer.php (see Theme_Builder::replace_footer()).
 *
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<footer class="shelfgrid-tb-location shelfgrid-tb-footer">
	<?php echo \SHELFGRID\Theme_Builder\Theme_Builder::instance()->get_location( 'footer' ); // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks. ?>
</footer>
<?php wp_footer(); ?>
</body>
</html>
