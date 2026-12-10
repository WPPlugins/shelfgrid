<?php
/**
 * Label and field Style controls shared by the account blocks that print a WooCommerce form
 * (Account Addresses, Account Details). Used with Part_Style_Controls (px(), dims(), add_line_border()).
 *
 * Pass the selector of the form rows *through* a class WooCommerce's form wraps them in, so that
 * {{WRAPPER}} … .form-row .input-text beats WooCommerce's own
 * .woocommerce form .form-row input.input-text (0,3,2).
 *
 * @package SHELFGRID
 */

namespace SHELFGRID;

use SHELFGRID_BC\Controls;
use SHELFGRID_BC\Group_Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Account_Form_Controls {

	/**
	 * Label typography and colour, then a "Fields" heading with height, padding, background, text
	 * colour, border, rounding and focus colour. Control ids: label_*, input_*.
	 *
	 * @param string $row Selector of the form rows, e.g. '{{WRAPPER}} .x__form .woocommerce-address-fields .form-row'.
	 */
	protected function register_form_field_controls( $row ) {
		$input = $row . ' .input-text, ' . $row . ' select, ' . $row . ' textarea, ' . $row . ' .select2-container .select2-selection';

		$this->add_group_control( Group_Controls::TYPOGRAPHY, [
			'name'           => 'label_typography',
			'label'          => 'Label Typography',
			'selector'       => $row . ' label',
			'fields_options' => [ 'font_size' => [ 'default' => self::px( 14 ) ], 'font_weight' => [ 'default' => '500' ] ],
		] );
		$this->add_control( 'label_color', [
			'label'     => 'Label Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $row . ' label' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'input_heading', [ 'label' => 'Fields', 'type' => Controls::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'input_height', [
			'label'      => 'Height',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 28, 'max' => 70 ] ],
			'default'    => self::px( 44 ),
			'selectors'  => [
				$row . ' .input-text:not(textarea), ' . $row . ' select, ' . $row . ' .select2-container .select2-selection--single' => 'height: {{SIZE}}{{UNIT}};',
				$row . ' .select2-container .select2-selection--single .select2-selection__rendered' => 'line-height: calc({{SIZE}}{{UNIT}} - 2px);',
				$row . ' .select2-container .select2-selection--single .select2-selection__arrow' => 'height: calc({{SIZE}}{{UNIT}} - 2px);',
			],
		] );
		$this->add_control( 'input_padding', [
			'label'      => 'Padding',
			'type'       => Controls::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => self::dims( 8, 12, 8, 12 ),
			'selectors'  => [ $row . ' .input-text, ' . $row . ' select' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'input_bg', [
			'label'     => 'Background',
			'type'      => Controls::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ $input => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'input_color', [
			'label'     => 'Text Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:text',
			'selectors' => [ $input => 'color: {{VALUE}};' ],
		] );
		$this->add_line_border( 'input_border', $input, 'color-mix(in srgb, currentColor 22%, transparent)' );
		$this->add_control( 'input_radius', [
			'label'      => 'Rounding',
			'type'       => Controls::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => self::px( 6 ),
			'selectors'  => [ $input => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'input_focus', [
			'label'     => 'Focus Border Color',
			'type'      => Controls::COLOR,
			'default'   => 'global:primary',
			'selectors' => [ $row . ' .input-text:focus, ' . $row . ' select:focus, ' . $row . ' .select2-container--focus .select2-selection, ' . $row . ' .select2-container--open .select2-selection' => 'border-color: {{VALUE}}; outline: none;' ],
		] );
	}
}
