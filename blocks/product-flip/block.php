<?php
/**
 * Product Flip block: a two-sided card. The front is the product on a soft panel with its name
 * and price on a white strip; on hover (mouse or pen) the card turns over in 3D to a dark back
 * with the category, rating, short description, colour swatches, price and every action. Touch
 * screens and keyboards turn it with the round turn button (assets/js/card-kit.js); tabbing
 * into the back turns it too. Visitors who ask for reduced motion get a cross-fade instead of
 * the turn. Grid or carousel. Built on the Product_Card_Kit trait.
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

class Product_Flip_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;
	use \SHELFGRID\Kit_Fx_Controls;

	const STYLE = 'shelfgrid-product-flip';

	const TURN = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 12a9 9 0 1 1-3-6.7"/><path d="M21 3v6h-6"/></svg>';

	/** Font family every part's Typography defaults to (the titles use HEADING). */
	const PART_FONT = 'Inter';

	/** Face of the product names. */
	const HEADING = 'Sora';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-flip';

	/** Colours of the default look: front text, accent, muted text, card, back and back text. */
	const INK      = '#15171c';
	const ACCENT   = '#ff6a3d';
	const MUTED    = '#7a7f8c';
	const CARD     = '#ffffff';
	const BACK     = '#15171c';
	const BACK_INK = '#f5f3ee';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-flip/product-flip.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-flip';
	}

	public function get_title() {
		return 'Product Flip (ShelfGrid)';
	}

	public function get_icon() {
		return 'update';
	}

	public function get_keywords() {
		return [ 'product', 'card', 'flip', '3d', 'back', 'details', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		// No Heading section: put a Heading / Button block next to it.
		// Products popover (the query + the category filter switch), then Image Size below it.
		$this->register_query_controls(
			8,
			'latest',
			function () {
				$this->add_query_filter_controls();
			},
			function () {
				$this->add_kit_image_controls( '4/5', 'contain', [ 'size' ] );
			}
		);

		$this->register_kit_card_controls(
			[ 'show_badges', 'show_category', 'show_rating', 'show_excerpt', 'show_swatches', 'show_wishlist', 'show_quickview', 'show_cart' ],
			[],
			function () {
				$this->add_control( 'turn_label', [
					'label'       => 'Turn Button Label',
					'type'        => Controls::TEXT,
					'default'     => 'Details',
					'separator'   => 'before',
					'description' => 'Screen reader label of the round turn button (front). The back button reads "Back".',
				] );
			}
		);
		// The front shows one photo: the hover is the turn, so the second-image fade isn't used.
		$this->controls['show_second_image']['type']    = Controls::HIDDEN;
		$this->controls['show_second_image']['default'] = '';
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, the turn, hidden ratio).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 4, 2, 1 ], [ 24, 16 ] );
		$this->add_general_style_controls();
		$this->add_kit_image_controls( '4/5', 'contain', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per card part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		$this->register_kit_paging_style_controls();
		$this->register_slider_style_controls(
			function () {
				$this->add_arrow_top_control( 42 );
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
	 * Style tab, by card part. Every size, colour and spacing of both faces is a control default
	 * here; product-flip.css keeps behaviour and structure only (the 3D turn, the stacked faces,
	 * the reduced-motion cross-fade). Selectors start with {{WRAPPER}} .shelfgrid-flip, so they
	 * outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** The turn and the faces' shape, inside General after Gap. */
	protected function add_general_style_controls() {
		$c = self::C;
		$this->add_control( 'turn_heading', [ 'label' => 'Card', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'flip_speed', [
			'label'     => 'Turn Speed (ms)',
			'type'      => Controls::NUMBER,
			'inline'    => true,
			'default'   => 700,
			'min'       => 200,
			'max'       => 2000,
			'step'      => 50,
			'selectors' => [ $c . ' .shelfgrid-flip__inner' => 'transition: transform {{VALUE}}ms cubic-bezier(.2, .75, .2, 1);' ],
		] );
		$this->add_control( 'flip_perspective', [
			'label'       => 'Perspective',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 400, 'max' => 4000, 'step' => 100 ] ],
			'default'     => self::px( 1600 ),
			'description' => 'Smaller is a deeper 3D turn.',
			'selectors'   => [ $c => 'perspective: {{SIZE}}{{UNIT}};' ],
		] );
		$this->fx_slider( 'face_radius', 'Radius', [ $c . ' .shelfgrid-flip__face' => 'border-radius: {{SIZE}}{{UNIT}};' ], 20, 48, [ 'responsive' => true ] );
	}

	protected function register_part_style_controls() {
		$c     = self::C;
		$front = $c . ' .shelfgrid-flip__front';
		$back  = $c . ' .shelfgrid-flip__back';

		/* Front ------------------------------------------------------------- */
		$this->fx_section( 'section_front_style', 'Front' );
		$this->fx_color( 'front_bg', 'Background', [ $front => 'background: {{VALUE}};' ], self::CARD );
		$this->fx_color( 'front_ink', 'Text', [ $front => 'color: {{VALUE}};' ], self::INK );
		$this->fx_shadow( 'front_shadow', 'Shadow', $front, [ 'soft' => [ 'Soft', '0 1px 2px rgba(21, 23, 28, .06), 0 14px 34px -22px rgba(21, 23, 28, .35)' ], 'none' => [ 'None', 'none' ] ], 'soft' );
		$this->fx_dims( 'front_padding', 'Padding', $front, 'padding', [ 10, 10, 10, 10 ], [ 'separator' => 'before' ] );
		$this->fx_dims( 'strip_padding', 'Name Strip Padding', $c . ' .shelfgrid-flip__strip', 'padding', [ 14, 6, 6, 8 ] );
		$this->fx_slider( 'strip_gap', 'Name Strip Gap', [ $c . ' .shelfgrid-flip__strip' => 'gap: {{SIZE}}{{UNIT}};' ], 12, 30 );
		$this->fx_slider( 'name_gap', 'Title to Price', [ $c . ' .shelfgrid-flip__name' => 'gap: {{SIZE}}{{UNIT}};' ], 4, 20 );
		$this->end_controls_section();

		/* Back ------------------------------------------------------------- */
		$this->fx_section( 'section_back_style', 'Back of the Card' );
		$this->fx_color( 'back_bg', 'Background', [ $back => 'background: {{VALUE}};' ], self::BACK );
		$this->fx_color( 'back_ink', 'Text', [ $back => 'color: {{VALUE}};' ], self::BACK_INK );
		$this->fx_color( 'back_glow', 'Corner Glow', [ $back . '::before' => 'background: radial-gradient(circle, {{VALUE}}, transparent 70%);' ], 'color-mix(in srgb, ' . self::ACCENT . ' 45%, transparent)' );
		$this->fx_shadow( 'back_shadow', 'Shadow', $back, [ 'deep' => [ 'Deep', '0 22px 44px -24px rgba(21, 23, 28, .55)' ], 'none' => [ 'None', 'none' ] ], 'deep' );
		$this->fx_dims( 'back_padding', 'Padding', $back, 'padding', [ 20, 20, 18, 20 ], [ 'separator' => 'before' ] );
		$this->fx_slider( 'back_gap', 'Space Between Lines', [ $back => 'gap: {{SIZE}}{{UNIT}};' ], 10, 30, [ 'responsive' => true ] );
		$this->fx_slider( 'back_top_gap', 'Top Row Gap', [ $c . ' .shelfgrid-flip__top' => 'gap: {{SIZE}}{{UNIT}};' ], 10, 30 );
		$foot = $c . ' .shelfgrid-flip__foot';
		$this->add_control( 'foot_heading', [ 'label' => 'Footer Row', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->fx_slider( 'foot_gap', 'Gap', [ $foot => 'gap: {{SIZE}}{{UNIT}};' ], 10, 30 );
		$this->fx_slider( 'foot_space', 'Space Above', [ $foot => 'padding-top: {{SIZE}}{{UNIT}};' ], 12, 40 );
		$this->fx_slider( 'foot_line_width', 'Line Width', [ $foot => 'border-top-style: solid; border-top-width: {{SIZE}}{{UNIT}};' ], 1, 4 );
		$this->fx_color( 'foot_line_color', 'Line Colour', [ $foot => 'border-top-color: {{VALUE}};' ], 'color-mix(in srgb, ' . self::BACK_INK . ' 14%, transparent)' );
		$this->fx_slider( 'actions_gap', 'Buttons Gap', [ $c . ' .shelfgrid-flip__actions' => 'gap: {{SIZE}}{{UNIT}};' ], 8, 30 );
		$this->end_controls_section();

		/* Image ------------------------------------------------------------- */
		$media = $c . ' .shelfgrid-kc__media';
		$panel = $c . ' .shelfgrid-flip__photo';
		$this->fx_section( 'section_image_style', 'Image' );
		$this->fx_image_size_controls( $media, '4:5', 'contain' );
		$this->fx_color(
			'image_bg',
			'Background',
			[
				$panel => 'background: {{VALUE}};',
				$media => 'background-color: {{VALUE}};',
			],
			'#f2efe9'
		);
		$this->fx_slider(
			'image_radius',
			'Radius',
			[
				$panel => 'border-radius: {{SIZE}}{{UNIT}};',
				$media => 'border-radius: {{SIZE}}{{UNIT}};',
			],
			16,
			48
		);
		$this->fx_slider( 'image_inset', 'Image Padding', [ $media . ' img' => 'padding: {{SIZE}}{{UNIT}};' ], [ 'size' => 8, 'unit' => '%' ], 30, [ 'size_units' => [ '%', 'px' ], 'range' => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 60 ] ] ] );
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
				'new_bg'  => '#111111',
			]
		);

		/* Turn button ------------------------------------------------------- */
		$turn  = $c . ' .shelfgrid-flip__turn';
		$fturn = $front . ' .shelfgrid-flip__turn';
		$bturn = $back . ' .shelfgrid-flip__turn';
		$this->fx_section( 'section_turn_style', 'Turn Button' );
		$this->fx_slider( 'turn_size', 'Size', [ $turn => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 38, 56, [ 'responsive' => true, 'range' => [ 'px' => [ 'min' => 24, 'max' => 56 ] ] ] );
		$this->fx_slider( 'turn_icon', 'Icon Size', [ $turn . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 17, 28 );
		$this->fx_tabs(
			'turn',
			function () use ( $fturn, $bturn ) {
				$this->fx_color( 'turn_color', 'Front Icon', [ $fturn => 'color: {{VALUE}};' ], self::CARD );
				$this->fx_color( 'turn_bg', 'Front Background', [ $fturn => 'background: {{VALUE}};' ], self::INK );
				$this->fx_color( 'turn_back_color', 'Back Icon', [ $bturn => 'color: {{VALUE}};' ], self::BACK_INK );
				$this->fx_color( 'turn_back_bg', 'Back Background', [ $bturn => 'background: {{VALUE}};' ], 'color-mix(in srgb, ' . self::BACK_INK . ' 14%, transparent)' );
			},
			function () use ( $fturn, $bturn ) {
				$on = $fturn . ':hover, ' . $fturn . ':focus, ' . $bturn . ':hover, ' . $bturn . ':focus';
				$this->fx_color( 'turn_color_hover', 'Icon', [ $on => 'color: {{VALUE}};' ], '#ffffff' );
				$this->fx_color( 'turn_bg_hover', 'Background', [ $on => 'background: {{VALUE}};' ], self::ACCENT );
			}
		);
		$this->end_controls_section();

		/* Category (back) --------------------------------------------------- */
		$this->fx_category_controls(
			$c,
			[
				'typo'  => [ 'font_size' => [ 'default' => self::px( 11 ) ], 'font_weight' => [ 'default' => '600' ], 'letter_spacing' => [ 'default' => [ 'size' => 0.16, 'unit' => 'em' ] ], 'text_transform' => [ 'default' => 'uppercase' ] ],
				'color' => 'color-mix(in srgb, ' . self::BACK_INK . ' 60%, transparent)',
				'hover' => self::ACCENT,
			]
		);

		/* Title (both faces) ------------------------------------------------ */
		$this->fx_title_controls(
			$c,
			[
				'typo'           => [ 'font_family' => [ 'default' => self::HEADING ], 'font_size' => [ 'default' => self::px( 16 ) ], 'font_weight' => [ 'default' => '600' ], 'line_height' => [ 'default' => [ 'size' => 1.25, 'unit' => 'em' ] ], 'letter_spacing' => [ 'default' => [ 'size' => -0.01, 'unit' => 'em' ] ] ],
				'color'          => self::INK,
				'hover'          => self::ACCENT,
				'extra'          => function ( $t ) use ( $back ) {
					$bt = $back . ' .shelfgrid-kc__title';
					$this->add_control( 'back_title_heading', [ 'label' => 'On the Back', 'type' => Controls::HEADING, 'separator' => 'before' ] );
					$this->fx_slider( 'back_title_size', 'Size', [ $bt => 'font-size: {{SIZE}}{{UNIT}};' ], 21, 48, [ 'responsive' => true ] );
					$this->add_control( 'back_title_lh', [
						'label'     => 'Line Height',
						'type'      => Controls::SLIDER,
						'range'     => [ 'px' => [ 'min' => 0.8, 'max' => 2, 'step' => 0.05 ] ],
						'default'   => [ 'size' => 1.2, 'unit' => 'px' ],
						'selectors' => [ $bt => 'line-height: {{SIZE}};' ],
					] );
					$this->fx_color( 'back_title_color', 'Color', [ $bt . ', ' . $bt . ' a' => 'color: {{VALUE}};' ], self::BACK_INK );
				},
			]
		);

		/* Rating (back, stars) ---------------------------------------------- */
		$this->fx_rating_controls(
			$c,
			[
				'typo'  => [ 'font_size' => [ 'default' => self::px( 13 ) ] ],
				'color' => 'color-mix(in srgb, ' . self::BACK_INK . ' 60%, transparent)',
				'star'  => self::ACCENT,
				'off'   => 'color-mix(in srgb, ' . self::MUTED . ' 40%, transparent)',
				'score' => self::BACK_INK,
			]
		);

		/* Short description (back) ------------------------------------------ */
		$ex = $c . ' .shelfgrid-kc__excerpt';
		$this->fx_section( 'section_excerpt_style', 'Short Description', [ 'show_excerpt' ] );
		$this->add_part_typography( 'excerpt_typo', $ex, [ 'font_size' => [ 'default' => self::px( 13.5 ) ], 'line_height' => [ 'default' => [ 'size' => 1.55, 'unit' => 'em' ] ] ] );
		$this->fx_color( 'excerpt_color', 'Color', [ $ex => 'color: {{VALUE}};' ], 'color-mix(in srgb, ' . self::BACK_INK . ' 78%, transparent)' );
		$this->end_controls_section();

		/* Colour swatches (back) -------------------------------------------- */
		$this->fx_swatch_controls(
			$c,
			[
				'size'     => 14,
				'ring_tpl' => '0 0 0 2px {{back_bg.VALUE}}, 0 0 0 3px {{VALUE}}',
				'ring'     => 'color-mix(in srgb, ' . self::BACK_INK . ' 30%, transparent)',
				'more'     => self::MUTED,
			]
		);

		/* Price (front strip and back) -------------------------------------- */
		$this->fx_price_controls(
			$c,
			[
				'typo'  => [ 'font_size' => [ 'default' => self::px( 15 ) ], 'font_weight' => [ 'default' => '700' ], 'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ] ],
				'color' => self::INK,
				'sale'  => 'inherit',
				'old'   => self::MUTED,
				'extra' => function ( $p ) use ( $back ) {
					$bp = $back . ' .shelfgrid-kc__price';
					$this->add_control( 'back_price_heading', [ 'label' => 'On the Back', 'type' => Controls::HEADING, 'separator' => 'before' ] );
					$this->fx_slider( 'back_price_size', 'Size', [ $bp => 'font-size: {{SIZE}}{{UNIT}};' ], 18, 40 );
					$this->fx_color( 'back_price_color', 'Color', [ $bp => 'color: {{VALUE}};' ], self::BACK_INK );
				},
			]
		);

		/* Icons (back: wishlist / quick view) ------------------------------- */
		$icon = $back . ' .shelfgrid-flip__actions .shelfgrid-kc__icon';
		$this->fx_section( 'section_icons_style', 'Icons', [ 'show_wishlist', 'show_quickview' ] );
		$this->fx_slider( 'icon_size', 'Size', [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 38, 56, [ 'responsive' => true, 'range' => [ 'px' => [ 'min' => 24, 'max' => 56 ] ] ] );
		$this->fx_slider( 'icon_glyph_size', 'Icon Size', [ $icon . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 18, 28 );
		$this->fx_tabs(
			'icon',
			function () use ( $icon ) {
				$this->fx_color( 'icon_color', 'Icon', [ $icon => 'color: {{VALUE}};' ], self::BACK_INK );
				$this->fx_color( 'icon_bg', 'Background', [ $icon => 'background: {{VALUE}};' ], 'color-mix(in srgb, ' . self::BACK_INK . ' 12%, transparent)' );
			},
			function () use ( $icon ) {
				$on = $icon . ':hover, ' . $icon . ':focus';
				$this->fx_color( 'icon_color_hover', 'Icon', [ $on => 'color: {{VALUE}};' ], self::ACCENT );
				$this->fx_color( 'icon_bg_hover', 'Background', [ $on => 'background: {{VALUE}};' ], 'color-mix(in srgb, ' . self::BACK_INK . ' 22%, transparent)' );
			}
		);
		$this->fx_color( 'icon_wish_active', 'Wishlisted Heart', [ $back . ' .shelfgrid-kc__wish.is-active' => 'color: {{VALUE}};' ], self::ACCENT, [ 'separator' => 'before', 'condition' => [ 'show_wishlist' => 'yes' ] ] );
		$tip = $c . ' .shelfgrid-kc__icon[data-tip]::after';
		$this->fx_color( 'tip_bg', 'Tooltip Background', [ $tip => 'background: {{VALUE}};' ], '#111111', [ 'separator' => 'before' ] );
		$this->fx_color( 'tip_color', 'Tooltip Text', [ $tip => 'color: {{VALUE}};' ], '#ffffff' );
		$this->add_part_typography( 'tip_typo', $tip );
		$this->end_controls_section();

		/* Add to Cart (back) ------------------------------------------------ */
		$this->fx_cart_controls(
			$c,
			[
				'selector'    => '.shelfgrid-kc__cart--pill',
				'typo'        => [ 'font_size' => [ 'default' => self::px( 13 ) ], 'font_weight' => [ 'default' => '700' ], 'line_height' => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ] ],
				'color'       => '#ffffff',
				'bg'          => self::ACCENT,
				'color_hover' => self::BACK,
				'bg_hover'    => self::BACK_INK,
				'height'      => 38,
				'padding'     => [ 0, 15, 0, 15 ],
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

	/** @return string Round turn button (escaped). */
	private function turn_button( array $s, $back ) {
		$label = $back ? __( 'Back', 'shelfgrid' ) : ( '' !== $s['turn_label'] ? $s['turn_label'] : __( 'Details', 'shelfgrid' ) );
		return '<button type="button" class="shelfgrid-kc__icon shelfgrid-flip__turn" aria-pressed="false" aria-label="' . esc_attr( $label ) . '" data-tip="' . esc_attr( $label ) . '">' . self::TURN . '</button>';
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$s['show_second_image'] = '';
		$icons = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s );
		$title = $this->kit_title_html( $product );

		$front = '<div class="shelfgrid-flip__face shelfgrid-d-flex shelfgrid-flip__front">'
			. '<div class="shelfgrid-flip__photo shelfgrid-d-flex">' . $this->kit_media_html( $product, $s ) . $this->kit_badges_html( $product, $s ) . '</div>'
			. '<div class="shelfgrid-flip__strip shelfgrid-d-flex">'
				. '<div class="shelfgrid-flip__name shelfgrid-d-flex">' . $title . $this->kit_price_html( $product ) . '</div>'
				. $this->turn_button( $s, false )
			. '</div>'
		. '</div>';

		$back = '<div class="shelfgrid-flip__face shelfgrid-d-flex shelfgrid-flip__back">'
			. '<div class="shelfgrid-flip__top shelfgrid-d-flex">' . $this->kit_category_html( $product, $s ) . $this->turn_button( $s, true ) . '</div>'
			. $title
			. $this->kit_rating_html( $product, $s, 'stars' )
			. $this->kit_excerpt_html( $product, $s )
			. $this->kit_swatches_html( $product, $s )
			. '<div class="shelfgrid-flip__foot shelfgrid-d-flex">'
				. $this->kit_price_html( $product )
				. '<div class="shelfgrid-flip__actions shelfgrid-d-flex">' . $icons . $this->kit_cart_html( $product, $s, 'pill' ) . '</div>'
			. '</div>'
		. '</div>';

		return $this->kit_card_open( $product, 'shelfgrid-flip' )
			. '<div class="shelfgrid-flip__inner shelfgrid-d-grid">' . $front . $back . '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Flip_Block() );
	}
);
