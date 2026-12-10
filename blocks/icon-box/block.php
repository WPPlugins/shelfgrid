<?php
/**
 * Icon Box block, ported from Webangon Block's Info Box (Elementor Icon Box):
 * an icon or image, title + description, an optional "Learn more" link, and a
 * link target that can cover the title & icon or the whole box.
 *
 * Layout is control-driven: Icon Position (top / left / right, responsive)
 * writes flex-direction, and Vertical Alignment writes align-items for the
 * left / right positions. Every look is a Style tab control default;
 * icon-box.css keeps behaviour and structure only.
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

class Icon_Box_Block extends General_Block_Base {
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-icon-box';

	const BOX   = '{{WRAPPER}} .shelfgrid-icon-box__inner';
	const ICON  = '{{WRAPPER}} .shelfgrid-icon-box__icon';
	const TITLE = '{{WRAPPER}} .shelfgrid-icon-box__title';
	const TEXT  = '{{WRAPPER}} .shelfgrid-icon-box__text';
	const LINK  = '{{WRAPPER}} .shelfgrid-icon-box__link';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/icon-box/icon-box.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'icon-box';
	}

	public function get_title() {
		return 'Icon Box (ShelfGrid)';
	}

	public function get_icon() {
		return 'id-alt';
	}

	public function get_keywords() {
		return [ 'icon', 'box', 'icon box', 'info box', 'feature', 'card', 'shelfgrid' ];
	}

	/** @return bool Link set and applied to the whole box. */
	public function links_box() {
		return 'box' === ( $this->settings['link_to'] ?? '' ) && ! empty( $this->settings['link']['url'] );
	}

	protected function register_controls() {
		$this->register_content_controls();
		$this->register_box_style_controls();
		$this->register_icon_style_controls();
		$this->register_text_style_controls();
	}

	/* --- Content --------------------------------------------------------- */

	protected function register_content_controls() {
		$this->start_controls_section( 'section_content', [ 'label' => 'Content' ] );

		$this->add_control( 'media_type', [
			'label'   => 'Media',
			'type'    => Controls::CHOOSE,
			'inline'  => true,
			'toggle'  => false,
			'default' => 'icon',
			'options' => [
				'icon'  => [ 'title' => 'Icon', 'icon' => 'star' ],
				'image' => [ 'title' => 'Image', 'icon' => 'image' ],
			],
		] );
		$this->add_control( 'icon', [
			'label'       => 'Icon',
			'type'        => Controls::ICONS,
			'default'     => Icons::get( 'sparkle' ),
			'description' => 'An uploaded SVG takes the Icon colours too.',
			'condition'   => [ 'media_type' => 'icon' ],
		] );
		$this->add_control( 'image', [
			'label'     => 'Image',
			'type'      => Controls::MEDIA,
			'condition' => [ 'media_type' => 'image' ],
		] );
		$this->add_lazy_load_controls(
			[ 'media_type' => 'image' ],
			[ 'none' => 'Off (priority)' ],
			'Native: WordPress / browser lazy loading. After page load: the image loads Delay ms after the page has loaded, once near the viewport. Off: loads at once with high priority (for an above-the-fold box).'
		);
		$this->add_control( 'title', [
			'label'     => 'Title',
			'type'      => Controls::TEXT,
			'default'   => 'This is the heading',
			'separator' => 'before',
		] );
		$this->add_control( 'description', [
			'label'   => 'Description',
			'type'    => Controls::TEXTAREA,
			'default' => 'A short line about this feature.',
		] );
		$this->add_control( 'title_tag', [
			'label'   => 'Title HTML Tag',
			'type'    => Controls::SELECT,
			'inline'  => true,
			'default' => 'h3',
			'options' => [ 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'div' => 'div', 'p' => 'p' ],
		] );
		$this->add_control( 'link', [
			'label'     => 'Link',
			'type'      => Controls::URL,
			'separator' => 'before',
		] );
		$this->add_control( 'link_to', [
			'label'   => 'Link Applies To',
			'type'    => Controls::SELECT,
			'default' => 'text',
			'options' => [
				'text'  => 'Link text only',
				'title' => 'Title & icon',
				'box'   => 'Whole box',
			],
		] );
		$this->add_control( 'link_text', [
			'label'       => 'Link Text',
			'type'        => Controls::TEXT,
			'description' => 'Shown under the description, e.g. "Learn more". Leave empty for none.',
		] );

		$this->end_controls_section();
	}

	/* --- Style: box ------------------------------------------------------- */

	protected function register_box_style_controls() {
		$this->start_controls_section( 'section_box_style', [ 'label' => 'Box', 'tab' => Controls::TAB_STYLE ] );

		// Vertical Alignment (registered first) writes align-items for left / right; "top"
		// ends in align-items: stretch, so on a device where the icon goes on top that wins.
		$this->add_responsive_control( 'vertical_align', [
			'label'     => 'Vertical Alignment',
			'type'      => Controls::CHOOSE,
			'default'   => 'flex-start',
			'options'   => [
				'flex-start' => [ 'title' => 'Top', 'icon' => 'align-top' ],
				'center'     => [ 'title' => 'Middle', 'icon' => 'align-middle' ],
				'flex-end'   => [ 'title' => 'Bottom', 'icon' => 'align-bottom' ],
			],
			'description' => 'Where the icon sits beside the text (Icon Position Left / Right).',
			'selectors'   => [ self::BOX => 'align-items: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'position', [
			'label'                => 'Icon Position',
			'type'                 => Controls::CHOOSE,
			'toggle'               => false,
			'default'              => 'top',
			'options'              => [
				'left'  => [ 'title' => 'Left', 'icon' => 'arrow-left' ],
				'top'   => [ 'title' => 'Top', 'icon' => 'arrow-up' ],
				'right' => [ 'title' => 'Right', 'icon' => 'arrow-right' ],
			],
			'selectors_dictionary' => [
				'top'   => 'flex-direction: column; align-items: stretch',
				'left'  => 'flex-direction: row',
				'right' => 'flex-direction: row-reverse',
			],
			// A device that changes only the position carries its Vertical Alignment along.
			'selectors'            => [ self::BOX => 'align-items: {{vertical_align.VALUE}}; {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'align', [
			'label'     => 'Text Alignment',
			'type'      => Controls::CHOOSE,
			'options'   => [
				'left'   => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'  => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors' => [ self::BOX => 'text-align: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'gap', [
			'label'       => 'Icon Spacing',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'     => self::px( 16 ),
			'description' => 'Space between the icon and the text.',
			'selectors'   => [ self::BOX => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'box_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%' ],
			'selectors'  => [ self::BOX => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BACKGROUND, [
			'name'     => 'box_background',
			'selector' => self::BOX,
		] );
		$this->add_group_control( Group_Controls::BORDER, [
			'name'     => 'box_border',
			'selector' => self::BOX,
		] );
		$this->add_responsive_control( 'box_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'selectors'  => [ self::BOX => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; overflow: hidden;' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'     => 'box_shadow',
			'selector' => self::BOX,
		] );

		$this->end_controls_section();
	}

	/* --- Style: icon / image ---------------------------------------------- */

	protected function register_icon_style_controls() {
		$this->start_controls_section( 'section_icon_style', [ 'label' => 'Icon', 'tab' => Controls::TAB_STYLE ] );

		$this->add_responsive_control( 'icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 400 ] ],
			'default'    => self::px( 40 ),
			'selectors'  => [ self::ICON . ' svg, ' . self::ICON . ' img' => 'width: {{SIZE}}{{UNIT}}; height: auto;' ],
		] );
		$this->add_responsive_control( 'frame_size', [
			'label'       => 'Frame Size',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 400 ] ],
			'description' => 'A fixed square around the icon (give it a Background or Border below). Empty: the frame fits the icon plus Frame Padding.',
			'selectors'   => [ self::ICON => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'icon_padding', [
			'label'      => 'Frame Padding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'selectors'  => [ self::ICON => 'padding: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'icon_radius', [
			'label'      => 'Frame Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'selectors'  => [ self::ICON . ', ' . self::ICON . ' img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BORDER, [
			'name'     => 'icon_border',
			'label'    => 'Frame Border',
			'selector' => self::ICON,
		] );
		$this->add_control( 'icon_rotate', [
			'label'      => 'Rotate',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'deg' ],
			'range'      => [ 'deg' => [ 'min' => -360, 'max' => 360 ] ],
			'selectors'  => [ self::ICON . ' > *' => 'transform: rotate({{SIZE}}deg);' ],
		] );

		$this->start_controls_tabs( 'tabs_icon_colors' );

		$this->start_controls_tab( 'tab_icon_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'icon_color', [
			'label'     => 'Icon Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:accent',
			'selectors' => [ self::ICON => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_bg_color', [
			'label'     => 'Frame Background',
			'type'      => Controls::COLOR,
			'selectors' => [ self::ICON => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_icon_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'icon_hover_color', [
			'label'       => 'Icon Color',
			'type'        => Controls::COLOR,
			'description' => 'While the box is hovered.',
			'selectors'   => [ '{{WRAPPER}}:hover .shelfgrid-icon-box__icon' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_hover_bg_color', [
			'label'     => 'Frame Background',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}}:hover .shelfgrid-icon-box__icon' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_hover_border_color', [
			'label'     => 'Frame Border Color',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}}:hover .shelfgrid-icon-box__icon' => 'border-color: {{VALUE}};' ],
		] );
		$this->add_control( 'hover_animation', [
			'label'                => 'Hover Animation',
			'type'                 => Controls::SELECT,
			'default'              => '',
			'options'              => [ '' => 'None', 'grow' => 'Grow', 'shrink' => 'Shrink', 'float' => 'Float', 'sink' => 'Sink', 'rotate' => 'Rotate' ],
			'selectors_dictionary' => [ 'grow' => 'scale(1.1)', 'shrink' => 'scale(.9)', 'float' => 'translateY(-8px)', 'sink' => 'translateY(8px)', 'rotate' => 'rotate(15deg)' ],
			'selectors'            => [ '{{WRAPPER}}:hover .shelfgrid-icon-box__icon' => 'transform: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/* --- Style: title / description / link ------------------------------ */

	protected function register_text_style_controls() {
		$this->start_controls_section( 'section_content_style', [ 'label' => 'Content', 'tab' => Controls::TAB_STYLE ] );

		$this->add_control( 'heading_title', [ 'label' => 'Title', 'type' => Controls::HEADING ] );
		$this->add_control( 'title_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:secondary',
			'selectors' => [ self::TITLE => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'title_hover_color', [
			'label'       => 'Hover Color',
			'type'        => Controls::COLOR,
			'description' => 'While the box is hovered.',
			'selectors'   => [ '{{WRAPPER}}:hover .shelfgrid-icon-box__title' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'title_typography',
			'selector'       => self::TITLE,
			'fields_options' => [
				'font_size'   => [ 'default' => self::px( 18 ) ],
				'font_weight' => [ 'default' => '600' ],
				'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => '' ] ],
			],
		] );
		$this->add_responsive_control( 'title_spacing', [
			'label'      => 'Space Below',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ self::TITLE => 'margin: 0 0 {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'heading_description', [ 'label' => 'Description', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'description_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ self::TEXT => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'description_typography',
			'selector'       => self::TEXT,
			'fields_options' => [
				'font_size'   => [ 'default' => self::px( 15 ) ],
				'line_height' => [ 'default' => [ 'size' => 1.5, 'unit' => '' ] ],
			],
		] );

		$this->add_control( 'heading_link', [ 'label' => 'Link', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'link_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:accent',
			'selectors' => [ self::LINK => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'link_hover_color', [
			'label'     => 'Hover Color',
			'type'      => Controls::COLOR,
			'selectors' => [ self::LINK . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'link_typography',
			'selector'       => self::LINK,
			'fields_options' => [
				'font_size'   => [ 'default' => self::px( 15 ) ],
				'font_weight' => [ 'default' => '600' ],
			],
		] );
		$this->add_responsive_control( 'link_spacing', [
			'label'      => 'Space Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ self::LINK => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Icon_Box_Block() );
	}
);
