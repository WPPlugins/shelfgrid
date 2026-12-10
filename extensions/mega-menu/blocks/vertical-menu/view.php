<?php
/**
 * Source website: https://woodmart.xtemos.com/home/ (.wd-header-cats > .wd-dropdown.wd-dropdown-cats)
 *
 * Vertical Menu template:
 *
 *   <div class="shelfgrid-vertical-menu">                                 (wrapper, printed by render_block)
 *     <nav class="shelfgrid-vmenu shelfgrid-vmenu--{mode} shelfgrid-vmenu--anim-{animation}" data-shelfgrid-vmenu data-mode="…">
 *       <button class="shelfgrid-vmenu__opener shelfgrid-d-flex"> icon · title · down arrow </button>
 *       <div class="shelfgrid-vmenu__dropdown">
 *         <ul class="shelfgrid-vmenu__list"> items (Vertical_Menu_Walker) </ul>
 *       </div>
 *     </nav>
 *   </div>
 *
 * Behaviour: vertical-menu.js. Panels load through includes/mega-menu/assets/js/panel-loader.js.
 *
 * @var array                                              $settings
 * @var \SHELFGRID\Blocks\Vertical_Menu_Block        $block
 * @package SHELFGRID
 */

use SHELFGRID\Blocks\Vertical_Menu_Block;
use SHELFGRID\Blocks\Vertical_Menu_Walker;
use SHELFGRID\Mega_Menu\Mega_Menu;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_menu_id = (int) $settings['menu'];
$shelfgrid_menu    = $shelfgrid_menu_id ? wp_get_nav_menu_object( $shelfgrid_menu_id ) : null;

if ( ! $shelfgrid_menu ) {
	if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) {
		echo '<p class="shelfgrid-vmenu__notice">' . esc_html__( 'Pick a menu in the block settings (Appearance → Menus to create one).', 'shelfgrid' ) . '</p>';
	}
	return;
}

$shelfgrid_walker              = new Vertical_Menu_Walker();
$shelfgrid_walker->show_icons  = 'yes' === $settings['show_icons'];
$shelfgrid_walker->show_arrows = 'yes' === $settings['show_arrows'];

$shelfgrid_list = wp_nav_menu(
	[
		'menu'        => $shelfgrid_menu,
		'container'   => false,
		'menu_class'  => 'shelfgrid-vmenu__list',
		'menu_id'     => '',
		'fallback_cb' => false,
		'depth'       => 3,
		'walker'      => $shelfgrid_walker,
		'echo'        => false,
	]
);

if ( ! $shelfgrid_list ) {
	return;
}

if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
	wp_enqueue_script( Vertical_Menu_Block::SCRIPT );
	if ( $shelfgrid_walker->has_panels ) {
		Mega_Menu::register_script();
		wp_enqueue_script( Mega_Menu::SCRIPT );
	}
}

$shelfgrid_mode = in_array( $settings['mode'], [ 'always', 'hover', 'click' ], true ) ? $settings['mode'] : 'hover';
$shelfgrid_anim = in_array( $settings['panel_animation'], [ 'up', 'side', 'fade', 'none' ], true ) ? $settings['panel_animation'] : 'up';
$shelfgrid_drop = 'shelfgrid-vmenu-' . $block->get_id();
$shelfgrid_icon = ! empty( $settings['opener_icon']['value'] ) || ! empty( $settings['opener_icon']['url'] ) ? $block->get_icon_html( (array) $settings['opener_icon'] ) : '';
?>
<nav class="shelfgrid-vmenu shelfgrid-vmenu--<?php echo esc_attr( $shelfgrid_mode ); ?> shelfgrid-vmenu--anim-<?php echo esc_attr( $shelfgrid_anim ); ?>" aria-label="<?php echo esc_attr( $settings['aria_label'] ?: 'Categories' ); ?>" data-shelfgrid-vmenu data-mode="<?php echo esc_attr( $shelfgrid_mode ); ?>">
	<button type="button" class="shelfgrid-vmenu__opener shelfgrid-d-flex" aria-expanded="<?php echo 'always' === $shelfgrid_mode ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $shelfgrid_drop ); ?>">
		<span class="shelfgrid-vmenu__opener-icon shelfgrid-d-inline-flex"><?php echo $shelfgrid_icon ? $shelfgrid_icon : Vertical_Menu_Block::burger_svg(); // phpcs:ignore WordPress.Security.EscapeOutput -- kses'd icon / fixed SVG. ?></span>
		<span class="shelfgrid-vmenu__title"><?php echo esc_html( $settings['title'] ); ?></span>
		<?php if ( 'yes' === $settings['opener_arrow'] ) : ?>
			<span class="shelfgrid-vmenu__opener-arrow shelfgrid-d-inline-flex"><?php echo Vertical_Menu_Block::chevron_svg( 'down' ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG. ?></span>
		<?php endif; ?>
	</button>
	<div id="<?php echo esc_attr( $shelfgrid_drop ); ?>" class="shelfgrid-vmenu__dropdown">
		<?php echo $shelfgrid_list; // phpcs:ignore WordPress.Security.EscapeOutput -- wp_nav_menu() output, escaped in the walker. ?>
	</div>
</nav>
