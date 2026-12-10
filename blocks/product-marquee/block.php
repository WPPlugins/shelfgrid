<?php
/**
 * Product Marquee block: a loud, kinetic streetwear card. Square-cut card with an ink outline;
 * on hover (mouse or pen) a tilted band snaps across the photo and the product's name runs
 * through it as a marquee while the photo pushes in. Below, the name in tall condensed capitals,
 * the price on a neon tag and a full-width add to cart that fills from the left. The running
 * text is decoration (the name is still the card's title); visitors who ask for reduced motion
 * get a still band. Grid or carousel. Built on the Product_Card_Kit trait.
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

class Product_Marquee_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;
	use \SHELFGRID\Kit_Fx_Controls;

	const STYLE = 'shelfgrid-product-marquee';

	/** Font family every part's Typography defaults to (the title and band use HEADING). */
	const PART_FONT = 'Space Grotesk';

	/** Tall condensed face of the names and the band. */
	const HEADING = 'Anton';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-marquee';

	/** Colours of the default look: ink (outline, text, buttons), neon accent, muted text, card. */
	const INK    = '#0e0e0e';
	const ACCENT = '#d6ff3d';
	const MUTED  = '#6d6d6d';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-marquee/product-marquee.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-marquee';
	}

	public function get_title() {
		return 'Product Marquee (ShelfGrid)';
	}

	public function get_icon() {
		return 'megaphone';
	}

	public function get_keywords() {
		return [ 'product', 'card', 'marquee', 'ticker', 'kinetic', 'streetwear', 'bold', 'woocommerce', 'shelfgrid' ];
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
			[ 'show_badges', 'show_category', 'show_wishlist', 'show_quickview', 'show_cart' ],
			[],
			function () {
				$this->add_control( 'band_text', [
					'label'       => 'Band Text',
					'type'        => Controls::SELECT,
					'inline'      => true,
					'default'     => 'name',
					'separator'   => 'before',
					'options'     => [ 'name' => 'Product name', 'custom' => 'Custom text' ],
					'description' => 'What runs through the band on hover.',
				] );
				$this->add_control( 'band_custom', [
					'label'     => 'Custom Text',
					'type'      => Controls::TEXT,
					'default'   => 'New drop',
					'condition' => [ 'band_text' => 'custom' ],
				] );
			}
		);
		// The hover is the band: the second-image fade would fight it.
		$this->controls['show_second_image']['type']    = Controls::HIDDEN;
		$this->controls['show_second_image']['default'] = '';
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, the card box, hidden ratio).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 3, 2, 1 ], [ 20, 14 ] );
		$this->add_card_style_controls();
		$this->add_kit_image_controls( '1/1', 'contain', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per card part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		$this->register_kit_paging_style_controls();
		$this->register_slider_style_controls(
			function () {
				$this->add_arrow_top_control( 38 );
			}
		);
		$this->set_control_defaults(
			[
				'arrow_offset' => [ 'default' => self::px( -54 ), 'tablet_default' => self::px( 6 ) ],
			]
		);

		$this->fx_hide_kit_controls();
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, colour and spacing of the streetwear look is a control
	 * default here; product-marquee.css keeps behaviour and structure only (the band's snap and
	 * run, the cart's fill, positioning, keyframes). Selectors start with
	 * {{WRAPPER}} .shelfgrid-marquee, so they outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** Card box, inside General after Gap. */
	protected function add_card_style_controls() {
		$c = self::C;
		$this->add_control( 'card_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->fx_color( 'card_bg', 'Background', [ $c => 'background: {{VALUE}};' ], '#ffffff' );
		$this->fx_border( 'card_border', $c, 'solid', 2, self::INK );
		$this->fx_slider( 'card_radius', 'Radius', [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ], 0, 40 );
		$this->fx_slider( 'card_lift', 'Hover Lift', [ self::HOVER . $c . ':hover' => 'transform: translate(calc({{SIZE}}{{UNIT}} * -1), calc({{SIZE}}{{UNIT}} * -1));' ], 4, 16, [ 'separator' => 'before', 'description' => 'The card moves up and left onto its hard shadow.' ] );
		$this->fx_slider( 'card_shadow_size', 'Hover Shadow', [ self::HOVER . $c . ':hover' => 'box-shadow: {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}} 0 {{card_shadow_color.VALUE}};' ], 8, 24 );
		$this->fx_color( 'card_shadow_color', 'Hover Shadow Colour', [], self::INK );
		$this->fx_slider( 'top_line', 'Line Under Photo', [ $c . ' .shelfgrid-marquee__top' => 'border-bottom: {{SIZE}}{{UNIT}} solid {{top_line_color.VALUE}};' ], 2, 6 );
		$this->fx_color( 'top_line_color', 'Line Colour', [], self::INK );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Image ------------------------------------------------------------- */
		$media = $c . ' .shelfgrid-kc__media';
		$this->fx_section( 'section_image_style', 'Image' );
		$this->fx_image_size_controls( $media, 'square', 'contain' );
		$this->fx_color( 'image_bg', 'Background', [ $media => 'background-color: {{VALUE}};' ], '#ededea' );
		$this->fx_slider( 'image_radius', 'Radius', [ $media => 'border-radius: {{SIZE}}{{UNIT}};' ], 0, 40 );
		$this->fx_slider( 'image_inset', 'Image Padding', [ $media . ' img' => 'padding: {{SIZE}}{{UNIT}};' ], [ 'size' => 10, 'unit' => '%' ], 30, [ 'size_units' => [ '%', 'px' ], 'range' => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 60 ] ] ] );
		$this->add_control( 'image_zoom', [
			'label'     => 'Hover Zoom',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 1, 'max' => 1.3, 'step' => 0.01 ] ],
			'default'   => [ 'size' => 1.1, 'unit' => 'px' ],
			'selectors' => [ self::HOVER . $c . ':hover .shelfgrid-kc__media img' => 'transform: scale({{SIZE}});' ],
		] );
		$this->end_controls_section();

		/* Band (runs across the photo on hover) ----------------------------- */
		$band = $c . ' .shelfgrid-marquee__band';
		$this->fx_section( 'section_band_style', 'Band' );
		$this->fx_color( 'band_bg', 'Background', [ $band => 'background: {{VALUE}};' ], self::INK );
		$this->fx_color( 'band_ink', 'Text', [ $band => 'color: {{VALUE}};' ], self::ACCENT );
		$this->fx_fluid_size( 'band_size', $band, 22, 2.4, 32 );
		$this->add_part_typography( 'band_typo', $band, [ 'font_family' => [ 'default' => self::HEADING ], 'font_weight' => [ 'default' => '400' ], 'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ], 'letter_spacing' => [ 'default' => [ 'size' => 0.02, 'unit' => 'em' ] ], 'text_transform' => [ 'default' => 'uppercase' ] ] );
		$this->fx_slider( 'band_padding', 'Band Padding', [ $band => 'padding: {{SIZE}}{{UNIT}} 0;' ], 12, 40, [ 'separator' => 'before' ] );
		$this->fx_slider( 'band_overhang', 'Overhang', [ $band => 'left: calc({{SIZE}}{{UNIT}} * -1); right: calc({{SIZE}}{{UNIT}} * -1);' ], [ 'size' => 12, 'unit' => '%' ], 30, [ 'size_units' => [ '%' ], 'range' => [ '%' => [ 'min' => 0, 'max' => 30 ] ], 'description' => 'How far the tilted band runs past the photo\'s sides.' ] );
		$this->add_control( 'band_angle', [
			'label'     => 'Tilt',
			'type'      => Controls::SLIDER,
			'size_units' => [ 'deg' ],
			'range'     => [ 'deg' => [ 'min' => -20, 'max' => 20 ] ],
			'default'   => [ 'size' => -7, 'unit' => 'deg' ],
			'selectors' => [
				$band => 'transform: translateY(-50%) rotate({{SIZE}}{{UNIT}}) scaleY(0);',
				self::HOVER . $c . ':hover .shelfgrid-marquee__band, ' . $c . ':focus-within .shelfgrid-marquee__band' => 'transform: translateY(-50%) rotate({{SIZE}}{{UNIT}}) scaleY(1);',
			],
		] );
		$this->add_control( 'band_speed', [
			'label'     => 'Speed (s per loop)',
			'type'      => Controls::NUMBER,
			'inline'    => true,
			'default'   => 9,
			'min'       => 3,
			'max'       => 30,
			'selectors' => [ $c . ' .shelfgrid-marquee__track' => 'animation-duration: {{VALUE}}s;' ],
		] );
		$this->end_controls_section();

		/* Badges (square ink tags) ------------------------------------------ */
		$this->fx_badge_controls(
			$c,
			[
				'top'     => 12,
				'left'    => 12,
				'typo'    => [ 'font_size' => [ 'default' => self::px( 11 ) ], 'font_weight' => [ 'default' => '700' ], 'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ], 'letter_spacing' => [ 'default' => [ 'size' => 0.1, 'unit' => 'em' ] ], 'text_transform' => [ 'default' => 'uppercase' ] ],
				'color'   => self::ACCENT,
				'sale_bg' => self::INK,
				'hot_bg'  => self::INK,
				'new_bg'  => self::INK,
				'radius'  => 0,
			]
		);

		/* Icons (squares) --------------------------------------------------- */
		$this->fx_icon_controls(
			$c,
			[
				'wrap'        => 'shelfgrid-marquee__icons shelfgrid-d-flex',
				'top'         => 10,
				'right'       => 10,
				'gap'         => 6,
				'size'        => 38,
				'radius'      => self::px( 0 ),
				'color'       => '#ffffff',
				'bg'          => self::INK,
				'color_hover' => self::INK,
				'bg_hover'    => self::ACCENT,
				'wish'        => self::INK,
				'wish_bg'     => self::ACCENT,
				'tip_radius'  => 0,
			]
		);

		/* Text area ---------------------------------------------------------- */
		$body = $c . ' .shelfgrid-marquee__body';
		$this->fx_section( 'section_body_style', 'Text Area' );
		$this->fx_dims( 'body_padding', 'Padding', $body, 'padding', [ 16, 16, 16, 16 ] );
		$this->fx_slider( 'body_gap', 'Space Between Lines', [ $body => 'gap: {{SIZE}}{{UNIT}};' ], 10, 30, [ 'responsive' => true ] );
		$this->fx_slider( 'row_gap', 'Category Row Gap', [ $c . ' .shelfgrid-marquee__row' => 'gap: {{SIZE}}{{UNIT}};' ], 10, 30 );
		$this->end_controls_section();

		/* Category ---------------------------------------------------------- */
		$this->fx_category_controls(
			$c,
			[
				'typo'  => [ 'font_size' => [ 'default' => self::px( 11 ) ], 'font_weight' => [ 'default' => '700' ], 'letter_spacing' => [ 'default' => [ 'size' => 0.16, 'unit' => 'em' ] ], 'text_transform' => [ 'default' => 'uppercase' ] ],
				'color' => self::MUTED,
				'hover' => self::INK,
			]
		);

		/* Price (neon tag) -------------------------------------------------- */
		$this->fx_price_controls(
			$c,
			[
				'typo'  => [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '700' ], 'line_height' => [ 'default' => [ 'size' => 1.2, 'unit' => 'em' ] ] ],
				'color' => self::INK,
				'sale'  => self::INK,
				'old'   => self::MUTED,
				'extra' => function ( $p ) {
					$this->add_control( 'price_old_opacity', [
						'label'     => 'Old Price Opacity',
						'type'      => Controls::SLIDER,
						'range'     => [ 'px' => [ 'min' => 0.2, 'max' => 1, 'step' => 0.05 ] ],
						'default'   => [ 'size' => 0.55, 'unit' => 'px' ],
						'selectors' => [ $p . ' del' => 'opacity: {{SIZE}};' ],
					] );
					$this->fx_color( 'price_bg', 'Tag Background', [ $p => 'background: {{VALUE}};' ], self::ACCENT, [ 'separator' => 'before' ] );
					$this->fx_dims( 'price_padding', 'Tag Padding', $p, 'padding', [ 4, 9, 4, 9 ] );
				},
			]
		);

		/* Title -------------------------------------------------------------- */
		$this->fx_title_controls(
			$c,
			[
				'typo'  => [ 'font_family' => [ 'default' => self::HEADING ], 'font_weight' => [ 'default' => '400' ], 'line_height' => [ 'default' => [ 'size' => 1.02, 'unit' => 'em' ] ], 'letter_spacing' => [ 'default' => [ 'size' => 0.01, 'unit' => 'em' ] ], 'text_transform' => [ 'default' => 'uppercase' ] ],
				'color' => self::INK,
				'hover' => self::ACCENT,
				'extra' => function ( $t ) {
					$this->fx_fluid_size( 'title_size', $t, 24, 2.2, 30 );
					$this->fx_slider( 'title_space', 'Space Below', [ $t => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 4, 30 );
				},
			]
		);

		/* Add to Cart (full width, fills from the left) --------------------- */
		$this->fx_cart_controls(
			$c,
			[
				'selector'    => '.shelfgrid-kc__cart--pill',
				'typo'        => [ 'font_size' => [ 'default' => self::px( 13 ) ], 'font_weight' => [ 'default' => '700' ], 'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ], 'letter_spacing' => [ 'default' => [ 'size' => 0.12, 'unit' => 'em' ] ], 'text_transform' => [ 'default' => 'uppercase' ] ],
				'color'       => '#ffffff',
				'bg'          => self::INK,
				'color_hover' => self::INK,
				'bg_hover'    => self::INK,
				'border'      => [ 'solid', 2, self::INK ],
				'hover_extra' => function () use ( $c ) {
					$this->fx_color( 'cart_fill', 'Fill', [ $c . ' .shelfgrid-kc__cart--pill::before' => 'background: {{VALUE}};' ], self::ACCENT, [ 'description' => 'Sweeps in from the left on hover.' ] );
				},
				'padding'     => [ 13, 16, 13, 16 ],
				'radius'      => 0,
				'gap'         => 8,
				'icon'        => 16,
			]
		);
	}

	/* ---------------------------------------------------------------------
	 * Control builders. The same in the effect cards (Blueprint, Deck, Flip, Marquee, Polaroid,
	 * Reveal); candidates for the shared Part_Style_Controls trait.
	 * ------------------------------------------------------------------ */

	/** Prefix for hover-only rules (mouse and pen), so touch screens never get a stuck hover look. */
	const HOVER = '@media (hover: hover) ';

	/* Part builders: one call per common card part, defaults passed in. ------------------- */

	/** @return string The running band (decorative, aria-hidden by the media link). */
	private function band_html( \WC_Product $product, array $s ) {
		$text = 'custom' === $s['band_text'] && '' !== $s['band_custom'] ? $s['band_custom'] : $product->get_name();
		$item = '<span>' . esc_html( $text ) . '</span>';
		// Two identical halves, so the loop (translateX -50%) is seamless.
		$half = str_repeat( $item, 4 );
		return '<span class="shelfgrid-marquee__band"><span class="shelfgrid-marquee__track shelfgrid-d-inline-flex">' . $half . $half . '</span></span>';
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$s['show_second_image'] = '';
		$icons = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s );

		return $this->kit_card_open( $product, 'shelfgrid-marquee' )
			. '<div class="shelfgrid-marquee__top">'
				. $this->kit_media_html( $product, $s, $this->band_html( $product, $s ) )
				. $this->kit_badges_html( $product, $s )
				. ( $icons ? '<div class="shelfgrid-marquee__icons shelfgrid-d-flex">' . $icons . '</div>' : '' )
			. '</div>'
			. '<div class="shelfgrid-marquee__body shelfgrid-d-flex">'
				. '<div class="shelfgrid-marquee__row shelfgrid-d-flex">' . $this->kit_category_html( $product, $s ) . $this->kit_price_html( $product ) . '</div>'
				. $this->kit_title_html( $product )
				. $this->kit_cart_html( $product, $s, 'pill' )
			. '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Marquee_Block() );
	}
);
