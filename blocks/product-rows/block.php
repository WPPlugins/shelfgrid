<?php
/**
 * Product Rows block: the classic search-results list. Each row has the photo on the left, the
 * details in the middle (category, name, stars with the review count, the short description and
 * key attributes, colour dots) and a buy box on the right (price, "Save $X", stock, "Add to cart",
 * then quick view, the heart and Compare). Following list-view research: key attributes with
 * labels in the item, prices easy to scan in one column, and the same element order in every row.
 * On phones the buy box moves under the details. Built on the Product_Card_Kit trait.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Rows_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;
	use \SHELFGRID\Kit_Box_Helpers;

	const STYLE = 'shelfgrid-product-rows';

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'Public Sans';

	/** Row root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-rows';

	/** Ink, accent (sale price, links, hovers), muted text and divider of the default look. */
	const INK    = '#111827';
	const ACCENT = '#c2410c';
	const MUTED  = '#6b7280';
	const LINE   = '#f0f1f3';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-rows/product-rows.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-rows';
	}

	public function get_title() {
		return 'Product Rows (ShelfGrid)';
	}

	public function get_icon() {
		return 'list-view';
	}

	public function get_keywords() {
		return [ 'product', 'list', 'rows', 'search results', 'list view', 'details', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		// No Heading section: put a Heading / Button block next to it.
		// Products popover (the query + the category filter switch), then Image Size below it.
		$this->register_query_controls(
			6,
			'latest',
			function () {
				$this->add_query_filter_controls();
			},
			function () {
				$this->add_kit_image_controls( '1/1', 'contain', [ 'size' ] );
			}
		);

		$this->register_kit_card_controls(
			[ 'show_specs', 'show_savings', 'show_stock', 'show_compare', 'show_second_image', 'show_badges', 'show_category', 'show_rating', 'show_swatches', 'show_excerpt', 'show_wishlist', 'show_quickview', 'show_cart' ],
			[ 'show_specs' => 'Key Attributes', 'show_savings' => 'Savings', 'show_stock' => 'Stock Status', 'show_compare' => 'Compare' ],
			function () {
				$this->add_control( 'spec_rows', [
					'label'     => 'Attribute Rows',
					'type'      => Controls::NUMBER,
					'inline'    => true,
					'default'   => 3,
					'min'       => 1,
					'max'       => 6,
					'condition' => [ 'show_specs' => 'yes' ],
				] );
			}
		);
		$this->register_kit_pagination_controls();

		// Style tab, first: General (columns, gap, the row box and its three columns).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_kit_list_controls( [ 1, 1, 1 ], [ 16, 12 ] );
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
	 * Style tab, by part. Every size, colour and spacing of the list is a control default here;
	 * product-rows.css keeps behaviour and structure only. Selectors start with
	 * {{WRAPPER}} .shelfgrid-rows (a row), so they outrank the shared card kit.
	 * ------------------------------------------------------------------ */

	/** Row box and its three columns (photo | details | buy box; the buy box drops under on phones). */
	protected function add_general_style_controls() {
		$c    = self::C;
		$grid = $c . ' .shelfgrid-rows__grid';
		$buy  = $c . ' .shelfgrid-rows__buy';
		$this->add_control( 'card_heading', [ 'label' => 'Row', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->start_controls_tabs( 'card_style_tabs' );
		$this->start_controls_tab( 'card_style_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'card_bg', 'Background', $c, 'background', '#ffffff' );
		$this->add_line_border( 'card_border', $c, '#e5e7eb' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'card_style_hover', [ 'label' => 'Hover' ] );
		$this->add_color( 'card_border_color_hover', 'Border Color', $c . ':hover', 'border-color', '#d1d5db' );
		$this->add_control( 'card_shadow_hover', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'soft',
			'options'              => [ 'soft' => 'Soft', 'none' => 'None' ],
			'selectors_dictionary' => [ 'soft' => '0 10px 28px -20px rgba(17, 24, 39, .35)', 'none' => 'none' ],
			'selectors'            => [ $c . ':hover' => 'box-shadow: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_box_dims( 'card_padding', 'Padding', $c, 'padding', [ 16, 16, 16, 16 ], [ 'separator' => 'before' ] );
		$this->add_px_slider( 'card_radius', 'Radius', [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ], 14, 40 );

		$this->add_responsive_control( 'row_columns', [
			'label'          => 'Columns',
			'type'           => Controls::TEXT,
			'default'        => '200px minmax(0, 1fr) 220px',
			'mobile_default' => '96px minmax(0, 1fr)',
			'separator'      => 'before',
			'description'    => 'Grid columns: photo, details, buy box. Two columns put the buy box underneath (see Buy Box Under).',
			'selectors'      => [ $grid => 'grid-template-columns: {{VALUE}};' ],
		] );
		$this->add_px_slider( 'row_gap', 'Column Gap', [ $grid => 'gap: {{SIZE}}{{UNIT}};' ], 22, 60, [ 'mobile_default' => 12 ] );
		$this->add_px_slider( 'info_gap', 'Space Between Lines', [ self::C . ' .shelfgrid-rows__info' => 'gap: {{SIZE}}{{UNIT}};' ], 6, 30, [ 'description' => 'Between the lines of the details column.' ] );
		$this->add_responsive_control( 'buy_under', [
			'label'          => 'Buy Box Under',
			'type'           => Controls::SWITCHER,
			'default'        => '',
			'mobile_default' => 'yes',
			'description'    => 'The buy box as a row under the photo and details (on by default on phones).',
			'selectors'      => [
				$buy                         => 'grid-column: 1 / -1; flex-direction: row; flex-wrap: wrap; align-items: center;',
				$c . ' .shelfgrid-kc__price' => 'margin-right: auto;',
				$c . ' .shelfgrid-kc__cart--pill' => 'flex: 1 1 100%;',
			],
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
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 40, 'max' => 400 ] ],
			'description' => 'Empty keeps the square photo (width: General > Columns).',
			'selectors'   => [ $media => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( 'contain' );
		$this->add_color( 'image_bg', 'Background', $media, 'background-color', '#f3f4f6' );
		$this->add_px_slider( 'image_radius', 'Radius', [ $media => 'border-radius: {{SIZE}}{{UNIT}};' ], 10, 40 );
		$this->add_responsive_control( 'image_inset', [
			'label'       => 'Image Padding',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%', 'px' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'     => [ 'size' => 6, 'unit' => '%' ],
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

		/* Badges ---------------------------------------------------------- */
		$this->start_controls_section( 'section_badges_style', [ 'label' => 'Badges', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_badges' => 'yes' ] ] );
		$badge = $c . ' .shelfgrid-kc__badge';
		$this->add_px_slider( 'badges_offset', 'Offset', [ $c . ' .shelfgrid-kc__badges' => 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ], 8, 40 );
		$this->add_part_typography( 'badge_typo', $badge, [ 'font_size' => [ 'default' => self::px( 10 ) ] ] );
		$this->add_color( 'badge_color', 'Text', $badge, 'color', '#ffffff' );
		$this->add_color( 'badge_sale_bg', 'Sale Background', $c . ' .shelfgrid-kc__badge--sale', 'background', self::ACCENT );
		$this->add_color( 'badge_hot_bg', 'Featured Background', $c . ' .shelfgrid-kc__badge--hot', 'background', '#ff5a36' );
		$this->add_color( 'badge_new_bg', 'New Background', $c . ' .shelfgrid-kc__badge--new', 'background', '#111' );
		$this->add_box_dims( 'badge_padding', 'Padding', $badge, 'padding', [ 3, 8, 3, 8 ], [ 'separator' => 'before' ] );
		$this->add_px_slider( 'badge_radius', 'Radius', [ $badge => 'border-radius: {{SIZE}}{{UNIT}};' ], 4, 30 );
		$this->end_controls_section();

		/* Category -------------------------------------------------------- */
		$this->start_controls_section( 'section_category_style', [ 'label' => 'Category', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_category' => 'yes' ] ] );
		$cat = $c . ' .shelfgrid-kc__cat';
		$this->add_part_typography( 'cat_typo', $cat, [
			'font_size'      => [ 'default' => self::px( 12 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.04, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->add_hover_colors( 'cat', $cat, $cat . ':hover', self::MUTED, self::ACCENT );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$title = $c . ' .shelfgrid-kc__title';
		$this->add_part_typography( 'title_typo', $title, [
			'font_size'   => [ 'default' => self::px( 19 ), 'mobile_default' => self::px( 16 ) ],
			'font_weight' => [ 'default' => '700' ],
			'line_height' => [ 'default' => [ 'size' => 1.25, 'unit' => 'em' ] ],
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

		/* Rating (stars + review count) ----------------------------------- */
		$this->start_controls_section( 'section_rating_style', [ 'label' => 'Rating', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_rating' => 'yes' ] ] );
		$rrow = $c . ' .shelfgrid-rows__rating';
		$this->add_part_typography( 'rating_typo', $rrow, [ 'font_size' => [ 'default' => self::px( 13 ) ] ] );
		$this->add_color( 'rating_star', 'Stars', $c . ' .shelfgrid-kc__stars-on svg', 'fill', '#f5b301' );
		$this->add_color( 'rating_star_off', 'Empty Stars', $c . ' .shelfgrid-kc__stars-off svg', 'fill', 'color-mix(in srgb, ' . self::MUTED . ' 40%, transparent)' );
		$this->add_px_slider( 'rating_star_size', 'Star Size', [ $c . ' .shelfgrid-kc__rating--stars svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 13, 30 );
		$this->add_hover_colors( 'rating_link', $rrow . ' a', $rrow . ' a:hover', self::ACCENT, '' );
		$this->add_px_slider( 'rating_gap', 'Gap to Count', [ $rrow => 'gap: {{SIZE}}{{UNIT}};' ], 8, 30 );
		$this->end_controls_section();

		/* Short description ----------------------------------------------- */
		$this->start_controls_section( 'section_excerpt_style', [ 'label' => 'Short Description', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_excerpt' => 'yes' ] ] );
		$excerpt = $c . ' .shelfgrid-kc__excerpt';
		$this->add_responsive_control( 'excerpt_display', [
			'label'          => 'Show',
			'type'           => Controls::SELECT,
			'default'        => 'block',
			'mobile_default' => 'none',
			'options'        => [ 'block' => 'Show', 'none' => 'Hide' ],
			'selectors'      => [ $excerpt => 'display: {{VALUE}};' ],
		] );
		$this->add_part_typography( 'excerpt_typo', $excerpt, [ 'font_size' => [ 'default' => self::px( 14 ) ], 'line_height' => [ 'default' => [ 'size' => 1.55, 'unit' => 'em' ] ] ] );
		$this->add_color( 'excerpt_color', 'Color', $excerpt, 'color', self::MUTED );
		$this->end_controls_section();

		/* Key attributes -------------------------------------------------- */
		$this->start_controls_section( 'section_specs_style', [ 'label' => 'Key Attributes', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_specs' => 'yes' ] ] );
		$specs = $c . ' .shelfgrid-kc__specs';
		$this->add_responsive_control( 'specs_display', [
			'label'          => 'Show',
			'type'           => Controls::SELECT,
			'default'        => 'grid',
			'mobile_default' => 'none',
			'options'        => [ 'grid' => 'Show', 'none' => 'Hide' ],
			'selectors'      => [ $specs => 'display: {{VALUE}};' ],
		] );
		$this->add_part_typography( 'specs_typo', $specs, [ 'font_size' => [ 'default' => self::px( 12 ) ] ] );
		$this->add_color( 'specs_label_color', 'Label', $specs . ' dt', 'color', self::MUTED );
		$this->add_color( 'specs_value_color', 'Value', $specs . ' dd', 'color', self::INK, [
			'selectors' => [ $specs . ' dd' => 'color: {{VALUE}}; font-weight: 500;' ],
		] );
		$this->add_color( 'specs_bullet', 'Bullet', $specs . ' > div::before', 'background', self::MUTED );
		$this->add_px_slider( 'specs_gap', 'Space Between Rows', [ $specs => 'gap: {{SIZE}}{{UNIT}};' ], 2, 20, [ 'separator' => 'before' ] );
		$this->add_px_slider( 'specs_indent', 'Indent', [ $specs => 'padding-left: {{SIZE}}{{UNIT}};' ], 16, 40 );
		$this->end_controls_section();

		/* Colour swatches ------------------------------------------------- */
		$this->start_controls_section( 'section_swatches_style', [ 'label' => 'Colour Swatches', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_swatches' => 'yes' ] ] );
		$this->add_control( 'swatch_ring', [
			'label'     => 'Ring',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $c . ' .shelfgrid-kc__swatch' => 'box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .12), 0 0 0 2px {{VALUE}};' ],
		] );
		$this->add_color( 'swatch_more_color', '"+N" Text', $c . ' .shelfgrid-kc__swatch-more', 'color', self::MUTED );
		$this->add_part_typography( 'swatch_more_typo', $c . ' .shelfgrid-kc__swatch-more', [ 'font_size' => [ 'default' => self::px( 12 ) ] ] );
		$this->end_controls_section();

		/* Buy box ----------------------------------------------------------- */
		$this->start_controls_section( 'section_buy_style', [ 'label' => 'Buy Box', 'tab' => Controls::TAB_STYLE ] );
		$buy = $c . ' .shelfgrid-rows__buy';
		$this->add_px_slider( 'buy_gap', 'Space Between Lines', [ $buy => 'gap: {{SIZE}}{{UNIT}};' ], 8, 30 );
		$this->add_px_slider( 'buy_col_gap', 'Gap Across (Under)', [ $buy => 'column-gap: {{SIZE}}{{UNIT}};' ], null, 30, [ 'mobile_default' => 12, 'description' => 'Between price and stock when the buy box sits under the details.' ] );
		$this->add_box_dims( 'buy_padding', 'Padding', $buy, 'padding', [ 0, 0, 0, 22 ], [ 'mobile_default' => [ 12, 0, 0, 0 ] ] );
		$this->add_responsive_control( 'buy_line_side', [
			'label'                => 'Divider',
			'type'                 => Controls::SELECT,
			'default'              => 'left',
			'mobile_default'       => 'top',
			'options'              => [ 'left' => 'Left', 'top' => 'Top', 'none' => 'None' ],
			'selectors_dictionary' => [ 'left' => 'border-top: 0; border-left: 1px solid', 'top' => 'border-left: 0; border-top: 1px solid', 'none' => 'border: 0' ],
			'selectors'            => [ $buy => '{{VALUE}} {{buy_line_color.VALUE}};' ],
		] );
		$this->add_color( 'buy_line_color', 'Divider Colour', $buy, 'border-color', self::LINE );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$price = $c . ' .shelfgrid-kc__price';
		$this->add_part_typography( 'price_typo', $price, [
			'font_size'      => [ 'default' => self::px( 24 ), 'mobile_default' => self::px( 20 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.02, 'unit' => 'em' ] ],
		] );
		$this->add_color( 'price_color', 'Price', $price, 'color', self::INK );
		$this->add_color( 'price_sale_color', 'Sale Price', $price . ' ins', 'color', self::ACCENT );
		$this->add_color( 'price_old_color', 'Old Price', $price . ' del', 'color', self::MUTED );
		$this->end_controls_section();

		/* Savings ----------------------------------------------------------- */
		$this->start_controls_section( 'section_save_style', [ 'label' => 'Savings', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_savings' => 'yes' ] ] );
		$save = $c . ' .shelfgrid-kc__save';
		$this->add_part_typography( 'save_typo', $save, [ 'font_size' => [ 'default' => self::px( 12 ) ], 'font_weight' => [ 'default' => '700' ] ] );
		$this->add_color( 'save_color', 'Text', $save, 'color', self::ACCENT );
		$this->add_color( 'save_bg', 'Background', $save, 'background', 'color-mix(in srgb, ' . self::ACCENT . ' 12%, transparent)' );
		$this->end_controls_section();

		/* Stock ----------------------------------------------------------- */
		$this->start_controls_section( 'section_stock_style', [ 'label' => 'Stock Status', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_stock' => 'yes' ] ] );
		$stock = $c . ' .shelfgrid-kc__stock';
		$this->add_part_typography( 'stock_typo', $stock, [ 'font_size' => [ 'default' => self::px( 12 ) ], 'font_weight' => [ 'default' => '600' ] ] );
		$this->add_color( 'stock_in_color', 'In Stock', $stock . '.is-in', 'color', '#1f9d55' );
		$this->add_color( 'stock_low_color', 'Low / Backorder', $stock . '.is-low', 'color', '#d97706' );
		$this->add_color( 'stock_out_color', 'Out of Stock', $stock . '.is-out', 'color', '#dc2626' );
		$this->end_controls_section();

		/* Add to Cart ----------------------------------------------------- */
		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Add to Cart', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes' ] ] );
		$btn = $c . ' .shelfgrid-kc__cart--pill';
		$this->add_part_typography( 'cart_typo', $btn, [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '600' ], 'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ] ] );
		$this->start_controls_tabs( 'cart_style_tabs' );
		$this->start_controls_tab( 'cart_style_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'cart_color', 'Text', $btn . ', ' . $btn . ':focus', 'color', '#111827' );
		$this->add_color( 'cart_bg', 'Background', $btn . ', ' . $btn . ':focus', 'background', '#fbbf24' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_hover', [ 'label' => 'Hover' ] );
		$this->add_color( 'cart_color_hover', 'Text', $btn . ':hover', 'color', '#111827' );
		$this->add_color( 'cart_bg_hover', 'Background', $btn . ':hover', 'background', '#f59e0b' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_added', [ 'label' => 'Added' ] );
		$this->add_color( 'cart_added_color', 'Text', $btn . '.added', 'color', '#ffffff' );
		$this->add_color( 'cart_added_bg', 'Background', $btn . '.added', 'background', '#16a34a' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_px_slider( 'cart_height', 'Height', [ $btn => 'height: {{SIZE}}{{UNIT}};' ], 42, 64, [ 'separator' => 'before', 'responsive' => true ] );
		$this->add_box_dims( 'cart_padding', 'Padding', $btn, 'padding', [ 0, 14, 0, 14 ] );
		$this->add_box_dims( 'cart_margin', 'Margin', $btn, 'margin', [ 4, 0, 0, 0 ], [ 'mobile_default' => [ 0, 0, 0, 0 ] ] );
		$this->add_px_slider( 'cart_radius', 'Radius', [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ], 999, 100 );
		$this->add_px_slider( 'cart_gap', 'Icon Gap', [ $btn => 'gap: {{SIZE}}{{UNIT}};' ], 8, 20 );
		$this->add_px_slider( 'cart_icon_size', 'Icon Size', [ $btn . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 16, 28 );
		$this->end_controls_section();

		/* Tools (quick view link, heart, compare) ------------------------- */
		$this->start_controls_section( 'section_tools_style', [
			'label'      => 'Quick View, Wishlist & Compare',
			'tab'        => Controls::TAB_STYLE,
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'show_quickview', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_wishlist', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_compare', 'operator' => '===', 'value' => 'yes' ],
				],
			],
		] );
		$tools = $c . ' .shelfgrid-rows__tools';
		$qv    = $tools . ' .shelfgrid-kc__qv';
		$wish  = $tools . ' .shelfgrid-kc__wish';
		$cmp   = $tools . ' .shelfgrid-kc__compare';
		$this->add_px_slider( 'tools_gap', 'Gap', [ $tools => 'gap: 4px {{SIZE}}{{UNIT}};' ], 12, 30 );
		$this->add_part_typography( 'tools_typo', $qv, [ 'font_size' => [ 'default' => self::px( 13 ) ] ] );
		$this->add_px_slider( 'tools_icon_size', 'Icon Size', [ $qv . ' svg, ' . $wish . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 16, 28 );
		$this->add_px_slider( 'qv_gap', 'Quick View Icon Gap', [ $qv => 'gap: {{SIZE}}{{UNIT}};' ], 6, 20 );
		$this->add_px_slider( 'qv_padding', 'Quick View Padding', [ $qv => 'padding: {{SIZE}}{{UNIT}} 0;' ], 4, 20, [ 'description' => 'Above and below the link.' ] );
		$this->add_hover_colors( 'qv',$qv . ', ' . $qv . ':hover, ' . $qv . ':focus', $qv . ':hover', self::INK, '' );
		$this->add_control( 'wish_heading', [ 'label' => 'Wishlist', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_wishlist' => 'yes' ] ] );
		$this->add_px_slider( 'wish_size', 'Size', [ $wish => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 32, 56 );
		$this->add_color( 'wish_color', 'Icon', $wish, 'color', self::INK );
		$this->add_color( 'wish_bg', 'Background', $wish . ', ' . $wish . ':hover, ' . $wish . ':focus', 'background', '#f3f4f6' );
		$this->add_color( 'wish_color_hover', 'Hover Icon', $wish . ':hover, ' . $wish . ':focus', 'color', self::ACCENT );
		$this->add_color( 'icon_wish_active', 'Wishlisted Heart', $wish . '.is-active, ' . $wish . '.is-active:hover', 'color', '#e5484d' );
		$this->add_control( 'compare_heading', [ 'label' => 'Compare', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_compare' => 'yes' ] ] );
		$this->add_part_typography( 'compare_typo', $cmp, [ 'font_size' => [ 'default' => self::px( 12 ) ], 'font_weight' => [ 'default' => '600' ] ] );
		$this->add_color( 'compare_color', 'Text', $cmp . ', ' . $cmp . ':focus', 'color', self::MUTED );
		$this->add_color( 'compare_color_active', 'Hover / Chosen', $cmp . ':hover, ' . $cmp . '.is-active', 'color', self::INK );
		$this->add_color( 'compare_box_active', 'Chosen Box', $cmp . '.is-active .shelfgrid-kc__compare-box', 'background', self::ACCENT, [
			'selectors' => [ $cmp . '.is-active .shelfgrid-kc__compare-box' => 'border-color: {{VALUE}}; background: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	protected function kit_layout_html( array $cards, array $s ) {
		return $this->kit_list_html( $cards );
	}

	/** @return string One row (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$s['excerpt_words'] = min( (int) $s['excerpt_words'], 28 );
		$rating             = $this->kit_rating_html( $product, $s, 'stars' );
		$count              = (int) $product->get_review_count();
		$tools              = $this->kit_quickview_html( $product, $s, true ) . $this->kit_wishlist_html( $product, $s ) . ( 'yes' === $s['show_compare'] ? $this->kit_compare_html( $product ) : '' );

		return $this->kit_card_open( $product, 'shelfgrid-rows' )
			. '<div class="shelfgrid-rows__grid shelfgrid-d-grid">'
				. '<div class="shelfgrid-rows__photo">' . $this->kit_media_html( $product, $s ) . $this->kit_badges_html( $product, $s ) . '</div>'
				. '<div class="shelfgrid-rows__info shelfgrid-d-flex">'
					. $this->kit_category_html( $product, $s )
					. $this->kit_title_html( $product )
					. ( $rating ? '<div class="shelfgrid-rows__rating shelfgrid-d-flex">' . $rating
						/* translators: %d: number of reviews. */
						. '<a href="' . esc_url( $product->get_permalink() . '#reviews' ) . '">' . esc_html( sprintf( _n( '%d review', '%d reviews', $count, 'shelfgrid' ), $count ) ) . '</a></div>' : '' )
					. $this->kit_excerpt_html( $product, $s )
					. ( 'yes' === $s['show_specs'] ? $this->kit_specs_html( $product, (int) $s['spec_rows'] ) : '' )
					. $this->kit_swatches_html( $product, $s )
				. '</div>'
				. '<div class="shelfgrid-rows__buy shelfgrid-d-flex">'
					. $this->kit_price_html( $product )
					. ( 'yes' === $s['show_savings'] ? $this->kit_savings_html( $product ) : '' )
					. ( 'yes' === $s['show_stock'] ? $this->kit_stock_status_html( $product ) : '' )
					. $this->kit_cart_html( $product, $s, 'pill' )
					. ( $tools ? '<div class="shelfgrid-rows__tools shelfgrid-d-flex">' . $tools . '</div>' : '' )
				. '</div>'
			. '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Rows_Block() );
	}
);
