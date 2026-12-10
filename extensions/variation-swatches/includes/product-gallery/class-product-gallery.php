<?php
/**
 * Product Gallery module: the gallery the QV Gallery block renders (popup and Theme Builder
 * product pages), plus per-variation galleries.
 *
 *   Engines   flex    WooCommerce's bundled FlexSlider (wc-flexslider), with its own thumbnail
 *                     row wired in as FlexSlider manualControls (rendered by PHP, so nothing
 *                     shifts when the slider starts), hover zoom (wc-zoom) and a PhotoSwipe
 *                     lightbox (wc-photoswipe)
 *             grid    every photo in a CSS grid (columns / gap / wide first photo are block CSS
 *                     vars and classes), optionally capped with a "+N" tile that opens the
 *                     lightbox; a scroll-snap row on phones; hover zoom and lightbox as above
 *             simple  one photo + thumbnail buttons, no slider script
 *   Variation galleries
 *             variation meta _shelfgrid_gallery (attachment ids, csv), edited in each variation's
 *             panel. A variation's images = its own image + its gallery (no gallery: its own
 *             image + the product's other photos). They ride in WooCommerce's variation JSON
 *             (woocommerce_available_variation → shelfgrid_gallery), so picking a variation swaps
 *             the gallery with no request; above WooCommerce's AJAX threshold they come with its
 *             own get_variation response. Measured: inline 0 requests vs wc-ajax
 *             ~310 ms and REST ~450 ms per pick.
 *   Speed     the first photo is eager with fetchpriority high, the rest and every thumbnail
 *             lazy + async decoding; zoom loads the full-size file on first hover only; the
 *             swatches prefetch a variation's first photo on hover / focus (swatches.js).
 *
 * The JS (assets/product-gallery.js) swaps galleries through $.fn.wc_variations_image_update,
 * which WooCommerce calls on found_variation and reset.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Product_Gallery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Gallery {

	const META   = '_shelfgrid_gallery';
	const SCRIPT = 'shelfgrid-product-gallery';
	const STYLE  = 'shelfgrid-product-gallery';

	/** @var bool A lightbox gallery was rendered on this page: print PhotoSwipe's markup in the footer. */
	private static $needs_pswp = false;

	/** @var array attachment id => image data, per request. */
	private static $cache = [];

	public static function init() {
		add_action( 'init', [ __CLASS__, 'register_assets' ], 6 );
		add_filter( 'woocommerce_available_variation', [ __CLASS__, 'variation_data' ], 10, 3 );
		add_action( 'woocommerce_product_after_variable_attributes', [ __CLASS__, 'variation_field' ], 10, 3 );
		add_action( 'woocommerce_save_product_variation', [ __CLASS__, 'save_variation' ], 10, 2 );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'admin_assets' ] );
		add_action( 'wp_footer', [ __CLASS__, 'photoswipe_footer' ], 20 );
	}

	private static function url( $file ) {
		return SHELFGRID_SWATCHES_URL . 'includes/product-gallery/assets/' . $file;
	}

	/**
	 * WooCommerce registers FlexSlider, zoom and PhotoSwipe only on wp_enqueue_scripts, which a
	 * wc-ajax request (the Quick View popup) never runs: register the same files when missing.
	 */
	public static function register_assets() {
		$wc  = untrailingslashit( WC()->plugin_url() ) . '/assets/';
		$min = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
		$ver = defined( 'WC_VERSION' ) ? WC_VERSION : null;
		$js  = [
			'wc-flexslider'            => [ 'js/flexslider/jquery.flexslider' . $min . '.js', [ 'jquery' ] ],
			'wc-zoom'                  => [ 'js/zoom/jquery.zoom' . $min . '.js', [ 'jquery' ] ],
			'wc-photoswipe'            => [ 'js/photoswipe/photoswipe' . $min . '.js', [] ],
			'wc-photoswipe-ui-default' => [ 'js/photoswipe/photoswipe-ui-default' . $min . '.js', [ 'wc-photoswipe' ] ],
		];
		foreach ( $js as $handle => [ $file, $deps ] ) {
			if ( ! wp_script_is( $handle, 'registered' ) ) {
				wp_register_script( $handle, $wc . $file, $deps, $ver, [ 'in_footer' => true ] );
			}
		}
		if ( ! wp_style_is( 'photoswipe', 'registered' ) ) {
			wp_register_style( 'photoswipe', $wc . 'css/photoswipe/photoswipe.min.css', [], $ver );
		}
		if ( ! wp_style_is( 'photoswipe-default-skin', 'registered' ) ) {
			wp_register_style( 'photoswipe-default-skin', $wc . 'css/photoswipe/default-skin/default-skin.min.css', [ 'photoswipe' ], $ver );
		}
		wp_register_style( self::STYLE, self::url( 'product-gallery.css' ), [ 'shelfgrid-bc-frontend' ], SHELFGRID_VERSION );
		wp_register_script( self::SCRIPT, self::url( 'product-gallery.js' ), [ 'jquery' ], SHELFGRID_VERSION . '.' . filemtime( __DIR__ . '/assets/product-gallery.js' ), [ 'in_footer' => true ] );
	}

	/* ---------------------------------------------------------------------
	 * Images.
	 * ------------------------------------------------------------------ */

	/** @return int[] Featured image, then gallery images. */
	public static function product_ids( \WC_Product $product ) {
		$ids = array_merge( [ (int) $product->get_image_id() ], array_map( 'intval', $product->get_gallery_image_ids() ) );
		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/** @return int[] A variation's gallery ids (meta), in order. */
	public static function variation_gallery_ids( $variation_id ) {
		return array_values( array_unique( array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $variation_id, self::META, true ) ) ) ) ) );
	}

	/**
	 * A variation's photos: own image + its gallery; with no gallery, own image + the product's
	 * other photos. [] when it has neither (it shows the product's gallery).
	 *
	 * @return int[]
	 */
	public static function variation_ids( \WC_Product $variation, \WC_Product $parent ) {
		$own     = (int) $variation->get_image_id( 'edit' ); // 0 when inherited from the parent.
		$gallery = self::variation_gallery_ids( $variation->get_id() );
		if ( ! $own && ! $gallery ) {
			return [];
		}
		$ids = $gallery ? array_merge( [ $own ], $gallery ) : array_merge( [ $own ], self::product_ids( $parent ) );
		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/** @return array|null One image for the JS (sizes the gallery shows). */
	public static function image_data( $id ) {
		$id = (int) $id;
		if ( isset( self::$cache[ $id ] ) ) {
			return self::$cache[ $id ];
		}
		$main = wp_get_attachment_image_src( $id, 'woocommerce_single' );
		if ( ! $main ) {
			return self::$cache[ $id ] = null;
		}
		$full  = wp_get_attachment_image_src( $id, 'full' );
		$thumb = wp_get_attachment_image_src( $id, 'woocommerce_gallery_thumbnail' );
		return self::$cache[ $id ] = [
			'id'     => $id,
			'src'    => $main[0],
			'w'      => (int) $main[1],
			'h'      => (int) $main[2],
			'srcset' => (string) wp_get_attachment_image_srcset( $id, 'woocommerce_single' ),
			'sizes'  => (string) wp_get_attachment_image_sizes( $id, 'woocommerce_single' ),
			'full'   => $full ? $full[0] : $main[0],
			'fw'     => $full ? (int) $full[1] : (int) $main[1],
			'fh'     => $full ? (int) $full[2] : (int) $main[2],
			'thumb'  => $thumb ? $thumb[0] : $main[0],
			'alt'    => trim( wp_strip_all_tags( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ),
		];
	}

	/** @return bool Does any variation bring its own photos (so the thumbnail layout must be reserved)? */
	public static function has_variation_images( \WC_Product $product ) {
		if ( ! $product->is_type( 'variable' ) ) {
			return false;
		}
		foreach ( $product->get_children() as $child_id ) {
			if ( get_post_meta( $child_id, '_thumbnail_id', true ) || get_post_meta( $child_id, self::META, true ) ) {
				return true;
			}
		}
		return false;
	}

	/** Variation JSON: the variation's photos as shelfgrid_gallery (absent = the product's gallery). */
	public static function variation_data( $data, $product, $variation ) {
		$ids = self::variation_ids( $variation, $product );
		if ( $ids ) {
			$data['shelfgrid_gallery'] = array_values( array_filter( array_map( [ __CLASS__, 'image_data' ], $ids ) ) );
		}
		return $data;
	}

	/* ---------------------------------------------------------------------
	 * Render.
	 * ------------------------------------------------------------------ */

	/** Sale percentage label ("-20%"), '' when not on sale. */
	public static function sale_label( \WC_Product $product ) {
		if ( ! $product->is_on_sale() ) {
			return '';
		}
		$max = 0;
		$set = $product->is_type( 'variable' ) ? $product->get_children() : [ $product->get_id() ];
		foreach ( $set as $id ) {
			$p = $product->get_id() === $id ? $product : wc_get_product( $id );
			if ( $p && $p->is_on_sale() && (float) $p->get_regular_price() > 0 ) {
				$max = max( $max, round( 100 - (float) $p->get_sale_price() / (float) $p->get_regular_price() * 100 ) );
			}
		}
		return $max > 0 ? '-' . $max . '%' : __( 'Sale', 'shelfgrid' );
	}

	private static function on( array $s, $key, $default = 'yes' ) {
		return 'yes' === ( $s[ $key ] ?? $default );
	}

	/**
	 * Gallery markup and its assets.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $s       QV Gallery settings (engine, image_size, thumbs, arrows, dots, zoom, lightbox, animation, badge, variations).
	 * @return string
	 */
	public static function render( \WC_Product $product, array $s ) {
		$ids    = self::product_ids( $product );
		$engine = in_array( $s['engine'] ?? 'flex', [ 'flex', 'grid', 'simple' ], true ) ? $s['engine'] : 'flex';
		$size   = in_array( $s['image_size'] ?? '', get_intermediate_image_sizes(), true ) || 'full' === ( $s['image_size'] ?? '' ) ? $s['image_size'] : 'woocommerce_single';
		$editor = \SHELFGRID_BC\Plugin::is_editor_preview();
		$many   = count( $ids ) > 1 || ( $product->is_type( 'variable' ) && self::on( $s, 'variations' ) );
		// Variations with photos: keep the thumbnail column / row from the start, so swapping
		// between a 3-photo and a 1-photo variation never moves the layout.
		$reserve = self::on( $s, 'thumbs' ) && ( count( $ids ) > 1 || ( self::on( $s, 'variations' ) && self::has_variation_images( $product ) ) );
		$config = [
			'engine'     => $engine,
			'thumbs'     => self::on( $s, 'thumbs' ),
			'arrows'     => self::on( $s, 'arrows' ),
			'dots'       => self::on( $s, 'dots', '' ),
			'zoom'       => 'simple' !== $engine && self::on( $s, 'zoom' ),
			'lightbox'   => 'simple' !== $engine && self::on( $s, 'lightbox' ),
			'row'        => 'grid' === $engine && self::on( $s, 'grid_row', '' ),
			'limit'      => 'grid' === $engine && ! self::on( $s, 'grid_row', '' ) ? max( 0, (int) ( $s['grid_limit'] ?? 0 ) ) : 0,
			'animation'  => 'fade' === ( $s['animation'] ?? 'slide' ) ? 'fade' : 'slide',
			'variations' => self::on( $s, 'variations' ),
			'size'       => $size,
		];

		if ( ! $editor ) {
			wp_enqueue_style( self::STYLE );
			wp_enqueue_script( self::SCRIPT );
			if ( 'flex' === $engine && $many ) {
				wp_enqueue_script( 'wc-flexslider' );
			}
			if ( $config['zoom'] ) {
				wp_enqueue_script( 'wc-zoom' );
			}
			if ( $config['lightbox'] ) {
				wp_enqueue_script( 'wc-photoswipe-ui-default' );
				wp_enqueue_style( 'photoswipe-default-skin' );
				self::$needs_pswp = true;
			}
		}

		$badge = '';
		if ( self::on( $s, 'badge' ) && '' !== ( $label = self::sale_label( $product ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
			$badge = '<span class="shelfgrid-qvg__badge shelfgrid-pg__badge">' . esc_html( $label ) . '</span>';
		}
		if ( self::on( $s, 'badge_hot', '' ) && $product->is_featured() && '' !== trim( (string) ( $s['hot_text'] ?? '' ) ) ) {
			$badge .= '<span class="shelfgrid-qvg__badge shelfgrid-qvg__badge--hot shelfgrid-pg__badge">' . esc_html( $s['hot_text'] ) . '</span>';
		}
		if ( '' !== $badge ) {
			$badge = '<span class="shelfgrid-qvg__badges shelfgrid-d-flex">' . $badge . '</span>';
		}
		if ( ! $ids ) {
			return '<div class="shelfgrid-pg shelfgrid-pg--empty"><div class="shelfgrid-pg__stage shelfgrid-qvg__stage">' . $badge . wc_placeholder_img( $size, [ 'class' => 'shelfgrid-pg__img shelfgrid-qvg__img' ] ) . '</div></div>';
		}
		if ( 'grid' === $engine ) {
			$html = self::render_grid( $product, $ids, $size, $config, $badge, max( 1, (int) ( $s['grid_columns'] ?? 2 ) ) );
		} elseif ( 'simple' === $engine ) {
			$html = self::render_simple( $product, $ids, $size, $config, $badge, $reserve );
		} else {
			$html = self::render_flex( $product, $ids, $size, $config, $badge, $reserve );
		}

		// The popup is a modal <dialog> (top layer): PhotoSwipe's overlay must be inside it.
		if ( $config['lightbox'] && wp_doing_ajax() ) {
			$html .= self::photoswipe_markup();
		}
		return $html;
	}

	/** <img> for a slide / the stage: the first eager + high priority, the rest lazy. */
	private static function img( $id, $size, $alt, $first, $class ) {
		return wp_get_attachment_image(
			$id,
			$size,
			false,
			[
				'class'         => $class,
				'alt'           => $alt,
				'loading'       => $first ? 'eager' : 'lazy',
				'decoding'      => $first ? 'auto' : 'async',
				'fetchpriority' => $first ? 'high' : 'low',
			]
		);
	}

	private static function thumb_img( $id, $first ) {
		return wp_get_attachment_image( $id, 'woocommerce_gallery_thumbnail', false, [ 'alt' => '', 'loading' => $first ? 'eager' : 'lazy', 'decoding' => 'async' ] );
	}

	private static function root_attrs( $engine, array $config, $extra_class = '' ) {
		return 'class="shelfgrid-pg shelfgrid-pg--' . esc_attr( $engine ) . ( $extra_class ? ' ' . esc_attr( $extra_class ) : '' ) . '" data-shelfgrid-gallery="' . esc_attr( wp_json_encode( $config ) ) . '"';
	}

	/** FlexSlider markup: .slides > li, plus the thumbnail row FlexSlider uses as manualControls. */
	private static function render_flex( \WC_Product $product, array $ids, $size, array $config, $badge, $reserve ) {
		$alt    = $product->get_name();
		$slides = '';
		$thumbs = '';
		foreach ( $ids as $i => $id ) {
			$full    = wp_get_attachment_image_src( $id, 'full' );
			$slides .= '<li class="shelfgrid-pg__slide">'
				. '<a class="shelfgrid-pg__link" href="' . esc_url( $full ? $full[0] : '' ) . '" data-w="' . (int) ( $full[1] ?? 0 ) . '" data-h="' . (int) ( $full[2] ?? 0 ) . '"' . ( $config['lightbox'] ? '' : ' tabindex="-1"' ) . '>'
				. self::img( $id, $size, 0 === $i ? $alt : '', 0 === $i, 'shelfgrid-pg__img' )
				. '</a></li>';
			$thumbs .= '<li class="shelfgrid-pg__thumb' . ( 0 === $i ? ' flex-active' : '' ) . '"><button type="button" aria-label="' . esc_attr( sprintf( /* translators: 1: image number, 2: image count. */ __( 'Show image %1$d of %2$d', 'shelfgrid' ), $i + 1, count( $ids ) ) ) . '">' . self::thumb_img( $id, $i < 5 ) . '</button></li>';
		}
		$expand = $config['lightbox'] ? '<button type="button" class="shelfgrid-pg__expand" aria-label="' . esc_attr__( 'View full-screen', 'shelfgrid' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/></svg></button>' : '';
		$html   = '<div ' . self::root_attrs( 'flex', $config, $reserve ? 'has-thumbs' : '' ) . '>';
		$html  .= '<div class="shelfgrid-pg__main">' . $badge . $expand . '<div class="shelfgrid-pg__slider"><ul class="slides">' . $slides . '</ul></div></div>';
		if ( $config['thumbs'] ) {
			$html .= '<ol class="shelfgrid-pg__thumbs shelfgrid-d-flex"' . ( $reserve ? '' : ' hidden' ) . '>' . $thumbs . '</ol>';
		}
		return $html . '</div>';
	}

	/**
	 * Every photo in a grid. The first row loads eagerly (the first photo at high priority), the rest
	 * lazily. With a limit, the last shown cell carries "+N" and the hidden photos stay in the
	 * markup (hidden) so the lightbox can show them.
	 */
	private static function render_grid( \WC_Product $product, array $ids, $size, array $config, $badge, $cols ) {
		$alt   = $product->get_name();
		$limit = $config['limit'] && $config['limit'] < count( $ids ) ? $config['limit'] : 0;
		$cells = '';
		foreach ( $ids as $i => $id ) {
			$full   = wp_get_attachment_image_src( $id, 'full' );
			$hidden = $limit && $i >= $limit;
			$more   = $limit && $i === $limit - 1 ? '<span class="shelfgrid-pg__more shelfgrid-d-flex">+' . ( count( $ids ) - $limit ) . '</span>' : '';
			$img    = wp_get_attachment_image(
				$id,
				$size,
				false,
				[
					'class'         => 'shelfgrid-pg__img',
					'alt'           => 0 === $i ? $alt : '',
					'loading'       => $i < $cols ? 'eager' : 'lazy',
					'decoding'      => 0 === $i ? 'auto' : 'async',
					'fetchpriority' => 0 === $i ? 'high' : 'low',
				]
			);
			$cells .= '<li class="shelfgrid-pg__slide shelfgrid-pg__cell"' . ( $hidden ? ' hidden' : '' ) . '>'
				. '<a class="shelfgrid-pg__link" href="' . esc_url( $full ? $full[0] : '' ) . '" data-w="' . (int) ( $full[1] ?? 0 ) . '" data-h="' . (int) ( $full[2] ?? 0 ) . '"' . ( $config['lightbox'] ? '' : ' tabindex="-1"' ) . '>'
				. $img . $more . '</a></li>';
		}
		// Row: the photos scroll sideways, N in view; these step through them (product-gallery.js).
		$nav = '';
		if ( ! empty( $config['row'] ) && count( $ids ) > 1 ) {
			$nav = '<button type="button" class="shelfgrid-pg__row-nav shelfgrid-pg__row-nav--prev" data-shelfgrid-pg-step="-1" aria-label="' . esc_attr__( 'Previous images', 'shelfgrid' ) . '" disabled><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></button>'
				. '<button type="button" class="shelfgrid-pg__row-nav shelfgrid-pg__row-nav--next" data-shelfgrid-pg-step="1" aria-label="' . esc_attr__( 'Next images', 'shelfgrid' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></button>';
		}
		return '<div ' . self::root_attrs( 'grid', $config, 'is-ready' ) . '><div class="shelfgrid-pg__main">' . $badge . '<ul class="shelfgrid-pg__grid">' . $cells . '</ul>' . $nav . '</div></div>';
	}

	/** One photo + thumbnail buttons (the original QV Gallery). */
	private static function render_simple( \WC_Product $product, array $ids, $size, array $config, $badge, $reserve ) {
		$html  = '<div ' . self::root_attrs( 'simple', $config, 'shelfgrid-qvg shelfgrid-d-flex' ) . ' data-shelfgrid-qvg>';
		$html .= '<div class="shelfgrid-qvg__stage">' . $badge . self::img( $ids[0], $size, $product->get_name(), true, 'shelfgrid-qvg__img' );
		$nav   = $config['arrows'] && count( $ids ) > 1;
		$html .= '<button type="button" class="shelfgrid-qvg__nav shelfgrid-qvg__nav--prev" data-shelfgrid-qvg-step="-1" aria-label="' . esc_attr__( 'Previous image', 'shelfgrid' ) . '"' . ( $nav ? '' : ' hidden' ) . '><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></button>';
		$html .= '<button type="button" class="shelfgrid-qvg__nav shelfgrid-qvg__nav--next" data-shelfgrid-qvg-step="1" aria-label="' . esc_attr__( 'Next image', 'shelfgrid' ) . '"' . ( $nav ? '' : ' hidden' ) . '><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></button>';
		$html .= '</div>';
		if ( $config['thumbs'] ) {
			$html .= '<div class="shelfgrid-qvg__thumbs shelfgrid-d-flex"' . ( $reserve ? '' : ' hidden' ) . '>';
			foreach ( $ids as $i => $id ) {
				$src   = wp_get_attachment_image_src( $id, $size );
				$html .= sprintf(
					'<button type="button" class="shelfgrid-qvg__thumb%1$s" data-src="%2$s" data-srcset="%3$s" aria-label="%4$s" aria-pressed="%5$s">%6$s</button>',
					0 === $i ? ' is-active' : '',
					esc_url( $src ? $src[0] : '' ),
					esc_attr( (string) wp_get_attachment_image_srcset( $id, $size ) ),
					/* translators: 1: image number, 2: image count. */
					esc_attr( sprintf( __( 'Show image %1$d of %2$d', 'shelfgrid' ), $i + 1, count( $ids ) ) ),
					0 === $i ? 'true' : 'false',
					self::thumb_img( $id, $i < 5 )
				);
			}
			$html .= '</div>';
		}
		return $html . '</div>';
	}

	/** @return string WooCommerce's PhotoSwipe overlay markup. */
	private static function photoswipe_markup() {
		ob_start();
		wc_get_template( 'single-product/photoswipe.php' );
		return ob_get_clean();
	}

	/** Product pages: PhotoSwipe's overlay once, unless WooCommerce (theme lightbox support) prints it already. */
	public static function photoswipe_footer() {
		if ( self::$needs_pswp && ! has_action( 'wp_footer', 'woocommerce_photoswipe' ) ) {
			echo self::photoswipe_markup(); // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce template.
		}
	}

	/* ---------------------------------------------------------------------
	 * Admin: a gallery per variation.
	 * ------------------------------------------------------------------ */

	public static function variation_field( $loop, $variation_data, $variation ) {
		$ids = self::variation_gallery_ids( $variation->ID );
		echo '<div class="form-row form-row-full shelfgrid-vg" data-shelfgrid-vg>';
		echo '<p class="shelfgrid-vg__title"><strong>' . esc_html__( 'Variation gallery', 'shelfgrid' ) . '</strong> <span class="description">' . esc_html__( 'Shown with the variation image when this variation is picked (QV Gallery block). Drag to reorder.', 'shelfgrid' ) . '</span></p>';
		echo '<ul class="shelfgrid-vg__list">';
		foreach ( $ids as $id ) {
			echo '<li data-id="' . (int) $id . '">' . wp_get_attachment_image( $id, 'thumbnail' ) . '<button type="button" class="shelfgrid-vg__remove" aria-label="' . esc_attr__( 'Remove image', 'shelfgrid' ) . '">×</button></li>';
		}
		echo '</ul>';
		echo '<input type="hidden" class="shelfgrid-vg__ids" name="shelfgrid_variation_gallery[' . (int) $loop . ']" value="' . esc_attr( implode( ',', $ids ) ) . '">';
		echo '<button type="button" class="button shelfgrid-vg__add">' . esc_html__( 'Add gallery images', 'shelfgrid' ) . '</button>';
		echo '</div>';
	}

	public static function save_variation( $variation_id, $i ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checks the save-variations nonce before this action.
		if ( ! isset( $_POST['shelfgrid_variation_gallery'][ $i ] ) ) {
			return;
		}
		$ids = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['shelfgrid_variation_gallery'][ $i ] ) ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( $ids ) {
			update_post_meta( $variation_id, self::META, implode( ',', array_unique( $ids ) ) );
		} else {
			delete_post_meta( $variation_id, self::META );
		}
	}

	public static function admin_assets() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'product' !== $screen->post_type || 'post' !== $screen->base ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'shelfgrid-gallery-admin', self::url( 'gallery-admin.css' ), [], SHELFGRID_VERSION );
		wp_enqueue_script( 'shelfgrid-gallery-admin', self::url( 'gallery-admin.js' ), [ 'jquery', 'jquery-ui-sortable' ], SHELFGRID_VERSION, true );
	}
}
