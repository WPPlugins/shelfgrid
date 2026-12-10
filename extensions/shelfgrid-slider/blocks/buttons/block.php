<?php
/**
 * Slider Buttons: one layer holding one or more call-to-action buttons
 * (filled / outline / text link / expanding circle), built on the framework
 * controls.
 *
 * Every look is a control default written into the post CSS. The shape
 * controls (padding, rounding, border) skip the Text link and Expanding
 * circle variants, which draw no box. --shelfgrid-ps-btn-fg / -bg / -fg-hover
 * stay variables: the Expanding circle rules (another stylesheet section) read
 * them too.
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

class Buttons_Block extends Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	/** Every button. */
	const BTN = '{{WRAPPER}} .shelfgrid-ps-btn';

	/** Buttons that draw a box (not Text link / Expanding circle), kept at two classes. */
	const BOX = '{{WRAPPER}} .shelfgrid-ps-btn:where(:not(.shelfgrid-ps-btn--text, .shelfgrid-ps-btn--expand))';

	/** Hover / keyboard focus, kept at the strength of the normal state. */
	const HOVER = ':where(:hover, :focus-visible)';

	public function get_name() {
		return 'ps-buttons';
	}

	public function get_title() {
		return 'Slider Buttons';
	}

	public function get_icon() {
		return 'button';
	}

	public function get_description() {
		return 'One or more call-to-action buttons as a single slide layer.';
	}

	public function get_keywords() {
		return [ 'button', 'cta', 'link', 'slider', 'prime' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-psb-';
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	protected function register_controls() {
		$btn = self::BTN;
		$box = self::BOX;
		$list = '{{WRAPPER}} .shelfgrid-ps-buttons__list';

		$this->start_controls_section( 'section_buttons', [ 'label' => 'Buttons' ] );

		$r = new Repeater();
		$r->add_control( 'text', [
			'label'   => 'Text',
			'type'    => Controls::TEXT,
			'default' => 'Learn more',
		] );
		$r->add_control( 'link', [
			'label'   => 'Link',
			'type'    => Controls::URL,
			'default' => [ 'url' => '#' ],
		] );
		$r->add_control( 'variant', [
			'label'   => 'Style',
			'type'    => Controls::SELECT,
			'default' => 'filled',
			'options' => [ 'filled' => 'Filled', 'outline' => 'Outline', 'text' => 'Text link', 'expand' => 'Expanding circle (Paranoia)' ],
		] );
		$r->add_control( 'icon', [
			'label' => 'Icon',
			'type'  => Controls::ICONS,
		] );
		$r->add_control( 'icon_after', [
			'label'     => 'Icon After Text',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'icon[library]!' => '' ],
		] );

		$this->add_control( 'buttons', [
			'label'       => 'Buttons',
			'type'        => Controls::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{ text }}',
			'default'     => [
				[ '_id' => 'b1', 'text' => 'Get started', 'link' => [ 'url' => '#' ], 'variant' => 'filled' ],
				[ '_id' => 'b2', 'text' => 'Learn more', 'link' => [ 'url' => '#' ], 'variant' => 'outline' ],
			],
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
			'selectors'   => [ $list => 'justify-content: {{VALUE}};' ],
		] );
		$this->add_control( 'stack_mobile', [
			'label'        => 'Full Width On Mobile',
			'type'         => Controls::SWITCHER,
			'prefix_class' => 'shelfgrid-ps-buttons--stack-',
			'selectors'    => [
				'@media (max-width: 767px) {{WRAPPER}} .shelfgrid-ps-buttons__list' => 'flex-direction: column; align-items: stretch;',
				'@media (max-width: 767px) {{WRAPPER}} .shelfgrid-ps-btn'           => 'justify-content: center;',
			],
		] );
		$this->end_controls_section();

		/* STYLE: General --------------------------------------------------- */
		$this->start_controls_section( 'section_style', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'gap', [
			'label'      => 'Gap Between Buttons',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 14 ),
			'selectors'  => [ $list => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'typography',
			'selector'       => $btn,
			'fields_options' => [
				'font_size'   => [ 'default' => [ 'size' => 1, 'unit' => 'rem' ] ],
				'font_weight' => [ 'default' => '600' ],
				'line_height' => [ 'default' => [ 'size' => 1.2, 'unit' => 'custom' ], 'size_units' => [ 'px', 'em', 'custom' ] ],
			],
		] );
		$this->add_responsive_control( 'padding', [
			'label'       => 'Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px', 'em' ],
			'default'     => [ 'top' => '0.95', 'right' => '2', 'bottom' => '0.95', 'left' => '2', 'unit' => 'em', 'isLinked' => false ],
			'description' => 'Filled and Outline buttons.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-ps-btn:not(.shelfgrid-ps-btn--text):where(:not(.shelfgrid-ps-btn--expand))' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'radius', [
			'label'       => 'Border Radius',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 999 ] ],
			'default'     => self::px( 999 ),
			'description' => 'Filled and Outline buttons.',
			'selectors'   => [ $box => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'border_width', [
			'label'       => 'Outline Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'     => self::px( 2 ),
			'description' => 'Border of Filled and Outline buttons.',
			'selectors'   => [ $box => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'icon_gap', [
			'label'      => 'Icon Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'separator'  => 'before',
			'selectors'  => [ $btn => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'em', 'px' ],
			'range'      => [ 'em' => [ 'min' => 0.5, 'max' => 3, 'step' => 0.05 ], 'px' => [ 'min' => 6, 'max' => 48 ] ],
			'default'    => [ 'size' => 1, 'unit' => 'em' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-btn__icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* STYLE: Filled ---------------------------------------------------- */
		$filled = '{{WRAPPER}} .shelfgrid-ps-btn--filled';
		$this->start_controls_section( 'section_filled', [ 'label' => 'Filled', 'tab' => Controls::TAB_STYLE ] );
		$this->start_controls_tabs( 'tabs_filled' );
		$this->start_controls_tab( 'tab_filled_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'filled_color', [
			'label'       => 'Text',
			'type'        => Controls::COLOR,
			'description' => 'Empty: #111111.',
			// Shared variable: the Expanding circle variant reads it too.
			'selectors'   => [ '{{WRAPPER}}' => '--shelfgrid-ps-btn-fg: {{VALUE}};' ],
		] );
		$this->add_control( 'filled_bg', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'description' => 'Empty: the slide accent colour.',
			// Shared variable: the Expanding circle variant reads it too.
			'selectors'   => [ '{{WRAPPER}}' => '--shelfgrid-ps-btn-bg: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'     => 'shadow',
			'selector' => $filled,
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_filled_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'filled_color_hover', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'description' => 'Empty: the normal text colour.',
			// Shared variable: the Expanding circle variant reads it too.
			'selectors' => [ '{{WRAPPER}}' => '--shelfgrid-ps-btn-fg-hover: {{VALUE}};' ],
		] );
		$this->add_control( 'filled_bg_hover', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'description' => 'Empty: the normal background.',
			'selectors'   => [ $filled . self::HOVER => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'           => 'shadow_hover',
			'selector'       => $filled . self::HOVER,
			'fields_options' => [
				'box_shadow' => [ 'default' => [ 'horizontal' => 0, 'vertical' => 12, 'blur' => 30, 'spread' => 0, 'color' => 'rgba(0, 0, 0, 0.25)', 'position' => '' ] ],
			],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* STYLE: Outline / Text link --------------------------------------- */
		$outline = '{{WRAPPER}} .shelfgrid-ps-btn--outline';
		$this->start_controls_section( 'section_outline', [ 'label' => 'Outline', 'tab' => Controls::TAB_STYLE ] );
		$this->start_controls_tabs( 'tabs_outline' );
		$this->start_controls_tab( 'tab_outline_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'outline_color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Outline and Text link buttons. Empty: the slide text colour.',
			'selectors'   => [
				$outline                            => 'border-color: {{VALUE}}; color: {{VALUE}};',
				'{{WRAPPER}} .shelfgrid-ps-btn--text' => 'color: {{VALUE}};',
			],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_outline_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'outline_fill_hover', [
			'label'     => 'Fill',
			'type'      => Controls::COLOR,
			'default'   => 'var(--shelfgrid-ps-text)',
			'selectors' => [ $outline . self::HOVER => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );
		$this->add_control( 'outline_text_hover', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#111111',
			'selectors' => [ $outline . self::HOVER => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* STYLE: Text link ------------------------------------------------- */
		$text = '{{WRAPPER}} .shelfgrid-ps-btn--text';
		$this->start_controls_section( 'section_text_link', [ 'label' => 'Text Link', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'text_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '0.4', 'right' => '0', 'bottom' => '0.4', 'left' => '0', 'unit' => 'em', 'isLinked' => false ],
			'selectors'  => [ $text => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'text_underline', [
			'label'      => 'Underline',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'    => self::px( 2 ),
			'selectors'  => [ $text => 'box-shadow: inset 0 -{{SIZE}}{{UNIT}} 0 currentColor;' ],
		] );
		$this->end_controls_section();

		/* STYLE: Expanding circle ------------------------------------------ */
		$exp   = '{{WRAPPER}} .shelfgrid-ps-btn--expand';
		$slide = static function ( $label, $default, $max, array $selectors, array $extra = [] ) {
			return $extra + [
				'label'      => $label,
				'type'       => Controls::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => $max ] ],
				'default'    => [ 'size' => $default, 'unit' => 'px' ],
				'selectors'  => $selectors,
			];
		};
		$this->start_controls_section( 'section_expand', [
			'label' => 'Expanding Circle',
			'tab'   => Controls::TAB_STYLE,
		] );
		$this->add_responsive_control( 'expand_padding', [
			'label'       => 'Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px', 'em' ],
			'default'     => [ 'top' => '10', 'right' => '8', 'bottom' => '10', 'left' => '16', 'unit' => 'px', 'isLinked' => false ],
			'description' => 'Buttons set to "Expanding circle". The colours are the Filled ones.',
			'selectors'   => [ $exp => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'expand_circle_width', $slide( 'Circle Width', 40, 200, [ $exp . '::before' => 'width: {{SIZE}}{{UNIT}};' ] ) );
		$this->add_responsive_control( 'expand_circle_height', $slide( 'Circle Height', 50, 200, [ $exp . '::before' => 'height: {{SIZE}}{{UNIT}};' ] ) );
		$this->add_responsive_control( 'expand_circle_radius', $slide( 'Circle Rounding', 25, 100, [ $exp . '::before' => 'border-radius: {{SIZE}}{{UNIT}};' ] ) );
		$this->add_control( 'expand_overhang', $slide( 'Hover: Reach Past Text', 16, 80, [
			$exp . ':is(:hover, :focus-visible)::before' => 'width: calc(100% + {{SIZE}}{{UNIT}});',
		], [ 'description' => 'How far the circle runs past the button on hover.' ] ) );
		$this->add_control( 'expand_icon_shift', $slide( 'Icon Slide', 5, 30, [
			$exp . ' .shelfgrid-ps-btn__icon svg'        => 'transform: translateX(-{{SIZE}}{{UNIT}});',
			$exp . ':hover .shelfgrid-ps-btn__icon svg' => 'transform: translateX(0);',
		], [ 'description' => 'The icon starts this far left and slides into place on hover.' ] ) );
		$this->end_controls_section();
	}
}
