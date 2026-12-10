<?php
/**
 * Split Scroll Slider markup (inside the wrapper printed by render_block()):
 *
 *   <div class="shelfgrid-psp shelfgrid-d-flex shelfgrid-ps-navhost" data-shelfgrid-psp='{…}'>
 *     <div class="splide shelfgrid-psp__col shelfgrid-psp__col--content"> … <li class="splide__slide">{item block}</li> … </div>
 *     <div class="splide shelfgrid-psp__col shelfgrid-psp__col--media"> … <li class="splide__slide"><div class="shelfgrid-psp__img"></div></li> … </div>
 *   </div>
 *
 * With Opposite Directions on, the image track lists the items last-to-first
 * and starts at its end, so it travels down while the content travels up.
 *
 * @var array                         $settings
 * @var \SHELFGRID_PS\Blocks\Split_Block   $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgridps_items = $block->get_items();
if ( ! $shelfgridps_items ) {
	return;
}

wp_enqueue_script( \SHELFGRID_PS\Blocks\Split_Block::SCRIPT );
echo \SHELFGRID_PS\Renderer::js_flag(); // phpcs:ignore WordPress.Security.EscapeOutput -- static script.

$shelfgridps_n     = count( $shelfgridps_items );
$shelfgridps_opts  = $block->get_runtime_options();
$shelfgridps_media = $shelfgridps_opts['opposite'] ? array_reverse( $shelfgridps_items, true ) : $shelfgridps_items;
?>
<div class="shelfgrid-psp shelfgrid-d-flex shelfgrid-ps-navhost" role="group" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Slider', 'shelfgrid' ); ?>" data-shelfgrid-psp="<?php echo esc_attr( wp_json_encode( $shelfgridps_opts ) ); ?>">
	<div class="splide shelfgrid-psp__col shelfgrid-psp__col--content" aria-label="<?php esc_attr_e( 'Slides', 'shelfgrid' ); ?>">
		<div class="splide__track">
			<ul class="splide__list">
				<?php foreach ( $shelfgridps_items as $shelfgridps_i => $shelfgridps_item ) : ?>
					<li class="splide__slide" data-i="<?php echo (int) $shelfgridps_i; ?>">
						<?php echo $shelfgridps_item['content']; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered item block. ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
	<div class="splide shelfgrid-psp__col shelfgrid-psp__col--media<?php echo $shelfgridps_opts['opposite'] ? ' shelfgrid-psp__col--rev' : ''; ?>" aria-hidden="true">
		<div class="splide__track">
			<ul class="splide__list">
				<?php foreach ( $shelfgridps_media as $shelfgridps_i => $shelfgridps_item ) : ?>
					<li class="splide__slide" data-i="<?php echo (int) $shelfgridps_i; ?>">
						<?php
						$shelfgridps_link = (array) ( $shelfgridps_item['settings']['link'] ?? [] );
						$shelfgridps_href = ! empty( $shelfgridps_link['url'] ) ? $shelfgridps_link['url'] : '';
						?>
						<?php if ( $shelfgridps_href ) : ?>
							<a class="shelfgrid-psp__img" tabindex="-1" href="<?php echo esc_url( $shelfgridps_href ); ?>"<?php echo ! empty( $shelfgridps_link['is_external'] ) ? ' target="_blank" rel="noopener"' : ''; ?> style="<?php echo \SHELFGRID_PS\Blocks\Thumbsync_Item_Block::bg_style( (array) $shelfgridps_item['settings'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>"></a>
						<?php else : ?>
							<div class="shelfgrid-psp__img" style="<?php echo \SHELFGRID_PS\Blocks\Thumbsync_Item_Block::bg_style( (array) $shelfgridps_item['settings'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>"></div>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
</div>
