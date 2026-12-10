<?php
/**
 * Background video markup for a Group_Controls::BACKGROUND group whose type
 * is "video". Ported from shelfgrid-elementor-container. YouTube / Vimeo become a
 * muted autoplay iframe; anything else is a hosted <video>. Cover sizing is
 * pure CSS (container query units, see assets/frontend.css); assets/video.js
 * only starts iframes and honours an end time on a looping hosted file.
 *
 * Blocks print it from view.php, inside the element the group styles:
 *
 *     echo $block->get_background_video( 'box_background' );
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Video {

	const SCRIPT = 'shelfgrid-bc-video';

	/**
	 * @param string $url Video link.
	 * @return array [ 'provider' => youtube|vimeo|hosted|'', 'id' => string ]
	 */
	public static function parse( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return [ 'provider' => '', 'id' => '' ];
		}
		if ( preg_match( '~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m ) ) {
			return [ 'provider' => 'youtube', 'id' => $m[1] ];
		}
		if ( preg_match( '~vimeo\.com/(?:video/|channels/[^/]+/|groups/[^/]+/videos/)?(\d+)~', $url, $m ) ) {
			return [ 'provider' => 'vimeo', 'id' => $m[1] ];
		}
		return [ 'provider' => 'hosted', 'id' => '' ];
	}

	/**
	 * Embed URL for an iframe provider.
	 *
	 * @param array $video parse() result.
	 * @param array $o     [ start, end, loop, privacy ].
	 * @return string
	 */
	public static function embed_url( array $video, array $o ) {
		$start = max( 0, (int) $o['start'] );
		$end   = max( 0, (int) $o['end'] );
		if ( 'youtube' === $video['provider'] ) {
			$args = [
				'autoplay'       => 1,
				'mute'           => 1,
				'controls'       => 0,
				'playsinline'    => 1,
				'rel'            => 0,
				'modestbranding' => 1,
				'disablekb'      => 1,
				'iv_load_policy' => 3,
			];
			if ( $o['loop'] ) {
				$args['loop']     = 1;
				$args['playlist'] = $video['id']; // YouTube loops a single video only via playlist.
			}
			if ( $start ) {
				$args['start'] = $start;
			}
			if ( $end ) {
				$args['end'] = $end;
			}
			$host = $o['privacy'] ? 'https://www.youtube-nocookie.com' : 'https://www.youtube.com';
			return $host . '/embed/' . rawurlencode( $video['id'] ) . '?' . http_build_query( $args );
		}
		if ( 'vimeo' === $video['provider'] ) {
			$args = [
				'background' => 1,
				'autoplay'   => 1,
				'muted'      => 1,
				'loop'       => $o['loop'] ? 1 : 0,
				'dnt'        => $o['privacy'] ? 1 : 0,
			];
			return 'https://player.vimeo.com/video/' . rawurlencode( $video['id'] ) . '?' . http_build_query( $args ) . ( $start ? '#t=' . $start . 's' : '' );
		}
		return '';
	}

	/**
	 * Markup for a background group, or '' when it isn't a video background.
	 *
	 * @param array  $settings Prepared block settings.
	 * @param string $prefix   Background group name.
	 * @return string
	 */
	public static function from_settings( array $settings, $prefix ) {
		if ( 'video' !== ( $settings[ $prefix . '_background' ] ?? '' ) ) {
			return '';
		}
		$link = $settings[ $prefix . '_video_link' ] ?? '';
		if ( ! is_scalar( $link ) || '' === trim( (string) $link ) ) {
			return '';
		}
		$video = self::parse( $link );
		$o     = [
			'start'   => is_numeric( $settings[ $prefix . '_video_start' ] ?? '' ) ? (int) $settings[ $prefix . '_video_start' ] : 0,
			'end'     => is_numeric( $settings[ $prefix . '_video_end' ] ?? '' ) ? (int) $settings[ $prefix . '_video_end' ] : 0,
			'loop'    => 'yes' !== ( $settings[ $prefix . '_play_once' ] ?? '' ),
			'privacy' => 'yes' === ( $settings[ $prefix . '_privacy_mode' ] ?? '' ),
		];

		$classes = [ 'shelfgrid-bg-video', 'shelfgrid-bg-video--' . $video['provider'] ];
		if ( 'yes' !== ( $settings[ $prefix . '_play_on_mobile' ] ?? '' ) ) {
			$classes[] = 'shelfgrid-bg-video--no-mobile'; // the fallback image shows instead.
		}

		// The editor preview is server-rendered without video.js, so iframes get
		// their src directly there.
		$preview = Plugin::is_editor_preview();

		if ( 'hosted' === $video['provider'] ) {
			$src = esc_url( $link );
			if ( '' === $src ) {
				return '';
			}
			if ( $o['start'] || $o['end'] ) {
				$src .= '#t=' . $o['start'] . ( $o['end'] ? ',' . $o['end'] : '' );
			}
			$inner = '<video class="shelfgrid-bg-video__media" src="' . $src . '" autoplay muted playsinline' . ( $o['loop'] ? ' loop' : '' )
				. ' preload="metadata" aria-hidden="true" data-start="' . $o['start'] . '" data-end="' . $o['end'] . '"></video>';
		} else {
			// No src on the frontend: video.js sets it, so speed plugins that swap
			// YouTube/Vimeo iframes for click-to-play facades leave it alone.
			$embed = esc_url( self::embed_url( $video, $o ) );
			$inner = '<iframe class="shelfgrid-bg-video__media" ' . ( $preview ? 'src' : 'data-shelfgrid-video-src' ) . '="' . $embed . '" title="Background video" tabindex="-1" aria-hidden="true"'
				. ' allow="autoplay; encrypted-media; picture-in-picture" frameborder="0"></iframe>';
		}

		if ( ! $preview ) {
			wp_enqueue_script( self::SCRIPT );
		}

		return '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" aria-hidden="true">' . $inner . '</div>';
	}
}
