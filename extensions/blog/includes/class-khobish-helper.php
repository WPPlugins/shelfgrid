<?php
/**
 * Ported from news-element's Khobish_Helper (widgets/block/counter-post-a),
 * trimmed to what the News Element counter block needs. xl_post_format_icon() is
 * intentionally not ported.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID_BLOG;

use SHELFGRID_BC\Block_Base;
use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Khobish_Helper {

	/**
	 * Post title style controls — ported from news-element's
	 * widget-control.php Static_Widget_Control::post_title_style(), which
	 * every widget in that plugin (including counter-post-a) wires in via
	 * do_action( 'newsmag_post_title_style', $this, $prefix, $selector ).
	 * Elementor's do_action/global-controls pattern has no equivalent here,
	 * so this is a plain static method blocks call directly instead.
	 *
	 * Adds a togglable background/padding/border/shadow group, color, hover
	 * color, line-clamp, margin and typography — all scoped to $selector.
	 * Titles print as <h2 class="sgb-title"> (wrapping an <a>
	 * when linked); pass the heading selector. The link inherits its colour
	 * and font (common.css), so every control styles the heading only.
	 *
	 * @param Block_Base $block    Block instance (called from register_controls()).
	 * @param string     $prefix   Control id prefix, e.g. 'st_'.
	 * @param string     $selector Title heading selector, e.g. '.sgb-title'.
	 */
	public static function post_title_style( Block_Base $block, $prefix, $selector ) {

		$block->add_control(
			$prefix . 'nef',
			array(
				'label'     => 'Disable background',
				'type'      => Controls::SWITCHER,
				'default'   => 'yes',
				'selectors' => array( '{{WRAPPER}} ' . $selector => 'padding: 0; border-color: transparent; box-shadow: none;' ),
			)
		);

		$block->add_responsive_control(
			$prefix . 'pdx',
			array(
				'label'      => 'Padding',
				'type'       => Controls::DIMENSIONS,
				'condition'  => array( $prefix . 'nef!' => 'yes' ),
				'selectors'  => array( '{{WRAPPER}} ' . $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		// position / z-index: a boxed title pulled up over the photo with a negative top margin (tagDiv Urban Observer)
		// paints above the image, which is a positioned element earlier in the card.
		$block->add_control(
			$prefix . 'bg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'condition' => array( $prefix . 'nef!' => 'yes' ),
				'selectors' => array( '{{WRAPPER}} ' . $selector => 'background: {{VALUE}}; position: relative; z-index: 1;' ),
			)
		);

		$block->add_control(
			$prefix . 'bgh',
			array(
				'label'     => 'Hover background',
				'type'      => Controls::COLOR,
				'condition' => array( $prefix . 'nef!' => 'yes' ),
				'selectors' => array( '{{WRAPPER}} ' . $selector . ':hover' => 'background: {{VALUE}};' ),
			)
		);

		$block->add_responsive_control(
			$prefix . 'brad',
			array(
				'label'      => 'Background radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', '%' ),
				'condition'  => array( $prefix . 'nef!' => 'yes' ),
				'selectors'  => array( '{{WRAPPER}} ' . $selector => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		// Shrink the background to the text and place it (works in block and flex captions).
		$fit = 'width: fit-content; max-width: 100%;';
		$block->add_control(
			$prefix . 'fit',
			array(
				'label'                => 'Fit background to text',
				'type'                 => Controls::SELECT,
				'options'              => array(
					''       => 'Off (full width)',
					'left'   => 'Fit, left',
					'center' => 'Fit, centred',
					'right'  => 'Fit, right',
				),
				'condition'            => array( $prefix . 'nef!' => 'yes' ),
				'selectors_dictionary' => array(
					'left'   => $fit . ' margin-left: 0; margin-right: auto;',
					'center' => $fit . ' margin-left: auto; margin-right: auto;',
					'right'  => $fit . ' margin-left: auto; margin-right: 0;',
				),
				'selectors'            => array( '{{WRAPPER}} ' . $selector => '{{VALUE}}' ),
			)
		);

		$block->add_control(
			$prefix . 'bkl',
			array(
				'label'     => 'Border color',
				'type'      => Controls::COLOR,
				'condition' => array( $prefix . 'nef!' => 'yes' ),
				'selectors' => array( '{{WRAPPER}} ' . $selector => 'border: 1px solid {{VALUE}};' ),
			)
		);

		$block->add_control(
			$prefix . 'bxd',
			array(
				'label'     => 'Box shadow color',
				'type'      => Controls::COLOR,
				'condition' => array( $prefix . 'nef!' => 'yes' ),
				'selectors' => array( '{{WRAPPER}} ' . $selector => 'box-shadow: 0 3px 0 {{VALUE}};' ),
			)
		);

		// A band behind each line of the title text (on the inline link), unlike
		// Background above, which fills the whole heading box.
		$block->add_control(
			$prefix . 'hlbg',
			array(
				'label'       => 'Line highlight',
				'type'        => Controls::COLOR,
				'description' => 'A background band behind each line of the title.',
				'selectors'   => array( '{{WRAPPER}} ' . $selector . ' a' => 'background: {{VALUE}}; padding: 0 0.25em; -webkit-box-decoration-break: clone; box-decoration-break: clone;' ),
			)
		);

		$block->add_responsive_control(
			$prefix . 'clr',
			array(
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} ' . $selector => 'color: {{VALUE}};' ),
			)
		);

		$block->add_responsive_control(
			$prefix . 'hclr',
			array(
				'label'     => 'Hover color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} ' . $selector . ':hover, {{WRAPPER}} ' . $selector . ':hover a' => 'color: {{VALUE}};' ),
			)
		);

		$block->add_responsive_control(
			$prefix . 'klmp',
			array(
				'label'     => 'Line clamp',
				'type'      => Controls::SLIDER,
				'condition' => array( $prefix . 'nef' => 'yes' ),
				'selectors' => array( '{{WRAPPER}} ' . $selector => '-webkit-line-clamp: {{SIZE}};' ),
			)
		);

		$block->add_responsive_control(
			$prefix . 'mrg',
			array(
				'label'     => 'Margin',
				'type'      => Controls::DIMENSIONS,
				'selectors' => array( '{{WRAPPER}} ' . $selector => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$block->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => $prefix . 'typ',
				'label'    => 'Typography',
				'selector' => '{{WRAPPER}} ' . $selector,
			)
		);

		// Pre title (Global Kit → Extension → Pre Title): the short line printed before the title
		// text takes the post's category colour; these two change that for this block. They only
		// set custom properties that assets/css/common.css reads on .sgb-pretitle.
		$block->add_control(
			$prefix . 'ptclr',
			array(
				'label'       => 'Pre title color',
				'type'        => Controls::COLOR,
				'separator'   => 'before',
				'description' => 'Empty = the color of the post\'s first category. Needs the Pre Title extension.',
				'selectors'   => array( '{{WRAPPER}} ' . $selector . ' .sgb-pretitle' => '--sgb-pt-clr: {{VALUE}};' ),
			)
		);

		$block->add_control(
			$prefix . 'ptlt',
			array(
				'label'       => 'Pre title: lighten',
				'type'        => Controls::SLIDER,
				'size_units'  => array( '%' ),
				'range'       => array( '%' => array( 'min' => 0, 'max' => 100 ) ),
				'description' => 'Mixes white into the pre title color, for titles on a dark background.',
				'selectors'   => array( '{{WRAPPER}} ' . $selector . ' .sgb-pretitle' => '--sgb-pt-light: {{SIZE}}%;' ),
			)
		);
	}

	/**
	 * Category badge ("cat_bg" post meta) style controls — ported from
	 * news-element's Static_Widget_Control::post_cat_bg_style(), wired in
	 * there via do_action( 'newsmag_post_cat_bg_style', $this, $prefix ) and
	 * hardcoded to the '.cat-bg' selector. Here the selector is passed in
	 * instead, so it can target the inline badge (e.g. '.excerpt-wrap
	 * .cat-bg') separately from a thumbnail overlay badge on the same block.
	 *
	 * @param Block_Base $block    Block instance (called from register_controls()).
	 * @param string     $selector Badge selector, e.g. '.excerpt-wrap .cat-bg'.
	 */
	public static function category_style( Block_Base $block, $selector ) {

		$block->add_responsive_control(
			'cat_bg_radius',
			array(
				'label'     => 'Border radius',
				'type'      => Controls::SLIDER,
				'selectors' => array( '{{WRAPPER}} ' . $selector => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$block->add_responsive_control(
			'cat_bg_padding',
			array(
				'label'      => 'Padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} ' . $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		// Replaces common.css's 8px gap under the inline badge (0 = title right under the category).
		$block->add_responsive_control(
			'cat_bg_margin',
			array(
				'label'      => 'Margin',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} ' . $selector => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$block->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'cat_bg_typ',
				'label'    => 'Typography',
				'selector' => '{{WRAPPER}} ' . $selector,
			)
		);

		$block->add_control(
			'cat_bg_color',
			array(
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} ' . $selector => 'color: {{VALUE}};' ),
			)
		);

		$block->add_responsive_control(
			'cat_bg_bg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				// !important: overrides the shared common.css default (var(--shelfgrid-color-primary)).
				'selectors' => array( '{{WRAPPER}} ' . $selector => 'background: {{VALUE}} !important;' ),
			)
		);

		$block->add_control(
			'cat_bg_border_color',
			array(
				'label'     => 'Border color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} ' . $selector => 'border: 1px solid {{VALUE}};' ),
			)
		);

		// A post in several categories gets one badge each; this keeps only the first (one badge per card),
		// the badges laid over the image (.khboverlaythumb .catbg-wrap) included.
		$block->add_control(
			'cat_bg_one',
			array(
				'label'     => 'First category only',
				'type'      => Controls::SWITCHER,
				'selectors' => array( '{{WRAPPER}} ' . $selector . ' ~ .cat-bg, {{WRAPPER}} .catbg-wrap .cat-bg ~ .cat-bg' => 'display: none;' ),
			)
		);

		// Square marker before the name ("■ LIFESTYLE" labels; Journal news front page, 2026-10-31). Opt-in.
		$block->add_control(
			'cat_bg_mark',
			array(
				'label'     => 'Marker',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} ' . $selector . '::before' => 'content: ""; display: inline-block; vertical-align: 0.06em; width: var(--cat-mark, 8px); height: var(--cat-mark, 8px); margin-right: var(--cat-mark-gap, 8px); background: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'cat_bg_mark_sz',
			array(
				'label'      => 'Marker size',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'condition'  => array( 'cat_bg_mark!' => '' ),
				'selectors'  => array( '{{WRAPPER}} ' . $selector => '--cat-mark: {{SIZE}}{{UNIT}};' ),
			)
		);
	}

	/**
	 * Post meta style controls — ported from news-element's
	 * Static_Widget_Control::post_meta_style(). Targets the shared .sgb-meta
	 * items (category / author links, date, reading time, views, comments):
	 * text colour, link colour, spacing and typography, plus a "light"
	 * colour pair scoped to $alt for meta sitting on a dark background.
	 *
	 * @param Block_Base $block Block instance (called from register_controls()).
	 * @param string     $alt   Optional wrapper selector of the light variant, e.g. '.light-meta'.
	 */
	public static function post_meta_style( Block_Base $block, $alt = '' ) {

		$block->add_responsive_control(
			'pmkl',
			array(
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-meta' => 'color: {{VALUE}};' ),
			)
		);

		$block->add_responsive_control(
			'pmkll',
			array(
				'label'     => 'Link color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-meta a' => 'color: {{VALUE}};' ),
			)
		);

		$block->add_responsive_control(
			'pmsepclr',
			array(
				'label'     => 'Separator color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-separator' => 'color: {{VALUE}};' ),
			)
		);

		$block->add_responsive_control(
			'mtsp',
			array(
				'label'      => 'Meta spacing',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .sgb-meta' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		// Photo printed by the "Author with avatar" meta item.
		$block->add_responsive_control(
			'pm_avsz',
			array(
				'label'      => 'Avatar size',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 64 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-meta .sgb-avatar' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);

		// The "Short line" meta item.
		$block->add_control(
			'pm_line_clr',
			array(
				'label'     => 'Short line color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-line::before' => 'background: {{VALUE}};' ),
			)
		);

		$block->add_responsive_control(
			'pm_line_w',
			array(
				'label'      => 'Short line width',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'min' => 10, 'max' => 200 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-line::before' => 'width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$block->add_responsive_control(
			'pm_line_sp',
			array(
				'label'      => 'Short line spacing',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px' ),
				'selectors'  => array( '{{WRAPPER}} .sgb-line' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		if ( $alt ) {

			$block->add_responsive_control(
				'pm1clr',
				array(
					'label'     => 'Light color',
					'type'      => Controls::COLOR,
					'selectors' => array( '{{WRAPPER}} ' . $alt . ' .sgb-meta' => 'color: {{VALUE}};' ),
				)
			);

			$block->add_responsive_control(
				'pm1lclr',
				array(
					'label'     => 'Light link color',
					'type'      => Controls::COLOR,
					'selectors' => array( '{{WRAPPER}} ' . $alt . ' .sgb-meta a' => 'color: {{VALUE}};' ),
				)
			);

			$block->add_responsive_control(
				'pm1sepclr',
				array(
					'label'     => 'Light separator color',
					'type'      => Controls::COLOR,
					'selectors' => array( '{{WRAPPER}} ' . $alt . ' .sgb-separator' => 'color: {{VALUE}};' ),
				)
			);
		}

		// The separator sits beside the meta spans, not inside them, so it
		// shares their typography; otherwise it falls back to the theme font.
		$block->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'pm1typ',
				'label'    => 'Typography',
				'selector' => '{{WRAPPER}} .sgb-meta, {{WRAPPER}} .sgb-separator',
			)
		);

		$block->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'pmlktyp',
				'label'    => 'Link typography',
				'selector' => '{{WRAPPER}} .sgb-meta a',
			)
		);
	}

	/**
	 * Excerpt style controls — ported from news-element's excerpt style
	 * (typography, colour, padding), targeting the .sgb-excerpt block that
	 * ae_build_postmeta() prints, plus a light colour scoped to $light for
	 * excerpts sitting on a dark background.
	 *
	 * @param Block_Base $block Block instance (called from register_controls()).
	 * @param string     $light Optional wrapper selector of the light variant, e.g. '.light-meta'.
	 */
	public static function post_excerpt_style( Block_Base $block, $light = '' ) {

		$block->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'exc_typo',
				'label'    => 'Typography',
				'selector' => '{{WRAPPER}} .sgb-excerpt',
			)
		);

		$block->add_control(
			'exc_clr',
			array(
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-excerpt' => 'color: {{VALUE}};' ),
			)
		);

		if ( $light ) {
			$block->add_control(
				'excl_clr',
				array(
					'label'     => 'Light color',
					'type'      => Controls::COLOR,
					'selectors' => array( '{{WRAPPER}} ' . $light . ' .sgb-excerpt' => 'color: {{VALUE}};' ),
				)
			);
		}

		$block->add_responsive_control(
			'exc_pd',
			array(
				'label'      => 'Padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .sgb-excerpt' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
	}

	/**
	 * Thumbnail style controls: width, height and border radius of the
	 * .ft-thumbwrap image box — flat in the section, no popover. The default
	 * prefix keeps Counter Post A's original thumb_image_* ids; pass another
	 * prefix to add it more than once (e.g. Big / Small tabs).
	 *
	 * @param Block_Base $block    Block instance (called from register_controls()).
	 * @param string     $selector Thumbnail box selector.
	 * @param string     $prefix   Control id prefix.
	 * @param array      $skip     Parts to leave out: 'width', 'height' or 'radius'.
	 */
	public static function thumb_style( Block_Base $block, $selector = '.ft-thumbwrap', $prefix = 'thumb_image_', array $skip = array() ) {

		$sel = '{{WRAPPER}} ' . $selector;

		if ( ! in_array( 'width', $skip, true ) ) {
			$block->add_responsive_control(
				$prefix . 'width',
				array(
					'label'      => 'Width',
					'type'       => Controls::SLIDER,
					'size_units' => array( 'px', '%' ),
					'range'      => array(
						'px' => array(
							'min' => 20,
							'max' => 600,
						),
						'%'  => array(
							'min' => 5,
							'max' => 100,
						),
					),
					'selectors'  => array( $sel => 'flex: 0 0 auto; width: {{SIZE}}{{UNIT}};' ),
				)
			);
		}

		$block->add_responsive_control(
			$prefix . 'height',
			array(
				'label'      => 'Height',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', '%', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 20,
						'max' => 800,
					),
					'%'  => array(
						'min' => 5,
						'max' => 100,
					),
				),
				'selectors'  => array( $sel => 'height: {{SIZE}}{{UNIT}}; aspect-ratio: auto;' ),
			)
		);

		$block->add_responsive_control(
			$prefix . 'radius',
			array(
				'label'      => 'Border radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 100,
					),
					'%'  => array(
						'min' => 0,
						'max' => 50,
					),
				),
				'selectors'  => array( $sel => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
	}

	/**
	 * Caption position for captions laid over the image (.abs-excerpt and the
	 * like): along the bottom (default), at the top, or split: the title pinned
	 * to the top and the rest of the caption (badge, excerpt, byline) along the
	 * bottom. The meta items are siblings of the title (ae_build_postmeta), so
	 * "split" lays them out as wrapping flex lines packed at the bottom (title,
	 * excerpt and other blocks full width) and lifts the title out of the flow.
	 *
	 * @param Block_Base $block    Block instance (called from register_controls()).
	 * @param string     $id       Control id; "{$id}_t" holds the split title rule.
	 * @param string     $selector Caption (.excerpt-wrap) selector.
	 * @param array      $args     Extra control args (condition…).
	 */
	public static function caption_place_control( Block_Base $block, $id, $selector, array $args = array() ) {

		$sel = '{{WRAPPER}} ' . $selector;

		$block->add_control(
			$id,
			array_merge(
				array(
					'label'                => 'Caption position',
					'type'                 => Controls::SELECT,
					'options'              => array(
						''      => 'Bottom',
						'top'   => 'Top',
						'split' => 'Title at the top, the rest at the bottom',
						'middle' => 'Centred in the middle',
					),
					'selectors_dictionary' => array(
						'top'   => 'top: 0; bottom: auto;',
						'split' => 'top: 0; bottom: 0; display: flex; flex-wrap: wrap; align-content: flex-end; align-items: center;',
						'middle' => 'top: 0; bottom: 0; display: flex; flex-wrap: wrap; align-content: center; align-items: center; justify-content: center; text-align: center;',
					),
					'selectors'            => array(
						$sel => '{{VALUE}}',
						$sel . ' > :is(h1, h2, h3, h4, h5, h6, p, div)' => 'flex: 0 0 100%;',
					),
				),
				$args
			)
		);

		// Split: the title sits at the top of the caption box, inside its padding.
		$block->add_control(
			$id . '_t',
			array(
				'type'      => Controls::HIDDEN,
				'default'   => 'yes',
				'condition' => array_merge( $args['condition'] ?? array(), array( $id => 'split' ) ),
				'selectors' => array( $sel . ' > .sgb-title' => 'position: absolute; top: 0; right: 0; left: 0; padding: inherit; padding-bottom: 0;' ),
			)
		);
	}

	/**
	 * Category overlay badge style controls (the .cat-bg links printed by
	 * khobish_single_category_bg() on the thumbnail): text colour,
	 * background, padding, radius and typography — flat in the section, no
	 * popover.
	 *
	 * @param Block_Base $block    Block instance (called from register_controls()).
	 * @param string     $selector Badge selector.
	 */
	public static function category_overlay_style( Block_Base $block, $selector = '.khboverlaythumb .cat-bg' ) {

		$sel = '{{WRAPPER}} ' . $selector;

		$block->add_control(
			'catbg_color',
			array(
				'label'     => 'Text color',
				'type'      => Controls::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( $sel => 'color: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'catbg_bg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'default'   => 'global:primary',
				'selectors' => array( $sel => 'background-color: {{VALUE}};' ),
			)
		);

		$block->add_responsive_control(
			'catbg_padding',
			array(
				'label'      => 'Padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $sel => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$block->add_responsive_control(
			'catbg_radius',
			array(
				'label'      => 'Border radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( $sel => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$block->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'catbg_typography',
				'label'    => 'Typography',
				'selector' => $sel,
			)
		);

		// Corner of the image the badge sits in; assets/css/common.css puts it top left.
		$off = 'var(--sgb-ovc-off, 12px)';
		$block->add_responsive_control(
			'catbg_pos',
			array(
				'label'                => 'Position',
				'type'                 => Controls::SELECT,
				'options'              => array(
					''   => 'Default',
					'tl' => 'Top left',
					'tc' => 'Top centre',
					'tr' => 'Top right',
					'bl' => 'Bottom left',
					'bc' => 'Bottom centre',
					'br' => 'Bottom right',
				),
				'selectors_dictionary' => array(
					'tl' => "top: $off; left: $off; right: auto; bottom: auto;",
					'tc' => "top: $off; left: 50%; right: auto; bottom: auto; transform: translateX(-50%);",
					'tr' => "top: $off; right: $off; left: auto; bottom: auto;",
					'bl' => "bottom: $off; left: $off; top: auto; right: auto;",
					'bc' => "bottom: $off; left: 50%; right: auto; top: auto; transform: translateX(-50%);",
					'br' => "bottom: $off; right: $off; top: auto; left: auto;",
				),
				'selectors'            => array( '{{WRAPPER}} .khboverlaythumb' => '{{VALUE}}' ),
			)
		);

		$block->add_responsive_control(
			'catbg_off',
			array(
				'label'       => 'Distance from the edges',
				'type'        => Controls::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'description' => 'Applies when a Position is picked.',
				'selectors'   => array( '{{WRAPPER}} .khboverlaythumb' => '--sgb-ovc-off: {{SIZE}}{{UNIT}};' ),
			)
		);
	}

	/**
	 * Filter tab bar content extras (Filter tabs section of every grid block): a
	 * title at the start of the tab row, and the tabs folded into one dropdown
	 * labelled with the active term (tagDiv's "GLOBAL NEWS ——— All ▾" header).
	 * The line between the title and the tabs is Style → Filter tabs → Middle line.
	 *
	 * @param Block_Base $block Block instance (called from register_controls()).
	 */
	public static function filter_bar_controls( Block_Base $block ) {

		$block->add_control(
			'bar_title',
			array(
				'label'       => 'Title in the tab row',
				'type'        => Controls::TEXT,
				'description' => 'Printed before the tabs, on the same row. Shows without tabs too.',
			)
		);

		$block->add_control(
			'bar_tag',
			array(
				'label'     => 'Title tag',
				'type'      => Controls::SELECT,
				'default'   => 'h3',
				'options'   => array(
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
					'div' => 'div',
				),
				'condition' => array( 'bar_title!' => '' ),
			)
		);

		$block->add_control(
			'tabs_dd',
			array(
				'label'       => 'Tabs as a dropdown',
				'type'        => Controls::SWITCHER,
				'description' => 'Every tab goes into one dropdown; its toggle shows the active term.',
				'condition'   => array( 'show_tabs' => 'yes' ),
			)
		);

		// A link at the end of the row (tagDiv Downtown's black "VIEW ALL" box). Styled under
		// Style → Filter tabs → View-all link.
		$block->add_control(
			'bar_more',
			array(
				'label'       => 'View-all link text',
				'type'        => Controls::TEXT,
				'description' => 'A link at the end of the tab row, e.g. "View all". Leave empty for none.',
			)
		);

		$block->add_control(
			'bar_more_link',
			array(
				'label'     => 'View-all link',
				'type'      => Controls::URL,
				'condition' => array( 'bar_more!' => '' ),
			)
		);
	}

	/**
	 * Filter tab bar style controls: alignment, space below, bottom line, gap,
	 * tab padding/radius, Normal and Active colours, typography. Tabs are
	 * a.sgb-grid-tab (also cloned into the "More" dropdown); the "More"
	 * toggle is styled like a tab and counts as active while open.
	 *
	 * @param Block_Base $block Block instance (called from register_controls()).
	 * @param string     $wrap  Filter bar selector.
	 */
	public static function post_filter_style( Block_Base $block, $wrap = '.sgb-grid-filter' ) {

		$w      = '{{WRAPPER}} ' . $wrap;
		$tabs   = $w . ' a.sgb-grid-tab, ' . $w . ' .sgb-grid-more-toggle';
		$active = $w . ' a.sgb-grid-tab:hover, ' . $w . ' a.sgb-grid-tab.active, ' . $w . ' .sgb-grid-more.open .sgb-grid-more-toggle';

		$block->add_responsive_control(
			'tabs_align',
			array(
				'label'     => 'Alignment',
				'type'      => Controls::CHOOSE,
				'inline'    => true,
				'options'   => array(
					'flex-start' => array(
						'title' => 'Left',
						'icon'  => 'align-left',
					),
					'center'     => array(
						'title' => 'Center',
						'icon'  => 'align-center',
					),
					'flex-end'   => array(
						'title' => 'Right',
						'icon'  => 'align-right',
					),
				),
				'selectors' => array( $w . ' .rightpart' => 'justify-content: {{VALUE}};' ),
			)
		);

		// A heading sharing the tab row (Section Heading above the block, block pulled up with a
		// negative top margin): the tabs and the "More" overflow stay clear of its text.
		$block->add_responsive_control(
			'tabs_inset',
			array(
				'label'       => 'Space before tabs',
				'type'        => Controls::SLIDER,
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 400 ) ),
				'description' => 'Keeps the tabs clear of a heading on the same row; tabs that no longer fit move into "More".',
				'selectors'   => array( $w . ' .rightpart' => 'padding-left: {{SIZE}}{{UNIT}}; box-sizing: border-box;' ),
			)
		);

		// A title row wider than the posts: with a sidebar column beside the block, about 150 % runs the
		// title and tabs across both columns (the sidebar then starts below the row).
		$block->add_responsive_control(
			'bar_w',
			array(
				'label'       => 'Header width',
				'type'        => Controls::SLIDER,
				'size_units'  => array( '%', 'px' ),
				'range'       => array(
					'%'  => array( 'min' => 50, 'max' => 200 ),
					'px' => array( 'min' => 200, 'max' => 2000 ),
				),
				'description' => 'Wider than the block to run the title and tabs over a column beside it.',
				'selectors'   => array( $w => 'width: {{SIZE}}{{UNIT}}; max-width: none;' ),
			)
		);

		// Narrow screens: the title on its own line and the tabs under it (Alignment places them).
		$block->add_responsive_control(
			'bar_dir',
			array(
				'label'                => 'Tabs position',
				'type'                 => Controls::CHOOSE,
				'options'              => array(
					'row'    => array(
						'title' => 'Beside the title',
						'icon'  => 'arrow-right',
					),
					'column' => array(
						'title' => 'Under the title',
						'icon'  => 'arrow-down',
					),
				),
				'selectors_dictionary' => array(
					'row'    => 'row; align-items: center; row-gap: 0',
					'column' => 'column; align-items: stretch; row-gap: 16px',
				),
				'selectors'            => array( $w . '.has-title' => 'flex-direction: {{VALUE}};' ),
			)
		);

		$block->add_responsive_control(
			'tabs_spacing',
			array(
				'label'      => 'Space below',
				'type'       => Controls::SLIDER,
				'default'    => array( 'size' => 24 ),
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $w => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);

		$block->add_control(
			'tabs_line',
			array(
				'label'     => 'Bottom line',
				'type'      => Controls::COLOR,
				'selectors' => array( $w => 'border-bottom: 2px solid {{VALUE}}; padding-bottom: 8px;' ),
			)
		);

		// Registered after Bottom line so they override its 2px / 8px in the same rule. Space 0 puts the
		// tabs on the line, so an Active → Underline sits on it (tab bar with an underlined active tab).
		$block->add_control(
			'tabs_line_w',
			array(
				'label'     => 'Bottom line thickness',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 1, 'max' => 10 ) ),
				'condition' => array( 'tabs_line!' => '' ),
				'selectors' => array( $w => 'border-bottom-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$block->add_control(
			'tabs_line_pd',
			array(
				'label'     => 'Space above line',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'condition' => array( 'tabs_line!' => '' ),
				'selectors' => array( $w => 'padding-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);

		$block->add_responsive_control(
			'tab_gap',
			array(
				'label'      => 'Gap between tabs',
				'type'       => Controls::SLIDER,
				'default'    => array( 'size' => 6 ),
				'size_units' => array( 'px', 'em' ),
				// The row gap also spaces the "More" toggle from the last tab.
				'selectors'  => array( $w . ' .sgb-grid-tabs' => 'gap: {{SIZE}}{{UNIT}};', $w . ' .rightpart' => 'column-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$block->add_responsive_control(
			'tab_padding',
			array(
				'label'      => 'Tab padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $tabs => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$block->add_responsive_control(
			'tab_radius',
			array(
				'label'      => 'Tab radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( $tabs => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		// Outlined tabs (2026-10-29, opt-in): a border round every tab, e.g. Newsfy's red outlined pills.
		$block->add_control(
			'tab_bdr',
			array(
				'label'     => 'Tab border',
				'type'      => Controls::COLOR,
				'selectors' => array( $tabs => 'border: 1px solid {{VALUE}};' ),
			)
		);

		$block->add_control(
			'tab_bdr_w',
			array(
				'label'     => 'Tab border width',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 1, 'max' => 6 ) ),
				'condition' => array( 'tab_bdr!' => '' ),
				'selectors' => array( $tabs => 'border-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$block->start_controls_tabs( 'tab_states' );

		$block->start_controls_tab( 'tab_state_normal', array( 'label' => 'Normal' ) );

		$block->add_control(
			'tab_color',
			array(
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'selectors' => array( $tabs => 'color: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'tab_bg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'selectors' => array( $tabs => 'background: {{VALUE}};' ),
			)
		);

		$block->end_controls_tab();

		$block->start_controls_tab( 'tab_state_active', array( 'label' => 'Active' ) );

		$block->add_control(
			'tab_active_color',
			array(
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( $active => 'color: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'tab_active_bg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'default'   => 'global:primary',
				'selectors' => array( $active => 'background: {{VALUE}};' ),
			)
		);

		// Underline on the active tab (2026-10-30, opt-in): an inset shadow, so the tab keeps its size.
		$block->add_control(
			'tab_aline',
			array(
				'label'     => 'Underline',
				'type'      => Controls::COLOR,
				'selectors' => array( $active => 'box-shadow: inset 0 calc(-1 * var(--sgb-tab-aline, 2px)) 0 {{VALUE}};' ),
			)
		);

		$block->add_control(
			'tab_aline_w',
			array(
				'label'     => 'Underline thickness',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 1, 'max' => 6 ) ),
				'condition' => array( 'tab_aline!' => '' ),
				'selectors' => array( $active => '--sgb-tab-aline: {{SIZE}}{{UNIT}};' ),
			)
		);

		$block->end_controls_tab();

		$block->end_controls_tabs();

		$block->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'tab_typography',
				'label'    => 'Typography',
				'selector' => $tabs,
			)
		);

		// Dropdown list (2026-11-02, opt-in): the box that opens under "More ▾" or the
		// "All ▾" dropdown (Content → Filter tabs → All tabs in one dropdown), and its
		// links. Unset, the list keeps common.css's white rounded box with a shadow and the
		// tab styles above; the link selectors carry one class more than the tab ones.
		$list  = $w . ' .sgb-grid-more-list';
		$litem = $list . ' a.sgb-grid-tab';
		$lact  = $litem . ':hover, ' . $litem . '.active';

		$block->add_control(
			'ddl_hd',
			array(
				'label' => 'Dropdown list',
				'type'  => Controls::HEADING,
			)
		);

		$block->add_control(
			'ddl_bg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'selectors' => array( $list => 'background: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'ddl_bdr',
			array(
				'label'     => 'Border color',
				'type'      => Controls::COLOR,
				'selectors' => array( $list => 'border: 1px solid {{VALUE}};' ),
			)
		);

		$block->add_control(
			'ddl_flat',
			array(
				'label'     => 'No shadow',
				'type'      => Controls::SWITCHER,
				'selectors' => array( $list => 'box-shadow: none;' ),
			)
		);

		$block->add_control(
			'ddl_rad',
			array(
				'label'      => 'Border radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 20 ) ),
				'selectors'  => array( $list => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$block->add_control(
			'ddl_pd',
			array(
				'label'      => 'Padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px' ),
				'selectors'  => array( $list => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$block->add_control(
			'ddl_minw',
			array(
				'label'      => 'Min width',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 320 ) ),
				'selectors'  => array( $list => 'min-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$block->add_control(
			'ddl_top',
			array(
				'label'       => 'Space above',
				'type'        => Controls::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'description' => 'Gap between the toggle and the list (default 6px).',
				'selectors'   => array( $list => 'top: calc(100% + {{SIZE}}{{UNIT}});' ),
			)
		);

		$block->add_control(
			'ddl_align',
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
				'selectors' => array( $litem => 'text-align: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'ddl_ipd',
			array(
				'label'      => 'Link padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px' ),
				'selectors'  => array( $litem => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$block->add_control(
			'ddl_clr',
			array(
				'label'     => 'Link color',
				'type'      => Controls::COLOR,
				'selectors' => array( $litem => 'color: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'ddl_lbg',
			array(
				'label'     => 'Link background',
				'type'      => Controls::COLOR,
				'selectors' => array( $litem => 'background: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'ddl_hclr',
			array(
				'label'     => 'Hover / active color',
				'type'      => Controls::COLOR,
				'selectors' => array( $lact => 'color: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'ddl_hbg',
			array(
				'label'     => 'Hover / active background',
				'type'      => Controls::COLOR,
				'selectors' => array( $lact => 'background: {{VALUE}};' ),
			)
		);

		$block->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'ddl_typo',
				'label'    => 'Typography',
				'selector' => $litem,
			)
		);

		// Title in the tab row (Content → Filter tabs) and the line between it and the tabs.
		$block->add_control(
			'bar_title_hd',
			array(
				'label' => 'Title and middle line',
				'type'  => Controls::HEADING,
			)
		);

		$block->add_control(
			'bar_title_clr',
			array(
				'label'     => 'Title color',
				'type'      => Controls::COLOR,
				'selectors' => array( $w . ' .sgb-grid-title' => 'color: {{VALUE}};' ),
			)
		);

		$block->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'bar_title_typo',
				'label'    => 'Title typography',
				'selector' => $w . ' .sgb-grid-title',
			)
		);

		// Boxed title (2026-10-29, opt-in): a filled label sized to its text, e.g. tagDiv NFT's black
		// "TRENDING NOW" box over the sidebar list.
		$block->add_control(
			'bar_title_bg',
			array(
				'label'     => 'Title background',
				'type'      => Controls::COLOR,
				'selectors' => array( $w . ' .sgb-grid-title' => 'background: {{VALUE}};' ),
			)
		);

		$block->add_responsive_control(
			'bar_title_pd',
			array(
				'label'      => 'Title padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $w . ' .sgb-grid-title' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$block->add_control(
			'bar_line',
			array(
				'label'     => 'Middle line',
				'type'      => Controls::COLOR,
				'selectors' => array( $w . ' .sgb-grid-line' => 'border-top-color: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'bar_line_w',
			array(
				'label'     => 'Middle line thickness',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 1, 'max' => 10 ) ),
				'condition' => array( 'bar_line!' => '' ),
				'selectors' => array( $w . ' .sgb-grid-line' => 'border-top-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$block->add_responsive_control(
			'bar_line_gap',
			array(
				'label'     => 'Space around the line',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				// With no tabs or view-all link after it the line runs to the row's end (common.css :last-child).
				'selectors' => array(
					$w . ' .sgb-grid-line'            => 'margin-left: {{SIZE}}{{UNIT}}; margin-right: {{SIZE}}{{UNIT}};',
					$w . ' .sgb-grid-line:last-child' => 'margin-right: 0;',
				),
			)
		);

		// View-all link at the end of the row (Content → Filter tabs → View-all link text).
		$more  = $w . ' a.sgb-grid-viewall';
		$moreh = $w . ' a.sgb-grid-viewall:hover';

		$block->add_control(
			'bar_more_hd',
			array(
				'label' => 'View-all link',
				'type'  => Controls::HEADING,
			)
		);

		$block->add_control(
			'bar_more_clr',
			array(
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'selectors' => array( $more => 'color: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'bar_more_bg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'selectors' => array( $more => 'background: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'bar_more_hclr',
			array(
				'label'     => 'Hover color',
				'type'      => Controls::COLOR,
				'selectors' => array( $moreh => 'color: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'bar_more_hbg',
			array(
				'label'     => 'Hover background',
				'type'      => Controls::COLOR,
				'selectors' => array( $moreh => 'background: {{VALUE}};' ),
			)
		);

		$block->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'bar_more_typo',
				'label'    => 'Typography',
				'selector' => $more,
			)
		);

		$block->add_responsive_control(
			'bar_more_pd',
			array(
				'label'      => 'Padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $more => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$block->add_control(
			'bar_more_rad',
			array(
				'label'      => 'Border radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( $more => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
	}

	/**
	 * Pagination style controls: alignment, spacing, button padding/radius,
	 * Normal and Hover/Current colours, typography. Covers every pagination
	 * type — prev/next and load-more buttons (links) and paginate_links()
	 * numbers (.page-numbers, the current page being a span).
	 *
	 * @param Block_Base $block Block instance (called from register_controls()).
	 * @param string     $wrap  Pagination container selector.
	 */
	public static function post_pagination_style( Block_Base $block, $wrap = '.sgb-grid-pagination', array $args = array() ) {

		$w       = '{{WRAPPER}} ' . $wrap;
		$buttons = $w . ' a, ' . $w . ' .page-numbers';
		$active  = $w . ' a:hover, ' . $w . ' .page-numbers.current';

		$block->add_responsive_control(
			'pagi_align',
			array(
				'label'     => 'Alignment',
				'type'      => Controls::CHOOSE,
				'inline'    => true,
				'options'   => array(
					'flex-start' => array(
						'title' => 'Left',
						'icon'  => 'align-left',
					),
					'center'     => array(
						'title' => 'Center',
						'icon'  => 'align-center',
					),
					'flex-end'   => array(
						'title' => 'Right',
						'icon'  => 'align-right',
					),
				),
				'selectors' => array( $w => 'justify-content: {{VALUE}};' ),
			)
		);

		$block->add_responsive_control(
			'pagi_spacing',
			array(
				'label'      => 'Space above',
				'type'       => Controls::SLIDER,
				'default'    => array( 'size' => 30 ),
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $w => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$block->add_responsive_control(
			'pagi_padding',
			array(
				'label'      => 'Button padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $buttons => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		// Gap and box size (2026-11-02, opt-in): space between the buttons (common.css 10px) and a
		// fixed button height that is also the minimum width (common.css min-width 36px), so single
		// digits sit in squares and "15" grows sideways, e.g. tagDiv's 33 × 33 page numbers. The box
		// size drops the top / bottom padding; Button padding still sets the sides.
		$block->add_responsive_control(
			'pagi_gap',
			array(
				'label'      => 'Gap',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors'  => array( $w => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$block->add_responsive_control(
			'pagi_box',
			array(
				'label'      => 'Box size',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 20, 'max' => 70 ) ),
				'selectors'  => array( $buttons => 'min-width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; padding-top: 0; padding-bottom: 0;' ),
			)
		);

		$block->add_responsive_control(
			'pagi_radius',
			array(
				'label'      => 'Button radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( $buttons => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		// Arrows (2026-10-29, opt-in): Prev / Next drawn as chevrons of this size instead of the words,
		// e.g. tagDiv's small ‹ › under a list. Colours, padding and hover stay on the controls above / below.
		$arrows = $w . ' .sgb-grid-prev, ' . $w . ' .sgb-grid-next';
		$block->add_control(
			'pagi_arrow',
			array(
				'label'       => 'Prev / Next as arrows',
				'type'        => Controls::SLIDER,
				'range'       => array( 'px' => array( 'min' => 4, 'max' => 24 ) ),
				'description' => 'Chevron size; replaces the Prev / Next words.',
				'selectors'   => array(
					$arrows                                                    => 'font-size: 0; min-width: 0;',
					$w . ' .sgb-grid-prev::before, ' . $w . ' .sgb-grid-next::before' => 'content: ""; width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; border: solid currentColor; border-width: 0 0 1.5px 1.5px;',
					$w . ' .sgb-grid-prev::before'                            => 'transform: translateX(20%) rotate(45deg);',
					$w . ' .sgb-grid-next::before'                            => 'transform: translateX(-20%) rotate(-135deg);',
				),
			)
		);

		if ( ! empty( $args['preset_only'] ) ) {
			// One typography choice: a Global Kit preset, with no custom font fields.
			$vars = '';
			foreach ( \SHELFGRID_BC\Kit::TYPO_PROPS as $prop ) {
				$vars .= $prop . ': var(--shelfgrid-typo-{{VALUE}}-' . $prop . ');';
			}
			$block->add_control(
				'pagi_typo',
				array(
					'label'     => 'Typography',
					'type'      => Controls::GLOBAL_TYPOGRAPHY,
					'default'   => '',
					'selectors' => array( $buttons => $vars ),
				)
			);
			return;
		}

		$block->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'pagi_typography',
				'label'    => 'Typography',
				'selector' => $buttons,
			)
		);

		$block->start_controls_tabs( 'pagi_states' );

		$block->start_controls_tab( 'pagi_state_normal', array( 'label' => 'Normal' ) );

		$block->add_control(
			'pagi_color',
			array(
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( $w . ' a' => 'color: {{VALUE}};' ),
			)
		);

		// The "…" between page numbers (2026-11-02, opt-in): a span, so Color above misses it and it
		// takes the theme's text colour.
		$block->add_control(
			'pagi_dots_clr',
			array(
				'label'     => 'Dots color',
				'type'      => Controls::COLOR,
				'selectors' => array( $w . ' .page-numbers.dots' => 'color: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'pagi_bg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'default'   => 'global:primary',
				'selectors' => array( $w . ' a' => 'background: {{VALUE}};' ),
			)
		);

		// Button border (2026-10-29, opt-in): a 1px outline on the links and page numbers (not the "…").
		$block->add_control(
			'pagi_bdr',
			array(
				'label'     => 'Border color',
				'type'      => Controls::COLOR,
				'selectors' => array( $w . ' a, ' . $w . ' .page-numbers:not(.dots)' => 'border: 1px solid {{VALUE}};' ),
			)
		);

		$block->end_controls_tab();

		$block->start_controls_tab( 'pagi_state_active', array( 'label' => 'Hover / Current' ) );

		$block->add_control(
			'pagi_active_color',
			array(
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'selectors' => array( $active => 'color: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'pagi_active_bg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'default'   => 'global:secondary',
				'selectors' => array( $active => 'background: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'pagi_active_bdr',
			array(
				'label'     => 'Border color',
				'type'      => Controls::COLOR,
				'condition' => array( 'pagi_bdr!' => '' ),
				'selectors' => array( $active => 'border-color: {{VALUE}};' ),
			)
		);

		$block->end_controls_tab();

		$block->end_controls_tabs();

		// Page count (2026-10-29, opt-in, numbered pagination): "Page 2 of 5" at the far end of the row
		// (Grid_Loop::render_pagination() prints it when the switch is on).
		$block->add_control(
			'pagi_count',
			array(
				'label'       => 'Show "Page X of Y"',
				'type'        => Controls::SWITCHER,
				'separator'   => 'before',
				'description' => 'Numbered pagination only.',
				'selectors'   => array( $w . ' .sgb-grid-pages' => 'margin-left: auto;' ),
			)
		);

		$block->add_control(
			'pagi_count_clr',
			array(
				'label'     => 'Page count color',
				'type'      => Controls::COLOR,
				'condition' => array( 'pagi_count' => 'yes' ),
				'selectors' => array( $w . ' .sgb-grid-pages' => 'color: {{VALUE}};' ),
			)
		);

		$block->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'      => 'pagi_count_typo',
				'label'     => 'Page count typography',
				'condition' => array( 'pagi_count' => 'yes' ),
				'selector'  => $w . ' .sgb-grid-pages',
			)
		);
	}

	/**
	 * "Flex list" style controls — ported from news-element's
	 * widget-control.php Static_Widget_Control::flex_thumb_list(), wired in
	 * there via do_action( 'newsmag_flex_list', $this, $prefix, $selector ).
	 * Wrapper background/border/radius/padding, thumb gap, flex direction,
	 * text alignment, (when direction is "column") content-box controls for
	 * the caption, and a hide-overlaythumb switcher — flat in the section.
	 * Thumbnail size lives in thumb_style().
	 *
	 * @param Block_Base $block    Block instance (called from register_controls()).
	 * @param string     $prefix   Control id prefix, e.g. 'big_'.
	 * @param string     $selector Post item selector, e.g. '.bgtitle .post-item'.
	 * @param array      $args {
	 *     @type array $condition      Condition added to every field, e.g. [ 'style!' => 'style_two' ].
	 *     @type array $skip_condition Field suffixes (without prefix) the shared condition
	 *                                 is not applied to, e.g. [ 'cntpd' ].
	 * }
	 */
	public static function flex_thumb_list_style( Block_Base $block, $prefix, $selector, array $args = array() ) {

		$args = array_merge(
			array(
				'condition'      => array(),
				'skip_condition' => array(),
			),
			$args
		);
		$sel  = '{{WRAPPER}} ' . $selector;

		$skip = array_map(
			function ( $suffix ) use ( $prefix ) {
				return $prefix . $suffix;
			},
			$args['skip_condition']
		);

		// Adds a field with the shared condition applied (unless skipped).
		$add = function ( $responsive, $id, array $def ) use ( $block, $args, $skip ) {
			if ( $args['condition'] && ! in_array( $id, $skip, true ) ) {
				$def['condition'] = array_merge( $args['condition'], $def['condition'] ?? array() );
			}
			if ( $responsive ) {
				$block->add_responsive_control( $id, $def );
			} else {
				$block->add_control( $id, $def );
			}
		};

		$column = array( $prefix . 'blk' => 'column' );

		$add(
			true,
			$prefix . 'bg',
			array(
				'label'     => 'Wrapper background',
				'type'      => Controls::COLOR,
				'selectors' => array( $sel => 'background: {{VALUE}};' ),
			)
		);

		$add(
			true,
			$prefix . 'bdk',
			array(
				'label'     => 'Wrapper border',
				'type'      => Controls::COLOR,
				'selectors' => array( $sel => 'border: 1px solid {{VALUE}};' ),
			)
		);

		$add(
			true,
			$prefix . 'bwd6',
			array(
				'label'     => 'Border width',
				'type'      => Controls::DIMENSIONS,
				'selectors' => array( $sel => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$add(
			true,
			$prefix . 'br',
			array(
				'label'     => 'Wrapper border radius',
				'type'      => Controls::SLIDER,
				'selectors' => array( $sel => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$add(
			true,
			$prefix . 'pd',
			array(
				'label'     => 'Wrapper padding',
				'type'      => Controls::SLIDER,
				'selectors' => array( $sel => 'padding: {{SIZE}}{{UNIT}};' ),
			)
		);

		$add(
			true,
			$prefix . 'gpu',
			array(
				'label'     => 'Thumb gap',
				'type'      => Controls::SLIDER,
				'selectors' => array( $sel => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$add(
			true,
			$prefix . 'blk',
			array(
				'label'     => 'Flex direction',
				'type'      => Controls::CHOOSE,
				'inline'    => true,
				'toggle'    => false,
				'options'   => array(
					'column'      => array(
						'title' => 'Column',
						'icon'  => 'align-top',
					),
					'row'         => array(
						'title' => 'Row',
						'icon'  => 'align-left',
					),
					'row-reverse' => array(
						'title' => 'Row reverse',
						'icon'  => 'align-right',
					),
					// Text above the image (2026-10-29; tagDiv Reel News' big title over a wide image).
					'column-reverse' => array(
						'title' => 'Column reverse (text above image)',
						'icon'  => 'align-bottom',
					),
				),
				// Stacked: stretch the thumbnail to the card width; centred it shrinks to the image's own width.
				// display: flex so the direction also applies to cards whose base style is a block (Magazine 25 lead).
				'selectors_dictionary' => array(
					'column'         => 'column; align-items: stretch',
					'column-reverse' => 'column-reverse; align-items: stretch',
				),
				'selectors'            => array( $sel => 'display: flex; flex-direction: {{VALUE}};' ),
			)
		);

		$add(
			true,
			$prefix . 'thw',
			array(
				'label'      => 'Thumb width',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 40, 'max' => 400 ),
					'%'  => array( 'min' => 10, 'max' => 100 ),
				),
				'condition'  => array( $prefix . 'blk!' => 'column' ),
				// Basis auto, not the size: when a responsive Flex direction stacks the card, the
				// basis would become the thumb's height. In a row the width gives the same basis.
				// min-width too (2026-10-29): a block stylesheet's minimum (Hero Columns' 100px) beat narrower values.
				'selectors'  => array( $sel . ' .ft-thumbwrap' => 'flex: 0 0 auto; width: {{SIZE}}{{UNIT}}; max-width: {{SIZE}}{{UNIT}}; min-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		// Text beside the thumbnail: top (default stretch), centred or bottom against it (2026-10-29, opt-in;
		// tagDiv Week "Breaking" rows centre two- and three-line titles on a 96px thumb).
		$add(
			true,
			$prefix . 'valign',
			array(
				'label'     => 'Vertical alignment',
				'type'      => Controls::CHOOSE,
				'inline'    => true,
				'options'   => array(
					'flex-start' => array(
						'title' => 'Top',
						'icon'  => 'align-top',
					),
					'center'     => array(
						'title' => 'Middle',
						'icon'  => 'align-middle',
					),
					'flex-end'   => array(
						'title' => 'Bottom',
						'icon'  => 'align-bottom',
					),
				),
				'condition' => array( $prefix . 'blk!' => 'column' ),
				'selectors' => array( $sel => 'align-items: {{VALUE}};' ),
			)
		);

		$add(
			true,
			$prefix . 'tal',
			array(
				'label'     => 'Text alignment',
				'type'      => Controls::CHOOSE,
				'inline'    => true,
				'toggle'    => false,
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
				'selectors' => array( $sel => 'text-align: {{VALUE}};' ),
			)
		);

		$add(
			true,
			$prefix . 'cntpd',
			array(
				'label'      => 'Content padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $sel . ' .excerpt-wrap' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$add(
			false,
			$prefix . 'cntbg',
			array(
				'label'     => 'Content background',
				'type'      => Controls::COLOR,
				'condition' => $column,
				'selectors' => array( $sel . ' .excerpt-wrap' => 'background: {{VALUE}};' ),
			)
		);

		$add(
			false,
			$prefix . 'cntbdr',
			array(
				'label'     => 'Content border color',
				'type'      => Controls::COLOR,
				'condition' => $column,
				'selectors' => array( $sel . ' .excerpt-wrap' => 'border: 1px solid {{VALUE}};' ),
			)
		);

		// Line above the text (2026-10-29, opt-in), any direction: a 1px rule over the text column only, e.g.
		// tagDiv Pulses' image-left rows. Space it from the text with Content padding.
		$add(
			false,
			$prefix . 'cntline',
			array(
				'label'     => 'Line above text',
				'type'      => Controls::COLOR,
				'selectors' => array( $sel . ' .excerpt-wrap' => 'border-top: 1px solid {{VALUE}};' ),
			)
		);

		// Text fills the card (2026-10-29, opt-in): the text takes all the space the thumbnail leaves. Beside it,
		// thumb-right rows in a wide box keep the text at the left edge; under it, the text box reaches the bottom
		// of the tallest card in the row, so a Content border / background ends level across the row.
		$add(
			false,
			$prefix . 'cntgrow',
			array(
				'label'     => 'Text fills the card',
				'type'      => Controls::SWITCHER,
				'selectors' => array( $sel . ' .excerpt-wrap' => 'flex: 1 1 0; min-width: 0;' ),
			)
		);

		$add(
			false,
			$prefix . 'cntcn',
			array(
				'label'     => 'Center content',
				'type'      => Controls::SWITCHER,
				'condition' => $column,
				'selectors' => array( $sel . ' .excerpt-wrap' => 'margin: 0px auto;' ),
			)
		);

		$add(
			true,
			$prefix . 'cntwd',
			array(
				'label'      => 'Content width',
				'type'       => Controls::SLIDER,
				'size_units' => array( '%' ),
				'condition'  => $column,
				'selectors'  => array( $sel . ' .excerpt-wrap' => 'width: {{SIZE}}%;' ),
			)
		);

		$add(
			true,
			$prefix . 'cntbt',
			array(
				'label'     => 'Content border radius',
				'type'      => Controls::SLIDER,
				'condition' => $column,
				'selectors' => array( $sel . ' .excerpt-wrap' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$add(
			false,
			$prefix . 'cntsh',
			array(
				'label'     => 'Content shadow',
				'type'      => Controls::COLOR,
				'condition' => $column,
				'selectors' => array( $sel . ' .excerpt-wrap' => 'box-shadow: 0 14px 34px {{VALUE}};' ),
			)
		);

		$add(
			true,
			$prefix . 'cntblur',
			array(
				'label'       => 'Content background blur',
				'type'        => Controls::SLIDER,
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'condition'   => $column,
				'description' => 'Frosts the image behind a see-through content background.',
				'selectors'   => array( $sel . ' .excerpt-wrap' => '-webkit-backdrop-filter: blur({{SIZE}}{{UNIT}}); backdrop-filter: blur({{SIZE}}{{UNIT}});' ),
			)
		);

		$add(
			true,
			$prefix . 'rtns',
			array(
				'label'      => 'Raised top margin',
				'type'       => Controls::SLIDER,
				'size_units' => array( '%' ),
				'condition'  => $column,
				// The raised box overlaps the positioned thumbnail, so it needs its own stacking to stay on top.
				'selectors'  => array( $sel . ' .excerpt-wrap' => 'margin-top: -{{SIZE}}{{UNIT}}; position: relative; z-index: 1;' ),
			)
		);

		$add(
			true,
			$prefix . 'hoth',
			array(
				'label'     => 'Hide overlaythumb',
				'type'      => Controls::SWITCHER,
				'selectors' => array( $sel . ' .khboverlaythumb' => 'display: none;' ),
			)
		);
	}

	/**
	 * Options for the "Post meta" repeater field.
	 *
	 * @return array
	 */
	public static function magnews_meta_fields() {
		$fields = array(
			'tag'             => esc_html__( 'Tag', 'shelfgrid' ),
			'cat'             => esc_html__( 'Category', 'shelfgrid' ),
			'cat_bg'          => esc_html__( 'Category (color badge)', 'shelfgrid' ),
			'title'           => esc_html__( 'Post title & permalink', 'shelfgrid' ),
			'title_nolink'    => esc_html__( 'Post title no permalink', 'shelfgrid' ),
			'time'            => esc_html__( 'Date', 'shelfgrid' ),
			'reading'         => esc_html__( 'Reading time', 'shelfgrid' ),
			'view'            => esc_html__( 'Post views', 'shelfgrid' ),
			'excerpt'         => esc_html__( 'Excerpt', 'shelfgrid' ),
			'space'           => esc_html__( 'Space with separator', 'shelfgrid' ),
			'dot_separator'   => esc_html__( 'Dot separator', 'shelfgrid' ),
			'slash_separator' => esc_html__( 'Slash separator', 'shelfgrid' ),
			'dash_separator'  => esc_html__( 'Dash separator', 'shelfgrid' ),
			'vert_separator'  => esc_html__( 'Vertical separator', 'shelfgrid' ),
			'h5'              => esc_html__( 'Clear with 5px height', 'shelfgrid' ),
			'h10'             => esc_html__( 'Clear with 10px height', 'shelfgrid' ),
			'clear'           => esc_html__( 'Clear section', 'shelfgrid' ),
			'space_blank'     => esc_html__( 'Space', 'shelfgrid' ),
			'btn'             => esc_html__( 'Read more button', 'shelfgrid' ),
			'author'          => esc_html__( 'Author', 'shelfgrid' ),
			'author_by'       => esc_html__( 'Author with "By"', 'shelfgrid' ),
			'time_icon'       => esc_html__( 'Date with clock icon', 'shelfgrid' ),
			'comment_icon'    => esc_html__( 'Comments with icon', 'shelfgrid' ),
			'btn_arrow'       => esc_html__( 'Read more button with arrow', 'shelfgrid' ),
			'author_avatar'   => esc_html__( 'Author with avatar', 'shelfgrid' ),
			'author_profile'  => esc_html__( 'Author profile (avatar, name, bio)', 'shelfgrid' ),
			'line'           => esc_html__( 'Short line', 'shelfgrid' ),
			'comment'         => esc_html__( 'Comment no.', 'shelfgrid' ),
			'bottom_personal' => esc_html__( 'Personal meta bar (author, share, comments)', 'shelfgrid' ),
			'photos'          => esc_html__( 'Photo count', 'shelfgrid' ),
		);
		// Metered Content for WooCommerce: the block's Pro badge, on paywalled posts only.
		if ( Pro_Badge::enabled() ) {
			$fields['pro'] = esc_html__( 'Pro badge (paywalled posts)', 'shelfgrid' );
		}
		// Modules add their own items here (Pre Title: "pretitle", "cat_color") and print them through shelfgrid_blog/meta_item.
		return (array) apply_filters( 'shelfgrid_blog/meta_fields', $fields );
	}

	/**
	 * Resolve a block's style_*.php template, the way the original widget's
	 * resolve_template_path() picked between style_one.php / style_two.php.
	 *
	 * @param string $base_dir Directory the template lives in (block's __DIR__).
	 * @param string $style    Style control value, e.g. 'style_one'.
	 * @return string Absolute file path, or '' if it doesn't exist.
	 */
	public static function get_style_template( $base_dir, $style ) {
		$style = preg_replace( '/[^a-z_]/', '', (string) $style );
		$file  = rtrim( (string) $base_dir, '/\\' ) . '/' . $style . '.php';
		return is_file( $file ) ? $file : '';
	}

	/**
	 * Image sizes for the "Image size" select field.
	 *
	 * @return array
	 */
	public static function ae_image_size_choose() {
		$image_sizes = get_intermediate_image_sizes();
		$sizes       = array_merge( $image_sizes, array( 'full' ) );
		return array_combine( $sizes, $sizes );
	}

	/**
	 * A REPEATER control's rows, each holding a 'meta' field, flattened to a
	 * comma separated string of meta keys.
	 *
	 * @param array $items Repeater rows.
	 * @return string
	 */
	public static function king_buildermeta_to_string( $items ) {
		if ( ! is_array( $items ) || empty( $items ) ) {
			return '';
		}
		$metaf = array();
		foreach ( $items as $item ) {
			if ( ! empty( $item['meta'] ) ) {
				$metaf[] = $item['meta'];
			}
		}
		return implode( ',', $metaf );
	}

	/**
	 * WP_Query args for the block's Group_Controls::QUERY section. The group
	 * already produces {$prefix}_source, {$prefix}_post_type, {$prefix}_taxonomy,
	 * {$prefix}_terms, {$prefix}_posts, {$prefix}_orderby, {$prefix}_per_page …
	 * so this is a thin wrapper around \SHELFGRID_BC\Query::build_args().
	 *
	 * The sliders on Group_Controls::FILTER_QUERY (Slider 1 / 3, Centered,
	 * VSync, Thumb BG) have no Source control, so picked terms filter them as
	 * they do the grid blocks.
	 *
	 * @param array  $settings Block settings.
	 * @param string $prefix   Query control group prefix (e.g. 'query').
	 * @param array  $context  Optional [ 'post_id' => current post ] for "Exclude Current Post".
	 * @return array
	 */
	public static function hero_slide_query( $settings, $prefix, $context = array() ) {
		if ( ! isset( $settings[ $prefix . '_source' ] ) && ! empty( $settings[ $prefix . '_terms' ] ) ) {
			$settings[ $prefix . '_source' ] = 'taxonomy';
		}
		return \SHELFGRID_BC\Query::build_args( $settings, $prefix, $context );
	}

	/**
	 * Featured image markup for a post — lazy loaded, with srcset/sizes from
	 * wp_get_attachment_image(). With no featured image it returns a striped
	 * placeholder <img> instead (ported from sgb-blog-magazine's
	 * ne_blogmag_thumbnail_html()): a transparent 3:2 SVG with a gradient
	 * background, so every image rule (height, object-fit, overlay fill)
	 * sizes it exactly like a photo. Styled by .sgb-thumb-ph in common.css.
	 *
	 * @param int    $id    Post id.
	 * @param string $size  Registered image size.
	 * @param string $class Extra classes.
	 * @return string
	 */
	/**
	 * Drops the "auto" WordPress (6.7+) puts in front of a lazy image's sizes.
	 * sizes=auto picks the file by the box's width alone, but thumbnails are
	 * object-fit: cover in a box with its own height: a tall card scales a
	 * landscape photo up to fill it, so the 300 px file was stretched to ~650 px
	 * and blurred. Without "auto" the block's Image size control picks the file
	 * again, as it did before 6.7. Runs on featured-img thumbnails only, here and
	 * on wp_content_img_tag (wp_filter_content_tags adds "auto" back).
	 *
	 * @param string $html <img> markup.
	 * @return string
	 */
	public static function no_auto_sizes( $html ) {
		if ( ! is_string( $html ) || false === strpos( $html, 'featured-img' ) ) {
			return $html;
		}
		return (string) preg_replace( '/(\ssizes=["\'])\s*auto\s*,\s*/i', '$1', $html, 1 );
	}

	public static function madmag_lazy_img( $id, $size, $class = '' ) {
		$classes       = trim( 'featured-img ' . $class );
		$attachment_id = get_post_thumbnail_id( $id );
		$html          = '';

		if ( $attachment_id ) {
			$attr = array(
				'class'    => $classes,
				'loading'  => 'lazy',
				'decoding' => 'async',
			);
			if ( '' === (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) ) {
				$attr['alt'] = get_the_title( $id );
			}
			$html = self::no_auto_sizes( wp_get_attachment_image( $attachment_id, $size ? $size : 'full', false, $attr ) );
		}

		if ( '' === $html ) {
			$html = '<img class="' . esc_attr( $classes . ' sgb-thumb-ph' ) . '" src="data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%273%27 height=%272%27/%3E" width="3" height="2" alt="" aria-hidden="true">';
		}

		// Pro badge on the image (paywalled posts, while the paywall plugin is active).
		return $html . Pro_Badge::html( $id, 'img' );
	}

	/**
	 * Running counter badge, e.g. "01", "02" …
	 *
	 * @param int $perpage Posts per page.
	 * @param int $paged   Current page.
	 * @param int $count   Position within the page.
	 */
	public static function counter( $perpage, $paged, $count ) {
		$paged = $paged ? $paged : 1;
		$out   = ( (int) $perpage * ( (int) $paged - 1 ) ) + (int) $count;
		echo '<span class="counter">' . esc_html( sprintf( '%02d', $out ) ) . '</span>';
	}

	/**
	 * Prints the post meta selected in the "Post meta" repeater, in order.
	 *
	 * @param array|string $metas          Repeater value (already flattened to
	 *                                      a comma string, or the raw repeater
	 *                                      array).
	 * @param int          $excerpt_length Excerpt word count.
	 */
	public static function ae_build_postmeta( $metas = '', $excerpt_length = '' ) {

		if ( is_array( $metas ) ) {
			$metas = self::king_buildermeta_to_string( $metas );
		}

		if ( ! $metas ) {
			return;
		}

		$outz = '';

		// A list with "Pre title (own line)" prints the pre title there, so its title skips the inline copy.
		$own_pre = function_exists( 'shelfgrid_blog_pre_title_skip' ) && in_array( 'pretitle', explode( ',', $metas ), true );
		if ( $own_pre ) {
			shelfgrid_blog_pre_title_skip( true );
		}

		foreach ( explode( ',', $metas ) as $meta ) {
			$out = '';

			switch ( $meta ) {
				case 'tag':
					$out = self::khobish_post_tag();
					break;

				case 'cat':
					$out = self::khobish_single_category();
					break;

				case 'cat_bg':
					$out = self::khobish_single_category_bg();
					break;

				case 'title':
					$out = self::khobish_post_title();
					break;

				case 'title_nolink':
					$out = self::khobish_post_title_nolink();
					break;

				case 'time':
					$out = self::khobish_posted_on();
					break;

				case 'reading':
					$out = self::khobish_reading_time();
					break;

				case 'view':
					$out = self::khobish_post_views();
					break;

				case 'excerpt':
					$out = self::khobish_excerpt( $excerpt_length );
					break;

				case 'space':
					$out = '<span class="sgb-space"></span>';
					break;

				case 'dot_separator':
					$out = '<span class="sgb-separator sgb-separator--dot" style="margin:0 6px">&#8226;</span>';
					break;

				case 'slash_separator':
					$out = '<span class="sgb-separator sgb-separator--slash" style="margin:0 6px">/</span>';
					break;

				case 'dash_separator':
					$out = '<span class="sgb-separator sgb-separator--dash" style="margin:0 6px">-</span>';
					break;

				case 'vert_separator':
					$out = '<span class="sgb-separator sgb-separator--vert"></span>';
					break;

				case 'h5':
					$out = '<div class="sgb-clear" style="height:5px"></div>';
					break;

				case 'h10':
					$out = '<div class="sgb-clear" style="height:10px"></div>';
					break;

				case 'clear':
					$out = '<div class="sgb-clear"></div>';
					break;

				case 'space_blank':
					$out = '<span class="sgb-space-blank"></span>';
					break;

				case 'btn':
					$out = self::khobish_readmore_btn();
					break;

				case 'author':
					$out = self::khobish_author();
					break;

				case 'author_by':
					$out = self::khobish_author( false, __( 'By', 'shelfgrid' ) );
					break;

				case 'time_icon':
					$out = self::khobish_posted_on( true );
					break;

				case 'comment_icon':
					$out = self::khobish_comment_no( true );
					break;

				case 'btn_arrow':
					$out = self::khobish_readmore_btn( true );
					break;

				case 'author_avatar':
					$out = self::khobish_author( true );
					break;

				case 'author_profile':
					$out = self::khobish_author_profile();
					break;

				case 'line':
					// A short rule between items (e.g. under the title); Post meta → Short line styles it.
					$out = '<span class="sgb-line" aria-hidden="true"></span>';
					break;

				case 'comment':
					$out = self::khobish_comment_no();
					break;

				case 'bottom_personal':
					$out = self::khobish_personal_meta();
					break;

				case 'photos':
					$out = self::khobish_photo_count();
					break;

				case 'pro':
					$out = Pro_Badge::html( get_the_ID(), 'meta' );
					break;

				default:
					// Items added through shelfgrid_blog/meta_fields; the callback returns escaped HTML.
					$out = (string) apply_filters( 'shelfgrid_blog/meta_item', '', $meta );
					break;
			}

			$outz .= $out;
		}

		if ( $own_pre ) {
			shelfgrid_blog_pre_title_skip( false );
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built entirely from escaped fragments above.
		echo $outz;
	}

	/* -----------------------------------------------------------------
	 * ae_build_postmeta() fragments — each returns an escaped HTML string.
	 * -------------------------------------------------------------- */

	/**
	 * "24 photos": the post's `ne_photos` custom field, else the number of
	 * images in its content. Nothing when there are none.
	 *
	 * @return string
	 */
	public static function khobish_photo_count() {
		$count = absint( get_post_meta( get_the_ID(), 'ne_photos', true ) );
		if ( ! $count ) {
			$count = (int) preg_match_all( '/<img\s/i', (string) get_post_field( 'post_content', get_the_ID() ) );
		}
		if ( ! $count ) {
			return '';
		}
		/* translators: %s: number of photos */
		return '<span class="sgb-meta sgb-photos">' . esc_html( sprintf( _n( '%s photo', '%s photos', $count, 'shelfgrid' ), number_format_i18n( $count ) ) ) . '</span>';
	}

	protected static function khobish_post_tag() {
		$tags = get_the_tags();
		if ( ! $tags ) {
			return '';
		}
		return '<span class="sgb-meta sgb-tag"><a class="sgb-link" href="' . esc_url( get_tag_link( $tags[0]->term_id ) ) . '">' . esc_html( $tags[0]->name ) . '</a></span>';
	}

	protected static function khobish_single_category() {
		$categories = get_the_category();
		if ( ! $categories ) {
			return '';
		}
		return '<span class="sgb-meta"><a class="sgb-cat sgb-link" href="' . esc_url( get_category_link( $categories[0]->term_id ) ) . '">' . esc_html( $categories[0]->name ) . '</a></span>';
	}

	/**
	 * Category badge(s) for the current post, each optionally colored from
	 * the term's 'color' term meta (set it yourself — no color picker meta
	 * box ships here, unlike news-element's 'newselement' box).
	 *
	 * @return string
	 */
	public static function khobish_single_category_bg() {
		$categories = get_the_category();
		if ( ! $categories ) {
			return '';
		}

		$out = array();
		foreach ( $categories as $category ) {
			$color = get_term_meta( $category->term_id, 'color', true );
			$style = $color ? ' style="background:' . esc_attr( $color ) . '"' : '';
			$out[] = '<a class="cat-bg sgb-link" href="' . esc_url( get_category_link( $category->term_id ) ) . '"' . $style . '>' . esc_html( $category->name ) . '</a>';
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built entirely from escaped fragments above.
		return '<span class="catbg-wrap">' . implode( ' ', $out ) . '</span>';
	}

	protected static function khobish_post_title() {
		// data-first: the title's first letter, for Grid Minimal's large background letter.
		$first = mb_substr( wp_strip_all_tags( get_the_title() ), 0, 1 );
		return '<h2 class="sgb-title line-clip" data-first="' . esc_attr( $first ) . '"><a class="sgb-link" href="' . esc_url( get_permalink() ) . '">' . Pro_Badge::html( get_the_ID(), 'title' ) . self::title_prefix() . esc_html( get_the_title() ) . '</a></h2>';
	}

	protected static function khobish_post_title_nolink() {
		return '<h2 class="sgb-title line-clip">' . Pro_Badge::html( get_the_ID(), 'title' ) . self::title_prefix() . esc_html( get_the_title() ) . '</h2>';
	}

	/**
	 * Markup printed inside the title, before its text (the Pre Title module's
	 * <span class="sgb-pretitle">). Callbacks return escaped HTML.
	 *
	 * @return string
	 */
	public static function title_prefix() {
		return (string) apply_filters( 'shelfgrid_blog/title_prefix', '', (int) get_the_ID() );
	}

	/**
	 * Outline meta icon (Post meta → "Date with clock icon", "Comments with icon"), sized and
	 * coloured from the meta text by assets/css/common.css (.sgb-meta-ico).
	 */
	protected static function khobish_meta_icon( $name ) {
		$paths = array(
			'clock'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
			'comment' => '<path d="M4 5h16v11H8.5L4 19.5z"/>',
		);
		return '<svg class="sgb-meta-ico" viewBox="0 0 24 24" aria-hidden="true">' . $paths[ $name ] . '</svg>';
	}

	protected static function khobish_posted_on( $icon = false ) {
		return '<time class="sgb-meta" datetime="' . esc_attr( get_the_date( 'c' ) ) . '">' . ( $icon ? self::khobish_meta_icon( 'clock' ) : '' ) . esc_html( get_the_date() ) . '</time>';
	}

	protected static function khobish_reading_time() {
		$words   = str_word_count( wp_strip_all_tags( get_the_content() ) );
		$minutes = max( 1, (int) ceil( $words / 200 ) );
		/* translators: %d: reading time in minutes. */
		return '<span class="sgb-meta">' . esc_html( sprintf( _n( '%d min read', '%d min read', $minutes, 'shelfgrid' ), $minutes ) ) . '</span>';
	}

	protected static function khobish_post_views() {
		$views = get_post_meta( get_the_ID(), 'post_views_count', true );
		return '<span class="sgb-meta">' . esc_html( $views ? $views : '0' ) . '</span>';
	}

	protected static function khobish_excerpt( $excerpt_length ) {
		$excerpt_length = $excerpt_length ? (int) $excerpt_length : 20;
		$excerpt        = has_excerpt() ? get_the_excerpt() : wp_strip_all_tags( get_the_content() );
		return '<div class="sgb-excerpt">' . esc_html( wp_trim_words( $excerpt, $excerpt_length, '…' ) ) . '</div>';
	}

	protected static function khobish_readmore_btn( $arrow = false ) {
		$tail = $arrow ? '<svg class="sgb-btn-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h17M14 6l6 6-6 6"/></svg>' : '';
		return '<a class="sgb-readmore-btn sgb-link' . ( $arrow ? ' has-arrow' : '' ) . '" href="' . esc_url( get_permalink() ) . '">' . esc_html__( 'Read more', 'shelfgrid' ) . $tail . '</a>';
	}

	/**
	 * Author link; with $avatar the round author photo goes in front of the
	 * name (Post meta → "Author with avatar", sized by Post meta → Avatar size).
	 * $prefix is plain text before the link ("Author with "By"": "By Martina Richter").
	 */
	protected static function khobish_author( $avatar = false, $prefix = '' ) {
		$id  = (int) get_the_author_meta( 'ID' );
		$img = $avatar ? get_avatar( $id, 48, '', '', array( 'class' => 'sgb-avatar' ) ) : '';
		$pre = '' !== $prefix ? esc_html( $prefix ) . ' ' : '';
		return '<span class="sgb-meta' . ( $img ? ' has-avatar' : '' ) . '">' . $pre . '<a class="sgb-link" href="' . esc_url( get_author_posts_url( $id ) ) . '">' . $img . esc_html( get_the_author() ) . '</a></span>';
	}

	/**
	 * "Author profile" meta item: a larger round avatar, the author's name and
	 * their bio (the site bio from Author Extras when set, else the profile's
	 * Biographical Info), trimmed to 20 words. Name and bio take the Post meta
	 * link / text colours; Post meta → Avatar size does not apply (44 px, CSS).
	 *
	 * @return string
	 */
	protected static function khobish_author_profile() {
		$id   = (int) get_the_author_meta( 'ID' );
		$url  = esc_url( get_author_posts_url( $id ) );
		$bio  = wp_trim_words( wp_strip_all_tags( (string) get_the_author_meta( 'description', $id ) ), 20 );
		$desc = '' !== $bio ? '<span class="sgb-meta sgb-ap-desc">' . esc_html( $bio ) . '</span>' : '';
		return '<div class="sgb-author-profile">'
			. '<a class="sgb-ap-avatar sgb-link" href="' . $url . '" aria-hidden="true" tabindex="-1">' . get_avatar( $id, 88, '', '', array( 'class' => 'sgb-ap-img' ) ) . '</a>'
			. '<div class="sgb-ap-body"><span class="sgb-meta sgb-ap-name"><a class="sgb-link" href="' . $url . '">' . esc_html( get_the_author() ) . '</a></span>' . $desc . '</div>'
			. '</div>';
	}

	protected static function khobish_comment_no( $icon = false ) {
		if ( ! $icon ) {
			return '<span class="sgb-meta">' . esc_html( get_comments_number() ) . '</span>';
		}
		$n = (int) get_comments_number();
		/* translators: %s: number of comments. */
		return '<span class="sgb-meta">' . self::khobish_meta_icon( 'comment' ) . esc_html( sprintf( _n( '%s Comment', '%s Comments', $n, 'shelfgrid' ), number_format_i18n( $n ) ) ) . '</span>';
	}

	/**
	 * "Personal" meta bar (news-element's bottom_personal): author avatar +
	 * name | share links | comment count, as three bordered cells.
	 */
	protected static function khobish_personal_meta() {
		$url   = rawurlencode( get_permalink() );
		$title = rawurlencode( wp_strip_all_tags( get_the_title() ) );
		$icon  = static function ( $path ) {
			return '<svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="' . $path . '"/></svg>';
		};
		$share = array(
			'Facebook'  => array( 'https://www.facebook.com/sharer/sharer.php?u=' . $url, 'M14 8h3V4h-3c-2.8 0-4 1.7-4 4.3V10H7v4h3v8h4v-8h3l1-4h-4V8.6c0-.4.2-.6.6-.6z' ),
			'X'         => array( 'https://twitter.com/intent/tweet?url=' . $url . '&text=' . $title, 'M17.8 3h3.1l-6.8 7.7L22 21h-6.2l-4.9-6.3L5.3 21H2.2l7.2-8.3L2 3h6.4l4.4 5.8zm-1.1 16.2h1.7L7.4 4.7H5.6z' ),
			'Pinterest' => array( 'https://pinterest.com/pin/create/button/?url=' . $url . '&description=' . $title, 'M12 2a10 10 0 0 0-3.6 19.3c-.1-.8-.2-2 0-2.9l1.2-5s-.3-.6-.3-1.5c0-1.4.8-2.4 1.8-2.4.9 0 1.3.6 1.3 1.4 0 .9-.5 2.1-.8 3.3-.2 1 .5 1.8 1.5 1.8 1.8 0 3.1-1.9 3.1-4.6 0-2.4-1.7-4.1-4.2-4.1-2.9 0-4.5 2.1-4.5 4.4 0 .9.3 1.8.8 2.3.1.1.1.2.1.3l-.3 1.2c0 .2-.2.3-.4.2-1.3-.6-2.1-2.5-2.1-4 0-3.3 2.4-6.3 6.9-6.3 3.6 0 6.4 2.6 6.4 6 0 3.6-2.3 6.5-5.4 6.5-1.1 0-2.1-.6-2.4-1.2l-.7 2.5c-.2.9-.9 2.1-1.3 2.8A10 10 0 1 0 12 2z' ),
		);
		$links = '';
		foreach ( $share as $name => $s ) {
			$links .= '<a class="sgb-link" href="' . esc_url( $s[0] ) . '" target="_blank" rel="noopener noreferrer nofollow" aria-label="' . esc_attr( sprintf( /* translators: %s: network name */ __( 'Share on %s', 'shelfgrid' ), $name ) ) . '">' . $icon( $s[1] ) . '</a>';
		}
		$count = (int) get_comments_number();

		return '<div class="sgb-personal-meta">'
			. '<div class="sgb-pm-author"><a class="sgb-link" href="' . esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ) . '">' . get_avatar( (int) get_the_author_meta( 'ID' ), 28 ) . '<span>' . esc_html( get_the_author() ) . '</span></a></div>'
			. '<div class="sgb-pm-share">' . $links . '</div>'
			. '<div class="sgb-pm-comment"><a class="sgb-link" href="' . esc_url( get_comments_link() ) . '">' . esc_html( sprintf( /* translators: %d: comment count */ _n( '%d Comment', '%d Comments', $count, 'shelfgrid' ), $count ) ) . '</a></div>'
			. '</div>';
	}

	/**
	 * Grid gap — the same control as the Grid block's "Gap": one responsive
	 * space between items, applied as gutters (a negative margin on the grid
	 * plus padding on each item) so percentage column widths still add up.
	 *
	 * @param Block_Base $block   Block instance (called from register_controls()).
	 * @param int        $default Default gap in px.
	 */
	public static function grid_gap_control( Block_Base $block, $default = 24 ) {
		$block->add_responsive_control(
			'gap',
			array(
				'label'      => 'Gap',
				'type'       => Controls::SLIDER,
				'default'    => array( 'size' => $default, 'unit' => 'px' ),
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
				'selectors'  => array(
					'{{WRAPPER}} .sgb-grid-items'        => 'margin: 0 0 -{{SIZE}}{{UNIT}} -{{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .sgb-grid-items > div'  => 'padding: 0 0 {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}};',
				),
			)
		);
	}

	/**
	 * Column width — the same control as the Grid block's "Column width": a
	 * percentage of the row (33.33 = 3 columns, 50 = 2, 100 = full width),
	 * 50% on tablets and 100% on phones.
	 *
	 * @param Block_Base $block    Block instance.
	 * @param string     $key      Unique control id (e.g. 'lwid_full').
	 * @param string     $selector Column wrapper selector, e.g. '.sgb-grid-items > .mag9-first'.
	 * @param string     $default  Default percentage.
	 */
	public static function grid_column_control( Block_Base $block, $key, $selector, $default = '33.33' ) {
		$block->add_responsive_control(
			$key,
			array(
				'label'          => 'Column width',
				'type'           => Controls::NUMBER,
				'inline'         => true,
				'default'        => $default,
				'tablet_default' => '50',
				'mobile_default' => '100',
				'description'    => 'Percent of the row: 33.33 = 3 columns, 50 = 2, 100 = full width.',
				'selectors'      => array(
					'{{WRAPPER}} ' . $selector => 'flex: 0 0 {{VALUE}}%; max-width: {{VALUE}}%;',
				),
			)
		);
	}

	/**
	 * Slider group: the carousel settings and the arrow / dot styling that
	 * news-element's swiper_control() gives its sliders, as one reusable group
	 * (the same idea as flex_thumb_list_style()). Call it inside a section.
	 *
	 * Settings (read by the block's view to build the slider options):
	 *   {prefix}arrow, {prefix}dot, {prefix}mouse, {prefix}center, {prefix}cover,
	 *   {prefix}space, {prefix}item, {prefix}item_tab, {prefix}item_mob,
	 *   {prefix}auto, {prefix}speed
	 * Styles (selectors, applied only when the block's wrapper matches):
	 *   {prefix}wpd  wrapper padding            {prefix}arw  arrow size
	 *   {prefix}arbg / {prefix}arclr / {prefix}arhbg / {prefix}arhclr  arrow colours
	 *   {prefix}arbd arrow border colour        {prefix}arrad arrow radius
	 *   {prefix}arfx arrow font size            {prefix}dsp  dot spacing
	 *   {prefix}dwh  dot size                   {prefix}dclr / {prefix}dact  dot colours
	 *
	 * @param Block_Base $block  Block instance (called from register_controls()).
	 * @param string     $prefix Control id prefix, e.g. 'sl_'.
	 * @param array      $args {
	 *     @type string $wrap_sel   Slider wrapper selector, default '.sgb-slider'.
	 *     @type string $arrow_sel  Arrow button selector, default '.sgb-slider-arrow'.
	 *     @type string $dot_sel    Dot bullet selector, default '.sgb-slider-dot'.
	 *     @type array  $condition  Condition added to every field, e.g. [ 'style!' => 'x' ].
	 * }
	 */
	/**
	 * Arrow buttons for a Splide root when the slider's "Arrow icon" ({prefix}aricon) is set: Splide uses
	 * existing .splide__arrows markup inside the root instead of building its own, and its CSS mirrors the
	 * previous arrow's SVG, so one right-pointing icon serves both. '' when no icon is picked or arrows are off.
	 *
	 * @param Block_Base $block    Block instance (for get_icon_html()).
	 * @param array      $settings Block settings.
	 * @param string     $prefix   Slider control prefix, e.g. 'sl_'.
	 * @return string
	 */
	public static function slider_arrows_html( Block_Base $block, array $settings, $prefix = 'sl_' ) {
		$icon = (array) ( $settings[ $prefix . 'aricon' ] ?? array() );
		if ( 'yes' !== ( $settings[ $prefix . 'arrow' ] ?? '' ) || empty( $icon['library'] ) ) {
			return '';
		}
		$svg = $block->get_icon_html( $icon );
		return '<div class="splide__arrows">'
			. '<button type="button" class="splide__arrow splide__arrow--prev" aria-label="' . esc_attr__( 'Previous slide', 'shelfgrid' ) . '">' . $svg . '</button>'
			. '<button type="button" class="splide__arrow splide__arrow--next" aria-label="' . esc_attr__( 'Next slide', 'shelfgrid' ) . '">' . $svg . '</button>'
			. '</div>';
	}

	public static function slider_control( Block_Base $block, $prefix, array $args = array() ) {

		$args = array_merge(
			array(
				'wrap_sel'  => '.sgb-slider',
				'arrow_sel' => '.sgb-slider-arrow',
				'dot_sel'   => '.sgb-slider-dot',
				'condition' => array(),
				'pagination' => true,
				'arrows'     => true,
			'per_view'  => array( 3, 2, 1 ),
		),
		$args
		);

		$wrap  = '{{WRAPPER}} ' . $args['wrap_sel'];
		$arrow = '{{WRAPPER}} ' . $args['arrow_sel'];
		$dot   = '{{WRAPPER}} ' . $args['dot_sel'];

		// Adds a field, with the shared condition plus its own where it has one.
		$add = function ( $responsive, $id, array $def ) use ( $block, $args, $prefix ) {
			// A block without arrows drops the switch and every arrow style control.
			if ( ! $args['arrows'] && ( 'arrow' === $id || isset( $def['condition'][ $prefix . 'arrow' ] ) ) ) {
				return;
			}
			if ( $args['condition'] ) {
				$def['condition'] = array_merge( $args['condition'], $def['condition'] ?? array() );
			}
			if ( $responsive ) {
				$block->add_responsive_control( $prefix . $id, $def );
			} else {
				$block->add_control( $prefix . $id, $def );
			}
		};

		/* Behaviour settings (no selectors: they feed the slider options). */

		$add(
			false,
			'arrow',
			array(
				'label'     => 'Show arrows',
				'type'      => Controls::SWITCHER,
				'label_on'  => 'Yes',
				'label_off' => 'No',
			)
		);

		// Opt-in (2026-10-31): an icon from the library for both arrows instead of Splide's thin default; pick one
		// that points right (e.g. Bootstrap chevron-right), the previous arrow is that icon mirrored. The views print
		// the buttons with slider_arrows_html().
		$add(
			false,
			'aricon',
			array(
				'label'       => 'Arrow icon',
				'type'        => Controls::ICONS,
				'description' => 'Pick an icon that points right; the previous arrow mirrors it. Empty = the default arrow.',
				'condition'   => array( $prefix . 'arrow' => 'yes' ),
			)
		);

		$add(
			false,
			'dot',
			array(
				'label'     => 'Show dots',
				'type'      => Controls::SWITCHER,
				'label_on'  => 'Yes',
				'label_off' => 'No',
			)
		);

		$add(
			false,
			'mouse',
			array(
				'label'     => 'Mouse scroll',
				'type'      => Controls::SWITCHER,
				'label_on'  => 'Yes',
				'label_off' => 'No',
			)
		);

		$add(
			false,
			'center',
			array(
				'label'     => 'Center mode',
				'type'      => Controls::SWITCHER,
				'label_on'  => 'Yes',
				'label_off' => 'No',
			)
		);

		$add(
			false,
			'cover',
			array(
				'label'     => 'Enable coverflow',
				'type'      => Controls::SWITCHER,
				'label_on'  => 'Yes',
				'label_off' => 'No',
			)
		);

		$add(
			false,
			'space',
			array(
				'label'   => 'Spacing',
				'type'    => Controls::SLIDER,
				'range'   => array( 'px' => array( 'min' => 0, 'max' => 100, 'step' => 1 ) ),
				'default' => array( 'size' => 30, 'unit' => 'px' ),
			)
		);

		$add(
			false,
			'item',
			array(
				'label'   => 'Items on desktop',
				'type'    => Controls::SLIDER,
				'range'   => array( 'px' => array( 'min' => 1, 'max' => 10, 'step' => 0.5 ) ),
				'default' => array( 'size' => $args['per_view'][0], 'unit' => '' ),
			)
		);

		$add(
			false,
			'item_tab',
			array(
				'label'   => 'Items on tablet',
				'type'    => Controls::SLIDER,
				'range'   => array( 'px' => array( 'min' => 1, 'max' => 5, 'step' => 0.5 ) ),
				'default' => array( 'size' => $args['per_view'][1], 'unit' => '' ),
			)
		);

		$add(
			false,
			'item_mob',
			array(
				'label'   => 'Items on mobile',
				'type'    => Controls::SLIDER,
				'range'   => array( 'px' => array( 'min' => 1, 'max' => 5, 'step' => 0.5 ) ),
				'default' => array( 'size' => $args['per_view'][2], 'unit' => '' ),
			)
		);

		$add(
			false,
			'auto',
			array(
				'label'     => 'Autoplay',
				'type'      => Controls::SWITCHER,
				'label_on'  => 'Yes',
				'label_off' => 'No',
			)
		);

		$add(
			false,
			'speed',
			array(
				'label'     => 'Slide speed (ms)',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 300, 'max' => 10000, 'step' => 100 ) ),
				'default'   => array( 'size' => 3000, 'unit' => '' ),
				'condition' => array( $prefix . 'auto' => 'yes' ),
			)
		);

		/* Style: wrapper, arrows and dots. */

		$add(
			true,
			'wpd',
			array(
				'label'      => 'Wrapper padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $wrap => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$arrow_cond = array( $prefix . 'arrow' => 'yes' );

		$add(
			false,
			'arvis',
			array(
				'label'       => 'Arrows always visible',
				'type'        => Controls::SWITCHER,
				'description' => 'By default the arrows appear when the pointer is over the slider.',
				// !important: overrides the hover-only default in post-carousel/style.css.
				'selectors'   => array( $arrow => 'opacity: 1 !important;' ),
				'condition'   => $arrow_cond,
			)
		);

		$add(
			true,
			'arw',
			array(
				'label'     => 'Arrow size',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 20, 'max' => 120 ) ),
				'selectors' => array( $arrow => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
				'condition' => $arrow_cond,
			)
		);

		$add(
			true,
			'arfx',
			array(
				'label'     => 'Arrow font size',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 8, 'max' => 60 ) ),
				// The arrow icons are SVGs sized relative to the button, so font-size alone does nothing: size the icon too.
				'selectors' => array(
					$arrow             => 'font-size: {{SIZE}}{{UNIT}};',
					$arrow . ' svg'    => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
				'condition' => $arrow_cond,
			)
		);
		$add(
			true,
			'arrad',
			array(
				'label'     => 'Arrow border radius',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors' => array( $arrow => 'border-radius: {{SIZE}}{{UNIT}};' ),
				'condition' => $arrow_cond,
			)
		);

		$add(
			false,
			'arbg',
			array(
				'label'     => 'Arrow background',
				'type'      => Controls::COLOR,
				'selectors' => array( $arrow => 'background: {{VALUE}};' ),
				'condition' => $arrow_cond,
			)
		);

		$add(
			false,
			'arclr',
			array(
				'label'     => 'Arrow color',
				'type'      => Controls::COLOR,
				'selectors' => array( $arrow => 'color: {{VALUE}};' ),
				'condition' => $arrow_cond,
			)
		);

		$add(
			false,
			'arhbg',
			array(
				'label'     => 'Arrow hover background',
				'type'      => Controls::COLOR,
				'selectors' => array( $arrow . ':hover' => 'background: {{VALUE}};' ),
				'condition' => $arrow_cond,
			)
		);

		$add(
			false,
			'arhclr',
			array(
				'label'     => 'Arrow hover color',
				'type'      => Controls::COLOR,
				'selectors' => array( $arrow . ':hover' => 'color: {{VALUE}};' ),
				'condition' => $arrow_cond,
			)
		);

		$add(
			false,
			'arbd',
			array(
				'label'     => 'Arrow border color',
				'type'      => Controls::COLOR,
				'selectors' => array( $arrow => 'border: 1px solid {{VALUE}};' ),
				'condition' => $arrow_cond,
			)
		);

		$dot_cond = array( $prefix . 'dot' => 'yes' );

		$add(
			true,
			'dsp',
			array(
				'label'     => 'Dot spacing',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array( $dot => 'margin: 0 {{SIZE}}{{UNIT}};' ),
				'condition' => $dot_cond,
			)
		);

		$add(
			true,
			'dwh',
			array(
				'label'     => 'Dot size',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 4, 'max' => 40 ) ),
				'selectors' => array( $dot => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
				'condition' => $dot_cond,
			)
		);

		$add(
			false,
			'dclr',
			array(
				'label'     => 'Dot color',
				'type'      => Controls::COLOR,
				'selectors' => array( $dot => 'background: {{VALUE}};' ),
				'condition' => $dot_cond,
			)
		);

		$add(
			false,
			'dact',
			array(
				'label'     => 'Active dot color',
				'type'      => Controls::COLOR,
				'selectors' => array( $dot . '.is-active' => 'background: {{VALUE}};' ),
				'condition' => $dot_cond,
			)
		);

		if ( $args['pagination'] ) {
			self::pagination_style_controls( $block, $prefix . 'dot', $prefix . 'auto', $args['condition'] );
		}
	}

	/**
	 * Pagination style for the Splide carousels (assets/js/carousel.js): a circular dot
	 * or a progressive bar. Bars fill over the autoplay interval, and dots can
	 * show a timer ring; both are ported from the News Element Block carousel. Call it
	 * inside the section that holds the "Show dots" and "Autoplay" switches.
	 * The colours and sizes are CSS variables read by assets/css/common.css.
	 *
	 * @param Block_Base $block     Block instance (called from register_controls()).
	 * @param string     $dot_id    Control id of the "Show dots" switcher.
	 * @param string     $auto_id   Control id of the "Autoplay" switcher.
	 * @param array      $condition Condition added to every field.
	 */
	public static function pagination_style_controls( Block_Base $block, $dot_id, $auto_id, array $condition = array() ) {

		$wrap = '{{WRAPPER}} .splide__pagination';
		$base = array_merge( $condition, array( $dot_id => 'yes' ) );

		// Adds a field with the base condition plus its own.
		$add = function ( $responsive, $id, array $def ) use ( $block, $base ) {
			$def['condition'] = array_merge( $base, $def['condition'] ?? array() );
			if ( $responsive ) {
				$block->add_responsive_control( $id, $def );
			} else {
				$block->add_control( $id, $def );
			}
		};

		$add(
			false,
			'pg_style',
			array(
				'label'       => 'Pagination style',
				'type'        => Controls::SELECT,
				'default'     => 'dots',
				'options'     => array(
					'dots' => 'Circular dot',
					'bars' => 'Progressive bar',
				),
				'description' => 'Circular dot: round dots with a ring that fills around the active dot. Progressive bar: bars where the active one fills up. Both follow the autoplay interval.',
			)
		);

		/* Bars. */
		$add(
			false,
			'pg_bar_stretch',
			array(
				'label'       => 'Bars full width',
				'type'        => Controls::SWITCHER,
				'description' => 'The bars share the slider width instead of a fixed bar width.',
				'condition'   => array( 'pg_style' => 'bars' ),
			)
		);

		$add(
			true,
			'pg_bar_w',
			array(
				'label'     => 'Bar width',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 8, 'max' => 200 ) ),
				'selectors' => array( $wrap => '--sgb-bar-width: {{SIZE}}{{UNIT}};' ),
				'condition' => array( 'pg_style' => 'bars', 'pg_bar_stretch!' => 'yes' ),
			)
		);

		$add(
			true,
			'pg_bar_h',
			array(
				'label'     => 'Bar height',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 1, 'max' => 16 ) ),
				'selectors' => array( $wrap => '--sgb-bar-height: {{SIZE}}{{UNIT}};' ),
				'condition' => array( 'pg_style' => 'bars' ),
			)
		);

		$add(
			false,
			'pg_bar_r',
			array(
				'label'     => 'Bar radius',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 10 ) ),
				'selectors' => array( $wrap => '--sgb-bar-radius: {{SIZE}}{{UNIT}};' ),
				'condition' => array( 'pg_style' => 'bars' ),
			)
		);

		$add(
			false,
			'pg_bar_clr',
			array(
				'label'     => 'Bar color',
				'type'      => Controls::COLOR,
				'selectors' => array( $wrap => '--sgb-bar-color: {{VALUE}};' ),
				'condition' => array( 'pg_style' => 'bars' ),
			)
		);

		$add(
			false,
			'pg_bar_act',
			array(
				'label'     => 'Active bar color',
				'type'      => Controls::COLOR,
				'selectors' => array( $wrap => '--sgb-bar-active: {{VALUE}};' ),
				'condition' => array( 'pg_style' => 'bars' ),
			)
		);

		/* Autoplay timer: the active bar's fill, or a ring around the active dot. */
		$add(
			false,
			'pg_timer',
			array(
				'label'       => 'Autoplay timer',
				'type'        => Controls::SWITCHER,
				'default'     => 'yes',
				'description' => 'A ring around the active dot (or the active bar\'s fill) grows until the next slide. Pauses with the autoplay.',
				'condition'   => array( $auto_id => 'yes' ),
			)
		);

		$ring = array( $auto_id => 'yes', 'pg_timer' => 'yes', 'pg_style' => 'dots' );

		$add(
			false,
			'pg_ring_clr',
			array(
				'label'     => 'Ring color',
				'type'      => Controls::COLOR,
				'selectors' => array( $wrap => '--sgb-ring-color: {{VALUE}};' ),
				'condition' => $ring,
			)
		);

		$add(
			false,
			'pg_ring_w',
			array(
				'label'     => 'Ring thickness',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 1, 'max' => 6 ) ),
				'selectors' => array( $wrap => '--sgb-ring-width: {{SIZE}}{{UNIT}};' ),
				'condition' => $ring,
			)
		);

		$add(
			false,
			'pg_ring_gap',
			array(
				'label'       => 'Ring distance',
				'type'        => Controls::SLIDER,
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 10 ) ),
				'description' => 'Space between the dot and the ring.',
				'selectors'   => array( $wrap => '--sgb-ring-offset: {{SIZE}}{{UNIT}};' ),
				'condition'   => $ring,
			)
		);
	}

	/**
	 * "Read more" button style: typography, colours, border, radius and padding
	 * for the link the Post meta builder outputs for the "Read more button" meta.
	 * Call inside a section (the blocks put it in their own "Read more" section).
	 *
	 * @param Block_Base $block    Block instance.
	 * @param string     $selector Button selector, default '.sgb-readmore-btn'.
	 */
	public static function read_more_style( Block_Base $block, $selector = '.sgb-readmore-btn' ) {

		$sel = '{{WRAPPER}} ' . $selector;

		$block->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'btn_typo',
				'label'    => 'Typography',
				'selector' => $sel,
			)
		);

		$block->add_control(
			'btn_clr',
			array(
				'label'     => 'Button color',
				'type'      => Controls::COLOR,
				'selectors' => array( $sel => 'color: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'btn_bg',
			array(
				'label'     => 'Button background',
				'type'      => Controls::COLOR,
				'selectors' => array( $sel => 'background: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'btn_hclr',
			array(
				'label'     => 'Hover color',
				'type'      => Controls::COLOR,
				'selectors' => array( $sel . ':hover' => 'color: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'btn_hbg',
			array(
				'label'     => 'Hover background',
				'type'      => Controls::COLOR,
				'selectors' => array( $sel . ':hover' => 'background: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'btn_bdc',
			array(
				'label'     => 'Button border color',
				'type'      => Controls::COLOR,
				'selectors' => array( $sel => 'border-color: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'btn_hbdc',
			array(
				'label'     => 'Hover border color',
				'type'      => Controls::COLOR,
				'selectors' => array( $sel . ':hover' => 'border-color: {{VALUE}};' ),
			)
		);

		$block->add_control(
			'btn_bdw',
			array(
				'label'      => 'Border width',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 20 ) ),
				'selectors'  => array( $sel => 'border-width: {{SIZE}}{{UNIT}}; border-style: solid;' ),
			)
		);

		$block->add_control(
			'btn_rad',
			array(
				'label'      => 'Border radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'selectors'  => array( $sel => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$block->add_responsive_control(
			'btn_pd',
			array(
				'label'      => 'Button padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $sel => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		// The link is inline by default, so its padding takes no room; a margin makes it a button box.
		$block->add_responsive_control(
			'btn_mrg',
			array(
				'label'       => 'Button margin',
				'type'        => Controls::DIMENSIONS,
				'size_units'  => array( 'px', 'em' ),
				'description' => 'Also turns the link into a box (inline-block), so its padding takes room.',
				'selectors'   => array( $sel => 'display: inline-block; margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
	}
}


