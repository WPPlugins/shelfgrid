<?php
/**
 * ShelfGrid Slider (embed): places a slider from the Sliders post type.
 *
 * @package SHELFGRID_Prime_Slider
 */

namespace SHELFGRID_PS\Blocks;

use SHELFGRID_BC\Block_Base;
use SHELFGRID_BC\Controls;
use SHELFGRID_PS\Plugin;
use SHELFGRID_PS\Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Embed_Block extends Block_Base {

	public function get_name() {
		return 'prime-slider-embed';
	}

	public function get_title() {
		return 'ShelfGrid Slider (saved)';
	}

	public function get_icon() {
		return 'images-alt2';
	}

	public function get_description() {
		return 'Shows a slider from Sliders. Edit the slider there; every page that uses it updates.';
	}

	public function get_keywords() {
		return [ 'slider', 'carousel', 'hero', 'prime', 'saved slider' ];
	}

	public function get_wrapper_prefix() {
		return 'shelfgrid-pse-';
	}

	public function get_block_supports() {
		return array_merge( parent::get_block_supports(), [ 'align' => [ 'wide', 'full' ] ] );
	}

	public function get_style_handles() {
		return [ Plugin::FRONT_STYLE ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_slider', [ 'label' => 'Slider' ] );
		$this->add_control( 'slider', [
			'label'      => 'Slider',
			'type'       => Controls::REMOTE_SELECT,
			'endpoint'   => 'shelfgrid-sliders',
			'searchable' => true,
			'default'    => '',
		] );
		$this->add_control( 'slider_help', [
			'type' => Controls::RAW_HTML,
			'raw'  => 'Build sliders under <b>ShelfGrid → Sliders</b>. <a href="' . esc_url( admin_url( 'post-new.php?post_type=shelfgrid_slider' ) ) . '" target="_blank" rel="noopener">Add a new slider</a> · <a href="' . esc_url( admin_url( 'edit.php?post_type=shelfgrid_slider' ) ) . '" target="_blank" rel="noopener">All sliders</a>',
		] );
		$this->end_controls_section();
	}

	protected function render( $content = '' ) {
		$id = (int) ( $this->settings['slider'] ?? 0 );
		if ( ! $id ) {
			if ( \SHELFGRID_BC\Plugin::is_editor_preview() ) {
				echo '<div class="shelfgrid-ps-placeholder">Pick a slider in the block settings.</div>';
			}
			return;
		}
		$html = Renderer::render( $id );
		if ( '' === $html && \SHELFGRID_BC\Plugin::is_editor_preview() ) {
			echo '<div class="shelfgrid-ps-placeholder">That slider is empty or no longer exists.</div>';
			return;
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks.
	}
}
