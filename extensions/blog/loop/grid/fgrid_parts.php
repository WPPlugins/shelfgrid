<?php
/**
 * Grid loop — Feature Grid (news-element's magazine-21, magazine-8 and
 * backgroundgrid). The style is fgrid_{layout}_{big}{others}
 * (see Grid_Loop::FGRID):
 *
 *   layout  rpt    1 big + 2 half, repeating            (magazine-21)
 *           first  1 big, then every other post in a grid (magazine-8)
 *           stack  every post full width                 (magazine-21 style 3)
 *           brick  wide + narrow, then narrow + wide      (backgroundgrid)
 *           duo3   2 half + 3 third, repeating           (backgroundgrid-b)
 *           zig6   big + 2 quarter, then 2 quarter + big  (backgroundgrid-c One)
 *           mid3   quarter + big + quarter, repeating     (backgroundgrid-c Two)
 *   big / others   c = card (image + text), o = overlay (caption on image)
 *
 * "Big" posts use the Big post meta / excerpt / image (meta, excerpt, img);
 * the others the Other posts ones (meta_r, excerpt_r, img_r). In brick the
 * wide posts (1st and 4th of every four) are "big". Positions count across
 * pages: keep "per page" a multiple of 3 (rpt, mid3), 4 (brick), 5 (duo3) or 6 (zig6); with first
 * only the very first post is big.
 *
 * Included with $wp_query and $opts in scope (Grid_Loop::render_items()).
 *
 * @package SHELFGRID
 */

use SHELFGRID_BLOG\Grid_Loop;
use SHELFGRID_BLOG\Khobish_Helper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

preg_match( '/^fgrid_(rpt|first|stack|brick|duo3|zig6|mid3)_([co])([co])$/', $opts['style'], $fg );
$shelfgrid_fg_layout = $fg[1] ?? 'rpt';
$shelfgrid_fg_big_ov = 'o' === ( $fg[2] ?? 'c' );
$shelfgrid_fg_oth_ov = 'o' === ( $fg[3] ?? 'c' );

if ( $wp_query->have_posts() ) :
	while ( $wp_query->have_posts() ) :
		$wp_query->the_post();
		$shelfgrid_pos = (int) Grid_Loop::item_number( $wp_query, array_merge( $opts, array( 'num_pad' => false ) ) );
		if ( 'rpt' === $shelfgrid_fg_layout ) {
			$shelfgrid_big = 1 === $shelfgrid_pos % 3;
		} elseif ( 'brick' === $shelfgrid_fg_layout ) {
			$shelfgrid_big = in_array( $shelfgrid_pos % 4, array( 0, 1 ), true ); // 1st and 4th of every four.
		} elseif ( 'duo3' === $shelfgrid_fg_layout ) {
			$shelfgrid_big = in_array( $shelfgrid_pos % 5, array( 1, 2 ), true ); // 1st and 2nd of every five.
		} elseif ( 'zig6' === $shelfgrid_fg_layout ) {
			$shelfgrid_big = in_array( $shelfgrid_pos % 6, array( 0, 1 ), true ); // 1st and 6th of every six.
		} elseif ( 'mid3' === $shelfgrid_fg_layout ) {
			$shelfgrid_big = 2 === $shelfgrid_pos % 3; // the middle of every three.
		} else {
			$shelfgrid_big = 1 === $shelfgrid_pos;
		}
		$shelfgrid_ov = $shelfgrid_big ? $shelfgrid_fg_big_ov : $shelfgrid_fg_oth_ov;

		if ( 'brick' === $shelfgrid_fg_layout ) {
			$shelfgrid_cols = $shelfgrid_big ? 'fgrid-col-wide' : 'fgrid-col-narrow';
		} elseif ( 'duo3' === $shelfgrid_fg_layout ) {
			$shelfgrid_cols = $shelfgrid_big ? 'fgrid-col-half' : 'fgrid-col-third';
		} elseif ( in_array( $shelfgrid_fg_layout, array( 'zig6', 'mid3' ), true ) ) {
			$shelfgrid_cols = $shelfgrid_big ? 'fgrid-col-half' : 'fgrid-col-quarter';
		} elseif ( $shelfgrid_big || 'stack' === $shelfgrid_fg_layout ) {
			$shelfgrid_cols = 'fgrid-col-full';
		} else {
			$shelfgrid_cols = 'rpt' === $shelfgrid_fg_layout ? 'fgrid-col-half' : 'fgrid-col-grid';
		}

		$shelfgrid_item  = 'sgb-grid-item post-item sgb-d-flex pos-relative ' . ( $shelfgrid_big ? 'fgrid-full' : 'fgrid-half' );
		$shelfgrid_item .= $shelfgrid_ov ? ' fgrid-overlay abs-excerpt no-overflow' : ' fgrid-card';
		?>
		<div class="sgb-df-20 sgb-d-flex <?php echo esc_attr( $shelfgrid_cols ); ?>">
		<article class="<?php echo esc_attr( $shelfgrid_item ); ?>">
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="ft-thumbwrap pos-relative no-overflow<?php echo $shelfgrid_ov ? ' has-overlay' : ''; ?>">
					<a href="<?php the_permalink(); ?>" aria-label="<?php the_title_attribute(); ?>">
						<?php echo Khobish_Helper::madmag_lazy_img( get_the_ID(), $shelfgrid_big ? $opts['img'] : $opts['img_r'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
					<div class="khboverlaythumb"><?php echo Khobish_Helper::khobish_single_category_bg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				</div>
			<?php endif; ?>
			<div class="excerpt-wrap">
				<?php Khobish_Helper::ae_build_postmeta( $shelfgrid_big ? $opts['meta'] : $opts['meta_r'], $shelfgrid_big ? $opts['excerpt'] : $opts['excerpt_r'] ); ?>
			</div>
		</article>
		</div>
		<?php
	endwhile;
	wp_reset_postdata();
else :
	echo '<p class="sgb-grid-empty">' . esc_html__( 'No posts found.', 'shelfgrid' ) . '</p>';
endif;
