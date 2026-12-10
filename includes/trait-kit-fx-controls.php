<?php
/**
 * Style-tab helpers shared by the effect card designs (Blueprint, Deck, Flip, Marquee, Polaroid, Reveal).
 * Moved out of the blocks, where each kept an identical copy.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Kit_Fx_Controls {

	/** Badges: $o top, left, gap, typo (field defaults), color, sale_bg, hot_bg, new_bg, [sale_color, hot_color, new_color], border [style, width, color], padding [t,r,b,l], radius, extra (callback). */
	protected function fx_badge_controls( $c, array $o ) {
		$badge = $c . ' .shelfgrid-kc__badge';
		$this->fx_section( 'section_badges_style', 'Badges', [ 'show_badges' ] );
		$this->fx_slider( 'badges_top', 'Top', [ $c . ' .shelfgrid-kc__badges' => 'top: {{SIZE}}{{UNIT}};' ], $o['top'], 40 );
		$this->fx_slider( 'badges_left', 'Left', [ $c . ' .shelfgrid-kc__badges' => 'left: {{SIZE}}{{UNIT}};' ], $o['left'], 40 );
		$this->fx_slider( 'badges_gap', 'Gap', [ $c . ' .shelfgrid-kc__badges' => 'gap: {{SIZE}}{{UNIT}};' ], $o['gap'] ?? 6, 30 );
		$this->add_part_typography( 'badge_typo', $badge, $o['typo'] );
		foreach ( [ 'sale' => 'Sale', 'hot' => 'Featured', 'new' => 'New' ] as $k => $label ) {
			$this->fx_color( 'badge_' . $k . '_bg', $label . ' Background', [ $c . ' .shelfgrid-kc__badge--' . $k => 'background: {{VALUE}};' ], $o[ $k . '_bg' ], 'sale' === $k ? [ 'separator' => 'before' ] : [] );
			$this->fx_color( 'badge_' . $k . '_color', $label . ' Text', [ $c . ' .shelfgrid-kc__badge--' . $k => 'color: {{VALUE}};' ], $o[ $k . '_color' ] ?? $o['color'] );
		}
		if ( ! empty( $o['border'] ) ) {
			$this->fx_border( 'badge_border', $badge, $o['border'][0], $o['border'][1], $o['border'][2], [ 'separator' => 'before' ] );
		}
		$p = $o['padding'] ?? [ 4, 10, 4, 10 ];
		$this->add_control( 'badge_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( $p[0], $p[1], $p[2], $p[3] ),
			'separator'  => empty( $o['border'] ) ? 'before' : '',
			'selectors'  => [ $badge => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->fx_slider( 'badge_radius', 'Radius', [ $badge => 'border-radius: {{SIZE}}{{UNIT}};' ], $o['radius'] ?? 999, 999, [ 'range' => [ 'px' => [ 'min' => 0, 'max' => 40 ] ] ] );
		if ( isset( $o['extra'] ) ) {
			$o['extra']( $badge );
		}
		$this->end_controls_section();
	}

	/** BORDER group with a default style, width (px, all sides) and colour. */
	protected function fx_border( $name, $selector, $style, $width, $color, array $args = [] ) {
		$w = (string) $width;
		$this->add_group_control( Group_Controls::BORDER, $args + [
			'name'           => $name,
			'label'          => 'Border',
			'selector'       => $selector,
			'fields_options' => [
				'border' => [ 'default' => $style ],
				'width'  => [ 'default' => [ 'top' => $w, 'right' => $w, 'bottom' => $w, 'left' => $w, 'unit' => 'px', 'isLinked' => true ] ],
				'color'  => [ 'default' => $color ],
			],
		] );
	}

	/**
	 * Add to cart button: $o selector, typo, color, bg, color_hover, bg_hover, [border_hover], [added],
	 * [height], [padding], radius, [gap], [icon] (svg size), [width] (px), [border] [style,width,color].
	 */
	protected function fx_cart_controls( $c, array $o ) {
		$btn = $c . ' ' . $o['selector'];
		$on  = $btn . ':hover, ' . $btn . ':focus';
		$this->fx_section( 'section_cart_style', 'Add to Cart', [ 'show_cart' ] );
		if ( isset( $o['typo'] ) ) {
			$this->add_part_typography( 'cart_typo', $btn, $o['typo'] );
		}
		$this->fx_tabs(
			'cart',
			function () use ( $btn, $o ) {
				$this->fx_color( 'cart_color', 'Text', [ $btn => 'color: {{VALUE}};' ], $o['color'] );
				$this->fx_color( 'cart_bg', 'Background', [ $btn => 'background: {{VALUE}};' ], $o['bg'] );
				if ( ! empty( $o['border'] ) ) {
					$this->fx_border( 'cart_border', $btn, $o['border'][0], $o['border'][1], $o['border'][2] );
				}
			},
			function () use ( $on, $o ) {
				$this->fx_color( 'cart_color_hover', 'Text', [ $on => 'color: {{VALUE}};' ], $o['color_hover'] );
				$this->fx_color( 'cart_bg_hover', 'Background', [ $on => 'background: {{VALUE}};' ], $o['bg_hover'] );
				if ( ! empty( $o['border'] ) ) {
					$this->fx_color( 'cart_border_color_hover', 'Border Color', [ $on => 'border-color: {{VALUE}};' ], $o['border_hover'] ?? '' );
				}
				if ( isset( $o['hover_extra'] ) ) {
					$o['hover_extra']();
				}
			}
		);
		if ( isset( $o['size'] ) ) {
			$this->fx_slider( 'cart_size', 'Size', [ $btn => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], $o['size'], 64, [ 'separator' => 'before', 'responsive' => true, 'range' => [ 'px' => [ 'min' => 24, 'max' => 64 ] ] ] );
		}
		if ( isset( $o['height'] ) ) {
			$this->fx_slider( 'cart_height', 'Height', [ $btn => 'height: {{SIZE}}{{UNIT}};' ], $o['height'], 64, [ 'separator' => 'before', 'responsive' => true ] );
		}
		if ( isset( $o['padding'] ) ) {
			$this->fx_dims( 'cart_padding', 'Padding', $btn, 'padding', $o['padding'] );
		}
		$this->fx_slider( 'cart_radius', 'Radius', [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ], $o['radius'], 999, [ 'size_units' => [ 'px', '%' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 40 ], '%' => [ 'min' => 0, 'max' => 50 ] ] ] );
		if ( isset( $o['gap'] ) ) {
			$this->fx_slider( 'cart_gap', 'Icon Gap', [ $btn => 'gap: {{SIZE}}{{UNIT}};' ], $o['gap'], 20 );
		}
		if ( isset( $o['icon'] ) ) {
			$this->fx_slider( 'cart_icon_size', 'Icon Size', [ $btn . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], $o['icon'], 32 );
		}
		if ( isset( $o['extra'] ) ) {
			$o['extra']( $btn );
		}
		$this->end_controls_section();
	}

	/** Category link: $o typo, color, hover, [extra callback( $selector )]. */
	protected function fx_category_controls( $c, array $o ) {
		$cat = $c . ' .shelfgrid-kc__cat';
		$this->fx_section( 'section_category_style', 'Category', [ 'show_category' ] );
		$this->add_part_typography( 'cat_typo', $cat, $o['typo'] );
		$this->add_hover_colors( 'cat', $cat, $cat . ':hover', $o['color'], $o['hover'] );
		if ( isset( $o['extra'] ) ) {
			$o['extra']( $cat );
		}
		$this->end_controls_section();
	}

	/** Colour control. */
	protected function fx_color( $id, $label, array $selectors, $default, array $args = [] ) {
		$this->add_control( $id, $args + [
			'label'     => $label,
			'type'      => Controls::COLOR,
			'default'   => $default,
			'selectors' => $selectors,
		] );
	}

	/** Four-side padding / margin (responsive). $d = [ top, right, bottom, left ] in px. */
	protected function fx_dims( $id, $label, $selector, $prop, array $d, array $args = [] ) {
		$this->add_responsive_control( $id, $args + [
			'label'      => $label,
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( $d[0], $d[1], $d[2], $d[3] ),
			'selectors'  => [ $selector => $prop . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
	}

	/** Fluid font size, clamp( min, vw, max ): three sliders; the vw one writes the rule. */
	protected function fx_fluid_size( $id, $selector, $min, $vw, $max ) {
		$this->fx_slider( $id . '_min', 'Size: Smallest', [], $min, 80, [ 'range' => [ 'px' => [ 'min' => 8, 'max' => 80 ] ] ] );
		$this->add_control( $id . '_vw', [
			'label'       => 'Size: Screen Share (vw)',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'vw' ],
			'range'       => [ 'vw' => [ 'min' => 0.5, 'max' => 10, 'step' => 0.1 ] ],
			'default'     => [ 'size' => $vw, 'unit' => 'vw' ],
			'description' => 'The text grows with the screen between the smallest and largest size.',
			'selectors'   => [ $selector => 'font-size: clamp({{' . $id . '_min.SIZE}}{{' . $id . '_min.UNIT}}, {{SIZE}}{{UNIT}}, {{' . $id . '_max.SIZE}}{{' . $id . '_max.UNIT}});' ],
		] );
		$this->fx_slider( $id . '_max', 'Size: Largest', [], $max, 120, [ 'range' => [ 'px' => [ 'min' => 8, 'max' => 120 ] ] ] );
	}

	/** Hidden kit controls whose defaults still write (ratio, quick view template, kit title lines). */
	protected function fx_hide_kit_controls() {
		foreach ( [ 'image_ratio', 'quickview_template', 'title_lines' ] as $id ) {
			$this->controls[ $id ]['type'] = Controls::HIDDEN;
			unset( $this->controls[ $id ]['condition'] );
		}
	}

	/**
	 * Icon stack (wishlist / quick view) over the photo: $o wrap (class), top, right, gap, size,
	 * glyph, radius ([size, unit]), color, bg, color_hover, bg_hover, [border [style, width, color],
	 * border_hover], [shadow css], wish (active colour), [wish_bg], [tip_bg, tip_color].
	 */
	protected function fx_icon_controls( $c, array $o ) {
		$wrap = $c . ' .' . $o['wrap'];
		$icon = $wrap . ' .shelfgrid-kc__icon';
		$on   = $icon . ':hover, ' . $icon . ':focus';
		$this->fx_section( 'section_icons_style', 'Icons', [ 'show_wishlist', 'show_quickview' ] );
		$this->fx_slider( 'icons_top', 'Top', [ $wrap => 'top: {{SIZE}}{{UNIT}};' ], $o['top'], 40 );
		$this->fx_slider( 'icons_right', 'Right', [ $wrap => 'right: {{SIZE}}{{UNIT}};' ], $o['right'], 40 );
		$this->fx_slider( 'icons_gap', 'Gap', [ $wrap => 'gap: {{SIZE}}{{UNIT}};' ], $o['gap'], 30 );
		$this->fx_slider( 'icon_size', 'Size', [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], $o['size'], 56, [ 'responsive' => true, 'range' => [ 'px' => [ 'min' => 24, 'max' => 56 ] ] ] );
		$this->fx_slider( 'icon_glyph_size', 'Icon Size', [ $icon . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], $o['glyph'] ?? 18, 28, [ 'range' => [ 'px' => [ 'min' => 10, 'max' => 28 ] ] ] );
		$this->fx_slider( 'icon_radius', 'Radius', [ $icon => 'border-radius: {{SIZE}}{{UNIT}};' ], $o['radius'] ?? [ 'size' => 50, 'unit' => '%' ], 30, [ 'size_units' => [ '%', 'px' ], 'range' => [ '%' => [ 'min' => 0, 'max' => 50 ], 'px' => [ 'min' => 0, 'max' => 30 ] ] ] );
		$this->fx_tabs(
			'icon',
			function () use ( $icon, $o ) {
				$this->fx_color( 'icon_color', 'Icon', [ $icon => 'color: {{VALUE}};' ], $o['color'] );
				$this->fx_color( 'icon_bg', 'Background', [ $icon => 'background: {{VALUE}};' ], $o['bg'] );
				if ( ! empty( $o['border'] ) ) {
					$this->fx_border( 'icon_border', $icon, $o['border'][0], $o['border'][1], $o['border'][2] );
				}
			},
			function () use ( $on, $o ) {
				$this->fx_color( 'icon_color_hover', 'Icon', [ $on => 'color: {{VALUE}};' ], $o['color_hover'] );
				$this->fx_color( 'icon_bg_hover', 'Background', [ $on => 'background: {{VALUE}};' ], $o['bg_hover'] );
				if ( ! empty( $o['border'] ) ) {
					$this->fx_color( 'icon_border_color_hover', 'Border Color', [ $on => 'border-color: {{VALUE}};' ], $o['border_hover'] ?? '' );
				}
			}
		);
		if ( isset( $o['shadow'] ) ) {
			$this->fx_shadow( 'icon_shadow', 'Shadow', $icon, [ 'soft' => [ 'Soft', $o['shadow'] ], 'none' => [ 'None', 'none' ] ], 'soft', [ 'separator' => 'before' ] );
		}
		$this->fx_color(
			'icon_wish_active',
			'Wishlisted Heart',
			[ $wrap . ' .shelfgrid-kc__wish.is-active' => 'color: {{VALUE}};' ],
			$o['wish'],
			[ 'separator' => 'before', 'condition' => [ 'show_wishlist' => 'yes' ] ]
		);
		if ( isset( $o['wish_bg'] ) ) {
			$this->fx_color( 'icon_wish_active_bg', 'Wishlisted Background', [ $wrap . ' .shelfgrid-kc__wish.is-active' => 'background: {{VALUE}};' ], $o['wish_bg'], [ 'condition' => [ 'show_wishlist' => 'yes' ] ] );
		}
		if ( isset( $o['wish_border'] ) ) {
			$this->fx_color( 'icon_wish_active_border', 'Wishlisted Border', [ $wrap . ' .shelfgrid-kc__wish.is-active' => 'border-color: {{VALUE}};' ], $o['wish_border'], [ 'condition' => [ 'show_wishlist' => 'yes' ] ] );
		}
		$tip = $icon . '[data-tip]::after';
		$this->fx_color( 'tip_bg', 'Tooltip Background', [ $tip => 'background: {{VALUE}};' ], $o['tip_bg'] ?? '#111111', [ 'separator' => 'before' ] );
		$this->fx_color( 'tip_color', 'Tooltip Text', [ $tip => 'color: {{VALUE}};' ], $o['tip_color'] ?? '#ffffff' );
		if ( isset( $o['tip_radius'] ) ) {
			$this->fx_slider( 'tip_radius', 'Tooltip Radius', [ $tip => 'border-radius: {{SIZE}}{{UNIT}};' ], $o['tip_radius'], 20 );
		}
		$this->add_part_typography( 'tip_typo', $tip );
		$this->end_controls_section();
	}

	/** Image Height (responsive) and Object Fit, first in the Image section. */
	protected function fx_image_size_controls( $media, $ratio_label, $fit ) {
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'vh' ],
			'range'       => [ 'px' => [ 'min' => 80, 'max' => 600 ], 'vh' => [ 'min' => 10, 'max' => 80 ] ],
			'description' => 'Empty keeps the ' . $ratio_label . ' ratio.',
			'selectors'   => [ $media => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( $fit );
	}

	/** Price: $o typo, color, sale, old, [extra callback( $selector )]. */
	protected function fx_price_controls( $c, array $o ) {
		$p = $c . ' .shelfgrid-kc__price';
		$this->fx_section( 'section_price_style', 'Price' );
		$this->add_part_typography( 'price_typo', $p, $o['typo'] );
		$this->fx_color( 'price_color', 'Price', [ $p => 'color: {{VALUE}};' ], $o['color'] );
		$this->fx_color( 'price_sale_color', 'Sale Price', [ $p . ' ins' => 'color: {{VALUE}};' ], $o['sale'] );
		$this->fx_color( 'price_old_color', 'Old Price', [ $p . ' del' => 'color: {{VALUE}}; font-weight: 400;' ], $o['old'] );
		if ( isset( $o['extra'] ) ) {
			$o['extra']( $p );
		}
		$this->end_controls_section();
	}

	/** Rating (compact "★ 4.8 (24)" or stars): $o typo, color, star, score, [off]. */
	protected function fx_rating_controls( $c, array $o ) {
		$r = $c . ' .shelfgrid-kc__rating';
		$this->fx_section( 'section_rating_style', 'Rating', [ 'show_rating' ] );
		$this->add_part_typography( 'rating_typo', $r, $o['typo'] );
		$this->fx_color( 'rating_star', 'Star', [ $r . ' > svg, ' . $r . ' .shelfgrid-kc__stars-on svg' => 'fill: {{VALUE}};' ], $o['star'] );
		if ( isset( $o['off'] ) ) {
			$this->fx_color( 'rating_star_off', 'Empty Star', [ $r . ' .shelfgrid-kc__stars-off svg' => 'fill: {{VALUE}};' ], $o['off'] );
		}
		$this->fx_color( 'rating_value_color', 'Score', [ $r . ' b' => 'color: {{VALUE}};' ], $o['score'] );
		$this->fx_color( 'rating_color', 'Count', [ $r => 'color: {{VALUE}};' ], $o['color'] );
		$this->end_controls_section();
	}

	/** Style section, shown while any of the Card switches is on (none: always). */
	protected function fx_section( $id, $label, array $switches = [] ) {
		$args = [ 'label' => $label, 'tab' => Controls::TAB_STYLE ];
		if ( 1 === count( $switches ) ) {
			$args['condition'] = [ $switches[0] => 'yes' ];
		} elseif ( $switches ) {
			$args['conditions'] = [
				'relation' => 'or',
				'terms'    => array_map( static fn( $s ) => [ 'name' => $s, 'operator' => '===', 'value' => 'yes' ], $switches ),
			];
		}
		$this->start_controls_section( $id, $args );
	}

	/** Shadow presets (SELECT): $presets = [ key => [ label, css ] ]. */
	protected function fx_shadow( $id, $label, $selector, array $presets, $default, array $args = [] ) {
		$this->add_control( $id, $args + [
			'label'                => $label,
			'type'                 => Controls::SELECT,
			'default'              => $default,
			'options'              => array_map( static fn( $p ) => $p[0], $presets ),
			'selectors_dictionary' => array_map( static fn( $p ) => $p[1], $presets ),
			'selectors'            => [ $selector => 'box-shadow: {{VALUE}};' ],
		] );
	}

	/** Slider (px unless $args says otherwise); 'responsive' => true in $args makes it responsive. */
	protected function fx_slider( $id, $label, array $selectors, $default, $max = 60, array $args = [] ) {
		$responsive = ! empty( $args['responsive'] );
		unset( $args['responsive'] );
		$control = $args + [
			'label'      => $label,
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => $max ] ],
			'default'    => is_array( $default ) ? $default : self::px( $default ),
			'selectors'  => $selectors,
		];
		if ( $responsive ) {
			$this->add_responsive_control( $id, $control );
		} else {
			$this->add_control( $id, $control );
		}
	}

	/** Colour swatches: $o size, ring, [outer] (second ring), more, more_size. */
	protected function fx_swatch_controls( $c, array $o ) {
		$sw = $c . ' .shelfgrid-kc__swatch';
		$this->fx_section( 'section_swatches_style', 'Colour Swatches', [ 'show_swatches' ] );
		$this->fx_slider( 'swatch_size', 'Size', [ $sw => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], $o['size'], 24, [ 'range' => [ 'px' => [ 'min' => 6, 'max' => 24 ] ] ] );
		$this->fx_slider( 'swatch_gap', 'Gap', [ $c . ' .shelfgrid-kc__swatches' => 'gap: {{SIZE}}{{UNIT}};' ], $o['gap'] ?? 5, 20 );
		$this->fx_color( 'swatch_ring', 'Ring', [ $sw => 'box-shadow: ' . $o['ring_tpl'] . ';' ], $o['ring'] );
		$this->add_part_typography( 'swatch_more_typo', $c . ' .shelfgrid-kc__swatch-more', [ 'font_size' => [ 'default' => self::px( $o['more_size'] ?? 12 ) ] ] );
		$this->fx_color( 'swatch_more_color', '"+N" Text', [ $c . ' .shelfgrid-kc__swatch-more' => 'color: {{VALUE}};' ], $o['more'] );
		$this->end_controls_section();
	}

	/** Normal / Hover tabs: two callbacks. */
	protected function fx_tabs( $id, callable $normal, callable $hover ) {
		$this->start_controls_tabs( $id . '_tabs' );
		$this->start_controls_tab( $id . '_tab_normal', [ 'label' => 'Normal' ] );
		$normal();
		$this->end_controls_tab();
		$this->start_controls_tab( $id . '_tab_hover', [ 'label' => 'Hover' ] );
		$hover();
		$this->end_controls_tab();
		$this->end_controls_tabs();
	}

	/** Title Line Clamp (responsive). */
	protected function fx_title_clamp( $selector, $lines = 2 ) {
		$this->add_responsive_control( 'title_clamp', [
			'label'       => 'Line Clamp',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 6, 'step' => 1 ] ],
			'default'     => [ 'size' => $lines, 'unit' => 'px' ],
			'description' => 'Longer titles are cut after this many lines with "…".',
			'selectors'   => [ $selector => '-webkit-line-clamp: {{SIZE}}; line-clamp: {{SIZE}};' ],
		] );
	}

	/** Title: $o typo, color, hover, [lines], [hover_selector]. */
	protected function fx_title_controls( $c, array $o ) {
		$t = $c . ' .shelfgrid-kc__title';
		$this->fx_section( 'section_title_style', 'Title' );
		$this->add_part_typography( 'title_typo', $t, $o['typo'] );
		$this->fx_title_clamp( $t . ' a', $o['lines'] ?? 2 );
		$this->add_hover_colors( 'title', $t . ', ' . $t . ' a', $o['hover_selector'] ?? $t . ' a:hover', $o['color'], $o['hover'] );
		if ( isset( $o['extra'] ) ) {
			$o['extra']( $t );
		}
		$this->end_controls_section();
	}
}
