/**
 * Product screen in the block editor (includes/class-product-block-editor.php): drop the core
 * Excerpt panel, which edits the same field as WooCommerce's "Product short description" box.
 */
( function ( wp ) {
	'use strict';
	if ( ! wp || ! wp.data || ! wp.domReady ) {
		return;
	}
	wp.domReady( function () {
		var editor = wp.data.dispatch( 'core/editor' );
		if ( editor && editor.removeEditorPanel ) {
			editor.removeEditorPanel( 'post-excerpt' );
		}
	} );
}( window.wp ) );
