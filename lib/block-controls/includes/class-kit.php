<?php
/**
 * Global Kit — site-wide colours and typography presets, like Elementor's
 * Site Settings. Stored in one option, exposed as CSS custom properties in
 * uploads/shelfgrid/global.css, edited on the "Global Kit" admin
 * page and picked from block COLOR / TYPOGRAPHY controls.
 *
 * Variables:
 *   --shelfgrid-color-{id}
 *   --shelfgrid-typo-{id}-font-family | -font-size (clamp) | -font-weight |
 *   -text-transform | -font-style | -text-decoration | -line-height | -letter-spacing
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Kit {

	const OPTION     = 'shelfgrid_bc_kit';
	const MENU_SLUG  = 'shelfgrid';
	const REST_NS    = 'shelfgrid-bc/v1';
	/** Canonical variable prefixes. Block CSS is generated with these and renamed last (rename_vars()). */
	const COLOR_PREFIX = 'shelfgrid-color';
	const TYPO_PREFIX  = 'shelfgrid-typo';
	const TYPO_PROPS = [ 'font-family', 'font-size', 'font-weight', 'text-transform', 'font-style', 'text-decoration', 'line-height', 'letter-spacing' ];

	/** @var Kit */
	private static $instance = null;

	/** @var array|null */
	private $kit = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', [ $this, 'admin_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'admin_assets' ] );
		add_action( 'rest_api_init', [ $this, 'rest_routes' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_global_css' ] );
		add_action( 'enqueue_block_assets', [ $this, 'enqueue_global_css' ] );
		add_action( 'wp_head', [ $this, 'preload_fonts' ], 2 );
	}

	/**
	 * Preload the kit's locally hosted Latin font files (Fonts::get_local_css()), so
	 * the browser starts them before it has parsed global.css.
	 */
	public function preload_fonts() {
		$families = array_filter( wp_list_pluck( $this->get()['typography'], 'font_family' ) );
		foreach ( Fonts::get_preload_urls( $families ) as $url ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $url ) );
		}
	}

	/* ---------------------------------------------------------------------
	 * Data
	 * ------------------------------------------------------------------ */

	/**
	 * Elementor-like starting point.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		$typo = function ( $id, $title, $family, $weight, $min, $max, $lh ) {
			return [
				'id'              => $id,
				'title'           => $title,
				'font_family'     => $family,
				'font_weight'     => $weight,
				'text_transform'  => '',
				'font_style'      => '',
				'text_decoration' => '',
				'line_height'     => [ 'size' => $lh, 'unit' => 'em' ],
				'line_height_min' => '',
				'letter_spacing'  => [ 'size' => '', 'unit' => 'px' ],
				'size_min'        => $min,
				'size_max'        => $max,
			];
		};
		return [
			'colors'     => [
				[ 'id' => 'primary', 'title' => 'Primary', 'color' => '#6EC1E4' ],
				[ 'id' => 'secondary', 'title' => 'Secondary', 'color' => '#54595F' ],
				[ 'id' => 'text', 'title' => 'Text', 'color' => '#7A7A7A' ],
				[ 'id' => 'accent', 'title' => 'Accent', 'color' => '#61CE70' ],
			],
			'typography' => [
				$typo( 'primary', 'Primary', 'Roboto', '600', 28, 44, 1.2 ),
				$typo( 'secondary', 'Secondary', 'Roboto Slab', '400', 22, 32, 1.3 ),
				$typo( 'text', 'Text', 'Roboto', '400', 15, 17, 1.6 ),
				$typo( 'accent', 'Accent', 'Roboto', '500', 14, 16, 1.4 ),
			],
			'settings'   => [
				'vw_min' => 375,
				'vw_max' => 1440,
				// Container layout (px); '' falls back to Elementor's kit / plain defaults.
				'container_width'   => '',
				'container_padding' => '',
				'widgets_spacing'   => '',
				// CSS variable name prefixes: --{color_prefix}-{id}, --{typo_prefix}-{id}-{prop}.
				'color_prefix'      => self::COLOR_PREFIX,
				'typo_prefix'       => self::TYPO_PREFIX,
			],
		];
	}

	/**
	 * @return array Saved kit merged over the defaults.
	 */
	public function get() {
		if ( null === $this->kit ) {
			$saved     = get_option( self::OPTION );
			$this->kit = is_array( $saved ) && ! empty( $saved ) ? $this->sanitize( $saved ) : self::get_defaults();
		}
		return $this->kit;
	}

	/**
	 * @param array $data Raw kit.
	 * @return array Clean kit.
	 */
	public function sanitize( array $data ) {
		$defaults = self::get_defaults();
		$clean    = [ 'colors' => [], 'typography' => [], 'settings' => $defaults['settings'] ];
		$ids      = [];

		$id_of = function ( $row, $prefix ) use ( &$ids ) {
			$id = sanitize_key( $row['id'] ?? '' );
			if ( '' === $id ) {
				$id = sanitize_key( $row['title'] ?? '' ) ?: $prefix . substr( md5( wp_json_encode( $row ) ), 0, 6 );
			}
			$base = $id;
			$n    = 2;
			while ( isset( $ids[ $id ] ) ) {
				$id = $base . '-' . $n++;
			}
			$ids[ $id ] = true;
			return $id;
		};

		foreach ( (array) ( $data['colors'] ?? [] ) as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$clean['colors'][] = [
				'id'    => $id_of( $row, 'c' ),
				'title' => sanitize_text_field( $row['title'] ?? '' ),
				'color' => sanitize_text_field( $row['color'] ?? '' ),
			];
		}

		$ids = [];
		foreach ( (array) ( $data['typography'] ?? [] ) as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$clean['typography'][] = [
				'id'              => $id_of( $row, 't' ),
				'title'           => sanitize_text_field( $row['title'] ?? '' ),
				'font_family'     => sanitize_text_field( $row['font_family'] ?? '' ),
				'font_weight'     => preg_replace( '/[^0-9]/', '', (string) ( $row['font_weight'] ?? '' ) ),
				'text_transform'  => sanitize_key( $row['text_transform'] ?? '' ),
				'font_style'      => sanitize_key( $row['font_style'] ?? '' ),
				'text_decoration' => sanitize_key( $row['text_decoration'] ?? '' ),
				'line_height'     => self::sanitize_size( $row['line_height'] ?? [], 'em' ),
				// px only: line height at vw_min; line_height is the value at vw_max (fluid like font size).
				'line_height_min' => is_numeric( $row['line_height_min'] ?? null ) ? (float) $row['line_height_min'] : '',
				'letter_spacing'  => self::sanitize_size( $row['letter_spacing'] ?? [], 'px' ),
				'size_min'        => is_numeric( $row['size_min'] ?? null ) ? (float) $row['size_min'] : '',
				'size_max'        => is_numeric( $row['size_max'] ?? null ) ? (float) $row['size_max'] : '',
			];
		}

		$s = (array) ( $data['settings'] ?? [] );
		$clean['settings']['vw_min'] = max( 200, (int) ( $s['vw_min'] ?? 375 ) );
		$clean['settings']['vw_max'] = max( $clean['settings']['vw_min'] + 100, (int) ( $s['vw_max'] ?? 1440 ) );
		foreach ( [ 'container_width', 'container_padding', 'widgets_spacing' ] as $key ) {
			$clean['settings'][ $key ] = is_numeric( $s[ $key ] ?? null ) ? max( 0, (float) $s[ $key ] ) : '';
		}
		$clean['settings']['color_prefix'] = self::sanitize_prefix( $s['color_prefix'] ?? '', self::COLOR_PREFIX );
		$clean['settings']['typo_prefix']  = self::sanitize_prefix( $s['typo_prefix'] ?? '', self::TYPO_PREFIX );
		if ( $clean['settings']['color_prefix'] === $clean['settings']['typo_prefix'] ) {
			// Same prefix for both would let a color id collide with a typography variable.
			$clean['settings']['typo_prefix'] = $clean['settings']['color_prefix'] . '-t';
		}

		return $clean;
	}

	/**
	 * A CSS custom-property prefix: lowercase letters, digits and single hyphens,
	 * starting with a letter, no leading "--" (added on output).
	 *
	 * @param mixed  $value    Raw value.
	 * @param string $fallback Used when nothing valid is left.
	 * @return string
	 */
	public static function sanitize_prefix( $value, $fallback ) {
		$value = strtolower( (string) $value );
		$value = preg_replace( '/[^a-z0-9-]+/', '-', ltrim( $value, '-' ) );
		$value = trim( preg_replace( '/-+/', '-', $value ), '-' );
		$value = preg_replace( '/^[^a-z]+/', '', $value );
		return '' === $value ? $fallback : substr( $value, 0, 40 );
	}

	/** @return string Color variable prefix, without the leading "--". */
	public function color_prefix() {
		return $this->get()['settings']['color_prefix'] ?? self::COLOR_PREFIX;
	}

	/** @return string Typography variable prefix, without the leading "--". */
	public function typo_prefix() {
		return $this->get()['settings']['typo_prefix'] ?? self::TYPO_PREFIX;
	}

	/**
	 * Rename the canonical kit variables in generated CSS to the configured
	 * prefixes. Also covers var(--shelfgrid-…) written by hand in Custom CSS.
	 *
	 * @param string $css CSS.
	 * @return string
	 */
	public function rename_vars( $css ) {
		$map = [];
		if ( self::COLOR_PREFIX !== $this->color_prefix() ) {
			$map[ '--' . self::COLOR_PREFIX . '-' ] = '--' . $this->color_prefix() . '-';
		}
		if ( self::TYPO_PREFIX !== $this->typo_prefix() ) {
			$map[ '--' . self::TYPO_PREFIX . '-' ] = '--' . $this->typo_prefix() . '-';
		}
		return $map ? strtr( (string) $css, $map ) : $css;
	}

	private static function sanitize_size( $value, $default_unit ) {
		$value = (array) $value;
		return [
			'size' => is_numeric( $value['size'] ?? null ) ? (float) $value['size'] : '',
			'unit' => in_array( $value['unit'] ?? '', [ 'px', 'em', 'rem', '' ], true ) ? $value['unit'] : $default_unit,
		];
	}

	/**
	 * @param array $data Raw kit.
	 * @return array Saved kit.
	 */
	public function save( array $data ) {
		$old       = [ $this->color_prefix(), $this->typo_prefix() ];
		$this->kit = $this->sanitize( $data );
		update_option( self::OPTION, $this->kit, false );
		$this->write_css();
		// Post CSS files spell out the variable names: rebuild them all on a rename.
		if ( [ $this->color_prefix(), $this->typo_prefix() ] !== $old ) {
			CSS_Generator::regenerate_all();
		}
		do_action( 'shelfgrid_bc/kit_saved', $this->kit );
		return $this->kit;
	}

	/**
	 * Slim copy for the block editor (pickers + previews).
	 *
	 * @return array
	 */
	public function get_public() {
		$kit = $this->get();
		return [
			'colors'     => $kit['colors'],
			'typography' => array_map(
				function ( $t ) {
					return [
						'id'          => $t['id'],
						'title'       => $t['title'],
						'font_family' => $t['font_family'],
						'font_weight' => $t['font_weight'],
						'font_size'   => $this->clamp( $t['size_min'], $t['size_max'] ),
						// Desktop size in px (the large-viewport end of the fluid range), for pickers.
						'size_desktop' => '' !== $t['size_max'] ? $t['size_max'] : $t['size_min'],
					];
				},
				$kit['typography']
			),
		];
	}

	/* ---------------------------------------------------------------------
	 * CSS
	 * ------------------------------------------------------------------ */

	/**
	 * Fluid size: exactly $min px at vw_min, $max px at vw_max, linear between.
	 *
	 * @param float|string $min Min size in px.
	 * @param float|string $max Max size in px.
	 * @return string clamp(...) in rem/vw, or '' when no size is set.
	 */
	public function clamp( $min, $max ) {
		$s      = $this->get()['settings'];
		$vw_min = (float) $s['vw_min'];
		$vw_max = (float) $s['vw_max'];

		if ( '' === $min && '' === $max ) {
			return '';
		}
		$min = '' === $min ? (float) $max : (float) $min;
		$max = '' === $max ? (float) $min : (float) $max;

		if ( $max <= $min || $vw_max <= $vw_min ) {
			return self::rem( $min );
		}

		$slope     = ( $max - $min ) / ( $vw_max - $vw_min );
		$intercept = $min - $slope * $vw_min;

		return sprintf(
			'clamp(%s, calc(%s + %svw), %s)',
			self::rem( $min ),
			self::rem( $intercept ),
			self::num( $slope * 100 ),
			self::rem( $max )
		);
	}

	private static function rem( $px ) {
		return self::num( $px / 16 ) . 'rem';
	}

	private static function num( $n ) {
		return rtrim( rtrim( number_format( (float) $n, 4, '.', '' ), '0' ), '.' ) ?: '0';
	}

	/**
	 * Variable map for one typography preset (prop => value).
	 *
	 * @param array $t Typography row.
	 * @return array
	 */
	public function typography_vars( array $t ) {
		$lh = $t['line_height'];
		$ls = $t['letter_spacing'];
		return [
			'font-family'     => Fonts::get_css_family( $t['font_family'] ) ?: 'inherit',
			'font-size'       => $this->clamp( $t['size_min'], $t['size_max'] ) ?: 'inherit',
			'font-weight'     => $t['font_weight'] ?: 'normal',
			'text-transform'  => $t['text_transform'] ?: 'none',
			'font-style'      => $t['font_style'] ?: 'normal',
			'text-decoration' => $t['text_decoration'] ?: 'none',
			'line-height'     => $this->line_height( $t ),
			'letter-spacing'  => '' !== $ls['size'] ? self::num( $ls['size'] ) . ( $ls['unit'] ?: 'px' ) : 'normal',
		];
	}

	/**
	 * Line height value. em / unitless already follow the (fluid) font size; px gets
	 * the same fluid clamp as font size when a small-viewport value is set.
	 *
	 * @param array $t Typography row.
	 * @return string
	 */
	public function line_height( array $t ) {
		$lh = $t['line_height'];
		if ( '' === $lh['size'] ) {
			return 'normal';
		}
		if ( 'px' === $lh['unit'] && '' !== ( $t['line_height_min'] ?? '' ) ) {
			return $this->clamp( $t['line_height_min'], $lh['size'] );
		}
		return self::num( $lh['size'] ) . $lh['unit'];
	}

	/**
	 * One `font` shorthand value for a preset, so a block using the preset needs
	 * `font` + family + the three non-font props (Group_Controls typography
	 * "global") instead of eight longhands. The family slot is a placeholder:
	 * the shorthand cannot take `inherit`, so the real family (which may be
	 * `inherit`) is set by the separate font-family declaration that follows it.
	 * An empty size means "inherited", which is 1em.
	 *
	 * @param array $vars typography_vars() map.
	 * @return string
	 */
	public static function font_shorthand( array $vars ) {
		$size = 'inherit' === $vars['font-size'] ? '1em' : $vars['font-size'];
		return $vars['font-style'] . ' ' . $vars['font-weight'] . ' ' . $size . '/' . $vars['line-height'] . ' sans-serif';
	}

	/**
	 * Full global.css content.
	 *
	 * @return string
	 */
	public function get_css() {
		$kit      = $this->get();
		$families = array_filter( wp_list_pluck( $kit['typography'], 'font_family' ) );
		$css      = Fonts::get_import_css( $families );
		$root     = '';
		$classes  = '';

		foreach ( $kit['colors'] as $c ) {
			if ( '' !== $c['color'] ) {
				$root .= '--' . $this->color_prefix() . '-' . $c['id'] . ':' . $c['color'] . ';';
			}
		}
		foreach ( $kit['typography'] as $t ) {
			$rule = '';
			$vars = $this->typography_vars( $t );
			$var  = '--' . $this->typo_prefix() . '-' . $t['id'] . '-';
			foreach ( $vars as $prop => $value ) {
				$root .= $var . $prop . ':' . $value . ';';
				$rule .= $prop . ':var(' . $var . $prop . ');';
			}
			$root    .= $var . 'font:' . self::font_shorthand( $vars ) . ';';
			$classes .= '.shelfgrid-typo-' . $t['id'] . '{' . $rule . '}';
		}

		$css .= ':root{' . $root . '}' . $classes;
		return apply_filters( 'shelfgrid_bc/kit_css', $css, $kit );
	}

	public static function get_css_path() {
		return CSS_Generator::get_css_dir()['dir'] . '/global.css';
	}

	public static function get_css_url() {
		return CSS_Generator::get_css_dir()['url'] . '/global.css';
	}

	/**
	 * @return bool Written?
	 */
	public function write_css() {
		$path = self::get_css_path();
		$dir  = dirname( $path );
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
			@file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore
		}
		$header = "/* ShelfGrid Block Controls — global kit, generated " . gmdate( 'c' ) . ". Rebuilt whenever the kit is saved. */\n";
		return false !== @file_put_contents( $path, $header . $this->get_css() ); // phpcs:ignore
	}

	/**
	 * Frontend + editor (enqueue_block_assets also reaches the editor iframe).
	 */
	public function enqueue_global_css() {
		$path = self::get_css_path();
		if ( ! file_exists( $path ) && ! $this->write_css() ) {
			wp_register_style( 'shelfgrid-bc-global', false, [], SHELFGRID_BC_VERSION );
			wp_enqueue_style( 'shelfgrid-bc-global' );
			wp_add_inline_style( 'shelfgrid-bc-global', $this->get_css() );
			return;
		}
		wp_enqueue_style( 'shelfgrid-bc-global', self::get_css_url(), [], (string) filemtime( $path ) );
	}

	/* ---------------------------------------------------------------------
	 * REST
	 * ------------------------------------------------------------------ */

	public function rest_routes() {
		register_rest_route(
			self::REST_NS,
			'/kit',
			[
				[
					'methods'             => 'GET',
					'callback'            => function () {
						return rest_ensure_response( $this->get() );
					},
					'permission_callback' => function () {
						return current_user_can( 'manage_options' );
					},
				],
				[
					'methods'             => 'POST',
					'callback'            => function ( \WP_REST_Request $request ) {
						$kit = $this->save( (array) $request->get_json_params() );
						return rest_ensure_response( [ 'kit' => $kit, 'css' => $this->get_css() ] );
					},
					'permission_callback' => function () {
						return current_user_can( 'manage_options' );
					},
				],
			]
		);
		register_rest_route(
			self::REST_NS,
			'/kit/reset',
			[
				'methods'             => 'POST',
				'callback'            => function () {
					return rest_ensure_response( [ 'kit' => $this->save( self::get_defaults() ) ] );
				},
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			]
		);
	}

	/* ---------------------------------------------------------------------
	 * Admin page
	 * ------------------------------------------------------------------ */

	public function admin_menu() {
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#a7aaad" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7l8-4 8 4-8 4-8-4z"/><path d="M4 7v10l8 4 8-4V7"/><path d="M12 11v10"/></svg>' );
		add_menu_page( 'ShelfGrid', 'ShelfGrid', 'manage_options', self::MENU_SLUG, [ $this, 'render_page' ], $icon, 58 );
		add_submenu_page( self::MENU_SLUG, 'Global Kit', 'Global Kit', 'manage_options', self::MENU_SLUG, [ $this, 'render_page' ] );
	}

	public function render_page() {
		echo '<div class="wrap shelfgrid-bc-kit-wrap"><div id="shelfgrid-bc-kit-app"><p>Loading…</p></div></div>';
	}

	/**
	 * @param string $hook Admin page hook.
	 */
	public function admin_assets( $hook ) {
		if ( 'toplevel_page_' . self::MENU_SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-components' );
		wp_enqueue_style( 'shelfgrid-bc-kit-admin', SHELFGRID_BC_URL . 'assets/kit-admin.css', [ 'wp-components' ], SHELFGRID_BC_VERSION );
		wp_enqueue_script( 'shelfgrid-bc-kit-admin', SHELFGRID_BC_URL . 'assets/kit-admin.js', [ 'wp-element', 'wp-components', 'wp-api-fetch', 'wp-i18n' ], SHELFGRID_BC_VERSION . '.' . filemtime( __DIR__ . '/../assets/kit-admin.js' ), true );
		wp_add_inline_script(
			'shelfgrid-bc-kit-admin',
			'window.shelfgridBCKit = ' . wp_json_encode(
				[
					'kit'      => $this->get(),
					'defaults' => self::get_defaults(),
					'fonts'    => Fonts::get_options(),
					'cssUrl'   => self::get_css_url(),
				]
			) . ';',
			'before'
		);
	}
}
