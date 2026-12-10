<?php
/**
 * Slider Title Track template. The titles are filled in by assets/slider.js
 * from the slider's slides; the editor preview shows samples.
 *
 * @var array                          $settings
 * @var \SHELFGRID_PS\Blocks\Titles_Block   $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

wp_enqueue_script( \SHELFGRID_PS\Plugin::FRONT_SCRIPT );

$shelfgridps_target = sanitize_html_class( trim( str_replace( '.', '', (string) $settings['target'] ) ) );
$shelfgridps_hl     = in_array( $settings['highlight'], [ 'first', 'last', 'none' ], true ) ? $settings['highlight'] : 'first';
?>
<div class="shelfgrid-ps-tt" data-shelfgrid-ps-titles="<?php echo esc_attr( $shelfgridps_hl ); ?>"<?php echo $shelfgridps_target ? ' data-target="' . esc_attr( $shelfgridps_target ) . '"' : ''; ?>>
	<div class="shelfgrid-ps-tt__track shelfgrid-d-flex">
		<?php if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) : ?>
			<?php foreach ( [ [ 'Lady', 'Blossom' ], [ 'Morning', 'Yoga' ], [ 'Female', 'Yoga' ] ] as $shelfgridps_i => $shelfgridps_t ) : ?>
				<span class="shelfgrid-ps-tt__item<?php echo 1 === $shelfgridps_i ? ' is-active' : ''; ?>"><span class="shelfgrid-ps-tt__title"><span class="shelfgrid-ps-tt__hl"><?php echo esc_html( $shelfgridps_t[0] ); ?></span> <?php echo esc_html( $shelfgridps_t[1] ); ?></span></span>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>
</div>
