<?php
/**
 * Product Tabs block: Vineta's "Featured Products" (https://wpvineta.com/book-vineta/, the
 * vince_product_tabs_carousel `98c8255`). A heading on the left, tabs on the right (New Arrivals,
 * Best Sellers, Deals …, each its own product source), and below them bordered rounded cards:
 * the photo centred on white, a "20% Off" pill, centred title and price, and a full-width soft
 * pill "Add To Cart". On hover the title takes the accent colour and round wishlist / quick view /
 * compare buttons rise over the bottom of the photo (always shown on touch screens).
 *
 * Only the chosen tab's products are in the page; another tab loads by AJAX when picked
 * (render_tabs(), assets/js/kit-paging.js), and Product Filters can refresh the block.
 * Tabs: assets/js/product-tabs.js (ARIA tabs, arrow keys). Grid or carousel per tab.
 * Built on the Product_Card_Kit trait.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID_BC\Repeater;
use SHELFGRID\Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Tabs_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE  = 'shelfgrid-product-tabs';
	const SCRIPT = 'shelfgrid-product-tabs';

	/** Font family every part's Typography defaults to (the title and product names use HEADING_FONT). */
	const PART_FONT = 'Poppins';

	/** Face of the block title and the product names. */
	const HEADING_FONT = 'DM Sans';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-ptabs__card';

	/** Text, accent (price, hovers, buttons) and title / tab colour of the default look. */
	const INK    = '#000000';
	const ACCENT = '#942121';
	const HEAD   = '#252525';

	const COMPARE_ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M16 3h5v5M21 3l-7 7M8 21H3v-5M3 21l7-7"/></svg>';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-tabs/product-tabs.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
		wp_register_script( self::SCRIPT, SHELFGRID_URL . 'assets/js/product-tabs.js', [], SHELFGRID_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-tabs';
	}

	public function get_title() {
		return 'Product Tabs (ShelfGrid)';
	}

	public function get_icon() {
		return 'index-card';
	}

	public function get_keywords() {
		return [ 'product', 'tabs', 'new arrivals', 'best sellers', 'deals', 'featured', 'woocommerce', 'shelfgrid' ];
	}

	/** @return array Tab sources the block offers. */
	private static function sources() {
		return [
			'latest'       => 'New arrivals (latest)',
			'best_selling' => 'Best sellers',
			'on_sale'      => 'On sale',
			'featured'     => 'Featured',
			'top_rated'    => 'Top rated',
			'categories'   => 'Categories',
		];
	}

	protected function register_controls() {
		// The block's own title + tab bar (not the kit heading row): every tab is its own product source.
		$this->start_controls_section( 'section_heading', [ 'label' => 'Heading & Tabs' ] );
		$this->add_control( 'heading', [ 'label' => 'Title', 'type' => Controls::TEXT, 'default' => 'Featured Products', 'description' => 'Empty: the tabs alone.' ] );
		$this->add_control( 'heading_tag', [
			'label'   => 'HTML Tag',
			'type'    => Controls::SELECT,
			'inline'  => true,
			'default' => 'h2',
			'options' => [ 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'div' => 'div' ],
		] );
		$r = new Repeater();
		$r->add_control( 'label', [ 'label' => 'Tab Label', 'type' => Controls::TEXT, 'default' => 'New Arrivals' ] );
		$r->add_control( 'source', [ 'label' => 'Products', 'type' => Controls::SELECT, 'default' => 'latest', 'options' => self::sources() ] );
		$r->add_control( 'categories', [
			'label'      => 'Categories',
			'type'       => Controls::REMOTE_SELECT,
			'endpoint'   => 'shelfgrid-product-cats',
			'multiple'   => true,
			'searchable' => true,
			'condition'  => [ 'source' => 'categories' ],
		] );
		$this->add_control( 'tabs', [
			'label'       => 'Tabs',
			'type'        => Controls::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{{ label }}}',
			'item_label'  => 'Tab',
			'default'     => [
				[ '_id' => 't1', 'label' => 'New Arrivals', 'source' => 'latest' ],
				[ '_id' => 't2', 'label' => 'Best Sellers', 'source' => 'best_selling' ],
				[ '_id' => 't3', 'label' => 'Deals', 'source' => 'on_sale' ],
			],
		] );
		$this->add_control( 'per_page', [ 'label' => 'Products per Tab', 'type' => Controls::NUMBER, 'inline' => true, 'default' => 8, 'min' => 1, 'max' => 24, 'separator' => 'before' ] );
		$this->add_control( 'hide_out_of_stock', [ 'label' => 'Hide Out of Stock', 'type' => Controls::SWITCHER, 'default' => '' ] );
		$this->add_control( 'nothing_found', [ 'label' => 'Empty Tab Message', 'type' => Controls::TEXT, 'default' => 'No products here yet.' ] );
		$this->add_kit_image_controls( '1/1', 'contain', [ 'size' ] );
		$this->end_controls_section();

		$this->register_kit_card_controls(
			[ 'show_compare', 'show_second_image', 'show_badges', 'show_wishlist', 'show_quickview', 'show_cart' ],
			[ 'show_compare' => 'Compare Button' ],
			function () {
				$this->add_control( 'sale_format', [
					'label'       => 'Sale Badge Text',
					'type'        => Controls::TEXT,
					'default'     => '{percent}% Off',
					'separator'   => 'before',
					'description' => '{percent} = the discount. Replaces the card kit\'s "-20%".',
					'condition'   => [ 'show_badges' => 'yes' ],
				] );
			}
		);
		$this->register_slider_controls();
		// No pagination or category filter: each tab runs its own query (render_tabs()), not render_kit_collection().

		// Style tab, first: General (layout, columns, gaps, alignment, card box).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 4, 3, 2 ], [ 24, 12 ] );
		$this->add_general_style_controls();
		$this->add_kit_image_controls( '1/1', 'contain', [ 'ratio' ] );
		$this->end_controls_section();

		$this->register_tab_bar_style_controls();
		// One section per card part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();
		$this->register_slider_style_controls(
			function () {
				$this->add_arrow_top_control( 50 );
			}
		);

		// Not offered on this block: the 1:1 ratio (Image > Height overrides it), the default quick
		// view template and two-line titles (Title > Line Clamp). Hidden rather than removed, so
		// their defaults still write the CSS.
		foreach ( [ 'image_ratio', 'quickview_template', 'title_lines' ] as $id ) {
			$this->controls[ $id ]['type'] = Controls::HIDDEN;
			unset( $this->controls[ $id ]['condition'] );
		}
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by part. Every size, colour and spacing of the Vineta look is a control default
	 * here; product-tabs.css keeps behaviour and structure only. Card selectors start with
	 * {{WRAPPER}} .shelfgrid-ptabs__card, so they outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** Row gap, alignment and the card box, inside General after Gap. */
	protected function add_general_style_controls() {
		$c = self::C;
		$this->add_responsive_control( 'row_gap', [
			'label'          => 'Row Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'        => self::px( 40 ),
			'mobile_default' => self::px( 16 ),
			'condition'      => [ 'layout' => 'grid' ],
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-grid' => 'row-gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'toggle'    => false,
			'default'   => 'center',
			'separator' => 'before',
			'options'   => [
				'start'  => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'end'    => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors' => [
				$c . ' .shelfgrid-ptabs__body'  => 'justify-items: {{VALUE}}; text-align: {{VALUE}};',
				$c . ' .shelfgrid-kc__price'    => 'justify-content: {{VALUE}};',
			],
		] );

		$this->add_control( 'card_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'card_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $c => 'background: {{VALUE}};' ],
		] );
		$this->add_line_border( 'card_border', $c, '#e9e9e9' );
		$this->add_control( 'card_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_padding', [
			'label'          => 'Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px', 'em' ],
			'default'        => self::dims( 20, 20, 20, 20 ),
			'mobile_default' => self::dims( 12, 12, 12, 12 ),
			'selectors'      => [ $c => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'body_padding', [
			'label'          => 'Text Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px', 'em' ],
			'default'        => self::dims( 32, 0, 12, 0 ),
			'mobile_default' => self::dims( 16, 0, 4, 0 ),
			'description'    => 'Space round the text under the photo.',
			'selectors'      => [ $c . ' .shelfgrid-ptabs__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'body_gap', [
			'label'          => 'Space Between Lines',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'        => self::px( 10 ),
			'mobile_default' => self::px( 6 ),
			'selectors'      => [ $c . ' .shelfgrid-ptabs__body' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
	}

	/** Tab Bar: the block's title and its tabs (its own part, not the kit heading row). */
	protected function register_tab_bar_style_controls() {
		$head = '{{WRAPPER}} .shelfgrid-ptabs__head';
		$tab  = '{{WRAPPER}} .shelfgrid-ptabs__nav .shelfgrid-ptabs__tab';
		$this->start_controls_section( 'section_tabs_style', [ 'label' => 'Tab Bar', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'tabs_position', [
			'label'        => 'Tabs Position',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'right',
			'options'      => [ 'right' => 'Beside the title', 'below' => 'Below the title', 'center' => 'Centred below' ],
			'description'  => 'Phones always stack the tabs under the title.',
			'prefix_class' => 'shelfgrid-ptabs--',
		] );
		$this->add_responsive_control( 'head_space', [
			'label'          => 'Space Below',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'        => self::px( 48 ),
			'mobile_default' => self::px( 24 ),
			'selectors'      => [ $head => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );
		// Beside the title the card kit's row gap (8px 24px) applies; phones stack it.
		$this->add_responsive_control( 'head_gap_beside', [
			'label'          => 'Title Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'mobile_default' => self::px( 14 ),
			'description'    => 'Between the title and the tabs (phones: stacked).',
			'condition'      => [ 'tabs_position' => 'right' ],
			'selectors'      => [ '{{WRAPPER}}.shelfgrid-ptabs--right .shelfgrid-ptabs__head' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'head_gap', [
			'label'          => 'Title Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'        => self::px( 18 ),
			'mobile_default' => self::px( 14 ),
			'description'    => 'Between the title and the tabs.',
			'condition'      => [ 'tabs_position!' => 'right' ],
			'selectors'      => [ '{{WRAPPER}}.shelfgrid-ptabs--below .shelfgrid-ptabs__head, {{WRAPPER}}.shelfgrid-ptabs--center .shelfgrid-ptabs__head' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'head_title_heading', [ 'label' => 'Title', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$title = $head . ' .shelfgrid-kc-head__title';
		$this->add_part_typography( 'head_title_typo', $title, [
			'font_family'    => [ 'default' => self::HEADING_FONT ],
			'font_size'      => [ 'default' => self::px( 36 ), 'tablet_default' => self::px( 26 ), 'mobile_default' => self::px( 26 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'line_height'    => [ 'default' => [ 'size' => 1.22, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => self::px( 0 ) ],
		] );
		$this->add_control( 'head_title_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::HEAD,
			'selectors' => [ $title => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'tab_heading', [ 'label' => 'Tabs', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_part_typography( 'tab_typography', $tab, [
			'font_size'      => [ 'default' => self::px( 24 ), 'tablet_default' => self::px( 17 ), 'mobile_default' => self::px( 17 ) ],
			'font_weight'    => [ 'default' => '500' ],
			'line_height'    => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => self::px( 0 ) ],
			'text_transform' => [ 'default' => 'none' ],
		] );
		$this->add_hover_colors( 'tab', $tab . ', ' . $tab . ':focus', $tab . ':hover, ' . $tab . '.is-active', self::HEAD, self::ACCENT );
		$this->add_responsive_control( 'tab_gap', [
			'label'          => 'Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'        => self::px( 48 ),
			'tablet_default' => self::px( 32 ),
			'mobile_default' => self::px( 24 ),
			'separator'      => 'before',
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-ptabs__nav' => 'gap: 8px {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'tab_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 4, 4, 4, 4 ),
			'selectors'  => [ $tab . ', ' . $tab . ':hover, ' . $tab . ':focus' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'tab_line', [
			'label'       => 'Underline',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'A line under the chosen and hovered tab.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-ptabs__tab::after' => 'content: ""; right: 4px; left: 4px;' ],
		] );
		$this->add_control( 'tab_line_width', [
			'label'      => 'Line Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 6 ] ],
			'default'    => self::px( 1 ),
			'condition'  => [ 'tab_line' => 'yes' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ptabs__tab::after' => 'height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'tab_line_offset', [
			'label'      => 'Line Position',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => -12, 'max' => 12 ] ],
			'default'    => self::px( -2 ),
			'condition'  => [ 'tab_line' => 'yes' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-ptabs__tab::after' => 'bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Image ----------------------------------------------------------- */
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'vh' ],
			'range'       => [ 'px' => [ 'min' => 80, 'max' => 600 ], 'vh' => [ 'min' => 10, 'max' => 80 ] ],
			'description' => 'Empty keeps the square photo.',
			'selectors'   => [ $c . ' .shelfgrid-kc__media' => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( 'contain' );
		$this->add_control( 'image_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'transparent',
			'selectors' => [ $c . ' .shelfgrid-kc__media' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'image_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__media' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Badges (the sale pill) ------------------------------------------ */
		$this->start_controls_section( 'section_badges_style', [ 'label' => 'Badges', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_badges' => 'yes' ] ] );
		$badge = $c . ' .shelfgrid-kc__badge';
		$this->add_control( 'badges_offset', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 0 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__badges' => 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'badge_typo', $badge, [
			'font_size'      => [ 'default' => self::px( 12 ) ],
			'font_weight'    => [ 'default' => '500' ],
			'line_height'    => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => self::px( 0 ) ],
			'text_transform' => [ 'default' => 'none' ],
		] );
		$this->add_control( 'badge_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $badge => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_sale_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $c . ' .shelfgrid-kc__badge--sale' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 4, 10, 4, 10 ),
			'separator'  => 'before',
			'selectors'  => [ $badge => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'badge_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 22 ),
			'selectors'  => [ $badge => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'title_typo', $c . ' .shelfgrid-kc__title', [
			'font_family' => [ 'default' => self::HEADING_FONT ],
			'font_size'   => [ 'default' => self::px( 16 ), 'mobile_default' => self::px( 14 ) ],
			'font_weight' => [ 'default' => '500' ],
			'line_height' => [ 'default' => [ 'size' => 1.5, 'unit' => 'em' ] ],
		] );
		$this->add_responsive_control( 'title_clamp', [
			'label'       => 'Line Clamp',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 6, 'step' => 1 ] ],
			'default'     => [ 'size' => 2, 'unit' => 'px' ],
			'description' => 'Longer titles are cut after this many lines with "…".',
			'selectors'   => [ $c . ' .shelfgrid-kc__title a' => '-webkit-line-clamp: {{SIZE}}; line-clamp: {{SIZE}};' ],
		] );
		// Hover: the whole card, as on Vineta.
		$this->add_hover_colors( 'title', $c . ' .shelfgrid-kc__title a', $c . ':hover .shelfgrid-kc__title a', self::INK, self::ACCENT );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'price_typo', $c . ' .shelfgrid-kc__price', [
			'font_size'   => [ 'default' => self::px( 16 ), 'mobile_default' => self::px( 14 ) ],
			'font_weight' => [ 'default' => '500' ],
			'line_height' => [ 'default' => [ 'size' => 1.5, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'price_color', [
			'label'     => 'Price',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $c . ' .shelfgrid-kc__price' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_color', [
			'label'     => 'Old Price',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $c . ' .shelfgrid-kc__price del' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_opacity', [
			'label'     => 'Old Price Opacity',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ] ],
			'default'   => [ 'size' => 0.6, 'unit' => 'px' ],
			'selectors' => [ $c . ' .shelfgrid-kc__price del' => 'font-size: 1em; opacity: {{SIZE}};' ],
		] );
		$this->end_controls_section();

		/* Icons (wishlist / quick view / compare over the photo) ---------- */
		$this->start_controls_section( 'section_icons_style', [
			'label'      => 'Icons',
			'tab'        => Controls::TAB_STYLE,
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'show_wishlist', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_quickview', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_compare', 'operator' => '===', 'value' => 'yes' ],
				],
			],
		] );
		$row  = $c . ' .shelfgrid-ptabs__actions';
		$icon = $row . ' .shelfgrid-kc__icon';
		$this->add_responsive_control( 'icons_offset', [
			'label'          => 'Bottom Offset',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'        => self::px( 14 ),
			'mobile_default' => self::px( 8 ),
			'selectors'      => [ $row => 'bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'icons_gap', [
			'label'          => 'Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'        => self::px( 12 ),
			'mobile_default' => self::px( 6 ),
			'selectors'      => [ $row => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'icon_size', [
			'label'          => 'Size',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 24, 'max' => 64 ] ],
			'default'        => self::px( 45 ),
			'mobile_default' => self::px( 34 ),
			'selectors'      => [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_glyph_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 28 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ $icon . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_shadow', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'soft',
			'options'              => [ 'soft' => 'Soft', 'none' => 'None' ],
			'selectors_dictionary' => [ 'soft' => '0 4px 14px rgba(0, 0, 0, .08)', 'none' => 'none' ],
			'selectors'            => [ $icon => 'box-shadow: {{VALUE}};' ],
		] );
		$this->start_controls_tabs( 'icon_style_tabs' );
		$this->start_controls_tab( 'icon_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'icon_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $icon . ', ' . $icon . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $icon . ', ' . $icon . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'icon_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'icon_color_hover', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $icon . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $icon . ':hover' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'icon_style_active', [ 'label' => 'Active' ] );
		$active = $row . ' .shelfgrid-ptabs__cmp.is-active, ' . $row . ' .shelfgrid-kc__wish.is-active';
		$this->add_control( 'icon_color_active', [
			'label'       => 'Icon',
			'type'        => Controls::COLOR,
			'default'     => '#ffffff',
			'description' => 'Wishlisted heart and chosen compare.',
			'selectors'   => [ $active => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_bg_active', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $active => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Add to Cart (soft pill) ----------------------------------------- */
		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Add to Cart', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes' ] ] );
		$btn = $c . ' .shelfgrid-ptabs__body .shelfgrid-kc__cart';
		$this->add_part_typography( 'cart_typo', $btn, [
			'font_size'      => [ 'default' => self::px( 16 ), 'mobile_default' => self::px( 13 ) ],
			'font_weight'    => [ 'default' => '500' ],
			'line_height'    => [ 'default' => [ 'size' => 1.5, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => self::px( 0 ) ],
			'text_transform' => [ 'default' => 'none' ],
		] );
		$this->start_controls_tabs( 'cart_style_tabs' );
		$this->start_controls_tab( 'cart_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'cart_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $btn . ', ' . $btn . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, ' . self::ACCENT . ' 15%, transparent)',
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
		$this->end_controls_tabs();
		$this->add_control( 'cart_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 99 ] ],
			'default'    => self::px( 99 ),
			'separator'  => 'before',
			'selectors'  => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_height', [
			'label'          => 'Min Height',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 24, 'max' => 80 ] ],
			'default'        => self::px( 50 ),
			'mobile_default' => self::px( 40 ),
			'selectors'      => [ $btn => 'min-height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_padding', [
			'label'          => 'Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px', 'em' ],
			'default'        => self::dims( 13, 24, 13, 24 ),
			'mobile_default' => self::dims( 8, 12, 8, 12 ),
			'selectors'      => [ $btn . ', ' . $btn . ':focus' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_space', [
			'label'      => 'Space Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $btn . ', ' . $btn . ':focus' => 'margin: {{SIZE}}{{UNIT}} 0 0;' ],
		] );
		$this->add_control( 'cart_gap', [
			'label'      => 'Icon Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $btn => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 28 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ $btn . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** @return string Sale pill with the block's own wording (escaped). */
	private function badge_html( \WC_Product $product, array $s ) {
		if ( 'yes' !== $s['show_badges'] || ! $product->is_on_sale() ) {
			return '';
		}
		$pct  = $this->kit_sale_percent( $product );
		$text = $pct ? str_replace( '{percent}', (string) $pct, (string) $s['sale_format'] ) : ( '' !== $s['badge_sale_text'] ? $s['badge_sale_text'] : __( 'Sale!', 'shelfgrid' ) );
		return '<div class="shelfgrid-kc__badges shelfgrid-d-flex"><span class="shelfgrid-kc__badge shelfgrid-d-inline-block shelfgrid-kc__badge--sale">' . esc_html( $text ) . '</span></div>';
	}

	/** @return string Round compare toggle (card-kit.js), escaped. */
	private function compare_html( \WC_Product $product, array $s ) {
		if ( 'yes' !== $s['show_compare'] ) {
			return '';
		}
		return sprintf(
			'<button type="button" class="shelfgrid-kc__icon shelfgrid-kc__compare shelfgrid-ptabs__cmp" data-product-id="%1$d" aria-pressed="false" aria-label="%2$s" data-tip="%3$s">%4$s</button>',
			(int) $product->get_id(),
			/* translators: %s: product name. */
			esc_attr( sprintf( __( 'Compare %s', 'shelfgrid' ), $product->get_name() ) ),
			esc_attr__( 'Compare', 'shelfgrid' ),
			self::COMPARE_ICON
		);
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$actions = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s ) . $this->compare_html( $product, $s );
		return $this->kit_card_open( $product, 'shelfgrid-ptabs__card' )
			. '<div class="shelfgrid-ptabs__top">'
				. $this->kit_media_html( $product, $s )
				. $this->badge_html( $product, $s )
				. ( $actions ? '<div class="shelfgrid-ptabs__actions shelfgrid-d-flex">' . $actions . '</div>' : '' )
			. '</div>'
			. '<div class="shelfgrid-ptabs__body shelfgrid-d-grid">'
				. $this->kit_title_html( $product )
				. $this->kit_price_html( $product )
				. $this->kit_cart_html( $product, $s, 'pill' )
			. '</div>'
			. '</div>';
	}

	/**
	 * Heading, tab list and the chosen tab's products. Only that tab is queried: the others load
	 * by AJAX when picked (assets/js/kit-paging.js through Kit_Ajax, the tab's number sent as
	 * `term`), the same way the card kit's category tabs do. The root is the card kit's
	 * .shelfgrid-kc-paged box, so the Product Filters extension can refresh it too. Without
	 * JavaScript each tab is a link (?sgc_{id}={tab}).
	 */
	public function render_tabs( array $s ) {
		$tabs = array_values( array_filter( (array) $s['tabs'], static fn( $t ) => is_array( $t ) && '' !== trim( (string) ( $t['label'] ?? '' ) ) ) );
		if ( ! $tabs ) {
			return '';
		}
		$id = (string) ( $s['_id'] ?? '' );
		if ( \SHELFGRID\Kit_Ajax::$request ) {
			$active = (int) \SHELFGRID\Kit_Ajax::$request['term'];
		} else {
			$active = isset( $_GET[ 'sgc_' . $id ] ) ? absint( $_GET[ 'sgc_' . $id ] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public tab links.
		}
		$active = $active >= 0 && $active < count( $tabs ) ? $active : 0;

		$uid    = 'shelfgrid-pt-' . substr( md5( $this->get_id() . wp_json_encode( $tabs ) ), 0, 8 );
		$editor = \SHELFGRID_BC\Plugin::is_editor_preview();
		if ( ! $editor ) {
			wp_enqueue_script( 'shelfgrid-card-kit' );
			wp_enqueue_script( self::SCRIPT );
			if ( count( $tabs ) > 1 ) {
				wp_enqueue_script( \SHELFGRID\Kit_Ajax::SCRIPT );
			}
			if ( 'yes' === $s['show_cart'] ) {
				wp_enqueue_script( 'wc-add-to-cart' );
			}
		}

		$tab    = $tabs[ $active ];
		$source = isset( self::sources()[ $tab['source'] ?? '' ] ) ? $tab['source'] : 'latest';
		$query  = $this->build_query( [ 'source' => $source, 'categories' => $tab['categories'] ?? [], 'products' => [], 'orderby' => 'date', 'theme_builder' => '' ] + $s );
		$cards  = [];
		foreach ( $query->posts as $post ) {
			$product = wc_get_product( $post );
			if ( $product && $product->is_visible() ) {
				$cards[] = $this->card_html( $product, $s, count( $cards ) );
			}
		}

		// Tab links: the visitor's page (the AJAX request's `url`), this block's tab replaced.
		$base = \SHELFGRID\Kit_Ajax::$request['url'] ?? '';
		if ( ! $base ) {
			$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : wp_parse_url( home_url(), PHP_URL_HOST );
			$uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
			$base = ( is_ssl() ? 'https://' : 'http://' ) . $host . $uri;
		}
		$base    = remove_query_arg( [ 'sgc_' . $id, 'sgp_' . $id ], $base );
		$pane_id = $uid . '-pane';
		$nav     = '';
		foreach ( $tabs as $i => $t ) {
			$on   = $i === $active;
			$nav .= '<a class="shelfgrid-ptabs__tab' . ( $on ? ' is-active' : '' ) . '" href="' . esc_url( $i ? add_query_arg( 'sgc_' . $id, $i, $base ) : $base ) . '" data-shelfgrid-kc-tab data-term="' . (int) $i . '" role="tab" id="' . esc_attr( $uid . '-tab-' . $i ) . '" aria-controls="' . esc_attr( $pane_id ) . '" aria-selected="' . ( $on ? 'true' : 'false' ) . '"' . ( $on ? '' : ' tabindex="-1"' ) . '>' . esc_html( $t['label'] ) . '</a>';
		}
		$title = '';
		if ( '' !== trim( (string) $s['heading'] ) ) {
			$tag   = in_array( $s['heading_tag'], [ 'h2', 'h3', 'h4', 'div' ], true ) ? $s['heading_tag'] : 'h2';
			$title = '<' . $tag . ' class="shelfgrid-kc-head__title">' . esc_html( $s['heading'] ) . '</' . $tag . '>';
		}

		$data = \SHELFGRID\Kit_Ajax::box_data( $this->get_block_name(), $this->kit_saved_attributes() );
		return '<div class="shelfgrid-ptabs shelfgrid-kc-paged" data-shelfgrid-ptabs data-shelfgrid-kc="' . esc_attr( wp_json_encode( $data ) ) . '" data-term="' . (int) $active . '">'
			. '<div class="shelfgrid-kc-head shelfgrid-d-flex shelfgrid-ptabs__head">' . $title . '<div class="shelfgrid-ptabs__nav shelfgrid-d-flex" role="tablist"' . ( $title ? '' : ' aria-label="' . esc_attr__( 'Products', 'shelfgrid' ) . '"' ) . '>' . $nav . '</div></div>'
			. '<div class="shelfgrid-ptabs__pane shelfgrid-kc-results" role="tabpanel" id="' . esc_attr( $pane_id ) . '" aria-labelledby="' . esc_attr( $uid . '-tab-' . $active ) . '">'
			. ( $cards ? $this->carousel_layout_html( $cards, $s, (string) $tab['label'] ) : '<p class="shelfgrid-kc-empty">' . esc_html( $s['nothing_found'] ) . '</p>' )
			. '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Tabs_Block() );
	}
);
