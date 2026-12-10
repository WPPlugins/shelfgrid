<?php
/**
 * Sort filter: "Sort by" with Best selling, Top rated, Newest, Price low → high / high → low
 * (and Best match while searching).
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\General_Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Filter_Sort_Block extends General_Block_Base {

	use \SHELFGRID\Filter_Block;

	/** Sort keys of the engine => default label. */
	const SORTS = [
		'popular'    => 'Best selling',
		'rating'     => 'Top rated',
		'newest'     => 'Newest',
		'price-asc'  => 'Price: low to high',
		'price-desc' => 'Price: high to low',
	];

	public function get_name() {
		return 'filter-sort';
	}

	public function get_title() {
		return 'Sort Filter (ShelfGrid)';
	}

	public function get_icon() {
		return 'sort';
	}

	public function get_keywords() {
		return [ 'filter', 'sort', 'order', 'orderby', 'product filter', 'shelfgrid' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_filter', [ 'label' => 'Sort' ] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => Controls::TEXT,
			'default' => 'Sort by',
		] );
		foreach ( self::SORTS as $key => $label ) {
			$this->add_control( 'sort_' . str_replace( '-', '_', $key ), [
				'label'   => $label,
				'type'    => Controls::TEXT,
				'default' => $label,
				'description' => 'popular' === $key ? 'Option texts. Empty hides an option.' : '',
			] );
		}
		$this->add_heading_controls( '' );
		$this->end_controls_section();
		$this->set_control_defaults( [ 'show_title' => [ 'default' => '' ] ] );

		$this->start_controls_section( 'section_filter_button', [ 'label' => 'Filters Button' ] );
		$this->add_control( 'filter_button', [
			'label'       => 'Show Filters Button',
			'type'        => Controls::SWITCHER,
			'default'     => '',
			'description' => 'A button beside the sort that opens a saved filter panel in an off-screen sidebar.',
		] );
		$this->add_control( 'filter_panel', [
			'label'      => 'Filter Panel',
			'type'       => Controls::REMOTE_SELECT,
			'endpoint'   => 'shelfgrid-filters',
			'searchable' => true,
			'default'    => '',
			'condition'  => [ 'filter_button' => 'yes' ],
		] );
		$this->add_control( 'filter_text', [
			'label'     => 'Button Text',
			'type'      => Controls::TEXT,
			'default'   => 'Filters',
			'condition' => [ 'filter_button' => 'yes' ],
		] );
		$this->add_control( 'filter_show', [
			'label'       => 'Show On',
			'type'        => Controls::SELECT,
			'default'     => 'all',
			'options'     => [ 'all' => 'All screen sizes', 'tablet' => 'Tablet and phone', 'mobile' => 'Phone only' ],
			'description' => 'Pick "Tablet and phone" when a sidebar filter panel already shows on desktop.',
			'condition'   => [ 'filter_button' => 'yes' ],
		] );
		$this->add_control( 'filter_side', [
			'label'     => 'Sidebar Side',
			'type'      => Controls::CHOOSE,
			'default'   => 'left',
			'toggle'    => false,
			'options'   => [
				'left'  => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'right' => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'condition' => [ 'filter_button' => 'yes' ],
		] );
		$this->add_control( 'filter_autoclose', [
			'label'       => 'Close After Filtering',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Close the sidebar once the products have updated.',
			'condition'   => [ 'filter_button' => 'yes' ],
		] );
		$this->add_control( 'filter_position', [
			'label'     => 'Button Position',
			'type'      => Controls::SELECT,
			'default'   => 'before',
			'options'   => [ 'before' => 'Before the sort', 'after' => 'After the sort' ],
			'condition' => [ 'filter_button' => 'yes' ],
		] );
		$this->end_controls_section();

		$this->add_box_style_section( [ 'space' => 16 ] );
		$this->add_title_style_section();
		$this->add_select_style_section();
		$this->set_control_defaults( [ 'select_width' => [ 'default' => [ 'size' => '', 'unit' => '%' ] ] ] );

		$label = '{{WRAPPER}} .shelfgrid-pf__sort-label';
		$this->start_controls_section( 'section_label_style', [ 'label' => 'Label', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'label_typo', $label, [ 'font_size' => [ 'default' => self::px( 14 ) ] ] );
		$this->add_control( 'label_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#6b7280', 'selectors' => [ $label => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'label_gap', [ 'label' => 'Gap', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 24 ] ], 'default' => self::px( 10 ), 'selectors' => [ '{{WRAPPER}} .shelfgrid-pf__sort' => 'gap: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'sort_align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'default'   => 'flex-start',
			'options'   => [
				'flex-start' => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center'     => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'flex-end'   => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-pf__sort' => 'justify-content: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		// Filters button + off-screen sidebar (same markup and classes as the Product Filter block's drawer).
		$bar = '{{WRAPPER}} .shelfgrid-pf__sort-bar';
		$this->start_controls_section( 'section_sort_bar_style', [ 'label' => 'Button Row', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'filter_button' => 'yes' ] ] );
		$this->add_responsive_control( 'bar_justify', [
			'label'     => 'Spread',
			'type'      => Controls::SELECT,
			'default'   => 'space-between',
			'options'   => [ 'space-between' => 'Button and sort at the two ends', 'flex-start' => 'Together, left', 'center' => 'Together, centred', 'flex-end' => 'Together, right' ],
			'selectors' => [ $bar => 'display: flex; flex-wrap: wrap; align-items: center; justify-content: {{VALUE}};' ],
		] );
		$this->add_control( 'bar_gap', [ 'label' => 'Gap', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 40 ] ], 'default' => self::px( 12 ), 'selectors' => [ $bar => 'gap: {{SIZE}}{{UNIT}};' ] ] );
		$this->end_controls_section();

		$btn = '{{WRAPPER}} .shelfgrid-pf-embed__open';
		$this->start_controls_section( 'section_filter_button_style', [ 'label' => 'Filters Button', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'filter_button' => 'yes' ] ] );
		$this->add_part_typography( 'fbtn_typo', $btn, [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '600' ] ] );
		$this->add_control( 'fbtn_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#111827', 'selectors' => [ $btn => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'fbtn_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $btn => 'background-color: {{VALUE}};' ] ] );
		$this->add_control( 'fbtn_hover_color', [ 'label' => 'Hover Color', 'type' => Controls::COLOR, 'default' => '', 'selectors' => [ $btn . ':hover' => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'fbtn_hover_bg', [ 'label' => 'Hover Background', 'type' => Controls::COLOR, 'default' => '#f3f4f6', 'selectors' => [ $btn . ':hover' => 'background-color: {{VALUE}};' ] ] );
		$this->add_line_border( 'fbtn_border', $btn, '#d1d5db' );
		$this->add_control( 'fbtn_radius', [ 'label' => 'Rounding', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 30 ] ], 'default' => self::px( 6 ), 'selectors' => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'fbtn_pad', [ 'label' => 'Padding', 'type' => Controls::DIMENSIONS, 'size_units' => [ 'px' ], 'default' => self::dims( 9, 16, 9, 16 ), 'selectors' => [ $btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ] ] );
		$this->end_controls_section();

		$panel = '{{WRAPPER}} .is-drawer .shelfgrid-pf-embed__panel';
		$this->start_controls_section( 'section_filter_drawer_style', [ 'label' => 'Sidebar', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'filter_button' => 'yes' ] ] );
		$this->add_control( 'fdrawer_width', [ 'label' => 'Width', 'type' => Controls::SLIDER, 'size_units' => [ 'px', 'vw' ], 'range' => [ 'px' => [ 'min' => 220, 'max' => 560 ], 'vw' => [ 'min' => 50, 'max' => 100 ] ], 'default' => self::px( 360 ), 'selectors' => [ $panel => 'width: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'fdrawer_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $panel => 'background-color: {{VALUE}};' ] ] );
		$this->add_responsive_control( 'fdrawer_pad', [ 'label' => 'Padding', 'type' => Controls::DIMENSIONS, 'size_units' => [ 'px' ], 'default' => self::dims( 20, 20, 20, 20 ), 'selectors' => [ $panel => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ] ] );
		$this->add_control( 'fdrawer_shadow', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'soft',
			'options'              => [ '' => 'None', 'soft' => 'Soft', 'strong' => 'Strong' ],
			'selectors_dictionary' => [ 'soft' => '0 0 24px rgba(17,24,39,.12)', 'strong' => '0 0 40px rgba(17,24,39,.28)' ],
			'selectors'            => [ $panel => 'box-shadow: {{VALUE}};' ],
		] );
		$this->add_control( 'fscrim', [ 'label' => 'Overlay', 'type' => Controls::COLOR, 'default' => 'rgba(17,24,39,.45)', 'selectors' => [ '{{WRAPPER}} .shelfgrid-pf-embed__scrim' => 'background-color: {{VALUE}};' ] ] );
		$this->add_part_typography( 'fbar_typo', '{{WRAPPER}} .shelfgrid-pf-embed__bar', [ 'font_size' => [ 'default' => self::px( 16 ) ], 'font_weight' => [ 'default' => '700' ] ] );
		$this->add_control( 'fbar_space', [ 'label' => 'Space Below Heading', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 40 ] ], 'default' => self::px( 18 ), 'selectors' => [ '{{WRAPPER}} .shelfgrid-pf-embed__bar' => 'margin-bottom: {{SIZE}}{{UNIT}};' ] ] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Filter_Sort_Block() );
	}
);
