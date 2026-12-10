<?php
/**
 * Source website: https://demo2.wpopal.com/soxa/ (home, "soxa-imgbox" style-2 slider, node 489b72d)
 *
 *   <div class="splide shelfgrid-nested-carousel__splide shelfgrid-reveal__splide" data-splide data-reveal="hover">
 *     <div class="splide__track"><div class="splide__list">
 *       <div class="splide__slide shelfgrid-nested-carousel__slide shelfgrid-d-flex shelfgrid-reveal__slide">
 *         <div class="shelfgrid-reveal__media"><img></div>        photo of the active panel (Title Image)
 *         <div class="shelfgrid-nested-item"> the panel's blocks </div>
 *       </div> …
 *
 * assets/js/frontend.js mounts Splide (it is a Carousel); reveal-slider.js moves .is-active.
 *
 * @var array                                             $settings
 * @var \SHELFGRID\Blocks\Reveal_Slider_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_items = $block->get_items();
if ( ! $shelfgrid_items ) {
	return;
}

wp_enqueue_script( 'shelfgrid-general' );
wp_enqueue_script( 'shelfgrid-reveal-slider' );

$shelfgrid_mode    = in_array( $settings['active_mode'] ?? '', [ 'hover', 'first', 'none' ], true ) ? $settings['active_mode'] : 'hover';
$shelfgrid_push    = is_numeric( $settings['push_from'] ?? null ) ? max( 0, min( 12, (int) $settings['push_from'] ) ) : 3;
$shelfgrid_bars    = 'bars' === ( $settings['pagination_style'] ?? 'dots' );
$shelfgrid_classes = 'splide shelfgrid-nested-carousel__splide shelfgrid-reveal__splide';
$shelfgrid_classes .= 'yes' === ( $settings['autoplay'] ?? '' ) && 'yes' === ( $settings['pagination'] ?? '' ) && 'yes' === ( $settings['dots_timer'] ?? 'yes' ) ? ' shelfgrid-nested-carousel__splide--timer' : '';
$shelfgrid_classes .= $shelfgrid_bars ? ' shelfgrid-nested-carousel__splide--bars' : '';
$shelfgrid_classes .= $shelfgrid_bars && 'yes' === ( $settings['bars_stretch'] ?? '' ) ? ' shelfgrid-nested-carousel__splide--bars-stretch' : '';
?>
<div class="<?php echo esc_attr( $shelfgrid_classes ); ?>" role="group" aria-label="<?php esc_attr_e( 'Slider', 'shelfgrid' ); ?>" data-reveal="<?php echo esc_attr( $shelfgrid_mode ); ?>" data-push="<?php echo esc_attr( $shelfgrid_push ); ?>" data-splide="<?php echo esc_attr( wp_json_encode( $block->get_splide_options( $settings ) ) ); ?>">
	<div class="splide__track">
		<div class="splide__list">
			<?php
			foreach ( $shelfgrid_items as $shelfgrid_index => $shelfgrid_item ) :
				$shelfgrid_s     = $shelfgrid_item['settings'];
				$shelfgrid_title = wp_strip_all_tags( (string) ( $shelfgrid_s['title'] ?? '' ) );
				$shelfgrid_photo = $block->get_image_html( (array) ( $shelfgrid_s['title_image'] ?? [] ), 'large', [ 'class' => 'shelfgrid-reveal__img', 'alt' => '', 'loading' => 'lazy' ] );
				?>
				<div class="splide__slide shelfgrid-nested-carousel__slide shelfgrid-d-flex shelfgrid-reveal__slide<?php echo 0 === $shelfgrid_index && 'none' !== $shelfgrid_mode ? ' is-active' : ''; ?>" aria-label="<?php echo esc_attr( $shelfgrid_title ); ?>">
					<div class="shelfgrid-reveal__media" aria-hidden="true"><?php echo $shelfgrid_photo; // phpcs:ignore WordPress.Security.EscapeOutput -- wp_get_attachment_image(). ?></div>
					<?php echo $shelfgrid_item['content']; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered nested-item block. ?>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</div>
