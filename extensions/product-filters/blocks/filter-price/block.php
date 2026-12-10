<?php
/**
 * Price Slider filter: a two-handle range over the store's lowest to highest price, with
 * optional Min / Max number fields and a "$10 – $250" label. Filters when a handle is let go
 * or a field changes.
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\General_Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Filter_Price_Block extends General_Block_Base {

	use \SHELFGRID\Filter_Block;

	public function get_name() {
		return 'filter-price';
	}

	public function get_title() {
		return 'Price Slider Filter (ShelfGrid)';
	}

	public function get_icon() {
		return 'money-alt';
	}

	public function get_keywords() {
		return [ 'filter', 'price', 'slider', 'range', 'min', 'max', 'product filter', 'shelfgrid' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_filter', [ 'label' => 'Filter' ] );
		$this->add_control( 'step', [
			'label'   => 'Step',
			'type'    => Controls::NUMBER,
			'default' => 1,
			'min'     => 1,
			'max'     => 1000,
		] );
		$this->add_control( 'show_inputs', [
			'label'   => 'Min / Max Fields',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'show_label', [
			'label'   => 'Price Label',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_heading_controls( 'Price' );
		$this->end_controls_section();

		$this->add_box_style_section();
		$this->add_title_style_section();

		$range = '{{WRAPPER}} .shelfgrid-pf__range';
		$track = '{{WRAPPER}} .shelfgrid-pf__track';
		$fill  = '{{WRAPPER}} .shelfgrid-pf__fill';
		$thumb = [ '{{WRAPPER}} .shelfgrid-pf__handle::-webkit-slider-thumb', '{{WRAPPER}} .shelfgrid-pf__handle::-moz-range-thumb' ];
		$this->start_controls_section( 'section_slider_style', [ 'label' => 'Slider', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'track_height', [
			'label'      => 'Track Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 12 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $track => 'height: {{SIZE}}{{UNIT}}; border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'track_color', [ 'label' => 'Track Color', 'type' => Controls::COLOR, 'default' => '#e5e7eb', 'selectors' => [ $track => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'fill_color', [ 'label' => 'Fill Color', 'type' => Controls::COLOR, 'default' => '#111827', 'selectors' => [ $fill => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'thumb_size', [
			'label'      => 'Handle Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 32 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => array_fill_keys( $thumb, 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ) + [ $range => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'thumb_bg', [ 'label' => 'Handle Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => array_fill_keys( $thumb, 'background-color: {{VALUE}};' ) ] );
		$this->add_control( 'thumb_border', [ 'label' => 'Handle Border', 'type' => Controls::COLOR, 'default' => '#111827', 'selectors' => array_fill_keys( $thumb, 'border: 2px solid {{VALUE}};' ) ] );
		$this->add_control( 'slider_space', [
			'label'      => 'Space Below',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 14 ),
			'selectors'  => [ $range => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		$num = '{{WRAPPER}} .shelfgrid-pf__num';
		$this->start_controls_section( 'section_inputs_style', [ 'label' => 'Fields & Label', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'num_typo', $num, [ 'font_size' => [ 'default' => self::px( 14 ) ] ] );
		$this->add_control( 'num_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#111827', 'selectors' => [ $num => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'num_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $num => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'num_border', [ 'label' => 'Border Color', 'type' => Controls::COLOR, 'default' => '#d1d5db', 'selectors' => [ $num => 'border: 1px solid {{VALUE}};' ] ] );
		$this->add_control( 'num_radius', [ 'label' => 'Rounding', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 24 ] ], 'default' => self::px( 6 ), 'selectors' => [ $num => 'border-radius: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'num_pad', [ 'label' => 'Padding', 'type' => Controls::DIMENSIONS, 'size_units' => [ 'px' ], 'default' => self::dims( 7, 10, 7, 10 ), 'selectors' => [ $num => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ] ] );
		$this->add_control( 'num_gap', [ 'label' => 'Gap', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 30 ] ], 'default' => self::px( 8 ), 'selectors' => [ '{{WRAPPER}} .shelfgrid-pf__price-inputs' => 'gap: {{SIZE}}{{UNIT}};' ] ] );
		$label = '{{WRAPPER}} .shelfgrid-pf__price-label';
		$this->add_control( 'label_heading', [ 'label' => 'Price Label', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_label' => 'yes' ] ] );
		$this->add_part_typography( 'plabel_typo', $label, [ 'font_size' => [ 'default' => self::px( 13 ) ] ] );
		$this->add_control( 'plabel_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#6b7280', 'selectors' => [ $label => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'plabel_space', [ 'label' => 'Space Above', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 30 ] ], 'default' => self::px( 10 ), 'selectors' => [ $label => 'margin-top: {{SIZE}}{{UNIT}};' ] ] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Filter_Price_Block() );
	}
);
