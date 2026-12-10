<?php
/**
 * Panel style controls for the Mini Cart / Mini Wishlist / Mini Compare blocks: restyle the side
 * panel the block opens (Quick Cart, Quick Wishlist, Quick Compare).
 *
 * The panels are printed once per page in the footer, outside any block, and keep their own look
 * in assets/css/quick-cart.css (they also open on pages without a Mini block, e.g. after an add
 * to cart). So these controls have no defaults: a value set here overrides that look.
 *
 * How the CSS reaches the panel: the block's link carries data-shelfgrid-panel="{type}" and
 * data-shelfgrid-panel-class="shelfgrid-{_id}-panel"; the panel script puts that class on the
 * panel root (first block of the type on the page, normally the header's). Selectors here are
 * written "{{WRAPPER}}-panel …", which the generator turns into ".shelfgrid-{_id}-panel …".
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Panel_Style_Controls {

	/** Attributes for the block's link: which panel it styles. */
	public function panel_link_attributes( $type ) {
		$this->add_render_attribute( 'link', 'data-shelfgrid-panel', $type );
		$this->add_render_attribute( 'link', 'data-shelfgrid-panel-class', 'shelfgrid-' . $this->get_id() . '-panel' );
	}

	/** @param string $label Panel name in the Inspector ("Quick Cart Panel"). */
	protected function register_panel_style_controls( $label ) {
		$p       = '{{WRAPPER}}-panel';
		$panel   = $p . ' .shelfgrid-qcart__panel';
		$cells   = $p . ' .shelfgrid-qcompare__table td, ' . $p . ' .shelfgrid-qcompare__table .shelfgrid-qcompare__product';
		$lines   = implode( ', ', array_map( static fn( $s ) => $p . ' ' . $s, [ '.shelfgrid-qcart__head', '.shelfgrid-qcart__item', '.shelfgrid-qcart__subtotal', '.shelfgrid-qlist__foot', '.shelfgrid-qcompare__table th', '.shelfgrid-qcompare__table td' ] ) );
		$name    = $p . ' .shelfgrid-qcart__name';
		$price   = implode( ', ', array_map( static fn( $s ) => $p . ' ' . $s, [ '.shelfgrid-qlist__price', '.shelfgrid-qcart__subtotal span', '.shelfgrid-qcart__line .amount' ] ) );
		$primary = implode( ', ', array_map( static fn( $s ) => $p . ' ' . $s, [ '.shelfgrid-qcart__btn--accent', 'button.shelfgrid-qlist__add', '.shelfgrid-qcart__step:hover' ] ) );
		$second  = implode( ', ', array_map( static fn( $s ) => $p . ' ' . $s, [ '.shelfgrid-qcart__btn:not(.shelfgrid-qcart__btn--accent)', 'a.shelfgrid-qlist__add' ] ) );
		$buttons = implode( ', ', array_map( static fn( $s ) => $p . ' ' . $s, [ '.shelfgrid-qcart__btn', '.shelfgrid-qlist__add' ] ) );

		$this->start_controls_section( 'section_panel_style', [ 'label' => $label, 'tab' => Controls::TAB_STYLE ] );
		$this->add_control( 'panel_note', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Restyles the side panel this block opens. Empty fields keep the panel\'s own look. With several of these blocks on a page, the first one styles the panel.',
		] );
		$this->add_responsive_control( 'panel_width', [
			'label'      => 'Width',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px', 'vw' ],
			'range'      => [ 'px' => [ 'min' => 260, 'max' => 1400 ], 'vw' => [ 'min' => 20, 'max' => 100 ] ],
			'default'    => [ 'size' => '', 'unit' => 'px' ],
			'selectors'  => [ $panel => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'panel_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $panel => 'background-color: {{VALUE}};', $cells => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'panel_text_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $panel => 'color: {{VALUE}};', $p . ' .shelfgrid-qcart__close' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'panel_line_color', [
			'label'     => 'Divider Color',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $lines => 'border-color: {{VALUE}};' ],
		] );
		$this->add_control( 'panel_overlay', [
			'label'     => 'Page Overlay',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $p . ' .shelfgrid-qcart__overlay' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'panel_title_heading', [ 'label' => 'Title', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'     => 'panel_title_typography',
			'selector' => $p . ' .shelfgrid-qcart__title',
		] );
		$this->add_control( 'panel_title_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $p . ' .shelfgrid-qcart__title' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'panel_name_heading', [ 'label' => 'Product Name', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'     => 'panel_name_typography',
			'selector' => $name,
		] );
		$this->add_control( 'panel_name_color', [
			'label'     => 'Color',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $name => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'panel_name_hover', [
			'label'     => 'Hover Color',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $p . ' a.shelfgrid-qcart__name:hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'panel_price_color', [
			'label'     => 'Price Color',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $price => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'panel_buttons_heading', [ 'label' => 'Buttons', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'     => 'panel_button_typography',
			'selector' => $buttons,
		] );
		$this->add_control( 'panel_button_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => [ 'size' => '', 'unit' => 'px' ],
			'selectors'  => [ $buttons => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		// The foot buttons (Clear list, Add all to cart, View cart, Checkout …). quick-cart.css keeps
		// the same 5px 20px for pages without a Mini block, where these controls don't print.
		$this->add_responsive_control( 'panel_button_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '5', 'right' => '20', 'bottom' => '5', 'left' => '20', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ $p . ' .shelfgrid-qcart__btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->start_controls_tabs( 'panel_button_kinds' );
		$this->start_controls_tab( 'panel_button_primary', [ 'label' => 'Main' ] );
		$this->add_control( 'panel_primary_bg', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'default'     => '',
			'description' => 'Checkout, Add to cart, Add all, Return to shop.',
			'selectors'   => [ $primary => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );
		$this->add_control( 'panel_primary_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $primary => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'panel_button_second', [ 'label' => 'Other' ] );
		$this->add_control( 'panel_second_bg', [
			'label'       => 'Background',
			'type'        => Controls::COLOR,
			'default'     => '',
			'description' => 'View cart, Continue shopping, Clear list, Select options.',
			'selectors'   => [ $second => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'panel_second_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => '',
			'selectors' => [ $second => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}
}
