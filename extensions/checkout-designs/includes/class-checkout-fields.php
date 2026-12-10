<?php
/**
 * Checkout fields editor: the Checkout Fields block's repeater rows become WooCommerce checkout
 * fields. Each design's rows are compiled to post meta when it is saved (Checkout_Designs), and
 * the woocommerce_checkout_fields filter applies the design in use, so WooCommerce itself renders,
 * localises (labels / required / states per country), validates and saves them.
 *
 * Row: key, type, label, placeholder, required, width / width_mobile (12-column grid), options,
 * default, description, validate, enabled. Core keys keep WooCommerce's own arguments
 * (autocomplete, validation, address-field classes) and only take what the row changes.
 *
 * New field types: heading and paragraph (not inputs), multicheck (checkbox group, stored as
 * "a, b"), multiselect (dropdown with several choices), toggle (a checkbox drawn as a switch),
 * radio cards or plain radio buttons, slider (range), colour picker, website (URL), date, time,
 * date & time, month, week, number, hidden. Min / max / step and a character limit per row.
 * Widths: desktop, tablet (container ≤ 760px, optional) and phone (container ≤ 520px).
 * Values of custom fields are saved to the order (meta + a labelled snapshot shown in the order
 * screen, emails and the thank-you page).
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Checkout_Fields {

	const SNAPSHOT = '_shelfgrid_checkout_fields';

	const TYPES = [
		'text'       => 'Text',
		'email'      => 'Email',
		'tel'        => 'Phone',
		'url'        => 'Website (URL)',
		'number'     => 'Number',
		'range'      => 'Slider (range)',
		'textarea'   => 'Paragraph text',
		'select'     => 'Dropdown',
		'multiselect' => 'Dropdown (several)',
		'radio'      => 'Radio cards',
		'radio_list' => 'Radio buttons',
		'multicheck' => 'Checkboxes (several)',
		'checkbox'   => 'Single checkbox',
		'toggle'     => 'Toggle switch',
		'date'       => 'Date',
		'time'       => 'Time',
		'datetime-local' => 'Date & time',
		'month'      => 'Month',
		'week'       => 'Week',
		'color'      => 'Colour picker',
		'country'    => 'Country',
		'state'      => 'State / County',
		'heading'    => 'Section heading',
		'paragraph'  => 'Note (text only)',
		'hidden'     => 'Hidden',
	];

	const WIDTHS = [ '100' => 'Full', '75' => '3/4', '66' => '2/3', '50' => '1/2', '33' => '1/3', '25' => '1/4' ];

	/** Address keys whose "required" WooCommerce sets per country: a row may relax it, never force it. */
	const LOCALE_KEYS = [ 'country', 'state', 'postcode', 'city', 'address_1', 'address_2' ];

	const DECORATIVE = [ 'heading', 'paragraph' ];

	public static function init() {
		add_filter( 'woocommerce_checkout_fields', [ __CLASS__, 'filter_fields' ], 20 );
		add_filter( 'woocommerce_checkout_posted_data', [ __CLASS__, 'posted_data' ] );
		add_filter( 'woocommerce_get_script_data', [ __CLASS__, 'keep_design_order' ], 10, 2 );
		foreach ( [ 'shelfgrid_heading', 'shelfgrid_paragraph', 'shelfgrid_multicheck', 'shelfgrid_multiselect', 'shelfgrid_color', 'shelfgrid_range' ] as $type ) {
			add_filter( 'woocommerce_form_field_' . $type, [ __CLASS__, 'render_custom' ], 10, 4 );
		}
		add_action( 'woocommerce_after_checkout_validation', [ __CLASS__, 'validate' ], 10, 2 );
		add_action( 'woocommerce_checkout_create_order', [ __CLASS__, 'save_to_order' ], 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_order_details', [ __CLASS__, 'admin_order' ] );
		add_filter( 'woocommerce_email_order_meta_fields', [ __CLASS__, 'email_fields' ], 10, 3 );
		add_action( 'woocommerce_order_details_after_customer_details', [ __CLASS__, 'thankyou' ] );
	}

	/* ---------------------------------------------------------------------
	 * Defaults (the repeater's starting rows).
	 * ------------------------------------------------------------------ */

	private static function row( $key, $type, $label, $width = '100', array $extra = [] ) {
		return $extra + [
			'_id'          => substr( md5( $key ), 0, 7 ),
			'key'          => $key,
			'type'         => $type,
			'label'        => $label,
			'placeholder'  => '',
			'required'     => 'yes',
			'width'        => $width,
			'width_mobile' => '100',
			'options'      => '',
			'default'      => '',
			'description'  => '',
			'validate'     => '',
			'enabled'      => 'yes',
		];
	}

	/** @return array[] Repeater rows WooCommerce's defaults map to, for a section. */
	public static function defaults( $section ) {
		if ( 'order' === $section ) {
			return [ self::row( 'order_comments', 'textarea', 'Order notes', '100', [ 'required' => '', 'placeholder' => 'Notes about your order, e.g. special notes for delivery.' ] ) ];
		}
		$p    = 'shipping' === $section ? 'shipping_' : 'billing_';
		$rows = [
			self::row( $p . 'first_name', 'text', 'First name', '50', [ 'width_mobile' => '50' ] ),
			self::row( $p . 'last_name', 'text', 'Last name', '50', [ 'width_mobile' => '50' ] ),
			self::row( $p . 'company', 'text', 'Company name', '100', [ 'required' => '', 'description' => '' ] ),
			self::row( $p . 'country', 'country', 'Country / Region', '100' ),
			self::row( $p . 'address_1', 'text', 'Street address', '66', [ 'placeholder' => 'House number and street name' ] ),
			self::row( $p . 'address_2', 'text', 'Apartment, suite, etc.', '33', [ 'required' => '' ] ),
			self::row( $p . 'city', 'text', 'Town / City', '33' ),
			self::row( $p . 'state', 'state', 'State / County', '33' ),
			self::row( $p . 'postcode', 'text', 'Postcode / ZIP', '33' ),
		];
		if ( 'billing' === $section ) {
			$rows[] = self::row( 'billing_phone', 'tel', 'Phone', '50', [ 'validate' => 'phone', 'required' => '' ] );
			$rows[] = self::row( 'billing_email', 'email', 'Email address', '50', [ 'validate' => 'email' ] );
		}
		return $rows;
	}

	/* ---------------------------------------------------------------------
	 * Rows → WooCommerce field args.
	 * ------------------------------------------------------------------ */

	/** Section key prefix: billing_ / shipping_, none for order notes. */
	public static function normalize_key( $section, $key ) {
		$key = sanitize_key( str_replace( '-', '_', (string) $key ) );
		if ( '' === $key ) {
			return '';
		}
		if ( in_array( $section, [ 'billing', 'shipping' ], true ) && 0 !== strpos( $key, $section . '_' ) ) {
			$key = $section . '_' . $key;
		}
		return $key;
	}

	/** @return array value => label from "value | Label" (or "Label") lines. */
	public static function parse_options( $text ) {
		$out = [];
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );
			$value = isset( $parts[1] ) ? $parts[0] : $parts[0];
			$label = $parts[1] ?? $parts[0];
			$out[ $value ] = $label;
		}
		return $out;
	}

	/**
	 * @param string $section billing | shipping | order.
	 * @param array  $rows    Repeater rows.
	 * @param array  $core    WooCommerce's fields for the section (localised when they come from the filter).
	 * @param string $style   Field style of the block (floating needs a placeholder).
	 * @return array key => args
	 */
	public static function build( $section, array $rows, array $core, $style = '' ) {
		$fields = [];
		$i      = 0;
		foreach ( $rows as $row ) {
			if ( 'yes' !== ( $row['enabled'] ?? 'yes' ) ) {
				continue;
			}
			$type = isset( self::TYPES[ $row['type'] ?? '' ] ) ? $row['type'] : 'text';
			$key  = self::normalize_key( $section, $row['key'] ?? '' );
			if ( '' === $key ) {
				if ( ! in_array( $type, self::DECORATIVE, true ) ) {
					continue;
				}
				$key = $section . '_note_' . ( $row['_id'] ?? $i );
			}
			$i++;
			$is_core = isset( $core[ $key ] );
			$args    = $is_core ? $core[ $key ] : [];
			$short   = preg_replace( '/^(billing|shipping)_/', '', $key );

			// Width classes replace WooCommerce's first / last / wide.
			$classes = array_diff( (array) ( $args['class'] ?? [] ), [ 'form-row-first', 'form-row-last', 'form-row-wide' ] );
			$classes = array_merge( [ 'form-row-wide' ], $classes, [ 'shelfgrid-w-' . ( $row['width'] ?? '100' ), 'shelfgrid-wm-' . ( $row['width_mobile'] ?? '100' ), 'shelfgrid-ft-' . $type ] );
			if ( isset( self::WIDTHS[ $row['width_tablet'] ?? '' ] ) ) {
				$classes[] = 'shelfgrid-wt-' . $row['width_tablet'];
			}

			$args['label']       = (string) ( $row['label'] ?? '' );
			if ( '' !== $args['label'] && ! empty( $args['label_class'] ) ) {
				// WooCommerce hides some core labels (address_2); a row with a label shows it.
				$args['label_class'] = array_values( array_diff( (array) $args['label_class'], [ 'screen-reader-text' ] ) );
			}
			$args['description'] = (string) ( $row['description'] ?? '' );
			$args['priority']    = $i * 10;
			$args['class']       = array_values( array_unique( $classes ) );
			$args['shelfgrid']       = [ 'custom' => ! $is_core, 'type' => $type, 'section' => $section ];

			$wants_required = 'yes' === ( $row['required'] ?? '' );
			if ( $is_core && in_array( $short, self::LOCALE_KEYS, true ) ) {
				$args['required'] = ! empty( $args['required'] ) && $wants_required;
			} else {
				$args['required'] = $wants_required && ! in_array( $type, self::DECORATIVE, true );
			}

			$placeholder = (string) ( $row['placeholder'] ?? '' );
			if ( '' !== $placeholder || ! $is_core ) {
				$args['placeholder'] = $placeholder;
			}
			if ( 'floating' === $style && in_array( $type, [ 'text', 'email', 'tel', 'url', 'number', 'textarea', 'date', 'time', 'datetime-local', 'month', 'week' ], true ) ) {
				$args['placeholder'] = ' '; // :placeholder-shown drives the floating label
			}
			if ( '' !== (string) ( $row['default'] ?? '' ) ) {
				$args['default'] = $row['default'];
			}

			// Limits: min / max / step (numbers, dates, times, slider) and a character limit.
			foreach ( [ 'min', 'max', 'step' ] as $limit ) {
				if ( '' !== trim( (string) ( $row[ $limit ] ?? '' ) ) ) {
					$args['custom_attributes'][ $limit ] = trim( (string) $row[ $limit ] );
				}
			}
			if ( (int) ( $row['maxlength'] ?? 0 ) > 0 ) {
				$args['maxlength'] = (int) $row['maxlength'];
			}

			switch ( $type ) {
				case 'country':
				case 'state':
					if ( ! $is_core ) {
						$args['type'] = 'country' === $type ? 'country' : 'text'; // a custom "state" has no country to follow
					}
					break;
				case 'select':
				case 'radio':
					$args['type']    = $type;
					$args['options'] = self::parse_options( $row['options'] ?? '' );
					if ( 'select' === $type && $placeholder ) {
						$args['options'] = [ '' => $placeholder ] + $args['options'];
					}
					break;
				case 'radio_list':
					$args['type']    = 'radio';
					$args['options'] = self::parse_options( $row['options'] ?? '' );
					break;
				case 'multiselect':
				case 'color':
				case 'range':
					$args['type']    = 'shelfgrid_' . $type;
					$args['options'] = self::parse_options( $row['options'] ?? '' );
					break;
				case 'multicheck':
					$args['type']    = 'shelfgrid_multicheck';
					$args['options'] = self::parse_options( $row['options'] ?? '' );
					break;
				case 'toggle':
					$args['type']    = 'checkbox';
					$args['class'][] = 'shelfgrid-toggle';
					break;
				case 'heading':
				case 'paragraph':
					$args['type'] = 'shelfgrid_' . $type;
					break;
				default:
					if ( ! $is_core || ! in_array( $args['type'] ?? '', [ 'country', 'state' ], true ) ) {
						$args['type'] = $type;
					}
			}

			$validate = (string) ( $row['validate'] ?? '' );
			if ( '' !== $validate ) {
				$args['validate'] = array_values( array_unique( array_merge( (array) ( $args['validate'] ?? [] ), [ $validate ] ) ) );
			} elseif ( 'email' === $type ) {
				$args['validate'] = [ 'email' ];
			}
			if ( ! $is_core && 'tel' === $type ) {
				$args['validate'] = array_values( array_unique( array_merge( (array) ( $args['validate'] ?? [] ), [ 'phone' ] ) ) );
			}
			$fields[ $key ] = $args;
		}
		return $fields;
	}

	/** WooCommerce's own fields for a section in the store's base country (editor previews). */
	public static function base_core( $section ) {
		if ( 'order' === $section ) {
			return [ 'order_comments' => [ 'type' => 'textarea', 'class' => [ 'notes' ], 'label' => __( 'Order notes', 'shelfgrid' ) ] ];
		}
		return WC()->countries->get_address_fields( WC()->countries->get_base_country(), $section . '_' );
	}

	/* ---------------------------------------------------------------------
	 * WooCommerce hooks.
	 * ------------------------------------------------------------------ */

	/** Applies the checkout design in use to WooCommerce's fields. */
	public static function filter_fields( $fields ) {
		$config = Checkout_Designs::fields_config( Checkout_Designs::processing_design_id() );
		foreach ( $config as $section => $conf ) {
			if ( ! isset( $fields[ $section ] ) && 'order' !== $section ) {
				continue;
			}
			$fields[ $section ] = self::build( $section, (array) $conf['rows'], (array) ( $fields[ $section ] ?? [] ), $conf['style'] ?? '' );
		}
		return $fields;
	}

	/**
	 * WooCommerce's address script re-sorts address fields by each country's locale priorities when
	 * the country changes (and on load), which scrambles a design's own order. When the design in use
	 * lays out billing or shipping fields, the locale keeps its labels / required / hidden rules but
	 * not its priorities, so the rows keep the order (data-priority) the design rendered.
	 */
	public static function keep_design_order( $params, $handle ) {
		if ( 'wc-address-i18n' !== $handle || empty( $params['locale'] ) ) {
			return $params;
		}
		$config = Checkout_Designs::fields_config( Checkout_Designs::processing_design_id() );
		if ( empty( $config['billing'] ) && empty( $config['shipping'] ) ) {
			return $params;
		}
		$locale = json_decode( $params['locale'], true );
		if ( ! is_array( $locale ) ) {
			return $params;
		}
		foreach ( $locale as $country => $fields ) {
			foreach ( (array) $fields as $key => $field ) {
				if ( is_array( $field ) ) {
					unset( $locale[ $country ][ $key ]['priority'] );
				}
			}
		}
		$params['locale'] = wp_json_encode( $locale, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES );
		return $params;
	}

	/** Heading / note "fields" carry no data. */
	public static function posted_data( $data ) {
		foreach ( WC()->checkout()->get_checkout_fields() as $fieldset ) {
			foreach ( $fieldset as $key => $args ) {
				if ( in_array( $args['type'] ?? '', [ 'shelfgrid_heading', 'shelfgrid_paragraph' ], true ) ) {
					unset( $data[ $key ] );
				} elseif ( in_array( $args['type'] ?? '', [ 'shelfgrid_multicheck', 'shelfgrid_multiselect' ], true ) && is_array( $data[ $key ] ?? null ) ) {
					$data[ $key ] = implode( ', ', array_map( 'wc_clean', $data[ $key ] ) );
				}
			}
		}
		return $data;
	}

	/** Markup for the new types (WooCommerce returns '' for types it doesn't know). */
	public static function render_custom( $field, $key, $args, $value ) {
		$classes   = esc_attr( implode( ' ', (array) ( $args['class'] ?? [] ) ) );
		$id        = esc_attr( $key ) . '_field';
		$priority  = isset( $args['priority'] ) ? ' data-priority="' . (int) $args['priority'] . '"' : '';
		$required  = ! empty( $args['required'] ) ? '&nbsp;<span class="required" aria-hidden="true">*</span>' : '&nbsp;<span class="optional">(' . esc_html__( 'optional', 'shelfgrid' ) . ')</span>';
		switch ( $args['type'] ) {
			case 'shelfgrid_heading':
				return '<div class="form-row ' . $classes . '" id="' . $id . '"' . $priority . '><h4 class="shelfgrid-cof__subhead">' . esc_html( $args['label'] ) . '</h4>' . ( $args['description'] ? '<p class="shelfgrid-cof__subtext">' . esc_html( $args['description'] ) . '</p>' : '' ) . '</div>';
			case 'shelfgrid_paragraph':
				return '<div class="form-row ' . $classes . '" id="' . $id . '"' . $priority . '><p class="shelfgrid-cof__note">' . ( $args['label'] ? '<strong>' . esc_html( $args['label'] ) . '</strong> ' : '' ) . esc_html( $args['description'] ) . '</p></div>';
			case 'shelfgrid_multicheck':
				$current = is_array( $value ) ? $value : array_filter( array_map( 'trim', explode( ',', (string) $value ) ) );
				$html    = '<fieldset class="form-row ' . $classes . ( ! empty( $args['required'] ) ? ' validate-required' : '' ) . '" id="' . $id . '"' . $priority . '>';
				$html   .= '<legend>' . esc_html( $args['label'] ) . $required . '</legend><span class="woocommerce-input-wrapper shelfgrid-cof__choices">';
				foreach ( (array) $args['options'] as $opt_value => $opt_label ) {
					$html .= '<label class="shelfgrid-cof__choice shelfgrid-d-inline-flex"><input type="checkbox" class="input-checkbox" name="' . esc_attr( $key ) . '[]" value="' . esc_attr( $opt_value ) . '"' . checked( in_array( (string) $opt_value, array_map( 'strval', $current ), true ), true, false ) . '> <span>' . esc_html( $opt_label ) . '</span></label>';
				}
				$html .= '</span>' . ( $args['description'] ? '<span class="description">' . esc_html( $args['description'] ) . '</span>' : '' ) . '</fieldset>';
				return $html;
			case 'shelfgrid_multiselect':
			case 'shelfgrid_color':
			case 'shelfgrid_range':
				$attrs = '';
				foreach ( (array) ( $args['custom_attributes'] ?? [] ) as $attr => $attr_value ) {
					$attrs .= ' ' . esc_attr( $attr ) . '="' . esc_attr( $attr_value ) . '"';
				}
				if ( ! empty( $args['required'] ) ) {
					$attrs .= ' aria-required="true"';
				}
				$value = null === $value || '' === $value ? ( $args['default'] ?? '' ) : $value;
				if ( 'shelfgrid_multiselect' === $args['type'] ) {
					$current = is_array( $value ) ? $value : array_filter( array_map( 'trim', explode( ',', (string) $value ) ) );
					$input   = '<select multiple class="select shelfgrid-cof__multi" name="' . esc_attr( $key ) . '[]" id="' . esc_attr( $key ) . '"' . $attrs . '>';
					foreach ( (array) $args['options'] as $opt_value => $opt_label ) {
						$input .= '<option value="' . esc_attr( $opt_value ) . '"' . selected( in_array( (string) $opt_value, array_map( 'strval', $current ), true ), true, false ) . '>' . esc_html( $opt_label ) . '</option>';
					}
					$input .= '</select>';
				} elseif ( 'shelfgrid_color' === $args['type'] ) {
					$input = '<input type="color" class="input-color" name="' . esc_attr( $key ) . '" id="' . esc_attr( $key ) . '" value="' . esc_attr( $value ? $value : '#000000' ) . '"' . $attrs . '>';
				} else {
					$input = '<span class="shelfgrid-cof__range"><input type="range" class="input-range" name="' . esc_attr( $key ) . '" id="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '"' . $attrs . ' oninput="this.nextElementSibling.value=this.value"><output for="' . esc_attr( $key ) . '">' . esc_html( $value ) . '</output></span>';
				}
				return '<p class="form-row ' . $classes . ( ! empty( $args['required'] ) ? ' validate-required' : '' ) . '" id="' . $id . '"' . $priority . '><label for="' . esc_attr( $key ) . '">' . esc_html( $args['label'] ) . $required . '</label><span class="woocommerce-input-wrapper">' . $input . ( $args['description'] ? '<span class="description">' . esc_html( $args['description'] ) . '</span>' : '' ) . '</span></p>';
		}
		return $field;
	}

	/** Website fields must hold a web address; selects / radios must hold one of their choices. */
	public static function validate( $data, $errors ) {
		foreach ( WC()->checkout()->get_checkout_fields() as $fieldset ) {
			foreach ( $fieldset as $key => $args ) {
				$value = $data[ $key ] ?? '';
				if ( '' === $value || empty( $args['shelfgrid']['custom'] ) ) {
					continue;
				}
				$label = wp_strip_all_tags( $args['label'] ?: $key );
				if ( 'url' === ( $args['type'] ?? '' ) && ! wp_http_validate_url( preg_match( '#^https?://#i', $value ) ? $value : 'https://' . $value ) ) {
					/* translators: %s: field label */
					$errors->add( $key . '_validation', sprintf( __( '%s is not a valid web address.', 'shelfgrid' ), '<strong>' . esc_html( $label ) . '</strong>' ), [ 'id' => $key ] );
				}
				if ( 'shelfgrid_color' === ( $args['type'] ?? '' ) && ! sanitize_hex_color( $value ) ) {
					/* translators: %s: field label */
					$errors->add( $key . '_validation', sprintf( __( '%s is not a valid colour.', 'shelfgrid' ), '<strong>' . esc_html( $label ) . '</strong>' ), [ 'id' => $key ] );
				}
			}
		}
	}

	/** Custom field values on the order: plain meta + a labelled snapshot. */
	public static function save_to_order( \WC_Order $order, array $data ) {
		$snapshot = [];
		foreach ( WC()->checkout()->get_checkout_fields() as $section => $fieldset ) {
			foreach ( $fieldset as $key => $args ) {
				if ( empty( $args['shelfgrid']['custom'] ) || in_array( $args['shelfgrid']['type'] ?? '', self::DECORATIVE, true ) ) {
					continue;
				}
				$value = $data[ $key ] ?? '';
				if ( 'checkbox' === ( $args['type'] ?? '' ) ) {
					$value = $value ? __( 'Yes', 'shelfgrid' ) : __( 'No', 'shelfgrid' );
				} elseif ( in_array( $args['type'] ?? '', [ 'select', 'radio' ], true ) && isset( $args['options'][ $value ] ) ) {
					$value = $args['options'][ $value ];
				} elseif ( in_array( $args['type'] ?? '', [ 'shelfgrid_multicheck', 'shelfgrid_multiselect' ], true ) ) {
					$picked = is_array( $value ) ? $value : array_filter( array_map( 'trim', explode( ',', (string) $value ) ) );
					$value  = implode( ', ', array_map( static function ( $v ) use ( $args ) { return $args['options'][ $v ] ?? $v; }, $picked ) );
				}
				if ( is_array( $value ) ) {
					$value = implode( ', ', $value );
				}
				if ( 'order' === $section ) {
					$order->update_meta_data( '_' . $key, $value );
				}
				if ( '' !== (string) $value ) {
					$snapshot[] = [ 'section' => $section, 'key' => $key, 'label' => wp_strip_all_tags( $args['label'] ?: $key ), 'value' => (string) $value ];
				}
			}
		}
		if ( $snapshot ) {
			$order->update_meta_data( self::SNAPSHOT, $snapshot );
		}
	}

	private static function snapshot( $order ) {
		$order = wc_get_order( $order );
		$rows  = $order ? $order->get_meta( self::SNAPSHOT ) : [];
		return is_array( $rows ) ? $rows : [];
	}

	public static function admin_order( $order ) {
		$rows = self::snapshot( $order );
		if ( ! $rows ) {
			return;
		}
		echo '<div class="form-field form-field-wide"><h3>' . esc_html__( 'Checkout fields', 'shelfgrid' ) . '</h3><dl style="margin:0">';
		foreach ( $rows as $r ) {
			echo '<dt style="font-weight:600;margin-top:6px">' . esc_html( $r['label'] ) . '</dt><dd style="margin:0">' . esc_html( $r['value'] ) . '</dd>';
		}
		echo '</dl></div>';
	}

	public static function email_fields( $fields, $sent_to_admin, $order ) {
		foreach ( self::snapshot( $order ) as $r ) {
			$fields[ 'shelfgrid_' . $r['key'] ] = [ 'label' => $r['label'], 'value' => $r['value'] ];
		}
		return $fields;
	}

	public static function thankyou( $order ) {
		$rows = self::snapshot( $order );
		if ( ! $rows ) {
			return;
		}
		echo '<section class="shelfgrid-order-fields"><h2>' . esc_html__( 'Additional details', 'shelfgrid' ) . '</h2><table class="woocommerce-table shop_table"><tbody>';
		foreach ( $rows as $r ) {
			echo '<tr><th scope="row">' . esc_html( $r['label'] ) . '</th><td>' . esc_html( $r['value'] ) . '</td></tr>';
		}
		echo '</tbody></table></section>';
	}
}
