<?php
/**
 * Swatches module: variation attributes as colour / image / button swatches instead of dropdowns.
 *
 * Shown where the QV Add to Cart block renders WooCommerce's form (Quick View popup and Theme
 * Builder product pages); the block passes its design settings through render_with(). Elsewhere
 * WooCommerce's dropdowns are untouched.
 *
 * WooCommerce's <select> stays (hidden) as the source of truth: a swatch sets its value and fires
 * change, and WooCommerce's variation script does the rest. assets/swatches.js mirrors back what
 * WooCommerce does to the options: options it removes (no matching variation) → is-unavailable,
 * all matching variations out of stock → is-oos.
 *
 * Type of an attribute's swatches, first that applies:
 *   1. product meta _shelfgrid_swatches[attribute].type (product → Swatches tab)
 *   2. global attribute: option shelfgrid_swatch_types[pa_x] (Products → Attributes → Swatch type)
 *   3. auto: name has "color" / "colour" and every value is a CSS colour name → color; else button
 * Per value: colour = product meta colours → term meta shelfgrid_swatch_color → the CSS colour name;
 * image = term meta shelfgrid_swatch_image → the first variation with that value that has its own photo.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Swatches;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Swatches {

	const OPTION     = 'shelfgrid_swatch_types';
	const META       = '_shelfgrid_swatches';
	const TERM_COLOR = 'shelfgrid_swatch_color';
	const TERM_IMAGE = 'shelfgrid_swatch_image';
	const SCRIPT     = 'shelfgrid-swatches';
	const STYLE      = 'shelfgrid-swatches';

	/** CSS named colours, for auto-detected colour attributes ("Navy", "Light Blue" …). */
	const CSS_COLORS = 'aliceblue antiquewhite aqua aquamarine azure beige bisque black blanchedalmond blue blueviolet brown burlywood cadetblue chartreuse chocolate coral cornflowerblue cornsilk crimson cyan darkblue darkcyan darkgoldenrod darkgray darkgreen darkgrey darkkhaki darkmagenta darkolivegreen darkorange darkorchid darkred darksalmon darkseagreen darkslateblue darkslategray darkslategrey darkturquoise darkviolet deeppink deepskyblue dimgray dimgrey dodgerblue firebrick floralwhite forestgreen fuchsia gainsboro ghostwhite gold goldenrod gray green greenyellow grey honeydew hotpink indianred indigo ivory khaki lavender lavenderblush lawngreen lemonchiffon lightblue lightcoral lightcyan lightgoldenrodyellow lightgray lightgreen lightgrey lightpink lightsalmon lightseagreen lightskyblue lightslategray lightslategrey lightsteelblue lightyellow lime limegreen linen magenta maroon mediumaquamarine mediumblue mediumorchid mediumpurple mediumseagreen mediumslateblue mediumspringgreen mediumturquoise mediumvioletred midnightblue mintcream mistyrose moccasin navajowhite navy oldlace olive olivedrab orange orangered orchid palegoldenrod palegreen paleturquoise palevioletred papayawhip peachpuff peru pink plum powderblue purple rebeccapurple red rosybrown royalblue saddlebrown salmon sandybrown seagreen seashell sienna silver skyblue slateblue slategray slategrey snow springgreen steelblue tan teal thistle tomato turquoise violet wheat white whitesmoke yellow yellowgreen';

	/** @var array|null QV Add to Cart design while it renders (null = no swatches). */
	private static $design = null;

	/** @var array product id => [ attribute => [ value => image id ] ] from variation photos. */
	private static $photos = [];

	public static function init() {
		add_action( 'init', [ __CLASS__, 'register_assets' ], 6 );
		add_filter( 'woocommerce_dropdown_variation_attribute_options_html', [ __CLASS__, 'dropdown_html' ], 20, 2 );

		// Admin: global attribute type, term colour / image, product Swatches tab.
		add_action( 'woocommerce_after_add_attribute_fields', [ __CLASS__, 'attribute_field' ] );
		add_action( 'woocommerce_after_edit_attribute_fields', [ __CLASS__, 'attribute_field' ] );
		add_action( 'woocommerce_attribute_added', [ __CLASS__, 'save_attribute' ], 10, 2 );
		add_action( 'woocommerce_attribute_updated', [ __CLASS__, 'save_attribute' ], 10, 2 );
		add_action( 'admin_init', [ __CLASS__, 'term_hooks' ] );
		add_filter( 'woocommerce_product_data_tabs', [ __CLASS__, 'product_tab' ] );
		add_action( 'woocommerce_product_data_panels', [ __CLASS__, 'product_panel' ] );
		add_action( 'woocommerce_process_product_meta', [ __CLASS__, 'save_product' ] );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'admin_assets' ] );
	}

	private static function url( $file ) {
		return SHELFGRID_SWATCHES_URL . 'includes/swatches/assets/' . $file;
	}

	public static function register_assets() {
		wp_register_style( self::STYLE, self::url( 'swatches.css' ), [ 'shelfgrid-bc-frontend' ], SHELFGRID_VERSION );
		wp_register_script( self::SCRIPT, self::url( 'swatches.js' ), [ 'jquery' ], SHELFGRID_VERSION, [ 'in_footer' => true ] );
	}

	/** @return array type => label. */
	public static function types() {
		return [
			'auto'   => __( 'Auto', 'shelfgrid' ),
			'color'  => __( 'Colour', 'shelfgrid' ),
			'image'  => __( 'Image', 'shelfgrid' ),
			'button' => __( 'Button', 'shelfgrid' ),
			'select' => __( 'Dropdown', 'shelfgrid' ),
		];
	}

	/**
	 * Renders $fn (WooCommerce's add-to-cart form) with swatches in this design.
	 *
	 * @param array    $design QV Add to Cart settings (sw_*).
	 * @param callable $fn     Prints the form.
	 */
	public static function render_with( array $design, callable $fn ) {
		$previous     = self::$design;
		self::$design = $design;
		try {
			$fn();
		} finally {
			self::$design = $previous;
		}
		if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			wp_enqueue_style( self::STYLE );
			wp_enqueue_script( self::SCRIPT );
		}
	}

	/* ---------------------------------------------------------------------
	 * Resolving types and values.
	 * ------------------------------------------------------------------ */

	/** @return string CSS colour name for a value, '' when it is not one. */
	public static function css_color( $value ) {
		$name = strtolower( preg_replace( '/[^a-z]/i', '', (string) $value ) );
		return '' !== $name && in_array( $name, explode( ' ', self::CSS_COLORS ), true ) ? $name : '';
	}

	/** @return array Product swatch settings: [ attribute => [ type, colors[ value => hex ] ] ]. */
	private static function product_settings( $product_id ) {
		$meta = get_post_meta( $product_id, self::META, true );
		return is_array( $meta ) ? $meta : [];
	}

	/**
	 * @param \WC_Product $product   Variable product.
	 * @param string      $attribute Attribute name (pa_color or a local "color").
	 * @param array       $values    [ [ value, label, term|null ] ].
	 * @return string color | image | button | select
	 */
	public static function type_for( \WC_Product $product, $attribute, array $values ) {
		$key  = sanitize_title( $attribute );
		$own  = self::product_settings( $product->get_id() )[ $key ]['type'] ?? 'auto';
		$type = 'auto' !== $own ? $own : ( taxonomy_exists( $attribute ) ? ( get_option( self::OPTION, [] )[ $attribute ] ?? 'auto' ) : 'auto' );
		if ( isset( self::types()[ $type ] ) && 'auto' !== $type ) {
			return $type;
		}
		$label = taxonomy_exists( $attribute ) ? wc_attribute_label( $attribute ) : $attribute;
		if ( preg_match( '/colou?r/i', $attribute . ' ' . $label ) ) {
			foreach ( $values as $v ) {
				if ( '' === self::value_color( $product, $attribute, $v ) ) {
					return 'button';
				}
			}
			return 'color';
		}
		return 'button';
	}

	/** @return string Colour for a value ('' none). */
	public static function value_color( \WC_Product $product, $attribute, array $v ) {
		$colors = self::product_settings( $product->get_id() )[ sanitize_title( $attribute ) ]['colors'] ?? [];
		if ( ! empty( $colors[ $v['value'] ] ) ) {
			return $colors[ $v['value'] ];
		}
		if ( $v['term'] ) {
			$hex = sanitize_hex_color( (string) get_term_meta( $v['term']->term_id, self::TERM_COLOR, true ) );
			if ( $hex ) {
				return $hex;
			}
		}
		return self::css_color( $v['label'] );
	}

	/** @return int Image for a value (term image, else a variation's own photo; 0 none). */
	public static function value_image( \WC_Product $product, $attribute, array $v ) {
		if ( $v['term'] ) {
			$id = (int) get_term_meta( $v['term']->term_id, self::TERM_IMAGE, true );
			if ( $id ) {
				return $id;
			}
		}
		$pid = $product->get_id();
		if ( ! isset( self::$photos[ $pid ] ) ) {
			self::$photos[ $pid ] = [];
			foreach ( $product->get_children() as $child_id ) {
				$variation = wc_get_product( $child_id );
				$image     = $variation ? (int) $variation->get_image_id( 'edit' ) : 0;
				if ( ! $image ) {
					continue;
				}
				foreach ( $variation->get_variation_attributes( false ) as $name => $value ) {
					if ( '' !== $value && ! isset( self::$photos[ $pid ][ $name ][ $value ] ) ) {
						self::$photos[ $pid ][ $name ][ $value ] = $image;
					}
				}
			}
		}
		$name = taxonomy_exists( $attribute ) ? $attribute : sanitize_title( $attribute );
		foreach ( self::$photos[ $pid ][ $name ] ?? [] as $value => $image ) {
			if ( (string) $value === (string) $v['value'] || sanitize_title( $value ) === sanitize_title( $v['value'] ) ) {
				return $image;
			}
		}
		return 0;
	}

	/** @return array [ [ value, label, term ] ] in WooCommerce's order. */
	private static function values( \WC_Product $product, $attribute ) {
		$options = $product->get_variation_attributes()[ $attribute ] ?? [];
		$out     = [];
		if ( taxonomy_exists( $attribute ) ) {
			foreach ( wc_get_product_terms( $product->get_id(), $attribute, [ 'fields' => 'all' ] ) as $term ) {
				if ( in_array( $term->slug, $options, true ) ) {
					$out[] = [ 'value' => $term->slug, 'label' => apply_filters( 'woocommerce_variation_option_name', $term->name, $term, $attribute, $product ), 'term' => $term ]; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
				}
			}
		} else {
			foreach ( $options as $option ) {
				$out[] = [ 'value' => $option, 'label' => apply_filters( 'woocommerce_variation_option_name', $option, null, $attribute, $product ), 'term' => null ]; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			}
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * Render.
	 * ------------------------------------------------------------------ */

	/** WooCommerce's <select>, hidden, followed by the swatches. */
	public static function dropdown_html( $html, $args ) {
		$d = self::$design;
		if ( ! $d || 'yes' !== ( $d['sw_enable'] ?? 'yes' ) || empty( $args['product'] ) || empty( $args['attribute'] ) ) {
			return $html;
		}
		$product   = $args['product'];
		$attribute = $args['attribute'];
		$values    = self::values( $product, $attribute );
		if ( ! $values ) {
			return $html;
		}
		$type = self::type_for( $product, $attribute, $values );
		if ( 'select' === $type ) {
			return $html;
		}
		$photos = 'yes' === ( $d['sw_photos'] ?? '' );
		$name   = $args['name'] ? $args['name'] : 'attribute_' . sanitize_title( $attribute );
		$label  = taxonomy_exists( $attribute ) ? wc_attribute_label( $attribute, $product ) : wc_attribute_label( $attribute, $product );

		$items = '';
		foreach ( $values as $v ) {
			$kind  = $type;
			$media = '';
			if ( 'image' === $type || ( 'color' === $type && $photos ) ) {
				$image = self::value_image( $product, $attribute, $v );
				if ( $image ) {
					$kind  = 'image';
					$media = '<span class="shelfgrid-sw__swatch">' . wp_get_attachment_image( $image, 'woocommerce_gallery_thumbnail', false, [ 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ] ) . '</span>';
				} elseif ( 'image' === $type ) {
					$kind = '' !== self::value_color( $product, $attribute, $v ) ? 'color' : 'button';
				}
			}
			if ( 'color' === $kind ) {
				$color = self::value_color( $product, $attribute, $v );
				if ( '' === $color ) {
					$kind = 'button';
				} else {
					$media = '<span class="shelfgrid-sw__swatch" style="--sw-color:' . esc_attr( $color ) . '"></span>';
				}
			}
			$items .= sprintf(
				'<button type="button" class="shelfgrid-sw__item shelfgrid-sw__item--%1$s" data-value="%2$s" role="radio" aria-checked="false" aria-label="%3$s"%4$s>%5$s<span class="shelfgrid-sw__label">%6$s</span></button>',
				esc_attr( $kind ),
				esc_attr( $v['value'] ),
				esc_attr( $v['label'] ),
				'button' !== $kind ? ' data-tip="' . esc_attr( $v['label'] ) . '"' : '',
				$media,
				esc_html( $v['label'] )
			);
		}

		// The select keeps WooCommerce's name / id / data-attribute_name; it is hidden, not removed.
		$html = preg_replace( '/<select\b/', '<select tabindex="-1" aria-hidden="true" data-shelfgrid-sw-source', $html, 1 );
		return '<div class="shelfgrid-sw-field" data-attribute_name="' . esc_attr( $name ) . '">' . $html
			. '<div class="shelfgrid-sw shelfgrid-d-flex shelfgrid-sw--' . esc_attr( $type ) . '" role="radiogroup" aria-label="' . esc_attr( $label ) . '">' . $items . '</div></div>';
	}

	/* ---------------------------------------------------------------------
	 * Admin.
	 * ------------------------------------------------------------------ */

	/** Products → Attributes (add / edit): Swatch type. */
	public static function attribute_field() {
		$current = 'auto';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which attribute the edit screen shows.
		$edit = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
		if ( $edit ) {
			$attr    = wc_get_attribute( $edit );
			$current = $attr ? ( get_option( self::OPTION, [] )[ $attr->slug ] ?? 'auto' ) : 'auto';
		}
		$select = '<select name="shelfgrid_swatch_type" id="shelfgrid_swatch_type">';
		foreach ( self::types() as $k => $label ) {
			$select .= '<option value="' . esc_attr( $k ) . '"' . selected( $current, $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		$select .= '</select>';
		$help    = esc_html__( 'How the ShelfGrid QV Add to Cart block shows this attribute. Colour and Image use each term\'s swatch colour / image (Configure terms). Auto: colours for colour-named terms, else buttons.', 'shelfgrid' );
		if ( $edit ) {
			echo '<tr class="form-field"><th scope="row" valign="top"><label for="shelfgrid_swatch_type">' . esc_html__( 'Swatch type', 'shelfgrid' ) . '</label></th><td>' . $select . '<p class="description">' . $help . '</p></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built above.
		} else {
			echo '<div class="form-field"><label for="shelfgrid_swatch_type">' . esc_html__( 'Swatch type', 'shelfgrid' ) . '</label>' . $select . '<p class="description">' . $help . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built above.
		}
	}

	public static function save_attribute( $id, $data ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce checks its attribute nonce first.
		if ( ! isset( $_POST['shelfgrid_swatch_type'] ) || ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		$type = sanitize_key( wp_unslash( $_POST['shelfgrid_swatch_type'] ) );
		// phpcs:enable
		$all = (array) get_option( self::OPTION, [] );
		$all[ wc_attribute_taxonomy_name( $data['attribute_name'] ) ] = isset( self::types()[ $type ] ) ? $type : 'auto';
		update_option( self::OPTION, $all, false );
	}

	/** Swatch colour + image fields on every global attribute's terms. */
	public static function term_hooks() {
		foreach ( wc_get_attribute_taxonomy_names() as $tax ) {
			add_action( $tax . '_add_form_fields', [ __CLASS__, 'term_add_fields' ] );
			add_action( $tax . '_edit_form_fields', [ __CLASS__, 'term_edit_fields' ] );
			add_action( 'created_' . $tax, [ __CLASS__, 'save_term' ] );
			add_action( 'edited_' . $tax, [ __CLASS__, 'save_term' ] );
			add_filter( 'manage_edit-' . $tax . '_columns', [ __CLASS__, 'term_columns' ] );
			add_filter( 'manage_' . $tax . '_custom_column', [ __CLASS__, 'term_column' ], 10, 3 );
		}
	}

	private static function term_inputs( $color, $image ) {
		$preview = $image ? wp_get_attachment_image( $image, 'thumbnail' ) : '';
		wp_nonce_field( 'shelfgrid_swatch_term', 'shelfgrid_swatch_term_nonce' );
		return [
			'<input type="text" class="shelfgrid-sw-color" name="shelfgrid_swatch_color" value="' . esc_attr( $color ) . '" data-default-color="">',
			'<span class="shelfgrid-sw-media" data-shelfgrid-sw-media><span class="shelfgrid-sw-media__preview">' . $preview . '</span>'
				. '<input type="hidden" name="shelfgrid_swatch_image" value="' . (int) $image . '">'
				. '<button type="button" class="button shelfgrid-sw-media__pick">' . esc_html__( 'Choose image', 'shelfgrid' ) . '</button> '
				. '<button type="button" class="button-link shelfgrid-sw-media__clear"' . ( $image ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'shelfgrid' ) . '</button></span>',
		];
	}

	public static function term_add_fields() {
		[ $color, $image ] = self::term_inputs( '', 0 );
		echo '<div class="form-field"><label>' . esc_html__( 'Swatch colour', 'shelfgrid' ) . '</label>' . $color . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<div class="form-field"><label>' . esc_html__( 'Swatch image', 'shelfgrid' ) . '</label>' . $image . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	public static function term_edit_fields( $term ) {
		[ $color, $image ] = self::term_inputs( (string) get_term_meta( $term->term_id, self::TERM_COLOR, true ), (int) get_term_meta( $term->term_id, self::TERM_IMAGE, true ) );
		echo '<tr class="form-field"><th scope="row">' . esc_html__( 'Swatch colour', 'shelfgrid' ) . '</th><td>' . $color . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<tr class="form-field"><th scope="row">' . esc_html__( 'Swatch image', 'shelfgrid' ) . '</th><td>' . $image . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	public static function save_term( $term_id ) {
		if ( ! isset( $_POST['shelfgrid_swatch_term_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['shelfgrid_swatch_term_nonce'] ), 'shelfgrid_swatch_term' ) || ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		$color = sanitize_hex_color( wp_unslash( $_POST['shelfgrid_swatch_color'] ?? '' ) );
		$image = absint( $_POST['shelfgrid_swatch_image'] ?? 0 );
		$color ? update_term_meta( $term_id, self::TERM_COLOR, $color ) : delete_term_meta( $term_id, self::TERM_COLOR );
		$image ? update_term_meta( $term_id, self::TERM_IMAGE, $image ) : delete_term_meta( $term_id, self::TERM_IMAGE );
	}

	public static function term_columns( $cols ) {
		return array_slice( $cols, 0, 1, true ) + [ 'shelfgrid_swatch' => __( 'Swatch', 'shelfgrid' ) ] + array_slice( $cols, 1, null, true );
	}

	public static function term_column( $out, $col, $term_id ) {
		if ( 'shelfgrid_swatch' !== $col ) {
			return $out;
		}
		$image = (int) get_term_meta( $term_id, self::TERM_IMAGE, true );
		$color = (string) get_term_meta( $term_id, self::TERM_COLOR, true );
		if ( $image ) {
			return wp_get_attachment_image( $image, [ 28, 28 ], false, [ 'style' => 'width:28px;height:28px;border-radius:50%;object-fit:cover' ] );
		}
		return $color ? '<span style="display:inline-block;width:24px;height:24px;border-radius:50%;box-shadow:inset 0 0 0 1px rgba(0,0,0,.15);background:' . esc_attr( $color ) . '"></span>' : '—';
	}

	/** Product data → Swatches: type per variation attribute, colours for local attribute values. */
	public static function product_tab( $tabs ) {
		$tabs['shelfgrid_swatches'] = [
			'label'    => __( 'Swatches', 'shelfgrid' ),
			'target'   => 'shelfgrid_swatches_data',
			'class'    => [ 'show_if_variable' ],
			'priority' => 65,
		];
		return $tabs;
	}

	public static function product_panel() {
		global $post;
		$product  = $post ? wc_get_product( $post->ID ) : null;
		$settings = $post ? self::product_settings( $post->ID ) : [];
		echo '<div id="shelfgrid_swatches_data" class="panel woocommerce_options_panel hidden">';
		wp_nonce_field( 'shelfgrid_swatch_product', 'shelfgrid_swatch_product_nonce' );
		$attrs = $product ? array_filter( $product->get_attributes(), static fn( $a ) => $a->get_variation() ) : [];
		if ( ! $attrs ) {
			echo '<p class="shelfgrid-sw-panel__empty">' . esc_html__( 'Add attributes "Used for variations" and save the product; then choose how the QV Add to Cart block shows them here.', 'shelfgrid' ) . '</p></div>';
			return;
		}
		echo '<p class="shelfgrid-sw-panel__intro">' . esc_html__( 'How the ShelfGrid QV Add to Cart block shows each variation attribute. Auto follows the global attribute\'s setting, else colour-named values become colours. Image uses each term\'s swatch image, else the photo of a variation with that value.', 'shelfgrid' ) . '</p>';
		foreach ( $attrs as $attr ) {
			$name = $attr->get_name();
			$key  = sanitize_title( $name );
			$type = $settings[ $key ]['type'] ?? 'auto';
			echo '<div class="options_group shelfgrid-sw-panel__attr">';
			echo '<p class="form-field"><label for="shelfgrid_sw_type_' . esc_attr( $key ) . '"><strong>' . esc_html( wc_attribute_label( $name ) ) . '</strong></label>';
			echo '<select id="shelfgrid_sw_type_' . esc_attr( $key ) . '" name="shelfgrid_swatches[' . esc_attr( $key ) . '][type]">';
			foreach ( self::types() as $k => $label ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $type, $k, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select></p>';
			if ( ! $attr->is_taxonomy() ) {
				echo '<div class="shelfgrid-sw-panel__colors">';
				foreach ( $attr->get_options() as $option ) {
					$value = $settings[ $key ]['colors'][ $option ] ?? '';
					echo '<p class="form-field"><label>' . esc_html( $option ) . '</label><input type="text" class="shelfgrid-sw-color" name="shelfgrid_swatches[' . esc_attr( $key ) . '][colors][' . esc_attr( $option ) . ']" value="' . esc_attr( $value ) . '" data-default-color="" placeholder="' . esc_attr( self::css_color( $option ) ) . '"></p>';
				}
				echo '<p class="description">' . esc_html__( 'Colours for this product\'s own values (empty = the colour name, e.g. "Navy").', 'shelfgrid' ) . '</p></div>';
			} else {
				echo '<p class="description">' . esc_html__( 'Colours and images for global attributes are set on their terms (Products → Attributes → Configure terms).', 'shelfgrid' ) . '</p>';
			}
			echo '</div>';
		}
		echo '</div>';
	}

	public static function save_product( $post_id ) {
		if ( ! isset( $_POST['shelfgrid_swatch_product_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['shelfgrid_swatch_product_nonce'] ), 'shelfgrid_swatch_product' ) ) {
			return;
		}
		$raw = isset( $_POST['shelfgrid_swatches'] ) && is_array( $_POST['shelfgrid_swatches'] ) ? wp_unslash( $_POST['shelfgrid_swatches'] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized below.
		$out = [];
		foreach ( $raw as $key => $row ) {
			$type   = sanitize_key( $row['type'] ?? 'auto' );
			$colors = [];
			foreach ( (array) ( $row['colors'] ?? [] ) as $value => $hex ) {
				$hex = sanitize_hex_color( (string) $hex );
				if ( $hex ) {
					$colors[ sanitize_text_field( (string) $value ) ] = $hex;
				}
			}
			$out[ sanitize_title( $key ) ] = [ 'type' => isset( self::types()[ $type ] ) ? $type : 'auto', 'colors' => $colors ];
		}
		$out ? update_post_meta( $post_id, self::META, $out ) : delete_post_meta( $post_id, self::META );
	}

	public static function admin_assets() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return;
		}
		$product = 'product' === $screen->post_type && 'post' === $screen->base;
		$terms   = 'edit-tags' === $screen->base || 'term' === $screen->base ? 0 === strpos( (string) $screen->taxonomy, 'pa_' ) : false;
		if ( ! $product && ! $terms ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_media();
		wp_enqueue_style( 'shelfgrid-swatches-admin', self::url( 'swatches-admin.css' ), [], SHELFGRID_VERSION );
		wp_enqueue_script( 'shelfgrid-swatches-admin', self::url( 'swatches-admin.js' ), [ 'jquery', 'wp-color-picker' ], SHELFGRID_VERSION, true );
	}
}
