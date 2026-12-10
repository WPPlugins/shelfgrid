<?php
/**
 * Shared parts of the Product Filters blocks: the taxonomy picker, the box with its title
 * (plain, or collapsible with <details>), and the Style sections every filter repeats
 * (Box, Title, Options, Counts). Looks are control defaults; product-filters.css holds structure.
 *
 * Markup of every filter block:
 *
 *   <div class="shelfgrid-pf" data-sgpf="{type}" data-param="color" …>
 *     <details class="shelfgrid-pf__box" open>                       (or <div> when not collapsible)
 *       <summary class="shelfgrid-pf__head shelfgrid-d-flex"><span class="shelfgrid-pf__title">Colour</span><svg class="shelfgrid-pf__caret"/></summary>
 *       <div class="shelfgrid-pf__body"> … </div>
 *     </details>
 *   </div>
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID_PF\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once SHELFGRID_PATH . 'includes/trait-part-style-controls.php';

trait Filter_Block {

	use Part_Style_Controls;

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ Frontend::STYLE ] );
	}

	/**
	 * Taxonomies a filter can use: categories, brands and global attributes.
	 *
	 * @param bool $with_cat Include product categories.
	 * @return array<string,string> taxonomy => label.
	 */
	protected static function taxonomy_options( $with_cat = true ) {
		$out = [];
		if ( $with_cat ) {
			$out['product_cat'] = 'Product categories';
		}
		$out['product_brand'] = 'Brands';
		if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
			foreach ( wc_get_attribute_taxonomies() as $a ) {
				$out[ 'pa_' . $a->attribute_name ] = $a->attribute_label . ' (attribute)';
			}
		}
		return $out;
	}

	/** @return array|null Facet of a taxonomy from the index meta. */
	protected static function facet( $tax ) {
		$facets = Frontend::facets();
		return $facets[ $tax ] ?? null;
	}

	/**
	 * Title controls in the block's first section.
	 *
	 * @param string $title Default title.
	 */
	protected function add_heading_controls( $title ) {
		$this->add_control( 'show_title', [
			'label'     => 'Title',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );
		$this->add_control( 'title', [
			'label'       => 'Title Text',
			'type'        => Controls::TEXT,
			'default'     => $title,
			'description' => 'Empty: the filter\'s own name.',
			'condition'   => [ 'show_title' => 'yes' ],
		] );
		$this->add_control( 'collapsible', [
			'label'     => 'Collapsible',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'show_title' => 'yes' ],
		] );
		$this->add_control( 'collapsed', [
			'label'     => 'Start Collapsed',
			'type'      => Controls::SWITCHER,
			'default'   => '',
			'condition' => [ 'show_title' => 'yes', 'collapsible' => 'yes' ],
		] );
	}

	/**
	 * Opens the filter root and its box.
	 *
	 * @param array  $settings Settings.
	 * @param string $type     data-sgpf value.
	 * @param array  $data     Extra data-* attributes (name => value).
	 * @param string $fallback Title when the Title Text is empty.
	 * @return string
	 */
	public function open_box( array $settings, $type, array $data = [], $fallback = '' ) {
		Frontend::enqueue();
		$attrs = ' data-sgpf="' . esc_attr( $type ) . '"';
		foreach ( $data as $k => $v ) {
			$attrs .= ' data-' . esc_attr( $k ) . '="' . esc_attr( (string) $v ) . '"';
		}
		$html  = '<div class="shelfgrid-pf shelfgrid-pf--' . esc_attr( $type ) . '"' . $attrs . '>';
		$title = 'yes' === ( $settings['show_title'] ?? '' ) ? trim( (string) ( $settings['title'] ?? '' ) ) : '';
		if ( 'yes' === ( $settings['show_title'] ?? '' ) && '' === $title ) {
			$title = $fallback;
		}
		$this->box_tag = 'div';
		if ( '' === $title ) {
			return $html . '<div class="shelfgrid-pf__box"><div class="shelfgrid-pf__body">';
		}
		if ( 'yes' === ( $settings['collapsible'] ?? '' ) ) {
			$this->box_tag = 'details';
			$caret         = '<svg class="shelfgrid-pf__caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>';
			return $html . '<details class="shelfgrid-pf__box"' . ( 'yes' === ( $settings['collapsed'] ?? '' ) ? '' : ' open' ) . '><summary class="shelfgrid-pf__head shelfgrid-d-flex"><span class="shelfgrid-pf__title">' . esc_html( $title ) . '</span>' . $caret . '</summary><div class="shelfgrid-pf__body">';
		}
		return $html . '<div class="shelfgrid-pf__box"><div class="shelfgrid-pf__head shelfgrid-d-flex"><span class="shelfgrid-pf__title">' . esc_html( $title ) . '</span></div><div class="shelfgrid-pf__body">';
	}

	/** @var string Tag of the open box. */
	private $box_tag = 'div';

	public function close_box() {
		return '</div></' . $this->box_tag . '></div>';
	}

	/** Count badge text. */
	public static function count_html( $n, $show ) {
		return $show ? '<span class="shelfgrid-pf__count">' . esc_html( number_format_i18n( (int) $n ) ) . '</span>' : '';
	}

	/* -------------------------------------------------------------------------------- styles */

	/** Box: background, border, rounding, padding and the space after the filter. */
	protected function add_box_style_section( array $defaults = [] ) {
		$box = '{{WRAPPER}} .shelfgrid-pf__box';
		$this->start_controls_section( 'section_box_style', [ 'label' => 'Box', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'box_space', [
			'label'      => 'Space After',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => self::px( $defaults['space'] ?? 24 ),
			'selectors'  => [ '{{WRAPPER}}' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'box_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => $defaults['bg'] ?? '',
			'selectors' => [ $box => 'background-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'box_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => $defaults['padding'] ?? self::dims( 0, 0, 0, 0 ),
			'selectors'  => [ $box => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BORDER, [
			'name'     => 'box_border',
			'label'    => 'Border',
			'selector' => $box,
		] );
		$this->add_control( 'box_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( $defaults['radius'] ?? 0 ),
			'selectors'  => [ $box => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** Title: typography, colour, caret and the space below it. */
	protected function add_title_style_section() {
		$head  = '{{WRAPPER}} .shelfgrid-pf__head';
		$title = '{{WRAPPER}} .shelfgrid-pf__title';
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_title' => 'yes' ] ] );
		$this->add_part_typography( 'title_typo', $title, [
			'font_size'      => [ 'default' => self::px( 15 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'line_height'    => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'title_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#111827',
			'selectors' => [ $title => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'title_space', [
			'label'      => 'Space Below',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ $head => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'caret_color', [
			'label'     => 'Arrow Color',
			'type'      => Controls::COLOR,
			'default'   => '#6b7280',
			'condition' => [ 'collapsible' => 'yes' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-pf__caret' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'caret_size', [
			'label'      => 'Arrow Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 32 ] ],
			'default'    => self::px( 16 ),
			'condition'  => [ 'collapsible' => 'yes' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-pf__caret' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_line_border( 'title_line', $head, '#e5e7eb', [
			'fields_options' => [
				'border' => [ 'default' => '' ],
				'width'  => [ 'default' => [ 'top' => '0', 'right' => '0', 'bottom' => '1', 'left' => '0', 'unit' => 'px', 'isLinked' => false ] ],
				'color'  => [ 'default' => '#e5e7eb' ],
			],
		] );
		$this->add_responsive_control( 'title_pad', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 0, 0, 0, 0 ),
			'selectors'  => [ $head => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/**
	 * Options of a list (checkbox / radio rows): text, gap, the box or circle, and counts.
	 *
	 * @param string $label Section label.
	 */
	protected function add_options_style_section( $label = 'Options' ) {
		$list   = '{{WRAPPER}} .shelfgrid-pf__list';
		$option = '{{WRAPPER}} .shelfgrid-pf__option';
		$mark   = '{{WRAPPER}} .shelfgrid-pf__mark';
		$on     = '{{WRAPPER}} .shelfgrid-pf__input:checked + .shelfgrid-pf__mark';
		$this->start_controls_section( 'section_options_style', [ 'label' => $label, 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'list_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $list => 'display: flex; flex-direction: column; gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'child_indent', [
			'label'      => 'Child Indent',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-pf__list .shelfgrid-pf__list' => 'padding-left: {{SIZE}}{{UNIT}}; margin-top: {{list_gap.SIZE}}{{list_gap.UNIT}};' ],
		] );
		$this->add_part_typography( 'option_typo', $option, [
			'font_size'   => [ 'default' => self::px( 14 ) ],
			'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
		] );
		$this->add_hover_colors( 'option', $option, $option . ':hover', '#374151', '#111827' );
		$this->add_control( 'option_active_color', [
			'label'     => 'Selected Color',
			'type'      => Controls::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-pf__input:checked ~ .shelfgrid-pf__name' => 'color: {{VALUE}}; font-weight: 600;' ],
		] );
		$this->add_control( 'mark_heading', [ 'label' => 'Check Box', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'mark_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 30 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $mark => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'mark_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 15 ], '%' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $mark => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'mark_border', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'default'   => '#d1d5db',
			'selectors' => [ $mark => 'border: 1px solid {{VALUE}};' ],
		] );
		$this->add_control( 'mark_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $mark => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'mark_on_bg', [
			'label'     => 'Checked Color',
			'type'      => Controls::COLOR,
			'default'   => '#111827',
			'selectors' => [ $on => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );
		$this->add_control( 'mark_tick', [
			'label'     => 'Tick Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $on => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'mark_space', [
			'label'      => 'Space After Box',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 24 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $option => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** Count badges. */
	protected function add_count_style_section() {
		$count = '{{WRAPPER}} .shelfgrid-pf__count';
		$this->start_controls_section( 'section_count_style', [ 'label' => 'Counts', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_count' => 'yes' ] ] );
		$this->add_part_typography( 'count_typo', $count, [ 'font_size' => [ 'default' => self::px( 12 ) ] ] );
		$this->add_control( 'count_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#9ca3af',
			'selectors' => [ $count => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'count_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $count => 'background-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'count_pad', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 0, 0, 0, 0 ),
			'selectors'  => [ $count => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'count_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 0 ),
			'selectors'  => [ $count => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** A <select>: text, background, border, rounding, padding and width. */
	protected function add_select_style_section( $label = 'Select' ) {
		$select = '{{WRAPPER}} .shelfgrid-pf__select';
		$this->start_controls_section( 'section_select_style', [ 'label' => $label, 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'select_typo', $select, [ 'font_size' => [ 'default' => self::px( 14 ) ] ] );
		$this->add_control( 'select_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#111827', 'selectors' => [ $select => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'select_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $select => 'background-color: {{VALUE}};' ] ] );
		$this->add_line_border( 'select_border', $select, '#d1d5db' );
		$this->add_control( 'select_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $select => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'select_pad', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 9, 36, 9, 12 ),
			'selectors'  => [ $select => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'select_width', [
			'label'      => 'Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 10, 'max' => 100 ], 'px' => [ 'min' => 80, 'max' => 600 ] ],
			'default'    => [ 'size' => 100, 'unit' => '%' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-pf__select-wrap' => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'select_arrow', [
			'label'     => 'Arrow Color',
			'type'      => Controls::COLOR,
			'default'   => '#6b7280',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-pf__select-arrow' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	/** A select with the arrow drawn after it (the native one is hidden by the CSS). */
	public static function select_html( $attrs, $options_html ) {
		return '<span class="shelfgrid-pf__select-wrap shelfgrid-d-inline-flex"><select class="shelfgrid-pf__select"' . $attrs . '>' . $options_html . '</select><svg class="shelfgrid-pf__select-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg></span>';
	}

	/** Controls shared by facet blocks: counts and hiding empty terms. */
	protected function add_count_controls() {
		$this->add_control( 'show_count', [
			'label'   => 'Show Counts',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'hide_empty', [
			'label'       => 'Hide Empty',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Hide terms with no matching products (selected ones stay).',
		] );
	}
}
