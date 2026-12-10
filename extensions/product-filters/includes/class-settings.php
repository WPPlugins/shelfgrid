<?php
/**
 * Product Filters settings (ShelfGrid → Product Filters → Settings): one option,
 * `shelfgrid_pf_settings`, read through Settings::get(). The schema drives the tabbed page
 * (Admin_UI) and sanitizing. "Product data" keeps its own option (Woo::OPTION), which the
 * SHORTINIT endpoint reads.
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID_PF;

defined( 'ABSPATH' ) || exit;

final class Settings {

	const OPTION = 'shelfgrid_pf_settings';

	/** @var array|null */
	private static $values = null;

	/**
	 * Tabs → sections → fields. A field: label, type (toggle|number|select|page|text), default,
	 * description, options (select), min / max (number). 'custom' => callable prints a section of its own.
	 *
	 * @return array<string,array>
	 */
	public static function schema() {
		return [
			'general' => [
				'label'    => __( 'General', 'shelfgrid' ),
				'icon'     => 'dashicons-admin-generic',
				'sections' => [
					[
						'label'  => __( 'Shop pages', 'shelfgrid' ),
						'fields' => [
							'shop_follow'  => [
								'label'       => __( 'Shop pages follow the filters', 'shelfgrid' ),
								'type'        => 'toggle',
								'default'     => true,
								'description' => __( 'The shop, category and brand pages narrow their own product grid to the filters in the address. Turn off if only Filtered Products blocks should react.', 'shelfgrid' ),
							],
							'results_page' => [
								'label'       => __( 'Results page', 'shelfgrid' ),
								'type'        => 'page',
								'default'     => 0,
								'empty'       => __( '— The shop page —', 'shelfgrid' ),
								'description' => __( 'Where a filter panel on any other page (home, blog, a landing page) sends shoppers when that page has no Filtered Products block.', 'shelfgrid' ),
							],
						],
					],
					[
						'label'  => __( 'Instant results', 'shelfgrid' ),
						'fields' => [
							'scroll_top'   => [
								'label'       => __( 'Scroll back to the results', 'shelfgrid' ),
								'type'        => 'toggle',
								'default'     => true,
								'description' => __( 'With a Filtered Products block on the page: after a filter change, scroll up to the grid when it is out of view.', 'shelfgrid' ),
							],
							'drawer_close' => [
								'label'       => __( 'Close the drawer after a change', 'shelfgrid' ),
								'type'        => 'toggle',
								'default'     => false,
								'description' => __( 'On tablets and phones, close the filter drawer as soon as a filter is picked, so the new results show at once.', 'shelfgrid' ),
							],
						],
					],
					[
						'label'  => __( 'Admin', 'shelfgrid' ),
						'fields' => [
							'admin_search' => [
								'label'       => __( 'Fast product search in the admin', 'shelfgrid' ),
								'type'        => 'toggle',
								'default'     => true,
								'description' => __( 'Product searches in the admin (Products list, order items, coupons) read the search index instead of the posts table.', 'shelfgrid' ),
							],
						],
					],
				],
			],
			'index'   => [
				'label'    => __( 'Search Index', 'shelfgrid' ),
				'icon'     => 'dashicons-database',
				'sections' => [
					[
						'label'  => __( 'Index', 'shelfgrid' ),
						'custom' => [ Index_Admin::class, 'status_section' ],
					],
					[
						'label'  => __( 'Settings', 'shelfgrid' ),
						'fields' => [
							'source'     => [
								'label'       => __( 'Product data', 'shelfgrid' ),
								'type'        => 'select',
								'default'     => 'fallback',
								'options'     => Woo::modes(),
								'description' => __( 'Where the filters read products from. The index is fastest; WooCommerce reads live data but is slower on big catalogs.', 'shelfgrid' ),
							],
							'auto_limit' => [
								'label'       => __( 'Build the index on its own', 'shelfgrid' ),
								'type'        => 'number',
								'default'     => Index_Admin::AUTO_LIMIT,
								'min'         => 0,
								'max'         => 1000000,
								'suffix'      => __( 'products or fewer', 'shelfgrid' ),
								'description' => __( 'With no index yet, stores up to this size get one built in the background. 0 = only build it with the Rebuild button.', 'shelfgrid' ),
							],
						],
					],
				],
			],
		];
	}

	/** @return array<string,array> Every field by key. */
	public static function fields() {
		$out = [];
		foreach ( self::schema() as $tab ) {
			foreach ( $tab['sections'] as $section ) {
				$out += (array) ( $section['fields'] ?? [] );
			}
		}
		return $out;
	}

	/** @return array<string,mixed> Saved values over the defaults. */
	public static function all() {
		if ( null === self::$values ) {
			$saved = (array) get_option( self::OPTION, [] );
			$vals  = [];
			foreach ( self::fields() as $key => $field ) {
				$vals[ $key ] = array_key_exists( $key, $saved ) ? $saved[ $key ] : $field['default'];
			}
			$vals['source'] = Woo::mode();
			self::$values   = $vals;
		}
		return self::$values;
	}

	/**
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return $all[ $key ] ?? null;
	}

	/**
	 * Save the fields of one tab (the others keep their values).
	 *
	 * @param string $tab   Tab key.
	 * @param array  $input Raw input.
	 */
	public static function save( $tab, array $input ) {
		$schema = self::schema();
		if ( ! isset( $schema[ $tab ] ) ) {
			return;
		}
		$saved = (array) get_option( self::OPTION, [] );
		foreach ( $schema[ $tab ]['sections'] as $section ) {
			foreach ( (array) ( $section['fields'] ?? [] ) as $key => $field ) {
				$raw = $input[ $key ] ?? null;
				switch ( $field['type'] ) {
					case 'toggle':
						$val = ! empty( $raw );
						break;
					case 'number':
						$val = max( (int) ( $field['min'] ?? 0 ), min( (int) ( $field['max'] ?? PHP_INT_MAX ), (int) $raw ) );
						break;
					case 'page':
						$val = absint( $raw );
						break;
					case 'select':
						$val = isset( $field['options'][ (string) $raw ] ) ? (string) $raw : $field['default'];
						break;
					default:
						$val = sanitize_text_field( (string) $raw );
				}
				if ( 'source' === $key ) {
					update_option( Woo::OPTION, $val, false );
					continue;
				}
				$saved[ $key ] = $val;
			}
		}
		update_option( self::OPTION, $saved, false );
		self::$values = null;
	}
}
