<?php
/**
 * Container block: a port of Elementor's Container element
 * (includes/elements/container.php, Elementor 4.1.4) to a nestable Gutenberg
 * block. Layout / Style / Advanced tabs, flex + grid, boxed + full width,
 * responsive controls, background + overlay + border (normal/hover), shape
 * dividers, background slideshow (Splide), transform, entrance animation, positioning, custom attributes
 * and custom CSS. Markup in view.php; the editor canvas is the inner-block
 * edit in assets/editor.js, fed by the /shelfgrid-bc/v1/preview endpoint.
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC\Blocks;

use SHELFGRID_BC\Block_Base;
use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID_BC\Shapes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Container_Block extends Block_Base {

	const HTML_TAGS = [ 'div', 'header', 'footer', 'main', 'article', 'section', 'aside', 'nav', 'a' ];

	const FRONTEND_STYLE   = 'shelfgrid-bc-container';
	const ANIMATIONS_STYLE = 'shelfgrid-bc-container-animations';
	const EDITOR_STYLE     = 'shelfgrid-bc-container-editor';
	const FRONTEND_SCRIPT  = 'shelfgrid-bc-container';
	const HSCROLL_SCRIPT   = 'shelfgrid-bc-container-hscroll';

	/**
	 * Site-wide defaults the base stylesheet falls back to (Elementor reads
	 * these from its kit: Content Width, Container Padding, Gaps).
	 *
	 * @return array [ 'container_width' => '1140px', 'padding' => '10px', 'gap' => '20px' ]
	 */
	public static function get_defaults() {
		$defaults = [
			'container_width' => '1140px',
			'padding'         => '10px',
			'gap'             => '20px',
		];

		// Borrow the active Elementor kit's values when Elementor is running.
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->kits_manager ) ) {
			try {
				$kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
				if ( $kit ) {
					$width = $kit->get_settings_for_display( 'container_width' );
					if ( is_array( $width ) && '' !== ( $width['size'] ?? '' ) ) {
						$defaults['container_width'] = $width['size'] . ( $width['unit'] ?? 'px' );
					}
					$gap = $kit->get_settings_for_display( 'space_between_widgets' );
					if ( is_array( $gap ) && '' !== ( $gap['column'] ?? $gap['size'] ?? '' ) ) {
						$defaults['gap'] = ( $gap['column'] ?? $gap['size'] ) . ( $gap['unit'] ?? 'px' );
					}
				}
			} catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement
				// Keep the plain defaults.
			}
		}

		// Values set on the ShelfGrid > Global Kit page win over everything else.
		$settings = \SHELFGRID_BC\Kit::instance()->get()['settings'];
		$map      = [ 'container_width' => 'container_width', 'container_padding' => 'padding', 'widgets_spacing' => 'gap' ];
		foreach ( $map as $kit_key => $key ) {
			if ( is_numeric( $settings[ $kit_key ] ?? null ) ) {
				$defaults[ $key ] = ( 0 + $settings[ $kit_key ] ) . 'px';
			}
		}

		return apply_filters( 'shelfgrid_bc/container_defaults', $defaults );
	}

	public function register_assets() {
		$url      = SHELFGRID_BC_URL . 'blocks/container/assets/';
		$defaults = self::get_defaults();

		wp_register_style( self::FRONTEND_STYLE, $url . 'frontend.css', [ 'shelfgrid-bc-frontend' ], SHELFGRID_BC_VERSION );
		wp_add_inline_style(
			self::FRONTEND_STYLE,
			':root{--shelfgrid-container-max-width:' . esc_attr( $defaults['container_width'] ) . ';--shelfgrid-container-padding:' . esc_attr( $defaults['padding'] ) . ';--shelfgrid-widgets-spacing:' . esc_attr( $defaults['gap'] ) . '}'
		);
		wp_register_style( self::ANIMATIONS_STYLE, $url . 'animations.css', [], SHELFGRID_BC_VERSION );
		wp_register_style( self::EDITOR_STYLE, $url . 'editor.css', [], SHELFGRID_BC_VERSION );
		wp_register_script( self::FRONTEND_SCRIPT, $url . 'frontend.js', [], SHELFGRID_BC_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
		wp_register_script( self::HSCROLL_SCRIPT, $url . 'hscroll.js', [], SHELFGRID_BC_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
	}

	public function get_style_handles() {
		// Animations load in the editor too, so the preview matches.
		return [ self::FRONTEND_STYLE, self::ANIMATIONS_STYLE ];
	}

	public function get_editor_style_handles() {
		return [ self::EDITOR_STYLE ];
	}

	public function get_name() {
		return 'container';
	}

	public function get_title() {
		return 'Container (ShelfGrid)';
	}

	public function get_icon() {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h4v8H7z M13 8h4v3h-4z M13 13h4v3h-4z"/></svg>';
	}

	public function get_description() {
		return 'Flexbox or grid layout container.';
	}

	public function get_keywords() {
		return [ 'container', 'flex', 'flexbox', 'grid', 'section', 'row', 'column', 'layout', 'elementor', 'shelfgrid' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-econ-';
	}

	/** Two classes, like Elementor's .elementor-element.elementor-element-{id}, so the base stylesheet never wins. */
	public function get_wrapper_selector( $id ) {
		return '.shelfgrid-econ.shelfgrid-econ-' . $id;
	}

	public function supports_inner_blocks() {
		return true;
	}

	public function get_block_supports() {
		return [
			'html'            => false,
			'className'       => false,
			'customClassName' => false,
			'anchor'          => false,
			'align'           => [ 'wide', 'full' ],
		];
	}

	/**
	 * Structure presets for the empty-container picker (a tree of widths).
	 */
	public function get_editor_config() {
		$row = function ( array $children ) {
			return [ 'direction' => 'row', 'children' => $children ];
		};
		$col = function ( $width, array $children ) {
			return [ 'width' => $width, 'direction' => 'column', 'children' => $children ];
		};
		return [
			'shapes'         => Shapes::get_editor_data(),
			'shapes_url'     => SHELFGRID_BC_URL . 'blocks/container/assets/shapes/',
			'child_defaults' => [ 'content_width' => 'full' ],
			// Inserter entries for the same block with preset attributes (registerBlockVariation).
			'variations'     => [
				[
					'name'        => 'inner-container',
					'title'       => 'Inner Container',
					'description' => 'Full-width container. Drop blocks straight in, no structure picker.',
					'icon'        => 'full',
					'keywords'    => [ 'inner', 'full', 'section', 'wrapper' ],
					'attributes'  => [ 'content_width' => 'full' ],
				],
			],
			'presets'        => [
				[ 'key' => '100', 'title' => 'One column' ] + $row( [ 100 ] ),
				[ 'key' => '50-50', 'title' => 'Two columns' ] + $row( [ 50, 50 ] ),
				[ 'key' => '33-66', 'title' => '1/3 + 2/3' ] + $row( [ 33.3333, 66.6666 ] ),
				[ 'key' => '66-33', 'title' => '2/3 + 1/3' ] + $row( [ 66.6666, 33.3333 ] ),
				[ 'key' => '33-33-33', 'title' => 'Three columns' ] + $row( [ 33.3333, 33.3333, 33.3333 ] ),
				[ 'key' => '25-25-25-25', 'title' => 'Four columns' ] + $row( [ 25, 25, 25, 25 ] ),
				[ 'key' => '25-50-25', 'title' => '1/4 + 1/2 + 1/4' ] + $row( [ 25, 50, 25 ] ),
				[ 'key' => '25-25-50', 'title' => '1/4 + 1/4 + 1/2' ] + $row( [ 25, 25, 50 ] ),
				[ 'key' => '50-25-25', 'title' => '1/2 + 1/4 + 1/4' ] + $row( [ 50, 25, 25 ] ),
				[ 'key' => '100-100', 'title' => 'Two rows', 'direction' => 'column', 'children' => [ 100, 100 ] ],
				[ 'key' => '50-c50', 'title' => 'Column + two rows' ] + $row( [ 50, $col( 50, [ 100, 100 ] ) ] ),
				[ 'key' => 'c50-50', 'title' => 'Two rows + column' ] + $row( [ $col( 50, [ 100, 100 ] ), 50 ] ),
			],
		];
	}

	/* ---------------------------------------------------------------------
	 * Controls.
	 * ------------------------------------------------------------------ */

	protected function register_controls() {
		$this->register_layout_tab();
		$this->register_style_tab();
	}

	/* --- Layout tab ----------------------------------------------------- */

	protected function register_layout_tab() {
		$this->register_container_layout_controls();
		$this->register_items_layout_controls();
		$this->register_horizontal_scroll_controls();
	}

	protected function register_container_layout_controls() {
		$this->start_controls_section( 'section_layout_container', [
			'label' => 'Container',
			'tab'   => Controls::TAB_LAYOUT,
		] );

		$this->add_control( 'container_type', [
			'label'        => 'Container Layout',
			'type'         => Controls::CHOOSE,
			'inline'       => true,
			'toggle'       => false,
			'default'      => 'flex',
			'prefix_class' => 'shelfgrid-econ--',
			'options'      => [
				'flex' => [ 'title' => 'Flexbox', 'icon' => 'flexbox' ],
				'grid' => [ 'title' => 'Grid', 'icon' => 'grid' ],
			],
			'selectors'    => [ '{{WRAPPER}}' => '--display: {{VALUE}};' ],
			'skip_default_css' => true, // frontend.css: .shelfgrid-econ { --display: flex }
			'separator'    => 'after',
		] );

		$this->add_control( 'content_width', [
			'label'        => 'Content Width',
			'type'         => Controls::CHOOSE,
			'inline'       => true,
			'toggle'       => false,
			'default'      => 'boxed',
			'prefix_class' => 'shelfgrid-econ--',
			'options'      => [
				'boxed' => [ 'title' => 'Boxed', 'icon' => 'boxed' ],
				'full'  => [ 'title' => 'Full Width', 'icon' => 'full' ],
			],
		] );

		$width = [
			'min_affected_device' => true,
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 500, 'max' => 1600 ] ],
		];

		$this->add_responsive_control( 'width', $width + [
			'label'       => 'Width',
			'default'     => [ 'unit' => '%' ],
			'placeholder' => [ 'size' => 100, 'unit' => '%' ],
			'selectors'   => [ '{{WRAPPER}}' => '--width: {{SIZE}}{{UNIT}};' ],
			'condition'   => [ 'content_width' => 'full' ],
		] );

		// Full padding (ported from the-pack-addon's Elementor container extension):
		// on a full-width container, pad one side so the content edge lines up with
		// a boxed container of the given max width while the background still bleeds
		// to the viewport edge. padding-left = (100% - max width) / 2, never less than
		// the Padding control's own value (frontend.css .shelfgrid-econ--full-pad-*), so a
		// screen narrower than the max width keeps the normal padding instead of 0.
		$this->add_control( 'full_padding', [
			'label'        => 'Full Padding',
			'type'         => Controls::CHOOSE,
			'inline'       => true,
			'default'      => '',
			'prefix_class' => 'shelfgrid-econ--full-pad-',
			'options'      => [
				'left'  => [ 'title' => 'Left', 'icon' => 'h-align-left' ],
				'right' => [ 'title' => 'Right', 'icon' => 'h-align-right' ],
			],
			'description'  => 'Pads one side so the content starts where a boxed container of the Max Width below would, while the background stays full width.',
			'condition'    => [ 'content_width' => 'full' ],
		] );

		$this->add_responsive_control( 'full_padding_max_width', [
			'label'       => 'Max Width',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
			'range'       => [
				'px' => [ 'min' => 0, 'max' => 2000 ],
				'%'  => [ 'min' => 0, 'max' => 100 ],
			],
			'default'     => [ 'size' => (int) self::get_defaults()['container_width'], 'unit' => 'px' ],
			'placeholder' => [ 'size' => (int) self::get_defaults()['container_width'], 'unit' => 'px' ],
			'selectors'   => [ '{{WRAPPER}}' => '--full-pad-max-width: {{SIZE}}{{UNIT}};' ],
			'condition'   => [ 'content_width' => 'full', 'full_padding!' => '' ],
		] );

		$this->add_responsive_control( 'boxed_width', $width + [
			'label'       => 'Width',
			'default'     => [ 'unit' => 'px' ],
			'placeholder' => [ 'size' => (int) self::get_defaults()['container_width'], 'unit' => 'px' ],
			'selectors'   => [ '{{WRAPPER}}' => '--content-width: {{SIZE}}{{UNIT}};' ],
			'condition'   => [ 'content_width' => 'boxed' ],
		] );

		$this->add_responsive_control( 'min_height', [
			'label'       => 'Min Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'em', 'rem', 'vh', 'custom' ],
			'range'       => [ 'px' => [ 'max' => 1440 ] ],
			'description' => 'To achieve full height Container use 100vh.',
			'selectors'   => [ '{{WRAPPER}}' => '--min-height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Controls::FLEX_CONTAINER, [
			'name'      => 'flex',
			'selector'  => '{{WRAPPER}}',
			'condition' => [ 'container_type' => [ 'flex' ] ],
		] );

		$this->add_group_control( Group_Controls::GRID_CONTAINER, [
			'name'      => 'grid',
			'selector'  => '{{WRAPPER}}',
			'condition' => [ 'container_type' => [ 'grid' ] ],
		] );

		$this->end_controls_section();
	}

	protected function register_items_layout_controls() {
		$this->start_controls_section( 'section_layout_additional_options', [
			'label' => 'Additional Options',
			'tab'   => Controls::TAB_LAYOUT,
		] );

		$this->add_control( 'overflow', [
			'label'     => 'Overflow',
			'type'      => Controls::CHOOSE,
			'inline'    => true,
			'toggle'    => false,
			'default'   => '',
			'options'   => [
				''       => [ 'title' => 'Default', 'icon' => 'overflow-visible' ],
				'hidden' => [ 'title' => 'Hidden', 'icon' => 'overflow-hidden' ],
				'auto'   => [ 'title' => 'Auto (scroll)', 'icon' => 'overflow-auto' ],
			],
			'selectors' => [ '{{WRAPPER}}' => '--overflow: {{VALUE}};' ],
		] );

		$tags = [ '' => 'Default' ];
		foreach ( self::HTML_TAGS as $tag ) {
			$tags[ $tag ] = 'a' === $tag ? 'a (link)' : $tag;
		}

		$this->add_control( 'html_tag', [
			'label'   => 'HTML Tag',
			'type'    => Controls::SELECT,
			'options' => $tags,
		] );

		$this->add_control( 'link_note', [
			'type'       => Controls::ALERT,
			'alert_type' => 'warning',
			'content'    => 'Don’t add links to elements nested in this container - it will break the layout.',
			'condition'  => [ 'html_tag' => 'a' ],
		] );

		$this->add_control( 'link', [
			'label'     => 'Link',
			'type'      => Controls::URL,
			'condition' => [ 'html_tag' => 'a' ],
		] );

		$this->end_controls_section();
	}

	/**
	 * Scroll-pinned horizontal scroll (wpdeveloper.com's "stage" pattern):
	 * the container pins while the page scrolls, and every container directly
	 * inside it slides left by its own overflow. Top-level containers only:
	 * editor.js passes __is_child for the section condition, render_block()
	 * checks is_child() on the front end. The markup (.shelfgrid-hs wrapper and
	 * spacer) is added in render_block(); styles in frontend.css; motion in
	 * hscroll.js, which loads only on pages that use it.
	 */
	protected function register_horizontal_scroll_controls() {
		$this->start_controls_section( 'section_horizontal_scroll', [
			'label'     => 'Horizontal Scroll',
			'tab'       => Controls::TAB_LAYOUT,
			'condition' => [ '__is_child' => '' ],
		] );

		$this->add_control( 'hscroll', [
			'label'        => 'Horizontal Scroll',
			'type'         => Controls::SWITCHER,
			'default'      => '',
			'prefix_class' => 'shelfgrid-econ--hscroll-',
			'description'  => 'When this container reaches the top of the screen it pins, and the containers directly inside it scroll sideways as the page scrolls. Set the inner container to Direction: Row; its items are the slides and keep their own widths. Not with Absolute / Fixed position, and a parent with Overflow: Hidden stops the pin.',
			'condition'    => [ 'position' => '' ],
		] );

		$this->add_responsive_control( 'hscroll_top', [
			'label'      => 'Pin Offset Top',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'vh', 'custom' ],
			'range'      => [
				'px' => [ 'min' => 0, 'max' => 300 ],
				'vh' => [ 'min' => 0, 'max' => 50 ],
			],
			'default'    => [ 'size' => 0, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}}' => '--shelfgrid-hs-top: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'hscroll' => 'yes', 'position' => '' ],
		] );

		$this->add_control( 'hscroll_speed', [
			'label'       => 'Scroll Length',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'x' ],
			'range'       => [ 'x' => [ 'min' => 0.5, 'max' => 3, 'step' => 0.1 ] ],
			'default'     => [ 'size' => 1, 'unit' => 'x' ],
			'description' => 'Page scroll per pixel of sideways travel. Higher is slower.',
			'selectors'   => [ '{{WRAPPER}}' => '--shelfgrid-hs-speed: {{SIZE}};' ],
			'condition'   => [ 'hscroll' => 'yes', 'position' => '' ],
		] );

		$this->add_control( 'hscroll_off', [
			'label'       => 'Disable On',
			'type'        => Controls::SELECT,
			'default'     => 'mobile',
			'options'     => [
				''       => 'None',
				'mobile' => 'Mobile',
				'tablet' => 'Tablet and mobile',
			],
			'description' => 'On these screens the container does not pin or scroll sideways; it lays out like a normal container (on mobile, items stack at full width).',
			'condition'   => [ 'hscroll' => 'yes', 'position' => '' ],
		] );

		$this->end_controls_section();
	}

	/* --- Style tab ------------------------------------------------------ */

	protected function register_style_tab() {
		$this->register_background_controls();
		$this->register_background_overlay_controls();
		$this->register_border_controls();
		$this->register_shape_dividers_controls();
	}

	protected function register_background_controls() {
		$this->start_controls_section( 'section_background', [
			'label' => 'Background',
			'tab'   => Controls::TAB_STYLE,
		] );

		$this->start_controls_tabs( 'tabs_background' );

		$this->start_controls_tab( 'tab_background_normal', [ 'label' => 'Normal' ] );

		$this->add_group_control( Group_Controls::BACKGROUND, [
			'name'     => 'background',
			'selector' => '{{WRAPPER}}',
			'types'    => [ 'classic', 'gradient', 'video', 'slideshow' ],
			// The container is always positioned and isolated (frontend.css); the
			// group's own position: relative would override Absolute / Sticky.
			'fields_options' => [ 'video_link' => [ 'selectors' => [] ] ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_background_hover', [ 'label' => 'Hover' ] );

		$this->add_group_control( Group_Controls::BACKGROUND, [
			'name'     => 'background_hover',
			'selector' => '{{WRAPPER}}:hover',
			'types'    => [ 'classic', 'gradient' ],
		] );

		$this->add_control( 'background_hover_transition', [
			'label'      => 'Transition Duration (s)',
			'type'       => Controls::SLIDER,
			'size_units' => [ 's' ],
			'default'    => [ 'size' => 0.3, 'unit' => 's' ],
			'range'      => [ 's' => [ 'min' => 0, 'max' => 3, 'step' => 0.1 ] ],
			'separator'  => 'before',
			'condition'  => [ 'background_hover_background' => [ 'classic', 'gradient' ] ],
			'selectors'  => [ '{{WRAPPER}}' => '--background-transition: {{SIZE}}s;' ],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		// Frosted glass: blurs what shows through a semi-transparent background.
		// Saturation rides on the same backdrop-filter, so it applies with a blur.
		$this->add_responsive_control( 'backdrop_blur', [
			'label'       => 'Backdrop Blur',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'separator'   => 'before',
			'description' => 'Blurs what is behind the container (frosted glass). Use a semi-transparent background. Fixed-position children are then placed relative to the container.',
			'selectors'   => [ '{{WRAPPER}}' => '-webkit-backdrop-filter: blur({{SIZE}}{{UNIT}}) saturate(var(--backdrop-saturate, 100%)); backdrop-filter: blur({{SIZE}}{{UNIT}}) saturate(var(--backdrop-saturate, 100%));' ],
		] );

		$this->add_control( 'backdrop_saturate', [
			'label'       => 'Backdrop Saturation (%)',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%' ],
			'default'     => [ 'unit' => '%' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 300 ] ],
			'description' => 'Above 100% makes the colours behind richer. Applies with Backdrop Blur.',
			'conditions'  => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'backdrop_blur[size]', 'operator' => '!==', 'value' => '' ],
					[ 'name' => 'backdrop_blur_tablet[size]', 'operator' => '!==', 'value' => '' ],
					[ 'name' => 'backdrop_blur_mobile[size]', 'operator' => '!==', 'value' => '' ],
				],
			],
			'selectors'   => [ '{{WRAPPER}}' => '--backdrop-saturate: {{SIZE}}%;' ],
		] );

		$this->end_controls_section();
	}

	protected function register_background_overlay_controls() {
		$this->start_controls_section( 'section_background_overlay', [
			'label' => 'Background Overlay',
			'tab'   => Controls::TAB_STYLE,
		] );

		$this->start_controls_tabs( 'tabs_background_overlay' );

		$this->start_controls_tab( 'tab_background_overlay', [ 'label' => 'Normal' ] );

		$overlay = '{{WRAPPER}}::before';

		$this->add_group_control( Group_Controls::BACKGROUND, [
			'name'           => 'background_overlay',
			'selector'       => $overlay,
			'types'          => [ 'classic', 'gradient' ],
			'fields_options' => [
				// The ::before only exists while --background-overlay is set (see frontend.css).
				'background' => [ 'selectors' => [ $overlay => "--background-overlay: '';" ] ],
			],
		] );

		$this->add_responsive_control( 'background_overlay_opacity', [
			'label'     => 'Opacity',
			'type'      => Controls::SLIDER,
			'default'   => [ 'size' => 0.5 ],
			'range'     => [ 'px' => [ 'max' => 1, 'step' => 0.01 ] ],
			'selectors' => [ '{{WRAPPER}}' => '--overlay-opacity: {{SIZE}};' ],
			'condition' => [ 'background_overlay_background' => [ 'classic', 'gradient' ] ],
		] );

		$overlay_set = [
			'relation' => 'or',
			'terms'    => [
				[ 'name' => 'background_overlay_image[url]', 'operator' => '!==', 'value' => '' ],
				[ 'name' => 'background_overlay_color', 'operator' => '!==', 'value' => '' ],
			],
		];

		$this->add_group_control( Group_Controls::CSS_FILTER, [
			'name'       => 'css_filters',
			'selector'   => $overlay,
			'conditions' => $overlay_set,
		] );

		$this->add_control( 'overlay_blend_mode', [
			'label'      => 'Blend Mode',
			'type'       => Controls::SELECT,
			'options'    => [
				''            => 'Normal',
				'multiply'    => 'Multiply',
				'screen'      => 'Screen',
				'overlay'     => 'Overlay',
				'darken'      => 'Darken',
				'lighten'     => 'Lighten',
				'color-dodge' => 'Color Dodge',
				'saturation'  => 'Saturation',
				'color'       => 'Color',
				'luminosity'  => 'Luminosity',
			],
			'selectors'  => [ '{{WRAPPER}}' => '--overlay-mix-blend-mode: {{VALUE}};' ],
			'conditions' => $overlay_set,
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_background_overlay_hover', [ 'label' => 'Hover' ] );

		$overlay_hover = '{{WRAPPER}}:hover::before';

		$this->add_group_control( Group_Controls::BACKGROUND, [
			'name'           => 'background_overlay_hover',
			'selector'       => $overlay_hover,
			'types'          => [ 'classic', 'gradient' ],
			'fields_options' => [
				'background' => [ 'selectors' => [ $overlay_hover => "--background-overlay: '';" ] ],
			],
		] );

		$this->add_responsive_control( 'background_overlay_hover_opacity', [
			'label'     => 'Opacity',
			'type'      => Controls::SLIDER,
			'default'   => [ 'size' => 0.5 ],
			'range'     => [ 'px' => [ 'max' => 1, 'step' => 0.01 ] ],
			'selectors' => [ '{{WRAPPER}}:hover' => '--overlay-opacity: {{SIZE}};' ],
			'condition' => [ 'background_overlay_hover_background' => [ 'classic', 'gradient' ] ],
		] );

		$this->add_control( 'background_overlay_hover_transition', [
			'label'      => 'Transition Duration (s)',
			'type'       => Controls::SLIDER,
			'size_units' => [ 's' ],
			'default'    => [ 'unit' => 's' ],
			'range'      => [ 's' => [ 'min' => 0, 'max' => 3, 'step' => 0.1 ] ],
			'separator'  => 'before',
			'condition'  => [ 'background_overlay_hover_background' => [ 'classic', 'gradient' ] ],
			'selectors'  => [ '{{WRAPPER}}, {{WRAPPER}}::before' => '--overlay-transition: {{SIZE}}s;' ],
		] );

		$this->add_group_control( Group_Controls::CSS_FILTER, [
			'name'     => 'css_filters_hover',
			'selector' => $overlay_hover,
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	protected function register_border_controls() {
		$this->start_controls_section( 'section_border', [
			'label' => 'Border',
			'tab'   => Controls::TAB_STYLE,
		] );

		$this->start_controls_tabs( 'tabs_border' );

		$this->start_controls_tab( 'tab_border', [ 'label' => 'Normal' ] );

		$this->add_group_control( Group_Controls::BORDER, [
			'name'           => 'border',
			'selector'       => '{{WRAPPER}}',
			'fields_options' => [
				'width'  => [ 'selectors' => [ '{{SELECTOR}}' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; --border-top-width: {{TOP}}{{UNIT}}; --border-right-width: {{RIGHT}}{{UNIT}}; --border-bottom-width: {{BOTTOM}}{{UNIT}}; --border-left-width: {{LEFT}}{{UNIT}};' ] ],
				'color'  => [ 'selectors' => [ '{{SELECTOR}}' => 'border-color: {{VALUE}}; --border-color: {{VALUE}};' ] ],
				'border' => [ 'selectors' => [ '{{SELECTOR}}' => 'border-style: {{VALUE}}; --border-style: {{VALUE}};' ] ],
			],
		] );

		$this->add_responsive_control( 'border_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em', 'rem' ],
			'selectors'  => [ '{{WRAPPER}}' => '--border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'     => 'box_shadow',
			'selector' => '{{WRAPPER}}',
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_border_hover', [ 'label' => 'Hover' ] );

		$this->add_group_control( Group_Controls::BORDER, [
			'name'           => 'border_hover',
			'selector'       => '{{WRAPPER}}:hover',
			'fields_options' => [
				'width' => [ 'selectors' => [ '{{SELECTOR}}' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; --border-top-width: {{TOP}}{{UNIT}}; --border-right-width: {{RIGHT}}{{UNIT}}; --border-bottom-width: {{BOTTOM}}{{UNIT}}; --border-left-width: {{LEFT}}{{UNIT}};' ] ],
				'color' => [ 'selectors' => [ '{{SELECTOR}}' => 'border-color: {{VALUE}}; --border-color: {{VALUE}};' ] ],
			],
		] );

		$this->add_responsive_control( 'border_radius_hover', [
			'label'      => 'Border Radius',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em', 'rem' ],
			'selectors'  => [ '{{WRAPPER}}:hover' => '--border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Controls::BOX_SHADOW, [
			'name'     => 'box_shadow_hover',
			'selector' => '{{WRAPPER}}:hover',
		] );

		$this->add_control( 'border_hover_transition', [
			'label'      => 'Transition Duration (s)',
			'type'       => Controls::SLIDER,
			'size_units' => [ 's' ],
			'separator'  => 'before',
			'default'    => [ 'size' => 0.3, 'unit' => 's' ],
			'range'      => [ 's' => [ 'min' => 0, 'max' => 3, 'step' => 0.1 ] ],
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'border_hover_border', 'operator' => '!==', 'value' => '' ],
					[ 'name' => 'border_radius_hover[top]', 'operator' => '!==', 'value' => '' ],
					[ 'name' => 'border_radius_hover[right]', 'operator' => '!==', 'value' => '' ],
					[ 'name' => 'border_radius_hover[bottom]', 'operator' => '!==', 'value' => '' ],
					[ 'name' => 'border_radius_hover[left]', 'operator' => '!==', 'value' => '' ],
					[ 'name' => 'box_shadow_hover_box_shadow[color]', 'operator' => '!==', 'value' => '' ],
				],
			],
			'selectors'  => [ '{{WRAPPER}}, {{WRAPPER}}::before' => '--border-transition: {{SIZE}}s;' ],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	protected function register_shape_dividers_controls() {
		$this->start_controls_section( 'section_shape_divider', [
			'label' => 'Shape Divider',
			'tab'   => Controls::TAB_STYLE,
		] );

		$this->start_controls_tabs( 'tabs_shape_dividers' );

		foreach ( [ 'top' => 'Top', 'bottom' => 'Bottom' ] as $side => $side_label ) {
			$key = "shape_divider_$side";
			$svg = "{{WRAPPER}} > .shelfgrid-shape-$side svg, {{WRAPPER}} > .shelfgrid-econ-inner > .shelfgrid-shape-$side svg";

			$this->start_controls_tab( "tab_$key", [ 'label' => $side_label ] );

			$this->add_control( $key, [
				'label'   => 'Type',
				'type'    => Controls::VISUAL_CHOICE,
				'columns' => 2,
				'options' => Shapes::get_options(),
			] );

			$this->add_control( "{$key}_color", [
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'condition' => [ "$key!" => '' ],
				'selectors' => [ "{{WRAPPER}} > .shelfgrid-shape-$side .shelfgrid-shape-fill, {{WRAPPER}} > .shelfgrid-econ-inner > .shelfgrid-shape-$side .shelfgrid-shape-fill" => 'fill: {{VALUE}};' ],
			] );

			$this->add_responsive_control( "{$key}_width", [
				'label'          => 'Width',
				'type'           => Controls::SLIDER,
				'size_units'     => [ '%', 'vw' ],
				'default'        => [ 'unit' => '%' ],
				'tablet_default' => [ 'unit' => '%' ],
				'mobile_default' => [ 'unit' => '%' ],
				'range'          => [
					'%'  => [ 'min' => 100, 'max' => 300 ],
					'vw' => [ 'min' => 100, 'max' => 300 ],
				],
				'condition'      => [ $key => Shapes::filter( 'height_only', false ) ],
				'selectors'      => [ $svg => 'width: calc({{SIZE}}{{UNIT}} + 1.3px);' ],
			] );

			$this->add_responsive_control( "{$key}_height", [
				'label'      => 'Height',
				'type'       => Controls::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range'      => [
					'px'  => [ 'max' => 500 ],
					'em'  => [ 'max' => 50 ],
					'rem' => [ 'max' => 50 ],
				],
				'condition'  => [ "$key!" => '' ],
				'selectors'  => [ $svg => 'height: {{SIZE}}{{UNIT}};' ],
			] );

			$this->add_control( "{$key}_flip", [
				'label'     => 'Flip',
				'type'      => Controls::CHOOSE,
				'inline'    => true,
				'options'   => [ 'yes' => [ 'title' => 'Flip', 'icon' => 'flip-h' ] ],
				'condition' => [ $key => Shapes::filter( 'has_flip' ) ],
				'selectors' => [ $svg => 'transform: translateX(-50%) rotateY(180deg);' ],
			] );

			$this->add_control( "{$key}_negative", [
				'label'     => 'Invert',
				'type'      => Controls::CHOOSE,
				'inline'    => true,
				'options'   => [ 'yes' => [ 'title' => 'Invert', 'icon' => 'invert' ] ],
				'condition' => [ $key => Shapes::filter( 'has_negative' ) ],
			] );

			$this->add_control( "{$key}_above_content", [
				'label'     => 'Bring to Front',
				'type'      => Controls::SWITCHER,
				'selectors' => [ "{{WRAPPER}} > .shelfgrid-shape-$side, {{WRAPPER}} > .shelfgrid-econ-inner > .shelfgrid-shape-$side" => 'z-index: 2; pointer-events: none;' ],
				'condition' => [ "$key!" => '' ],
			] );

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/* --- Advanced tab --------------------------------------------------- */

	protected function register_advanced_controls() {
		$this->register_advanced_layout_controls();
		$this->register_motion_effects_controls();
		$this->register_transform_section();
		$this->register_responsive_controls();
		$this->register_attributes_controls();
		$this->register_custom_css_controls();
	}

	protected function register_advanced_layout_controls() {
		$this->start_controls_section( 'section_layout', [
			'label' => 'Layout',
			'tab'   => Controls::TAB_ADVANCED,
		] );

		$this->add_responsive_control( 'margin', [
			'label'      => 'Margin',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em', 'rem', 'vw' ],
			'selectors'  => [ '{{WRAPPER}}' => '--margin-top: {{TOP}}{{UNIT}}; --margin-bottom: {{BOTTOM}}{{UNIT}}; --margin-left: {{LEFT}}{{UNIT}}; --margin-right: {{RIGHT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'padding', [
			'label'       => 'Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px', '%', 'em', 'rem', 'vw' ],
			'placeholder' => (int) self::get_defaults()['padding'],
			'selectors'   => [ '{{WRAPPER}}' => '--padding-top: {{TOP}}{{UNIT}}; --padding-bottom: {{BOTTOM}}{{UNIT}}; --padding-left: {{LEFT}}{{UNIT}}; --padding-right: {{RIGHT}}{{UNIT}};' ],
		] );

		$this->add_control( 'heading_grid_item', [
			'type'        => Controls::HEADING,
			'label'       => 'Grid Item',
			'description' => 'Applies when the parent container is a grid.',
			'separator'   => 'before',
		] );

		$spans = [ '' => 'Default' ];
		for ( $i = 1; $i <= 12; $i++ ) {
			$spans[ (string) $i ] = (string) $i;
		}
		$spans['custom'] = 'Custom';

		$this->add_responsive_control( 'grid_column', [
			'label'                => 'Column Span',
			'type'                 => Controls::SELECT,
			'options'              => $spans,
			'selectors_dictionary' => [ 'custom' => '' ],
			'selectors'            => [ '{{WRAPPER}}' => 'grid-column: span {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'grid_column_custom', [
			'label'       => 'Custom',
			'type'        => Controls::TEXT,
			'placeholder' => '1 / 3',
			'selectors'   => [ '{{WRAPPER}}' => 'grid-column: {{VALUE}};' ],
			'condition'   => [ 'grid_column' => 'custom' ],
		] );

		$this->add_responsive_control( 'grid_row', [
			'label'                => 'Row Span',
			'type'                 => Controls::SELECT,
			'options'              => $spans,
			'selectors_dictionary' => [ 'custom' => '' ],
			'selectors'            => [ '{{WRAPPER}}' => 'grid-row: span {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'grid_row_custom', [
			'label'       => 'Custom',
			'type'        => Controls::TEXT,
			'placeholder' => '1 / 3',
			'separator'   => 'after',
			'selectors'   => [ '{{WRAPPER}}' => 'grid-row: {{VALUE}};' ],
			'condition'   => [ 'grid_row' => 'custom' ],
		] );

		$this->add_group_control( Group_Controls::FLEX_ITEM, [
			'name'      => '_flex',
			'label'     => 'Flex Item',
			'include'   => [ 'align_self', 'order', 'order_custom', 'size', 'grow', 'shrink' ],
			'selector'  => '{{WRAPPER}}',
			'separator' => 'before',
		] );

		$this->add_control( 'position_description', [
			'type'       => Controls::ALERT,
			'alert_type' => 'warning',
			'heading'    => 'Please note!',
			'content'    => 'Custom positioning is not considered best practice for responsive web design and should not be used too frequently.',
			'condition'  => [ 'position!' => '' ],
		] );

		$this->add_control( 'position', [
			'label'     => 'Position',
			'type'      => Controls::CHOOSE,
			'inline'    => true,
			'toggle'    => false,
			'default'   => '',
			'options'   => [
				''         => [ 'title' => 'Default', 'icon' => 'position-default' ],
				'absolute' => [ 'title' => 'Absolute', 'icon' => 'position-absolute' ],
				'fixed'    => [ 'title' => 'Fixed', 'icon' => 'position-fixed' ],
			],
			'selectors' => [ '{{WRAPPER}}' => '--position: {{VALUE}};' ],
			'separator' => 'before',
		] );

		$offset_range = [
			'px' => [ 'min' => -1000, 'max' => 1000 ],
			'%'  => [ 'min' => -200, 'max' => 200 ],
			'vw' => [ 'min' => -200, 'max' => 200 ],
			'vh' => [ 'min' => -200, 'max' => 200 ],
		];
		$offset_units = [ 'px', '%', 'em', 'rem', 'vw', 'vh', 'custom' ];

		$this->add_control( '_offset_orientation_h', [
			'label'     => 'Horizontal Orientation',
			'inline'    => true,
			'type'      => Controls::CHOOSE,
			'toggle'    => false,
			'default'   => 'start',
			'options'   => [
				'start' => [ 'title' => 'Left', 'icon' => 'h-align-left' ],
				'end'   => [ 'title' => 'Right', 'icon' => 'h-align-right' ],
			],
			'condition' => [ 'position!' => '' ],
		] );

		$this->add_responsive_control( '_offset_x', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'range'      => $offset_range,
			'default'    => [ 'size' => 0 ],
			'size_units' => $offset_units,
			'selectors'  => [
				'body:not(.rtl) {{WRAPPER}}' => 'left: {{SIZE}}{{UNIT}};',
				'body.rtl {{WRAPPER}}'       => 'right: {{SIZE}}{{UNIT}};',
			],
			'condition'  => [ '_offset_orientation_h!' => 'end', 'position!' => '' ],
		] );

		$this->add_responsive_control( '_offset_x_end', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'range'      => $offset_range,
			'default'    => [ 'size' => 0 ],
			'size_units' => $offset_units,
			'selectors'  => [
				'body:not(.rtl) {{WRAPPER}}' => 'right: {{SIZE}}{{UNIT}};',
				'body.rtl {{WRAPPER}}'       => 'left: {{SIZE}}{{UNIT}};',
			],
			'condition'  => [ '_offset_orientation_h' => 'end', 'position!' => '' ],
		] );

		$this->add_control( '_offset_orientation_v', [
			'label'     => 'Vertical Orientation',
			'inline'    => true,
			'type'      => Controls::CHOOSE,
			'toggle'    => false,
			'default'   => 'start',
			'options'   => [
				'start' => [ 'title' => 'Top', 'icon' => 'v-align-top' ],
				'end'   => [ 'title' => 'Bottom', 'icon' => 'v-align-bottom' ],
			],
			'condition' => [ 'position!' => '' ],
		] );

		$this->add_responsive_control( '_offset_y', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'range'      => $offset_range,
			'size_units' => $offset_units,
			'default'    => [ 'size' => 0 ],
			'selectors'  => [ '{{WRAPPER}}' => 'top: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ '_offset_orientation_v!' => 'end', 'position!' => '' ],
		] );

		$this->add_responsive_control( '_offset_y_end', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'range'      => $offset_range,
			'size_units' => $offset_units,
			'default'    => [ 'size' => 0 ],
			'selectors'  => [ '{{WRAPPER}}' => 'bottom: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ '_offset_orientation_v' => 'end', 'position!' => '' ],
		] );

		$this->add_responsive_control( 'z_index', [
			'label'     => 'Z-Index',
			'type'      => Controls::NUMBER,
			'min'       => 0,
			'selectors' => [ '{{WRAPPER}}' => '--z-index: {{VALUE}};' ],
		] );

		$this->add_control( '_element_id', [
			'label'       => 'CSS ID',
			'type'        => Controls::TEXT,
			'default'     => '',
			'description' => 'Add your custom id WITHOUT the Pound key. e.g: my-id',
		] );

		$this->add_control( 'css_classes', [
			'label'       => 'CSS Classes',
			'type'        => Controls::TEXT,
			'default'     => '',
			'description' => 'Add your custom class WITHOUT the dot. e.g: my-class',
		] );

		$this->end_controls_section();
	}

	/**
	 * Entrance animation names (Elementor's Control_Animation list).
	 *
	 * @return array group => [ class => label ]
	 */
	public static function get_animations() {
		return apply_filters( 'shelfgrid_bc/container_animations', [
			'Fading'            => [
				'fadeIn'      => 'Fade In',
				'fadeInDown'  => 'Fade In Down',
				'fadeInLeft'  => 'Fade In Left',
				'fadeInRight' => 'Fade In Right',
				'fadeInUp'    => 'Fade In Up',
			],
			'Zooming'           => [
				'zoomIn'      => 'Zoom In',
				'zoomInDown'  => 'Zoom In Down',
				'zoomInLeft'  => 'Zoom In Left',
				'zoomInRight' => 'Zoom In Right',
				'zoomInUp'    => 'Zoom In Up',
			],
			'Bouncing'          => [
				'bounceIn'      => 'Bounce In',
				'bounceInDown'  => 'Bounce In Down',
				'bounceInLeft'  => 'Bounce In Left',
				'bounceInRight' => 'Bounce In Right',
				'bounceInUp'    => 'Bounce In Up',
			],
			'Sliding'           => [
				'slideInDown'  => 'Slide In Down',
				'slideInLeft'  => 'Slide In Left',
				'slideInRight' => 'Slide In Right',
				'slideInUp'    => 'Slide In Up',
			],
			'Rotating'          => [
				'rotateIn'          => 'Rotate In',
				'rotateInDownLeft'  => 'Rotate In Down Left',
				'rotateInDownRight' => 'Rotate In Down Right',
				'rotateInUpLeft'    => 'Rotate In Up Left',
				'rotateInUpRight'   => 'Rotate In Up Right',
			],
			'Attention Seekers' => [
				'bounce'     => 'Bounce',
				'flash'      => 'Flash',
				'pulse'      => 'Pulse',
				'rubberBand' => 'Rubber Band',
				'shake'      => 'Shake',
				'headShake'  => 'Head Shake',
				'swing'      => 'Swing',
				'tada'       => 'Tada',
				'wobble'     => 'Wobble',
				'jello'      => 'Jello',
			],
			'Light Speed'       => [
				'lightSpeedIn' => 'Light Speed In',
			],
			'Specials'          => [
				'rollIn' => 'Roll In',
			],
		] );
	}

	protected function register_motion_effects_controls() {
		$this->start_controls_section( 'section_effects', [
			'label' => 'Motion Effects',
			'tab'   => Controls::TAB_ADVANCED,
		] );

		// CSS sticky: position: sticky; top: <Top>. The rest (flex-start so a
		// column does not stretch, admin bar offset, z-index) is in frontend.css
		// on .shelfgrid-econ--sticky-yes. Not with Absolute / Fixed positioning.
		$this->add_control( 'sticky', [
			'label'        => 'Sticky',
			'type'         => Controls::SWITCHER,
			'default'      => '',
			'prefix_class' => 'shelfgrid-econ--sticky-',
			'description'  => 'Stays in view while its parent container scrolls past (CSS position: sticky). A parent with Overflow: Hidden stops it.',
			'condition'    => [ 'position' => '' ],
		] );

		$this->add_responsive_control( 'sticky_top', [
			'label'      => 'Top',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%', 'em', 'rem', 'vh', 'custom' ],
			'range'      => [
				'px' => [ 'min' => 0, 'max' => 500 ],
				'%'  => [ 'min' => 0, 'max' => 100 ],
				'vh' => [ 'min' => 0, 'max' => 100 ],
			],
			'default'    => [ 'size' => 0, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}}' => '--shelfgrid-sticky-top: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'sticky' => 'yes', 'position' => '' ],
			'separator'  => 'after',
		] );

		$this->add_responsive_control( 'animation', [
			'label'   => 'Entrance Animation',
			'type'    => Controls::SELECT,
			'default' => '',
			'options' => [ '' => 'Default', 'none' => 'None' ] + self::get_animations(),
		] );

		$this->add_control( 'animation_duration', [
			'label'        => 'Animation Duration',
			'type'         => Controls::SELECT,
			'default'      => '',
			'options'      => [
				'slow' => 'Slow',
				''     => 'Normal',
				'fast' => 'Fast',
			],
			'prefix_class' => 'shelfgrid-animated-',
			'condition'    => [ 'animation!' => '' ],
		] );

		$this->add_control( 'animation_delay', [
			'label'     => 'Animation Delay (ms)',
			'type'      => Controls::NUMBER,
			'default'   => '',
			'min'       => 0,
			'step'      => 100,
			'condition' => [ 'animation!' => '' ],
		] );

		$this->end_controls_section();
	}

	/**
	 * Port of Element_Base::register_transform_section( 'con' ).
	 */
	protected function register_transform_section() {
		$this->start_controls_section( '_section_transform', [
			'label' => 'Transform',
			'tab'   => Controls::TAB_ADVANCED,
		] );

		$this->add_control( 'transform_sticky_notice', [
			'type'       => Controls::ALERT,
			'alert_type' => 'warning',
			'content'    => 'Note: Avoid applying transform properties on sticky containers. Doing so might cause unexpected results.',
		] );

		$this->start_controls_tabs( '_tabs_positioning' );

		$origin_terms = [];

		foreach ( [ '', '_hover' ] as $tab ) {
			$state  = '_hover' === $tab ? ':hover' : '';
			$target = "{{WRAPPER}}{$state}";
			$deg    = [ 'size_units' => [ 'deg' ], 'default' => [ 'unit' => 'deg' ], 'tablet_default' => [ 'unit' => 'deg' ], 'mobile_default' => [ 'unit' => 'deg' ], 'range' => [ 'deg' => [ 'min' => -360, 'max' => 360 ] ] ];
			$toggle = [ 'type' => Controls::POPOVER_TOGGLE, 'prefix_class' => 'shelfgrid-econ--', 'return_value' => 'transform' ];

			$this->start_controls_tab( "_tab_positioning{$tab}", [ 'label' => '' === $tab ? 'Normal' : 'Hover' ] );

			/* Rotate */
			$this->add_control( "_transform_rotate_popover{$tab}", $toggle + [ 'label' => 'Rotate' ] );
			$this->start_popover();

			$this->add_responsive_control( "_transform_rotateZ_effect{$tab}", $deg + [
				'label'     => 'Rotate (deg)',
				'type'      => Controls::SLIDER,
				'selectors' => [ $target => '--shelfgrid-transform-rotateZ: {{SIZE}}deg;' ],
				'condition' => [ "_transform_rotate_popover{$tab}!" => '' ],
			] );

			$this->add_control( "_transform_rotate_3d{$tab}", [
				'label'     => '3D Rotate',
				'type'      => Controls::SWITCHER,
				'label_on'  => 'On',
				'label_off' => 'Off',
				'selectors' => [ $target => '--shelfgrid-transform-rotateX: 1deg; --shelfgrid-transform-perspective: 20px;' ],
				'condition' => [ "_transform_rotate_popover{$tab}!" => '' ],
			] );

			$this->add_responsive_control( "_transform_rotateX_effect{$tab}", $deg + [
				'label'     => 'Rotate X (deg)',
				'type'      => Controls::SLIDER,
				'condition' => [ "_transform_rotate_3d{$tab}!" => '', "_transform_rotate_popover{$tab}!" => '' ],
				'selectors' => [ $target => '--shelfgrid-transform-rotateX: {{SIZE}}deg;' ],
			] );

			$this->add_responsive_control( "_transform_rotateY_effect{$tab}", $deg + [
				'label'     => 'Rotate Y (deg)',
				'type'      => Controls::SLIDER,
				'condition' => [ "_transform_rotate_3d{$tab}!" => '', "_transform_rotate_popover{$tab}!" => '' ],
				'selectors' => [ $target => '--shelfgrid-transform-rotateY: {{SIZE}}deg;' ],
			] );

			$this->add_responsive_control( "_transform_perspective_effect{$tab}", [
				'label'     => 'Perspective (px)',
				'type'      => Controls::SLIDER,
				'range'     => [ 'px' => [ 'max' => 1000 ] ],
				'condition' => [ "_transform_rotate_popover{$tab}!" => '', "_transform_rotate_3d{$tab}!" => '' ],
				'selectors' => [ $target => '--shelfgrid-transform-perspective: {{SIZE}}px;' ],
			] );

			$this->end_popover();

			/* Offset */
			$this->add_control( "_transform_translate_popover{$tab}", $toggle + [ 'label' => 'Offset' ] );
			$this->start_popover();

			$this->add_responsive_control( "_transform_translateX_effect{$tab}", [
				'label'      => 'Offset X',
				'type'       => Controls::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'range'      => [ '%' => [ 'min' => -100, 'max' => 100 ], 'px' => [ 'min' => -1000, 'max' => 1000 ] ],
				'condition'  => [ "_transform_translate_popover{$tab}!" => '' ],
				'selectors'  => [ $target => '--shelfgrid-transform-translateX: {{SIZE}}{{UNIT}};' ],
			] );

			$this->add_responsive_control( "_transform_translateY_effect{$tab}", [
				'label'      => 'Offset Y',
				'type'       => Controls::SLIDER,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vh', 'custom' ],
				'range'      => [ '%' => [ 'min' => -100, 'max' => 100 ], 'px' => [ 'min' => -1000, 'max' => 1000 ] ],
				'condition'  => [ "_transform_translate_popover{$tab}!" => '' ],
				'selectors'  => [ $target => '--shelfgrid-transform-translateY: {{SIZE}}{{UNIT}};' ],
			] );

			$this->end_popover();

			/* Scale */
			$this->add_control( "_transform_scale_popover{$tab}", $toggle + [ 'label' => 'Scale' ] );
			$this->start_popover();

			$this->add_control( "_transform_keep_proportions{$tab}", [
				'label'     => 'Keep Proportions',
				'type'      => Controls::SWITCHER,
				'label_on'  => 'On',
				'label_off' => 'Off',
				'default'   => 'yes',
			] );

			$scale = [ 'type' => Controls::SLIDER, 'range' => [ 'px' => [ 'max' => 2, 'step' => 0.1 ] ] ];

			$this->add_responsive_control( "_transform_scale_effect{$tab}", $scale + [
				'label'     => 'Scale',
				'condition' => [ "_transform_scale_popover{$tab}!" => '', "_transform_keep_proportions{$tab}!" => '' ],
				'selectors' => [ $target => '--shelfgrid-transform-scale: {{SIZE}};' ],
			] );

			$this->add_responsive_control( "_transform_scaleX_effect{$tab}", $scale + [
				'label'     => 'Scale X',
				'condition' => [ "_transform_scale_popover{$tab}!" => '', "_transform_keep_proportions{$tab}" => '' ],
				'selectors' => [ $target => '--shelfgrid-transform-scaleX: {{SIZE}};' ],
			] );

			$this->add_responsive_control( "_transform_scaleY_effect{$tab}", $scale + [
				'label'     => 'Scale Y',
				'condition' => [ "_transform_scale_popover{$tab}!" => '', "_transform_keep_proportions{$tab}" => '' ],
				'selectors' => [ $target => '--shelfgrid-transform-scaleY: {{SIZE}};' ],
			] );

			$this->end_popover();

			/* Skew */
			$this->add_control( "_transform_skew_popover{$tab}", $toggle + [ 'label' => 'Skew' ] );
			$this->start_popover();

			$this->add_responsive_control( "_transform_skewX_effect{$tab}", $deg + [
				'label'     => 'Skew X (deg)',
				'type'      => Controls::SLIDER,
				'condition' => [ "_transform_skew_popover{$tab}!" => '' ],
				'selectors' => [ $target => '--shelfgrid-transform-skewX: {{SIZE}}deg;' ],
			] );

			$this->add_responsive_control( "_transform_skewY_effect{$tab}", $deg + [
				'label'     => 'Skew Y (deg)',
				'type'      => Controls::SLIDER,
				'condition' => [ "_transform_skew_popover{$tab}!" => '' ],
				'selectors' => [ $target => '--shelfgrid-transform-skewY: {{SIZE}}deg;' ],
			] );

			$this->end_popover();

			/* Flip */
			$this->add_control( "_transform_flipX_effect{$tab}", [
				'label'        => 'Flip Horizontal',
				'inline'       => true,
				'type'         => Controls::CHOOSE,
				'options'      => [ 'transform' => [ 'title' => 'Flip Horizontal', 'icon' => 'flip-h' ] ],
				'prefix_class' => 'shelfgrid-econ--',
				'selectors'    => [ $target => '--shelfgrid-transform-flipX: -1;' ],
			] );

			$this->add_control( "_transform_flipY_effect{$tab}", [
				'label'        => 'Flip Vertical',
				'inline'       => true,
				'type'         => Controls::CHOOSE,
				'options'      => [ 'transform' => [ 'title' => 'Flip Vertical', 'icon' => 'flip-v' ] ],
				'prefix_class' => 'shelfgrid-econ--',
				'selectors'    => [ $target => '--shelfgrid-transform-flipY: -1;' ],
			] );

			if ( '_hover' === $tab ) {
				$this->add_control( '_transform_transition_hover', [
					'label'      => 'Transition Duration (ms)',
					'type'       => Controls::SLIDER,
					'size_units' => [ 'ms' ],
					'default'    => [ 'unit' => 'ms' ],
					'range'      => [ 'ms' => [ 'min' => 0, 'max' => 10000, 'step' => 100 ] ],
					'selectors'  => [ '{{WRAPPER}}' => '--shelfgrid-transform-transition-duration: {{SIZE}}ms;' ],
				] );
			}

			foreach ( [ 'scale_popover', 'rotate_popover', 'flipX_effect', 'flipY_effect' ] as $ctrl ) {
				$origin_terms[] = [ 'name' => "_transform_{$ctrl}{$tab}", 'operator' => '!=', 'value' => '' ];
			}

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$origin_conditions = [ 'relation' => 'or', 'terms' => $origin_terms ];

		$this->add_responsive_control( 'motion_fx_transform_x_anchor_point', [
			'label'      => 'X Anchor Point',
			'inline'     => true,
			'type'       => Controls::CHOOSE,
			'options'    => [
				'left'   => [ 'title' => 'Left', 'icon' => 'h-align-left' ],
				'center' => [ 'title' => 'Center', 'icon' => 'h-align-center' ],
				'right'  => [ 'title' => 'Right', 'icon' => 'h-align-right' ],
			],
			'conditions' => $origin_conditions,
			'separator'  => 'before',
			'selectors'  => [ '{{WRAPPER}}' => '--shelfgrid-transform-origin-x: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'motion_fx_transform_y_anchor_point', [
			'label'      => 'Y Anchor Point',
			'inline'     => true,
			'type'       => Controls::CHOOSE,
			'options'    => [
				'top'    => [ 'title' => 'Top', 'icon' => 'v-align-top' ],
				'center' => [ 'title' => 'Center', 'icon' => 'v-align-middle' ],
				'bottom' => [ 'title' => 'Bottom', 'icon' => 'v-align-bottom' ],
			],
			'conditions' => $origin_conditions,
			'selectors'  => [ '{{WRAPPER}}' => '--shelfgrid-transform-origin-y: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	protected function register_responsive_controls() {
		$this->start_controls_section( '_section_responsive', [
			'label' => 'Responsive',
			'tab'   => Controls::TAB_ADVANCED,
		] );

		$this->add_control( 'heading_visibility', [
			'label' => 'Visibility',
			'type'  => Controls::HEADING,
		] );

		$this->add_control( 'responsive_description', [
			'raw'  => 'Responsive visibility takes effect on the live page only, not while editing.',
			'type' => Controls::RAW_HTML,
		] );

		foreach ( [ 'desktop' => 'Desktop', 'tablet' => 'Tablet', 'mobile' => 'Mobile' ] as $device => $label ) {
			$this->add_control( "hide_{$device}", [
				'label'        => "Hide On {$label}",
				'type'         => Controls::SWITCHER,
				'default'      => '',
				'prefix_class' => 'shelfgrid-',
				'label_on'     => 'Hide',
				'label_off'    => 'Show',
				'return_value' => "hidden-{$device}",
			] );
		}

		$this->end_controls_section();
	}

	protected function register_attributes_controls() {
		$this->start_controls_section( '_section_attributes', [
			'label' => 'Attributes',
			'tab'   => Controls::TAB_ADVANCED,
		] );

		$this->add_control( 'custom_attributes', [
			'label'       => 'Custom Attributes',
			'type'        => Controls::TEXTAREA,
			'rows'        => 4,
			'placeholder' => "key|value\ndata-foo|bar",
			'description' => 'Set custom attributes for the container element, one key|value pair per line. Event handlers (on*) are ignored.',
		] );

		$this->end_controls_section();
	}

	protected function register_custom_css_controls() {
		$this->start_controls_section( '_section_custom_css', [
			'label' => 'Custom CSS',
			'tab'   => Controls::TAB_ADVANCED,
		] );

		$this->add_control( 'custom_css', [
			'label'       => 'Custom CSS',
			'type'        => Controls::CODE,
			'language'    => 'css',
			'rows'        => 10,
			'placeholder' => "selector {\n\tbackground: #f5f5f5;\n}\nselector > .shelfgrid-econ-inner {\n\tgap: 40px;\n}",
			'description' => 'Use "selector" to target the container, e.g. selector .my-class { color: red; }',
		] );

		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * Rendering.
	 * ------------------------------------------------------------------ */

	/** @return bool Whether this container sits inside another one. */
	public function is_child() {
		return ! empty( $this->block_instance->context['shelfgridbc/parent'] );
	}

	/** @return bool Whether this instance renders as a horizontal-scroll stage (front end only). */
	public function has_horizontal_scroll() {
		return 'yes' === ( $this->settings['hscroll'] ?? '' )
			&& '' === (string) ( $this->settings['position'] ?? '' )
			&& ! $this->is_child()
			&& ! \SHELFGRID_BC\Plugin::is_editor_preview();
	}

	/**
	 * Wraps a horizontal-scroll stage in .shelfgrid-hs plus a spacer whose height
	 * (set by hscroll.js) is the page scroll the sideways travel takes. The
	 * container stays sticky inside it, so its own markup, classes and
	 * {{WRAPPER}} selectors are untouched.
	 */
	public function render_block( $attributes, $content, $block ) {
		$html = parent::render_block( $attributes, $content, $block );
		if ( ! $this->has_horizontal_scroll() ) {
			return $html;
		}
		$off   = (string) ( $this->settings['hscroll_off'] ?? 'mobile' );
		$class = 'shelfgrid-hs' . ( in_array( $off, [ 'mobile', 'tablet' ], true ) ? ' shelfgrid-hs--off-' . $off : '' );

		// How frontend.css centres the content in the screen-high pinned stage.
		$s = $this->settings;
		if ( 'grid' !== ( $s['container_type'] ?? 'flex' ) ) {
			$row = in_array( (string) ( $s['flex_direction'] ?? '' ), [ 'row', 'row-reverse' ], true );
			if ( 'full' !== ( $s['content_width'] ?? 'boxed' ) ) {
				$class .= ' shelfgrid-hs--center-boxed';
			} elseif ( $row && '' === (string) ( $s['flex_align_items'] ?? '' ) ) {
				$class .= ' shelfgrid-hs--center-cross';
			} elseif ( ! $row && '' === (string) ( $s['flex_justify_content'] ?? '' ) ) {
				$class .= ' shelfgrid-hs--center-main';
			}
		}
		return '<div class="' . esc_attr( $class ) . '">' . $html . '<div class="shelfgrid-hs-space" aria-hidden="true"></div></div>';
	}

	protected function get_html_tag() {
		$tag = (string) ( $this->settings['html_tag'] ?? '' );
		return in_array( $tag, self::HTML_TAGS, true ) ? $tag : 'div';
	}

	public function get_wrapper_classes() {
		$classes = array_merge(
			[ 'shelfgrid-econ', $this->is_child() ? 'shelfgrid-econ--child' : 'shelfgrid-econ--parent' ],
			parent::get_wrapper_classes()
		);
		if ( ! empty( $this->settings['css_classes'] ) ) {
			$classes = array_merge( $classes, array_map( 'sanitize_html_class', preg_split( '/\s+/', trim( $this->settings['css_classes'] ) ) ) );
		}
		return $classes;
	}

	/**
	 * Background video for the editor canvas (shape dividers are drawn by
	 * editor.js from the SVG files, so the inner-block host stays React's).
	 *
	 * @param array $settings Prepared settings.
	 * @return array
	 */
	public function get_editor_decorations( array $settings ) {
		return [
			'before'       => $this->get_background_video( 'background' ) . $this->get_background_slideshow( 'background' ),
			'inner_before' => '',
		];
	}

	/**
	 * Top/bottom shape divider markup.
	 *
	 * @param array $settings Prepared settings.
	 * @return string Bundled SVG markup.
	 */
	public static function get_shapes_html( array $settings ) {
		$html = '';
		foreach ( [ 'top', 'bottom' ] as $side ) {
			$key = (string) ( $settings[ "shape_divider_{$side}" ] ?? '' );
			if ( '' === $key ) {
				continue;
			}
			$negative = 'yes' === ( $settings[ "shape_divider_{$side}_negative" ] ?? '' );
			$svg      = Shapes::get_svg( $key, $negative );
			if ( '' === $svg ) {
				continue;
			}
			$html .= '<div class="shelfgrid-shape shelfgrid-shape-' . esc_attr( $side ) . '" aria-hidden="true" data-negative="' . ( $negative ? 'true' : 'false' ) . '">' . $svg . '</div>';
		}
		return $html;
	}

	protected function add_render_attributes() {
		parent::add_render_attributes();

		// CSS ID: Elementor's control name is _element_id.
		if ( ! empty( $this->settings['_element_id'] ) ) {
			$this->add_render_attribute( '_wrapper', 'id', sanitize_html_class( $this->settings['_element_id'] ) );
		}
		if ( 'a' === $this->get_html_tag() && ! empty( $this->settings['link']['url'] ) ) {
			$this->add_link_attributes( '_wrapper', (array) $this->settings['link'] );
		}

		// Custom attributes: key|value per line.
		foreach ( preg_split( '/\r?\n/', (string) ( $this->settings['custom_attributes'] ?? '' ) ) as $line ) {
			$line = trim( $line );
			if ( '' === $line || false === strpos( $line, '|' ) ) {
				continue;
			}
			list( $key, $value ) = array_map( 'trim', explode( '|', $line, 2 ) );
			$key                 = strtolower( $key );
			if ( ! preg_match( '/^[a-z][a-z0-9_:.-]*$/', $key ) || 0 === strpos( $key, 'on' ) || in_array( $key, [ 'class', 'id', 'style', 'href', 'src', 'srcdoc', 'action', 'formaction' ], true ) ) {
				continue;
			}
			$this->add_render_attribute( '_wrapper', $key, $value );
		}

		// Entrance animation: hidden until frontend.js sees it in the viewport.
		$animation = [
			'desktop' => (string) ( $this->settings['animation'] ?? '' ),
			'tablet'  => (string) ( $this->settings['animation_tablet'] ?? '' ),
			'mobile'  => (string) ( $this->settings['animation_mobile'] ?? '' ),
			'delay'   => (int) ( $this->settings['animation_delay'] ?? 0 ),
		];
		$has_animation = false;
		foreach ( [ 'desktop', 'tablet', 'mobile' ] as $device ) {
			if ( '' !== $animation[ $device ] && 'none' !== $animation[ $device ] ) {
				$has_animation = true;
			}
		}
		if ( $has_animation ) {
			$this->add_render_attribute( '_wrapper', 'class', 'shelfgrid-econ--invisible' );
			$this->add_render_attribute( '_wrapper', 'data-shelfgrid-animation', wp_json_encode( $animation ) );
			wp_enqueue_style( self::ANIMATIONS_STYLE );
			wp_enqueue_script( self::FRONTEND_SCRIPT );
		}

		if ( $this->has_horizontal_scroll() ) {
			wp_enqueue_script( self::HSCROLL_SCRIPT );
		}
	}
}
