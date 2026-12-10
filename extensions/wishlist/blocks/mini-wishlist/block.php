<?php
/**
 * Mini Wishlist block: the header wishlist. An icon in a box with a live count of the products in
 * the wishlist, plus an optional label ("Wishlist"). A click opens the Quick Wishlist side panel
 * (includes/class-quick-wishlist.php: the list with add to cart) or goes to a page you choose.
 * The count follows the shopper's list (assets/js/quick-lists.js).
 *
 * One block, no repeater: replaces the container + Icon List + Text Badge the imported headers
 * built their wishlist icon from.
 *
 * Every look is a Style tab control default; mini-wishlist.css holds structure only.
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

class Mini_Wishlist_Block extends General_Block_Base {

	use Part_Style_Controls;
	use Panel_Style_Controls;

	const STYLE = 'shelfgrid-mini-wishlist';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_WISHLIST_URL . 'blocks/mini-wishlist/mini-wishlist.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION . '.' . filemtime( __DIR__ . '/mini-wishlist.css' ) );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'mini-wishlist';
	}

	public function get_title() {
		return 'Mini Wishlist (ShelfGrid)';
	}

	public function get_icon() {
		return 'heart';
	}

	public function get_keywords() {
		return [ 'wishlist', 'mini wishlist', 'favourites', 'favorites', 'heart', 'header', 'count', 'side panel', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		/* Content ------------------------------------------------------------ */
		$this->start_controls_section( 'section_wishlist', [ 'label' => 'Mini Wishlist' ] );
		$this->add_control( 'icon', [
			'label'   => 'Icon',
			'type'    => Controls::ICONS,
			'default' => Icons::get( 'heart' ),
		] );
		$this->add_control( 'action', [
			'label'       => 'On Click',
			'type'        => Controls::SELECT,
			'default'     => 'quick',
			'options'     => [
				'quick' => 'Open Quick Wishlist',
				'link'  => 'Go to a link',
			],
			'description' => 'Quick Wishlist: the side panel with the wishlist products and their add to cart buttons.',
		] );
		$this->add_control( 'link', [
			'label'     => 'Link',
			'type'      => Controls::URL,
			'default'   => [ 'url' => '', 'is_external' => '', 'nofollow' => '' ],
			'condition' => [ 'action' => 'link' ],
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
			'selectors' => [ '{{WRAPPER}} .shelfgrid-mini-wishlist__count:has(> [data-count="0"])' => 'display: none;' ],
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
			'default'   => 'Wishlist',
			'condition' => [ 'show_label' => 'yes' ],
		] );
		$this->end_controls_section();

		$link  = '{{WRAPPER}} .shelfgrid-mini-wishlist__link';
		$box   = '{{WRAPPER}} .shelfgrid-mini-wishlist__icon';
		$hbox  = $link . ':hover .shelfgrid-mini-wishlist__icon';
		$count = '{{WRAPPER}} .shelfgrid-mini-wishlist__count';
		$text  = '{{WRAPPER}} .shelfgrid-mini-wishlist__text';
		$label = '{{WRAPPER}} .shelfgrid-mini-wishlist__label';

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

		/* Label ------------------------------------------------------------ */
		$this->start_controls_section( 'section_text_style', [ 'label' => 'Label', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_label' => 'yes' ] ] );
		$this->add_responsive_control( 'text_display', [
			'label'       => 'Show',
			'type'        => Controls::SELECT,
			'default'     => 'flex',
			'options'     => [ '' => 'Inherit', 'flex' => 'Show', 'none' => 'Hide' ],
			// Desktop "Show" is the shelfgrid-d-flex class on the text, so it writes nothing.
			'skip_default_css' => true,
			'description' => 'Hide the label on smaller screens (the icon stays).',
			'selectors'   => [ $text => 'display: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'text_spacing', [
			'label'      => 'Space from Icon',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $link => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'label_typography',
			'selector'       => $label,
			'fields_options' => [
				'font_size'   => [ 'default' => self::px( 13 ) ],
				'font_weight' => [ 'default' => '400' ],
				'line_height' => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ],
			],
		] );
		$this->start_controls_tabs( 'label_states' );
		$this->start_controls_tab( 'label_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'label_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $label => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'label_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'label_hover_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $link . ':hover .shelfgrid-mini-wishlist__label' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		$this->register_panel_style_controls( 'Wishlist Panel' );
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Mini_Wishlist_Block() );
	}
);
