<?php
/**
 * Post Comments block — the viewed post's approved comments and its comment
 * form (name, email and website side by side under the message), with the
 * heading, fields and button styled from the Inspector. For single-post
 * templates; in the editor it uses the "Preview post".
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

class Post_Comments_Block extends Block_Base {

	public function get_name() {
		return 'post-comments';
	}

	public function get_title() {
		return 'Post Comments (ShelfGrid)';
	}

	public function get_icon() {
		return 'admin-comments';
	}

	public function get_description() {
		return "The viewed post's comments and comment form, for single-post templates.";
	}

	public function get_keywords() {
		return array( 'comments', 'reply', 'form', 'discussion', 'single', 'magazine', 'shelfgrid' );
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
			'list_title',
			array(
				'label'       => 'Comments heading',
				'type'        => Controls::TEXT,
				'default'     => '%s Comments',
				'description' => '%s is the number of comments. Hidden while there are none.',
			)
		);

		$this->add_control(
			'form_title',
			array(
				'label'   => 'Form heading',
				'type'    => Controls::TEXT,
				'default' => 'Leave a Comment',
			)
		);

		$this->add_control(
			'icon',
			array(
				'label'   => 'Speech bubble before the headings',
				'type'    => Controls::SWITCHER,
				'default' => 'yes',
			)
		);

		$this->add_control(
			'button',
			array(
				'label'   => 'Button text',
				'type'    => Controls::TEXT,
				'default' => 'Post Comment',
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

		$this->heading_style();
		$this->list_style();
		$this->field_style();
		$this->button_style();
	}

	private function heading_style() {

		$this->start_controls_section(
			'section_heading',
			array(
				'label' => 'Headings and note',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'hd_typ',
				'label'    => 'Heading typography',
				'selector' => '{{WRAPPER}} .sgb-pcm-heading',
			)
		);

		$this->add_control(
			'hd_clr',
			array(
				'label'     => 'Heading color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pcm-heading' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'hd_mb',
			array(
				'label'      => 'Heading bottom space',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array( 'size' => 12, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-pcm-heading' => 'margin: 0 0 {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'nt_typ',
				'label'    => 'Note typography',
				'selector' => '{{WRAPPER}} .comment-notes, {{WRAPPER}} .logged-in-as, {{WRAPPER}} .comment-form-cookies-consent label',
			)
		);

		$this->add_control(
			'nt_clr',
			array(
				'label'     => 'Note color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .comment-notes, {{WRAPPER}} .logged-in-as, {{WRAPPER}} .comment-form-cookies-consent label' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'sec_gap',
			array(
				'label'      => 'Space between list and form',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array( 'size' => 32, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-pcm' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	private function list_style() {

		$this->start_controls_section(
			'section_list',
			array(
				'label' => 'Comment list',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'cn_typ',
				'label'    => 'Name typography',
				'selector' => '{{WRAPPER}} .comment-author .fn',
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'cm_typ',
				'label'    => 'Date and reply typography',
				'selector' => '{{WRAPPER}} .comment-metadata, {{WRAPPER}} .reply',
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'ct_typ',
				'label'    => 'Text typography',
				'selector' => '{{WRAPPER}} .comment-content',
			)
		);

		$this->add_control(
			'ct_clr',
			array(
				'label'     => 'Text color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pcm-list' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'cl_bd',
			array(
				'label'     => 'Divider color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-pcm-list .comment-body' => 'border-bottom: 1px solid {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'cl_pad',
			array(
				'label'      => 'Comment padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px' ),
				'default'    => array(
					'top'    => 16,
					'right'  => 0,
					'bottom' => 16,
					'left'   => 0,
					'unit'   => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .sgb-pcm-list .comment-body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'cl_av',
			array(
				'label'      => 'Avatar size',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array( 'size' => 40, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 20, 'max' => 96 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-pcm-list .avatar' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	private function field_style() {

		$fields = '{{WRAPPER}} .comment-form input[type="text"], {{WRAPPER}} .comment-form input[type="email"], {{WRAPPER}} .comment-form input[type="url"], {{WRAPPER}} .comment-form textarea';

		$this->start_controls_section(
			'section_fields',
			array(
				'label' => 'Fields',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'f_gap',
			array(
				'label'      => 'Gap',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array( 'size' => 16, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 48 ) ),
				'selectors'  => array( '{{WRAPPER}} .comment-form' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'f_typ',
				'label'    => 'Typography',
				'selector' => $fields,
			)
		);

		$this->add_control(
			'f_clr',
			array(
				'label'     => 'Text color',
				'type'      => Controls::COLOR,
				'selectors' => array( $fields => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'f_bg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'selectors' => array( $fields => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'f_bd',
			array(
				'label'     => 'Border color',
				'type'      => Controls::COLOR,
				'selectors' => array( $fields => 'border: 1px solid {{VALUE}};' ),
			)
		);

		$this->add_control(
			'f_fbd',
			array(
				'label'     => 'Focus border color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .comment-form :is(input, textarea):focus' => 'border-color: {{VALUE}}; outline: none;' ),
			)
		);

		$this->add_responsive_control(
			'f_rad',
			array(
				'label'     => 'Radius',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors' => array( $fields => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'f_pad',
			array(
				'label'      => 'Padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px' ),
				'default'    => array(
					'top'    => 10,
					'right'  => 14,
					'bottom' => 10,
					'left'   => 14,
					'unit'   => 'px',
				),
				'selectors'  => array( $fields => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'f_ta_h',
			array(
				'label'      => 'Message height',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array( 'size' => 160, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 60, 'max' => 400 ) ),
				'selectors'  => array( '{{WRAPPER}} .comment-form textarea' => 'height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	private function button_style() {

		$btn = '{{WRAPPER}} .comment-form .submit';

		$this->start_controls_section(
			'section_button',
			array(
				'label' => 'Button',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'b_typ',
				'label'    => 'Typography',
				'selector' => $btn,
			)
		);

		$this->start_controls_tabs( 'b_tabs' );

		$this->start_controls_tab( 'b_tab_n', array( 'label' => 'Normal' ) );

		$this->add_control(
			'b_clr',
			array(
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'selectors' => array( $btn => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'b_bg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'selectors' => array( $btn => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'b_tab_h', array( 'label' => 'Hover' ) );

		$this->add_control(
			'b_hclr',
			array(
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'selectors' => array( $btn . ':hover' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'b_hbg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'selectors' => array( $btn . ':hover' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'b_pad',
			array(
				'label'      => 'Padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px' ),
				'separator'  => 'before',
				'default'    => array(
					'top'    => 10,
					'right'  => 24,
					'bottom' => 10,
					'left'   => 24,
					'unit'   => 'px',
				),
				'selectors'  => array( $btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'b_rad',
			array(
				'label'     => 'Radius',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array( $btn => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}
}
