<?php
/**
 * Grid loop — Style 1: classic card (image on top, meta below).
 *
 * Included by Grid_Loop::render_items() for the first page and for every
 * AJAX page, with $wp_query (WP_Query) and $opts (normalised options) in scope.
 *
 * @package SHELFGRID
 */

use SHELFGRID_BLOG\Khobish_Helper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( $wp_query->have_posts() ) :
	while ( $wp_query->have_posts() ) :
		$wp_query->the_post();
		?>
		<div class="sgb-df-20 sgb-d-flex">  
		<div class="sgb-grid-item post-item sgb-d-flex">
			<div class="ft-thumbwrap no-overflow">
				<a href="<?php the_permalink(); ?>" aria-label="<?php the_title_attribute(); ?>">
					<?php // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo Khobish_Helper::madmag_lazy_img( get_the_ID(), $opts['img'] ); ?>
				</a>
				<div class="khboverlaythumb"><?php echo Khobish_Helper::khobish_single_category_bg(); ?></div>
			</div>
			<div class="excerpt-wrap">
				<div class="inner"><?php Khobish_Helper::ae_build_postmeta( $opts['meta'], $opts['excerpt'] ); ?></div>
			</div>
		</div>
		</div>
		<?php
	endwhile;
	wp_reset_postdata();
else :
	echo '<p class="sgb-grid-empty">' . esc_html__( 'No posts found.', 'shelfgrid' ) . '</p>';
endif;
