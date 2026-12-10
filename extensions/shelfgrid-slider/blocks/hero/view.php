<?php
/**
 * Hero Grow Slider markup (inside the wrapper printed by render_block()):
 *
 *   <div class="shelfgrid-phs" data-shelfgrid-phs='{…}'>
 *     <div class="shelfgrid-phs__stage">
 *       <div class="shelfgrid-phs__item is-current">{item block: image + any blocks}</div> …
 *     </div>
 *     <div class="shelfgrid-phs__rail shelfgrid-d-flex">
 *       <button class="shelfgrid-phs__next shelfgrid-d-inline-flex">→</button>
 *       <div class="shelfgrid-phs__thumbs"><button class="shelfgrid-phs__thumb" data-i="1">img</button> …</div>
 *     </div>
 *   </div>
 *
 * @var array                       $settings
 * @var \SHELFGRID_PS\Blocks\Hero_Block  $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgridps_items = $block->get_items();
if ( ! $shelfgridps_items ) {
	return;
}

wp_enqueue_script( \SHELFGRID_PS\Blocks\Hero_Block::SCRIPT );
echo \SHELFGRID_PS\Renderer::js_flag(); // phpcs:ignore WordPress.Security.EscapeOutput -- static script.

$shelfgridps_n = count( $shelfgridps_items );
?>
<div class="shelfgrid-phs" role="group" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Slider', 'shelfgrid' ); ?>" data-shelfgrid-phs="<?php echo esc_attr( wp_json_encode( $block->get_runtime_options() ) ); ?>">
	<div class="shelfgrid-phs__stage" aria-live="polite">
		<?php foreach ( $shelfgridps_items as $shelfgridps_i => $shelfgridps_item ) : ?>
			<div class="shelfgrid-phs__item<?php echo 0 === $shelfgridps_i ? ' is-current' : ''; ?>" data-i="<?php echo (int) $shelfgridps_i; ?>" role="group" aria-roledescription="slide" aria-label="<?php echo esc_attr( ( $shelfgridps_i + 1 ) . ' / ' . $shelfgridps_n ); ?>"<?php echo 0 === $shelfgridps_i ? '' : ' aria-hidden="true"'; ?>>
				<?php echo $shelfgridps_item['content']; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered item block. ?>
			</div>
		<?php endforeach; ?>
	</div>
	<?php if ( 'yes' === $settings['thumbs'] || 'yes' === $settings['next'] ) : ?>
		<div class="shelfgrid-phs__rail shelfgrid-d-flex">
			<?php if ( 'yes' === $settings['next'] ) : ?>
				<button type="button" class="shelfgrid-phs__next shelfgrid-d-inline-flex" aria-label="<?php esc_attr_e( 'Next slide', 'shelfgrid' ); ?>"><?php echo $block->get_next_icon(); // phpcs:ignore WordPress.Security.EscapeOutput -- sanitised SVG. ?></button>
			<?php endif; ?>
			<?php if ( 'yes' === $settings['thumbs'] ) : ?>
				<div class="shelfgrid-phs__thumbs">
					<?php foreach ( $shelfgridps_items as $shelfgridps_i => $shelfgridps_item ) : ?>
						<button type="button" class="shelfgrid-phs__thumb" data-i="<?php echo (int) $shelfgridps_i; ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: item title */ __( 'Show %s', 'shelfgrid' ), wp_strip_all_tags( (string) ( $shelfgridps_item['settings']['title'] ?? '' ) ) ) ); ?>">
							<?php echo \SHELFGRID_PS\Blocks\Hero_Item_Block::thumb_html( (array) $shelfgridps_item['settings'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
						</button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
