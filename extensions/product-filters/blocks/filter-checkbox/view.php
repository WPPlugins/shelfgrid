<?php
/**
 *   <div class="shelfgrid-pf shelfgrid-pf--terms" data-sgpf="terms" data-param="pcat" data-multi="0" data-hide-empty="1">
 *     …box…
 *       <input class="shelfgrid-pf__find">
 *       <ul class="shelfgrid-pf__list is-collapsed">
 *         <li class="shelfgrid-pf__item [is-extra]" data-term="12">
 *           <label class="shelfgrid-pf__option shelfgrid-d-flex"><input type="checkbox" class="shelfgrid-pf__input" value="12"><span class="shelfgrid-pf__mark"></span>
 *             <span class="shelfgrid-pf__name">Shoes</span><span class="shelfgrid-pf__count">8</span></label>
 *           <ul class="shelfgrid-pf__list"> … children … </ul>
 *         </li>
 *       </ul>
 *       <button class="shelfgrid-pf__more shelfgrid-d-inline-block" data-more="Show more" data-less="Show less">Show more</button>
 *
 * @var array                                  $settings
 * @var \SHELFGRID\Blocks\Filter_Checkbox_Block $block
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

$shelfgrid_counts = Frontend::counts()[ $shelfgrid_tax ] ?? [];
$shelfgrid_sel    = Frontend::selected( $shelfgrid_facet['param'] );
$shelfgrid_show   = 'yes' === $settings['show_count'];
$shelfgrid_hide   = 'yes' === $settings['hide_empty'];
$shelfgrid_tree   = 'product_cat' === $shelfgrid_tax && 'yes' === $settings['tree'];
$shelfgrid_limit  = max( 0, (int) $settings['limit'] );
$shelfgrid_terms  = (array) $shelfgrid_facet['terms'];
$shelfgrid_expand = $shelfgrid_tree && 'yes' === ( $settings['expandable'] ?? '' );
$shelfgrid_icon   = 'chevron' === ( $settings['expand_icon'] ?? '' ) ? 'chevron' : 'plus';
$shelfgrid_multi  = 'multi' === ( $settings['selection'] ?? '' ) || ( 'single' !== ( $settings['selection'] ?? '' ) && ! empty( $shelfgrid_facet['multi'] ) );

// Expandable tree: the parents of every picked term start open.
$shelfgrid_open = [];
foreach ( $shelfgrid_sel as $shelfgrid_id ) {
	$shelfgrid_guard = 0;
	for ( $shelfgrid_up = (int) ( $shelfgrid_terms[ $shelfgrid_id ]['p'] ?? 0 ); $shelfgrid_up && $shelfgrid_guard++ < 10; $shelfgrid_up = (int) ( $shelfgrid_terms[ $shelfgrid_up ]['p'] ?? 0 ) ) {
		$shelfgrid_open[ $shelfgrid_up ] = true;
	}
}

// Children by parent (flat list: everything under 0).
$shelfgrid_kids = [];
foreach ( (array) $shelfgrid_facet['order'] as $shelfgrid_id ) {
	$shelfgrid_parent = $shelfgrid_tree ? (int) ( $shelfgrid_terms[ $shelfgrid_id ]['p'] ?? 0 ) : 0;
	if ( $shelfgrid_parent && ! isset( $shelfgrid_terms[ $shelfgrid_parent ] ) ) {
		$shelfgrid_parent = 0;
	}
	$shelfgrid_kids[ $shelfgrid_parent ][] = (int) $shelfgrid_id;
}

$shelfgrid_list = static function ( $parent, $top ) use ( &$shelfgrid_list, $shelfgrid_kids, $shelfgrid_terms, $shelfgrid_counts, $shelfgrid_sel, $shelfgrid_show, $shelfgrid_hide, $shelfgrid_limit, $shelfgrid_expand, $shelfgrid_icon, $shelfgrid_open, $block ) {
	if ( empty( $shelfgrid_kids[ $parent ] ) ) {
		return '';
	}
	$html  = '';
	$shown = 0;
	foreach ( $shelfgrid_kids[ $parent ] as $id ) {
		$n      = (int) ( $shelfgrid_counts[ $id ] ?? 0 );
		$on     = in_array( $id, $shelfgrid_sel, true );
		$hidden = $shelfgrid_hide && ! $n && ! $on;
		$extra  = $top && $shelfgrid_limit && ! $hidden && $shown >= $shelfgrid_limit && ! $on;
		if ( ! $hidden ) {
			++$shown;
		}
		$kids   = $shelfgrid_list( $id, false );
		$parent = $shelfgrid_expand && '' !== $kids;
		$open   = $parent && isset( $shelfgrid_open[ $id ] );
		$html  .= '<li class="shelfgrid-pf__item' . ( $extra ? ' is-extra' : '' ) . ( $parent ? ' has-kids' . ( $open ? ' is-open' : '' ) : '' ) . '" data-term="' . esc_attr( $id ) . '"' . ( $hidden ? ' hidden' : '' ) . '>';
		$html .= '<label class="shelfgrid-pf__option shelfgrid-d-flex"><input type="checkbox" class="shelfgrid-pf__input" value="' . esc_attr( $id ) . '"' . checked( $on, true, false ) . '><span class="shelfgrid-pf__mark" aria-hidden="true"></span>';
		$html .= '<span class="shelfgrid-pf__name">' . esc_html( $shelfgrid_terms[ $id ]['n'] ) . '</span>' . $block::count_html( $n, $shelfgrid_show ) . '</label>';
		if ( $parent ) {
			$svg   = 'chevron' === $shelfgrid_icon
				? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>'
				: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path class="shelfgrid-pf__toggle-v" d="M12 5v14"/></svg>';
			$html .= '<button type="button" class="shelfgrid-pf__toggle shelfgrid-d-flex shelfgrid-pf__toggle--' . esc_attr( $shelfgrid_icon ) . '" aria-expanded="' . ( $open ? 'true' : 'false' ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: category name */ __( 'Show sub-categories of %s', 'shelfgrid' ), $shelfgrid_terms[ $id ]['n'] ) ) . '">' . $svg . '</button>';
		}
		$html .= $kids;
		$html .= '</li>';
	}
	return '<ul class="shelfgrid-pf__list">' . $html . '</ul>';
};

$shelfgrid_items = $shelfgrid_list( 0, true );
$shelfgrid_more  = $shelfgrid_limit && substr_count( $shelfgrid_items, ' is-extra"' ) > 0;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- open_box() escapes every part.
echo $block->open_box(
	$settings,
	'terms',
	[
		'param'      => $shelfgrid_facet['param'],
		'multi'      => $shelfgrid_multi ? '1' : '0',
		'hide-empty' => $shelfgrid_hide ? '1' : '0',
		'limit'      => $shelfgrid_limit,
	],
	$shelfgrid_facet['label']
);
// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
if ( 'yes' === $settings['find'] ) {
	echo '<input type="search" class="shelfgrid-pf__find" placeholder="' . esc_attr( $settings['find_text'] ) . '" aria-label="' . esc_attr( $settings['find_text'] ) . '">';
}
// The top list collapses to the first "Show First" terms (CSS hides .is-extra until expanded).
echo $shelfgrid_more ? preg_replace( '/^<ul class="shelfgrid-pf__list">/', '<ul class="shelfgrid-pf__list is-collapsed">', $shelfgrid_items ) : $shelfgrid_items; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
if ( $shelfgrid_limit ) {
	echo '<button type="button" class="shelfgrid-pf__more shelfgrid-d-inline-block" data-more="' . esc_attr( $settings['more_text'] ) . '" data-less="' . esc_attr( $settings['less_text'] ) . '"' . ( $shelfgrid_more ? '' : ' hidden' ) . '>' . esc_html( $settings['more_text'] ) . '</button>';
}
echo $block->close_box(); // phpcs:ignore WordPress.Security.EscapeOutput
