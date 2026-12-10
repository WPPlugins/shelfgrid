<?php
/**
 * Slider Title Track (ShelfGrid Slider "Sniper" skin): a centred, looping row of
 * the slides' titles (each slide's Title field) that glides along with the
 * slider. The active title sits in the middle; click any title to go there.
 * The first (or last) word can be filled in a highlight colour while the rest
 * is outlined. Bound by assets/slider.js.
 *
 * Every look is a control default written per block; slider-src/110-sniper-titles.css
 * keeps structure and motion only.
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

class Titles_Block extends Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	const ITEM    = '{{WRAPPER}} .shelfgrid-ps-tt__item';
	const OUTLINE = '{{WRAPPER}}.shelfgrid-ps-tt--outline .shelfgrid-ps-tt__title';
	/** Width of one title: the row minus the gaps between the titles in view, shared out. */
	const BASIS   = 'flex-basis: calc((100%% - %1$s * (%2$s - 1)) / %2$s);';

	public function get_name() {
		return 'ps-nav-titles';
	}

	public function get_title() {
		return 'Slider Title Track';
	}

	public function get_icon() {
		return 'editor-textcolor';
	}

	public function get_description() {
		return 'A sliding row of the slide titles, synced with the ShelfGrid Slider it sits in (or the nearest one). Click a title to go to that slide.';
	}

	public function get_keywords() {
		return [ 'titles', 'thumbs', 'navigation', 'text', 'outline', 'slider', 'prime', 'sniper' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-pstt-';
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_track', [ 'label' => 'Title Track' ] );
		$this->add_control( 'note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Titles come from each slide\'s <strong>Slide › Title</strong> field.',
		] );
		$this->add_control( 'highlight', [
			'label'   => 'Highlight Word',
			'type'    => Controls::SELECT,
			'default' => 'first',
			'options' => [ 'first' => 'First word', 'last' => 'Last word', 'none' => 'None' ],
		] );
		$this->add_control( 'target', [
			'label'       => 'Slider CSS Class',
			'type'        => Controls::TEXT,
			'placeholder' => 'auto',
			'separator'   => 'before',
			'description' => 'Leave empty to follow the slider this block sits in (or the nearest one on the page).',
		] );
		$this->end_controls_section();

		/* General ------------------------------------------------------ */
		$this->start_controls_section( 'style_general', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'per_view', [
			'label'           => 'Titles in View',
			'type'            => Controls::NUMBER,
			'min'             => 1,
			'max'             => 8,
			'step'            => 0.5,
			'default'         => 3.5,
			'tablet_default'  => 2.5,
			'mobile_default'  => 1.5,
			'selectors'       => [ self::ITEM => sprintf( self::BASIS, '{{gap.SIZE}}{{gap.UNIT}}', '{{VALUE}}' ) ],
		] );
		$this->add_responsive_control( 'gap', [
			'label'      => 'Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 120 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [
				'{{WRAPPER}} .shelfgrid-ps-tt__track' => 'gap: {{SIZE}}{{UNIT}};',
				self::ITEM                             => sprintf( self::BASIS, '{{SIZE}}{{UNIT}}', '{{per_view.VALUE}}' ),
			],
		] );
		$this->add_responsive_control( 'align', [
			'label'     => 'Text Alignment',
			'type'      => Controls::CHOOSE,
			'default'   => 'left',
			'options'   => [
				'left'   => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'  => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors' => [ self::ITEM => 'text-align: {{VALUE}};' ],
		] );
		$this->add_control( 'inactive_opacity', [
			'label'     => 'Inactive Opacity',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'max'       => 1,
			'step'      => 0.05,
			'default'   => 1,
			'selectors' => [ self::ITEM . ':not(.is-active)' => 'opacity: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Titles ------------------------------------------------------- */
		$this->start_controls_section( 'style_titles', [ 'label' => 'Titles', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'typography',
			'selector'       => '{{WRAPPER}} .shelfgrid-ps-tt__title',
			'fields_options' => [
				'font_family'    => [ 'default' => 'Oswald' ],
				'font_size'      => [ 'default' => self::px( 62 ) ],
				'font_weight'    => [ 'default' => '700' ],
				'line_height'    => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ],
				'text_transform' => [ 'default' => 'uppercase' ],
			],
		] );
		$this->add_control( 'fill', [
			'label'        => 'Text Style',
			'type'         => Controls::SELECT,
			'default'      => 'outline',
			'options'      => [ 'outline' => 'Outline', 'solid' => 'Solid' ],
			'prefix_class' => 'shelfgrid-ps-tt--',
		] );
		$this->add_control( 'color', [
			'label'     => 'Text / Outline Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [
				'{{WRAPPER}} .shelfgrid-ps-tt__title' => 'color: {{VALUE}};',
				self::OUTLINE                          => '-webkit-text-stroke-color: {{VALUE}};',
			],
		] );
		$this->add_control( 'stroke', [
			'label'      => 'Outline Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 4, 'step' => 0.1 ] ],
			'default'    => [ 'size' => 0.5, 'unit' => 'px' ],
			'selectors'  => [ self::OUTLINE => '-webkit-text-stroke-width: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'fill' => 'outline' ],
		] );
		$this->end_controls_section();

		/* Highlight ---------------------------------------------------- */
		$this->start_controls_section( 'style_highlight', [ 'label' => 'Highlight Word', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'highlight!' => 'none' ] ] );
		$this->start_controls_tabs( 'tabs_hl' );
		$this->start_controls_tab( 'tab_hl_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'hl_color', [
			'label'     => 'Highlight Color',
			'type'      => Controls::COLOR,
			'default'   => '#93c98e',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps-tt__hl' => 'color: {{VALUE}}; -webkit-text-fill-color: {{VALUE}};' ],
			'condition' => [ 'highlight!' => 'none' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_hl_active', [ 'label' => 'Active' ] );
		$this->add_control( 'hl_active', [
			'label'     => 'Active Highlight Color',
			'type'      => Controls::COLOR,
			'default'   => '#a6d2ff',
			'selectors' => [ self::ITEM . '.is-current .shelfgrid-ps-tt__hl, {{WRAPPER}} .shelfgrid-ps-tt:not(.is-ready) .shelfgrid-ps-tt__item.is-active .shelfgrid-ps-tt__hl' => 'color: {{VALUE}}; -webkit-text-fill-color: {{VALUE}};' ],
			'condition' => [ 'highlight!' => 'none' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}
}
