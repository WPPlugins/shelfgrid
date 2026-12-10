<?php
/**
 * Glass Blob block: a wrapper that paints three blurred, slowly drifting colour blobs behind a
 * Product Glass block, so the frosted cards have something to blur. It holds the product block
 * only. The section colour or gradient comes from the parent container; the blob block itself is
 * transparent unless Stage Background is set.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Glass_Blob_Block extends Block_Base {

	const STYLE  = 'shelfgrid-glass-blob';
	const EDITOR = 'shelfgrid-glass-blob-editor';

	/** Blocks the blob may hold. */
	const ALLOWED = [ 'shelfgrid/woo-product-glass' ];

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/glass-blob/glass-blob.css', [ 'shelfgrid' ], SHELFGRID_VERSION );

		// Canvas view (blobs + the product block). Must run before the framework editor script
		// registers the blocks, so it becomes one of its dependencies.
		wp_register_script( self::EDITOR, SHELFGRID_URL . 'blocks/glass-blob/editor.js', [ 'wp-hooks', 'wp-element', 'wp-data', 'wp-block-editor' ], SHELFGRID_VERSION, true );
		$core = wp_scripts()->query( 'shelfgrid-bc-editor', 'registered' );
		if ( $core && ! in_array( self::EDITOR, $core->deps, true ) ) {
			$core->deps[] = self::EDITOR;
		}
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'glass-blob';
	}

	/** Not a product block: shelfgrid/glass-blob, without the woo- prefix. */
	public function get_block_name() {
		return 'shelfgrid/glass-blob';
	}

	public function get_title() {
		return 'Glass Blob (ShelfGrid)';
	}

	public function get_description() {
		return 'Drifting colour blobs behind a Product Glass block. Holds the product block only; set the section gradient on the parent container.';
	}

	public function get_icon() {
		return 'admin-customizer';
	}

	public function get_keywords() {
		return [ 'glass', 'blob', 'aurora', 'gradient', 'glassmorphism', 'background', 'shelfgrid' ];
	}

	public function supports_inner_blocks() {
		return true;
	}

	public function get_allowed_blocks() {
		return self::ALLOWED;
	}

	public function get_editor_config() {
		return [
			'glass_blob' => true,
			'template'   => [ [ 'shelfgrid/woo-product-glass' ] ],
		];
	}

	protected function register_controls() {
		/* Content: blobs ------------------------------------------------ */
		$this->start_controls_section( 'section_blobs', [ 'label' => 'Blobs' ] );
		$this->add_control( 'drift', [
			'label'     => 'Drift',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-glass-blob__blob' => 'animation-play-state: running;' ],
		] );
		$this->add_control( 'drift_speed', [
			'label'       => 'Drift Duration',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 's' ],
			'range'       => [ 's' => [ 'min' => 6, 'max' => 60 ] ],
			'default'     => [ 'unit' => 's', 'size' => 22 ],
			'description' => 'One sweep of the first blob; the others run a little slower.',
			'condition'   => [ 'drift' => 'yes' ],
			'selectors'   => [
				'{{WRAPPER}} .shelfgrid-glass-blob__blob--1' => 'animation-duration: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .shelfgrid-glass-blob__blob--2' => 'animation-duration: calc({{SIZE}}{{UNIT}} * 1.27);',
				'{{WRAPPER}} .shelfgrid-glass-blob__blob--3' => 'animation-duration: calc({{SIZE}}{{UNIT}} * 1.55);',
			],
		] );
		$this->add_control( 'blob_overflow', [
			'label'       => 'Blob Overflow',
			'type'        => Controls::CHOOSE,
			'toggle'      => false,
			'default'     => 'clip',
			'options'     => [
				'visible' => [ 'title' => 'Bleed out', 'icon' => 'overflow-visible' ],
				'clip'    => [ 'title' => 'Clip', 'icon' => 'overflow-hidden' ],
			],
			'description'  => 'Bleed out lets the blobs spill into the parent container, behind its other blocks (give that container Overflow: Hidden; Stage Background then sits over the blobs, so leave it empty).',
			'prefix_class' => 'shelfgrid-glass-blob--',
			'selectors'    => [ '{{WRAPPER}}' => 'overflow: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		$this->register_stage_style_controls();

		/* Style: blobs --------------------------------------------------- */
		$this->start_controls_section( 'section_blobs_style', [ 'label' => 'Blobs', 'tab' => Controls::TAB_STYLE ] );
		$colors = [
			'blob_1' => [ 'Blob 1', 1, '#ff4fa3' ],
			'blob_2' => [ 'Blob 2', 2, '#6c5cff' ],
			'blob_3' => [ 'Blob 3', 3, '#18d2c4' ],
		];
		foreach ( $colors as $id => list( $label, $n, $default ) ) {
			$this->add_control( $id, [
				'label'     => $label,
				'type'      => Controls::COLOR,
				'default'   => $default,
				'selectors' => [ '{{WRAPPER}} .shelfgrid-glass-blob__blob--' . $n => 'background-color: {{VALUE}};' ],
			] );
		}
		$this->add_responsive_control( 'blob_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%' ],
			'range'      => [ '%' => [ 'min' => 20, 'max' => 120 ] ],
			'default'    => [ 'unit' => '%', 'size' => 55 ],
			'mobile_default' => [ 'unit' => '%', 'size' => 90 ],
			'separator'  => 'before',
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-glass-blob__blob' => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'blob_blur', [
			'label'      => 'Softness',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 160 ] ],
			'default'    => [ 'unit' => 'px', 'size' => 70 ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-glass-blob__blob' => 'filter: blur({{SIZE}}{{UNIT}});' ],
		] );
		$this->add_control( 'blob_opacity', [
			'label'     => 'Opacity',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ] ],
			'default'   => [ 'unit' => 'px', 'size' => 0.75 ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-glass-blob__blob' => 'opacity: {{SIZE}};' ],
		] );
		$this->end_controls_section();
	}

	/** Style > General: the stage box (first section of the Style tab). */
	protected function register_stage_style_controls() {
		$this->start_controls_section( 'section_stage_style', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'stage_bg', [
			'label'       => 'Stage Background',
			'type'        => Controls::COLOR,
			'description' => 'Empty: transparent, the parent container\'s colour or gradient shows through.',
			'selectors'   => [ '{{WRAPPER}}' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'stage_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%' ],
			'selectors'  => [ '{{WRAPPER}}' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'stage_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'selectors'  => [ '{{WRAPPER}}' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** @return string The three blob spans (static markup). */
	public static function blobs_html() {
		$html = '';
		foreach ( [ 1, 2, 3 ] as $i ) {
			$html .= '<span class="shelfgrid-glass-blob__blob shelfgrid-glass-blob__blob--' . $i . '" aria-hidden="true"></span>';
		}
		return $html;
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Glass_Blob_Block() );
	}
);
