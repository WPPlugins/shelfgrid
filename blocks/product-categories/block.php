<?php
/**
 * Product Categories block, modelled on WoodMart Mega Electronics' "Popular Categories"
 * carousel (https://woodmart.xtemos.com/mega-electronics/, .wd-cats-element .wd-carousel-inner):
 * category cards (rounded image, name, "8 products") in 7 / 4 / 2 columns. The section title
 * is a separate Heading block above it. Layout is a grid or a carousel (Carousel_Layout trait:
 * shelfgrid' bundled Splide, arrows that fade in on hover, optional dots, loop and autoplay).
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

class Product_Categories_Block extends Block_Base {

	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-product-categories';

	/** Font family every part's Typography defaults to (the names use HEAD_FONT). */
	const PART_FONT = 'Open Sans';

	/** Font of the category names. */
	const HEAD_FONT = 'Lexend Deca';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-pc';

	/** Name colour of the default look. */
	const INK = 'rgba(16, 16, 16, .9)';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-categories/product-categories.css', [ 'shelfgrid-carousel' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-categories';
	}

	public function get_title() {
		return 'Product Categories (ShelfGrid)';
	}

	public function get_icon() {
		return 'category';
	}

	public function get_keywords() {
		return [ 'category', 'categories', 'product', 'shop', 'woocommerce', 'carousel', 'slider', 'grid', 'shelfgrid' ];
	}

	/* ---------------------------------------------------------------------
	 * Controls. No Heading section: put a Heading block above it. Every size, colour and font
	 * of the card is a Style tab control default; product-categories.css keeps behaviour and
	 * structure only.
	 * ------------------------------------------------------------------ */

	protected function register_controls() {
		$this->register_query_controls();
		$this->register_slider_controls();

		// Style tab, first: General (layout, columns, gap, alignment).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'slider', [ 7, 4, 2 ], [ 20, 10 ] );
		$this->add_control( 'align', [
			'label'     => 'Text Alignment',
			'type'      => Controls::CHOOSE,
			'inline'    => true,
			'default'   => 'center',
			'separator' => 'before',
			'options'   => [
				'left'   => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'  => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-pc__content' => 'text-align: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		$this->register_card_style_controls();
		$this->register_image_style_controls();
		$this->register_name_style_controls();
		$this->register_count_style_controls();

		$this->register_slider_style_controls(
			function () {
				$this->add_arrow_top_control( 36 );
			}
		);
		$this->set_control_defaults(
			[
				'arrow_offset' => [ 'default' => self::px( -28 ), 'tablet_default' => self::px( 4 ) ],
			]
		);
	}

	private function register_query_controls() {
		$this->start_controls_section( 'section_query', [ 'label' => 'Categories' ] );
		$this->add_control( 'source', [
			'label'   => 'Show',
			'type'    => Controls::SELECT,
			'default' => 'top',
			'options' => [
				'top'    => 'Top-level categories',
				'all'    => 'All categories',
				'child'  => 'Sub-categories of…',
				'manual' => 'Manual selection',
			],
		] );
		$this->add_control( 'parent', [
			'label'      => 'Parent Category',
			'type'       => Controls::REMOTE_SELECT,
			'endpoint'   => 'shelfgrid-product-cats',
			'searchable' => true,
			'condition'  => [ 'source' => 'child' ],
		] );
		$this->add_control( 'categories', [
			'label'       => 'Categories',
			'type'        => Controls::REMOTE_SELECT,
			'endpoint'    => 'shelfgrid-product-cats',
			'multiple'    => true,
			'searchable'  => true,
			'description' => 'Shown in the order picked.',
			'condition'   => [ 'source' => 'manual' ],
		] );
		$this->add_control( 'number', [
			'label'       => 'Number',
			'type'        => Controls::NUMBER,
			'inline'      => true,
			'default'     => 12,
			'min'         => 0,
			'max'         => 100,
			'description' => '0 = all.',
			'condition'   => [ 'source!' => 'manual' ],
		] );
		$this->add_control( 'orderby', [
			'label'     => 'Order By',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'menu_order',
			'options'   => [ 'menu_order' => 'Custom (drag order)', 'name' => 'Name', 'count' => 'Product count', 'id' => 'Newest' ],
			'condition' => [ 'source!' => 'manual' ],
		] );
		$this->add_control( 'order', [
			'label'     => 'Order',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'ASC',
			'options'   => [ 'ASC' => 'Ascending', 'DESC' => 'Descending' ],
			'condition' => [ 'source!' => 'manual' ],
		] );
		$this->add_control( 'hide_empty', [
			'label'   => 'Hide Empty',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'hide_uncategorized', [
			'label'   => 'Hide "Uncategorized"',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'image_size', [
			'label'     => 'Image Size',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'woocommerce_thumbnail',
			'options'   => [ 'thumbnail' => 'Thumbnail', 'woocommerce_thumbnail' => 'Shop thumbnail', 'medium' => 'Medium', 'woocommerce_single' => 'Shop single' ],
			'separator' => 'before',
		] );
		$this->add_control( 'show_count', [
			'label'     => 'Product Count',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );
		$this->add_control( 'count_one', [
			'label'     => 'Count Text (one)',
			'type'      => Controls::TEXT,
			'default'   => '%s product',
			'condition' => [ 'show_count' => 'yes' ],
		] );
		$this->add_control( 'count_many', [
			'label'       => 'Count Text (many)',
			'type'        => Controls::TEXT,
			'default'     => '%s products',
			'description' => '%s is the number.',
			'condition'   => [ 'show_count' => 'yes' ],
		] );
		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part.
	 * ------------------------------------------------------------------ */

	private function register_card_style_controls() {
		$card = self::C;

		$this->start_controls_section( 'section_card_style', [ 'label' => 'Card', 'tab' => Controls::TAB_STYLE ] );
		$this->start_controls_tabs( 'card_tabs' );
		$this->start_controls_tab( 'card_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'card_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $card => 'background-color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::BORDER, [
			'name'     => 'card_border',
			'selector' => $card,
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'card_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'card_hover_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $card . ':hover' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'     => 'card_hover_shadow',
			'selector' => $card . ':hover',
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_responsive_control( 'card_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'separator'  => 'before',
			'selectors'  => [ $card => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'card_radius', [
			'label'      => 'Card Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors'  => [ $card => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'content_padding', [
			'label'       => 'Text Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'default'     => self::dims( 10, 10, 10, 10 ),
			'description' => 'Space round the name and count under the image.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-pc__content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	private function register_image_style_controls() {
		$thumb = '{{WRAPPER}} .shelfgrid-pc__thumb';

		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'image_ratio', [
			'label'     => 'Image Ratio',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => '1/1',
			'options'   => [ '1/1' => '1:1', '4/3' => '4:3', '3/4' => '3:4', '16/9' => '16:9', 'auto' => 'Original' ],
			'selectors' => [ $thumb => 'aspect-ratio: {{VALUE}};' ],
		] );
		$this->add_control( 'image_fit', [
			'label'     => 'Image Fit',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'cover',
			'options'   => [ 'cover' => 'Cover', 'contain' => 'Contain' ],
			'condition' => [ 'image_ratio!' => 'auto' ],
			'selectors' => [ $thumb . ' img' => 'object-fit: {{VALUE}};' ],
		] );
		$this->add_control( 'image_radius', [
			'label'      => 'Image Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ], '%' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $thumb => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_bg', [
			'label'     => 'Image Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $thumb => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'image_zoom', [
			'label'       => 'Zoom on Hover',
			'type'        => Controls::SWITCHER,
			'default'     => '',
			'separator'   => 'before',
			'selectors'   => [ self::C . ':hover .shelfgrid-pc__thumb img' => 'transform: scale(1.06);' ],
		] );
		$this->end_controls_section();
	}

	private function register_name_style_controls() {
		$name = '{{WRAPPER}} .shelfgrid-pc__name';

		$this->start_controls_section( 'section_name_style', [ 'label' => 'Name', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'name_typography', $name, [
			'font_family'    => [ 'default' => self::HEAD_FONT ],
			'font_size'      => [ 'default' => self::px( 16 ) ],
			'font_weight'    => [ 'default' => '500' ],
			'line_height'    => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'capitalize' ],
		] );
		$this->start_controls_tabs( 'name_tabs' );
		$this->start_controls_tab( 'name_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'name_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $name => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'name_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'name_hover_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'selectors' => [ self::C . ':hover .shelfgrid-pc__name' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	private function register_count_style_controls() {
		$count = '{{WRAPPER}} .shelfgrid-pc__count';

		$this->start_controls_section( 'section_count_style', [ 'label' => 'Count', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_count' => 'yes' ] ] );
		$this->add_part_typography( 'count_typography', $count, [
			'font_size'   => [ 'default' => self::px( 15 ) ],
			'line_height' => [ 'default' => [ 'size' => 1.6, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'count_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#777777',
			'selectors' => [ $count => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Data (view.php).
	 * ------------------------------------------------------------------ */

	/**
	 * Products in a category including its sub-categories (WooCommerce's
	 * product_count_product_cat meta), falling back to the term's own count.
	 */
	public static function product_count( \WP_Term $term ) {
		$count = get_term_meta( $term->term_id, 'product_count_product_cat', true );
		return '' !== $count ? (int) $count : (int) $term->count;
	}

	/** @return \WP_Term[] */
	public function get_terms_for( array $s ) {
		// Hide Empty is applied below on the count that includes sub-categories; core's
		// hide_empty uses the term's own count, which hides a parent whose products all sit in children.
		$args = [
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		];
		if ( 'manual' === $s['source'] ) {
			$ids = array_filter( array_map( 'intval', (array) $s['categories'] ) );
			if ( ! $ids ) {
				return [];
			}
			$args += [ 'include' => $ids, 'orderby' => 'include' ];
		} else {
			$args += [
				'number'  => max( 0, (int) $s['number'] ),
				// menu_order = WooCommerce's drag order (its terms_clauses filter sorts by the "order" meta).
				'orderby' => in_array( $s['orderby'], [ 'name', 'count', 'id' ], true ) ? $s['orderby'] : 'menu_order',
				'order'   => 'DESC' === $s['order'] ? 'DESC' : 'ASC',
			];
			if ( 'top' === $s['source'] ) {
				$args['parent'] = 0;
			} elseif ( 'child' === $s['source'] ) {
				$args['parent'] = (int) $s['parent'];
			}
		}
		$skip  = 'yes' === $s['hide_uncategorized'] ? (int) get_option( 'default_product_cat' ) : 0; // Dropped below: cheaper than an SQL exclude.
		$limit = (int) ( $args['number'] ?? 0 );
		if ( 'yes' === $s['hide_empty'] || $skip ) {
			unset( $args['number'] ); // slice after filtering
		}
		$terms = get_terms( apply_filters( 'shelfgrid/product_categories/term_args', $args, $s, $this ) );
		if ( is_wp_error( $terms ) ) {
			return [];
		}
		if ( $skip ) {
			$terms = array_values( array_filter( $terms, static fn( $t ) => (int) $t->term_id !== $skip ) );
		}
		if ( 'yes' === $s['hide_empty'] ) {
			$terms = array_values( array_filter( $terms, static fn( $t ) => self::product_count( $t ) > 0 ) );
		}
		if ( ( 'yes' === $s['hide_empty'] || $skip ) && $limit > 0 ) {
			$terms = array_slice( $terms, 0, $limit );
		}
		return $terms;
	}

	/** @return string One card (escaped). */
	public function card_html( \WP_Term $term, array $s ) {
		$thumb = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		$img   = $thumb ? wp_get_attachment_image( $thumb, $s['image_size'], false, [ 'alt' => '', 'loading' => 'lazy' ] ) : wc_placeholder_img( $s['image_size'] );
		$count = '';
		if ( 'yes' === $s['show_count'] ) {
			$n     = self::product_count( $term );
			$tpl   = 1 === $n ? $s['count_one'] : $s['count_many'];
			$count = '<span class="shelfgrid-pc__count">' . esc_html( str_replace( '%s', number_format_i18n( $n ), (string) $tpl ) ) . '</span>';
		}
		return '<a class="shelfgrid-pc" href="' . esc_url( get_term_link( $term ) ) . '">'
			. '<span class="shelfgrid-pc__thumb">' . $img . '</span>'
			. '<span class="shelfgrid-pc__content"><span class="shelfgrid-pc__name">' . esc_html( $term->name ) . '</span>' . $count . '</span>'
			. '</a>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Categories_Block() );
	}
);

