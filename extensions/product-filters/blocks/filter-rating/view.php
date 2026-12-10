<?php
/**
 *   <div class="shelfgrid-pf shelfgrid-pf--rating" data-sgpf="rating">
 *     …box…
 *       <ul class="shelfgrid-pf__list">
 *         <li class="shelfgrid-pf__item"><label class="shelfgrid-pf__option shelfgrid-d-flex">
 *           <input type="radio" class="shelfgrid-pf__input" name="sgpf-rating-{id}" value="4"><span class="shelfgrid-pf__mark"></span>
 *           <span class="shelfgrid-pf__stars shelfgrid-d-inline-block">★★★★★<span class="shelfgrid-pf__stars-fill" style="width:80%">★★★★★</span></span>
 *           <span class="shelfgrid-pf__name">& up</span></label></li>
 *
 * @var array                                $settings
 * @var \SHELFGRID\Blocks\Filter_Rating_Block $block
 * @package SHELFGRID_PF
 */

use SHELFGRID_PF\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_state = Frontend::state();
$shelfgrid_cur   = max( 0, min( 4, (int) ( $shelfgrid_state['rating'] ?? 0 ) ) );
$shelfgrid_name  = 'sgpf-rating-' . $block->get_id();
$shelfgrid_rows  = '';
for ( $shelfgrid_r = 4; $shelfgrid_r >= max( 1, (int) $settings['from'] ); $shelfgrid_r-- ) {
	/* translators: %d: stars */
	$shelfgrid_label = sprintf( _n( '%d star & up', '%d stars & up', $shelfgrid_r, 'shelfgrid' ), $shelfgrid_r );
	$shelfgrid_rows .= sprintf(
		'<li class="shelfgrid-pf__item"><label class="shelfgrid-pf__option shelfgrid-d-flex"><input type="radio" class="shelfgrid-pf__input" name="%1$s" value="%2$d"%3$s><span class="shelfgrid-pf__mark" aria-hidden="true"></span><span class="shelfgrid-pf__stars shelfgrid-d-inline-block" role="img" aria-label="%4$s">★★★★★<span class="shelfgrid-pf__stars-fill" style="width:%5$d%%" aria-hidden="true">★★★★★</span></span><span class="shelfgrid-pf__name">%6$s</span></label></li>',
		esc_attr( $shelfgrid_name ),
		$shelfgrid_r,
		checked( $shelfgrid_cur, $shelfgrid_r, false ),
		esc_attr( $shelfgrid_label ),
		$shelfgrid_r * 20,
		esc_html( $settings['up_text'] )
	);
}
if ( 'yes' === $settings['show_any'] ) {
	$shelfgrid_rows .= sprintf(
		'<li class="shelfgrid-pf__item"><label class="shelfgrid-pf__option shelfgrid-d-flex"><input type="radio" class="shelfgrid-pf__input" name="%1$s" value="0"%2$s><span class="shelfgrid-pf__mark" aria-hidden="true"></span><span class="shelfgrid-pf__name">%3$s</span></label></li>',
		esc_attr( $shelfgrid_name ),
		checked( $shelfgrid_cur, 0, false ),
		esc_html( $settings['any_text'] )
	);
}

echo $block->open_box( $settings, 'rating', [], __( 'Rating', 'shelfgrid' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
echo '<ul class="shelfgrid-pf__list">' . $shelfgrid_rows . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
echo $block->close_box(); // phpcs:ignore WordPress.Security.EscapeOutput
