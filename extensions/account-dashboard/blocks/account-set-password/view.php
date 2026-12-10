<?php
/**
 *   <div class="shelfgrid-gb shelfgrid-account-set-password">
 *     <div class="woocommerce shelfgrid-acc-lost__wrap shelfgrid-acc-lost--set">
 *       <div class="shelfgrid-acc-lost__card">
 *         <div class="__head"> span.__icon + h2.__title + p.__intro
 *         <form class="woocommerce-ResetPassword lost_reset_password shelfgrid-acc-lost__form">
 *
 * Field names, nonce and hooks follow WooCommerce's myaccount/form-reset-password.php.
 *
 * @var array                                        $settings
 * @var \SHELFGRID\Blocks\Account_Set_Password_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'WC' ) ) {
	return;
}

$shelfgrid_editor = ( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) || is_admin();
$shelfgrid_args   = 'set' === \SHELFGRID\Account_Designs::endpoint_value( \SHELFGRID\Account_Designs::SET ) ? \SHELFGRID\Account_Designs::template_args() : [];

if ( empty( $shelfgrid_args['key'] ) && ! $shelfgrid_editor ) {
	return; // No key from the email link: nothing to set.
}

$shelfgrid_login    = (string) ( $shelfgrid_args['login'] ?? ( $shelfgrid_editor ? 'customer.name' : '' ) );
$shelfgrid_required = '&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text">' . esc_html__( 'Required', 'shelfgrid' ) . '</span>';

echo '<div class="woocommerce shelfgrid-acc-lost__wrap shelfgrid-acc-lost--set"><div class="shelfgrid-acc-lost__card">';

$shelfgrid_title = (string) $settings['set_title'];
$shelfgrid_intro = (string) $settings['set_intro'];
$shelfgrid_icon  = 'yes' === $settings['show_icon'];
if ( $shelfgrid_icon || '' !== $shelfgrid_title || '' !== trim( $shelfgrid_intro ) ) {
	echo '<div class="shelfgrid-acc-lost__head">';
	if ( $shelfgrid_icon ) {
		echo '<span class="shelfgrid-acc-lost__icon" aria-hidden="true">' . $block::ICON . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG.
	}
	if ( '' !== $shelfgrid_title ) {
		echo '<h2 class="shelfgrid-acc-lost__title">' . esc_html( $shelfgrid_title ) . '</h2>';
	}
	if ( '' !== trim( $shelfgrid_intro ) ) {
		echo '<p class="shelfgrid-acc-lost__intro">' . esc_html( $shelfgrid_intro ) . '</p>';
	}
	echo '</div>';
}

do_action( 'woocommerce_before_reset_password_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce prints its notices (password mismatch…) here.
echo '<form method="post" class="woocommerce-ResetPassword lost_reset_password shelfgrid-acc-lost__form">';
if ( 'yes' === $settings['show_username'] && '' !== $shelfgrid_login ) {
	?>
	<p class="form-row form-row-wide">
		<label><?php echo esc_html( $settings['username_label'] ); ?></label>
		<span class="shelfgrid-acc-lost__username"><?php echo esc_html( $shelfgrid_login ); ?></span>
	</p>
	<?php
}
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
echo '<p class="shelfgrid-acc-lost__actions"><input type="hidden" name="wc_reset_password" value="true" /><button type="submit" class="woocommerce-Button button shelfgrid-acc-lost__submit shelfgrid-d-inline-block" value="' . esc_attr( $settings['set_button'] ) . '">' . esc_html( $settings['set_button'] ) . '</button></p>';
wp_nonce_field( 'reset_password', 'woocommerce-reset-password-nonce' );
echo '</form>';
do_action( 'woocommerce_after_reset_password_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.

echo '</div></div>';
