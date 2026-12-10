<?php
/**
 * Page Templates module: Elementor-style "Canvas" and "Full Width" templates
 * for any post type edited in the block editor.
 *
 *   ShelfGrid Canvas      shelfgrid_canvas      blank page: wp_head + content + wp_footer, no header / footer
 *   ShelfGrid Full Width  shelfgrid_full_width  theme header + content + theme footer, no title / sidebar / content box
 *
 * Both print only the post content, edge to edge, so a full-width Container
 * really spans the viewport. Templates are picked in the editor's Template
 * setting and stored in `_wp_page_template`, like theme templates.
 *
 * Extending:
 * - `shelfgrid_bc/page_templates` adds or changes templates (slug => label, file, body_class).
 * - `shelfgrid_bc/page_templates/post_types` changes which post types offer them.
 * - A theme can override a file by copying it to
 *   `<theme>/shelfgrid/page-templates/<file>`.
 * - Actions `shelfgrid_bc/page_templates/{canvas|full_width}/{before|after}_content`
 *   run around the content.
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC\Modules\Page_Templates;

use SHELFGRID_BC\Module_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Module extends Module_Base {

	const CANVAS     = 'shelfgrid_canvas';
	const FULL_WIDTH = 'shelfgrid_full_width';

	/** @var array|null */
	private $templates = null;

	public function get_name() {
		return 'page-templates';
	}

	public function init() {
		add_filter( 'theme_templates', [ $this, 'add_templates' ], 10, 4 );
		add_filter( 'template_include', [ $this, 'template_include' ], 12 );
		add_filter( 'body_class', [ $this, 'body_class' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_frontend' ] );
		add_action( 'enqueue_block_editor_assets', [ $this, 'enqueue_editor' ] );
		add_action( 'enqueue_block_assets', [ $this, 'enqueue_editor_canvas' ] );
	}

	/**
	 * Registered templates.
	 *
	 * @return array slug => [ 'label', 'file', 'body_class' ]
	 */
	public function get_templates() {
		if ( null === $this->templates ) {
			$this->templates = (array) apply_filters(
				'shelfgrid_bc/page_templates',
				[
					self::CANVAS     => [
						'label'      => __( 'ShelfGrid Canvas', 'shelfgrid' ),
						'file'       => 'canvas.php',
						'body_class' => 'shelfgrid-template-canvas',
					],
					self::FULL_WIDTH => [
						'label'      => __( 'ShelfGrid Full Width', 'shelfgrid' ),
						'file'       => 'full-width.php',
						'body_class' => 'shelfgrid-template-full-width',
					],
				]
			);
		}
		return $this->templates;
	}

	/**
	 * Post types that offer the templates: public types edited in the block editor.
	 *
	 * @return string[]
	 */
	public function get_post_types() {
		$post_types = [];
		foreach ( get_post_types( [ 'public' => true ] ) as $post_type ) {
			if ( 'attachment' !== $post_type && use_block_editor_for_post_type( $post_type ) ) {
				$post_types[] = $post_type;
			}
		}
		return (array) apply_filters( 'shelfgrid_bc/page_templates/post_types', $post_types );
	}

	/**
	 * Template slug of the post being viewed, when it is one of ours.
	 *
	 * @param int|\WP_Post|null $post Post; defaults to the queried object.
	 * @return string '' when the post uses another template.
	 */
	public function get_current_template( $post = null ) {
		if ( null === $post ) {
			if ( ! is_singular() ) {
				return '';
			}
			$post = get_queried_object();
		}
		$slug = (string) get_page_template_slug( $post );
		return isset( $this->get_templates()[ $slug ] ) ? $slug : '';
	}

	/**
	 * @param array          $templates Template file => label.
	 * @param \WP_Theme      $theme     Theme.
	 * @param \WP_Post|null  $post      Post being edited.
	 * @param string         $post_type Post type.
	 * @return array
	 */
	public function add_templates( $templates, $theme, $post, $post_type ) {
		if ( ! in_array( $post_type, $this->get_post_types(), true ) ) {
			return $templates;
		}
		foreach ( $this->get_templates() as $slug => $template ) {
			$templates[ $slug ] = $template['label'];
		}
		return $templates;
	}

	/**
	 * @param string $template Template file WordPress picked.
	 * @return string
	 */
	public function template_include( $template ) {
		if ( is_embed() || is_feed() ) {
			return $template;
		}
		$slug = $this->get_current_template();
		if ( '' === $slug ) {
			return $template;
		}
		$file = $this->locate( $this->get_templates()[ $slug ]['file'] );
		return $file ? $file : $template;
	}

	/**
	 * Theme override first, then the module's own file.
	 *
	 * @param string $file File name, e.g. 'canvas.php'.
	 * @return string Absolute path, '' when missing.
	 */
	public function locate( $file ) {
		$file = ltrim( (string) $file, '/' );
		if ( '' === $file ) {
			return '';
		}
		$path = locate_template( 'shelfgrid/page-templates/' . $file );
		if ( ! $path && is_readable( $this->get_path( 'templates/' . $file ) ) ) {
			$path = $this->get_path( 'templates/' . $file );
		}
		return (string) apply_filters( 'shelfgrid_bc/page_templates/template_path', $path, $file );
	}

	/**
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public function body_class( $classes ) {
		$slug = $this->get_current_template();
		if ( '' !== $slug ) {
			$classes[] = 'shelfgrid-page-template';
			$classes[] = $this->get_templates()[ $slug ]['body_class'] ?? 'shelfgrid-template-' . sanitize_html_class( $slug );
		}
		return $classes;
	}

	public function enqueue_frontend() {
		if ( '' !== $this->get_current_template() ) {
			wp_enqueue_style( 'shelfgrid-bc-page-templates', $this->get_url( 'assets/page-templates.css' ), [], SHELFGRID_BC_VERSION );
		}
	}

	/** Mirrors the chosen template on the editor canvas (unconstrained width). */
	public function enqueue_editor() {
		$classes = [];
		foreach ( $this->get_templates() as $slug => $template ) {
			$classes[ $slug ] = $template['body_class'] ?? 'shelfgrid-template-' . sanitize_html_class( $slug );
		}
		wp_enqueue_script( 'shelfgrid-bc-page-templates-editor', $this->get_url( 'assets/editor.js' ), [ 'wp-data', 'wp-dom-ready' ], SHELFGRID_BC_VERSION, true );
		wp_add_inline_script( 'shelfgrid-bc-page-templates-editor', 'window.shelfgridBCPageTemplates = ' . wp_json_encode( [ 'classes' => $classes ] ) . ';', 'before' );
	}

	/** Loads inside the editor iframe too (enqueue_block_assets), admin only. */
	public function enqueue_editor_canvas() {
		if ( is_admin() ) {
			wp_enqueue_style( 'shelfgrid-bc-page-templates-editor', $this->get_url( 'assets/editor-canvas.css' ), [], SHELFGRID_BC_VERSION );
		}
	}

	/**
	 * Prints the main loop's content only (no title, meta or comments), like
	 * Elementor's page templates.
	 */
	public function print_content() {
		while ( have_posts() ) {
			the_post();
			the_content();
		}
	}

	/** @return string print_content() output. */
	public function get_content() {
		ob_start();
		$this->print_content();
		return (string) ob_get_clean();
	}

	/**
	 * Renders a block theme's header / footer template part with its wrapper
	 * tag, the way a block template would.
	 *
	 * @param string $area 'header' or 'footer'.
	 * @return string
	 */
	public function get_block_template_part( $area ) {
		$area = sanitize_key( $area );
		return do_blocks( '<!-- wp:template-part {"slug":"' . $area . '","tagName":"' . $area . '"} /-->' );
	}
}
