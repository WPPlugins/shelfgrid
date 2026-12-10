<?php
/**
 * Slider Pagination template. The list is filled by assets/slider.js; the
 * editor preview gets three sample items.
 *
 * @var array                             $settings
 * @var \SHELFGRID_PS\Blocks\Pagination_Block  $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

wp_enqueue_script( \SHELFGRID_PS\Plugin::FRONT_SCRIPT );

$shelfgridps_style  = in_array( $settings['style'], [ 'counter', 'dots', 'squares', 'circles', 'lines', 'numbers', 'fraction', 'fraction-bar', 'current', 'track', 'tabs', 'ring', 'progress', 'pill' ], true ) ? $settings['style'] : 'counter';
$shelfgridps_target = sanitize_html_class( trim( str_replace( '.', '', (string) $settings['target'] ) ) );
?>
<ul class="shelfgrid-ps-nav-pag__list shelfgrid-d-flex" data-shelfgrid-ps-pagination="<?php echo esc_attr( $shelfgridps_style ); ?>"<?php echo $shelfgridps_target ? ' data-target="' . esc_attr( $shelfgridps_target ) . '"' : ''; ?><?php echo 'yes' === ( $settings['pad'] ?? 'yes' ) ? '' : ' data-pad="0"'; ?> aria-label="<?php esc_attr_e( 'Select a slide to show', 'shelfgrid' ); ?>">
	<?php if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) : ?>
		<?php if ( 'fraction' === $shelfgridps_style ) : ?>
			<li class="shelfgrid-ps-nav-pag__fraction shelfgrid-d-inline-flex"><span class="shelfgrid-ps-nav-pag__cur">01</span><span class="shelfgrid-ps-nav-pag__sep">/</span><span class="shelfgrid-ps-nav-pag__total">03</span></li>
		<?php elseif ( 'fraction-bar' === $shelfgridps_style ) : ?>
			<li class="shelfgrid-ps-nav-pag__fbar shelfgrid-d-grid" style="--shelfgrid-ps-np-n:3"><span class="shelfgrid-ps-nav-pag__cur">01</span><span class="shelfgrid-ps-nav-pag__bar"><span class="shelfgrid-ps-nav-pag__fill"></span></span><span class="shelfgrid-ps-nav-pag__total">03</span></li>
		<?php elseif ( 'counter' === $shelfgridps_style ) : ?>
			<li class="shelfgrid-ps-nav-pag__counter shelfgrid-d-inline-flex"><span class="shelfgrid-ps-nav-pag__stack"><span class="shelfgrid-ps-nav-pag__digit shelfgrid-ps-nav-pag__num is-active">01</span></span><span class="shelfgrid-ps-nav-pag__line"></span><span class="shelfgrid-ps-nav-pag__total shelfgrid-ps-nav-pag__num">03</span></li>
		<?php elseif ( 'current' === $shelfgridps_style ) : ?>
			<li class="shelfgrid-ps-nav-pag__fraction shelfgrid-d-inline-flex"><span class="shelfgrid-ps-nav-pag__line"></span><span class="shelfgrid-ps-nav-pag__cur">01</span></li>
		<?php else : ?>
			<?php for ( $shelfgridps_i = 1; $shelfgridps_i <= 3; $shelfgridps_i++ ) : ?>
				<li><button type="button" class="shelfgrid-ps-nav-pag__item<?php echo 1 === $shelfgridps_i ? ' is-active' : ''; ?>"><?php echo 'numbers' === $shelfgridps_style ? '<span class="shelfgrid-ps-nav-pag__num">0' . (int) $shelfgridps_i . '</span>' : ''; ?></button></li>
			<?php endfor; ?>
		<?php endif; ?>
	<?php endif; ?>
</ul>
