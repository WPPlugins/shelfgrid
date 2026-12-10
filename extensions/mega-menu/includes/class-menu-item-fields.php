<?php
/**
 * Appearance → Menus: the "Mega menu" button on top-level items and the settings modal it opens.
 *
 * Settings are stored in post meta on the menu item and saved over REST from the modal, so they
 * never depend on the big "Save Menu" form.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Mega_Menu;

defined( 'ABSPATH' ) || exit;

class Menu_Item_Fields {

	const META_TEMPLATE    = '_shelfgrid_mm_template';
	const META_CONTENT     = '_shelfgrid_mm_content_id';
	const TEMPLATE_CONTENT = 'content';
	const META_WIDTH       = '_shelfgrid_mm_width';
	const META_ALIGN       = '_shelfgrid_mm_align';
	const ALIGNS           = array( 'center', 'item' );

	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin' ) );
		add_action( 'admin_footer', array( __CLASS__, 'render_modals' ) );
	}

	/**
	 * Post whose content fills a menu item's panel.
	 *
	 * @param int $item_id Menu item (nav_menu_item post) ID.
	 * @return int Panel post ID, or 0 when the item has no panel or the post is not published.
	 */
	public static function get_source_id( $item_id ) {
		if ( self::TEMPLATE_CONTENT !== get_post_meta( $item_id, self::META_TEMPLATE, true ) ) {
			return 0;
		}

		$content_id = self::get_content_id( $item_id );

		return $content_id && 'publish' === get_post_status( $content_id ) ? $content_id : 0;
	}

	/**
	 * @param int $item_id Menu item ID.
	 * @return int The item's block-editor content post, or 0 when none exists yet. A trashed or
	 *             deleted post counts as none, so the next edit starts a fresh one.
	 */
	public static function get_content_id( $item_id ) {
		$content_id = (int) get_post_meta( $item_id, self::META_CONTENT, true );

		if ( ! $content_id || Editor::POST_TYPE !== get_post_type( $content_id ) ) {
			return 0;
		}

		$status = get_post_status( $content_id );

		return $status && 'trash' !== $status ? $content_id : 0;
	}

	/**
	 * Desktop size and placement of an item's panel.
	 *
	 * @param int $item_id Menu item ID.
	 * @return array { width: int px, 0 = the full page width; align: 'center' (centred on the page) or 'item' (left edge under the item) }
	 */
	public static function get_layout( $item_id ) {
		$align = (string) get_post_meta( $item_id, self::META_ALIGN, true );

		return array(
			'width' => max( 0, (int) get_post_meta( $item_id, self::META_WIDTH, true ) ),
			'align' => in_array( $align, self::ALIGNS, true ) ? $align : 'center',
		);
	}

	/**
	 * @param int      $item_id Menu item ID.
	 * @param bool     $enabled Whether the item opens a panel.
	 * @param int|null $width   Panel width in px (0 = full width); null leaves it unchanged.
	 * @param string   $align   'center' or 'item'; null leaves it unchanged.
	 */
	public static function save_settings( $item_id, $enabled, $width = null, $align = null ) {
		$item_id = (int) $item_id;

		if ( null !== $width ) {
			$width = max( 0, (int) $width );
			if ( $width ) {
				update_post_meta( $item_id, self::META_WIDTH, $width );
			} else {
				delete_post_meta( $item_id, self::META_WIDTH );
			}
		}

		if ( null !== $align && in_array( $align, self::ALIGNS, true ) ) {
			update_post_meta( $item_id, self::META_ALIGN, $align );
		}

		if ( $enabled ) {
			update_post_meta( $item_id, self::META_TEMPLATE, self::TEMPLATE_CONTENT );
		} else {
			delete_post_meta( $item_id, self::META_TEMPLATE );
		}
		wp_cache_delete( 'items_with_panels', 'shelfgrid_mega_menu' );

		Mega_Menu::refresh_active_flag();
	}

	/**
	 * Menu item IDs that currently have a panel, so the Menus screen can mark their rows.
	 *
	 * @return int[]
	 */
	private static function items_with_panels() {
		global $wpdb;

		$ids = wp_cache_get( 'items_with_panels', 'shelfgrid_mega_menu' );
		if ( false === $ids ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- no core API lists posts by meta key across all menus; cached below, cleared on save.
			$ids = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = %s AND meta_value <> ''", self::META_TEMPLATE ) ) );
			wp_cache_set( 'items_with_panels', $ids, 'shelfgrid_mega_menu' );
		}
		return $ids;
	}

	/**
	 * @param string $hook Admin screen hook suffix.
	 */
	public static function enqueue_admin( $hook ) {
		if ( 'nav-menus.php' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'shelfgrid-mega-menu-admin',
			SHELFGRID_MEGA_URL . 'includes/assets/css/admin-menu-item.css',
			array( 'dashicons' ),
			SHELFGRID_VERSION
		);

		wp_enqueue_script(
			'shelfgrid-mega-menu-admin',
			SHELFGRID_MEGA_URL . 'includes/assets/js/admin-menu-item.js',
			array(),
			SHELFGRID_VERSION,
			true
		);

		wp_localize_script(
			'shelfgrid-mega-menu-admin',
			'shelfgridMegaMenuAdmin',
			array(
				'restUrl' => esc_url_raw( rest_url( Panel::REST_NAMESPACE . '/item/' ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'panels'  => self::items_with_panels(),
				'i18n'    => array(
					'trigger' => __( 'Mega menu', 'shelfgrid' ),
					/* translators: %s: menu item label. */
					'title'   => __( 'Mega menu: %s', 'shelfgrid' ),
					'saved'   => __( 'Saved.', 'shelfgrid' ),
					'error'   => __( 'Something went wrong. Try again.', 'shelfgrid' ),
					'unsaved' => __( 'The panel has unsaved changes. Close the editor anyway?', 'shelfgrid' ),
					'edit'    => __( 'Edit panel content', 'shelfgrid' ),
					'create'  => __( 'Build panel content', 'shelfgrid' ),
				),
			)
		);
	}

	/**
	 * The settings modal and the editor modal, printed once at the end of the Menus screen.
	 */
	public static function render_modals() {
		$screen = get_current_screen();

		if ( ! $screen || 'nav-menus' !== $screen->base ) {
			return;
		}
		?>
		<div id="shelfgrid-mm-modal" class="shelfgrid-mm-modal" role="dialog" aria-modal="true" aria-labelledby="shelfgrid-mm-modal-title" hidden>
			<div class="shelfgrid-mm-modal__dialog">
				<div class="shelfgrid-mm-modal__header">
					<h2 id="shelfgrid-mm-modal-title" class="shelfgrid-mm-modal__title"></h2>
					<button type="button" class="shelfgrid-mm-modal__close" data-shelfgrid-mm-close aria-label="<?php esc_attr_e( 'Close', 'shelfgrid' ); ?>">
						<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
					</button>
				</div>

				<div class="shelfgrid-mm-modal__body">
					<label class="shelfgrid-mm-switch">
						<input type="checkbox" id="shelfgrid-mm-enabled" />
						<span class="shelfgrid-mm-switch__track" aria-hidden="true"><span class="shelfgrid-mm-switch__knob"></span></span>
						<span class="shelfgrid-mm-switch__label"><?php esc_html_e( 'Open a mega menu panel under this item', 'shelfgrid' ); ?></span>
					</label>

					<fieldset class="shelfgrid-mm-source" id="shelfgrid-mm-source">
						<legend class="screen-reader-text"><?php esc_html_e( 'Panel content', 'shelfgrid' ); ?></legend>
						<div class="shelfgrid-mm-source__detail">
							<button type="button" class="button button-hero shelfgrid-mm-edit" id="shelfgrid-mm-edit">
								<svg class="shelfgrid-mm-edit__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 9v12"/></svg>
								<span class="shelfgrid-mm-edit__label"><?php esc_html_e( 'Build panel content', 'shelfgrid' ); ?></span>
							</button>
							<p class="description shelfgrid-mm-edit__note"><?php esc_html_e( 'Opens the block editor. Click Update there, then close it to come back.', 'shelfgrid' ); ?></p>
						</div>
					</fieldset>

					<fieldset class="shelfgrid-mm-layout" id="shelfgrid-mm-layout">
						<legend class="shelfgrid-mm-layout__legend"><?php esc_html_e( 'Panel size (desktop)', 'shelfgrid' ); ?></legend>
						<p>
							<label for="shelfgrid-mm-width"><?php esc_html_e( 'Width (px)', 'shelfgrid' ); ?></label>
							<input type="number" id="shelfgrid-mm-width" class="small-text" min="0" step="10" value="0" />
							<span class="description"><?php esc_html_e( '0 = full page width', 'shelfgrid' ); ?></span>
						</p>
						<p>
							<label for="shelfgrid-mm-align"><?php esc_html_e( 'Position', 'shelfgrid' ); ?></label>
							<select id="shelfgrid-mm-align">
								<option value="center"><?php esc_html_e( 'Centred on the page', 'shelfgrid' ); ?></option>
								<option value="item"><?php esc_html_e( 'Under the menu item', 'shelfgrid' ); ?></option>
							</select>
						</p>
					</fieldset>
				</div>

				<div class="shelfgrid-mm-modal__footer">
					<span class="shelfgrid-mm-modal__status" id="shelfgrid-mm-status" role="status" aria-live="polite"></span>
					<button type="button" class="button" data-shelfgrid-mm-close><?php esc_html_e( 'Cancel', 'shelfgrid' ); ?></button>
					<button type="button" class="button button-primary" id="shelfgrid-mm-save"><?php esc_html_e( 'Save', 'shelfgrid' ); ?></button>
				</div>
			</div>
		</div>

		<div id="shelfgrid-mm-editor" class="shelfgrid-mm-editor" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Mega menu panel editor', 'shelfgrid' ); ?>" hidden>
			<button type="button" class="shelfgrid-mm-editor__close" id="shelfgrid-mm-editor-close">
				<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
				<?php esc_html_e( 'Close editor', 'shelfgrid' ); ?>
			</button>
			<iframe id="shelfgrid-mm-editor-frame" class="shelfgrid-mm-editor__frame" src="about:blank" title="<?php esc_attr_e( 'Mega menu panel editor', 'shelfgrid' ); ?>"></iframe>
		</div>
		<?php
	}
}
