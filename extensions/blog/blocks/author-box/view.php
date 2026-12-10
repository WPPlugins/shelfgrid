<?php
/**
 * Author Box — photo + name/role row (or stacked), then headline, bio,
 * location and a row with the Contact button and social links. Empty fields
 * fall back to the chosen site author's avatar, display name and biography.
 *
 * @var array                             $settings
 * @var \SHELFGRID_BLOG\Blocks\Author_Box_Block  $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_user_id  = absint( $settings['user'] ?? 0 );

// "Author of the viewed post": outside a post (the editor, a template's own
// preview) the latest post's author stands in, so the card still shows.
if ( 'post' === ( $settings['user'] ?? '' ) ) {
	$shelfgrid_ab_post = 'post' === get_post_type() ? get_post() : null;
	if ( ! $shelfgrid_ab_post ) {
		$shelfgrid_ab_latest = get_posts( array( 'numberposts' => 1, 'suppress_filters' => false ) );
		$shelfgrid_ab_post   = $shelfgrid_ab_latest ? $shelfgrid_ab_latest[0] : null;
	}
	$shelfgrid_user_id = $shelfgrid_ab_post ? (int) $shelfgrid_ab_post->post_author : 0;
}
// "Author of the viewed archive": the author page's user; elsewhere (the editor, the template's own
// preview) the latest post's author stands in.
if ( 'archive' === ( $settings['user'] ?? '' ) ) {
	if ( is_author() ) {
		$shelfgrid_user_id = (int) get_queried_object_id();
	} else {
		$shelfgrid_ab_latest = get_posts( array( 'numberposts' => 1, 'suppress_filters' => false ) );
		$shelfgrid_user_id        = $shelfgrid_ab_latest ? (int) $shelfgrid_ab_latest[0]->post_author : 0;
	}
}
$shelfgrid_name     = trim( (string) ( $settings['name'] ?? '' ) );
$shelfgrid_bio      = trim( (string) ( $settings['bio'] ?? '' ) );
$role     = trim( (string) ( $settings['role'] ?? '' ) );
$shelfgrid_location = trim( (string) ( $settings['location'] ?? '' ) );
$shelfgrid_headline = trim( (string) ( $settings['headline'] ?? '' ) );
$shelfgrid_photo    = (array) ( $settings['photo'] ?? array() );

if ( $shelfgrid_user_id ) {
	$shelfgrid_name = '' !== $shelfgrid_name ? $shelfgrid_name : (string) get_the_author_meta( 'display_name', $shelfgrid_user_id );
	$shelfgrid_bio  = '' !== $shelfgrid_bio ? $shelfgrid_bio : (string) get_the_author_meta( 'description', $shelfgrid_user_id );
}

if ( ! empty( $shelfgrid_photo['id'] ) ) {
	$shelfgrid_img = wp_get_attachment_image( (int) $shelfgrid_photo['id'], (string) ( $settings['ph_img'] ?? 'thumbnail' ) ?: 'thumbnail', false, array( 'class' => 'sgb-ab-photo', 'alt' => $shelfgrid_name ) );
} elseif ( ! empty( $shelfgrid_photo['url'] ) ) {
	$shelfgrid_img = '<img class="sgb-ab-photo" src="' . esc_url( $shelfgrid_photo['url'] ) . '" alt="' . esc_attr( $shelfgrid_name ) . '">';
} elseif ( $shelfgrid_user_id ) {
	$shelfgrid_img = get_avatar( $shelfgrid_user_id, 160, '', $shelfgrid_name, array( 'class' => 'sgb-ab-photo' ) );
} else {
	$shelfgrid_img = '';
}

if ( '' === $shelfgrid_name && '' === $shelfgrid_bio && '' === $shelfgrid_img && '' === $shelfgrid_headline ) {
	return;
}

$shelfgrid_layout  = in_array( $settings['layout'] ?? '', array( 'column', 'side' ), true ) ? $settings['layout'] : 'row';
$shelfgrid_side    = 'side' === $shelfgrid_layout;
$link    = $shelfgrid_user_id && 'yes' === ( $settings['name_link'] ?? 'yes' );
$shelfgrid_first   = 'yes' === ( $settings['role_first'] ?? '' );
$shelfgrid_loc_id  = 'id' === ( $settings['loc_pos'] ?? '' );
$shelfgrid_hl_tag  = in_array( $settings['hl_tag'] ?? '', array( 'h1', 'h2', 'h3', 'p' ), true ) ? $settings['hl_tag'] : 'h2';
$shelfgrid_loc_svg = '<svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>';

// Contact button, then one icon link per social row.
$shelfgrid_link_attrs = static function ( $url ) {
	$url = (array) $url;
	$out = ' href="' . esc_url( (string) ( $url['url'] ?? '' ) ) . '"';
	if ( ! empty( $url['is_external'] ) ) {
		$out .= ' target="_blank"';
	}
	if ( ! empty( $url['is_external'] ) || ! empty( $url['nofollow'] ) ) {
		$out .= ' rel="' . ( ! empty( $url['nofollow'] ) ? 'nofollow noopener' : 'noopener' ) . '"';
	}
	return $out;
};
$shelfgrid_cta_text = trim( (string) ( $settings['cta_text'] ?? '' ) );
$shelfgrid_cta      = '';
if ( '' !== $shelfgrid_cta_text ) {
	$shelfgrid_icon = $block->get_icon_html( (array) ( $settings['cta_icon'] ?? array() ) );
	$shelfgrid_cta  = '<a class="sgb-ab-cta"' . $shelfgrid_link_attrs( $settings['cta_url'] ?? array() ) . '>'
		. ( 'yes' === ( $settings['cta_icon_end'] ?? '' ) ? esc_html( $shelfgrid_cta_text ) . $shelfgrid_icon : $shelfgrid_icon . esc_html( $shelfgrid_cta_text ) ) . '</a>';
}
$shelfgrid_socials = '';
$shelfgrid_rows    = array_filter( (array) ( $settings['socials'] ?? array() ), 'is_array' );
// Author Extras (modules/author-extras): with no Social links of its own, the box shows the
// author's social profiles from their user profile.
if ( ! $shelfgrid_rows && $shelfgrid_user_id && function_exists( 'shelfgrid_blog_author_socials' ) ) {
	foreach ( shelfgrid_blog_author_socials( $shelfgrid_user_id ) as $shelfgrid_profile ) {
		$shelfgrid_rows[] = array(
			'icon' => $shelfgrid_profile['icon'],
			'sub'  => $shelfgrid_profile['label'],
			'url'  => array(
				'url'         => $shelfgrid_profile['url'],
				'is_external' => 'email' !== $shelfgrid_profile['network'],
				'nofollow'    => false,
			),
		);
	}
}
foreach ( $shelfgrid_rows as $shelfgrid_row ) {
	$shelfgrid_icon = $block->get_icon_html( (array) ( $shelfgrid_row['icon'] ?? array() ) );
	if ( '' === $shelfgrid_icon ) {
		continue;
	}
	$shelfgrid_socials .= '<a' . $shelfgrid_link_attrs( $shelfgrid_row['url'] ?? array() ) . ' aria-label="' . esc_attr( (string) ( $shelfgrid_row['sub'] ?? '' ) ) . '">' . $shelfgrid_icon . '</a>';
}
$shelfgrid_actions = '';
if ( '' !== $shelfgrid_cta || '' !== $shelfgrid_socials ) {
	$shelfgrid_label   = '' !== $shelfgrid_name ? $shelfgrid_name . ' on social media' : 'Social media';
	$shelfgrid_actions = '<div class="sgb-ab-actions">' . $shelfgrid_cta . ( '' !== $shelfgrid_socials ? '<nav class="sgb-ab-soc" aria-label="' . esc_attr( $shelfgrid_label ) . '">' . $shelfgrid_socials . '</nav>' : '' ) . '</div>';
}

// Headline, bio, location and the button row: under the photo row, or beside the photo with the name (side).
$shelfgrid_tail = function () use ( $shelfgrid_bio, $shelfgrid_location, $shelfgrid_loc_id, $shelfgrid_loc_svg, $shelfgrid_headline, $shelfgrid_hl_tag, $shelfgrid_actions ) {
	if ( '' !== $shelfgrid_headline ) {
		echo '<' . $shelfgrid_hl_tag . ' class="sgb-ab-headline">' . wp_kses( $shelfgrid_headline, array( 'em' => array(), 'br' => array(), 'strong' => array() ) ) . '</' . $shelfgrid_hl_tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tag from a fixed list.
	}
	if ( '' !== $shelfgrid_bio ) {
		echo '<p class="sgb-ab-bio">' . esc_html( $shelfgrid_bio ) . '</p>';
	}
	if ( '' !== $shelfgrid_location && ! $shelfgrid_loc_id ) {
		echo '<p class="sgb-ab-loc">' . $shelfgrid_loc_svg . esc_html( $shelfgrid_location ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
	}
	echo $shelfgrid_actions; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
};
$shelfgrid_role_html = '' !== $role ? '<span class="sgb-ab-role">' . esc_html( $role ) . '</span>' : '';
$shelfgrid_has_head  = '' !== $shelfgrid_img || '' !== $shelfgrid_name || '' !== $shelfgrid_role_html;
?>
<div class="sgb-ab sgb-ab--<?php echo esc_attr( $shelfgrid_layout ); ?>">
	<?php if ( $shelfgrid_has_head ) : ?>
	<div class="sgb-ab-head">
		<?php echo $shelfgrid_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() / get_avatar() / escaped above. ?>
		<div class="sgb-ab-id">
			<?php echo $shelfgrid_first ? $shelfgrid_role_html : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
			<?php if ( '' !== $shelfgrid_name ) : ?>
				<?php if ( $link ) : ?>
					<a class="sgb-ab-name sgb-link" href="<?php echo esc_url( get_author_posts_url( $shelfgrid_user_id ) ); ?>"><?php echo esc_html( $shelfgrid_name ); ?></a>
				<?php else : ?>
					<span class="sgb-ab-name"><?php echo esc_html( $shelfgrid_name ); ?></span>
				<?php endif; ?>
			<?php endif; ?>
			<?php echo $shelfgrid_first ? '' : $shelfgrid_role_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
			<?php if ( '' !== $shelfgrid_location && $shelfgrid_loc_id ) : ?>
				<span class="sgb-ab-loc"><?php echo $shelfgrid_loc_svg . esc_html( $shelfgrid_location ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
			<?php endif; ?>
			<?php
			if ( $shelfgrid_side ) {
				$shelfgrid_tail();
			}
			?>
		</div>
	</div>
	<?php endif; ?>
	<?php
	if ( ! $shelfgrid_side || ! $shelfgrid_has_head ) {
		$shelfgrid_tail();
	}
	?>
</div>
