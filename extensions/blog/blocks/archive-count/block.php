<?php
/**
 * Archive Count block — the number of posts in the archive being viewed, as a
 * big number with a label ("36 Articles"), like Foxiz's author header
 * (.bio-count-posts). Dynamic: author pages count the author's published
 * posts, category / tag / taxonomy pages the term's posts, search / date /
 * other archives the query's total, the blog page every published post. In a
 * single-post template it can count the post author's posts instead.
 *
 * Editor and template previews: the latest post's author (author source, or
 * an author template) or the biggest category.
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

class Archive_Count_Block extends Block_Base {

	public function get_name() {
		return 'archive-count';
	}

	public function get_title() {
		return 'Archive Count (ShelfGrid)';
	}

	public function get_icon() {
		return 'chart-bar';
	}

	public function get_description() {
		return 'How many posts the viewed archive has (author, category, tag, search, date), as a big number and a label.';
	}

	public function get_keywords() {
		return array( 'archive', 'count', 'posts', 'articles', 'author', 'counter', 'number', 'magazine', 'shelfgrid' );
	}

	/**
	 * Post count for the settings: the viewed archive, or the viewed post's author.
	 *
	 * @param array $settings Prepared settings.
	 * @return int
	 */
	public static function count( array $settings ) {
		$editor = \SHELFGRID_BC\Plugin::is_editor_preview();
		$source = (string) ( $settings['source'] ?? 'archive' );

		$author_count = static function ( $user_id ) {
			return $user_id ? (int) count_user_posts( (int) $user_id, 'post', true ) : 0;
		};
		$latest_author = static function () {
			$p = get_posts( array( 'numberposts' => 1, 'suppress_filters' => false ) );
			return $p ? (int) $p[0]->post_author : 0;
		};

		if ( 'post_author' === $source ) {
			$post = ! $editor && is_singular() ? get_post() : null;
			return $author_count( $post ? (int) $post->post_author : $latest_author() );
		}

		if ( ! $editor ) {
			if ( is_author() ) {
				return $author_count( (int) get_queried_object_id() );
			}
			if ( is_category() || is_tag() || is_tax() ) {
				$term = get_queried_object();
				return $term instanceof \WP_Term ? (int) $term->count : 0;
			}
			if ( is_home() ) {
				return (int) wp_count_posts( 'post' )->publish;
			}
			if ( is_archive() || is_search() ) {
				global $wp_query;
				return (int) $wp_query->found_posts;
			}
		}

		// Previews: an author template (or Preview as = author) shows the latest post's author.
		if ( 'author' === ( $settings['preview'] ?? '' ) ) {
			return $author_count( $latest_author() );
		}
		return (int) Archive_Title_Block::archive( $settings )[2];
	}

	/**
	 * The number as printed: plain (1,234) or short (1.2K).
	 *
	 * @param int    $n      Count.
	 * @param string $format plain | short.
	 * @return string
	 */
	public static function format( $n, $format ) {
		if ( 'short' === $format && $n >= 1000 ) {
			$units = array( 1000000000 => 'B', 1000000 => 'M', 1000 => 'K' );
			foreach ( $units as $div => $unit ) {
				if ( $n >= $div ) {
					$v = $n / $div;
					return rtrim( rtrim( number_format_i18n( $v, $v < 10 ? 1 : 0 ), '0' ), '.' ) . $unit;
				}
			}
		}
		return number_format_i18n( $n );
	}

	protected function register_controls() {

		$this->start_controls_section(
			'section_content',
			array(
				'label' => 'Count',
				'tab'   => Controls::TAB_CONTENT,
			)
		);

		$this->add_control(
			'source',
			array(
				'label'       => 'Count',
				'type'        => Controls::SELECT,
				'default'     => 'archive',
				'options'     => array(
					'archive'     => 'Posts of the viewed archive',
					'post_author' => 'Posts by the viewed post\'s author (single templates)',
				),
				'description' => 'The viewed archive: an author\'s published posts, a category\'s or tag\'s posts, the results of a search or date archive.',
			)
		);

		$this->add_control(
			'singular',
			array(
				'label'   => 'Label for 1',
				'type'    => Controls::TEXT,
				'default' => 'Article',
			)
		);

		$this->add_control(
			'plural',
			array(
				'label'   => 'Label',
				'type'    => Controls::TEXT,
				'default' => 'Articles',
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => 'Layout',
				'type'    => Controls::SELECT,
				'default' => 'stack',
				'options' => array(
					'stack'  => 'Number above the label',
					'inline' => 'Number beside the label',
				),
			)
		);

		$this->add_control(
			'format',
			array(
				'label'   => 'Number format',
				'type'    => Controls::SELECT,
				'default' => 'plain',
				'options' => array(
					'plain' => '1,234',
					'short' => '1.2K',
				),
			)
		);

		$this->add_control(
			'hide_zero',
			array(
				'label'       => 'Hide when 0',
				'type'        => Controls::SWITCHER,
				'description' => 'Prints nothing for an archive without posts.',
			)
		);

		$this->add_control(
			'preview',
			array(
				'label'       => 'Preview as',
				'type'        => Controls::SELECT,
				'default'     => 'term',
				'options'     => array(
					'term'   => 'The biggest category',
					'author' => 'The latest post\'s author',
				),
				'description' => 'What the editor and the template\'s own preview count. On the site it is always the viewed archive.',
				'condition'   => array( 'source' => 'archive' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => 'Count',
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
					'right'  => array(
						'title' => 'Right',
						'icon'  => 'editor-alignright',
					),
				),
				'selectors' => array( '{{WRAPPER}} .sgb-ac' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'n_typ',
				'label'    => 'Number typography',
				'selector' => '{{WRAPPER}} .sgb-ac-num',
			)
		);

		$this->add_control(
			'n_clr',
			array(
				'label'     => 'Number color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-ac-num' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'      => 'l_typ',
				'label'     => 'Label typography',
				'selector'  => '{{WRAPPER}} .sgb-ac-label',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'l_clr',
			array(
				'label'     => 'Label color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-ac-label' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => 'Number to label',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'separator'  => 'before',
				'selectors'  => array(
					'{{WRAPPER}} .sgb-ac--stack .sgb-ac-label'  => 'margin-top: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .sgb-ac--inline .sgb-ac-label' => 'margin-left: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'divider',
			array(
				'label'       => 'Divider color',
				'type'        => Controls::COLOR,
				'description' => 'A vertical rule at the left, e.g. beside an author header.',
				'selectors'   => array( '{{WRAPPER}} .sgb-ac' => 'border-left: 1px solid {{VALUE}}; padding-left: var(--sgb-ac-pad, 20px);' ),
			)
		);

		$this->add_responsive_control(
			'div_pad',
			array(
				'label'      => 'Divider to number',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'condition'  => array( 'divider!' => '' ),
				'selectors'  => array( '{{WRAPPER}} .sgb-ac' => '--sgb-ac-pad: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}
}
