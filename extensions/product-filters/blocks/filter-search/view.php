<?php
/**
 *   <div class="shelfgrid-pf shelfgrid-pf--search" data-sgpf="search">
 *     …box…
 *       <form class="shelfgrid-pf__search shelfgrid-d-flex" role="search"><svg class="shelfgrid-pf__search-icon"/>
 *         <input type="search" class="shelfgrid-pf__search-input" name="q"></form>
 *
 * Without JavaScript the form submits ?q= to the shop.
 *
 * @var array                                $settings
 * @var \SHELFGRID\Blocks\Filter_Search_Block $block
 * @package SHELFGRID_PF
 */

use SHELFGRID_PF\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_q = (string) ( Frontend::state()['q'] ?? '' );

echo $block->open_box( $settings, 'search', [], __( 'Search', 'shelfgrid' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
?>
<form class="shelfgrid-pf__search shelfgrid-d-flex" role="search" method="get" action="<?php echo esc_url( Frontend::target() ); ?>">
	<svg class="shelfgrid-pf__search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
	<input type="search" class="shelfgrid-pf__search-input" name="q" value="<?php echo esc_attr( $shelfgrid_q ); ?>" placeholder="<?php echo esc_attr( $settings['placeholder'] ); ?>" aria-label="<?php echo esc_attr( $settings['placeholder'] ); ?>" autocomplete="off">
</form>
<?php
echo $block->close_box(); // phpcs:ignore WordPress.Security.EscapeOutput
