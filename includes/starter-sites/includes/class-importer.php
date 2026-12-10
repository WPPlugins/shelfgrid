<?php
/**
 * Imports a whole ShelfGrid starter store around one chosen home page, in steps, so the
 * screen can show progress and no request runs long. The source's other homes are not
 * part of the package.
 *
 * Stages:
 *   media     images, a few downloads per step. Layout images (pages, templates, panels,
 *             designs, category thumbnails, menu icons) always; product and post photos too
 *             unless the "Download product and post photos" switch is off, when they all
 *             point at one placeholder (assets/placeholder.jpg)
 *   terms     the global product attributes (pa_*), then category, post_tag, product_cat,
 *             product_tag and pa_* terms (reused by slug) with their meta
 *   kit       the Global Kit (shelfgrid_bc_kit) and the swatch types, before any content
 *   shells    the home, the other pages, Theme Builder templates, filter sets, sliders and
 *             the cart / checkout / thank-you / account / quick view designs get their ids
 *             first, so links and blocks can point at them
 *   products  a few products per step: data, prices, stock, terms, attributes, variations,
 *             image, gallery, swatches and reviews (names and ratings, no accounts); then
 *             upsells, cross-sells and grouped children
 *   posts     blog posts
 *   build     menus with their Mega Menu panels, then the content and display conditions of
 *             every page, template, filter set, slider and design; the active designs; the
 *             front page
 *   css       the per-post CSS files (\SHELFGRID_BC\CSS_Generator::write_post_css(), as on
 *             save), a batch per step; then the Product Filters index, the Mega Menu flag,
 *             the merged page CSS and the Kit CSS
 *
 * The job lives in the option shelfgrid_starter_job_{id}, the package (written once) in
 * shelfgrid_starter_pkg_{id}.
 *
 * Ids: everything created carries meta _shelfgrid_starter_from = "<source host>/<site>:<id>",
 * so importing again updates instead of making copies. Maps kept per job: url, att (images),
 * term, post (products, variations, posts, filter sets, sliders, designs), page, tpl, menu,
 * color, typo, link (source URL → URL here). Block attributes that hold ids are remapped
 * through them: ID_ATTRS below, plus every REMOTE_SELECT control of the ShelfGrid blocks on
 * this site (products, product categories, terms, posts, filter sets, sliders, designs,
 * repeater fields included); media objects ({ id, url }) follow their URL; Global Kit
 * references (global:<id>, *_global) follow the Kit map; URLs follow the link map.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Starter_Sites;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Importer {

	const JOB         = 'shelfgrid_starter_job_';
	const PKG         = 'shelfgrid_starter_pkg_';
	const FROM        = '_shelfgrid_starter_from';
	const SRC         = '_shelfgrid_starter_src';
	const PLACEHOLDER = '_shelfgrid_starter_placeholder';
	const KIT_OWNER   = 'shelfgrid_starter_kit_owner';
	const SITES       = 'shelfgrid_starter_sites';

	const MEDIA_PER_STEP    = 6;
	const PRODUCTS_PER_STEP = 8;
	const POSTS_PER_STEP    = 15;
	const CSS_PER_STEP      = 25;

	const STAGES = [
		'media',
		'terms',
		'kit',
		'shells',
		'products',
		'posts',
		'build',
		'css',
		'done',
	];

	/** Option holding the active design(s) of each role. */
	const DESIGN_OPTIONS = [
		'cart'      => 'shelfgrid_cart_active_design',
		'checkout'  => 'shelfgrid_checkout_active_design',
		'thankyou'  => 'shelfgrid_ty_active_design',
		'account'   => 'shelfgrid_account_designs',
		'quickview' => 'shelfgrid_qv_default_template',
	];

	/**
	 * Block attributes that hold ids, by block ('*' = any block). "list[].field" is a field
	 * of a repeater row. Kinds: term, post, user, menu.
	 */
	const ID_ATTRS = [
		'*'                           => [
			'query_terms'        => 'term',
			'tabs_terms'         => 'term',
			'query_posts'        => 'post',
			'query_exclude'      => 'post',
			'query_authors'      => 'user',
			'quickview_template' => 'post',
		],
		'shelfgrid/menu'              => [
			'menu' => 'menu',
		],
		'shelfgrid/woo-vertical-menu' => [
			'menu' => 'menu',
		],
	];

	/** REMOTE_SELECT endpoints whose values are ids, by kind. */
	const REMOTE_ENDPOINTS = [
		'terms'                      => 'term',
		'shelfgrid-product-cats'     => 'term',
		'posts'                      => 'post',
		'shelfgrid-products'         => 'post',
		'shelfgrid-filters'          => 'post',
		'shelfgrid-sliders'          => 'post',
		'shelfgrid-cart-designs'     => 'post',
		'shelfgrid-checkout-designs' => 'post',
		'shelfgrid-qv-templates'     => 'post',
		'authors'                    => 'user',
	];

	/** Props a variation takes. */
	const VARIATION_PROPS = [
		'status',
		'description',
		'sku',
		'regular_price',
		'sale_price',
		'date_on_sale_from',
		'date_on_sale_to',
		'tax_status',
		'tax_class',
		'manage_stock',
		'stock_quantity',
		'stock_status',
		'backorders',
		'low_stock_amount',
		'weight',
		'length',
		'width',
		'height',
		'menu_order',
		'virtual',
		'downloadable',
	];

	/** @var array */
	private $job;

	/** @var array */
	private $pkg;

	/** @var array|null "<key>" => post id of everything this source already imported here. */
	private $from = null;

	/** @var array Block name => id attribute spec. */
	private $spec = [];

	/* ------------------------------------------------------------------ job */

	/**
	 * Fetches the package and stores a new job.
	 *
	 * @param int   $site Source site.
	 * @param int   $page Home page.
	 * @param array $opts title, front, images.
	 * @return array|\WP_Error Progress.
	 */
	public static function start( $site, $page, array $opts ) {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return new \WP_Error( 'shelfgrid_starter_woo', 'Starter sites are WooCommerce stores. Activate WooCommerce first.' );
		}

		$pkg = Source::export( $site, $page );

		if ( is_wp_error( $pkg ) ) {
			return $pkg;
		}

		if ( empty( $pkg['page']['content'] ) || 'shelfgrid-site' !== ( $pkg['mode'] ?? '' ) ) {
			return new \WP_Error( 'shelfgrid_starter_pkg', 'The starter library sent an unexpected package. Update ShelfGrid Demo Helper on the demo network.' );
		}

		$id                   = strtolower( wp_generate_password( 12, false ) );
		list( $queue, $post ) = self::media_queue( $pkg, ! empty( $opts['images'] ) );

		$job = [
			'id'          => $id,
			'opts'        => $opts,
			'stage'       => 'media',
			'cursor'      => 0,
			'media'       => $queue,
			'post_images' => $post,
			'maps'        => [
				'url'   => [],
				'att'   => [],
				'term'  => [],
				'post'  => [],
				'page'  => [],
				'tpl'   => [],
				'link'  => [],
				'menu'  => [],
				'color' => [],
				'typo'  => [],
			],
			'panels'      => [],
			'css'         => [],
			'log'         => [],
			'issues'      => [],
			'stats'       => [
				'media'        => 0,
				'media_reused' => 0,
				'media_failed' => 0,
				'placeholders' => count( $post ),
				'terms'        => 0,
				'attributes'   => 0,
				'products'     => 0,
				'variations'   => 0,
				'reviews'      => 0,
				'posts'        => 0,
				'pages'        => 0,
				'templates'    => 0,
				'filters'      => 0,
				'sliders'      => 0,
				'designs'      => 0,
				'panels'       => 0,
			],
			'result'      => null,
		];

		self::clean_old_jobs();
		update_option( self::PKG . $id, $pkg, false );
		update_option( self::JOB . $id, self::stamp( $job ), false );

		$msg = sprintf(
			'Package received from %1$s: %2$d products, %3$d pages, %4$d templates, %5$d images to download.',
			$pkg['source']['name'],
			count( (array) $pkg['products'] ),
			1 + count( (array) $pkg['pages'] ),
			count( (array) $pkg['templates'] ),
			count( $queue )
		);

		return self::progress( $job, $pkg, $msg );
	}

	/**
	 * Runs the job's next step.
	 *
	 * @param string $id Job id.
	 * @return array|\WP_Error Progress.
	 */
	public static function step( $id ) {
		$job = get_option( self::JOB . $id );
		$pkg = get_option( self::PKG . $id );

		if ( ! is_array( $job ) || ! is_array( $pkg ) ) {
			return new \WP_Error( 'shelfgrid_starter_job', 'That import is no longer available. Start it again.' );
		}

		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- One import step.
		}

		$self      = new self();
		$self->job = $job;
		$self->pkg = $pkg;

		kses_remove_filters();
		// Demo posts are not news: no pingbacks and no enclosure checks.
		remove_action( 'publish_post', '_publish_post_hook', 5 );

		try {
			$self->register_attribute_taxonomies();
			$msg = $self->run_stage();
		} catch ( \Throwable $e ) {
			$msg = new \WP_Error( 'shelfgrid_starter_step', 'The import stopped: ' . $e->getMessage() );
		}

		add_action( 'publish_post', '_publish_post_hook', 5, 1 );
		kses_init_filters();

		if ( is_wp_error( $msg ) ) {
			return $msg;
		}

		if ( 'done' === $self->job['stage'] ) {
			delete_option( self::JOB . $id );
			delete_option( self::PKG . $id );
		} else {
			update_option( self::JOB . $id, self::stamp( $self->job ), false );
		}

		return self::progress( $self->job, $self->pkg, $msg );
	}

	/**
	 * @param array $job Job.
	 * @return array The job with the time of its last write.
	 */
	private static function stamp( array $job ) {
		$job['time'] = time();
		return $job;
	}

	/**
	 * @param array  $job Job.
	 * @param array  $pkg Package.
	 * @param string $msg Message of the step.
	 * @return array What the screen shows.
	 */
	private static function progress( array $job, array $pkg, $msg ) {
		$units = [
			'media'    => max( 1, count( $job['media'] ) ),
			'terms'    => 1,
			'kit'      => 1,
			'shells'   => 1,
			'products' => max( 1, (int) ceil( count( (array) $pkg['products'] ) / 2 ) ),
			'posts'    => 1,
			'build'    => 3,
			'css'      => max( 2, (int) ceil( max( count( $job['css'] ), 1 + count( (array) $pkg['pages'] ) + count( (array) $pkg['templates'] ) + count( (array) $pkg['filters'] ) + count( (array) $pkg['sliders'] ) + count( (array) ( $pkg['designs']['posts'] ?? [] ) ) ) / 5 ) ),
		];
		$total = array_sum( $units );
		$now   = array_search( $job['stage'], self::STAGES, true );
		$done  = 0;

		foreach ( $units as $stage => $n ) {
			$i = array_search( $stage, self::STAGES, true );
			if ( $now > $i ) {
				$done += $n;
			} elseif ( $now === $i ) {
				$all   = 'media' === $stage ? count( $job['media'] ) : ( 'products' === $stage ? count( (array) $pkg['products'] ) : count( $job['css'] ) );
				$done += $all ? (int) floor( $n * min( 1, $job['cursor'] / $all ) ) : 0;
			}
		}

		return [
			'job'     => $job['id'],
			'stage'   => $job['stage'],
			'percent' => 'done' === $job['stage'] ? 100 : (int) floor( 100 * $done / $total ),
			'message' => $msg,
			'done'    => 'done' === $job['stage'],
			'result'  => $job['result'],
			'stats'   => $job['stats'],
		];
	}

	/**
	 * Drops jobs untouched for a day.
	 */
	private static function clean_old_jobs() {
		global $wpdb;

		$names = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own options by prefix.
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( self::JOB ) . '%'
			)
		);

		foreach ( $names as $name ) {
			$job = get_option( $name );
			if ( ! is_array( $job ) || time() - (int) ( $job['time'] ?? 0 ) > DAY_IN_SECONDS ) {
				delete_option( $name );
				delete_option( self::PKG . substr( $name, strlen( self::JOB ) ) );
			}
		}
	}

	/**
	 * Splits the package's images into the download queue and the ones the placeholder
	 * stands in for. A queue row: [ src, urls written in content that resolve to it, alt,
	 * title, caption ].
	 *
	 * @param array $pkg    Package.
	 * @param bool  $photos Download product and post photos too.
	 * @return array [ queue, placeholder URLs ]
	 */
	private static function media_queue( array $pkg, $photos ) {
		$by = [];

		foreach ( (array) $pkg['media'] as $url => $m ) {
			$src = (string) ( $m['src'] ?? $url );

			if ( ! isset( $by[ $src ] ) ) {
				$by[ $src ] = [
					'src'     => $src,
					'urls'    => [],
					'alt'     => (string) ( $m['alt'] ?? '' ),
					'title'   => (string) ( $m['title'] ?? '' ),
					'caption' => (string) ( $m['caption'] ?? '' ),
					'layout'  => false,
				];
			}

			$by[ $src ]['urls'][] = $url;
			$by[ $src ]['layout'] = $by[ $src ]['layout'] || 'layout' === ( $m['kind'] ?? 'layout' );
		}

		$queue = [];
		$post  = [];

		foreach ( $by as $row ) {
			if ( $row['layout'] || $photos ) {
				unset( $row['layout'] );
				$queue[] = $row;
			} else {
				$post = array_merge( $post, $row['urls'], [ $row['src'] ] );
			}
		}

		return [ $queue, array_values( array_unique( $post ) ) ];
	}

	/**
	 * @return string "<host>/<site>" of the source site.
	 */
	private function site_key() {
		return $this->pkg['source']['host'] . '/' . $this->pkg['source']['site'];
	}

	/**
	 * @param int $id Source id.
	 * @return string The FROM value of a source item.
	 */
	private function key( $id ) {
		return $this->site_key() . ':' . (int) $id;
	}

	/**
	 * The post this source item was imported as, 0 when none (or it was deleted).
	 *
	 * @param string $type Post type.
	 * @param int    $id   Source id.
	 * @return int
	 */
	private function find_post( $type, $id ) {
		global $wpdb;

		if ( null === $this->from ) {
			$this->from = [];
			$rows       = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One lookup per step instead of one meta query per item.
				$wpdb->prepare(
					"SELECT pm.meta_value, pm.post_id FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND pm.meta_value LIKE %s AND p.post_status <> 'trash'",
					self::FROM,
					$wpdb->esc_like( $this->site_key() . ':' ) . '%'
				)
			);
			foreach ( (array) $rows as $row ) {
				$this->from[ $row->meta_value ] = (int) $row->post_id;
			}
		}

		$nid = $this->from[ $this->key( $id ) ] ?? 0;

		return $nid && get_post_type( $nid ) === $type ? $nid : 0;
	}

	/**
	 * Remembers that a post here is the copy of a source item.
	 *
	 * @param int $nid       Post here.
	 * @param int $source_id Source id.
	 */
	private function mark( $nid, $source_id ) {
		update_post_meta( $nid, self::FROM, $this->key( $source_id ) );
		if ( null !== $this->from ) {
			$this->from[ $this->key( $source_id ) ] = (int) $nid;
		}
	}

	/**
	 * Creates or updates the post a source item maps to.
	 *
	 * @param string $type      Post type.
	 * @param int    $source_id Source id.
	 * @param array  $args      wp_insert_post() arguments (unslashed).
	 * @return int Post id, 0 on failure (logged).
	 */
	private function upsert( $type, $source_id, array $args ) {
		$nid               = $this->find_post( $type, $source_id );
		$args['post_type'] = $type;

		if ( $nid ) {
			$args['ID'] = $nid;
		}

		$res = wp_insert_post( wp_slash( $args ), true );

		if ( is_wp_error( $res ) ) {
			$this->job['log'][] = 'Not imported: ' . ( $args['post_title'] ?? $type ) . ' (' . $res->get_error_message() . ')';
			return 0;
		}

		$this->mark( (int) $res, $source_id );

		return (int) $res;
	}

	/* ------------------------------------------------------------------ stages */

	/**
	 * @return string|\WP_Error Message of the step.
	 */
	private function run_stage() {
		switch ( $this->job['stage'] ) {
			case 'media':
				return $this->stage_media();
			case 'terms':
				return $this->stage_terms();
			case 'kit':
				return $this->stage_kit();
			case 'shells':
				return $this->stage_shells();
			case 'products':
				return $this->stage_products();
			case 'posts':
				return $this->stage_posts();
			case 'build':
				return $this->stage_build();
			case 'css':
				return $this->stage_css();
		}

		return 'Done.';
	}

	/**
	 * @param string $stage Next stage.
	 */
	private function next( $stage ) {
		$this->job['stage']  = $stage;
		$this->job['cursor'] = 0;
	}

	/**
	 * Downloads a few images.
	 *
	 * @return string
	 */
	private function stage_media() {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$list  = $this->job['media'];
		$start = $this->job['cursor'];

		// Product and post photos that are not downloaded all become the placeholder.
		if ( 0 === $start && $this->job['post_images'] ) {
			$ph = $this->placeholder();
			if ( $ph ) {
				$ph_url = wp_get_attachment_url( $ph );
				foreach ( $this->job['post_images'] as $u ) {
					$this->job['maps']['url'][ $u ] = $ph_url;
					$this->job['maps']['att'][ $u ] = $ph;
				}
			}
		}

		$slice = array_slice( $list, $start, self::MEDIA_PER_STEP );
		foreach ( $slice as $m ) {
			$aid = $this->import_file( $m );
			if ( ! $aid ) {
				continue;
			}
			$new = wp_get_attachment_url( $aid );
			foreach ( array_merge( $m['urls'], [ $m['src'] ] ) as $u ) {
				$this->job['maps']['url'][ $u ] = $new;
				$this->job['maps']['att'][ $u ] = $aid;
			}
		}

		$this->job['cursor'] = $start + count( $slice );
		$msg                 = sprintf( 'Images %d of %d', min( $this->job['cursor'], count( $list ) ), count( $list ) );

		if ( $this->job['cursor'] >= count( $list ) ) {
			$this->next( 'terms' );
		}

		return $msg;
	}

	/**
	 * Downloads one image (or reuses an earlier download of the same file).
	 *
	 * @param array $m Queue row.
	 * @return int Attachment id, 0 on failure (logged).
	 */
	private function import_file( array $m ) {
		$have = get_posts(
			[
				'post_type'        => 'attachment',
				'post_status'      => 'inherit',
				'numberposts'      => 1,
				'fields'           => 'ids',
				'meta_key'         => self::SRC, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One lookup per image.
				'meta_value'       => $m['src'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- One lookup per image.
			]
		);

		if ( $have ) {
			$this->job['stats']['media_reused']++;
			return (int) $have[0];
		}

		$tmp = download_url( $m['src'], 60 );

		if ( is_wp_error( $tmp ) ) {
			$this->job['stats']['media_failed']++;
			$this->job['log'][] = 'Image not downloaded: ' . $m['src'] . ' (' . $tmp->get_error_message() . ')';
			return 0;
		}

		$name = sanitize_file_name( basename( (string) wp_parse_url( $m['src'], PHP_URL_PATH ) ) );
		$data = [
			'post_title'   => '' !== $m['title'] ? $m['title'] : preg_replace( '/\.[^.]+$/', '', $name ),
			'post_excerpt' => $m['caption'],
		];
		$svg  = 'svg' === strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );

		if ( $svg && ! self::safe_svg( $tmp ) ) {
			wp_delete_file( $tmp );
			$this->job['stats']['media_failed']++;
			$this->job['log'][] = 'Image not imported: ' . $name . ' (the SVG holds scripts or event handlers)';
			return 0;
		}

		// WordPress refuses SVG uploads; allow exactly this sideload (logos and shapes are often SVG).
		if ( $svg ) {
			add_filter( 'upload_mimes', [ __CLASS__, 'svg_mime' ] );
			add_filter( 'wp_check_filetype_and_ext', [ __CLASS__, 'svg_filetype' ], 10, 3 );
		}

		$file = [
			'name'     => $name,
			'tmp_name' => $tmp,
		];
		$aid  = media_handle_sideload( $file, 0, null, $data );

		if ( $svg ) {
			remove_filter( 'upload_mimes', [ __CLASS__, 'svg_mime' ] );
			remove_filter( 'wp_check_filetype_and_ext', [ __CLASS__, 'svg_filetype' ], 10 );
		}

		if ( is_wp_error( $aid ) ) {
			wp_delete_file( $tmp );
			$this->job['stats']['media_failed']++;
			$this->job['log'][] = 'Image not imported: ' . $name . ' (' . $aid->get_error_message() . ')';
			return 0;
		}

		update_post_meta( $aid, self::SRC, $m['src'] );
		if ( '' !== $m['alt'] ) {
			update_post_meta( $aid, '_wp_attachment_image_alt', wp_slash( $m['alt'] ) );
		}

		$this->job['stats']['media']++;

		return (int) $aid;
	}

	/**
	 * @param string $file Path.
	 * @return bool An SVG with no scripts, event handlers, javascript: links or embedded HTML.
	 */
	private static function safe_svg( $file ) {
		$s = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local temp file.

		return false !== stripos( $s, '<svg' ) && ! preg_match( '/<\s*(script|foreignObject|iframe|embed|object)\b|\bon[a-z]+\s*=|javascript:|<!ENTITY/i', $s );
	}

	/**
	 * @param array $mimes Allowed types.
	 * @return array
	 */
	public static function svg_mime( $mimes ) {
		$mimes['svg'] = 'image/svg+xml';
		return $mimes;
	}

	/**
	 * @param array  $data     Detected type.
	 * @param string $file     Path.
	 * @param string $filename Name.
	 * @return array
	 */
	public static function svg_filetype( $data, $file, $filename ) {
		if ( 'svg' === strtolower( pathinfo( (string) $filename, PATHINFO_EXTENSION ) ) ) {
			$data = [
				'ext'             => 'svg',
				'type'            => 'image/svg+xml',
				'proper_filename' => false,
			];
		}
		return $data;
	}

	/**
	 * The one placeholder image (assets/placeholder.jpg), added to the Media Library once.
	 *
	 * @return int Attachment id, 0 when it cannot be added.
	 */
	private function placeholder() {
		if ( ! empty( $this->job['maps']['placeholder'] ) && get_post( (int) $this->job['maps']['placeholder'] ) ) {
			return (int) $this->job['maps']['placeholder'];
		}

		$have = get_posts(
			[
				'post_type'        => 'attachment',
				'post_status'      => 'inherit',
				'numberposts'      => 1,
				'fields'           => 'ids',
				'meta_key'         => self::PLACEHOLDER, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One lookup.
				'meta_value'       => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- One lookup.
			]
		);

		if ( $have ) {
			$this->job['maps']['placeholder'] = (int) $have[0];
			return (int) $have[0];
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp = wp_tempnam( 'shelfgrid-starter-placeholder.jpg' );

		if ( ! copy( SHELFGRID_SS_PATH . 'assets/placeholder.jpg', $tmp ) ) {
			$this->job['log'][] = 'The placeholder image could not be copied; products and posts have no image.';
			return 0;
		}

		$file = [
			'name'     => 'product-placeholder.jpg',
			'tmp_name' => $tmp,
		];
		$aid  = media_handle_sideload( $file, 0, null, [ 'post_title' => 'Product placeholder' ] );

		if ( is_wp_error( $aid ) ) {
			wp_delete_file( $tmp );
			$this->job['log'][] = 'The placeholder image could not be added: ' . $aid->get_error_message();
			return 0;
		}

		update_post_meta( $aid, self::PLACEHOLDER, '1' );
		$this->job['maps']['placeholder'] = (int) $aid;

		return (int) $aid;
	}

	/* ------------------------------------------------------------------ terms */

	/**
	 * The package's global attributes: created here when missing, and registered for this
	 * request (WooCommerce registers pa_* taxonomies on init only, from its own table).
	 */
	private function register_attribute_taxonomies() {
		if ( ! function_exists( 'wc_attribute_taxonomy_id_by_name' ) ) {
			return;
		}

		foreach ( (array) ( $this->pkg['attributes'] ?? [] ) as $a ) {
			$tax = (string) $a['taxonomy'];

			if ( 'terms' === $this->job['stage'] && ! wc_attribute_taxonomy_id_by_name( $tax ) ) {
				$types = function_exists( 'wc_get_attribute_types' ) ? array_keys( wc_get_attribute_types() ) : [ 'select' ];
				$res   = wc_create_attribute(
					[
						'name'         => (string) $a['label'],
						'slug'         => (string) $a['name'],
						'type'         => in_array( $a['type'], $types, true ) ? $a['type'] : 'select',
						'order_by'     => in_array( $a['orderby'], [ 'menu_order', 'name', 'name_num', 'id' ], true ) ? $a['orderby'] : 'menu_order',
						'has_archives' => ! empty( $a['public'] ),
					]
				);
				if ( is_wp_error( $res ) ) {
					$this->job['log'][] = 'Attribute not created: ' . $a['label'] . ' (' . $res->get_error_message() . ')';
					continue;
				}
				$this->job['stats']['attributes']++;
			}

			if ( ! taxonomy_exists( $tax ) && wc_attribute_taxonomy_id_by_name( $tax ) ) {
				register_taxonomy(
					$tax,
					[ 'product' ],
					[
						'hierarchical' => false,
						'public'       => false,
						'rewrite'      => false,
					]
				);
			}
		}
	}

	/**
	 * Terms: reused by slug, created when missing (parents first), with their meta.
	 *
	 * @return string
	 */
	private function stage_terms() {
		foreach ( (array) $this->pkg['terms'] as $t ) {
			$tax = (string) $t['taxonomy'];

			if ( ! taxonomy_exists( $tax ) ) {
				continue;
			}

			$have = get_term_by( 'slug', $t['slug'], $tax );
			$new  = false;

			if ( ! $have ) {
				$parent = $t['parent'] ? (int) ( $this->job['maps']['term'][ $t['parent'] ] ?? 0 ) : 0;
				$args   = [
					'slug'        => $t['slug'],
					'description' => (string) $t['description'],
					'parent'      => $parent,
				];
				$res    = wp_insert_term( wp_slash( $t['name'] ), $tax, wp_slash( $args ) );

				if ( is_wp_error( $res ) ) {
					$this->job['log'][] = 'Term not created: ' . $t['slug'] . ' (' . $res->get_error_message() . ')';
					continue;
				}

				$have = get_term( $res['term_id'], $tax );
				update_term_meta( $have->term_id, self::FROM, $this->key( $t['id'] ) );
				$this->job['stats']['terms']++;
				$new = true;
			}

			if ( ! $have || is_wp_error( $have ) ) {
				continue;
			}

			$this->job['maps']['term'][ $t['id'] ] = (int) $have->term_id;

			// Meta: always on terms this import made, only where missing on the site's own terms.
			$own = $new || get_term_meta( $have->term_id, self::FROM, true );
			foreach ( (array) ( $t['meta'] ?? [] ) as $key => $value ) {
				if ( $own || ! metadata_exists( 'term', $have->term_id, $key ) ) {
					update_term_meta( $have->term_id, $key, wp_slash( $value ) );
				}
			}
			$thumb = (string) ( $t['thumb'] ?? '' );
			if ( '' !== $thumb && ( $own || ! get_term_meta( $have->term_id, 'thumbnail_id', true ) ) ) {
				$aid = $this->att( $thumb );
				if ( $aid ) {
					update_term_meta( $have->term_id, 'thumbnail_id', $aid );
				}
			}

			$link = 0 === strpos( $tax, 'pa_' ) ? '' : get_term_link( $have );
			if ( $link && ! is_wp_error( $link ) && ! empty( $t['url'] ) ) {
				$this->job['maps']['link'][ $t['url'] ] = $link;
			}
		}

		$this->next( 'kit' );

		return 'Categories, tags and attributes ready (' . count( $this->job['maps']['term'] ) . ').';
	}

	/**
	 * The source's whole Global Kit. The first site imported here (or the same site again)
	 * owns this site's Kit: its presets keep their ids and replace same-id presets, and its
	 * settings (container width / padding, fluid range, spacing) become this site's. A later,
	 * different site adds its presets alongside: same id and same value is shared, a clash is
	 * imported as "<site>-<id>", and its container width / padding are pinned on its
	 * containers instead of changing the site's.
	 *
	 * @return string|\WP_Error
	 */
	private function stage_kit() {
		if ( ! class_exists( '\SHELFGRID_BC\Kit' ) ) {
			return new \WP_Error( 'shelfgrid_starter_kit', 'The ShelfGrid block framework is not loaded.' );
		}

		$kit_api = \SHELFGRID_BC\Kit::instance();
		$kit     = $kit_api->get();
		$owner   = (string) get_option( self::KIT_OWNER, '' );
		$own     = '' === $owner || $owner === $this->site_key();
		$pfx     = sanitize_key( $this->pkg['source']['slug'] ?: 'demo' );
		$stats   = [
			'added'    => 0,
			'replaced' => 0,
			'shared'   => 0,
			'renamed'  => 0,
			'dropped'  => 0,
		];

		$hex = function ( $c ) {
			$c = strtolower( trim( (string) $c ) );
			if ( preg_match( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $c, $m ) ) {
				$c = '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
			}
			return 9 === strlen( $c ) && 'ff' === substr( $c, -2 ) ? substr( $c, 0, 7 ) : $c;
		};

		$same_typo = function ( $a, $b ) {
			$keys = [
				'font_family',
				'font_weight',
				'text_transform',
				'font_style',
				'text_decoration',
				'size_max',
				'size_min',
				'line_height',
				'line_height_min',
				'letter_spacing',
			];
			foreach ( $keys as $k ) {
				if ( wp_json_encode( $a[ $k ] ?? '' ) !== wp_json_encode( $b[ $k ] ?? '' ) ) {
					return false;
				}
			}
			return true;
		};

		foreach ( [ 'colors' => 'color', 'typography' => 'typo' ] as $group => $map ) {
			$index = [];
			foreach ( (array) $kit[ $group ] as $i => $row ) {
				$index[ $row['id'] ] = $i;
			}

			foreach ( (array) $this->pkg['kit'][ $group ] as $row ) {
				$id = (string) $row['id'];

				if ( ! isset( $index[ $id ] ) ) {
					$kit[ $group ][]                  = $row;
					$index[ $id ]                     = count( $kit[ $group ] ) - 1;
					$this->job['maps'][ $map ][ $id ] = $id;
					$stats['added']++;
					continue;
				}

				$cur  = $kit[ $group ][ $index[ $id ] ];
				$same = 'colors' === $group ? $hex( $cur['color'] ) === $hex( $row['color'] ) : $same_typo( $cur, $row );

				if ( $same ) {
					$this->job['maps'][ $map ][ $id ] = $id;
					$stats['shared']++;
				} elseif ( $own ) {
					$kit[ $group ][ $index[ $id ] ]   = $row;
					$this->job['maps'][ $map ][ $id ] = $id;
					$stats['replaced']++;
				} else {
					$nid = $pfx . '-' . $id;
					$row = array_merge(
						$row,
						[
							'id'    => $nid,
							'title' => $this->pkg['source']['name'] . ' – ' . ( $row['title'] ?: $id ),
						]
					);
					if ( isset( $index[ $nid ] ) ) {
						$kit[ $group ][ $index[ $nid ] ] = $row;
					} else {
						$kit[ $group ][] = $row;
						$index[ $nid ]   = count( $kit[ $group ] ) - 1;
					}
					$this->job['maps'][ $map ][ $id ] = $nid;
					$stats['renamed']++;
				}
			}
		}

		if ( $own ) {
			// ShelfGrid's untouched starter presets the design does not have: dropped, or their
			// fonts are loaded on every page for nothing.
			$defaults = \SHELFGRID_BC\Kit::get_defaults();
			foreach ( [ 'colors', 'typography' ] as $group ) {
				$in_pkg        = array_flip( array_map( 'strval', array_column( (array) $this->pkg['kit'][ $group ], 'id' ) ) );
				$def           = array_column( (array) $defaults[ $group ], null, 'id' );
				$kit[ $group ] = array_values(
					array_filter(
						(array) $kit[ $group ],
						function ( $row ) use ( $in_pkg, $def, $group, $hex, $same_typo, &$stats ) {
							$id = (string) $row['id'];
							if ( isset( $in_pkg[ $id ] ) || ! isset( $def[ $id ] ) ) {
								return true;
							}
							$untouched = 'colors' === $group ? $hex( $row['color'] ) === $hex( $def[ $id ]['color'] ) : $same_typo( $row, $def[ $id ] );
							if ( $untouched ) {
								$stats['dropped']++;
							}
							return ! $untouched;
						}
					)
				);
			}

			$src = (array) $this->pkg['kit']['settings'];
			unset( $src['color_prefix'], $src['typo_prefix'] ); // CSS variable names stay this site's.
			$kit['settings'] = array_merge( (array) ( $kit['settings'] ?? [] ), $src );
			update_option( self::KIT_OWNER, $this->site_key(), false );
		}

		$kit_api->save( $kit );

		$set                            = (array) ( $kit_api->get()['settings'] ?? [] );
		$this->job['maps']['container'] = [
			'width' => is_numeric( $set['container_width'] ?? null ) ? 0 + $set['container_width'] : 1140,
			'pad'   => is_numeric( $set['container_padding'] ?? null ) ? 0 + $set['container_padding'] : 10,
		];

		// Swatch types of the attributes (pa_color => color…): added, the site's own kept.
		$types = $this->pkg['options']['shelfgrid_swatch_types'] ?? null;
		if ( is_array( $types ) && $types ) {
			update_option( 'shelfgrid_swatch_types', array_merge( $types, (array) get_option( 'shelfgrid_swatch_types', [] ) ) );
		}

		$this->next( 'shells' );

		return sprintf(
			'Global Kit %1$s: %2$d presets added, %3$d replaced, %4$d shared, %5$d renamed, %6$d unused defaults removed.',
			$own ? 'imported' : 'merged',
			$stats['added'],
			$stats['replaced'],
			$stats['shared'],
			$stats['renamed'],
			$stats['dropped']
		);
	}

	/* ------------------------------------------------------------------ shells */

	/**
	 * Ids first: the home, the other pages, templates, filter sets, sliders and designs.
	 * Links to the source's system pages go to this site's pages of the same role.
	 *
	 * @return string|\WP_Error
	 */
	private function stage_shells() {
		$pkg   = $this->pkg;
		$title = $this->home_title();

		foreach ( (array) ( $pkg['system'] ?? [] ) as $role => $row ) {
			$this->job['maps']['link'][ $row['url'] ] = $this->system_url( $role );
		}

		$rows = array_merge( [ array_merge( $pkg['page'], [ 'title' => $title ] ) ], (array) $pkg['pages'] );

		foreach ( $rows as $p ) {
			$is_home = $p['id'] === $pkg['page']['id'];
			$nid     = $this->find_post( 'page', $p['id'] );

			if ( ! $nid ) {
				$nid = $this->upsert(
					'page',
					$p['id'],
					[
						'post_status'  => 'publish',
						'post_title'   => $p['title'],
						'post_name'    => $is_home ? sanitize_title( $title ) : $p['slug'],
						'post_content' => '',
						'menu_order'   => (int) ( $p['order'] ?? 0 ),
					]
				);
			}

			if ( ! $nid ) {
				return new \WP_Error( 'shelfgrid_starter_page', 'The page "' . $p['title'] . '" could not be created.' );
			}

			$this->job['maps']['page'][ $p['id'] ]  = $nid;
			$this->job['maps']['link'][ $p['url'] ] = get_permalink( $nid );
		}

		// Parents, now that every page exists.
		foreach ( (array) $pkg['pages'] as $p ) {
			if ( $p['parent'] && isset( $this->job['maps']['page'][ $p['parent'] ] ) ) {
				$args = [
					'ID'          => $this->job['maps']['page'][ $p['id'] ],
					'post_parent' => $this->job['maps']['page'][ $p['parent'] ],
				];
				wp_update_post( $args );
				$this->job['maps']['link'][ $p['url'] ] = get_permalink( $this->job['maps']['page'][ $p['id'] ] );
			}
		}

		foreach ( (array) $pkg['templates'] as $t ) {
			$name = $t['title'];
			if ( $t['home'] && in_array( $t['type'], [ 'header', 'footer' ], true ) && ! $this->is_site_wide( $t ) ) {
				$name = ucfirst( $t['type'] ) . ' – ' . $title;
			}

			$nid = $this->find_post( 'shelfgrid_template', $t['id'] );
			if ( ! $nid ) {
				// Published in build, with its conditions.
				$nid = $this->upsert(
					'shelfgrid_template',
					$t['id'],
					[
						'post_status'  => 'draft',
						'post_title'   => $name,
						'post_content' => '',
					]
				);
			}

			if ( $nid ) {
				$this->job['maps']['tpl'][ $t['id'] ] = $nid;
			}
		}

		$sets = array_merge( (array) $pkg['filters'], (array) $pkg['sliders'], (array) ( $pkg['designs']['posts'] ?? [] ) );

		foreach ( $sets as $f ) {
			if ( ! post_type_exists( $f['type'] ) ) {
				$this->job['log'][] = 'Skipped "' . $f['title'] . '": its ShelfGrid extension (' . $f['type'] . ') is switched off here.';
				continue;
			}

			$nid = $this->find_post( $f['type'], $f['id'] );
			if ( ! $nid ) {
				$nid = $this->upsert(
					$f['type'],
					$f['id'],
					[
						'post_status'  => 'publish',
						'post_title'   => $f['title'],
						'post_name'    => (string) ( $f['slug'] ?? '' ),
						'post_content' => '',
						'menu_order'   => (int) ( $f['order'] ?? 0 ),
					]
				);
			}

			if ( $nid ) {
				$this->job['maps']['post'][ $f['id'] ] = $nid;
			}
		}

		$this->next( 'products' );

		return sprintf(
			'Pages ready (%1$d), %2$d templates, %3$d filter sets, %4$d sliders, %5$d store designs.',
			count( $this->job['maps']['page'] ),
			count( $this->job['maps']['tpl'] ),
			count( (array) $pkg['filters'] ),
			count( (array) $pkg['sliders'] ),
			count( (array) ( $pkg['designs']['posts'] ?? [] ) )
		);
	}

	/**
	 * @return string The imported home's title.
	 */
	private function home_title() {
		if ( '' !== (string) ( $this->job['opts']['title'] ?? '' ) ) {
			return $this->job['opts']['title'];
		}

		return $this->pkg['source']['name'] . ' ' . ( $this->pkg['page']['label'] ?? $this->pkg['page']['title'] );
	}

	/**
	 * @param array $t Template row.
	 * @return bool Whether an include rule covers everything of its kind (no specific items).
	 */
	private function is_site_wide( array $t ) {
		foreach ( (array) $t['conditions'] as $row ) {
			if ( 'include' === $row['type'] && empty( $row['ids'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * This site's page for a system role of the source (shop, cart…), else the home.
	 *
	 * @param string $role "woocommerce:<page>" or "wp:privacy".
	 * @return string
	 */
	private function system_url( $role ) {
		list( $owner, $name ) = array_pad( explode( ':', (string) $role, 2 ), 2, '' );
		$id                   = 0;

		if ( 'woocommerce' === $owner && function_exists( 'wc_get_page_id' ) ) {
			$id = (int) wc_get_page_id( $name );
		} elseif ( 'wp:privacy' === $role ) {
			$id = (int) get_option( 'wp_page_for_privacy_policy' );
		}

		return $id > 0 && get_post( $id ) ? get_permalink( $id ) : home_url( '/' );
	}

	/* ------------------------------------------------------------------ products */

	/**
	 * A few products per step; when all are in, upsells, cross-sells and grouped children.
	 *
	 * @return string
	 */
	private function stage_products() {
		$all   = (array) $this->pkg['products'];
		$start = $this->job['cursor'];
		$slice = array_slice( $all, $start, self::PRODUCTS_PER_STEP );

		foreach ( $slice as $p ) {
			try {
				$this->import_product( $p );
			} catch ( \Throwable $e ) {
				$this->job['log'][] = 'Product not imported: ' . ( $p['props']['name'] ?? $p['id'] ) . ' (' . $e->getMessage() . ')';
			}
		}

		$this->job['cursor'] = $start + count( $slice );
		$msg                 = $all ? sprintf( 'Products %d of %d', min( $this->job['cursor'], count( $all ) ), count( $all ) ) : 'The store has no products.';

		if ( $this->job['cursor'] >= count( $all ) ) {
			$this->link_products( $all );
			$this->next( 'posts' );
		}

		return $msg;
	}

	/**
	 * One product with its variations and reviews.
	 *
	 * @param array $row Package row.
	 */
	private function import_product( array $row ) {
		$type = in_array( $row['type'], [ 'simple', 'variable', 'grouped', 'external' ], true ) ? $row['type'] : 'simple';
		$nid  = $this->find_post( 'product', $row['id'] );

		if ( $nid ) {
			wp_set_object_terms( $nid, $type, 'product_type' ); // A product that changed type keeps its id.
		}

		$product = wc_get_product_object( $type, $nid );
		$props   = (array) $row['props'];
		$sku     = (string) ( $props['sku'] ?? '' );
		unset( $props['total_sales'], $props['sku'] );

		$props['description']       = $this->remap( (string) ( $props['description'] ?? '' ) );
		$props['short_description'] = $this->remap_html( (string) ( $props['short_description'] ?? '' ) );
		$props['status']            = 'publish';

		$errors = $product->set_props( $props );
		if ( is_wp_error( $errors ) ) {
			$this->job['issues'][] = 'Product "' . ( $props['name'] ?? $row['id'] ) . '": ' . $errors->get_error_message();
		}

		$this->set_sku( $product, $sku );
		$product->set_date_created( $row['date'] ?? null );
		$product->set_image_id( $this->att( (string) $row['image'] ) );
		$product->set_gallery_image_ids( array_values( array_filter( array_map( [ $this, 'att' ], (array) $row['gallery'] ) ) ) );
		$product->set_category_ids( $this->map_list( (array) ( $row['terms']['product_cat'] ?? [] ), 'term' ) );
		$product->set_tag_ids( $this->map_list( (array) ( $row['terms']['product_tag'] ?? [] ), 'term' ) );
		$product->set_attributes( $this->product_attributes( (array) $row['attributes'] ) );
		if ( 'variable' === $type ) {
			$product->set_default_attributes( (array) ( $row['defaults'] ?? [] ) );
		}

		// Sales and rating totals go in as props, so WooCommerce's lookup table (which "best
		// selling" and "top rated" queries sort by) has them. Demo products may carry ratings
		// without review comments; with reviews, import_reviews() counts them again.
		$product->set_total_sales( (int) ( $row['props']['total_sales'] ?? 0 ) );
		if ( ! empty( $row['rating'] ) ) {
			$product->set_average_rating( (float) $row['rating']['average'] );
			$product->set_rating_counts( is_array( $row['rating']['counts'] ) ? $row['rating']['counts'] : [] );
			$product->set_review_count( (int) $row['rating']['reviews'] );
		}

		$pid = (int) $product->save();
		if ( ! $pid ) {
			$this->job['log'][] = 'Product not imported: ' . ( $props['name'] ?? $row['id'] );
			return;
		}

		$this->mark( $pid, $row['id'] );
		$this->job['maps']['post'][ $row['id'] ] = $pid;

		foreach ( (array) $row['meta'] as $key => $value ) {
			update_post_meta( $pid, $key, wp_slash( $value ) );
		}

		if ( 'variable' === $type ) {
			foreach ( (array) $row['variations'] as $v ) {
				$this->import_variation( $pid, $v );
			}
			\WC_Product_Variable::sync( $pid );
		}

		$this->import_reviews( $pid, (array) $row['reviews'] );
		wc_delete_product_transients( $pid );

		$this->job['maps']['link'][ $row['url'] ] = get_permalink( $pid );
		$this->job['stats']['products']++;
	}

	/**
	 * A SKU must be unique: one another product here already uses gets the source site's slug.
	 *
	 * @param \WC_Product $product Product.
	 * @param string      $sku     SKU.
	 */
	private function set_sku( \WC_Product $product, $sku ) {
		if ( '' === $sku ) {
			return;
		}

		$taken = (int) wc_get_product_id_by_sku( $sku );
		if ( $taken && $taken !== (int) $product->get_id() ) {
			$sku .= '-' . sanitize_key( $this->pkg['source']['slug'] ?: 'demo' );
		}

		try {
			$product->set_sku( $sku );
		} catch ( \Throwable $e ) {
			$this->job['issues'][] = 'SKU ' . $sku . ' left out: ' . $e->getMessage();
		}
	}

	/**
	 * @param array $rows Package attribute rows.
	 * @return \WC_Product_Attribute[]
	 */
	private function product_attributes( array $rows ) {
		$out = [];

		foreach ( $rows as $i => $a ) {
			$attr = new \WC_Product_Attribute();

			if ( ! empty( $a['taxonomy'] ) ) {
				$tax = (string) $a['name'];
				$aid = function_exists( 'wc_attribute_taxonomy_id_by_name' ) ? (int) wc_attribute_taxonomy_id_by_name( $tax ) : 0;
				if ( ! $aid || ! taxonomy_exists( $tax ) ) {
					$this->job['issues'][] = 'Attribute ' . $tax . ' is missing here; products keep it as a custom attribute.';
					$attr->set_name( wc_attribute_label( $tax ) );
					$attr->set_options( array_map( 'strval', (array) $a['options'] ) );
				} else {
					$ids = [];
					foreach ( (array) $a['options'] as $slug ) {
						$t = get_term_by( 'slug', (string) $slug, $tax );
						if ( $t ) {
							$ids[] = (int) $t->term_id;
						}
					}
					$attr->set_id( $aid );
					$attr->set_name( $tax );
					$attr->set_options( $ids );
				}
			} else {
				$attr->set_name( (string) $a['name'] );
				$attr->set_options( array_map( 'strval', (array) $a['options'] ) );
			}

			$attr->set_position( (int) ( $a['position'] ?? $i ) );
			$attr->set_visible( ! empty( $a['visible'] ) );
			$attr->set_variation( ! empty( $a['variation'] ) );
			$out[] = $attr;
		}

		return $out;
	}

	/**
	 * One variation of a variable product.
	 *
	 * @param int   $parent Product here.
	 * @param array $v      Package row.
	 */
	private function import_variation( $parent, array $v ) {
		$nid       = $this->find_post( 'product_variation', $v['id'] );
		$variation = new \WC_Product_Variation( $nid );
		$props     = array_intersect_key( (array) $v['props'], array_flip( self::VARIATION_PROPS ) );
		$sku       = (string) ( $props['sku'] ?? '' );
		unset( $props['sku'] );

		$variation->set_parent_id( $parent );
		$errors = $variation->set_props( $props );
		if ( is_wp_error( $errors ) ) {
			$this->job['issues'][] = 'Variation of #' . $parent . ': ' . $errors->get_error_message();
		}
		$this->set_sku( $variation, $sku );
		$variation->set_attributes( (array) $v['attributes'] );
		$variation->set_image_id( $this->att( (string) $v['image'] ) );

		$vid = (int) $variation->save();
		if ( ! $vid ) {
			return;
		}

		$this->mark( $vid, $v['id'] );
		$this->job['maps']['post'][ $v['id'] ] = $vid;

		$gallery = array_values( array_filter( array_map( [ $this, 'att' ], (array) ( $v['gallery'] ?? [] ) ) ) );
		if ( $gallery ) {
			update_post_meta( $vid, '_shelfgrid_gallery', implode( ',', $gallery ) );
		}

		$this->job['stats']['variations']++;
	}

	/**
	 * The product's reviews, without accounts (a name and a rating), replacing an earlier
	 * import's; then WooCommerce's rating totals.
	 *
	 * @param int   $product_id Product here.
	 * @param array $reviews    Package rows.
	 */
	private function import_reviews( $product_id, array $reviews ) {
		$old = get_comments(
			[
				'post_id'  => $product_id,
				'type'     => 'review',
				'status'   => 'all',
				'fields'   => 'ids',
				'meta_key' => self::FROM, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One product.
			]
		);

		foreach ( $old as $cid ) {
			wp_delete_comment( (int) $cid, true );
		}

		foreach ( $reviews as $r ) {
			$args = [
				'comment_post_ID'      => $product_id,
				'comment_author'       => $r['author'],
				'comment_author_email' => '',
				'comment_author_url'   => '',
				'comment_content'      => $r['content'],
				'comment_type'         => 'review',
				'comment_approved'     => 1,
				'comment_date'         => $r['date'],
				'comment_date_gmt'     => $r['date_gmt'],
				'user_id'              => 0,
			];
			$cid  = wp_insert_comment( wp_slash( $args ) );

			if ( $cid ) {
				add_comment_meta( $cid, 'rating', max( 1, min( 5, (int) $r['rating'] ) ) );
				add_comment_meta( $cid, 'verified', (int) ( $r['verified'] ?? 0 ) );
				add_comment_meta( $cid, self::FROM, $this->key( $product_id ) );
				$this->job['stats']['reviews']++;
			}
		}

		if ( $reviews && class_exists( '\WC_Comments' ) && method_exists( '\WC_Comments', 'clear_transients' ) ) {
			\WC_Comments::clear_transients( $product_id );
		}
	}

	/**
	 * Upsells, cross-sells and grouped children, once every product has its id here.
	 *
	 * @param array $all Package rows.
	 */
	private function link_products( array $all ) {
		foreach ( $all as $row ) {
			$pid = (int) ( $this->job['maps']['post'][ $row['id'] ] ?? 0 );
			if ( ! $pid || ( ! $row['upsells'] && ! $row['crosssells'] && ! $row['children'] ) ) {
				continue;
			}

			$product = wc_get_product( $pid );
			if ( ! $product ) {
				continue;
			}

			$product->set_upsell_ids( $this->map_list( (array) $row['upsells'], 'post' ) );
			$product->set_cross_sell_ids( $this->map_list( (array) $row['crosssells'], 'post' ) );
			if ( $product->is_type( 'grouped' ) ) {
				$product->set_children( $this->map_list( (array) $row['children'], 'post' ) );
			}
			$product->save();
		}
	}

	/**
	 * @param string $url Source image URL ('' = none).
	 * @return int Its attachment here, 0 when none.
	 */
	private function att( $url ) {
		$url = (string) $url;

		if ( '' === $url ) {
			return 0;
		}

		$orig = preg_replace( '/-(?:\d+x\d+|scaled)(?=\.[a-z0-9]+$)/i', '', $url );

		return (int) ( $this->job['maps']['att'][ $url ] ?? ( $this->job['maps']['att'][ $orig ] ?? 0 ) );
	}

	/* ------------------------------------------------------------------ posts */

	/**
	 * Blog posts, a batch per step; then links between them.
	 *
	 * @return string
	 */
	private function stage_posts() {
		$all   = (array) $this->pkg['posts'];
		$start = $this->job['cursor'];
		$slice = array_slice( $all, $start, self::POSTS_PER_STEP );

		foreach ( $slice as $p ) {
			$this->import_post( $p );
		}

		$this->job['cursor'] = $start + count( $slice );
		$msg                 = $all ? sprintf( 'Posts %d of %d', min( $this->job['cursor'], count( $all ) ), count( $all ) ) : 'The site has no posts.';

		if ( $this->job['cursor'] >= count( $all ) ) {
			foreach ( $all as $p ) {
				$nid = $this->job['maps']['post'][ $p['id'] ] ?? 0;
				if ( $nid && false !== strpos( (string) $p['content'], (string) $this->pkg['source']['home'] ) ) {
					$args = [
						'ID'           => $nid,
						'post_content' => $this->remap( $p['content'] ),
					];
					wp_update_post( wp_slash( $args ) );
				}
			}
			$this->next( 'build' );
		}

		return $msg;
	}

	/**
	 * @param array $p Package row.
	 */
	private function import_post( array $p ) {
		$nid = $this->upsert(
			'post',
			$p['id'],
			[
				'post_status'   => 'publish',
				'post_title'    => $p['title'],
				'post_name'     => $p['slug'],
				'post_excerpt'  => $p['excerpt'],
				'post_content'  => $this->remap( $p['content'] ),
				'post_date'     => $p['date'],
				'post_date_gmt' => $p['date_gmt'],
				'post_author'   => get_current_user_id(),
			]
		);

		if ( ! $nid ) {
			return;
		}

		foreach ( [ 'category', 'post_tag' ] as $tax ) {
			$ids = $this->map_list( (array) ( $p['terms'][ $tax ] ?? [] ), 'term' );
			if ( $ids || 'post_tag' === $tax ) {
				wp_set_object_terms( $nid, $ids, $tax );
			}
		}

		$aid = $this->att( (string) $p['featured'] );
		if ( $aid ) {
			set_post_thumbnail( $nid, $aid );
		}

		if ( ! empty( $p['format'] ) ) {
			set_post_format( $nid, $p['format'] );
		}

		if ( ! empty( $p['sticky'] ) ) {
			stick_post( $nid );
		}

		$this->job['maps']['post'][ $p['id'] ]  = $nid;
		$this->job['maps']['link'][ $p['url'] ] = get_permalink( $nid );
		$this->job['stats']['posts']++;
	}

	/* ------------------------------------------------------------------ build */

	/**
	 * Menus (with Mega Menu panels), then the content and display conditions of every filter
	 * set, slider, design, template and page; the active designs; the front page; the import
	 * registry.
	 *
	 * @return string
	 */
	private function stage_build() {
		$pkg  = $this->pkg;
		$maps = &$this->job['maps'];

		foreach ( (array) $pkg['menus'] as $m ) {
			$maps['menu'][ $m['id'] ] = $this->import_menu( $m );
		}

		// Panels now, as their blocks may show any menu.
		foreach ( $this->job['panels'] as $row ) {
			$args = [
				'ID'           => $row['post'],
				'post_content' => $this->remap( $row['content'] ),
			];
			wp_update_post( wp_slash( $args ) );
			$this->job['css'][] = (int) $row['post'];
			$this->job['stats']['panels']++;
		}

		$sets = [
			'filters' => (array) $pkg['filters'],
			'sliders' => (array) $pkg['sliders'],
			'designs' => (array) ( $pkg['designs']['posts'] ?? [] ),
		];
		foreach ( $sets as $stat => $rows ) {
			foreach ( $rows as $f ) {
				$nid = (int) ( $maps['post'][ $f['id'] ] ?? 0 );
				if ( ! $nid ) {
					continue;
				}
				$args = [
					'ID'           => $nid,
					'post_content' => $this->remap( $f['content'] ),
					'post_status'  => 'designs' === $stat ? ( $f['status'] ?? 'publish' ) : 'publish',
				];
				wp_update_post( wp_slash( $args ) );
				foreach ( (array) ( $f['meta'] ?? [] ) as $key => $value ) {
					update_post_meta( $nid, $key, wp_slash( $value ) );
				}
				$this->job['css'][] = $nid;
				$this->job['stats'][ $stat ]++;
			}
		}

		$this->activate_designs();

		$home = (int) $maps['page'][ $pkg['page']['id'] ];
		$tout = [];

		foreach ( (array) $pkg['templates'] as $t ) {
			$nid = (int) ( $maps['tpl'][ $t['id'] ] ?? 0 );
			if ( ! $nid ) {
				continue;
			}

			$rows = $this->map_conditions( (array) $t['conditions'] );

			// The chosen home's own header / footer: pinned to it.
			if ( ! empty( $t['home'] ) ) {
				$rows[] = [
					'type' => 'include',
					'name' => 'singular:page',
					'ids'  => [ $home ],
				];
			}

			$rows = $this->merge_rows( (array) get_post_meta( $nid, '_shelfgrid_tb_conditions', true ), $rows );
			$has  = array_filter(
				$rows,
				function ( $r ) {
					return 'include' === $r['type'];
				}
			);
			$args = [
				'ID'           => $nid,
				'post_status'  => $has ? 'publish' : 'draft',
				'post_content' => $this->remap( $t['content'] ),
			];

			wp_update_post( wp_slash( $args ) );
			update_post_meta( $nid, '_shelfgrid_tb_type', $t['type'] );
			update_post_meta( $nid, '_shelfgrid_tb_conditions', $rows );

			$tout[]             = $nid;
			$this->job['css'][] = $nid;
			$this->job['stats']['templates']++;
		}

		$full = $this->has_page_template( 'shelfgrid_full_width' );

		foreach ( array_merge( [ $pkg['page'] ], (array) $pkg['pages'] ) as $p ) {
			$nid      = (int) $maps['page'][ $p['id'] ];
			$template = (string) $p['template'];

			// The demos run on a blank theme. On any other theme a page drawn with ShelfGrid
			// blocks gets ShelfGrid's Full Width template (no title, no content box).
			if ( '' === $template && $full && false !== strpos( (string) $p['content'], '<!-- wp:shelfgrid/' ) ) {
				$template = 'shelfgrid_full_width';
			}

			$args = [
				'ID'           => $nid,
				'post_content' => $this->remap( $p['content'] ),
				'post_excerpt' => (string) ( $p['excerpt'] ?? '' ),
			];
			wp_update_post( wp_slash( $args ) );
			update_post_meta( $nid, '_wp_page_template', $template );

			$this->job['css'][] = $nid;
			$this->job['stats']['pages']++;
		}

		if ( ! empty( $this->job['opts']['front'] ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $home );

			$blog = (int) $pkg['source']['posts_page'];
			if ( $blog && isset( $maps['page'][ $blog ] ) ) {
				update_option( 'page_for_posts', (int) $maps['page'][ $blog ] );
			}
		}

		// Products and posts whose content uses ShelfGrid blocks get their CSS too.
		foreach ( $maps['post'] as $nid ) {
			$content = (string) get_post_field( 'post_content', $nid );
			if ( false !== strpos( $content, '<!-- wp:shelfgrid/' ) ) {
				$this->job['css'][] = (int) $nid;
			}
		}
		$this->job['css'] = array_values( array_unique( $this->job['css'] ) );

		$reg                                     = (array) get_option( IMPORTED, [] );
		$reg[ $this->key( $pkg['page']['id'] ) ] = [
			'page'         => $home,
			'title'        => get_the_title( $home ),
			'source_site'  => $pkg['source']['name'],
			'source_title' => $pkg['page']['title'],
			'source_url'   => $pkg['page']['url'],
			'date'         => current_time( 'mysql' ),
		];
		update_option( IMPORTED, $reg, false );

		$sites                      = (array) get_option( self::SITES, [] );
		$sites[ $this->site_key() ] = [
			'name'      => $pkg['source']['name'],
			'home'      => $home,
			'date'      => current_time( 'mysql' ),
			'products'  => count( (array) $pkg['products'] ),
			'pages'     => count( $maps['page'] ),
			'templates' => $tout,
		];
		update_option( self::SITES, $sites, false );

		$this->job['result'] = [
			'page'      => $home,
			'url'       => get_permalink( $home ),
			'edit'      => get_edit_post_link( $home, 'raw' ),
			'pages'     => array_values( $maps['page'] ),
			'templates' => $tout,
			'menus'     => array_values( $maps['menu'] ),
			'log'       => [],
		];

		$this->next( 'css' );

		return 'Imported ' . $pkg['source']['name'] . ' with “' . get_the_title( $home ) . '”.';
	}

	/**
	 * @param string $slug Page template.
	 * @return bool Whether the site offers it (ShelfGrid's page templates module).
	 */
	private function has_page_template( $slug ) {
		$templates = wp_get_theme()->get_page_templates( null, 'page' );

		return isset( $templates[ $slug ] );
	}

	/**
	 * The demo's cart, checkout, thank-you, account and quick view designs become this
	 * site's: when the import sets the front page (the site takes the demo as a whole), or
	 * where the site has none of its own yet.
	 */
	private function activate_designs() {
		$take = ! empty( $this->job['opts']['front'] );

		foreach ( (array) ( $this->pkg['designs']['active'] ?? [] ) as $role => $value ) {
			$option = self::DESIGN_OPTIONS[ $role ] ?? '';
			if ( '' === $option ) {
				continue;
			}

			if ( is_array( $value ) ) {
				$mapped = [];
				foreach ( $value as $slot => $id ) {
					$new = $this->map_one( $id, 'post' );
					if ( $new ) {
						$mapped[ $slot ] = $new;
					}
				}
				$have = (array) get_option( $option, [] );
				// Slots the site has no live design for are always filled.
				foreach ( $mapped as $slot => $new ) {
					if ( $take || empty( $have[ $slot ] ) || ! get_post( (int) $have[ $slot ] ) ) {
						$have[ $slot ] = $new;
					}
				}
				update_option( $option, $have, false );
				continue;
			}

			$new  = $this->map_one( $value, 'post' );
			$have = (int) get_option( $option, 0 );
			if ( $new && ( $take || ! $have || ! get_post( $have ) ) ) {
				update_option( $option, (string) $new );
			}
		}
	}

	/**
	 * The per-post CSS files, as ShelfGrid writes them on save; then the caches that read
	 * products, menus and styles.
	 *
	 * @return string
	 */
	private function stage_css() {
		$all   = $this->job['css'];
		$start = $this->job['cursor'];
		$slice = array_slice( $all, $start, self::CSS_PER_STEP );

		if ( class_exists( '\SHELFGRID_BC\CSS_Generator' ) ) {
			foreach ( $slice as $id ) {
				\SHELFGRID_BC\CSS_Generator::write_post_css( (int) $id );
			}
		}

		$this->job['cursor'] = $start + count( $slice );
		$msg                 = sprintf( 'Styles %d of %d', min( $this->job['cursor'], count( $all ) ), count( $all ) );

		if ( $this->job['cursor'] < count( $all ) ) {
			return $msg;
		}

		if ( class_exists( '\SHELFGRID\Mega_Menu\Mega_Menu' ) ) {
			\SHELFGRID\Mega_Menu\Mega_Menu::refresh_active_flag();
		}

		// The Product Filters index (and its shelfgrid_pf_meta summary) predates the products.
		if ( class_exists( '\SHELFGRID_PF\Indexer' ) ) {
			try {
				\SHELFGRID_PF\Indexer::rebuild_all();
			} catch ( \Throwable $e ) {
				$this->job['log'][] = 'Rebuild the Product Filters index under ShelfGrid → Filter Settings: ' . $e->getMessage();
			}
		}

		// The Page CSS Compiler's merged files predate the import.
		if ( function_exists( 'shelfgrid_pcc_load_class' ) ) {
			shelfgrid_pcc_load_class();
			if ( class_exists( '\SHELFGRID\Page_CSS_Compiler\Page_CSS_Compiler' ) ) {
				\SHELFGRID\Page_CSS_Compiler\Page_CSS_Compiler::clear_all();
			}
		}

		if ( class_exists( '\SHELFGRID_BC\Kit' ) ) {
			\SHELFGRID_BC\Kit::instance()->write_css();
		}

		Source::flush();
		flush_rewrite_rules( false );

		$this->job['result']['log'] = array_values( array_unique( array_merge( $this->job['log'], $this->job['issues'] ) ) );
		$this->next( 'done' );

		return $msg;
	}

	/**
	 * Display conditions with their ids on this site: pages / posts / products, terms. A rule
	 * whose specific items have no copy here is dropped (it would otherwise widen to "all").
	 *
	 * @param array $rows Source rows.
	 * @return array
	 */
	private function map_conditions( array $rows ) {
		$out = [];

		foreach ( $rows as $row ) {
			$name               = (string) $row['name'];
			$ids                = array_map( 'intval', (array) $row['ids'] );
			list( $rule, $sub ) = array_pad( explode( ':', $name, 2 ), 2, '' );

			if ( $ids ) {
				if ( ( 'singular' === $rule && 'page' === $sub ) || 'child_of' === $rule ) {
					$new = $this->map_list( $ids, 'page' );
				} elseif ( 'singular' === $rule ) {
					$new = $this->map_list( $ids, 'post' );
				} elseif ( in_array( $rule, [ 'tax', 'in_tax' ], true ) ) {
					$new = $this->map_list( $ids, 'term' );
				} elseif ( in_array( $rule, [ 'by_author', 'author_archive' ], true ) ) {
					$new = [ get_current_user_id() ];
				} else {
					$new = $ids;
				}

				if ( ! $new ) {
					continue;
				}
				$ids = $new;
			}

			$out[] = [
				'type' => 'exclude' === $row['type'] ? 'exclude' : 'include',
				'name' => $name,
				'ids'  => $ids,
			];
		}

		return $out;
	}

	/**
	 * Re-import: keep ids other imports added to the same rule.
	 *
	 * @param array $old Rows stored now.
	 * @param array $new Rows of this import.
	 * @return array
	 */
	private function merge_rows( array $old, array $new ) {
		$by = [];

		foreach ( array_merge( $new, $old ) as $row ) {
			if ( ! is_array( $row ) || empty( $row['name'] ) ) {
				continue;
			}

			$k = ( $row['type'] ?? 'include' ) . '|' . $row['name'] . '|' . ( empty( $row['ids'] ) ? 'all' : 'some' );

			if ( isset( $by[ $k ] ) ) {
				$by[ $k ]['ids'] = array_values( array_unique( array_merge( $by[ $k ]['ids'], array_map( 'intval', (array) $row['ids'] ) ) ) );
			} else {
				$by[ $k ] = [
					'type' => $row['type'] ?? 'include',
					'name' => $row['name'],
					'ids'  => array_map( 'intval', (array) ( $row['ids'] ?? [] ) ),
				];
			}
		}

		return array_values( $by );
	}

	/**
	 * A menu with its items; an item with a Mega Menu panel gets its panel post (content
	 * filled after all menus exist), its width / alignment and its icon.
	 *
	 * @param array $m Package row.
	 * @return int Menu term id, 0 on failure.
	 */
	private function import_menu( array $m ) {
		$have = get_terms(
			[
				'taxonomy'   => 'nav_menu',
				'hide_empty' => false,
				'fields'     => 'ids',
				'meta_key'   => self::FROM, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- A few menus.
				'meta_value' => $this->key( $m['id'] ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- A few menus.
			]
		);

		if ( $have && ! is_wp_error( $have ) ) {
			$nid = (int) $have[0];
			// The Mega Menu extension deletes an item's panel post with the item; panels are made again below.
			foreach ( (array) wp_get_nav_menu_items( $nid, [ 'post_status' => 'any' ] ) as $i ) {
				wp_delete_post( $i->ID, true );
			}
		} else {
			$name = $m['name'];
			$n    = 2;
			while ( wp_get_nav_menu_object( $name ) ) {
				$name = $m['name'] . ' ' . $n++;
			}

			$nid = wp_create_nav_menu( $name );
			if ( is_wp_error( $nid ) ) {
				$this->job['log'][] = 'Menu not created: ' . $m['name'] . ' (' . $nid->get_error_message() . ')';
				return 0;
			}

			update_term_meta( $nid, self::FROM, $this->key( $m['id'] ) );
		}

		$imap  = []; // Source item id => new item id.
		$skip  = []; // Source item id => its parent (items whose link has no counterpart here).
		$seen  = [];
		$items = (array) $m['items'];

		usort(
			$items,
			function ( $a, $b ) {
				return $a['order'] - $b['order'];
			}
		);

		foreach ( $items as $it ) {
			$parent = (int) $it['parent'];
			while ( $parent && isset( $skip[ $parent ] ) ) { // Children of a dropped item move up.
				$parent = $skip[ $parent ];
			}

			$args = [
				'menu-item-title'       => $it['raw_title'] ?: $it['title'],
				'menu-item-type'        => 'custom',
				'menu-item-object'      => 'custom',
				'menu-item-parent-id'   => $parent ? ( $imap[ $parent ] ?? 0 ) : 0,
				'menu-item-position'    => $it['order'],
				'menu-item-status'      => 'publish',
				'menu-item-target'      => $it['target'],
				'menu-item-attr-title'  => $it['attr_title'],
				'menu-item-classes'     => $it['classes'],
				'menu-item-xfn'         => $it['xfn'],
				'menu-item-description' => $it['description'],
			];

			$maps   = $this->job['maps'];
			$object = (string) $it['object'];
			$oid    = (int) $it['object_id'];

			if ( 'taxonomy' === $it['type'] && isset( $maps['term'][ $oid ] ) && taxonomy_exists( $object ) ) {
				$tid = (int) $maps['term'][ $oid ];
				if ( isset( $seen[ $tid ] ) && empty( $it['mega'] ) ) {
					$skip[ $it['id'] ] = $parent;
					continue;
				}
				$seen[ $tid ] = true;
				$args         = array_merge(
					$args,
					[
						'menu-item-title'     => $it['raw_title'],
						'menu-item-type'      => 'taxonomy',
						'menu-item-object'    => $object,
						'menu-item-object-id' => $tid,
						'menu-item-url'       => '',
					]
				);
			} elseif ( 'post_type' === $it['type'] && 'page' === $object && isset( $maps['page'][ $oid ] ) ) {
				$args = array_merge(
					$args,
					[
						'menu-item-type'      => 'post_type',
						'menu-item-object'    => 'page',
						'menu-item-object-id' => (int) $maps['page'][ $oid ],
						'menu-item-url'       => '',
					]
				);
			} elseif ( 'post_type' === $it['type'] && isset( $maps['post'][ $oid ] ) && post_type_exists( $object ) ) {
				$args = array_merge(
					$args,
					[
						'menu-item-type'      => 'post_type',
						'menu-item-object'    => $object,
						'menu-item-object-id' => (int) $maps['post'][ $oid ],
						'menu-item-url'       => '',
					]
				);
			} elseif ( 'post_type_archive' === $it['type'] && post_type_exists( $object ) ) {
				$args = array_merge(
					$args,
					[
						'menu-item-type'   => 'post_type_archive',
						'menu-item-object' => $object,
						'menu-item-url'    => '',
					]
				);
			} else {
				$url   = $this->map_url( (string) $it['url'] );
				$front = ( 'post_type' === $it['type'] && $oid === (int) $this->pkg['source']['front'] )
					|| trailingslashit( (string) strtok( (string) $it['url'], '?#' ) ) === trailingslashit( (string) $this->pkg['source']['home'] );
				if ( null === $url && ( ! $parent || ! empty( $it['mega'] ) ) && $front ) {
					$url = home_url( '/' ); // A "Home" link: this site's home.
				}
				if ( null === $url && ! empty( $it['mega'] ) ) {
					$url = '#'; // The item opens a Mega Menu panel: keep it.
				}
				if ( null === $url ) { // Another home of the source site (not imported).
					$skip[ $it['id'] ] = $parent;
					continue;
				}
				$args['menu-item-url'] = $url;
			}

			$iid = wp_update_nav_menu_item( $nid, 0, wp_slash( $args ) );

			if ( is_wp_error( $iid ) ) {
				continue;
			}

			$imap[ $it['id'] ] = (int) $iid;

			foreach ( [ '_shelfgrid_menu_icon' => 'icon', '_shelfgrid_mm_width' => 'mm_width', '_shelfgrid_mm_align' => 'mm_align' ] as $key => $field ) {
				if ( '' !== (string) ( $it[ $field ] ?? '' ) ) {
					update_post_meta( $iid, $key, wp_slash( $it[ $field ] ) );
				}
			}
			$icon = $this->att( (string) ( $it['icon_image'] ?? '' ) );
			if ( $icon ) {
				update_post_meta( $iid, '_shelfgrid_menu_icon_image', $icon );
			}

			if ( ! empty( $it['mega'] ) && post_type_exists( 'shelfgrid_mm_content' ) ) {
				$this->import_panel( (int) $iid, $it['mega'] );
			}
		}

		return (int) $nid;
	}

	/**
	 * A Mega Menu panel post for a new menu item (meta _shelfgrid_mm_template = content,
	 * _shelfgrid_mm_content_id = the panel, panel meta _shelfgrid_mm_menu_item = the item).
	 *
	 * @param int   $item_id Menu item here.
	 * @param array $mega    Package row.
	 */
	private function import_panel( $item_id, array $mega ) {
		$pid = $this->upsert(
			'shelfgrid_mm_content',
			$mega['id'],
			[
				'post_status'  => 'publish',
				'post_title'   => $mega['title'],
				'post_content' => '',
			]
		);

		if ( ! $pid ) {
			return;
		}

		update_post_meta( $pid, '_shelfgrid_mm_menu_item', $item_id );
		if ( '' !== (string) $mega['template'] ) {
			update_post_meta( $pid, '_wp_page_template', $mega['template'] );
		}

		update_post_meta( $item_id, '_shelfgrid_mm_template', 'content' );
		update_post_meta( $item_id, '_shelfgrid_mm_content_id', $pid );

		$this->job['panels'][] = [
			'post'    => $pid,
			'content' => $mega['content'],
		];
	}

	/* ------------------------------------------------------------------ id maps */

	/**
	 * One source id → its id here, 0 when it has no copy.
	 *
	 * @param mixed  $id   Source id.
	 * @param string $kind term | post | page | user | menu.
	 * @return int
	 */
	private function map_one( $id, $kind ) {
		if ( ! is_numeric( $id ) || (int) $id <= 0 ) {
			return 0;
		}

		$id   = (int) $id;
		$maps = $this->job['maps'];

		switch ( $kind ) {
			case 'term':
				return (int) ( $maps['term'][ $id ] ?? 0 );
			case 'page':
				return (int) ( $maps['page'][ $id ] ?? 0 );
			case 'post':
				return (int) ( $maps['post'][ $id ] ?? ( $maps['page'][ $id ] ?? ( $maps['tpl'][ $id ] ?? 0 ) ) );
			case 'user':
				return get_current_user_id();
			case 'menu':
				return (int) ( $maps['menu'][ $id ] ?? 0 );
		}

		return 0;
	}

	/**
	 * @param array  $ids  Source ids.
	 * @param string $kind Kind.
	 * @return int[] Their ids here, without the ones that have no copy.
	 */
	private function map_list( array $ids, $kind ) {
		$out = [];

		foreach ( $ids as $id ) {
			$new = $this->map_one( $id, $kind );
			if ( $new ) {
				$out[] = $new;
			}
		}

		return array_values( array_unique( $out ) );
	}

	/**
	 * A block attribute value with its ids mapped; keeps the type (int or string, one or a list).
	 *
	 * @param mixed  $value Attribute value.
	 * @param string $kind  Kind.
	 * @return mixed
	 */
	private function map_value( $value, $kind ) {
		if ( is_array( $value ) ) {
			$out = [];
			foreach ( $value as $x ) {
				$new = $this->map_one( $x, $kind );
				if ( $new && ! in_array( $new, array_map( 'intval', $out ), true ) ) {
					$out[] = is_int( $x ) ? $new : (string) $new;
				}
			}
			return $out;
		}

		$new = $this->map_one( $value, $kind );

		if ( ! $new ) {
			return is_int( $value ) ? 0 : '';
		}

		return is_int( $value ) ? $new : (string) $new;
	}

	/**
	 * Which attributes of a block hold ids: ID_ATTRS, plus the REMOTE_SELECT controls of a
	 * ShelfGrid block registered on this site (so a block added later is covered too).
	 *
	 * @param string $name Block name.
	 * @return array attribute path => kind
	 */
	private function id_spec( $name ) {
		if ( isset( $this->spec[ $name ] ) ) {
			return $this->spec[ $name ];
		}

		$spec = self::ID_ATTRS['*'] + ( self::ID_ATTRS[ $name ] ?? [] );

		if ( 0 === strpos( $name, 'shelfgrid/' ) && class_exists( '\SHELFGRID_BC\Plugin' ) ) {
			$block = \SHELFGRID_BC\Plugin::instance()->get_block( $name );
			if ( $block ) {
				foreach ( (array) $block->get_controls() as $id => $control ) {
					$this->spec_from_control( $spec, (string) $id, (array) $control, '' );
				}
			}
		}

		$this->spec[ $name ] = $spec;

		return $spec;
	}

	/**
	 * Adds a REMOTE_SELECT control (or a repeater's) to a spec.
	 *
	 * @param array  $spec    Spec, by reference.
	 * @param string $id      Control id.
	 * @param array  $control Control.
	 * @param string $prefix  "list[]." inside a repeater.
	 */
	private function spec_from_control( array &$spec, $id, array $control, $prefix ) {
		$type = (string) ( $control['type'] ?? '' );

		if ( 'remote_select' === $type ) {
			$endpoint = (string) ( $control['endpoint'] ?? '' );
			if ( isset( self::REMOTE_ENDPOINTS[ $endpoint ] ) && ! isset( $spec[ $prefix . $id ] ) ) {
				$spec[ $prefix . $id ] = self::REMOTE_ENDPOINTS[ $endpoint ];
			}
			return;
		}

		if ( '' === $prefix && ! empty( $control['fields'] ) && is_array( $control['fields'] ) ) {
			foreach ( $control['fields'] as $key => $field ) {
				$field_id = is_string( $key ) ? $key : (string) ( $field['name'] ?? ( $field['id'] ?? '' ) );
				if ( '' !== $field_id && is_array( $field ) ) {
					$this->spec_from_control( $spec, $field_id, $field, $id . '[].' );
				}
			}
		}
	}

	/**
	 * Maps the id attributes of one block.
	 *
	 * @param string $name  Block name.
	 * @param array  $attrs Attributes (already through deep()).
	 * @return array
	 */
	private function map_block_ids( $name, array $attrs ) {
		foreach ( $this->id_spec( $name ) as $path => $kind ) {
			if ( false !== strpos( $path, '[].' ) ) {
				list( $list, $field ) = explode( '[].', $path, 2 );
				if ( empty( $attrs[ $list ] ) || ! is_array( $attrs[ $list ] ) ) {
					continue;
				}
				foreach ( $attrs[ $list ] as $i => $row ) {
					if ( is_array( $row ) && isset( $row[ $field ] ) && '' !== $row[ $field ] ) {
						$attrs[ $list ][ $i ][ $field ] = $this->map_value( $row[ $field ], $kind );
					}
				}
				continue;
			}

			if ( ! isset( $attrs[ $path ] ) || '' === $attrs[ $path ] || [] === $attrs[ $path ] ) {
				continue;
			}

			$new = $this->map_value( $attrs[ $path ], $kind );

			if ( 'menu' === $kind && ( '' === $new || 0 === $new ) ) {
				$this->job['issues'][] = 'A Menu block points at menu ' . $attrs[ $path ] . ', which the starter library did not send.';
				continue;
			}

			$attrs[ $path ] = $new;
		}

		return $attrs;
	}

	/* ------------------------------------------------------------------ remapping */

	/**
	 * A source URL on this site. Null = one of the source site's other home pages, which are
	 * not imported (callers: content → this site's home; menus → the item is dropped).
	 *
	 * @param string $u URL.
	 * @return string|null
	 */
	private function map_url( $u ) {
		$maps = $this->job['maps'];
		$src  = $this->pkg['source'];

		if ( '' === $u || '#' === $u[0] ) {
			return $u;
		}

		if ( isset( $maps['url'][ $u ] ) ) {
			return $maps['url'][ $u ];
		}

		if ( (string) wp_parse_url( $u, PHP_URL_HOST ) !== $src['host'] ) {
			return $u; // Another site.
		}

		// A resized copy of an imported image: use the original.
		if ( false !== strpos( $u, '/wp-content/uploads/' ) ) {
			$orig = preg_replace( '/-(?:\d+x\d+|scaled)(?=\.[a-z0-9]+$)/i', '', $u );
			return $maps['url'][ $orig ] ?? $u;
		}

		$plain = strtok( $u, '?#' );
		$tail  = substr( $u, strlen( $plain ) );

		foreach ( [ $plain, trailingslashit( $plain ) ] as $try ) {
			if ( isset( $maps['link'][ $try ] ) ) {
				return $maps['link'][ $try ] . $tail;
			}
			if ( isset( $this->pkg['pages_index'][ $try ] ) ) { // A page that is not in the package: another home.
				$sid = (int) $this->pkg['pages_index'][ $try ];
				$row = ( (array) get_option( IMPORTED, [] ) )[ $this->key( $sid ) ] ?? null;
				return $row && get_post( (int) $row['page'] ) ? get_permalink( (int) $row['page'] ) . $tail : null;
			}
		}

		$home = (string) $src['home'];

		if ( 0 === strpos( trailingslashit( $plain ), $home ) ) {
			$rel = ltrim( substr( $plain, strlen( $home ) ), '/' );
			return '' === $rel ? home_url( '/' ) . $tail : home_url( '/' . $rel ) . $tail;
		}

		return home_url( '/' );
	}

	/**
	 * @param string $content Block markup.
	 * @return string With ids, URLs and Kit references of this site.
	 */
	private function remap( $content ) {
		$content = (string) $content;

		if ( '' === $content ) {
			return '';
		}

		if ( false === strpos( $content, '<!-- wp:' ) ) {
			return $this->remap_html( $content );
		}

		return serialize_blocks( $this->walk( parse_blocks( $content ) ) );
	}

	/**
	 * @param string $s HTML.
	 * @return string With its links and image URLs mapped.
	 */
	private function remap_html( $s ) {
		if ( false === strpos( $s, 'http' ) ) {
			return $s;
		}

		$s = preg_replace_callback(
			'#\b(href|src|poster|data-src)=(["\'])(.*?)\2#',
			function ( $m ) {
				$u = $this->map_url( html_entity_decode( $m[3] ) );
				return $m[1] . '=' . $m[2] . esc_url( null === $u ? home_url( '/' ) : $u ) . $m[2];
			},
			$s
		);

		// srcset, url(…) and anything else pointing at imported uploads.
		$map = $this->job['maps']['url'];

		return $map ? strtr( $s, $map ) : $s;
	}

	/**
	 * An attribute value with its URLs, media ids and Kit references mapped.
	 *
	 * @param mixed      $v Value.
	 * @param string|int $k Its key.
	 * @return mixed
	 */
	private function deep( $v, $k ) {
		$maps = $this->job['maps'];

		if ( is_string( $v ) ) {
			if ( 0 === strpos( $v, 'global:' ) ) {
				$id = substr( $v, 7 );
				return 'global:' . ( $maps['color'][ $id ] ?? $id );
			}
			if ( is_string( $k ) && '_global' === substr( $k, -7 ) ) {
				return $maps['typo'][ $v ] ?? $v;
			}
			if ( 0 === strpos( $v, 'http' ) && false === strpos( $v, ' ' ) && false === strpos( $v, '<' ) ) {
				$u = $this->map_url( $v );
				return null === $u ? home_url( '/' ) : $u;
			}
			if ( false !== strpos( $v, 'href=' ) || false !== strpos( $v, 'src=' ) || false !== strpos( $v, 'url(' ) ) {
				return $this->remap_html( $v );
			}
			return $v;
		}

		if ( ! is_array( $v ) ) {
			return $v;
		}

		// { id, url } media objects: the id follows the url.
		if ( isset( $v['id'], $v['url'] ) && is_numeric( $v['id'] ) && is_string( $v['url'] ) ) {
			$u = $v['url'];
			$o = preg_replace( '/-(?:\d+x\d+|scaled)(?=\.[a-z0-9]+$)/i', '', $u );
			if ( isset( $maps['att'][ $u ] ) || isset( $maps['att'][ $o ] ) ) {
				$v['id'] = $maps['att'][ $u ] ?? $maps['att'][ $o ];
			}
		}

		foreach ( $v as $kk => $x ) {
			$v[ $kk ] = $this->deep( $x, $kk );
		}

		return $v;
	}

	/**
	 * @param array $blocks Parsed blocks.
	 * @return array The blocks with everything mapped.
	 */
	private function walk( array $blocks ) {
		$maps = $this->job['maps'];

		foreach ( $blocks as &$bl ) {
			if ( empty( $bl['blockName'] ) ) {
				if ( isset( $bl['innerHTML'] ) ) {
					$bl['innerHTML']    = $this->remap_html( $bl['innerHTML'] );
					$bl['innerContent'] = array_map(
						function ( $c ) {
							return is_string( $c ) ? $this->remap_html( $c ) : $c;
						},
						$bl['innerContent']
					);
				}
				continue;
			}

			$name = $bl['blockName'];
			$raw  = (array) $bl['attrs'];
			$a    = $this->map_block_ids( $name, $this->deep( $raw, '' ) );

			$wp_image = [];
			if ( 'core/image' === $name && ! empty( $raw['url'] ) && isset( $maps['att'][ $raw['url'] ] ) ) {
				$new      = (int) $maps['att'][ $raw['url'] ];
				$old      = (int) ( $raw['id'] ?? 0 );
				$wp_image = [
					'wp-image-' . $old . '"' => 'wp-image-' . $new . '"',
					'wp-image-' . $old . ' ' => 'wp-image-' . $new . ' ',
				];
				$a['id']  = $new;
			}

			if ( 'shelfgrid/container' === $name ) {
				$a = $this->pin_container( $a );
			}

			$bl['attrs']        = $a;
			$fix                = function ( $c ) use ( $wp_image ) {
				return is_string( $c ) ? strtr( $this->remap_html( $c ), $wp_image ) : $c;
			};
			$bl['innerHTML']    = $fix( $bl['innerHTML'] );
			$bl['innerContent'] = array_map( $fix, $bl['innerContent'] );
			$bl['innerBlocks']  = $this->walk( (array) $bl['innerBlocks'] );
		}
		unset( $bl );

		return $blocks;
	}

	/**
	 * When this site's Kit is another source's, keep this source's container width and
	 * padding on its containers (where they rely on the Kit's).
	 *
	 * @param array $a Container attributes.
	 * @return array
	 */
	private function pin_container( array $a ) {
		$here = $this->job['maps']['container'] ?? null;

		if ( ! $here ) {
			return $a;
		}

		$sw    = $this->pkg['kit']['settings']['container_width'] ?? '';
		$sp    = $this->pkg['kit']['settings']['container_padding'] ?? '';
		$pin_w = is_numeric( $sw ) && (float) $sw !== (float) $here['width'] ? $sw : 0;
		$cw    = $a['content_width'] ?? 'boxed';

		if ( $pin_w && 'boxed' === $cw && '' === (string) ( $a['boxed_width']['size'] ?? '' ) ) {
			$a['boxed_width'] = [
				'size' => $pin_w,
				'unit' => 'px',
			];
		}

		if ( is_numeric( $sp ) && (float) $sp !== (float) $here['pad'] ) {
			$pd = is_array( $a['padding'] ?? null ) ? $a['padding'] : [];
			foreach ( [ 'top', 'right', 'bottom', 'left' ] as $side ) {
				if ( '' === (string) ( $pd[ $side ] ?? '' ) ) {
					$pd[ $side ] = (string) $sp;
				}
			}
			$a['padding'] = array_merge(
				[
					'unit'     => 'px',
					'isLinked' => false,
				],
				$pd
			);
		}

		return $a;
	}
}
