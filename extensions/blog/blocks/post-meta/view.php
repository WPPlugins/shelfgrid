<?php
/**
 * Post Meta — the viewed post's meta items in list order, printed by
 * Post_Meta_Block::items_html() (shared with Post Thumbnail Background).
 *
 * @var array                             $settings
 * @var \SHELFGRID_BLOG\Blocks\Post_Meta_Block   $block
 * @package SHELFGRID
 */

use SHELFGRID_BLOG\Blocks\Post_Meta_Block;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = Post_Meta_Block::current_post_id( $settings );
$shelfgrid_items   = array_filter( wp_list_pluck( (array) ( $settings['metaf'] ?? array() ), 'meta' ) );

if ( ! $post_id || ! $shelfgrid_items ) {
	if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) {
		echo '<p class="sgb-pm-empty">Pick a Preview post to see this post\'s meta here.</p>';
	}
	return;
}
?>
<div class="sgb-pm excerpt-wrap"><?php echo Post_Meta_Block::items_html( $post_id, $shelfgrid_items, $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped fragments. ?></div>
