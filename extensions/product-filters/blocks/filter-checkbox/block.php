<?php
/**
 * Checkbox List filter: the terms of a category, brand or attribute as check boxes with counts.
 * Categories show as a tree and pick one at a time (a click on the picked one clears it);
 * brands and attributes pick several. Long lists show the first few with "Show more" and can
 * get a find box. Counts follow the other filters (assets/js/product-filters.js).
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\General_Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Filter_Checkbox_Block extends General_Block_Base {

	use \SHELFGRID\Filter_Block;

	public function get_name() {
		return 'filter-checkbox';
	}

	public function get_title() {
		return 'Checkbox Filter (ShelfGrid)';
	}

	public function get_icon() {
		return 'yes-alt';
	}

	public function get_keywords() {
		return [ 'filter', 'checkbox', 'category', 'brand', 'attribute', 'facet', 'product filter', 'shelfgrid' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_filter', [ 'label' => 'Filter' ] );
		$this->add_control( 'taxonomy', [
			'label'   => 'Filter By',
			'type'    => Controls::SELECT,
			'default' => 'product_cat',
			'options' => self::taxonomy_options(),
		] );
		$this->add_control( 'tree', [
			'label'       => 'Show as Tree',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Sub-categories under their parent.',
			'condition'   => [ 'taxonomy' => 'product_cat' ],
		] );
		$this->add_control( 'expandable', [
			'label'       => 'Expandable Parents',
			'type'        => Controls::SWITCHER,
			'default'     => '',
			'description' => 'Sub-categories stay closed behind a + button on their parent. A branch with a picked category opens by itself.',
			'condition'   => [ 'taxonomy' => 'product_cat', 'tree' => 'yes' ],
		] );
		$this->add_control( 'expand_icon', [
			'label'     => 'Expand Icon',
			'type'      => Controls::SELECT,
			'default'   => 'plus',
			'options'   => [ 'plus' => 'Plus / minus', 'chevron' => 'Arrow' ],
			'condition' => [ 'taxonomy' => 'product_cat', 'tree' => 'yes', 'expandable' => 'yes' ],
		] );
		$this->add_control( 'selection', [
			'label'       => 'Selection',
			'type'        => Controls::SELECT,
			'default'     => '',
			'options'     => [ '' => 'Auto (categories one, others several)', 'single' => 'One at a time', 'multi' => 'Several (multi select)' ],
			'description' => 'Several terms of one filter show products in any of them.',
		] );
		$this->add_count_controls();
		$this->add_control( 'limit', [
			'label'       => 'Show First',
			'type'        => Controls::NUMBER,
			'default'     => 8,
			'min'         => 0,
			'max'         => 100,
			'description' => 'The rest behind "Show more". 0: show all.',
		] );
		$this->add_control( 'more_text', [
			'label'     => 'Show More Text',
			'type'      => Controls::TEXT,
			'default'   => 'Show more',
			'condition' => [ 'limit!' => 0 ],
		] );
		$this->add_control( 'less_text', [
			'label'     => 'Show Less Text',
			'type'      => Controls::TEXT,
			'default'   => 'Show less',
			'condition' => [ 'limit!' => 0 ],
		] );
		$this->add_control( 'find', [
			'label'       => 'Find Box',
			'type'        => Controls::SWITCHER,
			'default'     => '',
			'description' => 'A small search field above the list.',
		] );
		$this->add_control( 'find_text', [
			'label'     => 'Find Placeholder',
			'type'      => Controls::TEXT,
			'default'   => 'Find…',
			'condition' => [ 'find' => 'yes' ],
		] );
		$this->add_heading_controls( '' );
		$this->end_controls_section();

		$this->add_box_style_section();
		$this->add_title_style_section();
		$this->add_options_style_section();
		$this->add_count_style_section();

		$tog = '{{WRAPPER}} .shelfgrid-pf__toggle';
		$this->start_controls_section( 'section_toggle_style', [ 'label' => 'Expand Button', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'taxonomy' => 'product_cat', 'tree' => 'yes', 'expandable' => 'yes' ] ] );
		$this->add_control( 'toggle_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 14, 'max' => 40 ] ],
			'default'    => self::px( 22 ),
			'selectors'  => [ $tog => 'display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'toggle_icon_size', [ 'label' => 'Icon Size', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 8, 'max' => 24 ] ], 'default' => self::px( 14 ), 'selectors' => [ $tog . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_hover_colors( 'toggle', $tog, $tog . ':hover', '#6b7280', '#111827' );
		$this->add_control( 'toggle_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '', 'selectors' => [ $tog => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'toggle_radius', [ 'label' => 'Rounding', 'type' => Controls::SLIDER, 'size_units' => [ 'px', '%' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 20 ], '%' => [ 'min' => 0, 'max' => 50 ] ], 'default' => self::px( 4 ), 'selectors' => [ $tog => 'border-radius: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'toggle_gap', [ 'label' => 'Space Before', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 20 ] ], 'default' => self::px( 6 ), 'selectors' => [ $tog => 'margin-left: {{SIZE}}{{UNIT}};' ] ] );
		$this->end_controls_section();

		$more = '{{WRAPPER}} .shelfgrid-pf__more';
		$find = '{{WRAPPER}} .shelfgrid-pf__find';
		$this->start_controls_section( 'section_more_style', [ 'label' => 'Show More & Find Box', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'more_typo', $more, [ 'font_size' => [ 'default' => self::px( 13 ) ], 'font_weight' => [ 'default' => '600' ] ] );
		$this->add_hover_colors( 'more', $more, $more . ':hover', '#111827', '#4b5563' );
		$this->add_control( 'more_space', [
			'label'      => 'Space Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $more => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'find_heading', [ 'label' => 'Find Box', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'find' => 'yes' ] ] );
		$this->add_part_typography( 'find_typo', $find, [ 'font_size' => [ 'default' => self::px( 13 ) ] ] );
		$this->add_control( 'find_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#111827', 'selectors' => [ $find => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'find_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $find => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'find_border', [ 'label' => 'Border Color', 'type' => Controls::COLOR, 'default' => '#d1d5db', 'selectors' => [ $find => 'border: 1px solid {{VALUE}};' ] ] );
		$this->add_control( 'find_radius', [ 'label' => 'Rounding', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 24 ] ], 'default' => self::px( 6 ), 'selectors' => [ $find => 'border-radius: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'find_pad', [ 'label' => 'Padding', 'type' => Controls::DIMENSIONS, 'size_units' => [ 'px' ], 'default' => self::dims( 7, 10, 7, 10 ), 'selectors' => [ $find => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ] ] );
		$this->add_control( 'find_space', [ 'label' => 'Space Below', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 30 ] ], 'default' => self::px( 10 ), 'selectors' => [ $find => 'margin-bottom: {{SIZE}}{{UNIT}};' ] ] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Filter_Checkbox_Block() );
	}
);
