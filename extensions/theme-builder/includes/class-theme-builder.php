<?php
/**
 * Theme Builder (Elementor Pro-style): block-editor templates
 * for the site Header, Footer, Single and Archive locations, plus WooCommerce's Single Product
 * and Product Archive, shown by display conditions.
 *
 *   CPT          shelfgrid_template (ShelfGrid → Theme Builder), built in the block editor
 *   meta         _shelfgrid_tb_type        header | footer | single | archive | single_product | product_archive
 *                _shelfgrid_tb_conditions  [ { type: include|exclude, name: <rule>, ids: int[] } ]  (class-conditions.php)
 *                _shelfgrid_qv_preview    product the editor (and the template's own preview) shows
 *   Active       = published; drafts never display.
 *   Settings     Type + Display Conditions are edited in a popup on the list screen
 *                (Display Conditions column), not on the template's edit screen.
 *   View on site a list-row action (and a button in the edit screen's Preview box) opening a real
 *                page the conditions send to the template (class-live-link.php); "Preview template"
 *                is the template on its own.
 *
 * Front end: the winning template per location is resolved and rendered once,
 * on wp_enqueue_scripts, so its block styles and post CSS load in <head>.
 * Header / Footer replace the theme's via get_header / get_footer (the theme's
 * own header.php / footer.php output is swallowed); the body types replace the
 * page body through template_include (templates/location.php keeps the header and
 * footer around it). Blocks get the viewed post as context (postId / postType),
 * and the viewed post is set up as the global post, so on a product page the global
 * $product is that product: the Quick View blocks (gallery, title, price, add to cart …)
 * and WooCommerce's own blocks (breadcrumbs, notices, product details) show it. The product
 * card blocks' Theme Builder switch (Product_Query) shows the archive's own products or the
 * viewed product's related products / upsells / cross-sells.
 *
 * WooCommerce: Single Product templates are used on product pages and Product Archive
 * templates on the shop, product category / tag / attribute archives and product search;
 * Single and Archive templates never apply there. Product JSON-LD, notices and the
 * div.product wrapper WooCommerce's own templates would print are kept (location.php).
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Theme_Builder;

use SHELFGRID\Quick_View;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-conditions.php';
require_once __DIR__ . '/class-starter.php';
require_once __DIR__ . '/class-live-link.php';

class Theme_Builder {

	const CPT       = 'shelfgrid_template';
	const META_TYPE = '_shelfgrid_tb_type';
	const META_COND = '_shelfgrid_tb_conditions';
	const NONCE     = 'shelfgrid_tb_save';
	const MENU      = 'shelfgrid';
	const LOCATIONS = [ 'header', 'footer', 'single', 'archive', 'single_product', 'product_archive' ];
	/** Body locations, most specific first: the first one with a template replaces the page body. */
	const BODY      = [ 'single_product', 'product_archive', 'single', 'archive' ];

	/** @var self|null */
	private static $instance;

	/** @var array location => template id (0 = none), resolved once per request. */
	private $resolved = [];

	/** @var array location => rendered HTML. */
	private $rendered = [];

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', [ $this, 'register_cpt' ] );

		// Admin: Type + conditions are edited in a popup on the list screen.
		add_action( 'admin_menu', [ $this, 'admin_menu' ], 25 );
		add_filter( 'parent_file', [ $this, 'parent_file' ] );
		add_filter( 'submenu_file', [ $this, 'submenu_file' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'admin_assets' ] );
		add_action( 'admin_footer', [ $this, 'render_dialog' ] );
		add_action( 'wp_ajax_shelfgrid_tb_save', [ $this, 'ajax_save' ] );
		add_action( 'wp_ajax_shelfgrid_tb_search', [ $this, 'ajax_search' ] );
		add_filter( 'manage_' . self::CPT . '_posts_columns', [ $this, 'columns' ] );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', [ $this, 'column' ], 10, 2 );
		add_filter( 'post_row_actions', [ $this, 'row_actions' ], 10, 2 );
		add_filter( 'views_edit-' . self::CPT, [ $this, 'type_tabs' ] );
		add_action( 'pre_get_posts', [ $this, 'filter_list_by_type' ] );
		add_action( 'add_meta_boxes_' . self::CPT, [ $this, 'meta_box' ] );
		add_action( 'save_post_' . self::CPT, [ $this, 'save_meta' ] );

		// Front end.
		add_action( 'wp_enqueue_scripts', [ $this, 'prepare' ], 5 );
		add_action( 'get_header', [ $this, 'replace_header' ] );
		add_action( 'get_footer', [ $this, 'replace_footer' ] );
		add_filter( 'template_include', [ $this, 'template_include' ], 20 );
		add_action( 'template_redirect', [ $this, 'track_product_view' ], 20 );

		// Runs later in the same after_setup_theme pass that created this instance (priority 20).
		add_action( 'after_setup_theme', [ $this, 'declare_woocommerce_support' ], 100 );
		add_filter( 'woocommerce_get_block_types', [ $this, 'woo_template_blocks' ] );
	}

	/**
	 * WooCommerce leaves its template-only blocks (Breadcrumbs, Catalog Sorting, Results Count,
	 * Product Reviews) unregistered on post.php / post-new.php, so a template using them shows
	 * "Your site doesn't include support for …". Templates are templates: register them there.
	 *
	 * @param string[] $types WooCommerce block type class names.
	 * @return string[]
	 */
	public function woo_template_blocks( $types ) {
		global $pagenow;
		if ( ! in_array( $pagenow, [ 'post.php', 'post-new.php' ], true ) ) {
			return $types;
		}
		// phpcs:disable WordPress.Security.NonceVerification -- only reads which screen this is.
		$id   = absint( $_GET['post'] ?? $_POST['post_ID'] ?? 0 );
		$type = $id ? get_post_type( $id ) : sanitize_key( wp_unslash( $_GET['post_type'] ?? '' ) );
		// phpcs:enable
		if ( self::CPT !== $type ) {
			return $types;
		}
		foreach ( [ 'Breadcrumbs', 'CatalogSorting', 'ProductResultsCount', 'ProductReviews' ] as $block ) {
			// WooCommerce's exclusion list names blocks some versions don't have (ProductReviews): a missing class is fatal.
			if ( ! in_array( $block, $types, true ) && class_exists( 'Automattic\\WooCommerce\\Blocks\\BlockTypes\\' . $block ) ) {
				$types[] = $block;
			}
		}
		return $types;
	}

	/**
	 * A classic theme that never calls add_theme_support( 'woocommerce' ) puts WooCommerce in
	 * "unsupported theme" mode: the product archive is switched off (has_archive false), so
	 * /shop/ is an ordinary page whose content gets the products, and a Product Archive
	 * template finds no products in the main query. Declaring support here gives every theme
	 * the real archive (WooCommerce flushes the rewrite rules when the flag changes).
	 */
	public function declare_woocommerce_support() {
		if ( ! current_theme_supports( 'woocommerce' ) && ! wp_is_block_theme() ) {
			add_theme_support( 'woocommerce' );
		}
	}

	/* ------------------------------------------------------------------ */
	/* CPT                                                                */
	/* ------------------------------------------------------------------ */

	public function register_cpt() {
		register_post_type(
			self::CPT,
			[
				'labels'              => [
					'name'          => 'Theme Builder',
					'singular_name' => 'Template',
					'add_new'       => 'Add New Template',
					'add_new_item'  => 'Add New Template',
					'edit_item'     => 'Edit Template',
					'all_items'     => 'Theme Builder',
					'menu_name'     => 'Theme Builder',
				],
				'public'              => true,  // viewable, for previewing a template on its own.
				'publicly_queryable'  => true,
				'exclude_from_search' => true,
				'show_in_nav_menus'   => false,
				'show_ui'             => true,
				'show_in_menu'        => false, // added under ShelfGrid by admin_menu().
				'show_in_rest'        => true,  // block editor.
				'supports'            => [ 'title', 'editor', 'revisions' ],
				'rewrite'             => [ 'slug' => 'shelfgrid-template' ],
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
			]
		);
		register_post_meta( self::CPT, self::META_TYPE, [ 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => [ $this, 'can_edit' ] ] );
	}

	public function can_edit() {
		return current_user_can( 'edit_pages' );
	}

	/** @return array type => label. */
	public static function types() {
		return [
			'header'          => 'Header',
			'footer'          => 'Footer',
			'single'          => 'Single',
			'archive'         => 'Archive',
			'single_product'  => 'Single Product',
			'product_archive' => 'Product Archive',
		];
	}

	/** @return string Template type of a template ('' when never configured). */
	public static function type_of( $post_id ) {
		$type = (string) get_post_meta( $post_id, self::META_TYPE, true );
		return isset( self::types()[ $type ] ) ? $type : '';
	}

	/* ---- Menu: ShelfGrid → Theme Builder ---- */

	public function admin_menu() {
		add_submenu_page( self::MENU, 'Theme Builder', 'Theme Builder', 'edit_pages', 'edit.php?post_type=' . self::CPT );
	}

	private function is_template_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && self::CPT === $screen->post_type;
	}

	/** Keeps ShelfGrid open and highlighted on the list and edit screens. */
	public function parent_file( $file ) {
		return $this->is_template_screen() ? self::MENU : $file;
	}

	public function submenu_file( $file ) {
		return $this->is_template_screen() ? 'edit.php?post_type=' . self::CPT : $file;
	}

	/* ------------------------------------------------------------------ */
	/* Admin: conditions popup (list screen), list columns, search       */
	/* ------------------------------------------------------------------ */

	/**
	 * Popup markup and the data its script needs. Printed once, on the Theme Builder list screen.
	 */
	public function render_dialog() {
		$screen = get_current_screen();
		if ( ! $screen || 'edit' !== $screen->base || self::CPT !== $screen->post_type ) {
			return;
		}
		$groups = [];
		foreach ( array_keys( self::types() ) as $type ) {
			$groups[ $type ] = Conditions::groups_for_type( $type );
		}
		?>
		<dialog id="shelfgrid-tb-dialog" class="shelfgrid-tb-dialog" aria-labelledby="shelfgrid-tb-dialog-title">
			<div class="shelfgrid-tb-dialog-head">
				<h2 id="shelfgrid-tb-dialog-title">Template Settings &amp; Display Conditions</h2>
				<button type="button" class="shelfgrid-tb-dialog-close" aria-label="Close">×</button>
			</div>
			<div class="shelfgrid-tb-dialog-body">
				<p class="shelfgrid-tb-dialog-name"><strong id="shelfgrid-tb-dialog-name"></strong> <span class="description" id="shelfgrid-tb-dialog-status"></span></p>
				<p class="shelfgrid-tb-field">
					<label for="shelfgrid-tb-type"><strong>Template Type</strong></label>
					<select id="shelfgrid-tb-type">
						<?php foreach ( self::types() as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<span class="description">Header / Footer replace the theme's; the other types replace the page body (404 and search results are Single / Archive conditions). Single Product and Product Archive are for WooCommerce product pages, the shop and product categories; an empty template of those types gets a starter layout when you save.</span>
				</p>
				<p><strong>Display Conditions</strong> <span class="description">Where should this template show? Include and exclude rules, like Elementor; exclusions win. When several templates match, the most specific one is used.</span></p>
				<div id="shelfgrid-tb-conditions"></div>
			</div>
			<div class="shelfgrid-tb-dialog-foot">
				<span class="shelfgrid-tb-dialog-msg" aria-live="polite"></span>
				<button type="button" class="button shelfgrid-tb-dialog-cancel">Cancel</button>
				<button type="button" class="button button-primary shelfgrid-tb-dialog-save">Save</button>
			</div>
		</dialog>
		<script type="application/json" id="shelfgrid-tb-data"><?php
			echo wp_json_encode( // phpcs:ignore WordPress.Security.EscapeOutput -- JSON.
				[
					'catalogue'   => Conditions::get_catalogue(),
					'groups'      => $groups,
					'defaults'    => self::default_rules(),
					'ajax'        => admin_url( 'admin-ajax.php' ),
					'searchNonce' => wp_create_nonce( 'shelfgrid_tb_search' ),
					'saveNonce'   => wp_create_nonce( self::NONCE ),
				],
				JSON_HEX_TAG | JSON_HEX_AMP
			);
		?></script>
		<?php
	}

	/** @return array type => the rule a template of that type starts with. */
	private static function default_rules() {
		return [
			'header'          => 'general',
			'footer'          => 'general',
			'single'          => 'singular',
			'archive'         => 'archive',
			'single_product'  => 'singular:product',
			'product_archive' => 'product_archive',
		];
	}

	/** @return array|null [ label, object, sub ] for a rule name. */
	private function rule_def( array $catalogue, $name ) {
		foreach ( $catalogue as $rules ) {
			if ( isset( $rules[ $name ] ) ) {
				return $rules[ $name ];
			}
		}
		return null;
	}

	/** @return string Display name of a specific item. */
	private function item_label( $object, $id ) {
		if ( 'terms' === $object ) {
			$t = get_term( $id );
			return $t && ! is_wp_error( $t ) ? $t->name : '#' . $id;
		}
		if ( 'users' === $object ) {
			$u = get_userdata( $id );
			return $u ? $u->display_name : '#' . $id;
		}
		$title = get_the_title( $id );
		return '' !== $title ? $title : '#' . $id;
	}

	/**
	 * Popup state for one template (Type, conditions, chip labels). Read by the
	 * Display Conditions column's edit button.
	 *
	 * @param int   $post_id   Template id.
	 * @param array $catalogue Conditions::get_catalogue().
	 * @return array
	 */
	private function dialog_config( $post_id, array $catalogue ) {
		$type = self::type_of( $post_id );
		$rows = Conditions::sanitize( get_post_meta( $post_id, self::META_COND, true ) );

		// Labels for the chosen specific items, so the chips show names, not ids.
		$labels = [];
		foreach ( $rows as $row ) {
			$def = $this->rule_def( $catalogue, $row['name'] );
			foreach ( $row['ids'] as $id ) {
				$labels[ $row['name'] . ':' . $id ] = $this->item_label( $def ? $def[1] : '', $id );
			}
		}

		// Never configured (a new template): Header, Entire Site.
		if ( '' === $type ) {
			$type = 'header';
			if ( ! $rows ) {
				$rows = [ [ 'type' => 'include', 'name' => 'general', 'ids' => [] ] ];
			}
		}

		return [
			'id'     => $post_id,
			'title'  => get_the_title( $post_id ),
			'status' => get_post_status( $post_id ),
			'type'   => $type,
			'rows'   => $rows,
			'labels' => (object) $labels,
		];
	}

	/**
	 * Popup "Save": Type + Display Conditions of one template, then the list reloads.
	 */
	public function ajax_save() {
		check_ajax_referer( self::NONCE, 'nonce' );
		$id = absint( $_POST['id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification -- checked above.
		if ( ! $id || self::CPT !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_send_json_error( null, 403 );
		}
		$type = sanitize_key( wp_unslash( $_POST['type'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$rows = json_decode( wp_unslash( $_POST['conditions'] ?? '[]' ), true ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- sanitized in store().
		$this->store( $id, $type, is_array( $rows ) ? $rows : [] );
		$this->maybe_seed( $id );
		wp_send_json_success( [ 'id' => $id ] );
	}

	/**
	 * @param int    $post_id Template id.
	 * @param string $type    A types() key (anything else becomes header).
	 * @param array  $rows    Raw conditions rows.
	 */
	private function store( $post_id, $type, array $rows ) {
		update_post_meta( $post_id, self::META_TYPE, isset( self::types()[ $type ] ) ? $type : 'header' );
		update_post_meta( $post_id, self::META_COND, Conditions::sanitize( $rows ) );
	}

	/** An empty Single Product / Product Archive template gets the starter layout (Starter::content()). */
	private function maybe_seed( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || '' !== trim( $post->post_content ) ) {
			return;
		}
		$content = Starter::content( self::type_of( $post_id ) );
		if ( '' !== $content ) {
			wp_update_post( wp_slash( [ 'ID' => $post_id, 'post_content' => $content ] ) );
		}
	}

	public function admin_assets() {
		$screen = get_current_screen();
		if ( ! $screen || 'edit' !== $screen->base || self::CPT !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'shelfgrid-tb-admin', SHELFGRID_TB_URL . 'includes/assets/admin.css', [], SHELFGRID_VERSION );
		wp_enqueue_script( 'shelfgrid-tb-admin', SHELFGRID_TB_URL . 'includes/assets/admin.js', [], SHELFGRID_VERSION, true );
	}

	/** Specific-items search for the conditions picker: posts / terms / users. */
	public function ajax_search() {
		check_ajax_referer( 'shelfgrid_tb_search', 'nonce' );
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_send_json_error( null, 403 );
		}
		$object = sanitize_key( wp_unslash( $_GET['object'] ?? '' ) );
		$sub    = sanitize_key( wp_unslash( $_GET['sub'] ?? '' ) );
		$q      = sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) );
		$out    = [];

		if ( 'terms' === $object && taxonomy_exists( $sub ) ) {
			foreach ( get_terms( [ 'taxonomy' => $sub, 'search' => $q, 'number' => 20, 'hide_empty' => false ] ) as $t ) {
				$out[] = [ 'id' => $t->term_id, 'text' => $t->name ];
			}
		} elseif ( 'users' === $object ) {
			foreach ( get_users( [ 'search' => '*' . $q . '*', 'number' => 20, 'capability' => 'edit_posts' ] ) as $u ) {
				$out[] = [ 'id' => $u->ID, 'text' => $u->display_name ];
			}
		} elseif ( 'posts' === $object && post_type_exists( $sub ) ) {
			foreach ( get_posts( [ 'post_type' => $sub, 's' => $q, 'numberposts' => 20, 'post_status' => [ 'publish', 'private', 'draft' ] ] ) as $p ) {
				$out[] = [ 'id' => $p->ID, 'text' => get_the_title( $p ) ? get_the_title( $p ) : '#' . $p->ID ];
			}
		}
		wp_send_json_success( $out );
	}

	public function columns( $cols ) {
		$new = [];
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['shelfgrid_tb_type']       = 'Type';
				$new['shelfgrid_tb_conditions'] = 'Display Conditions';
			}
		}
		return $new;
	}

	public function column( $col, $post_id ) {
		if ( 'shelfgrid_tb_type' === $col ) {
			echo esc_html( self::types()[ self::type_of( $post_id ) ] ?? '—' );
			echo 'publish' === get_post_status( $post_id ) ? ' <span class="shelfgrid-tb-badge is-on">Active</span>' : ' <span class="shelfgrid-tb-badge">Inactive</span>';
		}
		if ( 'shelfgrid_tb_conditions' === $col ) {
			$cat   = Conditions::get_catalogue();
			$rows  = Conditions::sanitize( get_post_meta( $post_id, self::META_COND, true ) );
			$parts = [];
			foreach ( $rows as $row ) {
				$def     = $this->rule_def( $cat, $row['name'] );
				$label   = $def ? $def[0] : $row['name'];
				$items   = array_map( function ( $id ) use ( $def ) { return $this->item_label( $def ? $def[1] : '', $id ); }, $row['ids'] );
				$parts[] = '<span class="shelfgrid-tb-cond is-' . esc_attr( $row['type'] ) . '">' . ( 'exclude' === $row['type'] ? 'Exclude: ' : '' ) . esc_html( $label . ( $items ? ': ' . implode( ', ', $items ) : '' ) ) . '</span>';
			}
			echo '<div class="shelfgrid-tb-conds-cell">';
			echo $parts ? implode( ' ', $parts ) : '<span class="description">None (not displayed)</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
			echo '<button type="button" class="shelfgrid-tb-edit" data-config="' . esc_attr( wp_json_encode( $this->dialog_config( $post_id, $cat ) ) ) . '" aria-label="Edit display conditions" title="Edit display conditions">';
			echo '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></svg>';
			echo '</button></div>';
		}
	}

	/**
	 * Row actions: "View" (the template on its own, on its preview product) becomes "Preview",
	 * and "View on site" opens a real page the display conditions send to this template (Live_Link).
	 */
	public function row_actions( $actions, $post ) {
		if ( self::CPT !== $post->post_type ) {
			return $actions;
		}
		foreach ( [ 'view', 'preview' ] as $k ) {
			if ( isset( $actions[ $k ] ) ) {
				$actions[ $k ] = preg_replace( '/>[^<]*<\/a>$/', '>Preview template</a>', $actions[ $k ] );
			}
		}
		$link = Live_Link::get( $post->ID );
		$live = $link
			? '<a href="' . esc_url( $link[0] ) . '" target="_blank" rel="noopener" title="' . esc_attr( ( 'publish' === $post->post_status ? 'Shown on ' : 'Would show on ' ) . $link[1] ) . '">View on site: ' . esc_html( $link[1] ) . '</a>'
			: '<span class="description">Not shown on any page</span>';
		$out  = [];
		foreach ( $actions as $k => $v ) {
			$out[ $k ] = $v;
			if ( 'edit' === $k ) {
				$out['shelfgrid_tb_live'] = $live;
			}
		}
		if ( ! isset( $out['shelfgrid_tb_live'] ) ) {
			$out['shelfgrid_tb_live'] = $live;
		}
		return $out;
	}

	/** "All | Header | Footer | … | Product Archive" tabs on the list screen. */
	public function type_tabs( $views ) {
		$current = sanitize_key( $_GET['shelfgrid_tb_type'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		foreach ( self::types() as $k => $label ) {
			$url                      = add_query_arg( [ 'post_type' => self::CPT, 'shelfgrid_tb_type' => $k ], admin_url( 'edit.php' ) );
			$views[ 'shelfgrid_tb_' . $k ] = '<a href="' . esc_url( $url ) . '"' . ( $current === $k ? ' class="current"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		return $views;
	}

	public function filter_list_by_type( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || self::CPT !== $q->get( 'post_type' ) || empty( $_GET['shelfgrid_tb_type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$q->set( 'meta_key', self::META_TYPE );
		$q->set( 'meta_value', sanitize_key( $_GET['shelfgrid_tb_type'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	}

	/* ---- Edit screen: preview product ---- */

	public function meta_box() {
		add_meta_box( 'shelfgrid-tb-preview', 'Preview', [ $this, 'render_meta_box' ], self::CPT, 'side' );
	}

	public function render_meta_box( \WP_Post $post ) {
		wp_nonce_field( 'shelfgrid_tb_meta', 'shelfgrid_tb_meta_nonce' );
		$type     = self::types()[ self::type_of( $post->ID ) ] ?? 'not set';
		$preview  = (int) get_post_meta( $post->ID, Quick_View::META_PREVIEW, true );
		$products = get_posts( [ 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 100, 'orderby' => 'title', 'order' => 'ASC' ] );
		echo '<p>Type: <strong>' . esc_html( $type ) . '</strong> <span class="description">(set it with Display Conditions on the <a href="' . esc_url( admin_url( 'edit.php?post_type=' . self::CPT ) ) . '">Theme Builder</a> list)</span></p>';
		$link = Live_Link::get( $post->ID );
		echo $link
			? '<p><a class="button" href="' . esc_url( $link[0] ) . '" target="_blank" rel="noopener">View on site</a> <span class="description">' . esc_html( $link[1] ) . '</span></p>'
			: '<p class="description">Its display conditions reach no page yet.</p>';
		echo '<p><label for="shelfgrid-tb-preview-product"><strong>Preview product</strong></label><br>';
		echo '<select id="shelfgrid-tb-preview-product" name="shelfgrid_tb_preview" style="width:100%"><option value="0">Newest product</option>';
		foreach ( $products as $p ) {
			echo '<option value="' . (int) $p->ID . '"' . selected( $preview, $p->ID, false ) . '>' . esc_html( get_the_title( $p ) ) . '</option>';
		}
		echo '</select></p><p class="description">The product blocks show it in the editor and when the template is previewed on its own. Save and reload to preview another product.</p>';
	}

	public function save_meta( $post_id ) {
		if ( ! isset( $_POST['shelfgrid_tb_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['shelfgrid_tb_meta_nonce'] ), 'shelfgrid_tb_meta' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( isset( $_POST['shelfgrid_tb_preview'] ) ) {
			update_post_meta( $post_id, Quick_View::META_PREVIEW, (int) $_POST['shelfgrid_tb_preview'] );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Front end                                                          */
	/* ------------------------------------------------------------------ */

	/** @return bool Is the location in play on this request at all? */
	private function location_applies( $location ) {
		$product_page    = function_exists( 'is_product' ) && is_product();
		$product_archive = Conditions::is_product_archive();
		switch ( $location ) {
			case 'single':
				return ( is_singular() || is_404() ) && ! $product_page;
			case 'archive':
				return ( is_archive() || is_search() || is_home() ) && ! $product_archive;
			case 'single_product':
				return $product_page;
			case 'product_archive':
				return $product_archive;
		}
		return true; // header, footer.
	}

	/**
	 * Winning template id for a location on this request (0 = none).
	 *
	 * @param string $location A LOCATIONS value.
	 * @return int
	 */
	public function get_template_id( $location ) {
		if ( array_key_exists( $location, $this->resolved ) ) {
			return $this->resolved[ $location ];
		}
		$this->resolved[ $location ] = 0;

		// A template viewed on its own shows only itself (no header / footer / body templates).
		if ( is_admin() || is_singular( self::CPT ) || is_embed() || is_feed() || ! $this->location_applies( $location ) ) {
			return 0;
		}

		$ids = get_posts(
			[
				'post_type'        => self::CPT,
				'post_status'      => 'publish',
				'numberposts'      => -1,
				'fields'           => 'ids',
				'orderby'          => 'date',
				'order'            => 'DESC', // newest first: wins ties.
				'meta_key'         => self::META_TYPE, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'       => $location, // phpcs:ignore WordPress.DB.SlowDBQuery
				'suppress_filters' => false,
			]
		);
		$best = -1;
		foreach ( $ids as $id ) {
			$score = Conditions::evaluate( Conditions::sanitize( get_post_meta( $id, self::META_COND, true ) ) );
			if ( $score > $best ) {
				$best                        = $score;
				$this->resolved[ $location ] = (int) $id;
			}
		}
		/**
		 * Filters the template chosen for a location.
		 *
		 * @param int    $id       Template id (0 = none).
		 * @param string $location A LOCATIONS value.
		 */
		$this->resolved[ $location ] = (int) apply_filters( 'shelfgridtb/template_id', $this->resolved[ $location ], $location );
		return $this->resolved[ $location ];
	}

	const RECENT_COOKIE = 'shelfgrid_recently_viewed';

	/**
	 * Products viewed in this browser, newest first: the product cards' "Recently viewed products"
	 * source (Product_Query). WooCommerce keeps such a list only while its own Recently Viewed
	 * widget is active, so this one is kept by the plugin (a cookie of up to 20 ids).
	 */
	public function track_product_view() {
		if ( ! function_exists( 'is_product' ) || ! is_product() || headers_sent() ) {
			return;
		}
		$id  = (int) get_queried_object_id();
		$ids = array_slice( array_merge( [ $id ], array_diff( self::recently_viewed(), [ $id ] ) ), 0, 20 );
		wc_setcookie( self::RECENT_COOKIE, implode( '|', $ids ), time() + 30 * DAY_IN_SECONDS );
	}

	/** @return int[] Recently viewed product ids, newest first (the request's own cookie). */
	public static function recently_viewed() {
		$raw = isset( $_COOKIE[ self::RECENT_COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::RECENT_COOKIE ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return array_values( array_unique( array_filter( array_map( 'absint', explode( '|', $raw ) ) ) ) );
	}

	/** @return string The body location replaced on this request ('' = the theme's body). */
	public function body_location() {
		foreach ( self::BODY as $location ) {
			if ( $this->get_template_id( $location ) ) {
				return $location;
			}
		}
		return '';
	}

	/**
	 * Render every location used on this request before wp_head, so block
	 * styles and the template's generated CSS are enqueued into <head>.
	 */
	public function prepare() {
		// The viewed post is the global post while templates render (WooCommerce's the_post
		// handler makes it the global $product too); restored after.
		$viewed = get_queried_object();
		if ( $viewed instanceof \WP_Post && ! is_singular( self::CPT ) ) {
			$GLOBALS['post'] = $viewed; // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- the main query's post.
			setup_postdata( $viewed );
		}
		if ( is_singular( self::CPT ) ) {
			// A template previewed on its own: product blocks show its preview product.
			$product = Quick_View::product();
			if ( $product ) {
				$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
			}
			$this->rendered['preview'] = $this->render_template( get_queried_object_id() );
		}
		foreach ( self::LOCATIONS as $location ) {
			// Only one body location renders: the one location.php prints.
			if ( in_array( $location, self::BODY, true ) && $location !== $this->body_location() ) {
				continue;
			}
			$id = $this->get_template_id( $location );
			if ( $id ) {
				$this->rendered[ $location ] = $this->render_template( $id );
			}
		}
		// WooCommerce prints Product JSON-LD from its single product summary, which a template replaces.
		if ( ! empty( $this->rendered['single_product'] ) && ! empty( $GLOBALS['product'] ) && $GLOBALS['product'] instanceof \WC_Product && isset( WC()->structured_data ) ) {
			WC()->structured_data->generate_product_data( $GLOBALS['product'] );
		}
		if ( $viewed instanceof \WP_Post ) {
			wp_reset_postdata();
		}
		if ( array_filter( $this->rendered ) ) {
			$this->enqueue_location_css();
		}
	}

	/**
	 * A sticky Container (position: sticky) only sticks while its parent scrolls past, and the
	 * location wrapper (<header>, <footer>) is exactly as tall as its content, so a sticky container
	 * inside it never stuck. When a sticky container is a direct child, the wrapper gives up its
	 * box (display: contents) and the container sticks to the page instead. Printed inline: it is
	 * one rule (plus a reset for the product wrapper), and only on requests that render a template.
	 * WooCommerce's blocks default to Wide alignment, which themes pull out with negative margins
	 * (Hello Elementor: -80px); inside a Container the Container sets the width, so that is undone.
	 */
	private function enqueue_location_css() {
		wp_register_style( 'shelfgrid-tb-frontend', false, [], SHELFGRID_VERSION );
		wp_enqueue_style( 'shelfgrid-tb-frontend' );
		wp_add_inline_style( 'shelfgrid-tb-frontend', '.shelfgrid-tb-header{position:relative}.shelfgrid-tb-location:has(>.shelfgrid-econ--sticky-yes){display:contents}.shelfgrid-tb-product.product{display:block;margin:0;float:none;width:auto}.shelfgrid-tb-location .shelfgrid-econ :is(.alignwide,.alignfull){width:auto;max-width:none;margin-inline:0}' );
	}

	/**
	 * @param int $id Template id.
	 * @return string Rendered blocks, with the viewed post as block context.
	 */
	public function render_template( $id ) {
		$post = get_post( $id );
		if ( ! $post ) {
			return '';
		}
		$context = [];
		$viewed  = get_queried_object();
		if ( $viewed instanceof \WP_Post ) {
			$context = [ 'postId' => $viewed->ID, 'postType' => $viewed->post_type ];
		}

		$html = '';
		foreach ( parse_blocks( $post->post_content ) as $parsed ) {
			if ( empty( $parsed['blockName'] ) ) {
				$html .= $parsed['innerHTML'];
				continue;
			}
			$html .= ( new \WP_Block( $parsed, $context ) )->render();
		}
		// The template's generated CSS goes after the block stylesheets its blocks just enqueued,
		// so its settings win over same-specificity block defaults.
		if ( class_exists( '\SHELFGRID_BC\Plugin' ) ) {
			\SHELFGRID_BC\Plugin::instance()->enqueue_post_css( $id );
		}
		return do_shortcode( $html );
	}

	/** @return string Rendered location ('' when no template applies). */
	public function get_location( $location ) {
		return $this->rendered[ $location ] ?? '';
	}

	/** Header: print ours, then swallow the theme's header.php (require_once makes the later load a no-op). */
	public function replace_header( $name ) {
		if ( null !== $name || ! $this->get_template_id( 'header' ) ) {
			return;
		}
		require __DIR__ . '/templates/header.php';
		$this->swallow( 'header.php', [ 'wp_head', 'wp_body_open' ] );
	}

	/** Footer: same trick with footer.php. */
	public function replace_footer( $name ) {
		if ( null !== $name || ! $this->get_template_id( 'footer' ) ) {
			return;
		}
		require __DIR__ . '/templates/footer.php';
		$this->swallow( 'footer.php', [ 'wp_footer' ] );
	}

	/**
	 * Loads the theme's file once into a discarded buffer, so get_header()/get_footer()
	 * won't print it (require_once makes their later load a no-op).
	 *
	 * The theme file calls wp_head() / wp_footer() again; those hooks are detached
	 * while it runs. A second wp_footer() would re-run core's on-demand block style
	 * capture (WP 6.9+ classic themes, wp_hoist_late_printed_styles()), overwrite the
	 * captured styles with nothing, and every block style enqueued while the page
	 * body rendered (sliders, info boxes …) would never be printed.
	 *
	 * @param string   $file  header.php | footer.php.
	 * @param string[] $hooks Actions to detach while the theme file runs.
	 */
	private function swallow( $file, array $hooks ) {
		global $wp_filter;
		$saved = [];
		foreach ( $hooks as $hook ) {
			if ( isset( $wp_filter[ $hook ] ) ) {
				$saved[ $hook ] = $wp_filter[ $hook ];
				unset( $wp_filter[ $hook ] );
			}
		}
		ob_start();
		locate_template( [ $file ], true, true );
		ob_end_clean();
		foreach ( $saved as $hook => $callbacks ) {
			$wp_filter[ $hook ] = $callbacks; // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- restoring what was detached above.
		}
	}

	/** Body templates (and a template previewed on its own) replace the page body. Runs after WooCommerce's template loader. */
	public function template_include( $template ) {
		if ( is_singular( self::CPT ) ) {
			return __DIR__ . '/templates/preview.php';
		}
		if ( $this->body_location() ) {
			return __DIR__ . '/templates/location.php';
		}
		return $template;
	}
}
