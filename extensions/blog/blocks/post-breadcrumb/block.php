<?php
/**
 * Breadcrumb block — Home › Category › Post title for the viewed post (or
 * page, archive, search), with the separator, link and current-item look
 * styled from the Inspector. In the editor it shows the "Preview post".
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

class Breadcrumb_Block extends Block_Base {

	public function get_name() {
		return 'post-breadcrumb';
	}

	public function get_title() {
		return 'Breadcrumb (ShelfGrid)';
	}

	public function get_icon() {
		return 'arrow-right-alt2';
	}

	public function get_description() {
		return 'Home › Category › Title trail for posts, pages and archives.';
	}

	public function get_keywords() {
		return array( 'breadcrumb', 'trail', 'navigation', 'path', 'single', 'magazine', 'shelfgrid' );
	}

	/**
	 * Trail items: [ label, url ] pairs; the last one has no url.
	 *
	 * @param array $settings Prepared settings.
	 * @return array
	 */
	public static function trail( array $settings ) {
		$items = array( array( (string) ( $settings['home'] ?? '' ) ?: __( 'Home', 'shelfgrid' ), home_url( '/' ) ) );
		$title = 'yes' === ( $settings['show_title'] ?? 'yes' );

		$post_id = Post_Meta_Block::current_post_id( $settings );
		$single  = $post_id && ( is_singular() || \SHELFGRID_BC\Plugin::is_editor_preview() || 'shelfgrid_template' === get_post_type() );

		if ( $single && 'post' === get_post_type( $post_id ) ) {
			$cats = get_the_category( $post_id );
			if ( $cats ) {
				$cat = $cats[0];
				foreach ( array_reverse( get_ancestors( $cat->term_id, 'category' ) ) as $parent ) {
					$items[] = array( get_cat_name( $parent ), get_category_link( $parent ) );
				}
				$items[] = array( $cat->name, get_category_link( $cat ) );
			}
			if ( $title ) {
				$items[] = array( get_the_title( $post_id ), '' );
			}
		} elseif ( $single ) {
			foreach ( array_reverse( get_post_ancestors( $post_id ) ) as $parent ) {
				$items[] = array( get_the_title( $parent ), get_permalink( $parent ) );
			}
			if ( $title ) {
				$items[] = array( get_the_title( $post_id ), '' );
			}
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$items[] = array( single_term_title( '', false ), '' );
		} elseif ( is_author() ) {
			$items[] = array( get_the_author_meta( 'display_name', (int) get_query_var( 'author' ) ), '' );
		} elseif ( is_search() ) {
			/* translators: %s: search terms. */
			$items[] = array( sprintf( __( 'Search: %s', 'shelfgrid' ), get_search_query() ), '' );
		} elseif ( is_archive() ) {
			$items[] = array( wp_strip_all_tags( get_the_archive_title() ), '' );
		}

		return $items;
	}

	protected function register_controls() {

		$this->start_controls_section(
			'section_content',
			array(
				'label' => 'Breadcrumb',
				'tab'   => Controls::TAB_CONTENT,
			)
		);

		$this->add_control(
			'home',
			array(
				'label'   => 'Home label',
				'type'    => Controls::TEXT,
				'default' => 'Home',
			)
		);

		$this->add_control(
			'home_icon',
			array(
				'label' => 'House icon before Home',
				'type'  => Controls::SWITCHER,
			)
		);

		$this->add_control(
			'sep',
			array(
				'label'   => 'Separator',
				'type'    => Controls::SELECT,
				'default' => 'chevron',
				'options' => array(
					'chevron' => '›',
					'double'  => '»',
					'slash'   => '/',
					'dot'     => '•',
					'arrow'   => '→',
				),
			)
		);

		$this->add_control(
			'show_title',
			array(
				'label'   => 'Show the post title last',
				'type'    => Controls::SWITCHER,
				'default' => 'yes',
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

		$this->start_controls_section(
			'section_style',
			array(
				'label' => 'Breadcrumb',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'justify',
			array(
				'label'     => 'Alignment',
				'type'      => Controls::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => 'Left',
						'icon'  => 'editor-alignleft',
					),
					'center'     => array(
						'title' => 'Center',
						'icon'  => 'editor-aligncenter',
					),
					'flex-end'   => array(
						'title' => 'Right',
						'icon'  => 'editor-alignright',
					),
				),
				'selectors' => array( '{{WRAPPER}} .sgb-crumbs' => 'justify-content: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => 'Gap',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array( 'size' => 8, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-crumbs' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'typ',
				'label'    => 'Typography',
				'selector' => '{{WRAPPER}} .sgb-crumbs',
			)
		);

		$this->add_control(
			'lnk_clr',
			array(
				'label'     => 'Link color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-crumbs a' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'lnk_hclr',
			array(
				'label'     => 'Link hover color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-crumbs a:hover' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'cur_clr',
			array(
				'label'     => 'Current item color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-crumb-current' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'sep_clr',
			array(
				'label'     => 'Separator color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-crumb-sep' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'cur_max',
			array(
				'label'       => 'Current item max width',
				'type'        => Controls::SLIDER,
				'size_units'  => array( 'px', '%' ),
				'range'       => array( 'px' => array( 'min' => 80, 'max' => 800 ) ),
				'description' => 'Long titles are cut with "…" past this width.',
				'selectors'   => array( '{{WRAPPER}} .sgb-crumb-current' => 'max-width: {{SIZE}}{{UNIT}}; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;' ),
			)
		);

		$this->end_controls_section();
	}
}
