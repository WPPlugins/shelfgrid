<?php
/**
 * Keeps the index in step with WooCommerce. Changes are collected during the
 * request and written once at shutdown, so a bulk edit of 200 products is one
 * batch, not 200.
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID_PF;

defined( 'ABSPATH' ) || exit;

class Sync {

	private static $dirty   = array();
	private static $deleted = array();
	private static $meta    = false;
	private static $hooked  = false;

	public static function init() {
		add_action( 'woocommerce_new_product', array( __CLASS__, 'touch' ) );
		add_action( 'woocommerce_update_product', array( __CLASS__, 'touch' ) );
		add_action( 'woocommerce_product_set_stock_status', array( __CLASS__, 'touch' ) );
		add_action( 'woocommerce_variation_set_stock_status', array( __CLASS__, 'touch_variation' ) );
		add_action( 'woocommerce_update_product_variation', array( __CLASS__, 'touch_variation' ) );
		add_action( 'transition_post_status', array( __CLASS__, 'status' ), 10, 3 );
		add_action( 'before_delete_post', array( __CLASS__, 'removed' ) );
		add_action( 'set_object_terms', array( __CLASS__, 'terms' ), 10, 6 );

		foreach ( array( 'created_term', 'edited_term', 'delete_term' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'term_changed' ), 10, 3 );
		}
	}

	private static function later() {
		if ( ! self::$hooked ) {
			self::$hooked = true;
			add_action( 'shutdown', array( __CLASS__, 'flush' ) );
		}
	}

	public static function touch( $id ) {
		$id = (int) $id;
		if ( $id && 'product' === get_post_type( $id ) ) {
			self::$dirty[ $id ] = $id;
			self::later();
		}
	}

	public static function touch_variation( $id ) {
		$parent = wp_get_post_parent_id( (int) $id );
		if ( $parent ) {
			self::touch( $parent );
		}
	}

	public static function status( $new, $old, $post ) {
		if ( 'product' === $post->post_type && $new !== $old ) {
			self::touch( $post->ID );
		}
	}

	public static function removed( $id ) {
		if ( 'product' === get_post_type( $id ) ) {
			self::$deleted[ (int) $id ] = (int) $id;
			unset( self::$dirty[ (int) $id ] );
			self::later();
		}
	}

	public static function terms( $object_id, $terms, $tt_ids, $taxonomy ) {
		if ( in_array( $taxonomy, Indexer::facet_taxonomies(), true ) || 'product_visibility' === $taxonomy ) {
			self::touch( $object_id );
		}
	}

	public static function term_changed( $term_id, $tt_id, $taxonomy ) {
		if ( in_array( $taxonomy, Indexer::facet_taxonomies(), true ) ) {
			self::$meta = true;
			self::later();
		}
	}

	public static function flush() {
		if ( self::$deleted ) {
			Indexer::delete_ids( array_values( self::$deleted ) );
		}
		if ( self::$dirty ) {
			foreach ( array_chunk( array_values( self::$dirty ), Indexer::BATCH ) as $chunk ) {
				Indexer::index_ids( $chunk );
			}
		}
		// Renamed or new terms need the meta (and every cached answer) refreshed now. Plain
		// product edits don't flush the response cache: on a busy store that would make every
		// broad page expensive again after each save. Cached answers expire on their own
		// (5 min for searches, 15 min for browsing), and unfiltered counts refresh by cron.
		if ( self::$meta ) {
			Indexer::build_meta();
			Schema::bump();
		} elseif ( ( self::$deleted || self::$dirty ) && ! wp_next_scheduled( 'shelfgrid_pf_refresh_meta' ) ) {
			wp_schedule_single_event( time() + 300, 'shelfgrid_pf_refresh_meta' );
		}
		self::$dirty   = array();
		self::$deleted = array();
		self::$meta    = false;
	}
}

add_action( 'shelfgrid_pf_refresh_meta', array( __NAMESPACE__ . '\Indexer', 'build_meta' ) );
