<?php
/**
 * Slider Arrows template. Buttons are bound by assets/slider.js.
 *
 * @var array                         $settings
 * @var \SHELFGRID_PS\Blocks\Arrows_Block  $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

wp_enqueue_script( \SHELFGRID_PS\Plugin::FRONT_SCRIPT );

$shelfgridps_target = sanitize_html_class( trim( str_replace( '.', '', (string) $settings['target'] ) ) );
$shelfgridps_icon   = function ( $value, $fallback ) use ( $block ) {
	$html = is_array( $value ) ? $block->get_icon_html( $value ) : '';
	return '' !== $html ? $html : '<svg class="shelfgrid-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $fallback . '"/></svg>';
};
$shelfgridps_play = in_array( $settings['play_pause'] ?? '', [ 'before', 'after' ], true ) ? $settings['play_pause'] : '';
$shelfgridps_play_btn = '<button type="button" class="shelfgrid-ps-nav-arrow shelfgrid-d-inline-flex shelfgrid-ps-nav-arrow--play" aria-label="' . esc_attr__( 'Pause autoplay', 'shelfgrid' ) . '">'
	. '<svg class="shelfgrid-ps-nav-ring" viewBox="0 0 50 50" aria-hidden="true"><circle class="shelfgrid-ps-nav-ring__track" cx="25" cy="25" r="24" pathLength="100"/><circle class="shelfgrid-ps-nav-ring__fill" cx="25" cy="25" r="24" pathLength="100"/></svg>'
	. '<svg class="shelfgrid-ps-nav-play__pause" viewBox="0 0 16 16" aria-hidden="true"><path d="M5.5 3.5A1.5 1.5 0 0 1 7 5v6a1.5 1.5 0 0 1-3 0V5a1.5 1.5 0 0 1 1.5-1.5m5 0A1.5 1.5 0 0 1 12 5v6a1.5 1.5 0 0 1-3 0V5a1.5 1.5 0 0 1 1.5-1.5"/></svg>'
	. '<svg class="shelfgrid-ps-nav-play__play" viewBox="0 0 16 16" aria-hidden="true"><path d="m11.596 8.697-6.363 3.692c-.54.313-1.233-.066-1.233-.697V4.308c0-.63.692-1.01 1.233-.696l6.363 3.692a.802.802 0 0 1 0 1.393"/></svg>'
	. '</button>';
?>
<div class="shelfgrid-ps-nav-arrows__inner shelfgrid-d-flex" data-shelfgrid-ps-arrows<?php echo $shelfgridps_target ? ' data-target="' . esc_attr( $shelfgridps_target ) . '"' : ''; ?>>
	<?php echo 'before' === $shelfgridps_play ? $shelfgridps_play_btn : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- static markup. ?>
	<button type="button" class="shelfgrid-ps-nav-arrow shelfgrid-d-inline-flex shelfgrid-ps-nav-arrow--prev" aria-label="<?php esc_attr_e( 'Previous slide', 'shelfgrid' ); ?>"><?php echo $shelfgridps_icon( $settings['prev_icon'], 'M15 5l-7 7 7 7' ); // phpcs:ignore WordPress.Security.EscapeOutput -- sanitised SVG. ?></button>
	<?php if ( 'yes' === $settings['divider'] ) : ?>
		<span class="shelfgrid-ps-nav-arrows__divider" aria-hidden="true"></span>
	<?php endif; ?>
	<button type="button" class="shelfgrid-ps-nav-arrow shelfgrid-d-inline-flex shelfgrid-ps-nav-arrow--next" aria-label="<?php esc_attr_e( 'Next slide', 'shelfgrid' ); ?>"><?php echo $shelfgridps_icon( $settings['next_icon'], 'M9 5l7 7-7 7' ); // phpcs:ignore WordPress.Security.EscapeOutput -- sanitised SVG. ?></button>
	<?php echo 'after' === $shelfgridps_play ? $shelfgridps_play_btn : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- static markup. ?>
</div>
