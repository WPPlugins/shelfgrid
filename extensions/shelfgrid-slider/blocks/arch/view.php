<?php
/**
 * Arch Slider markup (inside the wrapper printed by render_block()):
 *
 *   <div class="shelfgrid-pas" data-shelfgrid-pas='{…}'>
 *     <div class="shelfgrid-pas__arch">  image layers: .shelfgrid-pas__img > .shelfgrid-pas__img-inner  </div>
 *     <button class="shelfgrid-pas__pill shelfgrid-pas__pill--prev"> image layers + label </button>
 *     <button class="shelfgrid-pas__pill shelfgrid-pas__pill--next"> … </button>
 *     <div class="shelfgrid-pas__content"> .shelfgrid-pas__meta > {item block: any blocks} … </div>
 *   </div>
 *
 * @var array                       $settings
 * @var \SHELFGRID_PS\Blocks\Arch_Block  $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgridps_items = $block->get_items();
if ( ! $shelfgridps_items ) {
	return;
}

wp_enqueue_script( \SHELFGRID_PS\Blocks\Arch_Block::SCRIPT );
echo \SHELFGRID_PS\Renderer::js_flag(); // phpcs:ignore WordPress.Security.EscapeOutput -- static script.

$shelfgridps_n      = count( $shelfgridps_items );
$shelfgridps_layers = function ( $current ) use ( $shelfgridps_items ) {
	$out = '';
	foreach ( $shelfgridps_items as $i => $item ) {
		$out .= '<div class="shelfgrid-pas__img' . ( $i === $current ? ' is-current' : '' ) . '" data-i="' . (int) $i . '"><div class="shelfgrid-pas__img-inner" style="' . \SHELFGRID_PS\Blocks\Arch_Item_Block::image_style( (array) $item['settings'] ) . '"></div></div>';
	}
	return $out;
};
?>
<div class="shelfgrid-pas" role="group" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Slider', 'shelfgrid' ); ?>" data-shelfgrid-pas="<?php echo esc_attr( wp_json_encode( $block->get_runtime_options() ) ); ?>">
	<div class="shelfgrid-pas__arch" aria-hidden="true"><?php echo $shelfgridps_layers( 0 ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?></div>
	<?php if ( 'yes' === $settings['pills'] && $shelfgridps_n > 1 ) : ?>
		<button type="button" class="shelfgrid-pas__pill shelfgrid-pas__pill--prev" aria-label="<?php esc_attr_e( 'Previous slide', 'shelfgrid' ); ?>">
			<span class="shelfgrid-pas__pill-imgs" aria-hidden="true"><?php echo $shelfgridps_layers( $shelfgridps_n - 1 ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?></span>
			<span class="shelfgrid-pas__pill-label"><?php echo esc_html( $settings['prev_label'] ); ?></span>
		</button>
		<button type="button" class="shelfgrid-pas__pill shelfgrid-pas__pill--next" aria-label="<?php esc_attr_e( 'Next slide', 'shelfgrid' ); ?>">
			<span class="shelfgrid-pas__pill-imgs" aria-hidden="true"><?php echo $shelfgridps_layers( 1 ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?></span>
			<span class="shelfgrid-pas__pill-label"><?php echo esc_html( $settings['next_label'] ); ?></span>
		</button>
	<?php endif; ?>
	<div class="shelfgrid-pas__content" aria-live="polite">
		<?php foreach ( $shelfgridps_items as $shelfgridps_i => $shelfgridps_item ) : ?>
			<div class="shelfgrid-pas__meta<?php echo 0 === $shelfgridps_i ? ' is-current' : ''; ?>" data-i="<?php echo (int) $shelfgridps_i; ?>"<?php echo 0 === $shelfgridps_i ? '' : ' aria-hidden="true"'; ?>>
				<?php echo $shelfgridps_item['content']; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered item block. ?>
			</div>
		<?php endforeach; ?>
	</div>
</div>
