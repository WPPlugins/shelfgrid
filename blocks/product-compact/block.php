<?php
/**
 * Product Grid block: WooCommerce product cards from a query (wpopal Zentrax home,
 * "zentrax-products" widget, node 8fa0dee). Each card: product photo on a light
 * tile with labels top-left (sale, featured, free gift), a column of Quick View /
 * Compare / Wishlist icon buttons that fades in on hover (icons only, no
 * behaviour), then title, star rating with review count, price, colour swatches
 * and a square add-to-cart button. Zentrax's "Key Features" hover panel is left out.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\General_Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Compact_Block extends General_Block_Base {
	use \SHELFGRID\Part_Style_Controls;

	/** @return string A WooCommerce block, so shelfgrid/woo-product-compact like the other product blocks. */
	public function get_block_name() {
		return 'shelfgrid/woo-' . $this->get_name();
	}

	const STYLE = 'shelfgrid-product-compact';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-compact/product-compact.css', [ 'shelfgrid-general' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-compact';
	}

	public function get_title() {
		return 'Product Grid (ShelfGrid)';
	}

	public function get_icon() {
		return 'products';
	}

	public function get_keywords() {
		return [ 'woocommerce', 'products', 'shop', 'store', 'grid', 'cards', 'shelfgrid' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_query', [ 'label' => 'Query' ] );
		$this->add_group_control( Group_Controls::QUERY, [
			'name'           => 'query',
			'fields_options' => [
				'post_type' => [ 'default' => 'product' ],
				'taxonomy'  => [ 'default' => 'product_cat' ],
				'per_page'  => [ 'default' => [ 'size' => 8, 'unit' => '' ] ],
			],
		] );
		$this->add_control( 'nothing_found', [
			'label'     => 'Nothing Found Message',
			'type'      => Controls::TEXT,
			'default'   => 'No products found.',
			'separator' => 'before',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_layout', [ 'label' => 'Card' ] );
		$this->add_control( 'hover_image', [
			'label'       => 'Second Image on Hover',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Fades to the first gallery image, when the product has one.',
		] );
		$this->add_control( 'title_tag', [
			'label'   => 'Title HTML Tag',
			'type'    => Controls::SELECT,
			'inline'  => true,
			'default' => 'h3',
			'options' => [ 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'div' => 'div' ],
		] );

		$this->add_control( 'show_actions', [ 'label' => 'Quick View / Compare / Wishlist', 'type' => Controls::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$this->add_control( 'show_rating', [ 'label' => 'Rating', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_swatches', [ 'label' => 'Colour Swatches', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'swatch_attribute', [
			'label'       => 'Swatch Attribute',
			'type'        => Controls::TEXT,
			'default'     => 'pa_color',
			'condition'   => [ 'show_swatches' => 'yes' ],
			'description' => 'Taxonomy of the colour attribute. A term\'s "color" meta wins, else its name is used as a CSS colour.',
		] );
		$this->add_control( 'show_cart', [ 'label' => 'Add to Cart Button', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'cart_position', [
			'label'     => 'Add to Cart Style',
			'type'      => Controls::SELECT,
			'default'   => 'foot',
			'options'   => [ 'foot' => 'Icon in card foot', 'bar' => 'Bar over photo, slides up' ],
			'condition' => [ 'show_cart' => 'yes' ],
		] );
		$this->add_control( 'cart_text', [
			'label'       => 'Bar Text',
			'type'        => Controls::TEXT,
			'default'     => '',
			'description' => 'Empty uses the WooCommerce text (Add to cart, Select options, Read more).',
			'condition'   => [ 'show_cart' => 'yes', 'cart_position' => 'bar' ],
		] );

		$this->add_control( 'hover_heading', [ 'label' => 'Hover', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'hover_image_effect', [
			'label'       => 'Second Image',
			'type'        => Controls::SELECT,
			'inline'      => true,
			'default'     => 'zoom',
			'options'     => [ 'zoom' => 'Fade + zoom', 'fade' => 'Fade only' ],
			'description' => 'The zoom amount is under Style > Image.',
			'condition'   => [ 'hover_image' => 'yes' ],
		] );
		$this->add_control( 'actions_motion', [
			'label'                => 'Icon Buttons Reveal',
			'type'                 => Controls::SELECT,
			'inline'               => true,
			'default'              => 'nudge',
			'options'              => [ 'nudge' => 'Fade + nudge', 'slide' => 'Slide in from edge' ],
			// The hidden state; product-compact.css shows the column on hover / focus.
			// "Slide in from edge" (Waven): the column starts fully outside the photo (which clips it).
			'selectors_dictionary' => [
				'nudge' => 'transform: translateX(8px); transition: opacity .35s ease-in-out, transform .35s ease-in-out',
				'slide' => 'transform: translateX(calc(100% + 40px)); transition: opacity .3s linear, transform .3s linear',
			],
			'selectors'            => [ self::P . 'actions' => '{{VALUE}};' ],
			'condition'            => [ 'show_actions' => 'yes' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_labels', [ 'label' => 'Labels' ] );
		$this->add_control( 'show_sale', [ 'label' => 'Sale Label', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'sale_format', [
			'label'     => 'Sale Text',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'percent',
			'options'   => [ 'percent' => '-20%', 'text' => 'Sale' ],
			'condition' => [ 'show_sale' => 'yes' ],
		] );
		$this->add_control( 'show_featured', [ 'label' => 'Featured Label', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'featured_text', [
			'label'     => 'Featured Text',
			'type'      => Controls::TEXT,
			'default'   => 'Best Seller',
			'condition' => [ 'show_featured' => 'yes' ],
		] );
		$this->add_control( 'gift_tag', [
			'label'       => 'Free Gift Tag',
			'type'        => Controls::TEXT,
			'default'     => 'free-gift',
			'description' => 'Products with this product tag slug get the gift icon. Empty hides it.',
		] );
		$this->end_controls_section();

		// Style tab: General first, then one section per card part.
		$this->register_general_style_controls();
		$this->register_part_style_controls();
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part (as Product Glass / Frame). Every colour, size, spacing and font of
	 * the Zentrax look is a control default here; product-compact.css keeps behaviour and
	 * structure only. Text parts default to the Global Kit's Text font (PART_FONT), the title to
	 * its Primary font.
	 * ------------------------------------------------------------------ */

	/** Kit font every part's Typography defaults to (the card used the kit's Text font). */
	const PART_FONT = 'global:text';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-product-compact__card';

	/** Prefix of every part selector: self::P . 'title'. */
	const P = '{{WRAPPER}} .shelfgrid-product-compact__';

	/** Ink of the default look (title, price, icon buttons, cart). */
	const INK = '#011c37';

	/** Muted text of the default look (review count, old price). */
	const MUTED = '#8d8d8d';

	/** Hover accent of the default look (title hover, featured label). */
	const ACCENT = '#4f5ff0';

	protected function register_general_style_controls() {
		$this->start_controls_section( 'section_general_style', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'columns', [
			'label'          => 'Columns',
			'type'           => Controls::NUMBER,
			'inline'         => true,
			'default'        => 4,
			'tablet_default' => 2,
			'mobile_default' => 1,
			'min'            => 1,
			'max'            => 6,
			'selectors'      => [ self::P . 'grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
		] );
		$this->add_responsive_control( 'gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => self::px( 20 ),
			'selectors'  => [ self::P . 'grid' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_ratio', [
			'label'       => 'Image Ratio',
			'type'        => Controls::SELECT,
			'inline'      => true,
			'default'     => '1 / 1',
			'options'     => [ '1 / 1' => 'Square', '4 / 3' => '4:3', '3 / 4' => '3:4', '16 / 9' => '16:9' ],
			'description' => 'Image > Height overrides it.',
			'selectors'   => [ self::P . 'media' => 'aspect-ratio: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	protected function register_part_style_controls() {
		$c = self::C;
		$p = self::P;

		/* Card ------------------------------------------------------------ */
		$this->start_controls_section( 'section_card_style', [ 'label' => 'Card', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'card_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $c => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'card_border_width', [
			'label'      => 'Border Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [ $c => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'card_border', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'default'   => '#d8d8d8',
			'selectors' => [ $c => 'border-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'card_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 8, 8, 8, 8 ),
			'selectors'  => [ $c => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'card_shadow', [
			'label'                => 'Drop Shadow (off on hover)',
			'type'                 => Controls::SWITCHER,
			'default'              => 'yes',
			'selectors_dictionary' => [ 'yes' => 'box-shadow: 0 15px 20px -10px rgba(0, 0, 0, .1)' ],
			'selectors'            => [
				$c                                  => '{{VALUE}};',
				$c . ':hover, ' . $c . ':focus-within' => 'box-shadow: none;',
			],
		] );
		$this->add_responsive_control( 'caption_padding', [
			'label'      => 'Text Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 22, 22, 28, 22 ),
			'separator'  => 'before',
			'selectors'  => [ $p . 'body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Image ----------------------------------------------------------- */
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'vh' ],
			'range'       => [ 'px' => [ 'min' => 80, 'max' => 600 ], 'vh' => [ 'min' => 10, 'max' => 80 ] ],
			'description' => 'Empty keeps the Image Ratio (General).',
			'selectors'   => [ $p . 'media' => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_fit', [
			'label'     => 'Object Fit',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'contain',
			'options'   => [ 'contain' => 'Contain', 'cover' => 'Cover', 'fill' => 'Fill', 'scale-down' => 'Scale Down' ],
			'selectors' => [ $p . 'img' => 'object-fit: {{VALUE}};' ],
		] );
		$this->add_control( 'image_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#f4f4f4',
			'selectors' => [ $p . 'media' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'image_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $p . 'media' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'hover_image_zoom', [
			'label'       => 'Second Image Zoom',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 1.3, 'step' => 0.01 ] ],
			'default'     => [ 'size' => 1.05, 'unit' => 'px' ],
			'description' => 'For Content > Card > Hover > Second Image: Fade + zoom.',
			'condition'   => [ 'hover_image' => 'yes', 'hover_image_effect' => 'zoom' ],
			'selectors'   => [ '{{WRAPPER}} .has-hover-image:hover .shelfgrid-product-compact__img.is-hover' => 'transform: scale({{SIZE}});' ],
		] );
		$this->end_controls_section();

		/* Labels (sale, featured, gift) ----------------------------------- */
		$this->start_controls_section( 'section_labels_style', [ 'label' => 'Labels', 'tab' => Controls::TAB_STYLE ] );
		$label = $p . 'label';
		$this->add_control( 'labels_offset', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $p . 'labels' => 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'labels_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 5 ),
			'selectors'  => [ $p . 'labels' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'label_typography', $label, [
			'font_size'      => [ 'default' => self::px( 14 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'line_height'    => [ 'default' => [ 'size' => 1.5, 'unit' => '' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.04, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->add_control( 'label_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $label => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'sale_bg', [
			'label'     => 'Sale Background',
			'type'      => Controls::COLOR,
			'default'   => '#df4b2e',
			'selectors' => [ $label . '.is-sale' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'featured_bg', [
			'label'     => 'Featured Background',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $label . '.is-featured' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'label_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 6, 16, 6, 16 ),
			'selectors'  => [ $label . ':not(.is-gift)' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'label_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $label . ':not(.is-gift)' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'gift_heading', [ 'label' => 'Free Gift Icon', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'gift_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#59d968',
			'selectors' => [ $label . '.is-gift' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'gift_size', [
			'label'      => 'Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 60 ] ],
			'default'    => self::px( 36 ),
			'selectors'  => [ $label . '.is-gift' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; padding: 0;' ],
		] );
		$this->add_control( 'gift_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $label . '.is-gift' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Icon buttons (quick view / compare / wishlist) ------------------- */
		$this->start_controls_section( 'section_buttons_style', [ 'label' => 'Icon Buttons', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_actions' => 'yes' ] ] );
		$act = $p . 'action';
		$this->add_responsive_control( 'button_size', [
			'label'       => 'Button Size',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 28, 'max' => 64 ] ],
			'default'     => self::px( 44 ),
			'description' => 'Also the square Add to Cart button. The labels stop this far (plus 20px) from the right edge.',
			'selectors'   => [
				$act . ', ' . $p . 'cart:not(.is-bar)' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				$p . 'labels'                          => 'right: calc({{SIZE}}{{UNIT}} + 20px);',
			],
		] );
		$this->add_responsive_control( 'actions_inset', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $p . 'actions' => 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'actions_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $p . 'actions' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'action_border_width', [
			'label'      => 'Border Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 4 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [ $act => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'action_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 32 ] ],
			'default'    => self::px( 5 ),
			'selectors'  => [ $act => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'action_style_tabs' );
		$this->start_controls_tab( 'action_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'action_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $act => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'action_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $act => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'action_border', [
			'label'     => 'Border Color',
			'type'      => Controls::COLOR,
			'default'   => '#d8d8d8',
			'selectors' => [ $act => 'border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'action_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'action_hover_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $act . ':hover, ' . $act . ':focus-visible' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'action_hover_bg', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'default'     => self::INK,
			'description' => 'The border takes the same colour.',
			'selectors'   => [ $act . ':hover, ' . $act . ':focus-visible' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();

		// Tooltip to the left of each icon button (its name, from data-tip).
		$tip = $act . '::after';
		$this->add_control( 'tooltip_heading', [ 'label' => 'Tooltip', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'tooltip_typography',
			'label'          => 'Typography',
			'selector'       => $tip,
			'fields_options' => [
				'font_size'   => [ 'default' => self::px( 12 ) ],
				'font_weight' => [ 'default' => '600' ],
				'line_height' => [ 'default' => [ 'size' => 1.5, 'unit' => '' ] ],
			],
		] );
		$this->add_control( 'tooltip_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $tip => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'tooltip_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $tip => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'tooltip_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 4, 10, 4, 10 ),
			'selectors'  => [ $tip => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'tooltip_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $tip => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'tooltip_offset', [
			'label'      => 'Distance',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $tip => 'right: calc(100% + {{SIZE}}{{UNIT}});' ],
		] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$title = $p . 'title';
		$this->add_part_typography( 'title_typography', $title, [
			'font_family'    => [ 'default' => 'global:primary' ],
			'font_size'      => [ 'default' => self::px( 20 ) ],
			'font_weight'    => [ 'default' => '800' ],
			'line_height'    => [ 'default' => [ 'size' => 1.1, 'unit' => '' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.04, 'unit' => 'em' ] ],
		] );
		$this->add_responsive_control( 'title_clamp', [
			'label'       => 'Line Clamp',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 6, 'step' => 1 ] ],
			'default'     => [ 'size' => 2, 'unit' => 'px' ],
			'description' => 'Longer titles are cut after this many lines.',
			'selectors'   => [ $title => '-webkit-line-clamp: {{SIZE}}; line-clamp: {{SIZE}};' ],
		] );
		$this->add_responsive_control( 'title_space', [
			'label'      => 'Space Below',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 11 ),
			'selectors'  => [ $title => 'margin: 0 0 {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'title_color_tabs' );
		$this->start_controls_tab( 'title_tab_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'title_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $title => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'title_tab_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'title_hover_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $title . ' a:hover' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Rating ---------------------------------------------------------- */
		$this->start_controls_section( 'section_rating_style', [ 'label' => 'Rating', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_rating' => 'yes' ] ] );
		$this->add_control( 'star_color', [
			'label'     => 'Star Color',
			'type'      => Controls::COLOR,
			'default'   => '#4ad8f1',
			'selectors' => [ $p . 'stars::before' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'star_empty_color', [
			'label'     => 'Empty Star Color',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(69, 69, 69, .25)',
			'selectors' => [ $p . 'stars' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'count_color', [
			'label'     => 'Review Count Color',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $p . 'count' => 'color: {{VALUE}};' ],
		] );
		$this->add_part_typography( 'count_typography', $p . 'count', [
			'font_size'   => [ 'default' => self::px( 12 ) ],
			'font_weight' => [ 'default' => '600' ],
			'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => '' ] ],
		] );
		$this->add_control( 'rating_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 5 ),
			'separator'  => 'before',
			'selectors'  => [ $p . 'rating' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'rating_space', [
			'label'      => 'Space Below',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 12 ),
			'selectors'  => [ $p . 'rating' => 'margin: 0 0 {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$price = $p . 'price';
		$this->add_part_typography( 'price_typography', $price, [
			'font_size'   => [ 'default' => self::px( 20 ) ],
			'font_weight' => [ 'default' => '600' ],
			'line_height' => [ 'default' => [ 'size' => 1, 'unit' => '' ] ],
		] );
		$this->add_control( 'price_color', [
			'label'     => 'Price',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $price => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_color', [
			'label'     => 'Old Price',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $price . ' del' => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'price_old_size', [
			'label'      => 'Old Price Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 40 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $price . ' del' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'price_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 7 ),
			'separator'  => 'before',
			'selectors'  => [ $price => 'gap: 0 {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'price_space', [
			'label'      => 'Space Below',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ $price => 'margin: 0 0 {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Colour swatches ------------------------------------------------- */
		$this->start_controls_section( 'section_swatches_style', [ 'label' => 'Colour Swatches', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_swatches' => 'yes' ] ] );
		$this->add_control( 'swatches_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 2 ),
			'selectors'  => [ $p . 'swatches' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'swatch_size', [
			'label'       => 'Size',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 12, 'max' => 48 ] ],
			'default'     => self::px( 24 ),
			'description' => 'The tap area; the dot sits in its middle.',
			'selectors'   => [ $p . 'swatch' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'swatch_dot_size', [
			'label'      => 'Dot Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 40 ] ],
			'default'    => self::px( 16 ),
			'selectors'  => [ $p . 'swatch > span:first-child' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'swatch_ring', [
			'label'     => 'Dot Ring',
			'type'      => Controls::COLOR,
			'default'   => 'rgba(0, 0, 0, .2)',
			'selectors' => [ $p . 'swatch > span:first-child' => 'border: 1px solid {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Add to cart ----------------------------------------------------- */
		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Add to Cart', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes' ] ] );
		$cart = $p . 'cart';
		$this->add_control( 'cart_border_width', [
			'label'      => 'Border Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 4 ] ],
			'default'    => self::px( 1 ),
			'selectors'  => [ $cart => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 32 ] ],
			'default'    => self::px( 5 ),
			'selectors'  => [ $cart => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'cart_style_tabs' );
		$this->start_controls_tab( 'cart_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'cart_color', [
			'label'     => 'Icon / Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $cart => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_bg', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'default'     => self::INK,
			'description' => 'The border takes the same colour.',
			'selectors'   => [ $cart => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'cart_hover_color', [
			'label'     => 'Icon / Text',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $cart . ':hover, ' . $cart . ':focus-visible' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_hover_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#4cf2be',
			'selectors' => [ $cart . ':hover, ' . $cart . ':focus-visible' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_added', [ 'label' => 'Added' ] );
		$this->add_control( 'cart_added_dot', [
			'label'       => 'Dot',
			'type'        => Controls::COLOR,
			'default'     => '#59d968',
			'description' => 'The dot on the button once the product is in the cart.',
			'selectors'   => [ $cart . '.added::after' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_added_ring', [
			'label'     => 'Dot Ring',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $cart . '.added::after' => 'border: 2px solid {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'foot_gap', [
			'label'       => 'Gap to Swatches',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'     => self::px( 10 ),
			'separator'   => 'before',
			'selectors'   => [ $p . 'foot' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		// Bar over the photo (Add to Cart Style: bar).
		$bar = $cart . '.is-bar';
		$this->add_control( 'cart_bar_heading', [ 'label' => 'Bar', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'cart_position' => 'bar' ] ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'cart_bar_typography',
			'label'          => 'Typography',
			'selector'       => $bar,
			'condition'      => [ 'cart_position' => 'bar' ],
			'fields_options' => [
				'font_family'    => [ 'default' => self::PART_FONT ],
				'font_size'      => [ 'default' => self::px( 16 ) ],
				'font_weight'    => [ 'default' => '600' ],
				'line_height'    => [ 'default' => [ 'size' => 1.2, 'unit' => '' ] ],
				'text_transform' => [ 'default' => 'capitalize' ],
			],
		] );
		$this->add_responsive_control( 'cart_bar_height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 36, 'max' => 90 ] ],
			'default'    => self::px( 56 ),
			'selectors'  => [ $bar => 'height: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'cart_position' => 'bar' ],
		] );
		$this->add_responsive_control( 'cart_bar_padding', [
			'label'      => 'Side Padding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => self::px( 24 ),
			'selectors'  => [ $bar => 'padding: 0 {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'cart_position' => 'bar' ],
		] );
		$this->add_control( 'cart_bar_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $bar => 'gap: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'cart_position' => 'bar' ],
		] );
		$this->add_control( 'cart_bar_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 12, 'max' => 40 ] ],
			'default'    => self::px( 22 ),
			'selectors'  => [ $bar . ' .shelfgrid-product-compact__icon' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'cart_position' => 'bar' ],
		] );
		$this->add_responsive_control( 'cart_bar_inset', [
			'label'      => 'Inset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 20 ),
			'selectors'  => [ $p . 'cart-bar' => 'padding: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'cart_position' => 'bar' ],
		] );
		$this->end_controls_section();
	}

	/**
	 * Inline SVG icon (24px viewBox, stroke icons).
	 *
	 * @param string $name eye | compare | heart | bag | gift.
	 * @return string
	 */
	public function icon( $name ) {
		$paths = [
			'eye'     => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
			'compare' => '<path d="M16 3l4 4-4 4"/><path d="M20 7H4"/><path d="M8 21l-4-4 4-4"/><path d="M4 17h16"/>',
			'heart'   => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
			'bag'     => '<path d="M6 7h12l1 14H5L6 7z"/><path d="M9 7V6a3 3 0 0 1 6 0v1"/><path d="M12 11v6M9 14h6"/>',
			'gift'    => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v9H5v-9"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5C11 3 12 8 12 8s1-5 4.5-5a2.5 2.5 0 0 1 0 5"/>',
		];
		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}
		return '<svg class="shelfgrid-product-compact__icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
	}

	/**
	 * Colour swatches of a variable product: [ [ name, css colour ], ... ].
	 *
	 * @param \WC_Product $product  Product.
	 * @param string      $taxonomy Attribute taxonomy (pa_color).
	 * @return array
	 */
	public function swatches( $product, $taxonomy ) {
		$taxonomy = sanitize_key( $taxonomy );
		if ( '' === $taxonomy || ! $product->is_type( 'variable' ) || ! taxonomy_exists( $taxonomy ) ) {
			return [];
		}
		$terms = wc_get_product_terms( $product->get_id(), $taxonomy, [ 'fields' => 'all' ] );
		$out   = [];
		foreach ( $terms as $term ) {
			$color = (string) get_term_meta( $term->term_id, 'color', true );
			if ( '' === $color ) {
				$color = strtolower( preg_replace( '/[^a-z]/i', '', $term->name ) );
			}
			$out[] = [ $term->name, $color ];
		}
		return $out;
	}

	/**
	 * Labels for the top-left corner (escaped HTML).
	 *
	 * @param \WC_Product $product  Product.
	 * @param array       $settings Block settings.
	 * @return string
	 */
	public function labels( $product, array $settings ) {
		$html = '';
		if ( 'yes' === $settings['show_sale'] && $product->is_on_sale() ) {
			$text = 'Sale';
			if ( 'percent' === $settings['sale_format'] ) {
				$regular = (float) ( $product->is_type( 'variable' ) ? $product->get_variation_regular_price( 'max' ) : $product->get_regular_price() );
				$sale    = (float) ( $product->is_type( 'variable' ) ? $product->get_variation_sale_price( 'max' ) : $product->get_sale_price() );
				if ( $regular > 0 && $sale > 0 && $sale < $regular ) {
					$text = '-' . round( ( 1 - $sale / $regular ) * 100 ) . '%';
				}
			}
			$html .= '<span class="shelfgrid-product-compact__label shelfgrid-d-inline-flex is-sale">' . esc_html( $text ) . '</span>';
		}
		if ( 'yes' === $settings['show_featured'] && $product->is_featured() && '' !== trim( (string) $settings['featured_text'] ) ) {
			$html .= '<span class="shelfgrid-product-compact__label shelfgrid-d-inline-flex is-featured">' . esc_html( $settings['featured_text'] ) . '</span>';
		}
		$gift = sanitize_title( (string) $settings['gift_tag'] );
		if ( '' !== $gift && has_term( $gift, 'product_tag', $product->get_id() ) ) {
			$html .= '<span class="shelfgrid-product-compact__label shelfgrid-d-inline-flex is-gift" role="img" aria-label="Free Gift" title="Free Gift">' . $this->icon( 'gift' ) . '</span>';
		}
		return $html;
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		if ( class_exists( 'WooCommerce' ) ) {
			$plugin->register_block( new Product_Compact_Block() );
		}
	}
);
