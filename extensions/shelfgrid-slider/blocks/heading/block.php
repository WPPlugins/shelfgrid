<?php
/**
 * Slider Heading: a heading layer (title, kicker, subtitle) built on the
 * framework controls. Wrap words in <em> to colour them with the slide accent.
 *
 * Every look is a control default written into the post CSS. Style presets
 * (Title, Display, Subtitle, Kicker) write their declarations through the
 * Style control at :where() strength, so the Typography / Color controls
 * always win over them. slider.css keeps only structure.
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

class Heading_Block extends Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	/** Title element. */
	const T = '{{WRAPPER}} .shelfgrid-ps-heading__title';

	public function get_name() {
		return 'ps-heading';
	}

	public function get_title() {
		return 'Slider Heading';
	}

	public function get_icon() {
		return 'heading';
	}

	public function get_description() {
		return 'Title, kicker or subtitle layer for ShelfGrid Slider slides.';
	}

	public function get_keywords() {
		return [ 'heading', 'title', 'kicker', 'slider', 'prime' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-psh-';
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	protected function register_controls() {
		$t = self::T;

		$this->start_controls_section( 'section_title', [ 'label' => 'Heading' ] );
		$this->add_control( 'title', [
			'label'       => 'Text',
			'type'        => Controls::TEXTAREA,
			'rows'        => 3,
			'default'     => 'Add your slide title',
			'description' => 'Wrap words in <em>…</em> to highlight them.',
		] );
		$this->add_control( 'preset', [
			'label'                => 'Style',
			'type'                 => Controls::SELECT,
			'default'              => 'title',
			'options'              => [
				'title'        => 'Title',
				'display'      => 'Display (huge, uppercase)',
				'subtitle'     => 'Subtitle',
				'kicker'       => 'Kicker (small caps above a title)',
				'pill'         => 'Pill tag (accent background)',
				'pill-outline' => 'Pill tag (outlined)',
				'none'         => 'Plain (theme heading)',
			],
			'description'          => 'A starting look. Style › Heading › Typography and Color override it.',
			// The class stays as a hook for the editor and site CSS.
			'prefix_class'         => 'shelfgrid-ps-heading--',
			// :where() keeps the preset at one class, as it was in slider.css, so the
			// Typography / Color controls (two classes) and theme rules that used to win still do.
			'selectors_dictionary' => [
				'title'    => 'font-size: clamp(2.2rem, 1.2rem + 4vw, 4.6rem); font-weight: 800; line-height: 1.04; letter-spacing: -0.02em',
				'display'  => 'font-size: clamp(2.8rem, 1rem + 7vw, 7.5rem); font-weight: 800; line-height: 0.95; letter-spacing: -0.035em; text-transform: uppercase',
				'subtitle' => 'font-size: clamp(1.2rem, 1rem + 1vw, 1.75rem); font-weight: 600; line-height: 1.3',
				'kicker'   => 'font-size: 0.8rem; font-weight: 600; letter-spacing: 0.22em; line-height: 1.4; text-transform: uppercase; color: var(--shelfgrid-ps-accent)',
				'pill'         => 'display: inline-block; padding: 5px 15px 4px; border-radius: 100px; background: var(--shelfgrid-ps-accent); color: #fff; font-size: 11px; font-weight: 600; line-height: 1.5; letter-spacing: 0.02em; text-transform: capitalize',
				'pill-outline' => 'display: inline-block; padding: 0 12px; border: 1px solid currentColor; border-radius: 100px; background: none; font-size: 12px; font-weight: 500; line-height: 26px; text-transform: uppercase',
				'none'         => '',
			],
			'selectors'            => [ '{{WRAPPER}} :where(.shelfgrid-ps-heading__title)' => '{{VALUE}};' ],
		] );
		$this->add_control( 'tag', [
			'label'   => 'HTML Tag',
			'type'    => Controls::SELECT,
			'default' => 'h2',
			'options' => [ 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'p' => 'p', 'div' => 'div', 'span' => 'span' ],
		] );
		$this->add_control( 'accent_line', [
			'label'        => 'Accent Line',
			'type'         => Controls::SELECT,
			'default'      => '',
			'options'      => [ '' => 'None', 'above' => 'Short line above', 'after' => 'Short line after (inline)' ],
			'prefix_class' => 'shelfgrid-ps-heading--line-',
		] );
		$this->add_control( 'link', [
			'label' => 'Link',
			'type'  => Controls::URL,
		] );
		$this->end_controls_section();

		/* STYLE: Heading (general) ---------------------------------------- */
		$this->start_controls_section( 'section_style', [ 'label' => 'Heading', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'align', [
			'label'       => 'Alignment',
			'type'        => Controls::CHOOSE,
			'options'     => [
				'left'   => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'  => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'description' => 'Empty: follows the slide.',
			// --shelfgrid-ps-align is shared with the slide and other layers' rules.
			'selectors'   => [ '{{WRAPPER}}' => 'text-align: {{VALUE}}; --shelfgrid-ps-align: {{VALUE}};' ],
		] );
		$this->add_control( 'color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty: the slide text colour (Kicker: the accent).',
			'selectors'   => [ $t . ', ' . $t . ' a' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'     => 'typography',
			'selector' => $t,
		] );
		$this->add_group_control( Group_Controls::TEXT_SHADOW, [
			'name'     => 'text_shadow',
			'selector' => $t,
		] );
		$this->add_control( 'fill_gradient', [
			'label'       => 'Gradient Text',
			'type'        => Controls::SWITCHER,
			'separator'   => 'before',
			'description' => 'Fills the letters with a two-colour gradient.',
		] );
		$this->add_control( 'fill_a', [
			'label'     => 'From',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'condition' => [ 'fill_gradient' => 'yes' ],
		] );
		$this->add_control( 'fill_b', [
			'label'     => 'To',
			'type'      => Controls::COLOR,
			'default'   => '#ffb547',
			'condition' => [ 'fill_gradient' => 'yes' ],
			'selectors' => [ $t => 'background-image: linear-gradient(100deg, {{fill_a.VALUE}}, {{VALUE}}); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;' ],
		] );
		$this->end_controls_section();

		/* STYLE: Accent line (Short line above) ---------------------------- */
		$this->start_controls_section( 'section_line', [
			'label'     => 'Accent Line',
			'tab'       => Controls::TAB_STYLE,
			'condition' => [ 'accent_line' => 'above' ],
		] );
		$this->add_control( 'line_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'var(--shelfgrid-ps-accent)',
			'condition' => [ 'accent_line' => 'above' ],
			// A background stripe, so it follows the text alignment (shared --shelfgrid-ps-align).
			'selectors' => [ $t => 'background-image: linear-gradient({{VALUE}}, {{VALUE}}); background-repeat: no-repeat; background-position: var(--shelfgrid-ps-align, left) top;' ],
		] );
		$this->add_responsive_control( 'line_width', [
			'label'      => 'Length',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 400 ] ],
			'default'    => self::px( 72 ),
			'condition'  => [ 'accent_line' => 'above' ],
			'selectors'  => [ $t => 'background-size: {{SIZE}}{{UNIT}} {{line_thickness.SIZE}}{{line_thickness.UNIT}};' ],
		] );
		$this->add_responsive_control( 'line_thickness', [
			'label'      => 'Thickness',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 20 ] ],
			'default'    => self::px( 3 ),
			'condition'  => [ 'accent_line' => 'above' ],
			'selectors'  => [ $t => 'background-size: {{line_width.SIZE}}{{line_width.UNIT}} {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'line_space', [
			'label'      => 'Space Below Line',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'    => self::px( 22 ),
			'condition'  => [ 'accent_line' => 'above' ],
			'description' => 'From the top of the line to the text.',
			'selectors'  => [ $t => 'padding-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* STYLE: Accent line (Short line after, inline) --------------------- */
		$after = [ 'accent_line' => 'after' ];
		$this->start_controls_section( 'section_line_after', [
			'label'     => 'Accent Line',
			'tab'       => Controls::TAB_STYLE,
			'condition' => $after,
		] );
		$this->add_control( 'line_after_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'var(--shelfgrid-ps-accent)',
			'condition' => $after,
			'selectors' => [ $t . '::after' => 'content: ""; flex: 0 0 auto; background: {{VALUE}};' ],
		] );
		$this->add_control( 'line_after_min', [
			'label'      => 'Length: Shortest',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 400 ] ],
			'default'    => self::px( 60 ),
			'condition'  => $after,
		] );
		$this->add_control( 'line_after_vw', [
			'label'       => 'Length: Screen Share (vw)',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'vw' ],
			'range'       => [ 'vw' => [ 'min' => 0, 'max' => 30, 'step' => 0.5 ] ],
			'default'     => [ 'size' => 7, 'unit' => 'vw' ],
			'description' => 'The line grows with the screen between the shortest and longest length.',
			'condition'   => $after,
			'selectors'   => [ $t . '::after' => 'width: clamp({{line_after_min.SIZE}}{{line_after_min.UNIT}}, {{SIZE}}{{UNIT}}, {{line_after_max.SIZE}}{{line_after_max.UNIT}});' ],
		] );
		$this->add_control( 'line_after_max', [
			'label'      => 'Length: Longest',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 400 ] ],
			'default'    => self::px( 90 ),
			'condition'  => $after,
		] );
		$this->add_responsive_control( 'line_after_thickness', [
			'label'      => 'Thickness',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 20 ] ],
			'default'    => self::px( 2 ),
			'condition'  => $after,
			'selectors'  => [ $t . '::after' => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'line_after_gap', [
			'label'      => 'Space Before Line',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => self::px( 12 ),
			'condition'  => $after,
			'selectors'  => [ $t => 'display: inline-flex; align-items: center; gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* STYLE: Highlight (words in <em>) --------------------------------- */
		$mark = $t . ' :is(em, mark)';
		$this->start_controls_section( 'section_highlight', [ 'label' => 'Highlight', 'tab' => Controls::TAB_STYLE ] );
		// Registered before Color so a chosen colour wins over the style's own.
		$this->add_control( 'highlight_style', [
			'label'                => 'Highlight Style',
			'type'                 => Controls::SELECT,
			'default'              => 'color',
			'options'              => [ 'color' => 'Colour only', 'underline' => 'Marker underline', 'italic' => 'Italic serif' ],
			'prefix_class'         => 'shelfgrid-ps-hl--',
			'selectors_dictionary' => [
				'color'     => 'font-style: normal; background: none; color: var(--shelfgrid-ps-accent)',
				'underline' => 'font-style: normal; background: linear-gradient(transparent 62%, color-mix(in srgb, var(--shelfgrid-ps-accent) 45%, transparent) 62%); color: inherit',
				'italic'    => 'background: none; color: var(--shelfgrid-ps-accent); font-family: Georgia, "Times New Roman", serif; font-style: italic; font-weight: 400',
			],
			'selectors'            => [ $mark => '{{VALUE}};' ],
		] );
		$this->add_control( 'highlight_color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Words in <em>. Empty: the slide accent colour.',
			'selectors'   => [ $mark => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}
}
