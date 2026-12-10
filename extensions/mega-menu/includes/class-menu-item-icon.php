<?php
/**
 * Menu icon field on every menu item (Appearance → Menus): a Bootstrap Icons name (the set
 * shelfgrid bundles) or an image from the media library. The Vertical Menu block
 * prints it before the item label, as WoodMart's "Browse Categories" menu does.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Mega_Menu;

defined( 'ABSPATH' ) || exit;

class Menu_Item_Icon {

	const META_NAME  = '_shelfgrid_menu_icon';
	const META_IMAGE = '_shelfgrid_menu_icon_image';

	/** Transient: Bootstrap icon name => inner SVG markup, for names already looked up. */
	const CACHE = 'shelfgrid_menu_icon_svgs';

	public static function init() {
		add_action( 'wp_nav_menu_item_custom_fields', array( __CLASS__, 'render_field' ), 10, 2 );
		add_action( 'wp_update_nav_menu_item', array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin' ) );
	}

	/**
	 * @param int      $item_id Menu item ID.
	 * @param \WP_Post $item    Menu item.
	 */
	public static function render_field( $item_id, $item ) {
		$name  = (string) get_post_meta( $item_id, self::META_NAME, true );
		$image = (int) get_post_meta( $item_id, self::META_IMAGE, true );
		$src   = $image ? wp_get_attachment_image_url( $image, 'thumbnail' ) : '';
		?>
		<div class="shelfgrid-menu-icon-field description description-wide" style="margin:6px 0 10px;">
			<label for="shelfgrid-menu-icon-<?php echo (int) $item_id; ?>">
				<?php esc_html_e( 'Menu icon (Vertical Menu block)', 'shelfgrid' ); ?><br>
				<input type="text" id="shelfgrid-menu-icon-<?php echo (int) $item_id; ?>" class="widefat code" name="shelfgrid-menu-icon[<?php echo (int) $item_id; ?>]" value="<?php echo esc_attr( $name ); ?>" placeholder="<?php esc_attr_e( 'Bootstrap icon name, e.g. lamp', 'shelfgrid' ); ?>">
			</label>
			<span class="shelfgrid-menu-icon-image" style="display:flex;align-items:center;gap:8px;margin-top:6px;">
				<input type="hidden" name="shelfgrid-menu-icon-image[<?php echo (int) $item_id; ?>]" value="<?php echo $image ? (int) $image : ''; ?>">
				<img src="<?php echo esc_url( (string) $src ); ?>" alt="" width="24" height="24" style="object-fit:contain;<?php echo $src ? '' : 'display:none;'; ?>">
				<button type="button" class="button button-small shelfgrid-menu-icon-pick"><?php esc_html_e( 'Use an image instead', 'shelfgrid' ); ?></button>
				<button type="button" class="button-link shelfgrid-menu-icon-remove"<?php echo $image ? '' : ' style="display:none;"'; ?>><?php esc_html_e( 'Remove image', 'shelfgrid' ); ?></button>
				<a href="https://icons.getbootstrap.com/" target="_blank" rel="noopener" style="margin-left:auto;"><?php esc_html_e( 'Browse icons', 'shelfgrid' ); ?></a>
			</span>
		</div>
		<?php
	}

	/**
	 * @param int $menu_id Menu ID.
	 * @param int $item_id Menu item ID.
	 */
	public static function save( $menu_id, $item_id ) {
		// Only the Menus screen form posts these fields; its nonce is checked here as well as by core.
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if ( ! current_user_can( 'edit_theme_options' ) || ! isset( $_POST['shelfgrid-menu-icon'] ) || ! is_array( $_POST['shelfgrid-menu-icon'] ) || ! array_key_exists( $item_id, $_POST['shelfgrid-menu-icon'] ) ) {
			return;
		}
		if ( empty( $_POST['update-nav-menu-nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['update-nav-menu-nonce'] ) ), 'update-nav_menu' ) ) {
			return;
		}

		$name  = sanitize_key( wp_unslash( $_POST['shelfgrid-menu-icon'][ $item_id ] ) );
		$image = isset( $_POST['shelfgrid-menu-icon-image'][ $item_id ] ) ? absint( $_POST['shelfgrid-menu-icon-image'][ $item_id ] ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$name ? update_post_meta( $item_id, self::META_NAME, $name ) : delete_post_meta( $item_id, self::META_NAME );
		$image ? update_post_meta( $item_id, self::META_IMAGE, $image ) : delete_post_meta( $item_id, self::META_IMAGE );
	}

	/**
	 * @param string $hook Admin screen.
	 */
	public static function enqueue_admin( $hook ) {
		if ( 'nav-menus.php' !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'shelfgrid-menu-icon', SHELFGRID_MEGA_URL . 'includes/assets/js/admin-menu-icon.js', array( 'jquery' ), SHELFGRID_VERSION, true );
	}

	/**
	 * Icon markup for a menu item: the image when one is set, else the Bootstrap icon.
	 *
	 * @param int    $item_id Menu item ID.
	 * @param string $class   Class on the <img> / <svg>.
	 * @return string '' when the item has no icon.
	 */
	public static function html( $item_id, $class = '' ) {
		$image = (int) get_post_meta( $item_id, self::META_IMAGE, true );
		if ( $image ) {
			$img = wp_get_attachment_image( $image, 'thumbnail', false, array( 'class' => $class, 'alt' => '', 'loading' => 'lazy' ) );
			if ( $img ) {
				return $img;
			}
		}

		$svg = self::bootstrap_svg( (string) get_post_meta( $item_id, self::META_NAME, true ) );
		return $svg ? '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" focusable="false">' . $svg . '</svg>' : '';
	}

	/**
	 * Inner SVG markup of a Bootstrap icon. The 1 MB icon file is only read for names not seen
	 * before; looked-up names are kept in a transient.
	 *
	 * @param string $name Icon name, e.g. "lamp".
	 * @return string
	 */
	public static function bootstrap_svg( $name ) {
		static $cache = null;

		$name = sanitize_key( $name );
		if ( '' === $name || ! defined( 'SHELFGRID_BC_PATH' ) ) {
			return '';
		}
		if ( null === $cache ) {
			$cache = get_transient( self::CACHE );
			$cache = is_array( $cache ) ? $cache : array();
		}
		if ( array_key_exists( $name, $cache ) ) {
			return $cache[ $name ];
		}

		$file = SHELFGRID_BC_PATH . 'assets/icons/bootstrap-icons.json';
		$all  = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		$svg  = is_array( $all ) && isset( $all[ $name ] ) && is_string( $all[ $name ] ) ? $all[ $name ] : '';

		$cache[ $name ] = wp_kses( $svg, array(
			'path'     => array( 'd' => true, 'fill-rule' => true, 'clip-rule' => true, 'fill' => true ),
			'circle'   => array( 'cx' => true, 'cy' => true, 'r' => true ),
			'rect'     => array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true, 'transform' => true ),
			'g'        => array( 'fill' => true, 'clip-path' => true ),
			'ellipse'  => array( 'cx' => true, 'cy' => true, 'rx' => true, 'ry' => true ),
			'polygon'  => array( 'points' => true ),
			'defs'     => array(),
			'clippath' => array( 'id' => true ),
		) );
		set_transient( self::CACHE, $cache, WEEK_IN_SECONDS );

		return $cache[ $name ];
	}
}
