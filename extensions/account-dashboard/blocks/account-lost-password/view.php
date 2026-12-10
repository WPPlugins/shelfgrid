<?php
/**
 *   <div class="shelfgrid-gb shelfgrid-account-lost-password">
 *     <div class="woocommerce shelfgrid-acc-lost__wrap shelfgrid-acc-lost--{request|sent|reset}">
 *       <div class="shelfgrid-acc-lost__card">
 *         <div class="__head"> span.__icon (sent) + h2.__title + p.__intro
 *         <form class="woocommerce-ResetPassword lost_reset_password shelfgrid-acc-lost__form"> (request / reset)
 *         <p class="__back"> a.__link
 *
 * Field names, nonces and hooks follow WooCommerce's myaccount/form-lost-password.php,
 * lost-password-confirmation.php and form-reset-password.php.
 *
 * @var array                                         $settings
 * @var \SHELFGRID\Blocks\Account_Lost_Password_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'WC' ) ) {
	return;
}

$shelfgrid_editor         = ( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) || is_admin();
[ $shelfgrid_screen, $shelfgrid_args ] = $block::screen( $settings, $shelfgrid_editor );
$shelfgrid_required       = '&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text">' . esc_html__( 'Required', 'shelfgrid' ) . '</span>';
$shelfgrid_button         = static function ( $text ) {
	echo '<p class="shelfgrid-acc-lost__actions"><input type="hidden" name="wc_reset_password" value="true" /><button type="submit" class="woocommerce-Button button shelfgrid-acc-lost__submit shelfgrid-d-inline-block" value="' . esc_attr( $text ) . '">' . esc_html( $text ) . '</button></p>';
};

echo '<div class="woocommerce shelfgrid-acc-lost__wrap shelfgrid-acc-lost--' . esc_attr( $shelfgrid_screen ) . '"><div class="shelfgrid-acc-lost__card">';

/* Head ---------------------------------------------------------------------------- */
$shelfgrid_title = (string) $settings[ $shelfgrid_screen . '_title' ];
$shelfgrid_intro = (string) ( 'sent' === $shelfgrid_screen ? $settings['sent_text'] : $settings[ $shelfgrid_screen . '_intro' ] );
$shelfgrid_icon  = 'sent' === $shelfgrid_screen && 'yes' === $settings['show_icon'];
if ( $shelfgrid_icon || '' !== $shelfgrid_title || '' !== trim( $shelfgrid_intro ) ) {
	echo '<div class="shelfgrid-acc-lost__head">';
	if ( $shelfgrid_icon ) {
		echo '<span class="shelfgrid-acc-lost__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>';
	}
	if ( '' !== $shelfgrid_title ) {
		echo '<h2 class="shelfgrid-acc-lost__title">' . esc_html( $shelfgrid_title ) . '</h2>';
	}
	if ( '' !== trim( $shelfgrid_intro ) ) {
		echo '<p class="shelfgrid-acc-lost__intro">' . esc_html( $shelfgrid_intro ) . '</p>';
	}
	echo '</div>';
}

/* Screens ------------------------------------------------------------------------- */
if ( 'sent' === $shelfgrid_screen ) {
	do_action( 'woocommerce_before_lost_password_confirmation_message' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
	do_action( 'woocommerce_after_lost_password_confirmation_message' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
} elseif ( 'reset' === $shelfgrid_screen ) {
	do_action( 'woocommerce_before_reset_password_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
	echo '<form method="post" class="woocommerce-ResetPassword lost_reset_password shelfgrid-acc-lost__form">';
	?>
	<p class="woocommerce-form-row woocommerce-form-row--first form-row form-row-first">
		<label for="password_1"><?php echo esc_html( $settings['password_label'] ) . $shelfgrid_required; // phpcs:ignore WordPress.Security.EscapeOutput ?></label>
		<input type="password" class="woocommerce-Input woocommerce-Input--text input-text" name="password_1" id="password_1" autocomplete="new-password" required aria-required="true" />
	</p>
	<p class="woocommerce-form-row woocommerce-form-row--last form-row form-row-last">
		<label for="password_2"><?php echo esc_html( $settings['password2_label'] ) . $shelfgrid_required; // phpcs:ignore WordPress.Security.EscapeOutput ?></label>
		<input type="password" class="woocommerce-Input woocommerce-Input--text input-text" name="password_2" id="password_2" autocomplete="new-password" required aria-required="true" />
	</p>
	<input type="hidden" name="reset_key" value="<?php echo esc_attr( $shelfgrid_args['key'] ?? '' ); ?>" />
	<input type="hidden" name="reset_login" value="<?php echo esc_attr( $shelfgrid_args['login'] ?? '' ); ?>" />
	<?php
	do_action( 'woocommerce_resetpassword_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
	$shelfgrid_button( $settings['reset_button'] );
	wp_nonce_field( 'reset_password', 'woocommerce-reset-password-nonce' );
	echo '</form>';
	do_action( 'woocommerce_after_reset_password_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
} else {
	do_action( 'woocommerce_before_lost_password_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
	echo '<form method="post" class="woocommerce-ResetPassword lost_reset_password shelfgrid-acc-lost__form">';
	?>
	<p class="woocommerce-form-row woocommerce-form-row--first form-row form-row-first">
		<label for="user_login"><?php echo esc_html( $settings['login_label'] ) . $shelfgrid_required; // phpcs:ignore WordPress.Security.EscapeOutput ?></label>
		<input class="woocommerce-Input woocommerce-Input--text input-text" type="text" name="user_login" id="user_login" autocomplete="username" required aria-required="true" />
	</p>
	<?php
	do_action( 'woocommerce_lostpassword_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
	$shelfgrid_button( $settings['request_button'] );
	wp_nonce_field( 'lost_password', 'woocommerce-lost-password-nonce' );
	echo '</form>';
	do_action( 'woocommerce_after_lost_password_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
}

if ( '' !== (string) $settings['back_text'] && 'reset' !== $shelfgrid_screen ) {
	echo '<p class="shelfgrid-acc-lost__back"><a class="shelfgrid-acc-lost__link" href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html( $settings['back_text'] ) . '</a></p>';
}

echo '</div></div>';
