<?php
/**
 * Query group control back end:
 *  - REST endpoints that feed the editor's REMOTE_SELECT fields conditionally
 *    (taxonomies for a post type, terms for a taxonomy, posts of a type, …)
 *  - the WP_Query args builder used by view.php via $block->get_query( 'name' ).
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Query {

	const REST_NS = 'shelfgrid-bc/v1';

	/** @var Query */
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'rest_api_init', [ $this, 'rest_routes' ] );
	}

	/* ---------------------------------------------------------------------
	 * REST: /shelfgrid-bc/v1/options/{kind}?post_type=&taxonomy=&search=&include=
	 * ------------------------------------------------------------------ */

	public function rest_routes() {
		register_rest_route(
			self::REST_NS,
			'/options/(?P<kind>[a-z_-]+)',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'rest_options' ],
				'permission_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
				'args'                => [
					'kind'      => [ 'type' => 'string', 'required' => true ],
					'search'    => [ 'type' => 'string', 'default' => '' ],
					'include'   => [ 'type' => 'string', 'default' => '' ],
					'post_type' => [ 'type' => 'string', 'default' => '' ],
					'taxonomy'  => [ 'type' => 'string', 'default' => '' ],
					'per_page'  => [ 'type' => 'integer', 'default' => 30 ],
				],
			]
		);
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function rest_options( \WP_REST_Request $request ) {
		$kind    = $request['kind'];
		$search  = sanitize_text_field( $request['search'] );
		$include = array_filter( array_map( 'trim', explode( ',', (string) $request['include'] ) ) );
		$limit   = min( 100, max( 1, (int) $request['per_page'] ) );
		$options = [];

		switch ( $kind ) {
			case 'post-types':
				foreach ( get_post_types( [ 'public' => true ], 'objects' ) as $pt ) {
					if ( 'attachment' === $pt->name ) {
						continue;
					}
					$options[] = [ 'value' => $pt->name, 'label' => $pt->labels->singular_name ];
				}
				break;

			case 'taxonomies':
				$post_type = sanitize_key( $request['post_type'] ) ?: 'post';
				foreach ( get_object_taxonomies( $post_type, 'objects' ) as $tax ) {
					if ( ! $tax->public || ! $tax->show_ui ) {
						continue;
					}
					$options[] = [ 'value' => $tax->name, 'label' => $tax->labels->singular_name ];
				}
				break;

			case 'terms':
				$taxonomy = sanitize_key( $request['taxonomy'] );
				if ( $taxonomy && taxonomy_exists( $taxonomy ) ) {
					$terms = get_terms(
						[
							'taxonomy'   => $taxonomy,
							'hide_empty' => false,
							'number'     => $limit,
							'search'     => $search,
							'include'    => $include ? array_map( 'intval', $include ) : [],
						]
					);
					foreach ( is_wp_error( $terms ) ? [] : $terms as $term ) {
						$options[] = [ 'value' => (string) $term->term_id, 'label' => $term->name . ' (' . $term->count . ')' ];
					}
				}
				break;

			case 'posts':
				$post_type = sanitize_key( $request['post_type'] ) ?: 'post';
				$args      = [
					'post_type'      => 'any' === $post_type ? 'any' : $post_type,
					'post_status'    => 'publish',
					'posts_per_page' => $limit,
					's'              => $search,
					'orderby'        => $include ? 'post__in' : ( $search ? 'relevance' : 'date' ),
				];
				if ( $include ) {
					$args['post__in'] = array_map( 'intval', $include );
				}
				foreach ( get_posts( $args ) as $post ) {
					$options[] = [ 'value' => (string) $post->ID, 'label' => get_the_title( $post ) ?: '(no title)', 'sub' => get_the_date( '', $post ) ];
				}
				break;

			case 'authors':
				$args = [ 'number' => $limit, 'capability' => [ 'edit_posts' ], 'orderby' => 'display_name' ];
				if ( $search ) {
					$args['search']         = '*' . $search . '*';
					$args['search_columns'] = [ 'display_name', 'user_login', 'user_email' ];
				}
				if ( $include ) {
					$args['include'] = array_map( 'intval', $include );
				}
				foreach ( get_users( $args ) as $user ) {
					$options[] = [ 'value' => (string) $user->ID, 'label' => $user->display_name ];
				}
				break;

			default:
				$options = apply_filters( "shelfgrid_bc/query_options/{$kind}", [], $request );
		}

		return rest_ensure_response( [ 'options' => $options ] );
	}

	/* ---------------------------------------------------------------------
	 * WP_Query
	 * ------------------------------------------------------------------ */

	/**
	 * Build WP_Query args from a QUERY group's values.
	 *
	 * @param array  $settings Block settings.
	 * @param string $prefix   Group name (e.g. 'query').
	 * @param array  $context  [ 'post_id' => current post, for exclude_current ].
	 * @return array
	 */
	public static function build_args( array $settings, $prefix, array $context = [] ) {
		$get = function ( $key, $default = null ) use ( $settings, $prefix ) {
			$value = $settings[ "{$prefix}_{$key}" ] ?? null;
			return null === $value || '' === $value ? $default : $value;
		};
		$ids = function ( $list ) {
			return array_values( array_filter( array_map( 'intval', (array) $list ) ) );
		};

		$source  = $get( 'source', 'latest' );
		$orderby = $get( 'orderby', 'date' );

		$args = [
			'post_type'           => $get( 'post_type', 'post' ),
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, self::size( $get( 'per_page' ), 5 ) ),
			'offset'              => max( 0, self::size( $get( 'offset' ), 0 ) ),
			'order'               => 'ASC' === $get( 'order', 'DESC' ) ? 'ASC' : 'DESC',
			'orderby'             => 'post__in' === $orderby ? 'date' : $orderby,
			'ignore_sticky_posts' => 'yes' === $get( 'ignore_sticky', 'yes' ),
		];

		if ( 'manual' === $source ) {
			$in               = $ids( $get( 'posts', [] ) );
			$args['post__in'] = $in ?: [ 0 ];
			if ( 'post__in' === $orderby ) {
				$args['orderby'] = 'post__in';
			}
			unset( $args['offset'] );
			return apply_filters( 'shelfgrid_bc/query_args', $args, $settings, $prefix, $context );
		}

		if ( 'taxonomy' === $source ) {
			$taxonomy = $get( 'taxonomy' );
			$terms    = $ids( $get( 'terms', [] ) );
			if ( $taxonomy && $terms ) {
				$args['tax_query'] = [ // phpcs:ignore WordPress.DB.SlowDBQuery
					[
						'taxonomy' => $taxonomy,
						'field'    => 'term_id',
						'terms'    => $terms,
						'operator' => 'IN',
					],
				];
			}
		}

		$authors = $ids( $get( 'authors', [] ) );
		if ( $authors ) {
			$args['author__in'] = $authors;
		}

		// Source "Current archive" (QUERY group) or "Use the current archive" (FILTER_QUERY group): on an
		// archive page its own constraints replace the picked terms. Elsewhere it changes nothing.
		$archive = ( 'archive' === $source || 'yes' === $get( 'archive' ) ) ? self::archive_context() : [];

		$exclude = $ids( $get( 'exclude', [] ) );
		// On an archive page the global post is the archive's first post, not a "current post": keep it.
		if ( ! $archive && 'yes' === $get( 'exclude_current', 'yes' ) && ! empty( $context['post_id'] ) ) {
			$exclude[] = (int) $context['post_id'];
		}
		if ( $exclude ) {
			$args['post__not_in'] = array_unique( $exclude ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- posts the editor picked to hide; filtering in PHP would break paging and offsets.
		}

		$range = $get( 'date_range', '' );
		if ( in_array( $range, [ 'day', 'week', 'month', 'year' ], true ) ) {
			$args['date_query'] = [ [ 'after' => '1 ' . $range . ' ago' ] ];
		}

		if ( $archive ) {
			$args = self::apply_archive( $args, $archive );
		}

		return apply_filters( 'shelfgrid_bc/query_args', $args, $settings, $prefix, $context );
	}

	/**
	 * The archive being viewed, as plain query constraints (so it can travel
	 * to AJAX requests, e.g. a grid's next page): [ 'tax' => taxonomy,
	 * 'terms' => [ id ], 'author' => id, 'year' / 'month' / 'day', 's',
	 * 'post_type' ]. Empty when the request is not an archive (a single
	 * post, a page, the editor's block preview).
	 *
	 * @return array
	 */
	public static function archive_context() {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return [];
		}
		$arc = [];
		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term ) {
				$arc['tax']   = $term->taxonomy;
				$arc['terms'] = [ (int) $term->term_id ];
			}
		} elseif ( is_author() ) {
			$arc['author'] = (int) get_queried_object_id();
		} elseif ( is_date() ) {
			$arc['year']  = (int) get_query_var( 'year' );
			$arc['month'] = (int) get_query_var( 'monthnum' );
			$arc['day']   = (int) get_query_var( 'day' );
		} elseif ( is_search() ) {
			$arc['s'] = (string) get_search_query( false );
		} elseif ( is_post_type_archive() ) {
			$type = get_query_var( 'post_type' );
			$arc['post_type'] = is_array( $type ) ? (string) reset( $type ) : (string) $type;
		}
		return array_filter( $arc );
	}

	/**
	 * Narrow query args to an archive_context(): the archive's term replaces
	 * any picked terms, an author / date / search is added on top.
	 *
	 * @param array $args WP_Query args.
	 * @param array $arc  archive_context() (or the same shape sent back by AJAX).
	 * @return array
	 */
	public static function apply_archive( array $args, array $arc ) {
		if ( ! $arc ) {
			return $args;
		}
		if ( ! empty( $arc['tax'] ) && ! empty( $arc['terms'] ) && taxonomy_exists( $arc['tax'] ) ) {
			$args['tax_query'] = [ // phpcs:ignore WordPress.DB.SlowDBQuery
				[
					'taxonomy'         => $arc['tax'],
					'field'            => 'term_id',
					'terms'            => array_map( 'intval', (array) $arc['terms'] ),
					'include_children' => true,
				],
			];
		}
		if ( ! empty( $arc['author'] ) ) {
			$args['author'] = (int) $arc['author'];
			unset( $args['author__in'] );
		}
		if ( ! empty( $arc['year'] ) ) {
			$date = [ 'year' => (int) $arc['year'] ];
			if ( ! empty( $arc['month'] ) ) {
				$date['month'] = (int) $arc['month'];
			}
			if ( ! empty( $arc['day'] ) ) {
				$date['day'] = (int) $arc['day'];
			}
			$args['date_query'] = [ $date ];
		}
		if ( isset( $arc['s'] ) && '' !== $arc['s'] ) {
			$args['s'] = $arc['s'];
		}
		if ( ! empty( $arc['post_type'] ) && post_type_exists( $arc['post_type'] ) ) {
			$args['post_type'] = $arc['post_type'];
		}
		return $args;
	}

	/**
	 * Clean an archive_context() array that came back from the browser.
	 *
	 * @param mixed $raw Raw value.
	 * @return array
	 */
	public static function sanitize_archive( $raw ) {
		$raw = is_array( $raw ) ? $raw : [];
		$arc = [
			'tax'       => sanitize_key( $raw['tax'] ?? '' ),
			'terms'     => array_values( array_filter( array_map( 'absint', (array) ( $raw['terms'] ?? [] ) ) ) ),
			'author'    => absint( $raw['author'] ?? 0 ),
			'year'      => absint( $raw['year'] ?? 0 ),
			'month'     => absint( $raw['month'] ?? 0 ),
			'day'       => absint( $raw['day'] ?? 0 ),
			's'         => sanitize_text_field( (string) ( $raw['s'] ?? '' ) ),
			'post_type' => sanitize_key( $raw['post_type'] ?? '' ),
		];
		if ( $arc['tax'] && ! taxonomy_exists( $arc['tax'] ) ) {
			$arc['tax'] = '';
		}
		$type = $arc['post_type'] ? get_post_type_object( $arc['post_type'] ) : null;
		if ( ! $type || ! $type->public ) {
			$arc['post_type'] = '';
		}
		return array_filter( $arc );
	}

	/**
	 * Number held by a SLIDER count control ([ 'size' => n, 'unit' => '' ]).
	 *
	 * @param mixed $value    Setting value.
	 * @param int   $fallback Used when empty.
	 * @return int
	 */
	public static function size( $value, $fallback = 0 ) {
		$size = $value['size'] ?? '';
		return '' === $size ? (int) $fallback : (int) $size;
	}

	/**
	 * @param array  $settings Block settings.
	 * @param string $prefix   Group name.
	 * @param array  $context  See build_args().
	 * @return \WP_Query
	 */
	public static function run( array $settings, $prefix, array $context = [] ) {
		return new \WP_Query( self::build_args( $settings, $prefix, $context ) );
	}
}
