<?php
/**
 * Post Meta block — the viewed post's own meta, for single-post templates:
 * category, title (as the page heading), excerpt, author, dates, reading
 * time, all its tags and share links, in the order of the meta list. Stack
 * several Post Meta blocks to give each line its own type (a category line,
 * the title + standfirst, a byline row).
 *
 * The post is the one being viewed; in the editor and in a template's own
 * preview it falls back to the "Preview post" setting.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID_BLOG\Blocks;

use SHELFGRID_BLOG\Blog_Block_Base as Block_Base;
use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID_BC\Repeater;
use SHELFGRID_BLOG\Khobish_Helper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Post_Meta_Block extends Block_Base {

	public function get_name() {
		return 'post-meta';
	}

	public function get_title() {
		return 'Post Meta (ShelfGrid)';
	}

	public function get_icon() {
		return 'editor-spellcheck';
	}

	public function get_description() {
		return "The viewed post's category, title, excerpt, byline, tags or share links — for single-post templates.";
	}

	public function get_keywords() {
		return array( 'post', 'title', 'meta', 'byline', 'tags', 'share', 'single', 'magazine', 'shelfgrid' );
	}

	/**
	 * Meta list choices: the shared ones, with the title printed by this block
	 * (as the page heading) and three single-post items.
	 *
	 * @return array
	 */
	public static function meta_fields() {
		return array_merge(
			Khobish_Helper::magnews_meta_fields(),
			array(
				'title_nolink' => 'Post title (heading tag below)',
				'tags'         => 'All tags',
				'share'        => 'Share links',
				'updated'      => 'Last updated date',
			)
		);
	}

	/**
	 * Meta items of $post_id in list order, as HTML. The title (in
	 * `title_tag`), all tags, share links and the "updated" date are printed
	 * here; every other item comes from Khobish_Helper::ae_build_postmeta(),
	 * so it matches the cards. Shared with Post Thumbnail Background.
	 *
	 * @param int      $post_id  Post.
	 * @param string[] $items    Meta keys.
	 * @param array    $settings Block settings (title_tag, exc_len, upd_label, share / tag options).
	 * @return string
	 */
	public static function items_html( $post_id, array $items, array $settings ) {
		$tag     = in_array( $settings['title_tag'] ?? '', array( 'h1', 'h2', 'h3', 'p' ), true ) ? $settings['title_tag'] : 'h1';
		$exc_len = max( 5, (int) ( $settings['exc_len'] ?? 40 ) );

		// The helper fragments read the global post, so point it at ours.
		global $post;
		$prev = $post;
		$post = get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		setup_postdata( $post );

		$html = '';
		foreach ( $items as $item ) {
			switch ( $item ) {
				case 'title_nolink':
					// title_prefix(): the Pre Title extension's short line before the title text.
					$html .= '<' . $tag . ' class="sgb-title">' . Khobish_Helper::title_prefix() . esc_html( get_the_title() ) . '</' . $tag . '>';
					break;
				case 'tags':
					$html .= self::tags_html( $settings );
					break;
				case 'share':
					$html .= self::share_html( $settings );
					break;
				case 'updated':
					$label = trim( (string) ( $settings['upd_label'] ?? '' ) );
					$html .= '<time class="sgb-meta" datetime="' . esc_attr( get_the_modified_date( 'c' ) ) . '">' . ( '' !== $label ? esc_html( $label ) . ' ' : '' ) . esc_html( get_the_modified_date() ) . '</time>';
					break;
				default:
					ob_start();
					Khobish_Helper::ae_build_postmeta( $item, $exc_len );
					$html .= ob_get_clean();
			}
		}

		$post = $prev; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		if ( $post ) {
			setup_postdata( $post );
		}
		return $html;
	}

	/**
	 * The post shown: the viewed post, or the Preview post in the editor and
	 * where the viewed item is not a post (a template's own preview, a page).
	 *
	 * @param array $settings Prepared settings.
	 * @return int
	 */
	public static function current_post_id( array $settings ) {
		$post_id = (int) get_the_ID();
		$preview = absint( $settings['prev_id'] ?? 0 );
		if ( $preview && ( \SHELFGRID_BC\Plugin::is_editor_preview() || 'post' !== get_post_type( $post_id ) ) ) {
			return $preview;
		}
		return $post_id;
	}

	protected function register_controls() {
		$this->content_controls();
		$this->style_controls();
	}

	/* ------------------------------------------------------------------ */
	/* Content                                                            */
	/* ------------------------------------------------------------------ */

	private function content_controls() {

		$this->start_controls_section(
			'section_content',
			array(
				'label' => 'Content',
				'tab'   => Controls::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'meta',
			array(
				'label'   => 'Post meta',
				'type'    => Controls::SELECT,
				'options' => self::meta_fields(),
			)
		);

		$this->add_control(
			'metaf',
			array(
				'label'       => 'Post meta',
				'type'        => Controls::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{ meta }}',
				'default'     => array(
					array(
						'_id'  => 'meta1',
						'meta' => 'cat',
					),
					array(
						'_id'  => 'meta2',
						'meta' => 'title_nolink',
					),
					array(
						'_id'  => 'meta3',
						'meta' => 'excerpt',
					),
				),
			)
		);

		$this->add_control(
			'title_tag',
			array(
				'label'   => 'Title tag',
				'type'    => Controls::SELECT,
				'default' => 'h1',
				'options' => array(
					'h1' => 'H1',
					'h2' => 'H2',
					'h3' => 'H3',
					'p'  => 'Paragraph',
				),
			)
		);

		$this->add_control(
			'exc_len',
			array(
				'label'       => 'Excerpt length (words)',
				'type'        => Controls::NUMBER,
				'default'     => 40,
				'min'         => 5,
				'max'         => 200,
				'description' => 'The excerpt is the post\'s own excerpt when it has one, else its opening words.',
			)
		);

		$this->add_control(
			'upd_label',
			array(
				'label'   => 'Last updated label',
				'type'    => Controls::TEXT,
				'default' => 'Last updated:',
			)
		);

		$this->add_control(
			'tags_label',
			array(
				'label'   => 'Tags label',
				'type'    => Controls::TEXT,
				'default' => 'Tagged:',
			)
		);

		$this->add_control(
			'share_label',
			array(
				'label'   => 'Share label',
				'type'    => Controls::TEXT,
				'default' => '',
			)
		);

		$this->add_control(
			'share_net',
			array(
				'label'    => 'Share on',
				'type'     => Controls::SELECT2,
				'multiple' => true,
				'default'  => array( 'facebook', 'x', 'linkedin', 'pinterest', 'email' ),
				'options'  => wp_list_pluck( self::share_networks(), 0 ),
			)
		);

		$this->add_control(
			'share_name',
			array(
				'label'       => 'Name on the first link',
				'type'        => Controls::SWITCHER,
				'description' => 'Writes the network name beside the first icon ("Facebook").',
			)
		);

		$this->add_control(
			'sh_skin',
			array(
				'label'       => 'Share skin',
				'type'        => Controls::SELECT,
				'default'     => 'custom',
				'options'     => array(
					'custom'     => 'Custom (Style tab colours)',
					'brand'      => 'Brand colours, filled',
					'brand_icon' => 'Brand-coloured icons',
					'outline'    => 'Outline in brand colours',
				),
				'description' => 'Brand skins colour each button in its network\'s colour; the Style tab colours still win where set.',
			)
		);

		$this->add_control(
			'sh_layout',
			array(
				'label'   => 'Share layout',
				'type'    => Controls::CHOOSE,
				'toggle'  => false,
				'default' => 'horizontal',
				'options' => array(
					'horizontal' => array(
						'title' => 'Horizontal',
						'icon'  => 'ellipsis',
					),
					'vertical'   => array(
						'title' => 'Vertical (share rail)',
						'icon'  => 'menu',
					),
				),
			)
		);

		$this->add_control(
			'sh_licon',
			array(
				'label'       => 'Share icon with the label',
				'type'        => Controls::SWITCHER,
				'description' => 'A share symbol before the label, or above it in the vertical layout.',
			)
		);

		$this->add_control(
			'sh_tip',
			array(
				'label'       => 'Tooltips',
				'type'        => Controls::SWITCHER,
				'description' => 'The network name in a tooltip on hover.',
			)
		);

		$this->add_control(
			'sh_tip_pos',
			array(
				'label'     => 'Tooltip position',
				'type'      => Controls::SELECT,
				'default'   => 'top',
				'options'   => array(
					'top'    => 'Above',
					'bottom' => 'Below',
					'left'   => 'Left',
					'right'  => 'Right',
				),
				'condition' => array( 'sh_tip' => 'yes' ),
			)
		);

		$this->add_control(
			'sh_fade',
			array(
				'label'       => 'Fade-out effect',
				'type'        => Controls::SWITCHER,
				'description' => 'Hovering one button fades the others.',
			)
		);

		$this->add_control(
			'prev_id',
			array(
				'label'       => 'Preview post',
				'type'        => Controls::REMOTE_SELECT,
				'endpoint'    => 'posts',
				'searchable'  => true,
				'placeholder' => 'Search posts…',
				'separator'   => 'before',
				'description' => 'Shown in the editor and in the template\'s own preview. On a post the block shows that post.',
			)
		);

		$this->end_controls_section();
	}

	/* ------------------------------------------------------------------ */
	/* Style                                                              */
	/* ------------------------------------------------------------------ */

	private function style_controls() {

		$this->start_controls_section(
			'section_general',
			array(
				'label' => 'General',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'talign',
			array(
				'label'     => 'Alignment',
				'type'      => Controls::CHOOSE,
				'options'   => array(
					'left'   => array(
						'title' => 'Left',
						'icon'  => 'editor-alignleft',
					),
					'center' => array(
						'title' => 'Center',
						'icon'  => 'editor-aligncenter',
					),
					'right'  => array(
						'title' => 'Right',
						'icon'  => 'editor-alignright',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .sgb-pm' => 'text-align: {{VALUE}};',
					// Share and tag rows are flex rows: line them up the same way.
					'{{WRAPPER}} .sgb-pm-tags, {{WRAPPER}} .sgb-pm-share.is-horizontal, {{WRAPPER}} .sgb-pm-share.is-horizontal .sgb-pm-links' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_title',
			array(
				'label' => 'Post title',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		Khobish_Helper::post_title_style( $this, 'pt_', '.sgb-pm .sgb-title' );

		$this->end_controls_section();

		$this->start_controls_section(
			'section_meta',
			array(
				'label' => 'Post meta',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		Khobish_Helper::post_meta_style( $this );

		$this->end_controls_section();

		$this->start_controls_section(
			'section_excerpt',
			array(
				'label' => 'Excerpt',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		Khobish_Helper::post_excerpt_style( $this );

		$this->end_controls_section();

		$this->start_controls_section(
			'section_cat',
			array(
				'label' => 'Category badge',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		Khobish_Helper::category_style( $this, '.sgb-pm .cat-bg' );

		$this->end_controls_section();

		$this->tags_style();
		$this->share_style();
	}

	/** All tags: the label, then one link per tag. */
	private function tags_style() {

		$this->start_controls_section(
			'section_tags',
			array(
				'label' => 'Tags',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'tg_gap',
			array(
				'label'      => 'Gap',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array( 'size' => 8, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-pm-tags' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'tg_ltyp',
				'label'    => 'Label typography',
				'selector' => '{{WRAPPER}} .sgb-pm-tags .sgb-pm-label',
			)
		);

		$this->add_control(
			'tg_lclr',
			array(
				'label'     => 'Label color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pm-tags .sgb-pm-label' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'tg_typ',
				'label'    => 'Tag typography',
				'selector' => '{{WRAPPER}} .sgb-pm-tag',
			)
		);

		$this->start_controls_tabs( 'tg_tabs' );

		$this->start_controls_tab( 'tg_tab_n', array( 'label' => 'Normal' ) );

		$this->add_control(
			'tg_clr',
			array(
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pm-tag' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'tg_bg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pm-tag' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'tg_tab_h', array( 'label' => 'Hover' ) );

		$this->add_control(
			'tg_hclr',
			array(
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pm-tag:hover' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'tg_hbg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pm-tag:hover' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'tg_pad',
			array(
				'label'      => 'Tag padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'separator'  => 'before',
				'selectors'  => array( '{{WRAPPER}} .sgb-pm-tag' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'tg_rad',
			array(
				'label'     => 'Tag radius',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array( '{{WRAPPER}} .sgb-pm-tag' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	/** Share links: the label, then one icon button per network. */
	private function share_style() {

		$this->start_controls_section(
			'section_share',
			array(
				'label' => 'Share links',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_control(
			'sh_split',
			array(
				'label'        => 'Label and links at the two ends',
				'type'         => Controls::SWITCHER,
				'selectors'    => array( '{{WRAPPER}} .sgb-pm-share' => 'justify-content: space-between;' ),
				'return_value' => 'yes',
			)
		);

		$this->add_responsive_control(
			'sh_align',
			array(
				'label'     => 'Align (vertical layout)',
				'type'      => Controls::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => 'Start',
						'icon'  => 'editor-alignleft',
					),
					'center'     => array(
						'title' => 'Center',
						'icon'  => 'editor-aligncenter',
					),
					'flex-end'   => array(
						'title' => 'End',
						'icon'  => 'editor-alignright',
					),
				),
				'selectors' => array( '{{WRAPPER}} .sgb-pm-share.is-vertical, {{WRAPPER}} .sgb-pm-share.is-vertical .sgb-pm-links, {{WRAPPER}} .is-vertical .sgb-pm-label' => 'align-items: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'sh_lgap',
			array(
				'label'      => 'Label to links',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array( 'size' => 12, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 48 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-pm-share' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'sh_bd',
			array(
				'label'     => 'Button border color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pm-links a' => 'border: 1px solid {{VALUE}};' ),
			)
		);

		$this->add_control(
			'sh_fade_op',
			array(
				'label'     => 'Faded opacity',
				'type'      => Controls::SLIDER,
				'default'   => array( 'size' => 0.35, 'unit' => '' ),
				'range'     => array( '' => array( 'min' => 0, 'max' => 1, 'step' => 0.05 ) ),
				'condition' => array( 'sh_fade' => 'yes' ),
				'selectors' => array( '{{WRAPPER}} .sgb-pm-links.is-fade:hover a:not(:hover)' => 'opacity: {{SIZE}};' ),
			)
		);

		$this->add_control(
			'sh_tip_bg',
			array(
				'label'     => 'Tooltip background',
				'type'      => Controls::COLOR,
				'default'   => '#111111',
				'condition' => array( 'sh_tip' => 'yes' ),
				'selectors' => array( '{{WRAPPER}} .sgb-pm-links.has-tip a::after' => 'background: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'sh_tip_clr',
			array(
				'label'     => 'Tooltip text',
				'type'      => Controls::COLOR,
				'default'   => '#ffffff',
				'condition' => array( 'sh_tip' => 'yes' ),
				'selectors' => array( '{{WRAPPER}} .sgb-pm-links.has-tip a::after' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'      => 'sh_tip_typ',
				'label'     => 'Tooltip typography',
				'condition' => array( 'sh_tip' => 'yes' ),
				'selector'  => '{{WRAPPER}} .sgb-pm-links.has-tip a::after',
			)
		);

		$this->add_responsive_control(
			'sh_tip_pad',
			array(
				'label'      => 'Tooltip padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px' ),
				'default'    => array(
					'top'    => 4,
					'right'  => 8,
					'bottom' => 4,
					'left'   => 8,
					'unit'   => 'px',
				),
				'condition'  => array( 'sh_tip' => 'yes' ),
				'selectors'  => array( '{{WRAPPER}} .sgb-pm-links.has-tip a::after' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'sh_gap',
			array(
				'label'      => 'Gap',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array( 'size' => 6, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-pm-links' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'sh_ltyp',
				'label'    => 'Label typography',
				'selector' => '{{WRAPPER}} .sgb-pm-share .sgb-pm-label',
			)
		);

		$this->add_control(
			'sh_lclr',
			array(
				'label'     => 'Label color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pm-share .sgb-pm-label' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'sh_ntyp',
				'label'    => 'Network name typography',
				'selector' => '{{WRAPPER}} .sgb-pm-links a span',
			)
		);

		$this->add_responsive_control(
			'sh_size',
			array(
				'label'      => 'Button height',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array( 'size' => 32, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 16, 'max' => 64 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-pm-links a' => 'height: {{SIZE}}{{UNIT}}; min-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'sh_isz',
			array(
				'label'      => 'Icon size',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array( 'size' => 16, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 8, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-pm-links svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'sh_pad',
			array(
				'label'      => 'Button padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px' ),
				'selectors'  => array( '{{WRAPPER}} .sgb-pm-links a' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'sh_rad',
			array(
				'label'     => 'Button radius',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array( '{{WRAPPER}} .sgb-pm-links a' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->start_controls_tabs( 'sh_tabs' );

		$this->start_controls_tab( 'sh_tab_n', array( 'label' => 'Normal' ) );

		$this->add_control(
			'sh_clr',
			array(
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pm-links a' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'sh_bg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pm-links a' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'sh_fclr',
			array(
				'label'     => 'First link color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pm-links a:first-child' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'sh_fbg',
			array(
				'label'     => 'First link background',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pm-links a:first-child' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'sh_tab_h', array( 'label' => 'Hover' ) );

		$this->add_control(
			'sh_hclr',
			array(
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pm-links a:hover' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'sh_hbg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pm-links a:hover' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/* ------------------------------------------------------------------ */
	/* Items printed here (the rest come from Khobish_Helper)             */
	/* ------------------------------------------------------------------ */

	/**
	 * Share networks: key => [ name, share URL pattern ({url}, {title}), icon path (24 × 24), brand colour ].
	 * "copy" copies the post link (assets/js/post-share.js) instead of opening a page.
	 *
	 * @return array
	 */
	public static function share_networks() {
		return array(
			'facebook'  => array( 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u={url}', 'M14 8h3V4h-3c-2.8 0-4 1.7-4 4.3V10H7v4h3v8h4v-8h3l1-4h-4V8.6c0-.4.2-.6.6-.6z', '#1877f2' ),
			'x'         => array( 'X', 'https://twitter.com/intent/tweet?url={url}&text={title}', 'M17.8 3h3.1l-6.8 7.7L22 21h-6.2l-4.9-6.3L5.3 21H2.2l7.2-8.3L2 3h6.4l4.4 5.8zm-1.1 16.2h1.7L7.4 4.7H5.6z', '#000000' ),
			'linkedin'  => array( 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url={url}', 'M6.5 8.5h-4V21h4zM4.5 2.5a2.3 2.3 0 1 0 0 4.6 2.3 2.3 0 0 0 0-4.6zM21.5 13.8c0-3.4-1.8-5.6-4.8-5.6-1.7 0-2.8.9-3.3 1.8V8.5h-4V21h4v-6.6c0-1.7.6-2.9 2.2-2.9 1.5 0 1.9 1.3 1.9 3V21h4z', '#0a66c2' ),
			'pinterest' => array( 'Pinterest', 'https://pinterest.com/pin/create/button/?url={url}&description={title}', 'M12 2a10 10 0 0 0-3.6 19.3c-.1-.8-.2-2 0-2.9l1.2-5s-.3-.6-.3-1.5c0-1.4.8-2.4 1.8-2.4.9 0 1.3.6 1.3 1.4 0 .9-.5 2.1-.8 3.3-.2 1 .5 1.8 1.5 1.8 1.8 0 3.1-1.9 3.1-4.6 0-2.4-1.7-4.1-4.2-4.1-2.9 0-4.5 2.1-4.5 4.4 0 .9.3 1.8.8 2.3.1.1.1.2.1.3l-.3 1.2c0 .2-.2.3-.4.2-1.3-.6-2.1-2.5-2.1-4 0-3.3 2.4-6.3 6.9-6.3 3.6 0 6.4 2.6 6.4 6 0 3.6-2.3 6.5-5.4 6.5-1.1 0-2.1-.6-2.4-1.2l-.7 2.5c-.2.9-.9 2.1-1.3 2.8A10 10 0 1 0 12 2z', '#e60023' ),
			'whatsapp'  => array( 'WhatsApp', 'https://wa.me/?text={title}%20{url}', 'M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.5-3.9-4.7-4.1-.1-.2-1.1-1.5-1.1-2.9s.7-2.1 1-2.4c.3-.3.6-.3.8-.3h.6c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .5l-.3.5-.4.5c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.4 2.4 1.5.3.1.5.1.6-.1l.9-1c.2-.3.4-.2.6-.1l2 .9c.3.1.5.2.5.3.1.2.1.7-.1 1.3z', '#25d366' ),
			'telegram'  => array( 'Telegram', 'https://t.me/share/url?url={url}&text={title}', 'M21.9 4.3 18.7 19.5c-.2 1.1-.9 1.4-1.8.9l-4.9-3.6-2.4 2.3c-.3.3-.5.5-1 .5l.4-5 9.1-8.2c.4-.4-.1-.6-.6-.2L6.2 13.3l-4.8-1.5c-1-.3-1-1 .2-1.5L20.5 3c.9-.3 1.6.2 1.4 1.3z', '#26a5e4' ),
			'reddit'    => array( 'Reddit', 'https://www.reddit.com/submit?url={url}&title={title}', 'M22 12.1a2.2 2.2 0 0 0-3.7-1.6 10.8 10.8 0 0 0-5.8-1.8l1-4.6 3.2.7a1.6 1.6 0 1 0 .2-1l-3.6-.8a.5.5 0 0 0-.6.4l-1.1 5.3a10.8 10.8 0 0 0-5.9 1.8 2.2 2.2 0 1 0-2.4 3.6v.6c0 3.4 3.9 6.1 8.7 6.1s8.7-2.7 8.7-6.1v-.6a2.2 2.2 0 0 0 1.3-2zM7.5 13.6a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0zm8.4 4c-1 1-2.6 1.4-3.9 1.4s-2.9-.4-3.9-1.4a.4.4 0 0 1 .6-.6c.7.7 2 1.1 3.3 1.1s2.6-.4 3.3-1.1a.4.4 0 0 1 .6.6zm-.4-2.5a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3z', '#ff4500' ),
			'threads'   => array( 'Threads', 'https://www.threads.net/intent/post?text={title}%20{url}', 'M16.7 11.1l-.3-.1c-.2-3-1.8-4.7-4.6-4.7-1.7 0-3.1.7-3.9 2l1.5 1c.6-.9 1.6-1.1 2.4-1.1 1 0 1.7.3 2.1.9.3.4.5 1 .6 1.7-.8-.1-1.7-.2-2.6-.1-2.6.2-4.3 1.7-4.2 3.8.1 2 1.9 3.4 4.2 3.3 1.7-.1 3-.8 3.8-2 .6-.9 1-2 1.1-3.4.7.4 1.2 1 1.5 1.6.5 1.2.5 3.1-1.1 4.7-1.4 1.4-3 2-5.5 2-2.8 0-4.9-.9-6.3-2.7-1.1-1.6-1.8-3.6-1.8-6s.7-4.4 2-6c1.4-1.8 3.5-2.7 6.3-2.7s5 .9 6.4 2.7c.7.9 1.2 2 1.6 3.2l1.8-.5c-.4-1.5-1.1-2.8-2-3.9-1.8-2.2-4.4-3.3-7.8-3.3s-5.9 1.1-7.6 3.3C2.7 6.7 1.9 9.1 1.9 12s.8 5.3 2.4 7.2c1.7 2.2 4.2 3.3 7.6 3.3 3 0 5.1-.8 6.8-2.5 2.3-2.3 2.2-5.1 1.4-6.9-.5-1.3-1.7-2.4-3.4-3zm-4.3 4.9c-1 .1-2-.4-2.1-1.3 0-.7.5-1.5 2.1-1.6h.6c.6 0 1.1 0 1.6.2-.2 2.3-1.3 2.7-2.2 2.7z', '#101010' ),
			'bluesky'   => array( 'Bluesky', 'https://bsky.app/intent/compose?text={title}%20{url}', 'M5.2 3.6C7.5 5.3 10 8.9 12 10.9c2-2 4.5-5.6 6.8-7.3 1.7-1.2 4.4-2.2 4.4.8 0 .6-.3 5.1-.5 5.8-.7 2.5-3.2 3.1-5.5 2.7 4 .7 5 3 2.8 5.2-4.2 4.3-6-1.1-6.5-2.5L12 14.5l-.5 1.1c-.5 1.4-2.3 6.8-6.5 2.5-2.2-2.2-1.2-4.5 2.8-5.2-2.3.4-4.8-.2-5.5-2.7C2.1 9.5 1.8 5 1.8 4.4c0-3 2.7-2 4.4-.8z', '#1185fe' ),
			'tumblr'    => array( 'Tumblr', 'https://www.tumblr.com/widgets/share/tool?canonicalUrl={url}&title={title}', 'M14.6 21c-2.6 0-4.6-1.3-4.6-4.6v-5.2H7.6V8.4c2.6-.7 3.7-2.9 3.8-4.9h2.7v4.5h3.2v3.2h-3.2v4.6c0 1.4.7 1.8 1.8 1.8h1.6V21z', '#36465d' ),
			'email'     => array( 'Email', 'mailto:?subject={title}&body={url}', 'M3 5h18v14H3zm2 2v.5l7 4.5 7-4.5V7zm0 2.9V17h14V9.9l-7 4.5z', '#6b7280' ),
			'copy'      => array( 'Copy link', '{raw}', 'M10.6 13.4a1 1 0 0 1 0-1.4l3.5-3.5a1 1 0 1 1 1.4 1.4L12 13.4a1 1 0 0 1-1.4 0zM8.5 19.5a4.5 4.5 0 0 1-3.2-7.7l2.1-2.1a1 1 0 1 1 1.4 1.4l-2.1 2.1a2.5 2.5 0 0 0 3.5 3.5l2.1-2.1a1 1 0 0 1 1.4 1.4l-2.1 2.1a4.5 4.5 0 0 1-3.1 1.4zm8.1-5.8a1 1 0 0 1-.7-1.7l2.1-2.1a2.5 2.5 0 0 0-3.5-3.5l-2.1 2.1a1 1 0 0 1-1.4-1.4l2.1-2.1a4.5 4.5 0 0 1 6.4 6.4l-2.1 2.1a1 1 0 0 1-.8.2z', '#6b7280' ),
		);
	}

	/**
	 * Share links for the current post: optional label (with a share symbol),
	 * then one button per picked network, in the chosen skin and layout.
	 *
	 * @param array $settings Prepared settings.
	 * @return string
	 */
	public static function share_html( array $settings ) {
		$raw   = get_permalink();
		$repl  = array(
			'{url}'   => rawurlencode( $raw ),
			'{title}' => rawurlencode( wp_strip_all_tags( get_the_title() ) ),
			'{raw}'   => $raw,
		);
		$all   = self::share_networks();
		$pick  = array_filter( (array) ( $settings['share_net'] ?? array() ) );
		$pick  = $pick ? $pick : array( 'facebook', 'x', 'linkedin', 'pinterest', 'email' );
		$tip   = 'yes' === ( $settings['sh_tip'] ?? '' );
		$links = '';
		$first = true;
		foreach ( $pick as $key ) {
			if ( ! isset( $all[ $key ] ) ) {
				continue;
			}
			list( $name, $href, $path, $brand ) = $all[ $key ];
			$copy   = 'copy' === $key;
			$label  = ( $first && 'yes' === ( $settings['share_name'] ?? '' ) ) ? '<span>' . esc_html( $name ) . '</span>' : '';
			$aria   = $copy ? __( 'Copy link', 'shelfgrid' ) : sprintf( /* translators: %s: network name */ __( 'Share on %s', 'shelfgrid' ), $name );
			$links .= '<a class="sgb-link is-' . esc_attr( $key ) . '" href="' . esc_url( strtr( $href, $repl ) ) . '"'
				. ( $copy ? ' data-sgb-copy="' . esc_attr__( 'Copied!', 'shelfgrid' ) . '"' : ( 'email' === $key ? '' : ' target="_blank" rel="noopener noreferrer nofollow"' ) )
				. ' style="--sgb-brand:' . esc_attr( $brand ) . '" aria-label="' . esc_attr( $aria ) . '"' . ( $tip ? ' data-tip="' . esc_attr( $name ) . '"' : '' ) . '>'
				. '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="' . $path . '"/></svg>' . $label . '</a>';
			$first  = false;
			if ( $copy ) {
				wp_enqueue_script( 'shelfgrid-blog-post-share' );
			}
		}

		$skin   = in_array( $settings['sh_skin'] ?? '', array( 'brand', 'brand_icon', 'outline' ), true ) ? $settings['sh_skin'] : 'custom';
		$layout = 'vertical' === ( $settings['sh_layout'] ?? '' ) ? 'vertical' : 'horizontal';
		$pos    = in_array( $settings['sh_tip_pos'] ?? '', array( 'bottom', 'left', 'right' ), true ) ? $settings['sh_tip_pos'] : 'top';
		$list   = 'sgb-pm-links is-skin-' . $skin . ( $tip ? ' has-tip tip-' . $pos : '' ) . ( 'yes' === ( $settings['sh_fade'] ?? '' ) ? ' is-fade' : '' );

		$text  = trim( (string) ( $settings['share_label'] ?? '' ) );
		$icon  = 'yes' === ( $settings['sh_licon'] ?? '' ) ? '<svg class="sgb-pm-share-ico" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18 16a3 3 0 0 0-2.4 1.2l-6.7-3.4a3 3 0 0 0 0-1.6l6.7-3.4A3 3 0 1 0 15 7l-6.7 3.4a3 3 0 1 0 0 3.2L15 17a3 3 0 1 0 3-1z"/></svg>' : '';
		$label = ( '' !== $text || $icon ) ? '<span class="sgb-pm-label">' . $icon . ( '' !== $text ? '<span>' . esc_html( $text ) . '</span>' : '' ) . '</span>' : '';

		return '<div class="sgb-pm-share is-' . $layout . '">' . $label . '<div class="' . esc_attr( $list ) . '">' . $links . '</div></div>';
	}

	/**
	 * Every tag of the current post, after the label.
	 *
	 * @param array $settings Prepared settings.
	 * @return string
	 */
	public static function tags_html( array $settings ) {
		$tags = get_the_tags();
		if ( ! $tags ) {
			return '';
		}
		$out  = '<div class="sgb-pm-tags">';
		$text = trim( (string) ( $settings['tags_label'] ?? '' ) );
		if ( '' !== $text ) {
			$out .= '<span class="sgb-pm-label">' . esc_html( $text ) . '</span>';
		}
		foreach ( $tags as $tag ) {
			$out .= '<a class="sgb-pm-tag sgb-link" href="' . esc_url( get_tag_link( $tag ) ) . '" rel="tag">' . esc_html( $tag->name ) . '</a>';
		}
		return $out . '</div>';
	}
}
