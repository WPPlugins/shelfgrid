<?php
/**
 * Post Content template. The wrapper is printed by Block_Base::render_block();
 * this prints the post's content inside it.
 *
 * @var array                                $settings Every control value, defaults filled in.
 * @var \SHELFGRID_BLOG\Blocks\Post_Content_Block   $block    The block instance.
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="sgb-post-content"><?php echo $block->get_post_html( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the_content output, already filtered by WordPress. ?></div>
