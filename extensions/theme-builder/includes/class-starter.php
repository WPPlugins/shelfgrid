<?php
/**
 * Starter layouts for new WooCommerce templates, built from ShelfGrid Containers, the Quick View
 * blocks, WooCommerce's own blocks and a product card block (Mono) with its Theme Builder switch on:
 *
 *   single_product   breadcrumbs + notices, a photo | details row, QV Product Details (tabs),
 *                    upsells and related products
 *   product_archive  breadcrumbs, archive title + description, the archive's products
 *                    (result count, sorting, grid, pagination)
 *
 * Written when an empty template is saved as that type (Theme_Builder::maybe_seed()).
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Theme_Builder;

use SHELFGRID\Design_Library;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Starter {

	private static function zero() {
		return [ 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'unit' => 'px', 'isLinked' => true ];
	}

	private static function gap( $row, $col = null ) {
		return [ 'row' => (string) $row, 'column' => (string) ( $col ?? $row ), 'unit' => 'px', 'isLinked' => null === $col ];
	}

	/** Boxed page section, stacked. */
	private static function page( $gap ) {
		return [
			'container_type' => 'flex',
			'flex_direction' => 'column',
			'flex_gap'       => self::gap( $gap ),
			'padding'        => [ 'top' => '32', 'right' => '20', 'bottom' => '64', 'left' => '20', 'unit' => 'px', 'isLinked' => false ],
		];
	}

	/** Column (Inner Container) of $w% (100% on phones). */
	private static function col( $w, array $extra = [] ) {
		return $extra + [ 'content_width' => 'full', 'container_type' => 'flex', 'flex_direction' => 'column', 'width' => [ 'size' => $w, 'unit' => '%' ], 'width_mobile' => [ 'size' => 100, 'unit' => '%' ], 'padding' => self::zero() ];
	}

	/** Product card block settings with the Theme Builder switch on (Product_Query). */
	private static function cards( $source, $heading ) {
		return [ 'heading' => $heading, 'theme_builder' => 'yes', 'tb_source' => $source, 'per_page' => 4, 'link_text' => '' ];
	}

	/** @return array Blocks as [ name, attrs, inner ] for a template type ([] = none). */
	public static function blocks( $type ) {
		if ( 'single_product' === $type ) {
			return [
				[ 'shelfgrid/container', self::page( 40 ), [
					[ 'shelfgrid/container', self::col( 100, [ 'flex_gap' => self::gap( 12 ) ] ), [
						[ 'woocommerce/breadcrumbs', [] ],
						[ 'woocommerce/store-notices', [] ],
					] ],
					[ 'shelfgrid/container', [
						'content_width'         => 'full',
						'container_type'        => 'flex',
						'flex_direction'        => 'row',
						'flex_direction_mobile' => 'column',
						'flex_align_items'      => 'flex-start',
						'flex_wrap'             => 'nowrap',
						'flex_gap'              => self::gap( 28, 56 ),
						'padding'               => self::zero(),
					], [
						[ 'shelfgrid/container', self::col( 54 ), [
							[ 'shelfgrid/woo-qv-gallery', [ 'thumbs_position' => 'left' ] ],
						] ],
						[ 'shelfgrid/container', self::col( 46, [ 'flex_gap' => self::gap( 0 ), 'sticky' => 'yes', 'sticky_top' => [ 'size' => 24, 'unit' => 'px' ] ] ), [
							[ 'shelfgrid/woo-qv-title', [ 'tag' => 'h1', 'link' => '' ] ],
							[ 'shelfgrid/woo-qv-rating', [] ],
							[ 'shelfgrid/woo-qv-price', [] ],
							[ 'shelfgrid/woo-qv-excerpt', [] ],
							[ 'shelfgrid/woo-qv-stock', [] ],
							[ 'shelfgrid/woo-qv-add-to-cart', [] ],
							[ 'shelfgrid/woo-qv-meta', [] ],
						] ],
					] ],
					[ 'shelfgrid/woo-qv-details', [] ],
					[ 'shelfgrid/woo-product-mono', self::cards( 'upsells', 'You may also like' ) ],
					[ 'shelfgrid/woo-product-mono', self::cards( 'related', 'Related products' ) ],
				] ],
			];
		}
		if ( 'product_archive' === $type ) {
			return [
				[ 'shelfgrid/container', self::page( 24 ), [
					[ 'shelfgrid/container', self::col( 100, [ 'flex_gap' => self::gap( 8 ) ] ), [
						[ 'woocommerce/breadcrumbs', [] ],
						[ 'core/query-title', [ 'type' => 'archive', 'showPrefix' => false ] ],
						[ 'core/term-description', [] ],
					] ],
					[ 'shelfgrid/woo-product-mono', self::cards( 'archive', '' ) ],
				] ],
			];
		}
		return [];
	}

	/** @return string Saved markup ('' when the type has no starter). */
	public static function content( $type ) {
		$blocks = self::blocks( $type );
		return $blocks ? Design_Library::serialize( $blocks ) : '';
	}
}
