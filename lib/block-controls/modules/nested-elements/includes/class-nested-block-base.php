<?php
/**
 * Base class for nested widgets (Tabs, Accordion …).
 *
 *     class Tabs_Block extends \SHELFGRID_BC\Modules\Nested_Elements\Nested_Block_Base {
 *         public function get_name()  { return 'tabs'; }
 *         public function get_title() { return 'Tabs'; }
 *         protected function register_controls() {
 *             $this->start_controls_section( 'section_items', [ 'label' => 'Tabs' ] );
 *             $this->add_control( 'items', [ 'type' => Controls::NESTED_REPEATER, 'label' => 'Tab Items', 'default_title' => 'Tab #%d' ] );
 *             $this->end_controls_section();
 *         }
 *     }
 *
 * view.php then wraps every row:  foreach ( $block->get_items() as $item ) { … $item['content'] … }
 *
 * The rows are the block's inner blocks (shelfgrid/nested-item by default), so the
 * NESTED_REPEATER control stores nothing: adding, reordering or removing a row
 * is adding, moving or removing a child block.
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC\Modules\Nested_Elements;

use SHELFGRID_BC\Block_Base;
use SHELFGRID_BC\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class Nested_Block_Base extends Block_Base {

	/** The default row block. */
	const ITEM = 'shelfgrid/nested-item';

	/** @var array Render state of outer instances (a Tabs block may hold another Tabs block). */
	private $state_stack = [];

	/** @var array[]|null get_items() cache for the current render. */
	private $items = null;

	public function supports_inner_blocks() {
		return true;
	}

	/** @return string Block name of a row. Override to use a custom item block. */
	public function get_child_block() {
		return self::ITEM;
	}

	public function get_allowed_blocks() {
		return [ $this->get_child_block() ];
	}

	/**
	 * Rows a new block starts with: one attribute set per row.
	 *
	 * @return array[]
	 */
	public function get_default_items() {
		return [ [ 'title' => 'Item #1' ], [ 'title' => 'Item #2' ] ];
	}

	/** @return array Extra block context provided to the rows: context name => attribute id. */
	public function get_provides_context() {
		return [];
	}

	/**
	 * Kind of nested widget, read by editor scripts (e.g. 'tabs', 'accordion').
	 * Adds the `shelfgrid-nested--{kind}` class in the editor canvas.
	 *
	 * @return string
	 */
	public function get_nested_kind() {
		return $this->get_name();
	}

	public function get_editor_config() {
		return array_merge(
			parent::get_editor_config(),
			[
				'nested' => [
					'role'     => 'parent',
					'kind'     => $this->get_nested_kind(),
					'child'    => $this->get_child_block(),
					'template' => array_map(
						function ( $attrs ) {
							return [ $this->get_child_block(), (array) $attrs ];
						},
						$this->get_default_items()
					),
				],
			]
		);
	}

	/* ---------------------------------------------------------------------
	 * Rendering. WordPress skips the children (skip_inner_blocks); view.php
	 * renders them through get_items().
	 * ------------------------------------------------------------------ */

	public function render_block( $attributes, $content, $block ) {
		$this->state_stack[] = [ $this->attributes, $this->settings, $this->block_instance, $this->render_attributes, $this->items ];
		$this->items         = null;

		$html = parent::render_block( $attributes, $content, $block );

		list( $this->attributes, $this->settings, $this->block_instance, $this->render_attributes, $this->items ) = array_pop( $this->state_stack );

		return $html;
	}

	/**
	 * view.php when the widget has one; otherwise every row, one after another.
	 *
	 * @param string $content Unused: the children are skipped by WordPress.
	 */
	protected function render( $content = '' ) {
		if ( file_exists( $this->get_view_path() ) ) {
			parent::render( $content );
			return;
		}
		foreach ( $this->get_items() as $item ) {
			echo $item['content']; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks.
		}
	}

	/** @return \WP_Block[] The row blocks of the instance being rendered. */
	public function get_inner_blocks() {
		if ( ! $this->block_instance || empty( $this->block_instance->inner_blocks ) ) {
			return [];
		}
		$blocks = [];
		foreach ( $this->block_instance->inner_blocks as $inner ) {
			if ( $inner instanceof \WP_Block ) {
				$blocks[] = $inner;
			}
		}
		return $blocks;
	}

	/**
	 * Every row rendered once, with its settings filled in. Cached per render.
	 *
	 * @return array[] [ 'index', 'name', 'block' => \WP_Block, 'settings', 'content' ]
	 */
	public function get_items() {
		if ( null !== $this->items ) {
			return $this->items;
		}
		$items  = [];
		$plugin = Plugin::instance();
		foreach ( $this->get_inner_blocks() as $index => $inner ) {
			$child    = $plugin->get_block( (string) $inner->name );
			$attrs    = (array) $inner->attributes;
			$items[]  = [
				'index'    => $index,
				'name'     => (string) $inner->name,
				'block'    => $inner,
				'settings' => $child ? $child->prepare_settings( $attrs ) : $attrs,
				'content'  => $this->render_inner_block( $inner ),
			];
		}
		$this->items = $items;
		return $items;
	}

	/**
	 * Render one row exactly like WP_Block::render() would have (same filters),
	 * since skip_inner_blocks left that to us.
	 *
	 * @param \WP_Block $inner_block Row block.
	 * @return string
	 */
	public function render_inner_block( \WP_Block $inner_block ) {
		$parent_block = $this->block_instance;

		/** This filter is documented in wp-includes/blocks.php */
		$pre_render = apply_filters( 'pre_render_block', null, $inner_block->parsed_block, $parent_block ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
		if ( ! is_null( $pre_render ) ) {
			return (string) $pre_render;
		}

		$source_block        = $inner_block->parsed_block;
		$inner_block_context = $inner_block->context;

		/** This filter is documented in wp-includes/blocks.php */
		$inner_block->parsed_block = apply_filters( 'render_block_data', $inner_block->parsed_block, $source_block, $parent_block ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.

		/** This filter is documented in wp-includes/blocks.php */
		$inner_block->context = apply_filters( 'render_block_context', $inner_block->context, $inner_block->parsed_block, $parent_block ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.

		if ( $inner_block->context !== $inner_block_context && method_exists( $inner_block, 'refresh_context_dependents' ) ) {
			$inner_block->refresh_context_dependents();
		} elseif ( $inner_block->parsed_block !== $source_block && method_exists( $inner_block, 'refresh_parsed_block_dependents' ) ) {
			$inner_block->refresh_parsed_block_dependents();
		}

		return (string) $inner_block->render();
	}
}
