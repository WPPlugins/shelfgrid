<?php
/**
 * Loads the feature modules in modules/<name>/module.php.
 *
 * Each module file declares \SHELFGRID_BC\Modules\<Studly_Name>\Module (a
 * Module_Base subclass), so `editor-overlay` maps to
 * \SHELFGRID_BC\Modules\Editor_Overlay\Module. The list can be changed with the
 * `shelfgrid_bc/modules` filter, e.g. to switch a module off:
 *
 *   add_filter( 'shelfgrid_bc/modules', fn( $m ) => array_diff( $m, [ 'editor-overlay' ] ) );
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Modules_Manager {

	/** @var Module_Base[] name => instance */
	private $modules = [];

	public function __construct() {
		$names = (array) apply_filters( 'shelfgrid_bc/modules', [ 'editor-overlay', 'page-templates', 'nested-elements' ] );

		foreach ( $names as $name ) {
			$name = sanitize_key( $name );
			$file = SHELFGRID_BC_PATH . 'modules/' . $name . '/module.php';
			if ( ! is_readable( $file ) ) {
				continue;
			}
			require_once $file;

			$class = '\\SHELFGRID_BC\\Modules\\' . str_replace( ' ', '_', ucwords( str_replace( '-', ' ', $name ) ) ) . '\\Module';
			if ( ! class_exists( $class ) ) {
				continue;
			}

			$module = new $class();
			if ( ! $module instanceof Module_Base || ! $module->is_active() ) {
				continue;
			}
			$module->init();
			$this->modules[ $module->get_name() ] = $module;
		}
	}

	/**
	 * @param string $name Module slug.
	 * @return Module_Base|null
	 */
	public function get_module( $name ) {
		return $this->modules[ $name ] ?? null;
	}

	/** @return Module_Base[] */
	public function get_modules() {
		return $this->modules;
	}
}
