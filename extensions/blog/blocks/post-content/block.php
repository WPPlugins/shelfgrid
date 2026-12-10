<?php
/**
 * Post Content block: prints the content of a post. Ported from The Pack's
 * Post Content widget (via webangon-blocks).
 *
 * In the editor it shows the post picked under Content, so the preview matches
 * the choice. On the front end it shows the post being viewed. Paragraphs,
 * headings H1-H5, lists and aligned images are styled from the Style tab.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID_BLOG\Blocks;

use SHELFGRID_BLOG\Blog_Block_Base as Block_Base;
use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;
use SHELFGRID_BC\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Post_Content_Block extends Block_Base {

	public function get_name() {
		return 'post-content';
	}

	public function get_title() {
		return 'Post Content (ShelfGrid)';
	}

	public function get_icon() {
		return 'media-document';
	}

	public function get_description() {
		return 'Shows the content of the post being viewed.';
	}

	public function get_keywords() {
		return array( 'post', 'content', 'article', 'body', 'magazine', 'shelfgrid' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => 'Content', 'tab' => Controls::TAB_CONTENT ) );

		$this->add_control(
			'preview',
			array(
				'label'       => 'Preview post',
				'type'        => Controls::REMOTE_SELECT,
				'endpoint'    => 'posts',
				'searchable'  => true,
				'description' => 'Shown in the editor. On the front end the block shows the post being viewed.',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section( 'paragraph', array( 'label' => 'Paragraph', 'tab' => Controls::TAB_STYLE ) );

		$this->add_control(
			'text_color',
			array(
				'label'     => 'Colour',
				'type'      => Controls::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .sgb-post-content p' => 'color: {{VALUE}};',
					'{{WRAPPER}} .sgb-post-content'   => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'paragraph_typography',
				'label'    => 'Typography',
				'selector' => '{{WRAPPER}} .sgb-post-content',
			)
		);

		$this->add_responsive_control(
			'paragraph_margin',
			array(
				'label'      => 'Margin',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .sgb-post-content p' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		// Drop cap: the first letter of the first paragraph, floated over several lines.
		$dc = '{{WRAPPER}} .sgb-post-content > p:first-of-type::first-letter';

		$this->start_controls_section( 'dropcap_section', array( 'label' => 'Drop cap', 'tab' => Controls::TAB_STYLE ) );

		$this->add_control(
			'dropcap',
			array(
				'label'     => 'Drop cap',
				'type'      => Controls::SWITCHER,
				'selectors' => array( $dc => 'float: left; line-height: 0.85; text-transform: uppercase;' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'      => 'dc_typ',
				'label'     => 'Typography',
				'condition' => array( 'dropcap' => 'yes' ),
				'selector'  => $dc,
			)
		);

		// After Typography, so the size wins over a preset's font size.
		$this->add_responsive_control(
			'dc_size',
			array(
				'label'      => 'Size',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'em', 'px' ),
				'default'    => array( 'size' => 3.6, 'unit' => 'em' ),
				'range'      => array( 'em' => array( 'min' => 1.5, 'max' => 8, 'step' => 0.1 ) ),
				'condition'  => array( 'dropcap' => 'yes' ),
				'selectors'  => array( $dc => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'dc_clr',
			array(
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'condition' => array( 'dropcap' => 'yes' ),
				'selectors' => array( $dc => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'dc_bg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'condition' => array( 'dropcap' => 'yes' ),
				'selectors' => array( $dc => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'dc_pad',
			array(
				'label'      => 'Padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'condition'  => array( 'dropcap' => 'yes' ),
				'selectors'  => array( $dc => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'dc_mr',
			array(
				'label'      => 'Space to the text',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array( 'size' => 10, 'unit' => 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'condition'  => array( 'dropcap' => 'yes' ),
				'selectors'  => array( $dc => 'margin: 4px {{SIZE}}{{UNIT}} 0 0;' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section( 'headings', array( 'label' => 'Headings', 'tab' => Controls::TAB_STYLE ) );

		$this->start_controls_tabs( 'heading_tabs' );
		foreach ( range( 1, 5 ) as $level ) {
			$tag = 'h' . $level;

			$this->start_controls_tab( $tag . '_tab', array( 'label' => strtoupper( $tag ) ) );

			$this->add_control(
				$tag . '_color',
				array(
					'label'     => 'Colour',
					'type'      => Controls::COLOR,
					'selectors' => array( '{{WRAPPER}} .sgb-post-content ' . $tag => 'color: {{VALUE}};' ),
				)
			);

			$this->add_group_control(
				Group_Controls::TYPOGRAPHY,
				array(
					'name'     => $tag . '_typography',
					'label'    => 'Typography',
					'selector' => '{{WRAPPER}} .sgb-post-content ' . $tag,
				)
			);

			$this->add_responsive_control(
				$tag . '_margin',
				array(
					'label'      => 'Margin',
					'type'       => Controls::DIMENSIONS,
					'size_units' => array( 'px', 'em' ),
					'selectors'  => array( '{{WRAPPER}} .sgb-post-content ' . $tag => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				)
			);

			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$this->end_controls_section();

		$this->start_controls_section( 'lists', array( 'label' => 'Lists', 'tab' => Controls::TAB_STYLE ) );

		$this->add_control(
			'list_color',
			array(
				'label'     => 'Colour',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-post-content .wp-block-list li' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'list_typography',
				'label'    => 'Typography',
				'selector' => '{{WRAPPER}} .sgb-post-content .wp-block-list li',
			)
		);

		$this->add_responsive_control(
			'list_padding',
			array(
				'label'     => 'Padding',
				'type'      => Controls::DIMENSIONS,
				'selectors' => array( '{{WRAPPER}} .sgb-post-content .wp-block-list' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'list_gap',
			array(
				'label'      => 'Gap',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .sgb-post-content .wp-block-list' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'list_marker',
			array(
				'label'                => 'Bullets',
				'type'                 => Controls::SELECT,
				'default'              => '',
				'options'              => array(
					''       => 'None',
					'disc'   => 'Dot / number',
					'square' => 'Square / number',
				),
				'description'          => 'Bulleted lists get the marker; numbered lists keep their numbers.',
				'selectors_dictionary' => array(
					'disc'   => 'list-style-type: disc',
					'square' => 'list-style-type: square',
				),
				'selectors'            => array(
					'{{WRAPPER}} .sgb-post-content ul.wp-block-list' => '{{VALUE}}; padding-inline-start: 1.25em;',
					'{{WRAPPER}} .sgb-post-content ol.wp-block-list' => 'list-style-type: decimal; padding-inline-start: 1.5em;',
				),
			)
		);

		$this->add_control(
			'list_marker_color',
			array(
				'label'     => 'Bullet colour',
				'type'      => Controls::COLOR,
				'condition' => array( 'list_marker!' => '' ),
				'selectors' => array( '{{WRAPPER}} .sgb-post-content .wp-block-list li::marker' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section( 'links', array( 'label' => 'Links', 'tab' => Controls::TAB_STYLE ) );

		$this->add_control(
			'link_color',
			array(
				'label'     => 'Colour',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-post-content a:where(:not(.wp-element-button))' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'link_hover_color',
			array(
				'label'     => 'Hover colour',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-post-content a:where(:not(.wp-element-button)):hover' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'link_decoration',
			array(
				'label'     => 'Underline',
				'type'      => Controls::SELECT,
				'default'   => '',
				'options'   => array(
					''          => 'Default',
					'underline' => 'Always',
					'none'      => 'Never',
				),
				'selectors' => array( '{{WRAPPER}} .sgb-post-content a:where(:not(.wp-element-button))' => 'text-decoration: {{VALUE}}; text-underline-offset: 3px;' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section( 'quotes', array( 'label' => 'Quote', 'tab' => Controls::TAB_STYLE ) );

		$quote = '{{WRAPPER}} .sgb-post-content blockquote';

		$this->add_control(
			'quote_color',
			array(
				'label'     => 'Text colour',
				'type'      => Controls::COLOR,
				'selectors' => array( $quote . ', ' . $quote . ' p' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'quote_typography',
				'label'    => 'Typography',
				'selector' => $quote . ' p',
			)
		);

		$this->add_control(
			'quote_bg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'selectors' => array( $quote => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'quote_line_color',
			array(
				'label'     => 'Line colour',
				'type'      => Controls::COLOR,
				'selectors' => array( $quote => 'border-inline-start-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'quote_line_width',
			array(
				'label'      => 'Line width',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 12 ) ),
				'selectors'  => array( $quote => 'border-inline-start-style: solid; border-inline-start-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'quote_padding',
			array(
				'label'      => 'Padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $quote => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'quote_margin',
			array(
				'label'      => 'Margin',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $quote => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'quote_radius',
			array(
				'label'      => 'Rounding',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( $quote => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'cite_color',
			array(
				'label'     => 'Source colour',
				'type'      => Controls::COLOR,
				'separator' => 'before',
				'selectors' => array( $quote . ' cite' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'cite_typography',
				'label'    => 'Source typography',
				'selector' => $quote . ' cite',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section( 'images', array( 'label' => 'Images', 'tab' => Controls::TAB_STYLE ) );

		$this->start_controls_tabs( 'image_tabs' );
		foreach ( array( 'left' => 'Left', 'center' => 'Center', 'right' => 'Right' ) as $align => $label ) {
			$this->start_controls_tab( 'image_' . $align . '_tab', array( 'label' => $label ) );

			$this->add_responsive_control(
				'image_' . $align . '_margin',
				array(
					'label'      => 'Margin',
					'type'       => Controls::DIMENSIONS,
					'size_units' => array( 'px', 'em' ),
					'selectors'  => array( '{{WRAPPER}} .sgb-post-content .wp-block-image .align' . $align => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				)
			);

			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$this->add_control(
			'image_radius',
			array(
				'label'      => 'Rounding',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'separator'  => 'before',
				'selectors'  => array( '{{WRAPPER}} .sgb-post-content .wp-block-image img' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'figure_margin',
			array(
				'label'      => 'Space around images',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .sgb-post-content .wp-block-image' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'caption_color',
			array(
				'label'     => 'Caption colour',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-post-content figcaption' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'caption_typography',
				'label'    => 'Caption typography',
				'selector' => '{{WRAPPER}} .sgb-post-content figcaption',
			)
		);

		$this->add_control(
			'caption_align',
			array(
				'label'     => 'Caption alignment',
				'type'      => Controls::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => 'Left', 'icon' => 'align-left' ),
					'center' => array( 'title' => 'Centre', 'icon' => 'align-center' ),
				),
				'selectors' => array( '{{WRAPPER}} .sgb-post-content figcaption' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'caption_gap',
			array(
				'label'      => 'Caption gap',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'selectors'  => array( '{{WRAPPER}} .sgb-post-content figcaption' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		// The paywall box Metered Content for WooCommerce prints inside the content.
		if ( self::paywall_active() ) {
			$this->register_paywall_controls();
		}
	}

	/** Is the Metered Content for WooCommerce paywall plugin active? */
	public static function paywall_active() {
		return class_exists( 'WCMC_Plugin' );
	}

	/**
	 * Style tab sections for the paywall box (.wcmc-paywall): box, title, text
	 * and the two buttons. Registered only while the paywall plugin is active.
	 */
	private function register_paywall_controls() {
		$pw   = '{{WRAPPER}} .wcmc-paywall';
		$btn  = $pw . ' .wcmc-button';
		$main = $pw . ' .wcmc-button:not(.wcmc-button--secondary)';
		$alt  = $pw . ' .wcmc-button--secondary';

		/* Content tab: which paywall design this block shows -------------- */
		$designs = self::paywall_designs();
		if ( $designs ) {
			$site    = \WCMC_Plugin::settings()['paywall_design'] ?? 'classic';
			$options = array( '' => sprintf( 'Paywall settings (%s)', $designs[ $site ] ?? 'Classic' ) ) + $designs;

			$this->start_controls_section( 'pw_content', array( 'label' => 'Paywall', 'tab' => Controls::TAB_CONTENT ) );

			$this->add_control(
				'pw_design',
				array(
					'label'       => 'Paywall design',
					'type'        => Controls::SELECT,
					'default'     => '',
					'options'     => $options,
					'description' => 'Hard paywall, Split panel and Three tiers list your plans with prices, features and badges from each access plan; every button goes to your pricing page. Free-account, e-mail confirmation and single-article paywalls always use Classic. Style Classic under Style → Paywall — Classic design, the others under Paywall — Plans design.',
				)
			);

			$this->end_controls_section();
		}

		/* Box ---------------------------------------------------------- */
		$this->start_controls_section(
			'pw_box',
			array(
				'label'     => 'Paywall — Classic design',
				'tab'       => Controls::TAB_STYLE,
				// Shown for the design that applies: this block's, else the paywall settings'.
				'condition' => $designs ? self::design_condition( array( 'classic' ) ) : array(),
			)
		);

		$this->add_responsive_control(
			'pw_align',
			array(
				'label'                => 'Alignment',
				'type'                 => Controls::CHOOSE,
				'options'              => array(
					'left'   => array(
						'title' => 'Left',
						'icon'  => 'h-align-left',
					),
					'center' => array(
						'title' => 'Center',
						'icon'  => 'h-align-center',
					),
					'right'  => array(
						'title' => 'Right',
						'icon'  => 'h-align-right',
					),
				),
				// The box is full width, so its own left/right margin changes nothing;
				// on the text it moves the width-limited paragraph to that side.
				'selectors_dictionary' => array(
					'left'   => 'text-align: left; justify-content: flex-start; margin-left: 0; margin-right: auto;',
					'center' => 'text-align: center; justify-content: center; margin-left: auto; margin-right: auto;',
					'right'  => 'text-align: right; justify-content: flex-end; margin-left: auto; margin-right: 0;',
				),
				'selectors'            => array( $pw . ', ' . $pw . ' p, ' . $pw . ' .wcmc-paywall__actions' => '{{VALUE}}' ),
			)
		);

		$this->add_control(
			'pw_accent',
			array(
				'label'       => 'Accent colour',
				'type'        => Controls::COLOR,
				'description' => 'The top bar and the button colour.',
				'selectors'   => array( $pw => '--wcmc-accent: {{VALUE}}; --wcmc-accent-hover: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::BACKGROUND,
			array(
				'name'     => 'pw_bg',
				'label'    => 'Background',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => $pw,
			)
		);

		$this->add_group_control(
			Group_Controls::BORDER,
			array(
				'name'     => 'pw_border',
				'label'    => 'Border',
				'selector' => $pw,
			)
		);

		// After Border, so it wins over the border's top edge.
		$this->add_responsive_control(
			'pw_bar',
			array(
				'label'      => 'Top bar',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 16 ) ),
				'selectors'  => array( $pw => 'border-top: {{SIZE}}{{UNIT}} solid var(--wcmc-accent);' ),
			)
		);

		$this->add_responsive_control(
			'pw_radius',
			array(
				'label'      => 'Radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( $pw => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'pw_pad',
			array(
				'label'      => 'Padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $pw => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'pw_mt',
			array(
				'label'      => 'Space above',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 120 ) ),
				'selectors'  => array( $pw => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'pw_mb',
			array(
				'label'      => 'Space below',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 120 ) ),
				'selectors'  => array( $pw => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::BOX_SHADOW,
			array(
				'name'     => 'pw_shadow',
				'label'    => 'Shadow',
				'selector' => $pw,
			)
		);

		/* Text and Button tabs ------------------------------------------ */
		$title = $pw . ' .wcmc-paywall__title';

		$this->start_controls_tabs( 'pw_tabs' );
		$this->start_controls_tab( 'pw_text_tab', array( 'label' => 'Text' ) );

		$this->add_control(
			'pw_title_head',
			array(
				'label' => 'Title',
				'type'  => Controls::HEADING,
			)
		);

		$this->add_control(
			'pw_title_clr',
			array(
				'label'     => 'Colour',
				'type'      => Controls::COLOR,
				'selectors' => array( $title => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'pw_title_typ',
				'label'    => 'Typography',
				'selector' => $title,
			)
		);

		$this->add_responsive_control(
			'pw_title_mb',
			array(
				'label'      => 'Space below',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( $title => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);

		$text = $pw . ' p';

		$this->add_control(
			'pw_text_head',
			array(
				'label'     => 'Text',
				'type'      => Controls::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'pw_text_clr',
			array(
				'label'     => 'Colour',
				'type'      => Controls::COLOR,
				'selectors' => array( $text => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'pw_text_typ',
				'label'    => 'Typography',
				'selector' => $text,
			)
		);

		$this->add_responsive_control(
			'pw_text_w',
			array(
				'label'      => 'Max width',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 200, 'max' => 1000 ),
					'%'  => array( 'min' => 20, 'max' => 100 ),
				),
				'selectors'  => array( $text => 'max-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'pw_text_mb',
			array(
				'label'      => 'Space below',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( $text => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'pw_button_tab', array( 'label' => 'Button' ) );

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'pw_btn_typ',
				'label'    => 'Typography',
				'selector' => $btn,
			)
		);

		$this->add_responsive_control(
			'pw_btn_pad',
			array(
				'label'      => 'Padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'pw_btn_rad',
			array(
				'label'      => 'Radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( $btn => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'pw_btn_gap',
			array(
				'label'      => 'Gap',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( $pw . ' .wcmc-paywall__actions' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		// One level of tabs only, so each button lists its normal colours and
		// then its hover colours under a heading. The plugin sets the button text
		// colour with !important, so these do too.
		$buttons = array(
			'main' => array( 'View plans button', $main ),
			'alt'  => array( 'Sign in button', $alt ),
		);
		foreach ( $buttons as $key => $button ) {
			list( $label, $sel ) = $button;

			$this->add_control(
				'pw_' . $key . '_head',
				array(
					'label'     => $label,
					'type'      => Controls::HEADING,
					'separator' => 'before',
				)
			);

			$states = array(
				'n' => array( '', $sel ),
				'h' => array( 'Hover ', $sel . ':hover, ' . $sel . ':focus' ),
			);
			foreach ( $states as $state => $info ) {
				list( $prefix, $s ) = $info;

				$this->add_control(
					'pw_' . $key . '_' . $state . '_clr',
					array(
						'label'     => $prefix ? $prefix . 'text colour' : 'Text colour',
						'type'      => Controls::COLOR,
						'selectors' => array( $s => 'color: {{VALUE}} !important;' ),
					)
				);

				$this->add_control(
					'pw_' . $key . '_' . $state . '_bg',
					array(
						'label'     => $prefix ? $prefix . 'background' : 'Background',
						'type'      => Controls::COLOR,
						'selectors' => array( $s => 'background-color: {{VALUE}};' ),
					)
				);

				$this->add_control(
					'pw_' . $key . '_' . $state . '_bdc',
					array(
						'label'     => $prefix ? $prefix . 'border colour' : 'Border colour',
						'type'      => Controls::COLOR,
						'selectors' => array( $s => 'border-color: {{VALUE}};' ),
					)
				);
			}
		}

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->end_controls_section();

		if ( $designs ) {
			$this->register_plan_paywall_controls();
		}
	}

	/**
	 * Section condition: show when the design in effect is one of $keys. That is
	 * the block's Paywall design, or the paywall settings' design while the block
	 * leaves it at "Paywall settings" ('').
	 *
	 * @param string[] $keys Design keys.
	 * @return array
	 */
	private static function design_condition( array $keys ) {
		$keys = array_values( $keys );
		$site = (string) ( \WCMC_Plugin::settings()['paywall_design'] ?? 'classic' );
		if ( in_array( $site, $keys, true ) ) {
			$keys[] = '';
		}
		return array( 'pw_design' => $keys );
	}

	/** @return string[] The paywall plugin's designs, key => label ([] before 1.0.6). */
	private static function paywall_designs() {
		if ( ! method_exists( 'WCMC_Plugin', 'paywall_designs' ) ) {
			return array();
		}
		return array_map(
			static function ( $design ) {
				return (string) $design[0];
			},
			(array) \WCMC_Plugin::paywall_designs()
		);
	}

	/**
	 * Style tab section for the paywalls that list plans (Hard paywall, Split
	 * panel, Three tiers: .wcmc-pw). Colours map onto the plugin's own
	 * --wcmc-pw-* variables, so every design picks them up.
	 */
	private function register_plan_paywall_controls() {
		$pw = '{{WRAPPER}} .wcmc-pw';

		$this->start_controls_section(
			'pwp_section',
			array(
				'label'     => 'Paywall — Plans design',
				'tab'       => Controls::TAB_STYLE,
				'condition' => self::design_condition( array_diff( array_keys( self::paywall_designs() ), array( 'classic' ) ) ),
			)
		);

		$this->add_control(
			'pwp_info',
			array(
				'type'    => Controls::ALERT,
				'content' => 'For Hard paywall, Split panel and Three tiers. Plan names, prices, features and badges come from Access Plans.',
			)
		);

		// The plugin prints the accent inline on the paywall, so this one needs !important.
		$this->add_control(
			'pwp_accent',
			array(
				'label'       => 'Accent colour',
				'type'        => Controls::COLOR,
				'description' => 'Main button, featured plan button, badges and the label above the heading.',
				'selectors'   => array( $pw => '--wcmc-pw-accent: {{VALUE}} !important;' ),
			)
		);

		$this->add_responsive_control(
			'pwp_radius',
			array(
				'label'      => 'Card radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 32 ) ),
				'selectors'  => array( $pw => '--wcmc-pw-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'pwp_mt',
			array(
				'label'      => 'Space above',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 120 ) ),
				'selectors'  => array( $pw => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'pwp_mb',
			array(
				'label'      => 'Space below',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 120 ) ),
				'selectors'  => array( $pw => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->start_controls_tabs( 'pwp_tabs' );

		/* Colours ------------------------------------------------------- */
		$this->start_controls_tab( 'pwp_colors_tab', array( 'label' => 'Colours' ) );

		$vars = array(
			'pwp_ink'   => array( 'Headings and prices', '--wcmc-pw-ink' ),
			'pwp_copy'  => array( 'Body text', '--wcmc-pw-copy' ),
			'pwp_muted' => array( 'Small text (terms, notes)', '--wcmc-pw-muted' ),
			'pwp_line'  => array( 'Lines', '--wcmc-pw-line' ),
			'pwp_line2' => array( 'Card borders', '--wcmc-pw-line-strong' ),
			'pwp_tick'  => array( 'Feature ticks', '--wcmc-pw-tick' ),
		);
		foreach ( $vars as $id => $var ) {
			$this->add_control(
				$id,
				array(
					'label'     => $var[0],
					'type'      => Controls::COLOR,
					'selectors' => array( $pw => $var[1] . ': {{VALUE}};' ),
				)
			);
		}

		$this->add_control(
			'pwp_dark_head',
			array(
				'label'     => 'Featured plan and split panel',
				'type'      => Controls::HEADING,
				'separator' => 'before',
			)
		);

		$dark = array(
			'pwp_dark'      => array( 'Background', '--wcmc-pw-dark' ),
			'pwp_dark_copy' => array( 'Text', '--wcmc-pw-dark-copy' ),
			'pwp_dark_line' => array( 'Lines', '--wcmc-pw-dark-line' ),
			'pwp_dark_tick' => array( 'Feature ticks', '--wcmc-pw-tick-dark' ),
		);
		foreach ( $dark as $id => $var ) {
			$this->add_control(
				$id,
				array(
					'label'     => $var[0],
					'type'      => Controls::COLOR,
					'selectors' => array( $pw => $var[1] . ': {{VALUE}};' ),
				)
			);
		}

		$this->end_controls_tab();

		/* Text ---------------------------------------------------------- */
		$this->start_controls_tab( 'pwp_text_tab', array( 'label' => 'Text' ) );

		$text_parts = array(
			'pwp_kicker' => array( 'Label above the heading', $pw . ' .wcmc-pw__kicker' ),
			'pwp_title'  => array( 'Heading', $pw . ' .wcmc-pw__title' ),
			'pwp_lead'   => array( 'Message', $pw . ' .wcmc-pw__lead' ),
			'pwp_meta'   => array( 'Sign in and secure checkout line', $pw . ' .wcmc-pw__meta' ),
		);
		$first = true;
		foreach ( $text_parts as $id => $part ) {
			$this->add_control(
				$id . '_head',
				array(
					'label'     => $part[0],
					'type'      => Controls::HEADING,
					'separator' => $first ? '' : 'before',
				)
			);
			$first = false;

			$this->add_group_control(
				Group_Controls::TYPOGRAPHY,
				array(
					'name'     => $id . '_typ',
					'label'    => 'Typography',
					'selector' => $part[1],
				)
			);
		}

		$this->add_responsive_control(
			'pwp_lead_w',
			array(
				'label'      => 'Message max width',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 240, 'max' => 1000 ),
					'%'  => array( 'min' => 30, 'max' => 100 ),
				),
				'selectors'  => array( $pw . ' .wcmc-pw__lead' => 'max-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_tab();

		/* Plans --------------------------------------------------------- */
		$this->start_controls_tab( 'pwp_plans_tab', array( 'label' => 'Plans' ) );

		$cards = $pw . ' .wcmc-pw__tier:not(.is-featured), ' . $pw . ' .wcmc-pw__option:not(.is-featured), ' . $pw . ' .wcmc-pw__row:not(.is-featured)';

		$this->add_control(
			'pwp_card_bg',
			array(
				'label'       => 'Plan background',
				'type'        => Controls::COLOR,
				'description' => 'Plans that are not highlighted.',
				'selectors'   => array( $cards => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'pwp_card_pad',
			array(
				'label'      => 'Plan padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $pw . ' .wcmc-pw__tier, ' . $pw . ' .wcmc-pw__option, ' . $pw . ' .wcmc-pw__row' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'pwp_card_gap',
			array(
				'label'      => 'Gap between plans',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( $pw . ' .wcmc-pw__tiers, ' . $pw . ' .wcmc-pw__options, ' . $pw . ' .wcmc-pw__rows' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$plan_parts = array(
			'pwp_name'  => array( 'Plan name', $pw . ' .wcmc-pw__name' ),
			'pwp_price' => array( 'Price', $pw . ' .wcmc-pw__price' ),
			'pwp_term'  => array( 'Term and note', $pw . ' .wcmc-pw__term, ' . $pw . ' .wcmc-pw__note' ),
			'pwp_feat'  => array( 'Features', $pw . ' .wcmc-pw__features' ),
		);
		foreach ( $plan_parts as $id => $part ) {
			$this->add_control(
				$id . '_head',
				array(
					'label'     => $part[0],
					'type'      => Controls::HEADING,
					'separator' => 'before',
				)
			);

			$this->add_group_control(
				Group_Controls::TYPOGRAPHY,
				array(
					'name'     => $id . '_typ',
					'label'    => 'Typography',
					'selector' => $part[1],
				)
			);
		}

		$this->add_control(
			'pwp_badge_head',
			array(
				'label'     => 'Badge',
				'type'      => Controls::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'pwp_badge_clr',
			array(
				'label'     => 'Text colour',
				'type'      => Controls::COLOR,
				'selectors' => array( $pw . ' .wcmc-pw__badge' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'pwp_badge_bg',
			array(
				'label'       => 'Background',
				'type'        => Controls::COLOR,
				'description' => 'Leave empty to use the accent colour.',
				'selectors'   => array( $pw . ' .wcmc-pw__badge' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		/* Buttons ------------------------------------------------------- */
		$this->start_controls_tab( 'pwp_btn_tab', array( 'label' => 'Buttons' ) );

		$cta    = $pw . ' .wcmc-pw__cta';
		$choose = $pw . ' .wcmc-pw__choose';

		$this->add_control(
			'pwp_cta_head',
			array(
				'label' => 'Main button',
				'type'  => Controls::HEADING,
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'pwp_cta_typ',
				'label'    => 'Typography',
				'selector' => $cta,
			)
		);

		$this->add_control(
			'pwp_cta_clr',
			array(
				'label'     => 'Text colour',
				'type'      => Controls::COLOR,
				'selectors' => array( $cta . ', ' . $cta . ':hover, ' . $cta . ':focus' => 'color: {{VALUE}} !important;' ),
			)
		);

		$this->add_control(
			'pwp_cta_bg',
			array(
				'label'       => 'Background',
				'type'        => Controls::COLOR,
				'description' => 'Leave empty to use the accent colour.',
				'selectors'   => array( $cta => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'pwp_cta_h',
			array(
				'label'      => 'Height',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 32, 'max' => 80 ) ),
				'selectors'  => array( $cta => 'min-height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'pwp_cta_rad',
			array(
				'label'      => 'Radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( $cta => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'pwp_choose_head',
			array(
				'label'       => '"Choose" buttons (Three tiers)',
				'type'        => Controls::HEADING,
				'separator'   => 'before',
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'pwp_choose_typ',
				'label'    => 'Typography',
				'selector' => $choose,
			)
		);

		$this->add_control(
			'pwp_choose_clr',
			array(
				'label'       => 'Text and border colour',
				'type'        => Controls::COLOR,
				'description' => 'Plans that are not highlighted. The highlighted plan\'s button uses the accent colour.',
				'selectors'   => array( $pw . ' .wcmc-pw__tier:not(.is-featured) .wcmc-pw__choose' => 'color: {{VALUE}} !important; border-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'pwp_choose_hbg',
			array(
				'label'     => 'Hover background',
				'type'      => Controls::COLOR,
				'selectors' => array( $pw . ' .wcmc-pw__tier:not(.is-featured) .wcmc-pw__choose:hover, ' . $pw . ' .wcmc-pw__tier:not(.is-featured) .wcmc-pw__choose:focus' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'pwp_choose_rad',
			array(
				'label'      => 'Radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( $choose => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Prints the content with this block's paywall design, if it picked one,
	 * by overriding the plugin's design setting for this render only.
	 *
	 * @param array    $settings Prepared settings.
	 * @param callable $print    Returns the content HTML.
	 * @return string
	 */
	private function with_paywall_design( array $settings, callable $print ) {
		$design = (string) ( $settings['pw_design'] ?? '' );
		if ( '' === $design || ! self::paywall_active() || ! isset( self::paywall_designs()[ $design ] ) || ! method_exists( 'WCMC_Plugin', 'flush_settings' ) ) {
			return $print();
		}

		$override = static function ( $value ) use ( $design ) {
			$value                   = is_array( $value ) ? $value : array();
			$value['paywall_design'] = $design;
			return $value;
		};
		add_filter( 'option_wcmc_settings', $override );
		add_filter( 'default_option_wcmc_settings', $override );
		\WCMC_Plugin::flush_settings();
		try {
			return $print();
		} finally {
			remove_filter( 'option_wcmc_settings', $override );
			remove_filter( 'default_option_wcmc_settings', $override );
			\WCMC_Plugin::flush_settings();
		}
	}

	/**
	 * The post shown: only the picked preview post in the editor, otherwise the
	 * post being viewed. A Theme Builder template's own preview page shows the
	 * preview post too, since its own content is this block.
	 *
	 * @param array $settings Prepared settings.
	 * @return int
	 */
	private function get_post_id( array $settings ) {
		if ( Plugin::is_editor_preview() ) {
			return absint( $settings['preview'] ?? 0 );
		}
		if ( 'shelfgrid_template' === get_post_type() && ! empty( $settings['preview'] ) ) {
			return absint( $settings['preview'] );
		}
		return absint( get_the_ID() );
	}

	/** Post IDs whose content this block is printing right now, outermost first. */
	private static $rendering = array();

	/** Post-content renders made during the current top-level render. */
	private static $renders = 0;

	/** Nesting deeper than this is cut off, whatever the content contains. */
	const MAX_DEPTH = 4;

	/** Renders allowed in one top-level render, across all branches. */
	const MAX_RENDERS = 20;

	/**
	 * The post's content as the theme would print it: blocks, shortcodes and
	 * the_content filters applied. Images without a loading attribute are lazy.
	 *
	 * Nested post-content blocks are cut off: a post already being printed is
	 * skipped, nesting stops at MAX_DEPTH, and one top-level render makes at most
	 * MAX_RENDERS post renders. A post that embeds the block in its own body prints
	 * that body once more, because only this block's renders are tracked.
	 *
	 * The block instance is shared by every nested render, so its state is saved
	 * before the content is printed and put back afterwards.
	 *
	 * @param array $settings Prepared settings.
	 * @return string HTML.
	 */
	public function get_post_html( array $settings ) {
		$post_id = $this->get_post_id( $settings );
		$editor  = Plugin::is_editor_preview();

		if ( ! $post_id ) {
			return $editor ? $this->hint( __( 'Choose a post under Content to preview it here.', 'shelfgrid' ) ) : '';
		}

		if ( $editor && ! current_user_can( 'read_post', $post_id ) ) {
			return $this->hint( __( 'You cannot preview this post.', 'shelfgrid' ) );
		}

		if ( empty( self::$rendering ) ) {
			self::$renders = 0;
		}

		if ( in_array( $post_id, self::$rendering, true ) ) {
			return $editor ? $this->hint( __( 'This content is already shown above, so it is skipped to avoid a loop.', 'shelfgrid' ) ) : '';
		}

		if ( count( self::$rendering ) >= self::MAX_DEPTH || self::$renders >= self::MAX_RENDERS ) {
			return $editor ? $this->hint( __( 'Nested post content is limited here, so this block is skipped.', 'shelfgrid' ) ) : '';
		}

		global $post;
		$previous = $post;
		$post     = get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restored in finally.
		if ( ! $post ) {
			$post = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			return '';
		}

		++self::$renders;
		$state = array( $this->attributes, $this->settings, $this->block_instance, $this->render_attributes );

		self::$rendering[] = $post_id;
		try {
			setup_postdata( $post );
			$content = $this->with_paywall_design(
				$settings,
				static function () {
					return apply_filters( 'the_content', get_the_content() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce / core hook, fired for compatibility.
				}
			);
		} finally {
			array_pop( self::$rendering );
			list( $this->attributes, $this->settings, $this->block_instance, $this->render_attributes ) = $state;
			$post = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			if ( $previous ) {
				setup_postdata( $previous );
			}
		}

		return (string) ( preg_replace( '/<img(?![^>]*\sloading=)/i', '<img loading="lazy"', (string) $content ) ?? $content );
	}

	/**
	 * @param string $message Text to show in the editor.
	 * @return string
	 */
	private function hint( $message ) {
		return '<p class="sgb-post-content__hint">' . esc_html( $message ) . '</p>';
	}
}
