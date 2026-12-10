<?php
/**
 * Vertical Parallax Slider markup:
 *
 *   <div class="shelfgrid-pvs shelfgrid-ps-navhost" data-shelfgrid-pvs='{…}'>
 *     <div class="shelfgrid-pvs__stage"><div class="shelfgrid-pvs__slide is-active"><div class="shelfgrid-pvs__img"></div></div> …</div>
 *     <div class="shelfgrid-pvs__titles">
 *       <div class="shelfgrid-pvs__col shelfgrid-pvs__col--stroke"><div class="shelfgrid-pvs__list">rows…</div></div>
 *       <div class="shelfgrid-pvs__col shelfgrid-pvs__col--solid"><div class="shelfgrid-pvs__list">rows…</div></div>
 *     </div>
 *     <div class="shelfgrid-pvs__subs shelfgrid-d-grid">…</div>  <div class="shelfgrid-pvs__arrows shelfgrid-d-flex">…</div>
 *   </div>
 *
 * @var array                            $settings
 * @var \SHELFGRID_PS\Blocks\Vertical_Block   $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgridps_items = $block->get_items();
if ( ! $shelfgridps_items ) {
	return;
}

wp_enqueue_script( \SHELFGRID_PS\Blocks\Vertical_Block::SCRIPT );
$shelfgridps_nums = 'yes' === $settings['numbers'];
$shelfgridps_n    = count( $shelfgridps_items );

$shelfgridps_rows = function ( $solid ) use ( $shelfgridps_items, $shelfgridps_nums ) {
	$html = '';
	foreach ( $shelfgridps_items as $i => $it ) {
		$has_link = $solid && ! empty( $it['link']['url'] );
		$tag      = $has_link ? 'a' : 'div';
		$attrs    = $has_link ? ' href="' . esc_url( $it['link']['url'] ) . '"' . ( ! empty( $it['link']['is_external'] ) ? ' target="_blank" rel="noopener"' : '' ) : '';
		$html    .= '<' . $tag . ' class="shelfgrid-pvs__row shelfgrid-d-flex' . ( 0 === $i ? ' is-active' : '' ) . '" data-i="' . (int) $i . '"' . $attrs . ( $solid ? '' : ' aria-hidden="true"' ) . '>'
			. '<span class="shelfgrid-pvs__title">' . esc_html( $it['title'] )
			. ( $shelfgridps_nums ? '<sup class="shelfgrid-pvs__num">' . esc_html( $it['num'] ) . '</sup>' : '' )
			. '</span></' . $tag . '>';
	}
	return $html;
};
?>
<div class="shelfgrid-pvs shelfgrid-ps-navhost" role="group" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Showcase', 'shelfgrid' ); ?>" tabindex="0" data-shelfgrid-pvs="<?php echo esc_attr( wp_json_encode( $block->get_runtime_options() ) ); ?>" style="--shelfgrid-pvs-n: <?php echo (int) $shelfgridps_n; ?>;">
	<div class="shelfgrid-pvs__tilt">
		<div class="shelfgrid-pvs__stage" aria-hidden="true">
			<?php foreach ( $shelfgridps_items as $shelfgridps_i => $shelfgridps_it ) : ?>
				<div class="shelfgrid-pvs__slide<?php echo 0 === $shelfgridps_i ? ' is-active' : ''; ?>" data-i="<?php echo (int) $shelfgridps_i; ?>">
					<div class="shelfgrid-pvs__img" style="background-image: <?php echo esc_attr( $shelfgridps_it['bg'] ); ?>;"></div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
	<div class="shelfgrid-pvs__titles">
		<div class="shelfgrid-pvs__col shelfgrid-pvs__col--stroke" aria-hidden="true"><div class="shelfgrid-pvs__list"><?php echo $shelfgridps_rows( false ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></div></div>
		<div class="shelfgrid-pvs__col shelfgrid-pvs__col--solid" aria-live="polite"><div class="shelfgrid-pvs__list"><?php echo $shelfgridps_rows( true ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></div></div>
	</div>
	<div class="shelfgrid-pvs__subs shelfgrid-d-grid">
		<?php foreach ( $shelfgridps_items as $shelfgridps_i => $shelfgridps_it ) : ?>
			<span class="shelfgrid-pvs__sub<?php echo 0 === $shelfgridps_i ? ' is-active' : ''; ?>"><?php echo esc_html( $shelfgridps_it['subtitle'] ); ?></span>
		<?php endforeach; ?>
	</div>
	<?php if ( 'yes' === $settings['arrows'] && $shelfgridps_n > 1 ) : ?>
		<div class="shelfgrid-pvs__arrows shelfgrid-d-flex">
			<button type="button" class="shelfgrid-pvs__arrow shelfgrid-d-grid shelfgrid-pvs__arrow--prev" aria-label="<?php esc_attr_e( 'Previous slide', 'shelfgrid' ); ?>"><?php echo $block->get_arrow_html( 'prev' ); // phpcs:ignore WordPress.Security.EscapeOutput -- sanitised SVG. ?></button>
			<button type="button" class="shelfgrid-pvs__arrow shelfgrid-d-grid shelfgrid-pvs__arrow--next" aria-label="<?php esc_attr_e( 'Next slide', 'shelfgrid' ); ?>"><?php echo $block->get_arrow_html( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput -- sanitised SVG. ?></button>
		</div>
	<?php endif; ?>
</div>
