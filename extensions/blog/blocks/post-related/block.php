<?php
/**
 * Related Posts block — posts sharing the viewed post's category, tags or
 * author (the viewed post left out), as image-top cards or image-beside
 * rows. Card meta comes from the shared meta list, so titles, meta and
 * badges style like every other News Element Magazine card. For single-post
 * templates; in the editor it uses the "Preview post".
 *
 * @package SHELFGRID
 */

namespace SHELFGRID_BLOG\Blocks;

use SHELFGRID_BLOG\Blog_Block_Base as Block_Base;
use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Repeater;
use SHELFGRID_BLOG\Khobish_Helper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Post_Related_Block extends Block_Base {

	public function get_name() {
		return 'post-related';
	}

	public function get_title() {
		return 'Related Posts (ShelfGrid)';
	}

	public function get_icon() {
		return 'screenoptions';
	}

	public function get_description() {
		return 'Posts from the same category, tags or author as the viewed post.';
	}

	public function get_keywords() {
		return array( 'related', 'similar', 'more', 'you may like', 'single', 'magazine', 'shelfgrid' );
	}

	/**
	 * Related posts of $post_id.
	 *
	 * @param int   $post_id  Viewed post.
	 * @param array $settings Prepared settings.
	 * @return \WP_Post[]
	 */
	public static function related( $post_id, array $settings ) {
		$args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, (int) ( $settings['count'] ?? 3 ) ) + 1, // One extra: the viewed post is dropped below.
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);

		switch ( $settings['by'] ?? 'category' ) {
			case 'tag':
				$ids = wp_get_post_tags( $post_id, array( 'fields' => 'ids' ) );
				if ( $ids ) {
					$args['tag__in'] = $ids;
				}
				break;
			case 'author':
				$args['author'] = (int) get_post_field( 'post_author', $post_id );
				break;
			case 'latest':
				break;
			default:
				$ids = wp_get_post_categories( $post_id );
				if ( $ids ) {
					$args['category__in'] = $ids;
				}
		}

		$order = $settings['orderby'] ?? 'date';
		if ( 'rand' === $order ) {
			$args['orderby'] = 'rand';
		} elseif ( 'comment_count' === $order ) {
			$args['orderby'] = 'comment_count';
		} elseif ( 'modified' === $order ) {
			$args['orderby'] = 'modified';
		}

		$posts = array_filter( get_posts( $args ), static fn( $p ) => (int) $p->ID !== (int) $post_id );
		return array_slice( array_values( $posts ), 0, $args['posts_per_page'] - 1 );
	}

	protected function register_controls() {
		$this->content_controls();
		$this->style_controls();
	}

	private function content_controls() {

		$this->start_controls_section(
			'section_query',
			array(
				'label' => 'Posts',
				'tab'   => Controls::TAB_CONTENT,
			)
		);

		$this->add_control(
			'by',
			array(
				'label'   => 'Related by',
				'type'    => Controls::SELECT,
				'default' => 'category',
				'options' => array(
					'category' => 'Same category',
					'tag'      => 'Same tags',
					'author'   => 'Same author',
					'latest'   => 'Latest posts',
				),
			)
		);

		$this->add_control(
			'count',
			array(
				'label'   => 'Number of posts',
				'type'    => Controls::NUMBER,
				'default' => 3,
				'min'     => 1,
				'max'     => 12,
			)
		);

		$this->add_control(
			'orderby',
			array(
				'label'   => 'Order',
				'type'    => Controls::SELECT,
				'default' => 'date',
				'options' => array(
					'date'          => 'Newest',
					'modified'      => 'Last updated',
					'comment_count' => 'Most commented',
					'rand'          => 'Random',
				),
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'meta',
			array(
				'label'   => 'Post meta',
				'type'    => Controls::SELECT,
				'options' => Khobish_Helper::magnews_meta_fields(),
			)
		);

		$this->add_control(
			'metaf',
			array(
				'label'       => 'Post meta',
				'type'        => Controls::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{ meta }}',
				'separator'   => 'before',
				'default'     => array(
					array(
						'_id'  => 'meta1',
						'meta' => 'cat',
					),
					array(
						'_id'  => 'meta2',
						'meta' => 'title',
					),
					array(
						'_id'  => 'meta3',
						'meta' => 'time',
					),
				),
			)
		);

		$this->add_control(
			'exc_len',
			array(
				'label'   => 'Excerpt length (words)',
				'type'    => Controls::NUMBER,
				'default' => 16,
			)
		);

		$this->add_control(
			'imgf',
			array(
				'label'   => 'Image size',
				'type'    => Controls::SELECT,
				'default' => 'medium_large',
				'options' => Khobish_Helper::ae_image_size_choose(),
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
				'description' => 'Shown in the editor and in the template\'s own preview.',
			)
		);

		$this->end_controls_section();
	}

	private function style_controls() {

		$this->start_controls_section(
			'section_layout',
			array(
				'label' => 'Layout',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => 'Cards',
				'type'    => Controls::SELECT,
				'default' => 'grid',
				'options' => array(
					'grid'    => 'Image above the text',
					'list'    => 'Image beside the text',
					'overlay' => 'Text over the image',
					'text'    => 'Text only',
				),
			)
		);

		$this->add_responsive_control(
			'cols',
			array(
				'label'          => 'Columns',
				'type'           => Controls::SLIDER,
				'default'        => array( 'size' => 3, 'unit' => '' ),
				'tablet_default' => array( 'size' => 2, 'unit' => '' ),
				'mobile_default' => array( 'size' => 1, 'unit' => '' ),
				'range'          => array( '' => array( 'min' => 1, 'max' => 6 ) ),
				'selectors'      => array( '{{WRAPPER}} .sgb-rel' => 'grid-template-columns: repeat({{SIZE}}, minmax(0, 1fr));' ),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => 'Gap',
				'type'       => Controls::GAPS,
				'size_units' => array( 'px' ),
				'default'    => array(
					'row'      => '24',
					'column'   => '24',
					'unit'     => 'px',
					'isLinked' => true,
				),
				'selectors'  => array( '{{WRAPPER}} .sgb-rel' => 'gap: {{ROW}}{{UNIT}} {{COLUMN}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'img_h',
			array(
				'label'          => 'Image height',
				'type'           => Controls::SLIDER,
				'size_units'     => array( 'px' ),
				'default'        => array( 'size' => 180, 'unit' => 'px' ),
				'range'          => array( 'px' => array( 'min' => 40, 'max' => 600 ) ),
				'selectors'      => array( '{{WRAPPER}} .sgb-rel-thumb' => 'height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'img_w',
			array(
				'label'      => 'Image width (beside the text)',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', '%' ),
				'default'    => array( 'size' => 100, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 40, 'max' => 400 ) ),
				'condition'  => array( 'layout' => 'list' ),
				'selectors'  => array( '{{WRAPPER}} .is-list .sgb-rel-thumb' => 'width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'img_rad',
			array(
				'label'      => 'Image radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-rel-thumb' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'txt_gap',
			array(
				'label'      => 'Image to text',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array( 'size' => 12, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-rel-item' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'cnt_pd',
			array(
				'label'      => 'Text padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px' ),
				'selectors'  => array( '{{WRAPPER}} .sgb-rel-item .excerpt-wrap' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'card_bg',
			array(
				'label'     => 'Card background',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-rel-item' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'card_rad',
			array(
				'label'      => 'Card radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-rel-item' => 'border-radius: {{SIZE}}{{UNIT}}; overflow: hidden;' ),
			)
		);

		$this->add_control(
			'row_bd',
			array(
				'label'     => 'Line under each post',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-rel-item' => 'border-bottom: 1px solid {{VALUE}}; padding-bottom: var(--sgb-rel-rowpad, 16px);' ),
			)
		);

		$this->add_control(
			'shade',
			array(
				'label'     => 'Shade under the text (over the image)',
				'type'      => Controls::COLOR,
				'default'   => '#000000b3',
				'condition' => array( 'layout' => 'overlay' ),
				'selectors' => array( '{{WRAPPER}} .is-overlay .sgb-rel-item::after' => 'background: linear-gradient(180deg, transparent 30%, {{VALUE}});' ),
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

		Khobish_Helper::post_title_style( $this, 'st_', '.sgb-rel .sgb-title' );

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

		Khobish_Helper::category_style( $this, '.sgb-rel .cat-bg' );

		$this->end_controls_section();
	}
}
