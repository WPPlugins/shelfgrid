<?php
/**
 * Product List block, modelled on WoodMart Mega Electronics' small product row under the
 * "Apple Shopping Event" banner (https://woodmart.xtemos.com/mega-electronics/,
 * .wd-carousel-container.wd-products-element.wd-products-with-bg, cards .wd-hover-small):
 * compact white cards with an 80px image beside the title, stars and price, in 5 / 4 / 1
 * columns, as a grid or a Splide carousel (Carousel_Layout trait). Category filter and
 * pagination come from the card kit (render_kit_collection()).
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

class Product_List_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-product-list';

	/** Font family every part's Typography defaults to (the title uses TITLE_FONT). */
	const PART_FONT = 'Open Sans';

	/** Font of the product names. */
	const TITLE_FONT = 'Lexend Deca';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-pl';

	/** Accent (price, title hover) and title ink of the default look. */
	const ACCENT = '#1c61e7';
	const INK    = 'rgba(16, 16, 16, .9)';

	public function register_assets() {
		// card-kit.css (after carousel.css) styles the category filter and the pagination.
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-list/product-list.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-list';
	}

	public function get_title() {
		return 'Product List (ShelfGrid)';
	}

	public function get_icon() {
		return 'list-view';
	}

	public function get_keywords() {
		return [ 'product', 'products', 'list', 'small', 'compact', 'carousel', 'slider', 'grid', 'woocommerce', 'shelfgrid' ];
	}

	/* ---------------------------------------------------------------------
	 * Controls.
	 * ------------------------------------------------------------------ */

	protected function register_controls() {
		// Products popover (the query + the category filter switch), then Image Size below it.
		$this->register_query_controls(
			7,
			'latest',
			function () {
				$this->add_query_filter_controls();
			},
			function () {
				$this->add_control( 'image_size', [
					'label'   => 'Image Size',
					'type'    => Controls::SELECT,
					'inline'  => true,
					'default' => 'woocommerce_gallery_thumbnail',
					'options' => [ 'woocommerce_gallery_thumbnail' => 'Gallery thumbnail', 'thumbnail' => 'Thumbnail', 'woocommerce_thumbnail' => 'Shop thumbnail' ],
				] );
			}
		);
		$this->register_card_controls();
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, card box).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'slider', [ 5, 4, 1 ], [ 20, 10 ] );
		$this->add_general_style_controls();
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
				'arrow_offset' => [ 'default' => self::px( -50 ), 'tablet_default' => self::px( 4 ) ],
				'arrow_size'   => [ 'default' => self::px( 50 ) ],
			]
		);
	}

	private function register_card_controls() {
		$this->start_controls_section( 'section_card', [ 'label' => 'Card' ] );
		$this->add_control( 'show_rating', [
			'label'   => 'Rating',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'rating_empty', [
			'label'       => 'Stars Without Reviews',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Grey stars keep card heights even.',
			'condition'   => [ 'show_rating' => 'yes' ],
		] );
		$this->add_control( 'show_price', [
			'label'   => 'Price',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, colour and spacing of the look is a control default
	 * here; product-list.css keeps behaviour and structure only.
	 * ------------------------------------------------------------------ */

	/** Image side, alignment and the card box, inside General after Gap. */
	protected function add_general_style_controls() {
		$c = self::C;
		$this->add_control( 'image_position', [
			'label'                => 'Image',
			'type'                 => Controls::CHOOSE,
			'inline'               => true,
			'toggle'               => false,
			'default'              => 'left',
			'separator'            => 'before',
			'options'              => [
				'left'  => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'right' => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors_dictionary' => [ 'left' => 'row', 'right' => 'row-reverse' ],
			'selectors'            => [ $c => 'flex-direction: {{VALUE}};' ],
		] );
		$this->add_control( 'v_align', [
			'label'                => 'Vertical Alignment',
			'type'                 => Controls::CHOOSE,
			'inline'               => true,
			'toggle'               => false,
			'default'              => 'center',
			'options'              => [
				'top'    => [ 'title' => 'Top', 'icon' => 'align-top' ],
				'center' => [ 'title' => 'Middle', 'icon' => 'align-middle' ],
			],
			'selectors_dictionary' => [ 'top' => 'flex-start', 'center' => 'center' ],
			'selectors'            => [ $c => 'align-items: {{VALUE}};' ],
		] );
		$this->add_control( 'card_gap', [
			'label'      => 'Image Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 15 ),
			'selectors'  => [ $c => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'card_box_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->start_controls_tabs( 'card_tabs' );
		$this->start_controls_tab( 'card_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'card_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $c => 'background-color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::BORDER, [
			'name'     => 'card_border',
			'selector' => $c,
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'     => 'card_shadow',
			'selector' => $c,
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'card_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'card_hover_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $c . ':hover' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'card_hover_border', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'selectors' => [ $c . ':hover' => 'border-color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'     => 'card_hover_shadow',
			'selector' => $c . ':hover',
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_responsive_control( 'card_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 15, 15, 15, 15 ),
			'separator'  => 'before',
			'selectors'  => [ $c => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'card_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Image ----------------------------------------------------------- */
		$thumb = $c . ' .shelfgrid-pl__thumb';
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'image_width', [
			'label'      => 'Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 40, 'max' => 200 ] ],
			'default'    => self::px( 80 ),
			'selectors'  => [ $thumb => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 40, 'max' => 300 ] ],
			'description' => 'Empty keeps the image square.',
			'selectors'   => [ $thumb => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_fit', [
			'label'     => 'Object Fit',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'contain',
			'options'   => [ 'contain' => 'Contain', 'cover' => 'Cover' ],
			'selectors' => [ $thumb . ' img' => 'object-fit: {{VALUE}};' ],
		] );
		$this->add_control( 'image_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ], '%' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => self::px( 7 ),
			'selectors'  => [ $thumb => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'selectors' => [ $thumb => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$title = $c . ' .shelfgrid-pl__title';
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'title_typography', $title, [
			'font_family' => [ 'default' => self::TITLE_FONT ],
			'font_size'   => [ 'default' => self::px( 15 ) ],
			'font_weight' => [ 'default' => '500' ],
			'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
		] );
		$this->add_responsive_control( 'title_lines', [
			'label'       => 'Line Clamp',
			'type'        => Controls::NUMBER,
			'inline'      => true,
			'default'     => 1,
			'min'         => 1,
			'max'         => 4,
			'description' => 'Longer titles are cut after this many lines with "…".',
			'selectors'   => [ $title . ' a' => '-webkit-line-clamp: {{VALUE}}; line-clamp: {{VALUE}};' ],
		] );
		$this->add_hover_colors( 'title', $title . ' a', $title . ' a:hover', self::INK, self::ACCENT );
		$this->add_control( 'title_margin', [
			'label'       => 'Margin',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'default'     => self::dims( -3, 0, -3, 0 ),
			'separator'   => 'before',
			'description' => 'Negative top / bottom trims the line-height gap.',
			'selectors'   => [ $title => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'body_gap', [
			'label'      => 'Space Between Lines',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ $c . ' .shelfgrid-pl__body' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Rating ---------------------------------------------------------- */
		$this->start_controls_section( 'section_rating_style', [ 'label' => 'Rating', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_rating' => 'yes' ] ] );
		$this->add_control( 'star_size', [
			'label'      => 'Star Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 30 ] ],
			'default'    => self::px( 15 ),
			'selectors'  => [ $c . ' .shelfgrid-pl__rating svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'star_gap', [
			'label'      => 'Star Spacing',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 10 ] ],
			'default'    => self::px( 2 ),
			'selectors'  => [ $c . ' .shelfgrid-pl__stars-off, ' . $c . ' .shelfgrid-pl__stars-on' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'star_color', [
			'label'     => 'Star Color',
			'type'      => Controls::COLOR,
			'default'   => '#eabe12',
			'selectors' => [ $c . ' .shelfgrid-pl__stars-on svg' => 'fill: {{VALUE}};' ],
		] );
		$this->add_control( 'star_empty_color', [
			'label'     => 'Empty Star Color',
			'type'      => Controls::COLOR,
			'default'   => '#bbb',
			'selectors' => [ $c . ' .shelfgrid-pl__stars-off svg' => 'fill: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$price = $c . ' .shelfgrid-pl__price';
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_price' => 'yes' ] ] );
		$this->add_part_typography( 'price_typography', $price, [
			'font_size'   => [ 'default' => self::px( 15 ) ],
			'font_weight' => [ 'default' => '600' ],
			'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'price_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $price . ', ' . $price . ' ins' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_color', [
			'label'     => 'Old Price',
			'type'      => Controls::COLOR,
			'default'   => '#bbb',
			'selectors' => [ $price . ' del' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_size', [
			'label'      => 'Old Price Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'em', 'px' ],
			'range'      => [ 'em' => [ 'min' => 0.5, 'max' => 1.5, 'step' => 0.05 ], 'px' => [ 'min' => 8, 'max' => 30 ] ],
			'default'    => [ 'size' => 0.9, 'unit' => 'em' ],
			'selectors'  => [ $price . ' del' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'price_old_weight', [
			'label'     => 'Old Price Weight',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => '400',
			'options'   => [ '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700' ],
			'selectors' => [ $price . ' del' => 'font-weight: {{VALUE}};' ],
		] );
		$this->add_control( 'price_margin', [
			'label'       => 'Margin',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'default'     => self::dims( -3, 0, -3, 0 ),
			'separator'   => 'before',
			'description' => 'Negative top / bottom trims the line-height gap.',
			'selectors'   => [ $price => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Card (view.php).
	 * ------------------------------------------------------------------ */

	const ICON_STAR = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 .587l3.668 7.568L24 9.75l-6 6.1 1.415 8.333L12 18.9l-7.415 5.283L6 15.85l-6-6.1 8.332-1.595L12 .587z"/></svg>';

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$link = esc_url( $product->get_permalink() );
		$body = '<h3 class="shelfgrid-pl__title"><a href="' . $link . '">' . esc_html( $product->get_name() ) . '</a></h3>';

		if ( 'yes' === $s['show_rating'] && ( $product->get_rating_count() || 'yes' === $s['rating_empty'] ) ) {
			$average = (float) $product->get_average_rating();
			$row     = str_repeat( self::ICON_STAR, 5 );
			/* translators: %s: average rating. */
			$label = sprintf( __( 'Rated %s out of 5', 'shelfgrid' ), number_format( $average, 2 ) );
			$body .= '<div class="shelfgrid-pl__rating shelfgrid-d-inline-flex" role="img" aria-label="' . esc_attr( $label ) . '"><span class="shelfgrid-pl__stars-off shelfgrid-d-inline-flex">' . $row . '</span><span class="shelfgrid-pl__stars-on shelfgrid-d-inline-flex" style="width:' . esc_attr( round( $average / 5 * 100, 1 ) ) . '%">' . $row . '</span></div>';
		}
		if ( 'yes' === $s['show_price'] ) {
			$price = $product->get_price_html();
			$body .= $price ? '<span class="shelfgrid-pl__price price">' . $price . '</span>' : '';
		}

		return '<div class="shelfgrid-pl shelfgrid-d-flex">'
			. '<a class="shelfgrid-pl__thumb" href="' . $link . '" tabindex="-1" aria-hidden="true">' . $product->get_image( $s['image_size'] ) . '</a>'
			. '<div class="shelfgrid-pl__body shelfgrid-d-flex">' . $body . '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_List_Block() );
	}
);
