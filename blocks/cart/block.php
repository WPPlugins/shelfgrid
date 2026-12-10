<?php
/**
 * Cart blocks: the parts a Cart Design (ShelfGrid → Cart Designs) is built from, plus the Cart
 * Design block that puts a design on the cart page. Every part renders from the Cart_Data
 * snapshot (live cart on the page, a sample or empty cart in the editor).
 *
 *   shelfgrid/woo-cart-design        the cart page block: renders the active design (or a chosen one)
 *   shelfgrid/woo-cart-steps         Cart → Checkout → Confirmation progress
 *   shelfgrid/woo-cart-items         line items: photo, options, unit price, −/+ stepper, total, remove
 *   shelfgrid/woo-cart-summary       order summary: subtotal, coupons, shipping options, total, checkout
 *   shelfgrid/woo-cart-coupon        promo code form (a "Have a promo code?" link, or open)
 *   shelfgrid/woo-cart-shipping-bar  progress toward free shipping
 *   shelfgrid/woo-cart-cross-sells   cross-sells (or a fallback list) with add / quick view
 *   shelfgrid/woo-cart-trust         guarantees row (secure checkout, returns, delivery …)
 *   shelfgrid/woo-cart-empty         empty-cart state with products to start from
 *
 * Research applied (Salesforce/Baymard-style cart guidance): summary and checkout button together,
 * the button the strongest control (full width, sticky bar on phones); quantities change in place
 * with no "Update cart" button; remove sits beside each item, with Undo; the coupon field hides
 * behind a link by default; shipping cost and options shown in the cart; free-shipping progress
 * next to suggestions that would close the gap; trust cues by the button; no fake urgency.
 *
 * Interactivity: assets/js/cart.js (Cart_Designs::ajax). Without JS the forms and links use
 * WooCommerce's own cart handlers.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\Block_Base;
use SHELFGRID\Cart_Data;
use SHELFGRID\Cart_Designs;
use SHELFGRID\Quick_View;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class Cart_Part_Block extends Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	/** Colours of the default look: text, secondary text, lines, card, photo background, sale. */
	const INK   = '#111827';
	const MUTED = '#6b7280';
	const LINE  = '#e5e7eb';
	const CARD  = '#fff';
	const THUMB = '#f3f4f6';
	const SALE  = '#dc2626';

	/** @var string Default of the "Show" control: filled | empty | always ('' = no control). */
	protected $show_default = 'filled';

	const ICONS = [
		'lock'    => '<path d="M6 11h12v9H6z"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
		'truck'   => '<path d="M3 6h11v10H3zM14 9h4l3 3v4h-7z"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
		'shield'  => '<path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6z"/><path d="m9 12 2 2 4-4"/>',
		'return'  => '<path d="M4 9h11a5 5 0 0 1 0 10H8"/><path d="m8 5-4 4 4 4"/>',
		'support' => '<path d="M4 13v-1a8 8 0 0 1 16 0v1"/><path d="M4 13h3v5H4zM17 13h3v5h-3z"/><path d="M20 18a3 3 0 0 1-3 3h-3"/>',
		'gift'    => '<path d="M4 10h16v10H4zM3 7h18v3H3zM12 7v13"/><path d="M12 7c-2 0-4-1-4-2.5S10 3 12 7zM12 7c2 0 4-1 4-2.5S14 3 12 7z"/>',
		'check'   => '<path d="m5 12 4 4 10-10"/>',
		'bag'     => '<path d="M5 8h14l-1 12H6z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
		'trash'   => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
		'x'       => '<path d="M6 6l12 12M18 6 6 18"/>',
		'back'    => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
		'tag'     => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.3"/>',
		'eye'     => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
		'plus'    => '<path d="M12 5v14M5 12h14"/>',
		'minus'   => '<path d="M5 12h14"/>',
		'copy'    => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/>',
	];

	public static function icon( $name, $class = '' ) {
		return '<svg class="shelfgrid-ico shelfgrid-d-inline-block' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ( self::ICONS[ $name ] ?? '' ) . '</svg>';
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ Cart_Designs::STYLE ] );
	}

	public function get_category() {
		return 'shelfgrid-woo-cart';
	}

	public function get_keywords() {
		return [ 'cart', 'basket', 'woocommerce', 'checkout', 'shelfgrid' ];
	}

	abstract protected function register_part_controls();

	/** @return string Markup (escaped). */
	abstract protected function render_part( array $data, array $s );

	protected function register_controls() {
		$this->register_part_controls();
		if ( $this->show_default ) {
			$this->start_controls_section( 'section_display', [ 'label' => 'Display' ] );
			$this->add_control( 'show_when', [
				'label'   => 'Show',
				'type'    => Controls::SELECT,
				'default' => $this->show_default,
				'options' => [ 'filled' => 'When the cart has items', 'empty' => 'When the cart is empty', 'always' => 'Always' ],
			] );
			$this->end_controls_section();
		}
	}

	protected function render( $content = '' ) {
		$data = Cart_Data::get();
		$when = $this->show_default ? ( $this->settings['show_when'] ?? $this->show_default ) : 'always';
		if ( ( 'filled' === $when && $data['empty'] ) || ( 'empty' === $when && ! $data['empty'] ) ) {
			if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) {
				echo '<p class="shelfgrid-cart-hidden-note">' . esc_html( sprintf( '%s — shown %s.', $this->get_title(), 'empty' === $when ? 'when the cart is empty' : 'when the cart has items' ) ) . '</p>';
			}
			return;
		}
		echo $this->render_part( $data, $this->settings ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in render_part().
	}

	/* ---- Style tab helpers. Every look is a control default (cart-blocks.css keeps behaviour and
	 * structure only). Interactive parts list :hover and :focus too, because themes style
	 * button:hover / [type=button]:hover after the block CSS. ---- */

	/** @return string "$sel, $sel:hover, $sel:focus" for each selector. */
	protected static function states( ...$sels ) {
		$out = [];
		foreach ( $sels as $s ) {
			array_push( $out, $s, $s . ':hover', $s . ':focus' );
		}
		return implode( ', ', $out );
	}

	/** Style tab section; $fn registers its controls. */
	protected function style_section( $id, $label, callable $fn, array $condition = [] ) {
		$this->start_controls_section( $id, [ 'label' => $label, 'tab' => Controls::TAB_STYLE ] + ( $condition ? [ 'condition' => $condition ] : [] ) );
		$fn();
		$this->end_controls_section();
	}

	/** Normal / Hover … tabs: [ key => [ label, fn ] ]. */
	protected function state_tabs( $id, array $tabs ) {
		$this->start_controls_tabs( $id );
		foreach ( $tabs as $key => list( $label, $fn ) ) {
			$this->start_controls_tab( $id . '_' . $key, [ 'label' => $label ] );
			$fn();
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
	}

	/**
	 * Colour control. $map: selector => property (or list of properties), or a template with {{VALUE}}.
	 */
	protected function color( $id, $label, $default, array $map, array $extra = [] ) {
		$selectors = [];
		foreach ( $map as $sel => $props ) {
			$selectors[ $sel ] = is_string( $props ) && false !== strpos( $props, '{{' )
				? $props
				: implode( ' ', array_map( static fn( $p ) => $p . ': {{VALUE}};', (array) $props ) );
		}
		$this->add_control( $id, $extra + [ 'label' => $label, 'type' => Controls::COLOR, 'default' => $default, 'selectors' => $selectors ] );
	}

	/**
	 * Slider. $default: number (px), [ size, unit ] array or null (empty). $extra may hold
	 * 'responsive' => true, tablet_default / mobile_default (numbers are px), size_units, range …
	 */
	protected function size( $id, $label, $default, array $selectors, array $extra = [] ) {
		$responsive = ! empty( $extra['responsive'] );
		unset( $extra['responsive'] );
		foreach ( [ 'tablet_default', 'mobile_default' ] as $k ) {
			if ( isset( $extra[ $k ] ) && ! is_array( $extra[ $k ] ) ) {
				$extra[ $k ] = self::px( $extra[ $k ] );
			}
		}
		$num  = is_array( $default ) ? (float) ( is_numeric( $default['size'] ?? '' ) ? $default['size'] : 0 ) : (float) $default;
		$args = $extra + [
			'label'      => $label,
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => max( 100, $num * 2 ) ], '%' => [ 'min' => 0, 'max' => 100 ], 'em' => [ 'min' => 0, 'max' => 5, 'step' => 0.05 ] ],
			'default'    => is_array( $default ) ? $default : ( null === $default ? [] : self::px( $default ) ),
			'selectors'  => $selectors,
		];
		if ( $responsive ) {
			$this->add_responsive_control( $id, $args );
		} else {
			$this->add_control( $id, $args );
		}
	}

	/** Unitless slider (opacity, scale): writes {{SIZE}} without a unit. */
	protected function number_slider( $id, $label, $default, $min, $max, $step, array $selectors, array $extra = [] ) {
		$this->add_control( $id, $extra + [
			'label'      => $label,
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => $min, 'max' => $max, 'step' => $step ] ],
			'default'    => [ 'size' => $default, 'unit' => 'px' ],
			'selectors'  => $selectors,
		] );
	}

	/** Responsive four-side control ($prop padding | margin). $extra may hold tablet_default / mobile_default. */
	protected function sides( $id, $label, array $default, $selector, $prop = 'padding', array $extra = [], $suffix = '' ) {
		$this->add_responsive_control( $id, $extra + [
			'label'      => $label,
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => $default,
			'selectors'  => [ $selector => $prop . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}' . $suffix . ';' ],
		] );
	}

	/** Typography group: size (px number or [size, unit]), weight, line height (em), plus other field defaults. */
	protected function typo( $name, $selector, $size, $weight = '', $line = null, array $more = [] ) {
		$fields = [];
		if ( null !== $size ) {
			$fields['font_size'] = [ 'default' => is_array( $size ) ? $size : self::px( $size ) ];
		}
		if ( '' !== $weight ) {
			$fields['font_weight'] = [ 'default' => (string) $weight ];
		}
		if ( null !== $line ) {
			$fields['line_height'] = [ 'default' => [ 'size' => $line, 'unit' => 'em' ] ];
		}
		$this->add_part_typography( $name, $selector, $more + $fields );
	}

	/** Shadow presets: Soft (the design's own shadow) or None. */
	protected function shadow( $id, $label, $css, $selector ) {
		$this->add_control( $id, [
			'label'                => $label,
			'type'                 => Controls::SELECT,
			'default'              => 'soft',
			'options'              => [ 'soft' => 'Soft', 'none' => 'None' ],
			'selectors_dictionary' => [ 'soft' => $css, 'none' => 'none' ],
			'selectors'            => [ $selector => 'box-shadow: {{VALUE}};' ],
		] );
	}

	/** Object fit of a photo. */
	protected function fit( $id, $selector ) {
		$this->add_control( $id, [
			'label'     => 'Object Fit',
			'type'      => Controls::SELECT,
			'default'   => 'cover',
			'options'   => [ 'cover' => 'Cover', 'contain' => 'Contain', 'fill' => 'Fill' ],
			'selectors' => [ $selector => 'object-fit: {{VALUE}};' ],
		] );
	}

	/** Link underline on hover: Underline (with offset) or None. */
	protected function hover_underline( $id, $selector, $offset = null ) {
		$this->add_control( $id, [
			'label'     => 'Decoration',
			'type'      => Controls::SELECT,
			'default'   => 'underline',
			'options'   => [ 'underline' => 'Underline', 'none' => 'None' ],
			'selectors' => [ $selector => 'text-decoration-line: {{VALUE}};' ],
		] );
		if ( null !== $offset ) {
			$this->size( $id . '_offset', 'Underline Offset', $offset, [ $selector => 'text-underline-offset: {{SIZE}}{{UNIT}};' ], [ 'condition' => [ $id => 'underline' ] ] );
		}
	}

	/* ---- Shared style sections ---- */

	/**
	 * Promo code form (the Summary's promo code and the Promo Code block). $colors adds the
	 * colour controls (ink, line, btn, btn_ink); the Summary passes false because its own Text,
	 * Lines and Button colours reach the form.
	 */
	protected function add_coupon_style_controls( $colors, array $condition = [] ) {
		$w = '{{WRAPPER}}';
		$this->style_section( 'section_coupon_toggle_style', 'Promo Code Link', function () use ( $w, $colors ) {
			$this->size( 'coupon_spacing', 'Space Above', 6, [ "$w .shelfgrid-coupon" => 'margin: {{SIZE}}{{UNIT}} 0 0;' ] );
			$this->typo( 'coupon_toggle_typo', "$w .shelfgrid-coupon__toggle", 14, '600' );
			$this->size( 'coupon_toggle_gap', 'Icon Gap', 8, [ "$w .shelfgrid-coupon__toggle" => 'gap: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'coupon_toggle_offset', 'Underline Offset', 3, [ "$w .shelfgrid-coupon__toggle span" => 'text-decoration-line: underline; text-underline-offset: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'coupon_toggle_open_spacing', 'Space Below When Open', 10, [ "$w .shelfgrid-coupon[open] .shelfgrid-coupon__toggle" => 'margin-bottom: {{SIZE}}{{UNIT}};' ] );
			$this->typo( 'coupon_label_typo', "$w .shelfgrid-coupon__label", 14, '600' );
			$this->size( 'coupon_label_spacing', 'Label Space Below', 8, [ "$w .shelfgrid-coupon__label" => 'margin: 0 0 {{SIZE}}{{UNIT}};' ] );
			if ( $colors ) {
				$this->color( 'ink', 'Text', self::INK, [ $w => 'color', "$w .shelfgrid-coupon__toggle" => 'color', "$w .shelfgrid-coupon__input" => 'color' ] );
			}
		}, $condition );

		$this->style_section( 'section_coupon_field_style', 'Promo Code Field', function () use ( $w, $colors ) {
			$in = "$w .shelfgrid-coupon__input";
			$this->size( 'coupon_form_gap', 'Gap', 8, [ "$w .shelfgrid-coupon__form" => 'gap: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'coupon_input_height', 'Height', 44, [ $in => 'height: {{SIZE}}{{UNIT}};', self::states( "$w .shelfgrid-coupon__apply" ) => 'height: {{SIZE}}{{UNIT}};' ] );
			$this->sides( 'coupon_input_padding', 'Padding', self::dims( 0, 12, 0, 12 ), $in );
			$this->size( 'coupon_input_border', 'Border Width', 1, [ $in => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'coupon_input_radius', 'Rounding', 10, [ $in => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->color( 'coupon_input_bg', 'Background', '#fff', [ $in => 'background-color' ] );
			$this->typo( 'coupon_input_typo', $in, 14, '', null, [ 'text_transform' => [ 'default' => 'uppercase' ], 'letter_spacing' => [ 'default' => [ 'size' => 0.04, 'unit' => 'em' ] ] ] );
			if ( $colors ) {
				$this->color( 'line', 'Border Color', self::LINE, [ $in => 'border-color', "$w .shelfgrid-coupon__toggle span" => 'text-decoration-color' ] );
			}
		}, $condition );

		$this->style_section( 'section_coupon_button_style', 'Promo Code Button', function () use ( $w, $colors ) {
			$b = self::states( "$w .shelfgrid-coupon__apply" );
			$this->sides( 'coupon_btn_padding', 'Padding', self::dims( 0, 18, 0, 18 ), $b );
			$this->size( 'coupon_btn_border', 'Border Width', 1, [ $b => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'coupon_btn_radius', 'Rounding', 10, [ $b => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->typo( 'coupon_btn_typo', $b, 14, '700' );
			$this->state_tabs( 'coupon_btn_tabs', [
				'normal' => [ 'Normal', function () use ( $w, $b, $colors ) {
					$this->color( 'coupon_btn_bg', 'Background', '#fff', [ $b => 'background-color' ] );
					if ( $colors ) {
						$this->color( 'btn', 'Color', self::INK, [ $b => [ 'border-color', 'color' ], "$w .shelfgrid-coupon__form .shelfgrid-coupon__apply:hover" => 'background-color' ], [ 'description' => 'Text and border; also the hover background.' ] );
					}
				} ],
				'hover'  => [ 'Hover', function () use ( $w, $colors ) {
					if ( $colors ) {
						$this->color( 'btn_ink', 'Color', '#fff', [ "$w .shelfgrid-coupon__form .shelfgrid-coupon__apply:hover" => 'color' ] );
					}
					$this->color( 'coupon_btn_hover_bg', 'Background', '', [ "$w .shelfgrid-coupon__form .shelfgrid-coupon__apply:hover" => 'background-color' ], [ 'description' => 'Empty uses the button colour.' ] );
				} ],
			] );
		}, $condition );
	}

	/**
	 * Product mini cards (Cross-sells, Empty State). $more adds selectors to the role colours
	 * (e.g. the Empty State's button also takes btn): [ id => [ selector => props ] ].
	 */
	protected function add_mini_card_style_controls( array $more = [], $tag = false, $qv_condition = [], array $condition = [] ) {
		$w    = '{{WRAPPER}}';
		$card = "$w .shelfgrid-pcard-mini";
		$this->style_section( 'section_pc_card_style', 'Product Cards', function () use ( $card, $more ) {
			$this->sides( 'pc_padding', 'Padding', self::dims( 10, 10, 10, 10 ), $card );
			$this->size( 'pc_gap', 'Space Between Parts', 6, [ $card => 'gap: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'pc_border', 'Border Width', 1, [ $card => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ] );
			$this->color( 'pc_border_color', 'Border Color', self::LINE, [ $card => 'border-color' ] );
			$this->size( 'pc_radius', 'Rounding', 14, [ $card => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->color( 'card', 'Background', self::CARD, [ $card => 'background-color' ] + ( $more['card'] ?? [] ) );
		}, $condition );

		$this->style_section( 'section_pc_photo_style', 'Product Photo', function () use ( $card, $more ) {
			$media = "$card .shelfgrid-pcard-mini__media";
			$this->size( 'pc_photo_radius', 'Rounding', [ 'size' => 9.8, 'unit' => 'px' ], [ $media => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->color( 'thumb_bg', 'Background', self::THUMB, [ $media => 'background-color' ] + ( $more['thumb_bg'] ?? [] ) );
			$this->fit( 'pc_photo_fit', "$media img" );
			$this->number_slider( 'pc_photo_zoom', 'Zoom on Hover', 1.04, 1, 1.3, 0.01, [ "$card:hover .shelfgrid-pcard-mini__media img" => 'transform: scale({{SIZE}});' ] );
		}, $condition );

		$this->style_section( 'section_pc_qv_style', 'Quick View Button', function () use ( $card ) {
			$qv = "$card .shelfgrid-pcard-mini__qv";
			$this->size( 'pc_qv_offset', 'Offset', 8, [ $qv => 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'pc_qv_size', 'Size', 34, [ $qv => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'pc_qv_radius', 'Rounding', [ 'size' => 50, 'unit' => '%' ], [ $qv => 'border-radius: {{SIZE}}{{UNIT}};' ], [ 'size_units' => [ '%', 'px' ] ] );
			$this->color( 'pc_qv_bg', 'Background', 'rgba(255, 255, 255, .92)', [ $qv => 'background-color' ] );
			$this->color( 'pc_qv_color', 'Icon Color', '#111', [ $qv => 'color' ] );
			$this->shadow( 'pc_qv_shadow', 'Shadow', '0 2px 8px rgba(0, 0, 0, .1)', $qv );
		}, $qv_condition + $condition );

		if ( $tag ) {
			$this->style_section( 'section_pc_tag_style', 'Free Shipping Tag', function () use ( $card ) {
				$t = "$card .shelfgrid-pcard-mini__gap";
				$this->size( 'pc_tag_offset', 'Offset', 8, [ $t => 'left: {{SIZE}}{{UNIT}}; bottom: {{SIZE}}{{UNIT}};' ] );
				$this->size( 'pc_tag_gap', 'Icon Gap', 4, [ $t => 'gap: {{SIZE}}{{UNIT}};' ] );
				$this->sides( 'pc_tag_padding', 'Padding', self::dims( 3, 8, 3, 8 ), $t );
				$this->size( 'pc_tag_radius', 'Rounding', 999, [ $t => 'border-radius: {{SIZE}}{{UNIT}};' ] );
				$this->color( 'pc_tag_bg', 'Background', '#16a34a', [ $t => 'background-color' ] );
				$this->color( 'pc_tag_color', 'Color', '#fff', [ $t => 'color' ] );
				$this->typo( 'pc_tag_typo', $t, 11, '700' );
			}, [ 'gap_tag' => 'yes' ] + $condition );
		}

		$this->style_section( 'section_pc_name_style', 'Product Name', function () use ( $card ) {
			$n = "$card .shelfgrid-pcard-mini__name";
			$this->typo( 'pc_name_typo', $n, 14, '600', 1.3 );
			$this->state_tabs( 'pc_name_tabs', [
				'normal' => [ 'Normal', function () use ( $n ) {
					$this->color( 'pc_name_color', 'Color', self::INK, [ $n => 'color' ] );
				} ],
				'hover'  => [ 'Hover', function () use ( $n ) {
					$this->color( 'pc_name_hover_color', 'Color', '', [ "$n:hover" => 'color' ] );
					$this->hover_underline( 'pc_name_hover_decoration', "$n:hover" );
				} ],
			] );
		}, $condition );

		$this->style_section( 'section_pc_price_style', 'Product Price', function () use ( $card ) {
			$p = "$card .shelfgrid-pcard-mini__price";
			$this->typo( 'pc_price_typo', $p, 14 );
			$this->color( 'pc_price_color', 'Color', self::INK, [ $p => 'color' ] );
			$this->color( 'pc_price_old_color', 'Old Price', self::MUTED, [ "$p del" => 'color' ] );
		}, $condition );

		$this->style_section( 'section_pc_add_style', 'Add Button', function () use ( $card, $more ) {
			$b = self::states( "$card .shelfgrid-pcard-mini__add" );
			$h = "$card .shelfgrid-pcard-mini__add:hover";
			$this->sides( 'pc_add_padding', 'Padding', self::dims( 9, 12, 9, 12 ), $b );
			$this->size( 'pc_add_gap', 'Icon Gap', 6, [ $b => 'gap: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'pc_add_border', 'Border Width', 1, [ $b => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'pc_add_radius', 'Rounding', 999, [ $b => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->typo( 'pc_add_typo', $b, 13, '700', 1.2 );
			$this->state_tabs( 'pc_add_tabs', [
				'normal' => [ 'Normal', function () use ( $b, $h, $more ) {
					$this->color( 'pc_add_bg', 'Background', 'transparent', [ $b => 'background-color' ] );
					$this->color( 'btn', 'Color', self::INK, [ $b => [ 'border-color', 'color' ], "{{WRAPPER}} .shelfgrid-pcard-mini a.shelfgrid-pcard-mini__add:hover" => 'background-color' ] + ( $more['btn'] ?? [] ), [ 'description' => 'Text and border; also the hover background.' ] );
				} ],
				'hover'  => [ 'Hover', function () use ( $more ) {
					$hh = '{{WRAPPER}} .shelfgrid-pcard-mini a.shelfgrid-pcard-mini__add:hover';
					$this->color( 'btn_ink', 'Color', '#fff', [ $hh => 'color' ] + ( $more['btn_ink'] ?? [] ) );
					$this->color( 'pc_add_hover_bg', 'Background', '', [ $hh => 'background-color' ], [ 'description' => 'Empty uses the button colour.' ] );
				} ],
			] );
		}, $condition );
	}

	/* ---- Shared parts ---- */

	/** Promo code form; $mode = link (disclosure) | open. */
	public static function coupon_html( array $data, $mode, $label, $button, $placeholder ) {
		if ( empty( $data['coupons_on'] ) ) {
			return '';
		}
		$form = '<form class="shelfgrid-coupon__form shelfgrid-d-flex" method="post" action="' . esc_url( $data['cart_url'] ) . '" data-shelfgrid-cart-form="coupon">'
			. '<label class="screen-reader-text" for="%1$s">' . esc_html__( 'Promo code', 'shelfgrid' ) . '</label>'
			. '<input type="text" class="shelfgrid-coupon__input" id="%1$s" name="coupon_code" value="" placeholder="' . esc_attr( $placeholder ) . '" autocomplete="off" autocapitalize="characters" spellcheck="false">'
			. '<button type="submit" class="shelfgrid-coupon__apply" name="apply_coupon" value="1">' . esc_html( $button ) . '</button>'
			. wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce', true, false )
			. '</form>';
		$form = sprintf( $form, esc_attr( wp_unique_id( 'shelfgrid-coupon-' ) ) );
		if ( 'open' === $mode ) {
			return '<div class="shelfgrid-coupon shelfgrid-coupon--open">' . ( '' !== $label ? '<p class="shelfgrid-coupon__label">' . esc_html( $label ) . '</p>' : '' ) . $form . '</div>';
		}
		return '<details class="shelfgrid-coupon"><summary class="shelfgrid-coupon__toggle shelfgrid-d-inline-flex">' . self::icon( 'tag' ) . '<span>' . esc_html( $label ) . '</span></summary>' . $form . '</details>';
	}

	/** Product mini cards (cross-sells, empty state): photo, name, price, add / options + quick view. */
	public static function product_cards_html( array $ids, array $data, $quick_view = true, $tag_gap = false ) {
		$out = '';
		$editor = \SHELFGRID_BC\Plugin::is_editor_preview();
		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			if ( ! $p || ! $p->is_visible() ) {
				continue;
			}
			$link  = $p->get_permalink();
			$gap   = '';
			if ( $tag_gap && ! empty( $data['free_shipping']['remaining'] ) && (float) $p->get_price() >= (float) $data['free_shipping']['remaining'] ) {
				$gap = '<span class="shelfgrid-pcard-mini__gap">' . self::icon( 'truck' ) . esc_html__( 'Unlocks free shipping', 'shelfgrid' ) . '</span>';
			}
			if ( $p->is_type( 'simple' ) && $p->is_purchasable() && $p->is_in_stock() ) {
				$btn = sprintf(
					'<a href="%1$s" data-quantity="1" class="button add_to_cart_button ajax_add_to_cart shelfgrid-pcard-mini__add" data-product_id="%2$d" data-product_sku="%3$s" aria-label="%4$s" rel="nofollow">%5$s<span>%6$s</span></a>',
					esc_url( $p->add_to_cart_url() ),
					(int) $p->get_id(),
					esc_attr( $p->get_sku() ),
					/* translators: %s: product name. */
					esc_attr( sprintf( __( 'Add “%s” to your cart', 'shelfgrid' ), $p->get_name() ) ),
					self::icon( 'plus' ),
					esc_html__( 'Add', 'shelfgrid' )
				);
			} else {
				$btn = '<a href="' . esc_url( $link ) . '" class="shelfgrid-pcard-mini__add shelfgrid-pcard-mini__add--options"' . ( $quick_view ? \shelfgrid_qv_attrs( $p->get_id() ) : '' ) . '><span>' . esc_html( $p->is_in_stock() ? __( 'Choose options', 'shelfgrid' ) : __( 'View', 'shelfgrid' ) ) . '</span></a>';
			}
			$qv = $quick_view ? '<a class="shelfgrid-pcard-mini__qv" href="' . esc_url( $link ) . '"' . \shelfgrid_qv_attrs( $p->get_id() ) . ' aria-label="' . esc_attr( sprintf( /* translators: %s: product name */ __( 'Quick view: %s', 'shelfgrid' ), $p->get_name() ) ) . '">' . self::icon( 'eye' ) . '</a>' : '';
			$out .= '<li class="shelfgrid-pcard-mini">'
				. '<div class="shelfgrid-pcard-mini__media"><a href="' . esc_url( $link ) . '" tabindex="-1" aria-hidden="true">' . $p->get_image( 'woocommerce_thumbnail', [ 'alt' => '', 'loading' => 'lazy' ] ) . '</a>' . $qv . $gap . '</div>'
				. '<a class="shelfgrid-pcard-mini__name" href="' . esc_url( $link ) . '">' . esc_html( $p->get_name() ) . '</a>'
				. '<span class="shelfgrid-pcard-mini__price">' . wp_kses_post( $p->get_price_html() ) . '</span>'
				. $btn
				. '</li>';
		}
		if ( '' !== $out && ! $editor ) {
			wp_enqueue_script( 'wc-add-to-cart' );
		}
		return $out;
	}

	/** Product ids for a fallback source. */
	public static function source_ids( $source, $count, array $exclude = [] ) {
		$exclude = array_map( 'intval', $exclude );
		// One extra per excluded id, dropped below: cheaper than an SQL NOT IN.
		$args    = [ 'limit' => $count + count( $exclude ), 'status' => 'publish', 'visibility' => 'catalog', 'return' => 'ids', 'stock_status' => 'instock' ];
		switch ( $source ) {
			case 'best_selling':
				$args += [ 'orderby' => 'meta_value_num', 'meta_key' => 'total_sales', 'order' => 'DESC' ]; // phpcs:ignore WordPress.DB.SlowDBQuery
				break;
			case 'featured':
				$args['featured'] = true;
				break;
			case 'on_sale':
				$args['include'] = array_diff( wc_get_product_ids_on_sale(), $exclude ) ?: [ 0 ];
				break;
			case 'newest':
				$args += [ 'orderby' => 'date', 'order' => 'DESC' ];
				break;
			default:
				return [];
		}
		return array_slice( array_values( array_diff( array_map( 'intval', wc_get_products( $args ) ), $exclude ) ), 0, $count );
	}
}

/* ========================================================================
 * Cart Design (on the cart page).
 * ===================================================================== */

class Cart_Design_Block extends Cart_Part_Block {

	protected $show_default = '';

	public function get_name() {
		return 'cart-design';
	}

	public function get_title() {
		return 'Cart Design (ShelfGrid)';
	}

	public function get_icon() {
		return 'cart';
	}

	public function get_category() {
		return 'shelfgrid';
	}

	protected function register_part_controls() {
		$this->start_controls_section( 'section_design', [ 'label' => 'Cart Design' ] );
		$this->add_control( 'design', [
			'label'       => 'Design',
			'type'        => Controls::REMOTE_SELECT,
			'endpoint'    => 'shelfgrid-cart-designs',
			'placeholder' => 'Active design',
			'description' => 'Empty uses the active design (ShelfGrid → Cart Designs).',
		] );
		$this->add_control( 'design_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Put this block on the WooCommerce cart page in place of the Cart block. Designs are edited under ShelfGrid → Cart Designs.',
		] );
		$this->end_controls_section();

		$w = '{{WRAPPER}}';
		$this->style_section( 'section_cart_general_style', 'General', function () use ( $w ) {
			$this->color( 'ink', 'Text', self::INK, [ $w => 'color' ] );
		} );
		$this->style_section( 'section_cart_notices_style', 'Notices', function () use ( $w ) {
			$this->size( 'notices_spacing', 'Space Below', 18, [ "$w .shelfgrid-cart__notices" => 'margin-bottom: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'notice_gap', 'Space Between Notices', 10, [ "$w .shelfgrid-cart__notices > *" => 'margin: 0 0 {{SIZE}}{{UNIT}} !important;' ] );
		} );
		$this->style_section( 'section_cart_undo_style', 'Undo Bar', function () use ( $w ) {
			$u = "$w .shelfgrid-cart-undo";
			$b = self::states( "$w .shelfgrid-cart-undo__btn" );
			$this->size( 'undo_gap', 'Gap', 12, [ $u => 'gap: {{SIZE}}{{UNIT}};' ] );
			$this->sides( 'undo_padding', 'Padding', self::dims( 12, 16, 12, 16 ), $u );
			$this->size( 'undo_radius', 'Rounding', 10, [ $u => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->color( 'undo_bg', 'Background', '#f3f4f6', [ $u => 'background-color' ] );
			$this->typo( 'undo_typo', $u, 14 );
			$this->add_control( 'undo_btn_heading', [ 'label' => 'Undo Button', 'type' => Controls::HEADING, 'separator' => 'before' ] );
			$this->sides( 'undo_btn_padding', 'Padding', self::dims( 6, 14, 6, 14 ), $b );
			$this->size( 'undo_btn_border', 'Border Width', 1, [ $b => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'undo_btn_radius', 'Rounding', 999, [ $b => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->color( 'undo_btn_color', 'Color', self::INK, [ $b => [ 'border-color', 'color' ] ] );
			$this->typo( 'undo_btn_typo', $b, null, '600' );
		} );
		$this->style_section( 'section_cart_spinner_style', 'Loading Spinner', function () use ( $w ) {
			$s = "$w .shelfgrid-cart.is-updating::after";
			$this->color( 'spinner_track', 'Track', self::LINE, [ $s => 'border-color' ] );
			$this->color( 'spinner_color', 'Spinner', self::INK, [ $s => 'border-top-color' ] );
		} );
	}

	protected function render( $content = '' ) {
		echo Cart_Designs::render_cart( Cart_Designs::design_id( Cart_Designs::requested_design( (int) ( $this->settings['design'] ?? 0 ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the parts.
	}

	protected function render_part( array $data, array $s ) {
		return '';
	}
}

/* ========================================================================
 * Steps.
 * ===================================================================== */

class Cart_Steps_Block extends Cart_Part_Block {

	public function get_name() {
		return 'cart-steps';
	}

	public function get_title() {
		return 'Cart Steps';
	}

	public function get_icon() {
		return 'editor-ol';
	}

	protected function register_part_controls() {
		$this->start_controls_section( 'section_steps', [ 'label' => 'Steps' ] );
		$this->add_control( 'labels', [
			'label'       => 'Steps',
			'type'        => Controls::TEXT,
			'default'     => 'Cart, Checkout, Confirmation',
			'description' => 'Comma separated. The first is the cart.',
		] );
		$this->add_control( 'current', [
			'label'       => 'Current Step',
			'type'        => Controls::NUMBER,
			'inline'      => true,
			'default'     => 1,
			'min'         => 1,
			'max'         => 6,
			'description' => '1 on the cart page, 2 on checkout. Earlier steps link back.',
		] );
		$this->add_control( 'style', [
			'label'        => 'Style',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'numbers',
			'options'      => [ 'numbers' => 'Numbered circles', 'bar' => 'Segmented bar', 'minimal' => 'Text with chevrons' ],
			'prefix_class' => 'shelfgrid-steps--',
		] );
		$this->add_control( 'align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'inline'    => true,
			'default'   => 'center',
			'options'   => [
				'flex-start' => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center'     => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'flex-end'   => [ 'title' => 'Right', 'icon' => 'align-right' ],
			],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-steps__list' => 'justify-content: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		$w    = '{{WRAPPER}}';
		$num  = "$w.shelfgrid-steps--numbers";
		$bar  = "$w.shelfgrid-steps--bar";
		$step = "$w .shelfgrid-steps__step";

		$this->style_section( 'section_steps_general_style', 'General', function () use ( $w, $num, $bar ) {
			$this->color( 'ink', 'Text', self::INK, [ $w => 'color' ] );
			$this->color( 'line', 'Lines', self::LINE, [
				"$num .shelfgrid-steps__dot"                                  => 'border-color',
				"$num .shelfgrid-steps__step + .shelfgrid-steps__step::before" => 'background-color',
				"$bar .shelfgrid-steps__step::before"                         => 'background-color',
				"$w.shelfgrid-steps--minimal .shelfgrid-steps__step + .shelfgrid-steps__step::before" => 'color',
			], [ 'description' => 'Circle rings, connectors, bar segments and chevrons.' ] );
		} );

		$this->style_section( 'section_steps_labels_style', 'Steps', function () use ( $w, $num, $bar, $step ) {
			$this->typo( 'steps_typography', $step, 14, '500' );
			$this->size( 'numbers_label_size', 'Size on Phones', null, [ "$num .shelfgrid-steps__step" => 'font-size: {{SIZE}}{{UNIT}};' ], [ 'responsive' => true, 'mobile_default' => 13, 'condition' => [ 'style' => 'numbers' ] ] );
			$this->state_tabs( 'steps_state_tabs', [
				'next'    => [ 'Next', function () use ( $step ) {
					$this->color( 'muted', 'Color', self::MUTED, [ $step => 'color' ] );
				} ],
				'current' => [ 'Current', function () use ( $w, $num, $bar ) {
					$this->color( 'accent', 'Color', self::INK, [
						"$w .shelfgrid-steps__step.is-current"           => 'color',
						"$num .is-current .shelfgrid-steps__dot"         => [ 'border-color', 'background-color' ],
						"$num .is-done .shelfgrid-steps__dot"            => [ 'border-color', 'color' ],
						"$bar .is-current::before"                       => 'background-color',
					], [ 'description' => 'Also the circles of the current and finished steps and the current bar segment.' ] );
					$this->add_control( 'current_weight', [
						'label'     => 'Weight',
						'type'      => Controls::SELECT,
						'default'   => '700',
						'options'   => [ '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800' ],
						'selectors' => [ "$w .shelfgrid-steps__step.is-current" => 'font-weight: {{VALUE}};' ],
					] );
				} ],
				'done'    => [ 'Done', function () use ( $w ) {
					$this->color( 'done_color', 'Color', self::INK, [ "$w .shelfgrid-steps__step.is-done" => 'color' ] );
				} ],
				'hover'   => [ 'Hover', function () use ( $w ) {
					$this->color( 'link_hover_color', 'Link Color', self::INK, [ "$w .shelfgrid-steps__link:hover" => 'color' ] );
				} ],
			] );
		} );

		$this->style_section( 'section_steps_circles_style', 'Circles', function () use ( $w, $num ) {
			$dot = "$num .shelfgrid-steps__dot";
			$sep = "$num .shelfgrid-steps__step + .shelfgrid-steps__step::before";
			$this->size( 'dot_size', 'Size', 30, [ $dot => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], [ 'responsive' => true, 'mobile_default' => 26 ] );
			$this->size( 'dot_border', 'Ring Width', 2, [ $dot => 'border-width: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'dot_radius', 'Rounding', [ 'size' => 50, 'unit' => '%' ], [ $dot => 'border-radius: {{SIZE}}{{UNIT}};' ], [ 'size_units' => [ '%', 'px' ] ] );
			$this->typo( 'dot_typo', $dot, 13, '700' );
			$this->size( 'dot_icon_size', 'Check Icon Size', 14, [ "$w .shelfgrid-steps__dot .shelfgrid-ico" => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ] );
			$this->color( 'dot_current_ink', 'Current Number', '#fff', [ "$num .is-current .shelfgrid-steps__dot" => 'color' ] );
			$this->size( 'dot_gap', 'Gap to Label', 10, [ "$num .shelfgrid-steps__step, $num .shelfgrid-steps__link" => 'gap: {{SIZE}}{{UNIT}};' ], [ 'responsive' => true, 'mobile_default' => 6 ] );
			$this->add_control( 'connector_heading', [ 'label' => 'Connector', 'type' => Controls::HEADING, 'separator' => 'before' ] );
			$this->size( 'connector_width', 'Length', [ 'size' => 'clamp(24px, 6vw, 72px)', 'unit' => 'custom' ], [ $sep => 'width: {{SIZE}}{{UNIT}};' ], [ 'responsive' => true, 'mobile_default' => 14, 'size_units' => [ 'px', 'custom' ] ] );
			$this->size( 'connector_height', 'Thickness', 2, [ $sep => 'height: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'connector_spacing', 'Space Around', 14, [ $sep => 'margin: 0 {{SIZE}}{{UNIT}};' ], [ 'responsive' => true, 'mobile_default' => 8 ] );
		}, [ 'style' => 'numbers' ] );

		$this->style_section( 'section_steps_bar_style', 'Bar', function () use ( $bar ) {
			$seg = "$bar .shelfgrid-steps__step::before";
			$this->size( 'bar_gap', 'Gap Between Steps', 6, [ "$bar .shelfgrid-steps__list" => 'gap: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'bar_label_gap', 'Gap to Label', 8, [ "$bar .shelfgrid-steps__step" => 'gap: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'bar_height', 'Thickness', 4, [ $seg => 'height: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'bar_radius', 'Rounding', 4, [ $seg => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->number_slider( 'bar_done_opacity', 'Finished Step Opacity', 0.45, 0, 1, 0.05, [ "$bar .is-done::before" => 'opacity: {{SIZE}};' ] );
		}, [ 'style' => 'bar' ] );

		$this->style_section( 'section_steps_chevrons_style', 'Chevrons', function () use ( $w ) {
			$sep = "$w.shelfgrid-steps--minimal .shelfgrid-steps__step + .shelfgrid-steps__step::before";
			$this->size( 'chevron_spacing', 'Space Around', 12, [ $sep => 'margin: 0 {{SIZE}}{{UNIT}};' ] );
			$this->size( 'chevron_size', 'Size', 20, [ $sep => 'font-size: {{SIZE}}{{UNIT}}; line-height: 1;' ] );
		}, [ 'style' => 'minimal' ] );
	}

	protected function render_part( array $data, array $s ) {
		$labels = array_values( array_filter( array_map( 'trim', explode( ',', (string) $s['labels'] ) ), 'strlen' ) );
		if ( ! $labels ) {
			return '';
		}
		$html = '<nav class="shelfgrid-steps" aria-label="' . esc_attr__( 'Checkout progress', 'shelfgrid' ) . '"><ol class="shelfgrid-steps__list">';
		$current = max( 1, (int) ( $s['current'] ?? 1 ) ) - 1;
		$links   = [ 0 => $data['cart_url'], 1 => $data['empty'] ? '' : $data['checkout_url'] ];
		foreach ( $labels as $i => $label ) {
			$state = $i === $current ? 'is-current' : ( $i < $current ? 'is-done' : 'is-next' );
			$inner = '<span class="shelfgrid-steps__dot">' . ( $i < $current ? self::icon( 'check' ) : ( $i + 1 ) ) . '</span><span class="shelfgrid-steps__label">' . esc_html( $label ) . '</span>';
			$link  = $links[ $i ] ?? '';
			// Earlier steps link back; from the cart, the checkout step links forward.
			if ( $link && $i !== $current && ( $i < $current || 0 === $current ) ) {
				$inner = '<a class="shelfgrid-steps__link" href="' . esc_url( $link ) . '">' . $inner . '</a>';
			}
			$html .= '<li class="shelfgrid-steps__step shelfgrid-d-flex ' . $state . '"' . ( $i === $current ? ' aria-current="step"' : '' ) . '>' . $inner . '</li>';
		}
		return $html . '</ol></nav>';
	}
}

/* ========================================================================
 * Items.
 * ===================================================================== */

class Cart_Items_Block extends Cart_Part_Block {

	public function get_name() {
		return 'cart-items';
	}

	public function get_title() {
		return 'Cart Items';
	}

	public function get_icon() {
		return 'list-view';
	}

	protected function register_part_controls() {
		$this->start_controls_section( 'section_items', [ 'label' => 'Items' ] );
		$this->add_control( 'heading', [
			'label'   => 'Heading',
			'type'    => Controls::TEXT,
			'default' => 'Your cart',
		] );
		$this->add_control( 'show_count', [
			'label'   => 'Item Count',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'layout', [
			'label'        => 'Layout',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'rows',
			'options'      => [ 'rows' => 'Rows with column labels', 'cards' => 'Cards', 'compact' => 'Compact list' ],
			'prefix_class' => 'shelfgrid-ci--',
			'separator'    => 'before',
		] );
		foreach ( [ 'show_meta' => [ 'Options (size, colour …)', 'yes' ], 'show_unit' => [ 'Unit Price', 'yes' ], 'show_saving' => [ 'Old Price on Sale Items', 'yes' ], 'show_stock' => [ 'Low Stock / Backorder Note', 'yes' ] ] as $id => [ $label, $on ] ) {
			$this->add_control( $id, [ 'label' => $label, 'type' => Controls::SWITCHER, 'default' => $on ] );
		}
		$this->add_control( 'remove_style', [
			'label'   => 'Remove Button',
			'type'    => Controls::SELECT,
			'inline'  => true,
			'default' => 'icon',
			'options' => [ 'icon' => 'Icon', 'text' => 'Text link' ],
		] );
		$this->add_control( 'continue_text', [
			'label'       => 'Continue Shopping Link',
			'type'        => Controls::TEXT,
			'default'     => 'Continue shopping',
			'description' => 'Empty hides it.',
			'separator'   => 'before',
		] );
		$this->end_controls_section();

		$w     = '{{WRAPPER}}';
		$item  = "$w .shelfgrid-ci__item";
		$cards = "$w.shelfgrid-ci--cards .shelfgrid-ci__item";

		$this->style_section( 'section_items_general_style', 'General', function () use ( $w, $item, $cards ) {
			$this->color( 'ink', 'Text', self::INK, [ $w => 'color' ] );
			$this->color( 'line', 'Lines', self::LINE, [
				$item                                    => 'border-bottom-color',
				$cards                                   => 'border-color',
				"$w.shelfgrid-ci--rows .shelfgrid-ci__cols" => 'border-bottom-color',
				"$w .shelfgrid-ci__qty"                  => 'border-color',
				self::states( "$w .shelfgrid-ci__update" ) => 'border-color',
			], [ 'description' => 'Row dividers, card borders, the column labels\' line and the quantity box.' ] );
		} );

		$this->style_section( 'section_items_head_style', 'Header', function () use ( $w ) {
			$this->size( 'head_spacing', 'Space Below', 16, [ "$w .shelfgrid-ci__head" => 'margin-bottom: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'head_gap', 'Gap', 16, [ "$w .shelfgrid-ci__head" => 'gap: 6px {{SIZE}}{{UNIT}};' ] );
			$this->typo( 'heading_typography', "$w .shelfgrid-ci__title", 26, '700', 1.25 );
			$this->color( 'title_color', 'Heading Color', self::INK, [ "$w .shelfgrid-ci__title" => 'color' ] );
			$this->add_control( 'count_heading', [ 'label' => 'Item Count', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'show_count' => 'yes' ] ] );
			$this->typo( 'count_typo', "$w .shelfgrid-ci__count", [ 'size' => 0.65, 'unit' => 'em' ], '500', 1.25 );
			$this->color( 'count_color', 'Color', self::MUTED, [ "$w .shelfgrid-ci__count" => 'color' ] );
			$this->add_control( 'continue_heading', [ 'label' => 'Continue Shopping Link', 'type' => Controls::HEADING, 'separator' => 'before' ] );
			$this->typo( 'continue_typo', "$w .shelfgrid-ci__continue", 14, '500' );
			$this->size( 'continue_gap', 'Icon Gap', 6, [ "$w .shelfgrid-ci__continue" => 'gap: {{SIZE}}{{UNIT}};' ] );
			$this->state_tabs( 'continue_tabs', [
				'normal' => [ 'Normal', function () use ( $w ) {
					$this->color( 'continue_color', 'Color', self::MUTED, [ "$w .shelfgrid-ci__continue" => 'color' ] );
				} ],
				'hover'  => [ 'Hover', function () use ( $w ) {
					$this->color( 'continue_hover_color', 'Color', self::INK, [ "$w .shelfgrid-ci__continue:hover" => 'color' ] );
				} ],
			] );
		} );

		$this->style_section( 'section_items_cols_style', 'Column Labels', function () use ( $w ) {
			$c = "$w.shelfgrid-ci--rows .shelfgrid-ci__cols";
			$this->typo( 'cols_typo', $c, 12, '600', null, [ 'letter_spacing' => [ 'default' => [ 'size' => 0.06, 'unit' => 'em' ] ], 'text_transform' => [ 'default' => 'uppercase' ] ] );
			$this->color( 'cols_color', 'Color', self::MUTED, [ $c => 'color' ] );
			$this->size( 'cols_spacing', 'Space Above the Line', 10, [ $c => 'padding-bottom: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'cols_border', 'Line Width', 1, [ $c => 'border-bottom-style: solid; border-bottom-width: {{SIZE}}{{UNIT}};' ] );
		}, [ 'layout' => 'rows' ] );

		$this->style_section( 'section_items_rows_style', 'Items', function () use ( $w, $item, $cards ) {
			$this->sides( 'item_padding', 'Padding', self::dims( 18, 0, 18, 0 ), "$w.shelfgrid-ci--rows .shelfgrid-ci__item", 'padding', [ 'condition' => [ 'layout' => 'rows' ] ] );
			$this->sides( 'compact_padding', 'Padding', self::dims( 12, 0, 12, 0 ), "$w.shelfgrid-ci--compact .shelfgrid-ci__item", 'padding', [ 'condition' => [ 'layout' => 'compact' ] ] );
			$this->sides( 'card_padding', 'Padding', self::dims( 14, 14, 14, 14 ), $cards, 'padding', [ 'condition' => [ 'layout' => 'cards' ] ] );
			$this->size( 'divider_width', 'Divider Width', 1, [ $item => 'border-bottom-style: solid; border-bottom-width: {{SIZE}}{{UNIT}};' ], [ 'condition' => [ 'layout!' => 'cards' ] ] );
			$this->size( 'card_border_width', 'Border Width', 1, [ $cards => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ], [ 'condition' => [ 'layout' => 'cards' ] ] );
			$this->size( 'card_gap', 'Gap Between Cards', 12, [ "$w.shelfgrid-ci--cards .shelfgrid-ci__list" => 'gap: {{SIZE}}{{UNIT}};' ], [ 'condition' => [ 'layout' => 'cards' ] ] );
			$this->color( 'card', 'Card Background', self::CARD, [ $cards => 'background-color' ], [ 'condition' => [ 'layout' => 'cards' ] ] );
			$this->size( 'radius', 'Rounding', 14, [ $cards => 'border-radius: {{SIZE}}{{UNIT}};', "$w .shelfgrid-ci__thumb" => 'border-radius: calc({{SIZE}}{{UNIT}} * .7);' ], [ 'description' => 'Cards; the photo uses 70% of it.' ] );
		} );

		$this->style_section( 'section_items_photo_style', 'Photo', function () use ( $w ) {
			$t = "$w .shelfgrid-ci__thumb";
			$this->size( 'thumb', 'Size', 88, [ $t => 'width: {{SIZE}}{{UNIT}};' ], [ 'responsive' => true, 'condition' => [ 'layout!' => 'compact' ], 'description' => 'On narrow columns the photo is at most 76px.' ] );
			$this->size( 'thumb_compact', 'Size', 60, [ "$w.shelfgrid-ci--compact .shelfgrid-ci__thumb" => 'width: {{SIZE}}{{UNIT}};' ], [ 'responsive' => true, 'condition' => [ 'layout' => 'compact' ] ] );
			$this->color( 'thumb_bg', 'Background', self::THUMB, [ $t => 'background-color', "$w .shelfgrid-ci__qty .shelfgrid-ci__step:hover" => 'background-color' ], [ 'description' => 'Also the quantity buttons\' hover background.' ] );
			$this->fit( 'thumb_fit', "$t img" );
		} );

		$this->style_section( 'section_items_name_style', 'Product Name', function () use ( $w ) {
			$n = "$w .shelfgrid-ci__name";
			$this->typo( 'name_typography', $n, 16, '600', 1.35 );
			$this->size( 'compact_name_size', 'Size (Compact List)', 15, [ "$w.shelfgrid-ci--compact .shelfgrid-ci__name" => 'font-size: {{SIZE}}{{UNIT}};' ], [ 'condition' => [ 'layout' => 'compact' ] ] );
			$this->state_tabs( 'name_tabs', [
				'normal' => [ 'Normal', function () use ( $n ) {
					$this->color( 'name_color', 'Color', self::INK, [ $n => 'color' ] );
				} ],
				'hover'  => [ 'Hover', function () use ( $w ) {
					$this->color( 'name_hover_color', 'Color', '', [ "$w a.shelfgrid-ci__name:hover" => 'color' ] );
					$this->hover_underline( 'name_hover_decoration', "$w a.shelfgrid-ci__name:hover", 3 );
				} ],
			] );
		} );

		$this->style_section( 'section_items_meta_style', 'Options', function () use ( $w ) {
			$m = "$w .shelfgrid-ci__meta";
			$this->typo( 'meta_typo', $m, 13 );
			$this->color( 'meta_color', 'Color', self::MUTED, [ $m => 'color' ] );
			$this->size( 'meta_spacing', 'Space Above', 3, [ $m => 'margin-top: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'meta_gap', 'Gap Between Options', 10, [ "$m dl" => 'gap: 0 {{SIZE}}{{UNIT}};' ] );
		}, [ 'show_meta' => 'yes' ] );

		$this->style_section( 'section_items_unit_style', 'Unit Price', function () use ( $w ) {
			$u = "$w .shelfgrid-ci__unit";
			$this->typo( 'unit_typo', $u, 14 );
			$this->color( 'unit_color', 'Color', self::MUTED, [ $u => 'color' ] );
			$this->size( 'unit_spacing', 'Space Above', 4, [ $u => 'margin-top: {{SIZE}}{{UNIT}};' ] );
			$this->color( 'sale', 'Sale Price', self::SALE, [ "$u del + span" => 'color', "$w .shelfgrid-ci__remove:hover" => 'color' ], [ 'description' => 'Also the remove button on hover.' ] );
			$this->add_control( 'sale_weight', [
				'label'     => 'Sale Price Weight',
				'type'      => Controls::SELECT,
				'default'   => '600',
				'options'   => [ '400' => '400', '500' => '500', '600' => '600', '700' => '700' ],
				'selectors' => [ "$u del + span" => 'font-weight: {{VALUE}};' ],
			] );
			$this->number_slider( 'unit_old_opacity', 'Old Price Opacity', 0.8, 0, 1, 0.05, [ "$u del" => 'opacity: {{SIZE}};' ], [ 'condition' => [ 'show_saving' => 'yes' ] ] );
		}, [ 'show_unit' => 'yes' ] );

		$this->style_section( 'section_items_stock_style', 'Stock Note', function () use ( $w ) {
			$s = "$w .shelfgrid-ci__stock";
			$this->typo( 'stock_typo', $s, 12, '600' );
			$this->color( 'stock_color', 'Color', '#c2410c', [ $s => 'color' ] );
			$this->color( 'stock_bg', 'Background', '#fff7ed', [ $s => 'background-color' ] );
			$this->sides( 'stock_padding', 'Padding', self::dims( 2, 8, 2, 8 ), $s );
			$this->size( 'stock_radius', 'Rounding', 999, [ $s => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'stock_spacing', 'Space Above', 6, [ $s => 'margin-top: {{SIZE}}{{UNIT}};' ] );
		}, [ 'show_stock' => 'yes' ] );

		$this->style_section( 'section_items_qty_style', 'Quantity', function () use ( $w ) {
			$q    = "$w .shelfgrid-ci__qty";
			$step = self::states( "$w .shelfgrid-ci__step" );
			$in   = "$w .shelfgrid-ci__input";
			$this->size( 'qty_height', 'Height', 40, [ $q => 'height: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'qty_border', 'Border Width', 1, [ $q => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'qty_radius', 'Rounding', 999, [ $q => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->color( 'qty_bg', 'Background', '#fff', [ $q => 'background-color' ] );
			$this->add_control( 'qty_step_heading', [ 'label' => '− / + Buttons', 'type' => Controls::HEADING, 'separator' => 'before' ] );
			$this->size( 'step_size', 'Size', 38, [ $step => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'step_radius', 'Rounding', [ 'size' => 50, 'unit' => '%' ], [ $step => 'border-radius: {{SIZE}}{{UNIT}};' ], [ 'size_units' => [ '%', 'px' ] ] );
			$this->size( 'step_icon_size', 'Icon Size', 16, [ $step => 'font-size: {{SIZE}}{{UNIT}};' ] );
			$this->state_tabs( 'step_tabs', [
				'normal' => [ 'Normal', function () use ( $step ) {
					$this->color( 'step_color', 'Color', self::INK, [ $step => 'color' ] );
					$this->color( 'step_bg', 'Background', 'transparent', [ $step => 'background-color' ] );
				} ],
				'hover'  => [ 'Hover', function () use ( $w ) {
					$this->color( 'step_hover_color', 'Color', '', [ "$w .shelfgrid-ci__qty .shelfgrid-ci__step:hover" => 'color' ] );
					$this->add_control( 'step_hover_note', [ 'type' => Controls::RAW_HTML, 'raw' => 'The hover background is the Photo background.' ] );
				} ],
			] );
			$this->add_control( 'qty_input_heading', [ 'label' => 'Number', 'type' => Controls::HEADING, 'separator' => 'before' ] );
			$this->size( 'input_width', 'Width', 40, [ $in => 'width: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'input_height', 'Height', 38, [ $in => 'height: {{SIZE}}{{UNIT}};' ] );
			$this->typo( 'input_typo', $in, null, '600' );
			$this->color( 'input_color', 'Color', self::INK, [ $in => 'color' ] );
			$this->add_control( 'qty_fixed_heading', [ 'label' => '"Qty 1" (sold individually)', 'type' => Controls::HEADING, 'separator' => 'before' ] );
			$this->sides( 'qty_fixed_padding', 'Padding', self::dims( 0, 14, 0, 14 ), "$w .shelfgrid-ci__qty--fixed" );
			$this->color( 'qty_fixed_color', 'Color', self::MUTED, [ "$w .shelfgrid-ci__qty--fixed" => 'color' ] );
			$this->size( 'qty_fixed_size', 'Size', 14, [ "$w .shelfgrid-ci__qty--fixed" => 'font-size: {{SIZE}}{{UNIT}};' ] );
		} );

		$this->style_section( 'section_items_total_style', 'Line Total', function () use ( $w ) {
			$this->typo( 'total_typography', "$w .shelfgrid-ci__total", 16, '700' );
			$this->color( 'total_color', 'Color', self::INK, [ "$w .shelfgrid-ci__total" => 'color' ] );
		} );

		$this->style_section( 'section_items_remove_style', 'Remove Button', function () use ( $w ) {
			$r = "$w .shelfgrid-ci__remove";
			$this->size( 'remove_size', 'Size', 36, [ "$w .shelfgrid-ci__remove--icon" => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], [ 'condition' => [ 'remove_style' => 'icon' ] ] );
			$this->size( 'remove_radius', 'Rounding', [ 'size' => 50, 'unit' => '%' ], [ "$w .shelfgrid-ci__remove--icon" => 'border-radius: {{SIZE}}{{UNIT}};' ], [ 'size_units' => [ '%', 'px' ], 'condition' => [ 'remove_style' => 'icon' ] ] );
			$this->size( 'remove_text_size', 'Text Size', 13, [ "$w .shelfgrid-ci__remove--text" => 'font-size: {{SIZE}}{{UNIT}};' ], [ 'condition' => [ 'remove_style' => 'text' ] ] );
			$this->state_tabs( 'remove_tabs', [
				'normal' => [ 'Normal', function () use ( $r ) {
					$this->color( 'remove_color', 'Color', self::MUTED, [ $r => 'color' ] );
				} ],
				'hover'  => [ 'Hover', function () use ( $w ) {
					$this->color( 'remove_hover_bg', 'Background', '#fef2f2', [ "$w .shelfgrid-ci__remove--icon:hover" => 'background-color' ], [ 'condition' => [ 'remove_style' => 'icon' ] ] );
					$this->add_control( 'remove_hover_note', [ 'type' => Controls::RAW_HTML, 'raw' => 'The hover colour is the Sale Price colour (Unit Price).' ] );
				} ],
			] );
		} );

		$this->style_section( 'section_items_update_style', 'Update Button (without JavaScript)', function () use ( $w ) {
			$u = self::states( "$w .shelfgrid-ci__update" );
			$this->size( 'update_spacing', 'Space Above', 14, [ "$w .shelfgrid-ci__update-row" => 'margin-top: {{SIZE}}{{UNIT}};' ] );
			$this->sides( 'update_padding', 'Padding', self::dims( 10, 18, 10, 18 ), $u );
			$this->size( 'update_border', 'Border Width', 1, [ $u => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'update_radius', 'Rounding', 8, [ $u => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->color( 'update_bg', 'Background', '#fff', [ $u => 'background-color' ] );
			$this->color( 'update_color', 'Color', self::INK, [ $u => 'color' ] );
		} );
	}

	protected function render_part( array $data, array $s ) {
		$html = '<div class="shelfgrid-ci">';
		if ( '' !== $s['heading'] || '' !== $s['continue_text'] ) {
			$html .= '<div class="shelfgrid-ci__head shelfgrid-d-flex">';
			if ( '' !== $s['heading'] ) {
				$count = 'yes' === $s['show_count']
					/* translators: %s: number of items. */
					? ' <span class="shelfgrid-ci__count">' . esc_html( sprintf( _n( '(%s item)', '(%s items)', $data['count'], 'shelfgrid' ), number_format_i18n( $data['count'] ) ) ) . '</span>'
					: '';
				$html .= '<h2 class="shelfgrid-ci__title">' . esc_html( $s['heading'] ) . $count . '</h2>';
			}
			if ( '' !== $s['continue_text'] ) {
				$html .= '<a class="shelfgrid-ci__continue shelfgrid-d-inline-flex" href="' . esc_url( $data['shop_url'] ) . '">' . self::icon( 'back' ) . esc_html( $s['continue_text'] ) . '</a>';
			}
			$html .= '</div>';
		}

		$html .= '<form class="shelfgrid-ci__form woocommerce-cart-form" method="post" action="' . esc_url( $data['cart_url'] ) . '">';
		$html .= '<div class="shelfgrid-ci__cols" aria-hidden="true"><span>' . esc_html__( 'Product', 'shelfgrid' ) . '</span><span>' . esc_html__( 'Quantity', 'shelfgrid' ) . '</span><span>' . esc_html__( 'Total', 'shelfgrid' ) . '</span></div>';
		$html .= '<ul class="shelfgrid-ci__list">';
		foreach ( $data['items'] as $item ) {
			$html .= $this->item_html( $item, $s );
		}
		$html .= '</ul>';
		$html .= '<div class="shelfgrid-ci__update-row"><button type="submit" class="shelfgrid-ci__update" name="update_cart" value="1">' . esc_html__( 'Update cart', 'shelfgrid' ) . '</button>'
			. wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce', true, false ) . '</div>';
		return $html . '</form></div>';
	}

	private function item_html( array $item, array $s ) {
		/** @var \WC_Product $product */
		$product = $item['product'];
		$name    = wp_strip_all_tags( $item['name_html'] );
		$thumb   = $item['image_id'] ? wp_get_attachment_image( $item['image_id'], 'woocommerce_thumbnail', false, [ 'alt' => '', 'loading' => 'lazy' ] ) : wc_placeholder_img( 'woocommerce_thumbnail' );
		$link    = $item['permalink'];
		$key     = $item['key'];

		$html  = '<li class="shelfgrid-ci__item shelfgrid-d-grid" data-key="' . esc_attr( $key ) . '">';
		$html .= $link ? '<a class="shelfgrid-ci__thumb" href="' . esc_url( $link ) . '" tabindex="-1" aria-hidden="true">' . $thumb . '</a>' : '<span class="shelfgrid-ci__thumb">' . $thumb . '</span>';

		$html .= '<div class="shelfgrid-ci__info">';
		$html .= $link ? '<a class="shelfgrid-ci__name" href="' . esc_url( $link ) . '">' . $item['name_html'] . '</a>' : '<span class="shelfgrid-ci__name">' . $item['name_html'] . '</span>';
		if ( 'yes' === $s['show_meta'] && $item['meta_html'] ) {
			$html .= '<div class="shelfgrid-ci__meta">' . wp_kses_post( $item['meta_html'] ) . '</div>';
		}
		if ( 'yes' === $s['show_unit'] ) {
			$html .= '<div class="shelfgrid-ci__unit">' . ( 'yes' === $s['show_saving'] && $item['regular_html'] ? '<del>' . wp_kses_post( $item['regular_html'] ) . '</del> ' : '' ) . '<span>' . wp_kses_post( $item['price_html'] ) . '</span></div>';
		}
		if ( 'yes' === $s['show_stock'] && '' !== $item['stock_note'] ) {
			$html .= '<div class="shelfgrid-ci__stock shelfgrid-d-inline-block">' . esc_html( $item['stock_note'] ) . '</div>';
		}
		$html .= '</div>';

		$field = 'cart[' . $key . '][qty]';
		if ( $item['fixed_qty'] ) {
			$html .= '<div class="shelfgrid-ci__qty shelfgrid-d-inline-flex shelfgrid-ci__qty--fixed"><span>' . esc_html__( 'Qty 1', 'shelfgrid' ) . '</span><input type="hidden" name="' . esc_attr( $field ) . '" value="1"></div>';
		} else {
			$html .= '<div class="shelfgrid-ci__qty shelfgrid-d-inline-flex">'
				/* translators: %s: product name. */
				. '<button type="button" class="shelfgrid-ci__step" data-step="-1" aria-label="' . esc_attr( sprintf( __( 'Decrease quantity of %s', 'shelfgrid' ), $name ) ) . '">' . self::icon( 'minus' ) . '</button>'
				. '<input type="number" class="shelfgrid-ci__input qty" name="' . esc_attr( $field ) . '" value="' . (int) $item['qty'] . '" min="0"' . ( $item['max'] ? ' max="' . (int) $item['max'] . '"' : '' ) . ' step="1" inputmode="numeric" aria-label="' . esc_attr( sprintf( /* translators: %s: product name */ __( 'Quantity of %s', 'shelfgrid' ), $name ) ) . '">'
				. '<button type="button" class="shelfgrid-ci__step" data-step="1" aria-label="' . esc_attr( sprintf( /* translators: %s: product name */ __( 'Increase quantity of %s', 'shelfgrid' ), $name ) ) . '">' . self::icon( 'plus' ) . '</button>'
				. '</div>';
		}

		$html .= '<div class="shelfgrid-ci__total">' . wp_kses_post( $item['subtotal_html'] ) . '</div>';
		$remove = 'text' === $s['remove_style'] ? '<span>' . esc_html__( 'Remove', 'shelfgrid' ) . '</span>' : self::icon( 'trash' );
		/* translators: %s: product name. */
		$html .= '<a class="shelfgrid-ci__remove shelfgrid-d-inline-flex shelfgrid-ci__remove--' . esc_attr( $s['remove_style'] ) . '" href="' . esc_url( $item['remove_url'] ) . '" data-shelfgrid-cart-op="remove" data-key="' . esc_attr( $key ) . '" aria-label="' . esc_attr( sprintf( __( 'Remove %s from cart', 'shelfgrid' ), $name ) ) . '">' . $remove . '</a>';
		return $html . '</li>';
	}
}

/* ========================================================================
 * Summary.
 * ===================================================================== */

class Cart_Summary_Block extends Cart_Part_Block {

	public function get_name() {
		return 'cart-summary';
	}

	public function get_title() {
		return 'Cart Summary & Checkout';
	}

	public function get_icon() {
		return 'clipboard';
	}

	protected function register_part_controls() {
		$this->start_controls_section( 'section_summary', [ 'label' => 'Summary' ] );
		$this->add_control( 'heading', [ 'label' => 'Heading', 'type' => Controls::TEXT, 'default' => 'Order summary' ] );
		$this->add_control( 'show_coupon', [ 'label' => 'Promo Code', 'type' => Controls::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$this->add_control( 'coupon_mode', [
			'label'       => 'Promo Code Field',
			'type'        => Controls::SELECT,
			'inline'      => true,
			'default'     => 'link',
			'options'     => [ 'link' => 'Behind a link', 'open' => 'Always open' ],
			'description' => 'Research favours the link unless you run frequent promotions: an open field sends shoppers off looking for codes.',
			'condition'   => [ 'show_coupon' => 'yes' ],
		] );
		$this->add_control( 'coupon_label', [ 'label' => 'Promo Link Text', 'type' => Controls::TEXT, 'default' => 'Have a promo code?', 'condition' => [ 'show_coupon' => 'yes' ] ] );
		$this->add_control( 'show_shipping', [ 'label' => 'Shipping Options', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'checkout_text', [ 'label' => 'Checkout Button', 'type' => Controls::TEXT, 'default' => 'Proceed to checkout', 'separator' => 'before' ] );
		$this->add_control( 'express', [
			'label'       => 'Express Payment Buttons',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Buttons payment plugins add to the cart (PayPal, Apple Pay …), under the checkout button.',
		] );
		$this->add_control( 'secure_text', [ 'label' => 'Secure Note', 'type' => Controls::TEXT, 'default' => 'Secure checkout · SSL encrypted' ] );
		$this->add_control( 'payments', [
			'label'       => 'Payment Badges',
			'type'        => Controls::TEXT,
			'default'     => 'Visa, Mastercard, Amex, PayPal, Apple Pay',
			'description' => 'Comma separated. Empty hides them.',
		] );
		$this->add_control( 'sticky', [ 'label' => 'Sticky on Desktop', 'type' => Controls::SWITCHER, 'default' => 'yes', 'separator' => 'before', 'prefix_class' => 'shelfgrid-cs--sticky-' ] );
		$this->add_control( 'mobile_bar', [
			'label'       => 'Checkout Bar on Phones',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'A bar with the total and the checkout button stays at the bottom of the screen until the summary scrolls into view.',
		] );
		$this->end_controls_section();

		$w     = '{{WRAPPER}}';
		$frame = "$w.shelfgrid-cs--frame-yes .shelfgrid-cs";
		$cta   = "$w .shelfgrid-cs__checkout";
		$cta_h = "$w a.shelfgrid-cs__checkout:hover";
		$apply = self::states( "$w .shelfgrid-coupon__apply" );
		$apply_h = "$w .shelfgrid-coupon__form .shelfgrid-coupon__apply:hover";
		$calc_f  = "$w .shelfgrid-calc__country, $w .shelfgrid-calc__postcode";
		$calc_b  = self::states( "$w .shelfgrid-calc__btn" );
		$bar     = "@media (max-width: 767px) $w .shelfgrid-cs-bar";

		$this->style_section( 'section_summary_general_style', 'General', function () use ( $w, $frame, $apply, $calc_f, $calc_b, $bar ) {
			$this->add_control( 'frame', [
				'label'        => 'Card Frame',
				'type'         => Controls::SWITCHER,
				'default'      => 'yes',
				'description'  => 'Border, background and padding around the summary (Card section). Turn off when the column around it is already a panel.',
				'prefix_class' => 'shelfgrid-cs--frame-',
			] );
			$this->color( 'ink', 'Text', self::INK, [
				"$w, $w .shelfgrid-cs"                       => 'color',
				"$w .shelfgrid-cs__chip"                     => 'color: {{VALUE}}; background-color: color-mix(in srgb, {{VALUE}} 9%, transparent);',
				"$w .shelfgrid-cs__chip-x:hover"             => 'background-color: color-mix(in srgb, {{VALUE}} 12%, transparent);',
				"$w .shelfgrid-cs__method:has(input:checked)" => 'border-color: {{VALUE}}; background-color: color-mix(in srgb, {{VALUE}} 6%, transparent);',
				"$w .shelfgrid-cs__method input"             => 'accent-color',
				$calc_f                                      => 'color',
				$calc_b                                      => [ 'border-color', 'color' ],
				"$w .shelfgrid-coupon__toggle, $w .shelfgrid-coupon__input" => 'color',
			], [ 'description' => 'Also the applied-code chips, the chosen shipping option and the promo code field.' ] );
			$this->color( 'muted', 'Secondary Text', self::MUTED, [
				"$w .shelfgrid-cs__row dt, $w .shelfgrid-cs__muted, $w .shelfgrid-cs__chip-x, $w .shelfgrid-cs__note, $w .shelfgrid-calc, $w .shelfgrid-cs__total-amount small, $w .shelfgrid-cs__secure" => 'color',
				"$bar .shelfgrid-cs-bar__total > span"       => 'color',
			] );
			$this->color( 'line', 'Lines / Border', self::LINE, [
				$frame                                       => 'border-color',
				"$w .shelfgrid-cs__method"                   => 'border-color',
				$calc_f                                      => 'border-color',
				"$w .shelfgrid-cs__total"                    => 'border-top-color',
				"$w .shelfgrid-cs__pay li"                   => 'border-color',
				"$w .shelfgrid-coupon__input"                => 'border-color',
				"$w .shelfgrid-coupon__toggle span"          => 'text-decoration-color',
				$bar                                         => 'border-top-color',
			] );
			$this->size( 'sticky_offset', 'Sticky Offset', 24, [
				"$w.shelfgrid-cs--sticky-yes" => 'top: calc({{SIZE}}{{UNIT}} + var(--wp-admin--admin-bar--height, 0px));',
				// In a ShelfGrid container the container column sticks (see cart-blocks.css).
				"@media (min-width: 768px) .shelfgrid-econ:has(> $w.shelfgrid-cs--sticky-yes)" => 'top: calc({{SIZE}}{{UNIT}} + var(--wp-admin--admin-bar--height, 0px));',
			], [ 'condition' => [ 'sticky' => 'yes' ], 'description' => 'Distance from the top of the screen while it sticks.' ] );
		} );

		$this->style_section( 'section_summary_card_style', 'Card', function () use ( $w, $frame, $bar ) {
			$this->add_responsive_control( 'padding', [
				'label'      => 'Padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => [ 'px' ],
				'default'    => self::dims( 24, 24, 24, 24 ),
				'condition'  => [ 'frame' => 'yes' ],
				'selectors'  => [ "$w .shelfgrid-cs" => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			] );
			$this->size( 'frame_border', 'Border Width', 1, [ $frame => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'radius', 'Rounding', 14, [ $frame => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->color( 'card', 'Background', self::CARD, [ $frame => 'background-color', $bar => 'background-color' ], [ 'description' => 'Also the checkout bar on phones.' ] );
		}, [ 'frame' => 'yes' ] );

		$this->style_section( 'section_summary_title_style', 'Heading', function () use ( $w ) {
			$t = "$w .shelfgrid-cs__title";
			$this->typo( 'heading_typography', $t, 20, '700', 1.3 );
			$this->color( 'title_color', 'Color', 'inherit', [ $t => 'color' ], [ 'description' => 'Empty or "inherit" uses the Text colour.' ] );
			$this->size( 'heading_spacing', 'Space Below', 16, [ $t => 'margin: 0 0 {{SIZE}}{{UNIT}};' ] );
		}, [ 'heading!' => '' ] );

		$this->style_section( 'section_summary_rows_style', 'Rows', function () use ( $w ) {
			$r = "$w .shelfgrid-cs__row";
			$this->sides( 'rows_padding', 'Padding', self::dims( 7, 0, 7, 0 ), $r );
			$this->size( 'rows_gap', 'Gap', 12, [ $r => 'gap: {{SIZE}}{{UNIT}};' ] );
			$this->typo( 'rows_typo', $r, 15 );
			$this->add_control( 'label_weight', [ 'label' => 'Label Weight', 'type' => Controls::SELECT, 'default' => '400', 'options' => [ '400' => '400', '500' => '500', '600' => '600', '700' => '700' ], 'selectors' => [ "$r dt" => 'font-weight: {{VALUE}};' ] ] );
			$this->add_control( 'value_weight', [ 'label' => 'Amount Weight', 'type' => Controls::SELECT, 'default' => '600', 'options' => [ '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800' ], 'selectors' => [ "$r dd" => 'font-weight: {{VALUE}};' ] ] );
			$this->color( 'discount', 'Discount', self::SALE, [ "$r dd.is-discount" => 'color', "$w .shelfgrid-cs__chip-x:hover" => 'color' ], [ 'description' => 'Also the remove (×) of an applied code on hover.' ] );
			$this->add_control( 'muted_note_heading', [ 'label' => '"Calculated at checkout"', 'type' => Controls::HEADING, 'separator' => 'before' ] );
			$this->size( 'muted_note_size', 'Size', 14, [ "$w .shelfgrid-cs__muted" => 'font-size: {{SIZE}}{{UNIT}}; font-weight: 400;' ] );
			$this->add_control( 'total_small_heading', [ 'label' => 'Tax Note Under the Total', 'type' => Controls::HEADING, 'separator' => 'before' ] );
			$this->typo( 'total_small_typo', "$w .shelfgrid-cs__total-amount small", 12, '400' );
		} );

		$this->style_section( 'section_summary_chip_style', 'Applied Codes', function () use ( $w ) {
			$c = "$w .shelfgrid-cs__chip";
			$this->sides( 'chip_padding', 'Padding', self::dims( 3, 4, 3, 9 ), $c );
			$this->size( 'chip_gap', 'Gap', 6, [ $c => 'gap: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'chip_radius', 'Rounding', 999, [ $c => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->typo( 'chip_typo', $c, 12, '700', null, [ 'letter_spacing' => [ 'default' => [ 'size' => 0.04, 'unit' => 'em' ] ] ] );
			$this->size( 'chip_x_padding', 'Remove (×) Padding', 3, [ "$w .shelfgrid-cs__chip-x" => 'padding: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'chip_x_radius', 'Remove (×) Rounding', [ 'size' => 50, 'unit' => '%' ], [ "$w .shelfgrid-cs__chip-x" => 'border-radius: {{SIZE}}{{UNIT}};' ], [ 'size_units' => [ '%', 'px' ] ] );
		} );

		$this->style_section( 'section_summary_ship_style', 'Shipping Options', function () use ( $w, $calc_f, $calc_b ) {
			$m = "$w .shelfgrid-cs__method";
			$this->size( 'ship_extra_spacing', 'Space Below', 8, [ "$w .shelfgrid-cs__ship-extra" => 'margin: 0 0 {{SIZE}}{{UNIT}};' ] );
			$this->size( 'methods_gap', 'Gap Between Options', 6, [ "$w .shelfgrid-cs__methods" => 'gap: {{SIZE}}{{UNIT}};' ] );
			$this->sides( 'methods_margin', 'Margin', self::dims( 4, 0, 8, 0 ), "$w .shelfgrid-cs__methods, $w .shelfgrid-cs__note", 'margin' );
			$this->sides( 'method_padding', 'Option Padding', self::dims( 10, 12, 10, 12 ), $m );
			$this->size( 'method_gap', 'Option Gap', 10, [ $m => 'gap: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'method_border', 'Option Border Width', 1, [ $m => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'method_radius', 'Option Rounding', 10, [ $m => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->typo( 'method_typo', $m, 14 );
			$this->add_control( 'method_cost_weight', [ 'label' => 'Cost Weight', 'type' => Controls::SELECT, 'default' => '600', 'options' => [ '400' => '400', '500' => '500', '600' => '600', '700' => '700' ], 'selectors' => [ "$w .shelfgrid-cs__method-cost" => 'font-weight: {{VALUE}};' ] ] );
			$this->size( 'note_size', 'Note Size', 13, [ "$w .shelfgrid-cs__note" => 'font-size: {{SIZE}}{{UNIT}};' ] );
			$this->add_control( 'calc_heading', [ 'label' => 'Shipping Calculator', 'type' => Controls::HEADING, 'separator' => 'before' ] );
			$this->size( 'calc_size', 'Text Size', 13, [ "$w .shelfgrid-calc" => 'font-size: {{SIZE}}{{UNIT}};', "$calc_f, $calc_b" => 'font-size: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'calc_open_spacing', 'Space Below the Link', 8, [ "$w .shelfgrid-calc[open] > summary" => 'margin-bottom: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'calc_gap', 'Field Gap', 6, [ "$w .shelfgrid-calc__form" => 'gap: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'calc_height', 'Field Height', 38, [ "$calc_f, $calc_b" => 'height: {{SIZE}}{{UNIT}};' ] );
			$this->sides( 'calc_field_padding', 'Field Padding', self::dims( 0, 10, 0, 10 ), $calc_f );
			$this->sides( 'calc_btn_padding', 'Button Padding', self::dims( 0, 12, 0, 12 ), $calc_b );
			$this->size( 'calc_border', 'Border Width', 1, [ "$calc_f, $calc_b" => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'calc_radius', 'Rounding', 8, [ "$calc_f, $calc_b" => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->color( 'calc_bg', 'Background', '#fff', [ "$calc_f, $calc_b" => 'background-color' ] );
			$this->add_control( 'calc_btn_weight', [ 'label' => 'Button Weight', 'type' => Controls::SELECT, 'default' => '600', 'options' => [ '400' => '400', '500' => '500', '600' => '600', '700' => '700' ], 'selectors' => [ $calc_b => 'font-weight: {{VALUE}};' ] ] );
		}, [ 'show_shipping' => 'yes' ] );

		$this->style_section( 'section_summary_total_style', 'Total', function () use ( $w ) {
			$t = "$w .shelfgrid-cs__total";
			$this->typo( 'total_typography', $t, 20, '800' );
			$this->size( 'total_gap', 'Gap', 12, [ $t => 'gap: {{SIZE}}{{UNIT}};' ] );
			$this->sides( 'total_margin', 'Margin', self::dims( 14, 0, 18, 0 ), $t, 'margin' );
			$this->size( 'total_padding', 'Space Above', 16, [ $t => 'padding-top: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'total_border', 'Line Width', 1, [ $t => 'border-top-style: solid; border-top-width: {{SIZE}}{{UNIT}};' ] );
		} );

		$this->style_section( 'section_summary_button_style', 'Checkout Button', function () use ( $w, $cta, $cta_h, $apply, $apply_h ) {
			$this->size( 'btn_min_height', 'Height', 54, [ "$cta, $cta:focus" => 'min-height: {{SIZE}}{{UNIT}};' ] );
			$this->sides( 'btn_padding', 'Padding', self::dims( 0, 20, 0, 20 ), "$cta, $cta:focus" );
			$this->size( 'btn_gap', 'Icon Gap', 10, [ "$cta, $cta:focus" => 'gap: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'btn_radius', 'Rounding', 10, [ "$cta, $cta:focus" => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->typo( 'btn_typo', "$cta, $cta:focus", 16, '700' );
			$this->state_tabs( 'btn_tabs', [
				'normal' => [ 'Normal', function () use ( $cta, $apply, $apply_h ) {
					$this->color( 'btn', 'Background', self::INK, [ "$cta, $cta:focus" => 'background-color', $apply => [ 'border-color', 'color' ], $apply_h => 'background-color' ], [ 'description' => 'Also the promo code button\'s text and border.' ] );
					$this->color( 'btn_ink', 'Color', '#fff', [ "$cta, $cta:focus" => 'color', $apply_h => 'color' ] );
				} ],
				'hover'  => [ 'Hover', function () use ( $cta_h ) {
					$this->color( 'btn_hover', 'Background', '#000', [ $cta_h => 'background-color' ] );
					$this->color( 'btn_hover_ink', 'Color', '', [ $cta_h => 'color' ], [ 'description' => 'Empty uses the normal colour.' ] );
				} ],
			] );
			$this->size( 'express_spacing', 'Express Buttons Space Above', 10, [ "$w .shelfgrid-cs__express" => 'margin-top: {{SIZE}}{{UNIT}};' ], [ 'separator' => 'before', 'condition' => [ 'express' => 'yes' ] ] );
		} );

		$this->style_section( 'section_summary_secure_style', 'Secure Note', function () use ( $w ) {
			$s = "$w .shelfgrid-cs__secure";
			$this->typo( 'secure_typo', $s, 13 );
			$this->size( 'secure_gap', 'Icon Gap', 6, [ $s => 'gap: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'secure_spacing', 'Space Above', 12, [ $s => 'margin: {{SIZE}}{{UNIT}} 0 0;' ] );
		}, [ 'secure_text!' => '' ] );

		$this->style_section( 'section_summary_pay_style', 'Payment Badges', function () use ( $w ) {
			$l = "$w .shelfgrid-cs__pay";
			$b = "$w .shelfgrid-cs__pay li";
			$this->size( 'pay_gap', 'Gap', 6, [ $l => 'gap: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'pay_spacing', 'Space Above', 10, [ $l => 'margin: {{SIZE}}{{UNIT}} 0 0;' ] );
			$this->sides( 'pay_padding', 'Padding', self::dims( 3, 8, 3, 8 ), $b );
			$this->size( 'pay_border', 'Border Width', 1, [ $b => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'pay_radius', 'Rounding', 6, [ $b => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->color( 'pay_bg', 'Background', '#fff', [ $b => 'background-color' ] );
			$this->color( 'pay_color', 'Color', '#374151', [ $b => 'color' ] );
			$this->typo( 'pay_typo', $b, 11, '700', null, [ 'letter_spacing' => [ 'default' => [ 'size' => 0.02, 'unit' => 'em' ] ] ] );
		}, [ 'payments!' => '' ] );

		$this->style_section( 'section_summary_bar_style', 'Checkout Bar on Phones', function () use ( $w, $bar ) {
			// The bottom padding adds the phone's safe area.
			$this->add_responsive_control( 'bar_padding', [
				'label'      => 'Padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => [ 'px' ],
				'default'    => self::dims( 12, 16, 12, 16 ),
				'selectors'  => [ $bar => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} calc({{BOTTOM}}{{UNIT}} + env(safe-area-inset-bottom)) {{LEFT}}{{UNIT}};' ],
			] );
			$this->size( 'bar_gap', 'Gap', 14, [ $bar => 'gap: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'bar_border', 'Top Line Width', 1, [ $bar => 'border-top-style: solid; border-top-width: {{SIZE}}{{UNIT}};' ] );
			$this->color( 'bar_bg', 'Background', '', [ $bar => 'background-color' ], [ 'description' => 'Empty uses the card background.' ] );
			$this->shadow( 'bar_shadow', 'Shadow', '0 -8px 24px rgba(0, 0, 0, .08)', $bar );
			$this->typo( 'bar_total_typo', "$bar .shelfgrid-cs-bar__total", 18, '800', 1.2 );
			$this->typo( 'bar_label_typo', "$bar .shelfgrid-cs-bar__total > span", 12, '500', 1.2 );
			$this->size( 'bar_btn_height', 'Button Height', 48, [ "$bar .shelfgrid-cs-bar__btn" => 'min-height: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'bar_btn_max', 'Button Max Width', 220, [ "$bar .shelfgrid-cs-bar__btn" => 'max-width: {{SIZE}}{{UNIT}};' ] );
		}, [ 'mobile_bar' => 'yes' ] );

		$this->add_coupon_style_controls( false, [ 'show_coupon' => 'yes' ] );
	}

	private function shipping_html( array $data, $show_options ) {
		$ship = $data['shipping'];
		if ( empty( $ship['needed'] ) ) {
			return '';
		}
		$value = '' !== $ship['total_html'] ? wp_kses_post( $ship['total_html'] ) : '<span class="shelfgrid-cs__muted">' . esc_html__( 'Calculated at checkout', 'shelfgrid' ) . '</span>';
		$html  = '<div class="shelfgrid-cs__row shelfgrid-d-flex shelfgrid-cs__row--ship"><dt>' . esc_html__( 'Shipping', 'shelfgrid' ) . '</dt><dd>' . $value . '</dd></div>';
		if ( ! $show_options ) {
			return $html;
		}
		$opts = '';
		foreach ( $ship['packages'] as $package ) {
			if ( count( $package['methods'] ) > 1 ) {
				$opts .= '<fieldset class="shelfgrid-cs__methods"><legend class="screen-reader-text">' . esc_html__( 'Shipping method', 'shelfgrid' ) . '</legend>';
				foreach ( $package['methods'] as $m ) {
					$opts .= '<label class="shelfgrid-cs__method shelfgrid-d-flex"><input type="radio" name="shipping_method[' . (int) $package['index'] . ']" value="' . esc_attr( $m['id'] ) . '" data-shelfgrid-cart-op="ship" data-package="' . (int) $package['index'] . '"' . checked( $m['checked'], true, false ) . '>'
						. '<span class="shelfgrid-cs__method-name">' . esc_html( $m['label'] ) . '</span><span class="shelfgrid-cs__method-cost">' . wp_kses_post( $m['cost_html'] ) . '</span></label>';
				}
				$opts .= '</fieldset>';
			} elseif ( ! $package['methods'] ) {
				$opts .= '<p class="shelfgrid-cs__note">' . esc_html( ! empty( $ship['calculated'] ) ? __( 'No shipping options for this address yet.', 'shelfgrid' ) : __( 'Enter your address to see shipping options.', 'shelfgrid' ) ) . '</p>';
			}
		}
		$dest = $ship['packages'][0]['destination'] ?? '';
		if ( ! empty( $ship['calculator'] ) ) {
			$countries = WC()->countries->get_shipping_countries();
			$select    = '<select name="country" class="shelfgrid-calc__country" aria-label="' . esc_attr__( 'Country', 'shelfgrid' ) . '">';
			foreach ( $countries as $code => $label ) {
				$select .= '<option value="' . esc_attr( $code ) . '"' . selected( $ship['country'] ?? '', $code, false ) . '>' . esc_html( $label ) . '</option>';
			}
			$select .= '</select>';
			$opts   .= '<details class="shelfgrid-calc"><summary>' . ( $dest ? esc_html( sprintf( /* translators: %s: shipping destination */ __( 'Shipping to %s', 'shelfgrid' ), $dest ) ) . ' · <u>' . esc_html__( 'Change', 'shelfgrid' ) . '</u>' : esc_html__( 'Calculate shipping', 'shelfgrid' ) ) . '</summary>'
				. '<form class="shelfgrid-calc__form shelfgrid-d-grid" data-shelfgrid-cart-form="calc">' . $select
				. '<input type="text" name="postcode" class="shelfgrid-calc__postcode" value="' . esc_attr( $ship['postcode'] ?? '' ) . '" placeholder="' . esc_attr__( 'Postcode / ZIP', 'shelfgrid' ) . '" aria-label="' . esc_attr__( 'Postcode / ZIP', 'shelfgrid' ) . '">'
				. '<button type="submit" class="shelfgrid-calc__btn">' . esc_html__( 'Update', 'shelfgrid' ) . '</button></form></details>';
		}
		return $html . ( $opts ? '<div class="shelfgrid-cs__ship-extra">' . $opts . '</div>' : '' );
	}

	protected function render_part( array $data, array $s ) {
		$rows = '<div class="shelfgrid-cs__row shelfgrid-d-flex"><dt>' . esc_html( sprintf( /* translators: %s: number of items */ _n( 'Subtotal (%s item)', 'Subtotal (%s items)', $data['count'], 'shelfgrid' ), number_format_i18n( $data['count'] ) ) ) . '</dt><dd>' . wp_kses_post( $data['subtotal_html'] ) . '</dd></div>';
		foreach ( $data['coupons'] as $c ) {
			$remove = wp_nonce_url( add_query_arg( 'remove_coupon', rawurlencode( $c['code'] ), $data['cart_url'] ), 'woocommerce-cart' );
			$rows  .= '<div class="shelfgrid-cs__row shelfgrid-d-flex shelfgrid-cs__row--coupon"><dt><span class="shelfgrid-cs__chip shelfgrid-d-inline-flex">' . self::icon( 'tag' ) . esc_html( strtoupper( $c['code'] ) ) . '<a class="shelfgrid-cs__chip-x shelfgrid-d-inline-flex" href="' . esc_url( $remove ) . '" data-shelfgrid-cart-op="uncoupon" data-code="' . esc_attr( $c['code'] ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: coupon code */ __( 'Remove coupon %s', 'shelfgrid' ), $c['code'] ) ) . '">' . self::icon( 'x' ) . '</a></span></dt><dd class="is-discount">' . wp_kses_post( $c['amount_html'] ) . '</dd></div>';
		}
		foreach ( $data['fees'] as $f ) {
			$rows .= '<div class="shelfgrid-cs__row shelfgrid-d-flex"><dt>' . esc_html( $f['name'] ) . '</dt><dd>' . wp_kses_post( $f['amount_html'] ) . '</dd></div>';
		}
		$rows .= $this->shipping_html( $data, 'yes' === $s['show_shipping'] );
		foreach ( $data['taxes'] as $t ) {
			$rows .= '<div class="shelfgrid-cs__row shelfgrid-d-flex"><dt>' . esc_html( $t['name'] ) . '</dt><dd>' . wp_kses_post( $t['amount_html'] ) . '</dd></div>';
		}

		$html  = '<div class="shelfgrid-cs">';
		$html .= '' !== $s['heading'] ? '<h2 class="shelfgrid-cs__title">' . esc_html( $s['heading'] ) . '</h2>' : '';
		$html .= '<dl class="shelfgrid-cs__rows">' . $rows . '</dl>';
		if ( 'yes' === $s['show_coupon'] ) {
			$html .= self::coupon_html( $data, $s['coupon_mode'], $s['coupon_label'], __( 'Apply', 'shelfgrid' ), __( 'Enter code', 'shelfgrid' ) );
		}
		$html .= '<div class="shelfgrid-cs__total"><span>' . esc_html__( 'Total', 'shelfgrid' ) . '</span><span class="shelfgrid-cs__total-amount">' . wp_kses_post( $data['total_html'] ) . '</span></div>';
		$html .= '<a class="shelfgrid-cs__checkout checkout-button" href="' . esc_url( $data['checkout_url'] ) . '">' . self::icon( 'lock' ) . '<span>' . esc_html( $s['checkout_text'] ) . '</span></a>';

		if ( 'yes' === $s['express'] && empty( $data['sample'] ) && ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			$had = has_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout' );
			if ( false !== $had ) {
				remove_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', $had );
			}
			ob_start();
			do_action( 'woocommerce_proceed_to_checkout' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			$express = trim( ob_get_clean() );
			if ( false !== $had ) {
				add_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', $had );
			}
			$html .= '' !== $express ? '<div class="shelfgrid-cs__express">' . $express . '</div>' : '';
		}
		if ( '' !== $s['secure_text'] ) {
			$html .= '<p class="shelfgrid-cs__secure shelfgrid-d-flex">' . self::icon( 'shield' ) . esc_html( $s['secure_text'] ) . '</p>';
		}
		$pay = array_values( array_filter( array_map( 'trim', explode( ',', (string) $s['payments'] ) ), 'strlen' ) );
		if ( $pay ) {
			$html .= '<ul class="shelfgrid-cs__pay" aria-label="' . esc_attr__( 'Payment methods we accept', 'shelfgrid' ) . '">';
			foreach ( $pay as $p ) {
				$html .= '<li>' . esc_html( $p ) . '</li>';
			}
			$html .= '</ul>';
		}
		$html .= '</div>';

		if ( 'yes' === $s['mobile_bar'] ) {
			$html .= '<div class="shelfgrid-cs-bar" data-shelfgrid-cart-bar><div class="shelfgrid-cs-bar__total"><span>' . esc_html__( 'Total', 'shelfgrid' ) . '</span>' . wp_kses_post( $data['total_html'] ) . '</div>'
				. '<a class="shelfgrid-cs__checkout shelfgrid-cs-bar__btn" href="' . esc_url( $data['checkout_url'] ) . '">' . self::icon( 'lock' ) . '<span>' . esc_html__( 'Checkout', 'shelfgrid' ) . '</span></a></div>';
		}
		return $html;
	}
}

/* ========================================================================
 * Coupon.
 * ===================================================================== */

class Cart_Coupon_Block extends Cart_Part_Block {

	public function get_name() {
		return 'cart-coupon';
	}

	public function get_title() {
		return 'Cart Promo Code';
	}

	public function get_icon() {
		return 'tag';
	}

	protected function register_part_controls() {
		$this->start_controls_section( 'section_coupon', [ 'label' => 'Promo Code' ] );
		$this->add_control( 'mode', [
			'label'   => 'Field',
			'type'    => Controls::SELECT,
			'inline'  => true,
			'default' => 'link',
			'options' => [ 'link' => 'Behind a link', 'open' => 'Always open' ],
		] );
		$this->add_control( 'label', [ 'label' => 'Label / Link Text', 'type' => Controls::TEXT, 'default' => 'Have a promo code?' ] );
		$this->add_control( 'button', [ 'label' => 'Button', 'type' => Controls::TEXT, 'default' => 'Apply' ] );
		$this->add_control( 'placeholder', [ 'label' => 'Placeholder', 'type' => Controls::TEXT, 'default' => 'Enter code' ] );
		$this->end_controls_section();

		$this->add_coupon_style_controls( true );
	}

	protected function render_part( array $data, array $s ) {
		return self::coupon_html( $data, $s['mode'], $s['label'], $s['button'], $s['placeholder'] );
	}
}

/* ========================================================================
 * Free shipping bar.
 * ===================================================================== */

class Cart_Shipping_Bar_Block extends Cart_Part_Block {

	public function get_name() {
		return 'cart-shipping-bar';
	}

	public function get_title() {
		return 'Cart Free Shipping Bar';
	}

	public function get_icon() {
		return 'performance';
	}

	protected function register_part_controls() {
		$this->start_controls_section( 'section_bar', [ 'label' => 'Free Shipping Bar' ] );
		$this->add_control( 'threshold_mode', [
			'label'       => 'Threshold',
			'type'        => Controls::SELECT,
			'default'     => 'auto',
			'options'     => [ 'auto' => 'From the Free shipping method', 'manual' => 'Fixed amount' ],
			'description' => 'Auto reads the minimum order amount of the Free shipping method in the shopper\'s shipping zone. Nothing shows when there is none.',
		] );
		$this->add_control( 'threshold', [
			'label'     => 'Amount',
			'type'      => Controls::NUMBER,
			'inline'    => true,
			'default'   => 100,
			'min'       => 1,
			'condition' => [ 'threshold_mode' => 'manual' ],
		] );
		$this->add_control( 'text_left', [
			'label'       => 'Message',
			'type'        => Controls::TEXT,
			'default'     => 'You\'re %s away from free shipping',
			'description' => '%s is the amount left.',
		] );
		$this->add_control( 'text_done', [ 'label' => 'Message When Reached', 'type' => Controls::TEXT, 'default' => 'Nice! Your order ships free.' ] );
		$this->end_controls_section();

		$w = '{{WRAPPER}}';
		$this->style_section( 'section_bar_style', 'General', function () use ( $w ) {
			$b = "$w .shelfgrid-sb";
			$this->sides( 'bar_padding', 'Padding', self::dims( 14, 16, 14, 16 ), $b );
			$this->size( 'bar_radius', 'Rounding', 12, [ $b => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->color( 'bar_bg', 'Background', '#f0fdf4', [ $b => 'background-color' ] );
		} );
		$this->style_section( 'section_bar_msg_style', 'Message', function () use ( $w ) {
			$m = "$w .shelfgrid-sb__msg";
			$this->typo( 'bar_typography', $m, 14 );
			$this->color( 'ink', 'Color', self::INK, [ $w => 'color', $m => 'color' ] );
			$this->size( 'bar_msg_gap', 'Icon Gap', 10, [ $m => 'gap: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'bar_msg_spacing', 'Space Below', 10, [ $m => 'margin: 0 0 {{SIZE}}{{UNIT}};' ] );
			$this->size( 'bar_icon_size', 'Icon Size', 20, [ "$m .shelfgrid-ico" => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ] );
		} );
		$this->style_section( 'section_bar_track_style', 'Progress Bar', function () use ( $w ) {
			$t = "$w .shelfgrid-sb__track";
			$this->size( 'bar_track_height', 'Height', 8, [ $t => 'height: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'bar_track_radius', 'Rounding', 999, [ $t => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->color( 'bar_track', 'Track', '#dcfce7', [ $t => 'background-color' ] );
			$this->color( 'bar_fill', 'Progress', '#16a34a', [ "$w .shelfgrid-sb__fill" => 'background-color', "$w .shelfgrid-sb__msg .shelfgrid-ico" => 'color' ], [ 'description' => 'Also the icon.' ] );
			$this->color( 'bar_done_end', 'Reached: Gradient End', '#22c55e', [ "$w .shelfgrid-sb.is-done .shelfgrid-sb__fill" => 'background-image: linear-gradient(90deg, {{bar_fill.VALUE}}, {{VALUE}});' ] );
		} );
	}

	protected function render_part( array $data, array $s ) {
		$fs = 'manual' === $s['threshold_mode'] ? Cart_Data::threshold_data( (float) $s['threshold'], (float) $data['fs_amount'] ) : $data['free_shipping'];
		if ( ! $fs ) {
			return '';
		}
		$done = $fs['remaining'] <= 0;
		$msg  = $done
			? esc_html( $s['text_done'] )
			: str_replace( '%s', '<strong>' . wp_kses_post( $fs['remaining_html'] ) . '</strong>', esc_html( $s['text_left'] ) );
		return '<div class="shelfgrid-sb' . ( $done ? ' is-done' : '' ) . '">'
			. '<p class="shelfgrid-sb__msg shelfgrid-d-flex">' . self::icon( $done ? 'check' : 'truck' ) . '<span>' . $msg . '</span></p>'
			. '<div class="shelfgrid-sb__track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . esc_attr( $fs['progress'] ) . '" aria-label="' . esc_attr__( 'Progress toward free shipping', 'shelfgrid' ) . '"><span class="shelfgrid-sb__fill" style="width:' . esc_attr( $fs['progress'] ) . '%"></span></div>'
			. '</div>';
	}
}

/* ========================================================================
 * Cross-sells.
 * ===================================================================== */

class Cart_Cross_Sells_Block extends Cart_Part_Block {

	public function get_name() {
		return 'cart-cross-sells';
	}

	public function get_title() {
		return 'Cart Cross-sells';
	}

	public function get_icon() {
		return 'products';
	}

	protected function register_part_controls() {
		$this->start_controls_section( 'section_xs', [ 'label' => 'Cross-sells' ] );
		$this->add_control( 'heading', [ 'label' => 'Heading', 'type' => Controls::TEXT, 'default' => 'Complete your order' ] );
		$this->add_control( 'fallback', [
			'label'       => 'When There Are No Cross-sells',
			'type'        => Controls::SELECT,
			'default'     => 'best_selling',
			'options'     => [ 'none' => 'Hide the block', 'best_selling' => 'Best sellers', 'featured' => 'Featured', 'on_sale' => 'On sale', 'newest' => 'Newest' ],
			'description' => 'Cross-sells are set per product (Linked Products). Products already in the cart are skipped.',
		] );
		$this->add_control( 'count', [ 'label' => 'Products', 'type' => Controls::NUMBER, 'inline' => true, 'default' => 4, 'min' => 1, 'max' => 12 ] );
		$this->add_responsive_control( 'columns', [
			'label'          => 'Columns',
			'type'           => Controls::NUMBER,
			'inline'         => true,
			'default'        => 4,
			'tablet_default' => 3,
			'mobile_default' => 2,
			'min'            => 1,
			'max'            => 6,
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-xs__grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
		] );
		$this->add_control( 'gap_tag', [
			'label'       => '"Unlocks free shipping" Tag',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'On products whose price covers what is left for free shipping.',
		] );
		$this->add_control( 'quick_view', [ 'label' => 'Quick View Button', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->end_controls_section();

		$w = '{{WRAPPER}}';
		$this->style_section( 'section_xs_style', 'General', function () use ( $w ) {
			$this->color( 'ink', 'Text', self::INK, [ $w => 'color' ] );
			$this->size( 'grid_gap', 'Gap Between Cards', 14, [ "$w .shelfgrid-xs__grid" => 'gap: {{SIZE}}{{UNIT}};' ], [ 'responsive' => true ] );
		} );
		$this->style_section( 'section_xs_title_style', 'Heading', function () use ( $w ) {
			$t = "$w .shelfgrid-xs__title";
			$this->typo( 'heading_typography', $t, 20, '700' );
			$this->color( 'title_color', 'Color', self::INK, [ $t => 'color' ] );
			$this->size( 'title_spacing', 'Space Below', 14, [ $t => 'margin: 0 0 {{SIZE}}{{UNIT}};' ] );
		}, [ 'heading!' => '' ] );
		$this->add_mini_card_style_controls( [], true, [ 'quick_view' => 'yes' ] );
	}

	protected function render_part( array $data, array $s ) {
		$count   = max( 1, (int) $s['count'] );
		$in_cart = array_map( static fn( $i ) => (int) $i['product']->get_id(), $data['items'] );
		$ids     = array_slice( array_diff( $data['cross_sells'], $in_cart ), 0, $count );
		if ( ! $ids && 'none' !== $s['fallback'] ) {
			$ids = self::source_ids( $s['fallback'], $count, $in_cart );
		}
		$cards = $ids ? self::product_cards_html( $ids, $data, 'yes' === $s['quick_view'], 'yes' === $s['gap_tag'] ) : '';
		if ( '' === $cards ) {
			return '';
		}
		return '<section class="shelfgrid-xs">' . ( '' !== $s['heading'] ? '<h2 class="shelfgrid-xs__title">' . esc_html( $s['heading'] ) . '</h2>' : '' ) . '<ul class="shelfgrid-xs__grid">' . $cards . '</ul></section>';
	}
}

/* ========================================================================
 * Trust row.
 * ===================================================================== */

class Cart_Trust_Block extends Cart_Part_Block {

	protected $show_default = 'always';

	public function get_name() {
		return 'cart-trust';
	}

	public function get_title() {
		return 'Cart Trust Badges';
	}

	public function get_icon() {
		return 'shield';
	}

	protected function register_part_controls() {
		$this->start_controls_section( 'section_trust', [ 'label' => 'Badges' ] );
		$r = new \SHELFGRID_BC\Repeater();
		$r->add_control( 'icon', [
			'label'   => 'Icon',
			'type'    => Controls::SELECT,
			'default' => 'shield',
			'options' => [ 'shield' => 'Shield', 'lock' => 'Lock', 'truck' => 'Truck', 'return' => 'Return', 'support' => 'Support', 'gift' => 'Gift', 'check' => 'Check' ],
		] );
		$r->add_control( 'title', [ 'label' => 'Title', 'type' => Controls::TEXT, 'default' => 'Secure payment' ] );
		$r->add_control( 'text', [ 'label' => 'Text', 'type' => Controls::TEXT, 'default' => '' ] );
		$this->add_control( 'items', [
			'label'       => 'Badges',
			'type'        => Controls::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{{ title }}}',
			'item_label'  => 'Badge',
			'default'     => [
				[ '_id' => 't1', 'icon' => 'shield', 'title' => 'Secure payment', 'text' => 'Encrypted checkout' ],
				[ '_id' => 't2', 'icon' => 'return', 'title' => 'Free returns', 'text' => '30 days to change your mind' ],
				[ '_id' => 't3', 'icon' => 'truck', 'title' => 'Fast dispatch', 'text' => 'Ships in 1–2 business days' ],
			],
		] );
		$this->add_control( 'layout', [
			'label'        => 'Layout',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'stack',
			'options'      => [ 'stack' => 'Stacked list', 'row' => 'Row', 'tiles' => 'Tiles' ],
			'prefix_class' => 'shelfgrid-trust--',
		] );
		$this->end_controls_section();

		$w = '{{WRAPPER}}';
		$this->style_section( 'section_trust_style', 'General', function () use ( $w ) {
			$l = "$w .shelfgrid-trust";
			$this->size( 'list_gap', 'Gap', 14, [ $l => 'gap: {{SIZE}}{{UNIT}};' ], [ 'condition' => [ 'layout!' => 'row' ] ] );
			$this->size( 'row_gap_x', 'Gap Between Badges', 28, [ "$w.shelfgrid-trust--row .shelfgrid-trust" => 'column-gap: {{SIZE}}{{UNIT}};' ], [ 'condition' => [ 'layout' => 'row' ] ] );
			$this->size( 'row_gap_y', 'Gap Between Lines', 16, [ "$w.shelfgrid-trust--row .shelfgrid-trust" => 'row-gap: {{SIZE}}{{UNIT}};' ], [ 'condition' => [ 'layout' => 'row' ] ] );
			$this->size( 'tile_min', 'Tile Min Width', 180, [ "$w.shelfgrid-trust--tiles .shelfgrid-trust" => 'grid-template-columns: repeat(auto-fit, minmax({{SIZE}}{{UNIT}}, 1fr));' ], [ 'condition' => [ 'layout' => 'tiles' ] ] );
			$this->size( 'item_gap', 'Icon Gap', 12, [ "$w .shelfgrid-trust__item" => 'gap: {{SIZE}}{{UNIT}};' ] );
		} );
		$this->style_section( 'section_trust_tile_style', 'Tiles', function () use ( $w ) {
			$t = "$w.shelfgrid-trust--tiles .shelfgrid-trust__item";
			$this->sides( 'tile_padding', 'Padding', self::dims( 16, 16, 16, 16 ), $t );
			$this->size( 'tile_border', 'Border Width', 1, [ $t => 'border-style: solid; border-width: {{SIZE}}{{UNIT}};' ] );
			$this->color( 'tile_border_color', 'Border Color', self::LINE, [ $t => 'border-color' ] );
			$this->size( 'tile_radius', 'Rounding', 14, [ $t => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->color( 'card', 'Background', self::CARD, [ $t => 'background-color' ] );
		}, [ 'layout' => 'tiles' ] );
		$this->style_section( 'section_trust_icon_style', 'Icon', function () use ( $w ) {
			$i = "$w .shelfgrid-trust__icon";
			$this->size( 'icon_box', 'Box Size', 40, [ $i => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'icon_size', 'Icon Size', 20, [ "$i .shelfgrid-ico" => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'icon_radius', 'Rounding', 12, [ $i => 'border-radius: {{SIZE}}{{UNIT}};' ], [ 'size_units' => [ 'px', '%' ] ] );
			$this->color( 'icon_bg', 'Background', self::THUMB, [ $i => 'background-color' ] );
			$this->color( 'icon_color', 'Color', self::INK, [ $i => 'color' ] );
		} );
		$this->style_section( 'section_trust_title_style', 'Title', function () use ( $w ) {
			$this->typo( 'trust_text_typo', "$w .shelfgrid-trust__text", 14, '', 1.35 );
			$this->color( 'ink', 'Color', self::INK, [ $w => 'color', "$w .shelfgrid-trust__text strong" => 'color' ] );
		} );
		$this->style_section( 'section_trust_desc_style', 'Text', function () use ( $w ) {
			$s = "$w .shelfgrid-trust__text span";
			$this->typo( 'trust_desc_typo', $s, 13, '', 1.35 );
			$this->color( 'muted', 'Color', self::MUTED, [ $s => 'color' ] );
		} );
	}

	protected function render_part( array $data, array $s ) {
		$items = array_filter( (array) $s['items'], static fn( $i ) => '' !== trim( (string) ( $i['title'] ?? '' ) ) );
		if ( ! $items ) {
			return '';
		}
		$html = '<ul class="shelfgrid-trust shelfgrid-d-flex">';
		foreach ( $items as $i ) {
			$html .= '<li class="shelfgrid-trust__item shelfgrid-d-flex"><span class="shelfgrid-trust__icon shelfgrid-d-inline-flex">' . self::icon( isset( self::ICONS[ $i['icon'] ?? '' ] ) ? $i['icon'] : 'shield' ) . '</span>'
				. '<span class="shelfgrid-trust__text shelfgrid-d-flex"><strong>' . esc_html( $i['title'] ) . '</strong>' . ( '' !== (string) ( $i['text'] ?? '' ) ? '<span>' . esc_html( $i['text'] ) . '</span>' : '' ) . '</span></li>';
		}
		return $html . '</ul>';
	}
}

/* ========================================================================
 * Empty cart.
 * ===================================================================== */

class Cart_Empty_Block extends Cart_Part_Block {

	protected $show_default = '';

	public function get_name() {
		return 'cart-empty';
	}

	public function get_title() {
		return 'Cart Empty State';
	}

	public function get_icon() {
		return 'cart';
	}

	protected function register_part_controls() {
		$this->start_controls_section( 'section_empty', [ 'label' => 'Empty Cart' ] );
		$this->add_control( 'empty_note', [ 'type' => Controls::RAW_HTML, 'raw' => 'Shown only while the cart is empty.' ] );
		$this->add_control( 'heading', [ 'label' => 'Heading', 'type' => Controls::TEXT, 'default' => 'Your cart is empty' ] );
		$this->add_control( 'text', [ 'label' => 'Text', 'type' => Controls::TEXTAREA, 'default' => 'Nothing here yet. Have a look around, the new arrivals are a good place to start.' ] );
		$this->add_control( 'button', [ 'label' => 'Button', 'type' => Controls::TEXT, 'default' => 'Start shopping' ] );
		$this->add_control( 'link', [ 'label' => 'Button Link', 'type' => Controls::URL, 'placeholder' => 'Shop page when empty' ] );
		$this->add_control( 'source', [
			'label'     => 'Products Below',
			'type'      => Controls::SELECT,
			'default'   => 'best_selling',
			'options'   => [ 'none' => 'None', 'best_selling' => 'Best sellers', 'featured' => 'Featured', 'on_sale' => 'On sale', 'newest' => 'Newest' ],
			'separator' => 'before',
		] );
		$this->add_control( 'products_heading', [ 'label' => 'Products Heading', 'type' => Controls::TEXT, 'default' => 'Popular right now', 'condition' => [ 'source!' => 'none' ] ] );
		$this->add_control( 'count', [ 'label' => 'Products', 'type' => Controls::NUMBER, 'inline' => true, 'default' => 4, 'min' => 1, 'max' => 12, 'condition' => [ 'source!' => 'none' ] ] );
		$this->add_responsive_control( 'columns', [
			'label'          => 'Columns',
			'type'           => Controls::NUMBER,
			'inline'         => true,
			'default'        => 4,
			'tablet_default' => 3,
			'mobile_default' => 2,
			'min'            => 1,
			'max'            => 6,
			'condition'      => [ 'source!' => 'none' ],
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-xs__grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
		] );
		$this->end_controls_section();

		$w   = '{{WRAPPER}}';
		$btn = "$w .shelfgrid-ce__btn, $w .shelfgrid-ce__btn:focus";
		$bth = "$w a.shelfgrid-ce__btn:hover";
		$this->style_section( 'section_empty_style', 'General', function () use ( $w ) {
			$this->color( 'ink', 'Text', self::INK, [ $w => 'color' ] );
			$this->sides( 'ce_padding', 'Padding', self::dims( 24, 0, 24, 0 ), "$w .shelfgrid-ce" );
		} );
		$this->style_section( 'section_empty_art_style', 'Illustration', function () use ( $w ) {
			$this->size( 'art_size', 'Size', 132, [ "$w .shelfgrid-ce__art svg" => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ] );
			$this->color( 'accent', 'Line Color', self::INK, [ "$w .shelfgrid-ce__bag, $w .shelfgrid-ce__handle, $w .shelfgrid-ce__mouth" => 'stroke', "$w .shelfgrid-ce__eye" => 'fill' ] );
			$this->color( 'art_halo', 'Circle', self::THUMB, [ "$w .shelfgrid-ce__halo" => 'fill' ] );
			$this->color( 'art_bag', 'Bag Fill', '#fff', [ "$w .shelfgrid-ce__bag" => 'fill' ] );
			$this->number_slider( 'art_stroke', 'Line Width', 3, 1, 6, 0.5, [ "$w .shelfgrid-ce__bag, $w .shelfgrid-ce__handle, $w .shelfgrid-ce__mouth" => 'stroke-width: {{SIZE}};' ] );
		} );
		$this->style_section( 'section_empty_title_style', 'Heading', function () use ( $w ) {
			$t = "$w .shelfgrid-ce__title";
			$this->typo( 'heading_typography', $t, 28, '800' );
			$this->color( 'title_color', 'Color', self::INK, [ $t => 'color' ] );
			$this->sides( 'title_margin', 'Margin', self::dims( 14, 0, 6, 0 ), $t, 'margin' );
		}, [ 'heading!' => '' ] );
		$this->style_section( 'section_empty_text_style', 'Text', function () use ( $w ) {
			$t = "$w .shelfgrid-ce__text";
			$this->typo( 'text_typo', $t, 15 );
			$this->color( 'text_color', 'Color', self::MUTED, [ $t => 'color' ] );
			$this->size( 'text_width', 'Max Width', 440, [ $t => 'max-width: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'text_spacing', 'Space Below', 20, [ $t => 'margin: 0 0 {{SIZE}}{{UNIT}};' ] );
		}, [ 'text!' => '' ] );
		$this->style_section( 'section_empty_btn_style', 'Button', function () use ( $btn, $bth ) {
			$this->size( 'btn_height', 'Height', 50, [ $btn => 'min-height: {{SIZE}}{{UNIT}};' ] );
			$this->sides( 'btn_padding', 'Padding', self::dims( 0, 28, 0, 28 ), $btn );
			$this->size( 'btn_radius', 'Rounding', 999, [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ] );
			$this->typo( 'btn_typo', $btn, null, '700' );
			$this->state_tabs( 'btn_tabs', [
				'normal' => [ 'Normal', function () {
					$this->add_control( 'btn_note', [ 'type' => Controls::RAW_HTML, 'raw' => 'Background and text: the Add Button colours (Product Cards).' ] );
				} ],
				'hover'  => [ 'Hover', function () use ( $bth ) {
					$this->color( 'btn_hover', 'Background', '#000', [ $bth => 'background-color' ] );
					$this->color( 'btn_hover_ink', 'Color', '', [ $bth => 'color' ], [ 'description' => 'Empty uses the normal text colour.' ] );
				} ],
			] );
		}, [ 'button!' => '' ] );
		$this->style_section( 'section_empty_products_style', 'Products', function () use ( $w ) {
			$t = "$w .shelfgrid-xs__title";
			$this->size( 'products_spacing', 'Space Above', 44, [ "$w .shelfgrid-ce__products" => 'margin-top: {{SIZE}}{{UNIT}};' ] );
			$this->size( 'grid_gap', 'Gap Between Cards', 14, [ "$w .shelfgrid-xs__grid" => 'gap: {{SIZE}}{{UNIT}};' ], [ 'responsive' => true ] );
			$this->typo( 'products_heading_typo', $t, 20, '700' );
			$this->color( 'products_heading_color', 'Heading Color', self::INK, [ $t => 'color' ] );
			$this->size( 'products_heading_spacing', 'Heading Space Below', 14, [ $t => 'margin: 0 0 {{SIZE}}{{UNIT}};' ] );
		}, [ 'source!' => 'none' ] );
		// The Add Button colours also paint the Start Shopping button.
		$this->add_mini_card_style_controls( [ 'btn' => [ $btn => 'background-color' ], 'btn_ink' => [ $btn => 'color' ] ], false, [], [ 'source!' => 'none' ] );
	}

	protected function render( $content = '' ) {
		$data = Cart_Data::get();
		if ( ! $data['empty'] ) {
			if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) {
				echo '<p class="shelfgrid-cart-hidden-note">' . esc_html__( 'Cart Empty State — shown when the cart is empty. Switch the preview to "An empty cart" in the Cart Design box to edit it.', 'shelfgrid' ) . '</p>';
			}
			return;
		}
		echo $this->render_part( $data, $this->settings ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped below.
	}

	protected function render_part( array $data, array $s ) {
		$url  = ! empty( $s['link']['url'] ) ? $s['link']['url'] : $data['shop_url'];
		$html = '<div class="shelfgrid-ce shelfgrid-d-flex">'
			. '<div class="shelfgrid-ce__art" aria-hidden="true"><svg viewBox="0 0 120 120" fill="none"><circle cx="60" cy="60" r="56" class="shelfgrid-ce__halo"/><path d="M36 46h48l-4 40H40z" class="shelfgrid-ce__bag"/><path d="M48 46v-6a12 12 0 0 1 24 0v6" class="shelfgrid-ce__handle"/><circle cx="52" cy="62" r="2.5" class="shelfgrid-ce__eye"/><circle cx="68" cy="62" r="2.5" class="shelfgrid-ce__eye"/><path d="M53 74c4-3 10-3 14 0" class="shelfgrid-ce__mouth"/></svg></div>'
			. ( '' !== $s['heading'] ? '<h2 class="shelfgrid-ce__title">' . esc_html( $s['heading'] ) . '</h2>' : '' )
			. ( '' !== $s['text'] ? '<p class="shelfgrid-ce__text">' . esc_html( $s['text'] ) . '</p>' : '' )
			. ( '' !== $s['button'] ? '<a class="shelfgrid-ce__btn" href="' . esc_url( $url ) . '">' . esc_html( $s['button'] ) . '</a>' : '' );
		if ( 'none' !== $s['source'] ) {
			$cards = self::product_cards_html( self::source_ids( $s['source'], max( 1, (int) $s['count'] ) ), $data );
			if ( '' !== $cards ) {
				$html .= '<section class="shelfgrid-xs shelfgrid-ce__products">' . ( '' !== $s['products_heading'] ? '<h2 class="shelfgrid-xs__title">' . esc_html( $s['products_heading'] ) . '</h2>' : '' ) . '<ul class="shelfgrid-xs__grid">' . $cards . '</ul></section>';
			}
		}
		return $html . '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		foreach ( [ Cart_Design_Block::class, Cart_Steps_Block::class, Cart_Items_Block::class, Cart_Summary_Block::class, Cart_Coupon_Block::class, Cart_Shipping_Bar_Block::class, Cart_Cross_Sells_Block::class, Cart_Trust_Block::class, Cart_Empty_Block::class ] as $class ) {
			$plugin->register_block( new $class() );
		}
	}
);
