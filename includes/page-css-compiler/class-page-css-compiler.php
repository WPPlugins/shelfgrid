<?php
/**
 * Builds and serves one stylesheet pair for a rendered singular document.
 *
 * The block stylesheets stay registered with WordPress for the editor. On the
 * front end this class combines the stylesheets of the ShelfGrid blocks the
 * page uses (once per handle, with their dependencies) into one minified file,
 * and the generated block CSS (post-{id}.css of the page and its Theme Builder
 * templates) into a second one, then hides the separate <link> tags.
 *
 * Ported from the LessonKiln Page CSS Compiler module.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Page_CSS_Compiler;

use SHELFGRID_BC\CSS_Generator;
use SHELFGRID_BC\Plugin as Controls_Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Page_CSS_Compiler {
	const META_SIGNATURE = '_shelfgrid_pcc_signature';
	const META_SOURCES   = '_shelfgrid_pcc_sources';
	const DIR            = 'shelfgrid-page-css';

	/**
	 * Saving one of these can change many documents (templates apply by
	 * condition, synced patterns are reused), so the whole cache is cleared.
	 */
	const SHARED_TYPES = [ 'shelfgrid_template', 'wp_block' ];

	/** Viewed on their own these are previews, not documents. */
	const SKIP_TYPES = [ 'shelfgrid_template', 'shelfgrid_cartdesign', 'shelfgrid_co_design', 'shelfgrid_ty_design', 'shelfgrid_accdesign', 'shelfgrid_qvtemplate', 'shelfgrid_slider', 'shelfgrid_filter' ];

	/** @var Page_CSS_Compiler */
	private static $instance;

	/** @var string[] Handles whose individual <link> tags are suppressed. */
	private $suppressed_handles = [];

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		// After Block Controls writes post-{id}.css (save_post priority 20).
		add_action( 'save_post', [ $this, 'compile_on_save' ], 100, 2 );
		add_action( 'before_delete_post', [ $this, 'delete_asset' ] );
		// First in the queue, where the block stylesheets would be: before WooCommerce's
		// (priority 10) and the ones blocks enqueue as Theme Builder renders them (5), so
		// same-weight rules keep their old order. Template ids already resolve here.
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_document_asset' ], 1 );
		add_filter( 'style_loader_tag', [ $this, 'suppress_source_style_tags' ], 999, 2 );
	}

	/** Build the saved post's files at once. Templates join on its first front-end request. */
	public function compile_on_save( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( in_array( $post->post_type, self::SHARED_TYPES, true ) ) {
			self::clear_all();
			return;
		}

		if ( 'publish' === $post->post_status && $this->post_uses_blocks( $post_id ) ) {
			$this->compile( $post_id, [ (int) $post_id ], true );
		} else {
			$this->delete_asset( $post_id );
		}
	}

	/** Enqueue the merged files for the current singular document. */
	public function enqueue_document_asset() {
		if ( is_admin() || ! is_singular() || is_embed() || is_feed() || is_singular( self::SKIP_TYPES ) || is_customize_preview() ) {
			return;
		}

		$page_id = (int) get_queried_object_id();
		if ( ! $page_id ) {
			return;
		}

		$source_ids = $this->get_document_source_ids( $page_id );
		if ( ! $this->sources_use_blocks( $source_ids ) ) {
			return;
		}

		$asset = $this->compile( $page_id, $source_ids, false );
		if ( ! $asset ) {
			return; // The separate block and post stylesheets stay as the fallback.
		}

		$this->suppressed_handles = $asset['handles'];
		foreach ( $source_ids as $source_id ) {
			$this->suppressed_handles[] = 'shelfgrid-bc-post-' . (int) $source_id;
		}
		$this->suppressed_handles = array_values( array_unique( $this->suppressed_handles ) );

		wp_enqueue_style( 'shelfgrid-page-css-' . $page_id, $asset['url'], [], $asset['version'] );

		// The block settings go in a second file. Its handle starts with shelfgrid-bc-post-,
		// so Plugin::post_css_last() prints it after every block stylesheet, like the
		// per-post files it replaces.
		wp_enqueue_style( 'shelfgrid-bc-post-page-' . $page_id, $asset['blocks_url'], [ 'shelfgrid-page-css-' . $page_id ], $asset['version'] );
	}

	/** Hide a merged source stylesheet, including ones queued while a template renders. */
	public function suppress_source_style_tags( $html, $handle ) {
		return in_array( $handle, $this->suppressed_handles, true ) ? '' : $html;
	}

	/**
	 * Compile source posts into page-{id}.css and page-{id}-blocks.css.
	 *
	 * @return array|null Asset data, or null when nothing could be written.
	 */
	private function compile( $page_id, array $source_ids, $force ) {
		$source_ids = array_values( array_unique( array_filter( array_map( 'absint', $source_ids ) ) ) );
		if ( ! $source_ids ) {
			return null;
		}

		$handles     = $this->collect_style_handles( $source_ids );
		$signature   = $this->get_signature( $source_ids, $handles );
		$path        = self::asset_path( $page_id );
		$blocks_path = self::asset_path( $page_id, 'blocks' );
		$asset       = [
			'url'        => self::asset_url( $page_id ),
			'blocks_url' => self::asset_url( $page_id, 'blocks' ),
			'version'    => substr( $signature, 0, 12 ),
			'handles'    => $handles,
		];

		if ( ! $force && file_exists( $path ) && file_exists( $blocks_path ) && get_post_meta( $page_id, self::META_SIGNATURE, true ) === $signature ) {
			return $asset;
		}

		$css = $this->build_css( $source_ids, $handles );
		if ( '' === $css['static'] . $css['blocks'] || ! $this->write_file( $path, $css['static'] ) || ! $this->write_file( $blocks_path, $css['blocks'] ) ) {
			return null;
		}

		update_post_meta( $page_id, self::META_SIGNATURE, $signature );
		update_post_meta( $page_id, self::META_SOURCES, $source_ids );

		return $asset;
	}

	/** The viewed post plus the Theme Builder templates shown with it. */
	private function get_document_source_ids( $page_id ) {
		$ids   = [ (int) $page_id ];
		$class = '\\SHELFGRID\\Theme_Builder\\Theme_Builder';
		if ( class_exists( $class ) ) {
			$builder   = $class::instance();
			$locations = [ 'header', 'footer' ];
			$body      = $builder->body_location();
			if ( $body ) {
				$locations[] = $body;
			}
			foreach ( $locations as $location ) {
				$template_id = (int) $builder->get_template_id( $location );
				if ( $template_id ) {
					$ids[] = $template_id;
				}
			}
		}
		return array_values( array_unique( $ids ) );
	}

	private function sources_use_blocks( array $source_ids ) {
		foreach ( $source_ids as $source_id ) {
			if ( $this->post_uses_blocks( $source_id ) ) {
				return true;
			}
		}
		return false;
	}

	private function post_uses_blocks( $post_id ) {
		return Controls_Plugin::instance()->post_has_blocks( $post_id );
	}

	/** A unique, dependency-ordered list of local stylesheet handles these posts use. */
	private function collect_style_handles( array $source_ids ) {
		$handles = [];
		$seen    = [];
		foreach ( $source_ids as $source_id ) {
			$this->collect_handles_from_blocks( parse_blocks( (string) get_post_field( 'post_content', $source_id ) ), $handles, $seen );
		}

		$ordered = [];
		$visited = [];
		foreach ( array_keys( $handles ) as $handle ) {
			$this->add_style_with_dependencies( $handle, $ordered, $visited );
		}
		return $ordered;
	}

	private function collect_handles_from_blocks( array $blocks, array &$handles, array &$seen_patterns ) {
		$controls = Controls_Plugin::instance();
		foreach ( $blocks as $parsed ) {
			$name = isset( $parsed['blockName'] ) ? (string) $parsed['blockName'] : '';
			if ( 'core/block' === $name && ! empty( $parsed['attrs']['ref'] ) ) {
				$ref = absint( $parsed['attrs']['ref'] );
				if ( $ref && empty( $seen_patterns[ $ref ] ) ) {
					$seen_patterns[ $ref ] = true;
					$this->collect_handles_from_blocks( parse_blocks( (string) get_post_field( 'post_content', $ref ) ), $handles, $seen_patterns );
				}
			}
			$block = $name ? $controls->get_block( $name ) : null;
			if ( $block ) {
				// The same list register_block_type() gets as style_handles.
				foreach ( array_merge( [ 'shelfgrid-bc-frontend' ], (array) $block->get_style_handles() ) as $handle ) {
					$handles[ $handle ] = true;
				}
			}
			if ( ! empty( $parsed['innerBlocks'] ) ) {
				$this->collect_handles_from_blocks( $parsed['innerBlocks'], $handles, $seen_patterns );
			}
		}
	}

	private function add_style_with_dependencies( $handle, array &$ordered, array &$visited ) {
		if ( isset( $visited[ $handle ] ) ) {
			return;
		}
		$visited[ $handle ] = true;
		$styles             = wp_styles();
		if ( empty( $styles->registered[ $handle ] ) ) {
			return;
		}
		$style = $styles->registered[ $handle ];
		foreach ( (array) $style->deps as $dependency ) {
			$this->add_style_with_dependencies( $dependency, $ordered, $visited );
		}
		// Only plain local stylesheets: one with inline CSS or a media query keeps its own tag.
		if ( $style->src && $this->stylesheet_path_from_url( (string) $style->src ) && empty( $style->extra['after'] ) && in_array( (string) $style->args, [ '', 'all' ], true ) ) {
			$ordered[] = $handle;
		}
	}

	private function build_css( array $source_ids, array $handles ) {
		$imports = '';
		$dynamic = '';
		$static  = '';
		$styles  = wp_styles();

		foreach ( $source_ids as $source_id ) {
			$generated = $this->absolutize_font_urls( CSS_Generator::generate_post( $source_id ) );
			$imports  .= $this->extract_imports( $generated );
			$dynamic  .= $generated;
		}

		foreach ( $handles as $handle ) {
			$registered = $styles->registered[ $handle ];
			$file       = $this->stylesheet_path_from_url( (string) $registered->src );
			if ( ! $file || ! is_readable( $file ) ) {
				continue;
			}
			$contents = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( false !== $contents ) {
				$static .= $this->absolutize_relative_urls( $contents, (string) $registered->src ) . "\n";
			}
		}

		// Two files: the stylesheets (with any @import, which must lead a file) and the
		// block settings, printed after the block stylesheets so they still win.
		return [
			'static' => $this->minify( $imports . $static ),
			'blocks' => $this->minify( $dynamic ),
		];
	}

	/**
	 * Local Google Fonts are written as url(fonts/x.woff2), relative to
	 * uploads/shelfgrid/. This file lives in another folder, so point them at
	 * the font folder itself.
	 */
	private function absolutize_font_urls( $css ) {
		if ( ! class_exists( '\\SHELFGRID_BC\\Fonts' ) ) {
			return $css;
		}
		$font_url = trailingslashit( \SHELFGRID_BC\Fonts::local_dir()[1] );
		return preg_replace_callback(
			'/url\(\s*(["\']?)(fonts\/[^"\')]+)\1\s*\)/i',
			function ( $matches ) use ( $font_url ) {
				return 'url("' . esc_url_raw( $font_url . substr( $matches[2], 6 ) ) . '")';
			},
			$css
		);
	}

	/** Pull @import rules out, to lead the file as CSS requires. */
	private function extract_imports( &$css ) {
		preg_match_all( '/@import\s+(?:url\()?[^;]+;/i', $css, $matches );
		$css = preg_replace( '/@import\s+(?:url\()?[^;]+;/i', '', $css );
		return implode( '', $matches[0] );
	}

	private function stylesheet_path_from_url( $url ) {
		$url     = (string) strtok( $url, '?' );
		$content = content_url();
		$plugins = plugins_url();
		if ( 0 === strpos( $url, $plugins ) ) {
			return WP_PLUGIN_DIR . substr( $url, strlen( $plugins ) );
		}
		if ( 0 === strpos( $url, $content ) ) {
			return WP_CONTENT_DIR . substr( $url, strlen( $content ) );
		}
		return '';
	}

	private function absolutize_relative_urls( $css, $stylesheet_url ) {
		$base = trailingslashit( dirname( (string) strtok( $stylesheet_url, '?' ) ) );
		return preg_replace_callback(
			'/url\(\s*(["\']?)([^"\')]+)\1\s*\)/i',
			function ( $matches ) use ( $base ) {
				$value = trim( $matches[2] );
				if ( '' === $value || '#' === $value[0] || '/' === $value[0] || 0 === strpos( $value, 'data:' ) || preg_match( '#^[a-z][a-z0-9+.-]*:#i', $value ) ) {
					return $matches[0];
				}
				return 'url("' . esc_url_raw( $base . $value ) . '")';
			},
			$css
		);
	}

	/** Conservative minification: no syntax rewriting and no calc() breakage. */
	private function minify( $css ) {
		$css = preg_replace( '#/\*(?!\!)[\s\S]*?\*/#', '', $css );
		$css = preg_replace( '/[\r\n\t ]+/', ' ', $css );
		$css = preg_replace( '/\s*([{};,>])\s*/', '$1', $css );
		// After a colon only: a space before one is a descendant combinator in a
		// selector (".a :where(.b)", ".a ::before") and must stay.
		$css = preg_replace( '/:\s+/', ':', $css );
		return trim( $css );
	}

	private function get_signature( array $source_ids, array $handles ) {
		$parts = [ SHELFGRID_PCC_VERSION, SHELFGRID_VERSION, SHELFGRID_BC_VERSION ];
		foreach ( $source_ids as $source_id ) {
			$parts[] = $source_id . ':' . get_post_field( 'post_modified_gmt', $source_id );
			// post-{id}.css changes without the post changing (a regenerate after a block update).
			$css_file = CSS_Generator::get_post_css_path( (int) $source_id );
			$parts[]  = 'css:' . ( file_exists( $css_file ) ? filemtime( $css_file ) : '' );
		}
		$styles = wp_styles();
		foreach ( $handles as $handle ) {
			$file    = $this->stylesheet_path_from_url( (string) $styles->registered[ $handle ]->src );
			$parts[] = $handle . ':' . ( $file && file_exists( $file ) ? filemtime( $file ) : '' );
		}
		return md5( implode( '|', $parts ) );
	}

	/**
	 * @param int    $page_id Page id.
	 * @param string $part    '' for the stylesheets file, 'blocks' for the block settings file.
	 * @return string
	 */
	private static function asset_path( $page_id, $part = '' ) {
		return self::dir() . '/page-' . absint( $page_id ) . ( '' === $part ? '' : '-' . $part ) . '.css';
	}

	/**
	 * @param int    $page_id Page id.
	 * @param string $part    '' for the stylesheets file, 'blocks' for the block settings file.
	 * @return string
	 */
	private static function asset_url( $page_id, $part = '' ) {
		$uploads = wp_upload_dir();
		return trailingslashit( set_url_scheme( $uploads['baseurl'] ) ) . self::DIR . '/page-' . absint( $page_id ) . ( '' === $part ? '' : '-' . $part ) . '.css';
	}

	private function write_file( $path, $contents ) {
		$dir = dirname( $path );
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return false;
		}
		if ( ! file_exists( $dir . '/index.php' ) ) {
			@file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore
		}
		return false !== @file_put_contents( $path, $contents, LOCK_EX ); // phpcs:ignore
	}

	/** @param int $post_id Post id. */
	public function delete_asset( $post_id ) {
		foreach ( [ self::asset_path( $post_id ), self::asset_path( $post_id, 'blocks' ) ] as $path ) {
			if ( file_exists( $path ) ) {
				@unlink( $path ); // phpcs:ignore
			}
		}
		delete_post_meta( $post_id, self::META_SIGNATURE );
		delete_post_meta( $post_id, self::META_SOURCES );
	}

	/* ------------------------------------------------------------------ */
	/* Cache (Global Kit → Performance)                                    */
	/* ------------------------------------------------------------------ */

	/** @return string This site's folder of merged files. */
	public static function dir() {
		$uploads = wp_upload_dir();
		return trailingslashit( $uploads['basedir'] ) . self::DIR;
	}

	/** @return array{files:int,pages:int,bytes:int} The merged files on disk. */
	public static function stats() {
		$files = glob( self::dir() . '/page-*.css' ) ?: [];
		return [
			'files' => count( $files ),
			'pages' => count( preg_grep( '/page-\d+\.css$/', $files ) ),
			'bytes' => (int) array_sum( array_map( 'filesize', $files ) ),
		];
	}

	/**
	 * Delete every merged file and the signatures pointing at them. Works
	 * without an instance, so the cache can be cleared while the compiler is
	 * off. Each page builds again on its next visit.
	 */
	public static function clear_all() {
		foreach ( glob( self::dir() . '/page-*.css' ) ?: [] as $path ) {
			@unlink( $path ); // phpcs:ignore
		}
		delete_post_meta_by_key( self::META_SIGNATURE );
		delete_post_meta_by_key( self::META_SOURCES );
	}

	/**
	 * Clear the cache, then build again every page that had merged files, from
	 * the same sources (the page plus the templates it was shown with). Pages
	 * not visited yet build on their first visit. Use after a Global Kit or
	 * plugin change, which the signatures do not track.
	 *
	 * @return array{built:int,failed:int}
	 */
	public function rebuild_all() {
		$sources = [];
		foreach ( get_posts(
			[
				'post_type'   => 'any',
				'post_status' => 'publish',
				'numberposts' => -1,
				'fields'      => 'ids',
				'meta_key'    => self::META_SOURCES, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin-side rebuild; ids only.
			]
		) as $id ) {
			$sources[ (int) $id ] = array_values( array_filter( (array) get_post_meta( $id, self::META_SOURCES, true ), fn( $s ) => 'publish' === get_post_status( $s ) ) );
		}
		self::clear_all();

		$built  = 0;
		$failed = 0;
		foreach ( $sources as $id => $src ) {
			if ( $this->compile( $id, $src ?: [ $id ], true ) ) {
				++$built;
			} else {
				++$failed;
			}
		}
		return [
			'built'  => $built,
			'failed' => $failed,
		];
	}
}
