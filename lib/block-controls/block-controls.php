<?php
/**
 * Block Controls framework, bundled with ShelfGrid.
 *
 * Every identifier is prefixed
 * SHELFGRID_BC / shelfgrid_bc / shelfgrid-bc / shelfgridbc / shelfgridBC (classes,
 * constants, hooks, options, script and style handles, REST namespace) and its
 * blocks, CSS classes and variables in ShelfGrid's shelfgrid/ and shelfgrid-
 * namespaces, so it runs next to the standalone plugin without clashes.
 * Elementor-style control API for Gutenberg blocks, written entirely in PHP:
 * sections, tabs, responsive controls, group controls, repeaters and dynamic
 * {{WRAPPER}} selectors. Blocks render through a view.php template and their
 * CSS is generated statically into the uploads folder.
 *
 * Loaded by shelfgrid.php, before `after_setup_theme`.
 *
 * @package SHELFGRID_Block_Controls
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'SHELFGRID_BC_VERSION' ) ) {
	return;
}

define( 'SHELFGRID_BC_VERSION', '1.8.5' );
define( 'SHELFGRID_BC_FILE', __FILE__ );
define( 'SHELFGRID_BC_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHELFGRID_BC_URL', plugin_dir_url( __FILE__ ) );

require_once SHELFGRID_BC_PATH . 'includes/class-fonts.php';
require_once SHELFGRID_BC_PATH . 'includes/class-controls.php';
require_once SHELFGRID_BC_PATH . 'includes/class-group-controls.php';
require_once SHELFGRID_BC_PATH . 'includes/class-repeater.php';
require_once SHELFGRID_BC_PATH . 'includes/class-block-base.php';
require_once SHELFGRID_BC_PATH . 'includes/class-css-generator.php';
require_once SHELFGRID_BC_PATH . 'includes/class-kit.php';
require_once SHELFGRID_BC_PATH . 'includes/class-query.php';
require_once SHELFGRID_BC_PATH . 'includes/class-video.php';
require_once SHELFGRID_BC_PATH . 'includes/class-slideshow.php';
require_once SHELFGRID_BC_PATH . 'includes/class-shapes.php';
require_once SHELFGRID_BC_PATH . 'includes/class-module-base.php';
require_once SHELFGRID_BC_PATH . 'includes/class-modules-manager.php';
require_once SHELFGRID_BC_PATH . 'includes/class-plugin.php';

/**
 * Register the bundled blocks. Third-party blocks hook the same action:
 *
 *     add_action( 'shelfgrid_bc/register_blocks', function ( $plugin ) {
 *         require_once 'my-block/block.php';
 *         $plugin->register_block( new My_Block() );
 *     } );
 */
add_action(
	'shelfgrid_bc/register_blocks',
	function ( \SHELFGRID_BC\Plugin $plugin ) {
		require_once SHELFGRID_BC_PATH . 'blocks/container/block.php';
		$plugin->register_block( new \SHELFGRID_BC\Blocks\Container_Block() );
	}
);

\SHELFGRID_BC\Plugin::instance();
