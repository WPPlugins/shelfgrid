<?php
/**
 * Grid block engine: query + item loop + filter tabs + pagination + AJAX.
 *
 * Ported from sgb-blog-magazine (includes/loop/query.php,
 * includes/render/render-shell.php, includes/ajax.php, assets/js/engine.js)
 * onto News Element Controls settings. The block's view.php renders the first
 * page; assets/js/grid.js asks the `shelfgrid_blog_grid` AJAX action for every tab switch
 * and page after that, sending back the normalised options it was given.
 *
 * Everything the browser sends is re-validated in normalize_opts(), so a
 * tampered payload can only ever query published posts of a public type.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID_BLOG;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Grid_Loop {

	const AJAX_ACTION = 'shelfgrid_blog_grid';
	const NONCE       = 'shelfgrid-blog-grid';
	const SCRIPT      = 'shelfgrid-blog-grid';

	const PAGI_TYPES = array( 'prev_next', 'load_more', 'infinite', 'numbers', 'numbers_noajax', 'none' );
	const STYLES     = array( 'style_one', 'style_two', 'alt_bg', 'trend_list', 'trend_cards', 'trend_featured', 'flist_one', 'flist_two', 'flist_three', 'flist_four', 'alt_blog', 'personal', 'personal_a', 'chrono', 'ffrl_two', 'minimal', 'mag_nine_one', 'mag_nine_two', 'mag_ten_one', 'mag_ten_two', 'mag_eleven', 'mag_seventeen_one', 'mag_seventeen_two', 'mag_eighteen_one', 'mag_eighteen_two', 'mag_eighteen_three', 'mag_eighteen_four', 'mag_nineteen_one', 'mag_nineteen_two', 'mag_twentyfour_one', 'mag_twentyfour_two', 'mag_twentyfive', 'mag_twentysix_one', 'mag_twentysix_two', 'mag_twentyeight', 'photo_alt', 'photo_grid', 'photo_grid_bg', 'post_grid_b', 'post_grid_c', 'post_grid_d', 'post_grid_e', 'post_grid_f', 'post_grid_g', 'post_list', 'counter_one', 'counter_two' );

	// Feature Grid: fgrid_{layout}_{big}{others} — layout rpt (1 full + 2 half,
	// repeating) / first (1 full, then a grid) / stack (all full width) / brick
	// (wide + narrow, then narrow + wide) / duo3 (2 half + 3 third, repeating) /
	// zig6 (big + 2 quarter, then 2 quarter + big) / mid3 (quarter + big + quarter); each
	// post c (card) or o (overlay). All render loop/grid/fgrid_parts.php.
	const FGRID      = '/^fgrid_(rpt|first|stack|brick|duo3|zig6|mid3)_[co][co]$/';
	const ORDERBY    = array( 'date', 'modified', 'title', 'rand', 'comment_count', 'menu_order', 'ID' );

	public static function init() {
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( __CLASS__, 'ajax' ) );
		add_action( 'wp_ajax_nopriv_' . self::AJAX_ACTION, array( __CLASS__, 'ajax' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_script' ) );
	}

	public static function register_script() {
		wp_register_script( self::SCRIPT, SHELFGRID_BLOG_URL . 'assets/js/grid.js', array(), (string) filemtime( SHELFGRID_BLOG_PATH . 'assets/js/grid.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_localize_script(
			self::SCRIPT,
			'neBmGrid',
			array(
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE ),
			)
		);
	}

	/* ------------------------------------------------------------------
	 * Options
	 * ---------------------------------------------------------------- */

	/**
	 * Block settings → the compact option set the loop (and the browser) uses.
	 *
	 * @param array $settings Block settings.
	 * @return array
	 */
	public static function opts_from_settings( array $settings ) {
		return self::normalize_opts(
			array(
				'post_type' => $settings['query_post_type'] ?? 'post',
				'taxonomy'  => $settings['query_taxonomy'] ?? 'category',
				'terms'     => $settings['query_terms'] ?? array(),
				'per_page'  => self::slider_size( $settings['query_per_page'] ?? 6, 6 ),
				'offset'    => self::slider_size( $settings['query_offset'] ?? 0, 0 ),
				'orderby'   => $settings['query_orderby'] ?? 'date',
				'order'     => $settings['query_order'] ?? 'DESC',
				'pagi_type' => $settings['query_pagination'] ?? 'prev_next',
				// Pagination → Show "Page X of Y" (numbered pagination).
				'pagi_count' => 'yes' === ( $settings['pagi_count'] ?? '' ),
				'style'     => $settings['style'] ?? 'style_one',
				'meta'      => Khobish_Helper::king_buildermeta_to_string( $settings['metaf'] ?? array() ),
				'excerpt'   => $settings['excerptf']['size'] ?? '',
				'img'       => $settings['imgf'] ?? '',
				// Even posts (Alt BG Mag); other blocks leave these empty → same as odd.
				'meta_r'    => isset( $settings['metar'] ) ? Khobish_Helper::king_buildermeta_to_string( $settings['metar'] ) : '',
				'excerpt_r' => $settings['excerptr']['size'] ?? '',
				'img_r'     => $settings['imgr'] ?? '',
				// Third set (Magazine 19's thumbnail rows); empty → same as the second.
				'meta_s'    => isset( $settings['metas'] ) ? Khobish_Helper::king_buildermeta_to_string( $settings['metas'] ) : '',
				'excerpt_s' => $settings['excerpts']['size'] ?? '',
				'img_s'     => $settings['imgs'] ?? '',
				'num_pad'   => $settings['count_pad'] ?? '',
				// Magazine 17: how many posts per page render as big cards.
				'break'     => self::slider_size( $settings['break'] ?? 0, 0 ),
				// Photo Grid BG: every post a caption-box tile.
				'tiles_all' => 'yes' === ( $settings['tiles_all'] ?? '' ),
				'param'     => 'neg' . ( $settings['_id'] ?? '' ),
				// Query → "Use the current archive": the archive's term / author / date / search, resolved
				// here (AJAX pages have no archive context) and sent back with every next page and tab.
				'arc'       => 'yes' === ( $settings['query_archive'] ?? '' ) ? \SHELFGRID_BC\Query::archive_context() : array(),
				// Pro badge settings, so AJAX pages and tabs mark paywalled posts the same way.
				'pro'       => Pro_Badge::enabled() ? Pro_Badge::config( $settings ) : null,
			)
		);
	}

	/**
	 * A SLIDER value's number.
	 *
	 * @param mixed $value    [ 'size' => n, 'unit' => '' ].
	 * @param int   $fallback Used when the size is empty.
	 * @return int
	 */
	private static function slider_size( $value, $fallback ) {
		return \SHELFGRID_BC\Query::size( $value, $fallback );
	}

	/**
	 * Validate every option (used for both settings and AJAX payloads).
	 *
	 * @param mixed $raw Raw options.
	 * @return array
	 */
	public static function normalize_opts( $raw ) {
		$raw = is_array( $raw ) ? $raw : array();

		$post_type = sanitize_key( $raw['post_type'] ?? 'post' );
		$public    = get_post_types( array( 'public' => true ) );
		if ( ! isset( $public[ $post_type ] ) || 'attachment' === $post_type ) {
			$post_type = 'post';
		}

		$taxonomy = sanitize_key( $raw['taxonomy'] ?? '' );
		if ( ! $taxonomy || ! taxonomy_exists( $taxonomy ) || ! is_object_in_taxonomy( $post_type, $taxonomy ) ) {
			$taxonomy = '';
		}

		$terms = $taxonomy ? array_values( array_unique( array_filter( array_map( 'absint', (array) ( $raw['terms'] ?? array() ) ) ) ) ) : array();

		// shelfgrid_blog/meta_keys: items of a switched-off module stay valid (they print nothing, or plain), so a saved list
		// never empties and falls back to another tier's meta.
		$meta_keys = (array) apply_filters( 'shelfgrid_blog/meta_keys', array_keys( Khobish_Helper::magnews_meta_fields() ) );
		$meta      = array_values( array_intersect( explode( ',', (string) ( $raw['meta'] ?? '' ) ), $meta_keys ) );

		$sizes = array_merge( get_intermediate_image_sizes(), array( 'full' ) );
		$img   = (string) ( $raw['img'] ?? '' );
		$img_r = (string) ( $raw['img_r'] ?? '' );
		$meta_r = array_values( array_intersect( explode( ',', (string) ( $raw['meta_r'] ?? '' ) ), $meta_keys ) );

		// Resolved second set; the third set (Magazine 19) falls back to it.
		$meta_r_s    = $meta_r ? implode( ',', $meta_r ) : implode( ',', $meta );
		$excerpt_r_s = '' === (string) ( $raw['excerpt_r'] ?? '' ) ? absint( $raw['excerpt'] ?? 0 ) : absint( $raw['excerpt_r'] );
		$img_r_s     = in_array( $img_r, $sizes, true ) ? $img_r : ( in_array( $img, $sizes, true ) ? $img : 'medium_large' );
		$img_s       = (string) ( $raw['img_s'] ?? '' );
		$meta_s      = array_values( array_intersect( explode( ',', (string) ( $raw['meta_s'] ?? '' ) ), $meta_keys ) );

		$orderby = (string) ( $raw['orderby'] ?? 'date' );
		$pagi    = (string) ( $raw['pagi_type'] ?? 'prev_next' );
		$style   = (string) ( $raw['style'] ?? 'style_one' );

		return array(
			'post_type' => $post_type,
			'taxonomy'  => $taxonomy,
			'terms'     => $terms,
			'per_page'  => min( 50, max( 1, absint( $raw['per_page'] ?? 6 ) ) ),
			'offset'    => absint( $raw['offset'] ?? 0 ),
			'orderby'   => in_array( $orderby, self::ORDERBY, true ) ? $orderby : 'date',
			'order'     => 'ASC' === strtoupper( (string) ( $raw['order'] ?? 'DESC' ) ) ? 'ASC' : 'DESC',
			'pagi_type' => in_array( $pagi, self::PAGI_TYPES, true ) ? $pagi : 'prev_next',
			'pagi_count' => in_array( $raw['pagi_count'] ?? '', array( true, 1, '1', 'yes', 'true' ), true ),
			'style'     => ( in_array( $style, self::STYLES, true ) || preg_match( self::FGRID, $style ) ) ? $style : 'style_one',
			'meta'      => implode( ',', $meta ),
			'excerpt'   => absint( $raw['excerpt'] ?? 0 ),
			'img'       => in_array( $img, $sizes, true ) ? $img : 'medium_large',
			'meta_r'    => $meta_r_s,
			'excerpt_r' => $excerpt_r_s,
			'img_r'     => $img_r_s,
			'meta_s'    => $meta_s ? implode( ',', $meta_s ) : $meta_r_s,
			'excerpt_s' => '' === (string) ( $raw['excerpt_s'] ?? '' ) ? $excerpt_r_s : absint( $raw['excerpt_s'] ),
			'img_s'     => in_array( $img_s, $sizes, true ) ? $img_s : $img_r_s,
			// AJAX sends booleans back as strings ('true' / 'false').
			'num_pad'   => in_array( $raw['num_pad'] ?? '', array( true, 1, '1', 'yes', 'true' ), true ),
			'break'     => min( 50, absint( $raw['break'] ?? 0 ) ),
			'tiles_all' => in_array( $raw['tiles_all'] ?? '', array( true, 1, '1', 'yes', 'true' ), true ),
			'param'     => preg_replace( '/[^a-z0-9]/', '', strtolower( (string) ( $raw['param'] ?? 'neg' ) ) ),
			'arc'       => \SHELFGRID_BC\Query::sanitize_archive( $raw['arc'] ?? array() ),
			'pro'       => Pro_Badge::enabled() ? Pro_Badge::sanitize_config( $raw['pro'] ?? null ) : null,
		);
	}

	/* ------------------------------------------------------------------
	 * Query
	 * ---------------------------------------------------------------- */

	/**
	 * WP_Query args for one page of one tab.
	 *
	 * @param array      $opts  Normalised options.
	 * @param string|int $term  Active tab: 'all' or a term id.
	 * @param int        $paged 1-based page.
	 * @return array
	 */
	public static function query_args( array $opts, $term, $paged ) {
		$paged = max( 1, absint( $paged ) );

		$args = array(
			'post_type'           => $opts['post_type'],
			'post_status'         => 'publish',
			'posts_per_page'      => $opts['per_page'],
			'offset'              => ( ( $paged - 1 ) * $opts['per_page'] ) + $opts['offset'],
			'orderby'             => $opts['orderby'],
			'order'               => $opts['order'],
			'ignore_sticky_posts' => true,
		);

		// "All" = every selected term (or no constraint when none are picked).
		$terms = ( 'all' === (string) $term || '' === (string) $term ) ? $opts['terms'] : array( absint( $term ) );

		if ( $opts['taxonomy'] && $terms ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => $opts['taxonomy'],
					'field'    => 'term_id',
					'terms'    => $terms,
				),
			);
		}

		// Archive mode: the archive's own term replaces the picked terms; a filter tab still narrows it.
		if ( ! empty( $opts['arc'] ) ) {
			$tab  = ! empty( $args['tax_query'] ) && ! ( 'all' === (string) $term || '' === (string) $term ) ? $args['tax_query'] : array();
			$args = \SHELFGRID_BC\Query::apply_archive( $args, $opts['arc'] );
			if ( $tab && ! empty( $args['tax_query'] ) && $args['tax_query'] !== $tab ) {
				$args['tax_query'] = array_merge( array( 'relation' => 'AND' ), $args['tax_query'], $tab ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			}
		}

		return $args;
	}

	/**
	 * Pages available for an offset-based query (WP's own max_num_pages
	 * ignores the offset).
	 *
	 * @param \WP_Query $query Query.
	 * @param array     $opts  Normalised options.
	 * @return int
	 */
	public static function max_pages( \WP_Query $query, array $opts ) {
		$available = max( 0, (int) $query->found_posts - $opts['offset'] );
		return $available < 1 ? 1 : (int) ceil( $available / $opts['per_page'] );
	}

	/**
	 * Position of the loop's current post across all pages (1-based), for the
	 * numbered Trending templates: page 2 of 5-per-page starts at 6.
	 *
	 * @param \WP_Query $query Query (inside the loop).
	 * @param array     $opts  Normalised options.
	 * @return string
	 */
	public static function item_number( \WP_Query $query, array $opts ) {
		$n = max( 0, (int) $query->get( 'offset' ) - $opts['offset'] ) + $query->current_post + 1;
		return $opts['num_pad'] ? sprintf( '%02d', $n ) : (string) $n;
	}

	/**
	 * Current page from the URL, for number pagination.
	 *
	 * @param array $opts Normalised options (uses 'param').
	 * @return int
	 */
	public static function url_paged( array $opts ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only pagination param.
		return isset( $_GET[ $opts['param'] ] ) ? max( 1, absint( wp_unslash( $_GET[ $opts['param'] ] ) ) ) : 1;
	}

	/* ------------------------------------------------------------------
	 * Markup
	 * ---------------------------------------------------------------- */

	/**
	 * Item markup from loop/grid/{style}.php.
	 *
	 * @param \WP_Query $wp_query Query.
	 * @param array     $opts     Normalised options.
	 * @return string
	 */
	public static function render_items( \WP_Query $wp_query, array $opts ) {
		$template = preg_match( self::FGRID, $opts['style'] )
			? SHELFGRID_BLOG_PATH . 'loop/grid/fgrid_parts.php'
			: Khobish_Helper::get_style_template( SHELFGRID_BLOG_PATH . 'loop/grid', $opts['style'] );
		if ( ! $template ) {
			return '';
		}
		// The block's Pro badge settings (also on AJAX pages, where no block renders).
		Pro_Badge::push( $opts['pro'] ?? null );
		ob_start();
		try {
			include $template;
		} finally {
			$html = ob_get_clean();
			Pro_Badge::pop();
		}
		return $html;
	}

	/**
	 * Inner markup of the pagination bar for a page.
	 *
	 * @param array $opts      Normalised options.
	 * @param int   $paged     Current page.
	 * @param int   $max_pages Total pages.
	 * @return string
	 */
	public static function render_pagination( array $opts, $paged, $max_pages ) {
		$type = $opts['pagi_type'];
		if ( 'none' === $type ) {
			return '';
		}

		ob_start();

		if ( 'prev_next' === $type ) {
			?>
			<a href="#" class="sgb-grid-prev<?php echo $paged <= 1 ? ' inactive' : ''; ?>"><?php esc_html_e( 'Prev', 'shelfgrid' ); ?></a>
			<a href="#" class="sgb-grid-next<?php echo $paged >= $max_pages ? ' inactive' : ''; ?>"><?php esc_html_e( 'Next', 'shelfgrid' ); ?></a>
			<?php
		} elseif ( 'load_more' === $type || 'infinite' === $type ) {
			?>
			<a href="#" class="sgb-grid-next sgb-grid-loadmore<?php echo $paged >= $max_pages ? ' inactive' : ''; ?>"><?php esc_html_e( 'Load more', 'shelfgrid' ); ?></a>
			<span class="sgb-grid-spinner" aria-hidden="true"></span>
			<?php
		} else {
			// paginate_links() gives the windowed "1 2 … 5 6 7 … 20" list. Links carry
			// ?{param}=N: page-reload numbers follow them, AJAX numbers read N off them.
			$big  = 2147483647;
			$base = str_replace( (string) $big, '%#%', add_query_arg( $opts['param'], $big ) );

			echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- paginate_links returns safe markup.
				array(
					'base'      => $base,
					'format'    => '',
					'current'   => max( 1, (int) $paged ),
					'total'     => max( 1, (int) $max_pages ),
					'mid_size'  => 1,
					'end_size'  => 1,
					'prev_text' => '&lsaquo;',
					'next_text' => '&rsaquo;',
				)
			);

			if ( ! empty( $opts['pagi_count'] ) ) {
				printf(
					'<span class="sgb-grid-pages">%s</span>',
					/* translators: 1: current page, 2: number of pages. */
					esc_html( sprintf( __( 'Page %1$d of %2$d', 'shelfgrid' ), max( 1, (int) $paged ), max( 1, (int) $max_pages ) ) )
				);
			}
		}

		return ob_get_clean();
	}

	/* ------------------------------------------------------------------
	 * AJAX
	 * ---------------------------------------------------------------- */

	public static function ajax() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), self::NONCE ) ) {
			wp_send_json_error( 'bad_nonce', 403 );
		}

		$term  = isset( $_POST['term'] ) ? sanitize_text_field( wp_unslash( $_POST['term'] ) ) : 'all';
		$paged = isset( $_POST['page'] ) ? max( 1, absint( $_POST['page'] ) ) : 1;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- normalised below.
		$opts = self::normalize_opts( isset( $_POST['opts'] ) ? wp_unslash( $_POST['opts'] ) : array() );

		$query     = new \WP_Query( self::query_args( $opts, $term, $paged ) );
		$max_pages = self::max_pages( $query, $opts );

		wp_send_json(
			array(
				'items'      => self::render_items( $query, $opts ),
				'page'       => $paged,
				'max_pages'  => $max_pages,
				// Swap-type controls are re-rendered; append types keep their button and
				// page-reload numbers keep their real links.
				'pagination' => in_array( $opts['pagi_type'], array( 'prev_next', 'numbers' ), true )
					? self::render_pagination( $opts, $paged, $max_pages )
					: '',
			)
		);
	}
}
