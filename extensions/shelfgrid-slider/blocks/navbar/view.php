<?php
/**
 * Slider Prev · Dots · Next template. The bar is a Slider Arrows box
 * (data-shelfgrid-ps-arrows) holding a Slider Pagination list (dots), so
 * assets/slider.js binds both parts with its usual code.
 *
 * @var array                          $settings
 * @var \SHELFGRID_PS\Blocks\Navbar_Block   $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

wp_enqueue_script( \SHELFGRID_PS\Plugin::FRONT_SCRIPT );

$shelfgridps_target = sanitize_html_class( trim( str_replace( '.', '', (string) $settings['target'] ) ) );
$shelfgridps_tattr  = $shelfgridps_target ? ' data-target="' . esc_attr( $shelfgridps_target ) . '"' : '';
$shelfgridps_icons  = (string) $settings['icons'];
$shelfgridps_dots   = 'number' === $settings['dot_style'] ? 'numbers' : 'dots';

$shelfgridps_btn = function ( $which ) use ( $settings, $block, $shelfgridps_icons ) {
	$label = trim( (string) $settings[ $which . '_text' ] );
	$icon  = '' !== $shelfgridps_icons ? $block->get_icon_svg( $which ) : '';
	$text  = 'only' === $shelfgridps_icons || '' === $label ? '' : '<span class="shelfgrid-ps-navbar__label">' . esc_html( $label ) . '</span>';
	$aria  = 'prev' === $which ? __( 'Previous slide', 'shelfgrid' ) : __( 'Next slide', 'shelfgrid' );
	$inner = 'prev' === $which ? $icon . $text : $text . $icon;
	return '<button type="button" class="shelfgrid-ps-nav-arrow shelfgrid-d-inline-flex shelfgrid-ps-nav-arrow--' . $which . ' shelfgrid-ps-navbar__btn" aria-label="' . esc_attr( $aria ) . '">' . $inner . '</button>';
};
$shelfgridps_line = 'yes' === $settings['lines'] ? '<span class="shelfgrid-ps-navbar__line" aria-hidden="true"></span>' : '';
?>
<div class="shelfgrid-ps-navbar shelfgrid-d-flex" data-shelfgrid-ps-arrows<?php echo $shelfgridps_tattr; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?>>
	<?php echo $shelfgridps_btn( 'prev' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
	<?php echo $shelfgridps_line; // phpcs:ignore WordPress.Security.EscapeOutput -- static markup. ?>
	<ul class="shelfgrid-ps-nav-pag__list shelfgrid-d-flex shelfgrid-ps-navbar__dots" data-shelfgrid-ps-pagination="<?php echo esc_attr( $shelfgridps_dots ); ?>"<?php echo $shelfgridps_tattr; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?> aria-label="<?php esc_attr_e( 'Select a slide to show', 'shelfgrid' ); ?>">
		<?php if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) : ?>
			<?php for ( $shelfgridps_i = 1; $shelfgridps_i <= 3; $shelfgridps_i++ ) : ?>
				<li><button type="button" class="shelfgrid-ps-nav-pag__item<?php echo 1 === $shelfgridps_i ? ' is-active' : ''; ?>"><?php echo 'numbers' === $shelfgridps_dots ? '<span class="shelfgrid-ps-nav-pag__num">0' . (int) $shelfgridps_i . '</span>' : ''; ?></button></li>
			<?php endfor; ?>
		<?php endif; ?>
	</ul>
	<?php echo $shelfgridps_line; // phpcs:ignore WordPress.Security.EscapeOutput -- static markup. ?>
	<?php echo $shelfgridps_btn( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
</div>
