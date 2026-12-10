<?php
/**
 * Grid block — first page. Filter tabs + items + pagination; assets/js/grid.js
 * takes over from here (see includes/class-grid-loop.php for the contract).
 *
 * @var array                          $settings
 * @var \SHELFGRID_BLOG\Blocks\Grid_Block      $block
 * @package SHELFGRID
 */

use SHELFGRID_BLOG\Grid_Loop;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_opts = Grid_Loop::opts_from_settings( $settings );

// Tabs: one per picked term, in pick order, plus an optional "All".
$shelfgrid_tab_terms = array();
if ( 'yes' === $settings['show_tabs'] && $shelfgrid_opts['taxonomy'] ) {
	foreach ( $shelfgrid_opts['terms'] as $shelfgrid_term_id ) {
		$term = get_term( $shelfgrid_term_id, $shelfgrid_opts['taxonomy'] );
		if ( $term instanceof WP_Term ) {
			$shelfgrid_tab_terms[] = $term;
		}
	}
}
$shelfgrid_include_all = 'yes' === $settings['include_all'];
$shelfgrid_active      = ( ! $shelfgrid_include_all && $shelfgrid_tab_terms ) ? (string) $shelfgrid_tab_terms[0]->term_id : 'all';

// Title at the start of the tab row, and tabs folded into one dropdown (Khobish_Helper::filter_bar_controls()).
$shelfgrid_bar_title = trim( (string) ( $settings['bar_title'] ?? '' ) );
$shelfgrid_bar_tag   = in_array( $settings['bar_tag'] ?? '', array( 'h2', 'h3', 'h4', 'div' ), true ) ? $settings['bar_tag'] : 'h3';
$shelfgrid_tabs_dd   = $shelfgrid_tab_terms && 'yes' === ( $settings['tabs_dd'] ?? '' );
$shelfgrid_dd_label  = $shelfgrid_include_all ? $settings['all_label'] : ( $shelfgrid_tab_terms ? $shelfgrid_tab_terms[0]->name : '' );

// View-all link at the end of the row.
$shelfgrid_bar_more  = trim( (string) ( $settings['bar_more'] ?? '' ) );
$shelfgrid_more_link = is_array( $settings['bar_more_link'] ?? null ) ? $settings['bar_more_link'] : array();
$shelfgrid_more_rel  = array_filter( array( ! empty( $shelfgrid_more_link['is_external'] ) ? 'noopener' : '', ! empty( $shelfgrid_more_link['nofollow'] ) ? 'nofollow' : '' ) );

// Number pagination honours ?{param}=N (page reload works; AJAX degrades gracefully).
$paged     = in_array( $shelfgrid_opts['pagi_type'], array( 'numbers', 'numbers_noajax' ), true ) ? Grid_Loop::url_paged( $shelfgrid_opts ) : 1;
$wp_query  = new WP_Query( Grid_Loop::query_args( $shelfgrid_opts, $shelfgrid_active, $paged ) );
$shelfgrid_max_pages = Grid_Loop::max_pages( $wp_query, $shelfgrid_opts );

// Nothing left after the Offset (e.g. a category whose posts all sit in the hero above): print nothing
// rather than "No posts found." — the block, its title bar and pagination stay out. A note in the editor.
if ( ! $wp_query->have_posts() && $shelfgrid_opts['offset'] > 0 && 1 === (int) $paged ) {
	if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) {
		echo '<p class="sgb-grid-empty">' . esc_html__( 'No posts after the Offset — this block shows nothing on the page.', 'shelfgrid' ) . '</p>';
	}
	return;
}

if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
	wp_enqueue_script( Grid_Loop::SCRIPT );
}
?>
<div class="sgb-grid-wrap pagi-<?php echo esc_attr( $shelfgrid_opts['pagi_type'] ); ?>" data-opts="<?php echo esc_attr( wp_json_encode( $shelfgrid_opts ) ); ?>">

	<?php if ( $shelfgrid_tab_terms || '' !== $shelfgrid_bar_title || '' !== $shelfgrid_bar_more ) : ?>
		<div class="sgb-grid-filter<?php echo '' !== $shelfgrid_bar_title ? ' has-title' : ''; ?><?php echo '' !== $shelfgrid_bar_more ? ' has-more' : ''; ?><?php echo $shelfgrid_tabs_dd ? ' tabs-dd' : ''; ?>">
			<?php if ( '' !== $shelfgrid_bar_title ) : ?>
				<<?php echo esc_attr( $shelfgrid_bar_tag ); ?> class="sgb-grid-title"><?php echo esc_html( $shelfgrid_bar_title ); ?></<?php echo esc_attr( $shelfgrid_bar_tag ); ?>>
				<span class="sgb-grid-line" aria-hidden="true"></span>
			<?php endif; ?>
			<?php if ( $shelfgrid_tab_terms ) : ?>
			<div class="rightpart">
				<ul class="sgb-grid-tabs raw-style">
					<?php if ( $shelfgrid_include_all ) : ?>
						<li><a href="#" class="sgb-grid-tab active" data-term="all"><?php echo esc_html( $settings['all_label'] ); ?></a></li>
					<?php endif; ?>
					<?php foreach ( $shelfgrid_tab_terms as $shelfgrid_i => $term ) : ?>
						<li><a href="#" class="sgb-grid-tab<?php echo ( ! $shelfgrid_include_all && 0 === $shelfgrid_i ) ? ' active' : ''; ?>" data-term="<?php echo esc_attr( $term->term_id ); ?>"><?php echo esc_html( $term->name ); ?></a></li>
					<?php endforeach; ?>
				</ul>
				<div class="sgb-grid-more<?php echo $shelfgrid_tabs_dd ? '' : ' notneeded'; ?>">
					<a href="#" class="sgb-grid-more-toggle"><span class="sgb-grid-more-label"><?php echo esc_html( $shelfgrid_tabs_dd ? $shelfgrid_dd_label : $settings['more_label'] ); ?></span> <span aria-hidden="true">&#9662;</span></a>
					<ul class="sgb-grid-more-list raw-style"></ul>
				</div>
			</div>
			<?php endif; ?>
			<?php if ( '' !== $shelfgrid_bar_more ) : ?>
				<a class="sgb-grid-viewall" href="<?php echo esc_url( $shelfgrid_more_link['url'] ?? '' ); ?>"<?php echo ! empty( $shelfgrid_more_link['is_external'] ) ? ' target="_blank"' : ''; ?><?php echo $shelfgrid_more_rel ? ' rel="' . esc_attr( implode( ' ', $shelfgrid_more_rel ) ) . '"' : ''; ?>><?php echo esc_html( $shelfgrid_bar_more ); ?></a>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php
	// Feature List keeps the grid class but no gutter.
	$shelfgrid_flist = 0 === strpos( $shelfgrid_opts['style'], 'flist_' );
	?>
	<div class="sgb-grid-items<?php echo ( $shelfgrid_flist || 'chrono' === $shelfgrid_opts['style'] ) ? '' : ' sgb-gutter'; ?> <?php echo esc_attr( $shelfgrid_opts['style'] ); ?><?php echo ! empty( $settings['items_class'] ) ? ' ' . esc_attr( $settings['items_class'] ) : ''; ?>">
		<?php echo Grid_Loop::render_items( $wp_query, $shelfgrid_opts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the loop template. ?>
	</div>

	<?php if ( 'none' !== $shelfgrid_opts['pagi_type'] ) : ?>
		<?php // Always present so a tab with more pages can show it; hidden while there's one page. ?>
		<div class="sgb-grid-pagination type-<?php echo esc_attr( $shelfgrid_opts['pagi_type'] ); ?>"<?php echo $shelfgrid_max_pages > 1 ? '' : ' hidden'; ?> data-term="<?php echo esc_attr( $shelfgrid_active ); ?>" data-page="<?php echo esc_attr( $paged ); ?>" data-max="<?php echo esc_attr( $shelfgrid_max_pages ); ?>">
			<?php echo Grid_Loop::render_pagination( $shelfgrid_opts, $paged, $shelfgrid_max_pages ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped within. ?>
		</div>
	<?php endif; ?>
</div>
