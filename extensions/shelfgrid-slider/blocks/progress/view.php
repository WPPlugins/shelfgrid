<?php
/**
 * Slider Progress Tabs template. The tabs are built by assets/slider.js
 * (pagination style "progress"); the editor preview gets three samples.
 *
 * @var array                            $settings
 * @var \SHELFGRID_PS\Blocks\Progress_Block   $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

wp_enqueue_script( \SHELFGRID_PS\Plugin::FRONT_SCRIPT );

$shelfgridps_target = sanitize_html_class( trim( str_replace( '.', '', (string) ( $settings['target'] ?? '' ) ) ) );
$shelfgridps_time   = max( 0, (int) ( $settings['ring_time'] ?? 0 ) );
$shelfgridps_ring   = '<svg class="shelfgrid-pspt__ring" viewBox="-3 -3 30 30" aria-hidden="true"><circle r="14" cx="12" cy="12"/><circle r="14" cx="12" cy="12"/></svg>';
?>
<ul class="shelfgrid-ps-nav-pag__list shelfgrid-d-flex shelfgrid-pspt__list" data-shelfgrid-ps-pagination="progress"<?php echo $shelfgridps_target ? ' data-target="' . esc_attr( $shelfgridps_target ) . '"' : ''; ?><?php echo $shelfgridps_time ? ' data-ring="' . esc_attr( $shelfgridps_time ) . '"' : ''; ?> aria-label="<?php esc_attr_e( 'Select a slide to show', 'shelfgrid' ); ?>">
	<?php if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) : ?>
		<?php foreach ( [ 'Slide one', 'Slide two', 'Slide three' ] as $shelfgridps_i => $shelfgridps_lab ) : ?>
			<li><button type="button" class="shelfgrid-ps-nav-pag__item shelfgrid-pspt__tab<?php echo 0 === $shelfgridps_i ? ' is-active' : ''; ?>"><?php echo $shelfgridps_ring; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?><span class="shelfgrid-pspt__label"><?php echo esc_html( $shelfgridps_lab ); ?></span></button></li>
		<?php endforeach; ?>
	<?php endif; ?>
</ul>
