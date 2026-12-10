<?php
/**
 * Dropdown filter: a category, brand or attribute as one <select> ("All brands", "Acme (12)" …).
 * Picks one term; categories are indented under their parent. Counts follow the other filters.
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\General_Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Filter_Dropdown_Block extends General_Block_Base {

	use \SHELFGRID\Filter_Block;

	public function get_name() {
		return 'filter-dropdown';
	}

	public function get_title() {
		return 'Dropdown Filter (ShelfGrid)';
	}

	public function get_icon() {
		return 'arrow-down-alt2';
	}

	public function get_keywords() {
		return [ 'filter', 'dropdown', 'select', 'taxonomy', 'category', 'brand', 'attribute', 'product filter', 'shelfgrid' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_filter', [ 'label' => 'Filter' ] );
		$this->add_control( 'taxonomy', [
			'label'   => 'Filter By',
			'type'    => Controls::SELECT,
			'default' => 'product_cat',
			'options' => self::taxonomy_options(),
		] );
		$this->add_control( 'placeholder', [
			'label'       => 'First Option',
			'type'        => Controls::TEXT,
			'default'     => '',
			'description' => 'Empty: "All" + the filter\'s name.',
		] );
		$this->add_control( 'selection', [
			'label'       => 'Selection',
			'type'        => Controls::SELECT,
			'default'     => '',
			'options'     => [ '' => 'One at a time', 'multi' => 'Several (multi select)' ],
			'description' => 'Several: the dropdown opens a list of check boxes; products in any picked term show.',
		] );
		$this->add_control( 'many_text', [
			'label'       => 'Several Picked Text',
			'type'        => Controls::TEXT,
			'default'     => '%d selected',
			'description' => 'Shown on the dropdown when more than two terms are picked. %d = how many.',
			'condition'   => [ 'selection' => 'multi' ],
		] );
		$this->add_count_controls();
		$this->add_heading_controls( '' );
		$this->end_controls_section();

		$this->add_box_style_section();
		$this->add_title_style_section();
		$this->add_select_style_section();

		// Several: the open list under the dropdown.
		$menu = '{{WRAPPER}} .shelfgrid-pf__dd-menu';
		$this->start_controls_section( 'section_menu_style', [ 'label' => 'Open List', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'selection' => 'multi' ] ] );
		$this->add_control( 'menu_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $menu => 'background-color: {{VALUE}};' ] ] );
		$this->add_line_border( 'menu_border', $menu, '#e5e7eb' );
		$this->add_control( 'menu_radius', [ 'label' => 'Rounding', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 24 ] ], 'default' => self::px( 8 ), 'selectors' => [ $menu => 'border-radius: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'menu_shadow', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'soft',
			'options'              => [ '' => 'None', 'soft' => 'Soft', 'strong' => 'Strong' ],
			'selectors_dictionary' => [ 'soft' => '0 10px 30px rgba(17,24,39,.12)', 'strong' => '0 16px 40px rgba(17,24,39,.24)' ],
			'selectors'            => [ $menu => 'box-shadow: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'menu_pad', [ 'label' => 'Padding', 'type' => Controls::DIMENSIONS, 'size_units' => [ 'px' ], 'default' => self::dims( 12, 14, 12, 14 ), 'selectors' => [ $menu => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ] ] );
		$this->add_control( 'menu_height', [ 'label' => 'Max Height', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 120, 'max' => 600 ] ], 'default' => self::px( 300 ), 'selectors' => [ $menu => 'max-height: {{SIZE}}{{UNIT}}; overflow-y: auto;' ] ] );
		$this->add_control( 'menu_space', [ 'label' => 'Space Above', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 20 ] ], 'default' => self::px( 6 ), 'selectors' => [ $menu => 'margin-top: {{SIZE}}{{UNIT}};' ] ] );
		$this->end_controls_section();
		$this->add_options_style_section( 'Open List Options' );
		$this->set_control_defaults( [ 'list_gap' => [ 'default' => self::px( 8 ) ] ] );
		$this->add_count_style_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Filter_Dropdown_Block() );
	}
);
