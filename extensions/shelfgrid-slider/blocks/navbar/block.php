<?php
/**
 * Slider Prev · Dots · Next: one navigation bar made of a "Prev" button, a
 * line, the dots, a line and a "Next" button (Kimono). Synced with the slider
 * it sits in (or the nearest one / a named one) by the same code as the Slider
 * Arrows and Slider Pagination blocks, so it also drives the Hover Title and
 * Vertical Parallax sliders.
 *
 * Every look is a control default written per block; slider-src/130-nav-bar.css
 * keeps structure and the dot style presets only.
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

class Navbar_Block extends Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	const BTN    = '{{WRAPPER}} .shelfgrid-ps-navbar .shelfgrid-ps-nav-arrow';
	const HOVER  = '{{WRAPPER}} .shelfgrid-ps-navbar .shelfgrid-ps-nav-arrow:hover:not(:disabled), {{WRAPPER}} .shelfgrid-ps-navbar .shelfgrid-ps-nav-arrow:focus-visible';
	const DOT    = '{{WRAPPER}} .shelfgrid-ps-nav-pag__item::before';
	const ADOT   = '{{WRAPPER}} .shelfgrid-ps-nav-pag__item.is-active::before';
	const ARING  = '{{WRAPPER}}:where(:not(.shelfgrid-ps-navbar--dots-plain)) .shelfgrid-ps-nav-pag__item.is-active';
	const RING   = '{{WRAPPER}}:where(:not(.shelfgrid-ps-navbar--dots-number)) .shelfgrid-ps-nav-pag__item';
	const NUM    = '{{WRAPPER}}.shelfgrid-ps-navbar--dots-number .shelfgrid-ps-nav-pag__item';
	const ANUM   = '{{WRAPPER}}.shelfgrid-ps-navbar--dots-number .shelfgrid-ps-nav-pag__item.is-active';

	public function get_name() {
		return 'ps-nav-bar';
	}

	public function get_title() {
		return 'Slider Prev · Dots · Next';
	}

	public function get_icon() {
		return 'ellipsis';
	}

	public function get_description() {
		return 'A bar with Prev, the dots and Next (with optional lines between), synced with the slider it sits in (or the nearest one).';
	}

	public function get_keywords() {
		return [ 'navigation', 'arrows', 'dots', 'pagination', 'prev', 'next', 'slider', 'prime' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-psnb-';
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	private static function bi( $name, $path ) {
		return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => $path, 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_bar', [ 'label' => 'Prev · Dots · Next' ] );
		$this->add_control( 'prev_text', [
			'label'   => 'Prev Label',
			'type'    => Controls::TEXT,
			'default' => 'Prev',
		] );
		$this->add_control( 'next_text', [
			'label'   => 'Next Label',
			'type'    => Controls::TEXT,
			'default' => 'Next',
		] );
		$this->add_control( 'icons', [
			'label'   => 'Arrow Icons',
			'type'    => Controls::SELECT,
			'default' => '',
			'options' => [ '' => 'None (labels only)', 'outside' => 'Outside the labels (← Prev  Next →)', 'only' => 'Icons only (no labels)' ],
		] );
		$this->add_control( 'prev_icon', [
			'label'     => 'Prev Icon',
			'type'      => Controls::ICONS,
			'default'   => self::bi( 'arrow-left', '<path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8"/>' ),
			'condition' => [ 'icons!' => '' ],
		] );
		$this->add_control( 'next_icon', [
			'label'     => 'Next Icon',
			'type'      => Controls::ICONS,
			'default'   => self::bi( 'arrow-right', '<path fill-rule="evenodd" d="M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8"/>' ),
			'condition' => [ 'icons!' => '' ],
		] );
		$this->add_control( 'lines', [
			'label'   => 'Lines Between',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'dot_style', [
			'label'        => 'Dots',
			'type'         => Controls::SELECT,
			'default'      => 'ring',
			'options'      => [
				'ring'   => 'Dots, the active one in a ring',
				'rings'  => 'Rings around every dot',
				'plain'  => 'Plain dots (active brighter)',
				'number' => 'Numbers (01 02 03)',
			],
			'prefix_class' => 'shelfgrid-ps-navbar--dots-',
		] );
		$this->add_control( 'target', [
			'label'       => 'Slider CSS Class',
			'type'        => Controls::TEXT,
			'placeholder' => 'auto',
			'separator'   => 'before',
			'description' => 'Leave empty to drive the slider this block sits in (or the nearest one on the page).',
		] );
		$this->end_controls_section();

		/* General ------------------------------------------------------ */
		$this->start_controls_section( 'style_bar', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'gap', [
			'label'      => 'Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 120 ] ],
			'default'    => self::px( 24 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-navbar' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'tabs_bar_colors' );
		$this->start_controls_tab( 'tab_bar_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'default'     => '#ffffff',
			'description' => 'Labels, icons and (unless set under Dots) the dots.',
			'selectors'   => [
				'{{WRAPPER}} .shelfgrid-ps-navbar' => 'color: {{VALUE}};',
				self::DOT                          => 'background-color: {{VALUE}};',
				self::ARING                        => 'border-color: {{VALUE}};',
				self::ADOT                         => 'background-color: {{VALUE}};',
				self::NUM                          => 'color: {{VALUE}};',
				self::ANUM                         => 'color: {{VALUE}};',
			],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_bar_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'hover', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Prev / Next. Empty: the bar colour.',
			'selectors'   => [ self::HOVER => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'hover_opacity', [
			'label'     => 'Opacity',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'max'       => 1,
			'step'      => 0.05,
			'default'   => 0.75,
			'selectors' => [ self::HOVER => 'opacity: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_bar_disabled', [ 'label' => 'Disabled' ] );
		$this->add_control( 'disabled_opacity', [
			'label'       => 'Opacity',
			'type'        => Controls::NUMBER,
			'min'         => 0,
			'max'         => 1,
			'step'        => 0.05,
			'default'     => 0.35,
			'description' => 'Prev / Next at the first / last slide of a slider that does not loop.',
			'selectors'   => [ self::BTN . ':disabled' => 'opacity: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Prev / Next -------------------------------------------------- */
		$this->start_controls_section( 'style_buttons', [ 'label' => 'Prev / Next', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'btn_size', [
			'label'      => 'Prev / Next Box',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 140 ] ],
			'default'    => self::px( 60 ),
			'selectors'  => [ self::BTN => 'min-width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'btn_gap', [
			'label'          => 'Prev / Next Spacing',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 300 ] ],
			'default'        => self::px( 0 ),
			'mobile_default' => self::px( 0 ),
			'description'    => 'Extra space between Prev / Next and the rest of the bar.',
			'selectors'      => [
				'{{WRAPPER}} .shelfgrid-ps-navbar .shelfgrid-ps-nav-arrow--prev' => 'margin-right: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .shelfgrid-ps-navbar .shelfgrid-ps-nav-arrow--next' => 'margin-left: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_control( 'label_gap', [
			'label'      => 'Icon Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'description' => 'Between the icon and the label.',
			'selectors'  => [ self::BTN => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 60 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ self::BTN . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'icons!' => '' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'label_typography',
			'selector'       => '{{WRAPPER}} .shelfgrid-ps-navbar__label',
			'condition'      => [ 'icons!' => 'only' ],
			'fields_options' => [
				'font_size'      => [ 'default' => self::px( 13 ) ],
				'font_weight'    => [ 'default' => '600' ],
				'line_height'    => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
				'letter_spacing' => [ 'default' => [ 'size' => 0.04, 'unit' => 'em' ] ],
				'text_transform' => [ 'default' => 'uppercase' ],
			],
		] );
		$this->end_controls_section();

		/* Lines -------------------------------------------------------- */
		$this->start_controls_section( 'style_lines', [
			'label'      => 'Lines',
			'tab'        => Controls::TAB_STYLE,
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'lines', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'dot_style', 'operator' => '===', 'value' => 'rings' ],
				],
			],
		] );
		$this->add_responsive_control( 'line_w', [
			'label'          => 'Line Length',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px', 'vw' ],
			'range'          => [ 'px' => [ 'min' => 10, 'max' => 600 ] ],
			'default'        => self::px( 125 ),
			'mobile_default' => self::px( 43.75 ),
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-ps-navbar__line' => 'flex-basis: {{SIZE}}{{UNIT}};' ],
			'condition'      => [ 'lines' => 'yes' ],
		] );
		$this->add_control( 'line_h', [
			'label'      => 'Line Thickness',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 10 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-navbar__line' => 'height: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'lines' => 'yes' ],
		] );
		$this->add_control( 'line_color', [
			'label'       => 'Line Color',
			'type'        => Controls::COLOR,
			'default'     => 'rgba(255,255,255,0.3)',
			'description' => 'Also the outline of every dot with "Rings around every dot".',
			'selectors'   => [
				'{{WRAPPER}} .shelfgrid-ps-navbar__line' => 'background-color: {{VALUE}};',
				'{{WRAPPER}}.shelfgrid-ps-navbar--dots-rings .shelfgrid-ps-nav-pag__item:not(.is-active)' => 'border-color: {{VALUE}};',
			],
		] );
		$this->end_controls_section();

		/* Dots --------------------------------------------------------- */
		$this->start_controls_section( 'style_dots', [ 'label' => 'Dots', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'dot_size', [
			'label'      => 'Dot Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 2, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ self::DOT => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'dot_style!' => 'number' ],
		] );
		$this->add_responsive_control( 'ring_size', [
			'label'      => 'Ring Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 60 ] ],
			'default'    => self::px( 24 ),
			'selectors'  => [
				self::RING                                => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .shelfgrid-ps-navbar__dots' => 'min-height: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_control( 'ring_width', [
			'label'      => 'Ring Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [ self::RING => 'border-width: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'dot_style!' => 'number' ],
		] );
		$this->add_responsive_control( 'dot_gap', [
			'label'      => 'Dot Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-navbar .shelfgrid-ps-navbar__dots' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'active_scale', [
			'label'     => 'Active Scale',
			'type'      => Controls::NUMBER,
			'min'       => 0.5,
			'max'       => 3,
			'step'      => 0.05,
			'default'   => 1.1,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps-nav-pag__item.is-active' => 'transform: scale({{VALUE}});' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'number_typography',
			'selector'       => '{{WRAPPER}} .shelfgrid-ps-nav-pag__num',
			'condition'      => [ 'dot_style' => 'number' ],
			'fields_options' => [
				'font_size'      => [ 'default' => self::px( 15 ) ],
				'font_weight'    => [ 'default' => '600' ],
				'line_height'    => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
				'letter_spacing' => [ 'default' => [ 'size' => 0.06, 'unit' => 'em' ] ],
			],
		] );
		$this->start_controls_tabs( 'tabs_dots' );
		$this->start_controls_tab( 'tab_dots_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'dot_color', [
			'label'       => 'Dot Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty: the bar colour.',
			'selectors'   => [
				self::DOT => 'background-color: {{VALUE}};',
				self::NUM => 'color: {{VALUE}};',
			],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_dots_active', [ 'label' => 'Active' ] );
		$this->add_control( 'dot_active', [
			'label'       => 'Active Dot / Ring Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty: the bar colour.',
			'selectors'   => [
				self::ARING => 'border-color: {{VALUE}};',
				self::ADOT  => 'background-color: {{VALUE}};',
				self::ANUM  => 'color: {{VALUE}};',
			],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	public function get_icon_svg( $which ) {
		$icon = $this->settings[ $which . '_icon' ] ?? [];
		return is_array( $icon ) ? $this->get_icon_html( $icon ) : '';
	}
}
