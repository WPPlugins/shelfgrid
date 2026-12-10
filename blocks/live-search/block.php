<?php
/**
 * Live Search block: a search field that lists matching titles as you type (thumbnail, title with
 * the match highlighted, date) for any public post types (posts, portfolio projects, pages …).
 * Port of shelfgrid-addon's shelfgrid-us-search widget without its
 * SHORTINIT endpoint: results come from a normal WordPress REST route, shelfgrid/v1/live-search.
 *
 * Enter / "View all results" go to the WordPress search (?s=), to this page with the term in a URL
 * parameter (for a Post Grid with "Filter by Page URL" on the same page), or to a custom URL.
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

class Live_Search_Block extends General_Block_Base {
	use \SHELFGRID\Part_Style_Controls;

	/** Parts (the panel's are printed by live-search.js; keep its class names). */
	const BOX   = '{{WRAPPER}} .shelfgrid-live-search__box';
	const FIELD = '{{WRAPPER}} .shelfgrid-live-search__field';
	const INPUT = '{{WRAPPER}} .shelfgrid-live-search__input, {{WRAPPER}} .shelfgrid-live-search__input:focus';
	const PANEL = '{{WRAPPER}} .shelfgrid-live-search__panel';
	const ROW   = '{{WRAPPER}} .shelfgrid-live-search__row';
	const ALL   = '{{WRAPPER}} .shelfgrid-live-search__all';

	const STYLE     = 'shelfgrid-live-search';
	const SCRIPT    = 'shelfgrid-live-search';
	const NAMESPACE = 'shelfgrid/v1';
	const ROUTE     = '/live-search';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/live-search/live-search.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION );
		wp_register_script( self::SCRIPT, SHELFGRID_URL . 'blocks/live-search/live-search.js', [], SHELFGRID_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'live-search';
	}

	public function get_title() {
		return 'Live Search (ShelfGrid)';
	}

	public function get_icon() {
		return 'search';
	}

	public function get_description() {
		return 'Search field with instant results (posts, portfolio projects or any post type) as you type.';
	}

	public function get_keywords() {
		return [ 'search', 'live', 'ajax', 'instant', 'posts', 'portfolio', 'case studies', 'shelfgrid' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_search', [ 'label' => 'Search' ] );
		$this->add_control( 'post_types', [
			'label'       => 'Search In',
			'type'        => Controls::REMOTE_SELECT,
			'endpoint'    => 'post-types',
			'multiple'    => true,
			'default'     => [],
			'description' => 'Post types whose titles are searched (e.g. Post, Project). Empty = posts.',
		] );
		$this->add_control( 'placeholder', [
			'label'   => 'Placeholder',
			'type'    => Controls::TEXT,
			'default' => 'Search articles',
		] );
		$this->add_control( 'limit', [
			'label'   => 'Results Shown',
			'type'    => Controls::NUMBER,
			'default' => 6,
			'min'     => 1,
			'max'     => 20,
		] );
		$this->add_control( 'min_chars', [
			'label'   => 'Minimum Characters',
			'type'    => Controls::NUMBER,
			'default' => 2,
			'min'     => 1,
			'max'     => 5,
		] );
		$this->add_control( 'show_image', [
			'label'     => 'Thumbnails',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );
		$this->add_control( 'show_date', [
			'label'   => 'Dates',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'show_shortcut', [
			'label'       => '"/" Shortcut Hint',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Shows a "/" key in the field; pressing / anywhere on the page focuses it.',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_results', [ 'label' => 'All Results' ] );
		$this->add_control( 'show_view_all', [
			'label'   => '"View All" Row',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'view_all_text', [
			'label'       => '"View All" Text',
			'type'        => Controls::TEXT,
			'default'     => 'View all %d results for “%s” →',
			'description' => '%d = number of matches, %s = the search term.',
			'condition'   => [ 'show_view_all' => 'yes' ],
		] );
		$this->add_control( 'target', [
			'label'       => 'Enter / View All Opens',
			'type'        => Controls::SELECT,
			'default'     => 'search',
			'options'     => [
				'search' => 'WordPress search results (?s=)',
				'page'   => 'This page, filtered (Post Grid)',
				'custom' => 'Custom URL',
			],
			'description' => '"This page" adds the term to the URL; a Post Grid on the page with "Filter by Page URL" on lists the matches.',
		] );
		$this->add_control( 'param', [
			'label'       => 'URL Parameter',
			'type'        => Controls::TEXT,
			'default'     => 'q',
			'description' => 'Must match the Post Grid\'s search parameter.',
			'condition'   => [ 'target' => [ 'page', 'custom' ] ],
		] );
		$this->add_control( 'custom_url', [
			'label'     => 'Custom URL',
			'type'      => Controls::URL,
			'condition' => [ 'target' => 'custom' ],
		] );
		$this->add_control( 'empty_title', [
			'label'     => 'No Results Title',
			'type'      => Controls::TEXT,
			'default'   => 'Nothing on “%s” yet.',
			'separator' => 'before',
		] );
		$this->add_control( 'empty_text', [
			'label'   => 'No Results Text',
			'type'    => Controls::TEXT,
			'default' => 'Try a broader term.',
		] );
		$this->end_controls_section();

		$this->register_style_controls();
	}

	/**
	 * Style tab, one section per part. Every look is a control default written into the post CSS
	 * (live-search.css keeps behaviour and structure only). The Field colours field_bg, text_color,
	 * muted_color, accent_color, radius and hover_bg (saved by the imported headers) also colour the
	 * results the way the old --shelfgrid-ls-* variables did; each results part has its own empty
	 * colour control, registered later on the same selector, that overrides them.
	 */
	protected function register_style_controls() {
		$w           = '{{WRAPPER}}';
		$focus_field = $w . ' .shelfgrid-live-search__box.is-focused .shelfgrid-live-search__field';
		$placeholder = $w . ' .shelfgrid-live-search__input::placeholder';
		$glass       = $w . ' .shelfgrid-live-search__glass';
		$glass_bar   = $w . ' .shelfgrid-live-search__glass span';
		$clear       = $w . ' .shelfgrid-live-search__clear';
		$clear_hover = $w . ' .shelfgrid-live-search__clear:hover, ' . $w . ' .shelfgrid-live-search__clear:focus-visible';
		$key         = $w . ' .shelfgrid-live-search__key';
		$row_hover   = $w . ' .shelfgrid-live-search__row:hover, ' . $w . ' .shelfgrid-live-search__row.is-active';
		$row_line    = $w . ' .shelfgrid-live-search__row:not(:last-child)';
		$thumb       = $w . ' .shelfgrid-live-search__thumb';
		$text        = $w . ' .shelfgrid-live-search__text';
		$title       = $w . ' .shelfgrid-live-search__title';
		$mark        = $w . ' .shelfgrid-live-search__title mark';
		$date        = $w . ' .shelfgrid-live-search__date';
		$all_hover   = $w . ' .shelfgrid-live-search__all:hover, ' . $w . ' .shelfgrid-live-search__all.is-active';
		$note        = $w . ' .shelfgrid-live-search__note';
		$empty       = $w . ' .shelfgrid-live-search__empty';
		$empty_text  = $w . ' .shelfgrid-live-search__empty p';
		$empty_title = $w . ' .shelfgrid-live-search__empty .shelfgrid-live-search__empty-title';
		$line        = '#E3E6EC';
		$body        = '#3A4459';

		/* General ------------------------------------------------------------ */
		$this->start_controls_section( 'section_general_style', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'max_width', [
			'label'      => 'Max Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 200, 'max' => 1200 ], '%' => [ 'min' => 10, 'max' => 100 ] ],
			'default'    => self::px( 544 ),
			'selectors'  => [ self::BOX => 'max-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Field -------------------------------------------------------------- */
		$this->start_controls_section( 'section_field_style', [ 'label' => 'Search Field', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 36, 'max' => 90 ] ],
			'default'    => self::px( 60 ),
			'selectors'  => [ self::FIELD => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'height_shrink', [
			'label'          => 'Shorten By',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'mobile_default' => self::px( 8 ),
			'description'    => 'Taken off Height on this device (phones: 8px).',
			'selectors'      => [ self::FIELD => 'height: calc({{height.SIZE}}{{height.UNIT}} - {{SIZE}}{{UNIT}});' ],
		] );
		$this->add_responsive_control( 'field_padding', [
			'label'          => 'Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px' ],
			'default'        => self::dims( 0, 8, 0, 18 ),
			'mobile_default' => self::dims( 0, 8, 0, 14 ),
			'selectors'      => [ self::FIELD => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'field_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ self::FIELD => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'radius', [
			'label'       => 'Corner Radius',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'     => self::px( 12 ),
			'description' => 'Also the results panel, unless Results Panel sets its own.',
			'selectors'   => [
				self::FIELD => 'border-radius: {{SIZE}}{{UNIT}};',
				self::PANEL => 'border-radius: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_control( 'field_border_width', [
			'label'      => 'Border Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 6, 'step' => 0.5 ] ],
			'default'    => self::px( 1.5 ),
			'selectors'  => [ self::FIELD => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ],
		] );

		$this->start_controls_tabs( 'field_state_tabs' );
		$this->start_controls_tab( 'field_tab_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'field_bg', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'default'     => '#FFFFFF',
			'description' => 'Also the results panel, unless Results Panel sets its own.',
			'selectors'   => [
				self::FIELD => 'background-color: {{VALUE}};',
				self::PANEL => 'background-color: {{VALUE}};',
			],
		] );
		$this->add_control( 'field_border', [
			'label'     => 'Border',
			'type'      => Controls::COLOR,
			'default'   => '#C4C9D4',
			'selectors' => [ self::FIELD => 'border-color: {{VALUE}};' ],
		] );
		$this->add_control( 'field_shadow', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'soft',
			'options'              => [ 'soft' => 'Soft', 'lifted' => 'Lifted', 'none' => 'None' ],
			'selectors_dictionary' => [
				'soft'   => '0 8px 24px -16px rgba(15, 26, 46, .2)',
				'lifted' => '0 14px 32px -16px rgba(15, 26, 46, .3)',
				'none'   => 'none',
			],
			'selectors'            => [ self::FIELD => 'box-shadow: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'field_tab_focus', [ 'label' => 'Focus' ] );
		$this->add_control( 'accent_color', [
			'label'       => 'Focus & Highlight',
			'type'        => Controls::COLOR,
			'default'     => '#2457E6',
			'description' => 'Focused border; also the matched text and "View all" row unless those set their own.',
			'selectors'   => [
				$focus_field => 'border-color: {{VALUE}};',
				$mark        => 'color: {{VALUE}};',
				self::ALL    => 'color: {{VALUE}};',
				$all_hover   => 'color: {{VALUE}};',
			],
		] );
		$this->add_control( 'field_focus_shadow', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'ring',
			'options'              => [ 'ring' => 'Ring', 'soft' => 'Soft', 'none' => 'None' ],
			'selectors_dictionary' => [
				'ring' => '0 0 0 4px rgba(36, 87, 230, .15), 0 8px 24px -12px rgba(15, 26, 46, .25)',
				'soft' => '0 8px 24px -12px rgba(15, 26, 46, .25)',
				'none' => 'none',
			],
			'selectors'            => [ $focus_field => 'box-shadow: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_control( 'input_heading', [ 'label' => 'Text', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_part_typography( 'input_typography', self::INPUT, [
			'font_size'   => [ 'default' => self::px( 18 ) ],
			'font_weight' => [ 'default' => '500' ],
		] );
		$this->add_control( 'text_color', [
			'label'       => 'Text',
			'type'        => Controls::COLOR,
			'default'     => '#0F1A2E',
			'description' => 'Also the result rows, "Clear" on hover and the no-results title, unless those set their own.',
			'selectors'   => [
				$w            => 'color: {{VALUE}};',
				self::INPUT   => 'color: {{VALUE}};',
				self::ROW     => 'color: {{VALUE}};',
				$row_hover    => 'color: {{VALUE}};',
				$clear_hover  => 'color: {{VALUE}};',
				$empty_title  => 'color: {{VALUE}};',
			],
		] );
		$this->add_control( 'muted_color', [
			'label'       => 'Placeholder & Icon',
			'type'        => Controls::COLOR,
			'default'     => '#7A8497',
			'description' => 'Also the "/" key and dates, unless those set their own.',
			'selectors'   => [
				$placeholder => 'color: {{VALUE}}; opacity: 1;',
				$glass       => 'border-color: {{VALUE}};',
				$glass_bar   => 'background-color: {{VALUE}};',
				$key         => 'color: {{VALUE}};',
				$date        => 'color: {{VALUE}};',
			],
		] );
		$this->end_controls_section();

		/* Search icon (the magnifier drawn in CSS) --------------------------- */
		$this->start_controls_section( 'section_icon_style', [ 'label' => 'Search Icon', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'icon_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 40 ] ],
			'default'    => self::px( 20 ),
			'selectors'  => [ $glass => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_stroke', [
			'label'      => 'Ring Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 5 ] ],
			'default'    => self::px( 2 ),
			'selectors'  => [ $glass => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty = Search Field → Placeholder & Icon.',
			'selectors'   => [
				$glass     => 'border-color: {{VALUE}};',
				$glass_bar => 'background-color: {{VALUE}};',
			],
		] );
		$this->end_controls_section();

		/* Clear button --------------------------------------------------------- */
		$this->start_controls_section( 'section_clear_style', [ 'label' => 'Clear Button', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'clear_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 8, 12, 8, 12 ),
			'selectors'  => [ $clear => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'clear_radius', [
			'label'      => 'Corner Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $clear => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'clear_typography', $clear, [
			'font_size'      => [ 'default' => self::px( 13 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'line_height'    => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'none' ],
		] );
		$this->start_controls_tabs( 'clear_state_tabs' );
		$this->start_controls_tab( 'clear_tab_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'clear_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => $body,
			'selectors' => [ $clear => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'clear_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#EEF0F4',
			'selectors' => [ $clear => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'clear_tab_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'clear_color_hover', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty = Search Field → Text.',
			'selectors'   => [ $clear_hover => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'clear_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => $line,
			'selectors' => [ $clear_hover => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* "/" key ------------------------------------------------------------- */
		$this->start_controls_section( 'section_key_style', [ 'label' => 'Shortcut Key', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_shortcut' => 'yes' ] ] );
		$this->add_control( 'key_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 4, 8, 4, 8 ),
			'selectors'  => [ $key => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'key_spacing', [
			'label'      => 'Space After',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $key => 'margin-right: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_line_border( 'key_border', $key, $line );
		$this->add_control( 'key_radius', [
			'label'      => 'Corner Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $key => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'key_typography', $key, [
			'font_size'   => [ 'default' => self::px( 13 ) ],
			'font_weight' => [ 'default' => '700' ],
			'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'key_color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty = Search Field → Placeholder & Icon.',
			'selectors'   => [ $key => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Results panel -------------------------------------------------------- */
		$this->start_controls_section( 'section_panel_style', [ 'label' => 'Results Panel', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'panel_offset', [
			'label'      => 'Distance From Field',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ self::PANEL => 'top: calc(100% + {{SIZE}}{{UNIT}});' ],
		] );
		$this->add_control( 'panel_max_height', [
			'label'      => 'Max Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'vh', 'px' ],
			'range'      => [ 'vh' => [ 'min' => 20, 'max' => 100 ], 'px' => [ 'min' => 150, 'max' => 900 ] ],
			'default'    => [ 'size' => 60, 'unit' => 'vh' ],
			'selectors'  => [ self::PANEL => 'max-height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'panel_bg', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'description' => 'Empty = Search Field → Background.',
			'selectors'   => [ self::PANEL => 'background-color: {{VALUE}};' ],
		] );
		$this->add_line_border( 'panel_border', self::PANEL, $line );
		$this->add_responsive_control( 'panel_radius', [
			'label'       => 'Corner Radius',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'description' => 'Empty = Search Field → Corner Radius.',
			'selectors'   => [ self::PANEL => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'panel_shadow', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'drop',
			'options'              => [ 'drop' => 'Drop', 'soft' => 'Soft', 'none' => 'None' ],
			'selectors_dictionary' => [
				'drop' => '0 20px 40px -24px rgba(15, 26, 46, .35)',
				'soft' => '0 12px 24px -16px rgba(15, 26, 46, .25)',
				'none' => 'none',
			],
			'selectors'            => [ self::PANEL => 'box-shadow: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Result rows ---------------------------------------------------------- */
		$this->start_controls_section( 'section_rows_style', [ 'label' => 'Result Rows', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'row_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 12, 18, 12, 18 ),
			'selectors'  => [ self::ROW => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'row_padding_plain', [
			'label'       => 'Top & Bottom Padding Without Thumbnail',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'     => self::px( 14 ),
			'selectors'   => [ $w . ' .shelfgrid-live-search__row:not(.has-thumb)' => 'padding-top: {{SIZE}}{{UNIT}}; padding-bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'row_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 14 ),
			'selectors'  => [ self::ROW => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'row_divider_width', [
			'label'      => 'Divider Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 5 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [ $row_line => 'border-bottom-style: solid; border-bottom-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'row_divider_color', [
			'label'     => 'Divider Color',
			'type'      => Controls::COLOR,
			'default'   => $line,
			'selectors' => [ $row_line => 'border-bottom-color: {{VALUE}};' ],
		] );
		$this->start_controls_tabs( 'row_state_tabs' );
		$this->start_controls_tab( 'row_tab_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'row_color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty = Search Field → Text.',
			'selectors'   => [ self::ROW => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'row_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ self::ROW => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'row_tab_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'row_color_hover', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty = Search Field → Text.',
			'selectors'   => [ $row_hover => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'hover_bg', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'default'     => '#F6F7F9',
			'description' => 'Also the "View all" row, unless View All sets its own.',
			'selectors'   => [
				$row_hover => 'background-color: {{VALUE}};',
				self::ALL  => 'background-color: {{VALUE}};',
			],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Thumbnail ----------------------------------------------------------- */
		$this->start_controls_section( 'section_thumb_style', [ 'label' => 'Thumbnail', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_image' => 'yes' ] ] );
		$this->add_responsive_control( 'thumb_size', [
			'label'          => 'Size',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 24, 'max' => 120 ] ],
			'default'        => self::px( 56 ),
			'mobile_default' => self::px( 48 ),
			'selectors'      => [ $thumb => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'thumb_radius', [
			'label'      => 'Corner Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ], '%' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $thumb => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'thumb_fit', [
			'label'     => 'Object Fit',
			'type'      => Controls::SELECT,
			'default'   => 'cover',
			'options'   => [ 'cover' => 'Cover', 'contain' => 'Contain', 'fill' => 'Fill' ],
			'selectors' => [ $thumb . ' img' => 'object-fit: {{VALUE}};' ],
		] );
		$this->add_control( 'thumb_stripe', [
			'label'       => 'Placeholder Stripe 1',
			'type'        => Controls::COLOR,
			'default'     => '#E9EDF5',
			'description' => 'Shown while the image loads or when a result has none.',
			'selectors'   => [ $thumb => 'background: repeating-linear-gradient(135deg, {{VALUE}} 0 8px, {{thumb_stripe_alt.VALUE}} 8px 16px);' ],
		] );
		$this->add_control( 'thumb_stripe_alt', [
			'label'   => 'Placeholder Stripe 2',
			'type'    => Controls::COLOR,
			'default' => '#E1E6F0',
		] );
		$this->end_controls_section();

		/* Title ---------------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Result Title', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'result_typography', $title, [
			'font_size'   => [ 'default' => self::px( 16 ) ],
			'font_weight' => [ 'default' => '600' ],
			'line_height' => [ 'default' => [ 'size' => 1.35, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'mark_heading', [ 'label' => 'Matched Text', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'mark_color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty = Search Field → Focus & Highlight.',
			'selectors'   => [ $mark => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'mark_weight', [
			'label'     => 'Weight',
			'type'      => Controls::SELECT,
			'default'   => '700',
			'options'   => [ 'inherit' => 'Same as title', '500' => '500', '600' => '600', '700' => '700', '800' => '800' ],
			'selectors' => [ $mark => 'font-weight: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Date ----------------------------------------------------------------- */
		$this->start_controls_section( 'section_date_style', [ 'label' => 'Date', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_date' => 'yes' ] ] );
		$this->add_responsive_control( 'date_position', [
			'label'                => 'Position',
			'type'                 => Controls::SELECT,
			'default'              => 'beside',
			'mobile_default'       => 'below',
			'options'              => [ 'beside' => 'Beside the title', 'below' => 'Below the title' ],
			'selectors_dictionary' => [ 'beside' => 'row', 'below' => 'column' ],
			'selectors'            => [ $text => 'flex-direction: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'date_gap', [
			'label'          => 'Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'        => self::px( 16 ),
			'mobile_default' => self::px( 4 ),
			'selectors'      => [ $text => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'date_typography', $date, [
			'font_size'   => [ 'default' => self::px( 13 ) ],
			'font_weight' => [ 'default' => '600' ],
		] );
		$this->add_control( 'date_color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty = Search Field → Placeholder & Icon.',
			'selectors'   => [ $date => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* "View all" row ------------------------------------------------------- */
		$this->start_controls_section( 'section_all_style', [ 'label' => 'View All', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_view_all' => 'yes' ] ] );
		$this->add_control( 'all_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 14, 18, 14, 18 ),
			'selectors'  => [ self::ALL => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'all_divider_width', [
			'label'      => 'Divider Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 5 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [ self::ALL => 'border-top-style: solid; border-top-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'all_divider_color', [
			'label'     => 'Divider Color',
			'type'      => Controls::COLOR,
			'default'   => $line,
			'selectors' => [ self::ALL => 'border-top-color: {{VALUE}};' ],
		] );
		$this->add_part_typography( 'all_typography', self::ALL, [
			'font_size'   => [ 'default' => self::px( 14 ) ],
			'font_weight' => [ 'default' => '700' ],
		] );
		$this->start_controls_tabs( 'all_state_tabs' );
		$this->start_controls_tab( 'all_tab_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'all_color', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty = Search Field → Focus & Highlight.',
			'selectors'   => [ self::ALL => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'all_bg', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'description' => 'Empty = Result Rows → Hover Background.',
			'selectors'   => [ self::ALL => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'all_tab_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'all_color_hover', [
			'label'       => 'Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty = Search Field → Focus & Highlight.',
			'selectors'   => [ $all_hover => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'all_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => $line,
			'selectors' => [ $all_hover => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Messages: "Searching…" note and the no-results box ------------------- */
		$this->start_controls_section( 'section_messages_style', [ 'label' => 'Messages', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'note_heading', [ 'label' => 'Status ("Searching…")', 'type' => Controls::HEADING ] );
		$this->add_control( 'note_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 22, 18, 22, 18 ),
			'selectors'  => [ $note => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'note_typography', $note, [
			'font_size'   => [ 'default' => self::px( 15 ) ],
			'font_weight' => [ 'default' => '600' ],
		] );
		$this->add_control( 'note_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => $body,
			'selectors' => [ $note => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'empty_heading', [ 'label' => 'No Results', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'empty_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 28, 22, 28, 22 ),
			'selectors'  => [ $empty => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'empty_align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'default'   => 'center',
			'toggle'    => false,
			'options'   => [
				'left'   => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'  => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors' => [ $empty => 'text-align: {{VALUE}};' ],
		] );
		$this->add_part_typography( 'empty_title_typography', $empty_title, [
			'font_size'   => [ 'default' => self::px( 20 ) ],
			'font_weight' => [ 'default' => '600' ],
			'line_height' => [ 'default' => [ 'size' => 1.25, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'empty_title_color', [
			'label'       => 'Title Color',
			'type'        => Controls::COLOR,
			'description' => 'Empty = Search Field → Text.',
			'selectors'   => [ $empty_title => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'empty_title_spacing', [
			'label'      => 'Title Space After',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $empty_title => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'empty_text_typography', $empty_text, [
			'font_size' => [ 'default' => self::px( 15 ) ],
		] );
		$this->add_control( 'empty_text_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => $body,
			'selectors' => [ $empty_text => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	/* --- Data ----------------------------------------------------------- */

	/** @return string[] Public, searchable post types from a setting value (falls back to post). */
	public static function clean_types( $value ) {
		$types = array_filter( array_map( 'sanitize_key', is_array( $value ) ? $value : explode( ',', (string) $value ) ) );
		$types = array_values( array_filter( $types, function ( $type ) {
			$object = get_post_type_object( $type );
			return $object && $object->public && 'attachment' !== $type;
		} ) );
		return $types ?: [ 'post' ];
	}

	/** Search target URL for Enter / "View all" (the term is appended in the browser). */
	public function results_base( array $s, array $types ) {
		$param = sanitize_key( $s['param'] ?: 'q' );
		if ( 'page' === $s['target'] ) {
			return [ self::page_url( [ $param ] ), $param ];
		}
		if ( 'custom' === $s['target'] && ! empty( $s['custom_url']['url'] ) ) {
			return [ $s['custom_url']['url'], $param ];
		}
		$base = home_url( '/' );
		if ( 1 === count( $types ) && 'post' !== $types[0] ) {
			$base = add_query_arg( 'post_type', $types[0], $base );
		}
		return [ $base, 's' ];
	}


	/* --- REST ----------------------------------------------------------- */

	public static function register_routes() {
		register_rest_route( self::NAMESPACE, self::ROUTE, [
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => [ __CLASS__, 'rest_search' ],
			'args'                => [
				'q'     => [ 'type' => 'string', 'default' => '' ],
				'types' => [ 'type' => 'string', 'default' => 'post' ],
				'limit' => [ 'type' => 'integer', 'default' => 6 ],
				'img'   => [ 'type' => 'integer', 'default' => 1 ],
			],
		] );
	}

	/**
	 * Published entries whose title contains the term (title starts first, then newest).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function rest_search( \WP_REST_Request $request ) {
		$q     = trim( wp_strip_all_tags( str_replace( [ "\0", "\r", "\n", "\t" ], ' ', (string) $request['q'] ) ) );
		$q     = function_exists( 'mb_substr' ) ? mb_substr( $q, 0, 80 ) : substr( $q, 0, 80 );
		$limit = max( 1, min( 20, (int) $request['limit'] ) );
		$types = self::clean_types( $request['types'] );
		if ( '' === $q ) {
			return rest_ensure_response( [ 'q' => '', 'total' => 0, 'results' => [] ] );
		}

		global $wpdb;
		$like   = '%' . $wpdb->esc_like( $q ) . '%';
		$starts = $wpdb->esc_like( $q ) . '%';
		// phpcs:disable WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery
		$total = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_password = '' AND post_type IN (" . implode( ',', array_fill( 0, count( $types ), '%s' ) ) . ') AND post_title LIKE %s',
			array_merge( $types, [ $like ] )
		) );
		$rows  = $total ? $wpdb->get_results( $wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_password = '' AND post_type IN (" . implode( ',', array_fill( 0, count( $types ), '%s' ) ) . ') AND post_title LIKE %s
			ORDER BY ( post_title LIKE %s ) DESC, post_date DESC LIMIT %d',
			array_merge( $types, [ $like, $starts, $limit ] )
		) ) : [];
		// phpcs:enable

		$results = [];
		foreach ( $rows as $row ) {
			$id        = (int) $row->ID;
			$results[] = [
				'title' => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
				'url'   => get_permalink( $id ),
				'date'  => get_the_date( 'M j, Y', $id ),
				'image' => (int) $request['img'] ? (string) get_the_post_thumbnail_url( $id, 'thumbnail' ) : '',
			];
		}
		return rest_ensure_response( [ 'q' => $q, 'total' => $total, 'results' => $results ] );
	}
}

add_action( 'rest_api_init', [ Live_Search_Block::class, 'register_routes' ] );

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Live_Search_Block() );
	}
);
