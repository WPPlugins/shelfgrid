<?php
/**
 * Post Comments — approved comments of the viewed post (or of the Preview
 * post in the editor and the template's own preview), then its comment form.
 *
 * @var array                                $settings
 * @var \SHELFGRID_BLOG\Blocks\Post_Comments_Block  $block
 * @package SHELFGRID
 */

use SHELFGRID_BLOG\Blocks\Post_Meta_Block;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = Post_Meta_Block::current_post_id( $settings );
if ( ! $post_id || ( ! comments_open( $post_id ) && ! get_comments_number( $post_id ) ) ) {
	return;
}

$shelfgrid_icon     = 'yes' === ( $settings['icon'] ?? 'yes' ) ? '<svg class="sgb-pcm-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a9 9 0 0 0-7.8 13.5L3 21l4.5-1.2A9 9 0 1 0 12 3z"/></svg>' : '';
$comments = get_comments(
	array(
		'post_id' => $post_id,
		'status'  => 'approve',
		'order'   => 'ASC',
	)
);
$shelfgrid_count    = count( $comments );
$shelfgrid_button   = trim( (string) ( $settings['button'] ?? '' ) );
$shelfgrid_req      = (bool) get_option( 'require_name_email' );
$shelfgrid_field    = static function ( $name, $type, $placeholder, $autocomplete ) use ( $shelfgrid_req ) {
	$need = $shelfgrid_req && 'url' !== $name;
	return '<p class="comment-form-' . $name . '"><input id="' . $name . '" name="' . $name . '" type="' . $type . '" placeholder="' . esc_attr( $placeholder . ( $need ? ' *' : '' ) ) . '" autocomplete="' . $autocomplete . '"' . ( $need ? ' required' : '' ) . ' aria-label="' . esc_attr( $placeholder ) . '"></p>';
};
?>
<div class="sgb-pcm" id="comments">
	<?php if ( $shelfgrid_count ) : ?>
		<div class="sgb-pcm-list">
			<h3 class="sgb-pcm-heading"><?php echo $shelfgrid_icon . esc_html( sprintf( (string) ( $settings['list_title'] ?? '%s Comments' ), number_format_i18n( $shelfgrid_count ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></h3>
			<ol class="comment-list">
				<?php
				wp_list_comments(
					array(
						'style'       => 'ol',
						// html5 markup (.comment-content, .comment-metadata) on every theme, so the Style tab selectors apply
						// even where the theme does not declare html5 comment-list support (magazine-blank).
						'format'      => 'html5',
						'avatar_size' => 48,
						'short_ping'  => true,
					),
					$comments
				);
				?>
			</ol>
		</div>
	<?php endif; ?>
	<?php
	if ( comments_open( $post_id ) ) {
		comment_form(
			array(
				'title_reply'          => $shelfgrid_icon . esc_html( (string) ( $settings['form_title'] ?? '' ) ),
				'title_reply_before'   => '<h3 id="reply-title" class="comment-reply-title sgb-pcm-heading">',
				'title_reply_after'    => '</h3>',
				'label_submit'         => '' !== $shelfgrid_button ? $shelfgrid_button : __( 'Post Comment', 'shelfgrid' ),
				'class_submit'         => 'submit sgb-link',
				'comment_field'        => '<p class="comment-form-comment"><textarea id="comment" name="comment" placeholder="' . esc_attr__( 'Leave a comment', 'shelfgrid' ) . '" aria-label="' . esc_attr__( 'Comment', 'shelfgrid' ) . '" required></textarea></p>',
				'fields'               => array(
					'author'  => $shelfgrid_field( 'author', 'text', __( 'Your name', 'shelfgrid' ), 'name' ),
					'email'   => $shelfgrid_field( 'email', 'email', __( 'Your email', 'shelfgrid' ), 'email' ),
					'url'     => $shelfgrid_field( 'url', 'url', __( 'Your website', 'shelfgrid' ), 'url' ),
					'cookies' => '<p class="comment-form-cookies-consent"><input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes"> <label for="wp-comment-cookies-consent">' . esc_html__( 'Save my name, email, and website in this browser for the next time I comment.', 'shelfgrid' ) . '</label></p>',
				),
			),
			$post_id
		);
	}
	?>
</div>
