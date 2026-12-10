<?php
/**
 *   <div class="shelfgrid-gb shelfgrid-account-add-payment-method">
 *     <div class="woocommerce shelfgrid-acc-addpm__wrap">
 *       <form id="add_payment_method" class="shelfgrid-acc-addpm__form"><div id="payment" class="woocommerce-Payment">
 *         ul.payment_methods > li (input.input-radio + label + div.payment_box)
 *         div.form-row.shelfgrid-acc-addpm__actions > button#place_order
 *       (none) <p class="shelfgrid-acc-addpm__empty">
 *       <p class="shelfgrid-acc-addpm__back"><a>
 *
 * Ids, field names, nonce and hooks follow WooCommerce's myaccount/form-add-payment-method.php,
 * so its add-payment-method.js and the gateways' scripts find the form.
 *
 * @var array                                              $settings
 * @var \SHELFGRID\Blocks\Account_Add_Payment_Method_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'WC' ) ) {
	return;
}

$shelfgrid_editor = ( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) || is_admin();
if ( ! is_user_logged_in() && ! $shelfgrid_editor ) {
	return;
}

$shelfgrid_logos = 'yes' === $settings['show_icons'];

if ( $shelfgrid_editor ) {
	// Gateways' payment_fields() need the front end (session, scripts): the editor shows their
	// names, and a card form like WooCommerce's under the first one.
	$shelfgrid_gateways = [];
	foreach ( $block::saving_gateways() as $shelfgrid_g ) {
		$shelfgrid_gateways[] = [ 'id' => $shelfgrid_g->id, 'title' => $shelfgrid_g->get_title(), 'icon' => $shelfgrid_g->get_icon(), 'desc' => $shelfgrid_g->get_description() ];
	}
	if ( ! $shelfgrid_gateways ) {
		$shelfgrid_gateways = [
			[ 'id' => 'sample_card', 'title' => 'Credit or debit card', 'icon' => '', 'desc' => 'Your card is saved securely by the payment provider.' ],
			[ 'id' => 'sample_bank', 'title' => 'Bank account', 'icon' => '', 'desc' => '' ],
		];
	}
} else {
	$shelfgrid_gateways = WC()->payment_gateways()->get_available_payment_gateways();
	do_action( 'before_woocommerce_add_payment_method' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
}

echo '<div class="woocommerce shelfgrid-acc-addpm__wrap">';

if ( $shelfgrid_gateways ) {
	echo '<form id="add_payment_method" class="shelfgrid-acc-addpm__form" method="post"><div id="payment" class="woocommerce-Payment">';
	echo '<ul class="woocommerce-PaymentMethods payment_methods methods" aria-label="' . esc_attr__( 'Payment methods', 'shelfgrid' ) . '">';

	if ( ! $shelfgrid_editor ) {
		current( $shelfgrid_gateways )->set_current();
	}
	$shelfgrid_n = 0;
	foreach ( $shelfgrid_gateways as $shelfgrid_g ) {
		$shelfgrid_live  = is_object( $shelfgrid_g );
		$shelfgrid_id    = $shelfgrid_live ? $shelfgrid_g->id : $shelfgrid_g['id'];
		$shelfgrid_title = $shelfgrid_live ? $shelfgrid_g->get_title() : $shelfgrid_g['title'];
		$shelfgrid_icon  = $shelfgrid_logos ? ( $shelfgrid_live ? $shelfgrid_g->get_icon() : $shelfgrid_g['icon'] ) : '';
		$shelfgrid_on    = $shelfgrid_live ? (bool) $shelfgrid_g->chosen : 0 === $shelfgrid_n;
		?>
		<li class="woocommerce-PaymentMethod woocommerce-PaymentMethod--<?php echo esc_attr( $shelfgrid_id ); ?> payment_method_<?php echo esc_attr( $shelfgrid_id ); ?>">
			<input id="payment_method_<?php echo esc_attr( $shelfgrid_id ); ?>" type="radio" class="input-radio" name="payment_method" value="<?php echo esc_attr( $shelfgrid_id ); ?>" <?php checked( $shelfgrid_on, true ); ?> />
			<label for="payment_method_<?php echo esc_attr( $shelfgrid_id ); ?>"><span class="shelfgrid-acc-addpm__name"><?php echo wp_kses_post( $shelfgrid_title ); ?></span> <?php echo wp_kses_post( $shelfgrid_icon ); ?></label>
			<?php
			if ( $shelfgrid_live ) {
				if ( $shelfgrid_g->has_fields() || $shelfgrid_g->get_description() ) {
					// WooCommerce's script opens the selected one.
					echo '<div class="woocommerce-PaymentBox woocommerce-PaymentBox--' . esc_attr( $shelfgrid_id ) . ' payment_box payment_method_' . esc_attr( $shelfgrid_id ) . '" style="display: none;">';
					$shelfgrid_g->payment_fields();
					echo '</div>';
				}
			} elseif ( 0 === $shelfgrid_n ) {
				echo '<div class="woocommerce-PaymentBox payment_box payment_method_' . esc_attr( $shelfgrid_id ) . '">';
				if ( '' !== (string) $shelfgrid_g['desc'] ) {
					echo '<p>' . wp_kses_post( $shelfgrid_g['desc'] ) . '</p>';
				}
				?>
				<fieldset class="wc-credit-card-form wc-payment-form">
					<p class="form-row form-row-wide"><label><?php esc_html_e( 'Card number', 'shelfgrid' ); ?>&nbsp;<span class="required">*</span></label><input class="input-text wc-credit-card-form-card-number" type="text" placeholder="&bull;&bull;&bull;&bull; &bull;&bull;&bull;&bull; &bull;&bull;&bull;&bull; &bull;&bull;&bull;&bull;" disabled /></p>
					<p class="form-row form-row-first"><label><?php esc_html_e( 'Expiry (MM/YY)', 'shelfgrid' ); ?>&nbsp;<span class="required">*</span></label><input class="input-text wc-credit-card-form-card-expiry" type="text" placeholder="<?php esc_attr_e( 'MM / YY', 'shelfgrid' ); ?>" disabled /></p>
					<p class="form-row form-row-last"><label><?php esc_html_e( 'Card code', 'shelfgrid' ); ?>&nbsp;<span class="required">*</span></label><input class="input-text wc-credit-card-form-card-cvc" type="text" placeholder="<?php esc_attr_e( 'CVC', 'shelfgrid' ); ?>" disabled /></p>
					<div class="clear"></div>
				</fieldset>
				<?php
				echo '</div>';
			}
			?>
		</li>
		<?php
		++$shelfgrid_n;
	}
	echo '</ul>';

	if ( ! $shelfgrid_editor ) {
		do_action( 'woocommerce_add_payment_method_form_bottom' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
	}

	echo '<div class="form-row shelfgrid-acc-addpm__actions">';
	if ( ! $shelfgrid_editor ) {
		wp_nonce_field( 'woocommerce-add-payment-method', 'woocommerce-add-payment-method-nonce' );
	}
	$shelfgrid_text = '' !== trim( (string) $settings['button_text'] ) ? $settings['button_text'] : __( 'Add payment method', 'shelfgrid' );
	echo '<button type="' . ( $shelfgrid_editor ? 'button' : 'submit' ) . '" class="woocommerce-Button woocommerce-Button--alt button alt shelfgrid-acc-addpm__submit" id="place_order" value="' . esc_attr( $shelfgrid_text ) . '">' . esc_html( $shelfgrid_text ) . '</button>';
	echo '<input type="hidden" name="woocommerce_add_payment_method" id="woocommerce_add_payment_method" value="1" />';
	echo '</div></div></form>';
} else {
	echo '<p class="shelfgrid-acc-addpm__empty">' . esc_html( $settings['empty_text'] ) . '</p>';
}

if ( '' !== trim( (string) $settings['back_text'] ) ) {
	echo '<p class="shelfgrid-acc-addpm__back"><a href="' . esc_url( wc_get_account_endpoint_url( 'payment-methods' ) ) . '">&larr; ' . esc_html( $settings['back_text'] ) . '</a></p>';
}

echo '</div>';

if ( ! $shelfgrid_editor ) {
	do_action( 'after_woocommerce_add_payment_method' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
}
