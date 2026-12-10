<?php
/**
 * Base class for feature modules (modules/<name>/module.php).
 *
 * A module is a self-contained feature that lives in its own folder with its
 * own templates and assets. Modules_Manager loads it, checks is_active(), and
 * then calls init(), where the module adds its hooks.
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class Module_Base {

	/** @return string Module slug, the same as its folder name. */
	abstract public function get_name();

	/** Add the module's hooks. Called once, only when is_active() is true. */
	abstract public function init();

	/** @return bool Whether the module should load in this request. */
	public function is_active() {
		return true;
	}

	/**
	 * @param string $path Path relative to the module folder.
	 * @return string Absolute file path.
	 */
	public function get_path( $path = '' ) {
		return SHELFGRID_BC_PATH . 'modules/' . $this->get_name() . '/' . ltrim( $path, '/' );
	}

	/**
	 * @param string $path Path relative to the module folder.
	 * @return string URL.
	 */
	public function get_url( $path = '' ) {
		return SHELFGRID_BC_URL . 'modules/' . $this->get_name() . '/' . ltrim( $path, '/' );
	}
}
