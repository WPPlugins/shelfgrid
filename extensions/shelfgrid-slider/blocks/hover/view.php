<?php
/**
 * Hover Title Slider markup:
 *
 *   <div class="shelfgrid-pho shelfgrid-ps-navhost" data-shelfgrid-pho='{…}'>
 *     <div class="shelfgrid-pho__media"><div class="shelfgrid-pho__img is-active"></div> …</div>
 *     <div class="splide shelfgrid-pho__strip"> … <div class="shelfgrid-pho__item" data-i="0">01 · pretitle · Title</div> … </div>
 *   </div>
 *
 * @var array                         $settings
 * @var \SHELFGRID_PS\Blocks\Hover_Block   $block
 * @package SHELFGRID_Prime_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgridps_items = $block->get_items();
if ( ! $shelfgridps_items ) {
	return;
}

wp_enqueue_script( \SHELFGRID_PS\Blocks\Hover_Block::SCRIPT );
$shelfgridps_nums = 'yes' === $settings['numbers'];
?>
<div class="shelfgrid-pho shelfgrid-ps-navhost" role="group" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Showcase', 'shelfgrid' ); ?>" data-shelfgrid-pho="<?php echo esc_attr( wp_json_encode( $block->get_runtime_options() ) ); ?>">
	<div class="shelfgrid-pho__media" aria-hidden="true">
		<?php foreach ( $shelfgridps_items as $shelfgridps_i => $shelfgridps_it ) : ?>
			<div class="shelfgrid-pho__img<?php echo 0 === $shelfgridps_i ? ' is-active' : ''; ?>" style="background-image: <?php echo esc_attr( $shelfgridps_it['bg'] ); ?>;"></div>
		<?php endforeach; ?>
	</div>
	<div class="splide shelfgrid-pho__strip" aria-label="<?php esc_attr_e( 'Titles', 'shelfgrid' ); ?>">
		<div class="splide__track">
			<ul class="splide__list">
				<?php foreach ( $shelfgridps_items as $shelfgridps_i => $shelfgridps_it ) : ?>
					<li class="splide__slide">
						<?php
						$shelfgridps_has_link = ! empty( $shelfgridps_it['link']['url'] );
						$shelfgridps_tag      = $shelfgridps_has_link ? 'a' : 'div';
						$shelfgridps_attrs    = $shelfgridps_has_link
							? ' href="' . esc_url( $shelfgridps_it['link']['url'] ) . '"' . ( ! empty( $shelfgridps_it['link']['is_external'] ) ? ' target="_blank" rel="noopener"' : '' )
							: ' tabindex="0" role="button"';
						?>
						<<?php echo $shelfgridps_tag; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed tag. ?> class="shelfgrid-pho__item<?php echo 0 === $shelfgridps_i ? ' is-active' : ''; ?>" data-i="<?php echo (int) $shelfgridps_i; ?>"<?php echo $shelfgridps_attrs; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?>>
							<?php if ( $shelfgridps_nums ) : ?>
								<span class="shelfgrid-pho__num" aria-hidden="true"><?php echo esc_html( $shelfgridps_it['num'] ); ?></span>
							<?php endif; ?>
							<?php if ( '' !== trim( $shelfgridps_it['pretitle'] ) ) : ?>
								<span class="shelfgrid-pho__pre"><?php echo esc_html( $shelfgridps_it['pretitle'] ); ?></span>
							<?php endif; ?>
							<span class="shelfgrid-pho__title"><?php echo esc_html( $shelfgridps_it['title'] ); ?></span>
						</<?php echo $shelfgridps_tag; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed tag. ?>>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
</div>
