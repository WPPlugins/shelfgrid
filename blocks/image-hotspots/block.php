<?php
/**
 * Image Hotspots block: pins on an image; each pin opens a small product card (photo,
 * name, a short note, price, link) on hover, focus or tap. A pin can point at a
 * WooCommerce product (name, price, photo and link come from it) or carry its own
 * title, note and link.
 *
 * Pins are placed in % of the image, so they stay on their spot at every width (the
 * image keeps its own proportions). image-hotspots.js opens pins on tap / click,
 * closes them on Esc or a click outside, and nudges a card back inside the screen.
 * Every look is a Style tab control default; image-hotspots.css holds structure only.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID_BC\Repeater;
use SHELFGRID\General_Block_Base;
use SHELFGRID\Part_Style_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once SHELFGRID_PATH . 'includes/trait-part-style-controls.php';

class Image_Hotspots_Block extends General_Block_Base {

	use Part_Style_Controls;

	const STYLE  = 'shelfgrid-image-hotspots';
	const SCRIPT = 'shelfgrid-image-hotspots';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/image-hotspots/image-hotspots.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION );
		wp_register_script( self::SCRIPT, SHELFGRID_URL . 'blocks/image-hotspots/image-hotspots.js', [], SHELFGRID_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'image-hotspots';
	}

	public function get_title() {
		return 'Image Hotspots (ShelfGrid)';
	}

	public function get_icon() {
		return 'location';
	}

	public function get_keywords() {
		return [ 'hotspot', 'pin', 'shop the look', 'lookbook', 'product', 'tooltip', 'image', 'shelfgrid' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_image', [ 'label' => 'Image' ] );
		$this->add_control( 'image', [
			'label'   => 'Image',
			'type'    => Controls::MEDIA,
			'default' => [ 'id' => 0, 'url' => SHELFGRID_BC_URL . 'assets/placeholder.svg', 'alt' => '' ],
		] );
		$this->add_control( 'image_size', [
			'label'   => 'Image Resolution',
			'type'    => Controls::SELECT,
			'default' => 'large',
			'options' => [ 'medium_large' => 'Medium Large', 'large' => 'Large', 'full' => 'Full' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_hotspots', [ 'label' => 'Hotspots' ] );
		$r = new Repeater();
		$r->add_control( 'product', [
			'label'       => 'Product',
			'type'        => Controls::REMOTE_SELECT,
			'endpoint'    => 'shelfgrid-products',
			'searchable'  => true,
			'description' => 'Name, price, photo and link come from the product. Leave empty for a custom pin.',
		] );
		$r->add_control( 'title', [ 'label' => 'Title', 'type' => Controls::TEXT, 'default' => '', 'placeholder' => 'Product name' ] );
		$r->add_control( 'note', [ 'label' => 'Note', 'type' => Controls::TEXT, 'default' => '', 'placeholder' => 'e.g. Cognac' ] );
		$r->add_control( 'link', [ 'label' => 'Link', 'type' => Controls::URL, 'description' => 'Used when no product is chosen.' ] );
		$r->add_control( 'photo', [
			'label'       => 'Card Photo',
			'type'        => Controls::MEDIA,
			'default'     => [ 'id' => 0, 'url' => '', 'alt' => '' ],
			'description' => 'Optional: replaces the product photo, e.g. the colour shown in the image.',
		] );
		$r->add_control( 'x', [
			'label'      => 'From the Left (%)',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 100, 'step' => 0.5 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ '{{WRAPPER}} {{CURRENT_ITEM}}' => 'left: {{SIZE}}%;' ],
		] );
		$r->add_control( 'y', [
			'label'      => 'From the Top (%)',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 100, 'step' => 0.5 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ '{{WRAPPER}} {{CURRENT_ITEM}}' => 'top: {{SIZE}}%;' ],
		] );
		$r->add_control( 'placement', [
			'label'   => 'Card Opens',
			'type'    => Controls::SELECT,
			'default' => 'top',
			'options' => [ 'top' => 'Above the pin', 'bottom' => 'Below the pin', 'left' => 'Left of the pin', 'right' => 'Right of the pin' ],
		] );
		$this->add_control( 'hotspots', [
			'label'       => 'Pins',
			'type'        => Controls::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{{ title || "Pin" }}}',
			'item_label'  => 'Pin',
			'default'     => [
				[ '_id' => 'h1', 'title' => 'First product', 'note' => 'Short note', 'x' => [ 'size' => 30, 'unit' => '%' ], 'y' => [ 'size' => 35, 'unit' => '%' ] ],
				[ '_id' => 'h2', 'title' => 'Second product', 'note' => 'Short note', 'x' => [ 'size' => 65, 'unit' => '%' ], 'y' => [ 'size' => 60, 'unit' => '%' ] ],
			],
		] );
		$this->add_control( 'trigger', [
			'label'        => 'Open Cards On',
			'type'         => Controls::SELECT,
			'default'      => 'hover',
			'separator'    => 'before',
			'options'      => [ 'hover' => 'Hover (tap on touch screens)', 'click' => 'Click / tap' ],
			'prefix_class' => 'shelfgrid-hs--',
		] );
		$this->add_control( 'icon', [
			'label'   => 'Pin Icon',
			'type'    => Controls::ICONS,
			'default' => [ 'library' => 'shelfgrid', 'value' => 'plus', 'svg' => '<path d="M5 12h14M12 5v14"/>', 'viewbox' => '0 0 24 24', 'stroke' => true, 'id' => 0, 'url' => '' ],
		] );
		$this->add_control( 'pulse', [
			'label'        => 'Pulse Ring',
			'type'         => Controls::SWITCHER,
			'default'      => 'yes',
			'prefix_class' => 'shelfgrid-hs--pulse-',
		] );
		$this->add_control( 'show_image', [ 'label' => 'Card Photo', 'type' => Controls::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$this->add_control( 'show_price', [ 'label' => 'Price', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'link_text', [ 'label' => 'Link Text', 'type' => Controls::TEXT, 'default' => 'View product', 'description' => 'Empty: no text link (the photo and title still link).' ] );
		$this->end_controls_section();

		$this->register_style();
	}

	private function register_style() {
		$img   = '{{WRAPPER}} .shelfgrid-hs__img';
		$dot   = '{{WRAPPER}} .shelfgrid-hs__dot';
		$on    = '{{WRAPPER}} .shelfgrid-hs__spot:hover .shelfgrid-hs__dot, {{WRAPPER}} .shelfgrid-hs__spot.is-open .shelfgrid-hs__dot, {{WRAPPER}} .shelfgrid-hs__dot:focus-visible';
		$card  = '{{WRAPPER}} .shelfgrid-hs__card';
		$photo = '{{WRAPPER}} .shelfgrid-hs__photo';

		/* Image. */
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'image_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $img => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Pins. */
		$this->start_controls_section( 'section_dot_style', [ 'label' => 'Pins', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'dot_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 16, 'max' => 90 ] ],
			'default'    => self::px( 40 ),
			'selectors'  => [ $dot => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'dot_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 48 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $dot => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'dot_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 50 ], 'px' => [ 'min' => 0, 'max' => 45 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ $dot => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'dot_shadow', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'soft',
			'options'              => [ '' => 'None', 'soft' => 'Soft', 'medium' => 'Medium' ],
			'selectors_dictionary' => [ 'soft' => '0 8px 20px -8px rgba(22, 24, 27, .5)', 'medium' => '0 12px 28px -6px rgba(22, 24, 27, .55)' ],
			'selectors'            => [ $dot => 'box-shadow: {{VALUE}};' ],
		] );
		$this->add_control( 'pulse_color', [
			'label'     => 'Pulse Color',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255, 255, 255, .7)',
			'condition' => [ 'pulse' => 'yes' ],
			'selectors' => [ $dot . '::before' => 'background-color: {{VALUE}};' ],
		] );
		$this->start_controls_tabs( 'dot_states' );
		$this->start_controls_tab( 'dot_state_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'dot_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#FFFFFF', 'selectors' => [ $dot => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'dot_color', [ 'label' => 'Icon Color', 'type' => Controls::COLOR, 'default' => '#16181B', 'selectors' => [ $dot => 'color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'dot_state_open', [ 'label' => 'Hover / Open' ] );
		$this->add_control( 'dot_open_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#16181B', 'selectors' => [ $on => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'dot_open_color', [ 'label' => 'Icon Color', 'type' => Controls::COLOR, 'default' => '#FFFFFF', 'selectors' => [ $on => 'color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Card. */
		$this->start_controls_section( 'section_card_style', [ 'label' => 'Card', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'card_width', [
			'label'      => 'Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 160, 'max' => 420 ] ],
			'default'    => self::px( 280 ),
			'selectors'  => [ $card => 'width: min({{SIZE}}{{UNIT}}, 86vw);' ],
		] );
		$this->add_responsive_control( 'card_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 12, 16, 12, 12 ),
			'selectors'  => [ $card => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_gap', [
			'label'      => 'Photo Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 14 ),
			'selectors'  => [ $card => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'card_distance', [
			'label'      => 'Distance From the Pin',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 12 ),
			// The card's ::after bridge fills the same gap, so the pointer can travel from pin to card.
			'selectors'  => [
				'{{WRAPPER}} .shelfgrid-hs__spot.is-top .shelfgrid-hs__card'           => 'margin-bottom: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .shelfgrid-hs__spot.is-bottom .shelfgrid-hs__card'        => 'margin-top: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .shelfgrid-hs__spot.is-left .shelfgrid-hs__card'          => 'margin-right: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .shelfgrid-hs__spot.is-right .shelfgrid-hs__card'         => 'margin-left: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .shelfgrid-hs__spot.is-top .shelfgrid-hs__card::after'    => 'height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .shelfgrid-hs__spot.is-bottom .shelfgrid-hs__card::after' => 'height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .shelfgrid-hs__spot.is-left .shelfgrid-hs__card::after'   => 'width: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .shelfgrid-hs__spot.is-right .shelfgrid-hs__card::after'  => 'width: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_control( 'card_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $card => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'card_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#FFFFFF', 'selectors' => [ $card => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'card_shadow', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'medium',
			'options'              => [ '' => 'None', 'soft' => 'Soft', 'medium' => 'Medium' ],
			'selectors_dictionary' => [ 'soft' => '0 10px 30px -12px rgba(22, 24, 27, .35)', 'medium' => '0 18px 44px -14px rgba(22, 24, 27, .45)' ],
			'selectors'            => [ $card => 'box-shadow: {{VALUE}};' ],
		] );
		$this->add_control( 'photo_heading', [ 'label' => 'Photo', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_responsive_control( 'photo_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 32, 'max' => 140 ] ],
			'default'    => self::px( 72 ),
			'selectors'  => [ $photo => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'photo_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ $photo => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'photo_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#F4F1EC', 'selectors' => [ $photo => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_section();

		/* Card text. */
		$this->start_controls_section( 'section_text_style', [ 'label' => 'Card Text', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'title_heading', [ 'label' => 'Title', 'type' => Controls::HEADING ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'title_typo',
			'selector'       => '{{WRAPPER}} .shelfgrid-hs__title',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 16 ) ], 'font_weight' => [ 'default' => '600' ], 'line_height' => [ 'default' => [ 'size' => 1.25, 'unit' => 'em' ] ] ],
		] );
		$this->add_control( 'title_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#16181B', 'selectors' => [ '{{WRAPPER}} .shelfgrid-hs__title' => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'title_hover_color', [ 'label' => 'Hover Color', 'type' => Controls::COLOR, 'default' => '#93471F', 'selectors' => [ '{{WRAPPER}} a.shelfgrid-hs__title:hover' => 'color: {{VALUE}};' ] ] );

		$this->add_control( 'note_heading', [ 'label' => 'Note', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'note_typo',
			'selector'       => '{{WRAPPER}} .shelfgrid-hs__note',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 13 ) ], 'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ] ],
		] );
		$this->add_control( 'note_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#5B5F66', 'selectors' => [ '{{WRAPPER}} .shelfgrid-hs__note' => 'color: {{VALUE}};' ] ] );

		$this->add_control( 'price_heading', [ 'label' => 'Price', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'price_typo',
			'selector'       => '{{WRAPPER}} .shelfgrid-hs__price',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 15 ) ], 'font_weight' => [ 'default' => '700' ], 'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ] ],
		] );
		$this->add_control( 'price_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#16181B', 'selectors' => [ '{{WRAPPER}} .shelfgrid-hs__price' => 'color: {{VALUE}};' ] ] );

		$this->add_control( 'more_heading', [ 'label' => 'Link', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'more_typo',
			'selector'       => '{{WRAPPER}} .shelfgrid-hs__more',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 13 ) ], 'font_weight' => [ 'default' => '600' ], 'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ] ],
		] );
		$this->add_control( 'more_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#93471F', 'selectors' => [ '{{WRAPPER}} .shelfgrid-hs__more' => 'color: {{VALUE}};' ] ] );
		$this->add_responsive_control( 'body_gap', [
			'label'      => 'Line Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 4 ),
			'separator'  => 'before',
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-hs__body' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/**
	 * Card data for one pin: product values first, the pin's own fields on top.
	 *
	 * @param array $item Repeater row.
	 * @return array{title:string,note:string,url:string,price:string,photo:string}
	 */
	public function pin_data( array $item ) {
		$data    = [ 'title' => '', 'note' => '', 'url' => '', 'price' => '', 'photo' => '' ];
		$product = ( ! empty( $item['product'] ) && function_exists( 'wc_get_product' ) ) ? wc_get_product( (int) $item['product'] ) : null;
		if ( $product && $product->is_visible() ) {
			$data['title'] = $product->get_name();
			$data['url']   = $product->get_permalink();
			$data['price'] = $product->get_price_html();
			$data['photo'] = $product->get_image( 'woocommerce_thumbnail', [ 'loading' => 'lazy' ] );
		} elseif ( ! empty( $item['link']['url'] ) ) {
			$data['url'] = $item['link']['url'];
		}
		if ( '' !== trim( (string) ( $item['title'] ?? '' ) ) ) {
			$data['title'] = trim( (string) $item['title'] );
		}
		if ( ! empty( $item['photo']['id'] ) || ! empty( $item['photo']['url'] ) ) {
			$data['photo'] = $this->get_image_html( (array) $item['photo'], 'woocommerce_thumbnail', [ 'loading' => 'lazy' ] );
		}
		$data['note'] = trim( (string) ( $item['note'] ?? '' ) );
		return $data;
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Image_Hotspots_Block() );
	}
);
