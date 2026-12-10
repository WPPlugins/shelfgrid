<?php
/**
 * Admin shell of ShelfGrid → Product Filters, laid out like LessonKiln's screens:
 * tabs across the top of the section (Filter Panels | Settings), and a Settings page with a
 * header bar, its tabs down the left and each tab's sections as cards of setting rows.
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID_PF;

defined( 'ABSPATH' ) || exit;

final class Admin_UI {

	const SLUG  = 'shelfgrid-filter-settings';
	const NONCE = 'shelfgrid_pf_settings';

	/** @var string Settings page hook. */
	private static $hook = '';

	public static function init() {
		add_action( 'admin_menu', [ __CLASS__, 'menu' ], 28 );
		add_action( 'admin_head', [ __CLASS__, 'trim_sidebar' ], 1 );
		add_action( 'in_admin_header', [ __CLASS__, 'section_bar' ] );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'assets' ] );
		add_filter( 'admin_body_class', [ __CLASS__, 'body_class' ] );
		add_filter( 'parent_file', [ __CLASS__, 'parent_file' ] );
		add_filter( 'submenu_file', [ __CLASS__, 'submenu_file' ] );
		add_action( 'all_admin_notices', [ __CLASS__, 'index_notice' ] );
	}

	/** The Settings page is registered but kept out of the sidebar: it is reached from the tabs. */
	public static function menu() {
		self::$hook = (string) add_submenu_page( 'shelfgrid', __( 'Product Filter Settings', 'shelfgrid' ), __( 'Filter Settings', 'shelfgrid' ), 'manage_woocommerce', self::SLUG, [ __CLASS__, 'render' ] );
		add_action( 'load-' . self::$hook, [ __CLASS__, 'save' ] );
	}

	/** Out of the sidebar only after WordPress has checked access against the full menu (as LessonKiln does). */
	public static function trim_sidebar() {
		remove_submenu_page( 'shelfgrid', self::SLUG );
	}

	/** @return string 'list' | 'settings' | '' (not ours; the post editor is a full-screen app). */
	private static function screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return '';
		}
		if ( 'edit-' . Post_Type::NAME === $screen->id ) {
			return 'list';
		}
		if ( self::$hook && self::$hook === $screen->id ) {
			return 'settings';
		}
		return '';
	}

	/** @return array<string,array{label:string,url:string,cap:string}> */
	private static function tabs() {
		return [
			'list'     => [
				'label' => __( 'Filter Panels', 'shelfgrid' ),
				'url'   => admin_url( 'edit.php?post_type=' . Post_Type::NAME ),
				'cap'   => 'edit_posts',
			],
			'settings' => [
				'label' => __( 'Settings', 'shelfgrid' ),
				'url'   => admin_url( 'admin.php?page=' . self::SLUG ),
				'cap'   => 'manage_woocommerce',
			],
		];
	}

	/** Above the content: the Settings header, or the section tabs on the panel list. */
	public static function section_bar() {
		$current = self::screen();
		if ( ! $current ) {
			return;
		}
		if ( 'settings' === $current ) {
			?>
			<header class="sgpf-dashbar">
				<div class="sgpf-dashbar__brand">
					<span class="sgpf-dashbar__logo dashicons dashicons-filter" aria-hidden="true"></span>
					<div>
						<h1><?php esc_html_e( 'Product Filter Settings', 'shelfgrid' ); ?></h1>
						<p><?php esc_html_e( 'How the filters run on this store: shop pages, instant results and the search index. Chip and badge texts are set on the Active Filters and Filtered Products blocks.', 'shelfgrid' ); ?></p>
					</div>
				</div>
				<div class="sgpf-dashbar__actions">
					<button type="submit" form="sgpf-settings-form" class="button button-primary"><?php esc_html_e( 'Save Settings', 'shelfgrid' ); ?></button>
				</div>
			</header>
			<?php
		}
		$tabs = array_filter( self::tabs(), fn( $t ) => current_user_can( $t['cap'] ) );
		if ( count( $tabs ) > 1 ) {
			echo '<nav class="sgpf-sectionbar" aria-label="' . esc_attr__( 'Product Filters', 'shelfgrid' ) . '"><ul class="sgpf-sectionbar__tabs">';
			foreach ( $tabs as $key => $tab ) {
				$is = $key === $current;
				echo '<li><a href="' . esc_url( $tab['url'] ) . '"' . ( $is ? ' class="is-current" aria-current="page"' : '' ) . '>' . esc_html( $tab['label'] ) . '</a></li>';
			}
			echo '</ul></nav>';
		}
	}

	public static function body_class( $classes ) {
		return self::screen() ? $classes . ' shelfgrid-pf-admin' : $classes;
	}

	public static function parent_file( $file ) {
		return 'settings' === self::screen() ? 'shelfgrid' : $file;
	}

	public static function submenu_file( $file ) {
		return 'settings' === self::screen() ? 'edit.php?post_type=' . Post_Type::NAME : $file;
	}

	public static function assets() {
		if ( ! self::screen() ) {
			return;
		}
		$file = 'assets/css/admin.css';
		wp_enqueue_style( 'shelfgrid-pf-admin', SHELFGRID_PF_URL . $file, [], SHELFGRID_VERSION . '.' . filemtime( SHELFGRID_PF_PATH . $file ) );
	}

	/** The panel list only says so when there is no index yet; the rest lives in Settings → Search Index. */
	public static function index_notice() {
		if ( 'list' !== self::screen() || ! current_user_can( 'manage_woocommerce' ) || Query::index_ready() ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'The product search index is not built yet, so the filters read WooCommerce directly (slower).', 'shelfgrid' ),
			esc_url( admin_url( 'admin.php?page=' . self::SLUG . '&tab=index' ) ),
			esc_html__( 'Build it now', 'shelfgrid' )
		);
	}

	public static function save() {
		if ( ! isset( $_POST['sgpf_settings_save'] ) ) {
			return;
		}
		check_admin_referer( self::NONCE );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'shelfgrid' ) );
		}
		$tab = sanitize_key( $_POST['tab'] ?? 'general' );
		Settings::save( $tab, isset( $_POST['sgpf'] ) ? wp_unslash( (array) $_POST['sgpf'] ) : [] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized against the schema.
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '&tab=' . $tab . '&saved=1' ) );
		exit;
	}

	public static function render() {
		$schema  = Settings::schema();
		$current = sanitize_key( $_GET['tab'] ?? 'general' ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! isset( $schema[ $current ] ) ) {
			$current = array_key_first( $schema );
		}
		$values = Settings::all();
		?>
		<div class="wrap sgpf-settings">
			<hr class="wp-header-end">
			<?php if ( ! empty( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'shelfgrid' ); ?></p></div>
			<?php endif; ?>
			<div class="sgpf-settings__layout">
				<nav class="sgpf-settings__nav" aria-label="<?php esc_attr_e( 'Settings sections', 'shelfgrid' ); ?>">
					<?php foreach ( $schema as $key => $tab ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SLUG . '&tab=' . $key ) ); ?>" <?php echo $key === $current ? 'class="is-current" aria-current="page"' : ''; ?>>
							<span class="dashicons <?php echo esc_attr( $tab['icon'] ); ?>" aria-hidden="true"></span>
							<?php echo esc_html( $tab['label'] ); ?>
						</a>
					<?php endforeach; ?>
				</nav>

				<form method="post" id="sgpf-settings-form" class="sgpf-settings__form">
					<?php wp_nonce_field( self::NONCE ); ?>
					<input type="hidden" name="sgpf_settings_save" value="1">
					<input type="hidden" name="tab" value="<?php echo esc_attr( $current ); ?>">

					<?php foreach ( $schema[ $current ]['sections'] as $section ) : ?>
						<section class="sgpf-box sgpf-settings__section">
							<?php if ( ! empty( $section['label'] ) ) : ?>
								<header class="sgpf-box__head"><h2><?php echo esc_html( $section['label'] ); ?></h2></header>
							<?php endif; ?>
							<?php if ( ! empty( $section['help'] ) ) : ?>
								<p class="description sgpf-settings__help"><?php echo esc_html( $section['help'] ); ?></p>
							<?php endif; ?>
							<?php
							if ( ! empty( $section['custom'] ) ) {
								call_user_func( $section['custom'] );
							}
							foreach ( (array) ( $section['fields'] ?? [] ) as $key => $field ) :
								?>
								<div class="sgpf-setting sgpf-setting--<?php echo esc_attr( $field['type'] ); ?>">
									<div class="sgpf-setting__text">
										<label for="sgpf_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
										<?php if ( ! empty( $field['description'] ) ) : ?><p><?php echo esc_html( $field['description'] ); ?></p><?php endif; ?>
									</div>
									<div class="sgpf-setting__control"><?php self::field( $key, $field, $values[ $key ] ?? null ); ?></div>
								</div>
							<?php endforeach; ?>
						</section>
					<?php endforeach; ?>

					<div class="sgpf-settings__foot">
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Settings', 'shelfgrid' ); ?></button>
					</div>
				</form>
			</div>
		</div>
		<script>
		document.addEventListener('change', function (e) {
			var t = e.target.closest && e.target.closest('.sgpf-toggle');
			if (t) t.querySelector('.sgpf-toggle__text').textContent = e.target.checked ? <?php echo wp_json_encode( __( 'On', 'shelfgrid' ) ); ?> : <?php echo wp_json_encode( __( 'Off', 'shelfgrid' ) ); ?>;
		});
		</script>
		<?php
	}

	/**
	 * @param string $key   Setting key.
	 * @param array  $field Field schema.
	 * @param mixed  $value Current value.
	 */
	private static function field( $key, array $field, $value ) {
		$name = 'sgpf[' . $key . ']';
		$id   = 'sgpf_' . $key;
		switch ( $field['type'] ) {
			case 'toggle':
				echo '<label class="sgpf-toggle"><input type="checkbox" name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" value="1"' . checked( (bool) $value, true, false ) . '><span class="sgpf-toggle__track"></span><span class="sgpf-toggle__text">' . esc_html( $value ? __( 'On', 'shelfgrid' ) : __( 'Off', 'shelfgrid' ) ) . '</span></label>';
				break;
			case 'number':
				echo '<span class="sgpf-setting__inline"><input type="number" name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" value="' . esc_attr( (string) $value ) . '"' . ( isset( $field['min'] ) ? ' min="' . (int) $field['min'] . '"' : '' ) . ( isset( $field['max'] ) ? ' max="' . (int) $field['max'] . '"' : '' ) . '>';
				if ( ! empty( $field['suffix'] ) ) {
					echo ' <span class="sgpf-setting__suffix">' . esc_html( $field['suffix'] ) . '</span>';
				}
				echo '</span>';
				break;
			case 'select':
				echo '<select name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '">';
				foreach ( $field['options'] as $opt => $label ) {
					echo '<option value="' . esc_attr( $opt ) . '"' . selected( (string) $value, (string) $opt, false ) . '>' . esc_html( $label ) . '</option>';
				}
				echo '</select>';
				break;
			case 'page':
				wp_dropdown_pages(
					[
						'name'              => esc_attr( $name ),
						'id'                => esc_attr( $id ),
						'selected'          => (int) $value,
						'show_option_none'  => esc_html( $field['empty'] ?? __( '— Select a page —', 'shelfgrid' ) ),
						'option_none_value' => 0,
					]
				);
				break;
			default:
				echo '<input type="text" name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" value="' . esc_attr( (string) $value ) . '" placeholder="' . esc_attr( (string) $field['default'] ) . '">';
		}
	}
}
