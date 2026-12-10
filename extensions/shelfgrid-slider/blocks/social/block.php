<?php
/**
 * Slider Social: social / contact icons as a slide layer. Icons come from the
 * framework icon picker (Bootstrap Icons or an uploaded SVG), items from a
 * repeater. Sits in the flow or pinned to a slide edge (Astoria-style column).
 *
 * Every look is a control default written into the post CSS. slider.css keeps
 * the structure: direction, pinning (reads the shared --shelfgrid-ps-soc-offset),
 * vertical caption, tooltip placement and the hover effects.
 *
 * @package SHELFGRID_Prime_Slider
 */

namespace SHELFGRID_PS\Blocks;

use SHELFGRID_BC\Block_Base;
use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID_BC\Repeater;
use SHELFGRID_PS\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Social_Block extends Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	/** Icon link. */
	const LINK = '{{WRAPPER}} .shelfgrid-ps-social__link';

	/** Icon link inside a shape (any Shape but "Icon only"). */
	const BOXED = '{{WRAPPER}}:not(.shelfgrid-ps-social--shape-none) .shelfgrid-ps-social__link';

	/** Hover / keyboard focus without extra strength. */
	const HOVER = ':where(:hover, :focus-visible)';

	public function get_name() {
		return 'ps-social';
	}

	public function get_title() {
		return 'Slider Social';
	}

	public function get_icon() {
		return 'share';
	}

	public function get_description() {
		return 'Social or contact icons, in the flow or pinned to the slide edge.';
	}

	public function get_keywords() {
		return [ 'social', 'icons', 'share', 'follow', 'facebook', 'instagram', 'slider', 'prime' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-pss-';
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	/** Bootstrap Icons value for the picker (library, name, inner SVG). */
	private static function bi( $name, $path ) {
		return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => $path, 'id' => 0, 'url' => '' ];
	}

	/** @return array[] Default rows. */
	private static function default_items() {
		return [
			[
				'_id'   => 's1',
				'icon'  => self::bi( 'facebook', '<path d="M16 8.049c0-4.446-3.582-8.05-8-8.05C3.58 0-.002 3.603-.002 8.05c0 4.017 2.926 7.347 6.75 7.951v-5.625h-2.03V8.05H6.75V6.275c0-2.017 1.195-3.131 3.022-3.131.876 0 1.791.157 1.791.157v1.98h-1.009c-.993 0-1.303.621-1.303 1.258v1.51h2.218l-.354 2.326H9.25V16c3.824-.604 6.75-3.934 6.75-7.951"/>' ),
				'label' => 'Facebook',
				'link'  => [ 'url' => '#', 'is_external' => true, 'nofollow' => false ],
			],
			[
				'_id'   => 's2',
				'icon'  => self::bi( 'twitter-x', '<path d="M12.6.75h2.454l-5.36 6.142L16 15.25h-4.937l-3.867-5.07-4.425 5.07H.316l5.733-6.57L0 .75h5.063l3.495 4.633L12.601.75Zm-.86 13.028h1.36L4.323 2.145H2.865z"/>' ),
				'label' => 'X',
				'link'  => [ 'url' => '#', 'is_external' => true, 'nofollow' => false ],
			],
			[
				'_id'   => 's3',
				'icon'  => self::bi( 'linkedin', '<path d="M0 1.146C0 .513.526 0 1.175 0h13.65C15.474 0 16 .513 16 1.146v13.708c0 .633-.526 1.146-1.175 1.146H1.175C.526 16 0 15.487 0 14.854zm4.943 12.248V6.169H2.542v7.225zm-1.2-8.212c.837 0 1.358-.554 1.358-1.248-.015-.709-.52-1.248-1.342-1.248S2.4 3.226 2.4 3.934c0 .694.521 1.248 1.327 1.248zm4.908 8.212V9.359c0-.216.016-.432.08-.586.173-.431.568-.878 1.232-.878.869 0 1.216.662 1.216 1.634v3.865h2.401V9.25c0-2.22-1.184-3.252-2.764-3.252-1.274 0-1.845.7-2.165 1.193v.025h-.016l.016-.025V6.169h-2.4c.03.678 0 7.225 0 7.225z"/>' ),
				'label' => 'LinkedIn',
				'link'  => [ 'url' => '#', 'is_external' => true, 'nofollow' => false ],
			],
		];
	}

	protected function register_controls() {
		$link  = self::LINK;
		$boxed = self::BOXED;

		/* Items -------------------------------------------------------- */
		$this->start_controls_section( 'section_items', [ 'label' => 'Icons' ] );

		$r = new Repeater();
		$r->add_control( 'icon', [
			'label' => 'Icon',
			'type'  => Controls::ICONS,
		] );
		$r->add_control( 'label', [
			'label'       => 'Label',
			'type'        => Controls::TEXT,
			'default'     => 'Facebook',
			'description' => 'Screen-reader name, tooltip and (optionally) visible text.',
		] );
		$r->add_control( 'link', [
			'label'   => 'Link',
			'type'    => Controls::URL,
			'default' => [ 'url' => '#', 'is_external' => true, 'nofollow' => false ],
		] );
		$r->add_control( 'item_color', [
			'label'     => 'Icon Color',
			'type'      => Controls::COLOR,
			// Not while hovered, so the block's Hover colour still shows.
			'selectors' => [ '{{WRAPPER}} {{CURRENT_ITEM}} .shelfgrid-ps-social__link:where(:not(:hover, :focus-visible))' => 'color: {{VALUE}};' ],
		] );
		$r->add_control( 'item_bg', [
			'label'     => 'Hover Background',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}}:not(.shelfgrid-ps-social--shape-none) {{CURRENT_ITEM}} .shelfgrid-ps-social__link:hover, {{WRAPPER}}:not(.shelfgrid-ps-social--shape-none) {{CURRENT_ITEM}} .shelfgrid-ps-social__link:focus-visible' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'items', [
			'label'       => 'Icons',
			'type'        => Controls::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{ label }}',
			'default'     => self::default_items(),
		] );
		$this->add_control( 'show_labels', [
			'label'       => 'Show Labels',
			'type'        => Controls::SWITCHER,
			'description' => 'Text next to each icon (e.g. "Facebook").',
		] );
		$this->add_control( 'tooltips', [
			'label'     => 'Tooltips',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'show_labels' => '' ],
		] );
		$this->add_control( 'caption', [
			'label'       => 'Caption',
			'type'        => Controls::TEXT,
			'placeholder' => 'Follow us',
			'description' => 'Optional text before the icons, with a short line.',
		] );
		$this->end_controls_section();

		/* Layout ------------------------------------------------------- */
		$this->start_controls_section( 'section_layout', [ 'label' => 'Placement' ] );
		$this->add_control( 'position', [
			'label'        => 'Quick Placement',
			'type'         => Controls::SELECT,
			'default'      => 'flow',
			'options'      => [
				'flow'          => 'In the flow (a normal layer)',
				'left'          => 'Pinned: left edge, middle',
				'right'         => 'Pinned: right edge, middle',
				'bottom-left'   => 'Pinned: bottom left',
				'bottom-center' => 'Pinned: bottom center',
				'bottom-right'  => 'Pinned: bottom right',
				'top-right'     => 'Pinned: top right',
			],
			'prefix_class' => 'shelfgrid-ps-social--at-',
			'description'  => 'Pins the icons to a slide edge. For any other spot use Advanced › Position.',
		] );
		$this->add_control( 'direction', [
			'label'        => 'Direction',
			'type'         => Controls::CHOOSE,
			'inline'       => true,
			'toggle'       => false,
			'default'      => 'auto',
			'options'      => [
				'auto'   => [ 'title' => 'Auto (vertical on side edges)', 'icon' => 'layout' ],
				'row'    => [ 'title' => 'Horizontal', 'icon' => 'arrow-right' ],
				'column' => [ 'title' => 'Vertical', 'icon' => 'arrow-down' ],
			],
			'prefix_class' => 'shelfgrid-ps-social--dir-',
		] );
		$this->add_responsive_control( 'offset', [
			'label'       => 'Edge Offset',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', '%' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 200 ] ],
			'description' => 'Empty: 32px.',
			// Shared variable: the Fixed Over Slider layer rules read it too.
			'selectors'   => [ '{{WRAPPER}}' => '--shelfgrid-ps-soc-offset: {{SIZE}}{{UNIT}};' ],
			'condition'   => [ 'position!' => 'flow' ],
		] );
		$this->add_responsive_control( 'align', [
			'label'       => 'Alignment',
			'type'        => Controls::CHOOSE,
			'options'     => [
				'flex-start' => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center'     => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'flex-end'   => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'description' => 'Empty: follows the slide.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-ps-social__list' => 'justify-content: {{VALUE}};' ],
			'condition'   => [ 'position' => 'flow' ],
		] );
		$this->add_control( 'hide_mobile', [
			'label'     => 'Hide Pinned Icons On Mobile',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'position!' => 'flow' ],
			'selectors' => [ '@media (max-width: 767px) {{WRAPPER}}' => 'display: none !important;' ],
		] );
		$this->end_controls_section();

		/* STYLE: General ------------------------------------------------ */
		$this->start_controls_section( 'style_general', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'gap', [
			'label'       => 'Spacing',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'     => self::px( 14 ),
			'description' => 'Between the icons, and between the caption and the icons.',
			'selectors'   => [ '{{WRAPPER}}, {{WRAPPER}} .shelfgrid-ps-social__list' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* STYLE: Icons ------------------------------------------------- */
		$this->start_controls_section( 'style_icons', [ 'label' => 'Icons', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'shape', [
			'label'                => 'Shape',
			'type'                 => Controls::SELECT,
			'default'              => 'none',
			'options'              => [ 'none' => 'Icon only', 'circle' => 'Circle', 'rounded' => 'Rounded', 'square' => 'Square' ],
			'prefix_class'         => 'shelfgrid-ps-social--shape-',
			'selectors_dictionary' => [ 'circle' => 'border-radius: 999px', 'rounded' => 'border-radius: 10px', 'none' => '', 'square' => '' ],
			'selectors'            => [ $link => '{{VALUE}};' ],
		] );
		$this->add_responsive_control( 'icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 64 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [
				'{{WRAPPER}} .shelfgrid-ps-social__icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				// The shape's side padding centres the icon in the box.
				$boxed                                      => 'padding: 0 calc(({{box_size.SIZE}}{{box_size.UNIT}} - {{SIZE}}{{UNIT}}) / 2);',
			],
		] );
		$this->add_responsive_control( 'box_size', [
			'label'      => 'Box Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 100 ] ],
			'default'    => self::px( 40 ),
			'selectors'  => [ $boxed => 'min-width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; padding: 0 calc(({{SIZE}}{{UNIT}} - {{icon_size.SIZE}}{{icon_size.UNIT}}) / 2);' ],
			'condition'  => [ 'shape!' => 'none' ],
		] );
		$this->add_control( 'box_border_width', [
			'label'      => 'Border Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [ $boxed => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'shape!' => 'none' ],
		] );
		$this->add_responsive_control( 'label_gap', [
			'label'      => 'Icon To Label',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $link => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'tabs_icons' );
		$this->start_controls_tab( 'tab_icons_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty: the slide text colour.',
			'selectors'   => [ $link => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $boxed => 'background-color: {{VALUE}};' ],
			'condition' => [ 'shape!' => 'none' ],
		] );
		$this->add_control( 'border_color', [
			'label'     => 'Border',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ $boxed => 'border-color: {{VALUE}};' ],
			'condition' => [ 'shape!' => 'none' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_icons_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'color_hover', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'var(--shelfgrid-ps-accent)',
			'selectors' => [ $link . self::HOVER => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $boxed . ':hover, ' . $boxed . ':focus-visible' => 'background-color: {{VALUE}};' ],
			'condition' => [ 'shape!' => 'none' ],
		] );
		$this->add_control( 'hover_effect', [
			'label'        => 'Hover Effect',
			'type'         => Controls::SELECT,
			'default'      => 'lift',
			'options'      => [ '' => 'None', 'lift' => 'Lift', 'grow' => 'Grow', 'spin' => 'Spin' ],
			'prefix_class' => 'shelfgrid-ps-social--hover-',
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* STYLE: Labels ------------------------------------------------ */
		$this->start_controls_section( 'style_text', [
			'label'     => 'Labels',
			'tab'       => Controls::TAB_STYLE,
			'condition' => [ 'show_labels' => 'yes' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'label_typography',
			'label'          => 'Label Typography',
			'selector'       => '{{WRAPPER}} .shelfgrid-ps-social__label',
			'fields_options' => [
				'font_size'   => [ 'default' => [ 'size' => 0.875, 'unit' => 'rem' ] ],
				'font_weight' => [ 'default' => '600' ],
			],
		] );
		$this->end_controls_section();

		/* STYLE: Caption ----------------------------------------------- */
		$this->start_controls_section( 'style_caption', [
			'label'     => 'Caption',
			'tab'       => Controls::TAB_STYLE,
			'condition' => [ 'caption!' => '' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'caption_typography',
			'label'          => 'Caption Typography',
			'selector'       => '{{WRAPPER}} .shelfgrid-ps-social__caption',
			'fields_options' => [
				'font_size'      => [ 'default' => [ 'size' => 0.75, 'unit' => 'rem' ] ],
				'font_weight'    => [ 'default' => '600' ],
				'letter_spacing' => [ 'default' => [ 'size' => 0.18, 'unit' => 'em' ] ],
				'text_transform' => [ 'default' => 'uppercase' ],
			],
		] );
		$this->add_responsive_control( 'caption_gap', [
			'label'      => 'Text To Line',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-social__caption' => 'gap: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'caption!' => '' ],
		] );
		$this->add_control( 'line_color', [
			'label'     => 'Caption Line',
			'type'      => Controls::COLOR,
			'default'   => 'currentColor',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps-social__caption::after' => 'background: {{VALUE}};' ],
			'condition'  => [ 'caption!' => '' ],
		] );
		// Horizontal length / thickness at one class, so the vertical pair below wins on a side or column bar.
		$line  = '{{WRAPPER}} :where(.shelfgrid-ps-social__caption)::after';
		$vline = implode( ', ', array_map(
			static fn( $c ) => '{{WRAPPER}}.shelfgrid-ps-social--' . $c . ' .shelfgrid-ps-social__caption::after',
			[ 'at-left', 'at-right', 'dir-column' ]
		) );
		$this->add_control( 'line_length', [
			'label'       => 'Line Length',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 200 ] ],
			'default'     => self::px( 40 ),
			'description' => 'Horizontal caption.',
			'selectors'   => [ $line => 'width: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'caption!' => '' ],
		] );
		$this->add_control( 'line_thickness', [
			'label'       => 'Line Thickness',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 10 ] ],
			'default'     => self::px( 1 ),
			'description' => 'Horizontal caption.',
			'selectors'   => [ $line => 'height: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'caption!' => '' ],
		] );
		$this->add_control( 'line_length_v', [
			'label'       => 'Vertical Line Length',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 200 ] ],
			'default'     => self::px( 40 ),
			'description' => 'Caption on a left / right bar or in a column.',
			'selectors'   => [ $vline => 'height: {{SIZE}}{{UNIT}};' ],
			'condition'   => [ 'caption!' => '' ],
		] );
		$this->add_control( 'line_thickness_v', [
			'label'       => 'Vertical Line Thickness',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 10 ] ],
			'default'     => self::px( 1 ),
			'selectors'   => [ $vline => 'width: {{SIZE}}{{UNIT}};' ],
			'condition'   => [ 'caption!' => '' ],
		] );
		$this->add_control( 'line_opacity', [
			'label'     => 'Line Opacity',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ] ],
			'default'   => [ 'size' => 0.6, 'unit' => 'px' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps-social__caption::after' => 'opacity: {{SIZE}};' ],
			'condition'  => [ 'caption!' => '' ],
		] );
		$this->end_controls_section();

		/* STYLE: Tooltip ----------------------------------------------- */
		$tip = '{{WRAPPER}} .shelfgrid-ps-social__link[data-tip]::after';
		$this->start_controls_section( 'style_tooltip', [
			'label'     => 'Tooltip',
			'tab'       => Controls::TAB_STYLE,
			'condition' => [ 'tooltips' => 'yes', 'show_labels' => '' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'tooltip_typography',
			'label'          => 'Typography',
			'selector'       => $tip,
			'fields_options' => [
				'font_size'      => [ 'default' => self::px( 12 ) ],
				'font_weight'    => [ 'default' => '500' ],
				'line_height'    => [ 'default' => [ 'size' => 1.3, 'unit' => 'custom' ], 'size_units' => [ 'px', 'em', 'custom' ] ],
				'letter_spacing' => [ 'default' => self::px( 0 ) ],
				'text_transform' => [ 'default' => 'none' ],
			],
		] );
		$this->add_control( 'tooltip_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $tip => 'color: {{VALUE}};' ],
			'condition'  => [ 'tooltips' => 'yes', 'show_labels' => '' ],
		] );
		$this->add_control( 'tooltip_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(17, 17, 17, 0.9)',
			'selectors' => [ $tip => 'background: {{VALUE}};' ],
			'condition'  => [ 'tooltips' => 'yes', 'show_labels' => '' ],
		] );
		$this->add_control( 'tooltip_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 4, 9, 4, 9 ),
			'selectors'  => [ $tip => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			'condition'  => [ 'tooltips' => 'yes', 'show_labels' => '' ],
		] );
		$this->add_control( 'tooltip_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 5 ),
			'selectors'  => [ $tip => 'border-radius: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'tooltips' => 'yes', 'show_labels' => '' ],
		] );
		$this->end_controls_section();
	}
}
