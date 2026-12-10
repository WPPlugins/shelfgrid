<?php
/**
 * Product Shortlists block: several short product lists side by side, the "Best sellers / Top
 * rated / On sale" columns stores put above the footer or under a hero. Each list is a repeater
 * item with its own title, source and length; each product is a compact row: photo, category,
 * name, stars and price, with add to cart, the heart and quick view as small icon buttons.
 * Columns stack on narrow screens. Built on the Product_Card_Kit trait (and Product_Query's
 * build_query() for each list). No pagination or category filter: each list is its own short
 * query.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Repeater;
use SHELFGRID\Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Shortlists_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;
	use \SHELFGRID\Kit_Box_Helpers;

	const STYLE = 'shelfgrid-product-shortlists';

	const SOURCES = [
		'best_selling' => 'Best Selling',
		'top_rated'    => 'Top Rated',
		'on_sale'      => 'On Sale',
		'latest'       => 'Newest',
		'featured'     => 'Featured',
	];

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'Lexend';

	/** Item root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-sl';

	/** Ink, accent (sale price, list underline, hovers), muted text and button ground of the default look. */
	const INK    = '#1e1b2e';
	const ACCENT = '#7c3aed';
	const MUTED  = '#6b6880';
	const BTN    = '#f4f3f8';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-shortlists/product-shortlists.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-shortlists';
	}

	public function get_title() {
		return 'Product Shortlists (ShelfGrid)';
	}

	public function get_icon() {
		return 'columns';
	}

	public function get_keywords() {
		return [ 'product', 'list', 'best sellers', 'top rated', 'on sale', 'widget', 'columns', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		// No Heading section: put a Heading / Button block next to it. No Query popover, pagination
		// or category filter: every list below is its own short query.
		$this->start_controls_section( 'section_lists', [ 'label' => 'Lists' ] );
		$r = new Repeater();
		$r->add_control( 'title', [
			'label'   => 'Title',
			'type'    => Controls::TEXT,
			'default' => 'Best sellers',
		] );
		$r->add_control( 'source', [
			'label'   => 'Products',
			'type'    => Controls::SELECT,
			'default' => 'best_selling',
			'options' => self::SOURCES,
		] );
		$r->add_control( 'count', [
			'label'   => 'How Many',
			'type'    => Controls::NUMBER,
			'inline'  => true,
			'default' => 4,
			'min'     => 1,
			'max'     => 8,
		] );
		$this->add_control( 'lists', [
			'label'       => 'Lists',
			'type'        => Controls::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{{ title }}}',
			'item_label'  => 'List',
			'default'     => [
				[ '_id' => 'l1', 'title' => 'Best sellers', 'source' => 'best_selling', 'count' => 4 ],
				[ '_id' => 'l2', 'title' => 'Top rated', 'source' => 'top_rated', 'count' => 4 ],
				[ '_id' => 'l3', 'title' => 'On sale', 'source' => 'on_sale', 'count' => 4 ],
			],
		] );
		$this->add_control( 'hide_out_of_stock', [
			'label'     => 'Hide Out of Stock',
			'type'      => Controls::SWITCHER,
			'default'   => '',
			'separator' => 'before',
		] );
		$this->add_control( 'nothing_found', [
			'label'   => 'Empty List Text',
			'type'    => Controls::TEXT,
			'default' => 'Nothing here yet.',
		] );
		$this->add_kit_image_controls( '1/1', 'contain', [ 'size' ] );
		$this->end_controls_section();

		$this->register_kit_card_controls( [ 'show_category', 'show_rating', 'show_wishlist', 'show_quickview', 'show_cart' ] );

		// Style tab, first: General (columns, gap, the item box).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_kit_list_controls( [ 3, 2, 1 ], [ 32, 28 ] );
		$this->add_general_style_controls();
		$this->add_kit_image_controls( '1/1', 'contain', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		// Not offered on this block: the square ratio (Image > Height overrides it), the default quick
		// view template and two-line titles (Title > Line Clamp). Hidden rather than removed, so
		// their defaults still write the CSS.
		foreach ( [ 'image_ratio', 'quickview_template', 'title_lines' ] as $id ) {
			$this->controls[ $id ]['type'] = Controls::HIDDEN;
			unset( $this->controls[ $id ]['condition'] );
		}
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by part. Every size, colour and spacing is a control default here;
	 * product-shortlists.css keeps behaviour and structure only. Selectors start with
	 * {{WRAPPER}} .shelfgrid-sl (an item), so they outrank the shared card kit.
	 * ------------------------------------------------------------------ */

	/** Item box and its photo | text grid, inside General after Gap. */
	protected function add_general_style_controls() {
		$c = self::C;
		$this->add_control( 'card_heading', [ 'label' => 'Items', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_box_dims( 'card_padding', 'Padding', $c, 'padding', [ 10, 8, 10, 8 ] );
		$this->add_px_slider( 'card_radius', 'Radius', [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ], 12, 40 );
		$this->add_color( 'card_bg_hover', 'Hover Background', $c . ':hover', 'background', '#faf9fd' );
		$this->add_control( 'card_line_style', [
			'label'     => 'Divider',
			'type'      => Controls::SELECT,
			'default'   => 'dashed',
			'options'   => [ 'dashed' => 'Dashed', 'solid' => 'Solid', 'dotted' => 'Dotted', 'none' => 'None' ],
			'selectors' => [ $c . ' + .shelfgrid-sl' => 'border-top: 1px {{VALUE}} {{card_line_color.VALUE}};' ],
		] );
		$this->add_color( 'card_line_color', 'Divider Colour', $c . ' + .shelfgrid-sl', 'border-top-color', '#eceaf3', [ 'condition' => [ 'card_line_style!' => 'none' ] ] );
		$row = $c . ' .shelfgrid-sl__row';
		$this->add_px_slider( 'photo_col', 'Photo Width', [ $row => 'grid-template-columns: {{SIZE}}{{UNIT}} minmax(0, 1fr);' ], 84, 200, [ 'separator' => 'before', 'responsive' => true ] );
		$this->add_px_slider( 'row_gap', 'Photo Gap', [ $row => 'gap: {{SIZE}}{{UNIT}};' ], 14, 40, [ 'responsive' => true ] );
		$this->add_px_slider( 'info_gap', 'Space Between Lines', [ $c . ' .shelfgrid-sl__info' => 'gap: {{SIZE}}{{UNIT}};' ], 3, 20 );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* List titles ----------------------------------------------------- */
		$this->start_controls_section( 'section_list_title_style', [ 'label' => 'List Titles', 'tab' => Controls::TAB_STYLE ] );
		$lt = '{{WRAPPER}} .shelfgrid-shortlist__title';
		$this->add_part_typography( 'list_title_typo', $lt, [
			'font_size'      => [ 'default' => self::px( 17 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'line_height'    => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.01, 'unit' => 'em' ] ],
		] );
		$this->add_color( 'list_title_color', 'Color', $lt, 'color', self::INK );
		$this->add_px_slider( 'list_title_space', 'Space Below Line', [ $lt => 'margin: 0 0 {{SIZE}}{{UNIT}};' ], 6, 40 );
		$this->add_px_slider( 'list_title_pad', 'Space Above Line', [ $lt => 'padding: 0 0 {{SIZE}}{{UNIT}};' ], 12, 40 );
		$this->add_px_slider( 'list_title_line', 'Line Width', [ $lt => 'border-bottom-style: solid; border-bottom-width: {{SIZE}}{{UNIT}};' ], 1, 4 );
		$this->add_color( 'list_title_line_color', 'Line Colour', $lt, 'border-bottom-color', '#e7e5ef' );
		$this->add_color( 'list_title_bar', 'Underline', $lt . '::after', 'background', self::ACCENT, [ 'separator' => 'before' ] );
		$this->add_px_slider( 'list_title_bar_width', 'Underline Width', [ $lt . '::after' => 'width: {{SIZE}}{{UNIT}};' ], 44, 200 );
		$this->add_px_slider( 'list_title_bar_height', 'Underline Height', [ $lt . '::after' => 'height: {{SIZE}}{{UNIT}};' ], 2, 8 );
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
		$this->add_color( 'image_bg', 'Background', $media, 'background-color', self::BTN );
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
		$this->add_control( 'image_zoom', [
			'label'     => 'Hover Zoom',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 1, 'max' => 1.3, 'step' => 0.01 ] ],
			'default'   => [ 'size' => 1.06, 'unit' => 'px' ],
			'selectors' => [ $c . ':hover .shelfgrid-kc__media img' => 'transform: scale({{SIZE}});' ],
		] );
		$this->end_controls_section();

		/* Category -------------------------------------------------------- */
		$this->start_controls_section( 'section_category_style', [ 'label' => 'Category', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_category' => 'yes' ] ] );
		$cat = $c . ' .shelfgrid-kc__cat';
		$this->add_part_typography( 'cat_typo', $cat, [
			'font_size'      => [ 'default' => self::px( 11 ) ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.04, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->add_hover_colors( 'cat', $cat, $cat . ':hover', self::MUTED, self::ACCENT );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$title = $c . ' .shelfgrid-kc__title';
		$this->add_part_typography( 'title_typo', $title, [
			'font_size'   => [ 'default' => self::px( 15 ) ],
			'font_weight' => [ 'default' => '500' ],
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

		/* Rating (stars) -------------------------------------------------- */
		$this->start_controls_section( 'section_rating_style', [ 'label' => 'Rating', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_rating' => 'yes' ] ] );
		$this->add_color( 'rating_star', 'Stars', $c . ' .shelfgrid-kc__stars-on svg', 'fill', '#f5b301' );
		$this->add_color( 'rating_star_off', 'Empty Stars', $c . ' .shelfgrid-kc__stars-off svg', 'fill', 'color-mix(in srgb, ' . self::MUTED . ' 40%, transparent)' );
		$this->add_px_slider( 'rating_star_size', 'Star Size', [ $c . ' .shelfgrid-kc__rating--stars svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 11, 30 );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$price = $c . ' .shelfgrid-kc__price';
		$this->add_part_typography( 'price_typo', $price, [ 'font_size' => [ 'default' => self::px( 15 ) ], 'font_weight' => [ 'default' => '600' ] ] );
		$this->add_color( 'price_color', 'Price', $price, 'color', self::INK );
		$this->add_color( 'price_sale_color', 'Sale Price', $price . ' ins', 'color', self::ACCENT );
		$this->add_color( 'price_old_color', 'Old Price', $price . ' del', 'color', self::MUTED );
		$foot = $c . ' .shelfgrid-sl__foot';
		$this->add_px_slider( 'foot_space', 'Space Above', [ $foot => 'margin-top: {{SIZE}}{{UNIT}};' ], 2, 20, [ 'separator' => 'before', 'description' => 'Above the price and buttons row.' ] );
		$this->add_px_slider( 'foot_gap', 'Gap to Buttons', [ $foot => 'gap: 4px {{SIZE}}{{UNIT}};' ], 8, 30 );
		$this->end_controls_section();

		/* Buttons (quick view / wishlist / add to cart) ------------------- */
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
		$box  = $c . ' .shelfgrid-sl__actions';
		$icon = $box . ' .shelfgrid-kc__icon';
		$this->add_px_slider( 'icon_size', 'Size', [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 30, 56, [ 'responsive' => true ] );
		$this->add_px_slider( 'icon_glyph_size', 'Icon Size', [ $icon . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 15, 28 );
		$this->add_px_slider( 'icons_gap', 'Gap', [ $box => 'gap: {{SIZE}}{{UNIT}};' ], 4, 20 );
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
		$this->start_controls_tab( 'icon_style_added', [ 'label' => 'Added' ] );
		$this->add_color( 'cart_added_color', 'Icon', $box . ' .shelfgrid-kc__cart--icon.added', 'color', '#ffffff' );
		$this->add_color( 'cart_added_bg', 'Background', $box . ' .shelfgrid-kc__cart--icon.added', 'background', '#16a34a' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_color( 'icon_wish_active', 'Wishlisted Heart', $box . ' .shelfgrid-kc__wish.is-active, ' . $box . ' .shelfgrid-kc__wish.is-active:hover', 'color', '#e5484d', [
			'separator' => 'before',
			'condition' => [ 'show_wishlist' => 'yes' ],
		] );
		$this->end_controls_section();

		/* Empty list ------------------------------------------------------ */
		$this->start_controls_section( 'section_empty_style', [ 'label' => 'Empty List Text', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'empty_typo', '{{WRAPPER}} .shelfgrid-kc-empty' );
		$this->add_color( 'empty_color', 'Color', '{{WRAPPER}} .shelfgrid-kc-empty', 'color', '' );
		$this->end_controls_section();
	}

	/**
	 * One column per list. Replaces the kit's single-query collection.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	public function render_kit_collection( array $s ) {
		if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			wp_enqueue_script( 'shelfgrid-card-kit' );
			if ( 'yes' === $s['show_cart'] ) {
				wp_enqueue_script( 'wc-add-to-cart' );
			}
		}
		$s['show_second_image'] = '';

		$columns = '';
		foreach ( (array) $s['lists'] as $list ) {
			$source = isset( self::SOURCES[ $list['source'] ?? '' ] ) ? $list['source'] : 'latest';
			$query  = $this->build_query( [
				'source'            => $source,
				'per_page'          => max( 1, min( 8, (int) ( $list['count'] ?? 4 ) ) ),
				'orderby'           => 'date',
				'hide_out_of_stock' => $s['hide_out_of_stock'],
				'categories'        => [],
				'products'          => [],
			] );
			$items = '';
			foreach ( $query->posts as $post ) {
				$product = wc_get_product( $post );
				if ( $product && $product->is_visible() ) {
					$items .= $this->card_html( $product, $s );
				}
			}
			$columns .= '<section class="shelfgrid-shortlist">'
				. ( '' !== ( $list['title'] ?? '' ) ? '<h3 class="shelfgrid-shortlist__title">' . esc_html( $list['title'] ) . '</h3>' : '' )
				. ( $items ? '<div class="shelfgrid-shortlist__items shelfgrid-d-flex">' . $items . '</div>' : '<p class="shelfgrid-kc-empty">' . esc_html( $s['nothing_found'] ) . '</p>' )
				. '</section>';
		}
		return '<div class="shelfgrid-grid shelfgrid-d-grid shelfgrid-shortlists">' . $columns . '</div>';
	}

	/** @return string One compact item (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$actions = $this->kit_quickview_html( $product, $s ) . $this->kit_wishlist_html( $product, $s ) . $this->kit_cart_html( $product, $s, 'icon' ); // Cart last: rightmost, always shown.

		return $this->kit_card_open( $product, 'shelfgrid-sl' )
			. '<div class="shelfgrid-sl__row shelfgrid-d-grid">'
				. '<div class="shelfgrid-sl__photo">' . $this->kit_media_html( $product, $s ) . '</div>'
				. '<div class="shelfgrid-sl__info shelfgrid-d-flex">'
					. $this->kit_category_html( $product, $s )
					. $this->kit_title_html( $product, 'h4' )
					. $this->kit_rating_html( $product, $s, 'stars' )
					. '<div class="shelfgrid-sl__foot shelfgrid-d-flex">' . $this->kit_price_html( $product ) . ( $actions ? '<div class="shelfgrid-sl__actions shelfgrid-d-flex">' . $actions . '</div>' : '' ) . '</div>'
				. '</div>'
			. '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Shortlists_Block() );
	}
);
