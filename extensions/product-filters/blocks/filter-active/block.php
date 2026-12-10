<?php
/**
 * Active Filters: a chip for every filter in use ("Colour: Black ×", "Price: $10 – $50 ×") and
 * "Clear all". Hidden while nothing is filtered (the editor shows sample chips).
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\General_Block_Base;
use SHELFGRID_PF\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Filter_Active_Block extends General_Block_Base {

	use \SHELFGRID\Filter_Block;

	public function get_name() {
		return 'filter-active';
	}

	public function get_title() {
		return 'Active Filters (ShelfGrid)';
	}

	public function get_icon() {
		return 'dismiss';
	}

	public function get_keywords() {
		return [ 'filter', 'active', 'chips', 'clear', 'reset', 'selected', 'product filter', 'shelfgrid' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_filter', [ 'label' => 'Active Filters' ] );
		$this->add_control( 'clear_text', [
			'label'       => 'Clear All Text',
			'type'        => Controls::TEXT,
			'default'     => 'Clear all',
			'description' => 'Empty: no Clear all link.',
		] );
		$this->add_heading_controls( 'Active Filters' );
		$this->end_controls_section();

		$this->start_controls_section( 'section_labels', [ 'label' => 'Chip Labels' ] );
		$this->add_control( 'labels_help', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Texts of the chips. <code>%s</code> stands for the value. Term chips use the filter\'s name ("Colour: Black").',
		] );
		$this->add_control( 'label_search', [ 'label' => 'Search', 'type' => Controls::TEXT, 'default' => 'Search: %s' ] );
		$this->add_control( 'label_price', [ 'label' => 'Price', 'type' => Controls::TEXT, 'default' => 'Price' ] );
		$this->add_control( 'label_rating', [ 'label' => 'Rating', 'type' => Controls::TEXT, 'default' => '%s★ & up' ] );
		$this->add_control( 'label_stock', [ 'label' => 'In Stock', 'type' => Controls::TEXT, 'default' => 'In stock' ] );
		$this->add_control( 'label_sale', [ 'label' => 'On Sale', 'type' => Controls::TEXT, 'default' => 'On sale' ] );
		$this->end_controls_section();
		$this->set_control_defaults( [ 'show_title' => [ 'default' => '' ], 'collapsible' => [ 'default' => '' ] ] );

		$this->add_box_style_section( [ 'space' => 20 ] );
		$this->add_title_style_section();

		$list  = '{{WRAPPER}} .shelfgrid-pf__chips';
		$chip  = '{{WRAPPER}} .shelfgrid-pf__chip';
		$clear = '{{WRAPPER}} .shelfgrid-pf__clear';
		$this->start_controls_section( 'section_chip_style', [ 'label' => 'Chips', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'chip_gap', [ 'label' => 'Gap', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 24 ] ], 'default' => self::px( 8 ), 'selectors' => [ $list => 'gap: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_part_typography( 'chip_typo', $chip, [ 'font_size' => [ 'default' => self::px( 13 ) ], 'font_weight' => [ 'default' => '500' ] ] );
		$this->add_hover_colors( 'chip', $chip, $chip . ':hover', '#111827', '#111827' );
		$this->add_control( 'chip_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#f3f4f6', 'selectors' => [ $chip => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'chip_bg_hover', [ 'label' => 'Hover Background', 'type' => Controls::COLOR, 'default' => '#e5e7eb', 'selectors' => [ $chip . ':hover' => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'chip_radius', [ 'label' => 'Rounding', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 40 ] ], 'default' => self::px( 999 ), 'selectors' => [ $chip => 'border-radius: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'chip_pad', [ 'label' => 'Padding', 'type' => Controls::DIMENSIONS, 'size_units' => [ 'px' ], 'default' => self::dims( 5, 10, 5, 12 ), 'selectors' => [ $chip => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ] ] );
		$this->add_control( 'x_size', [ 'label' => 'Remove Icon Size', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 8, 'max' => 20 ] ], 'default' => self::px( 12 ), 'selectors' => [ $chip . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'clear_heading', [ 'label' => 'Clear All', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_part_typography( 'clear_typo', $clear, [ 'font_size' => [ 'default' => self::px( 13 ) ], 'font_weight' => [ 'default' => '600' ] ] );
		$this->add_hover_colors( 'clear', $clear, $clear . ':hover', '#6b7280', '#111827' );
		$this->end_controls_section();
	}

	/**
	 * Chip texts of this block, empty fields falling back to the defaults. Read by
	 * Frontend::chips() and, through data-labels, by product-filters.js.
	 *
	 * @param array $settings Settings.
	 * @return array<string,string>
	 */
	public static function labels( array $settings ) {
		$out = [];
		foreach ( Frontend::chip_labels() as $key => $default ) {
			$v           = trim( (string) ( $settings[ 'label_' . $key ] ?? '' ) );
			$out[ $key ] = '' !== $v ? $v : $default;
		}
		return $out;
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Filter_Active_Block() );
	}
);
