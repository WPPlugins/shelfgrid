<?php
/**
 * Thank You blocks: the parts of an order received design (ShelfGrid → Thank You Designs).
 * Each renders the order on the page (Thankyou_Designs::order(); in the editor, the design's
 * preview order). Texts accept {first_name}, {name}, {order_number}, {email}, {total}, {date},
 * {payment_method}, {items}.
 *
 *   shelfgrid/woo-ty-hero             big confirmation: animated check, optional confetti, status-aware text
 *   shelfgrid/woo-ty-overview         order number (copy), date, total, payment, email, delivery
 *   shelfgrid/woo-ty-timeline         "What happens next": placed → preparing → shipped → delivered, with
 *                                an estimated delivery window, following the order status
 *   shelfgrid/woo-ty-items            items with photos, then the order totals
 *   shelfgrid/woo-ty-addresses        billing / shipping address cards
 *   shelfgrid/woo-ty-payment          the gateway's own instructions (bank details, cash on delivery …)
 *   shelfgrid/woo-ty-account          guest → account in one click (set-password email) / account links
 *   shelfgrid/woo-ty-actions          continue shopping, view order, print receipt, contact
 *   shelfgrid/woo-ty-recommendations  upsells / cross-sells of what was bought (or best sellers)
 *   shelfgrid/woo-ty-feedback         one-question survey: rating or "how did you hear about us"
 *   shelfgrid/woo-ty-coupon           a next-order code with a copy button
 *
 * Research applied (Baymard on confirmation pages, practitioner write-ups): make it no dead end,
 * remove post-purchase anxiety first (clear confirmation, receipt email, what happens next), then
 * offer the secondary actions this page suits best: account creation offered (not forced) after
 * purchase, recommendations, a single survey question; next-order codes kept restrained.
 *
 * Style tabs are organised by part (General / Card first, then one section per visible part).
 * Every colour, size and spacing is a control default written per block into the post CSS;
 * thankyou-blocks.css keeps behaviour and structure only. Colour controls several parts share
 * (ink, muted, line, accent, card …) keep their ids from saved designs and write the real
 * property on every part that used the old variable.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\Block_Base;
use SHELFGRID\Cart_Designs;
use SHELFGRID\Thankyou_Designs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class Ty_Part_Block extends Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	/** Default colours of the thank-you look. */
	const INK    = '#111827';
	const MUTED  = '#6b7280';
	const LINE   = '#e5e7eb';
	const ACCENT = '#16a34a';

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ Cart_Designs::STYLE, Thankyou_Designs::STYLE ] );
	}

	public function get_category() {
		return 'shelfgrid-woo-ty';
	}

	public function get_keywords() {
		return [ 'thank you', 'order received', 'confirmation', 'woocommerce', 'shelfgrid' ];
	}

	/** @return string Markup (escaped). */
	abstract protected function render_part( \WC_Order $order, array $s );

	protected function render( $content = '' ) {
		$order = Thankyou_Designs::order();
		if ( ! $order ) {
			if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) {
				echo '<p class="shelfgrid-ty-note">' . esc_html( $this->get_title() . ' — place an order to preview it here.' ) . '</p>';
			}
			return;
		}
		echo $this->render_part( $order, $this->settings ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in render_part().
	}

	/* ---------------------------------------------------------------------
	 * Control helpers.
	 * ------------------------------------------------------------------ */

	/** COLOR control; $map is selector => declarations with {{VALUE}}. */
	protected function color( $id, $label, $default, array $map, array $extra = [] ) {
		$this->add_control( $id, $extra + [
			'label'     => $label,
			'type'      => Controls::COLOR,
			'default'   => $default,
			'selectors' => $map,
		] );
	}

	/** px SLIDER control (responsive with $extra['responsive']). */
	protected function slider( $id, $label, $default, array $map, $max = 100, array $extra = [] ) {
		$responsive = ! empty( $extra['responsive'] );
		unset( $extra['responsive'] );
		$args = $extra + [
			'label'      => $label,
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => $max ] ],
			'default'    => null === $default ? [] : self::px( $default ),
			'selectors'  => $map,
		];
		if ( $responsive ) {
			$this->add_responsive_control( $id, $args );
		} else {
			$this->add_control( $id, $args );
		}
	}

	/** px DIMENSIONS control (padding / margin). */
	protected function box( $id, $label, array $default, $selector, $prop = 'padding', array $extra = [] ) {
		$this->add_responsive_control( $id, $extra + [
			'label'      => $label,
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( ...$default ),
			'selectors'  => [ $selector => $prop . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
	}

	/** Typography group: size (px or a full value array), weight, line height (em), more fields. */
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

	/** Letter spacing (em) field default. */
	protected static function ls( $em ) {
		return [ 'letter_spacing' => [ 'default' => [ 'size' => $em, 'unit' => 'em' ] ] ];
	}

	protected function heading_line( $id, $label ) {
		$this->add_control( $id, [ 'label' => $label, 'type' => Controls::HEADING, 'separator' => 'before' ] );
	}

	/* ---------------------------------------------------------------------
	 * Shared sections.
	 * ------------------------------------------------------------------ */

	/**
	 * General section of a boxed part: Card Frame switch, background, border, radius, padding and
	 * the block's own colours ($colors: id => [ label, default, map ]).
	 */
	protected function add_card_section( $box, array $colors = [], $more = null ) {
		$framed = '{{WRAPPER}}.shelfgrid-ty--frame-yes ' . $box;
		$this->start_controls_section( 'section_card_style', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'frame', [ 'label' => 'Card Frame', 'type' => Controls::SWITCHER, 'default' => 'yes', 'prefix_class' => 'shelfgrid-ty--frame-' ] );
		$this->color( 'card', 'Background', '#ffffff', [ $framed => 'background: {{VALUE}};' ] + ( $colors['card'] ?? [] ), [ 'condition' => [ 'frame' => 'yes' ] ] );
		$this->color( 'line', 'Lines / Border', self::LINE, [ $framed => 'border-color: {{VALUE}};' ] + ( $colors['line'] ?? [] ) );
		$this->slider( 'radius', 'Radius', 16, [ $framed => 'border-radius: {{SIZE}}{{UNIT}};' ] + ( $colors['radius'] ?? [] ), 32, [ 'condition' => [ 'frame' => 'yes' ] ] );
		$this->box( 'card_padding', 'Padding', [ 22, 22, 22, 22 ], $framed, 'padding', [ 'condition' => [ 'frame' => 'yes' ] ] );
		$this->color( 'ink', 'Text', self::INK, [ '{{WRAPPER}}, {{WRAPPER}} .shelfgrid-ty-h' => 'color: {{VALUE}};' ] + ( $colors['ink'] ?? [] ), [ 'separator' => 'before' ] );
		$this->color( 'muted', 'Secondary Text', self::MUTED, $colors['muted'] ?? [] );
		if ( isset( $colors['accent'] ) ) {
			$this->color( 'accent', 'Accent', self::ACCENT, $colors['accent'] );
		}
		if ( $more ) {
			$more();
		}
		$this->end_controls_section();
	}

	/** Heading section of a part's own heading (.shelfgrid-ty-h). */
	protected function add_ty_heading_section( $condition = [], $label = 'Heading' ) {
		$h = '{{WRAPPER}} .shelfgrid-ty-h';
		$this->start_controls_section( 'section_heading_style', [ 'label' => $label, 'tab' => Controls::TAB_STYLE ] + ( $condition ? [ 'condition' => $condition ] : [] ) );
		$this->typo( 'heading_typography', $h, 18, '700', 1.3 );
		$this->color( 'heading_color', 'Color', '', [ $h => 'color: {{VALUE}};' ], [ 'description' => 'Empty uses the Text colour.' ] );
		$this->slider( 'heading_spacing', 'Space Below', 14, [ $h => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 40 );
		$this->end_controls_section();
	}

	/** Buttons section (.shelfgrid-ty-btn and its ghost / link variants). */
	protected function add_button_section( $label = 'Button' ) {
		$w     = '{{WRAPPER}}';
		$btn   = "$w .shelfgrid-ty-btn, $w .shelfgrid-ty-btn:focus";
		$this->start_controls_section( 'section_button_style', [ 'label' => $label, 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'btn_typography', "$btn, $w .shelfgrid-ty-btn:hover", 15, '700', 1.2 );
		$this->slider( 'btn_height', 'Height', 48, [ $btn => 'min-height: {{SIZE}}{{UNIT}};' ], 80 );
		$this->box( 'btn_padding', 'Padding', [ 0, 24, 0, 24 ], $btn );
		$this->slider( 'btn_radius', 'Radius', 999, [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ], 999 );
		$this->start_controls_tabs( 'btn_state_tabs' );
		$this->start_controls_tab( 'btn_tab_normal', [ 'label' => 'Normal' ] );
		$this->color( 'btn', 'Background', self::INK, [ $btn => 'border-color: {{VALUE}}; background: {{VALUE}};' ] );
		$this->color( 'btn_ink', 'Text', '#ffffff', [ "$btn, $w .shelfgrid-ty-btn:hover" => 'color: {{VALUE}};' ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'btn_tab_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'btn_hover_opacity', [
			'label'     => 'Opacity',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 1, 'step' => 0.01 ] ],
			'default'   => [ 'size' => 0.88, 'unit' => 'px' ],
			'selectors' => [ $w . ' .shelfgrid-ty-btn:hover' => 'opacity: {{SIZE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	/** Ghost / link button selectors; :is(*, :hover, :focus) lifts them over the main button's rules. */
	const GHOST = ' .shelfgrid-ty-btn.shelfgrid-ty-btn--ghost:is(*, :hover, :focus)';
	const LINK  = ' .shelfgrid-ty-btn.shelfgrid-ty-btn--link:is(*, :hover, :focus)';

	/** Colour map entries for the buttons' ghost / link variants and focus ring. */
	protected static function button_ink_map() {
		$w = '{{WRAPPER}}';
		return [
			$w . self::GHOST . ', ' . $w . self::LINK => 'color: {{VALUE}};',
			"$w .shelfgrid-ty-btn:focus-visible"      => 'outline-color: {{VALUE}};',
		];
	}

	protected static function button_line_map() {
		return [ '{{WRAPPER}}' . self::GHOST => 'border-color: {{VALUE}};' ];
	}

	protected function heading_html( $text, \WC_Order $order ) {
		return '' !== (string) $text ? '<h3 class="shelfgrid-ty-h">' . esc_html( Thankyou_Designs::tokens( $text, $order ) ) . '</h3>' : '';
	}

	protected static function icon( $name ) {
		return Cart_Part_Block::icon( $name );
	}

	protected static function awaiting_payment( \WC_Order $order ) {
		return $order->has_status( [ 'pending', 'on-hold' ] );
	}
}

/* ========================================================================
 * Hero.
 * ===================================================================== */

class Ty_Hero_Block extends Ty_Part_Block {

	public function get_name() {
		return 'ty-hero';
	}

	public function get_title() {
		return 'Thank You Hero';
	}

	public function get_icon() {
		return 'yes-alt';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_hero', [ 'label' => 'Hero' ] );
		$this->add_control( 'eyebrow', [ 'label' => 'Small Line Above', 'type' => Controls::TEXT, 'default' => 'Order #{order_number} confirmed' ] );
		$this->add_control( 'heading', [ 'label' => 'Heading', 'type' => Controls::TEXT, 'default' => 'Thank you, {first_name}!' ] );
		$this->add_control( 'tag', [ 'label' => 'Heading Tag', 'type' => Controls::SELECT, 'inline' => true, 'default' => 'h2', 'options' => [ 'h1' => 'H1', 'h2' => 'H2', 'div' => 'div' ] ] );
		$this->add_control( 'text', [ 'label' => 'Text', 'type' => Controls::TEXTAREA, 'default' => 'We’ve got your order and we’re getting it ready. A confirmation is on its way to {email}.' ] );
		$this->add_control( 'awaiting_text', [
			'label'       => 'Text While Awaiting Payment',
			'type'        => Controls::TEXTAREA,
			'default'     => 'Your order is reserved. We’ll start preparing it as soon as your payment arrives — the details are below.',
			'description' => 'For bank transfer / cheque orders (on hold).',
		] );
		$this->add_control( 'icon_style', [
			'label'        => 'Icon',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'check',
			'options'      => [ 'check' => 'Animated check', 'bag' => 'Shopping bag', 'none' => 'None' ],
		] );
		$this->add_control( 'confetti', [ 'label' => 'Confetti Burst', 'type' => Controls::SWITCHER, 'default' => '', 'description' => 'Plays once; skipped for reduced motion.' ] );
		$this->add_control( 'align', [
			'label'        => 'Alignment',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'center',
			'options'      => [ 'center' => 'Center', 'left' => 'Left' ],
			'prefix_class' => 'shelfgrid-tyh--',
		] );
		$this->end_controls_section();

		$w     = '{{WRAPPER}}';
		$icon  = $w . ' .shelfgrid-tyh__icon';
		$eye   = $w . ' .shelfgrid-tyh__eyebrow';
		$title = $w . ' .shelfgrid-tyh__title';
		$text  = $w . ' .shelfgrid-tyh__text';
		$wait  = $w . ' .shelfgrid-tyh.is-awaiting';

		$this->start_controls_section( 'section_hero_style', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->color( 'accent', 'Icon / Accent', self::ACCENT, [
			$icon                          => 'background: color-mix(in srgb, {{VALUE}} 12%, transparent); color: {{VALUE}};',
			$w . ' .shelfgrid-tyh__icon--check svg' => 'stroke: {{VALUE}};',
			$eye                           => 'color: {{VALUE}};',
		] );
		$this->color( 'awaiting_color', 'Awaiting Payment', '#d97706', [
			$wait . ' .shelfgrid-tyh__icon'             => 'background: color-mix(in srgb, #f59e0b 14%, transparent); color: {{VALUE}};',
			$wait . ' .shelfgrid-tyh__icon--check svg'  => 'stroke: {{VALUE}};',
			$wait . ' .shelfgrid-tyh__eyebrow'          => 'color: {{VALUE}};',
		], [ 'description' => 'Icon and small line of bank transfer / cheque orders.' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_icon_style', [ 'label' => 'Icon', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'icon_style!' => 'none' ] ] );
		$this->slider( 'icon_size', 'Circle Size', 76, [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 160 );
		$this->slider( 'icon_glyph', 'Icon Size', 52, [ $w . ' .shelfgrid-tyh__icon--check svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 120, [ 'condition' => [ 'icon_style' => 'check' ] ] );
		$this->slider( 'bag_size', 'Icon Size', 36, [ $icon . ' .shelfgrid-ico' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 100, [ 'condition' => [ 'icon_style' => 'bag' ] ] );
		$this->slider( 'icon_spacing', 'Space Below', 18, [ $w . ' .shelfgrid-tyh__badge' => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 60 );
		$this->end_controls_section();

		$this->start_controls_section( 'section_eyebrow_style', [ 'label' => 'Small Line', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'eyebrow!' => '' ] ] );
		$this->typo( 'eyebrow_typography', $eye, 13, '700', null, self::ls( 0.08 ) + [ 'text_transform' => [ 'default' => 'uppercase' ] ] );
		$this->color( 'eyebrow_color', 'Color', '', [ $eye => 'color: {{VALUE}};' ], [ 'description' => 'Empty uses the accent.' ] );
		$this->slider( 'eyebrow_spacing', 'Space Below', 6, [ $eye => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 40 );
		$this->end_controls_section();

		$this->start_controls_section( 'section_title_style', [ 'label' => 'Heading', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'heading_typography', $title, [ 'size' => 'clamp(28px, 4vw, 42px)', 'unit' => 'custom' ], '800', 1.15 );
		$this->color( 'ink', 'Color', self::INK, [ "$w, $title" => 'color: {{VALUE}};' ] );
		$this->slider( 'title_spacing', 'Space Below', 10, [ $title => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 40 );
		$this->end_controls_section();

		$this->start_controls_section( 'section_text_style', [ 'label' => 'Text', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'text_typography', $text, 17, '', 1.55 );
		$this->color( 'muted', 'Color', self::MUTED, [ $text => 'color: {{VALUE}};' ] );
		$this->slider( 'text_width', 'Max Width', 560, [ $text => 'max-width: {{SIZE}}{{UNIT}};' ], 1200 );
		$this->end_controls_section();
	}

	protected function render_part( \WC_Order $order, array $s ) {
		$tag  = in_array( $s['tag'], [ 'h1', 'h2', 'div' ], true ) ? $s['tag'] : 'h2';
		$text = self::awaiting_payment( $order ) && '' !== $s['awaiting_text'] ? $s['awaiting_text'] : $s['text'];
		$icon = '';
		if ( 'check' === $s['icon_style'] ) {
			$icon = '<span class="shelfgrid-tyh__icon shelfgrid-d-inline-flex shelfgrid-tyh__icon--check" aria-hidden="true"><svg viewBox="0 0 52 52"><circle class="shelfgrid-tyh__ring" cx="26" cy="26" r="24"/><path class="shelfgrid-tyh__tick" d="M15 27l7 7 15-16"/></svg></span>';
		} elseif ( 'bag' === $s['icon_style'] ) {
			$icon = '<span class="shelfgrid-tyh__icon shelfgrid-d-inline-flex" aria-hidden="true">' . self::icon( 'bag' ) . '</span>';
		}
		$confetti = '';
		if ( 'yes' === $s['confetti'] ) {
			$colors = [ '#f43f5e', '#f59e0b', '#22c55e', '#3b82f6', '#a855f7', '#14b8a6' ];
			for ( $i = 0; $i < 18; $i++ ) {
				$angle     = $i * 20 + ( $i % 3 ) * 7;
				$dist      = 90 + ( $i * 37 ) % 70;
				$confetti .= '<i style="--a:' . $angle . 'deg;--d:' . $dist . 'px;--c:' . $colors[ $i % 6 ] . ';--r:' . ( ( $i * 53 ) % 360 ) . 'deg;--t:' . ( 0.05 * ( $i % 5 ) ) . 's"></i>';
			}
			$confetti = '<span class="shelfgrid-tyh__confetti" aria-hidden="true">' . $confetti . '</span>';
		}
		return '<div class="shelfgrid-tyh shelfgrid-d-flex' . ( self::awaiting_payment( $order ) ? ' is-awaiting' : '' ) . '">'
			. '<div class="shelfgrid-tyh__badge">' . $icon . $confetti . '</div>'
			. ( '' !== $s['eyebrow'] ? '<p class="shelfgrid-tyh__eyebrow">' . esc_html( Thankyou_Designs::tokens( $s['eyebrow'], $order ) ) . '</p>' : '' )
			. '<' . $tag . ' class="shelfgrid-tyh__title">' . esc_html( Thankyou_Designs::tokens( $s['heading'], $order ) ) . '</' . $tag . '>'
			. ( '' !== $text ? '<p class="shelfgrid-tyh__text">' . esc_html( Thankyou_Designs::tokens( $text, $order ) ) . '</p>' : '' )
			. '</div>';
	}
}

/* ========================================================================
 * Overview.
 * ===================================================================== */

class Ty_Overview_Block extends Ty_Part_Block {

	public function get_name() {
		return 'ty-overview';
	}

	public function get_title() {
		return 'Thank You Order Overview';
	}

	public function get_icon() {
		return 'clipboard';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_ov', [ 'label' => 'Overview' ] );
		foreach ( [ 'number' => 'Order Number', 'date' => 'Date', 'total' => 'Total', 'payment' => 'Payment Method', 'email' => 'Email', 'delivery' => 'Delivery Method' ] as $id => $label ) {
			$this->add_control( 'show_' . $id, [ 'label' => $label, 'type' => Controls::SWITCHER, 'default' => 'email' === $id ? '' : 'yes' ] );
		}
		$this->add_control( 'layout', [
			'label'        => 'Layout',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'tiles',
			'options'      => [ 'tiles' => 'Tiles', 'inline' => 'One line' ],
			'prefix_class' => 'shelfgrid-tyo--',
			'separator'    => 'before',
		] );
		$this->end_controls_section();

		$w      = '{{WRAPPER}}';
		$item   = $w . ' .shelfgrid-tyo__item';
		$tiles  = $w . ':not(.shelfgrid-tyo--inline) .shelfgrid-tyo__item';
		$framed = $w . '.shelfgrid-ty--frame-yes:not(.shelfgrid-tyo--inline) .shelfgrid-tyo__item';
		$plain  = $w . ':not(.shelfgrid-ty--frame-yes):not(.shelfgrid-tyo--inline) .shelfgrid-tyo__item';
		$copy   = "$w .shelfgrid-tyo__copy, $w .shelfgrid-tyo__copy:hover, $w .shelfgrid-tyo__copy:focus";

		$this->start_controls_section( 'section_card_style', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->slider( 'tile_min', 'Min Tile Width', 150, [ "$w:not(.shelfgrid-tyo--inline) .shelfgrid-tyo" => 'grid-template-columns: repeat(auto-fit, minmax({{SIZE}}{{UNIT}}, 1fr));' ], 400, [ 'condition' => [ 'layout' => 'tiles' ] ] );
		$this->slider( 'tile_gap', 'Gap', 10, [ "$w:not(.shelfgrid-tyo--inline) .shelfgrid-tyo" => 'gap: {{SIZE}}{{UNIT}};' ], 40, [ 'condition' => [ 'layout' => 'tiles' ] ] );
		$this->color( 'ink', 'Text', self::INK, [
			$w                                   => 'color: {{VALUE}};',
			$w . ' .shelfgrid-tyo__value'        => 'color: {{VALUE}};',
			$plain                               => 'background: color-mix(in srgb, {{VALUE}} 4%, transparent);',
			$w . ' .shelfgrid-tyo__copy:hover'   => 'background: color-mix(in srgb, {{VALUE}} 8%, transparent); color: {{VALUE}};',
		] );
		$this->color( 'muted', 'Secondary Text', self::MUTED, [
			$w . ' .shelfgrid-tyo__label' => 'color: {{VALUE}};',
			"$w .shelfgrid-tyo__copy, $w .shelfgrid-tyo__copy:focus" => 'color: {{VALUE}};',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_tile_style', [ 'label' => 'Tiles', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'frame', [ 'label' => 'Card Frame', 'type' => Controls::SWITCHER, 'default' => 'yes', 'prefix_class' => 'shelfgrid-ty--frame-' ] );
		$this->color( 'card', 'Background', '#ffffff', [ $framed => 'background: {{VALUE}};' ], [ 'condition' => [ 'frame' => 'yes' ] ] );
		$this->color( 'line', 'Lines / Border', self::LINE, [
			$framed => 'border-color: {{VALUE}};',
			$w . '.shelfgrid-tyo--inline .shelfgrid-tyo__item + .shelfgrid-tyo__item' => 'border-left-color: {{VALUE}};',
		] );
		$this->slider( 'radius', 'Radius', 16, [ $tiles => 'border-radius: calc({{SIZE}}{{UNIT}} * .75);' ], 32, [ 'condition' => [ 'layout' => 'tiles' ], 'description' => 'Tiles use three quarters of it.' ] );
		$this->box( 'tile_padding', 'Padding', [ 14, 16, 14, 16 ], $item );
		$this->slider( 'tile_lines_gap', 'Space Between Lines', 4, [ $item => 'gap: {{SIZE}}{{UNIT}};' ], 30 );
		$this->end_controls_section();

		$this->start_controls_section( 'section_label_style', [ 'label' => 'Labels', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'label_typography', $w . ' .shelfgrid-tyo__label', 12, '600', null, self::ls( 0.04 ) + [ 'text_transform' => [ 'default' => 'uppercase' ] ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_value_style', [ 'label' => 'Values', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'value_typography', $w . ' .shelfgrid-tyo__value', 16, '700' );
		$this->end_controls_section();

		$this->start_controls_section( 'section_copy_style', [ 'label' => 'Copy Button', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_number' => 'yes' ] ] );
		$this->slider( 'copy_size', 'Icon Size', 16, [ $w . ' .shelfgrid-tyo__copy .shelfgrid-ico' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 40 );
		$this->slider( 'copy_padding', 'Padding', 4, [ $copy => 'padding: {{SIZE}}{{UNIT}};' ], 20 );
		$this->slider( 'copy_radius', 'Radius', 6, [ $copy => 'border-radius: {{SIZE}}{{UNIT}};' ], 30 );
		$this->end_controls_section();
	}

	protected function render_part( \WC_Order $order, array $s ) {
		$rows = [];
		if ( 'yes' === $s['show_number'] ) {
			$rows[] = [ __( 'Order number', 'shelfgrid' ), '<span class="shelfgrid-tyo__num">' . esc_html( $order->get_order_number() ) . '</span><button type="button" class="shelfgrid-tyo__copy" data-shelfgrid-copy="' . esc_attr( $order->get_order_number() ) . '" aria-label="' . esc_attr__( 'Copy order number', 'shelfgrid' ) . '">' . self::icon( 'copy' ) . '</button>' ];
		}
		if ( 'yes' === $s['show_date'] ) {
			$rows[] = [ __( 'Date', 'shelfgrid' ), esc_html( wc_format_datetime( $order->get_date_created() ) ) ];
		}
		if ( 'yes' === $s['show_total'] ) {
			$rows[] = [ __( 'Total', 'shelfgrid' ), wp_kses_post( $order->get_formatted_order_total() ) ];
		}
		if ( 'yes' === $s['show_payment'] && $order->get_payment_method_title() ) {
			$rows[] = [ __( 'Payment', 'shelfgrid' ), esc_html( $order->get_payment_method_title() ) ];
		}
		if ( 'yes' === $s['show_email'] && $order->get_billing_email() ) {
			$rows[] = [ __( 'Email', 'shelfgrid' ), esc_html( $order->get_billing_email() ) ];
		}
		if ( 'yes' === $s['show_delivery'] && $order->get_shipping_method() ) {
			$rows[] = [ __( 'Delivery', 'shelfgrid' ), esc_html( $order->get_shipping_method() ) ];
		}
		$html = '<ul class="shelfgrid-tyo">';
		foreach ( $rows as [ $label, $value ] ) {
			$html .= '<li class="shelfgrid-tyo__item shelfgrid-d-flex"><span class="shelfgrid-tyo__label">' . esc_html( $label ) . '</span><span class="shelfgrid-tyo__value shelfgrid-d-flex">' . $value . '</span></li>';
		}
		return $html . '</ul>';
	}
}

/* ========================================================================
 * Timeline.
 * ===================================================================== */

class Ty_Timeline_Block extends Ty_Part_Block {

	public function get_name() {
		return 'ty-timeline';
	}

	public function get_title() {
		return 'Thank You What Happens Next';
	}

	public function get_icon() {
		return 'clock';
	}

	const STEPS = [
		1 => [ 'Order confirmed', 'We sent a confirmation to {email}.' ],
		2 => [ 'Preparing your order', 'We’re picking and packing your items.' ],
		3 => [ 'On its way', 'You’ll get a tracking link by email when it ships.' ],
		4 => [ 'Delivered', 'Estimated arrival: {eta}.' ],
	];

	protected function register_controls() {
		$this->start_controls_section( 'section_tl', [ 'label' => 'Timeline' ] );
		$this->add_control( 'heading', [ 'label' => 'Heading', 'type' => Controls::TEXT, 'default' => 'What happens next' ] );
		foreach ( self::STEPS as $n => [ $title, $text ] ) {
			$this->add_control( 'step' . $n . '_title', [ 'label' => 'Step ' . $n, 'type' => Controls::TEXT, 'default' => $title, 'separator' => 'before' ] );
			$this->add_control( 'step' . $n . '_text', [ 'label' => 'Step ' . $n . ' Text', 'type' => Controls::TEXT, 'default' => $text ] );
		}
		$this->add_control( 'awaiting_title', [ 'label' => 'First Step While Awaiting Payment', 'type' => Controls::TEXT, 'default' => 'Waiting for your payment', 'separator' => 'before' ] );
		$this->add_control( 'awaiting_text', [ 'label' => 'Its Text', 'type' => Controls::TEXT, 'default' => 'We’ll start as soon as it arrives.' ] );
		$this->add_control( 'eta_heading', [ 'label' => 'Delivery Estimate ({eta})', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'handling_days', [ 'label' => 'Handling (business days)', 'type' => Controls::NUMBER, 'inline' => true, 'default' => 1, 'min' => 0, 'max' => 30 ] );
		$this->add_control( 'transit_min', [ 'label' => 'Transit From (business days)', 'type' => Controls::NUMBER, 'inline' => true, 'default' => 3, 'min' => 0, 'max' => 60 ] );
		$this->add_control( 'transit_max', [ 'label' => 'Transit To (business days)', 'type' => Controls::NUMBER, 'inline' => true, 'default' => 5, 'min' => 0, 'max' => 60 ] );
		$this->add_control( 'layout', [
			'label'        => 'Layout',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'horizontal',
			'options'      => [ 'horizontal' => 'Horizontal', 'vertical' => 'Vertical' ],
			'prefix_class' => 'shelfgrid-tyt--',
			'separator'    => 'before',
		] );
		$this->end_controls_section();

		$w    = '{{WRAPPER}}';
		$step = $w . ' .shelfgrid-tyt__step';
		$dot  = $w . ' .shelfgrid-tyt__dot';
		$done = $w . ' .shelfgrid-tyt__step.is-done';
		$cur  = $w . ' .shelfgrid-tyt__step.is-current .shelfgrid-tyt__dot';

		$this->add_card_section( '.shelfgrid-tyt', [
			'card'   => [ $dot => 'background: {{VALUE}};' ],
			'line'   => [ $step . '::before' => 'background: {{VALUE}};', $dot => 'border-color: {{VALUE}};' ],
			'ink'    => [ $w . ' .shelfgrid-tyt__title' => 'color: {{VALUE}};' ],
			'muted'  => [ "$dot, $w .shelfgrid-tyt__text, $w .shelfgrid-tyt__step.is-next .shelfgrid-tyt__title" => 'color: {{VALUE}};' ],
			'accent' => [
				$done . '::before'                => 'background: {{VALUE}};',
				$done . ' .shelfgrid-tyt__dot'    => 'border-color: {{VALUE}}; background: {{VALUE}};',
				$cur                              => 'border-color: {{VALUE}}; color: {{VALUE}}; box-shadow: 0 0 0 5px color-mix(in srgb, {{VALUE}} 14%, transparent);',
			],
		] );
		// The Card Frame background also fills the dots, so it stays without the frame.
		$this->controls['card']['condition'] = [];

		$this->add_ty_heading_section( [ 'heading!' => '' ] );

		$this->start_controls_section( 'section_steps_style', [ 'label' => 'Steps', 'tab' => Controls::TAB_STYLE ] );
		$this->slider( 'step_gap', 'Gap', 14, [ "$w:not(.shelfgrid-tyt--vertical) .shelfgrid-tyt__list" => 'gap: {{SIZE}}{{UNIT}};' ], 40, [ 'condition' => [ 'layout' => 'horizontal' ] ] );
		$this->slider( 'step_spacing', 'Space Between', 20, [ $w . '.shelfgrid-tyt--vertical .shelfgrid-tyt__step' => 'padding-bottom: {{SIZE}}{{UNIT}};' ], 60, [ 'condition' => [ 'layout' => 'vertical' ] ] );
		$this->slider( 'step_inner_gap', 'Space After Dot', 10, [ "$w:not(.shelfgrid-tyt--vertical) .shelfgrid-tyt__step" => 'gap: {{SIZE}}{{UNIT}};' ], 40, [ 'condition' => [ 'layout' => 'horizontal' ] ] );
		$this->slider( 'step_inner_gap_v', 'Space After Dot', 14, [ $w . '.shelfgrid-tyt--vertical .shelfgrid-tyt__step' => 'gap: {{SIZE}}{{UNIT}};' ], 40, [ 'condition' => [ 'layout' => 'vertical' ] ] );
		$this->heading_line( 'dot_heading', 'Dot' );
		$this->slider( 'dot_size', 'Size', 40, [
			$dot                                                                         => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
			"$w:not(.shelfgrid-tyt--vertical) .shelfgrid-tyt__step::before"              => 'top: calc({{SIZE}}{{UNIT}} / 2 - 1px); left: calc({{SIZE}}{{UNIT}} + 6px);',
			$w . '.shelfgrid-tyt--vertical .shelfgrid-tyt__step::before'                 => 'top: {{SIZE}}{{UNIT}}; left: calc({{SIZE}}{{UNIT}} / 2 - 1px);',
		], 80 );
		$this->slider( 'dot_icon', 'Icon Size', 18, [ $dot . ' .shelfgrid-ico' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 40 );
		$this->color( 'done_icon', 'Done Icon', '#ffffff', [ $done . ' .shelfgrid-tyt__dot' => 'color: {{VALUE}};' ] );
		$this->heading_line( 'step_title_heading', 'Title' );
		$this->typo( 'step_title_typography', $w . ' .shelfgrid-tyt__title', 15 );
		$this->heading_line( 'step_text_heading', 'Text' );
		$this->typo( 'step_text_typography', $w . ' .shelfgrid-tyt__text', 13.5, '', 1.45 );
		$this->slider( 'step_text_gap', 'Space Above Text', 3, [ $w . ' .shelfgrid-tyt__body' => 'gap: {{SIZE}}{{UNIT}};' ], 20 );
		$this->end_controls_section();
	}

	/** Timestamp $days business days after $from (weekends skipped). */
	private static function add_business_days( $from, $days ) {
		$t = $from;
		while ( $days > 0 ) {
			$t += DAY_IN_SECONDS;
			if ( (int) wp_date( 'N', $t ) < 6 ) {
				$days--;
			}
		}
		return $t;
	}

	protected function render_part( \WC_Order $order, array $s ) {
		if ( $order->has_status( [ 'cancelled', 'refunded', 'failed' ] ) ) {
			return '';
		}
		$placed = $order->get_date_created() ? $order->get_date_created()->getTimestamp() : time();
		$ready  = self::add_business_days( $placed, max( 0, (int) $s['handling_days'] ) );
		$from   = self::add_business_days( $ready, max( 0, (int) $s['transit_min'] ) );
		$to     = self::add_business_days( $ready, max( (int) $s['transit_min'], (int) $s['transit_max'] ) );
		$eta    = wp_date( 'D, M j', $from ) . ( $to > $from ? ' – ' . wp_date( 'D, M j', $to ) : '' );

		// Progress from the order status.
		$current = 2;
		if ( self::awaiting_payment( $order ) ) {
			$current = 1;
		} elseif ( $order->has_status( 'completed' ) ) {
			$current = 5;
		}
		$icons = [ 1 => 'check', 2 => 'bag', 3 => 'truck', 4 => 'gift' ];
		$html  = '<div class="shelfgrid-tyt">' . $this->heading_html( $s['heading'], $order ) . '<ol class="shelfgrid-tyt__list">';
		foreach ( self::STEPS as $n => $defaults ) {
			$title = $s[ 'step' . $n . '_title' ];
			$text  = $s[ 'step' . $n . '_text' ];
			if ( 1 === $n && 1 === $current ) {
				$title = $s['awaiting_title'];
				$text  = $s['awaiting_text'];
			}
			$state = $n < $current ? 'is-done' : ( $n === $current ? 'is-current' : 'is-next' );
			$text  = str_replace( '{eta}', $eta, Thankyou_Designs::tokens( $text, $order ) );
			$html .= '<li class="shelfgrid-tyt__step shelfgrid-d-flex ' . $state . '"' . ( $n === $current ? ' aria-current="step"' : '' ) . '>'
				. '<span class="shelfgrid-tyt__dot shelfgrid-d-inline-flex">' . self::icon( $n < $current ? 'check' : $icons[ $n ] ) . '</span>'
				. '<span class="shelfgrid-tyt__body shelfgrid-d-flex"><strong class="shelfgrid-tyt__title">' . esc_html( Thankyou_Designs::tokens( $title, $order ) ) . '</strong>'
				. ( '' !== $text ? '<span class="shelfgrid-tyt__text">' . esc_html( $text ) . '</span>' : '' ) . '</span></li>';
		}
		return $html . '</ol></div>';
	}
}

/* ========================================================================
 * Items + totals.
 * ===================================================================== */

class Ty_Items_Block extends Ty_Part_Block {

	public function get_name() {
		return 'ty-items';
	}

	public function get_title() {
		return 'Thank You Order Items';
	}

	public function get_icon() {
		return 'list-view';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_items', [ 'label' => 'Items' ] );
		$this->add_control( 'heading', [ 'label' => 'Heading', 'type' => Controls::TEXT, 'default' => 'Order summary' ] );
		$this->add_control( 'show_images', [ 'label' => 'Product Photos', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_totals', [ 'label' => 'Totals', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_note', [ 'label' => 'Customer Note', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_extra', [
			'label'       => 'Custom Checkout Fields',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Answers to fields added with the Checkout Fields block (delivery date, gift …).',
		] );
		$this->add_control( 'extra_heading', [ 'label' => 'Their Heading', 'type' => Controls::TEXT, 'default' => 'Your details', 'condition' => [ 'show_extra' => 'yes' ] ] );
		$this->end_controls_section();

		$w     = '{{WRAPPER}}';
		$qty   = $w . ' .shelfgrid-tyi__qty';
		$thumb = $w . ' .shelfgrid-tyi__thumb';
		$row   = $w . ' .shelfgrid-tyi__row';
		$tot   = $w . ' .shelfgrid-tyi__row--order_total';
		$note  = $w . ' .shelfgrid-tyi__note';

		$this->add_card_section( '.shelfgrid-tyi', [
			'card'  => [ $qty => 'box-shadow: 0 0 0 2px {{VALUE}};' ],
			'line'  => [ "$w .shelfgrid-tyi__totals, $tot, $w .shelfgrid-tyi__extra" => 'border-color: {{VALUE}};' ],
			'ink'   => [ $w . ' .shelfgrid-tyi__row.shelfgrid-tyi__row--order_total dt' => 'color: {{VALUE}};', $note => 'background: color-mix(in srgb, {{VALUE}} 4%, transparent);' ],
			'muted' => [ "$qty" => 'background: {{VALUE}};', "$w .shelfgrid-tyi__meta, $row dt, $row dd small, $w .shelfgrid-tyi__extra-title" => 'color: {{VALUE}};' ],
		] );
		// The qty badge's ring follows the card colour even without the frame.
		$this->controls['card']['condition'] = [];

		$this->add_ty_heading_section( [ 'heading!' => '' ] );

		$this->start_controls_section( 'section_items_style', [ 'label' => 'Items', 'tab' => Controls::TAB_STYLE ] );
		$this->slider( 'items_gap', 'Space Between', 14, [ $w . ' .shelfgrid-tyi__list' => 'gap: {{SIZE}}{{UNIT}};', $w . ' .shelfgrid-tyi__item' => 'gap: {{SIZE}}{{UNIT}};' ], 40 );
		$this->slider( 'items_spacing', 'Space Below List', 16, [ $w . ' .shelfgrid-tyi__list' => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 40 );
		$this->typo( 'name_typography', $w . ' .shelfgrid-tyi__name', 15, '600', null, [ 'label' => 'Name Typography' ] );
		$this->typo( 'meta_typography', $w . ' .shelfgrid-tyi__meta', 12.5, '', null, [ 'label' => 'Details Typography' ] );
		$this->typo( 'price_typography', $w . ' .shelfgrid-tyi__price', 15, '600', null, [ 'label' => 'Price Typography' ] );
		$this->heading_line( 'thumb_heading', 'Photo' );
		$this->slider( 'thumb_size', 'Size', 60, [ $thumb => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 120, [ 'condition' => [ 'show_images' => 'yes' ] ] );
		$this->slider( 'thumb_radius', 'Radius', 10, [ $thumb => 'border-radius: {{SIZE}}{{UNIT}};' ], 60, [ 'condition' => [ 'show_images' => 'yes' ] ] );
		$this->color( 'thumb_bg', 'Background', '#f3f4f6', [ $thumb => 'background: {{VALUE}};' ], [ 'condition' => [ 'show_images' => 'yes' ] ] );
		$this->typo( 'qty_typography', $qty, 12, '700', null, [ 'label' => 'Quantity Typography' ] );
		$this->color( 'qty_color', 'Quantity', '#ffffff', [ $qty => 'color: {{VALUE}};' ], [ 'condition' => [ 'show_images' => 'yes' ] ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_totals_style', [ 'label' => 'Totals', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_totals' => 'yes' ] ] );
		$this->slider( 'totals_padding', 'Space Above', 12, [ $w . ' .shelfgrid-tyi__totals' => 'padding-top: {{SIZE}}{{UNIT}};' ], 40 );
		$this->typo( 'row_typography', $row, 15 );
		$this->box( 'row_padding', 'Row Padding', [ 5, 0, 5, 0 ], $row );
		$this->typo( 'value_typography', $row . ' dd', null, '600', null, [ 'label' => 'Value Typography' ] );
		$this->color( 'discount', 'Discount', '#dc2626', [ $w . ' .shelfgrid-tyi__row--discount dd' => 'color: {{VALUE}};' ] );
		$this->heading_line( 'total_heading', 'Total Row' );
		$this->typo( 'total_typography', $tot, 19, '', null, [ 'label' => 'Typography' ] );
		$this->typo( 'total_value_typography', "$tot dt, $tot dd", null, '800', null, [ 'label' => 'Weight' ] );
		$this->slider( 'total_spacing', 'Space Above', 6, [ $tot => 'margin-top: {{SIZE}}{{UNIT}};' ], 40 );
		$this->slider( 'total_padding', 'Space Above (Inside Line)', 12, [ $tot => 'padding-top: {{SIZE}}{{UNIT}};' ], 40 );
		$this->end_controls_section();

		$this->start_controls_section( 'section_extra_style', [ 'label' => 'Custom Fields', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_extra' => 'yes' ] ] );
		$this->slider( 'extra_spacing', 'Space Above', 14, [ $w . ' .shelfgrid-tyi__extra' => 'margin-top: {{SIZE}}{{UNIT}};' ], 40 );
		$this->slider( 'extra_padding', 'Space Above (Inside Line)', 12, [ $w . ' .shelfgrid-tyi__extra' => 'padding-top: {{SIZE}}{{UNIT}};' ], 40 );
		$this->typo( 'extra_title_typography', $w . ' .shelfgrid-tyi__extra-title', 13, '700', null, self::ls( 0.04 ) + [ 'text_transform' => [ 'default' => 'uppercase' ], 'label' => 'Title Typography' ] );
		$this->slider( 'extra_title_spacing', 'Title Space Below', 6, [ $w . ' .shelfgrid-tyi__extra-title' => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 30 );
		$this->end_controls_section();

		$this->start_controls_section( 'section_note_style', [ 'label' => 'Customer Note', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_note' => 'yes' ] ] );
		$this->typo( 'note_typography', $note, 14 );
		$this->box( 'note_padding', 'Padding', [ 12, 14, 12, 14 ], $note );
		$this->slider( 'note_radius', 'Radius', 10, [ $note => 'border-radius: {{SIZE}}{{UNIT}};' ], 30 );
		$this->slider( 'note_spacing', 'Space Above', 14, [ $note => 'margin-top: {{SIZE}}{{UNIT}};' ], 40 );
		$this->end_controls_section();
	}

	protected function render_part( \WC_Order $order, array $s ) {
		$html = '<div class="shelfgrid-tyi">' . $this->heading_html( $s['heading'], $order ) . '<ul class="shelfgrid-tyi__list">';
		foreach ( $order->get_items() as $item ) {
			/** @var \WC_Order_Item_Product $item */
			$product = $item->get_product();
			$link    = $product && $product->is_visible() ? $product->get_permalink() : '';
			$thumb   = '';
			if ( 'yes' === $s['show_images'] ) {
				$img   = $product ? $product->get_image( 'woocommerce_gallery_thumbnail', [ 'alt' => '' ] ) : wc_placeholder_img( 'woocommerce_gallery_thumbnail' );
				$thumb = '<span class="shelfgrid-tyi__thumb">' . $img . '<span class="shelfgrid-tyi__qty shelfgrid-d-inline-flex">' . (int) $item->get_quantity() . '</span></span>';
			}
			$name  = $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $item->get_name() ) . '</a>' : esc_html( $item->get_name() );
			$meta  = wc_display_item_meta( $item, [ 'echo' => false, 'before' => '', 'after' => '', 'separator' => ' · ', 'label_before' => '', 'label_after' => ': ' ] );
			$html .= '<li class="shelfgrid-tyi__item shelfgrid-d-flex">' . $thumb . '<span class="shelfgrid-tyi__info shelfgrid-d-flex"><span class="shelfgrid-tyi__name">' . $name . ( 'yes' !== $s['show_images'] ? ' × ' . (int) $item->get_quantity() : '' ) . '</span>' . ( $meta ? '<span class="shelfgrid-tyi__meta">' . wp_kses_post( $meta ) . '</span>' : '' ) . '</span><span class="shelfgrid-tyi__price">' . wp_kses_post( $order->get_formatted_line_subtotal( $item ) ) . '</span></li>';
		}
		$html .= '</ul>';
		if ( 'yes' === $s['show_totals'] ) {
			$html .= '<dl class="shelfgrid-tyi__totals">';
			foreach ( $order->get_order_item_totals() as $key => $row ) {
				if ( 'payment_method' === $key ) {
					continue;
				}
				$html .= '<div class="shelfgrid-tyi__row shelfgrid-tyi__row--' . esc_attr( $key ) . '"><dt>' . esc_html( rtrim( wp_strip_all_tags( $row['label'] ), ':' ) ) . '</dt><dd>' . wp_kses_post( $row['value'] ) . '</dd></div>';
			}
			$html .= '</dl>';
		}
		$extra = 'yes' === $s['show_extra'] ? $order->get_meta( class_exists( \SHELFGRID\Checkout_Fields::class ) ? \SHELFGRID\Checkout_Fields::SNAPSHOT : '_shelfgrid_checkout_fields' ) : [];
		if ( is_array( $extra ) && $extra ) {
			$html .= '<div class="shelfgrid-tyi__extra">' . ( '' !== $s['extra_heading'] ? '<p class="shelfgrid-tyi__extra-title">' . esc_html( $s['extra_heading'] ) . '</p>' : '' ) . '<dl>';
			foreach ( $extra as $row ) {
				$html .= '<div class="shelfgrid-tyi__row"><dt>' . esc_html( $row['label'] ) . '</dt><dd>' . esc_html( $row['value'] ) . '</dd></div>';
			}
			$html .= '</dl></div>';
		}
		if ( 'yes' === $s['show_note'] && $order->get_customer_note() ) {
			$html .= '<p class="shelfgrid-tyi__note"><strong>' . esc_html__( 'Your note:', 'shelfgrid' ) . '</strong> ' . esc_html( $order->get_customer_note() ) . '</p>';
		}
		return $html . '</div>';
	}
}

/* ========================================================================
 * Addresses.
 * ===================================================================== */

class Ty_Addresses_Block extends Ty_Part_Block {

	public function get_name() {
		return 'ty-addresses';
	}

	public function get_title() {
		return 'Thank You Addresses';
	}

	public function get_icon() {
		return 'location';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_addr', [ 'label' => 'Addresses' ] );
		$this->add_control( 'billing_heading', [ 'label' => 'Billing Heading', 'type' => Controls::TEXT, 'default' => 'Billing address' ] );
		$this->add_control( 'shipping_heading', [ 'label' => 'Shipping Heading', 'type' => Controls::TEXT, 'default' => 'Shipping to' ] );
		$this->add_control( 'columns', [
			'label'        => 'Layout',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'two',
			'options'      => [ 'two' => 'Side by side', 'one' => 'Stacked' ],
			'prefix_class' => 'shelfgrid-tya--',
		] );
		$this->end_controls_section();

		$w    = '{{WRAPPER}}';
		$addr = $w . ' .shelfgrid-tya__addr';
		$sub  = "$w .shelfgrid-tya__contact, $w .shelfgrid-tya__method";

		$this->add_card_section(
			'.shelfgrid-tya__card',
			[
				'line'  => [ $w . ' .shelfgrid-tya__method::before' => 'background: {{VALUE}};' ],
				'ink'   => [ $addr => 'color: {{VALUE}};' ],
				'muted' => [ "$sub, $w .shelfgrid-ty-h .shelfgrid-ico" => 'color: {{VALUE}};' ],
			],
			function () use ( $w ) {
				$this->slider( 'cards_gap', 'Gap', 14, [ $w . ' .shelfgrid-tya' => 'gap: {{SIZE}}{{UNIT}};' ], 40, [ 'separator' => 'before' ] );
			}
		);

		$this->add_ty_heading_section();
		$this->start_controls_section( 'section_heading_icon_style', [ 'label' => 'Heading Icon', 'tab' => Controls::TAB_STYLE ] );
		$this->slider( 'heading_icon_size', 'Size', 20, [ $w . ' .shelfgrid-ty-h .shelfgrid-ico' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 40 );
		$this->slider( 'heading_icon_gap', 'Gap', 8, [ $w . ' .shelfgrid-ty-h' => 'gap: {{SIZE}}{{UNIT}};' ], 30 );
		$this->end_controls_section();

		$this->start_controls_section( 'section_address_style', [ 'label' => 'Address', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'address_typography', $addr, 15, '', 1.6 );
		$this->heading_line( 'contact_heading', 'Contact / Delivery Method' );
		$this->typo( 'contact_typography', $sub, 14, '', 1.6 );
		$this->slider( 'contact_spacing', 'Space Above', 8, [ $sub => 'margin-top: {{SIZE}}{{UNIT}};', $w . ' .shelfgrid-tya__method::before' => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 30 );
		$this->end_controls_section();
	}

	protected function render_part( \WC_Order $order, array $s ) {
		$cards   = [];
		$billing = $order->get_formatted_billing_address();
		if ( $billing ) {
			$extra   = ( $order->get_billing_phone() ? '<span>' . esc_html( $order->get_billing_phone() ) . '</span>' : '' ) . ( $order->get_billing_email() ? '<span>' . esc_html( $order->get_billing_email() ) . '</span>' : '' );
			$cards[] = [ $s['billing_heading'], 'support', wp_kses_post( $billing ) . ( $extra ? '<span class="shelfgrid-tya__contact shelfgrid-d-flex">' . $extra . '</span>' : '' ) ];
		}
		if ( $order->needs_shipping_address() ) {
			$shipping = $order->get_formatted_shipping_address() ?: $billing;
			$cards[]  = [ $s['shipping_heading'], 'truck', wp_kses_post( $shipping ) . ( $order->get_shipping_method() ? '<span class="shelfgrid-tya__method shelfgrid-d-flex">' . esc_html( $order->get_shipping_method() ) . '</span>' : '' ) ];
		}
		$html = '<div class="shelfgrid-tya shelfgrid-d-grid">';
		foreach ( $cards as [ $heading, $icon, $body ] ) {
			$html .= '<div class="shelfgrid-tya__card"><h3 class="shelfgrid-ty-h">' . self::icon( $icon ) . '<span>' . esc_html( $heading ) . '</span></h3><address class="shelfgrid-tya__addr">' . $body . '</address></div>';
		}
		return $html . '</div>';
	}
}

/* ========================================================================
 * Payment instructions.
 * ===================================================================== */

class Ty_Payment_Block extends Ty_Part_Block {

	public function get_name() {
		return 'ty-payment';
	}

	public function get_title() {
		return 'Thank You Payment Instructions';
	}

	public function get_icon() {
		return 'money-alt';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_pay', [ 'label' => 'Payment' ] );
		$this->add_control( 'heading', [ 'label' => 'Heading', 'type' => Controls::TEXT, 'default' => 'Payment' ] );
		$this->add_control( 'pay_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Shows what the payment method adds after an order (bank details for bank transfer, the cash on delivery note …). Without this block that output goes at the end of the page.',
		] );
		$this->end_controls_section();

		$w       = '{{WRAPPER}}';
		$method  = $w . ' .shelfgrid-typ__method';
		$badge   = $w . ' .shelfgrid-typ__badge';
		$details = $w . ' .shelfgrid-typ__details';
		$bank    = $details . ' ul.wc-bacs-bank-details li';

		$this->add_card_section( '.shelfgrid-typ', [
			'ink'   => [ "$details, $details ul.wc-bacs-bank-details strong" => 'color: {{VALUE}};', $bank => 'background: color-mix(in srgb, {{VALUE}} 4%, transparent);' ],
			'muted' => [ "$method .shelfgrid-ico, $bank" => 'color: {{VALUE}};' ],
		] );

		$this->add_ty_heading_section( [ 'heading!' => '' ] );

		$this->start_controls_section( 'section_method_style', [ 'label' => 'Method', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'method_typography', $method, 15, '600' );
		$this->slider( 'method_gap', 'Gap', 8, [ $method => 'gap: {{SIZE}}{{UNIT}};' ], 30 );
		$this->heading_line( 'badge_heading', 'Awaiting Payment Badge' );
		$this->typo( 'badge_typography', $badge, 12, '700' );
		$this->color( 'badge_bg', 'Background', '#fef3c7', [ $badge => 'background: {{VALUE}};' ] );
		$this->color( 'badge_color', 'Text', '#92400e', [ $badge => 'color: {{VALUE}};' ] );
		$this->box( 'badge_padding', 'Padding', [ 2, 10, 2, 10 ], $badge );
		$this->slider( 'badge_radius', 'Radius', 999, [ $badge => 'border-radius: {{SIZE}}{{UNIT}};' ], 999 );
		$this->end_controls_section();

		$this->start_controls_section( 'section_details_style', [ 'label' => 'Instructions', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'details_typography', $details, 14 );
		$this->slider( 'details_spacing', 'Space Above', 12, [ $details => 'margin-top: {{SIZE}}{{UNIT}};' ], 40 );
		$this->typo( 'details_title_typography', $details . ' h2', 15, '', null, [ 'label' => 'Title Typography' ] );
		$this->heading_line( 'bank_heading', 'Bank Details Tiles' );
		$this->slider( 'bank_gap', 'Gap', 8, [ $details . ' ul.wc-bacs-bank-details' => 'gap: {{SIZE}}{{UNIT}};' ], 30 );
		$this->box( 'bank_padding', 'Padding', [ 10, 12, 10, 12 ], $bank );
		$this->slider( 'bank_radius', 'Radius', 10, [ $bank => 'border-radius: {{SIZE}}{{UNIT}};' ], 30 );
		$this->typo( 'bank_label_typography', $bank, 12, '', null, [ 'label' => 'Label Typography' ] );
		$this->typo( 'bank_value_typography', $details . ' ul.wc-bacs-bank-details strong', 14, '', null, [ 'label' => 'Value Typography' ] );
		$this->end_controls_section();
	}

	protected function render_part( \WC_Order $order, array $s ) {
		$out = '';
		if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			ob_start();
			do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			$out                              = trim( ob_get_clean() );
			Thankyou_Designs::$payment_done = true;
		} else {
			$gateway = WC()->payment_gateways()->payment_gateways()[ $order->get_payment_method() ] ?? null;
			$out     = $gateway && ! empty( $gateway->instructions ) ? wpautop( wptexturize( $gateway->instructions ) ) : '';
		}
		$method = '<p class="shelfgrid-typ__method">' . self::icon( 'lock' ) . '<span>' . esc_html( $order->get_payment_method_title() ?: __( 'No payment needed', 'shelfgrid' ) ) . '</span>' . ( self::awaiting_payment( $order ) ? '<em class="shelfgrid-typ__badge">' . esc_html__( 'Awaiting payment', 'shelfgrid' ) . '</em>' : '' ) . '</p>';
		return '<div class="shelfgrid-typ">' . $this->heading_html( $s['heading'], $order ) . $method . ( '' !== $out ? '<div class="shelfgrid-typ__details">' . wp_kses_post( $out ) . '</div>' : '' ) . '</div>';
	}
}

/* ========================================================================
 * Account.
 * ===================================================================== */

class Ty_Account_Block extends Ty_Part_Block {

	public function get_name() {
		return 'ty-account';
	}

	public function get_title() {
		return 'Thank You Account';
	}

	public function get_icon() {
		return 'admin-users';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_acc', [ 'label' => 'Account' ] );
		$this->add_control( 'guest_heading', [ 'label' => 'Guest Heading', 'type' => Controls::TEXT, 'default' => 'Save your details for next time' ] );
		$this->add_control( 'guest_text', [ 'label' => 'Guest Text', 'type' => Controls::TEXTAREA, 'default' => 'Create an account with the details from this order to track it and check out faster. We’ll email {email} a link to set your password.' ] );
		$this->add_control( 'guest_button', [ 'label' => 'Button', 'type' => Controls::TEXT, 'default' => 'Create my account' ] );
		$this->add_control( 'member_heading', [ 'label' => 'Signed-in Heading', 'type' => Controls::TEXT, 'default' => 'It’s all in your account', 'separator' => 'before' ] );
		$this->add_control( 'member_text', [ 'label' => 'Signed-in Text', 'type' => Controls::TEXT, 'default' => 'Track this order and see past purchases any time.' ] );
		$this->end_controls_section();

		$w    = '{{WRAPPER}}';
		$text = $w . ' .shelfgrid-tyac__text';
		$msg  = $w . ' .shelfgrid-tyac__msg';

		$this->add_card_section( '.shelfgrid-tyac', [
			'line'   => self::button_line_map(),
			'ink'    => self::button_ink_map(),
			'muted'  => [ $text => 'color: {{VALUE}};' ],
			'accent' => [ $msg => 'color: {{VALUE}};' ],
		] );

		$this->add_ty_heading_section();

		$this->start_controls_section( 'section_text_style', [ 'label' => 'Text', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'text_typography', $text, 15, '', 1.55 );
		$this->slider( 'text_spacing', 'Space Below', 16, [ $text => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 40 );
		$this->end_controls_section();

		$this->add_button_section( 'Buttons' );
		$this->start_controls_section( 'section_buttons_layout_style', [ 'label' => 'Buttons Row', 'tab' => Controls::TAB_STYLE ] );
		$this->slider( 'buttons_gap', 'Gap', 10, [ $w . ' .shelfgrid-tyac__links' => 'gap: {{SIZE}}{{UNIT}};' ], 30 );
		$this->end_controls_section();

		$this->start_controls_section( 'section_msg_style', [ 'label' => 'Message', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'msg_typography', $msg, 14, '600' );
		$this->color( 'error_color', 'Error', '#dc2626', [ $msg . '.is-error' => 'color: {{VALUE}};' ] );
		$this->slider( 'msg_spacing', 'Space Above', 12, [ $msg => 'margin-top: {{SIZE}}{{UNIT}};' ], 40 );
		$this->end_controls_section();
	}

	protected function render_part( \WC_Order $order, array $s ) {
		if ( $order->get_customer_id() ) {
			return '<div class="shelfgrid-tyac">' . $this->heading_html( $s['member_heading'], $order ) . '<p class="shelfgrid-tyac__text">' . esc_html( Thankyou_Designs::tokens( $s['member_text'], $order ) ) . '</p>'
				. '<p class="shelfgrid-tyac__links shelfgrid-d-flex"><a class="shelfgrid-ty-btn" href="' . esc_url( $order->get_view_order_url() ) . '">' . esc_html__( 'View this order', 'shelfgrid' ) . '</a> <a class="shelfgrid-ty-btn shelfgrid-ty-btn--ghost" href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html__( 'My account', 'shelfgrid' ) . '</a></p></div>';
		}
		if ( email_exists( $order->get_billing_email() ) ) {
			return '<div class="shelfgrid-tyac">' . $this->heading_html( __( 'You already have an account', 'shelfgrid' ), $order ) . '<p class="shelfgrid-tyac__links shelfgrid-d-flex"><a class="shelfgrid-ty-btn" href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html__( 'Log in to see your orders', 'shelfgrid' ) . '</a></p></div>';
		}
		return '<div class="shelfgrid-tyac" data-shelfgrid-ty-account>' . $this->heading_html( $s['guest_heading'], $order )
			. '<p class="shelfgrid-tyac__text">' . esc_html( Thankyou_Designs::tokens( $s['guest_text'], $order ) ) . '</p>'
			. '<p class="shelfgrid-tyac__links shelfgrid-d-flex"><button type="button" class="shelfgrid-ty-btn shelfgrid-tyac__create">' . esc_html( $s['guest_button'] ) . '</button></p>'
			. '<p class="shelfgrid-tyac__msg" role="status"></p></div>';
	}
}

/* ========================================================================
 * Actions.
 * ===================================================================== */

class Ty_Actions_Block extends Ty_Part_Block {

	public function get_name() {
		return 'ty-actions';
	}

	public function get_title() {
		return 'Thank You Actions';
	}

	public function get_icon() {
		return 'button';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_act', [ 'label' => 'Buttons' ] );
		$this->add_control( 'continue_text', [ 'label' => 'Continue Shopping', 'type' => Controls::TEXT, 'default' => 'Continue shopping', 'description' => 'Empty hides a button.' ] );
		$this->add_control( 'view_text', [ 'label' => 'View Order (signed in)', 'type' => Controls::TEXT, 'default' => 'View order' ] );
		$this->add_control( 'print_text', [ 'label' => 'Print Receipt', 'type' => Controls::TEXT, 'default' => 'Print receipt' ] );
		$this->add_control( 'help_text', [ 'label' => 'Help', 'type' => Controls::TEXT, 'default' => 'Need help?' ] );
		$this->add_control( 'help_link', [ 'label' => 'Help Link', 'type' => Controls::URL, 'placeholder' => 'mailto: the store email when empty' ] );
		$this->add_control( 'align', [
			'label'        => 'Alignment',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'center',
			'options'      => [ 'flex-start' => 'Left', 'center' => 'Center', 'stretch' => 'Full width' ],
			'prefix_class' => 'shelfgrid-tyx--',
		] );
		$this->end_controls_section();

		$w = '{{WRAPPER}}';
		$this->start_controls_section( 'section_act_general', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->slider( 'gap', 'Gap', 10, [ $w . ' .shelfgrid-tyx' => 'gap: {{SIZE}}{{UNIT}};' ], 40 );
		$this->color( 'ink', 'Other Buttons', self::INK, [ $w => 'color: {{VALUE}};' ] + self::button_ink_map() );
		$this->color( 'line', 'Other Button Border', self::LINE, self::button_line_map() );
		$this->end_controls_section();

		$this->add_button_section( 'Main Button' );
		$this->controls['btn']['label']     = 'Main Button';
		$this->controls['btn_ink']['label'] = 'Main Button Text';
	}

	protected function render_part( \WC_Order $order, array $s ) {
		$html = '<div class="shelfgrid-tyx shelfgrid-d-flex">';
		if ( '' !== $s['continue_text'] ) {
			$html .= '<a class="shelfgrid-ty-btn" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html( $s['continue_text'] ) . '</a>';
		}
		if ( '' !== $s['view_text'] && $order->get_customer_id() && get_current_user_id() === $order->get_customer_id() ) {
			$html .= '<a class="shelfgrid-ty-btn shelfgrid-ty-btn--ghost" href="' . esc_url( $order->get_view_order_url() ) . '">' . esc_html( $s['view_text'] ) . '</a>';
		}
		if ( '' !== $s['print_text'] ) {
			$html .= '<button type="button" class="shelfgrid-ty-btn shelfgrid-ty-btn--ghost" data-shelfgrid-print>' . esc_html( $s['print_text'] ) . '</button>';
		}
		if ( '' !== $s['help_text'] ) {
			$url   = ! empty( $s['help_link']['url'] ) ? $s['help_link']['url'] : 'mailto:' . get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) ) . '?subject=' . rawurlencode( sprintf( /* translators: %s: order number */ __( 'Order #%s', 'shelfgrid' ), $order->get_order_number() ) );
			$html .= '<a class="shelfgrid-ty-btn shelfgrid-ty-btn--link" href="' . esc_url( $url, [ 'http', 'https', 'mailto', 'tel' ] ) . '">' . esc_html( $s['help_text'] ) . '</a>';
		}
		return $html . '</div>';
	}
}

/* ========================================================================
 * Recommendations.
 * ===================================================================== */

class Ty_Recommendations_Block extends Ty_Part_Block {

	public function get_name() {
		return 'ty-recommendations';
	}

	public function get_title() {
		return 'Thank You Recommendations';
	}

	public function get_icon() {
		return 'products';
	}

	protected function register_controls() {
		// No Heading: put a Heading block above it.
		$this->start_controls_section( 'section_rec', [ 'label' => 'Recommendations' ] );
		$this->add_control( 'fallback', [
			'label'       => 'When There Are No Upsells / Cross-sells',
			'type'        => Controls::SELECT,
			'default'     => 'best_selling',
			'options'     => [ 'none' => 'Hide the block', 'best_selling' => 'Best sellers', 'featured' => 'Featured', 'on_sale' => 'On sale', 'newest' => 'Newest' ],
		] );
		$this->add_control( 'count', [ 'label' => 'Products', 'type' => Controls::NUMBER, 'inline' => true, 'default' => 4, 'min' => 1, 'max' => 12 ] );
		$this->end_controls_section();

		$w     = '{{WRAPPER}}';
		$card  = $w . ' .shelfgrid-pcard-mini';
		$media = $card . ' .shelfgrid-pcard-mini__media';
		$name  = "$card .shelfgrid-pcard-mini__name";
		$price = $card . ' .shelfgrid-pcard-mini__price';
		$add   = "$card .shelfgrid-pcard-mini__add, $card .shelfgrid-pcard-mini__add:focus";
		$addh  = $card . ' .shelfgrid-pcard-mini__add:hover';
		$qv    = $card . ' .shelfgrid-pcard-mini__qv';

		$this->start_controls_section( 'section_rec_general', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'columns', [
			'label'          => 'Columns',
			'type'           => Controls::NUMBER,
			'inline'         => true,
			'default'        => 4,
			'tablet_default' => 3,
			'mobile_default' => 2,
			'min'            => 1,
			'max'            => 6,
			'selectors'      => [ $w . ' .shelfgrid-xs__grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
		] );
		$this->slider( 'grid_gap', 'Gap', 14, [ $w . ' .shelfgrid-xs__grid' => 'gap: {{SIZE}}{{UNIT}};' ], 40, [ 'responsive' => true ] );
		$this->color( 'ink', 'Text', self::INK, [ "$w, $name, $price" => 'color: {{VALUE}};' ] );
		$this->color( 'muted', 'Old Price', self::MUTED, [ $price . ' del' => 'color: {{VALUE}};' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_rec_style', [ 'label' => 'Cards', 'tab' => Controls::TAB_STYLE ] );
		$this->color( 'card', 'Card Background', '#ffffff', [ $card => 'background: {{VALUE}};' ] );
		$this->color( 'line', 'Border', self::LINE, [ $card => 'border-color: {{VALUE}};' ] );
		$this->slider( 'radius', 'Radius', 14, [ $card => 'border-radius: {{SIZE}}{{UNIT}};', $media => 'border-radius: calc({{SIZE}}{{UNIT}} * .7);' ], 32, [ 'description' => 'The photo uses 70% of it.' ] );
		$this->slider( 'card_padding', 'Padding', 10, [ $card => 'padding: {{SIZE}}{{UNIT}};' ], 40 );
		$this->slider( 'card_gap', 'Space Between Lines', 6, [ $card => 'gap: {{SIZE}}{{UNIT}};' ], 30 );
		$this->color( 'thumb_bg', 'Photo Background', '#f3f4f6', [ $media => 'background: {{VALUE}};' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_rec_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'name_typography', $name, 14, '600', 1.3 );
		$this->end_controls_section();

		$this->start_controls_section( 'section_rec_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'price_typography', $price, 14 );
		$this->end_controls_section();

		$this->start_controls_section( 'section_rec_button_style', [ 'label' => 'Add to Cart', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'add_typography', "$add, $addh", 13, '700', 1.2 );
		$this->box( 'add_padding', 'Padding', [ 9, 12, 9, 12 ], "$add, $addh" );
		$this->slider( 'add_radius', 'Radius', 999, [ "$add, $addh" => 'border-radius: {{SIZE}}{{UNIT}};' ], 999 );
		$this->start_controls_tabs( 'add_state_tabs' );
		$this->start_controls_tab( 'add_tab_normal', [ 'label' => 'Normal' ] );
		$this->color( 'btn', 'Button', self::INK, [ $add => 'border-color: {{VALUE}}; color: {{VALUE}};', $addh => 'border-color: {{VALUE}}; background: {{VALUE}};' ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'add_tab_hover', [ 'label' => 'Hover' ] );
		$this->color( 'btn_ink', 'Text', '#ffffff', [ $addh => 'color: {{VALUE}};' ] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		$this->start_controls_section( 'section_rec_qv_style', [ 'label' => 'Quick View Button', 'tab' => Controls::TAB_STYLE ] );
		$this->slider( 'qv_size', 'Size', 34, [ $qv => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 60 );
		$this->slider( 'qv_offset', 'Distance From Corner', 8, [ $qv => 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};' ], 30 );
		$this->add_control( 'qv_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 50 ], 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ $qv => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->color( 'qv_bg', 'Background', 'rgba(255, 255, 255, .92)', [ $qv => 'background: {{VALUE}};' ] );
		$this->color( 'qv_color', 'Icon', '#111111', [ $qv => 'color: {{VALUE}};' ] );
		$this->add_control( 'qv_shadow', [
			'label'     => 'Shadow',
			'type'      => Controls::SELECT,
			'default'   => '0 2px 8px rgba(0, 0, 0, .1)',
			'options'   => [ 'none' => 'None', '0 2px 8px rgba(0, 0, 0, .1)' => 'Soft', '0 6px 18px rgba(0, 0, 0, .18)' => 'Strong' ],
			'selectors' => [ $qv => 'box-shadow: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	protected function render_part( \WC_Order $order, array $s ) {
		$bought = [];
		$ids    = [];
		foreach ( $order->get_items() as $item ) {
			$p = $item->get_product();
			if ( ! $p ) {
				continue;
			}
			$parent   = $p->get_parent_id() ? wc_get_product( $p->get_parent_id() ) : $p;
			$bought[] = $parent->get_id();
			$ids      = array_merge( $ids, $parent->get_upsell_ids(), $parent->get_cross_sell_ids() );
		}
		$count = max( 1, (int) $s['count'] );
		$ids   = array_slice( array_values( array_diff( array_unique( array_map( 'intval', $ids ) ), $bought ) ), 0, $count );
		if ( ! $ids && 'none' !== $s['fallback'] ) {
			$ids = Cart_Part_Block::source_ids( $s['fallback'], $count, $bought );
		}
		$cards = $ids ? Cart_Part_Block::product_cards_html( $ids, [] ) : '';
		return '' === $cards ? '' : '<section class="shelfgrid-tyr"><ul class="shelfgrid-xs__grid">' . $cards . '</ul></section>';
	}
}

/* ========================================================================
 * One-question survey.
 * ===================================================================== */

class Ty_Feedback_Block extends Ty_Part_Block {

	public function get_name() {
		return 'ty-feedback';
	}

	public function get_title() {
		return 'Thank You Quick Survey';
	}

	public function get_icon() {
		return 'star-half';
	}

	const FACES = [ 1 => [ '😞', 'Poor' ], 2 => [ '🙁', 'Not great' ], 3 => [ '😐', 'Okay' ], 4 => [ '🙂', 'Good' ], 5 => [ '😍', 'Great' ] ];

	protected function register_controls() {
		$this->start_controls_section( 'section_fb', [ 'label' => 'Survey' ] );
		$this->add_control( 'mode', [
			'label'       => 'Question Type',
			'type'        => Controls::SELECT,
			'default'     => 'rating',
			'options'     => [ 'rating' => 'Rating (5 faces)', 'choices' => 'Choices' ],
			'description' => 'One question gets the most answers. Choices suit "How did you hear about us?".',
		] );
		$this->add_control( 'question', [ 'label' => 'Question', 'type' => Controls::TEXT, 'default' => 'How was your shopping experience?' ] );
		$this->add_control( 'choices', [
			'label'     => 'Choices',
			'type'      => Controls::TEXTAREA,
			'default'   => "Search engine\nInstagram\nTikTok\nA friend\nSomewhere else",
			'condition' => [ 'mode' => 'choices' ],
		] );
		$this->add_control( 'comment', [ 'label' => 'Optional Comment Box', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'thanks', [ 'label' => 'Thank You Text', 'type' => Controls::TEXT, 'default' => 'Thank you! Your answer helps us improve.' ] );
		$this->end_controls_section();

		$w       = '{{WRAPPER}}';
		$opt     = "$w .shelfgrid-tyf__opt, $w .shelfgrid-tyf__opt:hover, $w .shelfgrid-tyf__opt:focus";
		$on      = $w . ' .shelfgrid-tyf__opt[aria-checked="true"]';
		$face    = $w . ' .shelfgrid-tyf__face';
		$comment = $w . ' .shelfgrid-tyf__comment';
		$msg     = $w . ' .shelfgrid-tyf__msg';

		$this->add_card_section( '.shelfgrid-tyf', [
			'card'   => [ "$opt, $comment" => 'background: {{VALUE}};' ],
			'line'   => [ "$opt, $comment" => 'border-color: {{VALUE}};' ],
			'ink'    => [
				"$opt, $comment" => 'color: {{VALUE}};',
				$on              => 'border-color: {{VALUE}}; background: color-mix(in srgb, {{VALUE}} 8%, {{card.VALUE}});',
			],
			'muted'  => [ $face . ' small' => 'color: {{VALUE}};' ],
			'accent' => [ $msg => 'color: {{VALUE}};' ],
		] );
		// Options and the comment box use the card colour even without the frame.
		$this->controls['card']['condition'] = [];

		$this->add_ty_heading_section( [ 'question!' => '' ], 'Question' );

		$this->start_controls_section( 'section_options_style', [ 'label' => 'Answers', 'tab' => Controls::TAB_STYLE ] );
		$this->slider( 'options_gap', 'Gap', 8, [ $w . ' .shelfgrid-tyf__options' => 'gap: {{SIZE}}{{UNIT}};' ], 30 );
		$this->typo( 'option_typography', $opt, 14, '600' );
		$this->box( 'option_padding', 'Padding', [ 9, 16, 9, 16 ], $opt, 'padding', [ 'condition' => [ 'mode' => 'choices' ] ] );
		$this->slider( 'option_radius', 'Radius', 999, [ $opt => 'border-radius: {{SIZE}}{{UNIT}};' ], 999, [ 'condition' => [ 'mode' => 'choices' ] ] );
		$this->heading_line( 'face_heading', 'Faces' );
		$this->slider( 'face_width', 'Min Width', 70, [ $face => 'min-width: {{SIZE}}{{UNIT}};' ], 140, [ 'condition' => [ 'mode' => 'rating' ] ] );
		$this->box( 'face_padding', 'Padding', [ 10, 8, 10, 8 ], $face, 'padding', [ 'condition' => [ 'mode' => 'rating' ] ] );
		$this->slider( 'face_radius', 'Radius', 14, [ $face => 'border-radius: {{SIZE}}{{UNIT}};' ], 40, [ 'condition' => [ 'mode' => 'rating' ] ] );
		$this->slider( 'face_size', 'Emoji Size', 28, [ $face . ' span' => 'font-size: {{SIZE}}{{UNIT}};' ], 60, [ 'condition' => [ 'mode' => 'rating' ] ] );
		$this->typo( 'face_label_typography', $face . ' small', 11.5, '600', null, [ 'label' => 'Label Typography', 'condition' => [ 'mode' => 'rating' ] ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_comment_style', [ 'label' => 'Comment Box', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'comment' => 'yes' ] ] );
		$this->typo( 'comment_typography', $comment, 14 );
		$this->box( 'comment_padding', 'Padding', [ 12, 14, 12, 14 ], $comment );
		$this->slider( 'comment_radius', 'Radius', 12, [ $comment => 'border-radius: {{SIZE}}{{UNIT}};' ], 30 );
		$this->slider( 'more_gap', 'Gap', 10, [ $w . ' .shelfgrid-tyf__more' => 'gap: {{SIZE}}{{UNIT}};' ], 30 );
		$this->slider( 'more_spacing', 'Space Above', 12, [ $w . ' .shelfgrid-tyf__more' => 'margin-top: {{SIZE}}{{UNIT}};' ], 40 );
		$this->end_controls_section();

		$this->add_button_section( 'Send Button' );

		$this->start_controls_section( 'section_msg_style', [ 'label' => 'Thank You Text', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'msg_typography', $msg, 14, '600' );
		$this->slider( 'msg_spacing', 'Space Above', 12, [ $msg . ':not(.is-done)' => 'margin-top: {{SIZE}}{{UNIT}};' ], 40 );
		$this->end_controls_section();
	}

	protected function render_part( \WC_Order $order, array $s ) {
		$done = $order->get_meta( '_shelfgrid_ty_feedback' );
		$html = '<div class="shelfgrid-tyf" data-shelfgrid-ty-feedback data-question="' . esc_attr( $s['question'] ) . '" data-thanks="' . esc_attr( $s['thanks'] ) . '">' . $this->heading_html( $s['question'], $order );
		if ( $done && ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			return $html . '<p class="shelfgrid-tyf__msg is-done">' . esc_html( $s['thanks'] ) . '</p></div>';
		}
		$html .= '<div class="shelfgrid-tyf__options shelfgrid-d-flex shelfgrid-tyf__options--' . esc_attr( $s['mode'] ) . '" role="radiogroup" aria-label="' . esc_attr( $s['question'] ) . '">';
		if ( 'choices' === $s['mode'] ) {
			foreach ( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $s['choices'] ) ) ) as $choice ) {
				$html .= '<button type="button" class="shelfgrid-tyf__opt" role="radio" aria-checked="false" data-answer="' . esc_attr( $choice ) . '">' . esc_html( $choice ) . '</button>';
			}
		} else {
			foreach ( self::FACES as $n => [ $face, $label ] ) {
				$html .= '<button type="button" class="shelfgrid-tyf__opt shelfgrid-tyf__face" role="radio" aria-checked="false" data-answer="' . esc_attr( $n . '/5 (' . $label . ')' ) . '" aria-label="' . esc_attr( $label ) . '"><span aria-hidden="true">' . $face . '</span><small>' . esc_html( $label ) . '</small></button>';
			}
		}
		$html .= '</div><div class="shelfgrid-tyf__more shelfgrid-d-flex" hidden>';
		if ( 'yes' === $s['comment'] ) {
			$html .= '<label class="screen-reader-text" for="' . esc_attr( 'shelfgrid-tyf-' . $this->get_id() ) . '">' . esc_html__( 'Anything to add?', 'shelfgrid' ) . '</label><textarea id="' . esc_attr( 'shelfgrid-tyf-' . $this->get_id() ) . '" class="shelfgrid-tyf__comment" rows="2" maxlength="1000" placeholder="' . esc_attr__( 'Anything to add? (optional)', 'shelfgrid' ) . '"></textarea>';
		}
		return $html . '<button type="button" class="shelfgrid-ty-btn shelfgrid-tyf__send">' . esc_html__( 'Send', 'shelfgrid' ) . '</button></div><p class="shelfgrid-tyf__msg" role="status"></p></div>';
	}
}

/* ========================================================================
 * Next-order reward.
 * ===================================================================== */

class Ty_Coupon_Block extends Ty_Part_Block {

	public function get_name() {
		return 'ty-coupon';
	}

	public function get_title() {
		return 'Thank You Next-Order Reward';
	}

	public function get_icon() {
		return 'tickets-alt';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_cp', [ 'label' => 'Reward' ] );
		$this->add_control( 'eyebrow', [ 'label' => 'Small Line', 'type' => Controls::TEXT, 'default' => 'A thank-you for next time' ] );
		$this->add_control( 'heading', [ 'label' => 'Heading', 'type' => Controls::TEXT, 'default' => '15% off your next order' ] );
		$this->add_control( 'code', [ 'label' => 'Coupon Code', 'type' => Controls::TEXT, 'default' => 'THANKS15', 'description' => 'Create it under Marketing → Coupons (an expiry date and a minimum spend are good practice).' ] );
		$this->add_control( 'text', [ 'label' => 'Small Print', 'type' => Controls::TEXT, 'default' => 'Valid on orders over $50 for the next 14 days.' ] );
		$this->add_control( 'only_if_exists', [ 'label' => 'Hide if the Coupon Doesn’t Exist', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'research_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Research tip: a code shown right after checkout can tempt shoppers to cancel and re-order, so set a minimum spend or exclude sale items.',
		] );
		$this->end_controls_section();

		$w     = '{{WRAPPER}}';
		$tc    = $w . ' .shelfgrid-tyc';
		$eye   = $w . ' .shelfgrid-tyc__eyebrow';
		$title = $w . ' .shelfgrid-tyc__title';
		$code  = $w . ' .shelfgrid-tyc__code';
		$copy  = "$w .shelfgrid-tyc__copy, $w .shelfgrid-tyc__copy:hover, $w .shelfgrid-tyc__copy:focus";
		$small = $w . ' .shelfgrid-tyc__text';

		$this->start_controls_section( 'section_cp_style', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->color( 'bg', 'Background', self::INK, [ $tc => 'background: {{VALUE}};', $copy => 'color: {{VALUE}};' ] );
		$this->color( 'ink', 'Text', '#ffffff', [ $tc => 'color: {{VALUE}};', $copy => 'background: {{VALUE}};' ] );
		$this->color( 'page_color', 'Ticket Notches', '#ffffff', [ "$tc::before, $tc::after" => 'background: {{VALUE}};' ], [ 'description' => 'The colour behind the block, for the cut-outs.' ] );
		$this->color( 'outer_color', 'Text Around the Ticket', self::INK, [ $w => 'color: {{VALUE}};' ] );
		$this->slider( 'radius', 'Radius', 16, [ $tc => 'border-radius: {{SIZE}}{{UNIT}};' ], 40 );
		$this->box( 'ticket_padding', 'Padding', [ 24, 24, 24, 24 ], $tc );
		$this->slider( 'notch_size', 'Notch Size', 26, [
			"$tc::before, $tc::after" => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; margin-top: calc({{SIZE}}{{UNIT}} / -2);',
			$tc . '::before'          => 'left: calc({{SIZE}}{{UNIT}} / -2);',
			$tc . '::after'           => 'right: calc({{SIZE}}{{UNIT}} / -2);',
		], 60 );
		$this->end_controls_section();

		$this->start_controls_section( 'section_eyebrow_style', [ 'label' => 'Small Line', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'eyebrow!' => '' ] ] );
		$this->typo( 'eyebrow_typography', $eye, 13, '600' );
		$this->slider( 'eyebrow_opacity', 'Opacity', null, [ $eye => 'opacity: {{SIZE}};' ], 1, [ 'default' => [ 'size' => 0.8, 'unit' => 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ] ] ] );
		$this->slider( 'eyebrow_spacing', 'Space Below', 4, [ $eye => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 30 );
		$this->slider( 'eyebrow_gap', 'Icon Gap', 6, [ $eye => 'gap: {{SIZE}}{{UNIT}};' ], 20 );
		$this->end_controls_section();

		$this->start_controls_section( 'section_title_style', [ 'label' => 'Heading', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'heading_typography', $title, 22, '800', 1.2 );
		$this->slider( 'title_spacing', 'Space Below', 14, [ $title => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 40 );
		$this->end_controls_section();

		$this->start_controls_section( 'section_code_style', [ 'label' => 'Code', 'tab' => Controls::TAB_STYLE ] );
		$this->color( 'code_bg', 'Background', 'rgba(255, 255, 255, .12)', [ $code => 'background: {{VALUE}};' ] );
		$this->box( 'code_padding', 'Padding', [ 6, 6, 6, 16 ], $code );
		$this->slider( 'code_radius', 'Radius', 12, [ $code => 'border-radius: {{SIZE}}{{UNIT}};' ], 30 );
		$this->typo( 'code_typography', $code . ' code', 18, '800', null, self::ls( 0.12 ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_copy_style', [ 'label' => 'Copy Button', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'copy_typography', $copy, 14, '700' );
		$this->box( 'copy_padding', 'Padding', [ 10, 16, 10, 16 ], $copy );
		$this->slider( 'copy_radius', 'Radius', 9, [ $copy => 'border-radius: {{SIZE}}{{UNIT}};' ], 30 );
		$this->end_controls_section();

		$this->start_controls_section( 'section_text_style', [ 'label' => 'Small Print', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'text!' => '' ] ] );
		$this->typo( 'text_typography', $small, 13 );
		$this->slider( 'text_opacity', 'Opacity', null, [ $small => 'opacity: {{SIZE}};' ], 1, [ 'default' => [ 'size' => 0.75, 'unit' => 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ] ] ] );
		$this->slider( 'text_spacing', 'Space Above', 10, [ $small => 'margin-top: {{SIZE}}{{UNIT}};' ], 30 );
		$this->end_controls_section();
	}

	protected function render_part( \WC_Order $order, array $s ) {
		$code = strtoupper( trim( (string) $s['code'] ) );
		if ( '' === $code ) {
			return '';
		}
		$exists = (bool) wc_get_coupon_id_by_code( $code );
		if ( ! $exists && 'yes' === $s['only_if_exists'] && ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			return '';
		}
		return '<div class="shelfgrid-tyc">'
			. ( '' !== $s['eyebrow'] ? '<p class="shelfgrid-tyc__eyebrow shelfgrid-d-flex">' . self::icon( 'gift' ) . esc_html( $s['eyebrow'] ) . '</p>' : '' )
			. '<p class="shelfgrid-tyc__title">' . esc_html( $s['heading'] ) . '</p>'
			. '<div class="shelfgrid-tyc__code shelfgrid-d-flex"><code>' . esc_html( $code ) . '</code><button type="button" class="shelfgrid-tyc__copy" data-shelfgrid-copy="' . esc_attr( $code ) . '">' . esc_html__( 'Copy', 'shelfgrid' ) . '</button></div>'
			. ( '' !== $s['text'] ? '<p class="shelfgrid-tyc__text">' . esc_html( $s['text'] ) . '</p>' : '' )
			. ( ! $exists && \SHELFGRID_BC\Plugin::is_editor_preview() ? '<p class="shelfgrid-ty-note">' . esc_html( 'Coupon ' . $code . ' doesn’t exist yet — it stays hidden on the site until you create it.' ) . '</p>' : '' )
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		foreach ( [ Ty_Hero_Block::class, Ty_Overview_Block::class, Ty_Timeline_Block::class, Ty_Items_Block::class, Ty_Addresses_Block::class, Ty_Payment_Block::class, Ty_Account_Block::class, Ty_Actions_Block::class, Ty_Recommendations_Block::class, Ty_Feedback_Block::class, Ty_Coupon_Block::class ] as $class ) {
			$plugin->register_block( new $class() );
		}
	}
);
