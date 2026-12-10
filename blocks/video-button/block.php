<?php
/**
 * Video Button block: a play button that opens a YouTube / Vimeo / MP4 video in a
 * popup. Two looks from the themexriver Axisory home page: "Circle" (two thin
 * offset rings, a dark play bubble and "Watch Video", "as-plybtn-2") and "Inline"
 * (play icon + text link, "as-plybtn-1"). Hover changes the colours only; the
 * reference's spinning ring is left out.
 *
 * Every look is a Style tab control default (video-button.css holds structure only). The
 * control defaults are the Circle look; the Inline style swaps in STYLE_DEFAULTS for the
 * values it doesn't save (prepare_settings()).
 *
 * The popup is a <dialog> built by video-button.js on the first click; the player
 * iframe only exists while the dialog is open.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\General_Block_Base;
use SHELFGRID\Icons;
use SHELFGRID\Part_Style_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once SHELFGRID_PATH . 'includes/trait-part-style-controls.php';

class Video_Button_Block extends General_Block_Base {

	use Part_Style_Controls;

	const STYLE  = 'shelfgrid-video-button';
	const SCRIPT = 'shelfgrid-video-button';

	/** Kit colours with the fallbacks the old stylesheet used. */
	const PRIMARY   = 'var(--shelfgrid-color-primary, #1d1ee3)';
	const SECONDARY = 'var(--shelfgrid-color-secondary, #050519)';

	/**
	 * Defaults of the Inline style, where they differ from the controls' (Circle) defaults. Used
	 * only for values the block didn't save.
	 */
	const STYLE_DEFAULTS = [
		'inline' => [
			'icon_box'                    => [ 'size' => '', 'unit' => 'px' ],
			'icon_size'                   => [ 'size' => 18, 'unit' => 'px' ],
			'icon_bg'                     => '',
			'icon_color'                  => 'var(--shelfgrid-color-accent, #10ecb0)',
			'icon_hover_bg'               => '',
			'text_max_width'              => [ 'size' => '', 'unit' => '%' ],
			'typography_font_family'      => 'global:text',
			'typography_font_size'        => [ 'size' => 16, 'unit' => 'px' ],
			'typography_line_height'      => [ 'size' => '', 'unit' => 'em' ],
		],
	];

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/video-button/video-button.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION );
		wp_register_script( self::SCRIPT, SHELFGRID_URL . 'blocks/video-button/video-button.js', [], SHELFGRID_VERSION, [ 'in_footer' => true ] );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'video-button';
	}

	public function get_title() {
		return 'Video Button (ShelfGrid)';
	}

	public function get_icon() {
		return 'controls-play';
	}

	public function get_keywords() {
		return [ 'video', 'play', 'popup', 'lightbox', 'youtube', 'vimeo', 'watch', 'shelfgrid' ];
	}

	/** The Inline style picks its own defaults for the values the block didn't save. */
	public function prepare_settings( array $attributes ) {
		$style = (string) ( $attributes['style'] ?? 'circle' );
		foreach ( self::STYLE_DEFAULTS[ $style ] ?? [] as $id => $value ) {
			if ( ! array_key_exists( $id, $attributes ) ) {
				$attributes[ $id ] = $value;
			}
		}
		return parent::prepare_settings( $attributes );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_video', [ 'label' => 'Video Button' ] );
		$this->add_control( 'style', [
			'label'        => 'Style',
			'type'         => Controls::CHOOSE,
			'inline'       => true,
			'toggle'       => false,
			'default'      => 'circle',
			'options'      => [
				'circle' => [ 'title' => 'Circle', 'icon' => 'image' ],
				'inline' => [ 'title' => 'Inline', 'icon' => 'text' ],
			],
			// Variant hook for video-button.css's structure rules (ring / bubble positions).
			'prefix_class' => 'shelfgrid-video-button--',
		] );
		$this->add_control( 'video_url', [
			'label'       => 'Video URL',
			'type'        => Controls::TEXT,
			'default'     => '',
			'placeholder' => 'https://www.youtube.com/watch?v=…',
			'description' => 'YouTube, Vimeo or a direct .mp4 / .webm link.',
		] );
		$this->add_control( 'text', [
			'label'   => 'Text',
			'type'    => Controls::TEXT,
			'default' => 'Watch Video',
		] );
		$this->add_control( 'icon', [
			'label'   => 'Icon',
			'type'    => Controls::ICONS,
			'default' => Icons::get( 'play-fill' ),
		] );
		$this->add_control( 'popup', [
			'label'       => 'Open in Popup',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Off: the button links to the video page in a new tab.',
		] );
		$this->end_controls_section();

		$btn  = '{{WRAPPER}} .shelfgrid-video-button__button';
		$hov  = $btn . ':hover';
		$icon = '{{WRAPPER}} .shelfgrid-video-button__icon';
		$text = '{{WRAPPER}} .shelfgrid-video-button__text';
		$ring = '{{WRAPPER}} .shelfgrid-video-button__ring';

		/* General: alignment and the button box. */
		$this->start_controls_section( 'section_style', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'inline'    => true,
			'options'   => [
				'left'   => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'  => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors' => [ '{{WRAPPER}}' => 'text-align: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'size', [
			'label'      => 'Circle Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 80, 'max' => 400 ] ],
			'default'    => self::px( 190 ),
			'condition'  => [ 'style' => 'circle' ],
			// The circle stacks its text in the middle.
			'selectors'  => [ $btn => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; flex-direction: column; justify-content: center; text-align: center;' ],
		] );
		$this->add_responsive_control( 'icon_gap', [
			'label'      => 'Icon Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 8 ),
			'condition'  => [ 'style' => 'inline' ],
			'selectors'  => [ $btn => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Rings (Circle). */
		$this->start_controls_section( 'section_rings_style', [ 'label' => 'Rings', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'style' => 'circle' ] ] );
		$this->add_control( 'ring_width', [
			'label'      => 'Line Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 10 ] ],
			'default'    => self::px( 1 ),
			'condition'  => [ 'style' => 'circle' ],
			'selectors'  => [ $ring => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'ring2_x', [
			'label'       => 'Second Ring Offset X',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => -60, 'max' => 60 ] ],
			'default'     => self::px( -10 ),
			'condition'   => [ 'style' => 'circle' ],
			'selectors'   => [ $ring . '.is-2' => 'transform: translate({{SIZE}}{{UNIT}}, {{ring2_y.SIZE}}{{ring2_y.UNIT}});' ],
		] );
		$this->add_control( 'ring2_y', [
			'label'      => 'Second Ring Offset Y',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => -60, 'max' => 60 ] ],
			'default'    => self::px( 20 ),
			'condition'  => [ 'style' => 'circle' ],
			'selectors'  => [ $ring . '.is-2' => 'transform: translate({{ring2_x.SIZE}}{{ring2_x.UNIT}}, {{SIZE}}{{UNIT}});' ],
		] );
		$this->start_controls_tabs( 'ring_states' );
		$this->start_controls_tab( 'ring_state_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'ring_color', [
			'label'     => 'Ring Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, ' . self::SECONDARY . ' 24%, transparent)',
			'condition' => [ 'style' => 'circle' ],
			'selectors' => [ $ring => 'border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'ring_state_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'ring_hover_color', [
			'label'     => 'Ring Color',
			'type'      => Controls::COLOR,
			'default'   => self::PRIMARY,
			'condition' => [ 'style' => 'circle' ],
			'selectors' => [ $hov . ' .shelfgrid-video-button__ring' => 'border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Play bubble + icon. */
		$this->start_controls_section( 'section_icon_style', [ 'label' => 'Play Icon', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'icon_box', [
			'label'       => 'Play Bubble Size',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 16, 'max' => 160 ] ],
			'default'     => self::px( 80 ),
			'description' => 'Inline style: empty by default (the icon alone).',
			'selectors'   => [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 80 ] ],
			'default'    => self::px( 30 ),
			'selectors'  => [ $icon => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_radius', [
			'label'      => 'Bubble Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 50 ], 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ $icon => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'icon_states' );
		$this->start_controls_tab( 'icon_state_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'icon_bg', [
			'label'     => 'Bubble Color',
			'type'      => Controls::COLOR,
			'default'   => self::SECONDARY,
			'selectors' => [ $icon => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_color', [
			'label'     => 'Icon Color',
			'type'      => Controls::COLOR,
			'default'   => '#fff',
			'selectors' => [ $icon => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'icon_state_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'icon_hover_bg', [
			'label'     => 'Bubble Color',
			'type'      => Controls::COLOR,
			'default'   => self::PRIMARY,
			'selectors' => [ $hov . ' .shelfgrid-video-button__icon' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_hover_color', [
			'label'     => 'Icon Color',
			'type'      => Controls::COLOR,
			'selectors' => [ $hov . ' .shelfgrid-video-button__icon' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Text. */
		$this->start_controls_section( 'section_text_style', [ 'label' => 'Text', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'typography',
			'selector'       => $text,
			'fields_options' => [
				'font_family' => [ 'default' => 'global:primary' ],
				'font_size'   => [ 'default' => self::px( 22 ) ],
				'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ],
			],
		] );
		$this->add_responsive_control( 'text_max_width', [
			'label'       => 'Max Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%', 'px' ],
			'range'       => [ '%' => [ 'min' => 10, 'max' => 100 ], 'px' => [ 'min' => 20, 'max' => 400 ] ],
			'default'     => [ 'size' => 70, 'unit' => '%' ],
			'description' => 'Inline style: empty by default.',
			'selectors'   => [ $text => 'max-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'states' );
		$this->start_controls_tab( 'state_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'text_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => self::SECONDARY,
			'selectors' => [ $text => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'state_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'text_hover_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => self::PRIMARY,
			'selectors' => [ $hov . ' .shelfgrid-video-button__text' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	/**
	 * Embed URL for the popup player, or '' when the link is not YouTube / Vimeo.
	 *
	 * @param string $url Video page URL.
	 * @return string
	 */
	public static function embed_url( $url ) {
		if ( preg_match( '~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([\w-]{11})~', $url, $m ) ) {
			return 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0';
		}
		if ( preg_match( '~vimeo\.com/(?:video/)?(\d+)~', $url, $m ) ) {
			return 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1';
		}
		return '';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Video_Button_Block() );
	}
);
