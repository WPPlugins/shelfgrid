<?php
/**
 * Reading Progress — the fixed bar; assets/js/reading-progress.js sets its width.
 * In the editor it sits in the flow, a third full, so it can be seen.
 *
 * @var array                                   $settings
 * @var \SHELFGRID_BLOG\Blocks\Reading_Progress_Block  $block
 * @package SHELFGRID
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_editor = \SHELFGRID_BC\Plugin::is_editor_preview();
$shelfgrid_pos    = 'bottom' === ( $settings['pos'] ?? '' ) ? 'bottom' : 'top';

if ( ! $shelfgrid_editor ) {
	wp_enqueue_script( 'shelfgrid-blog-reading-progress' );
}
?>
<div class="sgb-rp is-<?php echo esc_attr( $shelfgrid_pos ); ?><?php echo $shelfgrid_editor ? ' is-preview' : ''; ?>" data-target="<?php echo esc_attr( (string) ( $settings['target'] ?? '' ) ); ?>" role="progressbar" aria-label="<?php esc_attr_e( 'Reading progress', 'shelfgrid' ); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><span class="sgb-rp-bar"></span></div>
