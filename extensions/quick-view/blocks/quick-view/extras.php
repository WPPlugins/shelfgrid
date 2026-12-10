<?php
/**
 * Quick View blocks for the parts of a product page around the add-to-cart form
 * (styles: qv-extras.css):
 *
 *   shelfgrid/woo-qv-actions   "Add to Wishlist" / "Add to Compare" text links. The same stand-in
 *                         toggles as the product cards (assets/js/card-kit.js, kept in this
 *                         browser), so a card's heart and this link follow each other.
 *   shelfgrid/woo-qv-delivery  "Order in the next 5 hours 12 minutes to get it between Friday, 6th Nov
 *                         and Tuesday, 10th Nov": business days from the store's own settings
 *                         below, in the site's time zone. assets/js/qv-delivery.js ticks the
 *                         countdown and switches to the next day's window at the cutoff.
 *   shelfgrid/woo-qv-share     share links (Facebook, X, LinkedIn, Pinterest, WhatsApp, email, copy link);
 *                         plain links to each network's share URL, no SDKs.
 *   shelfgrid/woo-qv-payments  accepted-payment badges (drawn here, no image files) with an optional
 *                         line of text, on an optional tinted box.
 *   shelfgrid/woo-qv-nav       previous / next product arrows (hovering one shows that product's photo,
 *                         name and price) and a "back to products" grid icon.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Shared stylesheet for the blocks in this file. */
abstract class QV_Extra_Block extends QV_Block {

	const EXTRA_STYLE = 'shelfgrid-qv-extras';

	public function register_assets() {
		parent::register_assets();
		if ( ! wp_style_is( self::EXTRA_STYLE, 'registered' ) ) {
			wp_register_style( self::EXTRA_STYLE, SHELFGRID_QV_URL . 'blocks/quick-view/qv-extras.css', [ self::STYLE ], (string) filemtime( SHELFGRID_QV_PATH . 'blocks/quick-view/qv-extras.css' ) );
		}
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::EXTRA_STYLE ] );
	}

	/** Inline SVG icon (24 grid, stroked). */
	protected static function icon( $paths, $class = '' ) {
		return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths . '</svg>';
	}
}

/* ========================================================================
 * Wishlist / Compare links.
 * ===================================================================== */

class QV_Actions_Block extends QV_Extra_Block {

	public function get_name() {
		return 'qv-actions';
	}

	public function get_title() {
		return 'QV Wishlist & Compare';
	}

	public function get_icon() {
		return 'heart';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_actions', [ 'label' => 'Links' ] );
		$this->add_control( 'actions_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'The same wishlist and compare lists as the product cards\' heart and compare toggles (kept in the shopper\'s browser).',
		] );
		$this->add_control( 'show_wish', [ 'label' => 'Wishlist', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'wish_text', [ 'label' => 'Text', 'type' => Controls::TEXT, 'default' => 'Add to Wishlist', 'condition' => [ 'show_wish' => 'yes' ] ] );
		$this->add_control( 'wish_on_text', [ 'label' => 'Text When Added', 'type' => Controls::TEXT, 'default' => 'Added to Wishlist', 'condition' => [ 'show_wish' => 'yes' ] ] );
		$this->add_control( 'show_compare', [ 'label' => 'Compare', 'type' => Controls::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$this->add_control( 'compare_text', [ 'label' => 'Text', 'type' => Controls::TEXT, 'default' => 'Add to Compare', 'condition' => [ 'show_compare' => 'yes' ] ] );
		$this->add_control( 'compare_on_text', [ 'label' => 'Text When Added', 'type' => Controls::TEXT, 'default' => 'Added to Compare', 'condition' => [ 'show_compare' => 'yes' ] ] );
		$this->add_control( 'compare_first', [ 'label' => 'Compare First', 'type' => Controls::SWITCHER, 'default' => '' ] );
		$this->add_control( 'layout', [
			'label'        => 'Layout',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'stacked',
			'separator'    => 'before',
			'options'      => [ 'stacked' => 'Stacked', 'inline' => 'In a row' ],
			'prefix_class' => 'shelfgrid-qv-act--',
		] );
		$this->end_controls_section();

		$b = '{{WRAPPER}} .shelfgrid-qv-act .shelfgrid-qv-act__btn';
		$this->add_general_section( null, false, function () {
			$this->add_px( 'act_gap', 'Gap', [
				'{{WRAPPER}} .shelfgrid-qv-act' => 'gap: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}}.shelfgrid-qv-act--inline .shelfgrid-qv-act' => 'column-gap: calc({{SIZE}}{{UNIT}} * 2.5);',
			], 8, 40, [ 'responsive' => true, 'description' => 'In a row the links sit 2.5 times further apart.' ] );
		} );

		$this->start_controls_section( 'section_actions_style', [ 'label' => 'Links', 'tab' => Controls::TAB_STYLE ] );
		// Note: the links reset their font to the surrounding text (font: inherit in qv-extras.css, which
		// outranks this group), as they always have.
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'act_typography', 'selector' => '{{WRAPPER}} .shelfgrid-qv-act__btn' ] );
		$this->add_control( 'act_line_height', [
			'label'     => 'Line Height',
			'type'      => Controls::SLIDER,
			'size_units' => [ '' ],
			'range'     => [ '' => [ 'min' => 1, 'max' => 2.5, 'step' => .05 ] ],
			'default'   => [ 'size' => 1.4, 'unit' => '' ],
			// With :hover / :focus too: the stylesheet's font reset on those states would reset it.
			'selectors' => [ $b . ', ' . $b . ':hover, ' . $b . ':focus' => 'line-height: {{SIZE}};' ],
		] );
		$this->start_controls_tabs( 'act_tabs' );
		$this->start_controls_tab( 'act_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'act_color', 'Color', [ $b . ', ' . $b . ':hover, ' . $b . ':focus' => 'color: {{VALUE}};' ], 'inherit' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'act_hover_tab', [ 'label' => 'Hover / Added' ] );
		$this->add_color( 'act_hover', 'Color', [ $b . ':hover, ' . $b . '.is-active' => 'color: {{VALUE}};' ], '#111' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_px( 'act_icon_gap', 'Icon / Text Gap', [ $b => 'gap: {{SIZE}}{{UNIT}};' ], 8, 30, [ 'separator' => 'before' ] );
		$this->add_px( 'act_icon_size', 'Icon Size', [ '{{WRAPPER}} .shelfgrid-qv-act__icon' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], [ 'size' => 1.1, 'unit' => 'em' ], 3, [
			'size_units' => [ 'em', 'px' ],
			'range'      => [ 'em' => [ 'min' => .5, 'max' => 3, 'step' => .05 ], 'px' => [ 'min' => 8, 'max' => 40 ] ],
		] );
		$this->end_controls_section();
	}

	private static function link( $class, $id, $icon, $off, $on ) {
		return '<button type="button" class="' . $class . ' shelfgrid-qv-act__btn" data-product-id="' . (int) $id . '" aria-pressed="false">' . $icon
			. '<span class="shelfgrid-qv-act__off">' . esc_html( $off ) . '</span><span class="shelfgrid-qv-act__on">' . esc_html( '' !== trim( (string) $on ) ? $on : $off ) . '</span></button>';
	}

	protected function render_qv( \WC_Product $product, array $s ) {
		$links = [];
		if ( 'yes' === $s['show_wish'] ) {
			$links['wish'] = self::link( 'shelfgrid-kc__wish', $product->get_id(), self::icon( '<path d="M19.5 12.57 12 20l-7.5-7.43A5 5 0 1 1 12 6.01a5 5 0 1 1 7.5 6.56z"/>', 'shelfgrid-qv-act__icon' ), $s['wish_text'], $s['wish_on_text'] );
		}
		if ( 'yes' === $s['show_compare'] ) {
			$links['compare'] = self::link( 'shelfgrid-kc__compare', $product->get_id(), self::icon( '<path d="M16 3h5v5M21 3l-7 7M8 21H3v-5M3 21l7-7"/>', 'shelfgrid-qv-act__icon' ), $s['compare_text'], $s['compare_on_text'] );
		}
		if ( ! $links ) {
			return '';
		}
		if ( 'yes' === $s['compare_first'] ) {
			$links = array_reverse( $links );
		}
		if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			wp_enqueue_script( 'shelfgrid-card-kit' );
		}
		return '<div class="shelfgrid-qv-act shelfgrid-d-flex">' . implode( '', $links ) . '</div>';
	}
}

/* ========================================================================
 * Estimated delivery.
 * ===================================================================== */

class QV_Delivery_Block extends QV_Extra_Block {

	public function get_name() {
		return 'qv-delivery';
	}

	public function get_title() {
		return 'QV Estimated Delivery';
	}

	public function get_icon() {
		return 'calendar';
	}

	public function get_keywords() {
		return [ 'delivery', 'shipping', 'estimate', 'countdown', 'product', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_delivery', [ 'label' => 'Estimated Delivery' ] );
		$this->add_control( 'text', [
			'label'       => 'Text',
			'type'        => Controls::TEXTAREA,
			'default'     => 'Order in the next {countdown} to get it between {start} and {end}',
			'description' => '{countdown} = time left before the cutoff; {start} / {end} = the delivery window.',
		] );
		$this->add_control( 'min_days', [ 'label' => 'Earliest (days)', 'type' => Controls::NUMBER, 'default' => 3, 'min' => 0, 'max' => 60 ] );
		$this->add_control( 'max_days', [ 'label' => 'Latest (days)', 'type' => Controls::NUMBER, 'default' => 7, 'min' => 0, 'max' => 90 ] );
		$this->add_control( 'cutoff', [
			'label'       => 'Order Cutoff (hour)',
			'type'        => Controls::NUMBER,
			'default'     => 24,
			'min'         => 1,
			'max'         => 24,
			'description' => 'Orders after this hour (site time zone) ship from the next day; 24 = midnight.',
		] );
		$this->add_control( 'skip_weekends', [ 'label' => 'Business Days Only', 'type' => Controls::SWITCHER, 'default' => 'yes', 'description' => 'Saturdays and Sundays are not counted.' ] );
		$this->add_control( 'date_format', [ 'label' => 'Date Format', 'type' => Controls::TEXT, 'default' => 'l, jS M', 'description' => 'PHP date format, e.g. "D, M j".' ] );
		$this->add_control( 'show_icon', [ 'label' => 'Icon', 'type' => Controls::SWITCHER, 'default' => '' ] );
		$this->add_control( 'hide_virtual', [ 'label' => 'Hide for Virtual / Out of Stock', 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		$this->end_controls_section();

		$this->add_general_section( null, false, function () {
			$this->add_px( 'del_gap', 'Icon / Text Gap', [ '{{WRAPPER}} .shelfgrid-qv-del' => 'gap: {{SIZE}}{{UNIT}};' ], 8, 30 );
		} );

		$this->start_controls_section( 'section_delivery_style', [ 'label' => 'Text', 'tab' => Controls::TAB_STYLE ] );
		$this->add_text_style( 'del_text', '', '{{WRAPPER}} .shelfgrid-qv-del' );
		$this->end_controls_section();

		$this->start_controls_section( 'section_dates_style', [ 'label' => 'Dates', 'tab' => Controls::TAB_STYLE ] );
		$this->add_color( 'del_date_color', 'Dates Color', [ '{{WRAPPER}} .shelfgrid-qv-del__date' => 'color: {{VALUE}};' ], '#222' );
		$this->add_control( 'del_underline', [ 'label' => 'Underline Dates', 'type' => Controls::SWITCHER, 'default' => 'yes', 'prefix_class' => 'shelfgrid-qv-del-u--' ] );
		$this->add_px( 'del_underline_offset', 'Underline Offset', [ '{{WRAPPER}} .shelfgrid-qv-del__date' => 'text-decoration: underline; text-underline-offset: {{SIZE}}{{UNIT}};' ], 3, 12, [ 'condition' => [ 'del_underline' => 'yes' ] ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_count_style', [ 'label' => 'Countdown', 'tab' => Controls::TAB_STYLE ] );
		$this->add_color( 'del_count_color', 'Countdown Color', [ '{{WRAPPER}} .shelfgrid-qv-del__count' => 'color: {{VALUE}};' ], 'inherit' );
		$this->add_control( 'del_count_weight', [
			'label'     => 'Countdown Weight',
			'type'      => Controls::SELECT,
			'default'   => '600',
			'options'   => [ '400' => '400', '500' => '500', '600' => '600', '700' => '700' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-qv-del__count' => 'font-weight: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_del_icon_style', [ 'label' => 'Icon', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_icon' => 'yes' ] ] );
		$this->add_px( 'del_icon_size', 'Icon Size', [ '{{WRAPPER}} .shelfgrid-qv-del__icon' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; margin-top: .1em;' ], [ 'size' => 1.2, 'unit' => 'em' ], 3, [
			'size_units' => [ 'em', 'px' ],
			'range'      => [ 'em' => [ 'min' => .5, 'max' => 3, 'step' => .05 ], 'px' => [ 'min' => 8, 'max' => 48 ] ],
		] );
		$this->end_controls_section();
	}

	/** $days business (or calendar) days after $from. */
	private static function add_days( \DateTimeImmutable $from, $days, $skip ) {
		$d = $from;
		while ( $days > 0 ) {
			$d = $d->modify( '+1 day' );
			if ( ! $skip || (int) $d->format( 'N' ) < 6 ) {
				--$days;
			}
		}
		while ( $skip && (int) $d->format( 'N' ) >= 6 ) {
			$d = $d->modify( '+1 day' );
		}
		return $d;
	}

	/** The window for orders placed on $day: [ start, end ] formatted. */
	private static function window( \DateTimeImmutable $day, array $s ) {
		$skip = 'yes' === $s['skip_weekends'];
		$min  = max( 0, (int) $s['min_days'] );
		$max  = max( $min, (int) $s['max_days'] );
		$fmt  = '' !== trim( (string) $s['date_format'] ) ? $s['date_format'] : 'l, jS M';
		return [ wp_date( $fmt, self::add_days( $day, $min, $skip )->getTimestamp() ), wp_date( $fmt, self::add_days( $day, $max, $skip )->getTimestamp() ) ];
	}

	protected function render_qv( \WC_Product $product, array $s ) {
		if ( 'yes' === $s['hide_virtual'] && ( $product->is_virtual() || $product->is_downloadable() || ! $product->is_in_stock() ) && ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			return '';
		}
		$tz     = wp_timezone();
		$now    = new \DateTimeImmutable( 'now', $tz );
		$hour   = max( 1, min( 24, (int) $s['cutoff'] ) );
		$cut    = $now->setTime( 0, 0 )->modify( '+' . $hour . ' hours' );
		$day    = $now->setTime( 12, 0 );
		if ( $now >= $cut ) { // past today's cutoff: tomorrow's window.
			$cut = $cut->modify( '+1 day' );
			$day = $day->modify( '+1 day' );
		}
		$this_w = self::window( $day, $s );
		$next_w = self::window( $day->modify( '+1 day' ), $s );
		$left   = $cut->getTimestamp() - $now->getTimestamp();
		$count  = self::countdown( $left );
		$text   = esc_html( (string) $s['text'] );
		$text   = str_replace(
			[ '{countdown}', '{start}', '{end}' ],
			[
				'<span class="shelfgrid-qv-del__count" data-shelfgrid-del-count>' . esc_html( $count ) . '</span>',
				'<span class="shelfgrid-qv-del__date" data-shelfgrid-del-start>' . esc_html( $this_w[0] ) . '</span>',
				'<span class="shelfgrid-qv-del__date" data-shelfgrid-del-end>' . esc_html( $this_w[1] ) . '</span>',
			],
			$text
		);
		if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			wp_enqueue_script( 'shelfgrid-qv-delivery', SHELFGRID_QV_URL . 'assets/js/qv-delivery.js', [], SHELFGRID_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
		}
		$labels = [
			'h'  => /* translators: %s: number of hours */ _n_noop( '%s hour', '%s hours', 'shelfgrid' ),
			'm'  => /* translators: %s: number of minutes */ _n_noop( '%s minute', '%s minutes', 'shelfgrid' ),
		];
		$data = [
			'deadline' => $cut->getTimestamp(),
			'next'     => $next_w,
			'h'        => [ translate_nooped_plural( $labels['h'], 1, 'shelfgrid' ), translate_nooped_plural( $labels['h'], 2, 'shelfgrid' ) ],
			'm'        => [ translate_nooped_plural( $labels['m'], 1, 'shelfgrid' ), translate_nooped_plural( $labels['m'], 2, 'shelfgrid' ) ],
		];
		$icon = 'yes' === $s['show_icon'] ? self::icon( '<path d="M1 3h15v13H1zM16 8h4l3 3v5h-7z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>', 'shelfgrid-qv-del__icon' ) : '';
		return '<p class="shelfgrid-qv-del shelfgrid-d-flex" data-shelfgrid-delivery="' . esc_attr( wp_json_encode( $data ) ) . '">' . $icon . '<span>' . $text . '</span></p>';
	}

	/** "5 hours 12 minutes" (minutes rounded up, so it never reads 0 before the cutoff). */
	private static function countdown( $seconds ) {
		$mins = max( 1, (int) ceil( $seconds / 60 ) );
		$h    = intdiv( $mins, 60 );
		$m    = $mins % 60;
		$out  = [];
		if ( $h ) {
			/* translators: %s: number of hours. */
			$out[] = sprintf( _n( '%s hour', '%s hours', $h, 'shelfgrid' ), number_format_i18n( $h ) );
		}
		if ( $m || ! $h ) {
			/* translators: %s: number of minutes. */
			$out[] = sprintf( _n( '%s minute', '%s minutes', $m, 'shelfgrid' ), number_format_i18n( $m ) );
		}
		return implode( ' ', $out );
	}
}

/* ========================================================================
 * Share.
 * ===================================================================== */

class QV_Share_Block extends QV_Extra_Block {

	public function get_name() {
		return 'qv-share';
	}

	public function get_title() {
		return 'QV Share';
	}

	public function get_icon() {
		return 'share';
	}

	/** network => [ label, icon paths ]. */
	private static function networks() {
		return [
			'facebook'  => [ 'Facebook', '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>' ],
			'x'         => [ 'X', '<path d="M4 4h4.5L20 20h-4.5zM20 4l-6.6 7.2M4 20l6.6-7.2"/>' ],
			'linkedin'  => [ 'LinkedIn', '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-4 0v7h-4v-7a6 6 0 0 1 6-6zM2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/>' ],
			'pinterest' => [ 'Pinterest', '<path d="M8.5 21.5 11 12M9.6 15.9c.6.7 1.5 1.1 2.6 1.1 3 0 5-2.6 5-6s-2.4-6-6-6-6.2 2.6-6.2 5.8c0 1.3.5 2.5 1.4 3.2"/><circle cx="12" cy="12" r="10"/>' ],
			'whatsapp'  => [ 'WhatsApp', '<path d="M21 11.5a8.4 8.4 0 0 1-12.8 7.2L3 21l1.9-5a8.5 8.5 0 1 1 16.1-4.5z"/><path d="M9 9.5c.3 2.2 2.3 4.2 4.5 4.5l1-1.2 2 .8"/>' ],
			'email'     => [ 'Email', '<path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><path d="m22 6-10 7L2 6"/>' ],
			'copy'      => [ 'Copy link', '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>' ],
		];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_share', [ 'label' => 'Share' ] );
		$this->add_control( 'label', [ 'label' => 'Label', 'type' => Controls::TEXT, 'default' => '', 'placeholder' => 'Share:' ] );
		foreach ( self::networks() as $key => $net ) {
			$this->add_control( 'net_' . $key, [ 'label' => $net[0], 'type' => Controls::SWITCHER, 'default' => in_array( $key, [ 'whatsapp', 'copy' ], true ) ? '' : 'yes' ] );
		}
		$this->add_control( 'look', [
			'label'        => 'Look',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'plain',
			'separator'    => 'before',
			'options'      => [ 'plain' => 'Icons', 'circle' => 'Circles', 'square' => 'Squares' ],
			'prefix_class' => 'shelfgrid-qv-share--',
		] );
		$this->add_control( 'align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'options'   => [ 'flex-start' => [ 'title' => 'Left', 'icon' => 'text-align-left' ], 'center' => [ 'title' => 'Center', 'icon' => 'text-align-center' ], 'flex-end' => [ 'title' => 'Right', 'icon' => 'text-align-right' ] ],
			'default'   => 'flex-start',
			'selectors' => [ '{{WRAPPER}} .shelfgrid-qv-shr' => 'justify-content: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		$item  = '{{WRAPPER}} .shelfgrid-qv-shr .shelfgrid-qv-shr__item';
		$boxed = '{{WRAPPER}}.shelfgrid-qv-share--circle .shelfgrid-qv-shr .shelfgrid-qv-shr__item, {{WRAPPER}}.shelfgrid-qv-share--square .shelfgrid-qv-shr .shelfgrid-qv-shr__item';
		$this->add_general_section( null, false, function () {
			$this->add_px( 'share_gap', 'Gap', [
				'{{WRAPPER}} .shelfgrid-qv-shr'        => 'gap: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .shelfgrid-qv-shr__label' => 'margin-right: calc({{SIZE}}{{UNIT}} * -.4);',
			], 18, 40, [ 'responsive' => true ] );
		} );

		$this->start_controls_section( 'section_share_style', [ 'label' => 'Icons', 'tab' => Controls::TAB_STYLE ] );
		$this->add_px( 'share_size', 'Icon Size', [
			'{{WRAPPER}} .shelfgrid-qv-shr__item svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
			$boxed => 'width: calc({{SIZE}}{{UNIT}} * 2.1); height: calc({{SIZE}}{{UNIT}} * 2.1);',
		], 18, 40, [ 'responsive' => true, 'range' => [ 'px' => [ 'min' => 12, 'max' => 40 ] ], 'description' => 'Circles / squares are 2.1 times the icon.' ] );
		$this->start_controls_tabs( 'share_tabs' );
		$this->start_controls_tab( 'share_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'share_ink', 'Color', [ $item => 'color: {{VALUE}};' ], '#111' );
		$this->add_color( 'share_bg', 'Circle / Square Background', [ $boxed . ', ' . str_replace( '__item', '__item:hover', $boxed ) => 'background-color: {{VALUE}};' ], '#f2f2f2', [ 'condition' => [ 'look!' => 'plain' ] ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'share_hover_tab', [ 'label' => 'Hover' ] );
		$this->add_color( 'share_hover', 'Hover Color', [ $item . ':hover, ' . $item . ':focus-visible' => 'color: {{VALUE}};' ], '#777' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'share_done_tab', [ 'label' => 'Copied' ] );
		$this->add_color( 'share_done', 'Color', [ $item . '.is-done' => 'color: {{VALUE}};' ], '#2e7d32', [ 'condition' => [ 'net_copy' => 'yes' ] ] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_px( 'share_square_radius', 'Square Radius', [ '{{WRAPPER}}.shelfgrid-qv-share--square .shelfgrid-qv-shr .shelfgrid-qv-shr__item' => 'border-radius: {{SIZE}}{{UNIT}};' ], 4, 20, [ 'condition' => [ 'look' => 'square' ], 'separator' => 'before' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_share_label_style', [ 'label' => 'Label', 'tab' => Controls::TAB_STYLE ] );
		$this->add_text_style( 'share_label', '', '{{WRAPPER}} .shelfgrid-qv-shr__label' );
		$this->end_controls_section();
	}

	protected function render_qv( \WC_Product $product, array $s ) {
		$url   = get_permalink( $product->get_id() );
		$title = $product->get_name();
		$img   = wp_get_attachment_image_url( $product->get_image_id(), 'large' );
		$hrefs = [
			'facebook'  => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $url ),
			'x'         => 'https://twitter.com/intent/tweet?url=' . rawurlencode( $url ) . '&text=' . rawurlencode( $title ),
			'linkedin'  => 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode( $url ),
			'pinterest' => 'https://pinterest.com/pin/create/button/?url=' . rawurlencode( $url ) . '&description=' . rawurlencode( $title ) . ( $img ? '&media=' . rawurlencode( $img ) : '' ),
			'whatsapp'  => 'https://wa.me/?text=' . rawurlencode( $title . ' ' . $url ),
			'email'     => 'mailto:?subject=' . rawurlencode( $title ) . '&body=' . rawurlencode( $url ),
		];
		$out = '';
		foreach ( self::networks() as $key => $net ) {
			if ( 'yes' !== ( $s[ 'net_' . $key ] ?? '' ) ) {
				continue;
			}
			$icon = self::icon( $net[1] );
			if ( 'copy' === $key ) {
				// Copies the address; the click handler is inline so the block needs no script file.
				$out .= '<button type="button" class="shelfgrid-qv-shr__item" data-url="' . esc_attr( $url ) . '" aria-label="' . esc_attr( $net[0] ) . '" title="' . esc_attr( $net[0] ) . '" onclick="navigator.clipboard&&navigator.clipboard.writeText(this.dataset.url).then(()=>{this.classList.add(\'is-done\');setTimeout(()=>this.classList.remove(\'is-done\'),1500)})">' . $icon . '</button>';
				continue;
			}
			$out .= '<a class="shelfgrid-qv-shr__item" href="' . esc_attr( $hrefs[ $key ] ) . '"' . ( 'email' === $key ? '' : ' target="_blank" rel="noopener nofollow"' ) . ' aria-label="' . esc_attr( sprintf( /* translators: %s: network. */ __( 'Share on %s', 'shelfgrid' ), $net[0] ) ) . '" title="' . esc_attr( $net[0] ) . '">' . $icon . '</a>';
		}
		if ( '' === $out ) {
			return '';
		}
		$label = trim( (string) $s['label'] );
		return '<div class="shelfgrid-qv-shr shelfgrid-d-flex">' . ( '' !== $label ? '<span class="shelfgrid-qv-shr__label">' . esc_html( $label ) . '</span>' : '' ) . $out . '</div>';
	}
}

/* ========================================================================
 * Payment badges.
 * ===================================================================== */

class QV_Payments_Block extends QV_Extra_Block {

	public function get_name() {
		return 'qv-payments';
	}

	public function get_title() {
		return 'QV Payment Badges';
	}

	public function get_icon() {
		return 'shield';
	}

	public function get_keywords() {
		return [ 'payment', 'secure', 'checkout', 'trust', 'visa', 'paypal', 'shelfgrid' ];
	}

	/** method => [ label, badge artwork inside a 38x24 card ]. */
	private static function methods() {
		$t = static fn( $x, $text, $color, $size = 8, $extra = '' ) => '<text x="' . $x . '" y="15.2" font-family="Arial, Helvetica, sans-serif" font-size="' . $size . '" font-weight="700" fill="' . $color . '" text-anchor="middle"' . $extra . '>' . $text . '</text>';
		return [
			'visa'       => [ 'Visa', $t( 19, 'VISA', '#1a1f71', 9, ' font-style="italic"' ) ],
			'mastercard' => [ 'Mastercard', '<circle cx="15.5" cy="12" r="6" fill="#eb001b"/><circle cx="22.5" cy="12" r="6" fill="#f79e1b"/><path d="M19 7.1a6 6 0 0 1 0 9.8 6 6 0 0 1 0-9.8z" fill="#ff5f00"/>' ],
			'amex'       => [ 'American Express', '<rect x="3" y="5" width="32" height="14" rx="2" fill="#2e77bc"/>' . $t( 19, 'AMEX', '#fff', 7.5 ) ],
			'paypal'     => [ 'PayPal', '<text x="19" y="15.2" font-family="Arial, Helvetica, sans-serif" font-size="8" font-weight="700" font-style="italic" text-anchor="middle"><tspan fill="#003087">Pay</tspan><tspan fill="#009cde">Pal</tspan></text>' ],
			'maestro'    => [ 'Maestro', '<circle cx="15.5" cy="12" r="6" fill="#0099df"/><circle cx="22.5" cy="12" r="6" fill="#ed0006"/><path d="M19 7.1a6 6 0 0 1 0 9.8 6 6 0 0 1 0-9.8z" fill="#6c6bbd"/>' ],
			'discover'   => [ 'Discover', $t( 16, 'DISC', '#231f20', 6.5 ) . '<circle cx="27.5" cy="12.6" r="3.2" fill="#f58220"/>' ],
			'applepay'   => [ 'Apple Pay', $t( 19, 'Apple Pay', '#000', 6.5 ) ],
			'googlepay'  => [ 'Google Pay', '<text x="19" y="15.2" font-family="Arial, Helvetica, sans-serif" font-size="7.5" font-weight="700" text-anchor="middle"><tspan fill="#4285f4">G</tspan><tspan fill="#5f6368"> Pay</tspan></text>' ],
		];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_payments', [ 'label' => 'Payment Badges' ] );
		foreach ( self::methods() as $key => $m ) {
			$this->add_control( 'pay_' . $key, [ 'label' => $m[0], 'type' => Controls::SWITCHER, 'default' => in_array( $key, [ 'visa', 'mastercard', 'amex', 'paypal' ], true ) ? 'yes' : '' ] );
		}
		$this->add_control( 'text', [ 'label' => 'Text', 'type' => Controls::TEXT, 'default' => 'Guaranteed safe & secure checkout', 'separator' => 'before' ] );
		$this->add_control( 'text_first', [ 'label' => 'Text Above the Badges', 'type' => Controls::SWITCHER, 'default' => '' ] );
		$this->add_control( 'align', [
			'label'        => 'Alignment',
			'type'         => Controls::CHOOSE,
			'default'      => 'center',
			'options'      => [ 'left' => [ 'title' => 'Left', 'icon' => 'text-align-left' ], 'center' => [ 'title' => 'Center', 'icon' => 'text-align-center' ] ],
			'prefix_class' => 'shelfgrid-qv-pay--',
		] );
		$this->end_controls_section();

		$box = '{{WRAPPER}} .shelfgrid-qv-pay';
		$this->add_general_section( null, false, function () use ( $box ) {
			$this->add_px( 'pay_gap', 'Gap (Text to Badges)', [ $box => 'gap: {{SIZE}}{{UNIT}};' ], 10, 40, [ 'responsive' => true ] );
		} );

		$this->start_controls_section( 'section_payments_style', [ 'label' => 'Box', 'tab' => Controls::TAB_STYLE ] );
		$this->add_color( 'pay_bg', 'Background', [ $box => 'background-color: {{VALUE}};' ], 'transparent' );
		$this->add_px( 'pay_padding', 'Padding', [ $box => 'padding: {{SIZE}}{{UNIT}};' ], 0, 60, [ 'responsive' => true ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_payments_badges_style', [ 'label' => 'Badges', 'tab' => Controls::TAB_STYLE ] );
		$this->add_px( 'pay_badge_h', 'Badge Height', [ '{{WRAPPER}} .shelfgrid-qv-pay__badge' => 'height: {{SIZE}}{{UNIT}};' ], 26, 48, [ 'responsive' => true, 'range' => [ 'px' => [ 'min' => 16, 'max' => 48 ] ] ] );
		$this->add_px( 'pay_badge_gap', 'Gap', [ '{{WRAPPER}} .shelfgrid-qv-pay__badges' => 'gap: {{SIZE}}{{UNIT}};' ], 8, 30, [ 'responsive' => true ] );
		$this->add_color( 'pay_card', 'Badge Background', [ '{{WRAPPER}} .shelfgrid-qv-pay__card' => 'fill: {{VALUE}};' ], '#fff' );
		$this->add_color( 'pay_card_line', 'Badge Border', [ '{{WRAPPER}} .shelfgrid-qv-pay__card' => 'stroke: {{VALUE}};' ], '#e2e2e2' );
		$this->end_controls_section();

		$this->start_controls_section( 'section_payments_text_style', [ 'label' => 'Text', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'text!' => '' ] ] );
		$this->add_text_style( 'pay_text', '', '{{WRAPPER}} .shelfgrid-qv-pay__text' );
		$this->end_controls_section();
	}

	protected function render_qv( \WC_Product $product, array $s ) {
		$badges = '';
		foreach ( self::methods() as $key => $m ) {
			if ( 'yes' === ( $s[ 'pay_' . $key ] ?? '' ) ) {
				$badges .= '<svg class="shelfgrid-qv-pay__badge" viewBox="0 0 38 24" role="img" aria-label="' . esc_attr( $m[0] ) . '"><title>' . esc_html( $m[0] ) . '</title><rect class="shelfgrid-qv-pay__card" x=".5" y=".5" width="37" height="23" rx="3"/>' . $m[1] . '</svg>';
			}
		}
		$text = trim( (string) $s['text'] );
		$text = '' !== $text ? '<p class="shelfgrid-qv-pay__text">' . esc_html( $text ) . '</p>' : '';
		if ( '' === $badges && '' === $text ) {
			return '';
		}
		$badges = '' !== $badges ? '<div class="shelfgrid-qv-pay__badges shelfgrid-d-flex">' . $badges . '</div>' : '';
		return '<div class="shelfgrid-qv-pay shelfgrid-d-flex">' . ( 'yes' === $s['text_first'] ? $text . $badges : $badges . $text ) . '</div>';
	}
}

/* ========================================================================
 * Previous / next product.
 * ===================================================================== */

class QV_Nav_Block extends QV_Extra_Block {

	public function get_name() {
		return 'qv-nav';
	}

	public function get_title() {
		return 'QV Product Navigation';
	}

	public function get_icon() {
		return 'arrow-right';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_nav', [ 'label' => 'Navigation' ] );
		$this->add_control( 'same_term', [
			'label'       => 'Same Category Only',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Previous / next among the products of its first category.',
		] );
		$this->add_control( 'loop', [
			'label'       => 'Loop Around',
			'type'        => Controls::SWITCHER,
			'default'     => '',
			'description' => 'The last product links back to the first.',
		] );
		$this->add_control( 'back', [
			'label'   => 'Back to Products',
			'type'    => Controls::SELECT,
			'inline'  => true,
			'default' => 'category',
			'options' => [ 'category' => 'Category page', 'shop' => 'Shop page', '' => 'Hide' ],
		] );
		$this->add_control( 'preview', [
			'label'       => 'Preview on Hover',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Photo, name and price of the product behind the arrow (mouse only).',
		] );
		$this->add_control( 'align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'options'   => [ 'flex-start' => [ 'title' => 'Left', 'icon' => 'text-align-left' ], 'center' => [ 'title' => 'Center', 'icon' => 'text-align-center' ], 'flex-end' => [ 'title' => 'Right', 'icon' => 'text-align-right' ] ],
			'default'   => 'flex-end',
			// The block wrapper and the <nav> inside share the class, so both lay out the same.
			'selectors' => [ '{{WRAPPER}}, {{WRAPPER}} .shelfgrid-qv-nav' => 'justify-content: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		$btn  = '{{WRAPPER}} .shelfgrid-qv-nav__btn';
		$card = '{{WRAPPER}} .shelfgrid-qv-nav__card';
		$this->add_general_section( null, false, function () {
			// The block wrapper and the <nav> inside share the class, so both lay out the same.
			$this->add_px( 'nav_gap', 'Gap', [ '{{WRAPPER}}, {{WRAPPER}} .shelfgrid-qv-nav' => 'gap: {{SIZE}}{{UNIT}};' ], 4, 30, [ 'responsive' => true ] );
		} );

		$this->start_controls_section( 'section_nav_style', [ 'label' => 'Arrows', 'tab' => Controls::TAB_STYLE ] );
		$this->add_px( 'nav_size', 'Icon Size', [
			$btn                                   => 'width: calc({{SIZE}}{{UNIT}} + 10px); height: calc({{SIZE}}{{UNIT}} + 10px);',
			$btn . ' svg'                          => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
			'{{WRAPPER}} .shelfgrid-qv-nav__back svg' => 'width: calc({{SIZE}}{{UNIT}} * .9); height: calc({{SIZE}}{{UNIT}} * .9);',
		], 16, 32, [ 'responsive' => true, 'range' => [ 'px' => [ 'min' => 10, 'max' => 32 ] ] ] );
		$this->start_controls_tabs( 'nav_tabs' );
		$this->start_controls_tab( 'nav_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'nav_ink', 'Color', [ $btn => 'color: {{VALUE}};' ], '#333' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'nav_hover_tab', [ 'label' => 'Hover' ] );
		$this->add_color( 'nav_hover', 'Hover Color', [ $btn . ':hover, ' . $btn . ':focus-visible' => 'color: {{VALUE}};' ], '#777' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		$this->start_controls_section( 'section_nav_card_style', [ 'label' => 'Preview', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'preview' => 'yes' ] ] );
		$this->add_px( 'card_w', 'Width', [ $card => 'width: {{SIZE}}{{UNIT}};' ], 250, 400, [ 'condition' => [ 'preview' => 'yes' ], 'range' => [ 'px' => [ 'min' => 180, 'max' => 400 ] ] ] );
		$this->add_px( 'card_offset', 'Distance from Arrow', [ $card => 'padding-top: {{SIZE}}{{UNIT}};' ], 8, 30, [ 'condition' => [ 'preview' => 'yes' ] ] );
		$this->add_px( 'card_padding', 'Padding', [ $card . ' > a' => 'padding: {{SIZE}}{{UNIT}};' ], 12, 40, [ 'condition' => [ 'preview' => 'yes' ] ] );
		$this->add_px( 'card_gap', 'Photo Gap', [ $card . ' > a' => 'gap: {{SIZE}}{{UNIT}};' ], 12, 40, [ 'condition' => [ 'preview' => 'yes' ] ] );
		$this->add_color( 'card_bg', 'Background', [ $card . ' > a' => 'background-color: {{VALUE}};' ], '#fff', [ 'condition' => [ 'preview' => 'yes' ] ] );
		$this->add_control( 'card_shadow', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'soft',
			'options'              => [ 'none' => 'None', 'soft' => 'Soft' ],
			'selectors_dictionary' => [ 'none' => 'none', 'soft' => '0 4px 18px rgba(0, 0, 0, .12)' ],
			'condition'            => [ 'preview' => 'yes' ],
			'selectors'            => [ $card . ' > a' => 'box-shadow: {{VALUE}};' ],
		] );
		$this->add_px( 'card_img', 'Photo Width', [ $card . ' .shelfgrid-qv-nav__img' => 'width: {{SIZE}}{{UNIT}};' ], 64, 120, [ 'condition' => [ 'preview' => 'yes' ] ] );
		$this->add_px( 'card_text_gap', 'Name to Price', [ '{{WRAPPER}} .shelfgrid-qv-nav__text' => 'gap: {{SIZE}}{{UNIT}};' ], 4, 20, [ 'condition' => [ 'preview' => 'yes' ] ] );
		$this->add_control( 'card_line_height', [
			'label'      => 'Line Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ '' ],
			'range'      => [ '' => [ 'min' => 1, 'max' => 2.5, 'step' => .05 ] ],
			'default'    => [ 'size' => 1.35, 'unit' => '' ],
			'condition'  => [ 'preview' => 'yes' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-qv-nav__text' => 'line-height: {{SIZE}};' ],
		] );
		$this->add_text_style( 'card_name', 'Name', '{{WRAPPER}} .shelfgrid-qv-nav__name', false, self::typo( 14, 500 ), '#333' );
		$this->add_control( 'card_price_heading', [ 'label' => 'Price', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'preview' => 'yes' ] ] );
		$this->add_color( 'card_price', 'Price Color', [ '{{WRAPPER}} .shelfgrid-qv-nav__price' => 'color: {{VALUE}};' ], 'inherit', [ 'condition' => [ 'preview' => 'yes' ] ] );
		$this->add_px( 'card_price_size', 'Price Size', [ '{{WRAPPER}} .shelfgrid-qv-nav__price' => 'font-size: {{SIZE}}{{UNIT}};' ], 14, 30, [ 'condition' => [ 'preview' => 'yes' ] ] );
		$this->end_controls_section();
	}

	/**
	 * The product before (newer, as the shop lists them) or after this one: published, visible in the
	 * catalogue, optionally in one category. Ties on post_date fall back to the ID, so products
	 * imported in the same second still each get a neighbour.
	 */
	private static function adjacent( \WC_Product $product, $prev, $cat, $loop ) {
		$post = get_post( $product->get_id() );
		if ( ! $post ) {
			return null;
		}
		$args = [
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'posts_per_page'         => 2, // The product itself can come back on the wrap-around query: skipped below.
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_term_cache' => false,
			'fields'                 => 'ids',
			'suppress_filters'       => false,
			'orderby'                => [ 'post_date' => $prev ? 'DESC' : 'ASC', 'ID' => $prev ? 'DESC' : 'ASC' ],
			'tax_query'              => [ [ 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => [ 'exclude-from-catalog' ], 'operator' => 'NOT IN' ] ], // phpcs:ignore WordPress.DB.SlowDBQuery
		];
		if ( $cat ) {
			$args['tax_query'][] = [ 'taxonomy' => 'product_cat', 'terms' => [ $cat ], 'include_children' => false ];
		}
		$where = static function ( $sql ) use ( $post, $prev ) {
			global $wpdb;
			$op = $prev ? '<' : '>';
			return $sql . $wpdb->prepare( " AND ( {$wpdb->posts}.post_date {$op} %s OR ( {$wpdb->posts}.post_date = %s AND {$wpdb->posts}.ID {$op} %d ) )", $post->post_date, $post->post_date, $post->ID ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		};
		add_filter( 'posts_where', $where );
		$ids = get_posts( $args );
		remove_filter( 'posts_where', $where );
		if ( ! $ids && $loop ) {
			// Wrap to the far end: "previous" of the newest is the oldest, "next" of the oldest the newest.
			$args['orderby'] = [ 'post_date' => $prev ? 'ASC' : 'DESC', 'ID' => $prev ? 'ASC' : 'DESC' ];
			$ids             = get_posts( $args );
		}
		$ids   = array_values( array_diff( array_map( 'intval', (array) $ids ), [ (int) $post->ID ] ) );
		$found = $ids ? wc_get_product( $ids[0] ) : null;
		return $found && $found->get_id() !== $product->get_id() ? $found : null;
	}

	private static function link( \WC_Product $target, $dir, $preview ) {
		$url   = get_permalink( $target->get_id() );
		$label = 'prev' === $dir ? __( 'Previous product', 'shelfgrid' ) : __( 'Next product', 'shelfgrid' );
		$path  = 'prev' === $dir ? '<path d="m15 18-6-6 6-6"/>' : '<path d="m9 18 6-6-6-6"/>';
		$html  = '<div class="shelfgrid-qv-nav__item shelfgrid-qv-nav__item--' . $dir . '">'
			. '<a class="shelfgrid-qv-nav__btn shelfgrid-d-flex" href="' . esc_url( $url ) . '" rel="' . $dir . '" aria-label="' . esc_attr( $label . ': ' . $target->get_name() ) . '">' . self::icon( $path ) . '</a>';
		if ( $preview ) {
			$html .= '<div class="shelfgrid-qv-nav__card" aria-hidden="true"><a href="' . esc_url( $url ) . '" tabindex="-1">'
				. $target->get_image( 'woocommerce_gallery_thumbnail', [ 'class' => 'shelfgrid-qv-nav__img', 'loading' => 'lazy' ] )
				. '<span class="shelfgrid-qv-nav__text shelfgrid-d-flex"><span class="shelfgrid-qv-nav__name">' . esc_html( $target->get_name() ) . '</span>'
				. '<span class="shelfgrid-qv-nav__price">' . wp_kses_post( $target->get_price_html() ) . '</span></span></a></div>';
		}
		return $html . '</div>';
	}

	protected function render_qv( \WC_Product $product, array $s ) {
		$cats = $product->get_category_ids();
		$cat  = $cats ? (int) $cats[0] : 0;
		$in   = 'yes' === $s['same_term'] ? $cat : 0;
		$prev = self::adjacent( $product, true, $in, 'yes' === $s['loop'] );
		$next = self::adjacent( $product, false, $in, 'yes' === $s['loop'] );

		$back = '';
		if ( '' !== $s['back'] ) {
			$url = 'category' === $s['back'] && $cat ? get_term_link( $cat, 'product_cat' ) : wc_get_page_permalink( 'shop' );
			if ( $url && ! is_wp_error( $url ) ) {
				$back = '<a class="shelfgrid-qv-nav__btn shelfgrid-d-flex shelfgrid-qv-nav__back" href="' . esc_url( $url ) . '" aria-label="' . esc_attr__( 'Back to products', 'shelfgrid' ) . '" title="' . esc_attr__( 'Back to products', 'shelfgrid' ) . '">'
					. self::icon( '<rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/>' ) . '</a>';
			}
		}
		if ( ! $prev && ! $next && '' === $back ) {
			return '';
		}
		$preview = 'yes' === $s['preview'];
		return '<nav class="shelfgrid-qv-nav" aria-label="' . esc_attr__( 'Product navigation', 'shelfgrid' ) . '">'
			. ( $prev ? self::link( $prev, 'prev', $preview ) : '' )
			. $back
			. ( $next ? self::link( $next, 'next', $preview ) : '' )
			. '</nav>';
	}
}
