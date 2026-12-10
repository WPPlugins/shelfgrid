<?php
/**
 * Image block, modelled on Elementor's Image widget: image + size, caption
 * (attachment / custom), link (none / media file / custom URL) with an optional
 * lightbox, alignment, width / max-width / height / object-fit / position,
 * Normal / Hover opacity + CSS filters, hover animation, border, radius,
 * shadow, and caption style controls.
 *
 * The lightbox is a shared <dialog> built by image.js on first click; the
 * script only loads on pages where an image opens in a lightbox.
 *
 * Vertical parallax (like GSAP ScrollSmoother data-speed): parallax.js moves
 * the <img> at Speed x the scroll rate, at its natural spot when centred in the
 * viewport. "Inside Frame" clips it to its box and scales it just enough to
 * cover the travel. Loads only on pages with a parallax image.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\General_Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Image_Block extends General_Block_Base {

	const STYLE  = 'shelfgrid-image';
	const SCRIPT = 'shelfgrid-image';
	const PARALLAX = 'shelfgrid-image-parallax';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/image/image.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION );
		wp_register_script( self::SCRIPT, SHELFGRID_URL . 'blocks/image/image.js', [], SHELFGRID_VERSION, [ 'in_footer' => true ] );
		wp_register_script( self::PARALLAX, SHELFGRID_URL . 'blocks/image/parallax.js', [], SHELFGRID_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'image';
	}

	public function get_title() {
		return 'Image (ShelfGrid)';
	}

	public function get_icon() {
		return 'format-image';
	}

	public function get_keywords() {
		return [ 'image', 'photo', 'picture', 'visual', 'lightbox', 'caption', 'shelfgrid' ];
	}

	/** @return array Registered image sizes for the Image Size select. */
	private static function get_size_options() {
		$out = [];
		foreach ( wp_get_registered_image_subsizes() as $name => $size ) {
			$out[ $name ] = ucwords( str_replace( [ '_', '-' ], ' ', $name ) ) . ' - ' . (int) $size['width'] . ' x ' . (int) $size['height'];
		}
		$out['full'] = 'Full';
		return $out;
	}

	/** @return string Caption for the current settings ('' for none). */
	public function get_caption( array $s ) {
		if ( 'custom' === $s['caption_source'] ) {
			return (string) $s['caption'];
		}
		if ( 'attachment' === $s['caption_source'] && ! empty( $s['image']['id'] ) ) {
			return (string) wp_get_attachment_caption( (int) $s['image']['id'] );
		}
		return '';
	}

	protected function register_controls() {
		$this->register_content_controls();
		$this->register_image_style_controls();
		$this->register_caption_style_controls();
	}

	/* --- Content --------------------------------------------------------- */

	protected function register_content_controls() {
		$this->start_controls_section( 'section_image', [ 'label' => 'Image' ] );

		$this->add_control( 'image', [
			'label'   => 'Choose Image',
			'type'    => Controls::MEDIA,
			'default' => [ 'id' => 0, 'url' => SHELFGRID_BC_URL . 'assets/placeholder.svg', 'alt' => '' ],
		] );
		$this->add_control( 'image_size', [
			'label'   => 'Image Resolution',
			'type'    => Controls::SELECT,
			'default' => 'large',
			'options' => self::get_size_options(),
		] );
		$this->add_control( 'caption_source', [
			'label'   => 'Caption',
			'type'    => Controls::SELECT,
			'inline'  => true,
			'default' => 'none',
			'options' => [ 'none' => 'None', 'attachment' => 'Attachment Caption', 'custom' => 'Custom Caption' ],
		] );
		$this->add_control( 'caption', [
			'label'       => 'Custom Caption',
			'type'        => Controls::TEXT,
			'placeholder' => 'Enter your image caption',
			'condition'   => [ 'caption_source' => 'custom' ],
		] );
		$this->add_control( 'link_to', [
			'label'   => 'Link',
			'type'    => Controls::SELECT,
			'inline'  => true,
			'default' => 'none',
			'options' => [ 'none' => 'None', 'file' => 'Media File', 'custom' => 'Custom URL' ],
		] );
		$this->add_control( 'link', [
			'label'     => 'Link',
			'type'      => Controls::URL,
			'condition' => [ 'link_to' => 'custom' ],
		] );
		$this->add_control( 'open_lightbox', [
			'label'       => 'Lightbox',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Open the full image in a popup instead of following the link.',
			'condition'   => [ 'link_to' => 'file' ],
		] );
		$this->add_lazy_load_controls( [], [ 'none' => 'Off (priority)' ], 'Native: WordPress / browser lazy loading. After page load: the image loads Delay ms after the page has loaded, once near the viewport; not for the main above-the-fold image. Off: loads at once with high priority, best for the hero (LCP) image.' );

		$this->add_control( 'parallax', [
			'label'     => 'Vertical Parallax',
			'type'      => Controls::SWITCHER,
			'separator' => 'before',
		] );
		$this->add_control( 'parallax_speed', [
			'label'       => 'Speed',
			'type'        => Controls::SLIDER,
			'default'     => [ 'size' => 0.9, 'unit' => 'px' ],
			'range'       => [ 'px' => [ 'min' => 0.5, 'max' => 1.5, 'step' => 0.05 ] ],
			'description' => '1 = normal scroll. Below 1 the image lags behind the page, above 1 it moves ahead (GSAP data-speed).',
			'condition'   => [ 'parallax' => 'yes' ],
		] );
		$this->add_control( 'parallax_clip', [
			'label'       => 'Inside Frame',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Moves the image inside its own box (clipped, slightly zoomed) instead of moving the whole box.',
			'condition'   => [ 'parallax' => 'yes' ],
		] );
		$this->add_control( 'parallax_mobile', [
			'label'     => 'Disable on Mobile',
			'type'      => Controls::SWITCHER,
			'condition' => [ 'parallax' => 'yes' ],
		] );

		$this->end_controls_section();
	}

	/* --- Style: image ---------------------------------------------------- */

	protected function register_image_style_controls() {
		$img = '{{WRAPPER}} img';

		$this->start_controls_section( 'section_style_general', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'inline'    => true,
			'default'   => 'center',
			'options'   => [
				'left'   => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'  => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors' => [ '{{WRAPPER}}' => 'text-align: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_style_image', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );

		$this->add_responsive_control( 'width', [
			'label'      => 'Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px', 'vw' ],
			'range'      => [ '%' => [ 'min' => 1, 'max' => 100 ], 'px' => [ 'min' => 1, 'max' => 1000 ], 'vw' => [ 'min' => 1, 'max' => 100 ] ],
			// The link is inline-block (shrink-to-fit), so a % width on the image would resolve against the image's own
			// size (an image with a fixed Height then keeps its aspect width). With a Width set, the link spans the block.
			'selectors'  => [ $img => 'width: {{SIZE}}{{UNIT}};', '{{WRAPPER}} > a, {{WRAPPER}} > .shelfgrid-image__figure > a' => 'width: 100%;' ],
		] );
		$this->add_responsive_control( 'space', [
			'label'      => 'Max Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px', 'vw' ],
			'range'      => [ '%' => [ 'min' => 1, 'max' => 100 ], 'px' => [ 'min' => 1, 'max' => 1000 ], 'vw' => [ 'min' => 1, 'max' => 100 ] ],
			'default'    => [ 'size' => 100, 'unit' => '%' ],
			'selectors'  => [ $img => 'max-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'vh' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 1000 ], 'vh' => [ 'min' => 1, 'max' => 100 ] ],
			'selectors'  => [ $img => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'object_fit', [
			'label'     => 'Object Fit',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => '',
			'options'   => [ '' => 'Default', 'fill' => 'Fill', 'cover' => 'Cover', 'contain' => 'Contain', 'scale-down' => 'Scale Down' ],
			'condition' => [ 'height[size]!' => '' ],
			'selectors' => [ $img => 'object-fit: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'object_position', [
			'label'     => 'Object Position',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'center center',
			'options'   => [
				'center center' => 'Center Center',
				'center left'   => 'Center Left',
				'center right'  => 'Center Right',
				'top center'    => 'Top Center',
				'top left'      => 'Top Left',
				'top right'     => 'Top Right',
				'bottom center' => 'Bottom Center',
				'bottom left'   => 'Bottom Left',
				'bottom right'  => 'Bottom Right',
			],
			'condition' => [ 'object_fit' => 'cover' ],
			'selectors' => [ $img => 'object-position: {{VALUE}};' ],
		] );

		$this->start_controls_tabs( 'image_effects', [ 'separator' => 'before' ] );

		$this->start_controls_tab( 'normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'opacity', [
			'label'     => 'Opacity',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.01 ] ],
			'selectors' => [ $img => 'opacity: {{SIZE}};' ],
		] );
		$this->add_group_control( Group_Controls::CSS_FILTER, [
			'name'     => 'css_filters',
			'selector' => $img,
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( 'hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'opacity_hover', [
			'label'     => 'Opacity',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.01 ] ],
			'selectors' => [ '{{WRAPPER}}:hover img' => 'opacity: {{SIZE}};' ],
		] );
		$this->add_group_control( Group_Controls::CSS_FILTER, [
			'name'     => 'css_filters_hover',
			'selector' => '{{WRAPPER}}:hover img',
		] );
		$this->add_control( 'background_hover_transition', [
			'label'     => 'Transition Duration (s)',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 3, 'step' => 0.1 ] ],
			'default'   => [ 'size' => 0.3, 'unit' => 'px' ],
			'selectors' => [ $img => 'transition-duration: {{SIZE}}s;' ],
		] );
		$this->add_control( 'hover_animation', [
			'label'        => 'Hover Animation',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => '',
			'options'      => [ '' => 'None', 'grow' => 'Grow', 'shrink' => 'Shrink', 'float' => 'Float', 'sink' => 'Sink', 'rotate' => 'Rotate' ],
			'selectors_dictionary' => [ 'grow' => 'scale(1.1)', 'shrink' => 'scale(.9)', 'float' => 'translateY(-8px)', 'sink' => 'translateY(8px)', 'rotate' => 'rotate(4deg)' ],
			'selectors'    => [ '{{WRAPPER}}:hover img' => 'transform: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control( Group_Controls::BORDER, [
			'name'      => 'image_border',
			'selector'  => $img,
			'separator' => 'before',
		] );
		$this->add_responsive_control( 'image_border_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em' ],
			'selectors'  => [ $img => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'     => 'image_box_shadow',
			'selector' => $img,
		] );
		$this->add_control( 'lazy_placeholder', [
			'label'       => 'Loading Placeholder',
			'type'        => Controls::COLOR,
			'default'     => '#f0f0f1',
			'separator'   => 'before',
			'description' => 'Fills the image box until an "After page load" image arrives.',
			'condition'   => [ 'lazy_load' => 'delay' ],
			'selectors'   => [ '{{WRAPPER}} img.shelfgrid-lazy-frame' => 'background-color: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	/* --- Style: caption -------------------------------------------------- */

	protected function register_caption_style_controls() {
		$cap = '{{WRAPPER}} .shelfgrid-image__caption';

		$this->start_controls_section( 'section_style_caption', [
			'label'     => 'Caption',
			'tab'       => Controls::TAB_STYLE,
			'condition' => [ 'caption_source!' => 'none' ],
		] );

		$this->add_responsive_control( 'caption_align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'inline'    => true,
			'options'   => [
				'left'    => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center'  => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'   => [ 'title' => 'Right', 'icon' => 'align-right' ],
				'justify' => [ 'title' => 'Justified', 'icon' => 'align-justify' ],
			],
			'selectors' => [ $cap => 'text-align: {{VALUE}};' ],
		] );
		$this->add_control( 'text_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'selectors' => [ $cap => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'caption_background_color', [
			'label'     => 'Background Color',
			'type'      => Controls::COLOR,
			'selectors' => [ $cap => 'background-color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'     => 'caption_typography',
			'selector' => $cap,
		] );
		$this->add_group_control( Group_Controls::TEXT_SHADOW, [
			'name'     => 'caption_text_shadow',
			'selector' => $cap,
		] );
		$this->add_responsive_control( 'caption_space', [
			'label'      => 'Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'em', 'rem' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'    => [ 'size' => 8, 'unit' => 'px' ],
			'condition'  => [ 'caption_source!' => 'none' ],
			'selectors'  => [ $cap => 'margin-block-start: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}
}

// Register this block with ShelfGrid Block Controls, as The Pack registers its widgets at the end of each file.
add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Image_Block() );
	}
);
