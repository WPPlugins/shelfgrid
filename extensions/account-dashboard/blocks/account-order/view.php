<?php
/**
 *   <div class="shelfgrid-gb shelfgrid-account-order">                           (flex column)
 *     <div class="shelfgrid-acc-ord__card shelfgrid-acc-ord__head shelfgrid-d-flex">  h3.__number + p.__meta | span.__status
 *     <div class="shelfgrid-acc-ord__card shelfgrid-acc-ord__items">
 *       h4.__section-title, div.__item × n (thumb | name + details | line total), div.__totals > div.__total-row--{key}
 *     <div class="shelfgrid-acc-ord__card shelfgrid-acc-ord__note">       h4 + p.__text
 *     <div class="shelfgrid-acc-ord__addresses shelfgrid-d-grid">  (grid)  div.__card × 2 > h4 + address.__text
 *     <div class="shelfgrid-acc-ord__card shelfgrid-acc-ord__updates shelfgrid-d-flex"> h4 + div.__update × n
 *     <div class="shelfgrid-acc-ord__actions shelfgrid-d-flex"> a.__back … a.__btn.__btn--{pay|cancel|again}
 *
 * @var array                                 $settings
 * @var \SHELFGRID\Blocks\Account_Order_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_user_logged_in() || ! function_exists( 'wc_get_order' ) || ! class_exists( '\SHELFGRID\Account_Designs' ) ) {
	return;
}

$shelfgrid_order = $block::current_order();
if ( ! $shelfgrid_order ) {
	echo '<div class="shelfgrid-acc-ord__card"><p class="shelfgrid-acc-ord__text">' . esc_html( $settings['missing_text'] ) . '</p></div>';
	return;
}

$shelfgrid_on = static fn( $key ) => 'yes' === ( $settings[ $key ] ?? '' );

/* Header ------------------------------------------------------------------------- */
if ( $shelfgrid_on( 'show_head' ) ) {
	$shelfgrid_status = $shelfgrid_order->get_status();
	$shelfgrid_date   = $shelfgrid_order->get_date_created();
	$shelfgrid_count  = $shelfgrid_order->get_item_count() - $shelfgrid_order->get_item_count_refunded();
	echo '<div class="shelfgrid-acc-ord__card shelfgrid-acc-ord__head shelfgrid-d-flex"><div class="shelfgrid-acc-ord__heading">';
	/* translators: %s: order number */
	echo '<h3 class="shelfgrid-acc-ord__number">' . esc_html( sprintf( __( 'Order #%s', 'shelfgrid' ), $shelfgrid_order->get_order_number() ) ) . '</h3>';
	echo '<p class="shelfgrid-acc-ord__meta">';
	if ( $shelfgrid_date ) {
		/* translators: %s: date */
		echo esc_html( sprintf( __( 'Placed on %s', 'shelfgrid' ), wc_format_datetime( $shelfgrid_date ) ) ) . ' · ';
	}
	/* translators: %s: item count */
	echo esc_html( sprintf( _n( '%s item', '%s items', $shelfgrid_count, 'shelfgrid' ), number_format_i18n( $shelfgrid_count ) ) ) . '</p></div>';
	echo '<span class="shelfgrid-acc-ord__status shelfgrid-acc-ord__status--' . esc_attr( sanitize_html_class( $shelfgrid_status ) ) . '">' . esc_html( wc_get_order_status_name( $shelfgrid_status ) ) . '</span></div>';
}

/* Items and totals --------------------------------------------------------------- */
if ( $shelfgrid_on( 'show_items' ) || $shelfgrid_on( 'show_totals' ) ) {
	echo '<div class="shelfgrid-acc-ord__card shelfgrid-acc-ord__items">';
	if ( $shelfgrid_on( 'show_items' ) ) {
		if ( '' !== $settings['items_title'] ) {
			echo '<h4 class="shelfgrid-acc-ord__section-title">' . esc_html( $settings['items_title'] ) . '</h4>';
		}
		$shelfgrid_show_purchase_note = $shelfgrid_order->has_status( apply_filters( 'woocommerce_purchase_note_order_statuses', [ 'completed', 'processing' ] ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
		foreach ( $shelfgrid_order->get_items( apply_filters( 'woocommerce_purchase_order_item_types', 'line_item' ) ) as $shelfgrid_item_id => $shelfgrid_item ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			$shelfgrid_product = $shelfgrid_item->get_product();
			$shelfgrid_visible = $shelfgrid_product && $shelfgrid_product->is_visible();
			$shelfgrid_link    = apply_filters( 'woocommerce_order_item_permalink', $shelfgrid_visible ? $shelfgrid_product->get_permalink( $shelfgrid_item ) : '', $shelfgrid_item, $shelfgrid_order ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			$shelfgrid_qty     = $shelfgrid_item->get_quantity();
			$shelfgrid_refund  = $shelfgrid_order->get_qty_refunded_for_item( $shelfgrid_item_id );
			$shelfgrid_qty_txt = $shelfgrid_refund ? '<del>' . esc_html( $shelfgrid_qty ) . '</del> <ins>' . esc_html( $shelfgrid_qty - ( $shelfgrid_refund * -1 ) ) . '</ins>' : esc_html( $shelfgrid_qty );

			echo '<div class="shelfgrid-acc-ord__item shelfgrid-d-flex">';
			if ( $shelfgrid_on( 'show_images' ) ) {
				$shelfgrid_img = $shelfgrid_product ? $shelfgrid_product->get_image( 'woocommerce_thumbnail' ) : wc_placeholder_img( 'woocommerce_thumbnail' );
				echo '<div class="shelfgrid-acc-ord__thumb">' . ( $shelfgrid_link ? '<a href="' . esc_url( $shelfgrid_link ) . '" tabindex="-1" aria-hidden="true">' . $shelfgrid_img . '</a>' : $shelfgrid_img ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce image markup.
			}
			echo '<div class="shelfgrid-acc-ord__info shelfgrid-d-flex">';
			$shelfgrid_name = esc_html( $shelfgrid_item->get_name() );
			echo $shelfgrid_link ? '<a class="shelfgrid-acc-ord__name" href="' . esc_url( $shelfgrid_link ) . '">' . $shelfgrid_name . '</a>' : '<span class="shelfgrid-acc-ord__name">' . $shelfgrid_name . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
			echo '<div class="shelfgrid-acc-ord__details"><span class="shelfgrid-acc-ord__qty">' . esc_html__( 'Qty', 'shelfgrid' ) . ': ' . $shelfgrid_qty_txt . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
			do_action( 'woocommerce_order_item_meta_start', $shelfgrid_item_id, $shelfgrid_item, $shelfgrid_order, false ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			echo wp_kses_post( wc_display_item_meta( $shelfgrid_item, [ 'echo' => false, 'before' => '<ul class="shelfgrid-acc-ord__options"><li>', 'separator' => '</li><li>', 'after' => '</li></ul>' ] ) );
			do_action( 'woocommerce_order_item_meta_end', $shelfgrid_item_id, $shelfgrid_item, $shelfgrid_order, false ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			echo '</div>';
			if ( $shelfgrid_show_purchase_note && $shelfgrid_product && $shelfgrid_product->get_purchase_note() ) {
				echo '<div class="shelfgrid-acc-ord__purchase-note">' . wp_kses_post( wpautop( do_shortcode( $shelfgrid_product->get_purchase_note() ) ) ) . '</div>';
			}
			echo '</div><div class="shelfgrid-acc-ord__line-total">' . wp_kses_post( $shelfgrid_order->get_formatted_line_subtotal( $shelfgrid_item ) ) . '</div></div>';
		}
	}
	if ( $shelfgrid_on( 'show_totals' ) ) {
		echo '<div class="shelfgrid-acc-ord__totals shelfgrid-d-flex">';
		foreach ( $shelfgrid_order->get_order_item_totals() as $shelfgrid_key => $shelfgrid_total ) {
			printf(
				'<div class="shelfgrid-acc-ord__total-row shelfgrid-d-flex shelfgrid-acc-ord__total-row--%1$s"><span class="shelfgrid-acc-ord__total-label">%2$s</span><span class="shelfgrid-acc-ord__total-value">%3$s</span></div>',
				esc_attr( sanitize_html_class( $shelfgrid_key ) ),
				esc_html( rtrim( wp_strip_all_tags( $shelfgrid_total['label'] ), ': ' ) ),
				wp_kses_post( $shelfgrid_total['value'] )
			);
		}
		echo '</div>';
	}
	echo '</div>';
}

/* Customer note ------------------------------------------------------------------ */
if ( $shelfgrid_on( 'show_note' ) && $shelfgrid_order->get_customer_note() ) {
	echo '<div class="shelfgrid-acc-ord__card shelfgrid-acc-ord__note">';
	if ( '' !== $settings['note_title'] ) {
		echo '<h4 class="shelfgrid-acc-ord__section-title">' . esc_html( $settings['note_title'] ) . '</h4>';
	}
	echo '<p class="shelfgrid-acc-ord__text">' . wp_kses( nl2br( esc_html( $shelfgrid_order->get_customer_note() ) ), [ 'br' => [] ] ) . '</p></div>';
}

/* Addresses ---------------------------------------------------------------------- */
if ( $shelfgrid_on( 'show_addresses' ) ) {
	$shelfgrid_cards   = [];
	$shelfgrid_billing = $shelfgrid_order->get_formatted_billing_address();
	if ( $shelfgrid_billing ) {
		$shelfgrid_extra = '';
		foreach ( [ $shelfgrid_order->get_billing_phone(), $shelfgrid_order->get_billing_email() ] as $shelfgrid_line ) {
			if ( $shelfgrid_line ) {
				$shelfgrid_extra .= '<br>' . esc_html( $shelfgrid_line );
			}
		}
		$shelfgrid_cards[] = [ $settings['billing_title'], wp_kses_post( $shelfgrid_billing ) . $shelfgrid_extra ];
	}
	$shelfgrid_shipping = $shelfgrid_order->get_formatted_shipping_address();
	if ( ! wc_ship_to_billing_address_only() && $shelfgrid_order->needs_shipping_address() && $shelfgrid_shipping ) {
		$shelfgrid_cards[] = [ $settings['shipping_title'], wp_kses_post( $shelfgrid_shipping ) . ( $shelfgrid_order->get_shipping_phone() ? '<br>' . esc_html( $shelfgrid_order->get_shipping_phone() ) : '' ) ];
	}
	if ( $shelfgrid_cards ) {
		echo '<div class="shelfgrid-acc-ord__addresses shelfgrid-d-grid">';
		foreach ( $shelfgrid_cards as [ $shelfgrid_title, $shelfgrid_html ] ) {
			echo '<div class="shelfgrid-acc-ord__card">';
			if ( '' !== $shelfgrid_title ) {
				echo '<h4 class="shelfgrid-acc-ord__section-title">' . esc_html( $shelfgrid_title ) . '</h4>';
			}
			echo '<address class="shelfgrid-acc-ord__text">' . $shelfgrid_html . '</address></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		}
		echo '</div>';
	}
}

/* Order updates ------------------------------------------------------------------ */
$shelfgrid_notes = $shelfgrid_on( 'show_updates' ) ? $shelfgrid_order->get_customer_order_notes() : [];
if ( $shelfgrid_notes ) {
	echo '<div class="shelfgrid-acc-ord__card shelfgrid-acc-ord__updates shelfgrid-d-flex">';
	if ( '' !== $settings['updates_title'] ) {
		echo '<h4 class="shelfgrid-acc-ord__section-title">' . esc_html( $settings['updates_title'] ) . '</h4>';
	}
	foreach ( $shelfgrid_notes as $shelfgrid_note ) {
		$shelfgrid_when = strtotime( $shelfgrid_note->comment_date );
		echo '<div class="shelfgrid-acc-ord__update"><time class="shelfgrid-acc-ord__update-date" datetime="' . esc_attr( gmdate( 'c', $shelfgrid_when ) ) . '">'
			. esc_html( date_i18n( wc_date_format() . ' ' . wc_time_format(), $shelfgrid_when ) ) . '</time>'
			. '<div class="shelfgrid-acc-ord__text">' . wp_kses_post( wpautop( wptexturize( $shelfgrid_note->comment_content ) ) ) . '</div></div>';
	}
	echo '</div>';
}

/* Buttons ------------------------------------------------------------------------ */
if ( $shelfgrid_on( 'show_actions' ) ) {
	$shelfgrid_buttons = '';
	$shelfgrid_actions = wc_get_account_orders_actions( $shelfgrid_order );
	unset( $shelfgrid_actions['view'] );
	if ( $shelfgrid_order->has_status( apply_filters( 'woocommerce_valid_order_statuses_for_order_again', [ 'completed' ] ) ) && '' !== $settings['again_text'] ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
		$shelfgrid_actions['again'] = [
			'url'  => wp_nonce_url( add_query_arg( 'order_again', $shelfgrid_order->get_id(), wc_get_cart_url() ), 'woocommerce-order_again' ),
			'name' => $settings['again_text'],
		];
	}
	foreach ( $shelfgrid_actions as $shelfgrid_key => $shelfgrid_action ) {
		$shelfgrid_buttons .= '<a class="shelfgrid-acc-ord__btn shelfgrid-d-inline-block shelfgrid-acc-ord__btn--' . esc_attr( sanitize_html_class( $shelfgrid_key ) ) . '" href="' . esc_url( $shelfgrid_action['url'] ) . '">' . esc_html( $shelfgrid_action['name'] ) . '</a>';
	}
	$shelfgrid_back = '' !== $settings['back_text'] ? '<a class="shelfgrid-acc-ord__back" href="' . esc_url( wc_get_account_endpoint_url( 'orders' ) ) . '">' . esc_html( $settings['back_text'] ) . '</a>' : '';
	if ( $shelfgrid_buttons || $shelfgrid_back ) {
		echo '<div class="shelfgrid-acc-ord__actions shelfgrid-d-flex">' . $shelfgrid_back . '<div class="shelfgrid-acc-ord__buttons shelfgrid-d-flex">' . $shelfgrid_buttons . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	}
}
// Not woocommerce_view_order: WooCommerce prints its whole order table on that action.
