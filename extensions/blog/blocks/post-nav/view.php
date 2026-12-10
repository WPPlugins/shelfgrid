<?php
/**
 * Post Navigation — previous / next post of the viewed post (or of the
 * Preview post in the editor and in the template's own preview).
 *
 * @var array                           $settings
 * @var \SHELFGRID_BLOG\Blocks\Post_Nav_Block  $block
 * @package SHELFGRID
 */

use SHELFGRID_BLOG\Blocks\Post_Meta_Block;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = Post_Meta_Block::current_post_id( $settings );
if ( ! $post_id ) {
	return;
}

$shelfgrid_show = in_array( $settings['show'] ?? '', array( 'prev', 'next' ), true ) ? $settings['show'] : 'both';
$shelfgrid_same = 'yes' === ( $settings['same_cat'] ?? '' );

// get_adjacent_post() works from the global post.
global $post;
$shelfgrid_pn_prev = $post;
$post         = get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

$shelfgrid_links = array();
if ( 'next' !== $shelfgrid_show ) {
	$shelfgrid_links['prev'] = get_adjacent_post( $shelfgrid_same, '', true );
}
if ( 'prev' !== $shelfgrid_show ) {
	$shelfgrid_links['next'] = get_adjacent_post( $shelfgrid_same, '', false );
}

$post = $shelfgrid_pn_prev; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

$shelfgrid_links = array_filter( $shelfgrid_links );
if ( ! $shelfgrid_links ) {
	return;
}

$shelfgrid_thumb = 'yes' === ( $settings['thumb'] ?? 'yes' );
?>
<nav class="sgb-pnav" aria-label="<?php esc_attr_e( 'Post navigation', 'shelfgrid' ); ?>">
	<?php foreach ( $shelfgrid_links as $shelfgrid_dir => $shelfgrid_adj ) : ?>
		<a class="sgb-pnav-item is-<?php echo esc_attr( $shelfgrid_dir ); ?> sgb-link" href="<?php echo esc_url( get_permalink( $shelfgrid_adj ) ); ?>" rel="<?php echo esc_attr( $shelfgrid_dir ); ?>">
			<span class="sgb-pnav-label"><?php echo esc_html( (string) ( 'prev' === $shelfgrid_dir ? ( $settings['prev_label'] ?? '' ) : ( $settings['next_label'] ?? '' ) ) ); ?></span>
			<span class="sgb-pnav-body">
				<?php
				if ( $shelfgrid_thumb && has_post_thumbnail( $shelfgrid_adj ) ) {
					echo get_the_post_thumbnail( $shelfgrid_adj, 'thumbnail', array( 'class' => 'sgb-pnav-thumb', 'loading' => 'lazy' ) );
				}
				?>
				<span class="sgb-pnav-title"><?php echo esc_html( get_the_title( $shelfgrid_adj ) ); ?></span>
			</span>
		</a>
	<?php endforeach; ?>
</nav>
