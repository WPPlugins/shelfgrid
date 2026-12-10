<?php
/**
 * Background slideshow markup for a Group_Controls::BACKGROUND group whose
 * type is "slideshow". A port of Elementor's background slideshow (Swiper,
 * built in JS) to server-rendered Splide markup: the first image is inline so
 * it paints with the page, the others carry data-shelfgrid-bg and assets/slideshow.js
 * loads them (just before each slides in when Lazyload is on, otherwise once
 * the slideshow is mounted). One image, or the editor preview, prints a still
 * image and loads no script.
 *
 * Blocks print it from view.php, inside the element the group styles:
 *
 *     echo $block->get_background_slideshow( 'background' );
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Slideshow {

	const SCRIPT = 'shelfgrid-bc-slideshow';

	/**
	 * @param array  $settings Prepared block settings.
	 * @param string $prefix   Background group name.
	 * @return string
	 */
	public static function from_settings( array $settings, $prefix ) {
		if ( 'slideshow' !== ( $settings[ $prefix . '_background' ] ?? '' ) ) {
			return '';
		}

		$urls = [];
		foreach ( (array) ( $settings[ $prefix . '_slideshow_gallery' ] ?? [] ) as $image ) {
			$url = is_array( $image ) ? esc_url( (string) ( $image['url'] ?? '' ) ) : '';
			if ( '' !== $url ) {
				$urls[] = $url;
			}
		}
		if ( ! $urls ) {
			return '';
		}

		$transition = (string) ( $settings[ $prefix . '_slideshow_slide_transition' ] ?? 'fade' );
		if ( ! in_array( $transition, [ 'fade', 'slide_right', 'slide_left', 'slide_up', 'slide_down' ], true ) ) {
			$transition = 'fade';
		}
		$loop      = 'yes' === ( $settings[ $prefix . '_slideshow_loop' ] ?? 'yes' );
		$ken_burns = 'yes' === ( $settings[ $prefix . '_slideshow_ken_burns' ] ?? '' )
			? ( 'out' === ( $settings[ $prefix . '_slideshow_ken_burns_zoom_direction' ] ?? 'in' ) ? 'out' : 'in' )
			: '';

		$count   = count( $urls );
		$animate = $count > 1 && ! Plugin::is_editor_preview();
		// Slide Down plays backwards (Elementor: vertical + reverse autoplay). Without
		// the loop it starts on the last image so it has somewhere to go.
		$reverse = 'slide_down' === $transition;
		$start   = $animate && $reverse && ! $loop ? $count - 1 : 0;

		$image_class = 'shelfgrid-bg-slideshow__image' . ( $ken_burns ? ' shelfgrid-ken-burns shelfgrid-ken-burns--' . $ken_burns : '' );
		$slides      = '';
		foreach ( $urls as $i => $url ) {
			if ( ! $animate && $i !== $start ) {
				continue;
			}
			$bg      = $i === $start
				? ' style="background-image: url(&quot;' . $url . '&quot;);"'
				: ' data-shelfgrid-bg="' . $url . '"';
			$slides .= '<div class="splide__slide' . ( $i === $start ? ' is-active' : '' ) . '"><div class="' . $image_class . '"' . $bg . '></div></div>';
		}

		$mode    = 'fade' === $transition ? 'fade' : ( in_array( $transition, [ 'slide_up', 'slide_down' ], true ) ? 'ttb' : 'slide' );
		$classes = 'shelfgrid-bg-slideshow shelfgrid-bg-slideshow--' . $mode . ( $animate ? ' splide' : '' );
		$attrs   = '';
		if ( $animate ) {
			$options = [
				'mode'     => $mode,
				'loop'     => $loop,
				'reverse'  => $reverse,
				'start'    => $start,
				'interval' => max( 0, (int) ( $settings[ $prefix . '_slideshow_slide_duration' ] ?? 5000 ) ),
				'speed'    => max( 0, (int) ( $settings[ $prefix . '_slideshow_transition_duration' ] ?? 500 ) ),
				'lazy'     => 'yes' === ( $settings[ $prefix . '_slideshow_lazyload' ] ?? '' ),
				'kenBurns' => $ken_burns,
			];
			$attrs = ' data-shelfgrid-slideshow="' . esc_attr( wp_json_encode( $options ) ) . '"';
			// Elementor slides right-to-left for every transition but Slide Left.
			if ( 'slide_right' === $transition ) {
				$attrs .= ' dir="rtl"';
			}
			wp_enqueue_script( self::SCRIPT );
		}

		return '<div class="' . $classes . '" aria-hidden="true"' . $attrs . '><div class="splide__track"><div class="splide__list">' . $slides . '</div></div></div>';
	}
}
