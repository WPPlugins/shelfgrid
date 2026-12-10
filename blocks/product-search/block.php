<?php
/**
 * Product Search block, modelled on Blonwe's header search (https://klbtheme.com/blonwe/,
 * .header-search-form.header-search-overlay): a 48px bar with a yellow frame, a category picker,
 * and a yellow search button. On focus a white card wraps the bar and the page dims. Typing
 * fetches live results through WooCommerce's AJAX endpoint (?wc-ajax=shelfgrid_product_search)
 * into a products-only panel: product rows (thumb, price, title) and "View all".
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Search_Block extends Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'Inter';

	/** Colours of the default look: text, muted text, faint text, lines, hover tint. */
	const INK   = '#1b1f22';
	const MUTED = '#768088';
	const FAINT = '#adb5bd';
	const LINE  = '#e9ecef';
	const HOVER = '#f1f3f5';

	const STYLE  = 'shelfgrid-product-search';
	const SCRIPT = 'shelfgrid-product-search';
	const ACTION = 'shelfgrid_product_search';

	const ICON_SEARCH  = '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>';
	const ICON_CHEVRON = '<svg viewBox="0 0 10 6" width="10" height="6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m1 1 4 4 4-4"/></svg>';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-search/product-search.css', [ 'shelfgrid' ], SHELFGRID_VERSION );
		wp_register_script( self::SCRIPT, SHELFGRID_URL . 'blocks/product-search/product-search.js', [], SHELFGRID_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-search';
	}

	public function get_title() {
		return 'Product Search (ShelfGrid)';
	}

	public function get_icon() {
		return 'search';
	}

	public function get_keywords() {
		return [ 'search', 'ajax', 'live', 'autocomplete', 'product', 'shop', 'woocommerce', 'header', 'blonwe', 'shelfgrid' ];
	}

	/* ---------------------------------------------------------------------
	 * Controls.
	 * ------------------------------------------------------------------ */

	protected function register_controls() {
		$this->register_form_controls();
		$this->register_results_controls();

		// Style tab: General first, then one section per part.
		$this->register_general_style_controls();
		$this->register_field_style_controls();
		$this->register_cat_style_controls();
		$this->register_button_style_controls();
		$this->register_panel_style_controls();
		$this->register_rows_style_controls();
		$this->register_footer_style_controls();
	}

	private function register_form_controls() {
		$this->start_controls_section( 'section_form', [ 'label' => 'Search Bar' ] );
		$this->add_control( 'placeholder', [
			'label'   => 'Placeholder',
			'type'    => Controls::TEXT,
			'default' => 'Search for products...',
		] );
		$this->add_control( 'button_text', [
			'label'       => 'Button Text',
			'type'        => Controls::TEXT,
			'default'     => '',
			'description' => 'Empty shows the search icon only.',
		] );
		$this->add_control( 'show_categories', [
			'label'     => 'Category Picker',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );
		$this->add_control( 'cat_all_label', [
			'label'     => '"All" Label',
			'type'      => Controls::TEXT,
			'default'   => 'All',
			'condition' => [ 'show_categories' => 'yes' ],
		] );
		$this->add_control( 'cat_top_only', [
			'label'     => 'Top-level Categories Only',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'show_categories' => 'yes' ],
		] );
		$this->add_control( 'overlay', [
			'label'       => 'Dim Page While Searching',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'separator'   => 'before',
			'description' => 'A white card wraps the bar and the rest of the page darkens.',
		] );
		$this->end_controls_section();
	}

	private function register_results_controls() {
		$this->start_controls_section( 'section_results', [ 'label' => 'Live Results' ] );
		$this->add_control( 'live', [
			'label'   => 'Live Results',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'limit', [
			'label'     => 'Products',
			'type'      => Controls::NUMBER,
			'inline'    => true,
			'default'   => 5,
			'min'       => 1,
			'max'       => 20,
			'condition' => [ 'live' => 'yes' ],
		] );
		$this->add_control( 'min_chars', [
			'label'     => 'Minimum Characters',
			'type'      => Controls::NUMBER,
			'inline'    => true,
			'default'   => 2,
			'min'       => 1,
			'max'       => 5,
			'condition' => [ 'live' => 'yes' ],
		] );
		$this->add_control( 'delay', [
			'label'     => 'Typing Delay (ms)',
			'type'      => Controls::NUMBER,
			'inline'    => true,
			'default'   => 250,
			'min'       => 0,
			'max'       => 1500,
			'step'      => 50,
			'condition' => [ 'live' => 'yes' ],
		] );
		$this->add_control( 'search_sku', [
			'label'     => 'Match SKUs',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
			'condition' => [ 'live' => 'yes' ],
		] );
		$this->add_control( 'show_image', [
			'label'     => 'Image',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'live' => 'yes' ],
		] );
		$this->add_control( 'show_price', [
			'label'     => 'Price',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'live' => 'yes' ],
		] );
		$this->add_control( 'show_sku', [
			'label'     => 'SKU Line',
			'type'      => Controls::SWITCHER,
			'default'   => '',
			'condition' => [ 'live' => 'yes' ],
		] );
		$this->add_control( 'view_all_text', [
			'label'       => 'View All Text',
			'type'        => Controls::TEXT,
			'default'     => 'View all %s results',
			'description' => '%s is the number of matches. Empty hides the link.',
			'separator'   => 'before',
			'condition'   => [ 'live' => 'yes' ],
		] );
		$this->add_control( 'no_results_text', [
			'label'       => 'No Results Text',
			'type'        => Controls::TEXT,
			'default'     => 'No products found for “%s”.',
			'description' => '%s is the search text.',
			'condition'   => [ 'live' => 'yes' ],
		] );
		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by part. Every size, colour and font of the Blonwe look is a control default
	 * here; product-search.css keeps behaviour and structure only. Selectors start with
	 * {{WRAPPER}}, so they beat themes' global input / button styles.
	 * ------------------------------------------------------------------ */

	/** General: the bar box, accent, lines, hover tint, page dim. */
	private function register_general_style_controls() {
		$bar    = '{{WRAPPER}} .shelfgrid-ps__bar';
		$submit = '{{WRAPPER}} .shelfgrid-ps__submit';
		$frame  = 'box-shadow: inset 0 0 0 {{frame_width.SIZE}}{{frame_width.UNIT}} {{accent.VALUE}};';

		$this->start_controls_section( 'section_bar_style', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'search_width', [
			'label'       => 'Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%', 'px', 'vw' ],
			'range'       => [
				'%'  => [ 'min' => 10, 'max' => 100 ],
				'px' => [ 'min' => 120, 'max' => 1400 ],
				'vw' => [ 'min' => 10, 'max' => 100 ],
			],
			'default'     => [ 'size' => '', 'unit' => '%' ],
			'description' => 'Width of the whole search bar. Empty keeps its natural width; 100% fills the space it sits in.',
			'selectors'   => [ '{{WRAPPER}}' => 'width: {{SIZE}}{{UNIT}}; max-width: 100%;' ],
		] );
		$this->add_responsive_control( 'bar_height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 32, 'max' => 80 ] ],
			'default'    => self::px( 48 ),
			'selectors'  => [
				$bar    => 'height: {{SIZE}}{{UNIT}};',
				// The square-ish button is 6px wider than the bar is tall.
				$submit => 'min-width: calc({{SIZE}}{{UNIT}} + 6px);',
			],
		] );
		$this->add_control( 'bar_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [
				$bar    => 'border-radius: {{SIZE}}{{UNIT}};',
				$submit => 'border-radius: 0 {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}} 0;',
			],
		] );
		$this->add_control( 'accent', [
			'label'       => 'Accent',
			'type'        => Controls::COLOR,
			'default'     => '#ffc21f',
			'description' => 'Frame and button.',
			'selectors'   => [
				$bar    => $frame,
				$submit . ', ' . $submit . ':hover, ' . $submit . ':focus' => 'background-color: {{VALUE}};',
			],
		] );
		$this->add_control( 'frame_width', [
			'label'      => 'Frame Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 4 ] ],
			'default'    => self::px( 2 ),
			'selectors'  => [ $bar => $frame ],
		] );
		$this->add_control( 'field_bg', [
			'label'     => 'Field Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $bar => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'line_color', [
			'label'       => 'Line Color',
			'type'        => Controls::COLOR,
			'default'     => self::LINE,
			'separator'   => 'before',
			'description' => 'Category divider, panel border and the "View all" line.',
			'selectors'   => [
				'{{WRAPPER}} .shelfgrid-ps__cat::after' => 'background-color: {{VALUE}};',
				'{{WRAPPER}} .shelfgrid-ps__panel'      => 'border-color: {{VALUE}};',
				// Own rule: browsers without ::picker() drop a whole selector list that names it.
				'{{WRAPPER}} .shelfgrid-ps__select::picker(select)' => 'border-color: {{VALUE}};',
				'{{WRAPPER}} .shelfgrid-ps__all'        => 'border-top-color: {{VALUE}};',
			],
		] );
		$this->add_control( 'key_hover_bg', [
			'label'       => 'Hover Background',
			'type'        => Controls::COLOR,
			'default'     => self::HOVER,
			'description' => '"View all" on hover, the product row picked with the arrow keys, the hovered and chosen category in the open list.',
			'selectors'   => [
				'{{WRAPPER}} .shelfgrid-ps-item.is-active, {{WRAPPER}} .shelfgrid-ps__all:hover' => 'background-color: {{VALUE}};',
				'{{WRAPPER}} .shelfgrid-ps__select option:hover, {{WRAPPER}} .shelfgrid-ps__select option:focus-visible, {{WRAPPER}} .shelfgrid-ps__select option:checked' => 'background-color: {{VALUE}};',
			],
		] );
		$this->add_control( 'dim_color', [
			'label'     => 'Page Dim Color',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(27, 31, 34, .2)',
			'condition' => [ 'overlay' => 'yes' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps.has-overlay::before' => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	/** Search Field: the text input. */
	private function register_field_style_controls() {
		$input = '{{WRAPPER}} .shelfgrid-ps__input';

		$this->start_controls_section( 'section_field_style', [ 'label' => 'Search Field', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'input_typography', $input, [
			'font_size'   => [ 'default' => self::px( 15 ) ],
			'font_weight' => [ 'default' => '500' ],
		] );
		$this->add_control( 'field_color', [
			'label'       => 'Text Color',
			'type'        => Controls::COLOR,
			'default'     => self::INK,
			'description' => 'Typed text, category label and the keyboard focus rings.',
			'selectors'   => [
				$input . ', {{WRAPPER}} .shelfgrid-ps__cat' => 'color: {{VALUE}};',
				'{{WRAPPER}} .shelfgrid-ps__submit:focus-visible' => 'outline-color: {{VALUE}};',
			],
		] );
		$this->add_control( 'placeholder_color', [
			'label'     => 'Placeholder Color',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $input . '::placeholder' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'input_padding', [
			'label'      => 'Side Padding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $input => 'padding: 0 {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** Category Picker: the label over the native select. */
	private function register_cat_style_controls() {
		$cat = '{{WRAPPER}} .shelfgrid-ps__cat';

		$this->start_controls_section( 'section_cat_style', [ 'label' => 'Category Picker', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_categories' => 'yes' ] ] );
		$this->add_part_typography( 'cat_typography', $cat, [
			'font_size'   => [ 'default' => self::px( 14 ) ],
			'font_weight' => [ 'default' => '500' ],
			'line_height' => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ],
		] );
		$this->add_responsive_control( 'cat_padding', [
			'label'          => 'Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px' ],
			'default'        => self::dims( 0, 14, 0, 18 ),
			'mobile_default' => self::dims( 0, 10, 0, 14 ),
			'selectors'      => [ $cat => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cat_max_width', [
			'label'          => 'Max Width',
			'type'           => Controls::SLIDER,
			'size_units'     => [ '%', 'px' ],
			'range'          => [ '%' => [ 'min' => 10, 'max' => 60 ], 'px' => [ 'min' => 60, 'max' => 400 ] ],
			'default'        => [ 'size' => 40, 'unit' => '%' ],
			'mobile_default' => [ 'size' => 34, 'unit' => '%' ],
			'description'    => 'Long category names are cut with "…".',
			'selectors'      => [ $cat => 'max-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cat_gap', [
			'label'      => 'Chevron Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $cat => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		// The open list. Chrome draws it as a styleable popover (appearance: base-select in
		// product-search.css); other browsers keep their native list and use the option padding.
		$this->add_control( 'cat_list_heading', [ 'label' => 'Open List', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'cat_list_padding', [
			'label'       => 'List Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'default'     => self::dims( 6, 6, 6, 6 ),
			'description' => 'Space inside the list box, round the options. Its background, border, radius and shadow follow Results Panel and General > Line Color.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-ps__select::picker(select)' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'cat_option_padding', [
			'label'      => 'Option Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 8, 14, 8, 14 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps__select option' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** Button: the search button (its background is General > Accent). */
	private function register_button_style_controls() {
		$submit = '{{WRAPPER}} .shelfgrid-ps__submit';

		$this->start_controls_section( 'section_button_style', [ 'label' => 'Button', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'button_typography', $submit, [
			'font_size'   => [ 'default' => self::px( 15 ) ],
			'font_weight' => [ 'default' => '600' ],
			'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
		] );
		$this->start_controls_tabs( 'button_tabs' );
		$this->start_controls_tab( 'button_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'button_color', [
			'label'     => 'Icon / Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $submit . ', ' . $submit . ':hover, ' . $submit . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'button_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'button_hover_color', [
			'label'     => 'Icon / Text',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps .shelfgrid-ps__submit:hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'button_hover_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps .shelfgrid-ps__submit:hover' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'button_hover_brightness', [
			'label'       => 'Brightness',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 0.5, 'max' => 1.5, 'step' => 0.01 ] ],
			'default'     => [ 'size' => 0.95, 'unit' => 'px' ],
			'description' => 'Below 1 darkens the button on hover.',
			'selectors'   => [ $submit . ':hover' => 'filter: brightness({{SIZE}});' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'button_padding', [
			'label'      => 'Side Padding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 15 ),
			'separator'  => 'before',
			'selectors'  => [ $submit => 'padding: 0 {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'button_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 40 ] ],
			'default'    => self::px( 22 ),
			'selectors'  => [ $submit . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'button_gap', [
			'label'      => 'Icon Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 8 ),
			'condition'  => [ 'button_text!' => '' ],
			'selectors'  => [ $submit => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** Results Panel: the drop-down box, its two columns. */
	private function register_panel_style_controls() {
		$panel = '{{WRAPPER}} .shelfgrid-ps__panel';
		$card  = '{{WRAPPER}} .shelfgrid-ps.has-overlay .shelfgrid-ps__form::before';
		// The open category list; always its own rule (browsers without ::picker() drop a selector list naming it).
		$picker = '{{WRAPPER}} .shelfgrid-ps__select::picker(select)';

		$this->start_controls_section( 'section_panel_style', [ 'label' => 'Results Panel', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'panel_bg', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'default'     => '#ffffff',
			'description' => 'The panel, the open category list, and the card round the bar while the page is dimmed.',
			'selectors'   => [
				$panel . ', ' . $card => 'background-color: {{VALUE}};',
				$picker                => 'background-color: {{VALUE}};',
			],
		] );
		$this->add_control( 'panel_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [
				$panel => 'border-radius: {{SIZE}}{{UNIT}};',
				$card  => 'border-radius: {{SIZE}}{{UNIT}};',
				$picker => 'border-radius: {{SIZE}}{{UNIT}};',
				// Dim mode: the panel continues the card under the bar.
				'{{WRAPPER}} .shelfgrid-ps.has-overlay .shelfgrid-ps__panel' => 'border-radius: 0 0 {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .shelfgrid-ps.has-overlay.is-open:has(.shelfgrid-ps__panel:not([hidden])) .shelfgrid-ps__form::before' => 'border-radius: {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}} 0 0;',
			],
		] );
		$this->add_control( 'panel_shadow', [
			'label'       => 'Shadow',
			'type'        => Controls::COLOR,
			'default'     => 'rgba(27, 31, 34, .12)',
			'description' => 'A soft drop shadow in this colour. Empty removes it.',
			'selectors'   => [
				$panel  => 'box-shadow: 0 16px 40px {{VALUE}};',
				$picker => 'box-shadow: 0 16px 40px {{VALUE}};',
			],
		] );
		$this->add_control( 'overlay_shadow', [
			'label'     => 'Shadow While Dimmed',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(27, 31, 34, .1)',
			'condition' => [ 'overlay' => 'yes' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps.has-overlay .shelfgrid-ps__panel' => 'box-shadow: 0 16px 40px {{VALUE}};' ],
		] );
		$this->add_control( 'main_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 12, 12, 14, 12 ),
			'separator'  => 'before',
			'condition'  => [ 'live' => 'yes' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps__main' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** Product Rows: the live result rows (image, price, title, SKU). */
	private function register_rows_style_controls() {
		$item  = '{{WRAPPER}} .shelfgrid-ps-item';
		$thumb = '{{WRAPPER}} .shelfgrid-ps-item__thumb';
		$title = '{{WRAPPER}} .shelfgrid-ps-item__title';
		$price = '{{WRAPPER}} .shelfgrid-ps-item__price';

		$this->start_controls_section( 'section_rows_style', [ 'label' => 'Product Rows', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'live' => 'yes' ] ] );
		$this->add_control( 'row_gap', [
			'label'      => 'Space Between Rows',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps__list' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'row_padding', [
			'label'      => 'Row Padding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-item__link' => 'padding: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'row_radius', [
			'label'      => 'Row Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $item => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'thumb_heading', [ 'label' => 'Image', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_image' => 'yes' ] ] );
		$this->add_responsive_control( 'thumb_size', [
			'label'          => 'Image Size',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 32, 'max' => 120 ] ],
			'default'        => self::px( 66 ),
			'mobile_default' => self::px( 52 ),
			'condition'      => [ 'show_image' => 'yes' ],
			'selectors'      => [ $thumb => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'thumb_radius', [
			'label'      => 'Image Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ], '%' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => self::px( 4 ),
			'condition'  => [ 'show_image' => 'yes' ],
			'selectors'  => [ $thumb => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'thumb_spacing', [
			'label'      => 'Space After Image',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 15 ),
			'condition'  => [ 'show_image' => 'yes' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ps-item__link' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'title_heading', [ 'label' => 'Product Title', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_part_typography( 'title_typography', $title, [
			'font_size'   => [ 'default' => self::px( 14 ) ],
			'font_weight' => [ 'default' => '500' ],
			'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'title_clamp', [
			'label'       => 'Line Clamp',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 4, 'step' => 1 ] ],
			'default'     => [ 'size' => 2, 'unit' => 'px' ],
			'description' => 'Longer titles are cut after this many lines with "…".',
			'selectors'   => [ $title => '-webkit-line-clamp: {{SIZE}}; line-clamp: {{SIZE}};' ],
		] );
		$this->add_control( 'title_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $title => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'mark_color', [
			'label'       => 'Match Highlight',
			'type'        => Controls::COLOR,
			'description' => 'Text colour of the matched letters (bold, no background). Empty keeps the title colour.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-ps mark' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'price_heading', [ 'label' => 'Price', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_price' => 'yes' ] ] );
		$this->add_part_typography( 'price_typography', $price, [
			'font_size'   => [ 'default' => self::px( 15 ) ],
			'font_weight' => [ 'default' => '500' ],
			'line_height' => [ 'default' => [ 'size' => 1.5, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'price_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'condition' => [ 'show_price' => 'yes' ],
			'selectors' => [ $price => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'sale_color', [
			'label'     => 'Sale Color',
			'type'      => Controls::COLOR,
			'default'   => '#e53e3e',
			'condition' => [ 'show_price' => 'yes' ],
			'selectors' => [ $price . ' ins' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_color', [
			'label'     => 'Old Price',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'condition' => [ 'show_price' => 'yes' ],
			'selectors' => [ $price . ' del' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_size', [
			'label'      => 'Old Price Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'em', 'px' ],
			'range'      => [ 'em' => [ 'min' => 0.5, 'max' => 1.5, 'step' => 0.01 ], 'px' => [ 'min' => 8, 'max' => 30 ] ],
			'default'    => [ 'size' => 0.89, 'unit' => 'em' ],
			'condition'  => [ 'show_price' => 'yes' ],
			'selectors'  => [ $price . ' del' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'sku_heading', [ 'label' => 'SKU Line', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_sku' => 'yes' ] ] );
		$this->add_part_typography( 'sku_typography', '{{WRAPPER}} .shelfgrid-ps-item__sku', [
			'font_size'   => [ 'default' => self::px( 12 ) ],
			'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'sku_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'condition' => [ 'show_sku' => 'yes' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ps-item__sku' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	/** Status & View All: "Searching…" / "No products found" and the "View all N results" link. */
	private function register_footer_style_controls() {
		$status = '{{WRAPPER}} .shelfgrid-ps__status';
		$all    = '{{WRAPPER}} .shelfgrid-ps__all';

		$this->start_controls_section( 'section_footer_style', [ 'label' => 'Status & View All', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'live' => 'yes' ] ] );
		$this->add_part_typography( 'status_typography', $status, [
			'font_size'   => [ 'default' => self::px( 14 ) ],
			'line_height' => [ 'default' => [ 'size' => 1.5, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'status_color', [
			'label'     => 'Status Color',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $status => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'all_heading', [ 'label' => 'View All', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'view_all_text!' => '' ] ] );
		$this->add_part_typography( 'all_typography', $all, [
			'font_size'   => [ 'default' => self::px( 14 ) ],
			'font_weight' => [ 'default' => '600' ],
			'line_height' => [ 'default' => [ 'size' => 1.5, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'all_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $all => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'all_padding', [
			'label'      => 'Padding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $all => 'padding: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Data (view.php).
	 * ------------------------------------------------------------------ */

	/** Shop search URL for a phrase, optionally inside a category (slug). */
	public static function search_url( $term, $cat = '' ) {
		$args = [ 's' => $term, 'post_type' => 'product' ];
		if ( '' !== $cat ) {
			$args['product_cat'] = $cat;
		}
		return add_query_arg( array_map( 'rawurlencode', $args ), home_url( '/' ) );
	}

	/** @return \WP_Term[] Categories for the picker, parents before their children. */
	public static function picker_terms( $top_only ) {
		$args = [
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'orderby'    => 'menu_order',
		];
		if ( $top_only ) {
			$args['parent'] = 0;
		}
		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) ) {
			return [];
		}
		$skip  = (int) get_option( 'default_product_cat' );
		$terms = array_values( array_filter( $terms, static fn( $t ) => (int) $t->term_id !== $skip ) );
		if ( $top_only ) {
			return $terms;
		}
		// Depth-first so children follow their parent; depth goes on the term for the "— " prefix.
		$by_parent = [];
		foreach ( $terms as $t ) {
			$by_parent[ $t->parent ][] = $t;
		}
		$out  = [];
		$walk = static function ( $parent, $depth ) use ( &$walk, &$out, $by_parent ) {
			foreach ( $by_parent[ $parent ] ?? [] as $t ) {
				$t->shelfgrid_depth = $depth;
				$out[]          = $t;
				$walk( $t->term_id, $depth + 1 );
			}
		};
		$walk( 0, 0 );
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * AJAX: GET ?wc-ajax=shelfgrid_product_search&s=…[&cat=slug&n=5&sku=1&img=1&price=1&skuline=0]
	 * Public and read-only (published, searchable products only), so no nonce: a nonce would
	 * break on cached pages.
	 * ------------------------------------------------------------------ */

	public static function ajax() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public read-only search.
		$term = trim( sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) ) );
		$cat  = sanitize_title( wp_unslash( $_GET['cat'] ?? '' ) );
		$n    = min( 20, max( 1, absint( wp_unslash( $_GET['n'] ?? 5 ) ) ) );
		$flag = static fn( $k, $d ) => isset( $_GET[ $k ] ) ? '1' === $_GET[ $k ] : $d;
		$opts = [
			'sku'     => $flag( 'sku', true ),
			'img'     => $flag( 'img', true ),
			'price'   => $flag( 'price', true ),
			'skuline' => $flag( 'skuline', false ),
		];
		// phpcs:enable

		if ( '' === $term || mb_strlen( $term ) > 100 ) {
			wp_send_json_success( [ 'term' => $term, 'total' => 0, 'products' => '', 'url' => '' ] );
		}

		[ $ids, $total ] = self::find_products( $term, $cat, $n, $opts['sku'] );

		$products = '';
		foreach ( $ids as $i => $id ) {
			$product = wc_get_product( $id );
			if ( $product ) {
				$products .= self::item_html( $product, $term, $opts, $i );
			}
		}

		wp_send_json_success(
			[
				'term'     => $term,
				'total'    => $total,
				'products' => $products,
				'url'      => self::search_url( $term, $cat ),
			]
		);
	}

	/** Tax query shared by both lookups: searchable visibility, stock setting, category. */
	private static function tax_query( $cat ) {
		$hidden = [ 'exclude-from-search' ];
		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$hidden[] = 'outofstock';
		}
		$q = [
			'relation' => 'AND',
			[ 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => $hidden, 'operator' => 'NOT IN' ],
		];
		if ( '' !== $cat ) {
			$q[] = [ 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $cat, 'include_children' => true ];
		}
		return $q;
	}

	/**
	 * Products matching the text (title / content / excerpt, WordPress relevance order),
	 * then products whose SKU (or a variation's SKU) contains it.
	 *
	 * @return array{0:int[],1:int} Ids (at most $n) and the total match count.
	 */
	private static function find_products( $term, $cat, $n, $with_sku ) {
		$base = [
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'fields'                 => 'ids',
			'update_post_term_cache' => false,
			'tax_query'              => self::tax_query( $cat ), // phpcs:ignore WordPress.DB.SlowDBQuery
		];
		$query = new \WP_Query( $base + [ 's' => $term, 'posts_per_page' => $n ] );
		$ids   = array_map( 'intval', $query->posts );
		$total = (int) $query->found_posts;

		if ( $with_sku ) {
			global $wpdb;
			$like    = '%' . $wpdb->esc_like( $term ) . '%';
			$sku_ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"SELECT DISTINCT IF( p.post_parent > 0, p.post_parent, p.ID ) FROM {$wpdb->wc_product_meta_lookup} l
					INNER JOIN {$wpdb->posts} p ON p.ID = l.product_id
					WHERE l.sku LIKE %s AND p.post_status = 'publish' LIMIT 50",
					$like
				)
			);
			$sku_ids = array_diff( array_map( 'intval', $sku_ids ), $ids );
			if ( $sku_ids ) {
				// Same visibility / category rules; keeps the ones that pass.
				$extra  = ( new \WP_Query( $base + [ 'post__in' => $sku_ids, 'posts_per_page' => 50, 'orderby' => 'post__in', 'no_found_rows' => true ] ) )->posts;
				$extra  = array_diff( array_map( 'intval', $extra ), $ids );
				$total += count( $extra );
				$ids    = array_slice( array_merge( $ids, $extra ), 0, $n );
			}
		}
		return [ $ids, $total ];
	}

	/** The search text wrapped in <mark> inside already-escaped text. */
	private static function highlight( $escaped, $term ) {
		$needle = esc_html( $term );
		return '' === $needle ? $escaped : preg_replace( '/' . preg_quote( $needle, '/' ) . '/iu', '<mark>$0</mark>', $escaped );
	}

	/** One result row (escaped). */
	public static function item_html( \WC_Product $product, $term, array $o, $index ) {
		$link  = esc_url( $product->get_permalink() );
		$title = self::highlight( esc_html( wp_strip_all_tags( $product->get_name() ) ), $term );
		$html  = '<li class="shelfgrid-ps-item" role="option" data-index="' . (int) $index . '" aria-selected="false">';
		$html .= '<a class="shelfgrid-ps-item__link shelfgrid-d-flex" href="' . $link . '" tabindex="-1">';
		if ( $o['img'] ) {
			$img   = $product->get_image( 'woocommerce_gallery_thumbnail', [ 'alt' => '', 'loading' => 'lazy' ] );
			$html .= '<span class="shelfgrid-ps-item__thumb">' . $img . '</span>';
		}
		$html .= '<span class="shelfgrid-ps-item__body shelfgrid-d-flex">';
		if ( $o['price'] && '' !== $product->get_price_html() ) {
			$html .= '<span class="shelfgrid-ps-item__price shelfgrid-d-flex">' . wp_kses_post( $product->get_price_html() ) . '</span>';
		}
		$html .= '<span class="shelfgrid-ps-item__title">' . $title . '</span>';
		if ( $o['skuline'] && $product->get_sku() ) {
			$html .= '<span class="shelfgrid-ps-item__sku">' . esc_html__( 'SKU:', 'shelfgrid' ) . ' ' . self::highlight( esc_html( $product->get_sku() ), $term ) . '</span>';
		}
		$html .= '</span></a></li>';
		return $html;
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Search_Block() );
	}
);

// wc-ajax endpoint (logged-in and guest visitors alike; lighter than admin-ajax).
add_action( 'wc_ajax_' . Product_Search_Block::ACTION, [ Product_Search_Block::class, 'ajax' ] );
