<?php
/**
 * Archive Title block — the name of the archive being viewed (category,
 * tag, author, date, search) for Theme Builder archive templates: an
 * optional label before it ("Browsing:"), the post count and the term
 * description. In the editor it shows the "Preview term".
 *
 * @package SHELFGRID
 */

namespace SHELFGRID_BLOG\Blocks;

use SHELFGRID_BLOG\Blog_Block_Base as Block_Base;
use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Archive_Title_Block extends Block_Base {

	public function get_name() {
		return 'archive-title';
	}

	public function get_title() {
		return 'Archive Title (ShelfGrid)';
	}

	public function get_icon() {
		return 'category';
	}

	public function get_description() {
		return 'The category, tag, author, date or search being viewed — for archive templates.';
	}

	public function get_keywords() {
		return array( 'archive', 'category', 'tag', 'title', 'browsing', 'magazine', 'shelfgrid' );
	}

	/**
	 * [ title, description, post count ] of the archive being viewed, or of the
	 * Preview term in the editor and outside archives.
	 *
	 * @param array $settings Prepared settings.
	 * @return array
	 */
	public static function archive( array $settings ) {
		$editor = \SHELFGRID_BC\Plugin::is_editor_preview();
		if ( ! $editor && ( is_category() || is_tag() || is_tax() ) ) {
			$term = get_queried_object();
			return array( single_term_title( '', false ), term_description(), $term instanceof \WP_Term ? (int) $term->count : 0 );
		}
		if ( ! $editor && is_author() ) {
			$id = (int) get_queried_object_id();
			return array( get_the_author_meta( 'display_name', $id ), get_the_author_meta( 'description', $id ), (int) count_user_posts( $id ) );
		}
		if ( ! $editor && is_search() ) {
			global $wp_query;
			return array( get_search_query(), '', (int) $wp_query->found_posts );
		}
		if ( ! $editor && is_archive() ) {
			global $wp_query;
			return array( wp_strip_all_tags( get_the_archive_title() ), '', (int) $wp_query->found_posts );
		}
		// The posts page (Settings → Reading): its own title and excerpt, and every published post.
		if ( ! $editor && is_home() ) {
			$page = (int) get_option( 'page_for_posts' );
			$name = $page ? get_the_title( $page ) : get_bloginfo( 'name' );
			$desc = $page ? get_post_field( 'post_excerpt', $page ) : get_bloginfo( 'description' );
			return array( $name, $desc, (int) wp_count_posts()->publish );
		}
		$term = get_term( absint( $settings['prev_term'] ?? 0 ), 'category' );
		if ( ! $term instanceof \WP_Term ) {
			$terms = get_terms( array( 'taxonomy' => 'category', 'number' => 1, 'orderby' => 'count', 'order' => 'DESC' ) );
			$term  = $terms && ! is_wp_error( $terms ) ? $terms[0] : null;
		}
		return $term ? array( $term->name, term_description( $term ), (int) $term->count ) : array( '', '', 0 );
	}

	protected function register_controls() {

		$this->start_controls_section(
			'section_content',
			array(
				'label' => 'Archive title',
				'tab'   => Controls::TAB_CONTENT,
			)
		);

		$this->add_control(
			'label',
			array(
				'label'       => 'Label before the title',
				'type'        => Controls::TEXT,
				'default'     => '',
				'placeholder' => 'e.g. Browsing:',
			)
		);

		$this->add_control(
			'tag',
			array(
				'label'   => 'HTML tag',
				'type'    => Controls::SELECT,
				'default' => 'h1',
				'options' => array(
					'h1'  => 'H1',
					'h2'  => 'H2',
					'div' => 'div',
				),
			)
		);

		$this->add_control(
			'show_count',
			array(
				'label' => 'Post count',
				'type'  => Controls::SWITCHER,
			)
		);

		$this->add_control(
			'count_label',
			array(
				'label'     => 'Count text',
				'type'      => Controls::TEXT,
				'default'   => '%s Articles',
				'condition' => array( 'show_count' => 'yes' ),
			)
		);

		$this->add_control(
			'show_desc',
			array(
				'label' => 'Description',
				'type'  => Controls::SWITCHER,
			)
		);

		$cats = array( '' => 'Biggest category' );
		foreach ( get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'number' => 100 ) ) as $cat ) {
			$cats[ (string) $cat->term_id ] = $cat->name;
		}

		$this->add_control(
			'prev_term',
			array(
				'label'       => 'Preview term',
				'type'        => Controls::SELECT,
				'options'     => $cats,
				'separator'   => 'before',
				'description' => 'Category shown in the editor and in the template\'s own preview.',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => 'Title',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'align',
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
				),
				'selectors' => array( '{{WRAPPER}} .sgb-at' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 't_typ',
				'label'    => 'Title typography',
				'selector' => '{{WRAPPER}} .sgb-at-title',
			)
		);

		$this->add_control(
			't_clr',
			array(
				'label'     => 'Title color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-at-title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'l_clr',
			array(
				'label'     => 'Label color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-at-label' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'bar_clr',
			array(
				'label'       => 'Bar before the title',
				'type'        => Controls::COLOR,
				'description' => 'A vertical accent bar at the left of the title.',
				'selectors'   => array( '{{WRAPPER}} .sgb-at-title' => 'border-left: var(--sgb-at-bar, 3px) solid {{VALUE}}; padding-left: var(--sgb-at-barpad, 12px);' ),
			)
		);

		$this->add_responsive_control(
			'bar_w',
			array(
				'label'      => 'Bar width',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 1, 'max' => 12 ) ),
				'condition'  => array( 'bar_clr!' => '' ),
				'selectors'  => array( '{{WRAPPER}} .sgb-at-title' => '--sgb-at-bar: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'bar_pad',
			array(
				'label'      => 'Bar to text',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'condition'  => array( 'bar_clr!' => '' ),
				'selectors'  => array( '{{WRAPPER}} .sgb-at-title' => '--sgb-at-barpad: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'c_typ',
				'label'    => 'Count typography',
				'selector' => '{{WRAPPER}} .sgb-at-count',
			)
		);

		$this->add_control(
			'c_clr',
			array(
				'label'     => 'Count color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-at-count' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'd_typ',
				'label'    => 'Description typography',
				'selector' => '{{WRAPPER}} .sgb-at-desc',
			)
		);

		$this->add_control(
			'd_clr',
			array(
				'label'     => 'Description color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-at-desc' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => 'Space under the title',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array( 'size' => 8, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-at-title' => 'margin: 0 0 {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}
}
