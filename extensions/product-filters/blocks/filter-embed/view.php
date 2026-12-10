<?php
/**
 *   <div class="shelfgrid-pf-embed shelfgrid-pf-embed--drawer-tablet">
 *     <button type="button" class="shelfgrid-pf-embed__open" data-sgpf-open aria-expanded="false"><svg/>Filters</button>
 *     <div class="shelfgrid-pf-embed__panel">
 *       <div class="shelfgrid-pf-embed__bar"><span>Filters</span><button type="button" data-sgpf-close>×</button></div>
 *       … the panel's filter blocks …
 *     </div>
 *     <div class="shelfgrid-pf-embed__scrim" data-sgpf-close></div>
 *   </div>
 *
 * Below the drawer size the CSS turns the panel into a fixed side drawer; product-filters.js
 * adds .is-open (and .is-drawer while the drawer layout applies).
 *
 * @var array                                $settings
 * @var \SHELFGRID\Blocks\Filter_Embed_Block $block
 * @package SHELFGRID_PF
 */

use SHELFGRID_PF\Frontend;
use SHELFGRID_PF\Post_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_id = (int) ( $settings['filter'] ?? 0 );
if ( ! $shelfgrid_id ) {
	if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) {
		echo '<div class="shelfgrid-pf__note">Pick a filter panel in the block settings.</div>';
	}
	return;
}
$shelfgrid_html = Post_Type::render( $shelfgrid_id );
if ( '' === trim( $shelfgrid_html ) ) {
	if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) {
		echo '<div class="shelfgrid-pf__note">That filter panel is empty or no longer exists.</div>';
	}
	return;
}
Frontend::enqueue();

$shelfgrid_drawer = in_array( $settings['drawer'], [ 'tablet', 'mobile' ], true ) ? $settings['drawer'] : '';
$shelfgrid_text   = (string) $settings['button_text'];
$shelfgrid_target = 'yes' === ( $settings['ajax'] ?? 'yes' ) ? trim( (string) ( $settings['ajax_target'] ?? '' ) ) : '';
if ( 'yes' === ( $settings['ajax'] ?? 'yes' ) && '' === $shelfgrid_target ) {
	$shelfgrid_target = '.shelfgrid-kc-paged';
}
?>
<div class="shelfgrid-pf-embed<?php echo $shelfgrid_drawer ? ' shelfgrid-pf-embed--drawer-' . esc_attr( $shelfgrid_drawer ) : ''; ?>"<?php echo $shelfgrid_target ? ' data-ajax-target="' . esc_attr( $shelfgrid_target ) . '"' : ''; ?>>
	<?php if ( $shelfgrid_drawer ) : ?>
		<button type="button" class="shelfgrid-pf-embed__open" data-sgpf-open aria-expanded="false">
			<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
			<?php echo esc_html( $shelfgrid_text ); ?>
		</button>
	<?php endif; ?>
	<div class="shelfgrid-pf-embed__panel">
		<?php if ( $shelfgrid_drawer ) : ?>
			<div class="shelfgrid-pf-embed__bar"><span><?php echo esc_html( $shelfgrid_text ); ?></span><button type="button" class="shelfgrid-pf-embed__close shelfgrid-d-inline-flex" data-sgpf-close aria-label="<?php esc_attr_e( 'Close filters', 'shelfgrid' ); ?>"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg></button></div>
		<?php endif; ?>
		<?php echo $shelfgrid_html; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks. ?>
	</div>
	<?php if ( $shelfgrid_drawer ) : ?>
		<div class="shelfgrid-pf-embed__scrim" data-sgpf-close hidden></div>
	<?php endif; ?>
</div>
