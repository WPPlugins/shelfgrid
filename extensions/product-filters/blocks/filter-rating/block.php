<?php
/**
 * Rating filter: "★★★★☆ & up" rows (4, 3, 2, 1 stars) plus "Any rating", one at a time.
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\General_Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Filter_Rating_Block extends General_Block_Base {

	use \SHELFGRID\Filter_Block;

	public function get_name() {
		return 'filter-rating';
	}

	public function get_title() {
		return 'Rating Filter (ShelfGrid)';
	}

	public function get_icon() {
		return 'star-filled';
	}

	public function get_keywords() {
		return [ 'filter', 'rating', 'stars', 'reviews', 'product filter', 'shelfgrid' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_filter', [ 'label' => 'Filter' ] );
		$this->add_control( 'from', [
			'label'   => 'Lowest Row',
			'type'    => Controls::SELECT,
			'default' => '1',
			'options' => [ '1' => '1 star & up', '2' => '2 stars & up', '3' => '3 stars & up' ],
		] );
		$this->add_control( 'up_text', [
			'label'   => 'After the Stars',
			'type'    => Controls::TEXT,
			'default' => '& up',
		] );
		$this->add_control( 'show_any', [
			'label'   => '"Any Rating" Row',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'any_text', [
			'label'     => 'Any Rating Text',
			'type'      => Controls::TEXT,
			'default'   => 'Any rating',
			'condition' => [ 'show_any' => 'yes' ],
		] );
		$this->add_heading_controls( 'Rating' );
		$this->end_controls_section();

		$this->add_box_style_section();
		$this->add_title_style_section();
		$this->add_options_style_section( 'Rows' );
		$this->set_control_defaults( [ 'mark_radius' => [ 'default' => [ 'size' => 50, 'unit' => '%' ] ] ] );

		$stars = '{{WRAPPER}} .shelfgrid-pf__stars';
		$this->start_controls_section( 'section_stars_style', [ 'label' => 'Stars', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'star_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 30 ] ],
			'default'    => self::px( 15 ),
			'selectors'  => [ $stars => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'star_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#f59e0b', 'selectors' => [ $stars . ' .shelfgrid-pf__stars-fill' => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'star_empty', [ 'label' => 'Empty Color', 'type' => Controls::COLOR, 'default' => '#d1d5db', 'selectors' => [ $stars => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'star_spacing', [
			'label'      => 'Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 8 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [ $stars => 'letter-spacing: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Filter_Rating_Block() );
	}
);
