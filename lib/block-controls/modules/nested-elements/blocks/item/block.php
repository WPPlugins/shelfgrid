<?php
/**
 * Nested Item: one row of a nested repeater. A container for any blocks, only
 * insertable inside a nested widget (Nested_Block_Base). Its `title` is the
 * row label in the repeater panel (tab title, accordion heading …).
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC\Modules\Nested_Elements\Blocks;

use SHELFGRID_BC\Block_Base;
use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Item_Block extends Block_Base {

	public function get_name() {
		return 'nested-item';
	}

	public function get_title() {
		return 'Nested Item';
	}

	public function get_icon() {
		return 'screenoptions';
	}

	public function get_description() {
		return 'One item of a nested widget (a tab, an accordion item …). Holds any blocks.';
	}

	public function supports_inner_blocks() {
		return true;
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-ni-';
	}

	public function get_editor_config() {
		return [ 'nested' => [ 'role' => 'item' ] ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_item', [ 'label' => 'Item' ] );
		$this->add_control( 'title', [
			'label'       => 'Title',
			'type'        => Controls::TEXT,
			'default'     => 'Item',
			'description' => 'The item label (tab title, accordion heading …).',
		] );
		$this->add_control( 'title_image', [
			'label'       => 'Title Image',
			'type'        => Controls::MEDIA,
			'description' => 'Optional image / logo shown instead of the title text by widgets that support it (e.g. Tabs). The title stays as its accessible name.',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_item_style', [ 'label' => 'Item', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::BACKGROUND, [
			'name'     => 'item_background',
			'selector' => '{{WRAPPER}}',
		] );
		$this->add_responsive_control( 'item_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%' ],
			'selectors'  => [ '{{WRAPPER}}' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BORDER, [
			'name'     => 'item_border',
			'selector' => '{{WRAPPER}}',
		] );
		$this->add_responsive_control( 'item_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'selectors'  => [ '{{WRAPPER}}' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}
}
