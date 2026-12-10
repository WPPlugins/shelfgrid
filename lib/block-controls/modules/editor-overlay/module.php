<?php
/**
 * Editor Overlay module: Elementor-style hover affordances in the block editor.
 *
 *   Container (top level)  pink outline + tab on the top edge: Add container / Edit / Delete
 *   Container (nested)     grey dashed outline + corner handle: Edit, then Duplicate / Delete on hover
 *   Any other block        pink outline + pencil button in the top-right corner: Edit
 *
 * The hovered block and every container around it light up, like Elementor's
 * :hover chain; the selected block keeps a 2px outline. "Edit" selects the
 * block and opens its settings sidebar.
 *
 * Everything is drawn in one overlay layer on the editor canvas (no markup is
 * added to blocks), so container flex / grid layouts are untouched.
 *
 * Right-clicking a block opens Elementor's context menu (Edit, Duplicate,
 * Copy, Paste, Paste style, Reset style, Structure, Delete): context-menu.js.
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC\Modules\Editor_Overlay;

use SHELFGRID_BC\Module_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Module extends Module_Base {

	public function get_name() {
		return 'editor-overlay';
	}

	public function init() {
		add_action( 'enqueue_block_editor_assets', [ $this, 'enqueue_script' ] );
		add_action( 'enqueue_block_assets', [ $this, 'enqueue_canvas_style' ] );
	}

	public function enqueue_script() {
		wp_enqueue_script(
			'shelfgrid-bc-editor-overlay',
			$this->get_url( 'assets/overlay.js' ),
			[ 'wp-blocks', 'wp-data', 'wp-dom-ready', 'wp-i18n' ],
			SHELFGRID_BC_VERSION,
			true
		);
		wp_add_inline_script(
			'shelfgrid-bc-editor-overlay',
			'window.shelfgridBCOverlay = ' . wp_json_encode(
				[
					'container' => 'shelfgrid/container',
				]
			) . ';',
			'before'
		);

		// Right-click menu: rendered in the editor page, so its CSS loads there.
		wp_enqueue_script(
			'shelfgrid-bc-context-menu',
			$this->get_url( 'assets/context-menu.js' ),
			[ 'shelfgrid-bc-editor-overlay', 'wp-blocks', 'wp-data', 'wp-i18n' ],
			SHELFGRID_BC_VERSION,
			true
		);
		wp_enqueue_style( 'shelfgrid-bc-context-menu', $this->get_url( 'assets/context-menu.css' ), [], SHELFGRID_BC_VERSION );
	}

	/** The overlay lives inside the editor iframe, so its CSS loads there (admin only). */
	public function enqueue_canvas_style() {
		if ( is_admin() ) {
			wp_enqueue_style( 'shelfgrid-bc-editor-overlay', $this->get_url( 'assets/overlay.css' ), [], SHELFGRID_BC_VERSION );
		}
	}
}
