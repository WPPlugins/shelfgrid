<?php
/**
 * Product Filter (saved): places a filter panel from ShelfGrid → Product Filters. On tablets
 * and / or phones the panel can fold into a "Filters" button that opens it as a side drawer.
 *
 * @package SHELFGRID_PF
 */

namespace SHELFGRID\Blocks;

use SHELFGRID_BC\Controls;
use SHELFGRID\General_Block_Base;
use SHELFGRID_PF\Post_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Filter_Embed_Block extends General_Block_Base {

	use \SHELFGRID\Filter_Block;

	public function get_name() {
		return 'filter-embed';
	}

	public function get_title() {
		return 'Product Filter (saved) (ShelfGrid)';
	}

	public function get_icon() {
		return 'filter';
	}

	public function get_description() {
		return 'Shows a filter panel from Product Filters. Edit the panel there; every page that uses it updates.';
	}

	public function get_keywords() {
		return [ 'filter', 'product filter', 'sidebar', 'facets', 'saved filter', 'shelfgrid' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_filter', [ 'label' => 'Product Filter' ] );
		$this->add_control( 'filter', [
			'label'      => 'Filter Panel',
			'type'       => Controls::REMOTE_SELECT,
			'endpoint'   => 'shelfgrid-filters',
			'searchable' => true,
			'default'    => '',
		] );
		$this->add_control( 'filter_help', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Build panels under <b>ShelfGrid → Product Filters</b>. <a href="' . esc_url( admin_url( 'post-new.php?post_type=' . Post_Type::NAME ) ) . '" target="_blank" rel="noopener">Add a new panel</a> · <a href="' . esc_url( admin_url( 'edit.php?post_type=' . Post_Type::NAME ) ) . '" target="_blank" rel="noopener">All panels</a>. Add a <b>Filtered Products</b> block to the page for instant results; without one, the shop page\'s own grid follows the filters.',
		] );
		$this->add_control( 'drawer', [
			'label'       => 'Drawer On',
			'type'        => Controls::SELECT,
			'default'     => 'tablet',
			'separator'   => 'before',
			'options'     => [ 'none' => 'Never (always open)', 'tablet' => 'Tablet and phone', 'mobile' => 'Phone only' ],
			'description' => 'Below this size the panel hides behind a "Filters" button.',
		] );
		$this->add_control( 'button_text', [
			'label'     => 'Button Text',
			'type'      => Controls::TEXT,
			'default'   => 'Filters',
			'condition' => [ 'drawer!' => 'none' ],
		] );
		$this->add_control( 'ajax', [
			'label'        => 'AJAX Filtering',
			'type'         => Controls::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
			'separator'    => 'before',
			'description'  => 'Refresh the product blocks on this page without reloading. Used when the page has no Filtered Products block.',
		] );
		$this->add_control( 'ajax_target', [
			'label'       => 'Target',
			'type'        => Controls::TEXT,
			'default'     => '.shelfgrid-kc-paged',
			'condition'   => [ 'ajax' => 'yes' ],
			'description' => 'CSS selector of the product blocks to refresh. The default matches every ShelfGrid product block (Product Spotlight, Mono, Glass…); use e.g. <code>.shelfgrid-block-abc123 .shelfgrid-kc-paged</code> for one block.',
		] );
		$this->end_controls_section();

		$btn = '{{WRAPPER}} .shelfgrid-pf-embed__open';
		$this->start_controls_section( 'section_button_style', [ 'label' => 'Filters Button', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'drawer!' => 'none' ] ] );
		$this->add_part_typography( 'btn_typo', $btn, [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '600' ] ] );
		$this->add_control( 'btn_color', [ 'label' => 'Color', 'type' => Controls::COLOR, 'default' => '#111827', 'selectors' => [ $btn => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'btn_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ $btn => 'background-color: {{VALUE}};' ] ] );
		$this->add_line_border( 'btn_border', $btn, '#d1d5db' );
		$this->add_control( 'btn_radius', [ 'label' => 'Rounding', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 30 ] ], 'default' => self::px( 6 ), 'selectors' => [ $btn => 'border-radius: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'btn_pad', [ 'label' => 'Padding', 'type' => Controls::DIMENSIONS, 'size_units' => [ 'px' ], 'default' => self::dims( 9, 16, 9, 16 ), 'selectors' => [ $btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ] ] );
		$this->end_controls_section();

		$panel = '{{WRAPPER}} .shelfgrid-pf-embed__panel';
		$this->start_controls_section( 'section_drawer_style', [ 'label' => 'Drawer', 'tab' => Controls::TAB_STYLE, 'condition' => [ 'drawer!' => 'none' ] ] );
		$this->add_control( 'drawer_width', [ 'label' => 'Width', 'type' => Controls::SLIDER, 'size_units' => [ 'px', 'vw' ], 'range' => [ 'px' => [ 'min' => 220, 'max' => 520 ], 'vw' => [ 'min' => 50, 'max' => 100 ] ], 'default' => self::px( 340 ), 'selectors' => [ '{{WRAPPER}} .is-drawer .shelfgrid-pf-embed__panel' => 'width: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'drawer_bg', [ 'label' => 'Background', 'type' => Controls::COLOR, 'default' => '#ffffff', 'selectors' => [ '{{WRAPPER}} .is-drawer .shelfgrid-pf-embed__panel' => 'background-color: {{VALUE}};' ] ] );
		$this->add_responsive_control( 'drawer_pad', [ 'label' => 'Padding', 'type' => Controls::DIMENSIONS, 'size_units' => [ 'px' ], 'default' => self::dims( 20, 20, 20, 20 ), 'selectors' => [ '{{WRAPPER}} .is-drawer .shelfgrid-pf-embed__panel' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ] ] );
		$this->add_control( 'scrim', [ 'label' => 'Overlay', 'type' => Controls::COLOR, 'default' => 'rgba(17,24,39,.45)', 'selectors' => [ '{{WRAPPER}} .shelfgrid-pf-embed__scrim' => 'background-color: {{VALUE}};' ] ] );
		$this->add_part_typography( 'bar_typo', '{{WRAPPER}} .shelfgrid-pf-embed__bar', [ 'font_size' => [ 'default' => self::px( 16 ) ], 'font_weight' => [ 'default' => '700' ] ] );
		$this->add_control( 'bar_space', [ 'label' => 'Space Below Heading', 'type' => Controls::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 40 ] ], 'default' => self::px( 18 ), 'selectors' => [ '{{WRAPPER}} .shelfgrid-pf-embed__bar' => 'margin-bottom: {{SIZE}}{{UNIT}};' ] ] );
		$this->end_controls_section();
	}
}

add_action(
	'shelfgrid_bc/register_blocks',
	static function ( \SHELFGRID_BC\Plugin $plugin ) {
		$plugin->register_block( new Filter_Embed_Block() );
	}
);
