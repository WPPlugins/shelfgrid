<?php
/**
 * Product Taxonomy Grid block, modelled on Minimog Megastore's "Popular Categories"
 * (https://minimog.thememove.com/megastore/, .minimog-grid-wrapper.minimog-product-categories.style-12):
 * a hairline grid of cells, each a round 85px photo over the term name, 7 / 3 / 2 columns with no
 * gap. On hover the round photo grows while the picture inside zooms out. The white heading bar
 * (title + "Shop all categories ›") is a separate row of Heading and Button blocks above it.
 *
 * Works for any product taxonomy (categories, tags, brands, attributes). Terms without a
 * thumbnail can fall back to their newest product's image. Grid or carousel (Carousel_Layout trait).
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

class Product_Taxonomy_Grid_Block extends Block_Base {

	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-product-taxonomy-grid';

	/** Font family every part's Typography defaults to (stands in for Minimog's Satoshi). */
	const PART_FONT = 'Plus Jakarta Sans';

	/** Cell root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-ptg';

	/** Hairline colour of the default look. */
	const LINE = '#eeeeee';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-taxonomy-grid/product-taxonomy-grid.css', [ 'shelfgrid-carousel' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-taxonomy-grid';
	}

	public function get_title() {
		return 'Product Taxonomy Grid (ShelfGrid)';
	}

	public function get_icon() {
		return 'grid-view';
	}

	public function get_keywords() {
		return [ 'category', 'categories', 'taxonomy', 'tag', 'brand', 'attribute', 'product', 'shop', 'woocommerce', 'carousel', 'slider', 'grid', 'minimog', 'shelfgrid' ];
	}

	/**
	 * Product taxonomies offered by the Taxonomy control: categories, tags, brands (WooCommerce 9.6+)
	 * and every attribute.
	 *
	 * @return array<string,string>
	 */
	public static function taxonomy_options() {
		$options = [ 'product_cat' => 'Product categories', 'product_tag' => 'Product tags' ];
		if ( taxonomy_exists( 'product_brand' ) ) {
			$options['product_brand'] = 'Brands';
		}
		foreach ( wc_get_attribute_taxonomies() as $attr ) {
			$options[ wc_attribute_taxonomy_name( $attr->attribute_name ) ] = 'Attribute: ' . $attr->attribute_label;
		}
		return $options;
	}

	/* ---------------------------------------------------------------------
	 * Controls. No Heading section: put a Heading block (or a row with a Heading and a Button)
	 * above it. Every size, colour and font is a Style tab control default;
	 * product-taxonomy-grid.css keeps behaviour and structure only.
	 * ------------------------------------------------------------------ */

	protected function register_controls() {
		$this->register_query_controls();
		$this->register_slider_controls();

		// Style tab, first: General (layout, columns, gap, cell lines, alignment).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 7, 3, 2 ], [ 0, 0 ] );
		$this->add_control( 'lines', [
			'label'        => 'Cell Borders',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'shared',
			'options'      => [ 'shared' => 'Shared hairlines', 'cards' => 'Each cell', 'none' => 'None' ],
			'description'  => 'Shared hairlines suit a gap of 0; use "Each cell" with a gap.',
			'prefix_class' => 'shelfgrid-ptg--lines-',
			'separator'    => 'before',
		] );
		$this->add_control( 'align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'inline'    => true,
			'default'   => 'center',
			'options'   => [
				'left'   => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'  => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors' => [ self::C => 'text-align: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		$this->register_cell_style_controls();
		$this->register_image_style_controls();
		$this->register_name_style_controls();
		$this->register_count_style_controls();

		$this->register_slider_style_controls(
			function () {
				$this->add_arrow_top_control( 50 );
				$this->add_control( 'arrow_ring', [
					'label'       => 'Ring & Shadow',
					'type'        => Controls::COLOR,
					'default'     => self::LINE,
					'description' => 'A 1px ring in this colour plus a soft drop shadow. Clear it to use Box Shadow above instead.',
					'selectors'   => [ '{{WRAPPER}} .shelfgrid-carousel .splide__arrow' => 'box-shadow: 0 0 0 1px {{VALUE}}, 0 4px 12px rgba(0, 0, 0, .08);' ],
				] );
			}
		);

		// Round white arrows half over the frame (inside it from tablet down).
		$this->set_control_defaults(
			[
				'arrow_offset'      => [ 'default' => self::px( -20 ), 'tablet_default' => self::px( 4 ) ],
				'arrow_icon_size'   => [ 'default' => self::px( 16 ) ],
				'arrow_radius'      => [ 'default' => [ 'size' => 50, 'unit' => '%' ] ],
				'arrow_color'       => [ 'default' => '#000000' ],
				'arrow_bg'          => [ 'default' => '#ffffff' ],
				'arrow_hover_color' => [ 'default' => '#000000' ],
				'arrow_hover_bg'    => [ 'default' => '#ffffff' ],
			]
		);
	}

	private function register_query_controls() {
		$this->start_controls_section( 'section_query', [ 'label' => 'Terms' ] );
		$this->add_control( 'taxonomy', [
			'label'   => 'Taxonomy',
			'type'    => Controls::SELECT,
			'default' => 'product_cat',
			'options' => self::taxonomy_options(),
		] );
		$this->add_control( 'source', [
			'label'   => 'Show',
			'type'    => Controls::SELECT,
			'default' => 'top',
			'options' => [
				'top'    => 'Top-level terms',
				'all'    => 'All terms',
				'child'  => 'Children of…',
				'manual' => 'Manual selection',
			],
		] );
		$this->add_control( 'parent', [
			'label'      => 'Parent Term',
			'type'       => Controls::REMOTE_SELECT,
			'endpoint'   => 'terms',
			'depends'    => [ 'taxonomy' => 'taxonomy' ],
			'searchable' => true,
			'condition'  => [ 'source' => 'child' ],
		] );
		$this->add_control( 'terms', [
			'label'       => 'Terms',
			'type'        => Controls::REMOTE_SELECT,
			'endpoint'    => 'terms',
			'depends'     => [ 'taxonomy' => 'taxonomy' ],
			'multiple'    => true,
			'searchable'  => true,
			'placeholder' => 'Search terms…',
			'description' => 'Shown in the order picked.',
			'condition'   => [ 'source' => 'manual' ],
		] );
		$this->add_control( 'number', [
			'label'       => 'Number',
			'type'        => Controls::NUMBER,
			'inline'      => true,
			'default'     => 14,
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
			'label'     => 'Hide "Uncategorized"',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'taxonomy' => 'product_cat' ],
		] );
		$this->add_control( 'image_size', [
			'label'     => 'Image Size',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'woocommerce_thumbnail',
			'options'   => [ 'thumbnail' => 'Thumbnail', 'woocommerce_thumbnail' => 'Shop thumbnail', 'medium' => 'Medium', 'woocommerce_single' => 'Shop single' ],
			'separator' => 'before',
		] );
		$this->add_control( 'image_fallback', [
			'label'       => 'Image Fallback',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Terms without a thumbnail use their newest product\'s image (tags and attributes have none).',
		] );
		$this->add_control( 'show_count', [
			'label'     => 'Product Count',
			'type'      => Controls::SWITCHER,
			'default'   => '',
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
	 * Style tab, by part.
	 * ------------------------------------------------------------------ */

	private function register_cell_style_controls() {
		$c = self::C;

		$this->start_controls_section( 'section_grid_style', [ 'label' => 'Cells', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'line_color', [
			'label'       => 'Line Color',
			'type'        => Controls::COLOR,
			'default'     => self::LINE,
			'description' => 'The hairlines (Shared hairlines) or each cell\'s border (Each cell).',
			'selectors'   => [
				'{{WRAPPER}}.shelfgrid-ptg--lines-shared .shelfgrid-grid::before, {{WRAPPER}}.shelfgrid-ptg--lines-shared .splide__track::before, {{WRAPPER}}.shelfgrid-ptg--lines-shared .shelfgrid-ptg::before, {{WRAPPER}}.shelfgrid-ptg--lines-cards .shelfgrid-ptg' => 'border-color: {{VALUE}};',
			],
		] );
		$this->start_controls_tabs( 'cell_tabs' );
		$this->start_controls_tab( 'cell_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'cell_bg', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'default'     => '#ffffff',
			'description' => 'Also fills a short last row behind the shared hairlines.',
			'selectors'   => [ $c . ', {{WRAPPER}}.shelfgrid-ptg--lines-shared .shelfgrid-grid' => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cell_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'cell_hover_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $c . ':hover' => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'cell_radius', [
			'label'      => 'Cell Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'separator'  => 'before',
			'condition'  => [ 'lines' => [ 'cards', 'none' ] ],
			'selectors'  => [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cell_padding', [
			'label'      => 'Cell Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 27, 20, 27, 20 ),
			'selectors'  => [ $c => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	private function register_image_style_controls() {
		$thumb = '{{WRAPPER}} .shelfgrid-ptg__thumb';

		$this->start_controls_section( 'section_item_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'thumb_size', [
			'label'      => 'Image Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 30, 'max' => 300 ], '%' => [ 'min' => 10, 'max' => 100 ] ],
			'default'    => self::px( 85 ),
			'selectors'  => [ $thumb => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'thumb_radius', [
			'label'      => 'Image Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 50 ], 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ $thumb => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'thumb_bg', [
			'label'     => 'Image Background',
			'type'      => Controls::COLOR,
			'default'   => '#f3f3f3',
			'selectors' => [ $thumb => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'thumb_fit', [
			'label'     => 'Image Fit',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'cover',
			'options'   => [ 'cover' => 'Cover', 'contain' => 'Contain' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-ptg__img img' => 'object-fit: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'thumb_spacing', [
			'label'      => 'Spacing Below',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $thumb => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'hover_effect', [
			'label'        => 'Hover Effect',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'grow',
			'options'      => [ 'grow' => 'Grow (photo zooms out)', 'zoom' => 'Zoom photo', 'none' => 'None' ],
			'prefix_class' => 'shelfgrid-ptg--hover-',
			'separator'    => 'before',
		] );
		$this->end_controls_section();
	}

	private function register_name_style_controls() {
		$name = '{{WRAPPER}} .shelfgrid-ptg__name';

		$this->start_controls_section( 'section_name_style', [ 'label' => 'Name', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'name_typography', $name, [
			'font_size'   => [ 'default' => self::px( 16 ) ],
			'font_weight' => [ 'default' => '500' ],
			'line_height' => [ 'default' => [ 'size' => 1.37, 'unit' => 'em' ] ],
		] );
		$this->start_controls_tabs( 'name_tabs' );
		$this->start_controls_tab( 'name_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'name_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#000000',
			'selectors' => [ $name => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'name_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'name_hover_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'selectors' => [ self::C . ':hover .shelfgrid-ptg__name' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	private function register_count_style_controls() {
		$count = '{{WRAPPER}} .shelfgrid-ptg__count';

		$this->start_controls_section( 'section_count_style', [ 'label' => 'Count', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_count' => 'yes' ] ] );
		$this->add_part_typography( 'count_typography', $count, [
			'font_size'   => [ 'default' => self::px( 14 ) ],
			'font_weight' => [ 'default' => '500' ],
			'line_height' => [ 'default' => self::px( 20 ) ],
		] );
		$this->add_control( 'count_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '#666666',
			'selectors' => [ $count => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'count_spacing', [
			'label'      => 'Spacing Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 2 ),
			'selectors'  => [ $count => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Data (view.php).
	 * ------------------------------------------------------------------ */

	/**
	 * Products in a term. Categories and tags include sub-terms through WooCommerce's
	 * product_count_{taxonomy} meta; other taxonomies use the term's own count.
	 */
	public static function product_count( \WP_Term $term ) {
		$count = get_term_meta( $term->term_id, 'product_count_' . $term->taxonomy, true );
		return '' !== $count ? (int) $count : (int) $term->count;
	}

	/** @return \WP_Term[] */
	public function get_terms_for( array $s ) {
		$taxonomy = (string) $s['taxonomy'];
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return [];
		}
		// Hide Empty is applied below on the count that includes sub-terms (core's hide_empty
		// would hide a parent whose products all sit in children).
		$args = [
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
		];
		if ( 'manual' === $s['source'] ) {
			$ids = array_filter( array_map( 'intval', (array) $s['terms'] ) );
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
			if ( 'top' === $s['source'] && is_taxonomy_hierarchical( $taxonomy ) ) {
				$args['parent'] = 0;
			} elseif ( 'child' === $s['source'] ) {
				$args['parent'] = (int) $s['parent'];
			}
		}
		$skip  = 'product_cat' === $taxonomy && 'yes' === $s['hide_uncategorized'] ? (int) get_option( 'default_product_cat' ) : 0; // Dropped below: cheaper than an SQL exclude.
		$limit = (int) ( $args['number'] ?? 0 );
		if ( 'yes' === $s['hide_empty'] || $skip ) {
			unset( $args['number'] ); // slice after filtering
		}
		$terms = get_terms( apply_filters( 'shelfgrid/product_taxonomy_grid/term_args', $args, $s, $this ) );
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

	/** Thumbnail id: the term's own (categories, brands), else optionally its newest product's image. */
	public static function term_image_id( \WP_Term $term, $fallback ) {
		$id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		if ( $id || ! $fallback ) {
			return $id;
		}
		$posts = get_posts(
			[
				'post_type'              => 'product',
				'post_status'            => 'publish',
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'meta_query'             => [ [ 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ] ], // phpcs:ignore WordPress.DB.SlowDBQuery
				'tax_query'              => [ [ 'taxonomy' => $term->taxonomy, 'terms' => $term->term_id ] ], // phpcs:ignore WordPress.DB.SlowDBQuery
			]
		);
		return $posts ? (int) get_post_thumbnail_id( $posts[0] ) : 0;
	}

	/** Term archive, or the shop filtered by the attribute when the attribute has no archive. */
	public static function term_url( \WP_Term $term ) {
		$link = get_term_link( $term );
		if ( ! is_wp_error( $link ) && ( 0 !== strpos( $term->taxonomy, 'pa_' ) || is_taxonomy_viewable( $term->taxonomy ) ) ) {
			return $link;
		}
		return add_query_arg( 'filter_' . wc_attribute_taxonomy_slug( $term->taxonomy ), $term->slug, wc_get_page_permalink( 'shop' ) );
	}

	/** @return string One cell (escaped). */
	public function card_html( \WP_Term $term, array $s ) {
		$thumb = self::term_image_id( $term, 'yes' === $s['image_fallback'] );
		$img   = $thumb ? wp_get_attachment_image( $thumb, $s['image_size'], false, [ 'alt' => '', 'loading' => 'lazy' ] ) : wc_placeholder_img( $s['image_size'], [ 'alt' => '' ] );
		$count = '';
		if ( 'yes' === $s['show_count'] ) {
			$n     = self::product_count( $term );
			$tpl   = 1 === $n ? $s['count_one'] : $s['count_many'];
			$count = '<span class="shelfgrid-ptg__count">' . esc_html( str_replace( '%s', number_format_i18n( $n ), (string) $tpl ) ) . '</span>';
		}
		return '<a class="shelfgrid-ptg" href="' . esc_url( self::term_url( $term ) ) . '">'
			. '<span class="shelfgrid-ptg__thumb shelfgrid-d-inline-block"><span class="shelfgrid-ptg__img">' . $img . '</span></span>'
			. '<span class="shelfgrid-ptg__name">' . esc_html( $term->name ) . '</span>' . $count
			. '</a>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Taxonomy_Grid_Block() );
	}
);
