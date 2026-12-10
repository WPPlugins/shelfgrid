<?php
/**
 * Product Story block: a full-photo card in the style of social "stories". The product photo fills
 * a tall card; segmented bars along the top show how many photos it has (moving across the card
 * flips through them, the arrows do it on touch screens: assets/js/hover-gallery.js). Name, rating
 * and price sit on a long gradient scrim at the bottom with a white "Add to cart" pill; the heart
 * and quick view sit under the bars. Grid or carousel. Built on the Product_Card_Kit and
 * Product_Gallery traits.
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

class Product_Story_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Product_Gallery;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-product-story';

	const KC_PREV = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m15 6-6 6 6 6"/></svg>';
	const KC_NEXT = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 6 6 6-6 6"/></svg>';

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'Red Hat Display';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-story';

	/** Text on the scrim, accent, muted text on the scrim and the photo backdrop of the default look. */
	const INK    = '#ffffff';
	const ACCENT = '#ff3d68';
	const MUTED  = 'rgba(255, 255, 255, .78)';
	const PHOTO  = '#e9e9ec';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-story/product-story.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-story';
	}

	public function get_title() {
		return 'Product Story (ShelfGrid)';
	}

	public function get_icon() {
		return 'smartphone';
	}

	public function get_keywords() {
		return [ 'product', 'card', 'story', 'stories', 'full image', 'overlay', 'gallery', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		// No Heading section: put a Heading / Button block next to it.
		// Products popover (the query + the category filter switch), then Image Size below it.
		$this->register_query_controls(
			8,
			'latest',
			function () {
				$this->add_query_filter_controls();
			},
			function () {
				$this->add_kit_image_controls( '3/4', 'cover', [ 'size' ] );
			}
		);

		$this->register_kit_card_controls(
			[ 'show_badges', 'show_category', 'show_rating', 'show_wishlist', 'show_quickview', 'show_cart' ],
			[],
			function () {
				$this->add_control( 'gallery_max', [
					'label'       => 'Photos per Card',
					'type'        => Controls::NUMBER,
					'inline'      => true,
					'default'     => 5,
					'min'         => 2,
					'max'         => 8,
					'separator'   => 'before',
					'description' => 'The main photo, then gallery photos. One bar per photo.',
				] );
			}
		);
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, the card box).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'slider', [ 4, 3, 1 ], [ 14, 10 ] );
		$this->add_general_style_controls();
		$this->add_kit_image_controls( '3/4', 'cover', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per card part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		$this->register_kit_paging_style_controls();
		$this->register_slider_style_controls(
			function () {
				$this->add_arrow_top_control( 50 );
			}
		);

		$this->set_control_defaults(
			[
				'arrow_offset' => [ 'default' => self::px( -52 ), 'tablet_default' => self::px( 6 ) ],
			]
		);

		// Not offered on this block: the 3:4 ratio (Image > Height overrides it), the default quick
		// view template and two-line titles (Title > Line Clamp). Hidden rather than removed, so
		// their defaults still write the CSS.
		foreach ( [ 'image_ratio', 'quickview_template', 'title_lines' ] as $id ) {
			$this->controls[ $id ]['type'] = Controls::HIDDEN;
			unset( $this->controls[ $id ]['condition'] );
		}
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, colour, spacing and shadow of the story look is a
	 * control default here; product-story.css keeps behaviour and structure only. Selectors start
	 * with {{WRAPPER}} .shelfgrid-story, so they outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** Card box, inside General after Gap. */
	protected function add_general_style_controls() {
		$c = self::C;
		$this->add_control( 'card_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'card_bg', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'default'     => self::PHOTO,
			'description' => 'Shows while the photo loads.',
			'selectors'   => [ $c => 'background: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'card_radius', [
			'label'          => 'Radius',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'        => self::px( 20 ),
			'mobile_default' => self::px( 16 ),
			'selectors'      => [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Image ----------------------------------------------------------- */
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$media = $c . ' .shelfgrid-kc__media';
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'vh' ],
			'range'       => [ 'px' => [ 'min' => 160, 'max' => 800 ], 'vh' => [ 'min' => 20, 'max' => 90 ] ],
			'description' => 'Empty keeps the 3:4 story shape.',
			'selectors'   => [ $media => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( 'cover' );
		$this->add_control( 'image_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::PHOTO,
			'selectors' => [ $media => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'image_zoom', [
			'label'     => 'Hover Zoom',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 1, 'max' => 1.3, 'step' => 0.01 ] ],
			'default'   => [ 'size' => 1.03, 'unit' => 'px' ],
			'selectors' => [ $c . ':hover .shelfgrid-kc__media img' => 'transform: scale({{SIZE}});' ],
		] );
		$this->end_controls_section();

		/* Photo bars and arrows ------------------------------------------- */
		$this->start_controls_section( 'section_bars_style', [ 'label' => 'Photo Bars & Arrows', 'tab' => Controls::TAB_STYLE ] );
		$bars = $c . ' .shelfgrid-story__bars';
		$this->add_control( 'bars_offset', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $bars => 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'bars_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 12 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $bars => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'bars_height', [
			'label'      => 'Bar Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 8 ] ],
			'default'    => self::px( 3 ),
			'selectors'  => [ $bars . ' span' => 'height: {{SIZE}}{{UNIT}}; border-radius: 2px; box-shadow: 0 0 4px rgba(0, 0, 0, .25);' ],
		] );
		$this->add_control( 'bars_color', [
			'label'     => 'Bar',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(255, 255, 255, .45)',
			'selectors' => [ $bars . ' span' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'bars_active', [
			'label'     => 'Current Bar',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $bars . ' span.is-active' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'bars_scrim', [
			'label'       => 'Top Shade',
			'type'        => Controls::COLOR,
			'default'     => 'rgba(0, 0, 0, .28)',
			'description' => 'A light shade under the bars so they read on pale photos.',
			'selectors'   => [ $c . '.has-gallery .shelfgrid-story__frame::before' => 'background: linear-gradient({{VALUE}}, transparent);' ],
		] );
		$nav = $c . ' .shelfgrid-story__nav';
		$this->add_control( 'nav_heading', [ 'label' => 'Arrows', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'nav_top', [
			'label'       => 'Top',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 40, 'max' => 300 ] ],
			'default'     => self::px( 142 ),
			'description' => 'Below the heart and quick view.',
			'selectors'   => [ $nav => 'top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'nav_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 48 ] ],
			'default'    => self::px( 30 ),
			'selectors'  => [ $nav . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; padding: calc({{SIZE}}{{UNIT}} / 5); border-radius: 50%;' ],
		] );
		$this->add_control( 'nav_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $nav . ', ' . $nav . ':hover, ' . $nav . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'nav_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0, 0, 0, .35)',
			'selectors' => [ $nav . ' svg' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'nav_bg_hover', [
			'label'     => 'Hover Background',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0, 0, 0, .55)',
			'selectors' => [ $nav . ':hover svg' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Badges & icons row (under the bars) ----------------------------- */
		$side = $c . ' .shelfgrid-story__side';

		/* Badges ---------------------------------------------------------- */
		$this->start_controls_section( 'section_badges_style', [ 'label' => 'Badges', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_badges' => 'yes' ] ] );
		$badge = $c . ' .shelfgrid-kc__badge';
		$this->add_part_typography( 'badge_typo', $badge, [ 'font_size' => [ 'default' => self::px( 10 ) ] ] );
		$this->add_control( 'badge_color', [
			'label'     => 'Sale / Featured Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $badge => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_sale_bg', [
			'label'     => 'Sale Background',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $c . ' .shelfgrid-kc__badge--sale' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_hot_bg', [
			'label'     => 'Featured Background',
			'type'      => Controls::COLOR,
			'default'   => '#ff5a36',
			'selectors' => [ $c . ' .shelfgrid-kc__badge--hot' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_new_bg', [
			'label'     => 'New Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $c . ' .shelfgrid-kc__badge--new' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_new_color', [
			'label'     => 'New Text',
			'type'      => Controls::COLOR,
			'default'   => '#121212',
			'selectors' => [ $c . ' .shelfgrid-kc__badge--new' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 4, 9, 4, 9 ),
			'separator'  => 'before',
			'selectors'  => [ $badge => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'badge_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'selectors'  => [ $badge => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Category -------------------------------------------------------- */
		$this->start_controls_section( 'section_category_style', [ 'label' => 'Category', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_category' => 'yes' ] ] );
		$this->add_part_typography( 'cat_typo', $c . ' .shelfgrid-kc__cat', [
			'font_size'      => [ 'default' => self::px( 12 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.04, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->add_hover_colors( 'cat', $c . ' .shelfgrid-kc__cat', $c . ' .shelfgrid-kc__cat:hover', self::MUTED, '#ffffff' );
		$this->end_controls_section();

		/* Rating ---------------------------------------------------------- */
		$this->start_controls_section( 'section_rating_style', [ 'label' => 'Rating', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_rating' => 'yes' ] ] );
		$this->add_part_typography( 'rating_typo', $c . ' .shelfgrid-kc__rating', [ 'font_size' => [ 'default' => self::px( 13 ) ] ] );
		$this->add_control( 'rating_star', [
			'label'     => 'Star',
			'type'      => Controls::COLOR,
			'default'   => '#f5b301',
			'selectors' => [ $c . ' .shelfgrid-kc__rating > svg' => 'fill: {{VALUE}};' ],
		] );
		$this->add_control( 'rating_value_color', [
			'label'     => 'Score',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $c . ' .shelfgrid-kc__rating b' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'rating_color', [
			'label'     => 'Count',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $c . ' .shelfgrid-kc__rating' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Text panel (bottom scrim) --------------------------------------- */
		$this->start_controls_section( 'section_info_style', [ 'label' => 'Text Panel', 'tab' => Controls::TAB_STYLE ] );
		$info = $c . ' .shelfgrid-story__info';
		$this->add_control( 'story_scrim', [
			'label'       => 'Scrim Strength',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%' ],
			'range'       => [ '%' => [ 'min' => 40, 'max' => 90 ] ],
			'default'     => [ 'size' => 72, 'unit' => '%' ],
			'description' => 'How dark the gradient behind the text gets (a soft falloff, no hard edge).',
			'selectors'   => [ $info => 'background: linear-gradient(to top, rgb(0 0 0 / {{SIZE}}%) 0%, rgb(0 0 0 / calc({{SIZE}}% * .55)) 32%, rgb(0 0 0 / 0) 100%);' ],
		] );
		$this->add_control( 'info_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $info => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'info_padding', [
			'label'       => 'Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px', 'em' ],
			'default'     => self::dims( 90, 14, 14, 14 ),
			'description' => 'The top padding is the scrim\'s fade above the text.',
			'selectors'   => [ $info => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'info_gap', [
			'label'      => 'Space Between Lines',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $info => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'title_typo', $c . ' .shelfgrid-kc__title', [
			'font_size'   => [ 'default' => self::px( 19 ) ],
			'font_weight' => [ 'default' => '700' ],
			'line_height' => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ],
		] );
		$this->add_responsive_control( 'title_clamp', [
			'label'       => 'Line Clamp',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 6, 'step' => 1 ] ],
			'default'     => [ 'size' => 2, 'unit' => 'px' ],
			'description' => 'Longer titles are cut after this many lines with "…".',
			'selectors'   => [ $c . ' .shelfgrid-kc__title a' => '-webkit-line-clamp: {{SIZE}}; line-clamp: {{SIZE}};' ],
		] );
		$this->add_hover_colors( 'title', $c . ' .shelfgrid-kc__title a', $c . ' .shelfgrid-kc__title a:hover', self::INK, '#ffffff' );
		$this->add_control( 'title_underline', [
			'label'       => 'Hover Underline',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'selectors'   => [ $c . ' .shelfgrid-kc__title a:hover' => 'text-decoration: underline; text-underline-offset: 3px;' ],
		] );
		$this->add_control( 'title_shadow', [
			'label'       => 'Text Shadow',
			'type'        => Controls::COLOR,
			'default'     => 'rgba(0, 0, 0, .25)',
			'description' => 'A soft glow behind the name, for pale photos.',
			'selectors'   => [ $c . ' .shelfgrid-kc__title' => 'text-shadow: 0 1px 8px {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'price_typo', $c . ' .shelfgrid-kc__price', [ 'font_size' => [ 'default' => self::px( 17 ) ] ] );
		$this->add_control( 'price_color', [
			'label'     => 'Price',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $c . ' .shelfgrid-kc__price' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_sale_color', [
			'label'     => 'Sale Price',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $c . ' .shelfgrid-kc__price ins' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_color', [
			'label'     => 'Old Price',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $c . ' .shelfgrid-kc__price del' => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'price_space', [
			'label'       => 'Space Above',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'     => self::px( 6 ),
			'separator'   => 'before',
			'description' => 'Above the price and add to cart row.',
			'selectors'   => [ $c . ' .shelfgrid-story__foot' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Icons (wishlist / quick view) ----------------------------------- */
		$this->start_controls_section( 'section_icons_style', [
			'label'      => 'Icons',
			'tab'        => Controls::TAB_STYLE,
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'show_wishlist', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_quickview', 'operator' => '===', 'value' => 'yes' ],
				],
			],
		] );
		$stack = $c . ' .shelfgrid-story__icons';
		$icon  = $stack . ' .shelfgrid-kc__icon';
		$this->add_control( 'side_top', [
			'label'       => 'Top Offset',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'     => self::px( 22 ),
			'description' => 'The badges and icons row, under the bars.',
			'selectors'   => [ $side => 'top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'side_offset', [
			'label'      => 'Side Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $side => 'right: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icons_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $stack => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'icon_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 56 ] ],
			'default'    => self::px( 36 ),
			'selectors'  => [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_glyph_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 28 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ $icon . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'icon_style_tabs' );
		$this->start_controls_tab( 'icon_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'icon_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $icon => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0, 0, 0, .32)',
			'selectors' => [ $icon => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'icon_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'icon_color_hover', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $icon . ':hover, ' . $icon . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0, 0, 0, .5)',
			'selectors' => [ $icon . ':hover, ' . $icon . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'icon_blur', [
			'label'      => 'Blur',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 24 ] ],
			'default'    => self::px( 6 ),
			'separator'  => 'before',
			'selectors'  => [ $icon => '-webkit-backdrop-filter: blur({{SIZE}}{{UNIT}}); backdrop-filter: blur({{SIZE}}{{UNIT}});' ],
		] );
		$this->add_control( 'icon_wish_active', [
			'label'     => 'Wishlisted Heart',
			'type'      => Controls::COLOR,
			'default'   => '#ff5c7a',
			'condition' => [ 'show_wishlist' => 'yes' ],
			'selectors' => [ $stack . ' .shelfgrid-kc__wish.is-active' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Add to Cart (white pill) ---------------------------------------- */
		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Add to Cart', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes' ] ] );
		$btn = $c . ' .shelfgrid-kc__cart--pill';
		$this->add_part_typography( 'cart_typo', $btn, [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '700' ], 'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ] ] );
		$this->start_controls_tabs( 'cart_style_tabs' );
		$this->start_controls_tab( 'cart_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'cart_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#121212',
			'selectors' => [ $btn . ', ' . $btn . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $btn . ', ' . $btn . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'cart_color_hover', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $btn . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $btn . ':hover' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_added', [ 'label' => 'Added' ] );
		$this->add_control( 'cart_added_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $btn . '.added' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_added_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#22c55e',
			'selectors' => [ $btn . '.added' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'cart_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'    => self::px( 999 ),
			'separator'  => 'before',
			'selectors'  => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 26, 'max' => 64 ] ],
			'default'    => self::px( 38 ),
			// The pill's flex box rides on its height, which always has a value.
			'selectors'  => [ $btn => 'display: inline-flex; align-items: center; margin: 0; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 0, 14, 0, 14 ),
			'selectors'  => [ $btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_gap', [
			'label'      => 'Icon Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $btn => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 28 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $btn . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$images = $this->hover_gallery_images( $product, $s['image_size'], (int) $s['gallery_max'] );
		$extra  = '';
		if ( $images ) {
			if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
				wp_enqueue_script( 'shelfgrid-hover-gallery' );
			}
			$extra = '<div class="shelfgrid-story__bars shelfgrid-d-flex" aria-hidden="true">' . str_repeat( '<span data-shelfgrid-gallery-bar></span>', count( $images ) ) . '</div>'
				/* translators: %s: product name. */
				. '<button type="button" class="shelfgrid-story__nav shelfgrid-story__nav--prev" data-shelfgrid-gallery-prev aria-label="' . esc_attr( sprintf( __( 'Previous photo of %s', 'shelfgrid' ), $product->get_name() ) ) . '">' . self::KC_PREV . '</button>'
				/* translators: %s: product name. */
				. '<button type="button" class="shelfgrid-story__nav shelfgrid-story__nav--next" data-shelfgrid-gallery-next aria-label="' . esc_attr( sprintf( __( 'Next photo of %s', 'shelfgrid' ), $product->get_name() ) ) . '">' . self::KC_NEXT . '</button>';
		}
		$open  = preg_replace( '/^<div /', '<div data-shelfgrid-gallery-scope ', $this->kit_card_open( $product, 'shelfgrid-story' . ( $images ? ' has-gallery' : '' ) ) );
		$icons = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s );

		return $open
			. '<div class="shelfgrid-story__frame"' . self::hover_gallery_attr( $images ) . '>'
				// data-shelfgrid-gallery-link: moving over the photo link still flips photos (other links don't).
				. '<a class="shelfgrid-kc__media" href="' . esc_url( $product->get_permalink() ) . '" tabindex="-1" aria-hidden="true" data-shelfgrid-gallery-link>'
					. $product->get_image( $s['image_size'], [ 'class' => 'shelfgrid-kc__img', 'data-shelfgrid-gallery-img' => '1' ] )
				. '</a>'
				. $extra
				. '<div class="shelfgrid-story__side shelfgrid-d-flex">' . $this->kit_badges_html( $product, $s ) . ( $icons ? '<div class="shelfgrid-story__icons shelfgrid-d-flex">' . $icons . '</div>' : '' ) . '</div>'
				. '<div class="shelfgrid-story__info shelfgrid-d-flex">'
					. '<div class="shelfgrid-story__meta shelfgrid-d-flex">' . $this->kit_category_html( $product, $s ) . $this->kit_rating_html( $product, $s ) . '</div>'
					. $this->kit_title_html( $product )
					. '<div class="shelfgrid-story__foot shelfgrid-d-flex">' . $this->kit_price_html( $product ) . $this->kit_cart_html( $product, $s, 'pill' ) . '</div>'
				. '</div>'
			. '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Story_Block() );
	}
);
