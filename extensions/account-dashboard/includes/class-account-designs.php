<?php
/**
 * Account Designs: the WooCommerce My Account endpoints designed in the block editor.
 *
 *   Designs    CPT shelfgrid_accdesign, under ShelfGrid → Account Designs, edited like a page.
 *              Any block works in them; the Account Endpoint Content block
 *              (shelfgrid/account-endpoint) prints WooCommerce's own content for the endpoint (the
 *              orders table, the address forms, …), so a design wraps it rather than rebuilding it.
 *   Assigning  Option shelfgrid_account_designs (endpoint => design id; 0 = WooCommerce's own
 *              screen). First run creates one design per endpoint and assigns it (like LessonKiln's
 *              student dashboard seeds one Dashboard Template per endpoint).
 *   Rendering  WooCommerce's woocommerce_account_content (the right-hand column of My Account; its
 *              navigation stays) is swapped for the assigned design of the current endpoint, else
 *              WooCommerce's own output.
 *
 * Endpoints: WooCommerce's account menu (minus Log out) plus Order details (view-order);
 * filter shelfgrid/account/endpoints.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Account_Designs {

	const CPT    = 'shelfgrid_accdesign';
	const OPTION = 'shelfgrid_account_designs';
	const SEEDED = 'shelfgrid_account_designs_seeded';
	/** Assignment key for My Account when logged out (login / register). */
	const LOGIN        = 'login';
	const SEEDED_LOGIN = 'shelfgrid_account_login_seeded';
	/** Assignment key for the lost / reset password screens (WooCommerce's lost-password endpoint). */
	const LOST        = 'lost-password';
	const SEEDED_LOST = 'shelfgrid_account_lost_seeded';
	/** Assignment key for the new account email's "set your password" screen (lost-password?action=newaccount). */
	const SET        = 'set-password';
	const SEEDED_SET = 'shelfgrid_account_set_seeded';
	/** Set once the Payment methods design is seeded (added after the first seeding). */
	const SEEDED_PM     = 'shelfgrid_account_pm_seeded';
	const SEEDED_ADD_PM = 'shelfgrid_account_add_pm_seeded';
	/** WooCommerce template => the lost-password screen it prints (the design's endpoint value). */
	const LOST_TEMPLATES = [
		'myaccount/form-lost-password.php'         => 'request',
		'myaccount/lost-password-confirmation.php' => 'sent',
		'myaccount/form-reset-password.php'        => 'reset',
	];

	/** @var string Endpoint being rendered by a design ('' = none), read by the Account Endpoint Content block. */
	private static $endpoint = '';

	/** @var string Value of that endpoint (order id, address type, page number). */
	private static $value = '';

	/** @var array Arguments WooCommerce passed to the template a design stands in for (reset key / login). */
	private static $args = [];

	public static function init() {
		add_action( 'init', [ __CLASS__, 'register' ] );
		add_action( 'admin_menu', [ __CLASS__, 'admin_menu' ], 21 );
		add_filter( 'parent_file', [ __CLASS__, 'parent_file' ] );
		add_filter( 'submenu_file', [ __CLASS__, 'submenu_file' ] );
		add_filter( 'manage_' . self::CPT . '_posts_columns', [ __CLASS__, 'columns' ] );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', [ __CLASS__, 'column' ], 10, 2 );
		add_action( 'admin_init', [ __CLASS__, 'maybe_seed' ] );
		add_action( 'admin_init', [ __CLASS__, 'maybe_seed_login' ], 11 );
		add_action( 'wp', [ __CLASS__, 'swap_account_content' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue' ], 20 );
	}

	/* ---------------------------------------------------------------------
	 * Endpoints and assignments.
	 * ------------------------------------------------------------------ */

	/** @return array<string,string> endpoint => label ('dashboard' is the account page itself). */
	public static function endpoints() {
		$items = function_exists( 'wc_get_account_menu_items' ) ? wc_get_account_menu_items() : [];
		unset( $items['customer-logout'] );
		$out = [];
		foreach ( $items as $endpoint => $label ) {
			$out[ $endpoint ] = wp_strip_all_tags( $label );
			if ( 'orders' === $endpoint ) {
				$out['view-order'] = __( 'Order details', 'shelfgrid' );
			}
		}
		if ( ! isset( $out['dashboard'] ) ) {
			$out = [ 'dashboard' => __( 'Dashboard', 'shelfgrid' ) ] + $out;
		}
		// WooCommerce drops Payment methods from the menu while no gateway saves cards; its design
		// slot stays, so it is ready when one does (after Addresses, WooCommerce's own spot).
		if ( ! isset( $out['payment-methods'] ) ) {
			$at  = array_search( 'edit-address', array_keys( $out ), true );
			$at  = false === $at ? count( $out ) : $at + 1;
			$out = array_slice( $out, 0, $at, true ) + [ 'payment-methods' => __( 'Payment methods', 'shelfgrid' ) ] + array_slice( $out, $at, null, true );
		}
		// Not in the menu: the form behind Payment methods' "Add payment method" button.
		$at  = array_search( 'payment-methods', array_keys( $out ), true ) + 1;
		$out = array_slice( $out, 0, $at, true ) + [ 'add-payment-method' => __( 'Add payment method', 'shelfgrid' ) ] + array_slice( $out, $at, null, true );
		// Not an endpoint: My Account for visitors who are not logged in (WooCommerce's form-login.php).
		$out[ self::LOGIN ] = __( 'Login & Register (logged out)', 'shelfgrid' );
		$out[ self::LOST ]  = __( 'Lost & Reset Password', 'shelfgrid' );
		$out[ self::SET ]   = __( 'Set Password (new account)', 'shelfgrid' );
		/**
		 * My Account endpoints that can get a design: endpoint => label.
		 *
		 * @param array $out Endpoints.
		 */
		return (array) apply_filters( 'shelfgrid/account/endpoints', $out );
	}

	/** @return array<string,int> endpoint => design id. */
	public static function assignments() {
		$saved = get_option( self::OPTION, [] );
		return is_array( $saved ) ? array_map( 'intval', $saved ) : [];
	}

	/** The published design assigned to an endpoint, 0 for WooCommerce's own screen. */
	public static function design_for( $endpoint ) {
		$id = (int) ( self::assignments()[ $endpoint ] ?? 0 );
		return $id && self::CPT === get_post_type( $id ) && 'publish' === get_post_status( $id ) ? $id : 0;
	}

	/** The endpoint being viewed on the My Account page: '' off it, 'dashboard' on the page itself. */
	public static function current_endpoint() {
		if ( ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
			return '';
		}
		global $wp;
		// WooCommerce shows lost / reset password to logged-in visitors too (set-password links).
		if ( isset( $wp->query_vars[ self::LOST ] ) ) {
			// The new account email's link (action=newaccount) gets its own design when one is assigned.
			return self::is_new_account_link() && self::design_for( self::SET ) ? self::SET : self::LOST;
		}
		if ( ! is_user_logged_in() ) {
			return self::LOGIN;
		}
		foreach ( array_keys( self::endpoints() ) as $endpoint ) {
			if ( 'dashboard' !== $endpoint && isset( $wp->query_vars[ $endpoint ] ) ) {
				return $endpoint;
			}
		}
		// An endpoint without a design row (a plugin's own…) stays WooCommerce's.
		foreach ( array_keys( (array) WC()->query->get_query_vars() ) as $endpoint ) {
			if ( isset( $wp->query_vars[ $endpoint ] ) ) {
				return '';
			}
		}
		return 'dashboard';
	}

	/** Is this lost-password view from the new account email's "set your password" link? */
	public static function is_new_account_link() {
		return isset( $_GET['action'] ) && 'newaccount' === $_GET['action']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen selector, as WooCommerce passes it.
	}

	/* ---------------------------------------------------------------------
	 * Front end.
	 * ------------------------------------------------------------------ */

	/** On a designed endpoint, the design takes over WooCommerce's account content column. */
	public static function swap_account_content() {
		$endpoint = self::current_endpoint();
		if ( ! $endpoint || ! self::design_for( $endpoint ) ) {
			return;
		}
		if ( self::LOGIN === $endpoint ) {
			// Logged out: WooCommerce prints myaccount/form-login.php; print the design instead.
			add_filter(
				'wc_get_template',
				static function ( $template, $name ) {
					return 'myaccount/form-login.php' === $name ? SHELFGRID_ACCOUNT_PATH . 'includes/templates/account-login-design.php' : $template;
				},
				20,
				2
			);
			return;
		}
		if ( self::LOST === $endpoint ) {
			// WooCommerce picks the screen (request / email sent / new password); print the design for each.
			add_filter(
				'wc_get_template',
				static function ( $template, $name ) {
					return isset( self::LOST_TEMPLATES[ $name ] ) ? SHELFGRID_ACCOUNT_PATH . 'includes/templates/account-lost-password-design.php' : $template;
				},
				20,
				2
			);
			return;
		}
		if ( self::SET === $endpoint ) {
			// New account link: the password form is the Set Password design; an expired link falls back
			// to WooCommerce's request form, printed by the Lost Password design when there is one.
			add_filter(
				'wc_get_template',
				static function ( $template, $name ) {
					if ( 'myaccount/form-reset-password.php' === $name ) {
						return SHELFGRID_ACCOUNT_PATH . 'includes/templates/account-set-password-design.php';
					}
					return isset( self::LOST_TEMPLATES[ $name ] ) && self::design_for( self::LOST ) ? SHELFGRID_ACCOUNT_PATH . 'includes/templates/account-lost-password-design.php' : $template;
				},
				20,
				2
			);
			return;
		}
		remove_action( 'woocommerce_account_content', 'woocommerce_account_content' );
		add_action( 'woocommerce_account_content', [ __CLASS__, 'render_current' ] );
		// A design with its own Account Navigation block replaces WooCommerce's menu column too.
		if ( self::design_has_nav( self::design_for( $endpoint ) ) ) {
			remove_action( 'woocommerce_account_navigation', 'woocommerce_account_navigation' );
			add_filter( 'body_class', static fn( $c ) => array_merge( $c, [ 'shelfgrid-account-own-nav' ] ) );
		}
	}

	/** Does a design hold the Account Navigation block? */
	public static function design_has_nav( $design ) {
		return $design && has_block( 'shelfgrid/account-nav', (string) get_post_field( 'post_content', $design ) );
	}

	public static function enqueue() {
		$endpoint = self::current_endpoint();
		$design   = $endpoint ? self::design_for( $endpoint ) : 0;
		if ( $design ) {
			wp_enqueue_style( 'shelfgrid-bc-container' );
			\SHELFGRID_BC\Plugin::instance()->enqueue_post_css( $design );
			if ( self::SET === $endpoint && self::design_for( self::LOST ) ) {
				// An expired set-password link shows the request form from the Lost Password design.
				\SHELFGRID_BC\Plugin::instance()->enqueue_post_css( self::design_for( self::LOST ) );
			}
			if ( self::design_has_nav( $design ) ) {
				// WooCommerce floats its content column beside its menu; without the menu it takes the full width.
				wp_register_style( 'shelfgrid-account-designs', false, [], SHELFGRID_VERSION );
				wp_enqueue_style( 'shelfgrid-account-designs' );
				wp_add_inline_style( 'shelfgrid-account-designs', '.shelfgrid-account-own-nav .woocommerce-MyAccount-content{float:none;width:100%}' );
			}
		}
	}

	/**
	 * The endpoint an Account Navigation block marks as current: the one being rendered or viewed,
	 * in the editor the one the design is assigned to. Order details count as Orders.
	 */
	public static function active_endpoint() {
		$endpoint = self::$endpoint ? self::$endpoint : self::current_endpoint();
		if ( '' === $endpoint ) {
			$endpoint = self::preview_endpoint();
		}
		return [ 'view-order' => 'orders', 'add-payment-method' => 'payment-methods' ][ $endpoint ] ?? $endpoint;
	}

	/**
	 * The value after the endpoint in the URL being rendered (edit-address/billing → "billing",
	 * view-order/327 → "327"); '' when there is none, and in the editor.
	 */
	public static function endpoint_value( $endpoint ) {
		return $endpoint === self::$endpoint ? (string) self::$value : '';
	}

	public static function render_current() {
		global $wp;
		$endpoint = self::current_endpoint();
		$design   = self::design_for( $endpoint );
		$value    = 'dashboard' === $endpoint ? '' : (string) ( $wp->query_vars[ $endpoint ] ?? '' );
		echo self::render( $design, $endpoint, $value ); // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks.
	}

	/** A design's blocks, with the endpoint its Account Endpoint Content block should print. */
	public static function render( $design, $endpoint, $value = '', $args = [] ) {
		$prev           = [ self::$endpoint, self::$value, self::$args ];
		self::$endpoint = $endpoint;
		self::$value    = $value;
		self::$args     = (array) $args;
		// The design is the global post while it renders, so WooCommerce links built from the
		// current page (wc_get_endpoint_url() without a permalink: delete / make default payment
		// method, plugins' actions) would point at the design. Point them at My Account.
		$link = static function ( $url, $post ) use ( $design ) {
			return $design && (int) $post->ID === (int) $design ? wc_get_page_permalink( 'myaccount' ) : $url;
		};
		add_filter( 'post_type_link', $link, 10, 2 );
		$html = '<div class="shelfgrid-account-design shelfgrid-account-design--' . esc_attr( $endpoint ) . '">' . Cart_Designs::render_design( $design ) . '</div>';
		remove_filter( 'post_type_link', $link, 10 );
		[ self::$endpoint, self::$value, self::$args ] = $prev;
		return $html;
	}

	/** Arguments of the WooCommerce template the design being rendered stands in for. */
	public static function template_args() {
		return self::$args;
	}

	/**
	 * WooCommerce's own content of an endpoint, what My Account prints without a design.
	 *
	 * @param string $endpoint '' = the one being rendered (or viewed); 'dashboard' = the welcome text.
	 */
	public static function native_content( $endpoint = '' ) {
		$value = self::$value;
		if ( '' === $endpoint ) {
			$endpoint = self::$endpoint ? self::$endpoint : self::current_endpoint();
		}
		if ( '' === $endpoint ) {
			$endpoint = self::preview_endpoint();
		}
		if ( $endpoint !== self::$endpoint ) {
			$value = '';
		}
		ob_start();
		if ( 'dashboard' === $endpoint ) {
			wc_get_template( 'myaccount/dashboard.php', [ 'current_user' => get_user_by( 'id', get_current_user_id() ) ] );
		} elseif ( 'view-order' === $endpoint && ! $value ) {
			// In the editor: the customer's latest order, else a note.
			$orders = wc_get_orders( [ 'customer_id' => get_current_user_id(), 'limit' => 1, 'return' => 'ids' ] );
			if ( $orders ) {
				do_action( 'woocommerce_account_view-order_endpoint', $orders[0] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
			} else {
				echo '<p>' . esc_html__( 'Order details show here for the order being viewed.', 'shelfgrid' ) . '</p>';
			}
		} elseif ( has_action( 'woocommerce_account_' . $endpoint . '_endpoint' ) ) {
			do_action( 'woocommerce_account_' . $endpoint . '_endpoint', $value ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
		}
		return ob_get_clean();
	}

	/** In the block editor: the endpoint the design being edited is assigned to, else the dashboard. */
	private static function preview_endpoint() {
		$id = (int) get_the_ID();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only preview context.
		$id = $id ? $id : ( isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0 );
		$hit = $id ? array_search( $id, self::assignments(), true ) : false;
		return false !== $hit ? (string) $hit : 'dashboard';
	}

	/* ---------------------------------------------------------------------
	 * Post type + admin list.
	 * ------------------------------------------------------------------ */

	public static function register() {
		register_post_type(
			self::CPT,
			[
				'labels'          => [
					'name'          => 'Account Designs',
					'singular_name' => 'Account Design',
					'menu_name'     => 'Account Designs',
					'all_items'     => 'Account Designs',
					'add_new'       => 'Add New Design',
					'add_new_item'  => 'Add New Account Design',
					'edit_item'     => 'Edit Account Design',
					'new_item'      => 'New Account Design',
					'not_found'     => 'No account designs yet.',
				],
				'description'     => 'My Account endpoints designed in the block editor.',
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => false, // added under ShelfGrid by admin_menu().
				'show_in_rest'    => true,
				'capability_type' => 'page',
				'map_meta_cap'    => true,
				'supports'        => [ 'title', 'editor', 'revisions' ],
				'template'        => [ [ 'shelfgrid/account-endpoint', [] ] ],
			]
		);
	}

	public static function admin_menu() {
		add_submenu_page( 'shelfgrid', 'Account Designs', 'Account Designs', 'edit_pages', 'edit.php?post_type=' . self::CPT );
	}

	private static function is_design_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && self::CPT === $screen->post_type;
	}

	public static function parent_file( $file ) {
		return self::is_design_screen() ? 'shelfgrid' : $file;
	}

	public static function submenu_file( $file ) {
		return self::is_design_screen() ? 'edit.php?post_type=' . self::CPT : $file;
	}

	public static function columns( $columns ) {
		$out = [];
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['shelfgrid_account_endpoint'] = 'Shown On';
			}
		}
		return $out;
	}

	public static function column( $column, $post_id ) {
		if ( 'shelfgrid_account_endpoint' !== $column ) {
			return;
		}
		$labels = self::endpoints();
		$used   = [];
		foreach ( self::assignments() as $endpoint => $id ) {
			if ( (int) $post_id === $id && isset( $labels[ $endpoint ] ) ) {
				$url    = 'dashboard' === $endpoint || 'view-order' === $endpoint ? wc_get_page_permalink( 'myaccount' ) : wc_get_account_endpoint_url( $endpoint );
				$used[] = 'view-order' === $endpoint ? esc_html( $labels[ $endpoint ] ) : '<a href="' . esc_url( $url ) . '">' . esc_html( $labels[ $endpoint ] ) . '</a>';
			}
		}
		echo $used ? implode( ', ', $used ) : '<span class="description">' . esc_html__( 'Not assigned', 'shelfgrid' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	}

	/* ---------------------------------------------------------------------
	 * Seeding: one design per endpoint, assigned, on the first admin visit.
	 * ------------------------------------------------------------------ */

	public static function maybe_seed() {
		if ( get_option( self::SEEDED ) || ! current_user_can( 'edit_pages' ) || ! function_exists( 'wc_get_account_menu_items' ) ) {
			return;
		}
		update_option( self::SEEDED, 1, false );
		$assign = self::assignments();
		foreach ( self::endpoints() as $endpoint => $label ) {
			if ( ! empty( $assign[ $endpoint ] ) ) {
				continue;
			}
			$id = wp_insert_post(
				[
					'post_type'    => self::CPT,
					'post_status'  => 'publish',
					/* translators: %s: endpoint name */
					'post_title'   => sprintf( __( 'My Account: %s', 'shelfgrid' ), $label ),
					'post_name'    => 'account-' . $endpoint,
					'post_content' => self::seed_content( $endpoint, $label ),
				]
			);
			if ( $id && ! is_wp_error( $id ) ) {
				$assign[ $endpoint ] = (int) $id;
			}
		}
		update_option( self::OPTION, $assign, false );
		update_option( self::SEEDED_LOGIN, 1, false );
		update_option( self::SEEDED_LOST, 1, false );
		update_option( self::SEEDED_SET, 1, false );
		update_option( self::SEEDED_PM, 1, false );
		update_option( self::SEEDED_ADD_PM, 1, false );
	}

	/** Sites seeded before these designs existed (login, lost / set password, payment methods) get each once. */
	public static function maybe_seed_login() {
		if ( ! get_option( self::SEEDED ) || ! current_user_can( 'edit_pages' ) ) {
			return;
		}
		foreach ( [ self::LOGIN => self::SEEDED_LOGIN, self::LOST => self::SEEDED_LOST, self::SET => self::SEEDED_SET, 'payment-methods' => self::SEEDED_PM, 'add-payment-method' => self::SEEDED_ADD_PM ] as $endpoint => $flag ) {
			if ( get_option( $flag ) ) {
				continue;
			}
			update_option( $flag, 1, false );
			$assign = self::assignments();
			if ( ! empty( $assign[ $endpoint ] ) ) {
				continue;
			}
			$label = self::endpoints()[ $endpoint ];
			$id    = wp_insert_post(
				[
					'post_type'    => self::CPT,
					'post_status'  => 'publish',
					/* translators: %s: endpoint name */
					'post_title'   => sprintf( __( 'My Account: %s', 'shelfgrid' ), $label ),
					'post_name'    => 'account-' . $endpoint,
					'post_content' => self::seed_content( $endpoint, $label ),
				]
			);
			if ( $id && ! is_wp_error( $id ) ) {
				$assign[ $endpoint ] = (int) $id;
				update_option( self::OPTION, $assign, false );
			}
		}
	}

	/**
	 * Seeded design: Account Navigation beside a heading and the endpoint's own block; for the
	 * logged-out screen, the Account Login block in a centred box.
	 */
	private static function seed_content( $endpoint, $label ) {
		$slug = substr( md5( $endpoint ), 0, 5 );
		$own = [ self::LOGIN => 'account-login', self::LOST => 'account-lost-password', self::SET => 'account-set-password' ];
		if ( isset( $own[ $endpoint ] ) ) {
			$box = [
				'_id'            => 'acc' . $slug . 'r',
				'content_width'  => 'boxed',
				'boxed_width'    => [ 'unit' => 'px', 'size' => 1000 ],
				'flex_direction' => 'column',
				'padding'        => [ 'unit' => 'px', 'isLinked' => false, 'top' => '20', 'right' => '0', 'bottom' => '40', 'left' => '0' ],
			];
			return '<!-- wp:shelfgrid/container ' . wp_json_encode( $box ) . " -->\n"
				. '<!-- wp:shelfgrid/' . $own[ $endpoint ] . ' ' . wp_json_encode( [ '_id' => 'acc' . $slug . 'c' ] ) . " /-->\n"
				. '<!-- /wp:shelfgrid/container -->';
		}
		$head = 'dashboard' === $endpoint ? __( 'My account', 'shelfgrid' ) : $label;
		$gap = static fn( $px ) => [ 'unit' => 'px', 'isLinked' => true, 'row' => (string) $px, 'column' => (string) $px ];
		$pad = [ 'unit' => 'px', 'isLinked' => true, 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0' ];
		$row = [
			'_id'                   => 'acc' . $slug . 'r',
			'content_width'         => 'full',
			'flex_direction'        => 'row',
			'flex_direction_mobile' => 'column',
			'flex_align_items'      => 'flex-start',
			'flex_gap'              => $gap( 40 ),
			'padding'               => $pad,
		];
		$side = [
			'_id'            => 'acc' . $slug . 's',
			'content_width'  => 'full',
			'flex_direction' => 'column',
			'padding'        => $pad,
			'width'          => [ 'unit' => '%', 'size' => 25 ],
			'width_tablet'   => [ 'unit' => '%', 'size' => 30 ],
			'width_mobile'   => [ 'unit' => '%', 'size' => 100 ],
			'_flex_size'     => 'none',
		];
		$main = [
			'_id'            => 'acc' . $slug . 'm',
			'content_width'  => 'full',
			'flex_direction' => 'column',
			'flex_gap'       => $gap( 20 ),
			'padding'        => $pad,
			'_flex_size'     => 'shrink', // width 100% minus the menu column and gap.
		];
		return '<!-- wp:shelfgrid/container ' . wp_json_encode( $row ) . " -->\n"
			. '<!-- wp:shelfgrid/container ' . wp_json_encode( $side ) . " -->\n"
			. '<!-- wp:shelfgrid/account-nav ' . wp_json_encode( [ '_id' => 'acc' . $slug . 'n' ] ) . " /-->\n"
			. "<!-- /wp:shelfgrid/container -->\n"
			. '<!-- wp:shelfgrid/container ' . wp_json_encode( $main ) . " -->\n"
			. '<!-- wp:shelfgrid/heading ' . wp_json_encode( [ '_id' => 'acc' . $slug . 'h', 'title' => $head, 'header_size' => 'h2' ] ) . " /-->\n"
			// Endpoints with their own block get it instead of WooCommerce's output.
			. '<!-- wp:shelfgrid/' . ( [ 'dashboard' => 'account-dashboard', 'edit-address' => 'account-addresses', 'edit-account' => 'account-details', 'orders' => 'account-orders', 'downloads' => 'account-downloads', 'view-order' => 'account-order', 'payment-methods' => 'account-payment-methods', 'add-payment-method' => 'account-add-payment-method' ][ $endpoint ] ?? 'account-endpoint' ) . ' ' . wp_json_encode( [ '_id' => 'acc' . $slug . 'c' ] ) . " /-->\n"
			. "<!-- /wp:shelfgrid/container -->\n"
			. '<!-- /wp:shelfgrid/container -->';
	}
}
