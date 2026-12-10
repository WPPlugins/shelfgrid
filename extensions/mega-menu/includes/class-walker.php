<?php
/**
 * Nav walker: adds the panel toggle to top-level items and an empty panel placeholder after them.
 *
 * @package SHELFGRID
 */

namespace SHELFGRID\Mega_Menu;

defined( 'ABSPATH' ) || exit;

/**
 * Markup for a top-level item that has a panel:
 *
 * <li id="menu-item-12" class="menu-item ... shelfgrid-mm">
 *   <span class="shelfgrid-mm__trigger shelfgrid-d-inline-flex">
 *     <a href="...">Title</a>
 *     <button type="button" class="shelfgrid-mm__toggle shelfgrid-d-inline-flex" aria-expanded="false" aria-controls="shelfgrid-mm-panel-12">…</button>
 *   </span>
 *   <div id="shelfgrid-mm-panel-12" class="shelfgrid-mm__panel" data-shelfgrid-mm-page="92" data-state="idle" hidden></div>  ← filled on first open
 * </li>
 *
 * Items without a panel are printed exactly as Walker_Nav_Menu prints them.
 */
class Walker extends \Walker_Nav_Menu {

	/**
	 * Menu item db_id => panel source post ID (page or panel post). Filled by annotate_items() before each walk.
	 *
	 * @var array<int,int>
	 */
	private static $pages = array();

	/**
	 * Panel details for items printed by this walker, keyed by db_id.
	 *
	 * @var array
	 */
	private $panels = array();

	/**
	 * wp_nav_menu_objects filter: records which top-level items render a panel.
	 *
	 * @param array $items Sorted menu items.
	 * @return array
	 */
	public static function annotate_items( $items ) {
		if ( ! Mega_Menu::is_active() || ! is_array( $items ) ) {
			return $items;
		}

		foreach ( $items as $item ) {
			if ( ! empty( $item->menu_item_parent ) ) {
				continue;
			}

			$page_id = Menu_Item_Fields::get_source_id( (int) $item->db_id );

			if ( $page_id ) {
				self::$pages[ (int) $item->db_id ] = $page_id;
			}
		}

		return $items;
	}

	/**
	 * A panel replaces the item's sub-menu, so its children are not printed.
	 *
	 * @param object $element           Menu item.
	 * @param array  $children_elements Children keyed by parent db_id.
	 * @param int    $max_depth         Maximum depth.
	 * @param int    $depth             Depth of the element.
	 * @param object $args              wp_nav_menu() arguments.
	 * @param string $output            Output buffer.
	 */
	public function display_element( $element, &$children_elements, $max_depth, $depth, $args, &$output ) {
		if ( $this->page_id_for( $element, $depth ) && isset( $children_elements[ $element->db_id ] ) ) {
			unset( $children_elements[ $element->db_id ] );
		}

		parent::display_element( $element, $children_elements, $max_depth, $depth, $args, $output );
	}

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$page_id = $this->page_id_for( $item, $depth );

		if ( ! $page_id ) {
			parent::start_el( $output, $item, $depth, $args, $id );
			return;
		}

		$panel_id = Panel::unique_id( $item->db_id );

		$this->panels[ (int) $item->db_id ] = array(
			'id'    => $panel_id,
			'page'  => $page_id,
			'label' => wp_strip_all_tags( $item->title ),
		) + Menu_Item_Fields::get_layout( $item->db_id );

		// The sub-menu is not printed, so drop the "has children" hook that themes style for dropdowns.
		$item->classes   = array_diff( (array) $item->classes, array( 'menu-item-has-children' ) );
		$item->classes[] = 'shelfgrid-mm';

		// The link and the chevron share one pill, the trigger, so hover and the open state cover both.
		$args         = clone $args;
		$args->before = '<span class="shelfgrid-mm__trigger shelfgrid-d-inline-flex">' . (string) $args->before;
		$args->after  = (string) $args->after . $this->toggle_markup( $item->title, $panel_id ) . '</span>';

		parent::start_el( $output, $item, $depth, $args, $id );
	}

	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		if ( 0 === (int) $depth && isset( $this->panels[ (int) $item->db_id ] ) ) {
			$panel   = $this->panels[ (int) $item->db_id ];
			$output .= Panel::placeholder( $panel['id'], $panel['page'], $panel['label'], $panel );
		}

		parent::end_el( $output, $item, $depth, $args );
	}

	/**
	 * @param object $item  Menu item.
	 * @param int    $depth Depth of the element.
	 * @return int Template page ID, or 0.
	 */
	private function page_id_for( $item, $depth ) {
		if ( 0 !== (int) $depth || ! isset( self::$pages[ (int) $item->db_id ] ) ) {
			return 0;
		}

		return self::$pages[ (int) $item->db_id ];
	}

	/**
	 * @param string $title    Item title.
	 * @param string $panel_id Panel element ID.
	 * @return string
	 */
	private function toggle_markup( $title, $panel_id ) {
		return sprintf(
			'<button type="button" class="shelfgrid-mm__toggle shelfgrid-d-inline-flex" aria-expanded="false" aria-controls="%1$s"><svg class="shelfgrid-mm__chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9.5l6 6 6-6"/></svg><span class="shelfgrid-mm__sr">%2$s</span></button>',
			esc_attr( $panel_id ),
			esc_html( sprintf( /* translators: %s: menu item label. */ __( 'Show %s', 'shelfgrid' ), wp_strip_all_tags( $title ) ) )
		);
	}
}
