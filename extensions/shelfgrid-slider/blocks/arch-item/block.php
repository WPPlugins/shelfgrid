<?php
/**
 * Arch Item: one row of the Arch Slider repeater. The Image lives here (in the
 * main repeater); everything else is built in the editor as inner blocks.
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

class Arch_Item_Block extends Block_Base {

	public function get_name() {
		return 'ps-arch-item';
	}

	public function get_title() {
		return 'Arch Item';
	}

	public function get_icon() {
		return 'format-image';
	}

	public function get_description() {
		return 'One item of an Arch Slider: its image plus any content blocks.';
	}

	public function supports_inner_blocks() {
		return true;
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-pai-';
	}

	public function get_wrapper_selector( $id ) {
		return '.shelfgrid-ps-arch .shelfgrid-ps-arch-item.' . $this->get_wrapper_prefix() . $id;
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
			'description' => 'Shown in the arch and in the prev / next pills.',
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
			'default'     => '#f2b705',
			'separator'   => 'before',
			'description' => 'Fills the arch while no image is set.',
		] );
		$this->add_control( 'fallback_b', [
			'label'   => 'Fallback Gradient To',
			'type'    => Controls::COLOR,
			'default' => '#d98e04',
		] );
		$this->end_controls_section();

		/* STYLE */
		$this->start_controls_section( 'section_content', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'content_v', [
			'label'     => 'Vertical',
			'type'      => Controls::SELECT,
			'default'   => 'space-between',
			'options'   => [ 'flex-start' => 'Top', 'center' => 'Middle', 'flex-end' => 'Bottom', 'space-between' => 'Spread (first block top, last block bottom)' ],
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
			'default'   => 'center',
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
			'default'   => 'center',
			'selectors' => [ '{{WRAPPER}}' => 'text-align: {{VALUE}}; --shelfgrid-ps-align: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'padding', [
			'label'          => 'Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px', '%', 'em' ],
			'default'        => [ 'top' => 50, 'right' => 20, 'bottom' => 40, 'left' => 20, 'unit' => 'px', 'isLinked' => false ],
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
		$this->add_control( 'text_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}}' => '--shelfgrid-ps-text: {{VALUE}}; color: {{VALUE}};' ],
		] );
		$this->add_control( 'accent_color', [
			'label'     => 'Accent Color',
			'type'      => Controls::COLOR,
			'default'   => '#3779f2',
			'selectors' => [ '{{WRAPPER}}' => '--shelfgrid-ps-accent: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	/**
	 * Inline background for the image layers (image or fallback gradient).
	 *
	 * @param array $settings Prepared item settings.
	 * @return string Escaped style attribute value.
	 */
	public static function image_style( array $settings ) {
		$media = is_array( $settings['image'] ?? null ) ? $settings['image'] : [];
		$url   = '';
		if ( ! empty( $media['id'] ) ) {
			$url = (string) wp_get_attachment_image_url( (int) $media['id'], 'full' );
		}
		if ( '' === $url && ! empty( $media['url'] ) ) {
			$url = (string) $media['url'];
		}
		$pos = in_array( $settings['image_position'] ?? '', [ 'center center', 'center top', 'center bottom', 'left center', 'right center' ], true ) ? $settings['image_position'] : 'center center';
		if ( '' !== $url ) {
			return esc_attr( 'background-image:url("' . esc_url_raw( $url ) . '");background-position:' . $pos );
		}
		$color = function ( $c, $fallback ) {
			$c = (string) $c;
			return preg_match( '/^(#[0-9a-f]{3,8}|rgba?\([\d\s.,%]+\))$/i', $c ) ? $c : $fallback;
		};
		return esc_attr( 'background-image:linear-gradient(160deg,' . $color( $settings['fallback_a'] ?? '', '#f2b705' ) . ',' . $color( $settings['fallback_b'] ?? '', '#d98e04' ) . ')' );
	}
}
