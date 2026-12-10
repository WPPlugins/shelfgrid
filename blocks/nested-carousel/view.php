<?php
/**
 * Source website: none recorded (modelled on Elementor's nested Carousel, no reference site)
 *
 * Carousel template: every slide (a rendered shelfgrid/nested-item with its blocks)
 * goes into a Splide slide (a <div>: Splide's tabpanel/group roles are not allowed on <li>). assets/js/frontend.js mounts it from data-splide;
 * Splide adds the arrows and the pagination.
 *
 * @var array                                         $settings
 * @var \SHELFGRID\Blocks\Nested_Carousel_Block   $block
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

// The timer ring only makes sense with autoplay and dots; frontend.js looks for the class.
$shelfgrid_timer = 'yes' === ( $settings['autoplay'] ?? '' ) && 'yes' === ( $settings['pagination'] ?? '' ) && 'yes' === ( $settings['dots_timer'] ?? 'yes' );
// Bars pagination: frontend.js passes these on to Splide's pagination list, which carousel.css styles.
$shelfgrid_bars    = 'bars' === ( $settings['pagination_style'] ?? 'dots' );
// shelfgrid-ps-navhost: Slider Arrows / Slider Pagination blocks (Prime Slider extension) can drive it (frontend.js sets __shelfgridSplide).
$shelfgrid_classes = 'splide shelfgrid-nested-carousel__splide shelfgrid-ps-navhost';
$shelfgrid_classes .= $shelfgrid_timer ? ' shelfgrid-nested-carousel__splide--timer' : '';
$shelfgrid_classes .= $shelfgrid_bars ? ' shelfgrid-nested-carousel__splide--bars' : '';
$shelfgrid_classes .= $shelfgrid_bars && 'yes' === ( $settings['bars_stretch'] ?? '' ) ? ' shelfgrid-nested-carousel__splide--bars-stretch' : '';
?>
<div class="<?php echo esc_attr( $shelfgrid_classes ); ?>" role="group" aria-label="<?php esc_attr_e( 'Carousel', 'shelfgrid' ); ?>" data-splide="<?php echo esc_attr( wp_json_encode( $block->get_splide_options( $settings ) ) ); ?>">
	<div class="splide__track">
		<div class="splide__list">
			<?php foreach ( $shelfgrid_items as $shelfgrid_item ) : ?>
				<div class="splide__slide shelfgrid-nested-carousel__slide shelfgrid-d-flex" aria-label="<?php echo esc_attr( wp_strip_all_tags( (string) ( $shelfgrid_item['settings']['title'] ?? '' ) ) ); ?>"><?php echo $shelfgrid_item['content']; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered nested-item block. ?></div>
			<?php endforeach; ?>
		</div>
	</div>
</div>
