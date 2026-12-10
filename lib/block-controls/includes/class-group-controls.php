<?php
/**
 * Group controls: one add_group_control() call expands into several controls
 * that share a selector, the way Elementor's Group_Control_* classes work.
 *
 *     $this->add_group_control( Group_Controls::TYPOGRAPHY, [
 *         'name'     => 'title_typography',
 *         'selector' => '{{WRAPPER}} .shelfgrid-title',
 *     ] );
 *
 * Every field's selectors use {{SELECTOR}}, replaced with the 'selector' arg.
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Group_Controls {

	const TYPOGRAPHY  = 'typography';
	const BORDER      = 'border';
	const BOX_SHADOW  = 'box_shadow';
	const TEXT_SHADOW = 'text_shadow';
	const BACKGROUND  = 'background';
	const QUERY       = 'query';

	// Ported from Elementor 4.1.4 (includes/controls/groups/*.php) with the CSS custom properties renamed.
	const FLEX_CONTAINER = 'flex_container';
	const FLEX_ITEM      = 'flex_item';
	const GRID_CONTAINER = 'grid_container';
	const CSS_FILTER     = 'css_filter';

	/**
	 * Query for filterable blocks: post type → taxonomy → terms (each list
	 * fetched over REST as its parent changes), plus per page, offset,
	 * order by, order and pagination type. The block does its own querying.
	 */
	const FILTER_QUERY = 'filter_query';

	/**
	 * Font catalogue (every Google web font + system stacks). See Fonts.
	 *
	 * @return array family => meta
	 */
	public static function get_fonts() {
		return Fonts::get_index();
	}

	/**
	 * Expand a group into its individual control definitions.
	 *
	 * @param string $type Group type constant.
	 * @param array  $args [ 'name' => prefix, 'selector' => css selector, 'label' => panel label, 'condition' => ... ].
	 * @return array[] [ control_id => control args ]
	 */
	public static function get_fields( $type, array $args ) {
		$name     = $args['name'];
		$selector = $args['selector'] ?? '{{WRAPPER}}';

		switch ( $type ) {
			case self::TYPOGRAPHY:
				$fields = self::typography_fields();
				break;
			case self::BORDER:
				$fields = self::border_fields();
				break;
			case self::BOX_SHADOW:
				$fields = self::box_shadow_fields();
				break;
			case self::TEXT_SHADOW:
				$fields = self::text_shadow_fields();
				break;
			case self::BACKGROUND:
				$fields = self::background_fields( $args['types'] ?? [ 'classic', 'gradient' ] );
				break;
			case self::QUERY:
				$fields = self::query_fields();
				break;
			case self::FILTER_QUERY:
				$fields = self::filter_query_fields();
				break;
			case self::FLEX_CONTAINER:
				$fields = self::flex_container_fields();
				$args  += [ 'display' => 'plain' ];
				break;
			case self::FLEX_ITEM:
				$fields = self::flex_item_fields();
				$args  += [ 'display' => 'plain' ];
				break;
			case self::GRID_CONTAINER:
				$fields = self::grid_container_fields();
				$args  += [ 'display' => 'plain' ];
				break;
			case self::CSS_FILTER:
				$fields = self::css_filter_fields();
				$args  += [ 'display' => 'toggle' ];
				break;
			default:
				$fields = apply_filters( "shelfgrid_bc/group_control/{$type}", [], $args );
		}

		if ( ! empty( $args['include'] ) ) {
			$fields = array_intersect_key( $fields, array_flip( (array) $args['include'] ) );
		}
		if ( ! empty( $args['exclude'] ) ) {
			$fields = array_diff_key( $fields, array_flip( (array) $args['exclude'] ) );
		}

		$label = $args['label'] ?? ucwords( str_replace( '_', ' ', $type ) );
		$out   = [];
		$first = true;

		foreach ( $fields as $field_id => $field ) {
			$id = "{$name}_{$field_id}";

			// Author overrides per field first, so their selectors get {{SELECTOR}} resolved too:
			// 'fields_options' => [ 'font_size' => [ 'default' => ..., 'selectors' => [ '{{SELECTOR}}' => ... ] ] ].
			if ( ! empty( $args['fields_options'][ $field_id ] ) ) {
				$field = array_merge( $field, $args['fields_options'][ $field_id ] );
			}
			if ( $first && ! empty( $args['separator'] ) ) {
				$field['separator'] = $args['separator'];
			}
			$first = false;

			// {{SELECTOR}} -> the group's selector.
			if ( ! empty( $field['selectors'] ) ) {
				$selectors = [];
				foreach ( $field['selectors'] as $sel => $css ) {
					$selectors[ str_replace( '{{SELECTOR}}', $selector, $sel ) ] = $css;
				}
				$field['selectors'] = $selectors;
			}

			// Conditions inside a group refer to sibling fields; prefix them.
			if ( ! empty( $field['condition'] ) ) {
				$cond = [];
				foreach ( $field['condition'] as $key => $value ) {
					$cond[ "{$name}_{$key}" ] = $value;
				}
				$field['condition'] = $cond;
			}
			if ( ! empty( $args['condition'] ) ) {
				$field['condition'] = array_merge( $args['condition'] ?? [], $field['condition'] ?? [] );
			}
			if ( ! empty( $args['conditions'] ) && empty( $field['conditions'] ) ) {
				$field['conditions'] = $args['conditions'];
			}

			// REMOTE_SELECT dependencies name sibling fields; prefix them too.
			if ( ! empty( $field['depends'] ) ) {
				$depends = [];
				foreach ( $field['depends'] as $param => $sibling ) {
					$depends[ $param ] = "{$name}_{$sibling}";
				}
				$field['depends'] = $depends;
			}

			// How the editor draws the group: 'popover' (pencil row, default),
			// 'inline' (fields directly in the panel), 'modal' (trigger card
			// that opens a dialog), 'plain' (fields only, no header) or
			// 'toggle' (first field is a POPOVER_TOGGLE revealing the rest).
			// 'popover' => false is kept as an alias of 'inline'.
			$display = $args['display'] ?? 'popover';
			if ( isset( $args['popover'] ) && false === $args['popover'] ) {
				$display = 'inline';
			}
			$field['group'] = [
				'name'    => $name,
				'type'    => $type,
				'label'   => $label,
				'display' => $display,
				'popover' => 'popover' === $display,
				'description' => $args['description'] ?? '',
			];

			$out[ $id ] = $field;
		}

		return $out;
	}

	private static function typography_fields() {
		$custom = [ 'global' => '' ]; // the manual fields only apply while no preset is chosen.
		// A preset is applied with the kit's `font` shorthand variable (style, weight,
		// size/line-height) plus the four properties the shorthand cannot carry:
		// 5 declarations instead of 8 per use (Kit::font_shorthand()). Family must
		// come after `font`, which sets a placeholder family.
		$vars = 'font: var(--shelfgrid-typo-{{VALUE}}-font);';
		foreach ( [ 'font-family', 'text-transform', 'text-decoration', 'letter-spacing' ] as $prop ) {
			$vars .= $prop . ': var(--shelfgrid-typo-{{VALUE}}-' . $prop . ');';
		}
		return [
			'global'          => [
				'label'     => 'Preset',
				'type'      => Controls::GLOBAL_TYPOGRAPHY,
				'default'   => '',
				'selectors' => [ '{{SELECTOR}}' => $vars ],
			],
			'font_family'     => [
				'label'     => 'Family',
				'type'      => Controls::FONT,
				'condition' => $custom,
				'selectors' => [ '{{SELECTOR}}' => 'font-family: {{VALUE}};' ],
			],
			'font_size'       => [
				'label'      => 'Size',
				'type'       => Controls::SLIDER,
				'responsive' => true,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range'      => [ 'px' => [ 'min' => 1, 'max' => 200 ] ],
				'condition'  => $custom,
				'selectors'  => [ '{{SELECTOR}}' => 'font-size: {{SIZE}}{{UNIT}};' ],
			],
			'font_weight'     => [
				'label'     => 'Weight',
				'type'      => Controls::SELECT,
				'condition' => $custom,
				'options'   => [
					''    => 'Default',
					'100' => '100 (Thin)',
					'200' => '200 (Extra Light)',
					'300' => '300 (Light)',
					'400' => '400 (Normal)',
					'500' => '500 (Medium)',
					'600' => '600 (Semi Bold)',
					'700' => '700 (Bold)',
					'800' => '800 (Extra Bold)',
					'900' => '900 (Black)',
				],
				'selectors' => [ '{{SELECTOR}}' => 'font-weight: {{VALUE}};' ],
			],
			'text_transform'  => [
				'label'     => 'Transform',
				'type'      => Controls::SELECT,
				'condition' => $custom,
				'options'   => [
					''           => 'Default',
					'uppercase'  => 'Uppercase',
					'lowercase'  => 'Lowercase',
					'capitalize' => 'Capitalize',
					'none'       => 'Normal',
				],
				'selectors' => [ '{{SELECTOR}}' => 'text-transform: {{VALUE}};' ],
			],
			'font_style'      => [
				'label'     => 'Style',
				'type'      => Controls::SELECT,
				'condition' => $custom,
				'options'   => [
					''        => 'Default',
					'normal'  => 'Normal',
					'italic'  => 'Italic',
					'oblique' => 'Oblique',
				],
				'selectors' => [ '{{SELECTOR}}' => 'font-style: {{VALUE}};' ],
			],
			'text_decoration' => [
				'label'     => 'Decoration',
				'type'      => Controls::SELECT,
				'condition' => $custom,
				'options'   => [
					''             => 'Default',
					'underline'    => 'Underline',
					'overline'     => 'Overline',
					'line-through' => 'Line Through',
					'none'         => 'None',
				],
				'selectors' => [ '{{SELECTOR}}' => 'text-decoration: {{VALUE}};' ],
			],
			'line_height'     => [
				'label'      => 'Line-Height',
				'type'       => Controls::SLIDER,
				'responsive' => true,
				'condition'  => $custom,
				'size_units' => [ 'px', 'em' ],
				'range'      => [ 'px' => [ 'min' => 1, 'max' => 200 ], 'em' => [ 'min' => 0.1, 'max' => 5, 'step' => 0.1 ] ],
				'selectors'  => [ '{{SELECTOR}}' => 'line-height: {{SIZE}}{{UNIT}};' ],
			],
			'letter_spacing'  => [
				'label'      => 'Letter Spacing',
				'type'       => Controls::SLIDER,
				'responsive' => true,
				'condition'  => $custom,
				'size_units' => [ 'px', 'em' ],
				'range'      => [ 'px' => [ 'min' => -5, 'max' => 10, 'step' => 0.1 ], 'em' => [ 'min' => -1, 'max' => 1, 'step' => 0.01 ] ],
				'selectors'  => [ '{{SELECTOR}}' => 'letter-spacing: {{SIZE}}{{UNIT}};' ],
			],
		];
	}

	private static function border_fields() {
		return [
			'border' => [
				'label'     => 'Border Type',
				'type'      => Controls::SELECT,
				'options'   => [
					''       => 'Default',
					'none'   => 'None',
					'solid'  => 'Solid',
					'double' => 'Double',
					'dotted' => 'Dotted',
					'dashed' => 'Dashed',
					'groove' => 'Groove',
				],
				'selectors' => [ '{{SELECTOR}}' => 'border-style: {{VALUE}};' ],
			],
			'width'  => [
				'label'      => 'Width',
				'type'       => Controls::DIMENSIONS,
				'responsive' => true,
				'size_units' => [ 'px', 'em' ],
				'condition'  => [ 'border!' => [ '', 'none' ] ],
				'selectors'  => [ '{{SELECTOR}}' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			],
			'color'  => [
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'condition' => [ 'border!' => [ '', 'none' ] ],
				'selectors' => [ '{{SELECTOR}}' => 'border-color: {{VALUE}};' ],
			],
		];
	}

	private static function box_shadow_fields() {
		return [
			'box_shadow' => [
				'label'     => 'Box Shadow',
				'type'      => Controls::BOX_SHADOW,
				'selectors' => [ '{{SELECTOR}}' => 'box-shadow: {{HORIZONTAL}}px {{VERTICAL}}px {{BLUR}}px {{SPREAD}}px {{COLOR}} {{POSITION}};' ],
			],
		];
	}

	private static function text_shadow_fields() {
		return [
			'text_shadow' => [
				'label'     => 'Text Shadow',
				'type'      => Controls::TEXT_SHADOW,
				'selectors' => [ '{{SELECTOR}}' => 'text-shadow: {{HORIZONTAL}}px {{VERTICAL}}px {{BLUR}}px {{COLOR}};' ],
			],
		];
	}

	/**
	 * Post query — every list is fetched on demand and filtered by its
	 * dependencies (taxonomies by post type, terms by taxonomy, posts by
	 * post type). Read it with $block->get_query( 'name' ) in view.php.
	 */
	private static function query_fields() {
		$not_manual = [ 'source!' => 'manual' ];
		// 'modal_section' and 'width' only drive the modal layout (heading + grid span).
		return [
			'source'          => [
				'label'   => 'Source',
				'type'    => Controls::SELECT,
				'default' => 'latest',
				'options' => [
					'latest'   => 'Latest posts',
					'taxonomy' => 'By taxonomy term',
					'manual'   => 'Manual selection',
					// Query::archive_context(): the category / tag / author / date / search being viewed.
					'archive'  => 'Current archive (archive templates)',
				],
				'description'   => 'Current archive: on a category, tag, author, date or search page the posts come from it; elsewhere (and in the editor) the latest posts.',
				'modal_section' => 'Source',
			],
			'post_type'       => [
				'label'    => 'Post Type',
				'type'     => Controls::REMOTE_SELECT,
				'endpoint' => 'post-types',
				'default'  => 'post',
				'modal_section'  => 'Source',
			],
			'taxonomy'        => [
				'label'     => 'Taxonomy',
				'type'      => Controls::REMOTE_SELECT,
				'endpoint'  => 'taxonomies',
				'depends'   => [ 'post_type' => 'post_type' ],
				'default'   => 'category',
				'condition' => [ 'source' => 'taxonomy' ],
				'modal_section'   => 'Source',
			],
			'terms'           => [
				'label'      => 'Terms',
				'type'       => Controls::REMOTE_SELECT,
				'endpoint'   => 'terms',
				'multiple'   => true,
				'searchable' => true,
				'depends'    => [ 'taxonomy' => 'taxonomy' ],
				'placeholder' => 'Search terms…',
				'condition'  => [ 'source' => 'taxonomy' ],
				'modal_section'    => 'Source',
				'width'      => 'full',
			],
			'posts'           => [
				'label'      => 'Posts',
				'type'       => Controls::REMOTE_SELECT,
				'endpoint'   => 'posts',
				'multiple'   => true,
				'searchable' => true,
				'depends'    => [ 'post_type' => 'post_type' ],
				'placeholder' => 'Search posts…',
				'description' => 'Pick "Selection order" under Order By to keep this order.',
				'condition'  => [ 'source' => 'manual' ],
				'modal_section'    => 'Source',
				'width'      => 'full',
			],
			'authors'         => [
				'label'      => 'Authors',
				'type'       => Controls::REMOTE_SELECT,
				'endpoint'   => 'authors',
				'multiple'   => true,
				'searchable' => true,
				'placeholder' => 'Search authors…',
				'condition'  => $not_manual,
				'modal_section'    => 'Filters',
				'width'      => 'full',
			],
			'exclude'         => [ // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- a control's id, not a query argument.
				'label'      => 'Exclude Posts',
				'type'       => Controls::REMOTE_SELECT,
				'endpoint'   => 'posts',
				'multiple'   => true,
				'searchable' => true,
				'depends'    => [ 'post_type' => 'post_type' ],
				'placeholder' => 'Search posts…',
				'condition'  => $not_manual,
				'modal_section'    => 'Filters',
				'width'      => 'full',
			],
			'date_range'      => [
				'label'     => 'Date',
				'type'      => Controls::SELECT,
				'default'   => '',
				'options'   => [
					''      => 'All time',
					'day'   => 'Past day',
					'week'  => 'Past week',
					'month' => 'Past month',
					'year'  => 'Past year',
				],
				'condition' => $not_manual,
				'modal_section'   => 'Filters',
			],
			'exclude_current' => [
				'label'     => 'Exclude Current Post',
				'type'      => Controls::SWITCHER,
				'default'   => 'yes',
				'condition' => $not_manual,
				'modal_section'   => 'Filters',
			],
			'ignore_sticky'   => [
				'label'     => 'Ignore Sticky Posts',
				'type'      => Controls::SWITCHER,
				'default'   => 'yes',
				'condition' => $not_manual,
				'modal_section'   => 'Filters',
			],
			'orderby'         => [
				'label'   => 'Order By',
				'type'    => Controls::SELECT,
				'default' => 'date',
				'options' => [
					'date'          => 'Date',
					'modified'      => 'Last modified',
					'title'         => 'Title',
					'rand'          => 'Random',
					'comment_count' => 'Comment count',
					'menu_order'    => 'Menu order',
					'ID'            => 'ID',
					'post__in'      => 'Selection order (manual)',
				],
				'modal_section' => 'Order & Limit',
			],
			'order'           => [
				'label'   => 'Order',
				'type'    => Controls::SELECT,
				'default' => 'DESC',
				'options' => [
					'DESC' => 'Descending',
					'ASC'  => 'Ascending',
				],
				'modal_section' => 'Order & Limit',
			],
			'per_page'        => [
				'label'         => 'Posts Per Page',
				'type'          => Controls::SLIDER,
				'default'       => [ 'size' => 5, 'unit' => '' ],
				'size_units'    => [ '' ],
				'range'         => [ '' => [ 'min' => 1, 'max' => 50, 'step' => 1 ] ],
				'modal_section' => 'Order & Limit',
			],
			'offset'          => [
				'label'         => 'Offset',
				'type'          => Controls::SLIDER,
				'default'       => [ 'size' => 0, 'unit' => '' ],
				'size_units'    => [ '' ],
				'range'         => [ '' => [ 'min' => 0, 'max' => 20, 'step' => 1 ] ],
				'condition'     => $not_manual,
				'modal_section' => 'Order & Limit',
			],
		];
	}

	/**
	 * Post type → taxonomy → terms, then paging/order. Taxonomies reload for
	 * the chosen post type and terms for the chosen taxonomy (REMOTE_SELECT
	 * 'depends'). Terms are stored as term ids, in the order they were picked.
	 */
	private static function filter_query_fields() {
		return [
			'post_type' => [
				'label'    => 'Post Type',
				'type'     => Controls::REMOTE_SELECT,
				'endpoint' => 'post-types',
				'default'  => 'post',
			],
			'taxonomy'  => [
				'label'    => 'Taxonomy',
				'type'     => Controls::REMOTE_SELECT,
				'endpoint' => 'taxonomies',
				'depends'  => [ 'post_type' => 'post_type' ],
				'default'  => 'category',
			],
			'terms'     => [
				'label'       => 'Terms',
				'type'        => Controls::REMOTE_SELECT,
				'endpoint'    => 'terms',
				'multiple'    => true,
				'searchable'  => true,
				'depends'     => [ 'taxonomy' => 'taxonomy' ],
				'placeholder' => 'Search terms…',
			],
			'archive'   => [
				'label'       => 'Use the current archive',
				'type'        => Controls::SWITCHER,
				'description' => 'For archive templates: on a category, tag, author, date or search page the posts come from it (Terms are ignored there; Offset still applies). Elsewhere and in the editor: as set above.',
			],
			'per_page'   => [
				'label'      => 'Posts Per Page',
				'type'       => Controls::SLIDER,
				'default'    => [ 'size' => 6, 'unit' => '' ],
				'size_units' => [ '' ],
				'range'      => [ '' => [ 'min' => 1, 'max' => 50, 'step' => 1 ] ],
			],
			'offset'     => [
				'label'      => 'Offset',
				'type'       => Controls::SLIDER,
				'default'    => [ 'size' => 0, 'unit' => '' ],
				'size_units' => [ '' ],
				'range'      => [ '' => [ 'min' => 0, 'max' => 20, 'step' => 1 ] ],
			],
			'orderby'    => [
				'label'   => 'Order By',
				'type'    => Controls::SELECT,
				'default' => 'date',
				'options' => [
					'date'          => 'Date',
					'modified'      => 'Last modified',
					'title'         => 'Title',
					'comment_count' => 'Comment count',
					'menu_order'    => 'Menu order',
					'rand'          => 'Random',
				],
			],
			'order'      => [
				'label'   => 'Order',
				'type'    => Controls::SELECT,
				'default' => 'DESC',
				'options' => [
					'DESC' => 'Descending',
					'ASC'  => 'Ascending',
				],
			],
			'pagination' => [
				'label'   => 'Pagination',
				'type'    => Controls::SELECT,
				'default' => 'prev_next',
				'options' => [
					'prev_next'      => 'Prev / Next',
					'load_more'      => 'Load more',
					'infinite'       => 'Infinite scroll',
					'numbers'        => 'Numbers (AJAX)',
					'numbers_noajax' => 'Numbers (page reload)',
					'none'           => 'None',
				],
			],
		];
	}

	/**
	 * Background — ported from shelfgrid-elementor-container's Elementor-style
	 * Group_Control_Background. 'video' and 'slideshow' are opt-in
	 * ('types' => [ ..., 'video', 'slideshow' ]) because the block's view.php must
	 * print $block->get_background_video( name ) / get_background_slideshow( name )
	 * inside the element the group styles.
	 *
	 * @param string[] $types Offered types, subset of [ 'classic', 'gradient', 'video', 'slideshow' ].
	 * @return array[]
	 */
	private static function background_fields( array $types = [ 'classic', 'gradient' ] ) {
		$all_types = [
			'classic'  => [ 'title' => 'Classic', 'icon' => 'paint' ],
			'gradient' => [ 'title' => 'Gradient', 'icon' => 'gradient' ],
			'video'     => [ 'title' => 'Video', 'icon' => 'video' ],
			'slideshow' => [ 'title' => 'Slideshow', 'icon' => 'slides' ],
		];
		$positions = [
			'center center' => 'Center Center',
			'center left'   => 'Center Left',
			'center right'  => 'Center Right',
			'top center'    => 'Top Center',
			'top left'      => 'Top Left',
			'top right'     => 'Top Right',
			'bottom center' => 'Bottom Center',
			'bottom left'   => 'Bottom Left',
			'bottom right'  => 'Bottom Right',
		];
		$offset_range = [
			'px' => [ 'min' => -800, 'max' => 800 ],
			'em' => [ 'min' => -100, 'max' => 100 ],
			'%'  => [ 'min' => -100, 'max' => 100 ],
			'vw' => [ 'min' => -100, 'max' => 100 ],
			'vh' => [ 'min' => -100, 'max' => 100 ],
		];

		$fields = [
			'background'        => [
				'label'   => 'Background Type',
				'inline'  => true,
				'type'    => Controls::CHOOSE,
				'options' => array_intersect_key( $all_types, array_flip( $types ) ),
			],
			'gradient_notice'   => [
				'type'      => Controls::RAW_HTML,
				'raw'       => 'Set locations and angle for each breakpoint to ensure the gradient adapts to different screen sizes.',
				'condition' => [ 'background' => [ 'gradient' ] ],
			],
			'color'             => [
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'default'   => '',
				'selectors' => [ '{{SELECTOR}}' => 'background-color: {{VALUE}};' ],
				'condition' => [ 'background' => [ 'classic', 'gradient', 'video', 'slideshow' ] ],
			],
			'color_stop'        => [
				'label'          => 'Location',
				'type'           => Controls::SLIDER,
				'size_units'     => [ '%' ],
				'default'        => [ 'unit' => '%', 'size' => 0 ],
				'tablet_default' => [ 'unit' => '%' ],
				'mobile_default' => [ 'unit' => '%' ],
				'responsive'     => true,
				'condition'      => [ 'background' => [ 'gradient' ] ],
			],
			'color_b'           => [
				'label'     => 'Second Color',
				'type'      => Controls::COLOR,
				'default'   => '#f2295b',
				'condition' => [ 'background' => [ 'gradient' ] ],
			],
			'color_b_stop'      => [
				'label'          => 'Location',
				'type'           => Controls::SLIDER,
				'size_units'     => [ '%' ],
				'default'        => [ 'unit' => '%', 'size' => 100 ],
				'tablet_default' => [ 'unit' => '%' ],
				'mobile_default' => [ 'unit' => '%' ],
				'responsive'     => true,
				'condition'      => [ 'background' => [ 'gradient' ] ],
			],
			'gradient_type'     => [
				'label'     => 'Type',
				'type'      => Controls::SELECT,
				'options'   => [ 'linear' => 'Linear', 'radial' => 'Radial' ],
				'default'   => 'linear',
				'condition' => [ 'background' => [ 'gradient' ] ],
			],
			'gradient_angle'    => [
				'label'          => 'Angle',
				'type'           => Controls::SLIDER,
				'size_units'     => [ 'deg' ],
				'range'          => [ 'deg' => [ 'min' => 0, 'max' => 360 ] ],
				'default'        => [ 'unit' => 'deg', 'size' => 180 ],
				'tablet_default' => [ 'unit' => 'deg' ],
				'mobile_default' => [ 'unit' => 'deg' ],
				'responsive'     => true,
				// Cross-control placeholders: {{control.PROP}} reads a sibling value.
				'selectors'      => [ '{{SELECTOR}}' => 'background-color: transparent; background-image: linear-gradient({{SIZE}}{{UNIT}}, {{color.VALUE}} {{color_stop.SIZE}}{{color_stop.UNIT}}, {{color_b.VALUE}} {{color_b_stop.SIZE}}{{color_b_stop.UNIT}});' ],
				'condition'      => [ 'background' => [ 'gradient' ], 'gradient_type' => 'linear' ],
			],
			'gradient_position' => [
				'label'          => 'Position',
				'type'           => Controls::SELECT,
				'options'        => $positions,
				'default'        => 'center center',
				'responsive'     => true,
				'selectors'      => [ '{{SELECTOR}}' => 'background-color: transparent; background-image: radial-gradient(at {{VALUE}}, {{color.VALUE}} {{color_stop.SIZE}}{{color_stop.UNIT}}, {{color_b.VALUE}} {{color_b_stop.SIZE}}{{color_b_stop.UNIT}});' ],
				'condition'      => [ 'background' => [ 'gradient' ], 'gradient_type' => 'radial' ],
			],
			'image'             => [
				'label'      => 'Image',
				'type'       => Controls::MEDIA,
				'responsive' => true,
				'selectors'  => [ '{{SELECTOR}}' => 'background-image: url("{{URL}}");' ],
				'condition'  => [ 'background' => [ 'classic' ] ],
			],
			'position'          => [
				'label'      => 'Position',
				'type'       => Controls::SELECT,
				'default'    => '',
				'separator'  => 'before',
				'responsive' => true,
				'options'    => [ '' => 'Default' ] + $positions + [ 'initial' => 'Custom' ],
				'selectors'  => [ '{{SELECTOR}}' => 'background-position: {{VALUE}};' ],
				'condition'  => [ 'background' => [ 'classic' ], 'image[url]!' => '' ],
			],
			'xpos'              => [
				'label'          => 'X Position',
				'type'           => Controls::SLIDER,
				'responsive'     => true,
				'size_units'     => [ 'px', '%', 'em', 'rem', 'vw' ],
				'default'        => [ 'size' => 0 ],
				'range'          => $offset_range,
				'selectors'      => [ '{{SELECTOR}}' => 'background-position: {{SIZE}}{{UNIT}} {{ypos.SIZE}}{{ypos.UNIT}};' ],
				'condition'      => [ 'background' => [ 'classic' ], 'position' => [ 'initial' ], 'image[url]!' => '' ],
			],
			'ypos'              => [
				'label'          => 'Y Position',
				'type'           => Controls::SLIDER,
				'responsive'     => true,
				'size_units'     => [ 'px', '%', 'em', 'rem', 'vh' ],
				'default'        => [ 'size' => 0 ],
				'range'          => $offset_range,
				'selectors'      => [ '{{SELECTOR}}' => 'background-position: {{xpos.SIZE}}{{xpos.UNIT}} {{SIZE}}{{UNIT}};' ],
				'condition'      => [ 'background' => [ 'classic' ], 'position' => [ 'initial' ], 'image[url]!' => '' ],
			],
			'attachment'        => [
				'label'     => 'Attachment',
				'type'      => Controls::SELECT,
				'default'   => '',
				'options'   => [ '' => 'Default', 'scroll' => 'Scroll', 'fixed' => 'Fixed' ],
				// Desktop only, like Elementor's "(desktop+)" prefix.
				'selectors' => [ '@media (min-width: 1025px) {{SELECTOR}}' => 'background-attachment: {{VALUE}};' ],
				'condition' => [ 'background' => [ 'classic' ], 'image[url]!' => '' ],
			],
			'attachment_alert'  => [
				'type'      => Controls::RAW_HTML,
				'raw'       => 'Note: Attachment Fixed works only on desktop.',
				'condition' => [ 'background' => [ 'classic' ], 'image[url]!' => '', 'attachment' => 'fixed' ],
			],
			'repeat'            => [
				'label'      => 'Repeat',
				'type'       => Controls::SELECT,
				'default'    => '',
				'responsive' => true,
				'options'    => [ '' => 'Default', 'no-repeat' => 'No-repeat', 'repeat' => 'Repeat', 'repeat-x' => 'Repeat-x', 'repeat-y' => 'Repeat-y' ],
				'selectors'  => [ '{{SELECTOR}}' => 'background-repeat: {{VALUE}};' ],
				'condition'  => [ 'background' => [ 'classic' ], 'image[url]!' => '' ],
			],
			'size'              => [
				'label'      => 'Display Size',
				'type'       => Controls::SELECT,
				'responsive' => true,
				'default'    => '',
				'options'    => [ '' => 'Default', 'auto' => 'Auto', 'cover' => 'Cover', 'contain' => 'Contain', 'initial' => 'Custom' ],
				'selectors'  => [ '{{SELECTOR}}' => 'background-size: {{VALUE}};' ],
				'condition'  => [ 'background' => [ 'classic' ], 'image[url]!' => '' ],
			],
			'bg_width'          => [
				'label'      => 'Width',
				'type'       => Controls::SLIDER,
				'responsive' => true,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw' ],
				'range'      => [ 'px' => [ 'max' => 1000 ] ],
				'default'    => [ 'size' => 100, 'unit' => '%' ],
				'selectors'  => [ '{{SELECTOR}}' => 'background-size: {{SIZE}}{{UNIT}} auto;' ],
				'condition'  => [ 'background' => [ 'classic' ], 'size' => [ 'initial' ], 'image[url]!' => '' ],
			],
		];

		// Video: markup comes from $block->get_background_video( name ) in view.php.
		$video = [ 'background' => [ 'video' ] ];
		$fields += [
			'video_link'     => [
				'label'       => 'Video Link',
				'type'        => Controls::TEXT,
				'placeholder' => 'https://www.youtube.com/watch?v=XHOmBV4js_E',
				'description' => 'YouTube/Vimeo link, or link to video file (mp4 is recommended).',
				// Stacking context so the video sits over the colour, under the content.
				'selectors'   => [ '{{SELECTOR}}' => 'position: relative; isolation: isolate;' ],
				'condition'   => $video,
			],
			'video_start'    => [
				'label'       => 'Start Time',
				'type'        => Controls::NUMBER,
				'min'         => 0,
				'placeholder' => 10,
				'description' => 'Specify a start time (in seconds)',
				'condition'   => $video,
			],
			'video_end'      => [
				'label'       => 'End Time',
				'type'        => Controls::NUMBER,
				'min'         => 0,
				'placeholder' => 70,
				'description' => 'Specify an end time (in seconds)',
				'condition'   => $video,
			],
			'play_once'      => [
				'label'     => 'Play Once',
				'type'      => Controls::SWITCHER,
				'condition' => $video,
			],
			'play_on_mobile' => [
				'label'     => 'Play On Mobile',
				'type'      => Controls::SWITCHER,
				'condition' => $video,
			],
			'privacy_mode'   => [
				'label'       => 'Privacy Mode',
				'type'        => Controls::SWITCHER,
				'description' => 'YouTube only: loads from youtube-nocookie.com.',
				'condition'   => $video,
			],
			'video_fallback' => [
				'label'       => 'Background Fallback',
				'type'        => Controls::MEDIA,
				'description' => 'This cover image will replace the background video in case that the video could not be loaded.',
				'selectors'   => [ '{{SELECTOR}}' => 'background: url("{{URL}}") 50% 50%; background-size: cover;' ],
				'condition'   => $video,
			],
		];

		// Slideshow (Elementor's field names and defaults): markup from
		// $block->get_background_slideshow( name ), motion in assets/slideshow.js (Splide).
		$slideshow = [ 'background' => [ 'slideshow' ] ];
		// Second selector: the editor canvas wraps decorations in .shelfgrid-bc-deco.
		$slide_img = '{{SELECTOR}} > .shelfgrid-bg-slideshow .shelfgrid-bg-slideshow__image, {{SELECTOR}} > .shelfgrid-bc-deco > .shelfgrid-bg-slideshow .shelfgrid-bg-slideshow__image';
		$fields   += [
			'slideshow_gallery'             => [
				'label'     => 'Images',
				'type'      => Controls::GALLERY,
				'condition' => $slideshow,
			],
			'slideshow_loop'                => [
				'label'     => 'Infinite Loop',
				'type'      => Controls::SWITCHER,
				'default'   => 'yes',
				'condition' => $slideshow,
			],
			'slideshow_slide_duration'      => [
				'label'     => 'Duration (ms)',
				'type'      => Controls::NUMBER,
				'default'   => 5000,
				'min'       => 0,
				'step'      => 100,
				'condition' => $slideshow,
			],
			'slideshow_slide_transition'    => [
				'label'     => 'Transition',
				'type'      => Controls::SELECT,
				'default'   => 'fade',
				'options'   => [
					'fade'        => 'Fade',
					'slide_right' => 'Slide Right',
					'slide_left'  => 'Slide Left',
					'slide_up'    => 'Slide Up',
					'slide_down'  => 'Slide Down',
				],
				'condition' => $slideshow,
			],
			'slideshow_transition_duration' => [
				'label'     => 'Transition Duration (ms)',
				'type'      => Controls::NUMBER,
				'default'   => 500,
				'min'       => 0,
				'step'      => 100,
				'condition' => $slideshow,
			],
			'slideshow_background_size'     => [
				'label'      => 'Background Size',
				'type'       => Controls::SELECT,
				'responsive' => true,
				'default'    => '',
				'options'    => [ '' => 'Default', 'auto' => 'Auto', 'cover' => 'Cover', 'contain' => 'Contain' ],
				'selectors'  => [ $slide_img => 'background-size: {{VALUE}};' ],
				'condition'  => $slideshow,
			],
			'slideshow_background_position' => [
				'label'      => 'Background Position',
				'type'       => Controls::SELECT,
				'responsive' => true,
				'default'    => '',
				'options'    => [ '' => 'Default' ] + $positions,
				'selectors'  => [ $slide_img => 'background-position: {{VALUE}};' ],
				'condition'  => $slideshow,
			],
			'slideshow_lazyload'            => [
				'label'       => 'Lazyload',
				'type'        => Controls::SWITCHER,
				'separator'   => 'before',
				'description' => 'Each image loads just before it slides in. Off: the rest load once the first is showing.',
				'condition'   => $slideshow,
			],
			'slideshow_ken_burns'           => [
				'label'     => 'Ken Burns Effect',
				'type'      => Controls::SWITCHER,
				'separator' => 'before',
				'condition' => $slideshow,
			],
			'slideshow_ken_burns_zoom_direction' => [
				'label'     => 'Direction',
				'type'      => Controls::SELECT,
				'default'   => 'in',
				'options'   => [ 'in' => 'In', 'out' => 'Out' ],
				'condition' => [ 'background' => [ 'slideshow' ], 'slideshow_ken_burns!' => '' ],
			],
		];

		// Drop the fields of types the group doesn't offer.
		$of_type = [
			'gradient_notice' => 'gradient', 'color_stop' => 'gradient', 'color_b' => 'gradient', 'color_b_stop' => 'gradient',
			'gradient_type' => 'gradient', 'gradient_angle' => 'gradient', 'gradient_position' => 'gradient',
			'video_link' => 'video', 'video_start' => 'video', 'video_end' => 'video', 'play_once' => 'video', 'play_on_mobile' => 'video',
			'privacy_mode' => 'video', 'video_fallback' => 'video',
			'slideshow_gallery' => 'slideshow', 'slideshow_loop' => 'slideshow', 'slideshow_slide_duration' => 'slideshow',
			'slideshow_slide_transition' => 'slideshow', 'slideshow_transition_duration' => 'slideshow',
			'slideshow_background_size' => 'slideshow', 'slideshow_background_position' => 'slideshow',
			'slideshow_lazyload' => 'slideshow', 'slideshow_ken_burns' => 'slideshow', 'slideshow_ken_burns_zoom_direction' => 'slideshow',
			'image' => 'classic', 'position' => 'classic', 'xpos' => 'classic', 'ypos' => 'classic', 'attachment' => 'classic',
			'attachment_alert' => 'classic', 'repeat' => 'classic', 'size' => 'classic', 'bg_width' => 'classic',
		];
		foreach ( $of_type as $field => $type ) {
			if ( ! in_array( $type, $types, true ) ) {
				unset( $fields[ $field ] );
			}
		}

		return $fields;
	}

	/* ---------------------------------------------------------------------
	 * Flex container — Elementor Group_Control_Flex_Container.
	 * ------------------------------------------------------------------ */

	private static function flex_container_fields() {
		return [
			'items'          => [
				'type'      => Controls::HEADING,
				'label'     => 'Items',
				'separator' => 'before',
			],
			'direction'      => [
				'label'                => 'Direction',
				'inline'               => true,
				'type'                 => Controls::CHOOSE,
				'options'              => [
					'row'            => [ 'title' => 'Row - horizontal', 'icon' => 'arrow-right' ],
					'column'         => [ 'title' => 'Column - vertical', 'icon' => 'arrow-down' ],
					'row-reverse'    => [ 'title' => 'Row - reversed', 'icon' => 'arrow-left' ],
					'column-reverse' => [ 'title' => 'Column - reversed', 'icon' => 'arrow-up' ],
				],
				'default'              => '',
				// --container-widget-* mirror Elementor's hooks for children that need
				// an explicit width (row) or full width (column).
				'selectors_dictionary' => [
					'row'            => '--flex-direction: row; --container-widget-width: initial; --container-widget-height: 100%; --container-widget-flex-grow: 1; --container-widget-align-self: stretch; --flex-wrap-mobile: wrap;',
					'column'         => '--flex-direction: column; --container-widget-width: 100%; --container-widget-height: initial; --container-widget-flex-grow: 0; --container-widget-align-self: initial; --flex-wrap-mobile: wrap;',
					'row-reverse'    => '--flex-direction: row-reverse; --container-widget-width: initial; --container-widget-height: 100%; --container-widget-flex-grow: 1; --container-widget-align-self: stretch; --flex-wrap-mobile: wrap-reverse;',
					'column-reverse' => '--flex-direction: column-reverse; --container-widget-width: 100%; --container-widget-height: initial; --container-widget-flex-grow: 0; --container-widget-align-self: initial; --flex-wrap-mobile: wrap;',
				],
				'selectors'            => [ '{{SELECTOR}}' => '{{VALUE}};' ],
				'responsive'           => true,
			],
			'justify_content' => [
				'label'       => 'Justify Content',
				'type'        => Controls::CHOOSE,
				'label_block' => true,
				'default'     => '',
				'options'     => [
					'flex-start'    => [ 'title' => 'Start', 'icon' => 'justify-start-h' ],
					'center'        => [ 'title' => 'Center', 'icon' => 'justify-center-h' ],
					'flex-end'      => [ 'title' => 'End', 'icon' => 'justify-end-h' ],
					'space-between' => [ 'title' => 'Space Between', 'icon' => 'justify-space-between-h' ],
					'space-around'  => [ 'title' => 'Space Around', 'icon' => 'justify-space-around-h' ],
					'space-evenly'  => [ 'title' => 'Space Evenly', 'icon' => 'justify-space-evenly-h' ],
				],
				'selectors'   => [ '{{SELECTOR}}' => '--justify-content: {{VALUE}};' ],
				'responsive'  => true,
			],
			'align_items'    => [
				'label'      => 'Align Items',
				'inline'     => true,
				'type'       => Controls::CHOOSE,
				'default'    => '',
				'options'    => [
					'flex-start' => [ 'title' => 'Start', 'icon' => 'align-start-v' ],
					'center'     => [ 'title' => 'Center', 'icon' => 'align-center-v' ],
					'flex-end'   => [ 'title' => 'End', 'icon' => 'align-end-v' ],
					'stretch'    => [ 'title' => 'Stretch', 'icon' => 'align-stretch-v' ],
				],
				'selectors'  => [ '{{SELECTOR}}' => '--align-items: {{VALUE}}; --container-widget-width: calc( ( 1 - var( --container-widget-flex-grow ) ) * 100% );' ],
				'responsive' => true,
			],
			'gap'            => [
				'label'       => 'Gaps',
				'type'        => Controls::GAPS,
				'size_units'  => [ 'px', '%', 'em', 'rem', 'vw' ],
				'default'     => [ 'unit' => 'px' ],
				'placeholder' => 20,
				'separator'   => 'before',
				'selectors'   => [ '{{SELECTOR}}' => '--gap: {{ROW}}{{UNIT}} {{COLUMN}}{{UNIT}};--row-gap: {{ROW}}{{UNIT}};--column-gap: {{COLUMN}}{{UNIT}};' ],
				'responsive'  => true,
			],
			'wrap'           => [
				'label'       => 'Wrap',
				'inline'      => true,
				'type'        => Controls::CHOOSE,
				'options'     => [
					'nowrap' => [ 'title' => 'No Wrap', 'icon' => 'nowrap' ],
					'wrap'   => [ 'title' => 'Wrap', 'icon' => 'wrap' ],
				],
				'description' => 'Items within the container can stay in a single line (No wrap), or break into multiple lines (Wrap).',
				'default'     => '',
				'selectors'   => [ '{{SELECTOR}}' => '--flex-wrap: {{VALUE}};' ],
				'responsive'  => true,
			],
			'align_content'  => [
				'label'       => 'Align Content',
				'type'        => Controls::CHOOSE,
				'label_block' => true,
				'default'     => '',
				'options'     => [
					'flex-start'    => [ 'title' => 'Start', 'icon' => 'justify-start-v' ],
					'center'        => [ 'title' => 'Middle', 'icon' => 'justify-center-v' ],
					'flex-end'      => [ 'title' => 'End', 'icon' => 'justify-end-v' ],
					'space-between' => [ 'title' => 'Space Between', 'icon' => 'justify-space-between-v' ],
					'space-around'  => [ 'title' => 'Space Around', 'icon' => 'justify-space-around-v' ],
					'space-evenly'  => [ 'title' => 'Space Evenly', 'icon' => 'justify-space-evenly-v' ],
				],
				'selectors'   => [ '{{SELECTOR}}' => '--align-content: {{VALUE}};' ],
				'condition'   => [ 'wrap' => 'wrap' ],
				'responsive'  => true,
			],
		];
	}

	/* ---------------------------------------------------------------------
	 * Flex item — Elementor Group_Control_Flex_Item.
	 * ------------------------------------------------------------------ */

	private static function flex_item_fields() {
		return [
			'basis_type'   => [
				'label'      => 'Flex Basis',
				'type'       => Controls::SELECT,
				'options'    => [ '' => 'Default', 'custom' => 'Custom' ],
				'responsive' => true,
			],
			'basis'        => [
				'label'      => 'Custom Width',
				'type'       => Controls::SLIDER,
				'range'      => [ 'px' => [ 'max' => 1000 ] ],
				'default'    => [ 'unit' => '%' ],
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw' ],
				'selectors'  => [ '{{SELECTOR}}' => '--flex-basis: {{SIZE}}{{UNIT}};' ],
				'condition'  => [ 'basis_type' => 'custom' ],
				'responsive' => true,
			],
			'align_self'   => [
				'label'       => 'Align Self',
				'inline'               => true,
				'type'        => Controls::CHOOSE,
				'options'     => [
					'flex-start' => [ 'title' => 'Start', 'icon' => 'align-start-v' ],
					'center'     => [ 'title' => 'Center', 'icon' => 'align-center-v' ],
					'flex-end'   => [ 'title' => 'End', 'icon' => 'align-end-v' ],
					'stretch'    => [ 'title' => 'Stretch', 'icon' => 'align-stretch-v' ],
				],
				'default'     => '',
				'selectors'   => [ '{{SELECTOR}}' => '--align-self: {{VALUE}};' ],
				'responsive'  => true,
				'description' => 'Only applies when this container sits inside another container.',
			],
			'order'        => [
				'label'                => 'Order',
				'inline'               => true,
				'type'                 => Controls::CHOOSE,
				'default'              => '',
				'options'              => [
					'start'  => [ 'title' => 'Start', 'icon' => 'order-start' ],
					'end'    => [ 'title' => 'End', 'icon' => 'order-end' ],
					'custom' => [ 'title' => 'Custom', 'icon' => 'ellipsis' ],
				],
				// Hacks to set the order to start / end regardless of sibling counts.
				'selectors_dictionary' => [
					'start'  => '-99999',
					'end'    => '99999',
					'custom' => '',
				],
				'selectors'            => [ '{{SELECTOR}}' => '--order: {{VALUE}};' ],
				'responsive'           => true,
				'description'          => 'Only applies when this container sits inside another container.',
			],
			'order_custom' => [
				'label'      => 'Custom Order',
				'type'       => Controls::NUMBER,
				'selectors'  => [ '{{SELECTOR}}' => '--order: {{VALUE}};' ],
				'responsive' => true,
				'condition'  => [ 'order' => 'custom' ],
			],
			'size'         => [
				'label'                => 'Size',
				'inline'               => true,
				'type'                 => Controls::CHOOSE,
				'default'              => '',
				'options'              => [
					'none'   => [ 'title' => 'None', 'icon' => 'ban' ],
					'grow'   => [ 'title' => 'Grow', 'icon' => 'grow' ],
					'shrink' => [ 'title' => 'Shrink', 'icon' => 'shrink' ],
					'custom' => [ 'title' => 'Custom', 'icon' => 'ellipsis' ],
				],
				'selectors_dictionary' => [
					'grow'   => '--flex-grow: 1; --flex-shrink: 0;',
					'shrink' => '--flex-grow: 0; --flex-shrink: 1;',
					'custom' => '',
					'none'   => '--flex-grow: 0; --flex-shrink: 0;',
				],
				'selectors'            => [ '{{SELECTOR}}' => '{{VALUE}};' ],
				'responsive'           => true,
			],
			'grow'         => [
				'label'       => 'Flex Grow',
				'type'        => Controls::NUMBER,
				'selectors'   => [ '{{SELECTOR}}' => '--flex-grow: {{VALUE}};' ],
				'default'     => 1,
				'placeholder' => 1,
				'responsive'  => true,
				'condition'   => [ 'size' => 'custom' ],
			],
			'shrink'       => [
				'label'       => 'Flex Shrink',
				'type'        => Controls::NUMBER,
				'selectors'   => [ '{{SELECTOR}}' => '--flex-shrink: {{VALUE}};' ],
				'default'     => 1,
				'placeholder' => 1,
				'responsive'  => true,
				'condition'   => [ 'size' => 'custom' ],
			],
		];
	}

	/* ---------------------------------------------------------------------
	 * Grid container — Elementor Group_Control_Grid_Container.
	 * ------------------------------------------------------------------ */

	private static function grid_container_fields() {
		return [
			'items_grid'      => [
				'type'      => Controls::HEADING,
				'label'     => 'Items',
				'separator' => 'before',
			],
			'outline'         => [
				'label'       => 'Grid Outline',
				'type'        => Controls::SWITCHER,
				'label_on'    => 'Show',
				'label_off'   => 'Hide',
				'default'     => 'yes',
				'description' => 'Shows the cell outline in the editor only.',
			],
			'columns_grid'    => [
				'label'                    => 'Columns',
				'type'                     => Controls::SLIDER,
				'range'                    => [ 'fr' => [ 'min' => 1, 'max' => 12, 'step' => 1 ] ],
				'size_units'               => [ 'fr', 'custom' ],
				'unit_selectors_dictionary' => [ 'custom' => '--shelfgrid-grid-template-columns: {{SIZE}};' ],
				'default'                  => [ 'unit' => 'fr', 'size' => 3 ],
				'tablet_default'           => [ 'unit' => 'fr' ],
				'mobile_default'           => [ 'unit' => 'fr', 'size' => 1 ],
				'selectors'                => [ '{{SELECTOR}}' => '--shelfgrid-grid-template-columns: repeat({{SIZE}}, 1fr);' ],
				'responsive'               => true,
				'description'              => 'Custom unit accepts any grid-template-columns value, e.g. repeat(auto-fit, minmax(240px, 1fr)).',
			],
			'rows_grid'       => [
				'label'                    => 'Rows',
				'type'                     => Controls::SLIDER,
				'range'                    => [ 'fr' => [ 'min' => 1, 'max' => 12, 'step' => 1 ] ],
				'size_units'               => [ 'fr', 'custom' ],
				'unit_selectors_dictionary' => [ 'custom' => '--shelfgrid-grid-template-rows: {{SIZE}};' ],
				'default'                  => [ 'unit' => 'fr', 'size' => 2 ],
				'tablet_default'           => [ 'unit' => 'fr' ],
				'mobile_default'           => [ 'unit' => 'fr' ],
				'selectors'                => [ '{{SELECTOR}}' => '--shelfgrid-grid-template-rows: repeat({{SIZE}}, 1fr);' ],
				'responsive'               => true,
			],
			'gaps'            => [
				'label'       => 'Gaps',
				'type'        => Controls::GAPS,
				'size_units'  => [ 'px', '%', 'em', 'rem', 'vw' ],
				'default'     => [ 'unit' => 'px' ],
				'placeholder' => 20,
				'separator'   => 'before',
				'selectors'   => [ '{{SELECTOR}}' => '--gap: {{ROW}}{{UNIT}} {{COLUMN}}{{UNIT}};--row-gap: {{ROW}}{{UNIT}};--column-gap: {{COLUMN}}{{UNIT}};' ],
				'responsive'  => true,
			],
			'auto_flow'       => [
				'label'          => 'Auto Flow',
				'type'           => Controls::SELECT,
				'options'        => [ 'row' => 'Row', 'column' => 'Column' ],
				'default'        => 'row',
				'tablet_default' => 'row',
				'mobile_default' => 'row',
				'separator'      => 'before',
				'selectors'      => [ '{{SELECTOR}}' => '--grid-auto-flow: {{VALUE}};' ],
				'responsive'     => true,
			],
			'justify_items'   => [
				'label'      => 'Justify Items',
				'type'       => Controls::CHOOSE,
				'options'    => [
					'start'   => [ 'title' => 'Start', 'icon' => 'align-start-h' ],
					'center'  => [ 'title' => 'Center', 'icon' => 'align-center-h' ],
					'end'     => [ 'title' => 'End', 'icon' => 'align-end-h' ],
					'stretch' => [ 'title' => 'Stretch', 'icon' => 'align-stretch-h' ],
				],
				'default'    => '',
				'selectors'  => [ '{{SELECTOR}}' => '--justify-items: {{VALUE}};' ],
				'responsive' => true,
			],
			'align_items'     => [
				'label'      => 'Align Items',
				'type'       => Controls::CHOOSE,
				'options'    => [
					'start'   => [ 'title' => 'Start', 'icon' => 'align-start-v' ],
					'center'  => [ 'title' => 'Center', 'icon' => 'align-center-v' ],
					'end'     => [ 'title' => 'End', 'icon' => 'align-end-v' ],
					'stretch' => [ 'title' => 'Stretch', 'icon' => 'align-stretch-v' ],
				],
				'default'    => '',
				'selectors'  => [ '{{SELECTOR}}' => '--align-items: {{VALUE}};' ],
				'responsive' => true,
			],
			'justify_content' => [
				'label'       => 'Justify Content',
				'type'        => Controls::CHOOSE,
				'label_block' => true,
				'default'     => '',
				'options'     => [
					'start'         => [ 'title' => 'Start', 'icon' => 'justify-start-h' ],
					'center'        => [ 'title' => 'Middle', 'icon' => 'justify-center-h' ],
					'end'           => [ 'title' => 'End', 'icon' => 'justify-end-h' ],
					'space-between' => [ 'title' => 'Space Between', 'icon' => 'justify-space-between-h' ],
					'space-around'  => [ 'title' => 'Space Around', 'icon' => 'justify-space-around-h' ],
					'space-evenly'  => [ 'title' => 'Space Evenly', 'icon' => 'justify-space-evenly-h' ],
				],
				'selectors'   => [ '{{SELECTOR}}' => '--grid-justify-content: {{VALUE}};' ],
				'condition'   => [ 'columns_grid[unit]' => 'custom' ],
				'responsive'  => true,
			],
			'align_content'   => [
				'label'       => 'Align Content',
				'type'        => Controls::CHOOSE,
				'label_block' => true,
				'default'     => '',
				'options'     => [
					'start'         => [ 'title' => 'Start', 'icon' => 'justify-start-v' ],
					'center'        => [ 'title' => 'Middle', 'icon' => 'justify-center-v' ],
					'end'           => [ 'title' => 'End', 'icon' => 'justify-end-v' ],
					'space-between' => [ 'title' => 'Space Between', 'icon' => 'justify-space-between-v' ],
					'space-around'  => [ 'title' => 'Space Around', 'icon' => 'justify-space-around-v' ],
					'space-evenly'  => [ 'title' => 'Space Evenly', 'icon' => 'justify-space-evenly-v' ],
				],
				'selectors'   => [ '{{SELECTOR}}' => '--grid-align-content: {{VALUE}};' ],
				'condition'   => [ 'rows_grid[unit]' => 'custom' ],
				'responsive'  => true,
			],
		];
	}

	/* ---------------------------------------------------------------------
	 * CSS filter — Elementor Group_Control_Css_Filter (popover).
	 * ------------------------------------------------------------------ */

	private static function css_filter_fields() {
		$on = [ 'css_filter!' => '' ];
		return [
			'css_filter' => [
				'label'        => 'CSS Filters',
				'type'         => Controls::POPOVER_TOGGLE,
				'return_value' => 'custom',
			],
			'blur'       => [
				'label'     => 'Blur',
				'type'      => Controls::SLIDER,
				'range'     => [ 'px' => [ 'min' => 0, 'max' => 10, 'step' => 0.1 ] ],
				'default'   => [ 'size' => 0 ],
				'selectors' => [ '{{SELECTOR}}' => 'filter: brightness( {{brightness.SIZE}}% ) contrast( {{contrast.SIZE}}% ) saturate( {{saturate.SIZE}}% ) blur( {{blur.SIZE}}px ) hue-rotate( {{hue.SIZE}}deg );' ],
				'condition' => $on,
			],
			'brightness' => [
				'label'     => 'Brightness',
				'type'      => Controls::SLIDER,
				'default'   => [ 'size' => 100 ],
				'range'     => [ 'px' => [ 'min' => 0, 'max' => 200 ] ],
				'condition' => $on,
			],
			'contrast'   => [
				'label'     => 'Contrast',
				'type'      => Controls::SLIDER,
				'default'   => [ 'size' => 100 ],
				'range'     => [ 'px' => [ 'min' => 0, 'max' => 200 ] ],
				'condition' => $on,
			],
			'saturate'   => [
				'label'     => 'Saturation',
				'type'      => Controls::SLIDER,
				'default'   => [ 'size' => 100 ],
				'range'     => [ 'px' => [ 'min' => 0, 'max' => 200 ] ],
				'condition' => $on,
			],
			'hue'        => [
				'label'     => 'Hue',
				'type'      => Controls::SLIDER,
				'default'   => [ 'size' => 0 ],
				'range'     => [ 'px' => [ 'min' => 0, 'max' => 360 ] ],
				'condition' => $on,
			],
		];
	}
}
