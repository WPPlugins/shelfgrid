<?php
/**
 *   <div class="shelfgrid-pf shelfgrid-pf--swatches shelfgrid-pf--swatches-{display}" data-sgpf="terms" data-param="color" data-multi="1" data-hide-empty="1">
 *     …box…
 *       <div class="shelfgrid-pf__swatches shelfgrid-d-flex">
 *         <button type="button" class="shelfgrid-pf__swatch shelfgrid-d-inline-flex" data-term="38" aria-pressed="false" title="Black">
 *           <span class="shelfgrid-pf__dot" style="background-color:#111"></span>     (or <img class="shelfgrid-pf__dot">)
 *           <span class="shelfgrid-pf__name">Black</span><span class="shelfgrid-pf__count">3</span>
 *         </button>
 *
 * The dot colour / image is per-term data, so it is printed inline.
 *
 * @var array                                  $settings
 * @var \SHELFGRID\Blocks\Filter_Swatches_Block $block
 * @package SHELFGRID_PF
 */

use SHELFGRID_PF\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_tax   = (string) $settings['taxonomy'];
$shelfgrid_facet = Frontend::facets()[ $shelfgrid_tax ] ?? null;
if ( ! $shelfgrid_facet ) {
	if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) {
		echo '<p class="shelfgrid-pf__note">No terms to filter by for this taxonomy yet.</p>';
	}
	return;
}

$shelfgrid_display = in_array( $settings['display'], [ 'swatch', 'label', 'button' ], true ) ? $settings['display'] : 'swatch';
$shelfgrid_counts  = Frontend::counts()[ $shelfgrid_tax ] ?? [];
$shelfgrid_sel     = Frontend::selected( $shelfgrid_facet['param'] );
$shelfgrid_show    = 'yes' === $settings['show_count'] && 'swatch' !== $shelfgrid_display;
$shelfgrid_hide    = 'yes' === $settings['hide_empty'];

$shelfgrid_terms = (array) $shelfgrid_facet['terms'];
$shelfgrid_multi = 'multi' === ( $settings['selection'] ?? '' ) || ( 'single' !== ( $settings['selection'] ?? '' ) && ! empty( $shelfgrid_facet['multi'] ) );
$shelfgrid_cat   = 'product_cat' === $shelfgrid_tax;
$shelfgrid_level = $shelfgrid_cat && in_array( $settings['cat_levels'] ?? '', [ 'drill', 'top', 'all' ], true ) ? $settings['cat_levels'] : 'all';

// Categories: parents before their children. "top" keeps the top level; "drill" puts the
// sub-categories in a second row, each shown once its parent (or anything under it) is picked.
$shelfgrid_kids = [];
foreach ( (array) $shelfgrid_facet['order'] as $shelfgrid_id ) {
	$shelfgrid_p = $shelfgrid_cat ? (int) ( $shelfgrid_terms[ $shelfgrid_id ]['p'] ?? 0 ) : 0;
	$shelfgrid_kids[ isset( $shelfgrid_terms[ $shelfgrid_p ] ) ? $shelfgrid_p : 0 ][] = (int) $shelfgrid_id;
}
$shelfgrid_order = [];
$shelfgrid_walk  = static function ( $parent ) use ( &$shelfgrid_walk, &$shelfgrid_order, $shelfgrid_kids ) {
	foreach ( $shelfgrid_kids[ $parent ] ?? [] as $id ) {
		$shelfgrid_order[] = $id;
		$shelfgrid_walk( $id );
	}
};
$shelfgrid_walk( 0 );
// A term is "active" when it or a term under it is picked: its sub-categories then show.
$shelfgrid_active = [];
foreach ( $shelfgrid_sel as $shelfgrid_id ) {
	$shelfgrid_guard = 0;
	for ( $shelfgrid_up = $shelfgrid_id; $shelfgrid_up && $shelfgrid_guard++ < 10; $shelfgrid_up = (int) ( $shelfgrid_terms[ $shelfgrid_up ]['p'] ?? 0 ) ) {
		$shelfgrid_active[ $shelfgrid_up ] = true;
	}
}

$shelfgrid_html = '';
$shelfgrid_sub  = '';
foreach ( $shelfgrid_order as $shelfgrid_id ) {
	$shelfgrid_t      = $shelfgrid_terms[ $shelfgrid_id ];
	$shelfgrid_parent = $shelfgrid_cat ? (int) ( $shelfgrid_t['p'] ?? 0 ) : 0;
	if ( $shelfgrid_parent && 'top' === $shelfgrid_level ) {
		continue;
	}
	$shelfgrid_is_sub = $shelfgrid_parent && 'drill' === $shelfgrid_level;
	$shelfgrid_n  = (int) ( $shelfgrid_counts[ $shelfgrid_id ] ?? 0 );
	$shelfgrid_on = in_array( (int) $shelfgrid_id, $shelfgrid_sel, true );
	$shelfgrid_d  = '';
	if ( 'button' !== $shelfgrid_display ) {
		if ( ! empty( $shelfgrid_t['img'] ) ) {
			$shelfgrid_d = '<img class="shelfgrid-pf__dot" src="' . esc_url( $shelfgrid_t['img'] ) . '" alt="" loading="lazy">';
		} elseif ( ! empty( $shelfgrid_t['hex'] ) ) {
			$shelfgrid_d = '<span class="shelfgrid-pf__dot" style="background-color:' . esc_attr( $shelfgrid_t['hex'] ) . '"></span>';
		}
	}
	// A dot-only swatch with no colour or image shows its name instead.
	$shelfgrid_name = 'swatch' !== $shelfgrid_display || '' === $shelfgrid_d;
	$shelfgrid_button = sprintf(
		'<button type="button" class="shelfgrid-pf__swatch shelfgrid-d-inline-flex%1$s" data-term="%2$d" aria-pressed="%3$s" title="%4$s"%5$s>%6$s%7$s%8$s</button>',
		( '' === $shelfgrid_d ? ' is-text' : '' ) . ( $shelfgrid_is_sub && ! isset( $shelfgrid_active[ $shelfgrid_parent ] ) ? ' is-drill-off' : '' ) . '" data-parent="' . ( $shelfgrid_is_sub ? $shelfgrid_parent : 0 ),
		$shelfgrid_id,
		$shelfgrid_on ? 'true' : 'false',
		esc_attr( $shelfgrid_t['n'] . ( 'yes' === $settings['show_count'] ? ' (' . number_format_i18n( $shelfgrid_n ) . ')' : '' ) ),
		$shelfgrid_hide && ! $shelfgrid_n && ! $shelfgrid_on ? ' hidden' : '',
		$shelfgrid_d,
		$shelfgrid_name ? '<span class="shelfgrid-pf__name">' . esc_html( $shelfgrid_t['n'] ) . '</span>' : '<span class="screen-reader-text">' . esc_html( $shelfgrid_t['n'] ) . '</span>',
		$block::count_html( $shelfgrid_n, $shelfgrid_show )
	);
	if ( $shelfgrid_is_sub ) {
		$shelfgrid_sub .= $shelfgrid_button;
	} else {
		$shelfgrid_html .= $shelfgrid_button;
	}
}

$shelfgrid_open = $block->open_box(
	$settings,
	'terms',
	[
		'param'      => $shelfgrid_facet['param'],
		'multi'      => $shelfgrid_multi ? '1' : '0',
		'drill'      => 'drill' === $shelfgrid_level ? '1' : '0',
		'hide-empty' => $shelfgrid_hide ? '1' : '0',
	],
	$shelfgrid_facet['label']
);
// One more class on the root for the display mode.
echo str_replace( 'class="shelfgrid-pf shelfgrid-pf--terms"', 'class="shelfgrid-pf shelfgrid-pf--terms shelfgrid-pf--swatches shelfgrid-pf--swatches-' . esc_attr( $shelfgrid_display ) . '"', $shelfgrid_open ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
echo '<div class="shelfgrid-pf__swatches shelfgrid-d-flex">' . $shelfgrid_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
if ( '' !== $shelfgrid_sub ) {
	echo '<div class="shelfgrid-pf__swatches shelfgrid-d-flex shelfgrid-pf__swatches--sub"' . ( substr_count( $shelfgrid_sub, 'is-drill-off' ) === substr_count( $shelfgrid_sub, '<button' ) ? ' hidden' : '' ) . '>' . $shelfgrid_sub . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
}
echo $block->close_box(); // phpcs:ignore WordPress.Security.EscapeOutput
