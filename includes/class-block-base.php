<?php
/**
 * Shared parent for every ShelfGrid block. Inherits the full controls API (and
 * the Advanced tab) from ShelfGrid Block Controls' Block_Base.
 *
 * Names stay in the shelfgrid/ namespace on purpose: ShelfGrid Block Controls only
 * writes post CSS for posts containing `<!-- wp:shelfgrid/`.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class Block_Base extends \SHELFGRID_BC\Block_Base {

	/**
	 * Runs after the block's own controls. A card block with its own responsive Line Clamp
	 * (title_clamp) hides the kit's Title Lines control; a hidden control would still write its
	 * default, so it stops writing CSS here and the block's Line Clamp is the only one.
	 */
	protected function register_advanced_controls() {
		if ( isset( $this->controls['title_clamp'], $this->controls['title_lines'] )
			&& \SHELFGRID_BC\Controls::HIDDEN === ( $this->controls['title_lines']['type'] ?? '' ) ) {
			unset( $this->controls['title_lines']['selectors'] );
		}
		parent::register_advanced_controls();
	}

	/** @return string Registered as shelfgrid/woo-{name}. */
	public function get_block_name() {
		return 'shelfgrid/woo-' . $this->get_name();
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
	 * Just shelfgrid-{name} and the {{WRAPPER}} id class (no align{value} class:
	 * text-alignment controls named `align` would become theme classes).
	 * prefix_class controls and Advanced > CSS Classes still append theirs.
	 */
	public function get_wrapper_classes() {
		$classes = [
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
