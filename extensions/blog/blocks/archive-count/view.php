<?php
/**
 * Archive Count — big number and its label, stacked or side by side:
 *
 *   <div class="sgb-ac sgb-ac--stack"><span class="sgb-ac-num">36</span><span class="sgb-ac-label">Articles</span></div>
 *
 * @var array                                 $settings
 * @var \SHELFGRID_BLOG\Blocks\Archive_Count_Block   $block
 * @package SHELFGRID
 */

use SHELFGRID_BLOG\Blocks\Archive_Count_Block;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_count = Archive_Count_Block::count( $settings );
if ( ! $shelfgrid_count && 'yes' === ( $settings['hide_zero'] ?? '' ) ) {
	return;
}

$shelfgrid_layout = 'inline' === ( $settings['layout'] ?? '' ) ? 'inline' : 'stack';
$shelfgrid_label  = trim( (string) ( 1 === $shelfgrid_count ? ( $settings['singular'] ?? '' ) : ( $settings['plural'] ?? '' ) ) );
?>
<div class="sgb-ac sgb-ac--<?php echo esc_attr( $shelfgrid_layout ); ?>">
	<span class="sgb-ac-num"><?php echo esc_html( Archive_Count_Block::format( $shelfgrid_count, (string) ( $settings['format'] ?? 'plain' ) ) ); ?></span>
	<?php if ( '' !== $shelfgrid_label ) : ?>
		<span class="sgb-ac-label"><?php echo esc_html( $shelfgrid_label ); ?></span>
	<?php endif; ?>
</div>
