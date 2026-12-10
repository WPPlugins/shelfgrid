<?php
/**
 * Related Posts — cards for Post_Related_Block::related() of the viewed post
 * (or of the Preview post in the editor and the template's own preview).
 *
 * @var array                               $settings
 * @var \SHELFGRID_BLOG\Blocks\Post_Related_Block  $block
 * @package SHELFGRID
 */

use SHELFGRID_BLOG\Blocks\Post_Meta_Block;
use SHELFGRID_BLOG\Blocks\Post_Related_Block;
use SHELFGRID_BLOG\Khobish_Helper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = Post_Meta_Block::current_post_id( $settings );
$posts   = $post_id ? Post_Related_Block::related( $post_id, $settings ) : array();
if ( ! $posts ) {
	if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) {
		echo '<p class="sgb-pm-empty">No related posts — pick a Preview post that has some.</p>';
	}
	return;
}

$shelfgrid_layout = in_array( $settings['layout'] ?? '', array( 'list', 'overlay', 'text' ), true ) ? $settings['layout'] : 'grid';
$shelfgrid_metas  = Khobish_Helper::king_buildermeta_to_string( (array) ( $settings['metaf'] ?? array() ) );
$shelfgrid_size   = (string) ( $settings['imgf'] ?? '' ) ?: 'medium_large';
$shelfgrid_len    = max( 1, (int) ( $settings['exc_len'] ?? 16 ) );

global $post;
$shelfgrid_rel_prev = $post;
?>
<div class="sgb-rel is-<?php echo esc_attr( $shelfgrid_layout ); ?>">
	<?php
	foreach ( $posts as $post ) : // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restored below.
		setup_postdata( $post );
		$shelfgrid_thumb = 'text' !== $shelfgrid_layout && has_post_thumbnail() ? get_the_post_thumbnail( $post, $shelfgrid_size, array( 'class' => 'sgb-rel-img', 'loading' => 'lazy' ) ) : '';
		?>
		<article class="sgb-rel-item<?php echo $shelfgrid_thumb ? '' : ' no-thumb'; ?>">
			<?php if ( $shelfgrid_thumb ) : ?>
				<a class="sgb-rel-thumb" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1"><?php echo $shelfgrid_thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup. ?></a>
			<?php endif; ?>
			<div class="excerpt-wrap"><?php Khobish_Helper::ae_build_postmeta( $shelfgrid_metas, $shelfgrid_len ); ?></div>
		</article>
		<?php
	endforeach;
	$post = $shelfgrid_rel_prev; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	if ( $post ) {
		setup_postdata( $post );
	}
	?>
</div>
