<?php
/**
 * Spacer block, modelled on Elementor's Spacer widget: one responsive Space
 * control that sets the wrapper's height. No markup inside, no stylesheet.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\General_Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Spacer_Block extends General_Block_Base {

	public function get_name() {
		return 'spacer';
	}

	public function get_title() {
		return 'Spacer (ShelfGrid)';
	}

	public function get_icon() {
		return 'image-flip-vertical';
	}

	public function get_keywords() {
		return [ 'space', 'spacer', 'gap', 'blank', 'empty', 'shelfgrid' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_spacer', [ 'label' => 'Spacer' ] );

		$this->add_responsive_control( 'space', [
			'label'      => 'Space',
			'type'       => Controls::SLIDER,
			'default'    => [ 'size' => 50, 'unit' => 'px' ],
			'size_units' => [ 'px', 'em', 'rem', 'vh' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 600 ], 'em' => [ 'min' => 0.1, 'max' => 20 ], 'rem' => [ 'min' => 0.1, 'max' => 20 ], 'vh' => [ 'min' => 1, 'max' => 100 ] ],
			'selectors'  => [ '{{WRAPPER}}' => 'height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}
}

// Register this block with ShelfGrid Block Controls, as The Pack registers its widgets at the end of each file.
add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Spacer_Block() );
	}
);
