<?php
/**
 * Source website: https://plleki.com/ledger/ (nav[aria-label="Site"][data-megamenu])
 *
 * Menu template: wp_nav_menu() inside a <nav>, plus a hamburger for small screens. When the
 * Mega Menu module is switched on (a menu item has a panel) its wp_nav_menu_args filter swaps in
 * the panel walker and adds .shelfgrid-mm-nav to the list; nothing here needs to know.
 *
 * @var array                                    $settings
 * @var \SHELFGRID\Blocks\Menu_Block  $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_menu_id = (int) $settings['menu'];
$shelfgrid_menu    = $shelfgrid_menu_id ? wp_get_nav_menu_object( $shelfgrid_menu_id ) : null;

if ( ! $shelfgrid_menu ) {
	if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		echo '<p class="shelfgrid-menu__notice">' . esc_html__( 'Pick a menu in the block settings (Appearance → Menus to create one).', 'shelfgrid' ) . '</p>';
	}
	return;
}

$shelfgrid_list = wp_nav_menu(
	[
		'menu'        => $shelfgrid_menu,
		'container'   => false,
		'menu_class'  => 'shelfgrid-menu__list shelfgrid-d-flex',
		'menu_id'     => '',
		'fallback_cb' => false,
		'depth'       => 2,
		'echo'        => false,
	]
);

if ( ! $shelfgrid_list ) {
	return;
}

$shelfgrid_toggle = 'yes' === ( $settings['mobile_toggle'] ?? 'yes' );
$shelfgrid_nav_id = 'shelfgrid-menu-' . $block->get_id();

if ( $shelfgrid_toggle ) {
	wp_enqueue_script( 'shelfgrid-general' );
}

// Every top-level link and panel trigger gets one class, so the Items style controls reach both.
$shelfgrid_list = preg_replace( '/<li\b([^>]*)>\s*<a\b/', '<li$1><a class="shelfgrid-menu__item shelfgrid-d-inline-flex" ', $shelfgrid_list );
$shelfgrid_list = str_replace( 'class="shelfgrid-menu__item shelfgrid-d-inline-flex" class="', 'class="shelfgrid-menu__item shelfgrid-d-inline-flex ', $shelfgrid_list );
$shelfgrid_list = str_replace( '<span class="shelfgrid-mm__trigger shelfgrid-d-inline-flex">', '<span class="shelfgrid-mm__trigger shelfgrid-d-inline-flex shelfgrid-menu__item shelfgrid-d-inline-flex">', $shelfgrid_list );
// A trigger already is the pill; its inner link must not be one too.
$shelfgrid_list = preg_replace( '/(<span class="shelfgrid-mm__trigger shelfgrid-d-inline-flex shelfgrid-menu__item shelfgrid-d-inline-flex">)<a class="shelfgrid-menu__item shelfgrid-d-inline-flex" /', '$1<a ', $shelfgrid_list );
?>
<nav class="shelfgrid-menu__nav shelfgrid-d-flex<?php echo $shelfgrid_toggle ? ' shelfgrid-menu__nav--collapsible' : ''; ?>" aria-label="<?php echo esc_attr( $settings['aria_label'] ?: 'Site' ); ?>" data-shelfgrid-menu>
	<?php if ( $shelfgrid_toggle ) : ?>
		<button type="button" class="shelfgrid-menu__toggle" aria-expanded="false" aria-controls="<?php echo esc_attr( $shelfgrid_nav_id ); ?>">
			<span class="shelfgrid-menu__toggle-bar" aria-hidden="true"></span>
			<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'shelfgrid' ); ?></span>
		</button>
	<?php endif; ?>
	<div id="<?php echo esc_attr( $shelfgrid_nav_id ); ?>" class="shelfgrid-menu__drawer">
		<?php echo $shelfgrid_list; // phpcs:ignore WordPress.Security.EscapeOutput -- wp_nav_menu() output. ?>
	</div>
</nav>
