<?php
/**
 * Table of Contents — the list of the viewed post's headings in one of three
 * styles. assets/js/post-toc.js links them to the headings inside the "Post content"
 * element and follows the reader. In the editor the first section shows as
 * the one being read (and the dropdown open).
 *
 * @var array                         $settings
 * @var \SHELFGRID_BLOG\Blocks\Post_Toc_Block $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use SHELFGRID_BLOG\Blocks\Post_Meta_Block;
use SHELFGRID_BLOG\Blocks\Post_Toc_Block;

$shelfgrid_editor = \SHELFGRID_BC\Plugin::is_editor_preview();
$shelfgrid_style  = in_array( $settings['style'] ?? '', array( 'nested', 'timeline', 'dropdown' ), true ) ? $settings['style'] : 'nested';
$shelfgrid_tags   = Post_Toc_Block::tags( $settings );
$shelfgrid_exsel  = trim( (string) ( $settings['exc_sel'] ?? '' ) );
$shelfgrid_items  = Post_Toc_Block::headings( Post_Meta_Block::current_post_id( $settings ), $shelfgrid_tags, $shelfgrid_exsel );

if ( ! $shelfgrid_items ) {
	if ( $shelfgrid_editor ) {
		echo '<div class="sgb-toc is-empty">' . esc_html__( 'Table of contents: this post has no H2 / H3 headings.', 'shelfgrid' ) . '</div>';
	}
	return;
}

if ( ! $shelfgrid_editor ) {
	wp_enqueue_script( 'shelfgrid-blog-post-toc' );
}

$shelfgrid_n     = count( $shelfgrid_items );
$shelfgrid_pad   = fn( $shelfgrid_i ) => str_pad( (string) ( $shelfgrid_i + 1 ), 2, '0', STR_PAD_LEFT );
$shelfgrid_open  = $shelfgrid_editor || 'yes' === ( $settings['open'] ?? '' );
$shelfgrid_subs  = 'all' === ( $settings['subs'] ?? '' ) ? 'all' : 'active';
$shelfgrid_cls   = 'sgb-toc is-' . $shelfgrid_style . ( 'nested' === $shelfgrid_style ? ' subs-' . $shelfgrid_subs : '' ) . ( $shelfgrid_editor ? ' is-preview' : '' );
?>
<nav class="<?php echo esc_attr( $shelfgrid_cls ); ?>" aria-label="<?php esc_attr_e( 'Table of contents', 'shelfgrid' ); ?>" data-target="<?php echo esc_attr( (string) ( $settings['target'] ?? '.sgb-post-content' ) ); ?>" data-offset="<?php echo esc_attr( (string) (int) ( $settings['offset'] ?? 90 ) ); ?>" data-tags="<?php echo esc_attr( implode( ',', $shelfgrid_tags ) ); ?>" data-exclude="<?php echo esc_attr( $shelfgrid_exsel ); ?>">
<?php if ( 'dropdown' === $shelfgrid_style ) : ?>
	<button type="button" class="sgb-toc-dbtn" aria-expanded="<?php echo $shelfgrid_open ? 'true' : 'false'; ?>">
		<svg class="sgb-toc-ring" width="34" height="34" viewBox="0 0 34 34" aria-hidden="true"><circle cx="17" cy="17" r="14" fill="none" stroke="var(--sgb-toc-trk)" stroke-width="4"></circle><circle class="sgb-toc-ringbar" cx="17" cy="17" r="14" fill="none" stroke="var(--sgb-toc-acc)" stroke-width="4" stroke-linecap="round" stroke-dasharray="87.96" stroke-dashoffset="<?php echo $shelfgrid_editor ? '70' : '87.96'; ?>" transform="rotate(-90 17 17)"></circle></svg>
		<span class="sgb-toc-dtext">
			<span class="sgb-toc-dlabel"><?php echo esc_html( (string) ( $settings['sec_label'] ?? 'Section' ) ); ?> <span class="sgb-toc-dnum">01</span> <?php esc_html_e( 'of', 'shelfgrid' ); ?> <?php echo esc_html( $shelfgrid_pad( $shelfgrid_n - 1 ) ); ?></span>
			<span class="sgb-toc-dcur"><?php echo esc_html( $shelfgrid_items[0]['text'] ); ?></span>
		</span>
		<span class="sgb-toc-chev" aria-hidden="true"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"></path></svg></span>
	</button>
	<div class="sgb-toc-panel"<?php echo $shelfgrid_open ? '' : ' hidden'; ?>>
		<ol class="sgb-toc-list">
		<?php foreach ( $shelfgrid_items as $shelfgrid_i => $shelfgrid_it ) : ?>
			<li class="sgb-toc-item<?php echo $shelfgrid_editor && 0 === $shelfgrid_i ? ' is-active' : ''; ?>"><a class="sgb-toc-link" href="#<?php echo esc_attr( $shelfgrid_it['id'] ); ?>" data-id="<?php echo esc_attr( $shelfgrid_it['id'] ); ?>"><span class="sgb-toc-num"><?php echo esc_html( $shelfgrid_pad( $shelfgrid_i ) ); ?></span><span class="sgb-toc-text"><?php echo esc_html( $shelfgrid_it['text'] ); ?></span><span class="sgb-toc-tick" aria-hidden="true"></span></a></li>
		<?php endforeach; ?>
		</ol>
	</div>
<?php else : ?>
	<?php if ( 'timeline' === $shelfgrid_style ) : ?>
	<div class="sgb-toc-tl">
		<span class="sgb-toc-track" aria-hidden="true"></span>
		<span class="sgb-toc-fill" aria-hidden="true"></span>
	<?php endif; ?>
		<ol class="sgb-toc-list">
		<?php foreach ( $shelfgrid_items as $shelfgrid_i => $shelfgrid_it ) : ?>
			<li class="sgb-toc-item<?php echo $shelfgrid_editor && 0 === $shelfgrid_i ? ' is-active' : ''; ?>">
				<a class="sgb-toc-link" href="#<?php echo esc_attr( $shelfgrid_it['id'] ); ?>" data-id="<?php echo esc_attr( $shelfgrid_it['id'] ); ?>"><?php if ( 'timeline' === $shelfgrid_style ) : ?><span class="sgb-toc-dot" aria-hidden="true"></span><?php else : ?><span class="sgb-toc-arrow" aria-hidden="true">→</span><?php endif; ?><span class="sgb-toc-text"><?php echo esc_html( $shelfgrid_it['text'] ); ?></span></a>
				<?php if ( 'nested' === $shelfgrid_style && $shelfgrid_it['subs'] ) : ?>
				<ol class="sgb-toc-subs">
					<?php foreach ( $shelfgrid_it['subs'] as $s ) : ?>
					<li><a class="sgb-toc-sub" data-depth="<?php echo (int) $s['depth']; ?>" href="#<?php echo esc_attr( $s['id'] ); ?>" data-id="<?php echo esc_attr( $s['id'] ); ?>"><?php echo esc_html( $s['text'] ); ?></a></li>
					<?php endforeach; ?>
				</ol>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
		</ol>
	<?php if ( 'timeline' === $shelfgrid_style ) : ?>
	</div>
	<?php endif; ?>
<?php endif; ?>
</nav>
