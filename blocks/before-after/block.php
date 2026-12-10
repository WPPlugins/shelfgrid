<?php
/**
 * Before / After block: two images stacked in one frame; dragging the handle (or the
 * arrow keys) reveals more of one or the other. Horizontal or vertical, optional
 * "follow the pointer" mode, a label on each side.
 *
 * The drag control is a native <input type="range"> laid over the frame, so mouse,
 * touch and keyboard work without JS; before-after.js only mirrors its value into
 * --shelfgrid-ba-pos (and drives the hover mode). Every look is a Style tab control
 * default; before-after.css holds structure only.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\General_Block_Base;
use SHELFGRID\Part_Style_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once SHELFGRID_PATH . 'includes/trait-part-style-controls.php';

class Before_After_Block extends General_Block_Base {

	use Part_Style_Controls;

	const STYLE  = 'shelfgrid-before-after';
	const SCRIPT = 'shelfgrid-before-after';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/before-after/before-after.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION );
		wp_register_script( self::SCRIPT, SHELFGRID_URL . 'blocks/before-after/before-after.js', [], SHELFGRID_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'before-after';
	}

	public function get_title() {
		return 'Before / After (ShelfGrid)';
	}

	public function get_icon() {
		return 'image-flip-horizontal';
	}

	public function get_keywords() {
		return [ 'before', 'after', 'compare', 'comparison', 'slider', 'image', 'reveal', 'shelfgrid' ];
	}

	protected function register_controls() {
		$placeholder = [ 'id' => 0, 'url' => SHELFGRID_BC_URL . 'assets/placeholder.svg', 'alt' => '' ];

		$this->start_controls_section( 'section_images', [ 'label' => 'Images' ] );
		$this->add_control( 'before_image', [ 'label' => 'Before Image', 'type' => Controls::MEDIA, 'default' => $placeholder ] );
		$this->add_control( 'before_label', [ 'label' => 'Before Label', 'type' => Controls::TEXT, 'default' => 'Before' ] );
		$this->add_control( 'after_image', [ 'label' => 'After Image', 'type' => Controls::MEDIA, 'default' => $placeholder, 'separator' => 'before' ] );
		$this->add_control( 'after_label', [ 'label' => 'After Label', 'type' => Controls::TEXT, 'default' => 'After' ] );
		$this->add_control( 'image_size', [
			'label'     => 'Image Resolution',
			'type'      => Controls::SELECT,
			'default'   => 'large',
			'separator' => 'before',
			'options'   => [ 'medium' => 'Medium', 'medium_large' => 'Medium Large', 'large' => 'Large', 'full' => 'Full' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_slider', [ 'label' => 'Slider' ] );
		$this->add_control( 'orientation', [
			'label'        => 'Direction',
			'type'         => Controls::CHOOSE,
			'inline'       => true,
			'toggle'       => false,
			'default'      => 'horizontal',
			'options'      => [
				'horizontal' => [ 'title' => 'Left / right', 'icon' => 'arrows-h' ],
				'vertical'   => [ 'title' => 'Top / bottom', 'icon' => 'arrows-v' ],
			],
			// Structure hook: which side the before image is clipped from, how the handle runs.
			'prefix_class' => 'shelfgrid-ba--',
		] );
		$this->add_control( 'start', [
			'label'       => 'Start Position (%)',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 100 ] ],
			'default'     => [ 'size' => 50, 'unit' => '%' ],
			'description' => 'How much of the Before image shows when the page loads.',
		] );
		$this->add_control( 'follow', [
			'label'       => 'Follow the Pointer',
			'type'        => Controls::SWITCHER,
			'default'     => '',
			'description' => 'On a mouse, the handle follows the pointer without a drag. Touch still drags.',
		] );
		$this->add_control( 'icon', [
			'label'   => 'Handle Icon',
			'type'    => Controls::ICONS,
			'default' => [ 'library' => 'shelfgrid', 'value' => 'chevrons-lr', 'svg' => '<path d="m9 6-6 6 6 6M15 6l6 6-6 6"/>', 'viewbox' => '0 0 24 24', 'stroke' => true, 'id' => 0, 'url' => '' ],
		] );
		$this->add_control( 'range_label', [
			'label'       => 'Screen Reader Label',
			'type'        => Controls::TEXT,
			'default'     => 'Drag to compare the two images',
		] );
		$this->end_controls_section();

		$box    = '{{WRAPPER}} .shelfgrid-ba__box';
		$line   = '{{WRAPPER}} .shelfgrid-ba__line';
		$knob   = '{{WRAPPER}} .shelfgrid-ba__knob';
		$label  = '{{WRAPPER}} .shelfgrid-ba__label';
		$before = '{{WRAPPER}} .shelfgrid-ba__label--before';
		$after  = '{{WRAPPER}} .shelfgrid-ba__label--after';

		/* Frame. */
		$this->start_controls_section( 'section_frame_style', [ 'label' => 'Frame', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'vh' ],
			'range'      => [ 'px' => [ 'min' => 160, 'max' => 1000 ], 'vh' => [ 'min' => 20, 'max' => 100 ] ],
			'default'    => self::px( 480 ),
			'selectors'  => [ $box => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'fit', [
			'label'     => 'Image Fit',
			'type'      => Controls::SELECT,
			'default'   => 'cover',
			'options'   => [ 'cover' => 'Cover (fill, crop)', 'contain' => 'Contain (whole image)' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ba__img' => 'object-fit: {{VALUE}};' ],
		] );
		$this->add_control( 'frame_bg', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'default'     => '#F2F2F2',
			'description' => 'Shows around the images when Image Fit is Contain.',
			'selectors'   => [ $box => 'background-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $box => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Divider line. */
		$this->start_controls_section( 'section_line_style', [ 'label' => 'Divider', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'line_width', [
			'label'      => 'Thickness',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 10 ] ],
			'default'    => self::px( 2 ),
			'selectors'  => [
				'{{WRAPPER}}.shelfgrid-ba--horizontal .shelfgrid-ba__line' => 'width: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}}.shelfgrid-ba--vertical .shelfgrid-ba__line'   => 'height: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_control( 'line_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#FFFFFF', 'selectors' => [ $line => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_section();

		/* Handle. */
		$this->start_controls_section( 'section_knob_style', [ 'label' => 'Handle', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'knob_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 120 ] ],
			'default'    => self::px( 52 ),
			'selectors'  => [ $knob => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'knob_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 60 ] ],
			'default'    => self::px( 22 ),
			'selectors'  => [ $knob => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'knob_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 50 ], 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ $knob => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'knob_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#FFFFFF', 'selectors' => [ $knob => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'knob_color', [ 'label' => 'Icon Color', 'type' => Controls::COLOR, 'default' => '#16181B', 'selectors' => [ $knob => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'knob_shadow', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'soft',
			'options'              => [ '' => 'None', 'soft' => 'Soft', 'medium' => 'Medium' ],
			'selectors_dictionary' => [ 'soft' => '0 10px 24px -10px rgba(22, 24, 27, .45)', 'medium' => '0 14px 32px -8px rgba(22, 24, 27, .55)' ],
			'selectors'            => [ $knob => 'box-shadow: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Labels. */
		$this->start_controls_section( 'section_label_style', [ 'label' => 'Labels', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'label_typo',
			'selector'       => $label,
			'fields_options' => [
				'font_size'      => [ 'default' => self::px( 12 ) ],
				'font_weight'    => [ 'default' => '700' ],
				'line_height'    => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
				'text_transform' => [ 'default' => 'uppercase' ],
				'letter_spacing' => [ 'default' => [ 'size' => 0.12, 'unit' => 'em' ] ],
			],
		] );
		$this->add_responsive_control( 'label_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 8, 14, 8, 14 ),
			'selectors'  => [ $label => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'label_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 999 ] ],
			'default'    => self::px( 999 ),
			'selectors'  => [ $label => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'label_offset', [
			'label'       => 'Distance From the Edge',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'     => self::px( 20 ),
			'selectors'   => [
				$label                                                      => 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}}.shelfgrid-ba--horizontal .shelfgrid-ba__label--after' => 'left: auto; right: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}}.shelfgrid-ba--vertical .shelfgrid-ba__label--after'   => 'top: auto; bottom: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->start_controls_tabs( 'label_sides' );
		$this->start_controls_tab( 'label_side_before', [ 'label' => 'Before' ] );
		$this->add_control( 'before_label_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => '#FFFFFF', 'selectors' => [ $before => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'before_label_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#16181B', 'selectors' => [ $before => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'label_side_after', [ 'label' => 'After' ] );
		$this->add_control( 'after_label_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => '#16181B', 'selectors' => [ $after => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'after_label_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#FFFFFF', 'selectors' => [ $after => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Before_After_Block() );
	}
);
