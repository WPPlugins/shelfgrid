<?php
/**
 * Product Deck block: the product as a small stack of photo cards. The main photo is the top card;
 * behind it sit the product's gallery photos as cards peeking out at an angle (plain tinted cards
 * when it has none). On hover (mouse or pen) the deck fans out sideways to show the gallery and the
 * top card lifts; a chip says how many photos there are. Underneath: name, rating, colour
 * swatches, price, wishlist, quick view and add to cart. Grid or carousel. Built on the
 * Product_Card_Kit trait.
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

class Product_Deck_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;
	use \SHELFGRID\Kit_Fx_Controls;

	const STYLE = 'shelfgrid-product-deck';

	const CAMERA = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3z"/><circle cx="12" cy="13" r="3"/></svg>';

	/** Font family every part's Typography defaults to. */
	const PART_FONT = 'Plus Jakarta Sans';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-deck';

	/** Colours of the default look: text, accent (sale, hovers, back cards' tint), muted text, photo background. */
	const INK    = '#14162b';
	const ACCENT = '#5b4bff';
	const MUTED  = '#6a6f87';
	const MEDIA  = '#eef0f8';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-deck/product-deck.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-deck';
	}

	public function get_title() {
		return 'Product Deck (ShelfGrid)';
	}

	public function get_icon() {
		return 'images-alt';
	}

	public function get_keywords() {
		return [ 'product', 'card', 'deck', 'stack', 'gallery', 'fan', 'photos', 'woocommerce', 'shelfgrid' ];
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

		$this->register_kit_card_controls(
			[ 'show_count', 'show_badges', 'show_rating', 'show_swatches', 'show_wishlist', 'show_quickview', 'show_cart' ],
			[ 'show_count' => 'Photo Count Chip' ]
		);
		// The gallery is shown by the deck itself, not by the second-image fade.
		$this->controls['show_second_image']['type']    = Controls::HIDDEN;
		$this->controls['show_second_image']['default'] = '';
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, carousel room, hidden ratio).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 3, 2, 1 ], [ 40, 24 ] );
		$this->add_control( 'track_padding', [
			'label'       => 'Carousel Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'default'     => self::dims( 10, 0, 16, 0 ),
			'separator'   => 'before',
			'description' => 'Top and bottom room for the fanned photos inside the carousel.',
			'condition'   => [ 'layout' => 'slider' ],
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-carousel .splide__track' => 'padding-top: {{TOP}}{{UNIT}}; padding-bottom: {{BOTTOM}}{{UNIT}};' ],
		] );
		$this->fx_slider( 'track_side', 'Carousel Side Room', [ '{{WRAPPER}} .shelfgrid-carousel .splide__track' => 'padding-left: {{SIZE}}{{UNIT}}; padding-right: {{SIZE}}{{UNIT}};' ], [ 'size' => 6, 'unit' => '%' ], 20, [ 'size_units' => [ '%', 'px' ], 'range' => [ '%' => [ 'min' => 0, 'max' => 20 ], 'px' => [ 'min' => 0, 'max' => 120 ] ], 'condition' => [ 'layout' => 'slider' ] ] );
		$this->add_kit_image_controls( '4/5', 'contain', [ 'ratio' ] );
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
	 * Style tab, by card part. Every size, colour and spacing of the deck look is a control
	 * default here; product-deck.css keeps behaviour and structure only (the stack's layers, the
	 * resting tilt of the back cards, the hover reveal of the icons, motion). Selectors start with
	 * {{WRAPPER}} .shelfgrid-deck, so they outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	protected function register_part_style_controls() {
		$c   = self::C;
		$top = $c . ' .shelfgrid-deck__top';

		/* Deck (stack, top card, back cards, fan) -------------------------- */
		$this->fx_section( 'section_deck_style', 'Deck' );
		$this->fx_dims( 'stack_margin', 'Margin', $c . ' .shelfgrid-deck__stack', 'margin', [ 10, 14, 0, 14 ], [ 'description' => 'Room round the stack for the tilted back cards.' ] );
		$this->fx_slider(
			'deck_radius',
			'Radius',
			[
				$top                                  => 'border-radius: {{SIZE}}{{UNIT}};',
				$c . ' .shelfgrid-kc__media'          => 'border-radius: {{SIZE}}{{UNIT}};',
				$c . ' .shelfgrid-deck__sheet'        => 'border-radius: {{SIZE}}{{UNIT}};',
			],
			18,
			40
		);
		$shadows = [
			'soft'   => [ 'Soft', '0 1px 2px rgba(20, 22, 43, .06), 0 18px 30px -20px rgba(20, 22, 43, .45)' ],
			'lifted' => [ 'Lifted', '0 2px 3px rgba(20, 22, 43, .06), 0 30px 44px -24px rgba(20, 22, 43, .55)' ],
			'none'   => [ 'None', 'none' ],
		];
		$this->fx_tabs(
			'deck_top',
			function () use ( $top, $shadows ) {
				$this->fx_shadow( 'top_shadow', 'Top Card Shadow', $top, $shadows, 'soft' );
			},
			function () use ( $c, $shadows ) {
				$hover = self::HOVER . $c . ':hover .shelfgrid-deck__top';
				$this->fx_shadow( 'top_shadow_hover', 'Top Card Shadow', $hover, $shadows, 'lifted' );
				$this->fx_slider( 'top_lift', 'Top Card Lift', [ $hover => 'transform: translateY(calc({{SIZE}}{{UNIT}} * -1)) scale({{top_scale.SIZE}});' ], 8, 24 );
				$this->add_control( 'top_scale', [
					'label'   => 'Top Card Scale',
					'type'    => Controls::SLIDER,
					'range'   => [ 'px' => [ 'min' => 0.8, 'max' => 1.1, 'step' => 0.01 ] ],
					'default' => [ 'size' => 0.96, 'unit' => 'px' ],
				] );
			}
		);
		$this->add_control( 'fan_heading', [ 'label' => 'Back Cards', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->fx_color( 'sheet1_bg', 'First Card', [ $c . ' .shelfgrid-deck__sheet--1' => 'background: {{VALUE}};' ], 'color-mix(in srgb, ' . self::ACCENT . ' 14%, ' . self::MEDIA . ')', [ 'description' => 'Shows when the product has no gallery photo for it.' ] );
		$this->fx_color( 'sheet2_bg', 'Second Card', [ $c . ' .shelfgrid-deck__sheet--2' => 'background: {{VALUE}};' ], 'color-mix(in srgb, ' . self::ACCENT . ' 26%, ' . self::MEDIA . ')' );
		$this->fx_color( 'sheet_photo_bg', 'Photo Background', [ $c . ' .shelfgrid-deck__sheet img' => 'background: {{VALUE}};' ], self::MEDIA );
		$this->fx_shadow( 'sheet_shadow', 'Shadow', $c . ' .shelfgrid-deck__sheet', [ 'soft' => [ 'Soft', '0 10px 24px -16px rgba(20, 22, 43, .45)' ], 'none' => [ 'None', 'none' ] ], 'soft' );
		// Hover fan-out: one value for wide screens and one for phones (a plain responsive control
		// can't sit inside the hover-only media query).
		foreach ( [ '' => [ 46, '' ], '_mobile' => [ 30, ' and (max-width: 767px)' ] ] as $suffix => list( $fan, $query ) ) {
			$sel = '@media (hover: hover)' . $query . ' ' . $c . ':hover';
			$this->fx_slider(
				'deck_fan' . $suffix,
				'' === $suffix ? 'Fan Out' : 'Fan Out on Phones',
				[
					$sel . ' .shelfgrid-deck__sheet--1' => 'transform: translate(calc({{SIZE}}{{UNIT}} * -1), -3%) rotate(-7deg) scale(.8);',
					$sel . ' .shelfgrid-deck__sheet--2' => 'transform: translate({{SIZE}}{{UNIT}}, -3%) rotate(7deg) scale(.8);',
				],
				[ 'size' => $fan, 'unit' => '%' ],
				70,
				[
					'size_units'  => [ '%' ],
					'range'       => [ '%' => [ 'min' => 0, 'max' => 70 ] ],
					'description' => '' === $suffix ? 'How far the back cards slide out on hover (% of the card). Around 45 shows most of each gallery photo.' : '',
				]
			);
		}
		$this->end_controls_section();

		/* Image ------------------------------------------------------------- */
		$media = $c . ' .shelfgrid-kc__media';
		$this->fx_section( 'section_image_style', 'Image' );
		$this->fx_image_size_controls( $media, '4:5', 'contain' );
		$this->fx_color( 'image_bg', 'Background', [ $media => 'background-color: {{VALUE}};' ], self::MEDIA );
		$this->fx_slider(
			'image_inset',
			'Image Padding',
			[
				$media . ' img'                    => 'padding: {{SIZE}}{{UNIT}};',
				$c . ' .shelfgrid-deck__sheet img' => 'padding: {{SIZE}}{{UNIT}};',
			],
			[ 'size' => 9, 'unit' => '%' ],
			30,
			[ 'size_units' => [ '%', 'px' ], 'range' => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 60 ] ], 'description' => 'Space around the product, on every card of the deck.' ]
		);
		$this->end_controls_section();

		/* Photo count chip -------------------------------------------------- */
		$chip = $c . ' .shelfgrid-deck__count';
		$this->fx_section( 'section_count_style', 'Photo Count', [ 'show_count' ] );
		$this->fx_slider( 'count_left', 'Left', [ $chip => 'left: {{SIZE}}{{UNIT}};' ], 12, 40 );
		$this->fx_slider( 'count_bottom', 'Bottom', [ $chip => 'bottom: {{SIZE}}{{UNIT}};' ], 12, 40 );
		$this->add_part_typography( 'count_typo', $chip, [ 'font_size' => [ 'default' => self::px( 11 ) ], 'font_weight' => [ 'default' => '700' ], 'letter_spacing' => [ 'default' => [ 'size' => 0.02, 'unit' => 'em' ] ] ] );
		$this->fx_color( 'count_color', 'Text', [ $chip => 'color: {{VALUE}};' ], self::INK );
		$this->fx_color( 'count_bg', 'Background', [ $chip => 'background: {{VALUE}};' ], 'rgba(255, 255, 255, .92)' );
		$this->fx_shadow( 'count_shadow', 'Shadow', $chip, [ 'soft' => [ 'Soft', '0 4px 12px -6px rgba(20, 22, 43, .4)' ], 'none' => [ 'None', 'none' ] ], 'soft' );
		$this->fx_dims( 'count_padding', 'Padding', $chip, 'padding', [ 5, 10, 5, 10 ], [ 'separator' => 'before' ] );
		$this->fx_slider( 'count_radius', 'Radius', [ $chip => 'border-radius: {{SIZE}}{{UNIT}};' ], 999, 999, [ 'range' => [ 'px' => [ 'min' => 0, 'max' => 40 ] ] ] );
		$this->fx_slider( 'count_gap', 'Icon Gap', [ $chip => 'gap: {{SIZE}}{{UNIT}};' ], 6, 20 );
		$this->fx_slider( 'count_icon', 'Icon Size', [ $chip . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 13, 24 );
		$this->end_controls_section();

		/* Badges ------------------------------------------------------------ */
		$this->fx_badge_controls(
			$c,
			[
				'top'     => 12,
				'left'    => 12,
				'gap'     => 6,
				'typo'    => [ 'font_size' => [ 'default' => self::px( 11 ) ], 'font_weight' => [ 'default' => '700' ], 'line_height' => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ], 'letter_spacing' => [ 'default' => [ 'size' => 0.02, 'unit' => 'em' ] ], 'text_transform' => [ 'default' => 'uppercase' ] ],
				'color'   => '#ffffff',
				'sale_bg' => self::ACCENT,
				'hot_bg'  => '#ff5a36',
				'new_bg'  => '#111111',
			]
		);

		/* Icons ------------------------------------------------------------- */
		$this->fx_icon_controls(
			$c,
			[
				'wrap'        => 'shelfgrid-deck__icons shelfgrid-d-flex',
				'top'         => 12,
				'right'       => 12,
				'gap'         => 8,
				'size'        => 38,
				'color'       => self::INK,
				'bg'          => '#ffffff',
				'color_hover' => self::ACCENT,
				'bg_hover'    => '#ffffff',
				'shadow'      => '0 6px 16px -8px rgba(20, 22, 43, .45)',
				'wish'        => '#e5484d',
			]
		);

		/* Text area ---------------------------------------------------------- */
		$body = $c . ' .shelfgrid-deck__body';
		$this->fx_section( 'section_body_style', 'Text Area' );
		$this->fx_dims( 'body_padding', 'Padding', $body, 'padding', [ 26, 14, 0, 14 ] );
		$this->fx_slider( 'body_gap', 'Space Between Lines', [ $body => 'gap: {{SIZE}}{{UNIT}};' ], 8, 30, [ 'responsive' => true ] );
		$this->add_control( 'meta_gap', [
			'label'       => 'Rating Row Gap',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'     => self::px( 10 ),
			'description' => 'Between the rating and the colour dots (6px when they wrap).',
			'selectors'   => [ $c . ' .shelfgrid-deck__meta' => 'gap: 6px {{SIZE}}{{UNIT}};' ],
		] );
		$this->fx_slider( 'foot_gap', 'Price Row Gap', [ $c . ' .shelfgrid-deck__foot' => 'gap: {{SIZE}}{{UNIT}};' ], 10, 30 );
		$this->fx_slider( 'foot_space', 'Space Above Price Row', [ $c . ' .shelfgrid-deck__foot' => 'padding-top: {{SIZE}}{{UNIT}};' ], 6, 30 );
		$this->end_controls_section();

		/* Title ------------------------------------------------------------- */
		$this->fx_title_controls(
			$c,
			[
				'typo'  => [ 'font_size' => [ 'default' => self::px( 18 ) ], 'font_weight' => [ 'default' => '700' ], 'line_height' => [ 'default' => [ 'size' => 1.25, 'unit' => 'em' ] ], 'letter_spacing' => [ 'default' => [ 'size' => -0.01, 'unit' => 'em' ] ] ],
				'color' => self::INK,
				'hover' => self::ACCENT,
			]
		);

		/* Rating ------------------------------------------------------------ */
		$this->fx_rating_controls(
			$c,
			[
				'typo'  => [ 'font_size' => [ 'default' => self::px( 13 ) ] ],
				'color' => self::MUTED,
				'star'  => '#f5b301',
				'score' => self::INK,
			]
		);

		/* Colour swatches --------------------------------------------------- */
		$this->fx_swatch_controls(
			$c,
			[
				'size'     => 14,
				'ring_tpl' => 'inset 0 0 0 1px {{VALUE}}, 0 0 0 2px transparent',
				'ring'     => 'rgba(0, 0, 0, .12)',
				'more'     => self::MUTED,
			]
		);

		/* Price ------------------------------------------------------------- */
		$this->fx_price_controls(
			$c,
			[
				'typo'  => [ 'font_size' => [ 'default' => self::px( 18 ) ], 'font_weight' => [ 'default' => '800' ], 'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ] ],
				'color' => self::INK,
				'sale'  => self::INK,
				'old'   => self::MUTED,
			]
		);

		/* Add to Cart ------------------------------------------------------- */
		$this->fx_cart_controls(
			$c,
			[
				'selector'    => '.shelfgrid-kc__cart--pill',
				'typo'        => [ 'font_size' => [ 'default' => self::px( 13 ) ], 'font_weight' => [ 'default' => '700' ], 'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ] ],
				'color'       => '#ffffff',
				'bg'          => self::INK,
				'color_hover' => '#ffffff',
				'bg_hover'    => self::ACCENT,
				'height'      => 40,
				'padding'     => [ 0, 16, 0, 16 ],
				'radius'      => 999,
				'gap'         => 7,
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

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$s['show_second_image'] = '';
		$icons   = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s );
		$gallery = array_slice( array_map( 'intval', $product->get_gallery_image_ids() ), 0, 2 );

		$sheets = '';
		for ( $i = 0; $i < 2; $i++ ) {
			$img     = isset( $gallery[ $i ] ) ? wp_get_attachment_image( $gallery[ $i ], $s['image_size'], false, [ 'alt' => '', 'loading' => 'lazy' ] ) : '';
			$sheets .= '<span class="shelfgrid-deck__sheet shelfgrid-deck__sheet--' . ( $i + 1 ) . ( $img ? ' has-photo' : '' ) . '" aria-hidden="true">' . $img . '</span>';
		}

		$count = 1 + count( $product->get_gallery_image_ids() );
		$chip  = 'yes' === ( $s['show_count'] ?? 'yes' ) && $count > 1
			/* translators: %d: number of product photos. */
			? '<span class="shelfgrid-deck__count shelfgrid-d-inline-flex">' . self::CAMERA . esc_html( sprintf( _n( '%d photo', '%d photos', $count, 'shelfgrid' ), $count ) ) . '</span>'
			: '';

		return $this->kit_card_open( $product, 'shelfgrid-deck' )
			. '<div class="shelfgrid-deck__stack">'
				. $sheets
				. '<div class="shelfgrid-deck__top">'
					. $this->kit_media_html( $product, $s )
					. $this->kit_badges_html( $product, $s )
					. $chip
					. ( $icons ? '<div class="shelfgrid-deck__icons shelfgrid-d-flex">' . $icons . '</div>' : '' )
				. '</div>'
			. '</div>'
			. '<div class="shelfgrid-deck__body shelfgrid-d-flex">'
				. $this->kit_title_html( $product )
				. '<div class="shelfgrid-deck__meta shelfgrid-d-flex">' . $this->kit_rating_html( $product, $s ) . $this->kit_swatches_html( $product, $s ) . '</div>'
				. '<div class="shelfgrid-deck__foot shelfgrid-d-flex">' . $this->kit_price_html( $product ) . $this->kit_cart_html( $product, $s, 'pill' ) . '</div>'
			. '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Deck_Block() );
	}
);
