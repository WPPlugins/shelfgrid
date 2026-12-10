<?php
/**
 * Product Reveal block: a duotone poster card. The photo is printed in two colours (shadows in
 * the dark tone, highlights in the light one) like a gig poster; on hover (mouse or pen) the true
 * colours spread out in a circle from wherever the pointer is (assets/js/pointer-fx.js writes the
 * position, CSS grows the circle), and close back into that spot when it leaves. Touch screens
 * show the true colours, since there is no hover to reveal them. Bold title, category chip,
 * price and a round add to cart. Grid or carousel. Built on the Product_Card_Kit trait.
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

class Product_Reveal_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;
	use \SHELFGRID\Kit_Fx_Controls;

	const STYLE = 'shelfgrid-product-reveal';

	/** Font family every part's Typography defaults to (the title uses HEADING). */
	const PART_FONT = 'DM Sans';

	/** Face of the product names. */
	const HEADING = 'Bricolage Grotesque';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-reveal';

	/** Colours of the default look: text, accent (sale, hovers), muted text, the duotone's dark and light tones. */
	const INK    = '#16112b';
	const ACCENT = '#ff4f2b';
	const MUTED  = '#6e6a80';
	const DARK   = '#2a1a73';
	const LIGHT  = '#ffc2ae';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-reveal/product-reveal.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-reveal';
	}

	public function get_title() {
		return 'Product Reveal (ShelfGrid)';
	}

	public function get_icon() {
		return 'visibility';
	}

	public function get_keywords() {
		return [ 'product', 'card', 'duotone', 'reveal', 'poster', 'colour', 'hover', 'woocommerce', 'shelfgrid' ];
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
				$this->add_kit_image_controls( '4/5', 'contain', [ 'size' ] );
			}
		);

		$this->register_kit_card_controls( [ 'show_badges', 'show_category', 'show_rating', 'show_wishlist', 'show_quickview', 'show_cart' ] );
		// The reveal uses the main photo twice (duotone + true colour): no second-image fade.
		$this->controls['show_second_image']['type']    = Controls::HIDDEN;
		$this->controls['show_second_image']['default'] = '';
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, the card box, hidden ratio).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 3, 2, 1 ], [ 26, 16 ] );
		$this->add_card_style_controls();
		$this->add_kit_image_controls( '4/5', 'contain', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per card part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		$this->register_kit_paging_style_controls();
		$this->register_slider_style_controls(
			function () {
				$this->add_arrow_top_control( 40 );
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
	 * Style tab, by card part. Every size, colour and spacing of the poster look is a control
	 * default here; product-reveal.css keeps behaviour and structure only (the duotone's blend
	 * layers, the circular reveal driven by assets/js/pointer-fx.js, positioning, motion).
	 * Selectors start with {{WRAPPER}} .shelfgrid-reveal, so they outrank the shared card kit.
	 * ------------------------------------------------------------------ */

	/** Card box, inside General after Gap. */
	protected function add_card_style_controls() {
		$c       = self::C;
		$shadows = [
			'soft'   => [ 'Soft', '0 1px 2px rgba(22, 17, 43, .06), 0 16px 36px -24px rgba(22, 17, 43, .4)' ],
			'lifted' => [ 'Lifted', '0 2px 4px rgba(22, 17, 43, .06), 0 28px 50px -26px rgba(22, 17, 43, .55)' ],
			'none'   => [ 'None', 'none' ],
		];
		$this->add_control( 'card_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->fx_color( 'card_bg', 'Background', [ $c => 'background: {{VALUE}};' ], '#ffffff' );
		$this->fx_dims( 'card_padding', 'Padding', $c, 'padding', [ 10, 10, 10, 10 ] );
		$this->fx_slider( 'card_radius', 'Radius', [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ], 22, 48, [ 'responsive' => true ] );
		$this->fx_tabs(
			'card',
			function () use ( $c, $shadows ) {
				$this->fx_shadow( 'card_shadow', 'Shadow', $c, $shadows, 'soft' );
			},
			function () use ( $c, $shadows ) {
				$hover = self::HOVER . $c . ':hover';
				$this->fx_shadow( 'card_shadow_hover', 'Shadow', $hover, $shadows, 'lifted' );
				$this->fx_slider( 'card_lift', 'Lift', [ $hover => 'transform: translateY(calc({{SIZE}}{{UNIT}} * -1));' ], 6, 20 );
			}
		);
	}

	protected function register_part_style_controls() {
		$c     = self::C;
		$media = $c . ' .shelfgrid-kc__media';
		$color = $c . ' .shelfgrid-kc__media .shelfgrid-reveal__color';

		/* Image: duotone and the true-colour reveal ----------------------- */
		$this->fx_section( 'section_image_style', 'Image' );
		$this->fx_image_size_controls( $media, '4:5', 'contain' );
		$this->fx_slider( 'image_radius', 'Radius', [ $media => 'border-radius: {{SIZE}}{{UNIT}};' ], 16, 48 );
		$this->fx_slider( 'image_inset', 'Image Padding', [ $media . ' img' => 'padding: {{SIZE}}{{UNIT}};' ], [ 'size' => 8, 'unit' => '%' ], 30, [ 'size_units' => [ '%', 'px' ], 'range' => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 60 ] ] ] );
		$this->add_control( 'tone_heading', [ 'label' => 'Duotone', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->fx_color( 'tone_dark', 'Shadows', [ $c . ' .shelfgrid-reveal__tone::before' => 'background: {{VALUE}};' ], self::DARK, [ 'description' => 'Colour of the dark parts of the photo.' ] );
		$this->fx_color(
			'tone_light',
			'Highlights',
			[
				$c . ' .shelfgrid-reveal__tone::after' => 'background: {{VALUE}};',
				$media                                 => 'background: {{VALUE}};',
			],
			self::LIGHT,
			[ 'description' => 'Colour of the light parts (and the photo background).' ]
		);
		$this->add_control( 'reveal_heading', [ 'label' => 'True-Colour Reveal', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->fx_color( 'reveal_bg', 'Photo Background', [ $color => 'background: {{VALUE}};' ], '#ffd7c9', [ 'description' => 'Behind the true-colour photo.' ] );
		$this->add_control( 'reveal_speed', [
			'label'     => 'Reveal Speed (ms)',
			'type'      => Controls::NUMBER,
			'inline'    => true,
			'default'   => 750,
			'min'       => 200,
			'max'       => 2000,
			'step'      => 50,
			'selectors' => [ $color => 'transition: clip-path {{VALUE}}ms cubic-bezier(.25, .8, .25, 1), transform .8s cubic-bezier(.2, .7, .2, 1);' ],
		] );
		$this->add_control( 'image_zoom', [
			'label'     => 'Hover Zoom',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 1, 'max' => 1.3, 'step' => 0.01 ] ],
			'default'   => [ 'size' => 1.04, 'unit' => 'px' ],
			'selectors' => [ self::HOVER . $c . ':hover .shelfgrid-kc__media .shelfgrid-reveal__color' => 'transform: scale({{SIZE}});' ],
		] );
		$this->end_controls_section();

		/* Badges ------------------------------------------------------------ */
		$this->fx_badge_controls(
			$c,
			[
				'top'     => 12,
				'left'    => 12,
				'typo'    => [ 'font_size' => [ 'default' => self::px( 11 ) ], 'font_weight' => [ 'default' => '700' ], 'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ], 'letter_spacing' => [ 'default' => [ 'size' => 0.02, 'unit' => 'em' ] ], 'text_transform' => [ 'default' => 'uppercase' ] ],
				'color'   => '#ffffff',
				'sale_bg' => self::ACCENT,
				'hot_bg'  => '#ff5a36',
				'new_bg'  => self::DARK,
			]
		);

		/* Icons ------------------------------------------------------------- */
		$this->fx_icon_controls(
			$c,
			[
				'wrap'        => 'shelfgrid-reveal__icons shelfgrid-d-flex',
				'top'         => 12,
				'right'       => 12,
				'gap'         => 8,
				'size'        => 38,
				'color'       => self::INK,
				'bg'          => 'rgba(255, 255, 255, .92)',
				'color_hover' => self::ACCENT,
				'bg_hover'    => 'rgba(255, 255, 255, .92)',
				'shadow'      => '0 6px 16px -8px rgba(22, 17, 43, .45)',
				'wish'        => '#e5484d',
			]
		);

		/* Text area ---------------------------------------------------------- */
		$body = $c . ' .shelfgrid-reveal__body';
		$this->fx_section( 'section_body_style', 'Text Area' );
		$this->fx_dims( 'body_padding', 'Padding', $body, 'padding', [ 16, 8, 6, 8 ] );
		$this->fx_slider( 'body_gap', 'Space Between Lines', [ $body => 'gap: {{SIZE}}{{UNIT}};' ], 8, 30, [ 'responsive' => true ] );
		$this->fx_slider( 'meta_gap', 'Category Row Gap', [ $c . ' .shelfgrid-reveal__meta' => 'gap: {{SIZE}}{{UNIT}};' ], 8, 30 );
		$this->fx_slider( 'foot_gap', 'Price Row Gap', [ $c . ' .shelfgrid-reveal__foot' => 'gap: {{SIZE}}{{UNIT}};' ], 10, 30 );
		$this->fx_slider( 'foot_space', 'Space Above Price Row', [ $c . ' .shelfgrid-reveal__foot' => 'padding-top: {{SIZE}}{{UNIT}};' ], 6, 30 );
		$this->end_controls_section();

		/* Category (chip) ---------------------------------------------------- */
		$this->fx_category_controls(
			$c,
			[
				'typo'  => [ 'font_size' => [ 'default' => self::px( 11 ) ], 'font_weight' => [ 'default' => '700' ], 'letter_spacing' => [ 'default' => [ 'size' => 0.06, 'unit' => 'em' ] ], 'text_transform' => [ 'default' => 'uppercase' ] ],
				'color' => self::DARK,
				'hover' => '#ffffff',
				'extra' => function ( $cat ) {
					$this->fx_color( 'cat_bg', 'Chip Background', [ $cat => 'background: {{VALUE}};' ], 'color-mix(in srgb, ' . self::DARK . ' 10%, transparent)', [ 'separator' => 'before' ] );
					$this->fx_color( 'cat_bg_hover', 'Chip Background (Hover)', [ $cat . ':hover' => 'background: {{VALUE}};' ], self::DARK );
					$this->fx_dims( 'cat_padding', 'Chip Padding', $cat, 'padding', [ 4, 10, 4, 10 ] );
					$this->fx_slider( 'cat_radius', 'Chip Radius', [ $cat => 'border-radius: {{SIZE}}{{UNIT}};' ], 999, 999, [ 'range' => [ 'px' => [ 'min' => 0, 'max' => 40 ] ] ] );
				},
			]
		);

		/* Rating ------------------------------------------------------------- */
		$this->fx_rating_controls(
			$c,
			[
				'typo'  => [ 'font_size' => [ 'default' => self::px( 13 ) ] ],
				'color' => self::MUTED,
				'star'  => '#f5b301',
				'off'   => 'color-mix(in srgb, ' . self::MUTED . ' 40%, transparent)',
				'score' => self::INK,
			]
		);

		/* Title (turns accent while the card is hovered) --------------------- */
		$t = $c . ' .shelfgrid-kc__title';
		$this->fx_title_controls(
			$c,
			[
				'typo'           => [ 'font_family' => [ 'default' => self::HEADING ], 'font_size' => [ 'default' => self::px( 22 ) ], 'font_weight' => [ 'default' => '800' ], 'line_height' => [ 'default' => [ 'size' => 1.1, 'unit' => 'em' ] ], 'letter_spacing' => [ 'default' => [ 'size' => -0.02, 'unit' => 'em' ] ] ],
				'color'          => self::INK,
				'hover'          => self::ACCENT,
				'hover_selector' => self::HOVER . $c . ':hover .shelfgrid-kc__title, ' . $c . ':hover .shelfgrid-kc__title a',
			]
		);

		/* Price ---------------------------------------------------------------- */
		$this->fx_price_controls(
			$c,
			[
				'typo'  => [ 'font_size' => [ 'default' => self::px( 18 ) ], 'font_weight' => [ 'default' => '700' ], 'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ] ],
				'color' => self::INK,
				'sale'  => self::INK,
				'old'   => self::MUTED,
			]
		);

		/* Add to Cart (round) --------------------------------------------------- */
		$this->fx_cart_controls(
			$c,
			[
				'selector'    => '.shelfgrid-kc__cart--round',
				'color'       => '#ffffff',
				'bg'          => self::DARK,
				'color_hover' => '#ffffff',
				'bg_hover'    => self::ACCENT,
				'size'        => 44,
				'radius'      => [ 'size' => 50, 'unit' => '%' ],
				'icon'        => 18,
				'extra'       => function ( $btn ) {
					$this->add_part_typography( 'cart_tip_typo', $btn . '[data-tip]::after' );
				},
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

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			wp_enqueue_script( 'shelfgrid-pointer-fx' );
		}
		$s['show_second_image'] = '';
		$icons = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s );

		// Duotone layers + the true-colour copy that the circle reveals.
		$color  = $product->get_image_id() ? wp_get_attachment_image( $product->get_image_id(), $s['image_size'], false, [ 'class' => 'shelfgrid-reveal__color', 'alt' => '', 'loading' => 'lazy' ] ) : '';
		$inside = '<span class="shelfgrid-reveal__tone" aria-hidden="true"></span>' . $color;
		$open   = preg_replace( '/^<div /', '<div data-shelfgrid-fx="reveal" ', $this->kit_card_open( $product, 'shelfgrid-reveal' . ( $color ? ' has-color' : '' ) ) );

		return $open
			. '<div class="shelfgrid-reveal__top">'
				. $this->kit_media_html( $product, $s, $inside )
				. $this->kit_badges_html( $product, $s )
				. ( $icons ? '<div class="shelfgrid-reveal__icons shelfgrid-d-flex">' . $icons . '</div>' : '' )
			. '</div>'
			. '<div class="shelfgrid-reveal__body shelfgrid-d-flex">'
				. '<div class="shelfgrid-reveal__meta shelfgrid-d-flex">' . $this->kit_category_html( $product, $s ) . $this->kit_rating_html( $product, $s ) . '</div>'
				. $this->kit_title_html( $product )
				. '<div class="shelfgrid-reveal__foot shelfgrid-d-flex">' . $this->kit_price_html( $product ) . $this->kit_cart_html( $product, $s, 'round' ) . '</div>'
			. '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Reveal_Block() );
	}
);
