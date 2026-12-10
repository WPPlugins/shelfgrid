<?php
/**
 * Heading block.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\General_Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Heading_Block extends General_Block_Base {

	const STYLE = 'shelfgrid-heading';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/heading/heading.css', [ 'shelfgrid' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'heading';
	}

	public function get_title() {
		return 'Heading (ShelfGrid)';
	}

	public function get_icon() {
		return 'heading';
	}

	public function get_keywords() {
		return [ 'heading', 'title', 'text', 'shelfgrid' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_title', [ 'label' => 'Title' ] );

		$this->add_control( 'title', [
			'label'   => 'Title',
			'type'    => Controls::TEXTAREA,
			'default' => 'Add Your Heading Text Here',
		] );
		$this->add_control( 'link', [
			'label' => 'Link',
			'type'  => Controls::URL,
		] );
		$this->add_control( 'header_size', [
			'label'   => 'HTML Tag',
			'type'    => Controls::SELECT,
			'default' => 'h2',
			'options' => [ 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'div' => 'div', 'span' => 'span', 'p' => 'p' ],
		] );
		// For a title above a product block that can come out empty (related / upsells on a
		// product page): heading.css hides the heading when the next block shows no products.
		$this->add_control( 'hide_if_empty', [
			'label'        => 'Hide When Next Block Has No Products',
			'type'         => Controls::SWITCHER,
			'default'      => '',
			'prefix_class' => 'shelfgrid-heading--if-products-',
			'separator'    => 'before',
			'description'  => 'Hides this heading on the page when the block right after it shows no products (e.g. no upsells for this product).',
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );

		$this->add_responsive_control( 'align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'options'   => [
				'left'    => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center'  => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'   => [ 'title' => 'Right', 'icon' => 'align-right' ],
				'justify' => [ 'title' => 'Justified', 'icon' => 'align-justify' ],
			],
			'selectors' => [ '{{WRAPPER}}' => 'text-align: {{VALUE}};' ],
		] );
		$this->add_control( 'title_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-heading__title, {{WRAPPER}} .shelfgrid-heading__title a' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'title_hover_color', [
			'label'       => 'Link Hover Color',
			'type'        => Controls::COLOR,
			'description' => 'When the heading has a Link.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-heading__title a:hover, {{WRAPPER}} .shelfgrid-heading__title a:focus-visible' => 'color: {{VALUE}};' ],
		] );
		// A linked heading looks like the heading: it takes the title colour (color: inherit), and the
		// browser underline is a choice here rather than a style.css rule.
		$this->add_control( 'link_decoration', [
			'label'       => 'Link Underline',
			'type'        => Controls::SELECT,
			'default'     => 'none',
			'options'     => [ 'none' => 'None', 'underline' => 'Underline' ],
			'description' => 'When the heading has a Link.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-heading__title a' => 'color: inherit; text-decoration: {{VALUE}}; transition: color .3s;' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'     => 'typography',
			'selector' => '{{WRAPPER}} .shelfgrid-heading__title',
		] );
		$this->add_group_control( Group_Controls::TEXT_SHADOW, [
			'name'     => 'text_shadow',
			'selector' => '{{WRAPPER}} .shelfgrid-heading__title',
		] );
		// The title tag's own margin (0 = no theme / browser h2 margin; space the block with Advanced > Margin).
		$this->add_responsive_control( 'title_margin', [
			'label'      => 'Title Margin',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'unit' => 'px', 'isLinked' => true ],
			'separator'  => 'before',
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-heading__title' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}
}

// Register this block on the bundled Block Controls hook, like every ShelfGrid block.
add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Heading_Block() );
	}
);
