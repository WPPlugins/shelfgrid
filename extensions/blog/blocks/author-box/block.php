<?php
/**
 * Author Box block — the "About me" card of a personal blog: photo, name,
 * role, bio and location. Pick a site author to use their avatar, display
 * name and biography, or fill the fields to override them. The card itself
 * (background, padding, radius, shadow) comes from the Advanced tab or the
 * container it sits in; social links go in a Social block beside it.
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

class Author_Box_Block extends Block_Base {

	public function get_name() {
		return 'author-box';
	}

	public function get_title() {
		return 'Author Box (ShelfGrid)';
	}

	public function get_icon() {
		return 'admin-users';
	}

	public function get_description() {
		return 'About-me card for a personal blog: photo, name, role, bio and location.';
	}

	public function get_keywords() {
		return array( 'author', 'about', 'bio', 'profile', 'personal', 'blog', 'magazine', 'shelfgrid' );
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
			'section_author',
			array(
				'label' => 'Author',
				'tab'   => Controls::TAB_CONTENT,
			)
		);

		$users = array(
			''     => 'None (fields only)',
			'post'    => 'Author of the viewed post (single templates)',
			'archive' => 'Author of the viewed archive (author templates)',
		);
		foreach ( get_users( array( 'capability' => array( 'edit_posts' ), 'fields' => array( 'ID', 'display_name' ), 'number' => 100 ) ) as $u ) {
			$users[ (string) $u->ID ] = $u->display_name;
		}

		$this->add_control(
			'user',
			array(
				'label'       => 'Site author',
				'type'        => Controls::SELECT,
				'options'     => $users,
				'description' => 'Supplies the photo (avatar), name and bio when those fields are empty.',
			)
		);

		$this->add_control(
			'photo',
			array(
				'label' => 'Photo',
				'type'  => Controls::MEDIA,
			)
		);

		$this->add_control(
			'name',
			array(
				'label' => 'Name',
				'type'  => Controls::TEXT,
			)
		);

		$this->add_control(
			'name_link',
			array(
				'label'       => 'Link name to the author archive',
				'type'        => Controls::SWITCHER,
				'default'     => 'yes',
				'description' => 'Needs a Site author.',
			)
		);

		$this->add_control(
			'role',
			array(
				'label'       => 'Role',
				'type'        => Controls::TEXT,
				'placeholder' => 'e.g. Reflective blogger',
			)
		);

		$this->add_control(
			'bio',
			array(
				'label' => 'Bio',
				'type'  => Controls::TEXTAREA,
			)
		);

		$this->add_control(
			'location',
			array(
				'label'       => 'Location',
				'type'        => Controls::TEXT,
				'placeholder' => 'e.g. Paris, France',
			)
		);

		$this->add_control(
			'loc_pos',
			array(
				'label'   => 'Location position',
				'type'    => Controls::SELECT,
				'default' => 'bottom',
				'options' => array(
					'bottom' => 'Under the bio',
					'id'     => 'Under the name and role',
				),
			)
		);

		$this->add_control(
			'headline',
			array(
				'label'       => 'Headline',
				'type'        => Controls::TEXTAREA,
				'description' => 'A statement between the name and the bio. <em> and <br> are kept.',
			)
		);

		$this->add_control(
			'hl_tag',
			array(
				'label'     => 'Headline tag',
				'type'      => Controls::SELECT,
				'default'   => 'h2',
				'options'   => array(
					'h1' => 'H1',
					'h2' => 'H2',
					'h3' => 'H3',
					'p'  => 'Paragraph',
				),
				'condition' => array( 'headline!' => '' ),
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => 'Photo',
				'type'    => Controls::CHOOSE,
				'toggle'  => false,
				'default' => 'row',
				'options' => array(
					'row'    => array(
						'title' => 'Beside the name',
						'icon'  => 'align-left',
					),
					'column' => array(
						'title' => 'Above the name',
						'icon'  => 'align-center',
					),
					'side'   => array(
						'title' => 'Beside all the text (name, role, bio)',
						'icon'  => 'align-justify',
					),
				),
			)
		);

		$this->add_control(
			'role_first',
			array(
				'label'       => 'Role above the name',
				'type'        => Controls::SWITCHER,
				'description' => 'Shows the role as a kicker over the name.',
			)
		);

		$this->add_control(
			'ph_img',
			array(
				'label'       => 'Photo image size',
				'type'        => Controls::SELECT,
				'default'     => 'thumbnail',
				'options'     => Khobish_Helper::ae_image_size_choose(),
				'description' => 'Use a larger size for photos over 150px.',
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
						'icon'  => 'align-left',
					),
					'center' => array(
						'title' => 'Center',
						'icon'  => 'align-center',
					),
					'right'  => array(
						'title' => 'Right',
						'icon'  => 'align-right',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .sgb-ab'         => 'text-align: {{VALUE}};',
					'{{WRAPPER}} .sgb-ab-actions' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* Contact button and social links, in one row under the bio. ---------- */

		$this->start_controls_section(
			'section_contact',
			array(
				'label' => 'Contact and social',
				'tab'   => Controls::TAB_CONTENT,
			)
		);

		$this->add_control(
			'cta_text',
			array(
				'label'       => 'Button text',
				'type'        => Controls::TEXT,
				'placeholder' => 'e.g. Contact me',
				'description' => 'Empty: no button.',
			)
		);

		$this->add_control(
			'cta_url',
			array(
				'label'       => 'Button link',
				'type'        => Controls::URL,
				'placeholder' => 'mailto:hello@example.com',
			)
		);

		$this->add_control(
			'cta_icon',
			array(
				'label' => 'Button icon',
				'type'  => Controls::ICONS,
			)
		);

		$this->add_control(
			'cta_icon_end',
			array(
				'label' => 'Icon after the text',
				'type'  => Controls::SWITCHER,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'icon',
			array(
				'label' => 'Icon',
				'type'  => Controls::ICONS,
			)
		);

		$repeater->add_control(
			'sub',
			array(
				'label'       => 'Label',
				'type'        => Controls::TEXT,
				'description' => 'Read out by screen readers.',
			)
		);

		$repeater->add_control(
			'url',
			array(
				'label'       => 'Link',
				'type'        => Controls::URL,
				'placeholder' => 'https://your-link.com',
			)
		);

		$this->add_control(
			'socials',
			array(
				'label'       => 'Social links',
				'type'        => Controls::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{ sub }}',
				'separator'   => 'before',
				'description' => 'Left empty, the box shows the author\'s Social profiles from their user profile (Global Kit → Extension → Author Extras).',
			)
		);

		$this->end_controls_section();
	}

	/* ------------------------------------------------------------------ */
	/* Style                                                              */
	/* ------------------------------------------------------------------ */

	private function style_controls() {

		/* Photo ------------------------------------------------------------ */

		$this->start_controls_section(
			'section_photo',
			array(
				'label' => 'Photo',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'ph_sz',
			array(
				'label'     => 'Size',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 24, 'max' => 320 ) ),
				'selectors' => array( '{{WRAPPER}} .sgb-ab-photo' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'ph_h',
			array(
				'label'       => 'Height',
				'type'        => Controls::SLIDER,
				'range'       => array( 'px' => array( 'min' => 24, 'max' => 480 ) ),
				'description' => 'Empty: the same as Size (a square photo).',
				'selectors'   => array( '{{WRAPPER}} .sgb-ab .sgb-ab-photo' => 'height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'ph_rad',
			array(
				'label'      => 'Border radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .sgb-ab-photo' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'ph_bd',
			array(
				'label'     => 'Photo border',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-ab-photo' => 'border: var(--sgb-ab-bdw, 2px) solid {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ph_bdw',
			array(
				'label'     => 'Photo border width',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 1, 'max' => 10 ) ),
				'condition' => array( 'ph_bd!' => '' ),
				'selectors' => array( '{{WRAPPER}} .sgb-ab-photo' => '--sgb-ab-bdw: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'ph_gap',
			array(
				'label'     => 'Space to the name',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array(
					'{{WRAPPER}} .sgb-ab-head'                => 'gap: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .sgb-ab--column .sgb-ab-photo' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* Name and role ---------------------------------------------------- */

		$this->start_controls_section(
			'section_name',
			array(
				'label' => 'Name and role',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_control(
			'name_clr',
			array(
				'label'     => 'Name color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-ab-name' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'name_hclr',
			array(
				'label'     => 'Name hover color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} a.sgb-ab-name:hover' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'name_ty',
				'label'    => 'Name typography',
				'selector' => '{{WRAPPER}} .sgb-ab-name',
			)
		);

		$this->add_responsive_control(
			'name_mt',
			array(
				'label'     => 'Space above name',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'condition' => array( 'role_first' => 'yes' ),
				'selectors' => array( '{{WRAPPER}} .sgb-ab-name' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'id_mw',
			array(
				'label'       => 'Text max width',
				'type'        => Controls::SLIDER,
				'range'       => array( 'px' => array( 'min' => 200, 'max' => 1000 ) ),
				'condition'   => array( 'layout' => 'side' ),
				'description' => 'Width of the name, role and bio column beside the photo.',
				'selectors'   => array( '{{WRAPPER}} .sgb-ab-id' => 'max-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'role_clr',
			array(
				'label'     => 'Role color',
				'type'      => Controls::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .sgb-ab-role' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'role_ty',
				'label'    => 'Role typography',
				'selector' => '{{WRAPPER}} .sgb-ab-role',
			)
		);

		$this->add_responsive_control(
			'role_mt',
			array(
				'label'     => 'Space above role',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors' => array( '{{WRAPPER}} .sgb-ab-role' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'role_bg',
			array(
				'label'       => 'Role background',
				'type'        => Controls::COLOR,
				'description' => 'Turns the role into a label.',
				'selectors'   => array( '{{WRAPPER}} .sgb-ab-role' => 'display: inline-block; background: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'role_pd',
			array(
				'label'      => 'Role padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'condition'  => array( 'role_bg!' => '' ),
				'selectors'  => array( '{{WRAPPER}} .sgb-ab-role' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* Headline --------------------------------------------------------- */

		$this->start_controls_section(
			'section_headline',
			array(
				'label'     => 'Headline',
				'tab'       => Controls::TAB_STYLE,
				'condition' => array( 'headline!' => '' ),
			)
		);

		$this->add_control(
			'hl_clr',
			array(
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-ab-headline' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'hl_em_clr',
			array(
				'label'     => 'Emphasis color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-ab-headline em' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'hl_ty',
				'label'    => 'Typography',
				'selector' => '{{WRAPPER}} .sgb-ab-headline',
			)
		);

		$this->add_responsive_control(
			'hl_mt',
			array(
				'label'     => 'Space above',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors' => array( '{{WRAPPER}} .sgb-ab-headline' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'hl_mw',
			array(
				'label'      => 'Max width',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'min' => 200, 'max' => 1400 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-ab-headline' => 'max-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* Bio -------------------------------------------------------------- */

		$this->start_controls_section(
			'section_bio',
			array(
				'label' => 'Bio and location',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_control(
			'bio_clr',
			array(
				'label'     => 'Bio color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-ab-bio' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'bio_ty',
				'label'    => 'Bio typography',
				'selector' => '{{WRAPPER}} .sgb-ab-bio',
			)
		);

		$this->add_responsive_control(
			'bio_mt',
			array(
				'label'     => 'Space above bio',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array( '{{WRAPPER}} .sgb-ab-bio' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'loc_clr',
			array(
				'label'     => 'Location color',
				'type'      => Controls::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .sgb-ab-loc' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'loc_iclr',
			array(
				'label'     => 'Location icon color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-ab-loc svg' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'loc_ty',
				'label'    => 'Location typography',
				'selector' => '{{WRAPPER}} .sgb-ab-loc',
			)
		);

		$this->add_responsive_control(
			'loc_mt',
			array(
				'label'     => 'Space above location',
				'type'      => Controls::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array( '{{WRAPPER}} .sgb-ab-loc' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'bio_mw',
			array(
				'label'      => 'Bio max width',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'min' => 200, 'max' => 1200 ) ),
				'separator'  => 'before',
				'selectors'  => array( '{{WRAPPER}} .sgb-ab-bio' => 'max-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* Contact button and social links ---------------------------------- */

		$this->start_controls_section(
			'section_actions',
			array(
				'label' => 'Button and social links',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'act_mt',
			array(
				'label'     => 'Space above',
				'type'      => Controls::SLIDER,
				'default'   => array( 'size' => 20, 'unit' => 'px' ),
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors' => array( '{{WRAPPER}} .sgb-ab-actions' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'act_gap',
			array(
				'label'     => 'Space between button and links',
				'type'      => Controls::SLIDER,
				'default'   => array( 'size' => 20, 'unit' => 'px' ),
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors' => array( '{{WRAPPER}} .sgb-ab-actions' => 'column-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'cta_hd',
			array(
				'label'     => 'Button',
				'type'      => Controls::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'cta_ty',
				'label'    => 'Typography',
				'selector' => '{{WRAPPER}} .sgb-ab-cta',
			)
		);

		$this->add_responsive_control(
			'cta_pd',
			array(
				'label'      => 'Padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'default'    => array( 'top' => 14, 'right' => 24, 'bottom' => 14, 'left' => 24, 'unit' => 'px', 'isLinked' => false ),
				'selectors'  => array( '{{WRAPPER}} .sgb-ab-cta' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'cta_rad',
			array(
				'label'      => 'Border radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-ab-cta' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'cta_isz',
			array(
				'label'     => 'Icon size',
				'type'      => Controls::SLIDER,
				'default'   => array( 'size' => 16, 'unit' => 'px' ),
				'range'     => array( 'px' => array( 'min' => 8, 'max' => 40 ) ),
				'selectors' => array( '{{WRAPPER}} .sgb-ab-cta svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'cta_igap',
			array(
				'label'     => 'Icon spacing',
				'type'      => Controls::SLIDER,
				'default'   => array( 'size' => 8, 'unit' => 'px' ),
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors' => array( '{{WRAPPER}} .sgb-ab-cta' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->start_controls_tabs( 'cta_tabs' );

		$this->start_controls_tab( 'cta_tab_n', array( 'label' => 'Normal' ) );

		$this->add_control(
			'cta_clr',
			array(
				'label'     => 'Text color',
				'type'      => Controls::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .sgb-ab-cta' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'cta_bg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'default'   => '#111111',
				'selectors' => array( '{{WRAPPER}} .sgb-ab-cta' => 'background: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'cta_bd',
			array(
				'label'     => 'Border color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-ab-cta' => 'border: 1px solid {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'cta_tab_h', array( 'label' => 'Hover' ) );

		$this->add_control(
			'cta_hclr',
			array(
				'label'     => 'Text color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-ab-cta:hover' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'cta_hbg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-ab-cta:hover' => 'background: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'cta_hbd',
			array(
				'label'     => 'Border color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-ab-cta:hover' => 'border-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'soc_hd',
			array(
				'label'     => 'Social links',
				'type'      => Controls::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'soc_box',
			array(
				'label'     => 'Box size',
				'type'      => Controls::SLIDER,
				'default'   => array( 'size' => 44, 'unit' => 'px' ),
				'range'     => array( 'px' => array( 'min' => 20, 'max' => 80 ) ),
				'selectors' => array( '{{WRAPPER}} .sgb-ab-soc a' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'soc_isz',
			array(
				'label'     => 'Icon size',
				'type'      => Controls::SLIDER,
				'default'   => array( 'size' => 18, 'unit' => 'px' ),
				'range'     => array( 'px' => array( 'min' => 8, 'max' => 40 ) ),
				'selectors' => array( '{{WRAPPER}} .sgb-ab-soc svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'soc_gap',
			array(
				'label'     => 'Gap',
				'type'      => Controls::SLIDER,
				'default'   => array( 'size' => 8, 'unit' => 'px' ),
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors' => array( '{{WRAPPER}} .sgb-ab-soc' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'soc_rad',
			array(
				'label'      => 'Border radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-ab-soc a' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->start_controls_tabs( 'soc_tabs' );

		$this->start_controls_tab( 'soc_tab_n', array( 'label' => 'Normal' ) );

		$this->add_control(
			'soc_clr',
			array(
				'label'     => 'Icon color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-ab-soc a' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'soc_bg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-ab-soc a' => 'background: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'soc_bd',
			array(
				'label'     => 'Border color',
				'type'      => Controls::COLOR,
				'default'   => '#d0d0d0',
				'selectors' => array( '{{WRAPPER}} .sgb-ab-soc a' => 'border: 1px solid {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'soc_tab_h', array( 'label' => 'Hover' ) );

		$this->add_control(
			'soc_hclr',
			array(
				'label'     => 'Icon color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-ab-soc a:hover' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'soc_hbg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-ab-soc a:hover' => 'background: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'soc_hbd',
			array(
				'label'     => 'Border color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-ab-soc a:hover' => 'border-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}
}
