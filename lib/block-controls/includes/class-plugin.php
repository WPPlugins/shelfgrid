<?php
/**
 * Plugin bootstrap: block registration, editor assets, static CSS lifecycle.
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	/** @var Plugin */
	private static $instance = null;

	/** @var Block_Base[] block name => instance */
	private $blocks = [];

	/** @var int[] Post ids whose CSS was already enqueued during this request. */
	private $enqueued = [];

	/** @var Modules_Manager|null Set on after_setup_theme, so plugins and themes can filter shelfgrid_bc/modules. */
	private $modules = null;

	/** @return Plugin */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'after_setup_theme', [ $this, 'load_modules' ] );
		add_action( 'init', [ $this, 'register_blocks' ] );
		add_filter( 'block_categories_all', [ $this, 'add_category' ] );
		add_action( 'enqueue_block_editor_assets', [ $this, 'enqueue_editor_assets' ] );
		add_action( 'save_post', [ $this, 'on_save_post' ], 20, 2 );
		add_action( 'before_delete_post', [ $this, 'on_delete_post' ] );
		add_action( 'wp_footer', [ $this, 'print_inline_fallback' ], 5 );
		// Before head and footer styles print (wp_print_styles fires for both).
		add_action( 'wp_print_styles', [ $this, 'post_css_last' ], 99 );
		add_action( 'wp_print_footer_scripts', [ $this, 'post_css_last' ], 1 );
		add_action( 'rest_api_init', [ $this, 'register_rest_routes' ] );

		Kit::instance();
		Query::instance();
	}

	public function load_modules() {
		if ( null === $this->modules ) {
			$this->modules = new Modules_Manager();
		}
	}

	/**
	 * @param string $name Module slug, e.g. 'editor-overlay'.
	 * @return Module_Base|null
	 */
	public function get_module( $name ) {
		return $this->modules ? $this->modules->get_module( $name ) : null;
	}

	/**
	 * @param Block_Base $block Block instance.
	 */
	public function register_block( Block_Base $block ) {
		$this->blocks[ $block->get_block_name() ] = $block;
	}

	/**
	 * @param string $name Full block name.
	 * @return Block_Base|null
	 */
	public function get_block( $name ) {
		return $this->blocks[ $name ] ?? null;
	}

	/** @return Block_Base[] */
	public function get_blocks() {
		return $this->blocks;
	}

	public function register_blocks() {
		wp_register_style( 'shelfgrid-bc-frontend', SHELFGRID_BC_URL . 'assets/frontend.css', [], SHELFGRID_BC_VERSION . '.' . filemtime( SHELFGRID_BC_PATH . 'assets/frontend.css' ) );
		wp_register_style( 'shelfgrid-bc-editor', SHELFGRID_BC_URL . 'assets/editor.css', [ 'wp-components' ], SHELFGRID_BC_VERSION );
		wp_register_script(
			'shelfgrid-bc-editor',
			SHELFGRID_BC_URL . 'assets/editor.js',
			[ 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-i18n', 'wp-server-side-render', 'wp-compose', 'wp-api-fetch', 'wp-plugins', 'wp-hooks' ],
			SHELFGRID_BC_VERSION . '.' . filemtime( SHELFGRID_BC_PATH . 'assets/editor.js' ), // A changed file is not served from cache.
			true
		);
		wp_register_script( Video::SCRIPT, SHELFGRID_BC_URL . 'assets/video.js', [], SHELFGRID_BC_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );

		// Splide 4.1.4 (MIT, https://splidejs.com/) + Auto Scroll 0.5.3, shared by every
		// slider built on this plugin. Registered only; blocks list them as dependencies.
		$splide = SHELFGRID_BC_URL . 'assets/vendor/splide/';
		wp_register_style( 'shelfgrid-bc-splide', $splide . 'css/splide.min.css', [], '4.1.4' );
		wp_register_style( 'shelfgrid-bc-splide-core', $splide . 'css/splide-core.min.css', [], '4.1.4' );
		wp_register_script( 'shelfgrid-bc-splide', $splide . 'js/splide.min.js', [], '4.1.4', [ 'in_footer' => true, 'strategy' => 'defer' ] );
		wp_register_script( 'shelfgrid-bc-splide-auto-scroll', $splide . 'extensions/splide-extension-auto-scroll.min.js', [ 'shelfgrid-bc-splide' ], '0.5.3', [ 'in_footer' => true, 'strategy' => 'defer' ] );
		wp_register_script( Slideshow::SCRIPT, SHELFGRID_BC_URL . 'assets/slideshow.js', [ 'shelfgrid-bc-splide' ], SHELFGRID_BC_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );

		do_action( 'shelfgrid_bc/register_blocks', $this );

		foreach ( $this->blocks as $name => $block ) {
			// An SVG icon is applied by editor.js; the server registration only
			// understands Dashicon slugs.
			$icon = $block->get_icon();
			if ( 0 === strpos( trim( (string) $icon ), '<svg' ) ) {
				$icon = 'block-default';
			}
			$block->register_assets();
			$args = [
				'api_version'           => 3,
				'title'                 => $block->get_title(),
				'description'           => $block->get_description(),
				'category'              => $block->get_category(),
				'icon'                  => $icon,
				'keywords'              => $block->get_keywords(),
				'attributes'            => $block->get_attributes(),
				'uses_context'          => [ 'postId' ],
				'supports'              => $block->get_block_supports(),
				'editor_script_handles' => [ 'shelfgrid-bc-editor' ],
				'editor_style_handles'  => array_merge( [ 'shelfgrid-bc-editor' ], $block->get_editor_style_handles() ),
				'style_handles'         => array_merge( [ 'shelfgrid-bc-frontend' ], $block->get_style_handles() ),
				'render_callback'       => [ $block, 'render_block' ],
			];
			if ( $block->supports_inner_blocks() ) {
				$args['provides_context'] = [ 'shelfgridbc/parent' => '_container' ];
				$args['uses_context']     = [ 'shelfgridbc/parent', 'postId' ];
				if ( null !== $block->get_allowed_blocks() ) {
					$args['allowed_blocks'] = $block->get_allowed_blocks();
				}
			}
			/**
			 * Filters the register_block_type() args of a ShelfGrid block (modules use it for
			 * nesting: parent, allowed_blocks, provides_context, skip_inner_blocks …).
			 *
			 * @param array      $args  Block type args.
			 * @param Block_Base $block Block.
			 * @param string     $name  Full block name.
			 */
			$args = apply_filters( 'shelfgrid_bc/block_type_args', $args, $block, $name );
			register_block_type( $name, $args );
		}
	}

	/**
	 * @param array $categories Block categories.
	 * @return array
	 */
	public function add_category( $categories ) {
		foreach ( $categories as $category ) {
			if ( 'shelfgrid' === $category['slug'] ) {
				return $categories;
			}
		}
		array_unshift( $categories, [ 'slug' => 'shelfgrid', 'title' => 'ShelfGrid', 'icon' => null ] );
		return $categories;
	}

	public function enqueue_editor_assets() {
		$schema = [];
		foreach ( $this->blocks as $name => $block ) {
			$schema[ $name ] = $block->get_schema();
		}
		/**
		 * Filter the data the editor script reads from window.shelfgridBC (e.g. a host
		 * editor that hides the Global Kit by emptying 'kit').
		 *
		 * @param array $data Editor data.
		 */
		$data = apply_filters(
			'shelfgrid_bc/editor_data',
			[
				'blocks'        => $schema,
				'fonts'         => Fonts::get_options(),
				'kit'           => Kit::instance()->get_public(),
				'breakpoints'   => CSS_Generator::breakpoints(),
				'iconLibraries' => self::get_icon_libraries(),
			]
		);
		wp_add_inline_script( 'shelfgrid-bc-editor', 'window.shelfgridBC = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * Icon libraries offered by the ICONS control's picker (editor only).
	 *
	 * Third-party plugins add their own with the `shelfgrid_bc/icon_libraries` filter:
	 *
	 *     add_filter( 'shelfgrid_bc/icon_libraries', function ( $libraries ) {
	 *         $libraries['my-icons'] = [
	 *             'label'    => 'My Icons',
	 *             'url'      => plugins_url( 'my-icons.json', __FILE__ ), // { "name": "<path …/>", … }
	 *             'view_box' => '0 0 24 24',
	 *         ];
	 *         return $libraries;
	 *     } );
	 *
	 * The JSON maps icon name => inner SVG markup (or { "svg": "…", "viewBox": "…" }
	 * for icons that differ from the library's view_box). Optional keys: 'icon'
	 * (raw <svg> for the sidebar tab), 'version' (cache-buster), 'stroke' (true for
	 * outline sets drawn with stroke="currentColor" instead of fill).
	 * Library ids 'svg' and '' are reserved.
	 *
	 * @return array Id => [ label, url, view_box, icon, stroke ].
	 */
	public static function get_icon_libraries() {
		$libraries = [
			'bootstrap' => [
				'label'    => 'Bootstrap Icons',
				'url'      => SHELFGRID_BC_URL . 'assets/icons/bootstrap-icons.json',
				'version'  => '1.13.1',
				'view_box' => '0 0 16 16',
				'icon'     => '<svg viewBox="0 0 16 16" fill="currentColor"><path d="M4.002 0a4 4 0 0 0-4 4v8a4 4 0 0 0 4 4h8a4 4 0 0 0 4-4V4a4 4 0 0 0-4-4zm1.06 12V3.545h3.399c1.587 0 2.543.809 2.543 2.11 0 .884-.65 1.675-1.483 1.816v.1c1.143.117 1.904.931 1.904 2.033 0 1.488-1.084 2.396-2.888 2.396zm1.369-1.04h1.38c.889 0 1.39-.398 1.39-1.08 0-.722-.513-1.123-1.42-1.123H6.431zm0-3.218h1.19c.746 0 1.177-.359 1.177-.96 0-.578-.405-.912-1.074-.912H6.431z"/></svg>',
			],
		];

		$libraries = (array) apply_filters( 'shelfgrid_bc/icon_libraries', $libraries );

		$out = [];
		foreach ( $libraries as $id => $lib ) {
			$id = sanitize_key( $id );
			if ( '' === $id || 'svg' === $id || empty( $lib['url'] ) ) {
				continue;
			}
			$url        = (string) $lib['url'];
			$out[ $id ] = [
				'label'    => (string) ( $lib['label'] ?? $id ),
				'url'      => empty( $lib['version'] ) ? $url : add_query_arg( 'ver', rawurlencode( (string) $lib['version'] ), $url ),
				'view_box' => (string) ( $lib['view_box'] ?? '0 0 24 24' ),
				'icon'     => (string) ( $lib['icon'] ?? '' ),
				'stroke'   => ! empty( $lib['stroke'] ),
			];
		}
		return $out;
	}

	/**
	 * Regenerate the static file whenever a post is saved.
	 *
	 * @param int      $post_id Post id.
	 * @param \WP_Post $post    Post.
	 */
	public function on_save_post( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( $this->post_has_blocks( $post ) ) {
			CSS_Generator::write_post_css( $post_id );
		} else {
			CSS_Generator::delete_post_css( $post_id );
		}
	}

	/** @param int $post_id Post id. */
	public function on_delete_post( $post_id ) {
		CSS_Generator::delete_post_css( $post_id );
	}

	/**
	 * @param \WP_Post|int $post Post.
	 * @return bool
	 */
	public function post_has_blocks( $post ) {
		$post = get_post( $post );
		if ( ! $post ) {
			return false;
		}
		return false !== strpos( $post->post_content, '<!-- wp:shelfgrid/' ) || false !== strpos( $post->post_content, '<!-- wp:block ' );
	}

	/**
	 * Load post-{id}.css for a post whose block is being rendered. Called from
	 * Block_Base::render_block() so the file loads wherever the block appears
	 * (single, archives, widgets, template parts).
	 *
	 * @param int $post_id Post id.
	 */
	public function enqueue_post_css( $post_id ) {
		if ( ! $post_id || isset( $this->enqueued[ $post_id ] ) ) {
			return;
		}
		$this->enqueued[ $post_id ] = '';

		$path = CSS_Generator::get_post_css_path( $post_id );
		if ( ! file_exists( $path ) ) {
			// First render after activation, or the file was purged: rebuild it now.
			$css = CSS_Generator::write_post_css( $post_id );
			if ( ! file_exists( $path ) ) {
				// Uploads not writable — keep the CSS to print inline in the footer.
				$this->enqueued[ $post_id ] = $css;
				return;
			}
		}

		wp_enqueue_style(
			'shelfgrid-bc-post-' . $post_id,
			CSS_Generator::get_post_css_url( $post_id ),
			[ 'shelfgrid-bc-frontend' ],
			(string) filemtime( $path )
		);
	}

	/**
	 * Post CSS goes after every block stylesheet in the queue. A block enqueues its post's file
	 * when it renders, often before later blocks enqueue their own stylesheets, and generated
	 * rules have the same specificity as block defaults, so they must come later to win.
	 * (Seen on a Theme Builder template viewed on its own: Live Search's font-family: inherit
	 * beat the template's typography.)
	 */
	public function post_css_last() {
		$styles = wp_styles();
		$post   = [];
		$other  = [];
		foreach ( $styles->queue as $handle ) {
			if ( 0 === strpos( $handle, 'shelfgrid-bc-post-' ) ) {
				$post[] = $handle;
			} else {
				$other[] = $handle;
			}
		}
		if ( $post ) {
			$styles->queue = array_merge( $other, $post );
		}
	}

	/** Inline fallback for posts whose file could not be written. */
	public function print_inline_fallback() {
		$css = implode( "\n", array_filter( $this->enqueued ) );
		if ( '' !== $css ) {
			echo '<style id="shelfgrid-bc-inline">' . $css . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	/**
	 * Is this the editor's ServerSideRender request?
	 *
	 * @return bool
	 */
	public static function is_editor_preview() {
		if ( ! defined( 'REST_REQUEST' ) || ! REST_REQUEST ) {
			return false;
		}
		$route = $GLOBALS['wp']->query_vars['rest_route'] ?? ( $_SERVER['REQUEST_URI'] ?? '' ); // phpcs:ignore
		return false !== strpos( $route, 'block-renderer' ) || false !== strpos( $route, 'shelfgrid-bc/v1/preview' );
	}

	public function register_rest_routes() {
		register_rest_route(
			'shelfgrid-bc/v1',
			'/preview',
			[
				'methods'             => 'POST',
				'permission_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
				'callback'            => [ $this, 'rest_preview' ],
			]
		);
	}

	/**
	 * Live preview data for inner-block blocks: the generated CSS, the wrapper
	 * classes and the decorative markup view.php prints around inner blocks.
	 *
	 * @param \WP_REST_Request $request Request: block, attributes, is_child.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function rest_preview( \WP_REST_Request $request ) {
		$block = $this->get_block( (string) $request->get_param( 'block' ) );
		if ( ! $block ) {
			return new \WP_Error( 'shelfgrid_bc_unknown_block', 'Unknown block.', [ 'status' => 404 ] );
		}
		$attributes = (array) $request->get_param( 'attributes' );
		$context    = $request->get_param( 'is_child' ) ? [ 'shelfgridbc/parent' => 'yes' ] : [];
		$block->set_instance( $attributes, (object) [ 'context' => $context ] );
		$settings = $block->get_settings();

		return rest_ensure_response(
			[
				'css'         => CSS_Generator::generate_block( $block, $settings ),
				'classes'     => array_values( array_filter( $block->get_wrapper_classes() ) ),
				'decorations' => $block->get_editor_decorations( $settings ),
			]
		);
	}
}
