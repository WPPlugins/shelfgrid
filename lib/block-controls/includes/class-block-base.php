<?php
/**
 * Base class every block extends. Provides the Elementor-style controls API
 * (sections, tabs, responsive and group controls) and renders view.php.
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class Block_Base {

	/** @var array[] Flat map of every control (incl. _tablet/_mobile variants), id => definition. */
	protected $controls = [];

	/** @var array[] Ordered panel sections with their items. */
	protected $sections = [];

	/** @var array Values for the instance being rendered. */
	protected $settings = [];

	/** @var \WP_Block|null */
	protected $block_instance = null;

	/** @var array Render attributes collected by add_render_attribute(). */
	protected $render_attributes = [];

	private $current_section = null;
	private $current_tabs    = null;
	private $current_tab     = null;
	private $controls_ready  = false;
	private $current_popover = null;
	private $last_control_id = '';

	/** @var array Raw attributes for the instance being rendered. */
	protected $attributes = [];

	/* ---------------------------------------------------------------------
	 * Identity — override in the block class.
	 * ------------------------------------------------------------------ */

	/** @return string Block slug, e.g. 'info-box' (registered as shelfgrid/info-box). */
	abstract public function get_name();

	/** @return string */
	abstract public function get_title();

	/** Declare controls with the add_* / start_* methods. */
	abstract protected function register_controls();

	/** @return string Dashicon slug. */
	public function get_icon() {
		return 'block-default';
	}

	/** @return string */
	public function get_description() {
		return '';
	}

	/** @return string[] */
	public function get_keywords() {
		return [];
	}

	/** @return string Block category slug. */
	public function get_category() {
		return 'shelfgrid';
	}

	/** @return string Full block name. */
	public function get_block_name() {
		return 'shelfgrid/' . $this->get_name();
	}

	/** @return string Path of the template rendered for this block. */
	public function get_view_path() {
		return dirname( ( new \ReflectionClass( $this ) )->getFileName() ) . '/view.php';
	}

	/** @return string Class prefix used for {{WRAPPER}}. */
	public function get_wrapper_prefix() {
		return 'shelfgrid-block-';
	}

	/**
	 * Selector {{WRAPPER}} resolves to. Override to raise specificity.
	 *
	 * @param string $id Instance id.
	 * @return string
	 */
	public function get_wrapper_selector( $id ) {
		return '.' . $this->get_wrapper_prefix() . $id;
	}

	/**
	 * Whether the block hosts inner blocks. Such blocks are drawn in the editor
	 * with useInnerBlocksProps (no ServerSideRender); their CSS, classes and
	 * decorative markup come from the /shelfgrid-bc/v1/preview endpoint.
	 *
	 * @return bool
	 */
	public function supports_inner_blocks() {
		return false;
	}

	/** @return string[]|null Allowed inner block names, null for all. */
	public function get_allowed_blocks() {
		return null;
	}

	/** @return array Block supports passed to register_block_type(). */
	public function get_block_supports() {
		return [
			'html'            => false,
			'className'       => false,
			'customClassName' => false,
		];
	}

	/** Register block-specific scripts/styles (called on init, before register_block_type). */
	public function register_assets() {}

	/** @return string[] Extra frontend style handles (loaded wherever the block is). */
	public function get_style_handles() {
		return [];
	}

	/** @return string[] Extra editor-only style handles. */
	public function get_editor_style_handles() {
		return [];
	}

	/**
	 * Extra data the editor script may need (structure presets, etc.).
	 *
	 * @return array
	 */
	public function get_editor_config() {
		return [];
	}

	/**
	 * Markup printed inside the wrapper before the inner blocks in the editor
	 * (backgrounds, shapes…). Inner-block blocks override it; view.php should
	 * print the same thing.
	 *
	 * @param array $settings Prepared settings.
	 * @return array [ 'before' => html, 'inner_before' => html ] (escaped).
	 */
	public function get_editor_decorations( array $settings ) {
		return [ 'before' => '', 'inner_before' => '' ];
	}
	/* ---------------------------------------------------------------------
	 * Controls API.
	 * ------------------------------------------------------------------ */

	/**
	 * @param string $id   Section id.
	 * @param array  $args [ 'label' => ..., 'tab' => Controls::TAB_*, 'condition' => [...] ].
	 */
	public function start_controls_section( $id, array $args = [] ) {
		$this->current_section = [
			'id'        => $id,
			'label'     => $args['label'] ?? $id,
			'tab'       => $args['tab'] ?? Controls::TAB_CONTENT,
			'condition'  => $args['condition'] ?? [],
			'conditions' => $args['conditions'] ?? [],
			'items'      => [],
		];
	}

	public function end_controls_section() {
		if ( $this->current_section ) {
			$this->sections[] = $this->current_section;
		}
		$this->current_section = null;
	}

	/** @param string $id Tabs group id. */
	public function start_controls_tabs( $id ) {
		$this->current_tabs = [ 'type' => 'tabs', 'id' => $id, 'tabs' => [] ];
	}

	/**
	 * @param string $id   Tab id.
	 * @param array  $args [ 'label' => ... ].
	 */
	public function start_controls_tab( $id, array $args = [] ) {
		$this->current_tab = [ 'id' => $id, 'label' => $args['label'] ?? $id, 'items' => [] ];
	}

	public function end_controls_tab() {
		if ( $this->current_tabs && $this->current_tab ) {
			$this->current_tabs['tabs'][] = $this->current_tab;
		}
		$this->current_tab = null;
	}

	public function end_controls_tabs() {
		if ( $this->current_tabs ) {
			$this->push_item( $this->current_tabs );
		}
		$this->current_tabs = null;
	}

	/**
	 * Register a control.
	 *
	 * Common args: type, label, default, description, placeholder, options,
	 * condition, selectors, selectors_dictionary, size_units, range, min, max,
	 * step, return_value, fields (repeater), separator ('before'|'after').
	 *
	 * @param string $id   Control id, becomes the block attribute name.
	 * @param array  $args Control args.
	 */
	public function add_control( $id, array $args ) {
		if ( isset( $this->controls[ $id ] ) ) {
			_doing_it_wrong( __METHOD__, esc_html( "Control '{$id}' is already registered." ), '1.0.0' );
			return;
		}
		$args            = Controls::normalize( $id, $args );
		$args['section'] = $this->current_section['id'] ?? '';
		$args['tab']     = $this->current_section['tab'] ?? Controls::TAB_CONTENT;

		$this->controls[ $id ] = $args;
		$this->push_item( [ 'type' => 'control', 'id' => $id ] );
		$this->last_control_id = $id;

		if ( ! empty( $args['responsive'] ) ) {
			foreach ( array_keys( CSS_Generator::breakpoints( $this ) ) as $device ) {
				$variant             = $args;
				$variant['name']     = "{$id}_{$device}";
				$variant['device']   = $device;
				$variant['parent']   = $id;
				$variant['default']  = $args[ "{$device}_default" ] ?? Controls::get_empty_value( $args['type'] );
				if ( is_array( $variant['default'] ) && is_array( Controls::get_empty_value( $args['type'] ) ) ) {
					$variant['default'] = array_merge( Controls::get_empty_value( $args['type'] ), $variant['default'] );
				}
				$this->controls[ "{$id}_{$device}" ] = $variant;
			}
		}
	}

	/**
	 * Same as add_control() but the editor shows a desktop/tablet/mobile switch
	 * and the CSS generator wraps tablet/mobile values in media queries.
	 * Attributes {$id}, {$id}_tablet and {$id}_mobile are created.
	 *
	 * @param string $id   Control id.
	 * @param array  $args Control args. 'tablet_default' / 'mobile_default' are honoured.
	 */
	public function add_responsive_control( $id, array $args ) {
		$args['responsive'] = true;
		$this->add_control( $id, $args );
	}

	/**
	 * @param string $type Group_Controls::* constant.
	 * @param array  $args [ 'name' => prefix, 'selector' => ..., 'label' => ..., 'condition' => [...], 'fields_options' => [...] ].
	 */
	public function add_group_control( $type, array $args ) {
		$popover = false;
		$fields = Group_Controls::get_fields( $type, $args );
		if ( Group_Controls::TYPOGRAPHY === $type && ! apply_filters( 'shelfgrid_bc/global_typography', true, $this ) ) {
			// A host whose output cannot use kit variables (email) drops the Preset field
			// and the conditions that hang off it.
			$preset = $args['name'] . '_global';
			unset( $fields[ $preset ] );
			foreach ( $fields as $id => $field ) {
				if ( isset( $field['condition'][ $preset ] ) ) {
					unset( $fields[ $id ]['condition'] );
				}
			}
		}
		foreach ( $fields as $id => $field ) {
			$this->add_control( $id, $field );
			// A 'toggle' group: the first field is a POPOVER_TOGGLE, the rest live inside it.
			if ( ! $popover && Controls::POPOVER_TOGGLE === $field['type'] && 'toggle' === ( $field['group']['display'] ?? '' ) ) {
				$this->start_popover();
				$popover = true;
			}
		}
		if ( $popover ) {
			$this->end_popover();
		}
	}

	/**
	 * Nest the controls added until end_popover() under the control added
	 * last (a Controls::POPOVER_TOGGLE). The editor shows them when it is on.
	 */
	public function start_popover() {
		$this->current_popover = [ 'type' => 'popover', 'toggle' => $this->last_control_id, 'items' => [] ];
	}

	public function end_popover() {
		if ( ! $this->current_popover ) {
			return;
		}
		$popover               = $this->current_popover;
		$this->current_popover = null;
		$this->push_item( $popover );
	}

	private function push_item( array $item ) {
		if ( $this->current_popover ) {
			$this->current_popover['items'][] = $item;
		} elseif ( $this->current_tab ) {
			$this->current_tab['items'][] = $item;
		} elseif ( $this->current_section ) {
			$this->current_section['items'][] = $item;
		} elseif ( 'control' !== $item['type'] || Controls::HIDDEN !== $this->controls[ $item['id'] ]['type'] ) {
			// Hidden controls (like _id) may live outside any section; everything else may not.
			_doing_it_wrong( __METHOD__, 'Controls must be added inside start_controls_section().', '1.0.0' );
		}
	}

	/**
	 * Advanced > Background and Advanced > Border on the wrapper, each with
	 * Normal / Hover tabs (Elementor's widget "_background" / "_border" sections).
	 * Ids are "_"-prefixed so they never clash with a block's own style controls.
	 */
	protected function register_advanced_box_controls() {
		$hover = '{{WRAPPER}}:hover';

		/* Background. */
		$this->start_controls_section( '_section_background', [ 'label' => 'Background', 'tab' => Controls::TAB_ADVANCED ] );

		$this->start_controls_tabs( '_tabs_background' );

		$this->start_controls_tab( '_tab_background_normal', [ 'label' => 'Normal' ] );
		$this->add_group_control( Group_Controls::BACKGROUND, [
			'name'     => '_background',
			'selector' => '{{WRAPPER}}',
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( '_tab_background_hover', [ 'label' => 'Hover' ] );
		$this->add_group_control( Group_Controls::BACKGROUND, [
			'name'     => '_background_hover',
			'selector' => $hover,
		] );
		$this->add_control( '_background_hover_transition', [
			'label'      => 'Transition Duration (s)',
			'type'       => Controls::SLIDER,
			'size_units' => [ 's' ],
			'range'      => [ 's' => [ 'min' => 0, 'max' => 3, 'step' => 0.1 ] ],
			'selectors'  => [ '{{WRAPPER}}' => 'transition: background {{SIZE}}s, border {{SIZE}}s, border-radius {{SIZE}}s, box-shadow {{SIZE}}s;' ],
		] );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* Border. */
		$this->start_controls_section( '_section_border', [ 'label' => 'Border', 'tab' => Controls::TAB_ADVANCED ] );

		$this->start_controls_tabs( '_tabs_border' );

		$this->start_controls_tab( '_tab_border_normal', [ 'label' => 'Normal' ] );
		$this->add_group_control( Group_Controls::BORDER, [
			'name'     => '_border',
			'selector' => '{{WRAPPER}}',
		] );
		$this->add_responsive_control( '_border_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em' ],
			'selectors'  => [ '{{WRAPPER}}' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'     => '_box_shadow',
			'selector' => '{{WRAPPER}}',
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( '_tab_border_hover', [ 'label' => 'Hover' ] );
		$this->add_group_control( Group_Controls::BORDER, [
			'name'     => '_border_hover',
			'selector' => $hover,
		] );
		$this->add_responsive_control( '_border_radius_hover', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em' ],
			'selectors'  => [ $hover => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'     => '_box_shadow_hover',
			'selector' => $hover,
		] );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Advanced tab every block gets. Override to add or remove controls.
	 */
	protected function register_advanced_controls() {
		$this->start_controls_section( '_section_layout', [ 'label' => 'Layout', 'tab' => Controls::TAB_ADVANCED ] );

		$this->add_responsive_control( '_margin', [
			'label'      => 'Margin',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em' ],
			'selectors'  => [ '{{WRAPPER}}' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( '_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em' ],
			'selectors'  => [ '{{WRAPPER}}' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( '_width', [
			'label'      => 'Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%', 'vw' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 1600 ] ],
			'selectors'  => [ '{{WRAPPER}}' => 'width: {{SIZE}}{{UNIT}}; max-width: 100%;' ],
		] );
		$this->add_control( '_z_index', [
			'label'     => 'Z-Index',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'selectors' => [ '{{WRAPPER}}' => 'z-index: {{VALUE}}; position: relative;' ],
		] );
		$this->add_control( '_css_id', [
			'label'       => 'CSS ID',
			'type'        => Controls::TEXT,
			'description' => 'Added to the wrapper as the id attribute.',
		] );
		$this->add_control( '_css_classes', [
			'label'       => 'CSS Classes',
			'type'        => Controls::TEXT,
			'description' => 'Extra classes for the wrapper, space separated.',
		] );

		$this->end_controls_section();

		$this->register_advanced_box_controls();

		$this->start_controls_section( '_section_responsive', [ 'label' => 'Responsive', 'tab' => Controls::TAB_ADVANCED ] );

		$this->add_control( '_hide_desktop', [
			'label'     => 'Hide On Desktop',
			'type'      => Controls::SWITCHER,
			'selectors' => [ '@media (min-width: 1025px) {{WRAPPER}}' => 'display: none !important;' ],
		] );
		$this->add_control( '_hide_tablet', [
			'label'     => 'Hide On Tablet',
			'type'      => Controls::SWITCHER,
			'selectors' => [ '@media (min-width: 768px) and (max-width: 1024px) {{WRAPPER}}' => 'display: none !important;' ],
		] );
		$this->add_control( '_hide_mobile', [
			'label'     => 'Hide On Mobile',
			'type'      => Controls::SWITCHER,
			'selectors' => [ '@media (max-width: 767px) {{WRAPPER}}' => 'display: none !important;' ],
		] );

		$this->end_controls_section();

		$this->start_controls_section( '_section_custom_css', [ 'label' => 'Custom CSS', 'tab' => Controls::TAB_ADVANCED ] );

		$this->add_control( '_custom_css', [
			'label'       => 'Custom CSS',
			'type'        => Controls::CODE,
			'language'    => 'css',
			'description' => 'Use "selector" to target the wrapper, e.g. selector .shelfgrid-title { color: red; }',
		] );

		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Schema.
	 * ------------------------------------------------------------------ */

	final protected function ensure_controls() {
		if ( $this->controls_ready ) {
			return;
		}
		$this->controls_ready = true;

		$this->add_control( '_id', [ 'type' => Controls::HIDDEN ] ); // pushes into no section on purpose.
		$this->register_controls();
		$this->register_advanced_controls();
		$this->end_controls_section();

		if ( $this->supports_inner_blocks() ) {
			// Always-set marker provided as block context, so nested blocks know they have a parent.
			$this->add_control( '_container', [ 'type' => Controls::HIDDEN, 'default' => 'yes' ] );
		}

		do_action( 'shelfgrid_bc/block/controls_registered', $this );
	}

	/** @return array[] */
	public function get_controls() {
		$this->ensure_controls();
		return $this->controls;
	}

	/** @return array[] */
	public function get_sections() {
		$this->ensure_controls();
		return $this->sections;
	}

	/**
	 * Block attributes for register_block_type().
	 *
	 * @return array
	 */
	public function get_attributes() {
		$attributes = [];
		foreach ( $this->get_controls() as $id => $control ) {
			if ( Controls::is_ui_control( $control['type'] ) ) {
				continue;
			}
			$type = Controls::get_attribute_type( $control['type'] );
			if ( Controls::REMOTE_SELECT === $control['type'] ) {
				$type = ! empty( $control['multiple'] ) ? 'array' : 'string';
			}
			// A control hidden by a block keeps the type of its value (e.g. a number), so saved
			// blocks still pass the block renderer's attribute check.
			if ( Controls::HIDDEN === $control['type'] && isset( $control['default'] ) ) {
				if ( is_int( $control['default'] ) || is_float( $control['default'] ) ) {
					$type = 'number';
				} elseif ( is_array( $control['default'] ) ) {
					$type = [ 'array', 'object' ];
				}
			}
			$attributes[ $id ] = [
				'type'    => $type,
				'default' => $control['default'],
			];
		}
		return $attributes;
	}

	/**
	 * Everything the editor script needs to draw the inspector.
	 *
	 * @return array
	 */
	public function get_schema() {
		$controls = [];
		foreach ( $this->get_controls() as $id => $control ) {
			unset( $control['selectors'], $control['selectors_dictionary'], $control['unit_selectors_dictionary'] );
			$controls[ $id ] = $control;
		}
		return [
			'name'           => $this->get_block_name(),
			'title'          => $this->get_title(),
			'description'    => $this->get_description(),
			'icon'           => $this->get_icon(),
			'category'       => $this->get_category(),
			'keywords'       => $this->get_keywords(),
			'sections'       => $this->get_sections(),
			'controls'       => $controls,
			'tabs'           => [
				Controls::TAB_CONTENT  => 'Content',
				Controls::TAB_LAYOUT   => 'Layout',
				Controls::TAB_STYLE    => 'Style',
				Controls::TAB_ADVANCED => 'Advanced',
			],
			'wrapper_prefix' => $this->get_wrapper_prefix(),
			'inner_blocks'   => $this->supports_inner_blocks(),
			'allowed_blocks' => $this->get_allowed_blocks(),
			'editor'         => $this->get_editor_config(),
		];
	}

	/* ---------------------------------------------------------------------
	 * Rendering.
	 * ------------------------------------------------------------------ */

	/**
	 * Fill missing keys with control defaults so view.php can read any setting.
	 *
	 * @param array $attributes Saved block attributes.
	 * @return array
	 */
	public function prepare_settings( array $attributes ) {
		$settings = [];
		foreach ( $this->get_controls() as $id => $control ) {
			if ( Controls::is_ui_control( $control['type'] ) ) {
				continue;
			}
			$value = array_key_exists( $id, $attributes ) ? $attributes[ $id ] : $control['default'];
			if ( is_array( $control['default'] ) && is_array( $value ) && ! in_array( $control['type'], [ Controls::REPEATER, Controls::SELECT2, Controls::GALLERY ], true ) ) {
				$value = array_merge( $control['default'], $value );
			}
			$settings[ $id ] = $value;
		}
		if ( '' === ( $settings['_id'] ?? '' ) ) {
			$settings['_id'] = substr( md5( wp_json_encode( $attributes ) ), 0, 7 );
		}
		$settings['_id'] = preg_replace( '/[^a-z0-9_-]/i', '', (string) $settings['_id'] );
		return $settings;
	}

	/**
	 * Classes derived from controls that declare `prefix_class` (Elementor style):
	 * value 'boxed' with prefix 'shelfgrid-econ--' -> shelfgrid-econ--boxed. Responsive
	 * variants become {prefix}{device}-{value}.
	 *
	 * @param array $settings Prepared settings.
	 * @return string[]
	 */
	public function get_prefix_classes( array $settings ) {
		$classes = [];
		foreach ( $this->get_controls() as $id => $control ) {
			if ( ! isset( $control['prefix_class'] ) || Controls::is_ui_control( $control['type'] ) ) {
				continue;
			}
			if ( ! CSS_Generator::is_visible( $control, $settings ) ) {
				continue;
			}
			$value = $settings[ $id ] ?? '';
			if ( is_array( $value ) || '' === $value || null === $value ) {
				continue;
			}
			if ( in_array( $control['type'], [ Controls::SWITCHER, Controls::POPOVER_TOGGLE ], true ) && $value !== ( $control['return_value'] ?? 'yes' ) ) {
				continue;
			}
			$device    = isset( $control['device'] ) ? $control['device'] . '-' : '';
			$classes[] = sanitize_html_class( $control['prefix_class'] . $device . $value );
		}
		return array_values( array_unique( array_filter( $classes ) ) );
	}

	/**
	 * Classes on the wrapper element. Override to add static ones.
	 *
	 * @return string[]
	 */
	public function get_wrapper_classes() {
		$classes = [
			'shelfgrid-block',
			'shelfgrid-' . $this->get_name(),
			$this->get_wrapper_prefix() . $this->get_id(),
		];
		if ( ! empty( $this->attributes['align'] ) ) {
			$classes[] = 'align' . sanitize_html_class( $this->attributes['align'] );
		}
		$classes = array_merge( $classes, $this->get_prefix_classes( $this->settings ) );
		if ( ! empty( $this->settings['_css_classes'] ) ) {
			$classes = array_merge( $classes, preg_split( '/\s+/', trim( $this->settings['_css_classes'] ) ) );
		}
		return $classes;
	}

	/** @return string HTML tag of the wrapper. */
	protected function get_html_tag() {
		return 'div';
	}

	/**
	 * Hook to add attributes to '_wrapper' before it is printed (links, data-*).
	 */
	protected function add_render_attributes() {
		$this->add_render_attribute( '_wrapper', 'class', $this->get_wrapper_classes() );
		if ( ! empty( $this->settings['_css_id'] ) ) {
			$this->add_render_attribute( '_wrapper', 'id', $this->settings['_css_id'] );
		}
	}

	/**
	 * Load settings for an instance without rendering it (editor preview endpoint).
	 *
	 * @param array          $attributes Block attributes.
	 * @param \WP_Block|null $block      Block instance.
	 */
	public function set_instance( array $attributes, $block = null ) {
		$this->attributes        = $attributes;
		$this->settings          = $this->prepare_settings( $attributes );
		$this->block_instance    = $block;
		$this->render_attributes = [];
	}

	/**
	 * register_block_type() render_callback.
	 *
	 * @param array     $attributes Block attributes.
	 * @param string    $content    Rendered inner blocks ('' for leaf blocks).
	 * @param \WP_Block $block      Block instance.
	 * @return string
	 */
	public function render_block( $attributes, $content, $block ) {
		$this->set_instance( (array) $attributes, $block );
		$this->add_render_attributes();

		ob_start();
		$this->render( (string) $content );
		$inner = ob_get_clean();

		$style = '';
		if ( Plugin::is_editor_preview() ) {
			// Editor: inline the CSS so ServerSideRender shows live styles.
			$style = '<style>' . CSS_Generator::generate_block( $this, $this->settings ) . '</style>';
		} else {
			$post_id = $block->context['postId'] ?? get_the_ID();
			Plugin::instance()->enqueue_post_css( (int) $post_id );
		}

		$tag = $this->get_html_tag();

		return $style . '<' . $tag . ' ' . $this->get_render_attribute_string( '_wrapper' ) . '>' . $inner . '</' . $tag . '>';
	}

	/**
	 * Include view.php. $settings, $content, $block and $this are in scope there.
	 *
	 * @param string $content Rendered inner blocks.
	 */
	protected function render( $content = '' ) {
		$settings = $this->settings; // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$block    = $this;           // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$view     = $this->get_view_path();
		if ( file_exists( $view ) ) {
			include $view;
		} elseif ( $this->supports_inner_blocks() ) {
			echo $content; // phpcs:ignore WordPress.Security.EscapeOutput
		} else {
			echo '<p>' . esc_html( 'Missing view: ' . $view ) . '</p>';
		}
	}

	/* ---------------------------------------------------------------------
	 * Helpers available inside view.php.
	 * ------------------------------------------------------------------ */

	/** @return string Unique element id used in {{WRAPPER}}. */
	public function get_id() {
		return $this->settings['_id'] ?? '';
	}

	/**
	 * @param string|null $key    Setting id, or null for the whole array.
	 * @param string      $device '' | 'tablet' | 'mobile' for responsive controls.
	 * @return mixed
	 */
	public function get_settings( $key = null, $device = '' ) {
		if ( null === $key ) {
			return $this->settings;
		}
		if ( $device ) {
			$key .= '_' . $device;
		}
		return $this->settings[ $key ] ?? null;
	}

	/** Alias to read like Elementor widgets. */
	public function get_settings_for_display( $key = null ) {
		return $this->get_settings( $key );
	}

	/**
	 * @param string       $element Arbitrary element name.
	 * @param string       $key     Attribute name.
	 * @param string|array $value   Value(s); arrays are space-joined.
	 */
	public function add_render_attribute( $element, $key, $value ) {
		$value = (array) $value;
		if ( ! isset( $this->render_attributes[ $element ][ $key ] ) ) {
			$this->render_attributes[ $element ][ $key ] = [];
		}
		$this->render_attributes[ $element ][ $key ] = array_merge( $this->render_attributes[ $element ][ $key ], $value );
	}

	/**
	 * @param string $element Element name.
	 * @return string Escaped `key="value"` pairs.
	 */
	public function get_render_attribute_string( $element ) {
		if ( empty( $this->render_attributes[ $element ] ) ) {
			return '';
		}
		$pairs = [];
		foreach ( $this->render_attributes[ $element ] as $key => $values ) {
			$values  = array_values( array_unique( array_filter( array_map( 'strval', $values ), 'strlen' ) ) );
			$pairs[] = esc_attr( $key ) . '="' . esc_attr( implode( ' ', $values ) ) . '"';
		}
		return implode( ' ', $pairs );
	}

	/**
	 * Add href/target/rel from a URL control to a render element.
	 *
	 * @param string $element Element name.
	 * @param array  $url     URL control value.
	 */
	public function add_link_attributes( $element, array $url ) {
		if ( empty( $url['url'] ) ) {
			return;
		}
		$this->add_render_attribute( $element, 'href', esc_url( $url['url'] ) );
		if ( ! empty( $url['is_external'] ) ) {
			$this->add_render_attribute( $element, 'target', '_blank' );
			$this->add_render_attribute( $element, 'rel', 'noopener' );
		}
		if ( ! empty( $url['nofollow'] ) ) {
			$this->add_render_attribute( $element, 'rel', 'nofollow' );
		}
	}

	/**
	 * WP_Query for a Group_Controls::QUERY group.
	 *
	 * @param string $name Group name passed to add_group_control().
	 * @return \WP_Query
	 */
	public function get_query( $name ) {
		$post_id = $this->block_instance->context['postId'] ?? get_the_ID();
		return Query::run( $this->settings, $name, [ 'post_id' => (int) $post_id ] );
	}

	/**
	 * Background video markup for a Group_Controls::BACKGROUND group set to
	 * "video" (and enqueues its script). Print it inside the element the
	 * group's selector targets; '' for any other background type.
	 *
	 * @param string $name Group name passed to add_group_control().
	 * @return string Escaped HTML.
	 */
	public function get_background_video( $name ) {
		return Video::from_settings( $this->settings, $name );
	}

	/**
	 * Background slideshow markup for a BACKGROUND group whose type is
	 * "slideshow" (print it where the video goes); '' otherwise.
	 *
	 * @param string $name Group name.
	 * @return string
	 */
	public function get_background_slideshow( $name ) {
		return Slideshow::from_settings( $this->settings, $name );
	}

	/**
	 * Class that {{CURRENT_ITEM}} resolves to for a repeater row.
	 *
	 * @param array $item Repeater row.
	 * @return string
	 */
	public function get_repeater_item_class( array $item ) {
		return 'shelfgrid-repeater-item-' . ( $item['_id'] ?? '' );
	}

	/**
	 * <img> for a MEDIA control value, using the attachment when available.
	 *
	 * @param array  $media Media control value.
	 * @param string $size  Image size.
	 * @param array  $attr  Extra attributes.
	 * @return string
	 */
	public function get_image_html( array $media, $size = 'large', array $attr = [] ) {
		if ( ! empty( $media['id'] ) ) {
			$html = wp_get_attachment_image( (int) $media['id'], $size, false, $attr );
			if ( $html ) {
				return $html;
			}
		}
		if ( ! empty( $media['url'] ) ) {
			$attr_string = '';
			foreach ( $attr as $k => $v ) {
				$attr_string .= ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
			}
			return '<img src="' . esc_url( $media['url'] ) . '" alt="' . esc_attr( $media['alt'] ?? '' ) . '"' . $attr_string . ' />';
		}
		return '';
	}

	/**
	 * Inline <svg> for an ICONS control value: an icon from any registered
	 * library (Bootstrap built in, others via the shelfgrid_bc/icon_libraries filter;
	 * its markup + viewBox are saved with the block, so the frontend loads no
	 * icon font or JSON) or an uploaded SVG file. Sanitised either way.
	 * '' when empty or unreadable.
	 *
	 * @param array $icon ICONS control value.
	 * @param array $attr Extra attributes for the <svg> (class is appended to "shelfgrid-icon").
	 * @return string
	 */
	public function get_icon_html( array $icon, array $attr = [] ) {
		$library = $icon['library'] ?? '';
		$inner   = '';
		$box     = '0 0 16 16';

		if ( '' !== $library && 'svg' !== $library ) {
			$inner = (string) ( $icon['svg'] ?? '' );
			if ( ! empty( $icon['viewbox'] ) && preg_match( '/^[\d.\s,-]+$/', (string) $icon['viewbox'] ) ) {
				$box = trim( (string) $icon['viewbox'] );
			}
		} elseif ( 'svg' === $library ) {
			$id   = (int) ( $icon['id'] ?? 0 );
			$file = $id && 'image/svg+xml' === get_post_mime_type( $id ) ? get_attached_file( $id ) : '';
			if ( ! $file || ! is_readable( $file ) || filesize( $file ) > 200 * 1024 ) {
				return '';
			}
			$svg = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( ! preg_match( '/<svg\b([^>]*)>(.*)<\/svg>/is', $svg, $m ) ) {
				return '';
			}
			$inner = $m[2];
			if ( preg_match( '/viewBox\s*=\s*["\']([\d.\s,-]+)["\']/i', $m[1], $vb ) ) {
				$box = trim( $vb[1] );
			} elseif ( preg_match( '/\bwidth\s*=\s*["\']([\d.]+)/i', $m[1], $w ) && preg_match( '/\bheight\s*=\s*["\']([\d.]+)/i', $m[1], $h ) ) {
				$box = '0 0 ' . $w[1] . ' ' . $h[1];
			}
		}

		$inner = trim( wp_kses( preg_replace( '/<!--.*?-->/s', '', $inner ), self::get_svg_kses_rules() ) );
		if ( '' === $inner ) {
			return '';
		}

		$attr['class'] = trim( 'shelfgrid-icon ' . ( $attr['class'] ?? '' ) );
		$attr         += [ 'aria-hidden' => 'true', 'focusable' => 'false' ];
		$attr_string   = '';
		foreach ( $attr as $k => $v ) {
			$attr_string .= ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
		}
		// Outline sets (library 'stroke' => true) follow the Feather / Lucide / Tabler convention.
		$paint = empty( $icon['stroke'] ) ? ' fill="currentColor"' : ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="' . esc_attr( $box ) . '"' . $paint . $attr_string . '>' . $inner . '</svg>';
	}

	/** @return array wp_kses() allow-list for SVG children (no scripts, event handlers or foreignObject). */
	public static function get_svg_kses_rules() {
		$common = array_fill_keys(
			[ 'id', 'class', 'style', 'fill', 'fill-rule', 'fill-opacity', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-opacity', 'opacity', 'transform', 'clip-path', 'clip-rule', 'mask', 'vector-effect' ],
			true
		);
		$shape = $common + array_fill_keys( [ 'd', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'width', 'height', 'points', 'pathlength' ], true );
		return [
			'g'              => $common,
			'defs'           => [],
			'title'          => [],
			'desc'           => [],
			'path'           => $shape,
			'circle'         => $shape,
			'ellipse'        => $shape,
			'line'           => $shape,
			'polyline'       => $shape,
			'polygon'        => $shape,
			'rect'           => $shape,
			'use'            => $shape + [ 'href' => true, 'xlink:href' => true ],
			'symbol'         => $common + [ 'viewbox' => true ],
			'clippath'       => [ 'id' => true, 'clippathunits' => true ],
			'mask'           => [ 'id' => true, 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'maskunits' => true ],
			'lineargradient' => [ 'id' => true, 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true, 'gradientunits' => true, 'gradienttransform' => true ],
			'radialgradient' => [ 'id' => true, 'cx' => true, 'cy' => true, 'r' => true, 'fx' => true, 'fy' => true, 'gradientunits' => true, 'gradienttransform' => true ],
			'stop'           => [ 'offset' => true, 'stop-color' => true, 'stop-opacity' => true, 'style' => true ],
		];
	}
}
