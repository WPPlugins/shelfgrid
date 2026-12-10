<?php
/**
 * Source website: https://demo2.wpopal.com/zentrax/ (home, "zentrax-products" widget, node 8fa0dee)
 *
 *   <div class="shelfgrid-product-compact">                                                (wrapper)
 *     <div class="shelfgrid-product-compact__grid shelfgrid-d-grid">
 *       <article class="shelfgrid-product-compact__card shelfgrid-d-flex">
 *         <div class="shelfgrid-product-compact__media">
 *           <a class="shelfgrid-product-compact__media-link"> <img> [<img class="is-hover">] </a>
 *           <div class="shelfgrid-product-compact__labels shelfgrid-d-flex"> sale / featured / gift </div>
 *           <div class="shelfgrid-product-compact__actions shelfgrid-d-flex"> quick view, compare, wishlist (icons only) </div>
 *           [<div class="shelfgrid-product-compact__cart-bar"> add-to-cart text bar </div>]       (cart_position = bar)
 *         </div>
 *         <div class="shelfgrid-product-compact__body shelfgrid-d-flex">
 *           <h3 class="shelfgrid-product-compact__title"><a></a></h3>
 *           <div class="shelfgrid-product-compact__rating shelfgrid-d-flex"> stars (n) </div>
 *           <div class="shelfgrid-product-compact__price shelfgrid-d-flex"> WooCommerce price HTML </div>
 *           <div class="shelfgrid-product-compact__foot shelfgrid-d-flex"> swatches | add-to-cart </div>
 *         </div>
 *       </article>
 *     </div>
 *   </div>
 *
 * The photo link is a duplicate of the title link, so it is aria-hidden and out of the tab order.
 * Quick View / Compare / Wishlist are plain buttons with no behaviour (design only).
 *
 * @var array                                            $settings
 * @var \SHELFGRID\Blocks\Product_Compact_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'wc_get_product' ) ) {
	return;
}

$shelfgrid_query    = $block->get_query( 'query' );
$shelfgrid_products = [];
foreach ( $shelfgrid_query->posts as $shelfgrid_post ) {
	$shelfgrid_product = wc_get_product( $shelfgrid_post );
	if ( $shelfgrid_product && $shelfgrid_product->is_visible() ) {
		$shelfgrid_products[] = $shelfgrid_product;
	}
}

if ( ! $shelfgrid_products ) {
	if ( '' !== trim( (string) $settings['nothing_found'] ) ) {
		echo '<p class="shelfgrid-product-compact__empty">' . esc_html( $settings['nothing_found'] ) . '</p>';
	}
	return;
}

$shelfgrid_tag      = in_array( $settings['title_tag'], [ 'h2', 'h3', 'h4', 'h5', 'div' ], true ) ? $settings['title_tag'] : 'h3';
$shelfgrid_show_cart = 'yes' === $settings['show_cart'];
$shelfgrid_cart_bar  = $shelfgrid_show_cart && 'bar' === ( $settings['cart_position'] ?? 'foot' );

/**
 * Add-to-cart link: square icon (card foot) or full-width text bar (over the photo).
 * Simple in-stock products add by AJAX; others link to the product.
 */
$shelfgrid_cart_link = static function ( $product, $bar ) use ( $block, $settings ) {
	$simple = $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock();
	$inner  = $block->icon( 'bag' );
	if ( $bar ) {
		$text  = trim( (string) ( $settings['cart_text'] ?? '' ) );
		$text  = '' !== $text && $simple ? $text : $product->add_to_cart_text();
		$inner = '<span class="shelfgrid-product-compact__cart-text">' . esc_html( $text ) . '</span>' . $inner;
	}
	return sprintf(
		'<a href="%1$s" class="shelfgrid-product-compact__cart shelfgrid-d-inline-flex%2$s%3$s" data-product_id="%4$d" data-quantity="1" aria-label="%5$s" rel="nofollow">%6$s</a>',
		esc_url( $product->add_to_cart_url() ),
		$bar ? ' is-bar' : '',
		$simple ? ' add_to_cart_button ajax_add_to_cart' : '',
		(int) $product->get_id(),
		esc_attr( wp_strip_all_tags( $product->add_to_cart_description() ) ),
		$inner
	);
};
$shelfgrid_actions = [
	'quick-view' => [ 'Quick View', 'eye' ],
	'compare'    => [ 'Compare', 'compare' ],
	'wishlist'   => [ 'Add to Wishlist', 'heart' ],
];

echo '<div class="shelfgrid-product-compact__grid shelfgrid-d-grid">';
foreach ( $shelfgrid_products as $shelfgrid_product ) {
	$shelfgrid_id    = $shelfgrid_product->get_id();
	$shelfgrid_url   = $shelfgrid_product->get_permalink();
	$shelfgrid_name  = $shelfgrid_product->get_name();
	$shelfgrid_image = $shelfgrid_product->get_image( 'woocommerce_single', [ 'class' => 'shelfgrid-product-compact__img', 'alt' => esc_attr( $shelfgrid_name ), 'loading' => 'lazy' ] );
	$shelfgrid_hover = '';
	if ( 'yes' === $settings['hover_image'] ) {
		$shelfgrid_gallery = $shelfgrid_product->get_gallery_image_ids();
		if ( $shelfgrid_gallery ) {
			$shelfgrid_hover = wp_get_attachment_image( (int) $shelfgrid_gallery[0], 'woocommerce_single', false, [ 'class' => 'shelfgrid-product-compact__img is-hover', 'alt' => '', 'loading' => 'lazy' ] );
		}
	}

	printf( '<article class="shelfgrid-product-compact__card shelfgrid-d-flex%s">', $shelfgrid_hover ? ' has-hover-image' : '' );

	// Photo, labels, action buttons.
	echo '<div class="shelfgrid-product-compact__media">';
	printf(
		'<a class="shelfgrid-product-compact__media-link" href="%1$s" tabindex="-1" aria-hidden="true">%2$s%3$s</a>',
		esc_url( $shelfgrid_url ),
		$shelfgrid_image, // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
		$shelfgrid_hover // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
	);
	$shelfgrid_labels = $block->labels( $shelfgrid_product, $settings );
	if ( '' !== $shelfgrid_labels ) {
		echo '<div class="shelfgrid-product-compact__labels shelfgrid-d-flex">' . $shelfgrid_labels . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in labels().
	}
	if ( 'yes' === $settings['show_actions'] ) {
		echo '<div class="shelfgrid-product-compact__actions shelfgrid-d-flex">';
		foreach ( $shelfgrid_actions as $shelfgrid_key => $shelfgrid_action ) {
			printf(
				'<button type="button" class="shelfgrid-product-compact__action shelfgrid-d-inline-flex is-%1$s" data-tip="%2$s" aria-label="%3$s">%4$s</button>',
				esc_attr( $shelfgrid_key ),
				esc_attr( $shelfgrid_action[0] ),
				esc_attr( $shelfgrid_action[0] . ': ' . $shelfgrid_name ),
				$block->icon( $shelfgrid_action[1] ) // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG.
			);
		}
		echo '</div>';
	}
	if ( $shelfgrid_cart_bar ) {
		echo '<div class="shelfgrid-product-compact__cart-bar">' . $shelfgrid_cart_link( $shelfgrid_product, true ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the closure.
	}
	echo '</div>';

	// Text.
	echo '<div class="shelfgrid-product-compact__body shelfgrid-d-flex">';
	printf(
		'<%1$s class="shelfgrid-product-compact__title"><a href="%2$s">%3$s</a></%1$s>',
		esc_html( $shelfgrid_tag ),
		esc_url( $shelfgrid_url ),
		esc_html( $shelfgrid_name )
	);

	if ( 'yes' === $settings['show_rating'] && wc_review_ratings_enabled() ) {
		$shelfgrid_rating = (float) $shelfgrid_product->get_average_rating();
		$shelfgrid_count  = (int) $shelfgrid_product->get_review_count();
		if ( $shelfgrid_rating > 0 ) {
			printf(
				'<div class="shelfgrid-product-compact__rating shelfgrid-d-flex"><span class="shelfgrid-product-compact__stars" role="img" aria-label="%1$s" style="--shelfgrid-pg-rating:%2$s%%"></span><span class="shelfgrid-product-compact__count">(%3$d)</span></div>',
				/* translators: %s: rating */
				esc_attr( sprintf( 'Rated %s out of 5', number_format( $shelfgrid_rating, 2 ) ) ),
				esc_attr( round( $shelfgrid_rating / 5 * 100, 2 ) ),
				(int) $shelfgrid_count
			);
		}
	}

	$shelfgrid_price = $shelfgrid_product->get_price_html();
	if ( '' !== $shelfgrid_price ) {
		echo '<div class="shelfgrid-product-compact__price shelfgrid-d-flex">' . wp_kses_post( $shelfgrid_price ) . '</div>';
	}

	$shelfgrid_swatches = 'yes' === $settings['show_swatches'] ? $block->swatches( $shelfgrid_product, $settings['swatch_attribute'] ) : [];
	$shelfgrid_cart     = $shelfgrid_show_cart && ! $shelfgrid_cart_bar;
	if ( $shelfgrid_swatches || $shelfgrid_cart ) {
		echo '<div class="shelfgrid-product-compact__foot shelfgrid-d-flex">';
		if ( $shelfgrid_swatches ) {
			echo '<div class="shelfgrid-product-compact__swatches shelfgrid-d-flex" aria-label="Available colours">';
			foreach ( $shelfgrid_swatches as $shelfgrid_swatch ) {
				printf(
					'<span class="shelfgrid-product-compact__swatch shelfgrid-d-inline-flex" title="%1$s"><span style="--shelfgrid-pg-swatch:%2$s"></span><span class="screen-reader-text">%1$s</span></span>',
					esc_attr( $shelfgrid_swatch[0] ),
					esc_attr( $shelfgrid_swatch[1] )
				);
			}
			echo '</div>';
		}
		if ( $shelfgrid_cart ) {
			echo $shelfgrid_cart_link( $shelfgrid_product, false ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the closure.
		}
		echo '</div>';
	}
	echo '</div>';
	echo '</article>';
}
echo '</div>';
