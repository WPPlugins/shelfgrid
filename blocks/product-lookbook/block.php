<?php
/**
 * Product Lookbook block: a photo-first collection. The photos do the selling: they fill the
 * tiles, text is a one-line caption (name, price) under each, and each product shows several of
 * its photos. Moving across a photo flips through them, and a row of thumbnails under it shows
 * how many there are and picks one (hover, focus or tap: assets/js/hover-gallery.js). Shopping
 * comes from list research: at least three images per product, no hiding of the price, and
 * a "+" quick add on the photo (always visible) beside the heart and quick view.
 *
 * Three layouts:
 *  - Mosaic: an editorial grid in a repeating rhythm. Every five tiles one is big (2 × 2),
 *    alternating left and right, the rest 4:5.
 *  - Masonry: columns in which each photo keeps its own proportions.
 *  - Filmstrip: tall photos in a horizontal row that scrolls and snaps.
 * An optional story tile (title, text, link, colour or image) sits among the products like a
 * magazine spread. Built on the Product_Card_Kit and Product_Gallery traits.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Lookbook_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Product_Gallery;
	use \SHELFGRID\Part_Style_Controls;

	const STYLE = 'shelfgrid-product-lookbook';

	/** Font family every part's Typography defaults to (the names and story title use SERIF). */
	const PART_FONT = 'Inter Tight';

	/** Editorial serif of the product names and the story title. */
	const SERIF = 'Instrument Serif';

	/** Tile root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-lb';

	/** Text, accent (sale), muted text (old price) and photo ground of the default look. */
	const INK    = '#171512';
	const ACCENT = '#9a3412';
	const MUTED  = '#78716c';
	const MEDIA  = '#eeebe6';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-lookbook/product-lookbook.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-lookbook';
	}

	public function get_title() {
		return 'Product Lookbook (ShelfGrid)';
	}

	public function get_icon() {
		return 'format-gallery';
	}

	public function get_keywords() {
		return [ 'product', 'lookbook', 'photo', 'gallery', 'mosaic', 'masonry', 'editorial', 'filmstrip', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		// No Heading section: put a Heading block next to it.
		// Products popover (the query + the category filter switch), then Image Size below it.
		$this->register_query_controls(
			9,
			'latest',
			function () {
				$this->add_query_filter_controls();
			},
			function () {
				$this->add_control( 'image_size', [
					'label'     => 'Image Size',
					'type'      => Controls::SELECT,
					'inline'    => true,
					'default'   => 'large',
					'options'   => [ 'woocommerce_single' => 'Shop single', 'medium_large' => 'Medium large', 'large' => 'Large', 'full' => 'Full' ],
					'separator' => 'before',
				] );
			}
		);

		$this->register_kit_card_controls(
			[ 'show_badges', 'show_wishlist', 'show_quickview', 'show_cart' ],
			[],
			function () {
				$this->add_control( 'gallery_max', [
					'label'       => 'Photos per Product',
					'type'        => Controls::NUMBER,
					'inline'      => true,
					'default'     => 4,
					'min'         => 2,
					'max'         => 8,
					'separator'   => 'before',
					'description' => 'The main photo, then gallery photos, each with a thumbnail.',
				] );
			}
		);

		$this->start_controls_section( 'section_story', [ 'label' => 'Story Tile' ] );
		$this->add_control( 'story', [
			'label'   => 'Show Story Tile',
			'type'    => Controls::SWITCHER,
			'default' => 'yes',
		] );
		$story = [
			'story_eyebrow'   => [ 'Small Line', Controls::TEXT, 'Autumn edit' ],
			'story_title'     => [ 'Title', Controls::TEXT, 'Layers for the long weekend' ],
			'story_text'      => [ 'Text', Controls::TEXTAREA, 'Soft cotton, easy fits and colours that go with everything.' ],
			'story_link_text' => [ 'Link Text', Controls::TEXT, 'Shop the edit' ],
		];
		foreach ( $story as $id => list( $label, $type, $default ) ) {
			$this->add_control( $id, [
				'label'     => $label,
				'type'      => $type,
				'default'   => $default,
				'condition' => [ 'story' => 'yes' ],
			] );
		}
		$this->add_control( 'story_link', [
			'label'       => 'Link',
			'type'        => Controls::URL,
			'placeholder' => 'Shop page when empty',
			'condition'   => [ 'story' => 'yes' ],
		] );
		$this->add_control( 'story_image', [
			'label'       => 'Background Image',
			'type'        => Controls::MEDIA,
			'description' => 'Optional. A dark scrim keeps the text readable.',
			'condition'   => [ 'story' => 'yes' ],
		] );
		$this->add_control( 'story_position', [
			'label'       => 'Position',
			'type'        => Controls::NUMBER,
			'inline'      => true,
			'default'     => 3,
			'min'         => 1,
			'max'         => 20,
			'description' => 'Which tile it is (1 = first).',
			'condition'   => [ 'story' => 'yes' ],
		] );
		$this->end_controls_section();

		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, tile width of the filmstrip).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_general_style_controls();
		$this->end_controls_section();

		// One section per tile part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		$this->register_kit_paging_style_controls();

		// Not offered on this block: the default quick view template and two-line titles (Title >
		// Line Clamp). Hidden rather than removed, so their defaults still write the CSS.
		foreach ( [ 'quickview_template', 'title_lines' ] as $id ) {
			$this->controls[ $id ]['type'] = Controls::HIDDEN;
			unset( $this->controls[ $id ]['condition'] );
		}
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by part. Every size, colour and spacing of the lookbook is a control default
	 * here; product-lookbook.css keeps behaviour and structure only. Tile selectors start with
	 * {{WRAPPER}} .shelfgrid-lb, so they outrank the shared card kit (assets/card-kit.css). Phones
	 * use the compact tile values (mobile defaults), which the stylesheet used to apply to tiles
	 * narrower than 240px.
	 * ------------------------------------------------------------------ */

	/** Layout, columns, gap and the filmstrip's tile width. */
	protected function add_general_style_controls() {
		$this->add_control( 'lb_layout', [
			'label'       => 'Layout',
			'type'        => Controls::SELECT,
			'default'     => 'mosaic',
			'options'     => [ 'mosaic' => 'Mosaic (editorial)', 'masonry' => 'Masonry (photo shapes)', 'filmstrip' => 'Filmstrip (scroll)' ],
			'description' => 'Mosaic looks best with 9 products and the story tile (two full rhythms of five tiles).',
		] );
		$this->add_responsive_control( 'lb_cols', [
			'label'          => 'Columns',
			'type'           => Controls::NUMBER,
			'inline'         => true,
			'default'        => 4,
			'tablet_default' => 2,
			'mobile_default' => 2,
			'min'            => 2,
			'max'            => 5,
			'condition'      => [ 'lb_layout!' => 'filmstrip' ],
			'selectors'      => [
				'{{WRAPPER}} .shelfgrid-lb-mosaic'  => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));',
				'{{WRAPPER}} .shelfgrid-lb-masonry' => 'columns: {{VALUE}};',
			],
		] );
		$this->add_responsive_control( 'lb_gap', [
			'label'          => 'Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'        => self::px( 14 ),
			'mobile_default' => self::px( 8 ),
			'selectors'      => [
				'{{WRAPPER}} .shelfgrid-lb-mosaic, {{WRAPPER}} .shelfgrid-lb-film' => 'gap: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .shelfgrid-lb-masonry'                                => 'column-gap: {{SIZE}}{{UNIT}};',
				// Masonry rows: the gap plus room for the caption's descenders.
				'{{WRAPPER}} .shelfgrid-lb-masonry > *'                            => 'margin-bottom: calc({{SIZE}}{{UNIT}} + 6px);',
			],
		] );
		$this->add_responsive_control( 'film_width', [
			'label'          => 'Photo Width',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px', 'vw' ],
			'range'          => [ 'px' => [ 'min' => 160, 'max' => 520 ], 'vw' => [ 'min' => 20, 'max' => 95 ] ],
			'default'        => self::px( 340 ),
			'tablet_default' => self::px( 240 ),
			'mobile_default' => [ 'size' => 72, 'unit' => 'vw' ],
			'condition'      => [ 'lb_layout' => 'filmstrip' ],
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-lb-film > *' => 'flex: 0 0 {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'film_space', [
			'label'       => 'Scrollbar Space',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'     => self::px( 14 ),
			'description' => 'Room for the scrollbar under the filmstrip.',
			'condition'   => [ 'lb_layout' => 'filmstrip' ],
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-lb-film' => 'padding-bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'film_bar', [
			'label'     => 'Scrollbar Colour',
			'type'      => Controls::COLOR,
			'default'   => 'color-mix(in srgb, ' . self::INK . ' 35%, transparent)',
			'condition' => [ 'lb_layout' => 'filmstrip' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-lb-film' => 'scrollbar-color: {{VALUE}} transparent;' ],
		] );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Image ----------------------------------------------------------- */
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'vh' ],
			'range'       => [ 'px' => [ 'min' => 80, 'max' => 800 ], 'vh' => [ 'min' => 10, 'max' => 90 ] ],
			'description' => 'Empty keeps the photo ratio. Not for the mosaic\'s big tiles, which fill two rows.',
			'selectors'   => [ $c . ':not(.is-big) .shelfgrid-kc__media' => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$ratios = [ '1/1' => '1:1', '4/5' => '4:5', '3/4' => '3:4', '2/3' => '2:3', '4/3' => '4:3' ];
		$this->add_control( 'image_ratio', [
			'label'       => 'Ratio',
			'type'        => Controls::SELECT,
			'inline'      => true,
			'default'     => '4/5',
			'options'     => $ratios,
			'description' => 'Mosaic tiles; masonry photos keep their own shape.',
			'condition'   => [ 'lb_layout!' => 'filmstrip' ],
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-lb-wrap:not(.shelfgrid-lb-film) > :not(.is-big) .shelfgrid-kc__media' => 'aspect-ratio: {{VALUE}};' ],
		] );
		$this->add_control( 'film_ratio', [
			'label'     => 'Ratio',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => '3/4',
			'options'   => $ratios,
			'condition' => [ 'lb_layout' => 'filmstrip' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-lb-film .shelfgrid-kc__media' => 'aspect-ratio: {{VALUE}};' ],
		] );
		$this->add_control( 'image_fit', [
			'label'     => 'Object Fit',
			'type'      => Controls::SELECT,
			'inline'    => true,
			'default'   => 'cover',
			'options'   => [ 'cover' => 'Cover (fill the tile)', 'contain' => 'Contain (whole photo)' ],
			'selectors' => [ '{{WRAPPER}} .shelfgrid-kc__media img' => 'object-fit: {{VALUE}};' ],
		] );
		$this->add_control( 'image_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::MEDIA,
			'selectors' => [ $c . ' .shelfgrid-kc__media' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'image_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__media' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_zoom', [
			'label'       => 'Hover Zoom',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 1.3, 'step' => 0.005 ] ],
			'default'     => [ 'size' => 1.035, 'unit' => 'px' ],
			'description' => 'Mouse and trackpad only.',
			'selectors'   => [ '@media (hover: hover) ' . $c . ':hover .shelfgrid-kc__media img' => 'transform: scale({{SIZE}});' ],
		] );
		$this->end_controls_section();

		/* Thumbnails ------------------------------------------------------ */
		$this->start_controls_section( 'section_thumbs_style', [ 'label' => 'Thumbnails', 'tab' => Controls::TAB_STYLE ] );
		$thumbs = $c . ' .shelfgrid-lb__thumbs';
		$thumb  = $c . ' .shelfgrid-lb__thumb';
		$this->add_responsive_control( 'thumb_size', [
			'label'          => 'Size',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 16, 'max' => 80 ] ],
			'default'        => self::px( 40 ),
			'mobile_default' => self::px( 30 ),
			'selectors'      => [
				$thumb  => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				// The row keeps its height for one-photo products, so tiles in a row line up.
				$thumbs => 'min-height: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_responsive_control( 'thumbs_gap', [
			'label'          => 'Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'        => self::px( 6 ),
			'mobile_default' => self::px( 4 ),
			'selectors'      => [ $thumbs => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'thumbs_space', [
			'label'      => 'Space Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $thumbs => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'thumb_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ], '%' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => self::px( 4 ),
			'selectors'  => [ $thumb => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'thumb_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::MEDIA,
			'selectors' => [ $thumb . ', ' . $thumb . ':hover, ' . $thumb . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'thumb_opacity', [
			'label'       => 'Opacity',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ] ],
			'default'     => [ 'size' => 0.55, 'unit' => 'px' ],
			'description' => 'The shown photo and the hovered one are at full strength.',
			'selectors'   => [ $thumb => 'opacity: {{SIZE}};' ],
		] );
		$this->add_control( 'thumb_ring', [
			'label'     => 'Shown Photo Ring',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $thumb . '.is-active' => 'box-shadow: inset 0 0 0 1.5px {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Badges ---------------------------------------------------------- */
		$this->start_controls_section( 'section_badges_style', [ 'label' => 'Badges', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_badges' => 'yes' ] ] );
		$badge = $c . ' .shelfgrid-kc__badge';
		$this->add_control( 'badges_offset', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__badges' => 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_part_typography( 'badge_typo', $badge, [
			'font_size'      => [ 'default' => self::px( 10 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'line_height'    => [ 'default' => [ 'size' => 1.4, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.06, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->add_control( 'badge_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $badge => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_sale_color', [
			'label'     => 'Sale Text',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $c . ' .shelfgrid-kc__badge--sale' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $badge => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 4, 8, 4, 8 ),
			'separator'  => 'before',
			'selectors'  => [ $badge => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'badge_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 3 ),
			'selectors'  => [ $badge => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Icons (heart, quick view) --------------------------------------- */
		$this->start_controls_section( 'section_icons_style', [
			'label'      => 'Icons',
			'tab'        => Controls::TAB_STYLE,
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'show_wishlist', 'operator' => '===', 'value' => 'yes' ],
					[ 'name' => 'show_quickview', 'operator' => '===', 'value' => 'yes' ],
				],
			],
		] );
		$stack = $c . ' .shelfgrid-lb__icons';
		$icon  = $stack . ' .shelfgrid-kc__icon';
		$this->add_responsive_control( 'icons_offset', [
			'label'          => 'Offset',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'        => self::px( 10 ),
			'mobile_default' => self::px( 8 ),
			'selectors'      => [ $stack => 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icons_gap', [
			'label'      => 'Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 8 ),
			'selectors'  => [ $stack => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'icon_size', [
			'label'          => 'Size',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 24, 'max' => 56 ] ],
			'default'        => self::px( 36 ),
			'mobile_default' => self::px( 32 ),
			'selectors'      => [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_glyph_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 28 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ $icon . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'icon_shadow', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'soft',
			'options'              => [ 'soft' => 'Soft', 'none' => 'None' ],
			'selectors_dictionary' => [ 'soft' => '0 2px 10px rgba(0, 0, 0, .08)', 'none' => 'none' ],
			'selectors'            => [ $icon => 'box-shadow: {{VALUE}};' ],
		] );
		$this->start_controls_tabs( 'icon_style_tabs' );
		$this->start_controls_tab( 'icon_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'icon_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $icon . ', ' . $icon . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $icon . ', ' . $icon . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'icon_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'icon_color_hover', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $icon . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $icon . ':hover' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control( 'icon_wish_active', [
			'label'     => 'Wishlisted Heart',
			'type'      => Controls::COLOR,
			'default'   => '#e5484d',
			'separator' => 'before',
			'condition' => [ 'show_wishlist' => 'yes' ],
			'selectors' => [ $stack . ' .shelfgrid-kc__wish.is-active' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* Quick add "+" on the photo -------------------------------------- */
		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Add to Cart', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes' ] ] );
		$btn = $c . ' .shelfgrid-kc__cart--round';
		$this->add_control( 'cart_offset', [
			'label'      => 'Offset',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => self::px( 10 ),
			'selectors'  => [ $btn => 'right: {{SIZE}}{{UNIT}}; bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'cart_size', [
			'label'          => 'Size',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 24, 'max' => 64 ] ],
			'default'        => self::px( 40 ),
			'mobile_default' => self::px( 36 ),
			'selectors'      => [ $btn => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_icon_size', [
			'label'      => 'Icon Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 32 ] ],
			'default'    => self::px( 18 ),
			'selectors'  => [ $btn . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'cart_shadow', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'soft',
			'options'              => [ 'soft' => 'Soft', 'none' => 'None' ],
			'selectors_dictionary' => [ 'soft' => '0 4px 14px rgba(0, 0, 0, .12)', 'none' => 'none' ],
			'selectors'            => [ $btn . ', ' . $btn . ':focus' => 'box-shadow: {{VALUE}};' ],
		] );
		$this->start_controls_tabs( 'cart_style_tabs' );
		$this->start_controls_tab( 'cart_style_normal', [ 'label' => 'Normal' ] );
		$this->add_control( 'cart_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $btn . ', ' . $btn . ':focus' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $btn . ', ' . $btn . ':focus' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_hover', [ 'label' => 'Hover' ] );
		$this->add_control( 'cart_color_hover', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $btn . ':hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_bg_hover', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $btn . ':hover' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_added', [ 'label' => 'Added' ] );
		$this->add_control( 'cart_added_color', [
			'label'     => 'Icon',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $btn . '.added' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'cart_added_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#15803d',
			'selectors' => [ $btn . '.added' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* Caption (title + price) ----------------------------------------- */
		$this->start_controls_section( 'section_caption_style', [ 'label' => 'Caption', 'tab' => Controls::TAB_STYLE ] );
		$cap = $c . ' .shelfgrid-lb__caption';
		$this->add_responsive_control( 'caption_stack', [
			'label'          => 'Price Under Title',
			'type'           => Controls::SWITCHER,
			'default'        => '',
			'mobile_default' => 'yes',
			'description'    => 'Off: name and price on one line.',
			'selectors'      => [ $cap => 'flex-direction: column;' ],
		] );
		$this->add_responsive_control( 'caption_gap', [
			'label'          => 'Gap',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'        => self::px( 12 ),
			'mobile_default' => self::px( 0 ),
			'selectors'      => [ $cap => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'caption_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => self::dims( 8, 2, 2, 2 ),
			'selectors'  => [ $cap => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'title_typo', $c . ' .shelfgrid-kc__title', [
			'font_family' => [ 'default' => self::SERIF ],
			'font_size'   => [ 'default' => self::px( 14 ), 'mobile_default' => self::px( 13 ) ],
			'font_weight' => [ 'default' => '500' ],
			'line_height' => [ 'default' => [ 'size' => 1.35, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'title_big_size', [
			'label'       => 'Size on Big Tiles',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 10, 'max' => 40 ] ],
			'default'     => self::px( 16 ),
			'description' => 'The mosaic\'s 2 × 2 tiles.',
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-lb-mosaic > .is-big .shelfgrid-kc__title' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'title_clamp', [
			'label'       => 'Line Clamp',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 6, 'step' => 1 ] ],
			'default'     => [ 'size' => 2, 'unit' => 'px' ],
			'description' => 'Longer titles are cut after this many lines with "…".',
			'selectors'   => [ $c . ' .shelfgrid-kc__title a' => '-webkit-line-clamp: {{SIZE}}; line-clamp: {{SIZE}};' ],
		] );
		$this->add_hover_colors( 'title', $c . ' .shelfgrid-kc__title a', $c . ' .shelfgrid-kc__title a:hover', self::INK, self::INK );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$this->add_part_typography( 'price_typo', $c . ' .shelfgrid-kc__price', [
			'font_size'   => [ 'default' => self::px( 14 ), 'mobile_default' => self::px( 13 ) ],
			'font_weight' => [ 'default' => '500' ],
			'line_height' => [ 'default' => [ 'size' => 1.3, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'price_color', [
			'label'     => 'Price',
			'type'      => Controls::COLOR,
			'default'   => self::INK,
			'selectors' => [ $c . ' .shelfgrid-kc__price' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_sale_color', [
			'label'     => 'Sale Price',
			'type'      => Controls::COLOR,
			'default'   => self::ACCENT,
			'selectors' => [ $c . ' .shelfgrid-kc__price ins' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_color', [
			'label'     => 'Old Price',
			'type'      => Controls::COLOR,
			'default'   => self::MUTED,
			'selectors' => [ $c . ' .shelfgrid-kc__price del' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'price_old_size', [
			'label'      => 'Old Price Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 30 ] ],
			'default'    => self::px( 13 ),
			'separator'  => 'before',
			'selectors'  => [ $c . ' .shelfgrid-kc__price del' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'price_old_space', [
			'label'      => 'Old Price Gap',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $c . ' .shelfgrid-kc__price del' => 'margin-right: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* Story tile ------------------------------------------------------ */
		$this->start_controls_section( 'section_story_style', [ 'label' => 'Story Tile', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'story' => 'yes' ] ] );
		$story = '{{WRAPPER}} .shelfgrid-lb-story';
		$body  = $story . ' .shelfgrid-lb-story__body';
		$this->add_control( 'story_bg', [
			'label'     => 'Background Colour',
			'type'      => Controls::COLOR,
			'default'   => '#23201c',
			'selectors' => [ $story => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'story_color', [
			'label'     => 'Text',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $story => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'story_scrim', [
			'label'       => 'Scrim',
			'type'        => Controls::COLOR,
			'default'     => 'rgba(0, 0, 0, .7)',
			'description' => 'Darkens the bottom of a background image.',
			'selectors'   => [ $story . '.has-image::before' => 'background: linear-gradient(to top, {{VALUE}}, rgba(0, 0, 0, .15) 70%);' ],
		] );
		$this->add_control( 'story_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $story => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'story_min_height', [
			'label'      => 'Min Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 120, 'max' => 600 ] ],
			'default'    => self::px( 280 ),
			'selectors'  => [ $story => 'min-height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'story_masonry_height', [
			'label'      => 'Min Height in Masonry',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 120, 'max' => 600 ] ],
			'default'    => self::px( 340 ),
			'condition'  => [ 'lb_layout' => 'masonry' ],
			'selectors'  => [ '{{WRAPPER}} .shelfgrid-lb-masonry > .shelfgrid-lb-story' => 'min-height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'story_padding', [
			'label'          => 'Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px', 'em' ],
			'default'        => self::dims( 32, 32, 32, 32 ),
			'tablet_default' => self::dims( 22, 22, 22, 22 ),
			'mobile_default' => self::dims( 14, 14, 14, 14 ),
			'separator'      => 'before',
			'selectors'      => [ $body => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'story_gap', [
			'label'          => 'Space Between Lines',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'        => self::px( 10 ),
			'mobile_default' => self::px( 8 ),
			'selectors'      => [ $body => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'story_eyebrow_heading', [ 'label' => 'Small Line', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_part_typography( 'story_eyebrow_typo', $story . ' .shelfgrid-lb-story__eyebrow', [
			'font_size'      => [ 'default' => self::px( 11 ) ],
			'font_weight'    => [ 'default' => '600' ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.14, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->add_control( 'story_eyebrow_opacity', [
			'label'     => 'Opacity',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ] ],
			'default'   => [ 'size' => 0.75, 'unit' => 'px' ],
			'selectors' => [ $story . ' .shelfgrid-lb-story__eyebrow' => 'opacity: {{SIZE}};' ],
		] );

		$this->add_control( 'story_title_heading', [ 'label' => 'Title', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_part_typography( 'story_title_typo', $story . ' .shelfgrid-lb-story__title', [
			'font_family'    => [ 'default' => self::SERIF ],
			'font_size'      => [ 'default' => self::px( 36 ), 'tablet_default' => self::px( 26 ), 'mobile_default' => self::px( 24 ) ],
			'font_weight'    => [ 'default' => '400' ],
			'line_height'    => [ 'default' => [ 'size' => 1.05, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => -0.01, 'unit' => 'em' ] ],
		] );
		$this->add_responsive_control( 'story_big_size', [
			'label'          => 'Size on a Big Tile',
			'type'           => Controls::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 12, 'max' => 80 ] ],
			'default'        => self::px( 50 ),
			'tablet_default' => self::px( 32 ),
			'mobile_default' => self::px( 32 ),
			'description'    => 'When the mosaic makes the story a 2 × 2 tile.',
			'selectors'      => [ '{{WRAPPER}} .shelfgrid-lb-mosaic > .shelfgrid-lb-story.is-big .shelfgrid-lb-story__title' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'story_text_heading', [ 'label' => 'Text', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_part_typography( 'story_text_typo', $story . ' .shelfgrid-lb-story__text', [
			'font_size'   => [ 'default' => self::px( 14 ), 'mobile_default' => self::px( 13 ) ],
			'line_height' => [ 'default' => [ 'size' => 1.55, 'unit' => 'em' ] ],
		] );
		$this->add_control( 'story_text_opacity', [
			'label'     => 'Opacity',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ] ],
			'default'   => [ 'size' => 0.85, 'unit' => 'px' ],
			'selectors' => [ $story . ' .shelfgrid-lb-story__text' => 'opacity: {{SIZE}};' ],
		] );

		$this->add_control( 'story_link_heading', [ 'label' => 'Link', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$link = $story . ' .shelfgrid-lb-story__link';
		$this->add_part_typography( 'story_link_typo', $link, [
			'font_size'   => [ 'default' => self::px( 13 ), 'mobile_default' => self::px( 12 ) ],
			'font_weight' => [ 'default' => '600' ],
		] );
		$this->add_hover_colors( 'story_link', $link, $link . ':hover', self::INK, self::INK );
		$this->add_control( 'story_link_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $link => 'background: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'story_link_padding', [
			'label'          => 'Padding',
			'type'           => Controls::DIMENSIONS,
			'size_units'     => [ 'px', 'em' ],
			'default'        => self::dims( 10, 16, 10, 16 ),
			'mobile_default' => self::dims( 8, 12, 8, 12 ),
			'selectors'      => [ $link => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'story_link_radius', [
			'label'      => 'Radius',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 999 ] ],
			'default'    => self::px( 999 ),
			'selectors'  => [ $link => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'story_link_space', [
			'label'      => 'Space Above',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $link => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'story_link_gap', [
			'label'       => 'Arrow Gap',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 24 ] ],
			'default'     => self::px( 8 ),
			'description' => 'Widens by 4px on hover.',
			'selectors'   => [
				$link            => 'gap: {{SIZE}}{{UNIT}};',
				$link . ':hover' => 'gap: calc({{SIZE}}{{UNIT}} + 4px);',
			],
		] );
		$this->add_control( 'story_link_icon', [
			'label'      => 'Arrow Size',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 28 ] ],
			'default'    => self::px( 15 ),
			'selectors'  => [ $link . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	/** Tiles in the chosen layout, the story tile slotted in, the mosaic rhythm applied. */
	protected function kit_layout_html( array $cards, array $s ) {
		if ( 'yes' === $s['story'] ) {
			array_splice( $cards, max( 0, min( count( $cards ), (int) $s['story_position'] - 1 ) ), 0, [ $this->story_html( $s ) ] );
		}
		$layout = in_array( $s['lb_layout'], [ 'mosaic', 'masonry', 'filmstrip' ], true ) ? $s['lb_layout'] : 'mosaic';

		if ( 'mosaic' === $layout ) {
			// Rhythm of five: big tile first (left), then big tile third (right), and so on.
			foreach ( $cards as $i => $card ) {
				$slot = $i % 10;
				$size = 0 === $slot ? 'is-big' : ( 7 === $slot ? 'is-big is-big-r' : '' );
				if ( $size ) {
					$cards[ $i ] = preg_replace( '/^<div ([^>]*?)class="/', '<div $1class="' . $size . ' ', $card, 1 ); // Attributes may come before class.
				}
			}
		}
		if ( 'filmstrip' === $layout ) {
			return '<div class="shelfgrid-lb-wrap shelfgrid-lb-film" tabindex="0" role="region" aria-label="' . esc_attr__( 'Products', 'shelfgrid' ) . '">' . implode( '', $cards ) . '</div>';
		}
		return '<div class="shelfgrid-lb-wrap shelfgrid-lb-' . $layout . '">' . implode( '', $cards ) . '</div>';
	}

	/** @return string The story tile (escaped). */
	protected function story_html( array $s ) {
		$url   = ! empty( $s['story_link']['url'] ) ? $s['story_link'] : [ 'url' => wc_get_page_permalink( 'shop' ) ];
		$image = ! empty( $s['story_image']['id'] ) ? wp_get_attachment_image( (int) $s['story_image']['id'], 'large', false, [ 'class' => 'shelfgrid-lb-story__img', 'alt' => '', 'loading' => 'lazy' ] ) : '';
		$this->add_link_attributes( 'lb_story_link', $url );
		$this->add_render_attribute( 'lb_story_link', 'class', 'shelfgrid-lb-story__link shelfgrid-d-inline-flex' );

		return '<div class="shelfgrid-lb-story shelfgrid-d-flex' . ( $image ? ' has-image' : '' ) . '">'
			. $image
			. '<div class="shelfgrid-lb-story__body shelfgrid-d-flex">'
				. ( '' !== $s['story_eyebrow'] ? '<span class="shelfgrid-lb-story__eyebrow">' . esc_html( $s['story_eyebrow'] ) . '</span>' : '' )
				. ( '' !== $s['story_title'] ? '<h3 class="shelfgrid-lb-story__title">' . esc_html( $s['story_title'] ) . '</h3>' : '' )
				. ( '' !== $s['story_text'] ? '<p class="shelfgrid-lb-story__text">' . esc_html( $s['story_text'] ) . '</p>' : '' )
				. ( '' !== $s['story_link_text'] ? '<a ' . $this->get_render_attribute_string( 'lb_story_link' ) . '>' . esc_html( $s['story_link_text'] ) . self::KC_ARROW . '</a>' : '' )
			. '</div>'
			. '</div>';
	}

	/** @return string One photo tile (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$max    = max( 2, min( 8, (int) $s['gallery_max'] ) );
		$images = $this->hover_gallery_images( $product, $s['image_size'], $max );
		$thumbs = '';
		if ( $images ) {
			if ( ! \SHELFGRID_BC\Plugin::is_editor_preview() ) {
				wp_enqueue_script( 'shelfgrid-hover-gallery' );
			}
			$ids = array_values( array_unique( array_filter( array_merge( [ (int) $product->get_image_id() ], array_map( 'intval', $product->get_gallery_image_ids() ) ) ) ) );
			foreach ( array_slice( $ids, 0, count( $images ) ) as $n => $id ) {
				$thumbs .= sprintf(
					'<button type="button" class="shelfgrid-lb__thumb" data-shelfgrid-gallery-bar aria-label="%1$s">%2$s</button>',
					/* translators: 1: photo number, 2: number of photos, 3: product name. */
					esc_attr( sprintf( __( 'Photo %1$d of %2$d: %3$s', 'shelfgrid' ), $n + 1, count( $images ), $product->get_name() ) ),
					wp_get_attachment_image( $id, 'thumbnail', false, [ 'alt' => '', 'loading' => 'lazy' ] )
				);
			}
		}

		// Masonry: the photo keeps its own shape.
		$ratio = '';
		if ( 'masonry' === $s['lb_layout'] ) {
			$meta  = wp_get_attachment_metadata( (int) $product->get_image_id() );
			$ratio = ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ? ' style="aspect-ratio:' . (int) $meta['width'] . ' / ' . (int) $meta['height'] . '"' : '';
		}

		$open = preg_replace( '/^<div /', '<div data-shelfgrid-gallery-scope ', $this->kit_card_open( $product, 'shelfgrid-lb' ) );

		return $open
			. '<div class="shelfgrid-lb__box shelfgrid-d-flex"' . self::hover_gallery_attr( $images ) . '>'
				. '<div class="shelfgrid-lb__photo">'
					. '<a class="shelfgrid-kc__media" href="' . esc_url( $product->get_permalink() ) . '" tabindex="-1" aria-hidden="true" data-shelfgrid-gallery-link' . $ratio . '>'
						. $product->get_image( $s['image_size'], [ 'class' => 'shelfgrid-kc__img', 'data-shelfgrid-gallery-img' => '1' ] )
					. '</a>'
					. $this->kit_badges_html( $product, $s )
					. '<div class="shelfgrid-lb__icons shelfgrid-d-flex">' . $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s ) . '</div>'
					. $this->kit_cart_html( $product, $s, 'round' )
				. '</div>'
				// Always there (empty for one-photo products), so tiles in a row line up.
				. '<div class="shelfgrid-lb__thumbs shelfgrid-d-flex">' . $thumbs . '</div>'
			. '</div>'
			. '<div class="shelfgrid-lb__caption shelfgrid-d-flex">' . $this->kit_title_html( $product ) . $this->kit_price_html( $product ) . '</div>'
			. '</div>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Lookbook_Block() );
	}
);
