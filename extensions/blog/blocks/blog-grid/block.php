<?php
/**
 * Grid block — ported from sgb-blog-magazine's blocks/grid widget onto
 * News Element Controls: two card styles (card / overlay), AJAX filter tabs (one per picked
 * term, plus "All") and six pagination modes. The item markup lives in
 * loop/grid/style_*.php, the query/pagination/AJAX engine in
 * includes/class-grid-loop.php, the frontend script in assets/js/grid.js.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID_BLOG\Blocks;

use SHELFGRID_BLOG\Blog_Block_Base as Block_Base;
use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID_BC\Repeater;
use SHELFGRID_BLOG\Khobish_Helper;
 
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Blog_Grid_Block extends Block_Base {

	public function get_name() {
		return 'blog-grid';
	}

	public function get_title() {
		return 'Blog Grid (ShelfGrid)';
	}

	public function get_icon() {
		return 'grid-view';
	}

	public function get_description() {
		return 'Post grid with AJAX filter tabs, two card styles and six pagination modes.';
	}

	public function get_keywords() {
		return array( 'grid', 'posts', 'filter', 'tabs', 'pagination', 'magazine', 'shelfgrid' );
	}

	protected function register_controls() {
		$this->content_controls();
		$this->style_controls();
	}

	/* ------------------------------------------------------------------ */
	/* Content                                                            */
	/* ------------------------------------------------------------------ */

	private function content_controls() {

		$this->start_controls_section(
			'section_query',
			array(
				'label' => 'Query',
				'tab'   => Controls::TAB_CONTENT,
			)
		);

		$this->add_control(
			'style',
			array(
				'label'   => 'Style',
				'type'    => Controls::SELECT,
				'default' => 'style_one',
				'options' => array(
					'style_one'   => 'Style 1 — Card',
					'style_two'   => 'Style 2 — Overlay',
				),
			)
		);

		$this->add_control(
			'hidecat_overlay',
			array(
				'label'     => 'Hide overlay category',
				'type'      => Controls::SWITCHER,
				'selectors' => array( '{{WRAPPER}} .khboverlaythumb' => 'display: none;' ),
			)
		);

		$this->add_group_control(
			Group_Controls::FILTER_QUERY,
			array(
				'name'  => 'query',
				'label' => 'Posts',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_tabs',
			array(
				'label' => 'Filter tabs',
				'tab'   => Controls::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_tabs',
			array(
				'label'       => 'Show filter tabs',
				'type'        => Controls::SWITCHER,
				'default'     => 'yes',
				'description' => 'One tab per term picked under Query → Posts, in that order.',
			)
		);

		$this->add_control(
			'include_all',
			array(
				'label'     => 'Include an "All" tab',
				'type'      => Controls::SWITCHER,
				'default'   => 'yes',
				'condition' => array( 'show_tabs' => 'yes' ),
			)
		);

		$this->add_control(
			'all_label',
			array(
				'label'     => '"All" tab label',
				'type'      => Controls::TEXT,
				'default'   => 'All',
				'condition' => array(
					'show_tabs'   => 'yes',
					'include_all' => 'yes',
				),
			)
		);

		$this->add_control(
			'more_label',
			array(
				'label'     => '"More" label',
				'type'      => Controls::TEXT,
				'default'   => 'More',
				'condition' => array( 'show_tabs' => 'yes' ),
			)
		);

		Khobish_Helper::filter_bar_controls( $this );

		$this->end_controls_section();

		$this->start_controls_section(
			'section_meta',
			array(
				'label' => 'Post meta',
				'tab'   => Controls::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'meta',
			array(
				'label'   => 'Post meta',
				'type'    => Controls::SELECT,
				'options' => Khobish_Helper::magnews_meta_fields(),
			)
		);

		$this->add_control(
			'metaf',
			array(
				'label'       => 'Post meta',
				'type'        => Controls::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{ meta }}',
				'default'     => array(
					array(
						'_id'  => 'meta1',
						'meta' => 'title',
					),
					array(
						'_id'  => 'meta2',
						'meta' => 'author',
					),
					array(
						'_id'  => 'meta3',
						'meta' => 'dot_separator',
					),
					array(
						'_id'  => 'meta4',
						'meta' => 'time',
					),
					array(
						'_id'  => 'meta5',
						'meta' => 'excerpt',
					),
				),
			)
		);

		$this->add_control(
			'excerptf',
			array(
				'label'   => 'Excerpt length',
				'type'    => Controls::SLIDER,
				'default' => array( 'size' => 18 ),
				'range'   => array(
					'px' => array(
						'min'  => 0,
						'max'  => 100,
						'step' => 1,
					),
				),
			)
		);

		$this->add_control(
			'imgf',
			array(
				'label'   => 'Image size',
				'type'    => Controls::SELECT,
				'default' => 'medium_large',
				'options' => Khobish_Helper::ae_image_size_choose(),
			)
		);

		$this->end_controls_section();
	}

	/* ------------------------------------------------------------------ */
	/* Style                                                              */
	/* ------------------------------------------------------------------ */

	private function style_controls() {

		/* General ---------------------------------------------------------- */

		$this->start_controls_section(
			'section_general',
			array(
				'label' => 'General',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'lwid',
			array(
				'label'          => 'Column width',
				'type'           => Controls::NUMBER,
				'inline'         => true,
				'default'        => '33.33',
				'tablet_default' => '50',
				'mobile_default' => '100',
				'description'    => 'Percent of the row: 33.33 = 3 columns, 50 = 2, 25 = 4.',
				'selectors'      => array( '{{WRAPPER}} .sgb-gutter > .sgb-df-20' => 'flex: 0 0 {{VALUE}}%; max-width: {{VALUE}}%;' ),
			)
		);

		// One gap for both directions, as gutters (padding offset by a negative
		// margin — same as Counter Post A's Grid spacing) so the percentage
		// widths above always add up to 100%.
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => 'Gap',
				'type'       => Controls::SLIDER,
				'default'    => array( 'size' => 24 ),
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 100,
					),
					'em' => array(
						'min' => 0,
						'max' => 10,
					),
				),
				// --sgb-gap lets the Column divider sit in the middle of the gap.
				'selectors'  => array(
					'{{WRAPPER}} .sgb-gutter'             => 'margin: 0 0 -{{SIZE}}{{UNIT}} -{{SIZE}}{{UNIT}}; --sgb-gap: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .sgb-gutter > .sgb-df-20' => 'padding: 0 0 {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}};',
				),
			)
		);

		// Row gap (2026-10-29, opt-in): space between rows only, when it differs from Gap. Comes after Gap
		// so its longhands win over the shorthands above; empty = Gap.
		$this->add_responsive_control(
			'row_gap',
			array(
				'label'       => 'Row gap',
				'type'        => Controls::SLIDER,
				'size_units'  => array( 'px', 'em' ),
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'description' => 'Space between rows. Empty = Gap.',
				'selectors'   => array(
					'{{WRAPPER}} .sgb-gutter'             => 'margin-bottom: -{{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .sgb-gutter > .sgb-df-20' => 'padding-bottom: {{SIZE}}{{UNIT}};',
				),
			)
		);

		// Column divider (2026-10-29, opt-in): a line down the middle of the gap between columns, as
		// tall as the cards (tagDiv Newspaper's centred card pairs). Rules in style.css.
		$this->add_control(
			'col_div',
			array(
				'label'        => 'Column divider',
				'type'         => Controls::SWITCHER,
				'prefix_class' => 'sgb-coldiv-',
				'description'  => 'A line in the middle of the gap between columns. Set Gap to space it from the cards.',
			)
		);

		$this->add_control(
			'col_div_clr',
			array(
				'label'     => 'Divider color',
				'type'      => Controls::COLOR,
				'condition' => array( 'col_div' => 'yes' ),
				'selectors' => array( '{{WRAPPER}} .sgb-grid-item::before' => 'border-left-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'col_div_w',
			array(
				'label'     => 'Divider width',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 10 ) ),
				'condition' => array( 'col_div' => 'yes' ),
				'selectors' => array( '{{WRAPPER}} .sgb-grid-item::before' => 'border-left-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		// Masonry (2026-10-30, opt-in): cards flow down CSS columns instead of rows, so cards of
		// different heights stack without gaps; two image heights stagger the columns. Rules in style.css.
		$this->add_control(
			'masonry',
			array(
				'label'        => 'Masonry',
				'type'         => Controls::SWITCHER,
				'prefix_class' => 'sgb-masonry-',
				'description'  => 'Cards flow down columns. Set the columns and two image heights below.',
				'condition'    => array( 'style!' => 'style_two' ),
			)
		);

		$this->add_responsive_control(
			'mas_cols',
			array(
				'label'          => 'Masonry columns',
				'type'           => Controls::NUMBER,
				'inline'         => true,
				'default'        => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'condition'      => array( 'masonry' => 'yes' ),
				'selectors'      => array( '{{WRAPPER}} .sgb-gutter' => 'column-count: {{VALUE}};' ),
			)
		);

		foreach ( array( 'mas_h2' => array( '2, 6, 10…', '4n+2' ), 'mas_h3' => array( '3, 7, 11…', '4n+3' ) ) as $mas_id => $mas ) {
			$this->add_responsive_control(
				$mas_id,
				array(
					'label'     => 'Image height, cards ' . $mas[0],
					'type'      => Controls::SLIDER,
					'range'     => array( 'px' => array( 'min' => 60, 'max' => 800 ) ),
					'condition' => array( 'masonry' => 'yes' ),
					'selectors' => array( '{{WRAPPER}} .sgb-gutter > .sgb-df-20:nth-child(' . $mas[1] . ') .ft-thumbwrap' => 'height: {{SIZE}}{{UNIT}};' ),
				)
			);
		}

		// Card layout (news-element flex list): wrapper background, border,
		// radius, padding, thumb gap, flex direction, text alignment and the
		// column-only content box. Not for the overlay style, which has no flex.
		Khobish_Helper::flex_thumb_list_style(
			$this,
			'item_',
			'.sgb-grid-item',
			array(
				'condition'      => array( 'style!' => 'style_two' ),
				// Content padding applies to the overlay style too.
				'skip_condition' => array( 'cntpd' ),
			)
		);

		$this->add_control(
			'card_shadow',
			array(
				'label'     => 'Box shadow',
				'type'      => Controls::BOX_SHADOW,
				'selectors' => array( '{{WRAPPER}} .sgb-grid-item' => 'box-shadow: {{HORIZONTAL}}px {{VERTICAL}}px {{BLUR}}px {{SPREAD}}px {{COLOR}} {{POSITION}};' ),
			)
		);

		$this->add_responsive_control(
			'content_align',
			array(
				'label'     => 'Text alignment',
				'type'      => Controls::CHOOSE,
				'inline'    => true,
				'options'   => array(
					'left'   => array(
						'title' => 'Left',
						'icon'  => 'align-left',
					),
					'center' => array(
						'title' => 'Center',
						'icon'  => 'align-center',
					),
					'right'  => array(
						'title' => 'Right',
						'icon'  => 'align-right',
					),
				),
				'condition' => array( 'style' => 'style_two' ),
				'selectors' => array( '{{WRAPPER}} .excerpt-wrap' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* Thumbnail -------------------------------------------------------- */

		$this->start_controls_section(
			'section_thumbnail',
			array(
				'label' => 'Thumbnail',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		Khobish_Helper::thumb_style( $this, '.ft-thumbwrap' );

		// Shadow around the image (2026-10-29, opt-in), e.g. a soft light glow on a dark band.
		$this->add_control(
			'thumb_shadow',
			array(
				'label'     => 'Box shadow',
				'type'      => Controls::BOX_SHADOW,
				'selectors' => array( '{{WRAPPER}} .ft-thumbwrap' => 'box-shadow: {{HORIZONTAL}}px {{VERTICAL}}px {{BLUR}}px {{SPREAD}}px {{COLOR}} {{POSITION}};' ),
			)
		);

		// Shade over the image (.ft-thumbwrap.has-overlay::after, common.css);
		// only Style 2's template prints .has-overlay.
		$this->add_control(
			'ovlhd',
			array(
				'label'     => 'Overlay',
				'type'      => Controls::HEADING,
				'separator' => 'before',
				'condition' => array( 'style' => 'style_two' ),
			)
		);

		$this->add_group_control(
			Group_Controls::BACKGROUND,
			array(
				'name'      => 'ovlbg',
				'label'     => 'Background',
				'types'     => array( 'classic', 'gradient' ),
				'selector'  => '{{WRAPPER}} .ft-thumbwrap.has-overlay::after',
				'condition' => array( 'style' => 'style_two' ),
			)
		);

		$this->end_controls_section();

		/* Category overlay ------------------------------------------------- */

		$this->start_controls_section(
			'section_catbg',
			array(
				'label'     => 'Category overlay',
				'tab'       => Controls::TAB_STYLE,
				'condition' => array( 'hidecat_overlay!' => 'yes' ),
			)
		);

		Khobish_Helper::category_overlay_style( $this, '.khboverlaythumb .cat-bg' );

		$this->end_controls_section();

		/* Post title ------------------------------------------------------- */

		$this->start_controls_section(
			'section_title',
			array(
				'label' => 'Post title',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		Khobish_Helper::post_title_style( $this, 'st_', '.sgb-title' );

		$this->end_controls_section();

		/* Category badge (inline "cat_bg" post meta) ------------------------ */

		$this->start_controls_section(
			'section_cat_bg',
			array(
				'label' => 'Category badge',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		Khobish_Helper::category_style( $this, '.excerpt-wrap .cat-bg' );

		$this->end_controls_section();

		/* Meta ------------------------------------------------------------- */

		$this->start_controls_section(
			'section_meta_style',
			array(
				'label' => 'Meta',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		// .light-meta wraps the overlay style's content (loop/grid/style_two.php),
		// so "Light color" / "Light link color" style meta on the image.
		Khobish_Helper::post_meta_style( $this, '.light-meta' );

		$this->end_controls_section();

		$this->start_controls_section(
			'section_readmore',
			array(
				'label' => 'Read more',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		Khobish_Helper::read_more_style( $this );

		$this->end_controls_section();

		/* Excerpt ---------------------------------------------------------- */

		$this->start_controls_section(
			'section_excerpt_style',
			array(
				'label' => 'Excerpt',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		// Light color applies inside the overlay style's .light-meta content.
		Khobish_Helper::post_excerpt_style( $this, '.light-meta' );

		$this->end_controls_section();

		/* Filter tabs ------------------------------------------------------ */

		$this->start_controls_section(
			'section_tabs_style',
			array(
				'label'     => 'Filter tabs',
				'tab'       => Controls::TAB_STYLE,
				'condition' => array( 'show_tabs' => 'yes' ),
			)
		);

		Khobish_Helper::post_filter_style( $this, '.sgb-grid-filter' );

		$this->end_controls_section();

		/* Pagination ------------------------------------------------------- */

		$this->start_controls_section(
			'section_pagination_style',
			array(
				'label'     => 'Pagination',
				'tab'       => Controls::TAB_STYLE,
				'condition' => array( 'query_pagination!' => 'none' ),
			)
		);

		Khobish_Helper::post_pagination_style( $this, '.sgb-grid-pagination' );

		$this->end_controls_section();
	}
}
