# Nested Elements module

Elementor's **nested repeater** for ShelfGrid blocks, ported from the standalone
`shelfgrid-nested-elements` plugin without its copy of the controls framework. The
module provides the infrastructure; widgets (Tabs, Accordion …) and their
frontend script/style are built on top.

```
modules/nested-elements/
├── module.php                          registers shelfgrid/nested-item, the editor assets, nesting args
├── includes/class-nested-block-base.php  Nested_Block_Base — extend this for a widget
├── blocks/item/block.php               shelfgrid/nested-item — one row = a container for any blocks
└── assets/editor.js · editor.css       nested_repeater panel, parent + item canvas, active-item store
```

## How it works

- `Controls::NESTED_REPEATER` stores **nothing** on the parent: its rows are the
  block's inner blocks (one `shelfgrid/nested-item` each). Adding, duplicating,
  reordering (drag or arrows) and removing a row changes the child blocks. Each
  row can edit some of the child's controls inline (`fields`, default `[ 'title' ]`).
- A widget extends `Nested_Block_Base`. It is registered with
  `skip_inner_blocks`, so WordPress does not print the rows: `view.php` loops over
  `$block->get_items()` and wraps each one (tab panel, `<details>` …).
  Without a `view.php` the rows are printed one after another.
- `shelfgrid/nested-item` may only be inserted inside a `Nested_Block_Base` widget.
  It has a Title, Style (background, padding, border, radius) and Advanced tabs.
- CSS is generated for the widget **and** every item (post CSS file), like any
  ShelfGrid block.

## A widget

```php
use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Modules\Nested_Elements\Nested_Block_Base;

class Tabs_Block extends Nested_Block_Base {
	public function get_name()  { return 'tabs'; }          // shelfgrid/tabs
	public function get_title() { return 'Tabs (ShelfGrid)'; }

	public function get_default_items() {                   // rows a new block starts with
		return [ [ 'title' => 'Tab #1' ], [ 'title' => 'Tab #2' ], [ 'title' => 'Tab #3' ] ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_tabs', [ 'label' => 'Tabs' ] );
		$this->add_control( 'tabs', [
			'type'          => Controls::NESTED_REPEATER,
			'label'         => 'Tab Items',
			'default_title' => 'Tab #%d',   // new rows: "Tab #4" …
			'fields'        => [ 'title' ], // child controls edited inline in each row
			'min_items'     => 1,
			// 'child' => 'my/custom-item', 'title_field' => '{{title}}', 'add_label' => 'Add Tab'
		] );
		$this->end_controls_section();
		// … Style controls as for any ShelfGrid block ({{WRAPPER}} selectors).
	}

	public function register_assets() { /* wp_register_style / wp_register_script for the frontend */ }
	public function get_style_handles() { return [ 'my-tabs' ]; }
}

add_action( 'shelfgrid_bc/register_blocks', function ( $plugin ) {
	$plugin->register_block( new Tabs_Block() );
} );
```

`view.php` (next to the block class):

```php
<?php foreach ( $block->get_items() as $item ) : ?>
	<button role="tab"><?php echo esc_html( $item['settings']['title'] ); ?></button>
<?php endforeach; ?>
<?php foreach ( $block->get_items() as $item ) : ?>
	<div role="tabpanel"><?php echo $item['content']; // phpcs:ignore -- rendered item block ?></div>
<?php endforeach; ?>
```

Each item: `index`, `name`, `block` (`WP_Block`), `settings` (defaults filled in),
`content` (the rendered `shelfgrid/nested-item` with its blocks).

## Editor hooks (for a widget's editor script)

The canvas is generic: items stack, the active one is outlined. The parent has
`shelfgrid-nested shelfgrid-nested--{kind}` (kind = `get_nested_kind()`, default the block
name), items have `is-nested-active` / `is-nested-inactive`. Selecting an item,
anything inside it, or its row in the panel makes it active (store
`shelfgrid-bc/nested`: `select( 'shelfgrid-bc/nested' ).getActive( parentClientId )`,
`dispatch( 'shelfgrid-bc/nested' ).setActive( parentClientId, itemClientId )`).

```js
wp.hooks.addFilter( 'shelfgridbc.nested.canvasBefore', 'my/tabs', function ( element, info ) {
	if ( info.kind !== 'tabs' ) return element;
	// info: schema, kind, attributes, setAttributes, clientId, children (item clientIds), activeId, setActive( id )
	return wp.element.createElement( MyTabTitles, info );
} );
```

| Filter | Value | Use |
|---|---|---|
| `shelfgridbc.nested.parentClasses` | `classes[]`, info | extra classes on the parent in the canvas |
| `shelfgridbc.nested.canvasBefore` | `element\|null`, info | printed before the items (tab titles) |
| `shelfgridbc.nested.canvasAfter` | `element\|null`, info | printed after the items |
| `shelfgridbc.nested.itemClasses` | `classes[]`, info (+ `parentId`, `index`, `isActive`) | extra classes on an item |

Load such a script **before** `shelfgrid-bc-editor` (make it one of its dependencies,
as `module.php` does for `shelfgrid-bc-nested-editor`), and give it `wp-hooks`.

## Core extension points this module uses (assets/editor.js, includes/)

- `wp.hooks` filter `shelfgridbc.controlComponent` (control type → component) and
  `shelfgridbc.blockSettings` (a block's editor settings), and `window.shelfgridBCEditor`
  (Inspector, ControlField, Field, Icon, IconButton, usePreview, useDevice,
  useInstanceId …).
- PHP filter `shelfgrid_bc/block_type_args` (register_block_type() args).
