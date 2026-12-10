<?php
/**
 * Search index: the status card of Settings → Search Index with a Rebuild button (batched
 * AJAX), the background build of a store with no index yet
 * (up to the "Build the index on its own" size) and the admin product search through the index.
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID_PF;

defined( 'ABSPATH' ) || exit;

class Index_Admin {

	/** Default of the "Build the index on its own" setting. */
	const AUTO_LIMIT = 5000;

	public static function init() {
		add_action( 'wp_ajax_shelfgrid_pf_rebuild', [ __CLASS__, 'ajax_rebuild' ] );
		add_action( 'shelfgrid_pf_auto_build', [ __CLASS__, 'auto_build' ] );
		add_action( 'init', [ __CLASS__, 'maybe_schedule' ], 40 );
		// Admin product search through the index.
		add_filter( 'woocommerce_product_pre_search_products', [ __CLASS__, 'wc_search' ], 10, 6 );
	}

	/** No index yet on a small store: build it in the background once. */
	public static function maybe_schedule() {
		if ( (int) Settings::get( 'auto_limit' ) < 1 || get_option( 'shelfgrid_pf_last_build' ) || Query::index_ready() || wp_next_scheduled( 'shelfgrid_pf_auto_build' ) || get_transient( 'shelfgrid_pf_auto_tried' ) ) {
			return;
		}
		set_transient( 'shelfgrid_pf_auto_tried', 1, DAY_IN_SECONDS );
		wp_schedule_single_event( time() + 5, 'shelfgrid_pf_auto_build' );
	}

	public static function auto_build() {
		$count = (int) ( wp_count_posts( 'product' )->publish ?? 0 );
		$limit = (int) Settings::get( 'auto_limit' );
		if ( $limit > 0 && $count <= $limit ) {
			wp_raise_memory_limit( 'admin' );
			Indexer::rebuild_all();
		}
	}

	/** Admin product search (Products list, order items …) answered from the index. */
	public static function wc_search( $results, $term, $type = '', $include_variations = false, $all_statuses = false, $limit = null ) {
		if ( false !== $results || $include_variations || $all_statuses || $type || ! Settings::get( 'admin_search' ) || ! Query::index_ready() ) {
			return $results;
		}
		$ids = Query::ids_for( $term, $limit ? (int) $limit : 2000 );
		return $ids ? $ids : $results;
	}

	/** Settings → Search Index → Index: status rows and the Rebuild button. */
	public static function status_section() {
		global $wpdb;
		$s     = Schema::t( 'search' );
		$quiet = $wpdb->suppress_errors( true );
		$rows  = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $s ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the plugin's own index table.
		$wpdb->suppress_errors( $quiet );
		$prod  = (int) ( wp_count_posts( 'product' )->publish ?? 0 );
		$built = (int) get_option( 'shelfgrid_pf_last_build' );
		$ready = Query::index_ready();
		?>
		<p class="description sgpf-settings__help"><?php esc_html_e( 'The filters read a slim index table, so they stay fast on big catalogs. Product saves, stock changes and deletes keep it up to date on their own; rebuild it after importing products or changing attributes in bulk.', 'shelfgrid' ); ?></p>
		<div class="sgpf-setting">
			<div class="sgpf-setting__text">
				<label><?php esc_html_e( 'Status', 'shelfgrid' ); ?></label>
				<p>
					<?php
					/* translators: 1: indexed products, 2: published products */
					echo esc_html( sprintf( __( '%1$s of %2$s published products indexed', 'shelfgrid' ), number_format_i18n( $rows ), number_format_i18n( $prod ) ) );
					echo ' · ';
					/* translators: %s: date */
					echo esc_html( $built ? sprintf( __( 'last full build %s', 'shelfgrid' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $built ) ) : __( 'never fully built', 'shelfgrid' ) );
					?>
				</p>
			</div>
			<div class="sgpf-setting__control">
				<?php if ( $ready ) : ?>
					<span class="sgpf-badge sgpf-badge--ok"><?php esc_html_e( 'Ready', 'shelfgrid' ); ?></span>
				<?php else : ?>
					<span class="sgpf-badge sgpf-badge--warn"><?php esc_html_e( 'Not built', 'shelfgrid' ); ?></span>
				<?php endif; ?>
			</div>
		</div>
		<div class="sgpf-setting">
			<div class="sgpf-setting__text">
				<label for="shelfgrid-pf-rebuild"><?php esc_html_e( 'Rebuild', 'shelfgrid' ); ?></label>
				<p id="shelfgrid-pf-progress" aria-live="polite"><?php esc_html_e( 'Reads every product again, in batches. The filters keep working while it runs.', 'shelfgrid' ); ?></p>
			</div>
			<div class="sgpf-setting__control">
				<button type="button" class="button" id="shelfgrid-pf-rebuild"><?php esc_html_e( 'Rebuild index', 'shelfgrid' ); ?></button>
			</div>
		</div>
		<script>
		document.getElementById('shelfgrid-pf-rebuild').addEventListener('click', async function () {
			const btn = this, out = document.getElementById('shelfgrid-pf-progress');
			btn.disabled = true;
			const post = async (data) => {
				const r = await fetch(ajaxurl, { method: 'POST', body: new URLSearchParams(Object.assign({ action: 'shelfgrid_pf_rebuild', _wpnonce: '<?php echo esc_js( wp_create_nonce( 'shelfgrid_pf_rebuild' ) ); ?>' }, data)) });
				return r.json();
			};
			try {
				let res = await post({ step: 'start' }), last = 0, done = 0;
				const total = res.data.total;
				while (true) {
					res = await post({ step: 'batch', last });
					if (!res.data.last) break;
					last = res.data.last; done += res.data.count;
					out.textContent = Math.min(done, total).toLocaleString() + ' / ' + total.toLocaleString();
				}
				out.textContent = 'Building the FULLTEXT index…';
				await post({ step: 'finish' });
				out.textContent = 'Done: ' + total.toLocaleString() + ' products. Reload to see the new status.';
			} catch (e) {
				out.textContent = 'The rebuild stopped: ' + e.message;
			}
			btn.disabled = false;
		});
		</script>
		<?php
	}

	public static function ajax_rebuild() {
		check_ajax_referer( 'shelfgrid_pf_rebuild' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( null, 403 );
		}
		wp_raise_memory_limit( 'admin' );
		$step = sanitize_key( $_POST['step'] ?? '' );
		if ( 'start' === $step ) {
			wp_send_json_success( [ 'total' => Indexer::rebuild_start() ] );
		}
		if ( 'batch' === $step ) {
			$next = Indexer::rebuild_batch( absint( wp_unslash( $_POST['last'] ?? 0 ) ) );
			wp_send_json_success( [ 'last' => $next, 'count' => Indexer::BATCH ] );
		}
		if ( 'finish' === $step ) {
			Indexer::rebuild_finish();
			wp_send_json_success();
		}
		wp_send_json_error();
	}
}
