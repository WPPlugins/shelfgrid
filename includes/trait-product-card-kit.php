<?php
/**
 * Product card kit, shared by the designed card blocks (Spotlight, Editorial, Bento, Luxe, Pop,
 * Deal, Quick Add, Spec, Swiss, Neo, Clay, Glow, Tilt, Glass, Mono, Studio, Index, Frame, Tint,
 * Tag, Story, Split, the list blocks Rows, Ranked, Order, Shortlists, and Lookbook).
 *
 * Every design is built from the same parts, so one set of controls and one stylesheet base
 * (assets/card-kit.css) serve them all; each block adds its own look on top:
 *
 *   .shelfgrid-kc                     card root (data-product-id)
 *   .shelfgrid-kc__media              image link: img.shelfgrid-kc__img + img.shelfgrid-kc__img2 (second image, fades in on hover)
 *   .shelfgrid-kc__badges             sale (-20%) / hot (featured) / new pills
 *   .shelfgrid-kc__wish               wishlist heart: a stand-in that only remembers the choice in the
 *                                 visitor's browser (assets/js/card-kit.js), until a wishlist plugin is wired in
 *   .shelfgrid-kc__qv                 quick view: a stand-in link to the product page
 *   .shelfgrid-kc__cart               WooCommerce AJAX add to cart (icon / pill / text / round)
 *   .shelfgrid-kc__cat · __title · __rating · __price · __swatches · __excerpt
 *
 * Design choices follow common product-list research: a fixed image → title → price → action
 * order, a second image on hover, and actions that never depend on hover alone (they stay
 * visible on touch screens and appear on keyboard focus).
 *
 * The look is driven by CSS variables the Design controls write on the wrapper (--kc-accent,
 * --kc-ink, --kc-muted, --kc-card, --kc-media, --kc-radius, --kc-media-radius, --kc-btn,
 * --kc-btn-ink); each block's stylesheet sets their defaults under :where().
 *
 * Needs the Product_Query and Carousel_Layout traits on the same block.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Product_Card_Kit {

	/* ---------------------------------------------------------------------
	 * Controls.
	 * ------------------------------------------------------------------ */

	/**
	 * Heading row: title on the left, "View all" link on the right.
	 *
	 * @param string $title Default title.
	 * @param string $link  Default link text.
	 */
	protected function register_kit_heading_controls( $title, $link = 'View all' ) {
		$this->start_controls_section( 'section_heading', [ 'label' => 'Heading' ] );
		$this->add_control( 'heading', [
			'label'       => 'Title',
			'type'        => Controls::TEXT,
			'default'     => $title,
			'description' => 'Empty hides the heading row.',
		] );
		$this->add_control( 'heading_tag', [
			'label'   => 'HTML Tag',
			'type'    => Controls::SELECT,
			'inline'  => true,
			'default' => 'h2',
			'options' => [ 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'div' => 'div' ],
		] );
		$this->add_control( 'link_text', [
			'label'       => 'Link Text',
			'type'        => Controls::TEXT,
			'default'     => $link,
			'description' => 'Empty hides the link.',
		] );
		$this->add_control( 'link_url', [
			'label'       => 'Link',
			'type'        => Controls::URL,
			'placeholder' => 'Shop page when empty',
			'condition'   => [ 'link_text!' => '' ],
		] );
		$this->end_controls_section();
	}

	/**
	 * Image size / ratio / fit, added to the block's Layout section.
	 *
	 * @param string   $ratio Default ratio (CSS aspect-ratio value).
	 * @param string   $fit   Default object-fit.
	 * @param string[] $parts Which controls: size, ratio, fit (e.g. [ 'size' ] in the query popover).
	 */
	protected function add_kit_image_controls( $ratio, $fit = 'cover', array $parts = [ 'size', 'ratio', 'fit' ] ) {
		if ( in_array( 'size', $parts, true ) ) {
			$this->add_kit_image_size_control();
		}
		if ( in_array( 'ratio', $parts, true ) ) {
			$this->add_kit_image_ratio_control( $ratio );
		}
		if ( in_array( 'fit', $parts, true ) ) {
			$this->add_kit_image_fit_control( $fit );
		}
	}

	protected function add_kit_image_size_control() {
		$this->add_control( 'image_size', [
			'label'     => 'Image Size',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'woocommerce_single',
			'options'   => [ 'woocommerce_thumbnail' => 'Shop thumbnail', 'woocommerce_single' => 'Shop single', 'medium_large' => 'Medium large', 'large' => 'Large' ],
			'separator' => 'before',
		] );
	}

	protected function add_kit_image_ratio_control( $ratio ) {
		$this->add_control( 'image_ratio', [
			'label'     => 'Image Ratio',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => $ratio,
			'options'   => [ '1/1' => '1:1', '4/5' => '4:5', '3/4' => '3:4', '7/8' => '7:8', '4/3' => '4:3', 'auto' => 'Original' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-kc__media' => 'aspect-ratio: {{VALUE}};' ],
		] );
	}

	protected function add_kit_image_fit_control( $fit ) {
		$this->add_control( 'image_fit', [
			'label'     => 'Image Fit',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => $fit,
			'options'   => [ 'cover' => 'Cover', 'contain' => 'Contain' ],
			'condition' => [ 'image_ratio!' => 'auto' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-kc__media img' => 'object-fit: {{VALUE}};' ],
		] );
	}

	/**
	 * The Card section: which parts show, and the badge texts.
	 *
	 * @param array $on    Parts switched on by default (keys below or in $extra); the rest default off.
	 * @param array         $extra Block-specific part switches, id => label, listed first.
	 * @param callable|null $after Adds block-specific controls at the end of the section.
	 */
	protected function register_kit_card_controls( array $on, array $extra = [], $after = null ) {
		$parts = $extra + [
			'show_second_image' => 'Second Image on Hover',
			'show_badges'       => 'Badges (sale / hot / new)',
			'show_category'     => 'Category',
			'show_rating'       => 'Rating',
			'show_swatches'     => 'Colour Swatches',
			'show_excerpt'      => 'Short Description',
			'show_wishlist'     => 'Wishlist Button',
			'show_quickview'    => 'Quick View Button',
			'show_cart'         => 'Add to Cart',
		];
		$this->start_controls_section( 'section_card', [ 'label' => 'Card' ] );
		foreach ( $parts as $id => $label ) {
			$this->add_control( $id, [
				'label'   => $label,
				'type'    => Controls::SWITCHER,
				'default' => in_array( $id, $on, true ) ? 'yes' : '',
			] );
		}
		$this->add_control( 'quickview_template', [
			'label'       => 'Quick View Template',
			'type'        => Controls::REMOTE_SELECT,
			'endpoint'    => 'shelfgrid-qv-templates',
			'placeholder' => 'Default template',
			'description' => 'Empty uses the default (ShelfGrid → Quick View Templates).',
			'condition'   => [ 'show_quickview' => 'yes' ],
		] );
		$this->add_control( 'kit_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Quick View opens the chosen template in a popup. The wishlist is a stand-in: the heart is remembered in the visitor\'s browser only.',
		] );
		$this->add_control( 'badge_sale', [
			'label'     => 'Sale Badge',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'percent',
			'options'   => [ 'percent' => '-20%', 'text' => 'Text' ],
			'separator' => 'before',
			'condition' => [ 'show_badges' => 'yes' ],
		] );
		$this->add_control( 'badge_sale_text', [
			'label'     => 'Sale Text',
			'type'      => Controls::TEXT,
			'default'   => 'Sale',
			'condition' => [ 'show_badges' => 'yes', 'badge_sale' => 'text' ],
		] );
		$this->add_control( 'badge_hot', [
			'label'       => 'Featured Badge',
			'type'        => Controls::TEXT,
			'default'     => 'Hot',
			'description' => 'Featured products. Empty hides it.',
			'condition'   => [ 'show_badges' => 'yes' ],
		] );
		$this->add_control( 'badge_new', [
			'label'       => 'New Badge',
			'type'        => Controls::TEXT,
			'default'     => 'New',
			'description' => 'Products tagged "new". Empty hides it.',
			'condition'   => [ 'show_badges' => 'yes' ],
		] );
		$this->add_control( 'excerpt_words', [
			'label'     => 'Description Words',
			'type'      => Controls::NUMBER,
			'inline'    => true,
			'default'   => 16,
			'min'       => 4,
			'max'       => 60,
			'condition' => [ 'show_excerpt' => 'yes' ],
		] );
		$this->add_control( 'title_lines', [
			'label'     => 'Title Lines',
			'type'      => Controls::NUMBER,
			'inline'    => true,
			'default'   => 2,
			'min'       => 1,
			'max'       => 4,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-kc__title a' => '-webkit-line-clamp: {{VALUE}}; line-clamp: {{VALUE}};' ],
		] );
		if ( $after ) {
			$after();
		}
		$this->end_controls_section();
	}

	/**
	 * Pagination section (Content tab, grid layout): load more, infinite scroll, numbers (AJAX),
	 * previous / next (AJAX) or numbers with a page reload. Products Per Page sets the page size.
	 */
	protected function register_kit_pagination_controls() {
		$this->start_controls_section( 'section_pagination', [ 'label' => 'Pagination', 'condition' => [ 'layout!' => 'slider', 'theme_builder!' => 'yes' ] ] );
		$this->add_control( 'pagination', [
			'label'       => 'Pagination',
			'type'        => Controls::SELECT,
			'default'     => '',
			'options'     => [
				''             => 'None',
				'load_more'    => 'Load More Button',
				'infinite'     => 'Infinite Scroll',
				'numbers_ajax' => 'Numbers (AJAX)',
				'prev_next'    => 'Previous / Next (AJAX)',
				'numbers'      => 'Numbers (page reload)',
			],
			'description' => 'Products Per Page (Query) is the page size.',
		] );
		$this->add_control( 'load_more_text', [
			'label'     => 'Button Text',
			'type'      => Controls::TEXT,
			'default'   => 'Load more',
			'condition' => [ 'pagination' => [ 'load_more', 'infinite' ] ],
		] );
		$this->add_control( 'prev_text', [
			'label'     => 'Previous Text',
			'type'      => Controls::TEXT,
			'default'   => 'Previous',
			'condition' => [ 'pagination' => [ 'prev_next', 'numbers_ajax', 'numbers' ] ],
		] );
		$this->add_control( 'next_text', [
			'label'     => 'Next Text',
			'type'      => Controls::TEXT,
			'default'   => 'Next',
			'condition' => [ 'pagination' => [ 'prev_next', 'numbers_ajax', 'numbers' ] ],
		] );
		$this->end_controls_section();
	}

	/**
	 * Style tab: Filter (category tabs) and Pagination sections.
	 */
	protected function register_kit_paging_style_controls() {
		$align = [ 'flex-start' => 'Left', 'center' => 'Center', 'flex-end' => 'Right' ];

		$this->start_controls_section( 'section_filter_style', [ 'label' => 'Category Filter', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'category_filter' => 'yes', 'source' => 'categories' ] ] );
		$this->add_control( 'filter_align', [
			'label'     => 'Alignment',
			'type'      => Controls::SELECT,
			'default'   => 'flex-start',
			'options'   => $align,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-kc-filter' => 'justify-content: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'filter_typo', 'label' => 'Typography', 'selector' => '{{WRAPPER}} .shelfgrid-kc-filter__tab' ] );
		$this->add_control( 'filter_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-kc-filter .shelfgrid-kc-filter__tab' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'filter_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-kc-filter .shelfgrid-kc-filter__tab' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'filter_active_color', [
			'label'     => 'Active Text',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-kc-filter .shelfgrid-kc-filter__tab:hover, {{WRAPPER}} .shelfgrid-kc-filter .shelfgrid-kc-filter__tab.is-active' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'filter_active_bg', [
			'label'     => 'Active Background',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-kc-filter .shelfgrid-kc-filter__tab:hover, {{WRAPPER}} .shelfgrid-kc-filter .shelfgrid-kc-filter__tab.is-active' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'filter_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'separator'  => 'before',
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-kc-filter__tab' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'filter_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-kc-filter' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'filter_space', [
			'label'      => 'Space Below',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-kc-filter' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		// Also styles the theme-builder archive's page links (Query > Pagination on an archive template).
		$tb = '{{WRAPPER}} .shelfgrid-tb-pagination .woocommerce-pagination ul.page-numbers li';
		$this->start_controls_section( 'section_pagination_style', [
			'label'      => 'Pagination',
			'tab'        => Controls::TAB_STYLE,
			'condition'  => [ 'layout!' => 'slider' ],
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'pagination', 'operator' => '!==', 'value' => '' ],
					[ 'terms' => [
						[ 'name' => 'theme_builder', 'operator' => '===', 'value' => 'yes' ],
						[ 'name' => 'tb_source', 'operator' => '===', 'value' => 'archive' ],
						[ 'name' => 'tb_pagination', 'operator' => '===', 'value' => 'yes' ],
					] ],
				],
			],
		] );
		$this->add_control( 'pagi_align', [
			'label'     => 'Alignment',
			'type'      => Controls::SELECT,
			'default'   => 'center',
			'options'   => $align,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-kc-pagination, {{WRAPPER}} .shelfgrid-tb-pagination' => 'justify-content: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'pagi_typo', 'label' => 'Typography', 'selector' => '{{WRAPPER}} .shelfgrid-kc-pagination .shelfgrid-kc-page, ' . $tb . ' .page-numbers' ] );
		$this->add_control( 'pagi_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-kc-pagination .shelfgrid-kc-page, ' . $tb . ' .page-numbers' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'pagi_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-kc-pagination .shelfgrid-kc-page, ' . $tb . ' .page-numbers' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'pagi_active_color', [
			'label'     => 'Active / Hover Text',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .shelfgrid-kc-pagination a.shelfgrid-kc-page:hover, {{WRAPPER}} .shelfgrid-kc-pagination .shelfgrid-kc-page.is-active, ' . $tb . ' a.page-numbers:hover, ' . $tb . ' .page-numbers.current' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'pagi_active_bg', [
			'label'     => 'Active / Hover Background',
			'type'      => Controls::COLOR,
			'selectors' => [
				'{{WRAPPER}} .shelfgrid-kc-pagination a.shelfgrid-kc-page:hover, {{WRAPPER}} .shelfgrid-kc-pagination .shelfgrid-kc-page.is-active' => 'background: {{VALUE}};',
				$tb . ' a.page-numbers:hover, ' . $tb . ' .page-numbers.current' => 'background: {{VALUE}}; border-color: {{VALUE}};',
			],
		] );
		$this->add_control( 'pagi_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'separator'  => 'before',
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-kc-page, ' . $tb . ' .page-numbers' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'pagi_space', [
			'label'      => 'Space Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-kc-pagination, {{WRAPPER}} .shelfgrid-tb-pagination' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/**
	 * Design section (Style tab): colours, radius and fonts as CSS variables, plus title /
	 * price typography. Defaults for the variables live in the block's stylesheet; these
	 * controls start empty unless $defaults gives a value.
	 *
	 * @param array $defaults font_heading, font_body (Google font names); heading_row => false drops the
	 *                        heading-row colour and typography (blocks without the Heading section).
	 */
	protected function register_kit_style_controls( array $defaults ) {
		$this->start_controls_section( 'section_design', [ 'label' => 'Design', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'font_heading', [
			'label'     => 'Heading Font',
			'type'      => Controls::FONT,
			'default'   => $defaults['font_heading'],
			'selectors' => [
				'{{WRAPPER}} .shelfgrid-kc__title, {{WRAPPER}} .shelfgrid-kc-head__title' => 'font-family: {{VALUE}};',
				// Also as a variable, for design details set in the heading face (e.g. the Marquee band).
				'{{WRAPPER}}' => '--kc-font-heading: {{VALUE}};',
			],
		] );
		$this->add_control( 'font_body', [
			'label'     => 'Body Font',
			'type'      => Controls::FONT,
			'default'   => $defaults['font_body'],
			'selectors' => [ '{{WRAPPER}}' => 'font-family: {{VALUE}};' ],
		] );
		$vars = [
			'kc_head'    => [ 'Heading Color', '--kc-head', 'Heading row title and link (they sit on the page, not on a card).' ],
			'kc_accent'  => [ 'Accent', '--kc-accent', 'Badges, links, hovers.' ],
			'kc_ink'     => [ 'Text', '--kc-ink', '' ],
			'kc_muted'   => [ 'Muted Text', '--kc-muted', 'Category, rating count, old price.' ],
			'kc_card'    => [ 'Card Background', '--kc-card', '' ],
			'kc_media'   => [ 'Image Background', '--kc-media', '' ],
			'kc_btn'     => [ 'Button Background', '--kc-btn', '' ],
			'kc_btn_ink' => [ 'Button Text / Icon', '--kc-btn-ink', '' ],
		];
		$heading_row = false !== ( $defaults['heading_row'] ?? true );
		if ( ! $heading_row ) {
			unset( $vars['kc_head'] );
		}
		foreach ( $vars as $id => list( $label, $var, $help ) ) {
			$this->add_control( $id, [
				'label'       => $label,
				'type'        => Controls::COLOR,
				'description' => $help,
				'separator'   => array_key_first( $vars ) === $id ? 'before' : '',
				'selectors'   => [ '{{WRAPPER}}' => $var . ': {{VALUE}};' ],
			] );
		}
		$this->add_control( 'kc_radius', [
			'label'      => 'Card Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'separator'  => 'before',
			'selectors'  => [ '{{WRAPPER}}' => '--kc-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'kc_media_radius', [
			'label'      => 'Image Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'selectors'  => [ '{{WRAPPER}}' => '--kc-media-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'      => 'kc_title_typography',
			'label'     => 'Title Typography',
			'selector'  => '{{WRAPPER}} .shelfgrid-kc__title',
			'separator' => 'before',
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'     => 'kc_price_typography',
			'label'    => 'Price Typography',
			'selector' => '{{WRAPPER}} .shelfgrid-kc__price',
		] );
		if ( $heading_row ) {
			$this->add_group_control( Group_Controls::TYPOGRAPHY, [
				'name'     => 'kc_heading_typography',
				'label'    => 'Heading Typography',
				'selector' => '{{WRAPPER}} .shelfgrid-kc-head__title',
			] );
		}
		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Rendering.
	 * ------------------------------------------------------------------ */

	const KC_HEART = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M19.5 12.57 12 20l-7.5-7.43A5 5 0 1 1 12 6.01a5 5 0 1 1 7.5 6.56z"/></svg>';
	const KC_EYE   = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/></svg>';
	const KC_BAG   = '<svg class="shelfgrid-kc__i-cart" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>';
	const KC_PLUS  = '<svg class="shelfgrid-kc__i-cart" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg>';
	const KC_ARROW = '<svg class="shelfgrid-kc__i-cart" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>';
	const KC_CHECK = '<svg class="shelfgrid-kc__i-done" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg>';
	const KC_STAR  = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 .587l3.668 7.568L24 9.75l-6 6.1 1.415 8.333L12 18.9l-7.415 5.283L6 15.85l-6-6.1 8.332-1.595L12 .587z"/></svg>';

	/**
	 * Heading row + cards in the chosen layout. Blocks without a carousel override
	 * kit_layout_html().
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	public function render_kit_collection( array $s ) {
		$out = $this->kit_heading_html( $s );

		$this->kit_read_request( $s );
		$paged  = $this->kit_paging_on( $s );
		$filter = $this->kit_filter_on( $s );

		$query = $this->build_query( $s );

		if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			wp_enqueue_script( 'shelfgrid-card-kit' );
			if ( 'yes' === $s['show_cart'] ) {
				wp_enqueue_script( 'wc-add-to-cart' );
			}
		}

		$cards = [];
		$index = 0;
		foreach ( $query->posts as $post ) {
			$product = wc_get_product( $post );
			if ( $product && $product->is_visible() ) {
				$cards[] = $this->card_html( $product, $s, $index++ );
			}
		}
		if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() && ( $filter || ( $paged && 'numbers' !== (string) $s['pagination'] ) ) ) {
			wp_enqueue_script( Kit_Ajax::SCRIPT );
		}
		$results = $cards
			? $this->kit_layout_html( $cards, $s )
			: '<p class="shelfgrid-kc-empty">' . esc_html( $s['nothing_found'] ) . '</p>';

		// Every card-kit block gets the same wrapper and stored-settings key, so AJAX paging, the
		// category tabs and the Product Filters extension can all render it again via Kit_Ajax.
		$type = $paged ? (string) $s['pagination'] : '';
		$data = Kit_Ajax::box_data( $this->get_block_name(), $this->kit_saved_attributes(), $type );

		return $out . sprintf(
			'<div class="shelfgrid-kc-paged" data-shelfgrid-kc="%1$s" data-term="%2$d">%3$s<div class="shelfgrid-kc-results">%4$s</div>%5$s</div>',
			esc_attr( wp_json_encode( $data ) ),
			$this->kit_term,
			$filter ? $this->kit_filter_html( $s ) : '',
			$results,
			$paged ? $this->kit_pagination_html( $s, (int) $query->max_num_pages ) : ''
		);
	}

	/**
	 * The attributes saved in the block comment, without the defaults WordPress fills in before
	 * rendering (hundreds of Style values). Kit_Ajax renders the block again from these, and the
	 * defaults come back on their own, so the next page looks the same.
	 *
	 * @return array
	 */
	protected function kit_saved_attributes() {
		$block = $this->block_instance;
		if ( $block instanceof \WP_Block && isset( $block->parsed_block['attrs'] ) && is_array( $block->parsed_block['attrs'] ) ) {
			return $block->parsed_block['attrs'];
		}
		return (array) $this->attributes;
	}

	/** @return string Page URL for this block's page $page (and current filter category). */
	protected function kit_page_url( array $s, $page ) {
		$id   = (string) $s['_id'];
		$base = Kit_Ajax::$request['url'] ?? '';
		if ( ! $base ) {
			$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : wp_parse_url( home_url(), PHP_URL_HOST );
			$uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
			$base = ( is_ssl() ? 'https://' : 'http://' ) . $host . $uri;
		}
		$url = remove_query_arg( [ 'sgp_' . $id, 'sgc_' . $id ], $base );
		if ( $this->kit_term ) {
			$url = add_query_arg( 'sgc_' . $id, $this->kit_term, $url );
		}
		if ( $page > 1 ) {
			$url = add_query_arg( 'sgp_' . $id, (int) $page, $url );
		}
		return $url;
	}

	/** @return string Category tabs (escaped). */
	protected function kit_filter_html( array $s ) {
		$id   = (string) $s['_id'];
		$tabs = [ 0 => (string) ( $s['filter_all_text'] ?? 'All' ) ];
		foreach ( $this->kit_filter_terms( $s ) as $term_id ) {
			$term = get_term( $term_id, 'product_cat' );
			if ( $term && ! is_wp_error( $term ) ) {
				$tabs[ $term_id ] = $term->name;
			}
		}
		$base = remove_query_arg( [ 'sgp_' . $id, 'sgc_' . $id ], $this->kit_page_url( $s, 1 ) );
		$html = '';
		foreach ( $tabs as $term_id => $name ) {
			$on    = (int) $term_id === $this->kit_term;
			$html .= sprintf(
				'<a class="shelfgrid-kc-filter__tab shelfgrid-d-inline-flex%1$s" href="%2$s" data-term="%3$d" aria-pressed="%4$s" role="button">%5$s</a>',
				$on ? ' is-active' : '',
				esc_url( $term_id ? add_query_arg( 'sgc_' . $id, $term_id, $base ) : $base ),
				(int) $term_id,
				$on ? 'true' : 'false',
				esc_html( $name )
			);
		}
		return '<div class="shelfgrid-kc-filter shelfgrid-d-flex">' . $html . '</div>';
	}

	/** @return string Pagination (escaped), '' when everything fits on one page. */
	protected function kit_pagination_html( array $s, $max ) {
		$type = (string) $s['pagination'];
		$page = $this->kit_page;
		if ( $max < 2 ) {
			return '';
		}
		$link = function ( $n, $text, $class, $disabled = false, $current = false ) use ( $s ) {
			if ( $current ) {
				return '<span class="shelfgrid-kc-page shelfgrid-d-inline-flex ' . $class . ' is-active" aria-current="page">' . esc_html( $text ) . '</span>';
			}
			return sprintf(
				'<a class="shelfgrid-kc-page shelfgrid-d-inline-flex %1$s%2$s" href="%3$s" data-shelfgrid-kc-page="%4$d"%5$s>%6$s</a>',
				$class,
				$disabled ? ' is-disabled' : '',
				esc_url( $this->kit_page_url( $s, $n ) ),
				(int) $n,
				$disabled ? ' aria-disabled="true" tabindex="-1"' : '',
				esc_html( $text )
			);
		};

		if ( 'load_more' === $type || 'infinite' === $type ) {
			if ( $page >= $max ) {
				return '';
			}
			return sprintf(
				'<nav class="shelfgrid-kc-pagination shelfgrid-d-flex shelfgrid-kc-pagination--more" aria-label="%1$s"><a class="shelfgrid-kc-page shelfgrid-d-inline-flex shelfgrid-kc-more" href="%2$s" data-shelfgrid-kc-page="%3$d" role="button">%4$s</a></nav>',
				esc_attr__( 'Products pagination', 'shelfgrid' ),
				esc_url( $this->kit_page_url( $s, $page + 1 ) ),
				$page + 1,
				esc_html( $s['load_more_text'] )
			);
		}

		$prev  = $link( max( 1, $page - 1 ), $s['prev_text'], 'shelfgrid-kc-page--prev', $page <= 1 );
		$next  = $link( min( $max, $page + 1 ), $s['next_text'], 'shelfgrid-kc-page--next', $page >= $max );
		$items = '';
		if ( 'prev_next' !== $type ) {
			$dots = false;
			for ( $n = 1; $n <= $max; $n++ ) {
				if ( 1 === $n || $max === $n || abs( $n - $page ) <= 1 ) {
					$items .= $link( $n, (string) $n, 'shelfgrid-kc-page--num', false, $n === $page );
					$dots   = false;
				} elseif ( ! $dots ) {
					$items .= '<span class="shelfgrid-kc-page shelfgrid-d-inline-flex shelfgrid-kc-page--dots" aria-hidden="true">…</span>';
					$dots   = true;
				}
			}
		}
		return sprintf(
			'<nav class="shelfgrid-kc-pagination shelfgrid-d-flex shelfgrid-kc-pagination--%1$s" aria-label="%2$s">%3$s%4$s%5$s</nav>',
			esc_attr( str_replace( '_', '-', $type ) ),
			esc_attr__( 'Products pagination', 'shelfgrid' ),
			$prev,
			$items,
			$next
		);
	}

	/**
	 * @param string[] $cards Card markup.
	 * @param array    $s     Settings.
	 * @return string
	 */
	protected function kit_layout_html( array $cards, array $s ) {
		return $this->carousel_layout_html( $cards, $s, ( $s['heading'] ?? '' ) ?: __( 'Products', 'shelfgrid' ) );
	}

	/** @return string Heading row (escaped), '' when the title and link are empty or the block has no Heading section. */
	protected function kit_heading_html( array $s ) {
		$s     += [ 'heading' => '', 'heading_tag' => 'h2', 'link_text' => '', 'link_url' => [] ];
		$title = '';
		if ( '' !== $s['heading'] ) {
			$tag   = in_array( $s['heading_tag'], [ 'h2', 'h3', 'h4', 'div' ], true ) ? $s['heading_tag'] : 'h2';
			$title = '<' . $tag . ' class="shelfgrid-kc-head__title">' . esc_html( $s['heading'] ) . '</' . $tag . '>';
		}
		$link = '';
		if ( '' !== $s['link_text'] ) {
			$url  = ! empty( $s['link_url']['url'] ) ? $s['link_url'] : [ 'url' => wc_get_page_permalink( 'shop' ) ];
			$this->add_link_attributes( 'kc_head_link', $url );
			$this->add_render_attribute( 'kc_head_link', 'class', 'shelfgrid-kc-head__link shelfgrid-d-inline-flex' );
			$link = '<a ' . $this->get_render_attribute_string( 'kc_head_link' ) . '>' . esc_html( $s['link_text'] ) . self::KC_ARROW . '</a>';
		}
		return $title || $link ? '<div class="shelfgrid-kc-head shelfgrid-d-flex">' . $title . $link . '</div>' : '';
	}

	/**
	 * Image link with the second image (first gallery image) layered on top for the hover fade.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $s       Settings.
	 * @param string      $inside  Extra markup inside the link (e.g. a scrim).
	 * @return string
	 */
	protected function kit_media_html( \WC_Product $product, array $s, $inside = '' ) {
		$second = '';
		if ( 'yes' === $s['show_second_image'] ) {
			$ids = $product->get_gallery_image_ids();
			if ( $ids ) {
				$second = wp_get_attachment_image( (int) $ids[0], $s['image_size'], false, [ 'class' => 'shelfgrid-kc__img2', 'alt' => '', 'loading' => 'lazy' ] );
			}
		}
		return '<a class="shelfgrid-kc__media' . ( $second ? ' has-second' : '' ) . '" href="' . esc_url( $product->get_permalink() ) . '" tabindex="-1" aria-hidden="true">'
			. $product->get_image( $s['image_size'], [ 'class' => 'shelfgrid-kc__img' ] ) . $second . $inside . '</a>';
	}

	/** @return string Badges (escaped). */
	protected function kit_badges_html( \WC_Product $product, array $s ) {
		if ( 'yes' !== $s['show_badges'] ) {
			return '';
		}
		$out = '';
		if ( $product->is_on_sale() ) {
			$pct  = 'percent' === $s['badge_sale'] ? $this->kit_sale_percent( $product ) : 0;
			$text = $pct ? '-' . $pct . '%' : ( '' !== $s['badge_sale_text'] ? $s['badge_sale_text'] : __( 'Sale!', 'shelfgrid' ) );
			$out .= '<span class="shelfgrid-kc__badge shelfgrid-d-inline-block shelfgrid-kc__badge--sale">' . esc_html( $text ) . '</span>';
		}
		if ( '' !== $s['badge_hot'] && $product->is_featured() ) {
			$out .= '<span class="shelfgrid-kc__badge shelfgrid-d-inline-block shelfgrid-kc__badge--hot">' . esc_html( $s['badge_hot'] ) . '</span>';
		}
		if ( '' !== $s['badge_new'] && has_term( 'new', 'product_tag', $product->get_id() ) ) {
			$out .= '<span class="shelfgrid-kc__badge shelfgrid-d-inline-block shelfgrid-kc__badge--new">' . esc_html( $s['badge_new'] ) . '</span>';
		}
		return $out ? '<div class="shelfgrid-kc__badges shelfgrid-d-flex">' . $out . '</div>' : '';
	}

	/** @return int Rounded discount percentage. */
	protected function kit_sale_percent( \WC_Product $product ) {
		if ( $product->is_type( 'variable' ) ) {
			$prices = $product->get_variation_prices();
			$max    = 0;
			foreach ( $prices['regular_price'] as $id => $regular ) {
				$sale = $prices['sale_price'][ $id ] ?? $regular;
				if ( (float) $regular > 0 && (float) $sale < (float) $regular ) {
					$max = max( $max, ( (float) $regular - (float) $sale ) / (float) $regular * 100 );
				}
			}
			return (int) round( $max );
		}
		$regular = (float) $product->get_regular_price();
		$sale    = (float) $product->get_sale_price();
		return $regular > 0 && $sale < $regular ? (int) round( ( $regular - $sale ) / $regular * 100 ) : 0;
	}

	/** @return string Wishlist heart (escaped), '' when switched off. */
	protected function kit_wishlist_html( \WC_Product $product, array $s ) {
		if ( 'yes' !== $s['show_wishlist'] ) {
			return '';
		}
		return sprintf(
			'<button type="button" class="shelfgrid-kc__icon shelfgrid-kc__wish" data-product-id="%1$d" aria-pressed="false" aria-label="%2$s" data-tip="%3$s">%4$s</button>',
			(int) $product->get_id(),
			/* translators: %s: product name. */
			esc_attr( sprintf( __( 'Add %s to wishlist', 'shelfgrid' ), $product->get_name() ) ),
			esc_attr__( 'Wishlist', 'shelfgrid' ),
			self::KC_HEART
		);
	}

	/** @return string Quick view link (escaped), '' when switched off. */
	protected function kit_quickview_html( \WC_Product $product, array $s, $label = false ) {
		if ( 'yes' !== $s['show_quickview'] ) {
			return '';
		}
		return sprintf(
			'<a class="shelfgrid-kc__icon shelfgrid-kc__qv" href="%1$s" aria-label="%2$s" data-tip="%3$s"%6$s>%4$s%5$s</a>',
			esc_url( $product->get_permalink() ),
			/* translators: %s: product name. */
			esc_attr( sprintf( __( 'Quick view: %s', 'shelfgrid' ), $product->get_name() ) ),
			esc_attr__( 'Quick view', 'shelfgrid' ),
			self::KC_EYE,
			$label ? '<span class="shelfgrid-kc__btn-label">' . esc_html__( 'Quick view', 'shelfgrid' ) . '</span>' : '',
			\shelfgrid_qv_attrs( $product->get_id(), (int) ( $s['quickview_template'] ?? 0 ) )
		);
	}

	/**
	 * WooCommerce's loop add-to-cart link (same classes and data, so wc-add-to-cart.js runs the
	 * AJAX add). $style: icon (round icon), pill (icon + label), text (label + arrow), round (big "+").
	 *
	 * @return string Escaped markup, '' when switched off.
	 */
	protected function kit_cart_html( \WC_Product $product, array $s, $style = 'pill' ) {
		if ( 'yes' !== $s['show_cart'] ) {
			return '';
		}
		$ajax    = $product->is_purchasable() && $product->is_in_stock();
		$classes = [
			'button',
			'shelfgrid-kc__cart',
			'shelfgrid-kc__cart--' . $style,
			'icon' === $style || 'round' === $style ? 'shelfgrid-kc__icon' : '',
			'product_type_' . $product->get_type(),
			$ajax ? 'add_to_cart_button' : '',
			$ajax && $product->supports( 'ajax_add_to_cart' ) ? 'ajax_add_to_cart' : '',
		];
		$icon  = 'round' === $style ? self::KC_PLUS : ( 'text' === $style ? self::KC_ARROW : self::KC_BAG );
		$label = 'icon' === $style || 'round' === $style ? '' : '<span class="shelfgrid-kc__btn-label">' . esc_html( $product->add_to_cart_text() ) . '</span>';
		$inner = 'text' === $style ? $label . $icon : $icon . $label;

		return sprintf(
			'<a href="%1$s" data-quantity="1" data-product_id="%2$d" data-product_sku="%3$s" class="%4$s" aria-label="%5$s" data-tip="%6$s" rel="nofollow" data-success_message="%7$s">%8$s</a>',
			esc_url( $product->add_to_cart_url() ),
			(int) $product->get_id(),
			esc_attr( $product->get_sku() ),
			esc_attr( implode( ' ', array_filter( $classes ) ) ),
			esc_attr( wp_strip_all_tags( $product->add_to_cart_description() ) ),
			esc_attr( $product->add_to_cart_text() ),
			esc_attr( method_exists( $product, 'add_to_cart_success_message' ) ? $product->add_to_cart_success_message() : '' ), // Simple products only.
			$inner . self::KC_CHECK
		);
	}

	/** @return string Deepest category link (escaped). */
	protected function kit_category_html( \WC_Product $product, array $s ) {
		if ( 'yes' !== $s['show_category'] ) {
			return '';
		}
		$terms = get_the_terms( $product->get_id(), 'product_cat' );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}
		usort( $terms, static fn( $a, $b ) => count( get_ancestors( $b->term_id, 'product_cat' ) ) <=> count( get_ancestors( $a->term_id, 'product_cat' ) ) );
		return '<a class="shelfgrid-kc__cat shelfgrid-d-inline-block" href="' . esc_url( get_term_link( $terms[0] ) ) . '">' . esc_html( $terms[0]->name ) . '</a>';
	}

	/**
	 * @param string $tag Title tag.
	 * @return string Title (escaped).
	 */
	protected function kit_title_html( \WC_Product $product, $tag = 'h3' ) {
		return '<' . $tag . ' class="shelfgrid-kc__title"><a href="' . esc_url( $product->get_permalink() ) . '">' . esc_html( $product->get_name() ) . '</a></' . $tag . '>';
	}

	/**
	 * @param string $style compact ("★ 4.8 (24)") | stars (five stars).
	 * @return string Rating (escaped), '' when off or not reviewed.
	 */
	protected function kit_rating_html( \WC_Product $product, array $s, $style = 'compact' ) {
		$count = (int) $product->get_rating_count();
		if ( 'yes' !== $s['show_rating'] || ! $count ) {
			return '';
		}
		$average = (float) $product->get_average_rating();
		/* translators: %s: average rating. */
		$label = sprintf( __( 'Rated %s out of 5', 'shelfgrid' ), number_format( $average, 1 ) );
		if ( 'stars' === $style ) {
			$row = str_repeat( self::KC_STAR, 5 );
			return '<div class="shelfgrid-kc__rating shelfgrid-d-inline-flex shelfgrid-kc__rating--stars" role="img" aria-label="' . esc_attr( $label ) . '"><span class="shelfgrid-kc__stars-off shelfgrid-d-inline-flex">' . $row . '</span><span class="shelfgrid-kc__stars-on shelfgrid-d-inline-flex" style="width:' . esc_attr( round( $average / 5 * 100, 1 ) ) . '%">' . $row . '</span></div>';
		}
		return '<div class="shelfgrid-kc__rating shelfgrid-d-inline-flex" aria-label="' . esc_attr( $label ) . '">' . self::KC_STAR . '<b>' . esc_html( number_format( $average, 1 ) ) . '</b><span>(' . $count . ')</span></div>';
	}

	/** @return string Price (escaped by WooCommerce). */
	protected function kit_price_html( \WC_Product $product ) {
		$price = $product->get_price_html();
		return $price ? '<span class="shelfgrid-kc__price shelfgrid-d-inline-flex">' . $price . '</span>' : '';
	}

	/** @return string Short description (escaped). */
	protected function kit_excerpt_html( \WC_Product $product, array $s ) {
		if ( 'yes' !== $s['show_excerpt'] ) {
			return '';
		}
		$text = $product->get_short_description() ?: $product->get_description();
		$text = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $text ) ), max( 4, (int) $s['excerpt_words'] ) );
		return $text ? '<p class="shelfgrid-kc__excerpt">' . esc_html( $text ) . '</p>' : '';
	}

	/**
	 * Colour dots of a variable product's colour attribute (term meta color / swatch_color, else
	 * the value as a CSS colour name).
	 *
	 * @return string Escaped markup.
	 */
	protected function kit_swatches_html( \WC_Product $product, array $s ) {
		if ( 'yes' !== $s['show_swatches'] || ! $product->is_type( 'variable' ) ) {
			return '';
		}
		foreach ( $product->get_attributes() as $attr ) {
			if ( ! $attr instanceof \WC_Product_Attribute || ! $attr->get_variation() ) {
				continue;
			}
			$name = strtolower( wc_attribute_label( $attr->get_name(), $product ) . ' ' . $attr->get_name() );
			if ( false === strpos( str_replace( 'colour', 'color', $name ), 'color' ) ) {
				continue;
			}
			$values = [];
			if ( $attr->is_taxonomy() ) {
				foreach ( $attr->get_terms() ?: [] as $term ) {
					$values[] = [ $term->name, get_term_meta( $term->term_id, 'color', true ) ?: ( get_term_meta( $term->term_id, 'swatch_color', true ) ?: $term->slug ) ];
				}
			} else {
				foreach ( $attr->get_options() as $option ) {
					$values[] = [ $option, $option ];
				}
			}
			$out = '';
			foreach ( array_slice( $values, 0, 4 ) as list( $label, $color ) ) {
				$color = strtolower( preg_replace( '/[^#a-zA-Z0-9]/', '', (string) $color ) );
				$out  .= '<span class="shelfgrid-kc__swatch" title="' . esc_attr( $label ) . '" style="background-color:' . esc_attr( $color ) . '"></span>';
			}
			if ( count( $values ) > 4 ) {
				$out .= '<span class="shelfgrid-kc__swatch-more">+' . ( count( $values ) - 4 ) . '</span>';
			}
			return $out ? '<div class="shelfgrid-kc__swatches shelfgrid-d-inline-flex" aria-label="' . esc_attr( implode( ', ', array_column( $values, 0 ) ) ) . '">' . $out . '</div>' : '';
		}
		return '';
	}

	/** @return string Opening tag of the card root. */
	protected function kit_card_open( \WC_Product $product, $extra_class = '', $style = '' ) {
		$classes = array_filter( [ 'shelfgrid-kc shelfgrid-d-flex', $extra_class, $product->is_on_sale() ? 'is-on-sale' : '', $product->is_in_stock() ? '' : 'is-out-of-stock' ] );
		return '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-product-id="' . (int) $product->get_id() . '"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>';
	}

	/* ---------------------------------------------------------------------
	 * Deal parts: savings, countdown, stock bar. All from real product data only, so they
	 * never mislead (fake timers and always-low stock bars are treated as deceptive by the FTC
	 * and EU consumer authorities): no sale end date = no countdown, no stock tracking = no bar.
	 * ------------------------------------------------------------------ */

	/**
	 * @return array{0:float,1:\WC_DateTime|null} Largest saving (regular − sale) and the earliest
	 *                                          sale end date, across variations for variable products.
	 */
	protected function kit_sale_facts( \WC_Product $product ) {
		$items = $product->is_type( 'variable' ) ? array_filter( array_map( 'wc_get_product', $product->get_children() ) ) : [ $product ];
		$save  = 0.0;
		$end   = null;
		foreach ( $items as $item ) {
			if ( ! $item->is_on_sale() ) {
				continue;
			}
			$save = max( $save, (float) $item->get_regular_price() - (float) $item->get_sale_price() );
			$to   = $item->get_date_on_sale_to();
			if ( $to && ( ! $end || $to < $end ) ) {
				$end = $to;
			}
		}
		return [ $save, $end ];
	}

	/** @return string "Save $5.00" chip (escaped), '' when not on sale. */
	protected function kit_savings_html( \WC_Product $product ) {
		list( $save ) = $this->kit_sale_facts( $product );
		if ( $save <= 0 ) {
			return '';
		}
		/* translators: %s: amount saved. */
		return '<span class="shelfgrid-kc__save">' . sprintf( esc_html__( 'Save %s', 'shelfgrid' ), wp_kses_post( wc_price( $save ) ) ) . '</span>';
	}

	/**
	 * Countdown to the product's real sale end date (assets/js/card-kit.js ticks it and stops
	 * at zero — it never restarts). '' when the sale has no end date or has ended.
	 *
	 * @return string Escaped markup.
	 */
	protected function kit_countdown_html( \WC_Product $product ) {
		list( , $end ) = $this->kit_sale_facts( $product );
		if ( ! $end || $end->getTimestamp() <= time() ) {
			return '';
		}
		$left  = $end->getTimestamp() - time();
		$parts = [
			'd' => [ intdiv( $left, DAY_IN_SECONDS ), _x( 'days', 'countdown', 'shelfgrid' ) ],
			'h' => [ intdiv( $left % DAY_IN_SECONDS, HOUR_IN_SECONDS ), _x( 'hrs', 'countdown', 'shelfgrid' ) ],
			'm' => [ intdiv( $left % HOUR_IN_SECONDS, MINUTE_IN_SECONDS ), _x( 'min', 'countdown', 'shelfgrid' ) ],
			's' => [ $left % MINUTE_IN_SECONDS, _x( 'sec', 'countdown', 'shelfgrid' ) ],
		];
		$units = '';
		foreach ( $parts as $key => list( $value, $label ) ) {
			$units .= '<span class="shelfgrid-kc__cd-unit shelfgrid-d-inline-flex"><b data-cd="' . $key . '">' . sprintf( '%02d', $value ) . '</b><i>' . esc_html( $label ) . '</i></span>';
		}
		/* translators: %s: sale end date. */
		$label = sprintf( __( 'Deal ends %s', 'shelfgrid' ), wc_format_datetime( $end, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) );
		return '<div class="shelfgrid-kc__countdown shelfgrid-d-flex" data-shelfgrid-countdown="' . (int) $end->getTimestamp() . '" role="timer" aria-label="' . esc_attr( $label ) . '">'
			. '<span class="shelfgrid-kc__cd-label">' . esc_html__( 'Ends in', 'shelfgrid' ) . '</span>' . $units
			. '<span class="shelfgrid-kc__cd-ended">' . esc_html__( 'Deal ended', 'shelfgrid' ) . '</span></div>';
	}

	/**
	 * Sold / available bar from real numbers: total sales and the stock quantity of a product
	 * that tracks stock. '' otherwise.
	 *
	 * @return string Escaped markup.
	 */
	protected function kit_stock_bar_html( \WC_Product $product ) {
		if ( ! $product->managing_stock() || ! $product->is_in_stock() ) {
			return '';
		}
		$left = max( 0, (int) $product->get_stock_quantity() );
		$sold = max( 0, (int) $product->get_total_sales() );
		if ( ! $left ) {
			return '';
		}
		$pct = $sold + $left > 0 ? round( $sold / ( $sold + $left ) * 100 ) : 0;
		return '<div class="shelfgrid-kc__stockbar shelfgrid-d-flex">'
			/* translators: %s: number of items sold. */
			. '<div class="shelfgrid-kc__stockbar-text"><span>' . sprintf( esc_html__( 'Sold: %s', 'shelfgrid' ), '<b>' . (int) $sold . '</b>' ) . '</span>'
			/* translators: %s: number of items left. */
			. '<span>' . sprintf( esc_html__( 'Available: %s', 'shelfgrid' ), '<b>' . (int) $left . '</b>' ) . '</span></div>'
			. '<div class="shelfgrid-kc__stockbar-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . (int) $pct . '" aria-label="' . esc_attr__( 'Share sold', 'shelfgrid' ) . '"><span style="width:' . (int) $pct . '%"></span></div>'
			. '</div>';
	}

	/* ---------------------------------------------------------------------
	 * Quick add: variant chips that add the exact variation (WooCommerce's AJAX add to cart
	 * takes a variation ID and fills in its attributes).
	 * ------------------------------------------------------------------ */

	/**
	 * Chips for a variable product with one variation attribute (one chip per value, crossed out
	 * when no in-stock variation has it); a "Choose options" link when it has more; the normal
	 * add to cart pill for other products.
	 *
	 * @param int $max Most chips before a "+N" link to the product.
	 * @return string Escaped markup, '' when Add to Cart is switched off.
	 */
	protected function kit_variant_chips_html( \WC_Product $product, array $s, $max = 6 ) {
		if ( 'yes' !== $s['show_cart'] ) {
			return '';
		}
		if ( ! $product->is_type( 'variable' ) ) {
			return $this->kit_cart_html( $product, $s, 'pill' );
		}
		$attrs = array_filter( $product->get_attributes(), static fn( $a ) => $a instanceof \WC_Product_Attribute && $a->get_variation() );
		if ( 1 !== count( $attrs ) ) {
			return $this->kit_cart_html( $product, $s, 'pill' ); // "Select options" link.
		}
		$attr  = reset( $attrs );
		$label = wc_attribute_label( $attr->get_name(), $product );
		$color = false !== strpos( str_replace( 'colour', 'color', strtolower( $label . ' ' . $attr->get_name() ) ), 'color' );

		// Value (as stored on variations) => [ display name, in-stock variation or null ].
		$values = [];
		if ( $attr->is_taxonomy() ) {
			foreach ( $attr->get_terms() ?: [] as $term ) {
				$values[ $term->slug ] = [ $term->name, null, get_term_meta( $term->term_id, 'color', true ) ?: $term->slug ];
			}
		} else {
			foreach ( $attr->get_options() as $option ) {
				$values[ $option ] = [ $option, null, $option ];
			}
		}
		foreach ( $product->get_children() as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation || ! $variation->is_purchasable() || ! $variation->is_in_stock() ) {
				continue;
			}
			$value = (string) ( $variation->get_attributes()[ sanitize_title( $attr->get_name() ) ] ?? '' );
			foreach ( $values as $v => $info ) {
				if ( null === $info[1] && ( '' === $value || 0 === strcasecmp( (string) $v, $value ) ) ) {
					$values[ $v ][1] = $variation;
				}
			}
		}

		$chips = '';
		$shown = 0;
		foreach ( $values as $v => list( $name, $variation, $swatch ) ) {
			if ( $shown++ >= $max ) {
				break;
			}
			$dot = $color ? '<span class="shelfgrid-kc__chip-dot" style="background-color:' . esc_attr( strtolower( preg_replace( '/[^#a-zA-Z0-9]/', '', (string) $swatch ) ) ) . '"></span>' : '';
			if ( ! $variation ) {
				/* translators: %s: option name, e.g. a size. */
				$chips .= '<span class="shelfgrid-kc__chip shelfgrid-d-inline-flex is-unavailable" aria-label="' . esc_attr( sprintf( __( '%s: out of stock', 'shelfgrid' ), $name ) ) . '">' . $dot . esc_html( $name ) . '</span>';
				continue;
			}
			$chips .= sprintf(
				'<a href="%1$s" data-quantity="1" data-product_id="%2$d" data-product_sku="%3$s" class="button add_to_cart_button ajax_add_to_cart shelfgrid-kc__chip shelfgrid-d-inline-flex shelfgrid-kc__cart" aria-label="%4$s" rel="nofollow">%5$s<span class="shelfgrid-kc__btn-label">%6$s</span>%7$s</a>',
				esc_url( $variation->add_to_cart_url() ),
				(int) $variation->get_id(),
				esc_attr( $variation->get_sku() ),
				/* translators: 1: product name, 2: option, e.g. a size. */
				esc_attr( sprintf( __( 'Add %1$s, %2$s, to cart', 'shelfgrid' ), $product->get_name(), $name ) ),
				$dot,
				esc_html( $name ),
				self::KC_CHECK
			);
		}
		if ( count( $values ) > $max ) {
			$chips .= '<a class="shelfgrid-kc__chip shelfgrid-d-inline-flex shelfgrid-kc__chip--more" href="' . esc_url( $product->get_permalink() ) . '">+' . ( count( $values ) - $max ) . '</a>';
		}
		return '<div class="shelfgrid-kc__chips shelfgrid-d-flex" role="group" aria-label="' . esc_attr( $label ) . '">' . $chips . '</div>';
	}

	/* ---------------------------------------------------------------------
	 * List blocks (Rows, Ranked, Order, Shortlists): a plain grid of rows, no carousel. They use
	 * the carousel stylesheet's .shelfgrid-grid (--shelfgrid-cols / --shelfgrid-gap) and override
	 * kit_layout_html() with kit_list_html().
	 * ------------------------------------------------------------------ */

	/**
	 * Responsive columns and gap for a list block.
	 *
	 * @param int[] $cols Desktop, tablet, mobile columns.
	 * @param int[] $gap  Desktop, mobile gap (px).
	 */
	protected function add_kit_list_controls( array $cols, array $gap ) {
		$this->add_responsive_control( 'columns', [
			'label'          => 'Columns',
			'type'           => Controls::NUMBER,
			'inline'         => true,
			'default'        => $cols[0],
			'tablet_default' => $cols[1],
			'mobile_default' => $cols[2],
			'min'            => 1,
			'max'            => 4,
			'selectors'      => [ '{{WRAPPER}}' => '--shelfgrid-cols: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'gap', [
			'label'          => 'Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'        => [ 'size' => $gap[0], 'unit' => 'px' ],
			'mobile_default' => [ 'size' => $gap[1], 'unit' => 'px' ],
			'selectors'      => [ '{{WRAPPER}}' => '--shelfgrid-gap: {{SIZE}}{{UNIT}};' ],
		] );
	}

	/**
	 * @param string[] $cards Card markup.
	 * @param string   $class Extra class.
	 * @return string
	 */
	protected function kit_list_html( array $cards, $class = '' ) {
		return '<div class="shelfgrid-grid shelfgrid-d-grid shelfgrid-kc-list' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '">' . implode( '', $cards ) . '</div>';
	}

	/**
	 * Quantity stepper for the card's add to cart: assets/js/card-kit.js keeps the button's
	 * data-quantity (which wc-add-to-cart.js sends) in step with it, within 1 … the most that can
	 * be bought. '' for products that can't be added straight from a list (variable, sold
	 * individually, out of stock).
	 *
	 * @return string Escaped markup.
	 */
	protected function kit_qty_html( \WC_Product $product ) {
		if ( ! $product->is_purchasable() || ! $product->is_in_stock() || ! $product->supports( 'ajax_add_to_cart' ) || $product->is_sold_individually() ) {
			return '';
		}
		$max = (int) $product->get_max_purchase_quantity(); // -1: no limit.
		return sprintf(
			'<div class="shelfgrid-kc__qty shelfgrid-d-inline-flex"><button type="button" class="shelfgrid-kc__qty-btn" data-step="-1" aria-label="%1$s">&minus;</button><input type="number" class="shelfgrid-kc__qty-input" value="1" min="1"%2$s step="1" inputmode="numeric" aria-label="%3$s"><button type="button" class="shelfgrid-kc__qty-btn" data-step="1" aria-label="%4$s">+</button></div>',
			/* translators: %s: product name. */
			esc_attr( sprintf( __( 'Fewer of %s', 'shelfgrid' ), $product->get_name() ) ),
			$max > 0 ? ' max="' . $max . '"' : '',
			/* translators: %s: product name. */
			esc_attr( sprintf( __( 'Quantity of %s', 'shelfgrid' ), $product->get_name() ) ),
			/* translators: %s: product name. */
			esc_attr( sprintf( __( 'More of %s', 'shelfgrid' ), $product->get_name() ) )
		);
	}

	/* ---------------------------------------------------------------------
	 * Spec parts: key attributes, stock status, compare.
	 * ------------------------------------------------------------------ */

	/**
	 * Key attributes as a definition list: the product's visible attributes, then weight and
	 * dimensions when set, up to $max rows.
	 *
	 * @return string Escaped markup.
	 */
	protected function kit_specs_html( \WC_Product $product, $max = 4 ) {
		$rows = [];
		foreach ( $product->get_attributes() as $attr ) {
			if ( ! $attr instanceof \WC_Product_Attribute || ! $attr->get_visible() ) {
				continue;
			}
			$values = $attr->is_taxonomy() ? wp_list_pluck( $attr->get_terms() ?: [], 'name' ) : $attr->get_options();
			if ( $values ) {
				$rows[] = [ wc_attribute_label( $attr->get_name(), $product ), implode( ', ', $values ) ];
			}
		}
		if ( $product->has_weight() ) {
			$rows[] = [ __( 'Weight', 'shelfgrid' ), wc_format_weight( $product->get_weight() ) ];
		}
		if ( $product->has_dimensions() ) {
			$rows[] = [ __( 'Dimensions', 'shelfgrid' ), wc_format_dimensions( $product->get_dimensions( false ) ) ];
		}
		$rows = array_slice( $rows, 0, max( 1, (int) $max ) );
		if ( ! $rows ) {
			return '';
		}
		$out = '';
		foreach ( $rows as list( $label, $value ) ) {
			$out .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
		}
		return '<dl class="shelfgrid-kc__specs shelfgrid-d-grid">' . $out . '</dl>';
	}

	/** @return string Stock line with a coloured dot (escaped). */
	protected function kit_stock_status_html( \WC_Product $product ) {
		if ( ! $product->is_in_stock() ) {
			return '<span class="shelfgrid-kc__stock shelfgrid-d-inline-flex is-out">' . esc_html__( 'Out of stock', 'shelfgrid' ) . '</span>';
		}
		if ( $product->is_on_backorder() ) {
			return '<span class="shelfgrid-kc__stock shelfgrid-d-inline-flex is-low">' . esc_html__( 'On backorder', 'shelfgrid' ) . '</span>';
		}
		if ( $product->managing_stock() ) {
			$qty = (int) $product->get_stock_quantity();
			$low = (int) ( $product->get_low_stock_amount() ?: get_option( 'woocommerce_notify_low_stock_amount', 2 ) );
			if ( $qty <= max( 3, $low ) ) {
				/* translators: %d: items left. */
				return '<span class="shelfgrid-kc__stock shelfgrid-d-inline-flex is-low">' . esc_html( sprintf( _n( 'Only %d left', 'Only %d left', $qty, 'shelfgrid' ), $qty ) ) . '</span>';
			}
		}
		return '<span class="shelfgrid-kc__stock shelfgrid-d-inline-flex is-in">' . esc_html__( 'In stock', 'shelfgrid' ) . '</span>';
	}

	/**
	 * Compare toggle: a stand-in like the wishlist (remembered in the visitor's browser by
	 * assets/js/card-kit.js) until a compare plugin is wired in.
	 *
	 * @return string Escaped markup.
	 */
	protected function kit_compare_html( \WC_Product $product ) {
		return sprintf(
			'<button type="button" class="shelfgrid-kc__compare" data-product-id="%1$d" aria-pressed="false" aria-label="%2$s"><span class="shelfgrid-kc__compare-box shelfgrid-d-inline-flex" aria-hidden="true">%3$s</span>%4$s</button>',
			(int) $product->get_id(),
			/* translators: %s: product name. */
			esc_attr( sprintf( __( 'Compare %s', 'shelfgrid' ), $product->get_name() ) ),
			self::KC_CHECK,
			esc_html__( 'Compare', 'shelfgrid' )
		);
	}
}
