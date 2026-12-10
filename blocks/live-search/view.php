<?php
/**
  * Source: (shelfgrid-us-search widget 5e117bf)
 *
 * Live Search template:
 *
 *   <div class="shelfgrid-live-search">                                           (wrapper, printed by render_block)
 *     <div class="shelfgrid-live-search__box" data-endpoint data-base data-param data-…>
 *       <div class="shelfgrid-live-search__field shelfgrid-d-flex">
 *         <span class="shelfgrid-live-search__glass shelfgrid-d-inline-block"><span></span></span>
 *         <input class="shelfgrid-live-search__input" type="search" role="combobox">
 *         <button class="shelfgrid-live-search__clear" hidden>Clear</button>
 *         <kbd class="shelfgrid-live-search__key">/</kbd>
 *       </div>
 *       <div class="shelfgrid-live-search__panel" role="listbox" hidden> rows from live-search.js </div>
 *     </div>
 *   </div>
 *
 * @var array                                           $settings
 * @var \SHELFGRID\Blocks\Live_Search_Block  $block
 * @package SHELFGRID
 */

use SHELFGRID\Blocks\Live_Search_Block;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

wp_enqueue_script( Live_Search_Block::SCRIPT );

$shelfgrid_types    = Live_Search_Block::clean_types( $settings['post_types'] );
$shelfgrid_target   = $block->results_base( $settings, $shelfgrid_types );
$shelfgrid_base     = $shelfgrid_target[0];
$shelfgrid_param    = $shelfgrid_target[1];
$shelfgrid_panel    = 'shelfgrid-ls-' . $block->get_id();
$shelfgrid_value    = 'search' === $settings['target'] ? get_search_query( false ) : sanitize_text_field( wp_unslash( $_GET[ $shelfgrid_param ] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
$shelfgrid_shortcut = 'yes' === $settings['show_shortcut'];

printf(
	'<div class="shelfgrid-live-search__box" data-endpoint="%1$s" data-base="%2$s" data-param="%3$s" data-limit="%4$d" data-min="%5$d" data-view-all="%6$s" data-all-text="%7$s" data-date="%8$s" data-image="%9$s" data-empty-title="%10$s" data-empty-text="%11$s"%12$s>',
	esc_url( add_query_arg( 'types', implode( ',', $shelfgrid_types ), rest_url( Live_Search_Block::NAMESPACE . Live_Search_Block::ROUTE ) ) ),
	esc_url( $shelfgrid_base ),
	esc_attr( $shelfgrid_param ),
	absint( max( 1, (int) $settings['limit'] ) ),
	absint( max( 1, (int) $settings['min_chars'] ) ),
	'yes' === $settings['show_view_all'] ? '1' : '0',
	esc_attr( $settings['view_all_text'] ),
	'yes' === $settings['show_date'] ? '1' : '0',
	'yes' === $settings['show_image'] ? '1' : '0',
	esc_attr( $settings['empty_title'] ),
	esc_attr( $settings['empty_text'] ),
	'' !== $shelfgrid_value ? ' data-active="1"' : ''
);
?>
	<div class="shelfgrid-live-search__field shelfgrid-d-flex">
		<span class="shelfgrid-live-search__glass shelfgrid-d-inline-block" aria-hidden="true"><span></span></span>
		<input class="shelfgrid-live-search__input" type="search" autocomplete="off" spellcheck="false" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="<?php echo esc_attr( $shelfgrid_panel ); ?>" aria-label="<?php echo esc_attr( $settings['placeholder'] ?: 'Search' ); ?>" placeholder="<?php echo esc_attr( $settings['placeholder'] ); ?>" value="<?php echo esc_attr( $shelfgrid_value ); ?>">
		<button class="shelfgrid-live-search__clear" type="button"<?php echo '' === $shelfgrid_value ? ' hidden' : ''; ?>>Clear</button>
		<?php if ( $shelfgrid_shortcut ) : ?>
			<kbd class="shelfgrid-live-search__key" aria-hidden="true"<?php echo '' === $shelfgrid_value ? '' : ' hidden'; ?>>/</kbd>
		<?php endif; ?>
	</div>
	<div class="shelfgrid-live-search__panel" id="<?php echo esc_attr( $shelfgrid_panel ); ?>" role="listbox" hidden></div>
</div>
