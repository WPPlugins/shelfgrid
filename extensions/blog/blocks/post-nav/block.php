<?php
/**
 * Post Navigation block — links to the previous and / or next post of the
 * viewed post, each with a small label, thumbnail and title. For
 * single-post templates; in the editor it uses the "Preview post".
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

class Post_Nav_Block extends Block_Base {

	public function get_name() {
		return 'post-nav';
	}

	public function get_title() {
		return 'Post Navigation (ShelfGrid)';
	}

	public function get_icon() {
		return 'leftright';
	}

	public function get_description() {
		return 'Previous / next article links for single-post templates.';
	}

	public function get_keywords() {
		return array( 'previous', 'next', 'navigation', 'post', 'single', 'magazine', 'shelfgrid' );
	}

	protected function register_controls() {

		$this->start_controls_section(
			'section_content',
			array(
				'label' => 'Content',
				'tab'   => Controls::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show',
			array(
				'label'   => 'Show',
				'type'    => Controls::SELECT,
				'default' => 'both',
				'options' => array(
					'both' => 'Previous and next',
					'prev' => 'Previous only',
					'next' => 'Next only',
				),
			)
		);

		$this->add_control(
			'same_cat',
			array(
				'label' => 'Only posts in the same category',
				'type'  => Controls::SWITCHER,
			)
		);

		$this->add_control(
			'thumb',
			array(
				'label'   => 'Thumbnail',
				'type'    => Controls::SWITCHER,
				'default' => 'yes',
			)
		);

		$this->add_control(
			'prev_label',
			array(
				'label'   => 'Previous label',
				'type'    => Controls::TEXT,
				'default' => 'Previous Article',
			)
		);

		$this->add_control(
			'next_label',
			array(
				'label'   => 'Next label',
				'type'    => Controls::TEXT,
				'default' => 'Next Article',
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
			'section_layout',
			array(
				'label' => 'Layout',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'col_gap',
			array(
				'label'      => 'Gap between the links',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array( 'size' => 30, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-pnav' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'pad',
			array(
				'label'      => 'Padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px' ),
				'selectors'  => array( '{{WRAPPER}} .sgb-pnav' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'bd_clr',
			array(
				'label'     => 'Top and bottom line color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pnav' => 'border-top: 1px solid {{VALUE}}; border-bottom: 1px solid {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'th_sz',
			array(
				'label'      => 'Thumbnail size',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array( 'size' => 48, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 24, 'max' => 160 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-pnav-thumb' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'th_rad',
			array(
				'label'      => 'Thumbnail radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', '%' ),
				'default'    => array( 'size' => 50, 'unit' => '%' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-pnav-thumb' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'th_gap',
			array(
				'label'      => 'Thumbnail to title',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array( 'size' => 12, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-pnav-body' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'lb_gap',
			array(
				'label'      => 'Label to title',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array( 'size' => 8, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-pnav-label' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_text',
			array(
				'label' => 'Label and title',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'lb_typ',
				'label'    => 'Label typography',
				'selector' => '{{WRAPPER}} .sgb-pnav-label',
			)
		);

		$this->add_control(
			'lb_clr',
			array(
				'label'     => 'Label color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pnav-label' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'tt_typ',
				'label'    => 'Title typography',
				'selector' => '{{WRAPPER}} .sgb-pnav-title',
			)
		);

		$this->add_control(
			'tt_clr',
			array(
				'label'     => 'Title color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pnav-title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'tt_hclr',
			array(
				'label'     => 'Title hover color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pnav-item:hover .sgb-pnav-title' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}
}
