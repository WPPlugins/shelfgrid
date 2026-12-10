<?php
/**
 * Control type constants, defaults and attribute mapping.
 *
 * Mirrors Elementor's Controls_Manager so block classes read the same way:
 *
 *     $this->add_control( 'title', [ 'type' => Controls::TEXT, ... ] );
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Controls {

	// Data controls.
	const TEXT        = 'text';
	const TEXTAREA    = 'textarea';
	const NUMBER      = 'number';
	const SELECT      = 'select';
	const SELECT2     = 'select2';
	const SWITCHER    = 'switcher';
	const COLOR       = 'color';
	const SLIDER      = 'slider';
	const DIMENSIONS  = 'dimensions';
	const CHOOSE      = 'choose';
	const URL         = 'url';
	const MEDIA       = 'media';
	const GALLERY     = 'gallery'; // Several images, in order: [ [ 'id' => int, 'url' => string ], … ].
	const ICONS       = 'icons';
	const FONT        = 'font';
	const BOX_SHADOW  = 'box_shadow';
	const TEXT_SHADOW = 'text_shadow';
	const CODE        = 'code';
	const HIDDEN      = 'hidden';
	const REPEATER    = 'repeater';

	/** Row + column gap pair (Elementor's GAPS). Value: [ row, column, unit, isLinked ]. */
	const GAPS = 'gaps';

	/** Grid of image previews (shape dividers). Options: value => [ 'title', 'image' ]. */
	const VISUAL_CHOICE = 'visual_choice';

	/**
	 * On/off switch that reveals the controls between start_popover() and
	 * end_popover() (Elementor's POPOVER_TOGGLE). Value = return_value or ''.
	 */
	const POPOVER_TOGGLE = 'popover_toggle';

	/**
	 * Global-kit typography preset picker. Value = preset id or '' (custom).
	 * Added automatically as the first field of every TYPOGRAPHY group.
	 */
	const GLOBAL_TYPOGRAPHY = 'global_typography';

	/**
	 * Options fetched over REST (/shelfgrid-bc/v1/options/{endpoint}) instead of
	 * declared in PHP. Args: 'endpoint' (post-types | taxonomies | terms |
	 * posts | authors | custom), 'multiple' (bool), 'searchable' (bool),
	 * 'depends' => [ 'query_param' => 'other_control_id' ] — the picker refetches
	 * (and clears) when a dependency changes. Value: string, or string[] when multiple.
	 */
	const REMOTE_SELECT = 'remote_select';

	// UI-only controls (no attribute is registered for them).
	const HEADING  = 'heading';
	const DIVIDER  = 'divider';
	const RAW_HTML = 'raw_html';
	const ALERT    = 'alert';

	/**
	 * Elementor's nested repeater (modules/nested-elements): the rows ARE the
	 * block's inner blocks, one child block per row, so nothing is stored on the
	 * parent. Args: 'child' (row block name, default the module's
	 * shelfgrid/nested-item), 'fields' (ids of the child's controls edited inline in
	 * each row), 'item_label', 'title_field' ('{{title}}'), 'default_title'
	 * ('Item #%d'), 'min_items'.
	 */
	const NESTED_REPEATER = 'nested_repeater';

	// Panel tabs.
	const TAB_CONTENT  = 'content';
	const TAB_LAYOUT   = 'layout';
	const TAB_STYLE    = 'style';
	const TAB_ADVANCED = 'advanced';

	/**
	 * Controls that only draw UI and never store a value.
	 *
	 * @param string $type Control type.
	 * @return bool
	 */
	public static function is_ui_control( $type ) {
		return in_array( $type, [ self::HEADING, self::DIVIDER, self::RAW_HTML, self::ALERT, self::NESTED_REPEATER ], true );
	}

	/**
	 * Gutenberg attribute type for a control type.
	 *
	 * @param string $type Control type.
	 * @return string|string[]
	 */
	public static function get_attribute_type( $type ) {
		switch ( $type ) {
			case self::NUMBER:
				return [ 'number', 'string' ];
			case self::SELECT2:
			case self::REPEATER:
			case self::GALLERY:
				return 'array';
			case self::SLIDER:
			case self::DIMENSIONS:
			case self::GAPS:
			case self::URL:
			case self::MEDIA:
			case self::ICONS:
			case self::BOX_SHADOW:
			case self::TEXT_SHADOW:
				return 'object';
			default:
				// Host types (e.g. an email editor's conditions rule list) declare their own attribute type.
				return apply_filters( 'shelfgrid_bc/attribute_type', 'string', $type );
		}
	}

	/**
	 * The "empty" value for a control type. Used as the default of responsive
	 * variants (tablet/mobile) and when a control declares no default.
	 *
	 * @param string $type Control type.
	 * @return mixed
	 */
	public static function get_empty_value( $type ) {
		switch ( $type ) {
			case self::SELECT2:
			case self::REPEATER:
			case self::GALLERY:
				return [];
			case self::SLIDER:
				return [ 'size' => '', 'unit' => 'px' ];
			case self::DIMENSIONS:
				return [ 'top' => '', 'right' => '', 'bottom' => '', 'left' => '', 'unit' => 'px', 'isLinked' => true ];
			case self::GAPS:
				return [ 'row' => '', 'column' => '', 'unit' => 'px', 'isLinked' => true ];
			case self::URL:
				return [ 'url' => '', 'is_external' => false, 'nofollow' => false ];
			case self::MEDIA:
				return [ 'id' => 0, 'url' => '', 'alt' => '' ];
			// library: '' | a registered icon library id (value = icon name, svg = inner markup, viewbox, stroke) | 'svg' (uploaded file: id + url).
			case self::ICONS:
				return [ 'library' => '', 'value' => '', 'svg' => '', 'viewbox' => '', 'stroke' => false, 'id' => 0, 'url' => '' ];
			// Shadows are off until a colour is picked (empty colour = no rule).
			case self::BOX_SHADOW:
				return [ 'horizontal' => 0, 'vertical' => 0, 'blur' => 10, 'spread' => 0, 'color' => '', 'position' => '' ];
			case self::TEXT_SHADOW:
				return [ 'horizontal' => 0, 'vertical' => 0, 'blur' => 10, 'color' => '' ];
			default:
				return '';
		}
	}

	/**
	 * Per-type UI defaults merged under the block author's args.
	 *
	 * @param string $type Control type.
	 * @return array
	 */
	public static function get_ui_defaults( $type ) {
		switch ( $type ) {
			case self::SLIDER:
				return [
					'size_units' => [ 'px' ],
					'range'      => [
						'px' => [ 'min' => 0, 'max' => 100, 'step' => 1 ],
						'%'  => [ 'min' => 0, 'max' => 100, 'step' => 1 ],
						'em' => [ 'min' => 0, 'max' => 10, 'step' => 0.1 ],
						'rem' => [ 'min' => 0, 'max' => 10, 'step' => 0.1 ],
						'vw' => [ 'min' => 0, 'max' => 100, 'step' => 1 ],
						'vh' => [ 'min' => 0, 'max' => 100, 'step' => 1 ],
						'deg' => [ 'min' => 0, 'max' => 360, 'step' => 1 ],
						's'  => [ 'min' => 0, 'max' => 3, 'step' => 0.1 ],
					],
				];
			case self::DIMENSIONS:
				return [ 'size_units' => [ 'px', '%', 'em' ] ];
			case self::GAPS:
				return [ 'size_units' => [ 'px', '%', 'em', 'rem', 'vw' ] ];
			case self::POPOVER_TOGGLE:
				return [ 'return_value' => 'yes' ];
			case self::VISUAL_CHOICE:
				return [ 'columns' => 2 ];
			case self::ALERT:
				return [ 'alert_type' => 'info' ];
			case self::SWITCHER:
				return [ 'return_value' => 'yes', 'label_on' => 'Yes', 'label_off' => 'No' ];
			case self::CHOOSE:
				return [ 'toggle' => true ];
			case self::NUMBER:
				return [ 'min' => null, 'max' => null, 'step' => 1 ];
			case self::MEDIA:
				return [ 'media_types' => [ 'image' ] ];
			case self::CODE:
				return [ 'language' => 'css', 'rows' => 10 ];
			default:
				return [];
		}
	}

	/**
	 * Normalise a raw control definition into the schema shape shared by the
	 * CSS generator and the editor script.
	 *
	 * @param string $id   Control id.
	 * @param array  $args Author-supplied args.
	 * @return array
	 */
	public static function normalize( $id, array $args ) {
		$type = $args['type'] ?? self::TEXT;
		$args = array_merge( self::get_ui_defaults( $type ), $args );

		$args['name']  = $id;
		$args['type']  = $type;
		$args['label'] = $args['label'] ?? '';

		if ( self::REMOTE_SELECT === $type ) {
			$args += [ 'multiple' => false, 'searchable' => false, 'depends' => [], 'endpoint' => 'posts' ];
		}

		if ( ! array_key_exists( 'default', $args ) ) {
			$args['default'] = self::REMOTE_SELECT === $type && ! empty( $args['multiple'] ) ? [] : self::get_empty_value( $type );
		} elseif ( is_array( $args['default'] ) && is_array( self::get_empty_value( $type ) ) ) {
			// Fill missing keys, e.g. a slider default of [ 'size' => 20 ] gets unit px.
			$args['default'] = array_merge( self::get_empty_value( $type ), $args['default'] );
		}

		// Options for select/select2/choose/visual_choice become ordered lists so JSON keeps order.
		// A SELECT may nest options under group labels: [ 'Fading' => [ 'fadeIn' => 'Fade In' ] ].
		if ( isset( $args['options'] ) && is_array( $args['options'] ) ) {
			$list = [];
			foreach ( $args['options'] as $value => $option ) {
				if ( ( self::SELECT === $type || self::SELECT2 === $type ) && is_array( $option ) ) {
					foreach ( $option as $sub_value => $sub_label ) {
						$list[] = [ 'value' => (string) $sub_value, 'label' => (string) $sub_label, 'group' => (string) $value ];
					}
				} elseif ( self::VISUAL_CHOICE === $type ) {
					$list[] = [
						'value' => (string) $value,
						'title' => $option['title'] ?? (string) $value,
						'image' => $option['image'] ?? '',
					];
				} elseif ( self::CHOOSE === $type ) {
					$list[] = [
						'value' => (string) $value,
						'title' => $option['title'] ?? (string) $value,
						'icon'  => $option['icon'] ?? 'marker',
					];
				} else {
					$list[] = [ 'value' => (string) $value, 'label' => (string) $option ];
				}
			}
			$args['options'] = $list;
		}

		if ( self::REPEATER === $type ) {
			$fields = $args['fields'] ?? [];
			if ( $fields instanceof Repeater ) {
				$fields = $fields->get_controls();
			}
			$args['fields'] = array_values( $fields );
		}

		if ( self::NESTED_REPEATER === $type ) {
			$args          += [ 'child' => 'shelfgrid/nested-item', 'fields' => [ 'title' ], 'item_label' => 'Item', 'title_field' => '{{title}}', 'default_title' => 'Item #%d', 'min_items' => 1 ];
			$args['fields'] = array_values( (array) $args['fields'] );
		}

		return $args;
	}
}
