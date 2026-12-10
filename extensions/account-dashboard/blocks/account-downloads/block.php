<?php
/**
 * Account Downloads block: the files the signed-in customer can download
 * (wc_get_customer_available_downloads(), so the woocommerce_customer_get_downloadable_products
 * filter applies), one row each — product and file name, downloads left, expiry, Download button —
 * for the Downloads Account Design (includes/class-account-designs.php).
 *
 * Every row is a grid whose areas (product, remaining, expires, action) the Layout control sets per
 * device: Table (one line, with column titles) or Compact (product + button, then the details).
 * Every look is a Style tab control default; account-downloads.css holds structure only.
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

class Account_Downloads_Block extends General_Block_Base {

	use Part_Style_Controls;

	const STYLE = 'shelfgrid-account-downloads';

	/** Bootstrap "download" icon path (16×16). */
	const ICON = '<path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5"/><path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708z"/>';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_ACCOUNT_URL . 'blocks/account-downloads/account-downloads.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION . '.' . filemtime( __DIR__ . '/account-downloads.css' ) );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'account-downloads';
	}

	public function get_title() {
		return 'Account Downloads (ShelfGrid)';
	}

	public function get_icon() {
		return 'download';
	}

	public function get_keywords() {
		return [ 'account', 'my account', 'downloads', 'files', 'digital', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		/* Content ------------------------------------------------------------ */
		$this->start_controls_section( 'section_downloads', [ 'label' => 'Downloads' ] );
		$this->add_control( 'show_head', [ 'label' => 'Column Titles', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_file', [
			'label'       => 'File Name',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Under the product name, when it differs from it.',
		] );
		$this->add_control( 'show_remaining', [ 'label' => 'Downloads Left', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_expires', [ 'label' => 'Expiry', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_icon', [ 'label' => 'Button Icon', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'button_text', [ 'label' => 'Button Text', 'type' => Controls::TEXT, 'default' => 'Download', 'separator' => 'before' ] );
		$this->add_control( 'unlimited_text', [ 'label' => 'Unlimited Downloads Text', 'type' => Controls::TEXT, 'default' => 'Unlimited' ] );
		$this->add_control( 'never_text', [ 'label' => 'No Expiry Text', 'type' => Controls::TEXT, 'default' => 'Never' ] );
		$this->add_control( 'empty_text', [
			'label'     => 'No Downloads Text',
			'type'      => Controls::TEXT,
			'default'   => 'No downloads available yet.',
			'separator' => 'before',
		] );
		$this->add_control( 'shop_text', [
			'label'       => 'Shop Button Text (no downloads)',
			'type'        => Controls::TEXT,
			'default'     => 'Browse products',
			'description' => 'Empty: no button.',
		] );
		$this->end_controls_section();

		$w    = '{{WRAPPER}}';
		$card = $w . ' .shelfgrid-account-dl__card';
		$row  = $w . ' .shelfgrid-account-dl__row';
		$body = $row . ':not(.shelfgrid-account-dl__row--head)';
		$hd   = $w . ' .shelfgrid-account-dl__row--head';
		$btn  = $body . ' .shelfgrid-account-dl__button';
		$emp  = $w . ' .shelfgrid-account-dl__empty';
		$shop = $emp . ' .shelfgrid-account-dl__shop';

		/* Card --------------------------------------------------------------- */
		$this->start_controls_section( 'section_card_style', [ 'label' => 'Card', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'card_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $card => 'background-color: {{VALUE}};' ],
		] );
		$this->add_line_border( 'card_border', $card, 'color-mix(in srgb, currentColor 12%, transparent)' );
		$this->add_control( 'card_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $card => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 20, 24, 20, 24 ),
			'selectors'  => [ $card => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [ 'name' => 'card_shadow', 'selector' => $card ] );
		$this->end_controls_section();

		/* Rows --------------------------------------------------------------- */
		$this->start_controls_section( 'section_rows_style', [ 'label' => 'Rows', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'dl_layout', [
			'label'                => 'Layout',
			'type'                 => Controls::SELECT,
			'default'              => 'table',
			'mobile_default'       => 'compact',
			'options'              => [ 'table' => 'Table (one line)', 'compact' => 'Compact (two lines)' ],
			// All columns are fractions, so the titles row and every file row split the width alike.
			'selectors_dictionary' => [
				'table'   => 'grid-template-columns: minmax(0, 2.2fr) minmax(0, 1fr) minmax(0, 1fr) minmax(0, 1fr); grid-template-areas: "product remaining expires action"',
				'compact' => 'grid-template-columns: minmax(0, 1fr) auto; grid-template-areas: "product action" "remaining expires"',
			],
			'selectors'            => [ $row => '{{VALUE}};' ],
		] );
		$this->add_responsive_control( 'col_gap', [
			'label'      => 'Space Between Columns',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $row => 'column-gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'row_padding', [
			'label'      => 'Row Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 14, 0, 14, 0 ),
			'selectors'  => [ $row => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'row_divider', [
			'label'     => 'Row Divider',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 10%, transparent)',
			'selectors' => [ $row . ' + .shelfgrid-account-dl__row' => 'border-top: 1px solid {{VALUE}};' ],
		] );
		$this->add_control( 'product_heading', [ 'label' => 'Product', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'product_typography',
			'selector'       => $body . ' .shelfgrid-account-dl__name',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 15 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'product_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $body . ' .shelfgrid-account-dl__name' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'product_hover', [
			'label'     => 'Hover Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:primary',
			'selectors' => [ $body . ' a.shelfgrid-account-dl__name:hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'file_color', [
			'label'     => 'File Name Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 60%, transparent)',
			'condition' => [ 'show_file' => 'yes' ],
			'selectors' => [ $body . ' .shelfgrid-account-dl__file' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'details_heading', [ 'label' => 'Downloads Left & Expiry', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'details_typography',
			'selector'       => $body . ' .shelfgrid-account-dl__remaining, ' . $body . ' .shelfgrid-account-dl__expires',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ] ],
		] );
		$this->add_control( 'details_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $body . ' .shelfgrid-account-dl__remaining, ' . $body . ' .shelfgrid-account-dl__expires' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'label_color', [
			'label'       => 'Small Label Color',
			'type'        => Controls::COLOR,
			'default'     => 'color-mix(in srgb, currentColor 55%, transparent)',
			'description' => '"Downloads left" / "Expires" before the value in the Compact layout.',
			'selectors'   => [ $body . ' .shelfgrid-account-dl__label' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'head_heading', [ 'label' => 'Column Titles', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_head' => 'yes' ] ] );
		$this->add_responsive_control( 'head_display', [
			'label'                => 'Show',
			'type'                 => Controls::SELECT,
			'default'              => 'show',
			'mobile_default'       => 'hide',
			'options'              => [ 'show' => 'Show', 'hide' => 'Hide' ],
			'condition'            => [ 'show_head' => 'yes' ],
			'description'          => 'Hidden on mobile by default, where rows use the Compact layout.',
			'selectors_dictionary' => [ 'show' => 'display: grid', 'hide' => 'display: none' ],
			'selectors'            => [ $hd => '{{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'head_typography',
			'selector'       => $hd,
			'condition'      => [ 'show_head' => 'yes' ],
			'fields_options' => [
				'font_size'      => [ 'default' => self::px( 12 ) ],
				'font_weight'    => [ 'default' => '600' ],
				'text_transform' => [ 'default' => 'uppercase' ],
				'letter_spacing' => [ 'default' => self::px( 0.6 ) ],
			],
		] );
		$this->add_control( 'head_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, currentColor 60%, transparent)',
			'condition' => [ 'show_head' => 'yes' ],
			'selectors' => [ $hd => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'head_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 0, 0, 10, 0 ),
			'condition'  => [ 'show_head' => 'yes' ],
			'selectors'  => [ $hd => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Button ------------------------------------------------------------- */
		$this->start_controls_section( 'section_button_style', [ 'label' => 'Download Button', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'button_typography',
			'selector'       => $btn,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 13 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'button_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 8, 14, 8, 14 ),
			'selectors'  => [ $btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'button_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'button_icon_gap', [
			'label'      => 'Icon Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 7 ),
			'condition'  => [ 'show_icon' => 'yes' ],
			'selectors'  => [ $btn => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'button_states' );
		$this->start_controls_tab( 'button_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'button_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $btn => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'button_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'global:primary', 'selectors' => [ $btn => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'button_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'button_hover_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $btn . ':hover' => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'button_hover_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'global:secondary', 'selectors' => [ $btn . ':hover' => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* No downloads ------------------------------------------------------- */
		$this->start_controls_section( 'section_empty_style', [ 'label' => 'No Downloads', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'empty_typography',
			'selector'       => $emp . ' .shelfgrid-account-dl__empty-text',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 15 ) ] ],
		] );
		$this->add_control( 'empty_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $emp . ' .shelfgrid-account-dl__empty-text' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'shop_heading', [ 'label' => 'Shop Button', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'shop_typography',
			'selector'       => $shop,
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '600' ] ],
		] );
		$this->add_control( 'shop_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 10, 20, 10, 20 ),
			'selectors'  => [ $shop => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'shop_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $shop => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'shop_color', [ 'label' => 'Text Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $shop => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'shop_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => 'global:primary', 'selectors' => [ $shop => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'shop_hover_bg', [ 'label' => 'Hover Background', 'type' => Controls::COLOR, 'default' => 'global:secondary', 'selectors' => [ $shop . ':hover' => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Account_Downloads_Block() );
	}
);
