<?php
/**
 * Renders a slider post anywhere (embed block, shortcode, PHP).
 *
 *     echo \SHELFGRID_PS\Renderer::render( 123 );
 *     [shelfgrid_slider id="123"]
 *
 * @package SHELFGRID_Prime_Slider
 */

namespace SHELFGRID_PS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Renderer {

	/** @var int[] Slider ids being rendered (guards a slider that embeds itself). */
	private static $stack = [];

	/** @var bool Whether the "JS is on" flag script was printed. */
	private static $flag_printed = false;

	public static function init() {
		add_shortcode( 'shelfgrid_slider', [ __CLASS__, 'shortcode' ] );
	}

	/**
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( [ 'id' => 0 ], $atts, 'shelfgrid_slider' );
		return self::render( (int) $atts['id'] );
	}

	/**
	 * Render the slider stored in a shelfgrid_slider post.
	 *
	 * @param int $slider_id Post id.
	 * @return string
	 */
	public static function render( $slider_id ) {
		$post = get_post( $slider_id );
		if ( ! $post || Post_Type::NAME !== $post->post_type ) {
			return '';
		}
		if ( 'publish' !== $post->post_status && ! current_user_can( 'edit_post', $post->ID ) ) {
			return '';
		}
		if ( in_array( $post->ID, self::$stack, true ) ) {
			return '';
		}

		self::$stack[] = $post->ID;
		$html          = '';
		foreach ( parse_blocks( $post->post_content ) as $parsed ) {
			if ( empty( $parsed['blockName'] ) ) {
				continue;
			}
			// postId context = the slider post, so its static CSS file is the one loaded.
			$block = new \WP_Block( $parsed, [ 'postId' => $post->ID, 'postType' => $post->post_type ] );
			$html .= $block->render();
		}
		array_pop( self::$stack );

		return $html;
	}

	/**
	 * Tiny inline script printed before the first slider: marks <html> so the
	 * stylesheet can hide layers until they animate, without a flash and
	 * without hiding anything when JavaScript is off.
	 *
	 * @return string
	 */
	public static function js_flag() {
		if ( self::$flag_printed || \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			return '';
		}
		self::$flag_printed = true;
		return '<script>document.documentElement.classList.add("shelfgrid-ps-js");</script>';
	}
}
