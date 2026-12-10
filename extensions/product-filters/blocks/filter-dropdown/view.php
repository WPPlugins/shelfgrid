<?php
/**
 *   <div class="shelfgrid-pf shelfgrid-pf--dropdown" data-sgpf="dropdown" data-param="brand" data-hide-empty="1" data-counts="1">
 *     …box…
 *       <span class="shelfgrid-pf__select-wrap shelfgrid-d-inline-flex"><select class="shelfgrid-pf__select">
 *         <option value="">All brands</option><option value="7" data-name="Acme">Acme (12)</option>
 *       </select><svg class="shelfgrid-pf__select-arrow"/></span>
 *
 * @var array                                  $settings
 * @var \SHELFGRID\Blocks\Filter_Dropdown_Block $block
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
$shelfgrid_terms  = (array) $shelfgrid_facet['terms'];
$shelfgrid_first  = trim( (string) $settings['placeholder'] );
if ( '' === $shelfgrid_first ) {
	/* translators: %s: filter name, e.g. "Brand" */
	$shelfgrid_first = sprintf( __( 'All %s', 'shelfgrid' ), $shelfgrid_facet['label'] );
}

// Depth of each term (categories), for the indent.
$shelfgrid_depth = static function ( $id ) use ( $shelfgrid_terms ) {
	$d = 0;
	while ( ! empty( $shelfgrid_terms[ $id ]['p'] ) && $d < 8 ) {
		$id = (int) $shelfgrid_terms[ $id ]['p'];
		++$d;
	}
	return $d;
};

// Parents before their children, in term order.
$shelfgrid_kids = [];
foreach ( (array) $shelfgrid_facet['order'] as $shelfgrid_id ) {
	$shelfgrid_p = (int) ( $shelfgrid_terms[ $shelfgrid_id ]['p'] ?? 0 );
	$shelfgrid_kids[ isset( $shelfgrid_terms[ $shelfgrid_p ] ) ? $shelfgrid_p : 0 ][] = (int) $shelfgrid_id;
}
$shelfgrid_ordered = [];
$shelfgrid_walk    = static function ( $parent ) use ( &$shelfgrid_walk, &$shelfgrid_ordered, $shelfgrid_kids ) {
	foreach ( $shelfgrid_kids[ $parent ] ?? [] as $id ) {
		$shelfgrid_ordered[] = $id;
		$shelfgrid_walk( $id );
	}
};
$shelfgrid_walk( 0 );

/*
 * Several (multi select): a button that opens a check-box list. It is a "terms" root like the
 * Checkbox filter, so the script counts, ticks and toggles it the same way.
 *
 *   <div class="shelfgrid-pf shelfgrid-pf--terms shelfgrid-pf--dropdown-multi" data-sgpf="terms" data-multi="1" data-first="All categories" data-many="%d selected">
 *     <div class="shelfgrid-pf__dd">
 *       <button class="shelfgrid-pf__select shelfgrid-pf__dd-btn" aria-expanded="false"><span class="shelfgrid-pf__dd-label">All categories</span><svg class="shelfgrid-pf__select-arrow"/></button>
 *       <div class="shelfgrid-pf__dd-menu" hidden><ul class="shelfgrid-pf__list"> … the Checkbox filter's items … </ul></div>
 */
if ( 'multi' === ( $settings['selection'] ?? '' ) ) {
	$shelfgrid_list = static function ( $parent ) use ( &$shelfgrid_list, $shelfgrid_kids, $shelfgrid_terms, $shelfgrid_counts, $shelfgrid_sel, $shelfgrid_show, $shelfgrid_hide, $block ) {
		if ( empty( $shelfgrid_kids[ $parent ] ) ) {
			return '';
		}
		$html = '';
		foreach ( $shelfgrid_kids[ $parent ] as $id ) {
			$n    = (int) ( $shelfgrid_counts[ $id ] ?? 0 );
			$on   = in_array( $id, $shelfgrid_sel, true );
			$html .= '<li class="shelfgrid-pf__item" data-term="' . esc_attr( $id ) . '"' . ( $shelfgrid_hide && ! $n && ! $on ? ' hidden' : '' ) . '>'
				. '<label class="shelfgrid-pf__option shelfgrid-d-flex"><input type="checkbox" class="shelfgrid-pf__input" value="' . esc_attr( $id ) . '"' . checked( $on, true, false ) . '><span class="shelfgrid-pf__mark" aria-hidden="true"></span>'
				. '<span class="shelfgrid-pf__name">' . esc_html( $shelfgrid_terms[ $id ]['n'] ) . '</span>' . $block::count_html( $n, $shelfgrid_show ) . '</label>'
				. $shelfgrid_list( $id )
				. '</li>';
		}
		return '<ul class="shelfgrid-pf__list">' . $html . '</ul>';
	};
	$shelfgrid_many  = trim( (string) ( $settings['many_text'] ?? '' ) );
	$shelfgrid_many  = '' !== $shelfgrid_many ? $shelfgrid_many : /* translators: %d: number of selected options */ __( '%d selected', 'shelfgrid' );
	$shelfgrid_names = [];
	foreach ( $shelfgrid_sel as $shelfgrid_id ) {
		if ( isset( $shelfgrid_terms[ $shelfgrid_id ] ) ) {
			$shelfgrid_names[] = $shelfgrid_terms[ $shelfgrid_id ]['n'];
		}
	}
	if ( ! $shelfgrid_names ) {
		$shelfgrid_label = $shelfgrid_first;
	} elseif ( count( $shelfgrid_names ) > 2 ) {
		$shelfgrid_label = str_replace( '%d', (string) count( $shelfgrid_names ), $shelfgrid_many );
	} else {
		$shelfgrid_label = implode( ', ', $shelfgrid_names );
	}
	$shelfgrid_open = $block->open_box(
		$settings,
		'terms',
		[
			'param'      => $shelfgrid_facet['param'],
			'multi'      => '1',
			'hide-empty' => $shelfgrid_hide ? '1' : '0',
			'first'      => $shelfgrid_first,
			'many'       => $shelfgrid_many,
		],
		$shelfgrid_facet['label']
	);
	echo str_replace( 'class="shelfgrid-pf shelfgrid-pf--terms"', 'class="shelfgrid-pf shelfgrid-pf--terms shelfgrid-pf--dropdown-multi"', $shelfgrid_open ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
	echo '<div class="shelfgrid-pf__dd"><span class="shelfgrid-pf__select-wrap shelfgrid-d-inline-flex">'
		. '<button type="button" class="shelfgrid-pf__select shelfgrid-pf__dd-btn" aria-expanded="false" aria-label="' . esc_attr( $shelfgrid_facet['label'] ) . '"><span class="shelfgrid-pf__dd-label">' . esc_html( $shelfgrid_label ) . '</span></button>'
		. '<svg class="shelfgrid-pf__select-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg></span>'
		. '<div class="shelfgrid-pf__dd-menu" hidden>' . $shelfgrid_list( 0 ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	echo $block->close_box(); // phpcs:ignore WordPress.Security.EscapeOutput
	return;
}

$shelfgrid_opts = '<option value="">' . esc_html( $shelfgrid_first ) . '</option>';
foreach ( $shelfgrid_ordered as $shelfgrid_id ) {
	$shelfgrid_n    = (int) ( $shelfgrid_counts[ $shelfgrid_id ] ?? 0 );
	$shelfgrid_on   = in_array( $shelfgrid_id, $shelfgrid_sel, true );
	$shelfgrid_name = str_repeat( '— ', $shelfgrid_depth( $shelfgrid_id ) ) . $shelfgrid_terms[ $shelfgrid_id ]['n'];
	$shelfgrid_opts .= sprintf(
		'<option value="%1$d" data-name="%2$s"%3$s%4$s>%5$s</option>',
		$shelfgrid_id,
		esc_attr( $shelfgrid_name ),
		selected( $shelfgrid_on, true, false ),
		$shelfgrid_hide && ! $shelfgrid_n && ! $shelfgrid_on ? ' hidden disabled' : '',
		esc_html( $shelfgrid_name . ( $shelfgrid_show ? ' (' . number_format_i18n( $shelfgrid_n ) . ')' : '' ) )
	);
}

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- open_box() escapes every part.
echo $block->open_box(
	$settings,
	'dropdown',
	[
		'param'      => $shelfgrid_facet['param'],
		'hide-empty' => $shelfgrid_hide ? '1' : '0',
		'counts'     => $shelfgrid_show ? '1' : '0',
	],
	$shelfgrid_facet['label']
);
// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
echo $block::select_html( ' aria-label="' . esc_attr( $shelfgrid_facet['label'] ) . '"', $shelfgrid_opts ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
echo $block->close_box(); // phpcs:ignore WordPress.Security.EscapeOutput
