<?php
/**
 * Quick Compare: the compare list in a wide side panel (Quick_List) as a side-by-side table:
 * product (remove, image, name), then the rows the Mini Compare block's Fields repeater lists
 * (field_types(): price, add to cart, rating, stock, SKU, attributes, categories, custom fields
 * …; default_fields() without the block). Rows empty for every product are left out unless the
 * block says otherwise. "Add all to cart" and "Clear list" in the foot.
 *
 * List: localStorage "shelfgrid:compare" (the cards' Compare toggles and the QV Compare link).
 * Opens when a toggle adds a product, from the Mini Compare block ([data-shelfgrid-quick-compare]),
 * .shelfgrid-quick-compare-open and links to "#compare". Live counts: .shelfgrid-compare-count.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-quick-list.php';

class Quick_Compare extends Quick_List {

	protected static function type() {
		return 'compare';
	}

	protected static function action() {
		return 'shelfgrid_qcompare';
	}

	protected static function title() {
		return __( 'Compare products', 'shelfgrid' );
	}

	protected static function root_class() {
		return 'shelfgrid-qlist--wide';
	}

	protected static function config() {
		return [
			'key'     => 'shelfgrid:compare',
			'event'   => 'shelfgrid:compare',
			'toggles' => '.shelfgrid-kc__compare[data-product-id]',
			'counts'  => '.shelfgrid-compare-count',
			'openers' => '[data-shelfgrid-quick-compare], .shelfgrid-quick-compare-open, a[href$="#compare"]',
		];
	}

	/**
	 * Every row the table can show: key => default label. The Mini Compare block's Fields
	 * repeater picks and orders them (Mini_Compare_Block, data-shelfgrid-list-fields); without
	 * one on the page the panel uses default_fields().
	 *
	 * @return array<string,string>
	 */
	public static function field_types() {
		$types = [
			'price'          => __( 'Price', 'shelfgrid' ),
			'cart'           => __( 'Add to cart', 'shelfgrid' ),
			'rating'         => __( 'Rating', 'shelfgrid' ),
			'reviews'        => __( 'Reviews', 'shelfgrid' ),
			'stock'          => __( 'Availability', 'shelfgrid' ),
			'stock_qty'      => __( 'Stock quantity', 'shelfgrid' ),
			'sku'            => __( 'SKU', 'shelfgrid' ),
			'discount'       => __( 'Discount', 'shelfgrid' ),
			'weight'         => __( 'Weight', 'shelfgrid' ),
			'dimensions'     => __( 'Dimensions', 'shelfgrid' ),
			'attributes'     => __( 'All attributes (one row each)', 'shelfgrid' ),
			'attribute'      => __( 'One attribute', 'shelfgrid' ),
			'description'    => __( 'Description', 'shelfgrid' ),
			'categories'     => __( 'Categories', 'shelfgrid' ),
			'tags'           => __( 'Tags', 'shelfgrid' ),
			'shipping_class' => __( 'Shipping class', 'shelfgrid' ),
			'sales'          => __( 'Sold', 'shelfgrid' ),
			'date'           => __( 'Date added', 'shelfgrid' ),
			'meta'           => __( 'Custom field', 'shelfgrid' ),
		];
		if ( taxonomy_exists( 'product_brand' ) ) {
			$types['brands'] = __( 'Brands', 'shelfgrid' );
		}
		return $types;
	}

	/** @return array The rows the table showed before the Fields repeater, in that order. */
	public static function default_fields() {
		return array_map(
			static fn( $f ) => [ 'field' => $f ],
			[ 'price', 'cart', 'rating', 'stock', 'sku', 'weight', 'dimensions', 'attributes', 'description' ]
		);
	}

	/**
	 * Fields posted by the panel script (JSON from the Mini Compare block), checked against
	 * field_types(); none posted = default_fields().
	 *
	 * @return array{0:array,1:bool} Fields, hide rows that are empty for every product.
	 */
	private static function posted_fields() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only table layout; every value is checked below.
		$raw = isset( $_POST['fields'] ) ? json_decode( wp_unslash( $_POST['fields'] ), true ) : null;
		if ( ! is_array( $raw ) || ! isset( $raw['fields'] ) ) {
			return [ self::default_fields(), true ];
		}
		$hide  = ! empty( $raw['hide'] );
		$types = self::field_types();
		$out   = [];
		foreach ( array_slice( (array) ( $raw['fields'] ?? [] ), 0, 40 ) as $f ) {
			if ( ! is_array( $f ) || ! isset( $types[ $f['field'] ?? '' ] ) ) {
				continue;
			}
			$out[] = [
				'field'     => $f['field'],
				'label'     => isset( $f['label'] ) ? sanitize_text_field( (string) $f['label'] ) : null,
				'attribute' => sanitize_text_field( (string) ( $f['attribute'] ?? '' ) ),
				'meta_key'  => sanitize_text_field( (string) ( $f['meta_key'] ?? '' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a compare-field setting (which meta to show), not a query argument.
				'words'     => max( 0, min( 200, (int) ( $f['words'] ?? 22 ) ) ),
			];
		}
		return [ $out, $hide ];
	}

	/** @return string Comma list of a product's term names (escaped). */
	private static function terms_text( \WC_Product $product, $taxonomy ) {
		$terms = get_the_terms( $product->get_id(), $taxonomy );
		return $terms && ! is_wp_error( $terms ) ? esc_html( implode( ', ', wp_list_pluck( $terms, 'name' ) ) ) : '';
	}

	/** @return string One cell (escaped HTML). */
	private static function cell( array $f, \WC_Product $product ) {
		switch ( $f['field'] ) {
			case 'price':
				return '<span class="shelfgrid-qlist__price">' . wp_kses_post( $product->get_price_html() ) . '</span>';
			case 'cart':
				return self::cart_button( $product );
			case 'rating':
				$rating = (float) $product->get_average_rating();
				return $rating > 0 ? self::stars( $rating, $product->get_rating_count() ) : '';
			case 'reviews':
				$n = (int) $product->get_review_count();
				/* translators: %d: number of reviews */
				return $n ? esc_html( sprintf( _n( '%d review', '%d reviews', $n, 'shelfgrid' ), $n ) ) : '';
			case 'stock':
				$stock = $product->get_availability();
				return esc_html( $stock['availability'] ? $stock['availability'] : ( $product->is_in_stock() ? __( 'In stock', 'shelfgrid' ) : __( 'Out of stock', 'shelfgrid' ) ) );
			case 'stock_qty':
				return $product->managing_stock() && null !== $product->get_stock_quantity() ? esc_html( wc_stock_amount( $product->get_stock_quantity() ) ) : '';
			case 'sku':
				return esc_html( $product->get_sku() );
			case 'discount':
				$regular = (float) $product->get_regular_price();
				$sale    = (float) $product->get_sale_price();
				if ( $product->is_type( 'variable' ) ) {
					$regular = (float) $product->get_variation_regular_price( 'max' );
					$sale    = (float) $product->get_variation_sale_price( 'min' );
				}
				return $product->is_on_sale() && $regular > 0 && $sale < $regular ? esc_html( '-' . round( ( $regular - $sale ) / $regular * 100 ) . '%' ) : '';
			case 'weight':
				return $product->has_weight() ? esc_html( wc_format_weight( $product->get_weight() ) ) : '';
			case 'dimensions':
				return $product->has_dimensions() ? esc_html( wc_format_dimensions( $product->get_dimensions( false ) ) ) : '';
			case 'attribute':
				return '' !== $f['attribute'] ? esc_html( $product->get_attribute( $f['attribute'] ) ) : '';
			case 'description':
				$text = $product->get_short_description() ? $product->get_short_description() : $product->get_description();
				$text = wp_strip_all_tags( strip_shortcodes( $text ) );
				return esc_html( $f['words'] ? wp_trim_words( $text, $f['words'] ) : $text );
			case 'categories':
				return self::terms_text( $product, 'product_cat' );
			case 'tags':
				return self::terms_text( $product, 'product_tag' );
			case 'brands':
				return self::terms_text( $product, 'product_brand' );
			case 'shipping_class':
				$term = $product->get_shipping_class_id() ? get_term( $product->get_shipping_class_id(), 'product_shipping_class' ) : null;
				return $term && ! is_wp_error( $term ) ? esc_html( $term->name ) : '';
			case 'sales':
				return $product->get_total_sales() ? esc_html( number_format_i18n( $product->get_total_sales() ) ) : '';
			case 'date':
				$date = $product->get_date_created();
				return $date ? esc_html( wc_format_datetime( $date ) ) : '';
			case 'meta':
				$value = '' !== $f['meta_key'] && '_' !== $f['meta_key'][0] ? $product->get_meta( $f['meta_key'] ) : '';
				return is_scalar( $value ) ? esc_html( (string) $value ) : esc_html( implode( ', ', array_filter( (array) $value, 'is_scalar' ) ) );
		}
		return '';
	}

	/** @return string Default label of a field row. */
	private static function default_label( array $f, array $products ) {
		switch ( $f['field'] ) {
			case 'cart':
				return '';
			case 'attribute':
				$first = reset( $products );
				return '' !== $f['attribute'] ? ( 0 === strpos( $f['attribute'], 'pa_' ) ? wc_attribute_label( $f['attribute'] ) : wc_attribute_label( $f['attribute'], $first ) ) : '';
			case 'meta':
				return ucwords( str_replace( [ '_', '-' ], ' ', $f['meta_key'] ) );
		}
		return self::field_types()[ $f['field'] ];
	}

	/** @return array<string, array{label:string, cells:array<int,string>}> rows, cells as HTML */
	private static function rows( array $products ) {
		list( $fields, $hide ) = self::posted_fields();
		$rows = [];
		$used = [];
		$add  = static function ( $key, $label, $id, $html ) use ( &$rows ) {
			$rows[ $key ]['label']        = $label;
			$rows[ $key ]['cells'][ $id ] = $html;
		};
		foreach ( $fields as $f ) {
			$f += [ 'label' => null, 'attribute' => '', 'meta_key' => '', 'words' => 22 ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a compare-field setting (which meta to show), not a query argument.
			// Row key: the field (its CSS class), numbered when the field is used again.
			$key            = 'attribute' === $f['field'] ? 'attr_' . sanitize_title( $f['attribute'] ) : $f['field'];
			$used[ $key ]   = ( $used[ $key ] ?? 0 ) + 1;
			$key           .= $used[ $key ] > 1 ? '-' . $used[ $key ] : '';
			$label          = null !== $f['label'] && '' !== $f['label'] ? $f['label'] : self::default_label( $f, $products );

			if ( 'attributes' === $f['field'] ) {
				// One row per label: a global "Size" (pa_size) and a custom "Size" share it.
				$attributes = [];
				foreach ( $products as $product ) {
					foreach ( $product->get_attributes() as $akey => $attribute ) {
						if ( is_object( $attribute ) && $attribute->get_visible() ) {
							$alabel = wc_attribute_label( $attribute->get_name(), $product );
							$attributes[ strtolower( $alabel ) ]['label']          = $alabel;
							$attributes[ strtolower( $alabel ) ]['keys'][ $akey ] = true;
						}
					}
				}
				foreach ( $attributes as $slug => $attr ) {
					foreach ( $products as $id => $product ) {
						$value = '';
						foreach ( array_keys( $attr['keys'] ) as $akey ) {
							$value = '' !== $value ? $value : $product->get_attribute( $akey );
						}
						$add( 'attr_' . sanitize_title( $slug ), $attr['label'], $id, esc_html( $value ) );
					}
				}
				continue;
			}
			foreach ( $products as $id => $product ) {
				$add( $key, $label, $id, self::cell( $f, $product ) );
			}
		}
		if ( ! $hide ) {
			return $rows;
		}
		// Rows nobody has a value for.
		return array_filter(
			$rows,
			static fn( $row ) => (bool) array_filter( $row['cells'], static fn( $c ) => '' !== trim( wp_strip_all_tags( $c, true ) ) || false !== strpos( $c, '<button' ) )
		);
	}

	/** Five stars filled to the average (no WooCommerce star font needed), and the review count. */
	private static function stars( $rating, $count ) {
		return sprintf(
			'<span class="shelfgrid-qcompare__stars shelfgrid-d-inline-block" role="img" aria-label="%1$s"><span class="shelfgrid-qcompare__stars-on" style="width:%2$s%%"></span></span> <span class="shelfgrid-qcompare__reviews">(%3$d)</span>',
			/* translators: %s: average rating */
			esc_attr( sprintf( __( 'Rated %s out of 5', 'shelfgrid' ), wc_format_decimal( $rating, 1 ) ) ),
			esc_attr( (string) round( $rating / 5 * 100, 1 ) ),
			(int) $count
		);
	}

	public static function content( array $products ) {
		if ( ! $products ) {
			return self::empty_html( 'M16 3h5v5M21 3l-7 7M8 21H3v-5M3 21l7-7', __( 'No products to compare yet.', 'shelfgrid' ) );
		}
		$out  = '<div class="shelfgrid-qcompare__scroll"><table class="shelfgrid-qcompare__table">';
		$out .= '<thead><tr><th class="shelfgrid-qcompare__label" scope="row"><span class="screen-reader-text">' . esc_html__( 'Product', 'shelfgrid' ) . '</span></th>';
		foreach ( $products as $id => $product ) {
			$link = $product->get_permalink();
			$out .= '<th class="shelfgrid-qcompare__product" scope="col" data-qlist-item>'
				/* translators: %s: product name */
				. self::remove_button( $product, __( 'Remove %s from compare', 'shelfgrid' ), 'shelfgrid-qcompare__remove' )
				. '<a class="shelfgrid-qcompare__thumb" href="' . esc_url( $link ) . '" tabindex="-1">' . $product->get_image( 'woocommerce_thumbnail' ) . '</a>'
				. '<a class="shelfgrid-qcart__name" href="' . esc_url( $link ) . '">' . esc_html( $product->get_name() ) . '</a>'
				. '</th>';
		}
		$out .= '</tr></thead><tbody>';
		foreach ( self::rows( $products ) as $key => $row ) {
			$out .= '<tr class="shelfgrid-qcompare__row shelfgrid-qcompare__row--' . esc_attr( sanitize_html_class( $key ) ) . '"><th class="shelfgrid-qcompare__label" scope="row">' . esc_html( $row['label'] ) . '</th>';
			foreach ( array_keys( $products ) as $id ) {
				$cell = $row['cells'][ $id ] ?? '';
				$out .= '<td>' . ( '' !== $cell ? $cell : '<span class="shelfgrid-qcompare__none" aria-label="' . esc_attr__( 'None', 'shelfgrid' ) . '">&ndash;</span>' ) . '</td>'; // Cells are built escaped.
			}
			$out .= '</tr>';
		}
		$out .= '</tbody></table></div>';

		$addable = count( array_filter( $products, static fn( $p ) => self::addable( $p ) ) );
		$out    .= '<div class="shelfgrid-qcart__foot shelfgrid-qlist__foot"><div class="shelfgrid-qcart__buttons shelfgrid-d-flex shelfgrid-qcompare__buttons">';
		$out    .= '<button type="button" class="shelfgrid-qcart__btn" data-qlist-clear>' . esc_html__( 'Clear list', 'shelfgrid' ) . '</button>';
		if ( $addable > 1 ) {
			$out .= '<button type="button" class="shelfgrid-qcart__btn shelfgrid-qcart__btn--accent" data-qlist-add-all>' . esc_html__( 'Add all to cart', 'shelfgrid' ) . '</button>';
		}
		return $out . '</div></div>';
	}
}
