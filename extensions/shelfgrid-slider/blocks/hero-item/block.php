<?php
/**
 * Hero Grow Item: one item of the Hero Grow Slider (container repeater row).
 * A container for any blocks (the content); its Image is both the full-frame
 * background and the thumbnail it grows from.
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

class Hero_Item_Block extends Block_Base {

	public function get_name() {
		return 'ps-hero-item';
	}

	public function get_title() {
		return 'Hero Grow Item';
	}

	public function get_icon() {
		return 'format-image';
	}

	public function get_description() {
		return 'One item of a Hero Grow Slider: an image plus any content.';
	}

	public function supports_inner_blocks() {
		return true;
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-phi-';
	}

	/** Beats the parent's `.shelfgrid-phs-x .shelfgrid-ps-hero-item` defaults. */
	public function get_wrapper_selector( $id ) {
		return '.shelfgrid-ps-hero .shelfgrid-ps-hero-item.' . $this->get_wrapper_prefix() . $id;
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
			'description' => 'Name in the item list and the thumbnail\'s accessible name.',
		] );
		$this->add_control( 'image', [
			'label'       => 'Image',
			'type'        => Controls::MEDIA,
			'description' => 'Fills the frame when the item is active, and is its thumbnail.',
			// One class more than the fallback gradient below, so a set image wins over it.
			'selectors'   => [ '{{WRAPPER}}.shelfgrid-ps-hero-item' => 'background-image: url("{{URL}}");' ],
		] );
		$this->add_responsive_control( 'image_position', [
			'label'     => 'Image Focus',
			'type'      => Controls::SELECT,
			'default'   => 'center center',
			'options'   => [ 'center center' => 'Center', 'center top' => 'Top', 'center bottom' => 'Bottom', 'left center' => 'Left', 'right center' => 'Right' ],
			'selectors' => [ '{{WRAPPER}}' => 'background-position: {{VALUE}};' ],
		] );
		$this->add_control( 'fallback_a', [
			'label'       => 'Fallback Gradient From',
			'type'        => Controls::COLOR,
			'default'     => '#1f4e5f',
			'separator'   => 'before',
			'description' => 'Used while no image is set (frame and thumbnail).',
		] );
		$this->add_control( 'fallback_b', [
			'label'     => 'Fallback Gradient To',
			'type'      => Controls::COLOR,
			'default'   => '#7fb8c2',
			'selectors' => [ '{{WRAPPER}}' => 'background-color: {{fallback_a.VALUE}}; background-image: linear-gradient(135deg, {{fallback_a.VALUE}}, {{VALUE}});' ],
		] );
		$this->end_controls_section();

		/* STYLE */
		$this->start_controls_section( 'section_content', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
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
		$this->add_responsive_control( 'content_v', [
			'label'     => 'Vertical',
			'type'      => Controls::CHOOSE,
			'inline'    => true,
			'options'   => [
				'flex-start' => [ 'title' => 'Top', 'icon' => 'align-top' ],
				'center'     => [ 'title' => 'Middle', 'icon' => 'align-middle' ],
				'flex-end'   => [ 'title' => 'Bottom', 'icon' => 'align-bottom' ],
			],
			'default'   => 'center',
			'selectors' => [ '{{WRAPPER}}' => 'justify-content: {{VALUE}};' ],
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
		$this->add_responsive_control( 'content_width', [
			'label'      => 'Content Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 200, 'max' => 1200 ] ],
			'default'    => [ 'size' => 650, 'unit' => 'px' ],
			// Zero specificity, so a layer's own Max Width control still wins.
			'selectors'  => [ ':where({{WRAPPER}}) > *' => 'max-width: min(100%, {{SIZE}}{{UNIT}});' ],
		] );
		$this->add_responsive_control( 'padding', [
			'label'          => 'Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px', '%', 'em' ],
			'default'        => [ 'top' => 60, 'right' => 60, 'bottom' => 60, 'left' => 60, 'unit' => 'px', 'isLinked' => true ],
			'mobile_default' => [ 'top' => 32, 'right' => 24, 'bottom' => 32, 'left' => 24, 'unit' => 'px', 'isLinked' => false ],
			'selectors'      => [ '{{WRAPPER}}' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'gap', [
			'label'      => 'Space Between Layers',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'    => [ 'size' => 24, 'unit' => 'px' ],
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

		$this->start_controls_section( 'section_overlay', [ 'label' => 'Overlay', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'overlay_a', [
			'label'       => 'Overlay Start',
			'type'        => Controls::COLOR,
			'default'     => 'rgba(0,0,0,0.55)',
			'description' => 'Darkens the text side so it stays readable.',
		] );
		$this->add_control( 'overlay_b', [
			'label'   => 'Overlay End',
			'type'    => Controls::COLOR,
			'default' => 'rgba(0,0,0,0)',
		] );
		$this->add_control( 'overlay_angle', [
			'label'      => 'Overlay Angle',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'deg' ],
			'range'      => [ 'deg' => [ 'min' => 0, 'max' => 360 ] ],
			'default'    => [ 'size' => 90, 'unit' => 'deg' ],
			'selectors'  => [ '{{WRAPPER}}::before' => 'background: linear-gradient({{SIZE}}deg, {{overlay_a.VALUE}} 0%, {{overlay_b.VALUE}} 65%);' ],
		] );
		$this->end_controls_section();
	}

	/**
	 * Thumbnail markup for a row (image, or the fallback gradient).
	 *
	 * @param array $settings Prepared item settings.
	 * @return string
	 */
	public static function thumb_html( array $settings ) {
		$media = is_array( $settings['image'] ?? null ) ? $settings['image'] : [];
		if ( ! empty( $media['id'] ) ) {
			$img = wp_get_attachment_image( (int) $media['id'], 'medium_large', false, [ 'class' => 'shelfgrid-phs__thumb-img', 'loading' => 'lazy', 'alt' => '' ] );
			if ( $img ) {
				return $img;
			}
		}
		if ( ! empty( $media['url'] ) ) {
			return '<img class="shelfgrid-phs__thumb-img" src="' . esc_url( $media['url'] ) . '" alt="" loading="lazy" />';
		}
		$color = function ( $c, $fallback ) {
			$c = (string) $c;
			return preg_match( '/^(#[0-9a-f]{3,8}|rgba?\([\d\s.,%]+\))$/i', $c ) ? $c : $fallback;
		};
		$a = $color( $settings['fallback_a'] ?? '', '#1f4e5f' );
		$b = $color( $settings['fallback_b'] ?? '', '#7fb8c2' );
		return '<span class="shelfgrid-phs__thumb-img" style="background:linear-gradient(135deg,' . esc_attr( $a ) . ',' . esc_attr( $b ) . ')"></span>';
	}
}
