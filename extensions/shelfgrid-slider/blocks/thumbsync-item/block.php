<?php
/**
 * Thumb Sync Item: one item of the Thumb Sync Slider (container repeater).
 * Its Image fills the slider as the background, its Thumbnail (or the image)
 * appears in the thumbnail strip, and any blocks can be built inside it.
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

class Thumbsync_Item_Block extends Block_Base {

	public function get_name() {
		return 'ps-thumbsync-item';
	}

	public function get_title() {
		return 'Thumb Sync Item';
	}

	public function get_icon() {
		return 'format-image';
	}

	public function get_description() {
		return 'One item of a Thumb Sync Slider: a full-size background image, its thumbnail and any content blocks.';
	}

	public function supports_inner_blocks() {
		return true;
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-ptsi-';
	}

	public function get_wrapper_selector( $id ) {
		return '.shelfgrid-pts .shelfgrid-ps-thumbsync-item.' . $this->get_wrapper_prefix() . $id;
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
			'description' => 'Name in the item list (and the thumbnail\'s label for screen readers).',
		] );
		$this->add_control( 'image', [
			'label'       => 'Image (full size)',
			'type'        => Controls::MEDIA,
			'description' => 'Fills the whole slider behind this item\'s content.',
			// Editor only: the canvas shows the image behind the content you build.
			'selectors'   => [ '.editor-styles-wrapper {{WRAPPER}}' => 'background-image: url("{{URL}}");' ],
		] );
		$this->add_control( 'thumb', [
			'label'       => 'Thumbnail',
			'type'        => Controls::MEDIA,
			'description' => 'Shown in the thumbnail strip. Empty: a small copy of the image.',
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
			'default'     => '#2b2b2b',
			'separator'   => 'before',
			'description' => 'Fills the background (and thumbnail) while no image is set.',
		] );
		$this->add_control( 'fallback_b', [
			'label'   => 'Fallback Gradient To',
			'type'    => Controls::COLOR,
			'default' => '#0b0b0b',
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
			// --shelfgrid-ps-align is shared: the Slider Heading / Text / Buttons layers read it.
			'selectors' => [ '{{WRAPPER}}' => 'text-align: {{VALUE}}; --shelfgrid-ps-align: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'content_w', [
			'label'      => 'Content Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 200, 'max' => 1800 ] ],
			'default'    => [ 'size' => 900, 'unit' => 'px' ],
			// Zero specificity, so a block inside can still set its own max width.
			'selectors'  => [ ':where({{WRAPPER}}) > *' => 'max-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em' ],
			'default'    => [ 'top' => 100, 'right' => 40, 'bottom' => 160, 'left' => 40, 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}}' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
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
		$this->add_control( 'shade', [
			'label'       => 'Image Shade',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 0.9, 'step' => 0.01 ] ],
			'description' => 'Darkens this item\'s image. Empty: the slider\'s shade.',
			// The image layer is this item's sibling inside the slide.
			'selectors'   => [ '.shelfgrid-pts__slide:has(> :is({{WRAPPER}})) > .shelfgrid-pts__bg::after' => 'background-color: #000; opacity: {{SIZE}};' ],
		] );
		$this->add_control( 'text_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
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

	/**
	 * Background for the full-size image layer (or the fallback gradient).
	 *
	 * @param array  $settings Prepared item settings.
	 * @param string $which    'image' or 'thumb' (falls back to the image).
	 * @return string Escaped style attribute value.
	 */
	public static function bg_style( array $settings, $which = 'image' ) {
		$url = '';
		foreach ( 'thumb' === $which ? [ 'thumb', 'image' ] : [ 'image' ] as $key ) {
			$media = is_array( $settings[ $key ] ?? null ) ? $settings[ $key ] : [];
			if ( ! empty( $media['id'] ) ) {
				$url = (string) wp_get_attachment_image_url( (int) $media['id'], 'thumb' === $which ? 'medium' : 'full' );
			}
			if ( '' === $url && ! empty( $media['url'] ) ) {
				$url = (string) $media['url'];
			}
			if ( '' !== $url ) {
				break;
			}
		}
		$pos = in_array( $settings['image_position'] ?? '', [ 'center center', 'center top', 'center bottom', 'left center', 'right center' ], true ) ? $settings['image_position'] : 'center center';
		if ( '' !== $url ) {
			return esc_attr( 'background-image:url("' . esc_url_raw( $url ) . '");background-position:' . $pos );
		}
		$color = function ( $c, $fallback ) {
			$c = (string) $c;
			return preg_match( '/^(#[0-9a-f]{3,8}|rgba?\([\d\s.,%]+\))$/i', $c ) ? $c : $fallback;
		};
		return esc_attr( 'background-image:radial-gradient(120% 100% at 50% 30%,' . $color( $settings['fallback_a'] ?? '', '#2b2b2b' ) . ',' . $color( $settings['fallback_b'] ?? '', '#0b0b0b' ) . ' 75%)' );
	}
}
