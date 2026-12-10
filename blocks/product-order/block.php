<?php
/**
 * Product Order block: a quick-order list for shoppers who buy several things at once (trade,
 * B2B, repeat orders). One dense row per product under a column header: photo, name with SKU and
 * category, stock, unit price, a quantity stepper and "Add to cart" (which sends the chosen
 * quantity: assets/js/card-kit.js keeps them in step), then the heart and quick view. Stock is
 * shown on the line, as quick-order research recommends; products that need options get a
 * "Select options" link instead of the stepper. On tablets and phones the rows stack the controls
 * under the name. Built on the Product_Card_Kit trait.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Order_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;
	use \SHELFGRID\Kit_Box_Helpers;

	const STYLE = 'shelfgrid-product-order';

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'Mulish';

	/** Row root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-order';

	/** Ink, accent (sale price, button, hovers), muted text, lines and the header ground of the default look. */
	const INK    = '#0f172a';
	const ACCENT = '#0f766e';
	const MUTED  = '#64748b';
	const LINE   = '#e2e8f0';
	const HEAD   = '#f8fafc';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-order/product-order.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-order';
	}

	public function get_title() {
		return 'Product Quick Order (ShelfGrid)';
	}

	public function get_icon() {
		return 'clipboard';
	}

	public function get_keywords() {
		return [ 'product', 'list', 'quick order', 'bulk', 'b2b', 'quantity', 'table', 'wholesale', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		// No Heading section: put a Heading / Button block next to it.
		// Products popover (the query + the category filter switch), then Image Size below it.
		$this->register_query_controls(
			10,
			'latest',
			function () {
				$this->add_query_filter_controls();
			},
			function () {
				$this->add_kit_image_controls( '1/1', 'contain', [ 'size' ] );
			}
		);

		$this->register_kit_card_controls(
			[ 'show_sku', 'show_stock', 'show_category', 'show_wishlist', 'show_quickview', 'show_cart' ],
			[ 'show_sku' => 'SKU', 'show_stock' => 'Stock' ],
			function () {
				$this->add_control( 'show_header', [
					'label'     => 'Column Header',
					'type'      => Controls::SWITCHER,
					'default'   => 'yes',
					'separator' => 'before',
				] );
			}
		);
		$this->register_kit_pagination_controls();

		// Style tab, first: General (columns, the table box, row layout).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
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
	 * Style tab, by part. Every size, colour and spacing of the order sheet is a control default
	 * here; product-order.css keeps behaviour and structure only. Selectors start with
	 * {{WRAPPER}} .shelfgrid-order (a row), so they outrank the shared card kit.
	 * ------------------------------------------------------------------ */

	/** Column widths, table box, rows and the stacked (narrow) row layout. */
	protected function add_general_style_controls() {
		$c     = self::C;
		$row   = $c . ' .shelfgrid-order__row';
		$table = '{{WRAPPER}} .shelfgrid-order__table';
		$this->add_responsive_control( 'order_columns', [
			'label'          => 'Columns',
			'type'           => Controls::TEXT,
			'default'        => '56px minmax(0, 1fr) 110px 136px 112px 220px',
			'tablet_default' => '56px 56px minmax(0, 1fr) auto',
			'mobile_default' => '56px 56px minmax(0, 1fr) auto',
			'description'    => 'Grid columns: photo, name, stock, price, quantity, buttons. Stacked rows: photo, photo, name, price.',
			'selectors'      => [ $row => 'grid-template-columns: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'row_stacked', [
			'label'          => 'Stacked Rows',
			'type'           => Controls::SWITCHER,
			'default'        => '',
			'tablet_default' => 'yes',
			'mobile_default' => 'yes',
			'description'    => 'Photo | name + price; stock with the heart / quick view; then quantity and "Add to cart" (on by default on tablets and phones).',
			'selectors'      => [
				$row                                => 'grid-template-areas: "photo name name price" "photo stock stock icons" "qty qty add add";',
				$c . ' .shelfgrid-order__photo'     => 'grid-area: photo; align-self: start;',
				$c . ' .shelfgrid-order__name'      => 'grid-area: name;',
				$c . ' .shelfgrid-order__price'     => 'grid-area: price;',
				$c . ' .shelfgrid-order__stock'     => 'grid-area: stock;',
				$c . ' .shelfgrid-order__qty'       => 'grid-area: qty;',
				$c . ' .shelfgrid-order__qty:empty' => 'display: none;',
				// The add box steps aside so its button and icons can sit in different areas.
				$c . ' .shelfgrid-order__add'       => 'display: contents;',
				$c . ' .shelfgrid-kc__cart--pill'   => 'grid-area: add;',
				$c . ' .shelfgrid-order__row:not(:has(.shelfgrid-kc__qty)) .shelfgrid-kc__cart--pill' => 'grid-column: 1 / -1;',
				$c . ' .shelfgrid-order__icons'     => 'grid-area: icons; justify-self: end;',
				$c . ' .shelfgrid-kc__price'        => 'text-align: right;',
			],
		] );
		$this->add_px_slider( 'row_col_gap', 'Column Gap', [ $row => 'column-gap: {{SIZE}}{{UNIT}};' ], 16, 40, [ 'tablet_default' => 12, 'mobile_default' => 12 ] );
		$this->add_px_slider( 'row_row_gap', 'Line Gap (Stacked)', [ $row => 'row-gap: {{SIZE}}{{UNIT}};' ], null, 30, [ 'tablet_default' => 8, 'mobile_default' => 8 ] );

		$this->add_control( 'table_heading', [ 'label' => 'Table', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_color( 'table_bg', 'Background', $table, 'background', '#ffffff' );
		$this->add_line_border( 'table_border', $table, self::LINE );
		$this->add_px_slider( 'table_radius', 'Radius', [ $table => 'border-radius: {{SIZE}}{{UNIT}};' ], 14, 40 );

		$this->add_control( 'rows_heading', [ 'label' => 'Rows', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_box_dims( 'row_padding', 'Padding', $c, 'padding', [ 10, 16, 10, 16 ] );
		$this->add_px_slider( 'row_line_width', 'Divider Width', [ $c => 'border-bottom-style: solid; border-bottom-width: {{SIZE}}{{UNIT}};' ], 1, 4 );
		$this->add_color( 'row_line_color', 'Divider Colour', $c, 'border-bottom-color', '#eef2f6' );
		$this->add_color( 'row_bg_hover', 'Hover Background', $c . ':hover', 'background', self::HEAD );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Column header --------------------------------------------------- */
		$this->start_controls_section( 'section_head_style', [ 'label' => 'Column Header', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_header' => 'yes' ] ] );
		$head = '{{WRAPPER}} .shelfgrid-order__head';
		$this->add_responsive_control( 'head_display', [
			'label'          => 'Show',
			'type'           => Controls::SELECT,
			'default'        => 'grid',
			'mobile_default' => 'none',
			'options'        => [ 'grid' => 'Show', 'none' => 'Hide' ],
			// The header shares the rows' wide column template.
			'selectors'      => [ $head => 'display: {{VALUE}}; grid-template-columns: {{order_columns.VALUE}};' ],
		] );
		$this->add_part_typography( 'head_typo', $head, [
			'font_size'      => [ 'default' => self::px( 11 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.06, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->add_color( 'head_color', 'Text', $head, 'color', self::MUTED );
		$this->add_color( 'head_bg', 'Background', $head, 'background', self::HEAD );
		$this->add_box_dims( 'head_padding', 'Padding', $head, 'padding', [ 10, 16, 10, 16 ] );
		$this->add_px_slider( 'head_gap', 'Column Gap', [ $head => 'column-gap: {{SIZE}}{{UNIT}};' ], 16, 40 );
		$this->add_px_slider( 'head_line_width', 'Divider Width', [ $head => 'border-bottom-style: solid; border-bottom-width: {{SIZE}}{{UNIT}};' ], 1, 4 );
		$this->add_color( 'head_line_color', 'Divider Colour', $head, 'border-bottom-color', self::LINE );
		$this->end_controls_section();

		/* Image ----------------------------------------------------------- */
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$media = $c . ' .shelfgrid-kc__media';
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 20, 'max' => 200 ] ],
			'description' => 'Empty keeps the square photo (width: General > Columns).',
			'selectors'   => [ $media => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( 'contain' );
		$this->add_color( 'image_bg', 'Background', $media, 'background-color', '#f1f5f9' );
		$this->add_px_slider( 'image_radius', 'Radius', [ $media => 'border-radius: {{SIZE}}{{UNIT}};' ], 8, 30 );
		$this->add_responsive_control( 'image_inset', [
			'label'       => 'Image Padding',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%', 'px' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 30 ] ],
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

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$title = $c . ' .shelfgrid-kc__title';
		$this->add_part_typography( 'title_typo', $title, [
			'font_size'   => [ 'default' => self::px( 15 ) ],
			'font_weight' => [ 'default' => '700' ],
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

		/* SKU + category line --------------------------------------------- */
		$this->start_controls_section( 'section_meta_style', [
			'label'      => 'SKU & Category',
			'tab'        => Controls::TAB_STYLE,
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'show_sku', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_category', 'operator' => '===', 'value' => 'yes' ],
				],
			],
		] );
		$meta = $c . ' .shelfgrid-order__meta';
		$cat  = $c . ' .shelfgrid-kc__cat';
		$this->add_part_typography( 'meta_typo', $meta . ', ' . $cat, [ 'font_size' => [ 'default' => self::px( 12 ) ] ] );
		$this->add_hover_colors( 'meta', $meta . ', ' . $cat, $cat . ':hover', self::MUTED, self::ACCENT );
		$this->add_px_slider( 'meta_space', 'Space Above', [ $meta => 'margin-top: {{SIZE}}{{UNIT}};' ], 2, 20, [ 'separator' => 'before' ] );
		$this->add_px_slider( 'meta_gap', 'Gap', [ $meta => 'gap: 2px {{SIZE}}{{UNIT}};' ], 10, 30, [ 'description' => 'Between the SKU and the category (2px when they wrap).' ] );
		$this->end_controls_section();

		/* Stock ----------------------------------------------------------- */
		$this->start_controls_section( 'section_stock_style', [ 'label' => 'Stock', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_stock' => 'yes' ] ] );
		$stock = $c . ' .shelfgrid-kc__stock';
		$this->add_part_typography( 'stock_typo', $stock, [ 'font_size' => [ 'default' => self::px( 12 ) ], 'font_weight' => [ 'default' => '600' ] ] );
		$this->add_color( 'stock_in_color', 'In Stock', $stock . '.is-in', 'color', '#1f9d55' );
		$this->add_color( 'stock_low_color', 'Low / Backorder', $stock . '.is-low', 'color', '#d97706' );
		$this->add_color( 'stock_out_color', 'Out of Stock', $stock . '.is-out', 'color', '#dc2626' );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$price = $c . ' .shelfgrid-kc__price';
		$this->add_part_typography( 'price_typo', $price, [ 'font_size' => [ 'default' => self::px( 15 ) ], 'font_weight' => [ 'default' => '700' ] ] );
		$this->add_color( 'price_color', 'Price', $price, 'color', self::INK );
		$this->add_color( 'price_sale_color', 'Sale Price', $price . ' ins', 'color', self::ACCENT );
		$this->add_color( 'price_old_color', 'Old Price', $price . ' del', 'color', self::MUTED );
		$this->add_px_slider( 'price_old_size', 'Old Price Size', [ $price . ' del' => 'font-size: {{SIZE}}{{UNIT}};' ], 12, 30 );
		$this->end_controls_section();

		/* Quantity stepper ------------------------------------------------ */
		$this->start_controls_section( 'section_qty_style', [ 'label' => 'Quantity', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes' ] ] );
		$qty = $c . ' .shelfgrid-kc__qty';
		$this->add_part_typography( 'qty_typo', $qty );
		$this->add_color( 'qty_color', 'Text', $qty . ' .shelfgrid-kc__qty-btn, ' . $qty . ' .shelfgrid-kc__qty-input', 'color', self::INK );
		$this->add_color( 'qty_bg', 'Background', $qty, 'background', '#ffffff' );
		$this->add_color( 'qty_border', 'Border', $qty, 'border-color', 'color-mix(in srgb, ' . self::INK . ' 20%, transparent)', [ 'selectors' => [ $qty => 'border: 1px solid {{VALUE}};' ] ] );
		$this->add_color( 'qty_btn_hover', 'Button Hover', $qty . ' .shelfgrid-kc__qty-btn:hover', 'background', 'color-mix(in srgb, ' . self::INK . ' 8%, transparent)' );
		$this->add_color( 'qty_focus', 'Focus Ring', $qty . ' .shelfgrid-kc__qty-btn:focus-visible, ' . $qty . ' .shelfgrid-kc__qty-input:focus-visible', 'outline-color', self::ACCENT, [
			'selectors' => [ $qty . ' .shelfgrid-kc__qty-btn:focus-visible, ' . $qty . ' .shelfgrid-kc__qty-input:focus-visible' => 'outline: 2px solid {{VALUE}}; outline-offset: -2px;' ],
		] );
		$this->end_controls_section();

		/* Add to Cart (button) -------------------------------------------- */
		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Add to Cart', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes' ] ] );
		$btn = $c . ' .shelfgrid-kc__cart--pill';
		$var = $btn . '.product_type_variable';
		$this->add_part_typography( 'cart_typo', $btn, [
			'font_size'   => [ 'default' => self::px( 13 ), 'tablet_default' => self::px( 12 ), 'mobile_default' => self::px( 12 ) ],
			'font_weight' => [ 'default' => '700' ],
			'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
		] );
		$this->start_controls_tabs( 'cart_style_tabs' );
		$this->start_controls_tab( 'cart_style_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'cart_color', 'Text', $btn . ', ' . $btn . ':focus', 'color', '#ffffff' );
		$this->add_color( 'cart_bg', 'Background', $btn . ', ' . $btn . ':focus', 'background', self::ACCENT );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_hover', [ 'label' => 'Hover' ] );
		$this->add_color( 'cart_color_hover', 'Text', $btn . ':hover', 'color', '#ffffff' );
		$this->add_color( 'cart_bg_hover', 'Background', $btn . ':hover', 'background', 'color-mix(in srgb, ' . self::ACCENT . ' 82%, #000)' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_added', [ 'label' => 'Added' ] );
		$this->add_color( 'cart_added_bg', 'Background', $btn . '.added', 'background', '#16a34a' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'cart_options_heading', [ 'label' => '"Select Options" Button', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_color( 'cart_var_color', 'Text / Ring', $var . ', ' . $var . ':focus', 'color', self::ACCENT, [
			'selectors' => [ $var . ', ' . $var . ':focus' => 'background: transparent; box-shadow: inset 0 0 0 1.5px {{VALUE}}; color: {{VALUE}};' ],
		] );
		$this->add_color( 'cart_var_bg_hover', 'Hover Background', $var . ':hover', 'background', self::ACCENT, [
			'selectors' => [ $var . ':hover' => 'background: {{VALUE}}; color: #fff;' ],
		] );
		$this->add_px_slider( 'cart_height', 'Height', [ $btn => 'height: {{SIZE}}{{UNIT}};' ], 38, 64, [ 'separator' => 'before', 'responsive' => true ] );
		$this->add_box_dims( 'cart_padding', 'Padding', $btn, 'padding', [ 0, 12, 0, 12 ], [ 'tablet_default' => self::dims( 0, 10, 0, 10 ), 'mobile_default' => [ 0, 10, 0, 10 ] ] );
		$this->add_px_slider( 'cart_radius', 'Radius', [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ], 8, 40 );
		$this->add_px_slider( 'cart_gap', 'Icon Gap', [ $btn => 'gap: {{SIZE}}{{UNIT}};' ], 6, 20 );
		$this->add_px_slider( 'cart_icon_size', 'Icon Size', [ $btn . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 15, 28 );
		$this->add_px_slider( 'add_gap', 'Gap to Icons', [ $c . ' .shelfgrid-order__add' => 'gap: {{SIZE}}{{UNIT}};' ], 6, 30 );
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
		$box  = $c . ' .shelfgrid-order__icons';
		$icon = $box . ' .shelfgrid-kc__icon';
		$this->add_px_slider( 'icon_size', 'Size', [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 34, 56, [ 'responsive' => true ] );
		$this->add_px_slider( 'icon_glyph_size', 'Icon Size', [ $icon . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 16, 28 );
		$this->start_controls_tabs( 'icon_style_tabs' );
		$this->start_controls_tab( 'icon_style_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'icon_color', 'Icon', $icon, 'color', self::INK );
		$this->add_color( 'icon_bg', 'Background', $icon, 'background', 'transparent' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'icon_style_hover', [ 'label' => 'Hover' ] );
		$this->add_color( 'icon_color_hover', 'Icon', $icon . ':hover', 'color', self::INK );
		$this->add_color( 'icon_bg_hover', 'Background', $icon . ':hover', 'background', '#eef2f6' );
		$this->add_color( 'icon_color_focus', 'Focus Icon', $icon . ':focus', 'color', self::ACCENT );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_color( 'icon_wish_active', 'Wishlisted Heart', $box . ' .shelfgrid-kc__wish.is-active, ' . $box . ' .shelfgrid-kc__wish.is-active:hover', 'color', '#e5484d', [
			'separator' => 'before',
			'condition' => [ 'show_wishlist' => 'yes' ],
		] );
		$this->end_controls_section();
	}

	/** Rows under a column header (visual only: each row reads on its own). */
	protected function kit_layout_html( array $cards, array $s ) {
		$head = '';
		if ( 'yes' === $s['show_header'] ) {
			$head = '<div class="shelfgrid-order__head" aria-hidden="true"><span></span><span>' . esc_html__( 'Product', 'shelfgrid' ) . '</span>'
				. ( 'yes' === $s['show_stock'] ? '<span>' . esc_html__( 'Stock', 'shelfgrid' ) . '</span>' : '<span></span>' )
				. '<span>' . esc_html__( 'Price', 'shelfgrid' ) . '</span><span>' . esc_html__( 'Quantity', 'shelfgrid' ) . '</span><span></span></div>';
		}
		// The rows sit in a .shelfgrid-grid so "Load more" / infinite scroll append to it (assets/js/kit-paging.js).
		return '<div class="shelfgrid-order__table">' . $head . '<div class="shelfgrid-grid shelfgrid-d-grid shelfgrid-order__rows">' . implode( '', $cards ) . '</div></div>';
	}

	/** @return string One row (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$s['show_second_image'] = '';
		$meta                   = [];
		if ( 'yes' === $s['show_sku'] && $product->get_sku() ) {
			/* translators: %s: SKU. */
			$meta[] = '<span class="shelfgrid-order__sku">' . esc_html( sprintf( __( 'SKU %s', 'shelfgrid' ), $product->get_sku() ) ) . '</span>';
		}
		$cat = $this->kit_category_html( $product, $s );
		if ( $cat ) {
			$meta[] = $cat;
		}
		$icons = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s );

		return $this->kit_card_open( $product, 'shelfgrid-order' )
			. '<div class="shelfgrid-order__row shelfgrid-d-grid">'
				. '<div class="shelfgrid-order__photo">' . $this->kit_media_html( $product, $s ) . '</div>'
				. '<div class="shelfgrid-order__name">' . $this->kit_title_html( $product ) . ( $meta ? '<div class="shelfgrid-order__meta shelfgrid-d-flex">' . implode( '', $meta ) . '</div>' : '' ) . '</div>'
				. '<div class="shelfgrid-order__stock">' . ( 'yes' === $s['show_stock'] ? $this->kit_stock_status_html( $product ) : '' ) . '</div>'
				. '<div class="shelfgrid-order__price">' . $this->kit_price_html( $product ) . '</div>'
				. '<div class="shelfgrid-order__qty">' . ( 'yes' === $s['show_cart'] ? $this->kit_qty_html( $product ) : '' ) . '</div>'
				. '<div class="shelfgrid-order__add shelfgrid-d-flex">' . $this->kit_cart_html( $product, $s, 'pill' ) . ( $icons ? '<div class="shelfgrid-order__icons shelfgrid-d-flex">' . $icons . '</div>' : '' ) . '</div>'
			. '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Order_Block() );
	}
);
