<?php
/**
 *   <div class="shelfgrid-pf-results" data-sgpf="results" data-per="12" data-sort="popular" data-pager="numbers" data-card='{…}' data-count-text="…">
 *     <p class="shelfgrid-pf-results__count">Showing 1–12 of 22 products</p>
 *     <div class="shelfgrid-pf-results__grid"> <article class="shelfgrid-pf-card shelfgrid-d-flex"> … </article> … </div>
 *     <div class="shelfgrid-pf-results__empty" hidden>No products match these filters.</div>
 *     <nav class="shelfgrid-pf-results__pager shelfgrid-d-flex"> <a class="shelfgrid-pf-results__page shelfgrid-d-inline-flex is-current" data-page="1">1</a> … </nav>
 *       (or <div class="shelfgrid-pf-results__pager shelfgrid-d-flex"><button class="shelfgrid-pf-results__more" data-more>Load more</button></div>)
 *   </div>
 *
 * @var array                                 $settings
 * @var \SHELFGRID\Blocks\Filter_Results_Block $block
 * @package SHELFGRID_PF
 */

use SHELFGRID_PF\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

Frontend::enqueue();

$shelfgrid_per   = max( 1, min( 60, (int) $settings['per_page'] ) );
$shelfgrid_sort  = (string) $settings['sort'];
$shelfgrid_state = Frontend::state();
$shelfgrid_extra = [ 'per' => $shelfgrid_per, 'facets' => '0' ];
if ( ! isset( $shelfgrid_state['sort'] ) && empty( $shelfgrid_state['q'] ) ) {
	$shelfgrid_extra['sort'] = $shelfgrid_sort;
}
$shelfgrid_r     = Frontend::run( $shelfgrid_extra );
$shelfgrid_ok    = ! empty( $shelfgrid_r['ok'] );
$shelfgrid_items = $shelfgrid_ok ? (array) $shelfgrid_r['items'] : [];
$shelfgrid_total = $shelfgrid_ok ? (int) $shelfgrid_r['total'] : 0;
$shelfgrid_page  = $shelfgrid_ok ? (int) $shelfgrid_r['page'] : 1;
$shelfgrid_pages = $shelfgrid_ok ? (int) $shelfgrid_r['pages'] : 0;
$shelfgrid_opts  = $block->card_options();
$shelfgrid_mode  = (string) $settings['pagination'];
$shelfgrid_error = trim( (string) ( $settings['error_text'] ?? '' ) );
$shelfgrid_error = '' !== $shelfgrid_error ? $shelfgrid_error : __( 'Filtering is unavailable right now.', 'shelfgrid' );

$shelfgrid_from  = $shelfgrid_total ? ( $shelfgrid_page - 1 ) * $shelfgrid_per + 1 : 0;
$shelfgrid_to    = min( $shelfgrid_total, $shelfgrid_page * $shelfgrid_per );
$shelfgrid_count = strtr(
	(string) $settings['count_text'],
	[
		'{from}'  => number_format_i18n( $shelfgrid_from ),
		'{to}'    => number_format_i18n( $shelfgrid_to ),
		'{total}' => number_format_i18n( $shelfgrid_total ),
	]
);
?>
<div class="shelfgrid-pf-results" data-sgpf="results" data-per="<?php echo esc_attr( $shelfgrid_per ); ?>" data-sort="<?php echo esc_attr( $shelfgrid_sort ); ?>" data-pager="<?php echo esc_attr( $shelfgrid_mode ); ?>" data-card="<?php echo esc_attr( wp_json_encode( $shelfgrid_opts ) ); ?>" data-count-text="<?php echo esc_attr( 'yes' === $settings['show_count'] ? $settings['count_text'] : '' ); ?>" data-error="<?php echo esc_attr( $shelfgrid_error ); ?>" data-page="<?php echo esc_attr( $shelfgrid_page ); ?>" data-pages="<?php echo esc_attr( $shelfgrid_pages ); ?>">
	<?php if ( 'yes' === $settings['show_count'] ) : ?>
		<p class="shelfgrid-pf-results__count"<?php echo $shelfgrid_total ? '' : ' hidden'; ?>><?php echo esc_html( $shelfgrid_count ); ?></p>
	<?php endif; ?>
	<div class="shelfgrid-pf-results__grid">
		<?php
		foreach ( $shelfgrid_items as $shelfgrid_it ) {
			echo $block::card( $shelfgrid_it, $shelfgrid_opts ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in card().
		}
		?>
	</div>
	<div class="shelfgrid-pf-results__empty"<?php echo $shelfgrid_items ? ' hidden' : ''; ?>><?php echo esc_html( $shelfgrid_ok ? $settings['empty_text'] : $shelfgrid_error ); ?></div>
	<?php if ( 'numbers' === $shelfgrid_mode ) : ?>
		<nav class="shelfgrid-pf-results__pager shelfgrid-d-flex" aria-label="<?php esc_attr_e( 'Product pages', 'shelfgrid' ); ?>"><?php echo $block::pager( $shelfgrid_page, $shelfgrid_pages ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in pager(). ?></nav>
	<?php elseif ( 'more' === $shelfgrid_mode ) : ?>
		<div class="shelfgrid-pf-results__pager shelfgrid-d-flex"><button type="button" class="shelfgrid-pf-results__more" data-more<?php echo $shelfgrid_page < $shelfgrid_pages ? '' : ' hidden'; ?>><?php echo esc_html( $settings['more_text'] ); ?></button></div>
	<?php endif; ?>
</div>
