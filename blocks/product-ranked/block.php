<?php
/**
 * Product Ranked block: a numbered chart, best sellers first by default (WooCommerce's real
 * total sales). Each row is a big rank number (the top three in gold, silver and bronze), a small
 * photo, the name with its category and "N sold", the rating, the price, and icon buttons for
 * add to cart, the heart and quick view. "N sold" comes only from real orders and hides at zero;
 * nothing claims a time window the numbers don't have. One or two columns; with pagination the
 * numbers carry on from page to page. Built on the Product_Card_Kit trait.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Ranked_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;
	use \SHELFGRID\Kit_Box_Helpers;

	const STYLE = 'shelfgrid-product-ranked';

	/** Font family every part's Typography defaults to (the rank numbers use NUMBER_FONT). */
	const PART_FONT = 'DM Sans';

	/** Display face of the rank numbers. */
	const NUMBER_FONT = 'Bebas Neue';

	/** Row root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-ranked';

	/** Ink, accent (hovers, cart hover), muted text and button ground of the default look. */
	const INK    = '#18181b';
	const ACCENT = '#e11d48';
	const MUTED  = '#71717a';
	const BTN    = '#f4f4f5';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-ranked/product-ranked.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-ranked';
	}

	public function get_title() {
		return 'Product Ranked (ShelfGrid)';
	}

	public function get_icon() {
		return 'awards';
	}

	public function get_keywords() {
		return [ 'product', 'list', 'ranked', 'best sellers', 'top 10', 'chart', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		// No Heading section: put a Heading / Button block next to it.
		// Products popover (the query + the category filter switch), then Image Size below it.
		$this->register_query_controls(
			10,
			'best_selling',
			function () {
				$this->add_query_filter_controls();
			},
			function () {
				$this->add_kit_image_controls( '1/1', 'contain', [ 'size' ] );
			}
		);

		$this->register_kit_card_controls(
			[ 'show_sold', 'show_category', 'show_rating', 'show_wishlist', 'show_quickview', 'show_cart' ],
			[ 'show_sold' => '"N sold" (real orders)' ],
			function () {
				$this->add_control( 'rank_note', [
					'type' => Controls::RAW_HTML,
					'raw'  => 'Numbers follow the query order: keep Source on Best Selling for a true sales chart.',
				] );
			}
		);
		$this->register_kit_pagination_controls();

		// Style tab, first: General (columns, chart rules, row grid).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_kit_list_controls( [ 2, 2, 1 ], [ 0, 0 ] );
		$this->add_general_style_controls();
		$this->add_kit_image_controls( '1/1', 'contain', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		$this->register_kit_paging_style_controls();

		// Not offered on this block: the square ratio (Image > Height overrides it), the default quick
		// view template and two-line titles (Title > Line Clamp). Hidden rather than removed, so
		// their defaults still write the CSS.
		foreach ( [ 'image_ratio', 'quickview_template', 'title_lines' ] as $id ) {
			$this->controls[ $id ]['type'] = Controls::HIDDEN;
			unset( $this->controls[ $id ]['condition'] );
		}
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by part. Every size, colour and spacing of the chart is a control default here;
	 * product-ranked.css keeps behaviour and structure only. Selectors start with
	 * {{WRAPPER}} .shelfgrid-ranked (a row), so they outrank the shared card kit.
	 * ------------------------------------------------------------------ */

	/** Chart columns and rules, rows, and the row grid (stacked on tablets and phones). */
	protected function add_general_style_controls() {
		$c    = self::C;
		$list = '{{WRAPPER}} .shelfgrid-kc-list';
		$row  = $c . ' .shelfgrid-ranked__row';
		$this->add_px_slider( 'list_col_gap', 'Column Gap', [ $list => 'column-gap: {{SIZE}}{{UNIT}};' ], 40, 100, [ 'responsive' => true, 'description' => 'Between the two chart columns (rows flow down, then across).' ] );
		$this->add_px_slider( 'list_rule_width', 'Top Rule', [ $list => 'border-top-style: solid; border-top-width: {{SIZE}}{{UNIT}};' ], 2, 8 );
		$this->add_color( 'list_rule_color', 'Top Rule Colour', $list, 'border-top-color', self::INK );

		$this->add_control( 'rows_heading', [ 'label' => 'Rows', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_box_dims( 'row_padding', 'Padding', $c, 'padding', [ 14, 4, 14, 4 ] );
		$this->add_px_slider( 'row_line_width', 'Divider Width', [ $c => 'border-bottom-style: solid; border-bottom-width: {{SIZE}}{{UNIT}};' ], 1, 4 );
		$this->add_color( 'row_line_color', 'Divider Colour', $c, 'border-bottom-color', '#e4e4e7' );
		$this->add_color( 'row_bg_hover', 'Hover Background', $c . ':hover', 'background', '#fafafa' );

		$this->add_responsive_control( 'rank_col', [
			'label'          => 'Number Column',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'rem', 'px' ],
			'range'          => [ 'rem' => [ 'min' => 1, 'max' => 6, 'step' => 0.1 ], 'px' => [ 'min' => 16, 'max' => 100 ] ],
			'default'        => [ 'size' => 3.2, 'unit' => 'rem' ],
			'tablet_default' => [ 'size' => 2.4, 'unit' => 'rem' ],
			'mobile_default' => [ 'size' => 2.4, 'unit' => 'rem' ],
			'separator'      => 'before',
		] );
		$this->add_px_slider( 'photo_col', 'Photo Width', [
			$row => 'grid-template-columns: {{rank_col.SIZE}}{{rank_col.UNIT}} {{SIZE}}{{UNIT}} minmax(0, 1fr) auto;',
		], 72, 160, [ 'tablet_default' => 56, 'mobile_default' => 56 ] );
		$this->add_responsive_control( 'row_stacked', [
			'label'          => 'Price Under the Name',
			'type'           => Controls::SWITCHER,
			'default'        => '',
			'tablet_default' => 'yes',
			'mobile_default' => 'yes',
			'description'    => 'Price and buttons on a line under the name (on by default on tablets and phones).',
			'selectors'      => [
				// After Photo Width, so on the same device this template wins.
				$row                            => 'grid-template-columns: {{rank_col.SIZE}}{{rank_col.UNIT}} {{photo_col.SIZE}}{{photo_col.UNIT}} minmax(0, 1fr);',
				$c . ' .shelfgrid-ranked__end' => 'grid-column: 3; flex-direction: row; flex-wrap: wrap; align-items: center; justify-content: space-between;',
				$c . ' .shelfgrid-kc__price'   => 'text-align: left;',
			],
		] );
		$this->add_px_slider( 'row_col_gap', 'Column Gap', [ $row => 'column-gap: {{SIZE}}{{UNIT}};' ], 16, 40, [ 'responsive' => true ] );
		$this->add_px_slider( 'row_row_gap', 'Line Gap (Stacked)', [ $row => 'row-gap: {{SIZE}}{{UNIT}};' ], null, 30, [ 'tablet_default' => 8, 'mobile_default' => 8 ] );
		$this->add_px_slider( 'info_gap', 'Space Between Lines', [ $c . ' .shelfgrid-ranked__info' => 'gap: {{SIZE}}{{UNIT}};' ], 3, 20 );
		$this->add_px_slider( 'end_gap', 'Price to Buttons', [ $c . ' .shelfgrid-ranked__end' => 'gap: {{SIZE}}{{UNIT}};' ], 8, 30, [ 'tablet_default' => 6, 'mobile_default' => 6 ] );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Rank numbers ---------------------------------------------------- */
		$this->start_controls_section( 'section_rank_style', [ 'label' => 'Rank Numbers', 'tab' => Controls::TAB_STYLE ] );
		$no = $c . ' .shelfgrid-ranked__no';
		$this->add_part_typography( 'rank_typo', $no, [
			'font_family' => [ 'default' => self::NUMBER_FONT ],
			'font_size'   => [ 'default' => self::px( 44 ), 'tablet_default' => self::px( 36 ), 'mobile_default' => self::px( 36 ) ],
			'line_height' => [ 'default' => [ 'size' => 0.9, 'unit' => 'em' ] ],
		] );
		$this->add_px_slider( 'rank_top_size', 'Top Three Size', [ $c . '.is-top .shelfgrid-ranked__no' => 'font-size: {{SIZE}}{{UNIT}};' ], 52, 120, [ 'tablet_default' => 36, 'mobile_default' => 36 ] );
		$this->add_color( 'rank_color', 'Color', $no, 'color', 'color-mix(in srgb, ' . self::INK . ' 22%, transparent)' );
		foreach ( [ 1 => [ 'Gold (#1)', '#d4a017' ], 2 => [ 'Silver (#2)', '#9ca3af' ], 3 => [ 'Bronze (#3)', '#b4693c' ] ] as $n => list( $label, $color ) ) {
			$this->add_color( 'rank_color_' . $n, $label, $c . '.is-top-' . $n . ' .shelfgrid-ranked__no', 'color', $color );
		}
		$this->end_controls_section();

		/* Image ----------------------------------------------------------- */
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$media = $c . ' .shelfgrid-kc__media';
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 20, 'max' => 200 ] ],
			'description' => 'Empty keeps the square photo (width: General > Photo Width).',
			'selectors'   => [ $media => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( 'contain' );
		$this->add_color( 'image_bg', 'Background', $media, 'background-color', '#f4f4f5' );
		$this->add_px_slider( 'image_radius', 'Radius', [ $media => 'border-radius: {{SIZE}}{{UNIT}};' ], 10, 40 );
		$this->add_responsive_control( 'image_inset', [
			'label'       => 'Image Padding',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%', 'px' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'     => [ 'size' => 8, 'unit' => '%' ],
			'description' => 'Space around the product inside its frame.',
			'selectors'   => [ $media . ' img' => 'padding: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_blend', [
			'label'       => 'Blend',
			'type'        => Controls::SELECT,
			'inline'      => true,
			'default'     => 'multiply',
			'options'     => [ 'multiply' => 'Multiply', 'normal' => 'Normal' ],
			'description' => 'Multiply lets white photo backgrounds take the image background.',
			'selectors'   => [ $media . ' img' => 'mix-blend-mode: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$title = $c . ' .shelfgrid-kc__title';
		$this->add_part_typography( 'title_typo', $title, [
			'font_size'   => [ 'default' => self::px( 16 ) ],
			'font_weight' => [ 'default' => '600' ],
			'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ],
		] );
		$this->add_responsive_control( 'title_clamp', [
			'label'       => 'Line Clamp',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 6, 'step' => 1 ] ],
			'default'     => [ 'size' => 2, 'unit' => 'px' ],
			'description' => 'Longer titles are cut after this many lines with "…".',
			'selectors'   => [ $title . ' a' => '-webkit-line-clamp: {{SIZE}}; line-clamp: {{SIZE}};' ],
		] );
		$this->add_hover_colors( 'title', $title . ', ' . $title . ' a', $title . ' a:hover', self::INK, self::ACCENT );
		$this->end_controls_section();

		/* Category + "N sold" line ---------------------------------------- */
		$this->start_controls_section( 'section_sub_style', [
			'label'      => 'Category & Sold',
			'tab'        => Controls::TAB_STYLE,
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'show_category', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_sold', 'operator' => '===', 'value' => 'yes' ],
				],
			],
		] );
		$sub = $c . ' .shelfgrid-ranked__sub';
		$cat = $c . ' .shelfgrid-kc__cat';
		$this->add_part_typography( 'sub_typo', $sub . ', ' . $cat, [ 'font_size' => [ 'default' => self::px( 12 ) ] ] );
		$this->add_hover_colors( 'sub', $sub . ', ' . $cat . ', ' . $sub . ' > * + *::before', $cat . ':hover', self::MUTED, self::ACCENT );
		$this->add_color( 'sold_color', '"N sold"', $c . ' .shelfgrid-ranked__sold', 'color', self::INK, [
			'selectors' => [ $c . ' .shelfgrid-ranked__sold' => 'color: {{VALUE}}; font-weight: 600;' ],
		] );
		$this->add_px_slider( 'sub_gap', 'Gap', [
			$sub                    => 'gap: 2px {{SIZE}}{{UNIT}};',
			$sub . ' > * + *::before' => 'margin-right: {{SIZE}}{{UNIT}};',
		], 8, 30, [ 'separator' => 'before', 'description' => 'Either side of the "·" between the category and "N sold".' ] );
		$this->end_controls_section();

		/* Rating ---------------------------------------------------------- */
		$this->start_controls_section( 'section_rating_style', [ 'label' => 'Rating', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_rating' => 'yes' ] ] );
		$rating = $c . ' .shelfgrid-kc__rating';
		$this->add_part_typography( 'rating_typo', $rating, [ 'font_size' => [ 'default' => self::px( 12 ) ] ] );
		$this->add_color( 'rating_star', 'Star', $rating . ' > svg', 'fill', '#f5b301' );
		$this->add_color( 'rating_value_color', 'Score', $rating . ' b', 'color', self::INK );
		$this->add_color( 'rating_color', 'Count', $rating, 'color', self::MUTED );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$price = $c . ' .shelfgrid-kc__price';
		$this->add_part_typography( 'price_typo', $price, [ 'font_size' => [ 'default' => self::px( 16 ) ], 'font_weight' => [ 'default' => '700' ] ] );
		$this->add_color( 'price_color', 'Price', $price, 'color', self::INK );
		$this->add_color( 'price_sale_color', 'Sale Price', $price . ' ins', 'color', self::INK );
		$this->add_color( 'price_old_color', 'Old Price', $price . ' del', 'color', self::MUTED );
		$this->add_px_slider( 'price_old_size', 'Old Price Size', [ $price . ' del' => 'font-size: {{SIZE}}{{UNIT}};' ], 12, 30 );
		$this->end_controls_section();

		/* Buttons (add to cart / wishlist / quick view) ------------------- */
		$this->start_controls_section( 'section_icons_style', [
			'label'      => 'Buttons',
			'tab'        => Controls::TAB_STYLE,
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'show_cart', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_wishlist', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_quickview', 'operator' => '===', 'value' => 'yes' ],
				],
			],
		] );
		$box  = $c . ' .shelfgrid-ranked__actions';
		$all  = $box . ' .shelfgrid-kc__icon';
		$icon = $box . ' .shelfgrid-kc__icon:not(.shelfgrid-kc__cart)';
		$cart = $box . ' .shelfgrid-kc__cart--icon';
		$this->add_px_slider( 'icon_size', 'Size', [ $all => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 34, 56, [ 'tablet_default' => 30, 'mobile_default' => 30 ] );
		$this->add_px_slider( 'icon_glyph_size', 'Icon Size', [ $all . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 16, 28 );
		$this->add_px_slider( 'icons_gap', 'Gap', [ $box => 'gap: {{SIZE}}{{UNIT}};' ], 6, 20, [ 'tablet_default' => 4, 'mobile_default' => 4 ] );
		$this->add_control( 'cart_heading', [ 'label' => 'Add to Cart', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_cart' => 'yes' ] ] );
		$this->start_controls_tabs( 'cart_style_tabs' );
		$this->start_controls_tab( 'cart_style_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'cart_color', 'Icon', $cart . ', ' . $cart . ':focus', 'color', '#ffffff' );
		$this->add_color( 'cart_bg', 'Background', $cart . ', ' . $cart . ':focus', 'background', self::INK );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_hover', [ 'label' => 'Hover' ] );
		$this->add_color( 'cart_color_hover', 'Icon', $cart . ':hover', 'color', '#ffffff' );
		$this->add_color( 'cart_bg_hover', 'Background', $cart . ':hover', 'background', self::ACCENT );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_added', [ 'label' => 'Added' ] );
		$this->add_color( 'cart_added_bg', 'Background', $cart . '.added', 'background', '#16a34a' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'icons_heading', [ 'label' => 'Wishlist & Quick View', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->start_controls_tabs( 'icon_style_tabs' );
		$this->start_controls_tab( 'icon_style_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'icon_color', 'Icon', $icon, 'color', self::INK );
		$this->add_color( 'icon_bg', 'Background', $icon . ', ' . $icon . ':focus', 'background', self::BTN );
		$this->add_color( 'icon_color_focus', 'Focus Icon', $icon . ':focus', 'color', self::ACCENT );
		$this->end_controls_tab();
		$this->start_controls_tab( 'icon_style_hover', [ 'label' => 'Hover' ] );
		$this->add_color( 'icon_color_hover', 'Icon', $icon . ':hover', 'color', '#ffffff' );
		$this->add_color( 'icon_bg_hover', 'Background', $icon . ':hover', 'background', self::INK );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_color( 'icon_wish_active', 'Wishlisted Heart', $box . ' .shelfgrid-kc__wish.is-active, ' . $box . ' .shelfgrid-kc__wish.is-active:hover', 'color', '#e5484d', [
			'separator' => 'before',
			'condition' => [ 'show_wishlist' => 'yes' ],
		] );
		$this->end_controls_section();
	}

	protected function kit_layout_html( array $cards, array $s ) {
		return $this->kit_list_html( $cards );
	}

	/** @return string One row (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$s['show_second_image'] = '';
		$sold                   = (int) $product->get_total_sales();
		$sub                    = $this->kit_category_html( $product, $s );
		if ( 'yes' === $s['show_sold'] && $sold > 0 ) {
			/* translators: %s: number sold. */
			$sub .= '<span class="shelfgrid-ranked__sold">' . esc_html( sprintf( __( '%s sold', 'shelfgrid' ), number_format_i18n( $sold ) ) ) . '</span>';
		}
		$actions = $this->kit_cart_html( $product, $s, 'icon' ) . $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s );

		// With pagination the numbers carry on: page 2 of 10 a page starts at 11.
		$rank = $index + ( max( 1, (int) $this->kit_page ) - 1 ) * max( 1, (int) ( $s['per_page'] ?? 10 ) );

		// The row root is the size container; the grid is on the inner row so it can reflow.
		return $this->kit_card_open( $product, 'shelfgrid-ranked' . ( $rank < 3 ? ' is-top is-top-' . ( $rank + 1 ) : '' ) )
			. '<div class="shelfgrid-ranked__row shelfgrid-d-grid">'
			. '<span class="shelfgrid-ranked__no">' . ( $rank + 1 ) . '</span>'
			. '<div class="shelfgrid-ranked__photo">' . $this->kit_media_html( $product, $s ) . '</div>'
			. '<div class="shelfgrid-ranked__info shelfgrid-d-flex">'
				. $this->kit_title_html( $product )
				. ( $sub ? '<div class="shelfgrid-ranked__sub shelfgrid-d-flex">' . $sub . '</div>' : '' )
				. $this->kit_rating_html( $product, $s )
			. '</div>'
			. '<div class="shelfgrid-ranked__end shelfgrid-d-flex">'
				. $this->kit_price_html( $product )
				. ( $actions ? '<div class="shelfgrid-ranked__actions shelfgrid-d-flex">' . $actions . '</div>' : '' )
			. '</div>'
			. '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Ranked_Block() );
	}
);
