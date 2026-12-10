<?php
/**
 * ShelfGrid Slider bootstrap: blocks, assets, layers, shortcode, patterns.
 *
 * @package SHELFGRID_Prime_Slider
 */

namespace SHELFGRID_PS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once SHELFGRID_PS_PATH . 'includes/class-post-type.php';
require_once SHELFGRID_PS_PATH . 'includes/class-layers.php';
require_once SHELFGRID_PS_PATH . 'includes/class-renderer.php';
require_once SHELFGRID_PS_PATH . 'includes/class-patterns.php';

final class Plugin {

	const FRONT_SCRIPT  = 'shelfgrid-ps-slider';
	const FRONT_STYLE   = 'shelfgrid-ps-slider';
	const LAYERS_SCRIPT = 'shelfgrid-ps-layers';
	const EDITOR_SCRIPT = 'shelfgrid-ps-editor';
	const EDITOR_STYLE  = 'shelfgrid-ps-editor';

	/** @var Plugin */
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		Post_Type::init();
		Layers::init();
		Renderer::init();
		Patterns::init();

		add_action( 'shelfgrid_bc/register_blocks', [ $this, 'register_blocks' ], 20 );
		add_filter( 'shelfgrid_bc/block_type_args', [ $this, 'block_type_args' ], 20, 3 );
		add_filter( 'shelfgrid_bc/query_options/shelfgrid-sliders', [ $this, 'slider_options' ], 10, 2 );
		add_action( 'enqueue_block_editor_assets', [ $this, 'enqueue_editor_style' ] );
	}

	/**
	 * @param \SHELFGRID_BC\Plugin $plugin Framework.
	 */
	public function register_blocks( $plugin ) {
		$v = SHELFGRID_PS_VERSION;

		wp_register_script( self::LAYERS_SCRIPT, SHELFGRID_PS_URL . 'assets/layers.js', [], $v, [ 'in_footer' => true, 'strategy' => 'defer' ] );
		wp_register_script( self::FRONT_SCRIPT, SHELFGRID_PS_URL . 'assets/slider.js', [ 'shelfgrid-bc-splide', self::LAYERS_SCRIPT ], $v, [ 'in_footer' => true, 'strategy' => 'defer' ] );
		wp_register_style( self::FRONT_STYLE, SHELFGRID_PS_URL . 'assets/slider.css', [ 'shelfgrid-bc-frontend', 'shelfgrid-bc-splide-core' ], $v );

		// The editor script adds the slider canvas and the Layer Animation panel. It
		// must run before the framework's editor script registers the blocks, so it
		// becomes one of its dependencies (as the nested-elements module does).
		wp_register_script(
			self::EDITOR_SCRIPT,
			SHELFGRID_PS_URL . 'assets/editor.js',
			[ 'wp-hooks', 'wp-element', 'wp-data', 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-i18n', 'shelfgrid-bc-nested-editor', self::LAYERS_SCRIPT ],
			$v,
			true
		);
		wp_register_style( self::EDITOR_STYLE, SHELFGRID_PS_URL . 'assets/editor.css', [ 'wp-components' ], $v );
		wp_localize_script(
			self::EDITOR_SCRIPT,
			'shelfgridPS',
			[
				'animations' => Layers::animation_options(),
				'easings'    => Layers::easing_options(),
				'splits'     => Layers::split_options(),
				'postType'   => Post_Type::NAME,
				'newSlider'  => admin_url( 'post-new.php?post_type=' . Post_Type::NAME ),
			]
		);
		$core = wp_scripts()->query( 'shelfgrid-bc-editor', 'registered' );
		if ( $core && ! in_array( self::EDITOR_SCRIPT, $core->deps, true ) ) {
			$core->deps[] = self::EDITOR_SCRIPT;
		}

		require_once SHELFGRID_PS_PATH . 'blocks/slider/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/slide/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/embed/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/heading/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/text/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/buttons/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/image/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/shape/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/social/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/arrows/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/pagination/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/progress/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/thumbnav/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/titles/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/hover/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/vertical/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/navbar/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/thumbsync/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/thumbsync-item/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/split/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/split-item/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/popout/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/popout-item/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/hero/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/hero-item/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/arch/block.php';
		require_once SHELFGRID_PS_PATH . 'blocks/arch-item/block.php';
		$plugin->register_block( new Blocks\Slider_Block() );
		$plugin->register_block( new Blocks\Slide_Block() );
		$plugin->register_block( new Blocks\Embed_Block() );
		// Layer blocks: what a slide is made of (any other block works too).
		$plugin->register_block( new Blocks\Heading_Block() );
		$plugin->register_block( new Blocks\Text_Block() );
		$plugin->register_block( new Blocks\Buttons_Block() );
		$plugin->register_block( new Blocks\Image_Block() );
		$plugin->register_block( new Blocks\Shape_Block() );
		$plugin->register_block( new Blocks\Social_Block() );
		$plugin->register_block( new Blocks\Arrows_Block() );
		$plugin->register_block( new Blocks\Pagination_Block() );
		$plugin->register_block( new Blocks\Progress_Block() );
		$plugin->register_block( new Blocks\Thumbnav_Block() );
		$plugin->register_block( new Blocks\Titles_Block() );
		$plugin->register_block( new Blocks\Hover_Block() );
		$plugin->register_block( new Blocks\Vertical_Block() );
		$plugin->register_block( new Blocks\Navbar_Block() );
		$plugin->register_block( new Blocks\Thumbsync_Block() );
		$plugin->register_block( new Blocks\Thumbsync_Item_Block() );
		$plugin->register_block( new Blocks\Split_Block() );
		$plugin->register_block( new Blocks\Split_Item_Block() );
		$plugin->register_block( new Blocks\Popout_Block() );
		$plugin->register_block( new Blocks\Popout_Item_Block() );
		// Hero Grow Slider (Avatar): container repeater of image + any content.
		$plugin->register_block( new Blocks\Hero_Block() );
		$plugin->register_block( new Blocks\Hero_Item_Block() );
		// Arch Slider (Paranoia): image in the main repeater, content built in the editor.
		$plugin->register_block( new Blocks\Arch_Block() );
		$plugin->register_block( new Blocks\Arch_Item_Block() );
	}

	public function enqueue_editor_style() {
		wp_enqueue_style( self::EDITOR_STYLE );
	}

	/**
	 * A slide only lives inside a slider.
	 *
	 * @param array  $args  Block type args.
	 * @param object $block Block.
	 * @param string $name  Block name.
	 * @return array
	 */
	public function block_type_args( $args, $block, $name ) {
		if ( 'shelfgrid/ps-arch-item' === $name ) {
			$args['parent']                 = [ 'shelfgrid/ps-arch' ];
			$args['editor_style_handles'][] = 'shelfgrid-bc-nested-editor';
		}
		if ( 'shelfgrid/ps-popout-item' === $name ) {
			$args['parent']                 = [ 'shelfgrid/ps-popout' ];
			$args['editor_style_handles'][] = 'shelfgrid-bc-nested-editor';
		}
		if ( 'shelfgrid/ps-split-item' === $name ) {
			$args['parent']                 = [ 'shelfgrid/ps-split' ];
			$args['editor_style_handles'][] = 'shelfgrid-bc-nested-editor';
		}
		if ( 'shelfgrid/ps-thumbsync-item' === $name ) {
			$args['parent']                 = [ 'shelfgrid/ps-thumbsync' ];
			$args['editor_style_handles'][] = 'shelfgrid-bc-nested-editor';
		}
		if ( 'shelfgrid/ps-hero-item' === $name ) {
			$args['parent']                 = [ 'shelfgrid/ps-hero' ];
			$args['editor_style_handles'][] = 'shelfgrid-bc-nested-editor';
		}
		if ( 'shelfgrid/prime-slide' === $name ) {
			$args['parent']             = [ 'shelfgrid/prime-slider' ];
			$args['editor_style_handles'][] = 'shelfgrid-bc-nested-editor';
		}
		if ( 0 === strpos( $name, 'shelfgrid/prime-' ) || 0 === strpos( $name, 'shelfgrid/ps-' ) ) {
			$args['editor_style_handles'][] = self::FRONT_STYLE;
			$args['editor_style_handles'][] = self::EDITOR_STYLE;
		}
		return $args;
	}

	/**
	 * REMOTE_SELECT list of sliders for the embed block.
	 *
	 * @param array            $options Options.
	 * @param \WP_REST_Request $request Request.
	 * @return array
	 */
	public function slider_options( $options, $request ) {
		$args = [
			'post_type'      => Post_Type::NAME,
			'post_status'    => [ 'publish', 'draft', 'private', 'future' ],
			'posts_per_page' => 50,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		];
		$search = (string) $request->get_param( 'search' );
		if ( '' !== $search ) {
			$args['s'] = $search;
		}
		$include = $request->get_param( 'include' );
		if ( $include ) {
			$args['post__in'] = array_map( 'intval', (array) ( is_string( $include ) ? explode( ',', $include ) : $include ) );
		}
		$out = [];
		foreach ( get_posts( $args ) as $post ) {
			$out[] = [
				'value' => (string) $post->ID,
				'label' => ( '' !== $post->post_title ? $post->post_title : '(no title)' ) . ' #' . $post->ID,
				'sub'   => 'publish' === $post->post_status ? '' : $post->post_status,
			];
		}
		return $out;
	}
}
