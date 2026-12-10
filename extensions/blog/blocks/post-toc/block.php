<?php
/**
 * Table of Contents block — the viewed post's H2 / H3 headings as a list
 * that follows the reader. Three styles from the "TOC styles" sheet:
 * nested (09 · Nested H2 / H3), timeline (03 · Filling timeline) and
 * dropdown (05 · Sticky dropdown). Built for a single-post sidebar: put it
 * in a sticky container to keep it in view. assets/js/post-toc.js gives the
 * headings inside the "Post content" element their ids and moves the
 * active item, the timeline fill and the dropdown's progress ring.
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

class Post_Toc_Block extends Block_Base {

	public function get_name() {
		return 'post-toc';
	}

	public function get_title() {
		return 'Table of Contents (ShelfGrid)';
	}

	public function get_icon() {
		return 'list-view';
	}

	public function get_description() {
		return 'The post\'s headings as a table of contents that follows the reader: nested, filling timeline or dropdown.';
	}

	public function get_keywords() {
		return array( 'toc', 'table of contents', 'contents', 'headings', 'outline', 'scrollspy', 'sidebar', 'single', 'magazine', 'shelfgrid' );
	}

	/**
	 * Heading tags to list: "Anchors by tags" minus "Exclude tags" (Elementor's
	 * Table of Contents options). Blocks saved before those options used `levels`.
	 *
	 * @param array $settings Prepared settings.
	 * @return string[] e.g. [ 'h2', 'h3' ].
	 */
	public static function tags( array $settings ) {
		$all = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' );
		$inc = array_values( array_intersect( $all, (array) ( $settings['inc_tags'] ?? array() ) ) );
		if ( ! $inc ) {
			$inc = 'h2' === ( $settings['levels'] ?? '' ) ? array( 'h2' ) : array( 'h2', 'h3' );
		}
		return array_values( array_diff( $inc, (array) ( $settings['exc_tags'] ?? array() ) ) );
	}

	/**
	 * Simple selectors from "Exclude by selector": comma-separated `.class`,
	 * `#id`, `tag` or `tag.class.other` — enough to match server-side.
	 *
	 * @param string $sel Selector list.
	 * @return array [ [ 'tag' => '', 'id' => '', 'cls' => [] ] ].
	 */
	private static function parse_selectors( $sel ) {
		$out = array();
		foreach ( explode( ',', (string) $sel ) as $part ) {
			$part = trim( $part );
			// Only the last compound of a descendant selector ("div .faq" → ".faq").
			$part = trim( (string) substr( $part, (int) strrpos( ' ' . $part, ' ' ) ) );
			if ( '' === $part || ! preg_match( '/^([a-z][a-z0-9-]*)?((?:[.#][\w-]+)*)$/i', $part, $m ) ) {
				continue;
			}
			preg_match_all( '/([.#])([\w-]+)/', $m[2], $bits, PREG_SET_ORDER );
			$s = array(
				'tag' => strtolower( $m[1] ),
				'id'  => '',
				'cls' => array(),
			);
			foreach ( $bits as $b ) {
				if ( '#' === $b[1] ) {
					$s['id'] = $b[2];
				} else {
					$s['cls'][] = $b[2];
				}
			}
			$out[] = $s;
		}
		return $out;
	}

	/**
	 * Whether the node or one of its ancestors matches one of the selectors.
	 *
	 * @param \DOMNode $node Heading.
	 * @param array    $sels Parsed selectors.
	 * @return bool
	 */
	private static function excluded( $node, array $sels ) {
		for ( $n = $node; $n instanceof \DOMElement; $n = $n->parentNode ) {
			$cls = preg_split( '/\s+/', (string) $n->getAttribute( 'class' ), -1, PREG_SPLIT_NO_EMPTY );
			foreach ( $sels as $s ) {
				if ( ( '' === $s['tag'] || strtolower( $n->nodeName ) === $s['tag'] )
					&& ( '' === $s['id'] || $n->getAttribute( 'id' ) === $s['id'] )
					&& ! array_diff( $s['cls'], $cls )
					&& ( '' !== $s['tag'] || '' !== $s['id'] || $s['cls'] ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * The post's content as it prints: blocks rendered, so headings that a dynamic
	 * block outputs (News Element Heading, Info Box…) are found too — the raw
	 * post_content only holds their block comments. Cached per post; a TOC block
	 * placed inside the post itself falls back to the raw content (no recursion).
	 *
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	private static function content_html( $post ) {
		static $cache = array();
		static $busy  = false;
		$raw = (string) $post->post_content;
		if ( $busy || ! function_exists( 'has_blocks' ) || ! has_blocks( $raw ) ) {
			return $raw;
		}
		$key = get_current_blog_id() . ':' . $post->ID;
		if ( ! isset( $cache[ $key ] ) ) {
			$busy          = true;
			$cache[ $key ] = (string) do_blocks( $raw );
			$busy          = false;
		}
		return $cache[ $key ];
	}

	/**
	 * The post's headings, grouped: [ [ 'text', 'id', 'subs' => [ [ 'text', 'id', 'depth' ] ] ] ].
	 * The top level is the highest heading level found; every lower level becomes
	 * a sub-item of the section above it (depth 1 = one level down).
	 *
	 * @param int      $post_id Post.
	 * @param string[] $tags    Heading tags to list.
	 * @param string   $exclude Exclude-by-selector list.
	 * @return array
	 */
	public static function headings( $post_id, array $tags, $exclude = '' ) {
		$post = $post_id ? get_post( $post_id ) : null;
		if ( ! $post || ! $tags || ! class_exists( '\DOMDocument' ) ) {
			return array();
		}
		$doc  = new \DOMDocument();
		$prev = libxml_use_internal_errors( true );
		$doc->loadHTML( '<?xml encoding="utf-8"?><div>' . self::content_html( $post ) . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );

		$sels  = self::parse_selectors( $exclude );
		$found = array();
		foreach ( ( new \DOMXPath( $doc ) )->query( '//' . implode( '|//', $tags ) ) as $h ) {
			$text = trim( preg_replace( '/\s+/u', ' ', $h->textContent ) );
			if ( '' !== $text && ! ( $sels && self::excluded( $h, $sels ) ) ) {
				$found[] = array( (int) substr( $h->nodeName, 1 ), $text );
			}
		}
		if ( ! $found ) {
			return array();
		}

		$top  = min( array_column( $found, 0 ) );
		$used = array();
		$out  = array();
		foreach ( $found as list( $level, $text ) ) {
			$id = 'toc-' . ( sanitize_title( $text ) ?: 'section' );
			if ( isset( $used[ $id ] ) ) {
				$id .= '-' . ( ++$used[ $id ] );
			} else {
				$used[ $id ] = 1;
			}
			$item = array(
				'text'  => $text,
				'id'    => $id,
				'depth' => $level - $top,
			);
			if ( $level === $top || ! $out ) {
				$item['subs'] = array();
				$out[]        = $item;
			} else {
				$out[ count( $out ) - 1 ]['subs'][] = $item;
			}
		}
		return $out;
	}

	protected function register_controls() {
		$this->content_controls();
		$this->style_controls();
	}

	private function content_controls() {

		$this->start_controls_section(
			'section_content',
			array(
				'label' => 'Table of contents',
				'tab'   => Controls::TAB_CONTENT,
			)
		);

		$this->add_control(
			'style',
			array(
				'label'   => 'Style',
				'type'    => Controls::SELECT,
				'default' => 'nested',
				'options' => array(
					'nested'   => 'Nested H2 / H3',
					'timeline' => 'Filling timeline',
					'dropdown' => 'Sticky dropdown',
				),
			)
		);

		$heads = array(
			'h1' => 'H1',
			'h2' => 'H2',
			'h3' => 'H3',
			'h4' => 'H4',
			'h5' => 'H5',
			'h6' => 'H6',
		);

		$this->add_control(
			'inc_tags',
			array(
				'label'       => 'Anchors by tags',
				'type'        => Controls::SELECT2,
				'multiple'    => true,
				'default'     => array( 'h2', 'h3' ),
				'options'     => $heads,
				'separator'   => 'before',
				'description' => 'Heading tags listed. The highest one found is the main level; lower ones are its sub-items.',
			)
		);

		$this->add_control(
			'exc_tags',
			array(
				'label'       => 'Exclude tags',
				'type'        => Controls::SELECT2,
				'multiple'    => true,
				'default'     => array(),
				'options'     => $heads,
				'description' => 'Heading tags left out, even when picked above.',
			)
		);

		$this->add_control(
			'exc_sel',
			array(
				'label'       => 'Exclude by selector',
				'type'        => Controls::TEXT,
				'placeholder' => '.no-toc, .wp-block-group.faq',
				'description' => 'Headings with this class (or inside an element with it) are left out. Separate several with commas; .class, #id and tag.class work.',
			)
		);

		$this->add_control(
			'subs',
			array(
				'label'     => 'Sub-headings',
				'type'      => Controls::SELECT,
				'default'   => 'active',
				'options'   => array(
					'active' => 'Under the section being read',
					'all'    => 'Always open',
				),
				'condition' => array( 'style' => 'nested' ),
			)
		);

		$this->add_control(
			'sec_label',
			array(
				'label'     => 'Section label',
				'type'      => Controls::TEXT,
				'default'   => 'Section',
				'condition' => array( 'style' => 'dropdown' ),
			)
		);

		$this->add_control(
			'open',
			array(
				'label'     => 'Open on load',
				'type'      => Controls::SWITCHER,
				'condition' => array( 'style' => 'dropdown' ),
			)
		);

		$this->add_control(
			'target',
			array(
				'label'       => 'Post content',
				'type'        => Controls::TEXT,
				'default'     => '.sgb-post-content',
				'separator'   => 'before',
				'description' => 'CSS class or selector of the element holding the post\'s text, e.g. .sgb-post-content or .entry-content. Its headings are linked and followed.',
			)
		);

		$this->add_control(
			'offset',
			array(
				'label'       => 'Scroll offset (px)',
				'type'        => Controls::NUMBER,
				'default'     => 90,
				'description' => 'Space left above a heading when jumping to it (sticky header).',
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

		// ---- Box --------------------------------------------------------
		$this->start_controls_section(
			'section_box',
			array(
				'label' => 'Box',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_control(
			'acc',
			array(
				'label'       => 'Accent color',
				'type'        => Controls::COLOR,
				'default'     => '#3a36e0',
				'description' => 'Active marker, timeline fill, progress ring.',
				'selectors'   => array( '{{WRAPPER}} .sgb-toc' => '--sgb-toc-acc: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'tint',
			array(
				'label'       => 'Accent tint',
				'type'        => Controls::COLOR,
				'default'     => '#f3f2ff',
				'description' => 'Active row background, timeline halo, chevron button.',
				'selectors'   => array( '{{WRAPPER}} .sgb-toc' => '--sgb-toc-tint: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'trk',
			array(
				'label'       => 'Line color',
				'type'        => Controls::COLOR,
				'default'     => '#ececf1',
				'description' => 'Timeline track, ring track, sub-heading rule, dividers.',
				'selectors'   => array( '{{WRAPPER}} .sgb-toc' => '--sgb-toc-trk: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'bg',
			array(
				'label'     => 'Background',
				'type'      => Controls::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .sgb-toc' => 'background: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::BORDER,
			array(
				'name'     => 'bd',
				'selector' => '{{WRAPPER}} .sgb-toc',
			)
		);

		$this->add_responsive_control(
			'rad',
			array(
				'label'      => 'Radius',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-toc, {{WRAPPER}} .sgb-toc-drop' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'pad',
			array(
				'label'      => 'Padding',
				'type'       => Controls::DIMENSIONS,
				'size_units' => array( 'px' ),
				'selectors'  => array( '{{WRAPPER}} .sgb-toc' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Controls::BOX_SHADOW,
			array(
				'name'     => 'shd',
				'selector' => '{{WRAPPER}} .sgb-toc',
			)
		);

		$this->end_controls_section();

		// ---- Items ------------------------------------------------------
		$this->start_controls_section(
			'section_items',
			array(
				'label' => 'Items',
				'tab'   => Controls::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'it_typ',
				'selector' => '{{WRAPPER}} .sgb-toc-link',
			)
		);

		$this->add_control(
			'it_clr',
			array(
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-toc' => '--sgb-toc-c: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'it_hclr',
			array(
				'label'     => 'Hover color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-toc-link:hover' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'it_aclr',
			array(
				'label'     => 'Active color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-toc' => '--sgb-toc-ac: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'it_dclr',
			array(
				'label'     => 'Read color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-toc' => '--sgb-toc-dc: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'it_h',
			array(
				'label'      => 'Row height',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 24, 'max' => 72 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-toc-link' => 'min-height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		// ---- Sub-items --------------------------------------------------
		$this->start_controls_section(
			'section_subs',
			array(
				'label'     => 'Sub-items',
				'tab'       => Controls::TAB_STYLE,
				'condition' => array( 'style' => 'nested' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'sb_typ',
				'selector' => '{{WRAPPER}} .sgb-toc-sub',
			)
		);

		$this->add_control(
			'sb_clr',
			array(
				'label'     => 'Color',
				'type'      => Controls::COLOR,
				'selectors' => array( '{{WRAPPER}} .sgb-toc' => '--sgb-toc-sc: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'sb_h',
			array(
				'label'      => 'Row height',
				'type'       => Controls::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 20, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .sgb-toc-sub' => 'min-height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		// ---- Dropdown label --------------------------------------------
		$this->start_controls_section(
			'section_drop',
			array(
				'label'     => 'Dropdown label',
				'tab'       => Controls::TAB_STYLE,
				'condition' => array( 'style' => 'dropdown' ),
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'dl_typ',
				'label'    => 'Small label',
				'selector' => '{{WRAPPER}} .sgb-toc-dlabel',
			)
		);

		$this->add_group_control(
			Group_Controls::TYPOGRAPHY,
			array(
				'name'     => 'dc_typ',
				'label'    => 'Current section',
				'selector' => '{{WRAPPER}} .sgb-toc-dcur',
			)
		);

		$this->end_controls_section();
	}
}
