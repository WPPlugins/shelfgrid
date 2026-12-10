<?php
/**
 * Mini Cart block: the header cart. An icon in a box with a live item count, plus an optional
 * label ("Cart") and live subtotal next to it. A click opens the Quick Cart side panel
 * (includes/class-quick-cart.php) or goes to the cart page. The count and subtotal are the
 * Quick Cart's fragments, so they update after every add to cart and in the panel.
 *
 * One block, no repeater: replaces the container + Icon List + Text Badge (+ Headings) the
 * imported headers built their cart from.
 *
 * Every look is a Style tab control default; mini-cart.css holds structure only.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\General_Block_Base;
use SHELFGRID\Icons;
use SHELFGRID\Panel_Style_Controls;
use SHELFGRID\Part_Style_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once SHELFGRID_PATH . 'includes/trait-part-style-controls.php';
require_once SHELFGRID_PATH . 'includes/trait-panel-style-controls.php';

class Mini_Cart_Block extends General_Block_Base {

	use Part_Style_Controls;
	use Panel_Style_Controls;

	const STYLE = 'shelfgrid-mini-cart';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/mini-cart/mini-cart.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION . '.' . filemtime( __DIR__ . '/mini-cart.css' ) );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'mini-cart';
	}

	public function get_title() {
		return 'Mini Cart (ShelfGrid)';
	}

	public function get_icon() {
		return 'cart';
	}

	public function get_keywords() {
		return [ 'cart', 'mini cart', 'header', 'basket', 'bag', 'count', 'quick cart', 'side cart', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		/* Content ------------------------------------------------------------ */
		$this->start_controls_section( 'section_cart', [ 'label' => 'Mini Cart' ] );
		$this->add_control( 'icon', [
			'label'   => 'Icon',
			'type'    => Controls::ICONS,
			'default' => Icons::get( 'bag' ),
		] );
		$this->add_control( 'action', [
			'label'       => 'On Click',
			'type'        => Controls::SELECT,
			'default'     => 'quick',
			'options'     => [
				'quick' => 'Open Quick Cart',
				'link'  => 'Go to the cart page',
			],
			'description' => 'Quick Cart: the side panel with the cart items. On the cart and checkout pages the cart page link is used.',
		] );
		$this->add_control( 'show_count', [
			'label'   => 'Item Count',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'hide_empty', [
			'label'     => 'Hide Count at 0',
			'type'      => Controls::SWITCHER,
			'default'   => '',
			'condition' => [ 'show_count' => 'yes' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-mini-cart__count:has(> [data-count="0"])' => 'display: none;' ],
		] );
		$this->add_control( 'show_label', [
			'label'     => 'Label',
			'type'      => Controls::SWITCHER,
			'default'   => '',
			'separator' => 'before',
		] );
		$this->add_control( 'label', [
			'label'     => 'Label Text',
			'type'      => Controls::TEXT,
			'default'   => 'Cart',
			'condition' => [ 'show_label' => 'yes' ],
		] );
		$this->add_control( 'show_total', [
			'label'   => 'Subtotal',
			'type'    => Controls::SWITCHER,
			'default' => '',
		] );
		$this->end_controls_section();

		$link  = '{{WRAPPER}} .shelfgrid-mini-cart__link';
		$box   = '{{WRAPPER}} .shelfgrid-mini-cart__icon';
		$hbox  = $link . ':hover .shelfgrid-mini-cart__icon';
		$count = '{{WRAPPER}} .shelfgrid-mini-cart__count';
		$text  = '{{WRAPPER}} .shelfgrid-mini-cart__text';
		$label = '{{WRAPPER}} .shelfgrid-mini-cart__label';
		$total = '{{WRAPPER}} .shelfgrid-mini-cart__total';

		/* Icon box ----------------------------------------------------------- */
		$this->start_controls_section( 'section_box_style', [ 'label' => 'Icon', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'box_size', [
			'label'      => 'Box Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 16, 'max' => 120 ] ],
			'default'    => self::px( 44 ),
			'selectors'  => [ $box => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'box_height', [
			'label'       => 'Box Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 16, 'max' => 120 ] ],
			'default'     => [ 'size' => '', 'unit' => 'px' ],
			'description' => 'Empty: same as the box size (a square).',
			'selectors'   => [ $box => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 80 ] ],
			'default'    => self::px( 24 ),
			'selectors'  => [ $box => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BORDER, [
			'name'     => 'box_border',
			'label'    => 'Border',
			'selector' => $box,
		] );
		$this->add_control( 'box_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 50 ], 'px' => [ 'min' => 0, 'max' => 999 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ $box => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'box_states' );
		$this->start_controls_tab( 'box_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'icon_color', [
			'label'     => 'Icon Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:secondary',
			'selectors' => [ $box => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'box_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $box => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'box_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'icon_hover_color', [
			'label'     => 'Icon Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:primary',
			'selectors' => [ $hbox => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'box_hover_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $hbox => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'box_hover_border', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $hbox => 'border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Count -------------------------------------------------------------- */
		$this->start_controls_section( 'section_count_style', [ 'label' => 'Count', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_count' => 'yes' ] ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'count_typography',
			'selector'       => $count,
			'fields_options' => [
				'font_size'   => [ 'default' => self::px( 10 ) ],
				'font_weight' => [ 'default' => '600' ],
				'line_height' => [ 'default' => self::px( 16 ) ],
			],
		] );
		$this->add_control( 'count_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $count => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'count_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'global:primary',
			'selectors' => [ $count => 'background-color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::BORDER, [
			'name'     => 'count_border',
			'label'    => 'Border',
			'selector' => $count,
		] );
		$this->add_control( 'count_min_width', [
			'label'      => 'Min Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $count => 'min-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'count_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 0, 5, 0, 5 ),
			'selectors'  => [ $count => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'count_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 999 ] ],
			'default'    => self::px( 999 ),
			'selectors'  => [ $count => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'count_top', [
			'label'       => 'Offset Top',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => -30, 'max' => 30 ] ],
			'default'     => self::px( -4 ),
			'description' => 'From the top right corner of the icon box.',
			'selectors'   => [ $count => 'top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'count_right', [
			'label'      => 'Offset Right',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => -30, 'max' => 30 ] ],
			'default'    => self::px( -6 ),
			'selectors'  => [ $count => 'right: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Label + subtotal --------------------------------------------------- */
		$this->start_controls_section( 'section_text_style', [ 'label' => 'Label & Subtotal', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'text_display', [
			'label'       => 'Show',
			'type'        => Controls::SELECT,
			'default'     => 'flex',
			'options'     => [ '' => 'Inherit', 'flex' => 'Show', 'none' => 'Hide' ],
			// Desktop "Show" is the shelfgrid-d-flex class on the text, so it writes nothing.
			'skip_default_css' => true,
			'description' => 'Hide the label and subtotal on smaller screens (the icon stays).',
			'selectors'   => [ $text => 'display: {{VALUE}};' ],
		] );
		$this->add_control( 'text_order', [
			'label'                => 'Order',
			'type'                 => Controls::SELECT,
			'default'              => 'label_first',
			'options'              => [ 'label_first' => 'Label, then subtotal', 'total_first' => 'Subtotal, then label' ],
			'selectors_dictionary' => [ 'label_first' => 'column', 'total_first' => 'column-reverse' ],
			'selectors'            => [ $text => 'flex-direction: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'text_spacing', [
			'label'      => 'Space from Icon',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $link => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'line_gap', [
			'label'      => 'Line Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 2 ),
			'selectors'  => [ $text => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'text_parts' );
		$this->start_controls_tab( 'text_label', [ 'label' => 'Label' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'label_typography',
			'selector'       => $label,
			'fields_options' => [
				'font_size'   => [ 'default' => self::px( 13 ) ],
				'font_weight' => [ 'default' => '400' ],
				'line_height' => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ],
			],
		] );
		$this->add_control( 'label_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $label => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'text_total', [ 'label' => 'Subtotal' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'total_typography',
			'selector'       => $total,
			'fields_options' => [
				'font_size'   => [ 'default' => self::px( 14 ) ],
				'font_weight' => [ 'default' => '600' ],
				'line_height' => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ],
			],
		] );
		$this->add_control( 'total_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:secondary',
			'selectors' => [ $total => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		$this->register_panel_style_controls( 'Quick Cart Panel' );
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Mini_Cart_Block() );
	}
);
