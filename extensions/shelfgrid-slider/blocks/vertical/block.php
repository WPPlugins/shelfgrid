<?php
/**
 * Vertical Parallax Slider (Hervin style): a plain repeater of items (title,
 * subtitle, image, link). Full-screen slides travel vertically while each
 * image lags behind (parallax); a title column scrolls in step: the active
 * title solid, its neighbours outlined. Optional mouse tilt of the stage.
 * Slider Pagination / Slider Arrows blocks can drive it too.
 * Runtime: assets/vertical.js.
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

class Vertical_Block extends Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	const SCRIPT = 'shelfgrid-ps-vertical';

	public function get_name() {
		return 'ps-vertical';
	}

	public function get_title() {
		return 'Vertical Parallax Slider';
	}

	public function get_icon() {
		return 'slides';
	}

	public function get_description() {
		return 'Full-screen slides that travel vertically with a parallax image, a scrolling title column and subtitles. Items are a repeater (title, subtitle, image).';
	}

	public function get_keywords() {
		return [ 'slider', 'vertical', 'parallax', 'fullscreen', 'showcase', 'hervin', 'prime' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-pvs-';
	}

	public function get_block_supports() {
		return array_merge( parent::get_block_supports(), [ 'align' => [ 'wide', 'full' ] ] );
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	public function register_assets() {
		wp_register_script( self::SCRIPT, SHELFGRID_PS_URL . 'assets/vertical.js', [ Plugin::FRONT_SCRIPT ], SHELFGRID_PS_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
	}

	private static function bi( $name, $path ) {
		return [ 'library' => 'bootstrap', 'value' => $name, 'svg' => $path, 'viewbox' => '0 0 16 16', 'stroke' => false, 'id' => 0, 'url' => '' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_items', [ 'label' => 'Items' ] );
		$r = new Repeater();
		$r->add_control( 'title', [
			'label'   => 'Title',
			'type'    => Controls::TEXT,
			'default' => 'TITLE',
		] );
		$r->add_control( 'subtitle', [
			'label'   => 'Subtitle',
			'type'    => Controls::TEXT,
			'default' => 'Branding',
		] );
		$r->add_control( 'image', [
			'label' => 'Image',
			'type'  => Controls::MEDIA,
		] );
		$r->add_control( 'color', [
			'label'       => 'Fallback Colour',
			'type'        => Controls::COLOR,
			'default'     => '#2f3a24',
			'description' => 'Shown (as a gradient) when there is no image.',
		] );
		$r->add_control( 'link', [
			'label' => 'Link',
			'type'  => Controls::URL,
		] );
		$this->add_control( 'items', [
			'label'       => 'Items',
			'type'        => Controls::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{ title }}',
			'default'     => [
				[ '_id' => 'v1', 'title' => 'SNEAKERS', 'subtitle' => 'Branding', 'color' => '#3d4a22' ],
				[ '_id' => 'v2', 'title' => 'EVEREST', 'subtitle' => 'Design', 'color' => '#2b3d4f' ],
				[ '_id' => 'v3', 'title' => 'RED ROOM', 'subtitle' => 'Photography', 'color' => '#5a2424' ],
			],
		] );
		$this->add_control( 'numbers', [
			'label'   => 'Number After Titles (01)',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_motion', [ 'label' => 'Motion' ] );
		$this->add_control( 'speed', [
			'label'   => 'Speed (ms)',
			'type'    => Controls::NUMBER,
			'min'     => 200,
			'step'    => 50,
			'default' => 1000,
		] );
		$this->add_control( 'parallax', [
			'label'       => 'Image Parallax (%)',
			'type'        => Controls::NUMBER,
			'min'         => 0,
			'max'         => 100,
			'step'        => 5,
			'default'     => 40,
			'description' => 'How far the image lags behind its slide. 0 = moves with the slide.',
		] );
		$this->add_control( 'loop', [
			'label'   => 'Loop',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'autoplay', [
			'label' => 'Autoplay',
			'type'  => Controls::SWITCHER,
		] );
		$this->add_control( 'interval', [
			'label'     => 'Interval (ms)',
			'type'      => Controls::NUMBER,
			'min'       => 1500,
			'step'      => 500,
			'default'   => 6000,
			'condition' => [ 'autoplay' => 'yes' ],
		] );
		$this->add_control( 'wheel', [
			'label'   => 'Mouse Wheel',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'tilt', [
			'label'       => 'Mouse Tilt',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'The images lean slightly towards the pointer.',
		] );
		$this->add_control( 'tilt_angle', [
			'label'     => 'Tilt Angle (deg)',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'max'       => 10,
			'step'      => 0.1,
			'default'   => 1.2,
			'condition' => [ 'tilt' => 'yes' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_nav', [ 'label' => 'Arrows' ] );
		$this->add_control( 'arrows', [
			'label'       => 'Up / Down Arrows',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Or turn off and add Slider Arrows / Slider Pagination blocks next to this block.',
		] );
		$this->add_control( 'prev_icon', [
			'label'     => 'Previous Icon',
			'type'      => Controls::ICONS,
			'default'   => self::bi( 'chevron-up', '<path fill-rule="evenodd" d="M7.646 4.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1-.708.708L8 5.707l-5.646 5.647a.5.5 0 0 1-.708-.708z"/>' ),
			'condition' => [ 'arrows' => 'yes' ],
		] );
		$this->add_control( 'next_icon', [
			'label'     => 'Next Icon',
			'type'      => Controls::ICONS,
			'default'   => self::bi( 'chevron-down', '<path fill-rule="evenodd" d="M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708"/>' ),
			'condition' => [ 'arrows' => 'yes' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_layout', [ 'label' => 'Layout' ] );
		$this->add_control( 'neighbours', [
			'label'        => 'Outlined Neighbour Titles',
			'type'         => Controls::SELECT,
			'default'      => '1',
			'options'      => [ '0' => 'None', '1' => 'One above and below', '2' => 'Two above and below' ],
			'prefix_class' => 'shelfgrid-pvs--nb-',
		] );
		$this->end_controls_section();

		/* STYLE, by part. Every look is a control default (the section CSS holds structure only). */
		$root   = '{{WRAPPER}} .shelfgrid-pvs';
		$stroke = '{{WRAPPER}} .shelfgrid-pvs__col--stroke';
		$arrow  = '{{WRAPPER}} .shelfgrid-pvs__arrow';
		// The arrows sit centred on the subtitle line (14px = the subtitle's line box).
		$arrows_bottom = 'bottom: calc({{sub_bottom.SIZE}}{{sub_bottom.UNIT}} - ({{arrow_size.SIZE}}{{arrow_size.UNIT}} - 14px) / 2);';

		$this->start_controls_section( 'style_box', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'vh', 'px' ],
			'range'      => [ 'px' => [ 'min' => 300, 'max' => 1400 ], 'vh' => [ 'min' => 30, 'max' => 100 ] ],
			'default'    => [ 'size' => 100, 'unit' => 'vh' ],
			'selectors'  => [ $root => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'min_height', [
			'label'      => 'Min Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 1000 ] ],
			'default'    => self::px( 360 ),
			'selectors'  => [ $root => 'min-height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'content_w', [
			'label'       => 'Content Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', '%' ],
			'range'       => [ 'px' => [ 'min' => 300, 'max' => 1800 ] ],
			'default'     => [ 'size' => 1180, 'unit' => 'px' ],
			'description' => 'The title column and the subtitles start at the left edge of this centred box (at least 24px in).',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-pvs__titles, {{WRAPPER}} .shelfgrid-pvs__subs' => 'left: max(24px, calc((100% - {{SIZE}}{{UNIT}}) / 2));' ],
		] );
		$this->add_responsive_control( 'row_h', [
			'label'          => 'Title Row Height',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 40, 'max' => 400 ] ],
			'default'        => self::px( 180 ),
			'tablet_default' => self::px( 130 ),
			'mobile_default' => self::px( 90 ),
			// A variable: the title columns' height and the JS-driven scroll offset multiply it.
			'selectors'      => [ '{{WRAPPER}}' => '--shelfgrid-pvs-row: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#0c0c0c',
			'selectors' => [ $root => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'color', [
			'label'       => 'Text Color',
			'type'        => Controls::COLOR,
			'default'     => '#ffffff',
			'description' => 'Titles, outlines, numbers, subtitles and arrows.',
			'selectors'   => [
				$root . ', {{WRAPPER}} .shelfgrid-pvs__row, ' . $arrow => 'color: {{VALUE}};',
				$stroke . ' .shelfgrid-pvs__title' => '-webkit-text-stroke-color: {{VALUE}};',
				$stroke . ' .shelfgrid-pvs__num'   => '-webkit-text-fill-color: {{VALUE}};',
			],
		] );
		$this->add_control( 'shade', [
			'label'     => 'Image Shade',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 0.9, 'step' => 0.01 ] ],
			'default'   => [ 'size' => 0.2, 'unit' => 'px' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-pvs__img::after' => 'background-color: #000; opacity: {{SIZE}};' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'style_titles', [ 'label' => 'Titles', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'title_typography',
			'selector'       => '{{WRAPPER}} .shelfgrid-pvs__title',
			'fields_options' => [
				'font_family' => [ 'default' => 'Oswald' ],
				'font_size'   => [ 'default' => self::px( 86 ), 'mobile_default' => self::px( 44 ) ],
				'font_weight' => [ 'default' => '700' ],
				'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
			],
		] );
		$this->add_control( 'stroke', [
			'label'      => 'Neighbour Outline Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0.5, 'max' => 4, 'step' => 0.5 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [ $stroke . ' .shelfgrid-pvs__title' => '-webkit-text-stroke-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'style_numbers', [ 'label' => 'Numbers', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'numbers' => 'yes' ] ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'num_typography',
			'selector'       => '{{WRAPPER}} .shelfgrid-pvs__num',
			'fields_options' => [
				'font_family' => [ 'default' => 'Poppins' ],
				'font_size'   => [ 'default' => self::px( 12 ) ],
				'font_weight' => [ 'default' => '600' ],
				'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
			],
			'condition'      => [ 'numbers' => 'yes' ],
		] );
		$this->add_responsive_control( 'num_offset', [
			'label'       => 'Horizontal Offset',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => -100, 'max' => 50 ] ],
			'default'     => self::px( -25 ),
			'description' => 'From the end of the title (negative = after it).',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-pvs__num' => 'right: {{SIZE}}{{UNIT}};' ],
			'condition'   => [ 'numbers' => 'yes' ],
		] );
		$this->add_control( 'num_stroke_opacity', [
			'label'     => 'Neighbour Number Opacity',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ] ],
			'default'   => [ 'size' => 0.6, 'unit' => 'px' ],
			'selectors' => [ $stroke . ' .shelfgrid-pvs__num' => 'opacity: {{SIZE}};' ],
			'condition' => [ 'numbers' => 'yes' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'style_subs', [ 'label' => 'Subtitles', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'sub_typography',
			'label'          => 'Subtitle Typography',
			'selector'       => '{{WRAPPER}} .shelfgrid-pvs__sub',
			'fields_options' => [
				'font_family' => [ 'default' => 'Poppins' ],
				'font_size'   => [ 'default' => self::px( 14 ) ],
				'font_weight' => [ 'default' => '300' ],
			],
		] );
		$this->add_responsive_control( 'sub_bottom', [
			'label'      => 'Subtitle From Bottom',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 400 ] ],
			'default'    => self::px( 75 ),
			'selectors'  => [
				'{{WRAPPER}} .shelfgrid-pvs__subs'   => 'bottom: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .shelfgrid-pvs__arrows' => $arrows_bottom,
			],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'style_arrows', [ 'label' => 'Arrows', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'arrows' => 'yes' ] ] );
		$this->add_responsive_control( 'arrow_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 120 ] ],
			'default'    => self::px( 40 ),
			'selectors'  => [
				$arrow                               => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .shelfgrid-pvs__arrows' => $arrows_bottom,
			],
		] );
		$this->add_responsive_control( 'arrow_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 10, 'max' => 100 ], 'px' => [ 'min' => 6, 'max' => 80 ] ],
			'default'    => [ 'size' => 40, 'unit' => '%' ],
			'selectors'  => [ $arrow . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'arrow_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 50 ], 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ $arrow => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'arrows_gap', [
			'label'          => 'Spacing',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 120 ] ],
			'default'        => self::px( 40 ),
			'mobile_default' => self::px( 8 ),
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-pvs__arrows' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'arrows_left', [
			'label'      => 'From Left',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 600 ] ],
			'default'    => self::px( 100 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-pvs__arrows' => 'left: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'arrows_right', [
			'label'          => 'From Right',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px', '%' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 600 ] ],
			'mobile_default' => self::px( 16 ),
			'description'    => 'Set: the arrows sit at the right edge instead (phones by default).',
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-pvs__arrows' => 'left: auto; right: {{SIZE}}{{UNIT}};' ],
		] );

		$this->start_controls_tabs( 'arrow_tabs' );
		$this->start_controls_tab( 'arrow_tab_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'arrow_color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty: the slider\'s text colour.',
			'selectors'   => [ $arrow => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'arrow_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0,0,0,0)',
			'selectors' => [ $arrow => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'arrow_tab_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'arrow_hover_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'selectors' => [ $arrow . ':hover, ' . $arrow . ':focus-visible' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'arrow_hover_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255,255,255,0.15)',
			'selectors' => [ $arrow . ':hover, ' . $arrow . ':focus-visible' => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	/**
	 * @return array Items with a resolved background (image URL or gradient).
	 */
	public function get_items() {
		$out = [];
		foreach ( (array) $this->settings['items'] as $i => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$url = '';
			if ( ! empty( $row['image']['id'] ) ) {
				$url = (string) wp_get_attachment_image_url( (int) $row['image']['id'], 'full' );
			}
			if ( '' === $url && ! empty( $row['image']['url'] ) ) {
				$url = (string) $row['image']['url'];
			}
			$color = sanitize_text_field( (string) ( $row['color'] ?? '' ) ) ?: '#2f3a24';
			$out[] = [
				'title'    => (string) ( $row['title'] ?? '' ),
				'subtitle' => (string) ( $row['subtitle'] ?? '' ),
				'link'     => is_array( $row['link'] ?? null ) ? $row['link'] : [],
				'bg'       => $url ? 'url("' . esc_url_raw( $url ) . '")' : 'radial-gradient(120% 90% at 60% 35%, ' . $color . ', #0b0c0a 75%)',
				'num'      => str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ),
			];
		}
		return $out;
	}

	public function get_arrow_html( $which ) {
		$icon = $this->settings[ $which . '_icon' ] ?? [];
		$html = is_array( $icon ) ? $this->get_icon_html( $icon ) : '';
		if ( '' === $html ) {
			$html = '<svg class="shelfgrid-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="' . ( 'prev' === $which ? 'M5 15l7-7 7 7' : 'M5 9l7 7 7-7' ) . '"/></svg>';
		}
		return $html;
	}

	public function get_runtime_options() {
		$s = $this->settings;
		return [
			'speed'    => max( 200, (int) $s['speed'] ),
			'parallax' => max( 0, min( 100, (float) $s['parallax'] ) ) / 100,
			'loop'     => 'yes' === $s['loop'],
			'autoplay' => 'yes' === $s['autoplay'] ? max( 1500, (int) $s['interval'] ) : 0,
			'wheel'    => 'yes' === $s['wheel'],
			'tilt'     => 'yes' === $s['tilt'] ? (float) $s['tilt_angle'] : 0,
		];
	}
}
