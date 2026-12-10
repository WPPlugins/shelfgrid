<?php
/**
 * Reading Progress block — a thin bar fixed to the top (or bottom) of the
 * window that fills as the reader scrolls through the article (the Post
 * Content block, or any element picked by a CSS selector). For single-post
 * templates; assets/js/reading-progress.js moves it.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID_BLOG\Blocks;

use SHELFGRID_BLOG\Blog_Block_Base as Block_Base;
use SHELFGRID_BC\Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Reading_Progress_Block extends Block_Base {

	public function get_name() {
		return 'reading-progress';
	}

	public function get_title() {
		return 'Reading Progress (ShelfGrid)';
	}

	public function get_icon() {
		return 'minus';
	}

	public function get_description() {
		return 'A bar along the top of the window that fills as the article is read.';
	}

	public function get_keywords() {
		return array( 'reading', 'progress', 'indicator', 'scroll', 'bar', 'single', 'magazine', 'shelfgrid' );
	}

	protected function register_controls() {

		$this->start_controls_section(
			'section_content',
			array(
				'label' => 'Progress bar',
				'tab'   => Controls::TAB_CONTENT,
			)
		);

		$this->add_control(
			'pos',
			array(
				'label'   => 'Position',
				'type'    => Controls::SELECT,
				'default' => 'top',
				'options' => array(
					'top'    => 'Top of the window',
					'bottom' => 'Bottom of the window',
				),
			)
		);

		$this->add_control(
			'target',
			array(
				'label'       => 'Measure',
				'type'        => Controls::TEXT,
				'default'     => '.sgb-post-content',
				'description' => 'CSS selector of the element read through; the whole page when it is not found.',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => 'Bar',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'height',
			array(
				'label'      => 'Height',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array( 'size' => 4, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 1, 'max' => 12 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-rp' => 'height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'bar_clr',
			array(
				'label'     => 'Bar color',
				'type'      => Controls::COLOR,
				'default'   => '#ff003c',
				'selectors' => array( '{{WRAPPER}} .sgb-rp-bar' => 'background: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'track_clr',
			array(
				'label'     => 'Track color',
				'type'      => Controls::COLOR,
				'default'   => 'transparent',
				'selectors' => array( '{{WRAPPER}} .sgb-rp' => 'background: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'z',
			array(
				'label'     => 'Stack order (z-index)',
				'type'      => Controls::NUMBER,
				'default'   => 9999,
				'selectors' => array( '{{WRAPPER}} .sgb-rp' => 'z-index: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}
}
