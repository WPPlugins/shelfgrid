<?php
/**
 * Search filter: a keyword box that narrows the products as you type (the FULLTEXT index:
 * title, SKU, category, brand and attribute names).
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\General_Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Filter_Search_Block extends General_Block_Base {

	use \SHELFGRID\Filter_Block;

	public function get_name() {
		return 'filter-search';
	}

	public function get_title() {
		return 'Search Filter (ShelfGrid)';
	}

	public function get_icon() {
		return 'search';
	}

	public function get_keywords() {
		return [ 'filter', 'search', 'keyword', 'product filter', 'shelfgrid' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_filter', [ 'label' => 'Search' ] );
		$this->add_control( 'placeholder', [
			'label'   => 'Placeholder',
			'type'    => Controls::TEXT,
			'default' => 'Search products…',
		] );
		$this->add_heading_controls( 'Search' );
		$this->end_controls_section();
		$this->set_control_defaults( [ 'show_title' => [ 'default' => '' ] ] );

		$this->add_box_style_section( [ 'space' => 20 ] );
		$this->add_title_style_section();

		$input = '{{WRAPPER}} .shelfgrid-pf__search-input';
		$icon  = '{{WRAPPER}} .shelfgrid-pf__search-icon';
		$this->start_controls_section( 'section_input_style', [ 'label' => 'Field', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'input_typo', $input, [ 'font_size' => [ 'default' => self::px( 14 ) ] ] );
		$this->add_control( 'input_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#111827', 'selectors' => [ $input => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'input_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $input => 'background-color: {{VALUE}};' ] ] );
		$this->add_line_border( 'input_border', $input, '#d1d5db' );
		$this->add_control( 'input_focus', [ 'label' => 'Focus Border', 'type' => Controls::COLOR, 'default' => '#111827', 'selectors' => [ $input . ':focus' => 'border-color: {{VALUE}}; outline: none;' ] ] );
		$this->add_control( 'input_radius', [ 'label' => 'Rounding', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 30 ] ], 'default' => self::px( 6 ), 'selectors' => [ $input => 'border-radius: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'input_pad', [ 'label' => 'Padding', 'type' => Controls::DIMENSIONS, 'size_units' => [ 'px' ], 'default' => self::dims( 10, 12, 10, 38 ), 'selectors' => [ $input => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ] ] );
		$this->add_control( 'icon_color', [ 'label' => 'Icon Color', 'type' => Controls::COLOR, 'default' => '#9ca3af', 'separator' => 'before', 'selectors' => [ $icon => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'icon_size', [ 'label' => 'Icon Size', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 10, 'max' => 32 ] ], 'default' => self::px( 18 ), 'selectors' => [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'icon_left', [ 'label' => 'Icon Offset', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 40 ] ], 'default' => self::px( 12 ), 'selectors' => [ $icon => 'left: {{SIZE}}{{UNIT}};' ] ] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Filter_Search_Block() );
	}
);
