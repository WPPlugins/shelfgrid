<?php
/**
 * Hover Title Slider (Grenada style): a plain repeater of items (pretitle,
 * title, image, link). The titles run in a horizontal strip that scrolls with
 * drag / wheel; hovering (or clicking) a title activates it: its title fills
 * in and its image cross-fades (with a zoom) in the image panel. Slider
 * Pagination / Slider Arrows blocks can drive it like a ShelfGrid Slider.
 * Runtime: assets/hover.js.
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

class Hover_Block extends Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	const SCRIPT = 'shelfgrid-ps-hover';

	public function get_name() {
		return 'ps-hover';
	}

	public function get_title() {
		return 'Hover Title Slider';
	}

	public function get_icon() {
		return 'slides';
	}

	public function get_description() {
		return 'A strip of big titles (each with a small pretitle) over an image panel; hover a title to show its image. Items are a repeater (pretitle, title, image).';
	}

	public function get_keywords() {
		return [ 'slider', 'hover', 'titles', 'showcase', 'portfolio', 'grenada', 'prime' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-pho-';
	}

	public function get_block_supports() {
		return array_merge( parent::get_block_supports(), [ 'align' => [ 'wide', 'full' ] ] );
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	public function register_assets() {
		wp_register_script( self::SCRIPT, SHELFGRID_PS_URL . 'assets/hover.js', [ 'shelfgrid-bc-splide', Plugin::FRONT_SCRIPT ], SHELFGRID_PS_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_items', [ 'label' => 'Items' ] );
		$r = new Repeater();
		$r->add_control( 'pretitle', [
			'label'       => 'Pretitle',
			'type'        => Controls::TEXT,
			'default'     => 'Portfolio',
			'description' => 'Small line above the title.',
		] );
		$r->add_control( 'title', [
			'label'   => 'Title',
			'type'    => Controls::TEXT,
			'default' => 'Title',
		] );
		$r->add_control( 'image', [
			'label' => 'Image',
			'type'  => Controls::MEDIA,
		] );
		$r->add_control( 'color', [
			'label'       => 'Fallback Colour',
			'type'        => Controls::COLOR,
			'default'     => '#2b2f33',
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
				[ '_id' => 'h1', 'title' => 'Sonya', 'pretitle' => 'Fashion', 'color' => '#3b4148' ],
				[ '_id' => 'h2', 'title' => 'Novaroom', 'pretitle' => 'Interior', 'color' => '#5a4a3c' ],
				[ '_id' => 'h3', 'title' => 'Gold Man', 'pretitle' => 'Editorial', 'color' => '#6b5a2e' ],
			],
		] );
		$this->add_control( 'numbers', [
			'label'   => 'Number Before Titles (01)',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->end_controls_section();

		$img = '{{WRAPPER}} .shelfgrid-pho__img';

		$this->start_controls_section( 'section_behaviour', [ 'label' => 'Behaviour' ] );
		$this->add_control( 'activate', [
			'label'   => 'Activate An Item On',
			'type'    => Controls::SELECT,
			'default' => 'hover',
			'options' => [
				'hover' => 'Hover (click opens the link)',
				'click' => 'Click (second click opens the link)',
				'slide' => 'Strip move only: drag / wheel / arrows (click centres a title, second click opens the link)',
			],
			'prefix_class' => 'shelfgrid-pho--act-',
		] );
		$this->add_control( 'focus', [
			'label'   => 'Active Title Position',
			'type'    => Controls::SELECT,
			'default' => '',
			'options' => [ '' => 'Follow the layout', 'start' => 'Start (left)', 'center' => 'Centre' ],
		] );
		$this->add_control( 'loop', [
			'label'       => 'Loop Titles',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Off: the strip stops at the first and last title.',
		] );
		$this->add_control( 'wheel', [
			'label'       => 'Mouse Wheel Scrolls Titles',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
		] );
		$this->add_control( 'drag', [
			'label'   => 'Drag / Swipe',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'speed', [
			'label'   => 'Scroll Speed (ms)',
			'type'    => Controls::NUMBER,
			'min'     => 100,
			'step'    => 50,
			'default' => 800,
		] );
		// Written by Zoom Duration below (both are parts of the image transition).
		$this->add_control( 'fade', [
			'label'   => 'Image Fade (ms)',
			'type'    => Controls::NUMBER,
			'min'     => 0,
			'step'    => 50,
			'default' => 600,
		] );
		$this->add_control( 'zoom_in', [
			'label'       => 'Change Zoom',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 1.5, 'step' => 0.01 ] ],
			'default'     => [ 'size' => 1.15, 'unit' => 'px' ],
			'description' => 'A newly shown image starts this big and eases down to its normal size. 1 = off.',
			'selectors'   => [ $img . ':not(.is-active)' => 'transform: scale({{SIZE}});' ],
		] );
		$this->add_control( 'zoom_hover', [
			'label'       => 'Hover Zoom',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 1.5, 'step' => 0.01 ] ],
			'default'     => [ 'size' => 1.08, 'unit' => 'px' ],
			'description' => 'While the mouse is on a title, its image slowly zooms in to this size. 1 = off.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-pho.is-hovering .shelfgrid-pho__img.is-active' => 'transform: scale({{SIZE}});' ],
		] );
		$this->add_control( 'zoom_time', [
			'label'     => 'Zoom Duration (ms)',
			'type'      => Controls::NUMBER,
			'min'       => 100,
			'step'      => 100,
			'default'   => 1600,
			'selectors' => [
				$img => 'transition: opacity {{fade.VALUE}}ms ease-in-out, transform {{VALUE}}ms cubic-bezier(0.22, 1, 0.36, 1);',
				'{{WRAPPER}} .shelfgrid-pho.is-hovering .shelfgrid-pho__img.is-active' => 'transition: opacity {{fade.VALUE}}ms ease-in-out, transform calc({{VALUE}}ms * 3) cubic-bezier(0.22, 1, 0.36, 1);',
			],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_layout', [ 'label' => 'Layout' ] );
		$this->add_control( 'layout', [
			'label'        => 'Layout',
			'type'         => Controls::SELECT,
			'default'      => 'left',
			'options'      => [
				'left'   => 'Left: active title on the left, image panel on the right',
				'center' => 'Centered: active title in the middle over a framed image',
				'full'   => 'Fullscreen: image fills the whole slider, active title on the left',
			],
			'prefix_class' => 'shelfgrid-pho--layout-',
		] );
		$this->end_controls_section();

		/* STYLE */
		$box   = '{{WRAPPER}} .shelfgrid-pho';
		$media = '{{WRAPPER}} .shelfgrid-pho__media';
		$item  = '{{WRAPPER}} .shelfgrid-pho__item';
		$title = '{{WRAPPER}} .shelfgrid-pho__title';
		$num   = '{{WRAPPER}} .shelfgrid-pho__num';
		$pre   = '{{WRAPPER}} .shelfgrid-pho__pre';

		$this->start_controls_section( 'style_box', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'height', [
			'label'          => 'Height',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'vh', 'px' ],
			'range'          => [ 'px' => [ 'min' => 300, 'max' => 1400 ], 'vh' => [ 'min' => 30, 'max' => 100 ] ],
			'default'        => [ 'size' => 100, 'unit' => 'vh' ],
			'selectors'      => [ $box => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'min_height', [
			'label'      => 'Min Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 1000 ] ],
			'default'    => self::px( 360 ),
			'selectors'  => [ $box => 'min-height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#0f1010',
			'selectors' => [ $box => 'background-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'titles_top', [
			'label'      => 'Titles Vertical Position',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%' ],
			'range'      => [ '%' => [ 'min' => 5, 'max' => 95 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-pho__strip' => 'top: {{SIZE}}%;' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'style_image', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'image_start', [
			'label'          => 'Image Panel Starts At',
			'type'           => Controls::SLIDER,
			'size_units'     => [ '%', 'px' ],
			'range'          => [ '%' => [ 'min' => 0, 'max' => 90 ] ],
			'default'        => [ 'size' => 36, 'unit' => '%' ],
			'mobile_default' => [ 'size' => 0, 'unit' => '%' ],
			'description'    => 'Distance from the left; 0 = image behind everything.',
			'selectors'      => [ $media => 'left: {{SIZE}}{{UNIT}};' ],
			'condition'      => [ 'layout' => 'left' ],
		] );
		$this->add_responsive_control( 'image_w', [
			'label'          => 'Image Width',
			'type'           => Controls::SLIDER,
			'size_units'     => [ '%', 'px', 'vw' ],
			'range'          => [ '%' => [ 'min' => 20, 'max' => 100 ], 'px' => [ 'min' => 200, 'max' => 1800 ] ],
			'default'        => [ 'size' => 60, 'unit' => '%' ],
			'mobile_default' => [ 'size' => 86, 'unit' => '%' ],
			'selectors'      => [ $media => 'width: {{SIZE}}{{UNIT}};' ],
			'condition'      => [ 'layout' => 'center' ],
		] );
		$this->add_responsive_control( 'image_h', [
			'label'          => 'Image Height',
			'type'           => Controls::SLIDER,
			'size_units'     => [ '%', 'px', 'vh' ],
			'range'          => [ '%' => [ 'min' => 20, 'max' => 100 ], 'px' => [ 'min' => 150, 'max' => 1200 ] ],
			'default'        => [ 'size' => 60, 'unit' => '%' ],
			'mobile_default' => [ 'size' => 50, 'unit' => '%' ],
			'selectors'      => [ $media => 'height: {{SIZE}}{{UNIT}};' ],
			'condition'      => [ 'layout' => 'center' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'           => 'media_shadow',
			'label'          => 'Shadow (Centered layout)',
			'selector'       => '{{WRAPPER}}.shelfgrid-pho--layout-center .shelfgrid-pho__media',
			'fields_options' => [ 'box_shadow' => [ 'default' => [ 'horizontal' => 0, 'vertical' => 0, 'blur' => 50, 'spread' => 0, 'color' => 'rgba(0, 0, 0, 0.7)' ] ] ],
		] );
		$this->add_control( 'shade', [
			'label'     => 'Image Shade',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 0.9, 'step' => 0.01 ] ],
			'default'   => [ 'size' => 0.25, 'unit' => 'px' ],
			'separator' => 'before',
			'selectors' => [ $media . '::after' => 'opacity: {{SIZE}};' ],
		] );
		$this->add_control( 'shade_color', [
			'label'     => 'Shade Color',
			'type'      => Controls::COLOR,
			'default'   => '#000000',
			'selectors' => [ $media . '::after' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'style_titles', [ 'label' => 'Titles', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'title_typography',
			'selector'       => $title,
			'fields_options' => [
				'font_family' => [ 'default' => 'Poppins' ],
				'font_size'   => [ 'default' => self::px( 80 ) ],
				'font_weight' => [ 'default' => '600' ],
				'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
			],
		] );
		$this->add_control( 'title_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [
				$box . ', ' . $item => 'color: {{VALUE}};',
				$title             => 'color: {{VALUE}}; -webkit-text-stroke-color: {{VALUE}};',
			],
		] );
		$this->add_control( 'inactive', [
			'label'        => 'Inactive Titles',
			'type'         => Controls::SELECT,
			'default'      => 'outline',
			'options'      => [ 'outline' => 'Outline', 'dim' => 'Faded' ],
			'prefix_class' => 'shelfgrid-pho--inactive-',
		] );
		$this->add_control( 'stroke', [
			'label'      => 'Outline Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0.5, 'max' => 4, 'step' => 0.5 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [ $title => '-webkit-text-stroke-width: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'inactive' => 'outline' ],
		] );
		$this->add_control( 'dim_opacity', [
			'label'     => 'Inactive Opacity',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ] ],
			'default'   => [ 'size' => 0.3, 'unit' => 'px' ],
			'selectors' => [ $item . ':not(.is-active) .shelfgrid-pho__title' => 'opacity: {{SIZE}};' ],
			'condition' => [ 'inactive' => 'dim' ],
		] );
		$this->add_responsive_control( 'item_space', [
			'label'          => 'Title Side Spacing',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 200 ] ],
			'default'        => self::px( 80 ),
			'mobile_default' => self::px( 30 ),
			'separator'      => 'before',
			'selectors'      => [
				$item => 'padding-left: {{SIZE}}{{UNIT}}; padding-right: {{SIZE}}{{UNIT}};',
				$num  => 'left: calc({{SIZE}}{{UNIT}} - 30px);',
			],
		] );
		$this->add_responsive_control( 'item_pad_y', [
			'label'      => 'Title Vertical Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'    => self::px( 20 ),
			'selectors'  => [
				$item => 'padding-top: {{SIZE}}{{UNIT}}; padding-bottom: {{SIZE}}{{UNIT}};',
				$num  => 'bottom: calc({{SIZE}}{{UNIT}} + 0.72em * 80 / 12);',
			],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'style_num', [ 'label' => 'Number', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'numbers' => 'yes' ] ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'num_typography',
			'label'          => 'Number Typography',
			'selector'       => $num,
			'fields_options' => [
				'font_size'   => [ 'default' => self::px( 12 ) ],
				'font_weight' => [ 'default' => '600' ],
				'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
			],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'style_pretitle', [ 'label' => 'Pretitle', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'pre_typography',
			'selector'       => $pre,
			'fields_options' => [
				'font_family'    => [ 'default' => 'Poppins' ],
				'font_size'      => [ 'default' => self::px( 12 ) ],
				'font_weight'    => [ 'default' => '600' ],
				'line_height'    => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ],
				'letter_spacing' => [ 'default' => [ 'size' => 0.08, 'unit' => 'em' ] ],
				'text_transform' => [ 'default' => 'uppercase' ],
			],
		] );
		$this->add_control( 'pre_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $pre => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'pre_opacity', [
			'label'       => 'Inactive Opacity',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ] ],
			'default'     => [ 'size' => 0.55, 'unit' => 'px' ],
			'description' => 'The active title\'s pretitle is fully opaque.',
			'selectors'   => [ $pre => 'opacity: {{SIZE}};' ],
		] );
		$this->add_responsive_control( 'pre_gap', [
			'label'      => 'Space Below',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 14 ),
			'selectors'  => [ $pre => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );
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
			$color = sanitize_text_field( (string) ( $row['color'] ?? '' ) ) ?: '#2b2f33';
			$out[] = [
				'title'    => (string) ( $row['title'] ?? '' ),
				'pretitle' => (string) ( $row['pretitle'] ?? '' ),
				'link'     => is_array( $row['link'] ?? null ) ? $row['link'] : [],
				'bg'       => $url ? 'url("' . esc_url_raw( $url ) . '")' : 'linear-gradient(135deg, ' . $color . ', #0b0c0d)',
				'num'      => str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ),
			];
		}
		return $out;
	}

	public function get_runtime_options() {
		$s = $this->settings;
		return [
			'activate' => in_array( $s['activate'], [ 'click', 'slide' ], true ) ? $s['activate'] : 'hover',
			'focus'    => ( ! empty( $s['focus'] ) ? 'center' === $s['focus'] : 'center' === ( $s['layout'] ?? '' ) ) ? 'center' : 0,
			'loop'     => 'yes' === ( $s['loop'] ?? 'yes' ),
			'wheel'    => 'yes' === $s['wheel'],
			'drag'     => 'yes' === $s['drag'],
			'speed'    => max( 100, (int) $s['speed'] ),
		];
	}
}
