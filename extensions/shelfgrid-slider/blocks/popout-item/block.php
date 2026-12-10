<?php
/**
 * Pop-out Item: one item of the Pop-out Slider (container repeater). Its
 * Image fills the frame and the blurred backdrop; any blocks built inside it
 * sit in the frame.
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

class Popout_Item_Block extends Block_Base {

	public function get_name() {
		return 'ps-popout-item';
	}

	public function get_title() {
		return 'Pop-out Item';
	}

	public function get_icon() {
		return 'format-image';
	}

	public function get_description() {
		return 'One item of a Pop-out Slider: an image (framed and blurred behind) and any content blocks.';
	}

	public function supports_inner_blocks() {
		return true;
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-ppoi-';
	}

	public function get_wrapper_selector( $id ) {
		return '.shelfgrid-ps-popout-item.' . $this->get_wrapper_prefix() . $id;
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
			'description' => 'Fills the frame, and the blurred background behind it.',
			// Editor only: the canvas shows the image behind the content you build.
			'selectors'   => [ '.editor-styles-wrapper {{WRAPPER}}' => 'background-image: url("{{URL}}");' ],
		] );
		$this->add_control( 'image_position', [
			'label'   => 'Image Focus',
			'type'    => Controls::SELECT,
			'default' => 'center center',
			'options' => [ 'center center' => 'Center', 'center top' => 'Top', 'center bottom' => 'Bottom', 'left center' => 'Left', 'right center' => 'Right' ],
		] );
		$this->add_control( 'fallback_a', [
			'label'       => 'Fallback Gradient From',
			'type'        => Controls::COLOR,
			'default'     => '#8a8a8a',
			'separator'   => 'before',
			'description' => 'Used while no image is set.',
		] );
		$this->add_control( 'fallback_b', [
			'label'   => 'Fallback Gradient To',
			'type'    => Controls::COLOR,
			'default' => '#3a3a3a',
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
			'selectors' => [ '{{WRAPPER}}' => 'text-align: {{VALUE}}; --shelfgrid-ps-align: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'content_w', [
			'label'      => 'Content Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 200, 'max' => 1800 ] ],
			'default'    => [ 'size' => 1344, 'unit' => 'px' ],
			// Zero specificity, so a layer's own Max Width control still wins.
			'selectors'  => [ ':where({{WRAPPER}}) > *' => 'max-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'padding', [
			'label'          => 'Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ '%', 'px', 'em' ],
			'default'        => [ 'top' => 8, 'right' => 15, 'bottom' => 8, 'left' => 15, 'unit' => '%', 'isLinked' => false ],
			'mobile_default' => [ 'top' => 30, 'right' => 30, 'bottom' => 30, 'left' => 30, 'unit' => 'px', 'isLinked' => true ],
			'description'    => 'Inside the full-size frame (it is then scaled down with the frame).',
			'selectors'      => [ '{{WRAPPER}}' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'gap', [
			'label'      => 'Space Between Blocks',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 120 ] ],
			'default'    => [ 'size' => 0, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}}' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'text_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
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
