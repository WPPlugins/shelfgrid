<?php
/**
 * Breadcrumb — the trail from Breadcrumb_Block::trail(), with schema.org
 * BreadcrumbList microdata.
 *
 * @var array                              $settings
 * @var \SHELFGRID_BLOG\Blocks\Breadcrumb_Block   $block
 * @package SHELFGRID
 */

use SHELFGRID_BLOG\Blocks\Breadcrumb_Block;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_items = Breadcrumb_Block::trail( $settings );
if ( count( $shelfgrid_items ) < 2 ) {
	return;
}

$shelfgrid_seps = array(
	'chevron' => '›',
	'double'  => '»',
	'slash'   => '/',
	'dot'     => '•',
	'arrow'   => '→',
);
$shelfgrid_sep  = $shelfgrid_seps[ $settings['sep'] ?? 'chevron' ] ?? '›';
$shelfgrid_home = 'yes' === ( $settings['home_icon'] ?? '' ) ? '<svg class="sgb-crumb-home" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3 2 11.5h3V21h5.5v-6h3v6H19v-9.5h3z"/></svg>' : '';
?>
<nav class="sgb-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'shelfgrid' ); ?>">
	<ol class="sgb-crumb-list" itemscope itemtype="https://schema.org/BreadcrumbList">
		<?php foreach ( $shelfgrid_items as $shelfgrid_i => $shelfgrid_item ) : ?>
			<?php if ( $shelfgrid_i ) : ?>
				<li class="sgb-crumb-sep" aria-hidden="true"><?php echo esc_html( $shelfgrid_sep ); ?></li>
			<?php endif; ?>
			<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
				<?php if ( '' !== $shelfgrid_item[1] ) : ?>
					<a class="sgb-link" itemprop="item" href="<?php echo esc_url( $shelfgrid_item[1] ); ?>"><?php echo 0 === $shelfgrid_i ? $shelfgrid_home : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span itemprop="name"><?php echo esc_html( $shelfgrid_item[0] ); ?></span></a>
				<?php else : ?>
					<span class="sgb-crumb-current" itemprop="name" aria-current="page"><?php echo esc_html( $shelfgrid_item[0] ); ?></span>
				<?php endif; ?>
				<meta itemprop="position" content="<?php echo esc_attr( (string) ( $shelfgrid_i + 1 ) ); ?>">
			</li>
		<?php endforeach; ?>
	</ol>
</nav>
