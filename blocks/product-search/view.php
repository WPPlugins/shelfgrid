<?php
/**
 * Source website: https://klbtheme.com/blonwe/ (header search, .header-search-form.header-search-overlay)
 *
 * Product Search template:
 *
 *   <div class="shelfgrid-product-search">                                  (wrapper, printed by render_block)
 *     <div class="shelfgrid-ps [has-overlay]" data-shelfgrid-ps="{…}">  (state classes: is-open, is-results, is-loading)
 *       <form class="shelfgrid-ps__form" role="search">
 *         <div class="shelfgrid-ps__bar shelfgrid-d-flex"> label.shelfgrid-ps__cat(select) · input.shelfgrid-ps__input (combobox) · button.shelfgrid-ps__submit </div>
 *         <div class="shelfgrid-ps__panel">
 *           <div class="shelfgrid-ps__main"> ul.shelfgrid-ps__list[role=listbox] (AJAX rows) · status · "View all" </div>
 *         </div>
 *       </form>
 *     </div>
 *   </div>
 *
 * Results come from ?wc-ajax=shelfgrid_product_search (Product_Search_Block::ajax()); the script
 * is product-search.js. Without JS the form still submits to the shop search.
 *
 * @var array                                              $settings
 * @var \SHELFGRID\Blocks\Product_Search_Block       $block
 * @package SHELFGRID
 */

use SHELFGRID\Blocks\Product_Search_Block;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shelfgrid_uid  = wp_unique_id( 'shelfgrid-ps-' );
$shelfgrid_live = 'yes' === $settings['live'];
$shelfgrid_cat  = isset( $_GET['product_cat'] ) ? sanitize_title( wp_unslash( $_GET['product_cat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- keeps the shop's own filter selected.
$shelfgrid_s    = is_search() ? get_search_query() : '';

$shelfgrid_config = [
	'endpoint'  => \WC_AJAX::get_endpoint( Product_Search_Block::ACTION ),
	'live'      => $shelfgrid_live,
	'min'       => max( 1, (int) $settings['min_chars'] ),
	'delay'     => max( 0, (int) $settings['delay'] ),
	'n'         => min( 20, max( 1, (int) $settings['limit'] ) ),
	'sku'       => 'yes' === $settings['search_sku'],
	'img'       => 'yes' === $settings['show_image'],
	'price'     => 'yes' === $settings['show_price'],
	'skuline'   => 'yes' === $settings['show_sku'],
	'viewAll'   => (string) $settings['view_all_text'],
	'noResults' => (string) $settings['no_results_text'],
	'loading'   => __( 'Searching…', 'shelfgrid' ),
	'count'     => /* translators: %s: number of results */ __( '%s results available. Use the up and down arrows to browse.', 'shelfgrid' ),
];

$shelfgrid_classes = [ 'shelfgrid-ps' ];
if ( 'yes' === $settings['overlay'] ) {
	$shelfgrid_classes[] = 'has-overlay';
}

if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
	wp_enqueue_script( Product_Search_Block::SCRIPT );
}
?>
<div class="<?php echo esc_attr( implode( ' ', $shelfgrid_classes ) ); ?>" data-shelfgrid-ps="<?php echo esc_attr( wp_json_encode( $shelfgrid_config ) ); ?>">
	<form class="shelfgrid-ps__form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<div class="shelfgrid-ps__bar shelfgrid-d-flex">
			<?php
			if ( 'yes' === $settings['show_categories'] ) :
				$shelfgrid_terms = Product_Search_Block::picker_terms( 'yes' === $settings['cat_top_only'] );
				$shelfgrid_label = (string) $settings['cat_all_label'];
				foreach ( $shelfgrid_terms as $shelfgrid_term ) {
					if ( $shelfgrid_term->slug === $shelfgrid_cat ) {
						$shelfgrid_label = $shelfgrid_term->name;
					}
				}
				?>
				<label class="shelfgrid-ps__cat shelfgrid-d-flex">
					<span class="screen-reader-text"><?php esc_html_e( 'Category', 'shelfgrid' ); ?></span>
					<span class="shelfgrid-ps__cat-label" aria-hidden="true"><?php echo esc_html( $shelfgrid_label ); ?></span>
					<?php echo Product_Search_Block::ICON_CHEVRON; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG. ?>
					<select class="shelfgrid-ps__select" name="product_cat">
						<option value=""><?php echo esc_html( $settings['cat_all_label'] ); ?></option>
						<?php foreach ( $shelfgrid_terms as $shelfgrid_term ) : ?>
							<option value="<?php echo esc_attr( $shelfgrid_term->slug ); ?>"<?php selected( $shelfgrid_term->slug, $shelfgrid_cat ); ?>><?php echo esc_html( str_repeat( '— ', (int) ( $shelfgrid_term->shelfgrid_depth ?? 0 ) ) . $shelfgrid_term->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endif; ?>
			<input
				type="search"
				class="shelfgrid-ps__input"
				name="s"
				value="<?php echo esc_attr( $shelfgrid_s ); ?>"
				placeholder="<?php echo esc_attr( $settings['placeholder'] ); ?>"
				aria-label="<?php echo esc_attr( $settings['placeholder'] ?: __( 'Search products', 'shelfgrid' ) ); ?>"
				autocomplete="off"
				spellcheck="false"
				<?php if ( $shelfgrid_live ) : ?>
				role="combobox"
				aria-autocomplete="list"
				aria-expanded="false"
				aria-controls="<?php echo esc_attr( $shelfgrid_uid ); ?>-panel"
				<?php endif; ?>
			>
			<input type="hidden" name="post_type" value="product">
			<button type="submit" class="shelfgrid-ps__submit" aria-label="<?php esc_attr_e( 'Search', 'shelfgrid' ); ?>">
				<?php echo Product_Search_Block::ICON_SEARCH; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG. ?>
				<?php if ( '' !== $settings['button_text'] ) : ?>
					<span class="shelfgrid-ps__submit-text"><?php echo esc_html( $settings['button_text'] ); ?></span>
				<?php endif; ?>
			</button>
		</div>

		<?php if ( $shelfgrid_live ) : ?>
			<div class="shelfgrid-ps__panel" id="<?php echo esc_attr( $shelfgrid_uid ); ?>-panel" hidden>
				<div class="shelfgrid-ps__main">
					<ul class="shelfgrid-ps__list shelfgrid-d-flex" id="<?php echo esc_attr( $shelfgrid_uid ); ?>-list" role="listbox" aria-label="<?php esc_attr_e( 'Products', 'shelfgrid' ); ?>"></ul>
					<p class="shelfgrid-ps__status"></p>
					<a class="shelfgrid-ps__all" href="#" hidden></a>
				</div>
				<span class="screen-reader-text shelfgrid-ps__live" role="status" aria-live="polite"></span>
			</div>
		<?php endif; ?>
	</form>
</div>
