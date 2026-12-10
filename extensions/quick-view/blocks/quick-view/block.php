<?php
/**
 * Quick View blocks: single-purpose product blocks for Quick View templates (ShelfGrid →
 * Quick View Templates). Each one renders a part of the product the popup is showing
 * (Quick_View::product(); in the editor, the template's preview product):
 *
 *   shelfgrid/woo-qv-gallery      photos: WooCommerce FlexSlider, a grid or simple (zoom, lightbox); variation galleries (includes/product-gallery)
 *   shelfgrid/woo-qv-title        product name, optionally linked
 *   shelfgrid/woo-qv-rating       stars and review count
 *   shelfgrid/woo-qv-price        price, optional "-20%" chip
 *   shelfgrid/woo-qv-excerpt      short description (or a trimmed description)
 *   shelfgrid/woo-qv-stock        stock status
 *   shelfgrid/woo-qv-add-to-cart  WooCommerce's own add-to-cart form; variation swatches (includes/swatches)
 *   shelfgrid/woo-qv-meta         SKU, categories, tags
 *   shelfgrid/woo-qv-link         "View full details" link to the product page
 *   shelfgrid/woo-qv-details      product tabs as tabs / vertical tabs / accordion / sections (details.php)
 *   shelfgrid/woo-qv-sticky-bar   add-to-cart bar fixed to the screen once the form scrolls away (sticky-bar.php)
 *   shelfgrid/woo-qv-actions      "Add to Wishlist" / "Add to Compare" links (extras.php)
 *   shelfgrid/woo-qv-delivery     estimated delivery window with a countdown to the order cutoff (extras.php)
 *   shelfgrid/woo-qv-share        share links (extras.php)
 *   shelfgrid/woo-qv-payments     accepted-payment badges + "secure checkout" line (extras.php)
 *   shelfgrid/woo-qv-nav          previous / next product with a hover preview, back to the category (extras.php)
 *
 * They share QV_Block (no view.php: render() calls render_qv()) and quick-view-blocks.css.
 * Gallery behaviour: includes/product-gallery/assets/product-gallery.js; swatches:
 * includes/swatches/assets/swatches.js; popup add to cart: assets/js/quick-view.js.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\Block_Base;
use SHELFGRID\Quick_View;
use SHELFGRID\Product_Gallery\Product_Gallery;
use SHELFGRID\Swatches\Swatches;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class QV_Block extends Block_Base {

	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-qv-blocks';

	public function register_assets() {
		if ( ! wp_style_is( self::STYLE, 'registered' ) ) {
			wp_register_style( self::STYLE, SHELFGRID_QV_URL . 'blocks/quick-view/quick-view-blocks.css', [ 'shelfgrid' ], (string) filemtime( SHELFGRID_QV_PATH . 'blocks/quick-view/quick-view-blocks.css' ) );
		}
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_category() {
		return 'shelfgrid-woo-qv';
	}

	public function get_keywords() {
		return [ 'quick view', 'product', 'woocommerce', 'popup', 'shelfgrid' ];
	}

	/** @return string Markup for the product (escaped). */
	abstract protected function render_qv( \WC_Product $product, array $s );

	protected function render( $content = '' ) {
		$product = Quick_View::product();
		if ( ! $product ) {
			if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) {
				echo '<p class="shelfgrid-qv-empty">' . esc_html__( 'Add a product to preview this block.', 'shelfgrid' ) . '</p>';
			}
			return;
		}
		echo $this->render_qv( $product, $this->settings ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in render_qv().
	}

	/**
	 * Style tab "General" section, first in every Quick View block: Spacing Below plus the block's
	 * own layout controls ($more). $below = default space under the block (px, null = none);
	 * $top0 = also zero the top margin (the parts the Quick View starter stacks with margins).
	 */
	protected function add_general_section( $below = null, $top0 = false, ?callable $more = null ) {
		$this->start_controls_section( 'section_box_style', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$args = [
			'label'      => 'Spacing Below',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			// One class, like the stylesheet rule it replaces: ShelfGrid Container zeroes its children's
			// margins at a lower specificity, so the starter's details column keeps this rhythm.
			'selectors'  => [ '{{WRAPPER}}' => ( $top0 ? 'margin-top: 0; ' : '' ) . 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		];
		if ( null !== $below ) {
			$args['default'] = self::px( $below );
		}
		$this->add_responsive_control( 'spacing_below', $args );
		if ( $more ) {
			$more();
		}
		$this->end_controls_section();
	}

	/** Typography field defaults: size (px or a slider value), weight, line height (em or a slider value). */
	protected static function typo( $size = null, $weight = null, $lh = null, array $more = [] ) {
		$f = [];
		if ( null !== $size ) {
			$f['font_size'] = [ 'default' => is_array( $size ) ? $size : self::px( $size ) ];
		}
		if ( null !== $weight ) {
			$f['font_weight'] = [ 'default' => (string) $weight ];
		}
		if ( null !== $lh ) {
			$f['line_height'] = [ 'default' => is_array( $lh ) ? $lh : [ 'size' => $lh, 'unit' => 'em' ] ];
		}
		return $f + $more;
	}

	/** Typography + colour (+ hover colour) controls for one text part, with their defaults. */
	protected function add_text_style( $id, $label, $selector, $hover = false, array $typo = [], $color = '', $hover_color = '', $hover_selector = '' ) {
		if ( '' !== (string) $label ) {
			$this->add_control( $id . '_heading', [ 'label' => $label, 'type' => Controls::HEADING, 'separator' => 'before' ] );
		}
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => $id . '_typography', 'selector' => $selector, 'fields_options' => $typo ] );
		$this->add_control( $id . '_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => $color,
			'selectors' => [ $selector => 'color: {{VALUE}};' ],
		] );
		if ( $hover ) {
			$this->add_control( $id . '_hover_color', [
				'label'     => 'Hover Color',
				'type'      => Controls::COLOR,
				'default'   => $hover_color,
				'selectors' => [ ( $hover_selector ?: $selector . ':hover' ) => 'color: {{VALUE}};' ],
			] );
		}
	}

	/** A plain px slider control (responsive when $responsive) writing $css on $selector. */
	protected function add_px( $id, $label, $selectors, $default, $max = 60, array $extra = [] ) {
		$args = $extra + [
			'label'      => $label,
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => $max ] ],
			'selectors'  => $selectors,
		];
		if ( null !== $default ) {
			$args['default'] = is_array( $default ) ? $default : self::px( $default );
		}
		if ( ! empty( $extra['responsive'] ) ) {
			unset( $args['responsive'] );
			$this->add_responsive_control( $id, $args );
		} else {
			$this->add_control( $id, $args );
		}
	}

	/** A colour control. */
	protected function add_color( $id, $label, $selectors, $default = '', array $extra = [] ) {
		$this->add_control( $id, $extra + [ 'label' => $label, 'type' => Controls::COLOR, 'default' => $default, 'selectors' => $selectors ] );
	}

	/**
	 * A design preset: the look a choice (layout, design, shape …) brings, written per block like a
	 * control default (a HIDDEN control always holds its value). The visible control for the same
	 * property is registered later on the same selector, so a value set there wins.
	 */
	protected function add_preset( $id, array $selectors, array $condition = [] ) {
		$args = [ 'type' => Controls::HIDDEN, 'default' => 'yes', 'selectors' => $selectors ];
		if ( $condition ) {
			$args['condition'] = $condition;
		}
		$this->add_control( $id, $args );
	}

	/** Section conditions: any of these switches on. */
	protected static function any_on( array $ids ) {
		return [
			'relation' => 'or',
			'terms'    => array_map( static fn( $id ) => [ 'name' => $id, 'operator' => '===', 'value' => 'yes' ], $ids ),
		];
	}
}

/* ========================================================================
 * Gallery.
 * ===================================================================== */

class QV_Gallery_Block extends QV_Block {

	public function get_name() {
		return 'qv-gallery';
	}

	public function get_title() {
		return 'QV Gallery';
	}

	public function get_icon() {
		return 'format-gallery';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_gallery', [ 'label' => 'Gallery' ] );
		$this->add_control( 'engine', [
			'label'       => 'Layout',
			'type'        => Controls::SELECT,
			'default'     => 'flex',
			'options'     => [ 'flex' => 'Slider: WooCommerce FlexSlider (swipe, zoom, lightbox)', 'grid' => 'Grid (every photo at once)', 'simple' => 'Simple (one photo + thumbnails)' ],
			'description' => 'FlexSlider is WooCommerce\'s own slider, loaded only where a gallery uses it. The grid needs no slider script.',
		] );
		$this->add_responsive_control( 'grid_columns', [
			'label'          => 'Columns',
			'type'           => Controls::NUMBER,
			'inline'         => true,
			'default'        => 2,
			'tablet_default' => 2,
			'mobile_default' => 1,
			'min'            => 1,
			'max'            => 6,
			'selectors'      => [ '{{WRAPPER}}' => '--pg-cols: {{VALUE}};' ],
			'condition'      => [ 'engine' => 'grid' ],
		] );
		$this->add_responsive_control( 'grid_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors'  => [ '{{WRAPPER}}' => '--pg-grid-gap: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'engine' => 'grid' ],
		] );
		$this->add_control( 'grid_first', [
			'label'        => 'Full-width Photos',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => '',
			'options'      => [ '' => 'None', 'wide' => 'The first one', 'combined' => 'Every third (1 + 2 + 1 ...)' ],
			'prefix_class' => 'shelfgrid-pg-first--',
			'condition'    => [ 'engine' => 'grid' ],
		] );
		$this->add_control( 'grid_first_ratio', [
			'label'     => 'First Photo Ratio',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => '',
			'options'   => [ '' => 'Same as the others', '1/1' => '1:1', '4/3' => '4:3', '3/2' => '3:2', '16/9' => '16:9' ],
			'selectors' => [ '{{WRAPPER}}' => '--pg-ratio-first: {{VALUE}};' ],
			'condition' => [ 'engine' => 'grid', 'grid_first' => 'wide' ],
		] );
		$this->add_control( 'grid_last', [
			'label'        => 'Lone Last Photo',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => '',
			'options'      => [ '' => 'Leave the gap', 'fill' => 'Full width (2-column grids)' ],
			'prefix_class' => 'shelfgrid-pg-last--',
			'condition'    => [ 'engine' => 'grid' ],
		] );
		$this->add_control( 'grid_limit', [
			'label'       => 'Photos Shown',
			'type'        => Controls::NUMBER,
			'inline'      => true,
			'default'     => 0,
			'min'         => 0,
			'max'         => 20,
			'description' => '0 = all. The rest open in the lightbox from a "+N" tile.',
			'condition'   => [ 'engine' => 'grid' ],
		] );
		$this->add_control( 'grid_row', [
			'label'        => 'One Row (scroll sideways)',
			'type'         => Controls::SWITCHER,
			'default'      => '',
			'description'  => 'Columns becomes photos in view; arrows step through the rest. Photos Shown is ignored.',
			'prefix_class' => 'shelfgrid-pg-row--',
			'condition'    => [ 'engine' => 'grid' ],
		] );
		$this->add_control( 'grid_swipe', [
			'label'        => 'Swipe on Phones',
			'type'         => Controls::SWITCHER,
			'default'      => 'yes',
			'description'  => 'Below 768px the grid becomes a swipeable row (CSS scroll snap, no script).',
			'prefix_class' => 'shelfgrid-pg-swipe--',
			'condition'    => [ 'engine' => 'grid' ],
		] );
		$this->add_control( 'image_size', [
			'label'   => 'Image Size',
			'type'    => Controls::SELECT,
			'inline'  => true,
			'default' => 'woocommerce_single',
			'options' => [ 'woocommerce_thumbnail' => 'Shop thumbnail', 'woocommerce_single' => 'Shop single', 'large' => 'Large', 'full' => 'Full' ],
		] );
		$this->add_control( 'ratio', [
			'label'     => 'Ratio',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => '1/1',
			'options'   => [ '1/1' => '1:1', '4/5' => '4:5', '3/4' => '3:4', '4/3' => '4:3', 'auto' => 'Original' ],
			'selectors' => [
				'{{WRAPPER}} .shelfgrid-qvg__stage' => 'aspect-ratio: {{VALUE}};',
				'{{WRAPPER}}'                   => '--pg-ratio: {{VALUE}};',
			],
		] );
		$this->add_control( 'fit', [
			'label'     => 'Fit',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'contain',
			'options'   => [ 'contain' => 'Contain', 'cover' => 'Cover' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-qvg__img, {{WRAPPER}} .shelfgrid-pg__img' => 'object-fit: {{VALUE}};' ],
		] );
		$this->add_control( 'animation', [
			'label'     => 'Transition',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'slide',
			'options'   => [ 'slide' => 'Slide', 'fade' => 'Fade' ],
			'condition' => [ 'engine' => 'flex' ],
		] );
		$this->add_control( 'thumbs', [
			'label'     => 'Thumbnails',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
			'condition' => [ 'engine!' => 'grid' ],
		] );
		$this->add_control( 'thumbs_position', [
			'label'        => 'Thumbnail Position',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'bottom',
			'options'      => [ 'bottom' => 'Below', 'left' => 'Left' ],
			'prefix_class' => 'shelfgrid-qvg--',
			'condition'    => [ 'thumbs' => 'yes', 'engine!' => 'grid' ],
		] );
		$this->add_control( 'thumbs_row', [
			'label'        => 'Thumbnails Fill the Row',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => '',
			'options'      => [ '' => 'No (fixed size)', '3' => '3 per row', '4' => '4 per row', '5' => '5 per row' ],
			'description'  => 'Large thumbnails in the photo shape; more scroll sideways.',
			'prefix_class' => 'shelfgrid-qvg-tr--',
			'condition'    => [ 'thumbs' => 'yes', 'engine!' => 'grid', 'thumbs_position' => 'bottom' ],
		] );
		$this->add_control( 'dots', [
			'label'     => 'Dots',
			'type'      => Controls::SWITCHER,
			'default'   => '',
			'condition' => [ 'engine' => 'flex', 'thumbs!' => 'yes' ],
		] );
		$this->add_control( 'arrows', [
			'label'     => 'Arrows',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'engine!' => 'grid' ],
		] );
		$this->add_control( 'zoom', [
			'label'       => 'Hover Zoom',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Loads the full-size photo on first hover only.',
			'condition'   => [ 'engine' => [ 'flex', 'grid' ] ],
		] );
		$this->add_control( 'lightbox', [
			'label'     => 'Lightbox',
			'type'      => Controls::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'engine' => [ 'flex', 'grid' ] ],
		] );
		$this->add_control( 'badge', [
			'label'   => 'Sale Badge',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'badge_hot', [
			'label'       => 'Hot Label',
			'type'        => Controls::SWITCHER,
			'default'     => '',
			'description' => 'Shown on featured products, under the sale badge.',
		] );
		$this->add_control( 'hot_text', [
			'label'     => 'Hot Label Text',
			'type'      => Controls::TEXT,
			'default'   => 'Hot',
			'condition' => [ 'badge_hot' => 'yes' ],
		] );
		$this->add_control( 'badge_shape', [
			'label'        => 'Label Shape',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'pill',
			'options'      => [ 'pill' => 'Pill', 'round' => 'Circle' ],
			'prefix_class' => 'shelfgrid-qvg-bs--',
		] );
		$this->add_control( 'badge_pos', [
			'label'        => 'Label Corner',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'left',
			'options'      => [ 'left' => 'Top left', 'right' => 'Top right' ],
			'prefix_class' => 'shelfgrid-qvg-bp--',
		] );
		$this->add_control( 'expand_pos', [
			'label'        => 'Full-screen Button',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'top-right',
			'options'      => [ 'top-right' => 'Top right', 'bottom-left' => 'Bottom left', 'bottom-right' => 'Bottom right' ],
			'prefix_class' => 'shelfgrid-qvg-ex--',
			'condition'    => [ 'lightbox' => 'yes', 'engine' => 'flex' ],
		] );
		$this->add_control( 'variations', [
			'label'       => 'Variation Galleries',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'separator'   => 'before',
			'description' => 'Picking a variation shows its photos (its image + its Variation gallery, set in each variation). No extra request: they come with the variation data.',
		] );
		$this->end_controls_section();

		// Style tab. The FlexSlider / grid layouts are drawn by includes/product-gallery's shared
		// stylesheet, which reads the --qvg-* / --pg-* variables on this wrapper, so these controls
		// keep writing them (with that stylesheet's defaults); the Simple layout and the labels are
		// this block's own markup and get the real properties.
		$this->add_general_section( 0, true );

		$stage = '{{WRAPPER}} .shelfgrid-qvg__stage';
		$thumb = '{{WRAPPER}} .shelfgrid-qvg__thumb, {{WRAPPER}} .shelfgrid-qvg__thumb:hover, {{WRAPPER}} .shelfgrid-qvg__thumb:focus';
		$this->start_controls_section( 'section_gallery_style', [ 'label' => 'Photos', 'tab' => Controls::TAB_STYLE ] );
		$this->add_color( 'stage_bg', 'Photo Background', [
			$stage . ', ' . $thumb => 'background-color: {{VALUE}};',
			'{{WRAPPER}}' => '--pg-stage: {{VALUE}};',
		], '#f5f5f5' );
		$this->add_px( 'radius', 'Radius', [
			'{{WRAPPER}}' => '--qvg-radius: {{SIZE}}{{UNIT}};',
			$stage        => 'border-radius: {{SIZE}}{{UNIT}};',
			$thumb        => 'border-radius: calc({{SIZE}}{{UNIT}} * .6);',
		], 10, 40 );
		$this->add_px( 'thumb_gap', 'Photo / Thumbnails Gap', [ '{{WRAPPER}}' => '--pg-gap: {{SIZE}}{{UNIT}};', '{{WRAPPER}} .shelfgrid-qvg' => 'gap: {{SIZE}}{{UNIT}};' ], 10, 40, [
			'responsive' => true,
			'condition'  => [ 'thumbs' => 'yes', 'engine!' => 'grid' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_thumbs_style', [ 'label' => 'Thumbnails', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'thumbs' => 'yes', 'engine!' => 'grid' ] ] );
		// The size stays a variable: the shared gallery stylesheet sets its default (72px, 60px on phones)
		// and the Simple layout's thumbnails read it too.
		$this->add_px( 'thumb_size', 'Thumbnail Size', [ '{{WRAPPER}}' => '--qvg-thumb: {{SIZE}}{{UNIT}};' ], null, 140, [
			'responsive'  => true,
			'description' => 'Empty = 72px (60px on phones).',
			'range'       => [ 'px' => [ 'min' => 40, 'max' => 140 ] ],
			'condition'   => [ 'thumbs' => 'yes', 'engine!' => 'grid' ],
		] );
		$this->add_px( 'thumbs_gap', 'Gap Between', [ '{{WRAPPER}} .shelfgrid-qvg__thumbs' => 'gap: {{SIZE}}{{UNIT}};' ], 8, 30, [ 'description' => 'Simple layout.' ] );
		$this->add_px( 'thumb_border', 'Border Width', [ $thumb => 'border-style: solid; border-width: {{SIZE}}{{UNIT}}; border-color: transparent;' ], 2, 6, [ 'description' => 'Simple layout; the active one shows the colour below.' ] );
		$this->add_color( 'active_color', 'Active Thumbnail / Dot', [
			'{{WRAPPER}}' => '--qvg-active: {{VALUE}};',
			'{{WRAPPER}} .shelfgrid-qvg__thumb.is-active' => 'border-color: {{VALUE}};',
			'{{WRAPPER}} .shelfgrid-qvg__thumb:focus-visible' => 'outline-color: {{VALUE}};',
		], '#111' );
		$this->end_controls_section();

		$nav = '{{WRAPPER}} .shelfgrid-qvg__nav, {{WRAPPER}} .shelfgrid-qvg__nav:hover, {{WRAPPER}} .shelfgrid-qvg__nav:focus';
		$this->start_controls_section( 'section_arrows_style', [ 'label' => 'Arrows', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'arrows' => 'yes', 'engine!' => 'grid' ] ] );
		$this->add_px( 'nav_size', 'Size', [ $nav => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; margin: calc({{SIZE}}{{UNIT}} / -2) 0 0;' ], 38, 70, [ 'description' => 'Simple layout.' ] );
		$this->add_px( 'nav_icon', 'Icon Size', [ '{{WRAPPER}} .shelfgrid-qvg__nav svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 18, 40 );
		$this->add_px( 'nav_offset', 'Distance From Edge', [ '{{WRAPPER}} .shelfgrid-qvg__nav--prev' => 'left: {{SIZE}}{{UNIT}};', '{{WRAPPER}} .shelfgrid-qvg__nav--next' => 'right: {{SIZE}}{{UNIT}};' ], 10, 40 );
		$this->add_control( 'nav_shadow', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'soft',
			'options'              => [ 'none' => 'None', 'soft' => 'Soft' ],
			'selectors_dictionary' => [ 'none' => 'none', 'soft' => '0 2px 10px rgba(0, 0, 0, .12)' ],
			'selectors'            => [ $nav => 'box-shadow: {{VALUE}};' ],
		] );
		// Simple layout's own look first; Background / Colour below (they also feed the FlexSlider arrows) win when set.
		$this->add_color( 'nav_bg', 'Background (Simple)', [ $nav => 'background-color: {{VALUE}};' ], 'rgba(255, 255, 255, .92)' );
		$this->add_color( 'nav_color', 'Colour (Simple)', [ $nav => 'color: {{VALUE}};' ], '#111' );
		$this->add_color( 'arrow_bg', 'Arrow / Button Background', [ '{{WRAPPER}}' => '--pg-arrow-bg: {{VALUE}};', $nav => 'background-color: {{VALUE}};' ], '', [ 'separator' => 'before', 'description' => 'Slider arrows and the full-screen button (default white); also the Simple arrows when set.' ] );
		$this->add_color( 'arrow_color', 'Arrow / Button Colour', [ '{{WRAPPER}}' => '--pg-arrow-ink: {{VALUE}};', $nav => 'color: {{VALUE}};' ] );
		$this->end_controls_section();

		$badge = '{{WRAPPER}} .shelfgrid-qvg__badge';
		$this->start_controls_section( 'section_badge_style', [ 'label' => 'Labels', 'tab' => Controls::TAB_STYLE, 'conditions' => self::any_on( [ 'badge', 'badge_hot' ] ) ] );
		$this->add_px( 'badge_offset', 'Distance From Corner', [
			'{{WRAPPER}} .shelfgrid-qvg__badges' => 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};',
			'{{WRAPPER}}.shelfgrid-qvg-bp--right .shelfgrid-qvg__badges' => 'right: {{SIZE}}{{UNIT}}; left: auto;',
		], 12, 40 );
		$this->add_px( 'badge_gap', 'Gap Between', [ '{{WRAPPER}} .shelfgrid-qvg__badges' => 'gap: {{SIZE}}{{UNIT}};' ], 8, 30 );
		$this->add_part_typography( 'badge_typography', $badge, self::typo( 12, 700, 1.3 ) );
		$this->add_responsive_control( 'badge_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 4, 9, 4, 9 ),
			'condition'  => [ 'badge_shape' => 'pill' ],
			'selectors'  => [ '{{WRAPPER}}.shelfgrid-qvg-bs--pill .shelfgrid-qvg__badge' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_px( 'badge_radius', 'Radius', [ '{{WRAPPER}}.shelfgrid-qvg-bs--pill .shelfgrid-qvg__badge' => 'border-radius: {{SIZE}}{{UNIT}};' ], 999, 999, [ 'condition' => [ 'badge_shape' => 'pill' ] ] );
		// A circle: a square box, centred text, round corners.
		$this->add_px( 'badge_size', 'Circle Size', [
			'{{WRAPPER}}.shelfgrid-qvg-bs--round .shelfgrid-qvg__badge' => 'display: flex; align-items: center; justify-content: center; width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; padding: 0 4px; border-radius: 50%; text-align: center; text-transform: uppercase;',
		], 55, 90, [ 'responsive' => true, 'range' => [ 'px' => [ 'min' => 36, 'max' => 90 ] ], 'condition' => [ 'badge_shape' => 'round' ] ] );
		$this->add_color( 'badge_bg', 'Sale Background', [ $badge => 'background-color: {{VALUE}};' ], '#e11d48', [ 'condition' => [ 'badge' => 'yes' ], 'separator' => 'before' ] );
		$this->add_color( 'badge_color', 'Sale Text', [ $badge => 'color: {{VALUE}};' ], '#fff', [ 'condition' => [ 'badge' => 'yes' ] ] );
		$this->add_color( 'hot_bg', 'Hot Label Background', [ '{{WRAPPER}} .shelfgrid-qvg__badge.shelfgrid-qvg__badge--hot' => 'background-color: {{VALUE}};' ], '#e22d2d', [ 'condition' => [ 'badge_hot' => 'yes' ] ] );
		$this->add_color( 'hot_color', 'Hot Label Text', [ '{{WRAPPER}} .shelfgrid-qvg__badge.shelfgrid-qvg__badge--hot' => 'color: {{VALUE}};' ], '#fff', [ 'condition' => [ 'badge_hot' => 'yes' ] ] );
		$this->end_controls_section();
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), class_exists( Product_Gallery::class ) ? [ Product_Gallery::STYLE ] : [] );
	}

	/** @return int[] Featured image, then gallery images. */
	public static function image_ids( \WC_Product $product ) {
		if ( ! class_exists( Product_Gallery::class ) ) {
			return array_values( array_filter( array_map( 'intval', array_merge( [ $product->get_image_id() ], $product->get_gallery_image_ids() ) ) ) );
		}
		return Product_Gallery::product_ids( $product );
	}

	/** Sale percentage label ("-20%"), '' when not on sale. */
	public static function sale_label( \WC_Product $product ) {
		if ( ! class_exists( Product_Gallery::class ) ) {
			return $product->is_on_sale() ? __( 'Sale', 'shelfgrid' ) : '';
		}
		return Product_Gallery::sale_label( $product );
	}

	/** The Product Gallery module renders it (FlexSlider or simple, variation galleries). */
	protected function render_qv( \WC_Product $product, array $s ) {
		if ( ! class_exists( Product_Gallery::class ) ) {
			// Variation Swatches & Gallery extension off: the main image only.
			return '<div class="shelfgrid-qvg__simple">' . ( $product->get_image_id() ? wp_get_attachment_image( $product->get_image_id(), 'woocommerce_single' ) : wc_placeholder_img( 'woocommerce_single' ) ) . '</div>';
		}
		return Product_Gallery::render( $product, $s );
	}
}

/* ========================================================================
 * Title.
 * ===================================================================== */

class QV_Title_Block extends QV_Block {

	public function get_name() {
		return 'qv-title';
	}

	public function get_title() {
		return 'QV Title';
	}

	public function get_icon() {
		return 'heading';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_title', [ 'label' => 'Title' ] );
		$this->add_control( 'tag', [
			'label'   => 'HTML Tag',
			'type'    => Controls::SELECT,
			'inline'  => true,
			'default' => 'h2',
			'options' => [ 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'div' => 'div' ],
		] );
		$this->add_control( 'link', [
			'label'   => 'Link to Product',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'badge', [
			'label'       => 'Sale Badge Above',
			'type'        => Controls::SWITCHER,
			'default'     => '',
			'separator'   => 'before',
			'description' => 'A pill above the title when the product is on sale.',
		] );
		$this->add_control( 'badge_text', [
			'label'       => 'Badge Text',
			'type'        => Controls::TEXT,
			'default'     => '{percent}% off',
			'description' => '{percent} = the biggest saving across variations.',
			'condition'   => [ 'badge' => 'yes' ],
		] );
		$this->end_controls_section();

		$this->add_general_section( 10, true );

		$text = '{{WRAPPER}} .shelfgrid-qv-title__text';
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$this->add_text_style( 'title', '', $text, true, self::typo( 26, 700, 1.25 ), '#111', '#555', '{{WRAPPER}} a.shelfgrid-qv-title__text:hover' );
		$this->end_controls_section();

		$badge = '{{WRAPPER}} .shelfgrid-qv-title__badge';
		$this->start_controls_section( 'section_badge_style', [ 'label' => 'Sale Badge', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'badge' => 'yes' ] ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'badge_typography', 'selector' => $badge, 'fields_options' => self::typo( 12.5, 600, 1.2 ) ] );
		$this->add_color( 'badge_bg', 'Background', [ $badge => 'background-color: {{VALUE}};' ], '#f54337' );
		$this->add_color( 'badge_color', 'Text', [ $badge => 'color: {{VALUE}};' ], '#fff' );
		$this->add_responsive_control( 'badge_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 5, 10, 5, 10 ),
			'selectors'  => [ $badge => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_px( 'badge_radius', 'Radius', [ $badge => 'border-radius: {{SIZE}}{{UNIT}};' ], 50, 50 );
		$this->add_px( 'badge_gap', 'Space Below Badge', [ $badge => 'margin: 0 0 {{SIZE}}{{UNIT}};' ], 10, 30 );
		$this->end_controls_section();
	}

	protected function render_qv( \WC_Product $product, array $s ) {
		$tag  = in_array( $s['tag'], [ 'h1', 'h2', 'h3', 'h4', 'div' ], true ) ? $s['tag'] : 'h2';
		$name = esc_html( $product->get_name() );
		if ( 'yes' === $s['link'] ) {
			$name = '<a class="shelfgrid-qv-title__text" href="' . esc_url( $product->get_permalink() ) . '">' . $name . '</a>';
		} else {
			$name = '<span class="shelfgrid-qv-title__text">' . $name . '</span>';
		}
		$badge = '';
		if ( 'yes' === $s['badge'] && '' !== ( $label = QV_Gallery_Block::sale_label( $product ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
			$percent = preg_match( '/(\d+)/', $label, $m ) ? $m[1] : '';
			$text    = '' !== $percent ? str_replace( '{percent}', $percent, (string) $s['badge_text'] ) : $label;
			$badge   = '<span class="shelfgrid-qv-title__badge shelfgrid-d-inline-block">' . esc_html( $text ) . '</span>';
		}
		return $badge . '<' . $tag . ' class="shelfgrid-qv-title__h">' . $name . '</' . $tag . '>';
	}
}

/* ========================================================================
 * Rating.
 * ===================================================================== */

class QV_Rating_Block extends QV_Block {

	public function get_name() {
		return 'qv-rating';
	}

	public function get_title() {
		return 'QV Rating';
	}

	public function get_icon() {
		return 'star-filled';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_rating', [ 'label' => 'Rating' ] );
		$this->add_control( 'show_count', [
			'label'   => 'Review Count',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'count_one', [
			'label'     => 'Count Text (one)',
			'type'      => Controls::TEXT,
			'default'   => '(%s review)',
			'condition' => [ 'show_count' => 'yes' ],
		] );
		$this->add_control( 'count_many', [
			'label'       => 'Count Text (many)',
			'type'        => Controls::TEXT,
			'default'     => '(%s reviews)',
			'description' => '%s is the number.',
			'condition'   => [ 'show_count' => 'yes' ],
		] );
		$this->add_control( 'hide_empty', [
			'label'   => 'Hide When Not Rated',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'empty_text', [
			'label'       => 'No Reviews Text',
			'type'        => Controls::TEXT,
			'default'     => '',
			'placeholder' => 'Write a review',
			'description' => 'Shown (linked to the review form) instead of the count when there are no reviews yet.',
			'condition'   => [ 'hide_empty!' => 'yes' ],
		] );
		$this->add_control( 'divider', [
			'label'        => 'Divider Before Text',
			'type'         => Controls::SWITCHER,
			'default'      => '',
			'prefix_class' => 'shelfgrid-qv-rating--divider-',
		] );
		$this->end_controls_section();

		$this->add_general_section( 10, true, function () {
			$this->add_px( 'row_gap', 'Stars / Count Gap', [ '{{WRAPPER}} .shelfgrid-qv-rating__row' => 'gap: {{SIZE}}{{UNIT}};' ], 8, 30 );
		} );

		$this->start_controls_section( 'section_rating_style', [ 'label' => 'Stars', 'tab' => Controls::TAB_STYLE ] );
		$this->add_color( 'star_color', 'Star Color', [ '{{WRAPPER}} .shelfgrid-qv-rating__full svg' => 'fill: {{VALUE}};' ], '#f5a623' );
		$this->add_color( 'star_empty', 'Empty Star Color', [ '{{WRAPPER}} .shelfgrid-qv-rating__empty svg' => 'fill: {{VALUE}};' ], '#e5e7eb' );
		$this->add_px( 'star_size', 'Star Size', [ '{{WRAPPER}} svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 16, 32, [ 'range' => [ 'px' => [ 'min' => 10, 'max' => 32 ] ] ] );
		$this->add_px( 'star_gap', 'Gap Between Stars', [ '{{WRAPPER}} .shelfgrid-qv-rating__empty, {{WRAPPER}} .shelfgrid-qv-rating__full' => 'gap: {{SIZE}}{{UNIT}};' ], 2, 10 );
		$this->end_controls_section();

		$count = '{{WRAPPER}} .shelfgrid-qv-rating__count';
		$this->start_controls_section( 'section_count_style', [ 'label' => 'Count', 'tab' => Controls::TAB_STYLE, 'conditions' => [
			'relation' => 'or',
			'terms'    => [ [ 'name' => 'show_count', 'operator' => '===', 'value' => 'yes' ], [ 'name' => 'hide_empty', 'operator' => '!==', 'value' => 'yes' ] ],
		] ] );
		// Divider first: its line height gives way to the Count typography when that sets one.
		$this->add_px( 'divider_space', 'Divider Spacing', [ $count => 'padding-left: {{SIZE}}{{UNIT}}; line-height: 1;' ], 10, 30, [ 'condition' => [ 'divider' => 'yes' ] ] );
		$this->add_color( 'divider_color', 'Divider Color', [ $count => 'border-left: 1px solid {{VALUE}};' ], 'color-mix(in srgb, currentColor 30%, transparent)', [ 'condition' => [ 'divider' => 'yes' ] ] );
		$this->add_text_style( 'count', '', $count, false, self::typo( 14 ), '#6b7280' );
		$this->end_controls_section();
	}

	protected function render_qv( \WC_Product $product, array $s ) {
		$avg   = (float) $product->get_average_rating();
		$count = (int) $product->get_review_count();
		if ( $avg <= 0 && 'yes' === $s['hide_empty'] ) {
			return '';
		}
		$star  = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5l2.94 5.96 6.56.95-4.75 4.63 1.12 6.54L12 17.5l-5.87 3.08 1.12-6.54L2.5 9.41l6.56-.95z"/></svg>';
		$html  = '<div class="shelfgrid-qv-rating__row shelfgrid-d-flex">';
		/* translators: %s: average rating. */
		$html .= '<span class="shelfgrid-qv-rating__stars" role="img" aria-label="' . esc_attr( sprintf( __( 'Rated %s out of 5', 'shelfgrid' ), number_format_i18n( $avg, 2 ) ) ) . '" style="--qv-fill:' . esc_attr( round( $avg / 5 * 100, 1 ) ) . '%">';
		$html .= '<span class="shelfgrid-qv-rating__empty shelfgrid-d-flex">' . str_repeat( $star, 5 ) . '</span><span class="shelfgrid-qv-rating__full shelfgrid-d-flex">' . str_repeat( $star, 5 ) . '</span></span>';
		if ( ! $count && '' !== trim( (string) ( $s['empty_text'] ?? '' ) ) ) {
			$html .= '<a class="shelfgrid-qv-rating__count" href="' . esc_url( $product->get_permalink() . '#reviews' ) . '">' . esc_html( $s['empty_text'] ) . '</a>';
		} elseif ( 'yes' === $s['show_count'] ) {
			$tpl   = 1 === $count ? $s['count_one'] : $s['count_many'];
			$text  = esc_html( str_replace( '%s', number_format_i18n( $count ), (string) $tpl ) );
			$html .= comments_open( $product->get_id() ) || $count
				? '<a class="shelfgrid-qv-rating__count" href="' . esc_url( $product->get_permalink() . '#reviews' ) . '">' . $text . '</a>'
				: '<span class="shelfgrid-qv-rating__count">' . $text . '</span>';
		}
		return $html . '</div>';
	}
}

/* ========================================================================
 * Price.
 * ===================================================================== */

class QV_Price_Block extends QV_Block {

	public function get_name() {
		return 'qv-price';
	}

	public function get_title() {
		return 'QV Price';
	}

	public function get_icon() {
		return 'money-alt';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_price', [ 'label' => 'Price' ] );
		$this->add_control( 'saving', [
			'label'       => 'Discount Chip',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'A "-20%" chip beside a sale price.',
		] );
		$this->add_control( 'chip_text', [
			'label'       => 'Chip Text',
			'type'        => Controls::TEXT,
			'default'     => '-{percent}%',
			'description' => '{percent} = the biggest saving across variations.',
			'condition'   => [ 'saving' => 'yes' ],
		] );
		$this->add_control( 'old_first', [
			'label'        => 'Old Price First',
			'type'         => Controls::SWITCHER,
			'default'      => '',
			'description'  => 'Show the crossed-out price before the sale price.',
			'prefix_class' => 'shelfgrid-qv-price--old-first-',
		] );
		$this->end_controls_section();

		$this->add_general_section( 16, true, function () {
			$this->add_px( 'row_gap', 'Price / Chip Gap', [ '{{WRAPPER}} .shelfgrid-qv-price__row' => 'gap: {{SIZE}}{{UNIT}};' ], 10, 30 );
		} );

		$amount = '{{WRAPPER}} .shelfgrid-qv-price__amount';
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		// Line height without a unit, so the smaller old price keeps its own.
		$this->add_text_style( 'price', '', $amount, false, self::typo( 22, 700, [ 'size' => 1.3, 'unit' => '' ] ), '#111' );
		$this->add_px( 'amount_gap', 'Sale / Old Price Gap', [ $amount => 'row-gap: 0; column-gap: {{SIZE}}{{UNIT}};' ], 10, 30 );
		$this->add_control( 'sale_heading', [ 'label' => 'Sale Price', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_color( 'sale_color', 'Sale Price Color', [ $amount . ' ins' => 'color: {{VALUE}};' ], '#e11d48' );
		$this->add_control( 'del_heading', [ 'label' => 'Old Price', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		// Two colour controls write the old price (an older and a newer one; saved pages use both).
		$this->add_color( 'regular_color', 'Old Price Color', [ $amount . ' del' => 'color: {{VALUE}};' ], '#9ca3af' );
		$this->add_color( 'del_color', 'Old Price Colour (override)', [ $amount . ' del' => 'color: {{VALUE}};' ] );
		$this->add_control( 'del_size', [
			'label'      => 'Old Price Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 40 ], 'em' => [ 'min' => .3, 'max' => 1.5, 'step' => .01 ] ],
			'default'    => [ 'size' => .72, 'unit' => 'em' ],
			'selectors'  => [ $amount . ' del' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'del_weight', [
			'label'     => 'Old Price Weight',
			'type'      => Controls::SELECT,
			'default'   => '500',
			'options'   => [ '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700' ],
			'selectors' => [ $amount . ' del' => 'font-weight: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		$chip = '{{WRAPPER}} .shelfgrid-qv-price__chip';
		$this->start_controls_section( 'section_chip_style', [ 'label' => 'Discount Chip', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'saving' => 'yes' ] ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'chip_typography', 'selector' => $chip, 'condition' => [ 'saving' => 'yes' ], 'fields_options' => self::typo( 12, 700, 1.3 ) ] );
		$this->add_color( 'chip_bg', 'Chip Background', [ $chip => 'background-color: {{VALUE}};' ], '#ffe4e6', [ 'condition' => [ 'saving' => 'yes' ] ] );
		$this->add_color( 'chip_color', 'Chip Text', [ $chip => 'color: {{VALUE}};' ], '#be123c', [ 'condition' => [ 'saving' => 'yes' ] ] );
		$this->add_responsive_control( 'chip_padding', [
			'label'      => 'Chip Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 3, 8, 3, 8 ),
			'condition'  => [ 'saving' => 'yes' ],
			'selectors'  => [ $chip => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_px( 'chip_radius', 'Chip Radius', [ $chip => 'border-radius: {{SIZE}}{{UNIT}};' ], 999, 999, [ 'condition' => [ 'saving' => 'yes' ] ] );
		$this->end_controls_section();
	}

	protected function render_qv( \WC_Product $product, array $s ) {
		$price = $product->get_price_html();
		if ( '' === $price ) {
			return '';
		}
		$chip = 'yes' === $s['saving'] ? QV_Gallery_Block::sale_label( $product ) : '';
		if ( '' !== $chip && '%' === substr( $chip, -1 ) && preg_match( '/(\d+)/', $chip, $m ) ) {
			$chip = str_replace( '{percent}', $m[1], (string) ( $s['chip_text'] ?? '-{percent}%' ) );
		} else {
			$chip = '';
		}
		return '<div class="shelfgrid-qv-price__row shelfgrid-d-flex"><span class="shelfgrid-qv-price__amount shelfgrid-d-inline-flex">' . wp_kses_post( $price ) . '</span>'
			. ( '' !== $chip ? '<span class="shelfgrid-qv-price__chip">' . esc_html( $chip ) . '</span>' : '' )
			. '</div>';
	}
}

/* ========================================================================
 * Short description.
 * ===================================================================== */

class QV_Excerpt_Block extends QV_Block {

	public function get_name() {
		return 'qv-excerpt';
	}

	public function get_title() {
		return 'QV Short Description';
	}

	public function get_icon() {
		return 'editor-paragraph';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_excerpt', [ 'label' => 'Short Description' ] );
		$this->add_control( 'words', [
			'label'       => 'Word Limit',
			'type'        => Controls::NUMBER,
			'inline'      => true,
			'default'     => 0,
			'min'         => 0,
			'max'         => 200,
			'description' => '0 = the whole short description (with its formatting).',
		] );
		$this->add_control( 'fallback', [
			'label'       => 'Use Description When Empty',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Trimmed to the word limit, or 40 words.',
		] );
		$this->end_controls_section();

		$this->add_general_section( 16, true );

		$this->start_controls_section( 'section_excerpt_style', [ 'label' => 'Text', 'tab' => Controls::TAB_STYLE ] );
		$this->add_text_style( 'text', '', '{{WRAPPER}} .shelfgrid-qv-excerpt__text', false, self::typo( 15, null, 1.65 ), '#4b5563' );
		$this->end_controls_section();
	}

	protected function render_qv( \WC_Product $product, array $s ) {
		$words = max( 0, (int) $s['words'] );
		$text  = $product->get_short_description();
		if ( '' === trim( wp_strip_all_tags( $text ) ) && 'yes' === $s['fallback'] ) {
			$text  = $product->get_description();
			$words = $words ?: 40;
		}
		if ( '' === trim( wp_strip_all_tags( $text ) ) ) {
			return '';
		}
		$body = $words
			? '<p>' . esc_html( wp_trim_words( wp_strip_all_tags( strip_shortcodes( $text ) ), $words ) ) . '</p>'
			: wp_kses_post( wpautop( do_shortcode( $text ) ) );
		return '<div class="shelfgrid-qv-excerpt__text">' . $body . '</div>';
	}
}

/* ========================================================================
 * Stock.
 * ===================================================================== */

class QV_Stock_Block extends QV_Block {

	public function get_name() {
		return 'qv-stock';
	}

	public function get_title() {
		return 'QV Stock';
	}

	public function get_icon() {
		return 'archive';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_stock', [ 'label' => 'Stock' ] );
		$this->add_control( 'in_text', [
			'label'       => 'In Stock',
			'type'        => Controls::TEXT,
			'default'     => 'In stock',
		] );
		$this->add_control( 'qty_text', [
			'label'       => 'In Stock (with quantity)',
			'type'        => Controls::TEXT,
			'default'     => '%s in stock',
			'description' => 'For products that track stock. %s is the quantity.',
		] );
		$this->add_control( 'out_text', [
			'label'   => 'Out of Stock',
			'type'    => Controls::TEXT,
			'default' => 'Out of stock',
		] );
		$this->add_control( 'back_text', [
			'label'   => 'On Backorder',
			'type'    => Controls::TEXT,
			'default' => 'Available on backorder',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_stock_look', [ 'label' => 'Look' ] );
		$this->add_control( 'look', [
			'label'        => 'Style',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'dot',
			'options'      => [ 'dot' => 'Coloured dot + text', 'check' => 'Check icon + text', 'pill' => 'Pill (badge)', 'text' => 'Text only' ],
			'prefix_class' => 'shelfgrid-qv-stock--',
		] );
		$this->end_controls_section();

		$text = '{{WRAPPER}} .shelfgrid-qv-stock__text';
		$this->add_general_section( 16, true, function () use ( $text ) {
			$this->add_px( 'stock_gap', 'Icon / Text Gap', [ $text => 'gap: {{SIZE}}{{UNIT}};' ], 8, 30 );
		} );

		$this->start_controls_section( 'section_stock_style', [ 'label' => 'Stock', 'tab' => Controls::TAB_STYLE ] );
		// The look's own weight and (pill) text colour, first: Typography and the colours below win when set.
		$this->add_preset( 'preset_weight_dot', [ $text => 'font-weight: 600;' ], [ 'look' => [ 'dot', 'text' ] ] );
		$this->add_preset( 'preset_weight_check', [ $text => 'font-weight: 500;' ], [ 'look' => 'check' ] );
		$this->add_preset( 'preset_weight_pill', [ $text => 'font-weight: 400;' ], [ 'look' => 'pill' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'stock_typography', 'selector' => $text, 'fields_options' => self::typo( 14 ) ] );
		// Status colours: the dot / check takes the text colour. On a pill the text is white until set here.
		$looks = [ 'in' => [ 'In Stock', '#15803d' ], 'out' => [ 'Out of Stock', '#b91c1c' ], 'back' => [ 'Backorder', '#b45309' ] ];
		foreach ( $looks as $key => [ $label, $color ] ) {
			$this->add_preset( 'preset_color_' . $key, [ '{{WRAPPER}}:not(.shelfgrid-qv-stock--pill) :where(.shelfgrid-qv-stock__text--' . $key . ')' => 'color: ' . $color . ';' ] );
		}
		$this->add_preset( 'preset_color_pill', [ '{{WRAPPER}}.shelfgrid-qv-stock--pill :where(.shelfgrid-qv-stock__text)' => 'color: #fff;' ], [ 'look' => 'pill' ] );
		foreach ( $looks as $key => [ $label, $color ] ) {
			$this->add_color( 'color_' . $key, $label . ' Color', [ '{{WRAPPER}} .shelfgrid-qv-stock__text--' . $key => 'color: {{VALUE}};' ], '', [ 'description' => 'in' === $key ? 'Empty = the look\'s colour (green / red / amber; white on a pill).' : '' ] );
		}
		$this->end_controls_section();

		$this->start_controls_section( 'section_icon_style', [ 'label' => 'Icon', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'look' => [ 'dot', 'check' ] ] ] );
		$this->add_px( 'dot_size', 'Dot Size', [ $text . '::before' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 8, 24, [ 'condition' => [ 'look' => 'dot' ] ] );
		$this->add_px( 'check_size', 'Icon Size', [ $text . '::before' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 16, 32, [ 'condition' => [ 'look' => 'check' ] ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_pill_style', [ 'label' => 'Pill', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'look' => 'pill' ] ] );
		$this->add_color( 'pill_bg', 'Pill Background', [ $text => 'background-color: {{VALUE}};' ], '#212529', [ 'condition' => [ 'look' => 'pill' ] ] );
		$this->add_color( 'pill_border', 'Pill Border', [ $text => 'border: 1px solid {{VALUE}};' ], '', [ 'condition' => [ 'look' => 'pill' ] ] );
		$this->add_px( 'pill_radius', 'Pill Radius', [ $text => 'border-radius: {{SIZE}}{{UNIT}};' ], 5, 40, [ 'condition' => [ 'look' => 'pill' ] ] );
		$this->add_responsive_control( 'pill_padding', [
			'label'      => 'Pill Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 8, 20, 8, 20 ),
			'condition'  => [ 'look' => 'pill' ],
			'selectors'  => [ $text => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	protected function render_qv( \WC_Product $product, array $s ) {
		$status = $product->get_stock_status();
		if ( 'outofstock' === $status ) {
			[ $key, $text ] = [ 'out', $s['out_text'] ];
		} elseif ( 'onbackorder' === $status ) {
			[ $key, $text ] = [ 'back', $s['back_text'] ];
		} else {
			$qty  = $product->managing_stock() ? (int) $product->get_stock_quantity() : 0;
			$key  = 'in';
			$text = $qty > 0 && '' !== $s['qty_text'] ? str_replace( '%s', number_format_i18n( $qty ), $s['qty_text'] ) : $s['in_text'];
		}
		return '' === (string) $text ? '' : '<p class="shelfgrid-qv-stock__text shelfgrid-d-inline-flex shelfgrid-qv-stock__text--' . esc_attr( $key ) . '">' . esc_html( $text ) . '</p>';
	}
}

/* ========================================================================
 * Add to cart.
 * ===================================================================== */

class QV_Add_To_Cart_Block extends QV_Block {

	public function get_name() {
		return 'qv-add-to-cart';
	}

	public function get_title() {
		return 'QV Add to Cart';
	}

	public function get_icon() {
		return 'cart';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_cart', [ 'label' => 'Add to Cart' ] );
		$this->add_control( 'cart_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'WooCommerce\'s own form: quantity, variation dropdowns, grouped items or the external button. In the popup it adds to the cart without leaving the page.',
		] );
		$this->add_control( 'ajax_cart', [
			'label'       => 'AJAX Add to Cart',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'On product pages too: adds to the cart without reloading and refreshes the mini cart. Buy Now still goes to checkout.',
		] );
		$this->add_control( 'full_width', [
			'label'        => 'Full-width Button',
			'type'         => Controls::SWITCHER,
			'default'      => 'yes',
			'prefix_class' => 'shelfgrid-qv-cart--full-',
		] );
		$this->add_control( 'qty_buttons', [
			'label'        => 'Quantity − / + Buttons',
			'type'         => Controls::SWITCHER,
			'default'      => '',
			'prefix_class' => 'shelfgrid-qv-qty--',
		] );
		$this->add_control( 'qty_label', [
			'label'       => 'Quantity Label',
			'type'        => Controls::TEXT,
			'default'     => '',
			'placeholder' => 'Quantity',
			'description' => 'Shown above the quantity field (empty = none).',
		] );
		$this->add_control( 'btn_price', [
			'label'       => 'Price in Button',
			'type'        => Controls::SWITCHER,
			'default'     => '',
			'description' => '"Add to cart - $25.00"; follows the chosen variation.',
		] );
		$this->add_control( 'wishlist', [
			'label'       => 'Wishlist Button',
			'type'        => Controls::SWITCHER,
			'default'     => '',
			'description' => 'A heart beside the button (the same wishlist as the product cards, kept in this browser).',
		] );
		$this->add_control( 'buy_now', [
			'label'       => 'Buy Now Button',
			'type'        => Controls::SWITCHER,
			'default'     => '',
			'description' => 'Adds to the cart and goes straight to checkout.',
		] );
		$this->add_control( 'buy_now_text', [
			'label'     => 'Buy Now Text',
			'type'      => Controls::TEXT,
			'default'   => 'Buy it now',
			'condition' => [ 'buy_now' => 'yes' ],
		] );
		$this->add_control( 'buy_full', [
			'label'        => 'Buy Now on Its Own Row',
			'type'         => Controls::SWITCHER,
			'default'      => '',
			'prefix_class' => 'shelfgrid-qv-buy-row--',
			'condition'    => [ 'buy_now' => 'yes' ],
		] );
		$this->add_control( 'buy_or', [
			'label'       => '"Or" Divider Text',
			'type'        => Controls::TEXT,
			'default'     => '',
			'placeholder' => 'or',
			'description' => 'A line with this word between the two rows (empty = none).',
			'condition'   => [ 'buy_now' => 'yes', 'buy_full' => 'yes' ],
		] );
		$this->add_control( 'form_stock', [
			'label'        => 'WooCommerce Stock Line',
			'type'         => Controls::SWITCHER,
			'default'      => 'yes',
			'description'  => 'The "3 in stock" line WooCommerce prints above the form. Turn it off when the template has a QV Stock block. The chosen variation stock still shows.',
			'prefix_class' => 'shelfgrid-qv-cart--stock-',
		] );
		$this->add_control( 'sw_reset', [
			'label'        => '"Clear" Link',
			'type'         => Controls::SWITCHER,
			'default'      => 'yes',
			'prefix_class' => 'shelfgrid-qv-cart--reset-',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_swatches', [ 'label' => 'Variation Swatches' ] );
		$this->add_control( 'sw_enable', [
			'label'       => 'Swatches',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'description' => 'Variation dropdowns as colour, image or button swatches. The type comes from the attribute (Products → Attributes, or the product\'s Swatches tab); colour-named values become colours on their own.',
		] );
		$this->add_control( 'sw_photos', [
			'label'       => 'Variation Photos for Colours',
			'type'        => Controls::SWITCHER,
			'default'     => '',
			'description' => 'Colour swatches show the photo of the variation they pick (when it has one).',
			'condition'   => [ 'sw_enable' => 'yes' ],
		] );
		$this->add_control( 'sw_shape', [
			'label'        => 'Shape',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'circle',
			'options'      => [ 'circle' => 'Circle / pill', 'rounded' => 'Rounded', 'square' => 'Square' ],
			'prefix_class' => 'shelfgrid-sw-shape--',
			'condition'    => [ 'sw_enable' => 'yes' ],
		] );
		$this->add_control( 'sw_label', [
			'label'        => 'Colour / Image Names',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'tooltip',
			'options'      => [ 'tooltip' => 'Tooltip', 'below' => 'Below', 'none' => 'Hidden' ],
			'prefix_class' => 'shelfgrid-sw-label--',
			'condition'    => [ 'sw_enable' => 'yes' ],
		] );
		$this->add_control( 'sw_current', [
			'label'        => 'Picked Value in Label',
			'type'         => Controls::SWITCHER,
			'default'      => 'yes',
			'description'  => '"Color: Navy".',
			'prefix_class' => 'shelfgrid-sw-current--',
			'condition'    => [ 'sw_enable' => 'yes' ],
		] );
		$this->add_control( 'sw_oos', [
			'label'        => 'Out of Stock',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'cross',
			'options'      => [ 'cross' => 'Crossed out', 'fade' => 'Faded', 'hide' => 'Hidden' ],
			'prefix_class' => 'shelfgrid-sw-oos--',
			'condition'    => [ 'sw_enable' => 'yes' ],
		] );
		$this->end_controls_section();

		// Style tab. The button rules carry the block class twice + form.cart (two wrapper classes here)
		// to beat WooCommerce's .woocommerce button.button.alt(.disabled), up to (0,4,1).
		$f     = '{{WRAPPER}}{{WRAPPER}} form.cart';
		$btn   = '{{WRAPPER}} .single_add_to_cart_button.button, {{WRAPPER}} .shelfgrid-buy-now.button'; // Buy Now shares the typography
		$cart  = $f . ' .single_add_to_cart_button.button, ' . $f . ' .single_add_to_cart_button.button:focus';
		$cartH = $f . ' .single_add_to_cart_button.button:hover';
		$buy   = $f . ' .shelfgrid-buy-now.button, ' . $f . ' .shelfgrid-buy-now.button:focus';
		$buyH  = $f . ' .shelfgrid-buy-now.button:hover';
		$wish  = '{{WRAPPER}} .shelfgrid-qv-wish, {{WRAPPER}} .shelfgrid-qv-wish:hover, {{WRAPPER}} .shelfgrid-qv-wish:focus';
		$qty   = '{{WRAPPER}}:not(.shelfgrid-qv-qty--yes) .quantity .qty'; // the field on its own
		$qtyB  = '{{WRAPPER}}.shelfgrid-qv-qty--yes .quantity';           // the − field + box
		$pm    = '{{WRAPPER}} .shelfgrid-qty__btn, {{WRAPPER}} .shelfgrid-qty__btn:hover, {{WRAPPER}} .shelfgrid-qty__btn:focus';
		$sel   = '{{WRAPPER}} table.variations select';

		$this->add_general_section( 20, true, function () {
			$this->add_px( 'form_gap', 'Gap', [ '{{WRAPPER}} form.cart, {{WRAPPER}} .woocommerce-variation-add-to-cart, {{WRAPPER}} .grouped_form > :last-child' => 'gap: {{SIZE}}{{UNIT}};' ], 10, 30, [ 'description' => 'Between the quantity, the buttons and the rows.' ] );
			$this->add_px( 'btn_radius', 'Radius', [], 8, 40, [ 'description' => 'Buttons, quantity and dropdowns.' ] );
			$this->add_px( 'btn_height', 'Height', [], 50, 72, [ 'range' => [ 'px' => [ 'min' => 36, 'max' => 72 ] ], 'description' => 'Buttons and quantity.' ] );
		} );
		// Radius / Height write every part they size (filled in here, after the selectors are known).
		$this->controls['btn_radius']['selectors'] = [
			$cart . ', ' . $buy => 'border-radius: {{SIZE}}{{UNIT}};',
			$qty . ', ' . $qtyB . ', ' . $sel . ', ' . $wish => 'border-radius: {{SIZE}}{{UNIT}};',
		];
		$this->controls['btn_height']['selectors'] = [
			$cart . ', ' . $buy => 'min-height: {{SIZE}}{{UNIT}};',
			// With − / + the bordered box is the part that gets the height (the field and buttons stretch
			// inside it), so its border doesn't make it taller than the cart button and the heart.
			$qty . ', ' . $qtyB => 'height: {{SIZE}}{{UNIT}};',
			'{{WRAPPER}}.shelfgrid-qv-qty--yes .quantity .qty' => 'height: auto;',
			$wish => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
		];

		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Button', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'btn_typography', 'selector' => $btn, 'fields_options' => self::typo( 15, 600, 1.2 ) ] );
		$this->add_responsive_control( 'btn_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 0, 28, 0, 28 ),
			'selectors'  => [ $cart => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_px( 'btn_gap', 'Text / Price Gap', [ $cart => 'gap: {{SIZE}}{{UNIT}};' ], 8, 30 );
		$this->start_controls_tabs( 'btn_tabs' );
		$this->start_controls_tab( 'btn_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'btn_bg', 'Background', [ $cart => 'background-color: {{VALUE}};' ], '#111' );
		$this->add_color( 'btn_color', 'Text', [ $cart => 'color: {{VALUE}};' ], '#fff' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'btn_hover', [ 'label' => 'Hover' ] );
		$this->add_color( 'btn_hover_bg', 'Background', [ $cartH => 'background-color: {{VALUE}};' ], '#333' );
		$this->add_color( 'btn_hover_color', 'Text', [ $cartH => 'color: {{VALUE}};' ], '#fff' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_px( 'price_sep', 'Price Separator Spacing', [ '{{WRAPPER}} .shelfgrid-btn-sep' => 'margin: 0 {{SIZE}}{{UNIT}};' ], [ 'size' => .4, 'unit' => 'em' ], 2, [
			'size_units' => [ 'em', 'px' ],
			'range'      => [ 'em' => [ 'min' => 0, 'max' => 2, 'step' => .05 ], 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'condition'  => [ 'btn_price' => 'yes' ],
			'separator'  => 'before',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_buy_style', [ 'label' => 'Buy Now', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'buy_now' => 'yes' ] ] );
		$this->add_responsive_control( 'buy_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 0, 20, 0, 20 ),
			'selectors'  => [ $buy => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'buy_tabs' );
		$this->start_controls_tab( 'buy_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'buy_bg', 'Background', [ $buy => 'background-color: {{VALUE}};' ], '#111', [ 'condition' => [ 'buy_now' => 'yes' ] ] );
		$this->add_color( 'buy_color', 'Text', [ $buy . ', ' . $buyH => 'color: {{VALUE}};' ], '#fff', [ 'condition' => [ 'buy_now' => 'yes' ] ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'buy_hover', [ 'label' => 'Hover' ] );
		$this->add_color( 'buy_hover_bg', 'Background', [ $buyH => 'background-color: {{VALUE}};' ], '#333', [ 'condition' => [ 'buy_now' => 'yes' ] ] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		$or = '{{WRAPPER}} .shelfgrid-buy-or';
		$this->start_controls_section( 'section_or_style', [ 'label' => '"Or" Divider', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'buy_now' => 'yes', 'buy_full' => 'yes' ] ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'or_typography', 'selector' => $or, 'fields_options' => self::typo( 12, null, null, [ 'text_transform' => [ 'default' => 'uppercase' ], 'letter_spacing' => [ 'default' => [ 'size' => .04, 'unit' => 'em' ] ] ] ) ] );
		$this->add_color( 'or_color', 'Text', [ $or => 'color: {{VALUE}};' ], '#222' );
		$this->add_color( 'or_line', 'Lines', [ $or . '::before, ' . $or . '::after' => 'border-top: 1px solid {{VALUE}};' ], '#e5e5e5' );
		$this->add_px( 'or_gap', 'Text / Line Gap', [ $or => 'gap: {{SIZE}}{{UNIT}};' ], 12, 40 );
		$this->add_px( 'or_space', 'Space Above / Below', [ $or => 'margin: {{SIZE}}{{UNIT}} 0;' ], 2, 30 );
		$this->end_controls_section();

		$this->start_controls_section( 'section_wish_style', [ 'label' => 'Wishlist Button', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'wishlist' => 'yes' ] ] );
		$this->add_px( 'wish_icon', 'Icon Size', [ '{{WRAPPER}} .shelfgrid-qv-wish svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 18, 40 );
		$this->start_controls_tabs( 'wish_tabs' );
		$this->start_controls_tab( 'wish_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'wish_bg', 'Background', [ $wish => 'background-color: {{VALUE}};' ], '#fff' );
		$this->add_color( 'wish_color', 'Icon', [ $wish => 'color: {{VALUE}};' ], '#111' );
		$this->add_color( 'wish_border', 'Border', [ $wish => 'border: 1px solid {{VALUE}};' ], '#ebebeb', [ 'condition' => [ 'wishlist' => 'yes' ] ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'wish_hover', [ 'label' => 'Hover' ] );
		$this->add_color( 'wish_hover_border', 'Border', [ '{{WRAPPER}} .shelfgrid-qv-wish:hover' => 'border-color: {{VALUE}};' ], '#111' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'wish_on', [ 'label' => 'Added' ] );
		$this->add_color( 'wish_active', 'Icon', [ '{{WRAPPER}} .shelfgrid-qv-wish.is-active' => 'color: {{VALUE}};' ], '#db1215', [ 'condition' => [ 'wishlist' => 'yes' ] ] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		$this->start_controls_section( 'section_qty_style', [ 'label' => 'Quantity', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'qty_typography', 'selector' => '{{WRAPPER}}{{WRAPPER}} .quantity .qty', 'fields_options' => self::typo( null, 600 ) ] );
		$this->add_color( 'qty_color', 'Text', [ '{{WRAPPER}} .quantity .qty, ' . $pm => 'color: {{VALUE}};' ], '#111' );
		$this->add_px( 'qty_width', 'Field Width', [ '{{WRAPPER}} .quantity .qty' => 'width: {{SIZE}}{{UNIT}};' ], 72, 160, [ 'condition' => [ 'qty_buttons!' => 'yes' ] ] );
		$this->add_px( 'qty_input_width', 'Number Width', [ '{{WRAPPER}} .quantity .qty' => 'width: {{SIZE}}{{UNIT}};' ], 44, 120, [ 'condition' => [ 'qty_buttons' => 'yes' ] ] );
		$this->add_px( 'qty_pad', 'Side Padding', [ '{{WRAPPER}} .quantity .qty' => 'padding: 0 {{SIZE}}{{UNIT}};' ], 8, 30 );
		$this->add_px( 'qty_btn_width', '− / + Width', [ $pm => 'width: {{SIZE}}{{UNIT}};' ], 38, 80, [ 'condition' => [ 'qty_buttons' => 'yes' ] ] );
		$this->add_px( 'qty_btn_size', '− / + Size', [ $pm => 'font-size: {{SIZE}}{{UNIT}};' ], 18, 40, [ 'condition' => [ 'qty_buttons' => 'yes' ] ] );
		$this->add_color( 'field_bg', 'Field Background', [ $qty . ', ' . $qtyB => 'background-color: {{VALUE}};' ], '#fff', [ 'separator' => 'before' ] );
		$this->add_color( 'field_border', 'Field Border', [ $qty . ', ' . $qtyB . ', ' . $sel => 'border: 1px solid {{VALUE}};' ], '#d1d5db', [ 'description' => 'Also the variation dropdowns.' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'qty_label_typography', 'selector' => '{{WRAPPER}} .shelfgrid-qv-cart__qty-label', 'fields_options' => self::typo( null, 500 ), 'separator' => 'before' ] );
		$this->add_px( 'qty_label_space', 'Label Space Below', [ '{{WRAPPER}} .shelfgrid-qv-cart__qty-label' => 'margin: 0 0 {{SIZE}}{{UNIT}};' ], -2, 20, [ 'range' => [ 'px' => [ 'min' => -10, 'max' => 20 ] ] ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_variations_style', [ 'label' => 'Variations', 'tab' => Controls::TAB_STYLE ] );
		$this->add_px( 'var_table_space', 'Space Below the Options', [ '{{WRAPPER}} table.variations' => 'margin: 0 0 {{SIZE}}{{UNIT}};' ], 14, 40 );
		$this->add_px( 'var_row_space', 'Row Spacing', [ '{{WRAPPER}} table.variations tr' => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 10, 40 );
		$this->add_control( 'var_label_heading', [ 'label' => 'Labels', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'var_label_typography', 'selector' => '{{WRAPPER}} table.variations label', 'fields_options' => self::typo( 14, 600 ) ] );
		$this->add_color( 'var_label_color', 'Color', [ '{{WRAPPER}} table.variations label' => 'color: {{VALUE}};' ], '#111' );
		$this->add_px( 'var_label_space', 'Space Below', [ '{{WRAPPER}} table.variations label' => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 6, 30 );
		$this->add_control( 'select_heading', [ 'label' => 'Dropdowns', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'select_typography', 'selector' => '{{WRAPPER}}{{WRAPPER}} table.variations select', 'fields_options' => self::typo( 15 ) ] );
		$this->add_color( 'select_color', 'Text', [ $sel => 'color: {{VALUE}};' ], '#111' );
		$this->add_color( 'select_bg', 'Background', [ $sel => 'background-color: {{VALUE}};' ], '#fff' );
		$this->add_px( 'select_height', 'Height', [ $sel => 'height: {{SIZE}}{{UNIT}};' ], 44, 72 );
		$this->add_px( 'select_pad', 'Side Padding', [ $sel => 'padding: 0 {{SIZE}}{{UNIT}};' ], 12, 30 );
		$this->add_control( 'reset_heading', [ 'label' => '"Clear" Link', 'type' => Controls::HEADING, 'separator' => 'before', 'condition' => [ 'sw_reset' => 'yes' ] ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'reset_typography', 'selector' => '{{WRAPPER}} .reset_variations', 'fields_options' => self::typo( 13 ), 'condition' => [ 'sw_reset' => 'yes' ] ] );
		$this->add_color( 'reset_color', 'Color', [ '{{WRAPPER}} .reset_variations' => 'color: {{VALUE}};' ], '#6b7280', [ 'condition' => [ 'sw_reset' => 'yes' ] ] );
		$this->add_px( 'reset_space', 'Space Above', [ '{{WRAPPER}} .reset_variations' => 'margin-top: {{SIZE}}{{UNIT}};' ], 8, 30, [ 'condition' => [ 'sw_reset' => 'yes' ] ] );
		$this->add_control( 'var_price_heading', [ 'label' => 'Chosen Variation', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'var_price_typography', 'label' => 'Price', 'selector' => '{{WRAPPER}} .woocommerce-variation-price .price', 'fields_options' => self::typo( 18, 700 ) ] );
		// Four classes deep so it outranks WooCommerce's div.product span.price (olive #958e09).
		$this->add_color( 'var_price_color', 'Price Colour', [ '{{WRAPPER}} .single_variation .woocommerce-variation-price .price' => 'color: {{VALUE}};' ], '#111' );
		$this->add_px( 'var_info_space', 'Space Below', [ '{{WRAPPER}} .single_variation_wrap .woocommerce-variation' => 'margin-bottom: {{SIZE}}{{UNIT}};' ], 12, 40 );
		$this->end_controls_section();

		$stock = '{{WRAPPER}} .stock';
		$this->start_controls_section( 'section_wcstock_style', [ 'label' => 'Stock Line', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'wcstock_typography', 'selector' => $stock, 'fields_options' => self::typo( 14, 600 ) ] );
		$this->add_color( 'wcstock_in', 'In Stock', [ '{{WRAPPER}} .shelfgrid-qv-cart__form .stock.in-stock' => 'color: {{VALUE}};' ], '#15803d' );
		$this->add_color( 'wcstock_out', 'Out of Stock', [ '{{WRAPPER}} .shelfgrid-qv-cart__form .stock.out-of-stock' => 'color: {{VALUE}};' ], '#b91c1c' );
		$this->add_px( 'wcstock_space', 'Space Below', [ $stock => 'margin: 0 0 {{SIZE}}{{UNIT}};' ], 10, 30 );
		$this->end_controls_section();

		$gt = '{{WRAPPER}} .group_table';
		$this->start_controls_section( 'section_group_style', [ 'label' => 'Grouped Products', 'tab' => Controls::TAB_STYLE ] );
		$this->add_px( 'group_space', 'Space Below the Table', [ $gt => 'margin: 0 0 {{SIZE}}{{UNIT}};' ], 14, 40 );
		$this->add_responsive_control( 'group_padding', [
			'label'      => 'Cell Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 8, 6, 8, 6 ),
			'selectors'  => [ $gt . ' td' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_color( 'group_line', 'Row Lines', [ $gt . ' td' => 'border-bottom: 1px solid {{VALUE}};' ], '#e5e7eb' );
		$this->add_px( 'group_qty_w', 'Quantity Width', [ $gt . ' .qty' => 'width: {{SIZE}}{{UNIT}};' ], 60, 120 );
		$this->add_px( 'group_qty_h', 'Quantity Height', [ $gt . ' .qty' => 'height: {{SIZE}}{{UNIT}};' ], 40, 72 );
		$this->end_controls_section();

		$note = '{{WRAPPER}} .shelfgrid-qv-notice';
		$this->start_controls_section( 'section_notice_style', [ 'label' => 'Popup Messages', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'notice_typography', 'selector' => $note, 'fields_options' => self::typo( 14, null, 1.45 ) ] );
		$this->add_responsive_control( 'notice_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 10, 12, 10, 12 ),
			'selectors'  => [ $note => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_px( 'notice_radius', 'Radius', [ $note => 'border-radius: {{SIZE}}{{UNIT}};' ], 8, 30 );
		$this->add_px( 'notice_space', 'Space Above', [ $note => 'margin: {{SIZE}}{{UNIT}} 0 0;' ], 4, 30 );
		$this->add_color( 'notice_ok_bg', 'Added: Background', [ $note . '--ok' => 'background-color: {{VALUE}};' ], '#ecfdf5' );
		$this->add_color( 'notice_ok_color', 'Added: Text', [ $note . '--ok' => 'color: {{VALUE}};' ], '#065f46' );
		$this->add_color( 'notice_err_bg', 'Error: Background', [ $note . '--error' => 'background-color: {{VALUE}};' ], '#fef2f2' );
		$this->add_color( 'notice_err_color', 'Error: Text', [ $note . '--error' => 'color: {{VALUE}};' ], '#991b1b' );
		$this->end_controls_section();

		$this->start_controls_section( 'section_swatch_style', [ 'label' => 'Swatches', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'sw_enable' => 'yes' ] ] );
		$this->add_responsive_control( 'sw_size', [
			'label'      => 'Colour / Image Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 18, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}}' => '--sw-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'sw_img_h', [
			'label'       => 'Image Swatch Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 18, 'max' => 120 ] ],
			'description' => 'Empty = square (the size above).',
			'selectors'   => [ '{{WRAPPER}}' => '--sw-img-h: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'sw_btn_h', [
			'label'      => 'Button Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 28, 'max' => 64 ] ],
			'selectors'  => [ '{{WRAPPER}}' => '--sw-btn-h: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'sw_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 24 ] ],
			'selectors'  => [ '{{WRAPPER}}' => '--sw-gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'sw_radius', [
			'label'      => 'Rounded Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'condition'  => [ 'sw_shape' => 'rounded' ],
			'selectors'  => [ '{{WRAPPER}}' => '--sw-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'sw_active', [
			'label'     => 'Selected Ring / Border',
			'type'      => Controls::COLOR,
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}}' => '--sw-active: {{VALUE}};' ],
		] );
		$this->add_control( 'sw_line', [
			'label'     => 'Border',
			'type'      => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}}' => '--sw-line: {{VALUE}};' ],
		] );
		$this->add_control( 'sw_btn_heading', [ 'label' => 'Buttons', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'sw_btn_radius', [
			'label'       => 'Button Radius',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'description' => 'Size / text swatches only; colour and image swatches keep the Shape.',
			'selectors'   => [ '{{WRAPPER}}' => '--sw-btn-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'sw_btn_typography', 'selector' => '{{WRAPPER}} .shelfgrid-sw__item--button .shelfgrid-sw__label' ] );
		$this->start_controls_tabs( 'sw_btn_tabs' );
		$this->start_controls_tab( 'sw_btn_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'sw_btn_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'selectors' => [ '{{WRAPPER}}' => '--sw-btn-bg: {{VALUE}};' ] ] );
		$this->add_control( 'sw_btn_ink', [ 'label' => 'Text', 'type' => Controls::COLOR, 'selectors' => [ '{{WRAPPER}}' => '--sw-btn-ink: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'sw_btn_on', [ 'label' => 'Selected' ] );
		$this->add_control( 'sw_btn_on_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'selectors' => [ '{{WRAPPER}}' => '--sw-btn-on-bg: {{VALUE}};' ] ] );
		$this->add_control( 'sw_btn_on_ink', [ 'label' => 'Text', 'type' => Controls::COLOR, 'selectors' => [ '{{WRAPPER}}' => '--sw-btn-on-ink: {{VALUE}};' ] ] );
		$this->add_control( 'sw_btn_on_line', [ 'label' => 'Border', 'type' => Controls::COLOR, 'description' => 'Empty = the background colour.', 'selectors' => [ '{{WRAPPER}}' => '--sw-btn-on-line: {{VALUE}};' ] ] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), class_exists( Swatches::class ) ? [ Swatches::STYLE ] : [] );
	}

	/**
	 * Quantity − / + buttons around WooCommerce's quantity field, and a Buy Now button after its
	 * add-to-cart button. Buy Now submits the same form as add-to-cart (so simple products still
	 * post add-to-cart=ID) with shelfgrid_buy_now=1, which sends the shopper to checkout
	 * (Quick_View::buy_now_redirect). Behaviour: assets/js/qv-cart.js.
	 */
	private static function extras( $html, \WC_Product $product, array $s ) {
		$qty   = 'yes' === ( $s['qty_buttons'] ?? '' );
		$buy   = 'yes' === ( $s['buy_now'] ?? '' ) && ! $product->is_type( 'external' ) && $product->is_purchasable();
		$label = trim( (string) ( $s['qty_label'] ?? '' ) );
		$price = 'yes' === ( $s['btn_price'] ?? '' );
		$wish  = 'yes' === ( $s['wishlist'] ?? '' );
		if ( $price ) {
			// Simple products: the price now; variable: qv-cart.js fills it from the chosen variation.
			// Variable products with one price for every variation: WooCommerce sends no price_html, so it is the default.
			if ( $product->is_type( 'variable' ) ) {
				$min    = $product->get_variation_price( 'min', true );
				$amount = (string) $min === (string) $product->get_variation_price( 'max', true ) ? wp_strip_all_tags( wc_price( $min ) ) : '';
			} else {
				$amount = wp_strip_all_tags( wc_price( wc_get_price_to_display( $product ) ) );
			}
			$html   = preg_replace_callback(
				'#(<button[^>]*single_add_to_cart_button[^>]*>)(.*?)(</button>)#s',
				static fn( $m ) => $m[1] . '<span class="shelfgrid-btn-text">' . $m[2] . '</span><span class="shelfgrid-btn-price" data-shelfgrid-btn-price data-default="' . esc_attr( $amount ) . '">' . ( '' !== $amount ? '<span class="shelfgrid-btn-sep" aria-hidden="true">-</span>' . esc_html( $amount ) : '' ) . '</span>' . $m[3],
				$html,
				1
			);
		}
		if ( $wish ) {
			$heart = '<button type="button" class="shelfgrid-kc__wish shelfgrid-qv-wish" data-product-id="' . (int) $product->get_id() . '" aria-pressed="false" aria-label="' . esc_attr( sprintf( /* translators: %s: product name. */ __( 'Add %s to wishlist', 'shelfgrid' ), $product->get_name() ) ) . '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M19.5 12.57 12 20l-7.5-7.43A5 5 0 1 1 12 6.01a5 5 0 1 1 7.5 6.56z"/></svg></button>';
			$html  = preg_replace_callback( '#(<button[^>]*single_add_to_cart_button[^>]*>.*?</button>)#s', static fn( $m ) => $m[1] . $heart, $html, 1 );
			if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
				wp_enqueue_script( 'shelfgrid-card-kit' );
			}
		}
		if ( $price && ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			wp_enqueue_script( 'shelfgrid-qv-cart', SHELFGRID_QV_URL . 'assets/js/qv-cart.js', [], (string) filemtime( SHELFGRID_QV_PATH . 'assets/js/qv-cart.js' ), [ 'in_footer' => true, 'strategy' => 'defer' ] );
		}
		if ( '' !== $label ) {
			$html = preg_replace( '#(<div class="quantity)#', '<p class="shelfgrid-qv-cart__qty-label">' . str_replace( [ '\\', '$' ], [ '\\\\', '\\$' ], esc_html( $label ) ) . '</p>$1', $html, 1 );
		}
		if ( 'yes' === ( $s['ajax_cart'] ?? 'yes' ) && ! $product->is_type( 'external' ) ) {
			// qv-cart.js posts the form here (the Quick View popup has its own handler and skips it).
			$html = preg_replace( '#<form\b(?=[^>]*class="[^"]*\bcart\b)#', '<form data-shelfgrid-ajax-cart="' . esc_url( \WC_AJAX::get_endpoint( Quick_View::ACTION_CART ) ) . '"', $html, 1 );
			if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
				wp_enqueue_script( 'shelfgrid-qv-cart', SHELFGRID_QV_URL . 'assets/js/qv-cart.js', [], (string) filemtime( SHELFGRID_QV_PATH . 'assets/js/qv-cart.js' ), [ 'in_footer' => true, 'strategy' => 'defer' ] );
			}
		}
		if ( ! $qty && ! $buy ) {
			return $html;
		}
		if ( $qty ) {
			$minus = '<button type="button" class="shelfgrid-qty__btn" data-shelfgrid-qty="-1" aria-label="' . esc_attr__( 'Decrease quantity', 'shelfgrid' ) . '">−</button>';
			$plus  = '<button type="button" class="shelfgrid-qty__btn" data-shelfgrid-qty="1" aria-label="' . esc_attr__( 'Increase quantity', 'shelfgrid' ) . '">+</button>';
			$html  = preg_replace( '#(<div class="quantity[^"]*">)(.*?)(</div>)#s', '$1' . $minus . '$2' . $plus . '$3', $html );
		}
		if ( $buy ) {
			$or     = 'yes' === ( $s['buy_full'] ?? '' ) ? trim( (string) ( $s['buy_or'] ?? '' ) ) : '';
			$button = ( '' !== $or ? '<span class="shelfgrid-buy-or shelfgrid-d-flex">' . esc_html( $or ) . '</span>' : '' ) . '<button type="submit" name="add-to-cart" value="' . (int) $product->get_id() . '" class="shelfgrid-buy-now button alt" data-shelfgrid-buy-now>' . esc_html( $s['buy_now_text'] ?: __( 'Buy it now', 'shelfgrid' ) ) . '</button><input type="hidden" name="shelfgrid_buy_now" value="" data-shelfgrid-buy-flag>';
			// After the add-to-cart button and the wishlist heart beside it, if any.
			$html   = preg_replace( '#(<button[^>]*single_add_to_cart_button[^>]*>.*?</button>(?:<button[^>]*shelfgrid-qv-wish[^>]*>.*?</button>)?)#s', '$1' . str_replace( [ '\\', '$' ], [ '\\\\', '\\$' ], $button ), $html, 1 );
		}
		if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			wp_enqueue_script( 'shelfgrid-qv-cart', SHELFGRID_QV_URL . 'assets/js/qv-cart.js', [], (string) filemtime( SHELFGRID_QV_PATH . 'assets/js/qv-cart.js' ), [ 'in_footer' => true, 'strategy' => 'defer' ] );
		}
		return $html;
	}

	protected function render_qv( \WC_Product $product, array $s ) {
		$previous           = $GLOBALS['product'] ?? null;
		$GLOBALS['product'] = $product; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce's global product.
		ob_start();
		if ( $product->is_type( 'variable' ) && class_exists( Swatches::class ) ) {
			Swatches::render_with( $s, 'woocommerce_template_single_add_to_cart' );
		} else {
			woocommerce_template_single_add_to_cart();
		}
		$html               = ob_get_clean();
		$GLOBALS['product'] = $previous; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce's global product.
		$html               = self::extras( $html, $product, $s );
		if ( $product->is_type( 'variable' ) && ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			wp_enqueue_script( 'wc-add-to-cart-variation' );
		}
		return '<div class="shelfgrid-qv-cart__form">' . $html . '</div>';
	}
}

/* ========================================================================
 * Meta.
 * ===================================================================== */

class QV_Meta_Block extends QV_Block {

	public function get_name() {
		return 'qv-meta';
	}

	public function get_title() {
		return 'QV Meta (SKU, Categories, Tags)';
	}

	public function get_icon() {
		return 'tag';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_meta', [ 'label' => 'Meta' ] );
		foreach ( [ 'sku' => [ 'SKU', 'SKU:' ], 'cats' => [ 'Categories', 'Category:' ], 'tags' => [ 'Tags', 'Tags:' ] ] as $key => [ $label, $text ] ) {
			$this->add_control( 'show_' . $key, [
				'label'     => $label,
				'type'      => Controls::SWITCHER,
				'default'   => 'tags' === $key ? '' : 'yes',
				'separator' => 'sku' === $key ? '' : 'before',
			] );
			$this->add_control( 'label_' . $key, [
				'label'     => $label . ' Label',
				'type'      => Controls::TEXT,
				'default'   => $text,
				'condition' => [ 'show_' . $key => 'yes' ],
			] );
		}
		$this->add_control( 'layout', [
			'label'        => 'Layout',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'stacked',
			'options'      => [ 'stacked' => 'One per line', 'inline' => 'In a row' ],
			'separator'    => 'before',
			'prefix_class' => 'shelfgrid-qv-meta--',
		] );
		$this->end_controls_section();

		$list = '{{WRAPPER}} .shelfgrid-qv-meta__list';
		$this->add_general_section( 16, true, function () use ( $list ) {
			$this->add_px( 'row_gap', 'Row Gap', [ $list => 'gap: {{SIZE}}{{UNIT}};' ], 4, 30 );
			$this->add_px( 'col_gap', 'Column Gap', [ '{{WRAPPER}}.shelfgrid-qv-meta--inline .shelfgrid-qv-meta__list' => 'column-gap: {{SIZE}}{{UNIT}};' ], 20, 60, [ 'condition' => [ 'layout' => 'inline' ] ] );
		} );

		$this->start_controls_section( 'section_meta_style', [ 'label' => 'Meta', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'meta_typography', 'selector' => $list, 'fields_options' => self::typo( 14 ) ] );
		$this->add_color( 'label_color', 'Label Color', [ '{{WRAPPER}} .shelfgrid-qv-meta__label' => 'color: {{VALUE}};' ], '#6b7280' );
		$this->add_color( 'value_color', 'Value Color', [ '{{WRAPPER}} .shelfgrid-qv-meta__value, {{WRAPPER}} .shelfgrid-qv-meta__value a' => 'color: {{VALUE}};' ], '#111' );
		$this->end_controls_section();

		$this->start_controls_section( 'section_divider_style', [ 'label' => 'Divider', 'tab' => Controls::TAB_STYLE ] );
		$this->add_color( 'divider', 'Divider Above', [ $list => 'border-top: 1px solid {{VALUE}};' ], '#e5e7eb' );
		$this->add_px( 'list_space', 'Space Below the Divider', [ $list => 'padding: {{SIZE}}{{UNIT}} 0 0;' ], 14, 40 );
		$this->end_controls_section();
	}

	protected function render_qv( \WC_Product $product, array $s ) {
		$rows = [];
		if ( 'yes' === $s['show_sku'] && wc_product_sku_enabled() && $product->get_sku() ) {
			$rows[] = [ $s['label_sku'], esc_html( $product->get_sku() ) ];
		}
		if ( 'yes' === $s['show_cats'] ) {
			$list = get_the_term_list( $product->get_id(), 'product_cat', '', ', ' );
			if ( $list && ! is_wp_error( $list ) ) {
				$rows[] = [ $s['label_cats'], $list ];
			}
		}
		if ( 'yes' === $s['show_tags'] ) {
			$list = get_the_term_list( $product->get_id(), 'product_tag', '', ', ' );
			if ( $list && ! is_wp_error( $list ) ) {
				$rows[] = [ $s['label_tags'], $list ];
			}
		}
		if ( ! $rows ) {
			return '';
		}
		$html = '<ul class="shelfgrid-qv-meta__list shelfgrid-d-flex">';
		foreach ( $rows as [ $label, $value ] ) {
			$html .= '<li><span class="shelfgrid-qv-meta__label">' . esc_html( $label ) . '</span> <span class="shelfgrid-qv-meta__value">' . wp_kses_post( $value ) . '</span></li>';
		}
		return $html . '</ul>';
	}
}

/* ========================================================================
 * Link to the product page.
 * ===================================================================== */

class QV_Link_Block extends QV_Block {

	public function get_name() {
		return 'qv-link';
	}

	public function get_title() {
		return 'QV View Details Link';
	}

	public function get_icon() {
		return 'external';
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_link', [ 'label' => 'Link' ] );
		$this->add_control( 'text', [
			'label'   => 'Text',
			'type'    => Controls::TEXT,
			'default' => 'View full details',
		] );
		$this->add_control( 'style', [
			'label'        => 'Style',
			'type'         => Controls::SELECT,
			'inline'       => true,
			'default'      => 'link',
			'options'      => [ 'link' => 'Text link', 'outline' => 'Outline button', 'solid' => 'Solid button' ],
			'prefix_class' => 'shelfgrid-qv-link--',
		] );
		$this->add_control( 'arrow', [
			'label'   => 'Arrow',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'align', [
			'label'     => 'Alignment',
			'type'      => Controls::CHOOSE,
			'inline'    => true,
			'default'   => 'left',
			'options'   => [
				'left'    => [ 'title' => 'Left', 'icon' => 'align-left' ],
				'center'  => [ 'title' => 'Center', 'icon' => 'align-center' ],
				'right'   => [ 'title' => 'Right', 'icon' => 'align-right' ],
				'justify' => [ 'title' => 'Full width', 'icon' => 'align-justify' ],
			],
			'prefix_class' => 'shelfgrid-qv-link--align-',
		] );
		$this->end_controls_section();

		$a = '{{WRAPPER}} .shelfgrid-qv-link__a';
		$this->add_general_section( 0, true );

		$this->start_controls_section( 'section_link_style', [ 'label' => 'Link', 'tab' => Controls::TAB_STYLE ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [ 'name' => 'link_typography', 'selector' => $a, 'fields_options' => self::typo( 15, 600 ) ] );
		$this->start_controls_tabs( 'link_tabs' );
		$this->start_controls_tab( 'link_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'link_color', 'Color', [ $a => 'color: {{VALUE}};' ], '#111', [ 'condition' => [ 'style!' => 'solid' ] ] );
		$this->add_color( 'solid_color', 'Color', [ $a => 'color: {{VALUE}};' ], '#fff', [ 'condition' => [ 'style' => 'solid' ] ] );
		$this->add_px( 'link_gap', 'Text / Arrow Gap', [ $a => 'gap: {{SIZE}}{{UNIT}};' ], 8, 30 );
		$this->end_controls_tab();
		$this->start_controls_tab( 'link_hover', [ 'label' => 'Hover' ] );
		$this->add_color( 'link_hover_color', 'Color', [ $a . ':hover' => 'color: {{VALUE}};' ] );
		$this->add_px( 'link_gap_hover', 'Text / Arrow Gap', [ $a . ':hover' => 'gap: {{SIZE}}{{UNIT}};' ], 12, 30 );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_px( 'icon_size', 'Arrow Size', [ '{{WRAPPER}} .shelfgrid-qv-link__a svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 16, 40, [ 'condition' => [ 'arrow' => 'yes' ], 'separator' => 'before' ] );
		$this->add_px( 'underline_offset', 'Underline Offset', [ '{{WRAPPER}}.shelfgrid-qv-link--link .shelfgrid-qv-link__a' => 'text-decoration: underline; text-underline-offset: {{SIZE}}{{UNIT}};' ], 4, 12, [ 'condition' => [ 'style' => 'link' ] ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_button_style', [ 'label' => 'Button', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'style!' => 'link' ] ] );
		$this->add_px( 'btn_height', 'Height', [ $a => 'min-height: {{SIZE}}{{UNIT}};' ], 46, 80, [ 'condition' => [ 'style!' => 'link' ] ] );
		$this->add_px( 'btn_pad', 'Side Padding', [ $a => 'padding: 0 {{SIZE}}{{UNIT}};' ], 22, 60, [ 'condition' => [ 'style!' => 'link' ] ] );
		$this->add_px( 'btn_radius', 'Radius', [ $a => 'border-radius: {{SIZE}}{{UNIT}};' ], 8, 40, [ 'condition' => [ 'style!' => 'link' ] ] );
		$this->add_color( 'btn_line', 'Border', [ $a => 'border: 1px solid {{VALUE}};' ], '#111', [ 'condition' => [ 'style!' => 'link' ] ] );
		$this->add_color( 'solid_bg', 'Background', [ $a => 'background-color: {{VALUE}};' ], '#111', [ 'condition' => [ 'style' => 'solid' ] ] );
		$this->add_color( 'link_bg', 'Background + Border', [ $a => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ], '', [ 'condition' => [ 'style!' => 'link' ], 'description' => 'One colour for both (overrides the two above).' ] );
		$this->end_controls_section();
	}

	protected function render_qv( \WC_Product $product, array $s ) {
		if ( '' === $s['text'] ) {
			return '';
		}
		return '<a class="shelfgrid-qv-link__a shelfgrid-d-inline-flex" href="' . esc_url( $product->get_permalink() ) . '">' . esc_html( $s['text'] )
			. ( 'yes' === $s['arrow'] ? '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>' : '' )
			. '</a>';
	}
}

require_once __DIR__ . '/details.php';
require_once __DIR__ . '/sticky-bar.php';
require_once __DIR__ . '/extras.php';

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		foreach ( [ QV_Details_Block::class, QV_Sticky_Bar_Block::class, QV_Actions_Block::class, QV_Delivery_Block::class, QV_Share_Block::class, QV_Payments_Block::class, QV_Nav_Block::class, QV_Gallery_Block::class, QV_Title_Block::class, QV_Rating_Block::class, QV_Price_Block::class, QV_Excerpt_Block::class, QV_Stock_Block::class, QV_Add_To_Cart_Block::class, QV_Meta_Block::class, QV_Link_Block::class ] as $class ) {
			$plugin->register_block( new $class() );
		}
	}
);
