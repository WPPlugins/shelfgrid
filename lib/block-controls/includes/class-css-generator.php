<?php
/**
 * Turns control `selectors` + saved values into CSS, exactly like Elementor's
 * dynamic CSS: {{WRAPPER}}, {{VALUE}}, {{SIZE}}{{UNIT}}, {{TOP}}…{{LEFT}},
 * {{URL}}, {{CURRENT_ITEM}}, {{other_control.VALUE}}, selectors_dictionary,
 * responsive media queries and conditions.
 *
 * Also writes the per-post static file uploads/shelfgrid/post-{id}.css.
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CSS_Generator {

	/** Max-width breakpoints, desktop is everything above tablet. */
	const BREAKPOINTS = [
		'tablet' => 1024,
		'mobile' => 767,
	];

	/**
	 * Breakpoints in use: device => max-width px. Filter shelfgrid_bc/breakpoints to
	 * change them (a host that has one breakpoint, e.g. an email template, lists
	 * just that device). Only listed devices get responsive variants.
	 *
	 * @param Block_Base|null $block Block the breakpoints are for (null = site default).
	 * @return int[]
	 */
	public static function breakpoints( $block = null ) {
		return (array) apply_filters( 'shelfgrid_bc/breakpoints', self::BREAKPOINTS, $block );
	}

	/** Marks a placeholder that resolved to nothing; the declaration holding it is dropped. */
	const EMPTY = '__ShelfGrid_EMPTY__';

	/** @var string[] Google font families seen during the current generation. */
	private static $fonts = [];

	/** @var int[] Breakpoints of the block being generated. */
	private static $breakpoints = [];

	/* ---------------------------------------------------------------------
	 * Block level.
	 * ------------------------------------------------------------------ */

	/**
	 * CSS for one block instance.
	 *
	 * @param Block_Base $block    Block.
	 * @param array      $settings Prepared settings (Block_Base::prepare_settings).
	 * @return string
	 */
	public static function generate_block( Block_Base $block, array $settings ) {
		self::$breakpoints = self::breakpoints( $block );
		$wrapper           = $block->get_wrapper_selector( $settings['_id'] ?? '' );
		$controls = $block->get_controls();

		// device => selector => [ 'prop: value;' ... ]
		$rules = [ 'desktop' => [], 'tablet' => [], 'mobile' => [] ];

		foreach ( $controls as $id => $control ) {
			if ( Controls::REPEATER === $control['type'] ) {
				self::collect_repeater_rules( $rules, $control, $settings[ $id ] ?? [], $wrapper, $settings );
				continue;
			}
			if ( Controls::CODE === $control['type'] && 'css' === ( $control['language'] ?? '' ) ) {
				continue; // appended raw at the end.
			}
			if ( empty( $control['selectors'] ) ) {
				continue;
			}
			if ( ! self::is_visible( $control, $settings ) ) {
				continue;
			}
			$value = $settings[ $id ] ?? null;
			if ( self::is_empty_value( $value, $control ) ) {
				continue;
			}
			// 'skip_default_css' => true: the block's base stylesheet already applies the
			// default, so writing it per instance is redundant. Desktop value only;
			// tablet/mobile defaults are empty and skipped above anyway.
			if ( ! empty( $control['skip_default_css'] ) && empty( $control['device'] ) && $value == $control['default'] ) { // phpcs:ignore Universal.Operators.StrictComparisons -- slider sizes arrive as '40' or 40.
				continue;
			}
			$device = $control['device'] ?? 'desktop';
			self::collect_rules( $rules[ $device ], $control['selectors'], $control, $value, $wrapper, $settings, $controls, '' );
		}

		$css = self::rules_to_css( $rules );

		// Custom CSS controls: the word "selector" stands for the wrapper.
		foreach ( $controls as $id => $control ) {
			if ( Controls::CODE === $control['type'] && 'css' === ( $control['language'] ?? '' ) && ! empty( $settings[ $id ] ) && self::is_visible( $control, $settings ) ) {
				$css .= "\n" . str_replace( 'selector', $wrapper, wp_strip_all_tags( $settings[ $id ] ) );
			}
		}

		// Kit variables are generated with the canonical --shelfgrid-color- / --shelfgrid-typo- names;
		// rename them to the prefixes set in Global Kit > Settings (also in Custom CSS).
		$css = Kit::instance()->rename_vars( $css );

		$css = apply_filters( 'shelfgrid_bc/block_css', $css, $block, $settings );

		// The editor preview needs the fonts inline; the post file gets them once at the top.
		if ( Plugin::is_editor_preview() ) {
			$css = self::fonts_import() . $css;
		}

		return $css;
	}

	private static function collect_repeater_rules( array &$rules, array $control, $items, $wrapper, array $settings ) {
		if ( ! is_array( $items ) || empty( $control['fields'] ) ) {
			return;
		}
		if ( ! self::check_condition( $control['condition'] ?? [], $settings ) ) {
			return;
		}
		$fields = [];
		foreach ( $control['fields'] as $field ) {
			$fields[ $field['name'] ] = $field;
		}
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) || empty( $item['_id'] ) ) {
				continue;
			}
			$current = '.shelfgrid-repeater-item-' . $item['_id'];
			foreach ( $fields as $fid => $field ) {
				if ( empty( $field['selectors'] ) || ! self::check_condition( $field['condition'] ?? [], $item ) ) {
					continue;
				}
				$value = $item[ $fid ] ?? $field['default'];
				if ( self::is_empty_value( $value, $field ) ) {
					continue;
				}
				self::collect_rules( $rules['desktop'], $field['selectors'], $field, $value, $wrapper, $item, $fields, $current );
			}
		}
	}

	/**
	 * Resolve one control's selectors into $bucket.
	 *
	 * @param array  $bucket       selector => props[] (by reference).
	 * @param array  $selectors    Control selectors.
	 * @param array  $control      Control definition.
	 * @param mixed  $value        Control value.
	 * @param string $wrapper      Wrapper selector.
	 * @param array  $values       All values (for {{other.PROP}} refs).
	 * @param array  $all_controls All control defs (for {{other.PROP}} refs).
	 * @param string $current_item Repeater item class selector or ''.
	 */
	private static function collect_rules( array &$bucket, array $selectors, array $control, $value, $wrapper, array $values, array $all_controls, $current_item ) {
		$device = $control['device'] ?? '';

		foreach ( $selectors as $selector => $css ) {
			$selector = str_replace( [ '{{WRAPPER}}', '{{CURRENT_ITEM}}' ], [ $wrapper, $current_item ], $selector );

			// Elementor's min_affected_device: the desktop value stops at tablet, mobile falls back to the base.
			if ( '' === $device && ! empty( $control['min_affected_device'] ) && 0 !== strpos( $selector, '@media' ) ) {
				$selector = '@media (min-width:' . ( self::$breakpoints['mobile'] + 1 ) . 'px) ' . $selector;
			}

			// A unit may swap the whole declaration template (grid "custom" unit).
			if ( ! empty( $control['unit_selectors_dictionary'] ) && is_array( $value ) && isset( $value['unit'] ) && isset( $control['unit_selectors_dictionary'][ $value['unit'] ] ) ) {
				$css = $control['unit_selectors_dictionary'][ $value['unit'] ];
			}

			$resolved = preg_replace_callback(
				'/\{\{\s*(?:([\w-]+)\.)?([A-Z_]+)\s*\}\}/',
				function ( $m ) use ( $control, $value, $values, $all_controls, $device ) {
					$ref_control = $control;
					$ref_value   = $value;
					if ( '' !== $m[1] ) {
						// {{other_control.PROP}} — sibling in the same group first, then any control.
						$candidates = [];
						if ( ! empty( $control['group']['name'] ) ) {
							$candidates[] = $control['group']['name'] . '_' . $m[1];
						}
						$candidates[] = $m[1];
						$found        = false;
						foreach ( $candidates as $cid ) {
							if ( isset( $all_controls[ $cid ] ) ) {
								$ref_control = $all_controls[ $cid ];
								$ref_value   = array_key_exists( $cid, $values ) ? $values[ $cid ] : $ref_control['default'];
								// Both responsive: read the same device's value, falling back to desktop when empty.
								if ( '' !== $device && ! empty( $ref_control['responsive'] ) && isset( $all_controls[ $cid . '_' . $device ] ) ) {
									$dev_control = $all_controls[ $cid . '_' . $device ];
									$dev_value   = array_key_exists( $cid . '_' . $device, $values ) ? $values[ $cid . '_' . $device ] : $dev_control['default'];
									if ( ! self::is_empty_value( $dev_value, $dev_control ) ) {
										$ref_control = $dev_control;
										$ref_value   = $dev_value;
									}
								}
								$found = true;
								break;
							}
						}
						if ( ! $found ) {
							return self::EMPTY;
						}
					}
					$out = self::get_style_value( $m[2], $ref_value, $ref_control );
					// A placeholder that resolves to nothing kills its declaration. UNIT may be
					// blank (custom unit) and POSITION may be blank (box-shadow outline).
					if ( '' === $out && ! in_array( $m[2], [ 'UNIT', 'POSITION' ], true ) ) {
						return self::EMPTY;
					}
					return $out;
				},
				$css
			);

			foreach ( self::split_declarations( $resolved ) as $declaration ) {
				$bucket[ $selector ][] = $declaration;
			}
		}
	}

	/**
	 * "a: 1; b: 2" -> [ 'a: 1;', 'b: 2;' ], dropping declarations that lost a value.
	 *
	 * @param string $css Declarations.
	 * @return string[]
	 */
	public static function split_declarations( $css ) {
		$out = [];
		foreach ( explode( ';', $css ) as $declaration ) {
			$declaration = trim( $declaration );
			if ( '' === $declaration || false === strpos( $declaration, ':' ) ) {
				continue;
			}
			if ( false !== strpos( $declaration, self::EMPTY ) ) {
				continue;
			}
			// Leftovers of an empty value: url(""), "a:  px", ", ,".
			if ( preg_match( '/\(\s*""\s*\)|:\s*px$|,\s*,|\(\s*,/', $declaration ) ) {
				continue;
			}
			list( $prop, $val ) = explode( ':', $declaration, 2 );
			$prop = trim( $prop );
			$val  = trim( preg_replace( '/\s+/', ' ', $val ) );
			// A value may not close the rule and inject selectors.
			if ( '' === $prop || '' === $val || false !== strpos( $val, '{' ) || false !== strpos( $val, '}' ) ) {
				continue;
			}
			$out[] = $prop . ': ' . $val . ';';
		}
		return $out;
	}

	/**
	 * Value of a placeholder property for a control value.
	 *
	 * @param string $prop    VALUE|SIZE|UNIT|TOP|RIGHT|BOTTOM|LEFT|URL|ID|HORIZONTAL|VERTICAL|BLUR|SPREAD|COLOR|POSITION.
	 * @param mixed  $value   Control value.
	 * @param array  $control Control definition.
	 * @return string
	 */
	public static function get_style_value( $prop, $value, array $control ) {
		$prop = strtolower( $prop );

		if ( 'value' === $prop ) {
			if ( is_array( $value ) ) {
				$value = $value['url'] ?? $value['size'] ?? '';
			}
			$value = null === $value || false === $value ? '' : ( true === $value ? '1' : (string) $value );
			if ( isset( $control['selectors_dictionary'] ) && array_key_exists( $value, $control['selectors_dictionary'] ) ) {
				return (string) $control['selectors_dictionary'][ $value ];
			}
			if ( Controls::FONT === $control['type'] ) {
				return self::font_family_css( $value );
			}
			if ( Controls::COLOR === $control['type'] ) {
				return self::resolve_color( $value );
			}
			return $value;
		}

		if ( ! is_array( $value ) ) {
			return '';
		}

		switch ( $prop ) {
			case 'size':
				return isset( $value['size'] ) && null !== $value['size'] ? (string) $value['size'] : '';
			case 'unit':
				$unit = (string) ( $value['unit'] ?? 'px' );
				return 'custom' === $unit ? '' : $unit; // custom = raw text typed into the size field.
			case 'row':
			case 'column':
				$side = $value[ $prop ] ?? '';
				return '' === $side || null === $side ? '' : (string) $side;
			case 'top':
			case 'right':
			case 'bottom':
			case 'left':
				$side = $value[ $prop ] ?? '';
				return '' === $side || null === $side ? '0' : (string) $side;
			case 'url':
				return esc_url_raw( (string) ( $value['url'] ?? '' ) );
			case 'id':
				return (string) ( $value['id'] ?? '' );
			case 'horizontal':
			case 'vertical':
			case 'blur':
			case 'spread':
				return (string) ( $value[ $prop ] ?? 0 );
			case 'color':
				return self::resolve_color( (string) ( $value['color'] ?? '' ) );
			case 'position':
				return (string) ( $value['position'] ?? '' );
			default:
				return (string) ( $value[ $prop ] ?? '' );
		}
	}

	/**
	 * Should the control be skipped because it has no value?
	 *
	 * @param mixed $value   Control value.
	 * @param array $control Control definition.
	 * @return bool
	 */
	public static function is_empty_value( $value, array $control ) {
		if ( null === $value || '' === $value || [] === $value || false === $value ) {
			return true;
		}
		switch ( $control['type'] ) {
			case Controls::SLIDER:
				return ! is_array( $value ) || ! isset( $value['size'] ) || '' === $value['size'] || null === $value['size'];
			case Controls::GAPS:
				if ( ! is_array( $value ) ) {
					return true;
				}
				foreach ( [ 'row', 'column' ] as $side ) {
					if ( isset( $value[ $side ] ) && '' !== $value[ $side ] && null !== $value[ $side ] ) {
						return false;
					}
				}
				return true;
			case Controls::DIMENSIONS:
				if ( ! is_array( $value ) ) {
					return true;
				}
				foreach ( [ 'top', 'right', 'bottom', 'left' ] as $side ) {
					if ( isset( $value[ $side ] ) && '' !== $value[ $side ] && null !== $value[ $side ] ) {
						return false;
					}
				}
				return true;
			case Controls::MEDIA:
			case Controls::URL:
				return empty( $value['url'] );
			case Controls::GALLERY:
				return empty( $value );
			case Controls::ICONS:
				return empty( $value['library'] );
			case Controls::BOX_SHADOW:
			case Controls::TEXT_SHADOW:
				return empty( $value['color'] );
			case Controls::SWITCHER:
			case Controls::POPOVER_TOGGLE:
				return $value !== ( $control['return_value'] ?? 'yes' );
		}
		return false;
	}

	/**
	 * Both Elementor condition styles: `condition` (map) and `conditions` (terms).
	 *
	 * @param array $control Control (or section) definition.
	 * @param array $values  Values.
	 * @return bool
	 */
	public static function is_visible( array $control, array $values ) {
		if ( ! empty( $control['condition'] ) && ! self::check_condition( $control['condition'], $values ) ) {
			return false;
		}
		if ( ! empty( $control['conditions'] ) && ! self::check_conditions( $control['conditions'], $values ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Elementor-style `conditions` check: [ 'relation' => 'or'|'and', 'terms' => [ [ 'name', 'operator', 'value' ] | nested ] ].
	 *
	 * @param array $conditions Conditions.
	 * @param array $values     Values.
	 * @return bool
	 */
	public static function check_conditions( array $conditions, array $values ) {
		$relation = strtolower( $conditions['relation'] ?? 'and' );
		$results  = [];
		foreach ( $conditions['terms'] ?? [] as $term ) {
			if ( isset( $term['terms'] ) ) {
				$results[] = self::check_conditions( $term, $values );
				continue;
			}
			preg_match( '/^([\w-]+)(?:\[([\w-]+)\])?$/', (string) ( $term['name'] ?? '' ), $m );
			if ( ! $m ) {
				$results[] = true;
				continue;
			}
			$actual = $values[ $m[1] ] ?? null;
			if ( ! empty( $m[2] ) ) {
				$actual = is_array( $actual ) ? ( $actual[ $m[2] ] ?? null ) : null;
			}
			$results[] = self::compare( $actual, $term['operator'] ?? '==', $term['value'] ?? '' );
		}
		if ( ! $results ) {
			return true;
		}
		return 'or' === $relation ? in_array( true, $results, true ) : ! in_array( false, $results, true );
	}

	private static function compare( $actual, $operator, $expected ) {
		$a = is_array( $actual ) ? array_map( [ __CLASS__, 'to_string' ], $actual ) : self::to_string( $actual );
		switch ( $operator ) {
			case '==':
			case '===':
				return is_array( $a ) ? in_array( self::to_string( $expected ), $a, true ) : $a === self::to_string( $expected );
			case '!=':
			case '!==':
				return ! self::compare( $actual, '==', $expected );
			case 'in':
				$list = array_map( [ __CLASS__, 'to_string' ], (array) $expected );
				return is_array( $a ) ? (bool) array_intersect( $a, $list ) : in_array( $a, $list, true );
			case '!in':
				return ! self::compare( $actual, 'in', $expected );
			case 'contains':
				return is_array( $a ) ? in_array( self::to_string( $expected ), $a, true ) : false !== strpos( $a, self::to_string( $expected ) );
			case '!contains':
				return ! self::compare( $actual, 'contains', $expected );
			case '<':
				return (float) $a < (float) $expected;
			case '<=':
				return (float) $a <= (float) $expected;
			case '>':
				return (float) $a > (float) $expected;
			case '>=':
				return (float) $a >= (float) $expected;
		}
		return true;
	}

	private static function to_string( $v ) {
		if ( null === $v || false === $v ) {
			return '';
		}
		if ( true === $v ) {
			return '1';
		}
		return is_scalar( $v ) ? (string) $v : '';
	}

	/**
	 * Elementor-style condition check.
	 *
	 *   [ 'show_button' => 'yes' ]              equals
	 *   [ 'border!' => [ '', 'none' ] ]         not in list
	 *   [ 'image[url]!' => '' ]                 sub-key not empty
	 *
	 * @param array $condition Condition map.
	 * @param array $values    Values to check against.
	 * @return bool
	 */
	public static function check_condition( array $condition, array $values ) {
		foreach ( $condition as $key => $expected ) {
			preg_match( '/^([\w-]+)(?:\[([\w-]+)\])?(!?)$/', $key, $m );
			if ( ! $m ) {
				continue;
			}
			$actual = $values[ $m[1] ] ?? null;
			if ( '' !== $m[2] ) {
				$actual = is_array( $actual ) ? ( $actual[ $m[2] ] ?? null ) : null;
			}
			$negate = '!' === $m[3];

			$expected_list = array_map( 'strval', (array) $expected );
			if ( is_array( $actual ) ) {
				$match = (bool) array_intersect( array_map( 'strval', $actual ), $expected_list );
			} else {
				$actual = null === $actual || false === $actual ? '' : ( true === $actual ? '1' : (string) $actual );
				$match  = in_array( $actual, $expected_list, true );
			}

			if ( $negate ? $match : ! $match ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * "prop: value;" -> "prop:value" (declarations are joined with ";" and the
	 * last one needs none). Only the separator after the property name changes,
	 * never the value.
	 *
	 * @param string $declaration One declaration from split_declarations().
	 * @return string
	 */
	public static function minify_declaration( $declaration ) {
		$declaration = rtrim( trim( (string) $declaration ), ';' );
		return preg_replace( '/^(-{0,2}[\w-]+)\s*:\s*/', '$1:', $declaration );
	}

	/**
	 * Serialise rule buckets, wrapping tablet/mobile in media queries and
	 * honouring selectors that start with their own @media. Output is minified.
	 *
	 * @param array $rules device => selector => props[].
	 * @return string
	 */
	private static function rules_to_css( array $rules ) {
		$css = '';
		foreach ( $rules as $device => $bucket ) {
			if ( empty( $bucket ) ) {
				continue;
			}
			$plain = '';
			$media = [];
			foreach ( $bucket as $selector => $props ) {
				$declaration = implode( ';', array_unique( array_map( [ __CLASS__, 'minify_declaration' ], $props ) ) );
				// "@media (query) .selector" / "@container [name] (query) .selector".
				$at = self::split_at_rule( $selector );
				if ( $at ) {
					$media[ $at[0] ][] = $at[1] . '{' . $declaration . '}';
				} else {
					$plain .= $selector . '{' . $declaration . '}';
				}
			}
			$inner = $plain;
			foreach ( $media as $query => $blocks ) {
				$inner .= $query . '{' . implode( '', $blocks ) . '}';
			}
			if ( 'desktop' !== $device ) {
				// Tablet / mobile values apply below their breakpoint, including the ones whose
				// selector brings its own @media / @container (nested inside the breakpoint).
				$max   = self::$breakpoints[ $device ] ?? 0;
				$inner = $inner && $max ? '@media (max-width:' . $max . 'px){' . $inner . '}' : '';
			}
			$css .= $inner;
		}
		return $css;
	}

	/**
	 * Splits "@media (hover: hover) and (min-width: 768px) .a:not(.b)" into
	 * [ '@media (hover: hover) and (min-width: 768px)', '.a:not(.b)' ], and the same for
	 * "@container [name] (query) selector". The query is read token by token (balanced
	 * parentheses, media keywords, commas), so brackets in the selector stay in the selector.
	 *
	 * @param string $selector Selector key.
	 * @return array|null [ at-rule prelude, selector ] or null for a plain selector.
	 */
	private static function split_at_rule( $selector ) {
		if ( ! preg_match( '/^@(media|container)\b/i', $selector, $m ) ) {
			return null;
		}
		$rule = strtolower( $m[1] );
		$s    = (string) substr( $selector, strlen( $m[0] ) );
		$len  = strlen( $s );
		$i    = 0;
		$out  = '';
		$name = 'container' === $rule; // A container query may start with the container's name.
		while ( $i < $len ) {
			while ( $i < $len && ctype_space( $s[ $i ] ) ) {
				$i++;
			}
			if ( $i >= $len ) {
				break;
			}
			if ( '(' === $s[ $i ] ) {
				$depth = 0;
				$start = $i;
				for ( ; $i < $len; $i++ ) {
					if ( '(' === $s[ $i ] ) {
						$depth++;
					} elseif ( ')' === $s[ $i ] && 0 === --$depth ) {
						$i++;
						break;
					}
				}
				$out .= ( '' === $out ? '' : ' ' ) . substr( $s, $start, $i - $start );
				$name = false;
				continue;
			}
			if ( ',' === $s[ $i ] ) {
				$out .= ',';
				$i++;
				continue;
			}
			if ( preg_match( '/\G(and|or|not|only|screen|print|all)\b/i', $s, $w, 0, $i ) || ( $name && preg_match( '/\G[a-z_-][\w-]*/i', $s, $w, 0, $i ) && ! in_array( $s[ $i + strlen( $w[0] ) ] ?? '', [ '.', '#', ':', '[', '>', '+', '~' ], true ) ) ) {
				$out .= ( '' === $out ? '' : ' ' ) . $w[0];
				$i   += strlen( $w[0] );
				$name = false;
				continue;
			}
			break; // The selector starts here.
		}
		$rest = trim( (string) substr( $s, $i ) );
		if ( '' === $out || '' === $rest ) {
			return null;
		}
		return [ '@' . $rule . ' ' . $out, $rest ];
	}

	/**
	 * A colour value is either a literal or "global:{id}" from the kit.
	 *
	 * @param string $value Control value.
	 * @return string CSS colour or var().
	 */
	public static function resolve_color( $value ) {
		if ( 0 === strpos( $value, 'global:' ) ) {
			$id = sanitize_key( substr( $value, 7 ) );
			return $id ? 'var(--shelfgrid-color-' . $id . ')' : '';
		}
		return $value;
	}

	private static function font_family_css( $family ) {
		if ( '' === $family ) {
			return '';
		}
		// "global:{id}": the font family of a kit typography preset (loaded by the kit itself).
		if ( 0 === strpos( $family, 'global:' ) ) {
			$id = sanitize_key( substr( $family, 7 ) );
			return $id ? 'var(--shelfgrid-typo-' . $id . '-font-family)' : '';
		}
		if ( Fonts::is_google( $family ) ) {
			self::$fonts[ $family ] = $family;
		}
		return Fonts::get_css_family( $family );
	}

	private static function fonts_import() {
		return self::$fonts ? Fonts::get_import_css( array_values( self::$fonts ) ) : '';
	}

	/* ---------------------------------------------------------------------
	 * Post level.
	 * ------------------------------------------------------------------ */

	/**
	 * CSS for every ShelfGrid block in a post (recursing into inner blocks and
	 * synced patterns).
	 *
	 * @param int $post_id Post id.
	 * @return string
	 */
	public static function generate_post( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return '';
		}
		self::$fonts = [];
		$css         = self::walk_blocks( parse_blocks( $post->post_content ), [ $post_id => true ] );
		return self::fonts_import() . $css;
	}

	private static function walk_blocks( array $blocks, array $seen ) {
		$css    = '';
		$plugin = Plugin::instance();
		foreach ( $blocks as $parsed ) {
			$name = $parsed['blockName'] ?? '';
			if ( 'core/block' === $name && ! empty( $parsed['attrs']['ref'] ) && empty( $seen[ $parsed['attrs']['ref'] ] ) ) {
				$ref = get_post( (int) $parsed['attrs']['ref'] );
				if ( $ref ) {
					$seen[ $ref->ID ] = true;
					$css             .= self::walk_blocks( parse_blocks( $ref->post_content ), $seen );
				}
				continue;
			}
			$block = $plugin->get_block( $name );
			if ( $block ) {
				$css .= self::generate_block( $block, $block->prepare_settings( (array) ( $parsed['attrs'] ?? [] ) ) );
			}
			if ( ! empty( $parsed['innerBlocks'] ) ) {
				$css .= self::walk_blocks( $parsed['innerBlocks'], $seen );
			}
		}
		return $css;
	}

	/**
	 * @return array [ 'dir' => path, 'url' => url ]
	 */
	public static function get_css_dir() {
		$uploads = wp_upload_dir();
		return [
			'dir' => trailingslashit( $uploads['basedir'] ) . 'shelfgrid',
			'url' => trailingslashit( $uploads['baseurl'] ) . 'shelfgrid',
		];
	}

	/**
	 * @param int $post_id Post id.
	 * @return string Absolute file path.
	 */
	public static function get_post_css_path( $post_id ) {
		return self::get_css_dir()['dir'] . '/post-' . (int) $post_id . '.css';
	}

	/**
	 * @param int $post_id Post id.
	 * @return string URL.
	 */
	public static function get_post_css_url( $post_id ) {
		return self::get_css_dir()['url'] . '/post-' . (int) $post_id . '.css';
	}

	/**
	 * (Re)generate and write the static file. Deletes it when the post no
	 * longer contains ShelfGrid blocks.
	 *
	 * @param int $post_id Post id.
	 * @return string The CSS (also when writing failed, so callers can inline it).
	 */
	public static function write_post_css( $post_id ) {
		$css  = self::generate_post( $post_id );
		$path = self::get_post_css_path( $post_id );

		if ( '' === trim( $css ) ) {
			self::delete_post_css( $post_id );
			return '';
		}

		$dir = dirname( $path );
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
			@file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore
		}

		// Minified, no header comment. Rebuilt on every save: do not edit by hand.
		if ( false !== @file_put_contents( $path, $css ) ) { // phpcs:ignore
			update_post_meta( $post_id, '_shelfgrid_bc_css_time', time() );
		}

		return $css;
	}

	/**
	 * Rebuild the CSS file of every post that contains ShelfGrid blocks (after a
	 * change that alters generated CSS everywhere, such as a variable rename).
	 *
	 * @return int Number of posts processed.
	 */
	public static function regenerate_all() {
		global $wpdb;
		$ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			"SELECT ID FROM {$wpdb->posts} WHERE post_type <> 'revision' AND post_status NOT IN ('auto-draft','trash') AND post_content LIKE '%<!-- wp:shelfgrid/%'"
		);
		foreach ( $ids as $id ) {
			self::write_post_css( (int) $id );
		}
		return count( $ids );
	}

	/**
	 * @param int $post_id Post id.
	 */
	public static function delete_post_css( $post_id ) {
		$path = self::get_post_css_path( $post_id );
		if ( file_exists( $path ) ) {
			@unlink( $path ); // phpcs:ignore
		}
		delete_post_meta( $post_id, '_shelfgrid_bc_css_time' );
	}
}
