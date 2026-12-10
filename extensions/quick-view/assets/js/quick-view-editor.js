/**
 * Block editor: server previews get the template id (?shelfgrid_qv_post=…), so they render the
 * template's "Preview product" (Popup Settings / Preview box): the Quick View blocks anywhere,
 * and every ShelfGrid block inside a Theme Builder template (the product blocks' Theme Builder
 * switch shows that product's related products, upsells or cross-sells).
 */
( function ( hooks ) {
	'use strict';
	if ( ! hooks ) {
		return;
	}
	hooks.addFilter( 'shelfgridbc.ssrQueryArgs', 'shelfgrid/quick-view', function ( args, blockName, select ) {
		var name = String( blockName );
		var editor = select && select( 'core/editor' );
		var inTemplate = editor && editor.getCurrentPostType && 'shelfgrid_template' === editor.getCurrentPostType();
		if ( 0 !== name.indexOf( 'shelfgrid/woo-qv-' ) && ! ( inTemplate && 0 === name.indexOf( 'shelfgrid/woo-' ) ) ) {
			return args;
		}
		var id = editor && editor.getCurrentPostId ? editor.getCurrentPostId() : 0;
		if ( id ) {
			args = Object.assign( {}, args, { shelfgrid_qv_post: id } );
		}
		return args;
	} );
}( window.wp && window.wp.hooks ) );
