<?php
/**
 * Repeater field builder.
 *
 *     $repeater = new Repeater();
 *     $repeater->add_control( 'text', [ 'type' => Controls::TEXT ] );
 *     $this->add_control( 'items', [
 *         'type'   => Controls::REPEATER,
 *         'fields' => $repeater->get_controls(),
 *     ] );
 *
 * Field selectors may use {{CURRENT_ITEM}}, which becomes
 * `.shelfgrid-repeater-item-{_id}` for each row.
 *
 * @package SHELFGRID_Block_Controls
 */

namespace SHELFGRID_BC;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Repeater {

	/** @var array[] */
	private $controls = [];

	/**
	 * @param string $id   Field id.
	 * @param array  $args Control args (same as Block_Base::add_control).
	 * @return $this
	 */
	public function add_control( $id, array $args ) {
		if ( Controls::REPEATER === ( $args['type'] ?? '' ) ) {
			_doing_it_wrong( __METHOD__, 'Nested repeaters are not supported.', '1.0.0' );
			return $this;
		}
		$this->controls[ $id ] = Controls::normalize( $id, $args );
		return $this;
	}

	/**
	 * @return array[]
	 */
	public function get_controls() {
		return $this->controls;
	}
}
