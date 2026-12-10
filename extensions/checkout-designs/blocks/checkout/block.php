<?php
/**
 * Checkout blocks: the parts a Checkout Design (ShelfGrid → Checkout Designs) is built from,
 * plus the Checkout Design block that puts a design on the checkout page. They render inside
 * WooCommerce's form.checkout and use its field names and classes, so checkout.js (totals,
 * payment boxes, validation, placing the order) works unchanged.
 *
 *   shelfgrid/woo-checkout-design    the checkout page block (active design, or a chosen one)
 *   shelfgrid/woo-checkout-fields    billing / shipping / additional fields from a drag-and-drop
 *                               repeater: type, label, width (desktop + tablet + phone), required,
 *                               options, min / max / step, character limit …
 *                               Style: outlined, filled, underline or floating labels.
 *   shelfgrid/woo-checkout-shipping  delivery options as cards (refreshed with the totals)
 *   shelfgrid/woo-checkout-summary   items, discount code, totals; can fold away (refreshed)
 *   shelfgrid/woo-checkout-payment   WooCommerce's payment methods, terms and place order button
 *   shelfgrid/woo-checkout-login     "Returning customer? Log in" / "Signed in as …"
 *
 * Cart Steps (Current Step 2), Cart Trust Badges and the Free Shipping Bar also work in checkout
 * designs.
 *
 * Style tabs are organised by part (General first, then one section per visible part). Every
 * colour, size and spacing is a control default written per block into the post CSS;
 * checkout-blocks.css keeps behaviour and structure only. Colour controls that several parts
 * share (ink, line, card, accent, muted …) keep their ids from saved designs and write the real
 * property on every part that used the old variable.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\Block_Base;
use SHELFGRID\Cart_Data;
use SHELFGRID\Cart_Designs;
use SHELFGRID\Checkout_Designs;
use SHELFGRID\Checkout_Fields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class Checkout_Part_Block extends Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	/** Default text, line and muted colours of the checkout look. */
	const INK   = '#111827';
	const LINE  = '#e5e7eb';
	const MUTED = '#6b7280';

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ Cart_Designs::STYLE, Checkout_Designs::STYLE ] );
	}

	public function get_category() {
		return 'shelfgrid-woo-checkout';
	}

	public function get_keywords() {
		return [ 'checkout', 'woocommerce', 'order', 'payment', 'shelfgrid' ];
	}

	/** @return string Markup (escaped). */
	abstract protected function render_part( array $s );

	protected function render( $content = '' ) {
		echo $this->render_part( $this->settings ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in render_part().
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

	/** Typography group: size px, weight, line height (em), letter spacing (em), transform. */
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

	protected function heading_line( $id, $label ) {
		$this->add_control( $id, [ 'label' => $label, 'type' => Controls::HEADING, 'separator' => 'before' ] );
	}

	/* ---------------------------------------------------------------------
	 * Step heading (fields, delivery, payment): a part of the block's own UI.
	 * ------------------------------------------------------------------ */

	protected function add_heading_controls( $default ) {
		$this->add_control( 'heading', [ 'label' => 'Heading', 'type' => Controls::TEXT, 'default' => $default, 'description' => 'Empty hides it.' ] );
		$this->add_control( 'step_number', [
			'label'       => 'Number Badge',
			'type'        => Controls::TEXT,
			'inline'      => true,
			'default'     => '',
			'description' => 'e.g. 1 — a numbered circle before the heading.',
		] );
	}

	/** Step Heading + Number Badge sections. */
	protected function add_heading_style() {
		$h = '{{WRAPPER}} .shelfgrid-co-h';
		$this->start_controls_section( 'section_heading_style', [ 'label' => 'Step Heading', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'heading!' => '' ] ] );
		$this->typo( 'heading_typography', $h, 20, '700', 1.3 );
		$this->color( 'heading_color', 'Color', self::INK, [ $h => 'color: {{VALUE}};' ] );
		$this->slider( 'heading_spacing', 'Space Below', 16, [ $h => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 60 );
		$this->slider( 'heading_gap', 'Space After Badge', 12, [ $h => 'gap: {{SIZE}}{{UNIT}};' ], 40 );
		$this->end_controls_section();

		$b = '{{WRAPPER}} .shelfgrid-co-h__badge';
		$this->start_controls_section( 'section_badge_style', [ 'label' => 'Number Badge', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'step_number!' => '' ] ] );
		$this->slider( 'badge_size', 'Size', 28, [ $b => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 60 );
		$this->typo( 'badge_typography', $b, 14, '700', 1.3 );
		$this->color( 'badge', 'Background', self::INK, [ $b => 'background: {{VALUE}};' ] );
		$this->color( 'badge_ink', 'Number', '#ffffff', [ $b => 'color: {{VALUE}};' ] );
		$this->add_control( 'badge_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 50 ], 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ $b => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	protected function heading_html( array $s ) {
		if ( '' === (string) $s['heading'] ) {
			return '';
		}
		$badge = '' !== (string) $s['step_number'] ? '<span class="shelfgrid-co-h__badge shelfgrid-d-inline-flex" aria-hidden="true">' . esc_html( $s['step_number'] ) . '</span>' : '';
		return '<h3 class="shelfgrid-co-h">' . $badge . '<span>' . esc_html( $s['heading'] ) . '</span></h3>';
	}

	/** Live (checkout page / refresh) or editor preview. */
	protected static function live() {
		return ! \SHELFGRID_BC\Plugin::is_editor_preview() && WC()->cart;
	}
}

/* ========================================================================
 * Checkout Design (on the checkout page).
 * ===================================================================== */

class Checkout_Design_Block extends Checkout_Part_Block {

	public function get_name() {
		return 'checkout-design';
	}

	public function get_title() {
		return 'Checkout Design (ShelfGrid)';
	}

	public function get_icon() {
		return 'money-alt';
	}

	public function get_category() {
		return 'shelfgrid';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_design', [ 'label' => 'Checkout Design' ] );
		$this->add_control( 'design', [
			'label'       => 'Design',
			'type'        => Controls::REMOTE_SELECT,
			'endpoint'    => 'shelfgrid-checkout-designs',
			'placeholder' => 'Active design',
			'description' => 'Empty uses the active design (ShelfGrid → Checkout Designs).',
		] );
		$this->add_control( 'design_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Put this block on the WooCommerce checkout page in place of the Checkout block. The order received and pay-for-order screens keep WooCommerce\'s own layout.',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_design_style', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->color( 'text_color', 'Text Color', self::INK, [ '{{WRAPPER}}' => 'color: {{VALUE}};' ] );
		$this->slider(
			'notice_spacing',
			'Space Below Notices',
			20,
			[ '{{WRAPPER}} .shelfgrid-checkout .woocommerce-NoticeGroup-checkout, {{WRAPPER}} .shelfgrid-checkout .woocommerce-NoticeGroup-updateOrderReview' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
			60
		);
		$this->end_controls_section();
	}

	protected function render_part( array $s ) {
		return Checkout_Designs::render_checkout( Checkout_Designs::processing_design_id() );
	}
}

/* ========================================================================
 * Fields.
 * ===================================================================== */

class Checkout_Fields_Block extends Checkout_Part_Block {

	/** Defaults that depend on Field Style (used while the design hasn't set its own). */
	const STYLE_DEFAULTS = [
		'filled'    => [ 'field_bg' => '#f3f4f6', 'line' => 'transparent' ],
		'underline' => [
			'field_bg'      => 'transparent',
			'line'          => 'rgba(17, 24, 39, .25)',
			'radius'        => [ 'size' => 0, 'unit' => 'px' ],
			'input_padding' => [ 'top' => '0', 'right' => '14', 'bottom' => '0', 'left' => '0', 'unit' => 'px', 'isLinked' => false ],
		],
	];

	public function get_name() {
		return 'checkout-fields';
	}

	public function get_title() {
		return 'Checkout Fields';
	}

	public function get_icon() {
		return 'feedback';
	}

	/** Field Style picks some defaults (filled: grey boxes without a line; underline: a bottom line only). */
	public function prepare_settings( array $attributes ) {
		$style = (string) ( $attributes['field_style'] ?? 'outlined' );
		foreach ( self::STYLE_DEFAULTS[ $style ] ?? [] as $id => $value ) {
			if ( ! array_key_exists( $id, $attributes ) ) {
				$attributes[ $id ] = $value;
			}
		}
		return parent::prepare_settings( $attributes );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_fields', [ 'label' => 'Fields' ] );
		$this->add_control( 'section', [
			'label'       => 'Section',
			'type'        => Controls::SELECT,
			'default'     => 'billing',
			'options'     => [ 'billing' => 'Billing (contact + address)', 'shipping' => 'Shipping address', 'order' => 'Additional information' ],
			'description' => 'Use each section once per design. Keys get the billing_ / shipping_ prefix automatically.',
		] );
		$this->add_heading_controls( 'Billing details' );
		$this->add_control( 'ship_toggle', [
			'label'     => 'Different Address Toggle',
			'type'      => Controls::TEXT,
			'default'   => 'Ship to a different address?',
			'condition' => [ 'section' => 'shipping' ],
		] );

		$r      = new \SHELFGRID_BC\Repeater();
		$inputs = [ 'text', 'email', 'tel', 'url', 'number', 'textarea', 'select', 'multiselect', 'date', 'time', 'datetime-local', 'month', 'week' ];
		$r->add_control( 'label', [ 'label' => 'Label', 'type' => Controls::TEXT, 'default' => 'New field' ] );
		$r->add_control( 'type', [ 'label' => 'Type', 'type' => Controls::SELECT, 'default' => 'text', 'options' => Checkout_Fields::TYPES ] );
		$r->add_control( 'key', [
			'label'       => 'Field Key',
			'type'        => Controls::TEXT,
			'default'     => 'custom_field',
			'description' => 'Unique. Letters, numbers and _. Keep WooCommerce keys (first_name, email …) for core fields.',
		] );
		$r->add_control( 'width', [ 'label' => 'Width', 'type' => Controls::SELECT, 'inline' => true, 'default' => '100', 'options' => Checkout_Fields::WIDTHS ] );
		$r->add_control( 'width_tablet', [ 'label' => 'Tablet Width', 'type' => Controls::SELECT, 'inline' => true, 'default' => '', 'options' => [ '' => 'Same as desktop' ] + Checkout_Fields::WIDTHS ] );
		$r->add_control( 'width_mobile', [ 'label' => 'Phone Width', 'type' => Controls::SELECT, 'inline' => true, 'default' => '100', 'options' => Checkout_Fields::WIDTHS ] );
		$r->add_control( 'required', [ 'label' => 'Required', 'type' => Controls::SWITCHER, 'default' => '', 'condition' => [ 'type!' => [ 'heading', 'paragraph', 'hidden' ] ] ] );
		$r->add_control( 'placeholder', [ 'label' => 'Placeholder', 'type' => Controls::TEXT, 'default' => '', 'condition' => [ 'type' => $inputs ] ] );
		$r->add_control( 'options', [
			'label'       => 'Choices',
			'type'        => Controls::TEXTAREA,
			'default'     => "one|Option one\ntwo|Option two",
			'description' => 'One per line: value | Label (or just Label).',
			'condition'   => [ 'type' => [ 'select', 'radio', 'radio_list', 'multicheck', 'multiselect' ] ],
		] );
		$ranged = [ 'number', 'range', 'date', 'time', 'datetime-local', 'month', 'week' ];
		$r->add_control( 'min', [ 'label' => 'Minimum', 'type' => Controls::TEXT, 'inline' => true, 'default' => '', 'description' => 'Number, or a date like 2026-12-31 / time like 09:00.', 'condition' => [ 'type' => $ranged ] ] );
		$r->add_control( 'max', [ 'label' => 'Maximum', 'type' => Controls::TEXT, 'inline' => true, 'default' => '', 'condition' => [ 'type' => $ranged ] ] );
		$r->add_control( 'step', [ 'label' => 'Step', 'type' => Controls::TEXT, 'inline' => true, 'default' => '', 'condition' => [ 'type' => [ 'number', 'range', 'time' ] ] ] );
		$r->add_control( 'maxlength', [ 'label' => 'Max Characters', 'type' => Controls::NUMBER, 'inline' => true, 'default' => '', 'condition' => [ 'type' => [ 'text', 'email', 'tel', 'url', 'textarea' ] ] ] );
		$r->add_control( 'default', [ 'label' => 'Default Value', 'type' => Controls::TEXT, 'default' => '', 'condition' => [ 'type!' => [ 'heading', 'paragraph' ] ] ] );
		$r->add_control( 'description', [ 'label' => 'Help Text', 'type' => Controls::TEXT, 'default' => '' ] );
		$r->add_control( 'validate', [
			'label'     => 'Validation',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => '',
			'options'   => [ '' => 'None', 'email' => 'Email', 'phone' => 'Phone', 'postcode' => 'Postcode' ],
			'condition' => [ 'type' => [ 'text', 'email', 'tel' ] ],
		] );
		$r->add_control( 'enabled', [ 'label' => 'Show', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'fields', [
			'label'       => 'Fields',
			'type'        => Controls::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{{ label }}}',
			'item_label'  => 'Field',
			'description' => 'Drag by the grip to reorder. Switch "Show" off to hide a field without deleting it. Keep Country and Email in Billing.',
			'default'     => Checkout_Fields::defaults( 'billing' ),
		] );
		$this->end_controls_section();

		$this->register_style_controls();
	}

	protected function register_style_controls() {
		$w      = '{{WRAPPER}}';
		$f      = $w . ' .shelfgrid-cof__grid .form-row';
		$inputs = "$f .input-text, $f select";
		$s2     = $w . ' .form-row .select2-container .select2-selection--single';
		$focus  = "$f .input-text:focus, $f select:focus, $w .form-row .select2-container--open .select2-selection--single, $w .form-row .select2-container--focus .select2-selection--single";
		$float  = $w . '.shelfgrid-cof--floating .shelfgrid-cof__grid .form-row';
		$f_text = ':is(.shelfgrid-ft-text, .shelfgrid-ft-email, .shelfgrid-ft-tel, .shelfgrid-ft-url, .shelfgrid-ft-number, .shelfgrid-ft-date, .shelfgrid-ft-time, .shelfgrid-ft-datetime-local, .shelfgrid-ft-month, .shelfgrid-ft-week)';
		$f_all  = ':is(.shelfgrid-ft-text, .shelfgrid-ft-email, .shelfgrid-ft-tel, .shelfgrid-ft-url, .shelfgrid-ft-number, .shelfgrid-ft-textarea, .shelfgrid-ft-date, .shelfgrid-ft-time, .shelfgrid-ft-datetime-local, .shelfgrid-ft-month, .shelfgrid-ft-week, .shelfgrid-ft-country, .shelfgrid-ft-state, .shelfgrid-ft-select)';
		$f_upw  = $w . '.shelfgrid-checkout-fields.shelfgrid-cof--floating .shelfgrid-cof__grid .form-row';
		$f_up   = $f_upw . ':is(.shelfgrid-ft-text, .shelfgrid-ft-email, .shelfgrid-ft-tel, .shelfgrid-ft-url, .shelfgrid-ft-number, .shelfgrid-ft-textarea, .shelfgrid-ft-date, .shelfgrid-ft-time, .shelfgrid-ft-datetime-local, .shelfgrid-ft-month, .shelfgrid-ft-week):is(:focus-within, :has(.input-text:not(:placeholder-shown))) > label, '
			. $f_upw . ':is(.shelfgrid-ft-country, .shelfgrid-ft-state, .shelfgrid-ft-select, .shelfgrid-ft-date, .shelfgrid-ft-time, .shelfgrid-ft-datetime-local, .shelfgrid-ft-month, .shelfgrid-ft-week) > label';
		$radio  = $w . ' .shelfgrid-ft-radio label.radio';
		$chip   = $w . ' .shelfgrid-cof__choice';
		$toggle = $w . ' .shelfgrid-toggle input.input-checkbox';
		$ship   = $w . ' .shelfgrid-cof__ship-toggle';

		/* General ------------------------------------------------------- */
		$this->start_controls_section( 'section_fields_style', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'field_style', [
			'label'        => 'Field Style',
			'type'         => Controls::SELECT,
			'default'      => 'outlined',
			'options'      => [ 'outlined' => 'Outlined', 'filled' => 'Filled', 'underline' => 'Underline', 'floating' => 'Floating labels' ],
			'prefix_class' => 'shelfgrid-cof--',
			'description'  => 'Filled and Underline start from their own background, border and radius.',
		] );
		$this->slider( 'gap_x', 'Column Gap', 14, [ $w . ' .shelfgrid-cof__grid' => 'column-gap: {{SIZE}}{{UNIT}};' ], 48, [ 'responsive' => true ] );
		$this->slider( 'gap_y', 'Row Gap', 16, [ $w . ' .shelfgrid-cof__grid' => 'row-gap: {{SIZE}}{{UNIT}};' ], 48, [ 'responsive' => true ] );
		$this->end_controls_section();

		$this->add_heading_style();

		/* Labels -------------------------------------------------------- */
		$this->start_controls_section( 'section_label_style', [ 'label' => 'Labels', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'label_typography', "$f > label, $f > legend", 14, '600', 1.4 );
		$this->color( 'label_color', 'Color', self::INK, [
			"$f > label, $f > legend, $w .form-row label.checkbox, $ship label" => 'color: {{VALUE}};',
			$w . ' .shelfgrid-cof__subhead' => 'color: {{VALUE}};',
			$f_up                           => 'color: {{VALUE}};',
		] );
		$this->slider( 'label_spacing', 'Space Below', 6, [ "$f > label, $f > legend" => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 30 );
		$this->color( 'required_color', 'Required Mark', '#dc2626', [ $w . ' .form-row .required' => 'color: {{VALUE}};' ] );
		$this->heading_line( 'subhead_heading', 'Heading Rows' );
		$this->typo( 'subhead_typography', $w . ' .shelfgrid-cof__subhead', 15, '700' );
		$this->slider( 'subhead_spacing', 'Space Above', 8, [ $w . ' .shelfgrid-cof__subhead' => 'margin-top: {{SIZE}}{{UNIT}};' ], 40 );
		$this->heading_line( 'float_heading', 'Floating Labels' );
		$this->color( 'float_color', 'Resting Color', self::MUTED, [ "$float$f_all > label" => 'color: {{VALUE}};' ], [ 'condition' => [ 'field_style' => 'floating' ] ] );
		$this->slider( 'float_size', 'Resting Size', 15, [ "$float$f_all > label" => 'font-size: {{SIZE}}{{UNIT}};' ], 24, [ 'condition' => [ 'field_style' => 'floating' ] ] );
		$this->slider( 'float_size_up', 'Raised Size', 11, [ $f_up => 'font-size: {{SIZE}}{{UNIT}};' ], 20, [ 'condition' => [ 'field_style' => 'floating' ] ] );
		$this->end_controls_section();

		/* Inputs -------------------------------------------------------- */
		$this->start_controls_section( 'section_input_style', [ 'label' => 'Inputs', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'input_typography', "$inputs, $s2 .select2-selection__rendered, $w .shelfgrid-cof__range output", 15, '', 1.3 );
		$this->slider( 'height', 'Field Height', 48, [
			"$inputs, $s2"                                   => 'height: {{SIZE}}{{UNIT}};',
			$radio                                           => 'min-height: {{SIZE}}{{UNIT}};',
			$float . ':is(.shelfgrid-ft-text, .shelfgrid-ft-email, .shelfgrid-ft-tel, .shelfgrid-ft-url, .shelfgrid-ft-number) > label' => 'top: calc({{SIZE}}{{UNIT}} / 2);',
			"$float$f_text .input-text, $float:is(.shelfgrid-ft-country, .shelfgrid-ft-state, .shelfgrid-ft-select) select, $w.shelfgrid-cof--floating .form-row .select2-container .select2-selection--single" => 'height: calc({{SIZE}}{{UNIT}} + 8px);',
		], 72, [ 'range' => [ 'px' => [ 'min' => 34, 'max' => 72 ] ] ] );
		$this->box( 'input_padding', 'Padding', [ 0, 14, 0, 14 ], $inputs, 'padding' );
		$this->slider( 'radius', 'Radius', 10, [
			"$inputs, $s2, $radio, $ship" => 'border-radius: {{SIZE}}{{UNIT}};',
			$w . ' .shelfgrid-cof__note'  => 'border-radius: {{SIZE}}{{UNIT}};',
		], 30 );
		$this->start_controls_tabs( 'input_state_tabs' );
		$this->start_controls_tab( 'input_tab_normal', [ 'label' => 'Normal' ] );
		$this->color( 'ink', 'Text', self::INK, [
			$w                                         => 'color: {{VALUE}};',
			"$inputs, $s2 .select2-selection__rendered, $radio, $chip, $w .shelfgrid-ft-radio_list label.radio, $w .shelfgrid-cof__range output" => 'color: {{VALUE}};',
			$w . ' .shelfgrid-cof__note'               => 'color: {{VALUE}};',
			"$f .input-text::placeholder"              => 'color: color-mix(in srgb, {{VALUE}} 42%, transparent);',
			$toggle                                    => 'background: color-mix(in srgb, {{VALUE}} 18%, transparent);',
			$w . ' .shelfgrid-ft-radio label.radio::before' => 'border-color: color-mix(in srgb, {{VALUE}} 30%, transparent);',
			"$w:is(.shelfgrid-cof--underline, .shelfgrid-cof--filled) .shelfgrid-cof__ship-toggle" => 'border-color: transparent; background: color-mix(in srgb, {{VALUE}} 5%, transparent);',
		] );
		$this->color( 'field_bg', 'Background', '#ffffff', [ "$inputs, $s2, $radio, $chip, $ship" => 'background-color: {{VALUE}};' ] );
		$this->color( 'line', 'Border', '#d1d5db', [ "$inputs, $s2, $radio, $chip, $ship, $f.woocommerce-validated .input-text" => 'border-color: {{VALUE}};' ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'input_tab_focus', [ 'label' => 'Focus' ] );
		$this->color( 'focus', 'Focus / Selected', self::INK, [
			$focus => 'border-color: {{VALUE}}; box-shadow: 0 0 0 3px color-mix(in srgb, {{VALUE}} 16%, transparent);',
			"$w.shelfgrid-cof--underline .shelfgrid-cof__grid .form-row .input-text:focus, $w.shelfgrid-cof--underline .shelfgrid-cof__grid .form-row select:focus" => 'box-shadow: 0 1px 0 {{VALUE}};',
			"$w .form-row input.input-checkbox, $ship input, $chip input" => 'accent-color: {{VALUE}};',
			"$toggle:checked"                                   => 'background: {{VALUE}};',
			"$toggle:focus-visible, $w .shelfgrid-ft-radio input.input-radio:focus-visible + label.radio" => 'outline-color: {{VALUE}};',
			$w . ' .shelfgrid-ft-radio input.input-radio:checked + label.radio' => 'border-color: {{VALUE}}; box-shadow: 0 0 0 1px {{VALUE}};',
			$w . ' .shelfgrid-ft-radio input.input-radio:checked + label.radio::before' => 'border-color: {{VALUE}}; background: {{VALUE}};',
			$chip . ':has(input:checked)'                       => 'border-color: {{VALUE}}; background: color-mix(in srgb, {{VALUE}} 8%, {{field_bg.VALUE}});',
			$w . ' .shelfgrid-cof__note'                        => 'background: color-mix(in srgb, {{VALUE}} 6%, transparent);',
		] );
		$this->color( 'field_bg_focus', 'Background (Filled)', '#ffffff', [ "$w.shelfgrid-cof--filled .shelfgrid-cof__grid .form-row .input-text:focus, $w.shelfgrid-cof--filled .shelfgrid-cof__grid .form-row select:focus" => 'background-color: {{VALUE}};' ], [ 'condition' => [ 'field_style' => 'filled' ] ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'input_tab_error', [ 'label' => 'Error' ] );
		$this->color( 'error', 'Error', '#dc2626', [
			"$f.woocommerce-invalid .input-text, $f.woocommerce-invalid select, $w .form-row.woocommerce-invalid .select2-selection" => 'border-color: {{VALUE}};',
			"$w .form-row.woocommerce-invalid > label, $w .checkout-inline-error-message" => 'color: {{VALUE}};',
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Help text ----------------------------------------------------- */
		$help = "$w .form-row .description, $w.shelfgrid-checkout-fields .form-row .woocommerce-input-wrapper .description"; // beats WooCommerce's tooltip colours
		$this->start_controls_section( 'section_help_style', [ 'label' => 'Help Text', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'help_typography', "$help, $w .checkout-inline-error-message, $w .shelfgrid-cof__subtext", 13, '', 1.45 );
		$this->color( 'muted', 'Color', self::MUTED, [ "$help, $w .shelfgrid-cof__subtext, $w .form-row .optional" => 'color: {{VALUE}};' ] );
		$this->slider( 'help_spacing', 'Space Above', 6, [ "$help, $w .checkout-inline-error-message" => 'margin-top: {{SIZE}}{{UNIT}};' ], 30 );
		$this->heading_line( 'note_heading', 'Note Rows' );
		$this->typo( 'note_typography', $w . ' .shelfgrid-cof__note', 14, '', 1.5 );
		$this->box( 'note_padding', 'Padding', [ 12, 14, 12, 14 ], $w . ' .shelfgrid-cof__note' );
		$this->end_controls_section();

		/* Choices (checkboxes, toggles, radio cards, chips) -------------- */
		$this->start_controls_section( 'section_choice_style', [ 'label' => 'Choices', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'choice_typography', "$radio, $chip, $w .form-row label.checkbox, $ship label, $w .shelfgrid-ft-radio_list label.radio", 14, '500' );
		$this->slider( 'choice_gap', 'Gap', 8, [ $w . ' .shelfgrid-ft-radio .woocommerce-input-wrapper, ' . $w . ' .shelfgrid-cof__choices' => 'gap: {{SIZE}}{{UNIT}};' ], 30 );
		$this->box( 'radio_padding', 'Radio Card Padding', [ 10, 14, 10, 42 ], $radio );
		$this->box( 'chip_padding', 'Chip Padding', [ 8, 14, 8, 14 ], $chip );
		$this->slider( 'chip_radius', 'Chip Radius', 999, [ $chip => 'border-radius: {{SIZE}}{{UNIT}};' ], 999 );
		$this->color( 'knob_color', 'Knob / Dot', '#ffffff', [
			$toggle . '::before'                                => 'background: {{VALUE}};',
			$w . ' .shelfgrid-ft-radio label.radio::before'     => 'background: {{VALUE}};',
			$w . ' .shelfgrid-ft-radio input.input-radio:checked + label.radio::before' => 'box-shadow: inset 0 0 0 4px {{VALUE}};',
		] );
		$this->end_controls_section();

		/* Ship to a different address ------------------------------------ */
		$this->start_controls_section( 'section_ship_toggle_style', [ 'label' => 'Address Toggle', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'section' => 'shipping' ] ] );
		$this->box( 'toggle_padding', 'Padding', [ 14, 16, 14, 16 ], $ship );
		$this->slider( 'toggle_spacing', 'Space Below', 14, [ $ship => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 40 );
		$this->end_controls_section();
	}

	/** Fields to render: WooCommerce's (filtered by the design in use) on the page, built from the rows in the editor. */
	private function fields_for( $section, array $s ) {
		if ( self::live() ) {
			$all = WC()->checkout()->get_checkout_fields();
			if ( isset( $all[ $section ] ) && Checkout_Designs::fields_config( Checkout_Designs::processing_design_id() ) ) {
				return $all[ $section ];
			}
		}
		$fields = Checkout_Fields::build( $section, (array) $s['fields'], Checkout_Fields::base_core( $section ), $s['field_style'] );
		foreach ( $fields as $key => &$args ) {
			if ( in_array( $args['type'] ?? '', [ 'state' ], true ) ) {
				$args['country'] = WC()->countries->get_base_country();
			}
		}
		return $fields;
	}

	private function value( $key, array $args ) {
		if ( self::live() ) {
			return WC()->checkout()->get_value( $key );
		}
		if ( 'country' === ( $args['type'] ?? '' ) ) {
			return WC()->countries->get_base_country();
		}
		return $args['default'] ?? '';
	}

	private function grid_html( $section, array $s, $wrapper ) {
		$html = '<div class="' . esc_attr( $wrapper ) . ' shelfgrid-cof__grid shelfgrid-d-grid">';
		foreach ( $this->fields_for( $section, $s ) as $key => $args ) {
			$args['return'] = true;
			$html          .= woocommerce_form_field( $key, $args, $this->value( $key, $args ) );
		}
		return $html . '</div>';
	}

	protected function render_part( array $s ) {
		$section = in_array( $s['section'], [ 'billing', 'shipping', 'order' ], true ) ? $s['section'] : 'billing';
		$live    = self::live();
		$html    = '<div class="shelfgrid-cof">' . $this->heading_html( $s );

		if ( 'billing' === $section ) {
			$html .= '<div class="woocommerce-billing-fields">' . $this->grid_html( 'billing', $s, 'woocommerce-billing-fields__field-wrapper' ) . '</div>';
			$html .= $live ? $this->account_html() : '';
		} elseif ( 'shipping' === $section ) {
			if ( $live && ( ! WC()->cart->needs_shipping_address() || 'billing_only' === get_option( 'woocommerce_ship_to_destination' ) ) ) {
				return '';
			}
			$checked = $live ? apply_filters( 'woocommerce_ship_to_different_address_checked', 'shipping' === get_option( 'woocommerce_ship_to_destination' ) ? 1 : 0 ) : 0; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			$html   .= '<div class="woocommerce-shipping-fields">'
				. '<p id="ship-to-different-address" class="shelfgrid-cof__ship-toggle"><label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">'
				. '<input id="ship-to-different-address-checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" type="checkbox" name="ship_to_different_address" value="1"' . checked( $checked, 1, false ) . '> <span>' . esc_html( $s['ship_toggle'] ) . '</span></label></p>'
				. '<div class="shipping_address"' . ( $live ? '' : ' style="display:block"' ) . '>' . $this->grid_html( 'shipping', $s, 'woocommerce-shipping-fields__field-wrapper' ) . '</div>'
				. '</div>';
		} else {
			$html .= '<div class="woocommerce-additional-fields">' . $this->grid_html( 'order', $s, 'woocommerce-additional-fields__field-wrapper' ) . '</div>';
		}
		return $html . '</div>';
	}

	/** Create-account fields for guests (WooCommerce's form-billing.php part). */
	private function account_html() {
		$checkout = WC()->checkout();
		if ( is_user_logged_in() || ! $checkout->is_registration_enabled() ) {
			return '';
		}
		$html = '<div class="woocommerce-account-fields shelfgrid-cof__account">';
		if ( ! $checkout->is_registration_required() ) {
			$html .= '<p class="form-row form-row-wide create-account"><label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox"><input class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" id="createaccount"' . checked( ( true === $checkout->get_value( 'createaccount' ) || ( true === apply_filters( 'woocommerce_create_account_default_checked', false ) ) ), true, false ) . ' type="checkbox" name="createaccount" value="1"> <span>' . esc_html__( 'Create an account?', 'shelfgrid' ) . '</span></label></p>'; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
		}
		$fields = $checkout->get_checkout_fields( 'account' );
		if ( $fields ) {
			$html .= '<div class="create-account shelfgrid-cof__grid shelfgrid-d-grid">';
			foreach ( $fields as $key => $args ) {
				$args['return'] = true;
				$html          .= woocommerce_form_field( $key, $args, $checkout->get_value( $key ) );
			}
			$html .= '</div>';
		}
		return $html . '</div>';
	}
}

/* ========================================================================
 * Delivery (shipping methods).
 * ===================================================================== */

class Checkout_Shipping_Block extends Checkout_Part_Block {

	public function get_name() {
		return 'checkout-shipping';
	}

	public function get_title() {
		return 'Checkout Delivery Options';
	}

	public function get_icon() {
		return 'airplane';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_ship', [ 'label' => 'Delivery' ] );
		$this->add_heading_controls( 'Delivery' );
		$this->add_control( 'empty_text', [ 'label' => 'No Options Text', 'type' => Controls::TEXT, 'default' => 'Enter your address to see delivery options.' ] );
		$this->end_controls_section();

		$w    = '{{WRAPPER}}';
		$list = $w . ' #shipping_method.shelfgrid-cosh__list';
		$opt  = $w . ' #shipping_method .shelfgrid-cosh__opt';
		$dot  = $w . ' .shelfgrid-cosh__opt::before';
		$on   = $w . ' #shipping_method .shelfgrid-cosh__item:is(.is-checked, :has(input:checked)) .shelfgrid-cosh__opt';
		$note = $w . ' .shelfgrid-cosh__note';

		$this->start_controls_section( 'section_ship_general', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->slider( 'option_gap', 'Space Between Options', 10, [ $list => 'gap: {{SIZE}}{{UNIT}};' ], 40 );
		$this->color( 'ink', 'Text', self::INK, [
			$w   => 'color: {{VALUE}};',
			$opt => 'color: {{VALUE}};',
			$dot => 'border-color: color-mix(in srgb, {{VALUE}} 30%, transparent);',
		] );
		$this->end_controls_section();

		$this->add_heading_style();

		$this->start_controls_section( 'section_ship_style', [ 'label' => 'Options', 'tab' => Controls::TAB_STYLE ] );
		$this->slider( 'option_height', 'Min Height', 58, [ $opt => 'min-height: {{SIZE}}{{UNIT}};' ], 120 );
		$this->box( 'option_padding', 'Padding', [ 14, 16, 14, 46 ], $opt );
		$this->slider( 'radius', 'Radius', 12, [ "$opt, $note" => 'border-radius: {{SIZE}}{{UNIT}};' ], 30 );
		$this->start_controls_tabs( 'option_state_tabs' );
		$this->start_controls_tab( 'option_tab_normal', [ 'label' => 'Normal' ] );
		$this->color( 'card', 'Background', '#ffffff', [
			"$opt, $dot" => 'background: {{VALUE}};',
			$on . '::before' => 'box-shadow: inset 0 0 0 4px {{VALUE}};',
		] );
		$this->color( 'line', 'Border', self::LINE, [ "$opt, $note" => 'border-color: {{VALUE}};' ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'option_tab_selected', [ 'label' => 'Selected' ] );
		$this->color( 'accent', 'Selected', self::INK, [
			$on              => 'border-color: {{VALUE}}; box-shadow: 0 0 0 1px {{VALUE}};',
			$on . '::before' => 'border-color: {{VALUE}}; background: {{VALUE}};',
			$w . ' .shelfgrid-cosh__opt:has(input:focus-visible)' => 'outline-color: {{VALUE}};',
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->heading_line( 'name_heading', 'Name' );
		$this->typo( 'name_typography', $w . ' .shelfgrid-cosh__name', 15, '600' );
		$this->heading_line( 'cost_heading', 'Price' );
		$this->typo( 'cost_typography', $w . ' .shelfgrid-cosh__cost', 15, '700' );
		$this->end_controls_section();

		$this->start_controls_section( 'section_ship_note_style', [ 'label' => 'No Options Text', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'note_typography', $note, 14 );
		$this->color( 'muted', 'Color', self::MUTED, [ $note => 'color: {{VALUE}};' ] );
		$this->box( 'note_padding', 'Padding', [ 14, 16, 14, 16 ], $note );
		$this->end_controls_section();
	}

	protected function render_part( array $s ) {
		$data = Cart_Data::get();
		$ship = $data['shipping'];
		if ( empty( $ship['needed'] ) ) {
			return '';
		}
		$html = '<div class="shelfgrid-cosh">' . $this->heading_html( $s );
		foreach ( $ship['packages'] as $package ) {
			$i = (int) $package['index'];
			if ( ! $package['methods'] ) {
				$html .= '<p class="shelfgrid-cosh__note">' . esc_html( $s['empty_text'] ) . '</p>';
				continue;
			}
			$single = 1 === count( $package['methods'] );
			$html  .= '<ul class="shelfgrid-cosh__list woocommerce-shipping-methods" id="shipping_method">';
			foreach ( $package['methods'] as $m ) {
				$id    = 'shipping_method_' . $i . '_' . sanitize_title( $m['id'] );
				$input = $single
					? '<input type="hidden" name="shipping_method[' . $i . ']" data-index="' . $i . '" id="' . esc_attr( $id ) . '" value="' . esc_attr( $m['id'] ) . '" class="shipping_method">'
					: '<input type="radio" name="shipping_method[' . $i . ']" data-index="' . $i . '" id="' . esc_attr( $id ) . '" value="' . esc_attr( $m['id'] ) . '" class="shipping_method"' . checked( $m['checked'], true, false ) . '>';
				$html .= '<li class="shelfgrid-cosh__item' . ( $m['checked'] || $single ? ' is-checked' : '' ) . '"><label class="shelfgrid-cosh__opt" for="' . esc_attr( $id ) . '">' . $input
					. '<span class="shelfgrid-cosh__name">' . esc_html( $m['label'] ) . '</span><span class="shelfgrid-cosh__cost">' . wp_kses_post( $m['cost_html'] ) . '</span></label></li>';
			}
			$html .= '</ul>';
		}
		return $html . '</div>';
	}
}

/* ========================================================================
 * Order summary.
 * ===================================================================== */

class Checkout_Summary_Block extends Checkout_Part_Block {

	public function get_name() {
		return 'checkout-summary';
	}

	public function get_title() {
		return 'Checkout Order Summary';
	}

	public function get_icon() {
		return 'list-view';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_sum', [ 'label' => 'Summary' ] );
		$this->add_control( 'heading', [ 'label' => 'Heading', 'type' => Controls::TEXT, 'default' => 'Order summary' ] );
		$this->add_control( 'show_images', [ 'label' => 'Product Photos', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_coupon', [ 'label' => 'Discount Code Field', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'coupon_placeholder', [ 'label' => 'Discount Placeholder', 'type' => Controls::TEXT, 'default' => 'Discount code', 'condition' => [ 'show_coupon' => 'yes' ] ] );
		$this->add_control( 'collapsible', [
			'label'       => 'Fold Away',
			'type'        => Controls::SELECT,
			'default'     => 'mobile',
			'options'     => [ 'mobile' => 'On phones', 'always' => 'Always', 'never' => 'Never' ],
			'description' => 'A "Show order summary · $total" bar that opens the details.',
		] );
		$this->add_control( 'sticky', [ 'label' => 'Sticky on Desktop', 'type' => Controls::SWITCHER, 'default' => 'yes', 'prefix_class' => 'shelfgrid-cos--sticky-' ] );
		$this->add_control( 'frame', [ 'label' => 'Card Frame', 'type' => Controls::SWITCHER, 'default' => 'yes', 'prefix_class' => 'shelfgrid-cos--frame-' ] );
		$this->end_controls_section();

		$this->register_style_controls();
	}

	protected function register_style_controls() {
		$w      = '{{WRAPPER}}';
		$panel  = "$w.shelfgrid-cos--frame-yes .shelfgrid-cos--fold-always.is-open .shelfgrid-cos__panel";
		$mpanel = "$w.shelfgrid-cos--frame-yes .shelfgrid-cos--fold-mobile.is-open .shelfgrid-cos__panel";
		$tog    = "$w .shelfgrid-cos__toggle, $w .shelfgrid-cos__toggle:hover, $w .shelfgrid-cos__toggle:focus";
		$thumb  = $w . ' .shelfgrid-cos__thumb';
		$qty    = $w . ' .shelfgrid-cos__qty';
		$code   = $w . ' .shelfgrid-cos__code';
		$apply  = "$w .shelfgrid-cos__apply, $w .shelfgrid-cos__apply:focus";
		$coupon = $w . ' .shelfgrid-cos__coupon';
		$total  = $w . ' .shelfgrid-cos__total';
		$row    = $w . ' .shelfgrid-cos__row';

		/* General: the card frame and the shared colours ---------------- */
		$this->start_controls_section( 'section_sum_style', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		// The frame: always when the summary never folds, from 768px when it folds on phones; a folded
		// summary frames its open panel instead.
		$frame  = "$w.shelfgrid-cos--frame-yes .shelfgrid-cos--fold-never, $tog, $panel";
		$dframe = '@media (min-width: 768px) ' . $w . '.shelfgrid-cos--frame-yes .shelfgrid-cos--fold-mobile';
		$mframe = '@media (max-width: 767px) ' . $mpanel;
		$this->color( 'ink', 'Text', self::INK, [
			"$w .shelfgrid-cos, $w .shelfgrid-cos__title, $tog, $code" => 'color: {{VALUE}};',
			$apply                           => 'border-color: {{VALUE}}; color: {{VALUE}};',
			$w . ' .shelfgrid-cos__apply:hover' => 'border-color: {{VALUE}}; background: {{VALUE}};',
			$w . ' .shelfgrid-cs__chip'          => 'color: {{VALUE}}; background-color: color-mix(in srgb, {{VALUE}} 9%, transparent);',
			$w . ' .shelfgrid-cs__chip-x:hover'  => 'background-color: color-mix(in srgb, {{VALUE}} 12%, transparent);',
		] );
		$this->color( 'card', 'Card Background', '#ffffff', [
			$frame                           => 'background: {{VALUE}};',
			$dframe                          => 'background: {{VALUE}};',
			$mframe                          => 'background: {{VALUE}};',
			$qty                             => 'box-shadow: 0 0 0 2px {{VALUE}};',
			$w . ' .shelfgrid-cos__apply:hover' => 'color: {{VALUE}};',
		] );
		$this->color( 'line', 'Lines / Border', self::LINE, [
			"$frame, $code, $coupon, $total" => 'border-color: {{VALUE}};',
			$dframe                          => 'border-color: {{VALUE}};',
			$mframe                          => 'border-color: {{VALUE}};',
		] );
		$this->slider( 'radius', 'Radius', 14, [
			$frame  => 'border-radius: {{SIZE}}{{UNIT}};',
			$dframe => 'border-radius: {{SIZE}}{{UNIT}};',
			$mframe => 'border-radius: {{SIZE}}{{UNIT}};',
		], 32 );
		$pad = 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};';
		$this->box( 'box_padding', 'Card Padding', [ 22, 22, 22, 22 ], '', 'padding', [
			'selectors' => [ "$w.shelfgrid-cos--frame-yes .shelfgrid-cos--fold-never" => $pad, $dframe => $pad ],
			'condition' => [ 'frame' => 'yes' ],
		] );
		$this->box( 'panel_padding', 'Open Panel Padding', [ 20, 20, 20, 20 ], $panel, 'padding', [ 'condition' => [ 'frame' => 'yes', 'collapsible' => 'always' ] ] );
		$this->box( 'phone_panel_padding', 'Open Panel Padding (Phones)', [ 18, 18, 18, 18 ], '', 'padding', [
			'selectors' => [ $mframe => $pad ],
			'condition' => [ 'frame' => 'yes', 'collapsible' => 'mobile' ],
		] );
		$this->slider( 'sticky_top', 'Sticky Offset', 24, [
			"$w.shelfgrid-cos--sticky-yes" => 'top: calc({{SIZE}}{{UNIT}} + var(--wp-admin--admin-bar--height, 0px));',
			'@media (min-width: 768px) .shelfgrid-econ:has(> ' . $w . '.shelfgrid-cos--sticky-yes)' => 'top: calc({{SIZE}}{{UNIT}} + var(--wp-admin--admin-bar--height, 0px));',
		], 120, [ 'condition' => [ 'sticky' => 'yes' ] ] );
		$this->end_controls_section();

		/* Fold-away bar ----------------------------------------------- */
		$this->start_controls_section( 'section_toggle_style', [ 'label' => 'Toggle Bar', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'collapsible!' => 'never' ] ] );
		$this->typo( 'toggle_typography', $tog, 15 );
		$this->typo( 'toggle_label_typography', $w . ' .shelfgrid-cos__toggle-label', null, '600', null, [ 'label' => 'Label Typography' ] );
		$this->box( 'toggle_padding', 'Padding', [ 14, 16, 14, 16 ], $tog );
		$this->slider( 'panel_spacing', 'Space Above Details', 14, [ "$w .shelfgrid-cos--fold-always.is-open .shelfgrid-cos__panel" => 'margin-top: {{SIZE}}{{UNIT}};', '@media (max-width: 767px) ' . $w . ' .shelfgrid-cos--fold-mobile.is-open .shelfgrid-cos__panel' => 'margin-top: {{SIZE}}{{UNIT}};' ], 40 );
		$this->end_controls_section();

		/* Title --------------------------------------------------------- */
		$title = $w . ' .shelfgrid-cos__title';
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'heading!' => '' ] ] );
		$this->typo( 'heading_typography', $title, 20, '700' );
		$this->color( 'title_color', 'Color', '', [ $title => 'color: {{VALUE}};' ], [ 'description' => 'Empty uses the Text colour.' ] );
		$this->slider( 'title_spacing', 'Space Below', 16, [ $title => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 40 );
		$this->end_controls_section();

		/* Items --------------------------------------------------------- */
		$this->start_controls_section( 'section_items_style', [ 'label' => 'Items', 'tab' => Controls::TAB_STYLE ] );
		$this->slider( 'items_gap', 'Space Between', 14, [ $w . ' .shelfgrid-cos__items' => 'gap: {{SIZE}}{{UNIT}};', $w . ' .shelfgrid-cos__item' => 'gap: {{SIZE}}{{UNIT}};' ], 40 );
		$this->slider( 'items_spacing', 'Space Below List', 16, [ $w . ' .shelfgrid-cos__items' => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 40 );
		$this->typo( 'name_typography', $w . ' .shelfgrid-cos__name', 14, '600', 1.35, [ 'label' => 'Name Typography' ] );
		$this->typo( 'meta_typography', $w . ' .shelfgrid-cos__meta', 12, '', null, [ 'label' => 'Details Typography' ] );
		$this->typo( 'price_typography', $w . ' .shelfgrid-cos__price', 14, '600', null, [ 'label' => 'Price Typography' ] );
		$this->heading_line( 'thumb_heading', 'Photo' );
		$this->slider( 'thumb_size', 'Size', 60, [ $thumb => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 120, [ 'condition' => [ 'show_images' => 'yes' ] ] );
		$this->slider( 'thumb_radius', 'Radius', 10, [ $thumb => 'border-radius: {{SIZE}}{{UNIT}};' ], 60, [ 'condition' => [ 'show_images' => 'yes' ] ] );
		$this->color( 'thumb_bg', 'Photo Background', '#f3f4f6', [ $thumb => 'background: {{VALUE}};' ] );
		$this->heading_line( 'qty_heading', 'Quantity Badge' );
		$this->typo( 'qty_typography', $qty, 12, '700' );
		$this->color( 'qty_color', 'Number', '#ffffff', [ $qty => 'color: {{VALUE}};' ] );
		$this->end_controls_section();

		/* Coupon field -------------------------------------------------- */
		$this->start_controls_section( 'section_coupon_style', [ 'label' => 'Coupon Field', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_coupon' => 'yes' ] ] );
		$this->box( 'coupon_padding', 'Padding', [ 14, 0, 14, 0 ], $coupon );
		$this->slider( 'coupon_spacing', 'Space Below', 14, [ $coupon => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 40 );
		$this->slider( 'coupon_gap', 'Gap', 8, [ $coupon => 'gap: {{SIZE}}{{UNIT}};' ], 30 );
		$this->slider( 'coupon_height', 'Height', 44, [ "$code, $apply, $w .shelfgrid-cos__apply:hover" => 'height: {{SIZE}}{{UNIT}};' ], 70 );
		$this->slider( 'coupon_radius', 'Radius', 10, [ "$code, $apply, $w .shelfgrid-cos__apply:hover" => 'border-radius: {{SIZE}}{{UNIT}};' ], 40 );
		$this->typo( 'code_typography', $code, 14, '', null, [ 'label' => 'Input Typography', 'text_transform' => [ 'default' => 'uppercase' ] ] );
		$this->box( 'code_padding', 'Input Padding', [ 0, 12, 0, 12 ], $code );
		$this->heading_line( 'apply_heading', 'Apply Button' );
		$this->typo( 'apply_typography', "$apply, $w .shelfgrid-cos__apply:hover", 14, '700', null, [ 'label' => 'Button Typography' ] );
		$this->box( 'apply_padding', 'Button Padding', [ 0, 16, 0, 16 ], "$apply, $w .shelfgrid-cos__apply:hover" );
		$this->color( 'msg_color', 'Message', '#15803d', [ $w . ' .shelfgrid-cos__msg' => 'color: {{VALUE}};' ] );
		$this->color( 'msg_error_color', 'Error Message', '#dc2626', [ $w . ' .shelfgrid-cos__msg.is-error' => 'color: {{VALUE}};' ] );
		$this->typo( 'msg_typography', $w . ' .shelfgrid-cos__msg', 13, '', null, [ 'label' => 'Message Typography' ] );
		$this->end_controls_section();

		/* Rows ---------------------------------------------------------- */
		$this->start_controls_section( 'section_rows_style', [ 'label' => 'Rows', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'row_typography', $row, 15 );
		$this->box( 'row_padding', 'Padding', [ 6, 0, 6, 0 ], $row );
		$this->color( 'muted', 'Labels / Secondary Text', self::MUTED, [
			"$row dt, $w .shelfgrid-cos__muted, $w .shelfgrid-cos__meta, $w .shelfgrid-cos__total small" => 'color: {{VALUE}};',
			$qty                                => 'background: {{VALUE}};',
			$code . '::placeholder'             => 'color: {{VALUE}};',
			$w . ' .shelfgrid-cs__chip-x'       => 'color: {{VALUE}};',
		] );
		$this->typo( 'value_typography', $row . ' dd', null, '600', null, [ 'label' => 'Value Typography' ] );
		$this->slider( 'muted_size', 'Placeholder Text Size', 13, [ $w . ' .shelfgrid-cos__muted' => 'font-size: {{SIZE}}{{UNIT}};' ], 30, [ 'description' => '“Enter your address” in the Shipping row.' ] );
		$this->color( 'discount', 'Discount', '#dc2626', [ $row . ' dd.is-discount' => 'color: {{VALUE}};', $w . ' .shelfgrid-cs__chip-x:hover' => 'color: {{VALUE}};' ], [ 'description' => 'Also the remove (×) of an applied code on hover.' ] );
		$chip = $w . ' .shelfgrid-cs__chip';
		$this->heading_line( 'chip_heading', 'Applied Code' );
		$this->typo( 'chip_typography', $chip, 12, '700', null, [ 'label' => 'Code Typography', 'letter_spacing' => [ 'default' => [ 'size' => 0.04, 'unit' => 'em' ] ] ] );
		$this->box( 'chip_padding', 'Code Padding', [ 3, 4, 3, 9 ], $chip );
		$this->slider( 'chip_radius', 'Code Radius', 999, [ $chip => 'border-radius: {{SIZE}}{{UNIT}};' ], 999 );
		$this->slider( 'chip_x_padding', 'Remove (×) Padding', 3, [ $chip . '-x' => 'padding: {{SIZE}}{{UNIT}};' ], 12 );
		$this->add_control( 'chip_x_radius', [
			'label'      => 'Remove (×) Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 50 ], 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ $chip . '-x' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Total --------------------------------------------------------- */
		$this->start_controls_section( 'section_total_style', [ 'label' => 'Total', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'total_typography', $total, 21, '800' );
		$this->color( 'total_color', 'Color', '', [ $total => 'color: {{VALUE}};' ], [ 'description' => 'Empty uses the Text colour.' ] );
		$this->slider( 'total_spacing', 'Space Above', 10, [ $total => 'margin-top: {{SIZE}}{{UNIT}};' ], 40 );
		$this->slider( 'total_padding', 'Space Above (Inside Line)', 14, [ $total => 'padding-top: {{SIZE}}{{UNIT}};' ], 40 );
		$this->end_controls_section();
	}

	protected function render_part( array $s ) {
		$data  = Cart_Data::get();
		$panel = 'shelfgrid-cos-' . sanitize_html_class( $this->get_id() ?: wp_unique_id() );
		$rows  = '<div class="shelfgrid-cos__row shelfgrid-d-flex"><dt>' . esc_html__( 'Subtotal', 'shelfgrid' ) . '</dt><dd>' . wp_kses_post( $data['subtotal_html'] ) . '</dd></div>';
		foreach ( $data['coupons'] as $c ) {
			$rows .= '<div class="shelfgrid-cos__row shelfgrid-d-flex shelfgrid-cos__row--coupon"><dt><span class="shelfgrid-cs__chip shelfgrid-d-inline-flex">' . Cart_Part_Block::icon( 'tag' ) . esc_html( strtoupper( $c['code'] ) ) . '<a href="#" class="woocommerce-remove-coupon shelfgrid-cs__chip-x shelfgrid-d-inline-flex" data-coupon="' . esc_attr( $c['code'] ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: coupon code */ __( 'Remove coupon %s', 'shelfgrid' ), $c['code'] ) ) . '">' . Cart_Part_Block::icon( 'x' ) . '</a></span></dt><dd class="is-discount">' . wp_kses_post( $c['amount_html'] ) . '</dd></div>';
		}
		foreach ( $data['fees'] as $f ) {
			$rows .= '<div class="shelfgrid-cos__row shelfgrid-d-flex"><dt>' . esc_html( $f['name'] ) . '</dt><dd>' . wp_kses_post( $f['amount_html'] ) . '</dd></div>';
		}
		if ( ! empty( $data['shipping']['needed'] ) ) {
			$ship  = '' !== $data['shipping']['total_html'] ? wp_kses_post( $data['shipping']['total_html'] ) : '<span class="shelfgrid-cos__muted">' . esc_html__( 'Enter your address', 'shelfgrid' ) . '</span>';
			$rows .= '<div class="shelfgrid-cos__row shelfgrid-d-flex"><dt>' . esc_html__( 'Shipping', 'shelfgrid' ) . '</dt><dd>' . $ship . '</dd></div>';
		}
		foreach ( $data['taxes'] as $t ) {
			$rows .= '<div class="shelfgrid-cos__row shelfgrid-d-flex"><dt>' . esc_html( $t['name'] ) . '</dt><dd>' . wp_kses_post( $t['amount_html'] ) . '</dd></div>';
		}

		$items = '';
		foreach ( $data['items'] as $item ) {
			$thumb  = 'yes' === $s['show_images'] ? '<span class="shelfgrid-cos__thumb">' . ( $item['image_id'] ? wp_get_attachment_image( $item['image_id'], 'woocommerce_gallery_thumbnail', false, [ 'alt' => '' ] ) : wc_placeholder_img( 'woocommerce_gallery_thumbnail' ) ) . '<span class="shelfgrid-cos__qty shelfgrid-d-inline-flex" aria-label="' . esc_attr( sprintf( /* translators: %d: item quantity */ __( 'Quantity: %d', 'shelfgrid' ), $item['qty'] ) ) . '">' . (int) $item['qty'] . '</span></span>' : '';
			$items .= '<li class="shelfgrid-cos__item shelfgrid-d-flex">' . $thumb . '<span class="shelfgrid-cos__info shelfgrid-d-flex"><span class="shelfgrid-cos__name">' . $item['name_html'] . ( 'yes' !== $s['show_images'] ? ' × ' . (int) $item['qty'] : '' ) . '</span>' . ( $item['meta_html'] ? '<span class="shelfgrid-cos__meta">' . wp_kses_post( $item['meta_html'] ) . '</span>' : '' ) . '</span><span class="shelfgrid-cos__price">' . wp_kses_post( $item['subtotal_html'] ) . '</span></li>';
		}

		$coupon = '';
		if ( 'yes' === $s['show_coupon'] && ! empty( $data['coupons_on'] ) ) {
			$coupon = '<div class="shelfgrid-cos__coupon" data-shelfgrid-co-coupon><label class="screen-reader-text" for="' . esc_attr( $panel ) . '-code">' . esc_html__( 'Discount code', 'shelfgrid' ) . '</label>'
				. '<input type="text" id="' . esc_attr( $panel ) . '-code" class="shelfgrid-cos__code" placeholder="' . esc_attr( $s['coupon_placeholder'] ) . '" autocomplete="off" autocapitalize="characters" spellcheck="false">'
				. '<button type="button" class="shelfgrid-cos__apply">' . esc_html__( 'Apply', 'shelfgrid' ) . '</button><p class="shelfgrid-cos__msg" role="status"></p></div>';
		}

		$mode = in_array( $s['collapsible'], [ 'mobile', 'always', 'never' ], true ) ? $s['collapsible'] : 'mobile';
		return '<div class="shelfgrid-cos shelfgrid-cos--fold-' . esc_attr( $mode ) . ' woocommerce-checkout-review-order" data-shelfgrid-cos>'
			. ( 'never' !== $mode ? '<button type="button" class="shelfgrid-cos__toggle" aria-expanded="false" aria-controls="' . esc_attr( $panel ) . '"><span class="shelfgrid-cos__toggle-label shelfgrid-d-inline-flex">' . Cart_Part_Block::icon( 'bag' ) . '<span>' . esc_html__( 'Show order summary', 'shelfgrid' ) . '</span></span><strong>' . wp_kses_post( $data['total_html'] ) . '</strong></button>' : '' )
			. '<div class="shelfgrid-cos__panel" id="' . esc_attr( $panel ) . '">'
			. ( '' !== $s['heading'] ? '<h3 class="shelfgrid-cos__title">' . esc_html( $s['heading'] ) . '</h3>' : '' )
			. '<ul class="shelfgrid-cos__items shelfgrid-d-grid">' . $items . '</ul>'
			. $coupon
			. '<dl class="shelfgrid-cos__rows">' . $rows . '</dl>'
			. '<div class="shelfgrid-cos__total"><span>' . esc_html__( 'Total', 'shelfgrid' ) . '</span><span>' . wp_kses_post( $data['total_html'] ) . '</span></div>'
			. '</div></div>';
	}
}

/* ========================================================================
 * Payment + place order.
 * ===================================================================== */

class Checkout_Payment_Block extends Checkout_Part_Block {

	public function get_name() {
		return 'checkout-payment';
	}

	public function get_title() {
		return 'Checkout Payment';
	}

	public function get_icon() {
		return 'money';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_pay', [ 'label' => 'Payment' ] );
		$this->add_heading_controls( 'Payment' );
		$this->add_control( 'button_text', [
			'label'       => 'Place Order Button',
			'type'        => Controls::TEXT,
			'default'     => '',
			'placeholder' => 'Place order',
			'description' => 'Empty keeps WooCommerce\'s text. %s is the order total, e.g. "Pay %s".',
		] );
		$this->add_control( 'secure_text', [ 'label' => 'Secure Note', 'type' => Controls::TEXT, 'default' => 'Payments are secure and encrypted.' ] );
		$this->end_controls_section();

		$w      = '{{WRAPPER}}';
		$p      = $w . ' .shelfgrid-copay #payment';
		$list   = $p . ' ul.payment_methods';
		$li     = $list . ' li';
		$label  = $li . ' > label';
		$desc   = $p . ' div.payment_box';
		$terms  = $w . ' .shelfgrid-copay .woocommerce-terms-and-conditions-wrapper';
		$btn    = "$p #place_order, $p #place_order:focus";
		$hover  = $p . ' #place_order:hover';
		$secure = $w . ' .shelfgrid-copay__secure';

		$this->start_controls_section( 'section_pay_general', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->color( 'ink', 'Text', self::INK, [
			$w                   => 'color: {{VALUE}};',
			"$li, $label"        => 'color: {{VALUE}};',
			$terms . ' a'        => 'color: {{VALUE}};',
		] );
		$this->color( 'muted', 'Secondary Text', self::MUTED, [ "$desc, $terms, $secure" => 'color: {{VALUE}};' ] );
		$this->end_controls_section();

		$this->add_heading_style();

		$this->start_controls_section( 'section_pay_style', [ 'label' => 'Methods', 'tab' => Controls::TAB_STYLE ] );
		$this->slider( 'method_gap', 'Space Between', 10, [ $list => 'gap: {{SIZE}}{{UNIT}};' ], 40 );
		$this->slider( 'methods_spacing', 'Space Below', 16, [ $list => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 60 );
		$this->slider( 'radius', 'Radius', 12, [
			$li   => 'border-radius: {{SIZE}}{{UNIT}};',
			$desc => 'border-radius: 0 0 {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}};',
		], 30 );
		$this->start_controls_tabs( 'method_state_tabs' );
		$this->start_controls_tab( 'method_tab_normal', [ 'label' => 'Normal' ] );
		$this->color( 'card', 'Method Background', '#ffffff', [ $li => 'background: {{VALUE}};' ] );
		$this->color( 'line', 'Border', self::LINE, [ $li => 'border-color: {{VALUE}};' ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'method_tab_selected', [ 'label' => 'Selected' ] );
		$this->color( 'accent', 'Selected Method', self::INK, [
			$li . ':has(input:checked)' => 'border-color: {{VALUE}}; box-shadow: 0 0 0 1px {{VALUE}};',
			$li . ' > input.input-radio' => 'accent-color: {{VALUE}};',
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->heading_line( 'method_label_heading', 'Name' );
		$this->typo( 'method_typography', $label, 15, '600' );
		$this->box( 'method_padding', 'Padding', [ 16, 12, 16, 12 ], $label );
		$this->heading_line( 'method_desc_heading', 'Description' );
		$this->typo( 'desc_typography', $desc, 14 );
		$this->box( 'desc_padding', 'Padding', [ 0, 16, 16, 44 ], $desc );
		$this->end_controls_section();

		$this->start_controls_section( 'section_terms_style', [ 'label' => 'Terms', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'terms_typography', $terms, 13, '', 1.5 );
		$this->slider( 'terms_spacing', 'Space Below', 14, [ $terms => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 40 );
		$this->slider( 'privacy_spacing', 'Paragraph Spacing', 10, [ $w . ' .shelfgrid-copay .woocommerce-privacy-policy-text p' => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 40 );
		$this->end_controls_section();

		$this->start_controls_section( 'section_button_style', [ 'label' => 'Button', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'btn_typography', "$btn, $hover", 17, '700', 1.2 );
		$this->slider( 'btn_height', 'Height', 56, [ $btn => 'min-height: {{SIZE}}{{UNIT}};' ], 76, [ 'range' => [ 'px' => [ 'min' => 40, 'max' => 76 ] ] ] );
		$this->box( 'btn_padding', 'Padding', [ 0, 24, 0, 24 ], $btn );
		$this->slider( 'btn_radius', 'Radius', 12, [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ], 40 );
		$this->start_controls_tabs( 'btn_state_tabs' );
		$this->start_controls_tab( 'btn_tab_normal', [ 'label' => 'Normal' ] );
		$this->color( 'btn', 'Background', self::INK, [ $btn => 'background: {{VALUE}};' ] );
		$this->color( 'btn_ink', 'Text', '#ffffff', [ "$btn, $hover" => 'color: {{VALUE}};' ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'btn_tab_hover', [ 'label' => 'Hover' ] );
		$this->color( 'btn_hover', 'Background', '#000000', [ $hover => 'background: {{VALUE}};' ] );
		$this->color( 'btn_ink_hover', 'Text', '', [ $hover => 'color: {{VALUE}};' ], [ 'description' => 'Empty keeps the normal text colour.' ] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		$this->start_controls_section( 'section_secure_style', [ 'label' => 'Secure Note', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'secure_text!' => '' ] ] );
		$this->typo( 'secure_typography', $secure, 13 );
		$this->slider( 'secure_spacing', 'Space Above', 12, [ $secure => 'margin-top: {{SIZE}}{{UNIT}};' ], 40 );
		$this->slider( 'secure_gap', 'Icon Gap', 6, [ $secure => 'gap: {{SIZE}}{{UNIT}};' ], 20 );
		$this->end_controls_section();
	}

	/** Editor stand-in: the enabled gateways, the first selected, and the button. */
	private function preview_html( array $s ) {
		$gateways = array_filter( WC()->payment_gateways()->payment_gateways(), static fn( $g ) => 'yes' === $g->enabled );
		$list     = '';
		$n        = 0;
		foreach ( $gateways ?: [ (object) [ 'id' => 'demo', 'title' => __( 'Cash on delivery', 'shelfgrid' ), 'description' => __( 'Pay with cash upon delivery.', 'shelfgrid' ) ] ] as $g ) {
			$title = is_object( $g ) && method_exists( $g, 'get_title' ) ? $g->get_title() : $g->title;
			$desc  = is_object( $g ) && method_exists( $g, 'get_description' ) ? $g->get_description() : $g->description;
			$list .= '<li class="wc_payment_method payment_method_' . esc_attr( $g->id ) . '"><input type="radio" class="input-radio" name="shelfgrid_preview_pm"' . checked( 0 === $n, true, false ) . ' disabled> <label>' . esc_html( $title ) . '</label>' . ( 0 === $n && $desc ? '<div class="payment_box"><p>' . esc_html( $desc ) . '</p></div>' : '' ) . '</li>';
			$n++;
		}
		$text = '' !== $s['button_text'] ? str_replace( '%s', html_entity_decode( wp_strip_all_tags( wc_price( 67.14 ) ) ), $s['button_text'] ) : __( 'Place order', 'shelfgrid' );
		return '<div id="payment" class="woocommerce-checkout-payment"><ul class="wc_payment_methods payment_methods methods">' . $list . '</ul><div class="form-row place-order"><button type="button" class="button alt" id="place_order">' . esc_html( $text ) . '</button></div></div>';
	}

	protected function render_part( array $s ) {
		if ( self::live() ) {
			ob_start();
			woocommerce_checkout_payment();
			$payment = ob_get_clean();
		} else {
			$payment = $this->preview_html( $s );
		}
		return '<div class="shelfgrid-copay">' . $this->heading_html( $s ) . $payment
			. ( '' !== $s['secure_text'] ? '<p class="shelfgrid-copay__secure shelfgrid-d-flex">' . Cart_Part_Block::icon( 'lock' ) . esc_html( $s['secure_text'] ) . '</p>' : '' )
			. '</div>';
	}
}

/* ========================================================================
 * Returning customer bar.
 * ===================================================================== */

class Checkout_Login_Block extends Checkout_Part_Block {

	public function get_name() {
		return 'checkout-login';
	}

	public function get_title() {
		return 'Checkout Returning Customer';
	}

	public function get_icon() {
		return 'admin-users';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_login', [ 'label' => 'Returning Customer' ] );
		$this->add_control( 'guest_text', [ 'label' => 'Text for Guests', 'type' => Controls::TEXT, 'default' => 'Have an account?' ] );
		$this->add_control( 'link_text', [ 'label' => 'Log In Link', 'type' => Controls::TEXT, 'default' => 'Log in for faster checkout' ] );
		$this->add_control( 'style', [
			'label'        => 'Style',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'bar',
			'options'      => [ 'bar' => 'Tinted bar', 'plain' => 'Plain text' ],
			'prefix_class' => 'shelfgrid-col--',
		] );
		$this->end_controls_section();

		$w   = '{{WRAPPER}}';
		$bar = $w . ' .shelfgrid-col';
		$this->start_controls_section( 'section_login_style', [ 'label' => 'Bar', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'text_typography', $bar, 14 );
		$this->color( 'ink', 'Text', self::INK, [ "$w, $bar" => 'color: {{VALUE}};' ] );
		$this->color( 'bg', 'Background', '#ffffff', [ $bar => 'background: color-mix(in srgb, {{ink.VALUE}} 5%, {{VALUE}});' ], [
			'description' => 'Tinted with 5% of the text colour.',
			'condition'   => [ 'style' => 'bar' ],
		] );
		$this->box( 'bar_padding', 'Padding', [ 12, 16, 12, 16 ], $bar, 'padding', [ 'condition' => [ 'style' => 'bar' ] ] );
		$this->slider( 'radius', 'Radius', 12, [ $bar => 'border-radius: {{SIZE}}{{UNIT}};' ], 30, [ 'condition' => [ 'style' => 'bar' ] ] );
		$this->slider( 'bar_gap', 'Gap', 10, [ $bar => 'column-gap: {{SIZE}}{{UNIT}};' ], 30 );
		$this->color( 'muted', 'Secondary Text', self::MUTED, [ $w . ' .shelfgrid-col__muted' => 'color: {{VALUE}};' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_login_icon_style', [ 'label' => 'Icon', 'tab' => Controls::TAB_STYLE ] );
		$this->slider( 'icon_size', 'Size', 18, [ $bar . ' .shelfgrid-ico' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 40 );
		$this->color( 'icon_color', 'Color', self::MUTED, [ $bar . ' .shelfgrid-ico' => 'color: {{VALUE}};' ] );
		$this->end_controls_section();

		$link = $w . ' .shelfgrid-col__link';
		$this->start_controls_section( 'section_login_link_style', [ 'label' => 'Link', 'tab' => Controls::TAB_STYLE ] );
		$this->typo( 'link_typography', $link, null, '700' );
		$this->start_controls_tabs( 'link_color_tabs' );
		$this->start_controls_tab( 'link_tab_normal', [ 'label' => 'Normal' ] );
		$this->color( 'accent', 'Color', self::INK, [ $link => 'color: {{VALUE}};' ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'link_tab_hover', [ 'label' => 'Hover' ] );
		$this->color( 'link_color_hover', 'Color', '', [ $link . ':hover' => 'color: {{VALUE}};' ] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	protected function render_part( array $s ) {
		$checkout = wc_get_checkout_url();
		if ( self::live() && is_user_logged_in() ) {
			$user = wp_get_current_user();
			return '<p class="shelfgrid-col shelfgrid-d-flex">' . Cart_Part_Block::icon( 'check' ) . '<span>' . esc_html( sprintf( /* translators: %s: user display name */ __( 'Signed in as %s', 'shelfgrid' ), $user->display_name ) ) . ' <span class="shelfgrid-col__muted">(' . esc_html( $user->user_email ) . ')</span></span> <a class="shelfgrid-col__link" href="' . esc_url( wp_logout_url( $checkout ) ) . '">' . esc_html__( 'Not you? Log out', 'shelfgrid' ) . '</a></p>';
		}
		return '<p class="shelfgrid-col shelfgrid-d-flex">' . Cart_Part_Block::icon( 'support' ) . '<span>' . esc_html( $s['guest_text'] ) . '</span> <a class="shelfgrid-col__link" href="' . esc_url( wp_login_url( $checkout ) ) . '">' . esc_html( $s['link_text'] ) . '</a></p>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		foreach ( [ Checkout_Design_Block::class, Checkout_Fields_Block::class, Checkout_Shipping_Block::class, Checkout_Summary_Block::class, Checkout_Payment_Block::class, Checkout_Login_Block::class ] as $class ) {
			$plugin->register_block( new $class() );
		}
	}
);
