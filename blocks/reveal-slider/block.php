<?php
/**
 * Reveal Slider block: a Splide slider of see-through panels (wpopal Soxa home, "soxa-imgbox"
 * style-2 widget, node 489b72d, the "Step 01 … 05" row). Every panel is a shelfgrid/nested-item
 * (the container repeater): its blocks are the panel text, its Title Image is the photo that
 * fades in when the panel is active. Panels are transparent with thin light borders, so the
 * section background shows through; the active panel shows its photo under a blurred dark foot.
 *
 * "Active" follows Soxa's script: after every move the first fully visible panel is active, and
 * pointing at (or focusing) a visible panel makes it the active one until the next move.
 * Slider settings (per view, loop, speed, arrows, dots …) come from the Carousel it extends.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\Nested_Carousel_Block' ) ) {
	$shelfgrid_carousel = dirname( __DIR__ ) . '/nested-carousel/block.php';
	if ( file_exists( $shelfgrid_carousel ) ) {
		require_once $shelfgrid_carousel;
	}
}
if ( ! class_exists( __NAMESPACE__ . '\Nested_Carousel_Block' ) ) {
	return;
}

class Reveal_Slider_Block extends Nested_Carousel_Block {

	const REVEAL_STYLE  = 'shelfgrid-reveal-slider';
	const REVEAL_SCRIPT = 'shelfgrid-reveal-slider';

	public function register_assets() {
		parent::register_assets();
		wp_register_style( self::REVEAL_STYLE, SHELFGRID_URL . 'blocks/reveal-slider/reveal-slider.css', [ self::STYLE ], SHELFGRID_VERSION );
		wp_register_script( self::REVEAL_SCRIPT, SHELFGRID_URL . 'blocks/reveal-slider/reveal-slider.js', [ 'shelfgrid-general' ], SHELFGRID_VERSION, [ 'in_footer' => true ] );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::REVEAL_STYLE ] );
	}

	public function get_name() {
		return 'reveal-slider';
	}

	/** Also the Carousel's class, so carousel.css (slides, arrows, dots) applies unchanged. */
	public function get_wrapper_classes() {
		return array_merge( [ 'shelfgrid-nested-carousel' ], parent::get_wrapper_classes() );
	}

	public function get_title() {
		return 'Reveal Slider (ShelfGrid)';
	}

	public function get_icon() {
		return 'images-alt2';
	}

	public function get_description() {
		return 'See-through panels in a Splide slider; the active panel reveals its own photo.';
	}

	public function get_keywords() {
		return [ 'slider', 'carousel', 'steps', 'image box', 'reveal', 'hover', 'splide', 'nested', 'shelfgrid' ];
	}

	public function get_default_items() {
		return [
			[ 'title' => 'Step 01' ],
			[ 'title' => 'Step 02' ],
			[ 'title' => 'Step 03' ],
			[ 'title' => 'Step 04' ],
		];
	}

	/** Each new panel starts with a label, a big number, a title and a line of text. */
	public function get_editor_config() {
		$config                       = parent::get_editor_config();
		$config['nested']['template'] = array_map(
			function ( $attrs, $i ) {
				return [
					self::ITEM,
					(array) $attrs,
					[
						[ 'core/paragraph', [ 'content' => 'Step' ] ],
						[ 'core/heading', [ 'level' => 3, 'content' => sprintf( '%02d', $i + 1 ) ] ],
						[ 'core/heading', [ 'level' => 4, 'content' => 'Panel title' ] ],
						[ 'core/paragraph', [ 'content' => 'A short line about this step.' ] ],
					],
				];
			},
			$this->get_default_items(),
			array_keys( $this->get_default_items() )
		);
		return $config;
	}

	/**
	 * Change a registered control's default (the Carousel registers them with its own).
	 *
	 * @param string $id      Control id (responsive variants are "{$id}_{$device}").
	 * @param mixed  $default New default.
	 */
	protected function set_default( $id, $default ) {
		if ( isset( $this->controls[ $id ] ) ) {
			$this->controls[ $id ]['default'] = $default;
		}
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_slides', [ 'label' => 'Panels' ] );
		$this->add_control( 'slides', [
			'label'         => 'Panels',
			'type'          => Controls::NESTED_REPEATER,
			'item_label'    => 'Panel',
			'default_title' => 'Panel #%d',
			'add_label'     => 'Add Panel',
			'fields'        => [ 'title', 'title_image' ],
			'description'   => 'Each panel is a container: add its text blocks in the canvas. Title Image = the photo shown when the panel is active; Title = the panel\'s accessible name.',
		] );
		$this->add_control( 'push_from', [
			'label'       => 'Bottom Group Starts At Block',
			'type'        => Controls::NUMBER,
			'inline'      => true,
			'default'     => 3,
			'min'         => 0,
			'max'         => 12,
			// Printed as data-push on the slider; reveal-slider.css has a rule per value (a selector cannot hold {{VALUE}}).
			'description' => 'That block and the ones after it sit at the foot of the panel (Soxa: label + number on top, title + text at the bottom). 0 = everything at the top.',
		] );
		$this->add_responsive_control( 'panel_height', [
			'label'      => 'Panel Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'vh' ],
			'range'      => [ 'px' => [ 'min' => 200, 'max' => 1000 ], 'vh' => [ 'min' => 20, 'max' => 100 ] ],
			'default'    => [ 'size' => 520, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-reveal__slide' => 'min-height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'overflow_visible', [
			'label'       => 'Show Panels Beyond the Edges',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Panels run on past the block\'s sides, as on Soxa. Put the block in a container with Overflow: Hidden (or full width) so the page does not scroll sideways.',
			// Also before Splide mounts: one class stronger than the Carousel's pre-mount overflow: hidden.
			'selectors'   => [ '{{WRAPPER}} .splide .splide__track, {{WRAPPER}}.shelfgrid-reveal-slider .splide:not(.is-initialized) .splide__track' => 'overflow: visible;' ],
		] );
		$this->add_control( 'active_mode', [
			'label'   => 'Active Panel',
			'type'    => Controls::SELECT,
			'default' => 'hover',
			'options' => [
				'hover' => 'First visible, then the one pointed at (stays)',
				'first' => 'First visible only',
				'none'  => 'None (photo only while pointed at)',
			],
		] );
		$this->end_controls_section();

		$this->register_carousel_controls();

		// Soxa's slider: 3 / 2 / 1 per view, no gap, loop, no arrows or dots.
		$this->set_default( 'type', 'loop' );
		$this->set_default( 'per_page', 3 );
		$this->set_default( 'per_page_tablet', 2 );
		$this->set_default( 'per_page_mobile', 1 );
		$this->set_default( 'gap', [ 'size' => 0, 'unit' => 'px' ] );
		$this->set_default( 'speed', 500 );
		$this->set_default( 'arrows', '' );
		$this->set_default( 'pagination', '' );

		$this->register_panel_style_controls();
		$this->register_style_controls();
	}

	protected function register_panel_style_controls() {
		$slide = '{{WRAPPER}} .shelfgrid-reveal__slide';
		$item  = $slide . ' > .shelfgrid-nested-item';
		$media = $slide . ' .shelfgrid-reveal__media';
		$shade = $media . '::before';

		/* Panels: the see-through boxes, their lines and their text. */
		$this->start_controls_section( 'section_panel_style', [ 'label' => 'Panels', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'line_color', [
			'label'     => 'Line Color',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255, 255, 255, .2)',
			'selectors' => [ $slide => 'border-color: {{VALUE}};' ],
		] );
		$this->add_control( 'line_width', [
			'label'       => 'Line Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'     => [ 'size' => 1, 'unit' => 'px' ],
			'description' => 'Lines between the panels; the last real panel closes the row (a loop\'s clones follow it).',
			'selectors'   => [
				$slide                => 'border-style: solid; border-width: {{SIZE}}{{UNIT}}; border-right-width: 0;',
				$slide . ':last-child' => 'border-right-width: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_responsive_control( 'panel_padding', [
			'label'          => 'Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px', 'em' ],
			'separator'      => 'before',
			'default'        => [ 'top' => '40', 'right' => '40', 'bottom' => '40', 'left' => '40', 'unit' => 'px', 'isLinked' => true ],
			'mobile_default' => [ 'top' => '30', 'right' => '30', 'bottom' => '30', 'left' => '30', 'unit' => 'px', 'isLinked' => true ],
			'selectors'      => [ $item => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'text_color', [
			'label'       => 'Text Color',
			'type'        => Controls::COLOR,
			'default'     => '#fff',
			'description' => 'Inherited by the panel blocks unless they set their own colour.',
			'selectors'   => [ $item => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Photo: the active panel's Title Image, its shade and its fade. */
		$this->start_controls_section( 'section_photo_style', [ 'label' => 'Photo', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'active_bg', [
			'label'       => 'Active Panel Background',
			'type'        => Controls::COLOR,
			'description' => 'Under the photo (shows for a panel without a Title Image).',
			'selectors'   => [ $media => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'photo_fit', [
			'label'     => 'Object Fit',
			'type'      => Controls::SELECT,
			'default'   => 'cover',
			'options'   => [ 'cover' => 'Cover', 'contain' => 'Contain', 'fill' => 'Fill', 'none' => 'None' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-reveal__img' => 'object-fit: {{VALUE}};' ],
		] );
		$this->add_control( 'shade_color', [
			'label'     => 'Shade Color',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0, 0, 0, .8)',
			'separator' => 'before',
			'selectors' => [ $shade => 'background: linear-gradient(0deg, {{VALUE}} 0%, transparent 100%);' ],
		] );
		$this->add_responsive_control( 'shade_height', [
			'label'      => 'Shade Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 100 ] ],
			'default'    => [ 'size' => 40, 'unit' => '%' ],
			'selectors'  => [ $shade => 'height: {{SIZE}}%;' ],
		] );
		$this->add_control( 'shade_blur', [
			'label'      => 'Shade Blur',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => [ 'size' => 40, 'unit' => 'px' ],
			'selectors'  => [ $shade => '-webkit-backdrop-filter: blur({{SIZE}}{{UNIT}}); backdrop-filter: blur({{SIZE}}{{UNIT}});' ],
		] );
		$this->add_control( 'fade_speed', [
			'label'     => 'Photo Fade (ms)',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'step'      => 50,
			'default'   => 300,
			'selectors' => [ $media => 'transition: opacity {{VALUE}}ms ease-in-out;' ],
		] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Reveal_Slider_Block() );
	}
);
