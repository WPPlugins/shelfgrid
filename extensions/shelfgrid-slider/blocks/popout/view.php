<?php
/**
 * Pop-out Slider markup (inside the wrapper printed by render_block()):
 *
 *   <div class="shelfgrid-ppo shelfgrid-ps-navhost" data-shelfgrid-ppo='{…}'>
 *     <div class="shelfgrid-ppo__slide is-active" data-bg="…">
 *       <div class="shelfgrid-ppo__wrap"><div class="shelfgrid-ppo__back"></div></div>   ← slides across, blurred while active
 *       <div class="shelfgrid-ppo__inner shelfgrid-d-flex"> {item block} <button class="shelfgrid-ppo__next">next</button></div>  ← the frame
 *     </div> …
 *   </div>
 *
 * The frame is NOT inside the sliding wrap: it grows to full size (then it
 * looks exactly like the un-blurred backdrop), hides, and the backdrop slides
 * away. The new slide's backdrop slides in and its frame pops out over it.
 *
 * @var array                         $settings
 * @var \SHELFGRID_PS\Blocks\Popout_Block  $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgridps_items = $block->get_items();
if ( ! $shelfgridps_items ) {
	return;
}

wp_enqueue_script( \SHELFGRID_PS\Blocks\Popout_Block::SCRIPT );
echo \SHELFGRID_PS\Renderer::js_flag(); // phpcs:ignore WordPress.Security.EscapeOutput -- static script.

$shelfgridps_n    = count( $shelfgridps_items );
$shelfgridps_next = 'yes' === $settings['next'] && $shelfgridps_n > 1;
?>
<div class="shelfgrid-ppo shelfgrid-ps-navhost" role="group" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Slider', 'shelfgrid' ); ?>" tabindex="0" data-shelfgrid-ppo="<?php echo esc_attr( wp_json_encode( $block->get_runtime_options() ) ); ?>">
	<?php foreach ( $shelfgridps_items as $shelfgridps_i => $shelfgridps_item ) : ?>
		<?php $shelfgridps_bg = \SHELFGRID_PS\Blocks\Thumbsync_Item_Block::bg_style( (array) $shelfgridps_item['settings'] ); ?>
		<div class="shelfgrid-ppo__slide<?php echo 0 === $shelfgridps_i ? ' is-active' : ''; ?>" data-i="<?php echo (int) $shelfgridps_i; ?>" data-bg="<?php echo $shelfgridps_bg; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>" role="group" aria-roledescription="slide" aria-label="<?php echo esc_attr( ( $shelfgridps_i + 1 ) . ' / ' . $shelfgridps_n ); ?>"<?php echo 0 === $shelfgridps_i ? '' : ' aria-hidden="true"'; ?>>
			<div class="shelfgrid-ppo__wrap" aria-hidden="true"><div class="shelfgrid-ppo__back" style="<?php echo $shelfgridps_bg; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>"></div></div>
			<div class="shelfgrid-ppo__inner shelfgrid-d-flex" style="<?php echo $shelfgridps_bg; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>">
				<?php echo $shelfgridps_item['content']; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered item block. ?>
				<?php if ( $shelfgridps_next ) : ?>
					<button type="button" class="shelfgrid-ppo__next"<?php echo 0 === $shelfgridps_i ? '' : ' tabindex="-1"'; ?>><?php echo esc_html( $settings['next_text'] ?: __( 'next', 'shelfgrid' ) ); ?></button>
				<?php endif; ?>
			</div>
		</div>
	<?php endforeach; ?>
</div>
