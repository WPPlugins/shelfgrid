<?php
/**
 * Data for the product hover gallery (assets/js/hover-gallery.js), shared by the product blocks:
 * the product's main image then its gallery images, as src / srcset / sizes.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Product_Gallery {

	/**
	 * @param \WC_Product $product Product.
	 * @param string      $size    Image size.
	 * @param int         $max     Most images to use (2–8).
	 * @return array[] [ [ 'src', 'srcset', 'sizes' ], … ], empty when there are fewer than two.
	 */
	public function hover_gallery_images( \WC_Product $product, $size, $max ) {
		$ids = array_values( array_unique( array_filter( array_merge( [ (int) $product->get_image_id() ], array_map( 'intval', $product->get_gallery_image_ids() ) ) ) ) );
		$ids = array_slice( $ids, 0, max( 2, min( 8, (int) $max ) ) );
		if ( count( $ids ) < 2 ) {
			return [];
		}
		$images = [];
		foreach ( $ids as $id ) {
			$src = wp_get_attachment_image_src( $id, $size );
			if ( $src ) {
				$images[] = [
					'src'    => $src[0],
					'srcset' => (string) wp_get_attachment_image_srcset( $id, $size ),
					'sizes'  => (string) wp_get_attachment_image_sizes( $id, $size ),
				];
			}
		}
		return count( $images ) > 1 ? $images : [];
	}

	/**
	 * Attribute string for the gallery box ('' when the product has no gallery).
	 *
	 * @param array[] $images hover_gallery_images().
	 * @return string
	 */
	public static function hover_gallery_attr( array $images ) {
		return $images ? ' data-shelfgrid-gallery="' . esc_attr( wp_json_encode( $images ) ) . '"' : '';
	}
}
