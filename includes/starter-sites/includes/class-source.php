<?php
/**
 * Talks to the source network's ShelfGrid Demo Helper REST API (shelfgrid-demos/v1).
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Starter_Sites;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Source {

	/** Transient: the library, cached for ten minutes. */
	const CACHE = 'shelfgrid_starter_sites_homes';

	/**
	 * @param string $path    Route below shelfgrid-demos/v1/.
	 * @param int    $timeout Seconds.
	 * @return array|\WP_Error Decoded JSON.
	 */
	private static function request( $path, $timeout = 30 ) {
		$url  = trailingslashit( source_url() ) . 'wp-json/shelfgrid-demos/v1/' . ltrim( $path, '/' );
		$args = [
			'timeout' => $timeout,
			'headers' => [
				'Accept' => 'application/json',
			],
		];
		$res  = wp_remote_get( $url, $args );

		if ( is_wp_error( $res ) ) {
			return new \WP_Error( 'shelfgrid_starter_http', 'Could not reach the starter library: ' . $res->get_error_message() );
		}

		$code = (int) wp_remote_retrieve_response_code( $res );
		$body = json_decode( wp_remote_retrieve_body( $res ), true );

		if ( 200 !== $code ) {
			$msg = is_array( $body ) && ! empty( $body['message'] ) ? $body['message'] : 'HTTP ' . $code;
			if ( 404 === $code && is_array( $body ) && 'rest_no_route' === ( $body['code'] ?? '' ) ) {
				$msg = 'ShelfGrid Demo Helper is not active on the demo network.';
			}
			return new \WP_Error( 'shelfgrid_starter_http', 'Starter library: ' . $msg );
		}

		return is_array( $body ) ? $body : new \WP_Error( 'shelfgrid_starter_http', 'The starter library did not send JSON.' );
	}

	/**
	 * The library (sites and their homes), cached for ten minutes.
	 *
	 * @param bool $refresh Skip the cache.
	 * @return array|\WP_Error
	 */
	public static function homes( $refresh = false ) {
		$cached = $refresh ? false : get_transient( self::CACHE );

		if ( is_array( $cached ) ) {
			return $cached;
		}

		$lib = self::request( 'homes' );

		// Never pin an empty library for ten minutes.
		if ( ! is_wp_error( $lib ) && ! empty( $lib['sites'] ) ) {
			set_transient( self::CACHE, $lib, 10 * MINUTE_IN_SECONDS );
		}

		return $lib;
	}

	/**
	 * Drops the cached library (after an import, so "Imported" badges are fresh).
	 */
	public static function flush() {
		delete_transient( self::CACHE );
	}

	/**
	 * @param int $site Source site id.
	 * @param int $page Home page id.
	 * @return array|\WP_Error The import package.
	 */
	public static function export( $site, $page ) {
		return self::request( 'export?site=' . (int) $site . '&page=' . (int) $page, 180 );
	}
}
