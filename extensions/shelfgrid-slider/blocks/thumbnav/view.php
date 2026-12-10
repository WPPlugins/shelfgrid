<?php
/**
 * Slider Thumb Nav template. Numbers and the thumbnail are filled by
 * assets/slider.js from the slider; the editor preview shows samples.
 *
 * @var array                            $settings
 * @var \SHELFGRID_PS\Blocks\Thumbnav_Block   $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

wp_enqueue_script( \SHELFGRID_PS\Plugin::FRONT_SCRIPT );

$shelfgridps_target = sanitize_html_class( trim( str_replace( '.', '', (string) $settings['target'] ) ) );
$shelfgridps_icon   = function ( $value, $fallback ) use ( $block ) {
	$html = is_array( $value ) ? $block->get_icon_html( $value ) : '';
	return '' !== $html ? $html : '<svg class="shelfgrid-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="' . $fallback . '"/></svg>';
};
?>
<div class="shelfgrid-ps-tn shelfgrid-d-flex" data-shelfgrid-ps-thumbnav="<?php echo esc_attr( 'current' === $settings['thumb_of'] ? 'current' : 'next' ); ?>"<?php echo $shelfgridps_target ? ' data-target="' . esc_attr( $shelfgridps_target ) . '"' : ''; ?>>
	<?php if ( 'yes' === $settings['show_counter'] || 'yes' === $settings['show_thumb'] ) : ?>
		<div class="shelfgrid-ps-tn__media shelfgrid-d-flex">
			<?php if ( 'yes' === $settings['show_counter'] ) : ?>
				<div class="shelfgrid-ps-tn__counter shelfgrid-d-inline-flex" aria-hidden="true"><span class="shelfgrid-ps-tn__cur shelfgrid-d-inline-block">01</span><span class="shelfgrid-ps-tn__total">03</span></div>
			<?php endif; ?>
			<?php if ( 'yes' === $settings['show_thumb'] ) : ?>
				<button type="button" class="shelfgrid-ps-tn__thumb" aria-label="<?php esc_attr_e( 'Next slide', 'shelfgrid' ); ?>">
					<?php if ( 'yes' === $settings['show_big'] ) : ?>
						<span class="shelfgrid-ps-tn__big" aria-hidden="true">02</span>
					<?php endif; ?>
					<span class="shelfgrid-ps-tn__img"></span>
				</button>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<?php if ( 'yes' === $settings['show_arrows'] ) : ?>
		<div class="shelfgrid-ps-tn__arrows shelfgrid-d-flex">
			<button type="button" class="shelfgrid-ps-tn__arrow shelfgrid-d-flex shelfgrid-ps-tn__arrow--prev" aria-label="<?php esc_attr_e( 'Previous slide', 'shelfgrid' ); ?>"><?php echo $shelfgridps_icon( $settings['prev_icon'], 'M15 5l-7 7 7 7' ); // phpcs:ignore WordPress.Security.EscapeOutput -- sanitised SVG. ?></button>
			<button type="button" class="shelfgrid-ps-tn__arrow shelfgrid-d-flex shelfgrid-ps-tn__arrow--next" aria-label="<?php esc_attr_e( 'Next slide', 'shelfgrid' ); ?>"><?php echo $shelfgridps_icon( $settings['next_icon'], 'M9 5l7 7-7 7' ); // phpcs:ignore WordPress.Security.EscapeOutput -- sanitised SVG. ?></button>
		</div>
	<?php endif; ?>
</div>
