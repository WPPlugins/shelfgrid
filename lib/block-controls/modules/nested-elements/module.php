<?php
/**
 * Nested Elements module: Elementor's nested repeater for ShelfGrid blocks.
 *
 * Gives widgets a `Controls::NESTED_REPEATER` control whose rows ARE the
 * block's inner blocks (one `shelfgrid/nested-item` per row, each a container for
 * any blocks), plus the editor side: the repeater panel (add / duplicate /
 * reorder / rename / remove rows) and the parent + item canvases. Widgets such
 * as Tabs or Accordion extend Nested_Block_Base and add their own frontend
 * markup (view.php → $block->get_items()), CSS and JS on top.
 *
 * Ported from the standalone shelfgrid-nested-elements plugin, minus its copy of the
 * controls framework (this plugin's Block_Base / editor are reused).
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC\Modules\Nested_Elements;

use SHELFGRID_BC\Module_Base;
use SHELFGRID_BC\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-nested-block-base.php';

class Module extends Module_Base {

	const EDITOR_SCRIPT = 'shelfgrid-bc-nested-editor';
	const EDITOR_STYLE  = 'shelfgrid-bc-nested-editor';

	public function get_name() {
		return 'nested-elements';
	}

	public function init() {
		add_action( 'shelfgrid_bc/register_blocks', [ $this, 'register' ], 5 );
		add_filter( 'shelfgrid_bc/block_type_args', [ $this, 'block_type_args' ], 10, 3 );
		// The repeater panel lives in the sidebar (main document), not in the canvas iframe.
		add_action( 'enqueue_block_editor_assets', [ $this, 'enqueue_editor_style' ] );
	}

	/**
	 * Register the item block and the editor assets. The module script must run
	 * before the core editor script registers the blocks, so it becomes one of
	 * its dependencies.
	 *
	 * @param Plugin $plugin Core plugin.
	 */
	public function register( Plugin $plugin ) {
		wp_register_script(
			self::EDITOR_SCRIPT,
			$this->get_url( 'assets/editor.js' ),
			[ 'wp-hooks', 'wp-element', 'wp-data', 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-i18n' ],
			SHELFGRID_BC_VERSION,
			true
		);
		wp_register_style( self::EDITOR_STYLE, $this->get_url( 'assets/editor.css' ), [ 'wp-components' ], SHELFGRID_BC_VERSION );

		$core = wp_scripts()->query( 'shelfgrid-bc-editor', 'registered' );
		if ( $core && ! in_array( self::EDITOR_SCRIPT, $core->deps, true ) ) {
			$core->deps[] = self::EDITOR_SCRIPT;
		}

		require_once __DIR__ . '/blocks/item/block.php';
		$plugin->register_block( new Blocks\Item_Block() );
	}

	public function enqueue_editor_style() {
		wp_enqueue_style( self::EDITOR_STYLE );
	}

	/**
	 * Nesting args for register_block_type(): the parent leaves its children to
	 * view.php (skip_inner_blocks) and only accepts its row block; the row block
	 * may only live inside a nested parent.
	 *
	 * @param array                $args  Block type args.
	 * @param \SHELFGRID_BC\Block_Base $block Block.
	 * @param string               $name  Block name.
	 * @return array
	 */
	public function block_type_args( $args, $block, $name ) {
		if ( $block instanceof Nested_Block_Base ) {
			$args['skip_inner_blocks'] = true;
			$args['allowed_blocks']    = $block->get_allowed_blocks();
			$args['provides_context']  = array_merge( (array) ( $args['provides_context'] ?? [] ), $block->get_provides_context() );
			$args['editor_style_handles'][] = self::EDITOR_STYLE;
		}
		if ( Nested_Block_Base::ITEM === $name ) {
			$parents        = $this->get_parent_names();
			$args['parent'] = $parents ? $parents : [ 'shelfgrid/none' ]; // no nested widget yet: not insertable anywhere.
			$args['editor_style_handles'][] = self::EDITOR_STYLE;
		}
		return $args;
	}

	/** @return string[] Names of every registered block that extends Nested_Block_Base. */
	public function get_parent_names() {
		$names = [];
		foreach ( Plugin::instance()->get_blocks() as $name => $block ) {
			if ( $block instanceof Nested_Block_Base ) {
				$names[] = $name;
			}
		}
		return $names;
	}
}
