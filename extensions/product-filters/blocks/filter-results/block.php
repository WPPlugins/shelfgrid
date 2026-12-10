<?php
/**
 * Filtered Products: the product grid the filter blocks drive. Shows the matching products
 * with a result count and pagination (numbers or Load more); a filter click fetches the next
 * set from the index endpoint and redraws the grid without a page load. The first set is
 * rendered here in PHP; assets/js/product-filters.js draws the same card markup after that.
 *
 * With no Filtered Products block on the page the filters reload the page instead, and the
 * shop / product archive's own grid follows them (Frontend::main_query()).
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\General_Block_Base;
use SHELFGRID_PF\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Filter_Results_Block extends General_Block_Base {

	use \SHELFGRID\Filter_Block;

	const SORTS = [
		'popular'    => 'Best selling',
		'rating'     => 'Top rated',
		'newest'     => 'Newest',
		'price-asc'  => 'Price: low to high',
		'price-desc' => 'Price: high to low',
	];

	public function get_name() {
		return 'filter-results';
	}

	public function get_title() {
		return 'Filtered Products (ShelfGrid)';
	}

	public function get_icon() {
		return 'grid-view';
	}

	public function get_keywords() {
		return [ 'filter', 'results', 'products', 'grid', 'shop', 'pagination', 'product filter', 'shelfgrid' ];
	}

	protected function register_controls() {
		/* Content ------------------------------------------------------------ */
		$this->start_controls_section( 'section_products', [ 'label' => 'Products' ] );
		$this->add_control( 'per_page', [
			'label'   => 'Products Per Page',
			'type'    => Controls::NUMBER,
			'default' => 12,
			'min'     => 1,
			'max'     => 60,
		] );
		$this->add_control( 'sort', [
			'label'       => 'Default Order',
			'type'        => Controls::SELECT,
			'default'     => 'popular',
			'options'     => self::SORTS,
			'description' => 'A Sort filter on the page changes it.',
		] );
		$this->add_responsive_control( 'columns', [
			'label'          => 'Columns',
			'type'           => Controls::SELECT,
			'default'        => '4',
			'tablet_default' => '3',
			'mobile_default' => '2',
			'options'        => array_combine( range( 1, 6 ), range( 1, 6 ) ),
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-pf-results__grid' => 'display: grid; grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
		] );
		$this->add_control( 'pagination', [
			'label'     => 'Pagination',
			'type'      => Controls::SELECT,
			'default'   => 'numbers',
			'separator' => 'before',
			'options'   => [ 'numbers' => 'Page numbers', 'more' => 'Load more button', 'none' => 'None' ],
		] );
		$this->add_control( 'more_text', [
			'label'     => 'Button Text',
			'type'      => Controls::TEXT,
			'default'   => 'Load more',
			'condition' => [ 'pagination' => 'more' ],
		] );
		$this->add_control( 'show_count', [
			'label'     => 'Result Count',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );
		$this->add_control( 'count_text', [
			'label'       => 'Count Text',
			'type'        => Controls::TEXT,
			'default'     => 'Showing {from}–{to} of {total} products',
			'description' => '{from}, {to} and {total} are filled in.',
			'condition'   => [ 'show_count' => 'yes' ],
		] );
		$this->add_control( 'empty_text', [
			'label'   => 'No Results Text',
			'type'    => Controls::TEXT,
			'default' => 'No products match these filters.',
		] );
		$this->add_control( 'error_text', [
			'label'       => 'Filtering Failed Text',
			'type'        => Controls::TEXT,
			'default'     => 'Filtering is unavailable right now.',
			'description' => 'Shown when the results can\'t be loaded.',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_card', [ 'label' => 'Card' ] );
		$this->add_control( 'show_badge', [ 'label' => 'Sale Badge', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_meta', [ 'label' => 'Brand & Category', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_rating', [ 'label' => 'Rating', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'oos_text', [ 'label' => 'Out of Stock Badge', 'type' => Controls::TEXT, 'default' => 'Out of stock', 'description' => 'Empty: no badge.' ] );
		$this->add_control( 'show_button', [ 'label' => 'Button', 'type' => Controls::SWITCHER, 'default' => '' ] );
		$this->add_control( 'button_text', [
			'label'     => 'Button Text',
			'type'      => Controls::TEXT,
			'default'   => 'View product',
			'condition' => [ 'show_button' => 'yes' ],
		] );
		$this->end_controls_section();

		/* Style -------------------------------------------------------------- */
		$grid = '{{WRAPPER}} .shelfgrid-pf-results__grid';
		$this->start_controls_section( 'section_grid_style', [ 'label' => 'Grid', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'col_gap', [ 'label' => 'Column Gap', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 60 ] ], 'default' => self::px( 24 ), 'mobile_default' => self::px( 14 ), 'selectors' => [ $grid => 'column-gap: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'row_gap', [ 'label' => 'Row Gap', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 80 ] ], 'default' => self::px( 32 ), 'mobile_default' => self::px( 22 ), 'selectors' => [ $grid => 'row-gap: {{SIZE}}{{UNIT}};' ] ] );
		$count = '{{WRAPPER}} .shelfgrid-pf-results__count';
		$this->add_control( 'count_heading', [ 'label' => 'Result Count', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_count' => 'yes' ] ] );
		$this->add_part_typography( 'count_typo', $count, [ 'font_size' => [ 'default' => self::px( 14 ) ] ] );
		$this->add_control( 'count_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#6b7280', 'selectors' => [ $count => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'count_space', [ 'label' => 'Space Below', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 40 ] ], 'default' => self::px( 16 ), 'selectors' => [ $count => 'margin: 0 0 {{SIZE}}{{UNIT}};' ] ] );
		$empty = '{{WRAPPER}} .shelfgrid-pf-results__empty';
		$this->add_control( 'empty_heading', [ 'label' => 'No Results', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_part_typography( 'empty_typo', $empty, [ 'font_size' => [ 'default' => self::px( 15 ) ] ] );
		$this->add_control( 'empty_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#6b7280', 'selectors' => [ $empty => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'empty_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#f9fafb', 'selectors' => [ $empty => 'background-color: {{VALUE}};' ] ] );
		$this->add_responsive_control( 'empty_pad', [ 'label' => 'Padding', 'type' => Controls::DIMENSIONS, 'size_units' => [ 'px' ], 'default' => self::dims( 40, 20, 40, 20 ), 'selectors' => [ $empty => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ] ] );
		$this->add_control( 'empty_radius', [ 'label' => 'Rounding', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 30 ] ], 'default' => self::px( 8 ), 'selectors' => [ $empty => 'border-radius: {{SIZE}}{{UNIT}};' ] ] );
		$this->end_controls_section();

		$card = '{{WRAPPER}} .shelfgrid-pf-card';
		$this->start_controls_section( 'section_card_style', [ 'label' => 'Card', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'card_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '', 'selectors' => [ $card => 'background-color: {{VALUE}};' ] ] );
		$this->add_group_control( Group_Controls::BORDER, [ 'name' => 'card_border', 'label' => 'Border', 'selector' => $card ] );
		$this->add_control( 'card_radius', [ 'label' => 'Rounding', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 30 ] ], 'default' => self::px( 0 ), 'selectors' => [ $card => 'border-radius: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'card_pad', [ 'label' => 'Padding', 'type' => Controls::DIMENSIONS, 'size_units' => [ 'px' ], 'default' => self::dims( 0, 0, 0, 0 ), 'selectors' => [ $card => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ] ] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [ 'name' => 'card_shadow', 'label' => 'Shadow', 'selector' => $card ] );
		$this->add_responsive_control( 'body_gap', [ 'label' => 'Text Gap', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 24 ] ], 'default' => self::px( 6 ), 'selectors' => [ '{{WRAPPER}} .shelfgrid-pf-card__body' => 'gap: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'body_space', [ 'label' => 'Space Below Image', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 40 ] ], 'default' => self::px( 14 ), 'selectors' => [ '{{WRAPPER}} .shelfgrid-pf-card__body' => 'padding-top: {{SIZE}}{{UNIT}};' ] ] );
		$this->end_controls_section();

		$media = '{{WRAPPER}} .shelfgrid-pf-card__media';
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'img_ratio', [
			'label'     => 'Shape',
			'type'      => Controls::SELECT,
			'default'   => '1 / 1',
			'options'   => [ '1 / 1' => 'Square', '3 / 4' => 'Portrait 3:4', '4 / 5' => 'Portrait 4:5', '4 / 3' => 'Landscape 4:3' ],
			'selectors' => [ $media => 'aspect-ratio: {{VALUE}};' ],
		] );
		$this->add_control( 'img_fit', [
			'label'     => 'Fit',
			'type'      => Controls::SELECT,
			'default'   => 'cover',
			'options'   => [ 'cover' => 'Fill (crop)', 'contain' => 'Fit inside' ],
			'selectors' => [ $media . ' img' => 'object-fit: {{VALUE}};' ],
		] );
		$this->add_control( 'img_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#f3f4f6', 'selectors' => [ $media => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'img_radius', [ 'label' => 'Rounding', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 40 ] ], 'default' => self::px( 8 ), 'selectors' => [ $media => 'border-radius: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'img_zoom', [
			'label'                => 'Hover Zoom',
			'type'                 => Controls::SWITCHER,
			'default'              => 'yes',
			'selectors'            => [ '{{WRAPPER}} .shelfgrid-pf-card:hover .shelfgrid-pf-card__media img' => 'transform: scale(1.05);' ],
		] );
		$badge = '{{WRAPPER}} .shelfgrid-pf-card__badge';
		$this->add_control( 'badge_heading', [ 'label' => 'Sale Badge', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_badge' => 'yes' ] ] );
		$this->add_part_typography( 'badge_typo', $badge, [ 'font_size' => [ 'default' => self::px( 12 ) ], 'font_weight' => [ 'default' => '600' ] ] );
		$this->add_control( 'badge_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $badge => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'badge_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#dc2626', 'selectors' => [ $badge => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'badge_radius', [ 'label' => 'Rounding', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 20 ] ], 'default' => self::px( 4 ), 'selectors' => [ $badge => 'border-radius: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'badge_pad', [ 'label' => 'Padding', 'type' => Controls::DIMENSIONS, 'size_units' => [ 'px' ], 'default' => self::dims( 3, 8, 3, 8 ), 'selectors' => [ $badge => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ] ] );
		$this->add_control( 'badge_offset', [ 'label' => 'Offset', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 30 ] ], 'default' => self::px( 10 ), 'selectors' => [ $badge => 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'oos_color', [ 'label' => 'Out of Stock Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'separator' => 'before', 'selectors' => [ '{{WRAPPER}} .shelfgrid-pf-card__oos' => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'oos_bg', [ 'label' => 'Out of Stock Background', 'type' => Controls::COLOR, 'default' => 'rgba(17,24,39,.75)', 'selectors' => [ '{{WRAPPER}} .shelfgrid-pf-card__oos' => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_section();

		$meta  = '{{WRAPPER}} .shelfgrid-pf-card__meta';
		$title = '{{WRAPPER}} .shelfgrid-pf-card__title';
		$price = '{{WRAPPER}} .shelfgrid-pf-card__price';
		$this->start_controls_section( 'section_text_style', [ 'label' => 'Text', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'meta_heading', [ 'label' => 'Brand & Category', 'type' => Controls::HEADING, 'condition' => [ 'show_meta' => 'yes' ] ] );
		$this->add_part_typography( 'meta_typo', $meta, [ 'font_size' => [ 'default' => self::px( 12 ) ], 'text_transform' => [ 'default' => 'uppercase' ], 'letter_spacing' => [ 'default' => [ 'size' => 0.04, 'unit' => 'em' ] ] ] );
		$this->add_control( 'meta_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#6b7280', 'selectors' => [ $meta => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'title_heading', [ 'label' => 'Title', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_part_typography( 'title_typo', $title, [ 'font_size' => [ 'default' => self::px( 15 ) ], 'font_weight' => [ 'default' => '500' ], 'line_height' => [ 'default' => [ 'size' => 1.35, 'unit' => 'em' ] ] ] );
		$this->add_hover_colors( 'title', $title, $title . ':hover', '#111827', '#4b5563' );
		$this->add_control( 'title_lines', [
			'label'     => 'Max Lines',
			'type'      => Controls::NUMBER,
			'default'   => 2,
			'min'       => 1,
			'max'       => 5,
			'selectors' => [ $title => 'display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: {{VALUE}}; overflow: hidden;' ],
		] );
		$this->add_control( 'rating_heading', [ 'label' => 'Rating', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_rating' => 'yes' ] ] );
		$this->add_control( 'star_color', [ 'label' => 'Star Color', 'type' => Controls::COLOR, 'default' => '#f59e0b', 'selectors' => [ '{{WRAPPER}} .shelfgrid-pf-card__stars-fill' => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'star_empty', [ 'label' => 'Empty Star Color', 'type' => Controls::COLOR, 'default' => '#d1d5db', 'selectors' => [ '{{WRAPPER}} .shelfgrid-pf-card__stars' => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'star_size', [ 'label' => 'Star Size', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 8, 'max' => 24 ] ], 'default' => self::px( 13 ), 'selectors' => [ '{{WRAPPER}} .shelfgrid-pf-card__stars' => 'font-size: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'rc_color', [ 'label' => 'Review Count Color', 'type' => Controls::COLOR, 'default' => '#9ca3af', 'selectors' => [ '{{WRAPPER}} .shelfgrid-pf-card__rc' => 'color: {{VALUE}}; font-size: 12px;' ] ] );
		$this->add_control( 'price_heading', [ 'label' => 'Price', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_part_typography( 'price_typo', $price, [ 'font_size' => [ 'default' => self::px( 15 ) ], 'font_weight' => [ 'default' => '600' ] ] );
		$this->add_control( 'price_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#111827', 'selectors' => [ $price => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'sale_color', [ 'label' => 'Sale Price Color', 'type' => Controls::COLOR, 'default' => '#dc2626', 'selectors' => [ $price . ' .is-sale' => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'old_color', [ 'label' => 'Old Price Color', 'type' => Controls::COLOR, 'default' => '#9ca3af', 'selectors' => [ $price . ' del' => 'color: {{VALUE}}; font-weight: 400;' ] ] );
		$this->end_controls_section();

		$btn = '{{WRAPPER}} .shelfgrid-pf-card__btn';
		$this->start_controls_section( 'section_button_style', [ 'label' => 'Button', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_button' => 'yes' ] ] );
		$this->add_part_typography( 'btn_typo', $btn, [ 'font_size' => [ 'default' => self::px( 13 ) ], 'font_weight' => [ 'default' => '600' ] ] );
		$this->add_hover_colors( 'btn', $btn, $btn . ':hover', '#ffffff', '#ffffff' );
		$this->add_control( 'btn_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#111827', 'selectors' => [ $btn => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'btn_bg_hover', [ 'label' => 'Hover Background', 'type' => Controls::COLOR, 'default' => '#374151', 'selectors' => [ $btn . ':hover' => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'btn_radius', [ 'label' => 'Rounding', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 30 ] ], 'default' => self::px( 6 ), 'selectors' => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'btn_pad', [ 'label' => 'Padding', 'type' => Controls::DIMENSIONS, 'size_units' => [ 'px' ], 'default' => self::dims( 8, 14, 8, 14 ), 'selectors' => [ $btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ] ] );
		$this->add_control( 'btn_space', [ 'label' => 'Space Above', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 30 ] ], 'default' => self::px( 6 ), 'selectors' => [ $btn => 'margin-top: {{SIZE}}{{UNIT}};' ] ] );
		$this->end_controls_section();

		$pager = '{{WRAPPER}} .shelfgrid-pf-results__page';
		$more  = '{{WRAPPER}} .shelfgrid-pf-results__more';
		$this->start_controls_section( 'section_pager_style', [ 'label' => 'Pagination', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'pagination!' => 'none' ] ] );
		$this->add_responsive_control( 'pager_space', [ 'label' => 'Space Above', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 80 ] ], 'default' => self::px( 36 ), 'selectors' => [ '{{WRAPPER}} .shelfgrid-pf-results__pager' => 'margin-top: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'pager_align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'default'   => 'center',
			'options'   => [
				'flex-start' => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center'     => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'flex-end'   => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-pf-results__pager' => 'justify-content: {{VALUE}};' ],
		] );
		$this->add_part_typography( 'pager_typo', $pager . ', ' . $more, [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '500' ] ] );
		$this->add_control( 'pager_size', [ 'label' => 'Number Size', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 24, 'max' => 60 ] ], 'default' => self::px( 38 ), 'condition' => [ 'pagination' => 'numbers' ], 'selectors' => [ $pager => 'min-width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'pager_gap', [ 'label' => 'Gap', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 20 ] ], 'default' => self::px( 6 ), 'condition' => [ 'pagination' => 'numbers' ], 'selectors' => [ '{{WRAPPER}} .shelfgrid-pf-results__pager' => 'gap: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'pager_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#111827', 'selectors' => [ $pager . ', ' . $more => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'pager_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $pager . ', ' . $more => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'pager_border', [ 'label' => 'Border Color', 'type' => Controls::COLOR, 'default' => '#e5e7eb', 'selectors' => [ $pager . ', ' . $more => 'border: 1px solid {{VALUE}};' ] ] );
		$this->add_control( 'pager_radius', [ 'label' => 'Rounding', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 30 ] ], 'default' => self::px( 6 ), 'selectors' => [ $pager . ', ' . $more => 'border-radius: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'pager_on_bg', [ 'label' => 'Current / Hover Background', 'type' => Controls::COLOR, 'default' => '#111827', 'selectors' => [ $pager . '.is-current, ' . $pager . ':hover, ' . $more . ':hover' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ] ] );
		$this->add_control( 'pager_on_color', [ 'label' => 'Current / Hover Color', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $pager . '.is-current, ' . $pager . ':hover, ' . $more . ':hover' => 'color: {{VALUE}};' ] ] );
		$this->add_responsive_control( 'more_pad', [ 'label' => 'Button Padding', 'type' => Controls::DIMENSIONS, 'size_units' => [ 'px' ], 'default' => self::dims( 11, 28, 11, 28 ), 'condition' => [ 'pagination' => 'more' ], 'selectors' => [ $more => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ] ] );
		$this->end_controls_section();
	}

	/* ------------------------------------------------------------------------- markup */

	/** Card options, shared with product-filters.js through data-card. */
	public function card_options() {
		$s = $this->settings;
		return [
			'badge'  => 'yes' === $s['show_badge'],
			'meta'   => 'yes' === $s['show_meta'],
			'rating' => 'yes' === $s['show_rating'],
			'button' => 'yes' === $s['show_button'] ? (string) $s['button_text'] : '',
			'oos'    => trim( (string) ( $s['oos_text'] ?? '' ) ),
		];
	}

	/**
	 * One product card from an index row. product-filters.js card() prints the same markup.
	 *
	 * @param array $it   Row (id, t, s, th, c, b, p, rp, os, st, r, rc [, u]).
	 * @param array $opts card_options().
	 * @return string
	 */
	public static function card( array $it, array $opts ) {
		$facets = Frontend::facets();
		$url    = Frontend::product_url( $it );
		$sale   = ! empty( $it['os'] ) && (float) $it['rp'] > (float) $it['p'];
		$off    = $sale ? (int) round( ( 1 - (float) $it['p'] / (float) $it['rp'] ) * 100 ) : 0;
		$brand  = $facets['product_brand']['terms'][ (int) ( $it['b'] ?? 0 ) ]['n'] ?? '';
		$cat    = $facets['product_cat']['terms'][ (int) ( $it['c'] ?? 0 ) ]['n'] ?? '';
		$img    = (string) ( $it['th'] ?? '' );
		if ( '' !== $img && '/' === $img[0] && '/' !== ( $img[1] ?? '' ) ) {
			$img = home_url( $img );
		}

		$h  = '<article class="shelfgrid-pf-card shelfgrid-d-flex' . ( empty( $it['st'] ) ? ' is-oos' : '' ) . '">';
		$h .= '<a class="shelfgrid-pf-card__media" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">';
		$h .= '' !== $img ? '<img src="' . esc_url( $img ) . '" alt="" loading="lazy" decoding="async">' : '<span class="shelfgrid-pf-card__ph"></span>';
		if ( $opts['badge'] && $off ) {
			$h .= '<span class="shelfgrid-pf-card__badge">−' . (int) $off . '%</span>';
		}
		if ( empty( $it['st'] ) ) {
			$h .= '' !== ( $opts['oos'] ?? '' ) ? '<span class="shelfgrid-pf-card__oos">' . esc_html( $opts['oos'] ) . '</span>' : '';
		}
		$h .= '</a><div class="shelfgrid-pf-card__body shelfgrid-d-flex">';
		if ( $opts['meta'] && ( $brand || $cat ) ) {
			$h .= '<span class="shelfgrid-pf-card__meta">' . esc_html( implode( ' · ', array_filter( [ $brand, $cat ] ) ) ) . '</span>';
		}
		$h .= '<a class="shelfgrid-pf-card__title" href="' . esc_url( $url ) . '">' . esc_html( $it['t'] ) . '</a>';
		if ( $opts['rating'] && ! empty( $it['rc'] ) ) {
			$h .= '<span class="shelfgrid-pf-card__rating shelfgrid-d-inline-flex"><span class="shelfgrid-pf-card__stars shelfgrid-d-inline-block" role="img" aria-label="' . esc_attr( sprintf( /* translators: %s: rating */ __( 'Rated %s out of 5', 'shelfgrid' ), number_format_i18n( (float) $it['r'], 1 ) ) ) . '">★★★★★<span class="shelfgrid-pf-card__stars-fill" style="width:' . esc_attr( round( (float) $it['r'] / 5 * 100 ) ) . '%" aria-hidden="true">★★★★★</span></span><span class="shelfgrid-pf-card__rc">(' . esc_html( number_format_i18n( (int) $it['rc'] ) ) . ')</span></span>';
		}
		$h .= '<span class="shelfgrid-pf-card__price">' . ( $sale ? '<span class="is-sale">' . esc_html( Frontend::money( $it['p'] ) ) . '</span> <del>' . esc_html( Frontend::money( $it['rp'] ) ) . '</del>' : '<span>' . esc_html( Frontend::money( $it['p'] ) ) . '</span>' ) . '</span>';
		if ( '' !== $opts['button'] ) {
			$h .= '<a class="shelfgrid-pf-card__btn shelfgrid-d-inline-block" href="' . esc_url( $url ) . '">' . esc_html( $opts['button'] ) . '</a>';
		}
		return $h . '</div></article>';
	}

	/** Page links: 1 … 4 5 6 … 20, with prev / next. product-filters.js pager() matches it. */
	public static function pager( $page, $pages ) {
		if ( $pages <= 1 ) {
			return '';
		}
		$link = static function ( $n, $label, $cls = '' ) use ( $page ) {
			return '<a class="shelfgrid-pf-results__page shelfgrid-d-inline-flex' . ( $n === $page && ! $cls ? ' is-current' : '' ) . ( $cls ? ' ' . $cls : '' ) . '" href="' . esc_url( add_query_arg( 'pg', $n ) ) . '" data-page="' . (int) $n . '"' . ( $n === $page && ! $cls ? ' aria-current="page"' : '' ) . '>' . $label . '</a>';
		};
		$h = $page > 1 ? $link( $page - 1, '‹', 'is-nav' ) : '';
		$prev = 0;
		$list = array_unique( array_filter( [ 1, $pages, $page - 1, $page, $page + 1 ], static fn( $n ) => $n >= 1 && $n <= $pages ) );
		sort( $list );
		foreach ( $list as $n ) {
			if ( $n - $prev > 1 ) {
				$h .= '<span class="shelfgrid-pf-results__gap">…</span>';
			}
			$h   .= $link( $n, number_format_i18n( $n ) );
			$prev = $n;
		}
		return $h . ( $page < $pages ? $link( $page + 1, '›', 'is-nav' ) : '' );
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Filter_Results_Block() );
	}
);
