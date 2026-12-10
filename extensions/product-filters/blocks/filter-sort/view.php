<?php
/**
 *   <div class="shelfgrid-pf shelfgrid-pf--sort" data-sgpf="sort">
 *     …box…
 *       <label class="shelfgrid-pf__sort shelfgrid-d-flex"><span class="shelfgrid-pf__sort-label">Sort by</span>
 *         <span class="shelfgrid-pf__select-wrap shelfgrid-d-inline-flex"><select class="shelfgrid-pf__select">…</select></span></label>
 *
 * "Best match" (relevance) is only offered while there is a search word; the script adds or
 * removes it as the search changes.
 *
 * @var array                              $settings
 * @var \SHELFGRID\Blocks\Filter_Sort_Block $block
 * @package SHELFGRID_PF
 */

use SHELFGRID_PF\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_state = Frontend::state();
$shelfgrid_q     = (string) ( $shelfgrid_state['q'] ?? '' );
$shelfgrid_cur   = (string) ( $shelfgrid_state['sort'] ?? ( '' !== $shelfgrid_q ? 'relevance' : 'popular' ) );
$shelfgrid_opts  = '<option value="relevance"' . selected( $shelfgrid_cur, 'relevance', false ) . ( '' === $shelfgrid_q ? ' hidden disabled' : '' ) . '>' . esc_html__( 'Best match', 'shelfgrid' ) . '</option>';
foreach ( $block::SORTS as $shelfgrid_key => $shelfgrid_default ) {
	$shelfgrid_text = trim( (string) ( $settings[ 'sort_' . str_replace( '-', '_', $shelfgrid_key ) ] ?? $shelfgrid_default ) );
	if ( '' !== $shelfgrid_text ) {
		$shelfgrid_opts .= '<option value="' . esc_attr( $shelfgrid_key ) . '"' . selected( $shelfgrid_cur, $shelfgrid_key, false ) . '>' . esc_html( $shelfgrid_text ) . '</option>';
	}
}

// Filters button + off-screen sidebar: the Product Filter block's drawer markup, so the
// same script opens, closes and lifts it. A panel that holds this sort block is not nested again.
$shelfgrid_drawer = '';
$shelfgrid_panel  = (int) ( $settings['filter_panel'] ?? 0 );
if ( 'yes' === ( $settings['filter_button'] ?? '' ) && empty( $GLOBALS['shelfgrid_pf_sort_depth'] ) ) {
	$shelfgrid_text = trim( (string) ( $settings['filter_text'] ?? '' ) );
	$shelfgrid_text = '' !== $shelfgrid_text ? $shelfgrid_text : __( 'Filters', 'shelfgrid' );
	$GLOBALS['shelfgrid_pf_sort_depth'] = 1;
	$shelfgrid_html = $shelfgrid_panel ? SHELFGRID_PF\Post_Type::render( $shelfgrid_panel ) : '';
	$GLOBALS['shelfgrid_pf_sort_depth'] = 0;
	if ( '' !== trim( $shelfgrid_html ) ) {
		$shelfgrid_show = in_array( $settings['filter_show'] ?? '', [ 'tablet', 'mobile' ], true ) ? $settings['filter_show'] : 'all';
		$shelfgrid_side = 'right' === ( $settings['filter_side'] ?? '' ) ? ' shelfgrid-pf-embed--right' : '';
		$shelfgrid_drawer = '<div class="shelfgrid-pf-embed shelfgrid-pf-embed--offcanvas shelfgrid-pf-embed--drawer-' . esc_attr( $shelfgrid_show ) . $shelfgrid_side . '" data-ajax-target=".shelfgrid-kc-paged"' . ( 'yes' === ( $settings['filter_autoclose'] ?? 'yes' ) ? ' data-autoclose="1"' : '' ) . '>'
			. '<button type="button" class="shelfgrid-pf-embed__open" data-sgpf-open aria-expanded="false"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M4 6h16M7 12h10M10 18h4"/></svg>' . esc_html( $shelfgrid_text ) . '</button>'
			. '<div class="shelfgrid-pf-embed__panel" role="dialog" aria-label="' . esc_attr( $shelfgrid_text ) . '">'
			. '<div class="shelfgrid-pf-embed__bar"><span>' . esc_html( $shelfgrid_text ) . '</span><button type="button" class="shelfgrid-pf-embed__close shelfgrid-d-inline-flex" data-sgpf-close aria-label="' . esc_attr__( 'Close filters', 'shelfgrid' ) . '"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg></button></div>'
			. $shelfgrid_html
			. '</div><div class="shelfgrid-pf-embed__scrim" data-sgpf-close hidden></div></div>';
	} elseif ( \SHELFGRID_BC\Plugin::is_editor_preview() ) {
		$shelfgrid_drawer = '<div class="shelfgrid-pf__note">Pick a filter panel for the Filters button.</div>';
	}
}

echo $block->open_box( $settings, 'sort', [], __( 'Sort', 'shelfgrid' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
if ( $shelfgrid_drawer ) {
	echo '<div class="shelfgrid-pf__sort-bar">';
	if ( 'after' !== ( $settings['filter_position'] ?? '' ) ) {
		echo $shelfgrid_drawer; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	}
}
echo '<label class="shelfgrid-pf__sort shelfgrid-d-flex">';
if ( '' !== trim( (string) $settings['label'] ) ) {
	echo '<span class="shelfgrid-pf__sort-label">' . esc_html( $settings['label'] ) . '</span>';
}
echo $block::select_html( '', $shelfgrid_opts ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
echo '</label>';
if ( $shelfgrid_drawer ) {
	if ( 'after' === ( $settings['filter_position'] ?? '' ) ) {
		echo $shelfgrid_drawer; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	}
	echo '</div>';
}
echo $block->close_box(); // phpcs:ignore WordPress.Security.EscapeOutput
