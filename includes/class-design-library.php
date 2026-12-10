<?php
/**
 * Template library for Cart Designs and Checkout Designs: ready designs as block trees
 * ([ name, attrs, inner ]), shown as cards above each list screen ("Use this template" creates
 * a design and opens it). The same trees are the post types' starting layout (register_post_type
 * 'template'), and serialize() turns one into saved markup with an _id per ShelfGrid block.
 *
 * Layouts use ShelfGrid Container / Inner Container; containers carry shelfgrid-show-filled /
 * shelfgrid-show-empty where a design has a separate empty-cart state.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Design_Library {

	public static function init() {
		add_action( 'all_admin_notices', [ __CLASS__, 'panel' ] );
		add_action( 'admin_post_shelfgrid_design_template', [ __CLASS__, 'create_from_template' ] );
	}

	/* ---------------------------------------------------------------------
	 * Layout helpers.
	 * ------------------------------------------------------------------ */

	private static function zero() {
		return [ 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'unit' => 'px', 'isLinked' => true ];
	}

	private static function box( $px ) {
		return [ 'top' => (string) $px, 'right' => (string) $px, 'bottom' => (string) $px, 'left' => (string) $px, 'unit' => 'px', 'isLinked' => true ];
	}

	private static function gap( $row, $col = null ) {
		return [ 'row' => (string) $row, 'column' => (string) ( $col ?? $row ), 'unit' => 'px', 'isLinked' => null === $col ];
	}

	/** Column container (Inner Container) of $w% (100% on phones). */
	private static function col( $w, $g, array $extra = [] ) {
		return $extra + [ 'content_width' => 'full', 'container_type' => 'flex', 'flex_direction' => 'column', 'flex_gap' => self::gap( $g ), 'width' => [ 'size' => $w, 'unit' => '%' ], 'width_mobile' => [ 'size' => 100, 'unit' => '%' ], 'padding' => self::zero() ];
	}

	/** Heading block attrs for a thank-you section title (the look the recommendations heading had). */
	private static function ty_heading( $title ) {
		return [
			'title'                  => $title,
			'header_size'            => 'h3',
			'title_color'            => '#111827',
			'typography_font_size'   => [ 'size' => 18, 'unit' => 'px' ],
			'typography_font_weight' => '700',
			'typography_line_height' => [ 'size' => 1.3, 'unit' => 'em' ],
		];
	}

	/** Stacking wrapper. */
	private static function wrap( $g, array $extra = [] ) {
		return $extra + [ 'content_width' => 'full', 'container_type' => 'flex', 'flex_direction' => 'column', 'flex_gap' => self::gap( $g ), 'padding' => self::zero() ];
	}

	/** Two-column row, a column on phones. */
	private static function row( array $extra = [] ) {
		return $extra + [ 'content_width' => 'full', 'container_type' => 'flex', 'flex_direction' => 'row', 'flex_direction_mobile' => 'column', 'flex_wrap' => 'nowrap', 'flex_gap' => self::gap( 28, 40 ), 'padding' => self::zero() ];
	}

	/** Checkout field rows for the "Additional information" section (shows off the new types). */
	private static function extra_order_rows( $set ) {
		$r = static fn( $id, $key, $type, $label, $width, array $x = [] ) => $x + [ '_id' => $id, 'key' => $key, 'type' => $type, 'label' => $label, 'placeholder' => '', 'required' => '', 'width' => $width, 'width_mobile' => '100', 'options' => '', 'default' => '', 'description' => '', 'validate' => '', 'enabled' => 'yes' ];
		if ( 'calm' === $set ) {
			return [
				$r( 'oc1', 'gift_wrap', 'radio', 'Packaging', '100', [ 'options' => "standard|Standard box\neco|Plastic-free wrap\ngift|Gift wrap (+ a handwritten note)", 'default' => 'standard' ] ),
				$r( 'oc2', 'interests', 'multicheck', 'What would you like to hear about?', '100', [ 'options' => "new|New arrivals\nsales|Sales\nstories|Behind the scenes", 'description' => 'Optional. We send one email a month at most.' ] ),
				$r( 'oc3', 'order_comments', 'textarea', 'Order notes', '100', [ 'placeholder' => 'Anything we should know?' ] ),
			];
		}
		return [
			$r( 'oc1', 'delivery_date', 'date', 'Preferred delivery date', '50' ),
			$r( 'oc2', 'heard_about', 'select', 'How did you hear about us?', '50', [ 'placeholder' => 'Choose one', 'options' => "search|Search engine\nsocial|Social media\nfriend|A friend\nother|Somewhere else" ] ),
			$r( 'oc3', 'is_gift', 'toggle', 'This order is a gift (hide prices on the packing slip)', '100' ),
			$r( 'oc4', 'order_comments', 'textarea', 'Order notes', '100', [ 'placeholder' => 'Notes about your order, e.g. delivery instructions.' ] ),
		];
	}

	/* ---------------------------------------------------------------------
	 * Presets.
	 * ------------------------------------------------------------------ */

	/** @return array key => [ title, description, swatch => [ bg, panel, accent ], layout => 'split'|'stack'|'dark', blocks ] */
	public static function presets( $cpt ) {
		$empty = [ 'shelfgrid/container', self::wrap( 0, [ 'css_classes' => 'shelfgrid-show-empty' ] ), [ [ 'shelfgrid/woo-cart-empty', [] ] ] ];

		if ( Cart_Designs::CPT === $cpt ) {
			return [
				'classic' => [
					'title'       => 'Classic Split',
					'description' => 'Items with column labels and cross-sells on the left, a sticky summary with trust badges on the right.',
					'swatch'      => [ '#ffffff', '#f9fafb', '#111827' ],
					'layout'      => 'split',
					'blocks'      => [
						[ 'shelfgrid/container', self::wrap( 32 ), [
							[ 'shelfgrid/woo-cart-steps', [ 'style' => 'numbers' ] ],
							[ 'shelfgrid/container', self::row( [ 'css_classes' => 'shelfgrid-show-filled' ] ), [
								[ 'shelfgrid/container', self::col( 64, 24 ), [
									[ 'shelfgrid/woo-cart-shipping-bar', [] ],
									[ 'shelfgrid/woo-cart-items', [ 'layout' => 'rows' ] ],
									[ 'shelfgrid/woo-cart-cross-sells', [ 'columns' => 3, 'count' => 3 ] ],
								] ],
								[ 'shelfgrid/container', self::col( 36, 18 ), [
									[ 'shelfgrid/woo-cart-summary', [] ],
									[ 'shelfgrid/woo-cart-trust', [ 'layout' => 'stack' ] ],
								] ],
							] ],
							$empty,
						] ],
					],
				],
				'calm'    => [
					'title'       => 'Calm Minimal',
					'description' => 'One centred column in warm neutrals: item cards, an open promo field, a pill button.',
					'swatch'      => [ '#fffdf8', '#f4f1ea', '#2d3a2e' ],
					'layout'      => 'stack',
					'blocks'      => [
						[ 'shelfgrid/container', self::wrap( 28, [ 'content_width' => 'boxed', 'boxed_width' => [ 'size' => 780, 'unit' => 'px' ] ] ), [
							[ 'shelfgrid/woo-cart-steps', [ 'style' => 'minimal', 'accent' => '#2d3a2e' ] ],
							[ 'shelfgrid/container', self::wrap( 24, [ 'css_classes' => 'shelfgrid-show-filled' ] ), [
								[ 'shelfgrid/woo-cart-items', [ 'layout' => 'cards', 'heading' => 'Shopping bag', 'remove_style' => 'text', 'card' => '#fffdf8', 'line' => '#e8e2d6', 'thumb_bg' => '#f4f1ea', 'radius' => [ 'size' => 18, 'unit' => 'px' ] ] ],
								[ 'shelfgrid/woo-cart-shipping-bar', [ 'bar_bg' => '#f4f1ea', 'bar_fill' => '#4d7c0f', 'bar_track' => '#e4ddcc' ] ],
								[ 'shelfgrid/woo-cart-summary', [ 'heading' => 'Summary', 'coupon_mode' => 'open', 'coupon_label' => 'Promo code', 'sticky' => '', 'payments' => '', 'card' => '#fffdf8', 'line' => '#e8e2d6', 'btn' => '#2d3a2e', 'btn_hover' => '#1f2a20', 'radius' => [ 'size' => 20, 'unit' => 'px' ], 'btn_radius' => [ 'size' => 999, 'unit' => 'px' ] ] ],
								[ 'shelfgrid/woo-cart-trust', [ 'layout' => 'row', 'icon_color' => '#2d3a2e', 'icon_bg' => '#f4f1ea' ] ],
								[ 'shelfgrid/woo-cart-cross-sells', [ 'heading' => 'Pairs well with', 'columns' => 3, 'count' => 3, 'card' => '#fffdf8', 'thumb_bg' => '#f4f1ea', 'btn' => '#2d3a2e' ] ],
							] ],
							[ 'shelfgrid/container', self::wrap( 0, [ 'css_classes' => 'shelfgrid-show-empty' ] ), [ [ 'shelfgrid/woo-cart-empty', [ 'accent' => '#2d3a2e', 'btn' => '#2d3a2e', 'btn_hover' => '#1f2a20', 'columns' => 3, 'count' => 3 ] ] ] ],
						] ],
					],
				],
				'night'   => [
					'title'       => 'Bold Night',
					'description' => 'Compact items beside a dark summary panel with a lime checkout button.',
					'swatch'      => [ '#ffffff', '#0b0b0f', '#c6f432' ],
					'layout'      => 'dark',
					'blocks'      => [
						[ 'shelfgrid/container', self::wrap( 28 ), [
							[ 'shelfgrid/woo-cart-steps', [ 'style' => 'bar', 'align' => 'flex-start' ] ],
							[ 'shelfgrid/container', self::row( [ 'css_classes' => 'shelfgrid-show-filled' ] ), [
								[ 'shelfgrid/container', self::col( 60, 28 ), [
									[ 'shelfgrid/woo-cart-items', [ 'layout' => 'compact', 'heading' => 'Your bag' ] ],
									[ 'shelfgrid/woo-cart-cross-sells', [ 'heading' => 'Add a little extra', 'columns' => 3, 'count' => 3 ] ],
								] ],
								[ 'shelfgrid/container', self::col( 40, 18, [ 'padding' => self::box( 28 ), 'padding_mobile' => self::box( 18 ), 'background_background' => 'classic', 'background_color' => '#0b0b0f', 'border_radius' => self::box( 24 ) ] ), [
									[ 'shelfgrid/woo-cart-shipping-bar', [ 'bar_bg' => '#17171d', 'bar_fill' => '#c6f432', 'bar_track' => '#2a2a33', 'ink' => '#f4f4f5' ] ],
									[ 'shelfgrid/woo-cart-summary', [ 'sticky' => '', 'frame' => '', 'card' => 'transparent', 'ink' => '#f4f4f5', 'muted' => '#a1a1aa', 'line' => '#2a2a33', 'discount' => '#fca5a5', 'btn' => '#c6f432', 'btn_ink' => '#0b0b0f', 'btn_hover' => '#d9ff4a', 'btn_radius' => [ 'size' => 999, 'unit' => 'px' ] ] ],
									[ 'shelfgrid/woo-cart-trust', [ 'layout' => 'stack', 'icon_color' => '#c6f432', 'icon_bg' => '#1c1c22', 'ink' => '#f4f4f5', 'muted' => '#a1a1aa' ] ],
								] ],
							] ],
							$empty,
						] ],
					],
				],
			];
		}

		if ( 'shelfgrid_co_design' === $cpt ) {
			$dark = [ 'ink' => '#f4f4f5', 'muted' => '#a1a1aa', 'line' => '#2a2a33' ];
			return [
				'classic' => [
					'title'       => 'Classic Two-Column',
					'description' => 'Contact, address, delivery and payment on the left; a sticky order summary with trust badges on the right.',
					'swatch'      => [ '#ffffff', '#f9fafb', '#111827' ],
					'layout'      => 'split',
					'blocks'      => [
						[ 'shelfgrid/container', self::wrap( 28 ), [
							[ 'shelfgrid/woo-cart-steps', [ 'style' => 'numbers', 'current' => 2 ] ],
							[ 'shelfgrid/container', self::row( [ 'flex_direction_mobile' => 'column-reverse' ] ), [
								[ 'shelfgrid/container', self::col( 60, 30 ), [
									[ 'shelfgrid/woo-checkout-login', [] ],
									[ 'shelfgrid/woo-checkout-fields', [ 'section' => 'billing', 'heading' => 'Contact & billing', 'step_number' => '1' ] ],
									[ 'shelfgrid/woo-checkout-fields', [ 'section' => 'shipping', 'heading' => 'Shipping address', 'fields' => Checkout_Fields::defaults( 'shipping' ) ] ],
									[ 'shelfgrid/woo-checkout-shipping', [ 'heading' => 'Delivery', 'step_number' => '2' ] ],
									[ 'shelfgrid/woo-checkout-fields', [ 'section' => 'order', 'heading' => 'Additional information', 'fields' => self::extra_order_rows( 'classic' ) ] ],
									[ 'shelfgrid/woo-checkout-payment', [ 'heading' => 'Payment', 'step_number' => '3' ] ],
								] ],
								[ 'shelfgrid/container', self::col( 40, 16 ), [
									[ 'shelfgrid/woo-checkout-summary', [] ],
									[ 'shelfgrid/woo-cart-trust', [ 'layout' => 'stack' ] ],
								] ],
							] ],
						] ],
					],
				],
				'calm'    => [
					'title'       => 'Calm One-Page',
					'description' => 'A single warm column: a fold-out summary on top, soft filled fields, radio-card packaging choice and a "Pay $X" pill button.',
					'swatch'      => [ '#fffdf8', '#f4f1ea', '#2d3a2e' ],
					'layout'      => 'stack',
					'blocks'      => [
						[ 'shelfgrid/container', self::wrap( 26, [ 'content_width' => 'boxed', 'boxed_width' => [ 'size' => 720, 'unit' => 'px' ] ] ), [
							[ 'shelfgrid/woo-cart-steps', [ 'style' => 'minimal', 'current' => 2, 'accent' => '#2d3a2e' ] ],
							[ 'shelfgrid/woo-checkout-summary', [ 'collapsible' => 'always', 'sticky' => '', 'card' => '#fffdf8', 'line' => '#e8e2d6', 'thumb_bg' => '#f4f1ea', 'radius' => [ 'size' => 18, 'unit' => 'px' ] ] ],
							[ 'shelfgrid/woo-checkout-fields', [ 'section' => 'billing', 'heading' => 'Your details', 'field_style' => 'filled', 'field_bg' => '#f4f1ea', 'focus' => '#2d3a2e', 'radius' => [ 'size' => 12, 'unit' => 'px' ] ] ],
							[ 'shelfgrid/woo-checkout-fields', [ 'section' => 'shipping', 'heading' => 'Deliver somewhere else', 'fields' => Checkout_Fields::defaults( 'shipping' ), 'field_style' => 'filled', 'field_bg' => '#f4f1ea', 'focus' => '#2d3a2e', 'radius' => [ 'size' => 12, 'unit' => 'px' ] ] ],
							[ 'shelfgrid/woo-checkout-shipping', [ 'heading' => 'Delivery', 'accent' => '#2d3a2e', 'card' => '#fffdf8', 'line' => '#e8e2d6' ] ],
							[ 'shelfgrid/woo-checkout-fields', [ 'section' => 'order', 'heading' => 'A few extras', 'fields' => self::extra_order_rows( 'calm' ), 'field_style' => 'filled', 'field_bg' => '#f4f1ea', 'focus' => '#2d3a2e', 'radius' => [ 'size' => 12, 'unit' => 'px' ] ] ],
							[ 'shelfgrid/woo-checkout-payment', [ 'heading' => 'Payment', 'button_text' => 'Pay %s', 'btn' => '#2d3a2e', 'btn_hover' => '#1f2a20', 'accent' => '#2d3a2e', 'card' => '#fffdf8', 'line' => '#e8e2d6', 'btn_radius' => [ 'size' => 999, 'unit' => 'px' ] ] ],
							[ 'shelfgrid/woo-cart-trust', [ 'layout' => 'row', 'icon_color' => '#2d3a2e', 'icon_bg' => '#f4f1ea' ] ],
						] ],
					],
				],
				'night'   => [
					'title'       => 'Night Express',
					'description' => 'Floating-label fields on the left; a dark panel with the free-shipping bar, summary and a lime "Place order" button.',
					'swatch'      => [ '#ffffff', '#0b0b0f', '#c6f432' ],
					'layout'      => 'dark',
					'blocks'      => [
						[ 'shelfgrid/container', self::wrap( 28 ), [
							[ 'shelfgrid/woo-cart-steps', [ 'style' => 'bar', 'current' => 2, 'align' => 'flex-start' ] ],
							[ 'shelfgrid/container', self::row( [ 'flex_direction_mobile' => 'column-reverse' ] ), [
								[ 'shelfgrid/container', self::col( 58, 30 ), [
									[ 'shelfgrid/woo-checkout-login', [ 'style' => 'plain' ] ],
									[ 'shelfgrid/woo-checkout-fields', [ 'section' => 'billing', 'heading' => 'Contact', 'field_style' => 'floating', 'radius' => [ 'size' => 12, 'unit' => 'px' ] ] ],
									[ 'shelfgrid/woo-checkout-fields', [ 'section' => 'shipping', 'heading' => 'Ship to', 'fields' => Checkout_Fields::defaults( 'shipping' ), 'field_style' => 'floating', 'radius' => [ 'size' => 12, 'unit' => 'px' ] ] ],
									[ 'shelfgrid/woo-checkout-shipping', [ 'heading' => 'Delivery speed' ] ],
									[ 'shelfgrid/woo-checkout-fields', [ 'section' => 'order', 'heading' => 'Extras', 'fields' => self::extra_order_rows( 'night' ), 'field_style' => 'floating', 'radius' => [ 'size' => 12, 'unit' => 'px' ] ] ],
								] ],
								[ 'shelfgrid/container', self::col( 42, 20, [ 'padding' => self::box( 28 ), 'padding_mobile' => self::box( 18 ), 'background_background' => 'classic', 'background_color' => '#0b0b0f', 'border_radius' => self::box( 24 ) ] ), [
									[ 'shelfgrid/woo-cart-shipping-bar', [ 'bar_bg' => '#17171d', 'bar_fill' => '#c6f432', 'bar_track' => '#2a2a33', 'ink' => '#f4f4f5' ] ],
									[ 'shelfgrid/woo-checkout-summary', $dark + [ 'sticky' => '', 'frame' => '', 'card' => 'transparent', 'thumb_bg' => '#1c1c22', 'discount' => '#fca5a5' ] ],
									[ 'shelfgrid/woo-checkout-payment', $dark + [ 'heading' => 'Pay', 'button_text' => 'Place order · %s', 'card' => '#17171d', 'accent' => '#c6f432', 'btn' => '#c6f432', 'btn_ink' => '#0b0b0f', 'btn_hover' => '#d9ff4a', 'btn_radius' => [ 'size' => 999, 'unit' => 'px' ] ] ],
									[ 'shelfgrid/woo-cart-trust', [ 'layout' => 'stack', 'icon_color' => '#c6f432', 'icon_bg' => '#1c1c22', 'ink' => '#f4f4f5', 'muted' => '#a1a1aa' ] ],
								] ],
							] ],
						] ],
					],
				],
			];
		}
		if ( 'shelfgrid_ty_design' === $cpt ) {
			$dark = [ 'ink' => '#f4f4f5', 'muted' => '#a1a1aa', 'line' => '#2a2a33', 'card' => '#17171d', 'accent' => '#c6f432' ];
			return [
				'celebrate' => [
					'title'       => 'Celebrate',
					'description' => 'A confetti check and a warm thank-you, order tiles, a "what happens next" timeline, the order and addresses side by side, then account, recommendations and actions.',
					'swatch'      => [ '#ffffff', '#f0fdf4', '#16a34a' ],
					'layout'      => 'stack',
					'blocks'      => [
						[ 'shelfgrid/container', self::wrap( 30, [ 'content_width' => 'boxed', 'boxed_width' => [ 'size' => 900, 'unit' => 'px' ] ] ), [
							[ 'shelfgrid/woo-ty-hero', [ 'confetti' => 'yes' ] ],
							[ 'shelfgrid/woo-ty-overview', [ 'frame' => '' ] ],
							[ 'shelfgrid/woo-ty-timeline', [] ],
							[ 'shelfgrid/container', self::row(), [
								[ 'shelfgrid/container', self::col( 58, 18 ), [ [ 'shelfgrid/woo-ty-items', [] ] ] ],
								[ 'shelfgrid/container', self::col( 42, 18 ), [ [ 'shelfgrid/woo-ty-addresses', [ 'columns' => 'one' ] ], [ 'shelfgrid/woo-ty-payment', [] ] ] ],
							] ],
							[ 'shelfgrid/woo-ty-account', [] ],
							// The recommendations' title is its own Heading block (the block has no heading).
							[ 'shelfgrid/container', self::wrap( 14 ), [
								[ 'shelfgrid/heading', self::ty_heading( 'Goes well with your order' ) ],
								[ 'shelfgrid/woo-ty-recommendations', [] ],
							] ],
							[ 'shelfgrid/woo-ty-actions', [] ],
						] ],
					],
				],
				'receipt'   => [
					'title'       => 'Clean Receipt',
					'description' => 'A calm, printable receipt: left-aligned confirmation, one-line overview, items, addresses, payment, a one-tap rating and Print / Continue buttons.',
					'swatch'      => [ '#ffffff', '#f9fafb', '#111827' ],
					'layout'      => 'stack',
					'blocks'      => [
						[ 'shelfgrid/container', self::wrap( 22, [ 'content_width' => 'boxed', 'boxed_width' => [ 'size' => 720, 'unit' => 'px' ] ] ), [
							[ 'shelfgrid/woo-ty-hero', [ 'align' => 'left', 'eyebrow' => 'Thank you, {first_name}', 'heading' => 'Your order is confirmed', 'text' => 'Order #{order_number} · a receipt is on its way to {email}.', 'accent' => '#111827' ] ],
							[ 'shelfgrid/woo-ty-overview', [ 'layout' => 'inline', 'show_email' => '' ] ],
							[ 'shelfgrid/woo-ty-items', [ 'heading' => 'Receipt' ] ],
							[ 'shelfgrid/woo-ty-addresses', [] ],
							[ 'shelfgrid/woo-ty-payment', [] ],
							[ 'shelfgrid/woo-ty-feedback', [ 'question' => 'How was checking out today?' ] ],
							[ 'shelfgrid/woo-ty-actions', [ 'align' => 'flex-start', 'help_text' => '' ] ],
						] ],
					],
				],
				'night'     => [
					'title'       => 'Bold Next Steps',
					'description' => 'A dark celebration banner with lime accents, a vertical timeline beside a reward ticket, account and a "how did you hear about us" question.',
					'swatch'      => [ '#ffffff', '#0b0b0f', '#c6f432' ],
					'layout'      => 'dark',
					'blocks'      => [
						[ 'shelfgrid/container', self::wrap( 28 ), [
							[ 'shelfgrid/container', self::wrap( 26, [ 'padding' => self::box( 48 ), 'padding_mobile' => self::box( 22 ), 'background_background' => 'classic', 'background_color' => '#0b0b0f', 'border_radius' => self::box( 28 ) ] ), [
								[ 'shelfgrid/woo-ty-hero', [ 'confetti' => 'yes', 'accent' => '#c6f432', 'ink' => '#ffffff', 'muted' => '#a1a1aa', 'heading' => 'You’re all set, {first_name}.' ] ],
								[ 'shelfgrid/woo-ty-overview', [ 'frame' => '', 'ink' => '#f4f4f5', 'muted' => '#a1a1aa' ] ],
							] ],
							[ 'shelfgrid/container', self::row(), [
								[ 'shelfgrid/container', self::col( 60, 18 ), [ [ 'shelfgrid/woo-ty-timeline', [ 'layout' => 'vertical', 'accent' => '#65a30d' ] ], [ 'shelfgrid/woo-ty-items', [] ], [ 'shelfgrid/woo-ty-payment', [] ] ] ],
								[ 'shelfgrid/container', self::col( 40, 18 ), [
									[ 'shelfgrid/woo-ty-coupon', [ 'bg' => '#c6f432', 'ink' => '#0b0b0f', 'code_bg' => 'rgba(0,0,0,.06)' ] ],
									[ 'shelfgrid/woo-ty-account', [] ],
									[ 'shelfgrid/woo-ty-feedback', [ 'mode' => 'choices', 'question' => 'How did you hear about us?', 'comment' => '' ] ],
								] ],
							] ],
							[ 'shelfgrid/container', self::wrap( 14 ), [
								[ 'shelfgrid/heading', self::ty_heading( 'Complete the look' ) ],
								[ 'shelfgrid/woo-ty-recommendations', [] ],
							] ],
							[ 'shelfgrid/woo-ty-actions', [ 'btn' => '#0b0b0f' ] ],
						] ],
					],
				],
			];
		}
		return [];
	}

	/** Starting layout for a new design (register_post_type 'template'). */
	public static function template_blocks( $cpt, $key ) {
		$presets = self::presets( $cpt );
		return $presets[ $key ]['blocks'] ?? [];
	}

	/** Block tree → saved markup, a fresh 7-character _id on every ShelfGrid block. */
	public static function serialize( array $blocks ) {
		$out = '';
		foreach ( $blocks as $b ) {
			[ $name, $attrs ] = $b;
			$inner            = $b[2] ?? [];
			if ( 0 === strpos( $name, 'shelfgrid/' ) && empty( $attrs['_id'] ) ) {
				$attrs = [ '_id' => substr( md5( uniqid( '', true ) . wp_rand() ), 0, 7 ) ] + $attrs;
			}
			$json = $attrs ? ' ' . wp_json_encode( $attrs ) : '';
			$out .= $inner
				? '<!-- wp:' . $name . $json . ' -->' . self::serialize( $inner ) . '<!-- /wp:' . $name . ' -->'
				: '<!-- wp:' . $name . $json . ' /-->';
		}
		return $out;
	}

	/** Create a published design from a preset; returns its id. */
	public static function create( $cpt, $key, $title = '' ) {
		$presets = self::presets( $cpt );
		if ( ! isset( $presets[ $key ] ) ) {
			return 0;
		}
		$id = wp_insert_post(
			wp_slash(
				[
					'post_type'    => $cpt,
					'post_status'  => 'publish',
					'post_title'   => $title ?: $presets[ $key ]['title'],
					'post_content' => self::serialize( $presets[ $key ]['blocks'] ),
				]
			)
		);
		return is_wp_error( $id ) ? 0 : (int) $id;
	}

	/* ---------------------------------------------------------------------
	 * Admin: the library above the list screens.
	 * ------------------------------------------------------------------ */

	public static function panel() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit' !== $screen->base || ! in_array( $screen->post_type, [ Cart_Designs::CPT, 'shelfgrid_co_design', 'shelfgrid_ty_design' ], true ) || ! current_user_can( 'edit_pages' ) ) {
			return;
		}
		$cpt     = $screen->post_type;
		$presets = self::presets( $cpt );
		echo '<style>
			.shelfgrid-lib{margin:16px 20px 0 2px;padding:18px 20px 20px;border:1px solid #dcdcde;border-radius:10px;background:#fff}
			.shelfgrid-lib h2{margin:0 0 4px;font-size:16px}.shelfgrid-lib>p{margin:0 0 14px;color:#50575e}
			.shelfgrid-lib__grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:14px}
			.shelfgrid-lib__card{display:flex;flex-direction:column;gap:8px;padding:12px;border:1px solid #dcdcde;border-radius:10px}
			.shelfgrid-lib__thumb{display:flex;gap:6px;height:104px;padding:10px;border-radius:8px;background:var(--a)}
			.shelfgrid-lib__thumb i{display:block;border-radius:6px;background:var(--b)}
			.shelfgrid-lib__thumb .m{flex:1.5;display:flex;flex-direction:column;gap:6px;background:none}
			.shelfgrid-lib__thumb .m i{flex:1;background:var(--b)}
			.shelfgrid-lib__thumb .s{flex:1;display:flex;flex-direction:column;justify-content:flex-end;padding:8px;background:var(--b)}
			.shelfgrid-lib__thumb .s b{display:block;height:12px;border-radius:99px;background:var(--c)}
			.shelfgrid-lib__thumb.is-dark .s{background:#0b0b0f}
			.shelfgrid-lib__thumb.is-stack{flex-direction:column;padding:10px 40px}
			.shelfgrid-lib__thumb.is-stack .m{flex:1}.shelfgrid-lib__thumb.is-stack .s{flex:none;height:30px}
			.shelfgrid-lib__card h3{margin:0;font-size:14px}.shelfgrid-lib__card p{margin:0;color:#50575e;font-size:12px;flex:1}
		</style>';
		echo '<div class="shelfgrid-lib"><h2>Template library</h2><p>Start from a ready design, then change anything in the block editor. The new design is created as a copy; set it active from the list when you are happy with it.</p><div class="shelfgrid-lib__grid">';
		foreach ( $presets as $key => $p ) {
			[ $a, $b, $c ] = $p['swatch'];
			echo '<div class="shelfgrid-lib__card"><div class="shelfgrid-lib__thumb is-' . esc_attr( $p['layout'] ) . '" style="--a:' . esc_attr( $a ) . ';--b:' . esc_attr( $b ) . ';--c:' . esc_attr( $c ) . ';border:1px solid #eee"><span class="m"><i></i><i></i><i></i></span><span class="s"><b></b></span></div>';
			echo '<h3>' . esc_html( $p['title'] ) . '</h3><p>' . esc_html( $p['description'] ) . '</p>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="shelfgrid_design_template"><input type="hidden" name="cpt" value="' . esc_attr( $cpt ) . '"><input type="hidden" name="preset" value="' . esc_attr( $key ) . '">';
			wp_nonce_field( 'shelfgrid_design_template' );
			echo '<button type="submit" class="button button-primary">Use this template</button></form></div>';
		}
		echo '</div></div>';
	}

	public static function create_from_template() {
		check_admin_referer( 'shelfgrid_design_template' );
		$cpt = isset( $_POST['cpt'] ) ? sanitize_key( $_POST['cpt'] ) : '';
		$key = isset( $_POST['preset'] ) ? sanitize_key( $_POST['preset'] ) : '';
		if ( ! current_user_can( 'edit_pages' ) || ! in_array( $cpt, [ Cart_Designs::CPT, 'shelfgrid_co_design', 'shelfgrid_ty_design' ], true ) ) {
			wp_die( 'Not allowed.' );
		}
		$id = self::create( $cpt, $key );
		wp_safe_redirect( $id ? admin_url( 'post.php?post=' . $id . '&action=edit' ) : admin_url( 'edit.php?post_type=' . $cpt ) );
		exit;
	}
}
