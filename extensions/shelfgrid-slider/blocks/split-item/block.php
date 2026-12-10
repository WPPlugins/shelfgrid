<?php
/**
 * Split Scroll Item: one item of the Split Scroll Slider (container
 * repeater). Its Image fills the image half; any blocks built inside it
 * fill the content half.
 *
 * @package SHELFGRID_Prime_Slider
 */

namespace SHELFGRID_PS\Blocks;

use SHELFGRID_BC\Block_Base;
use SHELFGRID_BC\Controls;
use SHELFGRID_PS\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Split_Item_Block extends Block_Base {

	public function get_name() {
		return 'ps-split-item';
	}

	public function get_title() {
		return 'Split Scroll Item';
	}

	public function get_icon() {
		return 'columns';
	}

	public function get_description() {
		return 'One item of a Split Scroll Slider: an image for the image half and any content blocks.';
	}

	public function supports_inner_blocks() {
		return true;
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-pspi-';
	}

	public function get_wrapper_selector( $id ) {
		return '.shelfgrid-ps-split-item.' . $this->get_wrapper_prefix() . $id;
	}

	public function get_editor_config() {
		return [ 'nested' => [ 'role' => 'item' ] ];
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_item', [ 'label' => 'Item' ] );
		$this->add_control( 'title', [
			'label'       => 'Title',
			'type'        => Controls::TEXT,
			'default'     => 'Item',
			'description' => 'Name in the item list.',
		] );
		$this->add_control( 'image', [
			'label'       => 'Image',
			'type'        => Controls::MEDIA,
			'description' => 'Fills the image half while this item is active.',
			// Editor only: the canvas shows the image beside the content you build (over the fallback).
			'selectors'   => [ '.editor-styles-wrapper {{WRAPPER}}.shelfgrid-ps-split-item::before' => 'background-image: url("{{URL}}");' ],
		] );
		$this->add_control( 'image_position', [
			'label'   => 'Image Focus',
			'type'    => Controls::SELECT,
			'default' => 'center center',
			'options' => [ 'center center' => 'Center', 'center top' => 'Top', 'center bottom' => 'Bottom', 'left center' => 'Left', 'right center' => 'Right' ],
		] );
		$this->add_control( 'link', [
			'label'       => 'Image Link',
			'type'        => Controls::URL,
			'description' => 'Optional: makes the image half clickable.',
		] );
		$this->add_control( 'fallback_a', [
			'label'       => 'Fallback Gradient From',
			'type'        => Controls::COLOR,
			'default'     => '#2b2b2b',
			'separator'   => 'before',
			'description' => 'Fills the image half while no image is set.',
		] );
		$this->add_control( 'fallback_b', [
			'label'     => 'Fallback Gradient To',
			'type'      => Controls::COLOR,
			'default'   => '#0b0b0b',
			// Editor only: the same gradient the front end draws (Thumbsync_Item_Block::bg_style()).
			'selectors' => [ '.editor-styles-wrapper {{WRAPPER}}::before' => 'background-image: radial-gradient(120% 100% at 50% 30%, {{fallback_a.VALUE}}, {{VALUE}} 75%);' ],
		] );
		$this->end_controls_section();

		/* STYLE */
		$this->start_controls_section( 'section_content', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'content_v', [
			'label'     => 'Vertical',
			'type'      => Controls::SELECT,
			'default'   => 'center',
			'options'   => [ 'flex-start' => 'Top', 'center' => 'Middle', 'flex-end' => 'Bottom', 'space-between' => 'Spread' ],
			'selectors' => [ '{{WRAPPER}}' => 'justify-content: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'content_h', [
			'label'     => 'Horizontal',
			'type'      => Controls::CHOOSE,
			'inline'    => true,
			'options'   => [
				'flex-start' => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center'     => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'flex-end'   => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'default'   => 'flex-start',
			'selectors' => [ '{{WRAPPER}}' => 'align-items: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'text_align', [
			'label'     => 'Text Align',
			'type'      => Controls::CHOOSE,
			'inline'    => true,
			'options'   => [
				'left'   => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'  => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'default'   => 'left',
			// --shelfgrid-ps-align is shared: the Slider Heading / Text / Buttons layers read it.
			'selectors' => [ '{{WRAPPER}}' => 'text-align: {{VALUE}}; --shelfgrid-ps-align: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'content_w', [
			'label'      => 'Content Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 200, 'max' => 1400 ] ],
			'default'    => [ 'size' => 640, 'unit' => 'px' ],
			// Zero specificity, so a block inside can still set its own max width.
			'selectors'  => [ ':where({{WRAPPER}}) > *' => 'max-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'padding', [
			'label'          => 'Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px', '%', 'em' ],
			'default'        => [ 'top' => 80, 'right' => 120, 'bottom' => 80, 'left' => 120, 'unit' => 'px', 'isLinked' => false ],
			'mobile_default' => [ 'top' => 30, 'right' => 24, 'bottom' => 30, 'left' => 24, 'unit' => 'px', 'isLinked' => false ],
			'selectors'      => [ '{{WRAPPER}}' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'gap', [
			'label'      => 'Space Between Blocks',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 120 ] ],
			'default'    => [ 'size' => 16, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}}' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'style_colors', [ 'label' => 'Colors', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'bg', [
			'label'       => 'Content Background',
			'type'        => Controls::COLOR,
			'description' => 'Empty: the slider\'s content background.',
			'selectors'   => [ '{{WRAPPER}}' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'text_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => '#282828',
			// --shelfgrid-ps-text is shared: the layer blocks inside read it.
			'selectors' => [ '{{WRAPPER}}' => '--shelfgrid-ps-text: {{VALUE}}; color: {{VALUE}};' ],
		] );
		$this->add_control( 'accent_color', [
			'label'     => 'Accent Color',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}}' => '--shelfgrid-ps-accent: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}
}
