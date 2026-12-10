<?php
/**
 * Toggle filter: one on / off filter, "In stock only" or "On sale", as a switch or a check box.
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\General_Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Filter_Toggle_Block extends General_Block_Base {

	use \SHELFGRID\Filter_Block;

	public function get_name() {
		return 'filter-toggle';
	}

	public function get_title() {
		return 'Toggle Filter (ShelfGrid)';
	}

	public function get_icon() {
		return 'controls-repeat';
	}

	public function get_keywords() {
		return [ 'filter', 'toggle', 'switch', 'in stock', 'on sale', 'availability', 'product filter', 'shelfgrid' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_filter', [ 'label' => 'Filter' ] );
		$this->add_control( 'filter', [
			'label'   => 'Filter',
			'type'    => Controls::SELECT,
			'default' => 'stock',
			'options' => [ 'stock' => 'In stock only', 'sale' => 'On sale only' ],
		] );
		$this->add_control( 'label', [
			'label'       => 'Label',
			'type'        => Controls::TEXT,
			'default'     => '',
			'description' => 'Empty: "In stock only" or "On sale".',
		] );
		$this->add_control( 'style', [
			'label'   => 'Style',
			'type'    => Controls::SELECT,
			'default' => 'switch',
			'options' => [ 'switch' => 'Switch', 'checkbox' => 'Check box' ],
		] );
		$this->add_heading_controls( '' );
		$this->end_controls_section();
		$this->set_control_defaults( [ 'show_title' => [ 'default' => '' ] ] );

		$this->add_box_style_section( [ 'space' => 16 ] );
		$this->add_title_style_section();

		$text   = '{{WRAPPER}} .shelfgrid-pf__toggle';
		$track  = '{{WRAPPER}} .shelfgrid-pf__switch';
		$on     = '{{WRAPPER}} .shelfgrid-pf__input:checked + .shelfgrid-pf__switch';
		$mark   = '{{WRAPPER}} .shelfgrid-pf__mark';
		$this->start_controls_section( 'section_toggle_style', [ 'label' => 'Toggle', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'toggle_typo', $text, [ 'font_size' => [ 'default' => self::px( 14 ) ] ] );
		$this->add_control( 'toggle_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#374151', 'selectors' => [ $text => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'toggle_gap', [ 'label' => 'Gap', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 24 ] ], 'default' => self::px( 10 ), 'selectors' => [ $text => 'gap: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'track_w', [ 'label' => 'Switch Width', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 24, 'max' => 64 ] ], 'default' => self::px( 36 ), 'condition' => [ 'style' => 'switch' ], 'selectors' => [ $track => 'width: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'track_h', [ 'label' => 'Switch Height', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 14, 'max' => 36 ] ], 'default' => self::px( 20 ), 'condition' => [ 'style' => 'switch' ], 'selectors' => [ $track => 'height: {{SIZE}}{{UNIT}}; border-radius: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'track_off', [ 'label' => 'Off Color', 'type' => Controls::COLOR, 'default' => '#d1d5db', 'condition' => [ 'style' => 'switch' ], 'selectors' => [ $track => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'track_on', [ 'label' => 'On Color', 'type' => Controls::COLOR, 'default' => '#111827', 'condition' => [ 'style' => 'switch' ], 'selectors' => [ $on => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'knob', [ 'label' => 'Knob Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'condition' => [ 'style' => 'switch' ], 'selectors' => [ $track => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'mark_size', [ 'label' => 'Box Size', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 10, 'max' => 30 ] ], 'default' => self::px( 16 ), 'condition' => [ 'style' => 'checkbox' ], 'selectors' => [ $mark => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'mark_radius', [ 'label' => 'Box Rounding', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 15 ] ], 'default' => self::px( 4 ), 'condition' => [ 'style' => 'checkbox' ], 'selectors' => [ $mark => 'border-radius: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'mark_border', [ 'label' => 'Box Border', 'type' => Controls::COLOR, 'default' => '#d1d5db', 'condition' => [ 'style' => 'checkbox' ], 'selectors' => [ $mark => 'border: 1px solid {{VALUE}};' ] ] );
		$this->add_control( 'mark_on_bg', [ 'label' => 'Checked Color', 'type' => Controls::COLOR, 'default' => '#111827', 'condition' => [ 'style' => 'checkbox' ], 'selectors' => [ '{{WRAPPER}} .shelfgrid-pf__input:checked + .shelfgrid-pf__mark' => 'background-color: {{VALUE}}; border-color: {{VALUE}}; color: #fff;' ] ] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Filter_Toggle_Block() );
	}
);
