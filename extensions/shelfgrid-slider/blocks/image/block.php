<?php
/**
 * Slider Image: an image layer (product shot, illustration, logo) built on
 * the framework controls, with an optional float animation.
 *
 * @package SHELFGRID_Prime_Slider
 */

namespace SHELFGRID_PS\Blocks;

use SHELFGRID_BC\Block_Base;
use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID_PS\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Image_Block extends Block_Base {

	public function get_name() {
		return 'ps-image';
	}

	public function get_title() {
		return 'Slider Image';
	}

	public function get_icon() {
		return 'format-image';
	}

	public function get_description() {
		return 'Image layer for ShelfGrid Slider slides: product shot, illustration or logo.';
	}

	public function get_keywords() {
		return [ 'image', 'photo', 'picture', 'logo', 'slider', 'prime' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-psi-';
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_image', [ 'label' => 'Image' ] );
		$this->add_control( 'image', [
			'label'   => 'Image',
			'type'    => Controls::MEDIA,
			'default' => [ 'id' => 0, 'url' => '', 'alt' => '' ],
		] );
		$this->add_control( 'image_size', [
			'label'   => 'Image Size',
			'type'    => Controls::SELECT,
			'default' => 'large',
			'options' => [ 'medium' => 'Medium', 'medium_large' => 'Medium large', 'large' => 'Large', 'full' => 'Full' ],
		] );
		$this->add_control( 'alt', [
			'label'       => 'Alt Text',
			'type'        => Controls::TEXT,
			'description' => 'Empty: the media library alt text.',
		] );
		$this->add_control( 'link', [
			'label' => 'Link',
			'type'  => Controls::URL,
		] );
		$this->add_control( 'eager', [
			'label'       => 'Load Immediately',
			'type'        => Controls::SWITCHER,
			'description' => 'Turn on for the first slide\'s main image (no lazy loading).',
		] );
		$this->add_control( 'float', [
			'label'        => 'Float Animation',
			'type'         => Controls::SWITCHER,
			'description'  => 'A slow up-and-down drift after the entrance.',
			'prefix_class' => 'shelfgrid-ps-image--float-',
		] );
		$this->end_controls_section();

		$img = '{{WRAPPER}} .shelfgrid-ps-image__img';
		$this->start_controls_section( 'section_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center'     => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'flex-end'   => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors' => [ '{{WRAPPER}}' => 'align-self: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'width', [
			'label'      => 'Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%', 'vw' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 1400 ], '%' => [ 'min' => 5, 'max' => 100 ] ],
			'default'    => [ 'size' => 420, 'unit' => 'px' ],
			'selectors'  => [ $img => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'max_height', [
			'label'      => 'Max Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'vh' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 1000 ] ],
			'selectors'  => [ $img => 'max-height: {{SIZE}}{{UNIT}}; object-fit: contain;' ],
		] );
		$this->add_responsive_control( 'radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'selectors'  => [ $img => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'     => 'shadow',
			'selector' => $img,
		] );
		$this->add_control( 'opacity', [
			'label'     => 'Opacity',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ] ],
			'selectors' => [ $img => 'opacity: {{SIZE}};' ],
		] );
		$this->end_controls_section();
	}
}
