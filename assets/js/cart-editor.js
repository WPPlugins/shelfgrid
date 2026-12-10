/**
 * Block editor: the Cart blocks' server previews get the design id (?shelfgrid_cart_post=…), so
 * they render the design's preview cart (sample or empty, Cart Design box).
 */
( function ( hooks ) {
	'use strict';
	if ( ! hooks ) {
		return;
	}
	// Block prefix → query arg naming the design (its preview cart / preview order).
	var map = { 'shelfgrid/woo-cart-': 'shelfgrid_cart_post', 'shelfgrid/woo-ty-': 'shelfgrid_ty_post' };
	hooks.addFilter( 'shelfgridbc.ssrQueryArgs', 'shelfgrid/cart-designs', function ( args, blockName, select ) {
		var param = null;
		Object.keys( map ).forEach( function ( prefix ) {
			if ( 0 === String( blockName ).indexOf( prefix ) ) {
				param = map[ prefix ];
			}
		} );
		if ( ! param ) {
			return args;
		}
		var editor = select && select( 'core/editor' );
		var id = editor && editor.getCurrentPostId ? editor.getCurrentPostId() : 0;
		var extra = {};
		extra[ param ] = id;
		return id ? Object.assign( {}, args, extra ) : args;
	} );
}( window.wp && window.wp.hooks ) );
