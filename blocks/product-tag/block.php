<?php
/**
 * Product Tag block: each product as a retail hang tag. A card-stock tag with a punched hole and
 * a string at the top, the photo, then a perforated tear line with notched edges, and the tag
 * itself: style number and category in typewriter type, the name in tall condensed caps, the
 * attributes on a line, a barcode drawn from the SKU (decorative) and a big price. Heart and
 * quick view sit on the photo; "Add to cart" closes the tag. Grid or carousel. Built on the
 * Product_Card_Kit trait.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID\Block_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Tag_Block extends Block_Base {

	use \SHELFGRID\Product_Query;
	use \SHELFGRID\Carousel_Layout;
	use \SHELFGRID\Product_Card_Kit;
	use \SHELFGRID\Part_Style_Controls;
	use \SHELFGRID\Kit_Box_Helpers;

	const STYLE = 'shelfgrid-product-tag';

	/** Font family every part's Typography defaults to (the typewriter parts use MONO). */
	const PART_FONT = 'Barlow Condensed';

	/** Typewriter face of the style number, attributes, badges and barcode caption. */
	const MONO = 'Space Mono';

	/** Card root, for selectors. */
	const C = '{{WRAPPER}} .shelfgrid-tag';

	/** Ink, accent (sale, hovers), muted text, card stock and photo ground of the default look. */
	const INK    = '#1f1b16';
	const ACCENT = '#c2410c';
	const MUTED  = '#6b6155';
	const CARD   = '#f4ead8';
	const MEDIA  = '#fffaf1';

	public function register_assets() {
		wp_register_style( self::STYLE, SHELFGRID_URL . 'blocks/product-tag/product-tag.css', [ 'shelfgrid-card-kit' ], SHELFGRID_VERSION );
	}

	public function get_style_handles() {
		return array_merge( parent::get_style_handles(), [ self::STYLE ] );
	}

	public function get_name() {
		return 'product-tag';
	}

	public function get_title() {
		return 'Product Tag (ShelfGrid)';
	}

	public function get_icon() {
		return 'tag';
	}

	public function get_keywords() {
		return [ 'product', 'card', 'tag', 'label', 'price tag', 'retail', 'barcode', 'woocommerce', 'shelfgrid' ];
	}

	protected function register_controls() {
		// No Heading section: put a Heading / Button block next to it.
		// Products popover (the query + the category filter switch), then Image Size below it.
		$this->register_query_controls(
			8,
			'latest',
			function () {
				$this->add_query_filter_controls();
			},
			function () {
				$this->add_kit_image_controls( '1/1', 'contain', [ 'size' ] );
			}
		);

		$this->register_kit_card_controls( [ 'show_specs', 'show_barcode', 'show_badges', 'show_category', 'show_wishlist', 'show_quickview', 'show_cart' ], [ 'show_specs' => 'Attributes Line', 'show_barcode' => 'Barcode (from SKU)' ] );
		$this->register_slider_controls();
		$this->register_kit_pagination_controls();

		// Style tab, first: General (layout, columns, gap, the hang, carousel room).
		$this->start_controls_section( 'section_layout', [ 'label' => 'General', 'tab' => Controls::TAB_STYLE ] );
		$this->add_carousel_layout_controls( 'grid', [ 4, 2, 2 ], [ 28, 14 ] );
		$this->add_general_style_controls();
		$this->add_kit_image_controls( '1/1', 'contain', [ 'ratio' ] );
		$this->end_controls_section();

		// One section per card part; a part's section only shows while its Card switch is on.
		$this->register_part_style_controls();

		$this->register_kit_paging_style_controls();
		$this->register_slider_style_controls(
			function () {
				$this->add_arrow_top_control( 40 );
			}
		);

		$this->set_control_defaults(
			[
				'arrow_offset' => [ 'default' => self::px( -56 ), 'tablet_default' => self::px( 6 ) ],
			]
		);

		// Not offered on this block: the square ratio (Image > Height overrides it), the default quick
		// view template and two-line titles (Title > Line Clamp). Hidden rather than removed, so
		// their defaults still write the CSS.
		foreach ( [ 'image_ratio', 'quickview_template', 'title_lines' ] as $id ) {
			$this->controls[ $id ]['type'] = Controls::HIDDEN;
			unset( $this->controls[ $id ]['condition'] );
		}
	}

	/* ---------------------------------------------------------------------
	 * Style tab, by card part. Every size, colour and spacing of the hang-tag look is a control
	 * default here; product-tag.css keeps behaviour and structure only. Selectors start with
	 * {{WRAPPER}} .shelfgrid-tag, so they outrank the shared card kit (assets/card-kit.css).
	 * ------------------------------------------------------------------ */

	/** The hang (tilt), string room and carousel padding, inside General after Gap. */
	protected function add_general_style_controls() {
		$c = self::C;
		$this->add_control( 'tag_tilt', [
			'label'       => 'Hang at an Angle',
			'type'        => Controls::SWITCHER,
			'default'     => 'yes',
			'separator'   => 'before',
			'description' => 'Tags hang slightly askew and straighten on hover.',
		] );
		$this->add_control( 'tag_tilt_angle', [
			'label'       => 'Angle Step',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 5, 'step' => 0.1 ] ],
			'default'     => [ 'size' => 1.2, 'unit' => 'px' ],
			'description' => 'Degrees between neighbouring tags (four tags: -1.5, -0.5, 0.5, 1.5 steps).',
			'condition'   => [ 'tag_tilt' => 'yes' ],
			// --tag-n (0–3) is printed on each card.
			'selectors'   => [ $c => 'transform: rotate(calc((var(--tag-n) - 1.5) * {{SIZE}}deg));' ],
		] );
		$this->add_px_slider( 'string_room', 'Room for the String', [ '{{WRAPPER}} .shelfgrid-grid' => 'row-gap: calc(var(--shelfgrid-gap) + {{SIZE}}{{UNIT}}); padding-top: {{SIZE}}{{UNIT}};' ], 26, 60, [
			'description' => 'Space above each row of tags (grid).',
			'condition'   => [ 'layout!' => 'slider' ],
		] );
		$this->add_control( 'track_padding', [
			'label'       => 'Carousel Padding',
			'type'        => Controls::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'default'     => self::dims( 34, 8, 16, 8 ),
			'description' => 'Room for the string and the tilt inside the carousel.',
			'condition'   => [ 'layout' => 'slider' ],
			'selectors'   => [ '{{WRAPPER}} .shelfgrid-carousel .splide__track' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
	}

	protected function register_part_style_controls() {
		$c = self::C;

		/* Tag (card stock, hole, string, tear line, body) ----------------- */
		$this->start_controls_section( 'section_card_style', [ 'label' => 'Tag', 'tab' => Controls::TAB_STYLE ] );
		$this->add_color( 'card_bg', 'Card Stock', $c, 'background', self::CARD );
		$this->add_color( 'tag_page', 'Section Background', $c . ' .shelfgrid-tag__hole, ' . $c . ' .shelfgrid-tag__tear::before, ' . $c . ' .shelfgrid-tag__tear::after', 'background', '#ffffff', [
			'description' => 'Fills the punched hole and the tear-line notches: match the section behind the block.',
		] );
		$this->add_box_dims( 'card_padding', 'Padding', $c, 'padding', [ 30, 12, 0, 12 ], [ 'separator' => 'before' ] );
		$this->add_px_slider( 'card_radius', 'Radius', [
			$c                                   => 'border-radius: {{SIZE}}{{UNIT}};',
			$c . ' .shelfgrid-kc__cart--text' => 'border-radius: 0 0 {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}};',
		], 10, 40, [ 'description' => '"Add to cart" rounds its bottom corners to match.' ] );
		$this->add_control( 'card_shadow', [
			'label'                => 'Shadow',
			'type'                 => Controls::SELECT,
			'default'              => 'tag',
			'options'              => [ 'tag' => 'Hanging', 'none' => 'None' ],
			'selectors_dictionary' => [ 'tag' => '0 1px 0 rgba(0, 0, 0, .05), 0 14px 26px -18px rgba(60, 40, 10, .45)', 'none' => 'none' ],
			'selectors'            => [ $c => 'box-shadow: {{VALUE}};' ],
		] );

		$hole = $c . ' .shelfgrid-tag__hole';
		$this->add_control( 'hole_heading', [ 'label' => 'Hole & String', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_px_slider( 'hole_size', 'Hole Size', [ $hole => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; margin-left: calc({{SIZE}}{{UNIT}} / -2);' ], 14, 30 );
		$this->add_px_slider( 'hole_top', 'Hole Position', [ $hole => 'top: {{SIZE}}{{UNIT}};' ], 10, 40 );
		$this->add_color( 'hole_ring', 'Reinforcement Ring', $hole, 'box-shadow', 'color-mix(in srgb, ' . self::CARD . ' 80%, #000)', [
			'selectors' => [ $hole => 'box-shadow: 0 0 0 3px {{VALUE}}, inset 0 1px 2px rgba(0, 0, 0, .25);' ],
		] );
		$this->add_color( 'string_color', 'String', $hole . '::after', 'background', 'color-mix(in srgb, ' . self::INK . ' 55%, transparent)' );
		$this->add_px_slider( 'string_length', 'String Length', [ $hole . '::after' => 'height: {{SIZE}}{{UNIT}};' ], 30, 80 );
		$this->add_px_slider( 'string_width', 'String Width', [ $hole . '::after' => 'width: {{SIZE}}{{UNIT}}; border-radius: calc({{SIZE}}{{UNIT}} / 2);' ], 2, 6 );

		$tear = $c . ' .shelfgrid-tag__tear';
		$this->add_control( 'tear_heading', [ 'label' => 'Tear Line', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_px_slider( 'tear_space', 'Space Above', [
			// Runs edge to edge: the negative side margins follow the card padding.
			$tear => 'margin: {{SIZE}}{{UNIT}} calc(-1 * {{card_padding.RIGHT}}{{card_padding.UNIT}}) 0 calc(-1 * {{card_padding.LEFT}}{{card_padding.UNIT}});',
		], 16, 40, [ 'mobile_default' => 14 ] );
		$this->add_px_slider( 'tear_width', 'Line Width', [ $tear => 'border-top-style: dashed; border-top-width: {{SIZE}}{{UNIT}};' ], 2, 6 );
		$this->add_color( 'tear_color', 'Line Colour', $tear, 'border-top-color', 'color-mix(in srgb, ' . self::INK . ' 25%, transparent)' );
		$this->add_px_slider( 'tear_notch', 'Notch Size', [
			$tear . '::before, ' . $tear . '::after' => 'top: calc({{SIZE}}{{UNIT}} / -2 - 1px); width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
			$tear . '::before'                       => 'left: calc({{SIZE}}{{UNIT}} / -2);',
			$tear . '::after'                        => 'right: calc({{SIZE}}{{UNIT}} / -2);',
		], 18, 40 );

		$body = $c . ' .shelfgrid-tag__body';
		$this->add_control( 'body_heading', [ 'label' => 'Label', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_box_dims( 'body_padding', 'Padding', $body, 'padding', [ 14, 4, 0, 4 ] );
		$this->add_px_slider( 'body_gap', 'Space Between Lines', [ $body => 'gap: {{SIZE}}{{UNIT}};' ], 6, 30, [ 'responsive' => true ] );
		$this->end_controls_section();

		/* Image ----------------------------------------------------------- */
		$this->start_controls_section( 'section_image_style', [ 'label' => 'Image', 'tab' => Controls::TAB_STYLE ] );
		$media = $c . ' .shelfgrid-kc__media';
		$this->add_responsive_control( 'image_height', [
			'label'       => 'Height',
			'type'        => Controls::SLIDER,
			'size_units'  => [ 'px', 'vh' ],
			'range'       => [ 'px' => [ 'min' => 80, 'max' => 600 ], 'vh' => [ 'min' => 10, 'max' => 80 ] ],
			'description' => 'Empty keeps the square photo.',
			'selectors'   => [ $media => 'aspect-ratio: auto; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_kit_image_fit_control( 'contain' );
		$this->add_color( 'image_bg', 'Background', $media, 'background-color', self::MEDIA );
		$this->add_px_slider( 'image_radius', 'Radius', [ $media => 'border-radius: {{SIZE}}{{UNIT}};' ], 6, 40 );
		$this->add_responsive_control( 'image_inset', [
			'label'       => 'Image Padding',
			'type'        => Controls::SLIDER,
			'size_units'  => [ '%', 'px' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 30 ], 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'     => [ 'size' => 8, 'unit' => '%' ],
			'description' => 'Space around the product inside its frame.',
			'selectors'   => [ $media . ' img' => 'padding: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'image_blend', [
			'label'       => 'Blend',
			'type'        => Controls::SELECT,
			'inline'      => true,
			'default'     => 'multiply',
			'options'     => [ 'multiply' => 'Multiply', 'normal' => 'Normal' ],
			'description' => 'Multiply lets white photo backgrounds take the image background.',
			'selectors'   => [ $media . ' img' => 'mix-blend-mode: {{VALUE}};' ],
		] );
		$this->add_control( 'image_zoom', [
			'label'     => 'Hover Zoom',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => 1, 'max' => 1.3, 'step' => 0.01 ] ],
			'default'   => [ 'size' => 1.05, 'unit' => 'px' ],
			'selectors' => [ $c . ':hover .shelfgrid-kc__media img' => 'transform: scale({{SIZE}});' ],
		] );
		$this->end_controls_section();

		/* Badges (rubber stamps) ------------------------------------------ */
		$this->start_controls_section( 'section_badges_style', [ 'label' => 'Badges', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_badges' => 'yes' ] ] );
		$badge = $c . ' .shelfgrid-kc__badge';
		$this->add_px_slider( 'badges_offset', 'Offset', [ $c . ' .shelfgrid-kc__badges' => 'top: {{SIZE}}{{UNIT}}; left: {{SIZE}}{{UNIT}};' ], 8, 40 );
		$this->add_part_typography( 'badge_typo', $badge, [
			'font_family'    => [ 'default' => self::MONO ],
			'font_size'      => [ 'default' => self::px( 10 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.06, 'unit' => 'em' ] ],
		] );
		$this->add_color( 'badge_sale_color', 'Sale', $c . ' .shelfgrid-kc__badge--sale', 'color', self::ACCENT );
		$this->add_color( 'badge_hot_color', 'Featured', $c . ' .shelfgrid-kc__badge--hot', 'color', '#9a3412' );
		$this->add_color( 'badge_new_color', 'New', $c . ' .shelfgrid-kc__badge--new', 'color', '#1d4ed8' );
		$this->add_color( 'badge_bg', 'Background', $badge, 'background', 'transparent' );
		$this->add_px_slider( 'badge_border_width', 'Stamp Line', [ $badge => 'border: {{SIZE}}{{UNIT}} solid currentColor;' ], 1.5, 4, [ 'separator' => 'before', 'range' => [ 'px' => [ 'min' => 0, 'max' => 4, 'step' => 0.5 ] ] ] );
		$this->add_box_dims( 'badge_padding', 'Padding', $badge, 'padding', [ 3, 7, 3, 7 ] );
		$this->add_px_slider( 'badge_radius', 'Radius', [ $badge => 'border-radius: {{SIZE}}{{UNIT}};' ], 4, 30 );
		$this->add_control( 'badge_rotate', [
			'label'     => 'Rotate',
			'type'      => Controls::SLIDER,
			'range'     => [ 'px' => [ 'min' => -20, 'max' => 20, 'step' => 1 ] ],
			'default'   => [ 'size' => -5, 'unit' => 'px' ],
			'selectors' => [ $badge => 'transform: rotate({{SIZE}}deg);' ],
		] );
		$this->end_controls_section();

		/* Style number line ("Style 1234 · Category") -------------------- */
		$this->start_controls_section( 'section_number_style', [ 'label' => 'Style Number', 'tab' => Controls::TAB_STYLE ] );
		$no = $c . ' .shelfgrid-tag__no';
		$this->add_part_typography( 'number_typo', $no, [
			'font_family'    => [ 'default' => self::MONO ],
			'font_size'      => [ 'default' => self::px( 10 ) ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.04, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->add_color( 'number_color', 'Color', $no, 'color', self::MUTED );
		$this->add_px_slider( 'number_gap', 'Gap', [ $no => 'gap: 2px {{SIZE}}{{UNIT}};' ], 10, 30, [ 'description' => 'Between the style number and the category (2px when they wrap).' ] );
		$this->end_controls_section();

		/* Title ----------------------------------------------------------- */
		$this->start_controls_section( 'section_title_style', [ 'label' => 'Title', 'tab' => Controls::TAB_STYLE ] );
		$title = $c . ' .shelfgrid-kc__title';
		$this->add_part_typography( 'title_typo', $title, [
			'font_size'      => [ 'default' => self::px( 24 ), 'mobile_default' => self::px( 20 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'line_height'    => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.005, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->add_responsive_control( 'title_clamp', [
			'label'       => 'Line Clamp',
			'type'        => Controls::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 6, 'step' => 1 ] ],
			'default'     => [ 'size' => 2, 'unit' => 'px' ],
			'description' => 'Longer titles are cut after this many lines with "…".',
			'selectors'   => [ $title . ' a' => '-webkit-line-clamp: {{SIZE}}; line-clamp: {{SIZE}};' ],
		] );
		$this->add_hover_colors( 'title', $title . ', ' . $title . ' a', $title . ' a:hover', self::INK, self::ACCENT );
		$this->end_controls_section();

		/* Attributes line ------------------------------------------------- */
		$this->start_controls_section( 'section_attrs_style', [ 'label' => 'Attributes Line', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_specs' => 'yes' ] ] );
		$attrs = $c . ' .shelfgrid-tag__attrs';
		$this->add_part_typography( 'attrs_typo', $attrs, [
			'font_family'    => [ 'default' => self::MONO ],
			'font_size'      => [ 'default' => self::px( 11 ) ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.02, 'unit' => 'em' ] ],
		] );
		$this->add_color( 'attrs_color', 'Color', $attrs, 'color', self::MUTED );
		$this->end_controls_section();

		/* Price ----------------------------------------------------------- */
		$this->start_controls_section( 'section_price_style', [ 'label' => 'Price', 'tab' => Controls::TAB_STYLE ] );
		$price = $c . ' .shelfgrid-kc__price';
		$this->add_part_typography( 'price_typo', $price, [
			'font_size'   => [ 'default' => self::px( 28 ), 'mobile_default' => self::px( 22 ) ],
			'font_weight' => [ 'default' => '700' ],
			// Unitless, so the smaller old price under it keeps its own line height.
			'line_height' => [ 'default' => [ 'size' => 1, 'unit' => '' ] ],
		] );
		$this->add_color( 'price_color', 'Price', $price, 'color', self::INK );
		$this->add_color( 'price_sale_color', 'Sale Price', $price . ' ins', 'color', self::ACCENT );
		$this->add_color( 'price_old_color', 'Old Price', $price . ' del', 'color', self::MUTED );
		$this->add_px_slider( 'price_old_size', 'Old Price Size', [ $price . ' del' => 'font-size: {{SIZE}}{{UNIT}};' ], 15, 40 );
		$row = $c . ' .shelfgrid-tag__price';
		$this->add_px_slider( 'price_row_space', 'Space Above', [ $row => 'padding-top: {{SIZE}}{{UNIT}};' ], 8, 40, [ 'separator' => 'before' ] );
		$this->add_px_slider( 'price_row_gap', 'Gap to Barcode', [ $row => 'gap: {{SIZE}}{{UNIT}};' ], 10, 40 );
		$this->end_controls_section();

		/* Barcode --------------------------------------------------------- */
		$this->start_controls_section( 'section_barcode_style', [ 'label' => 'Barcode', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_barcode' => 'yes' ] ] );
		$code = $c . ' .shelfgrid-tag__code';
		$this->add_part_typography( 'code_typo', $code, [
			'font_family'    => [ 'default' => self::MONO ],
			'font_size'      => [ 'default' => self::px( 8 ), 'mobile_default' => self::px( 0 ) ],
			'line_height'    => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.18, 'unit' => 'em' ] ],
		] );
		$this->add_color( 'code_color', 'Color', $code, 'color', self::INK, [ 'description' => 'Caption size 0 shows the bars only (phones).' ] );
		$this->add_px_slider( 'code_width', 'Width', [ $code . ' svg' => 'width: {{SIZE}}{{UNIT}};' ], 74, 160, [ 'mobile_default' => 52 ] );
		$this->add_px_slider( 'code_height', 'Height', [ $code . ' svg' => 'height: {{SIZE}}{{UNIT}};' ], 26, 60 );
		$this->add_px_slider( 'code_gap', 'Gap to Caption', [ $code => 'gap: {{SIZE}}{{UNIT}};' ], 2, 20 );
		$this->end_controls_section();

		/* Icons (wishlist / quick view on the photo) ---------------------- */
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
		$stack = $c . ' .shelfgrid-tag__icons';
		$icon  = $stack . ' .shelfgrid-kc__icon';
		$this->add_px_slider( 'icons_offset', 'Offset', [ $stack => 'top: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};' ], 8, 40 );
		$this->add_px_slider( 'icons_gap', 'Gap', [ $stack => 'gap: {{SIZE}}{{UNIT}};' ], 6, 30 );
		$this->add_px_slider( 'icon_size', 'Size', [ $icon => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 34, 56, [ 'responsive' => true ] );
		$this->add_px_slider( 'icon_glyph_size', 'Icon Size', [ $icon . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 18, 28 );
		$this->start_controls_tabs( 'icon_style_tabs' );
		$this->start_controls_tab( 'icon_style_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'icon_color', 'Icon', $icon, 'color', self::INK );
		$this->add_color( 'icon_bg', 'Background', $icon, 'background', self::MEDIA );
		$this->add_color( 'icon_ring', 'Ring', $icon, 'box-shadow', 'color-mix(in srgb, ' . self::INK . ' 15%, transparent)', [
			'selectors' => [ $icon => 'box-shadow: 0 0 0 1px {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'icon_style_hover', [ 'label' => 'Hover' ] );
		$this->add_color( 'icon_color_hover', 'Icon', $icon . ':hover, ' . $icon . ':focus', 'color', self::CARD );
		$this->add_color( 'icon_bg_hover', 'Background', $icon . ':hover, ' . $icon . ':focus', 'background', self::INK );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_color( 'icon_wish_active', 'Wishlisted Heart', $stack . ' .shelfgrid-kc__wish.is-active, ' . $stack . ' .shelfgrid-kc__wish.is-active:hover', 'color', '#e5484d', [
			'separator' => 'before',
			'condition' => [ 'show_wishlist' => 'yes' ],
		] );
		$this->end_controls_section();

		/* Add to Cart (the strip closing the tag) ------------------------- */
		$this->start_controls_section( 'section_cart_style', [ 'label' => 'Add to Cart', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'show_cart' => 'yes' ] ] );
		$btn = $c . ' .shelfgrid-kc__cart--text';
		$this->add_part_typography( 'cart_typo', $btn, [
			'font_size'      => [ 'default' => self::px( 16 ), 'mobile_default' => self::px( 14 ) ],
			'font_weight'    => [ 'default' => '700' ],
			'line_height'    => [ 'default' => [ 'size' => 1, 'unit' => 'em' ] ],
			'letter_spacing' => [ 'default' => [ 'size' => 0.06, 'unit' => 'em' ] ],
			'text_transform' => [ 'default' => 'uppercase' ],
		] );
		$this->start_controls_tabs( 'cart_style_tabs' );
		$this->start_controls_tab( 'cart_style_normal', [ 'label' => 'Normal' ] );
		$this->add_color( 'cart_color', 'Text', $btn . ', ' . $btn . ':focus', 'color', self::CARD );
		$this->add_color( 'cart_bg', 'Background', $btn . ', ' . $btn . ':focus', 'background', self::INK );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_hover', [ 'label' => 'Hover' ] );
		$this->add_color( 'cart_color_hover', 'Text', $btn . ':hover', 'color', '#ffffff' );
		$this->add_color( 'cart_bg_hover', 'Background', $btn . ':hover', 'background', self::ACCENT );
		$this->end_controls_tab();
		$this->start_controls_tab( 'cart_style_added', [ 'label' => 'Added' ] );
		$this->add_color( 'cart_added_color', 'Text', $btn . '.added', 'color', '#ffffff' );
		$this->add_color( 'cart_added_bg', 'Background', $btn . '.added', 'background', '#166534' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_px_slider( 'cart_height', 'Height', [ $btn => 'height: {{SIZE}}{{UNIT}};' ], 46, 80, [ 'mobile_default' => 42, 'separator' => 'before' ] );
		$this->add_box_dims( 'cart_padding', 'Padding', $btn, 'padding', [ 0, 16, 0, 16 ], [ 'mobile_default' => [ 0, 12, 0, 12 ] ] );
		$this->add_box_dims( 'cart_margin', 'Margin', $btn, 'margin', [ 12, -16, 0, -16 ], [
			'mobile_default' => [ 10, -16, 0, -16 ],
			'description'    => 'Negative sides run the strip to the tag edges (card padding + label padding).',
		] );
		$this->add_px_slider( 'cart_gap', 'Icon Gap', [ $btn => 'gap: {{SIZE}}{{UNIT}};' ], 8, 20 );
		$this->add_px_slider( 'cart_icon_size', 'Icon Size', [ $btn . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ], 18, 28 );
		$this->end_controls_section();
	}

	/** @return string One card (escaped). */
	public function card_html( \WC_Product $product, array $s, $index = 0 ) {
		$sku   = $product->get_sku() ?: (string) ( 100000 + $product->get_id() );
		$terms = 'yes' === $s['show_category'] ? get_the_terms( $product->get_id(), 'product_cat' ) : [];
		$cat   = $terms && ! is_wp_error( $terms ) ? $terms[0]->name : '';
		$icons = $this->kit_wishlist_html( $product, $s ) . $this->kit_quickview_html( $product, $s );

		return $this->kit_card_open( $product, 'shelfgrid-tag', '--tag-n:' . ( $index % 4 ) )
			. '<span class="shelfgrid-tag__hole" aria-hidden="true"></span>'
			. '<div class="shelfgrid-tag__top">'
				. $this->kit_media_html( $product, $s )
				. $this->kit_badges_html( $product, $s )
				. ( $icons ? '<div class="shelfgrid-tag__icons shelfgrid-d-flex">' . $icons . '</div>' : '' )
			. '</div>'
			. '<div class="shelfgrid-tag__tear" aria-hidden="true"></div>'
			. '<div class="shelfgrid-tag__body shelfgrid-d-flex">'
				. '<div class="shelfgrid-tag__no"><span>' . esc_html__( 'Style', 'shelfgrid' ) . ' ' . esc_html( $sku ) . '</span>' . ( $cat ? '<span>' . esc_html( $cat ) . '</span>' : '' ) . '</div>'
				. $this->kit_title_html( $product )
				. ( 'yes' === $s['show_specs'] ? $this->tag_attrs_html( $product ) : '' )
				. '<div class="shelfgrid-tag__price shelfgrid-d-flex">' . ( 'yes' === $s['show_barcode'] ? self::barcode_svg( $sku ) : '' ) . $this->kit_price_html( $product ) . '</div>'
				. $this->kit_cart_html( $product, $s, 'text' )
			. '</div>'
			. '</div>';
	}

	/** @return string "S · M · L / Navy · Grey" line from the product's visible attributes (escaped). */
	protected function tag_attrs_html( \WC_Product $product ) {
		$parts = [];
		foreach ( $product->get_attributes() as $attr ) {
			if ( ! $attr instanceof \WC_Product_Attribute || ! $attr->get_visible() ) {
				continue;
			}
			$values = $attr->is_taxonomy() ? wp_list_pluck( $attr->get_terms() ?: [], 'name' ) : $attr->get_options();
			if ( $values ) {
				$parts[] = implode( ' · ', array_slice( $values, 0, 4 ) );
			}
			if ( count( $parts ) >= 2 ) {
				break;
			}
		}
		return $parts ? '<div class="shelfgrid-tag__attrs">' . esc_html( implode( ' / ', $parts ) ) . '</div>' : '';
	}

	/**
	 * A decorative barcode drawn from the SKU (not a scannable symbology): each character sets
	 * the widths of a bar and the gap after it.
	 *
	 * @return string SVG (escaped).
	 */
	protected static function barcode_svg( $code ) {
		$code = substr( (string) $code, 0, 14 ); // Bars and caption both stop at 14 characters.
		$x    = 2;
		$bars = '<rect x="0" width="1.5" height="30"/>';
		foreach ( str_split( $code ) as $i => $char ) {
			$n     = ord( $char ) + $i * 7;
			$w     = 1 + $n % 3;
			$bars .= '<rect x="' . $x . '" width="' . $w . '" height="30"/>';
			$x    += $w + 1 + ( intdiv( $n, 3 ) % 3 );
			$w2    = 1 + intdiv( $n, 9 ) % 2;
			$bars .= '<rect x="' . $x . '" width="' . $w2 . '" height="30"/>';
			$x    += $w2 + 1 + $n % 2;
		}
		$bars .= '<rect x="' . $x . '" width="1.5" height="30"/>';
		return '<span class="shelfgrid-tag__code shelfgrid-d-flex" aria-hidden="true"><svg viewBox="0 0 ' . ( $x + 2 ) . ' 30" preserveAspectRatio="none" focusable="false">' . $bars . '</svg>' . esc_html( $code ) . '</span>';
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Product_Tag_Block() );
	}
);
