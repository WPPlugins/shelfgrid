<?php
/**
 *   <div class="shelfgrid-gb shelfgrid-account-login">
 *     <div class="woocommerce shelfgrid-acc-login__wrap">          WooCommerce notices (woocommerce_before_customer_login_form)
 *       <div class="shelfgrid-acc-login__grid shelfgrid-d-grid[ --single]">
 *         <div class="shelfgrid-acc-login__card shelfgrid-acc-login__card--login">
 *           <div class="__head"> h2.__title + p.__intro
 *           <form class="woocommerce-form woocommerce-form-login login shelfgrid-acc-login__form"> … WooCommerce's fields …
 *         <div class="shelfgrid-acc-login__card shelfgrid-acc-login__card--register"> (registration on)
 *
 * Field names, nonces and hooks follow WooCommerce's myaccount/form-login.php.
 *
 * @var array                                 $settings
 * @var \SHELFGRID\Blocks\Account_Login_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'WC' ) ) {
	return;
}

$shelfgrid_editor = ( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) || is_admin();

/* Logged in (front end): a short line instead of the forms. ------------------------ */
if ( is_user_logged_in() && ! $shelfgrid_editor ) {
	if ( '' === trim( (string) $settings['logged_in_text'] ) ) {
		return;
	}
	$shelfgrid_user  = wp_get_current_user();
	$shelfgrid_links = [];
	if ( '' !== $settings['account_text'] ) {
		$shelfgrid_links[] = '<a class="shelfgrid-acc-login__link" href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html( $settings['account_text'] ) . '</a>';
	}
	if ( '' !== $settings['logout_text'] ) {
		$shelfgrid_links[] = '<a class="shelfgrid-acc-login__link" href="' . esc_url( wc_logout_url() ) . '">' . esc_html( $settings['logout_text'] ) . '</a>';
	}
	echo '<div class="shelfgrid-acc-login__card shelfgrid-acc-login__logged"><p class="shelfgrid-acc-login__intro">' . esc_html( str_replace( '{name}', $shelfgrid_user->display_name, $settings['logged_in_text'] ) ) . '</p>';
	if ( $shelfgrid_links ) {
		echo '<p class="shelfgrid-acc-login__links">' . implode( ' <span aria-hidden="true">·</span> ', $shelfgrid_links ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	}
	echo '</div>';
	return;
}

$shelfgrid_register = 'yes' === $settings['show_register'] && ( $block::registration_open() || $shelfgrid_editor );
$shelfgrid_posted   = static fn( $key ) => ! empty( $_POST[ $key ] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- refilling the form after a failed submit, like WooCommerce.
$shelfgrid_required = '&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text">' . esc_html__( 'Required', 'shelfgrid' ) . '</span>';
$shelfgrid_head     = static function ( $title, $intro ) {
	if ( '' === $title && '' === trim( (string) $intro ) ) {
		return;
	}
	echo '<div class="shelfgrid-acc-login__head">';
	if ( '' !== $title ) {
		echo '<h2 class="shelfgrid-acc-login__title">' . esc_html( $title ) . '</h2>';
	}
	if ( '' !== trim( (string) $intro ) ) {
		echo '<p class="shelfgrid-acc-login__intro">' . esc_html( $intro ) . '</p>';
	}
	echo '</div>';
};

echo '<div class="woocommerce shelfgrid-acc-login__wrap">';
do_action( 'woocommerce_before_customer_login_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce prints its notices here.
echo '<div class="shelfgrid-acc-login__grid shelfgrid-d-grid' . ( $shelfgrid_register ? '' : ' shelfgrid-acc-login__grid--single' ) . '">';

/* Login ------------------------------------------------------------------------- */
echo '<div class="shelfgrid-acc-login__card shelfgrid-acc-login__card--login">';
$shelfgrid_head( $settings['login_title'], $settings['login_intro'] );
echo '<form class="woocommerce-form woocommerce-form-login login shelfgrid-acc-login__form" method="post" novalidate>';
do_action( 'woocommerce_login_form_start' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
?>
<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
	<label for="username"><?php echo esc_html( $settings['username_label'] ) . $shelfgrid_required; // phpcs:ignore WordPress.Security.EscapeOutput ?></label>
	<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="username" autocomplete="username" value="<?php echo $shelfgrid_posted( 'username' ); // phpcs:ignore WordPress.Security.EscapeOutput -- esc_attr in the helper. ?>" required aria-required="true" />
</p>
<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
	<label for="password"><?php echo esc_html( $settings['password_label'] ) . $shelfgrid_required; // phpcs:ignore WordPress.Security.EscapeOutput ?></label>
	<input class="woocommerce-Input woocommerce-Input--text input-text" type="password" name="password" id="password" autocomplete="current-password" required aria-required="true" />
</p>
<?php
do_action( 'woocommerce_login_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
echo '<div class="shelfgrid-acc-login__options shelfgrid-d-flex"><label class="woocommerce-form__label woocommerce-form__label-for-checkbox woocommerce-form-login__rememberme shelfgrid-acc-login__small"><input class="woocommerce-form__input woocommerce-form__input-checkbox" name="rememberme" type="checkbox" id="rememberme" value="forever" /> <span>' . esc_html( $settings['remember_label'] ) . '</span></label>';
if ( '' !== $settings['lost_text'] ) {
	echo '<a class="shelfgrid-acc-login__link shelfgrid-acc-login__lost" href="' . esc_url( wp_lostpassword_url() ) . '">' . esc_html( $settings['lost_text'] ) . '</a>';
}
echo '</div>';
wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' );
$shelfgrid_redirect = trim( (string) $settings['redirect'] );
if ( '' !== $shelfgrid_redirect ) {
	echo '<input type="hidden" name="redirect" value="' . esc_url( $shelfgrid_redirect ) . '" />';
}
echo '<p class="shelfgrid-acc-login__actions"><button type="submit" class="woocommerce-button button woocommerce-form-login__submit shelfgrid-acc-login__submit shelfgrid-d-inline-block" name="login" value="' . esc_attr( $settings['login_button'] ) . '">' . esc_html( $settings['login_button'] ) . '</button></p>';
do_action( 'woocommerce_login_form_end' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
echo '</form></div>';

/* Register ---------------------------------------------------------------------- */
if ( $shelfgrid_register ) {
	echo '<div class="shelfgrid-acc-login__card shelfgrid-acc-login__card--register">';
	$shelfgrid_head( $settings['register_title'], $settings['register_intro'] );
	echo '<form method="post" class="woocommerce-form woocommerce-form-register register shelfgrid-acc-login__form" novalidate ';
	do_action( 'woocommerce_register_form_tag' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
	echo '>';
	do_action( 'woocommerce_register_form_start' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
	if ( 'no' === get_option( 'woocommerce_registration_generate_username' ) ) {
		?>
		<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
			<label for="reg_username"><?php echo esc_html( $settings['reg_username_label'] ) . $shelfgrid_required; // phpcs:ignore WordPress.Security.EscapeOutput ?></label>
			<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="reg_username" autocomplete="username" value="<?php echo $shelfgrid_posted( 'username' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" required aria-required="true" />
		</p>
		<?php
	}
	?>
	<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
		<label for="reg_email"><?php echo esc_html( $settings['reg_email_label'] ) . $shelfgrid_required; // phpcs:ignore WordPress.Security.EscapeOutput ?></label>
		<input type="email" class="woocommerce-Input woocommerce-Input--text input-text" name="email" id="reg_email" autocomplete="email" value="<?php echo $shelfgrid_posted( 'email' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" required aria-required="true" />
	</p>
	<?php
	if ( 'no' === get_option( 'woocommerce_registration_generate_password' ) ) {
		?>
		<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
			<label for="reg_password"><?php echo esc_html( $settings['reg_password_label'] ) . $shelfgrid_required; // phpcs:ignore WordPress.Security.EscapeOutput ?></label>
			<input type="password" class="woocommerce-Input woocommerce-Input--text input-text" name="password" id="reg_password" autocomplete="new-password" required aria-required="true" />
		</p>
		<?php
	} elseif ( '' !== $settings['reg_link_note'] ) {
		echo '<p class="shelfgrid-acc-login__small">' . esc_html( $settings['reg_link_note'] ) . '</p>';
	}
	do_action( 'woocommerce_register_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the privacy policy text and plugins' fields.
	wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' );
	echo '<p class="shelfgrid-acc-login__actions"><button type="submit" class="woocommerce-Button woocommerce-button button woocommerce-form-register__submit shelfgrid-acc-login__submit shelfgrid-d-inline-block" name="register" value="' . esc_attr( $settings['register_button'] ) . '">' . esc_html( $settings['register_button'] ) . '</button></p>';
	do_action( 'woocommerce_register_form_end' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
	echo '</form></div>';
}

echo '</div>';
do_action( 'woocommerce_after_customer_login_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
echo '</div>';
