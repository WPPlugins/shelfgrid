<?php
/**
 * Grid / carousel layout shared by the blocks that offer both (Product Categories, Product List):
 * the Layout / Columns / Gap controls, the Slider section, the Arrows & Dots style section,
 * Splide options and the wrapper markup. The carousel is shelfgrid' bundled Splide,
 * mounted by assets/js/carousel.js from data-shelfgrid-splide; assets/carousel.css styles the
 * arrows, dots and the pre-mount row.
 *
 * Markup: grid     <div class="shelfgrid-grid shelfgrid-d-grid"> item … </div>
 *         carousel <div class="splide shelfgrid-carousel" data-shelfgrid-splide="{…}"><div class="splide__track">
 *                    <ul class="splide__list"><li class="splide__slide"> item </li> …</ul></div></div>
 *
 * The columns and gap are CSS variables on the wrapper (--shelfgrid-cols, --shelfgrid-gap), used by the
 * grid and by the carousel before it mounts; Splide gets the same numbers as perPage / gap.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Carousel_Layout {

	/**
	 * Layout, Columns and Gap controls, added to the block's own Layout section.
	 *
	 * @param string $layout Default layout: grid | slider.
	 * @param int[]  $cols   Desktop, tablet, mobile columns.
	 * @param int[]  $gap    Desktop and mobile gap (px).
	 */
	protected function add_carousel_layout_controls( $layout, array $cols, array $gap ) {
		$this->add_control( 'layout', [
			'label'   => 'Layout',
			'type'    => Controls::CHOOSE,
			'inline'  => true,
			'toggle'  => false,
			'default' => $layout,
			'options' => [
				'grid'   => [ 'title' => 'Grid', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>' ],
				'slider' => [ 'title' => 'Carousel', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><rect x="6" y="5" width="12" height="14" rx="1.5"/><path d="M3 8v8M21 8v8"/></svg>' ],
			],
		] );
		$this->add_responsive_control( 'columns', [
			'label'          => 'Columns',
			'type'           => Controls::NUMBER,
			'inline'         => true,
			'default'        => $cols[0],
			'tablet_default' => $cols[1],
			'mobile_default' => $cols[2],
			'min'            => 1,
			'max'            => 10,
			'selectors'      => [ '{{WRAPPER}}' => '--shelfgrid-cols: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'gap', [
			'label'          => 'Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'        => [ 'size' => $gap[0], 'unit' => 'px' ],
			'mobile_default' => [ 'size' => $gap[1], 'unit' => 'px' ],
			'selectors'      => [ '{{WRAPPER}}' => '--shelfgrid-gap: {{SIZE}}{{UNIT}};' ],
		] );
	}

	/** The Slider section (Content tab), shown for the carousel layout. */
	protected function register_slider_controls() {
		$this->start_controls_section( 'section_slider', [ 'label' => 'Carousel', 'condition' => [ 'layout' => 'slider' ] ] );
		$this->add_control( 'arrows', [
			'label'   => 'Arrows',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'arrows_hover', [
			'label'       => 'Arrows Only on Hover',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Touch screens always show them.',
			'condition'   => [ 'arrows' => 'yes' ],
		] );
		$this->add_control( 'dots', [
			'label'   => 'Dots',
			'type'    => Controls::SWITCHER,
			'default' => '',
		] );
		$this->add_control( 'per_move', [
			'label'   => 'Arrows Move',
			'type'    => Controls::SELECT,
			'inline'  => true,
			'default' => 'page',
			'options' => [ 'page' => 'A full page', 'one' => 'One card' ],
		] );
		$this->add_control( 'loop', [
			'label'   => 'Loop',
			'type'    => Controls::SWITCHER,
			'default' => '',
		] );
		$this->add_control( 'autoplay', [
			'label'   => 'Autoplay',
			'type'    => Controls::SWITCHER,
			'default' => '',
		] );
		$this->add_control( 'autoplay_delay', [
			'label'     => 'Autoplay Delay (ms)',
			'type'      => Controls::NUMBER,
			'inline'    => true,
			'default'   => 4000,
			'min'       => 1000,
			'max'       => 20000,
			'step'      => 500,
			'condition' => [ 'autoplay' => 'yes' ],
		] );
		$this->add_control( 'pause_hover', [
			'label'     => 'Pause on Hover',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'autoplay' => 'yes' ],
		] );
		$this->add_control( 'speed', [
			'label'   => 'Speed (ms)',
			'type'    => Controls::NUMBER,
			'inline'  => true,
			'default' => 500,
			'min'     => 100,
			'max'     => 3000,
			'step'    => 50,
		] );
		$this->end_controls_section();
	}

	/** The Arrows & Dots section (Style tab), shown for the carousel layout. */
	/**
	 * @param callable|null $extra Adds block-specific arrow controls, after the arrow shadow.
	 */
	protected function register_slider_style_controls( $extra = null ) {
		// One class more than carousel.css's defaults, which need normal specificity to beat
		// themes' global button styles (Hello Elementor colours every button pink).
		$a = '{{WRAPPER}} .shelfgrid-carousel .splide__arrow';

		$this->start_controls_section( 'section_nav_style', [ 'label' => 'Arrows & Dots', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'layout' => 'slider' ] ] );
		$this->add_control( 'arrow_size', [
			'label'      => 'Arrow Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 80 ] ],
			'selectors'  => [ $a => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'arrow_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 48 ] ],
			'selectors'  => [ $a . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'arrow_offset', [
			'label'       => 'Horizontal Offset',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => -80, 'max' => 40 ] ],
			'description' => 'Negative values move the arrows outside the cards.',
			'selectors'   => [ '{{WRAPPER}}' => '--shelfgrid-arrow-x: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'arrow_tabs' );
		$this->start_controls_tab( 'arrow_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'arrow_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'selectors' => [ $a => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'arrow_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $a => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'arrow_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'arrow_hover_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'selectors' => [ $a . ':hover:not(:disabled)' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'arrow_hover_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $a . ':hover:not(:disabled)' => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'arrow_radius', [
			'label'      => 'Arrow Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ], '%' => [ 'min' => 0, 'max' => 50 ] ],
			'separator'  => 'before',
			'selectors'  => [ $a => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'     => 'arrow_shadow',
			'selector' => $a,
		] );
		if ( is_callable( $extra ) ) {
			$extra( $this );
		}
		$this->add_control( 'dots_heading', [ 'label' => 'Dots', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'dots' => 'yes' ] ] );
		$this->add_control( 'dot_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'condition' => [ 'dots' => 'yes' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-carousel .splide__pagination__page' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'dot_active_color', [
			'label'     => 'Active Color',
			'type'      => Controls::COLOR,
			'condition' => [ 'dots' => 'yes' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-carousel .splide__pagination__page.is-active' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'dots_spacing', [
			'label'      => 'Spacing Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'condition'  => [ 'dots' => 'yes' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-carousel .splide__pagination' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/**
	 * Splide options from the responsive Columns / Gap controls (tablet ≤ 1024px, mobile ≤ 767px).
	 *
	 * @param array $s Settings.
	 * @return array
	 */
	public function splide_options( array $s ) {
		$cols = function ( $device ) use ( $s ) {
			$v = (int) ( $s[ 'columns' . $device ] ?? 0 );
			return $v > 0 ? $v : null;
		};
		$gap = function ( $device ) use ( $s ) {
			$v = $s[ 'gap' . $device ] ?? null;
			return is_array( $v ) && '' !== ( $v['size'] ?? '' ) ? (float) $v['size'] . ( $v['unit'] ?? 'px' ) : null;
		};
		$desk   = $cols( '' ) ?: 4;
		$tablet = $cols( '_tablet' ) ?: $desk;
		$mobile = $cols( '_mobile' ) ?: $tablet;
		$g      = $gap( '' ) ?: '20px';
		$gt     = $gap( '_tablet' ) ?: $g;
		$gm     = $gap( '_mobile' ) ?: $gt;
		$one    = 'one' === $s['per_move'];

		return [
			'type'         => 'yes' === $s['loop'] ? 'loop' : 'slide',
			'perPage'      => $desk,
			'perMove'      => $one ? 1 : $desk,
			'gap'          => $g,
			'arrows'       => 'yes' === $s['arrows'],
			'pagination'   => 'yes' === $s['dots'],
			'autoplay'     => 'yes' === $s['autoplay'],
			'interval'     => max( 1000, (int) $s['autoplay_delay'] ),
			'pauseOnHover' => 'yes' === $s['pause_hover'],
			'speed'        => max( 100, (int) $s['speed'] ),
			'arrowPath'    => 'M15 6 L29 20 L15 34',
			'breakpoints'  => [
				1024 => [ 'perPage' => $tablet, 'perMove' => $one ? 1 : $tablet, 'gap' => $gt ],
				767  => [ 'perPage' => $mobile, 'perMove' => $one ? 1 : $mobile, 'gap' => $gm ],
			],
		];
	}

	/**
	 * Grid or carousel markup around pre-rendered items.
	 *
	 * @param string[] $items Escaped item markup.
	 * @param array    $s     Settings.
	 * @param string   $label Accessible name of the carousel.
	 * @return string
	 */
	public function carousel_layout_html( array $items, array $s, $label ) {
		if ( 'slider' !== $s['layout'] ) {
			return '<div class="shelfgrid-grid shelfgrid-d-grid">' . implode( '', $items ) . '</div>';
		}
		if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			wp_enqueue_script( 'shelfgrid-carousel' );
		}
		return sprintf(
			'<div class="splide shelfgrid-carousel%1$s" data-shelfgrid-splide="%2$s" role="group" aria-label="%3$s"><div class="splide__track"><ul class="splide__list">%4$s</ul></div></div>',
			'yes' === $s['arrows'] && 'yes' === $s['arrows_hover'] ? ' shelfgrid-carousel--arrows-hover' : '',
			esc_attr( wp_json_encode( $this->splide_options( $s ) ) ),
			esc_attr( $label ),
			implode( '', array_map( static fn( $item ) => '<li class="splide__slide">' . $item . '</li>', $items ) )
		);
	}
}
