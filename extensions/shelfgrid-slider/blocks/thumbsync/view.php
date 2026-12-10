<?php
/**
 * Thumb Sync Slider markup (inside the wrapper printed by render_block()):
 *
 *   <div class="shelfgrid-pts shelfgrid-ps-navhost" data-shelfgrid-pts='{…}'>
 *     <div class="shelfgrid-pts__slide is-current" data-i="0">
 *       <div class="shelfgrid-pts__bg"></div>  {item block: any blocks}
 *     </div> …
 *     <ul class="shelfgrid-pts__thumbs shelfgrid-d-flex"><li><button class="shelfgrid-pts__thumb is-active"></button></li> …</ul>
 *   </div>
 *
 * @var array                             $settings
 * @var \SHELFGRID_PS\Blocks\Thumbsync_Block   $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgridps_items = $block->get_items();
if ( ! $shelfgridps_items ) {
	return;
}

wp_enqueue_script( \SHELFGRID_PS\Blocks\Thumbsync_Block::SCRIPT );
echo \SHELFGRID_PS\Renderer::js_flag(); // phpcs:ignore WordPress.Security.EscapeOutput -- static script.

$shelfgridps_n = count( $shelfgridps_items );
?>
<div class="shelfgrid-pts shelfgrid-ps-navhost" role="group" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Slider', 'shelfgrid' ); ?>" tabindex="0" data-shelfgrid-pts="<?php echo esc_attr( wp_json_encode( $block->get_runtime_options() ) ); ?>">
	<?php foreach ( $shelfgridps_items as $shelfgridps_i => $shelfgridps_item ) : ?>
		<div class="shelfgrid-pts__slide<?php echo 0 === $shelfgridps_i ? ' is-current' : ''; ?>" data-i="<?php echo (int) $shelfgridps_i; ?>" role="group" aria-roledescription="slide" aria-label="<?php echo esc_attr( ( $shelfgridps_i + 1 ) . ' / ' . $shelfgridps_n ); ?>"<?php echo 0 === $shelfgridps_i ? '' : ' aria-hidden="true"'; ?>>
			<div class="shelfgrid-pts__bg" aria-hidden="true" style="<?php echo \SHELFGRID_PS\Blocks\Thumbsync_Item_Block::bg_style( (array) $shelfgridps_item['settings'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>"></div>
			<?php echo $shelfgridps_item['content']; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered item block. ?>
		</div>
	<?php endforeach; ?>
	<?php if ( 'yes' === $settings['thumbs'] && $shelfgridps_n > 1 ) : ?>
		<ul class="shelfgrid-pts__thumbs shelfgrid-d-flex" aria-label="<?php esc_attr_e( 'Choose a slide', 'shelfgrid' ); ?>">
			<?php foreach ( $shelfgridps_items as $shelfgridps_i => $shelfgridps_item ) : ?>
				<li><button type="button" class="shelfgrid-pts__thumb<?php echo 0 === $shelfgridps_i ? ' is-active' : ''; ?>" data-i="<?php echo (int) $shelfgridps_i; ?>" aria-label="<?php echo esc_attr( wp_strip_all_tags( (string) ( $shelfgridps_item['settings']['title'] ?? '' ) ) ?: sprintf( /* translators: %d: slide number */ __( 'Slide %d', 'shelfgrid' ), $shelfgridps_i + 1 ) ); ?>"<?php echo 0 === $shelfgridps_i ? ' aria-current="true"' : ''; ?> style="<?php echo \SHELFGRID_PS\Blocks\Thumbsync_Item_Block::bg_style( (array) $shelfgridps_item['settings'], 'thumb' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>"></button></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
