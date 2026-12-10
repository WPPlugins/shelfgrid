<?php
/**
 * Font catalogue: every Google web font (assets/google-fonts.json, generated
 * from fonts.google.com/metadata/fonts) plus a few system stacks.
 *
 * JSON rows: [ family, category, "400,700", "100..900"? ]
 *   category: s = sans-serif, S = serif, d = display, h = handwriting, m = monospace
 *   4th item: variable wght axis range when the family is a variable font.
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fonts {

	/** @var array|null family => [ 'google' => bool, 'fallback' => string, 'weights' => int[], 'range' => string|null ] */
	private static $index = null;

	const FALLBACKS = [
		's' => 'sans-serif',
		'S' => 'serif',
		'd' => 'cursive',
		'h' => 'cursive',
		'm' => 'monospace',
	];

	/**
	 * System stacks offered before the Google list.
	 *
	 * @return array family => fallback
	 */
	public static function get_system_fonts() {
		return [
			'system-ui'       => 'sans-serif',
			'Arial'           => 'sans-serif',
			'Helvetica'       => 'sans-serif',
			'Georgia'         => 'serif',
			'Times New Roman' => 'serif',
			'Courier New'     => 'monospace',
		];
	}

	/**
	 * @return array family => meta
	 */
	public static function get_index() {
		if ( null !== self::$index ) {
			return self::$index;
		}
		self::$index = [];
		foreach ( self::get_system_fonts() as $family => $fallback ) {
			self::$index[ $family ] = [ 'google' => false, 'fallback' => $fallback, 'weights' => [ 400, 700 ], 'range' => null ];
		}
		$file = SHELFGRID_BC_PATH . 'assets/google-fonts.json';
		$rows = file_exists( $file ) ? json_decode( file_get_contents( $file ), true ) : []; // phpcs:ignore
		foreach ( (array) $rows as $row ) {
			self::$index[ $row[0] ] = [
				'google'   => true,
				'fallback' => self::FALLBACKS[ $row[1] ?? 's' ] ?? 'sans-serif',
				'weights'  => array_map( 'intval', array_filter( explode( ',', $row[2] ?? '400' ) ) ),
				'range'    => $row[3] ?? null,
			];
		}
		self::$index = apply_filters( 'shelfgrid_bc/fonts', self::$index );
		return self::$index;
	}

	/**
	 * Options for the editor / kit pickers.
	 *
	 * @return array[] [ 'value' => family, 'label' => family, 'g' => 1|0, 'w' => weights, 'r' => range ]
	 */
	public static function get_options() {
		$out = [];
		foreach ( self::get_index() as $family => $meta ) {
			$out[] = [
				'value' => $family,
				'label' => $family,
				'g'     => $meta['google'] ? 1 : 0,
				'w'     => $meta['weights'],
				'r'     => $meta['range'],
			];
		}
		return $out;
	}

	/**
	 * @param string $family Font family.
	 * @return bool
	 */
	public static function is_google( $family ) {
		$index = self::get_index();
		return ! empty( $index[ $family ]['google'] );
	}

	/**
	 * `"Open Sans", sans-serif` for a family name.
	 *
	 * @param string $family Font family.
	 * @return string
	 */
	public static function get_css_family( $family ) {
		$family = trim( (string) $family );
		if ( '' === $family ) {
			return '';
		}
		$index    = self::get_index();
		$fallback = $index[ $family ]['fallback'] ?? 'sans-serif';
		$quoted   = preg_match( '/[^a-zA-Z0-9-]/', $family ) ? '"' . $family . '"' : $family;
		return $quoted . ', ' . $fallback;
	}

	/**
	 * Google Fonts CSS2 URL loading the given families with every weight
	 * they ship (or the full variable range). Non-Google families are skipped.
	 *
	 * @param string[] $families Font families.
	 * @return string URL or '' when nothing to load.
	 */
	public static function get_import_url( array $families ) {
		$index = self::get_index();
		$parts = [];
		foreach ( array_unique( $families ) as $family ) {
			$meta = $index[ $family ] ?? null;
			if ( ! $meta || ! $meta['google'] ) {
				continue;
			}
			$spec = 'family=' . str_replace( ' ', '+', $family );
			if ( ! empty( $meta['range'] ) ) {
				$spec .= ':wght@' . $meta['range'];
			} elseif ( ! empty( $meta['weights'] ) ) {
				$spec .= ':wght@' . implode( ';', $meta['weights'] );
			}
			$parts[] = $spec;
		}
		if ( ! $parts ) {
			return '';
		}
		return 'https://fonts.googleapis.com/css2?' . implode( '&', $parts ) . '&display=swap';
	}

	/**
	 * Font CSS for a generated stylesheet (global.css / post-{id}.css, both in
	 * uploads/shelfgrid/).
	 *
	 * Google Fonts are hosted locally: the first time a family / weight set is
	 * needed, Google's CSS is fetched once (WOFF2), every font file is downloaded
	 * to uploads/shelfgrid/fonts/ and the @font-face rules are rewritten
	 * to those copies (relative URLs, so the CSS works on any domain). The result
	 * is cached, so page views never contact Google. If anything fails, or the
	 * `shelfgrid_bc/local_google_fonts` filter returns false, the Google @import is used.
	 *
	 * @param string[] $families Font families.
	 * @return string
	 */
	public static function get_import_css( array $families ) {
		$url = self::get_import_url( $families );
		if ( ! $url ) {
			return '';
		}
		if ( apply_filters( 'shelfgrid_bc/local_google_fonts', true ) ) {
			$local = self::get_local_css( $url );
			if ( '' !== $local ) {
				return $local;
			}
		}
		return '@import url("' . $url . '");';
	}

	const LOCAL_OPTION = 'shelfgrid_bc_local_fonts';
	const LOCAL_DIR    = 'fonts';

	/** @return array [ dir path, dir url ] of the local font folder (inside the generated-CSS folder). */
	public static function local_dir() {
		$up = wp_upload_dir( null, false );
		return [
			trailingslashit( $up['basedir'] ) . 'shelfgrid/' . self::LOCAL_DIR,
			trailingslashit( set_url_scheme( $up['baseurl'] ) ) . 'shelfgrid/' . self::LOCAL_DIR,
		];
	}

	/**
	 * Local @font-face CSS for a Google Fonts CSS2 URL ('' on failure).
	 *
	 * @param string $url fonts.googleapis.com/css2 URL.
	 * @return string
	 */
	public static function get_local_css( $url ) {
		$key   = md5( $url );
		$cache = (array) get_option( self::LOCAL_OPTION, [] );
		list( $dir ) = self::local_dir();

		// Cached and every file still on disk.
		if ( isset( $cache[ $key ]['css'], $cache[ $key ]['files'] ) ) {
			$ok = true;
			foreach ( $cache[ $key ]['files'] as $file ) {
				if ( ! file_exists( $dir . '/' . $file ) ) {
					$ok = false;
					break;
				}
			}
			if ( $ok ) {
				return $cache[ $key ]['css'];
			}
		}

		// A modern browser UA makes Google answer with WOFF2 (and unicode-range subsets).
		$res = wp_remote_get( $url, [ 'timeout' => 15, 'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36' ] );
		if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
			return '';
		}
		$css = (string) wp_remote_retrieve_body( $res );
		if ( ! preg_match_all( '#url\((https://fonts\.gstatic\.com/[^)]+)\)#', $css, $m ) ) {
			return '';
		}
		if ( ! wp_mkdir_p( $dir ) ) {
			return '';
		}

		$files = [];
		foreach ( array_unique( $m[1] ) as $remote ) {
			// Keep the family folder + file name Google uses, e.g. s/manrope/v20/xn7gYH….woff2 -> manrope-v20-xn7gYH….woff2.
			$path = (string) wp_parse_url( $remote, PHP_URL_PATH );
			$name = sanitize_file_name( trim( str_replace( [ '/s/', '/' ], [ '', '-' ], $path ), '-' ) );
			if ( ! file_exists( $dir . '/' . $name ) ) {
				$file = wp_remote_get( $remote, [ 'timeout' => 20 ] );
				if ( is_wp_error( $file ) || 200 !== wp_remote_retrieve_response_code( $file ) || '' === wp_remote_retrieve_body( $file ) ) {
					return '';
				}
				if ( false === file_put_contents( $dir . '/' . $name, wp_remote_retrieve_body( $file ) ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
					return '';
				}
			}
			$files[] = $name;
			// Relative to the generated CSS files, which sit one level up.
			$css = str_replace( $remote, self::LOCAL_DIR . '/' . $name, $css );
		}

		$css            = '/* Google Fonts, hosted locally (' . esc_url_raw( $url ) . ") */\n" . trim( $css );
		$cache[ $key ]  = [ 'css' => $css, 'files' => $files, 'url' => $url, 'time' => time() ];
		update_option( self::LOCAL_OPTION, $cache, false );
		return $css;
	}

	/**
	 * URLs of the locally hosted Latin font files for these families, for
	 * <link rel="preload"> (the subset nearly every page needs first).
	 *
	 * @param string[] $families Font families.
	 * @return string[]
	 */
	public static function get_preload_urls( array $families ) {
		$url = self::get_import_url( $families );
		if ( ! $url ) {
			return [];
		}
		$cache = (array) get_option( self::LOCAL_OPTION, [] );
		$css   = $cache[ md5( $url ) ]['css'] ?? '';
		list( , $base ) = self::local_dir();
		$out = [];
		// Each block is "/* subset */ @font-face { … url(fonts/x.woff2) … }"; take the latin ones.
		if ( preg_match_all( '#/\*\s*latin\s*\*/\s*@font-face\s*\{[^}]*url\(' . preg_quote( self::LOCAL_DIR, '#' ) . '/([^)]+)\)#', $css, $m ) ) {
			foreach ( array_unique( $m[1] ) as $file ) {
				$out[] = $base . '/' . $file;
			}
		}
		return $out;
	}

	/** Deletes the downloaded fonts and the cache (they are re-downloaded on the next CSS build). */
	public static function clear_local() {
		list( $dir ) = self::local_dir();
		foreach ( (array) glob( $dir . '/*.woff2' ) as $file ) {
			wp_delete_file( $file );
		}
		delete_option( self::LOCAL_OPTION );
	}
}
