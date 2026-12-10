<?php
/**
 * ShelfGrid Slider markup (inside the block wrapper printed by render_block()):
 *
 *   <div class="splide shelfgrid-ps-splide" data-splide='{…}' data-shelfgrid-ps='{…}'>
 *     <div class="splide__arrows">…</div>
 *     <div class="splide__track"><ul class="splide__list">
 *       <li class="splide__slide"> <div class="shelfgrid-prime-slide …">bg, overlay, layers</div> </li> …
 *     </ul></div>
 *     <div class="shelfgrid-ps-fraction shelfgrid-d-flex">…</div>  <div class="shelfgrid-ps-progress">…</div>
 *   </div>
 *
 * @var array                                $settings
 * @var \SHELFGRID_PS\Blocks\Slider_Block         $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgridps_items = $block->get_items();
if ( ! $shelfgridps_items ) {
	return;
}

wp_enqueue_script( \SHELFGRID_PS\Plugin::FRONT_SCRIPT );

$shelfgridps_opts  = $block->get_splide_options();
$shelfgridps_run   = $block->get_runtime_options();
$shelfgridps_count = count( $shelfgridps_items );
if ( $shelfgridps_count < 2 ) {
	$shelfgridps_opts['arrows']     = false;
	$shelfgridps_opts['pagination'] = false;
	$shelfgridps_opts['autoplay']   = false;
	$shelfgridps_opts['drag']       = false;
	$shelfgridps_run['progress']    = false;
	$shelfgridps_run['pagination']  = '';
}

echo \SHELFGRID_PS\Renderer::js_flag(); // phpcs:ignore WordPress.Security.EscapeOutput -- static script.
?>
<div class="splide shelfgrid-ps-splide" role="group" aria-roledescription="carousel" aria-label="<?php echo esc_attr( $block->get_settings( 'label' ) ?: 'Slider' ); ?>"
	data-splide="<?php echo esc_attr( wp_json_encode( $shelfgridps_opts ) ); ?>"
	data-shelfgrid-ps="<?php echo esc_attr( wp_json_encode( $shelfgridps_run ) ); ?>">
	<?php if ( $shelfgridps_opts['arrows'] ) : ?>
		<div class="splide__arrows shelfgrid-ps-arrows">
			<button type="button" class="splide__arrow splide__arrow--prev shelfgrid-ps-arrow"><?php echo $block->get_arrow_icon( 'prev' ); // phpcs:ignore WordPress.Security.EscapeOutput -- sanitised SVG. ?></button>
			<button type="button" class="splide__arrow splide__arrow--next shelfgrid-ps-arrow"><?php echo $block->get_arrow_icon( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput -- sanitised SVG. ?></button>
		</div>
	<?php endif; ?>
	<div class="splide__track">
		<ul class="splide__list">
			<?php foreach ( $shelfgridps_items as $shelfgridps_item ) : ?>
				<li class="splide__slide" data-title="<?php echo esc_attr( wp_strip_all_tags( (string) ( $shelfgridps_item['settings']['title'] ?? '' ) ) ); ?>">
					<?php echo $shelfgridps_item['content']; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered slide block. ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php if ( ! empty( $shelfgridps_run['effect'] ) && 'frame' === $shelfgridps_run['effect']['type'] ) : ?>
		<div class="shelfgrid-ps-frame" aria-hidden="true"></div>
	<?php endif; ?>
	<?php if ( 'fraction' === $shelfgridps_run['pagination'] ) : ?>
		<div class="shelfgrid-ps-fraction shelfgrid-d-flex" aria-hidden="true"><span class="shelfgrid-ps-fraction__current">01</span><span class="shelfgrid-ps-fraction__sep">/</span><span class="shelfgrid-ps-fraction__total"><?php echo esc_html( str_pad( (string) $shelfgridps_count, 2, '0', STR_PAD_LEFT ) ); ?></span></div>
	<?php endif; ?>
	<?php if ( $shelfgridps_run['progress'] ) : ?>
		<div class="shelfgrid-ps-progress" aria-hidden="true"><div class="shelfgrid-ps-progress__bar"></div></div>
	<?php endif; ?>
</div>
