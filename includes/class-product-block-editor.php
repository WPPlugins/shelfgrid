<?php
/**
 * Block editor for product descriptions. WooCommerce turns the block editor off for products
 * (WC_Post_Types::gutenberg_can_edit_post_type on use_block_editor_for_post_type); this turns it
 * back on, so the description (post content) is built from blocks. Everything else stays where
 * WooCommerce puts it: Product data, Product short description and Product gallery keep their
 * classic meta boxes (shown below the blocks and in the sidebar), and the editor's own panels
 * cover title, featured image, categories and tags.
 *
 * The core Excerpt panel is removed: it edits the same field as WooCommerce's short description
 * box (assets/js/product-block-editor.js).
 *
 * Switch: WooCommerce → Settings → Products → "Block editor for descriptions"
 * (option shelfgrid_product_block_editor, on by default).
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Block_Editor {

	const OPTION = 'shelfgrid_product_block_editor';

	public static function init() {
		// After WooCommerce's own filter (priority 10).
		add_filter( 'use_block_editor_for_post_type', [ __CLASS__, 'use_block_editor' ], 100, 2 );
		add_filter( 'gutenberg_can_edit_post_type', [ __CLASS__, 'use_block_editor' ], 100, 2 );
		add_filter( 'woocommerce_get_settings_products', [ __CLASS__, 'settings' ], 10, 2 );
		add_action( 'enqueue_block_editor_assets', [ __CLASS__, 'editor_assets' ] );
	}

	public static function enabled() {
		return 'no' !== get_option( self::OPTION, 'yes' );
	}

	public static function use_block_editor( $use, $post_type ) {
		return 'product' === $post_type && self::enabled() ? true : $use;
	}

	/** Checkbox at the end of WooCommerce → Settings → Products → General. */
	public static function settings( $settings, $section = '' ) {
		if ( '' !== $section ) {
			return $settings;
		}
		$settings[] = [
			'title' => 'Product description editor',
			'type'  => 'title',
			'id'    => 'shelfgrid_product_editor_options',
		];
		$settings[] = [
			'title'   => 'Block editor for descriptions',
			'desc'    => 'Edit product descriptions with blocks (ShelfGrid). Product data, short description and gallery keep their usual boxes.',
			'id'      => self::OPTION,
			'default' => 'yes',
			'type'    => 'checkbox',
		];
		$settings[] = [
			'type' => 'sectionend',
			'id'   => 'shelfgrid_product_editor_options',
		];
		return $settings;
	}

	public static function editor_assets() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'product' !== $screen->post_type ) {
			return;
		}
		wp_enqueue_script( 'shelfgrid-product-block-editor', SHELFGRID_URL . 'assets/js/product-block-editor.js', [ 'wp-data', 'wp-dom-ready' ], SHELFGRID_VERSION, true );
	}
}
