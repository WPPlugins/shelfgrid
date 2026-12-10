<?php
/**
 * Section Badge block: the small outlined label above a section title, with an
 * icon on either side (themexriver Axisory "as-subtitle-1": "✦ About Us ✦").
 * Optional link; no animation.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\General_Block_Base;
use SHELFGRID\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Text_Badge_Block extends General_Block_Base {
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-text-badge';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/text-badge/text-badge.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'text-badge';
	}

	public function get_title() {
		return 'Section Badge (ShelfGrid)';
	}

	public function get_icon() {
		return 'tag';
	}

	public function get_keywords() {
		return [ 'badge', 'subtitle', 'label', 'eyebrow', 'tag', 'section title', 'shelfgrid' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_badge', [ 'label' => 'Badge' ] );
		$this->add_control( 'source', [
			'label'       => 'Content',
			'type'        => Controls::SELECT,
			'default'     => '',
			'options'     => [
				''               => 'Text',
				'cart_count'     => 'Cart item count',
				'cart_total'     => 'Cart subtotal',
				'wishlist_count' => 'Wishlist count',
				'compare_count'  => 'Compare count',
			],
			'description' => 'Cart values stay live: they update after every add to cart and in the Quick Cart.',
		] );
		$this->add_control( 'text', [
			'label'     => 'Text',
			'type'      => Controls::TEXT,
			'default'   => 'About Us',
			'condition' => [ 'source' => '' ],
		] );
		$this->add_control( 'icon_before', [
			'label'   => 'Icon Before',
			'type'    => Controls::ICONS,
			'default' => Icons::get( 'sparkle' ),
		] );
		$this->add_control( 'icon_after', [
			'label'   => 'Icon After',
			'type'    => Controls::ICONS,
			'default' => Icons::get( 'sparkle' ),
		] );
		$this->add_control( 'link', [
			'label' => 'Link',
			'type'  => Controls::URL,
		] );
		$this->add_control( 'tag', [
			'label'   => 'HTML Tag',
			'type'    => Controls::SELECT,
			'inline'  => true,
			'default' => 'div',
			'options' => [ 'div' => 'div', 'span' => 'span', 'p' => 'p', 'h6' => 'H6', 'h5' => 'H5', 'h4' => 'H4' ],
		] );
		$this->add_responsive_control( 'align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'inline'    => true,
			'options'   => [
				'left'   => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'  => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors' => [ '{{WRAPPER}}' => 'text-align: {{VALUE}};' ],
		] );
		$this->end_controls_section();
		$this->register_badge_style_controls();
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by part: Badge (the box and its text), then Icons. Every look is a control
	 * default here; text-badge.css keeps behaviour and structure only. Colours and the font
	 * follow the Global Kit (secondary colour, accent colour, accent font).
	 * ------------------------------------------------------------------ */

	protected function register_badge_style_controls() {
		$box  = '{{WRAPPER}} .shelfgrid-text-badge__inner';
		$icon = '{{WRAPPER}} .shelfgrid-text-badge__icon';

		/* Badge ----------------------------------------------------------- */
		$this->start_controls_section( 'section_box_style', [ 'label' => 'Badge', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'typography',
			'selector'       => $box,
			'fields_options' => [
				'font_family' => [ 'default' => 'global:accent' ],
				'font_size'   => [ 'default' => self::px( 15 ) ],
				'font_weight' => [ 'default' => '500' ],
				'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => '' ] ],
			],
		] );
		$this->start_controls_tabs( 'badge_style_tabs' );
		$this->start_controls_tab( 'badge_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'text_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:secondary',
			'selectors' => [ $box => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::BACKGROUND, [
			'name'     => 'background',
			'selector' => $box,
		] );
		// The line is the text colour at 22% by default, so it follows any Text Color.
		$this->add_line_border( 'border', $box, 'color-mix(in srgb, currentColor 22%, transparent)' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'badge_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'text_hover_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'selectors' => [ $box . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'border_hover_color', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'selectors' => [ $box . ':hover' => 'border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_responsive_control( 'radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'default'    => self::dims( 6, 6, 6, 6 ),
			'separator'  => 'before',
			'selectors'  => [ $box => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 4, 8, 4, 8 ),
			'selectors'  => [ $box => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Icons ----------------------------------------------------------- */
		$this->start_controls_section( 'section_icon_style', [ 'label' => 'Icons', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'icon_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:accent',
			'selectors' => [ $icon => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'icon_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 60 ] ],
			'default'    => self::px( 11 ),
			'selectors'  => [ $icon => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'gap', [
			'label'       => 'Gap',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'em' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'     => self::px( 6 ),
			'description' => 'Between the icons and the text.',
			'selectors'   => [ $box => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		// Icon box: a filled circle / square behind the icon (Axisory home-7 section labels).
		$this->add_responsive_control( 'icon_box_size', [
			'label'       => 'Box Size',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 12, 'max' => 80 ] ],
			'separator'   => 'before',
			'description' => 'Puts the icon in a box. Set a Box Background to fill it.',
			'selectors'   => [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; align-items: center; justify-content: center;' ],
		] );
		$this->add_control( 'icon_box_radius', [
			'label'      => 'Box Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'max' => 40 ] ],
			'selectors'  => [ $icon => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_box_bg', [
			'label'     => 'Box Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $icon => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Text_Badge_Block() );
	}
);
