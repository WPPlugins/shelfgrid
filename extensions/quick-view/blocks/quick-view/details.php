<?php
/**
 * QV Product Details (shelfgrid/woo-qv-details): WooCommerce's product tabs (Description, Additional
 * information, Reviews and any a plugin adds through woocommerce_product_tabs) in a design of
 * your own: tabs, vertical tabs, accordion or all-open sections.
 *
 * Content comes from each tab's own WooCommerce callback, so other plugins' tabs keep working. The
 * markup avoids WooCommerce's tab classes (.wc-tabs, .woocommerce-tabs, .panel), so WooCommerce's
 * own tab script leaves it alone; qv-details.js drives it (ARIA tabs / disclosure, keyboard,
 * #reviews and review links open the Reviews tab). One set of items serves every layout: tabs show
 * a tab row and one open item, the accordion shows each item's header, and "Accordion on phones"
 * switches a tabs layout to the accordion below 768px with the same open item.
 *
 * Headings: the Description / Additional information <h2> are dropped through WooCommerce's
 * heading filters (not just hidden), the reviews title (no filter) is hidden by class.
 *
 * Reviews need a product page (comments_template() prints nothing elsewhere), so the editor shows
 * a note and the Quick View popup leaves the tab out.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QV_Details_Block extends QV_Block {

	const DETAILS_STYLE  = 'shelfgrid-qv-details';
	const DETAILS_SCRIPT = 'shelfgrid-qv-details';

	public function get_name() {
		return 'qv-details';
	}

	public function get_title() {
		return 'QV Product Details';
	}

	public function get_icon() {
		return 'index-card';
	}

	public function get_keywords() {
		return [ 'tabs', 'accordion', 'description', 'reviews', 'additional information', 'product details', 'woocommerce', 'shelfgrid' ];
	}

	public function register_assets() {
		parent::register_assets();
		if ( ! wp_style_is( self::DETAILS_STYLE, 'registered' ) ) {
			wp_register_style( self::DETAILS_STYLE, SHELFGRID_QV_URL . 'blocks/quick-view/qv-details.css', [ self::STYLE ], SHELFGRID_VERSION );
			wp_register_script( self::DETAILS_SCRIPT, SHELFGRID_QV_URL . 'assets/js/qv-details.js', [], SHELFGRID_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
		}
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::DETAILS_STYLE ] );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_layout', [ 'label' => 'Layout' ] );
		$this->add_control( 'layout', [
			'label'        => 'Layout',
			'type'         => Controls::SELECT,
			'default'      => 'tabs',
			'options'      => [ 'tabs' => 'Tabs', 'vertical' => 'Vertical tabs', 'accordion' => 'Accordion', 'sections' => 'Sections (all open)' ],
			'prefix_class' => 'shelfgrid-pd--',
		] );
		$this->add_control( 'tab_design', [
			'label'        => 'Tab Design',
			'type'         => Controls::SELECT,
			'default'      => 'underline',
			'options'      => [ 'underline' => 'Underline', 'overline' => 'Line above', 'pills' => 'Pills', 'boxed' => 'Boxed (classic)', 'segmented' => 'Segmented', 'minimal' => 'Minimal text' ],
			'prefix_class' => 'shelfgrid-pd-tab--',
			'condition'    => [ 'layout' => [ 'tabs', 'vertical' ] ],
		] );
		$this->add_control( 'acc_design', [
			'label'        => 'Accordion Design',
			'type'         => Controls::SELECT,
			'default'      => 'lines',
			'options'      => [ 'lines' => 'Divider lines', 'cards' => 'Separate cards', 'filled' => 'Filled headers', 'bordered' => 'One bordered box' ],
			'prefix_class' => 'shelfgrid-pd-acc--',
			'description'  => 'Also used by "Accordion on phones".',
		] );
		$this->add_control( 'sections_style', [
			'label'        => 'Section Headings',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'stacked',
			'options'      => [ 'stacked' => 'Above the content', 'side' => 'Beside the content' ],
			'prefix_class' => 'shelfgrid-pd-sec--',
			'condition'    => [ 'layout' => 'sections' ],
		] );
		$this->add_responsive_control( 'side_width', [
			'label'      => 'Heading Column Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 120, 'max' => 420 ], '%' => [ 'min' => 15, 'max' => 50 ] ],
			'default'    => self::px( 260 ),
			'selectors'  => [ '{{WRAPPER}}.shelfgrid-pd--sections.shelfgrid-pd-sec--side .shelfgrid-pd__item' => 'grid-template-columns: {{SIZE}}{{UNIT}} minmax(0, 1fr);' ],
			'condition'  => [ 'layout' => 'sections', 'sections_style' => 'side' ],
		] );
		$this->add_control( 'mobile_accordion', [
			'label'        => 'Accordion on Phones',
			'type'         => Controls::SWITCHER,
			'default'      => 'yes',
			'prefix_class' => 'shelfgrid-pd-mobile--',
			'condition'    => [ 'layout' => [ 'tabs', 'vertical' ] ],
		] );
		$this->add_control( 'first_open', [
			'label'     => 'First Item Open',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'layout' => 'accordion' ],
		] );
		$this->add_control( 'multiple', [
			'label'     => 'Several Open at Once',
			'type'      => Controls::SWITCHER,
			'default'   => '',
			'condition' => [ 'layout' => 'accordion' ],
		] );
		$this->add_control( 'icon', [
			'label'        => 'Accordion Icon',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'plus',
			'options'      => [ 'plus' => 'Plus / minus', 'chevron' => 'Chevron', 'none' => 'None' ],
			'prefix_class' => 'shelfgrid-pd-icon--',
		] );
		$this->add_control( 'icon_side', [
			'label'        => 'Icon Side',
			'type'         => Controls::CHOOSE,
			'default'      => 'right',
			'options'      => [ 'left' => [ 'title' => 'Left', 'icon' => 'h-align-left' ], 'right' => [ 'title' => 'Right', 'icon' => 'h-align-right' ] ],
			'prefix_class' => 'shelfgrid-pd-icon-',
			'condition'    => [ 'icon!' => 'none' ],
		] );
		$this->add_responsive_control( 'tabs_align', [
			'label'     => 'Tabs Alignment',
			'type'      => Controls::CHOOSE,
			'options'   => [
				'flex-start'    => [ 'title' => 'Left', 'icon' => 'text-align-left' ],
				'center'        => [ 'title' => 'Center', 'icon' => 'text-align-center' ],
				'flex-end'      => [ 'title' => 'Right', 'icon' => 'text-align-right' ],
			],
			'default'   => 'flex-start',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-pd__nav' => 'justify-content: {{VALUE}};', '{{WRAPPER}}.shelfgrid-pd--tabs.shelfgrid-pd-tab--segmented .shelfgrid-pd' => 'align-items: {{VALUE}};' ],
			'condition' => [ 'layout' => 'tabs', 'stretch!' => 'yes' ],
		] );
		$this->add_control( 'stretch', [
			'label'        => 'Stretch Tabs',
			'type'         => Controls::SWITCHER,
			'default'      => '',
			'description'  => 'Tabs share the full width.',
			'prefix_class' => 'shelfgrid-pd-stretch--',
			'condition'    => [ 'layout' => 'tabs' ],
		] );
		$this->add_responsive_control( 'nav_width', [
			'label'      => 'Tab Column Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 120, 'max' => 400 ], '%' => [ 'min' => 15, 'max' => 50 ] ],
			'default'    => self::px( 220 ),
			'selectors'  => [ '{{WRAPPER}}.shelfgrid-pd--vertical .shelfgrid-pd' => 'grid-template-columns: {{SIZE}}{{UNIT}} minmax(0, 1fr);' ],
			'condition'  => [ 'layout' => 'vertical' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_tabs', [ 'label' => 'Tabs' ] );
		foreach ( [ 'description' => 'Description', 'additional_information' => 'Additional information', 'reviews' => 'Reviews' ] as $key => $label ) {
			$this->add_control( 'show_' . $key, [ 'label' => $label, 'type' => Controls::SWITCHER, 'default' => 'yes', 'separator' => 'description' === $key ? '' : 'before' ] );
			$this->add_control( 'title_' . $key, [
				'label'       => 'Title',
				'type'        => Controls::TEXT,
				'default'     => '',
				'placeholder' => 'reviews' === $key ? 'Reviews ({count})' : $label,
				'description' => 'reviews' === $key ? '{count} = number of reviews.' : '',
				'condition'   => [ 'show_' . $key => 'yes' ],
			] );
		}
		$this->add_control( 'show_other', [
			'label'       => 'Tabs From Other Plugins',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'separator'   => 'before',
			'description' => 'Any tab added through woocommerce_product_tabs (size guide, FAQ …).',
		] );
		$this->add_control( 'hide_headings', [
			'label'        => 'Hide Panel Headings',
			'type'         => Controls::SWITCHER,
			'default'      => 'yes',
			'separator'    => 'before',
			'description'  => 'The "Description" / "Additional information" <h2> repeated inside the panels.',
		] );
		$this->add_control( 'hide_reviews_title', [
			'label'        => 'Hide Reviews Title',
			'type'         => Controls::SWITCHER,
			'default'      => 'yes',
			'description'  => 'The "2 reviews for Classic Hoodie" heading (.woocommerce-Reviews-title).',
			'prefix_class' => 'shelfgrid-pd-revtitle--hide-',
		] );
		$this->end_controls_section();

		$this->register_style_controls();
	}

	/**
	 * Style tab. The layout and design choices bring their own spacing and look as presets
	 * (add_preset(), written per block): spacing presets sit below the Padding / Gap controls, so
	 * a value set there wins; look rules (lines, pills, boxes) read the colour / radius controls
	 * through {{control.VALUE}}. Each preset keeps the specificity of the stylesheet rule it replaced
	 * plus the wrapper class, so the old cascade between designs, phones and controls still holds.
	 */
	protected function register_style_controls() {
		$w    = '{{WRAPPER}}';
		$tab  = ' .shelfgrid-pd .shelfgrid-pd__tab';
		$tog  = ' .shelfgrid-pd .shelfgrid-pd__toggle';
		$line = '{{line_color.VALUE}}';
		$rad  = '{{radius.SIZE}}{{radius.UNIT}}';
		$onbg = '{{tab_active_bg.VALUE}}';
		$page = '{{page_bg.VALUE}}';
		$acc  = '{{accent.VALUE}}';
		$m    = '@media (max-width: 767px) ';
		// Spacing defaults: zero-specificity wrapper (:where), under the controls' {{WRAPPER}} rules.
		$pad  = static fn( $cls, $v ) => [ ':where(' . $w . $cls . ')' . $tab . ', :where(' . $w . $cls . ')' . $tog => 'padding: ' . $v . ';' ];
		$ppad = static fn( $cls, $v ) => [ ':where(' . $w . $cls . ') .shelfgrid-pd__inner' => 'padding: ' . $v . ';' ];
		$gap  = static fn( $cls, $v ) => [
			':where(' . $w . $cls . ') .shelfgrid-pd__nav' => 'row-gap: 4px; column-gap: ' . $v . ';',
			':where(' . $w . $cls . '.shelfgrid-pd--accordion) .shelfgrid-pd__items, :where(' . $w . $cls . '.shelfgrid-pd--sections) .shelfgrid-pd__items' => 'gap: ' . $v . ';',
			':where(' . $w . $cls . '.shelfgrid-pd-sec--side) .shelfgrid-pd__item + .shelfgrid-pd__item' => 'padding-top: ' . $v . ';',
		];

		$this->add_general_section();

		// ---- Tabs & headers.
		$head = '{{WRAPPER}} .shelfgrid-pd__tab, {{WRAPPER}} .shelfgrid-pd__toggle';
		// Doubled wrapper: beats the button reset (font: inherit) in qv-details.css whatever order the two load in.
		$headT = '{{WRAPPER}}{{WRAPPER}} .shelfgrid-pd__tab, {{WRAPPER}}{{WRAPPER}} .shelfgrid-pd__toggle';
		$this->start_controls_section( 'section_tab_style', [ 'label' => 'Tabs & Headers', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'tab_typography', 'selector' => $headT, 'fields_options' => self::typo( null, 600, 1.3 ) ] );
		$this->start_controls_tabs( 'tab_states' );
		$this->start_controls_tab( 'tab_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'tab_color', 'Text', [ $w . $tab => 'color: {{VALUE}};' ], 'color-mix(in srgb, currentColor 60%, transparent)' );
		$this->add_color( 'tab_bg', 'Background', [ $w . $tab . ', ' . $w . $tog => 'background-color: {{VALUE}};' ], 'transparent' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_active', [ 'label' => 'Active' ] );
		$this->add_color( 'tab_active_color', 'Text', [ $w . $tog . ', ' . $w . $tab . ':hover, ' . $w . $tab . '.is-active' => 'color: {{VALUE}};' ], 'currentColor' );
		$this->add_color( 'tab_active_bg', 'Background', [], 'color-mix(in srgb, currentColor 7%, transparent)', [ 'description' => 'Boxed / segmented tabs, filled and bordered accordion headers.' ] );
		$this->add_color( 'accent', 'Accent (line / pill / icon)', [
			$w . $tab . ':focus-visible, ' . $w . $tog . ':focus-visible' => 'outline-color: {{VALUE}};',
			$w . ' .shelfgrid-pd__icon' => 'color: {{VALUE}};',
			$w . '.shelfgrid-pd-tab--underline' . $tab . '::after, ' . $w . '.shelfgrid-pd-tab--overline' . $tab . '::after' => 'background-color: {{VALUE}};',
		], '#111' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_color( 'page_bg', 'Active Tab Surface', [], '#fff', [ 'description' => 'Boxed / segmented active tab and pill text; match the section background.' ] );
		$this->add_color( 'line_color', 'Lines / Borders', [
			$w . ' .shelfgrid-pd .shelfgrid-pd__inner table.woocommerce-product-attributes tr > th, ' . $w . ' .shelfgrid-pd .shelfgrid-pd__inner table.woocommerce-product-attributes tr > td' => 'border-bottom: 1px solid {{VALUE}};',
		], 'color-mix(in srgb, currentColor 14%, transparent)', [ 'separator' => 'before' ] );
		$this->add_control( 'radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
		] );
		$this->add_px( 'toggle_gap', 'Header Text / Icon Gap', [ $w . $tog => 'gap: {{SIZE}}{{UNIT}};' ], 12, 40, [ 'description' => 'Accordion headers.' ] );

		// Design presets: spacing (in the stylesheet's old order, later wins) …
		$this->add_preset( 'preset_space_base', $pad( '', '12px 0' ) + $ppad( '', '24px 0 0' ) + $gap( '', '28px' ) );
		$this->add_preset( 'preset_space_accordion', $pad( '.shelfgrid-pd--accordion', '18px 0' ) + $ppad( '.shelfgrid-pd--accordion', '2px 0 20px' ), [ 'layout' => 'accordion' ] );
		$this->add_preset( 'preset_space_acc_box', $pad( '.shelfgrid-pd--accordion:is(.shelfgrid-pd-acc--cards, .shelfgrid-pd-acc--filled, .shelfgrid-pd-acc--bordered)', '16px 20px' ) + $ppad( '.shelfgrid-pd--accordion:is(.shelfgrid-pd-acc--cards, .shelfgrid-pd-acc--filled, .shelfgrid-pd-acc--bordered)', '2px 20px 20px' ), [ 'layout' => 'accordion', 'acc_design' => [ 'cards', 'filled', 'bordered' ] ] );
		$this->add_preset( 'preset_space_acc_filled', $ppad( '.shelfgrid-pd--accordion.shelfgrid-pd-acc--filled', '18px 20px' ) + $gap( '.shelfgrid-pd--accordion.shelfgrid-pd-acc--filled', '8px' ), [ 'layout' => 'accordion', 'acc_design' => 'filled' ] );
		$this->add_preset( 'preset_space_acc_cards', $gap( '.shelfgrid-pd--accordion.shelfgrid-pd-acc--cards', '10px' ), [ 'layout' => 'accordion', 'acc_design' => 'cards' ] );
		$this->add_preset( 'preset_space_sections', $pad( '.shelfgrid-pd--sections', '0 0 12px' ) + $ppad( '.shelfgrid-pd--sections', '16px 0 0' ) + $gap( '.shelfgrid-pd--sections', '36px' ), [ 'layout' => 'sections' ] );
		$this->add_preset( 'preset_space_pills', $pad( '.shelfgrid-pd-tab--pills', '9px 20px' ) + $gap( '.shelfgrid-pd-tab--pills', '8px' ), [ 'tab_design' => 'pills' ] );
		$this->add_preset( 'preset_space_boxed', $pad( '.shelfgrid-pd-tab--boxed', '11px 20px' ) + $ppad( '.shelfgrid-pd-tab--boxed', '24px' ) + $gap( '.shelfgrid-pd-tab--boxed', '4px' ), [ 'tab_design' => 'boxed' ] );
		$this->add_preset( 'preset_space_segmented', $pad( '.shelfgrid-pd-tab--segmented', '8px 18px' ) + $gap( '.shelfgrid-pd-tab--segmented', '2px' ), [ 'tab_design' => 'segmented' ] );
		$this->add_preset( 'preset_space_minimal', $pad( '.shelfgrid-pd-tab--minimal', '4px 0' ), [ 'tab_design' => 'minimal' ] );
		$this->add_preset( 'preset_space_vertical', $ppad( '.shelfgrid-pd--vertical', '0' ) + $gap( '.shelfgrid-pd--vertical', '2px' ), [ 'layout' => 'vertical' ] );
		$this->add_preset( 'preset_space_vertical_line', $pad( '.shelfgrid-pd--vertical:is(.shelfgrid-pd-tab--underline, .shelfgrid-pd-tab--overline)', '12px 18px' ), [ 'layout' => 'vertical', 'tab_design' => [ 'underline', 'overline' ] ] );
		$this->add_preset( 'preset_space_vertical_minimal', $pad( '.shelfgrid-pd--vertical.shelfgrid-pd-tab--minimal', '8px 0' ), [ 'layout' => 'vertical', 'tab_design' => 'minimal' ] );

		// … then the looks (these outrank the Padding / Gap controls where the old rules did).
		$this->add_preset( 'preset_look_accordion', [
			$w . '.shelfgrid-pd--accordion.shelfgrid-pd-acc--lines .shelfgrid-pd__items' => 'gap: 0;',
			$w . '.shelfgrid-pd--accordion.shelfgrid-pd-acc--lines .shelfgrid-pd__item' => 'border-bottom: 1px solid ' . $line . ';',
			$w . '.shelfgrid-pd--accordion.shelfgrid-pd-acc--lines .shelfgrid-pd__item:first-child' => 'border-top: 1px solid ' . $line . ';',
			$w . '.shelfgrid-pd--accordion.shelfgrid-pd-acc--cards .shelfgrid-pd__item' => 'border: 1px solid ' . $line . '; border-radius: ' . $rad . '; background-color: {{panel_bg.VALUE}};',
			$w . '.shelfgrid-pd--accordion.shelfgrid-pd-acc--cards .shelfgrid-pd__item.is-open' => 'box-shadow: 0 8px 24px rgba(0, 0, 0, .06);',
			$w . '.shelfgrid-pd--accordion.shelfgrid-pd-acc--filled' . $tog => 'border-radius: ' . $rad . '; background-color: ' . $onbg . ';',
			$w . '.shelfgrid-pd--accordion.shelfgrid-pd-acc--filled .shelfgrid-pd .is-open > .shelfgrid-pd__head .shelfgrid-pd__toggle' => 'border-radius: ' . $rad . ' ' . $rad . ' 0 0;',
			$w . '.shelfgrid-pd--accordion.shelfgrid-pd-acc--filled .shelfgrid-pd__inner' => 'border: 1px solid ' . $line . '; border-top: 0; border-radius: 0 0 ' . $rad . ' ' . $rad . ';',
			$w . '.shelfgrid-pd--accordion.shelfgrid-pd-acc--bordered .shelfgrid-pd__items' => 'gap: 0; border: 1px solid ' . $line . '; border-radius: ' . $rad . ';',
			$w . '.shelfgrid-pd--accordion.shelfgrid-pd-acc--bordered .shelfgrid-pd__item + .shelfgrid-pd__item' => 'border-top: 1px solid ' . $line . ';',
			$w . '.shelfgrid-pd--accordion.shelfgrid-pd-acc--bordered .shelfgrid-pd .is-open > .shelfgrid-pd__head .shelfgrid-pd__toggle' => 'background-color: ' . $onbg . ';',
		], [ 'layout' => 'accordion' ] );
		$this->add_preset( 'preset_look_sections', [
			$w . '.shelfgrid-pd--sections' . $tog => 'border-bottom: 1px solid ' . $line . '; font-size: 1.15em;',
			$w . '.shelfgrid-pd--sections.shelfgrid-pd-sec--side .shelfgrid-pd__item' => 'row-gap: 0; column-gap: 48px;',
			$w . '.shelfgrid-pd--sections.shelfgrid-pd-sec--side .shelfgrid-pd__item + .shelfgrid-pd__item' => 'border-top: 1px solid ' . $line . ';',
			$w . '.shelfgrid-pd--sections.shelfgrid-pd-sec--side' . $tog => 'padding: 0; border-bottom: 0; font-size: 1.35em; font-weight: 500;',
			$w . '.shelfgrid-pd--sections.shelfgrid-pd-sec--side :where(.shelfgrid-pd__inner)' => 'padding: 0;',
			$m . $w . '.shelfgrid-pd--sections.shelfgrid-pd-sec--side.shelfgrid-pd-sec--side .shelfgrid-pd__item' => 'grid-template-columns: 1fr; gap: 12px;',
		], [ 'layout' => 'sections' ] );
		$this->add_preset( 'preset_look_tabs', [
			$w . '.shelfgrid-pd-tab--underline .shelfgrid-pd__nav' => 'border-bottom: 1px solid ' . $line . ';',
			$w . '.shelfgrid-pd-tab--overline .shelfgrid-pd__nav' => 'border-top: 1px solid ' . $line . ';',
			$w . '.shelfgrid-pd-tab--pills' . $tab => 'border: 1px solid ' . $line . '; border-radius: 999px;',
			$w . '.shelfgrid-pd-tab--pills' . $tab . '.is-active' => 'border-color: ' . $acc . '; background-color: ' . $acc . '; color: ' . $page . ';',
			$w . '.shelfgrid-pd-tab--boxed .shelfgrid-pd__nav' => 'border-bottom: 1px solid ' . $line . ';',
			$w . '.shelfgrid-pd-tab--boxed' . $tab => 'border: 1px solid ' . $line . '; border-radius: ' . $rad . ' ' . $rad . ' 0 0; background-color: ' . $onbg . ';',
			$w . '.shelfgrid-pd-tab--boxed' . $tab . '.is-active' => 'border-bottom-color: ' . $page . '; background-color: ' . $page . ';',
			$w . '.shelfgrid-pd--tabs.shelfgrid-pd-tab--boxed .shelfgrid-pd__items' => 'border: 1px solid ' . $line . '; border-top: 0; border-radius: 0 0 ' . $rad . ' ' . $rad . '; background-color: ' . $page . ';',
			$w . '.shelfgrid-pd-tab--segmented .shelfgrid-pd__nav' => 'padding: 4px; border-radius: calc(' . $rad . ' + 4px); background-color: ' . $onbg . ';',
			$w . '.shelfgrid-pd-tab--segmented' . $tab => 'border-radius: ' . $rad . ';',
			$w . '.shelfgrid-pd-tab--segmented' . $tab . '.is-active' => 'background-color: ' . $page . '; box-shadow: 0 1px 4px rgba(0, 0, 0, .1);',
			$w . '.shelfgrid-pd-tab--minimal' . $tab => 'font-size: 1.15em;',
			$w . '.shelfgrid-pd--vertical .shelfgrid-pd' => 'row-gap: 0; column-gap: 40px;',
			$w . '.shelfgrid-pd--vertical:is(.shelfgrid-pd-tab--underline, .shelfgrid-pd-tab--overline) .shelfgrid-pd__nav' => 'border-top: 0; border-bottom: 0; border-left: 1px solid ' . $line . ';',
			$w . '.shelfgrid-pd--vertical.shelfgrid-pd-tab--boxed' . $tab => 'border-radius: ' . $rad . ';',
			$w . '.shelfgrid-pd--vertical.shelfgrid-pd-tab--boxed' . $tab . '.is-active' => 'border-color: ' . $acc . ';',
		], [ 'layout' => [ 'tabs', 'vertical' ] ] );
		// Phones: tabs become the chosen accordion design; these beat the Padding controls, as before.
		$mob = $w . '.shelfgrid-pd-mobile--yes';
		$box = [ 'cards', 'filled', 'bordered' ];
		$sel = static fn( array $designs, $inner ) => implode( ', ', array_map( static fn( $d ) => $w . '.shelfgrid-pd-mobile--yes.shelfgrid-pd-acc--' . $d . $inner, $designs ) );
		$this->add_preset( 'preset_look_mobile', [
			$m . $mob . $tog => 'padding: 16px 0;',
			$m . $mob . ' .shelfgrid-pd .shelfgrid-pd__inner' => 'padding: 2px 0 18px;',
			$m . $mob . '.shelfgrid-pd-tab--boxed .shelfgrid-pd__items' => 'border: 0; background: none;',
			$m . $mob . '.shelfgrid-pd-acc--lines .shelfgrid-pd .shelfgrid-pd__item' => 'border-bottom: 1px solid ' . $line . ';',
			$m . $mob . '.shelfgrid-pd-acc--lines .shelfgrid-pd .shelfgrid-pd__item:first-child' => 'border-top: 1px solid ' . $line . ';',
			$m . $sel( [ 'cards', 'filled' ], ' .shelfgrid-pd__items' ) => 'gap: 8px;',
			$m . $sel( $box, $tog ) => 'padding: 14px 16px;',
			$m . $sel( [ 'cards', 'bordered' ], ' .shelfgrid-pd .shelfgrid-pd__inner' ) => 'padding: 2px 16px 16px;',
			$m . $mob . '.shelfgrid-pd-acc--cards .shelfgrid-pd .shelfgrid-pd__item' => 'border: 1px solid ' . $line . '; border-radius: ' . $rad . ';',
			$m . $mob . '.shelfgrid-pd-acc--filled' . $tog . '.shelfgrid-pd__toggle' => 'border-radius: ' . $rad . '; background-color: ' . $onbg . ';',
			$m . $mob . '.shelfgrid-pd-acc--filled .shelfgrid-pd .shelfgrid-pd__inner.shelfgrid-pd__inner' => 'padding: 14px 16px;',
			$m . $mob . '.shelfgrid-pd-acc--bordered .shelfgrid-pd__items' => 'border: 1px solid ' . $line . '; border-radius: ' . $rad . ';',
			$m . $mob . '.shelfgrid-pd-acc--bordered .shelfgrid-pd .shelfgrid-pd__item + .shelfgrid-pd__item' => 'border-top: 1px solid ' . $line . ';',
			$m . $w . '.shelfgrid-pd--vertical.shelfgrid-pd--vertical .shelfgrid-pd' => 'grid-template-columns: 1fr;',
		], [ 'layout' => [ 'tabs', 'vertical' ] ] );

		// The controls (after the presets: a value set here wins over the design's spacing).
		$this->add_responsive_control( 'tab_padding', [
			'label'       => 'Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px', 'em' ],
			'separator'   => 'before',
			'description' => 'Empty = the design\'s spacing.',
			'selectors'   => [ $w . $tab . ', ' . $w . $tog => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'tab_gap', [
			'label'       => 'Gap',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'description' => 'Between tabs, accordion items or sections. Empty = the design\'s spacing.',
			'selectors'   => [
				$w . ' .shelfgrid-pd__nav' => 'row-gap: 4px; column-gap: {{SIZE}}{{UNIT}};',
				$w . '.shelfgrid-pd--accordion .shelfgrid-pd__items, ' . $w . '.shelfgrid-pd--sections .shelfgrid-pd__items' => 'gap: {{SIZE}}{{UNIT}};',
				$w . '.shelfgrid-pd-sec--side .shelfgrid-pd__item + .shelfgrid-pd__item' => 'padding-top: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->end_controls_section();

		// ---- Panel.
		$inner = $w . ' .shelfgrid-pd__inner';
		$this->start_controls_section( 'section_panel_style', [ 'label' => 'Content', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'panel_typography', 'selector' => $inner, 'fields_options' => self::typo( null, null, [ 'size' => 1.7, 'unit' => '' ] ) ] );
		$this->add_color( 'panel_color', 'Text', [ $w . ' .shelfgrid-pd' => 'color: {{VALUE}};' ] );
		$this->add_color( 'panel_bg', 'Background', [ $inner => 'background-color: {{VALUE}};' ], 'transparent' );
		$this->add_responsive_control( 'panel_padding', [
			'label'       => 'Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px', 'em' ],
			'description' => 'Empty = the design\'s spacing.',
			'selectors'   => [ $inner => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_px( 'comments_space', 'Space Below Reviews List', [ $w . ' .shelfgrid-pd #reviews .commentlist' => 'margin: 0 0 {{SIZE}}{{UNIT}};' ], 24, 60, [ 'condition' => [ 'show_reviews' => 'yes' ] ] );
		$this->end_controls_section();

		// Same weight as the stylesheet rules these replace (0,3,3): a container's custom CSS may size the table.
		$cell = $w . ' .shelfgrid-pd__inner table.woocommerce-product-attributes tr > th, ' . $w . ' .shelfgrid-pd__inner table.woocommerce-product-attributes tr > td';
		$th   = $w . ' .shelfgrid-pd__inner table.woocommerce-product-attributes tr > th';
		$this->start_controls_section( 'section_table_style', [ 'label' => 'Attributes Table', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_additional_information' => 'yes' ] ] );
		$this->add_control( 'table_heading', [ 'label' => 'Attributes Table', 'type' => Controls::HEADING ] );
		$this->add_control( 'table_stripe', [
			'label'        => 'Striped Rows',
			'type'         => Controls::SWITCHER,
			'default'      => '',
			'prefix_class' => 'shelfgrid-pd-stripe--',
		] );
		$this->add_color( 'table_stripe_bg', 'Stripe Colour', [ $w . '.shelfgrid-pd-stripe--yes .shelfgrid-pd .shelfgrid-pd__inner table.woocommerce-product-attributes tr:nth-child(odd) > *' => 'background-color: {{VALUE}};' ], 'color-mix(in srgb, currentColor 4%, transparent)', [ 'condition' => [ 'table_stripe' => 'yes' ] ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'table_typography', 'selector' => $cell, 'fields_options' => self::typo( null, null, [ 'size' => 1.5, 'unit' => '' ] ) ] );
		$this->add_responsive_control( 'table_padding', [
			'label'      => 'Cell Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 12, 14, 12, 14 ),
			'selectors'  => [ $cell => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'table_label_width', [
			'label'      => 'Label Column Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 10, 'max' => 70 ], 'px' => [ 'min' => 60, 'max' => 400 ] ],
			'default'    => [ 'size' => 34, 'unit' => '%' ],
			'selectors'  => [ $th => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'table_label_weight', [
			'label'     => 'Label Weight',
			'type'      => Controls::SELECT,
			'default'   => '600',
			'options'   => [ '400' => '400', '500' => '500', '600' => '600', '700' => '700' ],
			'selectors' => [ $th => 'font-weight: {{VALUE}};' ],
		] );
		$this->add_control( 'table_label', [ 'label' => 'Label Colour', 'type' => Controls::COLOR, 'selectors' => [ '{{WRAPPER}} .woocommerce-product-attributes th' => 'color: {{VALUE}};' ] ] );
		$this->end_controls_section();
	}

	/** @return array WooCommerce's tabs for the product, filtered by the settings, with display titles. */
	private function tabs( \WC_Product $product, array $s ) {
		$tabs = apply_filters( 'woocommerce_product_tabs', [] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
		$out  = [];
		foreach ( (array) $tabs as $key => $tab ) {
			if ( empty( $tab['callback'] ) ) {
				continue;
			}
			$known = in_array( $key, [ 'description', 'additional_information', 'reviews' ], true );
			if ( ( $known && 'yes' !== ( $s[ 'show_' . $key ] ?? 'yes' ) ) || ( ! $known && 'yes' !== $s['show_other'] ) ) {
				continue;
			}
			$title = $known ? trim( (string) ( $s[ 'title_' . $key ] ?? '' ) ) : '';
			if ( '' !== $title ) {
				$title = str_replace( '{count}', (string) $product->get_review_count(), $title );
			} else {
				$title = (string) apply_filters( 'woocommerce_product_' . $key . '_tab_title', $tab['title'] ?? $key, $key ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			}
			$out[ $key ] = [ 'title' => wp_strip_all_tags( $title ), 'callback' => $tab['callback'], 'raw' => $tab ];
		}
		return $out;
	}

	protected function render_qv( \WC_Product $product, array $s ) {
		$editor = \SHELFGRID_BC\Plugin::is_editor_preview();
		$page   = is_singular( 'product' ) && ! $editor;

		// WooCommerce's tab callbacks read the global post and product.
		$old_post    = $GLOBALS['post'] ?? null;
		$old_product = $GLOBALS['product'] ?? null;
		$swap        = ! $old_post || (int) $old_post->ID !== $product->get_id();
		if ( $swap ) {
			$GLOBALS['post'] = get_post( $product->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			setup_postdata( $GLOBALS['post'] );
		}
		$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

		$no_heading = static fn() => '';
		if ( 'yes' === $s['hide_headings'] ) {
			add_filter( 'woocommerce_product_description_heading', $no_heading, 99 );
			add_filter( 'woocommerce_product_additional_information_heading', $no_heading, 99 );
		}

		$items = [];
		foreach ( $this->tabs( $product, $s ) as $key => $tab ) {
			ob_start();
			if ( 'reviews' === $key && ! $page ) {
				// comments_template() needs the product page; the popup leaves Reviews out.
				if ( $editor ) {
					echo '<p class="shelfgrid-pd__note">' . esc_html__( 'Reviews and the review form show here on the product page.', 'shelfgrid' ) . '</p>';
				}
			} else {
				call_user_func( $tab['callback'], $key, $tab['raw'] );
			}
			$html = trim( ob_get_clean() );
			if ( '' !== $html ) {
				$items[ $key ] = [ 'title' => $tab['title'], 'html' => $html ];
			}
		}

		remove_filter( 'woocommerce_product_description_heading', $no_heading, 99 );
		remove_filter( 'woocommerce_product_additional_information_heading', $no_heading, 99 );
		if ( $swap ) {
			$GLOBALS['post'] = $old_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			if ( $old_post ) {
				setup_postdata( $old_post );
			}
		}
		$GLOBALS['product'] = $old_product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

		if ( ! $items ) {
			return $editor ? '<p class="shelfgrid-qv-empty">' . esc_html__( 'This product has no details to show.', 'shelfgrid' ) . '</p>' : '';
		}
		if ( ! $editor ) {
			wp_enqueue_script( self::DETAILS_SCRIPT );
		}

		$layout = in_array( $s['layout'], [ 'tabs', 'vertical', 'accordion', 'sections' ], true ) ? $s['layout'] : 'tabs';
		$uid    = 'shelfgrid-pd-' . $this->get_id() . '-' . $product->get_id();
		$open   = 'accordion' === $layout ? ( 'yes' === $s['first_open'] ? 0 : -1 ) : 0;
		$config = [ 'layout' => $layout, 'multiple' => 'accordion' === $layout && 'yes' === $s['multiple'] ];
		$icon   = '<span class="shelfgrid-pd__icon" aria-hidden="true"></span>';

		$nav  = '';
		$body = '';
		$i    = 0;
		foreach ( $items as $key => $item ) {
			$on    = 'sections' === $layout || $i === $open;
			$id    = $uid . '-' . sanitize_html_class( $key );
			$nav  .= '<button type="button" class="shelfgrid-pd__tab' . ( $on ? ' is-active' : '' ) . '" role="tab" id="' . esc_attr( $id ) . '-tab" aria-controls="' . esc_attr( $id ) . '" aria-selected="' . ( $on ? 'true' : 'false' ) . '" tabindex="' . ( $on ? '0' : '-1' ) . '" data-key="' . esc_attr( $key ) . '">' . esc_html( $item['title'] ) . '</button>';
			$body .= '<div class="shelfgrid-pd__item shelfgrid-pd__item--' . esc_attr( sanitize_html_class( $key ) ) . ( $on ? ' is-open' : '' ) . '" data-key="' . esc_attr( $key ) . '">'
				. '<h3 class="shelfgrid-pd__head"><button type="button" class="shelfgrid-pd__toggle shelfgrid-d-flex" id="' . esc_attr( $id ) . '-head" aria-controls="' . esc_attr( $id ) . '" aria-expanded="' . ( $on ? 'true' : 'false' ) . '"><span class="shelfgrid-pd__label">' . esc_html( $item['title'] ) . '</span>' . $icon . '</button></h3>'
				. '<div class="shelfgrid-pd__panel shelfgrid-d-grid" id="' . esc_attr( $id ) . '" role="region" aria-labelledby="' . esc_attr( $id ) . '-head"><div class="shelfgrid-pd__clip"><div class="shelfgrid-pd__inner">' . $item['html'] . '</div></div></div>'
				. '</div>';
			++$i;
		}
		return '<div class="shelfgrid-pd" data-shelfgrid-pd="' . esc_attr( wp_json_encode( $config ) ) . '">'
			. ( in_array( $layout, [ 'tabs', 'vertical' ], true ) ? '<div class="shelfgrid-pd__nav shelfgrid-d-flex" role="tablist" aria-orientation="' . ( 'vertical' === $layout ? 'vertical' : 'horizontal' ) . '">' . $nav . '</div>' : '' )
			. '<div class="shelfgrid-pd__items shelfgrid-d-flex">' . $body . '</div></div>';
	}
}
