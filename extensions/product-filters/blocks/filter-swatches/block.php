<?php
/**
 * Swatches filter: an attribute (or brands) as colour dots, image dots, dots with names, or
 * buttons. Colours and images come from the Variation Swatches term fields (shelfgrid_swatch_color
 * / shelfgrid_swatch_image); a term without one shows its name. Picks several terms.
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\General_Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Filter_Swatches_Block extends General_Block_Base {

	use \SHELFGRID\Filter_Block;

	public function get_name() {
		return 'filter-swatches';
	}

	public function get_title() {
		return 'Swatches Filter (ShelfGrid)';
	}

	public function get_icon() {
		return 'art';
	}

	public function get_keywords() {
		return [ 'filter', 'swatch', 'colour', 'color', 'size', 'button', 'attribute', 'product filter', 'shelfgrid' ];
	}

	protected function register_controls() {
		$taxes = self::taxonomy_options();
		$this->start_controls_section( 'section_filter', [ 'label' => 'Filter' ] );
		$this->add_control( 'taxonomy', [
			'label'   => 'Filter By',
			'type'    => Controls::SELECT,
			'default' => isset( $taxes['pa_color'] ) ? 'pa_color' : (string) array_key_first( $taxes ),
			'options' => $taxes,
		] );
		$this->add_control( 'display', [
			'label'   => 'Show As',
			'type'    => Controls::SELECT,
			'default' => 'swatch',
			'options' => [
				'swatch' => 'Colour / image dots',
				'label'  => 'Dots with names',
				'button' => 'Buttons',
			],
		] );
		$this->add_control( 'cat_levels', [
			'label'       => 'Category Levels',
			'type'        => Controls::SELECT,
			'default'     => 'all',
			'options'     => [
				'all'   => 'All categories',
				'drill' => 'Top level, then sub-categories of the picked one',
				'top'   => 'Top level only',
			],
			'description' => 'With "Top level, then …" sub-categories show in a second row once their parent is picked.',
			'condition'   => [ 'taxonomy' => 'product_cat' ],
		] );
		$this->add_control( 'selection', [
			'label'       => 'Selection',
			'type'        => Controls::SELECT,
			'default'     => '',
			'options'     => [ '' => 'Auto (categories one, others several)', 'single' => 'One at a time', 'multi' => 'Several (multi select)' ],
			'description' => 'Several terms of one filter show products in any of them.',
		] );
		$this->add_count_controls();
		$this->add_heading_controls( '' );
		$this->end_controls_section();

		$this->add_box_style_section();
		$this->add_title_style_section();

		$list = '{{WRAPPER}} .shelfgrid-pf__swatches';
		$item = '{{WRAPPER}} .shelfgrid-pf__swatch';
		$on   = '{{WRAPPER}} .shelfgrid-pf__swatch[aria-pressed="true"]';
		$dot  = '{{WRAPPER}} .shelfgrid-pf__dot';
		$this->start_controls_section( 'section_swatch_style', [ 'label' => 'Swatches', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'swatch_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $list => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'stack', [
			'label'     => 'One Per Row',
			'type'      => Controls::SWITCHER,
			'default'   => '',
			'condition' => [ 'display' => 'label' ],
			'selectors' => [ $list => 'flex-direction: column; align-items: flex-start;' ],
		] );
		$this->add_control( 'dot_heading', [ 'label' => 'Dot', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'display!' => 'button' ] ] );
		$this->add_responsive_control( 'dot_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 12, 'max' => 60 ] ],
			'default'    => self::px( 28 ),
			'condition'  => [ 'display!' => 'button' ],
			'selectors'  => [ $dot => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'dot_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 50 ], 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'condition'  => [ 'display!' => 'button' ],
			'selectors'  => [ $dot => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'dot_border', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(17,24,39,.15)',
			'condition' => [ 'display!' => 'button' ],
			'selectors' => [ $dot => 'box-shadow: inset 0 0 0 1px {{VALUE}};' ],
		] );
		$this->add_control( 'ring_color', [
			'label'     => 'Selected Ring',
			'type'      => Controls::COLOR,
			'default'   => '#111827',
			'condition' => [ 'display!' => 'button' ],
			'selectors' => [ $on . ' .shelfgrid-pf__dot' => 'outline: 2px solid {{VALUE}}; outline-offset: 2px;' ],
		] );
		$this->add_part_typography( 'label_typo', '{{WRAPPER}} .shelfgrid-pf__swatch .shelfgrid-pf__name', [ 'font_size' => [ 'default' => self::px( 14 ) ] ] );
		$this->add_control( 'label_color', [
			'label'     => 'Name Color',
			'type'      => Controls::COLOR,
			'default'   => '#374151',
			'selectors' => [ $item => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'label_gap', [
			'label'      => 'Space After Dot',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 8 ),
			'condition'  => [ 'display' => 'label' ],
			'selectors'  => [ $item => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'btn_heading', [ 'label' => 'Buttons', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'display' => 'button' ] ] );
		$btn = '{{WRAPPER}} .shelfgrid-pf--swatches-button .shelfgrid-pf__swatch';
		$this->add_responsive_control( 'btn_pad', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 6, 12, 6, 12 ),
			'condition'  => [ 'display' => 'button' ],
			'selectors'  => [ $btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'btn_min', [
			'label'      => 'Min Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 120 ] ],
			'default'    => self::px( 40 ),
			'condition'  => [ 'display' => 'button' ],
			'selectors'  => [ $btn => 'min-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'btn_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#ffffff', 'condition' => [ 'display' => 'button' ], 'selectors' => [ $btn => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'btn_border', [ 'label' => 'Border Color', 'type' => Controls::COLOR, 'default' => '#d1d5db', 'condition' => [ 'display' => 'button' ], 'selectors' => [ $btn => 'border: 1px solid {{VALUE}};' ] ] );
		$this->add_control( 'btn_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'condition'  => [ 'display' => 'button' ],
			'selectors'  => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'btn_on_bg', [ 'label' => 'Selected Background', 'type' => Controls::COLOR, 'default' => '#111827', 'condition' => [ 'display' => 'button' ], 'selectors' => [ $btn . '[aria-pressed="true"]' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ] ] );
		$this->add_control( 'btn_on_color', [ 'label' => 'Selected Text', 'type' => Controls::COLOR, 'default' => '#ffffff', 'condition' => [ 'display' => 'button' ], 'selectors' => [ $btn . '[aria-pressed="true"]' => 'color: {{VALUE}};' ] ] );
		$this->end_controls_section();

		// Category Levels "drill": the row of sub-categories under the top level.
		$sub = '{{WRAPPER}} .shelfgrid-pf__swatches--sub';
		$this->start_controls_section( 'section_sub_style', [ 'label' => 'Sub-category Row', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'taxonomy' => 'product_cat', 'cat_levels' => 'drill' ] ] );
		$this->add_control( 'sub_space', [ 'label' => 'Space Above', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 40 ] ], 'default' => self::px( 10 ), 'selectors' => [ $sub => 'margin-top: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'sub_scale', [
			'label'       => 'Size',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'em' ],
			'range'       => [ 'em' => [ 'min' => 0.7, 'max' => 1, 'step' => 0.05 ] ],
			'default'     => [ 'size' => 0.9, 'unit' => 'em' ],
			'description' => 'Text size of the sub-category buttons against the top row.',
			'selectors'   => [ $sub . ' .shelfgrid-pf__swatch' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'sub_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '', 'selectors' => [ $sub . ' .shelfgrid-pf__swatch:not([aria-pressed="true"])' => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_section();

		$this->add_count_style_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Filter_Swatches_Block() );
	}
);
