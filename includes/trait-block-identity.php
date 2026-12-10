<?php
/**
 * What makes a block a general (non-WooCommerce) ShelfGrid block: shelfgrid/{name},
 * category, class prefix, wrapper classes and the Advanced tab's Position section.
 * Used by General_Block_Base and by blocks that must extend another base class
 * (Nested Carousel extends the framework's Nested_Block_Base).
 *
 * Names stay in the shelfgrid/ namespace on purpose: ShelfGrid Block Controls only
 * writes post CSS for posts containing `<!-- wp:shelfgrid/`.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

use SHELFGRID_BC\Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Block_Identity {

	/**
	 * Every block's Advanced tab, plus a Position section (ported from The Pack Addon's
	 * "The Pack Widget Extra" panel, includes/extension/inc/translate.php): Position
	 * (relative / absolute / initial), Top / Right / Bottom / Left offsets and Absolute
	 * Center, so a block can be placed over its container without custom CSS.
	 * Containers keep their own Position control (shelfgrid).
	 */
	protected function register_advanced_controls() {
		parent::register_advanced_controls();
		$this->register_position_controls();
	}

	protected function register_position_controls() {
		$this->start_controls_section( '_section_position', [ 'label' => 'Position', 'tab' => Controls::TAB_ADVANCED ] );

		$this->add_responsive_control( '_position', [
			'label'       => 'Position',
			'type'        => Controls::SELECT,
			'default'     => '',
			'options'     => [
				''         => 'Default',
				'relative' => 'Relative',
				'absolute' => 'Absolute',
				'initial'  => 'Initial',
			],
			'description' => 'Absolute places the block against the nearest positioned container (Containers are). Pair it with the offsets below.',
			'selectors'   => [ '{{WRAPPER}}' => 'position: {{VALUE}};' ],
		] );
		$range = [
			'px' => [ 'min' => -1000, 'max' => 1000 ],
			'%'  => [ 'min' => -100, 'max' => 100 ],
		];
		foreach ( [ 'top' => 'Top', 'right' => 'Right', 'bottom' => 'Bottom', 'left' => 'Left' ] as $side => $label ) {
			$this->add_responsive_control( '_pos_' . $side, [
				'label'      => $label,
				'type'       => Controls::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => $range,
				'selectors'  => [ '{{WRAPPER}}' => $side . ': {{SIZE}}{{UNIT}};' ],
			] );
		}
		$this->add_control( '_pos_center', [
			'label'       => 'Absolute Center',
			'type'        => Controls::SWITCHER,
			'description' => 'Moves the block back by half its size (translate -50%, -50%): with Top 50% and Left 50% it sits dead centre.',
			'selectors'   => [ '{{WRAPPER}}' => 'transform: translate(-50%, -50%);' ],
		] );

		$this->end_controls_section();
	}

	/** @return string Registered as shelfgrid/{name}. */
	public function get_block_name() {
		return 'shelfgrid/' . $this->get_name();
	}

	public function get_category() {
		return 'shelfgrid';
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-';
	}

	public function get_style_handles() {
		return [ 'shelfgrid' ];
	}

	/**
	 * Replaces the parent's list (which adds shelfgrid-block + shelfgrid-{name}): just
	 * shelfgrid-{name} and the {{WRAPPER}} id class. prefix_class controls and
	 * Advanced > CSS Classes still append theirs.
	 *
	 * No align{value} class: these blocks don't support WP alignment, and their
	 * text-alignment controls are named `align`, which the parent would turn
	 * into a theme class like `aligncenter`.
	 */
	public function get_wrapper_classes() {
		$classes = [
			'shelfgrid-gb', // assets/general/general.css: box-sizing for every general block.
			'shelfgrid-' . $this->get_name(),
			$this->get_wrapper_prefix() . $this->get_id(),
		];
		$classes = array_merge( $classes, $this->get_prefix_classes( $this->settings ) );
		if ( ! empty( $this->settings['_css_classes'] ) ) {
			$classes = array_merge( $classes, preg_split( '/\s+/', trim( $this->settings['_css_classes'] ) ) );
		}
		return $classes;
	}
}
