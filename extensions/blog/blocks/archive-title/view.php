<?php
/**
 * Archive Title — label + archive name, then the post count and description.
 *
 * @var array                                 $settings
 * @var \SHELFGRID_BLOG\Blocks\Archive_Title_Block   $block
 * @package SHELFGRID
 */

use SHELFGRID_BLOG\Blocks\Archive_Title_Block;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

list( $title, $shelfgrid_desc, $shelfgrid_count ) = Archive_Title_Block::archive( $settings );
if ( '' === (string) $title ) {
	return;
}

$tag   = in_array( $settings['tag'] ?? '', array( 'h1', 'h2', 'div' ), true ) ? $settings['tag'] : 'h1';
$shelfgrid_label = trim( (string) ( $settings['label'] ?? '' ) );
?>
<div class="sgb-at">
	<<?php echo esc_attr( $tag ); ?> class="sgb-at-title"><?php echo '' !== $shelfgrid_label ? '<span class="sgb-at-label">' . esc_html( $shelfgrid_label ) . '</span> ' : ''; ?><?php echo esc_html( $title ); ?></<?php echo esc_attr( $tag ); ?>>
	<?php if ( 'yes' === ( $settings['show_count'] ?? '' ) ) : ?>
		<p class="sgb-at-count"><?php echo esc_html( sprintf( (string) ( $settings['count_label'] ?? '%s' ), number_format_i18n( $shelfgrid_count ) ) ); ?></p>
	<?php endif; ?>
	<?php if ( 'yes' === ( $settings['show_desc'] ?? '' ) && '' !== trim( wp_strip_all_tags( (string) $shelfgrid_desc ) ) ) : ?>
		<div class="sgb-at-desc"><?php echo wp_kses_post( $shelfgrid_desc ); ?></div>
	<?php endif; ?>
</div>
